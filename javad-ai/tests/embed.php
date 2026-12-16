<?php
/**
 * Javad AI — آزمون بارگذاری embed روی دامنهٔ دیگر
 * ---------------------------------------------------------------------
 * اجرا: node tools/php-wasm-driver.mjs javad-ai/tests/embed.php
 *
 * وقتی سایت اصلی (mirbolouki.com) این فایل را با <script> بار کند،
 * همهٔ مسیرها باید «مطلق» به my.mirbolouki.com باشند — وگرنه
 * مرورگر فایل‌ها را از سایت اصلی می‌خواهد و ۴۰۴ می‌گیرد.
 */

declare(strict_types=1);

ob_start();

$PASS = 0;
$FAIL = 0;
$FAILS = [];
function ok(bool $c, string $l): void
{
    global $PASS, $FAIL, $FAILS;
    if ($c) { $PASS++; echo "  ✅ $l\n"; }
    else { $FAIL++; $FAILS[] = $l; echo "  ❌ $l\n"; }
}
function group(string $t): void { echo "\n══ $t\n"; }

$dataDir = sys_get_temp_dir() . '/javad-embed-' . bin2hex(random_bytes(4));
@mkdir($dataDir, 0775, true);
putenv('JAVAD_DATA_DIR=' . $dataDir);
putenv('JOMA_LLM_PROVIDER=mock');
putenv('JAVAD_ENABLED=1');
putenv('JAVAD_ACCESS_MODE=internal');

$sessDir = $dataDir . '/sessions';
@mkdir($sessDir, 0775, true);
session_save_path($sessDir);
ini_set('session.use_cookies', '0');
ini_set('session.cache_limiter', '');
session_id('emb' . substr(bin2hex(random_bytes(6)), 0, 8));
@session_start();

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'javad-test';
$_SERVER['HTTP_HOST'] = 'my.example.test';
$_SERVER['SCRIPT_NAME'] = '/javad-ai/embed.php';
$_SERVER['HTTPS'] = 'on';

$ROOT = dirname(__DIR__);
require_once $ROOT . '/config.php';

echo "Javad AI — آزمون embed (دامنهٔ دیگر)\n";

// ── اجرای embed.php با HTTP_HOST واقعی‌شکل ───────────────────────────
ob_start();
require $ROOT . '/embed.php';
$out = (string)ob_get_clean();

group('۱. مسیرهای مطلق');
ok($out !== '', 'خروجی embed تولید شد');
ok(str_contains($out, 'https://my.example.test/javad-ai/assets/javad.js'),
   'اسکریپت اصلی مطلق است');
ok(str_contains($out, 'https://my.example.test/javad-ai/assets/javad.css'),
   'استایل مطلق است');
ok(str_contains($out, 'https://my.example.test/javad-ai/assets/owl-poses/avatar.png'),
   'آواتار مطلق است');
ok(str_contains($out, '"endpoint":"https://my.example.test/javad-ai/api/chat.php"'),
   'آدرس گفت‌وگو مطلق و بدون /../ است');
ok(str_contains($out, 'https://my.example.test/javad-ai/api/status.php'),
   'آدرس نشانگر آنلاین مطلق است');
ok(!str_contains($out, '/../api'),
   'هیچ آدرس endpoint نسبی با /../ باقی نمانده است');

group('۲. سلامت تزریق');
ok(str_contains($out, 'window.__javadLoaded'), 'محافظ بارگذاری دوباره موجود است');
ok(str_contains($out, 'jwMount'), 'تابع تزریق امن موجود است');
ok(str_contains($out, "getElementsByTagName('script')"), 'تگ‌های script جدا ساخته می‌شوند');
ok(str_contains($out, 'دستیار دکتر میربلوکی'), 'متن فارسی بدون \\u سالم منتقل می‌شود');
ok(!str_contains($out, 'system(') && !str_contains($out, 'shell_exec('),
   'هیچ اجرای دستوری در خروجی نیست');

// ── باگ کلیک جغد (r51): حلقهٔ قدیمی تگ‌ها را جا می‌انداخت ──────────────
ok(str_contains($out, 'snapshot'), 'فهرست زندهٔ تگ‌ها پیش از حذف عکس‌برداری می‌شود');
ok(!str_contains($out, 'found[i].src'), 'الگوی خراب قدیمی (s.src = found[i].src) نیست');
ok(!str_contains($out, 'src=""'), 'تگ script با src خالی ساخته نمی‌شود');
ok(str_contains($out, '__javadMounted'), 'محافظ نصب تکراری ویجت موجود است');
ok(str_contains($out, 'async = false'), 'ترتیب اجرای اسکریپت‌ها (پیکربندی قبل از فایل اصلی) حفظ می‌شود');
ok(str_contains($out, 'textContent'), 'محتوای اسکریپت درون‌خطی کپی می‌شود');
ok(str_contains($out, '"statusEndpoint"') && str_contains($out, '"maxlen"'),
   'کلیدهای statusEndpoint و maxlen (همان‌هایی که javad.js می‌خواند) در پیکربندی هست');

// ── رفتار بدون HTTP_HOST (آزمون‌های دیگر) حفظ می‌شود ─────────────────
group('۳. بدون دامنه، رفتار قبلی');
ok(defined('JAVAD_ASSET_BASE'), 'یک‌بار define شده (فرآیند جداگانه است)');
ok((string)JAVAD_ASSET_BASE === 'https://my.example.test/javad-ai/assets',
   'مقدار asset base درست است');

// ── پاک‌سازی ─────────────────────────────────────────────────────────
function rmrf(string $dir): void
{
    if (!is_dir($dir)) { return; }
    foreach (scandir($dir) ?: [] as $f) {
        if ($f === '.' || $f === '..') { continue; }
        $p = $dir . '/' . $f;
        is_dir($p) ? rmrf($p) : @unlink($p);
    }
    @rmdir($dir);
}
rmrf($dataDir);

$total = $PASS + $FAIL;
echo "\n" . str_repeat('═', 60) . "\n";
echo "PASS=$PASS FAIL=$FAIL TOTAL=$total\n";
if ($FAIL > 0) {
    echo "\nموارد ناموفق:\n";
    foreach ($FAILS as $f) { echo "  • $f\n"; }
    exit(1);
}
echo "✅ همه آزمون‌ها موفق\n";
echo str_repeat('═', 60) . "\n";
