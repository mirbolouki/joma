<?php
/**
 * Javad AI — بررسی خودکار امنیت فایل‌ها (برای مالک سایت، بدون دانش فنی)
 * ---------------------------------------------------------------------
 * این صفحه خودش همهٔ بررسی‌های ممکن را انجام می‌دهد و فقط
 * «سبز / زرد / قرمز» نشان می‌دهد. هیچ چیزی تغییر نمی‌دهد.
 *
 * دسترسی:
 *   • نقش admin در JOMA، یا
 *   • کلید در panel/config.local.php:
 *       define('JAVAD_DIAG_KEY', 'یک-واژه-تصادفی-خودت');
 *     سپس: /javad-ai/diagnostics/selfcheck.php?key=یک-واژه-تصادفی-خودت
 */

declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);

if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

require_once dirname(__DIR__) . '/config.php';

function js_h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$user = javad_current_user();
$isAdmin = $user !== null && ($user['role'] ?? '') === 'admin';

$diagKeySet = defined('JAVAD_DIAG_KEY') && (string)JAVAD_DIAG_KEY !== '';
$keyOk = false;
if ($diagKeySet && isset($_GET['key']) && is_string($_GET['key'])) {
    $keyOk = $_GET['key'] !== '' && hash_equals((string)JAVAD_DIAG_KEY, (string)$_GET['key']);
}

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (!$isAdmin && !$keyOk) {
    http_response_code(403);
    echo '<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><title>دسترسی</title>'
       . '<body style="font-family:Tahoma;padding:40px;text-align:center;line-height:2">'
       . '<h2>دسترسی مجاز نیست</h2>'
       . '<p>این صفحه فقط برای مدیر سامانه یا با کلید دسترسی باز می‌شود.</p>'
       . '</body></html>';
    exit;
}

/* ── اجرای بررسی‌ها ─────────────────────────────────────────────── */

$checks = [];

/**
 * هر بررسی: عنوان ساده، وضعیت (ok/warn/bad), توضیح فارسی ساده، و
 * «چه کاری انجام دهم» اگر مشکل بود.
 */
function add(array &$arr, string $title, string $state, string $detail, string $fix = ''): void
{
    $arr[] = ['title' => $title, 'state' => $state, 'detail' => $detail, 'fix' => $fix];
}

// ۰. موتور مدل — اگر نبود، بقیهٔ بررسی‌ها هم معنایی ندارند
add($checks, 'موتور هوش مصنوعی روی سرور',
    JAVAD_LLM_DIR !== '' ? 'ok' : 'bad',
    JAVAD_LLM_DIR !== ''
        ? 'موجود است: '
          . (str_contains(JAVAD_LLM_DIR, JAVAD_ROOT) ? 'نسخهٔ همراه دستیار' : 'نسخهٔ پنل JOMA')
        : 'فایل‌های موتور پیدا نشد — پوشهٔ lib/llm در آپلود جا افتاده است.',
    JAVAD_LLM_DIR !== ''
        ? ''
        : 'پوشهٔ javad-ai/lib/llm را دوباره آپلود کنید (داخل STEP1-public.zip هست). '
          . 'تا آن موقع دستیار پاسخ نمی‌دهد، ولی صفحه‌های بررسی باز می‌مانند.');

// ۱. نسخهٔ PHP
$phpOk = version_compare(PHP_VERSION, '7.4.0', '>=');
add($checks, 'نسخهٔ PHP سرور', $phpOk ? 'ok' : 'bad',
    'نسخهٔ فعلی: ' . PHP_VERSION . ($phpOk ? ' — مناسب است.' : ' — قدیمی است.'),
    $phpOk ? '' : 'از پشتیبانی هاست بخواهید PHP را به ۷.۴ یا بالاتر ارتقا دهد.');

// ۲. مسیر بانک دانش
$rep = javad_knowledge_location_report();
$kbState = 'ok';
$kbDetail = '';
$kbFix = '';

