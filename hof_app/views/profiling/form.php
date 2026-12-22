<?php
/** @var array $data @var string $email @var array $schools @var DateTimeImmutable $closeAt @var string $tournamentDates @var int $yearNow */
use Hof\Core\Csrf;
use Hof\Services\Options;

$locked = in_array($data['status'], ['submitted', 'amending'], true);
$cfg = [
    'csrf'        => Csrf::token(),
    'base'        => url(''),
    'data'        => $data,
    'email'       => $email,
    'schools'     => $schools,
    'yearNow'     => $yearNow,
    'maxAch'      => 10,
    'locked'      => $locked,
    'editable'    => $editable ?? null,
    'fieldSteps'  => array_map(fn ($f) => $f[1], \Hof\Services\CorrectionService::FIELDS),
    'opts'        => [
        'categories' => Options::CATEGORIES, 'activity' => Options::ACTIVITY, 'yesno' => Options::YESNO,
        'results' => Options::RESULTS, 'readiness' => Options::READINESS, 'commitment' => Options::COMMITMENT,
        'finPlan' => Options::FIN_PLAN, 'finSources' => Options::FIN_SOURCES,
    ],
];
$steps = [1 => 'Maklumat Pasukan', 2 => 'Maklumat Ketua Pasukan', 3 => 'Profil dan Pencapaian', 4 => 'Kesiapsiagaan Pasukan', 5 => 'Perancangan Kewangan', 6 => 'Semakan dan Pengakuan'];
$radio = function (string $name, array $set, ?string $val, bool $inline = false) {
    $h = '<div class="choices' . ($inline ? ' inline' : '') . '">';
    foreach ($set as $k => $label) {
        $h .= '<label class="choice"><input type="radio" name="' . e($name) . '" value="' . e($k) . '"' . ($val === $k ? ' checked' : '') . '> <span>' . e($label) . '</span></label>';
    }
    return $h . '</div>';
};
?>
<script type="application/json" id="pf-config"><?= json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<noscript><div class="wrap"><div class="alert err mt-16">Borang ini memerlukan JavaScript. Sila aktifkan JavaScript pada pelayar anda.</div></div></noscript>

<div class="form-head">
  <div class="wrap">
    <div>
      <h1>Borang Profil Pasukan</h1>
      <span class="save-status" id="save-status" aria-live="polite" data-state="idle">Draf disimpan secara automatik</span>
    </div>
    <span class="spacer"></span>
    <?php if ($data['status'] === 'amending' || $data['status'] === 'submitted'): ?>
      <span class="pill <?= $data['status'] === 'amending' ? 'warn' : 'ok' ?>" id="status-pill"><?= $data['status'] === 'amending' ? 'Pembetulan diperlukan' : 'Telah dikemukakan' ?></span>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('asf2027/profiling/profil')) ?>">Lihat Profil</a>
    <?php else: ?>
      <span class="pill" id="status-pill">Draf</span>
    <?php endif; ?>
    <span class="xs muted">Tutup: <?= e(fmt_my($closeAt)) ?></span>
  </div>
</div>

