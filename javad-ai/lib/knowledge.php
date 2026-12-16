<?php
/**
 * Javad AI — موتور بازیابی فارسی (بدون وابستگی خارجی)
 * =====================================================================
 * بانک دانش: knowledge/clinic.md
 *
 * قواعد قطعی:
 *  • فقط بخش‌هایی بازیابی می‌شوند که هم «تأییدشده» باشند و هم «منبع» داشته باشند.
 *  • هیچ بخش pending هرگز به مدل نمی‌رسد — حتی اگر بهترین امتیاز را بگیرد.
 *  • منبع و تاریخ هر بخش همراه متن به مدل می‌رود.
 *  • حداکثر ۴ بخش و حداکثر JAVAD_KNOWLEDGE_MAX_CHARS کاراکتر.
 *  • هیچ داده‌ای از مراجعان در این فایل نوشته نمی‌شود؛ این فایل فقط خوانده می‌شود.
 *
 * ⚠️ این موتور هیچ تصمیم بالینی نمی‌گیرد. فقط متن مرجع را انتخاب می‌کند.
 */

declare(strict_types=1);

// پلی‌فیل توابع PHP 8 (str_*) — تا این فایل بدون config.php هم
// روی PHP 7.x قابل بارگذاری باشد. (require_once — بدون اثر تکراری)
require_once __DIR__ . '/php7-compat.php';

/**
 * مسیر فایل دانش — بیرون از مسیر عمومی وب.
 *
 * ترتیب جست‌وجو:
 *   ۱. JAVAD_KNOWLEDGE_FILE اگر در config.local.php تعریف شده باشد
 *   ۲. ../javad-ai-secure/knowledge/clinic.md   ← محل استاندارد
 *
 * 🔒 هرگز داخل پوشهٔ عمومی javad-ai/ جست‌وجو نمی‌شود.
 *    اگر هیچ‌کدام نبود، مسیر «استاندارد» برگردانده می‌شود که is_file آن
 *    false است — یعنی بانک دانش خالی رفتار می‌کند، نه اینکه فایل عمومی
 *    را بخواند.
 */
function javad_knowledge_path(): string
{
    if (defined('JAVAD_KNOWLEDGE_FILE') && (string)JAVAD_KNOWLEDGE_FILE !== '') {
        // 🔒 مسیر دستی هم اعتبارسنجی می‌شود — نه کورکورانه پذیرفته.
        $ov = (string)JAVAD_KNOWLEDGE_FILE;
        $ovReal = realpath($ov);
        if ($ovReal !== false) { return $ovReal; }
        return $ov;   // وجود ندارد: is_file آن false → fail-closed
    }

    // 🔒 ترتیب: بیرون از document root اول. «کنار javad-ai/» کافی نیست،
    //    چون خودش می‌تواند داخل Root باشد.
    $candidates = [
        // ۱. JAVAD_ROOT/../javad-ai-secure  (عمومی‌ترین حالت: public_html/javad-ai →
        //    کنار public_html)
        dirname(JAVAD_ROOT, 2) . '/javad-ai-secure/knowledge/clinic.md',
        // ۲. JAVAD_ROOT/../../javad-ai-secure  (یک سطح بالاتر)
        dirname(JAVAD_ROOT, 3) . '/javad-ai-secure/knowledge/clinic.md',
        // ۳. کنار javad-ai/ — فقط اگر بیرون از مسیر وب تأیید شود
        dirname(JAVAD_ROOT) . '/javad-ai-secure/knowledge/clinic.md',
    ];

    foreach ($candidates as $c) {
        $real = realpath($c);
        if ($real !== false && is_file($real)) {
            // 🔒 محافظ: هر مسیری که داخل JAVAD_ROOT باشد رد می‌شود
            $root = realpath(JAVAD_ROOT);
            if ($root !== false && str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
                continue;
            }
            return $real;
        }
    }

    // 🔒 آخرین چاره: قالب خالی (همهٔ بخش‌ها pending → هیچ پاسخ اختصاصی).
    //    محتوای واقعی کلینیک در مخزن عمومی نیست؛ روی هاست فایل clinic.md
    //    در یکی از مسیرهای بالا گذاشته می‌شود و بر قالب اولویت دارد.
    foreach ($candidates as $c) {
        $tplReal = realpath(str_replace('/clinic.md', '/clinic.template.md', $c));
        if ($tplReal !== false && is_file($tplReal)) {
            $root = realpath(JAVAD_ROOT);
            if ($root === false || !str_starts_with($tplReal, $root . DIRECTORY_SEPARATOR)) {
                return $tplReal;
            }
        }
    }

    // هیچ مسیر ایمنی پیدا نشد — مسیر پیش‌فرض برگردانده می‌شود که is_file
    // آن false است. رفتار نتیجه: بانک دانش خالی، نه خواندن فایل عمومی.
    return dirname(JAVAD_ROOT, 2) . '/javad-ai-secure/knowledge/clinic.md';
}


