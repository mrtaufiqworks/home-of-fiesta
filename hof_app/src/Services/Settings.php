<?php
declare(strict_types=1);

namespace Hof\Services;

use Hof\Core\Audit;
use Hof\Core\Clock;
use Hof\Core\Db;

final class Settings
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (Db::all('SELECT skey, svalue FROM settings') as $r) {
                self::$cache[$r['skey']] = $r['svalue'];
            }
        }
        return self::$cache;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $v = self::all()[$key] ?? null;
        return ($v === null || $v === '') ? $default : $v;
    }

    public static function set(string $key, string $value, ?int $adminId): void
    {
        $old = self::get($key);
        Db::run(
            'INSERT INTO settings (skey, svalue, updated_at, updated_by) VALUES (?,?,?,?)
             ON DUPLICATE KEY UPDATE svalue = VALUES(svalue), updated_at = VALUES(updated_at), updated_by = VALUES(updated_by)',
            [$key, $value, Clock::nowString(), $adminId]
        );
        self::$cache = null;
        Audit::log('settings.update', 'setting', $key, 'success', ['old' => $old, 'new' => $value]);
    }

    public static function reset(): void
    {
        self::$cache = null;
    }
}
