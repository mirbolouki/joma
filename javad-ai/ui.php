<?php
/**
 * Javad AI — ساختار رابط کاربری
 * =====================================================================
 * این فایل فقط «ظاهر» است. هیچ منطق بالینی، امنیتی یا API در آن نیست.
 * منطق: api/chat.php → lib/pipeline.php (دست‌نخورده)
 *
 * نصب: require_once '/javad-ai/ui.php';
 */

declare(strict_types=1);

if (!defined('JAVAD_ROOT')) {
    require_once __DIR__ . '/config.php';
}

if (!JAVAD_ENABLED) {
    return;
}

$jv = [
    'side'    => javad_side(),
    'lift'    => javad_lift_px(),
    'z'       => javad_z_index(),
    'hide'    => javad_suppress_selectors(),
    'base'    => 'javad-ai/assets',
    'maint'   => JAVAD_ACCESS_MODE === 'maintenance',
    'maxlen'  => (int)JAVAD_MAX_INPUT_CHARS,
    'name'    => JAVAD_NAME,
    'intro'   => JAVAD_INTRO,
    'disc'    => JAVAD_DISCLOSURE,
    'turncap' => 6,
];

/** آیکون خطی — بدون وابستگی بیرونی */
function jv_icon(string $name): string
{
    $p = [
        'chat'    => '<path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 9.9 9.9 0 0 1-3-.5L4 21l1.4-4.2A8.3 8.3 0 0 1 3 11.5 8.4 8.4 0 0 1 12 3a8.4 8.4 0 0 1 9 8.5Z"/>',
        'plus'    => '<path d="M12 5v14M5 12h14"/>',
        'history' => '<path d="M3 12a9 9 0 1 0 3-6.7M3 4v5h5"/><path d="M12 8v4l3 2"/>',
        'book'    => '<path d="M4 5a2 2 0 0 1 2-2h13v18H6a2 2 0 0 1-2-2Z"/><path d="M8 7h7M8 11h7"/>',
        'shield'  => '<path d="M12 3 5 6v6c0 4.5 3 8 7 9 4-1 7-4.5 7-9V6Z"/><path d="m9 12 2 2 4-4"/>',
        'info'    => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'send'    => '<path d="M20 4 3 10.5l6 2.5 2.5 6L20 4Z"/><path d="m9 13 4-4"/>',
        'close'   => '<path d="M6 6l12 12M18 6 6 18"/>',
        'menu'    => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'user'    => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/>',
        'cls'     => '<path d="M3 6h18M3 12h18M3 18h11"/>',
        'doc'     => '<path d="M6 3h8l5 5v13H6Z"/><path d="M14 3v5h5"/>',
        'alert'   => '<path d="M12 4 3 20h18L12 4Z"/><path d="M12 10v4M12 17h.01"/>',
        'refresh' => '<path d="M21 12a9 9 0 1 1-2.6-6.4"/><path d="M21 4v5h-5"/>',
        'spark'   => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4"/><circle cx="12" cy="12" r="3"/>',
    ];
    $d = $p[$name] ?? '';
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" '
        . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}
?>
<!-- ═══════════ Javad AI · رابط کاربری — شروع ═══════════ -->
<link rel="stylesheet" href="<?= htmlspecialchars($jv['base'], ENT_QUOTES, 'UTF-8') ?>/javad.css">
<style>
  .jw-root { bottom: <?= 22 + (int)$jv['lift'] ?>px; z-index: <?= (int)$jv['z'] ?>; }
<?php if ($jv['hide'] !== []): ?>
  <?= implode(",\n  ", array_map(static fn($x) => htmlspecialchars($x, ENT_QUOTES, 'UTF-8'), $jv['hide'])) ?> { display: none !important; }
<?php endif; ?>
</style>

