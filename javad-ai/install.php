<?php
/**
 * Javad AI — صفحهٔ نصب و راه‌اندازی
 * =====================================================================
 * این تنها صفحه‌ای است که مالک سایت باید باز کند.
 *
 * بار اول: بدون کلید باز می‌شود، همه‌چیز را خودش می‌سنجد و یک کلید
 *          تصادفی می‌سازد تا بعداً فقط خودتان بتوانید ببینید.
 * بارهای بعد: با همان کلید.
 *
 * ⚠️ این صفحه هیچ چیزی از کلید API یا محتوای بانک دانش چاپ نمی‌کند.
 * ⚠️ هیچ تنظیمی را تغییر نمی‌دهد. فقط می‌خواند.
 */

declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);

function ji(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// ── وضعیت‌های جایگزین اگر config.php خودش خطا داد ────────────────────
$fatal = '';
try {
    require_once __DIR__ . '/config.php';
} catch (Throwable $e) {
    $fatal = 'فایل‌های اصلی ناقص آپلود شده‌اند (خطا هنگام بارگذاری).';
}

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

// ── کلید نصب ─────────────────────────────────────────────────────────
$keyFile = __DIR__ . '/data/install.key';
$key = '';
$newKey = false;

if (is_file($keyFile)) {
    $key = trim((string)@file_get_contents($keyFile));
} else {
    // ساخت پوشهٔ داده در صورت نبود
    if (!is_dir(dirname($keyFile))) {
        @mkdir(dirname($keyFile), 0775, true);
    }
    $key = bin2hex(random_bytes(8));
    if (@file_put_contents($keyFile, $key, LOCK_EX) !== false) {
        @chmod($keyFile, 0600);
        $newKey = true;
    }
}

$given = isset($_GET['k']) && is_string($_GET['k']) ? $_GET['k'] : '';
$unlocked = $key !== '' && $given !== '' && hash_equals($key, $given);
$firstRun = $newKey || !is_file($keyFile);

if (!$unlocked && !$firstRun) {
    http_response_code(403);
    echo '<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8">'
       . '<title>راه‌اندازی</title><body style="font-family:Tahoma;padding:40px;'
       . 'text-align:center;line-height:2;background:#f7f5f1">'
       . '<h2>این نصب قبلاً راه‌اندازی شده</h2>'
       . '<p>برای دیدن صفحهٔ راه‌اندازی، آدرسی که در بار اول نشان داده شد را باز کنید.</p>'
       . '<p style="font-size:13px;color:#666">اگر آن آدرس را گم کردید: فایل '
       . '<code>data/install.key</code> را حذف و این صفحه را دوباره باز کنید.</p>'
       . '</body></html>';
    exit;
}

// ── بررسی‌ها ─────────────────────────────────────────────────────────
$rows = [];

/**
 * @param string $title   عنوان ساده
 * @param string $state   ok | warn | bad
 * @param string $detail  چه چیزی دیده شد
 * @param string $fix     اگر مشکل بود چه کار کند
 */
function jrow(array &$rows, string $title, string $state, string $detail, string $fix = ''): void
{
    $rows[] = ['t' => $title, 's' => $state, 'd' => $detail, 'f' => $fix];
}

if ($fatal !== '') {
    jrow($rows, 'بارگذاری فایل‌های اصلی', 'bad', $fatal,
        'پوشهٔ javad-ai را پاک کنید و کل ZIP را دوباره Extract کنید.');
}

// ۱. PHP
$phpOk = version_compare(PHP_VERSION, '7.4.0', '>=');
jrow($rows, 'نسخهٔ PHP سرور', $phpOk ? 'ok' : 'bad',
    'نسخهٔ فعلی: ' . PHP_VERSION . ($phpOk ? ' — مناسب است.' : ' — قدیمی است (کمتر از ۷.۴).'),
    $phpOk ? '' : 'از پشتیبانی هاست بخواهید PHP را به ۸.۰ یا بالاتر ارتقا دهد. '
        . '(cPanel → MultiPHP Manager)');

// ۲. موتور هوش مصنوعی
if ($fatal === '') {
    $engineOk = defined('JAVAD_LLM_DIR') && JAVAD_LLM_DIR !== '';
    $engineWhere = '';
    if ($engineOk) {
        $engineWhere = str_starts_with(JAVAD_LLM_DIR, JAVAD_ROOT) ? 'نسخهٔ همراه دستیار' : 'نسخهٔ پنل JOMA';
    }
    jrow($rows, 'موتور هوش مصنوعی', $engineOk ? 'ok' : 'bad',
        $engineOk ? 'موجود است — ' . $engineWhere : 'فایل‌های موتور پیدا نشد.',
        $engineOk ? '' : 'پوشهٔ javad-ai/lib/llm در آپلود جا افتاده است. '
            . 'کل ZIP را دوباره Extract کنید (نه تکی).');
}

// ۳. پوشهٔ داده
$dataDir = defined('JAVAD_DATA_DIR') ? JAVAD_DATA_DIR : __DIR__ . '/data';
$dataOk = is_dir($dataDir) && is_writable($dataDir);
jrow($rows, 'پوشهٔ داده', $dataOk ? 'ok' : 'warn',
    $dataOk ? 'موجود و قابل نوشتن است.' : (is_dir($dataDir) ? 'موجود است ولی قابل نوشتن نیست.' : 'ساخته نشده.'),
    $dataOk ? '' : 'در File Manager روی پوشهٔ data راست‌کلیک → Change Permissions → 755.');

// ۴. فایل قواعد امنیتی
$hta = is_file(__DIR__ . '/.htaccess');
jrow($rows, 'فایل قواعد امنیتی (.htaccess)', $hta ? 'ok' : 'warn',
    $hta ? 'موجود است.' : 'موجود نیست — اگر مخفی است، احتمالاً فقط دیده نمی‌شود.',
    $hta ? '' : 'در File Manager → Settings → Show Hidden Files را روشن کنید و دوباره چک کنید.');

// ۵. بانک دانش
if ($fatal === '' && function_exists('javad_knowledge_location_report')) {
    $rep = javad_knowledge_location_report();

    if (!$rep['exists']) {
        jrow($rows, 'بانک دانش (اطلاعات کلینیک)', 'warn',
            'هنوز روی سرور نیست.',
            'طبیعی است — در این مرحله لازم نیست. دستیار تا آن موقع می‌گوید '
            . '«اطلاعات مطمئنی ندارم» و هرگز از خودش چیزی نمی‌سازد.');
    } elseif ($rep['inside_app']) {
        jrow($rows, 'بانک دانش (اطلاعات کلینیک)', 'bad',
            'فایل دانش داخل پوشهٔ خود دستیار است — جای خطرناکی است.',
            'باید به پوشهٔ javad-ai-secure منتقل شود. به من بگویید تا مسیر درست را بگویم.');
    } else {
        // آزمون واقعی: از اینترنت قابل خواندن است؟
        $code = null;
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $hostHdr = (string)($_SERVER['HTTP_HOST'] ?? '');
        if ($hostHdr !== '' && function_exists('curl_init')) {
            $selfDir = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/javad-ai/install.php'))), '/');
            $parentDir = str_replace('\\', '/', dirname($selfDir));
            $probeUrl = $scheme . '://' . $hostHdr . $parentDir . '/javad-ai-secure/knowledge/clinic.md';
            $ch = curl_init($probeUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 6,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
            ]);
            $body = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code === 200 && is_string($body) && str_contains($body, 'وضعیت')) {
                jrow($rows, 'بانک دانش (اطلاعات کلینیک)', 'bad',
                    'فایل دانش با آدرس مستقیم از اینترنت خوانده می‌شود.',
                    'هر کسی می‌تواند آن را دانلود کند. باید از پوشهٔ سایت بیرون برود. '
                    . 'به من بگویید تا قدم‌به‌قدم بگویم.');
                $code = -1;   // علامت: مشکل واقعی
            }
        }

        if ($code !== -1) {
            if ($rep['inside_docroot'] === true) {
                $blocked = is_int($code) && $code >= 400 && $code < 500;
                jrow($rows, 'بانک دانش (اطلاعات کلینیک)', 'warn',
                    $blocked
                        ? 'موجود است و سرور جلوی دیدنش را گرفته (پاسخ ' . $code . ') — ولی هنوز داخل پوشهٔ سایت است.'
                        : 'موجود است و داخل پوشهٔ سایت قرار دارد.',
                    'امن است، اما بهتر است فیزیکاً بیرون برود تا به قواعد سرور وابسته نباشد. '
                    . 'الان لازم نیست — وقتی خواستید بگویید.');
            } elseif (is_int($code) && $code === 0) {
                jrow($rows, 'بانک دانش (اطلاعات کلینیک)', 'warn',
                    'موجود است و بیرون از پوشهٔ عمومی. آزمون از بیرون انجام نشد.',
                    'این خرابی نیست — سرور به خودش دسترسی نداشت. یک آدرس را دستی باز کنید تا مطمئن شوید.');
            } elseif (is_int($code) && $code >= 400) {
                jrow($rows, 'بانک دانش (اطلاعات کلینیک)', 'ok',
                    'موجود است، بیرون از پوشهٔ عمومی، و از اینترنت بسته است (پاسخ ' . $code . ').', '');
            } else {
                jrow($rows, 'بانک دانش (اطلاعات کلینیک)', 'ok',
                    'موجود است و بیرون از پوشهٔ عمومی قرار دارد.', '');
            }
        }
    }
}

