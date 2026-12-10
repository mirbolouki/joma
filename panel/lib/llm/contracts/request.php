<?php
/**
 * Javad AI — قرارداد داخلی درخواست به مدل
 * ---------------------------------------------------------------------
 * این قرارداد «مالکیت منطق» را به کلینیک می‌دهد: کد Javad AI فقط با این
 * ساختار کار می‌کند و هیچ‌گاه ساختار اختصاصی یک Provider را نمی‌بیند.
 *
 * قواعد:
 *  • همه‌چیز آرایه است (PHP 8.x، بدون وابستگی به کلاس‌های اختصاصی).
 *  • هیچ فیلد این قرارداد «اجباری برای Provider» نیست — هر Provider فقط
 *    بخشی را که پشتیبانی می‌کند می‌خواند و بقیه را نادیده می‌گیرد.
 *  • فیلدهای ناشناخته حفظ می‌شوند (forward-compatible).
 */

declare(strict_types=1);

const LLM_ROLES = ['system', 'user', 'assistant', 'tool'];

/**
 * ساخت یک درخواست داخلی معتبر.
 *
 * @param array $messages [['role'=>'user','content'=>'...'], ...]
 * @param array $opts     کلیدهای اختیاری: tools, max_tokens, temperature,
 *                        timeout_ms, stream, metadata
 */
function llm_request(array $messages, array $opts = []): array
{
    $normalized = [];
    foreach ($messages as $m) {
        $role = (string)($m['role'] ?? 'user');
        if (!in_array($role, LLM_ROLES, true)) {
            $role = 'user';
        }
        $normalized[] = [
            'role' => $role,
            'content' => (string)($m['content'] ?? ''),
            // tool_call_id فقط برای role=tool
            'tool_call_id' => isset($m['tool_call_id']) ? (string)$m['tool_call_id'] : null,
            // tool_calls فقط برای role=assistant
            'tool_calls' => isset($m['tool_calls']) && is_array($m['tool_calls']) ? $m['tool_calls'] : null,
            'name' => isset($m['name']) ? (string)$m['name'] : null,
        ];
    }

    return [
        'messages' => $normalized,
        'tools' => llm_normalize_tools($opts['tools'] ?? []),
        'max_tokens' => (int)($opts['max_tokens'] ?? 1024),
        'temperature' => (float)($opts['temperature'] ?? 0.7),
        'timeout_ms' => (int)($opts['timeout_ms'] ?? 45000),
        'stream' => (bool)($opts['stream'] ?? false),
        // metadata هرگز به Provider ارسال نمی‌شود؛ فقط برای لاگ داخلی
        'metadata' => (array)($opts['metadata'] ?? []),
    ];
}

/**
 * قالب داخلی ابزار — مستقل از Provider.
 * هر Provider موظف است این را به قالب بومی خود ترجمه کند.
 */
function llm_normalize_tools(array $tools): array
{
    $out = [];
    foreach ($tools as $t) {
        $name = (string)($t['name'] ?? ($t['function']['name'] ?? ''));
        if ($name === '') {
            continue;
        }
        $params = $t['parameters'] ?? ($t['function']['parameters'] ?? []);
        $out[] = [
            'name' => $name,
            'description' => (string)($t['description'] ?? ($t['function']['description'] ?? '')),
            'parameters' => is_array($params) ? $params : ['type' => 'object', 'properties' => new stdClass()],
        ];
    }
    return $out;
}

/** اعتبارسنجی ساختاری درخواست؛ خروجی: فهرست خطاها (خالی = معتبر). */
function llm_validate_request(array $req): array
{
    $errors = [];
    if (!isset($req['messages']) || !is_array($req['messages']) || $req['messages'] === []) {
        $errors[] = 'messages خالی است';
    } else {
        foreach ($req['messages'] as $i => $m) {
            if (!in_array($m['role'] ?? '', LLM_ROLES, true)) {
                $errors[] = "messages[$i].role نامعتبر: " . (string)($m['role'] ?? '');
            }
        }
    }
    if (!is_int($req['max_tokens'] ?? null) || $req['max_tokens'] < 1) {
        $errors[] = 'max_tokens باید عددی مثبت باشد';
    }
    if (!is_float($req['temperature'] ?? null) && !is_int($req['temperature'] ?? null)) {
        $errors[] = 'temperature باید عدد باشد';
    }
    return $errors;
}

/** استخراج متن سیستم و پیام‌های گفتگو برای Providerهایی که system جدا می‌خواهند. */
function llm_split_system(array $messages): array
{
    $system = [];
    $rest = [];
    foreach ($messages as $m) {
        if ($m['role'] === 'system') {
            $system[] = $m['content'];
        } else {
            $rest[] = $m;
        }
    }
    return [implode("\n\n", $system), $rest];
}
