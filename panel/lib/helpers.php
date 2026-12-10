<?php
/**
 * JOMA Studio — لایه توابع کمکی پایه
 */

declare(strict_types=1);

/**
 * سیگنال توقف — فقط در حالت آزمون استفاده می‌شود تا خروج از صفحه
 * قابل گرفتن باشد و تست بتواند صفحات متعدد را پشت سر هم اجرا کند.
 */
if (!class_exists('JomaStopSignal', false)) {
    class JomaStopSignal extends RuntimeException
    {
    }
}

/** خروجی HTML ایمن */
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** خواندن ورودی GET */
function q(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

/** خواندن ورودی POST */
function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function post_int(string $key, int $default = 0): int
{
    return isset($_POST[$key]) && is_numeric($_POST[$key]) ? (int)$_POST[$key] : $default;
}

/** عدد صحیح از آرایه با محدوده */
function clamp_int(int $v, int $min, int $max): int
{
    return max($min, min($max, $v));
}

/** آدرس امن برای لینک داخلی — همه پارامترها encode می‌شوند */
function url(string $path = '', array $params = []): string
{
    $base = JOMA_BASE_URL . '/' . ltrim($path, '/');
    if ($params) {
        $base .= '?' . http_build_query($params);
    }
    return $base;
}

function redirect(string $path, array $params = []): void
{
    if (!headers_sent() && !test_mode()) {
        header('Location: ' . url($path, $params));
    }
    if (test_mode()) {
        $GLOBALS['__joma_stop'] = ['message' => 'redirect:' . $path, 'code' => 302, 'location' => url($path, $params)];
        throw new JomaStopSignal('redirect');
    }
    exit;
}

/** در آزمون: ثبت هدایت به‌جای خروج کامل */
function test_mode(): bool
{
    return defined('JOMA_TEST_MODE') && JOMA_TEST_MODE === true;
}

function stop(string $message = '', int $code = 0): void
{
    if (test_mode()) {
        $GLOBALS['__joma_stop'] = ['message' => $message, 'code' => $code];
        throw new JomaStopSignal($message);
    }
    exit($message);
}

/** اسلاگ ایمن از متن فارسی/لاتین (برای نام فایل) */
function slugify(string $text, string $fallback = 'item'): string
{
    $text = trim($text);
    $text = preg_replace('/[^\p{L}\p{N}\s\-_]+/u', '', $text) ?? '';
    $text = preg_replace('/[\s\-_]+/u', '-', $text) ?? '';
    $text = trim($text, '-');
    if ($text === '' || !preg_match('/\p{L}/u', $text)) {
        return $fallback . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
    }
    return mb_substr($text, 0, 80, 'UTF-8');
}

/** شناسه ایمن برای نام فایل (فقط لاتین) */
function safe_id(string $id): string
{
    $id = preg_replace('/[^a-zA-Z0-9\-_]/', '', $id) ?? '';
    return $id !== '' ? $id : '';
}

function new_id(string $prefix): string
{
    return $prefix . '-' . date('Ymd') . '-' . substr(bin2hex(random_bytes(5)), 0, 8);
}

function now_iso(): string
{
    return (date('c'));
}

/** تاریخ شمسی خوانا (بدون وابستگی به intl) */
function fa_date(?string $iso = null, bool $withTime = true): string
{
    $ts = $iso ? strtotime($iso) : time();
    if ($ts === false) {
        return '—';
    }
    [$jy, $jm, $jd] = gregorian_to_jalali((int)date('Y', $ts), (int)date('n', $ts), (int)date('j', $ts));
    $months = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
    $out = fa_num($jd) . ' ' . $months[$jm - 1] . ' ' . fa_num($jy);
    if ($withTime) {
        $out .= ' — ' . fa_num(date('H:i', $ts));
    }
    return $out;
}

function gregorian_to_jalali(int $gy, int $gm, int $gd): array
{
    $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
    $days = 355666 + (365 * $gy) + ((int)(($gy2 + 3) / 4)) - ((int)(($gy2 + 99) / 100))
        + ((int)(($gy2 + 399) / 400)) + $gd + $g_d_m[$gm - 1];
    $jy = -1595 + (33 * ((int)($days / 12053)));
    $days %= 12053;
    $jy += 4 * ((int)($days / 1461));
    $days %= 1461;
    if ($days > 365) {
        $jy += (int)(($days - 1) / 365);
        $days = ($days - 1) % 365;
    }
    if ($days < 186) {
        $jm = 1 + (int)($days / 31);
        $jd = 1 + ($days % 31);
    } else {
        $jm = 7 + (int)(($days - 186) / 30);
        $jd = 1 + (($days - 186) % 30);
    }
    return [$jy, $jm, $jd];
}

/** تبدیل ارقام لاتین به فارسی */
function fa_num($value): string
{
    return strtr((string)$value, [
        '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
        '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
    ]);
}

/** شمارش کلمه با پشتیبانی فارسی */
function count_words(string $text): int
{
    $clean = trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');
    if ($clean === '') {
        return 0;
    }
    return count(preg_split('/\s+/u', $clean) ?: []);
}

function excerpt(string $text, int $len = 140): string
{
    $clean = trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');
    if (mb_strlen($clean, 'UTF-8') <= $len) {
        return $clean;
    }
    return mb_substr($clean, 0, $len, 'UTF-8') . '…';
}

/** JSON خوانا برای ذخیره‌سازی */
function json_write(string $file, array $data): bool
{
    $dir = dirname($file);
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        return false;
    }
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }
    $tmp = $file . '.tmp' . bin2hex(random_bytes(3));
    if (@file_put_contents($tmp, $json, LOCK_EX) === false) {
        return false;
    }
    return @rename($tmp, $file);
}