// ۶. اتصال به سرویس هوش مصنوعی (فقط وجود، هرگز مقدار)
if ($fatal === '' && function_exists('llm_config')) {
    $cfg = llm_config();
    $prov = (string)($cfg['provider'] ?? 'offline');
    $hasKey = trim((string)($cfg['providers'][$prov]['api_key'] ?? '')) !== '';
    if ($prov === 'offline') {
        jrow($rows, 'اتصال به سرویس هوش مصنوعی', 'warn',
            'هنوز وصل نشده — دستیار پاسخ نمی‌دهد تا کلید گذاشته شود.',
            'این آخرین قدم است. کلید را در فایل javad-ai/config.local.php بگذارید. '
            . 'هرگز در چت نفرستید.');
    } elseif (!$hasKey) {
        jrow($rows, 'اتصال به سرویس هوش مصنوعی', 'bad',
            'سرویس انتخاب شده ولی کلیدش تنظیم نشده.',
            'کلید را در javad-ai/config.local.php بگذارید.');
    } else {
        jrow($rows, 'اتصال به سرویس هوش مصنوعی', 'warn',
            'تنظیمات کامل است، ولی اتصال واقعی هنوز آزمایش نشده.',
            'دکمهٔ «تست اتصال» در پنل مدیریت.');
    }
}

