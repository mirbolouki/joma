<?php
/**
 * Javad AI — نقطهٔ نصب یک‌خطی (برای سایت‌هایی که PHP نمی‌پذیرند)
 * =====================================================================
 * بعضی سایت‌ها (وردپرس، صفحه‌سازها) اجازهٔ نوشتن PHP در فایل قالب را
 * نمی‌دهند. این فایل همان رابط کامل را برمی‌گرداند، پس می‌توان آن را
 * با یک تگ <script> بار کرد:
 *
 *   <script src="/javad-ai/embed.php" defer></script>
 *
 * این فایل دقیقاً همان چیزی را می‌سازد که owl.php می‌ساخت — نه بیشتر،
 * نه کمتر. همان CSS، همان تصاویر، همان توکن CSRF، همان endpoint.
 *
 * ⚠️ هیچ تغییری در منطق، امنیت، تشخیص ریسک یا مسیر بحران نمی‌دهد.
 */

declare(strict_types=1);

// 🔒 هیچ خروجی ناخواسته‌ای نباید داخل جاوااسکریپت بریزد.
//    یک هشدار PHP کافی است تا اسکریپت سایت خراب شود.
ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/config.php';

// 🔗 بارگذاری روی دامنهٔ دیگر (سایت اصلی): همهٔ مسیرها باید «مطلق»
//    باشند تا مرورگر فایل‌ها را از همین سرور بخواهد، نه از سایت اصلی.
//    در محیط بدون HTTP_HOST (آزمون‌ها) رفتار قبلی (نسبی) حفظ می‌شود.
if (isset($_SERVER['HTTP_HOST'], $_SERVER['SCRIPT_NAME'])
    && (string)$_SERVER['HTTP_HOST'] !== ''
    && (string)$_SERVER['SCRIPT_NAME'] !== ''
) {
    $jvScheme = ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')) ? 'https' : 'http';
    $jvDir = str_replace('\\', '/', dirname((string)$_SERVER['SCRIPT_NAME']));
    if ($jvDir === '/' || $jvDir === '.' || $jvDir === '') {
        $jvDir = '';
    }
    if (!defined('JAVAD_ASSET_BASE')) {
        define('JAVAD_ASSET_BASE', $jvScheme . '://' . $_SERVER['HTTP_HOST'] . $jvDir . '/assets');
    }
}

if (!JAVAD_ENABLED) {
    header('Content-Type: application/javascript; charset=utf-8');
    header('Cache-Control: public, max-age=60');
    echo "/* Javad AI خاموش است */\n";
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    // حباب خروجی: اگر هشدار نشست آمد، دور ریخته می‌شود نه اینکه به JS برسد
    ob_start();
    @session_start();
    ob_end_clean();
}

// ── همان داده‌های رابط، با مسیر مطلق ──────────────────────────────────
$jv = [
    'side'   => javad_side(),
    'lift'   => javad_lift_px(),
    'z'      => javad_z_index(),
    'hide'   => javad_suppress_selectors(),
    'base'   => javad_asset_base(),
    'maint'  => JAVAD_ACCESS_MODE === 'maintenance',
    'maxlen' => (int)JAVAD_MAX_INPUT_CHARS,
    'name'   => JAVAD_NAME,
    'intro'  => JAVAD_INTRO,
    'disc'   => JAVAD_DISCLOSURE,
];

ob_start();
require __DIR__ . '/ui.php';
$html = (string)ob_get_clean();

