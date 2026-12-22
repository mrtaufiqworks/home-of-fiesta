<?php
declare(strict_types=1);

namespace Hof\Controllers\Admin;

use Hof\Core\Audit;
use Hof\Core\Auth;
use Hof\Core\Clock;
use Hof\Core\Config;
use Hof\Core\Db;
use Hof\Core\Env;
use Hof\Core\RateLimiter;
use Hof\Core\Request;
use Hof\Core\Response;
use Hof\Core\Session;
use Hof\Services\Mailer;

/** Admin → Uji E-mel: verify SMTP settings, DNS authentication records and the delivery queue. */
final class MailTestController
{
    public function index(Request $req): Response
    {
        $a = Auth::requireAdmin('settings.manage');
        $from = (string) Env::get('MAIL_FROM_ADDRESS', '');
        $user = (string) Env::get('SMTP_USER', '');
        $fromDomain = strtolower((string) substr(strrchr($from, '@') ?: '', 1));
        $maskUser = $user === '' ? '—' : mask_email($user);

        $checks = [];
        $add = function (string $label, string $state, string $note) use (&$checks) {
            $checks[] = compact('label', 'state', 'note');
        };
        $mode = (string) Env::get('MAIL_TRANSPORT', 'smtp');
        $add('Mod penghantaran', $mode === 'smtp' ? 'ok' : (Config::isProduction() ? 'bad' : 'warn'), $mode === 'smtp' ? 'SMTP' : 'Fail tempatan (mod ujian sahaja)');
        if ($mode === 'smtp') {
            $add('Pelayan SMTP', Env::get('SMTP_HOST') ? 'ok' : 'bad', (string) Env::get('SMTP_HOST', 'Belum diisi'));
            $port = Env::int('SMTP_PORT', 465);
            $enc = (string) Env::get('SMTP_ENCRYPTION', 'ssl');
            $portOk = ($port === 465 && $enc === 'ssl') || ($port === 587 && $enc === 'tls');
            $add('Port & penyulitan', $portOk ? 'ok' : 'warn', "$port / " . strtoupper($enc) . ($portOk ? '' : ' — kombinasi lazim: 465/SSL atau 587/TLS'));
            $add('Nama pengguna SMTP', $user !== '' ? 'ok' : 'bad', $maskUser);
            $add('Kata laluan SMTP', Env::get('SMTP_PASS') && Env::get('SMTP_PASS') !== 'CHANGE_ME' ? 'ok' : 'bad', Env::get('SMTP_PASS') && Env::get('SMTP_PASS') !== 'CHANGE_ME' ? 'Telah ditetapkan' : 'Belum ditetapkan');
            $add('Sambungan OpenSSL', extension_loaded('openssl') ? 'ok' : 'bad', extension_loaded('openssl') ? 'Tersedia' : 'Tiada — SMTP selamat tidak dapat digunakan');
        }
        $add('Alamat pengirim', filter_var($from, FILTER_VALIDATE_EMAIL) ? 'ok' : 'bad', $from ?: 'Belum diisi');
        if ($user !== '' && $fromDomain !== '' && !str_ends_with(strtolower($user), '@' . $fromDomain)) {
            $add('Padanan pengirim', 'warn', 'SMTP_USER dan MAIL_FROM_ADDRESS berlainan domain — e-mel mungkin ditolak atau masuk Spam.');
        }

        $dns = [];
        if ($fromDomain !== '' && function_exists('dns_get_record')) {
            $txt = fn (string $h) => array_map(fn ($r) => (string) ($r['txt'] ?? ''), @dns_get_record($h, DNS_TXT) ?: []);
            $mx = @dns_get_record($fromDomain, DNS_MX) ?: [];
            $dns[] = ['MX', $mx ? 'ok' : 'bad', $mx ? implode(', ', array_map(fn ($r) => $r['target'], $mx)) : 'Tiada rekod MX'];
            $spf = array_values(array_filter($txt($fromDomain), fn ($t) => str_starts_with(strtolower($t), 'v=spf1')));
            $dns[] = ['SPF', count($spf) === 1 ? 'ok' : ($spf ? 'warn' : 'bad'), $spf ? (count($spf) > 1 ? 'Lebih daripada satu rekod SPF — gabungkan menjadi satu. ' : '') . mb_strimwidth($spf[0], 0, 120, '…') : 'Tiada rekod SPF'];
            $dkim = array_values(array_filter($txt('default._domainkey.' . $fromDomain), fn ($t) => str_contains($t, 'v=DKIM1') || str_contains($t, 'p=')));
            $dns[] = ['DKIM (default)', $dkim ? 'ok' : 'warn', $dkim ? 'Ditemui' : 'Tidak ditemui pada pemilih "default" — semak cPanel → Email Deliverability'];
            $dmarc = array_values(array_filter($txt('_dmarc.' . $fromDomain), fn ($t) => str_starts_with(strtolower($t), 'v=dmarc1')));
            $dns[] = ['DMARC', $dmarc ? 'ok' : 'warn', $dmarc ? mb_strimwidth($dmarc[0], 0, 120, '…') : 'Tiada rekod DMARC (disyorkan)'];
        }

        $queue = Db::one("SELECT SUM(status = 'pending') AS pending, SUM(status = 'sending') AS sending, SUM(status = 'failed') AS failed,
                                 SUM(status = 'sent' AND sent_at >= ?) AS sent24 FROM notification_outbox", [Clock::now()->modify('-1 day')->format('Y-m-d H:i:s')]);
        $failures = Db::all("SELECT id, template, subject, attempts, last_error, created_at FROM notification_outbox WHERE status = 'failed' OR (status = 'pending' AND attempts > 0) ORDER BY id DESC LIMIT 10");

        return admin_view('mailtest', [
            'title' => 'Uji E-mel', 'checks' => $checks, 'dns' => $dns, 'fromDomain' => $fromDomain,
            'queue' => $queue, 'failures' => $failures, 'result' => Session::pull('mailtest_result'),
            'defaultTo' => Session::get('mailtest_to', ''),
        ]);
    }

    public function send(Request $req): Response
    {
        $a = Auth::requireAdmin('settings.manage');
        RateLimiter::enforce('mailtest|' . $a['id'], 5, 600, 'Had ujian e-mel dicapai (5 setiap 10 minit). Sila cuba sebentar lagi.');
        $to = strtolower(trim((string) $req->input('to', '')));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL) || strlen($to) > 254) {
            admin_error('Alamat e-mel penerima tidak sah.');
            return Response::redirect('/admin/uji-emel');
        }
        Session::set('mailtest_to', $to);
        $res = Mailer::test($to, (string) $a['display_name']);
        Session::set('mailtest_result', $res + ['to' => $to]);
        Audit::log('email.test', null, null, $res['ok'] ? 'success' : 'failure', ['ms' => $res['ms']]);
        return Response::redirect('/admin/uji-emel');
    }

    public function retry(Request $req): Response
    {
        Auth::requireAdmin('settings.manage');
        $n = Db::run("UPDATE notification_outbox SET status = 'pending', attempts = 0, next_attempt_at = ?, last_error = NULL WHERE status = 'failed' AND template <> 'otp'", [Clock::nowString()])->rowCount();
        $r = Mailer::process(30);
        Audit::log('email.retry_failed', null, null, 'success', ['requeued' => $n]);
        admin_flash("$n e-mel gagal dimasukkan semula ke baris gilir. Dihantar sekarang: {$r['sent']}, gagal: {$r['failed']}.");
        return Response::redirect('/admin/uji-emel');
    }
}
