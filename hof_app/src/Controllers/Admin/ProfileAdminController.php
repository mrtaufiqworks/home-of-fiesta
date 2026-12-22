<?php
declare(strict_types=1);

namespace Hof\Controllers\Admin;

use Hof\Core\Audit;
use Hof\Core\Auth;
use Hof\Core\Clock;
use Hof\Core\Crypto;
use Hof\Core\Db;
use Hof\Core\HttpException;
use Hof\Core\Request;
use Hof\Core\Response;
use Hof\Core\View;
use Hof\Services\AdminProfiles;
use Hof\Services\Options;
use Hof\Services\Text;

final class ProfileAdminController
{
    public function index(Request $req): Response
    {
        Auth::requireAdmin();
        $f = [
            'q' => $req->query('q'), 'category' => $req->query('category'), 'school' => $req->query('school'),
            'type' => $req->query('type'), 'state' => $req->query('state'), 'status' => $req->query('status', 'active'),
            'from' => $req->query('from'), 'to' => $req->query('to'),
        ];
        $res = AdminProfiles::list($f, (int) ($req->query('page') ?? 1));
        $emails = [];
        if (Auth::can('profiles.view_all')) {
            $ids = array_unique(array_column($res['rows'], 'user_id'));
            foreach ($ids ? Db::all('SELECT id, email_enc FROM users WHERE id IN (' . implode(',', array_map('intval', $ids)) . ')') : [] as $u) {
                $emails[$u['id']] = mask_email(Crypto::decrypt($u['email_enc'], 'users.email'));
            }
        }
        return admin_view('profiles', [
            'title' => 'Profil Pasukan', 'f' => $f, 'res' => $res, 'emails' => $emails,
            'schools' => Db::all('SELECT id, name FROM schools ORDER BY name'),
            'states' => array_column(Db::all('SELECT DISTINCT state FROM schools WHERE state IS NOT NULL ORDER BY state'), 'state'),
        ]);
    }

    public function show(Request $req): Response
    {
        $a = Auth::requireAdmin();
        $p = AdminProfiles::find($req->params['id']);
        $snap = AdminProfiles::data($p);
        Audit::log('profile.view', 'profile', $p['public_id']);
        $files = [];
        foreach (Db::all('SELECT f.*, ta.public_id AS ach_public FROM uploaded_files f LEFT JOIN team_achievements ta ON ta.id = f.achievement_id WHERE f.profile_id = ? ORDER BY f.id DESC', [$p['id']]) as $f) {
            $files[$f['public_id']] = $f;
        }
        $ach = [];
        foreach (Db::all('SELECT public_id, name, year, verify_status, verify_reason, verified_at FROM team_achievements WHERE profile_id = ? ORDER BY sort_order, id', [$p['id']]) as $r) {
            $ach[$r['public_id']] = $r;
        }
        $reveal = $_SESSION['reveal'][$p['public_id']] ?? null;
        if ($reveal && time() - $reveal > 300) {
            unset($_SESSION['reveal'][$p['public_id']]);
            $reveal = null;
        }
        $versions = Db::all('SELECT version_no, created_at FROM profile_versions WHERE profile_id = ? ORDER BY version_no DESC', [$p['id']]);
        $assessors = Auth::can('assess.manage') ? Db::all("SELECT a.id, a.display_name, r.code AS role, (aa.profile_id IS NOT NULL) AS assigned FROM admin_users a JOIN roles r ON r.id = a.role_id LEFT JOIN assessment_assignments aa ON aa.admin_user_id = a.id AND aa.profile_id = ? WHERE a.status = 'active' AND r.code IN ('assessor','admin','super_admin') ORDER BY a.display_name", [$p['id']]) : [];
        $assessments = Auth::can('assess.manage') ? Db::all('SELECT ta.*, a.display_name FROM team_assessments ta JOIN admin_users a ON a.id = ta.assessor_id WHERE ta.profile_id = ? ORDER BY ta.updated_at DESC', [$p['id']]) : [];
        $notes = [];
        foreach (Db::all('SELECT n.*, a.display_name FROM assessment_notes n JOIN admin_users a ON a.id = n.author_id WHERE n.profile_id = ? ORDER BY n.id DESC', [$p['id']]) as $n) {
            $n['text'] = Crypto::decrypt($n['note_enc'], 'note.text');
            $notes[] = $n;
        }
        $correction = \Hof\Services\CorrectionService::open((int) $p['id']);
        $corrHistory = Db::all("SELECT c.*, a.display_name, CASE WHEN c.status = 'completed' THEN (SELECT MIN(v.version_no) FROM profile_versions v WHERE v.profile_id = c.profile_id AND v.version_no > c.version_before) END AS version_after FROM correction_requests c JOIN admin_users a ON a.id = c.requested_by WHERE c.profile_id = ? ORDER BY c.id DESC LIMIT 10", [$p['id']]);
        $ext = Db::one('SELECT extend_until, reason FROM profile_extensions WHERE profile_id = ? AND revoked_at IS NULL ORDER BY extend_until DESC LIMIT 1', [$p['id']]);
        return admin_view('profile_show', [
            'title' => $p['team_name'] ?: 'Profil (draf)', 'p' => $p, 'snap' => $snap, 'files' => $files, 'ach' => $ach,
            'reveal' => (bool) $reveal, 'versions' => $versions, 'assessors' => $assessors, 'assessments' => $assessments,
            'notes' => $notes, 'ext' => $ext, 'me' => $a, 'correction' => $correction, 'corrHistory' => $corrHistory,
        ]);
    }

