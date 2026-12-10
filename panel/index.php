<?php
/**
 * JOMA Studio — نقطه ورود و مسیریاب
 * ---------------------------------------------------------------------
 * مسیرها:
 *   index.php                    → داشبورد
 *   index.php?p=login            → ورود
 *   index.php?p=brands           → هویت برند (Business DNA)
 *   index.php?p=campaigns        → کمپین‌ها
 *   index.php?p=content          → تولید محتوا
 *   index.php?p=images           → استودیوی تصویر
 *   index.php?p=seo              → تحلیل سئو
 *   index.php?p=brandbook        → کتاب برند
 *   index.php?p=settings         → تنظیمات و گزارش وضعیت
 *   index.php?p=export&id=…      → دانلود خروجی
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/helpers.php';
require_once __DIR__ . '/lib/store.php';
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/ai.php';
require_once __DIR__ . '/lib/image.php';
require_once __DIR__ . '/lib/seo.php';

auth_boot();

if (JOMA_PREVIEW) {
    // پیش‌نمایش: نصب و ورود خودکار با حساب دمو (فقط برای ارائه محلی)
    if (!auth_installed()) {
        auth_install('demo', 'demo-preview-' . substr(bin2hex(random_bytes(4)), 0, 8));
        $seeds = glob(__DIR__ . '/seeds/brand-*.json') ?: [];
        foreach ($seeds as $seed) {
            $data = json_read($seed, []);
            $sid = safe_id((string)($data['_id'] ?? ''));
            if ($sid !== '' && !is_file(store_path('brands', $sid))) {
                store_put('brands', $sid, $data, false);
            }
        }
        @mkdir(JOMA_DATA, 0775, true);
        @file_put_contents(JOMA_DATA . '/.htaccess', "Require all denied\n");
    }
    if (!auth_logged_in()) {
        $_SESSION['admin_user'] = 'demo';
        $_SESSION['admin_role'] = 'owner';
    }
}

if (!auth_installed()) {
    redirect('install.php');
}

$page = q('p', 'dashboard');

// ---------- خروج ----------
if ($page === 'logout') {
    auth_logout();
    redirect('index.php', ['p' => 'login']);
}

// ---------- ورود ----------
if ($page === 'login') {
    if (auth_logged_in()) {
        redirect('index.php');
    }
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $res = auth_login(post('username'), post('password'));
        if ($res['ok']) {
            redirect('index.php');
        }
        $error = $res['message'];
    }
    $pageTitle = 'ورود';
    include __DIR__ . '/views/login.php';
    stop();
}

require_admin();

// ---------- عملیات POST (تغییر برند فعال) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'switch_brand') {
    csrf_check();
    $bid = safe_id(post('brand_id'));
    if ($bid !== '' && is_file(store_path('brands', $bid))) {
        $_SESSION['brand_id'] = $bid;
    }
    redirect(post('back') !== '' ? post('back') : 'index.php', post('back') === '' ? ['p' => $page] : []);
}

// ---------- بارگذاری برند فعال ----------
$brands = store_all('brands');
$activeBrand = null;
foreach ($brands as $b) {
    if ((string)$b['_id'] === (string)($_SESSION['brand_id'] ?? '')) {
        $activeBrand = $b;
    }
}
// هیچ برندی به‌صورت خودکار انتخاب نمی‌شود: مدیر باید برند فعال را تعیین کند
// تا محتوای یک برند به‌اشتباه با هویت برند دیگر ساخته نشود.
if (!$activeBrand && !in_array($page, ['settings', 'brands', 'dashboard'], true)) {
    flash('warn', 'ابتدا برند فعال را انتخاب کنید. محتوا فقط برای برند انتخاب‌شده ساخته می‌شود و هویت برندها با هم مخلوط نمی‌شود.');
    redirect('index.php', ['p' => 'brands']);
}

// داشبورد بدون برند فعال هم باز می‌شود تا مدیر ابتدا هویت‌ها را مرور و انتخاب کند
if (!$activeBrand && $page === 'dashboard') {
    $pageTitle = 'داشبورد';
    $activePage = 'dashboard';
    include __DIR__ . '/views/no_brand.php';
    stop();
}

$pageTitle = 'داشبورد';
$activePage = $page;

$allowed = ['dashboard', 'brands', 'campaigns', 'content', 'images', 'seo', 'brandbook', 'settings', 'export'];
if (!in_array($page, $allowed, true)) {
    $page = 'dashboard';
    $activePage = 'dashboard';
}

if ($page === 'export') {
    require __DIR__ . '/export.php';
    stop();
}

$viewFile = __DIR__ . '/views/' . $page . '.php';
if (!is_file($viewFile)) {
    http_response_code(404);
    stop('صفحه یافت نشد');
}

include $viewFile;
