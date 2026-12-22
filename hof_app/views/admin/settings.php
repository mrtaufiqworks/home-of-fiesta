<form method="post" action="<?= e(url('admin/tetapan')) ?>" class="box stack">
  <?= csrf_field() ?>
  <h2>Tempoh Pengemukaan</h2>
  <p class="xs muted">Masa dalam waktu Malaysia (MYT, UTC+8). Disimpan dalam UTC. Perubahan memerlukan pengesahan semula dan direkodkan.</p>
  <div class="grid-2">
    <div class="field"><label for="open_at">Tarikh &amp; masa dibuka</label><input class="input" type="datetime-local" id="open_at" name="open_at" value="<?= e($open) ?>" required></div>
    <div class="field"><label for="close_at">Tarikh &amp; masa ditutup</label><input class="input" type="datetime-local" id="close_at" name="close_at" value="<?= e($close) ?>" required></div>
  </div>
  <h2 class="mt-16">Paparan Awam</h2>
  <div class="grid-2">
    <div class="field"><label for="td">Tarikh kejohanan (soalan D03)</label><input class="input" id="td" name="tournament_dates" maxlength="80" value="<?= e($s['tournament_dates'] ?? '') ?>"></div>
    <div class="field"><label for="ce">E-mel hubungan</label><input class="input" id="ce" name="contact_email" type="email" maxlength="190" value="<?= e($s['contact_email'] ?? '') ?>"></div>
    <div class="field"><label for="cp">Telefon hubungan</label><input class="input" id="cp" name="contact_phone" maxlength="20" value="<?= e($s['contact_phone'] ?? '') ?>"></div>
    <div class="field"><label for="dr">Padam draf terbiar selepas (hari)</label><input class="input" id="dr" name="draft_retention_days" type="number" min="7" max="365" value="<?= e($s['draft_retention_days'] ?? '30') ?>"></div>
  </div>
  <div><button class="btn btn-primary" type="submit">Simpan Tetapan</button></div>
  <p class="xs muted">Lanjutan bagi pasukan tertentu boleh diberikan melalui halaman profil pasukan.</p>
</form>
