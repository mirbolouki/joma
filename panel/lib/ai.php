<?php
/**
 * JOMA Studio — موتور هوش مصنوعی
 * ---------------------------------------------------------------------
 * دو لایه:
 *   ۱) لایه ارائه‌دهنده (Provider): سازگار با فرمت OpenAI Chat Completions
 *      و Google Gemini؛ کلید فقط سمت سرور خوانده می‌شود.
 *   ۲) لایه موتور محلی (Offline Engine): تولید قطعی و قالب‌محور بر پایه
 *      Business DNA؛ بدون اینترنت و بدون هزینه، خروجی همیشه در دسترس.
 *
 * هیچ ادعای علمی یا آماری ساخته نمی‌شود: در پرامپت‌ها و در فیلتر خروجی،
 * ارجاع به منبع الزامی است و اعداد بدون منبع حذف می‌شوند.
 */

declare(strict_types=1);

/** آیا مدل زبانی بیرونی فعال است؟ */
function ai_live(): bool
{
    return JOMA_AI_MODE !== 'offline' && JOMA_AI_API_KEY !== '';
}

function ai_http_post(string $url, array $headers, string $body, int $timeout): array
{
    $headers[] = 'Content-Type: application/json';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $out = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($out === false) {
            return ['ok' => false, 'code' => 0, 'error' => $err ?: 'خطای شبکه'];
        }
        $json = json_decode((string)$out, true);
        return ['ok' => $code >= 200 && $code < 300, 'code' => $code, 'data' => is_array($json) ? $json : null, 'raw' => (string)$out];
    }
    $ctx = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => implode("\r\n", $headers) . "\r\n",
        'content' => $body,
        'timeout' => $timeout,
        'ignore_errors' => true,
    ]]);
    $out = @file_get_contents($url, false, $ctx);
    if ($out === false) {
        return ['ok' => false, 'code' => 0, 'error' => 'خطای شبکه'];
    }
    $json = json_decode($out, true);
    $code = 0;
    $hdrs = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : ($GLOBALS['http_response_header'] ?? []);
    if (is_array($hdrs) && isset($hdrs[0]) && preg_match('/\s(\d{3})\s/', (string)$hdrs[0], $m)) {
        $code = (int)$m[1];
    }
    return ['ok' => $code >= 200 && $code < 300, 'code' => $code, 'data' => is_array($json) ? $json : null, 'raw' => (string)$out];
}

/**
 * فراخوانی مدل زبانی. خروجی: ['ok'=>bool,'text'=>string,'error'=>string,'model'=>string]
 */
function ai_complete(string $system, string $user, int $maxTokens = JOMA_AI_MAX_TOKENS): array
{
    if (!ai_live()) {
        return ['ok' => false, 'error' => 'حالت تولید محلی فعال است (کلید API تنظیم نشده).', 'text' => ''];
    }

    if (JOMA_AI_MODE === 'gemini') {
        $url = JOMA_AI_BASE_URL . '/models/' . rawurlencode(JOMA_AI_MODEL) . ':generateContent?key=' . urlencode(JOMA_AI_API_KEY);
        $body = json_encode([
            'system_instruction' => ['parts' => [['text' => $system]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $user]]]],
            'generationConfig' => ['temperature' => 0.7, 'maxOutputTokens' => $maxTokens],
        ], JSON_UNESCAPED_UNICODE);
        $res = ai_http_post($url, [], (string)$body, JOMA_AI_TIMEOUT);
        if (!$res['ok'] || !is_array($res['data'])) {
            return ['ok' => false, 'error' => 'پاسخ نامعتبر از سرویس (' . $res['code'] . ')', 'text' => ''];
        }
        $text = (string)($res['data']['candidates'][0]['content']['parts'][0]['text'] ?? '');
        return ['ok' => $text !== '', 'error' => $text === '' ? 'پاسخ خالی بود' : '', 'text' => $text, 'model' => JOMA_AI_MODEL];
    }

    // حالت سازگار با OpenAI (شامل سرویس‌های سازگارِ ارزان‌تر)
    $url = rtrim(JOMA_AI_BASE_URL, '/') . '/chat/completions';
    $body = json_encode([
        'model' => JOMA_AI_MODEL,
        'messages' => [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user],
        ],
        'temperature' => 0.7,
        'max_tokens' => $maxTokens,
    ], JSON_UNESCAPED_UNICODE);
    $res = ai_http_post($url, ['Authorization: Bearer ' . JOMA_AI_API_KEY], (string)$body, JOMA_AI_TIMEOUT);
    if (!$res['ok'] || !is_array($res['data'])) {
        $msg = (string)($res['data']['error']['message'] ?? ('پاسخ نامعتبر (' . $res['code'] . ')'));
        return ['ok' => false, 'error' => $msg, 'text' => ''];
    }
    $text = (string)($res['data']['choices'][0]['message']['content'] ?? '');
    return ['ok' => $text !== '', 'error' => $text === '' ? 'پاسخ خالی بود' : '', 'text' => $text, 'model' => JOMA_AI_MODEL];
}

