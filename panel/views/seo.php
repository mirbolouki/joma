<?php
/**
 * سئو — تحلیل صفحه، ساختار هدینگ، ALT و پیشنهاد لینک داخلی
 * @var array $activeBrand
 */

$analysis = null;
$analysisId = safe_id(q('id'));
if ($analysisId !== '') {
    $analysis = store_get('seo', $analysisId);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');

    if ($action === 'analyze') {
        $html = post('html');
        $url = post('url');
        $keyword = post('keyword');

        if ($html === '' && $url !== '') {
            $fetched = seo_fetch($url);
            if (!$fetched['ok']) {
                flash('error', (string)$fetched['error']);
                redirect('index.php', ['p' => 'seo']);
            }
            $html = (string)$fetched['html'];
        }

        if ($html === '') {
            flash('error', 'HTML صفحه یا آدرس را وارد کنید.');
            redirect('index.php', ['p' => 'seo']);
        }

        $page = seo_parse($html);
        $result = seo_analyze($page, $activeBrand, $keyword);
        $id = new_id('seo');
        $record = [
            'brand_id' => (string)$activeBrand['_id'],
            'source_url' => $url,
            'keyword' => $keyword,
            'title' => 'تحلیل سئو — ' . ($keyword !== '' ? $keyword : (($page['title'] ?? '') !== '' ? (string)$page['title'] : 'صفحه')),
            'result' => $result,
            'page' => [
                'title' => $page['title'],
                'h1' => $page['h1'],
                'h2' => array_slice((array)$page['h2'], 0, 20),
                'word_count' => $page['word_count'],
            ],
            'status' => 'draft',
        ];
        store_put('seo', $id, $record, false);
        flash('ok', 'تحلیل سئو انجام و ذخیره شد.');
        redirect('index.php', ['p' => 'seo', 'id' => $id]);
    }

    if ($action === 'delete') {
        store_delete('seo', safe_id(post('seo_id')));
        flash('ok', 'تحلیل حذف شد.');
        redirect('index.php', ['p' => 'seo']);
    }
}

$items = array_values(array_filter(store_all('seo'), static fn($s) => ($s['brand_id'] ?? '') === (string)$activeBrand['_id']));
usort($items, static fn($a, $b) => strcmp((string)($b['_created_at'] ?? ''), (string)($a['_created_at'] ?? '')));

$pageTitle = 'تحلیل سئو';
$activePage = 'seo';
include __DIR__ . '/layout_top.php';

$caps = capability_status();
$res = (array)($analysis['result'] ?? []);
?>

<div class="page-head">
  <div>
    <h1>سئوی محتوای سایت</h1>
    <div class="sub">تحلیل ساختاری HTML: عنوان، متا، هدینگ‌ها، ALT، تراکم کلمه و لینک داخلی.</div>
  </div>
</div>

<?php if (!$caps['seo_fetch']): ?>
  <div class="alert alert-warn">
    واکشی خودکار آدرس‌ها خاموش است. برای فعال‌سازی، <code>JOMA_SEO_ALLOW_FETCH=1</code> را در
    <code>config.local.php</code> بگذارید (فقط دامنه‌های فهرست‌شده مجازند). در حال حاضر برای تحلیل،
    کد HTML صفحه را از مرورگر کپی و اینجا بچسبانید.
  </div>
<?php endif; ?>

