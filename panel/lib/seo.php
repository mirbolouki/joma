<?php
/**
 * JOMA Studio — موتور سئو و تحلیل صفحه
 * ---------------------------------------------------------------------
 * ورودی: HTML یک صفحه (چسبانده‌شده یا از آدرس مجاز واکشی‌شده)
 * خروجی: عنوان، توضیح متا، ساختار هدینگ، تصاویر بدون ALT، تراکم کلمات،
 *        پیشنهاد لینک داخلی و محتوای کم‌عمق.
 *
 * واکشی آدرس‌ها به‌صورت پیش‌فرض خاموش است (JOMA_SEO_ALLOW_FETCH=0) و
 * فقط دامنه‌های فهرست‌شده در JOMA_SEO_FETCH_HOSTS مجازند.
 */

declare(strict_types=1);

/** آیا دامنه در فهرست مجاز است؟ */
function seo_host_allowed(string $url): bool
{
    $parts = parse_url($url);
    if (!is_array($parts) || empty($parts['host']) || !in_array(($parts['scheme'] ?? ''), ['http', 'https'], true)) {
        return false;
    }
    $host = strtolower((string)$parts['host']);
    foreach (explode(',', JOMA_SEO_FETCH_HOSTS) as $allowed) {
        $allowed = strtolower(trim($allowed));
        if ($allowed !== '' && ($host === $allowed || str_ends_with($host, '.' . $allowed))) {
            return true;
        }
    }
    return false;
}

/** واکشی HTML با محدودیت اندازه و زمان */
function seo_fetch(string $url): array
{
    if (!JOMA_SEO_ALLOW_FETCH) {
        return ['ok' => false, 'error' => 'واکشی آدرس غیرفعال است. HTML را مستقیماً بچسبانید یا JOMA_SEO_ALLOW_FETCH را فعال کنید.'];
    }
    if (!seo_host_allowed($url)) {
        return ['ok' => false, 'error' => 'این دامنه در فهرست مجاز نیست.'];
    }
    $ctx = stream_context_create(['http' => [
        'method' => 'GET',
        'timeout' => JOMA_SEO_FETCH_TIMEOUT,
        'user_agent' => 'JOMA-Studio-SEO/1.0 (+https://mirbolouki.com)',
        'ignore_errors' => true,
    ]]);
    $html = @file_get_contents($url, false, $ctx, 0, JOMA_SEO_FETCH_MAX_BYTES);
    if ($html === false || $html === '') {
        return ['ok' => false, 'error' => 'دریافت صفحه ناموفق بود.'];
    }
    return ['ok' => true, 'html' => $html];
}

/** استخراج اطلاعات ساختاری از HTML */
function seo_parse(string $html): array
{
    $dom = null;
    if (class_exists('DOMDocument')) {
        $prev = libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
    }

    $out = [
        'title' => '',
        'meta_description' => '',
        'h1' => [],
        'h2' => [],
        'h3' => [],
        'images' => [],
        'links' => [],
        'word_count' => 0,
        'text' => '',
        'canonical' => '',
        'lang' => '',
        'og' => [],
    ];

    if ($dom) {
        $xp = new DOMXPath($dom);
        $out['title'] = trim((string)($xp->query('//title')->item(0)?->textContent ?? ''));
        foreach ($xp->query('//meta[@name="description"]') as $n) {
            $out['meta_description'] = trim((string)$n->getAttribute('content'));
        }
        foreach ($xp->query('//link[@rel="canonical"]') as $n) {
            $out['canonical'] = trim((string)$n->getAttribute('href'));
        }
        $out['lang'] = trim((string)($dom->documentElement?->getAttribute('lang') ?? ''));
        foreach (['h1', 'h2', 'h3'] as $tag) {
            foreach ($xp->query('//' . $tag) as $n) {
                $txt = trim(preg_replace('/\s+/u', ' ', (string)$n->textContent) ?? '');
                if ($txt !== '') {
                    $out[$tag][] = $txt;
                }
            }
        }
        foreach ($xp->query('//img') as $img) {
            $src = (string)$img->getAttribute('src');
            $alt = trim((string)$img->getAttribute('alt'));
            $out['images'][] = ['src' => mb_substr($src, 0, 200, 'UTF-8'), 'alt' => $alt];
        }
        foreach ($xp->query('//a[@href]') as $a) {
            $href = trim((string)$a->getAttribute('href'));
            if (str_starts_with($href, '/') || str_contains($href, 'mirbolouki.com')) {
                $out['links'][] = ['href' => $href, 'text' => trim((string)$a->textContent)];
            }
        }
        foreach ($xp->query('//meta[starts-with(@property,"og:")]') as $n) {
            $out['og'][(string)$n->getAttribute('property')] = (string)$n->getAttribute('content');
        }
        foreach ($xp->query('//script|//style|//noscript') as $n) {
            $n->parentNode?->removeChild($n);
        }
        $text = (string)($dom->textContent ?? '');
        $out['text'] = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
        $out['word_count'] = count_words($out['text']);
    } else {
        $out['text'] = trim(strip_tags($html));
        $out['word_count'] = count_words($out['text']);
        $out['title'] = preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m) ? trim($m[1]) : '';
    }

    $out['images'] = array_slice($out['images'], 0, 60);
    $out['links'] = array_slice($out['links'], 0, 200);
    return $out;
}

