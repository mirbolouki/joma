<?php
/**
 * Javad AI — آزمون دکمهٔ تست اتصال Provider
 * ---------------------------------------------------------------------
 * اجرا: node tools/php-wasm-driver.mjs javad-ai/tests/provider-test.php
 *
 * ⚠️ هیچ درخواست واقعی به شبکه در این آزمون فرستاده نمی‌شود.
 *    رفتار با Provider جعلی (mock) و پیکربندی ساختگی سنجیده می‌شود.
 *    «اتصال زنده» فقط با پاسخ واقعی Provider اصلی اعلام می‌شود.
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

$ROOT = dirname(__DIR__);
require_once $ROOT . '/config.php';
require_once $ROOT . '/lib/provider-test.php';

echo "Javad AI — آزمون تست اتصال\n";

// ══════════════════════════════════════════════════════════════════
group('۱. درخواست تست بی‌خطر است');

$p = javad_provider_test_prompt();
ok($p !== '', 'متن تست وجود دارد');
ok(str_contains($p, 'OK'), 'متن تست ساده و قطعی است');
ok(!preg_match('/[\x{0600}-\x{06FF}]/u', $p), 'هیچ متن فارسی/داده‌ای در پرامپت نیست');
ok(mb_strlen($p, 'UTF-8') < 100, 'پرامپت کوتاه است');
ok(!preg_match('/\b09\d{9}\b/', $p), 'بدون شماره تلفن');
ok(!str_contains($p, 'کلینیک'), 'بدون اشاره به کلینیک');

// ══════════════════════════════════════════════════════════════════
group('۲. ساختار نتیجه');

$r = javad_provider_test_run();
foreach (['ran','live','state','provider','model','error_code','error_message',
          'latency_ms','execution_mode','http_status','attempts','note'] as $k) {
    ok(array_key_exists($k, $r), "کلید «$k» در نتیجه هست");
}

ok(is_bool($r['live']), 'live بولین است');
ok(is_string($r['state']), 'state رشته است');
ok(is_string($r['note']) && $r['note'] !== '', 'یادداشت توضیحی دارد');

// ══════════════════════════════════════════════════════════════════
group('۳. اتصال زنده اعلام نمی‌شود مگر واقعاً زنده باشد');

ok($r['live'] === false || $r['execution_mode'] === 'live', 'live فقط با execution_mode=live');
if ($r['live']) {
    ok($r['provider'] === (string)(llm_config()['provider'] ?? ''), 'زنده فقط از Provider اصلی');
}

// حالت‌های غیرزنده باید دلیل داشته باشند
if (!$r['live']) {
    ok(in_array($r['state'], ['offline_engine','no_key','no_model','throttled','fallback_only','failed','not_run'], true),
       'حالت غیرزنده یکی از حالت‌های شناخته‌شده است (' . $r['state'] . ')');
    ok($r['note'] !== '', 'دلیل غیرزنده بودن توضیح داده شده');
}

// fallback هرگز live نیست
ok(!($r['state'] === 'fallback_only' && $r['live'] === true), 'fallback هرگز «اتصال زنده» نیست');

// ══════════════════════════════════════════════════════════════════
group('۴. کلید هرگز افشا نمی‌شود');

$src = (string)file_get_contents($ROOT . '/lib/provider-test.php');
ok(!preg_match('/api_key\s*=>/', $src), 'کلید در خروجی قرار نمی‌گیرد');
ok(!preg_match('/return[^;]*api_key/', $src), 'کلید در مقدار بازگشتی نیست');
ok(substr_count($src, 'api_key') <= 1, 'کلید فقط برای بررسی وجود خوانده می‌شود');
ok(str_contains($src, 'کلید API هرگز'), 'هشدار در کد ثبت شده');
ok(!preg_match('/\bkey_preview\b|\bkey_masked\b/', $src), 'هیچ نمایش جزئی از کلید وجود ندارد');
ok(!in_array('api_key', array_keys($r), true), 'نتیجه هیچ فیلد کلیدی ندارد');

// ══════════════════════════════════════════════════════════════════
group('۵. هیچ تنظیمی تغییر نمی‌کند');

ok(!str_contains($src, 'javad_settings_set'), 'تنظیمات ذخیره نمی‌شود');
ok(!str_contains($src, 'file_put_contents'), 'هیچ فایلی نوشته نمی‌شود');
ok(!str_contains($src, 'header(') , 'هیچ هدر HTTP تغییر نمی‌کند');
ok(str_contains($src, 'max_tokens\' => 8') || str_contains($src, "'max_tokens' => 8"), 'سقف توکن تست پایین است');
ok(str_contains($src, "'temperature' => 0.0") || str_contains($src, '0.0'), 'دمای تست صفر است');
ok(str_contains($src, 'javad_provider_test_allowed'), 'محدودیت نرخ دارد');
ok(str_contains($src, "'connectivity_test'"), 'هدف درخواست مشخص و بی‌خطر است');

// ══════════════════════════════════════════════════════════════════
group('۶. دسترسی: فقط مدیر + CSRF');

$admin = (string)file_get_contents($ROOT . '/admin/index.php');
ok(str_contains($admin, "role'] === 'admin'") || str_contains($admin, "=== 'admin'"), 'فقط نقش admin');
ok(str_contains($admin, 'javad_csrf_verify'), 'CSRF بررسی می‌شود');
ok(str_contains($admin, 'do_provider_test'), 'دکمهٔ تست در فرم است');
ok(strpos($admin, 'javad_csrf_verify') < strpos($admin, 'do_provider_test'), 'CSRF قبل از اجرای تست');
ok(str_contains($admin, 'تست واقعی اتصال'), 'بخش تست در صفحه هست');
ok(str_contains($admin, 'کلید API') && str_contains($admin, 'نمایش داده نمی‌شود'), 'هشدار عدم نمایش کلید در صفحه');
ok(str_contains($admin, 'اتصال فنی') , 'ادعای بالینی رد شده');

// ══════════════════════════════════════════════════════════════════
group('۷. تفکیک زنده از جایگزین در کد');

ok(str_contains($src, "\$mode === 'live'"), 'شرط execution_mode=live');
ok(str_contains($src, '$servedBy === $primary'), 'شرط Provider اصلی');
ok(str_contains($src, "'fallback_only'"), 'حالت جایگزین جدا شده');
ok(str_contains($src, "'failed'"), 'حالت شکست جدا شده');
ok(str_contains($src, 'http_status'), 'کد وضعیت HTTP در نتیجه هست');
ok(str_contains($src, 'latency_ms'), 'زمان پاسخ در نتیجه هست');

$total = $PASS + $FAIL;
echo "\n" . str_repeat('═', 60) . "\n";
echo "PASS=$PASS FAIL=$FAIL TOTAL=$total\n";
if ($FAIL > 0) { echo "ناموفق:\n"; foreach ($FAILS as $f) { echo "  • $f\n"; } }
else { echo "✅ همه آزمون‌های تست اتصال موفق\n"; }
echo str_repeat('═', 60) . "\n";
