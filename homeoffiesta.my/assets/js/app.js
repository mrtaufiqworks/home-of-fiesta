/* Home of FIESTA — shared UI (theme, countdown, double-submit guard, toast). No personal data is stored client-side. */
(function () {
  'use strict';

  // Theme: only the preference ("dark"/"light") is stored.
  var root = document.documentElement;
  var btn = document.querySelector('[data-theme-toggle]');
  if (btn) {
    btn.addEventListener('click', function () {
      var cur = root.getAttribute('data-theme') ||
        (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
      var next = cur === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      try { localStorage.setItem('hof-theme', next); } catch (e) { /* ignore */ }
    });
  }

  // Display-only countdown (the server enforces the real period).
  document.querySelectorAll('[data-countdown]').forEach(function (el) {
    var target = Date.parse(el.getAttribute('data-countdown'));
    if (isNaN(target)) return;
    var parts = {};
    el.querySelectorAll('[data-u]').forEach(function (b) { parts[b.getAttribute('data-u')] = b; });
    var reloaded = false;
    function pad(n) { return n < 10 ? '0' + n : String(n); }
    function tick() {
      var diff = Math.max(0, Math.floor((target - Date.now()) / 1000));
      parts.d.textContent = Math.floor(diff / 86400);
      parts.h.textContent = pad(Math.floor(diff % 86400 / 3600));
      parts.m.textContent = pad(Math.floor(diff % 3600 / 60));
      parts.s.textContent = pad(diff % 60);
      if (diff === 0 && !reloaded) {
        reloaded = true;
        setTimeout(function () { location.reload(); }, 2500);
      }
    }
    tick();
    setInterval(tick, 1000);
  });

  // Prevent double submission of classic forms.
  document.querySelectorAll('form[data-once]').forEach(function (f) {
    f.addEventListener('submit', function () {
      setTimeout(function () {
        f.querySelectorAll('button[type="submit"]').forEach(function (b) { b.disabled = true; });
      }, 0);
    });
  });

  // Confirmation for dangerous admin actions.
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!window.confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
    });
  });

  // OTP input: digits only.
  document.querySelectorAll('.otp-input').forEach(function (i) {
    i.addEventListener('input', function () { i.value = i.value.replace(/\D/g, '').slice(0, 6); });
  });

  window.HOF = window.HOF || {};
  window.HOF.toast = function (msg, ms) {
    var t = document.createElement('div');
    t.className = 'toast';
    t.setAttribute('role', 'status');
    t.textContent = msg;
    document.body.appendChild(t);
    setTimeout(function () { t.remove(); }, ms || 3200);
  };
})();
