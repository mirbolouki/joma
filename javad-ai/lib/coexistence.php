<?php
/**
 * Javad AI — هم‌زیستی با ویجت‌های موجود
 * =====================================================================
 * مسئله: سایت اصلی از قبل یک ماژول راهنما دارد (نماد جغد).
 * این فایل دو کار می‌کند:
 *
 *   ۱. جای‌گذاری فیزیکی را قابل تنظیم می‌کند (چپ/راست/بالاتر) تا دو
 *      ویجت شناور روی هم نیفتند.
 *   ۲. یک اسکنر سمت‌سرور دارد که صفحهٔ سایت را می‌خواند و می‌گوید
 *      واقعاً چه ویجت‌هایی روی صفحه سوار شده‌اند — بر پایهٔ واقعیت،
 *      نه حدس.
 */

declare(strict_types=1);

/* ─────────────────────────────────────────────────────────────────
   بخش ۱ — جای‌گذاری
   ───────────────────────────────────────────────────────────────── */

/** سمت مجاز برای ویجت. */
function javad_side(): string
{
    $s = strtolower((string)JAVAD_SIDE);
    return in_array($s, ['left', 'right'], true) ? $s : 'left';
}

function javad_lift_px(): int
{
    return max(0, min(240, (int)JAVAD_LIFT_PX));
}

function javad_z_index(): int
{
    $z = (int)JAVAD_Z_INDEX;
    return max(1, min(2147483000, $z));
}

/** فهرست سلکتورهایی که باید پنهان شوند (خالی = هیچ). */
function javad_suppress_selectors(): array
{
    $raw = trim((string)JAVAD_SUPPRESS_SELECTORS);
    if ($raw === '') {
        return [];
    }
    $parts = array_map('trim', explode(',', $raw));
    $safe = [];
    foreach ($parts as $p) {
        // فقط سلکتور ساده: هیچ کاراکتر اجرایی، هیچ </script>
        if ($p === '' || strlen($p) > 120) {
            continue;
        }
        if (!preg_match('/^[#.\[\]a-zA-Z0-9_\-\s=:"\']+$/', $p)) {
            continue;
        }
        $safe[] = $p;
    }
    return array_values(array_unique($safe));
}

/* ─────────────────────────────────────────────────────────────────
   بخش ۲ — اسکن صفحه
   ───────────────────────────────────────────────────────────────── */

/**
 * تحلیل HTML یک صفحه برای یافتن ویجت‌های شناور.
 * تابع خالص است (بدون شبکه) تا قابل آزمون باشد.
 *
 * @return array{
 *   scripts:array, styles:array, widget_like:array, inline_fixed:int,
 *   iframes:int, owl_hints:array, fixed_candidates:array, size:int
 * }
 */
function javad_probe_scan_html(string $html): array
{
    $out = [
        'scripts' => [],
        'styles' => [],
        'widget_like' => [],
        'inline_fixed' => 0,
        'iframes' => 0,
        'owl_hints' => [],
        'fixed_candidates' => [],
        'size' => strlen($html),
    ];

    $widgetWords = 'chat|guide|help|assist|owl|joma|support|messenger|widget|kian|hamyar|راهنما|پشتیبان';

    // ── اسکریپت‌های بیرونی
    if (preg_match_all('/<script[^>]+src\s*=\s*["\']([^"\']+)["\']/i', $html, $m)) {
        foreach ($m[1] as $src) {
            $out['scripts'][] = $src;
        }
    }

    // ── استایل‌های بیرونی
    if (preg_match_all('/<link[^>]+href\s*=\s*["\']([^"\']+)["\'][^>]*>/i', $html, $m)) {
        foreach ($m[1] as $href) {
            $out['styles'][] = $href;
        }
    }

    // ── ارجاع‌های شبیه ویجت
    foreach (array_merge($out['scripts'], $out['styles']) as $ref) {
        if (preg_match('/(' . $widgetWords . ')/i', $ref)) {
            $out['widget_like'][] = $ref;
        }
    }
    $out['widget_like'] = array_values(array_unique($out['widget_like']));

    // ── position: fixed در استایل درون‌خطی
    $out['inline_fixed'] = preg_match_all('/position\s*:\s*fixed/i', $html);

    // ── iframe
    $out['iframes'] = preg_match_all('/<iframe\b/i', $html);

    // ── اشاره به جغد
    if (preg_match_all('/(owl|جغد)/iu', $html, $m)) {
        $out['owl_hints'] = array_slice(array_values(array_unique($m[1])), 0, 10);
    }

    // ── عناصر با شناسه/کلاس مشکوک به ویجت شناور
    if (preg_match_all('/<(div|aside|section|button)[^>]*(?:id|class)\s*=\s*["\']([^"\']*(?:chat|guide|assist|owl|joma|widget)[^"\']*)["\']/i', $html, $m, PREG_SET_ORDER)) {
        foreach (array_slice($m, 0, 40) as $hit) {
            $out['fixed_candidates'][] = ['tag' => strtolower($hit[1]), 'selector' => $hit[2]];
        }
    }

    return $out;
}

