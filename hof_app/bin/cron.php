<?php
declare(strict_types=1);

// Scheduled jobs — run every 5 minutes from cPanel > Cron Jobs, e.g.:
//   */5 * * * * /usr/local/bin/php /home/cpaneluser/hof_app/bin/cron.php >/dev/null 2>&1
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../bootstrap.php';

use Hof\Core\Clock;
use Hof\Core\Db;
use Hof\Core\RateLimiter;
use Hof\Services\Mailer;
use Hof\Services\OtpService;
use Hof\Services\ProfileService;

$lock = fopen(HOF_ROOT . '/storage/tmp/cron.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    exit(0); // another run in progress
}
$out = [];
$out['mail'] = Mailer::process(100);
$out['otp_purged'] = OtpService::purgeExpired();
$out['corrections_expired'] = \Hof\Services\CorrectionService::expireDue();
$out['rate_purged'] = RateLimiter::purge();
$out['sessions_purged'] = Db::run('DELETE FROM sessions WHERE last_activity < ?', [time() - 43200])->rowCount();
$out['turnstile_purged'] = Db::run('DELETE FROM turnstile_tokens WHERE used_at < ?', [Clock::now()->modify('-2 days')->format('Y-m-d H:i:s')])->rowCount();
$out['idem_purged'] = Db::run('DELETE FROM idempotency_keys WHERE created_at < ?', [Clock::now()->modify('-7 days')->format('Y-m-d H:i:s')])->rowCount();
// Sent mail: drop encrypted payloads after 30 days (keep delivery metadata only)
$out['outbox_scrubbed'] = Db::run("UPDATE notification_outbox SET payload_enc = '' WHERE status = 'sent' AND sent_at < ? AND payload_enc <> ''", [Clock::now()->modify('-30 days')->format('Y-m-d H:i:s')])->rowCount();
// Hourly: abandoned drafts
if ((int) date('i') < 5) {
    $out['drafts_deleted'] = ProfileService::purgeAbandonedDrafts();
}
if (in_array('-v', $argv, true)) {
    echo json_encode($out, JSON_PRETTY_PRINT), "\n";
}
flock($lock, LOCK_UN);
