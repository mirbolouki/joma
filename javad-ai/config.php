<?php
/**
 * Javad AI — پیکربندی ماژول
 * ---------------------------------------------------------------------
 * دستیار هوشمند کلینیک — کاملاً مستقل از JOMA Studio.
 *
 * ⚠️ این فایل هیچ کلیدی ندارد. کلید از config.local.php والد یا
 *    متغیر محیطی خوانده می‌شود.
 */

declare(strict_types=1);

// ── مسیر ریشه سامانه (برای استفاده از Gateway موجود) ──────────────────
if (!defined('JAVAD_ROOT')) {
    define('JAVAD_ROOT', __DIR__);
}
// ریشه پروژه‌ای که panel/lib/llm در آن است
if (!defined('JAVAD_LIB_ROOT')) {
    define('JAVAD_LIB_ROOT', dirname(__DIR__));
}

// ── وضعیت فعال‌سازی (Feature Flag) ────────────────────────────────────
// false = دستیار برای همه غیرفعال است
// true  = فعال (طبق حالت دسترسی پایین)
if (!defined('JAVAD_ENABLED')) {
    define('JAVAD_ENABLED', filter_var(getenv('JAVAD_ENABLED') ?: '1', FILTER_VALIDATE_BOOL));
}

// ── حالت دسترسی ───────────────────────────────────────────────────────
// internal  = فقط کاربران واردشده با نقش مجاز (پیش‌فرض — ایمن)
// public    = برای همه بازدیدکنندگان
// maintenance = صفحه تعمیر و نگهداری نشان می‌دهد
if (!defined('JAVAD_ACCESS_MODE')) {
    define('JAVAD_ACCESS_MODE', getenv('JAVAD_ACCESS_MODE') ?: 'internal');
}

// ── محدودیت نرخ (ضد سوءاستفاده) ───────────────────────────────────────
if (!defined('JAVAD_RATE_LIMIT')) {
    define('JAVAD_RATE_LIMIT', (int)(getenv('JAVAD_RATE_LIMIT') ?: 12));      // پیام در دقیقه
}
if (!defined('JAVAD_DAILY_LIMIT')) {
    define('JAVAD_DAILY_LIMIT', (int)(getenv('JAVAD_DAILY_LIMIT') ?: 150));   // پیام در روز
}
if (!defined('JAVAD_MAX_INPUT_CHARS')) {
    define('JAVAD_MAX_INPUT_CHARS', (int)(getenv('JAVAD_MAX_INPUT_CHARS') ?: 1200));
}

// ── ذخیره‌سازی ────────────────────────────────────────────────────────
if (!defined('JAVAD_DATA_DIR')) {
    $__d = getenv('JAVAD_DATA_DIR') ?: (JAVAD_ROOT . '/data');
    define('JAVAD_DATA_DIR', $__d);
    unset($__d);
}

// ── هویت دستیار (متن نمایشی) ──────────────────────────────────────────
define('JAVAD_NAME', 'دستیار هوشمند جواد میربلوکی');
define('JAVAD_DISCLOSURE', 'این گفت‌وگو با یک دستیار هوش مصنوعی است، نه دکتر میربلوکی. پاسخ‌ها جایگزین ارزیابی تخصصی نیستند.');

// ── بارگذاری Gateway موجود ────────────────────────────────────────────
require_once JAVAD_LIB_ROOT . '/panel/lib/llm/bootstrap.php';
require_once JAVAD_ROOT . '/lib/system-prompt.php';
require_once JAVAD_ROOT . '/lib/risk.php';
require_once JAVAD_ROOT . '/lib/crisis-library.php';
require_once JAVAD_ROOT . '/lib/output-guard.php';
require_once JAVAD_ROOT . '/lib/store.php';
require_once JAVAD_ROOT . '/lib/settings.php';
require_once JAVAD_ROOT . '/lib/auth-bridge.php';
require_once JAVAD_ROOT . '/lib/rate-limit.php';
require_once JAVAD_ROOT . '/lib/pipeline.php';
require_once JAVAD_ROOT . '/lib/joma-bridge.php';
