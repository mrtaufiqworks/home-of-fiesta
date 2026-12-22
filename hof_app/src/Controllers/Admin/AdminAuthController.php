<?php
declare(strict_types=1);

namespace Hof\Controllers\Admin;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Hof\Core\Audit;
use Hof\Core\Auth;
use Hof\Core\Clock;
use Hof\Core\Crypto;
use Hof\Core\Db;
use Hof\Core\Env;
use Hof\Core\HttpException;
use Hof\Core\RateLimiter;
use Hof\Core\Request;
use Hof\Core\Response;
use Hof\Core\Session;
use Hof\Core\Totp;
use Hof\Core\Turnstile;
use Hof\Core\View;
use Hof\Services\AdminService;

final class AdminAuthController
{
    private const PENDING_TTL = 300;

    private function page(string $view, array $data = [], int $status = 200): Response
    {
        return Response::html(View::render('admin/' . $view, $data + ['title' => 'Log Masuk Pentadbir', 'noindex' => true], 'layouts/admin_bare'), $status);
    }

    private function pending(): ?array
    {
        $p = $_SESSION['admin_pending'] ?? null;
        if (!$p || time() - (int) $p['at'] > self::PENDING_TTL) {
            unset($_SESSION['admin_pending'], $_SESSION['enroll_secret']);
            return null;
        }
        return Db::one('SELECT * FROM admin_users WHERE id = ? AND status = ?', [$p['id'], 'active']);
    }

    public function showLogin(Request $req): Response
    {
        if (Auth::admin()) {
            return Response::redirect('/admin');
        }
        $setup = Env::get('SETUP_TOKEN') !== null && !Db::value("SELECT 1 FROM admin_users a JOIN roles r ON r.id = a.role_id WHERE r.code = 'super_admin'");
        return $this->page('login', ['error' => Session::pull('flash_error'), 'setup' => $setup]);
    }

    public function login(Request $req): Response
    {
        RateLimiter::enforce('admin_login_ip|' . $req->ip(), 10, 900);
        $username = strtolower(trim((string) $req->input('username', '')));
        RateLimiter::enforce('admin_login_user|' . $username, 10, 900);
        $tv = Turnstile::verify($req->input('cf-turnstile-response'), 'admin_login', $req->ip());
        if ($tv !== true) {
            return $this->page('login', ['error' => Turnstile::message((string) $tv), 'username' => $username], 422);
        }
        $res = AdminService::attemptLogin($username, (string) $req->input('password', ''));
        if (is_string($res)) {
            return $this->page('login', ['error' => $res, 'username' => $username], 422);
        }
        Session::regenerate();
        $_SESSION['admin_pending'] = ['id' => (int) $res['id'], 'at' => time()];
        return Response::redirect($res['totp_enabled_at'] ? '/admin/mfa' : '/admin/mfa/daftar');
    }

    public function showMfa(Request $req): Response
    {
        $a = $this->pending();
        if (!$a || !$a['totp_enabled_at']) {
            return Response::redirect('/admin/log-masuk');
        }
        return $this->page('mfa', ['error' => Session::pull('flash_error')]);
    }

    public function mfa(Request $req): Response
    {
        RateLimiter::enforce('admin_mfa_ip|' . $req->ip(), 15, 900);
        $a = $this->pending();
        if (!$a || !$a['totp_enabled_at']) {
            return Response::redirect('/admin/log-masuk');
        }
        RateLimiter::enforce('admin_mfa_user|' . $a['id'], 8, 900);
        if (!AdminService::verifyMfa($a, (string) $req->input('code', ''))) {
            Audit::log('admin.mfa', 'admin_user', $a['id'], 'failure');
            return $this->page('mfa', ['error' => 'Kod tidak sah.'], 422);
        }
        unset($_SESSION['admin_pending']);
        AdminService::finishLogin($a);
        return Response::redirect($a['must_change_password'] ? '/admin/akaun?wajib=1' : '/admin');
    }

