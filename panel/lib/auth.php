<?php
/**
 * JOMA Studio — احراز هویت و کنترل دسترسی
 * ---------------------------------------------------------------------
 * - حساب مدیر در data/settings/auth.json نگهداری می‌شود (هش رمز، نه متن ساده).
 * - رمز اولیه: از متغیر محیطی JOMA_ADMIN_PASSWORD یا در اولین اجرا تولید
 *   می‌شود و یک بار روی صفحه نصب نمایش داده می‌شود.
 * - نشست با کوکی HttpOnly + SameSite؛ قفل موقت پس از تلاش‌های ناموفق.
 */

declare(strict_types=1);

function auth_file(): string
{
    return JOMA_DATA . '/settings/auth.json';
}

function auth_boot(): void
{
    // در حالت آزمون: همه خروجی بافر است و نشست یک‌بار در بالاترین سطح باز می‌شود
    if (defined('JOMA_TEST_MODE') && JOMA_TEST_MODE === true) {
        return; // نشست در خود آزمون باز می‌شود
    }
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    // نشست‌ها در پوشه خصوصی داده‌ها ذخیره می‌شوند (خارج از دسترس وب)
    $sessDir = JOMA_DATA . '/sessions';
    if (!is_dir($sessDir)) {
        @mkdir($sessDir, 0770, true);
    }
    if (is_dir($sessDir) && is_writable($sessDir)) {
        session_save_path($sessDir);
        @chmod($sessDir, 0770);
        $sessHt = $sessDir . '/.htaccess';
        if (!is_file($sessHt)) {
            @file_put_contents($sessHt, "Require all denied\n");
        }
    }

    session_name(JOMA_SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'secure' => $secure,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    session_start();
}

/** آیا حساب مدیر ساخته شده است؟ */
function auth_installed(): bool
{
    $a = json_read(auth_file(), []);
    return !empty($a['password_hash']);
}

/**
 * ساخت حساب مدیر. اگر رمزی تعیین نشده باشد، یک رمز تصادفی تولید و
 * فقط یک بار به فراخواننده برگردانده می‌شود تا به کاربر نشان دهد.
 */
function auth_install(?string $username = null, ?string $password = null): array
{
    $username = $username ?: 'admin';
    $generated = false;
    if ($password === null || $password === '') {
        $password = 'joma-' . substr(bin2hex(random_bytes(6)), 0, 10);
        $generated = true;
    }
    $data = [
        'username' => $username,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'created_at' => now_iso(),
        'role' => 'owner',
    ];
    json_write(auth_file(), $data);
    return ['username' => $username, 'password' => $generated ? $password : null, 'generated' => $generated];
}

function auth_user(): ?array
{
    if (empty($_SESSION['admin_user'])) {
        return null;
    }
    return ['username' => (string)$_SESSION['admin_user'], 'role' => (string)($_SESSION['admin_role'] ?? 'owner')];
}

function auth_logged_in(): bool
{
    return auth_user() !== null;
}

/** تلاش برای ورود. خروجی: ['ok'=>bool,'message'=>string,'wait'=>int] */
function auth_login(string $username, string $password): array
{
    $a = json_read(auth_file(), []);
    $key = 'login_fail';
    $state = $_SESSION[$key] ?? ['count' => 0, 'until' => 0];

    if (($state['until'] ?? 0) > time()) {
        return [
            'ok' => false,
            'wait' => (int)$state['until'] - time(),
            'message' => 'به دلیل تلاش‌های ناموفق، ورود موقتاً قفل است.',
        ];
    }

    $hash = (string)($a['password_hash'] ?? '');
    $userOk = hash_equals((string)($a['username'] ?? ''), $username);
    $passOk = $hash !== '' && password_verify($password, $hash);

    if ($userOk && $passOk) {
        unset($_SESSION[$key]);
        if (session_status() === PHP_SESSION_ACTIVE && !test_mode()) {
            session_regenerate_id(true);
        }
        $_SESSION['admin_user'] = (string)$a['username'];
        $_SESSION['admin_role'] = (string)($a['role'] ?? 'owner');
        $_SESSION['login_at'] = time();
        return ['ok' => true, 'wait' => 0, 'message' => 'خوش آمدید.'];
    }

    $state['count'] = (int)($state['count'] ?? 0) + 1;
    if ($state['count'] >= JOMA_LOGIN_MAX_ATTEMPTS) {
        $state = ['count' => 0, 'until' => time() + JOMA_LOGIN_LOCK_MINUTES * 60];
    }
    $_SESSION[$key] = $state;

    return ['ok' => false, 'wait' => 0, 'message' => 'نام کاربری یا رمز عبور نادرست است.'];
}

function auth_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool)$p['secure'], (bool)$p['httponly']);
    }
    session_destroy();
}

function auth_change_password(string $current, string $new): array
{
    $a = json_read(auth_file(), []);
    if (!password_verify($current, (string)($a['password_hash'] ?? ''))) {
        return ['ok' => false, 'message' => 'رمز فعلی نادرست است.'];
    }
    if (mb_strlen($new, 'UTF-8') < 8) {
        return ['ok' => false, 'message' => 'رمز جدید باید حداقل ۸ کاراکتر باشد.'];
    }
    $a['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
    $a['updated_at'] = now_iso();
    json_write(auth_file(), $a);
    return ['ok' => true, 'message' => 'رمز عبور تغییر کرد.'];
}

/** محافظت از صفحات مدیریت — بدون ورود، به صفحه login هدایت می‌شود */
function require_admin(): void
{
    if (!auth_installed()) {
        redirect('install.php');
    }
    if (!auth_logged_in()) {
        // در آزمون، هدایت به ورود هم باید قابل بررسی باشد ولی نشست را عوض نکند
        $_SESSION['_auth_required'] = 1;
        redirect('index.php', ['p' => 'login']);
    }
}