/** دریافت HTML یک آدرس با محدودیت زمانی. */
function javad_probe_fetch(string $url, int $timeoutSec = 10): array
{
    if (!preg_match('#^https?://#i', $url)) {
        return ['ok' => false, 'html' => '', 'error' => 'آدرس باید با http یا https شروع شود.'];
    }
    // فقط دامنهٔ خود سایت — جلوگیری از تبدیل صفحه به یک SSRF
    $host = (string)parse_url($url, PHP_URL_HOST);
    $selfHost = (string)parse_url((string)(defined('SITE_URL') ? SITE_URL : ''), PHP_URL_HOST);
    if ($selfHost !== '' && $host !== $selfHost) {
        return ['ok' => false, 'html' => '', 'error' => 'فقط دامنهٔ همین سایت مجاز است (' . $selfHost . ').'];
    }

    $ch = function_exists('curl_init') ? curl_init($url) : null;
    if ($ch !== null) {
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_TIMEOUT => $timeoutSec,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT => 'JavadAI-Probe/1.0',
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body === false || $code >= 400) {
            return ['ok' => false, 'html' => '', 'error' => 'دریافت صفحه ناموفق بود (کد ' . $code . ').'];
        }
        return ['ok' => true, 'html' => (string)$body, 'error' => ''];
    }

    $ctx = stream_context_create(['http' => ['timeout' => $timeoutSec], 'ssl' => ['verify_peer' => true]]);
    $body = @file_get_contents($url, false, $ctx);
    if ($body === false) {
        return ['ok' => false, 'html' => '', 'error' => 'دریافت صفحه ناموفق بود.'];
    }
    return ['ok' => true, 'html' => $body, 'error' => ''];
}

/* ─────────────────────────────────────────────────────────────────
   بخش ۳ — حکم هم‌زیستی
   ───────────────────────────────────────────────────────────────── */

/**
 * بر پایهٔ پاسخ‌های شما و نتیجهٔ اسکن، تصمیم می‌گیرد.
 *
 * @param array $a  ['is_ai'=>'yes|no|unknown','is_public'=>..,'is_floating'=>..,'has_crisis'=>..]
 * @param array $scan خروجی javad_probe_scan_html
 * @return array{verdict:string,title:string,risk:string,reasons:array,actions:array}
 */
function javad_coexistence_verdict(array $a, array $scan = []): array
{
    $isAi = (string)($a['is_ai'] ?? 'unknown');
    $isPublic = (string)($a['is_public'] ?? 'unknown');
    $isFloating = (string)($a['is_floating'] ?? 'unknown');
    $hasCrisis = (string)($a['has_crisis'] ?? 'unknown');

    $reasons = [];
    $actions = [];

    // ── حالت ۱: راهنمای ایستا (بدون هوش مصنوعی)
    if ($isAi === 'no') {
        $reasons[] = 'ماژول فعلی هوش مصنوعی نیست — یک راهنمای ثابت است.';
        $reasons[] = 'دو ویجت با دو کارکرد متفاوت، از نظر فنی با هم تعارض ندارند.';
        if ($isFloating === 'yes') {
            $actions[] = 'در تنظیمات، دستیار را در سمت مقابل جغد بگذارید (JAVAD_SIDE).';
        }
        $actions[] = 'برچسب‌ها را متمایز کنید: جغد = راهنمای سایت، دستیار = گفت‌وگو دربارهٔ وضعیت شما.';
        $actions[] = 'در صورت تمایل، محتوای راهنما را به پیشنهادهای شروع دستیار منتقل کنید و جغد را بازنشسته کنید.';
        return [
            'verdict' => 'coexist',
            'title' => 'هر دو می‌مانند — تعارضی نیست',
            'risk' => 'low',
            'reasons' => $reasons,
            'actions' => $actions,
        ];
    }

    // ── حالت ۲: هر دو هوش مصنوعی + هر دو عمومی
    if ($isAi === 'yes' && $isPublic === 'yes') {
        $reasons[] = 'هر دو ماژول هوش مصنوعی‌اند و هر دو به بازدیدکنندهٔ ناشناس پاسخ می‌دهند.';
        $reasons[] = 'این یک مسئلهٔ ظاهری نیست: دو دستیار با دو هویت و دو سطح ایمنی، بیمار را سردرگم می‌کند.';
        $reasons[] = 'هزینه و لاگ هم دو برابر می‌شود و هیچ‌کدام تصویر کامل را نمی‌بیند.';
        if ($hasCrisis !== 'yes') {
            $reasons[] = '🚨 در ماژول فعلی، مسیر بحران تأییدشده دیده نشد. اگر شمارهٔ اضطراری از تولید آزاد مدل بیاید، همان شکست دورهٔ اول (۳ از ۱۰) تکرار می‌شود.';
            $actions[] = 'همین امروز ماژول جغد را از حالت عمومی خارج کنید تا تکلیف روشن شود.';
        }
        $actions[] = 'یا جغد را غیرفعال کنید و دستیار جواد جای آن بنشیند؛ یا جغد را به مسیر داخلی (فقط کارکنان) ببرید.';
        $actions[] = 'هر دو را هم‌زمان و عمومی نگه ندارید.';
        return [
            'verdict' => 'disable_legacy',
            'title' => 'نباید هر دو عمومی بمانند — یکی باید کنار برود',
            'risk' => 'high',
            'reasons' => $reasons,
            'actions' => $actions,
        ];
    }

    // ── حالت ۳: هوش مصنوعی اما داخلی
    if ($isAi === 'yes' && $isPublic === 'no') {
        $reasons[] = 'ماژول فعلی هوش مصنوعی است اما فقط برای کاربران واردشده — یعنی کارکنان.';
        $reasons[] = 'دستیار جواد برای مراجع است. دو مخاطب متفاوت، دو ماژول متفاوت.';
        $actions[] = 'هر دو می‌مانند، اما مطمئن شوید جغد در صفحهٔ عمومی بیمار نمایش داده نمی‌شود.';
        $actions[] = 'اگر جغد در همان صفحه‌ای است که دستیار هست، سمت‌ها را جدا کنید.';
        return [
            'verdict' => 'coexist',
            'title' => 'می‌مانند — اما مخاطب‌ها را جدا کنید',
            'risk' => 'medium',
            'reasons' => $reasons,
            'actions' => $actions,
        ];
    }

    // ── حالت ۴: اطلاعات ناکافی
    $reasons[] = 'بدون پاسخ روشن به «هوش مصنوعی است یا نه» و «عمومی است یا نه»، تصمیم امن گرفته نمی‌شود.';
    if (!empty($scan['widget_like'])) {
        $reasons[] = 'اسکن صفحه ' . count($scan['widget_like']) . ' فایل مشکوک به ویجت پیدا کرد.';
    }
    $actions[] = 'سه سؤال بالا را پاسخ دهید و صفحه را دوباره باز کنید.';
    $actions[] = 'تا روشن‌شدن، دستیار را در حالت داخلی (internal) نگه دارید.';
    return [
        'verdict' => 'investigate',
        'title' => 'اول باید بدانیم ماژول فعلی چیست',
        'risk' => 'unknown',
        'reasons' => $reasons,
        'actions' => $actions,
    ];
}

