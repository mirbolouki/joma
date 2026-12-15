<?php
/**
 * Javad AI — وضعیت زندهٔ سرویس (برای نشانگر آنلاین جغد)
 * =====================================================================
 * یک پاسخ JSON کوچک و بدون هیچ داده حساسی:
 *
 *   { "ok": true, "state": "online"|"degraded"|"offline"|"unknown",
 *     "label": "…", "checked_at": "…" }
 *
 * قواعد قطعی:
 *  • «آنلاین» فقط وقتی Provider اصلی واقعاً آمادهٔ پاسخ‌گویی است.
 *  • Provider جایگزین / موتور محلی / mock هرگز «آنلاین» اعلام نمی‌شود.
 *  • هیچ کلید API، نام Provider، نام مدل، آدرس یا خطایی برنمی‌گردد.
 *  • این endpoint هیچ درخواستی به Provider نمی‌فرستد و هزینه‌ساز نیست.
 *  • «آنلاین» فقط وقتی برگردانده می‌شود که آخرین درخواست واقعی
 *    (کمتر از ۱۵ دقیقه پیش) موفق بوده باشد. صرف کامل بودن تنظیمات
 *    یا باز بودن صفحه، «آنلاین» نیست — «نامشخص» است.
 *  • هیچ چیزی ذخیره نمی‌شود؛ فقط فایل متریک موجود خوانده می‌شود.
 *
 * POST /javad-ai/api/status.php
 *   body: { csrf: string }
 */

declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);
ob_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Frame-Options: SAMEORIGIN');

// 🔗 نشانگر آنلاین از سایت اصلی (دامنهٔ دیگر) — همان مجوز chat.php.
require_once __DIR__ . '/../lib/cors.php';
javad_cors_preflight();
javad_cors_send();

function jst_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    while (ob_get_level() > 0) { ob_end_clean(); }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $root = dirname(__DIR__);
    require_once $root . '/config.php';

    if (session_status() !== PHP_SESSION_ACTIVE) {
        ob_start();
        @session_start();
        ob_end_clean();
    }

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        jst_json(['ok' => false, 'state' => 'unknown', 'label' => ''], 405);
    }

    $raw = file_get_contents('php://input');
    $body = json_decode((string)$raw, true);
    if (!is_array($body)) { $body = $_POST; }

    $tok = javad_csrf_check(is_string($body['csrf'] ?? null) ? $body['csrf'] : null);
    if (!$tok['ok'] || !javad_same_origin_hint()) {
        jst_json(['ok' => false, 'state' => 'unknown', 'label' => ''], 403);
    }

    jst_json(javad_online_status());
} catch (Throwable $e) {
    error_log('[JavadAI] status: ' . $e->getMessage());
    // وضعیت نامشخص — هرگز «آنلاین» حدس زده نمی‌شود
    jst_json(['ok' => true, 'state' => 'unknown', 'label' => 'وضعیت نامشخص', 'checked_at' => date('c')]);
}
