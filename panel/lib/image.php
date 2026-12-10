<?php
/**
 * JOMA Studio — استودیوی تصویر
 * ---------------------------------------------------------------------
 * لایه ۱ (همیشه فعال): رندر برداری SVG از توکن‌های Business DNA.
 *   - تصویر درون HTML به‌صورت inline نمایش داده می‌شود تا فونت وزیرمتن
 *     اعمال شود و متن فارسی درست شکل بگیرد.
 *   - خروجی SVG قابل دانلود و ویرایش در ایلاستریتور/فیگما است.
 * لایه ۲ (اختیاری): اگر ارائه‌دهنده تصویر تنظیم شود، از API آن استفاده
 *   می‌شود؛ در غیر این صورت UI صادقانه می‌گوید «حالت برداری».
 *
 * تولید تصویر رستری (PNG) با متن فارسی نیازمند Imagick یا API است؛
 * این نسخه به‌صورت شفاف آن را اعلام می‌کند و PNG را جعل نمی‌کند.
 */

declare(strict_types=1);

/** توکن‌های رنگی برند با پیش‌فرض امن */
/**
 * توکن‌های رنگی فقط از پالت همین برند ساخته می‌شوند.
 * `source` مشخص می‌کند کدام کلید پالت استفاده شده تا در UI قابل بازبینی باشد.
 * اگر پالت برند کامل نباشد، رنگ‌های خنثی (نه رنگ برند دیگر) استفاده می‌شود.
 */
function brand_tokens(array $brand): array
{
    $p = (array)($brand['visual']['palette'] ?? []);
    $use = [];
    $pick = static function (array $keys, string $neutral) use ($p, &$use): string {
        foreach ($keys as $k) {
            if (!empty($p[$k]) && preg_match('/^#[0-9A-Fa-f]{6}$/', (string)$p[$k])) {
                $use[$k] = (string)$p[$k];
                return (string)$p[$k];
            }
        }
        return $neutral;
    };

    return [
        'bg_dark' => $pick(['navy_950', 'navy_900', 'primary_dark'], '#101418'),
        'bg_mid' => $pick(['navy_900', 'navy_800'], '#1B2027'),
        'primary' => $pick(['teal_600', 'primary_color', 'primary'], '#4B5563'),
        'accent' => $pick(['gold_400', 'gold_300', 'secondary_color', 'secondary'], '#9CA3AF'),
        'light' => $pick(['cream', 'slate_100', 'white'], '#F3F4F6'),
        'font' => (string)($brand['visual']['typography']['fa_font'] ?? 'Vazirmatn'),
        'used_tokens' => $use,
        'palette_size' => count($p),
    ];
}

/** شکستن متن فارسی به سطرهای محدود */
function wrap_text(string $text, int $perLine): array
{
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    if ($text === '') {
        return [];
    }
    $words = preg_split('/\s+/u', $text) ?: [];
    $lines = [];
    $cur = '';
    foreach ($words as $w) {
        $try = $cur === '' ? $w : $cur . ' ' . $w;
        if (mb_strlen($try, 'UTF-8') > $perLine && $cur !== '') {
            $lines[] = $cur;
            $cur = $w;
        } else {
            $cur = $try;
        }
    }
    if ($cur !== '') {
        $lines[] = $cur;
    }
    return $lines;
}

