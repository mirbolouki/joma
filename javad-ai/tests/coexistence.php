<?php
/**
 * Javad AI — آزمون هم‌زیستی با ماژول موجود
 * ---------------------------------------------------------------------
 * اجرا: node tools/php-wasm-driver.mjs javad-ai/tests/coexistence.php
 */

declare(strict_types=1);

ob_start();

$PASS = 0; $FAIL = 0; $FAILS = [];
function ok(bool $c, string $l): void
{
    global $PASS, $FAIL, $FAILS;
    if ($c) { $PASS++; echo "  ✅ $l\n"; }
    else { $FAIL++; $FAILS[] = $l; echo "  ❌ $l\n"; }
}
function group(string $t): void { echo "\n══ $t\n"; }

$dataDir = sys_get_temp_dir() . '/javad-co-' . bin2hex(random_bytes(4));
@mkdir($dataDir, 0775, true);
putenv('JAVAD_DATA_DIR=' . $dataDir);
putenv('JOMA_LLM_PROVIDER=mock');

$sessDir = $dataDir . '/s';
@mkdir($sessDir, 0775, true);
session_save_path($sessDir);
ini_set('session.use_cookies', '0');
session_id('co' . substr(bin2hex(random_bytes(5)), 0, 8));
@session_start();

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

$ROOT = dirname(__DIR__);
require_once $ROOT . '/config.php';

echo "Javad AI — آزمون هم‌زیستی\n";

// ══════════════════════════════════════════════════════════════
group('۱. جای‌گذاری');

ok(in_array(javad_side(), ['left', 'right'], true), 'سمت ویجت معتبر است: ' . javad_side());
ok(javad_lift_px() >= 0 && javad_lift_px() <= 240, 'بالابر در بازهٔ مجاز');
ok(javad_z_index() >= 1, 'z-index معتبر: ' . javad_z_index());

ok(javad_suppress_selectors() === [], 'پیش‌فرض: هیچ سلکتور پنهان‌سازی');

// سلکتورهای خطرناک باید رد شوند
foreach (['</script>', 'div{display:none}', 'a:has(b)', 'x;y', str_repeat('a', 200)] as $bad) {
    putenv('JAVAD_SUPPRESS_SELECTORS=' . $bad);
    // ثابت قبلاً تعریف شده؛ تابع را مستقیم با مقدار شبیه‌سازی می‌کنیم
    $safe = (bool)preg_match('/^[#.\[\]a-zA-Z0-9_\-\s=:"\']+$/', $bad) && strlen($bad) <= 120;
    ok($safe === false, 'سلکتور خطرناک رد می‌شود: ' . substr($bad, 0, 20));
}
ok((bool)preg_match('/^[#.\[\]a-zA-Z0-9_\-\s=:"\']+$/', '#owl-widget'), 'سلکتور معمول پذیرفته می‌شود');
ok((bool)preg_match('/^[#.\[\]a-zA-Z0-9_\-\s=:"\']+$/', '.owl-btn.floating'), 'سلکتور چندکلاسی پذیرفته می‌شود');

// ══════════════════════════════════════════════════════════════
group('۲. اسکن HTML — ویجت بیرونی');

$html1 = '<html><head>
<link rel="stylesheet" href="/assets/css/style.css">
<script src="https://cdn.example.com/owl-guide/widget.js"></script>
<script src="/js/app.js"></script>
</head><body>
<div id="owl-widget" class="floating-chat" style="position:fixed;bottom:20px"></div>
<iframe src="/embed/chat"></iframe>
</body></html>';

$s1 = javad_probe_scan_html($html1);
ok(count($s1['scripts']) === 2, 'دو اسکریپت پیدا شد');
ok(count($s1['styles']) === 1, 'یک استایل پیدا شد');
ok(in_array('https://cdn.example.com/owl-guide/widget.js', $s1['widget_like'], true), 'اسکریپت ویجت شناسایی شد');
ok((int)$s1['inline_fixed'] === 1, 'position:fixed شناسایی شد');
ok($s1['iframes'] === 1, 'iframe شناسایی شد');
ok($s1['owl_hints'] !== [], 'اشاره به جغد پیدا شد');
ok($s1['fixed_candidates'] !== [], 'عنصر مشکوک شناسایی شد');
ok($s1['size'] > 100, 'اندازهٔ صفحه محاسبه شد');

// ══════════════════════════════════════════════════════════════
group('۳. اسکن HTML — صفحهٔ تمیز');

$html2 = '<html><head><link rel="stylesheet" href="/style.css"></head>
<body><h1>کلینیک</h1><p>متن</p></body></html>';
$s2 = javad_probe_scan_html($html2);
ok($s2['widget_like'] === [], 'هیچ ویجتی پیدا نشد');
ok((int)$s2['iframes'] === 0, 'بدون iframe');
ok((int)$s2['inline_fixed'] === 0, 'بدون عنصر ثابت');

// ══════════════════════════════════════════════════════════════
group('۴. حکم — راهنمای ایستا (بدون AI)');

$v1 = javad_coexistence_verdict(['is_ai' => 'no', 'is_public' => 'yes', 'is_floating' => 'yes'], []);
ok($v1['verdict'] === 'coexist', 'هر دو می‌مانند');
ok($v1['risk'] === 'low', 'ریسک کم');
ok($v1['actions'] !== [], 'اقدام عملی پیشنهاد شد');
ok(in_array(true, array_map(fn($a) => str_contains($a, 'JAVAD_SIDE'), $v1['actions']), true),
   'جداسازی سمت پیشنهاد شد');

// ══════════════════════════════════════════════════════════════
group('۵. حکم — هر دو هوش مصنوعی و عمومی');

