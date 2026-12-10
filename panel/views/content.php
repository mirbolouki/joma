<?php
/**
 * تولید محتوای هوشمند — کپشن، تبلیغ، سناریوی ریلز، صفحه وب
 * @var array $activeBrand
 */

$channels = [
    'instagram_caption' => 'کپشن اینستاگرام',
    'ads' => 'متن تبلیغاتی (ادز)',
    'reel' => 'سناریوی ریلز/استوری',
    'website' => 'محتوای صفحه وب',
];
$goals = ['آگاهی از برند', 'جذب مخاطب تازه', 'افزایش ثبت‌نام', 'فروش اشتراک', 'بازگرداندن کاربر قبلی', 'آموزش و اعتمادسازی'];

$viewing = null;
$viewId = safe_id(q('id'));
if ($viewId !== '') {
    $viewing = store_get('content', $viewId);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');

    if ($action === 'generate') {
        $input = [
            'topic' => post('topic'),
            'goal' => post('goal'),
            'audience' => post('audience'),
            'channel' => post('channel'),
        ];
        if ($input['topic'] === '') {
            flash('error', 'موضوع را وارد کنید.');
        } else {
            $result = ai_generate($activeBrand, 'content', $input);
            store_put('content', $result['_id'], $result, false);
            $msg = 'محتوا تولید و به‌صورت پیش‌نویس ذخیره شد.';
            if ($result['provider'] === 'offline' && ai_live()) {
                $msg .= ' (اتصال به مدل بیرونی ناموفق بود؛ موتور محلی استفاده شد.)';
            }
            if ($result['warnings']) {
                $msg .= ' فیلتر ایمنی: ' . implode('، ', $result['warnings']);
            }
            flash('ok', $msg);
            redirect('index.php', ['p' => 'content', 'id' => $result['_id']]);
        }
    }

    if ($action === 'set_status') {
        $id = safe_id(post('content_id'));
        $row = store_get('content', $id);
        $status = post('status');
        if ($row && in_array($status, ['draft', 'approved', 'published', 'archived'], true)) {
            $row['status'] = $status;
            $row['_status_changed_at'] = now_iso();
            store_put('content', $id, $row);
            flash('ok', 'وضعیت به «' . status_fa($status) . '» تغییر کرد.');
        }
        redirect('index.php', ['p' => 'content', 'id' => $id]);
    }

    if ($action === 'delete') {
        $id = safe_id(post('content_id'));
        store_delete('content', $id);
        flash('ok', 'محتوا حذف شد (نسخه پشتیبان نگه داشته شد).');
        redirect('index.php', ['p' => 'content']);
    }
}

$items = array_values(array_filter(store_all('content'), static fn($c) => ($c['brand_id'] ?? '') === (string)$activeBrand['_id']));
usort($items, static fn($a, $b) => strcmp((string)($b['_created_at'] ?? ''), (string)($a['_created_at'] ?? '')));

$pageTitle = 'تولید محتوا';
$activePage = 'content';
include __DIR__ . '/layout_top.php';
?>

<div class="page-head">
  <div>
    <h1>تولید محتوای هوشمند</h1>
    <div class="sub">برند فعال: <strong><?= e((string)$activeBrand['name']) ?></strong> — همه خروجی‌ها از Business DNA همین برند تغذیه می‌شوند.</div>
  </div>
</div>

