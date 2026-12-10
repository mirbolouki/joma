<?php
/**
 * موتور کمپین هوشمند — از یک هدف ساده به استراتژی، ایده و تقویم
 * @var array $activeBrand
 */

$goals = ['آگاهی از برند', 'جذب مخاطب تازه', 'افزایش ثبت‌نام', 'فروش اشتراک', 'بازگرداندن کاربر قبلی', 'اعتمادسازی علمی'];
$viewing = null;
$viewId = safe_id(q('id'));
if ($viewId !== '') {
    $viewing = store_get('campaigns', $viewId);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');

    if ($action === 'build') {
        $topic = post('topic');
        if ($topic === '') {
            flash('error', 'موضوع یا محصول کمپین را وارد کنید.');
        } else {
            $result = ai_generate($activeBrand, 'campaign', [
                'topic' => $topic,
                'goal' => post('goal'),
                'audience' => post('audience'),
                'channel' => 'multi',
            ]);
            $result['status'] = 'draft';
            store_put('campaigns', $result['_id'], $result, false);
            flash('ok', 'کمپین طراحی و ذخیره شد.');
            redirect('index.php', ['p' => 'campaigns', 'id' => $result['_id']]);
        }
    }

    if ($action === 'set_status') {
        $id = safe_id(post('campaign_id'));
        $row = store_get('campaigns', $id);
        $st = post('status');
        if ($row && in_array($st, ['draft', 'approved', 'published', 'archived'], true)) {
            $row['status'] = $st;
            store_put('campaigns', $id, $row);
            flash('ok', 'وضعیت کمپین به‌روزرسانی شد.');
        }
        redirect('index.php', ['p' => 'campaigns', 'id' => $id]);
    }

    if ($action === 'delete') {
        store_delete('campaigns', safe_id(post('campaign_id')));
        flash('ok', 'کمپین حذف شد (پشتیبان نگه داشته شد).');
        redirect('index.php', ['p' => 'campaigns']);
    }
}

$items = array_values(array_filter(store_all('campaigns'), static fn($c) => ($c['brand_id'] ?? '') === (string)$activeBrand['_id']));
usort($items, static fn($a, $b) => strcmp((string)($b['_created_at'] ?? ''), (string)($a['_created_at'] ?? '')));

$pageTitle = 'کمپین‌ها';
$activePage = 'campaigns';
include __DIR__ . '/layout_top.php';
?>

<div class="page-head">
  <div>
    <h1>موتور تولید کمپین</h1>
    <div class="sub">برند فعال: <strong><?= e((string)$activeBrand['name']) ?></strong> — هدف را بگویید، ساختار کمپین ساخته می‌شود.</div>
  </div>
</div>

