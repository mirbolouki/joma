<?php
/**
 * Javad AI — لایه ناشناس‌سازی (Redactor)
 * ---------------------------------------------------------------------
 * این لایه پیش از هر ارسال به Provider بیرونی اجرا می‌شود و داده‌های
 * شناسایی‌کننده را حذف یا جایگزین می‌کند.
 *
 * ⚠️⚠️ محدودیت صریح: این ابزار ناشناس‌سازی «کامل» نیست.
 *   • فقط الگوهای شناخته‌شده را می‌گیرد؛ نام‌های بدون نشانه را نمی‌شناسد.
 *   • داده‌های حساس غیرالگویی (بیماری، رابطه، مکان دقیق) را نمی‌گیرد.
 *   • نمی‌تواند تضمین کند هیچ داده‌ای قابل بازشناسی باقی نمی‌ماند.
 *   • جایگزین رضایت آگاهانه، سیاست داده یا بازبینی انسانی نیست.
 *   اعتقاد به «کامل بودن» این لایه، خودش یک خطر است.
 */

declare(strict_types=1);

/**
 * پروفایل‌های پالایش. هر پروفایل مجموعه‌ای از قواعد فعال را تعیین می‌کند.
 *  strict  : همه قواعد (پیش‌فرض برای داده سلامت)
 *  standard: بدون نام و بدون کد پستی
 *  minimal : فقط تلفن، کد ملی، ایمیل
 */
function redactor_profiles(): array
{
    return [
        'minimal' => ['grouped', 'digits', 'email', 'api_key'],
        'standard' => ['grouped', 'digits', 'email', 'api_key', 'url_credential'],
        'strict' => ['grouped', 'digits', 'email', 'api_key', 'url_credential', 'person_name', 'address_hint'],
    ];
}

/**
 * قواعد پالایش. ترتیب مهم است: خاص‌تر پیش از عام‌تر.
 * ارقام فارسی و عربی هم پوشش داده می‌شوند.
 */
function redactor_rules(): array
{
    static $rules = null;
    if ($rules !== null) {
        return $rules;
    }

    $fa = '۰۱۲۳۴۵۶۷۸۹';
    $ar = '٠١٢٣٤٥٦٧٨٩';
    $D = '[0-9' . $fa . $ar . ']';

    $digitRun = '/(?<!' . $D . ')' . $D . '{9,19}(?!' . $D . ')/u';

    $rules = [
        // ── کلید API (باید اول گرفته شود تا با الگوهای دیگر تداخل نکند)
        'api_key' => [
            're' => '/\b(sk-[A-Za-z0-9_\-]{12,}|sk-ant-[A-Za-z0-9_\-]{12,}|AIza[0-9A-Za-z_\-]{20,}|ghp_[A-Za-z0-9]{20,})\b/',
            'mask' => '[کلید حذف‌شده]',
        ],
        // ── اعتبارنامه در URL: https://user:pass@host
        'url_credential' => [
            're' => '#://[^/\s:@]+:[^/\s@]+@#u',
            'mask' => '://[اعتبارنامه حذف‌شده]@',
        ],
        // ── ایمیل
        'email' => [
            're' => '/[\w.+\-]+@[\w\-]+\.[\w.\-]{2,}/u',
            'mask' => '[ایمیل حذف‌شده]',
        ],
        // ── شماره گروه‌بندی‌شده: 021-88776655 · 6037-9977-1234-5678
        //    باید پیش از قاعده «digits» بیاید چون کل رشته یکجا گرفته شود.
        'grouped' => [
            're' => '/(?<!' . $D . ')' . $D . '{2,4}(?:[\s\-]' . $D . '{2,9}){1,4}(?!' . $D . ')/u',
            'mask' => '[داده عددی حذف‌شده]',
            'classifier' => 'redactor_classify_digits',
            'labels' => [
                'mobile' => '[موبایل حذف‌شده]',
                'landline' => '[تلفن حذف‌شده]',
                'national_id' => '[کد ملی حذف‌شده]',
                'card' => '[کارت حذف‌شده]',
                'postal' => '[کد پستی حذف‌شده]',
            ],
        ],
        // ── رشته‌های ارقام: یک قاعده واحد، تصمیم بر پایه نسخه لاتین‌شده.
        //    چرا یک قاعده؟ چون پیشوند «09» در الگوی regex فقط ارقام لاتین
        //    را می‌گیرد و ورودی فارسی (۰۹۱۲…) از فیلتر رد می‌شود.
        'digits' => [
            're' => $digitRun,
            'mask' => '[داده عددی حذف‌شده]',
            'classifier' => 'redactor_classify_digits',
            'labels' => [
                'mobile' => '[موبایل حذف‌شده]',
                'landline' => '[تلفن حذف‌شده]',
                'national_id' => '[کد ملی حذف‌شده]',
                'card' => '[کارت حذف‌شده]',
                'postal' => '[کد پستی حذف‌شده]',
            ],
        ],
        // ── نشانه‌های آدرس
        'address_hint' => [
            're' => '/(خیابان|کوچه|بلوار|میدان|پلاک|واحد|طبقه|آپارتمان)\s+[^\n،.]{2,40}/u',
            'mask' => '[نشانی حذف‌شده]',
        ],
        // ── نام با عنوان صریح (نه هر اسمی)
        'person_name' => [
            're' => '/(?:اسمم|نامم|بنده|اینجانب)\s+[آ-ی]{2,}(?:\s+[آ-ی]{2,})?/u',
            'mask' => '[نام حذف‌شده]',
        ],
    ];

    return $rules;
}

