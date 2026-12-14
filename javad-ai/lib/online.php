<?php
/**
 * Javad AI — وضعیت آنلاین (برای نشانگر سبز روی جغد)
 * =====================================================================
 * 🔒 این ماژول فقط «آماده بودنِ واقعی Provider اصلی» را می‌سنجد:
 *
 *    Provider اصلی پیکربندی‌شده + کلید + مدل + Gateway آماده
 *    و آخرین درخواست واقعی (کمتر از ۱۵ دقیقه پیش) با موفقیت پاسخ داده
 *        → online   (نقطهٔ سبز)  — شواهد واقعی، نه فقط تنظیمات
 *    آخرین درخواست واقعی ناموفق / جایگزین بوده
 *        → degraded (نقطهٔ خنثی — نه سبز)
 *    Provider خاموش / کلید یا مدل ناقص
 *        → offline  (نقطهٔ خاکستری)
 *    تنظیمات هست ولی هنوز هیچ درخواست واقعی ثبت نشده
 *        → unknown  (نقطهٔ خنثی — «صرف آماده بودن تنظیمات» سبز نمی‌شود)
 *
 * ⚠️ Provider جایگزین، «local» و «mock» هرگز online اعلام نمی‌شوند.
 * ⚠️ «صرف باز بودن صفحه» = آنلاین نیست. این تابع وضعیت واقعی سرویس را
 *    از پیکربندی و متریک‌های واقعی می‌سنجد.
 * ⚠️ هیچ درخواست شبکه‌ای نمی‌فرستد و هیچ چیزی هزینه‌ساز نیست.
 * ⚠️ هیچ چیز حساسی برنمی‌گرداند: نه کلید، نه نام Provider، نه آدرس،
 *    نه نام مدل، نه متن خطا.
 */

declare(strict_types=1);

/** Providerهایی که «آنلاینِ واقعی» محسوب می‌شوند. local/mock هرگز. */
function javad_online_primary_providers(): array
{
    return ['chabokan', 'openai_compatible', 'gemini'];
}

/**
 * هستهٔ خالص حکم — بدون خواندن فایل، بدون شبکه، قابل تست.
 *
 * @param array  $cfg        خروجی llm_config() یا ساختگی
 * @param ?bool  $recentLive null = سابقه‌ای نیست | true/false = آخرین تلاش واقعی
 * @return array{state:string,label:string,evidence:string}
 */
function javad_online_verdict(array $cfg, ?bool $recentLive = null): array
{
    $primary = (string)($cfg['provider'] ?? 'offline');
    $p = (array)($cfg['providers'][$primary] ?? []);
    $key = trim((string)($p['api_key'] ?? ''));
    $model = trim((string)($p['model'] ?? ''));

    // ۱. Provider اصلی باید یکی از سرویس‌های واقعی باشد
    if (!in_array($primary, javad_online_primary_providers(), true)) {
        return ['state' => 'offline', 'label' => 'آفلاین', 'evidence' => 'config'];
    }

    // ۲. کلید و مدل باید واقعاً تنظیم شده باشند
    if ($key === '' || $model === '') {
        return ['state' => 'offline', 'label' => 'آفلاین', 'evidence' => 'config'];
    }

    // ۳. Gateway باید Provider را «آماده» بداند
    if (function_exists('llm_provider_ready') && !llm_provider_ready($primary, $p)) {
        return ['state' => 'offline', 'label' => 'آفلاین', 'evidence' => 'config'];
    }

    // ۴. 🔒 سبز فقط با شواهد واقعی: آخرین درخواست واقعی باید موفق بوده باشد.
    //    «تنظیمات کامل است» یا «صفحه باز است» هیچ‌وقت به‌تنهایی سبز نمی‌شود.
    if ($recentLive === true) {
        return ['state' => 'online', 'label' => 'آنلاین', 'evidence' => 'metrics'];
    }
    if ($recentLive === false) {
        return ['state' => 'degraded', 'label' => 'نامشخص — آخرین درخواست ناموفق بود', 'evidence' => 'metrics'];
    }

    // ۵. پیکربندی آماده است ولی هنوز هیچ درخواست واقعی ثبت نشده
    return ['state' => 'unknown', 'label' => 'وضعیت نامشخص — هنوز درخواست واقعی ثبت نشده', 'evidence' => 'config'];
}

/** آخرین تلاش واقعی در ۱۵ دقیقهٔ اخیر — آیا Provider واقعاً جواب داد؟ */
function javad_online_recent_live(): ?bool
{
    $file = javad_data_dir() . '/metrics-' . date('Y-m') . '.jsonl';
    if (!is_file($file)) { return null; }
    $fh = @fopen($file, 'r');
    if (!$fh) { return null; }
    $lastLive = null;
    $lastAt = 0;
    while (($line = fgets($fh)) !== false) {
        $r = json_decode(trim($line), true);
        if (!is_array($r)) { continue; }
        // 🔒 فقط تماس‌های واقعی با Provider حساب می‌شوند.
        //    بحران/مسدود/محلی هیچ شاهدی بر زنده بودن Provider نیستند.
        $mode = (string)($r['execution_mode'] ?? '');
        if (in_array($mode, ['crisis_library', 'blocked', ''], true)) { continue; }
        if (($r['provider'] ?? '') === 'crisis_library') { continue; }
        // «آزمون اتصال» هم درخواست واقعی به Provider است و شاهد معتبر می‌سازد.
        $ts = strtotime((string)($r['ts'] ?? ''));
        if ($ts === false) { continue; }
        if ($ts >= $lastAt) {
            $lastAt = $ts;
            $lastLive = ($mode === 'live');
        }
    }
    fclose($fh);
    if ($lastLive === null) { return null; }
    if ((time() - $lastAt) > 900) { return null; }   // قدیمی‌تر از ۱۵ دقیقه = نامعلوم
    return $lastLive;
}

/**
 * وضعیت سرویس برای نشانگر جغد — نسخهٔ زنده (با پیکربندی واقعی).
 *
 * @return array{ok:bool,state:string,label:string,checked_at:string,evidence:string}
 */
function javad_online_status(bool $readMetrics = true): array
{
    $cfg = llm_config();
    $recent = $readMetrics ? javad_online_recent_live() : null;
    $v = javad_online_verdict($cfg, $recent);

    return [
        'ok' => true,
        'state' => $v['state'],
        'label' => $v['label'],
        'evidence' => $v['evidence'],
        'checked_at' => date('c'),
    ];
}
