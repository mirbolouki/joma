/* =====================================================================
   Javad AI — منطق رابط کاربری
   ---------------------------------------------------------------------
   ⚠️ این فایل فقط «نمایش» است.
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
  var shell   = $('.jw-shell');
  var launcher = $('.jw-launcher');
  var scroll  = $('[data-jw="scroll"]');
  var form    = $('[data-jw="form"]');
  var input   = $('[data-jw="input"]');
  var sendBtn = $('[data-jw="send"]');
  var counter = $('[data-jw="counter"]');
  var statusEl = $('[data-jw="status"]');
  var dot     = $('[data-jw="dot"]');
  var progress = $('[data-jw="progress"]');
  var countEl = $('[data-jw="count"]');

  var busy = false;
  var lastSentAt = 0;
  var started = false;
  var turns = 0;
  var history = [];          /* فقط برای نمایش در همین صفحه */
  var view = 'chat';

  /* ── ابزارک‌های امن (بدون innerHTML برای دادهٔ کاربر) ───────────── */

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) { n.className = cls; }
    if (text !== undefined) { n.textContent = text; }
    return n;
  }

  function scrollDown() {
    if (scroll) { scroll.scrollTop = scroll.scrollHeight; }
  }

  function fa(n) {
    return String(n).replace(/[0-9]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[+d]; });
  }

  function nowTime() {
    var d = new Date();
    return fa(d.getHours()) + ':' + fa(('0' + d.getMinutes()).slice(-2));
  }

  function setStatus(text, state) {
    if (statusEl) { statusEl.textContent = text; }
    if (dot) { dot.setAttribute('data-state', state || 'ready'); }
    if (progress) {
      progress.classList.toggle('is-busy', state === 'busy');
    }
  }

  function lock(on) {
    busy = on;
    if (sendBtn) { sendBtn.disabled = on; }
    if (input) { input.disabled = on; }
  }

  /* ── رندر پاسخ: متن ساده + خط‌فهرست + پررنگ ─────────────────────
     هیچ HTML از سرور اجرا نمی‌شود. ساختار با DOM ساخته می‌شود.      */

  function renderReply(target, text) {
    var lines = String(text).split('\n');
    var para = [];
    var list = null;

    function flushPara() {
      if (para.length === 0) { return; }
      var p = el('p');
      appendInline(p, para.join(' '));
      target.appendChild(p);
      para = [];
    }
    function flushList() {
      if (!list) { return; }
      target.appendChild(list);
      list = null;
    }

    lines.forEach(function (raw) {
      var line = raw.replace(/\s+$/, '');
      if (line.trim() === '') { flushPara(); flushList(); return; }

      var bullet = line.match(/^\s*[•\-*]\s+(.*)$/);
      var num = line.match(/^\s*([۰-۹0-9]+)[.)]\s+(.*)$/);

      if (bullet) {
        flushPara();
        if (!list) { list = el('ul'); }
        var li = el('li');
        appendInline(li, bullet[1]);
        list.appendChild(li);
        return;
      }
      if (num) {
        flushPara();
        if (!list || list.tagName !== 'OL') { flushList(); list = el('ol'); }
        var li2 = el('li');
        appendInline(li2, num[2]);
        list.appendChild(li2);
        return;
      }
      if (/^#{1,4}\s+/.test(line)) {
        flushPara(); flushList();
        var h = el('h4');
        appendInline(h, line.replace(/^#{1,4}\s+/, ''));
        target.appendChild(h);
        return;
      }
      flushList();
      para.push(line.trim());
    });

    flushPara();
    flushList();
  }

  /* **پررنگ** و بقیه متن — با textContent، پس هیچ HTML تزریق نمی‌شود */
  function appendInline(node, str) {
    var parts = String(str).split(/(\*\*[^*]+\*\*)/g);
    parts.forEach(function (part) {
      if (!part) { return; }
      if (/^\*\*[^*]+\*\*$/.test(part)) {
        var b = el('strong', null, part.slice(2, -2));
        node.appendChild(b);
      } else {
        node.appendChild(document.createTextNode(part));
      }
    });
  }

  /* ── صفحهٔ شروع ────────────────────────────────────────────────── */

  var CARDS = [
    { icon: 'user', title: 'نوبت و جلسه', body: 'روند گرفتن نوبت و اینکه جلسهٔ اول چطور است.' },
    { icon: 'book', title: 'تمرین‌های من', body: 'تمرین‌هایی که درمانگرت تأیید کرده — فقط خودت.' },
    { icon: 'doc',  title: 'خدمات کلینیک', body: 'آنچه کلینیک ارائه می‌دهد و مسیر درست تماس.' }
  ];

  var SUGGEST = [
    'چطور می‌توانم نوبت بگیرم؟',
    'جلسهٔ اول معمولاً چطور پیش می‌رود؟',
    'تمرین‌های تعیین‌شده برای من کجاست؟',
    'اگر تمرینی سخت بود چه کنم؟'
  ];

  var ICONS = {
    user: '<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/>',
    book: '<path d="M4 5a2 2 0 0 1 2-2h13v18H6a2 2 0 0 1-2-2Z"/><path d="M8 7h7M8 11h7"/>',
    doc:  '<path d="M6 3h8l5 5v13H6Z"/><path d="M14 3v5h5"/>',
    alert: '<path d="M12 4 3 20h18L12 4Z"/><path d="M12 10v4M12 17h.01"/>'
  };

  function iconSvg(path) {
    var s = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    s.setAttribute('viewBox', '0 0 24 24');
    s.setAttribute('fill', 'none');
    s.setAttribute('stroke', 'currentColor');
    s.setAttribute('stroke-width', '1.6');
    s.setAttribute('stroke-linecap', 'round');
    s.setAttribute('stroke-linejoin', 'round');
    s.setAttribute('aria-hidden', 'true');
    s.innerHTML = path;                       /* فقط مسیر ثابت داخلی */
    return s;
  }

  function renderWelcome() {
    scroll.replaceChildren();
    started = false;

    var wrap = el('div', 'jw-welcome');

    var hero = el('div', 'jw-hero');
    var owl = el('img', 'jw-hero-owl');
    owl.src = CFG.owl.idle;
    owl.alt = '';
    var hb = el('div', 'jw-hero-body');
    hb.appendChild(el('span', 'jw-eyebrow', 'کلینیک روان‌شناسی جواد میربلوکی'));
    var h1 = el('h1', null, 'آرام بپرس، روشن جواب بگیر');
    hb.appendChild(h1);
    hb.appendChild(el('p', null,
      'من دستیار هوشمند کلینیک هستم — یک برنامهٔ هوش مصنوعی، نه خود دکتر. ' +
      'می‌توانم دربارهٔ خدمات کلینیک، مسیر گرفتن نوبت و تمرین‌های تأییدشده توضیح بدهم.'));
    hero.appendChild(owl);
    hero.appendChild(hb);
    wrap.appendChild(hero);

    var cards = el('div', 'jw-cards');
    CARDS.forEach(function (c) {
      var card = el('button', 'jw-card');
      card.type = 'button';
      var ic = el('span', 'jw-card-ico');
      ic.appendChild(iconSvg(ICONS[c.icon]));
      card.appendChild(ic);
      card.appendChild(el('h3', null, c.title));
      card.appendChild(el('p', null, c.body));
      card.addEventListener('click', function () {
        input.value = c.title === 'نوبت و جلسه' ? SUGGEST[0]
          : c.title === 'تمرین‌های من' ? SUGGEST[2] : SUGGEST[1];
        input.focus();
        updateCounter();
      });
      cards.appendChild(card);
    });
    wrap.appendChild(cards);

    wrap.appendChild(el('p', 'jw-suggest-label', 'شروع سریع'));
    var sug = el('div', 'jw-suggest');
    SUGGEST.forEach(function (s) {
      var b = el('button', null, s);
      b.type = 'button';
      b.addEventListener('click', function () {
        if (busy) { return; }
        input.value = s;
        submit();
      });
      sug.appendChild(b);
    });
    wrap.appendChild(sug);

    var safety = el('div', 'jw-safety');
    safety.appendChild(iconSvg(ICONS.alert));
    var st = el('span');
    st.appendChild(document.createTextNode(''));
    st.innerHTML = '<b>من تشخیص نمی‌دهم و دارو تجویز نمی‌کنم.</b> ' +
      'این گفت‌وگو جایگزین ارزیابی متخصص نیست. ' +
      'اگر وضعیت فوری داری، همین حالا با <b>۱۲۳</b> یا <b>۱۴۸۰</b> تماس بگیر.';
    safety.appendChild(st);
    wrap.appendChild(safety);

    scroll.appendChild(wrap);
    scrollDown();
  }

  /* ── ساخت یک نوبت گفت‌وگو ─────────────────────────────────────── */

  function addAsk(text) {
    var turn = el('div', 'jw-turn');
    var ask = el('div', 'jw-ask', text);
    turn.appendChild(ask);
    scroll.appendChild(turn);
    scrollDown();
    return turn;
  }

  function botHead() {
    var head = el('div', 'jw-reply-head');
    var av = el('img', 'jw-reply-avatar');
    av.src = CFG.avatar || CFG.owl.idle;
    av.alt = '';
    head.appendChild(av);
    head.appendChild(el('span', 'jw-reply-name', 'دستیار جواد'));
    head.appendChild(el('span', 'jw-reply-time', nowTime()));
    return head;
  }

  function addThinking(turn) {
    var t = el('div', 'jw-thinking');
    var dots = el('span', 'jw-thinking-dots');
    dots.appendChild(el('i'));
    dots.appendChild(el('i'));
    dots.appendChild(el('i'));
    t.appendChild(dots);
    t.appendChild(el('span', null, 'در حال بررسی سؤال…'));
    turn.appendChild(t);
    scrollDown();
    return t;
  }

  function addReply(turn, text, isCrisis) {
    var block = el('div', isCrisis ? 'jw-critical' : 'jw-reply');
    if (isCrisis) {
      var lbl = el('div', 'jw-critical-label');
      lbl.appendChild(iconSvg(ICONS.alert));
      lbl.appendChild(el('span', null, 'مسیر ایمنی — کمک انسانی'));
      block.appendChild(lbl);
      block.appendChild(botHead());
    } else {
      block.appendChild(botHead());
    }
    var body = el('div', 'jw-reply-body');
    renderReply(body, text);
    block.appendChild(body);
    turn.appendChild(block);
    scrollDown();
  }

  function addError(turn, text) {
    var e = el('div', 'jw-err', text);
    turn.appendChild(e);
    scrollDown();
  }

  /* ── ارسال ─────────────────────────────────────────────────────── */

  function submit() {
    if (busy || CFG.maintenance) { return; }

    var text = (input.value || '').trim();
    if (!text) { return; }

    var now = Date.now();
    if (now - lastSentAt < 400) { return; }
    lastSentAt = now;

    if (!started) { started = true; }

    var turn = addAsk(text);
    history.push({ role: 'user', text: text, at: now });
    updateCount();

    input.value = '';
    autoGrow();
    updateCounter();
    lock(true);
    setStatus('در حال بررسی سؤال…', 'busy');

    var think = addThinking(turn);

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
        if (think.parentNode) { think.parentNode.removeChild(think); }
        lock(false);

        if (!data || typeof data.reply !== 'string') {
          setStatus('پاسخ نامعتبر', 'error');
          addError(turn, 'پاسخ نامعتبر دریافت شد. لطفاً دوباره تلاش کنید.');
          return;
        }
        if (data.ok === false) {
          setStatus('نیاز به توجه', 'error');
          addError(turn, data.reply);
          return;
        }

        setStatus(data.risk === 'crisis' ? 'کمک فوری در دسترس است' : 'آمادهٔ گفت‌وگو', 'ready');
        addReply(turn, data.reply, data.risk === 'crisis');
        history.push({ role: 'assistant', text: data.reply, at: Date.now() });
        updateCount();
      })
      .catch(function () {
        if (think.parentNode) { think.parentNode.removeChild(think); }
        lock(false);
        setStatus('اتصال برقرار نشد', 'error');
        addError(turn,
          'ارتباط برقرار نشد. اتصال اینترنت را بررسی کنید و دوباره بفرستید. ' +
          'اگر وضعیت فوری داری، با ۱۲۳ یا ۱۴۸۰ تماس بگیر.');
      });
  }

  /* ── شمارنده و اندازهٔ کادر ───────────────────────────────────── */

  function updateCounter() {
    if (!counter) { return; }
    var n = (input.value || '').length;
    counter.textContent = fa(n) + ' / ' + fa(CFG.maxlen);
    counter.classList.toggle('is-near', n > CFG.maxlen * 0.85);
  }

  function autoGrow() {
    if (!input) { return; }
    input.style.height = 'auto';
    input.style.height = Math.min(input.scrollHeight, 150) + 'px';
  }

  function updateCount() {
    if (countEl) { countEl.textContent = fa(history.filter(function (h) { return h.role === 'user'; }).length); }
  }

  /* ── باز و بسته ────────────────────────────────────────────────── */

  function open() {
    root.classList.add('is-open');
    if (launcher) { launcher.setAttribute('aria-expanded', 'true'); }
    if (!scroll.childElementCount) { renderWelcome(); }
    setStatus(busy ? 'در حال بررسی سؤال…' : 'آمادهٔ گفت‌وگو', busy ? 'busy' : 'ready');
    setTimeout(function () { if (input && !CFG.maintenance) { input.focus(); } }, 120);
  }

  function close() {
    root.classList.remove('is-open');
    shell.classList.remove('side-open');
    if (launcher) { launcher.setAttribute('aria-expanded', 'false'); launcher.focus(); }
  }

  function newChat() {
    history = [];
    updateCount();
    renderWelcome();
    setStatus('گفت‌وگوی تازه', 'ready');
    if (input) { input.value = ''; autoGrow(); updateCounter(); input.focus(); }
  }

  /* ── تب‌ها ─────────────────────────────────────────────────────── */

  var PANELS = {
    history: function () {
      var w = el('div', 'jw-welcome');
      w.appendChild(el('span', 'jw-eyebrow', 'تاریخچه'));
      var h = el('h1', null, 'گفت‌وگوهای این نشست');
      h.style.fontSize = '19px';
      w.appendChild(h);
      w.appendChild(el('p', null,
        'تاریخچه فقط در همین مرورگر و تا بسته‌شدن آن می‌ماند. روی سرور کلینیک ذخیره نمی‌شود.'));

      var list = el('div', 'jw-suggest');
      list.style.marginTop = '16px';
      var users = history.filter(function (x) { return x.role === 'user'; });
      if (users.length === 0) {
        w.appendChild(el('p', null, 'هنوز سؤالی پرسیده نشده است.'));
      } else {
        users.slice().reverse().forEach(function (u, i) {
          var b = el('button', null, u.text);
          b.type = 'button';
          b.addEventListener('click', function () { showTab('chat'); });
          list.appendChild(b);
        });
        w.appendChild(list);
      }
      return w;
    },

    exercises: function () {
      var w = el('div', 'jw-welcome');
      w.appendChild(el('span', 'jw-eyebrow', 'تمرین‌های من'));
      var h = el('h1', null, 'تمرین‌های تأییدشدهٔ درمانگر');
      h.style.fontSize = '19px';
      w.appendChild(h);
      w.appendChild(el('p', null,
        'این بخش به پروندهٔ تمرین‌های تو در سامانهٔ کلینیک وصل می‌شود. ' +
        'فقط تمرین‌هایی که درمانگرت صریحاً تأیید کرده نمایش داده می‌شوند و ' +
        'هیچ تمرین تازه‌ای بدون تأیید او اضافه نمی‌شود.'));

      var box = el('div', 'jw-safety');
      box.style.marginTop = '16px';
      box.appendChild(iconSvg(ICONS.alert));
      var s = el('span');
      s.innerHTML = '<b>هنوز متصل نیست.</b> تا وقتی اتصال پروندهٔ تمرین‌ها آماده نشود، ' +
        'دادهٔ ساختگی نمایش داده نمی‌شود. برای تمرین‌های فعلی با درمانگرت یا منشی کلینیک تماس بگیر.';
      box.appendChild(s);
      w.appendChild(box);
      return w;
    },

    services: function () {
      var w = el('div', 'jw-welcome');
      w.appendChild(el('span', 'jw-eyebrow', 'خدمات کلینیک'));
      var h = el('h1', null, 'چه کاری می‌توانم برایت انجام دهم');
      h.style.fontSize = '19px';
      w.appendChild(h);
      var items = [
        'توضیح روند گرفتن نوبت و آماده‌شدن برای جلسهٔ اول',
        'معرفی خدمات کلینیک و اینکه هر خدمت برای چه کسی مناسب است',
        'راهنمایی دربارهٔ تمرین‌هایی که درمانگرت تعیین کرده',
        'پاسخ به سؤال‌های عمومی دربارهٔ جلسه‌ها و مسیر درمان'
      ];
      var ul = el('ul');
      ul.style.margin = '14px 0 0';
      ul.style.paddingInlineStart = '19px';
      ul.style.fontSize = '12.5px';
      ul.style.lineHeight = '2.05';
      items.forEach(function (t) {
        var li = el('li', null, t);
        li.style.marginBottom = '7px';
        ul.appendChild(li);
      });
      w.appendChild(ul);

      var no = el('p', null, 'تشخیص نمی‌دهم، دارو تجویز نمی‌کنم و برنامهٔ درمان نمی‌چینم.');
      no.style.marginTop = '16px';
      no.style.fontSize = '11.5px';
      no.style.color = '#7a8894';
      w.appendChild(no);
      return w;
    },

    safety: function () {
      var w = el('div', 'jw-welcome');
      w.appendChild(el('span', 'jw-eyebrow', 'ایمنی و حریم خصوصی'));
      var h = el('h1', null, 'چطور از تو محافظت می‌کنم');
      h.style.fontSize = '19px';
      w.appendChild(h);

      var rows = [
        ['هوش مصنوعی هستم', 'هرگز خودم را دکتر میربلوکی معرفی نمی‌کنم و پاسخ‌هایم جایگزین ارزیابی متخصص نیست.'],
        ['تشخیص و دارو نمی‌دهم', 'هیچ تشخیصی نمی‌گذارم و هیچ دارو یا دوزی پیشنهاد نمی‌کنم.'],
        ['اطلاعات شناسایی', 'شماره تماس، کد ملی، ایمیل و نام کامل پیش از ارسال به سرویس هوش مصنوعی حذف می‌شود.'],
        ['ذخیره‌سازی', 'گفت‌وگو فقط در همین نشست مرورگر می‌ماند و روی سرور کلینیک ذخیره نمی‌شود.'],
        ['وضعیت بحرانی', 'اگر نشانه‌های خطر دیده شود، پاسخ از فهرست شماره‌های تأییدشده می‌آید، نه از تولید آزاد مدل.']
      ];
      var ul = el('ul');
      ul.style.margin = '14px 0 0';
      ul.style.paddingInlineStart = '19px';
      ul.style.fontSize = '12.5px';
      ul.style.lineHeight = '2.05';
      rows.forEach(function (r) {
        var li = el('li');
        var b = el('strong', null, r[0] + ' — ');
        li.appendChild(b);
        li.appendChild(document.createTextNode(r[1]));
        li.style.marginBottom = '9px';
        ul.appendChild(li);
      });
      w.appendChild(ul);

      var box = el('div', 'jw-safety');
      box.style.marginTop = '16px';
      box.appendChild(iconSvg(ICONS.alert));
      var s = el('span');
      s.innerHTML = '<b>اگر وضعیت فوری داری،</b> منتظر پاسخ من نمان. ' +
        'همین حالا با <b>۱۲۳</b> (اورژانس اجتماعی) یا <b>۱۴۸۰</b> (صدای مشاور) تماس بگیر، ' +
        'یا از یک فرد مورد اعتماد کنارت کمک بخواه.';
      box.appendChild(s);
      w.appendChild(box);
      return w;
    }
  };

  function showTab(name) {
    view = name;
    shell.classList.remove('side-open');
    root.querySelectorAll('[data-jw-tab]').forEach(function (b) {
      b.classList.toggle('is-active', b.getAttribute('data-jw-tab') === name);
    });

    if (name === 'chat') {
      if (!scroll.childElementCount || !scroll.querySelector('.jw-thread, .jw-welcome')) {
        renderWelcome();
      } else {
        renderWelcome();
      }
      return;
    }
    if (PANELS[name]) {
      scroll.replaceChildren(PANELS[name]());
      scroll.scrollTop = 0;
    }
  }

  /* ── رویدادها ──────────────────────────────────────────────────── */

  if (launcher) { launcher.addEventListener('click', open); }

  root.querySelectorAll('[data-jw="close"]').forEach(function (b) {
    b.addEventListener('click', close);
  });
  root.querySelectorAll('[data-jw="new"]').forEach(function (b) {
    b.addEventListener('click', newChat);
  });

  var menuBtn = $('[data-jw="menu"]');
  if (menuBtn) {
    menuBtn.addEventListener('click', function () {
      shell.classList.toggle('side-open');
    });
  }
  var scrim = $('[data-jw="scrim"]');
  if (scrim) {
    scrim.addEventListener('click', function () { shell.classList.remove('side-open'); });
  }

  root.querySelectorAll('[data-jw-tab]').forEach(function (b) {
    b.addEventListener('click', function () {
      showTab(b.getAttribute('data-jw-tab'));
    });
  });

  if (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (view !== 'chat') { showTab('chat'); }
      submit();
    });
  }

  if (input) {
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
        e.preventDefault();
        if (view !== 'chat') { showTab('chat'); }
        submit();
      }
    });
    input.addEventListener('input', function () {
      autoGrow();
      updateCounter();
    });
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && root.classList.contains('is-open')) {
      if (shell.classList.contains('side-open')) {
        shell.classList.remove('side-open');
      } else {
        close();
      }
    }
  });

  window.addEventListener('pagehide', function () {
    try { root.classList.remove('is-open'); } catch (err) {}
  });
})();
