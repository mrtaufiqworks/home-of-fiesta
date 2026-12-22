<?php
declare(strict_types=1);

namespace Hof\Controllers\Admin;

use Hof\Core\Auth;
use Hof\Core\Clock;
use Hof\Core\Db;
use Hof\Core\Request;
use Hof\Core\Response;
use Hof\Services\AdminProfiles;
use Hof\Services\Period;

final class DashboardController
{
    public function index(Request $req): Response
    {
        $a = Auth::requireAdmin();
        [$cond, $params] = AdminProfiles::scope();
        $base = "FROM team_profiles p LEFT JOIN schools s ON s.id = p.school_id WHERE $cond";
        $active = "p.status IN ('submitted','amending')";
        $one = fn (string $extra) => (int) Db::value("SELECT COUNT(*) $base AND $extra", $params);

        $stats = [
            'submitted' => $one($active),
            'drafts'    => $one("p.status = 'draft'"),
            'asf06'     => $one("$active AND p.category = 'ASF06'"),
            'asf07'     => $one("$active AND p.category = 'ASF07'"),
            'amending'  => $one("p.status = 'amending'"),
        ];
        $stats['assessed'] = (int) Db::value("SELECT COUNT(DISTINCT p.id) $base AND $active AND EXISTS (SELECT 1 FROM team_assessments ta WHERE ta.profile_id = p.id AND ta.status = 'final')", $params);
        $stats['pending'] = $stats['submitted'] - $stats['assessed'];

        $byType = Db::all("SELECT COALESCE(s.school_type,'—') AS k, COUNT(*) AS n $base AND $active GROUP BY s.school_type ORDER BY n DESC", $params);
        $byState = Db::all("SELECT COALESCE(s.state,'—') AS k, COUNT(*) AS n $base AND $active GROUP BY s.state ORDER BY n DESC LIMIT 16", $params);
        $trend = [];
        $start = Clock::now()->setTimezone(new \DateTimeZone('Asia/Kuala_Lumpur'))->setTime(0, 0)->modify('-13 days');
        $rows = Db::all("SELECT DATE(CONVERT_TZ(p.first_submitted_at, '+00:00', '+08:00')) AS d, COUNT(*) AS n $base AND p.first_submitted_at IS NOT NULL AND p.first_submitted_at >= ? GROUP BY d", [...$params, utc_string($start)]);
        $map = array_column($rows, 'n', 'd');
        for ($i = 0; $i < 14; $i++) {
            $d = $start->modify("+$i days")->format('Y-m-d');
            $trend[] = ['d' => $d, 'n' => (int) ($map[$d] ?? 0)];
        }
        $evidence = Db::all("SELECT a.verify_status AS k, COUNT(*) AS n FROM team_achievements a JOIN team_profiles p ON p.id = a.profile_id LEFT JOIN schools s ON s.id = p.school_id WHERE $cond AND $active GROUP BY a.verify_status", $params);
        $quarantine = (int) Db::value("SELECT COUNT(*) FROM uploaded_files f JOIN team_profiles p ON p.id = f.profile_id WHERE $cond AND f.status = 'quarantine' AND f.deleted_at IS NULL AND $active", $params);
        $mailFailed = Auth::can('email.send') ? (int) Db::value("SELECT COUNT(*) FROM notification_outbox WHERE status = 'failed'") : null;
        $myAssess = Auth::can('assess.own') ? Db::one("SELECT COUNT(*) AS total, SUM(ta.status = 'final') AS done FROM assessment_assignments aa LEFT JOIN team_assessments ta ON ta.profile_id = aa.profile_id AND ta.assessor_id = aa.admin_user_id WHERE aa.admin_user_id = ?", [$a['id']]) : null;

        return admin_view('dashboard', [
            'title' => 'Dashboard', 'stats' => $stats, 'byType' => $byType, 'byState' => $byState, 'trend' => $trend,
            'evidence' => array_column($evidence, 'n', 'k'), 'quarantine' => $quarantine, 'mailFailed' => $mailFailed,
            'state' => Period::state(), 'openAt' => Period::openAt(), 'closeAt' => Period::closeAt(), 'myAssess' => $myAssess,
        ]);
    }
}
