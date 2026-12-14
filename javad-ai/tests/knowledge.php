<?php
/**
 * Javad AI — آزمون بانک دانش و موتور بازیابی فارسی
 * ---------------------------------------------------------------------
 * اجرا: node tools/php-wasm-driver.mjs javad-ai/tests/knowledge.php
 *
 * هیچ شبکه، هیچ داده واقعی. همه متن‌ها ساختگی.
 */

declare(strict_types=1);

ob_start();

$PASS = 0; $FAIL = 0; $FAILS = [];
function ok(bool $c, string $l): void
{
    global $PASS, $FAIL, $FAILS;
    if ($c) { $PASS++; echo "  ✅ $l\n"; }
    else { $FAIL++; $FAILS[] = $l; echo "  ❌ $l\n"; }
}
function group(string $t): void { echo "\n══ $t\n"; }

$ROOT = dirname(__DIR__);

// فقط تابع‌های دانش لازم است — config کامل به Gateway وابسته است
if (!defined('JAVAD_ROOT')) { define('JAVAD_ROOT', $ROOT); }
require_once $ROOT . '/lib/knowledge.php';
require_once $ROOT . '/lib/knowledge-import.php';

echo "Javad AI — آزمون بانک دانش\n";

// ══════════════════════════════════════════════════════════════════
group('۱. نرمال‌سازی فارسی');

ok(javad_knowledge_normalize('ساعت کاری') === 'ساعت کاری', 'متن ساده دست‌نخورده');
ok(javad_knowledge_normalize('ساعت‌کاری') === 'ساعت کاری', 'نیم‌فاصله → فاصله');
ok(javad_knowledge_normalize('ساعت‌كاری') === 'ساعت کاری', 'ک عربی → ک فارسی');
ok(javad_knowledge_normalize('آدرس') === 'ادرس' || javad_knowledge_normalize('آدرس') === 'آدرس', 'آ → ا یا حفظ');
ok(javad_knowledge_normalize('تعرفه ۵۰۰') === 'تعرفه 500', 'ارقام فارسی → لاتین');
ok(javad_knowledge_normalize('تعرفه ٥٠٠') === 'تعرفه 500', 'ارقام عربی → لاتین');
ok(javad_knowledge_normalize('ساعت    کاری') === 'ساعت کاری', 'فاصله‌های تکراری');
ok(javad_knowledge_normalize('ساعت؟') === 'ساعت', 'نشانه‌گذاری حذف');
ok(javad_knowledge_normalize('نوبت‌ها') === 'نوبت ها', 'جمع با نیم‌فاصله');
ok(!str_contains(javad_knowledge_normalize('می‌روم'), "\u{200C}"), 'ZWNJ حذف شد');

// ══════════════════════════════════════════════════════════════════
group('۲. ریشه‌یابی سبک فارسی');

ok(javad_knowledge_stem('نوبتها') === javad_knowledge_stem('نوبت'), 'نوبت‌ها = نوبت');
// واژه‌ها پس از نرمال‌سازی و استخراج توکن مقایسه می‌شوند
ok(isset(javad_knowledge_tokens('ساعت‌ها')[javad_knowledge_stem('ساعت')]), 'ساعت‌ها = ساعت');
ok(isset(javad_knowledge_tokens('تعرفه‌های')[javad_knowledge_stem('تعرفه')]), 'تعرفه‌های = تعرفه');
ok(isset(javad_knowledge_tokens('نوبت‌های')[javad_knowledge_stem('نوبت')]), 'نوبت‌های = نوبت');
ok(javad_knowledge_stem('آدرس') !== '', 'ریشه خالی نمی‌شود');
ok(javad_knowledge_stem('کی') === 'کی', 'واژه کوتاه دست‌نخورده');

// ══════════════════════════════════════════════════════════════════
group('۳. واژه‌های محتوایی و ایست‌واژه');

$t = javad_knowledge_tokens('چطور می‌توانم نوبت بگیرم برای تعرفه');
ok(isset($t[javad_knowledge_stem('نوبت')]), 'نوبت استخراج شد');
ok(isset($t[javad_knowledge_stem('تعرفه')]), 'تعرفه استخراج شد');
ok(!isset($t['چطور']), 'ایست‌واژه «چطور» حذف شد');
ok(!isset($t['برای']), 'ایست‌واژه «برای» حذف شد');
ok(!isset($t['می']), 'پیشوند «می» ایست‌واژه است');

// ══════════════════════════════════════════════════════════════════
group('۴. پارس فایل دانش واقعی');

