<?php
use Hof\Core\Auth;
use Hof\Services\Options;
$qs = fn (array $over) => '?' . http_build_query(array_filter(array_merge($f, $over), fn ($v) => $v !== null && $v !== ''));
?>
<form class="box filters" method="get" action="<?= e(url('admin/profil')) ?>">
  <div class="field"><label for="q">Carian</label><input class="input" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Pasukan, sekolah, no. rujukan"></div>
  <div class="field"><label for="category">Kategori</label><select class="input" id="category" name="category"><option value="">Semua</option><?php foreach (Options::CATEGORIES as $k => $l): ?><option value="<?= e($k) ?>" <?= $f['category'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="type">Jenis</label><select class="input" id="type" name="type"><option value="">Semua</option><?php foreach (['SBP', 'MRSM'] as $t): ?><option <?= $f['type'] === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="state">Negeri</label><select class="input" id="state" name="state"><option value="">Semua</option><?php foreach ($states as $s): ?><option <?= $f['state'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="school">Sekolah</label><select class="input" id="school" name="school"><option value="">Semua</option><?php foreach ($schools as $s): ?><option value="<?= (int) $s['id'] ?>" <?= (string) $f['school'] === (string) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="status">Status</label><select class="input" id="status" name="status">
    <option value="active" <?= $f['status'] === 'active' ? 'selected' : '' ?>>Dikemukakan (aktif)</option>
    <?php foreach (Options::STATUS as $k => $l): ?><option value="<?= e($k) ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    <option value="all" <?= $f['status'] === 'all' ? 'selected' : '' ?>>Semua</option>
  </select></div>
  <div class="field"><label for="from">Dari</label><input class="input" type="date" id="from" name="from" value="<?= e($f['from']) ?>"></div>
  <div class="field"><label for="to">Hingga</label><input class="input" type="date" id="to" name="to" value="<?= e($f['to']) ?>"></div>
  <button class="btn btn-primary btn-sm" type="submit">Tapis</button>
</form>

<div class="row"><span class="small muted"><?= (int) $res['total'] ?> profil</span></div>
<div class="tbl-wrap">
  <table class="tbl">
    <thead><tr><th>No. rujukan</th><th>Pasukan</th><th>Sekolah</th><th>Kategori</th><th>Status</th><?php if ($emails): ?><th>Ketua (bertopeng)</th><?php endif; ?><th>Dikemukakan</th><th class="num">Penilaian</th></tr></thead>
    <tbody>
    <?php foreach ($res['rows'] as $r): ?>
      <tr>
        <td class="mono"><a href="<?= e(url('admin/profil/' . $r['public_id'])) ?>"><?= e($r['reference_no'] ?? 'Draf') ?></a></td>
        <td><a href="<?= e(url('admin/profil/' . $r['public_id'])) ?>"><b><?= e($r['team_name'] ?? '—') ?></b></a></td>
        <td><?= e($r['school_name'] ?? '—') ?><div class="xs muted"><?= e(trim(($r['school_type'] ?? '') . ' · ' . ($r['state'] ?? ''), ' ·')) ?></div></td>
        <td><?= e(category_label($r['category'])) ?></td>
        <td><span class="pill <?= ['submitted' => 'ok', 'amending' => 'warn', 'withdrawn' => 'bad'][$r['status']] ?? '' ?>"><?= e(Options::STATUS[$r['status']]) ?></span></td>
        <?php if ($emails): ?><td class="xs"><?= e($emails[$r['user_id']] ?? '—') ?></td><?php endif; ?>
        <td class="xs"><?= e(fmt_my($r['first_submitted_at'])) ?></td>
        <td class="num"><?= (int) $r['n_final'] ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$res['rows']): ?><tr><td colspan="8" class="empty-state">Tiada profil ditemui.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php if ($res['pages'] > 1): ?>
<nav class="pager" aria-label="Halaman">
  <?php if ($res['page'] > 1): ?><a class="btn btn-ghost btn-sm" href="<?= e($qs(['page' => $res['page'] - 1])) ?>">Sebelumnya</a><?php endif; ?>
  <span>Halaman <?= (int) $res['page'] ?> / <?= (int) $res['pages'] ?></span>
  <?php if ($res['page'] < $res['pages']): ?><a class="btn btn-ghost btn-sm" href="<?= e($qs(['page' => $res['page'] + 1])) ?>">Seterusnya</a><?php endif; ?>
</nav>
<?php endif; ?>