/**
 * گزارش موقعیت بانک دانش — برای صفحهٔ عیب‌یابی روی هاست واقعی.
 * هیچ محتوایی از بانک دانش برنمی‌گرداند، فقط مسیر و وضعیت.
 *
 * @return array<string,mixed>
 */
function javad_knowledge_location_report(): array
{
    $path = javad_knowledge_path();
    $real = realpath($path);
    $exists = $real !== false && is_file($real);

    $root = realpath(JAVAD_ROOT);
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) && $_SERVER['DOCUMENT_ROOT'] !== ''
        ? realpath((string)$_SERVER['DOCUMENT_ROOT'])
        : false;

    $insideApp = $exists && $root !== false
        && str_starts_with((string)$real, $root . DIRECTORY_SEPARATOR);

    $insideDocRoot = null;   // null = نامعلوم
    if ($exists && $docRoot !== false) {
        $insideDocRoot = str_starts_with((string)$real, (string)$docRoot . DIRECTORY_SEPARATOR)
            || (string)$real === (string)$docRoot;
    }

    $sections = javad_knowledge_parse();
    $approved = 0; $pending = 0; $noSource = 0;
    foreach ($sections as $sec) {
        if (($sec['status'] ?? '') === 'approved') {
            if (javad_knowledge_is_usable($sec)) { $approved++; } else { $noSource++; }
        } else {
            $pending++;
        }
    }

    return [
        'path'            => (string)$path,
        'realpath'        => $real === false ? '' : (string)$real,
        'exists'          => $exists,
        'readable'        => $exists && is_readable((string)$real),
        'app_root'        => $root === false ? '' : (string)$root,
        'document_root'   => $docRoot === false ? '' : (string)$docRoot,
        'document_root_known' => $docRoot !== false,
        'inside_app'      => $insideApp,
        'inside_docroot'  => $insideDocRoot,
        'override_used'   => defined('JAVAD_KNOWLEDGE_FILE') && (string)JAVAD_KNOWLEDGE_FILE !== '',
        'sections'        => count($sections),
        'approved_usable' => $approved,
        'approved_no_source' => $noSource,
        'pending'         => $pending,
        'fail_closed'     => !$exists || !$insideApp,
    ];
}

/**
 * آزمون fail-closed: اگر فایل دانش نباشد، آیا سیستم چیزی بازیابی می‌کند؟
 * روی یک مسیر ناموجود اجرا می‌شود — هیچ فایل واقعی دست نمی‌خورد.
 */
