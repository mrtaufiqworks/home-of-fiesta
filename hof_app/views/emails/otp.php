<?php /** @var string $code @var int $minutes @var string $purpose */ ?>
<h1 style="margin:0 0 6px;font-size:22px;line-height:28px;font-weight:800;color:#0B1533;">Kod Pengesahan</h1>
<p style="margin:0 0 22px;color:#3A4560;"><?= ($purpose ?? '') === 'change_email' ? 'Gunakan kod di bawah untuk mengesahkan alamat e-mel baharu anda.' : 'Gunakan kod di bawah untuk mengesahkan alamat e-mel anda.' ?></p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
  <tr>
    <td align="center" style="background:#F2F5FC;border:1px solid #D9E1F2;border-radius:12px;padding:22px 10px;">
      <div class="code" style="font-family:'Courier New',Courier,monospace;font-size:36px;line-height:40px;font-weight:700;letter-spacing:12px;color:#0A3AA8;"><?= e($code) ?></div>
      <div style="margin-top:8px;font-size:12px;color:#6B7690;">Sah selama <?= (int) ($minutes ?? 5) ?> minit</div>
    </td>
  </tr>
</table>
<p style="margin:22px 0 0;font-size:13px;line-height:20px;color:#6B7690;">
  Jangan kongsi kod ini dengan sesiapa. Pihak penganjur tidak akan meminta kod ini daripada anda.<br>
  Jika anda tidak membuat permintaan ini, sila abaikan e-mel ini.
</p>
