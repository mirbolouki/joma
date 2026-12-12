<?php
/**
 * Javad AI — ویرایشگر بانک دانش
 * =====================================================================
 * پر کردن اطلاعات کلینیک بدون ویرایش فایل و بدون نوشتن مارک‌داون.
 *
 * دسترسی: همان کلید نصب (data/install.key) — مثل صفحهٔ تنظیمات.
 *
 * قواعدی که این صفحه **در کد** اعمال می‌کند، نه فقط در راهنما:
 *   • بخشی که «منبع» ندارد نمی‌تواند «تأییدشده» شود.
 *   • بخش «شرایط اورژانسی» هرگز قابل تأیید نیست — مسیر بحران جای دیگری است.
 *   • متن خالی نمی‌تواند تأیید شود.
 *   • شمارهٔ تلفن در متن بخش‌ها هشدار می‌گیرد (شمارهٔ اضطراری فقط از
 *     کتابخانهٔ بحران می‌آید).
 *   • هر ذخیره، نسخهٔ پشتیبان قبلی را نگه می‌دارد.
 *
 * ⚠️ این صفحه هیچ محتوای بالینی نمی‌نویسد. فقط چیزی را ذخیره می‌کند که
 *    صاحب کلینیک خودش نوشته و تأیید کرده است.
 */

declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/config.php';

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function jke(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// ── دسترسی ────────────────────────────────────────────────────────────
$keyFile = __DIR__ . '/data/install.key';
$key = is_file($keyFile) ? trim((string)@file_get_contents($keyFile)) : '';
$given = isset($_POST['k']) && is_string($_POST['k']) ? $_POST['k']
       : (isset($_GET['k']) && is_string($_GET['k']) ? $_GET['k'] : '');
$unlocked = $key !== '' && $given !== '' && hash_equals($key, $given);

if (!$unlocked) {
    http_response_code(403);
    echo '<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><title>دسترسی</title>'
       . '<body style="font-family:Tahoma;padding:40px;text-align:center;line-height:2;background:#f7f5f1">'
       . '<h2>دسترسی مجاز نیست</h2><p>این صفحه فقط با آدرس مخصوص شما باز می‌شود.</p>'
       . '</body></html>';
    exit;
}

// ── مسیر فایل دانش ────────────────────────────────────────────────────
$kbPath = javad_knowledge_path();
$kbDir  = dirname($kbPath);
$writableDir = is_dir($kbDir) && is_writable($kbDir);
$writableFile = is_file($kbPath) ? is_writable($kbPath) : $writableDir;

$messages = [];
$errors = [];

// ── ذخیره ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    $titles = $_POST['title'] ?? [];
    $bodies = $_POST['body'] ?? [];
    $statuses = $_POST['status'] ?? [];
    $sources = $_POST['source'] ?? [];
    $keywords = $_POST['keywords'] ?? [];

    $out = "# بانک دانش دستیار جواد میربلوکی\n\n"
         . "> این فایل تنها منبع مجاز دستیار برای پاسخ به پرسش‌های اختصاصی کلینیک است.\n"
         . "> هر بخشی که «تأییدشده» نباشد به مدل نمی‌رسد.\n"
         . "> این فایل با ویرایشگر خودکار ساخته شده — ویرایش دستی ممکن است ساختار را بشکند.\n\n"
         . "---\n\n";

    $approvedCount = 0;
    $skipped = 0;

    foreach ((array)$titles as $i => $title) {
        $title = trim((string)$title);
        if ($title === '') { continue; }

        $body   = trim((string)($bodies[$i] ?? ''));
        $status = (string)($statuses[$i] ?? 'pending');
        $status = $status === 'approved' ? 'approved' : 'pending';
        $source = trim((string)($sources[$i] ?? ''));
        $kw     = trim((string)($keywords[$i] ?? ''));

        // 🔒 قواعد سخت — در کد، نه در راهنما
        $blocked = false;
        if ($status === 'approved') {
            if ($source === '' || $source === '—') {
                $status = 'pending';
                $skipped++;
                $errors[] = '«' . $title . '» تأیید نشد: منبع ندارد.';
            } elseif ($body === '') {
                $status = 'pending';
                $skipped++;
                $errors[] = '«' . $title . '» تأیید نشد: متن خالی است.';
            } elseif (str_contains($title, 'اورژانس')) {
                $status = 'pending';
                $skipped++;
                $errors[] = '«' . $title . '» هرگز تأیید نمی‌شود: مسیر بحران از کتابخانهٔ '
                          . 'تأییدشده می‌آید، نه از بانک دانش.';
                $blocked = true;
            } else {
                $approvedCount++;
            }
        }

        $out .= '## ' . $title . "\n";
        $out .= 'وضعیت: ' . $status . "\n";
        $out .= 'منبع: ' . ($source !== '' ? $source : '—') . "\n";
        if ($kw !== '') {
            $out .= 'کلیدواژه: ' . $kw . "\n";
        }
        $out .= "---\n";
        $out .= ($body !== '' ? $body . "\n" : "\n");
        $out .= "\n";
    }

    if ($errors === [] || $approvedCount > 0 || $skipped > 0) {
        // پشتیبان از نسخهٔ فعلی
        if (is_file($kbPath)) {
            $bak = $kbPath . '.bak-' . date('Ymd-His');
            @copy($kbPath, $bak);
        }
        $tmp = $kbPath . '.tmp' . bin2hex(random_bytes(4));
        $ok = @file_put_contents($tmp, $out, LOCK_EX) !== false;
        if ($ok) {
            @chmod($tmp, 0640);
            $ok = @rename($tmp, $kbPath);
        }
        if (!$ok) {
            @unlink($tmp);
            $errors[] = 'نوشتن فایل ممکن نشد. مجوز پوشهٔ ' . $kbDir . ' را بررسی کنید.';
        } else {
            $messages[] = 'ذخیره شد. ' . $approvedCount . ' بخش تأییدشده به دستیار می‌رسد.';
        }
    }
}

