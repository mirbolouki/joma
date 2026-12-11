/* =====================================================================
   Javad AI — بازیگر جغد (پوزها + چشم‌ها + پلک)
   ---------------------------------------------------------------------
   از ماژول JoMa Owl Guide rc1 گرفته شده. دو تغییر هدفمند:
     ۱. مسیر تصاویر نسبی است به فایل اسکریپت (بدون آدرس مطلق)
     ۲. کلیدهای شناسه یکتا شده‌اند تا چند نمونه هم‌زمان تعارض نکنند
   چهره، پوزها و حرکت چشم‌ها دست‌نخورده.
   ===================================================================== */
(function (global) {
  'use strict';

  /* لایهٔ چشم — روی پوز «greeting» می‌نشیند (همان مختصات اصلی) */
  var markup = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 912 1136">' +
    '<defs>' +
    '<radialGradient id="iris"><stop offset="0" stop-color="#37200c"/><stop offset=".68" stop-color="#6d3409"/><stop offset="1" stop-color="#a05b11"/></radialGradient>' +
    '<radialGradient id="black"><stop offset="0" stop-color="#050608"/><stop offset=".8" stop-color="#101012"/><stop offset="1" stop-color="#231809"/></radialGradient>' +
    '<clipPath id="left-clip"><circle cx="416" cy="416" r="35"/></clipPath>' +
    '<clipPath id="right-clip"><circle cx="621" cy="357" r="35"/></clipPath>' +
    '</defs>' +
    '<circle cx="416" cy="416" r="34" fill="url(#iris)"/><circle cx="621" cy="357" r="34" fill="url(#iris)"/>' +
    '<g clip-path="url(#left-clip)"><g id="pupil-left" class="pupil">' +
    '<circle cx="416" cy="416" r="25" fill="url(#black)"/>' +
    '<circle cx="408" cy="405" r="6" fill="#fff"/>' +
    '<circle cx="425" cy="410" r="2.5" fill="#eef7ff" opacity=".9"/></g></g>' +
    '<g clip-path="url(#right-clip)"><g id="pupil-right" class="pupil">' +
    '<circle cx="621" cy="357" r="25" fill="url(#black)"/>' +
    '<circle cx="613" cy="346" r="6" fill="#fff"/>' +
    '<circle cx="630" cy="351" r="2.5" fill="#eef7ff" opacity=".9"/></g></g>' +
    '<g id="blink-left"><ellipse cx="416" cy="416" rx="52" ry="49" fill="#ead7b6"/>' +
    '<path d="M366 417 Q416 447 466 417" fill="none" stroke="#493628" stroke-width="7" stroke-linecap="round"/></g>' +
    '</svg>';

  /* نام پوزها → فایل تصویر */
  var poses = {
    welcome: 'greeting',
    listen: 'listening',
    curious: 'curious',
    think: 'thinking',
    insight: 'greeting',
    guide: 'answering',
    finish: 'encouraging',
    wait: 'listening'
  };

  var count = 0;

  /* base = آدرس پوشهٔ images (نسبی به فایل جاری) */
  function create(host, base) {
    var el = document.createElement('div');
    el.className = 'oa-stage';
    el.setAttribute('aria-hidden', 'true');

    var img = document.createElement('img');
    img.alt = '';
    img.className = 'oa-image';
    img.decoding = 'async';
    el.appendChild(img);

    /* شناسه‌های یکتا برای این نمونه */
    var prefix = 'oa' + (++count) + '-';
    var safe = markup.replace(/id="(iris|black|left-clip|right-clip|pupil-left|pupil-right|blink-left)"/g,
        function (_, x) { return 'id="' + prefix + x + '"'; })
      .replace(/url\(#(iris|black|left-clip|right-clip)\)/g,
        function (_, x) { return 'url(#' + prefix + x + ')'; });

    el.insertAdjacentHTML('beforeend', safe);

    var svg = el.querySelector('svg');
    svg.classList.add('oa-eyes');

    var pupils = [
      svg.querySelector('#' + prefix + 'pupil-left'),
      svg.querySelector('#' + prefix + 'pupil-right')
    ];
    svg.querySelector('#' + prefix + 'blink-left').classList.add('oa-blink');

    host.appendChild(el);

    function reduced() {
      return global.matchMedia && global.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    var current = '';
    var timer = null;

    /* چشم‌ها اشاره‌گر را دنبال می‌کنند — فقط وقتی پوز اصلی فعال است */
    function gaze(e) {
      if (reduced() || !el.classList.contains('oa-master')) { return; }
      var r = el.getBoundingClientRect();
      if (!r.width || !r.height) { return; }
      var x = (e.clientX - r.left) * 912 / r.width;
      var y = (e.clientY - r.top) * 1136 / r.height;
      [[416, 416], [621, 357]].forEach(function (c, i) {
        var dx = x - c[0];
        var dy = y - c[1];
        var dist = Math.sqrt(dx * dx + dy * dy);
        var p = dist ? Math.min(dist / 180, 1) / dist : 0;
        var nx = dx / 52, ny = dy / 49;
        var near = Math.sqrt(nx * nx + ny * ny) < 1;
        pupils[i].style.transform = 'translate(' + (dx * p * 7) + 'px,' + (dy * p * 5) + 'px) scale(' + (near ? 1.1 : 1) + ')';
      });
    }

    function reset() {
      pupils.forEach(function (p) { p.style.transform = ''; });
    }

    /* پلک زدن با کلیک */
    function wink() {
      if (reduced() || !el.classList.contains('oa-master')) { return; }
      el.classList.remove('oa-wink');
      void el.offsetWidth;
      el.classList.add('oa-wink');
    }

    el.addEventListener('pointermove', gaze);
    el.addEventListener('pointerleave', reset);
    el.addEventListener('pointerdown', gaze);
    el.addEventListener('click', wink);

    function play(name) {
      if (!poses[name]) { return; }
      clearTimeout(timer);
      current = name;
      img.src = new URL('owl-poses/' + poses[name] + '.png', base).href;
      el.className = 'oa-stage';
      if (poses[name] === 'greeting') { el.classList.add('oa-master'); }
      el.dataset.act = name;
      void el.offsetWidth;
      el.classList.add('oa-playing');
      timer = setTimeout(function () { el.classList.remove('oa-playing'); }, 3400);
    }

    function destroy() {
      clearTimeout(timer);
      el.remove();
    }

    play('welcome');

    return { play: play, destroy: destroy, element: el };
  }

  global.JomaJavadOwlActs = { create: create, poses: poses };
})(window);