/** پاکسازی متن برای درج در SVG */
function svg_text(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * ساخت SVG بنر/پست بر اساس قالب.
 * قالب‌ها: banner (1200×630) | post (1080×1080) | story (1080×1920) | article (1200×800)
 */
function render_brand_svg(array $brand, string $headline, string $kicker, string $format, string $cta = '', string $body = ''): array
{
    $t = brand_tokens($brand);
    $logo = brand_logo_asset($brand);
    $warnings = [];
    if (empty($t['used_tokens'])) {
        $warnings[] = 'پالت رنگ این برند در Business DNA خالی است؛ طرح با رنگ‌های خنثی ساخته شد.';
    }
    if ($logo['url'] === '') {
        $warnings[] = 'لوگویی برای این برند ثبت نشده است؛ طرح بدون نشان برند ساخته شد.';
    }
    $dims = [
        'banner' => [1200, 630],
        'post' => [1080, 1080],
        'story' => [1080, 1920],
        'article' => [1200, 800],
    ];
    [$w, $h] = $dims[$format] ?? $dims['post'];

    $scale = $w / 1080;
    $pad = (int)round(84 * $scale);
    $headSize = (int)round(($format === 'story' ? 92 : 76) * $scale);
    $kickerSize = (int)round(30 * $scale);
    $bodySize = (int)round(34 * $scale);
    $ctaSize = (int)round(34 * $scale);

    $perLine = $format === 'story' ? 20 : ($format === 'post' ? 24 : 30);
    $lines = wrap_text($headline, $perLine);
    $maxLines = $format === 'story' ? 5 : 3;
    $lines = array_slice($lines, 0, $maxLines);

    $bodyLines = $body !== '' ? array_slice(wrap_text($body, $perLine + 8), 0, 3) : [];

    // موقعیت عمودی بلوک متن (راست‌چین)
    $blockHeight = count($lines) * ($headSize * 1.35) + ($bodyLines ? count($bodyLines) * ($bodySize * 1.7) : 0) + $kickerSize * 2.4;
    $startY = (int)(($h - $blockHeight) / 2 + $headSize);

    $svg = [];
    $svg[] = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '" direction="rtl">';
    $svg[] = '<defs>';
    $svg[] = '<linearGradient id="bg" x1="0%" y1="0%" x2="100%" y2="100%">'
        . '<stop offset="0%" stop-color="' . $t['bg_dark'] . '"/>'
        . '<stop offset="55%" stop-color="' . $t['bg_mid'] . '"/>'
        . '<stop offset="100%" stop-color="' . $t['primary'] . '" stop-opacity="0.55"/>'
        . '</linearGradient>';
    $svg[] = '<radialGradient id="glow1" cx="50%" cy="50%" r="50%">'
        . '<stop offset="0%" stop-color="' . $t['primary'] . '" stop-opacity="0.42"/>'
        . '<stop offset="100%" stop-color="' . $t['primary'] . '" stop-opacity="0"/>'
        . '</radialGradient>';
    $svg[] = '<radialGradient id="glow2" cx="50%" cy="50%" r="50%">'
        . '<stop offset="0%" stop-color="' . $t['accent'] . '" stop-opacity="0.38"/>'
        . '<stop offset="100%" stop-color="' . $t['accent'] . '" stop-opacity="0"/>'
        . '</radialGradient>';
    $svg[] = '<linearGradient id="accentLine" x1="0%" y1="0%" x2="100%" y2="0%">'
        . '<stop offset="0%" stop-color="' . $t['accent'] . '"/>'
        . '<stop offset="100%" stop-color="' . $t['primary'] . '"/>'
        . '</linearGradient>';
    $svg[] = '</defs>';

    $svg[] = '<rect width="' . $w . '" height="' . $h . '" fill="url(#bg)"/>';
    $svg[] = '<circle cx="' . (int)($w * 0.86) . '" cy="' . (int)($h * 0.16) . '" r="' . (int)($w * 0.42) . '" fill="url(#glow1)"/>';
    $svg[] = '<circle cx="' . (int)($w * 0.1) . '" cy="' . (int)($h * 0.9) . '" r="' . (int)($w * 0.38) . '" fill="url(#glow2)"/>';

    // قوس تزئینی پایین
    $svg[] = '<path d="M0 ' . (int)($h * 0.88) . ' C ' . (int)($w * 0.3) . ' ' . (int)($h * 0.82) . ', ' . (int)($w * 0.7) . ' ' . (int)($h * 0.96) . ', ' . $w . ' ' . (int)($h * 0.86)
        . ' L ' . $w . ' ' . $h . ' L 0 ' . $h . ' Z" fill="' . $t['primary'] . '" fill-opacity="0.16"/>';

    // نشان برند: دایره با Ψ
    $r = (int)round(46 * $scale);
    $cx = $w - $pad - $r;
    $cy = $pad + $r;
    $svg[] = '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . $r . '" fill="none" stroke="url(#accentLine)" stroke-width="' . (int)round(4 * $scale) . '"/>';
    $svg[] = '<text x="' . $cx . '" y="' . ($cy + (int)round(15 * $scale)) . '" text-anchor="middle" font-family="' . svg_text($t['font']) . ', Tahoma, sans-serif" font-size="' . (int)round(46 * $scale) . '" font-weight="700" fill="' . $t['accent'] . '">Ψ</text>';

    // کیکر (برند + دسته)
    $xRight = $w - $pad;
    $y = $startY - $headSize - (int)round(30 * $scale);
    $svg[] = '<text x="' . $xRight . '" y="' . $y . '" text-anchor="end" font-family="' . svg_text($t['font']) . ', Tahoma, sans-serif" font-size="' . $kickerSize . '" font-weight="700" fill="' . $t['primary'] . '" letter-spacing="0">'
        . svg_text($kicker !== '' ? $kicker : (string)($brand['name'] ?? '')) . '</text>';

    // خط تزئینی زیر کیکر
    $svg[] = '<rect x="' . ($xRight - (int)round(120 * $scale)) . '" y="' . ($y + (int)round(18 * $scale)) . '" width="' . (int)round(120 * $scale) . '" height="' . (int)round(6 * $scale) . '" rx="3" fill="url(#accentLine)"/>';

    // تیتر
    $y = $startY + (int)round(18 * $scale);
    foreach ($lines as $i => $line) {
        $svg[] = '<text x="' . $xRight . '" y="' . ($y + $i * (int)round($headSize * 1.35)) . '" text-anchor="end" font-family="' . svg_text($t['font']) . ', Tahoma, sans-serif" font-size="' . $headSize . '" font-weight="800" fill="#FFFFFF">'
            . svg_text($line) . '</text>';
    }

    // بدنه
    if ($bodyLines) {
        $by = $y + count($lines) * (int)round($headSize * 1.35) + (int)round(34 * $scale);
        foreach ($bodyLines as $i => $line) {
            $svg[] = '<text x="' . $xRight . '" y="' . ($by + $i * (int)round($bodySize * 1.7)) . '" text-anchor="end" font-family="' . svg_text($t['font']) . ', Tahoma, sans-serif" font-size="' . $bodySize . '" font-weight="400" fill="' . $t['light'] . '" fill-opacity="0.88">'
                . svg_text($line) . '</text>';
        }
    }

    // دکمه فراخوان اقدام
    if ($cta !== '') {
        $btnW = (int)round((mb_strlen($cta, 'UTF-8') * $ctaSize * 0.62) + 90 * $scale);
        $btnH = (int)round(84 * $scale);
        $bx = $xRight - $btnW;
        $by2 = $h - $pad - $btnH;
        $svg[] = '<rect x="' . $bx . '" y="' . $by2 . '" width="' . $btnW . '" height="' . $btnH . '" rx="' . (int)($btnH / 2) . '" fill="' . $t['accent'] . '"/>';
        $svg[] = '<text x="' . ($bx + (int)($btnW / 2)) . '" y="' . ($by2 + (int)($btnH * 0.66)) . '" text-anchor="middle" font-family="' . svg_text($t['font']) . ', Tahoma, sans-serif" font-size="' . $ctaSize . '" font-weight="800" fill="' . $t['bg_dark'] . '">'
            . svg_text($cta) . '</text>';
    }

    // نام برند پایین-چپ
    $svg[] = '<text x="' . $pad . '" y="' . ($h - $pad) . '" text-anchor="start" font-family="' . svg_text($t['font']) . ', Tahoma, sans-serif" font-size="' . (int)round(28 * $scale) . '" font-weight="600" fill="#FFFFFF" fill-opacity="0.65">'
        . svg_text((string)($brand['name'] ?? '')) . '</text>';

    $svg[] = '</svg>';

    return [
        'format' => $format,
        'width' => $w,
        'height' => $h,
        'svg' => implode("\n", $svg),
        'brand_id' => (string)($brand['_id'] ?? ''),
        'brand_name' => (string)($brand['name'] ?? ''),
        'used_tokens' => $t['used_tokens'],
        'logo' => $logo['asset'],
        'warnings' => $warnings,
    ];
}

/** ساخت تصویر با ارائه‌دهنده بیرونی (در صورت تنظیم) */
function image_provider_generate(string $prompt, string $format): array
{
    if (JOMA_IMAGE_MODE !== 'custom' || JOMA_IMAGE_BASE_URL === '' || !function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'ارائه‌دهنده تصویر تنظیم نشده است.'];
    }
    $dims = ['banner' => '1200x630', 'post' => '1080x1080', 'story' => '1080x1920', 'article' => '1200x800'];
    $body = json_encode([
        'model' => JOMA_IMAGE_MODEL,
        'prompt' => $prompt,
        'size' => $dims[$format] ?? '1080x1080',
        'n' => 1,
    ], JSON_UNESCAPED_UNICODE);

    $ch = curl_init(JOMA_IMAGE_BASE_URL);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . JOMA_IMAGE_API_KEY],
        CURLOPT_TIMEOUT => 90,
    ]);
    $out = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($out === false || $code < 200 || $code >= 300) {
        return ['ok' => false, 'error' => 'خطای ارائه‌دهنده تصویر (' . $code . ')'];
    }
    $json = json_decode((string)$out, true);
    $b64 = (string)($json['data'][0]['b64_json'] ?? '');
    $url = (string)($json['data'][0]['url'] ?? '');
    if ($b64 !== '') {
        $raw = base64_decode($b64, true);
        if ($raw !== false) {
            $file = JOMA_DATA . '/images/' . new_id('img') . '.png';
            if (!is_dir(dirname($file))) {
                @mkdir(dirname($file), 0775, true);
            }
            if (@file_put_contents($file, $raw) !== false) {
                return ['ok' => true, 'file' => $file];
            }
        }
    }
    return ['ok' => false, 'error' => $url !== '' ? 'فقط لینک بازگشت داده شد؛ ذخیره محلی ممکن نشد.' : 'پاسخ نامعتبر.'];
}

