<?php
/**
 * Javad AI — Provider بومی Gemini
 * ---------------------------------------------------------------------
 * ⚠️ حفظ رفتار عیناً: آدرس، بدنه و کلیدِ در query همان نسخه قبلی است.
 * نکته: گذاشتن کلید در URL توسط لاگ‌های پروکسی ثبت می‌شود؛ در گزارش
 * به‌عنوان ریسک ثبت شده و در نسخه بعدی باید به هدر منتقل شود.
 */

declare(strict_types=1);

function llm_provider_gemini(array $req, array $cfg): array
{
    $started = microtime(true);
    $providerName = (string)($cfg['provider_name'] ?? 'gemini');
    $model = (string)($cfg['model'] ?? '');
    $base = llm_provider_base_url($providerName, $cfg);
    $key = (string)($cfg['api_key'] ?? '');

    if ($base === '' || $key === '') {
        return llm_response_error('misconfigured', 'Base URL یا کلید تنظیم نشده است.', false, [
            'provider' => $providerName, 'model' => $model,
        ]);
    }

    [$system, $rest] = llm_split_system($req['messages'] ?? []);

    $contents = [];
    foreach ($rest as $m) {
        $role = ($m['role'] === 'assistant') ? 'model' : 'user';
        $contents[] = ['role' => $role, 'parts' => [['text' => (string)$m['content']]]];
    }

    $bodyArr = [
        'contents' => $contents,
        'generationConfig' => [
            'temperature' => $req['temperature'] ?? 0.7,
            'maxOutputTokens' => (int)($req['max_tokens'] ?? 1024),
        ],
    ];
    if ($system !== '') {
        $bodyArr['system_instruction'] = ['parts' => [['text' => $system]]];
    }
    if (!empty($req['tools'])) {
        $bodyArr['tools'] = [['functionDeclarations' => array_map(static function ($t) {
            return [
                'name' => (string)$t['name'],
                'description' => (string)($t['description'] ?? ''),
                'parameters' => $t['parameters'] ?? ['type' => 'object', 'properties' => new stdClass()],
            ];
        }, $req['tools'])]];
    }

    $url = $base . '/models/' . rawurlencode($model) . ':generateContent?key=' . urlencode($key);
    $res = llm_http_post($url, [], (string)json_encode($bodyArr, JSON_UNESCAPED_UNICODE), max(1, (int)ceil(((int)($req['timeout_ms'] ?? 45000)) / 1000)));
    $lat = (int)round((microtime(true) - $started) * 1000);
    $base_out = ['provider' => $providerName, 'model' => $model, 'latency_ms' => $lat];

    if (!$res['ok'] || !is_array($res['data'])) {
        $code = llm_map_http_error((int)$res['code'], $res['error'] ?? '');
        return llm_response_error($code, 'پاسخ نامعتبر از سرویس (' . $res['code'] . ')', llm_error_retryable($code), $base_out);
    }

    $cand = (array)($res['data']['candidates'][0] ?? []);
    $parts = (array)($cand['content']['parts'] ?? []);
    $text = '';
    $calls = [];
    foreach ($parts as $p) {
        if (isset($p['text'])) {
            $text .= (string)$p['text'];
        }
        if (isset($p['functionCall'])) {
            $calls[] = [
                'name' => (string)($p['functionCall']['name'] ?? ''),
                'args' => (array)($p['functionCall']['args'] ?? []),
            ];
        }
    }

    if ($text === '' && $calls === []) {
        return llm_response_error('invalid_response', 'پاسخ خالی بود.', true, $base_out);
    }

    $usage = null;
    if (isset($res['data']['usageMetadata'])) {
        $u = (array)$res['data']['usageMetadata'];
        $usage = [
            'input_tokens' => $u['promptTokenCount'] ?? null,
            'output_tokens' => $u['candidatesTokenCount'] ?? null,
        ];
    }

    return llm_response_ok($base_out + [
        'text' => $text,
        'tool_calls' => $calls,
        'finish_reason' => (string)($cand['finishReason'] ?? 'stop'),
        'usage' => $usage,
    ]);
}
