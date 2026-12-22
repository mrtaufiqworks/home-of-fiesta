<?php
declare(strict_types=1);

namespace Hof\Core;

/** Synchronizer-token CSRF protection + Origin/Referer verification. */
final class Csrf
{
    public static function token(): string
    {
        Session::start();
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = Crypto::randomToken(32);
        }
        return $_SESSION['_csrf'];
    }

    public static function rotate(): void
    {
        $_SESSION['_csrf'] = Crypto::randomToken(32);
    }

    public static function verify(Request $req): void
    {
        Session::start();
        $sent = $req->header('X-CSRF-Token') ?? $req->input('_csrf') ?? '';
        $expected = $_SESSION['_csrf'] ?? '';
        if ($expected === '' || !is_string($sent) || !hash_equals($expected, $sent)) {
            throw new HttpException(419, 'Sesi telah tamat. Sila muat semula halaman.');
        }
        // Defence in depth: same-origin check when the browser sends Origin.
        $origin = $req->header('Origin');
        if ($origin !== null && $origin !== 'null') {
            $host = strtolower((string) parse_url($origin, PHP_URL_HOST));
            if (!in_array($host, Config::hosts(), true)) {
                throw new HttpException(403, 'Permintaan ditolak.');
            }
        }
        $site = $req->header('Sec-Fetch-Site');
        if ($site !== null && !in_array($site, ['same-origin', 'none'], true)) {
            throw new HttpException(403, 'Permintaan ditolak.');
        }
    }
}
