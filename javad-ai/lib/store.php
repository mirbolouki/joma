<?php
/**
 * Javad AI — ذخیره‌سازی حداقلی
 * ---------------------------------------------------------------------
 * قاعده: هیچ متن مکالمه‌ای ذخیره نمی‌شود. فقط متریک فنی.
 * حافظه گفتگو در نشست PHP است (سمت کلینیک)، نه در Provider.
 */

declare(strict_types=1);

function javad_data_dir(): string
{
    $d = JAVAD_DATA_DIR;
    if (!is_dir($d)) {
        @mkdir($d, 0775, true);
    }
    return $d;
}

/** ثبت یک رکورد متریک — بدون متن پیام. */
function javad_log_call(array $entry): void
{
    $allowed = ['ts', 'request_id', 'provider', 'model', 'execution_mode',
        'latency_ms', 'risk_level', 'country', 'guard_actions', 'tokens_in',
        'tokens_out', 'error_code', 'fallback_reason', 'purpose'];
    $clean = [];
    foreach ($allowed as $k) {
        if (array_key_exists($k, $entry)) {
            $clean[$k] = $entry[$k];
        }
    }
    $clean['ts'] = $clean['ts'] ?? date('c');

    $file = javad_data_dir() . '/metrics-' . date('Y-m') . '.jsonl';
    @file_put_contents($file, json_encode($clean, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
}

/** شمارش روزانه برای محدودیت نرخ. */
function javad_daily_count(string $userId): int
{
    $file = javad_data_dir() . '/usage.json';
    $data = [];
    if (is_file($file)) {
        $raw = @file_get_contents($file);
        $data = $raw ? (json_decode($raw, true) ?: []) : [];
    }
    $key = date('Y-m-d') . '|' . $userId;
    return (int)($data[$key] ?? 0);
}

function javad_daily_increment(string $userId): void
{
    $file = javad_data_dir() . '/usage.json';
    $data = [];
    if (is_file($file)) {
        $raw = @file_get_contents($file);
        $data = $raw ? (json_decode($raw, true) ?: []) : [];
    }
    // پاکسازی روزهای گذشته
    $today = date('Y-m-d');
    foreach ($data as $k => $v) {
        if (!str_starts_with($k, $today)) {
            unset($data[$k]);
        }
    }
    $key = $today . '|' . $userId;
    $data[$key] = (int)($data[$key] ?? 0) + 1;
    @file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX);
}

/** وضعیت تنظیم کلید — فقط «هست/نیست»، هرگز مقدار. */
function javad_key_status(): array
{
    $cfg = llm_config();
    $p = (string)$cfg['provider'];
    $key = (string)($cfg['providers'][$p]['api_key'] ?? '');
    return [
        'configured' => $key !== '',
        'provider' => $p,
        'model' => (string)($cfg['providers'][$p]['model'] ?? ''),
        'base_url' => (string)($cfg['providers'][$p]['base_url'] ?? ''),
    ];
}
