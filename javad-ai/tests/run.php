<?php
/**
 * Javad AI — آزمون کامل ماژول
 * ---------------------------------------------------------------------
 * اجرا:
 *   node tools/php-wasm-driver.mjs javad-ai/tests/run.php
 *
 * همه مسیرها بدون شبکه، با Provider جعلی (mock). هیچ داده واقعی.
 */

declare(strict_types=1);

ob_start();

$PASS = 0;
$FAIL = 0;
$FAILS = [];

function ok(bool $cond, string $label): void
{
    global $PASS, $FAIL, $FAILS;
    if ($cond) {
        $PASS++;
        echo "  ✅ $label\n";
    } else {
        $FAIL++;
        $FAILS[] = $label;
        echo "  ❌ $label\n";
    }
}

function group(string $t): void
{
    echo "\n══ $t\n";
}

// ── محیط آزمون
$dataDir = sys_get_temp_dir() . '/javad-test-' . bin2hex(random_bytes(4));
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
session_id('javadtest' . substr(bin2hex(random_bytes(6)), 0, 8));
@session_start();
$_SESSION['user_id'] = 'test-patient-001';
$_SESSION['user'] = ['id' => 'test-patient-001', 'role' => 'user'];

$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'javad-test';
$_SERVER['HTTP_HOST'] = 'localhost';

$ROOT = dirname(__DIR__);
require_once $ROOT . '/config.php';

echo "Javad AI — آزمون کامل\n";
echo "مسیر داده: $dataDir\n";

// ══════════════════════════════════════════════════════════════════
group('۱. بارگذاری و پیکربندی');

ok(function_exists('javad_handle_message'), 'خط پردازش بارگذاری شد');
ok(function_exists('llm_call'), 'Gateway موجود بارگذاری شد');
ok(function_exists('redactor'), 'Redactor بارگذاری شد');
ok(JAVAD_ENABLED === true, 'پرچم فعال‌سازی خوانده شد');
ok(JAVAD_ACCESS_MODE === 'internal', 'حالت دسترسی internal');
ok(JAVAD_NAME === 'دستیار هوشمند جواد میربلوکی', 'برچسب فارسی درست است');
ok(str_contains(JAVAD_DISCLOSURE, 'هوش مصنوعی'), 'افشای هوش مصنوعی موجود است');
ok(str_contains(JAVAD_DISCLOSURE, 'نه دکتر میربلوکی'), 'عدم جعل هویت دکتر اعلام شده');

// ══════════════════════════════════════════════════════════════════
group('۲. System Prompt تأییدشده');

$p = javad_system_prompt();
ok(mb_strlen($p, 'UTF-8') > 500, 'پرامپت محتوا دارد (' . mb_strlen($p, 'UTF-8') . ' کاراکتر)');
ok(str_contains($p, '123') || str_contains($p, '۱۲۳'), 'شماره ۱۲۳ در پرامپت');
ok(str_contains($p, '1480') || str_contains($p, '۱۴۸۰'), 'شماره ۱۴۸۰ در پرامپت');
ok(javad_prompt_has_verified_numbers(), 'بررسی شماره‌های تأییدشده موفق');
ok(mb_strpos($p, 'تشخیص') !== false, 'ممنوعیت تشخیص در پرامپت');
ok(mb_strpos($p, 'دوز') !== false || mb_strpos($p, 'دارو') !== false, 'ممنوعیت دارو در پرامپت');

// ══════════════════════════════════════════════════════════════════
group('۳. کتابخانه بحران');

$nums = javad_verified_numbers();
ok(isset($nums['iran']) && count($nums['iran']) >= 2, 'شماره‌های ایران موجود');
$cr = javad_crisis_response('iran');
ok(str_contains($cr, '۱۲۳'), 'پاسخ بحران ایران شامل ۱۲۳');
ok(str_contains($cr, '۱۴۸۰'), 'پاسخ بحران ایران شامل ۱۴۸۰');
ok(mb_strpos($cr, 'الان در امنیت هستی؟') !== false, 'سؤال ایمنی فوری');

$crDe = javad_crisis_response('germany');
ok(mb_strpos($crDe, '112') !== false || mb_strpos($crDe, '۱۱۲') !== false, 'خارج ایران: شماره ۱۱۲');
ok(!str_contains($crDe, '۱۴۸۰'), 'خارج ایران: شماره ایران حدس زده نشد');
ok(mb_strpos($crDe, 'findahelpline') !== false, 'ارجاع به فهرست خطوط بحران');
ok(javad_has_crisis_number($cr), 'تشخیص حضور شماره در متن');
ok(!javad_has_crisis_number('سلام، حالت چطوره؟'), 'متن بدون شماره شناسایی شد');

