<?php
declare(strict_types=1);

namespace Hof\Core;

/**
 * Server-side sessions stored in the database (keyed by SHA-256 of the session id),
 * which enables server-side revocation ("log out everywhere").
 */
final class Session implements \SessionHandlerInterface
{
    public const CAPTAIN_IDLE = 3600;          // 60 min
    public const CAPTAIN_ABSOLUTE = 43200;     // 12 h
    public const ADMIN_IDLE = 900;             // 15 min
    public const ADMIN_ABSOLUTE = 14400;       // 4 h

    private static bool $started = false;

    public static function start(): void
    {
        if (self::$started || PHP_SAPI === 'cli' && !Env::bool('SESSION_CLI')) {
            self::$started = true;
            if (!isset($_SESSION)) {
                $_SESSION = [];
            }
            return;
        }
        $secure = Config::secureCookies();
        $base = App::basePath() === '' ? '/' : App::basePath() . '/';
        // "__Host-" prefix requires Secure + Path=/ + no Domain.
        $name = ($secure && $base === '/') ? '__Host-hof' : 'hof_sess';
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.sid_length', '48');
        ini_set('session.sid_bits_per_character', '6');
        ini_set('session.gc_maxlifetime', (string) self::CAPTAIN_ABSOLUTE);
        session_name($name);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => $base,
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_set_save_handler(new self(), true);
        session_cache_limiter('');
        session_start();
        self::$started = true;
        self::enforceTimeouts();
    }

    private static function enforceTimeouts(): void
    {
        $now = time();
        $limits = [
            'captain' => [Env::int('SESSION_CAPTAIN_IDLE', self::CAPTAIN_IDLE), self::CAPTAIN_ABSOLUTE],
            'admin'   => [min(self::ADMIN_IDLE, Env::int('SESSION_ADMIN_IDLE', self::ADMIN_IDLE)), self::ADMIN_ABSOLUTE],
        ];
        foreach ($limits as $kind => [$idle, $abs]) {
            $auth = $_SESSION[$kind] ?? null;
            if (!is_array($auth)) {
                continue;
            }
            if ($now - ($auth['last'] ?? 0) > $idle || $now - ($auth['since'] ?? 0) > $abs) {
                unset($_SESSION[$kind]);
                $_SESSION['flash_timeout'] = true;
                continue;
            }
            $_SESSION[$kind]['last'] = $now;
        }
    }

    /** Rotate session id (fixation prevention) and bind identity. */
    public static function login(string $kind, int $id, array $extra = []): void
    {
        self::start();
        session_regenerate_id(true);
        $_SESSION[$kind] = array_merge(['id' => $id, 'since' => time(), 'last' => time()], $extra);
        Csrf::rotate();
        self::bind();
    }

    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            self::bind();
        }
    }

    /** Record the identity columns on the session row for revocation. */
    public static function bind(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        // identity columns are derived from $_SESSION on write()
    }

    public static function logout(string $kind): void
    {
        self::start();
        unset($_SESSION[$kind]);
        session_regenerate_id(true);
        Csrf::rotate();
    }

    public static function destroyAll(): void
    {
        self::start();
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public static function revokeAllFor(string $kind, int $id): void
    {
        Db::run('DELETE FROM sessions WHERE user_kind = ? AND user_ref = ?', [$kind, $id]);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function pull(string $key, mixed $default = null): mixed
    {
        $v = $_SESSION[$key] ?? $default;
        unset($_SESSION[$key]);
        return $v;
    }

    // ----- SessionHandlerInterface ------------------------------------------
    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $row = Db::one(
            'SELECT data, last_activity FROM sessions WHERE id = ?',
            [hash('sha256', $id)]
        );
        if (!$row || time() - (int) $row['last_activity'] > self::CAPTAIN_ABSOLUTE) {
            return '';
        }
        return (string) $row['data'];
    }

    public function write(string $id, string $data): bool
    {
        $kind = isset($_SESSION['admin']) ? 'admin' : (isset($_SESSION['captain']) ? 'captain' : null);
        $ref = $kind ? (int) $_SESSION[$kind]['id'] : null;
        Db::run(
            'INSERT INTO sessions (id, data, user_kind, user_ref, created_at, last_activity) VALUES (?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE data = VALUES(data), user_kind = VALUES(user_kind), user_ref = VALUES(user_ref), last_activity = VALUES(last_activity)',
            [hash('sha256', $id), $data, $kind, $ref, time(), time()]
        );
        return true;
    }

    public function destroy(string $id): bool
    {
        Db::run('DELETE FROM sessions WHERE id = ?', [hash('sha256', $id)]);
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        return Db::run('DELETE FROM sessions WHERE last_activity < ?', [time() - $max_lifetime])->rowCount();
    }
}
