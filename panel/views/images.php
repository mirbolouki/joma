<?php
/**
 * استودیوی تصویر — ساخت بنر/پست/استوری از توکن‌های هویت برند
 * @var array $activeBrand
 */

$formats = [
    'post' => 'پست اینستاگرام (۱۰۸۰×۱۰۸۰)',
    'story' => 'استوری (۱۰۸۰×۱۹۲۰)',
    'banner' => 'بنر سایت (۱۲۰۰×۶۳۰)',
    'article' => 'تصویر مقاله (۱۲۰۰×۸۰۰)',
];

$lastId = safe_id(q('id'));
$last = null;
if ($lastId !== '') {
    $last = store_get('images', $lastId);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');

    if ($action === 'render') {
        $headline = post('headline');
        if ($headline === '') {
            flash('error', 'تیتر تصویر را وارد کنید.');
        } else {
            $res = image_create($activeBrand, [
                'headline' => $headline,
                'kicker' => post('kicker'),
                'body' => post('body'),
                'cta' => post('cta'),
                'format' => post('format'),
            ]);
            if ($res['ok']) {
                flash('ok', 'طرح ساخته شد. ' . $res['note']);
                redirect('index.php', ['p' => 'images', 'id' => $res['id']]);
            }
            flash('error', 'ساخت طرح ناموفق بود.');
        }
    }

    if ($action === 'delete') {
        store_delete('images', safe_id(post('image_id')));
        flash('ok', 'طرح حذف شد.');
        redirect('index.php', ['p' => 'images']);
    }
}

$items = array_values(array_filter(store_all('images'), static fn($i) => ($i['brand_id'] ?? '') === (string)$activeBrand['_id']));
usort($items, static fn($a, $b) => strcmp((string)($b['_created_at'] ?? ''), (string)($a['_created_at'] ?? '')));

$pageTitle = 'استودیوی تصویر';
$activePage = 'images';
include __DIR__ . '/layout_top.php';

$lastSvg = '';
$last['_id'] = $last['_id'] ?? $lastId;
$lastFile = (string)($last['file'] ?? '');
if ($lastFile !== '') {
    $full = JOMA_DATA . '/' . $lastFile;
    if (is_file($full)) {
        $lastSvg = (string)@file_get_contents($full);
    }
}
?>

<div class="page-head">
  <div>
    <h1>استودیوی تصویر و محتوای تبلیغاتی</h1>
    <div class="sub">خروجی برداری از پالت و فونت همان برند؛ قابل دانلود و ویرایش در ایلاستریتور/فیگما.</div>
  </div>
</div>

<div class="alert alert-info">
  <strong>شفاف‌سازی فنی:</strong>
  تولید تصویر رستری با متن فارسی (PNG/JPG) نیازمند Imagick یا یک API تصویر است و در این نصب فعال نیست؛
  بنابراین به‌جای ادعای تولید عکس، طرح‌های برداری SVG از هویت واقعی برند ساخته می‌شود.
  برای اتصال API تصویر، مقدار <code>JOMA_IMAGE_MODE=custom</code> و آدرس سرویس را در <code>config.local.php</code> تنظیم کنید.
</div>

