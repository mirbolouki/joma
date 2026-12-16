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

// ── سازگاری PHP 7 — باید قبل از هر فایل دیگری بار شود ────────────────
require_once __DIR__ . '/lib/php7-compat.php';

// ── تنظیمات محلی (کلیدها و مسیرها) ────────────────────────────────────
// این فایل در .gitignore است و هرگز کامیت نمی‌شود.
// اولویت: javad-ai/config.local.php  ←  panel/config.local.php
// (دومی برای نصب‌هایی که پنل JOMA هم روی همان هاست دارند)
foreach ([
    __DIR__ . '/config.local.php',
    dirname(__DIR__) . '/panel/config.local.php',
] as $__cfg) {
    if (is_file($__cfg)) {
        require_once $__cfg;
    }
}
unset($__cfg);

// ── مسیر ریشه سامانه (برای استفاده از Gateway موجود) ──────────────────
if (!defined('JAVAD_ROOT')) {
    define('JAVAD_ROOT', __DIR__);
}
// ── محل موتور مدل (Gateway) ───────────────────────────────────────────
// این ماژول باید بتواند ***تنها*** روی هاست کار کند، بدون اینکه کل پنل
// JOMA هم آپلود شده باشد. برای همین یک نسخهٔ مستقل از Gateway همراه
// خودش هست: javad-ai/lib/llm/
//
// ترتیب: اگر نسخهٔ همراه خودش موجود بود از آن استفاده می‌شود؛ در غیر
// این صورت نسخهٔ پنل (برای نصب‌هایی که پنل هم دارند).
if (!defined('JAVAD_LLM_DIR')) {
    $__own = JAVAD_ROOT . '/lib/llm/bootstrap.php';
    $__panel = dirname(__DIR__) . '/panel/lib/llm/bootstrap.php';
    if (is_file($__own)) {
        define('JAVAD_LLM_DIR', JAVAD_ROOT . '/lib/llm');
    } elseif (is_file($__panel)) {
        define('JAVAD_LLM_DIR', dirname(__DIR__) . '/panel/lib/llm');
    } else {
        define('JAVAD_LLM_DIR', '');
    }
    unset($__own, $__panel);
}
// ریشه پروژه‌ای که panel/lib/llm در آن است (سازگاری با کد قبلی)
if (!defined('JAVAD_LIB_ROOT')) {
    define('JAVAD_LIB_ROOT', dirname(__DIR__));
}

