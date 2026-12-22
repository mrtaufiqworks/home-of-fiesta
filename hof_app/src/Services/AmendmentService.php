<?php
declare(strict_types=1);

namespace Hof\Services;

use Hof\Core\Audit;
use Hof\Core\Clock;
use Hof\Core\Config;
use Hof\Core\Crypto;
use Hof\Core\Db;
use Hof\Core\HttpException;

/**
 * Captain-initiated amendment requests ("Permohonan Pindaan").
 * A submitted (locked) profile cannot be edited by the captain. The captain may ask the
 * secretariat to reopen selected sections (e.g. to add tournament records or evidence).
 * Approval reuses CorrectionService: only the approved sections become editable, until a deadline.
 */
final class AmendmentService
{
    public const STATUS = [
        'pending'   => ['warn', 'Menunggu keputusan'],
        'approved'  => ['ok', 'Diluluskan'],
        'rejected'  => ['bad', 'Tidak diluluskan'],
        'withdrawn' => ['plain', 'Ditarik balik'],
    ];

    /** Sections most often requested; shown first to the captain. */
    public const SUGGESTED = ['achievements', 'documents'];

    public static function decode(array $r): array
    {
        $r['field_list'] = array_values(array_filter(explode(',', (string) $r['fields']), fn ($f) => isset(CorrectionService::FIELDS[$f])));
        $r['reason'] = (string) Crypto::decrypt($r['reason_enc'], 'amend.reason');
        $r['decision_note'] = $r['decision_note_enc'] ? (string) Crypto::decrypt($r['decision_note_enc'], 'amend.note') : '';
        return $r;
    }

    public static function latestFor(int $profileId): ?array
    {
        try {
            $r = Db::one('SELECT * FROM amendment_requests WHERE profile_id = ? ORDER BY id DESC LIMIT 1', [$profileId]);
        } catch (\PDOException) {
            return null; // table not migrated yet
        }
        return $r ? self::decode($r) : null;
    }

    public static function pendingFor(int $profileId): ?array
    {
        try {
            $r = Db::one("SELECT * FROM amendment_requests WHERE profile_id = ? AND status = 'pending' ORDER BY id DESC LIMIT 1", [$profileId]);
        } catch (\PDOException) {
            return null; // table not migrated yet
        }
        return $r ? self::decode($r) : null;
    }

    public static function pendingCount(): int
    {
        try {
            return (int) Db::value("SELECT COUNT(*) FROM amendment_requests WHERE status = 'pending'");
        } catch (\Throwable) {
            return 0; // table not migrated yet
        }
    }

    public static function find(string $publicId): array
    {
        $r = Db::one('SELECT * FROM amendment_requests WHERE public_id = ?', [$publicId]);
        if (!$r) {
            throw new HttpException(404, 'Permohonan tidak dijumpai.');
        }
        return self::decode($r);
    }

    /** Captain submits a request. */
    public static function submit(array $p, array $fields, string $reason): string
    {
        $fields = array_values(array_unique(array_filter($fields, fn ($f) => is_string($f) && isset(CorrectionService::FIELDS[$f]))));
        if (!$fields) {
            throw new HttpException(422, 'Sila pilih sekurang-kurangnya satu bahagian yang ingin dipinda.');
        }
        $reason = mb_substr(Text::clean($reason, true), 0, 1500);
        if (mb_strlen($reason) < 10) {
            throw new HttpException(422, 'Sila nyatakan sebab atau butiran pindaan (sekurang-kurangnya 10 aksara).');
        }
        if ($p['status'] !== 'submitted' || (int) $p['current_version'] < 1) {
            throw new HttpException(409, 'Permohonan pindaan hanya boleh dibuat selepas profil dikemukakan dan tiada pembetulan aktif.');
        }
        if (self::pendingFor((int) $p['id'])) {
            throw new HttpException(409, 'Permohonan pindaan anda sedang menunggu keputusan urus setia.');
        }
        $publicId = Crypto::uuid();
        $id = Db::insert('amendment_requests', [
            'public_id'  => $publicId,
            'profile_id' => $p['id'],
            'fields'     => implode(',', $fields),
            'reason_enc' => Crypto::encrypt($reason, 'amend.reason'),
            'status'     => 'pending',
            'created_at' => Clock::nowString(),
        ]);
        Audit::log('amendment.request', 'profile', $p['public_id'], 'success', ['fields' => $fields, 'request' => $id]);
        self::notifyAdmins($p, $publicId, $fields);
        return $publicId;
    }

    public static function withdraw(array $p): void
    {
        $n = Db::run("UPDATE amendment_requests SET status = 'withdrawn', decided_at = ? WHERE profile_id = ? AND status = 'pending'", [Clock::nowString(), $p['id']])->rowCount();
        if ($n) {
            Audit::log('amendment.withdraw', 'profile', $p['public_id']);
        }
    }

