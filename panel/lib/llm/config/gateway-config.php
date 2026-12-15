<?php
/**
 * Javad AI — پیکربندی دروازه
 * ---------------------------------------------------------------------
 * Provider و مدل از اینجا انتخاب می‌شوند، نه از داخل منطق Javad AI.
 * تغییر Provider = تغییر این آرایه یا متغیر محیطی. هیچ خطی از منطق
 * تغییر نمی‌کند.
 *
 * 🔐 کلیدها هرگز اینجا نوشته نمی‌شوند. فقط از env یا config.local.php
 *    خوانده می‌شوند (که در .gitignore است).
 */

declare(strict_types=1);

/**
 * پیکربندی دروازه از متغیرهای محیطی.
 *
 * متغیرهای جدید (همه اختیاری — پیش‌فرض‌ها رفتار قبلی را حفظ می‌کنند):
 *   JOMA_LLM_PROVIDER        : mock | openai_compatible | chabokan | gemini | local
 *   JOMA_LLM_FALLBACKS       : فهرست جداشده با کاما، مثلاً "local,mock"
 *   JOMA_LLM_MAX_RETRIES     : تعداد تلاش دوباره برای خطاهای گذرا (پیش‌فرض ۱)
 *   JOMA_LLM_RETRY_DELAY_MS  : تأخیر پایه بین تلاش‌ها (پیش‌فرض ۲۵۰)
 *   JOMA_LLM_STREAM          : 1 برای فعال‌کردن درخواست استریم
 *
 * متغیرهای قبلی (سازگاری کامل):
 *   JOMA_AI_MODE, JOMA_AI_BASE_URL, JOMA_AI_MODEL, JOMA_AI_API_KEY,
 *   JOMA_AI_TIMEOUT, JOMA_AI_MAX_TOKENS
 */
function llm_config(): array
{
    $env = static function (string $k, string $d = ''): string { return (string)(getenv($k) ?: $d); };

    // ── نگاشت سازگاری: JOMA_AI_MODE قدیمی → نام Provider جدید
    $legacyMode = defined('JOMA_AI_MODE') ? (string)JOMA_AI_MODE : $env('JOMA_AI_MODE', 'offline');
    // اولویت: ثابت تعریف‌شده در config.php ← متغیر محیطی
    $provider = defined('JOMA_LLM_PROVIDER') ? (string)JOMA_LLM_PROVIDER : $env('JOMA_LLM_PROVIDER', '');
    if ($provider === '') {
        switch ($legacyMode) {
            case 'gemini':
                $provider = 'gemini';
                break;
            case 'openai':
            case 'custom':
                $provider = 'openai_compatible';
                break;
            case 'offline':
            default:
                $provider = 'offline'; // موتور محلی — هیچ Provider لازم نیست
                break;
        }
    }

    $baseUrl = defined('JOMA_AI_BASE_URL') ? (string)JOMA_AI_BASE_URL : $env('JOMA_AI_BASE_URL', '');
    $model = defined('JOMA_AI_MODEL') ? (string)JOMA_AI_MODEL : $env('JOMA_AI_MODEL', '');
    $key = defined('JOMA_AI_API_KEY') ? (string)JOMA_AI_API_KEY : $env('JOMA_AI_API_KEY', '');
    $timeout = defined('JOMA_AI_TIMEOUT') ? (int)JOMA_AI_TIMEOUT : (int)$env('JOMA_AI_TIMEOUT', '45');
    $maxTokens = defined('JOMA_AI_MAX_TOKENS') ? (int)JOMA_AI_MAX_TOKENS : (int)$env('JOMA_AI_MAX_TOKENS', '1800');

    $fbRaw = defined('JOMA_LLM_FALLBACKS') ? (string)JOMA_LLM_FALLBACKS : $env('JOMA_LLM_FALLBACKS', '');
    $fallbacks = array_values(array_filter(array_map('trim', explode(',', $fbRaw))));

    // پروفایل پالایش پیش از ارسال: strict | standard | minimal | off
    $redactorProfile = defined('JOMA_LLM_REDACTOR') ? (string)JOMA_LLM_REDACTOR : $env('JOMA_LLM_REDACTOR', 'strict');

    $maxRetries = defined('JOMA_LLM_MAX_RETRIES') ? (int)JOMA_LLM_MAX_RETRIES : (int)$env('JOMA_LLM_MAX_RETRIES', '1');
    $localUrl = defined('JOMA_LLM_LOCAL_URL') ? (string)JOMA_LLM_LOCAL_URL : $env('JOMA_LLM_LOCAL_URL', 'http://127.0.0.1:11434/v1');
    $localModel = defined('JOMA_LLM_LOCAL_MODEL') ? (string)JOMA_LLM_LOCAL_MODEL : $env('JOMA_LLM_LOCAL_MODEL', '');

    return [
        'provider' => $provider,
        'fallbacks' => $fallbacks,
        'max_retries' => max(0, $maxRetries),
        'retry_delay_ms' => max(0, (int)$env('JOMA_LLM_RETRY_DELAY_MS', '250')),
        'stream' => $env('JOMA_LLM_STREAM', '0') === '1',
        'redactor_profile' => $redactorProfile,
        'providers' => [
            'openai_compatible' => [
                'base_url' => $baseUrl,
                'model' => $model,
                'api_key' => $key,
                'timeout_ms' => $timeout * 1000,
                'max_tokens' => $maxTokens,
            ],
            'chabokan' => [
                'base_url' => $baseUrl !== '' ? $baseUrl : 'https://ai.chabokan.net/v1',
                'model' => $model,
                'api_key' => $key,
                'timeout_ms' => $timeout * 1000,
                'max_tokens' => $maxTokens,
            ],
            'gemini' => [
                'base_url' => $baseUrl !== '' ? $baseUrl : 'https://generativelanguage.googleapis.com/v1beta',
                'model' => $model,
                'api_key' => $key,
                'timeout_ms' => $timeout * 1000,
                'max_tokens' => $maxTokens,
            ],
            'local' => [
                'base_url' => $localUrl,
                'model' => $localModel,
                'api_key' => '',
                'timeout_ms' => $timeout * 1000,
                'max_tokens' => $maxTokens,
            ],
            'mock' => [
                'model' => 'mock-1',
                'timeout_ms' => $timeout * 1000,
                'max_tokens' => $maxTokens,
            ],
        ],
    ];
}

/**
 * آیا مدل بیرونی فعال است؟ (سازگاری با ai_live() قبلی)
 * ⚠️ فقط پیکربندی را می‌سنجد — به شبکه نمی‌رود.
 */
function llm_live(array $cfg): bool
{
    if (($cfg['provider'] ?? 'offline') === 'offline') {
        return false;
    }
    $p = (string)$cfg['provider'];
    return llm_provider_ready($p, (array)($cfg['providers'][$p] ?? []));
}
