<?php
/**
 * JOMA Studio — آزمون دودی (Smoke Test)
 * ---------------------------------------------------------------------
 * اجرا:  php tests/run.php
 *         یا با php-wasm:  node tools/php-wasm-driver.mjs tests/run.php
 *
 * این آزمون همه صفحات و قابلیت‌ها را در یک پروسه اجرا می‌کند، داده‌ها را در
 * پوشه موقت می‌سازد و در پایان پاک می‌کند. به هیچ سایت زنده‌ای وصل نمی‌شود.
 */

declare(strict_types=1);

define('JOMA_TEST_MODE', true);
ob_start(); // همه خروجی آزمون بافر می‌شود تا هدرها دست‌نخورده بمانند

$root = dirname(__DIR__);
$dataDir = sys_get_temp_dir() . '/joma-test-' . bin2hex(random_bytes(4));
@mkdir($dataDir, 0775, true);
putenv('JOMA_DATA_DIR=' . $dataDir);

// پوشه نشست قابل نوشتن (محیط‌های قفل‌شده مثل WASM)
$sessDir = $dataDir . '/sessions';
@mkdir($sessDir, 0775, true);
session_save_path($sessDir);
ini_set('session.use_cookies', '0');
ini_set('session.cache_limiter', '');
session_id('jomatest' . substr(bin2hex(random_bytes(6)), 0, 8));
@session_start();

// پیش‌نیاز: محیط وب شبیه‌سازی شود
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTPS'] = '';

require_once $root . '/lib/helpers.php';
require_once $root . '/lib/store.php';
require_once $root . '/lib/auth.php';
require_once $root . '/lib/ai.php';
require_once $root . '/lib/image.php';
require_once $root . '/lib/seo.php';

$passes = 0;
$fails = 0;
$failList = [];

