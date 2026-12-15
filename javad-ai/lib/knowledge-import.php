<?php
/**
 * Javad AI — تبدیل بستهٔ محتوای مالک به قالب بانک دانش
 * =====================================================================
 * این فایل هیچ محتوایی نمی‌سازد. فقط چیزی را که مالک فرستاده، بدون
 * بازنویسی، به قالب clinic.md می‌ریزد.
 *
 * قواعد قطعی (همه در کد اجبار می‌شوند، نه در حرف):
 *  ۱. متن هر بخش عیناً از ورودی می‌آید — هیچ جمله‌ای بازنویسی نمی‌شود.
 *  ۲. بخشی approved می‌شود که ورودی صریحاً approved: true داده باشد،
 *     منبع داشته باشد و متنش خالی نباشد. وگرنه pending.
 *  ۳. بخش اورژانسی هرگز approved نمی‌شود و متنش خالی می‌ماند — مسیر بحران
 *     فقط از lib/crisis-library.php می‌آید.
 *  ۴. هیچ شمارهٔ اضطراری (۱۲۳ / ۱۴۸۰) داخل بانک دانش نوشته نمی‌شود؛
 *     سطر حاوی آن حذف و اعلام می‌شود.
 *  ۵. هیچ بخشی بی‌صدا حذف نمی‌شود — هر تصمیم در warnings گزارش می‌شود.
 */

declare(strict_types=1);

// تابع نرمال‌سازی از موتور بازیابی می‌آید — همان‌جا که تشخیص ارقام
// فارسی/عربی یک‌دست است. ایمپورت بدون آن کار نمی‌کند.
if (!function_exists('javad_knowledge_normalize')) {
    require_once __DIR__ . '/knowledge.php';
}

/**
 * شماره‌های اضطراری که فقط از کتابخانهٔ بحران می‌آیند.
 * با مرز رقم تطبیق داده می‌شوند تا «۱۲۳۴» یا «۱۲۳۵۶» اشتباهاً حذف نشود.
 */
const JAVAD_IMPORT_CRISIS_PATTERN = '/(?<![\d۰-۹])(123|1480|۱۲۳|۱۴۸۰)(?![\d۰-۹])/u';

/** آیا این بخش، بخش اورژانسی است که قفل می‌ماند؟ */
function javad_import_is_emergency(array $section, int $index): bool
{
    if ($index === 18) { return true; }   // بخش ۱۹ (صفر-پایه)
    $title = (string)($section['title'] ?? $section['heading'] ?? '');
    if (str_contains($title, 'اورژانس')) { return true; }
    $id = $section['id'] ?? null;
    return is_int($id) && $id === 19;
}

/**
 * آیا این بخش مجاز به approved شدن است؟
 * @return array{0:bool,1:string}  [مجاز؟, دلیل رد]
 */
function javad_import_may_approve(array $section, string $body, string $source): array
{
    $flag = $section['approved'] ?? false;
    if ($flag !== true) {
        return [false, 'مالک approved: true نداده'];
    }
    $declared = strtolower((string)($section['status'] ?? ''));
    foreach (['needs-owner-confirmation', 'insufficient-info', 'verified-needs-update', 'locked', 'pending'] as $bad) {
        if ($declared === $bad) {
            return [false, 'وضعیت اعلامی مالک: ' . $declared];
        }
    }
    if (trim($body) === '') {
        return [false, 'متن خالی است'];
    }
    if (trim($source) === '' || trim($source) === '—') {
        return [false, 'منبع ندارد'];
    }
    return [true, ''];
}

/** حذف سطرهای حاوی شمارهٔ اضطراری از متن. */
function javad_import_strip_crisis_lines(string $body): array
{
    // ابتدا ارقام فارسی/عربی را برای تطبیق یکدست می‌کنیم، ولی متن اصلی را
    // دست‌نخورده نگه می‌داریم — فقط تصمیم «حذف یا نگه‌داشتن» بر اساس نسخهٔ نرمال است.
    $kept = [];
    $removed = 0;
    foreach (preg_split('/\R/u', $body) ?: [] as $line) {
        $norm = javad_knowledge_normalize($line);
        if (preg_match(JAVAD_IMPORT_CRISIS_PATTERN, $norm) === 1) { $removed++; continue; }
        $kept[] = $line;
    }
    return [trim(implode("\n", $kept)), $removed];
}

