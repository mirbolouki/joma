<?php
/**
 * کتاب برند هوشمند — نمایش، چاپ/PDF و دانلود Markdown
 * @var array $brands
 * @var array|null $activeBrand
 */

$bookId = safe_id(q('id'));
$book = $bookId !== '' ? store_get('brands', $bookId) : $activeBrand;

if (!$book) {
    flash('warn', 'برندی برای ساخت کتاب انتخاب نشده است.');
    redirect('index.php', ['p' => 'brands']);
}

$checklist = [
    ['label' => 'پالت رنگ با کد HEX', 'ok' => !empty($book['visual']['palette'])],
    ['label' => 'فونت و تایپوگرافی', 'ok' => !empty($book['visual']['typography']['fa_font'])],
    ['label' => 'لحن و باید/نباید', 'ok' => !empty($book['tone']['voice']) && !empty($book['tone']['do'])],
    ['label' => 'پیام اصلی و CTA', 'ok' => !empty($book['messages']['main_promise']) && !empty($book['messages']['cta']['primary'])],
    ['label' => 'قواعد لوگو', 'ok' => !empty($book['visual']['logo_rules'])],
    ['label' => 'کلمات ممنوع', 'ok' => !empty($book['banned_words'])],
    ['label' => 'منابع علمی پایه', 'ok' => !empty($book['evidence_base']['references'])],
];
$done = count(array_filter($checklist, static fn($c) => $c['ok']));
$completeness = (int)round($done / max(1, count($checklist)) * 100);

$samples = array_values(array_filter(store_all('content'), static fn($c) => ($c['brand_id'] ?? '') === (string)$book['_id'] && ($c['status'] ?? '') === 'approved'));
$heroSvg = render_brand_svg($book, (string)($book['messages']['main_promise'] ?? $book['tagline'] ?? ''), (string)($book['name'] ?? ''), 'banner', (string)($book['messages']['cta']['primary'] ?? ''), (string)($book['tagline'] ?? ''));
$postSvg = render_brand_svg($book, (string)($book['tagline'] ?? $book['name'] ?? ''), (string)($book['name'] ?? ''), 'post', (string)($book['messages']['cta']['primary'] ?? ''), '');

$pageTitle = 'کتاب برند';
$activePage = 'brandbook';
include __DIR__ . '/layout_top.php';
?>

<div class="page-head">
  <div>
    <h1>کتاب برند — <?= e((string)$book['name']) ?></h1>
    <div class="sub">سند هویت بصری و نوشتاری؛ قابل چاپ، ذخیره PDF از چاپ مرورگر و دانلود Markdown.</div>
  </div>
  <div class="row">
    <a class="btn btn-ghost" href="<?= e(url('index.php', ['p' => 'export', 'kind' => 'brandbook', 'id' => (string)$book['_id']])) ?>">دانلود Markdown</a>
    <a class="btn btn-gold" href="<?= e(url('index.php', ['p' => 'export', 'kind' => 'brandbook_html', 'id' => (string)$book['_id']])) ?>" target="_blank" rel="noopener">نسخه چاپی</a>
  </div>
</div>

<div class="alert <?= $completeness >= 80 ? 'alert-ok' : 'alert-warn' ?>">
  کامل‌بودن هویت برند: <strong><?= e(fa_num($completeness)) ?>٪</strong> — <?= e(implode(' • ', array_map(static fn($c) => ($c['ok'] ? '✓ ' : '✗ ') . $c['label'], $checklist))) ?>
</div>

