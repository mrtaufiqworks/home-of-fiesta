<?php
declare(strict_types=1);

namespace Hof\Core;

/**
 * Determines client IP. Forwarded headers (CF-Connecting-IP) are trusted ONLY when the
 * TCP peer (REMOTE_ADDR) is inside the published Cloudflare ranges.
 */
final class ClientIp
{
    private static ?string $cached = null;
    private static ?array $ranges = null;

    public static function get(): string
    {
        if (self::$cached !== null) {
            return self::$cached;
        }
        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $ip = $remote;
        if (Env::bool('TRUST_CLOUDFLARE', true) && self::isCloudflare($remote)) {
            $cf = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '';
            if (is_string($cf) && filter_var($cf, FILTER_VALIDATE_IP)) {
                $ip = $cf;
            }
        }
        return self::$cached = $ip;
    }

    public static function isCloudflare(string $ip): bool
    {
        foreach (self::ranges() as $cidr) {
            if (self::inCidr($ip, $cidr)) {
                return true;
            }
        }
        return false;
    }

    public static function ranges(): array
    {
        if (self::$ranges === null) {
            $file = HOF_ROOT . '/config/cloudflare-ips.txt';
            $lines = is_file($file) ? file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
            self::$ranges = array_values(array_filter(array_map('trim', $lines), fn ($l) => $l !== '' && $l[0] !== '#'));
        }
        return self::$ranges;
    }

    public static function inCidr(string $ip, string $cidr): bool
    {
        [$net, $bits] = explode('/', $cidr) + [1 => null];
        $ipBin = @inet_pton($ip);
        $netBin = @inet_pton($net);
        if ($ipBin === false || $netBin === false || strlen($ipBin) !== strlen($netBin)) {
            return false;
        }
        $bits = $bits === null ? strlen($ipBin) * 8 : (int) $bits;
        $bytes = intdiv($bits, 8);
        if (substr($ipBin, 0, $bytes) !== substr($netBin, 0, $bytes)) {
            return false;
        }
        $rem = $bits % 8;
        if ($rem === 0) {
            return true;
        }
        $mask = (0xFF << (8 - $rem)) & 0xFF;
        return (ord($ipBin[$bytes]) & $mask) === (ord($netBin[$bytes]) & $mask);
    }

    public static function reset(): void
    {
        self::$cached = null;
    }
}
