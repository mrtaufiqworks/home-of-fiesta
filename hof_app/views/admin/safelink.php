<section class="box">
  <h2>Anda akan membuka pautan luar</h2>
  <p class="small">Pautan ini dikemukakan oleh Ketua Pasukan dan <b>tidak disahkan</b> oleh sistem. Ia akan dibuka dalam tab baharu tanpa menghantar maklumat rujukan.</p>
  <p class="mono small"><?= e($u) ?></p>
  <p class="small">Domain: <b><?= e($host) ?></b></p>
  <div class="row mt-16">
    <a class="btn btn-primary btn-sm" href="<?= e($u) ?>" target="_blank" rel="noopener noreferrer nofollow" referrerpolicy="no-referrer">Buka Pautan</a>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/profil')) ?>">Kembali</a>
  </div>
</section>
