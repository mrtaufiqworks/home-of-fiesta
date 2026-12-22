<?php use Hof\Core\Auth; use Hof\Services\Options; ?>
<div class="cols-2">
  <section class="box">
    <h2>Eksport Profil</h2>
    <form method="post" action="<?= e(url('admin/laporan/eksport')) ?>" class="stack">
      <?= csrf_field() ?>
      <div class="field"><label for="ex-cat">Kategori</label><select class="input" id="ex-cat" name="category"><option value="">Semua</option><?php foreach (Options::CATEGORIES as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="ex-fmt">Format</label><select class="input" id="ex-fmt" name="format"><option value="xlsx">Excel (.xlsx)</option><option value="csv">CSV</option></select></div>
      <?php if (Auth::can('ranking.view')): ?><label class="choice"><input type="checkbox" name="scores" value="1"> <span>Sertakan skor &amp; keputusan dalaman (SULIT)</span></label><?php endif; ?>
      <?php if ($canPii): ?><label class="choice"><input type="checkbox" name="pii" value="1"> <span>Sertakan maklumat peribadi Ketua Pasukan (memerlukan pengesahan semula)</span></label><?php endif; ?>
      <button class="btn btn-primary" type="submit"><?= icon('download') ?> Muat Turun</button>
      <p class="xs muted">Setiap eksport direkodkan dalam log audit. Nilai teks dilindungi daripada suntikan formula.</p>
    </form>
  </section>
  <section class="box">
    <h2>Statistik Kategori</h2>
    <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Kategori</th><th>Jenis</th><th class="num">Profil</th></tr></thead><tbody>
      <?php foreach ($stats as $s): ?><tr><td><?= e(category_label($s['category'])) ?></td><td><?= e($s['school_type'] ?? '—') ?></td><td class="num"><?= (int) $s['n'] ?></td></tr><?php endforeach; ?>
      <?php if (!$stats): ?><tr><td colspan="3" class="empty-state">Tiada data.</td></tr><?php endif; ?>
    </tbody></table></div>
    <?php if (Auth::can('ranking.view')): ?>
      <h2 class="mt-24">Ringkasan Penilaian (PDF)</h2>
      <div class="row"><?php foreach (Options::CATEGORIES as $k => $l): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/laporan/penilaian.pdf') . '?kategori=' . $k) ?>"><?= icon('download') ?> <?= e($l) ?></a><?php endforeach; ?></div>
    <?php endif; ?>
  </section>
</div>
