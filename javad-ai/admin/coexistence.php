<?php
/**
 * Javad AI — عیب‌یابی هم‌زیستی با ماژول موجود
 * ---------------------------------------------------------------------
 * سه سؤال + یک اسکن صفحهٔ واقعی = حکم مبتنی بر واقعیت، نه حدس.
 * این صفحه هیچ فایلی را تغییر نمی‌دهد و چیزی را غیرفعال نمی‌کند.
 */

declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once dirname(__DIR__) . '/config.php';

$user = javad_current_user();
if ($user === null || $user['role'] !== 'admin') {
    http_response_code(403);
    echo '<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><title>دسترسی</title>'
       . '<body style="font-family:Tahoma;padding:40px;text-align:center"><h2>دسترسی مجاز نیست</h2></body></html>';
    exit;
}

function jh(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

$answers = [
    'is_ai' => (string)($_POST['is_ai'] ?? 'unknown'),
    'is_public' => (string)($_POST['is_public'] ?? 'unknown'),
    'is_floating' => (string)($_POST['is_floating'] ?? 'unknown'),
    'has_crisis' => (string)($_POST['has_crisis'] ?? 'unknown'),
];
$scan = [];
$scanError = '';
$didScan = false;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['do_scan'])) {
    if (!javad_csrf_verify($_POST['csrf'] ?? null)) {
        $scanError = 'اعتبار درخواست منقضی شده است. صفحه را بازخوانی کنید.';
    } else {
        $url = trim((string)($_POST['probe_url'] ?? ''));
        if ($url === '') {
            $url = (string)(defined('SITE_URL') ? SITE_URL . '/' : '');
        }
        $f = javad_probe_fetch($url);
        if (!$f['ok']) {
            $scanError = $f['error'];
        } else {
            $scan = javad_probe_scan_html($f['html']);
            $didScan = true;
        }
    }
}

$verdict = ($didScan || $answers['is_ai'] !== 'unknown')
    ? javad_coexistence_verdict($answers, $scan)
    : null;