<div class="grid grid-side">
  <div class="stack">
    <section class="card">
      <div class="card-head"><h2>کمپین تازه</h2></div>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="build">
        <div class="field">
          <label for="topic">موضوع / محصول کمپین</label>
          <input id="topic" name="topic" required placeholder="مثال: پکیج تمرینی طرحواره‌محور">
        </div>
        <div class="field-row">
          <div class="field">
            <label for="goal">هدف کمپین</label>
            <select id="goal" name="goal">
              <?php foreach ($goals as $g): ?><option value="<?= e($g) ?>"><?= e($g) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="audience">مخاطب اصلی</label>
            <input id="audience" name="audience" value="<?= e(implode('، ', array_slice((array)$activeBrand['audience'], 0, 2))) ?>">
          </div>
        </div>
        <button class="btn btn-primary" type="submit">طراحی کمپین</button>
      </form>
      <p class="note mt2">اجرای کمپین بیرونی (تبلیغ پول‌محور، ارسال انبوه پیامک) انجام نمی‌شود؛ این ماژول فقط برنامه و محتوا را آماده می‌کند.</p>
    </section>

    <?php if ($viewing): ?>
      <?php $meta = (array)($viewing['meta'] ?? []); ?>
      <section class="card">
        <div class="card-head">
          <h2><?= e((string)($viewing['title'] ?? 'کمپین')) ?></h2>
          <span class="badge badge-<?= e((string)($viewing['status'] ?? 'draft')) ?>"><?= e((string)($viewing['status'] ?? 'draft') === 'approved' ? 'تأییدشده' : ((string)($viewing['status'] ?? '') === 'published' ? 'منتشرشده' : 'پیش‌نویس')) ?></span>
        </div>
        <div class="kv">
          <div><span>هدف</span><strong><?= e((string)($viewing['goal'] ?? '')) ?></strong></div>
          <div><span>مخاطب</span><strong><?= e(excerpt((string)($viewing['audience'] ?? ''), 70)) ?></strong></div>
          <div><span>تاریخ</span><strong><?= e(fa_date((string)($viewing['_created_at'] ?? ''))) ?></strong></div>
        </div>

        <?php if (!empty($meta['ideas'])): ?>
          <h3 class="mt2">ایده‌های کمپین</h3>
          <div class="grid grid-3">
            <?php foreach ((array)$meta['ideas'] as $idea): ?>
              <div class="card" style="padding:14px">
                <strong class="small"><?= e((string)($idea['name'] ?? '')) ?></strong>
                <p class="small muted" style="margin:.4rem 0 0"><?= e((string)($idea['angle'] ?? '')) ?></p>
                <p class="small" style="margin:.4rem 0 0">«<?= e((string)($idea['hook'] ?? '')) ?>»</p>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (!empty($meta['calendar'])): ?>
          <h3 class="mt2">تقویم هفت‌روزه</h3>
          <div class="table-wrap">
            <table>
              <thead><tr><th>روز</th><th>محتوا</th><th>کانال</th></tr></thead>
              <tbody>
                <?php foreach ((array)$meta['calendar'] as $row): ?>
                  <tr>
                    <td><?= e((string)($row['day'] ?? '')) ?></td>
                    <td><?= e((string)($row['content'] ?? '')) ?></td>
                    <td class="muted small"><?= e((string)($row['channel'] ?? '')) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>

        <?php if (!empty($meta['kpis'])): ?>
          <h3 class="mt2">شاخص‌های سنجش</h3>
          <div class="kv">
            <?php foreach ((array)$meta['kpis'] as $k): ?>
              <div><span><?= e((string)($k['name'] ?? '')) ?></span><strong><?= e((string)($k['target'] ?? '')) ?></strong></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <h3 class="mt2">متن کامل برنامه</h3>
        <div class="output" id="campaign-text" data-raw="<?= e((string)($viewing['text'] ?? '')) ?>"><?= e((string)($viewing['text'] ?? '')) ?></div>

        <div class="row mt2">
          <button class="btn btn-ghost btn-sm" type="button" data-copy="#campaign-text">کپی برنامه</button>
          <form method="post" style="margin:0">
            <?= csrf_field() ?><input type="hidden" name="action" value="set_status">
            <input type="hidden" name="campaign_id" value="<?= e((string)$viewing['_id']) ?>">
            <input type="hidden" name="status" value="approved">
            <button class="btn btn-gold btn-sm" type="submit">تأیید کمپین</button>
          </form>
          <a class="btn btn-primary btn-sm" href="<?= e(url('index.php', ['p' => 'content'])) ?>">ساخت محتوای این کمپین</a>
          <form method="post" style="margin:0" data-confirm="این کمپین حذف شود؟">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete">
            <input type="hidden" name="campaign_id" value="<?= e((string)$viewing['_id']) ?>">
            <button class="btn btn-danger btn-sm" type="submit">حذف</button>
          </form>
        </div>
      </section>
    <?php endif; ?>
  </div>

  <aside class="stack">
    <section class="card">
      <div class="card-head"><h3>کمپین‌های قبلی</h3><span class="muted small"><?= e(fa_num(count($items))) ?></span></div>
      <?php if (!$items): ?>
        <p class="muted small">هنوز کمپینی ساخته نشده است.</p>
      <?php else: ?>
        <div class="stack">
          <?php foreach (array_slice($items, 0, 20) as $c): ?>
            <a class="card" style="padding:12px;display:block;border-color:<?= (string)$c['_id'] === (string)($viewing['_id'] ?? '') ? 'var(--teal-500)' : 'var(--slate-200)' ?>" href="<?= e(url('index.php', ['p' => 'campaigns', 'id' => (string)$c['_id']])) ?>">
              <strong class="small"><?= e(excerpt((string)($c['title'] ?? ''), 44)) ?></strong>
              <div class="dim small" style="margin-top:4px"><?= e((string)($c['goal'] ?? '')) ?> • <?= e(fa_date((string)($c['_created_at'] ?? ''), false)) ?></div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
    <section class="card">
      <div class="card-head"><h3>خطوط قرمز کمپین</h3></div>
      <ul class="small muted" style="padding-inline-start:1.1rem">
        <li>بدون آمار بی‌منبع</li>
        <li>بدون وعده درمان قطعی</li>
        <li>بدون تخفیف/قیمت خودکارشده</li>
        <li>هر ادعا نیازمند ارجاع به منبع اصلی است</li>
      </ul>
    </section>
  </aside>
</div>

<?php include __DIR__ . '/layout_bottom.php'; ?>
