<?php
/**
 * Javad AI — آزمون امنیتی
 * ---------------------------------------------------------------------
 * اجرا: node tools/php-wasm-driver.mjs javad-ai/tests/security.php
 *
 * سه سناریوی حیاتی:
 *   ۱. فراخوانی مستقیم API بدون توکن / بدون نشست
 *   ۲. جداسازی داده بین بیماران (JOMA)
 *   ۳. دسترسی پنل مدیریت بدون نقش admin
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

$dataDir = sys_get_temp_dir() . '/javad-sec-' . bin2hex(random_bytes(4));
@mkdir($dataDir, 0775, true);
putenv('JAVAD_DATA_DIR=' . $dataDir);
putenv('JOMA_LLM_PROVIDER=mock');
putenv('JAVAD_ACCESS_MODE=internal');

$sessDir = $dataDir . '/sessions';
@mkdir($sessDir, 0775, true);
session_save_path($sessDir);
ini_set('session.use_cookies', '0');
ini_set('session.cache_limiter', '');
session_id('sec' . substr(bin2hex(random_bytes(6)), 0, 8));
@session_start();

$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

$ROOT = dirname(__DIR__);
require_once $ROOT . '/config.php';

echo "Javad AI — آزمون امنیتی\n";

// ══════════════════════════════════════════════════════════════════
group('۱. دسترسی بدون نشست (حالت internal)');

// نشست را خالی می‌کنیم — مثل بازدیدکننده ناشناس
unset($_SESSION['user_id'], $_SESSION['auth_user_id'], $_SESSION['admin_id'], $_SESSION['user']);

$acc = javad_check_access();
ok($acc['allowed'] === false, 'دسترسی ناشناس رد شد');
ok($acc['reason'] === 'login_required', 'دلیل: نیاز به ورود');

$r = javad_handle_message('سلام');
ok($r['ok'] === false, 'پیام بدون ورود پردازش نشد');
ok(mb_strpos($r['reply'], 'وارد') !== false, 'پیام راهنما به کاربر داده شد');
ok(!isset($r['raw_meta']), 'هیچ داده فنی در پاسخ نیست');

// ══════════════════════════════════════════════════════════════════
group('۲. CSRF');

ok(javad_csrf_verify('') === false, 'توکن خالی رد شد');
ok(javad_csrf_verify('abc') === false, 'توکن جعلی رد شد');
// توکن دیگر از نشست خوانده نمی‌شود — امضاشده است.
// این آزمون قبلاً $_SESSION را می‌نوشت و «موفق» می‌شد، در حالی که
// روی هاست واقعی همان مسیر به «نشست منقضی» می‌رسید.
$issued = javad_csrf_issue();
ok(javad_csrf_verify($issued) === true, 'توکن امضاشده پذیرفته شد');
$_SESSION['javad_csrf'] = str_repeat('a', 32);
ok(javad_csrf_verify(str_repeat('a', 32)) === false,
   'مقدار داخل نشست دیگر به‌عنوان توکن پذیرفته نمی‌شود');
ok(javad_csrf_verify(str_repeat('b', 32)) === false, 'توکن مشابه اما نادرست رد شد');
ok(javad_csrf_verify(null) === false, 'null رد شد');

// ══════════════════════════════════════════════════════════════════
group('۳. جداسازی داده بین بیماران');

$_SESSION['user_id'] = 'patient-A';
$_SESSION['user'] = ['id' => 'patient-A', 'role' => 'user'];
$uA = javad_current_user();
ok($uA['id'] === 'patient-A', 'بیمار A شناسایی شد');

// تلاش برای جعل شناسه بیمار از طریق پارامتر ورودی — باید بی‌اثر باشد
$_GET['patient_id'] = 'patient-B';
$_POST['patient_id'] = 'patient-B';
$_REQUEST['patient_id'] = 'patient-B';
$uA2 = javad_current_user();
ok($uA2['id'] === 'patient-A', '⚠️ شناسه بیمار از ورودی گرفته نمی‌شود');

unset($_GET['patient_id'], $_POST['patient_id'], $_REQUEST['patient_id']);

// تعویض نشست
$_SESSION['user_id'] = 'patient-B';
$_SESSION['user'] = ['id' => 'patient-B', 'role' => 'user'];
$uB = javad_current_user();
ok($uB['id'] === 'patient-B', 'بیمار B شناسایی شد');
ok($uA['id'] !== $uB['id'], 'دو بیمار شناسه‌های متفاوت دارند');
ok(javad_actor_id() === 'u:patient-B', 'شناسه نرخ‌محدودکننده با بیمار عوض شد');

// ══════════════════════════════════════════════════════════════════
group('۴. JOMA — بدون اتصال');

$j = javad_joma_patient_exercises();
ok($j['ok'] === false, 'بدون API، داده‌ای برنگشت');
ok($j['reason'] === 'not_connected', 'دلیل صریح: متصل نیست');
ok(count($j['exercises']) === 0, 'هیچ تمرینی لو نرفت');

// تلاش برای نشان‌دادن اتصال جعلی
javad_settings_set(['features' => ['joma_exercises' => true]]);
$j2 = javad_joma_patient_exercises();
ok($j2['ok'] === false, 'روشن‌کردن پرچم بدون Endpoint، اتصال نمی‌سازد');
ok($j2['reason'] === 'not_connected', 'اتصال قلابی ساخته نشد');
javad_settings_set(['features' => ['joma_exercises' => false]]);

// ══════════════════════════════════════════════════════════════════
group('۵. نقش‌ها');

$_SESSION['user'] = ['id' => 'patient-B', 'role' => 'user'];
$u = javad_current_user();
ok($u['role'] === 'user', 'نقش کاربر عادی درست است');
ok($u['role'] !== 'admin', 'کاربر عادی admin نیست');

$_SESSION['admin_id'] = 'admin-1';
unset($_SESSION['user'], $_SESSION['user_id']);
$adm = javad_current_user();
ok($adm['role'] === 'admin', 'نقش مدیر شناسایی شد');
unset($_SESSION['admin_id']);

// ══════════════════════════════════════════════════════════════════
group('۶. افشا در کد پنل');

$admin = file_get_contents($ROOT . '/admin/index.php');
ok(str_contains($admin, "user['role'] === 'admin'"), 'پنل نقش admin را الزام می‌کند');
ok(str_contains($admin, "http_response_code(403)"), 'دسترسی غیرمجاز ۴۰۳ می‌گیرد');
ok(str_contains($admin, 'javad_csrf_verify'), 'فرم پنل CSRF دارد');
ok(!preg_match('/value="<\?=\s*jv_h\(\$key\)/', $admin), 'مقدار کلید در فیلد فرم نیست');
ok(str_contains($admin, 'مقدار هرگز نمایش داده نمی‌شود'), 'سیاست عدم نمایش کلید اعلام شده');

// ══════════════════════════════════════════════════════════════════
group('۷. API — رفتار ورودی نامعتبر');

$api = file_get_contents($ROOT . '/api/chat.php');
ok(str_contains($api, "!== 'POST'"), 'متد غیر POST رد می‌شود');
ok(str_contains($api, 'display_errors'), 'نمایش خطا خاموش شده');
ok(str_contains($api, 'ob_end_clean'), 'خروجی ناخواسته پاک می‌شود');
ok(str_contains($api, 'catch (Throwable'), 'خطا شکار می‌شود');
// پیام خطا فقط در error_log است، نه در پاسخ JSON
$jsonBlock = substr($api, strrpos($api, 'javad_json(['));
ok(!str_contains($jsonBlock, 'getMessage'), 'پیام خطای خام در پاسخ JSON نیست');
ok(str_contains($api, 'error_log'), 'خطا فقط در لاگ سرور ثبت می‌شود');
ok(str_contains($api, 'error_log'), 'خطا فقط در لاگ سرور');
ok(str_contains($api, 'no-store'), 'کش پاسخ خاموش');
ok(str_contains($api, 'X-Frame-Options'), 'محافظت iframe');

// هیچ متنی از پیام در URL نمی‌رود
ok(!str_contains($api, '$_GET'), 'هیچ داده‌ای از $_GET خوانده نمی‌شود');

// ══════════════════════════════════════════════════════════════════
group('۸. پاک‌سازی');

function rmrf2(string $d): void
{
    if (!is_dir($d)) { return; }
    foreach (scandir($d) ?: [] as $f) {
        if ($f === '.' || $f === '..') { continue; }
        $p = $d . '/' . $f;
        is_dir($p) ? rmrf2($p) : @unlink($p);
    }
    @rmdir($d);
}
rmrf2($dataDir);
ok(!is_dir($dataDir), 'داده آزمون پاک شد');


// ── توکن ضدجعل بدون وابستگی به نشست ───────────────────────────────────
// دلیل وجود: روی هاستی که ذخیره‌سازی نشست شکسته است، روش قبلی
// همهٔ پیام‌ها را «نشست منقضی» می‌کرد. این آزمون‌ها آن را قفل می‌کنند.
$good = javad_csrf_issue();
ok(is_string($good) && $good !== '', 'توکن ساخته می‌شود');
ok(javad_csrf_check($good)['ok'] === true, 'توکن تازه پذیرفته می‌شود');
ok(javad_csrf_check('')['ok'] === false, 'توکن خالی رد می‌شود');
ok(javad_csrf_check(null)['ok'] === false, 'توکن null رد می‌شود');
ok(javad_csrf_check('garbage')['ok'] === false, 'متن بی‌شکل رد می‌شود');
ok(javad_csrf_check('a.b.c')['ok'] === false, 'شکل درست با امضای غلط رد می‌شود');

[$e, $n, $sig] = explode('.', $good);
ok(javad_csrf_check(((int)$e + 1000) . '.' . $n . '.' . $sig)['ok'] === false,
   'دستکاری تاریخ، امضا را می‌شکند');
ok(javad_csrf_check($e . '.' . $n . '.' . str_repeat('a', 64))['ok'] === false,
   'امضای جعلی رد می‌شود');
ok(javad_csrf_check($e . '.' . bin2hex(random_bytes(9)) . '.' . $sig)['ok'] === false,
   'جایگزینی nonce رد می‌شود');
ok(javad_csrf_check(javad_csrf_issue(-100))['ok'] === false, 'توکن منقضی رد می‌شود');
ok(javad_csrf_check(str_repeat('a', 500))['ok'] === false, 'توکن بسیار بلند رد می‌شود');
ok(javad_csrf_issue() !== javad_csrf_issue(), 'هر بار توکن یکتاست');
ok(javad_csrf_check($e . '.' . $n . '.' . hash_hmac('sha256', $e . '.' . $n, 'other'))
   ['ok'] === false, 'توکن نصب دیگر رد می‌شود');

// بدون نشست هم توکن معتبر است — این قلب اصلاح است
ok(javad_csrf_verify($good) === true, 'بدون نشست باز هم معتبر است');
ok(javad_csrf_verify('bad') === false, 'توکن بد از مسیر عمومی رد می‌شود');

// همین‌دامنه بودن
$_SERVER['HTTP_HOST'] = 'my.mirbolouki.com';
$_SERVER['HTTP_ORIGIN'] = 'https://my.mirbolouki.com';
ok(javad_same_origin_hint() === true, 'درخواست همین دامنه پذیرفته می‌شود');
$_SERVER['HTTP_ORIGIN'] = 'https://evil.example.org';
ok(javad_same_origin_hint() === false, 'درخواست دامنهٔ دیگر رد می‌شود');
$_SERVER['HTTP_ORIGIN'] = 'https://mirbolouki.com';
ok(javad_same_origin_hint() === true, 'دامنهٔ سایت اصلی (مجاز) پذیرفته می‌شود');
ok(javad_origin_allowed('https://mirbolouki.com') === true, 'لیست مجاز شامل سایت اصلی است');
ok(javad_origin_allowed('https://www.mirbolouki.com') === true, 'پیشوند www سایت اصلی مجاز است');
ok(javad_origin_allowed('https://evil.example.org') === false, 'دامنهٔ غیرمجاز در لیست نیست');
ok(javad_origin_allowed('https://mirbolouki.com.evil.org') === false, 'دامنهٔ جعلی با پسوند مشابه رد می‌شود');
ok(javad_origin_allowed('') === false, '-Origin خالی مجاز نیست');
unset($_SERVER['HTTP_ORIGIN']);

// ── شناسهٔ مهمان پایدار (سقف روزانه بدون نشست) ─────────────────────
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'javad-test';
$anonA = javad_anon_id();
$anonB = javad_anon_id();
ok($anonA === $anonB && str_starts_with($anonA, 'anon-'), 'شناسهٔ مهمان بین درخواست‌ها پایدار است');
$_SERVER['HTTP_USER_AGENT'] = 'another-browser';
ok(javad_anon_id() !== $anonA, 'با مرورگر دیگر شناسه فرق می‌کند');
$_SERVER['REMOTE_ADDR'] = '10.0.0.2';
ok(javad_anon_id() !== $anonA, 'با IP دیگر شناسه فرق می‌کند');
$_SERVER['HTTP_USER_AGENT'] = 'javad-test';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

// کلید امضا هرگز چاپ نمی‌شود
$src = (string)file_get_contents(dirname(__DIR__) . '/lib/csrf.php');
ok(!preg_match('/echo[^;]*csrf_secret/', $src), 'کلید امضا چاپ نمی‌شود');
ok(str_contains($src, 'hash_equals'), 'مقایسهٔ زمان‌ثابت انجام می‌شود');

$total = $PASS + $FAIL;
echo "\n" . str_repeat('═', 60) . "\n";
echo "PASS=$PASS FAIL=$FAIL TOTAL=$total\n";
if ($FAIL > 0) { echo "ناموفق:\n"; foreach ($FAILS as $f) { echo "  • $f\n"; } }
else { echo "✅ همه آزمون‌های امنیتی موفق\n"; }
echo str_repeat('═', 60) . "\n";