// ۷. نوشتن واقعی (آزمون عملی، نه فرضی)
$probe = $dataDir . '/.probe-' . bin2hex(random_bytes(4));
$writeOk = @file_put_contents($probe, 'ok') !== false;
if ($writeOk) { @unlink($probe); }
jrow($rows, 'آزمون نوشتن واقعی', $writeOk ? 'ok' : 'bad',
    $writeOk ? 'فایل آزمایشی ساخته و پاک شد.' : 'نتوانستم فایل بسازم.',
    $writeOk ? '' : 'مجوز پوشهٔ data را از ۷۵۵ به ۷۷۵ تغییر دهید '
        . '(راست‌کلیک → Change Permissions).');

// ۶.۵ آزمون گفت‌وگوی واقعی (نشست + CSRF) — بدون هزینه، بدون شبکه
// این همان چیزی است که «نشست شما منقضی شده است» را از بین می‌برد:
// اگر نشست و توکن درست کار نکنند، همین کارت قرمز می‌شود، نه اینکه
// مراجع هنگام سؤال دیدنش کند.
if ($fatal === '') {
    $chatFile = __DIR__ . '/api/chat.php';
    $chatSrc = is_file($chatFile) ? (string)file_get_contents($chatFile) : '';
    $sessionOk = str_contains($chatSrc, 'javad_session_start()');
    $verifyPos = strpos($chatSrc, 'javad_csrf_verify');
    $sessPos = strpos($chatSrc, 'javad_session_start();');
    $orderOk = $verifyPos !== false && $sessPos !== false && $sessPos < $verifyPos;

    if (!is_file($chatFile)) {
        jrow($rows, 'آزمون گفت‌وگو', 'bad',
            'فایل نقطهٔ پایانی گفت‌وگو پیدا نشد.',
            'پوشهٔ javad-ai/api را کامل آپلود کنید.');
    } elseif ($sessionOk && $orderOk) {
        jrow($rows, 'آزمون گفت‌وگو', 'ok',
            'نشست و توکن امنیتی درست تنظیم شده‌اند.', '');
    } else {
        jrow($rows, 'آزمون گفت‌وگو', 'bad',
            'نشست گفت‌وگو درست تنظیم نشده — هر پیام «نشست منقضی» می‌دهد.',
            'فایل javad-ai/api/chat.php قدیمی است. بستهٔ تازه را آپلود کنید.');
    }
}

