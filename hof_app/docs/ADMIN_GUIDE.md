# Panduan Pentadbir — Team Profiling Management

URL: `https://homeoffiesta.my/admin` (MFA wajib).

## Peranan
| Peranan | Boleh |
|---|---|
| Penilai | Lihat profil yang ditugaskan (tanpa maklumat peribadi), sahkan bukti, membuat penilaian |
| Pentadbir | Semua profil, papar maklumat peribadi (direkodkan), urus penilaian & kriteria, kedudukan & senarai pendek, laporan tanpa data peribadi, **e-mel Ketua Pasukan**, sekolah, tetapan, pertikaian, log audit operasi |
| Pentadbir Super | Semua di atas + urus pengguna, eksport data peribadi, kelulusan akhir, log keselamatan |

## Dasar pindaan
Profil yang telah dihantar **dikunci** — Ketua Pasukan tidak boleh meminda sendiri.

### Mohon Pembetulan (bahagian terpilih sahaja)
1. Buka profil → kotak **Mohon Pembetulan**.
2. Tandakan bahagian yang perlu dibetulkan (contoh: Nombor telefon, Rekod kejohanan). Sekolah dan kategori tidak boleh dibuka di sini.
3. Tulis catatan (pilihan) dan tarikh akhir (kosong = 3 hari) → **Hantar Permohonan**.
4. Ketua Pasukan menerima e-mel. Apabila log masuk, borang dibuka dalam **Mod pembetulan**: hanya bahagian bertanda *Perlu dibetulkan* boleh diubah (dikuatkuasa di pelayan).
5. Ketua Pasukan klik **Hantar Pembetulan** → versi baharu dengan nombor rujukan yang sama; penilaian ditanda *Basi* jika jawapan berkaitan berubah.
6. **Batal Permohonan** mengembalikan profil kepada versi terakhir yang dikemukakan.

### Padam & isi semula (kesilapan besar)
1. Buka profil → kotak **Padam & Benarkan Isi Semula**.
2. Isi sebab, kekalkan "Benarkan Ketua Pasukan mengisi semula" (pilih tarikh akhir jika tempoh telah tamat; kosong = tarikh tutup) dan "Maklumkan melalui e-mel".
3. Taip nombor rujukan (contoh `ASF27-TP-0001`) dan klik **Padam Profil** (MFA diperlukan).
4. Semua jawapan, fail, versi dan penilaian profil itu dipadam kekal; slot sekolah+kategori dibebaskan. Ketua Pasukan log masuk dengan e-mel yang sama, mengisi borang kosong, dan menerima nombor rujukan baharu apabila dihantar.

## Menu
- **Dashboard** — jumlah profil, ASF 06/07, SBP/MRSM, negeri, trend 14 hari, status penilaian & bukti.
- **Profil Pasukan** — tapis & cari; klik untuk butiran. Maklumat peribadi bertopeng; "Papar maklumat penuh" memerlukan MFA semasa dan direkodkan. Dari halaman profil: sahkan pencapaian (sebab wajib untuk *Tidak sah*/*Tidak dapat disahkan*), semak fail kuarantin, tugaskan penilai, nota dalaman, lanjutan individu, tarik balik/pulihkan.
- **Penilaian** — isytihar konflik kepentingan dahulu; skor 1–5 setiap kriteria (rubrik disediakan). "Muktamadkan" untuk dikira. Jika pasukan meminda profil, penilaian ditanda *Basi* — nilai semula.
- **Kedudukan Dalaman** — mengikut kategori; skor purata penilaian muktamad; pemecah seri: kesiapsiagaan → komitmen → keaktifan → pengemukaan terawal. Tetapkan Senarai pendek / Simpanan / Tidak dipilih. **Kelulusan Akhir** oleh Pentadbir Super. Tiada e-mel automatik dihantar.
- **Laporan** — Excel/CSV, PDF profil, PDF ringkasan penilaian. Data peribadi hanya Pentadbir Super.
- **E-mel Ketua Pasukan** — lihat di bawah.
- **Log E-mel** — semua e-mel yang sistem hantar (OTP, pengesahan, kempen, pembetulan, ujian) dengan status (Menunggu / Dihantar / Gagal), penapis jenis/status/tarikh dan carian pasukan. Klik subjek untuk melihat kandungan sebenar e-mel dan butang **Hantar Semula**. Kod OTP tidak pernah dipaparkan; kandungan dipadam 30 hari selepas dihantar.
- **Uji E-mel** — hantar e-mel ujian terus (tanpa baris gilir) untuk memastikan tetapan SMTP betul; papar status tetapan `.env` (tanpa kata laluan), semakan DNS MX/SPF/DKIM/DMARC, dan baris gilir e-mel (menunggu/dihantar/gagal) dengan butang **Cuba semula**. Jika gagal, ralat sebenar dan log respons pelayan SMTP dipaparkan.
- **Pertikaian** — tuntutan bersaing bagi sekolah+kategori sama.
- **Kriteria Penilaian** — wajaran (mesti berjumlah 100%) dan rubrik.
- **Sekolah** — tambah atau import CSV (`nama,jenis,negeri`).
- **Tetapan** — tarikh buka/tutup (MYT), tarikh kejohanan, hubungan, tempoh simpan draf. Buka semula = ubah tarikh tutup.
- **Pengguna**, **Log Audit** (butang sahkan integriti), **Keselamatan** (diagnostik konfigurasi).

## Menghantar e-mel kepada Ketua Pasukan
1. Menu **E-mel Ketua Pasukan**.
2. Pilih **Penerima**: Profil telah dikemukakan / Draf belum dikemukakan / Semua / Pasukan tertentu (tanda pasukan dalam senarai). Pilih kategori jika perlu.
3. Isi **Subjek**, **Tajuk** (pilihan) dan **Mesej** (teks biasa; baris kosong = perenggan baharu). Salam "Salam sejahtera Ketua Pasukan *NAMA PASUKAN*," dan penutup "Sekian, terima kasih. Urus Setia ALL STARS FIESTA" ditambah automatik.
4. Pilihan: butang pautan (label + URL `https://`).
5. Klik **Pratonton** — templat berjenama (biru/kuning ASF) dipaparkan di sebelah kanan bersama bilangan penerima.
6. Tandakan "Saya telah menyemak…", klik **Hantar** → sahkan MFA jika diminta.
7. E-mel dihantar satu demi satu (alamat lain tidak didedahkan). Status di **Sejarah Penghantaran**; "Proses baris gilir sekarang" untuk mempercepat. Cron menghantar baki setiap 5 minit.

Panduan bahasa: gunakan Bahasa Melayu baku, contoh: "Sukacita dimaklumkan…", "Sehubungan dengan itu…", "Kerjasama tuan/puan amat dihargai." Jangan nyatakan kedudukan, skor, kuota atau yuran.

## Kehilangan telefon MFA
Gunakan kod pemulihan. Jika tiada, minta Pentadbir Super → Pengguna → **Set semula MFA**.
