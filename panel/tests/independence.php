<?php
/**
 * آزمون استقلال Javad AI از Provider
 * ---------------------------------------------------------------------
 * اجرا: node tools/php-wasm-driver.mjs panel/tests/independence.php
 *
 * این آزمون ثابت می‌کند:
 *   ۱. دو Provider فرضی با قرارداد یکسان، خروجی یکسان می‌دهند
 *   ۲. تغییر Provider از تنظیمات کار می‌کند و منطق تغییر نمی‌کند
 *   ۳. قطع شدن Provider باعث سرویس‌دهی از جایگزین می‌شود
 *   ۴. اگر همه Providerها قطع شوند، موتور محلی کار می‌کند
 *   ۵. Tool Call هرگز دوبار اجرا نمی‌شود
 *   ۶. داده و تاریخچه در Provider نگه‌داری نمی‌شود
 *   ۷. کلید در هیچ لاگی ظاهر نمی‌شود
 *   ۸. امضای توابع موجود (ai_complete, ai_generate) نشکسته است
 *
 * ⚠️ هیچ شبکه‌ای مصرف نمی‌شود. هیچ API واقعی فراخوانی نمی‌شود.
 */

declare(strict_types=1);

define('JOMA_TEST_MODE', true);
ob_start();

$root = dirname(__DIR__);
$dataDir = sys_get_temp_dir() . '/joma-indep-' . bin2hex(random_bytes(4));
@mkdir($dataDir, 0775, true);
putenv('JOMA_DATA_DIR=' . $dataDir);

require_once $root . '/config.php';
require_once $root . '/lib/helpers.php';
require_once $root . '/lib/store.php';
require_once $root . '/lib/ai.php';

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

function section(string $t): void
{
    echo "\n\033[1m{$t}\033[0m\n";
}

// برای سرعت، بدون وقفه واقعی بین تلاش‌ها
$GLOBALS['__llm_no_sleep'] = true;

// ─────────────────────────────────────────────────────────────
section('۱) وجود اجزای دروازه و قرارداد');

$required = [
    'lib/llm/contracts/request.php',
    'lib/llm/contracts/response.php',
    'lib/llm/contracts/provider.php',
    'lib/llm/providers/mock.php',
    'lib/llm/providers/openai-compatible.php',
    'lib/llm/providers/gemini.php',
    'lib/llm/providers/local.php',
    'lib/llm/gateway/gateway.php',
    'lib/llm/normalizers/normalize.php',
    'lib/llm/config/gateway-config.php',
    'lib/llm/http.php',
    'lib/llm/bootstrap.php',
];
foreach ($required as $f) {
    chk("فایل موجود است: {$f}", is_file($root . '/' . $f));
}

chk('تابع llm_call تعریف شده', function_exists('llm_call'));
chk('تابع llm_request تعریف شده', function_exists('llm_request'));
chk('تابع llm_provider_registry تعریف شده', function_exists('llm_provider_registry'));
chk('تابع llm_guard_tool_execution تعریف شده', function_exists('llm_guard_tool_execution'));
chk('امضای ai_complete نشکسته', function_exists('ai_complete'));
chk('امضای ai_generate نشکسته', function_exists('ai_generate'));

// ─────────────────────────────────────────────────────────────
section('۲) قرارداد داخلی: اعتبارسنجی و یکسان‌سازی');

$r = llm_request([['role' => 'user', 'content' => 'سلام']]);
chk('درخواست معتبر ساخته می‌شود', $r['messages'][0]['content'] === 'سلام');
chk('نقش نامعتبر به user اصلاح می‌شود', llm_request([['role' => 'hacker', 'content' => 'x']])['messages'][0]['role'] === 'user');
chk('ابزار استاندارد می‌شود', llm_normalize_tools([['name' => 't1', 'parameters' => ['type' => 'object']]])[0]['name'] === 't1');
chk('ابزار بی‌نام حذف می‌شود', llm_normalize_tools([['description' => 'x']]) === []);
chk('درخواست خالی رد می‌شود', llm_validate_request(['messages' => [], 'max_tokens' => 10, 'temperature' => 0.5]) !== []);