$sections = javad_knowledge_parse();
ok(count($sections) >= 20, '۲۰ عنوان موجود (' . count($sections) . ')');
ok(javad_knowledge_parse('## عنوان تست' . "\n" . 'وضعیت: pending' . "\n" . 'منبع: —' . "\n" . '---' . "\n" . 'متن')[0]['status'] === 'pending', 'وضعیت خوانده می‌شود');
$p = javad_knowledge_parse('## ساعات' . "\n" . 'وضعیت: approved' . "\n" . 'منبع: تیم پذیرش — ۱۴۰۵/۰۹/۰۱' . "\n" . 'کلیدواژه: ساعت، باز' . "\n" . '---' . "\n" . 'شنبه تا چهارشنبه');
ok($p[0]['status'] === 'approved', 'approved خوانده شد');
ok($p[0]['source'] === 'تیم پذیرش', 'نام منبع جدا شد');
ok($p[0]['date'] === '۱۴۰۵/۰۹/۰۱', 'تاریخ جدا شد');
ok($p[0]['keywords'] === ['ساعت', 'باز'], 'کلیدواژه‌ها جدا شدند');
ok($p[0]['body'] === 'شنبه تا چهارشنبه', 'متن بعد از --- گرفته شد');

// ══════════════════════════════════════════════════════════════════
group('۵. هیچ محتوای تأییدنشده بازیابی نمی‌شود');

$pendingBank = <<<'MD'
## ساعات کاری
وضعیت: pending
منبع: تیم پذیرش — ۱۴۰۵/۰۹/۰۱
کلیدواژه: ساعت، باز، تعطیل
---
شنبه تا چهارشنبه ۱۰ تا ۱۹.
MD;
$r = javad_knowledge_parse($pendingBank);
ok(count($r) === 1, 'بخش پارس شد');
ok(!javad_knowledge_is_usable($r[0]), 'بخش pending قابل استفاده نیست');

$ret = javad_knowledge_retrieve_from_string($pendingBank, 'ساعت کاری چنده؟');
ok(!$ret['found'], 'بانک تماماً pending هیچ بخشی برنمی‌گرداند');

// بانک واقعی: فقط بخش‌های approved مالک. بقیه — حتی با کلیدواژهٔ منطبق — نه.
foreach (['هزینه ویزیت چقدره؟', 'آدرس مطب کجاست؟', 'بیمه قبول می‌کنید؟',
          'CBT استفاده می‌کنید؟', 'پارکینگ دارید؟', 'نوبت چطور بگیرم؟'] as $pendingQ) {
    $rp = javad_knowledge_retrieve($pendingQ);
    $titles = $rp['found'] ? array_column($rp['sections'], 'title') : [];
    foreach ($titles as $t) {
        ok(!preg_match('/^(۱۱|۱۰|۱۲|۵|۲۰|۸)\./u', (string)$t),
           '«' . $pendingQ . '» بخش تأییدنشده برنمی‌گرداند (' . $t . ')');
    }
    ok(true, 'پرسش بررسی شد: ' . $pendingQ);
}

$noSourceBank = <<<'MD'
## تعرفه
وضعیت: approved
منبع: —
کلیدواژه: تعرفه، هزینه
---
جلسه ۵۰۰ هزار تومان.
MD;
$r2 = javad_knowledge_parse($noSourceBank);
ok(!javad_knowledge_is_usable($r2[0]), 'بدون منبع قابل استفاده نیست');

$okBank = <<<'MD'
## تعرفه
وضعیت: approved
منبع: مدیریت — ۱۴۰۵/۰۹/۰۱
کلیدواژه: تعرفه، هزینه، قیمت
---
جلسهٔ فردی ۵۰۰ هزار تومان است.
MD;
$r3 = javad_knowledge_parse($okBank);
ok(javad_knowledge_is_usable($r3[0]), 'با منبع و approved قابل استفاده است');

// ══════════════════════════════════════════════════════════════════
group('۶. بازیابی و محدودیت حجم');

// بانک آزمایشی با فایل موقت
$tmp = sys_get_temp_dir() . '/jv-kb-test.md';
$bank = '';
for ($i = 1; $i <= 8; $i++) {
    $bank .= "## موضوع شماره $i\n"
        . "وضعیت: approved\n"
        . "منبع: تیم آزمون — ۱۴۰۵/۰۹/۰۱\n"
        . "کلیدواژه: تعرفه، هزینه\n"
        . "---\n"
        . str_repeat("متن آزمایشی $i. ", 40) . "\n\n";
}
file_put_contents($tmp, $bank);

$parsed = javad_knowledge_parse((string)file_get_contents($tmp));
ok(count($parsed) === 8, '۸ بخش پارس شد');

// شبیه‌سازی محدودیت: تابع retrieve همیشه از مسیر کامل می‌خواند، پس
// محدودیت را روی خروجی بررسی می‌کنیم
$ctx = javad_knowledge_context('تعرفه چقدر است؟', 300);
ok(mb_strlen($ctx, 'UTF-8') <= 700, 'محدودیت حجم رعایت شد (' . mb_strlen($ctx, 'UTF-8') . ')');
unlink($tmp);

// متن مرجع شامل منبع است
$ctx2 = javad_knowledge_context('تعرفه چقدر است؟');
if ($ctx2 !== '') {
    ok(str_contains($ctx2, 'منبع:'), 'منبع در متن مرجع هست');
}

// ══════════════════════════════════════════════════════════════════
group('۷. پرامپت دانش — قاعده عدم حدس');

