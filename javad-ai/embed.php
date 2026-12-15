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

$cfg = [
    'endpoint' => javad_api_url(),
    'base'     => $jv['base'] . '/',
    'avatar'   => $jv['base'] . '/owl-poses/avatar.png',
    'csrf'     => javad_csrf_token(),
    'intro'    => (string)JAVAD_INTRO,
    'disc'     => (string)JAVAD_DISCLOSURE,
    'maxLen'   => (int)JAVAD_MAX_INPUT_CHARS,
    'errors'   => [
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
// ⚠️ تگ‌های <script> داخل innerHTML اجرا نمی‌شوند — باید جدا ساخته شوند.
echo "    var tmp = document.createElement('div');\n";
echo "    tmp.innerHTML = html;\n";
echo "    var scripts = [];\n";
echo "    var found = tmp.getElementsByTagName('script');\n";
echo "    for (var i = 0; i < found.length; i++) {\n";
echo "      var s = document.createElement('script');\n";
echo "      s.src = found[i].src;\n";
echo "      s.defer = true;\n";
echo "      scripts.push(s);\n";
echo "      found[i].parentNode.removeChild(found[i]);\n";
echo "    }\n";
echo "    while (tmp.firstChild) { document.body.appendChild(tmp.firstChild); }\n";
echo "    for (var j = 0; j < scripts.length; j++) { document.body.appendChild(scripts[j]); }\n";
echo "  }\n";
echo "  if (document.body) { jwMount(); }\n";
echo "  else { document.addEventListener('DOMContentLoaded', jwMount); }\n";
echo "})();\n";