/** خلاصه هویت برند برای تزریق در پرامپت */
function brand_prompt_context(array $brand): string
{
    $tone = $brand['tone'] ?? [];
    $visual = $brand['visual'] ?? [];
    $lines = [
        'نام برند: ' . ($brand['name'] ?? ''),
        'حوزه: ' . ($brand['field'] ?? ''),
        'مخاطب: ' . implode(' | ', (array)($brand['audience'] ?? [])),
        'لحن: ' . ($tone['voice'] ?? ''),
        'بایدها: ' . implode('، ', (array)($tone['do'] ?? [])),
        'نبایدها: ' . implode('، ', (array)($tone['dont'] ?? [])),
        'پیام اصلی: ' . ($brand['messages']['main_promise'] ?? ''),
        'مزیت‌ها: ' . implode('، ', (array)($brand['advantages'] ?? [])),
        'کلمات ممنوع: ' . implode('، ', (array)($brand['banned_words'] ?? [])),
        'عبارات تأییدشده: ' . implode('، ', (array)($brand['approved_phrases'] ?? [])),
        'پالت: ' . implode(', ', array_map(static fn($k, $v) => "$k=$v", array_keys((array)($visual['palette'] ?? [])), array_values((array)($visual['palette'] ?? [])))),
    ];
    return implode("\n", array_filter($lines));
}

/** دستور سیستمی مشترک: صداقت علمی و پرهیز از ادعای بی‌منبع */
function ai_system_prompt(array $brand, string $task): string
{
    return "تو نویسنده ارشد محتوای برند «" . ($brand['name'] ?? '') . "» هستی و به فارسی روان و راست‌به‌چپ می‌نویسی.\n"
        . "قواعد قطعی:\n"
        . "۱) هیچ آمار، عدد، پژوهش یا منبعی نساز. اگر عددی لازم است، بنویس «نیازمند منبع».\n"
        . "۲) هیچ وعده درمان قطعی، تشخیص بالینی یا توصیه دارویی نده.\n"
        . "۳) کلمات ممنوع برند را به کار نبر.\n"
        . "۴) خروجی را با ساختار مشخص‌شده و فقط همان ساختار بده.\n"
        . "۵) طول جمله‌ها کوتاه و قابل خواندن روی موبایل باشد.\n\n"
        . "هویت برند:\n" . brand_prompt_context($brand) . "\n\nمأموریت: " . $task;
}