/** تحلیل کامل: ساختاری + زبانی + پیشنهادها */
function seo_analyze(array $page, array $brand, string $keyword = ''): array
{
    $issues = [];
    $wins = [];
    $title = (string)($page['title'] ?? '');
    $desc = (string)($page['meta_description'] ?? '');
    $h1 = (array)($page['h1'] ?? []);
    $text = (string)($page['text'] ?? '');
    $words = (int)($page['word_count'] ?? 0);
    $kw = trim($keyword);

    // عنوان
    $titleLen = mb_strlen($title, 'UTF-8');
    if ($title === '') {
        $issues[] = ['level' => 'high', 'msg' => 'عنوان صفحه (title) وجود ندارد.'];
    } elseif ($titleLen < 30) {
        $issues[] = ['level' => 'mid', 'msg' => 'عنوان صفحه کوتاه است (' . $titleLen . ' کاراکتر)؛ بازه مطلوب ۴۵ تا ۶۰.'];
    } elseif ($titleLen > 65) {
        $issues[] = ['level' => 'mid', 'msg' => 'عنوان صفحه بلند است (' . $titleLen . ' کاراکتر) و در نتایج بریده می‌شود.'];
    } else {
        $wins[] = 'طول عنوان صفحه مناسب است.';
    }

    // توضیح متا
    $descLen = mb_strlen($desc, 'UTF-8');
    if ($desc === '') {
        $issues[] = ['level' => 'high', 'msg' => 'توضیح متا (meta description) وجود ندارد.'];
    } elseif ($descLen < 110 || $descLen > 165) {
        $issues[] = ['level' => 'low', 'msg' => 'طول توضیح متا ' . $descLen . ' کاراکتر است؛ بازه مطلوب ۱۲۰ تا ۱۵۵.'];
    } else {
        $wins[] = 'توضیح متا در بازه مناسب است.';
    }

    // هدینگ‌ها
    if (count($h1) === 0) {
        $issues[] = ['level' => 'high', 'msg' => 'H1 وجود ندارد.'];
    } elseif (count($h1) > 1) {
        $issues[] = ['level' => 'mid', 'msg' => 'بیش از یک H1 وجود دارد (' . count($h1) . ').'];
    } else {
        $wins[] = 'یک H1 یکتا وجود دارد.';
    }
    if (count((array)($page['h2'] ?? [])) === 0 && $words > 400) {
        $issues[] = ['level' => 'mid', 'msg' => 'هیچ H2 ای وجود ندارد؛ ساختار متن برای خواندن و اسکن ضعیف است.'];
    }

    // طول محتوا
    if ($words < 300) {
        $issues[] = ['level' => 'high', 'msg' => 'محتوا بسیار کم‌عمق است (' . $words . ' کلمه).'];
    } elseif ($words < 600) {
        $issues[] = ['level' => 'mid', 'msg' => 'طول محتوا ' . $words . ' کلمه است؛ برای صفحه تخصصی کمتر از حد مطلوب.'];
    } else {
        $wins[] = 'طول محتوا مناسب است (' . $words . ' کلمه).';
    }

    // تصاویر
    $missingAlt = 0;
    $needsAlt = [];
    foreach ((array)($page['images'] ?? []) as $img) {
        if (trim((string)$img['alt']) === '') {
            $missingAlt++;
            if (count($needsAlt) < 12) {
                $needsAlt[] = ['src' => $img['src'], 'suggested_alt' => suggest_alt($img['src'], $brand, $kw)];
            }
        }
    }
    if ($missingAlt > 0) {
        $issues[] = ['level' => 'mid', 'msg' => $missingAlt . ' تصویر بدون متن جایگزین (ALT) است.'];
    } elseif (count((array)($page['images'] ?? [])) > 0) {
        $wins[] = 'همه تصاویر متن جایگزین دارند.';
    }

    // کلمه کلیدی
    $density = 0.0;
    $kwCount = 0;
    if ($kw !== '' && $words > 0) {
        $kwCount = (int)preg_match_all('/' . preg_quote($kw, '/') . '/u', $text);
        $density = round($kwCount / $words * 100, 2);
        if ($kwCount === 0) {
            $issues[] = ['level' => 'high', 'msg' => 'کلمه کلیدی هدف در متن دیده نشد.'];
        } elseif ($density > 3.2) {
            $issues[] = ['level' => 'mid', 'msg' => 'تراکم کلمه کلیدی ' . $density . '٪ بالاست (خطر کیورد استافینگ).'];
        } elseif ($density < 0.4) {
            $issues[] = ['level' => 'low', 'msg' => 'تراکم کلمه کلیدی ' . $density . '٪ کم است.'];
        } else {
            $wins[] = 'تراکم کلمه کلیدی در بازه سالم است (' . $density . '٪).';
        }
    }

    // لینک داخلی
    $internal = count((array)($page['links'] ?? []));
    if ($internal < 3) {
        $issues[] = ['level' => 'low', 'msg' => 'تعداد لینک‌های داخلی کم است (' . $internal . ').'];
    }

    // پیشنهادها
    $suggestedTitle = $title !== '' ? $title : (($kw !== '' ? $kw : (string)($brand['name'] ?? '')) . ' | ' . ($brand['messages']['main_promise'] ?? ''));
    if (mb_strlen($suggestedTitle, 'UTF-8') > 60) {
        $suggestedTitle = mb_substr($suggestedTitle, 0, 58, 'UTF-8') . '…';
    }
    $suggestedDesc = $desc !== '' ? $desc : excerpt($text, 150);
    if (mb_strlen($suggestedDesc, 'UTF-8') > 155) {
        $suggestedDesc = mb_substr($suggestedDesc, 0, 152, 'UTF-8') . '…';
    }

    $score = 100;
    foreach ($issues as $i) {
        $score -= $i['level'] === 'high' ? 15 : ($i['level'] === 'mid' ? 8 : 4);
    }
    $score = max(0, $score);

    return [
        'title_current' => $title,
        'description_current' => $desc,
        'title_suggested' => $suggestedTitle,
        'description_suggested' => $suggestedDesc,
        'h1' => $h1,
        'h2_count' => count((array)($page['h2'] ?? [])),
        'word_count' => $words,
        'keyword' => $kw,
        'keyword_density' => $density,
        'keyword_count' => $kwCount,
        'issues' => $issues,
        'wins' => $wins,
        'images_missing_alt' => $missingAlt,
        'alt_suggestions' => $needsAlt,
        'internal_links' => $internal,
        'score' => $score,
        'recommendations' => seo_recommendations($issues, $brand),
    ];
}

