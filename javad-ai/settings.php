<?php
/**
 * Javad AI — تنظیم اتصال و دسترسی
 * =====================================================================
 * جای اصلی «ویرایش فایل» برای مالک سایت.
 *
 * • با همان کلید صفحهٔ نصب باز می‌شود (data/install.key).
 * • کلید API فقط یک بار نوشته می‌شود؛ بعد از ذخیره هرگز نمایش داده نمی‌شود.
 * • فایل config.local.php با var_export ساخته می‌شود، نه با چسباندن متن خام
 *   (تا هیچ کاراکتری نتواند کد تزریق کند).
 * • تنظیمات دستی قبلی (JAVAD_DIAG_KEY، JAVAD_KNOWLEDGE_FILE) حفظ می‌شوند.
 * • بعد از ذخیره، آزمون اتصال همین‌جا اجرا می‌شود.
 */

declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);

function jsh(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

require_once __DIR__ . '/config.php';

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

// ── دسترسی ────────────────────────────────────────────────────────────
$keyFile = __DIR__ . '/data/install.key';
$key = is_file($keyFile) ? trim((string)@file_get_contents($keyFile)) : '';
$given = '';
if (isset($_POST['k']) && is_string($_POST['k'])) { $given = $_POST['k']; }
elseif (isset($_GET['k']) && is_string($_GET['k'])) { $given = $_GET['k']; }

$unlocked = $key !== '' && $given !== '' && hash_equals($key, $given);

if (!$unlocked) {
    http_response_code(403);
    echo '<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><title>تنظیمات</title>'
       . '<body style="font-family:Tahoma;padding:40px;text-align:center;line-height:2;background:#f7f5f1">'
       . '<h2>دسترسی مجاز نیست</h2>'
       . '<p>این صفحه فقط با آدرس مخصوص شما باز می‌شود — همان آدرسی که صفحهٔ نصب داد.</p>'
       . '</body></html>';
    exit;
}

// ── مدیریت تنظیمات ────────────────────────────────────────────────────
/** @var array<int,string> */
$errors = [];
$saved = false;

/** پاک کردن بلوک مدیریت‌شده از متن موجود. */
function jset_strip_block(string $raw): string
{
    $begin = '/* >>> javad-settings:managed >>> */';
    $end = '/* <<< javad-settings:managed <<< */';
    $b = strpos($raw, $begin);
    if ($b === false) { return rtrim($raw); }
    $e = strpos($raw, $end, $b);
    if ($e === false) { return rtrim(substr($raw, 0, $b)); }
    return rtrim(substr($raw, 0, $b) . substr($raw, $e + strlen($end)));
}

/** آیا مقدار فقط شامل کاراکترهای مجاز است؟ */
function jset_ok_key(string $v): bool
{
    if ($v === '') { return true; }
    if (strlen($v) > 300) { return false; }
    // کلید API: حروف، رقم و چند نشانهٔ رایج. هیچ فاصله یا کوتیشن.
    return (bool)preg_match('/^[A-Za-z0-9_\-\.:\/+=]{8,300}$/', $v);
}

function jset_ok_model(string $v): bool
{
    if ($v === '') { return true; }
    if (strlen($v) > 120) { return false; }
    return (bool)preg_match('/^[A-Za-z0-9_\-\.:\/@]{1,120}$/', $v);
}

function jset_ok_baseurl(string $v): bool
{
    if ($v === '') { return true; }
    $p = parse_url($v);
    if (!is_array($p) || ($p['scheme'] ?? '') !== 'https' || empty($p['host'])) { return false; }
    return true;
}

$cfgPath = __DIR__ . '/config.local.php';
$current = is_file($cfgPath) ? (string)@file_get_contents($cfgPath) : "<?php\n";
$llmNow = llm_config();
$provNow = (string)($llmNow['provider'] ?? 'offline');
$keySetNow = trim((string)($llmNow['providers'][$provNow]['api_key'] ?? '')) !== '';
$modelNow = (string)($llmNow['providers']['openai_compatible']['model'] ?? '');
$baseNow  = (string)($llmNow['providers']['openai_compatible']['base_url'] ?? '');
$modeNow  = defined('JAVAD_ACCESS_MODE') ? (string)JAVAD_ACCESS_MODE : 'internal';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save') {
    $inProvider = (string)($_POST['provider'] ?? 'openai_compatible');
    $inBase     = trim((string)($_POST['base_url'] ?? ''));
    $inModel    = trim((string)($_POST['model'] ?? ''));
    $inKey      = trim((string)($_POST['api_key'] ?? ''));
    $inMode     = (string)($_POST['access_mode'] ?? 'internal');
    $clearKey   = isset($_POST['clear_key']) && $_POST['clear_key'] === '1';

    if (!in_array($inProvider, ['openai_compatible', 'chabokan', 'gemini'], true)) {
        $errors[] = 'سرویس انتخاب‌شده معتبر نیست.';
    }
    if (!jset_ok_baseurl($inBase)) {
        $errors[] = 'آدرس سرویس باید با https:// شروع شود و دامنه داشته باشد.';
    }
    if (!jset_ok_model($inModel)) {
        $errors[] = 'نام مدل فقط می‌تواند شامل حروف انگلیسی، رقم و . _ - : / @ باشد.';
    }
    if (!jset_ok_key($inKey)) {
        $errors[] = 'کلید API شکل معتبری ندارد (حداقل ۸ کاراکتر، بدون فاصله و بدون کوتیشن).';
    }
    if (!in_array($inMode, ['public', 'internal'], true)) {
        $errors[] = 'حالت دسترسی معتبر نیست.';
    }
    if ($clearKey && $inKey !== '') {
        $errors[] = 'هم «پاک کردن کلید» و هم «کلید جدید» انتخاب شده — یکی را بردارید.';
    }

    if ($errors === []) {
        // اگر کلید جدید خالی است، کلید فعلی حفظ می‌شود
        $keyToWrite = $inKey;
        if ($keyToWrite === '' && !$clearKey && $keySetNow) {
            $keyToWrite = trim((string)$llmNow['providers'][$provNow]['api_key']);
        }

        $body = jset_strip_block($current);
        if (!str_starts_with(ltrim($body), '<?php')) {
            $body = "<?php\n" . $body;
        }

        $managed = "\n\n/* >>> javad-settings:managed >>> */\n";
        $managed .= "// این بخش توسط صفحهٔ تنظیمات نوشته شده — دستی تغییرش ندهید.\n";
        $managed .= "define('JAVAD_ACCESS_MODE', " . var_export($inMode, true) . ");\n";
        $managed .= "define('JOMA_LLM_PROVIDER', " . var_export($inProvider, true) . ");\n";
        if ($inBase !== '') {
            $managed .= "define('JOMA_AI_BASE_URL', " . var_export($inBase, true) . ");\n";
        }
        if ($inModel !== '') {
            $managed .= "define('JOMA_AI_MODEL', " . var_export($inModel, true) . ");\n";
        }
        if ($keyToWrite !== '') {
            $managed .= "define('JOMA_AI_API_KEY', " . var_export($keyToWrite, true) . ");\n";
        }
        $managed .= "/* <<< javad-settings:managed <<< */\n";

        $out = rtrim($body) . $managed;
        $tmp = $cfgPath . '.tmp' . bin2hex(random_bytes(4));

        $ok = @file_put_contents($tmp, $out, LOCK_EX) !== false;
        if ($ok) {
            @chmod($tmp, 0600);
            $ok = @rename($tmp, $cfgPath);
        }
        if (!$ok) {
            @unlink($tmp);
            $errors[] = 'نوشتن فایل ممکن نشد. مجوز پوشهٔ javad-ai را بررسی کنید (۷۵۵).';
        } else {
            $saved = true;
            // بارگذاری دوباره برای نمایش وضعیت تازه
            header('Location: settings.php?k=' . rawurlencode($key) . '&saved=1');
            exit;
        }
    }
}