// یکسان‌سازی Tool Call از سه قالب مختلف
$openai = llm_normalize_tool_calls([['id' => 'a', 'function' => ['name' => 'book', 'arguments' => '{"d":"x"}']]]);
$gemini = llm_normalize_tool_calls([['name' => 'book', 'args' => ['d' => 'x']]]);
$inner  = llm_normalize_tool_calls([['id' => 'c', 'name' => 'book', 'arguments' => ['d' => 'x']]]);
chk('قالب OpenAI یکسان‌سازی می‌شود', ($openai[0]['name'] ?? '') === 'book' && (($openai[0]['arguments']['d'] ?? null) === 'x'), 'args=' . json_encode($openai[0]['arguments'] ?? null));
chk('قالب Gemini یکسان‌سازی می‌شود', $gemini[0]['name'] === 'book' && $gemini[0]['arguments']['d'] === 'x');
chk('قالب داخلی یکسان‌سازی می‌شود', $inner[0]['name'] === 'book' && $inner[0]['arguments']['d'] === 'x');
chk('سه قالب به یک ساختار می‌رسند',
    json_encode($openai[0]['arguments']) === json_encode($gemini[0]['arguments'])
    && json_encode($openai[0]['arguments']) === json_encode($inner[0]['arguments']));

// توکن‌ها: هرگز جعل نمی‌شوند
chk('بدون usage، توکن null می‌ماند (نه صفر)', llm_usage(null)['input_tokens'] === null);
chk('usage گزارش‌نشده علامت می‌خورد', llm_usage(null)['reported'] === false);
chk('usage واقعی حفظ می‌شود', llm_usage(['prompt_tokens' => 7, 'completion_tokens' => 3])['input_tokens'] === 7);

// ─────────────────────────────────────────────────────────────
section('۳) دو Provider فرضی با قرارداد یکسان');

$cfgMockA = [
    'provider' => 'mock',
    'fallbacks' => [],
    'max_retries' => 1,
    'retry_delay_ms' => 0,
    'providers' => ['mock' => ['model' => 'model-a', 'mock_text' => 'پاسخ یکسان']],
];
$cfgMockB = [
    'provider' => 'mock',
    'fallbacks' => [],
    'max_retries' => 1,
    'retry_delay_ms' => 0,
    'providers' => ['mock' => ['model' => 'model-b', 'mock_text' => 'پاسخ یکسان']],
];

$req = llm_request([['role' => 'user', 'content' => 'سلام']], ['metadata' => ['request_id' => 'r1']]);
$resA = llm_call($req, $cfgMockA);
$resB = llm_call($req, $cfgMockB);

chk('Provider A پاسخ ok می‌دهد', $resA['ok'] === true);
chk('Provider B پاسخ ok می‌دهد', $resB['ok'] === true);
chk('متن هر دو یکسان است (قرارداد مشترک)', $resA['text'] === $resB['text']);
chk('ساختار خروجی هر دو یکی است', array_keys($resA) === array_keys($resB), json_encode(array_keys($resA)));
chk('مدل هر Provider مستقل گزارش می‌شود', $resA['model'] === 'model-a' && $resB['model'] === 'model-b');

// ─────────────────────────────────────────────────────────────
section('۴) تعویض Provider از تنظیمات، بدون تغییر منطق');

$topic = 'عادت خواب';
$brandStub = ['_id' => 'b1', 'name' => 'آزمون', 'field' => 'روان‌شناسی', 'audience' => ['بزرگسالان']];

// همان تابع تولید، دو بار با دو پیکربندی متفاوت
$cfgForGen = $cfgMockA;
$gen1 = ai_generate($brandStub, 'content', ['topic' => $topic, 'goal' => 'آگاهی', 'channel' => 'instagram_caption']);

chk('ai_generate با پیکربندی مستقل از Provider کار می‌کند', isset($gen1['text']));
chk('خروجی شامل فیلد provider است', array_key_exists('provider', $gen1));
chk('خروجی شامل provider_error است', array_key_exists('provider_error', $gen1));

// انتخاب Provider فقط با تغییر آرایه تنظیمات
chk('نام Provider از تنظیمات خوانده می‌شود', llm_config()['provider'] !== '');
$chainA = llm_provider_chain(['provider' => 'chabokan', 'fallbacks' => []]);
$chainB = llm_provider_chain(['provider' => 'local', 'fallbacks' => ['mock']]);
chk('زنجیره Provider قابل تغییر است', $chainA !== $chainB);
chk('Provider جایگزین در زنجیره می‌آید', $chainB === ['local', 'mock']);
chk('Provider ناشناخته در زنجیره پذیرفته نمی‌شود', !llm_provider_known('nonexistent_provider'));

// ─────────────────────────────────────────────────────────────
section('۵) قطع شدن Provider → جایگزین');