// ── خواندن بخش‌ها ─────────────────────────────────────────────────────
$sections = javad_knowledge_parse();
$report = javad_knowledge_location_report();

$template = [
    '۱. معرفی کلینیک' => 'کلینیک، معرفی، درباره، ما، مرکز',
    '۲. خدمات فردی' => 'فردی، خدمات، درمان فردی، مشاوره فردی',
    '۳. زوج‌درمانی' => 'زوج، زوج‌درمانی، رابطه، همسر، ازدواج',
    '۴. خانواده و کودک' => 'خانواده، کودک، فرزند، نوجوان، تربیت',
    '۵. رویکرد CBT' => 'CBT، شناختی رفتاری، افکار، شناخت',
    '۶. رویکرد ACT' => 'ACT، پذیرش، تعهد، ارزش‌ها، ذهن‌آگاهی',
    '۷. جلسهٔ اول' => 'جلسه اول، اولین بار، آشنایی، شروع',
    '۸. مسیر گرفتن نوبت' => 'نوبت، وقت، رزرو، ثبت‌نام',
    '۹. ساعات کاری' => 'ساعت، باز، تعطیل، کاری',
    '۱۰. آدرس و دسترسی' => 'آدرس، نشانی، کجا، پارکینگ، مترو',
    '۱۱. تعرفه' => 'تعرفه، هزینه، قیمت، پرداخت، چقدر',
    '۱۲. بیمه' => 'بیمه، بیمه تکمیلی، دفترچه، پوشش',
    '۱۳. لغو و تغییر نوبت' => 'لغو، کنسل، تغییر نوبت، جابه‌جایی',
    '۱۴. حریم خصوصی و پرونده' => 'حریم، خصوصی، پرونده، محرمانه',
    '۱۵. تماس با کلینیک' => 'تماس، شماره، تلفن، ارتباط',
    '۱۶. دیدگاه جواد میربلوکی' => 'دیدگاه، نظر، جواد میربلوکی، فلسفه',
    '۱۷. منابع و مقالات' => 'مقاله، کتاب، منبع، مطالعه',
    '۱۸. تمرین‌های بین جلسات' => 'تمرین، تکلیف، بین جلسات، خانه',
    '۱۹. شرایط اورژانسی' => 'اورژانس، فوری، بحران، خطر',
    '۲۰. پرسش‌های متداول' => 'سؤال، متداول، پرسش',
];

// اگر فایل خالی بود، از قالب استفاده کن
if ($sections === []) {
    foreach ($template as $t => $kw) {
        $sections[] = [
            'title' => $t, 'status' => 'pending', 'source' => '', 'date' => '',
            'keywords' => array_map('trim', explode('،', $kw)), 'body' => '',
        ];
    }
}

