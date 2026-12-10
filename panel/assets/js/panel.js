/* JOMA Studio — تعاملات سبک، بدون وابستگی بیرونی */
(function () {
  'use strict';

  // کپی محتوا
  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest('[data-copy]');
    if (!btn) return;
    var sel = btn.getAttribute('data-copy');
    var el = sel ? document.querySelector(sel) : null;
    if (!el) return;
    var text = el.dataset.raw ? el.dataset.raw : (el.innerText || el.textContent || '');
    var done = function () {
      var old = btn.textContent;
      btn.textContent = 'کپی شد ✓';
      setTimeout(function () { btn.textContent = old; }, 1400);
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(done, fallback);
    } else {
      fallback();
    }
    function fallback() {
      var ta = document.createElement('textarea');
      ta.value = text;
      ta.setAttribute('readonly', '');
      ta.style.position = 'fixed';
      ta.style.opacity = '0';
      document.body.appendChild(ta);
      ta.select();
      try { document.execCommand('copy'); done(); } catch (e) { /* بی‌صدا */ }
      document.body.removeChild(ta);
    }
  });

  // دانلود SVG از inline
  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest('[data-download-svg]');
    if (!btn) return;
    var wrap = document.querySelector(btn.getAttribute('data-download-svg'));
    if (!wrap) return;
    var svg = wrap.querySelector('svg');
    if (!svg) return;
    var blob = new Blob([svg.outerHTML], { type: 'image/svg+xml;charset=utf-8' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = (btn.getAttribute('data-filename') || 'joma-design') + '.svg';
    document.body.appendChild(a);
    a.click();
    setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
  });

  // تأیید عملیات مخرب
  document.addEventListener('submit', function (ev) {
    var form = ev.target;
    if (form.matches('[data-confirm]')) {
      var msg = form.getAttribute('data-confirm') || 'مطمئن هستید؟';
      if (!window.confirm(msg)) {
        ev.preventDefault();
      }
    }
  });

  // پیش‌نمایش زنده بنر: عنوان و فراخوان را روی SVG بازنویسی نمی‌کنیم؛
  // به‌جای آن شمارنده کاراکتر نمایش داده می‌شود.
  document.querySelectorAll('[data-count-for]').forEach(function (input) {
    var out = document.querySelector(input.getAttribute('data-count-for'));
    if (!out) return;
    var upd = function () { out.textContent = String(input.value.length); };
    input.addEventListener('input', upd);
    upd();
  });
})();
