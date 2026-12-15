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
  var hail = $('[data-jw="hail"]');
  var log = $('[data-jw="log"]');
  var form = $('[data-jw="form"]');
  var input = $('[data-jw="input"]');
  var sendBtn = $('[data-jw="send"]');
  var countEl = $('[data-jw="count"]');
  var statusEl = $('[data-jw="status"]');
  var dot = $('[data-jw="dot"]');
  var onlineDot = $('[data-jw="online"]');
  var bar = $('[data-jw="bar"]');

  var busy = false;
  var lastSentAt = 0;
  var lastText = '';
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

  /* **پررنگ** به <b> و پیوند URL به <a> — همه با textContent، پس HTML تزریق نمی‌شود.
     مراجع باید بتوانند روی لینک‌های پاسخ (فرم نوبت، بله و…) کلیک کنند. */
  function inline(node, str) {
    str = String(str);
    var re = /(\*\*[^*]+\*\*)|(\[[^\]\n]+\]\([^)\s]+\))|((?:https?:\/\/)?(?:www\.)?(?:[a-z0-9-]+\.)+[a-z]{2,}(?:\/[^\s<>()«»"'،؛:]*)?)/gi;
    var last = 0;
    var m;
    while ((m = re.exec(str)) !== null) {
      if (m.index > last) {
        node.appendChild(document.createTextNode(str.slice(last, m.index)));
      }
      var part = m[0];
      if (m[1]) {
        node.appendChild(el('b', null, part.slice(2, -2)));
      } else if (m[2]) {
        var mm = /^\[([^\]\n]+)\]\(([^)\s]+)\)$/.exec(part);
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
          node.appendChild(document.createTextNode(part));
        }
      } else {
        var url = part;
        var trail = '';
        while (/[.,،;:!?؟]$/.test(url)) {
          trail = url.slice(-1) + trail;
          url = url.slice(0, -1);
        }
        var prev = m.index > 0 ? str.charAt(m.index - 1) : '';
        if (prev === '@' || url.length < 6 || url.indexOf('.') < 1) {
          node.appendChild(document.createTextNode(part));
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
      }
      last = m.index + part.length;
    }
    if (last < str.length) {
      node.appendChild(document.createTextNode(str.slice(last)));
    }
  }

  function isBullet(line) {
    return /^\s*(?:[-*•–]|\d+[.)])\s+/.test(line);
  }

  function bulletText(line) {
    return line.replace(/^\s*(?:[-*•–]|\d+[.)])\s+/, '');
  }

  function isHeading(line) {
    return /^\s*#{2,4}\s+\S/.test(line);
  }

  function headingText(line) {
    return line.replace(/^\s*#{2,4}\s+/, '').replace(/\s*#*$/, '');
  }

  /* پاسخ‌های بلند — ساختار و فاصله‌گذاری حرفه‌ای
     فقط متن ساده و <b>؛ هیچ HTML از سرور اجرا نمی‌شود. */
  function render(node, str) {
    var lines = String(str).replace(/\r/g, '').split('\n');
    var para = [];
    var list = null;
    var listTag = null;

    function flushPara() {
      if (!para.length) { return; }
      var p = el('p');
      inline(p, para.join(' ').replace(/\s+/g, ' ').trim());
      node.appendChild(p);
      para = [];
    }

    function flushList() {
      if (list) { node.appendChild(list); }
      list = null;
      listTag = null;
    }

    lines.forEach(function (line) {
      if (!line.trim()) { flushPara(); flushList(); return; }

      if (isHeading(line)) {
        flushPara(); flushList();
        var h = el('h3');
        inline(h, headingText(line));
        node.appendChild(h);
        return;
      }

      if (isBullet(line)) {
        flushPara();
        var ordered = /^\s*\d+[.)]\s+/.test(line);
        var tag = ordered ? 'ol' : 'ul';
        if (listTag !== tag) { flushList(); listTag = tag; list = el(tag); }
        var li = el('li');
        inline(li, bulletText(line).replace(/\s+/g, ' ').trim());
        list.appendChild(li);
        return;
      }

      flushList();
      para.push(line.trim());
    });

    flushPara();
    flushList();

    if (!node.childNodes.length) { inline(node, str); }
  }

  function addMsg(kind, text, useRender) {
    var n = el('div', 'jw-msg jw-msg--' + kind);
    if (useRender) { render(n, text); } else { n.textContent = text; }
    if (useRender && String(text).length > 420) { n.classList.add('is-long'); }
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
    txt.appendChild(el('h2', null, 'سلام، خوش آمدی!'));
    txt.appendChild(el('span', 'jw-intro-role', 'دستیار هوش مصنوعی'));
    top.appendChild(txt);
    intro.appendChild(top);

    intro.appendChild(el('p', null,
      'دربارهٔ روان‌شناسی، خدمات کلینیک و دیدگاه‌های جواد میربلوکی هر سؤالی داری بپرس — ' +
      'لازم نیست از قبل بدانی چه می‌خواهی بگویی.'));

    var chips = el('div', 'jw-chips');
    CHIPS.forEach(function (c) {
      var b = el('button', 'jw-chip', c);
      b.type = 'button';
      b.addEventListener('click', function () {
        if (busy) { return; }
        if (input) { input.value = c; }
        send();
      });
      chips.appendChild(b);
    });
    intro.appendChild(chips);

    log.appendChild(intro);

    var note = el('div', 'jw-msg jw-msg--note');
    note.appendChild(document.createTextNode('من تشخیص نمی‌دهم و دارو تجویز نمی‌کنم. '));
    var b1 = el('b', null, 'این گفت‌وگو جایگزین ارزیابی متخصص نیست.');
    note.appendChild(b1);
    note.appendChild(document.createTextNode(' اگر وضعیت فوری داری، همین حالا با ۱۲۳ یا ۱۴۸۰ تماس بگیر.'));
    log.appendChild(note);

    scrollDown();
  }

  /* ── ارسال ─────────────────────────────────────────────────────── */

  function send(retryText) {
    if (busy || CFG.maintenance) { return; }

    var text = (typeof retryText === 'string' ? retryText : (input ? input.value : '')).trim();
    if (!text) { return; }

    var now = Date.now();
    if (typeof retryText !== 'string' && now - lastSentAt < 400) { return; }   /* محافظ ارسال دوباره */
    lastSentAt = now;
    lastText = text;

    addMsg('user', text, false);

    if (input) { input.value = ''; }
    autoGrow();
    updateCount();
    lock(true);
    setStatus('در حال بررسی سؤال…', 'busy');

    var typing = el('div', 'jw-typing');
    typing.setAttribute('aria-label', 'دستیار در حال نوشتن است');
    typing.appendChild(el('i'));
    typing.appendChild(el('i'));
    typing.appendChild(el('i'));
    var tl = el('span', 'jw-typing-label', 'در حال نوشتن');
    typing.appendChild(tl);
    log.appendChild(typing);
    scrollDown();

    function done() {
      if (typing.parentNode) { typing.parentNode.removeChild(typing); }
      lock(false);
    }

    function offerRetry() {
      var btn = el('button', 'jw-retry');
      btn.type = 'button';
      var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
      svg.setAttribute('viewBox', '0 0 24 24');
      svg.setAttribute('fill', 'none');
      svg.setAttribute('stroke', 'currentColor');
      svg.setAttribute('stroke-width', '2');
      svg.setAttribute('stroke-linecap', 'round');
      svg.setAttribute('aria-hidden', 'true');
      var path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
      path.setAttribute('d', 'M3 12a9 9 0 1 0 3-6.7M3 4v5h5');
      svg.appendChild(path);
      btn.appendChild(svg);
      btn.appendChild(document.createTextNode('ارسال مجدد'));
      btn.addEventListener('click', function () {
        if (busy) { return; }
        if (btn.parentNode) { btn.parentNode.removeChild(btn); }
        setStatus('آمادهٔ گفت‌وگو', 'ready');
        send(lastText);
      });
      log.appendChild(btn);
      scrollDown();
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
          offerRetry();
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
        offerRetry();
      });
  }

  /* ── شمارنده و اندازه ──────────────────────────────────────────── */

  function updateCount() {
    if (!countEl || !input) { return; }
    var n = input.value.length;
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
    setTimeout(function () { if (input && !CFG.maintenance) { input.focus(); } }, 150);
  }

  function close() {
    root.classList.remove('is-open');
    if (launcher) {
      launcher.setAttribute('aria-expanded', 'false');
      launcher.focus();
    }
  }

  /* ── نشانگر آنلاین روی جغد ──────────────────────────────────────
     🔒 سبز فقط وقتی سرویس واقعاً آمادهٔ پاسخگویی زنده است.
        وضعیت از api/status.php می‌آید — هیچ پاسخ ساختگی سبز نمی‌شود.
     ⚠️ اگر endpoint اصلاً جواب ندهد، وضعیت «نامشخص» می‌ماند (خنثی).
     ⚠️ این فقط نمایش است؛ هیچ تصمیمی دربارهٔ پاسخ‌ها نمی‌گیرد. */

  function setOnline(state, label) {
    if (!onlineDot) { return; }
    var allowed = { online: 1, degraded: 1, offline: 1, unknown: 1 };
    var st = allowed[state] ? state : 'unknown';
    onlineDot.setAttribute('data-state', st);
    onlineDot.setAttribute('aria-hidden', 'true');
    if (label) { onlineDot.setAttribute('title', label); }
  }

  function refreshOnline() {
    if (!CFG.statusEndpoint) { setOnline('unknown', ''); return; }
    fetch(CFG.statusEndpoint, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json; charset=utf-8',
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json'
      },
      body: JSON.stringify({ csrf: CFG.csrf })
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (!data || typeof data.state !== 'string') { setOnline('unknown', ''); return; }
        setOnline(data.state, typeof data.label === 'string' ? data.label : '');
      })
      .catch(function () { setOnline('unknown', ''); });
  }

  refreshOnline();
  setInterval(refreshOnline, 60000);

  /* ── رویدادها ──────────────────────────────────────────────────── */

  if (launcher) { launcher.addEventListener('click', open); }
  if (hail) { hail.addEventListener('click', open); }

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
