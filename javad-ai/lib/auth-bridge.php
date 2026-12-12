<?php
/**
 * Javad AI — پل احراز هویت
 * ---------------------------------------------------------------------
 * از نشست موجود سامانه آزمون استفاده می‌کند (same PHP session).
 * اگر کاربر وارد نشده باشد، حالت internal اجازه نمی‌دهد.
 */

declare(strict_types=1);

/**
 * شروع نشست با پارامترهای یکسان در همهٔ فایل‌ها.
 *
 * چرا لازم است: اگر یک فایل کوکی را با مسیر یا نام دیگری بسازد،
 * مرورگر دو کوکی جدا نگه می‌دارد و توکن CSRF صفحه در نشستِ
 * endpoint پیدا نمی‌شود — یعنی «نشست منقضی شده» برای همهٔ پیام‌ها.
 */
function javad_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    if (headers_sent()) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    ob_start();
    @session_start();
    ob_end_clean();
}

/** آیا کاربر واردشده است؟ (سازگار با ساختار سامانه آزمون) */
function javad_current_user(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return null;
    }
    // سامانه آزمون از این کلیدها استفاده می‌کند
    foreach (['user_id', 'auth_user_id', 'admin_id'] as $k) {
        if (!empty($_SESSION[$k])) {
            return [
                'id' => (string)$_SESSION[$k],
                'role' => $k === 'admin_id' ? 'admin' : 'user',
            ];
        }
    }
    if (!empty($_SESSION['user']) && is_array($_SESSION['user'])) {
        return [
            'id' => (string)($_SESSION['user']['id'] ?? 'anon'),
            'role' => (string)($_SESSION['user']['role'] ?? 'user'),
        ];
    }
    return null;
}

/** شناسه ناشناس پایدار برای محدودیت نرخ کاربران مهمان. */
function javad_anon_id(): string
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        if (empty($_SESSION['javad_anon'])) {
            $_SESSION['javad_anon'] = 'anon-' . bin2hex(random_bytes(8));
        }
        return (string)$_SESSION['javad_anon'];
    }
    return 'anon-' . substr(hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 16);
}

/** شناسه کاربر برای محدودیت نرخ. */
function javad_actor_id(): string
{
    $u = javad_current_user();
    return $u ? ('u:' . $u['id']) : javad_anon_id();
}

/**
 * آیا این درخواست اجازه دسترسی دارد؟
 * @return array{allowed:bool, reason:string, user:?array}
 */
function javad_check_access(): array
{
    if (!JAVAD_ENABLED) {
        return ['allowed' => false, 'reason' => 'disabled', 'user' => null];
    }
    if (JAVAD_ACCESS_MODE === 'maintenance') {
        return ['allowed' => false, 'reason' => 'maintenance', 'user' => null];
    }
    $user = javad_current_user();
    if (JAVAD_ACCESS_MODE === 'internal' && $user === null) {
        return ['allowed' => false, 'reason' => 'login_required', 'user' => null];
    }
    return ['allowed' => true, 'reason' => 'ok', 'user' => $user];
}

/** توکن CSRF — سازگار با الگوی سامانه. */
function javad_csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return '';
    }
    if (empty($_SESSION['javad_csrf'])) {
        $_SESSION['javad_csrf'] = bin2hex(random_bytes(16));
    }
    return (string)$_SESSION['javad_csrf'];
}

function javad_csrf_verify(?string $token): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return false;
    }
    $expected = (string)($_SESSION['javad_csrf'] ?? '');
    return $expected !== '' && is_string($token) && hash_equals($expected, $token);
}
