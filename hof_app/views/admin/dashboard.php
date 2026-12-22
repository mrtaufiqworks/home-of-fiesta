<?php
use Hof\Services\Options;
$st = ['before' => ['Belum dibuka', 'warn'], 'open' => ['Dibuka', 'ok'], 'closed' => ['Ditutup', 'bad']][$state];
$maxType = max([1, ...array_column($byType, 'n')]);
$maxState = max([1, ...array_column($byState, 'n')]);
$maxTrend = max([1, ...array_column($trend, 'n')]);
?>
<div class="row">
  <span class="pill <?= e($st[1]) ?>">Tempoh: <?= e($st[0]) ?></span>
  <span class="xs muted"><?= e(fmt_my($openAt)) ?> → <?= e(fmt_my($closeAt)) ?></span>
</div>
<div class="kpis">
  <div class="kpi"><div class="k">Profil dikemukakan</div><div class="v"><?= (int) $stats['submitted'] ?></div><div class="s"><?= (int) $stats['amending'] ?> dalam pindaan</div></div>
  <div class="kpi"><div class="k">Draf</div><div class="v"><?= (int) $stats['drafts'] ?></div></div>
  <div class="kpi"><div class="k">ASF 06</div><div class="v"><?= (int) $stats['asf06'] ?></div></div>
  <div class="kpi"><div class="k">ASF 07</div><div class="v"><?= (int) $stats['asf07'] ?></div></div>
  <div class="kpi"><div class="k">Penilaian selesai</div><div class="v"><?= (int) $stats['assessed'] ?></div></div>
  <div class="kpi"><div class="k">Belum dinilai</div><div class="v"><?= (int) $stats['pending'] ?></div></div>
  <div class="kpi"><div class="k">Fail kuarantin</div><div class="v"><?= (int) $quarantine ?></div></div>
  <?php if ($mailFailed !== null): ?><div class="kpi"><div class="k">E-mel gagal</div><div class="v"><?= (int) $mailFailed ?></div></div><?php endif; ?>
</div>

<?php if ($myAssess && (int) $myAssess['total'] > 0): ?>
<div class="box row"><b>Tugasan penilaian saya:</b> <?= (int) $myAssess['done'] ?> / <?= (int) $myAssess['total'] ?> selesai <span class="spacer"></span><a class="btn btn-primary btn-sm" href="<?= e(url('admin/penilaian')) ?>">Buka</a></div>
<?php endif; ?>

<div class="cols-2">
  <section class="box">
    <h2>Trend Pengemukaan (14 hari)</h2>
    <?php if (!$stats['submitted']): ?><p class="empty-state">Belum ada profil dikemukakan.</p><?php else: ?>
    <div class="spark" role="img" aria-label="Graf bilangan pengemukaan harian">
      <?php foreach ($trend as $t): ?><span data-h="<?= round($t['n'] / $maxTrend * 100) ?>" title="<?= e($t['d'] . ': ' . $t['n']) ?>"></span><?php endforeach; ?>
    </div>
    <div class="row xs muted mt-8"><span><?= e(fmt_my($trend[0]['d'] . ' 00:00:00', 'j M')) ?></span><span class="spacer"></span><span>Hari ini</span></div>
    <?php endif; ?>
  </section>
  <section class="box">
    <h2>SBP / MRSM</h2>
    <div class="bars">
      <?php foreach ($byType as $r): ?>
        <div class="bar-row"><span><?= e($r['k']) ?></span><span class="track"><i class="fill" data-w="<?= round($r['n'] / $maxType * 100) ?>"></i></span><span class="n"><?= (int) $r['n'] ?></span></div>
      <?php endforeach; ?>
      <?php if (!$byType): ?><p class="empty-state">Tiada data.</p><?php endif; ?>
    </div>
  </section>
  <section class="box">
    <h2>Taburan Negeri</h2>
    <div class="bars">
      <?php foreach ($byState as $r): ?>
        <div class="bar-row"><span><?= e($r['k']) ?></span><span class="track"><i class="fill" data-w="<?= round($r['n'] / $maxState * 100) ?>"></i></span><span class="n"><?= (int) $r['n'] ?></span></div>
      <?php endforeach; ?>
      <?php if (!$byState): ?><p class="empty-state">Tiada data.</p><?php endif; ?>
    </div>
  </section>
  <section class="box">
    <h2>Status Pengesahan Bukti</h2>
    <div class="bars">
      <?php $maxE = max([1, ...array_values($evidence)]); foreach (Options::VERIFY as $k => $l): $n = (int) ($evidence[$k] ?? 0); ?>
        <div class="bar-row"><span><?= e($l) ?></span><span class="track"><i class="fill" data-w="<?= round($n / $maxE * 100) ?>"></i></span><span class="n"><?= $n ?></span></div>
      <?php endforeach; ?>
    </div>
  </section>
</div>