    /** Approve: open a correction request for the approved sections and email the captain. */
    public static function approve(array $req, int $adminId, array $fields, string $message, \DateTimeImmutable $deadline): void
    {
        if ($req['status'] !== 'pending') {
            throw new HttpException(409, 'Permohonan ini telah diputuskan.');
        }
        $p = Db::one('SELECT * FROM team_profiles WHERE id = ?', [$req['profile_id']]);
        if (!$p) {
            throw new HttpException(404, 'Profil tidak dijumpai.');
        }
        $intro = 'Permohonan pindaan anda bagi profil pasukan (' . $p['reference_no'] . ') telah DILULUSKAN. Bahagian berikut kini dibuka untuk dikemas kini:';
        $corrId = CorrectionService::create($p, $adminId, $fields, $message, $deadline, [
            'subject' => 'Permohonan Pindaan Diluluskan — ' . $p['reference_no'],
            'heading' => 'Permohonan Pindaan Diluluskan',
            'intro'   => $intro,
            'cta'     => 'Kemas Kini Profil',
        ]);
        Db::run("UPDATE amendment_requests SET status = 'approved', decided_by = ?, decided_at = ?, correction_id = ?, decision_note_enc = ? WHERE id = ? AND status = 'pending'", [
            $adminId, Clock::nowString(), $corrId,
            trim($message) !== '' ? Crypto::encrypt(mb_substr(Text::clean($message, true), 0, 2000), 'amend.note') : null,
            $req['id'],
        ]);
        Audit::log('amendment.approve', 'profile', $p['public_id'], 'success', ['request' => (int) $req['id'], 'fields' => $fields]);
    }

    public static function reject(array $req, int $adminId, string $note): void
    {
        if ($req['status'] !== 'pending') {
            throw new HttpException(409, 'Permohonan ini telah diputuskan.');
        }
        $note = mb_substr(Text::clean($note, true), 0, 2000);
        if (mb_strlen($note) < 5) {
            throw new HttpException(422, 'Sila nyatakan sebab permohonan tidak diluluskan.');
        }
        $p = Db::one('SELECT * FROM team_profiles WHERE id = ?', [$req['profile_id']]);
        Db::tx(function () use ($req, $adminId, $note, $p) {
            Db::run("UPDATE amendment_requests SET status = 'rejected', decided_by = ?, decided_at = ?, decision_note_enc = ? WHERE id = ? AND status = 'pending'", [
                $adminId, Clock::nowString(), Crypto::encrypt($note, 'amend.note'), $req['id'],
            ]);
            $u = Db::one('SELECT email_enc FROM users WHERE id = ?', [$p['user_id']]);
            Mailer::queue((string) Crypto::decrypt($u['email_enc'], 'users.email'), 'campaign', 'Keputusan Permohonan Pindaan — ' . $p['reference_no'], [
                'heading'   => 'Permohonan Pindaan Tidak Diluluskan',
                'team_name' => (string) $p['team_name'],
                'message'   => 'Dukacita dimaklumkan bahawa permohonan pindaan bagi profil pasukan anda (' . $p['reference_no'] . ') tidak diluluskan.'
                    . "\n\nCatatan urus setia:\n" . $note
                    . "\n\nProfil anda kekal seperti yang telah dikemukakan. Sekiranya ada pertanyaan, sila hubungi penganjur.",
                'cta_label' => 'Lihat Profil',
                'cta_url'   => Config::appUrl() . '/asf2027/profiling/masuk',
                'preheader' => 'Keputusan permohonan pindaan profil pasukan',
            ], 3, 'amend-reject:' . $req['id'], (int) $p['id']);
        });
        Mailer::flushSoon(2);
        Audit::log('amendment.reject', 'profile', $p['public_id'], 'success', ['request' => (int) $req['id']]);
    }

    /** Short notice to the secretariat contact e-mail (Tetapan → E-mel hubungan). The captain's reason is NOT included. */
    private static function notifyAdmins(array $p, string $publicId, array $fields): void
    {
        try {
            $to = (string) Settings::get('contact_email', '');
            if ($to === '') {
                return;
            }
            Mailer::queue($to, 'admin_notice', 'Permohonan Pindaan Baharu — ' . $p['reference_no'], [
                'heading' => 'Permohonan Pindaan Baharu',
                'message' => 'Pasukan ' . $p['team_name'] . ' (' . $p['reference_no'] . ') memohon pindaan pada: '
                    . implode(', ', CorrectionService::labels($fields)) . '.'
                    . "\n\nSila log masuk ke panel admin untuk menyemak dan membuat keputusan:\n" . Config::appUrl() . '/admin/pindaan/' . $publicId,
            ], 6, 'amend-notify:' . $publicId);
            Mailer::flushSoon(2);
        } catch (\Throwable) {
            // Notification is best-effort; the request itself is recorded.
        }
    }
}
