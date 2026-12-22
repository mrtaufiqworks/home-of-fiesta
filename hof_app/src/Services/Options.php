<?php
declare(strict_types=1);

namespace Hof\Services;

/** Allowed option values (server is the source of truth for validation). */
final class Options
{
    public const CATEGORIES = ['ASF06' => 'ASF 06', 'ASF07' => 'ASF 07'];

    public const ACTIVITY = [
        'latihan'     => 'Aktif menjalani latihan dan menyertai perlawanan.',
        'perlawanan'  => 'Aktif menyertai perlawanan dari semasa ke semasa.',
        'kejohanan'   => 'Aktif apabila terdapat kejohanan tertentu.',
        'pembentukan' => 'Dalam proses pembentukan pasukan.',
    ];

    public const YESNO = ['Y' => 'Ya.', 'N' => 'Tidak.'];

    public const RESULTS = [
        'juara'         => 'Juara',
        'naib_juara'    => 'Naib juara',
        'ketiga'        => 'Tempat ketiga',
        'keempat'       => 'Tempat keempat',
        'separuh_akhir' => 'Separuh akhir',
        'suku_akhir'    => 'Suku akhir',
        'kalah_mati'    => 'Pusingan kalah mati',
        'kumpulan'      => 'Peringkat kumpulan',
        'penyertaan'    => 'Penyertaan sahaja',
        'lain'          => 'Lain-lain',
    ];

    public const READINESS = [
        'sangat'    => 'Sangat bersedia.',
        'bersedia'  => 'Bersedia.',
        'sederhana' => 'Sederhana bersedia.',
        'kurang'    => 'Kurang bersedia.',
        'belum'     => 'Belum bersedia.',
    ];

    public const COMMITMENT = [
        'ya'          => 'Ya, bersedia.',
        'bincang'     => 'Masih dalam perbincangan.',
        'belum_pasti' => 'Belum dapat dipastikan.',
    ];

    public const FIN_PLAN = [
        'dirancang' => 'Ya, telah dirancang.',
        'dalam'     => 'Dalam perancangan.',
        'belum'     => 'Belum dirancang.',
    ];

    public const FIN_SOURCES = [
        'pemain'      => 'Kutipan daripada pemain.',
        'dana'        => 'Dana pasukan.',
        'tajaan'      => 'Penajaan.',
        'alumni'      => 'Sumbangan persatuan alumni.',
        'individu'    => 'Sumbangan individu.',
        'perancangan' => 'Masih dalam perancangan.',
        'lain'        => 'Lain-lain.',
    ];

    public const VERIFY = [
        'belum'       => 'Belum disahkan',
        'disahkan'    => 'Disahkan',
        'tidak_dapat' => 'Tidak dapat disahkan',
        'tidak_sah'   => 'Tidak sah',
    ];

    public const DECLARATIONS = [
        1 => 'Saya mengesahkan bahawa saya merupakan Ketua Pasukan dan alumni sekolah yang diwakili.',
        2 => 'Saya mengesahkan bahawa segala maklumat yang dikemukakan adalah benar, tepat dan lengkap.',
        3 => 'Saya bersetuju bahawa maklumat yang dikemukakan digunakan bagi tujuan penilaian pasukan dan perancangan kejohanan.',
        4 => 'Saya memahami bahawa pengemukaan profil pasukan bukan suatu pengesahan penyertaan dalam ALL STARS FIESTA 2027.',
        5 => 'Saya telah membaca dan bersetuju dengan Polisi Privasi yang ditetapkan.',
    ];

    public const STATUS = [
        'draft'     => 'Draf',
        'submitted' => 'Dikemukakan',
        'amending'  => 'Pembetulan diminta',
        'withdrawn' => 'Ditarik balik',
    ];

    public static function label(array $set, ?string $key): string
    {
        return $key !== null && isset($set[$key]) ? rtrim($set[$key], '.') : '—';
    }

    public static function currentYearMY(): int
    {
        return (int) \Hof\Core\Clock::now()->setTimezone(new \DateTimeZone('Asia/Kuala_Lumpur'))->format('Y');
    }
}
