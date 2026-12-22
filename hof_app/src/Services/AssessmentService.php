<?php
declare(strict_types=1);

namespace Hof\Services;

use Hof\Core\Db;

/** Internal scoring & ranking (server-side only; never exposed to captains or public APIs). */
final class AssessmentService
{
    public static function criteria(bool $activeOnly = true): array
    {
        return Db::all('SELECT * FROM assessment_criteria' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY sort_order, id');
    }

    /** Weighted total on a 0–100 scale; scores are 1–5 per criterion. */
    public static function total(array $scores, array $criteria): float
    {
        $t = 0.0;
        foreach ($criteria as $c) {
            $s = (int) ($scores[$c['id']] ?? 0);
            $t += $s / 5 * (float) $c['weight'];
        }
        return round($t, 2);
    }

    /**
     * Ranking for one category. Consolidated score = mean of FINAL, non-conflicted assessments.
     * Tie-break: readiness, commitment, activity (criterion means), then earliest first submission.
     */
    public static function ranking(string $category): array
    {
        $rows = Db::all(
            "SELECT p.id, p.public_id, p.team_name, p.reference_no, p.first_submitted_at, s.name AS school_name, s.school_type, s.state,
                    AVG(CASE WHEN ta.status = 'final' AND ta.coi_has_conflict = 0 THEN ta.total_score END) AS score,
                    SUM(ta.status = 'final' AND ta.coi_has_conflict = 0) AS n_final,
                    SUM(ta.status = 'stale') AS n_stale,
                    sl.decision, sl.reserve_rank, sl.approved_at
             FROM team_profiles p
             LEFT JOIN schools s ON s.id = p.school_id
             LEFT JOIN team_assessments ta ON ta.profile_id = p.id
             LEFT JOIN shortlist_records sl ON sl.profile_id = p.id
             WHERE p.category = ? AND p.status IN ('submitted','amending')
             GROUP BY p.id",
            [$category]
        );
        $means = [];
        foreach (Db::all(
            "SELECT ta.profile_id, c.code, AVG(sc.score) AS m
             FROM assessment_scores sc
             JOIN team_assessments ta ON ta.id = sc.assessment_id AND ta.status = 'final' AND ta.coi_has_conflict = 0
             JOIN assessment_criteria c ON c.id = sc.criterion_id
             JOIN team_profiles p ON p.id = ta.profile_id AND p.category = ?
             GROUP BY ta.profile_id, c.code",
            [$category]
        ) as $m) {
            $means[$m['profile_id']][$m['code']] = (float) $m['m'];
        }
        foreach ($rows as &$r) {
            $r['tb'] = $means[$r['id']] ?? [];
            $r['score'] = $r['score'] !== null ? (float) $r['score'] : null;
            $r['decision'] = $r['decision'] ?? 'pending';
            $r['decision_label'] = ['pending' => 'Belum diputuskan', 'shortlisted' => 'Senarai pendek', 'reserve' => 'Simpanan', 'not_selected' => 'Tidak dipilih'][$r['decision']];
        }
        unset($r);
        usort($rows, function ($a, $b) {
            if ($a['score'] === null || $b['score'] === null) {
                return ($a['score'] === null) <=> ($b['score'] === null);
            }
            if (abs($a['score'] - $b['score']) > 0.0001) {
                return $b['score'] <=> $a['score'];
            }
            foreach (['readiness', 'commitment', 'activity'] as $k) {
                $x = $a['tb'][$k] ?? 0;
                $y = $b['tb'][$k] ?? 0;
                if (abs($x - $y) > 0.0001) {
                    return $y <=> $x;
                }
            }
            return strcmp((string) $a['first_submitted_at'], (string) $b['first_submitted_at']);
        });
        return $rows;
    }
}
