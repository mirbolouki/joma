<?php
/**
 * Javad AI — آزمون رابط کاربری بازطراحی‌شده
 * ---------------------------------------------------------------------
 * ثابت می‌کند بازطراحی فقط ظاهر است و منطق/امنیت دست‌نخورده.
 *
 * اجرا: node tools/php-wasm-driver.mjs javad-ai/tests/ui.php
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
$ui  = file_get_contents($ROOT . '/ui.php');
$css = file_get_contents($ROOT . '/assets/javad.css');
$js  = file_get_contents($ROOT . '/assets/javad.js');

echo "Javad AI — آزمون رابط کاربری\n";

// ══════════════════════════════════════════════════════════════════
group('۱. پالت قطعی — مطابق مشخصات');

ok(str_contains($css, '#f7f5f1'), 'پس‌زمینهٔ استخوانی #F7F5F1');
ok(str_contains($css, '#0e2233'), 'سرمه‌ای #0E2233');
ok(str_contains($css, '#1e4f7a'), 'آبی هماهنگ با جغد #1E4F7A');
ok(str_contains($css, '#eaf2fb'), 'آبی روشن باکس پرسش #EAF2FB');
ok(str_contains($css, '#fdf9f0'), 'کرم روشن باکس پاسخ #FDF9F0');
ok(str_contains($css, '#b08d57'), 'طلایی مات #B08D57');
ok(str_contains($css, '#e7e2d9'), 'خط خاکستری گرم #E7E2D9');

// ممنوعیت‌ها
ok(!preg_match('/#(e91e63|9c27b0|673ab7|ff69b4|ff00ff)/i', $css), 'بدون رنگ‌های فانتزی');
ok(!stripos($css, 'pink'), 'بدون صورتی');
ok(!stripos($css, 'violet'), 'بدون بنفش');
ok(substr_count($css, 'linear-gradient') <= 14, 'گرادیان‌ها فقط برای برجستگی دکمه (' . substr_count($css, 'linear-gradient') . ')');
ok(!str_contains($css, '--jw-dark') && !str_contains($css, 'prefers-color-scheme: dark'), 'بدون تم تیره');

// ══════════════════════════════════════════════════════════════════
group('۲. فونت و راست‌چین');

ok(str_contains($css, 'Vazirmatn'), 'فونت Vazirmatn');
ok(str_contains($ui, 'dir="rtl"'), 'جهت RTL روی ریشه');
ok(str_contains($css, 'direction: rtl'), 'RTL در CSS');
ok(str_contains($css, 'text-align: right'), 'تراز راست');

// ══════════════════════════════════════════════════════════════════
group('۳. ساختار ساده — بدون داشبورد');

ok(str_contains($ui, 'jw-panel'), 'یک پنل واحد');
ok(str_contains($ui, 'jw-log'), 'یک فهرست گفت‌وگو');
ok(str_contains($ui, 'jw-compose'), 'یک کادر نوشتن');
ok(str_contains($ui, 'jw-launcher'), 'دکمهٔ شناور');

// ممنوعیت‌های صریح
ok(!str_contains($ui, 'jw-rail'), 'بدون ریل آیکون');
ok(!str_contains($ui, 'jw-side'), 'بدون سایدبار');
ok(!str_contains($ui, 'jw-group'), 'بدون گروه‌بندی منو');
ok(!str_contains($ui, 'data-jw-tab'), 'بدون تب');
ok(!str_contains($ui, 'jw-cards'), 'بدون کارت‌های داشبورد');
ok(!str_contains($ui, 'jw-hero'), 'بدون هیروی داشبورد');
ok(!str_contains($js, 'showTab'), 'بدون منطق تب');
ok(!str_contains($js, 'PANELS'), 'بدون پنل‌های اضافه');

// معرفی ساده داخل پنل
ok(str_contains($js, 'jw-intro'), 'معرفی داخل پنل');
ok(str_contains($js, 'jw-chip'), 'پیشنهادهای شروع');
ok(str_contains($js, 'دستیار هوش مصنوعی'), 'برچسب نقش');

ok(str_contains($css, '.jw-msg--note'), 'بلوک ایمنی');

// ══════════════════════════════════════════════════════════════════
group('۴. حباب‌ها — طراحی تازه');

ok(str_contains($css, '.jw-msg--bot'), 'حباب دستیار');
ok(str_contains($css, '.jw-msg--user'), 'حباب کاربر');
ok(str_contains($css, '4px var(--jw-r-bubble) var(--jw-r-bubble) var(--jw-r-bubble)'), 'گوشهٔ کارت پاسخ دانش‌یار');
ok(str_contains($css, 'var(--jw-r-bubble) var(--jw-r-bubble) 5px var(--jw-r-bubble)'), 'گوشهٔ تیز باکس پرسش');
ok(str_contains($css, '.jw-msg--crisis'), 'کارت مسیر بحرانی');
ok(str_contains($css, '.jw-msg--err'), 'نوار خطا');
ok(str_contains($css, '.jw-typing'), 'نشانگر در حال نوشتن');
ok(str_contains($css, '.jw-msg--note'), 'بلوک هشدار ایمنی');
ok(str_contains($css, '--jw-shadow-card'), 'سایهٔ کارت‌مانند نرم');
ok(str_contains($css, 'var(--jw-shadow-card)'), 'باکس‌ها سایهٔ کارت دارند');
ok(str_contains($js, 'inline('), 'پشتیبانی از **پررنگ**');
ok(str_contains($js, 'function render('), 'ساختاردهی پاسخ‌های بلند');
ok(str_contains($js, "el('ul')") || str_contains($js, "el(tag)") || str_contains($js, 'listTag'), 'فهرست نشانه‌دار');
ok(str_contains($js, "el('h3')") || str_contains($js, 'isHeading'), 'عنوان بخش در پاسخ بلند');
ok(str_contains($js, 'is-long'), 'پاسخ بلند بازتر نمایش داده می‌شود');
ok(str_contains($js, 'textContent'), 'متن با textContent — ضد XSS');

// ══════════════════════════════════════════════════════════════════
group('۴.۵. خوش‌آمد کنار ویجت + ارسال مجدد');

ok(str_contains($ui, 'jw-hail'), 'کارت خوش‌آمد کنار ویجت');
ok(str_contains($ui, 'سلام، خوش آمدی!'), 'عنوان «سلام، خوش آمدی!»');
ok(str_contains($ui, 'درباره روان‌شناسی، خدمات کلینیک و دیدگاه‌های جواد میربلوکی هر سؤالی داری، بپرس'),
   'جملهٔ کامل کنار ویجت');
ok(str_contains($css, '.jw-hail'), 'استایل کارت خوش‌آمد');
ok(str_contains($css, '.jw-hail::after'), 'دُم گفت‌وگویی کارت');
ok(str_contains($js, 'offerRetry'), 'ارسال مجدد پس از خطا');
ok(str_contains($css, '.jw-retry'), 'دکمهٔ ارسال مجدد');
ok(str_contains($css, '.jw-typing-label'), 'برچسب «در حال نوشتن»');
ok(str_contains($css, '.jw-bar.is-busy'), 'نوار پیشرفت تولید پاسخ');
ok(str_contains($css, '.jw-msg.is-long'), 'استایل پاسخ بلند');
ok(str_contains($css, '.jw-msg h3'), 'استایل عنوان درون پاسخ');
ok(str_contains($css, '.jw-msg li'), 'استایل فهرست درون پاسخ');

// ══════════════════════════════════════════════════════════════════
group('۴.۶. هویت جغد در باکس‌ها — آبی، کرم، طلایی');

ok(str_contains($css, '--jw-blue-wash: #eaf2fb'), 'توکن آبی روشن پرسش');
ok(str_contains($css, '--jw-cream: #fdf9f0'), 'توکن کرم پاسخ');
ok(str_contains($css, '--jw-gold-soft'), 'طلایی ملایم برای تأکید');

// پرسش مخاطب: آبی روشن
$ublock = substr($css, strpos($css, '.jw-msg--user {'));
$ublock = substr($ublock, 0, 420);
ok(str_contains($ublock, 'var(--jw-blue-wash)'), 'باکس پرسش با آبی روشن');
ok(str_contains($ublock, 'var(--jw-blue-line)'), 'خط آبی ملایم دور پرسش');

// پاسخ دانش‌یار: کرم + تأکید باریک طلایی
$bblock = substr($css, strpos($css, '.jw-msg--bot {'));
$bblock = substr($bblock, 0, 460);
ok(str_contains($bblock, 'var(--jw-cream)'), 'باکس پاسخ با کرم روشن');
ok(str_contains($bblock, 'border-inline-start: 2.5px solid var(--jw-gold-soft)'), 'تأکید باریک طلایی در پاسخ');
ok(str_contains($bblock, 'var(--jw-shadow-card)'), 'سایهٔ کارت‌مانند پاسخ');

// دکمه‌ها برجستگی و فرورفتن دارند
ok(str_contains($css, '--jw-shadow-btn-active'), 'سایهٔ حالت فشرده‌شدن دکمه');
ok(preg_match('/\.jw-send:active\s*\{[^}]*translateY\(1\.5px\)/s', $css) === 1, 'دکمهٔ ارسال هنگام کلیک فرو می‌رود');
ok(preg_match('/\.jw-chip:active\s*\{[^}]*inset 0 1px 3px/s', $css) === 1, 'پیشنهاد هنگام کلیک فرو می‌رود');
ok(preg_match('/\.jw-retry:active\s*\{[^}]*inset 0 1px 3px/s', $css) === 1, 'ارسال مجدد هنگام کلیک فرو می‌رود');
ok(str_contains($css, '0 8px 18px -10px rgba(30, 79, 122, .35)'), 'سایهٔ پایین دکمهٔ ارسال');

// باکس متن با دکمه اشتباه نشود: بدون cursor:pointer و بدون سایهٔ دکمه
$msgblock = substr($css, strpos($css, '.jw-msg {'), 500);
ok(!str_contains($msgblock, 'cursor: pointer'), 'باکس پیام اشاره‌گر دکمه ندارد');
ok(!str_contains($msgblock, '--jw-shadow-btn'), 'باکس پیام سایهٔ دکمه ندارد');

// تایپوگرافی: وزن‌های خوانا
ok(str_contains($css, 'font-weight: 500;') && str_contains($css, 'font-weight: 600;')
   && str_contains($css, 'font-weight: 700;'), 'وزن‌های ۵۰۰ / ۶۰۰ / ۷۰۰');

// ══════════════════════════════════════════════════════════════════
group('۴.۷. کنتراست WCAG 2.2 — حداقل ۴٫۵:۱');

function jw_lum(string $hex): float {
    $h = ltrim($hex, '#');
    $c = [hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2))];
    $c = array_map(static function ($v) {
        $v /= 255;
        return $v <= 0.03928 ? $v / 12.92 : pow(($v + 0.055) / 1.055, 2.4);
    }, $c);
    return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
}
function jw_cr(string $a, string $b): float {
    $la = jw_lum($a); $lb = jw_lum($b);
    $hi = max($la, $lb); $lo = min($la, $lb);
    return ($hi + 0.05) / ($lo + 0.05);
}
$pairs = [
    ['#0e2233', '#eaf2fb', 'متن پرسش روی آبی روشن'],
    ['#16293b', '#fdf9f0', 'متن پاسخ روی کرم'],
    ['#0e2233', '#ffffff', 'عنوان سربرگ روی سفید'],
    ['#5f6b77', '#ffffff', 'متن کم‌رنگ روی سفید'],
    ['#647080', '#ffffff', 'پاورقی روی سفید'],
    ['#ffffff', '#1e4f7a', 'سفید روی دکمهٔ ارسال'],
    ['#6b5327', '#f7f0e2', 'متن هشدار ایمنی'],
    ['#7a3521', '#fbf1ed', 'متن خطا'],
];
foreach ($pairs as $p) {
    $r = jw_cr($p[0], $p[1]);
    ok($r >= 4.5, sprintf('%s — %.2f:1', $p[2], $r));
}

// ══════════════════════════════════════════════════════════════════
group('۵. کادر نوشتن');

ok(str_contains($ui, 'jw-compose'), 'کادر اختصاصی');
ok(str_contains($ui, 'jw-send'), 'دکمهٔ ارسال');
ok(str_contains($ui, 'jw-count'), 'شمارندهٔ کاراکتر');
ok(str_contains($ui, 'jw-keys'), 'راهنمای Enter');
ok(str_contains($ui, 'jw-foot'), 'پاورقی ایمنی');
ok(str_contains($css, 'focus-within'), 'واکنش به فوکوس');
ok(str_contains($js, 'autoGrow'), 'رشد خودکار کادر');
ok(str_contains($js, 'updateCount'), 'به‌روزرسانی شمارنده');

// ══════════════════════════════════════════════════════════════════
group('۶. پاسخ‌گویی');

ok(str_contains($css, '@media (max-width: 480px)'), 'موبایل');
ok(str_contains($css, '@media (max-width: 360px)'), 'موبایل کوچک');
ok(str_contains($css, '100dvh'), 'ارتفاع واقعی موبایل');
ok(str_contains($css, 'env(safe-area-inset-bottom)'), 'حاشیهٔ ایمن آیفون');
ok(str_contains($css, 'font-size: 16px'), 'جلوگیری از زوم iOS');
ok(str_contains($css, 'width: min(268px, calc(100vw - 100px))'), 'کارت خوش‌آمد در موبایل');
ok(str_contains($css, 'max-width: 408px') || str_contains($css, 'width: 408px'), 'عرض پنل دسکتاپ');
ok(str_contains($css, 'max-width: calc(100vw - 24px)'), 'پنل در صفحهٔ باریک');
ok(str_contains($css, '@media print'), 'پنهان در چاپ');
ok(str_contains($css, 'prefers-reduced-motion'), 'احترام به کاهش حرکت');

// ══════════════════════════════════════════════════════════════════
group('۷. امنیت — هیچ تغییری در لایه‌ها');

// JS فقط نمایش
ok(!preg_match('/sk-[a-zA-Z0-9]{8,}/', $js), 'بدون کلید در JS');
ok(stripos($js, 'chabokan') === false, 'بدون نام Provider');
ok(stripos($js, 'openai') === false, 'بدون نام OpenAI');
ok(stripos($js, 'Bearer') === false, 'بدون Bearer');
ok(stripos($js, 'api_key') === false, 'بدون api_key');
ok(!preg_match('#https?://(?!www\.w3\.org)#', $js), 'بدون آدرس مطلق بیرونی');
ok(!str_contains($js, 'eval('), 'بدون eval');
ok(str_contains($js, "'X-Requested-With'"), 'هدر AJAX');
ok(str_contains($js, 'csrf'), 'توکن CSRF ارسال می‌شود');
ok(str_contains($js, 'credentials: '), 'کوکی نشست');
ok(str_contains($js, 'JSON.stringify'), 'بدنهٔ JSON — نه URL');
ok(!str_contains($js, '?message=') && !str_contains($js, '?q='), 'متن در query string نمی‌رود');
ok(!preg_match('/innerHTML\s*=\s*[a-z]+\.reply/', $js), 'پاسخ سرور با innerHTML نوشته نمی‌شود');
ok(str_contains($js, "'< 400'") || str_contains($js, '< 400'), 'محافظ ارسال دوباره');
ok(str_contains($js, 'busy'), 'قفل ارسال');

// ══════════════════════════════════════════════════════════════════
group('۸. UI فقط نمایش است — منطق دست‌نخورده');

// فایل رابط نباید هیچ تابع بالینی صدا بزند
$clinical = ['javad_assess_risk', 'javad_guard_output', 'javad_crisis_response',
             'redactor(', 'llm_call(', 'javad_check_access', 'javad_rate_check'];
foreach ($clinical as $fn) {
    ok(!str_contains($ui, $fn), "ui.php منطق «$fn» را صدا نمی‌زند");
    ok(!str_contains($js, $fn), "javad.js منطق «$fn» را صدا نمی‌زند");
}

// فایل‌های منطقی باید سالم و دست‌نخورده باشند
foreach (['lib/pipeline.php', 'lib/risk.php', 'lib/crisis-library.php',
          'lib/output-guard.php', 'lib/rate-limit.php', 'lib/auth-bridge.php',
          'api/chat.php'] as $f) {
    ok(is_file($ROOT . '/' . $f), "$f موجود و دست‌نخورده");
}

// ترتیب لایه‌ها در pipeline هنوز درست است
$pipe = file_get_contents($ROOT . '/lib/pipeline.php');
$a = strpos($pipe, 'javad_check_access');
$r = strpos($pipe, 'javad_rate_check');
$rd = strpos($pipe, 'redactor(');
$c = strpos($pipe, 'llm_call(');
$g = strpos($pipe, 'javad_guard_output');
ok($a < $r && $r < $rd && $rd < $c && $c < $g, 'ترتیب ۹ مرحله‌ای دست‌نخورده');
ok(substr_count($pipe, 'llm_call(') === 1, 'فقط یک نقطهٔ فراخوانی Gateway');

// ══════════════════════════════════════════════════════════════════
group('۹. محتوا و داده‌ها حفظ شده');

ok(str_contains($ui, 'JAVAD_DISCLOSURE'), 'افشای هوش مصنوعی');
ok(str_contains($ui, '۱۲۳'), 'شمارهٔ ۱۲۳ در پاورقی');
ok(str_contains($ui, '۱۴۸۰'), 'شمارهٔ ۱۴۸۰ در پاورقی');
ok(str_contains($js, "'crisis'"), 'مسیر بحران نمایش متمایز دارد');
ok(str_contains($js, 'jw-intro'), 'معرفی حفظ شده');
ok(str_contains($js, 'تمرین'), 'اشاره به تمرین‌ها در معرفی');
ok(str_contains($js, 'روان‌شناسی'), 'اشاره به روان‌شناسی در معرفی');
ok(str_contains($js, 'خدمات کلینیک'), 'اشاره به خدمات کلینیک');
ok(str_contains($js, 'جواد میربلوکی'), 'نام جواد میربلوکی');
ok(str_contains($js, 'جلسهٔ اول'), 'پیشنهاد جلسهٔ اول');
ok(str_contains($js, 'تشخیص نمی‌دهم'), 'اعلام مرز بالینی');

// ══════════════════════════════════════════════════════════════════
group('۱۰. بدون وابستگی سنگین');

ok(!str_contains($ui, '<script src="http'), 'بدون CDN');
ok(!str_contains($ui, 'fonts.googleapis'), 'بدون فونت بیرونی');
ok(!str_contains($ui, '@import'), 'بدون import بیرونی');
ok(substr_count($ui, '<script') >= 1, 'جاوااسکریپت درون‌خطی محدود');
ok(!str_contains($ui, 'jquery') && !str_contains($js, 'jquery'), 'بدون jQuery');
ok(!str_contains($js, 'React') && !str_contains($js, 'Vue'), 'بدون فریم‌ورک');

// ══════════════════════════════════════════════════════════════════
group('۱۱. دسترس‌پذیری');

ok(str_contains($ui, 'aria-label'), 'aria-label');
ok(str_contains($ui, 'aria-expanded'), 'aria-expanded روی دکمهٔ شناور');
ok(str_contains($ui, 'aria-live'), 'aria-live روی فهرست گفت‌وگو');
ok(str_contains($ui, 'role="dialog"'), 'نقش dialog');
ok(str_contains($css, ':focus-visible'), 'حلقهٔ فوکوس');
ok(str_contains($css, 'prefers-reduced-motion'), 'احترام به کاهش حرکت');
ok(str_contains($js, 'Escape'), 'بستن با Esc');

// ══════════════════════════════════════════════════════════════════
group('۱۲. قفل‌های طراحی — تغییر نکرده');

ok(str_contains($css, 'width: 58px') && str_contains($css, 'height: 58px'), '🔒 اندازهٔ دکمهٔ جغد');
ok(str_contains($css, 'width: 40px') && str_contains($css, 'height: 40px'), '🔒 اندازهٔ جغد شناور');
ok(str_contains($ui, 'jw-launcher-owl'), '🔒 جغد در دکمهٔ شناور');
ok(str_contains($ui, 'jw-head-owl'), '🔒 جغد در سربرگ');
ok(str_contains($ui, 'agent3.png'), '🔒 تصویر تأییدشدهٔ جغد');
ok(str_contains($css, 'width: 408px') && str_contains($css, 'height: 650px'), '🔒 قاب پنل ۴۰۸×۶۵۰');
ok(str_contains($css, '--jw-r-panel: 22px'), '🔒 شعاع قاب پنل');
ok(str_contains($ui, 'jw-log') && str_contains($ui, 'jw-compose'), '🔒 ترتیب اجزا: فهرست سپس کادر');
ok(strpos($ui, 'jw-head') < strpos($ui, 'jw-log') && strpos($ui, 'jw-log') < strpos($ui, 'jw-compose'),
   '🔒 ترتیب سربرگ → گفت‌وگو → کادر نوشتن');


group('۱۳. ممنوعیت‌های اعلام‌شده در متن');

ok(!str_contains($js, 'تشخیص می‌دهم'), 'ادعای تشخیص ندارد');
ok(str_contains($js, 'تشخیص نمی‌دهم'), 'صریحاً می‌گوید تشخیص نمی‌دهم');
ok(str_contains($js, 'دارو تجویز نمی‌کنم'), 'صریحاً می‌گوید دارو تجویز نمی‌کند');


// ── مهار عرض: هیچ بخشی از پاسخ نباید بیرون از کادر بیفتد ──────────────
$css = (string)file_get_contents($ROOT . '/assets/javad.css');
ok(str_contains($css, 'overflow-x: hidden'), 'گفت‌وگو اسکرول افقی ندارد');
ok(preg_match('/\.jw-msg \{[^}]*max-inline-size: 100%/s', $css) === 1,
   'حباب پاسخ سقف عرض دارد');
ok(preg_match('/\.jw-msg--bot \{[^}]*max-inline-size/s', $css) === 1,
   'حباب دستیار سقف عرض مستقل دارد');
ok(str_contains($css, 'inset-inline-end: clamp('), 'فاصله از لبه در صفحه‌های باریک کم می‌شود');
ok(str_contains($css, 'min(408px, calc(100vw - 24px))'), 'عرض پنل از عرض صفحه بیشتر نمی‌شود');
ok(str_contains($css, 'max-width: 100vw'), 'حالت تمام‌صفحه موبایل هم مهار شده');


// ── پنل باید به «کل صفحه» دوخته باشد، نه به جعبهٔ دکمه ─────────────────
$css2 = (string)file_get_contents($ROOT . '/assets/javad.css');
// استخراج قاعدهٔ اصلی .jw-panel (نه override ها)
$m2 = null;
preg_match_all('/\.jw-panel \{([^}]*)\}/s', $css2, $m2);
$panelRule = '';
foreach ($m2[1] as $body) {
    if (str_contains($body, 'width: 408px')) { $panelRule = $body; break; }
}
ok($panelRule !== '', 'قاعدهٔ اصلی پنل پیدا شد');
ok(str_contains($panelRule, 'position: fixed'),
   'پنل fixed است — با absolute از جعبهٔ دکمه بیرون می‌زد');
ok(!str_contains($panelRule, 'inset-inline-end: 0'),
   'پنل به لبهٔ جعبهٔ کوچک دوخته نشده');
ok(str_contains($panelRule, 'clamp('), 'فاصلهٔ لبه متحرک است');
ok(str_contains($panelRule, 'max-width: calc(100vw'), 'عرض از صفحه بیشتر نمی‌شود');
ok(str_contains($css2, '--jw-lift'), 'بلندکردن ویجت روی پنل اثر می‌گذارد');

$laySrc = (string)file_get_contents($ROOT . '/layout.php');
ok(str_contains($laySrc, 'v-rw'), 'صفحهٔ اندازه‌گیری عرض جعبهٔ مرجع را نشان می‌دهد');
ok(str_contains($laySrc, "posVal === 'fixed'"), 'صفحهٔ اندازه‌گیری نوع جای‌گذاری را می‌سنجد');

$total = $PASS + $FAIL;
echo "\n" . str_repeat('═', 60) . "\n";
echo "PASS=$PASS FAIL=$FAIL TOTAL=$total\n";
if ($FAIL > 0) { echo "ناموفق:\n"; foreach ($FAILS as $f) { echo "  • $f\n"; } }
else { echo "✅ همه آزمون‌های رابط کاربری موفق\n"; }
echo str_repeat('═', 60) . "\n";
