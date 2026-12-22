<?php /** @var ?string $error */ use Hof\Core\Turnstile; ?>
<section class="auth">
  <div class="wrap">
    <div class="card">
      <span class="eyebrow">Langkah awal</span>
      <h1 class="mt-8">Pengesahan E-mel</h1>
      <p class="muted small">Kod pengesahan 6 digit akan dihantar ke e-mel anda.</p>
      <?php if (!empty($timeout)): ?><div class="alert info" role="status">Sesi anda telah tamat. Sila sahkan semula.</div><?php endif; ?>
      <?php if (!empty($error)): ?><div class="alert err" role="alert"><?= e($error) ?></div><?php endif; ?>
      <form method="post" action="<?= e(url('asf2027/profiling/masuk')) ?>" class="stack" novalidate data-once>
        <?= csrf_field() ?>
        <div class="field">
          <label for="email">Alamat e-mel <span class="req" aria-hidden="true">*</span></label>
          <input class="input" id="email" name="email" type="email" inputmode="email" autocomplete="email" maxlength="254" required value="<?= e($email ?? '') ?>" autofocus>
        </div>
        <div class="cf-turnstile" data-sitekey="<?= e(Turnstile::siteKey()) ?>" data-action="otp_request" data-theme="auto" data-language="ms"></div>
        <?php if (Turnstile::mode() === 'test'): ?>
          <input type="hidden" name="cf-turnstile-response" value="<?= e(Turnstile::TEST_PASS_TOKEN) ?>">
          <p class="hint">Mod ujian tempatan: pengesahan Turnstile disimulasikan.</p>
        <?php endif; ?>
        <button class="btn btn-primary btn-block" type="submit">Hantar Kod</button>
      </form>
      <p class="hint mt-16">Pengesahan e-mel hanya mengesahkan pemilikan alamat e-mel.</p>
    </div>
  </div>
</section>
<?php if (Turnstile::mode() !== 'test'): ?>
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer nonce="<?= e(nonce()) ?>"></script>
<?php endif; ?>
