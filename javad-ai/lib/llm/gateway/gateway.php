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
        $e = llm_response_error('misconfigured', 'هیچ Provider قابل استفاده‌ای تنظیم نشده است.', false);
        $e['execution_mode'] = 'none';
        $e['fallback_reason'] = ['primary_provider' => (string)($cfg['provider'] ?? ''), 'primary_failure' => ['reason' => 'no_chain'], 'served_by' => null];
        return $e;
    }

    $attempts = 0;
    $tried = [];
    $lastError = null;
    $retriesLeft = (int)($cfg['max_retries'] ?? 0);
    $started = microtime(true);
    $primary = (string)($cfg['provider'] ?? '');
    $skipped = [];          // Providerهایی که آماده نبودند، با دلیل صریح
    $primaryFailure = null; // چرا Provider اصلی کار نکرد

    foreach ($chain as $providerName) {
        $pcfg = (array)($cfg['providers'][$providerName] ?? []);
        $pcfg['provider_name'] = $providerName;

        // Provider آماده نیست → بدون صرف تلاش، برو بعدی
        if (!llm_provider_ready($providerName, $pcfg)) {
            $why = llm_not_ready_reason($providerName, $pcfg);
            $tried[] = $providerName . ':not_ready';
            $skipped[$providerName] = $why;
            if ($primaryFailure === null) {
                $primaryFailure = ['provider' => $providerName, 'reason' => 'not_ready', 'detail' => $why];
            }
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
            // 🔒 Redactor: پیش از هر ارسال به Provider بیرونی
            $red = llm_redact_before_send($request, $cfg, $hooks);
            $res = $fn($red, $pcfg);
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
                $isFallback = ($providerName !== $primary);
                $res['execution_mode'] = $isFallback ? 'fallback' : 'live';
                $res['fallback_reason'] = $isFallback ? [
                    'primary_provider' => $primary,
                    'primary_failure' => $primaryFailure,
                    'skipped' => $skipped,
                    'served_by' => $providerName,
                ] : null;
                $res['tried'] = $tried;
                llm_log_usage($request, $res, $hooks);
                return $res;
            }

            $lastError = $res['error'] ?? ['code' => 'invalid_response', 'message' => '', 'retryable' => false];
            if ($primaryFailure === null && $providerName === $primary) {
                $primaryFailure = ['provider' => $providerName, 'reason' => 'error', 'detail' => (string)($lastError['code'] ?? '')];
            }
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
    $out['execution_mode'] = 'none';
    $out['fallback_reason'] = [
        'primary_provider' => $primary,
        'primary_failure' => $primaryFailure,
        'skipped' => $skipped,
        'served_by' => null,
    ];
    $out['total_latency_ms'] = (int)round((microtime(true) - $started) * 1000);
    llm_log_failure($request, $out, $hooks);
    return $out;
}

/**
 * پالایش درخواست پیش از ارسال.
 * Provider محلی و mock از پالایش معاف نیستند — یکدستی مهم‌تر از بهینه‌سازی است.
 * اگر پروفایل 'off' باشد، پالایش انجام نمی‌شود (فقط برای آزمون صریح).
 */