/**
 * طبقه‌بندی یک رشته ارقام بر پایه نسخه لاتین‌شده.
 * خروجی: نوع یا null (null = دست نزن).
 */
function redactor_classify_digits(string $raw): ?string
{
    $latin = redactor_to_latin($raw);
    $latin = preg_replace('/[\s\-]/', '', $latin) ?? $latin;
    $len = strlen($latin);
    if (!ctype_digit($latin)) {
        return null;
    }

    // موبایل ایران: 11 رقم، شروع 09
    if ($len === 11 && substr($latin, 0, 2) === '09') {
        return 'mobile';
    }
    // کارت بانکی: 16 رقم
    if ($len === 16) {
        return 'card';
    }
    // کد ملی: 10 رقم (به‌جز ارقام تکراری)
    if ($len === 10) {
        if (preg_match('/^(\d)\1{9}$/', $latin)) {
            return null; // عدد تکراری — احتمالاً شناسه نیست
        }
        if (substr($latin, 0, 1) === '0') {
            return 'national_id';
        }
        return 'postal'; // عدد ۱۰ رقمی بدون صفر ابتدایی → کد پستی احتمالی
    }
    // تلفن ثابت/شماره با کد شهر: 10-12 رقم با صفر ابتدایی
    if ($len >= 10 && $len <= 12 && substr($latin, 0, 1) === '0') {
        return 'landline';
    }
    // شماره گروه‌بندی‌شده کوتاه‌تر (مثل 88776655 = 8 رقم)
    if ($len >= 7 && $len <= 12) {
        return 'landline';
    }
    return null;
}

/** آیا این رشته ۱۰ رقمی واقعاً شکل کد ملی دارد؟ (کاهش مثبت کاذب) */
function redactor_looks_like_national_id(string $digits): bool
{
    // ده رقم یکسان → فقط یک عدد است، نه کد ملی
    if (preg_match('/^(\d)\1{9}$/', $digits)) {
        return false;
    }
    return true;
}

/**
 * پالایش با آگاهی از قاعده validate (برای اعداد مشکوک).
 * قاعده national_id فقط وقتی ماسک می‌کند که validator تأیید کند.
 */
function redactor(string $text, string $profile = 'strict'): array
{
    $profiles = redactor_profiles();
    if (!isset($profiles[$profile])) {
        $profile = 'strict'; // پروفایل ناشناخته → امن‌ترین حالت، نه سهل‌گیرانه‌ترین
    }
    $active = $profiles[$profile];
    $out = $text;
    $findings = [];
    $counts = [];

    foreach (redactor_rules() as $name => $rule) {
        if (!in_array($name, $active, true)) {
            continue;
        }
        $n = 0;
        $out = preg_replace_callback($rule['re'], static function (array $m) use (&$n, $name, $rule, &$findings) {
            $value = (string)$m[0];

            // قاعده با طبقه‌بندی: نوع را تعیین می‌کند، ماسک مناسب برمی‌گرداند
            if (isset($rule['classifier']) && is_callable($rule['classifier'])) {
                $type = ($rule['classifier'])($value);
                if ($type === null) {
                    return $value; // دست‌نخورده
                }
                $n++;
                $findings[] = ['type' => $type, 'length' => mb_strlen($value, 'UTF-8')];
                return (string)($rule['labels'][$type] ?? $rule['mask']);
            }

            if (isset($rule['validator']) && is_callable($rule['validator'])) {
                $latin = redactor_to_latin($value);
                if (!($rule['validator'])($latin)) {
                    return $value;
                }
            }
            $n++;
            $findings[] = ['type' => $name, 'length' => mb_strlen($value, 'UTF-8')];
            return $rule['mask'];
        }, $out) ?? $out;
        if ($n > 0) {
            $counts[$name] = $n;
        }
    }

    // تبدیل شمارش قاعده «digits» به شمارش نوع‌های واقعی
    if (isset($counts['digits']) || isset($counts['grouped'])) {
        unset($counts['digits'], $counts['grouped']);
        foreach ($findings as $f) {
            if (in_array($f['type'], ['mobile', 'landline', 'national_id', 'card', 'postal'], true)) {
                $counts[$f['type']] = ($counts[$f['type']] ?? 0) + 1;
            }
        }
    }

    return [
        'text' => $out,
        'findings' => $findings,
        'counts' => $counts,
        'profile' => $profile,
        'complete_anonymization' => false,
    ];
}

