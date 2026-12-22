<?php if (!$rows): ?><div class="box empty-state">Tiada profil ditugaskan kepada anda.</div><?php else: ?>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Pasukan</th><th>Sekolah</th><th>Kategori</th><th>Status penilaian</th><th class="num">Skor</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $s = $r['a_status']; ?>
    <tr>
      <td><b><?= e($r['team_name']) ?></b><div class="xs muted mono"><?= e($r['reference_no']) ?></div></td>
      <td><?= e($r['school_name']) ?></td>
      <td><?= e(category_label($r['category'])) ?></td>
      <td><span class="pill <?= ['final' => 'ok', 'stale' => 'bad', 'draft' => 'warn'][$s] ?? '' ?>"><?= e(['final' => 'Muktamad', 'stale' => 'Basi — profil dipinda', 'draft' => 'Draf'][$s] ?? 'Belum dimulakan') ?></span><?= $r['coi_has_conflict'] ? ' <span class="pill bad">Konflik</span>' : '' ?></td>
      <td class="num"><?= $r['total_score'] !== null ? e(number_format((float) $r['total_score'], 2)) : '—' ?></td>
      <td><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/penilaian/' . $r['public_id'])) ?>">Buka</a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
