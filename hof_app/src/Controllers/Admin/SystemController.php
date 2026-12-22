<?php
declare(strict_types=1);

namespace Hof\Controllers\Admin;

use Hof\Core\Audit;
use Hof\Core\Auth;
use Hof\Core\CfAccess;
use Hof\Core\ClientIp;
use Hof\Core\Clock;
use Hof\Core\Config;
use Hof\Core\Db;
use Hof\Core\Env;
use Hof\Core\HttpException;
use Hof\Core\Request;
use Hof\Core\Response;
use Hof\Core\Session;
use Hof\Services\AdminService;
use Hof\Services\Settings;
use Hof\Services\Text;

final class SystemController
{
    // ---------------------------------------------------------------- Schools
    public function schools(Request $req): Response
    {
        Auth::requireAdmin('schools.manage');
        $q = $req->query('q');
        $rows = $q
            ? Db::all('SELECT * FROM schools WHERE name LIKE ? ORDER BY name LIMIT 300', ['%' . str_replace(['%', '_'], ['\\%', '\\_'], mb_substr($q, 0, 60)) . '%'])
            : Db::all('SELECT * FROM schools ORDER BY school_type, name LIMIT 300');
        return admin_view('schools', ['title' => 'Sekolah', 'rows' => $rows, 'q' => $q, 'total' => (int) Db::value('SELECT COUNT(*) FROM schools')]);
    }

    private static function normName(string $n): string
    {
        return mb_strtoupper(preg_replace('/\s+/u', ' ', Text::clean($n)), 'UTF-8');
    }

    public function saveSchool(Request $req): Response
    {
        Auth::requireAdmin('schools.manage');
        $id = $req->input('id');
        if ($id !== null && ctype_digit($id) && $req->input('toggle') === '1') {
            Db::run('UPDATE schools SET is_active = 1 - is_active WHERE id = ?', [(int) $id]);
            Audit::log('school.toggle', 'school', (int) $id);
            return Response::redirect('/admin/sekolah');
        }
        $name = self::normName((string) $req->input('name'));
        $type = (string) $req->input('school_type');
        $state = mb_substr(self::normName((string) $req->input('state')), 0, 40) ?: null;
        if (mb_strlen($name) < 3 || !in_array($type, ['SBP', 'MRSM'], true)) {
            admin_error('Nama sekolah atau jenis tidak sah.');
            return Response::redirect('/admin/sekolah');
        }
        try {
            $sid = Db::insert('schools', ['name' => $name, 'name_normalized' => $name, 'school_type' => $type, 'state' => $state, 'is_active' => 1, 'created_at' => Clock::nowString()]);
        } catch (\PDOException $e) {
            if (Db::isDuplicate($e)) {
                admin_error('Sekolah ini telah wujud.');
                return Response::redirect('/admin/sekolah');
            }
            throw $e;
        }
        Audit::log('school.create', 'school', $sid);
        admin_flash('Sekolah ditambah.');
        return Response::redirect('/admin/sekolah');
    }

