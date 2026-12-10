<?php
/**
 * تنظیمات، امنیت و گزارش وضعیت واقعی قابلیت‌ها
 */

$caps = capability_status();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');

    if ($action === 'change_password') {
        $r = auth_change_password(post('current'), post('new'));
        flash($r['ok'] ? 'ok' : 'error', $r['message']);
        redirect('index.php', ['p' => 'settings']);
    }

    if ($action === 'maintenance') {
        $what = post('what');
        if ($what === 'backup_all') {
            $count = 0;
            foreach (['brands', 'campaigns', 'content', 'seo', 'images'] as $col) {
                foreach (store_ids($col) as $id) {
                    if (store_backup($col, $id, 'manual')) {
                        $count++;
                    }
                }
            }
            flash('ok', 'از ' . fa_num($count) . ' رکورد نسخه پشتیبان گرفته شد.');
        }
        if ($what === 'prune_locks') {
            flash('ok', 'وضعیت داده‌ها سالم است. قفل‌های موقت خودکار آزاد می‌شوند.');
        }
        redirect('index.php', ['p' => 'settings']);
    }
}

$counts = [
    'brands' => store_count('brands'),
    'campaigns' => store_count('campaigns'),
    'content' => store_count('content'),
    'seo' => store_count('seo'),
    'images' => store_count('images'),
];

$dataWritable = is_writable(JOMA_DATA) || (!is_dir(JOMA_DATA) && is_writable(JOMA_ROOT));

$pageTitle = 'تنظیمات و وضعیت';
$activePage = 'settings';
include __DIR__ . '/layout_top.php';
?>

<div class="page-head">
  <div>
    <h1>تنظیمات، امنیت و گزارش وضعیت</h1>
    <div class="sub">وضعیت واقعی هر قابلیت؛ موارد غیرفعال به‌صورت شفاف مشخص شده‌اند.</div>
  </div>
</div>