    public function showEnroll(Request $req): Response
    {
        $a = $this->pending();
        if (!$a || $a['totp_enabled_at']) {
            return Response::redirect('/admin/log-masuk');
        }
        $_SESSION['enroll_secret'] ??= Totp::newSecret();
        $secret = $_SESSION['enroll_secret'];
        $uri = Totp::uri($secret, $a['username']);
        $qr = (new QRCode(new QROptions(['outputType' => \chillerlan\QRCode\Output\QROutputInterface::GDIMAGE_PNG, 'scale' => 5, 'imageBase64' => true, 'addQuietzone' => true])))->render($uri);
        return $this->page('enroll', ['secret' => trim(chunk_split($secret, 4, ' ')), 'qr' => $qr, 'error' => Session::pull('flash_error')]);
    }

    public function enroll(Request $req): Response
    {
        RateLimiter::enforce('admin_mfa_ip|' . $req->ip(), 15, 900);
        $a = $this->pending();
        $secret = $_SESSION['enroll_secret'] ?? null;
        if (!$a || $a['totp_enabled_at'] || !$secret) {
            return Response::redirect('/admin/log-masuk');
        }
        $step = Totp::verify($secret, preg_replace('/\D/', '', (string) $req->input('code', '')));
        if ($step === null) {
            Session::set('flash_error', 'Kod tidak sah. Pastikan masa telefon anda tepat.');
            return Response::redirect('/admin/mfa/daftar');
        }
        Db::update('admin_users', [
            'totp_secret_enc' => Crypto::encrypt($secret, 'admin.totp'),
            'totp_enabled_at' => Clock::nowString(),
            'totp_last_step'  => $step,
        ], 'id = ?', [$a['id']]);
        unset($_SESSION['enroll_secret'], $_SESSION['admin_pending']);
        Audit::log('admin.mfa_enrolled', 'admin_user', $a['id']);
        $codes = AdminService::newRecoveryCodes((int) $a['id']);
        $a = Db::one('SELECT * FROM admin_users WHERE id = ?', [$a['id']]);
        AdminService::finishLogin($a);
        return $this->page('recovery', ['codes' => $codes, 'next' => $a['must_change_password'] ? '/admin/akaun?wajib=1' : '/admin']);
    }

    public function showStepUp(Request $req): Response
    {
        return Response::html(View::render('admin/stepup', ['title' => 'Pengesahan Semula', 'next' => $this->safeNext($req->query('next'))], 'layouts/admin'));
    }

    public function stepUp(Request $req): Response
    {
        $admin = Auth::requireAdmin();
        RateLimiter::enforce('admin_stepup|' . $admin['id'], 8, 900);
        $a = Db::one('SELECT * FROM admin_users WHERE id = ?', [$admin['id']]);
        $next = $this->safeNext($req->input('next'));
        if (!AdminService::verifyMfa($a, (string) $req->input('code', ''))) {
            Audit::log('admin.stepup', 'admin_user', $a['id'], 'failure');
            return Response::html(View::render('admin/stepup', ['title' => 'Pengesahan Semula', 'next' => $next, 'error' => 'Kod tidak sah.'], 'layouts/admin'), 422);
        }
        $_SESSION['admin']['stepup_at'] = time();
        Session::regenerate();
        Audit::log('admin.stepup', 'admin_user', $a['id']);
        return Response::redirect($next);
    }

    private function safeNext(?string $n): string
    {
        $n = (string) $n;
        return (preg_match('#^/admin(/[A-Za-z0-9/_\-.]*)?(\?[A-Za-z0-9=&%_\-]*)?$#', $n) && !str_contains($n, '//') && !str_contains($n, '..')) ? $n : '/admin';
    }

    public function logout(Request $req): Response
    {
        if (isset($_SESSION['admin']['id'])) {
            Audit::log('admin.logout', 'admin_user', $_SESSION['admin']['id']);
        }
        unset($_SESSION['admin_pending']);
        Session::logout('admin');
        return Response::redirect('/admin/log-masuk');
    }

    public function account(Request $req): Response
    {
        $a = Auth::requireAdmin();
        $row = Db::one('SELECT recovery_codes, totp_enabled_at, last_login_at, password_changed_at FROM admin_users WHERE id = ?', [$a['id']]);
        return Response::html(View::render('admin/account', [
            'title' => 'Akaun Saya', 'forced' => (bool) $a['must_change_password'],
            'remaining' => count(json_decode((string) ($row['recovery_codes'] ?? '[]'), true) ?: []),
            'row' => $row, 'flash' => Session::pull('flash'), 'error' => Session::pull('flash_error'),
            'codes' => Session::pull('new_codes'),
        ], 'layouts/admin'));
    }

