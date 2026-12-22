<?php
declare(strict_types=1);

namespace Hof\Core;

/**
 * Fixed-window rate limiter backed by the database — works on any hosting plan,
 * independent of Cloudflare.
 */
final class RateLimiter
{
    /** Returns true if allowed (and counts the hit). */
    public static function hit(string $bucket, int $max, int $windowSec): bool
    {
        $now = time();
        $window = $now - ($now % $windowSec);
        $key = hash('sha256', $bucket);
        Db::run(
            'INSERT INTO rate_limits (rkey, window_start, hits, expires_at) VALUES (?,?,1,?)
             ON DUPLICATE KEY UPDATE hits = hits + 1',
            [$key, $window, $window + $windowSec]
        );
        $hits = (int) Db::value('SELECT hits FROM rate_limits WHERE rkey = ? AND window_start = ?', [$key, $window]);
        return $hits <= $max;
    }

    /** Throw 429 when exceeded. */
    public static function enforce(string $bucket, int $max, int $windowSec, string $message = 'Terlalu banyak cubaan. Sila cuba sebentar lagi.'): void
    {
        if (!self::hit($bucket, $max, $windowSec)) {
            Audit::security('rate_limited', 'low', ['bucket' => explode('|', $bucket)[0]]);
            throw new HttpException(429, $message, ['retry_after' => $windowSec]);
        }
    }

    public static function purge(): int
    {
        return Db::run('DELETE FROM rate_limits WHERE expires_at < ?', [time() - 60])->rowCount();
    }
}