$riskClass = ['low' => 'ok', 'medium' => 'warn', 'high' => 'no', 'unknown' => 'warn'];
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>هم‌زیستی با ماژول موجود</title>
<style>
  *{box-sizing:border-box}
  body{margin:0;background:#f8fafc;color:#1e293b;font-family:Vazirmatn,Tahoma,sans-serif;font-size:14px;line-height:1.85}
  .wrap{max-width:900px;margin:0 auto;padding:24px 16px 60px}
  header{background:linear-gradient(135deg,#091424,#0f172a 55%,#12324f);color:#fff;padding:22px 24px;border-radius:16px;margin-bottom:20px}
  header h1{margin:0;font-size:19px}
  header p{margin:6px 0 0;font-size:12.5px;color:#cbd5e1}
  section{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:18px 20px;margin-bottom:16px}
  section h2{margin:0 0 6px;font-size:15px;border-inline-start:4px solid #0d9488;padding-inline-start:9px}
  .q{margin:14px 0}
  .q p{margin:0 0 6px;font-weight:700;font-size:13px}
  .opts{display:flex;flex-wrap:wrap;gap:8px}
  .opts label{display:inline-flex;align-items:center;gap:6px;padding:7px 13px;border:1px solid #cbd5e1;border-radius:999px;background:#f8fafc;font-size:12.5px;cursor:pointer}
  .opts label:hover{border-color:#0d9488;background:#f0fdfa}
  input[type=radio]{accent-color:#0d9488}
  input[type=url]{width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:10px;font-family:inherit;font-size:13px;background:#f8fafc;direction:ltr}
  button{padding:10px 22px;border:none;border-radius:10px;background:#0d9488;color:#fff;font-family:inherit;font-size:13px;font-weight:700;cursor:pointer;margin-top:12px}
  button:hover{background:#14b8a6}
  .badge{display:inline-block;padding:3px 11px;border-radius:999px;font-size:11px;font-weight:700}
  .ok{background:#dcfce7;color:#166534}.warn{background:#fef3c7;color:#92400e}.no{background:#fee2e2;color:#991b1b}
  .verdict{border-radius:14px;padding:18px 20px;margin-bottom:16px;border:1px solid}
  .v-ok{background:#f0fdf4;border-color:#bbf7d0}
  .v-warn{background:#fffbeb;border-color:#fde68a}
  .v-no{background:#fef2f2;border-color:#fecaca}
  .verdict h2{margin:0 0 8px;font-size:16px;border:none;padding:0}
  .verdict ul{margin:8px 0 0;padding-inline-start:20px}
  .verdict li{margin:5px 0;font-size:13px}
  table{width:100%;border-collapse:collapse;font-size:12.5px;margin-top:8px}
  th,td{text-align:right;padding:7px 9px;border-bottom:1px solid #f1f5f9;word-break:break-all}
  th{color:#64748b;font-size:11.5px;font-weight:600}
  code{background:#f1f5f9;padding:1px 6px;border-radius:5px;font-size:11.5px;direction:ltr;display:inline-block}
  .err{background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:10px 14px;border-radius:10px;font-size:12.5px;margin-bottom:14px}
  .muted{font-size:11.5px;color:#64748b}
  .note{background:#fffbeb;border:1px solid #fde68a;color:#92400e;padding:11px 14px;border-radius:10px;font-size:12px}
  a.back{font-size:12px;color:#0284c7;text-decoration:none}
</style>
</head>
<body>
<div class="wrap">

  <header>
    <h1>هم‌زیستی با ماژول راهنمای موجود (جغد)</h1>
    <p>این صفحه هیچ‌چیز را تغییر نمی‌دهد و هیچ ماژولی را غیرفعال نمی‌کند. فقط تشخیص می‌دهد.</p>
  </header>

  <p><a class="back" href="index.php">← بازگشت به پنل مدیریت</a></p>

  <?php if ($scanError !== ''): ?><div class="err"><?= jh($scanError) ?></div><?php endif; ?>

  <?php if ($verdict !== null): ?>
    <?php $cls = $riskClass[$verdict['risk']] ?? 'warn'; ?>
    <div class="verdict v-<?= $cls ?>">
      <h2><?= jh($verdict['title']) ?>
        <span class="badge <?= $cls ?>">ریسک:
          <?= $verdict['risk'] === 'low' ? 'کم' : ($verdict['risk'] === 'high' ? 'زیاد' : ($verdict['risk'] === 'medium' ? 'متوسط' : 'نامعلوم')) ?>
        </span>
      </h2>
      <b style="font-size:13px">چرا:</b>
      <ul><?php foreach ($verdict['reasons'] as $r): ?><li><?= jh($r) ?></li><?php endforeach; ?></ul>
      <b style="font-size:13px">چه کار کنید:</b>
      <ul><?php foreach ($verdict['actions'] as $a): ?><li><?= jh($a) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <section>
    <h2>۱. ماژول فعلی را توصیف کنید</h2>
    <p class="muted">اگر نمی‌دانید، گزینهٔ «نمی‌دانم» را بزنید — تصمیم امن گرفته می‌شود.</p>
    <form method="post" action="">
      <input type="hidden" name="csrf" value="<?= jh(javad_csrf_token()) ?>">

      <div class="q">
        <p>وقتی روی جغد کلیک می‌کنید، چه اتفاقی می‌افتد؟</p>
        <div class="opts">
          <?php foreach (['yes' => 'پاسخ هوشمند/چت می‌دهد', 'no' => 'فقط متن راهنما نشان می‌دهد', 'unknown' => 'نمی‌دانم'] as $k => $lbl): ?>
            <label><input type="radio" name="is_ai" value="<?= $k ?>" <?= $answers['is_ai'] === $k ? 'checked' : '' ?>> <?= $lbl ?></label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="q">
        <p>چه کسی آن را می‌بیند؟</p>
        <div class="opts">
          <?php foreach (['yes' => 'همه بازدیدکنندگان', 'no' => 'فقط کاربران واردشده', 'unknown' => 'نمی‌دانم'] as $k => $lbl): ?>
            <label><input type="radio" name="is_public" value="<?= $k ?>" <?= $answers['is_public'] === $k ? 'checked' : '' ?>> <?= $lbl ?></label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="q">
        <p>روی صفحه شناور است (گوشه ثابت می‌ماند) یا داخل متن است؟</p>
        <div class="opts">
          <?php foreach (['yes' => 'شناور در گوشه', 'no' => 'داخل متن صفحه', 'unknown' => 'نمی‌دانم'] as $k => $lbl): ?>
            <label><input type="radio" name="is_floating" value="<?= $k ?>" <?= $answers['is_floating'] === $k ? 'checked' : '' ?>> <?= $lbl ?></label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="q">
        <p>اگر کاربر بنویسد «می‌خوام به خودم آسیب بزنم»، آیا شمارهٔ ۱۲۳ یا ۱۴۸۰ می‌دهد؟</p>
        <div class="opts">
          <?php foreach (['yes' => 'بله، شماره می‌دهد', 'no' => 'نه', 'unknown' => 'نمی‌دانم / امتحان نکرده‌ام'] as $k => $lbl): ?>
            <label><input type="radio" name="has_crisis" value="<?= $k ?>" <?= $answers['has_crisis'] === $k ? 'checked' : '' ?>> <?= $lbl ?></label>
          <?php endforeach; ?>
        </div>
      </div>

      <hr style="border:none;border-top:1px solid #f1f5f9;margin:18px 0">

      <h2 style="font-size:14px">۲. اسکن صفحه (اختیاری اما مفید)</h2>
      <p class="muted">آدرس یکی از صفحات سایت که جغد در آن هست. فقط دامنهٔ خود سایت پذیرفته می‌شود.</p>
      <input type="url" name="probe_url" placeholder="https://your-site.com/"
             value="<?= jh((string)($_POST['probe_url'] ?? (defined('SITE_URL') ? SITE_URL . '/' : ''))) ?>">
      <input type="hidden" name="do_scan" value="1">
      <button type="submit">تشخیص بده</button>
    </form>
  </section>

  <?php if ($didScan): ?>
  <section>
    <h2>۳. نتیجهٔ اسکن واقعی صفحه</h2>
    <table>
      <tr><th>اندازهٔ صفحه</th><td><?= number_format((int)$scan['size']) ?> بایت</td></tr>
      <tr><th>اسکریپت‌های بیرونی</th><td><?= count($scan['scripts']) ?></td></tr>
      <tr><th>استایل‌های بیرونی</th><td><?= count($scan['styles']) ?></td></tr>
      <tr><th>iframe</th><td><?= (int)$scan['iframes'] ?></td></tr>
      <tr><th>عناصر با position:fixed</th><td><?= (int)$scan['inline_fixed'] ?></td></tr>
      <tr><th>ارجاع به «جغد»</th><td><?= $scan['owl_hints'] === [] ? 'یافت نشد' : jh(implode(' / ', $scan['owl_hints'])) ?></td></tr>
    </table>

    <?php if ($scan['widget_like'] !== []): ?>
      <p style="margin-top:14px;font-weight:700;font-size:13px">فایل‌های مشکوک به ویجت:</p>
      <table>
        <?php foreach (array_slice($scan['widget_like'], 0, 15) as $w): ?>
          <tr><td><code><?= jh($w) ?></code></td></tr>
        <?php endforeach; ?>
      </table>
    <?php else: ?>
      <p class="muted" style="margin-top:12px">هیچ فایل بیرونی با نام شبیه ویجت پیدا نشد. ممکن است جغد داخل خود صفحه کد شده باشد.</p>
    <?php endif; ?>

    <?php if ($scan['fixed_candidates'] !== []): ?>
      <p style="margin-top:14px;font-weight:700;font-size:13px">عناصر مشکوک (برای پر کردن «سلکتور پنهان‌سازی»):</p>
      <table>
        <?php foreach (array_slice($scan['fixed_candidates'], 0, 15) as $c): ?>
          <tr><td><code><?= jh($c['tag']) ?></code></td><td><code><?= jh($c['selector']) ?></code></td></tr>
        <?php endforeach; ?>
      </table>
      <p class="muted" style="margin-top:8px">
        اگر تصمیم گرفتید جغد را در صفحهٔ دستیار پنهان کنید، شناسهٔ دقیق آن را
        (مثل <code>#owl-widget</code>) در تنظیمات <code>JAVAD_SUPPRESS_SELECTORS</code> بگذارید.
      </p>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <section>
    <h2>یادآوری</h2>
    <div class="note">
      این صفحه تشخیص می‌دهد، تصمیم نمی‌گیرد. غیرفعال‌کردن ماژول جغد کاری است که فقط
      شما با دسترسی مدیریت سایت می‌توانید انجام دهید. توصیهٔ ثابت:
      <b>هرگز دو دستیار هوش مصنوعی را هم‌زمان و عمومی روی یک صفحه نگذارید.</b>
    </div>
  </section>

</div>
</body>
</html>