<div class="wrap">
  <?php if (!empty($correction)): ?>
  <div class="correction-banner mt-16" role="status">
    <b>Mod pembetulan</b>
    <p class="small m0">Hanya bahagian bertanda <span class="fix-tag">Perlu dibetulkan</span> boleh diubah: <?= e(implode(', ', $correction['labels'])) ?>.</p>
    <?php if ($correction['message']): ?><p class="small m0 mt-8"><i>Catatan urus setia: <?= nl2br(e($correction['message'])) ?></i></p><?php endif; ?>
    <p class="small m0 mt-8">Selepas selesai, pergi ke langkah 6 dan klik <b>Hantar Pembetulan</b> sebelum <b><?= e(fmt_my($closeAt)) ?></b>.</p>
  </div>
  <?php endif; ?>
  <div class="step-mobile" aria-hidden="true">
    <div class="row"><span id="sm-title"><?= e($steps[1]) ?></span><span class="muted" id="sm-count">1 / 6</span></div>
    <div class="progress"><i id="sm-bar"></i></div>
  </div>

  <div class="form-shell">
    <nav class="steps-nav" aria-label="Langkah borang">
      <ol>
        <?php foreach ($steps as $n => $label): ?>
          <li><button type="button" data-goto="<?= $n ?>" <?= $n === 1 ? 'aria-current="step"' : '' ?>><span class="num"><?= $n ?></span><span><?= e($label) ?></span></button></li>
        <?php endforeach; ?>
      </ol>
      <div class="progress mt-16"><i id="nav-bar"></i></div>
      <p class="xs muted mt-8"><span id="nav-count">Langkah 1 daripada 6</span></p>
    </nav>

    <form id="pf" novalidate autocomplete="off">
      <!-- STEP 1 -->
      <section class="panel" data-step="1" aria-labelledby="s1-title">
        <div class="panel-head"><span class="k">01</span><h2 id="s1-title">Maklumat Pasukan</h2></div>
        <div class="grid-2">
          <div class="field full" data-field="team_name">
            <label for="team_name">Nama pasukan <span class="req">*</span></label>
            <input class="input upper" id="team_name" name="team_name" maxlength="60" value="<?= e($data['team_name']) ?>" required>
            <span class="err-msg" id="err-team_name"></span>
          </div>
          <div class="field full" data-field="school_id">
            <label for="school_input">Nama sekolah yang diwakili <span class="req">*</span></label>
            <div class="combo" data-combo="school">
              <input class="input" id="school_input" type="text" role="combobox" aria-expanded="false" aria-controls="school_list" aria-autocomplete="list" placeholder="Cari nama sekolah" value="<?= e($data['school']['name'] ?? '') ?>" <?= $locked ? 'readonly' : '' ?>>
              <ul class="combo-list" id="school_list" role="listbox" hidden></ul>
            </div>
            <div class="school-meta" id="school_meta"></div>
            <?php if ($locked): ?><span class="locked-note">Sekolah dan kategori tidak boleh diubah selepas pengemukaan.</span><?php endif; ?>
            <span class="err-msg" id="err-school_id"></span>
          </div>
          <fieldset class="field" data-field="category">
            <legend>Kategori <span class="req">*</span></legend>
            <div class="choices inline">
              <?php foreach (Options::CATEGORIES as $k => $l): ?>
                <label class="choice"><input type="radio" name="category" value="<?= e($k) ?>" <?= $data['category'] === $k ? 'checked' : '' ?> <?= $locked ? 'disabled' : '' ?>> <span><b><?= e($l) ?></b></span></label>
              <?php endforeach; ?>
            </div>
            <span class="err-msg" id="err-category"></span>
          </fieldset>
          <div class="field" data-field="founded_year">
            <label for="year_input">Tahun penubuhan pasukan <span class="req">*</span></label>
            <div class="combo" data-combo="year">
              <input class="input" id="year_input" type="text" inputmode="numeric" role="combobox" aria-expanded="false" aria-controls="year_list" aria-autocomplete="list" placeholder="Cari tahun" value="<?= e($data['founded_year']) ?>">
              <ul class="combo-list" id="year_list" role="listbox" hidden></ul>
            </div>
            <span class="err-msg" id="err-founded_year"></span>
          </div>
          <div class="field" data-field="instagram">
            <label for="instagram">Instagram pasukan <span class="opt">Pilihan</span></label>
            <input class="input" id="instagram" name="instagram" maxlength="80" placeholder="@namapasukan" value="<?= e($data['instagram'] ? '@' . $data['instagram'] : '') ?>">
            <span class="err-msg" id="err-instagram"></span>
          </div>
          <div class="field" data-field="logo">
            <span class="label">Logo pasukan <span class="opt">Pilihan · JPG/PNG · 5 MB</span></span>
            <div class="row">
              <img class="logo-preview" id="logo-preview" alt="Pratonton logo" hidden>
              <label class="drop" data-upload="logo">
                <?= icon('upload') ?><span>Pilih logo</span>
                <input type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
              </label>
            </div>
            <div class="files" id="files-logo"></div>
          </div>
        </div>
      </section>

      <!-- STEP 2 -->
      <section class="panel" data-step="2" aria-labelledby="s2-title" hidden>
        <div class="panel-head"><span class="k">02</span><h2 id="s2-title">Maklumat Ketua Pasukan</h2></div>
        <p class="notice mb-16"><?= icon('info') ?> Borang ini hendaklah dilengkapkan oleh Ketua Pasukan yang merupakan alumni sekolah yang diwakili.</p>
        <div class="grid-2">
          <div class="field full" data-field="captain_name">
            <label for="captain_name">Nama penuh Ketua Pasukan <span class="req">*</span></label>
            <input class="input upper" id="captain_name" name="captain_name" maxlength="100" autocomplete="name" value="<?= e($data['captain_name']) ?>">
            <span class="err-msg" id="err-captain_name"></span>
          </div>
          <div class="field" data-field="captain_phone">
            <label for="captain_phone">Nombor telefon <span class="req">*</span></label>
            <input class="input" id="captain_phone" name="captain_phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="25" placeholder="012-345 6789" value="<?= e($data['captain_phone']) ?>">
            <span class="err-msg" id="err-captain_phone"></span>
          </div>
          <div class="field">
            <label for="captain_email">Alamat e-mel <span class="req">*</span></label>
            <input class="input" id="captain_email" type="email" value="<?= e($email) ?>" readonly>
            <button type="button" class="link-btn small" data-open="dlg-email">Tukar e-mel</button>
          </div>
        </div>
      </section>

      <!-- STEP 3 -->
      <section class="panel" data-step="3" aria-labelledby="s3-title" hidden>
        <div class="panel-head"><span class="k">03</span><h2 id="s3-title">Profil dan Pencapaian</h2></div>
        <div class="stack">
          <div class="field" data-field="background">
            <label for="background">Ceritakan secara ringkas latar belakang pasukan anda. <span class="req">*</span></label>
            <textarea class="input" id="background" name="background" maxlength="1500" data-words="150"><?= e($data['background']) ?></textarea>
            <span class="counter" data-counter-for="background">0 / 150 patah perkataan</span>
            <span class="err-msg" id="err-background"></span>
          </div>
          <div class="grid-2">
            <div class="field" data-field="active_players">
              <label for="active_players">Berapakah bilangan pemain aktif dalam pasukan anda pada masa ini? <span class="req">*</span></label>
              <input class="input" id="active_players" name="active_players" type="number" inputmode="numeric" min="0" max="500" step="1" value="<?= e($data['active_players']) ?>">
              <span class="hint">Keahlian pasukan semasa, bukan senarai akhir kejohanan.</span>
              <span class="err-msg" id="err-active_players"></span>
            </div>
          </div>
          <fieldset class="field" data-field="activity_level">
            <legend>Tahap keaktifan pasukan <span class="req">*</span></legend>
            <?= $radio('activity_level', Options::ACTIVITY, $data['activity_level']) ?>
            <span class="err-msg" id="err-activity_level"></span>
          </fieldset>
          <fieldset class="field" data-field="asf_experience">
            <legend>Pernahkah pasukan anda menyertai ALL STARS FIESTA sebelum ini? <span class="req">*</span></legend>
            <?= $radio('asf_experience', Options::YESNO, $data['asf_experience'], true) ?>
            <span class="err-msg" id="err-asf_experience"></span>
          </fieldset>
          <fieldset class="field" data-field="comp_experience">
            <legend>Pernahkah pasukan anda menyertai mana-mana kejohanan bola sepak sebelum ini? <span class="req">*</span></legend>
            <?= $radio('comp_experience', Options::YESNO, $data['comp_experience'], true) ?>
            <span class="err-msg" id="err-comp_experience"></span>
          </fieldset>

          <div id="ach-block" data-field="achievements" hidden>
            <div class="row mb-8"><b>Rekod Kejohanan</b><span class="spacer"></span><span class="xs muted" id="ach-count"></span></div>
            <div class="ach-list" id="ach-list"></div>
            <span class="err-msg" id="err-achievements"></span>
            <button type="button" class="btn btn-ghost btn-block add-btn mt-16" id="ach-add"><?= icon('plus') ?> Tambah Rekod Kejohanan</button>
          </div>

          <div class="field" data-field="documents">
            <span class="label">Dokumentasi pasukan <span class="opt">Pilihan · maksimum 3 imej · JPG/PNG · 5 MB</span></span>
            <label class="drop" data-upload="document">
              <?= icon('upload') ?><span>Pilih imej</span>
              <input type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" multiple>
            </label>
            <div class="files" id="files-document"></div>
          </div>
        </div>
      </section>

      <!-- STEP 4 -->
      <section class="panel" data-step="4" aria-labelledby="s4-title" hidden>
        <div class="panel-head"><span class="k">04</span><h2 id="s4-title">Kesiapsiagaan Pasukan</h2></div>
        <div class="stack">
          <fieldset class="field" data-field="readiness">
            <legend>Apakah tahap kesiapsiagaan pasukan anda bagi menghadapi ASF2027? <span class="req">*</span></legend>
            <?= $radio('readiness', Options::READINESS, $data['readiness']) ?>
            <span class="err-msg" id="err-readiness"></span>
          </fieldset>
          <div class="field" data-field="motivation">
            <label for="motivation">Mengapakah pasukan anda berminat menyertai ALL STARS FIESTA 2027? <span class="req">*</span></label>
            <textarea class="input" id="motivation" name="motivation" maxlength="1000" data-words="100"><?= e($data['motivation']) ?></textarea>
            <span class="counter" data-counter-for="motivation">0 / 100 patah perkataan</span>
            <span class="err-msg" id="err-motivation"></span>
          </div>
          <fieldset class="field" data-field="commitment">
            <legend>Adakah pasukan anda bersedia memberikan komitmen sepanjang dua hari kejohanan pada <?= e($tournamentDates) ?>? <span class="req">*</span></legend>
            <?= $radio('commitment', Options::COMMITMENT, $data['commitment']) ?>
            <span class="err-msg" id="err-commitment"></span>
          </fieldset>
          <div class="field" data-field="constraints">
            <label for="constraints">Nyatakan sebarang kekangan yang dihadapi oleh pasukan anda, jika ada. <span class="opt">Pilihan</span></label>
            <textarea class="input" id="constraints" name="constraints" maxlength="500" rows="3"><?= e($data['constraints']) ?></textarea>
          </div>
        </div>
      </section>

      <!-- STEP 5 -->
      <section class="panel" data-step="5" aria-labelledby="s5-title" hidden>
        <div class="panel-head"><span class="k">05</span><h2 id="s5-title">Perancangan Kewangan</h2></div>
        <div class="stack">
          <fieldset class="field" data-field="fin_plan">
            <legend>Adakah pasukan anda mempunyai perancangan kewangan bagi menyertai kejohanan pada tahun 2027? <span class="req">*</span></legend>
            <?= $radio('fin_plan', Options::FIN_PLAN, $data['fin_plan']) ?>
            <span class="err-msg" id="err-fin_plan"></span>
          </fieldset>
          <fieldset class="field" data-field="fin_sources">
            <legend>Apakah sumber pembiayaan utama pasukan anda? <span class="req">*</span> <span class="opt">Boleh pilih lebih daripada satu</span></legend>
            <div class="choices">
              <?php foreach (Options::FIN_SOURCES as $k => $l): ?>
                <label class="choice"><input type="checkbox" name="fin_sources" value="<?= e($k) ?>" <?= in_array($k, $data['fin_sources'], true) ? 'checked' : '' ?>> <span><?= e($l) ?></span></label>
              <?php endforeach; ?>
            </div>
            <span class="err-msg" id="err-fin_sources"></span>
          </fieldset>
          <div class="field" data-field="fin_other" id="fin-other-wrap" hidden>
            <label for="fin_other">Nyatakan sumber lain <span class="req">*</span></label>
            <input class="input" id="fin_other" name="fin_other" maxlength="150" value="<?= e($data['fin_other']) ?>">
            <span class="err-msg" id="err-fin_other"></span>
          </div>
        </div>
      </section>

      <!-- STEP 6 -->
      <section class="panel" data-step="6" aria-labelledby="s6-title" hidden>
        <div class="panel-head"><span class="k">06</span><h2 id="s6-title">Semakan dan Pengakuan</h2></div>
        <div class="review" id="review"></div>
        <fieldset class="decl" data-field="declarations">
          <legend>Pengakuan <span class="req">*</span></legend>
          <?php foreach (Options::DECLARATIONS as $n => $text): ?>
            <label class="choice"><input type="checkbox" name="decl" value="<?= $n ?>"> <span><?= e($text) ?></span></label>
          <?php endforeach; ?>
          <span class="hint"><a href="<?= e(url('privasi')) ?>" target="_blank" rel="noopener">Baca Polisi Privasi</a></span>
          <span class="err-msg" id="err-declarations"></span>
        </fieldset>
        <div class="alert err mt-16" id="submit-error" role="alert" hidden></div>
      </section>
    </form>
  </div>
