<?php use Hof\Core\Auth; use Hof\Services\Options; ?>
<div class="row">
  <?php foreach (Options::CATEGORIES as $k => $l): ?><a class="btn btn-sm <?= $cat === $k ? 'btn-primary' : 'btn-ghost' ?>" href="<?= e(url('admin/kedudukan') . '?kategori=' . $k) ?>"><?= e($l) ?></a><?php endforeach; ?>
  <span class="spacer"></span>
  <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/laporan/penilaian.pdf') . '?kategori=' . $cat) ?>"><?= icon('download') ?> PDF Ringkasan</a>
  <?php if (Auth::can('ranking.approve')): ?>
    <form method="post" action="<?= e(url('admin/kedudukan/lulus')) ?>" data-confirm="Luluskan semua keputusan bagi <?= e(Options::CATEGORIES[$cat]) ?>? Tiada pemberitahuan akan dihantar.">
      <?= csrf_field() ?><input type="hidden" name="category" value="<?= e($cat) ?>"><button class="btn btn-accent btn-sm" type="submit">Kelulusan Akhir</button>
    </form>
  <?php endif; ?>
</div>
<div class="alert info small">SULIT — kegunaan dalaman sahaja. Skor = purata penilaian muktamad tanpa konflik. Pemecah seri: kesiapsiagaan → komitmen → keaktifan → pengemukaan terawal. Sistem tidak menghantar jemputan atau pemberitahuan kedudukan secara automatik.</div>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>#</th><th>Pasukan</th><th>Sekolah</th><th class="num">Skor</th><th class="num">Bil. penilaian</th><th>Keputusan</th><?php if (Auth::can('ranking.manage')): ?><th>Kemas kini</th><?php endif; ?></tr></thead>
  <tbody>
  <?php foreach ($rows as $i => $r): ?>
    <tr>
      <td><?= $i + 1 ?></td>
      <td><a href="<?= e(url('admin/profil/' . $r['public_id'])) ?>"><b><?= e($r['team_name']) ?></b></a><div class="xs muted mono"><?= e($r['reference_no']) ?></div></td>
      <td><?= e($r['school_name']) ?><div class="xs muted"><?= e($r['school_type'] . ' · ' . $r['state']) ?></div></td>
      <td class="num"><b><?= $r['score'] !== null ? e(number_format($r['score'], 2)) : '—' ?></b></td>
      <td class="num"><?= (int) $r['n_final'] ?><?= (int) $r['n_stale'] ? ' <span class="pill bad">' . (int) $r['n_stale'] . ' basi</span>' : '' ?></td>
      <td><span class="pill <?= ['shortlisted' => 'ok', 'reserve' => 'warn', 'not_selected' => 'bad'][$r['decision']] ?? '' ?>"><?= e($r['decision_label']) ?><?= $r['decision'] === 'reserve' && $r['reserve_rank'] ? ' #' . (int) $r['reserve_rank'] : '' ?></span>
        <?= $r['approved_at'] ? '<div class="xs muted">Diluluskan ' . e(fmt_my($r['approved_at'], 'j M')) . '</div>' : '' ?>
        <?php if (!empty($notes[$r['id']])): ?><div class="xs muted"><?= e($notes[$r['id']]) ?></div><?php endif; ?></td>
      <?php if (Auth::can('ranking.manage')): ?>
      <td>
        <form method="post" action="<?= e(url('admin/kedudukan/' . $r['public_id'])) ?>" class="inline-form">
          <?= csrf_field() ?>
          <select class="input" name="decision" aria-label="Keputusan"><?php foreach (['pending' => 'Belum', 'shortlisted' => 'Senarai pendek', 'reserve' => 'Simpanan', 'not_selected' => 'Tidak dipilih'] as $k => $l): ?><option value="<?= $k ?>" <?= $r['decision'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
          <input class="input" name="reserve_rank" type="number" min="1" max="99" placeholder="No. simpanan" value="<?= e($r['reserve_rank']) ?>" aria-label="Kedudukan simpanan">
          <input class="input" name="note" maxlength="1000" placeholder="Nota keputusan" value="<?= e($notes[$r['id']] ?? '') ?>" aria-label="Nota keputusan">
          <button class="btn btn-ghost btn-sm" type="submit">Simpan</button>
        </form>
      </td>
      <?php endif; ?>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="empty-state">Tiada profil dikemukakan bagi kategori ini.</td></tr><?php endif; ?>
  </tbody>
</table></div>
