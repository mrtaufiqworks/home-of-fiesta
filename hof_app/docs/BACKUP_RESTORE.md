# Sandaran & Pemulihan

## 1. Apa yang disandarkan
| Item | Lokasi | Kekerapan |
|---|---|---|
| Pangkalan data | `cpaneluser_hof` | Harian (cron) + sebelum setiap migrasi |
| Fail persendirian | `~/hof_app/storage/files/` | Harian |
| Konfigurasi | `~/hof_app/.env` | Setiap perubahan — **simpan berasingan**, luar talian |

Jangan simpan sandaran dalam `homeoffiesta.my/` (web root).

## 2. Skrip sandaran tersulit (cron harian 3:15 pagi)
Cipta `~/backup/hof-backup.sh` (chmod 700) dan fail `~/backup/.pass` (frasa laluan panjang, chmod 600):
```bash
#!/bin/bash
set -euo pipefail
D=$(date +%Y%m%d)
mysqldump --single-transaction --routines -u cpaneluser_hofapp -p"$(grep ^DB_PASS ~/hof_app/.env | cut -d= -f2)" cpaneluser_hof \
 | gzip | openssl enc -aes-256-cbc -pbkdf2 -iter 200000 -salt -pass file:$HOME/backup/.pass > ~/backup/db-$D.sql.gz.enc
tar -czf - -C ~/hof_app storage/files | openssl enc -aes-256-cbc -pbkdf2 -iter 200000 -salt -pass file:$HOME/backup/.pass > ~/backup/files-$D.tgz.enc
find ~/backup -name '*.enc' -mtime +14 -delete
```
Muat turun salinan mingguan ke storan luar (contoh: pemacu peribadi tersulit). Fail sandaran disulitkan dan data peribadi di dalamnya juga telah disulitkan oleh aplikasi.

## 3. Pemulihan
```bash
openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 -pass file:$HOME/backup/.pass -in db-YYYYMMDD.sql.gz.enc | gunzip | mysql -u cpaneluser_hofmig -p cpaneluser_hof_restore
openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 -pass file:$HOME/backup/.pass -in files-YYYYMMDD.tgz.enc | tar -xzf - -C ~/hof_app
```
Pulihkan `.env` yang SAMA (kunci sama) — tanpa kunci, data tersulit tidak boleh dibaca.
**Ujian pemulihan** (sekurang-kurangnya sekali sebelum tempoh dibuka): pulihkan ke DB sementara, tukar `DB_NAME` dalam salinan `.env`, buka satu profil di admin dan muat turun satu bukti.

## 4. Pemulihan kunci & putaran
- Simpan kunci di dua tempat selamat (pengurus kata laluan + salinan bercetak dalam sampul tertutup).
- Putaran: tambah kunci baharu `ENC_KEYS=1:lama,2:baharu`, set `ENC_ACTIVE_KEY=2`. Data baharu guna kunci 2; data lama masih boleh dibaca. Jangan padam kunci lama selagi ada data menggunakannya.
- Jika kunci bocor: putar kunci, tukar `APP_SECRET`/`OTP_KEY` (semua sesi & OTP batal), tukar kata laluan DB/SMTP, semak log audit.

## 5. Senarai semak keluaran
- Data ujian tidak pernah dimasukkan ke pengeluaran (fixture ujian hanya "SEKOLAH UJIAN …").
- Pangkalan data ujian & pengeluaran berasingan.
- Semak nasihat keselamatan pustaka (SBOM.md) sebelum mengemas kini.

## 6. Had
Pemadaman data dalam sandaran berlaku apabila sandaran luput (14 hari). Permintaan pemadaman individu tidak mengubah sandaran sedia ada.
