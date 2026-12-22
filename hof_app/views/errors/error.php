<section class="auth">
  <div class="wrap">
    <div class="card center">
      <p class="eyebrow"><?= (int) $status ?></p>
      <h1><?= e($message) ?></h1>
      <?php if (!empty($ref)): ?><p class="muted xs">Rujukan: <span class="mono"><?= e($ref) ?></span></p><?php endif; ?>
      <a class="btn btn-ghost mt-16" href="<?= e(url('/')) ?>">Laman Utama</a>
    </div>
  </div>
</section>
