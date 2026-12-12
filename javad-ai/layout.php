<?php
/**
 * Javad AI — اندازه‌گیری چیدمان
 * =====================================================================
 * عیب‌یابی «بخشی از کادر بیرون افتاده» بدون حدس زدن.
 *
 * این صفحه همان ویجت واقعی را بار می‌کند و سپس خودش اندازه‌ها را
 * می‌سنجد و روی صفحه می‌نویسد: عرض پنل، فاصله از لبه‌ها، آیا چیزی
 * از صفحه بیرون زده، و مقادیر محاسبه‌شدهٔ CSS.
 *
 * هیچ چیزی را تغییر نمی‌دهد و هیچ داده‌ای جایی نمی‌فرستد.
 * بعد از رفع اشکال می‌توانید حذفش کنید.
 */

declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/config.php';

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$cssVer = is_file(__DIR__ . '/assets/javad.css')
    ? (string)filemtime(__DIR__ . '/assets/javad.css')
    : '0';
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>اندازه‌گیری چیدمان</title>
<style>
  body{margin:0;background:#f7f5f1;color:#0e2233;font-family:Vazirmatn,Tahoma,sans-serif;
       line-height:1.9;font-size:15px}
  .w{max-width:860px;margin:0 auto;padding:24px 18px 90px}
  h1{font-size:20px;margin:0 0 6px}
  .sub{color:#5f6b77;font-size:13px;margin:0 0 20px}
  table{width:100%;border-collapse:collapse;background:#fff;border:1px solid #e7e2d9;
        border-radius:12px;overflow:hidden;margin-bottom:16px}
  th,td{text-align:right;padding:10px 14px;border-bottom:1px solid #f0ece4;font-size:13.5px}
  th{width:46%;color:#5f6b77;font-weight:600}
  td{font-weight:600;direction:ltr;text-align:right}
  .ok{color:#0f766e}.bad{color:#9c4a33;background:#fdf3f0}.warn{color:#8a6a2f}
  .verdict{border-radius:14px;padding:20px;margin:0 0 20px;text-align:center;
           border:1px solid #e7e2d9;background:#fff}
  .verdict.ok{background:#f1f8f5;border-color:#cfe6dc}
  .verdict.bad{background:#fdf3f0;border-color:#eccfc6}
  .verdict .big{font-size:34px;margin-bottom:8px}
  .verdict .msg{font-size:17px;font-weight:700}
  code{background:#f1f5f9;padding:2px 6px;border-radius:5px;font-size:12px;direction:ltr;
       display:inline-block}
  .note{font-size:12.5px;color:#6b7885;margin-top:18px}
  button{background:#0e2233;color:#fff;border:0;border-radius:9px;padding:11px 22px;
         font-size:14px;font-weight:600;cursor:pointer;font-family:inherit}
</style>
</head>
<body>
<div class="w">
  <h1>اندازه‌گیری چیدمان</h1>
  <p class="sub">
    این صفحه خودش اندازه‌ها را می‌سنجد و می‌نویسد. لازم نیست چیزی را
    توصیف کنید — فقط نتیجه را بخوانید یا عکس بگیرید.
  </p>

  <div class="verdict" id="verdict">
    <div class="big">⏳</div>
    <div class="msg">در حال اندازه‌گیری…</div>
  </div>

  <table id="tbl">
    <tr><th>عرض پنجرهٔ مرورگر</th><td id="v-vw">—</td></tr>
    <tr><th>عرض پنل گفت‌وگو</th><td id="v-pw">—</td></tr>
    <tr><th>عرض جعبهٔ مرجع (<code>.jw-root</code>)</th><td id="v-rw">—</td></tr>
    <tr><th>نوع جای‌گذاری پنل (<code>position</code>)</th><td id="v-pos">—</td></tr>
    <tr><th>لبهٔ راست پنل</th><td id="v-pr">—</td></tr>
    <tr><th>لبهٔ چپ پنل</th><td id="v-pl">—</td></tr>
    <tr><th>میزان بیرون‌زدگی از راست</th><td id="v-or">—</td></tr>
    <tr><th>میزان بیرون‌زدگی از چپ</th><td id="v-ol">—</td></tr>
    <tr><th>جهت محاسبه‌شده (<code>direction</code>)</th><td id="v-dir">—</td></tr>
    <tr><th>عرض محتوا در گفت‌وگو / عرض کادر</th><td id="v-scroll">—</td></tr>
    <tr><th>پهن‌ترین حباب پیام</th><td id="v-msg">—</td></tr>
    <tr><th>نسخهٔ فایل CSS (زمان تغییر)</th><td id="v-css"><?= htmlspecialchars($cssVer, ENT_QUOTES, 'UTF-8') ?></td></tr>
    <tr><th>آیا قاعدهٔ جدید CSS بار شده؟</th><td id="v-rule">—</td></tr>
  </table>

  <button type="button" onclick="location.reload()">اندازه‌گیری دوباره</button>

  <p class="note">
    اگر عدد «بیرون‌زدگی» صفر بود ولی هنوز چیزی بیرون می‌بینید، یعنی مشکل
    از CSS سایت میزبان است نه از خود ویجت — همین را برای من بنویسید.
  </p>
</div>

<?php require __DIR__ . '/ui.php'; ?>

<script>
(function () {
  function px(n) { return Math.round(n * 10) / 10 + 'px'; }
  function set(id, val, cls) {
    var el = document.getElementById(id);
    if (!el) { return; }
    el.textContent = val;
    if (cls) { el.className = cls; }
  }

  function measure() {
    var root = document.querySelector('.jw-root');
    var panel = document.querySelector('.jw-panel');
    if (!root || !panel) {
      set('verdict-bad', '');
      var v = document.getElementById('verdict');
      v.className = 'verdict bad';
      v.innerHTML = '<div class="big">❌</div><div class="msg">ویجت در صفحه پیدا نشد</div>';
      return;
    }

    // پنل را باز می‌کنیم تا اندازه‌اش واقعی باشد
    root.classList.add('is-open');

    var cs = getComputedStyle(panel);
    var csRoot = getComputedStyle(root);
    var vw = window.innerWidth;
    var r = panel.getBoundingClientRect();
    var overRight = Math.max(0, r.right - vw);
    var overLeft = Math.max(0, -r.left);

    var log = document.querySelector('.jw-log');
    var msgs = document.querySelectorAll('.jw-msg');
    var widest = 0;
    for (var i = 0; i < msgs.length; i++) {
      widest = Math.max(widest, msgs[i].getBoundingClientRect().width);
    }

    set('v-vw', px(vw));
    set('v-pw', px(r.width));
    var rr = root.getBoundingClientRect();
    set('v-rw', px(rr.width) + ' × ' + px(rr.height));
    // 🔒 اگر پنل fixed نباشد، عرض جعبهٔ مرجع تعیین می‌کند کجا بیفتد.
    //    این همان چیزی است که علت ۲۰.۹ پیکسل بیرون‌زدگی را لو داد.
    var posVal = cs.position;
    set('v-pos', posVal, posVal === 'fixed' ? 'ok' : 'warn');
    set('v-pr', px(r.right) + '  (از لبهٔ راست صفحه: ' + px(vw - r.right) + ')');
    set('v-pl', px(r.left));
    set('v-or', overRight > 0 ? px(overRight) : 'صفر ✅', overRight > 0 ? 'bad' : 'ok');
    set('v-ol', overLeft > 0 ? px(overLeft) : 'صفر ✅', overLeft > 0 ? 'bad' : 'ok');
    set('v-dir', csRoot.direction + ' / text-align: ' + csRoot.textAlign);
    set('v-scroll', log
        ? (px(log.scrollWidth) + ' / ' + px(log.clientWidth) +
           (log.scrollWidth > log.clientWidth + 1 ? '  ⚠️ بیرون‌زدگی افقی' : '  ✅'))
        : 'گفت‌وگو خالی است — یک پیام بفرستید و دوباره اندازه بگیرید');
    set('v-msg', msgs.length ? px(widest) : 'پیامی نیست');

    // آیا قاعدهٔ clamp بار شده؟
    var ruleOk = /clamp/.test(Array.prototype.map.call(document.styleSheets, function (s) {
      try { return Array.prototype.map.call(s.cssRules, function (x) { return x.cssText; }).join(''); }
      catch (e) { return ''; }
    }).join(''));
    set('v-rule', ruleOk ? 'بله ✅' : 'نه ❌ — فایل CSS قدیمی در حافظهٔ مرورگر است',
        ruleOk ? 'ok' : 'bad');

    var v = document.getElementById('verdict');
    if (overRight > 0 || overLeft > 0) {
      v.className = 'verdict bad';
      v.innerHTML = '<div class="big">🔴</div><div class="msg">پنل از صفحه بیرون زده: '
        + px(Math.max(overRight, overLeft)) + '</div>';
    } else if (!ruleOk) {
      v.className = 'verdict warn';
      v.innerHTML = '<div class="big">🟡</div><div class="msg">CSS قدیمی است — '
        + 'Ctrl+F5 بزنید</div>';
    } else {
      v.className = 'verdict ok';
      v.innerHTML = '<div class="big">✅</div><div class="msg">چیدمان درست است</div>';
    }
  }

  if (document.readyState === 'complete') { setTimeout(measure, 300); }
  else { window.addEventListener('load', function () { setTimeout(measure, 300); }); }
})();
</script>
</body>
</html>
