<?php
/**
 * Javad AI — ساختار رابط کاربری
 * =====================================================================
 * یک پنل، یک فهرست گفت‌وگو، یک کادر نوشتن.
 * بدون سایدبار، بدون داشبورد، بدون منوی اضافه.
 *
 * ⚠️ این فایل فقط ظاهر است. هیچ منطق بالینی، امنیتی یا API در آن نیست.
 *    منطق: api/chat.php → lib/pipeline.php (دست‌نخورده)
 *
 * نصب: require_once '/javad-ai/owl.php';
 */

declare(strict_types=1);

if (!defined('JAVAD_ROOT')) {
    require_once __DIR__ . '/config.php';
}

if (!JAVAD_ENABLED) {
    return;
}

// 🔒 اگر نشستی شروع نشده باشد، توکن CSRF ساخته می‌شود ولی در هیچ
//    نشستی ذخیره نمی‌شود — و بعد endpoint نمی‌تواند آن را تأیید کند.
//    نتیجه: «نشست شما منقضی شده است» برای همهٔ پیام‌ها.
if (session_status() !== PHP_SESSION_ACTIVE) {
    ob_start();
    @session_start();
    ob_end_clean();
}

$jv = [
    'side'   => javad_side(),
    'lift'   => javad_lift_px(),
    'z'      => javad_z_index(),
    'hide'   => javad_suppress_selectors(),
    // 🔒 مسیر دارایی‌ها باید «مطلق از ریشهٔ سایت» باشد، نه نسبی.
    //    اگر نسبی باشد و ماژول در صفحه‌ای با آدرس عمیق بار شود
    //    (مثلاً /blog/post-1 )، مرورگر فایل CSS را از
    //    /blog/post-1/javad-ai/... می‌خواهد و ۴۰۴ می‌گیرد — یعنی
    //    جغد بدون ظاهر و بدون تصویر بالا می‌آید.
    'base'   => javad_asset_base(),
    // 🔒 آدرس endpoint باید از «ریشهٔ سایت» ساخته شود، نه با /../ نسبت به
    //    پوشهٔ assets. با /../ مرورگر ممکن است آن را نرمال نکند و
    //    درخواست به مسیر اشتباه برود.
    'api'    => javad_api_url(),
    'status' => rtrim(dirname(javad_api_url()), '/') . '/status.php',
    'maint'  => JAVAD_ACCESS_MODE === 'maintenance',
    'maxlen' => (int)JAVAD_MAX_INPUT_CHARS,
    'name'   => JAVAD_NAME,
    'intro'  => JAVAD_INTRO,
    'disc'   => JAVAD_DISCLOSURE,
];

$jvIcon = static function (string $d, string $cls = ''): string {
    return '<svg' . ($cls !== '' ? ' class="' . $cls . '"' : '')
        . ' viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"'
        . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
};

$jvBase = htmlspecialchars($jv['base'], ENT_QUOTES, 'UTF-8');
?>
<!-- ═══════════ Javad AI — شروع ═══════════ -->
<link rel="stylesheet" href="<?= $jvBase ?>/javad.css">
<style>
  .jw-root { bottom: <?= 22 + (int)$jv['lift'] ?>px; z-index: <?= (int)$jv['z'] ?>;
             --jw-lift: <?= (int)$jv['lift'] ?>px; }
<?php if ($jv['hide'] !== []): ?>
  <?= implode(",\n  ", array_map(static function ($x) { return htmlspecialchars($x, ENT_QUOTES, 'UTF-8'); }, $jv['hide'])) ?> { display: none !important; }
<?php endif; ?>
</style>

