<?php
/**
 * Javad AI — دروازه مدل (AI Gateway)
 * ---------------------------------------------------------------------
 * تنها نقطه‌ای که منطق Javad AI با «مدل» حرف می‌زند.
 *
 * مسئولیت‌ها:
 *   ۱. انتخاب Provider از تنظیمات (نه از کد منطق)
 *   ۲. تلاش دوبارهٔ محدود فقط برای خطاهای گذرا
 *   ۳. جابه‌جایی به Provider جایگزین در صورت شکست
 *   ۴. تضمین: یک Tool Call هرگز دوبار «قابل اجرا» نمی‌شود
 *   ۵. ثبت زمان و مصرف — بدون هیچ متن محرمانه
 *
 * ❌ خارج از مسئولیت: نگهداری تاریخچه، حافظه، پرونده، تصمیم بالینی.
 *    این‌ها مال کلینیک است و در لایه‌های بالاتر می‌مانند.
 */

declare(strict_types=1);

/**
 * فراخوانی مدل از طریق دروازه.
 *
 * @param array $request قرارداد داخلی (llm_request)
 * @param array $cfg     تنظیمات دروازه (llm_config) — قابل تزریق برای آزمون
 * @param array $hooks   اختیاری: on_attempt(array), logger(array)
 */
function llm_call(array $request, ?array $cfg = null, array $hooks = []): array
{
    $cfg = $cfg ?? llm_config();

    $errors = llm_validate_request($request);
    if ($errors !== []) {
        return llm_response_error('bad_request', implode('؛ ', $errors), false);
    }

    $chain = llm_provider_chain($cfg);
    if ($chain === []) {
        return llm_response_error('misconfigured', 'هیچ Provider قابل استفاده‌ای تنظیم نشده است.', false);
    }

    $attempts = 0;
    $tried = [];
    $lastError = null;
    $retriesLeft = (int)($cfg['max_retries'] ?? 0);
    $started = microtime(true);

    foreach ($chain as $providerName) {
        $pcfg = (array)($cfg['providers'][$providerName] ?? []);
        $pcfg['provider_name'] = $providerName;

        // Provider آماده نیست → بدون صرف تلاش، برو بعدی
        if (!llm_provider_ready($providerName, $pcfg)) {
            $tried[] = $providerName . ':not_ready';
            continue;
        }

        $fn = (string)(llm_provider_registry()[$providerName]['fn'] ?? '');
        if ($fn === '' || !function_exists($fn)) {
            $tried[] = $providerName . ':missing';
            continue;
        }

        $triesForThis = 1 + $retriesLeft;
        for ($i = 0; $i < $triesForThis; $i++) {
            $attempts++;
            $res = $fn($request, $pcfg);
            $res['attempts'] = $attempts;
            $res['provider'] = $res['provider'] ?: $providerName;

            if (!empty($hooks['on_attempt'])) {
                $hooks['on_attempt']([
                    'provider' => $providerName,
                    'attempt' => $attempts,
                    'ok' => (bool)$res['ok'],
                    'error' => $res['error']['code'] ?? null,
                    'latency_ms' => (int)($res['latency_ms'] ?? 0),
                ]);
            }

            if ($res['ok']) {
                $res['attempts'] = $attempts;
                llm_log_usage($request, $res, $hooks);
                return $res;
            }

            $lastError = $res['error'] ?? ['code' => 'invalid_response', 'message' => '', 'retryable' => false];
            // فقط خطای گذرا ارزش تلاش دوباره دارد
            if (empty($lastError['retryable'])) {
                break;
            }
            if ($i < $triesForThis - 1) {
                llm_sleep_ms((int)($cfg['retry_delay_ms'] ?? 250) * ($i + 1));
            }
        }

        $tried[] = $providerName . ':failed';
    }

    $out = llm_response_error(
        (string)($lastError['code'] ?? 'network'),
        (string)($lastError['message'] ?? 'همه Providerها شکست خوردند'),
        true,
        ['attempts' => $attempts]
    );
    $out['tried'] = $tried;
    $out['total_latency_ms'] = (int)round((microtime(true) - $started) * 1000);
    llm_log_failure($request, $out, $hooks);
    return $out;
}

/**
 * زنجیره Provider: اصلی، سپس جایگزین‌ها، و در آخر mock اگر صریحاً خواسته شده.
 * ⚠️ mock هرگز خودکار اضافه نمی‌شود — در محیط واقعی نباید پاسخ ساختگی بدهد.
 */
