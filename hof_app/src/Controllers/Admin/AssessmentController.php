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
use Hof\Services\AdminProfiles;
use Hof\Services\AssessmentService;
use Hof\Services\Options;
use Hof\Services\Text;

final class AssessmentController
{
    public function index(Request $req): Response
    {
        $a = Auth::requireAdmin('assess.own');
        $rows = Db::all(
            "SELECT p.public_id, p.team_name, p.category, p.reference_no, p.status, s.name AS school_name,
                    ta.status AS a_status, ta.total_score, ta.coi_has_conflict
             FROM assessment_assignments aa
             JOIN team_profiles p ON p.id = aa.profile_id AND p.status IN ('submitted','amending')
             LEFT JOIN schools s ON s.id = p.school_id
             LEFT JOIN team_assessments ta ON ta.profile_id = p.id AND ta.assessor_id = aa.admin_user_id
             WHERE aa.admin_user_id = ? ORDER BY p.category, p.team_name",
            [$a['id']]
        );
        return admin_view('assess_index', ['title' => 'Penilaian Saya', 'rows' => $rows]);
    }

    private function assigned(array $a, array $p): void
    {
        $ok = Db::value('SELECT 1 FROM assessment_assignments WHERE profile_id = ? AND admin_user_id = ?', [$p['id'], $a['id']]);
        if (!$ok) {
            throw new HttpException(403, 'Profil ini tidak ditugaskan kepada anda.');
        }
        if (!in_array($p['status'], ['submitted', 'amending'], true)) {
            throw new HttpException(409, 'Profil ini tidak aktif untuk penilaian.');
        }
    }

    public function form(Request $req): Response
    {
        $a = Auth::requireAdmin('assess.own');
        $p = AdminProfiles::find($req->params['id']);
        $this->assigned($a, $p);
        $snap = \Hof\Services\ProfileService::currentSnapshot($p);
        $ass = Db::one('SELECT * FROM team_assessments WHERE profile_id = ? AND assessor_id = ?', [$p['id'], $a['id']]);
        $scores = $ass ? array_column(Db::all('SELECT criterion_id, score, comment FROM assessment_scores WHERE assessment_id = ?', [$ass['id']]), null, 'criterion_id') : [];
        return admin_view('assess_form', [
            'title' => 'Penilaian: ' . $p['team_name'], 'p' => $p, 'snap' => $snap, 'ass' => $ass, 'scores' => $scores,
            'criteria' => AssessmentService::criteria(),
        ]);
    }

    public function save(Request $req): Response
    {
        $a = Auth::requireAdmin('assess.own');
        $p = AdminProfiles::find($req->params['id']);
        $this->assigned($a, $p);
        $criteria = AssessmentService::criteria();
        $coi = (string) $req->input('coi');
        if (!in_array($coi, ['none', 'conflict'], true)) {
            admin_error('Sila buat pengisytiharan konflik kepentingan terlebih dahulu.');
            return Response::redirect('/admin/penilaian/' . $p['public_id']);
        }
        $final = $req->input('action') === 'final';
        $scores = [];
        $comments = [];
        foreach ($criteria as $c) {
            $v = $req->input('score_' . $c['id']);
            if ($v !== null && preg_match('/^[1-5]$/', $v)) {
                $scores[$c['id']] = (int) $v;
            }
            $comments[$c['id']] = mb_substr(Text::clean($req->input('comment_' . $c['id'])), 0, 500) ?: null;
        }
        if ($coi === 'none' && $final && count($scores) !== count($criteria)) {
            admin_error('Sila beri skor bagi semua kriteria sebelum memuktamadkan penilaian.');
            return Response::redirect('/admin/penilaian/' . $p['public_id']);
        }
        $total = $coi === 'none' && count($scores) === count($criteria) ? AssessmentService::total($scores, $criteria) : null;
        Db::tx(function () use ($a, $p, $coi, $final, $scores, $comments, $total, $req) {
            $now = Clock::nowString();
            $ass = Db::one('SELECT * FROM team_assessments WHERE profile_id = ? AND assessor_id = ? FOR UPDATE', [$p['id'], $a['id']]);
            $row = [
                'profile_version_no' => (int) $p['current_version'],
                'status'             => $final ? 'final' : 'draft',
                'coi_declared'       => 1,
                'coi_has_conflict'   => $coi === 'conflict' ? 1 : 0,
                'coi_note'           => mb_substr(Text::clean($req->input('coi_note')), 0, 300) ?: null,
                'total_score'        => $total,
                'updated_at'         => $now,
                'finalized_at'       => $final ? $now : null,
            ];
            if ($ass) {
                $row['revision'] = (int) $ass['revision'] + 1;
                Db::insert('assessment_history', ['assessment_id' => $ass['id'], 'revision' => $ass['revision'], 'data_json' => json_encode(['status' => $ass['status'], 'total' => $ass['total_score'], 'scores' => Db::all('SELECT criterion_id, score FROM assessment_scores WHERE assessment_id = ?', [$ass['id']])]), 'changed_by' => $a['id'], 'created_at' => $now]);
                Db::update('team_assessments', $row, 'id = ?', [$ass['id']]);
                $id = (int) $ass['id'];
            } else {
                $id = Db::insert('team_assessments', $row + ['profile_id' => $p['id'], 'assessor_id' => $a['id'], 'created_at' => $now]);
            }
            Db::run('DELETE FROM assessment_scores WHERE assessment_id = ?', [$id]);
            if ($coi === 'none') {
                foreach ($scores as $cid => $s) {
                    Db::insert('assessment_scores', ['assessment_id' => $id, 'criterion_id' => $cid, 'score' => $s, 'comment' => $comments[$cid]]);
                }
            }
            Audit::log($final ? 'assessment.finalize' : 'assessment.save', 'profile', $p['public_id'], 'success', ['total' => $total, 'conflict' => $coi === 'conflict']);
        });
        admin_flash($final ? 'Penilaian dimuktamadkan.' : 'Draf penilaian disimpan.');
        return Response::redirect('/admin/penilaian' . ($final ? '' : '/' . $p['public_id']));
    }

