<?php
/**
 * Javad AI — عیب‌یابی بانک دانش (فقط مدیر)
 * ---------------------------------------------------------------------
 * این صفحه فقط «مسیر و وضعیت» را نشان می‌دهد، نه محتوای بانک دانش.
 * هیچ فایلی را تغییر نمی‌دهد. هیچ کلیدی چاپ نمی‌شود.
 *
 * آدرس: /javad-ai/diagnostics/knowledge.php
 *
 * ⚠️ اگر .htaccess پوشه‌های حساس را ببندد، این فایل هم می‌تواند بسته شود.
 *    در آن صورت از cPanel → File Manager → Edit استفاده کنید، یا
 *    خط `diagnostics` را در javad-ai/.htaccess بردارید.
 */

declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);

if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

require_once dirname(__DIR__) . '/config.php';

function jd(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$user = javad_current_user();
$isAdmin = $user !== null && ($user['role'] ?? '') === 'admin';

/**
 * دسترسی جایگزین برای مالک سایت که حساب مدیر JOMA ندارد.
 * کلید در panel/config.local.php تعریف می‌شود (کامیت نمی‌شود):
 *   define('JAVAD_DIAG_KEY', 'یک-واژه-تصادفی-خودت');
 * سپس: /javad-ai/diagnostics/knowledge.php?key=یک-واژه-تصادفی-خودت
 *
 * 🔒 بدون کلید تعریف‌شده، این مسیر بسته است.
 *    کلید هرگز چاپ، لاگ یا در پاسخ قرار نمی‌گیرد.
 */
$diagKeySet = defined('JAVAD_DIAG_KEY') && (string)JAVAD_DIAG_KEY !== '';
$keyOk = false;
if ($diagKeySet) {
    $given = isset($_GET['key']) && is_string($_GET['key']) ? $_GET['key'] : '';
    $keyOk = $given !== '' && hash_equals((string)JAVAD_DIAG_KEY, $given);
}

$allowed = $isAdmin || $keyOk;

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

// ── آزمون fail-closed: هیچ داده‌ای افشا نمی‌کند، پس قبل از بررسی نقش اجرا می‌شود
$failClosed = javad_knowledge_fail_closed_test();

if (!$allowed) {
    http_response_code(403);
    echo '<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8">'
       . '<title>دسترسی</title><body style="font-family:Tahoma;padding:40px;text-align:center">'
       . '<h2>دسترسی مجاز نیست</h2><p>این صفحه فقط برای مدیر سامانه است.</p>'
       . '<p style="font-size:12px;color:#666">این صفحه فقط برای مدیر سامانه، یا با کلید دسترسی تعیین‌شده در تنظیمات، باز می‌شود.</p>'
       . '</body></html>';
    exit;
}

$r = javad_knowledge_location_report();

$badge = static function (bool $ok, string $yes, string $no): string {
    return $ok ? '<span class="b ok">' . jd($yes) . '</span>'
               : '<span class="b no">' . jd($no) . '</span>';
};
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>عیب‌یابی بانک دانش</title>
<style>
  *{box-sizing:border-box}
  body{margin:0;background:#f8fafc;color:#1e293b;font-family:Vazirmatn,Tahoma,sans-serif;font-size:14px;line-height:1.9}
  .w{max-width:880px;margin:0 auto;padding:24px 16px 60px}
  h1{font-size:19px;margin:0 0 4px}
  .sub{font-size:12.5px;color:#64748b;margin:0 0 20px}
  section{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:16px 18px;margin-bottom:14px}
  h2{font-size:14.5px;margin:0 0 12px;border-inline-start:4px solid #1e4f7a;padding-inline-start:9px}
  table{width:100%;border-collapse:collapse;font-size:12.7px}
  th,td{text-align:right;padding:8px 10px;border-bottom:1px solid #f1f5f9;vertical-align:top}
  th{color:#64748b;font-weight:600;font-size:11.8px;width:42%}
  .b{display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:700}
  .ok{background:#dcfce7;color:#166534}
  .no{background:#fee2e2;color:#991b1b}
  .warn{background:#fef3c7;color:#92400e}
  code{direction:ltr;display:inline-block;background:#f1f5f9;padding:1px 6px;border-radius:6px;font-size:11.5px;word-break:break-all}
  .note{background:#fffbeb;border:1px solid #fde68a;color:#92400e;padding:11px 14px;border-radius:10px;font-size:12.3px;margin-top:10px}
  .danger{background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:11px 14px;border-radius:10px;font-size:12.3px;margin-top:10px}
  .good{background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;padding:11px 14px;border-radius:10px;font-size:12.3px;margin-top:10px}
</style>
</head>
<body>
<div class="w">

<h1>عیب‌یابی بانک دانش</h1>
<?php if (!$isAdmin && $keyOk): ?>
  <p class="sub" style="background:#fef3c7;border:1px solid #fde68a;color:#92400e;padding:9px 12px;border-radius:9px">
    وارد شده با کلید دسترسی. پس از پایان بررسی، کلید را از
    <code>panel/config.local.php</code> بردارید تا این صفحه دوباره بسته شود.
  </p>
<?php endif; ?>
<p class="sub">این صفحه فقط مسیر و وضعیت را نشان می‌دهد — هیچ محتوایی از بانک دانش نمایش داده نمی‌شود.</p>

<section>
  <h2>۱. مسیر و دسترسی</h2>
  <table>
    <tr><th>مسیر پیکربندی‌شده</th><td><code><?= jd($r['path']) ?></code></td></tr>
    <tr><th>مسیر واقعی (realpath)</th><td><code><?= $r['realpath'] !== '' ? jd($r['realpath']) : '—' ?></code></td></tr>
    <tr><th>فایل موجود است</th><td><?= $badge($r['exists'], 'بله', 'نه') ?></td></tr>
    <tr><th>قابل خواندن است</th><td><?= $badge($r['readable'], 'بله', 'نه') ?></td></tr>
    <tr><th>مسیر دلخواه از config.local.php</th><td><?= $badge($r['override_used'], 'استفاده شد', 'نه — جست‌وجوی خودکار') ?></td></tr>
  </table>
</section>

<section>
  <h2>۲. آیا بیرون از Document Root است؟</h2>
  <table>
    <tr><th>Document Root (از <code>$_SERVER</code>)</th>
        <td><?= $r['document_root_known'] ? '<code>' . jd($r['document_root']) . '</code>' : '<span class="b warn">از CLI خوانده نشد</span>' ?></td></tr>
    <tr><th>ریشهٔ ماژول</th><td><code><?= $r['app_root'] !== '' ? jd($r['app_root']) : '—' ?></code></td></tr>
    <tr><th>داخل ریشهٔ ماژول است؟</th>
        <td><?= $badge(!$r['inside_app'], 'نه — درست', 'بله — خطرناک') ?></td></tr>
    <tr><th>داخل Document Root است؟</th>
        <td><?php if ($r['inside_docroot'] === null): ?><span class="b warn">قابل بررسی نیست</span>
            <?php elseif ($r['inside_docroot']): ?><span class="b no">بله — خطرناک</span>
            <?php else: ?><span class="b ok">نه — درست</span><?php endif; ?></td></tr>
  </table>

  <?php if (!$r['exists']): ?>
    <div class="danger"><b>فایل پیدا نشد.</b> سیستم fail-closed عمل می‌کند:
      دستیار هیچ اطلاعات اختصاصی کلینیک نمی‌دهد و می‌گوید اطلاعاتی ندارد.</div>
  <?php elseif ($r['inside_app']): ?>
    <div class="danger"><b>خطر:</b> فایل داخل پوشهٔ عمومی است و با URL خوانده می‌شود.
      پوشه را بیرون Document Root منتقل کنید.</div>
  <?php elseif ($r['inside_docroot'] === true): ?>
    <div class="danger"><b>خطر:</b> فایل داخل Document Root است. یک پوشه بالاتر ببرید.</div>
  <?php else: ?>
    <div class="good">فایل بیرون از مسیر عمومی است. دسترسی HTTP باید ۴۰۳ یا ۴۰۴ بدهد —
      این را جداگانه در مرورگر بررسی کنید.</div>
  <?php endif; ?>
</section>

<section>
  <h2>۳. سلامت پارس</h2>
  <table>
    <tr><th>تعداد موضوع</th><td><?= (int)$r['sections'] ?></td></tr>
    <tr><th>تأییدشده و قابل استفاده</th><td><?= (int)$r['approved_usable'] ?></td></tr>
    <tr><th>تأییدشده ولی بدون منبع (رد می‌شود)</th>
        <td><?= $r['approved_no_source'] > 0 ? '<span class="b warn">' . (int)$r['approved_no_source'] . '</span>' : '۰' ?></td></tr>
    <tr><th>در انتظار تأیید (بازیابی نمی‌شود)</th><td><?= (int)$r['pending'] ?></td></tr>
  </table>
  <?php if ($r['approved_usable'] === 0): ?>
    <div class="note">هیچ بخش تأییدشده‌ای وجود ندارد. این وضعیت امن است، نه خرابی:
      دستیار دربارهٔ اطلاعات کلینیک پاسخ قطعی نمی‌دهد.</div>
  <?php endif; ?>
</section>

<section>
  <h2>۴. آزمون fail-closed</h2>
  <table>
    <tr><th>بانک دانش خالی → تعداد بخش</th><td><?= (int)$failClosed['empty_parse_count'] ?></td></tr>
    <tr><th>بازیابی از بانک خالی → چیزی پیدا شد؟</th>
        <td><?= $badge(!$failClosed['retrieve_found'], 'نه — درست', 'بله — خطرناک') ?></td></tr>
    <tr><th>دلیل</th><td><code><?= jd($failClosed['retrieve_reason']) ?></code></td></tr>
    <tr><th>نتیجهٔ نهایی</th>
        <td><?= $badge($failClosed['expect_no_leak'], 'بدون نشت — درست', 'نشت — بررسی کنید') ?></td></tr>
  </table>
  <div class="good">وقتی فایل نیست یا خالی است، هیچ چیزی بازیابی نمی‌شود.
    دستیار به‌جای حدس زدن، «اطلاعات مطمئنی ندارم» می‌گوید.</div>
</section>

<section>
  <h2>۵. یادآوری</h2>
  <p style="margin:0;font-size:12.3px;color:#475569">
    این صفحه فقط وضعیت را می‌سنجد. <b>امنیت استقرار تأیید نشده</b> تا زمانی که
    همان مسیرها یک‌بار از مرورگر روی همین هاست بررسی شوند و کد HTTP واقعی ثبت شود.
    کدهای مورد انتظار در <code>docs/JAVAD-AI-KNOWLEDGE-DEPLOY-TEST.md</code> آمده است.
  </p>
</section>

</div>
</body>
</html>
