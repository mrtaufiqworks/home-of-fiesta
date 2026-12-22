<?php
/** @var string $state @var DateTimeImmutable $openAt @var DateTimeImmutable $closeAt @var bool $loggedIn */
$target = $state === 'before' ? $openAt : ($state === 'open' ? $closeAt : null);
$continueUrl = $loggedIn ? url('asf2027/profiling/borang') : url('asf2027/profiling/masuk');
?>
<section class="hero">
  <div class="wrap landing-grid">
    <div>
      <span class="eyebrow">ALL STARS FIESTA 2027</span>
      <h1>ASF2027 — <span class="y">Pengemukaan</span> Profil Pasukan</h1>
      <p class="lead">Pengemukaan profil pasukan bagi tujuan penilaian dan perancangan ALL STARS FIESTA 2027.</p>
      <div class="cat-chips" aria-label="Kategori">
        <span class="cat-chip">ASF 06 <small>Kelahiran 2006</small></span>
        <span class="cat-chip">ASF 07 <small>Kelahiran 2007</small></span>
      </div>
      <div class="cta-row">
        <?php if ($state === 'open'): ?>
          <a class="btn btn-accent" href="<?= e($continueUrl) ?>">Mula <?= icon('arrow') ?></a>
        <?php elseif ($state === 'before'): ?>
          <span class="btn btn-accent" aria-disabled="true">Mula</span>
        <?php endif; ?>
        <a class="btn btn-ghost btn-on-dark" href="<?= e($continueUrl) ?>">Sambung Profil</a>
      </div>
      <p class="notice"><?= icon('info') ?> Pengemukaan profil pasukan bukan suatu pengesahan penyertaan dalam ASF2027.</p>
    </div>

    <aside class="timer-card" aria-label="Tempoh pengemukaan">
      <div class="timer-label">
        <?= $state === 'before' ? 'Dibuka dalam' : ($state === 'open' ? 'Ditutup dalam' : 'Tempoh pengemukaan telah ditutup') ?>
      </div>
      <?php if ($target): ?>
      <div class="countdown" data-countdown="<?= e($target->format(DATE_ATOM)) ?>" role="timer" aria-live="off">
        <div><b data-u="d">--</b><span>Hari</span></div>
        <div><b data-u="h">--</b><span>Jam</span></div>
        <div><b data-u="m">--</b><span>Minit</span></div>
        <div><b data-u="s">--</b><span>Saat</span></div>
      </div>
      <?php endif; ?>
      <div class="dates">
        <div><span>Dibuka</span><b><?= e(fmt_my($openAt)) ?></b></div>
        <div><span>Ditutup</span><b><?= e(fmt_my($closeAt)) ?></b></div>
      </div>
    </aside>
  </div>
</section>

<?php if ($contactEmail || $contactPhone): ?>
<section class="info-strip">
  <div class="wrap">
      <span>Pertanyaan:
        <?php if ($contactEmail): ?><a href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a><?php endif; ?>
        <?php if ($contactEmail && $contactPhone): ?> · <?php endif; ?>
        <?php if ($contactPhone): ?><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $contactPhone)) ?>"><?= e($contactPhone) ?></a><?php endif; ?>
      </span>
  </div>
</section>
<?php endif; ?>
