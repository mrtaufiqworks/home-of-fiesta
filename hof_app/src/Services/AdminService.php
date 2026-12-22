<?php
declare(strict_types=1);

namespace Hof\Services;

use Hof\Core\Audit;
use Hof\Core\Clock;
use Hof\Core\Crypto;
use Hof\Core\Db;
use Hof\Core\HttpException;
use Hof\Core\Session;

/** Administrator accounts: Argon2id passwords, lockout, TOTP MFA, recovery codes. */
final class AdminService
{
    private const COMMON = ['password', 'password123', 'qwerty123', '123456789', 'allstarsfiesta', 'homeoffiesta', 'admin12345', 'iloveyou', 'malaysia123'];

    public static function hash(string $password): string
    {
        if (defined('PASSWORD_ARGON2ID')) {
            return password_hash($password, PASSWORD_ARGON2ID, ['memory_cost' => 65536, 'time_cost' => 3, 'threads' => 1]);
        }
        // Justified fallback when the host's PHP lacks Argon2 support.
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public static function policyError(string $pw, string $username = ''): ?string
    {
        if (mb_strlen($pw) < 12) {
            return 'Kata laluan mestilah sekurang-kurangnya 12 aksara.';
        }
        if (mb_strlen($pw) > 128) {
            return 'Kata laluan terlalu panjang.';
        }
        $l = mb_strtolower($pw);
        if (in_array($l, self::COMMON, true) || ($username !== '' && str_contains($l, mb_strtolower($username)))) {
            return 'Kata laluan terlalu mudah diteka.';
        }
        if (count(array_unique(mb_str_split($pw))) < 6) {
            return 'Kata laluan terlalu ringkas.';
        }
        return null;
    }

    public static function tempPassword(): string
    {
        $alpha = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $out = '';
        for ($i = 0; $i < 16; $i++) {
            $out .= $alpha[random_int(0, strlen($alpha) - 1)];
        }
        return implode('-', str_split($out, 4));
    }

    /** @return array{0:int,1:string} id, temporary password */
    public static function create(string $username, string $role, string $name, ?int $createdBy): array
    {
        $username = strtolower(trim($username));
        if (!preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
            throw new HttpException(422, 'Nama pengguna tidak sah (3–50 aksara: a-z, 0-9, . _ -).');
        }
        $roleId = Db::value('SELECT id FROM roles WHERE code = ?', [$role]);
        if (!$roleId) {
            throw new HttpException(422, 'Peranan tidak sah.');
        }
        $name = mb_substr(Text::clean($name), 0, 100);
        if ($name === '') {
            throw new HttpException(422, 'Sila isi nama paparan.');
        }
        $temp = self::tempPassword();
        try {
            $id = Db::insert('admin_users', [
                'username'             => $username,
                'display_name'         => $name,
                'password_hash'        => self::hash($temp),
                'role_id'              => $roleId,
                'status'               => 'active',
                'must_change_password' => 1,
                'created_by'           => $createdBy,
                'created_at'           => Clock::nowString(),
            ]);
        } catch (\PDOException $e) {
            if (Db::isDuplicate($e)) {
                throw new HttpException(409, 'Nama pengguna telah wujud.');
            }
            throw $e;
        }
        Audit::log('admin.user_created', 'admin_user', $id, 'success', ['role' => $role]);
        return [$id, $temp];
    }

    /** @return array|string admin row on success, or error message */
    public static function attemptLogin(string $username, string $password): array|string
    {
        $generic = 'Nama pengguna atau kata laluan tidak sah.';
        $a = Db::one('SELECT * FROM admin_users WHERE username = ?', [strtolower(trim($username))]);
        if (!$a) {
            // Equalise timing to prevent username enumeration.
            static $dummy = null;
            $dummy ??= self::hash(bin2hex(random_bytes(8)));
            password_verify($password, $dummy);
            return $generic;
        }
        if ($a['locked_until'] && strtotime($a['locked_until'] . ' UTC') > Clock::now()->getTimestamp()) {
            Audit::log('admin.login', 'admin_user', $a['id'], 'locked');
            return 'Akaun dikunci sementara. Sila cuba selepas 15 minit.';
        }
        if (!password_verify($password, $a['password_hash']) || $a['status'] !== 'active') {
            $fails = (int) $a['failed_logins'] + 1;
            Db::update('admin_users', [
                'failed_logins' => $fails,
                'locked_until'  => $fails >= 5 ? Clock::now()->modify('+15 minutes')->format('Y-m-d H:i:s') : null,
            ], 'id = ?', [$a['id']]);
            Audit::log('admin.login', 'admin_user', $a['id'], 'failure');
            if ($fails >= 5) {
                Audit::security('admin_lockout', 'medium', ['admin' => (int) $a['id']]);
            }
            return $generic;
        }
        if (password_needs_rehash($a['password_hash'], defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT)) {
            Db::update('admin_users', ['password_hash' => self::hash($password)], 'id = ?', [$a['id']]);
        }
        Db::update('admin_users', ['failed_logins' => 0, 'locked_until' => null], 'id = ?', [$a['id']]);
        return $a;
    }

    public static function verifyMfa(array $a, string $code): bool
    {
        $code = preg_replace('/\s/', '', $code);
        if (preg_match('/^\d{6}$/', $code) && $a['totp_secret_enc']) {
            $secret = (string) Crypto::decrypt($a['totp_secret_enc'], 'admin.totp');
            $step = \Hof\Core\Totp::verify($secret, $code, (int) $a['totp_last_step']);
            if ($step !== null) {
                // Atomic replay protection
                return Db::run('UPDATE admin_users SET totp_last_step = ? WHERE id = ? AND totp_last_step < ?', [$step, $a['id'], $step])->rowCount() === 1;
            }
            return false;
        }
        // Recovery code (single use)
        $codes = json_decode((string) ($a['recovery_codes'] ?? '[]'), true) ?: [];
        $h = Crypto::mac('recovery|' . strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code)));
        foreach ($codes as $i => $c) {
            if (hash_equals($c, $h)) {
                unset($codes[$i]);
                Db::update('admin_users', ['recovery_codes' => json_encode(array_values($codes))], 'id = ?', [$a['id']]);
                Audit::log('admin.recovery_code_used', 'admin_user', $a['id'], 'success', ['remaining' => count($codes)]);
                return true;
            }
        }
        return false;
    }

    /** @return string[] plaintext codes (shown once) */
    public static function newRecoveryCodes(int $adminId): array
    {
        $plain = [];
        $hashes = [];
        for ($i = 0; $i < 8; $i++) {
            $c = strtoupper(bin2hex(random_bytes(5)));
            $plain[] = substr($c, 0, 5) . '-' . substr($c, 5);
            $hashes[] = Crypto::mac('recovery|' . $c);
        }
        Db::update('admin_users', ['recovery_codes' => json_encode($hashes)], 'id = ?', [$adminId]);
        Audit::log('admin.recovery_codes_generated', 'admin_user', $adminId);
        return $plain;
    }

    public static function finishLogin(array $a): void
    {
        Session::login('admin', (int) $a['id'], ['mfa' => true, 'epoch' => (int) $a['session_epoch'], 'stepup_at' => time()]);
        Db::update('admin_users', ['last_login_at' => Clock::nowString()], 'id = ?', [$a['id']]);
        Audit::log('admin.login', 'admin_user', $a['id'], 'success');
    }

    /** Invalidate all sessions of an admin (role/password/MFA change). */
    public static function bumpEpoch(int $adminId): void
    {
        Db::run('UPDATE admin_users SET session_epoch = session_epoch + 1 WHERE id = ?', [$adminId]);
        Session::revokeAllFor('admin', $adminId);
    }
}
