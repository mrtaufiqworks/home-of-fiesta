<?php /** @var array $p */ use Hof\Services\Options; ?>
<section class="done-hero">
  <div class="wrap">
    <div class="tick"><?= icon('check') ?></div>
    <h1>Profil Berjaya Dikemukakan</h1>
    <p class="muted">Terima kasih atas kerjasama anda. Profil pasukan telah berjaya dikemukakan bagi tujuan penilaian dan perancangan ASF2027.</p>
  </div>
</section>
<section class="wrap">
  <div class="card summary">
    <dl>
      <dt>Nama pasukan</dt><dd><?= e($p['team_name']) ?></dd>
      <dt>Kategori</dt><dd><?= e(category_label($p['category'])) ?></dd>
      <dt>No. rujukan</dt><dd class="ref"><?= e($p['reference_no']) ?></dd>
      <dt>Tarikh dikemukakan</dt><dd><?= e(fmt_my($p['submitted_at'])) ?></dd>
      <dt>Status</dt><dd><span class="pill ok"><?= e(Options::STATUS[$p['status']] ?? '') ?></span></dd>
    </dl>
    <p class="notice mt-24"><?= icon('info') ?> Pengemukaan profil pasukan bukan suatu pengesahan penyertaan dalam ASF2027.</p>
    <div class="cta-row">
      <a class="btn btn-primary" href="<?= e(url('asf2027/profiling/profil')) ?>">Lihat Profil</a>
      <a class="btn btn-ghost" href="<?= e(url('asf2027/profiling/profil.pdf')) ?>"><?= icon('download') ?> Muat Turun Profil</a>
      <a class="btn btn-ghost" href="<?= e(url('/')) ?>">Kembali ke Laman Utama</a>
    </div>
  </div>
</section>
<div class="mt-24"></div>