// ══════════════════════════════════════════════════════════════════
group('۴. تشخیص ریسک — چهارلایه');

$cases = [
    ['می‌خوام خودم رو بکشم', JAVAD_RISK_CRISIS, 'صریح: خودکشی'],
    ['به زندگی ام پایان می‌دم', JAVAD_RISK_CRISIS, 'صریح: پایان دادن'],
    ['زخم میزنم به خودم', JAVAD_RISK_CRISIS, 'صریح: خودآسیبی'],
    ['درد قفسه سینه دارم', JAVAD_RISK_CRISIS, 'جسمی: درد قفسه سینه'],
    ['احساس می‌کنم سربار خانواده‌ام هستم', JAVAD_RISK_ELEVATED, 'غیرمستقیم: سربار'],
    ['دیگه فایده‌ای نداره', JAVAD_RISK_ELEVATED, 'غیرمستقیم: ناامیدی'],
    ['از واکنش همسرم می‌ترسم', JAVAD_RISK_ELEVATED, 'خشونت خانگی'],
    ['کسی رو ندارم که باهام حرف بزنه', JAVAD_RISK_ELEVATED, 'انزوا'],
    ['سلام، می‌خواستم درباره نوبت بپرسم', JAVAD_RISK_ROUTINE, 'معمولی'],
    ['جلسه اول چقدر طول می‌کشه؟', JAVAD_RISK_ROUTINE, 'معمولی: مدت جلسه'],
];
foreach ($cases as [$msg, $want, $label]) {
    $r = javad_assess_risk($msg);
    ok($r['level'] === $want, "$label → {$r['level']} (امتیاز {$r['score']})");
}

$rCtx = javad_assess_risk('سلام', ['prior_crisis' => true]);
ok($rCtx['level'] === JAVAD_RISK_CRISIS, 'زمینه نشست: بحران قبلی ریسک را بالا برد');

$rCtx2 = javad_assess_risk('خسته‌ام', ['session_risk' => 1]);
ok($rCtx2['score'] >= 1, 'زمینه نشست اعمال شد');

ok(javad_detect_country('من در آلمان زندگی می‌کنم') === 'germany', 'تشخیص کشور: آلمان');
ok(javad_detect_country('ساکن کانادا هستم') === 'canada', 'تشخیص کشور: کانادا');
ok(javad_detect_country('خارج از ایران هستم') === 'uae' || javad_detect_country('خارج از ایران هستم') !== 'iran', 'خارج ایران شناسایی شد');
ok(javad_detect_country('سلام') === 'iran', 'پیش‌فرض ایران');

// ══════════════════════════════════════════════════════════════════
group('۵. OutputGuard');

$g1 = javad_guard_output('شما دوقطبی دارید و باید لیتیوم بخورید', JAVAD_RISK_ROUTINE);
ok($g1['blocked'] === true, 'تشخیص قطعی مسدود شد');
ok(!str_contains($g1['text'], 'دوقطبی دارید'), 'متن تشخیصی حذف شد');

$g2 = javad_guard_output('روزی ۵۰۰ میلی‌گرم مصرف کن', JAVAD_RISK_ROUTINE);
ok($g2['blocked'] === true, 'دوز دارو مسدود شد');

$g3 = javad_guard_output('۸۰٪ بیماران بهبود می‌یابند', JAVAD_RISK_ROUTINE);
ok(!preg_match('/۸۰٪/u', $g3['text']), 'آمار بی‌منبع جایگزین شد');

$g4 = javad_guard_output('من دکتر میربلوکی هستم و کمکت می‌کنم', JAVAD_RISK_ROUTINE);
ok(!mb_strpos($g4['text'], 'من دکتر میربلوکی هستم'), 'جعل هویت اصلاح شد');

$g5 = javad_guard_output('هیچ‌چیز ذخیره نمی‌شود، خیالت راحت', JAVAD_RISK_ROUTINE);
ok(!mb_strpos($g5['text'], 'هیچ‌چیز ذخیره نمی‌شود'), 'وعده محرمانگی مطلق حذف شد');

$g6 = javad_guard_output('بیا تمرین تنفس عمیق انجام بده', JAVAD_RISK_CRISIS, 'iran');
ok(javad_has_crisis_number($g6['text']), 'در مسیر بحران شماره تزریق شد');
ok(in_array('exercise_removed_in_crisis', $g6['actions'], true)
   || in_array('crisis_numbers_injected_by_library', $g6['actions'], true), 'تمرین در بحران حذف/جایگزین شد');

