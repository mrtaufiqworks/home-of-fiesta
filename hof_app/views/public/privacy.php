<?php /** @var string $version @var string $contact */ ?>
<section class="wrap auth">
  <article class="card prose">
    <span class="eyebrow">Versi <?= e($version) ?></span>
    <h1 class="mt-8">Polisi Privasi</h1>
    <p class="muted small">Notis ini menerangkan cara ALL STARS FIESTA mengendalikan data peribadi yang dikemukakan melalui Pengemukaan Profil Pasukan ASF2027.</p>

    <h2>1. Data yang dikumpulkan</h2>
    <ul>
      <li>Maklumat pasukan: nama pasukan, sekolah, kategori, tahun penubuhan, akaun Instagram dan logo.</li>
      <li>Maklumat Ketua Pasukan: nama penuh, nombor telefon dan alamat e-mel.</li>
      <li>Profil pasukan: latar belakang, keaktifan, rekod kejohanan, bukti pencapaian, kesiapsiagaan dan perancangan kewangan.</li>
      <li>Rekod teknikal yang minimum bagi tujuan keselamatan, seperti masa log masuk dan pengecam permintaan.</li>
    </ul>
    <p>Kami tidak mengumpulkan nombor kad pengenalan, sijil SPM, maklumat perbankan, maklumat pembayaran, senarai penuh pemain atau rekod perubatan.</p>

    <h2>2. Tujuan pengumpulan</h2>
    <p>Data digunakan bagi tujuan penilaian pasukan dan perancangan ALL STARS FIESTA 2027 sahaja. Pengemukaan profil bukan suatu pengesahan penyertaan.</p>

    <h2>3. Akses yang dibenarkan</h2>
    <p>Data hanya boleh diakses oleh urus setia dan penilai yang diberi kuasa mengikut peranan masing-masing. Setiap akses kepada maklumat sensitif direkodkan dalam log audit.</p>

    <h2>4. Pemproses pihak ketiga</h2>
    <ul>
      <li>Penyedia pengehosan laman web bagi menyimpan sistem dan pangkalan data.</li>
      <li>Cloudflare bagi perlindungan rangkaian, keselamatan dan pengesahan anti-bot (Turnstile).</li>
      <li>Penyedia perkhidmatan e-mel bagi penghantaran kod pengesahan dan makluman.</li>
    </ul>
    <p>Data tidak dijual, tidak digunakan untuk pengiklanan dan tidak dihantar kepada perkhidmatan analitik atau kecerdasan buatan.</p>

    <h2>5. Penyimpanan dan keselamatan</h2>
    <p>Maklumat peribadi disulitkan semasa disimpan. Fail yang dimuat naik disimpan di lokasi persendirian dan hanya boleh dimuat turun oleh pihak yang diberi kuasa. Walau bagaimanapun, tiada sistem yang dapat dijamin selamat sepenuhnya.</p>

    <h2>6. Tempoh penyimpanan</h2>
    <ul>
      <li>Kod pengesahan e-mel dipadamkan selepas tamat tempoh penggunaannya.</li>
      <li>Draf yang tidak dikemukakan dipadamkan selepas 30 hari tanpa aktiviti.</li>
      <li>Profil dan bukti yang dikemukakan disimpan sepanjang tempoh penilaian dan perancangan ASF2027 sahaja, kemudian dipadamkan.</li>
      <li>Salinan sandaran dipadamkan mengikut kitaran sandaran yang ditetapkan.</li>
    </ul>

    <h2>7. Pembetulan dan pemadaman data</h2>
    <p>Anda boleh meminda profil sebelum tarikh tutup. Selepas tarikh tutup, permohonan pembetulan atau pemadaman data boleh dibuat melalui saluran hubungan di bawah.</p>

    <h2>8. Pemprosesan rentas sempadan</h2>
    <p>Sebahagian perkhidmatan pihak ketiga (seperti Cloudflare dan penyedia e-mel) mungkin memproses data di luar Malaysia. Kami memilih penyedia yang mempunyai langkah perlindungan data yang munasabah.</p>

    <h2>9. Hubungi kami</h2>
    <p>Pertanyaan berkaitan privasi: <?= $contact ? '<a href="mailto:' . e($contact) . '">' . e($contact) . '</a>' : 'Urus Setia ALL STARS FIESTA' ?>.</p>
  </article>
</section>
