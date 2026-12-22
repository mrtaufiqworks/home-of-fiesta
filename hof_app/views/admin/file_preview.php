<?php use Hof\Core\Auth; $st = ['quarantine' => ['warn', 'Kuarantin'], 'released' => ['ok', 'Dilepaskan'], 'rejected' => ['bad', 'Ditolak']][$f['status']]; ?>
<div class="row">
  <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/profil/' . $f['profile_public'])) ?>">← <?= e($f['team_name'] ?: 'Profil') ?></a>
  <span class="spacer"></span>
  <a class="btn btn-primary btn-sm" href="<?= e(url('fail/' . $f['public_id'])) ?>?dl=1"><?= icon('download') ?> Muat Turun</a>
</div>
<section class="box">
  <h2><?= e($f['original_name']) ?> <span class="pill <?= $st[0] ?>"><?= $st[1] ?></span></h2>
  <p class="xs muted"><?= e($kind) ?> · <?= e(round($f['size_bytes'] / 1024)) ?> KB · <?= e($f['reference_no'] ?? 'Draf') ?> · dimuat naik <?= e(fmt_my($f['created_at'])) ?><?= $f['deleted_at'] ? ' · dipadam oleh Ketua Pasukan' : '' ?></p>
  <?php if ($f['status'] === 'quarantine'): ?><p class="xs muted">Fail belum disemak. Pratonton dipaparkan secara selamat dalam pelayar; muat turun hanya jika perlu.</p><?php endif; ?>
  <?php if ($isPdf): ?>
    <div class="pdf-bar row small"><span id="pdf-status">Memuatkan dokumen…</span><span class="spacer"></span>
      <button type="button" class="btn btn-ghost btn-sm" id="pdf-zoom-out" aria-label="Kecilkan">−</button>
      <button type="button" class="btn btn-ghost btn-sm" id="pdf-zoom-in" aria-label="Besarkan">+</button></div>
    <div id="pdf-pages" class="pdf-pages" data-src="<?= e(url('fail/' . $f['public_id'])) ?>" data-worker="<?= e(asset('vendor/pdfjs/pdf.worker.min.js')) ?>" data-lib="<?= e(asset('vendor/pdfjs/pdf.min.js')) ?>"></div>
  <?php else: ?>
    <div class="img-preview"><img src="<?= e(url('fail/' . $f['public_id'])) ?>" alt="<?= e($f['original_name']) ?>"></div>
  <?php endif; ?>
  <?php if (Auth::can('files.review') && !$f['deleted_at']): ?>
    <form method="post" action="<?= e(url('admin/fail/' . $f['public_id'] . '/semakan')) ?>" class="inline-form mt-16">
      <?= csrf_field() ?>
      <span class="small">Status semakan:</span>
      <select class="input" name="status" aria-label="Status fail"><?php foreach (['quarantine' => 'Kuarantin', 'released' => 'Lepaskan', 'rejected' => 'Tolak'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
      <button class="btn btn-ghost btn-sm" type="submit">Simpan</button>
    </form>
  <?php endif; ?>
</section>
