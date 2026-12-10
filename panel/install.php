<?php
/**
 * JOMA Studio — نصب اولیه
 * ساخت حساب مدیر و کپی هویت برندهای پایه از پوشه seeds
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/helpers.php';
require_once __DIR__ . '/lib/store.php';
require_once __DIR__ . '/lib/auth.php';

security_headers();
auth_boot();

if (auth_installed()) {
    redirect('index.php', ['p' => 'login']);
}

$result = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = post('username', 'admin');
    $password = post('password');
    $confirm = post('confirm');

    if (!preg_match('/^[a-zA-Z0-9_.-]{3,32}$/', $username)) {
        $error = 'نام کاربری باید ۳ تا ۳۲ کاراکتر لاتین باشد.';
    } elseif (mb_strlen($password, 'UTF-8') < 8) {
        $error = 'رمز عبور باید حداقل ۸ کاراکتر باشد.';
    } elseif ($password !== $confirm) {
        $error = 'رمز عبور و تکرار آن یکسان نیست.';
    } else {
        $created = auth_install($username, $password);
        // کپی برندهای پایه اگر هنوز ساخته نشده‌اند
        $seeds = glob(__DIR__ . '/seeds/brand-*.json') ?: [];
        foreach ($seeds as $seed) {
            $data = json_read($seed, []);
            $id = safe_id((string)($data['_id'] ?? ''));
            if ($id !== '' && !is_file(store_path('brands', $id))) {
                store_put('brands', $id, $data, false);
            }
        }
        // فایل‌های .htaccess محافظتی برای داده‌ها
        $ht = JOMA_DATA . '/.htaccess';
        if (!is_file($ht)) {
            @mkdir(JOMA_DATA, 0775, true);
            @file_put_contents($ht, "Require all denied\n<IfModule !mod_authz_core.c>\n  Deny from all\n</IfModule>\n");
        }
        $result = $created;
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>نصب استودیوی جوما</title>
<link rel="stylesheet" href="<?= e(JOMA_BASE_URL) ?>/assets/css/panel.css?v=<?= e(JOMA_VERSION) ?>">
</head>
<body class="auth-site">
<main class="auth-card">
  <img class="auth-logo" src="<?= e(JOMA_BASE_URL) ?>/assets/joma-owl-logo.png" alt="جوما" width="92" height="92">
  <h1>استودیوی هوشمند جوما</h1>
  <p class="muted">نصب اولیه: ساخت حساب مدیر و بارگذاری هویت برندهای پایه.</p>

  <?php if ($result): ?>
    <div class="alert alert-ok">
      حساب مدیر ساخته شد. حالا می‌توانید وارد شوید.
    </div>
    <div class="kv">
      <div><span>نام کاربری</span><strong><?= e($result['username']) ?></strong></div>
      <div><span>وضعیت</span><strong>رمز به‌صورت هش ذخیره شد</strong></div>
    </div>
    <p class="muted small">برندهای «دکتر جواد میربلوکی» و «جوما» از هویت استخراج‌شده از سایت فعلی به‌عنوان داده پایه ساخته شدند؛ آن‌ها را در بخش هویت برند ویرایش کنید.</p>
    <a class="btn btn-primary btn-block" href="<?= e(url('index.php', ['p' => 'login'])) ?>">ورود به استودیو</a>
  <?php else: ?>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <div class="field">
        <label for="username">نام کاربری مدیر</label>
        <input id="username" name="username" value="<?= e(post('username', 'admin')) ?>" autocomplete="username" required>
      </div>
      <div class="field">
        <label for="password">رمز عبور (حداقل ۸ کاراکتر)</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required>
      </div>
      <div class="field">
        <label for="confirm">تکرار رمز عبور</label>
        <input id="confirm" name="confirm" type="password" autocomplete="new-password" required>
      </div>
      <button class="btn btn-primary btn-block" type="submit">ساخت حساب و نصب</button>
    </form>
    <p class="muted small">پوشه <code>data/</code> باید برای وب‌سرور قابل نوشتن باشد و از دسترس عمومی خارج بماند.</p>
  <?php endif; ?>
</main>
</body>
</html>
