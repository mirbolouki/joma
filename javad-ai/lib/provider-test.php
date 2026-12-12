<?php
/**
 * Javad AI — تست واقعی اتصال Provider
 * =====================================================================
 * یک درخواست کوچک، بی‌خطر و غیرحساس به مدل می‌فرستد تا مشخص شود
 * اتصال واقعاً برقرار است یا نه.
 *
 * قواعد:
 *  • کلید API هرگز خوانده و بازگردانده نمی‌شود — فقط «موجود / موجود نیست».
 *  • هیچ تنظیمی تغییر نمی‌کند.
 *  • هیچ داده‌ای از مراجعان در درخواست نیست.
 *  • محدودیت نرخ داخلی: حداکثر یک تست در ۱۵ ثانیه.
 *  • مسیر اجرا فقط از پنل مدیریت با نقش admin و توکن CSRF.
 *
 * ⚠️ اگر پاسخ از Provider جایگزین (fallback) بیاید، «اتصال زنده» اعلام نمی‌شود.
 */

declare(strict_types=1);

/** متن ثابت و بی‌خطر تست — هیچ داده‌ای از کلینیک یا مراجع ندارد. */
function javad_provider_test_prompt(): string
{
    return 'Reply with the single word OK and nothing else.';
}

/** محدودیت نرخ تست — جلوگیری از هزینهٔ تکراری با کلیک پیاپی. */
function javad_provider_test_allowed(): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) { return true; }
    $last = (int)($_SESSION['javad_provider_test_at'] ?? 0);
    return (time() - $last) >= 15;
}

function javad_provider_test_mark(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['javad_provider_test_at'] = time();
    }
}

/**
 * اجرای تست واقعی.
 *
 * @return array{
 *   ran:bool, live:bool, state:string, provider:string, model:string,
 *   error_code:?string, error_message:string, latency_ms:int|null,
 *   execution_mode:string, http_status:?int, attempts:int, note:string
 * }
 */
function javad_provider_test_run(): array
{
    $cfg = llm_config();
    $primary = (string)($cfg['provider'] ?? 'offline');
    $model = (string)($cfg['providers'][$primary]['model'] ?? '');
    $keyPresent = trim((string)($cfg['providers'][$primary]['api_key'] ?? '')) !== '';

    $base = [
        'ran' => false, 'live' => false, 'state' => 'not_run',
        'provider' => $primary, 'model' => $model,
        'error_code' => null, 'error_message' => '', 'latency_ms' => null,
        'execution_mode' => 'none', 'http_status' => null, 'attempts' => 0,
        'note' => '',
    ];

    if ($primary === 'offline') {
        return array_merge($base, [
            'state' => 'offline_engine',
            'note' => 'Provider بیرونی تنظیم نشده است؛ موتور محلی فعال است. تست اتصال لازم نیست.',
        ]);
    }
    if (!$keyPresent) {
        return array_merge($base, [
            'state' => 'no_key',
            'error_code' => 'missing_key',
            'note' => 'کلید API در محیط سرور تنظیم نشده است. تا تنظیم نشدن کلید، اتصال واقعی ممکن نیست.',
        ]);
    }
    if ($model === '') {
        return array_merge($base, [
            'state' => 'no_model',
            'error_code' => 'missing_model',
            'note' => 'نام مدل تعیین نشده است. نام دقیق مدل باید از داشبورد Provider کپی شود.',
        ]);
    }
    if (!javad_provider_test_allowed()) {
        return array_merge($base, [
            'state' => 'throttled',
            'error_code' => 'cooldown',
            'note' => 'برای جلوگیری از هزینهٔ تکراری، هر ۱۵ ثانیه یک تست مجاز است.',
        ]);
    }

    javad_provider_test_mark();

    // ⚠️ درخواست کوچک: max_tokens پایین، دمای صفر، بدون ابزار، بدون دادهٔ مراجع
    $req = llm_request(
        [
            ['role' => 'system', 'content' => 'You are a connectivity probe. Answer with one word.'],
            ['role' => 'user', 'content' => javad_provider_test_prompt()],
        ],
        [
            'max_tokens' => 8,
            'temperature' => 0.0,
            'timeout_ms' => 20000,
            'metadata' => ['request_id' => 'jv-test-' . bin2hex(random_bytes(4)), 'purpose' => 'connectivity_test'],
        ]
    );

    $t0 = microtime(true);
    $res = llm_call($req, $cfg);
    $latency = (int)round((microtime(true) - $t0) * 1000);

    $mode = (string)($res['execution_mode'] ?? 'none');
    $ok = !empty($res['ok']);
    $servedBy = (string)($res['provider'] ?? $primary);
    $errCode = $res['error']['code'] ?? null;

    // 🔒 fallback هرگز «اتصال زنده» شمرده نمی‌شود
    $live = $ok && $mode === 'live' && $servedBy === $primary;

    if ($ok && !$live) {
        return array_merge($base, [
            'ran' => true, 'live' => false, 'state' => 'fallback_only',
            'provider' => $servedBy, 'model' => (string)($res['model'] ?? $model),
            'latency_ms' => $latency, 'execution_mode' => $mode,
            'attempts' => (int)($res['attempts'] ?? 0),
            'note' => 'Provider اصلی پاسخ نداد و پاسخ از مسیر جایگزین آمد. این «اتصال زندهٔ Provider اصلی» نیست.',
        ]);
    }

    if (!$ok) {
        return array_merge($base, [
            'ran' => true, 'live' => false, 'state' => 'failed',
            'provider' => $servedBy !== '' ? $servedBy : $primary,
            'model' => (string)($res['model'] ?? $model),
            'error_code' => is_string($errCode) ? $errCode : 'unknown',
            'error_message' => (string)($res['error']['message'] ?? ''),
            'latency_ms' => $latency, 'execution_mode' => $mode,
            'http_status' => isset($res['error']['http_status']) ? (int)$res['error']['http_status'] : null,
            'attempts' => (int)($res['attempts'] ?? 0),
            'note' => 'اتصال برقرار نشد. کد خطا را برای عیب‌یابی ببینید.',
        ]);
    }

    return array_merge($base, [
        'ran' => true, 'live' => true, 'state' => 'live',
        'provider' => $servedBy, 'model' => (string)($res['model'] ?? $model),
        'latency_ms' => $latency, 'execution_mode' => 'live',
        'attempts' => (int)($res['attempts'] ?? 0),
        'note' => 'پاسخ واقعی از Provider اصلی دریافت شد.',
        'reply_preview' => javad_provider_test_sanitize_reply((string)($res['text'] ?? '')),
    ]);
}

/** متن کوتاه و بی‌خطر پاسخ — برای نمایش «مدل واقعاً جواب داد» بدون افشای چیزی. */
function javad_provider_test_sanitize_reply(?string $text): string
{
    $t = trim((string)$text);
    if ($t === '') { return ''; }
    $t = preg_replace('/\s+/u', ' ', $t) ?? $t;
    return mb_substr($t, 0, 60, 'UTF-8');
}
