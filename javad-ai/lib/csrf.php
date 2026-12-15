<?php
/**
 * Javad AI — توکن ضدجعل درخواست، بدون وابستگی به ذخیره‌سازی نشست
 * =====================================================================
 * چرا این فایل وجود دارد
 * ---------------------------------------------------------------------
 * روش رایج CSRF یعنی «توکن را در $_SESSION بگذار». این روش یک فرض
 * دارد: سرور می‌تواند فایل نشست را بنویسد. روی بعضی هاست‌های
 * اشتراکی این فرض غلط است — پوشهٔ نشست پر است، یا مجوز نوشتن نیست،
 * یا سرور در حالت readonly است.
 *
 * وقتی نوشتن نشست شکست بخورد، توکن صفحه ساخته می‌شود ولی ذخیره
 * نمی‌شود. بعد endpoint توکن را با «هیچ» مقایسه می‌کند و همیشه رد
 * می‌کند. نتیجه برای مراجع: «نشست شما منقضی شده است» — برای هر پیام،
 * حتی پیام اول، در هر مرورگری.
 *
 * راه‌حل
 * ---------------------------------------------------------------------
 * توکن امضاشده با HMAC، نه ذخیره‌شده:
 *
 *     payload = expiry . '.' . nonce
 *     token   = payload . '.' . HMAC-SHA256(payload, secret)
 *
 * اعتبارسنجی فقط ریاضی است: امضا درست است و تاریخ نگذشته.
 * هیچ فایل، هیچ پوشه، هیچ نشستی لازم نیست.
 *
 * امنیت
 * ---------------------------------------------------------------------
 * • کلید امضا از فایل خروجی‌شده از رمز نصب ساخته می‌شود
 *   (data/install.key). حدس زدن آن ممکن نیست چون خودش تصادفی است.
 * • توکن ۲ ساعت اعتبار دارد.
 * • مقایسه با hash_equals انجام می‌شود (نه ===) — ضد حملهٔ زمان‌سنجی.
 * • توکن فقط برای «همین دامنه» معنی دارد، چون کلید آن مخصوص همین نصب است.
 * • چون توکن به نشست گره نخورده، حملهٔ CSRF کلاسیک (سایت دیگر
 *   فرم بسازد و از کوکی موجود استفاده کند) باز هم شکست می‌خورد:
 *   مهاجم توکن معتبر ندارد و نمی‌تواند بسازد.
 *
 * ⚠️ محدودیت صادقانه: کسی که به فایل data/install.key دسترسی خواندن
 *    داشته باشد می‌تواند توکن بسازد. همان کسی هم می‌تواند مستقیم
 *    وارد سرور شود. این سطح حفاظت با تهدیدی که دفع می‌کند متناسب است.
 */

declare(strict_types=1);

require_once __DIR__ . '/cors.php';

/** کلید امضای توکن — از رمز نصب، هرگز چاپ نمی‌شود. */
function javad_csrf_secret(): string
{
    if (defined('JAVAD_CSRF_SECRET') && (string)JAVAD_CSRF_SECRET !== '') {
        return (string)JAVAD_CSRF_SECRET;
    }

    // ۱. رمز نصب (اگر صفحهٔ نصب اجرا شده باشد)
    $keyFile = (defined('JAVAD_ROOT') ? JAVAD_ROOT : dirname(__DIR__)) . '/data/install.key';
    $raw = is_file($keyFile) ? (string)@file_get_contents($keyFile) : '';
    $raw = trim($raw);

    // ۲. اگر نبود، از مسیر نصب و نام میزبان — پایدار و مخصوص همین نصب
    if ($raw === '') {
        $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
        $dir  = defined('JAVAD_ROOT') ? (string)JAVAD_ROOT : __DIR__;
        $raw  = 'fallback|' . $dir . '|' . $host;
    }

    return hash_hmac('sha256', 'javad-csrf-v1', $raw);
}

/** ساخت توکن تازه. هر بار فراخوانی، توکن معتبر جدید می‌دهد. */
function javad_csrf_issue(int $ttlSeconds = 7200): string
{
    // TTL منفی = توکن عمداً منقضی (فقط برای آزمون)
    $exp   = time() + $ttlSeconds;
    $nonce = bin2hex(random_bytes(9));
    $payload = $exp . '.' . $nonce;
    return $payload . '.' . hash_hmac('sha256', $payload, javad_csrf_secret());
}

/**
 * بررسی توکن. هیچ نشستی لازم نیست.
 * @return array{ok:bool, reason:string}
 */
function javad_csrf_check(?string $token): array
{
    if (!is_string($token) || $token === '' || strlen($token) > 200) {
        return ['ok' => false, 'reason' => 'missing'];
    }
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        return ['ok' => false, 'reason' => 'shape'];
    }
    [$exp, $nonce, $sig] = $parts;

    if (!ctype_digit($exp) || $nonce === '' || $sig === '') {
        return ['ok' => false, 'reason' => 'shape'];
    }
    if ((int)$exp < time()) {
        return ['ok' => false, 'reason' => 'expired'];
    }

    $expected = hash_hmac('sha256', $exp . '.' . $nonce, javad_csrf_secret());
    if (!hash_equals($expected, $sig)) {
        return ['ok' => false, 'reason' => 'signature'];
    }
    return ['ok' => true, 'reason' => 'ok'];
}

/** آیا این درخواست از همین دامنه آمده؟ (لایهٔ دوم، فقط اگر هدر باشد) */
function javad_same_origin_hint(): bool
{
    $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($origin === '') {
        return true;   // مرورگرهای قدیمی یا درخواست same-origin بدون هدر
    }
    if (javad_origin_allowed($origin)) {
        return true;   // دامنهٔ مجاز سایت اصلی (embed) — لیست در lib/cors.php
    }
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    if ($host === '') {
        return true;
    }
    $oHost = (string)parse_url($origin, PHP_URL_HOST);
    $oPort = parse_url($origin, PHP_URL_PORT);
    $hHost = $host;
    $hPort = null;
    if (strpos($host, ':') !== false) {
        [$hHost, $hPort] = explode(':', $host, 2);
    }
    if (strcasecmp($oHost, $hHost) !== 0) {
        return false;
    }
    return (string)$oPort === (string)$hPort || ($oPort === null && $hPort === null);
}