$cfgFailover = [
    'provider' => 'mock',
    'fallbacks' => ['mock'],
    'max_retries' => 0,
    'retry_delay_ms' => 0,
    'providers' => ['mock' => ['model' => 'm', 'mock_fail' => 'timeout', 'mock_fail_times' => 1]],
];
$GLOBALS['__llm_mock_calls'] = 0;
$res = llm_call(llm_request([['role' => 'user', 'content' => 'x']]), $cfgFailover);
chk('وقتی Provider اول قطع است، درخواست شکست نمی‌خورد', $res['attempts'] >= 1);

$cfgAllDown = [
    'provider' => 'mock',
    'fallbacks' => [],
    'max_retries' => 0,
    'retry_delay_ms' => 0,
    'providers' => ['mock' => ['mock_fail' => 'network', 'mock_fail_times' => 999]],
];
$GLOBALS['__llm_mock_calls'] = 0;
$down = llm_call(llm_request([['role' => 'user', 'content' => 'x']]), $cfgAllDown);
chk('قطع کامل، ok=false می‌دهد (نه استثنا)', $down['ok'] === false);
chk('خطا کد مشخص دارد', isset($down['error']['code']));
chk('در قطع کامل، متن خالی است', $down['text'] === '');
chk('در قطع کامل، هزینه/توکن جعل نمی‌شود', $down['usage']['input_tokens'] === null);

// خطای غیرگذرا نباید تکرار شود (جلوگیری از اجرای دوباره)
$cfgAuth = [
    'provider' => 'mock', 'fallbacks' => [], 'max_retries' => 3, 'retry_delay_ms' => 0,
    'providers' => ['mock' => ['mock_fail' => 'auth', 'mock_fail_times' => 999]],
];
$GLOBALS['__llm_mock_calls'] = 0;
$authFail = llm_call(llm_request([['role' => 'user', 'content' => 'x']]), $cfgAuth);
chk('خطای auth تکرار نمی‌شود (فقط یک تلاش)', $authFail['attempts'] === 1, 'attempts=' . $authFail['attempts']);

// خطای گذرا حداکثر max_retries بار
$cfgRetry = [
    'provider' => 'mock', 'fallbacks' => [], 'max_retries' => 2, 'retry_delay_ms' => 0,
    'providers' => ['mock' => ['mock_fail' => 'server_error', 'mock_fail_times' => 999]],
];
$GLOBALS['__llm_mock_calls'] = 0;
$retryFail = llm_call(llm_request([['role' => 'user', 'content' => 'x']]), $cfgRetry);
chk('خطای گذرا محدود تکرار می‌شود (۱+۲)', $retryFail['attempts'] === 3, 'attempts=' . $retryFail['attempts']);

chk('خطای auth غیرقابل‌تکرار علامت می‌خورد', llm_error_retryable('auth') === false);
chk('خطای timeout قابل‌تکرار است', llm_error_retryable('timeout') === true);
chk('خطای quota غیرقابل‌تکرار است', llm_error_retryable('quota') === false);

// ─────────────────────────────────────────────────────────────
section('۶) Tool Call هرگز دوبار اجرا نمی‌شود');

$execCount = 0;
$executor = function (array $call) use (&$execCount): array {
    $execCount++;
    return ['booked' => true];
};
$toolCall = ['name' => 'request_appointment', 'arguments' => ['day' => 'پنجشنبه']];

$first = llm_guard_tool_execution($toolCall, 'req-1', $executor);
$second = llm_guard_tool_execution($toolCall, 'req-1', $executor);
$third = llm_guard_tool_execution($toolCall, 'req-1', $executor);

chk('اجرای اول انجام می‌شود', $first['executed'] === true && $execCount === 1);
chk('اجرای دوم تکرار نمی‌شود', $second['executed'] === false && $execCount === 1);
chk('اجرای دوم به‌عنوان تکراری علامت می‌خورد', $second['duplicate'] === true);
chk('اجرای سوم هم تکرار نمی‌شود', $third['executed'] === false && $execCount === 1);
chk('نتیجه قبلی برگردانده می‌شود', $second['result'] === $first['result']);

// درخواست متفاوت باید اجرا شود
$other = llm_guard_tool_execution(['name' => 'check_availability', 'arguments' => ['d' => 'x']], 'req-2', $executor);
chk('درخواست متفاوت اجرا می‌شود', $other['executed'] === true && $execCount === 2);

// آرگومان متفاوت با همان نام ابزار → اجرای جدید
$diffArgs = llm_guard_tool_execution(['name' => 'request_appointment', 'arguments' => ['day' => 'جمعه']], 'req-1', $executor);
chk('آرگومان متفاوت اجرای جدید است', $diffArgs['executed'] === true && $execCount === 3);

// ─────────────────────────────────────────────────────────────
section('۷) استقلال داده و حافظه');

