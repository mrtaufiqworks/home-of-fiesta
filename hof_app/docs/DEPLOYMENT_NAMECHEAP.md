# Pemasangan di Namecheap (cPanel)

## 0. Prasyarat
- PHP **8.1 atau lebih baharu** (cPanel → *Select PHP Version*). Aktifkan sambungan: `pdo_mysql, sodium, gd, fileinfo, mbstring, zip, curl, intl, exif`.
- Domain `homeoffiesta.my` ditambah sebagai *Addon Domain* dengan **Document Root `/home/cpaneluser/homeoffiesta.my`**.

## 1. Muat naik fail
| Dari pakej | Ke pelayan |
|---|---|
| `homeoffiesta.my/*` (termasuk `.htaccess`, `.user.ini`) | `/home/cpaneluser/homeoffiesta.my/` |
| `hof_app/*` (termasuk `.htaccess`) | `/home/cpaneluser/hof_app/` |

`hof_app` **mesti** berada di luar web root (sebelah folder `homeoffiesta.my`). Jangan muat naik `tests/` jika tidak perlu.

Kebenaran: folder `755`, fail `644`, `hof_app/.env` → `600`, `hof_app/storage` dan subfolder → `750`.

## 2. Pangkalan data (least privilege)
cPanel → *MySQL Databases*:
1. Cipta DB `cpaneluser_hof`.
2. Cipta pengguna `cpaneluser_hofapp` (kata laluan kuat).
3. Beri keistimewaan: `SELECT, INSERT, UPDATE, DELETE` **sahaja** untuk aplikasi.
4. (Untuk migrasi) cipta pengguna kedua `cpaneluser_hofmig` dengan `ALL PRIVILEGES` — gunakan hanya semasa migrasi, kemudian buang/tukar kata laluannya.
> Nota: cPanel tidak membenarkan GRANT per-jadual. Perlindungan log audit bergantung pada rantaian hash (lihat RISK_REGISTER).

## 3. Konfigurasi
cPanel → *Terminal* (atau SSH):
```bash
cd ~/hof_app
php bin/install.php          # cipta .env + kunci rawak + token persediaan
nano .env                    # isi DB_*, SMTP_*, TURNSTILE_*, APP_URL
php bin/migrate.php          # guna kelayakan cpaneluser_hofmig sementara (tukar DB_USER/DB_PASS)
```
Kemudian tukar semula `DB_USER/DB_PASS` kepada `cpaneluser_hofapp`.

**SALIN BARIS KUNCI** (`ENC_KEYS, BIDX_KEY, OTP_KEY, APP_SECRET`) ke tempat selamat luar talian (contoh: pengurus kata laluan). Tanpa kunci ini data tersulit tidak boleh dipulihkan.

Tiada akses Terminal? Jalankan `install.php` di XAMPP, muat naik `.env` yang dijana, dan import fail `database/migrations/*.up.sql` mengikut turutan melalui phpMyAdmin.

## 4. E-mel (SMTP disahkan)
cPanel → *Email Accounts* → cipta peti mel contoh `noreply@homeoffiesta.my`.
`.env`: `SMTP_HOST=mail.homeoffiesta.my`, `SMTP_PORT=465`, `SMTP_ENCRYPTION=ssl`, `SMTP_USER`, `SMTP_PASS`, `MAIL_FROM_ADDRESS`.
Aktifkan SPF, DKIM (cPanel → *Email Deliverability*) dan DMARC (rekod TXT `_dmarc`: `v=DMARC1; p=quarantine; rua=mailto:...`). Rekod mel **tidak diproksi** di Cloudflare.
Logo dalam e-mel (pilihan): `MAIL_LOGO_URL=https://homeoffiesta.my/assets/img/asf-logo.png`.

## 5. Cron
cPanel → *Cron Jobs* → setiap 5 minit:
```
*/5 * * * * /usr/local/bin/php /home/cpaneluser/hof_app/bin/cron.php >/dev/null 2>&1
```
(menghantar baris gilir e-mel, memadam OTP tamat, sesi lama, draf terbiar > 30 hari.)

## 6. Persediaan admin pertama
1. Buka `https://homeoffiesta.my/admin/persediaan`, masukkan token dari langkah 3.
2. Log masuk, imbas QR (Google/Microsoft Authenticator), simpan 8 kod pemulihan.
3. **Padam `SETUP_TOKEN`** daripada `.env`.
4. Admin → Sekolah → import senarai rasmi SBP & MRSM (`docs/templat-sekolah.csv`).
5. Admin → Tetapan → semak tarikh buka/tutup, e-mel & telefon hubungan.
6. Letak logo rasmi di `homeoffiesta.my/assets/img/asf-logo.png`.

## 7. Senarai semak sebelum dibuka (Deployment blockers)
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://homeoffiesta.my`
- [ ] Turnstile kunci sebenar, `TURNSTILE_MODE=enforce`
- [ ] SMTP diuji (login OTP menerima e-mel)
- [ ] Cloudflare Full (strict) + `ORIGIN_SHARED_SECRET` (lihat CLOUDFLARE.md)
- [ ] `HSTS_ENABLED=true` selepas HTTPS disahkan
- [ ] Admin → Keselamatan: semua diagnostik hijau
- [ ] Sandaran pertama + ujian pemulihan (BACKUP_RESTORE.md)
- [ ] Senarai sekolah rasmi telah diimport
- [ ] Notis privasi disemak penasihat undang-undang
