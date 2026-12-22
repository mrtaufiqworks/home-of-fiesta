<div class="cols-2">
  <section class="box">
    <h2>Diagnostik Konfigurasi</h2>
    <dl class="kv"><?php foreach ($diag as $k => $v): ?><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd><?php endforeach; ?></dl>
  </section>
  <section class="box">
    <h2>Ringkasan 7 Hari</h2>
    <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Peristiwa</th><th>Tahap</th><th class="num">Bil.</th></tr></thead><tbody>
      <?php foreach ($summary as $s): ?><tr><td class="mono xs"><?= e($s['event_type']) ?></td><td><?= e($s['severity']) ?></td><td class="num"><?= (int) $s['n'] ?></td></tr><?php endforeach; ?>
      <?php if (!$summary): ?><tr><td colspan="3" class="empty-state">Tiada peristiwa.</td></tr><?php endif; ?>
    </tbody></table></div>
  </section>
</div>
<section class="box">
  <h2>Peristiwa Keselamatan Terkini</h2>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Masa</th><th>Peristiwa</th><th>Tahap</th><th>Laluan</th><th>Butiran</th></tr></thead><tbody>
    <?php foreach ($events as $ev): ?><tr><td class="xs"><?= e(fmt_my($ev['occurred_at'], 'j M, g:i:s A')) ?></td><td class="mono xs"><?= e($ev['event_type']) ?></td><td><span class="pill <?= in_array($ev['severity'], ['high', 'critical'], true) ? 'bad' : ($ev['severity'] === 'medium' ? 'warn' : '') ?> plain"><?= e($ev['severity']) ?></span></td><td class="xs mono"><?= e($ev['path']) ?></td><td class="xs mono"><?= e(mb_strimwidth((string) $ev['detail'], 0, 80, '…')) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
