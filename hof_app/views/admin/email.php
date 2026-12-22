<?php use Hof\Services\Options; $o = $old + ['audience' => 'submitted', 'category' => '', 'selected' => [], 'subject' => '', 'heading' => '', 'message' => '', 'cta_label' => '', 'cta_url' => '']; ?>
<div class="cols-2">
  <section class="box">
    <h2>Karang E-mel</h2>
    <form method="post" action="<?= e(url('admin/emel/hantar')) ?>" id="email-form" class="stack" data-confirm="Hantar e-mel ini kepada semua penerima yang dipilih?">
      <?= csrf_field() ?>
      <div class="grid-2">
        <div class="field"><label for="audience">Penerima</label><select class="input" id="audience" name="audience"><?php foreach ($audiences as $k => $l): ?><option value="<?= e($k) ?>" <?= $o['audience'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="category">Kategori</label><select class="input" id="category" name="category"><option value="">Semua</option><?php foreach (Options::CATEGORIES as $k => $l): ?><option value="<?= $k ?>" <?= $o['category'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      </div>
      <details <?= $o['audience'] === 'selected' ? 'open' : '' ?>>
        <summary class="small"><b>Pilih pasukan tertentu</b> (bagi pilihan "Pasukan tertentu")</summary>
        <div class="chk-list mt-8">
          <?php foreach ($profiles as $p): ?><label class="choice"><input type="checkbox" name="selected[]" value="<?= e($p['public_id']) ?>" <?= in_array($p['public_id'], $o['selected'], true) ? 'checked' : '' ?>> <span><?= e($p['team_name'] ?: '(tiada nama)') ?> <span class="xs muted">· <?= e(category_label($p['category'])) ?> · <?= e(Options::STATUS[$p['status']]) ?></span></span></label><?php endforeach; ?>
          <?php if (!$profiles): ?><p class="muted small">Tiada profil.</p><?php endif; ?>
        </div>
      </details>
      <div class="field"><label for="subject">Subjek <span class="req">*</span></label><input class="input" id="subject" name="subject" maxlength="150" required value="<?= e($o['subject']) ?>"></div>
      <div class="field"><label for="heading">Tajuk dalam e-mel <span class="opt">Pilihan</span></label><input class="input" id="heading" name="heading" maxlength="150" value="<?= e($o['heading']) ?>"></div>
      <div class="field"><label for="message">Mesej <span class="req">*</span></label>
        <textarea class="input" id="message" name="message" rows="9" maxlength="5000" required><?= e($o['message']) ?></textarea>
        <span class="hint">Teks biasa. Baris kosong memisahkan perenggan. Salam pembuka dengan nama pasukan dan penutup ditambah secara automatik.</span></div>
      <div class="grid-2">
        <div class="field"><label for="cta_label">Label butang <span class="opt">Pilihan</span></label><input class="input" id="cta_label" name="cta_label" maxlength="40" value="<?= e($o['cta_label']) ?>" placeholder="Contoh: Lihat Profil"></div>
        <div class="field"><label for="cta_url">URL butang (https://)</label><input class="input" id="cta_url" name="cta_url" type="url" maxlength="500" value="<?= e($o['cta_url']) ?>"></div>
      </div>
      <label class="choice"><input type="checkbox" name="confirm" value="1"> <span>Saya telah menyemak pratonton dan senarai penerima.</span></label>
      <div class="row">
        <button class="btn btn-ghost" type="button" id="btn-preview" data-action="<?= e(url('admin/emel/pratonton')) ?>">Pratonton</button>
        <button class="btn btn-primary" type="submit"><?= icon('mail') ?> Hantar</button>
      </div>
      <p class="xs muted">Penghantaran memerlukan pengesahan semula (MFA) dan direkodkan dalam log audit. Setiap Ketua Pasukan menerima e-mel berasingan; alamat penerima lain tidak didedahkan.</p>
    </form>
  </section>
  <section class="box">
    <h2>Pratonton</h2>
    <iframe class="preview-frame" name="preview-frame" title="Pratonton e-mel" sandbox="allow-popups"></iframe>
  </section>
</div>

<section class="box">
  <h2>Sejarah Penghantaran <span class="spacer"></span>
    <form method="post" action="<?= e(url('admin/emel/proses')) ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Proses baris gilir sekarang</button></form></h2>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>Tarikh</th><th>Subjek</th><th>Penerima</th><th class="num">Dihantar</th><th class="num">Menunggu</th><th class="num">Gagal</th><th>Oleh</th></tr></thead>
    <tbody>
    <?php foreach ($campaigns as $c): ?>
      <tr><td class="xs"><?= e(fmt_my($c['created_at'])) ?></td><td class="wide"><?= e($c['subject']) ?></td><td class="xs"><?php [$aud, $cat] = explode(':', $c['audience']) + [1 => '']; ?><?= e(($audiences[$aud] ?? $aud) . ($cat && !ctype_digit($cat) ? ' · ' . category_label($cat) : '')) ?></td>
        <td class="num"><?= (int) $c['sent'] ?></td><td class="num"><?= (int) $c['pending'] ?></td><td class="num"><?= (int) $c['failed'] ? '<span class="pill bad">' . (int) $c['failed'] . '</span>' : 0 ?></td><td class="xs"><?= e($c['display_name']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$campaigns): ?><tr><td colspan="7" class="empty-state">Belum ada e-mel dihantar.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>