    public function reveal(Request $req): Response
    {
        Auth::requireStepUp($req);
        $p = AdminProfiles::find($req->params['id']);
        $_SESSION['reveal'][$p['public_id']] = time();
        Audit::log('pii.reveal', 'profile', $p['public_id']);
        return Response::redirect('/admin/profil/' . $p['public_id']);
    }

    public function setStatus(Request $req): Response
    {
        Auth::requireStepUp($req);
        $p = AdminProfiles::find($req->params['id']);
        $to = (string) $req->input('status');
        $reason = mb_substr(Text::clean($req->input('reason')), 0, 255);
        if (!in_array($to, ['withdrawn', 'submitted'], true) || $reason === '') {
            admin_error('Status atau sebab tidak sah.');
            return Response::redirect('/admin/profil/' . $p['public_id']);
        }
        if ($to === 'submitted' && ($p['status'] !== 'withdrawn' || (int) $p['current_version'] === 0)) {
            admin_error('Hanya profil yang ditarik balik dan pernah dikemukakan boleh dipulihkan.');
            return Response::redirect('/admin/profil/' . $p['public_id']);
        }
        try {
            Db::update('team_profiles', ['status' => $to, 'updated_at' => Clock::nowString()], 'id = ?', [$p['id']]);
        } catch (\PDOException $e) {
            if (Db::isDuplicate($e)) {
                admin_error('Tidak boleh dipulihkan: terdapat profil aktif lain bagi sekolah dan kategori yang sama.');
                return Response::redirect('/admin/profil/' . $p['public_id']);
            }
            throw $e;
        }
        Audit::log('profile.status_change', 'profile', $p['public_id'], 'success', ['from' => $p['status'], 'to' => $to, 'reason' => $reason]);
        admin_flash('Status profil dikemas kini.');
        return Response::redirect('/admin/profil/' . $p['public_id']);
    }

