<form class="box filters" method="get" action="<?= e(url('admin/audit')) ?>">
  <div class="field"><label for="action">Tindakan bermula dengan</label><input class="input" id="action" name="action" value="<?= e($action) ?>" placeholder="contoh: profile."></div>
  <button class="btn btn-ghost btn-sm" type="submit">Tapis</button>
  <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/audit') . '?verify=1') ?>">Sahkan integriti rantaian</a>
</form>
<?php if ($broken !== null): ?>
  <div class="alert <?= $broken === 0 ? 'ok' : 'err' ?>"><?= $broken === 0 ? 'Rantaian log audit utuh.' : 'Rantaian terputus pada rekod #' . (int) $broken . ' — kemungkinan pengubahan.' ?></div>
<?php endif; ?>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Masa (MYT)</th><th>Pelaku</th><th>Tindakan</th><th>Sumber</th><th>Hasil</th><th>Konteks</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td class="xs"><?= e(fmt_my($r['occurred_at'], 'j M Y, g:i:s A')) ?></td>
      <td class="xs"><?= e($r['actor_kind']) ?><?= $r['display_name'] ? ': ' . e($r['display_name']) : ($r['actor_id'] ? ' #' . (int) $r['actor_id'] : '') ?></td>
      <td class="mono xs"><?= e($r['action']) ?></td>
      <td class="xs"><?= e(trim(($r['resource_type'] ?? '') . ' ' . ($r['resource_id'] ?? ''))) ?></td>
      <td><span class="pill <?= $r['outcome'] === 'success' ? 'ok' : 'bad' ?> plain"><?= e($r['outcome']) ?></span></td>
      <td class="xs mono"><?= e(mb_strimwidth((string) $r['context'], 0, 80, '…')) ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<nav class="pager"><?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="?page=<?= $page - 1 ?>&amp;action=<?= e(rawurlencode((string) $action)) ?>">Sebelumnya</a><?php endif; ?><span>Halaman <?= (int) $page ?></span><?php if (count($rows) === 50): ?><a class="btn btn-ghost btn-sm" href="?page=<?= $page + 1 ?>&amp;action=<?= e(rawurlencode((string) $action)) ?>">Seterusnya</a><?php endif; ?></nav>