/**
 * مسیر مطلق دارایی‌های دستیار از ریشهٔ سایت.
 *
 * چرا لازم است: اگر مسیر نسبی باشد (javad-ai/assets)، مرورگری که صفحه‌ای
 * با آدرس عمیق مثل /blog/post-1 را نشان می‌دهد، فایل‌ها را از
 * /blog/post-1/javad-ai/assets می‌خواهد و ۴۰۴ می‌گیرد. نتیجه: جغد بدون
 * ظاهر، بدون تصویر و بدون کارکرد.
 *
 * محاسبه از محل واقعی این فایل انجام می‌شود، نه از فرض.
 * اگر تشخیص ممکن نبود، مسیر پیش‌فرض /javad-ai/assets برمی‌گردد.
 */
function javad_asset_base(): string
{
    if (defined('JAVAD_ASSET_BASE') && (string)JAVAD_ASSET_BASE !== '') {
        return rtrim((string)JAVAD_ASSET_BASE, '/');
    }

    // ۱. از محل فایل روی دیسک نسبت به Document Root
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? (string)$_SERVER['DOCUMENT_ROOT'] : '';
    $appDir = (string)realpath(JAVAD_ROOT);
    $realDoc = $docRoot !== '' ? (string)realpath($docRoot) : '';

    if ($realDoc !== '' && $appDir !== '' && str_starts_with($appDir, $realDoc)) {
        $rel = str_replace('\\', '/', substr($appDir, strlen($realDoc)));
        return rtrim($rel, '/') . '/assets';
    }

    // ۲. از مسیر اسکریپت در حال اجرا
    $script = (string)($_SERVER['SCRIPT_NAME'] ?? '');
    if ($script !== '' && str_contains($script, '/javad-ai/')) {
        $prefix = substr($script, 0, (int)strpos($script, '/javad-ai/'));
        return $prefix . '/javad-ai/assets';
    }

    // ۳. پیش‌فرض محافظه‌کارانه
    return '/javad-ai/assets';
}

/**
 * آدرس مطلق نقطهٔ پایانی گفت‌وگو.
 * از همان مبنای دارایی‌ها ساخته می‌شود، سپس assets با api عوض می‌شود.
 */
function javad_api_url(): string
{
    if (defined('JAVAD_API_URL') && (string)JAVAD_API_URL !== '') {
        return (string)JAVAD_API_URL;
    }
    $base = javad_asset_base();
    if (str_ends_with($base, '/assets')) {
        return substr($base, 0, -strlen('/assets')) . '/api/chat.php';
    }
    return rtrim(dirname($base), '/') . '/api/chat.php';
}
