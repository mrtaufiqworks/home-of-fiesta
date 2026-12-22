<div class="card">
  <h1>Pengesahan Dua Faktor</h1>
  <p class="muted small">Masukkan kod 6 digit daripada aplikasi pengesah, atau kod pemulihan.</p>
  <?php if (!empty($error)): ?><div class="alert err" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" action="<?= e(url('admin/mfa')) ?>" class="stack" data-once>
    <?= csrf_field() ?>
    <div class="field"><label for="code">Kod</label><input class="input mono" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="16" required autofocus></div>
    <button class="btn btn-primary btn-block" type="submit">Sahkan</button>
  </form>
</div>
