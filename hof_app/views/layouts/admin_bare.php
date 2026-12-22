<?php /** @var string $content @var string $title */ $logo = logo_url(); ?><!DOCTYPE html>
<html lang="ms">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e($title ?? 'Pentadbir') ?> · Team Profiling Management</title>
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
<script nonce="<?= e(nonce()) ?>">try{var t=localStorage.getItem('hof-theme');if(t==='dark'||t==='light')document.documentElement.setAttribute('data-theme',t);}catch(e){}</script>
</head>
<body class="admin-bare">
<main id="main" class="auth">
  <div class="wrap">
    <div class="admin-brand center mb-16">
      <?php if ($logo): ?><img src="<?= e($logo) ?>" alt="" width="52" height="52" class="admin-logo"><?php else: ?><span class="brand-mark big" aria-hidden="true">ASF</span><?php endif; ?>
      <div class="eyebrow mt-8">Team Profiling Management</div>
    </div>
    <?= $content ?>
  </div>
</main>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
