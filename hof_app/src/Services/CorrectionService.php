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
 * Admin-initiated correction requests. While a request is open, the captain may edit ONLY the
 * listed fields (enforced server-side), until the deadline, then re-submit.
 * School and category are never unlockable here (they define the unique slot).
 */
final class CorrectionService
{
    /** key => [label, step, payload keys accepted by saveDraft] */
    public const FIELDS = [
        'team_name'      => ['Nama pasukan', 1, ['team_name']],
        'founded_year'   => ['Tahun penubuhan', 1, ['founded_year']],
        'instagram'      => ['Instagram pasukan', 1, ['instagram']],
        'logo'           => ['Logo pasukan', 1, []],
        'captain_name'   => ['Nama Ketua Pasukan', 2, ['captain_name']],
        'captain_phone'  => ['Nombor telefon', 2, ['captain_phone']],
        'background'     => ['Latar belakang pasukan', 3, ['background']],
        'active_players' => ['Bilangan pemain aktif', 3, ['active_players']],
        'activity_level' => ['Tahap keaktifan', 3, ['activity_level']],
        'asf_experience' => ['Pengalaman menyertai ASF', 3, ['asf_experience']],
        'achievements'   => ['Pengalaman & rekod kejohanan (termasuk bukti)', 3, ['comp_experience', 'achievements', 'confirm_discard']],
        'documents'      => ['Dokumentasi pasukan', 3, []],
        'readiness'      => ['Tahap kesiapsiagaan', 4, ['readiness']],
        'motivation'     => ['Motivasi penyertaan', 4, ['motivation']],
        'commitment'     => ['Komitmen kejohanan', 4, ['commitment']],
        'constraints'    => ['Kekangan pasukan', 4, ['constraints']],
        'fin_plan'       => ['Perancangan kewangan', 5, ['fin_plan']],
        'fin_sources'    => ['Sumber pembiayaan', 5, ['fin_sources', 'fin_other']],
    ];

    public const UPLOAD_FIELD = ['logo' => 'logo', 'document' => 'documents', 'evidence' => 'achievements'];

    public static function open(int $profileId): ?array
    {
        $r = Db::one("SELECT * FROM correction_requests WHERE profile_id = ? AND status = 'open' ORDER BY id DESC LIMIT 1", [$profileId]);
        if (!$r) {
            return null;
        }
        $r['field_list'] = array_values(array_filter(explode(',', $r['fields']), fn ($f) => isset(self::FIELDS[$f])));
        $r['message'] = Crypto::decrypt($r['message_enc'], 'correction.msg');
        $r['expired'] = Clock::now() >= new \DateTimeImmutable($r['deadline'], new \DateTimeZone('UTC'));
        return $r;
    }

    /** Payload keys the captain may send for this request. */
    public static function payloadKeys(array $fields): array
    {
        $keys = [];
        foreach ($fields as $f) {
            $keys = array_merge($keys, self::FIELDS[$f][2] ?? []);
        }
        return array_values(array_unique($keys));
    }

    public static function labels(array $fields): array
    {
        return array_map(fn ($f) => self::FIELDS[$f][0], array_values(array_filter($fields, fn ($f) => isset(self::FIELDS[$f]))));
    }

