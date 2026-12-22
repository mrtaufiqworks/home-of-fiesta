<?php
/** @var string $subject @var string $preheader @var string $body @var ?string $logoUrl @var string $siteUrl @var string $contact */
?><!DOCTYPE html>
<html lang="ms" xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="x-apple-disable-message-reformatting">
<meta name="color-scheme" content="light only">
<title><?= e($subject) ?></title>
<style>
  @media only screen and (max-width: 620px) {
    .container { width: 100% !important; }
    .px { padding-left: 22px !important; padding-right: 22px !important; }
    .code { font-size: 30px !important; letter-spacing: 8px !important; }
  }
  a { color: #0A3AA8; }
</style>
</head>
<body style="margin:0;padding:0;background:#EEF2F8;-webkit-text-size-adjust:100%;">
<span style="display:none!important;visibility:hidden;opacity:0;color:transparent;height:0;width:0;overflow:hidden;mso-hide:all;"><?= e($preheader) ?>&#8204;&nbsp;&#8204;&nbsp;&#8204;&nbsp;</span>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#EEF2F8;">
  <tr>
    <td align="center" style="padding:28px 12px;">
      <table role="presentation" class="container" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px;max-width:600px;">
        <!-- Header -->
        <tr>
          <td style="background:#0A3AA8;background-image:linear-gradient(135deg,#0A3AA8 0%,#06246E 100%);border-radius:16px 16px 0 0;padding:26px 36px;" class="px">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
              <tr>
                <td valign="middle">
                  <?php if (!empty($logoUrl)): ?>
                    <img src="<?= e($logoUrl) ?>" width="56" height="56" alt="ALL STARS FIESTA" style="display:block;border:0;outline:none;height:56px;width:56px;">
                  <?php else: ?>
                    <div style="font-family:Arial,Helvetica,sans-serif;font-size:20px;line-height:22px;font-weight:900;color:#FFFFFF;letter-spacing:2px;">ALL STARS FIESTA</div>
                  <?php endif; ?>
                </td>
                <td align="right" valign="middle" style="font-family:Arial,Helvetica,sans-serif;font-size:11px;font-weight:700;letter-spacing:2px;color:#FFC72C;text-transform:uppercase;">
                  Home of FIESTA
                </td>
              </tr>
            </table>
          </td>
        </tr>
        <tr><td style="background:#FFC72C;height:4px;line-height:4px;font-size:0;">&nbsp;</td></tr>
        <!-- Body -->
        <tr>
          <td class="px" style="background:#FFFFFF;padding:36px 36px 30px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:24px;color:#0B1533;">
            <?= $body /* already escaped by the inner template */ ?>
          </td>
        </tr>
        <!-- Footer -->
        <tr>
          <td class="px" style="background:#F7F9FC;border-top:1px solid #E2E6EF;border-radius:0 0 16px 16px;padding:22px 36px;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:18px;color:#6B7690;">
            E-mel ini dihantar secara automatik oleh ALL STARS FIESTA. Sila jangan balas e-mel ini.
            <?php if (!empty($contact)): ?><br>Pertanyaan: <a href="mailto:<?= e($contact) ?>" style="color:#0A3AA8;"><?= e($contact) ?></a><?php endif; ?>
            <br><a href="<?= e($siteUrl) ?>" style="color:#0A3AA8;text-decoration:none;font-weight:700;"><?= e(parse_url($siteUrl, PHP_URL_HOST) ?: $siteUrl) ?></a>
          </td>
        </tr>
        <tr>
          <td align="center" style="padding:16px 0 0;font-family:Arial,Helvetica,sans-serif;font-size:11px;color:#9AA3B8;">
            &copy; <?= date('Y') ?> ALL STARS FIESTA
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>
</body>
</html>
