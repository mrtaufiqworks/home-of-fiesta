<?php
/** @var string $content @var string $title */
use Hof\Core\Auth;
$a = Auth::admin();
$path = '/' . trim(substr((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), strlen(\Hof\Core\App::basePath())), '/');
$groups = [
    'Utama'      => [['/admin', 'Dashboard', null]],
    'Pasukan'    => [['/admin/profil', 'Profil Pasukan', null], ['/admin/pindaan', 'Permohonan Pindaan', 'profiles.manage'], ['/admin/pertikaian', 'Pertikaian', 'profiles.manage']],
    'Penilaian & Laporan' => [['/admin/penilaian', 'Penilaian Saya', 'assess.own'], ['/admin/kedudukan', 'Kedudukan Dalaman', 'ranking.view'], ['/admin/kriteria', 'Kriteria Penilaian', 'assess.manage'], ['/admin/laporan', 'Laporan', 'export.basic']],
    'Komunikasi' => [['/admin/emel', 'E-mel Ketua Pasukan', 'email.send'], ['/admin/log-emel', 'Log E-mel', 'email.send'], ['/admin/uji-emel', 'Uji E-mel', 'settings.manage']],
    'Sistem'     => [['/admin/sekolah', 'Sekolah', 'schools.manage'], ['/admin/tetapan', 'Tetapan', 'settings.manage'], ['/admin/pengguna', 'Pengguna', 'users.manage'], ['/admin/audit', 'Log Audit', 'audit.view'], ['/admin/keselamatan', 'Keselamatan', 'security.view']],
];
$logo = logo_url();
?><!DOCTYPE html>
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
<body class="admin">
<a class="skip" href="#main">Langkau ke kandungan</a>
<div class="adm-shell">
  <div class="nav-backdrop" data-nav-close hidden></div>
  <aside class="adm-side" id="adm-side" aria-label="Navigasi pentadbir">
    <a class="brand" href="<?= e(url('admin')) ?>">
      <?php if ($logo): ?><img src="<?= e($logo) ?>" alt="" width="34" height="34"><?php else: ?><span class="brand-mark" aria-hidden="true">ASF</span><?php endif; ?>
      <span class="brand-text">Team Profiling<br><b>Management</b></span>
    </a>
    <button class="icon-btn nav-close" type="button" data-nav-close aria-label="Tutup menu">✕</button>
    <nav class="adm-nav">
      <?php foreach ($groups as $gname => $items):
        $items = array_filter($items, fn ($i) => $i[2] === null || Auth::can($i[2]));
        if (!$items) continue; ?>
        <div class="nav-group">
          <span class="nav-head"><?= e($gname) ?></span>
          <?php foreach ($items as [$href, $label]):
            $active = $href === '/admin' ? $path === '/admin' : ($path === $href || str_starts_with($path, $href . '/')); ?>
            <a href="<?= e(url($href)) ?>" <?= $active ? 'aria-current="page"' : '' ?>><?= e($label) ?><?php if ($href === '/admin/pindaan' && ($amPend = \Hof\Services\AmendmentService::pendingCount()) > 0): ?> <span class="nav-badge" aria-label="<?= $amPend ?> menunggu"><?= $amPend ?></span><?php endif; ?></a>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </nav>
  </aside>
  <div class="adm-main">
    <header class="adm-top">
      <button class="icon-btn nav-toggle" type="button" data-nav-toggle aria-controls="adm-side" aria-expanded="false" aria-label="Buka menu">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
      </button>
      <h1><?= e($title ?? '') ?></h1>
      <span class="spacer"></span>
      <?php if ($a): ?>
        <a class="adm-user" href="<?= e(url('admin/akaun')) ?>"><b><?= e($a['display_name']) ?></b><span class="xs muted"><?= e(['assessor' => 'Penilai', 'admin' => 'Pentadbir', 'super_admin' => 'Pentadbir Super'][$a['role']] ?? $a['role']) ?></span></a>
        <form method="post" action="<?= e(url('admin/log-keluar')) ?>"><?= csrf_field() ?><button class="icon-btn" type="submit" title="Log keluar" aria-label="Log keluar"><?= icon('logout') ?></button></form>
      <?php endif; ?>
      <button class="icon-btn" type="button" data-theme-toggle aria-label="Tukar mod gelap atau cerah"><span class="theme-moon"><?= icon('moon') ?></span><span class="theme-sun"><?= icon('sun') ?></span></button>
    </header>
    <main id="main" class="adm-content">
      <?php if (!empty($_SESSION['admin_flash'])): ?><div class="alert ok" role="status"><?= e($_SESSION['admin_flash']) ?></div><?php unset($_SESSION['admin_flash']); endif; ?>
      <?php if (!empty($_SESSION['admin_error'])): ?><div class="alert err" role="alert"><?= e($_SESSION['admin_error']) ?></div><?php unset($_SESSION['admin_error']); endif; ?>
      <?= $content ?>
    </main>
  </div>
</div>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/admin.js')) ?>" defer></script>
<?php foreach (($moduleScripts ?? []) as $m): ?>
<script type="module" src="<?= e(asset($m)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
