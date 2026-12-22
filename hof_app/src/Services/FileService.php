<?php
declare(strict_types=1);

namespace Hof\Services;

use Hof\Core\Audit;
use Hof\Core\Clock;
use Hof\Core\Crypto;
use Hof\Core\Db;
use Hof\Core\HttpException;

/**
 * Secure upload pipeline: allow-list → size → real MIME (finfo) → magic bytes → decode/re-encode
 * images (strips metadata, defeats polyglots) → PDF active-content screen → random name, private storage.
 * Files start in QUARANTINE; no automated malware scanning is claimed.
 */
final class FileService
{
    public const MAX_BYTES = 5 * 1024 * 1024;
    public const PROFILE_QUOTA = 60 * 1024 * 1024;
    public const LIMITS = ['logo' => 1, 'document' => 3, 'evidence' => 3];
    private const MAX_DIM = 6000;
    private const MAX_PIXELS = 36_000_000;
    private const OUT_MAX_EDGE = 2400;

    public static function storageDir(): string
    {
        return HOF_ROOT . '/storage/files';
    }

    /** @return array file metadata for the client */
    public static function upload(array $profile, int $userId, string $kind, ?string $achievementPublicId, ?array $file): array
    {
        if (!isset(self::LIMITS[$kind])) {
            throw new HttpException(422, 'Jenis fail tidak sah.');
        }
        if (!is_array($file) || !isset($file['error']) || is_array($file['error'])) {
            throw new HttpException(422, 'Tiada fail diterima.');
        }
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            throw new HttpException(413, 'Saiz fail melebihi 5 MB.');
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new HttpException(422, 'Muat naik gagal. Sila cuba semula.');
        }
        $size = (int) filesize($file['tmp_name']);
        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw new HttpException(413, 'Saiz fail melebihi 5 MB.');
        }

        $orig = (string) ($file['name'] ?? 'fail');
        if (strlen($orig) > 255 || !mb_check_encoding($orig, 'UTF-8')) {
            throw new HttpException(422, 'Nama fail tidak sah.');
        }
        $lower = strtolower($orig);
        $ext = pathinfo($lower, PATHINFO_EXTENSION);
        $allowedExt = $kind === 'evidence' ? ['jpg', 'jpeg', 'png', 'pdf'] : ['jpg', 'jpeg', 'png'];
        if (!in_array($ext, $allowedExt, true)) {
            throw new HttpException(415, $kind === 'evidence' ? 'Hanya fail JPG, PNG atau PDF dibenarkan.' : 'Hanya fail JPG atau PNG dibenarkan.');
        }
        // Double-extension / dangerous token anywhere in the name (e.g. shell.php.jpg)
        if (preg_match('/\.(php\d?|phtml|phar|pht|cgi|pl|py|sh|exe|bat|cmd|js|mjs|html?|svg|xml|htaccess|asp|aspx|jsp|zip|rar|7z|gz|tar)(\.|$)/i', $lower)) {
            throw new HttpException(415, 'Nama fail tidak dibenarkan.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($file['tmp_name']);
        $head = (string) file_get_contents($file['tmp_name'], false, null, 0, 16);
        $isJpeg = str_starts_with($head, "\xFF\xD8\xFF");
        $isPng = str_starts_with($head, "\x89PNG\r\n\x1A\n");
        $isPdf = str_starts_with($head, '%PDF-');

        if (in_array($ext, ['jpg', 'jpeg'], true) && !($mime === 'image/jpeg' && $isJpeg)
            || $ext === 'png' && !($mime === 'image/png' && $isPng)
            || $ext === 'pdf' && !($mime === 'application/pdf' && $isPdf)) {
            Audit::security('upload_rejected', 'low', ['reason' => 'type_mismatch', 'mime' => $mime]);
            throw new HttpException(415, 'Kandungan fail tidak sepadan dengan jenisnya.');
        }

        // Ownership & limits
        $achievementId = null;
        if ($kind === 'evidence') {
            $ach = Db::one('SELECT id FROM team_achievements WHERE public_id = ? AND profile_id = ?', [(string) $achievementPublicId, $profile['id']]);
            if (!$ach) {
                throw new HttpException(404, 'Rekod kejohanan tidak dijumpai.');
            }
            $achievementId = (int) $ach['id'];
            $count = (int) Db::value('SELECT COUNT(*) FROM uploaded_files WHERE achievement_id = ? AND deleted_at IS NULL', [$achievementId]);
        } else {
            $count = (int) Db::value('SELECT COUNT(*) FROM uploaded_files WHERE profile_id = ? AND kind = ? AND deleted_at IS NULL', [$profile['id'], $kind]);
        }
        if ($kind !== 'logo' && $count >= self::LIMITS[$kind]) {
            throw new HttpException(422, 'Maksimum ' . self::LIMITS[$kind] . ' fail.');
        }
        $used = (int) Db::value('SELECT COALESCE(SUM(size_bytes),0) FROM uploaded_files WHERE profile_id = ? AND deleted_at IS NULL', [$profile['id']]);
        if ($used + $size > self::PROFILE_QUOTA) {
            throw new HttpException(422, 'Had storan profil telah dicapai.');
        }

        // Sanitise & re-encode
        if ($isPdf) {
            self::screenPdf($file['tmp_name']);
            $bytes = (string) file_get_contents($file['tmp_name']);
            $outMime = 'application/pdf';
            $outExt = 'pdf';
        } else {
            [$bytes, $outMime, $outExt] = self::reencodeImage($file['tmp_name'], $isPng);
        }

        $storage = Crypto::uuid();
        $sub = substr($storage, 0, 2);
        $dir = self::storageDir() . '/' . $sub;
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException('Cannot create storage directory');
        }
        $path = $dir . '/' . $storage . '.bin';
        if (file_put_contents($path, $bytes, LOCK_EX) === false) {
            throw new \RuntimeException('Cannot write file');
        }
        @chmod($path, 0640);

        $base = preg_replace('/[^\p{L}\p{N} ._()-]/u', '_', pathinfo($orig, PATHINFO_FILENAME)) ?: 'fail';
        $display = mb_substr($base, 0, 100) . '.' . $outExt;
        $publicId = Crypto::uuid();
        try {
            Db::tx(function () use ($kind, $profile, $publicId, $achievementId, $sub, $storage, $display, $outMime, $bytes, $userId) {
                if ($kind === 'logo') {
                    foreach (Db::all("SELECT * FROM uploaded_files WHERE profile_id = ? AND kind = 'logo' AND deleted_at IS NULL", [$profile['id']]) as $old) {
                        self::remove($old, (int) $profile['current_version'] > 0);
                    }
                }
                Db::insert('uploaded_files', [
                    'public_id'      => $publicId,
                    'profile_id'     => $profile['id'],
                    'achievement_id' => $achievementId,
                    'kind'           => $kind,
                    'storage_name'   => $sub . '/' . $storage . '.bin',
                    'original_name'  => $display,
                    'mime'           => $outMime,
                    'size_bytes'     => strlen($bytes),
                    'sha256'         => hash('sha256', $bytes),
                    'status'         => 'quarantine',
                    'uploaded_by'    => $userId,
                    'created_at'     => Clock::nowString(),
                ]);
                ProfileService::touch($profile);
            });
        } catch (\Throwable $e) {
            @unlink($path); // no orphaned files
            throw $e;
        }
        Audit::log('file.upload', 'file', $publicId, 'success', ['kind' => $kind, 'size' => strlen($bytes)]);
        return ['id' => $publicId, 'name' => $display, 'mime' => $outMime, 'size' => strlen($bytes)];
    }

    private static function reencodeImage(string $tmp, bool $isPng): array
    {
        $info = @getimagesize($tmp);
        if (!$info || $info[0] < 1 || $info[1] < 1 || $info[0] > self::MAX_DIM || $info[1] > self::MAX_DIM || $info[0] * $info[1] > self::MAX_PIXELS) {
            throw new HttpException(422, 'Dimensi imej tidak dibenarkan (maksimum 6000 × 6000 piksel).');
        }
        $img = @imagecreatefromstring((string) file_get_contents($tmp));
        if (!$img) {
            throw new HttpException(422, 'Imej rosak atau tidak dapat dibaca.');
        }
        // Apply EXIF orientation for JPEGs before metadata is discarded.
        if (!$isPng && function_exists('exif_read_data')) {
            $exif = @exif_read_data($tmp);
            $o = (int) ($exif['Orientation'] ?? 1);
            $img = match ($o) {
                3 => imagerotate($img, 180, 0),
                6 => imagerotate($img, -90, 0),
                8 => imagerotate($img, 90, 0),
                default => $img,
            };
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, self::OUT_MAX_EDGE / max($w, $h));
        if ($scale < 1) {
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $dst = imagecreatetruecolor($nw, $nh);
            if ($isPng) {
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
            }
            imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);
            $img = $dst;
        } elseif ($isPng) {
            imagesavealpha($img, true);
        }
        ob_start();
        $ok = $isPng ? imagepng($img, null, 6) : imagejpeg($img, null, 85);
        $bytes = (string) ob_get_clean();
        imagedestroy($img);
        if (!$ok || $bytes === '') {
            throw new HttpException(422, 'Imej tidak dapat diproses.');
        }
        return [$bytes, $isPng ? 'image/png' : 'image/jpeg', $isPng ? 'png' : 'jpg'];
    }

    /** Reject PDFs with active content or malformed structure (heuristic, documented). */
    public static function screenPdf(string $path): void
    {
        $raw = (string) file_get_contents($path);
        $tail = substr($raw, -2048);
        if (!str_contains($tail, '%%EOF')) {
            throw new HttpException(422, 'Dokumen PDF rosak.');
        }
        if (preg_match('#/(JavaScript|JS|Launch|EmbeddedFile|RichMedia|XFA|SubmitForm|ImportData|GoToR|GoToE)\b#', $raw)
            || preg_match('~/(J#[0-9a-f]{2}|#[0-9a-f]{2}avaScript)~i', $raw)) {
            Audit::security('upload_rejected', 'medium', ['reason' => 'pdf_active_content']);
            throw new HttpException(422, 'Dokumen PDF mengandungi kandungan aktif yang tidak dibenarkan.');
        }
    }

    /**
     * Remove a file. If the profile has submitted versions, keep the bytes (soft delete) so that
     * earlier submitted revisions remain reviewable; otherwise delete physically.
     */
    public static function remove(array $f, bool $keepForHistory): void
    {
        if ($keepForHistory) {
            Db::run('UPDATE uploaded_files SET deleted_at = ? WHERE id = ?', [Clock::nowString(), $f['id']]);
        } else {
            Db::run('DELETE FROM uploaded_files WHERE id = ?', [$f['id']]);
            self::unlinkSecure($f['storage_name']);
        }
        Audit::log('file.delete', 'file', $f['public_id'], 'success', ['soft' => $keepForHistory]);
    }

    public static function unlinkSecure(string $storageName): void
    {
        if (!preg_match('#^[0-9a-f]{2}/[0-9a-f-]{36}\.bin$#', $storageName)) {
            return;
        }
        $path = self::storageDir() . '/' . $storageName;
        if (is_file($path)) {
            // Best-effort overwrite before unlink (SSD/journaling may retain copies; documented).
            $len = filesize($path);
            $fh = @fopen($path, 'r+');
            if ($fh) {
                fwrite($fh, str_repeat("\0", (int) min($len, 8 * 1024 * 1024)));
                fclose($fh);
            }
            @unlink($path);
        }
    }

    public static function absolutePath(array $f): string
    {
        if (!preg_match('#^[0-9a-f]{2}/[0-9a-f-]{36}\.bin$#', (string) $f['storage_name'])) {
            throw new HttpException(404, 'Fail tidak dijumpai.');
        }
        $path = self::storageDir() . '/' . $f['storage_name'];
        if (!is_file($path)) {
            throw new HttpException(404, 'Fail tidak dijumpai.');
        }
        return $path;
    }
}
