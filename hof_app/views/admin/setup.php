<div class="card">
  <h1>Persediaan Kali Pertama</h1>
  <p class="muted small">Cipta akaun Pentadbir Super. Token persediaan dipaparkan semasa menjalankan <span class="mono">bin/install.php</span>.</p>
  <?php if (!empty($error)): ?><div class="alert err" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" action="<?= e(url('admin/persediaan')) ?>" class="stack" data-once>
    <?= csrf_field() ?>
    <div class="field"><label for="token">Token persediaan</label><input class="input mono" id="token" name="token" type="password" required autocomplete="off"></div>
    <div class="field"><label for="display_name">Nama paparan</label><input class="input" id="display_name" name="display_name" maxlength="100" required></div>
    <div class="field"><label for="username">Nama pengguna</label><input class="input" id="username" name="username" maxlength="50" pattern="[a-z0-9._\-]{3,50}" required autocomplete="username"></div>
    <div class="field"><label for="password">Kata laluan (min. 12 aksara)</label><input class="input" id="password" name="password" type="password" minlength="12" maxlength="128" required autocomplete="new-password"></div>
    <div class="field"><label for="confirm">Sahkan kata laluan</label><input class="input" id="confirm" name="confirm" type="password" minlength="12" maxlength="128" required autocomplete="new-password"></div>
    <button class="btn btn-primary btn-block" type="submit">Cipta Akaun</button>
  </form>
</div>
