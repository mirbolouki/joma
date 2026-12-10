<?php
/**
 * مدیریت Business DNA — فهرست برندها، ویرایش و ساخت برند تازه
 * @var array $brands
 * @var array|null $activeBrand
 */

$editing = null;
$isNewBrand = q('id') === 'new';
$editId = $isNewBrand ? '' : safe_id(q('id'));
if ($editId !== '' && is_file(store_path('brands', $editId))) {
    $editing = store_get('brands', $editId);
} elseif ($editId !== '') {
    flash('error', 'برند مورد نظر پیدا نشد.');
}

// در حالت «برند جدید» فرم با یک DNA خالی باز می‌شود (هیچ داده‌ای از برند دیگر کپی نمی‌شود)
if ($isNewBrand) {
    $editing = [
        '_id' => '',
        'name' => '',
        'name_en' => '',
        'tagline' => '',
        'kind' => 'product',
        'status' => 'draft',
        'field' => '',
        'summary' => '',
        'audience' => [],
        'values' => [],
        'advantages' => [],
        'approved_phrases' => [],
        'banned_words' => [],
        'tone' => ['voice' => '', 'do' => [], 'dont' => []],
        'messages' => ['main_promise' => '', 'cta' => ['primary' => '', 'secondary' => '', 'soft' => '']],
        'visual' => ['palette' => [], 'typography' => ['fa_font' => 'Vazirmatn'], 'logo_rules' => []],
        'domains' => [],
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');

    if ($action === 'save_brand') {
        $id = safe_id(post('brand_id'));
        $isNew = $id === '' || !is_file(store_path('brands', $id));
        if ($isNew) {
            $id = new_id('brand');
        }
        $existing = $isNew ? [] : store_get('brands', $id);

        $palette = [];
        foreach (explode(',', post('palette_raw')) as $pair) {
            if (str_contains($pair, '=')) {
                [$k, $v] = array_map('trim', explode('=', $pair, 2));
                if (preg_match('/^#[0-9A-Fa-f]{6}$/', $v)) {
                    $palette[safe_id($k)] = strtoupper($v);
                }
            }
        }
        if (!$palette) {
            $palette = (array)($existing['visual']['palette'] ?? []);
        }

        $data = $existing;
        $data['name'] = post('name', (string)($existing['name'] ?? ''));
        $data['name_en'] = post('name_en', (string)($existing['name_en'] ?? ''));
        $data['tagline'] = post('tagline', (string)($existing['tagline'] ?? ''));
        $data['kind'] = post('kind', (string)($existing['kind'] ?? 'product'));
        $data['field'] = post('field', (string)($existing['field'] ?? ''));
        $data['summary'] = post('summary', (string)($existing['summary'] ?? ''));
        $data['audience'] = lines_to_array(post('audience'));
        $data['values'] = lines_to_array(post('values'));
        $data['advantages'] = lines_to_array(post('advantages'));
        $data['approved_phrases'] = lines_to_array(post('approved_phrases'));
        $data['banned_words'] = lines_to_array(post('banned_words'));
        $data['tone'] = [
            'voice' => post('tone_voice', (string)($existing['tone']['voice'] ?? '')),
            'do' => lines_to_array(post('tone_do')),
            'dont' => lines_to_array(post('tone_dont')),
            'reading_level' => (string)($existing['tone']['reading_level'] ?? ''),
        ];
        $data['messages'] = [
            'main_promise' => post('main_promise', (string)($existing['messages']['main_promise'] ?? '')),
            'sub_promises' => (array)($existing['messages']['sub_promises'] ?? []),
            'cta' => [
                'primary' => post('cta_primary', (string)($existing['messages']['cta']['primary'] ?? '')),
                'secondary' => post('cta_secondary', (string)($existing['messages']['cta']['secondary'] ?? '')),
                'soft' => (string)($existing['messages']['cta']['soft'] ?? ''),
            ],
        ];
        $data['visual'] = [
            'palette' => $palette,
            'primary_color' => $palette['teal_600'] ?? (string)($existing['visual']['primary_color'] ?? '#0D9488'),
            'secondary_color' => $palette['gold_400'] ?? (string)($existing['visual']['secondary_color'] ?? '#F59E0B'),
            'style' => post('visual_style', (string)($existing['visual']['style'] ?? '')),
            'typography' => [
                'fa_font' => post('font_family', 'Vazirmatn') ?: 'Vazirmatn',
                'heading_weight' => (string)($existing['visual']['typography']['heading_weight'] ?? '800'),
                'body_weight' => (string)($existing['visual']['typography']['body_weight'] ?? '400'),
                'line_height' => (string)($existing['visual']['typography']['line_height'] ?? '1.65'),
                'direction' => 'rtl',
            ],
            'mascot' => (array)($existing['visual']['mascot'] ?? []),
            'logo_rules' => lines_to_array(post('logo_rules')) ?: (array)($existing['visual']['logo_rules'] ?? []),
            'image_style' => post('image_style', (string)($existing['visual']['image_style'] ?? '')),
        ];
        $data['domains'] = lines_to_array(post('domains'));

        // لوگوی اختصاصی این برند (نباید با برند دیگر مشترک باشد)
        $logoAsset = preg_replace('/[^a-zA-Z0-9._-]/', '', post('logo_asset'));
        $data['visual']['logo'] = [
            'asset' => is_file(JOMA_ROOT . '/assets/' . $logoAsset) ? $logoAsset : '',
            'mascot_asset' => preg_replace('/[^a-zA-Z0-9._-]/', '', post('mascot_asset')),
            'brand_logo_asset' => $logoAsset,
            'description' => post('logo_description', (string)($existing['visual']['logo']['description'] ?? '')),
        ];

        // قواعد محتوای اختصاصی این برند (هیچ مقدار مشترکی به‌صورت خودکار درج نمی‌شود)
        $data['content_defaults'] = [
            'hashtags' => lines_to_array(post('hashtags')),
            'default_topic' => post('default_topic', ''),
            'reel_hook' => post('reel_hook', ''),
            'reel_shots' => lines_to_array(post('reel_shots')),
            'why_points' => lines_to_array(post('why_points')),
        ];
        $data['links'] = [
            'site' => (string)($existing['links']['site'] ?? ''),
            'test' => (string)($existing['links']['test'] ?? ''),
            'support' => (string)($existing['links']['support'] ?? ''),
            'bale' => (string)($existing['links']['bale'] ?? ''),
        ];
        $data['status'] = post('status', 'active');

        if ($data['name'] === '') {
            flash('error', 'نام برند الزامی است.');
        } elseif (store_put('brands', $id, $data)) {
            $_SESSION['brand_id'] = $id;
            flash('ok', $isNew ? 'برند جدید ساخته شد.' : 'هویت برند به‌روزرسانی شد (نسخه قبلی پشتیبان شد).');
            redirect('index.php', ['p' => 'brands', 'id' => $id]);
        } else {
            flash('error', 'ذخیره‌سازی ناموفق بود. دسترسی نوشتن پوشه data را بررسی کنید.');
        }
    }

    if ($action === 'restore_brand') {
        $id = safe_id(post('brand_id'));
        if (store_restore('brands', $id, post('backup'))) {
            flash('ok', 'نسخه پشتیبان بازگردانی شد.');
        } else {
            flash('error', 'بازگردانی ناموفق بود.');
        }
        redirect('index.php', ['p' => 'brands', 'id' => $id]);
    }

    if ($action === 'delete_brand') {
        $id = safe_id(post('brand_id'));
        if ($id === 'brand-mirbolouki' || $id === 'brand-joma') {
            flash('warn', 'برندهای پایه قابل حذف نیستند (برای حفظ یکپارچگی داده‌ها).');
        } elseif (store_delete('brands', $id)) {
            if ((string)($_SESSION['brand_id'] ?? '') === $id) {
                unset($_SESSION['brand_id']);
            }
            flash('ok', 'برند بایگانی و حذف شد (نسخه پشتیبان نگه داشته شد).');
        }
        redirect('index.php', ['p' => 'brands']);
    }
}

$pageTitle = 'هویت برند (Business DNA)';
$activePage = 'brands';
include __DIR__ . '/layout_top.php';


$paletteRaw = '';
if ($editing) {
    $pairs = [];
    foreach ((array)($editing['visual']['palette'] ?? []) as $k => $v) {
        $pairs[] = $k . '=' . $v;
    }
    $paletteRaw = implode(', ', $pairs);
}
?>

<div class="page-head">
  <div>
    <h1>هویت برند (Business DNA)</h1>
    <div class="sub">پروفایل مستقل هر برند: لحن، رنگ، فونت، مخاطب، مزیت‌ها و خطوط قرمز. همه تولیدها از همین‌جا تغذیه می‌شوند.</div>
  </div>
  <a class="btn btn-gold" href="<?= e(url('index.php', ['p' => 'brands', 'id' => 'new'])) ?>">برند جدید</a>
</div>

<div class="grid grid-side">
  <div class="stack">
    <?php if (!$editing): ?>
      <section class="card">
        <div class="card-head"><h2>برندهای موجود</h2><span class="muted small"><?= e(fa_num(count($brands))) ?> برند</span></div>
        <?php if (!$brands): ?>
          <div class="empty"><p>هنوز برندی وجود ندارد. یک برند تازه بسازید.</p></div>
        <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead><tr><th>برند</th><th>نوع</th><th>دامنه‌ها</th><th>آخرین ویرایش</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($brands as $b): ?>
              <tr>
                <td>
                  <strong><?= e((string)($b['name'] ?? '')) ?></strong>
                  <div class="muted small"><?= e(excerpt((string)($b['tagline'] ?? ''), 60)) ?></div>
                </td>
                <td class="muted small"><?= e(brand_kind_label((string)($b['kind'] ?? ''))) ?></td>
                <td class="muted small"><?= e(implode('، ', array_slice((array)($b['domains'] ?? []), 0, 2))) ?></td>
                <td class="muted small"><?= e(fa_date((string)($b['_updated_at'] ?? ''), false)) ?></td>
                <td class="row">
                  <a class="btn btn-ghost btn-sm" href="<?= e(url('index.php', ['p' => 'brands', 'id' => (string)$b['_id']])) ?>">ویرایش</a>
                  <a class="btn btn-ghost btn-sm" href="<?= e(url('index.php', ['p' => 'brandbook', 'id' => (string)$b['_id']])) ?>">کتاب برند</a>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </section>

      <section class="card">
        <div class="card-head"><h3>ساختار Business DNA</h3></div>
        <div class="grid grid-2">
          <div>
            <h4 class="small muted mt0">لایه هویت</h4>
            <ul class="small muted">
              <li>نام، حوزه، مخاطب هدف</li>
              <li>ارزش‌ها و مزیت رقابتی</li>
              <li>پیام اصلی و فراخوان‌ها</li>
            </ul>
          </div>
          <div>
            <h4 class="small muted mt0">لایه بیان</h4>
            <ul class="small muted">
              <li>لحن، بایدها و نبایدها</li>
              <li>کلمات تأییدشده و ممنوع</li>
              <li>سبک تصویر و پالت</li>
            </ul>
          </div>
        </div>
        <p class="note">هر برند پروفایل مستقل دارد؛ برند جوما به‌عنوان محصول، زیرمجموعه برند شخصی میربلوکی است اما لحن و پالت خودش را دارد.</p>
      </section>

    <?php else: ?>
      <section class="card">
        <div class="card-head">
          <h2><?= $isNewBrand ? 'ساخت برند جدید' : 'ویرایش: ' . e((string)($editing['name'] ?? '')) ?></h2>
          <a class="btn btn-ghost btn-sm" href="<?= e(url('index.php', ['p' => 'brands'])) ?>">بازگشت</a>
        </div>

        <form method="post" class="form">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save_brand">
          <input type="hidden" name="brand_id" value="<?= e((string)($editing['_id'] ?? '')) ?>">

          <div class="field-row">
            <div class="field">
              <label for="name">نام برند</label>
              <input id="name" name="name" value="<?= e((string)($editing['name'] ?? '')) ?>" required>
            </div>
            <div class="field">
              <label for="name_en">نام لاتین</label>
              <input id="name_en" name="name_en" value="<?= e((string)($editing['name_en'] ?? '')) ?>">
            </div>
          </div>

          <div class="field">
            <label for="tagline">شعار / جان‌مایه</label>
            <input id="tagline" name="tagline" value="<?= e((string)($editing['tagline'] ?? '')) ?>">
          </div>

          <div class="field-row">
            <div class="field">
              <label for="kind">نوع برند</label>
              <select id="kind" name="kind">
                <?php foreach (['product' => 'محصول', 'personal_practice' => 'برند شخصی/حرفه‌ای', 'service' => 'خدمت', 'sub_brand' => 'زیربرند'] as $k => $v): ?>
                  <option value="<?= e($k) ?>" <?= (string)($editing['kind'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="status">وضعیت</label>
              <select id="status" name="status">
                <option value="active" <?= (string)($editing['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>فعال</option>
                <option value="draft" <?= (string)($editing['status'] ?? '') === 'draft' ? 'selected' : '' ?>>پیش‌نویس</option>
              </select>
            </div>
          </div>

          <div class="field">
            <label for="field">حوزه فعالیت</label>
            <input id="field" name="field" value="<?= e((string)($editing['field'] ?? '')) ?>">
          </div>

          <div class="field">
            <label for="summary">معرفی کوتاه</label>
            <textarea id="summary" name="summary"><?= e((string)($editing['summary'] ?? '')) ?></textarea>
          </div>

          <div class="field-row">
            <div class="field">
              <label for="audience">مخاطبان هدف (هر خط یک مورد)</label>
              <textarea id="audience" name="audience"><?= e(implode("\n", (array)($editing['audience'] ?? []))) ?></textarea>
            </div>
            <div class="field">
              <label for="values">ارزش‌های برند (هر خط یک مورد)</label>
              <textarea id="values" name="values"><?= e(implode("\n", (array)($editing['values'] ?? []))) ?></textarea>
            </div>
          </div>

          <div class="field">
            <label for="tone_voice">لحن ارتباطی</label>
            <input id="tone_voice" name="tone_voice" value="<?= e((string)($editing['tone']['voice'] ?? '')) ?>">
          </div>

          <div class="field-row">
            <div class="field">
              <label for="tone_do">بایدها (هر خط یک مورد)</label>
              <textarea id="tone_do" name="tone_do"><?= e(implode("\n", (array)($editing['tone']['do'] ?? []))) ?></textarea>
            </div>
            <div class="field">
              <label for="tone_dont">نبایدها (هر خط یک مورد)</label>
              <textarea id="tone_dont" name="tone_dont"><?= e(implode("\n", (array)($editing['tone']['dont'] ?? []))) ?></textarea>
            </div>
          </div>

          <div class="field-row">
            <div class="field">
              <label for="approved_phrases">عبارات تأییدشده</label>
              <textarea id="approved_phrases" name="approved_phrases"><?= e(implode("\n", (array)($editing['approved_phrases'] ?? []))) ?></textarea>
            </div>
            <div class="field">
              <label for="banned_words">کلمات ممنوع (فیلتر خروجی)</label>
              <textarea id="banned_words" name="banned_words"><?= e(implode("\n", (array)($editing['banned_words'] ?? []))) ?></textarea>
            </div>
          </div>

          <div class="field-row">
            <div class="field">
              <label for="main_promise">پیام اصلی</label>
              <input id="main_promise" name="main_promise" value="<?= e((string)($editing['messages']['main_promise'] ?? '')) ?>">
            </div>
            <div class="field">
              <label for="cta_primary">فراخوان اصلی (CTA)</label>
              <input id="cta_primary" name="cta_primary" value="<?= e((string)($editing['messages']['cta']['primary'] ?? '')) ?>">
            </div>
          </div>

          <div class="field-row">
            <div class="field">
              <label for="advantages">مزیت رقابتی (هر خط یک مورد)</label>
              <textarea id="advantages" name="advantages"><?= e(implode("\n", (array)($editing['advantages'] ?? []))) ?></textarea>
            </div>
            <div class="field">
              <label for="domains">دامنه‌ها (هر خط یک مورد)</label>
              <textarea id="domains" name="domains"><?= e(implode("\n", (array)($editing['domains'] ?? []))) ?></textarea>
            </div>
          </div>

          <div class="field">
            <label for="palette_raw">پالت رنگ (قالب: نام=HEX و با کاما جدا شود)</label>
            <input id="palette_raw" name="palette_raw" value="<?= e($paletteRaw) ?>" placeholder="navy_900=#0F172A, teal_600=#0D9488, gold_400=#F59E0B">
            <span class="hint">فقط کدهای شش‌رقمی HEX پذیرفته می‌شود.</span>
          </div>

          <div class="field-row">
            <div class="field">
              <label for="hashtags">هشتگ‌های اختصاصی برند (هر خط یک مورد)</label>
              <textarea id="hashtags" name="hashtags"><?= e(implode("\n", (array)($editing['content_defaults']['hashtags'] ?? []))) ?></textarea>
              <span class="hint">هیچ هشتگ عمومی مشترکی خودکار اضافه نمی‌شود.</span>
            </div>
            <div class="field">
              <label for="default_topic">موضوع پیش‌فرض تولید محتوا</label>
              <input id="default_topic" name="default_topic" value="<?= e((string)($editing['content_defaults']['default_topic'] ?? '')) ?>">
            </div>
          </div>

          <div class="field-row">
            <div class="field">
              <label for="reel_hook">قلاب ریلز این برند</label>
              <input id="reel_hook" name="reel_hook" value="<?= e((string)($editing['content_defaults']['reel_hook'] ?? '')) ?>">
            </div>
            <div class="field">
              <label for="reel_shots">نماهای پیشنهادی ریلز (هر خط یک نما)</label>
              <textarea id="reel_shots" name="reel_shots"><?= e(implode("\n", (array)($editing['content_defaults']['reel_shots'] ?? []))) ?></textarea>
            </div>
          </div>

          <div class="field">
            <label for="why_points">نکته‌های محتوایی اختصاصی (هر خط یک نکته)</label>
            <textarea id="why_points" name="why_points"><?= e(implode("\n", (array)($editing['content_defaults']['why_points'] ?? []))) ?></textarea>
          </div>

          <div class="field-row">
            <div class="field">
              <label for="font_family">فونت برند</label>
              <input id="font_family" name="font_family" value="<?= e((string)($editing['visual']['typography']['fa_font'] ?? 'Vazirmatn')) ?>">
            </div>
            <div class="field">
              <label for="image_style">سبک تصویر</label>
              <input id="image_style" name="image_style" value="<?= e((string)($editing['visual']['image_style'] ?? '')) ?>">
            </div>
          </div>

          <div class="field">
            <label for="visual_style">شرح سبک طراحی</label>
            <textarea id="visual_style" name="visual_style"><?= e((string)($editing['visual']['style'] ?? '')) ?></textarea>
          </div>

          <div class="field">
            <label for="logo_rules">قواعد لوگو (هر خط یک مورد)</label>
            <textarea id="logo_rules" name="logo_rules"><?= e(implode("\n", (array)($editing['visual']['logo_rules'] ?? []))) ?></textarea>
          </div>

          <div class="field-row">
            <div class="field">
              <label for="logo_asset">فایل لوگوی این برند</label>
              <?php $currentLogo = (string)($editing['visual']['logo']['asset'] ?? ''); ?>
              <select id="logo_asset" name="logo_asset">
                <option value="" <?= $currentLogo === '' ? 'selected' : '' ?>>— ثبت نشده —</option>
                <?php
                $logoFiles = array_values(array_filter((array)scandir(JOMA_ROOT . '/assets'), static function ($f) {
                    return is_string($f) && preg_match('/\.(svg|png|jpg|jpeg|webp)$/i', $f);
                }));
                sort($logoFiles);
                foreach ($logoFiles as $lf): ?>
                  <option value="<?= e($lf) ?>" <?= $currentLogo === $lf ? 'selected' : '' ?>><?= e($lf) ?></option>
                <?php endforeach; ?>
              </select>
              <span class="hint">برای هر برند لوگوی خودش را انتخاب کنید؛ لوگوی برند دیگر هرگز خودکار استفاده نمی‌شود.</span>
            </div>
            <div class="field">
              <label for="logo_description">توصیف نشان برند</label>
              <input id="logo_description" name="logo_description" value="<?= e((string)($editing['visual']['logo']['description'] ?? '')) ?>">
            </div>
          </div>

          <div class="row">
            <button class="btn btn-primary" type="submit">ذخیره هویت برند</button>
            <a class="btn btn-ghost" href="<?= e(url('index.php', ['p' => 'brands'])) ?>">انصراف</a>
          </div>
        </form>
      </section>

      <?php $backs = $isNewBrand ? [] : store_backups('brands', (string)($editing['_id'] ?? '')); ?>
      <section class="card">
        <div class="card-head"><h3>نسخه‌های پشتیبان این برند</h3><span class="muted small"><?= e(fa_num(count($backs))) ?> نسخه</span></div>
        <?php if (!$backs): ?>
          <p class="muted small">هنوز نسخه پشتیبانی ثبت نشده است. با اولین ویرایش ساخته می‌شود.</p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead><tr><th>فایل نسخه</th><th>حجم</th><th></th></tr></thead>
              <tbody>
              <?php foreach (array_slice($backs, 0, 12) as $bk): ?>
                <tr>
                  <td><code><?= e($bk['file']) ?></code></td>
                  <td class="muted small"><?= e(fa_num((int)round($bk['size'] / 1024))) ?> کیلوبایت</td>
                  <td>
                    <form method="post" data-confirm="این نسخه جایگزین وضعیت فعلی شود؟" style="margin:0">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="restore_brand">
                      <input type="hidden" name="brand_id" value="<?= e((string)$editing['_id']) ?>">
                      <input type="hidden" name="backup" value="<?= e($bk['file']) ?>">
                      <button class="btn btn-ghost btn-sm" type="submit">بازگردانی</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </div>

  <aside class="stack">
    <?php if ($editing): ?>
      <section class="card">
        <div class="card-head"><h3>نشان برند</h3></div>
        <?php $prevLogo = brand_logo_asset($editing); ?>
        <?php if ($prevLogo['url'] !== ''): ?>
          <div class="canvas"><img src="<?= e($prevLogo['url']) ?>" alt="نشان <?= e((string)($editing['name'] ?? '')) ?>" style="max-height:160px"></div>
        <?php else: ?>
          <p class="muted small">لوگویی برای این برند ثبت نشده است.</p>
        <?php endif; ?>
      </section>
      <section class="card">
        <div class="card-head"><h3>پیش‌نمایش پالت</h3></div>
        <div class="swatches">
          <?php foreach ((array)($editing['visual']['palette'] ?? []) as $k => $v): ?>
            <div class="swatch">
              <div class="chip" style="background:<?= e((string)$v) ?>"></div>
              <div class="meta"><strong><?= e((string)$k) ?></strong><code><?= e((string)$v) ?></code></div>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
      <section class="card">
        <div class="card-head"><h3>مخاطب و مزیت</h3></div>
        <p class="small muted mt0">مخاطب</p>
        <ul class="small"><?php foreach ((array)($editing['audience'] ?? []) as $a): ?><li><?= e($a) ?></li><?php endforeach; ?></ul>
        <p class="small muted">مزیت‌ها</p>
        <ul class="small"><?php foreach ((array)($editing['advantages'] ?? []) as $a): ?><li><?= e($a) ?></li><?php endforeach; ?></ul>
      </section>
      <?php if (!in_array((string)($editing['_id'] ?? ''), ['brand-mirbolouki', 'brand-joma'], true)): ?>
      <section class="card">
        <div class="card-head"><h3>حذف برند</h3></div>
        <p class="small muted mt0">حذف به‌صورت نرم است: پیش از حذف نسخه پشتیبان گرفته می‌شود.</p>
        <form method="post" data-confirm="این برند حذف شود؟ نسخه پشتیبان نگه داشته می‌شود.">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete_brand">
          <input type="hidden" name="brand_id" value="<?= e((string)$editing['_id']) ?>">
          <button class="btn btn-danger btn-sm" type="submit">حذف برند</button>
        </form>
      </section>
      <?php endif; ?>
    <?php else: ?>
      <section class="card">
        <div class="card-head"><h3>چطور تکمیل کنم؟</h3></div>
        <ol class="small muted" style="padding-inline-start:1.1rem">
          <li>لحن را با دو نمونه جمله واقعی بنویسید.</li>
          <li>کلمات ممنوع را دقیق وارد کنید؛ موتور متن آن‌ها را فیلتر می‌کند.</li>
          <li>پالت را از فایل CSS یا برندبوک برند بردارید.</li>
          <li>برای هر برند یک پروفایل جدا نگه دارید.</li>
        </ol>
      </section>
    <?php endif; ?>
  </aside>
</div>

<?php
include __DIR__ . '/layout_bottom.php';

