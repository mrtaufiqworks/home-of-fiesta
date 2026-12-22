/* ASF2027 Team Profiling — multi-step form controller.
 * All data is saved server-side (no LocalStorage/IndexedDB). All validation is repeated on the server.
 * Untrusted text is only ever written with textContent / value (never innerHTML). */
(function () {
  'use strict';

  var cfgEl = document.getElementById('pf-config');
  if (!cfgEl) return;
  var cfg = JSON.parse(cfgEl.textContent);
  var form = document.getElementById('pf');
  var data = cfg.data;
  var rowVersion = data.row_version;
  var step = 1;
  var TOTAL = 6;
  var TITLES = ['Maklumat Pasukan', 'Maklumat Ketua Pasukan', 'Profil dan Pencapaian', 'Kesiapsiagaan Pasukan', 'Perancangan Kewangan', 'Semakan dan Pengakuan'];
  var FIELD_STEP = {
    team_name: 1, school_id: 1, category: 1, founded_year: 1, instagram: 1,
    captain_name: 2, captain_phone: 2,
    background: 3, active_players: 3, activity_level: 3, asf_experience: 3, comp_experience: 3, achievements: 3,
    readiness: 4, motivation: 4, commitment: 4, constraints: 4,
    fin_plan: 5, fin_sources: 5, fin_other: 5, declarations: 6
  };
  var MAX_BYTES = 5 * 1024 * 1024;
  var idemKey = randomKey();
  var dirty = false;
  var saveTimer = null;
  var queue = Promise.resolve();
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var statusEl = $('#save-status');

  function randomKey() {
    var a = new Uint8Array(18);
    (window.crypto || window.msCrypto).getRandomValues(a);
    return Array.prototype.map.call(a, function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
  }
  function toast(m) { if (window.HOF && HOF.toast) HOF.toast(m); }
  function setStatus(state, text) { statusEl.setAttribute('data-state', state); statusEl.textContent = text; }

  // ------------------------------------------------------------------ API (serialised)
  function request(path, body) {
    return fetch(cfg.base + path, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': cfg.csrf },
      body: JSON.stringify(body || {})
    }).then(function (r) {
      if (r.status === 401) { location.href = cfg.base + 'asf2027/profiling/masuk'; throw new Error('auth'); }
      return r.json().catch(function () { return { ok: false, error: 'Ralat rangkaian.' }; }).then(function (j) { j._status = r.status; return j; });
    });
  }
  function enqueue(fn) {
    var p = queue.then(fn, fn);
    queue = p.catch(function () {});
    return p;
  }
  function api(path, body) {
    return enqueue(function () {
      return request(path, body).then(function (j) {
        if (j.row_version) rowVersion = j.row_version;
        if (j.file && j.file.row_version) rowVersion = j.file.row_version;
        return j;
      });
    });
  }

  // ------------------------------------------------------------------ Collect
  function radio(name) { var el = $('input[name="' + name + '"]:checked', form); return el ? el.value : null; }
  function val(id) { var el = document.getElementById(id); return el ? el.value : ''; }
  function collect() {
    var d = {
      team_name: val('team_name').trim().toUpperCase(),
      founded_year: data.founded_year || '',
      instagram: val('instagram').trim(),
      captain_name: val('captain_name').trim().toUpperCase(),
      captain_phone: val('captain_phone').trim(),
      background: val('background'),
      active_players: val('active_players'),
      activity_level: radio('activity_level'),
      asf_experience: radio('asf_experience'),
      comp_experience: radio('comp_experience'),
      readiness: radio('readiness'),
      motivation: val('motivation'),
      commitment: radio('commitment'),
      constraints: val('constraints'),
      fin_plan: radio('fin_plan'),
      fin_sources: $$('input[name="fin_sources"]:checked', form).map(function (i) { return i.value; }),
      fin_other: val('fin_other'),
      achievements: $$('.ach-card').map(function (c) {
        var o = { id: c.getAttribute('data-id') };
        $$('[data-k]', c).forEach(function (i) { o[i.getAttribute('data-k')] = i.value; });
        return o;
      })
    };
    if (!cfg.locked) { d.school_id = data.school_id || ''; d.category = radio('category'); }
    return d;
  }

  // ------------------------------------------------------------------ Save
  function scheduleSave() {
    dirty = true;
    setStatus('saving', 'Menyimpan…');
    clearTimeout(saveTimer);
    saveTimer = setTimeout(function () { save(0); }, 1200);
  }
  function save(validateStep, extra) {
    clearTimeout(saveTimer);
    var payload = collect();
    if (extra) Object.keys(extra).forEach(function (k) { payload[k] = extra[k]; });
    dirty = false;
    setStatus('saving', 'Menyimpan…');
    return enqueue(function () {
      return request('api/profil/simpan', { row_version: rowVersion, data: payload, validate_step: validateStep || 0 });
    }).then(function (j) {
      if (j.ok) {
        rowVersion = j.row_version;
        setStatus('ok', 'Disimpan ' + j.saved_at);
        updateStatusPill(j.status);
      } else if (j._status === 409 && j.code === 'stale') {
        setStatus('error', 'Tidak disimpan');
        toast(j.error);
      } else if (j._status === 409 && j.code === 'confirm_discard') {
        setStatus('ok', 'Disimpan');
      } else {
        setStatus('error', j.error || 'Tidak disimpan');
      }
      return j;
    }).catch(function () {
      dirty = true;
      setStatus('error', 'Tiada sambungan. Cuba lagi.');
      return { ok: false };
    });
  }
  function updateStatusPill(status) {
    var pill = $('#status-pill');
    if (!pill || !status) return;
    if (status === 'amending') {
      pill.className = 'pill warn'; pill.textContent = 'Pembetulan diperlukan';
      $('#btn-submit').textContent = 'Hantar Pembetulan';
    }
  }
  // Clear a field's error message as soon as the person changes that field.
  function clearFieldError(t) {
    var card = t.closest('.ach-card'), wrap = t.closest('[data-field]');
    if (card && t.getAttribute('data-k')) { var m = card.querySelector('[data-err="' + t.getAttribute('data-k') + '"]'); if (m) m.textContent = ''; }
    else if (wrap) { var e = document.getElementById('err-' + wrap.getAttribute('data-field')); if (e) e.textContent = ''; }
    t.removeAttribute('aria-invalid');
  }
  form.addEventListener('input', function (e) { clearFieldError(e.target); if (!e.target.closest('[data-upload]')) scheduleSave(); });
  form.addEventListener('change', function (e) {
    clearFieldError(e.target);
    if (e.target.type === 'file' || e.target.name === 'comp_experience') return;
    scheduleSave();
  });
  window.addEventListener('beforeunload', function (e) {
    if (dirty) { e.preventDefault(); e.returnValue = ''; }
  });

  // ------------------------------------------------------------------ Errors
  function clearErrors(scope) {
    $$('.err-msg', scope || form).forEach(function (m) { m.textContent = ''; });
    $$('[aria-invalid]', scope || form).forEach(function (i) { i.removeAttribute('aria-invalid'); });
  }
  function showErrors(errors) {
    var first = null;
    Object.keys(errors || {}).forEach(function (k) {
      var msg = errors[k], el = null, input = null;
      if (k.indexOf('ach.') === 0) {
        var parts = k.split('.');
        var card = $('.ach-card[data-id="' + parts[1] + '"]');
        if (card) { el = $('[data-err="' + parts[2] + '"]', card); input = $('[data-k="' + parts[2] + '"]', card); }
      } else {
        el = document.getElementById('err-' + k);
        var wrap = $('[data-field="' + k + '"]');
        input = wrap ? $('input:not([type=hidden]), select, textarea', wrap) : null;
      }
      if (el) el.textContent = msg;
      if (input) { input.setAttribute('aria-invalid', 'true'); if (!first) first = input; }
    });
    if (first) { first.focus({ preventScroll: true }); first.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
  }

  // ------------------------------------------------------------------ Steps
  function go(n) {
    step = Math.max(1, Math.min(TOTAL, n));
    $$('[data-step]', form).forEach(function (s) { s.hidden = Number(s.getAttribute('data-step')) !== step; });
    $$('[data-goto]').forEach(function (b) {
      var k = Number(b.getAttribute('data-goto'));
      if (k === step) b.setAttribute('aria-current', 'step'); else b.removeAttribute('aria-current');
    });
    var pct = Math.round(step / TOTAL * 100) + '%';
    ['#sm-bar', '#nav-bar'].forEach(function (s) { var b = $(s); if (b) b.style.width = pct; });
    $('#sm-title').textContent = TITLES[step - 1];
    $('#sm-count').textContent = step + ' / ' + TOTAL;
    $('#nav-count').textContent = 'Langkah ' + step + ' daripada ' + TOTAL;
    $('#foot-meta').textContent = 'Langkah ' + step + ' / ' + TOTAL;
    $('#btn-prev').disabled = step === 1;
    $('#btn-next').hidden = step === TOTAL;
    $('#btn-submit').hidden = step !== TOTAL;
    if (step === TOTAL) renderReview();
    window.scrollTo({ top: 0, behavior: 'smooth' });
    var h = $('[data-step="' + step + '"] h2');
    if (h) { h.setAttribute('tabindex', '-1'); h.focus({ preventScroll: true }); }
  }
  function markStep(n, ok) {
    var b = $('[data-goto="' + n + '"]');
    if (!b) return;
    b.classList.toggle('done', !!ok);
    b.classList.toggle('bad', ok === false);
  }
  $('#btn-next').addEventListener('click', function () {
    var btn = this;
    btn.disabled = true;
    clearErrors($('[data-step="' + step + '"]'));
    save(step).then(function (j) {
      btn.disabled = false;
      if (!j.ok) return;
      if (j.valid) { markStep(step, true); go(step + 1); }
      else { markStep(step, false); showErrors(j.errors); }
    });
  });
  $('#btn-prev').addEventListener('click', function () { if (dirty) save(0); go(step - 1); });
  $$('[data-goto]').forEach(function (b) {
    b.addEventListener('click', function () { if (dirty) save(0); go(Number(b.getAttribute('data-goto'))); });
  });

  // ------------------------------------------------------------------ Combobox
  function norm(s) { return String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
  function combo(input, list, items, onPick) {
    var active = -1, shown = [];
    function close() { list.hidden = true; input.setAttribute('aria-expanded', 'false'); active = -1; }
    function render() {
      var q = norm(input.value).trim();
      shown = items.filter(function (it) { return !q || norm(it.label).indexOf(q) !== -1; }).slice(0, 60);
      list.textContent = '';
      if (!shown.length) {
        var li = document.createElement('li'); li.className = 'empty'; li.textContent = 'Tiada padanan'; list.appendChild(li);
      }
      shown.forEach(function (it, i) {
        var li = document.createElement('li');
        li.setAttribute('role', 'option'); li.id = list.id + '-o' + i;
        var s = document.createElement('span'); s.textContent = it.label; li.appendChild(s);
        if (it.sub) { var sm = document.createElement('small'); sm.textContent = it.sub; li.appendChild(sm); }
        li.addEventListener('mousedown', function (e) { e.preventDefault(); pick(it); });
        list.appendChild(li);
      });
      list.hidden = false; input.setAttribute('aria-expanded', 'true');
    }
    function highlight() {
      $$('li[role=option]', list).forEach(function (li, i) { li.setAttribute('aria-selected', i === active ? 'true' : 'false'); if (i === active) li.scrollIntoView({ block: 'nearest' }); });
      if (active >= 0) input.setAttribute('aria-activedescendant', list.id + '-o' + active); else input.removeAttribute('aria-activedescendant');
    }
    function pick(it) { input.value = it.label; close(); onPick(it); }
    if (input.readOnly) return;
    input.addEventListener('focus', render);
    input.addEventListener('input', render);
    input.addEventListener('keydown', function (e) {
      if (list.hidden && (e.key === 'ArrowDown' || e.key === 'Enter')) { render(); }
      if (e.key === 'ArrowDown') { active = Math.min(shown.length - 1, active + 1); highlight(); e.preventDefault(); }
      else if (e.key === 'ArrowUp') { active = Math.max(0, active - 1); highlight(); e.preventDefault(); }
      else if (e.key === 'Enter') { if (active >= 0 && shown[active]) { pick(shown[active]); } e.preventDefault(); }
      else if (e.key === 'Escape') { close(); }
    });
    input.addEventListener('blur', function () { setTimeout(close, 120); });
  }

  // School
  var schoolMeta = $('#school_meta');
  function renderSchoolMeta(s) {
    schoolMeta.textContent = '';
    if (!s) return;
    [s.t || s.school_type, s.s || s.state].forEach(function (v) {
      if (!v) return;
      var p = document.createElement('span'); p.className = 'pill info plain'; p.textContent = v; schoolMeta.appendChild(p);
    });
  }
  var schools = cfg.schools.map(function (s) { return { label: s.name, sub: [s.t, s.s].filter(Boolean).join(' · '), value: s.id, raw: s }; });
  var schoolInput = $('#school_input');
  combo(schoolInput, $('#school_list'), schools, function (it) { data.school_id = it.value; renderSchoolMeta(it.raw); scheduleSave(); });
  schoolInput.addEventListener('blur', function () {
    setTimeout(function () {
      var match = schools.filter(function (s) { return s.value === data.school_id; })[0];
      if (!schoolInput.value.trim()) { if (data.school_id) { data.school_id = null; renderSchoolMeta(null); scheduleSave(); } }
      else if (match && schoolInput.value !== match.label) { schoolInput.value = match.label; }
      else if (!match) { schoolInput.value = ''; }
    }, 150);
  });
  if (data.school) renderSchoolMeta(data.school);
  if (!schools.length) { $('#err-school_id').textContent = 'Senarai sekolah belum tersedia. Sila hubungi penganjur.'; }

  // Year
  var years = [];
  for (var y = cfg.yearNow; y >= 1950; y--) years.push({ label: String(y), value: y });
  var yearInput = $('#year_input');
  combo(yearInput, $('#year_list'), years, function (it) { data.founded_year = it.value; scheduleSave(); });
  yearInput.addEventListener('blur', function () {
    setTimeout(function () {
      var v = parseInt(yearInput.value, 10);
      if (v >= 1950 && v <= cfg.yearNow) { if (data.founded_year !== v) { data.founded_year = v; scheduleSave(); } yearInput.value = String(v); }
      else if (yearInput.value.trim() === '') { data.founded_year = null; }
      else { yearInput.value = data.founded_year ? String(data.founded_year) : ''; }
    }, 150);
  });

  // ------------------------------------------------------------------ Field helpers
  ['team_name', 'captain_name'].forEach(function (id) {
    var el = document.getElementById(id);
    el.addEventListener('blur', function () { el.value = el.value.toUpperCase().replace(/\s+/g, ' ').trim(); });
  });
  var phone = $('#captain_phone');
  phone.addEventListener('blur', function () {
    var d = phone.value.replace(/[^\d+]/g, '');
    if (/^\+?60/.test(d)) d = '0' + d.replace(/^\+?60/, '');
    if (/^01\d{8}$/.test(d)) phone.value = d.slice(0, 3) + '-' + d.slice(3, 6) + ' ' + d.slice(6);
    else if (/^01\d{9}$/.test(d)) phone.value = d.slice(0, 3) + '-' + d.slice(3, 7) + ' ' + d.slice(7);
  });
  function words(s) { s = s.trim(); return s ? s.split(/\s+/).length : 0; }
  $$('textarea[data-words]').forEach(function (t) {
    var max = Number(t.getAttribute('data-words'));
    var c = $('[data-counter-for="' + t.id + '"]');
    function upd() { var n = words(t.value); c.textContent = n + ' / ' + max + ' patah perkataan'; c.classList.toggle('over', n > max); }
    t.addEventListener('input', upd); upd();
  });

  // Financial sources (exclusive "Masih dalam perancangan", "Lain-lain" detail)
  function syncFin(changed) {
    var boxes = $$('input[name="fin_sources"]', form);
    if (changed && changed.checked) {
      if (changed.value === 'perancangan') boxes.forEach(function (b) { if (b !== changed) b.checked = false; });
      else boxes.forEach(function (b) { if (b.value === 'perancangan') b.checked = false; });
    }
    var other = boxes.filter(function (b) { return b.value === 'lain' && b.checked; }).length > 0;
    $('#fin-other-wrap').hidden = !other;
  }
  $$('input[name="fin_sources"]', form).forEach(function (b) { b.addEventListener('change', function () { syncFin(b); }); });
  syncFin(null);

  // ------------------------------------------------------------------ Confirm dialog
  function confirmDlg(title, msg, yes) {
    var d = $('#dlg-confirm');
    $('[data-title]', d).textContent = title;
    $('[data-msg]', d).textContent = msg;
    $('[data-yes]', d).textContent = yes || 'Teruskan';
    return new Promise(function (resolve) {
      function done(v) { d.close(); $('[data-yes]', d).onclick = $('[data-no]', d).onclick = null; resolve(v); }
      $('[data-yes]', d).onclick = function () { done(true); };
      $('[data-no]', d).onclick = function () { done(false); };
      d.addEventListener('cancel', function () { resolve(false); }, { once: true });
      d.showModal();
    });
  }
  $$('dialog [data-close]').forEach(function (b) { b.addEventListener('click', function () { b.closest('dialog').close(); }); });

  // ------------------------------------------------------------------ Achievements
  var achList = $('#ach-list'), achBlock = $('#ach-block'), tpl = $('#tpl-ach');
  function fillSelect(sel, items, placeholder) {
    var o = document.createElement('option'); o.value = ''; o.textContent = placeholder; sel.appendChild(o);
    items.forEach(function (it) { var op = document.createElement('option'); op.value = it[0]; op.textContent = it[1]; sel.appendChild(op); });
  }
  function renumber() {
    $$('.ach-card', achList).forEach(function (c, i) { $('[data-title]', c).textContent = 'Rekod ' + (i + 1); });
    var n = $$('.ach-card', achList).length;
    $('#ach-count').textContent = n + ' / ' + cfg.maxAch;
    $('#ach-add').disabled = n >= cfg.maxAch;
  }
  function addCard(a) {
    var node = tpl.content.firstElementChild.cloneNode(true);
    node.setAttribute('data-id', a.id);
    var yrs = []; for (var y = cfg.yearNow; y >= 1990; y--) yrs.push([String(y), String(y)]);
    fillSelect($('[data-k="year"]', node), yrs, 'Pilih tahun');
    fillSelect($('[data-k="result"]', node), Object.keys(cfg.opts.results).map(function (k) { return [k, cfg.opts.results[k]]; }), 'Pilih pencapaian');
    ['name', 'year', 'organizer', 'result', 'result_other', 'detail', 'proof_url'].forEach(function (k) {
      var el = $('[data-k="' + k + '"]', node); if (el && a[k] != null) el.value = String(a[k]);
    });
    var other = $('[data-other]', node), resSel = $('[data-k="result"]', node);
    function syncOther() { other.hidden = resSel.value !== 'lain'; }
    resSel.addEventListener('change', syncOther); syncOther();
    // labels ↔ inputs
    $$('.field', node).forEach(function (f, i) {
      var lab = $('label', f), inp = $('[data-k]', f);
      if (lab && inp) { var id = 'a' + a.id.slice(0, 8) + '-' + i; inp.id = id; lab.htmlFor = id; }
    });
    $('[data-remove]', node).addEventListener('click', function () {
      confirmDlg('Buang rekod?', 'Rekod kejohanan dan bukti yang dimuat naik akan dibuang.', 'Buang').then(function (ok) {
        if (!ok) return;
        api('api/pencapaian/padam', { id: a.id }).then(function (j) {
          if (j.ok) { node.remove(); renumber(); toast('Rekod dibuang.'); } else toast(j.error);
        });
      });
    });
    var filesBox = $('[data-files]', node);
    (a.files || []).forEach(function (f) { filesBox.appendChild(fileItem(f)); });
    bindUpload($('[data-upload]', node), 'evidence', a.id, filesBox, 3);
    achList.appendChild(node);
    renumber();
    return node;
  }
  function addAchievement() {
    if ($$('.ach-card', achList).length >= cfg.maxAch) return;
    var b = $('#ach-add'); b.disabled = true;
    api('api/pencapaian/tambah', {}).then(function (j) {
      b.disabled = false;
      if (j.ok) { var n = addCard({ id: j.id, files: [] }); $('[data-k="name"]', n).focus(); }
      else toast(j.error);
      renumber();
    });
  }
  $('#ach-add').addEventListener('click', addAchievement);
  (data.achievements || []).forEach(addCard);
  function syncComp(initial) {
    var v = radio('comp_experience');
    achBlock.hidden = v !== 'Y';
    if (v === 'Y' && !initial && !$$('.ach-card', achList).length) addAchievement();
  }
  $$('input[name="comp_experience"]', form).forEach(function (r) {
    r.addEventListener('change', function () {
      if (r.value === 'N' && $$('.ach-card', achList).length) {
        confirmDlg('Buang semua rekod kejohanan?', 'Semua rekod kejohanan dan bukti yang telah dimasukkan akan dibuang.', 'Buang').then(function (ok) {
          if (ok) {
            save(0, { confirm_discard: true }).then(function (j) { if (j.ok) { achList.textContent = ''; renumber(); syncComp(); } });
          } else {
            $('input[name="comp_experience"][value="Y"]', form).checked = true;
          }
          syncComp();
        });
        return;
      }
      syncComp();
      scheduleSave();
    });
  });
  syncComp(true);
  renumber();

  // ------------------------------------------------------------------ Uploads
  function fmtSize(b) { return b > 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; }
  function fileItem(f, pending) {
    var row = document.createElement('div'); row.className = 'file-item';
    var th;
    if (f.mime && f.mime.indexOf('image/') === 0 && f.id) {
      th = document.createElement('img'); th.className = 'thumb'; th.alt = ''; th.loading = 'lazy'; th.src = cfg.base + 'fail/' + f.id;
    } else { th = document.createElement('span'); th.className = 'thumb'; th.textContent = pending ? '…' : 'PDF'; }
    row.appendChild(th);
    var mid = document.createElement('div'); mid.className = 'name';
    var nm = document.createElement('div'); nm.textContent = f.name; mid.appendChild(nm);
    var meta = document.createElement('div'); meta.className = 'xs muted'; meta.textContent = f.size ? fmtSize(f.size) : ''; mid.appendChild(meta);
    if (pending) { var bar = document.createElement('div'); bar.className = 'bar'; bar.appendChild(document.createElement('i')); mid.appendChild(bar); }
    row.appendChild(mid);
    if (f.id) {
      var del = document.createElement('button'); del.type = 'button'; del.className = 'icon-btn'; del.setAttribute('aria-label', 'Buang fail ' + f.name);
      del.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg>';
      del.addEventListener('click', function () {
        confirmDlg('Buang fail?', f.name, 'Buang').then(function (ok) {
          if (!ok) return;
          api('api/fail/padam', { id: f.id }).then(function (j) {
            if (j.ok) { row.remove(); if (row.getAttribute('data-kind') === 'logo') { $('#logo-preview').hidden = true; } }
            else toast(j.error);
          });
        });
      });
      row.appendChild(del);
    }
    return row;
  }
  function uploadOne(kind, file, achId, box) {
    var ext = (file.name.split('.').pop() || '').toLowerCase();
    var allowed = kind === 'evidence' ? ['jpg', 'jpeg', 'png', 'pdf'] : ['jpg', 'jpeg', 'png'];
    var item = fileItem({ name: file.name, size: file.size }, true);
    item.setAttribute('data-kind', kind);
    box.appendChild(item);
    function fail(msg) {
      item.classList.add('err');
      $('.xs', item).textContent = msg;
      var x = document.createElement('button'); x.type = 'button'; x.className = 'link-btn xs'; x.textContent = 'Tutup';
      x.addEventListener('click', function () { item.remove(); }); item.appendChild(x);
    }
    if (allowed.indexOf(ext) === -1) { fail(kind === 'evidence' ? 'Hanya JPG, PNG atau PDF.' : 'Hanya JPG atau PNG.'); return Promise.resolve(); }
    if (file.size > MAX_BYTES) { fail('Melebihi 5 MB.'); return Promise.resolve(); }
    return enqueue(function () {
      return new Promise(function (resolve) {
        var fd = new FormData();
        fd.append('kind', kind);
        if (achId) fd.append('achievement_id', achId);
        fd.append('_csrf', cfg.csrf);
        fd.append('file', file);
        var x = new XMLHttpRequest();
        x.open('POST', cfg.base + 'api/fail/muat-naik');
        x.setRequestHeader('X-CSRF-Token', cfg.csrf);
        x.setRequestHeader('Accept', 'application/json');
        x.upload.onprogress = function (e) { if (e.lengthComputable) { var i = $('.bar i', item); if (i) i.style.width = Math.round(e.loaded / e.total * 100) + '%'; } };
        x.onload = function () {
          var j = {}; try { j = JSON.parse(x.responseText); } catch (e) { j = { ok: false, error: 'Ralat pelayan.' }; }
          if (x.status === 401) { location.href = cfg.base + 'asf2027/profiling/masuk'; return; }
          if (j.ok) {
            rowVersion = j.file.row_version;
            var done = fileItem(j.file); done.setAttribute('data-kind', kind);
            if (kind === 'logo') { box.textContent = ''; box.appendChild(done); showLogo(j.file); }
            else if (item.parentNode === box) { box.replaceChild(done, item); }
            else { box.appendChild(done); }
            setStatus('ok', 'Disimpan');
          } else { fail(j.error || 'Muat naik gagal.'); }
          resolve();
        };
        x.onerror = function () { fail('Tiada sambungan.'); resolve(); };
        x.send(fd);
      });
    });
  }
  function bindUpload(drop, kind, achId, box, limit) {
    var input = $('input[type=file]', drop);
    function handle(files) {
      var list = Array.prototype.slice.call(files || []);
      var current = $$('.file-item:not(.err)', box).length;
      if (kind !== 'logo' && current + list.length > limit) { toast('Maksimum ' + limit + ' fail.'); list = list.slice(0, Math.max(0, limit - current)); }
      if (kind === 'logo') list = list.slice(0, 1);
      list.forEach(function (f) { uploadOne(kind, f, achId, box); });
      input.value = '';
    }
    input.addEventListener('change', function () { handle(input.files); });
    drop.addEventListener('dragover', function (e) { e.preventDefault(); drop.classList.add('drag'); });
    drop.addEventListener('dragleave', function () { drop.classList.remove('drag'); });
    drop.addEventListener('drop', function (e) { e.preventDefault(); drop.classList.remove('drag'); handle(e.dataTransfer.files); });
  }
  function showLogo(f) { var img = $('#logo-preview'); img.src = cfg.base + 'fail/' + f.id; img.hidden = false; }
  var logoBox = $('#files-logo');
  if (data.logo) { var li = fileItem(data.logo); li.setAttribute('data-kind', 'logo'); logoBox.appendChild(li); showLogo(data.logo); }
  bindUpload($('[data-upload="logo"]'), 'logo', null, logoBox, 1);
  var docBox = $('#files-document');
  (data.documents || []).forEach(function (f) { docBox.appendChild(fileItem(f)); });
  bindUpload($('[data-upload="document"]'), 'document', null, docBox, 3);

  // ------------------------------------------------------------------ Review
  function label(set, k) { return k && set[k] ? set[k].replace(/\.$/, '') : '—'; }
  function section(title, gotoStep, rows) {
    var s = document.createElement('section');
    var h = document.createElement('h3');
    var t = document.createElement('span'); t.textContent = title; h.appendChild(t);
    var b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-ghost btn-sm'; b.textContent = 'Edit';
    b.addEventListener('click', function () { go(gotoStep); });
    h.appendChild(b); s.appendChild(h);
    var dl = document.createElement('dl');
    rows.forEach(function (r) {
      var dt = document.createElement('dt'); dt.textContent = r[0];
      var dd = document.createElement('dd'); dd.textContent = (r[1] === null || r[1] === undefined || r[1] === '') ? '—' : String(r[1]);
      dl.appendChild(dt); dl.appendChild(dd);
    });
    s.appendChild(dl);
    return s;
  }
  function renderReview() {
    var d = collect(), o = cfg.opts, box = $('#review');
    box.textContent = '';
    var school = cfg.schools.filter(function (s) { return s.id === data.school_id; })[0] || data.school;
    var cat = cfg.locked ? data.category : d.category;
    box.appendChild(section('Maklumat Pasukan', 1, [
      ['Nama pasukan', d.team_name], ['Sekolah', school ? school.name : ''], ['Jenis / Negeri', school ? [school.t || school.school_type, school.s || school.state].filter(Boolean).join(' / ') : ''],
      ['Kategori', label(o.categories, cat)], ['Tahun penubuhan', d.founded_year], ['Instagram', d.instagram], ['Logo', $$('#files-logo .file-item:not(.err)').length ? 'Dimuat naik' : 'Tiada']
    ]));
    box.appendChild(section('Maklumat Ketua Pasukan', 2, [['Nama penuh', d.captain_name], ['Nombor telefon', d.captain_phone], ['E-mel', cfg.email]]));
    var achRows = [['Latar belakang', d.background], ['Pemain aktif', d.active_players], ['Tahap keaktifan', label(o.activity, d.activity_level)],
      ['Pernah menyertai ASF', label(o.yesno, d.asf_experience)], ['Pengalaman kejohanan', label(o.yesno, d.comp_experience)]];
    if (d.comp_experience === 'Y') {
      d.achievements.forEach(function (a, i) {
        var card = $('.ach-card[data-id="' + a.id + '"]');
        var nf = card ? $$('.file-item:not(.err)', card).length : 0;
        achRows.push(['Rekod ' + (i + 1), [a.name || '—', a.year ? '(' + a.year + ')' : '', '— ' + label(o.results, a.result) + (a.result === 'lain' && a.result_other ? ': ' + a.result_other : ''), '· ' + nf + ' bukti'].join(' ')]);
      });
    }
    achRows.push(['Dokumentasi', $$('#files-document .file-item:not(.err)').length + ' imej']);
    box.appendChild(section('Profil dan Pencapaian', 3, achRows));
    box.appendChild(section('Kesiapsiagaan Pasukan', 4, [['Tahap', label(o.readiness, d.readiness)], ['Motivasi', d.motivation], ['Komitmen', label(o.commitment, d.commitment)], ['Kekangan', d.constraints]]));
    box.appendChild(section('Perancangan Kewangan', 5, [['Perancangan', label(o.finPlan, d.fin_plan)],
      ['Sumber', d.fin_sources.map(function (k) { return label(o.finSources, k); }).join(', ') + (d.fin_sources.indexOf('lain') !== -1 && d.fin_other ? ' (' + d.fin_other + ')' : '')]]));
  }

  // ------------------------------------------------------------------ Submit
  $('#btn-submit').addEventListener('click', function () {
    var btn = this, errBox = $('#submit-error');
    errBox.hidden = true; clearErrors();
    var decl = $$('input[name="decl"]:checked', form).map(function (c) { return Number(c.value); });
    if (decl.length !== 5) { showErrors({ declarations: 'Sila tandakan semua pengakuan.' }); return; }
    btn.disabled = true; btn.textContent = 'Menghantar…';
    save(0).then(function () {
      return api('api/profil/hantar', { idempotency_key: idemKey, declarations: decl });
    }).then(function (j) {
      if (j.ok) { dirty = false; location.href = j.redirect; return; }
      btn.disabled = false; btn.textContent = cfg.data.status === 'draft' ? 'Hantar Profil' : 'Hantar Pembetulan';
      if (j.code === 'slot_taken') { $('#dlg-dispute').showModal(); }
      errBox.textContent = j.error || 'Penghantaran gagal.'; errBox.hidden = false;
      if (j.errors) {
        var steps = {};
        Object.keys(j.errors).forEach(function (k) { var f = k.indexOf('ach.') === 0 ? 'achievements' : k; steps[FIELD_STEP[f] || 6] = true; markStep(FIELD_STEP[f] || 6, false); });
        var first = Math.min.apply(null, Object.keys(steps).map(Number));
        if (first < 6) { go(first); }
        setTimeout(function () { showErrors(j.errors); }, 50);
      }
    }).catch(function () { btn.disabled = false; btn.textContent = 'Hantar Profil'; errBox.textContent = 'Tiada sambungan. Sila cuba lagi.'; errBox.hidden = false; });
  });

  // Dispute
  $('#dispute-send').addEventListener('click', function () {
    var msg = $('#dispute_msg').value.trim();
    if (msg.length < 10) { toast('Sila nyatakan sebab dengan lebih jelas.'); return; }
    api('api/profil/pertikaian', { message: msg }).then(function (j) {
      $('#dlg-dispute').close(); toast(j.ok ? j.message : j.error);
    });
  });

  // Email change
  var dlgE = $('#dlg-email');
  $$('[data-open="dlg-email"]').forEach(function (b) {
    b.addEventListener('click', function () {
      $('[data-stage="1"]', dlgE).hidden = false; $('[data-stage="2"]', dlgE).hidden = true;
      $('#new_email').value = ''; $('#email_code').value = ''; clearErrors(dlgE); dlgE.showModal();
    });
  });
  $('#email-send').addEventListener('click', function () {
    request('api/emel/tukar', { email: $('#new_email').value.trim() }).then(function (j) {
      if (j.ok) { $('[data-stage="1"]', dlgE).hidden = true; $('[data-stage="2"]', dlgE).hidden = false; $('#email_code').focus(); }
      else $('#err-new_email').textContent = j.error;
    });
  });
  $('#email-verify').addEventListener('click', function () {
    request('api/emel/sahkan', { code: $('#email_code').value.trim() }).then(function (j) {
      if (j.ok) { cfg.email = j.email; $('#captain_email').value = j.email; dlgE.close(); toast('Alamat e-mel telah dikemas kini.'); }
      else $('#err-email_code').textContent = j.error;
    });
  });

  // ------------------------------------------------------------------ Correction mode (admin-unlocked fields only)
  var startStep = 1;
  if (Array.isArray(cfg.editable)) {
    var allowed = {};
    cfg.editable.forEach(function (k) { allowed[k] = true; });
    var alias = { comp_experience: 'achievements', fin_other: 'fin_sources', school_id: '-', category: '-' };
    var fixSteps = {};
    $$('[data-field]').forEach(function (w) {
      var k = w.getAttribute('data-field');
      if (k === 'declarations') return;
      var key = alias[k] || k;
      if (allowed[key]) {
        w.classList.add('needs-fix');
        var lab = $('label, legend, .label', w);
        if (lab && !$('.fix-tag', lab)) { var t = document.createElement('span'); t.className = 'fix-tag'; t.textContent = 'Perlu dibetulkan'; lab.appendChild(t); }
        fixSteps[cfg.fieldSteps[key]] = true;
      } else {
        w.classList.add('locked-field');
        $$('input, select, textarea, button', w).forEach(function (i) { i.disabled = true; });
      }
    });
    var link = $('[data-open="dlg-email"]'); if (link) link.hidden = true;
    Object.keys(fixSteps).forEach(function (n) { var b = $('[data-goto="' + n + '"]'); if (b) b.classList.add('has-fix'); });
    var first = Object.keys(fixSteps).map(Number).sort()[0];
    if (first) startStep = first;
    setStatus('ok', 'Mod pembetulan');
  } else {
    setStatus('ok', 'Draf disimpan secara automatik');
  }
  go(startStep);
})();
