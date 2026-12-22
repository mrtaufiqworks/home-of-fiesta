# Software Bill of Materials
| Component | Version | Source | Licence | Use |
|---|---|---|---|---|
| PHPMailer | 6.9.3 | github.com/PHPMailer/PHPMailer (tag v6.9.3) | LGPL-2.1 | SMTP delivery |
| FPDF | 1.86 | github.com/Setasign/FPDF (tag 1.8.6) | Permissive (FPDF licence) | PDF generation |
| chillerlan/php-qrcode | 5.0.3 | github.com/chillerlan/php-qrcode | MIT / Apache-2.0 | MFA QR code |
| chillerlan/php-settings-container | 3.2.1 | github.com/chillerlan/php-settings-container | MIT | QR dependency |
| PDF.js (pdfjs-dist) | 4.10.38 | npm pdfjs-dist (Mozilla) | Apache-2.0 | Admin PDF preview (eval & XFA disabled) |
| Cloudflare Turnstile | api.js v0 | challenges.cloudflare.com | Service | Bot challenge (loaded only on login pages) |
No frontend frameworks, CDNs, fonts or analytics. Check each library's security advisories before every release (`docs/RELEASE_CHECKLIST` in BACKUP_RESTORE.md §5).
