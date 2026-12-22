/* Admin UI helpers (CSP-safe: no inline styles/scripts). */
(function () {
  'use strict';

  // Mobile navigation drawer
  var side = document.getElementById('adm-side');
  var toggle = document.querySelector('[data-nav-toggle]');
  var backdrop = document.querySelector('.nav-backdrop');
  function setNav(open) {
    if (!side) return;
    side.classList.toggle('open', open);
    document.body.classList.toggle('nav-open', open);
    if (backdrop) backdrop.hidden = !open;
    if (toggle) toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) { var cur = side.querySelector('[aria-current="page"]') || side.querySelector('a'); if (cur) cur.focus({ preventScroll: true }); }
  }
  if (toggle) toggle.addEventListener('click', function () { setNav(!side.classList.contains('open')); });
  document.querySelectorAll('[data-nav-close]').forEach(function (b) { b.addEventListener('click', function () { setNav(false); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && side && side.classList.contains('open')) { setNav(false); if (toggle) toggle.focus(); } });
  document.querySelectorAll('[data-w]').forEach(function (el) { el.style.width = Math.max(0, Math.min(100, Number(el.getAttribute('data-w')))) + '%'; });
  document.querySelectorAll('[data-h]').forEach(function (el) { el.style.height = Math.max(2, Math.min(100, Number(el.getAttribute('data-h')))) + '%'; });

  // Show reason field only when "tidak_sah" is chosen.
  document.querySelectorAll('select[data-verify]').forEach(function (sel) {
    var reason = sel.form.querySelector('[name="reason"]');
    function sync() { if (reason) { reason.required = sel.value === 'tidak_sah' || sel.value === 'tidak_dapat'; } }
    sel.addEventListener('change', sync); sync();
  });

  // Live weight total on criteria page.
  var wInputs = document.querySelectorAll('input[data-weight]');
  var wTotal = document.getElementById('weight-total');
  function sum() {
    var t = 0; wInputs.forEach(function (i) { t += Number(i.value) || 0; });
    if (wTotal) { wTotal.textContent = t.toFixed(2) + '%'; wTotal.className = 'pill ' + (Math.abs(t - 100) < 0.001 ? 'ok' : 'bad'); }
  }
  wInputs.forEach(function (i) { i.addEventListener('input', sum); }); if (wInputs.length) sum();

  // Assessment live total.
  var scoreForm = document.getElementById('score-form');
  if (scoreForm) {
    var out = document.getElementById('live-total');
    var calc = function () {
      var t = 0;
      scoreForm.querySelectorAll('[data-crit]').forEach(function (row) {
        var w = Number(row.getAttribute('data-weight'));
        var c = row.querySelector('input[type=radio]:checked');
        if (c) t += Number(c.value) / 5 * w;
      });
      out.textContent = t.toFixed(2);
    };
    scoreForm.addEventListener('change', calc); calc();
  }

  // Email composer: keep preview in sync when requested.
  var prevBtn = document.getElementById('btn-preview');
  if (prevBtn) {
    prevBtn.addEventListener('click', function () {
      var f = document.getElementById('email-form');
      var old = [f.action, f.target];
      f.action = prevBtn.getAttribute('data-action'); f.target = 'preview-frame';
      f.submit();
      f.action = old[0]; f.target = old[1];
    });
  }
})();