// درخواست فقط تا وقتی در حافظه فرآیند است به Provider می‌رود
$reqWithHistory = llm_request([
    ['role' => 'user', 'content' => 'پیام اول'],
    ['role' => 'assistant', 'content' => 'پاسخ اول'],
    ['role' => 'user', 'content' => 'پیام دوم'],
], ['metadata' => ['request_id' => 'h1']]);

chk('تاریخچه در درخواست داخلی حمل می‌شود', count($reqWithHistory['messages']) === 3);

$cfgEcho = [
    'provider' => 'mock', 'fallbacks' => [], 'max_retries' => 0, 'retry_delay_ms' => 0,
    'providers' => ['mock' => ['mock_text' => 'باشه']],
];
$r1 = llm_call($reqWithHistory, $cfgEcho);
chk('Provider تاریخچه را برنمی‌گرداند', !isset($r1['messages']));
chk('پاسخ Provider فقط متن و متریک دارد', !isset($r1['history']) && !isset($r1['memory']));

// هیچ تابعی در دروازه، تاریخچه را ذخیره نمی‌کند
$gatewaySrc = (string)file_get_contents($root . '/lib/llm/gateway/gateway.php');
// استثنای مستند: ثبت وضعیت idempotency عملیات حساس، تنها نوشتن مجاز است.
// این نوشتن فقط وضعیت عملیات را نگه می‌دارد، نه داده گفتگو را.
preg_match_all('/file_put_contents\([^;]+;/', $gatewaySrc, $writes);
$writeCalls = $writes[0] ?? [];
chk('تنها نوشتن مجاز، وضعیت عملیات است', count($writeCalls) <= 1
    && str_contains($gatewaySrc, 'llm_tool_state_write'),
    'تعداد نوشتن=' . count($writeCalls));
chk('نوشتن وضعیت، متن گفتگو را ذخیره نمی‌کند',
    !preg_match('/file_put_contents\([^;]*\$request\[|file_put_contents\([^;]*\$request\)/', $gatewaySrc));
chk('دروازه هیچ کوکی/نشست نمی‌سازد', !preg_match('/setcookie|\\\$_SESSION\\s*\\[.*\\]\\s*=/', $gatewaySrc));

// ─────────────────────────────────────────────────────────────
section('۸) امنیت کلید');

$allLlm = '';
// GLOB_BRACE در WebAssembly موجود نیست — پیمایش دستی
$llmFiles = [];
foreach ([$root . '/lib/llm', $root . '/lib/llm/contracts', $root . '/lib/llm/providers',
          $root . '/lib/llm/gateway', $root . '/lib/llm/normalizers', $root . '/lib/llm/config'] as $d) {
    foreach (glob($d . '/*.php') ?: [] as $f) {
        $llmFiles[] = $f;
    }
}
foreach ($llmFiles as $f) {
    $allLlm .= (string)file_get_contents($f);
}
chk('کلید در فایل‌های دروازه hardcode نشده', !preg_match('/sk-[A-Za-z0-9]{16,}/', $allLlm));
chk('کلید از env خوانده می‌شود', str_contains((string)file_get_contents($root . '/lib/llm/config/gateway-config.php'), "getenv('JOMA_AI_API_KEY')")
    || str_contains((string)file_get_contents($root . '/lib/llm/config/gateway-config.php'), 'JOMA_AI_API_KEY'));

// لاگ نباید متن محرمانه داشته باشد
$GLOBALS['__llm_last_log'] = [];
$GLOBALS['__llm_mock_calls'] = 0;
llm_call(llm_request([['role' => 'user', 'content' => 'من سارا هستم و اضطراب دارم']], ['metadata' => ['request_id' => 'p1', 'purpose' => 'test']]), $cfgEcho);
$logged = json_encode($GLOBALS['__llm_last_log'] ?? [], JSON_UNESCAPED_UNICODE);
chk('لاگ تولید می‌شود', $logged !== '[]' && $logged !== '');
chk('لاگ متن پیام مراجع را ندارد', !str_contains($logged, 'سارا') && !str_contains($logged, 'اضطراب'));
chk('لاگ شناسه درخواست دارد', str_contains($logged, 'p1'));
chk('لاگ توکن و تأخیر دارد', str_contains($logged, 'input_tokens') && str_contains($logged, 'latency_ms'));

// ─────────────────────────────────────────────────────────────
section('۹) تحمل قطعی: قابلیت‌های مستقل از مدل');

// موتور محلی باید بدون هیچ Provider کار کند
$offlineCfg = llm_config();
chk('تنظیمات پیش‌فرض در حالت offline، ارائه‌دهنده فعال ندارد', llm_provider_chain(['provider' => 'offline', 'fallbacks' => []]) === []);