<div class="grid grid-side">
  <div class="stack">
    <section class="card">
      <div class="card-head"><h2>ساخت طرح</h2></div>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="render">
        <div class="field">
          <label for="headline">تیتر اصلی</label>
          <input id="headline" name="headline" required maxlength="120" placeholder="مثال: امروز فقط یک کار؛ همان کافی است.">
        </div>
        <div class="field-row">
          <div class="field">
            <label for="kicker">بالانویس (کیکر)</label>
            <input id="kicker" name="kicker" maxlength="60" value="<?= e((string)($activeBrand['name'] ?? '')) ?>">
          </div>
          <div class="field">
            <label for="format">قالب</label>
            <select id="format" name="format">
              <?php foreach ($formats as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="field">
          <label for="body">متن توضیحی کوتاه (اختیاری)</label>
          <input id="body" name="body" maxlength="140">
        </div>
        <div class="field">
          <label for="cta">فراخوان اقدام</label>
          <input id="cta" name="cta" maxlength="40" value="<?= e((string)($activeBrand['messages']['cta']['primary'] ?? '')) ?>">
        </div>
        <button class="btn btn-primary" type="submit">ساخت طرح</button>
      </form>
    </section>

    <?php if ($lastSvg !== ''): ?>
      <section class="card">
        <div class="card-head">
          <h2>پیش‌نمایش طرح</h2>
          <div class="row">
            <button class="btn btn-ghost btn-sm" type="button" data-download-svg="#svg-canvas" data-filename="<?= e((string)$last['_id']) ?>">دانلود SVG</button>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('index.php', ['p' => 'export', 'kind' => 'image', 'id' => (string)$last['_id']])) ?>">دانلود از سرور</a>
          </div>
        </div>
        <div class="canvas" id="svg-canvas"><?= $lastSvg ?></div>
        <?php if (!empty($last['warnings'])): ?>
          <div class="alert alert-warn mt2"><?= e(implode(' • ', (array)$last['warnings'])) ?></div>
        <?php endif; ?>
        <div class="kv mt2">
          <div><span>برند</span><strong><?= e((string)($last['brand_name'] ?? $activeBrand['name'])) ?></strong></div>
          <div><span>قالب</span><strong><?= e((string)($last['format'] ?? '')) ?></strong></div>
          <div><span>ابعاد</span><strong><?= e(fa_num((int)($last['width'] ?? 0))) ?>×<?= e(fa_num((int)($last['height'] ?? 0))) ?></strong></div>
          <div><span>موتور</span><strong><?= e((string)($last['engine'] ?? 'svg')) === 'svg' ? 'برداری داخلی' : (string)($last['engine'] ?? '') ?></strong></div>
          <div><span>توکن‌های رنگ استفاده‌شده</span><strong><?= e(implode('، ', array_keys((array)($last['used_tokens'] ?? []))) ?: 'خنثی') ?></strong></div>
        </div>
        <form method="post" class="mt2" data-confirm="این طرح حذف شود؟">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="image_id" value="<?= e((string)$last['_id']) ?>">
          <button class="btn btn-danger btn-sm" type="submit">حذف طرح</button>
        </form>
      </section>
    <?php endif; ?>
  </div>

  <aside class="stack">
    <section class="card">
      <div class="card-head"><h3>طرح‌های این برند</h3><span class="muted small"><?= e(fa_num(count($items))) ?></span></div>
      <?php if (!$items): ?>
        <p class="muted small">هنوز طرحی ساخته نشده است.</p>
      <?php else: ?>
        <div class="stack">
          <?php foreach (array_slice($items, 0, 14) as $it): ?>
            <a class="card" style="padding:10px;display:block" href="<?= e(url('index.php', ['p' => 'images', 'id' => (string)$it['_id']])) ?>">
              <strong class="small"><?= e(excerpt((string)($it['headline'] ?? ''), 40)) ?></strong>
              <div class="dim small" style="margin-top:4px"><?= e((string)($it['format'] ?? '')) ?> • <?= e(fa_date((string)($it['_created_at'] ?? ''), false)) ?></div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <section class="card">
      <div class="card-head"><h3>قواعد تصویر این برند</h3></div>
      <p class="small muted mt0"><?= e((string)($activeBrand['visual']['image_style'] ?? '')) ?></p>
      <ul class="small muted" style="padding-inline-start:1.1rem">
        <?php foreach ((array)($activeBrand['visual']['logo_rules'] ?? []) as $r): ?>
          <li><?= e((string)$r) ?></li>
        <?php endforeach; ?>
      </ul>
    </section>
  </aside>
</div>

<?php include __DIR__ . '/layout_bottom.php'; ?>
