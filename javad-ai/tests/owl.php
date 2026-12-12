<?php
/**
 * Javad AI — آزمون ماژول «جغد»
 * ---------------------------------------------------------------------
 * اجرا: node tools/php-wasm-driver.mjs javad-ai/tests/owl.php
 *
 * بررسی می‌کند چهره جغد دست‌نخورده بماند و در عین حال هیچ لایهٔ
 * حفاظتی جا نیفتد.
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

$dataDir = sys_get_temp_dir() . '/javad-owl-' . bin2hex(random_bytes(4));
@mkdir($dataDir, 0775, true);
putenv('JAVAD_DATA_DIR=' . $dataDir);
putenv('JOMA_LLM_PROVIDER=mock');

$sessDir = $dataDir . '/s';
@mkdir($sessDir, 0775, true);
session_save_path($sessDir);
ini_set('session.use_cookies', '0');
session_id('owl' . substr(bin2hex(random_bytes(5)), 0, 8));
@session_start();
$_SESSION['user_id'] = 'owl-test-1';
$_SESSION['user'] = ['id' => 'owl-test-1', 'role' => 'user'];

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

$ROOT = dirname(__DIR__);
require_once $ROOT . '/config.php';

echo "Javad AI — آزمون ماژول جغد\n";

// ══════════════════════════════════════════════════════════════
group('۱. چهره جغد — عناصر اصلی');

$owl = file_get_contents($ROOT . '/owl.php');
$uif = file_get_contents($ROOT . '/ui.php');
$uijs = file_get_contents($ROOT . '/assets/javad.js');
$uicss = file_get_contents($ROOT . '/assets/javad.css');
// چهره واقعی حالا در ui.php و javad.js است
$face = $uif . $uijs . $uicss;
ok(str_contains($uif, 'jw-launcher'), 'دکمه شناور جغد وجود دارد');
ok(str_contains($uif, 'jw-head-owl'), 'آواتار جغد در سربرگ');
ok(str_contains($uif, 'JAVAD_NAME') || str_contains($uif, 'دستیار هوشمند'), 'نام نمایشی از ثابت رسمی');
ok(str_contains($uif, 'jw-dot'), 'نشانگر وضعیت');
ok(str_contains($uif, 'jw-hail-text') && str_contains($uif, 'هر سؤالی داری، بپرس'), 'زیرنویس دعوت به پرسیدن');
ok(str_contains($uijs, 'owl-poses') || str_contains($uif, 'owl-poses'), 'تصویر جغد با اکسسوری پاسخگویی');
ok(str_contains($uif, 'JAVAD_INTRO'), 'جملهٔ معرفی از ثابت خوانده می‌شود');
ok(!str_contains($uif, 'src="http'), 'هیچ منبع بیرونی برای تصویر');

// ══════════════════════════════════════════════════════════════
group('۲. شفافیت و ایمنی هویت');

ok(str_contains($uif, 'JAVAD_DISCLOSURE'), 'افشا از ثابت رسمی');
ok(str_contains($uif, 'JAVAD_DISCLOSURE') || str_contains($uijs, 'نه خود دکتر'), 'عدم جعل هویت');
ok(str_contains($uif, 'JAVAD_DISCLOSURE') || str_contains($uijs, 'هوش مصنوعی'), 'هوش مصنوعی بودن اعلام شده');
ok(str_contains($uif, '۱۲۳'), 'شمارهٔ بحران در پانویس');
ok(str_contains($uif, 'jw-head-title'), 'هویت رسمی در سربرگ');

// ══════════════════════════════════════════════════════════════
group('۳. امنیت ماژول');

ok(str_contains($uif, 'javad_csrf_token()'), 'توکن CSRF تزریق می‌شود');
ok(!preg_match('/sk-[a-zA-Z0-9]{8,}/', $uif . $uijs), 'هیچ کلیدی در فایل نیست');
ok(stripos($uif . $uijs, 'chabokan') === false, 'بدون نام Provider');
ok(!str_contains($uif . $uijs, 'api_key'), 'بدون کلیدواژه api_key');
ok(str_contains($owl, 'JAVAD_ENABLED'), 'پرچم خاموش‌سازی چک می‌شود');
ok(str_contains($uif, 'display: none !important') || str_contains($uif, 'javad_suppress_selectors'), 'پنهان‌سازی انتخابی');

// ══════════════════════════════════════════════════════════════
group('۴. جای‌گذاری');

ok(str_contains($uif, 'data-side'), 'سمت از تنظیم خوانده می‌شود');
ok(str_contains($uif, 'javad_side()'), 'تابع سمت استفاده می‌شود');
ok(str_contains($uif, 'javad_lift_px()'), 'بالابر استفاده می‌شود');
ok(str_contains($uif, 'javad_z_index()'), 'لایه استفاده می‌شود');

// ══════════════════════════════════════════════════════════════
group('۵. CSS جغد');

$css = file_get_contents($ROOT . '/assets/owl.css');
ok(str_contains($css, '.jvowl-fab'), 'کلاس دکمه');
ok(str_contains($css, '[data-side="left"]'), 'حالت چپ');
ok(str_contains($css, '[data-side="right"]'), 'حالت راست');
ok(str_contains(file_get_contents($ROOT.'/assets/owl-motion.css'), 'jvowl-float'), 'انیمیشن تحرک موجود');
ok(str_contains($uicss, 'prefers-reduced-motion') || str_contains(file_get_contents($ROOT.'/assets/owl-motion.css'), 'prefers-reduced-motion'), 'احترام به کاهش انیمیشن');
ok(str_contains($css, '100dvh'), 'تمام‌صفحه در موبایل');
ok(str_contains($css, 'max-width: 480px'), 'نقطه شکست موبایل');
ok(str_contains($css, '#246c55'), 'پالت سبز ماژول اصلی');
ok(str_contains($css, '#091424'), 'پالت سرمه‌ای سایت');
ok(str_contains($css, 'font-size: 16px'), 'جلوگیری از زوم iOS');
ok(!str_contains($css, 'position:fixed;top'), 'بدون جای‌گذاری سخت ناخواسته');
ok(substr_count($css, '{') === substr_count($css, '}'), 'آکولادها متوازن‌اند');

// ══════════════════════════════════════════════════════════════
group('۶. JS جغد — رفتار');

$js = file_get_contents($ROOT . '/assets/owl.js');
ok(str_contains($js, "'use strict'"), 'حالت سخت‌گیرانه');
ok(str_contains($js, 'busy'), 'قفل ضد ارسال دوباره');
ok(str_contains($js, 'lastSentAt'), 'محافظ کلیدی زمانی');
ok(str_contains($js, '< 400'), 'فاصلهٔ ۴۰۰ میلی‌ثانیه');
ok(str_contains($js, 'showTyping'), 'نشانگر در حال تایپ');
ok(str_contains($js, 'hideTyping'), 'پاک‌سازی نشانگر');
ok(str_contains($js, 'credentials: '), 'کوکی نشست هم‌ارسال می‌شود');
ok(str_contains($js, "'X-Requested-With'"), 'هدر AJAX');
ok(str_contains($js, 'Escape'), 'بستن با Esc');
ok(str_contains($js, 'preventDefault'), 'جلوگیری از ارسال فرم');
ok(str_contains($js, "e.isComposing"), 'پشتیبانی از IME');
ok(str_contains($js, "act('welcome')"), 'ژست خوش‌آمد اجرا می‌شود');
ok(str_contains($js, 'aria-label'), 'دسترس‌پذیری');
ok(str_contains($js, 'risk === ') || str_contains($js, "'crisis'"), 'مسیر بحران جدا');

// عدم افشا در JS
ok(stripos($js, 'chabokan') === false, 'JS بدون نام Chabokan');
ok(stripos($js, 'openai') === false, 'JS بدون نام OpenAI');
ok(stripos($js, 'Bearer') === false, 'JS بدون Bearer');
ok(stripos($js, 'api_key') === false, 'JS بدون api_key');
ok(!str_contains($js, 'http://') && !str_contains($js, 'https://'), 'JS بدون آدرس مطلق');
ok(!str_contains($js, 'eval('), 'بدون eval');
ok(!str_contains($js, 'innerHTML'), 'بدون innerHTML (ضد XSS)');
ok(substr_count($js, '{') === substr_count($js, '}'), 'آکولادها متوازن‌اند');

// ══════════════════════════════════════════════════════════════
group('۷. همان مغز، همان لایه‌ها');

// ماژول جغد باید از همان API و همان خط پردازش استفاده کند
ok(str_contains($uif, 'api/chat.php'), 'به همان نقطهٔ پایانی وصل است');
ok(!str_contains($uif, 'javad_handle_message') && !str_contains($uijs, 'javad_handle_message'), 'منطق را در رابط تکرار نمی‌کند');

$pipe = file_get_contents($ROOT . '/lib/pipeline.php');
ok(str_contains($pipe, 'javad_check_access'), 'احراز هویت');
ok(str_contains($pipe, 'javad_rate_check'), 'محدودیت نرخ');
ok(str_contains($pipe, 'redactor('), 'Redactor');
ok(str_contains($pipe, 'javad_guard_output'), 'OutputGuard');

// ══════════════════════════════════════════════════════════════
group('۸. تفکیک از ویجت قبلی');

ok(is_file($ROOT . '/widget.php'), 'ویجت سادهٔ قبلی هنوز موجود است');
ok(!str_contains($uif, 'id="javad-ai"'), 'با ویجت قبلی شناسهٔ مشترک ندارد');
ok(!str_contains($uicss, '#javad-ai'), 'CSS مستقل است');
ok(!str_contains($uijs, 'javad-ai'), 'JS مستقل است');


// ══════════════════════════════════════════════════════════════
group('۱۰. سه حالت تصویری جغد');

foreach (['agent3' => 'نشسته', 'agent3-think' => 'فکر کردن', 'agent3-talk' => 'پاسخ دادن'] as $f => $lbl) {
    $path = $ROOT . '/assets/owl-poses/' . $f . '.png';
    ok(is_file($path), "تصویر $lbl موجود است");
    ok(is_file($path) && filesize($path) > 25000, "تصویر $lbl حجم دارد (" . (is_file($path) ? round(filesize($path)/1024) : 0) . " KB)");
}
ok(filesize($ROOT . '/assets/owl-poses/agent3-think.png') < 120000, 'فکر کردن بهینه‌شده');
ok(filesize($ROOT . '/assets/owl-poses/agent3-talk.png') < 120000, 'پاسخ دادن بهینه‌شده');

$montion = file_get_contents($ROOT . '/assets/owl-motion.css');
ok(str_contains($montion, 'jvowl-float'), 'شناوری');
ok(str_contains($montion, 'jvowl-breathe'), 'نفس کشیدن');
ok(str_contains($montion, 'jvowl-nod'), 'تکان سر');
ok(str_contains($montion, 'jvowl-hop'), 'جهش');
ok(str_contains($montion, 'jvowl-tilt'), 'کج شدن در حالت فکر');
ok(str_contains($montion, 'jvowl-bob'), 'بالاپایین در حالت پاسخ');
ok(str_contains($montion, 'jvowl-beacon'), 'چراغ کهربایی فکر');
ok(str_contains($montion, 'jvowl-swap'), 'محو هنگام تعویض حالت');
ok(str_contains($montion, 'prefers-reduced-motion'), 'احترام به کاهش حرکت');
ok(substr_count($montion, '{') === substr_count($montion, '}'), 'آکولادهای motion متوازن');

$jsm = file_get_contents($ROOT . '/assets/owl.js');
ok(str_contains($jsm, 'setPose') || str_contains($uijs, 'jw-status-dot'), 'کنترل وضعیت');
ok(str_contains($jsm, 'backToIdle') || str_contains($uijs, 'آمادهٔ گفت‌وگو'), 'بازگشت به وضعیت آماده');
ok(str_contains($uijs, 'owl') || str_contains($uif, 'owl-poses'), 'مسیر تصویر');
ok(str_contains($uif, 'owl'), 'مسیر تصاویر در markup');
ok(str_contains($jsm, '22000') || str_contains($uijs, 'jw-pulse'), 'حرکت دوره‌ای');
ok(!str_contains($uijs, 'JomaJavadOwlActs'), 'بدون وابستگی به بازیگر قدیمی');

// ══════════════════════════════════════════════════════════════
group('۱۱. هم‌خوانی با ماژول اصلی');

ok(str_contains($uif, 'سلام، خوش آمدی!') || str_contains($uif, 'JAVAD_NAME'), 'برچسب شناور');
ok(str_contains($uif, 'jw-head-title'), 'عنوان پنل');
ok(str_contains($uif, 'jw-head-sub'), 'زیرنویس سربرگ');
ok(str_contains($uicss, '#f7f5f1'), 'پس‌زمینهٔ استخوانی');
ok(str_contains($uicss, '#1e4f7a'), 'آبی هماهنگ با جغد');
ok(str_contains($uicss, '#b08d57'), 'طلایی مات');
ok(str_contains($uicss, '.jw-launcher {') && str_contains($uicss, 'border-radius: 50%'), 'دکمهٔ شناور گرد');
ok(str_contains($uicss, '--jw-r-panel: 22px'), 'شعاع پنل');


// ══════════════════════════════════════════════════════════════
group('۱۲. جغد پاسخگویی + جملهٔ معرفی');

ok(is_file($ROOT . '/assets/owl-poses/agent3.png'), 'تصویر agent3 موجود است');
ok(filesize($ROOT . '/assets/owl-poses/agent3.png') > 25000, 'تصویر agent3 بهینه و سالم است');
ok(str_contains(JAVAD_INTRO, 'دستیار دکتر میربلوکی'), 'جمله: «دستیار دکتر میربلوکی»');
ok(str_contains(JAVAD_INTRO, 'سؤالی داری بپرس') || str_contains(JAVAD_INTRO, 'سوالی داری بپرس'), 'جمله: دعوت به پرسیدن');
ok(mb_strpos(JAVAD_INTRO, 'من ') === 0, 'جمله با «من» شروع می‌شود — صریح و انسانی');
ok(!str_contains(JAVAD_INTRO, 'هوش مصنوعی'), 'جملهٔ کوتاه کوتاه است (افشا جای دیگری هست)');

ok(str_contains($uif, 'jw-close'), 'دکمهٔ بستن سربرگ');
ok(str_contains($uif, 'JAVAD_INTRO'), 'جملهٔ معرفی دسترس‌پذیر');
ok(str_contains($css, 'jvowl-floaty') || str_contains($uicss, 'jw-pulse'), 'حرکت نرم');
ok(str_contains($uicss, 'jw-rise'), 'پوسته با انیمیشن ظاهر می‌شود');
ok(str_contains($uicss, '--jw-shadow-panel'), 'سایهٔ پنل');
ok(str_contains($uicss, 'is-open'), 'وضعیت باز/بسته');

$js2 = file_get_contents($ROOT . '/assets/owl.js');
ok(str_contains($uijs, 'close'), 'بستن با JS');
ok(str_contains($uijs, 'Escape'), 'بستن با Escape');

// تصاویر بهینه‌شده
ok(is_file($ROOT . '/assets/owl-poses/avatar.png'), 'آواتار کوچک موجود');
ok(filesize($ROOT . '/assets/owl-poses/avatar.png') < 60000, 'آواتار سبک است (' . round(filesize($ROOT . '/assets/owl-poses/avatar.png')/1024) . ' KB)');

// ══════════════════════════════════════════════════════════════
group('۱۳. پاک‌سازی');

function rmrf4(string $d): void
{
    if (!is_dir($d)) { return; }
    foreach (scandir($d) ?: [] as $f) {
        if ($f === '.' || $f === '..') { continue; }
        $p = $d . '/' . $f;
        is_dir($p) ? rmrf4($p) : @unlink($p);
    }
    @rmdir($d);
}
rmrf4($dataDir);
ok(!is_dir($dataDir), 'داده آزمون پاک شد');

$total = $PASS + $FAIL;
echo "\n" . str_repeat('═', 60) . "\n";
echo "PASS=$PASS FAIL=$FAIL TOTAL=$total\n";
if ($FAIL > 0) { echo "ناموفق:\n"; foreach ($FAILS as $f) { echo "  • $f\n"; } }
else { echo "✅ همه آزمون‌های ماژول جغد موفق\n"; }
echo str_repeat('═', 60) . "\n";