    /** Ask the captain to correct selected fields only (email sent; other fields stay locked). */
    public function requestCorrection(Request $req): Response
    {
        $a = Auth::requireAdmin('profiles.manage');
        $p = AdminProfiles::find($req->params['id']);
        $back = '/admin/profil/' . $p['public_id'];
        $raw = (string) $req->input('deadline', '');
        try {
            $deadline = preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $raw)
                ? new \DateTimeImmutable($raw, new \DateTimeZone('Asia/Kuala_Lumpur'))
                : Clock::now()->modify('+3 days');
            \Hof\Services\CorrectionService::create($p, (int) $a['id'], $req->postArray('fields'), (string) $req->input('message', ''), $deadline);
        } catch (HttpException $e) {
            admin_error($e->getMessage());
            return Response::redirect($back . '#pembetulan');
        }
        admin_flash('Permohonan pembetulan dihantar. Ketua Pasukan akan menerima e-mel dan hanya boleh mengubah bahagian yang dipilih sehingga ' . fmt_my($deadline) . '.');
        return Response::redirect($back . '#pembetulan');
    }

    public function cancelCorrection(Request $req): Response
    {
        $a = Auth::requireAdmin('profiles.manage');
        $p = AdminProfiles::find($req->params['id']);
        \Hof\Services\CorrectionService::cancel($p, (int) $a['id']);
        admin_flash('Permohonan pembetulan dibatalkan. Profil kembali kepada versi terakhir yang dikemukakan.');
        return Response::redirect('/admin/profil/' . $p['public_id'] . '#pembetulan');
    }

    /** Delete a profile completely so the captain can fill it again (submissions cannot be amended). */
    public function delete(Request $req): Response
    {
        $a = Auth::requireAdmin('profiles.manage');
        Auth::requireStepUp($req);
        $p = AdminProfiles::find($req->params['id']);
        $back = '/admin/profil/' . $p['public_id'];
        $reason = mb_substr(Text::clean($req->input('reason')), 0, 255);
        $confirm = strtoupper(trim((string) $req->input('confirm_text', '')));
        $expected = strtoupper((string) ($p['reference_no'] ?: 'PADAM'));
        if ($reason === '' || !hash_equals($expected, $confirm)) {
            admin_error('Sila nyatakan sebab dan taip "' . $expected . '" untuk mengesahkan pemadaman.');
            return Response::redirect($back);
        }
        $until = null;
        if ($req->input('refill') === '1') {
            $raw = (string) $req->input('until', '');
            if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $raw)) {
                $d = new \DateTimeImmutable($raw, new \DateTimeZone('Asia/Kuala_Lumpur'));
            } else {
                $d = \Hof\Services\Period::closeAt();
            }
            if ($d <= Clock::now()) {
                admin_error('Tarikh akhir isi semula mesti pada masa hadapan.');
                return Response::redirect($back);
            }
            $until = utc_string($d);
        }
        $email = $req->input('notify') === '1' ? (string) Crypto::decrypt(Db::value('SELECT email_enc FROM users WHERE id = ?', [$p['user_id']]), 'users.email') : null;
        \Hof\Services\ProfileService::adminDelete($p, (int) $a['id'], $reason, $until);
        if ($email) {
            \Hof\Services\Mailer::queue($email, 'campaign', 'Profil Pasukan Perlu Dikemukakan Semula', [
                'heading'   => 'Profil Perlu Dikemukakan Semula',
                'team_name' => (string) $p['team_name'],
                'message'   => "Profil pasukan anda (" . ($p['reference_no'] ?: '-') . ") telah dipadamkan oleh urus setia bagi membolehkan pembetulan dibuat.\n\n"
                    . ($until ? 'Sila log masuk menggunakan alamat e-mel yang sama dan kemukakan semula profil pasukan sebelum ' . fmt_my($until) . '.' : 'Sila hubungi urus setia untuk maklumat lanjut.'),
                'cta_label' => $until ? 'Isi Semula Profil' : null,
                'cta_url'   => $until ? \Hof\Core\Config::appUrl() . '/asf2027/profiling/masuk' : null,
                'preheader' => 'Profil pasukan perlu dikemukakan semula.',
            ], 4);
            \Hof\Services\Mailer::flushSoon(2);
        }
        admin_flash('Profil dipadamkan.' . ($until ? ' Ketua Pasukan boleh mengisi semula sehingga ' . fmt_my($until) . '.' : ''));
        return Response::redirect('/admin/profil');
    }

    public function extend(Request $req): Response
    {
        $a = Auth::requireAdmin('profiles.manage');
        Auth::requireStepUp($req);
        $p = AdminProfiles::find($req->params['id']);
        $until = (string) $req->input('until');
        $reason = mb_substr(Text::clean($req->input('reason')), 0, 255);
        if ($req->input('revoke') === '1') {
            Db::run('UPDATE profile_extensions SET revoked_at = ? WHERE profile_id = ? AND revoked_at IS NULL', [Clock::nowString(), $p['id']]);
            Audit::log('profile.extension_revoked', 'profile', $p['public_id']);
            admin_flash('Lanjutan dibatalkan.');
            return Response::redirect('/admin/profil/' . $p['public_id']);
        }
        try {
            $d = new \DateTimeImmutable($until, new \DateTimeZone('Asia/Kuala_Lumpur'));
        } catch (\Throwable) {
            $d = null;
        }
        if (!$d || $d <= Clock::now() || $reason === '' || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $until)) {
            admin_error('Tarikh lanjutan atau sebab tidak sah.');
            return Response::redirect('/admin/profil/' . $p['public_id']);
        }
        Db::insert('profile_extensions', ['profile_id' => $p['id'], 'extend_until' => utc_string($d), 'reason' => $reason, 'granted_by' => $a['id'], 'created_at' => Clock::nowString()]);
        Audit::log('profile.extension_granted', 'profile', $p['public_id'], 'success', ['until' => utc_string($d), 'reason' => $reason]);
        admin_flash('Lanjutan diberikan sehingga ' . fmt_my($d) . '.');
        return Response::redirect('/admin/profil/' . $p['public_id']);
    }

    public function assign(Request $req): Response
    {
        $a = Auth::requireAdmin('assess.manage');
        $p = AdminProfiles::find($req->params['id']);
        $ids = array_map('intval', $req->postArray('assessors'));
        $valid = $ids ? array_column(Db::all('SELECT a.id FROM admin_users a JOIN roles r ON r.id = a.role_id WHERE a.status = \'active\' AND r.code IN (\'assessor\',\'admin\',\'super_admin\') AND a.id IN (' . implode(',', $ids) . ')'), 'id') : [];
        Db::tx(function () use ($p, $valid, $a) {
            Db::run('DELETE FROM assessment_assignments WHERE profile_id = ?' . ($valid ? ' AND admin_user_id NOT IN (' . implode(',', array_map('intval', $valid)) . ')' : ''), [$p['id']]);
            foreach ($valid as $id) {
                Db::run('INSERT IGNORE INTO assessment_assignments (profile_id, admin_user_id, assigned_by, created_at) VALUES (?,?,?,?)', [$p['id'], $id, $a['id'], Clock::nowString()]);
            }
        });
        Audit::log('assessment.assign', 'profile', $p['public_id'], 'success', ['assessors' => array_map('intval', $valid)]);
        admin_flash('Penugasan penilai dikemas kini.');
        return Response::redirect('/admin/profil/' . $p['public_id']);
    }

    public function addNote(Request $req): Response
    {
        $a = Auth::requireAdmin();
        if (!Auth::can('assess.own') && !Auth::can('profiles.manage')) {
            throw new HttpException(403, 'Anda tidak mempunyai kebenaran untuk tindakan ini.');
        }
        $p = AdminProfiles::find($req->params['id']);
        $text = mb_substr(Text::clean($req->input('note'), true), 0, 2000);
        if ($text !== '') {
            Db::insert('assessment_notes', ['profile_id' => $p['id'], 'author_id' => $a['id'], 'note_enc' => Crypto::encrypt($text, 'note.text'), 'created_at' => Clock::nowString()]);
            Audit::log('assessment.note_added', 'profile', $p['public_id']);
        }
        return Response::redirect('/admin/profil/' . $p['public_id'] . '#nota');
    }

    public function verifyAchievement(Request $req): Response
    {
        $a = Auth::requireAdmin('evidence.verify');
        $row = Db::one('SELECT ta.*, p.public_id AS profile_public FROM team_achievements ta JOIN team_profiles p ON p.id = ta.profile_id WHERE ta.public_id = ?', [$req->params['id']]);
        if (!$row) {
            throw new HttpException(404, 'Rekod tidak dijumpai.');
        }
        AdminProfiles::find($row['profile_public']); // resource-level scope check
        $status = (string) $req->input('status');
        $reason = mb_substr(Text::clean($req->input('reason')), 0, 500);
        if (!isset(Options::VERIFY[$status]) || (in_array($status, ['tidak_sah', 'tidak_dapat'], true) && $reason === '')) {
            admin_error('Sila nyatakan sebab bagi status ini.');
            return Response::redirect('/admin/profil/' . $row['profile_public'] . '#pencapaian');
        }
        Db::update('team_achievements', ['verify_status' => $status, 'verify_reason' => $reason ?: null, 'verified_by' => $a['id'], 'verified_at' => Clock::nowString()], 'id = ?', [$row['id']]);
        Audit::log('evidence.verify', 'achievement', $row['public_id'], 'success', ['from' => $row['verify_status'], 'to' => $status]);
        admin_flash('Status pengesahan dikemas kini.');
        return Response::redirect('/admin/profil/' . $row['profile_public'] . '#pencapaian');
    }

    public function reviewFile(Request $req): Response
    {
        $a = Auth::requireAdmin('files.review');
        $f = Db::one('SELECT f.*, p.public_id AS profile_public FROM uploaded_files f JOIN team_profiles p ON p.id = f.profile_id WHERE f.public_id = ?', [$req->params['id']]);
        if (!$f) {
            throw new HttpException(404, 'Fail tidak dijumpai.');
        }
        $to = (string) $req->input('status');
        if (!in_array($to, ['released', 'rejected', 'quarantine'], true)) {
            throw new HttpException(422, 'Status tidak sah.');
        }
        Db::update('uploaded_files', ['status' => $to, 'reviewed_by' => $a['id'], 'reviewed_at' => Clock::nowString()], 'id = ?', [$f['id']]);
        Audit::log('file.review', 'file', $f['public_id'], 'success', ['to' => $to]);
        return Response::redirect('/admin/profil/' . $f['profile_public'] . '#fail');
    }

    /** Preview page: images shown inline, PDFs rendered client-side by PDF.js (no PDF scripting, no native viewer). */
    public function previewFile(Request $req): Response
    {
        Auth::requireAdmin();
        $f = Db::one('SELECT f.*, p.public_id AS profile_public, p.team_name, p.reference_no FROM uploaded_files f JOIN team_profiles p ON p.id = f.profile_id WHERE f.public_id = ?', [$req->params['id']]);
        if (!$f) {
            throw new HttpException(404, 'Fail tidak dijumpai.');
        }
        AdminProfiles::find($f['profile_public']); // resource-level scope (assessors: assigned only)
        Audit::log('file.preview', 'file', $f['public_id']);
        $kind = ['logo' => 'Logo pasukan', 'document' => 'Dokumentasi pasukan', 'evidence' => 'Bukti pencapaian'][$f['kind']];
        return admin_view('file_preview', [
            'title' => 'Pratonton Fail', 'f' => $f, 'kind' => $kind,
            'isPdf' => $f['mime'] === 'application/pdf',
            'moduleScripts' => $f['mime'] === 'application/pdf' ? ['js/pdf-preview.js'] : [],
        ]);
    }

    /** Interstitial for external proof links — never fetched server-side; opened with noreferrer. */
    public function safeLink(Request $req): Response
    {
        Auth::requireAdmin();
        $u = Text::proofUrl($req->query('u'));
        if (!$u) {
            throw new HttpException(422, 'Pautan tidak sah.');
        }
        Audit::log('proof_link.open', null, null, 'success', ['host' => parse_url($u, PHP_URL_HOST)]);
        return admin_view('safelink', ['title' => 'Pautan Luar', 'u' => $u, 'host' => (string) parse_url($u, PHP_URL_HOST)]);
    }

    public function disputes(Request $req): Response
    {
        Auth::requireAdmin('profiles.manage');
        $rows = [];
        foreach (Db::all('SELECT d.*, s.name AS school_name, p.public_id AS claimant_public, p.team_name AS claimant_team,
                (SELECT x.public_id FROM team_profiles x WHERE x.school_id = d.school_id AND x.category = d.category AND x.status IN (\'submitted\',\'amending\') LIMIT 1) AS holder_public
                FROM profile_disputes d JOIN schools s ON s.id = d.school_id JOIN team_profiles p ON p.id = d.claimant_profile_id ORDER BY d.status = \'open\' DESC, d.id DESC LIMIT 200') as $r) {
            $r['message'] = Crypto::decrypt($r['message_enc'], 'dispute.msg');
            $rows[] = $r;
        }
        return admin_view('disputes', ['title' => 'Pertikaian', 'rows' => $rows]);
    }

    public function resolveDispute(Request $req): Response
    {
        $a = Auth::requireAdmin('profiles.manage');
        $id = (int) $req->params['n'];
        $status = (string) $req->input('status');
        $note = mb_substr(Text::clean($req->input('note')), 0, 500);
        if (!in_array($status, ['resolved', 'rejected'], true) || $note === '') {
            admin_error('Sila pilih keputusan dan nyatakan catatan.');
            return Response::redirect('/admin/pertikaian');
        }
        Db::update('profile_disputes', ['status' => $status, 'resolution_note' => $note, 'resolved_by' => $a['id'], 'resolved_at' => Clock::nowString()], 'id = ? AND status = ?', [$id, 'open']);
        Audit::log('dispute.resolve', 'dispute', $id, 'success', ['status' => $status]);
        admin_flash('Pertikaian dikemas kini.');
        return Response::redirect('/admin/pertikaian');
    }
}