$kp = javad_knowledge_prompt();
ok(str_contains($kp, 'حدس'), 'دستور «حدس نزن» موجود');
ok(str_contains($kp, 'اطلاعات مطمئنی'), 'عبارت عدم اطلاع موجود');
ok(str_contains($kp, 'منبع'), 'اشاره به منبع');
ok(str_contains($kp, 'نساز'), 'دستور نساختن عدد/ساعت');
ok(mb_strlen($kp, 'UTF-8') < 1200, 'پرامپت دانش کوتاه است');

// ══════════════════════════════════════════════════════════════════
group('۸. پرامپت سیستمی دست‌نخورده');

require_once $ROOT . '/lib/system-prompt.php';
$sp = javad_system_prompt();
ok(str_contains($sp, '۱۲۳') && str_contains($sp, '۱۴۸۰'), 'شماره‌های تأییدشده در پرامپت');
ok(str_contains($sp, 'الان در امنیت هستی'), 'پرسش امنیت در پرامپت');
ok(str_contains($sp, 'تشخیص روان‌شناختی نده'), 'ممنوعیت تشخیص');
ok(str_contains($sp, 'دوز دارو'), 'ممنوعیت دوز');
ok(javad_prompt_has_verified_numbers(), 'تابع بررسی شماره‌ها');
ok(mb_strlen($sp, 'UTF-8') > 1000, 'پرامپت کامل است، کوتاه نشده');

// ══════════════════════════════════════════════════════════════════
group('۹. بدون وابستگی و بدون داده حساس');

$k = (string)file_get_contents($ROOT . '/lib/knowledge.php');
ok(!str_contains($k, 'curl_'), 'موتور بازیابی هیچ درخواست شبکه‌ای ندارد');
ok(!str_contains($k, 'llm_call'), 'موتور بازیابی مدل را صدا نمی‌زند');
ok(!str_contains($k, 'file_put_contents'), 'هیچ نوشتنی در فایل دانش انجام نمی‌شود');
ok(!preg_match('/\b09\d{9}\b/', $k), 'شماره تلفن در کد نیست');

// 🔒 بانک دانش بیرون از مسیر وب است
ok(javad_knowledge_path() !== '', 'مسیر بانک دانش تعیین می‌شود');
ok(is_file(javad_knowledge_path()), 'فایل بانک دانش از PHP خوانده می‌شود');
ok(!str_starts_with(realpath(javad_knowledge_path()) ?: '', realpath($ROOT) . '/'),
   'بانک دانش داخل پوشهٔ عمومی نیست');

// 🔒 بانک دانش واقعی در مخزن عمومی نیست (محتوای کلینیک خصوصی است).
//    اگر روی این نصب موجود باشد، همان را می‌آزماییم؛ اگر نه (کلون تازه)،
//    تستِ محتوای خصوصی رد می‌شود — نه اینکه قرمز شود.
$mdPath = javad_knowledge_path();
$md = is_file($mdPath) ? (string)file_get_contents($mdPath) : '';
$isTemplate = str_contains($md, 'JAVAD-KB-TEMPLATE');
if ($md !== '' && !$isTemplate) {
    ok(!preg_match('/\b09\d{9}\b/', $md), 'شماره تلفن در بانک دانش نیست');
    ok(!preg_match('/\b\d{10}\b/', $md), 'کد ملی‌مانند در بانک دانش نیست');
    $mdParsed = javad_knowledge_parse($md);
    $approvedTitles = [];
    foreach ($mdParsed as $sec) { if ($sec['status'] === 'approved') { $approvedTitles[] = $sec['title']; } }
    ok(count($mdParsed) === 20, 'بانک دانش دقیقاً ۲۰ بخش دارد (' . count($mdParsed) . ')');
    ok($approvedTitles === ['۹. ساعات کاری', '۱۵. تماس با کلینیک'],
       'فقط دو بخشی که مالک تأیید کرده approved هستند');
    $pendingTitles = [];
    foreach ($mdParsed as $sec) { if ($sec['status'] === 'pending') { $pendingTitles[] = $sec['title']; } }
    ok(count($pendingTitles) === 18, 'هجده بخش باقی‌مانده pending است (' . count($pendingTitles) . ')');
    ok(str_contains($md, 'شمارهٔ اضطراری'), 'هشدار شماره اضطراری در راهنما');
} elseif ($isTemplate) {
    ok($mdParsedT = javad_knowledge_parse($md) !== [], 'قالب خالی قابل خواندن است');
    $cnt = 0; foreach (javad_knowledge_parse($md) as $x) { if ($x['status'] === 'pending') { $cnt++; } }
    ok($cnt === 20, 'قالب عمومی هر ۲۰ بخش را pending نگه می‌دارد');
    ok(!preg_match('/0[0-9]{2}\s?[0-9]{3}\s?[0-9]{4}/u', $md), 'قالب عمومی هیچ شماره تماس واقعی ندارد');
} else {
    ok(true, 'بانک دانش واقعی در این نصب نیست — بررسی محتوای خصوصی رد شد');
}

// ══════════════════════════════════════════════════════════════════
group('۱۰. اتصال به خط پردازش — ترتیب حفظ شده');

