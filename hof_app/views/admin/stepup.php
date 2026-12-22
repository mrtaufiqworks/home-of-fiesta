<div class="box">
  <h2>Pengesahan Semula Diperlukan</h2>
  <p class="muted small">Tindakan ini sensitif. Sila masukkan kod MFA semasa.</p>
  <?php if (!empty($error)): ?><div class="alert err" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" action="<?= e(url('admin/sahkan-semula')) ?>" class="inline-form" data-once>
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <input class="input mono" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="16" required autofocus aria-label="Kod MFA">
    <button class="btn btn-primary btn-sm" type="submit">Sahkan</button>
  </form>
</div>
