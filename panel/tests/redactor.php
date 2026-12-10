<?php
/**
 * آزمون لایه ناشناس‌سازی (Redactor)
 * ---------------------------------------------------------------------
 * اجرا: node tools/php-wasm-driver.mjs panel/tests/redactor.php
 *
 * ⚠️ همه داده‌های این آزمون ساختگی‌اند. هیچ داده مراجع واقعی نیست.
 * کدهای ملی آزمون با checksum بررسی شده‌اند یا عمداً نامعتبرند.
 */

declare(strict_types=1);

define('JOMA_TEST_MODE', true);
ob_start();

$root = dirname(__DIR__);
require_once $root . '/lib/llm/redactor/redactor.php';

$passes = 0;
$fails = 0;
$failList = [];

function chk(string $label, bool $ok, string $detail = ''): void
{
    global $passes, $fails, $failList;
    if ($ok) {
        $passes++;
        echo "  \033[32m✓\033[0m {$label}\n";
    } else {
        $fails++;
        $failList[] = $label . ($detail !== '' ? " — {$detail}" : '');
        echo "  \033[31m✗\033[0m {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

function section(string $t): void { echo "\n\033[1m{$t}\033[0m\n"; }

// ─────────────────────────────────────────────────────────────
section('۱) تلفن — لاتین و فارسی');

$r = redactor('شماره من 09123456789 است', 'minimal');
chk('موبایل لاتین حذف می‌شود', !str_contains($r['text'], '09123456789'), $r['text']);
chk('موبایل با برچسب جایگزین می‌شود', str_contains($r['text'], '[موبایل حذف‌شده]'));

$r = redactor('شماره من ۰۹۱۲۳۴۵۶۷۸۹ است', 'minimal');
chk('موبایل با ارقام فارسی حذف می‌شود', !str_contains($r['text'], '۰۹۱۲۳۴۵۶۷۸۹'), $r['text']);

$r = redactor('موبایلم ٠٩١٢٣٤٥٦٧٨٩ بود', 'minimal');
chk('موبایل با ارقام عربی حذف می‌شود', !preg_match('/[٠-٩]{11}/u', $r['text']), $r['text']);

$r = redactor('تلفن ثابت: 021-88776655', 'minimal');
chk('تلفن ثابت حذف می‌شود', !str_contains($r['text'], '88776655'), $r['text']);

// ─────────────────────────────────────────────────────────────
section('۲) کد ملی — با اعتبارسنجی');

$r = redactor('کد ملی من 0012345678 است', 'minimal');
chk('کد ملی ۱۰ رقمی حذف می‌شود', !str_contains($r['text'], '0012345678'), $r['text']);

$r = redactor('کد ملی من ۰۰۱۲۳۴۵۶۷۸ است', 'minimal');
chk('کد ملی با ارقام فارسی حذف می‌شود', !str_contains($r['text'], '۰۰۱۲۳۴۵۶۷۸'), $r['text']);

// عدد ۱۰رقمی تکراری نباید حذف شود (مثلاً شمارش)
$r = redactor('کد پیگیری 0000000000 است', 'minimal');
chk('عدد تکراری ۱۰رقمی حفظ می‌شود (مثبت کاذب کم)', str_contains($r['text'], '0000000000'), $r['text']);

// ─────────────────────────────────────────────────────────────
section('۳) ایمیل و کلید و اعتبارنامه');

$r = redactor('ایمیل sara.test@example.com را ببین', 'minimal');
chk('ایمیل حذف می‌شود', !str_contains($r['text'], 'sara.test@example.com'), $r['text']);

$r = redactor('کلید من sk-chbk-ABCDEFGH12345678 است', 'minimal');
chk('کلید API حذف می‌شود', !str_contains($r['text'], 'sk-chbk-ABCDEFGH12345678'), $r['text']);

$r = redactor('کلید sk-ant-api03-XXXXXXXXXXXXXXXX است', 'minimal');
chk('کلید Anthropic حذف می‌شود', !str_contains($r['text'], 'sk-ant-api03'), $r['text']);

$r = redactor('آدرس https://user:secret123@example.com/path', 'standard');
chk('اعتبارنامه URL حذف می‌شود', !str_contains($r['text'], 'secret123'), $r['text']);

// ─────────────────────────────────────────────────────────────
section('۴) کارت بانکی و کد پستی');

$r = redactor('کارتم 6037-9977-1234-5678 است', 'standard');
chk('کارت با خط تیره حذف می‌شود', !str_contains($r['text'], '6037'), $r['text']);

$r = redactor('کارتم 6037997712345678 است', 'standard');
chk('کارت بدون جداکننده حذف می‌شود', !str_contains($r['text'], '6037997712345678'), $r['text']);

// ─────────────────────────────────────────────────────────────
section('۵) نام و نشانی — فقط در پروفایل strict');

$r = redactor('اسمم سارا است و اضطراب دارم', 'strict');
chk('نام با عنوان صریح حذف می‌شود', !str_contains($r['text'], 'سارا'), $r['text']);

$r = redactor('اسمم سارا است و اضطراب دارم', 'minimal');
chk('در پروفایل minimal نام حفظ می‌شود (شفافیت رفتار)', str_contains($r['text'], 'سارا'));

$r = redactor('من در خیابان ولیعصر پلاک ۱۲ زندگی می‌کنم', 'strict');
chk('نشانی حذف می‌شود', !str_contains($r['text'], 'ولیعصر'), $r['text']);

// ─────────────────────────────────────────────────────────────
section('۶) متن سالم دست‌نخورده می‌ماند');

$clean = 'من چند وقتی است اضطراب دارم و شب‌ها خوب نمی‌خوابم.';
$r = redactor($clean, 'strict');
chk('متن بدون داده حساس تغییر نمی‌کند', $r['text'] === $clean, $r['text']);
chk('شمارش پالایش صفر است', array_sum($r['counts']) === 0);

$medical = 'درد قفسه سینه دارم و نفسم بالا نمی‌آید';
$r = redactor($medical, 'strict');
chk('متن پزشکی (بدون داده هویتی) حفظ می‌شود', $r['text'] === $medical);

// ─────────────────────────────────────────────────────────────
section('۷) اعداد درمانی و دوزها نباید حذف شوند');

$r = redactor('روزی ۲ بار و هر بار ۱۰ دقیقه تمرین کردم', 'strict');
chk('اعداد کوچک حفظ می‌شوند', str_contains($r['text'], '۲') && str_contains($r['text'], '۱۰'), $r['text']);

$r = redactor('ساعت ۱۴ جلسه دارم', 'strict');
chk('ساعت جلسه حفظ می‌شود', str_contains($r['text'], '۱۴'), $r['text']);

// ─────────────────────────────────────────────────────────────
section('۸) لاگ هرگز متن حساس را ندارد');

$sensitive = 'اسمم سارا است، کد ملی ۰۰۱۲۳۴۵۶۷۸، شماره ۰۹۱۲۳۴۵۶۷۸۹، ایمیل s@x.com';
$r = redactor($sensitive, 'strict');
$log = redactor_log_entry($r);
$logJson = json_encode($log, JSON_UNESCAPED_UNICODE);

chk('لاگ شامل نام نیست', !str_contains($logJson, 'سارا'));
chk('لاگ شامل کد ملی نیست', !str_contains($logJson, '۱۲۳۴'));
chk('لاگ شامل شماره نیست', !str_contains($logJson, '۵۶۷۸۹'));
chk('لاگ شامل ایمیل نیست', !str_contains($logJson, 's@x.com'));
chk('لاگ فقط شمارش دارد', isset($log['counts']) && is_array($log['counts']));
chk('لاگ نوع‌ها را دارد', str_contains($logJson, 'mobile') || str_contains($logJson, 'email'));

// findings هم نباید مقدار برگرداند
chk('findings فقط نوع و طول دارد',
    !isset($r['findings'][0]['value']) && isset($r['findings'][0]['type']) && isset($r['findings'][0]['length']));

// ─────────────────────────────────────────────────────────────
section('۹) هشدار صریح: ناشناس‌سازی کامل نیست');

chk('complete_anonymization همیشه false', $r['complete_anonymization'] === false);

// نام بدون عنوان شناسایی نمی‌شود — محدودیت باید مستند باشد
$r = redactor('سارا گفت که حالش خوب نیست', 'strict');
chk('نام بدون عنوان شناسایی نمی‌شود (محدودیت شناخته‌شده)', str_contains($r['text'], 'سارا'), $r['text']);

// داده حساس غیرالگویی
$r = redactor('من در محله تهرانپارس تنها زندگی می‌کنم', 'strict');
chk('محل سکونت غیرالگویی حذف نمی‌شود (محدودیت)', str_contains($r['text'], 'تهرانپارس'));

// ─────────────────────────────────────────────────────────────
section('۱۰) پالایش کل درخواست');

$req = llm_request_stub([
    ['role' => 'system', 'content' => 'تو دستیار کلینیک هستی'],
    ['role' => 'user', 'content' => 'اسمم سارا است، شماره ۰۹۱۲۳۴۵۶۷۸۹'],
]);
$out = redactor_request($req, 'strict');
chk('پیام system هم پالایش می‌شود', !str_contains($out['request']['messages'][0]['content'], '۰۹۱۲'));
chk('پیام user پالایش می‌شود', !str_contains($out['request']['messages'][1]['content'], '۵۶۷۸۹'));
chk('شمارش کل تجمیع می‌شود', array_sum($out['counts']) >= 2);

// ─────────────────────────────────────────────────────────────
section('۱۱) فایل — مجوز صریح لازم است');

$pdf = redactor_file_allowed('application/pdf', false);
chk('PDF بدون مجوز رد می‌شود', $pdf['allowed'] === false && $pdf['requires_explicit_consent'] === true);

$pdfYes = redactor_file_allowed('application/pdf', true);
chk('PDF با مجوز صریح مجاز است', $pdfYes['allowed'] === true);

$img = redactor_file_allowed('image/jpeg', false);
chk('تصویر بدون مجوز رد می‌شود', $img['allowed'] === false);

$txt = redactor_file_allowed('text/plain', false);
chk('متن ساده مجاز است (با پالایش)', $txt['allowed'] === true);

$exe = redactor_file_allowed('application/x-executable', false);
chk('نوع ناشناخته رد می‌شود', $exe['allowed'] === false);

// ─────────────────────────────────────────────────────────────
section('۱۲) پروفایل‌ها');

$txt2 = 'اسمم سارا، شماره ۰۹۱۲۳۴۵۶۷۸۹';
$min = redactor($txt2, 'minimal');
$std = redactor($txt2, 'standard');
$str = redactor($txt2, 'strict');

chk('هر سه پروفایل شماره را حذف می‌کنند',
    !str_contains($min['text'], '۰۹۱۲') && !str_contains($std['text'], '۰۹۱۲') && !str_contains($str['text'], '۰۹۱۲'));
chk('فقط strict نام را حذف می‌کند',
    str_contains($min['text'], 'سارا') && str_contains($std['text'], 'سارا') && !str_contains($str['text'], 'سارا'));
chk('پروفایل ناشناخته به strict برمی‌گردد', redactor($txt2, 'bogus')['profile'] === 'strict');

// ─────────────────────────────────────────────────────────────
$out = ob_get_clean();
echo $out;

echo "\n================\n";
if ($fails === 0) {
    echo "\033[32mنتیجه: {$passes} موفق، ۰ ناموفق\033[0m\n";
} else {
    echo "\033[31mنتیجه: {$passes} موفق، {$fails} ناموفق\033[0m\n";
    foreach ($failList as $f) { echo "  - {$f}\n"; }
}
echo "\nهمه داده‌های آزمون ساختگی‌اند. هیچ داده مراجع واقعی استفاده نشد.\n";

/** ساخت حداقلی درخواست، بدون بارگذاری کل دروازه */
function llm_request_stub(array $messages): array
{
    return ['messages' => $messages, 'tools' => [], 'max_tokens' => 100, 'temperature' => 0.7, 'timeout_ms' => 1000, 'stream' => false, 'metadata' => []];
}
