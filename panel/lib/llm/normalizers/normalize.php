<?php
/**
 * Javad AI — نرمال‌سازها
 * ---------------------------------------------------------------------
 * ترجمه بین قالب داخلی و قالب‌های بیرونی. Providerها نباید منطق ترجمه
 * داشته باشند؛ فقط این فایل را صدا می‌زنند.
 */

declare(strict_types=1);

/** ساخت درخواست ساده تک‌پیامی (سازگاری با ai_complete قبلی). */
function llm_simple_request(string $system, string $user, int $maxTokens, array $extra = []): array
{
    $messages = [];
    if ($system !== '') {
        $messages[] = ['role' => 'system', 'content' => $system];
    }
    $messages[] = ['role' => 'user', 'content' => $user];
    return llm_request($messages, array_merge([
        'max_tokens' => $maxTokens,
        'temperature' => 0.7,
    ], $extra));
}

/** استخراج متن نهایی از پاسخ، با پیش‌فرض خالی. */
function llm_text_of(array $response): string
{
    return (string)($response['text'] ?? '');
}

/** آیا پاسخ «قابل استفاده» است؟ ok و متن یا tool_call داشته باشد. */
function llm_usable(array $response): bool
{
    if (empty($response['ok'])) {
        return false;
    }
    return llm_text_of($response) !== '' || !empty($response['tool_calls']);
}

/**
 * پاکسازی متن برای لاگ: هر رقمی با * جایگزین می‌شود.
 * ⚠️ در حالت عادی حتی این هم لاگ نمی‌شود — فقط برای عیب‌یابی صریح.
 */
function llm_redact_for_log(string $text): string
{
    $t = preg_replace('/[0-9۰-۹٠-٩]{3,}/u', '***', $text) ?? $text;
    return mb_substr($t, 0, 80, 'UTF-8');
}