if (isset($_GET['saved'])) { $saved = true; }

// ── آزمون اتصال ───────────────────────────────────────────────────────
$test = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'test') {
    $test = javad_provider_test_run();
}

$llmNow = llm_config();
$provNow = (string)($llmNow['provider'] ?? 'offline');
$keySetNow = trim((string)($llmNow['providers'][$provNow]['api_key'] ?? '')) !== '';
$modelNow = (string)($llmNow['providers'][$provNow]['model'] ?? '');
$baseNow  = (string)($llmNow['providers'][$provNow]['base_url'] ?? '');
$modeNow  = defined('JAVAD_ACCESS_MODE') ? (string)JAVAD_ACCESS_MODE : 'internal';
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>تنظیمات دستیار</title>
<style>
  *{box-sizing:border-box}
  body{margin:0;background:#f7f5f1;color:#0e2233;font-family:Vazirmatn,Tahoma,sans-serif;
       line-height:1.95;font-size:15px}
  .w{max-width:760px;margin:0 auto;padding:26px 18px 70px}
  h1{font-size:21px;margin:0 0 4px}
  .sub{color:#5f6b77;font-size:13.5px;margin:0 0 22px}
  .card{background:#fff;border:1px solid #e7e2d9;border-radius:14px;padding:20px 22px;margin-bottom:14px;
        box-shadow:0 1px 3px rgba(14,34,51,.04)}
  .card h2{font-size:15px;margin:0 0 14px;font-weight:700}
  label{display:block;font-size:13px;font-weight:600;margin:0 0 5px;color:#41505e}
  input[type=text],input[type=password],select{width:100%;padding:9px 12px;border:1px solid #d7dde3;
        border-radius:8px;font-size:13.5px;font-family:inherit;background:#fdfefe;color:#0e2233}
  input:focus,select:focus{outline:2px solid #cbb27a;outline-offset:0;border-color:#cbb27a}
  .hint{font-size:12px;color:#6b7885;margin:5px 0 14px}
  .ltr{direction:ltr;text-align:left}
  .badge{display:inline-block;font-size:11.5px;font-weight:700;padding:2px 9px;border-radius:20px;
         vertical-align:middle}
  .badge.ok{background:#e6f4f0;color:#0f766e}
  .badge.no{background:#fbeae5;color:#9c4a33}
  .radio{display:flex;gap:10px;align-items:flex-start;padding:11px 13px;border:1px solid #e7e2d9;
         border-radius:9px;margin-bottom:9px;cursor:pointer;font-weight:400}
  .radio:hover{background:#fbfaf7}
  .radio input{margin-top:5px}
  .radio b{display:block;font-size:13.5px;font-weight:700}
  .radio span{font-size:12.5px;color:#5f6b77}
  button{background:#0e2233;color:#fff;border:0;border-radius:9px;padding:11px 24px;
         font-size:14px;font-weight:600;cursor:pointer;font-family:inherit}
  button:hover{background:#17364f}
  button.ghost{background:#fff;color:#0e2233;border:1px solid #d7dde3}
  button.ghost:hover{background:#f6f8fa}
  .msg{border-radius:10px;padding:12px 15px;font-size:13.5px;margin-bottom:16px}
  .msg.ok{background:#f1f8f5;border:1px solid #cfe6dc;color:#0f766e}
  .msg.err{background:#fdf3f0;border:1px solid #eccfc6;color:#9c4a33}
  .msg.warn{background:#fdf9ef;border:1px solid #ecdfbd;color:#8a6a2f}
  .note{font-size:12px;color:#6b7885;margin-top:16px;padding-top:14px;border-top:1px solid #e7e2d9}
  .row{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-top:8px}
</style>
</head>
<body>
<div class="w">
<h1>تنظیمات دستیار</h1>
<p class="sub">همهٔ این کارها بدون ویرایش فایل انجام می‌شود.</p>

<?php if ($saved): ?>
  <div class="msg ok">✅ ذخیره شد. تنظیمات تازه فعال است.</div>
<?php endif; ?>

<?php foreach ($errors as $e): ?>
  <div class="msg err"><?= jsh($e) ?></div>
<?php endforeach; ?>

<?php if ($test !== null): ?>
  <div class="msg <?= $test['live'] ? 'ok' : 'warn' ?>">
    <b><?= $test['live'] ? '✅ اتصال واقعی برقرار شد' : '⚠️ اتصال برقرار نشد' ?></b><br>
    <?= jsh((string)$test['note']) ?>
    <?php if (!empty($test['latency_ms'])): ?>
      <br><span style="font-size:12px">زمان پاسخ: <?= (int)$test['latency_ms'] ?> میلی‌ثانیه</span>
    <?php endif; ?>
    <?php if (!empty($test['model'])): ?>
      <br><span style="font-size:12px">مدل: <code class="ltr"><?= jsh((string)$test['model']) ?></code></span>
    <?php endif; ?>
    <?php if (!empty($test['reply_preview'])): ?>
      <br><span style="font-size:12px">پاسخ: «<?= jsh((string)$test['reply_preview']) ?>»</span>
    <?php endif; ?>
  </div>
<?php endif; ?>

<div class="card">
  <h2>وضعیت فعلی</h2>
  <p style="margin:0;font-size:13.5px">
    سرویس: <b><?= jsh($provNow === 'offline' ? 'وصل نشده' : $provNow) ?></b>
    &nbsp;·&nbsp; مدل: <b class="ltr"><?= jsh($modelNow !== '' ? $modelNow : '—') ?></b>
    &nbsp;·&nbsp; کلید:
    <?= $keySetNow ? '<span class="badge ok">گذاشته شده</span>' : '<span class="badge no">گذاشته نشده</span>' ?>
    <br>
    دسترسی مراجعین:
    <b><?= $modeNow === 'public' ? 'همهٔ مراجعین' : 'فقط افراد واردشده' ?></b>
  </p>
  <div class="row">
    <form method="post" style="margin:0">
      <input type="hidden" name="k" value="<?= jsh($key) ?>">
      <input type="hidden" name="action" value="test">
      <button type="submit" class="ghost">آزمون اتصال</button>
    </form>
  </div>
</div>

<form method="post">
<input type="hidden" name="k" value="<?= jsh($key) ?>">
<input type="hidden" name="action" value="save">

<div class="card">
  <h2>۱. سرویس هوش مصنوعی</h2>

  <label for="provider">کدام سرویس؟</label>
  <select name="provider" id="provider">
    <option value="chabokan" <?= $provNow === 'chabokan' ? 'selected' : '' ?>>چابکان</option>
    <option value="openai_compatible" <?= $provNow === 'openai_compatible' ? 'selected' : '' ?>>سازگار با OpenAI (OpenAI، OpenRouter، …)</option>
    <option value="gemini" <?= $provNow === 'gemini' ? 'selected' : '' ?>>Google Gemini</option>
  </select>
  <p class="hint">اگر از چابکان استفاده می‌کنید، همین را انتخاب کنید.</p>

  <label for="base_url">آدرس سرویس</label>
  <input type="text" name="base_url" id="base_url" class="ltr"
         value="<?= jsh($baseNow !== '' ? $baseNow : 'https://ai.chabokan.net/v1') ?>"
         placeholder="https://ai.chabokan.net/v1">
  <p class="hint">باید با <code>https://</code> شروع شود. برای چابکان همین مقدار درست است.</p>

  <label for="model">نام مدل</label>
  <input type="text" name="model" id="model" class="ltr"
         value="<?= jsh($modelNow !== '' ? $modelNow : 'openai/gpt-4o-mini') ?>"
         placeholder="openai/gpt-4o-mini">
  <p class="hint">نام دقیق مدل را از پنل سرویس کپی کنید.</p>

  <label for="api_key">کلید API</label>
  <input type="password" name="api_key" id="api_key" class="ltr" autocomplete="new-password"
         placeholder="<?= $keySetNow ? '•••••••• (گذاشته شده — برای تغییر، کلید تازه بچسبانید)' : 'کلید را اینجا بچسبانید' ?>">
  <p class="hint">
    ⚠️ این کلید فقط یک بار نوشته می‌شود و بعد از ذخیره <b>هرگز نمایش داده نمی‌شود</b>.
    در چت نفرستید. اگر خالی بگذارید، کلید فعلی حفظ می‌شود.
  </p>
  <?php if ($keySetNow): ?>
    <label style="font-weight:400;font-size:12.5px;color:#9c4a33">
      <input type="checkbox" name="clear_key" value="1"> کلید فعلی را پاک کن
    </label>
  <?php endif; ?>
</div>

<div class="card">
  <h2>۲. دسترسی مراجعین</h2>

  <label class="radio">
    <input type="radio" name="access_mode" value="public" <?= $modeNow === 'public' ? 'checked' : '' ?>>
    <span><b>همهٔ مراجعین، بدون ورود</b>
      <span>هر کسی که سایت را باز کند می‌تواند سؤال بپرسد. برای دستیار کلینیک معمول است.</span></span>
  </label>

  <label class="radio">
    <input type="radio" name="access_mode" value="internal" <?= $modeNow === 'internal' ? 'checked' : '' ?>>
    <span><b>فقط افراد واردشده</b>
      <span>اگر سیستم ورود روی این سایت نصب نیست، عملاً هیچ‌کس نمی‌تواند استفاده کند.</span></span>
  </label>

  <p class="hint" style="margin-top:12px">
    در هر دو حالت، محدودیت نرخ و مسیر بحران و پالایش خروجی فعال می‌مانند.
    دستیار هرگز جای دکتر را نمی‌گیرد و این را در هر گفت‌وگو می‌گوید.
  </p>
</div>

<div class="row">
  <button type="submit">ذخیرهٔ تنظیمات</button>
  <a href="install.php?k=<?= jsh(rawurlencode($key)) ?>"
     style="font-size:13px;color:#41505e">برگشت به صفحهٔ بررسی</a>
  <a href="knowledge-editor.php?k=<?= jsh(rawurlencode($key)) ?>"
     style="font-size:13px;color:#41505e">ویرایش بانک دانش →</a>
</div>
</form>

<p class="note">
  این صفحه کلید را ذخیره می‌کند ولی هرگز آن را برنمی‌گرداند و چاپ نمی‌کند.
  فایل تنظیمات با مجوز ۰۶۰۰ نوشته می‌شود و در <code>.htaccess</code> از دسترسی
  HTTP مسدود است.
</p>
</div>
</body>
</html>
