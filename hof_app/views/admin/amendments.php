<?php
/** @var array $rows @var string $status @var array $counts */
use Hof\Services\AmendmentService as AmS;
use Hof\Services\CorrectionService as CoS;
?>
<div class="kpis">
  <?php foreach (AmS::STATUS as $k => [$c, $l]): ?>
    <a class="kpi kpi-link<?= $status === $k ? ' kpi-on' : '' ?>" href="<?= e(url('admin/pindaan') . '?status=' . $k) ?>"><div class="k"><?= e($l) ?></div><div class="v"><?= (int) ($counts[$k] ?? 0) ?></div></a>
  <?php endforeach; ?>
</div>
<div class="row">
  <span class="small muted"><?= count($rows) ?> permohonan<?= $status !== '' ? ' · ' . e(AmS::STATUS[$status][1]) : '' ?></span>
  <span class="spacer"></span>
  <?php if ($status !== ''): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/pindaan') . '?status=semua') ?>">Papar semua</a><?php endif; ?>
</div>
<?php if (!$rows): ?>
  <div class="box center"><p class="muted m0"><?= $status === 'pending' ? 'Tiada permohonan pindaan yang menunggu keputusan.' : 'Tiada permohonan.' ?></p></div>
<?php else: ?>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Dihantar</th><th>Pasukan</th><th>Bahagian dimohon</th><th>Sebab</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): [$pc, $pl] = AmS::STATUS[$r['status']]; ?>
    <tr>
      <td class="xs"><?= e(fmt_my($r['created_at'], 'j M, g:i A')) ?></td>
      <td><a href="<?= e(url('admin/profil/' . $r['profile_public'])) ?>"><b><?= e($r['team_name'] ?: '—') ?></b></a><div class="xs muted"><?= e($r['school_name'] ?? '') ?></div><div class="xs mono muted"><?= e($r['reference_no']) ?></div></td>
      <td class="small"><?= e(implode(', ', CoS::labels($r['field_list']))) ?></td>
      <td class="wide small"><?= e(mb_strimwidth($r['reason'], 0, 140, '…')) ?></td>
      <td><span class="pill <?= $pc ?>"><?= e($pl) ?></span><?php if ($r['decided_at']): ?><div class="xs muted"><?= e(fmt_my($r['decided_at'], 'j M, g:i A')) ?></div><?php endif; ?></td>
      <td><a class="btn <?= $r['status'] === 'pending' ? 'btn-primary' : 'btn-ghost' ?> btn-sm" href="<?= e(url('admin/pindaan/' . $r['public_id'])) ?>"><?= $r['status'] === 'pending' ? 'Semak' : 'Lihat' ?></a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