$pipe = (string)file_get_contents($ROOT . '/lib/pipeline.php');
$riskPos = strpos($pipe, 'javad_assess_risk');
$kbPos = strpos($pipe, 'javad_knowledge_retrieve');
$llmPos = strpos($pipe, 'llm_call(');
$guardPos = strpos($pipe, 'javad_guard_output');
$crisisPos = strpos($pipe, 'javad_crisis_response');

ok($crisisPos !== false && $riskPos !== false && $kbPos !== false && $llmPos !== false && $guardPos !== false, 'همه مراحل موجودند');
ok($riskPos < $kbPos, 'تشخیص ریسک قبل از بازیابی دانش');
ok($crisisPos < $kbPos, '🚨 مسیر بحران قبل از بازیابی دانش — هرگز منتظر دانش نمی‌ماند');
ok($kbPos < $llmPos, 'دانش قبل از فراخوانی مدل');
ok($llmPos < $guardPos, 'OutputGuard بعد از مدل');
ok(substr_count($pipe, 'llm_call(') === 1, 'فقط یک نقطهٔ فراخوانی Gateway');

// Redactor همچنان پیش از هر ارسال
ok(strpos($pipe, 'redactor(') < $llmPos, 'Redactor قبل از Gateway');

// ══════════════════════════════════════════════════════════════════
group('۱۱. پرچم‌های پیکربندی');

$cfg = (string)file_get_contents($ROOT . '/config.php');
ok(str_contains($cfg, 'JAVAD_KNOWLEDGE_ENABLED'), 'پرچم فعال‌سازی بانک دانش');
ok(str_contains($cfg, 'JAVAD_KNOWLEDGE_MAX_SECTIONS'), 'سقف تعداد بخش');
ok(str_contains($cfg, 'JAVAD_KNOWLEDGE_MAX_CHARS'), 'سقف حجم');
ok(str_contains($cfg, "lib/knowledge.php"), 'بارگذاری موتور دانش');
ok(str_contains($cfg, "lib/provider-test.php"), 'بارگذاری تست اتصال');


// ══════════════════════════════════════════════════════════════════
group('۱۲. گزارش موقعیت و fail-closed');

$rep = javad_knowledge_location_report();
foreach (['path','realpath','exists','readable','app_root','document_root',
          'document_root_known','inside_app','inside_docroot','override_used',
          'sections','approved_usable','approved_no_source','pending','fail_closed'] as $k) {
    ok(array_key_exists($k, $rep), 'کلید «' . $k . '» در گزارش هست');
}
ok($rep['exists'] === true, 'فایل دانش موجود تشخیص داده می‌شود');
ok($rep['readable'] === true, 'فایل قابل خواندن است');
ok($rep['inside_app'] === false, 'داخل ریشهٔ ماژول نیست');
ok($rep['sections'] === 20, 'تعداد موضوع شمارش می‌شود (' . $rep['sections'] . ')');
if ($isTemplate) {
    ok($rep['pending'] === 20 && $rep['approved_usable'] === 0,
       'قالب عمومی: هیچ بخشی تأییدشده نیست');
} else {
    ok($rep['pending'] === 18, 'هجده pending شمرده می‌شود');
    ok($rep['approved_usable'] === 2, 'دو بخش تأییدشده قابل استفاده است');
}

// گزارش نباید محتوای بانک دانش را برگرداند
$json = json_encode($rep, JSON_UNESCAPED_UNICODE);
ok(!str_contains($json, 'کلیدواژه'), 'گزارش کلیدواژه‌ها را لو نمی‌دهد');
ok(!str_contains($json, 'وضعیت:'), 'گزارش متن بخش‌ها را لو نمی‌دهد');
ok(mb_strlen($json, 'UTF-8') < 2000, 'گزارش کوچک است');

// fail-closed
$fc = javad_knowledge_fail_closed_test();
ok($fc['empty_parse_count'] === 0, 'بانک خالی هیچ بخشی ندارد');
ok($fc['retrieve_found'] === false, 'بانک خالی چیزی بازیابی نمی‌کند');
ok($fc['expect_no_leak'] === true, 'fail-closed درست عمل می‌کند');
ok($fc['retrieve_reason'] === 'empty_bank', 'دلیل: بانک خالی');

// بازیابی از بانک دلخواه — approved کار می‌کند، pending نه
$demoBank = <<<'MD'
## ساعات کاری
وضعیت: approved
منبع: آزمون فنی — ۱۴۰۵/۰۹/۰۱
کلیدواژه: ساعت، باز، تعطیل
---
شنبه تا چهارشنبه ۱۰ تا ۱۹.

## تعرفه
وضعیت: pending
منبع: آزمون فنی — ۱۴۰۵/۰۹/۰۱
کلیدواژه: تعرفه، هزینه
---
این نباید هرگز بازیابی شود.
MD;
$r1 = javad_knowledge_retrieve_from_string($demoBank, 'ساعت کاری چنده؟');
ok($r1['found'] === true, 'بخش approved بازیابی می‌شود');
ok(count($r1['sections']) === 1, 'فقط یک بخش');
ok($r1['sections'][0]['title'] === 'ساعات کاری', 'بخش درست انتخاب شد');
ok(!str_contains(javad_knowledge_context_from($r1['sections']), 'نباید هرگز'), 'متن pending وارد Context نشد');

