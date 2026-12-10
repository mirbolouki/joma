<?php
/**
 * دانلود خروجی‌ها — Markdown، SVG و نسخه چاپی کتاب برند
 * نمونه: index.php?p=export&kind=brandbook&id=brand-joma
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/helpers.php';
require_once __DIR__ . '/lib/store.php';
require_once __DIR__ . '/lib/auth.php';

auth_boot();
if (!auth_installed() || !auth_logged_in()) {
    redirect('index.php', ['p' => 'login']);
}

$kind = q('kind');
$id = safe_id(q('id'));
if ($id === '') {
    http_response_code(400);
    stop('شناسه نامعتبر است.');
}

/** دانلود امن با نام فایل تمیز */
if (!function_exists('send_download')) {
    function send_download(string $filename, string $content, string $mime = 'text/plain; charset=UTF-8'): void
{
    if (test_mode() && isset($GLOBALS['__download_done'])) {
        stop('download-repeat');
    }
    $GLOBALS['__download_done'] = true;
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '-', $filename) ?: 'joma-export';
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($content));
        header('X-Content-Type-Options: nosniff');
        echo $content;
        stop();
    }
}

if ($kind === 'image') {
    $img = store_get('images', $id);
    $file = JOMA_DATA . '/' . (string)($img['file'] ?? '');
    if (!is_file($file)) {
        http_response_code(404);
        stop('فایل پیدا نشد.');
    }
    send_download($id . '.svg', (string)file_get_contents($file), 'image/svg+xml; charset=UTF-8');
}

if ($kind === 'content') {
    $row = store_get('content', $id);
    if (!$row) {
        http_response_code(404);
        stop('یافت نشد.');
    }
    $md = '# ' . ($row['title'] ?? '') . "\n\n"
        . 'برند: ' . ($row['brand_name'] ?? '') . "\n"
        . 'کانال: ' . ($row['channel'] ?? '') . "\n"
        . 'هدف: ' . ($row['goal'] ?? '') . "\n"
        . 'تاریخ: ' . ($row['_created_at'] ?? '') . "\n\n---\n\n"
        . ($row['text'] ?? '') . "\n";
    send_download($id . '.md', $md, 'text/markdown; charset=UTF-8');
}

if ($kind === 'campaign') {
    $row = store_get('campaigns', $id);
    if (!$row) {
        http_response_code(404);
        stop('یافت نشد.');
    }
    $md = '# ' . ($row['title'] ?? '') . "\n\n" . ($row['text'] ?? '') . "\n";
    send_download($id . '.md', $md, 'text/markdown; charset=UTF-8');
}

