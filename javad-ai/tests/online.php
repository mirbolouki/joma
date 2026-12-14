<?php
/**
 * Javad AI — آزمون نشانگر آنلاین جغد
 * ---------------------------------------------------------------------
 * اجرا: node tools/php-wasm-driver.mjs javad-ai/tests/online.php
 *
 * 🔒 قاعدهٔ پایه: سبز فقط وقتی Provider اصلی واقعاً آمادهٔ پاسخ‌گویی است.
 *    fallback / local / mock / صفحهٔ باز — هیچ‌کدام سبز نمی‌شوند.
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
require_once $ROOT . '/lib/online.php';

echo "Javad AI — آزمون نشانگر آنلاین\n";

function ocfg(string $prov, string $key = 'k-12345678', string $model = 'gpt-4o-mini'): array
{
    return [
        'provider' => $prov,
        'providers' => [
            'chabokan'          => ['api_key' => $key, 'model' => $model, 'base_url' => 'https://ai.chabokan.net/v1'],
            'openai_compatible' => ['api_key' => $key, 'model' => $model, 'base_url' => 'https://example.test/v1'],
            'gemini'            => ['api_key' => $key, 'model' => $model, 'base_url' => 'https://example.test/v1beta'],
            'local'             => ['api_key' => '', 'model' => $model, 'base_url' => 'http://127.0.0.1:11434/v1'],
            'mock'              => ['model' => 'mock-1'],
        ],
    ];
}

// ══════════════════════════════════════════════════════════════════
group('۱. Provider اصلی آماده → سبز');

foreach (['chabokan', 'openai_compatible', 'gemini'] as $prov) {
    $v = javad_online_verdict(ocfg($prov));
    ok($v['state'] === 'online', 'Provider اصلی «' . $prov . '» + کلید + مدل → online');
}
ok(javad_online_verdict(ocfg('chabokan'))['label'] === 'آنلاین', 'برچسب فارسی «آنلاین»');

// ══════════════════════════════════════════════════════════════════
group('۲. fallback / local / mock هرگز سبز نمی‌شوند');

foreach (['local', 'mock', 'offline', ''] as $prov) {
    $v = javad_online_verdict(ocfg($prov));
    ok($v['state'] !== 'online', '«' . ($prov === '' ? '(خالی)' : $prov) . '» هرگز online نمی‌شود (' . $v['state'] . ')');
}

// ══════════════════════════════════════════════════════════════════
group('۳. کلید یا مدل ناقص → آفلاین، نه سبز');

$v = javad_online_verdict(ocfg('chabokan', '', 'gpt-4o-mini'));
ok($v['state'] === 'offline', 'بدون کلید API → offline');

$v = javad_online_verdict(ocfg('chabokan', 'k-12345678', ''));
ok($v['state'] === 'offline', 'بدون نام مدل → offline');

$v = javad_online_verdict(ocfg('chabokan', '   ', 'gpt-4o-mini'));
ok($v['state'] === 'offline', 'کلید فقط دارای فاصله → offline');

// ══════════════════════════════════════════════════════════════════
group('۴. سابقهٔ شکست واقعی → سبز نمی‌دهد');

$v = javad_online_verdict(ocfg('chabokan'), false);
ok($v['state'] === 'degraded', 'آخرین تلاش واقعی ناموفق → degraded (نه online)');
ok($v['state'] !== 'online', 'degraded سبز نیست');

$v = javad_online_verdict(ocfg('chabokan'), true);
ok($v['state'] === 'online', 'آخرین تلاش واقعی موفق → online');

// ══════════════════════════════════════════════════════════════════
group('۵. هیچ داده حساسی در پاسخ نیست');

$s = javad_online_status(false);
foreach (['api_key', 'sk-', 'chabokan', 'gpt-4o', 'base_url', 'http://', 'https://'] as $leak) {
    ok(!str_contains(json_encode($s, JSON_UNESCAPED_UNICODE), $leak),
       'پاسخ وضعیت «' . $leak . '» را لو نمی‌دهد');
}
ok(isset($s['state'], $s['label'], $s['checked_at']), 'کلیدهای اصلی پاسخ موجودند');
ok(!isset($s['provider']) && !isset($s['model']), 'نام Provider و مدل برگردانده نمی‌شود');

// ══════════════════════════════════════════════════════════════════
group('۶. UI: نشانگر روی Wrapper است، نه روی تصویر جغد');

$ui  = (string)file_get_contents($ROOT . '/ui.php');
$css = (string)file_get_contents($ROOT . '/assets/javad.css');
$js  = (string)file_get_contents($ROOT . '/assets/javad.js');

ok(str_contains($ui, 'data-jw="online"'), 'عنصر نشانگر با قلاب data-jw="online" در ui.php هست');
ok(str_contains($ui, 'statusEndpoint'), 'آدرس وضعیت به اسکریپت داده می‌شود');
preg_match('/<img class="jw-launcher-owl"[^>]*>/', $ui, $m);
$owlTag = $m[0] ?? '';
ok($owlTag !== '' && !str_contains($owlTag, 'online'), 'تگ تصویر جغد دست‌نخورده و جدا از نشانگر است');
ok(str_contains($ui, 'jw-launcher-dot'), 'نشانگر عنصر جداگانه درون دکمه است (Overlay)');

// CSS
ok(preg_match('/\.jw-launcher-dot\{?[^}]*top\s*:\s*7px/s', $css) === 1
   || preg_match('/\.jw-launcher-dot\s*\{[^}]*top\s*:\s*7px/s', $css) === 1,
   'نشانگر در گوشهٔ بالایی قرار دارد');
ok(str_contains($css, '.jw-launcher-dot[data-state="online"]'), 'سبز فقط برای data-state="online"');
ok(!preg_match('/\.jw-launcher-dot\s*\{[^}]*background\s*:\s*#3fa86b/s', $css),
   'پیش‌فرض نشانگر سبز نیست');
ok(str_contains($css, 'prefers-reduced-motion'), 'prefers-reduced-motion رعایت شده');
ok(str_contains($css, 'jw-online-pulse'), 'پالس نرم تعریف شده');
// فقط بلوک نشانگر را نگاه کن، نه کل فایل (jw-dot جای دیگری pulse دارد)
$dotBlocks = '';
if (preg_match_all('/\.jw-launcher-dot[^{]*\{[^}]*\}/s', $css, $mm)) {
    $dotBlocks = implode("\n", $mm[0]);
}
ok(!str_contains($dotBlocks, 'infinite'), 'نشانگر هیچ انیمیشن بی‌پایانی ندارد');

// JS
ok(str_contains($js, 'refreshOnline'), 'تابع به‌روزرسانی وضعیت وجود دارد');
ok(str_contains($js, 'statusEndpoint'), 'از آدرس وضعیت واقعی استفاده می‌کند');
ok(str_contains($js, "setOnline('unknown'"), 'در خطا و تردید، وضعیت خنثی است');
ok(!str_contains($js, "setOnline('online'"), 'اسکریپت خودش سبز نمی‌کند — فقط از پاسخ سرور می‌گیرد');
ok(str_contains($js, 'setInterval(refreshOnline'), 'وضعیت دوره‌ای تازه‌سازی می‌شود');
ok(!str_contains($js, "data-state=\"online\"") && !preg_match('/setOnline\([^)]*online/', $js),
   'هیچ مسیر نمایشی مستقل از سرور سبز نمی‌کند');
ok(!str_contains($js, 'navigator.onLine'), 'وضعیت با navigator.onLine حدس زده نمی‌شود');

// ══════════════════════════════════════════════════════════════════
group('۷. endpoint وضعیت وجود دارد و fail-closed است');

$ep = (string)@file_get_contents($ROOT . '/api/status.php');
ok($ep !== '', 'api/status.php موجود است');
ok(str_contains($ep, 'javad_csrf_check'), 'CSRF الزامی است');
ok(str_contains($ep, '>= 405') || str_contains($ep, '405'), 'فقط POST');
ok(!str_contains($ep, 'api_key'), 'هیچ اشاره‌ای به کلید API در endpoint نیست');
ok(str_contains($ep, "'unknown'"), 'در خطای پیش‌بینی‌نشده، وضعیت unknown برمی‌گردد');

$total = $PASS + $FAIL;
echo "\n" . str_repeat('═', 60) . "\n";
echo "PASS=$PASS FAIL=$FAIL TOTAL=$total\n";
if ($FAIL > 0) { echo "ناموفق:\n"; foreach ($FAILS as $f) { echo "  • $f\n"; } }
else { echo "✅ همه آزمون‌های نشانگر آنلاین موفق\n"; }
echo str_repeat('═', 60) . "\n";
