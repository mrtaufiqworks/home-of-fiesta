<?php
/** @var string $state */
$logo = logo_url();
$status = ['before' => ['Akan dibuka', 'warn'], 'open' => ['Dibuka', 'ok'], 'closed' => ['Ditutup', 'bad']][$state];
?>
<section class="hero">
  <div class="wrap">
    <?php if ($logo): ?><img class="hero-logo" src="<?= e($logo) ?>" alt="ALL STARS FIESTA" width="84" height="84"><?php endif; ?>
    <span class="eyebrow">ALL STARS FIESTA</span>
    <h1>Home of <span class="y">Fiesta</span></h1>
    <p class="lead">Pusat digital rasmi ALL STARS FIESTA.</p>
  </div>
</section>

<section class="menu" aria-labelledby="menu-title">
  <div class="wrap">
    <h2 id="menu-title" class="sr-only">Menu</h2>
    <div class="menu-grid">
      <a class="menu-card" href="<?= e(url('asf2027/profiling')) ?>">
        <div class="row">
          <span class="ic"><?= icon('clip') ?></span>
          <span class="spacer"></span>
          <span class="pill <?= e($status[1]) ?>"><?= e($status[0]) ?></span>
        </div>
        <div>
          <h2>Profiling ASF2027</h2>
          <p class="muted small card-desc">Pengemukaan profil pasukan ASF 06 &amp; ASF 07.</p>
        </div>
        <span class="go">Masuk <?= icon('arrow') ?></span>
      </a>
    </div>
  </div>
</section>
