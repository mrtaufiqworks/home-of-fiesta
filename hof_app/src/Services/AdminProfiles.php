<?php
declare(strict_types=1);

namespace Hof\Services;

use Hof\Core\Auth;
use Hof\Core\Db;
use Hof\Core\HttpException;

/** Admin-side profile access scoping (resource-level authorisation). */
final class AdminProfiles
{
    /** @return array{0:string,1:array} SQL condition on alias p + params */
    public static function scope(): array
    {
        $a = Auth::requireAdmin();
        if (Auth::can('profiles.view_all')) {
            return ['1=1', []];
        }
        if (Auth::can('profiles.view_assigned')) {
            return ['p.id IN (SELECT profile_id FROM assessment_assignments WHERE admin_user_id = ?)', [$a['id']]];
        }
        return ['1=0', []];
    }

    public static function find(string $publicId): array
    {
        [$cond, $params] = self::scope();
        $p = Db::one("SELECT p.*, s.name AS school_name, s.school_type, s.state FROM team_profiles p LEFT JOIN schools s ON s.id = p.school_id WHERE p.public_id = ? AND $cond", [$publicId, ...$params]);
        if (!$p) {
            throw new HttpException(404, 'Profil tidak dijumpai.');
        }
        return $p;
    }

    /** Snapshot (submitted) or working data for drafts (view_all only). */
    public static function data(array $p): ?array
    {
        if ((int) $p['current_version'] > 0) {
            return ProfileService::currentSnapshot($p);
        }
        if (!Auth::can('profiles.view_all')) {
            return null;
        }
        $d = ProfileService::formData($p);
        $email = (string) \Hof\Core\Crypto::decrypt(Db::value('SELECT email_enc FROM users WHERE id = ?', [$p['user_id']]), 'users.email');
        return ProfileService::buildSnapshot($d, $email, '—', 0, (string) $p['updated_at']);
    }

    /** List query with filters. */
    public static function list(array $f, int $page, int $per = 25): array
    {
        [$cond, $params] = self::scope();
        $where = [$cond];
        $status = $f['status'] ?? 'active';
        if ($status === 'active') {
            $where[] = "p.status IN ('submitted','amending')";
        } elseif (isset(Options::STATUS[$status])) {
            $where[] = 'p.status = ?';
            $params[] = $status;
        }
        if (isset(Options::CATEGORIES[$f['category'] ?? ''])) {
            $where[] = 'p.category = ?';
            $params[] = $f['category'];
        }
        if (!empty($f['school']) && ctype_digit((string) $f['school'])) {
            $where[] = 'p.school_id = ?';
            $params[] = (int) $f['school'];
        }
        if (in_array($f['type'] ?? '', ['SBP', 'MRSM'], true)) {
            $where[] = 's.school_type = ?';
            $params[] = $f['type'];
        }
        if (!empty($f['state'])) {
            $where[] = 's.state = ?';
            $params[] = mb_substr((string) $f['state'], 0, 40);
        }
        foreach (['from' => '>=', 'to' => '<='] as $k => $op) {
            if (!empty($f[$k]) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $f[$k])) {
                $d = new \DateTimeImmutable($f[$k] . ($k === 'to' ? ' 23:59:59' : ' 00:00:00'), new \DateTimeZone('Asia/Kuala_Lumpur'));
                $where[] = "p.first_submitted_at $op ?";
                $params[] = utc_string($d);
            }
        }
        if (!empty($f['q'])) {
            $q = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_substr(trim((string) $f['q']), 0, 60)) . '%';
            $where[] = '(p.team_name LIKE ? OR s.name LIKE ? OR p.reference_no LIKE ?)';
            array_push($params, $q, $q, $q);
        }
        $sql = 'FROM team_profiles p LEFT JOIN schools s ON s.id = p.school_id WHERE ' . implode(' AND ', $where);
        $total = (int) Db::value("SELECT COUNT(*) $sql", $params);
        $page = max(1, min($page, max(1, (int) ceil($total / $per))));
        $rows = Db::all(
            "SELECT p.id, p.public_id, p.user_id, p.team_name, p.category, p.status, p.reference_no, p.first_submitted_at, p.submitted_at, p.updated_at,
                    s.name AS school_name, s.school_type, s.state,
                    (SELECT COUNT(*) FROM team_assessments ta WHERE ta.profile_id = p.id AND ta.status = 'final') AS n_final
             $sql ORDER BY COALESCE(p.first_submitted_at, p.updated_at) DESC LIMIT $per OFFSET " . (($page - 1) * $per),
            $params
        );
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => max(1, (int) ceil($total / $per))];
    }
}
