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


/**
 * 🔒 هستهٔ خالص حکم — без شبکه، بدون تنظیمات.
 * همهٔ تصمیم‌ها اینجا گرفته می‌شوند تا آزمون بتواند حالت‌های خطا را
 * بدون هیچ درخواست واقعی بسنجد.
 *
 * @param array $res پاسخ llm_call (یا ساختگی)
 * @param string $primary نام Provider اصلی پیکربندی‌شده
 * @return array{live:bool,state:string,http_status:?int,error_code:?string,note:string}
 */
function javad_provider_test_verdict(array $res, string $primary, string $model): array
{
    $ok = !empty($res['ok']);
    $mode = (string)($res['execution_mode'] ?? 'none');
    $servedBy = (string)($res['provider'] ?? '');
    $errCode = $res['error']['code'] ?? null;
    $errCode = is_string($errCode) && $errCode !== '' ? $errCode : null;

    // کد HTTP: اگر Gateway آن را در error بگذارد استفاده می‌کنیم؛
    // وگرنه از کد داخلی استنتاج می‌کنیم (بدون تغییر قرارداد Gateway).
    $http = null;
    if (isset($res['error']['http_status'])) {
        $http = (int)$res['error']['http_status'];
    } elseif ($errCode !== null) {
        $http = javad_provider_test_http_from_code($errCode);
    }

    if ($ok && $mode === 'live' && $servedBy === $primary) {
        return ['live' => true, 'state' => 'live', 'http_status' => null,
                'error_code' => null, 'note' => 'پاسخ واقعی از Provider اصلی دریافت شد.'];
    }

    if ($ok) {
        return ['live' => false, 'state' => 'fallback_only', 'http_status' => null,
                'error_code' => null,
                'note' => 'پاسخ از مسیر جایگزین آمد؛ این «اتصال زندهٔ Provider اصلی» نیست.'];
    }

    return ['live' => false, 'state' => 'failed', 'http_status' => $http,
            'error_code' => $errCode ?? 'unknown',
            'note' => javad_provider_test_explain($errCode)];
}

/**
 * نگاشت کد خطای داخلی Gateway به کد HTTP معادل.
 * ⚠️ این نگاشت فقط برای «نمایش» است؛ هیچ‌جا جای کد اصلی را نمی‌گیرد.
 */
function javad_provider_test_http_from_code(string $code): ?int
{
    switch ($code) {
        case 'auth':
            return 401;
        case 'quota':
            return 402;
        case 'model_unavailable':
            return 404;
        case 'timeout':
            return 408;
        case 'rate_limit':
            return 429;
        case 'server_error':
            return 503;
        case 'bad_request':
            return 400;
        case 'missing_key':
        case 'missing_model':
        default:
            return null;
    }
}

/** توضیح انسانی هر کد خطا — بدون افشای هیچ جزئیات حساسی. */
function javad_provider_test_explain(?string $code): string
{
    switch ($code) {
        case 'auth':
            return 'کلید API رد شد (۴۰۱/۴۰۳). کلید را در پنل Provider بررسی و در صورت نیاز جایگزین کنید.';
        case 'quota':
            return 'اعتبار حساب صفر یا کافی نیست (۴۰۲). بدون شارژ، پاسخ‌ها برنمی‌گردند.';
        case 'model_unavailable':
            return 'نام مدل شناخته نشد (۴۰۴). نام دقیق مدل را از داشبورد Provider کپی کنید.';
        case 'timeout':
            return 'پاسخ در زمان مجاز نرسید. اتصال شبکه یا بار Provider را بررسی کنید.';
        case 'rate_limit':
            return 'محدودیت نرخ Provider فعال شد (۴۲۹). چند دقیقه بعد دوباره تست کنید.';
        case 'server_error':
            return 'خطای سمت Provider (۵xx). مشکل موقت است؛ بعداً تکرار کنید.';
        case 'bad_request':
            return 'درخواست پذیرفته نشد (۴۰۰). معمولاً به نام مدل یا پارامتر نامعتبر مربوط است.';
        case 'network':
            return 'اتصال شبکه برقرار نشد. خروجی HTTPS سرور را بررسی کنید.';
        default:
            return 'اتصال برقرار نشد. کد خطا را برای عیب‌یابی ببینید.';
    }
}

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

    $verdict = javad_provider_test_verdict($res, $primary, $model);
    $servedBy = (string)($res['provider'] ?? $primary);

    // 🔒 ثبت شاهد واقعی در متریک: نشانگر سبز جغد فقط با همین شاهد سبز می‌شود
    //    (درخواست واقعی از خود سایت به Provider اصلی). متن پیام ذخیره نمی‌شود.
    if (function_exists('javad_log_call')) {
        javad_log_call([
            'request_id' => 'jv-test-' . bin2hex(random_bytes(4)),
            'provider' => (string)($res['provider'] ?? $primary),
            'model' => (string)($res['model'] ?? $model),
            'execution_mode' => $verdict['live'] ? 'live' : (string)($res['execution_mode'] ?? 'none'),
            'latency_ms' => $latency,
            'error_code' => $verdict['error_code'],
            'purpose' => 'provider_test',
        ]);
    }

    return array_merge($base, [
        'ran'      => true,
        'live'     => $verdict['live'],
        'state'    => $verdict['state'],
        'provider' => $servedBy !== '' ? $servedBy : $primary,
        'model'    => (string)($res['model'] ?? $model),
        'error_code'    => $verdict['error_code'],
        'error_message' => (string)($res['error']['message'] ?? ''),
        'latency_ms'    => $latency,
        'execution_mode' => (string)($res['execution_mode'] ?? 'none'),
        'http_status'   => $verdict['http_status'],
        'attempts'      => (int)($res['attempts'] ?? 0),
        'note'          => $verdict['note'],
        'reply_preview' => $verdict['live'] ? javad_provider_test_sanitize_reply((string)($res['text'] ?? '')) : '',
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
