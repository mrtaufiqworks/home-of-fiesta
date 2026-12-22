<?php
/** @var ?string $heading @var ?string $team_name @var string $message @var ?string $cta_label @var ?string $cta_url */
$paras = array_filter(array_map('trim', preg_split("/\n\s*\n/", (string) $message)), 'strlen');
?>
<?php if (!empty($heading)): ?>
<h1 style="margin:0 0 14px;font-size:22px;line-height:28px;font-weight:800;color:#0B1533;"><?= e($heading) ?></h1>
<?php endif; ?>
<p style="margin:0 0 14px;color:#0B1533;">Salam sejahtera<?= !empty($team_name) ? ' Ketua Pasukan <strong>' . e($team_name) . '</strong>' : '' ?>,</p>
<?php foreach ($paras as $p): ?>
<p style="margin:0 0 14px;color:#3A4560;"><?= nl2br(e($p)) ?></p>
<?php endforeach; ?>
<?php if (!empty($cta_label) && !empty($cta_url)): ?>
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:22px 0 8px;">
  <tr><td style="background:#0A3AA8;border-radius:10px;">
    <a href="<?= e($cta_url) ?>" style="display:inline-block;padding:13px 26px;font-size:14px;font-weight:700;color:#FFFFFF;text-decoration:none;"><?= e($cta_label) ?></a>
  </td></tr>
</table>
<?php endif; ?>
<p style="margin:22px 0 0;color:#0B1533;">Sekian, terima kasih.<br><strong>Urus Setia ALL STARS FIESTA</strong></p>
