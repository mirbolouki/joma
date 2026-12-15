/* =====================================================================
   Javad AI — رابط گفت‌وگو
   ---------------------------------------------------------------------
   قواعد سخت:
     • هیچ کلید/نام Provider در این فایل نیست و هرگز نخواهد بود.
     • هیچ متنی در URL نمی‌رود.
     • ارسال دوباره با قفل داخلی مسدود می‌شود.
     • خطا همیشه به زبان ساده و بدون جزئیات فنی نمایش داده می‌شود.
   ===================================================================== */
(function () {
  'use strict';

  var root = document.getElementById('javad-ai');
  if (!root) { return; }

  var cfg = window.JAVAD_AI_CFG || {};
  var ENDPOINT = cfg.endpoint || 'api/chat.php';
  var CSRF = cfg.csrf || '';

  var panel = root.querySelector('.jv-panel');
  var fab = root.querySelector('.jv-fab');
  var closeBtn = root.querySelector('.jv-close');
  var log = root.querySelector('.jv-log');
  var form = root.querySelector('.jv-compose');
  var input = root.querySelector('.jv-input');
  var sendBtn = root.querySelector('.jv-send');

  var busy = false;          // قفل ضد ارسال دوباره
  var lastSentAt = 0;        // محافظ کلیدی
  var typingEl = null;
  var started = false;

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

  /* پیوندهای موجود در پاسخ بات قابل کلیک شوند — بدون تزریق HTML (ضد XSS) */
  function linkify(node, text) {
    var re = /(\[[^\]\n]+\]\([^)\s]+\))|((?:https?:\/\/)?(?:www\.)?(?:[a-z0-9-]+\.)+[a-z]{2,}(?:\/[^\s<>()«»"'،؛:]*)?)/gi;
    var last = 0;
    var m;
    while ((m = re.exec(text)) !== null) {
      if (m.index > last) {
        node.appendChild(document.createTextNode(text.slice(last, m.index)));
      }
      if (m[1]) {
        var mdPart = m[0];
        var mm = /^\[([^\]\n]+)\]\(([^)\s]+)\)$/.exec(mdPart);
        var lText = mm ? mm[1] : '';
        var lRaw = mm ? mm[2] : '';
        var lHref = '';
        if (/^https?:\/\//i.test(lRaw)) {
          lHref = lRaw;
        } else if (/^(?:[a-z0-9-]+\.)+[a-z]{2,}/i.test(lRaw)) {
          lHref = 'https:' + '//' + lRaw;
        }
        if (lText && lHref) {
          var la = el('a', null, lText);
          la.href = lHref;
          la.target = '_blank';
          la.rel = 'noopener noreferrer';
          la.style.color = 'inherit';
          la.style.textDecoration = 'underline';
          la.style.wordBreak = 'break-all';
          node.appendChild(la);
        } else {
          node.appendChild(document.createTextNode(mdPart));
        }
        last = m.index + mdPart.length;
        continue;
      }
      var url = m[0];
      var trail = '';
      while (/[.,،;:!?؟]$/.test(url)) {
        trail = url.slice(-1) + trail;
        url = url.slice(0, -1);
      }
      var prev = m.index > 0 ? text.charAt(m.index - 1) : '';
      if (prev === '@' || url.length < 6 || url.indexOf('.') < 1) {
        node.appendChild(document.createTextNode(m[0]));
      } else {
        var a = el('a', null, url);
        a.href = /^https?:\/\//i.test(url) ? url : 'https:' + '//' + url;
        a.target = '_blank';
        a.rel = 'noopener noreferrer';
        a.style.color = 'inherit';
        a.style.textDecoration = 'underline';
        a.style.wordBreak = 'break-all';
        node.appendChild(a);
        if (trail) { node.appendChild(document.createTextNode(trail)); }
      }
      last = m.index + m[0].length;
    }
    if (last < text.length) {
      node.appendChild(document.createTextNode(text.slice(last)));
    }
  }

  function addMsg(kind, text) {
    var n = el('div', 'jv-msg jv-msg--' + kind);
    if (kind === 'bot' || kind === 'crisis') {
      linkify(n, String(text));
    } else if (text !== undefined) {
      n.textContent = text;
    }
    log.appendChild(n);
    scrollDown();
    return n;
  }

  function showTyping() {
    if (typingEl) { return; }
    typingEl = el('div', 'jv-typing');
    typingEl.setAttribute('aria-label', 'دستیار در حال نوشتن است');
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

  /* ── شروع گفت‌وگو ──────────────────────────────────────────────── */

  function greet() {
    if (started) { return; }
    started = true;
    addMsg('bot',
      'سلام. من دستیار هوشمند کلینیک جواد میربلوکی هستم — یک برنامهٔ هوش مصنوعی، نه خود دکتر.\n' +
      'می‌توانم دربارهٔ خدمات کلینیک، روند گرفتن نوبت، و تمرین‌هایی که برایت تعیین شده توضیح بدهم.\n' +
      'من تشخیص نمی‌دهم و دارو تجویز نمی‌کنم. اگر وضعیت فوری داری، همین حالا با اورژانس اجتماعی ۱۲۳ تماس بگیر.'
    );
    var chips = el('div', 'jv-chips');
    [
      'چطور نوبت بگیرم؟',
      'تمرین‌هایم را چطور ببینم؟',
      'جلسهٔ اول چطور است؟'
    ].forEach(function (label) {
      var b = el('button', 'jv-chip', label);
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

  /* ── ارسال ────────────────────────────────────────────────────── */

  function submit() {
    if (busy) { return; }

    var text = (input.value || '').trim();
    if (!text) { return; }

    // محافظ کلیدی: حداکثر یک ارسال در ۴۰۰ میلی‌ثانیه
    var now = Date.now();
    if (now - lastSentAt < 400) { return; }
    lastSentAt = now;

    addMsg('user', text);
    input.value = '';
    input.style.height = 'auto';
    lock(true);
    showTyping();

    var payload = JSON.stringify({ message: text, csrf: CSRF });

    fetch(ENDPOINT, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json; charset=utf-8',
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json'
      },
      credentials: 'same-origin',
      body: payload
    })
      .then(function (res) {
        return res.json().catch(function () {
          throw new Error('bad_json');
        });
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

  fab.addEventListener('click', function () {
    root.classList.add('jv-open');
    greet();
    setTimeout(function () { input.focus(); }, 60);
  });

  closeBtn.addEventListener('click', function () {
    root.classList.remove('jv-open');
    fab.focus();
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && root.classList.contains('jv-open')) {
      root.classList.remove('jv-open');
      fab.focus();
    }
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    submit();
  });

  input.addEventListener('keydown', function (e) {
    // Enter = ارسال، Shift+Enter = خط جدید
    if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
      e.preventDefault();
      submit();
    }
  });

  input.addEventListener('input', function () {
    input.style.height = 'auto';
    input.style.height = Math.min(input.scrollHeight, 110) + 'px';
  });
})();
