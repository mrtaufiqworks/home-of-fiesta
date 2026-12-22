<?php if ($forced): ?><div class="alert info">Sila tukar kata laluan sementara anda sebelum meneruskan.</div><?php endif; ?>
<?php if (!empty($flash)): ?><div class="alert ok"><?= e($flash) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<div class="cols-2">
  <section class="box">
    <h2>Tukar Kata Laluan</h2>
    <form method="post" action="<?= e(url('admin/akaun/kata-laluan')) ?>" class="stack" data-once>
      <?= csrf_field() ?>
      <div class="field"><label for="current">Kata laluan semasa</label><input class="input" id="current" name="current" type="password" autocomplete="current-password" required></div>
      <div class="field"><label for="new">Kata laluan baharu (min. 12 aksara)</label><input class="input" id="new" name="new" type="password" minlength="12" maxlength="128" autocomplete="new-password" required></div>
      <div class="field"><label for="confirm">Sahkan kata laluan baharu</label><input class="input" id="confirm" name="confirm" type="password" minlength="12" maxlength="128" autocomplete="new-password" required></div>
      <button class="btn btn-primary" type="submit">Simpan</button>
    </form>
  </section>
  <section class="box">
    <h2>Keselamatan Akaun</h2>
    <dl class="kv">
      <dt>MFA</dt><dd><?= $row['totp_enabled_at'] ? 'Aktif sejak ' . e(fmt_my($row['totp_enabled_at'])) : 'Tidak aktif' ?></dd>
      <dt>Kod pemulihan</dt><dd><?= (int) $remaining ?> berbaki</dd>
      <dt>Log masuk terakhir</dt><dd><?= e(fmt_my($row['last_login_at'])) ?></dd>
      <dt>Kata laluan ditukar</dt><dd><?= e(fmt_my($row['password_changed_at'])) ?></dd>
    </dl>
    <?php if (!empty($codes)): ?>
      <div class="alert info mt-16">Kod pemulihan baharu (dipaparkan sekali sahaja):</div>
      <div class="codes"><?php foreach ($codes as $c): ?><span><?= e($c) ?></span><?php endforeach; ?></div>
    <?php endif; ?>
    <?php if (!$forced): ?>
    <form method="post" action="<?= e(url('admin/akaun/kod-pemulihan')) ?>" class="mt-16" data-confirm="Jana kod pemulihan baharu? Kod lama akan dibatalkan.">
      <?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Jana Kod Pemulihan Baharu</button>
    </form>
    <?php endif; ?>
  </section>
</div>