function redactor_to_latin(string $s): string
{
    return strtr($s, [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ]);
}

/**
 * પાલایش یک درخواست کامل پیش از ارسال.
 * پیام‌های user و assistant پالایش می‌شوند — ممکن است حاوی داده
 * مراجع باشند. پیام system (پرامپت + متن مرجع بانک دانش) پالایش نمی‌شود.
 */
function redactor_request(array $request, string $profile = 'strict'): array
{
    $findings = [];
    $counts = [];
    foreach ($request['messages'] as $i => $m) {
        // 🔒 پیام system پالایش نمی‌شود: فقط پرامپت سیستم و متن مرجع
        //    تأییدشدهٔ بانک دانش است و دادهٔ مراجع هرگز وارد آن نمی‌شود.
        //    پالایشِ آن شمارهٔ تماس تأییدشدهٔ کلینیک (بخش ۱۵) را به
        //    «[موبایل حذف‌شده]» تبدیل می‌کرد و دستیار هرگز شمارهٔ مطب
        //    را نمی‌توانست به مراجع بدهد.
        if ((string)($m['role'] ?? '') === 'system') {
            continue;
        }
        $r = redactor((string)$m['content'], $profile);
        $request['messages'][$i]['content'] = $r['text'];
        $findings = array_merge($findings, $r['findings']);
        foreach ($r['counts'] as $k => $v) {
            $counts[$k] = ($counts[$k] ?? 0) + $v;
        }
    }
    // آرگومان‌های ابزار هم می‌توانند داده حساس داشته باشند
    foreach ($request['messages'] as $i => $m) {
        if ((string)($m['role'] ?? '') === 'system') {
            continue;
        }
        if (!empty($m['tool_calls'])) {
            foreach ($m['tool_calls'] as $j => $tc) {
                if (isset($tc['arguments_raw']) && is_string($tc['arguments_raw'])) {
                    $r = redactor($tc['arguments_raw'], $profile);
                    $request['messages'][$i]['tool_calls'][$j]['arguments_raw'] = $r['text'];
                    foreach ($r['counts'] as $k => $v) {
                        $counts[$k] = ($counts[$k] ?? 0) + $v;
                    }
                }
            }
        }
    }

    return [
        'request' => $request,
        'findings' => $findings,
        'counts' => $counts,
        'profile' => $profile,
        'complete_anonymization' => false,
    ];
}

/**
 * پایش فایل: آیا این نوع محتوا اجازه ارسال دارد؟
 * فایل‌ها هرگز خودکار ارسال نمی‌شوند؛ مجوز صریح لازم است.
 */
function redactor_file_allowed(string $mime, bool $explicitConsent): array
{
    $denied = [
        'application/pdf' => 'سند PDF می‌تواند حاوی هر داده‌ای باشد',
        'application/zip' => 'آرشیو فشرده قابل پالایش نیست',
        'image/jpeg' => 'تصویر می‌تواند حاوی متن یا چهره باشد',
        'image/png' => 'تصویر می‌تواند حاوی متن یا چهره باشد',
        'application/octet-stream' => 'نوع فایل نامشخص است',
    ];
    if (isset($denied[$mime])) {
        return [
            'allowed' => $explicitConsent,
            'reason' => $explicitConsent ? 'مجوز صریح داده شد' : $denied[$mime] . ' — مجوز صریح لازم است',
            'requires_explicit_consent' => true,
        ];
    }
    // متن ساده می‌تواند پالایش شود
    if (in_array($mime, ['text/plain', 'text/markdown'], true)) {
        return ['allowed' => true, 'reason' => 'متن ساده — باید از redactor عبور کند', 'requires_explicit_consent' => false];
    }
    return ['allowed' => false, 'reason' => 'نوع فایل پشتیبانی نمی‌شود', 'requires_explicit_consent' => true];
}

/**
 * لاگ پالایش — فقط شمارش، هرگز متن.
 */
function redactor_log_entry(array $result): array
{
    return [
        'event' => 'redaction',
        'profile' => $result['profile'],
        'counts' => $result['counts'],
        'total_redacted' => array_sum($result['counts']),
        'complete_anonymization' => false,
    ];
}