    /** CSV columns: name,type(SBP|MRSM),state. Existing names are skipped (no duplicates). */
    public function importSchools(Request $req): Response
    {
        Auth::requireAdmin('schools.manage');
        $f = $_FILES['csv'] ?? null;
        if (!is_array($f) || ($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']) || $f['size'] > 512 * 1024) {
            admin_error('Fail CSV tidak sah (maksimum 512 KB).');
            return Response::redirect('/admin/sekolah');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!in_array($mime, ['text/plain', 'text/csv', 'application/csv', 'application/vnd.ms-excel'], true)) {
            admin_error('Hanya fail CSV dibenarkan.');
            return Response::redirect('/admin/sekolah');
        }
        $fh = fopen($f['tmp_name'], 'r');
        $added = $skipped = $bad = 0;
        $line = 0;
        while (($row = fgetcsv($fh, 1000, ',', '"', '')) !== false && $line < 2000) {
            $line++;
            $name = self::normName(preg_replace('/^\xEF\xBB\xBF/', '', (string) ($row[0] ?? '')));
            $type = strtoupper(trim((string) ($row[1] ?? '')));
            $state = mb_substr(self::normName((string) ($row[2] ?? '')), 0, 40) ?: null;
            if ($line === 1 && in_array(strtolower($name), ['name', 'nama', 'nama sekolah'], true)) {
                continue;
            }
            if (mb_strlen($name) < 3 || mb_strlen($name) > 150 || !in_array($type, ['SBP', 'MRSM'], true)) {
                $bad++;
                continue;
            }
            try {
                Db::insert('schools', ['name' => $name, 'name_normalized' => $name, 'school_type' => $type, 'state' => $state, 'is_active' => 1, 'created_at' => Clock::nowString()]);
                $added++;
            } catch (\PDOException $e) {
                if (!Db::isDuplicate($e)) {
                    throw $e;
                }
                $skipped++;
            }
        }
        fclose($fh);
        Audit::log('school.import', 'school', null, 'success', compact('added', 'skipped', 'bad'));
        admin_flash("Import selesai: $added ditambah, $skipped sedia ada, $bad baris tidak sah.");
        return Response::redirect('/admin/sekolah');
    }

    // ---------------------------------------------------------------- Settings
    public function settings(Request $req): Response
    {
        Auth::requireAdmin('settings.manage');
        $toLocal = fn (string $k) => (new \DateTimeImmutable((string) Settings::get($k), new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('Asia/Kuala_Lumpur'))->format('Y-m-d\TH:i');
        return admin_view('settings', ['title' => 'Tetapan', 's' => Settings::all(), 'open' => $toLocal('open_at'), 'close' => $toLocal('close_at')]);
    }

    public function saveSettings(Request $req): Response
    {
        $a = Auth::requireAdmin('settings.manage');
        Auth::requireStepUp($req);
        $tz = new \DateTimeZone('Asia/Kuala_Lumpur');
        $parse = function (?string $v) use ($tz) {
            if (!is_string($v) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $v)) {
                return null;
            }
            return utc_string(new \DateTimeImmutable($v, $tz));
        };
        $open = $parse($req->input('open_at'));
        $close = $parse($req->input('close_at'));
        if (!$open || !$close || $close <= $open) {
            admin_error('Tarikh buka/tutup tidak sah (tarikh tutup mesti selepas tarikh buka).');
            return Response::redirect('/admin/tetapan');
        }
        $email = trim((string) $req->input('contact_email', ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            admin_error('E-mel hubungan tidak sah.');
            return Response::redirect('/admin/tetapan');
        }
        $days = (int) $req->input('draft_retention_days', '30');
        $changes = [
            'open_at' => $open, 'close_at' => $close,
            'tournament_dates' => mb_substr(Text::clean($req->input('tournament_dates')), 0, 80) ?: '11 dan 12 September 2027',
            'contact_email' => $email,
            'contact_phone' => mb_substr(preg_replace('/[^\d+\- ]/', '', (string) $req->input('contact_phone', '')), 0, 20),
            'draft_retention_days' => (string) max(7, min(365, $days)),
        ];
        foreach ($changes as $k => $v) {
            if ((string) Settings::get($k) !== (string) $v) {
                Settings::set($k, (string) $v, (int) $a['id']);
            }
        }
        admin_flash('Tetapan disimpan.');
        return Response::redirect('/admin/tetapan');
    }

    // ---------------------------------------------------------------- Users (Super Admin)
    public function users(Request $req): Response
    {
        Auth::requireAdmin('users.manage');
        $rows = Db::all('SELECT a.id, a.username, a.display_name, a.status, a.totp_enabled_at, a.last_login_at, a.locked_until, a.must_change_password, r.code AS role FROM admin_users a JOIN roles r ON r.id = a.role_id ORDER BY a.status, r.id DESC, a.display_name');
        return admin_view('users', ['title' => 'Pengguna Pentadbir', 'rows' => $rows, 'temp' => Session::pull('temp_pw')]);
    }

    public function saveUser(Request $req): Response
    {
        $me = Auth::requireAdmin('users.manage');
        Auth::requireStepUp($req);
        $action = (string) $req->input('action');
        if ($action === 'create') {
            [$id, $temp] = AdminService::create((string) $req->input('username'), (string) $req->input('role'), (string) $req->input('display_name'), (int) $me['id']);
            Session::set('temp_pw', ['user' => strtolower(trim((string) $req->input('username'))), 'pw' => $temp]);
            return Response::redirect('/admin/pengguna');
        }
        $id = (int) $req->input('id');
        $u = Db::one('SELECT * FROM admin_users WHERE id = ?', [$id]);
        if (!$u) {
            throw new HttpException(404, 'Pengguna tidak dijumpai.');
        }
        if ($id === (int) $me['id'] && in_array($action, ['disable', 'role'], true)) {
            admin_error('Anda tidak boleh menukar peranan atau menyahaktifkan akaun sendiri.');
            return Response::redirect('/admin/pengguna');
        }
        switch ($action) {
            case 'role':
                $rid = Db::value('SELECT id FROM roles WHERE code = ?', [(string) $req->input('role')]);
                if (!$rid) {
                    throw new HttpException(422, 'Peranan tidak sah.');
                }
                Db::update('admin_users', ['role_id' => $rid], 'id = ?', [$id]);
                AdminService::bumpEpoch($id);
                Audit::log('admin.role_changed', 'admin_user', $id, 'success', ['role' => $req->input('role')]);
                break;
            case 'disable':
            case 'enable':
                Db::update('admin_users', ['status' => $action === 'disable' ? 'disabled' : 'active', 'failed_logins' => 0, 'locked_until' => null], 'id = ?', [$id]);
                AdminService::bumpEpoch($id);
                Audit::log('admin.' . $action, 'admin_user', $id);
                break;
            case 'reset_mfa':
                Db::update('admin_users', ['totp_secret_enc' => null, 'totp_enabled_at' => null, 'totp_last_step' => 0, 'recovery_codes' => null], 'id = ?', [$id]);
                AdminService::bumpEpoch($id);
                Audit::log('admin.mfa_reset', 'admin_user', $id);
                break;
            case 'reset_password':
                $temp = AdminService::tempPassword();
                Db::update('admin_users', ['password_hash' => AdminService::hash($temp), 'must_change_password' => 1, 'failed_logins' => 0, 'locked_until' => null], 'id = ?', [$id]);
                AdminService::bumpEpoch($id);
                Session::set('temp_pw', ['user' => $u['username'], 'pw' => $temp]);
                Audit::log('admin.password_reset', 'admin_user', $id);
                break;
            default:
                throw new HttpException(422, 'Tindakan tidak sah.');
        }
        admin_flash('Akaun dikemas kini. Sesi pengguna tersebut telah ditamatkan.');
        return Response::redirect('/admin/pengguna');
    }

    // ---------------------------------------------------------------- Audit & security
    public function audit(Request $req): Response
    {
        Auth::requireAdmin('audit.view');
        $page = max(1, (int) ($req->query('page') ?? 1));
        $action = $req->query('action');
        $where = '1=1';
        $params = [];
        if ($action) {
            $where .= ' AND l.action LIKE ?';
            $params[] = str_replace(['%', '_'], ['\\%', '\\_'], mb_substr($action, 0, 40)) . '%';
        }
        if (!Auth::can('security.view')) {
            // Administrators see operational audit records, not security/authentication internals.
            $where .= " AND l.action NOT LIKE 'auth.%' AND l.action NOT LIKE 'admin.%'";
        }
        $rows = Db::all("SELECT l.*, a.display_name FROM audit_logs l LEFT JOIN admin_users a ON l.actor_kind = 'admin' AND a.id = l.actor_id WHERE $where ORDER BY l.id DESC LIMIT 50 OFFSET " . (($page - 1) * 50), $params);
        $broken = $req->query('verify') === '1' ? (Audit::verifyChain() ?? 0) : null;
        if ($broken !== null) {
            Audit::log('audit.chain_verified', null, null, $broken === 0 ? 'success' : 'failure', ['first_broken' => $broken]);
        }
        return admin_view('audit', ['title' => 'Log Audit', 'rows' => $rows, 'page' => $page, 'action' => $action, 'broken' => $broken]);
    }

    public function security(Request $req): Response
    {
        Auth::requireAdmin('security.view');
        $events = Db::all('SELECT * FROM security_events ORDER BY id DESC LIMIT 100');
        $summary = Db::all("SELECT event_type, severity, COUNT(*) AS n FROM security_events WHERE occurred_at > ? GROUP BY event_type, severity ORDER BY n DESC", [Clock::now()->modify('-7 days')->format('Y-m-d H:i:s')]);
        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $diag = [
            'Persekitaran' => Config::env(),
            'HTTPS (APP_URL)' => Config::secureCookies() ? 'Ya' : 'Tidak',
            'Peer TCP dari julat Cloudflare' => ClientIp::isCloudflare($remote) ? 'Ya' : 'Tidak (semak konfigurasi hos / akses terus)',
            'Header CF-Connecting-IP hadir' => isset($_SERVER['HTTP_CF_CONNECTING_IP']) ? 'Ya' : 'Tidak',
            'Rahsia asal (ORIGIN_SHARED_SECRET)' => Env::get('ORIGIN_SHARED_SECRET') ? 'Aktif' : 'Tidak aktif — akses terus ke pelayan asal mungkin',
            'Cloudflare Access (/admin)' => CfAccess::enabled() ? 'Aktif' : 'Tidak aktif',
            'Turnstile' => Env::get('TURNSTILE_MODE', 'enforce'),
            'HSTS' => Env::bool('HSTS_ENABLED') ? 'Aktif' : 'Tidak aktif',
            'Argon2id tersedia' => defined('PASSWORD_ARGON2ID') ? 'Ya' : 'Tidak (bcrypt digunakan)',
            'Versi PHP' => PHP_VERSION,
            'SETUP_TOKEN masih ada' => Env::get('SETUP_TOKEN') ? 'Ya — sila padam daripada .env' : 'Tidak',
        ];
        return admin_view('security', ['title' => 'Keselamatan', 'events' => $events, 'summary' => $summary, 'diag' => $diag]);
    }
}
