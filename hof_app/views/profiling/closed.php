<section class="auth">
  <div class="wrap">
    <div class="card center">
      <h1><?= $state === 'before' ? 'Belum Dibuka' : 'Tempoh Ditutup' ?></h1>
      <p class="muted">
        <?= $state === 'before'
          ? 'Pengemukaan dibuka pada ' . e(fmt_my($openAt)) . '.'
          : 'Tempoh pengemukaan telah ditutup pada ' . e(fmt_my($closeAt)) . '.' ?>
      </p>
      <a class="btn btn-ghost" href="<?= e(url('asf2027/profiling')) ?>">Kembali</a>
    </div>
  </div>
</section>