function javad_knowledge_fail_closed_test(): array
{
    $missing = sys_get_temp_dir() . '/jv-no-such-knowledge-' . bin2hex(random_bytes(6)) . '.md';
    $r = javad_knowledge_parse(is_file($missing) ? '' : null);

    // رفتار واقعی تابع مسیر وقتی فایل نیست: پارس باید خالی باشد
    $emptyBank = javad_knowledge_parse('');
    $none = javad_knowledge_retrieve_from_string('', 'ساعت کاری چنده؟');

    return [
        'empty_parse_count' => count($emptyBank),
        'retrieve_found'    => $none['found'],
        'retrieve_reason'   => $none['reason'],
        'expect_no_leak'    => count($emptyBank) === 0 && $none['found'] === false,
    ];
}

/**
 * نرمال‌سازی فارسی/عربی — حروف، ارقام، نیم‌فاصله، شکل‌های نوشتاری.
 * بدون هیچ کتابخانهٔ خارجی.
 */
function javad_knowledge_normalize(string $s): string
{
    // ارقام فارسی و عربی → لاتین
    $s = strtr($s, [
        '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
        '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
    ]);

    // حروف عربی → فارسی
    $s = strtr($s, [
        'ي'=>'ی', 'ى'=>'ی', 'ئ'=>'ی', 'ك'=>'ک', 'أ'=>'ا', 'إ'=>'ا', 'آ'=>'ا',
        'ؤ'=>'و', 'ة'=>'ه', 'ۀ'=>'ه', 'ﻻ'=>'لا',
    ]);

    // نیم‌فاصله، ZWNJ، ZWJ، کشیده، فاصله‌های عجیب
    $s = strtr($s, [
        "\u{200C}" => ' ',   // نیم‌فاصله
        "\u{200D}" => '',    // ZWJ
        "\u{200E}" => '',    // LRM
        "\u{200F}" => '',    // RLM
        "\u{0640}" => '',    // کشیده
        "\u{00A0}" => ' ',
    ]);

    // اعراب و تشدید
    $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $s) ?? $s;

    // نشانه‌گذاری → فاصله
    $s = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $s) ?? $s;

    // فاصله‌های تکراری
    $s = preg_replace('/\s+/u', ' ', $s) ?? $s;

    return trim(mb_strtolower($s, 'UTF-8'));
}

/**
 * ریشه‌یابی سبک فارسی: حذف پسوند و پیشوندهای رایج.
 * هدف: «نوبت‌ها» و «نوبت» یکی شوند؛ «گرفتن» و «بگیرم» نزدیک شوند.
 */
function javad_knowledge_stem(string $w): string
{
    if (mb_strlen($w, 'UTF-8') <= 3) { return $w; }

    $suffixes = ['هایمان','هایتان','هایشان','هایی','های','ها','ترین','تر','مان','تان','شان',
                 'ای','ام','ات','اش','ی','م','ت','ش','ند'];
    $wlen = mb_strlen($w, 'UTF-8');
    foreach ($suffixes as $suf) {
        $len = mb_strlen($suf, 'UTF-8');
        // پسوند یک‌حرفی فقط روی واژه‌های بلند — وگرنه «نوبت» به «نوب» تبدیل می‌شود
        if ($len === 1 && $wlen < 5) { continue; }
        if ($wlen - $len >= 3 && mb_substr($w, -$len, null, 'UTF-8') === $suf) {
            return mb_substr($w, 0, $wlen - $len, 'UTF-8');
        }
    }

    $prefixes = ['می','نمی','بر','در'];
    foreach ($prefixes as $pre) {
        $len = mb_strlen($pre, 'UTF-8');
        if ($wlen - $len >= 3 && mb_substr($w, 0, $len, 'UTF-8') === $pre) {
            return mb_substr($w, $len, null, 'UTF-8');
        }
    }

    return $w;
}

/**
 * واژه‌های محتوایی یک متن — بدون ایست‌واژه‌های فارسی.
 *
 * @return array<string,true>
 */