function llm_redact_before_send(array $request, array $cfg, array $hooks): array
{
    $profile = (string)($cfg['redactor_profile'] ?? 'strict');
    if ($profile === 'off') {
        if (!empty($hooks['logger'])) {
            $hooks['logger'](['event' => 'redaction_skipped', 'reason' => 'profile_off']);
        }
        return $request;
    }

    $r = redactor_request($request, $profile);
    $entry = redactor_log_entry($r) + ['request_id' => (string)($request['metadata']['request_id'] ?? '')];

    if (!empty($hooks['logger'])) {
        $hooks['logger']($entry);
    }
    $GLOBALS['__llm_last_log'][] = $entry;

    // متن پالایش‌شده به metadata نمی‌رود؛ فقط شمارش
    $r['request']['metadata']['redacted'] = $r['counts'];

    return $r['request'];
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

/* ═══════════════════════════════════════════════════════════════════
 *  ثبت وضعیت پایدار عملیات حساس (idempotency)
 * -------------------------------------------------------------------
 *  چرا لازم است: llm_guard_tool_execution فقط در حافظه یک فرآیند کار
 *  می‌کند. PHP بدون حالت پایدار، هر درخواست HTTP یک فرآیند جداست — پس
 *  قفل درون‌فرآیندی بین دو درخواست جدا اثری ندارد.
 *
 *  راه‌حل: وضعیت با شناسه عملیات (operation_id) در یک فایل JSON روی
 *  زیرساخت کلینیک ثبت می‌شود. Provider و مدل هیچ نقشی ندارند.
 *
 *  ⚠️ محدودیت‌های صریح (تضمین مطلق ممکن نیست):
 *    ۱. اگر دو درخواست دقیقاً هم‌زمان برسند، هر دو ممکن است
 *       «pending» را ببینند و اجرا شوند. قفل فایل (flock) این پنجره را
 *       کم می‌کند اما در NFS یا چندسروری صفر نمی‌شود.
 *    ۲. اگر عملیات بیرونی موفق شود ولی ثبت «done» شکست بخورد،
 *       تلاش بعدی دوباره اجرا می‌کند.
 *    ۳. TTL: رکوردهای قدیمی (پیش‌فرض ۲۴ ساعت) منقضی می‌شوند.
 *    برای تضمین اتمی واقعی، عملیات بیرونی باید خودش idempotency key
 *    بپذیرد. آن خارج از کنترل ماست و باید در کانال عملیات بررسی شود.
 * ═══════════════════════════════════════════════════════════════ */

/** مسیر پیش‌فرض ذخیره‌گاه وضعیت عملیات. */
function llm_tool_state_path(array $base): string
{
    if (!empty($base['file'])) {
        return (string)$base['file'];
    }
    $dir = defined('JOMA_DATA') ? JOMA_DATA : sys_get_temp_dir();
    return rtrim($dir, '/') . '/llm-tool-state.json';
}

function llm_tool_state_read(array $base = []): array
{
    $file = llm_tool_state_path($base);
    if (!is_file($file)) {
        return [];
    }
    $raw = @file_get_contents($file);
    if ($raw === false || $raw === '') {
        return [];
    }
    $d = json_decode($raw, true);
    return is_array($d) ? $d : [];
}

function llm_tool_state_write(array $state, array $base = []): bool
{
    $file = llm_tool_state_path($base);
    $dir = dirname($file);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $ok = @file_put_contents($tmp, json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)) !== false;
    if ($ok) {
        $ok = @rename($tmp, $file);
    }
    if (!$ok) {
        @unlink($tmp);
    }
    return $ok;
}

/**
 * شروع یک عملیات حساس. اگر این operation_id قبلاً دیده شده، اجرا ممنوع.
 *
 * @return array{allowed:bool,status:string,result:mixed,operation_id:string}
 */
function llm_tool_state_begin(string $operationId, string $toolName, array $args, array $base = []): array
{
    $ttl = (int)($base['ttl_seconds'] ?? 86400);
    $file = llm_tool_state_path($base);

    // 🔒 قفل انحصاری روی فایل وضعیت.
    // بدون این قفل، آزمون تنش نشان داد ۲ تا ۳ تلاش هم‌زمان «pending» را
    // می‌بینند و همه اجازه اجرا می‌گیرند (باگ واقعی، کشف‌شده در آزمون).
    $dir = dirname($file);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $lockPath = $file . '.lock';
    $lock = @fopen($lockPath, 'c');
    if ($lock === false) {
        return ['allowed' => false, 'status' => 'lock_unavailable', 'result' => null, 'operation_id' => $operationId];
    }
    if (!flock($lock, LOCK_EX)) {
        fclose($lock);
        return ['allowed' => false, 'status' => 'lock_failed', 'result' => null, 'operation_id' => $operationId];
    }

    try {
        $state = llm_tool_state_read($base);

        // پاکسازی رکوردهای منقضی
        $now = time();
        foreach ($state as $k => $v) {
            if (($now - (int)($v['updated_at'] ?? 0)) > $ttl) {
                unset($state[$k]);
            }
        }

        if (isset($state[$operationId])) {
            return [
                'allowed' => false,
                'status' => (string)($state[$operationId]['status'] ?? 'unknown'),
                'result' => $state[$operationId]['result'] ?? null,
                'operation_id' => $operationId,
            ];
        }

        $state[$operationId] = [
            'operation_id' => $operationId,
            'tool' => $toolName,
            'args_hash' => hash('sha256', json_encode($args, JSON_UNESCAPED_UNICODE)),
            'status' => 'pending',
            'result' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        llm_tool_state_write($state, $base);

        return ['allowed' => true, 'status' => 'pending', 'result' => null, 'operation_id' => $operationId];
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function llm_tool_state_complete(string $operationId, $result, array $base = []): bool
{
    $state = llm_tool_state_read($base);
    if (!isset($state[$operationId])) {
        return false;
    }
    $state[$operationId]['status'] = 'done';
    $state[$operationId]['result'] = $result;
    $state[$operationId]['updated_at'] = time();
    return llm_tool_state_write($state, $base);
}

function llm_tool_state_fail(string $operationId, string $errorCode, array $base = []): bool
{
    $state = llm_tool_state_read($base);
    if (!isset($state[$operationId])) {
        return false;
    }
    $state[$operationId]['status'] = 'failed';
    $state[$operationId]['error'] = $errorCode;
    $state[$operationId]['updated_at'] = time();
    return llm_tool_state_write($state, $base);
}
