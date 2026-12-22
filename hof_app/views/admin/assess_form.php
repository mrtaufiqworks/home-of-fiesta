<?php use Hof\Services\Options; $s = $snap; ?>
<div class="row"><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/penilaian')) ?>">← Senarai</a><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/profil/' . $p['public_id'])) ?>">Lihat profil penuh</a>
<?php if ($ass && $ass['status'] === 'stale'): ?><span class="pill bad">Profil telah dipinda — sila nilai semula</span><?php endif; ?></div>
<?php if (!empty($s['meta']['live'])): ?><div class="alert info small">Pasukan ini sedang membuat pindaan. Maklumat di bawah ialah <b>data terkini</b>, termasuk perubahan yang belum dihantar semula.</div><?php endif; ?>
<div class="cols-3">
  <form method="post" action="<?= e(url('admin/penilaian/' . $p['public_id'])) ?>" class="box" id="score-form">
    <?= csrf_field() ?>
    <h2>Borang Penilaian <span class="spacer"></span><span class="pill info plain">Jumlah: <b id="live-total">0.00</b> / 100</span></h2>
    <fieldset class="field">
      <legend>Pengisytiharan konflik kepentingan <span class="req">*</span></legend>
      <div class="choices">
        <label class="choice"><input type="radio" name="coi" value="none" <?= ($ass && $ass['coi_declared'] && !$ass['coi_has_conflict']) ? 'checked' : '' ?> required> <span>Saya tiada konflik kepentingan dengan pasukan atau sekolah ini.</span></label>
        <label class="choice"><input type="radio" name="coi" value="conflict" <?= ($ass && $ass['coi_has_conflict']) ? 'checked' : '' ?>> <span>Saya mempunyai konflik kepentingan (penilaian saya tidak akan dikira).</span></label>
      </div>
      <input class="input mt-8" name="coi_note" maxlength="300" placeholder="Catatan (pilihan)" value="<?= e($ass['coi_note'] ?? '') ?>" aria-label="Catatan konflik">
    </fieldset>
    <?php foreach ($criteria as $c): $cur = $scores[$c['id']] ?? null; ?>
      <div class="score-row" data-crit data-weight="<?= e($c['weight']) ?>">
        <div>
          <b><?= e($c['name']) ?></b> <span class="pill plain"><?= e(rtrim(rtrim($c['weight'], '0'), '.')) ?>%</span>
          <details class="mt-8"><summary class="small">Rubrik</summary><div class="rubric"><?= e($c['rubric']) ?></div></details>
          <input class="input mt-8" name="comment_<?= (int) $c['id'] ?>" maxlength="500" placeholder="Ulasan (pilihan)" value="<?= e($cur['comment'] ?? '') ?>" aria-label="Ulasan <?= e($c['name']) ?>">
        </div>
        <div class="score-pick" role="radiogroup" aria-label="Skor <?= e($c['name']) ?>">
          <?php for ($i = 1; $i <= 5; $i++): ?><label><input type="radio" name="score_<?= (int) $c['id'] ?>" value="<?= $i ?>" <?= (int) ($cur['score'] ?? 0) === $i ? 'checked' : '' ?>><?= $i ?></label><?php endfor; ?>
        </div>
      </div>
    <?php endforeach; ?>
    <div class="row mt-16">
      <button class="btn btn-ghost" type="submit" name="action" value="draft">Simpan Draf</button>
      <button class="btn btn-primary" type="submit" name="action" value="final">Muktamadkan</button>
    </div>
    <p class="xs muted mt-8">Penilaian adalah bebas. Skor penilai lain tidak dipaparkan di sini.</p>
  </form>
  <aside class="box">
    <h2>Ringkasan Profil</h2>
    <?php if ($s): ?>
    <dl class="kv">
      <dt>Pasukan</dt><dd><?= e($s['team']['name']) ?></dd>
      <dt>Sekolah</dt><dd><?= e($s['team']['school_name']) ?></dd>
      <dt>Ditubuhkan</dt><dd><?= e($s['team']['founded_year']) ?></dd>
      <dt>Pemain aktif</dt><dd><?= e($s['profile']['active_players']) ?></dd>
      <dt>Keaktifan</dt><dd><?= e(Options::label(Options::ACTIVITY, $s['profile']['activity_level'])) ?></dd>
      <dt>Rekod kejohanan</dt><dd><?= count($s['achievements']) ?></dd>
      <dt>Kesiapsiagaan</dt><dd><?= e(Options::label(Options::READINESS, $s['readiness']['level'])) ?></dd>
      <dt>Komitmen</dt><dd><?= e(Options::label(Options::COMMITMENT, $s['readiness']['commitment'])) ?></dd>
      <dt>Kewangan</dt><dd><?= e(Options::label(Options::FIN_PLAN, $s['financial']['plan'])) ?></dd>
      <dt>Latar belakang</dt><dd><?= e($s['profile']['background']) ?></dd>
      <dt>Motivasi</dt><dd><?= e($s['readiness']['motivation']) ?></dd>
    </dl>
    <?php endif; ?>
  </aside>
</div>
