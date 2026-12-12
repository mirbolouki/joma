<?php
/**
 * Javad AI — Provider آزمایشی (Mock)
 * ---------------------------------------------------------------------
 * برای آزمون استقلال. هیچ شبکه‌ای مصرف نمی‌کند، هیچ هزینه‌ای ندارد.
 *
 * رفتار قابل‌تنظیم از طریق $config:
 *   mock_text      : متن پاسخ (پیش‌فرض: پژواک آخرین پیام کاربر)
 *   mock_fail      : کد خطای شبیه‌سازی‌شده ('timeout', 'auth', …)
 *   mock_fail_times: چند بار اول خطا بدهد (برای آزمون retry)
 *   mock_tool_call : نام ابزاری که باید فراخوانی شود
 *   mock_usage     : ['input_tokens'=>..,'output_tokens'=>..] یا null
 *   mock_state     : آرایه مرجع برای شمارش فراخوانی‌ها (by ref با '&')
 */
declare(strict_types=1);

function llm_provider_mock(array $req, array $cfg): array
{
    $started = microtime(true);
    $name = 'mock';

    // شمارش فراخوانی‌ها برای آزمون «اجرای دوباره ناخواسته»
    if (isset($cfg['mock_state']) && is_array($cfg['mock_state'])) {
        $GLOBALS['__llm_mock_calls'] = ($GLOBALS['__llm_mock_calls'] ?? 0) + 1;
    }
    $callNo = (int)($GLOBALS['__llm_mock_calls'] ?? 1);

    // شبیه‌سازی خطای گذرا با احتمال/تعداد مشخص
    $fail = (string)($cfg['mock_fail'] ?? '');
    if ($fail !== '') {
        $times = (int)($cfg['mock_fail_times'] ?? 999);
        if ($callNo <= $times) {
            $lat = (int)round((microtime(true) - $started) * 1000);
            return llm_response_error($fail, 'خطای شبیه‌سازی‌شده: ' . $fail, llm_error_retryable($fail), [
                'provider' => $name,
                'model' => (string)($cfg['model'] ?? 'mock-1'),
                'latency_ms' => $lat,
            ]);
        }
    }

    $msgs = $req['messages'] ?? [];
    $lastUser = '';
    foreach ($msgs as $m) {
        if (($m['role'] ?? '') === 'user') {
            $lastUser = (string)$m['content'];
        }
    }

    $text = isset($cfg['mock_text'])
        ? (string)$cfg['mock_text']
        : 'پاسخ آزمایشی به: ' . mb_substr($lastUser, 0, 40, 'UTF-8');

    $toolCalls = [];
    if (!empty($cfg['mock_tool_call'])) {
        $toolCalls[] = [
            'id' => 'call_mock_1',
            'name' => (string)$cfg['mock_tool_call'],
            'arguments' => (array)($cfg['mock_tool_args'] ?? []),
        ];
    }

    return llm_response_ok([
        'text' => $text,
        'tool_calls' => $toolCalls,
        'finish_reason' => $toolCalls ? 'tool_calls' : 'stop',
        'usage' => array_key_exists('mock_usage', $cfg) ? $cfg['mock_usage'] : ['input_tokens' => 12, 'output_tokens' => 8],
        'provider' => $name,
        'model' => (string)($cfg['model'] ?? 'mock-1'),
        'latency_ms' => (int)round((microtime(true) - $started) * 1000),
    ]);
}

/** بازنشانی شمارنده فراخوانی Mock — برای شروع هر آزمون. */
function llm_mock_reset(): void
{
    $GLOBALS['__llm_mock_calls'] = 0;
}