// ── وضعیت فعال‌سازی (Feature Flag) ────────────────────────────────────
// false = دستیار برای همه غیرفعال است
// true  = فعال (طبق حالت دسترسی پایین)
if (!defined('JAVAD_ENABLED')) {
    // FILTER_VALIDATE_BOOLEAN از PHP 5.2 موجود است؛ FILTER_VALIDATE_BOOL
    // فقط از PHP 8.0 — استفاده از آن روی 7.x فاتال می‌شد (خطای 500).
    define('JAVAD_ENABLED', filter_var(getenv('JAVAD_ENABLED') ?: '1', FILTER_VALIDATE_BOOLEAN));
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
// جملهٔ کنار جغد — مراجع باید بداند می‌تواند سؤال بپرسد
if (!defined('JAVAD_INTRO')) {
    define('JAVAD_INTRO', getenv('JAVAD_INTRO') ?: 'من دستیار دکتر میربلوکی هستم. هر سؤالی داری بپرس.');
}
define('JAVAD_DISCLOSURE', 'این گفت‌وگو با یک دستیار هوش مصنوعی است، نه دکتر میربلوکی. پاسخ‌ها جایگزین ارزیابی تخصصی نیستند.');


// ── جای‌گذاری روی صفحه (برای هم‌زیستی با ماژول موجود) ────────────────
// side: left | right   — سمت ویجت شناور
// lift: پیکسل بالاتر از پایین صفحه — برای رد کردن از روی جغد
// suppress: سلکتورهایی که در صفحهٔ دستیار پنهان شوند (خالی = هیچ)
if (!defined('JAVAD_SIDE')) {
    define('JAVAD_SIDE', getenv('JAVAD_SIDE') ?: 'left');
}
if (!defined('JAVAD_LIFT_PX')) {
    define('JAVAD_LIFT_PX', (int)(getenv('JAVAD_LIFT_PX') ?: 0));
}
if (!defined('JAVAD_Z_INDEX')) {
    define('JAVAD_Z_INDEX', (int)(getenv('JAVAD_Z_INDEX') ?: 9998));
}
if (!defined('JAVAD_SUPPRESS_SELECTORS')) {
    define('JAVAD_SUPPRESS_SELECTORS', getenv('JAVAD_SUPPRESS_SELECTORS') ?: '');
}

// ── بانک دانش اختصاصی کلینیک ─────────────────────────────────────────
// فقط بخش‌هایی که «وضعیت: approved» و «منبع» دارند به مدل می‌رسند.
// خاموش کردن این پرچم، دستیار را به دانش عمومی مدل برمی‌گرداند —
// که برای اطلاعات اختصاصی کلینیک توصیه نمی‌شود.
if (!defined('JAVAD_KNOWLEDGE_ENABLED')) {
    define('JAVAD_KNOWLEDGE_ENABLED', filter_var(getenv('JAVAD_KNOWLEDGE_ENABLED') ?: '1', FILTER_VALIDATE_BOOLEAN));
}
if (!defined('JAVAD_KNOWLEDGE_MAX_SECTIONS')) {
    define('JAVAD_KNOWLEDGE_MAX_SECTIONS', (int)(getenv('JAVAD_KNOWLEDGE_MAX_SECTIONS') ?: 4));
}
// مسیر دلخواه فایل دانش (اختیاری — اگر هاست ساختار دیگری دارد)
if (!defined('JAVAD_KNOWLEDGE_FILE')) {
    define('JAVAD_KNOWLEDGE_FILE', getenv('JAVAD_KNOWLEDGE_FILE') ?: '');
}
if (!defined('JAVAD_KNOWLEDGE_MAX_CHARS')) {
    define('JAVAD_KNOWLEDGE_MAX_CHARS', (int)(getenv('JAVAD_KNOWLEDGE_MAX_CHARS') ?: 2400));
}

// ── بارگذاری موتور مدل ────────────────────────────────────────────────
// اگر هیچ نسخه‌ای پیدا نشود، به‌جای «خطای مرگبار ۵۰۰» یک موتور خاموش
// بارگذاری می‌شود تا صفحه‌های عیب‌یابی باز بمانند و پیام روشن بدهند.
if (JAVAD_LLM_DIR !== '') {
    require_once JAVAD_LLM_DIR . '/bootstrap.php';
} else {
    require_once JAVAD_ROOT . '/lib/llm-stub.php';
}
require_once JAVAD_ROOT . '/lib/knowledge.php';
require_once JAVAD_ROOT . '/lib/provider-test.php';
require_once JAVAD_ROOT . '/lib/system-prompt.php';
require_once JAVAD_ROOT . '/lib/risk.php';
require_once JAVAD_ROOT . '/lib/crisis-library.php';
require_once JAVAD_ROOT . '/lib/output-guard.php';
require_once JAVAD_ROOT . '/lib/store.php';
require_once JAVAD_ROOT . '/lib/settings.php';
require_once JAVAD_ROOT . '/lib/auth-bridge.php';
require_once JAVAD_ROOT . '/lib/csrf.php';
require_once JAVAD_ROOT . '/lib/rate-limit.php';
require_once JAVAD_ROOT . '/lib/pipeline.php';
require_once JAVAD_ROOT . '/lib/joma-bridge.php';
require_once JAVAD_ROOT . '/lib/coexistence.php';
require_once JAVAD_ROOT . '/lib/online.php';
