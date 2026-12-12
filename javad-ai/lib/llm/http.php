<?php
/**
 * Javad AI — لایه HTTP خنثی
 * ---------------------------------------------------------------------
 * همان پیاده‌سازی قبلی (curl با fallback به stream) که فقط به این فایل
 * منتقل شد تا منطق Provider به آن وابسته نباشد.
 *
 * ⚠️ حفظ رفتار عیناً — هیچ تغییری در گزینه‌ها یا مهلت‌ها داده نشده.
 */

declare(strict_types=1);

function llm_http_post(string $url, array $headers, string $body, int $timeout): array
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

/** GET سبک برای بررسی سلامت (probe). هیچ داده‌ای از مراجع ارسال نمی‌شود. */
function llm_http_get(string $url, array $headers, int $timeout): array
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => $timeout,
        ]);
        $out = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ['ok' => $code >= 200 && $code < 300, 'code' => $code, 'raw' => $out === false ? '' : (string)$out];
    }
    $ctx = stream_context_create(['http' => [
        'method' => 'GET',
        'header' => implode("\r\n", $headers) . "\r\n",
        'timeout' => $timeout,
        'ignore_errors' => true,
    ]]);
    $out = @file_get_contents($url, false, $ctx);
    return ['ok' => $out !== false, 'code' => 0, 'raw' => $out === false ? '' : (string)$out];
}