function json_read(string $file, array $default = []): array
{
    if (!is_file($file)) {
        return $default;
    }
    $raw = @file_get_contents($file);
    if ($raw === false || $raw === '') {
        return $default;
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : $default;
}

/** توکن CSRF برای فرم‌ها */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = (string)($_POST['_csrf'] ?? '');
    if ($sent === '' || empty($_SESSION['csrf']) || !hash_equals((string)$_SESSION['csrf'], $sent)) {
        http_response_code(419);
        stop('نشست منقضی شده است. صفحه را دوباره بارگذاری کنید.');
    }
}

/** پیام‌های فلش */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($f) ? $f : [];
}

/** ارسال JSON و پایان */
function json_out(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    stop();
}

/** هدرهای امنیتی پایه */
function security_headers(): void
{
    if (headers_sent() || test_mode()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; script-src 'self'; font-src 'self' data:; connect-src 'self'; base-uri 'self'; form-action 'self'");
}

/** وضعیت امکان‌سنجی یک قابلیت (برای گزارش صادقانه در UI) */
function capability_status(): array
{
    $aiReady = JOMA_AI_MODE === 'offline' || JOMA_AI_API_KEY !== '';
    return [
        'ai_mode' => JOMA_AI_MODE,
        'ai_ready' => $aiReady,
        'ai_live' => JOMA_AI_MODE !== 'offline' && JOMA_AI_API_KEY !== '',
        'image_mode' => JOMA_IMAGE_MODE,
        'image_live' => in_array(JOMA_IMAGE_MODE, ['custom'], true) && JOMA_IMAGE_BASE_URL !== '',
        'seo_fetch' => JOMA_SEO_ALLOW_FETCH,
        'pomelli_api' => false, // گوگل هیچ API عمومی برای Pomelli ارائه نکرده است
    ];
}


/** برچسب فارسی وضعیت پیش‌نویس/تأیید/انتشار */
function status_fa(string $status): string
{
    return match ($status) {
        'approved' => 'تأییدشده',
        'published' => 'منتشرشده',
        'archived' => 'بایگانی',
        'active' => 'فعال',
        default => 'پیش‌نویس',
    };
}

/** برچسب فارسی نوع برند */
function brand_kind_label(string $kind): string
{
    return match ($kind) {
        'product' => 'محصول',
        'personal_practice' => 'برند شخصی',
        'service' => 'خدمت',
        'sub_brand' => 'زیربرند',
        default => '—',
    };
}

/** تبدیل متن چندخطی به آرایه تمیز */
function lines_to_array(string $text): array
{
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $line) {
        $line = trim($line);
        if ($line !== '') {
            $out[] = $line;
        }
    }
    return $out;
}

