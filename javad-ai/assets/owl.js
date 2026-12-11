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
  var stage = root.querySelector('.jvowl-stage');
  var bubble = root.querySelector('.jvowl-bubble');

  var owl = null;
  if (stage && window.JomaJavadOwlActs) {
    try { owl = window.JomaJavadOwlActs.create(stage, BASE); } catch (e) { owl = null; }
  }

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

  function act(name) {
    if (owl && typeof owl.play === 'function') { owl.play(name); }
  }

  function scrollDown() {
    log.scrollTop = log.scrollHeight;
  }

  function addMsg(kind, text) {
    var map = { bot: 'bot', user: 'user', note: 'note', err: 'err', crisis: 'crisis' };
    var n = el('div', 'jvowl-msg jvowl-msg--' + (map[kind] || 'bot'), text);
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
          return;
        }
        if (data.ok === false) {
          act('curious');
          addMsg('err', data.reply);
          return;
        }
        if (data.risk === 'crisis') {
          act('finish');
          addMsg('crisis', data.reply);
        } else {
          act('guide');
          addMsg('bot', data.reply);
        }
      })
      .catch(function () {
        hideTyping();
        lock(false);
        act('curious');
        addMsg('err',
          'ارتباط برقرار نشد. اتصال اینترنت را بررسی کنید و دوباره بفرستید. ' +
          'اگر وضعیت فوری داری، با ۱۲۳ یا ۱۴۸۰ تماس بگیر.');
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

  /* جغد وقتی صفحه دیده می‌شود، یک‌بار سرش را تکان می‌دهد */
  if ('IntersectionObserver' in window && owl) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting && !started) { act('wait'); io.disconnect(); }
      });
    }, { threshold: 0.4 });
    io.observe(root);
  }
})();
