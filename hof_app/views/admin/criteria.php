<form method="post" action="<?= e(url('admin/kriteria')) ?>" class="stack">
  <?= csrf_field() ?>
  <div class="row"><span class="small">Jumlah wajaran aktif:</span> <span id="weight-total" class="pill">—</span><span class="spacer"></span><button class="btn btn-primary btn-sm" type="submit">Simpan</button></div>
  <p class="xs muted">Jangan beri skor lebih tinggi semata-mata kerana pasukan mempunyai dana atau penajaan. Perancangan kewangan dinilai di bawah kesiapsiagaan.</p>
  <?php foreach ($criteria as $c): ?>
  <section class="box">
    <div class="grid-2">
      <div class="field"><label for="n<?= (int) $c['id'] ?>">Nama kriteria</label><input class="input" id="n<?= (int) $c['id'] ?>" name="name_<?= (int) $c['id'] ?>" maxlength="100" value="<?= e($c['name']) ?>"></div>
      <div class="field"><label for="w<?= (int) $c['id'] ?>">Wajaran (%)</label><input class="input" id="w<?= (int) $c['id'] ?>" name="weight_<?= (int) $c['id'] ?>" type="number" step="0.01" min="0" max="100" value="<?= e($c['weight']) ?>" <?= $c['is_active'] ? 'data-weight' : '' ?>></div>
      <div class="field full"><label for="r<?= (int) $c['id'] ?>">Rubrik</label><textarea class="input" id="r<?= (int) $c['id'] ?>" name="rubric_<?= (int) $c['id'] ?>" rows="5" maxlength="2000"><?= e($c['rubric']) ?></textarea></div>
      <label class="choice"><input type="checkbox" name="active_<?= (int) $c['id'] ?>" value="1" <?= $c['is_active'] ? 'checked' : '' ?>> <span>Aktif</span></label>
    </div>
  </section>
  <?php endforeach; ?>
</form>