<div class="jw-root" data-javad="1" data-side="<?= $jv['side'] === 'left' ? 'left' : 'right' ?>" dir="rtl" lang="fa">

  <!-- ── دکمهٔ شناور ───────────────────────────────────────────── -->
  <button type="button" class="jw-launcher" aria-label="<?= htmlspecialchars($jv['intro'], ENT_QUOTES, 'UTF-8') ?>" aria-expanded="false">
    <img class="jw-launcher-owl" src="<?= htmlspecialchars($jv['base'], ENT_QUOTES, 'UTF-8') ?>/owl-poses/avatar.png" alt="" width="54" height="54" decoding="async">
    <span class="jw-launcher-text">
      <span class="jw-launcher-title">دستیار جواد</span>
      <span class="jw-launcher-sub">هر سؤالی داری بپرس</span>
    </span>
    <span class="jw-launcher-dot" aria-hidden="true"></span>
  </button>

  <!-- ── پوستهٔ اصلی ───────────────────────────────────────────── -->
  <div class="jw-shell" role="dialog" aria-modal="false" aria-labelledby="jw-title">

    <div class="jw-side-scrim" data-jw="scrim"></div>

    <!-- ریل -->
    <nav class="jw-rail" aria-label="بخش‌های دستیار">
      <img class="jw-rail-brand" src="<?= htmlspecialchars($jv['base'], ENT_QUOTES, 'UTF-8') ?>/owl-poses/avatar.png" alt="">
      <button type="button" class="jw-rail-btn is-active" data-jw-tab="chat" title="گفت‌وگو" aria-label="گفت‌وگو"><?= jv_icon('chat') ?></button>
      <button type="button" class="jw-rail-btn" data-jw-tab="history" title="تاریخچه" aria-label="تاریخچه"><?= jv_icon('history') ?></button>
      <button type="button" class="jw-rail-btn" data-jw-tab="exercises" title="تمرین‌های من" aria-label="تمرین‌های من"><?= jv_icon('book') ?></button>
      <button type="button" class="jw-rail-btn" data-jw-tab="safety" title="ایمنی و حریم خصوصی" aria-label="ایمنی و حریم خصوصی"><?= jv_icon('shield') ?></button>
      <span class="jw-rail-spacer"></span>
      <button type="button" class="jw-rail-btn" data-jw="close" title="بستن" aria-label="بستن"><?= jv_icon('close') ?></button>
    </nav>

    <!-- نوار کناری -->
    <aside class="jw-side" aria-label="دسترسی سریع">
      <div class="jw-side-head">
        <p class="jw-side-title"><?= htmlspecialchars($jv['name'], ENT_QUOTES, 'UTF-8') ?></p>
        <p class="jw-side-sub">دستیار هوش مصنوعی کلینیک — پاسخ‌ها جایگزین ارزیابی متخصص نیستند.</p>
      </div>
      <div class="jw-side-body">

        <button type="button" class="jw-new" data-jw="new">
          <?= jv_icon('plus') ?>
          <span>گفت‌وگوی جدید</span>
        </button>

        <div class="jw-group">
          <p class="jw-group-label">در این گفت‌وگو</p>
          <button type="button" class="jw-side-item is-active" data-jw-tab="chat">
            <?= jv_icon('chat') ?><span>گفت‌وگوی جاری</span>
          </button>
          <button type="button" class="jw-side-item" data-jw-tab="history">
            <?= jv_icon('history') ?><span>تاریخچه</span>
            <span class="jw-tag" data-jw="count">۰</span>
          </button>
        </div>

        <div class="jw-group">
          <p class="jw-group-label">دسترسی</p>
          <button type="button" class="jw-side-item" data-jw-tab="exercises">
            <?= jv_icon('book') ?><span>تمرین‌های من</span>
            <span class="jw-tag">با تأیید درمانگر</span>
          </button>
          <button type="button" class="jw-side-item" data-jw-tab="services">
            <?= jv_icon('doc') ?><span>خدمات کلینیک</span>
          </button>
          <button type="button" class="jw-side-item" data-jw-tab="safety">
            <?= jv_icon('shield') ?><span>ایمنی و حریم خصوصی</span>
          </button>
        </div>

        <p class="jw-side-note">
          <b>توجه:</b> این گفت‌وگو روی سرور کلینیک ذخیره نمی‌شود؛ فقط در همین نشست مرورگر می‌ماند.
        </p>
      </div>
    </aside>

    <!-- ناحیهٔ اصلی -->
    <div class="jw-main">

      <header class="jw-top">
        <button type="button" class="jw-top-btn jw-only-mobile" data-jw="menu" aria-label="منو"><?= jv_icon('menu') ?></button>
        <img class="jw-top-avatar" src="<?= htmlspecialchars($jv['base'], ENT_QUOTES, 'UTF-8') ?>/owl-poses/avatar.png" alt="" width="42" height="42">
        <div class="jw-top-text">
          <p class="jw-top-title" id="jw-title">دستیار هوشمند جواد میربلوکی</p>
          <p class="jw-top-sub">
            <span class="jw-status-dot" data-jw="dot" data-state="ready"></span>
            <span data-jw="status">آمادهٔ گفت‌وگو</span>
          </p>
        </div>
        <button type="button" class="jw-top-btn" data-jw="new" title="گفت‌وگوی جدید" aria-label="گفت‌وگوی جدید"><?= jv_icon('refresh') ?></button>
        <button type="button" class="jw-top-btn" data-jw="close" title="بستن" aria-label="بستن"><?= jv_icon('close') ?></button>
      </header>

      <div class="jw-progress" data-jw="progress" aria-hidden="true"></div>

      <div class="jw-scroll" data-jw="scroll" role="log" aria-live="polite" aria-atomic="false"></div>

