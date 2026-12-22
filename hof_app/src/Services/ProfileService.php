<?php
declare(strict_types=1);

namespace Hof\Services;

use Hof\Core\Audit;
use Hof\Core\Clock;
use Hof\Core\Config;
use Hof\Core\Crypto;
use Hof\Core\Db;
use Hof\Core\HttpException;

/**
 * Captain-facing profile operations. Every method takes the authenticated user id and
 * enforces object ownership server-side (no IDOR).
 */
final class ProfileService
{
    public const MAX_ACHIEVEMENTS = 10;
    public const LOCKED_MSG = 'Profil telah dikemukakan dan tidak boleh dipinda. Sila hubungi penganjur sekiranya terdapat pembetulan.';

    /**
     * What may the captain edit right now?
     *  - null  → everything (a draft within the submission period / extension)
     *  - array → only these correction fields (admin correction request, until its deadline)
     * Throws 403 otherwise. Server-side source of truth for every captain write.
     */
    public static function editScope(array $p): ?array
    {
        if ($p['status'] === 'draft') {
            if (!Period::canEdit((int) $p['id'])) {
                throw new HttpException(403, 'Tempoh pengemukaan telah tamat.');
            }
            return null;
        }
        if ($p['status'] === 'amending') {
            $c = CorrectionService::open((int) $p['id']);
            if ($c && !$c['expired']) {
                return $c['field_list'];
            }
            throw new HttpException(403, 'Tempoh pembetulan telah tamat. Sila hubungi penganjur.', ['code' => 'locked']);
        }
        throw new HttpException(403, self::LOCKED_MSG, ['code' => 'locked']);
    }

    /** Throws unless the given correction field (or full draft access) is allowed. */
    public static function requireField(?array $scope, string $field): void
    {
        if ($scope !== null && !in_array($field, $scope, true)) {
            throw new HttpException(403, 'Bahagian ini tidak dibuka untuk pembetulan.', ['code' => 'field_locked']);
        }
    }

    // ------------------------------------------------------------------ loading
    public static function ownedBy(int $userId): ?array
    {
        return Db::one('SELECT * FROM team_profiles WHERE user_id = ? AND status <> ? ORDER BY id ASC LIMIT 1', [$userId, 'withdrawn']);
    }

    /** Fetch a profile only if owned by $userId — otherwise 404 (no existence leak). */
    public static function requireOwned(int $userId, ?string $publicId = null): array
    {
        $p = $publicId === null
            ? self::ownedBy($userId)
            : Db::one('SELECT * FROM team_profiles WHERE public_id = ? AND user_id = ?', [$publicId, $userId]);
        if (!$p) {
            throw new HttpException(404, 'Profil tidak dijumpai.');
        }
        return $p;
    }

