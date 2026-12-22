<div class="card">
  <h1>Kod Pemulihan</h1>
  <p class="muted small">Simpan kod ini di tempat yang selamat. Setiap kod hanya boleh digunakan sekali. Kod ini <b>tidak akan dipaparkan semula</b>.</p>
  <div class="codes mt-16"><?php foreach ($codes as $c): ?><span><?= e($c) ?></span><?php endforeach; ?></div>
  <a class="btn btn-primary btn-block mt-24" href="<?= e(url($next)) ?>">Saya telah menyimpan kod ini</a>
</div>
