/* =====================================================================
   Javad AI — رفتار ماژول «جغد»
   ---------------------------------------------------------------------
   چهره: جغد JoMa. موتور: دستیار جواد.
   هیچ کلید، نام Provider یا آدرس مطلق در این فایل نیست.
   هیچ متنی در URL نمی‌رود.

   جغد برای هر رخداد یک «ژست» می‌گیرد:
     welcome  خوش‌آمد        listen  گوش دادن      curious کنجکاو
     think    فکر کردن        insight بینش          guide   پاسخ دادن
     finish   پایان           wait    منتظر ماندن
   ===================================================================== */
(function () {
  'use strict';

  var root = document.querySelector('.jvowl-root[data-jvowl]');
  if (!root) { return; }

  var cfg = window.JAVAD_OWL_CFG || {};
  var ENDPOINT = cfg.endpoint || 'api/chat.php';
  var CSRF = cfg.csrf || '';
  var BASE = cfg.base || './';

  var panel = root.querySelector('.jvowl-panel');
  var fab = root.querySelector('.jvowl-fab');
  var closeBtn = root.querySelector('.jvowl-close');
  var log = root.querySelector('.jvowl-log');
  var form = root.querySelector('.jvowl-compose');
  var input = root.querySelector('.jvowl-input');
  var sendBtn = root.querySelector('.jvowl-send');
  var bubble = root.querySelector('.jvowl-bubble');
  var avatar = root.querySelector('.jvowl-avatar');
  var avatarImg = avatar ? avatar.querySelector('img') : null;

  var busy = false;
  var lastSentAt = 0;
  var bubbleTimer = null;
  var typingEl = null;
  var started = false;

  /* ── ابزارک‌ها ─────────────────────────────────────────────────── */

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) { n.className = cls; }
    if (text !== undefined) { n.textContent = text; }
    return n;
  }

  /* ── حالت‌های جغد ─────────────────────────────────────────────────
     idle | think | talk
     تصویر در آواتار پنل عوض می‌شود و فیب جغد هم واکنش کوتاه می‌دهد.   */

  var currentPose = 'idle';
  var poseTimer = null;

  function setPose(name) {
    if (!avatar || !avatarImg || currentPose === name) { return; }
    if (name !== 'idle' && name !== 'think' && name !== 'talk') { return; }

    var src = avatarImg.getAttribute('data-' + name);
    if (!src) { return; }

    currentPose = name;
    avatar.setAttribute('data-pose', name);

    if (name === 'idle') {
      avatarImg.src = src;
      return;
    }

    /* تعویض با یک محو کوتاه تا پرش نداشته باشد */
    avatar.classList.add('is-swap');
    avatarImg.src = src;
    setTimeout(function () { avatar.classList.remove('is-swap'); }, 340);
  }

  function act(name) {
    if (name === 'welcome') { setPose('idle'); hop(); return; }
    if (name === 'think' || name === 'wait') { setPose('think'); return; }
    if (name === 'guide' || name === 'insight') { setPose('talk'); return; }
    if (name === 'finish' || name === 'curious') { setPose('idle'); return; }
    setPose('idle');
  }

  /* ظاهر شدن مجدد جغد پس از پاسخ */
  function backToIdle(ms) {
    clearTimeout(poseTimer);
    poseTimer = setTimeout(function () { setPose('idle'); }, ms || 6000);
  }

  /* تکان‌های کوتاه دکمهٔ شناور */
  function hop() {
    if (!fab) { return; }
    fab.classList.remove('is-hop');
    void fab.offsetWidth;
    fab.classList.add('is-hop');
    setTimeout(function () { fab.classList.remove('is-hop'); }, 640);
  }

  function nod() {
    if (!fab || root.classList.contains('is-open')) { return; }
    fab.classList.remove('is-nod');
    void fab.offsetWidth;
    fab.classList.add('is-nod');
    setTimeout(function () { fab.classList.remove('is-nod'); }, 740);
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
    var map = { bot: 'bot', user: 'user', note: 'note', err: 'err', crisis: 'crisis' };
    var n = el('div', 'jvowl-msg jvowl-msg--' + (map[kind] || 'bot'));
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
    if (sendBtn) { sendBtn.disabled = state; sendBtn.textContent = state ? '…' : '➤'; }
    if (input) { input.disabled = state; }
  }

  /* ── حباب کنار جغد ─────────────────────────────────────────────── */

  function hideBubble() {
    if (bubbleTimer) { clearTimeout(bubbleTimer); bubbleTimer = null; }
    if (bubble) { bubble.classList.add('is-hidden'); }
  }

  if (bubble) {
    var bx = bubble.querySelector('.jvowl-bubble-x');
    if (bx) {
      bx.addEventListener('click', function (e) {
        e.stopPropagation();
        hideBubble();
      });
    }
    bubbleTimer = setTimeout(hideBubble, 12000);
  }

  /* ── خوش‌آمد ───────────────────────────────────────────────────── */

  function greet() {
    if (started) { return; }
    started = true;
    act('welcome');

    addMsg('bot',
      'سلام! من جغدِ کلینیک جواد میربلوکی هستم — یک دستیار هوش مصنوعی، نه خود دکتر. ' +
      'می‌توانم دربارهٔ خدمات کلینیک، روند گرفتن نوبت، و تمرین‌هایی که برایت تعیین شده توضیح بدهم.'
    );

    addMsg('note',
      'من تشخیص نمی‌دهم و دارو تجویز نمی‌کنم. این گفت‌وگو جایگزین ارزیابی متخصص نیست. ' +
      'اگر وضعیت فوری داری، همین حالا با اورژانس اجتماعی ۱۲۳ یا صدای مشاور ۱۴۸۰ تماس بگیر.'
    );

    var chips = el('div', 'jvowl-chips');
    [
      'چطور نوبت بگیرم؟',
      'تمرین‌هایم را چطور ببینم؟',
      'جلسهٔ اول چطور است؟'
    ].forEach(function (label) {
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
    if (now - lastSentAt < 400) { return; }   /* ضد ارسال دوباره */
    lastSentAt = now;

    addMsg('user', text);
    input.value = '';
    input.style.height = 'auto';
    lock(true);
    showTyping();
    act('think');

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
          act('curious');
          addMsg('err', 'پاسخ نامعتبر دریافت شد. لطفاً دوباره تلاش کنید.');
          backToIdle(3000);
          return;
        }
        if (data.ok === false) {
          act('curious');
          addMsg('err', data.reply);
          backToIdle(4000);
          return;
        }
        if (data.risk === 'crisis') {
          act('finish');
          addMsg('crisis', data.reply);
          backToIdle(9000);
        } else {
          act('guide');
          addMsg('bot', data.reply);
          backToIdle(6500);
        }
      })
      .catch(function () {
        hideTyping();
        lock(false);
        act('curious');
        addMsg('err',
          'ارتباط برقرار نشد. اتصال اینترنت را بررسی کنید و دوباره بفرستید. ' +
          'اگر وضعیت فوری داری، با ۱۲۳ یا ۱۴۸۰ تماس بگیر.');
        backToIdle(4000);
      });
  }

  /* ── باز و بسته ────────────────────────────────────────────────── */

  function open() {
    root.classList.add('is-open');
    hideBubble();
    greet();
    setTimeout(function () { if (input) { input.focus(); } }, 60);
  }

  function close() {
    root.classList.remove('is-open');
    if (fab) { fab.focus(); }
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
      input.style.height = Math.min(input.scrollHeight, 110) + 'px';
    });
  }

  /* وقتی صفحه دیده می‌شود، جغد یک‌بار سرش را تکان می‌دهد */
  if ('IntersectionObserver' in window && fab) {
    var greeted = false;
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting && !greeted) {
          greeted = true;
          setTimeout(nod, 900);
          io.disconnect();
        }
      });
    }, { threshold: 0.4 });
    io.observe(root);
  }

  /* هر ۲۲ ثانیه، اگر پنل بسته است و کاربر فعال است، یک تکان کوتاه */
  var idleNudge = setInterval(function () {
    if (root.classList.contains('is-open') || document.hidden) { return; }
    nod();
  }, 22000);

  /* نگاه کردن به تصویر: جغد واکنش کوچک می‌دهد */
  if (fab) {
    fab.addEventListener('pointerenter', function () {
      if (!root.classList.contains('is-open')) { hop(); }
    }, { passive: true });
  }

  window.addEventListener('pagehide', function () {
    clearInterval(idleNudge);
    clearTimeout(poseTimer);
  });
})();