</div>

<div class="form-foot">
  <div class="wrap">
    <button type="button" class="btn btn-ghost" id="btn-prev" disabled>Sebelumnya</button>
    <span class="spacer meta" id="foot-meta">Langkah 1 / 6</span>
    <button type="button" class="btn btn-primary" id="btn-next">Seterusnya</button>
    <button type="button" class="btn btn-accent" id="btn-submit" hidden><?= $data['status'] === 'amending' ? 'Hantar Pembetulan' : 'Hantar Profil' ?></button>
  </div>
</div>

<!-- Achievement record template -->
<template id="tpl-ach">
  <article class="ach-card">
    <header><b data-title>Rekod</b><span class="spacer"></span><button type="button" class="btn btn-danger btn-sm" data-remove><?= icon('trash') ?> Buang</button></header>
    <div class="grid-2">
      <div class="field full"><label>Nama kejohanan <span class="req">*</span></label><input class="input" data-k="name" maxlength="120"><span class="err-msg" data-err="name"></span></div>
      <div class="field"><label>Tahun kejohanan <span class="req">*</span></label><select class="input" data-k="year"></select><span class="err-msg" data-err="year"></span></div>
      <div class="field"><label>Nama penganjur <span class="opt">Pilihan</span></label><input class="input" data-k="organizer" maxlength="120"></div>
      <div class="field"><label>Pencapaian <span class="req">*</span></label><select class="input" data-k="result"></select><span class="err-msg" data-err="result"></span></div>
      <div class="field" data-other hidden><label>Nyatakan pencapaian <span class="req">*</span></label><input class="input" data-k="result_other" maxlength="120"><span class="err-msg" data-err="result_other"></span></div>
      <div class="field full"><label>Butiran bahagian / kategori <span class="opt">Pilihan</span></label><input class="input" data-k="detail" maxlength="150" placeholder="Contoh: Kategori Terbuka, Divisyen 2"></div>
      <div class="field full"><label>Pautan bukti <span class="opt">Pilihan</span></label><input class="input" data-k="proof_url" type="url" inputmode="url" maxlength="500" placeholder="https://"><span class="err-msg" data-err="proof_url"></span></div>
      <div class="field full">
        <span class="label">Bukti pencapaian <span class="opt">Pilihan · maksimum 3 fail · JPG/PNG/PDF · 5 MB</span></span>
        <label class="drop" data-upload="evidence"><?= icon('upload') ?><span>Pilih fail</span><input type="file" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" multiple></label>
        <div class="files" data-files></div>
      </div>
    </div>
  </article>
