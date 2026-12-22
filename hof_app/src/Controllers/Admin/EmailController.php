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
use Hof\Core\Session;
use Hof\Services\Mailer;
use Hof\Services\Options;
use Hof\Services\Text;

/** Admin → email Team Captains using the branded template (queued, audited, de-duplicated). */
final class EmailController
{
    private const AUDIENCES = [
        'submitted' => 'Profil telah dikemukakan',
        'draft'     => 'Draf belum dikemukakan',
        'all'       => 'Semua Ketua Pasukan',
        'selected'  => 'Pasukan tertentu',
    ];

    public function index(Request $req): Response
    {
        Auth::requireAdmin('email.send');
        $campaigns = Db::all(
            "SELECT c.id, c.subject, c.audience, c.recipient_count, c.created_at, a.display_name,
                    SUM(o.status = 'sent') AS sent, SUM(o.status IN ('pending','sending')) AS pending, SUM(o.status = 'failed') AS failed
             FROM email_campaigns c JOIN admin_users a ON a.id = c.created_by
             LEFT JOIN notification_outbox o ON o.campaign_id = c.id
             GROUP BY c.id ORDER BY c.id DESC LIMIT 30"
        );
        $profiles = Db::all("SELECT p.public_id, p.team_name, p.category, p.status, s.name AS school_name FROM team_profiles p LEFT JOIN schools s ON s.id = p.school_id WHERE p.status <> 'withdrawn' ORDER BY p.team_name");
        return admin_view('email', [
            'title' => 'E-mel Ketua Pasukan', 'campaigns' => $campaigns, 'profiles' => $profiles,
            'audiences' => self::AUDIENCES, 'old' => Session::pull('email_old', []),
        ]);
    }

    /** @return array{0:array,1:array} [validated input, errors] */
    private function input(Request $req): array
    {
        $in = [
            'audience' => (string) $req->input('audience', 'submitted'),
            'category' => (string) $req->input('category', ''),
            'selected' => $req->postArray('selected'),
            'subject'  => mb_substr(Text::clean($req->input('subject')), 0, 150),
            'heading'  => mb_substr(Text::clean($req->input('heading')), 0, 150),
            'message'  => mb_substr(Text::clean($req->input('message'), true), 0, 5000),
            'cta_label'=> mb_substr(Text::clean($req->input('cta_label')), 0, 40),
            'cta_url'  => trim((string) $req->input('cta_url', '')),
        ];
        $err = [];
        if (!isset(self::AUDIENCES[$in['audience']])) {
            $err[] = 'Kumpulan penerima tidak sah.';
        }
        if ($in['category'] !== '' && !isset(Options::CATEGORIES[$in['category']])) {
            $err[] = 'Kategori tidak sah.';
        }
        if (mb_strlen($in['subject']) < 3) {
            $err[] = 'Sila isi subjek.';
        }
        if (mb_strlen($in['message']) < 10) {
            $err[] = 'Sila isi mesej.';
        }
        if ($in['cta_url'] !== '' || $in['cta_label'] !== '') {
            $u = Text::proofUrl($in['cta_url']);
            if (!$u || !str_starts_with($u, 'https://') || $in['cta_label'] === '') {
                $err[] = 'Butang pautan memerlukan label dan URL https:// yang sah.';
            }
        }
        return [$in, $err];
    }

    /** @return array<int,array{email:string,team:string,profile_id:int}> */
    private function recipients(array $in): array
    {
        $where = ["p.status <> 'withdrawn'"];
        $params = [];
        if ($in['audience'] === 'submitted') {
            $where[] = "p.status IN ('submitted','amending')";
        } elseif ($in['audience'] === 'draft') {
            $where[] = "p.status = 'draft'";
        } elseif ($in['audience'] === 'selected') {
            $ids = array_values(array_filter($in['selected'], fn ($v) => preg_match('/^[0-9a-f-]{36}$/', $v)));
            if (!$ids) {
                return [];
            }
            $where[] = 'p.public_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
            $params = array_merge($params, $ids);
        }
        if ($in['category'] !== '') {
            $where[] = 'p.category = ?';
            $params[] = $in['category'];
        }
        $out = [];
        foreach (Db::all('SELECT p.id, p.team_name, u.id AS uid, u.email_enc FROM team_profiles p JOIN users u ON u.id = p.user_id AND u.status = \'active\' WHERE ' . implode(' AND ', $where), $params) as $r) {
            $out[$r['uid']] = ['email' => (string) Crypto::decrypt($r['email_enc'], 'users.email'), 'team' => (string) $r['team_name'], 'profile_id' => (int) $r['id']];
        }
        return array_values($out);
    }