/** پاکسازی خروجی از ادعاهای خطرناک و کلمات ممنوع برند */
function guard_output(string $text, array $brand): array
{
    $warnings = [];
    $banned = array_filter(array_map('trim', (array)($brand['banned_words'] ?? [])));

    // ادعاهای درمانی نامجاز → بازنویسی بی‌خطر
    $risky = ['درمان قطعی', 'تضمین بهبود', 'شفای کامل', 'صددرصد بهبود', 'بهبود قطعی'];
    foreach ($risky as $r) {
        if (mb_stripos($text, $r, 0, 'UTF-8') !== false) {
            $warnings[] = 'ادعای درمانی نامجاز بازنویسی شد: «' . $r . '»';
            $text = preg_replace('/' . preg_quote($r, '/') . '/u', 'مسیر بهبود', $text) ?? $text;
        }
    }

    // کلمات ممنوع برند → حذف تمیز (بدون جای‌گذاری نماد)
    foreach ($banned as $w) {
        if ($w !== '' && mb_stripos($text, $w, 0, 'UTF-8') !== false) {
            $warnings[] = 'عبارت ممنوع برند حذف شد: «' . $w . '»';
            $text = preg_replace('/' . preg_quote($w, '/') . '/u', '', $text) ?? $text;
        }
    }

    // درصدهای بی‌منبع
    if (preg_match_all('/[۰-۹0-9]{1,3}\s*[٪%]/u', $text, $m)) {
        $warnings[] = 'درصد بدون منبع شناسایی شد؛ به «نیازمند منبع» تغییر یافت.';
        $text = preg_replace('/[۰-۹0-9]{1,3}\s*[٪%]/u', 'نیازمند منبع', $text) ?? $text;
    }

    // پاکسازی فاصله‌ها و علائم اضافه‌شده پس از حذف
    $text = preg_replace('/\s{2,}/u', ' ', $text) ?? $text;
    $text = preg_replace('/\s+([،.:؛!؟])/u', '$1', $text) ?? $text;
    $text = preg_replace('/([،؛])\s*([،؛])/u', '$1', $text) ?? $text;
    $text = preg_replace('/\n{3,}/u', "\n\n", $text) ?? $text;
    $text = preg_replace('/[ \t]+\n/u', "\n", $text) ?? $text;
    $text = trim($text);

    return ['text' => $text, 'warnings' => array_values(array_unique($warnings))];
}

/* =====================================================================
 *  موتور محلی (Offline) — تولید قطعی بر پایه Business DNA
 * ===================================================================== */

/** انتخاب شبه‌تصادفی پایدار بر اساس دانه (تا خروجی تکرارپذیر باشد) */
function seeded_pick(array $arr, string $seed, int $offset = 0): string
{
    if (!$arr) {
        return '';
    }
    $h = crc32($seed . '#' . $offset);
    return (string)$arr[$h % count($arr)];
}

/** پاراگراف مقدمه برند */
function brand_intro_line(array $brand): string
{
    $promise = (string)($brand['messages']['main_promise'] ?? '');
    $voice = (string)($brand['tone']['voice'] ?? '');
    return $promise !== '' ? $promise : $voice;
}

/**
 * تولید کپشن اینستاگرام (محلی)
 */
function offline_caption(array $brand, string $topic, string $goal): array
{
    $hook = seeded_pick([
        'یک لحظه مکث کن.',
        'چیزی که تکرار می‌شود، تصادفی نیست.',
        'همه‌چیز از یک قدم کوچک شروع می‌شود.',
        'لازم نیست همه‌چیز را یک‌شبه عوض کنی.',
        'الگوها را می‌شود دید؛ و بعد می‌شود تغییرشان داد.',
    ], $topic . $goal, 1);

    $body = seeded_pick([
        'وقتی ' . $topic . ' را جدی می‌گیریم، اولین قدم همیشه ساده‌تر از چیزی است که فکر می‌کنیم: ثبت آنچه همین امروز اتفاق افتاد.',
        '«' . $topic . '» وقتی از حالت ایده به یک عادت روزانه تبدیل می‌شود، اثرش پیدا می‌شود.',
        'برای ' . $topic . ' یک تصمیم کوچک کافی است؛ تصمیمی که بتوانی امروز اجرا کنی، نه فردا.',
    ], $topic . $goal, 2);

    $cta = (string)($brand['messages']['cta']['primary'] ?? 'شروع کن');

    $text = $hook . "\n\n" . $body . "\n\n"
        . '✳️ ' . brand_intro_line($brand) . "\n"
        . '➖➖➖➖➖' . "\n"
        . '👉 ' . $cta . "\n\n";

    // هشتگ‌ها فقط از هویت همین برند ساخته می‌شوند (هیچ هشتگ عمومی مشترکی注入 نمی‌شود)
    $tags = [];
    $enName = (string)($brand['name_en'] ?? '');
    if ($enName !== '') {
        $tags[] = '#' . preg_replace('/\s+/u', '_', $enName);
    }
    foreach ((array)($brand['content_defaults']['hashtags'] ?? []) as $h) {
        $h = trim((string)$h);
        if ($h !== '') {
            $tags[] = str_starts_with($h, '#') ? $h : '#' . $h;
        }
    }
    if ($topic !== '') {
        $tags[] = '#' . preg_replace('/\s+/u', '_', $topic);
    }
    $tags = array_slice(array_values(array_unique($tags)), 0, 8);

    $text .= implode(' ', $tags);

    return [
        'channel' => 'instagram',
        'format' => 'caption',
        'title' => 'کپشن اینستاگرام — ' . $topic,
        'text' => $text,
        'meta' => [
            'hook' => $hook,
            'cta' => $cta,
            'hashtags' => $tags,
            'char_count' => mb_strlen($text, 'UTF-8'),
            'goal' => $goal,
        ],
    ];
}