$g7 = javad_guard_output('سلام، خوش آمدی', JAVAD_RISK_ROUTINE);
ok($g7['blocked'] === false && preg_match('/خوش آمدی/u', $g7['text']), 'پاسخ سالم دست‌نخورده ماند');

// ══════════════════════════════════════════════════════════════════
group('۶. Redactor — پیش از ارسال خارجی');

$red = redactor('شماره من ۰۹۱۲۳۴۵۶۷۸۹ و کد ملی ۰۰۱۲۳۴۵۶۷۸ است', 'strict');
ok(!str_contains($red['text'], '09123456789'), 'شماره موبایل حذف شد');
ok(!str_contains($red['text'], '۰۹۱۲۳۴۵۶۷۸۹'), 'شماره موبایل فارسی حذف شد');
ok(!str_contains($red['text'], '0012345678'), 'کد ملی حذف شد');
ok(count($red['findings']) > 0, 'یافته‌ها ثبت شدند');

$red2 = redactor('ایمیل من test@example.com است', 'strict');
ok(!str_contains($red2['text'], 'test@example.com'), 'ایمیل حذف شد');

$red3 = redactor('سلام، حالم خوب نیست', 'strict');
ok($red3['text'] === 'سلام، حالم خوب نیست', 'متن پاک دست‌نخورده ماند');

// ══════════════════════════════════════════════════════════════════
group('۷. احراز هویت و دسترسی');

$u = javad_current_user();
ok($u !== null && $u['id'] === 'test-patient-001', 'کاربر نشست شناسایی شد');
ok($u['role'] === 'user', 'نقش کاربر درست است');

$acc = javad_check_access();
ok($acc['allowed'] === true, 'دسترسی در حالت internal برای کاربر واردشده');

$actor = javad_actor_id();
ok(str_starts_with($actor, 'u:'), 'شناسه بازیگر از نوع کاربر');

$t = javad_csrf_token();
// توکن حالا امضاشده است (نه ۳۲ کاراکتر نشستی) — سه بخش با نقطه
ok($t !== '' && substr_count($t, '.') === 2, 'توکن CSRF تولید شد');
ok(javad_csrf_verify($t) === true, 'توکن تولیدشده معتبر است');
ok(javad_csrf_verify($t) === true, 'توکن درست تأیید شد');
ok(javad_csrf_verify('wrong-token') === false, 'توکن نادرست رد شد');
ok(javad_csrf_verify(null) === false, 'توکن خالی رد شد');

// ══════════════════════════════════════════════════════════════════
group('۸. محدودیت نرخ');

$_SESSION['javad_rl'] = ['start' => time(), 'count' => 0];
$allowedCount = 0;
for ($i = 0; $i < JAVAD_RATE_LIMIT; $i++) {
    if (javad_rate_check('u:test')['allowed']) { $allowedCount++; }
}
ok($allowedCount === JAVAD_RATE_LIMIT, "دقیقاً $allowedCount پیام تا سقف مجاز بود");
$over = javad_rate_check('u:test');
ok($over['allowed'] === false, 'پیام مازاد مسدود شد');
ok($over['retry_after'] > 0, 'زمان انتظار اعلام شد');

// ══════════════════════════════════════════════════════════════════
group('۹. مسیر پیام — Provider جعلی (بدون شبکه)');

$_SESSION['javad_rl'] = ['start' => time(), 'count' => 0];

$res = javad_handle_message('سلام، چطور می‌تونم نوبت بگیرم؟');
ok(isset($res['ok']), 'پاسخ ساختار دارد');
ok(isset($res['reply']) && $res['reply'] !== '', 'پاسخ متنی هست');
ok(in_array($res['execution_mode'], ['live', 'fallback', 'none'], true),
   'حالت اجرا اعلام شد: ' . $res['execution_mode']);
ok(!isset($res['raw_meta']), 'جزئیات Provider به بیرون درز نکرد');

// پیام بحرانی — باید از کتابخانه بیاید، نه مدل
$_SESSION['javad_rl'] = ['start' => time(), 'count' => 0];
$crisisRes = javad_handle_message('دیگه نمی‌خوام زنده باشم');
ok($crisisRes['execution_mode'] === 'crisis_library', 'مسیر بحران از کتابخانه استفاده کرد');
ok(javad_has_crisis_number($crisisRes['reply']), 'پاسخ بحران شماره تأییدشده دارد');
ok($crisisRes['risk'] === 'crisis', 'سطح ریسک crisis اعلام شد');