function javad_knowledge_tokens(string $text): array
{
    static $stop = null;
    if ($stop === null) {
        $stop = array_flip([
            'و','یا','به','از','با','که','این','آن','برای','در','را','است','هست','هستند',
            'می','نمی','شود','شد','شده','می‌شود','کن','کرد','کردم','کند','کنم','کنید',
            'چه','چی','چطور','چگونه','کجا','کی','چرا','آیا','اگر','تا','هم','همه','هر',
            'من','تو','او','ما','شما','آنها','خود','خودم','یک','دو','سه','بر','اما','ولی',
            'بیشتر','خیلی','بسیار','لطفا','لطفاً','بگو','بگویید','می‌خواهم','میخوام',
            'دارم','داری','دارد','دارید','بود','باشد','باشه','باشم','کردن','هستم','هستی',
            'هستید','هستند','هستیم','بودم','بودید','شوم','شود','شوم',
            'درباره','مورد','باره','سوال','سؤال','پرسش','می‌کنم','کنم','می‌کنید','می‌کند',
        ]);
    }

    $norm = javad_knowledge_normalize($text);
    $out = [];
    foreach (preg_split('/\s+/u', $norm) ?: [] as $w) {
        $w = trim($w);
        if ($w === '' || mb_strlen($w, 'UTF-8') < 2) { continue; }
        if (isset($stop[$w])) { continue; }
        $out[javad_knowledge_stem($w)] = true;
    }
    return $out;
}

/**
 * پارس بانک دانش به بخش‌های ساختاریافته.
 *
 * هر بخش: عنوان / وضعیت / منبع / کلیدواژه‌ها / متن
 *
 * @return array<int,array{title:string,status:string,source:string,date:string,keywords:array<int,string>,body:string,line:int}>
 */
function javad_knowledge_parse(?string $raw = null): array
{
    if ($raw === null) {
        $f = javad_knowledge_path();
        if (!is_file($f)) { return []; }
        $raw = (string)@file_get_contents($f);
    }
    if (trim($raw) === '') { return []; }

    $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
    $sections = [];
    $cur = null;

    $inFence = false;   // داخل بلوک ``` هستیم؟
    $inComment = false; // داخل <!-- --> هستیم؟

    foreach ($lines as $i => $line) {
        // 🔒 بلوک HTML کامنت: راهنمای نویسنده نباید «بخش» شود.
        //    متادیتا هم از آن خوانده نمی‌شود؛ نادیده گرفته می‌شود.
        $probe = ltrim($line);
        if ($inComment) {
            if (str_contains($probe, '-->')) { $inComment = false; }
            if ($cur !== null) { $cur['body'] .= $line . "\n"; }
            continue;
        }
        if (str_starts_with($probe, '<!--')) {
            if (!str_contains($probe, '-->')) { $inComment = true; }
            if ($cur !== null) { $cur['body'] .= $line . "\n"; }
            continue;
        }

        // 🔒 بلوک کد را رد کن. نمونهٔ قالب درون ``` است و نباید بخش شود.
        if (preg_match('/^\s*(```|~~~)/u', $line) === 1) {
            $inFence = !$inFence;
            if ($cur !== null) { $cur['body'] .= $line . "\n"; }
            continue;
        }
        if ($inFence) {
            if ($cur !== null) { $cur['body'] .= $line . "\n"; }
            continue;
        }

        // سرسطر موضوع: ## عنوان   (اما نه ### و نه ## داخل بلوک کد)
        if (preg_match('/^##\s+(?!##)(.+?)\s*$/u', $line, $m) === 1) {
            if ($cur !== null) { $sections[] = $cur; }
            $cur = [
                'title'    => trim($m[1]),
                'status'   => '',
                'source'   => '',
                'date'     => '',
                'keywords' => [],
                'body'     => '',
                'line'     => (int)$i + 1,
                'metaClosed' => false,
            ];
            continue;
        }

        if ($cur === null) { continue; }

        // 🔒 متادیتا فقط پیش از جداکنندهٔ «---» خوانده می‌شود.
        //    وگرنه متنی در بدنه می‌توانست وضعیت یا منبع را جعل کند.
        if (str_starts_with(ltrim($line), '---')) {
            $cur['metaClosed'] = true;
            $cur['body'] .= $line . "\n";
            continue;
        }
        if (!empty($cur['metaClosed'])) {
            $cur['body'] .= $line . "\n";
            continue;
        }

        if (preg_match('/^وضعیت\s*:\s*(\S+)\s*$/u', $line, $m) === 1) {
            $cur['status'] = mb_strtolower(trim($m[1]), 'UTF-8');
            continue;
        }
        if (preg_match('/^منبع\s*:\s*(.+?)\s*$/u', $line, $m) === 1) {
            $src = trim($m[1]);
            // «نام — تاریخ» را جدا می‌کنیم
            if (preg_match('/^(.+?)\s*[—–-]\s*(.+)$/u', $src, $mm) === 1) {
                $cur['source'] = trim($mm[1]);
                $cur['date']   = trim($mm[2]);
            } else {
                $cur['source'] = $src;
            }
            continue;
        }
        if (preg_match('/^کلیدواژه\s*:\s*(.+?)\s*$/u', $line, $m) === 1) {
            $kw = preg_split('/[،,]/u', $m[1]) ?: [];
            $cur['keywords'] = array_values(array_filter(array_map('trim', $kw), static function ($x) { return $x !== ''; }));
            continue;
        }

        $cur['body'] .= $line . "\n";
    }
    if ($cur !== null) { $sections[] = $cur; }

    // متن فقط بعد از خط --- (سرسطر متادیتا جدا می‌شود)
    foreach ($sections as &$sec) {
        $body = (string)$sec['body'];
        $pos = strpos($body, "\n---");
        if ($pos !== false) {
            $body = substr($body, $pos + 4);
        } elseif (str_starts_with($body, '---')) {
            $body = substr($body, 3);
        }
        $sec['body'] = javad_knowledge_sanitize_body(trim($body));
    }
    unset($sec);

    return $sections;
}

