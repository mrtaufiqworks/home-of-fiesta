<?php
declare(strict_types=1);

namespace Hof\Services;

/**
 * PDF generation (FPDF). Text is transliterated to Windows-1252 (core fonts);
 * characters outside that set are approximated — documented limitation.
 */
final class PdfService
{
    private static function t(?string $s): string
    {
        $s = (string) ($s ?? '');
        $c = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $s);
        return $c === false ? preg_replace('/[^\x20-\x7E\n]/', '?', $s) : $c;
    }

    private static function doc(string $title, string $subtitle): \FPDF
    {
        $pdf = new class ('P', 'mm', 'A4') extends \FPDF {
            public string $footerText = '';
            public function Footer(): void
            {
                $this->SetY(-14);
                $this->SetFont('Helvetica', '', 7.5);
                $this->SetTextColor(120, 128, 150);
                $this->Cell(0, 5, $this->footerText, 0, 0, 'L');
                $this->Cell(0, 5, 'Halaman ' . $this->PageNo() . '/{nb}', 0, 0, 'R');
            }
        };
        $pdf->AliasNbPages();
        $pdf->SetAutoPageBreak(true, 18);
        $pdf->SetMargins(16, 16, 16);
        $pdf->SetTitle(self::t($title), false);
        $pdf->SetAuthor('ALL STARS FIESTA', false);
        $pdf->SetCreator('Home of FIESTA', false);
        $pdf->AddPage();
        // Brand header
        $pdf->SetFillColor(10, 58, 168);
        $pdf->Rect(0, 0, 210, 30, 'F');
        $pdf->SetFillColor(255, 199, 44);
        $pdf->Rect(0, 30, 210, 1.6, 'F');
        $pdf->SetXY(16, 8);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Helvetica', 'B', 15);
        $pdf->Cell(0, 7, self::t($title), 0, 2);
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->SetTextColor(255, 220, 120);
        $pdf->Cell(0, 6, self::t($subtitle), 0, 2);
        $pdf->SetY(38);
        $pdf->SetTextColor(11, 21, 51);
        return $pdf;
    }

    private static function section(\FPDF $pdf, string $title): void
    {
        if ($pdf->GetY() > 250) {
            $pdf->AddPage();
        }
        $pdf->Ln(3);
        $pdf->SetFont('Helvetica', 'B', 10.5);
        $pdf->SetTextColor(10, 58, 168);
        $pdf->Cell(0, 7, self::t(mb_strtoupper($title)), 0, 1);
        $pdf->SetDrawColor(226, 230, 239);
        $pdf->Line(16, $pdf->GetY(), 194, $pdf->GetY());
        $pdf->Ln(2);
        $pdf->SetTextColor(11, 21, 51);
    }

    private static function row(\FPDF $pdf, string $label, ?string $value): void
    {
        $pdf->SetFont('Helvetica', '', 8.5);
        $pdf->SetTextColor(107, 118, 144);
        $y = $pdf->GetY();
        $pdf->MultiCell(52, 5.2, self::t($label), 0, 'L');
        $h1 = $pdf->GetY() - $y;
        $pdf->SetXY(70, $y);
        $pdf->SetFont('Helvetica', '', 9.5);
        $pdf->SetTextColor(11, 21, 51);
        $pdf->MultiCell(124, 5.2, self::t(($value === null || $value === '') ? '—' : $value), 0, 'L');
        $h2 = $pdf->GetY() - $y;
        $pdf->SetY($y + max($h1, $h2) + 1.2);
    }

    /** Team profile PDF from a submitted snapshot. $internal adds nothing confidential by default. */
    public static function profile(array $s, string $status, bool $internal, array $extra = []): string
    {
        $m = $s['meta'];
        $pdf = self::doc('PROFIL PASUKAN ASF2027', 'Pengemukaan Profil Pasukan  |  ' . $m['reference_no']);
        $pdf->footerText = self::t('ALL STARS FIESTA  |  ' . $m['reference_no'] . '  |  Versi ' . $m['version'] . ($internal ? '  |  SULIT' : ''));

        self::section($pdf, 'Status');
        self::row($pdf, 'No. rujukan', $m['reference_no']);
        self::row($pdf, 'Tarikh dikemukakan', fmt_my($m['submitted_at']));
        self::row($pdf, 'Status', Options::STATUS[$status] ?? $status);
        self::row($pdf, 'Versi profil', (string) $m['version'] . (!empty($m['live']) ? ' (dengan pindaan terkini)' : ''));
        if (!empty($m['live'])) {
            self::row($pdf, 'Kemas kini terakhir', fmt_my($m['updated_at'] ?? null) . ' - pindaan sedang dibuat, belum dihantar semula');
        }

        $t = $s['team'];
        self::section($pdf, 'Maklumat Pasukan');
        self::row($pdf, 'Nama pasukan', $t['name']);
        self::row($pdf, 'Sekolah', $t['school_name']);
        self::row($pdf, 'Jenis / Negeri', trim(($t['school_type'] ?? '') . ' / ' . ($t['state'] ?? '—'), ' /'));
        self::row($pdf, 'Kategori', category_label($t['category']));
        self::row($pdf, 'Tahun penubuhan', (string) $t['founded_year']);
        self::row($pdf, 'Instagram', $t['instagram'] ? '@' . $t['instagram'] : null);

        $c = $s['captain'];
        self::section($pdf, 'Maklumat Ketua Pasukan');
        self::row($pdf, 'Nama penuh', $c['name']);
        self::row($pdf, 'No. telefon', ($extra['mask'] ?? false) ? mask_phone($c['phone']) : Text::formatPhone($c['phone']));
        self::row($pdf, 'E-mel', ($extra['mask'] ?? false) ? mask_email($c['email']) : $c['email']);

        $pr = $s['profile'];
        self::section($pdf, 'Profil dan Pencapaian');
        self::row($pdf, 'Latar belakang', $pr['background']);
        self::row($pdf, 'Pemain aktif', (string) $pr['active_players']);
        self::row($pdf, 'Tahap keaktifan', Options::label(Options::ACTIVITY, $pr['activity_level']));
        self::row($pdf, 'Pernah menyertai ASF', Options::label(Options::YESNO, $pr['asf_experience']));
        self::row($pdf, 'Pengalaman kejohanan', Options::label(Options::YESNO, $pr['comp_experience']));
        self::row($pdf, 'Dokumentasi pasukan', count($pr['documents']) . ' imej');
        foreach ($s['achievements'] as $i => $a) {
            $res = Options::label(Options::RESULTS, $a['result']) . ($a['result'] === 'lain' ? ' (' . $a['result_other'] . ')' : '');
            $line = $a['name'] . ' (' . $a['year'] . ') - ' . $res
                . ($a['organizer'] ? "\nPenganjur: " . $a['organizer'] : '')
                . ($a['detail'] ? "\nButiran: " . $a['detail'] : '')
                . ($a['proof_url'] ? "\nPautan: " . $a['proof_url'] : '')
                . "\nBukti: " . count($a['files']) . ' fail'
                . (isset($extra['verify'][$a['id']]) ? "\nStatus pengesahan: " . $extra['verify'][$a['id']] : '');
            self::row($pdf, 'Rekod ' . ($i + 1), $line);
        }

        $r = $s['readiness'];
        self::section($pdf, 'Kesiapsiagaan Pasukan');
        self::row($pdf, 'Tahap kesiapsiagaan', Options::label(Options::READINESS, $r['level']));
        self::row($pdf, 'Motivasi', $r['motivation']);
        self::row($pdf, 'Komitmen kejohanan', Options::label(Options::COMMITMENT, $r['commitment']));
        self::row($pdf, 'Kekangan', $r['constraints']);

        $f = $s['financial'];
        self::section($pdf, 'Perancangan Kewangan');
        self::row($pdf, 'Perancangan', Options::label(Options::FIN_PLAN, $f['plan']));
        self::row($pdf, 'Sumber pembiayaan', implode(', ', array_map(fn ($x) => Options::label(Options::FIN_SOURCES, $x), $f['sources'])) . ($f['other'] ? ' (' . $f['other'] . ')' : ''));

        $pdf->Ln(4);
        $pdf->SetFillColor(255, 248, 225);
        $pdf->SetFont('Helvetica', 'I', 8.5);
        $pdf->SetTextColor(90, 74, 18);
        $pdf->MultiCell(0, 5, self::t('Pengemukaan profil pasukan bukan suatu pengesahan penyertaan dalam ASF2027.'), 0, 'L', true);
        return $pdf->Output('S');
    }

    /** Internal assessment summary (ranking) — admin only. */
    public static function assessmentSummary(string $category, array $rows, array $criteria): string
    {
        $pdf = self::doc('RINGKASAN PENILAIAN DALAMAN', category_label($category) . '  |  SULIT - KEGUNAAN DALAMAN SAHAJA  |  ' . fmt_my(now_utc()));
        $pdf->footerText = self::t('SULIT  |  ALL STARS FIESTA  |  Ringkasan Penilaian ' . category_label($category));
        $pdf->SetFont('Helvetica', 'B', 8);
        $pdf->SetFillColor(242, 244, 248);
        $w = [10, 62, 50, 20, 14, 22];
        foreach (['#', 'Pasukan', 'Sekolah', 'Skor', 'Bil.', 'Keputusan'] as $i => $h) {
            $pdf->Cell($w[$i], 7, self::t($h), 0, 0, 'L', true);
        }
        $pdf->Ln();
        $pdf->SetFont('Helvetica', '', 8);
        foreach ($rows as $i => $r) {
            if ($pdf->GetY() > 270) {
                $pdf->AddPage();
            }
            $pdf->Cell($w[0], 6.5, (string) ($i + 1));
            $pdf->Cell($w[1], 6.5, self::t(mb_strimwidth((string) $r['team_name'], 0, 38, '…')));
            $pdf->Cell($w[2], 6.5, self::t(mb_strimwidth((string) $r['school_name'], 0, 32, '…')));
            $pdf->Cell($w[3], 6.5, $r['score'] === null ? '-' : number_format((float) $r['score'], 2));
            $pdf->Cell($w[4], 6.5, (string) $r['n_final']);
            $pdf->Cell($w[5], 6.5, self::t($r['decision_label']));
            $pdf->Ln();
        }
        $pdf->Ln(4);
        $pdf->SetFont('Helvetica', '', 7.5);
        $pdf->SetTextColor(107, 118, 144);
        $crit = implode('; ', array_map(fn ($c) => $c['name'] . ' ' . rtrim(rtrim($c['weight'], '0'), '.') . '%', $criteria));
        $pdf->MultiCell(0, 4.5, self::t('Kriteria: ' . $crit . '. Skor = purata wajaran penilaian muktamad (bukan basi). Pemecah seri: kesiapsiagaan, komitmen, keaktifan, kemudian masa pengemukaan terawal.'));
        return $pdf->Output('S');
    }
}
