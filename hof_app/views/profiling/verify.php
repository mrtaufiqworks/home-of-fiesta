<?php /** @var ?string $hint @var ?string $flash @var ?string $error */ ?>
<section class="auth">
  <div class="wrap">
    <div class="card">
      <span class="eyebrow">Pengesahan</span>
      <h1 class="mt-8">Masukkan Kod</h1>
      <p class="muted small">Kod dihantar ke <b><?= e($hint ?? 'e-mel anda') ?></b>. Sah selama 5 minit.</p>
      <?php if (!empty($flash)): ?><div class="alert info" role="status"><?= e($flash) ?></div><?php endif; ?>
      <?php if (!empty($error)): ?><div class="alert err" role="alert"><?= e($error) ?></div><?php endif; ?>
      <form method="post" action="<?= e(url('asf2027/profiling/sahkan')) ?>" class="stack" data-once>
        <?= csrf_field() ?>
        <div class="field">
          <label for="code">Kod pengesahan</label>
          <input class="input otp-input" id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="\d{6}" maxlength="6" required autofocus>
        </div>
        <button class="btn btn-primary btn-block" type="submit">Sahkan</button>
      </form>
      <div class="row mt-16 small">
        <form method="post" action="<?= e(url('asf2027/profiling/hantar-semula')) ?>">
          <?= csrf_field() ?>
          <button class="link-btn" type="submit">Hantar semula kod</button>
        </form>
        <span class="spacer"></span>
        <a href="<?= e(url('asf2027/profiling/masuk')) ?>">Tukar e-mel</a>
      </div>
    </div>
  </div>
</section>
