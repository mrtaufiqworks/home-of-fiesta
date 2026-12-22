<?php $roles = ['assessor' => 'Penilai', 'admin' => 'Pentadbir', 'super_admin' => 'Pentadbir Super']; ?>
<?php if ($temp): ?><div class="alert info">Kata laluan sementara bagi <b><?= e($temp['user']) ?></b>: <span class="mono"><?= e($temp['pw']) ?></span> — dipaparkan sekali sahaja. Serahkan melalui saluran selamat; pengguna wajib menukarnya dan mendaftar MFA.</div><?php endif; ?>
<section class="box">
  <h2>Tambah Pengguna</h2>
  <form method="post" action="<?= e(url('admin/pengguna')) ?>" class="inline-form">
    <?= csrf_field() ?><input type="hidden" name="action" value="create">
    <input class="input" name="display_name" maxlength="100" placeholder="Nama paparan" required aria-label="Nama paparan">
    <input class="input" name="username" maxlength="50" pattern="[a-z0-9._\-]{3,50}" placeholder="nama.pengguna" required aria-label="Nama pengguna">
    <select class="input" name="role" aria-label="Peranan"><?php foreach ($roles as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select>
    <button class="btn btn-primary btn-sm" type="submit">Cipta</button>
  </form>
</section>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Pengguna</th><th>Peranan</th><th>Status</th><th>MFA</th><th>Log masuk terakhir</th><th>Tindakan</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $u): ?>
  <tr>
    <td><b><?= e($u['display_name']) ?></b><div class="xs muted mono"><?= e($u['username']) ?></div></td>
    <td>
      <form method="post" action="<?= e(url('admin/pengguna')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
        <select class="input" name="role" aria-label="Peranan"><?php foreach ($roles as $k => $l): ?><option value="<?= $k ?>" <?= $u['role'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
        <button class="btn btn-ghost btn-sm" type="submit">Tukar</button></form>
    </td>
    <td><span class="pill <?= $u['status'] === 'active' ? 'ok' : 'bad' ?>"><?= $u['status'] === 'active' ? 'Aktif' : 'Dinyahaktif' ?></span><?= $u['must_change_password'] ? ' <span class="pill warn">Kata laluan sementara</span>' : '' ?></td>
    <td><?= $u['totp_enabled_at'] ? '<span class="pill ok">Aktif</span>' : '<span class="pill warn">Belum</span>' ?></td>
    <td class="xs"><?= e(fmt_my($u['last_login_at'])) ?></td>
    <td class="inline-form">
      <?php foreach ([($u['status'] === 'active' ? 'disable' : 'enable') => ($u['status'] === 'active' ? 'Nyahaktif' : 'Aktifkan'), 'reset_password' => 'Set semula kata laluan', 'reset_mfa' => 'Set semula MFA'] as $act => $lbl): ?>
        <form method="post" action="<?= e(url('admin/pengguna')) ?>" data-confirm="<?= e($lbl) ?> bagi <?= e($u['username']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="<?= $act ?>"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= e($lbl) ?></button></form>
      <?php endforeach; ?>
    </td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