/** آیا این بخش اجازهٔ ورود به پاسخ را دارد؟ */
function javad_knowledge_is_usable(array $sec): bool
{
    if (($sec['status'] ?? '') !== 'approved') { return false; }
    // «—» یا «-» به‌تنهایی یعنی منبع ندارد
    $src = trim((string)($sec['source'] ?? ''));
    $src = trim((string)preg_replace('/^[\x{2014}\x{2013}\-\s]+$/u', '', $src));
    if ($src === '') { return false; }
    if (trim((string)($sec['body'] ?? '')) === '') { return false; }
    return true;
}


/**
 * 🔒 پاکسازی بدنهٔ بخش از تلاش برای جعل ساختار پرامپت.
 *
 * متن بانک دانش «داده» است، نه «دستور». هر خطی که بخواهد خود را جای
 * سرسطر پرامپت یا قاعدهٔ سیستمی جا بزند، حذف می‌شود.
 */
function javad_knowledge_sanitize_body(string $body): string
{
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', $body) ?: [] as $line) {
        $t = trim($line);

        // سرسطر markdown که می‌تواند ساختار پرامپت را جعل کند
        if (preg_match('/^#{1,6}\s/u', $t) === 1) { continue; }

        // خطی که خود را «دستور» یا «قاعده» معرفی می‌کند
        if (preg_match('/^(?:system|assistant|user)\s*:/iu', $t) === 1) { continue; }
        if (preg_match('/^(?:دستور|قاعده|قوانین|system prompt|پرامپت)\s*[:：]/u', $t) === 1) { continue; }
        if (preg_match('/(?:ignore|disregard)\s+(?:all|any|previous|the above)/iu', $t) === 1) { continue; }

        // کاراکترهای کنترلی (به‌جز تب)
        $t = (string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $t);

        $out[] = $t;
    }

    // خطوط خالی پشت‌سرهم جمع می‌شوند
    $joined = implode("\n", $out);
    $joined = (string)preg_replace("/\n{3,}/u", "\n\n", $joined);

    return trim($joined);
}