/**
 * لوگوی اختصاصی هر برند را برمی‌گرداند.
 * هیچ لوگوی پیش‌فرض مشترکی برگردانده نمی‌شود تا هویت برندها مخلوط نشود.
 */
function brand_logo_asset(array $brand): array
{
    $logo = (array)($brand['visual']['logo'] ?? []);
    $asset = preg_replace('/[^a-zA-Z0-9._-]/', '', (string)($logo['asset'] ?? ''));
    $desc = (string)($logo['description'] ?? '');
    if ($asset === '' || !is_file(JOMA_ROOT . '/assets/' . $asset)) {
        return ['asset' => '', 'url' => '', 'description' => $desc];
    }
    return [
        'asset' => $asset,
        'url' => JOMA_BASE_URL . '/assets/' . $asset,
        'description' => $desc,
    ];
}

/**
 * بازرسی نشت هویت: آیا خروجی متنی/تصویری این برند، نشانه‌هایی از برند
 * دیگر یا کلمات ممنوع خودش را دارد؟
 * خروجی: ['ok'=>bool, 'findings'=>string[]]
 */
function brand_leak_check(array $brand, string $text, array $allBrands = []): array
{
    $findings = [];
    $ownId = (string)($brand['_id'] ?? '');
    $ownName = (string)($brand['name'] ?? '');

    // نشانه‌های اختصاصی برندهای دیگر (نام، ماسکوت، لوگو)
    foreach ($allBrands as $other) {
        if ((string)($other['_id'] ?? '') === $ownId) {
            continue;
        }
        $markers = array_filter([
            (string)($other['name'] ?? ''),
            (string)($other['visual']['mascot']['name'] ?? ''),
        ]);
        foreach ($markers as $marker) {
            $marker = trim($marker);
            if ($marker !== '' && mb_stripos($text, $marker, 0, 'UTF-8') !== false) {
                $findings[] = 'نشانه برند دیگر در متن دیده شد: «' . $marker . '»';
            }
        }
    }

    // کلمات ممنوع خود برند
    foreach ((array)($brand['banned_words'] ?? []) as $w) {
        $w = trim((string)$w);
        if ($w !== '' && mb_stripos($text, $w, 0, 'UTF-8') !== false) {
            $findings[] = 'کلمه ممنوع همین برند در متن مانده است: «' . $w . '»';
        }
    }

    if ($ownName === '') {
        $findings[] = 'نام برند تعریف نشده است.';
    }

    return ['ok' => $findings === [], 'findings' => array_values(array_unique($findings))];
}

/** فهرست برندهای دیگر برای بازرسی نشت */
function other_brands(string $currentId): array
{
    return array_values(array_filter(store_all('brands'), static fn($b) => (string)($b['_id'] ?? '') !== $currentId));
}

/**
 * نشان «خود محصول پنل» (استودیو جوما) برای هدر و فاوآیکون.
 * این با لوگوی برند فعال فرق دارد و هرگز در خروجی محتوای برندها استفاده نمی‌شود.
 */
function app_identity_logo(): string
{
    $asset = 'joma-owl-logo.png';
    return is_file(JOMA_ROOT . '/assets/' . $asset) ? JOMA_BASE_URL . '/assets/' . $asset : '';
}
