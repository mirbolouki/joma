<?php
/**
 * Javad AI — قرارداد Provider
 * ---------------------------------------------------------------------
 * هر Provider یک تابع `llm_provider_<name>` است که:
 *   ورودی : (array $request قرارداد داخلی، array $config تنظیمات Provider)
 *   خروجی : (array $response قرارداد داخلی)
 *
 * Providerها «کور» هستند: هیچ‌کدام نمی‌دانند دیگری وجود دارد، هیچ‌کدام
 * منطق Javad AI را نمی‌شناسند و هیچ‌کدام تصمیم نمی‌گیرند که پاسخ «کافی»
 * است یا نه. آن تصمیم مال دروازه است.
 */

declare(strict_types=1);

/** فهرست Providerهای شناخته‌شده و توانایی‌هایشان (برای انتخاب هوشمند). */
function llm_provider_registry(): array
{
    return [
        'mock' => [
            'label' => 'آزمایشی (Mock)',
            'caps' => ['stream' => false, 'tools' => true, 'vision' => false],
            'needs_key' => false,
            'needs_base_url' => false,
            'fn' => 'llm_provider_mock',
        ],
        'openai_compatible' => [
            'label' => 'سازگار با OpenAI (چابکان، OpenAI، OpenRouter، …)',
            'caps' => ['stream' => true, 'tools' => true, 'vision' => true],
            'needs_key' => true,
            'needs_base_url' => true,
            'fn' => 'llm_provider_openai_compatible',
        ],
        'chabokan' => [
            'label' => 'چابکان (پیش‌تنظیم openai_compatible)',
            'caps' => ['stream' => true, 'tools' => true, 'vision' => true],
            'needs_key' => true,
            'needs_base_url' => false,
            'fn' => 'llm_provider_openai_compatible',
            'default_base_url' => 'https://ai.chabokan.net/v1',
        ],
        'gemini' => [
            'label' => 'Google Gemini (بومی)',
            'caps' => ['stream' => false, 'tools' => true, 'vision' => true],
            'needs_key' => true,
            'needs_base_url' => true,
            'fn' => 'llm_provider_gemini',
        ],
        'local' => [
            'label' => 'مدل محلی (Ollama / llama.cpp / LM Studio)',
            'caps' => ['stream' => true, 'tools' => true, 'vision' => false],
            'needs_key' => false,
            'needs_base_url' => true,
            'fn' => 'llm_provider_openai_compatible',
        ],
    ];
}

function llm_provider_known(string $name): bool
{
    return isset(llm_provider_registry()[$name]);
}

/**
 * آیا این Provider با این تنظیمات «قابل استفاده» است؟
 * این تابع چیزی به شبکه نمی‌فرستد — فقط پیکربندی را می‌سنجد.
 */
function llm_provider_ready(string $name, array $cfg): bool
{
    $reg = llm_provider_registry();
    if (!isset($reg[$name])) {
        return false;
    }
    $spec = $reg[$name];
    if (!empty($spec['needs_key']) && trim((string)($cfg['api_key'] ?? '')) === '') {
        return false;
    }
    if (!empty($spec['needs_base_url']) && trim((string)($cfg['base_url'] ?? '')) === '') {
        return false;
    }
    return true;
}

/** آدرس نهایی Base URL با در نظر گرفتن پیش‌تنظیم Provider. */
function llm_provider_base_url(string $name, array $cfg): string
{
    $reg = llm_provider_registry();
    $url = trim((string)($cfg['base_url'] ?? ''));
    if ($url === '' && isset($reg[$name]['default_base_url'])) {
        $url = (string)$reg[$name]['default_base_url'];
    }
    return rtrim($url, '/');
}

/**
 * نقشه خطا: هر Provider خطای بومی خود را به یکی از این کدها تبدیل می‌کند.
 * دروازه فقط این کدها را می‌شناسد و بر اساس `retryable` تصمیم می‌گیرد.
 */
function llm_error_map(): array
{
    return [
        'network' => 'خطای شبکه یا DNS',
        'timeout' => 'مهلت درخواست تمام شد',
        'auth' => 'کلید نامعتبر یا منقضی',
        'rate_limit' => 'محدودیت نرخ درخواست',
        'quota' => 'اعتبار یا سهمیه تمام شده',
        'bad_request' => 'درخواست نامعتبر',
        'model_unavailable' => 'مدل در دسترس نیست',
        'server_error' => 'خطای سمت Provider',
        'invalid_response' => 'پاسخ قابل تفسیر نبود',
        'misconfigured' => 'تنظیمات Provider ناقص است',
        'unsupported' => 'قابلیت پشتیبانی نمی‌شود',
    ];
}

/**
 * آیا این خطا ارزش تلاش دوباره دارد؟
 * ⚠️ فقط خطاهای گذرا. خطای اعتبارسنجی یا کلید هرگز تکرار نمی‌شود،
 * چون تکرار بی‌فایده است و در بدترین حالت Tool Call را دوبار اجرا می‌کند.
 */
function llm_error_retryable(string $code): bool
{
    return in_array($code, ['network', 'timeout', 'rate_limit', 'server_error', 'model_unavailable'], true);
}

/**
 * دلیل دقیق «آماده نبودن» یک Provider — برای ثبت در fallback_reason.
 * هیچ‌گاه فقط «کار نکرد» نمی‌گوییم؛ همیشه دلیل مشخص.
 */
function llm_not_ready_reason(string $name, array $cfg): string
{
    $reg = llm_provider_registry();
    if (!isset($reg[$name])) {
        return 'provider_unknown';
    }
    $spec = $reg[$name];
    if (!empty($spec['needs_key']) && trim((string)($cfg['api_key'] ?? '')) === '') {
        return 'missing_api_key';
    }
    if (!empty($spec['needs_base_url']) && trim((string)($cfg['base_url'] ?? '')) === '') {
        return 'missing_base_url';
    }
    return 'not_ready';
}
