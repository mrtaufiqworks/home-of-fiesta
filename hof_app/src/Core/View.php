<?php
declare(strict_types=1);

namespace Hof\Core;

/** Plain-PHP templates. All dynamic output must go through e(). */
final class View
{
    private static ?string $nonce = null;
    private static array $shared = [];

    public static function nonce(): string
    {
        return self::$nonce ??= Crypto::b64u(random_bytes(18));
    }

    public static function share(string $k, mixed $v): void
    {
        self::$shared[$k] = $v;
    }

    public static function render(string $template, array $data = [], ?string $layout = 'layouts/public'): string
    {
        $content = self::partial($template, $data);
        if ($layout === null) {
            return $content;
        }
        return self::partial($layout, array_merge($data, ['content' => $content]));
    }

    public static function partial(string $__template, array $__vars = []): string
    {
        if (!preg_match('#^[a-z0-9_/-]+$#', $__template)) {
            throw new \InvalidArgumentException('Bad template name');
        }
        $__file = HOF_ROOT . '/views/' . $__template . '.php';
        if (!is_file($__file)) {
            throw new \RuntimeException('Template not found: ' . $__template);
        }
        extract(array_merge(self::$shared, $__vars), EXTR_SKIP);
        unset($__vars);
        ob_start();
        try {
            include $__file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