    /** Create a draft if the user has none (subject to period & account limits). */
    public static function ensureDraft(array $user): array
    {
        $p = self::ownedBy((int) $user['id']);
        if ($p) {
            return $p;
        }
        if (!Period::isOpen()) {
            throw new HttpException(403, 'Tempoh pengemukaan tidak dibuka.');
        }
        $count = (int) Db::value("SELECT COUNT(*) FROM team_profiles WHERE user_id = ? AND status <> 'withdrawn'", [$user['id']]);
        if ($count >= (int) $user['max_profiles']) {
            throw new HttpException(403, 'Akaun ini telah mencapai had profil.');
        }
        $now = Clock::nowString();
        $id = Db::tx(function () use ($user, $now) {
            $id = Db::insert('team_profiles', [
                'public_id'  => Crypto::uuid(),
                'user_id'    => $user['id'],
                'status'     => 'draft',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            Db::insert('captain_contacts', ['profile_id' => $id, 'updated_at' => $now]);
            Db::insert('financial_planning', ['profile_id' => $id, 'updated_at' => $now]);
            return $id;
        });
        Audit::log('profile.create', 'profile', $id);
        return Db::one('SELECT * FROM team_profiles WHERE id = ?', [$id]);
    }

    /** Full editable data for the owner (never includes assessment fields). */
    public static function formData(array $p): array
    {
        $cc = Db::one('SELECT name_enc, phone_enc FROM captain_contacts WHERE profile_id = ?', [$p['id']]) ?? [];
        $fp = Db::one('SELECT plan_status, sources, other_text FROM financial_planning WHERE profile_id = ?', [$p['id']]) ?? [];
        $school = $p['school_id'] ? Db::one('SELECT id, name, school_type, state FROM schools WHERE id = ?', [$p['school_id']]) : null;
        $files = Db::all('SELECT public_id, achievement_id, kind, original_name, mime, size_bytes FROM uploaded_files WHERE profile_id = ? AND deleted_at IS NULL ORDER BY id', [$p['id']]);
        $achRows = Db::all('SELECT id, public_id, name, year, organizer, result, result_other, detail, proof_url FROM team_achievements WHERE profile_id = ? ORDER BY sort_order, id', [$p['id']]);
        $fileOut = static fn ($f) => ['id' => $f['public_id'], 'name' => $f['original_name'], 'mime' => $f['mime'], 'size' => (int) $f['size_bytes']];
        $achievements = [];
        foreach ($achRows as $a) {
            $achievements[] = [
                'id' => $a['public_id'], 'name' => $a['name'], 'year' => $a['year'], 'organizer' => $a['organizer'],
                'result' => $a['result'], 'result_other' => $a['result_other'], 'detail' => $a['detail'], 'proof_url' => $a['proof_url'],
                'files' => array_values(array_map($fileOut, array_filter($files, fn ($f) => $f['kind'] === 'evidence' && (int) $f['achievement_id'] === (int) $a['id']))),
            ];
        }
        $logo = array_values(array_filter($files, fn ($f) => $f['kind'] === 'logo'));
        return [
            'public_id'      => $p['public_id'],
            'status'         => $p['status'],
            'row_version'    => (int) $p['row_version'],
            'reference_no'   => $p['reference_no'],
            'team_name'      => $p['team_name'],
            'school_id'      => $p['school_id'] ? (int) $p['school_id'] : null,
            'school'         => $school,
            'category'       => $p['category'],
            'founded_year'   => $p['founded_year'] ? (int) $p['founded_year'] : null,
            'instagram'      => $p['instagram'],
            'logo'           => $logo ? $fileOut($logo[0]) : null,
            'captain_name'   => Crypto::decrypt($cc['name_enc'] ?? null, 'cc.name'),
            'captain_phone'  => Text::formatPhone(Crypto::decrypt($cc['phone_enc'] ?? null, 'cc.phone')) ?: Crypto::decrypt($cc['phone_enc'] ?? null, 'cc.phone'),
            'background'     => $p['background'],
            'active_players' => $p['active_players'] !== null ? (int) $p['active_players'] : null,
            'activity_level' => $p['activity_level'],
            'asf_experience' => $p['asf_experience'],
            'comp_experience'=> $p['comp_experience'],
            'achievements'   => $achievements,
            'documents'      => array_values(array_map($fileOut, array_filter($files, fn ($f) => $f['kind'] === 'document'))),
            'readiness'      => $p['readiness'],
            'motivation'     => $p['motivation'],
            'commitment'     => $p['commitment'],
            'constraints'    => $p['constraints_text'],
            'fin_plan'       => $fp['plan_status'] ?? null,
            'fin_sources'    => array_values(array_filter(explode(',', (string) ($fp['sources'] ?? '')))),
            'fin_other'      => $fp['other_text'] ?? null,
        ];
    }

    // ------------------------------------------------------------------ saving
    /**
     * Save a draft (lenient: stores partial data; strict validation happens per step & on submit).
     * Optimistic concurrency via row_version.
     */
    public static function saveDraft(array $p, int $userId, array $in, int $rowVersion): int
    {
        if ((int) $p['user_id'] !== $userId) {
            throw new HttpException(404, 'Profil tidak dijumpai.');
        }
        $scope = self::editScope($p);
        if ($scope !== null) {
            // Correction mode: silently drop every key outside the unlocked fields.
            $in = array_intersect_key($in, array_flip(CorrectionService::payloadKeys($scope)));
        }
        $locked = $p['status'] !== 'draft';
        $str = static fn ($k, $max, $multi = false) => array_key_exists($k, $in) ? mb_substr(Text::clean(is_scalar($in[$k]) ? (string) $in[$k] : '', $multi), 0, $max) : null;
        $int = static function ($k, $min, $max) use ($in) {
            if (!array_key_exists($k, $in)) {
                return false;
            }
            $v = $in[$k];
            if ($v === '' || $v === null) {
                return null;
            }
            return (is_numeric($v) && (int) $v == $v && (int) $v >= $min && (int) $v <= $max) ? (int) $v : null;
        };
        $enum = static fn ($k, array $set) => array_key_exists($k, $in) ? (is_string($in[$k]) && isset($set[$in[$k]]) ? $in[$k] : null) : false;

        $upd = [];
        if (($v = $str('team_name', 60)) !== null) {
            $upd['team_name'] = $v === '' ? null : mb_strtoupper($v, 'UTF-8');
        }
        if (!$locked) {
            if (($v = $int('school_id', 1, PHP_INT_MAX)) !== false) {
                $upd['school_id'] = ($v && Db::value('SELECT 1 FROM schools WHERE id = ? AND is_active = 1', [$v])) ? $v : null;
            }
            if (($v = $enum('category', Options::CATEGORIES)) !== false) {
                $upd['category'] = $v;
            }
        }
        if (($v = $int('founded_year', 1950, Options::currentYearMY())) !== false) {
            $upd['founded_year'] = $v;
        }
        if (array_key_exists('instagram', $in)) {
            $ig = Text::instagram(is_string($in['instagram']) ? $in['instagram'] : '');
            $upd['instagram'] = $ig === null ? null : ($ig === '' ? mb_substr(Text::clean((string) $in['instagram']), 0, 30) : $ig);
        }
        if (($v = $str('background', 1500, true)) !== null) {
            $upd['background'] = $v === '' ? null : $v;
        }
        if (($v = $int('active_players', 0, 500)) !== false) {
            $upd['active_players'] = $v;
        }
        foreach ([['activity_level', Options::ACTIVITY], ['asf_experience', Options::YESNO], ['comp_experience', Options::YESNO], ['readiness', Options::READINESS], ['commitment', Options::COMMITMENT]] as [$k, $set]) {
            if (($v = $enum($k, $set)) !== false) {
                $upd[$k] = $v;
            }
        }
        if (($v = $str('motivation', 1000, true)) !== null) {
            $upd['motivation'] = $v === '' ? null : $v;
        }
        if (($v = $str('constraints', 500, true)) !== null) {
            $upd['constraints_text'] = $v === '' ? null : $v;
        }

        $discard = ($upd['comp_experience'] ?? null) === 'N';
        if ($discard) {
            $n = (int) Db::value('SELECT COUNT(*) FROM team_achievements WHERE profile_id = ?', [$p['id']]);
            if ($n > 0 && empty($in['confirm_discard'])) {
                throw new HttpException(409, 'Rekod kejohanan akan dibuang. Sila sahkan.', ['code' => 'confirm_discard']);
            }
        }

        return Db::tx(function () use ($p, $userId, $in, $upd, $rowVersion, $str, $enum, $discard, $locked) {
            $now = Clock::nowString();
            $upd['row_version'] = $rowVersion + 1;
            $upd['updated_at'] = $now;
            $n = Db::update('team_profiles', $upd, 'id = ? AND user_id = ? AND row_version = ?', [$p['id'], $userId, $rowVersion]);
            if ($n !== 1) {
                throw new HttpException(409, 'Profil telah dikemas kini di tempat lain. Sila muat semula halaman.', ['code' => 'stale']);
            }
            // Captain contact (encrypted)
            $cc = [];
            if (($v = $str('captain_name', 100)) !== null) {
                $cc['name_enc'] = $v === '' ? null : Crypto::encrypt(mb_strtoupper($v, 'UTF-8'), 'cc.name');
            }
            if (($v = $str('captain_phone', 25)) !== null) {
                $norm = Text::phone($v);
                $cc['phone_enc'] = $v === '' ? null : Crypto::encrypt($norm ?? $v, 'cc.phone');
                $cc['phone_bidx'] = $norm ? Crypto::blindIndex($norm, 'phone') : null;
            }
            if ($cc) {
                $cc['updated_at'] = $now;
                Db::update('captain_contacts', $cc, 'profile_id = ?', [$p['id']]);
            }
            // Financial planning
            $fp = [];
            if (($v = $enum('fin_plan', Options::FIN_PLAN)) !== false) {
                $fp['plan_status'] = $v;
            }
            if (array_key_exists('fin_sources', $in) && is_array($in['fin_sources'])) {
                $src = array_values(array_unique(array_filter($in['fin_sources'], fn ($s) => is_string($s) && isset(Options::FIN_SOURCES[$s]))));
                $fp['sources'] = $src ? implode(',', $src) : null;
            }
            if (($v = $str('fin_other', 150)) !== null) {
                $fp['other_text'] = $v === '' ? null : $v;
            }
            if ($fp) {
                $fp['updated_at'] = $now;
                Db::update('financial_planning', $fp, 'profile_id = ?', [$p['id']]);
            }
            // Achievements
            if ($discard) {
                self::deleteAllAchievements((int) $p['id']);
            } elseif (isset($in['achievements']) && is_array($in['achievements'])) {
                self::syncAchievements((int) $p['id'], array_slice($in['achievements'], 0, self::MAX_ACHIEVEMENTS));
            }
            return $rowVersion + 1;
        });
    }

    private static function syncAchievements(int $profileId, array $items): void
    {
        $existing = [];
        foreach (Db::all('SELECT id, public_id, name, year, organizer, result, result_other, detail, proof_url FROM team_achievements WHERE profile_id = ?', [$profileId]) as $r) {
            $existing[$r['public_id']] = $r;
        }
        foreach (array_values($items) as $i => $a) {
            if (!is_array($a) || !is_string($a['id'] ?? null) || !isset($existing[$a['id']])) {
                continue; // ownership: only records belonging to this profile
            }
            $c = static fn ($k, $max) => mb_substr(Text::clean(is_scalar($a[$k] ?? null) ? (string) $a[$k] : ''), 0, $max) ?: null;
            $year = $a['year'] ?? null;
            $year = (is_numeric($year) && (int) $year >= 1990 && (int) $year <= Options::currentYearMY()) ? (int) $year : null;
            $result = is_string($a['result'] ?? null) && isset(Options::RESULTS[$a['result']]) ? $a['result'] : null;
            $url = Text::proofUrl(is_string($a['proof_url'] ?? null) ? $a['proof_url'] : '');
            $row = [
                'sort_order'   => $i,
                'name'         => $c('name', 120),
                'year'         => $year,
                'organizer'    => $c('organizer', 120),
                'result'       => $result,
                'result_other' => $result === 'lain' ? $c('result_other', 120) : null,
                'detail'       => $c('detail', 150),
                'proof_url'    => $url === null ? null : ($url === '' ? mb_substr(Text::clean((string) $a['proof_url']), 0, 500) : $url),
                'updated_at'   => Clock::nowString(),
            ];
            $old = $existing[$a['id']];
            foreach (['name', 'year', 'organizer', 'result', 'result_other', 'detail', 'proof_url'] as $k) {
                if ((string) $old[$k] !== (string) $row[$k]) {
                    // Content changed → previous verification no longer applies.
                    $row['verify_status'] = 'belum';
                    $row['verify_reason'] = null;
                    break;
                }
            }
            Db::update('team_achievements', $row, 'id = ? AND profile_id = ?', [$old['id'], $profileId]);
        }
    }

    public static function addAchievement(array $p): string
    {
        $n = (int) Db::value('SELECT COUNT(*) FROM team_achievements WHERE profile_id = ?', [$p['id']]);
        if ($n >= self::MAX_ACHIEVEMENTS) {
            throw new HttpException(422, 'Maksimum ' . self::MAX_ACHIEVEMENTS . ' rekod kejohanan.');
        }
        $pid = Crypto::uuid();
        Db::insert('team_achievements', [
            'public_id' => $pid, 'profile_id' => $p['id'], 'sort_order' => $n,
            'created_at' => Clock::nowString(), 'updated_at' => Clock::nowString(),
        ]);
        self::touch($p);
        return $pid;
    }

    public static function deleteAchievement(array $p, string $publicId): void
    {
        $a = Db::one('SELECT id FROM team_achievements WHERE public_id = ? AND profile_id = ?', [$publicId, $p['id']]);
        if (!$a) {
            throw new HttpException(404, 'Rekod tidak dijumpai.');
        }
        Db::tx(function () use ($a, $p) {
            foreach (Db::all('SELECT * FROM uploaded_files WHERE achievement_id = ? AND deleted_at IS NULL', [$a['id']]) as $f) {
                FileService::remove($f, (int) $p['current_version'] > 0);
            }
            Db::run('DELETE FROM team_achievements WHERE id = ?', [$a['id']]);
            self::touch($p);
        });
    }

    private static function deleteAllAchievements(int $profileId): void
    {
        $p = Db::one('SELECT current_version FROM team_profiles WHERE id = ?', [$profileId]);
        foreach (Db::all("SELECT * FROM uploaded_files WHERE profile_id = ? AND kind = 'evidence' AND deleted_at IS NULL", [$profileId]) as $f) {
            FileService::remove($f, (int) $p['current_version'] > 0);
        }
        Db::run('DELETE FROM team_achievements WHERE profile_id = ?', [$profileId]);
    }

    /** Mark profile as touched (status unchanged). */
    public static function touch(array $p): void
    {
        Db::run('UPDATE team_profiles SET updated_at = ?, row_version = row_version + 1 WHERE id = ?', [Clock::nowString(), $p['id']]);
    }

    // ------------------------------------------------------------------ validation
    /** @return array<string,string> field => message */
    public static function validate(array $d, array $steps = [1, 2, 3, 4, 5]): array
    {
        $err = [];
        $year = Options::currentYearMY();
        if (in_array(1, $steps, true)) {
            $tn = (string) ($d['team_name'] ?? '');
            if ($tn === '') {
                $err['team_name'] = 'Sila isi nama pasukan.';
            } elseif (!Text::validTeamName($tn)) {
                $err['team_name'] = 'Nama pasukan mengandungi aksara yang tidak dibenarkan.';
            }
            if (empty($d['school_id'])) {
                $err['school_id'] = 'Sila pilih sekolah.';
            }
            if (!isset(Options::CATEGORIES[$d['category'] ?? ''])) {
                $err['category'] = 'Sila pilih kategori.';
            }
            $fy = $d['founded_year'] ?? null;
            if (!$fy || $fy < 1950 || $fy > $year) {
                $err['founded_year'] = 'Sila pilih tahun penubuhan yang sah.';
            }
            if (($d['instagram'] ?? '') !== '' && $d['instagram'] !== null && Text::instagram($d['instagram']) === '') {
                $err['instagram'] = 'Nama pengguna Instagram tidak sah.';
            }
        }
        if (in_array(2, $steps, true)) {
            $cn = (string) ($d['captain_name'] ?? '');
            if ($cn === '') {
                $err['captain_name'] = 'Sila isi nama penuh.';
            } elseif (!Text::validPersonName($cn)) {
                $err['captain_name'] = 'Nama mengandungi aksara yang tidak dibenarkan.';
            }
            if (Text::phone($d['captain_phone'] ?? '') === null) {
                $err['captain_phone'] = 'Nombor telefon tidak sah.';
            }
        }
        if (in_array(3, $steps, true)) {
            $bg = (string) ($d['background'] ?? '');
            if ($bg === '') {
                $err['background'] = 'Sila isi latar belakang pasukan.';
            } elseif (Text::wordCount($bg) > 150) {
                $err['background'] = 'Maksimum 150 patah perkataan.';
            }
            if (!isset($d['active_players']) || $d['active_players'] === null || $d['active_players'] < 0) {
                $err['active_players'] = 'Sila isi bilangan pemain aktif.';
            }
            if (!isset(Options::ACTIVITY[$d['activity_level'] ?? ''])) {
                $err['activity_level'] = 'Sila pilih tahap keaktifan.';
            }
            if (!isset(Options::YESNO[$d['asf_experience'] ?? ''])) {
                $err['asf_experience'] = 'Sila pilih satu jawapan.';
            }
            if (!isset(Options::YESNO[$d['comp_experience'] ?? ''])) {
                $err['comp_experience'] = 'Sila pilih satu jawapan.';
            } elseif ($d['comp_experience'] === 'Y') {
                $ach = $d['achievements'] ?? [];
                if (!$ach) {
                    $err['achievements'] = 'Sila tambah sekurang-kurangnya satu rekod kejohanan.';
                }
                foreach ($ach as $a) {
                    $k = 'ach.' . $a['id'] . '.';
                    if (empty($a['name'])) {
                        $err[$k . 'name'] = 'Sila isi nama kejohanan.';
                    }
                    if (empty($a['year'])) {
                        $err[$k . 'year'] = 'Sila pilih tahun.';
                    }
                    if (!isset(Options::RESULTS[$a['result'] ?? ''])) {
                        $err[$k . 'result'] = 'Sila pilih pencapaian.';
                    } elseif ($a['result'] === 'lain' && empty($a['result_other'])) {
                        $err[$k . 'result_other'] = 'Sila nyatakan pencapaian.';
                    }
                    if (!empty($a['proof_url']) && Text::proofUrl($a['proof_url']) === '') {
                        $err[$k . 'proof_url'] = 'Pautan mesti bermula dengan http:// atau https://';
                    }
                }
            }
        }
        if (in_array(4, $steps, true)) {
            if (!isset(Options::READINESS[$d['readiness'] ?? ''])) {
                $err['readiness'] = 'Sila pilih tahap kesiapsiagaan.';
            }
            $mo = (string) ($d['motivation'] ?? '');
            if ($mo === '') {
                $err['motivation'] = 'Sila isi motivasi penyertaan.';
            } elseif (Text::wordCount($mo) > 100) {
                $err['motivation'] = 'Maksimum 100 patah perkataan.';
            }
            if (!isset(Options::COMMITMENT[$d['commitment'] ?? ''])) {
                $err['commitment'] = 'Sila pilih satu jawapan.';
            }
        }
        if (in_array(5, $steps, true)) {
            if (!isset(Options::FIN_PLAN[$d['fin_plan'] ?? ''])) {
                $err['fin_plan'] = 'Sila pilih satu jawapan.';
            }
            $src = $d['fin_sources'] ?? [];
            if (!$src) {
                $err['fin_sources'] = 'Sila pilih sekurang-kurangnya satu sumber.';
            } elseif (in_array('perancangan', $src, true) && count($src) > 1) {
                $err['fin_sources'] = '"Masih dalam perancangan" tidak boleh dipilih bersama pilihan lain.';
            } elseif (in_array('lain', $src, true) && empty($d['fin_other'])) {
                $err['fin_other'] = 'Sila nyatakan sumber lain.';
            }
        }
        return $err;
    }

    // ------------------------------------------------------------------ submission
    /**
     * Transactional, idempotent submission.
     * @return array{reference:string,version:int,amended:bool}
     */
    public static function submit(int $userId, array $declarations, string $idemKey): array
    {
        $idemHash = hash('sha256', $userId . '|' . $idemKey);
        $prev = Db::value('SELECT response_json FROM idempotency_keys WHERE ikey = ? AND user_id = ?', [$idemHash, $userId]);
        if ($prev) {
            return json_decode((string) $prev, true);
        }
        sort($declarations);
        if ($declarations !== [1, 2, 3, 4, 5]) {
            throw new HttpException(422, 'Sila tandakan semua pengakuan.', ['errors' => ['declarations' => 'Semua pengakuan wajib ditandakan.']]);
        }

        try {
            $result = Db::tx(function () use ($userId, $idemHash) {
                $p = Db::one("SELECT * FROM team_profiles WHERE user_id = ? AND status <> 'withdrawn' ORDER BY id LIMIT 1 FOR UPDATE", [$userId]);
                if (!$p) {
                    throw new HttpException(404, 'Profil tidak dijumpai.');
                }
                $scope = self::editScope($p); // draft in period, or open correction before its deadline
                $data = self::formData($p);
                $errors = self::validate($data);
                if ($errors) {
                    throw new HttpException(422, 'Terdapat maklumat yang belum lengkap.', ['errors' => $errors]);
                }
                // Business rule: one active submitted profile per school + category.
                $clash = Db::value(
                    "SELECT id FROM team_profiles WHERE school_id = ? AND category = ? AND status IN ('submitted','amending') AND id <> ? FOR UPDATE",
                    [$p['school_id'], $p['category'], $p['id']]
                );
                if ($clash) {
                    throw new HttpException(409, 'Profil bagi sekolah dan kategori ini telah dikemukakan. Sekiranya terdapat pertikaian, sila mohon semakan penganjur.', ['code' => 'slot_taken']);
                }
                $amended = (int) $p['current_version'] > 0;
                $ref = $p['reference_no'];
                if (!$ref) {
                    Db::run("UPDATE sequences SET value = LAST_INSERT_ID(value + 1) WHERE name = 'tp_ref'");
                    $ref = sprintf('ASF27-TP-%04d', (int) Db::value('SELECT LAST_INSERT_ID()'));
                }
                $version = (int) $p['current_version'] + 1;
                $now = Clock::nowString();
                Db::update('team_profiles', [
                    'status'             => 'submitted',
                    'reference_no'       => $ref,
                    'current_version'    => $version,
                    'submitted_at'       => $now,
                    'first_submitted_at' => $p['first_submitted_at'] ?? $now,
                    'row_version'        => (int) $p['row_version'] + 1,
                    'updated_at'         => $now,
                ], 'id = ?', [$p['id']]);

                $user = Db::one('SELECT email_enc FROM users WHERE id = ?', [$userId]);
                $snapshot = self::buildSnapshot($data, (string) Crypto::decrypt($user['email_enc'], 'users.email'), $ref, $version, $now);
                $json = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $relevant = $snapshot;
                unset($relevant['meta'], $relevant['captain']);
                $relevantHash = hash('sha256', json_encode($relevant, JSON_UNESCAPED_UNICODE));
                $prevRelevant = Db::value('SELECT relevant_sha256 FROM profile_versions WHERE profile_id = ? ORDER BY version_no DESC LIMIT 1', [$p['id']]);
                Db::insert('profile_versions', [
                    'profile_id'      => $p['id'],
                    'version_no'      => $version,
                    'snapshot_enc'    => Crypto::encrypt($json, 'pv.snapshot'),
                    'snapshot_sha256' => hash('sha256', $json),
                    'relevant_sha256' => $relevantHash,
                    'submitted_by'    => $userId,
                    'created_at'      => $now,
                ]);
                Db::insert('declarations', [
                    'profile_id'          => $p['id'],
                    'version_no'          => $version,
                    'declaration_version' => Settings::get('declaration_version', 'v1'),
                    'privacy_version'     => Settings::get('privacy_version', 'v1'),
                    'accepted_items'      => '1,2,3,4,5',
                    'user_id'             => $userId,
                    'created_at'          => $now,
                ]);
                if ($scope !== null) {
                    CorrectionService::complete((int) $p['id']);
                }
                if ($amended && $prevRelevant !== $relevantHash) {
                    // Business rule 9: stale assessments when relevant answers change.
                    Db::run("UPDATE team_assessments SET status = 'stale', updated_at = ? WHERE profile_id = ? AND status <> 'stale'", [$now, $p['id']]);
                }
                $resp = ['reference' => $ref, 'version' => $version, 'amended' => $amended];
                Db::insert('idempotency_keys', ['ikey' => $idemHash, 'user_id' => $userId, 'response_json' => json_encode($resp), 'created_at' => $now]);

                Mailer::queue($snapshot['captain']['email'], 'submitted', $amended ? 'Pindaan Profil Pasukan Diterima — ' . $ref : 'Profil Pasukan Berjaya Dikemukakan — ' . $ref, [
                    'team_name'    => $data['team_name'],
                    'category'     => category_label($data['category']),
                    'reference'    => $ref,
                    'submitted_at' => fmt_my($now),
                    'url'          => Config::appUrl() . '/asf2027/profiling/profil',
                    'amended'      => $amended,
                    'preheader'    => 'No. rujukan ' . $ref,
                ], 3, 'submitted:' . $p['id'] . ':' . $version, (int) $p['id']);

                Audit::log($amended ? 'profile.amend_submit' : 'profile.submit', 'profile', $p['id'], 'success', ['version' => $version, 'ref' => $ref]);
                return $resp;
            });
        } catch (\PDOException $e) {
            if (Db::isDuplicate($e)) {
                // The unique slot index caught a concurrent submission for the same school + category.
                throw new HttpException(409, 'Profil bagi sekolah dan kategori ini telah dikemukakan. Sekiranya terdapat pertikaian, sila mohon semakan penganjur.', ['code' => 'slot_taken']);
            }
            throw $e;
        }
        Mailer::flushSoon(3);
        return $result;
    }

    public static function buildSnapshot(array $d, string $email, string $ref, int $version, string $now): array
    {
        return [
            'meta' => [
                'reference_no'        => $ref,
                'version'             => $version,
                'submitted_at'        => $now,
                'declaration_version' => Settings::get('declaration_version', 'v1'),
                'privacy_version'     => Settings::get('privacy_version', 'v1'),
            ],
            'team' => [
                'name'         => $d['team_name'],
                'school_id'    => $d['school_id'],
                'school_name'  => $d['school']['name'] ?? null,
                'school_type'  => $d['school']['school_type'] ?? null,
                'state'        => $d['school']['state'] ?? null,
                'category'     => $d['category'],
                'founded_year' => $d['founded_year'],
                'instagram'    => $d['instagram'],
                'logo'         => $d['logo'],
            ],
            'captain' => [
                'name'  => $d['captain_name'],
                'phone' => Text::phone($d['captain_phone']),
                'email' => $email,
            ],
            'profile' => [
                'background'      => $d['background'],
                'active_players'  => $d['active_players'],
                'activity_level'  => $d['activity_level'],
                'asf_experience'  => $d['asf_experience'],
                'comp_experience' => $d['comp_experience'],
                'documents'       => $d['documents'],
            ],
            'achievements' => $d['comp_experience'] === 'Y' ? $d['achievements'] : [],
            'readiness' => [
                'level'       => $d['readiness'],
                'motivation'  => $d['motivation'],
                'commitment'  => $d['commitment'],
                'constraints' => $d['constraints'],
            ],
            'financial' => [
                'plan'    => $d['fin_plan'],
                'sources' => $d['fin_sources'],
                'other'   => in_array('lain', $d['fin_sources'], true) ? $d['fin_other'] : null,
            ],
        ];
    }

    /** Latest submitted snapshot (decrypted) — used for confirmation, PDF and admin review. */
    public static function latestSnapshot(int $profileId, ?int $version = null): ?array
    {
        $row = $version === null
            ? Db::one('SELECT * FROM profile_versions WHERE profile_id = ? ORDER BY version_no DESC LIMIT 1', [$profileId])
            : Db::one('SELECT * FROM profile_versions WHERE profile_id = ? AND version_no = ?', [$profileId, $version]);
        if (!$row) {
            return null;
        }
        $json = (string) Crypto::decrypt($row['snapshot_enc'], 'pv.snapshot');
        if (!hash_equals($row['snapshot_sha256'], hash('sha256', $json))) {
            throw new \RuntimeException('Snapshot integrity check failed');
        }
        return json_decode($json, true, 32, JSON_THROW_ON_ERROR);
    }

    /**
     * The data every screen should use for a team.
     * While a correction/amendment is open ('amending'), this is the LIVE data (the captain's latest
     * changes to the unlocked sections), marked meta.live = true. Otherwise the latest submitted snapshot.
     */
    public static function currentSnapshot(array $p): ?array
    {
        $submitted = self::latestSnapshot((int) $p['id']);
        if ($p['status'] !== 'amending' || !$submitted) {
            return $submitted;
        }
        $open = CorrectionService::open((int) $p['id']);
        if (!$open || $open['expired']) {
            return $submitted; // deadline passed without resubmission: unsent changes are never used
        }
        $email = (string) Crypto::decrypt(Db::value('SELECT email_enc FROM users WHERE id = ?', [$p['user_id']]), 'users.email');
        $live = self::buildSnapshot(self::formData($p), $email, (string) $p['reference_no'], (int) $p['current_version'], (string) $submitted['meta']['submitted_at']);
        $live['meta']['live'] = true;
        $live['meta']['updated_at'] = (string) $p['updated_at'];
        $live['meta']['declaration_version'] = $submitted['meta']['declaration_version'] ?? $live['meta']['declaration_version'];
        $live['meta']['privacy_version'] = $submitted['meta']['privacy_version'] ?? $live['meta']['privacy_version'];
        return $live;
    }

    /** Captain-initiated dispute when the school+category slot is taken (no identity disclosed). */
    public static function openDispute(array $p, string $message): void
    {
        if (!$p['school_id'] || !$p['category']) {
            throw new HttpException(422, 'Sila lengkapkan sekolah dan kategori terlebih dahulu.');
        }
        $open = Db::value("SELECT 1 FROM profile_disputes WHERE claimant_profile_id = ? AND status = 'open'", [$p['id']]);
        if ($open) {
            throw new HttpException(409, 'Permohonan semakan anda sedang diproses.');
        }
        $id = Db::insert('profile_disputes', [
            'school_id'           => $p['school_id'],
            'category'            => $p['category'],
            'claimant_profile_id' => $p['id'],
            'message_enc'         => Crypto::encrypt(mb_substr(Text::clean($message, true), 0, 1000), 'dispute.msg'),
            'status'              => 'open',
            'created_at'          => Clock::nowString(),
        ]);
        Audit::log('dispute.open', 'dispute', $id);
    }

    /**
     * Admin deletes a profile entirely (data, versions, files, assessments) so the captain can fill it again.
     * Optionally recreates an empty draft for the same account, with a personal deadline.
     * @return int|null new draft id
     */
    public static function adminDelete(array $p, int $adminId, string $reason, ?string $untilUtc): ?int
    {
        $files = Db::all('SELECT storage_name FROM uploaded_files WHERE profile_id = ?', [$p['id']]);
        $newId = Db::tx(function () use ($p, $adminId, $untilUtc) {
            Db::run('DELETE FROM team_profiles WHERE id = ?', [$p['id']]);
            if ($untilUtc === null) {
                return null;
            }
            $now = Clock::nowString();
            $id = Db::insert('team_profiles', ['public_id' => Crypto::uuid(), 'user_id' => $p['user_id'], 'status' => 'draft', 'created_at' => $now, 'updated_at' => $now]);
            Db::insert('captain_contacts', ['profile_id' => $id, 'updated_at' => $now]);
            Db::insert('financial_planning', ['profile_id' => $id, 'updated_at' => $now]);
            Db::insert('profile_extensions', ['profile_id' => $id, 'extend_until' => $untilUtc, 'reason' => 'Isi semula selepas profil dipadam', 'granted_by' => $adminId, 'created_at' => $now]);
            return $id;
        });
        foreach ($files as $f) {
            FileService::unlinkSecure($f['storage_name']);
        }
        Audit::log('profile.admin_delete', 'profile', $p['public_id'], 'success', [
            'ref' => $p['reference_no'], 'team' => $p['team_name'], 'reason' => $reason, 'refill_until' => $untilUtc,
        ]);
        return $newId;
    }

    /** Retention: remove abandoned drafts (never submitted) and their files. */
    public static function purgeAbandonedDrafts(): int
    {
        $days = max(7, (int) Settings::get('draft_retention_days', '30'));
        $cut = Clock::now()->modify("-$days days")->format('Y-m-d H:i:s');
        $rows = Db::all("SELECT id FROM team_profiles WHERE status = 'draft' AND current_version = 0 AND updated_at < ?", [$cut]);
        foreach ($rows as $r) {
            foreach (Db::all('SELECT * FROM uploaded_files WHERE profile_id = ?', [$r['id']]) as $f) {
                FileService::remove($f, false);
            }
            Db::run('DELETE FROM team_profiles WHERE id = ?', [$r['id']]);
            Audit::log('retention.draft_deleted', 'profile', $r['id']);
        }
        return count($rows);
    }
}
