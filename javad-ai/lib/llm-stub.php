<?php
/**
 * Javad AI — موتور مدل خاموش (Fallback)
 * ---------------------------------------------------------------------
 * فقط وقتی بارگذاری می‌شود که هیچ نسخه‌ای از Gateway پیدا نشود.
 *
 * چرا؟ بدون این فایل، یک فایل گمشده در نصب یعنی «خطای ۵۰۰» برای مالک
 * سایت و هیچ توضیحی. با این فایل، صفحه‌های عیب‌یابی باز می‌مانند و
 * دقیقاً می‌گویند چه چیزی کم است؛ و گفت‌وگو با پیام صریح «اتصال
 * برقرار نیست» بسته می‌شود — هرگز پاسخ ساختگی نمی‌دهد.
 *
 * ⚠️ این یک موتور جایگزین نیست. هیچ پاسخی تولید نمی‌کند.
 */

declare(strict_types=1);

/** تنظیمات خالی — هیچ کلیدی وجود ندارد. */
function llm_config(): array
{
    return [
        'provider' => 'offline',
        'providers' => [],
        'max_retries' => 0,
        'fallbacks' => [],
    ];
}

/** آیا اتصال زنده است؟ هرگز — چون موتوری وجود ندارد. */
function llm_live(array $cfg): bool
{
    return false;
}

/** ساخت درخواست — فقط برای اینکه امضای توابع موجود باشد. */
function llm_request(array $messages, array $opts = []): array
{
    return [
        'messages' => $messages,
        'tools' => [],
        'max_tokens' => (int)($opts['max_tokens'] ?? 1024),
        'temperature' => (float)($opts['temperature'] ?? 0.7),
        'timeout_ms' => (int)($opts['timeout_ms'] ?? 45000),
        'stream' => false,
        'metadata' => (array)($opts['metadata'] ?? []),
    ];
}

/**
 * فراخوانی — همیشه شکست صریح، با کد خطای قابل تشخیص.
 * هرگز متن ساختگی برنمی‌گرداند.
 */
function llm_call(array $request, ?array $cfg = null, array $hooks = []): array
{
    return [
        'ok' => false,
        'text' => '',
        'provider' => '',
        'model' => '',
        'latency_ms' => 0,
        'attempts' => 0,
        'execution_mode' => 'none',
        'error' => [
            'code' => 'engine_missing',
            'message' => 'موتور مدل روی سرور نصب نشده است.',
            'retryable' => false,
        ],
        'fallback_reason' => [
            'primary_provider' => 'offline',
            'primary_failure' => ['reason' => 'engine_missing'],
            'served_by' => null,
        ],
    ];
}