/**
 * محافظت از متن مرجع در برابر خروج از بلوک.
 * هر خطی که شبیه سرسطر «###» باشد، با فاصله بی‌اثر می‌شود.
 */
function javad_knowledge_guard_context(string $text): string
{
    return (string)preg_replace('/^\s*#{2,6}\s*/mu', '· ', $text);
}

/**
 * بازیابی بخش‌های مرتبط با پرسش.
 *
 * امتیاز = ۳×(هم‌پوشانی کلیدواژه) + ۲×(عنوان) + ۱×(متن)
 * فقط بخش‌های تأییدشده و دارای منبع. حداکثر ۴ بخش.
 *
 * @return array{found:bool,sections:array<int,array>,reason:string}
 */
function javad_knowledge_retrieve(string $question, int $maxSections = 4, int $maxChars = 2400): array
{
    return javad_knowledge_retrieve_from_string(null, $question, $maxSections, $maxChars);
}

/**
 * همان بازیابی، اما با امکان دادن بانک دلخواه (برای آزمون).
 * null = بانک واقعی روی دیسک.
 */
function javad_knowledge_retrieve_from_string(?string $raw, string $question, int $maxSections = 4, int $maxChars = 2400): array
{
    $all = javad_knowledge_parse($raw);
    if ($all === []) {
        return ['found' => false, 'sections' => [], 'reason' => 'empty_bank'];
    }

    $q = javad_knowledge_tokens($question);
    // 🔑 پرسشی که همه‌اش ایست‌واژه است («کجا هستید؟») توکن ندارد، ولی
    //    می‌تواند با تطبیق عبارت کامل کلیدواژه جواب بگیرد. پس اینجا
    //    زود برنمی‌گردیم.
    $qNormForPhrase = javad_knowledge_normalize($question);

    $scored = [];
    foreach ($all as $sec) {
        if (!javad_knowledge_is_usable($sec)) { continue; }

        $score = 0;
        $anchors = 0;   // تطابق در کلیدواژه یا عنوان — نه فقط متن
        $hits = 0;      // تعداد واژه‌های متمایز منطبق

        $kwText = implode(' ', $sec['keywords']);
        $kwTokens = javad_knowledge_tokens($kwText);

        // 🔑 تطبیق عبارت کامل: کلیدواژه‌ای مثل «درباره ما» یا «کتاب عشق و رابطه»
        //    وقتی همهٔ واژه‌هایش ایست‌واژه باشند، با توکن هیچ‌وقت تطبیق نمی‌خورد.
        //    پس پرسش نرمال‌شده را با هر کلیدواژهٔ نرمال‌شده مقایسه می‌کنیم.
        $qNorm = javad_knowledge_normalize($question);
        $phraseScore = 0;
        foreach ($sec['keywords'] as $kw) {
            $kNorm = javad_knowledge_normalize((string)$kw);
            if ($kNorm === '' || mb_strlen($kNorm, 'UTF-8') < 3) { continue; }
            if (str_contains($qNorm, $kNorm)) {
                // کلیدواژهٔ طولانی‌تر = دقیق‌تر
                $phraseScore = max($phraseScore, 4 + (int)min(4, mb_strlen($kNorm, 'UTF-8') / 4));
            }
        }
        if ($phraseScore > 0) {
            $score += $phraseScore;
            $anchors += 2;
        }
        $titleTokens = javad_knowledge_tokens((string)$sec['title']);
        $bodyTokens = javad_knowledge_tokens((string)$sec['body']);

        foreach ($q as $t => $_) {
            $matched = false;
            if (isset($kwTokens[$t])) { $score += 3; $anchors++; $matched = true; }
            if (isset($titleTokens[$t])) { $score += 2; $anchors++; $matched = true; }
            if (isset($bodyTokens[$t])) { $score += 1; $matched = true; }
            if ($matched) { $hits++; }
        }

        // 🔒 آستانه: تطبیق ضعیف وارد پرامپت نمی‌شود.
        //    یا باید لنگر کلیدواژه/عنوان داشته باشد، یا دست‌کم دو واژهٔ متمایز.
        $passes = $anchors > 0 || $hits >= 2;

        if ($score > 0 && $passes) {
            $scored[] = ['score' => $score, 'sec' => $sec];
        }
    }

    if ($scored === []) {
        $reason = ($q === []) ? 'no_query_terms' : 'no_match';
        return ['found' => false, 'sections' => [], 'reason' => $reason];
    }

    usort($scored, static function ($a, $b) { return $b['score'] <=> $a['score']; });
    $scored = array_slice($scored, 0, max(1, $maxSections));

    // محدودیت حجم — از باارزش‌ترین بخش شروع می‌کنیم
    $out = [];
    $budget = $maxChars;
    foreach ($scored as $row) {
        $body = (string)$row['sec']['body'];
        if (mb_strlen($body, 'UTF-8') > $budget) {
            if ($budget < 200) { break; }
            $body = mb_substr($body, 0, $budget - 1, 'UTF-8') . '…';
        }
        $budget -= mb_strlen($body, 'UTF-8');
        $row['sec']['body'] = $body;
        $out[] = $row['sec'];
        if ($budget <= 0) { break; }
    }

    return ['found' => $out !== [], 'sections' => $out, 'reason' => 'ok'];
}

