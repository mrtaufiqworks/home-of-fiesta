<?php
declare(strict_types=1);

/*
 * Home of FIESTA — public front controller.
 * The application code lives ONE LEVEL ABOVE this public folder:
 *   /home/cpaneluser/homeoffiesta.my/  -> this file (public)
 *   /home/cpaneluser/hof_app/          -> private application (not web-accessible)
 */

if (PHP_SAPI === 'cli-server') {
    $f = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($f !== __DIR__ . '/' && is_file($f) && !str_ends_with($f, '.php')) {
        return false;
    }
}

$appDir = getenv('HOF_APP_DIR') ?: dirname(__DIR__) . '/hof_app';
require $appDir . '/bootstrap.php';

\Hof\Core\App::boot(__DIR__);
\Hof\Core\App::handle();