<div class="grid grid-side">
  <div class="stack">
    <section class="card">
      <div class="card-head"><h2>تولید تازه</h2><span class="pill <?= ai_live() ? 'pill-live' : 'pill-local' ?>"><?= ai_live() ? 'مدل زبانی متصل' : 'موتور محلی' ?></span></div>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="generate">

        <div class="field-row">
          <div class="field">
            <label for="channel">کانال</label>
            <select id="channel" name="channel">
              <?php foreach ($channels as $k => $label): ?>
                <option value="<?= e($k) ?>"><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="goal">هدف محتوا</label>
            <select id="goal" name="goal">
              <?php foreach ($goals as $g): ?><option value="<?= e($g) ?>"><?= e($g) ?></option><?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="field">
          <label for="topic">موضوع <span class="muted small">(مثال: عادت‌سازی خواب، طرحواره رهاشدگی، تمرین تمرکز)</span></label>
          <input id="topic" name="topic" required data-count-for="#topic-count" placeholder="موضوع را کوتاه و مشخص بنویسید">
          <span class="hint"><span id="topic-count">0</span> کاراکتر</span>
        </div>

        <div class="field">
          <label for="audience">مخاطب این محتوا <span class="muted small">(اختیاری)</span></label>
          <input id="audience" name="audience" value="<?= e(implode('، ', array_slice((array)$activeBrand['audience'], 0, 2))) ?>">
        </div>

        <button class="btn btn-primary" type="submit">تولید محتوا</button>
      </form>
      <p class="note mt2">قواعد فیلتر خروجی: هیچ آمار بی‌منبع، وعده درمان قطعی یا کلمه ممنوع برند در متن نمی‌ماند. موارد حذف‌شده در گزارش همان محتوا ثبت می‌شود.</p>
    </section>

    <?php if ($viewing): ?>
      <section class="card">
        <div class="card-head">
          <h2><?= e((string)($viewing['title'] ?? '')) ?></h2>
          <span class="badge badge-<?= e((string)($viewing['status'] ?? 'draft')) ?>"><?= e(status_fa((string)($viewing['status'] ?? 'draft'))) ?></span>
        </div>

        <div class="kv">
          <div><span>کانال</span><strong><?= e($channels[(string)($viewing['channel'] ?? '')] ?? (string)($viewing['channel'] ?? '')) ?></strong></div>
          <div><span>هدف</span><strong><?= e((string)($viewing['goal'] ?? '')) ?></strong></div>
          <div><span>ساخته‌شده</span><strong><?= e(fa_date((string)($viewing['_created_at'] ?? ''))) ?></strong></div>
          <div><span>موتور</span><strong><?= ($viewing['provider'] ?? '') === 'llm' ? 'مدل زبانی' : 'موتور محلی' ?></strong></div>
          <div><span>تعداد کلمه</span><strong><?= e(fa_num(count_words((string)($viewing['text'] ?? '')))) ?></strong></div>
        </div>

        <?php if (!empty($viewing['warnings'])): ?>
          <div class="alert alert-warn"><?= e(implode(' • ', (array)$viewing['warnings'])) ?></div>
        <?php endif; ?>
        <?php if (!empty($viewing['provider_error'])): ?>
          <div class="alert alert-info">پیام ارائه‌دهنده: <?= e((string)$viewing['provider_error']) ?></div>
        <?php endif; ?>

        <div class="output" id="content-text" data-raw="<?= e((string)($viewing['text'] ?? '')) ?>"><?= e((string)($viewing['text'] ?? '')) ?></div>

        <div class="row mt2">
          <button class="btn btn-ghost btn-sm" type="button" data-copy="#content-text">کپی متن</button>
          <form method="post" style="margin:0">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="set_status">
            <input type="hidden" name="content_id" value="<?= e((string)$viewing['_id']) ?>">
            <input type="hidden" name="status" value="approved">
            <button class="btn btn-gold btn-sm" type="submit">تأیید محتوا</button>
          </form>
          <form method="post" style="margin:0">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="set_status">
            <input type="hidden" name="content_id" value="<?= e((string)$viewing['_id']) ?>">
            <input type="hidden" name="status" value="published">
            <button class="btn btn-primary btn-sm" type="submit">ثبت به‌عنوان منتشرشده</button>
          </form>
          <a class="btn btn-ghost btn-sm" href="<?= e(url('index.php', ['p' => 'content'])) ?>">فهرست</a>
          <form method="post" style="margin:0" data-confirm="این محتوا حذف شود؟">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="content_id" value="<?= e((string)$viewing['_id']) ?>">
            <button class="btn btn-danger btn-sm" type="submit">حذف</button>
          </form>
        </div>
        <p class="note mt2">«منتشرشده» فقط یک برچسب وضعیت داخلی است؛ این پنل هیچ محتوایی را روی سایت یا شبکه‌های اجتماعی منتشر نمی‌کند.</p>
      </section>
    <?php endif; ?>
  </div>

  <aside class="stack">
    <section class="card">
      <div class="card-head"><h3>کتابخانه محتوا</h3><span class="muted small"><?= e(fa_num(count($items))) ?> مورد</span></div>
      <?php if (!$items): ?>
        <p class="muted small">هنوز محتوایی ساخته نشده است.</p>
      <?php else: ?>
        <div class="stack">
          <?php foreach (array_slice($items, 0, 20) as $it): ?>
            <a class="card" style="padding:12px;display:block;border-color:<?= (string)$it['_id'] === (string)($viewing['_id'] ?? '') ? 'var(--teal-500)' : 'var(--slate-200)' ?>" href="<?= e(url('index.php', ['p' => 'content', 'id' => (string)$it['_id']])) ?>">
              <strong class="small"><?= e(excerpt((string)($it['title'] ?? ''), 46)) ?></strong>
              <div class="row" style="gap:6px;margin-top:6px">
                <span class="badge badge-<?= e((string)($it['status'] ?? 'draft')) ?>"><?= e(status_fa((string)($it['status'] ?? 'draft'))) ?></span>
                <span class="dim small"><?= e(fa_date((string)($it['_created_at'] ?? ''), false)) ?></span>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <section class="card">
      <div class="card-head"><h3>راهنمای موضوع</h3></div>
      <ul class="small muted" style="padding-inline-start:1.1rem">
        <li>موضوع را به یک رفتار یا پرسش مشخص محدود کنید.</li>
        <li>برای کپشن، یک قلاب کوتاه و یک فراخوان کافی است.</li>
        <li>برای صفحه وب، موضوع را به سه بخش تقسیم کنید.</li>
      </ul>
    </section>
  </aside>
</div>

<?php
include __DIR__ . '/layout_bottom.php';