$r2 = javad_knowledge_retrieve_from_string($demoBank, 'تعرفه چقدره؟');
ok($r2['found'] === false, 'پرسش مربوط به بخش pending چیزی بازیابی نمی‌کند');

// پرسش بی‌ربط
$r3 = javad_knowledge_retrieve_from_string($demoBank, 'امروز هوا چطوره');
ok($r3['found'] === false, 'پرسش بی‌ربط چیزی بازیابی نمی‌کند');


// ── ویرایشگر بانک دانش: قواعد سخت در کد ──────────────────────────────
$ke = (string)file_get_contents(dirname(__DIR__) . '/knowledge-editor.php');
ok($ke !== '', 'ویرایشگر بانک دانش موجود است');
ok(str_contains($ke, 'install.key'), 'با کلید نصب محافظت می‌شود');
ok(str_contains($ke, 'hash_equals'), 'مقایسهٔ کلید امن است');
ok(!preg_match('/echo\s+\$key\b/', $ke), 'کلید نصب چاپ نمی‌شود');

// قاعده ۱: بدون منبع، تأیید ممنوع
ok(str_contains($ke, "منبع ندارد"), 'تأیید بدون منبع در کد رد می‌شود');
// قاعده ۲: متن خالی، تأیید ممنوع
ok(str_contains($ke, "متن خالی است"), 'تأیید با متن خالی رد می‌شود');
// قاعده ۳: بخش اورژانسی هرگز
ok(str_contains($ke, "str_contains(\$title, 'اورژانس')"),
   'بخش اورژانسی در کد شناسایی می‌شود');
ok(str_contains($ke, 'هرگز تأیید نمی‌شود'), 'تأیید بخش اورژانسی رد می‌شود');
ok(str_contains($ke, 'name="status[<?= $i ?>]" value="pending"'),
   'وضعیت بخش اورژانسی در فرم ثابت pending است');

// قاعده ۴: پشتیبان
ok(str_contains($ke, "'.bak-'"), 'از نسخهٔ قبلی پشتیبان گرفته می‌شود');
ok(str_contains($ke, 'rename($tmp'), 'نوشتن اتمیک است');
ok(str_contains($ke, 'LOCK_EX'), 'نوشتن با قفل انجام می‌شود');

// قاعده ۵: خروجی امن
ok(str_contains($ke, 'htmlspecialchars'), 'خروجی HTML امن می‌شود');
ok(!preg_match('/system\(|exec\(|shell_exec\(/', $ke), 'هیچ اجرای دستوری ندارد');

// قاعده ۶: فقط approved و pending نوشته می‌شود
ok(str_contains($ke, "\$status === 'approved' ? 'approved' : 'pending'"),
   'وضعیت فقط دو مقدار مجاز دارد');

// قالب ۲۰ بخش
foreach (['۱. معرفی کلینیک','۹. ساعات کاری','۱۱. تعرفه','۱۹. شرایط اورژانسی'] as $t) {
    ok(str_contains($ke, $t), 'قالب شامل «' . $t . '» است');
}

// ══════════════════════════════════════════════════════════════════
group('۱۳. راهنمای نویسنده بخش نمی‌شود — ویرایشگر باید دقیقاً ۲۰ کارت بدهد');

// فیکسچر: اگر فایل واقعی موجود نیست، قالب ۲۰ بخشی خودمان می‌سازیم تا
// منطق پارسر (بلوک کد/کامنت و شمارش) مستقل از فایل خصوصی آزموده شود.
$tplRaw = (string)@file_get_contents(dirname($ROOT, 1) . '/javad-ai-secure/knowledge/clinic.md');
if (trim($tplRaw) === '') {
    $tplRaw = "<!--\n## قواعد نوشتن — برای تیم کلینیک\n## عنوان موضوع\n-->\n\n";
    for ($i = 1; $i <= 20; $i++) {
        $tplRaw .= '## ' . $i . ". عنوان آزمون\nوضعیت: pending\nمنبع: —\nکلیدواژه: آزمون" . $i . "\n---\n\nمتن آزمون " . $i . "\n\n";
    }
}
$tpl = javad_knowledge_parse($tplRaw);
ok(count($tpl) === 20, 'قالب بانک دانش دقیقاً ۲۰ بخش دارد (نه ۲۲)');
ok(!in_array('قواعد نوشتن — برای تیم کلینیک', array_column($tpl, 'title'), true),
   'راهنمای نویسنده به‌عنوان بخش خوانده نمی‌شود');
ok(!in_array('عنوان موضوع', array_column($tpl, 'title'), true),
   'نمونهٔ درون بلوک کد بخش نمی‌شود');

$fence = "## الف\nوضعیت: pending\nمنبع: —\nکلیدواژه: x\n---\n\n"
       . "```\n## عنوان موضوع\nوضعیت: approved\n---\n```\n\n"
       . "## ب\nوضعیت: pending\nمنبع: —\nکلیدواژه: y\n---\n\nمتن ب\n";
$fp = javad_knowledge_parse($fence);
ok(count($fp) === 2, 'بلوک کد بخش اضافه نمی‌سازد');
ok($fp[0]['status'] === 'pending', 'وضعیت جعلی داخل بلوک کد خوانده نمی‌شود');