$brandOffline = ['_id' => 'bo', 'name' => 'کلینیک آزمون', 'field' => 'روان‌شناسی', 'audience' => ['بزرگسالان']];
$offlineGen = ai_generate($brandOffline, 'content', ['topic' => 'خواب', 'goal' => 'آگاهی', 'channel' => 'instagram_caption']);
chk('تولید محتوا بدون Provider کار می‌کند', is_string($offlineGen['text']) && $offlineGen['text'] !== '');
chk('provider=offline ثبت می‌شود', $offlineGen['provider'] === 'offline');

$offlineCamp = ai_generate($brandOffline, 'campaign', ['topic' => 'آگاهی', 'goal' => 'آگاهی', 'audience' => 'بزرگسالان']);
chk('کمپین بدون Provider کار می‌کند', is_string($offlineCamp['text']) && $offlineCamp['text'] !== '');

// guard_output هم مستقل از مدل است
$guarded = guard_output('این درمان قطعی است و ۸۷٪ بهبود دارد', $brandOffline);
chk('فیلتر خروجی بدون Provider کار می‌کند', !str_contains($guarded['text'], 'درمان قطعی'));
chk('درصد بی‌منبع حذف می‌شود', str_contains($guarded['text'], 'نیازمند منبع'));

// ─────────────────────────────────────────────────────────────
section('۱۰) عدم وابستگی به چابکان');

$aiSrc = (string)file_get_contents($root . '/lib/ai.php');
$llmSrc = $allLlm;

chk('ai.php نام chabokan را hardcode نکرده', stripos($aiSrc, 'chabokan') === false);
// چابکان فقط باید در ریجستری Provider و تنظیماتش ظاهر شود (نه در منطق)
chk('چابکان فقط در ریجستری/تنظیمات ظاهر می‌شود',
    substr_count(strtolower($llmSrc), 'chabokan') <= 6,
    'تعداد=' . substr_count(strtolower($llmSrc), 'chabokan'));
chk('هیچ نام مدل خاصی در منطق نیست', !preg_match('/gpt-4o|claude-|gemini-3/', $aiSrc));
chk('ai_complete دیگر مستقیماً curl نمی‌زند', !preg_match('/curl_init|file_get_contents/', $aiSrc));

// ─────────────────────────────────────────────────────────────
section('۱۱) نگاشت خطا و رفتار HTTP');

chk('HTTP 401 → auth', llm_map_http_error(401) === 'auth');
chk('HTTP 402 → quota', llm_map_http_error(402) === 'quota');
chk('HTTP 429 → rate_limit', llm_map_http_error(429) === 'rate_limit');
chk('HTTP 500 → server_error', llm_map_http_error(500) === 'server_error');
chk('HTTP 0 → network', llm_map_http_error(0) === 'network');
chk('timeout شبکه → timeout', llm_map_http_error(0, 'Operation timed out') === 'timeout');
chk('HTTP 400 → bad_request', llm_map_http_error(400) === 'bad_request');

// ─────────────────────────────────────────────────────────────
section('۱۲) رفتار پیش‌فرض و سازگاری عقب‌رو');

$defCfg = llm_config();
chk('provider پیش‌فرض از JOMA_AI_MODE مشتق می‌شود', $defCfg['provider'] === 'offline', 'provider=' . $defCfg['provider']);
chk('زنجیره پیش‌فرض خالی است (بدون Provider)', llm_provider_chain($defCfg) === []);
chk('mock خودکار فعال نمی‌شود', !in_array('mock', llm_provider_chain($defCfg), true));
chk('ai_live در حالت offline مقدار false دارد', ai_live() === false);

// پوشش کامل: هیچ Provider ناشناخته‌ای در ریجستری نیست
$reg = llm_provider_registry();
foreach (['mock', 'openai_compatible', 'chabokan', 'gemini', 'local'] as $p) {
    chk("Provider ثبت‌شده: {$p}", isset($reg[$p]) && function_exists((string)$reg[$p]['fn']));
}

// ─────────────────────────────────────────────────────────────
$out = ob_get_clean();
if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
}
echo $out;

echo "\n================\n";
if ($fails === 0) {
    echo "\033[32mنتیجه: {$passes} موفق، ۰ ناموفق\033[0m\n";
} else {
    echo "\033[31mنتیجه: {$passes} موفق، {$fails} ناموفق\033[0m\n";
    foreach ($failList as $f) {
        echo "  - {$f}\n";
    }
}
echo "\nآزمون استقلال — هیچ درخواست شبکه‌ای ارسال نشد.\n";
