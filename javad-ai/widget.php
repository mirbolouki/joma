<?php
/**
 * Javad AI — قطعه رابط کاربری
 * ---------------------------------------------------------------------
 * در هر صفحه‌ای که می‌خواهید دستیار باشد، فقط این خط را اضافه کنید:
 *
 *     <?php require_once $_SERVER['DOCUMENT_ROOT'] . '/javad-ai/widget.php'; ?>
 *
 * این فایل خودش CSS/JS را بار می‌کند و توکن CSRF را امن تزریق می‌کند.
 */

declare(strict_types=1);

if (!defined('JAVAD_ROOT')) {
    require_once __DIR__ . '/config.php';
}

// اگر دستیار خاموش است، هیچ اثری (نه HTML، نه CSS) در صفحه نمی‌ماند
if (!JAVAD_ENABLED) {
    return;
}

$jvAssets = 'javad-ai/assets';

// جای‌گذاری و هم‌زیستی
$jvSide   = javad_side();
$jvLift   = javad_lift_px();
$jvZ      = javad_z_index();
$jvHide   = javad_suppress_selectors();
$jvBottom = 20 + $jvLift;
?>
<!-- ================= Javad AI — شروع ================= -->
<link rel="stylesheet" href="<?= htmlspecialchars($jvAssets, ENT_QUOTES, 'UTF-8') ?>/chat.css">
<style>
  /* جای‌گذاری — فیزیکی تا مستقل از جهت صفحه باشد */
  #javad-ai {
<?php if ($jvSide === 'left'): ?>
    left: 20px; right: auto;
<?php else: ?>
    right: 20px; left: auto;
<?php endif; ?>
    bottom: <?= (int)$jvBottom ?>px; top: auto;
    z-index: <?= (int)$jvZ ?>;
  }
<?php if ($jvSide === 'left'): ?>
  @media (max-width: 480px) { #javad-ai { left: 12px; right: auto; } }
<?php else: ?>
  @media (max-width: 480px) { #javad-ai { right: 12px; left: auto; } }
<?php endif; ?>
<?php if ($jvHide !== []): ?>
  /* پنهان‌سازی انتخابی ویجت قدیمی — فقط در صفحاتی که این ماژول بار شده */
  <?= implode(",\n  ", array_map(static function ($x) { return htmlspecialchars($x, ENT_QUOTES, 'UTF-8'); }, $jvHide)) ?> { display: none !important; }
<?php endif; ?>
</style>

<div id="javad-ai" dir="rtl" lang="fa">
  <button type="button" class="jv-fab" aria-label="باز کردن دستیار هوشمند">
    <span class="jv-fab-icon" aria-hidden="true">💬</span>
    <span>دستیار هوشمند</span>
  </button>

  <div class="jv-panel" role="dialog" aria-modal="false" aria-label="<?= htmlspecialchars(JAVAD_NAME, ENT_QUOTES, 'UTF-8') ?>">

    <div class="jv-head">
      <div class="jv-head-avatar" aria-hidden="true">✦</div>
      <div class="jv-head-text">
        <p class="jv-head-title"><?= htmlspecialchars(JAVAD_NAME, ENT_QUOTES, 'UTF-8') ?></p>
        <p class="jv-head-sub">دستیار هوش مصنوعی کلینیک</p>
      </div>
      <button type="button" class="jv-close" aria-label="بستن گفت‌وگو">×</button>
    </div>

    <p class="jv-disclosure">
      ⚠️ <?= htmlspecialchars(JAVAD_DISCLOSURE, ENT_QUOTES, 'UTF-8') ?>
    </p>

<?php if (JAVAD_ACCESS_MODE === 'maintenance'): ?>

    <div class="jv-maint">
      دستیار در حال به‌روزرسانی است.<br>
      لطفاً کمی بعد دوباره سر بزنید.
    </div>

<?php else: ?>

    <div class="jv-log" role="log" aria-live="polite" aria-atomic="false"></div>

    <form class="jv-compose" autocomplete="off">
      <textarea
        class="jv-input"
        rows="1"
        maxlength="<?= (int)JAVAD_MAX_INPUT_CHARS ?>"
        placeholder="پیام خود را بنویسید…"
        aria-label="متن پیام"></textarea>
      <button type="submit" class="jv-send" aria-label="ارسال پیام">➤</button>
    </form>

    <p class="jv-foot">
      پاسخ‌ها توسط هوش مصنوعی تولید می‌شوند. در وضعیت اورژانسی با ۱۲۳ یا ۱۴۸۰ تماس بگیرید.
    </p>

<?php endif; ?>

  </div>
</div>

<script>
window.JAVAD_AI_CFG = {
  endpoint: <?= json_encode($jvAssets . '/../api/chat.php', JSON_UNESCAPED_SLASHES) ?>,
  csrf: <?= json_encode(javad_csrf_token(), JSON_UNESCAPED_SLASHES) ?>
};
</script>
<script src="<?= htmlspecialchars($jvAssets, ENT_QUOTES, 'UTF-8') ?>/chat.js" defer></script>
<!-- ================= Javad AI — پایان ================= -->