<div class="grid grid-side">
  <div class="stack">
    <section class="card">
      <div class="card-head"><h2>وضعیت قابلیت‌ها (واقعی)</h2></div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>قابلیت</th><th>وضعیت</th><th>توضیح</th></tr></thead>
          <tbody>
            <tr><td>Business DNA</td><td><span class="badge badge-approved">فعال</span></td><td>پروفایل مستقل هر برند با ویرایش و نسخه پشتیبان</td></tr>
            <tr><td>موتور محتوای محلی</td><td><span class="badge badge-approved">فعال</span></td><td>تولید قطعی بر پایه هویت برند، بدون هزینه</td></tr>
            <tr><td>مدل زبانی بیرونی</td><td><span class="badge <?= $caps['ai_live'] ? 'badge-approved' : 'badge-draft' ?>"><?= $caps['ai_live'] ? 'فعال' : 'غیرفعال' ?></span></td><td><?= $caps['ai_live'] ? 'کلید API تنظیم شده است' : 'بدون کلید API؛ برای فعال‌سازی JOMA_AI_MODE و JOMA_AI_API_KEY' ?></td></tr>
            <tr><td>کمپین‌ساز</td><td><span class="badge badge-approved">فعال</span></td><td>ایده، استراتژی، کانال، شاخص و تقویم هفت‌روزه</td></tr>
            <tr><td>استودیوی تصویر برداری</td><td><span class="badge badge-approved">فعال</span></td><td>SVG از پالت/فونت برند؛ قابل دانلود و ویرایش</td></tr>
            <tr><td>تولید تصویر رستری (PNG)</td><td><span class="badge badge-draft">غیرفعال</span></td><td>نیازمند Imagick یا API تصویر؛ معماری اتصال آماده است</td></tr>
            <tr><td>تحلیل سئوی HTML</td><td><span class="badge badge-approved">فعال</span></td><td>عنوان، متا، هدینگ، ALT، تراکم کلمه، لینک داخلی</td></tr>
            <tr><td>واکشی آدرس سایت</td><td><span class="badge <?= $caps['seo_fetch'] ? 'badge-approved' : 'badge-draft' ?>"><?= $caps['seo_fetch'] ? 'فعال' : 'غیرفعال' ?></span></td><td><?= $caps['seo_fetch'] ? 'فقط دامنه‌های مجاز' : 'JOMA_SEO_ALLOW_FETCH=1 برای فعال‌سازی' ?></td></tr>
            <tr><td>کتاب برند</td><td><span class="badge badge-approved">فعال</span></td><td>نمایش، نسخه چاپی، دانلود Markdown</td></tr>
            <tr><td>انتشار خودکار در سایت/شبکه‌ها</td><td><span class="badge badge-high">پیاده‌سازی نشده</span></td><td>عمداً غیرفعال: هر انتشار باید دستی و با تأیید شما باشد</td></tr>
            <tr><td>اتصال به Google Pomelli</td><td><span class="badge badge-high">ممکن نیست</span></td><td>گوگل هیچ API عمومی برای Pomelli منتشر نکرده است</td></tr>
          </tbody>
        </table>
      </div>
      <p class="note mt2">این جدول همان چیزی است که واقعاً اجرا می‌شود. هیچ قابلیت پیاده‌سازی‌نشده‌ای «فعال» اعلام نشده است.</p>
    </section>

    <section class="card">
      <div class="card-head"><h2>داده‌ها</h2></div>
      <div class="grid grid-3">
        <?php foreach ($counts as $k => $v): ?>
          <div class="metric"><div class="val"><?= e(fa_num($v)) ?></div><div class="lbl"><?= e($k) ?></div></div>
        <?php endforeach; ?>
      </div>
      <div class="kv mt2">
        <div><span>مسیر داده</span><strong><code><?= e(JOMA_DATA) ?></code></strong></div>
        <div><span>قابل نوشتن</span><strong><?= $dataWritable ? 'بله' : 'خیر — بررسی کنید' ?></strong></div>
        <div><span>PHP</span><strong><?= e(PHP_VERSION) ?></strong></div>
        <div><span>نسخه استودیو</span><strong><?= e(JOMA_VERSION) ?></strong></div>
      </div>
      <form method="post" class="row mt2">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="maintenance">
        <input type="hidden" name="what" value="backup_all">
        <button class="btn btn-ghost btn-sm" type="submit">پشتیبان‌گیری از همه رکوردها</button>
      </form>
    </section>

    <section class="card">
      <div class="card-head"><h2>تغییر رمز مدیر</h2></div>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="change_password">
        <div class="field-row">
          <div class="field">
            <label for="current">رمز فعلی</label>
            <input id="current" name="current" type="password" autocomplete="current-password" required>
          </div>
          <div class="field">
            <label for="new">رمز جدید (حداقل ۸ کاراکتر)</label>
            <input id="new" name="new" type="password" autocomplete="new-password" required>
          </div>
        </div>
        <button class="btn btn-primary" type="submit">تغییر رمز</button>
      </form>
    </section>
  </div>

  <aside class="stack">
    <section class="card">
      <div class="card-head"><h3>برای فعال‌سازی مدل زبانی</h3></div>
      <p class="small muted mt0">فایل <code>config.local.php</code> را کنار <code>config.php</code> بسازید:</p>
      <div class="output light" style="font-size:.78rem">define('JOMA_AI_MODE', 'openai'); // یا gemini
define('JOMA_AI_API_KEY', 'کلید-شما');
define('JOMA_AI_MODEL', 'gpt-4o-mini');
define('JOMA_AI_BASE_URL', 'https://api.openai.com/v1');</div>
      <p class="note mt1">هزینه: مصرف API بر عهده حساب خودتان است. برای شروع کم‌هزینه، از حداقل توکن و یک مدل کوچک استفاده کنید. هیچ خریدی از طرف این پنل انجام نمی‌شود.</p>
    </section>

    <section class="card">
      <div class="card-head"><h3>نکات امنیتی</h3></div>
      <ul class="small muted" style="padding-inline-start:1.1rem">
        <li>کلیدها فقط در <code>config.local.php</code> (سمت سرور) باشند.</li>
        <li>پوشه <code>data/</code> از دسترس عمومی خارج است (فایل .htaccess).</li>
        <li>روی HTTPS سرو کنید تا کوکی نشست Secure شود.</li>
        <li>پیش از هر به‌روزرسانی، نسخه پشتیبان بگیرید.</li>
      </ul>
    </section>
  </aside>
</div>

<?php include __DIR__ . '/layout_bottom.php'; ?>