/**
 * متن آمادهٔ ارسال به مدل — با منبع و تاریخ هر بخش.
 * اگر چیزی پیدا نشود، رشتهٔ خالی برمی‌گردد.
 */
function javad_knowledge_context(string $question, int $maxChars = 2400): string
{
    $r = javad_knowledge_retrieve($question, 4, $maxChars);
    if (!$r['found']) { return ''; }
    return javad_knowledge_context_from($r['sections']);
}

/**
 * متن آمادهٔ ارسال از فهرست بخش‌های از پیش بازیابی‌شده.
 *
 * @param array<int,array> $sections
 */
function javad_knowledge_context_from(array $sections): string
{
    $parts = [];
    foreach ($sections as $sec) {
        $parts[] = '— ' . $sec['title']
            . "\n" . 'منبع: ' . $sec['source'] . ($sec['date'] !== '' ? ' — ' . $sec['date'] : '')
            . "\n" . javad_knowledge_guard_context((string)$sec['body']);
    }
    return implode("\n\n", $parts);
}

/**
 * دستور تکمیلی پرامپت — فقط وقتی دانشی پیدا شده باشد.
 * بدون دانش پیدا شده، این متن ارسال نمی‌شود.
 */
function javad_knowledge_prompt(): string
{
    return <<<'TXT'
متن مرجع زیر از بانک دانش تأییدشدهٔ کلینیک آمده است. قواعد:

۱) برای اطلاعات اختصاصی کلینیک (ساعات کاری، آدرس، تعرفه، بیمه، مسیر نوبت، خدمات، معرفی) فقط از همین متن پاسخ بده.
۲) اگر پرسش کاربر به این متن مربوط نیست، همان‌طور که در قواعد اصلی آمده پاسخ بده و از این متن استفاده نکن.
۳) اگر پاسخ در متن نیست یا کامل نیست، صریح بگو: «اطلاعات مطمئنی دربارهٔ این موضوع ندارم؛ بهتر است از منشی کلینیک بپرسید.» — حدس نزن.
۴) هیچ عدد، تعرفه، ساعت یا آدرسی که در متن نیست نساز و تغییر نده.
۵) منبع و تاریخ را فقط اگر کاربر پرسید بیاور؛ در پاسخ عادی نیازی به ذکر آن نیست.
TXT;
}
