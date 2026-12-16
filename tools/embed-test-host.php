<?php
/**
 * پوستهٔ آزمون رفتاری embed — خروجی embed.php را مثل هاست واقعی تولید می‌کند.
 * =====================================================================
 * • data/ موقت است؛ هیچ دادهٔ واقعی خوانده یا نوشته نمی‌شود.
 * • نشست موقت است (بدون کوکی).
 * • اجرا: node tools/php-wasm-at.mjs 7.4 tools/embed-test-host.php
 */

$dataDir = sys_get_temp_dir() . '/javad-embedbeh-' . bin2hex(random_bytes(4));
@mkdir($dataDir, 0775, true);
putenv('JAVAD_DATA_DIR=' . $dataDir);
putenv('JOMA_LLM_PROVIDER=mock');
putenv('JAVAD_ENABLED=1');
putenv('JAVAD_ACCESS_MODE=internal');

$sessDir = $dataDir . '/sessions';
@mkdir($sessDir, 0775, true);
session_save_path($sessDir);
ini_set('session.use_cookies', '0');
ini_set('session.cache_limiter', '');
session_id('beh' . substr(bin2hex(random_bytes(6)), 0, 8));
@session_start();

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'javad-behavior-test';
$_SERVER['HTTP_HOST'] = 'my.mirbolouki.com';
$_SERVER['SCRIPT_NAME'] = '/javad-ai/embed.php';
$_SERVER['REQUEST_URI'] = '/javad-ai/embed.php';
$_SERVER['HTTPS'] = 'on';

require dirname(__DIR__) . '/javad-ai/embed.php';

// پاک‌سازی data موقت (فقط همین پوشهٔ موقت)
$rm = function (string $d) use (&$rm): void {
    if (!is_dir($d)) {
        return;
    }
    foreach (scandir($d) ?: [] as $f) {
        if ($f === '.' || $f === '..') {
            continue;
        }
        $p = $d . '/' . $f;
        is_dir($p) ? $rm($p) : @unlink($p);
    }
    @rmdir($d);
};
$rm($dataDir);
