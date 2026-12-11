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
ok(str_contains($owl, 'jvowl-fab'), 'دکمه شناور جغد وجود دارد');
ok(str_contains($owl, 'jvowl-avatar'), 'آواتار جغد در سربرگ');
ok(str_contains($owl, 'جغد راهنمای جوما'), 'نام نمایشی جغد (همان ماژول اصلی)');
ok(str_contains($owl, 'آنلاین'), 'نشانگر آنلاین');
ok(str_contains($owl, 'jvowl-bubble'), 'حباب پیام کنار جغد');
ok(str_contains($owl, 'owl-poses/agent3.png'), 'تصویر جغد با اکسسوری پاسخگویی');
ok(str_contains($owl, 'JAVAD_INTRO'), 'جملهٔ معرفی از ثابت خوانده می‌شود');
ok(!str_contains($owl, 'src="http'), 'هیچ منبع بیرونی برای تصویر');

// ══════════════════════════════════════════════════════════════
group('۲. شفافیت و ایمنی هویت');

ok(str_contains($owl, 'JAVAD_DISCLOSURE'), 'نوار افشا از ثابت رسمی');
ok(str_contains($owl, 'نه دکتر میربلوکی') || str_contains($owl, 'JAVAD_DISCLOSURE'), 'عدم جعل هویت');
ok(str_contains($owl, 'هوش مصنوعی'), 'هوش مصنوعی بودن اعلام شده');
ok(str_contains($owl, '۱۲۳'), 'شمارهٔ بحران در پانویس');
ok(str_contains($owl, 'دستیار هوشمند جواد میربلوکی'), 'هویت رسمی در سربرگ');

// ══════════════════════════════════════════════════════════════
group('۳. امنیت ماژول');

ok(str_contains($owl, 'javad_csrf_token()'), 'توکن CSRF تزریق می‌شود');
ok(!preg_match('/sk-[a-zA-Z0-9]{8,}/', $owl), 'هیچ کلیدی در فایل نیست');
ok(stripos($owl, 'chabokan') === false, 'بدون نام Provider');
ok(!str_contains($owl, 'api_key'), 'بدون کلیدواژه api_key');
ok(str_contains($owl, 'JAVAD_ENABLED'), 'پرچم خاموش‌سازی چک می‌شود');
ok(str_contains($owl, 'display: none !important') || str_contains($owl, 'javad_suppress_selectors'), 'پنهان‌سازی انتخابی');

// ══════════════════════════════════════════════════════════════
group('۴. جای‌گذاری');

ok(str_contains($owl, 'data-side'), 'سمت از تنظیم خوانده می‌شود');
ok(str_contains($owl, 'javad_side()'), 'تابع سمت استفاده می‌شود');
ok(str_contains($owl, 'javad_lift_px()'), 'بالابر استفاده می‌شود');
ok(str_contains($owl, 'javad_z_index()'), 'لایه استفاده می‌شود');

// ══════════════════════════════════════════════════════════════
group('۵. CSS جغد');

$css = file_get_contents($ROOT . '/assets/owl.css');
ok(str_contains($css, '.jvowl-fab'), 'کلاس دکمه');
ok(str_contains($css, '[data-side="left"]'), 'حالت چپ');
ok(str_contains($css, '[data-side="right"]'), 'حالت راست');
ok(str_contains(file_get_contents($ROOT.'/assets/owl-acts.css'), 'oa-welcome'), 'انیمیشن پوزها موجود');
ok(str_contains($css, 'prefers-reduced-motion'), 'احترام به کاهش انیمیشن');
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
ok(str_contains($owl, 'api/chat.php'), 'به همان نقطهٔ پایانی وصل است');
ok(!str_contains($owl, 'javad_handle_message'), 'منطق را در ویجت تکرار نمی‌کند');

$pipe = file_get_contents($ROOT . '/lib/pipeline.php');
ok(str_contains($pipe, 'javad_check_access'), 'احراز هویت');
ok(str_contains($pipe, 'javad_rate_check'), 'محدودیت نرخ');
ok(str_contains($pipe, 'redactor('), 'Redactor');
ok(str_contains($pipe, 'javad_guard_output'), 'OutputGuard');

// ══════════════════════════════════════════════════════════════
group('۸. تفکیک از ویجت قبلی');

ok(is_file($ROOT . '/widget.php'), 'ویجت سادهٔ قبلی هنوز موجود است');
ok(!str_contains($owl, 'id="javad-ai"'), 'با ویجت قبلی شناسهٔ مشترک ندارد');
ok(!str_contains($css, '#javad-ai'), 'CSS جغد مستقل است');
ok(!str_contains($js, 'javad-ai'), 'JS جغد مستقل است');


// ══════════════════════════════════════════════════════════════
group('۱۰. پوزهای واقعی جغد (از ماژول JoMa)');

$poses = ['greeting','listening','curious','thinking','answering','encouraging'];
foreach ($poses as $pz) {
    $f = $ROOT . '/assets/owl-poses/' . $pz . '.png';
    ok(is_file($f), "پوز $pz موجود است");
    ok(is_file($f) && filesize($f) > 100000, "پوز $pz حجم واقعی دارد (" . (is_file($f) ? round(filesize($f)/1024) : 0) . " KB)");
}
ok(is_file($ROOT . '/assets/owl-poses/avatar.png'), 'آواتار جغد موجود است');

