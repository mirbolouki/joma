<?php
/**
 * Javad AI — اطلاعات محیط سرور (حداقلی، فقط مدیر)
 * برای تشخیص اینکه چرا .htaccess اعمال می‌شود یا نه.
 * هیچ مسیر حساس یا کلیدی چاپ نمی‌شود.
 */
declare(strict_types=1);
ini_set('display_errors', '0');
error_reporting(E_ALL);
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require_once dirname(__DIR__) . '/config.php';

function jp(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$user = javad_current_user();
$isAdmin = $user !== null && ($user['role'] ?? '') === 'admin';
$keySet = defined('JAVAD_DIAG_KEY') && (string)JAVAD_DIAG_KEY !== '';
$keyOk = $keySet && isset($_GET['key']) && is_string($_GET['key'])
    && $_GET['key'] !== '' && hash_equals((string)JAVAD_DIAG_KEY, (string)$_GET['key']);

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

if (!$isAdmin && !$keyOk) {
    http_response_code(403);
    echo '<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><title>دسترسی</title>'
       . '<body style="font-family:Tahoma;padding:40px;text-align:center;line-height:2">'
       . '<h2>دسترسی مجاز نیست</h2><p>فقط مدیر سامانه یا با کلید دسترسی.</p></body></html>';
    exit;
}

$server = (string)($_SERVER['SERVER_SOFTWARE'] ?? '(نامعلوم)');
$docRoot = (string)($_SERVER['DOCUMENT_ROOT'] ?? '(نامعلوم)');
$script = (string)($_SERVER['SCRIPT_FILENAME'] ?? '(نامعلوم)');
$htaccessApplies = is_file(dirname(__DIR__) . '/.htaccess');
$modRewrite = function_exists('apache_get_modules') ? in_array('mod_rewrite', apache_get_modules(), true) : null;
?>
<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>اطلاعات محیط سرور</title>
<style>
body{margin:0;background:#f7f5f1;color:#0e2233;font-family:Vazirmatn,Tahoma,sans-serif;line-height:2;font-size:15px}
.w{max-width:780px;margin:0 auto;padding:26px 18px 60px}
h1{font-size:21px;margin:0 0 18px}
table{width:100%;border-collapse:collapse;background:#fff;border:1px solid #e7e2d9;border-radius:12px;overflow:hidden}
th,td{text-align:right;padding:11px 14px;border-bottom:1px solid #f0ece4;font-size:13.5px;vertical-align:top}
th{width:40%;color:#5f6b77;font-weight:600}
code{direction:ltr;display:inline-block;background:#f1f5f9;padding:1px 6px;border-radius:6px;font-size:12px;word-break:break-all}
.ok{color:#0f766e;font-weight:700}.no{color:#9c4a33;font-weight:700}.unk{color:#b08d57;font-weight:700}
</style></head><body><div class="w">
<h1>اطلاعات محیط سرور</h1>
<table>
  <tr><th>نرم‌افزار سرور</th><td><code><?= jp($server) ?></code></td></tr>
  <tr><th>نسخهٔ PHP</th><td><?= jp(PHP_VERSION) ?></td></tr>
  <tr><th>Document Root</th><td><code><?= jp($docRoot) ?></code></td></tr>
  <tr><th>مسیر این فایل</th><td><code><?= jp($script) ?></code></td></tr>
  <tr><th>فایل .htaccess موجود</th><td><?= $htaccessApplies ? '<span class="ok">بله</span>' : '<span class="no">نه</span>' ?></td></tr>
  <tr><th>mod_rewrite</th><td><?= $modRewrite === null ? '<span class="unk">قابل تشخیص نیست</span>' : ($modRewrite ? '<span class="ok">فعال</span>' : '<span class="no">غیرفعال</span>') ?></td></tr>
  <tr><th>open_basedir</th><td><code><?= jp(ini_get('open_basedir') ?: '(خالی — محدودیتی نیست)') ?></code></td></tr>
  <tr><th>پوشهٔ موقت</th><td><code><?= jp(sys_get_temp_dir()) ?></code></td></tr>
</table>
<p style="font-size:12.5px;color:#5f6b77;margin-top:16px">
  اگر «نرم‌افزار سرور» شامل Apache یا LiteSpeed بود، فایل .htaccess اعمال می‌شود.
  اگر Nginx بود، .htaccess اعمال نمی‌شود و بستهٔ دانش باید فیزیکاً بیرون از پوشهٔ سایت باشد.
</p>
</div></body></html>
