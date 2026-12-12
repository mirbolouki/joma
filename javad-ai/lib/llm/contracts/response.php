<?php
/**
 * Javad AI — قرارداد داخلی پاسخ مدل
 * ---------------------------------------------------------------------
 * همه Providerها باید خروجی خود را به این ساختار «یکسان‌سازی» کنند.
 * کد Javad AI فقط این شکل را می‌شناسد.
 */

declare(strict_types=1);

/**
 * ساخت پاسخ استاندارد.
 *
 * فیلدهای حیاتی:
 *  ok        : آیا پاسخ قابل استفاده است (نه فقط HTTP 200)
 *  error     : ['code'=>string,'message'=>string,'retryable'=>bool]
 *  usage     : فقط از داده واقعی Provider؛ اگر نبود، مقادیر null می‌مانند
 *  tool_calls: قالب داخلی (نه قالب Provider)
 */
function llm_response_ok(array $p): array
{
    return [
        'ok' => true,
        'text' => (string)($p['text'] ?? ''),
        'tool_calls' => llm_normalize_tool_calls($p['tool_calls'] ?? []),
        'finish_reason' => (string)($p['finish_reason'] ?? 'stop'),
        'usage' => llm_usage($p['usage'] ?? null),
        'provider' => (string)($p['provider'] ?? ''),
        'model' => (string)($p['model'] ?? ''),
        'latency_ms' => (int)($p['latency_ms'] ?? 0),
        'attempts' => (int)($p['attempts'] ?? 1),
        'execution_mode' => (string)($p['execution_mode'] ?? 'live'),
        'fallback_reason' => $p['fallback_reason'] ?? null,
        'error' => null,
        'raw_meta' => (array)($p['raw_meta'] ?? []),
    ];
}

function llm_response_error(string $code, string $message, bool $retryable, array $p = []): array
{
    return [
        'ok' => false,
        'text' => '',
        'tool_calls' => [],
        'finish_reason' => 'error',
        'usage' => llm_usage($p['usage'] ?? null),
        'provider' => (string)($p['provider'] ?? ''),
        'model' => (string)($p['model'] ?? ''),
        'latency_ms' => (int)($p['latency_ms'] ?? 0),
        'attempts' => (int)($p['attempts'] ?? 1),
        'execution_mode' => (string)($p['execution_mode'] ?? 'live'),
        'fallback_reason' => $p['fallback_reason'] ?? null,
        'error' => ['code' => $code, 'message' => $message, 'retryable' => $retryable],
        'raw_meta' => (array)($p['raw_meta'] ?? []),
    ];
}

/**
 * توکن‌ها فقط از داده واقعی. اگر Provider عدد نداده باشد، null می‌ماند.
 * ⚠️ هرگز صفر جعل نمی‌شود — صفر یعنی «اندازه‌گیری شد و صفر بود».
 */
function llm_usage(?array $u): array
{
    if ($u === null) {
        return ['input_tokens' => null, 'output_tokens' => null, 'reported' => false];
    }
    $in = isset($u['input_tokens']) ? (int)$u['input_tokens'] : (isset($u['prompt_tokens']) ? (int)$u['prompt_tokens'] : null);
    $out = isset($u['output_tokens']) ? (int)$u['output_tokens'] : (isset($u['completion_tokens']) ? (int)$u['completion_tokens'] : null);
    return [
        'input_tokens' => $in,
        'output_tokens' => $out,
        'reported' => $in !== null || $out !== null,
    ];
}

/** یکسان‌سازی قالب ابزار: هر Provider چیزی بدهد، خروجی همیشه یکی است. */
function llm_normalize_tool_calls(array $calls): array
{
    $out = [];
    foreach ($calls as $c) {
        // قالب OpenAI: {id, type, function:{name, arguments}}
        if (isset($c['function'])) {
            $out[] = [
                'id' => (string)($c['id'] ?? ''),
                'name' => (string)($c['function']['name'] ?? ''),
                'arguments' => llm_decode_arguments($c['function']['arguments'] ?? ''),
                'arguments_raw' => is_string($c['function']['arguments'] ?? null) ? $c['function']['arguments'] : json_encode($c['function']['arguments'] ?? []),
            ];
            continue;
        }
        // قالب Gemini: {name, args} — فقط وقتی کليد arguments وجود ندارد
        // تا با قالب داخلی (name+arguments) اشتباه نشود
        if ((isset($c['name']) || isset($c['args'])) && !isset($c['arguments'])) {
            $out[] = [
                'id' => (string)($c['id'] ?? ''),
                'name' => (string)($c['name'] ?? ''),
                'arguments' => is_array($c['args'] ?? null) ? $c['args'] : [],
                'arguments_raw' => json_encode($c['args'] ?? [], JSON_UNESCAPED_UNICODE),
            ];
            continue;
        }
        // قالب داخلی از پیش یکسان‌سازی‌شده
        if (isset($c['arguments']) || isset($c['arguments_raw'])) {
            $out[] = [
                'id' => (string)($c['id'] ?? ''),
                'name' => (string)($c['name'] ?? ''),
                'arguments' => is_array($c['arguments'] ?? null) ? $c['arguments'] : llm_decode_arguments($c['arguments_raw'] ?? ''),
                'arguments_raw' => (string)($c['arguments_raw'] ?? json_encode($c['arguments'] ?? [])),
            ];
        }
    }
    return $out;
}

function llm_decode_arguments($raw): array
{
    if (is_array($raw)) {
        return $raw;
    }
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }
    $d = json_decode($raw, true);
    return is_array($d) ? $d : [];
}
