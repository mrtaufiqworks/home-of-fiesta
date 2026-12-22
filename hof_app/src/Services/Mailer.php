<?php
declare(strict_types=1);

namespace Hof\Services;

use Hof\Core\Clock;
use Hof\Core\Config;
use Hof\Core\Crypto;
use Hof\Core\Db;
use Hof\Core\Deferred;
use Hof\Core\Env;
use Hof\Core\View;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Transactional outbox. Messages are queued inside the business transaction and delivered
 * separately, so a mail failure never loses a submission. Payloads are encrypted at rest.
 */
final class Mailer
{
    public const TEMPLATES = ['otp', 'submitted', 'campaign', 'admin_notice'];

    public static function queue(string $to, string $template, string $subject, array $data, int $priority = 5, ?string $dedupe = null, ?int $profileId = null, ?int $campaignId = null): ?int
    {
        if (!in_array($template, self::TEMPLATES, true)) {
            throw new \InvalidArgumentException('Unknown template');
        }
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        try {
            return Db::insert('notification_outbox', [
                'recipient_enc'   => Crypto::encrypt($to, 'outbox.recipient'),
                'template'        => $template,
                'subject'         => mb_substr($subject, 0, 190),
                'payload_enc'     => Crypto::encrypt(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'outbox.payload'),
                'priority'        => $priority,
                'status'          => 'pending',
                'next_attempt_at' => Clock::nowString(),
                'campaign_id'     => $campaignId,
                'profile_id'      => $profileId,
                'dedupe_key'      => $dedupe,
                'created_at'      => Clock::nowString(),
            ]);
        } catch (\PDOException $e) {
            if (Db::isDuplicate($e)) {
                return null; // duplicate notification prevented
            }
            throw $e;
        }
    }

    /** Deliver soon after the HTTP response is flushed (cron is the safety net). */
    public static function flushSoon(int $limit = 5): void
    {
        Deferred::add(static fn () => self::process($limit));
    }

    /** @return array{sent:int,failed:int} */
    public static function process(int $limit = 50): array
    {
        $sent = $failed = 0;
        $now = Clock::nowString();
        $ids = array_column(Db::all(
            "SELECT id FROM notification_outbox
             WHERE (status = 'pending' AND next_attempt_at <= ?) OR (status = 'sending' AND locked_until < ?)
             ORDER BY priority ASC, id ASC LIMIT " . max(1, min(200, $limit)),
            [$now, $now]
        ), 'id');
        foreach ($ids as $id) {
            $claimed = Db::run(
                "UPDATE notification_outbox SET status = 'sending', locked_until = ?, attempts = attempts + 1
                 WHERE id = ? AND (status = 'pending' OR (status = 'sending' AND locked_until < ?))",
                [Clock::now()->modify('+3 minutes')->format('Y-m-d H:i:s'), $id, $now]
            )->rowCount();
            if ($claimed !== 1) {
                continue;
            }
            $row = Db::one('SELECT * FROM notification_outbox WHERE id = ?', [$id]);
            try {
                $to = (string) Crypto::decrypt($row['recipient_enc'], 'outbox.recipient');
                $data = json_decode((string) Crypto::decrypt($row['payload_enc'], 'outbox.payload'), true, 16, JSON_THROW_ON_ERROR);
                [$html, $text] = self::render($row['template'], $row['subject'], $data);
                self::transport($to, $row['subject'], $html, $text);
                $upd = ['status' => 'sent', 'sent_at' => Clock::nowString(), 'last_error' => null, 'locked_until' => null];
                if ($row['template'] === 'otp') {
                    // Never retain OTP codes after delivery.
                    $upd['payload_enc'] = Crypto::encrypt('{}', 'outbox.payload');
                }
                Db::update('notification_outbox', $upd, 'id = ?', [$id]);
                $sent++;
            } catch (\Throwable $e) {
                $attempts = (int) $row['attempts'];
                $final = $attempts >= 6 || $row['template'] === 'otp' && $attempts >= 2;
                Db::update('notification_outbox', [
                    'status'          => $final ? 'failed' : 'pending',
                    'next_attempt_at' => Clock::now()->modify('+' . (2 ** $attempts) . ' minutes')->format('Y-m-d H:i:s'),
                    'last_error'      => mb_substr(preg_replace('/\S+@\S+/', '[email]', $e->getMessage()), 0, 250),
                    'locked_until'    => null,
                ], 'id = ?', [$id]);
                error_log('[mail] delivery failed for outbox #' . $id . ': ' . get_class($e));
                $failed++;
            }
        }
        return ['sent' => $sent, 'failed' => $failed];
    }

