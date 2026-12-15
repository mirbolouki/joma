<?php
/**
 * Javad AI — مجوز ارتباط بین دامنه‌ها (embed روی سایت اصلی)
 * =====================================================================
 * دستیار روی my.mirbolouki.com اجرا می‌شود ولی سایت اصلی
 * (mirbolouki.com) دامنهٔ دیگری است. مرورگر به‌صورت پیش‌فرض اجازه
 * نمی‌دهد صفحه‌ای از یک دامنه، از سرور دامنهٔ دیگر پاسخ بخواند.
 *
 * این فایل فقط به «دامنه‌های مجاز» اجازه می‌دهد:
 *   • سایت اصلی کلینیک (لیست پیش‌فرض زیر)
 *   • هر دامنهٔ دیگری که صاحب نصب در config.local.php با
 *     JAVAD_EMBED_ORIGINS (جداشده با کاما) اضافه کند
 *
 * ⚠️ هیچ دامنهٔ دیگری پذیرفته نمی‌شود؛ پاسخ فقط به دامنهٔ مجاز
 *    برمی‌گردد و با hash_compare بررسی می‌شود.
 */

declare(strict_types=1);

/** دامنه‌های مجاز برای بارگذاری ویجت از بیرون. */
function javad_cors_allowed_origins(): array
{
    $list = [
        'https://mirbolouki.com',
        'https://www.mirbolouki.com',
    ];

    if (defined('JAVAD_EMBED_ORIGINS') && (string)JAVAD_EMBED_ORIGINS !== '') {
        foreach (explode(',', (string)JAVAD_EMBED_ORIGINS) as $one) {
            $one = rtrim(trim($one), '/');
            if ($one !== '') {
                $list[] = $one;
            }
        }
    }

    return array_values(array_unique($list));
}

/** آیا این Origin در لیست مجاز است؟ (مقایسه دقیق، ضد زمان‌سنجی) */
function javad_origin_allowed(string $origin): bool
{
    if ($origin === '') {
        return false;
    }
    foreach (javad_cors_allowed_origins() as $ok) {
        if (hash_equals($ok, $origin)) {
            return true;
        }
    }
    return false;
}

/**
 * اگر Origin درخواست مجاز باشد، هدرهای اجازه صادر می‌شوند.
 * برای دامنهٔ غیرمجاز هیچ هدری داده نمی‌شود → مرورگر جواب را نمی‌خواند.
 */
function javad_cors_send(): void
{
    $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($origin === '' || !javad_origin_allowed($origin)) {
        return;
    }
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-Requested-With, Accept');
    header('Access-Control-Max-Age: 600');
}

/**
 * پاسخ به «پرس‌وجوی پیش‌فرستاده» (preflight) مرورگر.
 * مرورگر قبل از درخواست اصلی یک OPTIONS می‌فرستد؛ اگر جواب نگیرد
 * درخواست اصلی هرگز ارسال نمی‌شود. باید قبل از بررسی «فقط POST» باشد.
 */
function javad_cors_preflight(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'OPTIONS') {
        return;
    }
    javad_cors_send();
    http_response_code(204);
    exit;
}
