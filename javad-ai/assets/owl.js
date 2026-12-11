/* =====================================================================
   Javad AI — اسکریپت ماژول «جغد»
   ---------------------------------------------------------------------
   چهره: جغد. موتور: دستیار جواد.
   هیچ کلید، نام Provider یا آدرس API در این فایل نیست و نخواهد بود.
   هیچ متنی در URL نمی‌رود.
   ===================================================================== */
(function () {
  'use strict';

  var root = document.querySelector('.jvowl-root[data-jvowl]');
  if (!root) { return; }

  var cfg = window.JAVAD_OWL_CFG || {};
  var ENDPOINT = cfg.endpoint || 'api/chat.php';
  var CSRF = cfg.csrf || '';

  var panel = root.querySelector('.jvowl-panel');
  var fab = root.querySelector('.jvowl-fab');
  var nudge = root.querySelector('.jvowl-nudge');
  var closeBtn = root.querySelector('.jvowl-close');
  var log = root.querySelector('.jvowl-log');
  var form = root.querySelector('.jvowl-compose');
  var input = root.querySelector('.jvowl-input');
  var sendBtn = root.querySelector('.jvowl-send');

  var busy = false;
  var lastSentAt = 0;
  var typingEl = null;
  var started = false;
  var nudgeTimer = null;

  /* ── ابزارک‌ها ─────────────────────────────────────────────────── */

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) { n.className = cls; }
    if (text !== undefined) { n.textContent = text; }
    return n;
  }

  function scrollDown() {
    log.scrollTop = log.scrollHeight;
  }

  function addMsg(kind, text) {
    var n = el('div', 'jvowl-msg jvowl-msg--' + kind, text);
    log.appendChild(n);
    scrollDown();
    return n;
  }

  function showTyping() {
    if (typingEl) { return; }
    typingEl = el('div', 'jvowl-typing');
    typingEl.setAttribute('aria-label', 'جغد در حال نوشتن است');
    typingEl.appendChild(el('i'));
    typingEl.appendChild(el('i'));
    typingEl.appendChild(el('i'));
    log.appendChild(typingEl);
    scrollDown();
  }

  function hideTyping() {
    if (typingEl && typingEl.parentNode) {
      typingEl.parentNode.removeChild(typingEl);
    }
    typingEl = null;
  }

  function lock(state) {
    busy = state;
    sendBtn.disabled = state;
    input.disabled = state;
    sendBtn.textContent = state ? '…' : '➤';
  }

  function hideNudge() {
    if (nudgeTimer) { clearTimeout(nudgeTimer); nudgeTimer = null; }
    if (nudge && nudge.parentNode) {
      nudge.parentNode.removeChild(nudge);
      nudge = null;
    }
    try { window.localStorage.setItem('jvowl_seen', '1'); } catch (e) { /* حالت خصوصی */ }
  }

  if (nudge && !document.querySelector('.jvowl-root.is-open')) {
    var seen = false;
    try { seen = window.localStorage.getItem('jvowl_seen') === '1'; } catch (e) { seen = false; }
    if (seen) {
      hideNudge();
    } else {
      var closeNudge = nudge.querySelector('button');
      if (closeNudge) { closeNudge.addEventListener('click', hideNudge); }
      nudgeTimer = setTimeout(hideNudge, 12000);
    }
  }

  /* ── شروع گفت‌وگو ──────────────────────────────────────────────── */

  function greet() {
    if (started) { return; }
    started = true;

    addMsg('bot',
      'سلام. من جغدِ کلینیک جواد میربلوکی هستم — یک دستیار هوش مصنوعی، نه خود دکتر.\n' +
      'می‌توانم دربارهٔ خدمات کلینیک، روند گرفتن نوبت، و تمرین‌هایی که برایت تعیین شده توضیح بدهم.\n' +
      'تشخیص نمی‌دهم و دارو تجویز نمی‌کنم. اگر وضعیت فوری داری، همین حالا با اورژانس اجتماعی ۱۲۳ تماس بگیر.'
    );

    var chips = el('div', 'jvowl-chips');
    var items = [
      'چطور نوبت بگیرم؟',
      'تمرین‌هایم را چطور ببینم؟',
      'جلسهٔ اول چطور است؟'
    ];
    items.forEach(function (label) {
      var b = el('button', 'jvowl-chip', label);
      b.type = 'button';
      b.addEventListener('click', function () {
        if (busy) { return; }
        input.value = label;
        submit();
      });
      chips.appendChild(b);
    });
    log.appendChild(chips);
    scrollDown();
  }

  /* ── ارسال ─────────────────────────────────────────────────────── */

  function submit() {
    if (busy) { return; }

    var text = (input.value || '').trim();
    if (!text) { return; }

    var now = Date.now();
    if (now - lastSentAt < 400) { return; }   // ضد ارسال دوباره
    lastSentAt = now;

    addMsg('user', text);
    input.value = '';
    input.style.height = 'auto';
    lock(true);
    showTyping();

    fetch(ENDPOINT, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json; charset=utf-8',
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json'
      },
      credentials: 'same-origin',
      body: JSON.stringify({ message: text, csrf: CSRF })
    })
      .then(function (res) {
        return res.json().catch(function () { throw new Error('bad_json'); });
      })
      .then(function (data) {
        hideTyping();
        lock(false);

        if (!data || typeof data.reply !== 'string') {
          addMsg('err', 'پاسخ نامعتبر دریافت شد. لطفاً دوباره تلاش کنید.');
          return;
        }
        if (data.ok === false) {
          addMsg('err', data.reply);
          return;
        }
        if (data.risk === 'crisis') {
          addMsg('crisis', data.reply);
        } else {
          addMsg('bot', data.reply);
        }
      })
      .catch(function () {
        hideTyping();
        lock(false);
        addMsg('err',
          'ارتباط برقرار نشد. اتصال اینترنت را بررسی کنید و دوباره بفرستید. ' +
          'اگر وضعیت فوری داری، با ۱۲۳ یا ۱۴۸۰ تماس بگیر.');
      });
  }

  /* ── رویدادها ─────────────────────────────────────────────────── */

  function open() {
    root.classList.add('is-open');
    hideNudge();
    greet();
    setTimeout(function () { input.focus(); }, 60);
  }

  function close() {
    root.classList.remove('is-open');
    fab.focus();
  }

  if (fab) { fab.addEventListener('click', open); }
  if (closeBtn) { closeBtn.addEventListener('click', close); }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && root.classList.contains('is-open')) {
      close();
    }
  });

  if (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      submit();
    });
  }

  if (input) {
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
        e.preventDefault();
        submit();
      }
    });

    input.addEventListener('input', function () {
      input.style.height = 'auto';
      input.style.height = Math.min(input.scrollHeight, 104) + 'px';
    });
  }
})();