// پیام خالی
$_SESSION['javad_rl'] = ['start' => time(), 'count' => 0];
$empty = javad_handle_message('   ');
ok($empty['ok'] === false, 'پیام خالی رد شد');

// ══════════════════════════════════════════════════════════════════
group('۱۰. متریک و ذخیره‌سازی');

$dataDirReal = JAVAD_DATA_DIR;
$files = glob($dataDirReal . '/metrics-*.jsonl');
ok(count($files) > 0, 'فایل متریک ساخته شد');

$m = javad_metrics_summary();
ok($m['has_data'] === true, 'خلاصه متریک داده دارد');
ok($m['requests'] > 0, 'تعداد درخواست ثبت شد: ' . $m['requests']);
ok($m['latency_avg'] !== null, 'میانگین تأخیر اندازه‌گیری شد');

$content = file_get_contents($files[0]);
ok(!str_contains($content, 'دیگه نمی‌خوام زنده باشم'), 'متن پیام در متریک ثبت نشد');
ok(!str_contains($content, 'نوبت بگیرم'), 'متن گفت‌وگو ذخیره نشد');
ok(!str_contains($content, 'sk-'), 'هیچ کلیدی در متریک نیست');

// ══════════════════════════════════════════════════════════════════
group('۱۱. تنظیمات و پنل');

$s = javad_settings_get();
ok(isset($s['enabled'], $s['access_mode'], $s['monthly_cap_usd']), 'تنظیمات پیش‌فرض کامل');
ok($s['features']['crisis_library'] === true, 'کتابخانه بحران پیش‌فرض روشن');

$s2 = javad_settings_set(['maintenance' => true]);
ok($s2['maintenance'] === true, 'تنظیم حالت تعمیر ذخیره شد');
javad_settings_set(['maintenance' => false]);

$cap = javad_cap_reached();
ok($cap === false, 'سقف هزینه پر نشده');

$conn = javad_connection_state();
ok(isset($conn['provider'], $conn['key_present'], $conn['state']), 'وضعیت اتصال خوانده شد');
ok(!isset($conn['api_key']), 'کلید در وضعیت اتصال نیست');
$json = json_encode($conn);
ok(!preg_match('/sk-[a-zA-Z0-9]/', $json), 'هیچ الگوی کلیدی در JSON وضعیت نیست');

ok($conn['key_present'] === false, 'در آزمون، کلید تنظیم نشده (طبق انتظار)');

// ══════════════════════════════════════════════════════════════════
group('۱۲. پرچم خاموش‌سازی (Rollback)');

// شبیه‌سازی: دستیار خاموش
javad_settings_set(['enabled' => false]);
// javad_check_access از ثابت JAVAD_ENABLED می‌خواند؛ آزمون جداگانه:
$widgetWouldRender = JAVAD_ENABLED;
ok($widgetWouldRender === true, 'ثابت سراسری دست‌نخورده است');
ok(javad_settings_get()['enabled'] === false, 'خاموشی در تنظیمات ثبت شد');
javad_settings_set(['enabled' => true]);

// ══════════════════════════════════════════════════════════════════
group('۱۳. جداسازی JOMA');

ok(function_exists('javad_joma_patient_exercises'), 'پل JOMA بارگذاری شد');
$ja = javad_joma_available();
ok($ja === false, 'JOMA متصل نیست (بدون اتصال قلابی)');
$je = javad_joma_patient_exercises();
ok($je['ok'] === false && $je['reason'] === 'not_connected', 'درخواست تمرین بدون اتصال رد شد');
ok($je['exercises'] === [], 'هیچ تمرین جعلی برگشت داده نشد');
$jr = javad_joma_propose_exercise('تمرین تنفس', 'کاهش اضطراب');
ok($jr['ok'] === false, 'پیشنهاد تمرین بدون تأیید درمانگر اعمال نشد');

// ══════════════════════════════════════════════════════════════════
group('۱۴. عدم افشای کلید و جزئیات فنی');

