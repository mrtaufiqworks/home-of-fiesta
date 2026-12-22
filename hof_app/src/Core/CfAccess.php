<?php
declare(strict_types=1);

namespace Hof\Core;

/**
 * Optional Cloudflare Access (Zero Trust) JWT validation for /admin.
 * Enabled when CF_ACCESS_TEAM_DOMAIN and CF_ACCESS_AUD are set.
 * This is an ADDITIONAL layer — application login + MFA + RBAC always remain in force.
 */
final class CfAccess
{
    public static function enabled(): bool
    {
        return Env::get('CF_ACCESS_TEAM_DOMAIN') !== null && Env::get('CF_ACCESS_AUD') !== null;
    }

    public static function enforce(Request $req): void
    {
        if (!self::enabled()) {
            return;
        }
        $jwt = $req->header('Cf-Access-Jwt-Assertion') ?? '';
        if (!self::validate($jwt)) {
            Audit::security('cf_access_rejected', 'medium');
            throw new HttpException(403, 'Akses ditolak.');
        }
    }

    public static function validate(string $jwt): bool
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return false;
        }
        try {
            $header = json_decode(Crypto::b64ud($parts[0]), true, 8, JSON_THROW_ON_ERROR);
            $claims = json_decode(Crypto::b64ud($parts[1]), true, 8, JSON_THROW_ON_ERROR);
            $sig = Crypto::b64ud($parts[2]);
        } catch (\Throwable) {
            return false;
        }
        if (($header['alg'] ?? '') !== 'RS256' || !isset($header['kid'])) {
            return false;
        }
        $pem = self::certs()[$header['kid']] ?? null;
        if ($pem === null) {
            return false;
        }
        if (openssl_verify($parts[0] . '.' . $parts[1], $sig, $pem, OPENSSL_ALGO_SHA256) !== 1) {
            return false;
        }
        $team = 'https://' . Env::get('CF_ACCESS_TEAM_DOMAIN');
        $aud = (array) ($claims['aud'] ?? []);
        $now = time();
        return ($claims['iss'] ?? '') === $team
            && in_array(Env::get('CF_ACCESS_AUD'), $aud, true)
            && (int) ($claims['exp'] ?? 0) > $now - 30
            && (int) ($claims['nbf'] ?? $claims['iat'] ?? 0) <= $now + 30;
    }

    /** kid => PEM, cached for 1 hour in private storage. */
    private static function certs(): array
    {
        $cache = HOF_ROOT . '/storage/cache/cf-access-certs.json';
        if (is_file($cache) && time() - filemtime($cache) < 3600) {
            $d = json_decode((string) file_get_contents($cache), true);
            if (is_array($d)) {
                return $d;
            }
        }
        $url = 'https://' . Env::get('CF_ACCESS_TEAM_DOMAIN') . '/cdn-cgi/access/certs';
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS]);
        $raw = curl_exec($ch);
        curl_close($ch);
        $out = [];
        $d = is_string($raw) ? json_decode($raw, true) : null;
        foreach (($d['public_certs'] ?? []) as $c) {
            if (isset($c['kid'], $c['cert'])) {
                $out[$c['kid']] = $c['cert'];
            }
        }
        if ($out) {
            file_put_contents($cache, json_encode($out), LOCK_EX);
        }
        return $out;
    }
}