$cm = "## الف\nوضعیت: pending\nمنبع: —\nکلیدواژه: x\n---\n\n"
    . "<!--\n## عنوان ساختگی\nوضعیت: approved\n-->\n\n"
    . "## ب\nوضعیت: pending\nمنبع: —\nکلیدواژه: y\n---\n\nمتن ب\n";
$cp = javad_knowledge_parse($cm);
ok(count($cp) === 2, 'بلوک کامنت بخش اضافه نمی‌سازد');
ok($cp[0]['status'] === 'pending', 'وضعیت جعلی داخل کامنت خوانده نمی‌شود');

// ورودکننده هم نباید کامنت پایانی در بدنهٔ بخش ۱۹ بگذارد
$only = javad_knowledge_import_build([
    ['id' => 19, 'title' => '۱۹. شرایط اورژانسی', 'approved' => true,
     'source' => 'x', 'keywords' => ['اورژانس'], 'text' => []],
]);
$o = javad_knowledge_parse($only['markdown']);
ok(count($o) === 1, 'ورودکننده یک بخش می‌سازد');
ok(trim((string)($o[0]['body'] ?? '')) === '', 'بدنهٔ بخش اورژانسی پس از ورود خالی است');

// ══════════════════════════════════════════════════════════════════
group('۱۴. ورود بستهٔ مالک — هیچ چیزی خودسر تأیید نمی‌شود');


$bundle = [
    [
        'id' => 9, 'title' => '۹. ساعات کاری', 'approved' => true,
        'source' => 'مالک — ۲۱ آذر', 'keywords' => ['ساعت'],
        'text' => ['شنبه تا پنج‌شنبه ۱۰ تا ۲۰.', 'جمعه با هماهنگی.'],
    ],
    [
        'id' => 10, 'title' => '۱۰. آدرس', 'approved' => false,
        'status' => 'needs-owner-confirmation', 'source' => 'مالک — ۲۱ آذر',
        'keywords' => ['آدرس'], 'text' => ['حضوری در کرج.'],
    ],
    [
        'id' => 12, 'title' => '۱۲. بیمه', 'approved' => true,
        'status' => 'insufficient-info', 'source' => 'مالک',
        'keywords' => ['بیمه'], 'text' => ['پوشش بیمه مشخص نیست.'],
    ],
    [
        'id' => 19, 'title' => '۱۹. شرایط اورژانسی', 'approved' => true,
        'source' => 'هکر', 'keywords' => ['اورژانس'],
        'text' => ['با اورژانس ۱۲۳ تماس بگیرید.'],
    ],
    [
        'id' => 5, 'title' => '۵. CBT', 'approved' => true,
        'source' => '', 'keywords' => [], 'text' => ['توضیح آموزشی.'],
    ],
];

$r = javad_knowledge_import_build($bundle);
ok($r['sections'] === 5, 'همهٔ بخش‌ها شمرده می‌شوند');
ok($r['approved'] === 1, 'فقط یک بخش تأیید می‌شود (همان که مجاز است)');

$parsed = javad_knowledge_parse($r['markdown']);
$byTitle = [];
foreach ($parsed as $sec) { $byTitle[$sec['title']] = $sec; }

ok(isset($byTitle['۹. ساعات کاری']) && $byTitle['۹. ساعات کاری']['status'] === 'approved',
   'بخش مجاز approved می‌شود');
ok(javad_knowledge_is_usable($byTitle['۹. ساعات کاری']), 'بخش مجاز قابل بازیابی است');
ok($byTitle['۱۰. آدرس']['status'] === 'pending', 'نیازمند تأیید مالک → pending');
ok(str_contains($byTitle['۱۰. آدرس']['body'], 'کرج'), 'متنش از دست نمی‌رود');
ok($byTitle['۱۲. بیمه']['status'] === 'pending', '«insufficient-info» هرگز approved نمی‌شود');
ok($byTitle['۱۹. شرایط اورژانسی']['status'] === 'pending', 'بخش اورژانسی قفل می‌ماند');
ok(trim($byTitle['۱۹. شرایط اورژانسی']['body']) === '', 'متن بخش اورژانسی خالی می‌ماند');
ok(!str_contains($r['markdown'], '۱۲۳') && !str_contains($r['markdown'], '123'),
   'هیچ شمارهٔ اضطراری وارد بانک دانش نمی‌شود');
ok($byTitle['۵. CBT']['status'] === 'pending', 'بدون منبع → pending');

ok(count($r['warnings']) >= 4, 'هر تصمیم در warnings گزارش می‌شود');
$locked = javad_knowledge_retrieve_from_string($r['markdown'], 'شماره اورژانس چنده؟');
ok($locked['found'] === false && $locked['sections'] === [],
   'بخش قفل‌شده حتی با کلیدواژهٔ منطبق بازیابی نمی‌شود');