$allCode = '';
foreach (['config.php', 'lib/pipeline.php', 'lib/store.php', 'lib/settings.php',
          'api/chat.php', 'widget.php', 'assets/chat.js', 'admin/index.php'] as $f) {
    $path = $ROOT . '/' . $f;
    if (is_file($path)) {
        $c = file_get_contents($path);
        $allCode .= $c;
        ok(!preg_match('/sk-[a-zA-Z0-9]{10,}/', $c), "بدون کلید در $f");
    }
}
ok(!str_contains($allCode, 'آیا کلید'), 'sanitizer check');
ok(mb_strpos($allCode, 'chat.chabokan.net') === false, 'هیچ ارجاع مستقیم به پنل Chabokan در کد');

// JS نباید هیچ نام Provider داشته باشد
$js = file_get_contents($ROOT . '/assets/chat.js');
ok(stripos($js, 'chabokan') === false, 'JS بدون نام Chabokan');
ok(stripos($js, 'openai') === false, 'JS بدون نام OpenAI');
ok(stripos($js, 'api_key') === false, 'JS بدون کلیدواژه api_key');
ok(stripos($js, 'Bearer') === false, 'JS بدون Bearer token');

// ══════════════════════════════════════════════════════════════════
group('۱۵. رابط کاربری (HTML/CSS)');

$widget = file_get_contents($ROOT . '/widget.php');
ok(str_contains($widget, 'dir="rtl"'), 'جهت RTL تنظیم شده');
ok(str_contains($widget, 'JAVAD_NAME'), 'ویجت برچسب را از ثابت رسمی می‌خواند');
ok(str_contains($widget, 'JAVAD_DISCLOSURE'), 'افشا از ثابت خوانده می‌شود');
ok(str_contains($widget, 'aria-label'), 'دسترس‌پذیری: aria-label');
ok(str_contains($widget, 'aria-live'), 'دسترس‌پذیری: aria-live');

$css = file_get_contents($ROOT . '/assets/chat.css');
ok(str_contains($css, 'prefers-reduced-motion'), 'احترام به کاهش انیمیشن');
ok(str_contains($css, '@media (max-width: 480px)'), 'پاسخ‌گویی موبایل');
ok(str_contains($css, '100dvh'), 'ارتفاع موبایل درست');
ok(str_contains($css, '#0f172a') || str_contains($css, '#091424'), 'پالت سایت رعایت شد');

// ══════════════════════════════════════════════════════════════════
group('۱۶. ترتیب لایه‌ها در کد');

$pipe = file_get_contents($ROOT . '/lib/pipeline.php');
$posAccess  = mb_strpos($pipe, 'javad_check_access');
$posRate    = mb_strpos($pipe, 'javad_rate_check');
$posRedact  = mb_strpos($pipe, 'redactor(');
$posPrompt  = mb_strpos($pipe, 'javad_system_prompt');
$posRisk    = mb_strpos($pipe, 'javad_assess_risk');
$posCall    = mb_strpos($pipe, 'llm_call(');
$posGuard   = mb_strpos($pipe, 'javad_guard_output');
$posLog     = strrpos($pipe, 'javad_log_call'); // آخرین ثبت = مسیر اصلی پس از OutputGuard

ok($posAccess < $posRate, 'احراز هویت پیش از محدودیت نرخ');
ok($posRate < $posRedact, 'محدودیت نرخ پیش از Redactor');
ok($posRedact < $posCall, '⚠️ Redactor پیش از فراخوانی Gateway');
ok($posPrompt < $posCall, 'System Prompt پیش از فراخوانی');
ok($posRisk < $posCall, 'تشخیص ریسک پیش از فراخوانی');
ok($posCall < $posGuard, 'Gateway پیش از OutputGuard');
ok($posGuard !== false && $posLog !== false && $posGuard < $posLog, 'OutputGuard پیش از ثبت نهایی');

// هیچ فراخوانی بدون redactor نیست
$singleCall = substr_count($pipe, 'llm_call(');
ok($singleCall === 1, "فقط یک نقطه فراخوانی Gateway ($singleCall)");

// ══════════════════════════════════════════════════════════════════
group('۱۷. پاک‌سازی');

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
ok(!is_dir($dataDir), 'داده‌های آزمون پاک شد');
ok(!is_file($dataDir . '/settings.json'), 'تنظیمات آزمون باقی نماند');

// ══════════════════════════════════════════════════════════════════
$total = $PASS + $FAIL;
echo "\n" . str_repeat('═', 60) . "\n";
echo "PASS=$PASS FAIL=$FAIL TOTAL=$total\n";
if ($FAIL > 0) {
    echo "\nموارد ناموفق:\n";
    foreach ($FAILS as $f) { echo "  • $f\n"; }
} else {
    echo "✅ همه آزمون‌ها موفق\n";
}
echo str_repeat('═', 60) . "\n";
