<?php
/**
 * JOMA Studio — پیکربندی مرکزی
 * ---------------------------------------------------------------------
 * این فایل فقط پیش‌فرض‌ها را تعیین می‌کند. کلیدهای محرمانه را در
 * config.local.php (کنار همین فایل) بگذارید؛ آن فایل در .gitignore است
 * و هرگز نباید در مخزن یا سمت مرورگر قرار بگیرد.
 */

declare(strict_types=1);

date_default_timezone_set('Asia/Tehran');

if (!defined('JOMA_PANEL')) {
    define('JOMA_PANEL', true);
}

define('JOMA_APP_NAME', 'استودیوی هوشمند جوما');
define('JOMA_VERSION', '1.0.0');
define('JOMA_ROOT', __DIR__);
define('JOMA_DATA', getenv('JOMA_DATA_DIR') ?: JOMA_ROOT . '/data');
define('JOMA_TIMEZONE', 'Asia/Tehran');

// ---- مسیر نصب روی ساب‌دامین (بدون اسلش انتهایی) ----
define('JOMA_BASE_URL', rtrim((string)(getenv('JOMA_BASE_URL') ?: ''), '/'));

// ---- نگهداری داده‌ها ----
define('JOMA_BACKUP_KEEP', 30);          // تعداد نسخه‌های پشتیبان هر رکورد
define('JOMA_MAX_JSON_BYTES', 4194304);  // سقف اندازه هر فایل داده (۴ مگابایت)

// ---- امنیت ----
define('JOMA_SESSION_NAME', 'joma_studio_sid');
define('JOMA_LOGIN_MAX_ATTEMPTS', 6);    // تعداد تلاش ناموفق پیش از قفل موقت
define('JOMA_LOGIN_LOCK_MINUTES', 15);

// ---- موتور هوش مصنوعی ----
// حالت‌های مجاز: offline | custom | openai | gemini
// offline = موتور قالب‌محور داخلی (بدون اینترنت، بدون هزینه)
define('JOMA_AI_MODE', getenv('JOMA_AI_MODE') ?: 'offline');
define('JOMA_AI_BASE_URL', getenv('JOMA_AI_BASE_URL') ?: 'https://api.openai.com/v1');
define('JOMA_AI_MODEL', getenv('JOMA_AI_MODEL') ?: 'gpt-4o-mini');
define('JOMA_AI_API_KEY', getenv('JOMA_AI_API_KEY') ?: '');
define('JOMA_AI_TIMEOUT', (int)(getenv('JOMA_AI_TIMEOUT') ?: 45));
define('JOMA_AI_MAX_TOKENS', (int)(getenv('JOMA_AI_MAX_TOKENS') ?: 1800));

// ---- موتور تولید تصویر ----
// modes: none | svg | custom  (svg = رندر برداری محلی از هویت برند)
define('JOMA_IMAGE_MODE', getenv('JOMA_IMAGE_MODE') ?: 'svg');
define('JOMA_IMAGE_BASE_URL', getenv('JOMA_IMAGE_BASE_URL') ?: '');
define('JOMA_IMAGE_API_KEY', getenv('JOMA_IMAGE_API_KEY') ?: '');
define('JOMA_IMAGE_MODEL', getenv('JOMA_IMAGE_MODEL') ?: '');

// ---- تحلیل سئو ----
// واکشی آدرس‌های خارجی به‌صورت پیش‌فرض خاموش است (فقط تحلیل HTML ورودی).
define('JOMA_SEO_ALLOW_FETCH', filter_var(getenv('JOMA_SEO_ALLOW_FETCH') ?: '0', FILTER_VALIDATE_BOOLEAN));
define('JOMA_SEO_FETCH_HOSTS', 'mirbolouki.com,www.mirbolouki.com,test.mirbolouki.com,joma.mirbolouki.com');
define('JOMA_SEO_FETCH_TIMEOUT', 8);
define('JOMA_SEO_FETCH_MAX_BYTES', 1572864);

// ---- پیش‌نمایش محلی برای ارائه/demo ----
// فقط وقتی JOMA_PREVIEW=1 باشد فعال است. روی سرور واقعی این متغیر را
// تنظیم نکنید؛ در آن حالت ورود با نام کاربری و رمز الزامی است.
define('JOMA_PREVIEW', getenv('JOMA_PREVIEW') === '1');

// فایل محلی (اختیاری) — اولویت بالاتر از متغیرهای محیطی
$__local = __DIR__ . '/config.local.php';
if (is_file($__local)) {
    require $__local;
}
unset($__local);

// ---- دروازه مدل (AI Gateway) ----
// Provider اصلی. مقادیر مجاز: offline | mock | openai_compatible | chabokan | gemini | local
// اگر خالی بماند، از JOMA_AI_MODE مشتق می‌شود (سازگاری عقب‌رو).
define('JOMA_LLM_PROVIDER', getenv('JOMA_LLM_PROVIDER') ?: '');
// فهرست Providerهای جایگزین، جداشده با کاما — مثلاً «local,mock»
define('JOMA_LLM_FALLBACKS', getenv('JOMA_LLM_FALLBACKS') ?: '');
// تعداد تلاش دوباره برای خطاهای گذرا (شبکه، timeout، 429، 5xx)
define('JOMA_LLM_MAX_RETRIES', (int)(getenv('JOMA_LLM_MAX_RETRIES') ?: 1));
// آدرس مدل محلی (Ollama / llama.cpp / LM Studio)
define('JOMA_LLM_LOCAL_URL', getenv('JOMA_LLM_LOCAL_URL') ?: 'http://127.0.0.1:11434/v1');
define('JOMA_LLM_LOCAL_MODEL', getenv('JOMA_LLM_LOCAL_MODEL') ?: '');
// پروفایل پالایش داده پیش از ارسال: strict | standard | minimal | off
define('JOMA_LLM_REDACTOR', getenv('JOMA_LLM_REDACTOR') ?: 'strict');