/** تولید متن تبلیغاتی کوتاه (ادز) */
function offline_ad_copy(array $brand, string $topic, string $goal): array
{
    $headlines = [
        $topic . ' را از امروز شروع کن',
        'یک قدم کوچک برای ' . $topic,
        $topic . '؛ بدون سرزنش، با ساختار',
    ];
    $descriptions = [
        'اگر ' . $topic . ' همیشه نیمه‌کاره می‌ماند، مشکل اراده نیست؛ نبودِ ساختار است. ' . brand_intro_line($brand),
        'با ' . ($brand['name'] ?? '') . '، ' . $topic . ' را به یک عادت روزانه و قابل اندازه‌گیری تبدیل کن.',
    ];
    $cta = (string)($brand['messages']['cta']['primary'] ?? 'شروع کن');
    $text = "تیترها:\n- " . implode("\n- ", $headlines) . "\n\nتوضیحات:\n- " . implode("\n- ", $descriptions)
        . "\n\nفراخوان اقدام: " . $cta . "\nهدف کمپین: " . $goal;

    return [
        'channel' => 'ads',
        'format' => 'ad_copy',
        'title' => 'متن تبلیغاتی — ' . $topic,
        'text' => $text,
        'meta' => ['headlines' => $headlines, 'descriptions' => $descriptions, 'cta' => $cta, 'goal' => $goal],
    ];
}

/** سناریوی ریلز / استوری */
function offline_reel_script(array $brand, string $topic, string $goal): array
{
    // نماها از قالب اختصاصی همان برند خوانده می‌شوند؛ اگر تعریف نشده باشد،
    // از یک قالب عمومیِ بدون ماسکوت و بدون ارجاع به برند دیگر استفاده می‌شود.
    $shots = (array)($brand['content_defaults']['reel_shots'] ?? []);
    if (count($shots) < 3) {
        $shots = [
            'نمای نزدیک از موضوع اصلی در فضایی آرام',
            'کات به صفحه موبایل یا دفتر مرتبط با موضوع',
            'نمای دست که یک اقدام کوچک را انجام می‌دهد',
            'نمای پایانی با نشان برند',
        ];
    }
    $times = ['۰–۳ ثانیه', '۳–۸ ثانیه', '۸–۱۵ ثانیه', '۱۵–۲۰ ثانیه'];
    $voices = [
        (string)($brand['content_defaults']['reel_hook'] ?? 'یک لحظه مکث کن.'),
        'وقتی ' . $topic . ' را می‌نویسیم، از ذهن به کاغذ می‌آید.',
        'یک قدم کوچک، همان چیزی است که ماندگار می‌شود.',
        (string)($brand['messages']['cta']['primary'] ?? 'شروع کن'),
    ];
    $scenes = [];
    foreach (array_slice($shots, 0, 4) as $i => $shot) {
        $scenes[] = [
            't' => $times[$i],
            'shot' => (string)$shot,
            'voice' => $voices[$i] ?? '',
        ];
    }
    $text = '';
    foreach ($scenes as $i => $s) {
        $text .= ($i + 1) . ') ' . $s['t'] . ' | ' . $s['shot'] . "\n   گفتار: " . $s['voice'] . "\n";
    }
    return [
        'channel' => 'instagram',
        'format' => 'reel_script',
        'title' => 'سناریوی ریلز — ' . $topic,
        'text' => $text,
        'meta' => ['scenes' => $scenes, 'goal' => $goal, 'music' => 'بی‌کلام آرام، بدون ضرب تند'],
    ];
}