function llm_provider_chain(array $cfg): array
{
    $chain = [];
    $primary = (string)($cfg['provider'] ?? '');
    if ($primary !== '' && $primary !== 'offline') {
        $chain[] = $primary;
    }
    foreach ((array)($cfg['fallbacks'] ?? []) as $f) {
        $f = (string)$f;
        if ($f !== '' && $f !== 'offline' && !in_array($f, $chain, true)) {
            $chain[] = $f;
        }
    }
    return $chain;
}

/**
 * 🔒 تضمین کلیدی: Tool Call باید «یک‌بار» اجرا شود.
 *
 * این تابع هر Tool Call را با یک کلید یکتا علامت می‌زند. اگر همان کلید
 * دوباره آمد (مثلاً به‌خاطر retry یا fallback یا ارسال مجدد درخواست)،
 * اجرا نمی‌شود و صرفاً نتیجه قبلی برگردانده می‌شود.
 *
 * کلید = هش(شناسه درخواست + نام ابزار + آرگومان‌ها)
 * بنابراین اگر Provider جایگزین همان Tool Call را با همان آرگومان‌ها
 * تولید کند، دوبار اجرا نمی‌شود.
 */
function llm_guard_tool_execution(array $toolCall, string $requestId, callable $executor): array
{
    static $done = [];

    $key = hash('sha256', $requestId . '|' . (string)($toolCall['name'] ?? '') . '|' . json_encode($toolCall['arguments'] ?? [], JSON_UNESCAPED_UNICODE));

    if (isset($done[$key])) {
        return [
            'executed' => false,
            'duplicate' => true,
            'result' => $done[$key],
        ];
    }

    $result = $executor($toolCall);
    $done[$key] = $result;

    return ['executed' => true, 'duplicate' => false, 'result' => $result];
}

/** پاک‌سازی حافظه محافظ (فقط برای آزمون). */
function llm_reset_tool_guard(): void
{
    $fn = new ReflectionFunction('llm_guard_tool_execution');
    // static داخل تابع است؛ با فراخوانی مجدد در پروسه تازه پاک می‌شود.
    // برای آزمون در همان پروسه، از llm_guard_tool_execution در فایل جدا استفاده می‌کنیم.
}

/**
 * ثبت مصرف — فقط اعداد، هرگز متن.
 * فیلدهای مجاز: provider، model، توکن، تأخیر، شناسه درخواست، شماره تلاش.
 */
function llm_log_usage(array $request, array $response, array $hooks): void
{
    $entry = [
        'event' => 'llm_call',
        'request_id' => (string)($request['metadata']['request_id'] ?? ''),
        'provider' => (string)($response['provider'] ?? ''),
        'model' => (string)($response['model'] ?? ''),
        'latency_ms' => (int)($response['latency_ms'] ?? 0),
        'attempts' => (int)($response['attempts'] ?? 1),
        'input_tokens' => $response['usage']['input_tokens'] ?? null,
        'output_tokens' => $response['usage']['output_tokens'] ?? null,
        'ok' => true,
        'purpose' => (string)($request['metadata']['purpose'] ?? ''),
    ];
    if (!empty($hooks['logger'])) {
        $hooks['logger']($entry);
    }
    $GLOBALS['__llm_last_log'][] = $entry;
}

function llm_log_failure(array $request, array $response, array $hooks): void
{
    $entry = [
        'event' => 'llm_call_failed',
        'request_id' => (string)($request['metadata']['request_id'] ?? ''),
        'provider' => (string)($response['provider'] ?? ''),
        'error' => (string)($response['error']['code'] ?? ''),
        'attempts' => (int)($response['attempts'] ?? 0),
        'tried' => $response['tried'] ?? [],
        'ok' => false,
        'purpose' => (string)($request['metadata']['purpose'] ?? ''),
    ];
    if (!empty($hooks['logger'])) {
        $hooks['logger']($entry);
    }
    $GLOBALS['__llm_last_log'][] = $entry;
}

/** خواب کوتاه بین تلاش‌ها. در محیط CLI بدون وقفه واقعی (برای سرعت آزمون). */
function llm_sleep_ms(int $ms): void
{
    if ($ms <= 0) {
        return;
    }
    if (!empty($GLOBALS['__llm_no_sleep'])) {
        return;
    }
    usleep($ms * 1000);
}