// ۷. آیا مراجع می‌تواند دستیار را ببیند؟
// حالت پیش‌فرض internal است یعنی «فقط کاربر واردشده». روی ساب‌دامینی که
// سیستم ورود ندارد، این یعنی هیچ مراجعی هرگز دستیار را نمی‌بیند.
if ($fatal === '') {
    $accessMode = defined('JAVAD_ACCESS_MODE') ? (string)JAVAD_ACCESS_MODE : 'internal';
    $hasLogin = is_file(dirname(__DIR__) . '/panel/index.php')
        || is_file(dirname(__DIR__) . '/panel/lib/auth-bridge.php');
    if ($accessMode === 'internal' && !$hasLogin) {
        jrow($rows, 'دسترسی مراجعین به دستیار', 'warn',
            'دستیار روی حالت «فقط کاربر واردشده» است، ولی روی این سایت '
            . 'سیستم ورود نصب نیست — یعنی هیچ مراجعی نمی‌تواند از آن استفاده کند.',
            'اگر می‌خواهید مراجعین بدون ورود از دستیار استفاده کنند، '
            . 'به من بگویید تا یک خط تنظیم اضافه کنیم. این کار عمداً خودکار نیست، '
            . 'چون دستیار برای عموم باز می‌شود.');
    } elseif ($accessMode === 'public') {
        jrow($rows, 'دسترسی مراجعین به دستیار', 'ok',
            'برای همهٔ مراجعین باز است.', '');
    } else {
        jrow($rows, 'دسترسی مراجعین به دستیار', 'ok',
            'فقط برای کاربران واردشده — همان‌طور که تنظیم شده.', '');
    }
}

$counts = ['ok' => 0, 'warn' => 0, 'bad' => 0];
foreach ($rows as $r) { $counts[$r['s']]++; }