if (!$rep['exists']) {
    $kbState = 'warn';
    $kbDetail = 'فایل بانک دانش روی سرور پیدا نشد.';
    $kbFix = 'این خرابی نیست — دستیار فقط می‌گوید «اطلاعات مطمئنی ندارم». '
           . 'اگر فایل را آپلود کردید، مسیر آن را بررسی کنید.';
} elseif ($rep['inside_app']) {
    $kbState = 'bad';
    $kbDetail = 'فایل بانک دانش داخل پوشهٔ عمومی سایت است — با آدرس مستقیم دانلود می‌شود.';
    $kbFix = 'فایل را از پوشهٔ javad-ai بیرون ببرید. راهنمای قدم‌به‌قدم: بخش ۳.';
} elseif ($rep['inside_docroot'] === true) {
    $kbState = 'bad';
    $kbDetail = 'فایل بانک دانش داخل پوشهٔ اصلی سایت است — ممکن است دانلود شود.';
    $kbFix = 'یک پوشه بالاتر ببرید تا بیرون از پوشهٔ اصلی سایت باشد.';
} elseif ($rep['inside_docroot'] === false) {
    $kbState = 'ok';
    $kbDetail = 'فایل بیرون از پوشهٔ اصلی سایت است — درست.';
} else {
    $kbState = 'warn';
    $kbDetail = 'محل فایل مشخص شد، اما سرور محل پوشهٔ اصلی سایت را اعلام نکرد.';
    $kbFix = 'آزمون HTTP (مرحلهٔ ۶ راهنما) این را قطعی می‌کند.';
}
add($checks, 'محل فایل بانک دانش', $kbState, $kbDetail, $kbFix);

// ۳. قابل خواندن بودن
add($checks, 'خواندن فایل توسط PHP',
    $rep['readable'] ? 'ok' : ($rep['exists'] ? 'bad' : 'warn'),
    $rep['readable'] ? 'PHP می‌تواند فایل را بخواند.' : ($rep['exists']
        ? 'فایل هست ولی PHP نمی‌تواند بخواند — مجوز فایل اشتباه است.'
        : 'فایل نیست، پس خواندنی هم نیست.'),
    $rep['exists'] && !$rep['readable'] ? 'در File Manager، مجوز فایل را 644 و پوشه را 755 کنید.' : '');

// ۴. محتوای تأییدنشده
if ($rep['sections'] > 0) {
    if ($rep['approved_usable'] === 0) {
        add($checks, 'محتوای تأییدشده', 'warn',
            'هیچ بخش تأییدشده‌ای وجود ندارد (' . (int)$rep['pending'] . ' بخش در انتظار تأیید).',
            'این طبیعی است تا وقتی محتوای واقعی وارد و تأیید نشده. دستیار دربارهٔ '
            . 'ساعات کاری و تعرفه پاسخ قطعی نمی‌دهد — که رفتار درست است.');
    } else {
        $msg = (int)$rep['approved_usable'] . ' بخش تأییدشده و قابل استفاده.';
        if ($rep['approved_no_source'] > 0) {
            $msg .= ' ' . (int)$rep['approved_no_source'] . ' بخش تأییدشده ولی بدون منبع دارد — کنار گذاشته می‌شود.';
        }
        add($checks, 'محتوای تأییدشده',
            $rep['approved_no_source'] > 0 ? 'warn' : 'ok', $msg,
            $rep['approved_no_source'] > 0 ? 'برای هر بخش تأییدشده، خط «منبع:» را کامل کنید.' : '');
    }
}

// ۵. fail-closed
$fc = javad_knowledge_fail_closed_test();
add($checks, 'رفتار در نبود اطلاعات',
    $fc['expect_no_leak'] ? 'ok' : 'bad',
    $fc['expect_no_leak']
        ? 'وقتی اطلاعاتی نیست، دستیار چیزی از خودش نمی‌سازد.'
        : 'سیستم در نبود فایل باز هم پاسخ می‌سازد — این خطرناک است.',
    $fc['expect_no_leak'] ? '' : 'این یک ایراد فنی است. به پشتیبانی فنی اطلاع دهید.');

// ۶. .htaccess
$htaPublic = dirname(__DIR__) . '/.htaccess';
$htaSecure = dirname(__DIR__, 2) . '/javad-ai-secure/.htaccess';
add($checks, 'فایل قواعد امنیتی (پوشهٔ عمومی)',
    is_file($htaPublic) ? 'ok' : 'warn',
    is_file($htaPublic) ? 'موجود است.' : 'موجود نیست.',
    is_file($htaPublic) ? '' : 'از فایل ZIP آپلود کنید — بدون آن، ده مسیر حساس باز می‌مانند.');

add($checks, 'فایل قواعد امنیتی (پوشهٔ غیرعمومی)',
    is_file($htaSecure) ? 'ok' : 'warn',
    is_file($htaSecure) ? 'موجود است.' : 'موجود نیست — یا پوشهٔ غیرعمومی ساخته نشده.',
    is_file($htaSecure) ? '' : 'اگر پوشهٔ غیرعمومی نساخته‌اید، بخش ۳ راهنما را ببینید.');