    /**
     * Send a test email immediately (bypassing the queue) and report the outcome.
     * @return array{ok:bool,ms:int,error:?string,log:string[]}
     */
    public static function test(string $to, string $adminName): array
    {
        $log = [];
        $t0 = microtime(true);
        $subject = 'Ujian E-mel Home of FIESTA';
        $data = [
            'heading'   => 'Ujian E-mel Berjaya',
            'message'   => "E-mel ini dihantar daripada menu Uji E-mel oleh {$adminName} pada " . fmt_my(Clock::now(), 'j M Y, g:i:s A') . ".\n\nJika anda menerima e-mel ini, tetapan SMTP sistem berfungsi dengan baik. Semak juga sama ada e-mel ini masuk ke Peti Masuk atau folder Spam.",
            'preheader' => 'Tetapan e-mel sistem berfungsi.',
        ];
        $ok = true;
        $error = null;
        try {
            [$html, $text] = self::render('admin_notice', $subject, $data);
            self::transport($to, $subject, $html, $text, static function (string $l) use (&$log) {
                $log[] = $l;
            });
        } catch (\Throwable $e) {
            $ok = false;
            $error = mb_substr((string) preg_replace('/(pass(word)?|PASS)\S*/i', '[disembunyikan]', $e->getMessage()), 0, 400);
        }
        // Record the test in the email log as well.
        try {
            Db::insert('notification_outbox', [
                'recipient_enc'   => Crypto::encrypt($to, 'outbox.recipient'),
                'template'        => 'admin_notice',
                'subject'         => $subject,
                'payload_enc'     => Crypto::encrypt(json_encode($data, JSON_UNESCAPED_UNICODE), 'outbox.payload'),
                'priority'        => 9,
                'status'          => $ok ? 'sent' : 'failed',
                'attempts'        => 1,
                'next_attempt_at' => Clock::nowString(),
                'last_error'      => $error ? mb_substr($error, 0, 250) : null,
                'dedupe_key'      => null,
                'created_at'      => Clock::nowString(),
                'sent_at'         => $ok ? Clock::nowString() : null,
            ]);
        } catch (\Throwable) {
        }
        return ['ok' => $ok, 'ms' => (int) ((microtime(true) - $t0) * 1000), 'error' => $error, 'log' => $log];
    }

    /** @return array{0:string,1:string} html, text */
    public static function render(string $template, string $subject, array $data): array
    {
        if (!in_array($template, self::TEMPLATES, true)) {
            throw new \InvalidArgumentException('Unknown template');
        }
        $body = View::partial('emails/' . $template, $data);
        $html = View::partial('emails/layout', [
            'subject'   => $subject,
            'preheader' => (string) ($data['preheader'] ?? ''),
            'body'      => $body,
            'logoUrl'   => Env::get('MAIL_LOGO_URL'),
            'siteUrl'   => Config::appUrl(),
            'contact'   => Settings::get('contact_email', ''),
        ]);
        return [$html, self::toText($body)];
    }

    public static function toText(string $html): string
    {
        $t = preg_replace('#<(br|/p|/tr|/h[1-6]|/div|/li)[^>]*>#i', "\n", $html);
        $t = preg_replace('#<a [^>]*href="([^"]+)"[^>]*>(.*?)</a>#is', '$2 ($1)', (string) $t);
        $t = html_entity_decode(strip_tags((string) $t), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $t = preg_replace("/[ \t]+/", ' ', $t);
        return trim((string) preg_replace("/\n\s*\n+/", "\n\n", (string) $t));
    }

    private static function transport(string $to, string $subject, string $html, string $text, ?\Closure $debug = null): void
    {
        $mode = Env::get('MAIL_TRANSPORT', 'smtp');
        if ($mode === 'file') {
            if (Config::isProduction() || Config::env() === 'staging') {
                throw new \RuntimeException('File mail transport is disabled in production.');
            }
            $dir = HOF_ROOT . '/storage/mail_dev';
            $mt = microtime(true);
            $name = date('Ymd-His', (int) $mt) . sprintf('-%06d-', (int) (($mt - floor($mt)) * 1e6)) . bin2hex(random_bytes(3)) . '.html';
            file_put_contents("$dir/$name", "<!-- To: " . htmlspecialchars($to) . " | Subject: " . htmlspecialchars($subject) . " -->\n" . $html, LOCK_EX);
            file_put_contents("$dir/last.json", json_encode(['to' => $to, 'subject' => $subject, 'text' => $text, 'file' => $name]), LOCK_EX);
            return;
        }
        if ($mode !== 'smtp') {
            throw new \RuntimeException('Unknown MAIL_TRANSPORT');
        }
        $m = new PHPMailer(true);
        $m->isSMTP();
        $m->Host = (string) Env::get('SMTP_HOST');
        $m->Port = Env::int('SMTP_PORT', 465);
        $m->SMTPAuth = true;
        $m->Username = (string) Env::get('SMTP_USER');
        $m->Password = (string) Env::get('SMTP_PASS');
        $m->SMTPSecure = Env::get('SMTP_ENCRYPTION', 'ssl') === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS;
        $m->SMTPAutoTLS = true;
        $m->Timeout = 15;
        $m->CharSet = 'UTF-8';
        $m->Encoding = 'base64';
        $m->setFrom((string) Env::get('MAIL_FROM_ADDRESS'), (string) Env::get('MAIL_FROM_NAME', 'ALL STARS FIESTA'));
        $replyTo = Env::get('MAIL_REPLY_TO');
        if ($replyTo) {
            $m->addReplyTo($replyTo);
        }
        $m->addAddress($to);
        $m->Subject = $subject;
        $m->isHTML(true);
        $m->Body = $html;
        $m->AltBody = $text;
        $m->XMailer = ' ';
        if ($debug !== null) {
            // Only server responses are exposed — client lines (which include AUTH credentials) are never recorded.
            $m->SMTPDebug = 2;
            $m->Debugoutput = static function (string $line) use ($debug): void {
                $line = trim($line);
                if (str_starts_with($line, 'SERVER -> CLIENT:') || stripos($line, 'error') !== false || stripos($line, 'connection') !== false) {
                    if (!str_starts_with($line, 'CLIENT -> SERVER:')) {
                        $debug(mb_substr($line, 0, 300));
                    }
                }
            };
        }
        $m->send();
    }
}