    public function changePassword(Request $req): Response
    {
        $a = Auth::requireAdmin();
        RateLimiter::enforce('admin_pw|' . $a['id'], 5, 900);
        $row = Db::one('SELECT password_hash, username FROM admin_users WHERE id = ?', [$a['id']]);
        $cur = (string) $req->input('current', '');
        $new = (string) $req->input('new', '');
        $err = null;
        if (!password_verify($cur, $row['password_hash'])) {
            $err = 'Kata laluan semasa tidak tepat.';
        } elseif ($new !== (string) $req->input('confirm', '')) {
            $err = 'Pengesahan kata laluan tidak sepadan.';
        } elseif (password_verify($new, $row['password_hash'])) {
            $err = 'Kata laluan baharu mesti berbeza.';
        } else {
            $err = AdminService::policyError($new, $row['username']);
        }
        if ($err) {
            Session::set('flash_error', $err);
            return Response::redirect('/admin/akaun');
        }
        Db::update('admin_users', ['password_hash' => AdminService::hash($new), 'must_change_password' => 0, 'password_changed_at' => Clock::nowString()], 'id = ?', [$a['id']]);
        AdminService::bumpEpoch((int) $a['id']);
        $fresh = Db::one('SELECT * FROM admin_users WHERE id = ?', [$a['id']]);
        AdminService::finishLogin($fresh);
        Audit::log('admin.password_changed', 'admin_user', $a['id']);
        Session::set('flash', 'Kata laluan telah dikemas kini. Sesi lain telah ditamatkan.');
        return Response::redirect('/admin/akaun');
    }

    public function regenerateRecovery(Request $req): Response
    {
        $a = Auth::requireAdmin();
        Auth::requireStepUp($req);
        Session::set('new_codes', AdminService::newRecoveryCodes((int) $a['id']));
        return Response::redirect('/admin/akaun');
    }

    // ---------------- First-run setup (disabled once a Super Admin exists)
    private function setupAllowed(): bool
    {
        return Env::get('SETUP_TOKEN') !== null
            && !Db::value("SELECT 1 FROM admin_users a JOIN roles r ON r.id = a.role_id WHERE r.code = 'super_admin'");
    }

    public function showSetup(Request $req): Response
    {
        if (!$this->setupAllowed()) {
            throw new HttpException(404, 'Halaman tidak dijumpai.');
        }
        return $this->page('setup', ['error' => Session::pull('flash_error')]);
    }

    public function setup(Request $req): Response
    {
        RateLimiter::enforce('setup|' . $req->ip(), 5, 3600);
        if (!$this->setupAllowed()) {
            throw new HttpException(404, 'Halaman tidak dijumpai.');
        }
        if (!hash_equals((string) Env::get('SETUP_TOKEN'), (string) $req->input('token', ''))) {
            Audit::security('setup_bad_token', 'high');
            return $this->page('setup', ['error' => 'Token persediaan tidak sah.'], 422);
        }
        $pw = (string) $req->input('password', '');
        $username = (string) $req->input('username', '');
        if ($pw !== (string) $req->input('confirm', '')) {
            return $this->page('setup', ['error' => 'Pengesahan kata laluan tidak sepadan.'], 422);
        }
        if ($e = AdminService::policyError($pw, $username)) {
            return $this->page('setup', ['error' => $e], 422);
        }
        [$id] = AdminService::create($username, 'super_admin', (string) $req->input('display_name', ''), null);
        Db::update('admin_users', ['password_hash' => AdminService::hash($pw), 'must_change_password' => 0, 'password_changed_at' => Clock::nowString()], 'id = ?', [$id]);
        Audit::log('admin.setup_completed', 'admin_user', $id);
        Session::set('flash_error', 'Akaun Pentadbir Super telah dicipta. Sila log masuk dan daftar MFA. Padam SETUP_TOKEN daripada .env.');
        return Response::redirect('/admin/log-masuk');
    }
}