// ۷. کلید API — فقط وجود، هرگز مقدار
$cfgLlm = llm_config();
$prov = (string)($cfgLlm['provider'] ?? 'offline');
$keyPresent = trim((string)($cfgLlm['providers'][$prov]['api_key'] ?? '')) !== '';
$model = (string)($cfgLlm['providers'][$prov]['model'] ?? '');
if ($prov === 'offline') {
    add($checks, 'اتصال به سرویس هوش مصنوعی', 'warn',
        'هنوز به هیچ سرویس هوش مصنوعی وصل نشده — حالت محلی فعال است.',
        'کلید چابکان را در javad-ai/config.local.php بگذارید. بخش ۵ راهنما.');
} elseif (!$keyPresent) {
    add($checks, 'اتصال به سرویس هوش مصنوعی', 'bad',
        'سرویس انتخاب شده (' . $prov . ') ولی کلید آن تنظیم نشده.',
        'کلید API را در javad-ai/config.local.php بگذارید — نه در چت، نه در GitHub.');
} elseif ($model === '') {
    add($checks, 'اتصال به سرویس هوش مصنوعی', 'bad',
        'کلید موجود است ولی نام مدل تعیین نشده.',
        'نام دقیق مدل را از پنل سرویس کپی و در config.local.php بگذارید.');
} else {
    $recent = function_exists('javad_online_recent_live') ? javad_online_recent_live() : null;
    if ($recent === true) {
        add($checks, 'اتصال به سرویس هوش مصنوعی', 'ok',
            'آخرین درخواست واقعی به Provider اصلی موفق بوده.', '');
    } elseif ($recent === false) {
        add($checks, 'اتصال به سرویس هوش مصنوعی', 'bad',
            'آخرین درخواست واقعی ناموفق بوده یا از مسیر جایگزین آمده.',
            'کلید/اعتبار سرویس را بررسی کنید و «آزمون اتصال» را دوباره بزنید.');
    } else {
        add($checks, 'اتصال به سرویس هوش مصنوعی', 'warn',
            'تنظیمات کامل است، اما در ۱۵ دقیقهٔ گذشته هیچ درخواست واقعی ثبت نشده.',
            'دکمهٔ «آزمون اتصال» را بزنید. تا آن موقع وضعیت «نامشخص» است، نه «آنلاین».');
    }
}

// ۸. پوشهٔ داده
$dataDir = JAVAD_DATA_DIR;
add($checks, 'پوشهٔ داده‌های دستیار',
    is_dir($dataDir) && is_writable($dataDir) ? 'ok' : 'warn',
    is_dir($dataDir) && is_writable($dataDir)
        ? 'موجود و قابل نوشتن است.'
        : (is_dir($dataDir) ? 'موجود است ولی قابل نوشتن نیست.' : 'ساخته نشده.'),
    is_dir($dataDir) && is_writable($dataDir) ? ''
        : 'در File Manager پوشهٔ data را بسازید و مجوز 755 بدهید.');

// ۸.۵ مسیر دارایی‌ها — اگر نسبی باشد، جغد بدون ظاهر می‌آید
if (function_exists("javad_asset_base")) {
    $assetBase = javad_asset_base();
    $absOk = str_starts_with($assetBase, '/');
    $cssFile = JAVAD_ROOT . '/assets/javad.css';
    $cssOk = is_file($cssFile);
    add($checks, 'مسیر فایل‌های ظاهری (جغد)',
        $absOk && $cssOk ? 'ok' : 'bad',
        $absOk && $cssOk
            ? 'مطلق است و فایل‌ها سر جایشان هستند: ' . $assetBase
            : (!$absOk ? 'مسیر نسبی است — در صفحه‌های عمیق جغد بدون ظاهر می‌آید.'
                       : 'فایل javad.css پیدا نشد.'),
        $absOk && $cssOk ? ''
            : 'پوشهٔ javad-ai/assets را کامل آپلود کنید، یا در config.local.php '
              . "بنویسید: define('JAVAD_ASSET_BASE', '/javad-ai/assets');");
}

