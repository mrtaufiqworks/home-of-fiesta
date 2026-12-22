<?php
/** @var string $content @var string $title */
$logo = logo_url();
$captain = isset($_SESSION['captain']['id']);
?><!DOCTYPE html>
<html lang="ms">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title ?? 'Home of FIESTA') ?> · ALL STARS FIESTA</title>
<meta name="description" content="Home of FIESTA — pusat digital ALL STARS FIESTA.">
<meta name="robots" content="<?= isset($noindex) ? 'noindex,nofollow' : 'index,follow' ?>">
<meta name="theme-color" content="#0A3AA8">
<meta name="referrer" content="strict-origin-when-cross-origin">
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<script nonce="<?= e(nonce()) ?>">try{var t=localStorage.getItem('hof-theme');if(t==='dark'||t==='light')document.documentElement.setAttribute('data-theme',t);}catch(e){}</script>
</head>
<body>
<a class="skip" href="#main">Langkau ke kandungan</a>
<header class="topbar">
  <div class="wrap">
    <a class="brand" href="<?= e(url('/')) ?>" aria-label="Home of FIESTA — Laman utama">
      <?php if ($logo): ?><img src="<?= e($logo) ?>" alt="" width="38" height="38"><?php else: ?><span class="brand-mark" aria-hidden="true">ASF</span><?php endif; ?>
      <span class="brand-text">Home of<br><b>Fiesta</b></span>
    </a>
    <span class="spacer"></span>
    <?php if ($captain): ?>
      <form method="post" action="<?= e(url('asf2027/profiling/log-keluar')) ?>">
        <?= csrf_field() ?>
        <button class="icon-btn" type="submit" title="Log keluar" aria-label="Log keluar"><?= icon('logout') ?></button>
      </form>
    <?php endif; ?>
    <button class="icon-btn" type="button" data-theme-toggle aria-label="Tukar mod gelap atau cerah" title="Mod gelap / cerah">
      <span class="theme-moon"><?= icon('moon') ?></span><span class="theme-sun"><?= icon('sun') ?></span>
    </button>
  </div>
</header>
<main id="main"><?= $content ?></main>
<footer class="site-foot">
  <div class="wrap">
    <span>&copy; <?= date('Y') ?> ALL STARS FIESTA</span>
    <a href="<?= e(url('privasi')) ?>">Polisi Privasi</a>
  </div>
</footer>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?php foreach (($scripts ?? []) as $s): ?>
<script src="<?= e(asset('js/' . $s)) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
