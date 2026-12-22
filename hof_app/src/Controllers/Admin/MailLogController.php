<?php
declare(strict_types=1);

namespace Hof\Controllers\Admin;

use Hof\Core\Audit;
use Hof\Core\Auth;
use Hof\Core\Clock;
use Hof\Core\Crypto;
use Hof\Core\Db;
use Hof\Core\HttpException;
use Hof\Core\RateLimiter;
use Hof\Core\Request;
use Hof\Core\Response;
use Hof\Services\Mailer;

/** Admin → Log E-mel: every message the system queued/sent, with status and rendered content. */
final class MailLogController
{
    public const TEMPLATE_LABELS = [
        'otp'          => 'Kod pengesahan (OTP)',
        'submitted'    => 'Pengesahan pengemukaan',
        'campaign'     => 'E-mel urus setia',
        'admin_notice' => 'Notis / ujian e-mel',
    ];
    public const STATUS_LABELS = [
        'pending' => ['Menunggu', 'warn'],
        'sending' => ['Sedang dihantar', 'info'],
        'sent'    => ['Dihantar', 'ok'],
        'failed'  => ['Gagal', 'bad'],
    ];

    public function index(Request $req): Response
    {
        Auth::requireAdmin('email.send');
        $f = [
            'status' => $req->query('status'), 'template' => $req->query('template'),
            'q' => $req->query('q'), 'from' => $req->query('from'), 'to' => $req->query('to'),
        ];
        $where = ['1=1'];
        $params = [];
        if (isset(self::STATUS_LABELS[$f['status'] ?? ''])) {
            $where[] = 'o.status = ?';
            $params[] = $f['status'];
        }
        if (isset(self::TEMPLATE_LABELS[$f['template'] ?? ''])) {
            $where[] = 'o.template = ?';
            $params[] = $f['template'];
        }
        if (!empty($f['q'])) {
            $q = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_substr(trim((string) $f['q']), 0, 60)) . '%';
            $where[] = '(o.subject LIKE ? OR p.team_name LIKE ? OR p.reference_no LIKE ?)';
            array_push($params, $q, $q, $q);
        }
        foreach (['from' => '>=', 'to' => '<='] as $k => $op) {
            if (!empty($f[$k]) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $f[$k])) {
                $d = new \DateTimeImmutable($f[$k] . ($k === 'to' ? ' 23:59:59' : ' 00:00:00'), new \DateTimeZone('Asia/Kuala_Lumpur'));
                $where[] = "o.created_at $op ?";
                $params[] = utc_string($d);
            }
        }
        $sql = 'FROM notification_outbox o LEFT JOIN team_profiles p ON p.id = o.profile_id WHERE ' . implode(' AND ', $where);
        $total = (int) Db::value("SELECT COUNT(*) $sql", $params);
        $per = 50;
        $pages = max(1, (int) ceil($total / $per));
        $page = max(1, min($pages, (int) ($req->query('page') ?? 1)));
        $rows = Db::all("SELECT o.id, o.recipient_enc, o.template, o.subject, o.status, o.attempts, o.last_error, o.created_at, o.sent_at, o.campaign_id, p.team_name, p.reference_no
                         $sql ORDER BY o.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $params);
        foreach ($rows as &$r) {
            $r['to'] = mask_email((string) Crypto::decrypt($r['recipient_enc'], 'outbox.recipient'));
            unset($r['recipient_enc']);
        }
        unset($r);
        $summary = array_column(Db::all('SELECT status, COUNT(*) AS n FROM notification_outbox GROUP BY status'), 'n', 'status');
        return admin_view('maillog', ['title' => 'Log E-mel', 'rows' => $rows, 'f' => $f, 'page' => $page, 'pages' => $pages, 'total' => $total, 'summary' => $summary]);
    }

    private function row(Request $req): array
    {
        $r = Db::one('SELECT o.*, p.team_name, p.reference_no, p.public_id AS profile_public FROM notification_outbox o LEFT JOIN team_profiles p ON p.id = o.profile_id WHERE o.id = ?', [(int) $req->params['n']]);
        if (!$r) {
            throw new HttpException(404, 'Rekod e-mel tidak dijumpai.');
        }
        return $r;
    }

    /** Content is unavailable for OTP mails (codes are never shown) and after retention scrubbing. */
    private function payload(array $r): ?array
    {
        if ($r['template'] === 'otp' || $r['payload_enc'] === '' || $r['payload_enc'] === null) {
            return null;
        }
        $d = json_decode((string) Crypto::decrypt($r['payload_enc'], 'outbox.payload'), true);
        return is_array($d) && $d ? $d : null;
    }

    public function show(Request $req): Response
    {
        Auth::requireAdmin('email.send');
        $r = $this->row($req);
        $to = (string) Crypto::decrypt($r['recipient_enc'], 'outbox.recipient');
        Audit::log('email.log_view', 'email', $r['id']);
        return admin_view('maillog_show', [
            'title' => 'Butiran E-mel', 'r' => $r,
            'to' => Auth::can('pii.reveal') ? $to : mask_email($to),
            'hasContent' => $this->payload($r) !== null,
            'campaign' => $r['campaign_id'] ? Db::one('SELECT c.subject, c.created_at, a.display_name FROM email_campaigns c JOIN admin_users a ON a.id = c.created_by WHERE c.id = ?', [$r['campaign_id']]) : null,
        ]);
    }

    /** Rendered email, framed by the detail page (own restrictive CSP, sandboxed, no scripts). */
    public function content(Request $req): Response
    {
        Auth::requireAdmin('email.send');
        $r = $this->row($req);
        $data = $this->payload($r);
        if ($data === null) {
            $html = '<!DOCTYPE html><meta charset="utf-8"><body style="font-family:Arial;padding:24px;color:#6B7690">Kandungan tidak tersedia.</body>';
        } else {
            [$html] = Mailer::render($r['template'], $r['subject'], $data);
        }
        return new Response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src https: data:; frame-ancestors 'self'; sandbox allow-popups",
            'X-Frame-Options' => 'SAMEORIGIN',
        ]);
    }

    public function resend(Request $req): Response
    {
        $a = Auth::requireAdmin('email.send');
        RateLimiter::enforce('mail_resend|' . $a['id'], 20, 600);
        $r = $this->row($req);
        $back = '/admin/log-emel/' . (int) $r['id'];
        if ($r['template'] === 'otp' || $this->payload($r) === null) {
            admin_error('E-mel ini tidak boleh dihantar semula (kod OTP atau kandungan telah dipadam).');
            return Response::redirect($back);
        }
        if (in_array($r['status'], ['failed', 'pending'], true)) {
            Db::run("UPDATE notification_outbox SET status = 'pending', attempts = 0, next_attempt_at = ?, last_error = NULL WHERE id = ?", [Clock::nowString(), $r['id']]);
            $newId = (int) $r['id'];
        } else {
            $newId = Db::insert('notification_outbox', [
                'recipient_enc' => $r['recipient_enc'], 'template' => $r['template'], 'subject' => $r['subject'],
                'payload_enc' => $r['payload_enc'], 'priority' => 5, 'status' => 'pending', 'next_attempt_at' => Clock::nowString(),
                'campaign_id' => $r['campaign_id'], 'profile_id' => $r['profile_id'], 'dedupe_key' => null, 'created_at' => Clock::nowString(),
            ]);
        }
        $res = Mailer::process(10);
        Audit::log('email.resend', 'email', $r['id'], 'success', ['new' => $newId]);
        admin_flash('E-mel dimasukkan semula ke baris gilir. Dihantar sekarang: ' . $res['sent'] . ', gagal: ' . $res['failed'] . '.');
        return Response::redirect('/admin/log-emel/' . $newId);
    }
}