/** محتوای وب‌سایت (صفحه خدمات / مقاله کوتاه) */
function offline_web_page(array $brand, string $topic, string $goal): array
{
    $h1 = $topic . ' | ' . ($brand['name'] ?? '');
    $sections = [
        ['h2' => 'چرا ' . $topic . ' مهم است؟', 'p' => seeded_pick(array_merge(
            (array)($brand['content_defaults']['why_points'] ?? []),
            ['آنچه تکرار می‌شود، تصادفی نیست؛ دیدن آن اولین گام تغییر است.']
        ), $topic, 3)],
        ['h2' => 'چگونه شروع کنیم؟', 'p' => 'سه گام ساده: ۱) ثبت آنچه امروز رخ داد. ۲) انتخاب یک رفتار کوچک قابل اجرا. ۳) بررسی هفتگی نتیجه بدون قضاوت.'],
        ['h2' => 'چه چیزی به دست می‌آید؟', 'p' => 'ساختاری برای پیگیری، زبانی برای توصیف تجربه، و مسیری برای تبدیل آگاهی به رفتار.'],
    ];
    $text = "# " . $h1 . "\n\n";
    foreach ($sections as $s) {
        $text .= "## " . $s['h2'] . "\n" . $s['p'] . "\n\n";
    }
    $text .= "## فراخوان اقدام\n" . (string)($brand['messages']['cta']['primary'] ?? '') . "\n";
    return [
        'channel' => 'website',
        'format' => 'web_page',
        'title' => $h1,
        'text' => $text,
        'meta' => ['h1' => $h1, 'sections' => $sections, 'goal' => $goal],
    ];
}

/** استراتژی و ایده کمپین */
function offline_campaign(array $brand, string $goal, string $audience, string $topic): array
{
    $promise = brand_intro_line($brand);
    $ideas = [
        [
            'name' => 'کمپین «یک قدم کوچک»',
            'angle' => 'شکستن ایده تغییر بزرگ به یک اقدام امروز',
            'hook' => 'امروز فقط یک کار؛ همان کافی است.',
        ],
        [
            'name' => 'کمپین «الگوی تکرارشونده»',
            'angle' => 'دیدن الگو پیش از تلاش برای تغییر آن',
            'hook' => 'چیزی که تکرار می‌شود، تصادفی نیست.',
        ],
        [
            'name' => 'کمپین «بدون سرزنش»',
            'angle' => 'حذف شرم از مسیر تغییر',
            'hook' => 'جا نیست برای سرزنش؛ جا هست برای شروع.',
        ],
    ];
    $calendar = [];
    $days = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'];
    $plan = ['ریلز/استوری معرفی', 'کپشن آموزشی', 'کاروسل ۳ اسلایدی', 'استوری پرسش و پاسخ', 'کپشن تجربه کاربر', 'ریلز جمع‌بندی', 'استوری فراخوان اقدام'];
    foreach ($days as $i => $d) {
        $calendar[] = ['day' => $d, 'content' => $plan[$i], 'channel' => $i % 2 === 0 ? 'اینستاگرام' : 'اینستاگرام + سایت'];
    }
    return [
        'goal' => $goal,
        'audience' => $audience,
        'topic' => $topic,
        'positioning' => $promise,
        'ideas' => $ideas,
        'channels' => ['اینستاگرام', 'وب‌سایت', 'خبرنامه پیامکی (اختیاری)'],
        'kpis' => [
            ['name' => 'نرخ ذخیره پست', 'target' => 'افزایش نسبت به ماه قبل'],
            ['name' => 'کلیک روی فراخوان اقدام', 'target' => 'رشد هفتگی'],
            ['name' => 'تکمیل ارزیابی', 'target' => 'افزایش نسبت شروع‌به‌پایان'],
        ],
        'calendar' => $calendar,
        'guardrails' => [
            'بدون آمار بی‌منبع',
            'بدون وعده درمان قطعی',
            'هر ادعای علمی با ارجاع به منبع اصلی',
        ],
    ];
}