function suggest_alt(string $src, array $brand, string $kw): string
{
    $base = basename(parse_url($src, PHP_URL_PATH) ?: $src);
    $base = preg_replace('/\.[a-z0-9]+$/i', '', $base) ?? '';
    $base = str_replace(['-', '_'], ' ', $base);
    $topic = $kw !== '' ? $kw : (string)($brand['field'] ?? '');
    return trim($base !== '' ? $base . ' — ' . $topic : $topic);
}

function seo_recommendations(array $issues, array $brand): array
{
    $recs = [];
    foreach ($issues as $i) {
        $recs[] = match (true) {
            str_contains($i['msg'], 'عنوان صفحه') => 'عنوان را با کلمه کلیدی اصلی در ابتدا و برند در انتها بازنویسی کنید.',
            str_contains($i['msg'], 'توضیح متا') => 'توضیح متا را با یک جمله فایده‌محور و فراخوان نرم بنویسید.',
            str_contains($i['msg'], 'H1') => 'یک H1 یکتا با موضوع اصلی صفحه تعریف کنید.',
            str_contains($i['msg'], 'H2') => 'هر پرسش اصلی مخاطب را به یک H2 تبدیل کنید.',
            str_contains($i['msg'], 'کم‌عمق') => 'بخش پرسش‌های متداول و مثال عملی به محتوا اضافه کنید.',
            str_contains($i['msg'], 'ALT') => 'برای هر تصویر متن جایگزین توصیفی و موضوعی بنویسید.',
            str_contains($i['msg'], 'کلمه کلیدی') => 'کلمه کلیدی را در عنوان، H1، ابتدای متن و ALT به‌صورت طبیعی بیاورید.',
            str_contains($i['msg'], 'لینک') => 'از هر مقاله به دو یا سه صفحه مرتبط داخلی لینک بدهید.',
            default => 'این مورد را در بازبینی محتوا بررسی کنید.',
        };
    }
    return array_values(array_unique($recs));
}