// 🔒 کلیدها باید دقیقاً همان‌هایی باشند که javad.js می‌خواند
//    (maxlen با حروف کوچک، statusEndpoint و maintenance برای نشانگر آنلاین).
//    این آرایه «پشتیبان» است؛ اسکریپت درون‌خطی ui.php هنگام اجرا روی همین
//    window.JAVAD_UI می‌نشیند و مقدار نهایی را او می‌دهد.
$cfg = [
    'endpoint'       => javad_api_url(),
    'statusEndpoint' => rtrim(dirname(javad_api_url()), '/') . '/status.php',
    'base'           => $jv['base'] . '/',
    'avatar'         => $jv['base'] . '/owl-poses/avatar.png',
    'csrf'           => javad_csrf_token(),
    'maintenance'    => JAVAD_ACCESS_MODE === 'maintenance',
    'intro'          => (string)JAVAD_INTRO,
    'disc'           => (string)JAVAD_DISCLOSURE,
    'maxlen'         => (int)JAVAD_MAX_INPUT_CHARS,
    'errors'         => [
        'offline' => 'ارتباط برقرار نشد. لطفاً دوباره تلاش کنید.',
        'rate'    => 'تعداد پیام‌ها زیاد شد. یک دقیقه صبر کنید.',
    ],
];

header('Content-Type: application/javascript; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

echo "/* Javad AI — رابط بارگذاری شد */\n";
echo "(function(){\n";
echo "  if (window.__javadLoaded) { return; }\n";
echo "  window.__javadLoaded = true;\n";
echo "  var html = " . json_encode($html, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ";\n";
echo "  var cfg  = " . json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ";\n";
echo "  window.JAVAD_UI = cfg;\n";
echo "  function jwMount(){\n";
// 🔒 جلوگیری از نصب دوباره یا بارگذاری چندبارهٔ ویجت
echo "    if (window.__javadMounted) { return; }\n";
echo "    if (document.querySelector('.jw-root[data-javad]')) { window.__javadMounted = true; return; }\n";
echo "    window.__javadMounted = true;\n";
echo "    var tmp = document.createElement('div');\n";
echo "    tmp.innerHTML = html;\n";
// ۱) عکس‌برداری از فهرست «زنده» قبل از هر حذفی — وگرنه حذف هر تگ، فهرست را
//    جمع می‌کند و تگ بعدی جا می‌افتد (باگ قبلی: javad.js هرگز جمع‌آوری نمی‌شد).
echo "    var found = tmp.getElementsByTagName('script');\n";
echo "    var snapshot = [];\n";
echo "    for (var i = 0; i < found.length; i++) { snapshot.push(found[i]); }\n";
// ۲) بازسازی هر تگ: درون‌خطی = کپی محتوا، خارجی = آدرس واقعی فایل
echo "    var inlines = [];\n";
echo "    var externals = [];\n";
echo "    for (var k = 0; k < snapshot.length; k++) {\n";
echo "      var old = snapshot[k];\n";
echo "      var s = document.createElement('script');\n";
echo "      if (old.getAttribute('src')) {\n";
echo "        s.src = old.src;\n";
echo "        s.async = false;\n"; // ترتیب اجرا حفظ شود (پیکربندی قبل از فایل اصلی)
echo "        externals.push(s);\n";
echo "      } else {\n";
echo "        s.textContent = old.textContent;\n"; // محتوای درون‌خطی (JAVAD_UI) حفظ شود
echo "        inlines.push(s);\n";
echo "      }\n";
echo "    }\n";
// ۳) حذف تگ‌های اصلی از tmp (فهرست قبلاً عکس‌برداری شده — حذف امن است)
echo "    for (var r = 0; r < snapshot.length; r++) {\n";
echo "      if (snapshot[r].parentNode) { snapshot[r].parentNode.removeChild(snapshot[r]); }\n";
echo "    }\n";
// ۴) اول HTML (لینک استایل + ساختار ویجت)، بعد اسکریپت‌ها
echo "    while (tmp.firstChild) { document.body.appendChild(tmp.firstChild); }\n";
// ۵) اول اسکریپت‌های درون‌خطی (پیکربندی هنگام الحاق اجرا می‌شود)
echo "    for (var a = 0; a < inlines.length; a++) { document.body.appendChild(inlines[a]); }\n";
// ۶) بعد فایل خارجی (javad.js) — async=false یعنی «بعد از پیکربندی» اجرا شود
echo "    for (var b = 0; b < externals.length; b++) { document.body.appendChild(externals[b]); }\n";
echo "  }\n";
echo "  if (document.body) { jwMount(); }\n";
echo "  else { document.addEventListener('DOMContentLoaded', jwMount); }\n";
echo "})();\n";
