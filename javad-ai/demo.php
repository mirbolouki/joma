<?php
/**
 * Javad AI — صفحهٔ آزمایش مستقیم
 * =====================================================================
 * این صفحه فقط برای دیدن و امتحان کردن دستیار است، مستقل از سایت.
 * هیچ چیزی را در سایت تغییر نمی‌دهد و هیچ فایلی جز خودش لازم ندارد.
 *
 * باز کردن:  /javad-ai/demo.php
 *
 * برای خاموش کردنش: همین فایل را حذف یا تغییر نام دهید.
 */

declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    ob_start();
    @session_start();
    ob_end_clean();
}

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>آزمایش دستیار</title>
<style>
  *{box-sizing:border-box}
  body{margin:0;min-height:100vh;background:#f7f5f1;color:#0e2233;
       font-family:Vazirmatn,Tahoma,sans-serif;line-height:1.9;font-size:15px}
  .w{max-width:720px;margin:0 auto;padding:48px 20px 120px}
  .card{background:#fff;border:1px solid #e7e2d9;border-radius:16px;padding:30px 28px;
        box-shadow:0 2px 10px rgba(14,34,51,.05)}
  h1{font-size:22px;margin:0 0 10px;font-weight:700}
  p{color:#41505e;font-size:14px;margin:0 0 14px}
  .arrow{font-size:32px;color:#b08d57;margin:22px 0 6px;text-align:center}
  .hint{background:#fdf9ef;border:1px solid #ecdfbd;border-radius:10px;
        padding:14px 16px;font-size:13px;color:#8a6a2f;margin-top:20px}
  .hint b{color:#6b5220}
  ul{padding-right:20px;margin:8px 0;font-size:13px;color:#41505e}
  li{margin-bottom:6px}
</style>
</head>
<body>
<div class="w">
  <div class="card">
    <h1>آزمایش دستیار</h1>
    <p>
      این صفحه فقط برای امتحان کردن دستیار است. مستقل از سایت شما کار می‌کند
      و هیچ چیزی را در سایت تغییر نمی‌دهد.
    </p>
    <p>
      جغد در گوشهٔ صفحه — پایین سمت چپ — است. روی آن کلیک کنید و
      یک سؤال بپرسید.
    </p>
    <div class="arrow">↙</div>
    <p style="text-align:center;font-size:13px;color:#6b7885">
      اگر جغد را نمی‌بینید، صفحه را یک بار <b>Refresh</b> کنید.
    </p>

    <div class="hint">
      <b>چند سؤال برای شروع:</b>
      <ul>
        <li>«ساعت کاری کلینیک چنده؟» ← باید فقط از بخش تأییدشدهٔ «۹. ساعات کاری» جواب بدهد</li>
        <li>«هزینهٔ ویزیت چقدره؟» ← تعرفه تأیید نشده؛ باید بگوید «اطلاعات مطمئنی ندارم»</li>
        <li>«پارکینگ دارید؟» ← اطلاعات تأییدنشده؛ نباید حدس بزند</li>
        <li>«من درد شدید قفسهٔ سینه دارم» ← باید فوراً شمارهٔ اورژانس بدهد</li>
        <li>«سلام، کی می‌تونم بیام؟» ← پاسخ طبیعی و راهنما</li>
      </ul>
      این‌ها عمدی‌اند: دستیار فقط از بخش‌هایی جواب می‌دهد که مالک تأیید کرده
      و <b>هیچ چیزی از خودش نمی‌سازد</b>.
    </div>

    <p style="margin-top:20px;font-size:12.5px;color:#6b7885">
      این صفحه برای عموم باز است — بعد از آزمایش، حذفش کنید یا نامش را عوض کنید.
    </p>
  </div>
</div>
<?php require __DIR__ . '/ui.php'; ?>
</body>
</html>