/**
 * ساخت متن clinic.md از بستهٔ مالک.
 *
 * @param list<array<string,mixed>> $sections
 * @return array{markdown:string,sections:int,approved:int,warnings:list<string>}
 */
function javad_knowledge_import_build(array $sections): array
{
    $warnings = [];
    $out = "# بانک دانش دستیار جواد میربلوکی\n\n"
         . "> این فایل تنها منبع مجاز دستیار برای پرسش‌های اختصاصی کلینیک است.\n"
         . "> هر بخشی که «تأییدشده» نباشد به مدل نمی‌رسد.\n"
         . "> متن هر بخش، عیناً سخن مالک است.\n"
         . "\n"
         . "<!--\n"
         . "  راهنمای ویرایش — برای تیم کلینیک. عمداً داخل کامنت است تا پارسر\n"
         . "  و ویرایشگر آن را «بخش» نبینند. ویرایشگر باید دقیقاً ۲۰ کارت بدهد.\n\n"
         . "  • وضعیت: pending پیش‌فرض است؛ فقط approved به مدل می‌رسد.\n"
         . "  • بدون منبع، تأیید و بازیابی ممنوع است.\n"
         . "  • --- جداکنندهٔ سرسطر و متن است؛ پارسر فقط بعد از آن را می‌خواند.\n"
         . "  • بخش ۱۹ (شرایط اورژانسی) عمداً قفل است: شمارهٔ اضطراری فقط از\n"
         . "    lib/crisis-library.php می‌آید، هرگز از این فایل.\n"
         . "  • آمار، درصد بی‌منبع، وعدهٔ نتیجه و دادهٔ مراجع هرگز نوشته نشود.\n"
         . "-->\n\n"
         . "---\n\n";

    $count = 0;
    $approved = 0;

    foreach (array_values($sections) as $i => $section) {
        $count++;
        $title  = trim((string)($section['title'] ?? $section['heading'] ?? ('بخش ' . ($i + 1))));
        $source = trim((string)($section['source'] ?? ''));
        if ($source === '') { $source = '—'; }

        $text = $section['text'] ?? $section['body'] ?? '';
        if (is_array($text)) {
            $text = implode("\n", array_map(static function ($t) { return trim((string)$t); }, $text));
        }
        $body = trim((string)$text);

        [$body, $stripped] = javad_import_strip_crisis_lines($body);
        if ($stripped > 0) {
            $warnings[] = sprintf('«%s»: %d سطر حاوی شمارهٔ اضطراری حذف شد (آن شماره‌ها فقط از کتابخانهٔ بحران می‌آیند).', $title, $stripped);
        }

        if (javad_import_is_emergency($section, $i)) {
            if ($body !== '' || ($section['approved'] ?? false) === true) {
                $warnings[] = sprintf('«%s»: متن و تأیید نادیده گرفته شد — بخش اورژانسی همیشه قفل است.', $title);
            }
            $body = '';
            $status = 'pending';
            $source = '—';
        } else {
            [$ok, $why] = javad_import_may_approve($section, $body, $source);
            $status = $ok ? 'approved' : 'pending';
            if ($ok) {
                $approved++;
            } elseif (trim($body) !== '') {
                $warnings[] = sprintf('«%s»: محتوا ذخیره شد ولی تأیید نشد — %s.', $title, $why);
            }
        }

        $keywords = $section['keywords'] ?? [];
        if (is_array($keywords)) {
            $keywords = array_values(array_filter(array_map(static function ($k) { return trim((string)$k); }, $keywords), static function ($k) { return $k !== ''; }));
        } else {
            $keywords = [];
        }

        $out .= '## ' . $title . "\n";
        $out .= 'وضعیت: ' . $status . "\n";
        $out .= 'منبع: ' . $source . "\n";
        $out .= 'کلیدواژه: ' . implode('، ', $keywords) . "\n";
        $out .= "---\n";
        $out .= $body . "\n\n";
    }

    return [
        'markdown' => $out,
        'sections' => $count,
        'approved' => $approved,
        'warnings' => $warnings,
    ];
}

/** نرمال‌سازی ورودی JSON: چه آرایه باشد چه {'sections': [...]}. */
function javad_knowledge_import_normalize(mixed $json): array
{
    if (!is_array($json)) {
        return [];
    }
    if (isset($json['sections']) && is_array($json['sections'])) {
        return array_values($json['sections']);
    }
    $isList = array_keys($json) === range(0, count($json) - 1);
    if ($isList && count($json) > 0 && is_array($json[0])) {
        return array_values($json);
    }
    return [];
}