    private function payload(array $in, string $team): array
    {
        return [
            'heading' => $in['heading'], 'team_name' => $team, 'message' => $in['message'],
            'cta_label' => $in['cta_label'] ?: null, 'cta_url' => $in['cta_url'] ?: null,
            'preheader' => mb_substr(preg_replace('/\s+/', ' ', $in['message']), 0, 90),
        ];
    }

    /** Rendered preview, framed by the composer page. Own CSP: no scripts, sandboxed. */
    public function preview(Request $req): Response
    {
        Auth::requireAdmin('email.send');
        [$in, $err] = $this->input($req);
        if ($err) {
            $html = '<!DOCTYPE html><meta charset="utf-8"><body style="font-family:Arial;padding:24px;color:#C62828">' . e(implode(' ', $err)) . '</body>';
        } else {
            $rec = $this->recipients($in);
            [$html] = Mailer::render('campaign', $in['subject'], $this->payload($in, $rec[0]['team'] ?? 'CONTOH FC'));
            $html = str_replace('<body', '<body data-count="' . count($rec) . '"', $html);
            $html = preg_replace('#</body>#', '<div style="text-align:center;font:12px Arial;color:#6B7690;padding:10px">Pratonton · ' . count($rec) . ' penerima</div></body>', $html, 1);
        }
        return new Response((string) $html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src https: data:; frame-ancestors 'self'; sandbox allow-popups",
            'X-Frame-Options' => 'SAMEORIGIN',
        ]);
    }

    public function send(Request $req): Response
    {
        $a = Auth::requireAdmin('email.send');
        [$in, $err] = $this->input($req);
        if (!$err && $req->input('confirm') !== '1') {
            $err[] = 'Sila sahkan bahawa anda telah menyemak pratonton.';
        }
        if ($err) {
            admin_error(implode(' ', $err));
            Session::set('email_old', $in);
            return Response::redirect('/admin/emel');
        }
        Session::set('email_old', $in);
        Auth::requireStepUp($req);
        RateLimiter::enforce('campaign|' . $a['id'], 5, 3600, 'Had penghantaran kempen e-mel telah dicapai. Sila cuba sebentar lagi.');
        $rec = $this->recipients($in);
        if (!$rec) {
            admin_error('Tiada penerima bagi pilihan ini.');
            return Response::redirect('/admin/emel');
        }
        $cid = Db::tx(function () use ($in, $rec, $a) {
            $cid = Db::insert('email_campaigns', [
                'subject' => $in['subject'], 'heading' => $in['heading'] ?: null,
                'body_enc' => Crypto::encrypt($in['message'], 'campaign.body'),
                'audience' => mb_substr($in['audience'] . ($in['category'] ? ':' . $in['category'] : '') . ($in['audience'] === 'selected' ? ':' . count($in['selected']) : ''), 0, 255),
                'recipient_count' => count($rec), 'created_by' => $a['id'], 'created_at' => Clock::nowString(),
            ]);
            foreach ($rec as $r) {
                Mailer::queue($r['email'], 'campaign', $in['subject'], $this->payload($in, $r['team']), 6, 'campaign:' . $cid . ':' . $r['profile_id'], $r['profile_id'], $cid);
            }
            return $cid;
        });
        Audit::log('email.campaign_sent', 'campaign', $cid, 'success', ['recipients' => count($rec), 'audience' => $in['audience']]);
        Session::pull('email_old');
        Mailer::flushSoon(15);
        admin_flash(count($rec) . ' e-mel telah dimasukkan ke baris gilir dan sedang dihantar.');
        return Response::redirect('/admin/emel');
    }

    public function process(Request $req): Response
    {
        $a = Auth::requireAdmin('email.send');
        RateLimiter::enforce('mailproc|' . $a['id'], 10, 600);
        $r = Mailer::process(40);
        admin_flash("Dihantar: {$r['sent']}, gagal: {$r['failed']}.");
        return Response::redirect('/admin/emel');
    }
}
