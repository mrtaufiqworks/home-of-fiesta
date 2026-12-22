<?php
declare(strict_types=1);

/**
 * First-time installer (CLI only).
 *   php bin/install.php            → creates .env from .env.example with fresh random keys (if missing)
 *   php bin/install.php --local    → same, but pre-configured for local XAMPP testing
 * Then edit .env (DB, SMTP, Turnstile) and run: php bin/migrate.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__);
$env = $root . '/.env';
if (is_file($env)) {
    echo ".env already exists — not overwritten.\n";
    exit(0);
}
$tpl = (string) file_get_contents($root . '/.env.example');
$b64 = static fn () => base64_encode(random_bytes(32));
$tpl = str_replace('ENC_KEYS=1:GENERATE_ME', 'ENC_KEYS=1:' . $b64(), $tpl);
foreach (['BIDX_KEY', 'OTP_KEY', 'APP_SECRET'] as $k) {
    $tpl = str_replace("$k=GENERATE_ME", "$k=" . $b64(), $tpl);
}
$token = bin2hex(random_bytes(24));
$tpl = str_replace('SETUP_TOKEN=', 'SETUP_TOKEN=' . $token, $tpl);

if (in_array('--local', $argv, true)) {
    $repl = [
        'APP_ENV=production' => 'APP_ENV=local',
        'APP_URL=https://homeoffiesta.my' => 'APP_URL=http://localhost',
        'APP_HOSTS=homeoffiesta.my,www.homeoffiesta.my' => 'APP_HOSTS=localhost,127.0.0.1',
        'DB_NAME=cpaneluser_hof' => 'DB_NAME=hof_local',
        'DB_USER=cpaneluser_hofapp' => 'DB_USER=root',
        'DB_PASS=CHANGE_ME' => 'DB_PASS=',
        'TURNSTILE_MODE=enforce' => 'TURNSTILE_MODE=test',
        'MAIL_TRANSPORT=smtp' => 'MAIL_TRANSPORT=file',
        'TRUST_CLOUDFLARE=true' => 'TRUST_CLOUDFLARE=false',
    ];
    $tpl = strtr($tpl, $repl);
    $tpl .= "\nAPP_BASE_PATH=/hof/homeoffiesta.my\n";
}
file_put_contents($env, $tpl, LOCK_EX);
@chmod($env, 0600);
echo "Created .env with fresh keys.\n";
echo "IMPORTANT: back up the key lines (ENC_KEYS, BIDX_KEY, OTP_KEY, APP_SECRET) offline. Losing them makes encrypted data unrecoverable.\n";
echo "First-run setup token (for /admin/persediaan): $token\n";
echo "Next: edit .env, then run: php bin/migrate.php\n";