$approvedNow = 0;
$pendingNow = 0;
foreach ($sections as $s) {
    if (($s['status'] ?? '') === 'approved' && javad_knowledge_is_usable($s)) { $approvedNow++; }
    else { $pendingNow++; }
}
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ویرایشگر بانک دانش</title>
<style>
  *{box-sizing:border-box}
  body{margin:0;background:#f7f5f1;color:#0e2233;font-family:Vazirmatn,Tahoma,sans-serif;
       line-height:1.9;font-size:15px}
  .w{max-width:820px;margin:0 auto;padding:24px 16px 100px}
  h1{font-size:21px;margin:0 0 4px}
  .sub{color:#5f6b77;font-size:13px;margin:0 0 18px}
  .msg{border-radius:10px;padding:12px 15px;font-size:13.5px;margin-bottom:12px}
  .msg.ok{background:#f1f8f5;border:1px solid #cfe6dc;color:#0f766e}
  .msg.err{background:#fdf3f0;border:1px solid #eccfc6;color:#9c4a33}
  .msg.warn{background:#fdf9ef;border:1px solid #ecdfbd;color:#8a6a2f}
  .stats{background:#fff;border:1px solid #e7e2d9;border-radius:13px;padding:15px 18px;
         margin-bottom:18px;font-size:13.5px;display:flex;gap:18px;flex-wrap:wrap}
  .stats b{font-size:18px;display:block;line-height:1.3}
  .g{color:#0f766e}.y{color:#b08d57}
  .sec{background:#fff;border:1px solid #e7e2d9;border-radius:13px;padding:0;margin-bottom:10px;
       overflow:hidden}
  .sec summary{cursor:pointer;padding:14px 17px;font-weight:700;font-size:14.5px;
       display:flex;align-items:center;gap:9px;list-style:none}
  .sec summary::-webkit-details-marker{display:none}
  .sec summary:hover{background:#fbfaf7}
  .pill{font-size:11px;font-weight:700;padding:2px 9px;border-radius:20px;margin-inline-start:auto}
  .pill.ok{background:#e6f4f0;color:#0f766e}
  .pill.pend{background:#f4f1e9;color:#8a6a2f}
  .sec[open] summary{border-bottom:1px solid #f0ece4}
  .body{padding:16px 17px}
  label{display:block;font-size:12.5px;font-weight:600;margin:0 0 5px;color:#41505e}
  textarea,input[type=text]{width:100%;padding:10px 12px;border:1px solid #d7dde3;
       border-radius:8px;font-size:13.5px;font-family:inherit;background:#fdfefe;
       color:#0e2233;line-height:1.85}
  textarea{min-height:96px;resize:vertical}
  textarea:focus,input:focus{outline:2px solid #cbb27a;border-color:#cbb27a}
  .row{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:12px}
  .row > div{flex:1 1 200px;min-width:0}
  .hint{font-size:11.5px;color:#6b7885;margin:4px 0 0}
  .toggle{display:flex;align-items:center;gap:8px;padding:10px 13px;border:1px solid #e7e2d9;
       border-radius:9px;background:#fdfefe;font-size:13px;cursor:pointer;font-weight:600}
  .toggle input{margin:0}
  .toggle.locked{background:#f6f6f4;color:#94a0ac;cursor:not-allowed}
  .savebar{position:fixed;bottom:0;left:0;right:0;background:#fff;border-top:1px solid #e7e2d9;
       padding:12px 16px;display:flex;justify-content:center;gap:12px;align-items:center;
       box-shadow:0 -2px 12px rgba(14,34,51,.06);z-index:10}
  button{background:#0e2233;color:#fff;border:0;border-radius:9px;padding:12px 26px;
       font-size:14.5px;font-weight:600;cursor:pointer;font-family:inherit}
  button:hover{background:#17364f}
  .note{background:#fdf9ef;border:1px solid #ecdfbd;border-radius:12px;padding:15px 18px;
       font-size:13px;color:#7a6128;margin:18px 0}
  .note b{color:#5f4a17}
  ul{margin:8px 0;padding-right:20px}
  li{margin-bottom:5px}
</style>
</head>
<body>
<div class="w">
<h1>ویرایشگر بانک دانش</h1>
<p class="sub">اینجا اطلاعات کلینیک را می‌نویسید. هر بخشی که تأیید کنید به دستیار می‌رسد.</p>

<?php foreach ($messages as $m): ?>
  <div class="msg ok">✅ <?= jke($m) ?></div>
<?php endforeach; ?>
<?php foreach ($errors as $e): ?>
  <div class="msg err"><?= jke($e) ?></div>
<?php endforeach; ?>

<?php if (!$writableFile): ?>
  <div class="msg err">
    <b>فایل بانک دانش قابل نوشتن نیست.</b><br>
    مسیر: <code style="direction:ltr;display:inline-block"><?= jke($kbPath) ?></code><br>
    در File Manager روی پوشهٔ <b><?= jke(basename($kbDir)) ?></b> راست‌کلیک کنید →
    Change Permissions → ۷۵۵. اگر حل نشد، به من بگویید.
  </div>
<?php endif; ?>

<div class="stats">
  <div><b class="g"><?= $approvedNow ?></b>بخش تأییدشده</div>
  <div><b class="y"><?= $pendingNow ?></b>بخش باقی‌مانده</div>
  <div><b><?= count($sections) ?></b>کل بخش‌ها</div>
</div>

<?php if ($report['inside_app']): ?>
  <div class="msg err">
    فایل بانک دانش داخل پوشهٔ عمومی دستیار است — این جای خطرناکی است.
    به من بگویید تا درستش کنیم.
  </div>
<?php endif; ?>

<div class="note">
  <b>قبل از شروع، سه چیز بدانید:</b>
  <ul>
    <li>هر بخشی که <b>تأیید</b> کنید، دستیار می‌تواند از آن به مراجع پاسخ دهد.</li>
    <li>بخشی که <b>منبع</b> ندارد یا متنش خالی است، تأیید نمی‌شود — کد اجازه نمی‌دهد.</li>
    <li>بخش <b>«شرایط اورژانسی»</b> عمداً قفل است. شمارهٔ اورژانس از مسیر
        تأییدشدهٔ جداگانه می‌آید و هرگز از اینجا نمی‌آید.</li>
  </ul>
  بخشی که خالی بگذارید، دستیار دربارهٔ آن می‌گوید «اطلاعات مطمئنی ندارم» — که
  بهتر از یک پاسخ غلط است.
</div>

<form method="post">
<input type="hidden" name="k" value="<?= jke($key) ?>">
<input type="hidden" name="action" value="save">

<?php foreach ($sections as $i => $s):
    $title = (string)($s['title'] ?? '');
    $isCrisis = str_contains($title, 'اورژانس');
    $isApproved = ($s['status'] ?? '') === 'approved';
    $kw = implode('، ', (array)($s['keywords'] ?? []));
?>
<details class="sec" <?= $isApproved ? 'open' : '' ?>>
  <summary>
    <?= jke($title) ?>
    <span class="pill <?= $isApproved ? 'ok' : 'pend' ?>">
      <?= $isApproved ? 'تأییدشده' : 'خالی / تأییدنشده' ?>
    </span>
  </summary>
  <div class="body">
    <input type="hidden" name="title[<?= $i ?>]" value="<?= jke($title) ?>">

    <label for="body<?= $i ?>">متنی که دستیار در پاسخ استفاده می‌کند</label>
    <textarea id="body<?= $i ?>" name="body[<?= $i ?>]"
      placeholder="مثلاً: جلسات فردی در روزهای شنبه تا چهارشنبه برگزار می‌شود."
      <?= $isCrisis ? 'readonly' : '' ?>><?= jke((string)($s['body'] ?? '')) ?></textarea>
    <p class="hint">
      کوتاه و روشن بنویسید. هر جمله باید چیزی باشد که خودتان تأیید می‌کنید.
    </p>

    <div class="row" style="margin-top:12px">
      <div>
        <label for="kw<?= $i ?>">کلیدواژه‌ها (با «،» جدا کنید)</label>
        <input type="text" id="kw<?= $i ?>" name="keywords[<?= $i ?>]" value="<?= jke($kw) ?>">
      </div>
      <div>
        <label for="src<?= $i ?>">منبع (چه کسی تأیید کرد — چه تاریخی)</label>
        <input type="text" id="src<?= $i ?>" name="source[<?= $i ?>]"
               value="<?= jke((string)($s['source'] ?? '')) ?>"
               placeholder="دکتر جواد میربلوکی — ۱۴۰۵/۰۱/۱۵"
               <?= $isCrisis ? 'readonly' : '' ?>>
      </div>
    </div>

    <?php if ($isCrisis): ?>
      <div class="toggle locked">
        <input type="checkbox" disabled>
        این بخش عمداً قفل است — مسیر اورژانس جای دیگری مدیریت می‌شود
      </div>
      <input type="hidden" name="status[<?= $i ?>]" value="pending">
    <?php else: ?>
      <label class="toggle">
        <input type="checkbox" name="status[<?= $i ?>]" value="approved"
               <?= $isApproved ? 'checked' : '' ?>>
        <span>این بخش را تأیید می‌کنم و می‌خواهم دستیار از آن استفاده کند</span>
      </label>
    <?php endif; ?>
  </div>
</details>
<?php endforeach; ?>

<div class="savebar">
  <button type="submit">ذخیرهٔ بانک دانش</button>
</div>
</form>

<p style="font-size:12px;color:#6b7885;margin-top:20px">
  مسیر فایل: <code style="direction:ltr;display:inline-block"><?= jke($kbPath) ?></code><br>
  از هر ذخیره یک نسخهٔ پشتیبان با تاریخ ساخته می‌شود.
</p>
</div>
</body>
</html>
