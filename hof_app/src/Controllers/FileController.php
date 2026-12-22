<?php
declare(strict_types=1);

namespace Hof\Controllers;

use Hof\Core\Audit;
use Hof\Core\Auth;
use Hof\Core\Db;
use Hof\Core\HttpException;
use Hof\Core\RateLimiter;
use Hof\Core\Request;
use Hof\Core\Response;
use Hof\Services\FileService;

/** Authenticated & authorised file delivery. No public URLs exist for private files. */
final class FileController
{
    public function show(Request $req): Response
    {
        $f = Db::one('SELECT f.*, p.user_id FROM uploaded_files f JOIN team_profiles p ON p.id = f.profile_id WHERE f.public_id = ?', [$req->params['id']]);
        $admin = Auth::admin();
        $captain = Auth::captain();
        $allowed = false;
        if ($f && $admin) {
            $allowed = Auth::can('profiles.view_all')
                || (Auth::can('profiles.view_assigned') && Db::value('SELECT 1 FROM assessment_assignments WHERE profile_id = ? AND admin_user_id = ?', [$f['profile_id'], $admin['id']]));
        } elseif ($f && $captain) {
            $allowed = (int) $f['user_id'] === (int) $captain['id'] && $f['deleted_at'] === null;
        }
        if (!$allowed) {
            if ($admin === null && $captain === null) {
                throw new HttpException(401, 'Sila log masuk.');
            }
            Audit::log('file.download', 'file', $req->params['id'], 'denied');
            throw new HttpException(404, 'Fail tidak dijumpai.');
        }
        RateLimiter::enforce('dl|' . ($admin ? 'a' . $admin['id'] : 'c' . $captain['id']), 120, 600);
        $path = FileService::absolutePath($f);
        if (!hash_equals($f['sha256'], hash_file('sha256', $path))) {
            Audit::security('file_integrity_mismatch', 'high', ['file' => $f['public_id']]);
            throw new HttpException(409, 'Integriti fail tidak dapat disahkan.');
        }
        if ($admin) {
            Audit::log('file.download', 'file', $f['public_id'], 'success', ['status' => $f['status']]);
        }
        // Images (re-encoded) may display inline; PDFs are always downloaded.
        $inline = str_starts_with($f['mime'], 'image/') && $req->query('dl') === null;
        return Response::file($path, $f['mime'], $f['original_name'], $inline);
    }
}
