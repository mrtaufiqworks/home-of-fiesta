<div class="card">
  <h1>Daftar MFA</h1>
  <p class="muted small">MFA wajib bagi semua pentadbir. Imbas kod QR menggunakan aplikasi pengesah (contoh: Google Authenticator, Microsoft Authenticator, 1Password).</p>
  <?php if (!empty($error)): ?><div class="alert err" role="alert"><?= e($error) ?></div><?php endif; ?>
  <img class="qr" src="<?= e($qr) ?>" alt="Kod QR untuk aplikasi pengesah" width="200" height="200">
  <p class="center small mt-8">Kunci manual:<br><b class="mono"><?= e($secret) ?></b></p>
  <form method="post" action="<?= e(url('admin/mfa/daftar')) ?>" class="stack" data-once>
    <?= csrf_field() ?>
    <div class="field"><label for="code">Kod 6 digit daripada aplikasi</label><input class="input otp-input" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required></div>
    <button class="btn btn-primary btn-block" type="submit">Sahkan &amp; Aktifkan</button>
  </form>
</div>
