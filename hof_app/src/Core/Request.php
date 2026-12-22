<?php
declare(strict_types=1);

namespace Hof\Core;

final class Request
{
    public string $method;
    public string $path;
    public array $params = [];
    private ?array $json = null;
    public string $correlationId;

    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = rawurldecode((string) parse_url($uri, PHP_URL_PATH));
        $base = App::basePath();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        $path = '/' . trim($path, '/');
        $this->path = $path;
        $this->correlationId = bin2hex(random_bytes(8));
    }

    /** Single scalar query/post value — arrays rejected (HTTP parameter pollution). */
    public function input(string $key, ?string $default = null): ?string
    {
        $src = $this->method === 'GET' ? $_GET : $_POST;
        $v = $src[$key] ?? null;
        if ($v === null || is_array($v)) {
            return $default;
        }
        return (string) $v;
    }

    public function query(string $key, ?string $default = null): ?string
    {
        $v = $_GET[$key] ?? null;
        return (is_string($v) && $v !== '') ? $v : $default;
    }

    public function postArray(string $key): array
    {
        $v = $_POST[$key] ?? [];
        return is_array($v) ? array_values(array_filter($v, 'is_string')) : [];
    }

    public function json(): array
    {
        if ($this->json === null) {
            $ct = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
            if (!str_starts_with($ct, 'application/json')) {
                throw new HttpException(415, 'Jenis kandungan tidak disokong.');
            }
            $raw = file_get_contents('php://input', false, null, 0, 256 * 1024 + 1);
            if ($raw === false || strlen($raw) > 256 * 1024) {
                throw new HttpException(413, 'Permintaan terlalu besar.');
            }
            try {
                $data = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                throw new HttpException(400, 'Permintaan tidak sah.');
            }
            if (!is_array($data)) {
                throw new HttpException(400, 'Permintaan tidak sah.');
            }
            $this->json = $data;
        }
        return $this->json;
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        $v = $_SERVER[$key] ?? null;
        return is_string($v) ? $v : null;
    }

    public function isJson(): bool
    {
        return str_starts_with($this->path, '/api/')
            || str_contains(strtolower($this->header('Accept') ?? ''), 'application/json');
    }

    public function ip(): string
    {
        return ClientIp::get();
    }

    public function ipHash(): string
    {
        return substr(Crypto::mac('ip|' . $this->ip()), 0, 32);
    }

    public function host(): string
    {
        return strtolower((string) preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
    }
}
