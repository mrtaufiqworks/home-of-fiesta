<?php
declare(strict_types=1);

namespace Hof\Core;

/** Identity & authorization helpers (deny by default). */
final class Auth
{
    private static ?array $admin = null;
    private static ?array $perms = null;
    private static ?array $captain = null;

    // ---------------- Captain -------------------------------------------------
    public static function captain(): ?array
    {
        Session::start();
        $id = $_SESSION['captain']['id'] ?? null;
        if (!$id) {
            return null;
        }
        if (self::$captain === null || (int) self::$captain['id'] !== (int) $id) {
            $u = Db::one('SELECT id, email_enc, status, max_profiles FROM users WHERE id = ?', [$id]);
            if (!$u || $u['status'] !== 'active') {
                unset($_SESSION['captain']);
                return null;
            }
            $u['email'] = Crypto::decrypt($u['email_enc'], 'users.email');
            unset($u['email_enc']);
            self::$captain = $u;
        }
        return self::$captain;
    }

    public static function requireCaptain(): array
    {
        $c = self::captain();
        if ($c === null) {
            throw new HttpException(401, 'Sila sahkan e-mel anda untuk meneruskan.');
        }
        return $c;
    }

    // ---------------- Admin ---------------------------------------------------
    public static function admin(): ?array
    {
        Session::start();
        $sess = $_SESSION['admin'] ?? null;
        if (!$sess || empty($sess['mfa'])) {
            return null;
        }
        if (self::$admin === null) {
            $a = Db::one(
                'SELECT a.id, a.username, a.display_name, a.status, a.role_id, a.session_epoch, a.must_change_password, r.code AS role
                 FROM admin_users a JOIN roles r ON r.id = a.role_id WHERE a.id = ?',
                [$sess['id']]
            );
            if (!$a || $a['status'] !== 'active' || (int) $a['session_epoch'] !== (int) ($sess['epoch'] ?? -1)) {
                unset($_SESSION['admin']);
                return null;
            }
            self::$admin = $a;
        }
        return self::$admin;
    }

    public static function permissions(): array
    {
        $a = self::admin();
        if (!$a) {
            return [];
        }
        if (self::$perms === null) {
            self::$perms = array_column(Db::all(
                'SELECT p.code FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ?',
                [$a['role_id']]
            ), 'code');
        }
        return self::$perms;
    }

    public static function can(string $perm): bool
    {
        return in_array($perm, self::permissions(), true);
    }

    public static function requireAdmin(?string $perm = null): array
    {
        $a = self::admin();
        if ($a === null) {
            throw new HttpException(401, 'Sila log masuk.');
        }
        if ($perm !== null && !self::can($perm)) {
            Audit::log('authz.denied', 'permission', $perm, 'denied');
            throw new HttpException(403, 'Anda tidak mempunyai kebenaran untuk tindakan ini.');
        }
        return $a;
    }

    /** Step-up verification (fresh MFA) for sensitive operations. */
    public static function hasRecentStepUp(int $seconds = 600): bool
    {
        return isset($_SESSION['admin']['stepup_at']) && time() - (int) $_SESSION['admin']['stepup_at'] <= $seconds;
    }

    public static function requireStepUp(Request $req): void
    {
        if (!self::hasRecentStepUp()) {
            throw new HttpException(428, 'Pengesahan semula diperlukan.', ['stepup' => true, 'next' => $req->path]);
        }
    }

    public static function reset(): void
    {
        self::$admin = self::$perms = self::$captain = null;
    }
}