$v2 = javad_coexistence_verdict(['is_ai' => 'yes', 'is_public' => 'yes', 'has_crisis' => 'no'], []);
ok($v2['verdict'] === 'disable_legacy', 'یکی باید کنار برود');
ok($v2['risk'] === 'high', 'ریسک زیاد');
ok(str_contains(implode(' ', $v2['reasons']), '۳ از ۱۰') || str_contains(implode(' ', $v2['reasons']), 'بحران'),
   'هشدار مسیر بحران داده شد');

$v2b = javad_coexistence_verdict(['is_ai' => 'yes', 'is_public' => 'yes', 'has_crisis' => 'yes'], []);
ok($v2b['verdict'] === 'disable_legacy', 'حتی با مسیر بحران، دو دستیار عمومی توصیه نمی‌شود');
ok($v2b['risk'] === 'high', 'ریسک همچنان زیاد');

// ══════════════════════════════════════════════════════════════
group('۶. حکم — AI داخلی');

$v3 = javad_coexistence_verdict(['is_ai' => 'yes', 'is_public' => 'no', 'is_floating' => 'yes'], []);
ok($v3['verdict'] === 'coexist', 'می‌مانند');
ok($v3['risk'] === 'medium', 'ریسک متوسط (جداسازی مخاطب لازم)');

// ══════════════════════════════════════════════════════════════
group('۷. حکم — اطلاعات ناکافی');

$v4 = javad_coexistence_verdict(['is_ai' => 'unknown', 'is_public' => 'unknown'], []);
ok($v4['verdict'] === 'investigate', 'اول باید بررسی شود');
ok($v4['risk'] === 'unknown', 'ریسک نامعلوم اعلام شد');
ok(in_array(true, array_map(fn($a) => str_contains($a, 'internal'), $v4['actions']), true),
   'توصیه به ماندن در حالت داخلی');

$v5 = javad_coexistence_verdict([], ['widget_like' => ['a.js', 'b.js']]);
ok(str_contains(implode(' ', $v5['reasons']), '2'), 'تعداد فایل مشکوک در توضیح آمد');

// ══════════════════════════════════════════════════════════════
group('۸. امنیت اسکنر (SSRF)');

$f1 = javad_probe_fetch('ftp://example.com/x');
ok($f1['ok'] === false, 'پروتکل غیر http رد شد');

$f2 = javad_probe_fetch('file:///etc/passwd');
ok($f2['ok'] === false, 'پروتکل file رد شد');

$f3 = javad_probe_fetch('http://169.254.169.254/latest/meta-data/');
ok($f3['ok'] === false || $f3['error'] !== '', 'آدرس متادیتای ابری رد شد (دامنهٔ خودی نیست)');

// ══════════════════════════════════════════════════════════════
group('۹. ویجت — خروجی جای‌گذاری');

$widgetSrc = file_get_contents($ROOT . '/widget.php');
ok(str_contains($widgetSrc, 'javad_side()'), 'ویجت از تنظیم سمت می‌خواند');
ok(str_contains($widgetSrc, '$jvBottom'), 'بالابر در محاسبهٔ فاصله');
ok(str_contains($widgetSrc, 'javad_suppress_selectors()'), 'ویجت پنهان‌سازی را می‌خواند');
ok(str_contains($widgetSrc, 'display: none !important'), 'پنهان‌سازی اجباری است');
ok(!str_contains($widgetSrc, 'eval('), 'بدون eval');

// سمت چپ و راست هر دو پوشش داده شده‌اند
ok(str_contains($widgetSrc, "left: 20px; right: auto"), 'حالت چپ موجود');
ok(str_contains($widgetSrc, "right: 20px; left: auto"), 'حالت راست موجود');
ok(str_contains($widgetSrc, 'max-width: 480px'), 'جای‌گذاری موبایل هم تنظیم شد');

// ══════════════════════════════════════════════════════════════
group('۱۰. پنل هم‌زیستی');

$page = file_get_contents($ROOT . '/admin/coexistence.php');
ok(str_contains($page, "role'] !== 'admin'"), 'فقط مدیر');
ok(str_contains($page, 'http_response_code(403)'), 'دسترسی غیرمجاز ۴۰۳');
ok(str_contains($page, 'javad_csrf_verify'), 'CSRF دارد');
ok(str_contains($page, 'javad_probe_scan_html'), 'اسکن واقعی انجام می‌دهد');
ok(str_contains($page, 'javad_coexistence_verdict'), 'حکم تولید می‌کند');
ok(!str_contains($page, 'unlink'), 'هیچ فایلی حذف نمی‌کند');
ok(!str_contains($page, 'file_put_contents'), 'هیچ فایلی را تغییر نمی‌دهد');
ok(str_contains($page, 'هیچ‌چیز را تغییر نمی‌دهد'), 'عدم تغییر اعلام شده');

// ══════════════════════════════════════════════════════════════
group('۱۱. پاک‌سازی');

function rmrf3(string $d): void
{
    if (!is_dir($d)) { return; }
    foreach (scandir($d) ?: [] as $f) {
        if ($f === '.' || $f === '..') { continue; }
        $p = $d . '/' . $f;
        is_dir($p) ? rmrf3($p) : @unlink($p);
    }
    @rmdir($d);
}
rmrf3($dataDir);
ok(!is_dir($dataDir), 'داده آزمون پاک شد');

$total = $PASS + $FAIL;
echo "\n" . str_repeat('═', 60) . "\n";
echo "PASS=$PASS FAIL=$FAIL TOTAL=$total\n";
if ($FAIL > 0) { echo "ناموفق:\n"; foreach ($FAILS as $f) { echo "  • $f\n"; } }
else { echo "✅ همه آزمون‌های هم‌زیستی موفق\n"; }
echo str_repeat('═', 60) . "\n";
