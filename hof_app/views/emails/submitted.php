<?php /** @var string $team_name @var string $category @var string $reference @var string $submitted_at @var string $url @var bool $amended */ ?>
<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td style="background:#E4F6EC;color:#0F8A4B;border-radius:999px;padding:5px 12px;font-size:12px;font-weight:700;">&#10003; <?= !empty($amended) ? 'Pindaan Diterima' : 'Berjaya Dikemukakan' ?></td></tr></table>
<h1 style="margin:14px 0 6px;font-size:22px;line-height:28px;font-weight:800;color:#0B1533;"><?= !empty($amended) ? 'Pindaan Profil Berjaya Dikemukakan' : 'Profil Berjaya Dikemukakan' ?></h1>
<p style="margin:0 0 20px;color:#3A4560;">Terima kasih atas kerjasama anda. Profil pasukan telah berjaya dikemukakan bagi tujuan penilaian dan perancangan ASF2027.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #E2E6EF;border-radius:12px;">
  <?php foreach ([['Nama pasukan', $team_name], ['Kategori', $category], ['No. rujukan', $reference], ['Tarikh', $submitted_at]] as $i => [$k, $v]): ?>
  <tr>
    <td style="padding:12px 16px;<?= $i ? 'border-top:1px solid #E2E6EF;' : '' ?>font-size:13px;color:#6B7690;width:40%;"><?= e($k) ?></td>
    <td style="padding:12px 16px;<?= $i ? 'border-top:1px solid #E2E6EF;' : '' ?>font-size:14px;font-weight:700;color:#0B1533;<?= $k === 'No. rujukan' ? 'font-family:\'Courier New\',monospace;letter-spacing:1px;' : '' ?>"><?= e($v) ?></td>
  </tr>
  <?php endforeach; ?>
</table>
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:24px 0 6px;">
  <tr><td style="background:#0A3AA8;border-radius:10px;">
    <a href="<?= e($url) ?>" style="display:inline-block;padding:13px 26px;font-size:14px;font-weight:700;color:#FFFFFF;text-decoration:none;">Lihat Profil</a>
  </td></tr>
</table>
<p style="margin:18px 0 0;padding:12px 14px;background:#FFF8E1;border-left:4px solid #FFC72C;border-radius:6px;font-size:13px;line-height:19px;color:#5A4A12;">
  Pengemukaan profil pasukan bukan suatu pengesahan penyertaan dalam ASF2027.
</p>
