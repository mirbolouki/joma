<?php /** ورود مدیر */ ?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>ورود | <?= e(JOMA_APP_NAME) ?></title>
<link rel="stylesheet" href="<?= e(JOMA_BASE_URL) ?>/assets/css/panel.css?v=<?= e(JOMA_VERSION) ?>">
</head>
<body class="auth-site">
<main class="auth-card">
  <img class="auth-logo" src="<?= e(JOMA_BASE_URL) ?>/assets/joma-owl-logo.png" alt="جوما" width="86" height="86">
  <h1>استودیوی هوشمند جوما</h1>
  <p class="muted small">ورود مدیر برای مدیریت هویت برند، کمپین و محتوا</p>

  <?php if (!empty($error)): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" class="form" action="<?= e(url('index.php', ['p' => 'login'])) ?>">
    <?= csrf_field() ?>
    <div class="field">
      <label for="username">نام کاربری</label>
      <input id="username" name="username" autocomplete="username" required autofocus>
    </div>
    <div class="field">
      <label for="password">رمز عبور</label>
      <input id="password" name="password" type="password" autocomplete="current-password" required>
    </div>
    <button class="btn btn-primary btn-block" type="submit">ورود</button>
  </form>
  <p class="auth-foot">داده‌ها فقط روی همین سرور ذخیره می‌شوند.</p>
</main>
</body>
</html>
