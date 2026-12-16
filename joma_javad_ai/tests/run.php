<?php
/**
 * Javad AI — آزمون ماژول دروپال 7 (joma_javad_ai)
 * ---------------------------------------------------------------------
 * اجرا: node tools/php-wasm-driver.mjs joma_javad_ai/tests/run.php
 *
 * ⚠️ صادقانه: این آزمون‌ها با «شبیه‌سازی APIهای دروپال» اجرا می‌شوند،
 * نه روی دروپال واقعی. تست نصب/فعال‌سازی واقعی باید روی سایت
 * (Drupal 7.101) انجام شود و در گزارش تحویل جداگانه اعلام شده است.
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

// ── شبیه‌ساز هسته دروپال 7 ────────────────────────────────────────────
$GLOBALS['jv_vars'] = [];
$GLOBALS['jv_js'] = [];
$GLOBALS['jv_errors'] = [];
$GLOBALS['jv_path'] = 'node/1';

function variable_get($name, $default = null)
{
    return array_key_exists($name, $GLOBALS['jv_vars']) ? $GLOBALS['jv_vars'][$name] : $default;
}
function variable_set($name, $value): void
{
    $GLOBALS['jv_vars'][$name] = $value;
}
function variable_del($name): void
{
    unset($GLOBALS['jv_vars'][$name]);
}
function drupal_add_js($data, $options = [])
{
    $GLOBALS['jv_js'][] = ['data' => $data, 'options' => $options];
    return $data;
}
function current_path(): string
{
    return $GLOBALS['jv_path'];
}
function path_is_admin($path): bool
{
    return $path === 'admin' || strpos($path, 'admin/') === 0;
}
function t($string, $args = [])
{
    return $args ? strtr($string, $args) : $string;
}
function valid_url($uri, $absolute = false): bool
{
    if (!is_string($uri) || $uri === '') { return false; }
    if ($absolute && !preg_match('@^[a-z][a-z0-9+.\-]*://@i', $uri)) { return false; }
    return (bool)filter_var($uri, FILTER_VALIDATE_URL);
}
function form_set_error($name, $message): void
{
    $GLOBALS['jv_errors'][] = [$name, $message];
}
function system_settings_form($form)
{
    $form['#system_settings'] = true;
    return $form;
}
function drupal_get_form($form_id)
{
    $form_state = ['values' => []];
    return $form_id([], $form_state);
}

$ROOT = dirname(__DIR__);
require_once $ROOT . '/joma_javad_ai.module';
require_once $ROOT . '/joma_javad_ai.install';

echo "Javad AI — آزمون ماژول دروپال 7\n";

function reset_stub(): void
{
    $GLOBALS['jv_vars'] = [];
    $GLOBALS['jv_js'] = [];
    $GLOBALS['jv_errors'] = [];
    $GLOBALS['jv_path'] = 'node/1';
    $_SERVER['HTTP_HOST'] = 'mirbolouki.com';
}

// ════════════════════════════════════════════════════════════════════
group('۱. فایل معرفی .info');
$info = (string)file_get_contents($ROOT . '/joma_javad_ai.info');
ok(strpos($info, 'name = ') !== false, 'نام ماژول دارد');
ok((bool)preg_match('/^core = 7\.x$/m', $info), 'core = 7.x (نسخه دروپال 7)');
ok((bool)preg_match('/^version = 7\.x-/m', $info), 'version با پیشوند 7.x');
ok(strpos($info, 'php = 5.6') !== false, 'حداقل نسخه PHP اعلام شده');
ok(strpos($info, 'configure = admin/config/system/joma-javad-ai') !== false,
   'لینک تنظیمات (configure) با مسیر منو یکسان است');
ok(!preg_match('/^(libraries|dependencies|configure|hidden) *=.*8\./mi', $info),
   'هیچ کلید مخصوص دروپال 8+ ندارد');
ok(strpos($info, 'Drupal\\') === false && strpos($info, 'Symfony') === false,
   'هیچ ارجاعی به Drupal 8+/Symfony ندارد');

// ════════════════════════════════════════════════════════════════════
group('۲. ساختار توابع و hookها');
ok(function_exists('joma_javad_ai_init'), 'hook_init تعریف شده');
ok(function_exists('joma_javad_ai_menu'), 'hook_menu تعریف شده');
ok(function_exists('joma_javad_ai_permission'), 'hook_permission تعریف شده');
ok(function_exists('joma_javad_ai_settings_form'), 'فرم تنظیمات تعریف شده');
ok(function_exists('joma_javad_ai_settings_validate'), 'اعتبارسنجی تعریف شده');
ok(function_exists('joma_javad_ai_install'), 'hook_install تعریف شده');
ok(function_exists('joma_javad_ai_uninstall'), 'hook_uninstall تعریف شده');
ok(function_exists('joma_javad_ai_update_7001'), 'hook_update تعریف شده');

$moduleSrc = (string)file_get_contents($ROOT . '/joma_javad_ai.module');
$installSrc = (string)file_get_contents($ROOT . '/joma_javad_ai.install');
$all = $moduleSrc . $installSrc;

preg_match_all('/function\s+([a-z0-9_]+)\s*\(/i', $all, $fm);
$badNames = array_filter($fm[1], static function ($n) {
    return strpos($n, 'joma_javad_ai') !== 0;
});
ok($badNames === [], 'همه توابع با پیشوند ماژول هستند'
    . ($badNames === [] ? '' : ' — ' . implode(',', $badNames)));

// ════════════════════════════════════════════════════════════════════
group('۳. امنیت و سازگاری کد');
ok(!preg_match('/\beval\s*\(|\bexec\s*\(|shell_exec\s*\(|\bsystem\s*\(|passthru\s*\(|proc_open\s*\(|popen\s*\(|assert\s*\(|create_function\s*\(/', $all),
   'هیچ تابع خطرناک اجرایی ندارد');
ok(!preg_match('/file_put_contents\s*\(|\bfwrite\s*\(|unserialize\s*\(|base64_decode\s*\(/', $all),
   'هیچ نوشتن فایل یا unserialize ندارد');
ok(!preg_match('/[^a-z_$]match\s*\(|\?->|\bfn\s*\([^)]*\)\s*=>|str_contains\s*\(|str_starts_with\s*\(/', $all),
   'ساختارهای فقط-PHP8 ندارد (سازگار PHP 5.6 تا 8.x)');
ok(strpos($all, '$_GET') === false && strpos($all, '$_POST') === false && strpos($all, '$_REQUEST') === false,
   'ورودی خام GET/POST نمی‌خواند (همه‌چیز از فرم دروپال می‌آید)');
ok(!preg_match('/\$_SERVER\[.HTTP_HOST.\]/', $moduleSrc) || strpos($moduleSrc, 'preg_replace') !== false,
   'HTTP_HOST فقط با پاک‌سازی پورت استفاده می‌شود');
ok(strpos($moduleSrc, "'type' => 'external'") !== false,
   'اسکریپت به‌صورت external بار می‌شود (بدون دانلود فایل به داخل سایت)');
ok(strpos($moduleSrc, 'https://my.mirbolouki.com/javad-ai/embed.php') !== false,
   'آدرس پیش‌فرض https و درست است');

// ════════════════════════════════════════════════════════════════════
group('۴. hook_menu و hook_permission');
$items = joma_javad_ai_menu();
$path = 'admin/config/system/joma-javad-ai';
ok(isset($items[$path]), 'مسیر تنظیمات در منو ثبت شده');
ok($items[$path]['page callback'] === 'drupal_get_form', 'صفحه با drupal_get_form ساخته می‌شود');
ok($items[$path]['page arguments'] === ['joma_javad_ai_settings_form'], 'به فرم درست وصل است');
ok($items[$path]['access arguments'] === ['configure joma javad ai'], 'دسترسی با مجوز اختصاصی است');
ok(isset($items[$path]['title']) && $items[$path]['title'] !== '', 'عنوان دارد');

$perms = joma_javad_ai_permission();
ok(isset($perms['configure joma javad ai']['title']), 'مجوز اختصاصی با عنوان ثبت شده');

// ════════════════════════════════════════════════════════════════════
group('۵. رفتار hook_init (نمایش/عدم نمایش)');
reset_stub();
joma_javad_ai_init();
ok(count($GLOBALS['jv_js']) === 1, 'روی صفحه عادیِ دامنه اصلی لود می‌شود');
$js0 = $GLOBALS['jv_js'][0] ?? [];
ok(($js0['data'] ?? '') === 'https://my.mirbolouki.com/javad-ai/embed.php', 'آدرس پیش‌فرض درست است');
ok(($js0['options']['type'] ?? '') === 'external', 'نوع external است');
ok(($js0['options']['defer'] ?? false) === true, 'defer دارد (بارگذاری غیرمزاحم)');
ok(($js0['options']['scope'] ?? '') === 'footer', 'در پایین صفحه لود می‌شود');

reset_stub();
variable_set('joma_javad_ai_enabled', 0);
joma_javad_ai_init();
ok(count($GLOBALS['jv_js']) === 0, 'با تنظیم «خاموش» لود نمی‌شود');

reset_stub();
$GLOBALS['jv_path'] = 'admin/config/system/joma-javad-ai';
joma_javad_ai_init();
ok(count($GLOBALS['jv_js']) === 0, 'در صفحات مدیریت لود نمی‌شود');

reset_stub();
$_SERVER['HTTP_HOST'] = 'my.mirbolouki.com';
joma_javad_ai_init();
ok(count($GLOBALS['jv_js']) === 0, 'روی زیردامنه my لود نمی‌شود');

reset_stub();
$_SERVER['HTTP_HOST'] = 'www.mirbolouki.com';
joma_javad_ai_init();
ok(count($GLOBALS['jv_js']) === 1, 'روی www می‌آید');

reset_stub();
$_SERVER['HTTP_HOST'] = 'mirbolouki.com:8443';
joma_javad_ai_init();
ok(count($GLOBALS['jv_js']) === 1, 'پورت از میزبان جدا می‌شود');

// ════════════════════════════════════════════════════════════════════
group('۶. نصب، ذخیره و بازیابی تنظیمات');
reset_stub();
joma_javad_ai_install();
ok(variable_get('joma_javad_ai_enabled', null) == 1, 'هنگام نصب، حالت پیش‌فرض ثبت می‌شود');
ok(variable_get('joma_javad_ai_embed_url', null) === 'https://my.mirbolouki.com/javad-ai/embed.php',
   'آدرس پیش‌فرض هنگام نصب ثبت می‌شود');

variable_set('joma_javad_ai_enabled', 0);
variable_set('joma_javad_ai_embed_url', 'https://example.com/x.php');
joma_javad_ai_uninstall();
ok(variable_get('joma_javad_ai_enabled', 'GONE') === 'GONE', 'هنگام حذف، متغیر حالت پاک می‌شود');
ok(variable_get('joma_javad_ai_embed_url', 'GONE') === 'GONE', 'هنگام حذف، متغیر آدرس پاک می‌شود');

// ════════════════════════════════════════════════════════════════════
group('۷. فرم تنظیمات و اعتبارسنجی');
reset_stub();
variable_set('joma_javad_ai_enabled', 0);
variable_set('joma_javad_ai_embed_url', 'https://custom.example.com/embed.php');
$form_state = ['values' => []];
$form = joma_javad_ai_settings_form([], $form_state);
ok(isset($form['joma_javad_ai_enabled']) && $form['joma_javad_ai_enabled']['#type'] === 'checkbox',
   'گزینه روشن/خاموش وجود دارد');
ok(($form['joma_javad_ai_enabled']['#default_value'] ?? null) == 0, 'مقدار ذخیره‌شده خوانده می‌شود');
ok(isset($form['joma_javad_ai_embed_url']) && $form['joma_javad_ai_embed_url']['#type'] === 'textfield',
   'فیلد آدرس وجود دارد');
ok(($form['joma_javad_ai_embed_url']['#default_value'] ?? '') === 'https://custom.example.com/embed.php',
   'آدرس ذخیره‌شده به فرم بازمی‌گردد');
ok(($form['#system_settings'] ?? false) === true, 'با system_settings_form ذخیره می‌شود (ذخیره/بازگردانی دروپال)');

$cases = [
    ['https://my.mirbolouki.com/javad-ai/embed.php', true, 'آدرس https معتبر پذیرفته می‌شود'],
    ['http://my.mirbolouki.com/javad-ai/embed.php', false, 'آدرس http رد می‌شود'],
    ['javascript:alert(1)', false, 'آدرس javascript: رد می‌شود'],
    ['not a url at all', false, 'متن غیرآدرس رد می‌شود'],
];
foreach ($cases as $c) {
    $GLOBALS['jv_errors'] = [];
    $form_state2 = ['values' => ['joma_javad_ai_embed_url' => $c[0]]];
    joma_javad_ai_settings_validate([], $form_state2);
    $got = count($GLOBALS['jv_errors']) === 0;
    ok($got === $c[1], $c[2]);
}
$GLOBALS['jv_errors'] = [];
$form_state3 = ['values' => ['joma_javad_ai_embed_url' => '']];
joma_javad_ai_settings_validate([], $form_state3);
ok(count($GLOBALS['jv_errors']) === 0, 'خالی → خطای اضافه نمی‌دهد (#required خودش هندل می‌کند)');

// ════════════════════════════════════════════════════════════════════
group('۸. راهنما و ساختار بسته');
$readme = (string)file_get_contents($ROOT . '/README-FA.txt');
ok(strpos($readme, 'نصب') !== false, 'راهنمای نصب فارسی دارد');
ok(strpos($readme, 'بازگردانی') !== false || strpos($readme, 'بازگشت') !== false,
   'راهنمای بازگشت/بازگردانی دارد');
ok(strpos($readme, 'JAVAD-MODULE-UPDATE') !== false, 'پیش‌نیاز به‌روزرسانی فایلی را یادآوری می‌کند');
ok(is_file($ROOT . '/joma_javad_ai.info'), 'فایل .info در پوشه ماژول موجود است');

// ── جمع‌بندی ─────────────────────────────────────────────────────────
$total = $PASS + $FAIL;
echo "\n" . str_repeat('═', 60) . "\n";
echo "PASS=$PASS FAIL=$FAIL TOTAL=$total\n";
if ($FAIL > 0) {
    echo "\nموارد ناموفق:\n";
    foreach ($FAILS as $f) { echo "  • $f\n"; }
    exit(1);
}
echo "✅ همه آزمون‌های ماژول موفق\n";
echo str_repeat('═', 60) . "\n";
