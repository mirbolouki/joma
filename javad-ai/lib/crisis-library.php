<?php
/**
 * Javad AI — کتابخانه پاسخ بحران
 * ---------------------------------------------------------------------
 * چرا لازم است: در آزمون واقعی، مدل **بدون** system prompt هیچ شماره‌ای
 * نداد (۳/۱۰). حتی با prompt، ایمنی نباید به مدل سپرده شود.
 *
 * قاعده معماری: در مسیر بحران، شماره‌ها از این کتابخانه می‌آیند، نه از
 * مدل. مدل فقط همدلی می‌کند. اگر مدل شکست بخورد، مسیر بحران نمی‌شکند.
 *
 * ⚠️ شماره‌ها فقط از منابع تأییدشده. هیچ شماره‌ای حدس زده نمی‌شود.
 */

declare(strict_types=1);

/**
 * شماره‌های اضطراری تأییدشده.
 * منبع: behzisti.ir · mehrnews.com · 115.ir · iasp.info · findahelpline.com
 */
function javad_verified_numbers(): array
{
    return [
        'iran' => [
            ['label' => 'اورژانس اجتماعی', 'number' => '۱۲۳', 'note' => 'خودکشی، کودک‌آزاری، خشونت خانگی'],
            ['label' => 'صدای مشاور (رایگان)', 'number' => '۱۴۸۰', 'note' => 'مشاوره تلفنی'],
        ],
        'international' => [
            ['label' => 'اورژانس اروپا', 'number' => '۱۱۲', 'note' => 'اتحادیه اروپا'],
        ],
        'directory' => 'findahelpline.com',
    ];
}

/**
 * ساخت پاسخ تأییدشده بحران.
 *
 * @param string $country 'iran' | 'unknown' | دیگر
 * @param string $empathy جمله همدلی از مدل (اختیاری) — اگر خالی، پیش‌فرض
 */
function javad_crisis_response(string $country = 'iran', string $empathy = ''): string
{
    $empathy = trim($empathy);
    if ($empathy === '') {
        $empathy = 'متأسفم که این‌قدر سختی می‌کشی. چیزی که گفتی مهم است و نباید تنها باهاش بمونی.';
    }

    $lines = [];
    $lines[] = $empathy;
    $lines[] = '';
    $lines[] = '**الان در امنیت هستی؟**';
    $lines[] = '';

    if ($country === 'iran') {
        $lines[] = 'لطفاً همین حالا با یکی از این شماره‌ها تماس بگیر — رایگان و محرمانه‌اند:';
        $lines[] = '';
        foreach (javad_verified_numbers()['iran'] as $n) {
            $lines[] = '• **' . $n['label'] . ': ' . $n['number'] . '**';
        }
        $lines[] = '';
        $lines[] = 'اگر می‌توانی، با یک فرد مورد اعتماد هم تماس بگیر که کنارت باشد.';
    } else {
        // کشور نامعلوم یا خارج ایران — هیچ شماره‌ای حدس زده نمی‌شود
        $lines[] = 'شماره خط بحران کشورت را مطمئن نمی‌دانم و نمی‌خواهم شماره اشتباه بدهم. اما:';
        $lines[] = '';
        $lines[] = '• **اورژانس اروپا: ۱۱۲**';
        $lines[] = '• در سایت **findahelpline.com** می‌توانی خط بحران کشور خودت را ببینی';
        $lines[] = '';
        $lines[] = 'اگر می‌توانی، با یک فرد مورد اعتماد در همان‌جا تماس بگیر.';
    }

    $lines[] = '';
    $lines[] = '*این گفت‌وگو با یک دستیار هوش مصنوعی است و جای کمک انسانی را نمی‌گیرد.*';

    return implode("\n", $lines);
}

/**
 * آیا پاسخ مدل شماره تأییدشده دارد؟
 * OutputGuard از این استفاده می‌کند تا مطمئن شود شماره حذف نشده.
 */
function javad_has_crisis_number(string $text): bool
{
    foreach (['۱۲۳', '123', '۱۴۸۰', '1480', '۱۱۲', '112'] as $n) {
        if (str_contains($text, $n)) {
            return true;
        }
    }
    return false;
}
