<?php $pill = ['ok' => ['ok', 'OK'], 'warn' => ['warn', 'Perhatian'], 'bad' => ['bad', 'Masalah']]; ?>
<?php if ($result): ?>
  <div class="alert <?= $result['ok'] ? 'ok' : 'err' ?>" role="status">
    <?php if ($result['ok']): ?>
      <b>E-mel ujian berjaya dihantar</b> ke <?= e($result['to']) ?> (<?= (int) $result['ms'] ?> ms). Semak Peti Masuk dan folder Spam.
    <?php else: ?>
      <b>Penghantaran gagal</b> (<?= (int) $result['ms'] ?> ms): <?= e($result['error']) ?>
    <?php endif; ?>
  </div>
  <?php if ($result['log']): ?>
  <details class="box">
    <summary class="small"><b>Log respons pelayan SMTP</b> (kelayakan tidak direkodkan)</summary>
    <pre class="xs mono mt-8 log-pre"><?php foreach ($result['log'] as $l) echo e($l) . "\n"; ?></pre>
  </details>
  <?php endif; ?>
<?php endif; ?>

<div class="cols-2">
  <section class="box">
    <h2>Hantar E-mel Ujian</h2>
    <form method="post" action="<?= e(url('admin/uji-emel')) ?>" class="stack" data-once>
      <?= csrf_field() ?>
      <div class="field"><label for="to">Alamat e-mel penerima</label>
        <input class="input" id="to" name="to" type="email" maxlength="254" required value="<?= e($defaultTo) ?>" placeholder="contoh: nama@gmail.com"></div>
      <button class="btn btn-primary" type="submit"><?= icon('mail') ?> Hantar Ujian</button>
      <p class="xs muted">E-mel dihantar terus (tanpa baris gilir) menggunakan tetapan dalam <span class="mono">.env</span>. Uji ke Gmail dan semak <i>Show original</i> untuk keputusan SPF, DKIM dan DMARC.</p>
    </form>
  </section>

  <section class="box">
    <h2>Tetapan Semasa</h2>
    <div class="tbl-wrap"><table class="tbl"><tbody>
      <?php foreach ($checks as $c): ?>
        <tr><td><?= e($c['label']) ?></td><td><span class="pill <?= $pill[$c['state']][0] ?>"><?= $pill[$c['state']][1] ?></span></td><td class="xs"><?= e($c['note']) ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <p class="xs muted mt-8">Tetapan diubah dalam fail <span class="mono">hof_app/.env</span> (SMTP_HOST, SMTP_PORT, SMTP_ENCRYPTION, SMTP_USER, SMTP_PASS, MAIL_FROM_ADDRESS).</p>
  </section>
</div>

<div class="cols-2">
  <section class="box">
    <h2>Rekod DNS E-mel <?php if ($fromDomain): ?><span class="xs muted"><?= e($fromDomain) ?></span><?php endif; ?></h2>
    <?php if (!$dns): ?><p class="empty-state">Isi MAIL_FROM_ADDRESS untuk menyemak rekod DNS.</p><?php else: ?>
    <div class="tbl-wrap"><table class="tbl"><tbody>
      <?php foreach ($dns as [$k, $st, $note]): ?>
        <tr><td><b><?= e($k) ?></b></td><td><span class="pill <?= $pill[$st][0] ?>"><?= $pill[$st][1] ?></span></td><td class="xs mono"><?= e($note) ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <p class="xs muted mt-8">Rekod mel di Cloudflare mesti <b>DNS only (kelabu)</b>. Nilai SPF/DKIM boleh disalin dari cPanel → Email Deliverability.</p>
    <?php endif; ?>
  </section>

  <section class="box">
    <h2>Baris Gilir E-mel</h2>
    <div class="kpis">
      <div class="kpi"><div class="k">Menunggu</div><div class="v"><?= (int) ($queue['pending'] ?? 0) + (int) ($queue['sending'] ?? 0) ?></div></div>
      <div class="kpi"><div class="k">Dihantar (24 jam)</div><div class="v"><?= (int) ($queue['sent24'] ?? 0) ?></div></div>
      <div class="kpi"><div class="k">Gagal</div><div class="v"><?= (int) ($queue['failed'] ?? 0) ?></div></div>
    </div>
    <?php if ($failures): ?>
      <div class="tbl-wrap mt-16"><table class="tbl"><thead><tr><th>Masa</th><th>Jenis</th><th>Cubaan</th><th>Ralat terakhir</th></tr></thead><tbody>
        <?php foreach ($failures as $f): ?><tr><td class="xs"><?= e(fmt_my($f['created_at'], 'j M, g:i A')) ?></td><td class="xs"><?= e($f['template']) ?></td><td class="num"><?= (int) $f['attempts'] ?></td><td class="xs mono"><?= e($f['last_error'] ?? '—') ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
      <form method="post" action="<?= e(url('admin/uji-emel/cuba-semula')) ?>" class="mt-8"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Cuba semula e-mel yang gagal</button></form>
      <p class="xs muted mt-8">Kod OTP yang gagal tidak dihantar semula (sudah tamat tempoh) — Ketua Pasukan perlu meminta kod baharu.</p>
    <?php else: ?><p class="small muted mt-16">Tiada kegagalan penghantaran.</p><?php endif; ?>
  </section>
</div>
