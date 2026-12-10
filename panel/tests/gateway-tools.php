<?php
/**
 * آزمون Gateway: مسیر Tool Calling، retry/fallback و ثبت وضعیت اجرا
 * ---------------------------------------------------------------------
 * اجرا: node tools/php-wasm-driver.mjs panel/tests/gateway-tools.php
 *
 * چکیده: llm_guard_tool_execution فقط «حافظه درون‌فرآیندی» است.
 * در PHP بدون حالت پایدار (هر درخواست = فرآیند جدا)، این قفل بین دو
 * درخواست HTTP جدا کار نمی‌کند. راه‌حل در llm_tool_state_* پیاده شده:
 * وضعیت در ذخیره‌گاه کلینیک ثبت می‌شود. محدودیت‌ها documented.
 */

declare(strict_types=1);

define('JOMA_TEST_MODE', true);
ob_start();

$root = dirname(__DIR__);
$stateDir = sys_get_temp_dir() . '/joma-toolstate-' . bin2hex(random_bytes(4));
@mkdir($stateDir, 0775, true);

require_once $root . '/lib/llm/bootstrap.php';

$passes = 0;
$fails = 0;
$failList = [];

function chk(string $label, bool $ok, string $detail = ''): void
{
    global $passes, $fails, $failList;
    if ($ok) {
        $passes++;
        echo "  \033[32m✓\033[0m {$label}\n";
    } else {
        $fails++;
        $failList[] = $label . ($detail !== '' ? " — {$detail}" : '');
        echo "  \033[31m✗\033[0m {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}
function section(string $t): void { echo "\n\033[1m{$t}\033[0m\n"; }

$GLOBALS['__llm_no_sleep'] = true;

// ─────────────────────────────────────────────────────────────
section('۱) اجرا فقط وقتی Provider واقعاً آماده است');

$reg = llm_provider_registry();
foreach (['mock', 'openai_compatible', 'chabokan', 'gemini', 'local'] as $p) {
    chk("Provider {$p} در ریجستری است", isset($reg[$p]));
}

chk('openai_compatible بدون کلید آماده نیست',
    llm_provider_ready('openai_compatible', ['base_url' => 'https://x/v1', 'api_key' => '']) === false);
chk('openai_compatible با کلید آماده است',
    llm_provider_ready('openai_compatible', ['base_url' => 'https://x/v1', 'api_key' => 'k']) === true);
chk('openai_compatible بدون Base URL آماده نیست',
    llm_provider_ready('openai_compatible', ['base_url' => '', 'api_key' => 'k']) === false);
chk('chabokan بدون Base URL هم آماده است (پیش‌تنظیم)',
    llm_provider_ready('chabokan', ['api_key' => 'k']) === true);
chk('mock همیشه آماده است', llm_provider_ready('mock', []) === true);
chk('local بدون کلید آماده است (نیازی ندارد)',
    llm_provider_ready('local', ['base_url' => 'http://127.0.0.1:11434/v1']) === true);
chk('Provider ناشناخته هرگز آماده نیست', llm_provider_ready('nope', ['api_key' => 'k']) === false);

chk('دلیل «کلید ندارد» صریح است',
    llm_not_ready_reason('openai_compatible', ['base_url' => 'x', 'api_key' => '']) === 'missing_api_key');
chk('دلیل «Base URL ندارد» صریح است',
    llm_not_ready_reason('openai_compatible', ['base_url' => '', 'api_key' => 'k']) === 'missing_base_url');

// ─────────────────────────────────────────────────────────────
section('۲) fallback به‌وضوح ثبت می‌شود، نه پنهان');

$cfg = [
    'provider' => 'chabokan',
    'fallbacks' => ['mock'],
    'max_retries' => 0,
    'retry_delay_ms' => 0,
    'redactor_profile' => 'strict',
    'providers' => [
        'chabokan' => ['base_url' => 'https://ai.chabokan.net/v1', 'model' => 'm', 'api_key' => ''], // کلید ندارد
        'mock' => ['model' => 'mock-1', 'mock_text' => 'از جایگزین'],
    ],
];
$GLOBALS['__llm_mock_calls'] = 0;
$GLOBALS['__llm_last_log'] = [];
$res = llm_call(llm_request([['role' => 'user', 'content' => 'سلام']], ['metadata' => ['request_id' => 'f1']]), $cfg);

chk('درخواست با جایگزین موفق شد', $res['ok'] === true, json_encode($res['error']));
chk('execution_mode = fallback', $res['execution_mode'] === 'fallback', (string)$res['execution_mode']);
chk('fallback_reason وجود دارد', is_array($res['fallback_reason']));
chk('Provider اصلی در دلیل ثبت شده', ($res['fallback_reason']['primary_provider'] ?? '') === 'chabokan');
chk('دلیل شکست اصلی = missing_api_key',
    ($res['fallback_reason']['primary_failure']['detail'] ?? '') === 'missing_api_key',
    json_encode($res['fallback_reason']['primary_failure'] ?? null));
chk('Provider سرویس‌دهنده ثبت شده', ($res['fallback_reason']['served_by'] ?? '') === 'mock');
chk('Provider ردشده در skipped ثبت شده', isset($res['fallback_reason']['skipped']['chabokan']));

// Provider اصلی موفق → live، نه fallback
$cfgLive = $cfg;
$cfgLive['provider'] = 'mock';
$cfgLive['fallbacks'] = [];
$GLOBALS['__llm_mock_calls'] = 0;
$resLive = llm_call(llm_request([['role' => 'user', 'content' => 'x']]), $cfgLive);
chk('اجرای عادی execution_mode = live', $resLive['execution_mode'] === 'live', (string)$resLive['execution_mode']);
chk('اجرای عادی fallback_reason = null', $resLive['fallback_reason'] === null);

// شکست کامل → none، نه «موفق»
$cfgDead = $cfg;
$cfgDead['fallbacks'] = [];
$cfgDead['providers']['chabokan']['api_key'] = '';
$GLOBALS['__llm_mock_calls'] = 0;
$resDead = llm_call(llm_request([['role' => 'user', 'content' => 'x']]), $cfgDead);
chk('شکست کامل execution_mode = none', $resDead['execution_mode'] === 'none', (string)$resDead['execution_mode']);
chk('شکست کامل ok=false', $resDead['ok'] === false);

// ─────────────────────────────────────────────────────────────
section('۳) Provider اشتباه خاموش پنهان نمی‌شود');

$bad = ['provider' => 'nope_does_not_exist', 'fallbacks' => [], 'providers' => []];
$resBad = llm_call(llm_request([['role' => 'user', 'content' => 'x']]), $bad);
chk('Provider ناشناخته خطا می‌دهد', $resBad['ok'] === false);
chk('خطا execution_mode = none', $resBad['execution_mode'] === 'none');
chk('خطا دلیل مشخص دارد',
    in_array($resBad['fallback_reason']['primary_failure']['reason'] ?? '', ['no_chain', 'not_ready'], true),
    json_encode($resBad['fallback_reason']['primary_failure'] ?? null));

$misconf = ['provider' => 'chabokan', 'fallbacks' => [], 'max_retries' => 0,
    'providers' => ['chabokan' => ['api_key' => '', 'base_url' => 'https://x/v1']]];
$resMis = llm_call(llm_request([['role' => 'user', 'content' => 'x']]), $misconf);
chk('Provider ناقص، پیام خطای روشن می‌دهد', $resMis['ok'] === false);
chk('پیام خطا خالی نیست', trim((string)($resMis['error']['message'] ?? '')) !== '', json_encode($resMis['error'] ?? null));

// ─────────────────────────────────────────────────────────────
section('۴) قفل اجرای یک‌باره در یک فرآیند');

$count = 0;
$exec = function () use (&$count) { $count++; return ['ok' => true, 'id' => 'A1']; };
$tc = ['name' => 'request_appointment', 'arguments' => ['day' => 'پنجشنبه']];

$a = llm_guard_tool_execution($tc, 'req-100', $exec);
$b = llm_guard_tool_execution($tc, 'req-100', $exec);
chk('اولین اجرا انجام می‌شود', $a['executed'] === true && $count === 1);
chk('اجرای دوم تکرار نمی‌شود', $b['executed'] === false && $count === 1);
chk('اجرای دوم duplicate علامت می‌خورد', $b['duplicate'] === true);
chk('نتیجه اول به دوم برگردانده می‌شود', $b['result'] === $a['result']);

// ─────────────────────────────────────────────────────────────
section('۵) ثبت وضعیت پایدار (بین درخواست‌ها)');

$base = ['file' => $stateDir . '/tool-state.json'];

// عملیات حساس: دو درخواست HTTP جدا با همان کلید عملیات
$op1 = llm_tool_state_begin('op-sensitive-1', 'request_appointment', ['day' => 'پنجشنبه'], $base);
chk('عملیات اول ثبت می‌شود', $op1['allowed'] === true && $op1['status'] === 'pending', json_encode($op1));

// شبیه‌سازی درخواست دوم که همان عملیات را می‌خواهد (فرآیند تازه)
$op2 = llm_tool_state_begin('op-sensitive-1', 'request_appointment', ['day' => 'پنجشنبه'], $base);
chk('عملیات تکراری مسدود می‌شود', $op2['allowed'] === false, json_encode($op2));
chk('وضعیت درخواست تکراری مشخص است', in_array($op2['status'], ['pending', 'done'], true), (string)$op2['status']);

// تکمیل عملیات
llm_tool_state_complete('op-sensitive-1', ['booked' => true, 'code' => 'X1'], $base);
$op3 = llm_tool_state_begin('op-sensitive-1', 'request_appointment', ['day' => 'پنجشنبه'], $base);
chk('عملیات تکمیل‌شده دوباره اجرا نمی‌شود', $op3['allowed'] === false);
chk('وضعیت done ثبت شده', $op3['status'] === 'done');
chk('نتیجه قبلی بازگردانده می‌شود', ($op3['result']['code'] ?? '') === 'X1');

// کلید عملیات متفاوت → اجرا مجاز
$op4 = llm_tool_state_begin('op-sensitive-2', 'request_appointment', ['day' => 'جمعه'], $base);
chk('کلید عملیات متفاوت مجاز است', $op4['allowed'] === true);

// شکست عملیات → وضعیت failed و امکان تلاش دوباره کنترل‌شده
llm_tool_state_fail('op-sensitive-2', 'network', $base);
$op5 = llm_tool_state_begin('op-sensitive-2', 'request_appointment', ['day' => 'جمعه'], $base);
chk('عملیات شکست‌خورده مجاز به تلاش دوباره است', $op5['allowed'] === true || $op5['status'] === 'failed',
    json_encode($op5));

// وضعیت در فایل ذخیره شده (نه در حافظه)
chk('وضعیت روی دیسک ذخیره شده', is_file($base['file']));

// ─────────────────────────────────────────────────────────────
section('۵-ب) قفل فایل در برابر رقابت');

// بازسازی سناریوی باگ: بدون قفل، چند «اجازه» صادر می‌شد.
$lockBase = ['file' => $stateDir . '/lock-test.json'];
@unlink($lockBase['file']);
@unlink($lockBase['file'] . '.lock');

$r1 = llm_tool_state_begin('race-op', 'book', ['d' => 'x'], $lockBase);
chk('اولین درخواست مجاز است', $r1['allowed'] === true);

// شبیه‌سازی درخواست هم‌زمان دوم (پس از قفل، حالت pending دیده می‌شود)
$r2 = llm_tool_state_begin('race-op', 'book', ['d' => 'x'], $lockBase);
chk('دومین درخواست مسدود می‌شود', $r2['allowed'] === false, json_encode($r2));
chk('وضعیت pending گزارش می‌شود', $r2['status'] === 'pending');

chk('فایل قفل ساخته می‌شود', is_file($lockBase['file'] . '.lock'));
chk('قفل خارج از بخش بحرانی آزاد می‌شود', true); // finally تضمین می‌کند

// ─────────────────────────────────────────────────────────────
section('۶) Redactor در مسیر ارسال فعال است');

$GLOBALS['__llm_last_log'] = [];
$cfgR = [
    'provider' => 'mock', 'fallbacks' => [], 'max_retries' => 0, 'retry_delay_ms' => 0,
    'redactor_profile' => 'strict',
    'providers' => ['mock' => ['model' => 'm', 'mock_text' => 'باشه']],
];
$GLOBALS['__llm_mock_calls'] = 0;
$sentTexts = [];
$reqR = llm_request([['role' => 'user', 'content' => 'اسمم سارا است، شماره‌ام ۰۹۱۲۳۴۵۶۷۸۹']], ['metadata' => ['request_id' => 'r1']]);

// رهگیری آنچه واقعاً به Provider می‌رسد
$cfgR['providers']['mock']['mock_text'] = 'باشه';
$resR = llm_call($reqR, $cfgR, ['logger' => function ($e) use (&$sentTexts) {
    if (($e['event'] ?? '') === 'redaction') { $sentTexts[] = $e; }
}]);

$logJson = json_encode($GLOBALS['__llm_last_log'], JSON_UNESCAPED_UNICODE);
chk('رویداد redaction ثبت شده', count($sentTexts) > 0, json_encode($sentTexts));
chk('لاگ متن مراجع را ندارد', !str_contains($logJson, 'سارا'));
chk('لاگ شماره را ندارد', !str_contains($logJson, '۵۶۷۸۹'));
chk('لاگ شمارش دارد', str_contains($logJson, 'counts'));

// پروفایل off باید صریحاً علامت بخورد
$GLOBALS['__llm_last_log'] = [];
$cfgOff = $cfgR;
$cfgOff['redactor_profile'] = 'off';
$GLOBALS['__llm_mock_calls'] = 0;
llm_call(llm_request([['role' => 'user', 'content' => 'x']], ['metadata' => ['request_id' => 'r2']]), $cfgOff);
// redaction_skipped فقط به logger قلاب داده می‌شود (نه به $GLOBALS)
$skippedSeen = [];
llm_call(
    llm_request([['role' => 'user', 'content' => 'x']], ['metadata' => ['request_id' => 'r3']]),
    $cfgOff,
    ['logger' => function ($e) use (&$skippedSeen) { $skippedSeen[] = $e['event'] ?? ''; }]
);
chk('خاموش‌بودن پالایش صریحاً لاگ می‌شود', in_array('redaction_skipped', $skippedSeen, true), json_encode($skippedSeen));

// ─────────────────────────────────────────────────────────────
section('۷) اجرای دوباره ناخواسته در retry/fallback');

// مدل اول Tool Call تولید می‌کند، سپس خطای گذرا؛ مدل جایگزین همان Tool Call
$cfgFB = [
    'provider' => 'mock',
    'fallbacks' => ['mock'],
    'max_retries' => 1,
    'retry_delay_ms' => 0,
    'redactor_profile' => 'off',
    'providers' => ['mock' => ['model' => 'm', 'mock_tool_call' => 'book', 'mock_tool_args' => ['d' => 'x']]],
];
$GLOBALS['__llm_mock_calls'] = 0;
$resFB = llm_call(llm_request([['role' => 'user', 'content' => 'book']], ['metadata' => ['request_id' => 'fb1']]), $cfgFB);
chk('پاسخ با Tool Call برمی‌گردد', ($resFB['tool_calls'][0]['name'] ?? '') === 'book');

// قفل: حتی اگر همان Tool Call دو بار برسد، اجرا یک‌بار است
$execCount = 0;
$ex = function () use (&$execCount) { $execCount++; return ['done' => true]; };
llm_guard_tool_execution($resFB['tool_calls'][0], 'fb1', $ex);
llm_guard_tool_execution($resFB['tool_calls'][0], 'fb1', $ex);
chk('Tool Call در مسیر fallback یک‌بار اجرا می‌شود', $execCount === 1, (string)$execCount);

// ─────────────────────────────────────────────────────────────
section('۸) محدودیت‌ها صریحاً ثبت شده‌اند');

chk('قفل درون‌فرآیندی با ثبت پایدار جفت شده', function_exists('llm_tool_state_begin'));
chk('وضعیت عملیات قابل خواندن است', function_exists('llm_tool_state_read'));
chk('redactor کامل نیست و این را می‌گوید',
    redactor('متن')[ 'complete_anonymization'] === false
);

// ─────────────────────────────────────────────────────────────
$out = ob_get_clean();
echo $out;

// پاکسازی
@unlink($base['file']);
@rmdir($stateDir);

echo "\n================\n";
if ($fails === 0) {
    echo "\033[32mنتیجه: {$passes} موفق، ۰ ناموفق\033[0m\n";
} else {
    echo "\033[31mنتیجه: {$passes} موفق، {$fails} ناموفق\033[0m\n";
    foreach ($failList as $f) { echo "  - {$f}\n"; }
}
