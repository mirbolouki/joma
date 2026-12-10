<?php
/**
 * داشبورد یکپارچه — نگاه کلی برند فعال، آخرین تولیدات و وضعیت موتورها
 * @var array|null $activeBrand
 */
if (!$activeBrand) {
    include __DIR__ . '/no_brand.php';
    return;
}
$campaigns = array_filter(store_all('campaigns'), static fn($c) => ($c['brand_id'] ?? '') === (string)($activeBrand['_id'] ?? ''));
$contents = array_filter(store_all('content'), static fn($c) => ($c['brand_id'] ?? '') === (string)($activeBrand['_id'] ?? ''));
$seos = array_filter(store_all('seo'), static fn($s) => ($s['brand_id'] ?? '') === (string)($activeBrand['_id'] ?? ''));
$images = array_filter(store_all('images'), static fn($i) => ($i['brand_id'] ?? '') === (string)($activeBrand['_id'] ?? ''));

usort($contents, static fn($a, $b) => strcmp((string)($b['_created_at'] ?? ''), (string)($a['_created_at'] ?? '')));
usort($campaigns, static fn($a, $b) => strcmp((string)($b['_created_at'] ?? ''), (string)($a['_created_at'] ?? '')));

$caps = capability_status();
$pageTitle = 'داشبورد';
$activePage = 'dashboard';
include __DIR__ . '/layout_top.php';
?>

<div class="page-head">
  <div>
    <h1>داشبورد <?= e((string)($activeBrand['name'] ?? '')) ?></h1>
    <div class="sub"><?= e((string)($activeBrand['tagline'] ?? '')) ?></div>
  </div>
  <div class="row">
    <a class="btn btn-primary" href="<?= e(url('index.php', ['p' => 'content'])) ?>">تولید محتوای جدید</a>
    <a class="btn btn-ghost" href="<?= e(url('index.php', ['p' => 'campaigns'])) ?>">ساخت کمپین</a>
  </div>
</div>

<div class="grid grid-4">
  <div class="metric teal">
    <div class="val"><?= e(fa_num(count($contents))) ?></div>
    <div class="lbl">محتوای تولیدشده</div>
  </div>
  <div class="metric gold">
    <div class="val"><?= e(fa_num(count($campaigns))) ?></div>
    <div class="lbl">کمپین</div>
  </div>
  <div class="metric blue">
    <div class="val"><?= e(fa_num(count($images))) ?></div>
    <div class="lbl">طرح تصویری</div>
  </div>
  <div class="metric navy">
    <div class="val"><?= e(fa_num(count($seos))) ?></div>
    <div class="lbl">تحلیل سئو</div>
  </div>
</div>

<div class="grid grid-side mt3">
  <section class="card">
    <div class="card-head">
      <h2>آخرین محتواها</h2>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('index.php', ['p' => 'content'])) ?>">همه</a>
    </div>

    <?php if (!$contents): ?>
      <div class="empty">
        <?php $dashLogo = brand_logo_asset($activeBrand ?? []); ?>
        <?php if ($dashLogo['url'] !== ''): ?><img src="<?= e($dashLogo['url']) ?>" alt=""><?php endif; ?>
        <p>هنوز محتوایی ساخته نشده است. با یک موضوع ساده شروع کنید.</p>
        <a class="btn btn-primary" href="<?= e(url('index.php', ['p' => 'content'])) ?>">ساخت اولین محتوا</a>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>عنوان</th><th>نوع</th><th>وضعیت</th><th>تاریخ</th><th></th></tr></thead>
          <tbody>
          <?php foreach (array_slice($contents, 0, 8) as $c): ?>
            <tr>
              <td><?= e(excerpt((string)($c['title'] ?? ''), 52)) ?></td>
              <td class="muted small"><?= e((string)($c['channel'] ?? '')) ?></td>
              <td><span class="badge badge-<?= e((string)($c['status'] ?? 'draft')) ?>"><?= e(status_fa((string)($c['status'] ?? 'draft'))) ?></span></td>
              <td class="muted small"><?= e(fa_date((string)($c['_created_at'] ?? ''))) ?></td>
              <td><a class="btn btn-ghost btn-sm" href="<?= e(url('index.php', ['p' => 'content', 'id' => (string)($c['_id'] ?? '')])) ?>">مشاهده</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <aside class="stack">
    <section class="card">
      <div class="card-head"><h3>وضعیت موتورها</h3></div>
      <div class="stat-line"><span>موتور متن</span><strong><?= $caps['ai_live'] ? 'مدل زبانی متصل' : 'محلی (قالب‌محور)' ?></strong></div>
      <div class="stat-line"><span>کلید API متن</span><strong><?= $caps['ai_mode'] === 'offline' ? 'حالت آفلاین' : ($caps['ai_ready'] ? 'تنظیم‌شده' : 'تنظیم نشده') ?></strong></div>
      <div class="stat-line"><span>موتور تصویر</span><strong><?= $caps['image_live'] ? 'ارائه‌دهنده متصل' : 'برداری (SVG)' ?></strong></div>
      <div class="stat-line"><span>واکشی آدرس در سئو</span><strong><?= $caps['seo_fetch'] ? 'فعال' : 'خاموش' ?></strong></div>
      <div class="stat-line"><span>API رسمی Pomelli</span><strong>وجود ندارد</strong></div>
      <p class="note mt2">همه خروجی‌ها پیش‌نویس‌اند و بدون تأیید شما منتشر نمی‌شوند. هیچ اتصالی به سایت‌های زنده برقرار نمی‌شود.</p>
    </section>

    <section class="card">
      <div class="card-head"><h3>هویت فعال: <?= e((string)($activeBrand['name'] ?? '')) ?></h3></div>
      <?php $pal = (array)($activeBrand['visual']['palette'] ?? []); ?>
      <div class="swatches">
        <?php foreach (array_slice($pal, 0, 6, true) as $k => $v): ?>
          <div class="swatch">
            <div class="chip" style="background:<?= e((string)$v) ?>"></div>
            <div class="meta"><strong><?= e((string)$k) ?></strong><code><?= e((string)$v) ?></code></div>
          </div>
        <?php endforeach; ?>
      </div>
      <a class="btn btn-ghost btn-sm mt2" href="<?= e(url('index.php', ['p' => 'brands'])) ?>">ویرایش Business DNA</a>
    </section>
  </aside>
</div>

<?php
include __DIR__ . '/layout_bottom.php';