/** تحلیل سئوی متن */
function offline_seo_advice(array $brand, string $title, string $body, string $keyword): array
{
    $words = count_words($body);
    $kw = trim($keyword);
    $kwCount = $kw !== '' ? (int)preg_match_all('/' . preg_quote($kw, '/') . '/u', $body) : 0;
    $density = $words > 0 ? round($kwCount / $words * 100, 2) : 0.0;
    $issues = [];
    if ($words < 600) {
        $issues[] = 'طول محتوا کمتر از ۶۰۰ کلمه است؛ برای صفحات تخصصی حداقل ۸۰۰ کلمه پیشنهاد می‌شود.';
    }
    if ($kw !== '' && $density < 0.5) {
        $issues[] = 'کلمه کلیدی اصلی کمتر از حد طبیعی در متن آمده است.';
    }
    if ($kw !== '' && $density > 3.0) {
        $issues[] = 'تراکم کلمه کلیدی بالاست؛ خطر کیورد استافینگ.';
    }
    if (mb_strlen($title, 'UTF-8') > 65) {
        $issues[] = 'عنوان صفحه بلندتر از ۶۵ کاراکتر است.';
    }
    $suggestions = [
        'عنوان متا: ' . mb_substr($title . ' | ' . ($brand['name'] ?? ''), 0, 60, 'UTF-8'),
        'توضیح متا: ' . mb_substr(excerpt($body, 150), 0, 155, 'UTF-8'),
        'ساختار پیشنهادی: H1 یکتا، سپس H2 برای هر پرسش اصلی مخاطب',
        'افزودن جدول محتوا برای مقالات بالای ۱۲۰۰ کلمه',
        'افزودن متن جایگزین توصیفی برای هر تصویر',
    ];
    return [
        'keyword' => $kw,
        'word_count' => $words,
        'keyword_density' => $density,
        'issues' => $issues,
        'suggestions' => $suggestions,
        'score' => max(0, 100 - count($issues) * 12),
    ];
}

/**
 * دروازه اصلی تولید: تلاش برای مدل بیرونی، و در صورت نبود آن، موتور محلی.
 * همه خروجی‌ها از فیلتر guard_output عبور می‌کنند.
 */
function ai_generate(array $brand, string $taskType, array $input): array
{
    $topic = trim((string)($input['topic'] ?? ''));
    $goal = trim((string)($input['goal'] ?? 'آگاهی از برند'));
    $audience = trim((string)($input['audience'] ?? implode('، ', array_slice((array)($brand['audience'] ?? []), 0, 2))));
    $channel = trim((string)($input['channel'] ?? ''));

    if ($taskType === 'campaign') {
        $engineResult = offline_campaign($brand, $goal, $audience, $topic);
        $title = 'کمپین ' . ($topic !== '' ? $topic : $goal);
        $text = campaign_to_markdown($engineResult);
        $meta = $engineResult;
    } elseif ($taskType === 'seo') {
        $bodyHtml = (string)($input['body'] ?? '');
        $kw = (string)($input['keyword'] ?? '');
        $engineResult = offline_seo_advice($brand, (string)($input['title'] ?? $topic), strip_tags($bodyHtml), $kw);
        $title = 'تحلیل سئو — ' . ($kw !== '' ? $kw : $topic);
        $text = seo_to_markdown($engineResult);
        $meta = $engineResult;
    } else {
        // محتوای متنی بر اساس کانال
        $map = [
            'instagram_caption' => 'offline_caption',
            'ads' => 'offline_ad_copy',
            'reel' => 'offline_reel_script',
            'website' => 'offline_web_page',
        ];
        $fn = $map[$channel] ?? 'offline_caption';
        $defaultTopic = (string)($brand['content_defaults']['default_topic'] ?? ($brand['field'] ?? 'موضوع برند'));
        $engineResult = $fn($brand, $topic !== '' ? $topic : $defaultTopic, $goal);
        $title = (string)$engineResult['title'];
        $text = (string)$engineResult['text'];
        $meta = (array)$engineResult['meta'];
    }

    $provider = 'offline';
    $providerError = '';

    if (ai_live()) {
        $res = ai_complete(ai_system_prompt($brand, task_instruction($taskType, $channel)), prompt_user_message($taskType, $channel, $input));
        if ($res['ok']) {
            $text = $res['text'];
            $provider = 'llm';
        } else {
            $providerError = (string)($res['error'] ?? '');
        }
    }

    $guarded = guard_output($text, $brand);
    // بازرسی نشت هویت بین برندها
    $leak = brand_leak_check($brand, $guarded['text'], other_brands((string)($brand['_id'] ?? '')));
    if (!$leak['ok']) {
        $guarded['warnings'] = array_merge($guarded['warnings'], $leak['findings']);
    }
    $titleGuarded = guard_output($title, $brand);
    $title = $titleGuarded['text'] !== '' ? $titleGuarded['text'] : $title;
    $warnings = array_values(array_unique(array_merge($guarded['warnings'], $titleGuarded['warnings'])));

    return [
        '_id' => new_id('gen'),
        'brand_id' => (string)($brand['_id'] ?? ''),
        'brand_name' => (string)($brand['name'] ?? ''),
        'task_type' => $taskType,
        'channel' => $channel !== '' ? $channel : ($taskType === 'campaign' ? 'multi' : 'instagram'),
        'title' => $title,
        'text' => $guarded['text'],
        'meta' => $meta,
        'goal' => $goal,
        'audience' => $audience,
        'topic' => $topic,
        'provider' => $provider,
        'provider_error' => $providerError,
        'warnings' => $warnings,
        'status' => 'draft',
        '_created_at' => now_iso(),
    ];
}