<div class="grid grid-side">
  <div class="stack">
    <section class="card">
      <div class="card-head"><h2>تحلیل صفحه</h2></div>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="analyze">
        <div class="field-row">
          <div class="field">
            <label for="keyword">کلمه کلیدی هدف</label>
            <input id="keyword" name="keyword" placeholder="مثال: تست طرحواره یانگ">
          </div>
          <div class="field">
            <label for="url">آدرس صفحه <span class="muted small">(اختیاری)</span></label>
            <input id="url" name="url" type="url" placeholder="https://mirbolouki.com/…" <?= $caps['seo_fetch'] ? '' : 'disabled' ?>>
            <span class="hint"><?= $caps['seo_fetch'] ? 'فقط دامنه‌های مجاز واکشی می‌شوند.' : 'واکشی آدرس خاموش است.' ?></span>
          </div>
        </div>
        <div class="field">
          <label for="html">کد HTML صفحه</label>
          <textarea id="html" name="html" class="lg" placeholder="<html>… را اینجا بچسبانید"></textarea>
        </div>
        <button class="btn btn-primary" type="submit">تحلیل کن</button>
      </form>
    </section>

    <?php if ($analysis): ?>
      <section class="card">
        <div class="card-head">
          <h2><?= e((string)($analysis['title'] ?? 'تحلیل')) ?></h2>
          <span class="badge <?= ((int)($res['score'] ?? 0)) >= 80 ? 'badge-approved' : (((int)($res['score'] ?? 0)) >= 55 ? 'badge-mid' : 'badge-high') ?>">
            نمره <?= e(fa_num((int)($res['score'] ?? 0))) ?> از ۱۰۰
          </span>
        </div>

        <div class="grid grid-3 mt1">
          <div class="metric"><div class="val"><?= e(fa_num((int)($res['word_count'] ?? 0))) ?></div><div class="lbl">تعداد کلمه</div></div>
          <div class="metric"><div class="val"><?= e(fa_num((int)($res['keyword_density'] ?? 0))) ?>٪</div><div class="lbl">تراکم کلمه کلیدی</div></div>
          <div class="metric"><div class="val"><?= e(fa_num((int)($res['images_missing_alt'] ?? 0))) ?></div><div class="lbl">تصویر بدون ALT</div></div>
        </div>

        <h3 class="mt2">اشکال‌ها</h3>
        <?php if (empty($res['issues'])): ?>
          <p class="small">اشکال بحرانی پیدا نشد.</p>
        <?php else: ?>
          <div class="stack">
            <?php foreach ((array)$res['issues'] as $issue): ?>
              <div class="alert alert-<?= ((string)$issue['level'] === 'high') ? 'error' : (((string)$issue['level'] === 'mid') ? 'warn' : 'info') ?>" style="margin:0">
                <?= e((string)$issue['msg']) ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <h3 class="mt2">پیشنهاد عنوان و توضیح متا</h3>
        <div class="kv">
          <div><span>عنوان فعلی</span><strong><?= e((string)($res['title_current'] ?? '—')) ?></strong></div>
          <div><span>عنوان پیشنهادی</span><strong><?= e((string)($res['title_suggested'] ?? '')) ?></strong></div>
          <div><span>توضیح فعلی</span><strong><?= e((string)($res['description_current'] ?? '—')) ?></strong></div>
          <div><span>توضیح پیشنهادی</span><strong><?= e((string)($res['description_suggested'] ?? '')) ?></strong></div>
        </div>

        <?php if (!empty($res['alt_suggestions'])): ?>
          <h3 class="mt2">متن جایگزین پیشنهادی تصاویر</h3>
          <div class="table-wrap">
            <table>
              <thead><tr><th>تصویر</th><th>ALT پیشنهادی</th></tr></thead>
              <tbody>
                <?php foreach ((array)$res['alt_suggestions'] as $a): ?>
                  <tr><td class="dim small"><code><?= e(excerpt((string)$a['src'], 46)) ?></code></td><td><?= e((string)$a['suggested_alt']) ?></td></tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>

        <h3 class="mt2">توصیه‌های اجرایی</h3>
        <ul class="small">
          <?php foreach ((array)($res['recommendations'] ?? []) as $r): ?><li><?= e((string)$r) ?></li><?php endforeach; ?>
        </ul>

        <?php if (!empty($res['wins'])): ?>
          <h3 class="mt2">نقاط قوت</h3>
          <ul class="small muted">
            <?php foreach ((array)$res['wins'] as $w): ?><li><?= e((string)$w) ?></li><?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <form method="post" class="mt2" data-confirm="این تحلیل حذف شود؟">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="seo_id" value="<?= e((string)$analysis['_id']) ?>">
          <button class="btn btn-danger btn-sm" type="submit">حذف تحلیل</button>
        </form>
      </section>
    <?php endif; ?>
  </div>

  <aside class="stack">
    <section class="card">
      <div class="card-head"><h3>تحلیل‌های قبلی</h3><span class="muted small"><?= e(fa_num(count($items))) ?></span></div>
      <?php if (!$items): ?>
        <p class="muted small">هنوز تحلیلی ذخیره نشده است.</p>
      <?php else: ?>
        <div class="stack">
          <?php foreach (array_slice($items, 0, 18) as $s): ?>
            <a class="card" style="padding:10px;display:block" href="<?= e(url('index.php', ['p' => 'seo', 'id' => (string)$s['_id']])) ?>">
              <strong class="small"><?= e(excerpt((string)($s['title'] ?? ''), 44)) ?></strong>
              <div class="dim small" style="margin-top:4px">نمره <?= e(fa_num((int)($s['result']['score'] ?? 0))) ?> • <?= e(fa_date((string)($s['_created_at'] ?? ''), false)) ?></div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <section class="card">
      <div class="card-head"><h3>محدوده تحلیل</h3></div>
      <ul class="small muted" style="padding-inline-start:1.1rem">
        <li>عنوان، توضیح متا، H1/H2، طول محتوا</li>
        <li>تصاویر بدون ALT و پیشنهاد متن</li>
        <li>تراکم کلمه کلیدی و لینک داخلی</li>
        <li>بدون ادعای رتبه یا پیش‌بینی گوگل</li>
      </ul>
      <p class="note mt1">این ابزار جایگزین داده‌های Search Console نیست و هیچ اتصالی به گوگل ندارد.</p>
    </section>
  </aside>
</div>

<?php include __DIR__ . '/layout_bottom.php'; ?>