// ۹. فایل‌های حساس در مسیر عمومی
$leaks = [];
foreach ([
    dirname(__DIR__) . '/config.php' => 'config.php',
    dirname(__DIR__) . '/README.txt'  => 'README.txt',
] as $f => $name) {
    if (is_file($f)) { $leaks[] = $name; }
}
add($checks, 'فایل‌های حساس در مسیر عمومی', 'warn',
    'این فایل‌ها وجود دارند و فقط .htaccess جلوی دیدنشان را می‌گیرد.',
    'عادی است. مرحلهٔ ۶ راهنما با مرورگر بررسی می‌کند که واقعاً بسته باشند.');

$counts = ['ok' => 0, 'warn' => 0, 'bad' => 0];
foreach ($checks as $c) { $counts[$c['state']]++; }
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>بررسی خودکار امنیت — دستیار جواد</title>
<style>
  *{box-sizing:border-box}
  body{margin:0;background:#f7f5f1;color:#0e2233;font-family:Vazirmatn,Tahoma,sans-serif;font-size:15px;line-height:2}
  .w{max-width:820px;margin:0 auto;padding:26px 18px 70px}
  h1{font-size:22px;margin:0 0 6px}
  .lead{font-size:13.5px;color:#5f6b77;margin:0 0 22px}
  .summary{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:22px}
  .box{background:#fff;border:1px solid #e7e2d9;border-radius:14px;padding:14px;text-align:center}
  .box .n{font-size:26px;font-weight:700;line-height:1.2}
  .box .l{font-size:11.5px;color:#5f6b77}
  .g{color:#0f766e}.y{color:#b08d57}.r{color:#9c4a33}
  .item{background:#fff;border:1px solid #e7e2d9;border-radius:14px;padding:16px 18px;margin-bottom:11px;
        border-inline-start-width:5px;border-inline-start-style:solid}
  .item.ok{border-inline-start-color:#0f766e}
  .item.warn{border-inline-start-color:#b08d57}
  .item.bad{border-inline-start-color:#9c4a33}
  .top{display:flex;align-items:center;gap:9px;margin-bottom:5px}
  .dot{width:11px;height:11px;border-radius:50%;flex:0 0 auto}
  .ok .dot{background:#0f766e}.warn .dot{background:#b08d57}.bad .dot{background:#9c4a33}
  .t{font-weight:700;font-size:15px}
  .d{font-size:13.5px;color:#33465a;margin:0}
  .fix{margin-top:9px;padding:10px 12px;background:#fbf9f5;border:1px dashed #e7e2d9;border-radius:10px;
       font-size:13px;color:#6b5327}
  .fix b{display:block;margin-bottom:3px}
  .foot{margin-top:26px;padding-top:16px;border-top:1px solid #e7e2d9;font-size:12.5px;color:#5f6b77}
  code{direction:ltr;display:inline-block;background:#f1f5f9;padding:1px 6px;border-radius:6px;font-size:12px}
</style>
</head>
<body>
<div class="w">

<h1>بررسی خودکار امنیت</h1>
<p class="lead">
  این صفحه خودش همهٔ بررسی‌های ممکن را انجام داد. کاری لازم نیست بکنید —
  فقط نتیجه را بخوانید. هیچ چیزی تغییر نکرد.
</p>

<div class="summary">
  <div class="box"><div class="n g"><?= $counts['ok'] ?></div><div class="l">درست</div></div>
  <div class="box"><div class="n y"><?= $counts['warn'] ?></div><div class="l">نیاز به توجه</div></div>
  <div class="box"><div class="n r"><?= $counts['bad'] ?></div><div class="l">مشکل</div></div>
</div>

<?php foreach ($checks as $c): ?>
  <div class="item <?= js_h($c['state']) ?>">
    <div class="top"><span class="dot"></span><span class="t"><?= js_h($c['title']) ?></span></div>
    <p class="d"><?= js_h($c['detail']) ?></p>
    <?php if ($c['fix'] !== ''): ?>
      <div class="fix"><b>چه کاری انجام دهم؟</b><?= js_h($c['fix']) ?></div>
    <?php endif; ?>
  </div>
<?php endforeach; ?>

<div class="foot">
  <b>این نتیجه چه چیزی را ثابت نمی‌کند:</b>
  این صفحه فقط از داخل سرور نگاه می‌کند. اینکه یک آدرس از بیرون و با مرورگر
  باز می‌شود یا نه، فقط با مرحلهٔ ۶ راهنما (باز کردن آدرس‌ها در مرورگر)
  مشخص می‌شود. تا آن مرحله انجام نشود، نمی‌توان گفت امنیت استقرار تأیید شده است.
</div>

</div>
</body>
</html>
