<?php use Hof\Controllers\Admin\MailLogController as M;
$qs = fn (array $o) => '?' . http_build_query(array_filter(array_merge($f, $o), fn ($v) => $v !== null && $v !== '')); ?>
<div class="kpis">
  <?php foreach (M::STATUS_LABELS as $k => [$l, $c]): ?>
    <a class="kpi kpi-link" href="<?= e(url('admin/log-emel') . '?status=' . $k) ?>"><div class="k"><?= e($l) ?></div><div class="v"><?= (int) ($summary[$k] ?? 0) ?></div></a>
  <?php endforeach; ?>
</div>
<form class="box filters" method="get" action="<?= e(url('admin/log-emel')) ?>">
  <div class="field"><label for="q">Carian</label><input class="input" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Subjek, pasukan, no. rujukan"></div>
  <div class="field"><label for="status">Status</label><select class="input" id="status" name="status"><option value="">Semua</option><?php foreach (M::STATUS_LABELS as $k => [$l]): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="template">Jenis</label><select class="input" id="template" name="template"><option value="">Semua</option><?php foreach (M::TEMPLATE_LABELS as $k => $l): ?><option value="<?= $k ?>" <?= $f['template'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="from">Dari</label><input class="input" type="date" id="from" name="from" value="<?= e($f['from']) ?>"></div>
  <div class="field"><label for="to">Hingga</label><input class="input" type="date" id="to" name="to" value="<?= e($f['to']) ?>"></div>
  <button class="btn btn-primary btn-sm" type="submit">Tapis</button>
</form>
<div class="row"><span class="small muted"><?= (int) $total ?> e-mel</span></div>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Masa</th><th>Penerima</th><th>Subjek</th><th>Jenis</th><th>Pasukan</th><th>Status</th><th class="num">Cubaan</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): [$sl, $sc] = M::STATUS_LABELS[$r['status']]; ?>
    <tr>
      <td class="xs"><?= e(fmt_my($r['created_at'], 'j M, g:i A')) ?></td>
      <td class="xs"><?= e($r['to']) ?></td>
      <td class="wide"><a href="<?= e(url('admin/log-emel/' . (int) $r['id'])) ?>"><?= e($r['subject']) ?></a></td>
      <td class="xs"><?= e(M::TEMPLATE_LABELS[$r['template']] ?? $r['template']) ?></td>
      <td class="xs"><?= e($r['team_name'] ?? '—') ?><?= $r['reference_no'] ? '<div class="mono muted">' . e($r['reference_no']) . '</div>' : '' ?></td>
      <td><span class="pill <?= $sc ?>"><?= e($sl) ?></span><?php if ($r['status'] === 'failed' && $r['last_error']): ?><div class="xs muted mono"><?= e(mb_strimwidth($r['last_error'], 0, 60, '…')) ?></div><?php endif; ?></td>
      <td class="num"><?= (int) $r['attempts'] ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="empty-state">Tiada e-mel ditemui.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php if ($pages > 1): ?>
<nav class="pager"><?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= e($qs(['page' => $page - 1])) ?>">Sebelumnya</a><?php endif; ?><span>Halaman <?= (int) $page ?> / <?= (int) $pages ?></span><?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= e($qs(['page' => $page + 1])) ?>">Seterusnya</a><?php endif; ?></nav>
<?php endif; ?>
<p class="xs muted">Kod OTP tidak pernah dipaparkan. Kandungan e-mel dipadam secara automatik 30 hari selepas dihantar (maklumat penghantaran dikekalkan).</p>