function check(string $label, bool $ok, string $detail = ''): void
{
    global $passes, $fails, $failList;
    if ($ok) {
        $passes++;
        echo "  \033[32m✓\033[0m {$label}\n";
    } else {
        $fails++;
        $failList[] = $label . ($detail !== '' ? " — {$detail}" : '');
        echo "  \033[31m✗\033[0m {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

/**
 * اجرای یک صفحه از پنل. خروجی: ['out'=>html, 'stop'=>bool, 'msg'=>string, 'error'=>string]
 */
function run_page(string $script, array $get = [], array $post = []): array
{
    global $root;
    $_GET = $get;
    $_GET['p'] = $get['p'] ?? '';
    $_POST = $post;
    $_REQUEST = array_merge($get, $post);
    $_GET['__t'] = '1';
    unset($GLOBALS['__joma_stop']);
    $_SERVER['REQUEST_METHOD'] = $post ? 'POST' : 'GET';
    $level = ob_get_level();
    ob_start();
    $error = '';
    try {
        require $root . '/' . ltrim($script, '/');
    } catch (JomaStopSignal $e) {
        // توقف عادی صفحه
    } catch (Throwable $e) {
        $error = get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine();
    }
    while (ob_get_level() > $level) {
        $out = (string)ob_get_clean();
    }
    $out = $out ?? '';
    if (preg_match('/(Fatal error|Parse error|Deprecated:|Warning:|Notice:)/', $out, $m)) {
        $error = $error !== '' ? $error : $m[1] . ' در خروجی HTML';
    }
    $stop = $GLOBALS['__joma_stop'] ?? null;
    return [
        'out' => $out,
        'stop' => $stop !== null,
        'msg' => (string)($stop['message'] ?? ''),
        'location' => (string)($stop['location'] ?? ''),
        'error' => $error,
    ];
}

/** دنبال‌کردن هدایت داخلی و برگرداندن صفحه نهایی */
function follow(array $r, int $depth = 0): array
{
    if ($depth > 3 || !$r['stop'] || $r['location'] === '') {
        return $r;
    }
    $parts = parse_url($r['location']);
    parse_str((string)($parts['query'] ?? ''), $params);
    $path = ltrim((string)($parts['path'] ?? 'index.php'), '/');
    if ($path === '') {
        $path = 'index.php';
    }
    $next = run_page($path, $params);
    $next['redirected'] = true;
    return follow($next, $depth + 1);
}

function csrf_from(string $html): string
{
    return preg_match('/name="_csrf" value="([a-f0-9]+)"/', $html, $m) ? $m[1] : '';
}

$GLOBALS['__report'] = '';
echo "== آزمون دودی استودیوی جوما ==\n";
echo "پوشه داده موقت: {$dataDir}\n\n";

/* ---------- ۱) نصب ---------- */
echo "۱) نصب و ساخت حساب مدیر\n";
$r = run_page('install.php');
check('صفحه نصب بارگذاری می‌شود', $r['error'] === '', $r['error']);
check('فرم نصب توکن CSRF دارد', str_contains($r['out'], 'name="_csrf"'));
$csrf = csrf_from($r['out']);
check('توکن CSRF استخراج شد', $csrf !== '');

$r = run_page('install.php', [], ['_csrf' => 'bad-token', 'username' => 'admin', 'password' => 'TestPass123', 'confirm' => 'TestPass123']);
check('CSRF نامعتبر رد می‌شود', $r['msg'] !== '' || str_contains($r['out'], 'نشست'), $r['msg']);

$r = run_page('install.php', [], ['_csrf' => $csrf, 'username' => 'admin', 'password' => 'short', 'confirm' => 'short']);
check('رمز کوتاه رد می‌شود', str_contains($r['out'], 'حداقل ۸ کاراکتر'));

$r = run_page('install.php', [], ['_csrf' => $csrf, 'username' => 'admin', 'password' => 'TestPass123', 'confirm' => 'TestPass123']);
check('حساب مدیر ساخته شد', str_contains($r['out'], 'حساب مدیر ساخته شد'), $r['error']);
check('پرونده auth.json ساخته شد', is_file($dataDir . '/settings/auth.json'));
check('برندهای پایه کپی شدند', is_file($dataDir . '/brands/brand-joma.json') && is_file($dataDir . '/brands/brand-mirbolouki.json'));
$authRaw = (string)@file_get_contents($dataDir . '/settings/auth.json');
$auth = json_decode($authRaw, true);
check('رمز به‌صورت هش ذخیره شد', is_array($auth) && str_starts_with((string)$auth['password_hash'], '$2y$'));
check('رمز ساده در فایل نیست', !str_contains($authRaw, 'TestPass123'));

/* ---------- ۲) ورود ---------- */
echo "\n۲) ورود و نشست\n";
$r = run_page('index.php', ['p' => 'login']);
check('صفحه ورود باز می‌شود', $r['error'] === '' && str_contains($r['out'], 'ورود'), $r['error']);
$csrf = csrf_from($r['out']);

$r = run_page('index.php', ['p' => 'login'], ['_csrf' => $csrf, 'username' => 'admin', 'password' => 'WrongPass1']);
check('رمز نادرست رد می‌شود', str_contains($r['out'], 'نادرست'));
$r = run_page('index.php', ['p' => 'login'], ['_csrf' => $csrf, 'username' => 'admin', 'password' => 'TestPass123']);
check('ورود با رمز صحیح هدایت شد', $r['stop'] === true, $r['error']);
check('نشست مدیر فعال است', auth_logged_in());

$r = run_page('index.php', ['p' => 'dashboard']);
check('داشبورد بدون برند، صفحه انتخاب برند نشان می‌دهد', $r['error'] === '' && str_contains($r['out'], 'انتخاب برند فعال'), $r['error']);
check('هیچ برندی خودکار فعال نشده است', empty($_SESSION['brand_id']));
$csrf = csrf_from($r['out']);
check('توکن CSRF پنل موجود است', $csrf !== '');

// برند فعال باید صریح توسط مدیر انتخاب شود (بدون انتخاب خودکار)
$r = follow(run_page('index.php', ['p' => 'brands'], ['_csrf' => $csrf, 'action' => 'switch_brand', 'brand_id' => 'brand-joma', 'back' => 'index.php']));
check('انتخاب صریح برند فعال کار می‌کند', $r['error'] === '' && str_contains($r['out'], 'Business DNA'), $r['error']);
check('برند فعال در نشست ثبت شد', ($_SESSION['brand_id'] ?? '') === 'brand-joma');

/* ---------- ۳) همه صفحات ---------- */
echo "\n۳) صفحات پنل\n";
foreach ([
    'dashboard' => 'داشبورد',
    'brands' => 'Business DNA',
    'campaigns' => 'موتور تولید کمپین',
    'content' => 'تولید محتوای هوشمند',
    'images' => 'استودیوی تصویر',
    'seo' => 'سئوی محتوای سایت',
    'brandbook' => 'کتاب برند',
    'settings' => 'وضعیت قابلیت‌ها',
] as $page => $needle) {
    $r = run_page('index.php', ['p' => $page]);
    check("صفحه {$page}", $r['error'] === '' && str_contains($r['out'], $needle), $r['error'] ?: 'متن مورد انتظار نبود');
}

/* ---------- ۴) تولید محتوا ---------- */
echo "\n۴) موتور تولید محتوا (محلی)\n";
$r = follow(run_page('index.php', ['p' => 'content'], [
    '_csrf' => $csrf, 'action' => 'generate', 'channel' => 'instagram_caption',
    'goal' => 'آگاهی از برند', 'topic' => 'عادت‌سازی خواب', 'audience' => 'بزرگسالان',
]));
check('کپشن تولید شد', $r['error'] === '' && str_contains($r['out'], 'عادت‌سازی خواب'), $r['error']);
check('هشتگ تولید شد', str_contains($r['out'], '#'));
$files = glob($dataDir . '/content/*.json') ?: [];
check('محتوا ذخیره شد', count($files) === 1, 'تعداد: ' . count($files));
$saved = $files ? json_decode((string)file_get_contents($files[0]), true) : [];
check('وضعیت پیش‌فرض «پیش‌نویس» است', ($saved['status'] ?? '') === 'draft');
check('برند به محتوا متصل است', ($saved['brand_id'] ?? '') === 'brand-joma');
check('موتور محلی ثبت شد', ($saved['provider'] ?? '') === 'offline');
check('محتوا منتشر نشده', ($saved['status'] ?? '') !== 'published');

/* چهار کانال */
foreach (['ads', 'reel', 'website'] as $ch) {
    $r = follow(run_page('index.php', ['p' => 'content'], [
        '_csrf' => $csrf, 'action' => 'generate', 'channel' => $ch,
        'goal' => 'اعتمادسازی علمی', 'topic' => 'طرحواره رهاشدگی', 'audience' => 'بزرگسالان',
    ]));
    check("کانال {$ch} تولید شد", is_file(glob($dataDir . '/content/*.json')[0] ?? '') && $r['error'] === '', $r['error']);
}
check('چهار محتوا ذخیره شد', count(glob($dataDir . '/content/*.json') ?: []) === 4);

/* ---------- ۵) فیلتر ایمنی ---------- */
echo "\n۵) فیلتر ایمنی و صحت علمی\n";
$r = follow(run_page('index.php', ['p' => 'content'], [
    '_csrf' => $csrf, 'action' => 'generate', 'channel' => 'website',
    'goal' => 'فروش', 'topic' => 'درمان قطعی اضطراب با ۹۷٪ موفقیت', 'audience' => 'عموم',
]));
check('محتوای پرخطر تولید و پالایش شد', $r['error'] === '', $r['error']);
$filesAll = glob($dataDir . '/content/*.json') ?: [];
$newest = [];
foreach ($filesAll as $f) {
    $tmp = json_decode((string)file_get_contents($f), true);
    if (!empty($tmp['warnings'])) {
        $newest = $tmp;
    }
}
check('ادعای «درمان قطعی» حذف شد', !str_contains((string)($newest['text'] ?? ''), 'درمان قطعی'));
check('درصد بی‌منبع حذف شد', !str_contains((string)($newest['text'] ?? ''), '۹۷٪'));
check('گزارش هشدار ثبت شد', !empty($newest['warnings']));
$textsOnly = '';
foreach ($filesAll as $f) {
    $row = json_decode((string)file_get_contents($f), true);
    $textsOnly .= (string)($row['text'] ?? '') . (string)($row['title'] ?? '');
}
check('هیچ متن منتشرشدنی ادعای درمان قطعی ندارد', !str_contains($textsOnly, 'درمان قطعی'));

/* ---------- ۶) کمپین ---------- */
echo "\n۶) کمپین\n";
$r = follow(run_page('index.php', ['p' => 'campaigns'], [
    '_csrf' => $csrf, 'action' => 'build', 'topic' => 'پکیج تمرینی', 'goal' => 'فروش اشتراک', 'audience' => 'کاربران آزمون',
]));
check('کمپین ساخته شد', $r['error'] === '' && str_contains($r['out'], 'تقویم هفت‌روزه'), $r['error']);
check('فایل کمپین ذخیره شد', count(glob($dataDir . '/campaigns/*.json') ?: []) === 1);
$campFile = glob($dataDir . '/campaigns/*.json')[0] ?? '';
$camp = $campFile ? json_decode((string)file_get_contents($campFile), true) : [];
check('کمپین تقویم دارد', count((array)($camp['meta']['calendar'] ?? [])) === 7);
check('کمپین شاخص سنجش دارد', count((array)($camp['meta']['kpis'] ?? [])) >= 3);

/* ---------- ۷) استودیوی تصویر ---------- */
echo "\n۷) استودیوی تصویر (SVG)\n";
foreach (['post' => [1080, 1080], 'story' => [1080, 1920], 'banner' => [1200, 630], 'article' => [1200, 800]] as $fmt => [$w, $h]) {
    $r = follow(run_page('index.php', ['p' => 'images'], [
        '_csrf' => $csrf, 'action' => 'render', 'headline' => 'امروز فقط یک کار', 'kicker' => 'جوما',
        'body' => 'ساختار بدون سرزنش', 'cta' => 'شروع کن', 'format' => $fmt,
    ]));
    $ok = $r['error'] === '' && str_contains($r['out'], '<svg') && str_contains($r['out'], 'width="' . $w . '"');
    check("قالب {$fmt} ({$w}×{$h})", $ok, $r['error']);
}
$svgs = glob($dataDir . '/exports/*.svg') ?: [];
check('فایل‌های SVG ذخیره شدند', count($svgs) === 4, 'تعداد: ' . count($svgs));
$svg = $svgs ? (string)file_get_contents($svgs[0]) : '';
check('SVG بسته شده است', str_contains($svg, '</svg>'));
check('رنگ برند در SVG هست', (bool)preg_match('/#(0d9488|14b8a6|f59e0b)/i', $svg));
check('متن فارسی در SVG هست', str_contains($svg, 'امروز') || str_contains($svg, 'شروع'));
check('SVG اسکریپت ندارد', !str_contains(strtolower($svg), '<script'));
check('SVG هویت برند دیگر را به ارث نمی‌برد', str_contains($svg, 'جوما'));

/* ---------- ۸) سئو ---------- */
echo "\n۸) تحلیل سئو\n";
$html = '<!doctype html><html lang="fa"><head><title>تست</title></head><body>'
    . '<h1>عنوان اصلی صفحه</h1><h2>بخش اول</h2>'
    . '<p>' . str_repeat('طرحواره یک الگوی تکرارشونده است. ', 60) . '</p>'
    . '<img src="/images/a.jpg"><img src="/images/b.jpg" alt="توضیح">'
    . '<a href="/x">لینک</a></body></html>';
$r = follow(run_page('index.php', ['p' => 'seo'], [
    '_csrf' => $csrf, 'action' => 'analyze', 'keyword' => 'طرحواره', 'html' => $html, 'url' => '',
]));
check('تحلیل سئو انجام شد', $r['error'] === '' && str_contains($r['out'], 'نمره'), $r['error']);
$seoFiles = glob($dataDir . '/seo/*.json') ?: [];
check('تحلیل ذخیره شد', count($seoFiles) === 1);
$seo = $seoFiles ? json_decode((string)file_get_contents($seoFiles[0]), true) : [];
check('تصویر بدون ALT شناسایی شد', (int)($seo['result']['images_missing_alt'] ?? 0) === 1);
check('تراکم کلمه کلیدی محاسبه شد', ($seo['result']['keyword_density'] ?? 0) > 0);
check('توضیح متا پیشنهاد شد', ($seo['result']['description_suggested'] ?? '') !== '');

$r = run_page('index.php', ['p' => 'seo'], ['_csrf' => $csrf, 'action' => 'analyze', 'keyword' => 'x', 'html' => '', 'url' => 'https://example.com']);
check('دامنه غیرمجاز رد شد', $r['msg'] !== '' || str_contains($r['out'], 'مجاز'), $r['msg']);

/* ---------- ۹) کتاب برند و خروجی ---------- */
echo "\n۹) کتاب برند و خروجی‌ها\n";
$r = run_page('index.php', ['p' => 'brandbook']);
check('کتاب برند رندر شد', $r['error'] === '' && str_contains($r['out'], 'کامل‌بودن هویت برند'), $r['error']);
check('کتاب برند نمونه بنر دارد', str_contains($r['out'], '<svg'));

$r = run_page('index.php', ['p' => 'export', 'kind' => 'brandbook', 'id' => 'brand-joma']);
check('دانلود Markdown کتاب برند', $r['error'] === '' && str_contains($r['out'], '# کتاب برند'), $r['error']);
unset($GLOBALS['__download_done']);
$r = run_page('index.php', ['p' => 'export', 'kind' => 'brandbook_html', 'id' => 'brand-joma']);
check('نسخه چاپی کتاب برند', $r['error'] === '' && str_contains($r['out'], '<!DOCTYPE html>'), $r['error']);
unset($GLOBALS['__download_done']);
$r = run_page('index.php', ['p' => 'export', 'kind' => 'image', 'id' => basename($svgs[0] ?? 'x', '.svg')]);
check('دانلود SVG از سرور', $r['error'] === '' && str_contains($r['out'], '<svg'), $r['error']);

/* ---------- ۱۰) امنیت ---------- */
echo "\n۱۰) امنیت\n";
$r = run_page('index.php', ['p' => 'export', 'kind' => 'image', 'id' => '../../config']);
check('پیمایش مسیر در شناسه رد شد', !str_contains($r['out'], 'DB_PASS') && !str_contains($r['out'], 'JOMA_AI_API_KEY'));
$r = run_page('index.php', ['p' => 'export', 'kind' => 'image', 'id' => '..%2f..%2fconfig']);
check('پیمایش مسیر کدگذاری‌شده رد شد', !str_contains($r['out'], 'DB_PASS'));
$r = follow(run_page('index.php', ['p' => 'unknown']));
check('صفحه ناشناخته به داشبورد می‌رود', $r['error'] === '' && str_contains($r['out'], 'داشبورد'), $r['error']);
$beforeCount = count(glob($dataDir . '/content/*.json') ?: []);
$r = run_page('index.php', ['p' => 'content'], ['action' => 'generate', 'topic' => 'بدون توکن']);
check('POST بدون CSRF رد شد', $r['msg'] !== '' || str_contains($r['out'], 'نشست'), $r['msg']);
check('بدون CSRF هیچ محتوایی ساخته نشد', count(glob($dataDir . '/content/*.json') ?: []) === $beforeCount);

/* ---------- ۱۱) پشتیبان و بازگردانی ---------- */
echo "\n۱۱) پشتیبان و بازگردانی\n";
$brandFile = $dataDir . '/brands/brand-joma.json';
$before = json_decode((string)file_get_contents($brandFile), true);
$r = follow(run_page('index.php', ['p' => 'brands', 'id' => 'brand-joma'], [
    '_csrf' => $csrf, 'action' => 'save_brand', 'brand_id' => 'brand-joma',
    'name' => 'جوما (ویرایش‌شده)', 'tagline' => 'شعار تازه',
    'palette_raw' => 'navy_900=#0F172A, teal_600=#0D9488', 'cta_primary' => 'شروع',
    'audience' => "مخاطب یک\nمخاطب دو", 'banned_words' => 'کلمه بد', 'tone_do' => 'کوتاه بنویس',
]));
check('برند ویرایش شد', $r['error'] === '' && str_contains($r['out'], 'ویرایش: جوما'), $r['error']);
$after = json_decode((string)file_get_contents($brandFile), true);
check('نام برند تغییر کرد', ($after['name'] ?? '') === 'جوما (ویرایش‌شده)');
check('پالت ذخیره شد', ($after['visual']['palette']['teal_600'] ?? '') === '#0D9488');
check('کلمات ممنوع به آرایه تبدیل شد', in_array('کلمه بد', (array)($after['banned_words'] ?? []), true));
$backs = glob($dataDir . '/backups/brands/brand-joma/*.json') ?: [];
check('نسخه پشتیبان ساخته شد', count($backs) >= 1, 'تعداد: ' . count($backs));
check('پشتیبان نام قبلی را دارد', $backs && (json_decode((string)file_get_contents($backs[0]), true)['name'] ?? '') === (string)($before['name'] ?? ''));
$r = follow(run_page('index.php', ['p' => 'brands', 'id' => 'brand-joma'], [
    '_csrf' => $csrf, 'action' => 'restore_brand', 'brand_id' => 'brand-joma', 'backup' => basename($backs[0]),
]));
$restored = json_decode((string)file_get_contents($brandFile), true);
check('بازگردانی نسخه انجام شد', ($restored['name'] ?? '') === (string)($before['name'] ?? ''), $r['error']);
$r = run_page('index.php', ['p' => 'brands', 'id' => 'brand-joma'], [
    '_csrf' => $csrf, 'action' => 'restore_brand', 'brand_id' => 'brand-joma', 'backup' => '../../../etc/passwd',
]);
check('فایل پشتیبان جعلی رد شد', trim((string)@file_get_contents($brandFile)) !== '');

/* ---------- ۱۲) کنترل دسترسی ---------- */
echo "\n۱۲) کنترل دسترسی\n";
auth_logout();
auth_boot();
$r = run_page('index.php', ['p' => 'dashboard']);
check('کاربر مهمان به ورود هدایت شد', $r['stop'] === true, $r['error']);
check('خروجی صفحه محرمانه لو نرفت', !str_contains($r['out'], 'کتابخانه محتوا'));

/* ---------- ۱۳) برند جداگانه ---------- */
echo "\n۱۳) استقلال هویت برندها\n";
$joma = json_decode((string)@file_get_contents($dataDir . '/brands/brand-joma.json'), true);
$mir = json_decode((string)@file_get_contents($dataDir . '/brands/brand-mirbolouki.json'), true);
check('دو برند مستقل وجود دارد', $joma && $mir);
check('برندها شناسه متفاوت دارند', ($joma['_id'] ?? '') !== ($mir['_id'] ?? ''));
check('پیام اصلی هر برند متفاوت است', ($joma['messages']['main_promise'] ?? '') !== ($mir['messages']['main_promise'] ?? ''));
check('برند جوما به برند مادر متصل است', ($joma['parent_brand'] ?? '') === 'brand-mirbolouki');
check('کلمات ممنوع هر برند تعریف شده', !empty($joma['banned_words']) && !empty($mir['banned_words']));


/* ---------- ۱۴) جداسازی کامل هویت برندها ---------- */
echo "\n۱۴) جداسازی هویت برندها (Anti-Leak)\n";

// ورود مجدد: بخش ۱۲ نشست را بسته است
auth_login('admin', 'TestPass123');
check('ورود مجدد برای آزمون جداسازی', auth_logged_in());

// برند فعال باید صریح انتخاب شود، نه خودکار
unset($_SESSION['brand_id']);
$blocked = run_page('index.php', ['p' => 'content']);
check('بدون انتخاب برند، تولید محتوا مسدود می‌شود', $blocked['stop'] === true && str_contains($blocked['location'], 'p=brands'), $blocked['location']);
$flashMsgs = json_encode($_SESSION['flash'] ?? [], JSON_UNESCAPED_UNICODE);
check('پیام راهنمای انتخاب برند ثبت شد', str_contains($flashMsgs, 'برند فعال'));
check('هیچ برندی خودکار فعال نمی‌شود', !isset($_SESSION['brand_id']));
$_SESSION['brand_id'] = 'brand-joma';

// نام «جویا» نباید وجود داشته باشد
$allFiles = '';
foreach (['brands', 'campaigns', 'content', 'seo', 'images'] as $col) {
    foreach (glob($dataDir . '/' . $col . '/*.json') ?: [] as $f) {
        $allFiles .= (string)file_get_contents($f);
    }
}
foreach (glob($root . '/seeds/*.json') ?: [] as $f) {
    $allFiles .= (string)file_get_contents($f);
}
foreach (glob($root . '/lib/*.php') ?: [] as $f) {
    $allFiles .= (string)file_get_contents($f);
}
check('هیچ برندی به نام «جویا» وجود ندارد', !preg_match('/جویا(?!ن)/u', $allFiles));
check('دقیقاً دو برند تعریف شده است', count(glob($dataDir . '/brands/*.json') ?: []) === 2);

// لوگوی هر برند جداست
$joma = json_decode((string)file_get_contents($dataDir . '/brands/brand-joma.json'), true);
$mir = json_decode((string)file_get_contents($dataDir . '/brands/brand-mirbolouki.json'), true);
check('لوگوی جوما ثبت شده است', (string)($joma['visual']['logo']['asset'] ?? '') !== '');
check('لوگوی میربلوکی ثبت شده است', (string)($mir['visual']['logo']['asset'] ?? '') !== '');
check('لوگوی دو برند یکسان نیست', ($joma['visual']['logo']['asset'] ?? 'x') !== ($mir['visual']['logo']['asset'] ?? 'y'));
check('لوگوی میربلوکی جغد جوما نیست', ($mir['visual']['logo']['asset'] ?? '') !== 'joma-owl-logo.png');
check('پالت دو برند مستقل است', json_encode($joma['visual']['palette'] ?? []) !== '' && ($joma['visual']['palette']['teal_400'] ?? '') !== ($mir['visual']['palette']['teal_400'] ?? 'x'));
check('هشتگ‌های اختصاصی هر برند جداست', ($joma['content_defaults']['hashtags'] ?? []) !== ($mir['content_defaults']['hashtags'] ?? []));
check('ماسکوت فقط متعلق به جوماست', !empty($joma['visual']['mascot']['name']) && empty($mir['visual']['mascot']['name']));

// موتور محتوا: خروجی برند میربلوکی نباید «جغد دانا» یا هشتگ اختصاصی جوما را داشته باشد
$mirContent = ai_generate($mir, 'content', ['topic' => 'طرحواره رهاشدگی', 'goal' => 'اعتمادسازی', 'audience' => 'بزرگسالان', 'channel' => 'reel']);
check('ریلز برند میربلوکی «جغد دانا» ندارد', !str_contains((string)$mirContent['text'], 'جغد دانا'));
$mirCap = ai_generate($mir, 'content', ['topic' => 'طرحواره رهاشدگی', 'goal' => 'اعتمادسازی', 'audience' => 'بزرگسالان', 'channel' => 'instagram_caption']);
check('کپشن میربلوکی هشتگ عادت_سازی جوما را ندارد', !str_contains((string)$mirCap['text'], '#عادت_سازی'));
check('کپشن میربلوکی هشتگ اختصاصی خودش را دارد', str_contains((string)$mirCap['text'], '#طرحواره_درمانی'));

// خروجی جوما نباید هشتگ اختصاصی میربلوکی را داشته باشد
$jomaCap = ai_generate($joma, 'content', ['topic' => 'عادت خواب', 'goal' => 'آگاهی', 'audience' => 'بزرگسالان', 'channel' => 'instagram_caption']);
check('کپشن جوما هشتگ ارزیابی_روانشناختی میربلوکی را ندارد', !str_contains((string)$jomaCap['text'], '#ارزیابی_روانشناختی'));

// تصویر: رنگ‌ها از پالت همان برند
$imgJoma = image_create($joma, ['headline' => 'یک قدم کوچک', 'format' => 'post', 'cta' => 'شروع']);
$imgMir = image_create($mir, ['headline' => 'الگو را ببین', 'format' => 'post', 'cta' => 'ارزیابی']);
check('طرح جوما از توکن‌های خودش ساخته شد', !empty($imgJoma['used_tokens']));
check('طرح میربلوکی از توکن‌های خودش ساخته شد', !empty($imgMir['used_tokens']));
check('طرح دو برند یکسان نیست', $imgJoma['svg'] !== $imgMir['svg']);
check('طرح میربلوکی رنگ فیروزه‌ای جوما (۲DD4BF) را استفاده نمی‌کند', !preg_match('/#2dd4bf/i', $imgMir['svg']));

// برند تازه نباید داده‌های برند دیگر را به ارث ببرد
$r = run_page('index.php', ['p' => 'brands', 'id' => 'new']);
check('فرم برند جدید باز می‌شود', $r['error'] === '' && str_contains($r['out'], 'ساخت برند جدید'), $r['error'] ?: ('stop=' . $r['location']));
$csrfNow = csrf_token();
$r = run_page('index.php', ['p' => 'brands', 'id' => 'new'], [
    '_csrf' => $csrfNow, 'action' => 'save_brand', 'brand_id' => '', 'name' => 'برند آزمایشی سوم',
    'palette_raw' => 'primary=#111111, secondary=#222222', 'hashtags' => '#آزمایشی', 'logo_asset' => '',
]);
$newFiles = array_values(array_filter(glob($dataDir . '/brands/*.json') ?: [], static fn($f) => !str_contains($f, 'brand-joma') && !str_contains($f, 'brand-mirbolouki')));
$newBrand = $newFiles ? json_decode((string)file_get_contents($newFiles[0]), true) : [];
check('برند سوم ساخته شد', count($newFiles) === 1);
check('برند تازه داده‌های جوما را به ارث نبرد', empty($newBrand['visual']['mascot']));
check('برند تازه هشتگ جوما را ندارد', !in_array('#عادت_سازی', (array)($newBrand['content_defaults']['hashtags'] ?? []), true));
check('برند تازه لوگوی برند دیگر را ندارد', empty($newBrand['visual']['logo']['asset']));
check('برند تازه مخاطب برند دیگر را ندارد', empty($newBrand['audience']));

// بازرسی نشت
$leakTest = brand_leak_check($joma, 'این محتوا درباره دکتر جواد میربلوکی است', [$joma, $mir]);
check('بازرس نشت، ارجاع به برند دیگر را می‌گیرد', $leakTest['ok'] === false);
$leakMascot = brand_leak_check($mir, 'جغد دانا', [$joma, $mir]);
check('بازرس نشت، ماسکوت برند دیگر را می‌گیرد', $leakMascot['ok'] === false);
$clean = brand_leak_check($joma, 'یک قدم کوچک امروز', [$joma, $mir]);
check('بازرس نشت، متن سالم را تأیید می‌کند', $clean['ok'] === true);

echo "\n================\n";
echo "نتیجه: \033[32m{$passes} موفق\033[0m، " . ($fails ? "\033[31m{$fails} ناموفق\033[0m" : "۰ ناموفق") . "\n";
if ($failList) {
    echo "\nموارد ناموفق:\n";
    foreach ($failList as $f) {
        echo " - {$f}\n";
    }
}

/* پاکسازی */
$it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($dataDir, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::CHILD_FIRST
);
foreach ($it as $f) {
    $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
}
@rmdir($dataDir);

exit($fails === 0 ? 0 : 1);
