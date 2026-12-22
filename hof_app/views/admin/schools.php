<div class="cols-2">
  <section class="box">
    <h2>Tambah Sekolah</h2>
    <form method="post" action="<?= e(url('admin/sekolah')) ?>" class="stack">
      <?= csrf_field() ?>
      <div class="field"><label for="sn">Nama sekolah</label><input class="input upper" id="sn" name="name" maxlength="150" required></div>
      <div class="grid-2">
        <div class="field"><label for="st">Jenis</label><select class="input" id="st" name="school_type"><option>SBP</option><option>MRSM</option></select></div>
        <div class="field"><label for="ss">Negeri</label><input class="input upper" id="ss" name="state" maxlength="40"></div>
      </div>
      <button class="btn btn-primary btn-sm" type="submit">Tambah</button>
    </form>
  </section>
  <section class="box">
    <h2>Import CSV</h2>
    <p class="small muted">Lajur: <span class="mono">nama,jenis,negeri</span> — jenis mestilah <span class="mono">SBP</span> atau <span class="mono">MRSM</span>. Nama sedia ada akan dilangkau (tiada pendua).</p>
    <form method="post" action="<?= e(url('admin/sekolah/import')) ?>" enctype="multipart/form-data" class="stack">
      <?= csrf_field() ?>
      <input class="input" type="file" name="csv" accept=".csv,text/csv" required aria-label="Fail CSV">
      <button class="btn btn-ghost btn-sm" type="submit">Import</button>
    </form>
  </section>
</div>
<form class="box filters" method="get" action="<?= e(url('admin/sekolah')) ?>">
  <div class="field"><label for="q">Carian</label><input class="input" id="q" name="q" value="<?= e($q) ?>"></div>
  <button class="btn btn-ghost btn-sm" type="submit">Cari</button>
  <span class="small muted"><?= (int) $total ?> sekolah</span>
</form>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Nama</th><th>Jenis</th><th>Negeri</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $s): ?>
    <tr><td><?= e($s['name']) ?></td><td><?= e($s['school_type']) ?></td><td><?= e($s['state'] ?? '—') ?></td>
      <td><span class="pill <?= $s['is_active'] ? 'ok' : 'bad' ?>"><?= $s['is_active'] ? 'Aktif' : 'Tidak aktif' ?></span></td>
      <td><form method="post" action="<?= e(url('admin/sekolah')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="toggle" value="1"><button class="btn btn-ghost btn-sm" type="submit"><?= $s['is_active'] ? 'Nyahaktif' : 'Aktifkan' ?></button></form></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="5" class="empty-state">Tiada sekolah. Tambah atau import senarai sekolah SBP dan MRSM.</td></tr><?php endif; ?>
  </tbody>
</table></div>