$acts = file_get_contents($ROOT . '/assets/owl-acts.js');
ok(str_contains($acts, "'greeting'"), 'نگاشت welcome → greeting');
ok(str_contains($acts, "'listening'"), 'نگاشت listen → listening');
ok(str_contains($acts, "'thinking'"), 'نگاشت think → thinking');
ok(str_contains($acts, "'answering'"), 'نگاشت guide → answering');
ok(str_contains($acts, "'encouraging'"), 'نگاشت finish → encouraging');
ok(str_contains($acts, 'pointermove'), 'چشم‌ها اشاره‌گر را دنبال می‌کنند');
ok(str_contains($acts, 'pupils[i].style.transform'), 'حرکت مردمک');
ok(str_contains($acts, 'oa-master'), 'لایهٔ چشم فقط روی پوز اصلی');
ok(str_contains($acts, 'prefers-reduced-motion'), 'احترام به کاهش انیمیشن');
ok(!preg_match('#https?://(?!www\.w3\.org)#', $acts), 'بدون آدرس مطلق بیرونی (به‌جز namespace SVG)');
ok(substr_count($acts, '{') === substr_count($acts, '}'), 'آکولادهای بازیگر متوازن');

// شناسه یکتا برای چند نمونه
ok(str_contains($acts, "var prefix = 'oa' + (++count) + '-'"), 'شناسه‌ها یکتا می‌شوند');

// حرکت‌ها در CSS
$oaCss = file_get_contents($ROOT . '/assets/owl-acts.css');
foreach (['oa-welcome','oa-listen','oa-curious','oa-think','oa-insight','oa-guide','oa-finish','oa-glance','oa-look','oa-blink'] as $kf) {
    ok(str_contains($oaCss, $key0 = $kf), "انیمیشن $kf تعریف شده");
}
ok(str_contains($oaCss, '.jvowl-panel .oa-stage'), 'پوزها در محدودهٔ پنل — بدون سرریز');
ok(str_contains($oaCss, 'aspect-ratio: 912 / 1136'), 'نسبت تصویر اصلی حفظ شد');

// ══════════════════════════════════════════════════════════════
group('۱۱. هم‌خوانی با ماژول اصلی');

ok(str_contains($owl, 'راهنمای جوما'), 'برچسب شناور همان ماژول اصلی');
ok(str_contains($owl, 'جغد راهنمای جوما'), 'عنوان پنل همان ماژول اصلی');
ok(str_contains($owl, 'برای روشن‌تر دیدن، کنار شما') || str_contains($owl, 'آنلاین'), 'زیرنویس سربرگ');
ok(str_contains($css, '#eff6ef'), 'رنگ سربرگ اصلی');
ok(str_contains($css, '#246c55'), 'سبز اصلی');
ok(str_contains($css, '#e3b359'), 'طلایی اصلی (حلقهٔ فوکوس)');
ok(str_contains($css, 'border-radius: 50%'), 'جغد دایره‌ای است (بدون قاب قرصی)');
ok(str_contains($css, 'border-radius: 20px'), 'شعاع پنل اصلی');


// ══════════════════════════════════════════════════════════════
group('۱۲. جغد پاسخگویی + جملهٔ معرفی');

ok(is_file($ROOT . '/assets/owl-poses/agent3.png'), 'تصویر agent3 موجود است');
ok(filesize($ROOT . '/assets/owl-poses/agent3.png') > 100000, 'تصویر agent3 حجم واقعی دارد');
ok(str_contains(JAVAD_INTRO, 'دستیار دکتر میربلوکی'), 'جمله: «دستیار دکتر میربلوکی»');
ok(str_contains(JAVAD_INTRO, 'سؤالی داری بپرس') || str_contains(JAVAD_INTRO, 'سوالی داری بپرس'), 'جمله: دعوت به پرسیدن');
ok(mb_strpos(JAVAD_INTRO, 'من ') === 0, 'جمله با «من» شروع می‌شود — صریح و انسانی');
ok(!str_contains(JAVAD_INTRO, 'هوش مصنوعی'), 'جملهٔ کوتاه کوتاه است (افشا جای دیگری هست)');

ok(str_contains($owl, 'jvowl-bubble-x'), 'ضربدر بستن حباب');
ok(str_contains($owl, 'aria-label', ) && str_contains($owl, 'JAVAD_INTRO'), 'حباب دسترس‌پذیر است');
ok(str_contains($css, 'jvowl-floaty'), 'جغد شناور تپش نرم دارد');
ok(str_contains($css, 'jvowl-pop'), 'حباب با انیمیشن ظاهر می‌شود');
ok(str_contains($css, 'drop-shadow'), 'جغد سایهٔ شناور دارد');
ok(str_contains($css, 'is-hidden'), 'حباب قابل پنهان‌شدن است');

$js2 = file_get_contents($ROOT . '/assets/owl.js');
ok(str_contains($js2, 'hideBubble'), 'حباب با JS بسته می‌شود');
ok(str_contains($js2, '12000'), 'حباب پس از ۱۲ ثانیه می‌رود');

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