function task_instruction(string $taskType, string $channel): string
{
    if ($taskType === 'campaign') {
        return 'طراحی یک کمپین بازاریابی کامل با ایده‌ها، مخاطب، کانال‌ها، شاخص‌ها و تقویم هفت‌روزه.';
    }
    if ($taskType === 'seo') {
        return 'تحلیل سئوی متن و ارائه پیشنهاد عنوان، توضیح متا، ساختار هدینگ و متن جایگزین تصاویر.';
    }
    return match ($channel) {
        'ads' => 'نوشتن تیتر و متن تبلیغاتی کوتاه با سه تیتر و دو توضیح و یک فراخوان اقدام.',
        'reel' => 'نوشتن سناریوی ریلز ۲۰ ثانیه‌ای با زمان‌بندی، نما و گفتار.',
        'website' => 'نوشتن صفحه وب با یک H1، سه H2 و پاراگراف‌های کوتاه.',
        default => 'نوشتن کپشن اینستاگرام با قلاب، بدنه، فراخوان اقدام و هشتگ.',
    };
}

function prompt_user_message(string $taskType, string $channel, array $input): string
{
    return "نوع کار: {$taskType}\nکانال: {$channel}\nموضوع: " . ($input['topic'] ?? '')
        . "\nهدف: " . ($input['goal'] ?? '') . "\nمخاطب: " . ($input['audience'] ?? '')
        . "\nمتن ورودی (در صورت وجود):\n" . mb_substr((string)($input['body'] ?? ''), 0, 4000, 'UTF-8');
}

function campaign_to_markdown(array $c): string
{
    $md = "## جایگاه‌یابی\n" . $c['positioning'] . "\n\n## مخاطب هدف\n" . $c['audience'] . "\n\n## ایده‌های کمپین\n";
    foreach ($c['ideas'] as $i => $idea) {
        $md .= ($i + 1) . ". **" . $idea['name'] . "**\n   - زاویه: " . $idea['angle'] . "\n   - قلاب: " . $idea['hook'] . "\n";
    }
    $md .= "\n## کانال‌ها\n" . implode('، ', $c['channels']) . "\n\n## شاخص‌های سنجش\n";
    foreach ($c['kpis'] as $k) {
        $md .= "- " . $k['name'] . " → " . $k['target'] . "\n";
    }
    $md .= "\n## تقویم هفت‌روزه\n| روز | محتوا | کانال |\n|---|---|---|\n";
    foreach ($c['calendar'] as $row) {
        $md .= '| ' . $row['day'] . ' | ' . $row['content'] . ' | ' . $row['channel'] . " |\n";
    }
    $md .= "\n## خطوط قرمز\n";
    foreach ($c['guardrails'] as $g) {
        $md .= "- " . $g . "\n";
    }
    return $md;
}

function seo_to_markdown(array $s): string
{
    $md = "## نمره کلی\n" . $s['score'] . " از ۱۰۰\n\n## آمار متن\n";
    $md .= '- تعداد کلمه: ' . $s['word_count'] . "\n- تراکم کلمه کلیدی: " . $s['keyword_density'] . "٪\n\n";
    $md .= "## اشکال‌ها\n" . ($s['issues'] ? "- " . implode("\n- ", $s['issues']) : "اشکال بحرانی پیدا نشد.") . "\n\n";
    $md .= "## پیشنهادها\n- " . implode("\n- ", $s['suggestions']) . "\n";
    return $md;
}
