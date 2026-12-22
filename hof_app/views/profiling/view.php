<?php
/** @var array $p @var ?array $snap @var bool $canEdit */
use Hof\Services\Options;
use Hof\Services\AmendmentService as AmS;
use Hof\Services\CorrectionService as CoS;
use Hof\Services\Text;
$row = fn ($k, $v) => '<dt>' . e($k) . '</dt><dd>' . e(($v === null || $v === '') ? '—' : $v) . '</dd>';
?>
<div class="form-head">
  <div class="wrap">
    <div><h1>Profil Pasukan</h1>
      <?php if ($snap): ?><span class="xs muted">No. rujukan <b class="ref"><?= e($p['reference_no']) ?></b> · Versi <?= (int) $snap['meta']['version'] ?><?= !empty($snap['meta']['live']) ? ' · termasuk pindaan terkini' : '' ?></span><?php endif; ?>
    </div>
    <span class="spacer"></span>
    <span class="pill <?= $p['status'] === 'submitted' ? 'ok' : ($p['status'] === 'amending' ? 'warn' : '') ?>"><?= e($p['status'] === 'amending' ? 'Pembetulan diperlukan' : (Options::STATUS[$p['status']] ?? '')) ?></span>
  </div>
</div>
<section class="wrap mt-24">
  <?php if (!$snap): ?>
    <div class="card center">
      <h2>Profil belum dikemukakan</h2>
      <?php if ($canEdit): ?><a class="btn btn-primary mt-16" href="<?= e(url('asf2027/profiling/borang')) ?>">Sambung Profil</a>
      <?php else: ?><p class="muted">Tempoh pengemukaan telah ditutup.</p><?php endif; ?>
    </div>
  <?php else: $t = $snap['team']; $c = $snap['captain']; $pr = $snap['profile']; $r = $snap['readiness']; $f = $snap['financial']; ?>
    <?php if (!empty($correction) && !$correction['expired']): ?>
      <div class="correction-banner">
        <b>Pembetulan diperlukan</b>
        <p class="small m0">Urus setia memohon pembetulan pada: <?= e(implode(', ', \Hof\Services\CorrectionService::labels($correction['field_list']))) ?>.</p>
        <?php if ($correction['message']): ?><p class="small m0 mt-8"><i><?= nl2br(e($correction['message'])) ?></i></p><?php endif; ?>
        <p class="small m0 mt-8">Tarikh akhir: <b><?= e(fmt_my($correction['deadline'])) ?></b></p>
        <a class="btn btn-accent btn-sm mt-8" href="<?= e(url('asf2027/profiling/borang')) ?>">Buat Pembetulan</a>
      </div>
    <?php elseif ($p['status'] === 'amending'): ?><div class="alert info">Tempoh pembetulan telah tamat. Sila hubungi penganjur.</div><?php endif; ?>
    <div class="review card">
      <section><h3>Maklumat Pasukan</h3><dl>
        <?= $row('Nama pasukan', $t['name']) ?><?= $row('Sekolah', $t['school_name']) ?><?= $row('Jenis / Negeri', ($t['school_type'] ?? '—') . ' / ' . ($t['state'] ?? '—')) ?>
        <?= $row('Kategori', category_label($t['category'])) ?><?= $row('Tahun penubuhan', $t['founded_year']) ?><?= $row('Instagram', $t['instagram'] ? '@' . $t['instagram'] : null) ?>
      </dl></section>
      <section><h3>Maklumat Ketua Pasukan</h3><dl>
        <?= $row('Nama penuh', $c['name']) ?><?= $row('Nombor telefon', Text::formatPhone($c['phone'])) ?><?= $row('E-mel', $c['email']) ?>
      </dl></section>
      <section><h3>Profil dan Pencapaian</h3><dl>
        <?= $row('Latar belakang', $pr['background']) ?><?= $row('Pemain aktif', $pr['active_players']) ?>
        <?= $row('Tahap keaktifan', Options::label(Options::ACTIVITY, $pr['activity_level'])) ?>
        <?= $row('Pernah menyertai ASF', Options::label(Options::YESNO, $pr['asf_experience'])) ?>
        <?= $row('Pengalaman kejohanan', Options::label(Options::YESNO, $pr['comp_experience'])) ?>
        <?php foreach ($snap['achievements'] as $i => $a): ?>
          <?= $row('Rekod ' . ($i + 1), $a['name'] . ' (' . $a['year'] . ') — ' . Options::label(Options::RESULTS, $a['result']) . ($a['result'] === 'lain' ? ': ' . $a['result_other'] : '') . ' · ' . count($a['files']) . ' bukti') ?>
        <?php endforeach; ?>
        <?= $row('Dokumentasi', count($pr['documents']) . ' imej') ?>
      </dl></section>
      <section><h3>Kesiapsiagaan Pasukan</h3><dl>
        <?= $row('Tahap', Options::label(Options::READINESS, $r['level'])) ?><?= $row('Motivasi', $r['motivation']) ?>
        <?= $row('Komitmen', Options::label(Options::COMMITMENT, $r['commitment'])) ?><?= $row('Kekangan', $r['constraints']) ?>
      </dl></section>
      <section><h3>Perancangan Kewangan</h3><dl>
        <?= $row('Perancangan', Options::label(Options::FIN_PLAN, $f['plan'])) ?>
        <?= $row('Sumber', implode(', ', array_map(fn ($x) => Options::label(Options::FIN_SOURCES, $x), $f['sources'])) . ($f['other'] ? ' (' . $f['other'] . ')' : '')) ?>
      </dl></section>
    </div>
    <div class="cta-row">
       <a class="btn btn-ghost" href="<?= e(url('asf2027/profiling/profil.pdf')) ?>"><?= icon('download') ?> Muat Turun Profil</a>
    </div>
    <?php
      $am = $amendment ?? null;
      $amPending = $am && $am['status'] === 'pending';
    ?>
    <?php if ($p['status'] === 'submitted' || $amPending || !empty($flash)): ?>
    <section class="card amend-card mt-16" id="pindaan" aria-labelledby="pindaan-h">
      <h3 id="pindaan-h">Permohonan Pindaan</h3>
      <?php if (!empty($flash)): ?><div class="alert <?= $flash[0] === 'ok' ? 'ok' : 'err' ?> small" role="status"><?= e($flash[1]) ?></div><?php endif; ?>
      <?php if ($amPending): ?>
        <div class="amend-status">
          <span class="pill warn">Menunggu keputusan urus setia</span>
          <p class="small m0 mt-8">Dihantar pada <?= e(fmt_my($am['created_at'])) ?>. Bahagian dimohon: <b><?= e(implode(', ', CoS::labels($am['field_list']))) ?></b>.</p>
          <p class="small m0 mt-8 muted"><i><?= nl2br(e($am['reason'])) ?></i></p>
          <form method="post" action="<?= e(url('asf2027/profiling/pindaan/tarik')) ?>" class="mt-8" data-confirm="Tarik balik permohonan pindaan ini?">
            <?= csrf_field() ?><button type="submit" class="btn btn-ghost btn-sm">Tarik Balik Permohonan</button>
          </form>
        </div>
      <?php elseif ($p['status'] === 'submitted'): ?>
        <p class="small muted m0">Profil telah dikemukakan dan dikunci. Sekiranya pasukan anda perlu <b>menambah rekod kejohanan, memuat naik bukti tambahan</b> atau membetulkan maklumat, mohon pindaan di sini. Bahagian yang diluluskan sahaja akan dibuka untuk dikemas kini.</p>
        <?php if ($am && $am['status'] === 'rejected'): ?>
          <div class="alert err small mt-8">Permohonan terakhir (<?= e(fmt_my($am['created_at'], 'j M Y')) ?>) tidak diluluskan<?= $am['decision_note'] !== '' ? ': ' . e(rtrim($am['decision_note'], '. ')) : '' ?>.</div>
        <?php endif; ?>
        <details class="amend-form mt-16"<?= !empty($flash) && $flash[0] === 'err' ? ' open' : '' ?>>
          <summary class="btn btn-primary btn-sm">Mohon Pindaan</summary>
          <form method="post" action="<?= e(url('asf2027/profiling/pindaan')) ?>" class="stack mt-16" data-once>
            <?= csrf_field() ?>
            <fieldset class="m0">
              <legend class="small"><b>Bahagian yang ingin dipinda</b></legend>
              <div class="choice-grid mt-8">
                <?php foreach (AmS::SUGGESTED as $k): ?>
                  <label class="choice"><input type="checkbox" name="fields[]" value="<?= e($k) ?>"> <span><?= e(CoS::FIELDS[$k][0]) ?><?php if ($k === 'achievements'): ?><br><span class="xs muted">Tambah rekod baharu atau bukti pada rekod sedia ada</span><?php endif; ?></span></label>
                <?php endforeach; ?>
              </div>
              <details class="mt-8"><summary class="small">Bahagian lain</summary>
                <div class="choice-grid mt-8">
                  <?php foreach (CoS::FIELDS as $k => [$label]): if (in_array($k, AmS::SUGGESTED, true)) continue; ?>
                    <label class="choice"><input type="checkbox" name="fields[]" value="<?= e($k) ?>"> <span><?= e($label) ?></span></label>
                  <?php endforeach; ?>
                </div>
                <p class="xs muted mt-8">Sekolah dan kategori tidak boleh dipinda melalui permohonan ini.</p>
              </details>
            </fieldset>
            <div class="field">
              <label for="amend-reason"><b>Sebab / butiran pindaan</b></label>
              <textarea class="input" id="amend-reason" name="reason" rows="4" minlength="10" maxlength="1500" required placeholder="Contoh: Pasukan kami menjadi johan Kejohanan Futsal Daerah pada Nov 2026 dan ingin menambah rekod serta sijil sebagai bukti."></textarea>
            </div>
            <div class="row"><button type="submit" class="btn btn-primary">Hantar Permohonan</button></div>
          </form>
        </details>
      <?php endif; ?>
    </section>
    <?php endif; ?>
    <p class="notice mt-16"><?= icon('info') ?> Pengemukaan profil pasukan bukan suatu pengesahan penyertaan dalam ASF2027.</p>
  <?php endif; ?>
</section>
<div class="mt-24"></div>
