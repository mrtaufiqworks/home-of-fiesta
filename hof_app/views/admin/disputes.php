<?php use Hof\Services\Options; ?>
<p class="small muted">Tuntutan bersaing bagi sekolah dan kategori yang sama. Identiti Ketua Pasukan sedia ada tidak didedahkan kepada pihak yang menuntut.</p>
<?php if (!$rows): ?><div class="box empty-state">Tiada pertikaian.</div><?php endif; ?>
<?php foreach ($rows as $r): ?>
<section class="box">
  <h2><?= e($r['school_name']) ?> · <?= e(category_label($r['category'])) ?> <span class="pill <?= $r['status'] === 'open' ? 'warn' : 'plain' ?>"><?= e(['open' => 'Terbuka', 'resolved' => 'Selesai', 'rejected' => 'Ditolak'][$r['status']]) ?></span></h2>
  <dl class="kv">
    <dt>Pemohon</dt><dd><a href="<?= e(url('admin/profil/' . $r['claimant_public'])) ?>"><?= e($r['claimant_team'] ?: 'Profil draf') ?></a></dd>
    <dt>Profil sedia ada</dt><dd><?php if ($r['holder_public']): ?><a href="<?= e(url('admin/profil/' . $r['holder_public'])) ?>">Lihat profil</a><?php else: ?>Tiada (slot kini kosong)<?php endif; ?></dd>
    <dt>Mesej</dt><dd><?= e($r['message']) ?></dd>
    <dt>Tarikh</dt><dd><?= e(fmt_my($r['created_at'])) ?></dd>
    <?php if ($r['status'] !== 'open'): ?><dt>Catatan</dt><dd><?= e($r['resolution_note']) ?></dd><?php endif; ?>
  </dl>
  <?php if ($r['status'] === 'open'): ?>
  <form method="post" action="<?= e(url('admin/pertikaian/' . (int) $r['id'])) ?>" class="inline-form mt-16">
    <?= csrf_field() ?>
    <select class="input" name="status" aria-label="Keputusan"><option value="resolved">Selesai</option><option value="rejected">Tolak</option></select>
    <input class="input" name="note" maxlength="500" placeholder="Catatan keputusan" required aria-label="Catatan">
    <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
  </form>
  <p class="xs muted mt-8">Untuk memindahkan slot, tarik balik profil sedia ada melalui halaman profil (memerlukan pengesahan semula).</p>
  <?php endif; ?>
</section>
<?php endforeach; ?>