<div class="grid grid-2">
  <section class="card">
    <div class="card-head"><h2>۱. هویت و جایگاه</h2></div>
    <p class="small muted mt0">معرفی</p>
    <p><?= e((string)($book['summary'] ?? '')) ?></p>
    <div class="kv">
      <div><span>حوزه</span><strong><?= e((string)($book['field'] ?? '')) ?></strong></div>
      <div><span>شعار</span><strong><?= e((string)($book['tagline'] ?? '')) ?></strong></div>
      <div><span>پیام اصلی</span><strong><?= e((string)($book['messages']['main_promise'] ?? '')) ?></strong></div>
    </div>
    <p class="small muted">مخاطبان</p>
    <ul class="small"><?php foreach ((array)($book['audience'] ?? []) as $a): ?><li><?= e((string)$a) ?></li><?php endforeach; ?></ul>
    <p class="small muted">ارزش‌ها</p>
    <ul class="small"><?php foreach ((array)($book['values'] ?? []) as $a): ?><li><?= e((string)$a) ?></li><?php endforeach; ?></ul>
  </section>

  <section class="card">
    <div class="card-head"><h2>۲. لوگو و نشان</h2></div>
    <?php $logo = brand_logo_asset($book); ?>
    <?php if ($logo['url'] !== ''): ?>
      <div class="canvas"><img src="<?= e($logo['url']) ?>" alt="نشان برند <?= e((string)$book['name']) ?>" style="max-height:220px;border-radius:16px"></div>
    <?php else: ?>
      <div class="alert alert-warn">برای این برند لوگویی ثبت نشده است. در «هویت برند» فیلد لوگو را تکمیل کنید.</div>
    <?php endif; ?>
    <?php if ($logo['description'] !== ''): ?><p class="small"><?= e($logo['description']) ?></p><?php endif; ?>
    <ul class="small mt2"><?php foreach ((array)($book['visual']['logo_rules'] ?? []) as $r): ?><li><?= e((string)$r) ?></li><?php endforeach; ?></ul>
  </section>

  <section class="card">
    <div class="card-head"><h2>۳. پالت رنگ</h2></div>
    <div class="swatches">
      <?php foreach ((array)($book['visual']['palette'] ?? []) as $k => $v): ?>
        <div class="swatch">
          <div class="chip" style="background:<?= e((string)$v) ?>"></div>
          <div class="meta"><strong><?= e((string)$k) ?></strong><code><?= e((string)$v) ?></code></div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="card">
    <div class="card-head"><h2>۴. تایپوگرافی و لحن</h2></div>
    <div class="kv">
      <div><span>فونت</span><strong><?= e((string)($book['visual']['typography']['fa_font'] ?? 'Vazirmatn')) ?></strong></div>
      <div><span>وزن تیتر</span><strong><?= e((string)($book['visual']['typography']['heading_weight'] ?? '800')) ?></strong></div>
      <div><span>ارتفاع سطر</span><strong><?= e((string)($book['visual']['typography']['line_height'] ?? '1.65')) ?></strong></div>
      <div><span>جهت</span><strong>راست‌چین (RTL)</strong></div>
    </div>
    <p class="small muted">لحن</p>
    <p><?= e((string)($book['tone']['voice'] ?? '')) ?></p>
    <p class="small muted">بایدها / نبایدها</p>
    <div class="grid grid-2">
      <ul class="small"><?php foreach ((array)($book['tone']['do'] ?? []) as $a): ?><li><?= e((string)$a) ?></li><?php endforeach; ?></ul>
      <ul class="small"><?php foreach ((array)($book['tone']['dont'] ?? []) as $a): ?><li><?= e((string)$a) ?></li><?php endforeach; ?></ul>
    </div>
  </section>
</div>

<section class="card">
  <div class="card-head"><h2>۵. نمونه‌های آماده (تولیدشده از همین هویت)</h2></div>
  <div class="grid grid-2">
    <div>
      <p class="small muted mt0">بنر سایت</p>
      <div class="canvas"><?= $heroSvg['svg'] ?></div>
    </div>
    <div>
      <p class="small muted mt0">پست اینستاگرام</p>
      <div class="canvas"><?= $postSvg['svg'] ?></div>
    </div>
  </div>
</section>

<section class="card">
  <div class="card-head"><h2>۶. دستورالعمل تولید محتوا</h2></div>
  <div class="grid grid-2">
    <div>
      <h3>عبارات تأییدشده</h3>
      <div class="row">
        <?php foreach ((array)($book['approved_phrases'] ?? []) as $p): ?>
          <span class="badge badge-approved"><?= e((string)$p) ?></span>
        <?php endforeach; ?>
      </div>
      <h3 class="mt2">کلمات ممنوع</h3>
      <div class="row">
        <?php foreach ((array)($book['banned_words'] ?? []) as $p): ?>
          <span class="badge badge-high"><?= e((string)$p) ?></span>
        <?php endforeach; ?>
      </div>
    </div>
    <div>
      <h3>منابع علمی پایه</h3>
      <ul class="small"><?php foreach ((array)($book['evidence_base']['references'] ?? []) as $r): ?><li><?= e((string)$r) ?></li><?php endforeach; ?></ul>
      <p class="note">هر ادعای علمی در محتوای این برند باید به یکی از این منابع یا منبع داوری‌شده دیگر ارجاع دهد. اعداد بدون منبع منتشر نمی‌شوند.</p>
    </div>
  </div>
</section>

<?php if ($samples): ?>
<section class="card">
  <div class="card-head"><h2>۷. نمونه محتوای تأییدشده</h2><span class="muted small"><?= e(fa_num(count($samples))) ?> مورد</span></div>
  <div class="stack">
    <?php foreach (array_slice($samples, 0, 3) as $s): ?>
      <div>
        <strong class="small"><?= e((string)($s['title'] ?? '')) ?></strong>
        <div class="output light mt1"><?= e(excerpt((string)($s['text'] ?? ''), 600)) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php include __DIR__ . '/layout_bottom.php'; ?>