/**
 * ساخت خروجی تصویری و ثبت در مجموعه images
 */
function image_create(array $brand, array $input): array
{
    $headline = trim((string)($input['headline'] ?? ''));
    $kicker = trim((string)($input['kicker'] ?? ''));
    $body = trim((string)($input['body'] ?? ''));
    $cta = trim((string)($input['cta'] ?? ''));
    $format = in_array(($input['format'] ?? 'post'), ['banner', 'post', 'story', 'article'], true) ? (string)$input['format'] : 'post';

    $svgData = render_brand_svg($brand, $headline, $kicker, $format, $cta, $body);

    $id = new_id('img');
    $rel = 'exports/' . $id . '.svg';
    $path = JOMA_DATA . '/' . $rel;
    json_write(JOMA_DATA . '/images/' . $id . '.json', [
        'brand_id' => (string)($brand['_id'] ?? ''),
        'format' => $format,
        'headline' => $headline,
        'kicker' => $kicker,
        'body' => $body,
        'cta' => $cta,
        'engine' => 'svg',
        'file' => $rel,
        'width' => $svgData['width'],
        'height' => $svgData['height'],
        'status' => 'draft',
        'brand_name' => (string)($brand['name'] ?? ''),
        'used_tokens' => $svgData['used_tokens'],
        'logo' => $svgData['logo'],
        'warnings' => $svgData['warnings'],
        '_id' => $id,
        '_created_at' => now_iso(),
    ]);
    if (!is_dir(dirname($path))) {
        @mkdir(dirname($path), 0775, true);
    }
    @file_put_contents($path, $svgData['svg']);

    return [
        'ok' => true,
        'id' => $id,
        'engine' => 'svg',
        'svg' => $svgData['svg'],
        'used_tokens' => $svgData['used_tokens'],
        'warnings' => $svgData['warnings'],
        'file' => $rel,
        'width' => $svgData['width'],
        'height' => $svgData['height'],
        'note' => JOMA_IMAGE_MODE === 'custom'
            ? 'خروجی برداری ساخته شد؛ برای رندر رستری از ارائه‌دهنده تصویر استفاده کنید.'
            : 'خروجی برداری (SVG) ساخته شد. تولید تصویر رستری با متن فارسی نیازمند Imagick یا API تصویر است.',
    ];
}