    public function criteria(Request $req): Response
    {
        Auth::requireAdmin('assess.manage');
        return admin_view('criteria', ['title' => 'Kriteria Penilaian', 'criteria' => AssessmentService::criteria(false)]);
    }

    public function saveCriteria(Request $req): Response
    {
        Auth::requireAdmin('assess.manage');
        Auth::requireStepUp($req);
        $rows = AssessmentService::criteria(false);
        $sum = 0.0;
        $upd = [];
        foreach ($rows as $c) {
            $w = $req->input('weight_' . $c['id']);
            $active = $req->input('active_' . $c['id']) === '1';
            if (!is_numeric($w) || (float) $w < 0 || (float) $w > 100) {
                admin_error('Wajaran tidak sah.');
                return Response::redirect('/admin/kriteria');
            }
            if ($active) {
                $sum += (float) $w;
            }
            $upd[$c['id']] = [
                'weight' => round((float) $w, 2),
                'is_active' => $active ? 1 : 0,
                'name' => mb_substr(Text::clean($req->input('name_' . $c['id'])), 0, 100) ?: $c['name'],
                'rubric' => mb_substr(Text::clean($req->input('rubric_' . $c['id']), true), 0, 2000) ?: $c['rubric'],
            ];
        }
        if (abs($sum - 100) > 0.001) {
            admin_error('Jumlah wajaran kriteria aktif mestilah 100%. Jumlah semasa: ' . $sum . '%.');
            return Response::redirect('/admin/kriteria');
        }
        Db::tx(function () use ($upd) {
            foreach ($upd as $id => $u) {
                Db::update('assessment_criteria', $u, 'id = ?', [$id]);
            }
        });
        Audit::log('assessment.criteria_update', 'criteria', null, 'success', ['weights' => array_map(fn ($u) => $u['weight'], $upd)]);
        admin_flash('Kriteria dikemas kini. Penilaian sedia ada mengekalkan skor asal; muktamadkan semula jika perlu.');
        return Response::redirect('/admin/kriteria');
    }

    public function ranking(Request $req): Response
    {
        Auth::requireAdmin('ranking.view');
        $cat = isset(Options::CATEGORIES[$req->query('kategori') ?? '']) ? $req->query('kategori') : 'ASF06';
        $rows = AssessmentService::ranking($cat);
        $notes = [];
        foreach (Db::all('SELECT sl.profile_id, sl.note_enc FROM shortlist_records sl JOIN team_profiles p ON p.id = sl.profile_id WHERE p.category = ?', [$cat]) as $n) {
            $notes[$n['profile_id']] = Crypto::decrypt($n['note_enc'], 'shortlist.note');
        }
        return admin_view('ranking', ['title' => 'Kedudukan Dalaman', 'cat' => $cat, 'rows' => $rows, 'notes' => $notes]);
    }

    public function decide(Request $req): Response
    {
        $a = Auth::requireAdmin('ranking.manage');
        $p = AdminProfiles::find($req->params['id']);
        $d = (string) $req->input('decision');
        if (!in_array($d, ['pending', 'shortlisted', 'reserve', 'not_selected'], true)) {
            throw new HttpException(422, 'Keputusan tidak sah.');
        }
        $rank = $d === 'reserve' && ctype_digit((string) $req->input('reserve_rank')) ? (int) $req->input('reserve_rank') : null;
        $note = mb_substr(Text::clean($req->input('note'), true), 0, 1000);
        Db::run(
            'INSERT INTO shortlist_records (profile_id, decision, reserve_rank, note_enc, decided_by, decided_at, approved_by, approved_at)
             VALUES (?,?,?,?,?,?,NULL,NULL)
             ON DUPLICATE KEY UPDATE decision = VALUES(decision), reserve_rank = VALUES(reserve_rank), note_enc = VALUES(note_enc),
               decided_by = VALUES(decided_by), decided_at = VALUES(decided_at), approved_by = NULL, approved_at = NULL',
            [$p['id'], $d, $rank, $note !== '' ? Crypto::encrypt($note, 'shortlist.note') : null, $a['id'], Clock::nowString()]
        );
        Audit::log('ranking.decision', 'profile', $p['public_id'], 'success', ['decision' => $d, 'reserve_rank' => $rank]);
        admin_flash('Keputusan dalaman disimpan (belum diluluskan).');
        return Response::redirect('/admin/kedudukan?kategori=' . $p['category']);
    }

    public function approve(Request $req): Response
    {
        $a = Auth::requireAdmin('ranking.approve');
        Auth::requireStepUp($req);
        $cat = (string) $req->input('category');
        if (!isset(Options::CATEGORIES[$cat])) {
            throw new HttpException(422, 'Kategori tidak sah.');
        }
        $n = Db::run(
            "UPDATE shortlist_records sl JOIN team_profiles p ON p.id = sl.profile_id SET sl.approved_by = ?, sl.approved_at = ?
             WHERE p.category = ? AND sl.decision <> 'pending' AND sl.approved_at IS NULL",
            [$a['id'], Clock::nowString(), $cat]
        )->rowCount();
        Audit::log('ranking.approve', 'category', $cat, 'success', ['count' => $n]);
        admin_flash("$n keputusan diluluskan. Tiada pemberitahuan dihantar kepada pasukan.");
        return Response::redirect('/admin/kedudukan?kategori=' . $cat);
    }
}
