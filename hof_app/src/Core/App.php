<?php
declare(strict_types=1);

namespace Hof\Core;

/** Front controller: host checks, origin protection, routing, CSRF, error handling. */
final class App
{
    private static string $basePath = '';
    private static string $publicDir = '';

    public static function basePath(): string
    {
        return self::$basePath;
    }

    public static function publicDir(): string
    {
        return self::$publicDir;
    }

    public static function boot(string $publicDir): void
    {
        self::$publicDir = $publicDir;
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $base = str_ends_with($script, '/index.php') ? rtrim(dirname($script), '/') : '';
        self::$basePath = ($base === '.' ? '' : $base);
        $forced = Env::get('APP_BASE_PATH');
        if ($forced !== null) {
            self::$basePath = rtrim($forced, '/');
        }
    }

    public static function handle(): void
    {
        $req = new Request();
        Audit::setRequest($req);
        try {
            $res = self::dispatch($req);
        } catch (HttpException $e) {
            $res = self::errorResponse($req, $e->status, $e->getMessage(), $e->extra);
        } catch (\Throwable $e) {
            error_log(sprintf('[%s] %s: %s in %s:%d', $req->correlationId, get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()));
            $msg = Config::debug() ? $e->getMessage() : 'Ralat sistem. Sila cuba sebentar lagi.';
            $res = self::errorResponse($req, 500, $msg, ['ref' => $req->correlationId]);
        }
        $res->headers['X-Request-Id'] = $req->correlationId;
        SecurityHeaders::apply($res, true)->send();
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } elseif (function_exists('litespeed_finish_request')) {
            litespeed_finish_request();
        }
        Deferred::run();
    }

    private static function dispatch(Request $req): Response
    {
        // 1) Host header validation (prevents host-header injection / cache poisoning)
        if (PHP_SAPI !== 'cli' && !in_array($req->host(), Config::hosts(), true)) {
            throw new HttpException(400, 'Permintaan tidak sah.');
        }
        // 2) Origin protection: Cloudflare transform rule injects a shared secret header.
        $originSecret = Env::get('ORIGIN_SHARED_SECRET');
        if ($originSecret !== null) {
            $got = $req->header('X-Origin-Auth') ?? '';
            if (!hash_equals($originSecret, $got)) {
                Audit::security('direct_origin_access', 'medium');
                throw new HttpException(403, 'Akses ditolak.');
            }
        }
        if (Env::bool('ORIGIN_REQUIRE_CLOUDFLARE') && !ClientIp::isCloudflare((string) ($_SERVER['REMOTE_ADDR'] ?? ''))) {
            Audit::security('direct_origin_access', 'medium', ['by' => 'ip']);
            throw new HttpException(403, 'Akses ditolak.');
        }
        // 3) Method allow-list
        if (!in_array($req->method, ['GET', 'POST', 'HEAD'], true)) {
            throw new HttpException(405, 'Kaedah tidak dibenarkan.');
        }
        // 4) Body size limit (uploads handled separately)
        $len = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($len > 6 * 1024 * 1024) {
            throw new HttpException(413, 'Permintaan terlalu besar.');
        }

        $routes = require HOF_ROOT . '/src/routes.php';
        $method = $req->method === 'HEAD' ? 'GET' : $req->method;
        $allowed = false;
        foreach ($routes as [$m, $pattern, $handler, $opts]) {
            if (!preg_match('#^' . $pattern . '$#', $req->path, $mm)) {
                continue;
            }
            $allowed = true;
            if ($m !== $method) {
                continue;
            }
            $req->params = array_filter($mm, 'is_string', ARRAY_FILTER_USE_KEY);
            if (str_starts_with($req->path, '/admin')) {
                CfAccess::enforce($req);
            }
            if (($opts['session'] ?? true) === true) {
                Session::start();
            }
            if ($method === 'POST' && ($opts['csrf'] ?? true)) {
                Csrf::verify($req);
            }
            $guard = $opts['auth'] ?? null;
            if ($guard === 'captain') {
                Auth::requireCaptain();
            } elseif (is_string($guard) && str_starts_with($guard, 'admin')) {
                Auth::requireAdmin(substr($guard, 6) ?: null);
                $a = Auth::admin();
                if ($a['must_change_password'] && !str_starts_with($req->path, '/admin/akaun') && $req->path !== '/admin/log-keluar') {
                    return Response::redirect('/admin/akaun?wajib=1');
                }
            }
            [$class, $fn] = $handler;
            return (new $class())->$fn($req);
        }
        throw new HttpException($allowed ? 405 : 404, $allowed ? 'Kaedah tidak dibenarkan.' : 'Halaman tidak dijumpai.');
    }

    public static function errorResponse(Request $req, int $status, string $message, array $extra = []): Response
    {
        if ($req->isJson()) {
            $body = ['ok' => false, 'error' => $message];
            foreach (['errors', 'code', 'ref', 'stepup'] as $k) {
                if (isset($extra[$k])) {
                    $body[$k] = $extra[$k];
                }
            }
            $r = Response::json($body, $status);
            if ($status === 429) {
                $r->headers['Retry-After'] = (string) ($extra['retry_after'] ?? 60);
            }
            return $r;
        }
        if ($status === 401) {
            return Response::redirect(str_starts_with($req->path, '/admin') ? '/admin/log-masuk' : '/asf2027/profiling/masuk');
        }
        if ($status === 428 && !empty($extra['stepup'])) {
            $next = $req->path;
            if ($req->method !== 'GET') {
                // Return to the page the form was on (same-origin Referer only).
                $ref = (string) ($req->header('Referer') ?? '');
                $host = strtolower((string) parse_url($ref, PHP_URL_HOST));
                $refPath = (string) parse_url($ref, PHP_URL_PATH);
                if (self::$basePath !== '' && str_starts_with($refPath, self::$basePath)) {
                    $refPath = substr($refPath, strlen(self::$basePath));
                }
                $next = (in_array($host, Config::hosts(), true) && str_starts_with($refPath, '/admin')) ? $refPath : '/admin';
            }
            return Response::redirect('/admin/sahkan-semula?next=' . rawurlencode($next));
        }
        try {
            Session::start();
        } catch (\Throwable) {
        }
        $html = View::render('errors/error', [
            'status' => $status,
            'message' => $message ?: 'Ralat.',
            'ref' => $extra['ref'] ?? null,
            'title' => 'Ralat ' . $status,
        ], 'layouts/public');
        return Response::html($html, $status);
    }
}
