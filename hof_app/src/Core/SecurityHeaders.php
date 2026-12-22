<?php
declare(strict_types=1);

namespace Hof\Core;

final class SecurityHeaders
{
    public static function apply(Response $res, bool $allowTurnstile = true): Response
    {
        $nonce = View::nonce();
        $cf = $allowTurnstile ? ' https://challenges.cloudflare.com' : '';
        $csp = [
            "default-src 'self'",
            "script-src 'self' 'nonce-$nonce'$cf",
            "style-src 'self'",
            "img-src 'self' data: blob:",
            "font-src 'self'",
            "connect-src 'self'",
            "frame-src 'self'" . ($allowTurnstile ? ' https://challenges.cloudflare.com' : ''),
            "object-src 'none'",
            "base-uri 'none'",
            "form-action 'self'",
            "frame-ancestors 'none'",
            "manifest-src 'self'",
            "worker-src 'self'",
        ];
        if (Config::secureCookies()) {
            $csp[] = 'upgrade-insecure-requests';
        }
        $headerName = Env::bool('CSP_REPORT_ONLY') ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';
        $defaults = [
            $headerName                     => implode('; ', $csp),
            'X-Content-Type-Options'        => 'nosniff',
            'Referrer-Policy'               => 'strict-origin-when-cross-origin',
            'Permissions-Policy'            => 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()',
            'Cross-Origin-Opener-Policy'    => 'same-origin',
            'Cross-Origin-Resource-Policy'  => 'same-origin',
            'X-Frame-Options'               => 'DENY',
            'Cache-Control'                 => 'no-store, private, max-age=0',
            'Pragma'                        => 'no-cache',
        ];
        if (Config::secureCookies() && Env::bool('HSTS_ENABLED')) {
            $defaults['Strict-Transport-Security'] = 'max-age=' . Env::int('HSTS_MAX_AGE', 31536000) . (Env::bool('HSTS_SUBDOMAINS') ? '; includeSubDomains' : '');
        }
        foreach ($defaults as $k => $v) {
            if (!isset($res->headers[$k]) && !($k === $headerName && isset($res->headers['Content-Security-Policy']))) {
                $res->headers[$k] = $v;
            }
        }
        return $res;
    }
}
