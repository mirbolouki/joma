<?php
/**
 * Javad AI — Provider سازگار با OpenAI Chat Completions
 * ---------------------------------------------------------------------
 * این یک Provider است، نه «چابکان». چابکان فقط یک Base URL است.
 * همان کد برای OpenAI، OpenRouter، DeepSeek، Qwen، Together، Ollama و
 * هر سرویس سازگار دیگر کار می‌کند.
 *
 * ⚠️ حفظ رفتار: ساختار بدنه، هدر و ترتیب فیلدها همان چیزی است که در
 * نسخه قبلی ai_complete() بود تا خروجی تغییر نکند.
 */

declare(strict_types=1);

function llm_provider_openai_compatible(array $req, array $cfg): array
{
    $started = microtime(true);
    $providerName = (string)($cfg['provider_name'] ?? 'openai_compatible');
    $model = (string)($cfg['model'] ?? '');
    $base = llm_provider_base_url($providerName, $cfg);
    $key = (string)($cfg['api_key'] ?? '');

    if ($base === '') {
        return llm_response_error('misconfigured', 'Base URL تنظیم نشده است.', false, [
            'provider' => $providerName, 'model' => $model,
        ]);
    }

    $url = $base . '/chat/completions';
    $body = [
        'model' => $model,
        'messages' => llm_to_openai_messages($req['messages'] ?? []),
        'temperature' => $req['temperature'] ?? 0.7,
        'max_tokens' => (int)($req['max_tokens'] ?? 1024),
    ];

    // ابزارها فقط اگر تعریف شده باشند (سازگاری با سرویس‌هایی که پشتیبانی نمی‌کنند)
    if (!empty($req['tools'])) {
        $body['tools'] = llm_tools_to_openai($req['tools']);
        $body['tool_choice'] = 'auto';
    }

    $json = json_encode($body, JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        return llm_response_error('bad_request', 'ساخت بدنه JSON ناموفق بود.', false, [
            'provider' => $providerName, 'model' => $model,
        ]);
    }

    $headers = [];
    if ($key !== '') {
        $headers[] = 'Authorization: Bearer ' . $key;
    }

    $timeoutSec = max(1, (int)ceil(((int)($req['timeout_ms'] ?? 45000)) / 1000));
    $res = llm_http_post($url, $headers, $json, $timeoutSec);
    $lat = (int)round((microtime(true) - $started) * 1000);

    $base_out = ['provider' => $providerName, 'model' => $model, 'latency_ms' => $lat];

    if (!$res['ok']) {
        $code = llm_map_http_error((int)$res['code'], $res['error'] ?? '');
        $msg = (string)($res['data']['error']['message'] ?? ($res['error'] ?? ('پاسخ نامعتبر (' . $res['code'] . ')')));
        return llm_response_error($code, $msg, llm_error_retryable($code), $base_out);
    }
    if (!is_array($res['data'])) {
        return llm_response_error('invalid_response', 'بدنه پاسخ JSON معتبر نبود.', true, $base_out);
    }

    $data = $res['data'];
    $choice = $data['choices'][0] ?? [];
    $msg = (array)($choice['message'] ?? []);
    $text = (string)($msg['content'] ?? '');
    $toolCalls = (array)($msg['tool_calls'] ?? []);

    if ($text === '' && $toolCalls === []) {
        return llm_response_error('invalid_response', 'پاسخ خالی بود.', true, $base_out + [
            'usage' => $data['usage'] ?? null,
        ]);
    }

    return llm_response_ok($base_out + [
        'text' => $text,
        'tool_calls' => $toolCalls,
        'finish_reason' => (string)($choice['finish_reason'] ?? 'stop'),
        'usage' => $data['usage'] ?? null,
    ]);
}

/** ترجمه پیام‌های داخلی به قالب OpenAI. */
function llm_to_openai_messages(array $messages): array
{
    $out = [];
    foreach ($messages as $m) {
        $role = (string)($m['role'] ?? 'user');
        $item = ['role' => $role, 'content' => (string)($m['content'] ?? '')];
        if ($role === 'tool' && !empty($m['tool_call_id'])) {
            $item['tool_call_id'] = (string)$m['tool_call_id'];
        }
        if ($role === 'assistant' && !empty($m['tool_calls'])) {
            $item['tool_calls'] = array_map(static function ($tc) {
                return [
                    'id' => (string)($tc['id'] ?? ''),
                    'type' => 'function',
                    'function' => [
                        'name' => (string)($tc['name'] ?? ''),
                        'arguments' => is_string($tc['arguments_raw'] ?? null)
                            ? $tc['arguments_raw']
                            : json_encode($tc['arguments'] ?? [], JSON_UNESCAPED_UNICODE),
                    ],
                ];
            }, (array)$m['tool_calls']);
        }
        $out[] = $item;
    }
    return $out;
}

/** ترجمه ابزارهای داخلی به قالب OpenAI. */
function llm_tools_to_openai(array $tools): array
{
    return array_map(static function ($t) {
        return [
            'type' => 'function',
            'function' => [
                'name' => (string)$t['name'],
                'description' => (string)($t['description'] ?? ''),
                'parameters' => $t['parameters'] ?? ['type' => 'object', 'properties' => new stdClass()],
            ],
        ];
    }, $tools);
}

/** نگاشت کد HTTP به کد خطای داخلی. */
function llm_map_http_error(int $status, string $netError = ''): string
{
    if ($status === 0) {
        if (stripos($netError, 'timed out') !== false || stripos($netError, 'timeout') !== false) {
            return 'timeout';
        }
        return 'network';
    }
    if ($status === 401 || $status === 403) {
        return 'auth';
    }
    if ($status === 402) {
        return 'quota';
    }
    if ($status === 404) {
        return 'model_unavailable';
    }
    if ($status === 408) {
        return 'timeout';
    }
    if ($status === 429) {
        return 'rate_limit';
    }
    if ($status >= 500) {
        return 'server_error';
    }
    if ($status >= 400) {
        return 'bad_request';
    }
    return 'invalid_response';
}