</template>

<dialog id="dlg-confirm">
  <div class="dlg">
    <h2 data-title>Sahkan</h2>
    <p class="muted" data-msg></p>
    <div class="row"><button type="button" class="btn btn-ghost btn-sm" data-no>Batal</button><button type="button" class="btn btn-danger btn-sm" data-yes>Teruskan</button></div>
  </div>
</dialog>

<dialog id="dlg-email">
  <div class="dlg">
    <h2>Tukar E-mel</h2>
    <div class="stack" data-stage="1">
      <div class="field"><label for="new_email">Alamat e-mel baharu</label><input class="input" id="new_email" type="email" maxlength="254"></div>
      <span class="err-msg" id="err-new_email"></span>
      <div class="row"><button type="button" class="btn btn-ghost btn-sm" data-close>Batal</button><button type="button" class="btn btn-primary btn-sm" id="email-send">Hantar Kod</button></div>
    </div>
    <div class="stack" data-stage="2" hidden>
      <p class="small muted">Masukkan kod yang dihantar ke alamat e-mel baharu.</p>
      <div class="field"><label for="email_code">Kod pengesahan</label><input class="input otp-input" id="email_code" inputmode="numeric" maxlength="6" autocomplete="one-time-code"></div>
      <span class="err-msg" id="err-email_code"></span>
      <div class="row"><button type="button" class="btn btn-ghost btn-sm" data-close>Batal</button><button type="button" class="btn btn-primary btn-sm" id="email-verify">Sahkan</button></div>
    </div>
  </div>
</dialog>

<dialog id="dlg-dispute">
  <div class="dlg">
    <h2>Mohon Semakan Penganjur</h2>
    <p class="small muted">Profil bagi sekolah dan kategori ini telah dikemukakan. Nyatakan secara ringkas sebab permohonan semakan.</p>
    <textarea class="input" id="dispute_msg" maxlength="1000" rows="4"></textarea>
    <div class="row"><button type="button" class="btn btn-ghost btn-sm" data-close>Batal</button><button type="button" class="btn btn-primary btn-sm" id="dispute-send">Hantar</button></div>
  </div>
</dialog>
