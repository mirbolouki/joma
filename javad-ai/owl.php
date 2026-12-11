<?php
/**
 * Javad AI — ماژول «جغد»
 * =====================================================================
 * چهره و کاربری جغد می‌ماند؛ مغز عوض می‌شود.
 *
 * نصب — یک خط، دقیقاً همان‌جا که جغد قدیمی بود:
 *
 *     <?php require_once $_SERVER['DOCUMENT_ROOT'] . '/javad-ai/owl.php'; ?>
 *
 * سپس ماژول قدیمی جغد را از همان صفحه بردارید (فایل را حذف نکنید،
 * فقط include آن را بردارید) — می‌توانید بعداً برگردانید.
 */

declare(strict_types=1);

if (!defined('JAVAD_ROOT')) {
    require_once __DIR__ . '/config.php';
}

// خاموش = هیچ اثری در صفحه
if (!JAVAD_ENABLED) {
    return;
}

$jvSide   = javad_side();
$jvLift   = javad_lift_px();
$jvZ      = javad_z_index();
$jvHide   = javad_suppress_selectors();
$jvBottom = 20 + $jvLift;
$jvAssets = 'javad-ai/assets';

// آواتار جغد — SVG درون‌خطی، بدون درخواست شبکه و بدون فایل بیرونی
$jvOwlSvg = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" aria-hidden="true" focusable="false">
  <defs>
    <linearGradient id="jvOwlBody" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="#12324f"/><stop offset="1" stop-color="#091424"/>
    </linearGradient>
    <linearGradient id="jvOwlEye" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#f59e0b"/><stop offset="1" stop-color="#d97706"/>
    </linearGradient>
  </defs>
  <path d="M13 20 L11 7 L24 14 Z" fill="#0d9488"/>
  <path d="M51 20 L53 7 L40 14 Z" fill="#0d9488"/>
  <path d="M32 9c13 0 21 8.5 21 21 0 4-1 7-2.5 9.5C48 45 45 50 41 54c-3 2.6-6 4-9 4s-6-1.4-9-4c-4-4-7-9-9.5-14.5C12 37 11 34 11 30 11 17.5 19 9 32 9Z" fill="url(#jvOwlBody)"/>
  <circle cx="23" cy="29" r="9.2" fill="#e2e8f0"/><circle cx="41" cy="29" r="9.2" fill="#e2e8f0"/>
  <circle cx="23" cy="29" r="7.2" fill="url(#jvOwlEye)"/><circle cx="41" cy="29" r="7.2" fill="url(#jvOwlEye)"/>
  <circle cx="23" cy="29" r="3.6" fill="#091424"/><circle cx="41" cy="29" r="3.6" fill="#091424"/>
  <circle cx="24.6" cy="27.4" r="1.5" fill="#ffffff"/><circle cx="42.6" cy="27.4" r="1.5" fill="#ffffff"/>
  <path d="M32 35.5 L35 41 L32 43 L29 41 Z" fill="#14b8a6"/>
  <path d="M32 47c4 0 7.5 2 9 5.5-2.5 3.4-5.5 5.5-9 5.5s-6.5-2.1-9-5.5C24.5 49 28 47 32 47Z" fill="#0d9488" opacity=".55"/>
</svg>
SVG;
?>
<!-- ================= Javad AI · ماژول جغد — شروع ================= -->
<link rel="stylesheet" href="<?= htmlspecialchars($jvAssets, ENT_QUOTES, 'UTF-8') ?>/owl.css">
<style>
  .jvowl-root[data-side="<?= $jvSide === 'left' ? 'left' : 'right' ?>"] { bottom: <?= (int)$jvBottom ?>px; }
  .jvowl-root { z-index: <?= (int)$jvZ ?>; }
<?php if ($jvHide !== []): ?>
  <?= implode(",\n  ", array_map(static fn($x) => htmlspecialchars($x, ENT_QUOTES, 'UTF-8'), $jvHide)) ?> { display: none !important; }
<?php endif; ?>
</style>

<div class="jvowl-root" data-jvowl="1" data-side="<?= $jvSide === 'left' ? 'left' : 'right' ?>" dir="rtl" lang="fa">

  <?php if (JAVAD_ACCESS_MODE !== 'maintenance'): ?>
  <div class="jvowl-nudge" role="status">
    <button type="button" aria-label="بستن پیام">×</button>
    سلام! سؤالی داری؟ من جغدِ کلینیک هستم.
  </div>
  <?php endif; ?>

  <button type="button" class="jvowl-fab" aria-label="باز کردن جغد — دستیار هوشمند کلینیک">
    <?= $jvOwlSvg ?>
    <span class="jvowl-dot" aria-hidden="true"></span>
  </button>

  <div class="jvowl-panel" role="dialog" aria-modal="false" aria-label="<?= htmlspecialchars(JAVAD_NAME, ENT_QUOTES, 'UTF-8') ?>">

    <div class="jvowl-head">
      <div class="jvowl-head-badge" aria-hidden="true"><?= $jvOwlSvg ?></div>
      <div class="jvowl-head-text">
        <p class="jvowl-head-title">جغدِ کلینیک</p>
        <p class="jvowl-head-sub"><b>● آنلاین</b> · دستیار هوشمند جواد میربلوکی</p>
      </div>
      <button type="button" class="jvowl-close" aria-label="بستن گفت‌وگو">×</button>
    </div>

    <p class="jvowl-disclosure">
      ⚠️ <?= htmlspecialchars(JAVAD_DISCLOSURE, ENT_QUOTES, 'UTF-8') ?>
    </p>

<?php if (JAVAD_ACCESS_MODE === 'maintenance'): ?>

    <div class="jvowl-maint">
      جغد در حال به‌روزرسانی است.<br>
      لطفاً کمی بعد دوباره سر بزنید.
    </div>

<?php else: ?>

    <div class="jvowl-log" role="log" aria-live="polite" aria-atomic="false"></div>

    <form class="jvowl-compose" autocomplete="off">
      <textarea
        class="jvowl-input"
        rows="1"
        maxlength="<?= (int)JAVAD_MAX_INPUT_CHARS ?>"
        placeholder="از جغد بپرسید…"
        aria-label="متن پیام"></textarea>
      <button type="submit" class="jvowl-send" aria-label="ارسال پیام">➤</button>
    </form>

    <p class="jvowl-foot">
      پاسخ‌ها با هوش مصنوعی ساخته می‌شوند. در وضعیت اورژانسی: ۱۲۳ یا ۱۴۸۰.
    </p>

<?php endif; ?>

  </div>
</div>

<script>
window.JAVAD_OWL_CFG = {
  endpoint: <?= json_encode($jvAssets . '/../api/chat.php', JSON_UNESCAPED_SLASHES) ?>,
  csrf: <?= json_encode(javad_csrf_token(), JSON_UNESCAPED_SLASHES) ?>
};
</script>
<script src="<?= htmlspecialchars($jvAssets, ENT_QUOTES, 'UTF-8') ?>/owl.js" defer></script>
<!-- ================= Javad AI · ماژول جغد — پایان ================= -->
