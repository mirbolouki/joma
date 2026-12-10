<?php
/**
 * داشبورد بدون برند فعال — انتخاب صریح برند توسط مدیر
 * هیچ برندی خودکار فعال نمی‌شود تا محتوا با هویت اشتباه ساخته نشود.
 */
include __DIR__ . '/layout_top.php';
?>
<div class="page-head">
  <div>
    <h1>انتخاب برند فعال</h1>
    <div class="sub">هر برند هویت، پالت، لوگو، لحن و قواعد محتوای مستقل دارد. برای جلوگیری از مخلوط‌شدن اطلاعات، ابتدا برند را انتخاب کنید.</div>
  </div>
</div>

<section class="card">
  <div class="card-head"><h2>برندهای شما</h2><span class="muted small"><?= e(fa_num(count($brands))) ?> برند</span></div>
  <div class="grid grid-2">
    <?php foreach ($brands as $b): ?>
      <?php $logo = brand_logo_asset($b); ?>
      <form method="post" class="card" style="padding:16px;margin:0">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="switch_brand">
        <input type="hidden" name="brand_id" value="<?= e((string)$b['_id']) ?>">
        <input type="hidden" name="back" value="index.php">
        <div class="row" style="align-items:center;gap:12px">
          <?php if ($logo['url'] !== ''): ?>
            <img src="<?= e($logo['url']) ?>" alt="" width="52" height="52" style="border-radius:12px;object-fit:contain;background:#fff">
          <?php endif; ?>
          <div>
            <strong><?= e((string)($b['name'] ?? '')) ?></strong>
            <div class="dim small"><?= e(excerpt((string)($b['tagline'] ?? ''), 60)) ?></div>
          </div>
        </div>
        <div class="row mt2">
          <button class="btn btn-primary btn-sm" type="submit">انتخاب این برند</button>
          <a class="btn btn-ghost btn-sm" href="<?= e(url('index.php', ['p' => 'brands', 'id' => (string)$b['_id']])) ?>">مشاهده هویت</a>
        </div>
      </form>
    <?php endforeach; ?>
  </div>
</section>

<section class="card">
  <div class="card-head"><h3>چرا انتخاب صریح؟</h3></div>
  <p class="small muted mt0">اگر برندی خودکار انتخاب شود، ممکن است محتوای یک برند با رنگ، لوگو یا لحن برند دیگر ساخته شود. این پنل هیچ اطلاعاتی را بین برندها جابه‌جا نمی‌کند مگر با انتخاب و تأیید مدیر.</p>
</section>

<?php include __DIR__ . '/layout_bottom.php'; ?>
