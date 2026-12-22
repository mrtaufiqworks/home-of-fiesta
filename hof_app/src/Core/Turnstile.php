<?php
declare(strict_types=1);

namespace Hof\Core;

/**
 * Cloudflare Turnstile server-side validation (Siteverify).
 * Checks success, hostname, action, token age and reuse. Fails closed.
 */
final class Turnstile
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
    public const TEST_PASS_TOKEN = 'XXXX.DUMMY.TOKEN.XXXX';

    public static function siteKey(): string
    {
        return (string) Env::get('TURNSTILE_SITE_KEY', '1x00000000000000000000AA');
    }

    public static function mode(): string
    {
        return (string) Env::get('TURNSTILE_MODE', 'enforce');
    }

    /** @return true|string  true on success, otherwise an error code */
    public static function verify(?string $token, string $expectedAction, string $remoteIp): bool|string
    {
        if (!is_string($token) || $token === '' || strlen($token) > 2048) {
            return 'missing';
        }
        $hash = hash('sha256', $token);
        if (Db::value('SELECT 1 FROM turnstile_tokens WHERE token_hash = ?', [$hash])) {
            return 'reused';
        }

        if (self::mode() === 'test') {
            // Offline test mode (never allowed in production — enforced by Config::validate()).
            if (Config::isProduction()) {
                return 'misconfigured';
            }
            $ok = $token === self::TEST_PASS_TOKEN || str_starts_with($token, 'test-pass-');
            if ($ok && $token !== self::TEST_PASS_TOKEN) {
                Db::run('INSERT INTO turnstile_tokens (token_hash, used_at) VALUES (?, ?)', [$hash, Clock::nowString()]);
            }
            return $ok ? true : 'invalid';
        }

        $secret = Env::get('TURNSTILE_SECRET_KEY');
        if ($secret === null) {
            return 'misconfigured';
        }
        $ch = curl_init(self::VERIFY_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'secret'          => $secret,
                'response'        => $token,
                'remoteip'        => $remoteIp,
                'idempotency_key' => Crypto::uuid(),
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
        ]);
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($raw === false || $code !== 200) {
            Audit::security('turnstile_unavailable', 'medium', ['http' => $code]);
            return 'unavailable';
        }
        $res = json_decode((string) $raw, true);
        if (!is_array($res) || ($res['success'] ?? false) !== true) {
            return 'invalid';
        }
        $hostOk = in_array(strtolower((string) ($res['hostname'] ?? '')), Config::hosts(), true);
        $actionOk = ($res['action'] ?? '') === $expectedAction;
        $ts = strtotime((string) ($res['challenge_ts'] ?? '')) ?: 0;
        if (!$hostOk || !$actionOk || abs(time() - $ts) > 300) {
            Audit::security('turnstile_mismatch', 'medium', ['host_ok' => $hostOk, 'action_ok' => $actionOk]);
            return 'invalid';
        }
        Db::run('INSERT IGNORE INTO turnstile_tokens (token_hash, used_at) VALUES (?, ?)', [$hash, Clock::nowString()]);
        return true;
    }

    public static function message(string $code): string
    {
        return $code === 'unavailable'
            ? 'Pengesahan keselamatan tidak dapat dibuat buat masa ini. Sila cuba semula.'
            : 'Pengesahan keselamatan gagal. Sila cuba semula.';
    }
}