if (($kind === 'brandbook' || $kind === 'brandbook_html')) {
    $brand = store_get('brands', $id);
    if (!$brand) {
        http_response_code(404);
        stop('برند یافت نشد.');
    }

    $pal = (array)($brand['visual']['palette'] ?? []);
    $lines = [];
    $lines[] = '# کتاب برند — ' . ($brand['name'] ?? '');
    $lines[] = '';
    $lines[] = '> ' . ($brand['tagline'] ?? '');
    $lines[] = '';
    $lines[] = '## معرفی';
    $lines[] = (string)($brand['summary'] ?? '');
    $lines[] = '';
    $lines[] = '**حوزه:** ' . ($brand['field'] ?? '');
    $lines[] = '';
    $lines[] = '**پیام اصلی:** ' . ($brand['messages']['main_promise'] ?? '');
    $lines[] = '';
    $lines[] = '## مخاطبان';
    foreach ((array)($brand['audience'] ?? []) as $a) {
        $lines[] = '- ' . $a;
    }
    $lines[] = '';
    $lines[] = '## ارزش‌ها';
    foreach ((array)($brand['values'] ?? []) as $a) {
        $lines[] = '- ' . $a;
    }
    $lines[] = '';
    $lines[] = '## پالت رنگ';
    $lines[] = '';
    $lines[] = '| توکن | کد |';
    $lines[] = '|---|---|';
    foreach ($pal as $k => $v) {
        $lines[] = '| ' . $k . ' | ' . $v . ' |';
    }
    $lines[] = '';
    $lines[] = '## تایپوگرافی';
    $lines[] = '- فونت: ' . ($brand['visual']['typography']['fa_font'] ?? 'Vazirmatn');
    $lines[] = '- وزن تیتر: ' . ($brand['visual']['typography']['heading_weight'] ?? '800');
    $lines[] = '- جهت: راست‌چین';
    $lines[] = '';
    $lines[] = '## لحن';
    $lines[] = (string)($brand['tone']['voice'] ?? '');
    $lines[] = '';
    $lines[] = '**بایدها**';
    foreach ((array)($brand['tone']['do'] ?? []) as $a) {
        $lines[] = '- ' . $a;
    }
    $lines[] = '';
    $lines[] = '**نبایدها**';
    foreach ((array)($brand['tone']['dont'] ?? []) as $a) {
        $lines[] = '- ' . $a;
    }
    $lines[] = '';
    $lines[] = '## قواعد لوگو';
    foreach ((array)($brand['visual']['logo_rules'] ?? []) as $a) {
        $lines[] = '- ' . $a;
    }
    $lines[] = '';
    $lines[] = '## کلمات ممنوع';
    $lines[] = implode(' • ', (array)($brand['banned_words'] ?? []));
    $lines[] = '';
    $lines[] = '## منابع علمی پایه';
    foreach ((array)($brand['evidence_base']['references'] ?? []) as $a) {
        $lines[] = '- ' . $a;
    }
    $lines[] = '';
    $lines[] = '---';
    $lines[] = 'ساخته‌شده با استودیوی هوشمند جوما — ' . date('Y-m-d');

    $md = implode("\n", $lines);

    if ($kind === 'brandbook') {
        send_download('brandbook-' . $id . '.md', $md, 'text/markdown; charset=UTF-8');
    }

    // نسخه چاپی HTML
    header('Content-Type: text/html; charset=UTF-8');
    $name = e((string)($brand['name'] ?? ''));
    ?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<title>کتاب برند <?= $name ?></title>
<style>
@font-face{font-family:Vazirmatn;src:url('<?= e(JOMA_BASE_URL) ?>/assets/fonts/Vazirmatn-Regular.ttf') format('truetype');font-weight:400}
@font-face{font-family:Vazirmatn;src:url('<?= e(JOMA_BASE_URL) ?>/assets/fonts/Vazirmatn-Bold.ttf') format('truetype');font-weight:700 900}
body{font-family:Vazirmatn,Tahoma,sans-serif;direction:rtl;max-width:900px;margin:32px auto;padding:0 22px;color:#0f172a;line-height:1.8}
h1{font-size:2rem;border-bottom:4px solid #0d9488;padding-bottom:10px}
h2{color:#0d9488;margin-top:2rem;font-size:1.2rem}
.tag{color:#64748b;margin-top:-6px}
.sw{display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:10px;margin:14px 0}
.sw div{border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;font-size:.75rem}
.sw i{display:block;height:56px}
.sw span{display:block;padding:6px 8px}
ul{padding-inline-start:1.2rem}
table{border-collapse:collapse;width:100%;font-size:.85rem}
td,th{border:1px solid #e2e8f0;padding:7px 10px;text-align:right}
.badge{display:inline-block;background:#f0fdfa;color:#0f766e;border-radius:999px;padding:2px 10px;margin:2px;font-size:.78rem}
.badge.bad{background:#fff1f2;color:#be123c}
footer{margin-top:3rem;border-top:1px solid #e2e8f0;padding-top:12px;color:#64748b;font-size:.8rem}
@media print{body{margin:0}}
</style>
</head>
<body>
<h1>کتاب برند <?= $name ?></h1>
<p class="tag"><?= e((string)($brand['tagline'] ?? '')) ?></p>
<p><?= e((string)($brand['summary'] ?? '')) ?></p>
<h2>پالت رنگ</h2>
<div class="sw">
  <?php foreach ($pal as $k => $v): ?>
    <div><i style="background:<?= e((string)$v) ?>"></i><span><?= e((string)$k) ?><br><code><?= e((string)$v) ?></code></span></div>
  <?php endforeach; ?>
</div>
<h2>تایپوگرافی</h2>
<ul>
  <li>فونت: <?= e((string)($brand['visual']['typography']['fa_font'] ?? 'Vazirmatn')) ?></li>
  <li>وزن تیتر: <?= e((string)($brand['visual']['typography']['heading_weight'] ?? '800')) ?></li>
  <li>جهت: راست‌چین</li>
</ul>
<h2>لحن</h2>
<p><?= e((string)($brand['tone']['voice'] ?? '')) ?></p>
<h2>کلمات تأییدشده و ممنوع</h2>
<p>
  <?php foreach ((array)($brand['approved_phrases'] ?? []) as $p): ?><span class="badge"><?= e((string)$p) ?></span><?php endforeach; ?>
  <?php foreach ((array)($brand['banned_words'] ?? []) as $p): ?><span class="badge bad"><?= e((string)$p) ?></span><?php endforeach; ?>
</p>
<h2>منابع علمی پایه</h2>
<ul><?php foreach ((array)($brand['evidence_base']['references'] ?? []) as $r): ?><li><?= e((string)$r) ?></li><?php endforeach; ?></ul>
<footer>ساخته‌شده با استودیوی هوشمند جوما — <?= e(date('Y-m-d')) ?> — برای ذخیره PDF از چاپ مرورگر استفاده کنید.</footer>
</body>
</html>
    <?php
    stop();
}

http_response_code(400);
stop('نوع خروجی نامعتبر است.');
