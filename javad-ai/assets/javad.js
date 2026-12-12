/* =====================================================================
   Javad AI — منطق رابط گفت‌وگو
   ---------------------------------------------------------------------
   ⚠️ این فایل فقط نمایش است.
      • هیچ کلید API، نام Provider یا آدرس مطلق در آن نیست.
      • هیچ منطق بالینی، تشخیص ریسک یا فیلتر در آن نیست.
      • همهٔ تصمیم‌ها در api/chat.php → lib/pipeline.php گرفته می‌شوند.
      • هیچ متنی در URL نمی‌رود (فقط POST با بدنهٔ JSON).
   ===================================================================== */
(function () {
  'use strict';

  var CFG = window.JAVAD_UI;
  if (!CFG) { return; }

  var root = document.querySelector('.jw-root[data-javad]');
  if (!root) { return; }

  var $ = function (sel) { return root.querySelector(sel); };
  var panel = $('.jw-panel');
  var launcher = $('.jw-launcher');
  var log = $('[data-jw="log"]');
  var form = $('[data-jw="form"]');
  var input = $('[data-jw="input"]');
  var sendBtn = $('[data-jw="send"]');
  var countEl = $('[data-jw="count"]');
  var statusEl = $('[data-jw="status"]');
  var dot = $('[data-jw="dot"]');
  var bar = $('[data-jw="bar"]');

  var busy = false;
  var lastSentAt = 0;
  var greeted = false;

  /* ── ابزارک‌ها ─────────────────────────────────────────────────── */

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) { n.className = cls; }
    if (text !== undefined) { n.textContent = text; }
    return n;
  }

  function fa(n) {
    return String(n).replace(/[0-9]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[+d]; });
  }

  function scrollDown() {
    if (log) { log.scrollTop = log.scrollHeight; }
  }

  function setStatus(text, state) {
    if (statusEl) { statusEl.textContent = text; }
    if (dot) { dot.setAttribute('data-state', state || 'ready'); }
    if (bar) { bar.classList.toggle('is-busy', state === 'busy'); }
  }

  function lock(on) {
    busy = on;
    if (sendBtn) { sendBtn.disabled = on; }
    if (input) { input.disabled = on; }
  }

  /* **پررنگ** به <b> — با textContent، پس HTML تزریق نمی‌شود */
  function inline(node, str) {
    String(str).split(/(\*\*[^*]+\*\*)/g).forEach(function (part) {
      if (!part) { return; }
      if (/^\*\*[^*]+\*\*$/.test(part)) {
        node.appendChild(el('b', null, part.slice(2, -2)));
      } else {
        node.appendChild(document.createTextNode(part));
      }
    });
  }

  function addMsg(kind, text, useInline) {
    var n = el('div', 'jw-msg jw-msg--' + kind);
    if (useInline) { inline(n, text); } else { n.textContent = text; }
    log.appendChild(n);
    scrollDown();
    return n;
  }

  /* ── معرفی ─────────────────────────────────────────────────────── */

  var CHIPS = [
    'چطور نوبت بگیرم؟',
    'جلسهٔ اول چطور است؟',
    'تمرین‌هایم کجاست؟'
  ];

  function greet() {
    if (greeted) { return; }
    greeted = true;

    var intro = el('div', 'jw-intro');

    var top = el('div', 'jw-intro-top');
    var av = el('img', 'jw-intro-owl');
    av.src = CFG.avatar;
    av.alt = '';
    top.appendChild(av);

    var txt = el('div');
    txt.style.minWidth = '0';
    txt.appendChild(el('h2', null, 'سلام، من جغدِ کلینیک هستم'));
    txt.appendChild(el('span', 'jw-intro-role', 'دستیار هوش مصنوعی'));
    top.appendChild(txt);
    intro.appendChild(top);

    intro.appendChild(el('p', null,
      'می‌توانم دربارهٔ خدمات کلینیک، مسیر گرفتن نوبت و تمرین‌هایی که برایت تعیین شده توضیح بدهم. ' +
      'هر سؤالی داری بپرس — لازم نیست از قبل بدانی چه می‌خواهی بگویی.'));

    var chips = el('div', 'jw-chips');
    CHIPS.forEach(function (c) {
      var b = el('button', 'jw-chip', c);
      b.type = 'button';
      b.addEventListener('click', function () {
        if (busy) { return; }
        input.value = c;
        send();
      });
      chips.appendChild(b);
    });
    intro.appendChild(chips);

    log.appendChild(intro);

    addMsg('note',
      'من تشخیص نمی‌دهم و دارو تجویز نمی‌کنم. این گفت‌وگو جایگزین ارزیابی متخصص نیست. ' +
      'اگر وضعیت فوری داری، همین حالا با ۱۲۳ یا ۱۴۸۰ تماس بگیر.', true);

    scrollDown();
  }

  /* ── ارسال ─────────────────────────────────────────────────────── */

  function send() {
    if (busy || CFG.maintenance) { return; }

    var text = (input.value || '').trim();
    if (!text) { return; }

    var now = Date.now();
    if (now - lastSentAt < 400) { return; }   /* محافظ ارسال دوباره */
    lastSentAt = now;

    addMsg('user', text, false);

    input.value = '';
    autoGrow();
    updateCount();
    lock(true);
    setStatus('در حال بررسی سؤال…', 'busy');

    var typing = el('div', 'jw-typing');
    typing.setAttribute('aria-label', 'دستیار در حال نوشتن است');
    typing.appendChild(el('i'));
    typing.appendChild(el('i'));
    typing.appendChild(el('i'));
    log.appendChild(typing);
    scrollDown();

    function done() {
      if (typing.parentNode) { typing.parentNode.removeChild(typing); }
      lock(false);
    }

    fetch(CFG.endpoint, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json; charset=utf-8',
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json'
      },
      body: JSON.stringify({ message: text, csrf: CFG.csrf })
    })
      .then(function (res) {
        return res.json().catch(function () { throw new Error('bad_json'); });
      })
      .then(function (data) {
        done();

        if (!data || typeof data.reply !== 'string') {
          setStatus('پاسخ نامعتبر', 'error');
          addMsg('err', 'پاسخ نامعتبر دریافت شد. لطفاً دوباره تلاش کنید.', false);
          return;
        }
        if (data.ok === false) {
          setStatus('نیاز به توجه', 'error');
          addMsg('err', data.reply, false);
          return;
        }

        if (data.risk === 'crisis') {
          setStatus('کمک فوری در دسترس است', 'ready');
          addMsg('crisis', data.reply, true);
        } else {
          setStatus('آمادهٔ گفت‌وگو', 'ready');
          addMsg('bot', data.reply, true);
        }
      })
      .catch(function () {
        done();
        setStatus('اتصال برقرار نشد', 'error');
        addMsg('err',
          'ارتباط برقرار نشد. اتصال اینترنت را بررسی کنید و دوباره بفرستید. ' +
          'اگر وضعیت فوری داری، با ۱۲۳ یا ۱۴۸۰ تماس بگیر.', false);
      });
  }

  /* ── شمارنده و اندازه ──────────────────────────────────────────── */

  function updateCount() {
    if (!countEl) { return; }
    var n = (input.value || '').length;
    countEl.textContent = fa(n) + ' / ' + fa(CFG.maxlen);
    countEl.classList.toggle('is-near', n > CFG.maxlen * 0.85);
  }

  function autoGrow() {
    if (!input) { return; }
    input.style.height = 'auto';
    input.style.height = Math.min(input.scrollHeight, 132) + 'px';
  }

  /* ── باز و بسته ────────────────────────────────────────────────── */

  function open() {
    root.classList.add('is-open');
    if (launcher) { launcher.setAttribute('aria-expanded', 'true'); }
    greet();
    setStatus(busy ? 'در حال بررسی سؤال…' : 'آمادهٔ گفت‌وگو', busy ? 'busy' : 'ready');
    setTimeout(function () { if (input && !CFG.maintenance) { input.focus(); } }, 130);
  }

  function close() {
    root.classList.remove('is-open');
    if (launcher) {
      launcher.setAttribute('aria-expanded', 'false');
      launcher.focus();
    }
  }

  /* ── رویدادها ──────────────────────────────────────────────────── */

  if (launcher) { launcher.addEventListener('click', open); }

  var closeBtn = $('[data-jw="close"]');
  if (closeBtn) { closeBtn.addEventListener('click', close); }

  if (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      send();
    });
  }

  if (input) {
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
        e.preventDefault();
        send();
      }
    });
    input.addEventListener('input', function () {
      autoGrow();
      updateCount();
    });
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && root.classList.contains('is-open')) {
      close();
    }
  });

  updateCount();
})();
