<?php
/**
 * Javad AI — نقطه پایانی گفت‌وگو
 * ---------------------------------------------------------------------
 * POST /javad-ai/api/chat.php
 *   body: { message: string, csrf: string }
 *   resp: { ok, reply, risk, execution_mode }
 *
 * امنیت:
 *  • فقط POST
 *  • CSRF الزامی
 *  • هیچ متنی در URL نمی‌رود
 *  • هیچ Stack Trace به کاربر نمی‌رسد
 */

declare(strict_types=1);

// خطاها هرگز به کاربر نمایش داده نمی‌شوند
ini_set('display_errors', '0');
error_reporting(E_ALL);
ob_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Frame-Options: SAMEORIGIN');

// 🔗 embed از سایت اصلی (دامنهٔ دیگر): پاسخ به پرس‌وجوی مرورگر و
//    صدور مجوز فقط برای دامنه‌های مجاز — قبل از بررسی «فقط POST».
require_once __DIR__ . '/../lib/cors.php';
javad_cors_preflight();
javad_cors_send();

/** پاسخ JSON و خروج. */
function javad_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // ── مسیر ریشه: یک پوشه بالاتر
    $root = dirname(__DIR__);
    $libRoot = dirname($root);

    require_once $root . '/config.php';

    // ── نشست ───────────────────────────────────────────────────────────
    // 🔒 بدون این، هیچ CSRF درخواستی هرگز معتبر نیست: توکن در نشست
    //    صفحه ساخته می‌شود ولی اینجا نشستی خوانده نمی‌شد، پس
    //    javad_csrf_verify همیشه false برمی‌گرداند. نتیجه: هر پیام
    //    «نشست شما منقضی شده است» — درست همان چیزی که اتفاق افتاد.
    javad_session_start();

    // ── فقط POST
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        javad_json(['ok' => false, 'reply' => 'روش درخواست نامعتبر است.'], 405);
    }

    // ── خواندن بدنه JSON
    $raw = file_get_contents('php://input');
    $body = json_decode((string)$raw, true);
    if (!is_array($body)) {
        $body = $_POST;
    }

    // ── توکن ضدجعل + همین‌دامنه بودن
    // توکن امضاشده است، نه ذخیره‌شده در نشست — پس نوشتن فایل نشست
    // روی سرور لازم نیست و «نشست منقضی» دیگر رخ نمی‌دهد.
    $tokCheck = javad_csrf_check(is_string($body['csrf'] ?? null) ? $body['csrf'] : null);
    if (!$tokCheck['ok'] || !javad_same_origin_hint()) {
        javad_json([
            'ok' => false,
            'reply' => 'صفحه را یک بار دوباره بارگذاری کنید و دوباره بپرسید.',
            'code'  => 'csrf_' . $tokCheck['reason'],
        ], 403);
    }

    $message = (string)($body['message'] ?? '');
    if (trim($message) === '') {
        javad_json(['ok' => false, 'reply' => 'پیام خالی است.'], 400);
    }
    if (mb_strlen($message, 'UTF-8') > JAVAD_MAX_INPUT_CHARS) {
        javad_json(['ok' => false, 'reply' => 'پیام بیش از حد طولانی است.'], 400);
    }

    // ── تاریخچه از نشست (حداکثر ۶ نوبت — کوتاه برای کنترل هزینه)
    $history = $_SESSION['javad_history'] ?? [];
    $history = array_slice($history, -6);

    // ── پردازش
    $result = javad_handle_message($message, $history);

    // ── ذخیره در نشست (حافظه سمت کلینیک، نه Provider)
    // ⚠️ فقط در حافظه نشست و بدون هیچ متن در لاگ فایل
    $history[] = ['role' => 'user', 'content' => $message];
    $history[] = ['role' => 'assistant', 'content' => $result['reply']];
    $_SESSION['javad_history'] = array_slice($history, -12);

    javad_json([
        'ok' => (bool)$result['ok'],
        'reply' => (string)$result['reply'],
        'risk' => (string)($result['risk'] ?? ''),
        'execution_mode' => (string)($result['execution_mode'] ?? ''),
    ]);
} catch (Throwable $e) {
    // هیچ جزئیاتی به کاربر نمی‌رسد
    error_log('[JavadAI] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    javad_json([
        'ok' => false,
        'reply' => 'خطای موقت رخ داد. لطفاً دوباره تلاش کنید.',
    ], 500);
}
