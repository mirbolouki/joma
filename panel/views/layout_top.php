<?php
/**
 * JOMA Studio — چیدمان مشترک (Header + Navigation)
 * @var string $pageTitle
 * @var string $activePage
 */

declare(strict_types=1);

security_headers();
$caps = capability_status();
$brands = isset($brands) && is_array($brands) && $brands ? $brands : store_all('brands');
$currentBrandId = (string)($_SESSION['brand_id'] ?? '');
$currentBrand = null;
foreach ($brands as $b) {
    if ((string)($b['_id'] ?? '') === $currentBrandId) {
        $currentBrand = $b;
    }
}
// اگر برند فعالی انتخاب نشده باشد، هیچ برندی خودکار فعال نمی‌شود

$nav = [
    ['p' => 'dashboard', 'label' => 'داشبورد', 'icon' => 'M3 12l9-9 9 9M5 10v10h14V10'],
    ['p' => 'brands', 'label' => 'هویت برند', 'icon' => 'M12 3l9 5v8l-9 5-9-5V8l9-5z'],
    ['p' => 'campaigns', 'label' => 'کمپین‌ها', 'icon' => 'M3 11l18-8-8 18-2-8-8-2z'],
    ['p' => 'content', 'label' => 'تولید محتوا', 'icon' => 'M4 5h16M4 12h16M4 19h10'],
    ['p' => 'images', 'label' => 'استودیوی تصویر', 'icon' => 'M4 5h16v14H4zM8 11l3 3 3-4 4 5H6l4-4z'],
    ['p' => 'seo', 'label' => 'سئو', 'icon' => 'M11 4a7 7 0 100 14 7 7 0 000-14zm9 16l-4.5-4.5'],
    ['p' => 'brandbook', 'label' => 'کتاب برند', 'icon' => 'M5 4h10a3 3 0 013 3v13H8a3 3 0 01-3-3V4z'],
    ['p' => 'settings', 'label' => 'تنظیمات', 'icon' => 'M12 15a3 3 0 100-6 3 3 0 000 6zm8-3l2 1-2 4-2-1-2 1v2h-4v-2l-2-1-2 1-2-4 2-1 2-1V9L8 8l2-4 2 1 2-1V2h4v2l2 1 2-1 2 4-2 1z'],
];
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title><?= e($pageTitle ?? 'استودیو') ?> | <?= e(JOMA_APP_NAME) ?></title>
<link rel="stylesheet" href="<?= e(JOMA_BASE_URL) ?>/assets/css/panel.css?v=<?= e(JOMA_VERSION) ?>">
<link rel="icon" href="<?= e(app_identity_logo()) ?>">
</head>
<body class="app">
<a class="skip" href="#main">پرش به محتوا</a>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand-mark" href="<?= e(url()) ?>">
      <img src="<?= e(app_identity_logo()) ?>" alt="استودیوی جوما" width="40" height="40">
      <span>
        <strong>استودیوی هوشمند جوما</strong>
        <small>
          <?php if (!empty($currentBrand['name'])): ?>
            برند فعال: <?= e((string)$currentBrand['name']) ?>
          <?php else: ?>
            برندی انتخاب نشده
          <?php endif; ?>
        </small>
      </span>
    </a>

    <div class="topbar-actions">
      <?php if ($brands): ?>
      <form method="post" action="<?= e(url('index.php')) ?>" class="brand-switch">
        <input type="hidden" name="action" value="switch_brand">
        <?= csrf_field() ?>
        <label class="sr-only" for="brand-pick">انتخاب برند</label>
        <select id="brand-pick" name="brand_id" onchange="this.form.submit()">
          <?php foreach ($brands as $b): ?>
            <option value="<?= e((string)$b['_id']) ?>" <?= $currentBrand && $b['_id'] === $currentBrand['_id'] ? 'selected' : '' ?>>
              <?= e((string)($b['name'] ?? '')) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </form>
      <?php endif; ?>
      <span class="pill <?= $caps['ai_live'] ? 'pill-live' : 'pill-local' ?>">
        <?= $caps['ai_live'] ? 'موتور: مدل زبانی متصل' : 'موتور: محلی (بدون API)' ?>
      </span>
      <a class="btn btn-ghost" href="<?= e(url('index.php', ['p' => 'logout'])) ?>">خروج</a>
    </div>
  </div>
</header>

<div class="shell">
  <nav class="sidebar" aria-label="منوی اصلی">
    <ul>
      <?php foreach ($nav as $item): ?>
        <li>
          <a href="<?= e(url('index.php', ['p' => $item['p']])) ?>" class="<?= ($activePage ?? '') === $item['p'] ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="<?= e($item['icon']) ?>"/></svg>
            <span><?= e($item['label']) ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
    <div class="sidebar-foot">
      <small>نسخه <?= e(fa_num(JOMA_VERSION)) ?></small>
      <small><?= e(fa_date(null, false)) ?></small>
    </div>
  </nav>

  <main id="main" class="content">
    <?php if (JOMA_PREVIEW): ?>
      <div class="alert alert-info" style="margin-bottom:14px">
        <strong>حالت پیش‌نمایش محلی:</strong> ورود خودکار دمو فعال است و داده‌ها در پوشه موقت نگه داشته می‌شوند.
        برای اجرای واقعی روی هاست، متغیر <code>JOMA_PREVIEW</code> را تنظیم نکنید؛ در آن حالت نصب و ورود با رمز الزامی است.
      </div>
    <?php endif; ?>
    <?php foreach (take_flashes() as $f): ?>
      <div class="alert alert-<?= e((string)$f['type']) ?>"><?= e((string)$f['message']) ?></div>
    <?php endforeach; ?>
