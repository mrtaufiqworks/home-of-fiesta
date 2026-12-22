<?php
use Hof\Core\Auth;
use Hof\Services\Options;
use Hof\Services\Text;
$NOCHG = "\0nochg";
$row = function ($k, $v, $old = "\0nochg") use ($NOCHG) {
    $fmt = fn ($x) => ($x === null || $x === '') ? '—' : (string) $x;
    $html = '<dt>' . e($k) . '</dt><dd>' . e($fmt($v));
    if ($old !== $NOCHG && $fmt($old) !== $fmt($v)) {
        $html .= ' <span class="pill info chg">Dikemas kini</span><div class="xs muted was">Sebelum: ' . e(mb_strimwidth($fmt($old), 0, 300, '…')) . '</div>';
    }
    return $html . '</dd>';
};
$fileLink = function (array $meta, string $note = '') use ($files) {
    $f = $files[$meta['id']] ?? null;
    $st = $f ? $f['status'] : 'quarantine';
    $pill = ['quarantine' => 'warn', 'released' => 'ok', 'rejected' => 'bad'][$st];
    return '<div class="row small file-row"><a href="' . e(url('admin/fail/' . $meta['id'] . '/pratonton')) . '">' . e($meta['name']) . '</a>'
        . '<a class="xs" href="' . e(url('fail/' . $meta['id'])) . '?dl=1" title="Muat turun" aria-label="Muat turun ' . e($meta['name']) . '">Muat turun</a>'
        . '<span class="pill ' . $pill . '">' . e(['quarantine' => 'Kuarantin', 'released' => 'Dilepaskan', 'rejected' => 'Ditolak'][$st]) . '</span>'
        . '<span class="xs muted">' . e(round(($meta['size'] ?? 0) / 1024)) . ' KB</span>' . $note . '</div>';
};
/* Fail TERKINI bagi sesuatu medan (dari pangkalan data), dibandingkan dengan versi yang dikemukakan. */
$amending = $p['status'] === 'amending';
$liveOf = function (string $kind, ?string $achId = null) use ($files): array {
    $out = [];
    foreach ($files as $f) { // terbaharu dahulu
        if ($f['deleted_at'] || $f['kind'] !== $kind || ($achId !== null && $f['ach_public'] !== $achId)) continue;
        $out[] = ['id' => $f['public_id'], 'name' => $f['original_name'], 'mime' => $f['mime'], 'size' => (int) $f['size_bytes'], 'at' => $f['created_at']];
    }
    return $kind === 'logo' ? array_slice($out, 0, 1) : array_reverse($out);
};
$fileField = function (array $snapList, array $live) use ($fileLink, $files, $amending): string {
    $snapIds = array_column($snapList, 'id');
    $liveIds = array_column($live, 'id');
    $html = '';
    foreach ($live as $m) {
        $isNew = !in_array($m['id'], $snapIds, true);
        $note = $isNew ? ' <span class="pill info">Terkini · ' . e(fmt_my($m['at'], 'j M, g:i A')) . ($amending ? ' · belum dikemukakan' : '') . '</span>' : '';
        $html .= $fileLink($m, $note);
    }
    foreach ($snapList as $m) {
        if (in_array($m['id'], $liveIds, true)) continue;
        $f = $files[$m['id']] ?? null;
        $html .= '<div class="row xs file-old"><span class="muted">Versi dikemukakan:</span> '
            . ($f ? '<a href="' . e(url('admin/fail/' . $m['id'] . '/pratonton')) . '"><s>' . e($m['name']) . '</s></a>' : '<s>' . e($m['name']) . '</s>')
            . ' <span class="muted">— telah diganti / dipadam oleh Ketua Pasukan</span></div>';
    }
    return $html !== '' ? $html : '—';
};
$isDraft = (int) $p['current_version'] === 0;
$isLive = !empty($snap['meta']['live']);
$prev = $isLive ? \Hof\Services\ProfileService::latestSnapshot((int) $p['id']) : null; // last submitted version, for comparison
$P = fn (callable $f) => $prev ? $f($prev) : $NOCHG;
$prevAch = $prev ? array_column($prev['achievements'], null, 'id') : [];
?>
<div class="row">
  <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/profil')) ?>">← Senarai</a>
  <span class="pill <?= ['submitted' => 'ok', 'amending' => 'warn', 'withdrawn' => 'bad'][$p['status']] ?? '' ?>"><?= e(Options::STATUS[$p['status']]) ?></span>
  <?php if ($p['reference_no']): ?><span class="mono"><?= e($p['reference_no']) ?></span><?php endif; ?>
  <span class="spacer"></span>
  <?php if ($snap && !$isDraft): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/laporan/profil/' . $p['public_id'] . '.pdf')) ?>"><?= icon('download') ?> PDF</a><?php endif; ?>
  <?php if (Auth::can('assess.own') && !$isDraft && \Hof\Core\Db::value('SELECT 1 FROM assessment_assignments WHERE profile_id = ? AND admin_user_id = ?', [$p['id'], Auth::admin()['id']])): ?><a class="btn btn-primary btn-sm" href="<?= e(url('admin/penilaian/' . $p['public_id'])) ?>">Nilai</a><?php endif; ?>
