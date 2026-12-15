<?php
/**
 * Javad AI — پنل مدیریت
 * ---------------------------------------------------------------------
 * دسترسی: فقط نقش admin.
 * ⚠️ کلید API هرگز نمایش داده نمی‌شود — فقط «تنظیم شده / تنظیم نشده».
 */

declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once dirname(__DIR__) . '/config.php';

$user = javad_current_user();
$isAdmin = $user !== null && $user['role'] === 'admin';

if (!$isAdmin) {
    http_response_code(403);
    echo '<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8">'
       . '<title>دسترسی</title><body style="font-family:Tahoma;padding:40px;text-align:center">'
       . '<h2>دسترسی مجاز نیست</h2><p>این صفحه فقط برای مدیر سامانه است.</p></body></html>';
    exit;
}

$flash = '';
$testResult = null;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!javad_csrf_verify($_POST['csrf'] ?? null)) {
        $flash = 'خطا: اعتبار درخواست منقضی شده است. صفحه را بازخوانی کنید.';
    } elseif (isset($_POST['do_provider_test'])) {
        // 🔒 فقط مدیر + CSRF + محدودیت نرخ. هیچ تنظیمی تغییر نمی‌کند.
        $testResult = javad_provider_test_run();
    } else {
        $patch = [];
        $patch['enabled'] = isset($_POST['enabled']);
        $patch['maintenance'] = isset($_POST['maintenance']);
        $patch['access_mode'] = in_array(($_POST['access_mode'] ?? ''), ['internal', 'public', 'maintenance'], true)
            ? $_POST['access_mode'] : 'internal';
        $patch['monthly_cap_usd'] = max(0.0, (float)($_POST['monthly_cap_usd'] ?? 20));
        $patch['features'] = [
            'joma_exercises' => isset($_POST['feat_joma']),
            'crisis_library' => isset($_POST['feat_crisis']),
            'public_access' => ($_POST['access_mode'] ?? '') === 'public',
        ];
        javad_settings_set($patch);
        $flash = 'تنظیمات ذخیره شد.';
    }
}

$s = javad_settings_get();
$m = javad_metrics_summary();
$c = javad_connection_state();
$keyOk = $c['key_present'];