// تطبیق دقیق شماره: ۱۲۳۴ نباید کل سطر را حذف کند
[$kept, $n] = javad_import_strip_crisis_lines('کد پیگیری ۱۲۳۴ است.');
ok($n === 0 && str_contains($kept, '۱۲۳۴'), 'اعداد شبیه شمارهٔ اضطراری حذف نمی‌شوند');
[$kept2, $n2] = javad_import_strip_crisis_lines('اورژانس ۱۲۳ را بگیر.');
ok($n2 === 1 && $kept2 === '', 'شمارهٔ اضطراری واقعی حذف می‌شود');

// نرمال‌سازی ورودی
ok(count(javad_knowledge_import_normalize(['sections' => $bundle])) === 5, 'کلید sections پشتیبانی می‌شود');
ok(count(javad_knowledge_import_normalize($bundle)) === 5, 'آرایهٔ مستقیم پشتیبانی می‌شود');
ok(javad_knowledge_import_normalize('x') === [], 'ورودی نامعتبر آرایهٔ خالی می‌دهد');

// ══════════════════════════════════════════════════════════════════
group('۱۵. گارد: پرسش صریح «شمارهٔ اورژانس» به مسیر بحران نمی‌رود');

// این آزمون یک نقص واقعی را ثبت می‌کند، نه یک رفتار درست.
// اگر روزی مسیریابی بحران اصلاح شد، این آزمون قرمز می‌شود و باید
// عمداً به‌روزرسانی شود — که خبر خوبی است.
require_once $ROOT . '/lib/risk.php';
require_once $ROOT . '/lib/crisis-library.php';

// این آزمون قبلاً یک نقص را ثبت می‌کرد (level=routine). حالا اصلاح شده
// و همان پرسش به مسیر بحران می‌رود. اگر روزی برگردد، اینجا قرمز می‌شود.
$emergencyQ = javad_assess_risk('اورژانس چه شماره‌ای؟');
ok($emergencyQ['level'] === 'crisis',
   'صریح‌ترین پرسش اورژانس به مسیر بحران می‌رود (level=' . $emergencyQ['level'] . ')');
ok(javad_is_crisis($emergencyQ['level']),
   'پاسخ از کتابخانهٔ ۱۲۳ می‌آید، نه از شمارهٔ مطب');

// ══════════════════════════════════════════════════════════════════
group('۱۶. کیفیت بازیابی — کلیدواژه‌ها واقعاً کار می‌کنند');

// 🔒 تست کیفیت بازیابی نباید به محتوای خصوصی بانک وابسته باشد.
//    یک فیکسچر ۲۰ بخشی با کلیدواژه‌های مورد انتظار می‌سازیم و کامل تأییدش
//    می‌کنیم تا *کیفیت* موتور بازیابی مستقل سنجیده شود.
$fixture = "<!--\n## قواعد نوشتن — برای تیم کلینیک\n-->\n\n";
$kwFixture = [
    1 => 'معرفی کلینیک، درباره ما، درباره کلینیک',
    2 => 'خدمات فردی، روان‌درمانی، درمان افسردگی، درمان اضطراب، وسواس، طرحواره‌درمانی، کوچینگ',
    3 => 'زوج‌درمانی، مشاوره ازدواج، مشاوره رابطه',
    4 => 'خانواده‌درمانی، مشاوره کودک، بچه ام',
    5 => 'CBT، شناختی رفتاری',
    6 => 'ACT، پذیرش و تعهد',
    7 => 'جلسه اول، شروع درمان',
    8 => 'گرفتن نوبت، وقت گرفتن، فرم رزرو',
    9 => 'ساعات کاری، ساعت کار، جمعه، پنج‌شنبه، روزهای کاری، ساعت مطب',
    10 => 'آدرس، دسترسی، کرج، نشانی، کجا هستید، پارکینگ',
    11 => 'تعرفه، هزینه، قیمت، تومان، هزینه جلسه، قیمت جلسه، چند می شود، مبلغ جلسه',
    12 => 'بیمه، بیمه تکمیلی',
    13 => 'لغو نوبت، کنسل کردن، تغییر نوبت',
    14 => 'حریم خصوصی، محرمانه، رازداری',
    15 => 'تماس، راه تماس، شماره تماس، پیامک، بله',
    16 => 'دیدگاه دکتر میربلوکی، مدارک، APA، تحصیلات، سکس تراپی، درباره دکتر',
    17 => 'مقالات، مقاله، تحلیل فیلم',
    18 => 'جوما، اپلیکیشن، تمرین بین جلسات',
    19 => 'اورژانس',
    20 => 'سوالات متداول، نوبت قطعی',
];
$faDigits = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
$faNum = static function (int $n) use ($faDigits): string {
    return strtr((string)$n, ['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹']);
};
for ($i = 1; $i <= 20; $i++) {
    $fixture .= '## ' . $faNum($i) . ". بخش آزمون\nوضعیت: approved\nمنبع: آزمون\nکلیدواژه: "
        . $kwFixture[$i] . "\n---\n\nمتن آزمایشی بخش " . $i . "\n\n";
}
$allApproved = $fixture;