<div class="jw-root" data-javad="1" data-side="<?= $jv['side'] === 'left' ? 'left' : 'right' ?>" dir="rtl" lang="fa">

  <!-- ── دکمهٔ شناور + خوش‌آمد کنار ویجت ─────────────────────────── -->
  <div class="jw-launch">

    <button type="button" class="jw-hail" data-jw="hail" aria-label="شروع گفت‌وگو با دستیار">
      <span class="jw-hail-title">سلام، خوش آمدی!</span>
      <span class="jw-hail-rule" aria-hidden="true"></span>
      <span class="jw-hail-text">درباره روان‌شناسی، خدمات کلینیک و دیدگاه‌های جواد میربلوکی هر سؤالی داری، بپرس</span>
    </button>

    <button type="button" class="jw-launcher" aria-label="<?= htmlspecialchars($jv['intro'], ENT_QUOTES, 'UTF-8') ?>" aria-expanded="false" aria-controls="jw-panel">
      <img class="jw-launcher-owl" src="<?= $jvBase ?>/owl-poses/avatar.png" alt="" width="40" height="40" decoding="async">
      <span class="jw-launcher-dot" data-jw="online" data-state="unknown" aria-hidden="true"></span>
    </button>

  </div>

  <!-- ── پنل گفت‌وگو ───────────────────────────────────────────── -->
  <section class="jw-panel" id="jw-panel" role="dialog" aria-modal="false" aria-labelledby="jw-title">

    <div class="jw-bar" data-jw="bar" aria-hidden="true"></div>

    <header class="jw-head">
      <img class="jw-head-owl" src="<?= $jvBase ?>/owl-poses/agent3.png" alt="" width="40" height="40" decoding="async">
      <div class="jw-head-text">
        <p class="jw-head-title" id="jw-title"><?= htmlspecialchars($jv['name'], ENT_QUOTES, 'UTF-8') ?></p>
        <p class="jw-head-sub">
          <span class="jw-dot" data-jw="dot" data-state="ready" aria-hidden="true"></span>
          <span data-jw="status" aria-live="polite">آمادهٔ گفت‌وگو</span>
        </p>
      </div>
      <button type="button" class="jw-close" data-jw="close" aria-label="بستن گفت‌وگو">
        <?= $jvIcon('<path d="M6 6l12 12M18 6 6 18"/>') ?>
      </button>
    </header>

    <div class="jw-log" data-jw="log" role="log" aria-live="polite" aria-atomic="false"></div>

<?php if ($jv['maint']): ?>

    <div class="jw-maint">
      <div>
        <h3>دستیار در حال به‌روزرسانی است</h3>
        <p>لطفاً کمی بعد دوباره سر بزنید. کلینیک در این فاصله از راه‌های معمول در دسترس است.</p>
      </div>
    </div>

<?php else: ?>

    <div class="jw-compose-wrap">
      <form class="jw-compose" data-jw="form" autocomplete="off">
        <textarea data-jw="input" rows="1" maxlength="<?= (int)$jv['maxlen'] ?>"
                  placeholder="سؤالت را بنویس…" aria-label="متن پیام"></textarea>
        <button type="submit" class="jw-send" data-jw="send" aria-label="ارسال پیام">
          <?= $jvIcon('<path d="M20 4 3 10.5l6 2.5 2.5 6L20 4Z"/><path d="m9 13 4-4"/>') ?>
        </button>
      </form>
      <div class="jw-meta">
        <span class="jw-count" data-jw="count">۰ / <?= (int)$jv['maxlen'] ?></span>
        <span class="jw-keys"><b>Enter</b> ارسال · <b>Shift+Enter</b> خط جدید</span>
      </div>
      <p class="jw-foot">
        <b>پاسخ‌ها با هوش مصنوعی ساخته می‌شوند.</b>
        در وضعیت اورژانسی: ۱۲۳ · ۱۴۸۰
      </p>
    </div>

<?php endif; ?>

  </section>
</div>

<script>
window.JAVAD_UI = {
  endpoint: <?= json_encode($jv['api'], JSON_UNESCAPED_SLASHES) ?>,
  statusEndpoint: <?= json_encode($jv['status'], JSON_UNESCAPED_SLASHES) ?>,
  csrf: <?= json_encode(javad_csrf_token(), JSON_UNESCAPED_SLASHES) ?>,
  base: <?= json_encode($jv['base'] . '/', JSON_UNESCAPED_SLASHES) ?>,
  avatar: <?= json_encode($jv['base'] . '/owl-poses/avatar.png', JSON_UNESCAPED_SLASHES) ?>,
  maxlen: <?= (int)$jv['maxlen'] ?>,
  maintenance: <?= $jv['maint'] ? 'true' : 'false' ?>
};
</script>
<script src="<?= $jvBase ?>/javad.js" defer></script>
<!-- ═══════════ Javad AI — پایان ═══════════ -->
