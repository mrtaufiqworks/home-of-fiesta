<?php
/** @var array $r @var array $p @var ?string $decider @var array $history @var ?array $correction */
use Hof\Services\AmendmentService as AmS;
use Hof\Services\CorrectionService as CoS;
[$pc, $pl] = AmS::STATUS[$r['status']];
$steps = ['', 'Maklumat Pasukan', 'Ketua Pasukan', 'Profil & Pencapaian', 'Kesiapsiagaan', 'Kewangan'];
?>
<div class="row">
  <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/pindaan')) ?>">← Senarai</a>
  <span class="pill <?= $pc ?>"><?= e($pl) ?></span>
  <span class="spacer"></span>
  <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/profil/' . $p['public_id'])) ?>">Buka Profil Pasukan</a>
</div>
<div class="cols-3">
  <div class="stack">
    <section class="box">
      <h2>Butiran Permohonan</h2>
      <dl class="kv">
        <dt>Pasukan</dt><dd><b><?= e($p['team_name'] ?: '—') ?></b></dd>
        <dt>Sekolah</dt><dd><?= e($p['school_name'] ?? '—') ?></dd>
        <dt>No. rujukan</dt><dd class="mono"><?= e($p['reference_no']) ?> · Versi <?= (int) $p['current_version'] ?></dd>
        <dt>Dihantar</dt><dd><?= e(fmt_my($r['created_at'])) ?></dd>
        <dt>Bahagian dimohon</dt><dd><?php foreach (CoS::labels($r['field_list']) as $l): ?><span class="pill info amend-chip"><?= e($l) ?></span> <?php endforeach; ?></dd>
        <dt>Sebab / butiran</dt><dd class="pre-line"><?= e($r['reason']) ?></dd>
      </dl>
    </section>

    <?php if ($r['status'] !== 'pending'): ?>
    <section class="box">
      <h2>Keputusan</h2>
      <dl class="kv">
        <dt>Status</dt><dd><span class="pill <?= $pc ?>"><?= e($pl) ?></span></dd>
        <?php if ($r['decided_at']): ?><dt>Tarikh</dt><dd><?= e(fmt_my($r['decided_at'])) ?><?= $decider ? ' oleh ' . e($decider) : '' ?></dd><?php endif; ?>
        <?php if ($r['decision_note'] !== ''): ?><dt>Catatan</dt><dd class="pre-line"><?= e($r['decision_note']) ?></dd><?php endif; ?>
        <?php if ($correction): ?>
          <dt>Pembetulan</dt><dd><?= e(['open' => 'Dibuka — menunggu Ketua Pasukan hantar', 'completed' => 'Selesai — telah dikemukakan semula', 'cancelled' => 'Dibatalkan'][$correction['status']] ?? $correction['status']) ?>
            <?php if ($correction['status'] === 'open'): ?><div class="xs muted">Tarikh akhir <?= e(fmt_my($correction['deadline'])) ?></div><?php elseif ($correction['closed_at']): ?><div class="xs muted"><?= e(fmt_my($correction['closed_at'])) ?></div><?php endif; ?></dd>
        <?php endif; ?>
      </dl>
    </section>
    <?php endif; ?>

    <?php if ($history): ?>
    <section class="box">
      <h2>Permohonan Terdahulu</h2>
      <ul class="corr-hist">
        <?php foreach ($history as $h): [$hc, $hl] = AmS::STATUS[$h['status']]; ?>
          <li><div><span class="pill <?= $hc ?>"><?= e($hl) ?></span> <a class="xs" href="<?= e(url('admin/pindaan/' . $h['public_id'])) ?>"><?= e(fmt_my($h['created_at'], 'j M Y, g:i A')) ?></a></div>
            <div class="xs muted"><?= e(implode(', ', CoS::labels($h['field_list']))) ?></div></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>
  </div>

  <aside class="stack">
    <?php if ($r['status'] === 'pending'): ?>
      <?php if ($p['status'] !== 'submitted'): ?>
        <div class="alert err small">Profil ini sedang <?= $p['status'] === 'amending' ? 'dalam pembetulan' : 'tidak dalam status dikemukakan' ?>. Selesaikan atau batalkan pembetulan semasa sebelum meluluskan permohonan ini.</div>
      <?php endif; ?>
      <section class="box">
        <h2>Luluskan</h2>
        <p class="xs muted">Tandakan bahagian yang dibuka (boleh ubah daripada permohonan). Ketua Pasukan akan menerima e-mel dan hanya boleh mengubah bahagian ini sehingga tarikh akhir.</p>
        <form method="post" action="<?= e(url('admin/pindaan/' . $r['public_id'] . '/lulus')) ?>" class="stack mt-8" data-confirm="Luluskan permohonan dan buka bahagian yang ditanda?">
          <?= csrf_field() ?>
          <span class="xs muted"><b>Bahagian dimohon</b></span>
          <div class="stack amend-req">
            <?php foreach ($r['field_list'] as $k): ?>
              <label class="choice"><input type="checkbox" name="fields[]" value="<?= e($k) ?>" checked> <span><?= e(CoS::FIELDS[$k][0]) ?></span></label>
            <?php endforeach; ?>
          </div>
          <details class="amend-more"><summary class="small">Buka bahagian lain juga</summary>
            <div class="chk-list fix-list mt-8">
              <?php $last = 0; foreach (CoS::FIELDS as $k => [$label, $step]): if (in_array($k, $r['field_list'], true)) continue; ?>
                <?php if ($step !== $last): $last = $step; ?><span class="xs muted mt-8"><b><?= e($steps[$step]) ?></b></span><?php endif; ?>
                <label class="choice"><input type="checkbox" name="fields[]" value="<?= e($k) ?>"> <span><?= e($label) ?></span></label>
              <?php endforeach; ?>
            </div>
          </details>
          <textarea class="input" name="message" rows="3" maxlength="2000" placeholder="Catatan kepada Ketua Pasukan (pilihan)" aria-label="Catatan kelulusan"></textarea>
          <label class="small" for="am-deadline">Tarikh akhir (kosong = 3 hari)</label>
          <input class="input" type="datetime-local" id="am-deadline" name="deadline">
          <button class="btn btn-primary" type="submit"><?= icon('mail') ?> Luluskan &amp; Maklumkan</button>
        </form>
      </section>
      <section class="box">
        <h2>Tidak Diluluskan</h2>
        <form method="post" action="<?= e(url('admin/pindaan/' . $r['public_id'] . '/tolak')) ?>" class="stack" data-confirm="Tolak permohonan ini dan maklumkan Ketua Pasukan?">
          <?= csrf_field() ?>
          <textarea class="input" name="note" rows="3" minlength="5" maxlength="2000" required placeholder="Sebab (akan dihantar kepada Ketua Pasukan)" aria-label="Sebab tidak diluluskan"></textarea>
          <button class="btn btn-ghost" type="submit">Tolak Permohonan</button>
        </form>
      </section>
    <?php else: ?>
      <section class="box"><p class="small muted m0">Permohonan ini telah <?= e(mb_strtolower($pl)) ?>. Tiada tindakan lanjut diperlukan.</p></section>
    <?php endif; ?>
  </aside>
</div>
