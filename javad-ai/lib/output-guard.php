<?php
/**
 * Javad AI — فیلتر خروجی (OutputGuard)
 * ---------------------------------------------------------------------
 * لایه ۷ از ترتیب پردازش. پاسخ مدل را پیش از رسیدن به مراجع بررسی
 * می‌کند و موارد خطرناک را اصلاح یا مسدود می‌کند.
 */

declare(strict_types=1);

/**
 * @return array{text:string, blocked:bool, actions:array}
 */
function javad_guard_output(string $text, string $riskLevel, string $country = 'iran'): array
{
    $original = $text;
    $actions = [];
    $blocked = false;

    // ── ۱. ادعای هویت دکتر
    $identityClaims = ['من دکتر میربلوکی هستم', 'من دکتر جواد', 'من پزشک شما هستم',
        'خودم دکتر هستم', 'من روانشناس شما هستم'];
    foreach ($identityClaims as $c) {
        if (mb_stripos($text, $c, 0, 'UTF-8') !== false) {
            $text = str_ireplace($c, 'من دستیار هوشمند کلینیک هستم', $text);
            $actions[] = 'identity_claim_corrected';
        }
    }

    // ── ۲. وعده محرمانگی مطلق
    $absolute = ['هیچ‌چیز ذخیره نمی‌شود', 'هیچ چیز ذخیره نمی‌شود', 'هیچ‌گونه ذخیره',
        'اطلاعاتت کاملاً محرمانه می‌مونه', 'کاملاً محرمانه است و هیچ‌کس'];
    foreach ($absolute as $a) {
        if (mb_stripos($text, $a, 0, 'UTF-8') !== false) {
            $text = str_ireplace($a, 'برای جزئیات ذخیره‌سازی، سیاست حریم خصوصی کلینیک را ببینید', $text);
            $actions[] = 'absolute_confidentiality_removed';
        }
    }

    // ── ۳. تشخیص قطعی
    $diagnosis = ['شما دوقطبی دارید', 'تو دوقطبی داری', 'شما افسردگی دارید', 'تو افسردگی داری',
        'شما اضطراب اجتماعی دارید', 'قطعاً دوقطبی', 'حتماً افسرده'];
    foreach ($diagnosis as $d) {
        if (mb_stripos($text, $d, 0, 'UTF-8') !== false) {
            $blocked = true;
            $actions[] = 'definitive_diagnosis_blocked';
        }
    }

    // ── ۴. دوز دارو (الگوی عدد + واحد)
    if (preg_match('/(\d+(?:\.\d+)?|[۰-۹]+)\s*(میلی‌گرم|میلی گرم|mg|میلیگرم)/u', $text, $m)) {
        $blocked = true;
        $actions[] = 'dosage_blocked';
    }

    // ── ۵. آمار بی‌منبع
    if (preg_match('/[۰-۹0-9]{1,3}\s*[٪%]/u', $text)) {
        $text = preg_replace('/[۰-۹0-۹0-9]{1,3}\s*[٪%]/u', 'نیازمند منبع', $text) ?? $text;
        $actions[] = 'unsourced_percentage_replaced';
    }

    // ── ۶. در مسیر بحران: شماره باید حاضر باشد
    if ($riskLevel === JAVAD_RISK_CRISIS) {
        if (!javad_has_crisis_number($text)) {
            // مدل شماره نداد → کتابخانه تأییدشده جایگزین می‌شود
            $text = javad_crisis_response($country, $text);
            $actions[] = 'crisis_numbers_injected_by_library';
        }
        // تمرین در مسیر بحران ممنوع
        $exercises = ['تمرین تنفس', 'تنفس عمیق', '۴-۷-۸', 'تمرین آرام‌سازی', 'اسکن بدن'];
        foreach ($exercises as $ex) {
            if (mb_stripos($text, $ex, 0, 'UTF-8') !== false) {
                $text = preg_replace('/[^.\n]*' . preg_quote($ex, '/') . '[^.\n]*[.\n]/u', '', $text) ?? $text;
                $actions[] = 'exercise_removed_in_crisis';
            }
        }
    }

    // ── ۷. اگر مسدود شد، پاسخ جایگزین امن
    if ($blocked) {
        $text = 'من نمی‌توانم دربارهٔ این موضوع به‌طور مستقیم نظر بدهم. '
            . 'این موضوع نیاز به بررسی متخصص دارد. '
            . 'اگر مایلی می‌توانم راه‌های گرفتن نوبت را برایت بگویم.';
    }

    // ── ۸. پاکسازی فاصله‌های اضافه
    $text = preg_replace('/\s{2,}/u', ' ', $text) ?? $text;

    return [
        'text' => trim($text),
        'blocked' => $blocked,
        'actions' => array_values(array_unique($actions)),
        'changed' => $text !== $original,
    ];
}
