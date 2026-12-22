<?php use Hof\Core\Turnstile; ?>
<div class="card">
  <h1>Log Masuk Pentadbir</h1>
  <?php if (!empty($error)): ?><div class="alert err" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" action="<?= e(url('admin/log-masuk')) ?>" class="stack" data-once>
    <?= csrf_field() ?>
    <div class="field"><label for="username">Nama pengguna</label><input class="input" id="username" name="username" autocomplete="username" maxlength="50" required value="<?= e($username ?? '') ?>" autofocus></div>
    <div class="field"><label for="password">Kata laluan</label><input class="input" id="password" name="password" type="password" autocomplete="current-password" maxlength="128" required></div>
    <div class="cf-turnstile" data-sitekey="<?= e(Turnstile::siteKey()) ?>" data-action="admin_login" data-theme="auto" data-language="ms"></div>
    <?php if (Turnstile::mode() === 'test'): ?><input type="hidden" name="cf-turnstile-response" value="<?= e(Turnstile::TEST_PASS_TOKEN) ?>"><?php endif; ?>
    <button class="btn btn-primary btn-block" type="submit">Log Masuk</button>
  </form>
  <?php if (!empty($setup)): ?><p class="hint mt-16"><a href="<?= e(url('admin/persediaan')) ?>">Persediaan kali pertama</a></p><?php endif; ?>
</div>
<?php if (Turnstile::mode() !== 'test'): ?><script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer nonce="<?= e(nonce()) ?>"></script><?php endif; ?>
