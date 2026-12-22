<?php use Hof\Controllers\Admin\MailLogController as M; [$sl, $sc] = M::STATUS_LABELS[$r['status']]; ?>
<div class="row"><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/log-emel')) ?>">← Log E-mel</a></div>
<div class="cols-3">
  <section class="box">
    <h2>Kandungan</h2>
    <?php if ($hasContent): ?>
      <iframe class="preview-frame" src="<?= e(url('admin/log-emel/' . (int) $r['id'] . '/kandungan')) ?>" title="Kandungan e-mel" sandbox="allow-popups"></iframe>
    <?php elseif ($r['template'] === 'otp'): ?>
      <p class="empty-state">Kandungan e-mel kod pengesahan (OTP) tidak dipaparkan bagi melindungi keselamatan akaun.</p>
    <?php else: ?>
      <p class="empty-state">Kandungan telah dipadam mengikut polisi simpanan data (30 hari selepas dihantar).</p>
    <?php endif; ?>
  </section>
  <aside class="box">
    <h2>Butiran <span class="pill <?= $sc ?>"><?= e($sl) ?></span></h2>
    <dl class="kv">
      <dt>Subjek</dt><dd><?= e($r['subject']) ?></dd>
      <dt>Penerima</dt><dd><?= e($to) ?></dd>
      <dt>Jenis</dt><dd><?= e(M::TEMPLATE_LABELS[$r['template']] ?? $r['template']) ?></dd>
      <dt>Pasukan</dt><dd><?php if ($r['profile_public']): ?><a href="<?= e(url('admin/profil/' . $r['profile_public'])) ?>"><?= e($r['team_name'] ?: '—') ?></a> <span class="mono xs"><?= e($r['reference_no']) ?></span><?php else: ?>—<?php endif; ?></dd>
      <?php if ($campaign): ?><dt>Kempen</dt><dd><?= e($campaign['subject']) ?> · <?= e($campaign['display_name']) ?></dd><?php endif; ?>
      <dt>Dicipta</dt><dd><?= e(fmt_my($r['created_at'], 'j M Y, g:i:s A')) ?></dd>
      <dt>Dihantar</dt><dd><?= e(fmt_my($r['sent_at'], 'j M Y, g:i:s A')) ?></dd>
      <dt>Cubaan</dt><dd><?= (int) $r['attempts'] ?></dd>
      <?php if ($r['last_error']): ?><dt>Ralat terakhir</dt><dd class="mono xs"><?= e($r['last_error']) ?></dd><?php endif; ?>
    </dl>
    <?php if ($r['template'] !== 'otp' && $hasContent): ?>
    <form method="post" action="<?= e(url('admin/log-emel/' . (int) $r['id'] . '/hantar-semula')) ?>" class="mt-16" data-confirm="Hantar semula e-mel ini kepada penerima yang sama?">
      <?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('mail') ?> Hantar Semula</button>
    </form>
    <?php endif; ?>
  </aside>
</div>
