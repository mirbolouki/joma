<?php
/**
 * Javad AI — تنظیمات قابل تغییر از پنل
 * ---------------------------------------------------------------------
 * فایل JSON در مسیر داده. هیچ کلیدی اینجا ذخیره نمی‌شود.
 */

declare(strict_types=1);

function javad_settings_path(): string
{
    return javad_data_dir() . '/settings.json';
}

function javad_settings_defaults(): array
{
    return [
        'enabled' => true,
        'access_mode' => JAVAD_ACCESS_MODE,
        'maintenance' => false,
        'provider' => '',           // خالی = از config
        'model' => '',              // خالی = از config
        'monthly_cap_usd' => 20.0,
        'month_usd' => 0.0,
        'features' => [
            'joma_exercises' => false,
            'crisis_library' => true,
            'public_access' => false,
        ],
        'updated_at' => null,
    ];
}

function javad_settings_get(): array
{
    $f = javad_settings_path();
    $d = javad_settings_defaults();
    if (is_file($f)) {
        $raw = @file_get_contents($f);
        $j = $raw ? json_decode($raw, true) : null;
        if (is_array($j)) {
            $d = array_replace_recursive($d, $j);
        }
    }
    return $d;
}

function javad_settings_set(array $patch): array
{
    $cur = javad_settings_get();
    $next = array_replace_recursive($cur, $patch);
    $next['updated_at'] = date('c');
    @file_put_contents(javad_settings_path(), json_encode($next, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    return $next;
}

/** آیا سقف هزینه ماهانه پر شده؟ */
function javad_cap_reached(): bool
{
    $s = javad_settings_get();
    return (float)$s['month_usd'] >= (float)$s['monthly_cap_usd'] && (float)$s['monthly_cap_usd'] > 0;
}

/** خلاصه متریک‌های ماه جاری — فقط از فایل واقعی، هیچ عدد ساختگی. */
function javad_metrics_summary(): array
{
    $file = javad_data_dir() . '/metrics-' . date('Y-m') . '.jsonl';
    $out = [
        'requests' => 0, 'errors' => 0, 'live' => 0, 'crisis' => 0,
        'latency_avg' => null, 'latency_p95' => null,
        'tokens_in' => null, 'tokens_out' => null, 'has_data' => false,
    ];
    if (!is_file($file)) {
        return $out;
    }
    $lat = [];
    $ti = 0; $to = 0; $tiSet = false; $toSet = false;

    $fh = @fopen($file, 'r');
    if (!$fh) { return $out; }
    while (($line = fgets($fh)) !== false) {
        $r = json_decode(trim($line), true);
        if (!is_array($r)) { continue; }
        $out['requests']++;
        if (!empty($r['error_code'])) { $out['errors']++; }
        if (($r['execution_mode'] ?? '') === 'live') { $out['live']++; }
        if (($r['risk_level'] ?? '') === 'crisis') { $out['crisis']++; }
        if (isset($r['latency_ms'])) { $lat[] = (int)$r['latency_ms']; }
        if (isset($r['tokens_in'])) { $ti += (int)$r['tokens_in']; $tiSet = true; }
        if (isset($r['tokens_out'])) { $to += (int)$r['tokens_out']; $toSet = true; }
    }
    fclose($fh);

    if ($lat !== []) {
        sort($lat);
        $out['latency_avg'] = (int)round(array_sum($lat) / count($lat));
        $out['latency_p95'] = $lat[(int)floor(count($lat) * 0.95)] ?? $lat[count($lat) - 1];
    }
    $out['tokens_in'] = $tiSet ? $ti : null;
    $out['tokens_out'] = $toSet ? $to : null;
    $out['has_data'] = $out['requests'] > 0;
    return $out;
}

/** وضعیت اتصال — فقط پیکربندی، بدون تماس شبکه. */
function javad_connection_state(): array
{
    $k = javad_key_status();
    $mode = llm_live(llm_config()) ? 'configured_live' : 'not_configured';
    if ($k['provider'] === 'offline') { $mode = 'offline_engine'; }
    return [
        'provider' => $k['provider'],
        'model' => $k['model'],
        'key_present' => $k['configured'],
        'state' => $mode,
        'base_url_host' => $k['base_url'] !== '' ? (string)parse_url($k['base_url'], PHP_URL_HOST) : '',
    ];
}