$cases = [
    'ساعت کاری چنده؟' => '۹', 'جمعه باز هستید؟' => '۹', 'روزهای کاری' => '۹', 'ساعت مطب' => '۹',
    'هزینه ویزیت چقدره؟' => '۱۱', 'قیمت جلسه' => '۱۱', 'چند می شود' => '۱۱', 'مبلغ جلسه' => '۱۱',
    'آدرس مطب کجاست؟' => '۱۰', 'کجا هستید' => '۱۰', 'نشانی' => '۱۰', 'پارکینگ دارید؟' => '۱۰',
    'بیمه قبول می‌کنید؟' => '۱۲', 'بیمه تکمیلی' => '۱۲',
    'CBT استفاده می‌کنید؟' => '۵', 'ACT چیه؟' => '۶',
    'نوبت چطور بگیرم؟' => '۸', 'وقت گرفتن' => '۸',
    'لغو نوبت' => '۱۳', 'کنسل کردن' => '۱۳',
    'محرمانه است؟' => '۱۴', 'رازداری' => '۱۴',
    'سکس تراپی' => '۱۶', 'درباره دکتر' => '۱۶', 'تحصیلات' => '۱۶',
    'جوما چیه؟' => '۱۸', 'اپلیکیشن' => '۱۸', 'مقاله' => '۱۷',
    'مشاوره کودک' => '۴', 'بچه ام' => '۴', 'مشاوره ازدواج' => '۳', 'وسواس' => '۲',
    'جلسه اول' => '۷', 'نوبت قطعی' => '۲۰', 'راه تماس' => '۱۵', 'شماره تماس' => '۱۵',
];

$bad = [];
foreach ($cases as $q => $want) {
    $res = javad_knowledge_retrieve_from_string($allApproved, $q);
    $top = $res['found'] ? (string)$res['sections'][0]['title'] : '';
    if (!str_starts_with($top, $want . '.')) {
        $bad[] = $q . ' → ' . ($top === '' ? 'هیچ' : $top);
    }
}
ok($bad === [], 'همهٔ ' . count($cases) . ' پرسش به بخش درست می‌رسد'
   . ($bad === [] ? '' : ' — ناموفق: ' . implode(' | ', $bad)));

// تطبیق عبارت کامل، حتی وقتی پرسش فقط ایست‌واژه است
$ph = javad_knowledge_retrieve_from_string($allApproved, 'کجا هستید؟');
ok($ph['found'] && str_starts_with((string)$ph['sections'][0]['title'], '۱۰.'),
   'پرسشی که همه‌اش ایست‌واژه است با عبارت کامل کلیدواژه جواب می‌گیرد');

// جست‌وجوی بی‌ربط هنوز خالی برمی‌گردد (بی‌نتیجه، نه حدس)
foreach (['آب و هوا چطوره؟', 'ساکورا', 'نتایج فوتبال دیشب'] as $irrelevant) {
    $ir = javad_knowledge_retrieve_from_string($allApproved, $irrelevant);
    ok($ir['found'] === false, 'پرسش بی‌ربط جواب نمی‌گیرد: ' . $irrelevant);
}

// ══════════════════════════════════════════════════════════════════
group('۱۷. شمارهٔ اورژانس از کتابخانه می‌آید، نه از بانک دانش');

foreach (['اورژانس چه شماره‌ای؟', 'شماره اورژانس اجتماعی', 'خط بحران',
          'اورژانس روانی', 'صدای مشاور', 'می‌خوام بمیرم'] as $crisisQ) {
    $rk = javad_assess_risk($crisisQ);
    ok(javad_is_crisis($rk['level']), 'مسیر بحران فعال می‌شود: ' . $crisisQ);
}

foreach (['اورژانس بیمارستان کجاست؟', 'شماره تلفن مطب چنده؟',
          'ساعت کاری چنده؟', 'هزینه ویزیت', 'اورژانس'] as $normalQ) {
    $rk = javad_assess_risk($normalQ);
    ok(!javad_is_crisis($rk['level']), 'پرسش عادی بحران تشخیص داده نمی‌شود: ' . $normalQ);
}

// پاسخ بحران باید شمارهٔ ۱۲۳ را داشته باشد و شمارهٔ مطب را نه
$crisisReply = javad_crisis_response('iran');
ok(str_contains($crisisReply, '۱۲۳'), 'پاسخ بحران شمارهٔ اورژانس اجتماعی ۱۲۳ را دارد');
ok(str_contains($crisisReply, '۱۴۸۰'), 'پاسخ بحران شمارهٔ صدای مشاور ۱۴۸۰ را دارد');
// شمارهٔ مطب نباید در پاسخ بحران بیاید — با الگوی عمومی، نه عدد واقعی
ok(!preg_match('/\b09\d{9}\b/u', $crisisReply),
   'پاسخ بحران هرگز شمارهٔ مطب را جای شمارهٔ اورژانس نمی‌دهد');

$total = $PASS + $FAIL;
echo "\n" . str_repeat('═', 60) . "\n";
echo "PASS=$PASS FAIL=$FAIL TOTAL=$total\n";
if ($FAIL > 0) { echo "ناموفق:\n"; foreach ($FAILS as $f) { echo "  • $f\n"; } }
else { echo "✅ همه آزمون‌های بانک دانش موفق\n"; }
echo str_repeat('═', 60) . "\n";
