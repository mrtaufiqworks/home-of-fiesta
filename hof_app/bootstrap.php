<?php
declare(strict_types=1);

/**
 * Home of FIESTA — application bootstrap.
 * This directory (hof_app) must live OUTSIDE the public web root.
 */

define('HOF_ROOT', __DIR__);
define('HOF_START', microtime(true));

// --- Autoloader (no Composer required on the server) -----------------------
spl_autoload_register(static function (string $class): void {
    static $map = [
        'Hof\\'                          => HOF_ROOT . '/src/',
        'PHPMailer\\PHPMailer\\'         => HOF_ROOT . '/vendor/lib/phpmailer/',
        'chillerlan\\QRCode\\'           => HOF_ROOT . '/vendor/lib/qrcode/',
        'chillerlan\\Settings\\'         => HOF_ROOT . '/vendor/lib/settings/',
    ];
    foreach ($map as $prefix => $dir) {
        if (strncmp($class, $prefix, strlen($prefix)) === 0) {
            $file = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
            }
            return;
        }
    }
    if ($class === 'FPDF') {
        if (!defined('FPDF_FONTPATH')) {
            define('FPDF_FONTPATH', HOF_ROOT . '/vendor/lib/fpdf/font/');
        }
        require HOF_ROOT . '/vendor/lib/fpdf/fpdf.php';
    }
});

require HOF_ROOT . '/src/helpers.php';

\Hof\Core\Env::load(getenv('HOF_ENV_FILE') ?: HOF_ROOT . '/.env');
\Hof\Core\Config::validate();

date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', HOF_ROOT . '/storage/logs/php-error.log');
ini_set('expose_php', '0');
error_reporting(E_ALL);

set_error_handler(static function (int $no, string $str, string $file, int $line): bool {
    if (!(error_reporting() & $no)) {
        return false;
    }
    throw new \ErrorException($str, 0, $no, $file, $line);
});
