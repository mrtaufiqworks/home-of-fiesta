<?php
declare(strict_types=1);

namespace Hof\Controllers\Admin;

use Hof\Core\Audit;
use Hof\Core\Auth;
use Hof\Core\Db;
use Hof\Core\HttpException;
use Hof\Core\RateLimiter;
use Hof\Core\Request;
use Hof\Core\Response;
use Hof\Services\AdminProfiles;
use Hof\Services\AssessmentService;
use Hof\Services\Options;
use Hof\Services\PdfService;
use Hof\Services\ProfileService;
use Hof\Services\Text;
use Hof\Services\XlsxWriter;

final class ReportController
{
    public function index(Request $req): Response
    {
        Auth::requireAdmin('export.basic');
        $stats = Db::all("SELECT p.category, s.school_type, COUNT(*) AS n FROM team_profiles p LEFT JOIN schools s ON s.id = p.school_id WHERE p.status IN ('submitted','amending') GROUP BY p.category, s.school_type ORDER BY p.category, s.school_type");
        return admin_view('reports', ['title' => 'Laporan', 'stats' => $stats, 'canPii' => Auth::can('export.pii')]);
    }

    public function export(Request $req): Response
    {
        $a = Auth::requireAdmin('export.basic');
        RateLimiter::enforce('export|' . $a['id'], 10, 600);
        $format = $req->input('format') === 'csv' ? 'csv' : 'xlsx';
        $pii = $req->input('pii') === '1';
        $cat = isset(Options::CATEGORIES[$req->input('category') ?? '']) ? $req->input('category') : null;
        $withScores = $req->input('scores') === '1' && Auth::can('ranking.view');
        if ($pii) {
            Auth::requireAdmin('export.pii');
            Auth::requireStepUp($req);
        }
        $rows = [[
            'No. rujukan', 'Nama pasukan', 'Sekolah', 'Jenis', 'Negeri', 'Kategori', 'Status', 'Versi', 'Tarikh dikemukakan',
            'Tahun penubuhan', 'Instagram', 'Pemain aktif', 'Tahap keaktifan', 'Pernah sertai ASF', 'Pengalaman kejohanan', 'Bil. rekod kejohanan',
            'Kesiapsiagaan', 'Komitmen', 'Perancangan kewangan', 'Sumber pembiayaan', 'Latar belakang', 'Motivasi', 'Kekangan',
            ...($pii ? ['Nama Ketua Pasukan', 'Telefon', 'E-mel'] : []),
            ...($withScores ? ['Skor dalaman', 'Bil. penilaian muktamad', 'Keputusan dalaman'] : []),
        ]];
        $scores = [];
        if ($withScores) {
            foreach (array_keys(Options::CATEGORIES) as $c) {
                foreach (AssessmentService::ranking($c) as $r) {
                    $scores[$r['id']] = $r;
                }
            }
        }
        $profiles = Db::all("SELECT p.* FROM team_profiles p WHERE p.status IN ('submitted','amending')" . ($cat ? ' AND p.category = ?' : '') . ' ORDER BY p.category, p.reference_no', $cat ? [$cat] : []);
        foreach ($profiles as $p) {
            $s = ProfileService::currentSnapshot($p);
            if (!$s) {
                continue;
            }
            $rows[] = [
                $s['meta']['reference_no'], $s['team']['name'], $s['team']['school_name'], $s['team']['school_type'], $s['team']['state'],
                category_label($s['team']['category']), Options::STATUS[$p['status']], (int) $s['meta']['version'], fmt_my($s['meta']['submitted_at'], 'Y-m-d H:i'),
                (int) $s['team']['founded_year'], $s['team']['instagram'] ? '@' . $s['team']['instagram'] : '', (int) $s['profile']['active_players'],
                Options::label(Options::ACTIVITY, $s['profile']['activity_level']), Options::label(Options::YESNO, $s['profile']['asf_experience']),
                Options::label(Options::YESNO, $s['profile']['comp_experience']), count($s['achievements']),
                Options::label(Options::READINESS, $s['readiness']['level']), Options::label(Options::COMMITMENT, $s['readiness']['commitment']),
                Options::label(Options::FIN_PLAN, $s['financial']['plan']),
                implode(', ', array_map(fn ($x) => Options::label(Options::FIN_SOURCES, $x), $s['financial']['sources'])) . ($s['financial']['other'] ? ' (' . $s['financial']['other'] . ')' : ''),
                (string) $s['profile']['background'], (string) $s['readiness']['motivation'], (string) $s['readiness']['constraints'],
                ...($pii ? [$s['captain']['name'], Text::formatPhone($s['captain']['phone']), $s['captain']['email']] : []),
                ...($withScores ? [
                    isset($scores[$p['id']]['score']) && $scores[$p['id']]['score'] !== null ? round((float) $scores[$p['id']]['score'], 2) : '',
                    (int) ($scores[$p['id']]['n_final'] ?? 0),
                    $scores[$p['id']]['decision_label'] ?? '',
                ] : []),
            ];
        }
        Audit::log('export.' . ($pii ? 'pii' : 'basic'), 'export', $format, 'success', ['rows' => count($rows) - 1, 'category' => $cat, 'scores' => $withScores]);
        $name = 'ASF2027-profil-' . ($cat ? strtolower($cat) . '-' : '') . date('Ymd-His') . ($pii ? '-SULIT' : '');
        if ($format === 'csv') {
            return new Response(XlsxWriter::csv($rows), 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="' . $name . '.csv"']);
        }
        return new Response(XlsxWriter::build('Profil ASF2027', $rows), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $name . '.xlsx"',
        ]);
    }

    public function profilePdf(Request $req): Response
    {
        $a = Auth::requireAdmin();
        RateLimiter::enforce('pdf|' . $a['id'], 60, 600);
        $p = AdminProfiles::find($req->params['id']);
        $snap = ProfileService::currentSnapshot($p);
        if (!$snap) {
            throw new HttpException(404, 'Profil belum dikemukakan.');
        }
        $verify = [];
        foreach (Db::all('SELECT public_id, verify_status FROM team_achievements WHERE profile_id = ?', [$p['id']]) as $r) {
            $verify[$r['public_id']] = Options::VERIFY[$r['verify_status']];
        }
        $mask = !Auth::can('pii.reveal');
        Audit::log('export.profile_pdf', 'profile', $p['public_id'], 'success', ['masked' => $mask]);
        return new Response(PdfService::profile($snap, $p['status'], true, ['mask' => $mask, 'verify' => $verify]), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $snap['meta']['reference_no'] . '-dalaman.pdf"',
        ]);
    }

    public function assessmentPdf(Request $req): Response
    {
        Auth::requireAdmin('ranking.view');
        $cat = isset(Options::CATEGORIES[$req->query('kategori') ?? '']) ? $req->query('kategori') : 'ASF06';
        $rows = AssessmentService::ranking($cat);
        Audit::log('export.assessment_pdf', 'category', $cat);
        return new Response(PdfService::assessmentSummary($cat, $rows, AssessmentService::criteria()), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="ASF2027-ringkasan-penilaian-' . strtolower($cat) . '.pdf"',
        ]);
    }
}