function jv_h(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function jv_num($v, string $suffix = ''): string
{
    if ($v === null) { return '—'; }
    return number_format((float)$v) . $suffix;
}
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>مدیریت دستیار هوشمند</title>
<style>
  *{box-sizing:border-box}
  body{margin:0;background:#f8fafc;color:#1e293b;font-family:Vazirmatn,Tahoma,sans-serif;font-size:14px;line-height:1.8}
  .wrap{max-width:1040px;margin:0 auto;padding:24px 16px 60px}
  header{background:linear-gradient(135deg,#091424,#0f172a 55%,#12324f);color:#fff;padding:22px 24px;border-radius:16px;margin-bottom:20px}
  header h1{margin:0;font-size:19px}
  header p{margin:6px 0 0;font-size:12.5px;color:#cbd5e1}
  .badge{display:inline-block;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700}
  .ok{background:#dcfce7;color:#166534}
  .no{background:#fee2e2;color:#991b1b}
  .warn{background:#fef3c7;color:#92400e}
  .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px;margin-bottom:20px}
  .card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:14px 16px}
  .card h3{margin:0 0 4px;font-size:11.5px;color:#64748b;font-weight:600}
  .card .v{font-size:19px;font-weight:800;color:#0f172a}
  section{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:18px 20px;margin-bottom:16px}
  section h2{margin:0 0 14px;font-size:15px;color:#0f172a;border-inline-start:4px solid #0d9488;padding-inline-start:9px}
  label.row{display:flex;align-items:center;gap:9px;padding:7px 0;cursor:pointer}
  label.row input[type=checkbox]{width:17px;height:17px;accent-color:#0d9488}
  .hint{font-size:11.5px;color:#64748b;margin:2px 0 10px 26px}
  input[type=number],select{padding:7px 10px;border:1px solid #cbd5e1;border-radius:9px;font-family:inherit;font-size:13px;background:#f8fafc}
  button{padding:9px 20px;border:none;border-radius:10px;background:#0d9488;color:#fff;font-family:inherit;font-size:13px;font-weight:700;cursor:pointer}
  button:hover{background:#14b8a6}
  .flash{background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;padding:10px 14px;border-radius:10px;margin-bottom:16px;font-size:13px}
  table{width:100%;border-collapse:collapse;font-size:12.5px}
  th,td{text-align:right;padding:8px 10px;border-bottom:1px solid #f1f5f9}
  th{color:#64748b;font-weight:600;font-size:11.5px}
  .note{background:#fffbeb;border:1px solid #fde68a;color:#92400e;padding:11px 14px;border-radius:10px;font-size:12px}
  .danger{background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:11px 14px;border-radius:10px;font-size:12px}
</style>
</head>
<body>
<div class="wrap">

  <header>
    <h1>مدیریت دستیار هوشمند جواد میربلوکی</h1>
    <p>وضعیت، کنترل و پایش — کلید API هرگز در این صفحه نمایش داده نمی‌شود.</p>
  </header>

  <?php if ($flash !== ''): ?><div class="flash"><?= jv_h($flash) ?></div><?php endif; ?>

  <!-- ── وضعیت ─────────────────────────────────────────────── -->
  <div class="grid">
    <div class="card">
      <h3>وضعیت دستیار</h3>
      <div class="v">
        <?php if (!$s['enabled']): ?><span class="badge no">خاموش</span>
        <?php elseif ($s['maintenance']): ?><span class="badge warn">تعمیر</span>
        <?php else: ?><span class="badge ok">فعال</span><?php endif; ?>
      </div>
    </div>
    <div class="card">
      <h3>اتصال Provider</h3>
      <div class="v" style="font-size:14px">
        <?php if ($c['state'] === 'configured_live'): ?><span class="badge ok">پیکربندی‌شده</span>
        <?php elseif ($c['state'] === 'offline_engine'): ?><span class="badge warn">موتور محلی</span>
        <?php else: ?><span class="badge no">پیکربندی‌نشده</span><?php endif; ?>
      </div>
    </div>
    <div class="card">
      <h3>کلید API</h3>
      <div class="v" style="font-size:14px">
        <?php if ($keyOk): ?><span class="badge ok">تنظیم شده</span>
        <?php else: ?><span class="badge no">تنظیم نشده</span><?php endif; ?>
      </div>
    </div>
    <div class="card">
      <h3>درخواست‌های ماه</h3>
      <div class="v"><?= $m['has_data'] ? jv_num($m['requests']) : '—' ?></div>
    </div>
    <div class="card">
      <h3>خطاها</h3>
      <div class="v"><?= $m['has_data'] ? jv_num($m['errors']) : '—' ?></div>
    </div>
    <div class="card">
      <h3>میانگین تأخیر</h3>
      <div class="v"><?= $m['latency_avg'] !== null ? jv_num($m['latency_avg'], ' ms') : '—' ?></div>
    </div>
  </div>

  <!-- ── هویت اتصال ─────────────────────────────────────────── -->
  <section>
    <h2>پیکربندی اتصال</h2>
    <table>
      <tr><th>Provider</th><td><?= jv_h($c['provider'] !== '' ? $c['provider'] : '—') ?></td></tr>
      <tr><th>مدل</th><td><?= jv_h($c['model'] !== '' ? $c['model'] : 'تعیین نشده') ?></td></tr>
      <tr><th>میزبان Base URL</th><td><?= jv_h($c['base_url_host'] !== '' ? $c['base_url_host'] : '—') ?></td></tr>
      <tr><th>کلید API</th><td><?= $keyOk ? 'موجود در فایل پیکربندی سمت سرور' : 'موجود نیست' ?> (مقدار هرگز نمایش داده نمی‌شود)</td></tr>
      <tr><th>ترافیک واقعی (live)</th><td><?= $m['has_data'] ? jv_num($m['live']) : '—' ?></td></tr>
      <tr><th>مسیر بحران (کتابخانه)</th><td><?= $m['has_data'] ? jv_num($m['crisis']) : '—' ?></td></tr>
      <tr><th>توکن ورودی / خروجی</th><td><?= jv_num($m['tokens_in']) ?> / <?= jv_num($m['tokens_out']) ?></td></tr>
    </table>
    <?php if (!$m['has_data']): ?>
      <p style="font-size:12px;color:#64748b;margin-top:10px">
        هنوز هیچ درخواستی ثبت نشده است. اعداد بالا ساخته نمی‌شوند — خالی می‌مانند تا داده واقعی بیاید.
      </p>
    <?php endif; ?>
  </section>

  <!-- ── بانک دانش ──────────────────────────────────────────── -->
  <section>
    <h2>بانک دانش</h2>
    <?php
      $kbPath = javad_knowledge_path();
      $kbExists = is_file($kbPath);
      $kbSecs = javad_knowledge_parse();
      $kbApproved = 0; $kbMissingSource = 0;
      foreach ($kbSecs as $ks) {
          if ($ks['status'] === 'approved') {
              if (javad_knowledge_is_usable($ks)) { $kbApproved++; } else { $kbMissingSource++; }
          }
      }
      $kbInsideWeb = $kbExists && realpath($kbPath) !== false
          && str_starts_with((string)realpath($kbPath), (string)realpath(dirname(__DIR__)) . DIRECTORY_SEPARATOR);
    ?>
    <table>
      <tr><th>مسیر فایل</th><td style="direction:ltr;text-align:left;font-size:11.5px"><?= jv_h(dirname($kbPath) . '/' . basename($kbPath)) ?></td></tr>
      <tr><th>وضعیت فایل</th><td><?= $kbExists ? '<span class="badge ok">موجود</span>' : '<span class="badge no">یافت نشد</span>' ?></td></tr>
      <tr><th>خارج از مسیر وب</th><td><?= $kbInsideWeb ? '<span class="badge no">نه — خطرناک</span>' : ($kbExists ? '<span class="badge ok">بله</span>' : '—') ?></td></tr>
      <tr><th>تعداد موضوع</th><td><?= count($kbSecs) ?></td></tr>
      <tr><th>تأییدشده و قابل استفاده</th><td><?= $kbApproved ?></td></tr>
      <tr><th>تأییدشده ولی بدون منبع</th><td><?= $kbMissingSource > 0 ? '<span class="badge warn">' . $kbMissingSource . '</span>' : '۰' ?></td></tr>
    </table>

    <?php if (!$kbExists): ?>
      <div class="danger" style="margin-top:10px">
        فایل بانک دانش پیدا نشد. تا رفع این مشکل، دستیار دربارهٔ اطلاعات اختصاصی
        کلینیک پاسخ نمی‌دهد و می‌گوید اطلاعاتی ندارد — که رفتار امن است.
      </div>
    <?php elseif ($kbInsideWeb): ?>
      <div class="danger" style="margin-top:10px">
        <b>خطر:</b> بانک دانش داخل پوشهٔ عمومی وب است و با آدرس مستقیم دانلود می‌شود.
        پوشه را به <code>javad-ai-secure/</code> بیرون از مسیر وب منتقل کنید.
      </div>
    <?php elseif ($kbApproved === 0): ?>
      <div class="note" style="margin-top:10px">
        هیچ بخش تأییدشده‌ای وجود ندارد. تا تأیید بالینی، دستیار دربارهٔ ساعات کاری،
        تعرفه، بیمه و خدمات پاسخ قطعی نمی‌دهد.
      </div>
    <?php endif; ?>

    <div class="note" style="margin-top:10px">
      ویرایش بانک دانش از این پنل انجام نمی‌شود — عامدانه. فایل فقط با دسترسی
      فایل‌سیستم (cPanel File Manager) و پس از تأیید بالینی تغییر می‌کند.
      هر تغییر باید <b>تاریخ</b>، <b>منبع</b> و <b>وضعیت تأیید</b> داشته باشد.
    </div>
  </section>

  <!-- ── تست واقعی اتصال ─────────────────────────────────────── -->
  <section>
    <h2>تست واقعی اتصال</h2>
    <p style="font-size:12px;color:#64748b;margin:0 0 12px">
      یک درخواست کوچک و غیرحساس به مدل فرستاده می‌شود تا مشخص شود اتصال واقعاً برقرار است.
      هیچ تنظیمی تغییر نمی‌کند و کلید API نه خوانده و نه نمایش داده می‌شود.
      حداکثر یک تست در هر ۱۵ ثانیه.
    </p>

    <form method="post" action="" style="margin-bottom:14px">
      <input type="hidden" name="csrf" value="<?= jv_h(javad_csrf_token()) ?>">
      <button type="submit" name="do_provider_test" value="1">تست اتصال</button>
    </form>

    <?php if ($testResult !== null): ?>
      <?php
        $tr = $testResult;
        $badge = 'no';
        switch ($tr['state']) {
            case 'live':
                $badge = 'ok';
                break;
            case 'offline_engine':
            case 'throttled':
            case 'no_key':
            case 'no_model':
            case 'fallback_only':
                $badge = 'warn';
                break;
            default:
                $badge = 'no';
                break;
        }
        $label = 'اجرا نشد';
        switch ($tr['state']) {
            case 'live':
                $label = 'اتصال زنده';
                break;
            case 'offline_engine':
                $label = 'موتور محلی';
                break;
            case 'no_key':
                $label = 'کلید تنظیم نشده';
                break;
            case 'no_model':
                $label = 'مدل تعیین نشده';
                break;
            case 'fallback_only':
                $label = 'فقط مسیر جایگزین';
                break;
            case 'throttled':
                $label = 'کمی صبر کنید';
                break;
            case 'failed':
                $label = 'شکست اتصال';
                break;
            default:
                $label = 'اجرا نشد';
                break;
        }
      ?>
      <table style="margin-bottom:10px">
        <tr><th>نتیجه</th><td><span class="badge <?= $badge ?>"><?= jv_h($label) ?></span></td></tr>
        <tr><th>Provider</th><td><?= jv_h($tr['provider'] !== '' ? $tr['provider'] : '—') ?></td></tr>
        <tr><th>مدل</th><td><?= jv_h($tr['model'] !== '' ? $tr['model'] : 'تعیین نشده') ?></td></tr>
        <tr><th>حالت اجرا</th><td><?= jv_h($tr['execution_mode']) ?></td></tr>
        <tr><th>کد خطا</th><td><?= $tr['error_code'] !== null ? jv_h((string)$tr['error_code']) : '—' ?></td></tr>
        <?php if (($tr['error_message'] ?? '') !== ''): ?>
        <tr><th>پیام خطا</th><td style="direction:ltr;text-align:left;font-size:11.5px"><?= jv_h((string)$tr['error_message']) ?></td></tr>
        <?php endif; ?>
        <tr><th>زمان پاسخ</th><td><?= $tr['latency_ms'] !== null ? jv_num($tr['latency_ms'], ' ms') : '—' ?></td></tr>
        <tr><th>تلاش‌ها</th><td><?= (int)$tr['attempts'] ?></td></tr>
        <tr><th>کلید API</th><td><?= $keyOk ? 'موجود (مقدار نمایش داده نمی‌شود)' : 'موجود نیست' ?></td></tr>
        <?php if (($tr['reply_preview'] ?? '') !== ''): ?>
        <tr><th>پاسخ مدل</th><td style="direction:ltr;text-align:left;font-size:11.5px"><?= jv_h((string)$tr['reply_preview']) ?></td></tr>
        <?php endif; ?>
      </table>
      <div class="<?= $tr['live'] ? 'flash' : 'note' ?>"><?= jv_h($tr['note']) ?></div>
      <?php if ($tr['state'] === 'failed'): ?>
        <div class="danger" style="margin-top:10px">
          اتصال واقعی تأیید نشد. تا رفع این خطا، در پنل «اتصال زنده» اعلام نکنید.
          راهنما: نام دقیق مدل از داشبورد Provider کپی شود، اعتبار حساب مثبت باشد،
          و آدرس Base URL با نسخهٔ `/v1` درست باشد.
        </div>
      <?php endif; ?>
    <?php endif; ?>

    <div class="note" style="margin-top:6px">
      نتیجهٔ این تست فقط <b>اتصال فنی</b> را می‌سنجد. هیچ ادعایی دربارهٔ کیفیت بالینی پاسخ‌ها نمی‌کند.
    </div>
  </section>

  <!-- ── کنترل ───────────────────────────────────────────────── -->
  <section>
    <h2>کنترل دستیار</h2>
    <form method="post" action="">
      <input type="hidden" name="csrf" value="<?= jv_h(javad_csrf_token()) ?>">

      <label class="row">
        <input type="checkbox" name="enabled" <?= $s['enabled'] ? 'checked' : '' ?>>
        <span><b>دستیار فعال باشد</b></span>
      </label>
      <p class="hint">خاموش کردن این گزینه، دستیار را از تمام صفحات حذف می‌کند — بدون آسیب به سایت یا JOMA Studio.</p>

      <label class="row">
        <input type="checkbox" name="maintenance" <?= $s['maintenance'] ? 'checked' : '' ?>>
        <span><b>حالت تعمیر و نگهداری</b></span>
      </label>
      <p class="hint">در این حالت جعبه گفت‌وگو نمایش داده می‌شود اما پیام پذیرفته نمی‌شود.</p>

      <label class="row" style="margin-top:8px">
        <span><b>حالت دسترسی:</b></span>
        <select name="access_mode">
          <option value="internal" <?= $s['access_mode'] === 'internal' ? 'selected' : '' ?>>داخلی — فقط کاربران واردشده</option>
          <option value="public" <?= $s['access_mode'] === 'public' ? 'selected' : '' ?>>عمومی — همه بازدیدکنندگان</option>
          <option value="maintenance" <?= $s['access_mode'] === 'maintenance' ? 'selected' : '' ?>>تعمیر</option>
        </select>
      </label>
      <p class="hint">حالت «عمومی» تنها پس از تأیید بالینی و حقوقی فعال شود.</p>

      <label class="row" style="margin-top:8px">
        <span><b>سقف هزینه ماهانه (دلار):</b></span>
        <input type="number" name="monthly_cap_usd" step="0.5" min="0"
               value="<?= jv_h((string)$s['monthly_cap_usd']) ?>" style="width:110px">
      </label>
      <p class="hint">پس از رسیدن به سقف، درخواست‌ها بدون هزینه متوقف می‌شوند.</p>

      <label class="row">
        <input type="checkbox" name="feat_joma" <?= !empty($s['features']['joma_exercises']) ? 'checked' : '' ?>>
        <span><b>اتصال تمرین‌های JOMA</b></span>
      </label>
      <p class="hint">بدون API فعال، این گزینه هیچ داده‌ای نشان نمی‌دهد. اتصال قلابی ساخته نمی‌شود.</p>

      <label class="row">
        <input type="checkbox" name="feat_crisis" <?= !empty($s['features']['crisis_library']) ? 'checked' : '' ?>>
        <span><b>کتابخانه پاسخ بحران</b></span>
      </label>
      <p class="hint">توصیه قوی: خاموش نکنید. مسیر بحران نباید به تولید آزاد مدل وابسته باشد.</p>

      <div style="margin-top:16px"><button type="submit">ذخیره تنظیمات</button></div>
    </form>
  </section>

  <!-- ── هشدارها ─────────────────────────────────────────────── -->
  <section>
    <h2>یادآوری‌های عملیاتی</h2>
    <div class="danger" style="margin-bottom:10px">
      <b>استفاده درمانی عمومی خاموش بماند</b> تا تأیید بالینی و حقوقی نهایی ثبت شود.
    </div>
    <div class="note" style="margin-bottom:10px">
      Redactor اطلاعات شناسایی مستقیم را حذف می‌کند، اما <b>ناشناس‌سازی کامل نیست</b>.
      شرح حال دقیق و قابل انتساب به Provider بیرونی فرستاده نشود.
    </div>
    <div class="note">
      برای توقف فوری: گزینه «دستیار فعال باشد» را بردارید و ذخیره کنید. اثر آن بی‌درنگ است
      و به بخش دیگری از سایت آسیب نمی‌زند.
    </div>
  </section>

  <p style="text-align:center;font-size:11px;color:#94a3b8;margin-top:24px">
    Javad AI · پنل مدیریت · آخرین تغییر تنظیمات:
    <?= jv_h($s['updated_at'] !== null ? (string)$s['updated_at'] : 'هرگز') ?>
  </p>

</div>
</body>
</html>