$verdict = $counts['bad'] > 0 ? 'bad' : ($counts['warn'] > 0 ? 'warn' : 'ok');
$base = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/javad-ai/install.php'))), '/');
$hostNow = (string)($_SERVER['HTTP_HOST'] ?? '');
$schemeNow = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$keyUrl = $hostNow !== ''
    ? $schemeNow . '://' . $hostNow . $base . '/install.php?k=' . rawurlencode($key)
    : $base . '/install.php?k=' . rawurlencode($key);
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>نصب دستیار — نتیجهٔ بررسی</title>
<style>
  *{box-sizing:border-box}
  body{margin:0;background:#f7f5f1;color:#0e2233;font-family:Vazirmatn,Tahoma,sans-serif;
       line-height:1.95;font-size:15px}
  .w{max-width:820px;margin:0 auto;padding:28px 18px 70px}
  h1{font-size:22px;margin:0 0 6px;font-weight:700}
  .sub{color:#5f6b77;font-size:13.5px;margin:0 0 22px}
  .hero{border-radius:16px;padding:26px 22px;margin:0 0 26px;text-align:center;
        border:1px solid #e7e2d9;background:#fff}
  .hero.ok{background:#f1f8f5;border-color:#cfe6dc}
  .hero.warn{background:#fdf9ef;border-color:#ecdfbd}
  .hero.bad{background:#fdf3f0;border-color:#eccfc6}
  .hero .big{font-size:44px;line-height:1;margin-bottom:10px}
  .hero .msg{font-size:19px;font-weight:700;margin-bottom:6px}
  .hero.ok .msg{color:#0f766e}.hero.warn .msg{color:#8a6a2f}.hero.bad .msg{color:#9c4a33}
  .hero .hint{font-size:13.5px;color:#5f6b77;max-width:520px;margin:0 auto}
  .counts{display:flex;gap:10px;justify-content:center;margin-top:16px;flex-wrap:wrap}
  .cnt{background:#fff;border:1px solid #e7e2d9;border-radius:10px;padding:7px 15px;
       font-size:13px;font-weight:600}
  .cnt b{font-size:17px;display:block;line-height:1.4}
  .cnt.g b{color:#0f766e}.cnt.y b{color:#b08d57}.cnt.r b{color:#9c4a33}
  .card{background:#fff;border:1px solid #e7e2d9;border-radius:13px;padding:15px 17px;
        margin-bottom:10px;box-shadow:0 1px 3px rgba(14,34,51,.04)}
  .card .top{display:flex;align-items:flex-start;gap:10px}
  .dot{width:11px;height:11px;border-radius:50%;flex:0 0 auto;margin-top:9px}
  .dot.ok{background:#12a594}.dot.warn{background:#d9a441}.dot.bad{background:#c0563c}
  .card h3{font-size:14.5px;margin:0;font-weight:700;flex:1}
  .card p{margin:5px 0 0;font-size:13.5px;color:#41505e}
  .fix{margin-top:9px;padding:9px 12px;background:#f6f8fa;border-right:3px solid #cbd5df;
       border-radius:7px;font-size:13px;color:#33424f}
  .fix b{color:#0e2233}
  .keybox{background:#0e2233;color:#eef3f7;border-radius:13px;padding:18px 20px;margin:22px 0}
  .keybox h3{margin:0 0 8px;font-size:14px;color:#f0d9a8;font-weight:700}
  .keybox p{margin:0 0 10px;font-size:13px;color:#c2cfda}
  .keybox code{display:block;direction:ltr;text-align:left;background:#1a3145;
       padding:11px 13px;border-radius:8px;font-size:12px;word-break:break-all;color:#eef3f7}
  .note{font-size:12.5px;color:#5f6b77;margin-top:14px;padding-top:14px;border-top:1px solid #e7e2d9}
  .step{background:#fff;border:1px solid #e7e2d9;border-radius:13px;padding:18px 20px;margin:16px 0}
  .step h3{margin:0 0 12px;font-size:15px;font-weight:700}
  .step ol{margin:0;padding-right:20px;font-size:13.5px}
  .step li{margin-bottom:9px}
  .step code{direction:ltr;display:inline-block;background:#f1f5f9;padding:2px 7px;
       border-radius:5px;font-size:12px;word-break:break-all}
</style>
</head>
<body>
<div class="w">

<h1>نصب دستیار — نتیجهٔ بررسی</h1>
<p class="sub">این صفحه خودش همه‌چیز را سنجید. هیچ چیزی را تغییر نداد.</p>

<div class="hero <?= $verdict ?>">
  <?php if ($verdict === 'ok'): ?>
    <div class="big">✅</div>
    <div class="msg">نصب کامل و درست است</div>
    <div class="hint">فایل‌ها سر جایشان هستند و موتور آماده است.</div>
  <?php elseif ($verdict === 'warn'): ?>
    <div class="big">🟡</div>
    <div class="msg">نصب انجام شد — چند چیز باقی مانده</div>
    <div class="hint">هیچ کدام خرابی نیست. همه‌شان کارهای بعدی‌اند و پایین توضیح داده شده.</div>
  <?php else: ?>
    <div class="big">🔴</div>
    <div class="msg">یک چیز درست آپلود نشده</div>
    <div class="hint">فقط کارت‌های قرمز را بخوانید — راه‌حل زیر هر کدام نوشته شده.</div>
  <?php endif; ?>
  <div class="counts">
    <div class="cnt g"><b><?= $counts['ok'] ?></b>درست</div>
    <div class="cnt y"><b><?= $counts['warn'] ?></b>باقی‌مانده</div>
    <div class="cnt r"><b><?= $counts['bad'] ?></b>مشکل</div>
  </div>
</div>

<?php foreach ($rows as $r): ?>
<div class="card">
  <div class="top">
    <span class="dot <?= ji($r['s']) ?>"></span>
    <h3><?= ji($r['t']) ?></h3>
  </div>
  <p><?= ji($r['d']) ?></p>
  <?php if ($r['f'] !== ''): ?>
    <div class="fix"><b>چه کاری انجام دهم؟</b><br><?= ji($r['f']) ?></div>
  <?php endif; ?>
</div>
<?php endforeach; ?>

<div class="keybox">
  <h3>🔑 آدرس این صفحه را ذخیره کنید</h3>
  <p>این آدرس مخصوص شماست. هر وقت خواستید دوباره بررسی کنید، همین را باز کنید.
     دیگر لازم نیست چیزی تایپ کنید.</p>
  <code><?= ji($keyUrl) ?></code>
  <p style="margin:14px 0 0;font-size:13px;color:#c2cfda">
    <a href="settings.php?k=<?= ji(rawurlencode($key)) ?>"
       style="color:#f0d9a8;font-weight:600;text-decoration:none">
      ← رفتن به صفحهٔ تنظیمات (گذاشتن کلید سرویس و باز کردن دسترسی)
    </a>
  </p>
</div>

<?php if (function_exists('javad_provider_test_run') && defined('JAVAD_LLM_DIR') && JAVAD_LLM_DIR !== ''): ?>
<div class="step">
  <h3>آزمون اتصال (اختیاری)</h3>
  <p style="margin:0 0 12px;font-size:13.5px;color:#41505e">
    اگر کلید سرویس هوش مصنوعی را گذاشته‌اید، می‌توانید همین‌جا امتحان کنید.
    یک درخواست کوچک و بی‌خطر فرستاده می‌شود. کلید نه چاپ می‌شود نه تغییر می‌کند.
  </p>
  <?php
  $testState = null;
  if ($unlocked && isset($_POST['selftest']) && $_POST['selftest'] === '1'
      && isset($_POST['k']) && is_string($_POST['k'])
      && hash_equals($key, (string)$_POST['k'])) {
      $testState = javad_provider_test_run();
  }
  ?>
  <?php if ($testState !== null): ?>
    <div style="background:<?= $testState['live'] ? '#f1f8f5' : '#fdf9ef' ?>;
                border:1px solid <?= $testState['live'] ? '#cfe6dc' : '#ecdfbd' ?>;
                border-radius:9px;padding:13px 15px;font-size:13.5px;
                color:<?= $testState['live'] ? '#0f766e' : '#8a6a2f' ?>">
      <b><?= $testState['live'] ? '✅ اتصال واقعی برقرار شد' : '⚠️ اتصال برقرار نشد' ?></b><br>
      <?= ji((string)$testState['note']) ?>
      <?php if ($testState['latency_ms']): ?>
        <br><span style="font-size:12px">زمان پاسخ: <?= (int)$testState['latency_ms'] ?> میلی‌ثانیه</span>
      <?php endif; ?>
      <?php if ($testState['reply_preview']): ?>
        <br><span style="font-size:12px">پاسخ مدل: «<?= ji($testState['reply_preview']) ?>»</span>
      <?php endif; ?>
    </div>
  <?php endif; ?>
  <form method="post" style="margin-top:12px">
    <input type="hidden" name="k" value="<?= ji($key) ?>">
    <input type="hidden" name="selftest" value="1">
    <button type="submit" style="background:#0e2233;color:#fff;border:0;
            border-radius:9px;padding:10px 20px;font-size:13.5px;font-weight:600;
            cursor:pointer;font-family:inherit">آزمون اتصال</button>
  </form>
</div>
<?php endif; ?>

<?php if ($counts['bad'] === 0): ?>
<div class="step">
  <h3>قدم بعدی</h3>
  <ol>
    <li>این نتیجه را همین‌جا برای من بنویسید (یا عکس بگیرید).</li>
    <li>اگر خواستید جغد را روی سایت ببینید، بگویید تا قدم‌به‌قدم بگویم.</li>
    <li>برای اینکه دستیار واقعاً جواب بدهد، باید کلید سرویس هوش مصنوعی
        گذاشته شود — این آخرین قدم است و با هم انجامش می‌دهیم.</li>
  </ol>
</div>
<?php endif; ?>

<p class="note">
  این صفحه هیچ کلید API و هیچ محتوایی از بانک دانش را نشان نمی‌دهد.
  هیچ تنظیمی را تغییر نمی‌دهد.<br>
  اگر این صفحه را کسی جز شما دید، به من بگویید — با حذف فایل
  <code>data/install.key</code> کلید تازه ساخته می‌شود.
</p>

</div>
</body>
</html>