<?php if ($jv['maint']): ?>

      <div class="jw-maint">
        <h3>دستیار در حال به‌روزرسانی است</h3>
        <p>لطفاً کمی بعد دوباره سر بزنید. کلینیک در این فاصله از راه‌های معمول در دسترس است.</p>
      </div>

<?php else: ?>

      <div class="jw-composer-wrap">
        <form class="jw-composer" data-jw="form" autocomplete="off">
          <textarea data-jw="input" rows="1" maxlength="<?= $jv['maxlen'] ?>"
                    placeholder="سؤالت را بنویس…" aria-label="متن پیام"></textarea>
          <div class="jw-composer-bar">
            <span class="jw-counter" data-jw="counter">۰ / <?= $jv['maxlen'] ?></span>
            <span class="jw-hint">Enter برای ارسال · Shift+Enter خط جدید</span>
            <button type="submit" class="jw-send" data-jw="send" aria-label="ارسال پیام"><?= jv_icon('send') ?></button>
          </div>
        </form>
        <p class="jw-foot">
          <b>پاسخ‌ها با هوش مصنوعی ساخته می‌شوند.</b>
          در وضعیت اورژانسی: اورژانس اجتماعی ۱۲۳ · صدای مشاور ۱۴۸۰
        </p>
      </div>

<?php endif; ?>

    </div>
  </div>
</div>

<script>
window.JAVAD_UI = {
  endpoint: <?= json_encode($jv['base'] . '/../api/chat.php', JSON_UNESCAPED_SLASHES) ?>,
  csrf: <?= json_encode(javad_csrf_token(), JSON_UNESCAPED_SLASHES) ?>,
  base: <?= json_encode($jv['base'] . '/', JSON_UNESCAPED_SLASHES) ?>,
  maxlen: <?= (int)$jv['maxlen'] ?>,
  turncap: <?= (int)$jv['turncap'] ?>,
  maintenance: <?= $jv['maint'] ? 'true' : 'false' ?>
};
</script>
<?php $jvFont = json_encode($jv['base'] . '/owl-poses/avatar.png', JSON_UNESCAPED_SLASHES); ?>
<script>
window.JAVAD_UI.avatar = <?= $jvFont ?>;
window.JAVAD_UI.owl = {
  idle:  <?= json_encode($jv['base'] . '/owl-poses/avatar.png', JSON_UNESCAPED_SLASHES) ?>,
  think: <?= json_encode($jv['base'] . '/owl-poses/agent3-think.png', JSON_UNESCAPED_SLASHES) ?>,
  talk:  <?= json_encode($jv['base'] . '/owl-poses/agent3-talk.png', JSON_UNESCAPED_SLASHES) ?>
};
</script>
<script src="<?= htmlspecialchars($jv['base'], ENT_QUOTES, 'UTF-8') ?>/javad.js" defer></script>
<!-- ═══════════ Javad AI · رابط کاربری — پایان ═══════════ -->