</div>

<?php if (Auth::can('profiles.manage') && ($amP = \Hof\Services\AmendmentService::pendingFor((int) $p['id']))): ?><div class="alert warn row"><span>Ketua Pasukan memohon pindaan pada: <b><?= e(implode(', ', \Hof\Services\CorrectionService::labels($amP['field_list']))) ?></b>.</span><span class="spacer"></span><a class="btn btn-primary btn-sm" href="<?= e(url('admin/pindaan/' . $amP['public_id'])) ?>">Semak Permohonan</a></div><?php endif; ?>
<?php if ($p['status'] === 'amending'): ?><div class="alert info">Pembetulan / pindaan sedang dibuat. Semua paparan, penilaian, PDF dan laporan kini menggunakan <b>data terkini</b> pasukan ini (termasuk perubahan yang belum dihantar semula). Medan yang berubah ditanda <span class="pill info">Dikemas kini</span> beserta nilai sebelumnya.</div><?php endif; ?>
<?php if (!$snap): ?><div class="box empty-state">Profil ini belum dikemukakan.</div><?php else:
  $t = $snap['team']; $c = $snap['captain']; $pr = $snap['profile']; $r = $snap['readiness']; $fin = $snap['financial']; ?>
<div class="cols-3">
  <div class="stack">
    <section class="box">
      <h2>Maklumat Pasukan <?php if ($isDraft): ?><span class="pill">Data draf</span><?php else: ?><?php if ($isLive): ?><span class="pill info">Data terkini · pindaan belum dihantar</span><?php else: ?><span class="xs muted">Versi <?= (int) $snap['meta']['version'] ?> · <?= e(fmt_my($snap['meta']['submitted_at'])) ?></span><?php endif; ?><?php endif; ?></h2>
      <dl class="kv">
        <?= $row('Nama pasukan', $t['name'], $P(fn ($s) => $s['team']['name'])) ?><?= $row('Sekolah', $t['school_name'], $P(fn ($s) => $s['team']['school_name'])) ?><?= $row('Jenis / Negeri', ($t['school_type'] ?? '—') . ' / ' . ($t['state'] ?? '—'), $P(fn ($s) => ($s['team']['school_type'] ?? '—') . ' / ' . ($s['team']['state'] ?? '—'))) ?>
        <?= $row('Kategori', category_label($t['category']), $P(fn ($s) => category_label($s['team']['category']))) ?><?= $row('Tahun penubuhan', $t['founded_year'], $P(fn ($s) => $s['team']['founded_year'])) ?><?= $row('Instagram', $t['instagram'] ? '@' . $t['instagram'] : null, $P(fn ($s) => $s['team']['instagram'] ? '@' . $s['team']['instagram'] : null)) ?>
        <dt>Logo</dt><dd><?= $fileField(($prev['team']['logo'] ?? $t['logo']) ? [($prev ? $prev['team']['logo'] : $t['logo'])] : [], $liveOf('logo')) ?></dd>
      </dl>
    </section>

    <section class="box">
      <h2>Ketua Pasukan</h2>
      <dl class="kv">
        <?php if (Auth::can('profiles.view_all')): ?>
          <?= $row('Nama penuh', $reveal ? $c['name'] : mb_substr((string) $c['name'], 0, 1) . str_repeat('•', 6)) ?>
          <?= $row('Telefon', $reveal ? Text::formatPhone($c['phone']) : mask_phone($c['phone'])) ?>
          <?= $row('E-mel', $reveal ? $c['email'] : mask_email($c['email'])) ?>
        <?php else: ?>
          <?= $row('Maklumat peribadi', 'Disembunyikan bagi peranan penilai') ?>
        <?php endif; ?>
      </dl>
      <?php if (Auth::can('pii.reveal') && !$reveal): ?>
        <form method="post" action="<?= e(url('admin/profil/' . $p['public_id'] . '/papar-hubungan')) ?>" class="mt-8"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Papar maklumat penuh (direkodkan)</button></form>
      <?php elseif ($reveal): ?><p class="xs muted mt-8">Dipaparkan selama 5 minit. Akses ini direkodkan.</p><?php endif; ?>
    </section>

    <section class="box">
      <h2>Profil</h2>
      <dl class="kv">
        <?= $row('Latar belakang', $pr['background'], $P(fn ($s) => $s['profile']['background'])) ?><?= $row('Pemain aktif', $pr['active_players'], $P(fn ($s) => $s['profile']['active_players'])) ?>
        <?= $row('Tahap keaktifan', Options::label(Options::ACTIVITY, $pr['activity_level']), $P(fn ($s) => Options::label(Options::ACTIVITY, $s['profile']['activity_level']))) ?>
        <?= $row('Pernah menyertai ASF', Options::label(Options::YESNO, $pr['asf_experience']), $P(fn ($s) => Options::label(Options::YESNO, $s['profile']['asf_experience']))) ?>
        <?= $row('Pengalaman kejohanan', Options::label(Options::YESNO, $pr['comp_experience']), $P(fn ($s) => Options::label(Options::YESNO, $s['profile']['comp_experience']))) ?>
        <dt>Dokumentasi</dt><dd id="fail"><?= $fileField($prev ? $prev['profile']['documents'] : $pr['documents'], $liveOf('document')) ?></dd>
      </dl>
    </section>

    <section class="box" id="pencapaian">
      <h2>Rekod Kejohanan</h2>
      <?php if (!$snap['achievements']): ?><p class="muted small">Tiada rekod. Pasukan baharu tidak dikenakan penalti secara automatik.</p><?php endif; ?>
      <?php foreach ($snap['achievements'] as $i => $a): $v = $ach[$a['id']] ?? null; $pa = $prevAch[$a['id']] ?? null; $isNewRec = $isLive && !$pa; ?>
        <div class="ach-card mb-16<?= $isNewRec ? ' ach-new' : '' ?>">
          <div class="row"><b><?= $i + 1 ?>. <?= e($a['name']) ?> (<?= e($a['year']) ?>)</b><?php if ($isNewRec): ?> <span class="pill info">Rekod baharu</span><?php elseif ($pa && ($pa['name'] !== $a['name'] || (string) $pa['year'] !== (string) $a['year'])): ?> <span class="pill info chg">Dikemas kini</span><?php endif; ?><span class="spacer"></span>
            <?php if ($v): ?><span class="pill <?= ['disahkan' => 'ok', 'tidak_sah' => 'bad', 'tidak_dapat' => 'warn'][$v['verify_status']] ?? '' ?>"><?= e(Options::VERIFY[$v['verify_status']]) ?></span><?php else: ?><span class="pill">Rekod telah dipinda</span><?php endif; ?>
          </div>
          <dl class="kv mt-8">
            <?= $row('Pencapaian', Options::label(Options::RESULTS, $a['result']) . ($a['result'] === 'lain' ? ': ' . $a['result_other'] : ''), $pa ? (Options::label(Options::RESULTS, $pa['result']) . ($pa['result'] === 'lain' ? ': ' . $pa['result_other'] : '')) : $NOCHG) ?>
            <?= $row('Penganjur', $a['organizer'], $pa ? ($pa['organizer']) : $NOCHG) ?><?= $row('Butiran', $a['detail'], $pa ? ($pa['detail']) : $NOCHG) ?>
            <dt>Pautan bukti</dt><dd><?php if ($a['proof_url']): ?><a href="<?= e(url('admin/pautan') . '?u=' . rawurlencode($a['proof_url'])) ?>"><?= e(mb_strimwidth($a['proof_url'], 0, 60, '…')) ?></a><?php else: ?>—<?php endif; ?></dd>
            <dt>Bukti</dt><dd><?= $v ? $fileField($pa ? $pa['files'] : ($isLive ? [] : $a['files']), $liveOf('evidence', $a['id'])) : $fileField($a['files'], []) ?></dd>
            <?php if ($v && $v['verify_reason']): ?><?= $row('Sebab', $v['verify_reason']) ?><?php endif; ?>
          </dl>
          <?php if ($v && Auth::can('evidence.verify')): ?>
          <form method="post" action="<?= e(url('admin/pencapaian/' . $a['id'] . '/sahkan')) ?>" class="inline-form mt-8">
            <?= csrf_field() ?>
            <select class="input" name="status" data-verify aria-label="Status pengesahan"><?php foreach (Options::VERIFY as $k => $l): ?><option value="<?= e($k) ?>" <?= $v['verify_status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
            <input class="input" name="reason" maxlength="500" placeholder="Sebab (wajib jika tidak sah)" value="<?= e($v['verify_reason']) ?>" aria-label="Sebab">
            <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
          </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      <?php foreach ($prevAch as $paid => $pa0): if (in_array($paid, array_column($snap['achievements'], 'id'), true)) continue; ?>
        <div class="ach-card mb-16 ach-removed"><div class="row"><s><?= e($pa0['name']) ?> (<?= e($pa0['year']) ?>)</s><span class="spacer"></span><span class="pill plain">Dipadam dalam pindaan</span></div></div>
      <?php endforeach; ?>
      <?php $snapAch = array_column($snap['achievements'], 'id');
      foreach ($ach as $aid => $la): if ($isLive || trim((string) $la['name']) === '' || in_array($aid, $snapAch, true)) continue; ?>
        <div class="ach-card ach-new mb-16">
          <div class="row"><b><?= e($la['name'] ?: 'Rekod tanpa nama') ?><?= $la['year'] ? ' (' . e($la['year']) . ')' : '' ?></b><span class="spacer"></span><span class="pill info">Rekod baharu<?= $amending ? ' · belum dikemukakan' : '' ?></span></div>
          <dl class="kv mt-8"><dt>Bukti</dt><dd><?= $fileField([], $liveOf('evidence', $aid)) ?></dd></dl>
        </div>
      <?php endforeach; ?>
    </section>

    <section class="box">
      <h2>Kesiapsiagaan &amp; Kewangan</h2>
      <dl class="kv">
        <?= $row('Kesiapsiagaan', Options::label(Options::READINESS, $r['level']), $P(fn ($s) => Options::label(Options::READINESS, $s['readiness']['level']))) ?><?= $row('Motivasi', $r['motivation'], $P(fn ($s) => $s['readiness']['motivation'])) ?>
        <?= $row('Komitmen', Options::label(Options::COMMITMENT, $r['commitment']), $P(fn ($s) => Options::label(Options::COMMITMENT, $s['readiness']['commitment']))) ?><?= $row('Kekangan', $r['constraints'], $P(fn ($s) => $s['readiness']['constraints'])) ?>
        <?= $row('Perancangan kewangan', Options::label(Options::FIN_PLAN, $fin['plan']), $P(fn ($s) => Options::label(Options::FIN_PLAN, $s['financial']['plan']))) ?>
        <?= $row('Sumber', implode(', ', array_map(fn ($x) => Options::label(Options::FIN_SOURCES, $x), $fin['sources'])) . ($fin['other'] ? ' (' . $fin['other'] . ')' : ''), $P(fn ($s) => implode(', ', array_map(fn ($x) => Options::label(Options::FIN_SOURCES, $x), $s['financial']['sources'])) . ($s['financial']['other'] ? ' (' . $s['financial']['other'] . ')' : ''))) ?>
      </dl>
      <p class="xs muted mt-8">Nilai perancangan, bukan kemampuan kewangan.</p>
    </section>
  </div>

  <aside class="stack">
    <?php if (Auth::can('files.review') && $files): ?>
    <section class="box">
      <h2>Semakan Fail</h2>
      <p class="xs muted">Imbasan perisian hasad automatik tidak tersedia. Imej telah dikod semula; PDF disaring bagi kandungan aktif. Muat turun dan semak sebelum melepaskan.</p>
      <?php foreach ($files as $f): if ($f['deleted_at']) continue; ?>
        <form method="post" action="<?= e(url('admin/fail/' . $f['public_id'] . '/semakan')) ?>" class="inline-form mt-8">
          <?= csrf_field() ?>
          <a class="small name" href="<?= e(url('admin/fail/' . $f['public_id'] . '/pratonton')) ?>"><?= e(mb_strimwidth($f['original_name'], 0, 28, '…')) ?></a>
          <select class="input" name="status" aria-label="Status fail"><?php foreach (['quarantine' => 'Kuarantin', 'released' => 'Lepaskan', 'rejected' => 'Tolak'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
          <button class="btn btn-ghost btn-sm" type="submit">OK</button>
        </form>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <?php if ($assessors): ?>
    <section class="box">
      <h2>Penugasan Penilai</h2>
      <form method="post" action="<?= e(url('admin/profil/' . $p['public_id'] . '/tugasan')) ?>">
        <?= csrf_field() ?>
        <div class="chk-list">
          <?php foreach ($assessors as $as): ?><label class="choice"><input type="checkbox" name="assessors[]" value="<?= (int) $as['id'] ?>" <?= $as['assigned'] ? 'checked' : '' ?>> <span><?= e($as['display_name']) ?></span></label><?php endforeach; ?>
        </div>
        <button class="btn btn-primary btn-sm mt-8" type="submit">Simpan</button>
      </form>
      <?php if ($assessments): ?>
        <table class="tbl mt-16"><thead><tr><th>Penilai</th><th>Status</th><th class="num">Skor</th></tr></thead><tbody>
        <?php foreach ($assessments as $as): ?><tr><td><?= e($as['display_name']) ?></td><td><span class="pill <?= ['final' => 'ok', 'stale' => 'bad'][$as['status']] ?? '' ?>"><?= e(['draft' => 'Draf', 'final' => 'Muktamad', 'stale' => 'Basi'][$as['status']]) ?></span><?= $as['coi_has_conflict'] ? ' <span class="pill bad">Konflik</span>' : '' ?></td><td class="num"><?= $as['total_score'] !== null ? e(number_format((float) $as['total_score'], 2)) : '—' ?></td></tr><?php endforeach; ?>
        </tbody></table>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <section class="box" id="nota">
      <h2>Nota Dalaman</h2>
      <?php if (Auth::can('assess.own') || Auth::can('profiles.manage')): ?>
      <form method="post" action="<?= e(url('admin/profil/' . $p['public_id'] . '/nota')) ?>" class="stack">
        <?= csrf_field() ?>
        <textarea class="input" name="note" rows="3" maxlength="2000" aria-label="Nota dalaman"></textarea>
        <button class="btn btn-ghost btn-sm" type="submit">Tambah Nota</button>
      </form>
      <?php endif; ?>
      <?php foreach ($notes as $n): ?>
        <div class="mt-16 small"><b><?= e($n['display_name']) ?></b> <span class="xs muted"><?= e(fmt_my($n['created_at'])) ?></span><div class="kv-note"><?= nl2br(e($n['text'])) ?></div></div>
      <?php endforeach; ?>
    </section>

    <?php if (Auth::can('profiles.manage')): ?>
    <section class="box">
      <h2>Tindakan Pentadbir</h2>
      <p class="xs muted">Tindakan di bawah memerlukan pengesahan semula dan direkodkan.</p>
      <form method="post" action="<?= e(url('admin/profil/' . $p['public_id'] . '/lanjutan')) ?>" class="stack mt-8">
        <?= csrf_field() ?>
        <label class="small" for="until"><b>Lanjutan individu</b><?= $ext ? ' — aktif hingga ' . e(fmt_my($ext['extend_until'])) : '' ?></label>
        <input class="input" type="datetime-local" id="until" name="until">
        <input class="input" name="reason" maxlength="255" placeholder="Sebab lanjutan" aria-label="Sebab lanjutan">
        <div class="row"><button class="btn btn-ghost btn-sm" type="submit">Beri Lanjutan</button>
          <?php if ($ext): ?><button class="btn btn-danger btn-sm" type="submit" name="revoke" value="1" formnovalidate>Batal Lanjutan</button><?php endif; ?></div>
      </form>
      <form method="post" action="<?= e(url('admin/profil/' . $p['public_id'] . '/status')) ?>" class="stack mt-16" data-confirm="Teruskan perubahan status profil ini?">
        <?= csrf_field() ?>
        <label class="small" for="st-reason"><b><?= $p['status'] === 'withdrawn' ? 'Pulihkan profil' : 'Tarik balik profil' ?></b></label>
        <input type="hidden" name="status" value="<?= $p['status'] === 'withdrawn' ? 'submitted' : 'withdrawn' ?>">
        <input class="input" id="st-reason" name="reason" maxlength="255" placeholder="Sebab" required>
        <button class="btn btn-danger btn-sm" type="submit"><?= $p['status'] === 'withdrawn' ? 'Pulihkan' : 'Tarik Balik' ?></button>
      </form>
    </section>
    <?php endif; ?>

    <?php if (Auth::can('profiles.manage') && in_array($p['status'], ['submitted', 'amending'], true)): ?>
    <section class="box" id="pembetulan">
      <h2>Mohon Pembetulan</h2>
      <?php if ($correction): ?>
        <div class="alert <?= $correction['expired'] ? 'err' : 'info' ?> small">
          <b><?= $correction['expired'] ? 'Tempoh pembetulan telah tamat' : 'Menunggu pembetulan' ?></b> — tarikh akhir <?= e(fmt_my($correction['deadline'])) ?>.<br>
          Bahagian dibuka: <?= e(implode(', ', \Hof\Services\CorrectionService::labels($correction['field_list']))) ?>
          <?php if ($correction['message']): ?><br><i><?= e($correction['message']) ?></i><?php endif; ?>
        </div>
        <form method="post" action="<?= e(url('admin/profil/' . $p['public_id'] . '/pembetulan/batal')) ?>" data-confirm="Batalkan permohonan pembetulan? Perubahan yang belum dihantar oleh Ketua Pasukan tidak akan diambil kira.">
          <?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Batal Permohonan</button>
        </form>
      <?php else: ?>
        <p class="xs muted">Pilih bahagian yang Ketua Pasukan perlu betulkan. Bahagian lain kekal dikunci. Sekolah dan kategori tidak boleh dibuka di sini.</p>
        <form method="post" action="<?= e(url('admin/profil/' . $p['public_id'] . '/pembetulan')) ?>" class="stack mt-8" data-confirm="Hantar permohonan pembetulan dan e-mel kepada Ketua Pasukan?">
          <?= csrf_field() ?>
          <div class="chk-list fix-list">
            <?php $lastStep = 0; foreach (\Hof\Services\CorrectionService::FIELDS as $k => [$label, $step]): ?>
              <?php if ($step !== $lastStep): $lastStep = $step; ?><span class="xs muted mt-8"><b><?= e(['', 'Maklumat Pasukan', 'Ketua Pasukan', 'Profil & Pencapaian', 'Kesiapsiagaan', 'Kewangan'][$step]) ?></b></span><?php endif; ?>
              <label class="choice"><input type="checkbox" name="fields[]" value="<?= e($k) ?>"> <span><?= e($label) ?></span></label>
            <?php endforeach; ?>
          </div>
          <textarea class="input" name="message" rows="3" maxlength="2000" placeholder="Catatan kepada Ketua Pasukan (contoh: Sila muat naik bukti yang lebih jelas)" aria-label="Catatan pembetulan"></textarea>
          <label class="small" for="fix-deadline">Tarikh akhir pembetulan (kosong = 3 hari)</label>
          <input class="input" type="datetime-local" id="fix-deadline" name="deadline">
          <button class="btn btn-primary btn-sm" type="submit"><?= icon('mail') ?> Hantar Permohonan</button>
        </form>
      <?php endif; ?>
      <?php if ($corrHistory): ?>
        <details class="mt-16" open><summary class="xs">Sejarah permohonan (<?= count($corrHistory) ?>)</summary>
          <ul class="corr-hist">
          <?php foreach ($corrHistory as $h):
              $timedOut = $h['status'] === 'cancelled' && $h['closed_at'] && $h['closed_at'] >= $h['deadline'];
              $st = $timedOut ? ['bad', 'Tamat tempoh'] : (['open' => ['warn', 'Menunggu pembetulan'], 'completed' => ['ok', 'Telah dibetulkan'], 'cancelled' => ['plain', 'Dibatalkan']][$h['status']] ?? ['plain', $h['status']]); ?>
            <li>
              <div class="corr-hist-top"><span class="pill <?= $st[0] ?>"><?= e($st[1]) ?></span></div>
              <div class="xs">Dimohon <?= e(fmt_my($h['created_at'], 'j M, g:i A')) ?> oleh <?= e($h['display_name']) ?></div>
              <?php if ($h['status'] === 'completed' && $h['closed_at']): ?>
                <div class="xs ok-text">Dibetulkan &amp; dikemukakan semula <?= e(fmt_my($h['closed_at'], 'j M, g:i A')) ?><?php if ($h['version_after']): ?> · Versi <?= (int) $h['version_before'] ?> → <?= (int) $h['version_after'] ?><?php endif; ?></div>
              <?php elseif ($h['status'] === 'cancelled' && $h['closed_at']): ?>
                <div class="xs muted"><?= $timedOut ? 'Ditutup automatik selepas tarikh akhir ' . e(fmt_my($h['deadline'], 'j M, g:i A')) . ' — versi terakhir dikemukakan kekal digunakan' : 'Dibatalkan ' . e(fmt_my($h['closed_at'], 'j M, g:i A')) ?></div>
              <?php endif; ?>
              <div class="xs muted">Bahagian: <?= e(implode(', ', \Hof\Services\CorrectionService::labels(explode(',', $h['fields'])))) ?></div>
            </li>
          <?php endforeach; ?>
          </ul>
        </details>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if (Auth::can('profiles.manage')): ?>
    <section class="box">
      <h2>Padam &amp; Benarkan Isi Semula</h2>
      <p class="xs muted">Profil yang dikemukakan tidak boleh dipinda oleh Ketua Pasukan. Untuk pembetulan, padam profil ini; semua jawapan, fail, versi dan penilaian akan dipadam secara kekal. Tindakan ini direkodkan.</p>
      <form method="post" action="<?= e(url('admin/profil/' . $p['public_id'] . '/padam')) ?>" class="stack mt-8" data-confirm="Padam profil ini secara kekal? Tindakan ini tidak boleh dibatalkan.">
        <?= csrf_field() ?>
        <input class="input" name="reason" maxlength="255" placeholder="Sebab pemadaman" required aria-label="Sebab pemadaman">
        <label class="choice"><input type="checkbox" name="refill" value="1" checked> <span>Benarkan Ketua Pasukan mengisi semula</span></label>
        <label class="small" for="refill-until">Tarikh akhir isi semula (kosong = tarikh tutup)</label>
        <input class="input" type="datetime-local" id="refill-until" name="until">
        <label class="choice"><input type="checkbox" name="notify" value="1" checked> <span>Maklumkan Ketua Pasukan melalui e-mel</span></label>
        <label class="small" for="confirm-text">Taip <b class="mono"><?= e($p['reference_no'] ?: 'PADAM') ?></b> untuk mengesahkan</label>
        <input class="input mono" id="confirm-text" name="confirm_text" required autocomplete="off">
        <button class="btn btn-danger btn-sm" type="submit"><?= icon('trash') ?> Padam Profil</button>
      </form>
    </section>
    <?php endif; ?>

    <?php if (count($versions) > 0): ?>
    <section class="box">
      <h2>Sejarah Versi</h2>
      <?php $fixedVers = array_filter(array_map(fn ($h) => (int) ($h['version_after'] ?? 0), $corrHistory ?? [])); ?>
      <?php foreach ($versions as $v): ?><div class="small">Versi <?= (int) $v['version_no'] ?> · <?= e(fmt_my($v['created_at'])) ?><?php if (in_array((int) $v['version_no'], $fixedVers, true)): ?> <span class="pill ok plain">Pembetulan</span><?php endif; ?></div><?php endforeach; ?>
    </section>
    <?php endif; ?>
  </aside>
</div>
<?php endif; ?>
