<?php
/**
 * Javad AI — ماژول «جغد»
 * =====================================================================
 * چهره و حرکت جغد JoMa دست‌نخورده می‌ماند؛ مغز عوض می‌شود.
 *
 * نصب — یک خط، دقیقاً همان‌جا که جغد قدیمی بود:
 *
 *     <?php require_once $_SERVER['DOCUMENT_ROOT'] . '/javad-ai/owl.php'; ?>
 *
 * سپس include ماژول قدیمی جغد را بردارید (فایل‌ها را حذف نکنید).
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
$jvBottom = 22 + $jvLift;
$jvAssets = 'javad-ai/assets';
?>
<!-- ================= Javad AI · جغد — شروع ================= -->
<link rel="stylesheet" href="<?= htmlspecialchars($jvAssets, ENT_QUOTES, 'UTF-8') ?>/owl.css">
<link rel="stylesheet" href="<?= htmlspecialchars($jvAssets, ENT_QUOTES, 'UTF-8') ?>/owl-motion.css">
<style>
  .jvowl-root { bottom: <?= (int)$jvBottom ?>px; z-index: <?= (int)$jvZ ?>; }
<?php if ($jvHide !== []): ?>
  <?= implode(",\n  ", array_map(static fn($x) => htmlspecialchars($x, ENT_QUOTES, 'UTF-8'), $jvHide)) ?> { display: none !important; }
<?php endif; ?>
</style>

<div class="jvowl-root"
     data-jvowl="1"
     data-side="<?= $jvSide === 'left' ? 'left' : 'right' ?>"
     dir="rtl" lang="fa">

  <div class="jvowl-bubble" role="status" id="jvowl-bubble">
    <button type="button" class="jvowl-bubble-x" aria-label="بستن پیام">×</button>
    <b>سلام</b> 👋 <?= htmlspecialchars(JAVAD_INTRO, ENT_QUOTES, 'UTF-8') ?>
  </div>

  <button type="button" class="jvowl-fab" aria-label="<?= htmlspecialchars(JAVAD_INTRO, ENT_QUOTES, 'UTF-8') ?>" aria-expanded="false">
    <img src="<?= htmlspecialchars($jvAssets, ENT_QUOTES, 'UTF-8') ?>/owl-poses/agent3.png"
         alt="جغد دستیار جوما" width="86" height="86" loading="lazy" decoding="async">
  </button>

  <section class="jvowl-panel" role="dialog" aria-modal="false" aria-labelledby="jvowl-title">

    <header class="jvowl-head">
      <div class="jvowl-avatar" data-pose="idle" aria-hidden="true">
        <img src="<?= htmlspecialchars($jvAssets, ENT_QUOTES, 'UTF-8') ?>/owl-poses/avatar.png"
             alt="" width="62" height="62" decoding="async"
             data-idle="<?= htmlspecialchars($jvAssets, ENT_QUOTES, 'UTF-8') ?>/owl-poses/avatar.png"
             data-think="<?= htmlspecialchars($jvAssets, ENT_QUOTES, 'UTF-8') ?>/owl-poses/agent3-think.png"
             data-talk="<?= htmlspecialchars($jvAssets, ENT_QUOTES, 'UTF-8') ?>/owl-poses/agent3-talk.png">
      </div>
      <div class="jvowl-head-text">
        <h2 class="jvowl-head-title" id="jvowl-title">جغد راهنمای جوما</h2>
        <p class="jvowl-head-sub"><b>● آنلاین</b> · دستیار هوشمند جواد میربلوکی</p>
      </div>
      <button type="button" class="jvowl-close" aria-label="بستن راهنما">×</button>
    </header>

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
      پاسخ‌ها با هوش مصنوعی ساخته می‌شوند و جایگزین ارزیابی متخصص نیستند.
      اورژانس اجتماعی ۱۲۳ · صدای مشاور ۱۴۸۰
    </p>

<?php endif; ?>

  </section>
</div>

<script>
window.JAVAD_OWL_CFG = {
  endpoint: <?= json_encode($jvAssets . '/../api/chat.php', JSON_UNESCAPED_SLASHES) ?>,
  csrf: <?= json_encode(javad_csrf_token(), JSON_UNESCAPED_SLASHES) ?>,
  base: <?= json_encode($jvAssets . '/', JSON_UNESCAPED_SLASHES) ?>
};
</script>
<script src="<?= htmlspecialchars($jvAssets, ENT_QUOTES, 'UTF-8') ?>/owl.js" defer></script>
<!-- ================= Javad AI · جغد — پایان ================= -->
