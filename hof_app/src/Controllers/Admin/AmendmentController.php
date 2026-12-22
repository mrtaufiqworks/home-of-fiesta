<?php
declare(strict_types=1);

namespace Hof\Controllers\Admin;

use Hof\Core\Auth;
use Hof\Core\Clock;
use Hof\Core\Db;
use Hof\Core\HttpException;
use Hof\Core\Request;
use Hof\Core\Response;
use Hof\Services\AmendmentService;

/** Admin → Permohonan Pindaan: requests from captains to reopen parts of a submitted profile. */
final class AmendmentController
{
    public function index(Request $req): Response
    {
        Auth::requireAdmin('profiles.manage');
        $status = (string) $req->query('status', 'pending');
        $where = '1=1';
        $params = [];
        if (isset(AmendmentService::STATUS[$status])) {
            $where = 'r.status = ?';
            $params[] = $status;
        } else {
            $status = '';
        }
        $rows = [];
        foreach (Db::all("SELECT r.*, p.public_id AS profile_public, p.team_name, p.reference_no, p.status AS profile_status, s.name AS school_name
                FROM amendment_requests r JOIN team_profiles p ON p.id = r.profile_id LEFT JOIN schools s ON s.id = p.school_id
                WHERE $where ORDER BY r.status = 'pending' DESC, r.id DESC LIMIT 300", $params) as $r) {
            $rows[] = AmendmentService::decode($r);
        }
        $counts = [];
        foreach (Db::all('SELECT status, COUNT(*) n FROM amendment_requests GROUP BY status') as $c) {
            $counts[$c['status']] = (int) $c['n'];
        }
        return admin_view('amendments', ['title' => 'Permohonan Pindaan', 'rows' => $rows, 'status' => $status, 'counts' => $counts]);
    }

    public function show(Request $req): Response
    {
        Auth::requireAdmin('profiles.manage');
        $r = AmendmentService::find($req->params['id']);
        $p = Db::one('SELECT p.*, s.name AS school_name FROM team_profiles p LEFT JOIN schools s ON s.id = p.school_id WHERE p.id = ?', [$r['profile_id']]);
        $decider = $r['decided_by'] ? Db::value('SELECT display_name FROM admin_users WHERE id = ?', [$r['decided_by']]) : null;
        $history = [];
        foreach (Db::all('SELECT * FROM amendment_requests WHERE profile_id = ? AND id <> ? ORDER BY id DESC LIMIT 10', [$r['profile_id'], $r['id']]) as $h) {
            $history[] = AmendmentService::decode($h);
        }
        $correction = $r['correction_id'] ? Db::one('SELECT status, deadline, closed_at FROM correction_requests WHERE id = ?', [$r['correction_id']]) : null;
        return admin_view('amendment_show', [
            'title' => 'Permohonan Pindaan', 'r' => $r, 'p' => $p, 'decider' => $decider, 'history' => $history, 'correction' => $correction,
        ]);
    }

    public function approve(Request $req): Response
    {
        $a = Auth::requireAdmin('profiles.manage');
        $r = AmendmentService::find($req->params['id']);
        $back = '/admin/pindaan/' . $r['public_id'];
        $raw = (string) $req->input('deadline', '');
        try {
            $deadline = preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $raw)
                ? new \DateTimeImmutable($raw, new \DateTimeZone('Asia/Kuala_Lumpur'))
                : Clock::now()->modify('+3 days');
            AmendmentService::approve($r, (int) $a['id'], $req->postArray('fields'), (string) $req->input('message', ''), $deadline);
        } catch (HttpException $e) {
            admin_error($e->getMessage());
            return Response::redirect($back);
        }
        admin_flash('Permohonan diluluskan. Bahagian dipilih telah dibuka dan e-mel dihantar kepada Ketua Pasukan (tarikh akhir ' . fmt_my($deadline) . ').');
        return Response::redirect($back);
    }

    public function reject(Request $req): Response
    {
        $a = Auth::requireAdmin('profiles.manage');
        $r = AmendmentService::find($req->params['id']);
        try {
            AmendmentService::reject($r, (int) $a['id'], (string) $req->input('note', ''));
        } catch (HttpException $e) {
            admin_error($e->getMessage());
            return Response::redirect('/admin/pindaan/' . $r['public_id']);
        }
        admin_flash('Permohonan tidak diluluskan. Ketua Pasukan telah dimaklumkan melalui e-mel.');
        return Response::redirect('/admin/pindaan/' . $r['public_id']);
    }
}