    public static function create(array $p, int $adminId, array $fields, string $message, \DateTimeImmutable $deadline, array $mail = []): int
    {
        $fields = array_values(array_unique(array_filter($fields, fn ($f) => is_string($f) && isset(self::FIELDS[$f]))));
        if (!$fields) {
            throw new HttpException(422, 'Sila pilih sekurang-kurangnya satu medan untuk dibetulkan.');
        }
        if ($p['status'] !== 'submitted') {
            throw new HttpException(409, 'Permohonan pembetulan hanya boleh dibuat bagi profil yang telah dikemukakan dan tiada permohonan aktif.');
        }
        if ($deadline <= Clock::now()) {
            throw new HttpException(422, 'Tarikh akhir mesti pada masa hadapan.');
        }
        $message = mb_substr(Text::clean($message, true), 0, 2000);
        $id = Db::tx(function () use ($p, $adminId, $fields, $message, $deadline, $mail) {
            $id = Db::insert('correction_requests', [
                'profile_id'     => $p['id'],
                'fields'         => implode(',', $fields),
                'message_enc'    => $message !== '' ? Crypto::encrypt($message, 'correction.msg') : null,
                'deadline'       => utc_string($deadline),
                'status'         => 'open',
                'version_before' => (int) $p['current_version'],
                'requested_by'   => $adminId,
                'created_at'     => Clock::nowString(),
            ]);
            Db::run("UPDATE team_profiles SET status = 'amending', row_version = row_version + 1, updated_at = ? WHERE id = ? AND status = 'submitted'", [Clock::nowString(), $p['id']]);

            $u = Db::one('SELECT email_enc FROM users WHERE id = ?', [$p['user_id']]);
            $list = implode("\n", array_map(fn ($l) => '• ' . $l, self::labels($fields)));
            Mailer::queue((string) Crypto::decrypt($u['email_enc'], 'users.email'), 'campaign', $mail['subject'] ?? ('Pembetulan Profil Pasukan Diperlukan — ' . $p['reference_no']), [
                'heading'   => $mail['heading'] ?? 'Pembetulan Profil Diperlukan',
                'team_name' => (string) $p['team_name'],
                'message'   => ($mail['intro'] ?? ('Urus setia memohon pembetulan bagi profil pasukan anda (' . $p['reference_no'] . ') pada bahagian berikut:')) . "\n" . $list
                    . ($message !== '' ? "\n\nCatatan urus setia:\n" . $message : '')
                    . "\n\nSila log masuk menggunakan alamat e-mel yang sama, buat pembetulan dan klik \"Hantar Pembetulan\" sebelum " . fmt_my($deadline) . '. Bahagian lain tidak boleh diubah.',
                'cta_label' => $mail['cta'] ?? 'Buat Pembetulan',
                'cta_url'   => Config::appUrl() . '/asf2027/profiling/masuk',
                'preheader' => 'Pembetulan profil diperlukan sebelum ' . fmt_my($deadline),
            ], 3, 'correction:' . $id, (int) $p['id']);
            return $id;
        });
        Mailer::flushSoon(2);
        Audit::log('correction.request', 'profile', $p['public_id'], 'success', ['fields' => $fields, 'deadline' => utc_string($deadline)]);
        return $id;
    }

    public static function cancel(array $p, int $adminId): void
    {
        Db::tx(function () use ($p) {
            Db::run("UPDATE correction_requests SET status = 'cancelled', closed_at = ? WHERE profile_id = ? AND status = 'open'", [Clock::nowString(), $p['id']]);
            Db::run("UPDATE team_profiles SET status = 'submitted', row_version = row_version + 1, updated_at = ? WHERE id = ? AND status = 'amending'", [Clock::nowString(), $p['id']]);
        });
        Audit::log('correction.cancel', 'profile', $p['public_id']);
    }

    public static function complete(int $profileId): void
    {
        Db::run("UPDATE correction_requests SET status = 'completed', closed_at = ? WHERE profile_id = ? AND status = 'open'", [Clock::nowString(), $profileId]);
    }

    /**
     * Close corrections whose deadline has passed without resubmission (run by cron).
     * The profile returns to its last submitted version everywhere (unsent changes are not used).
     */
    public static function expireDue(): int
    {
        $n = 0;
        foreach (Db::all("SELECT c.id, c.profile_id, p.public_id FROM correction_requests c JOIN team_profiles p ON p.id = c.profile_id WHERE c.status = 'open' AND c.deadline < ?", [Clock::nowString()]) as $r) {
            Db::tx(function () use ($r) {
                Db::run("UPDATE correction_requests SET status = 'cancelled', closed_at = ? WHERE id = ? AND status = 'open'", [Clock::nowString(), $r['id']]);
                Db::run("UPDATE team_profiles SET status = 'submitted', row_version = row_version + 1, updated_at = ? WHERE id = ? AND status = 'amending'", [Clock::nowString(), $r['profile_id']]);
            });
            Audit::log('correction.expired', 'profile', $r['public_id']);
            $n++;
        }
        return $n;
    }
}
