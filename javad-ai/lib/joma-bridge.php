<?php
/**
 * Javad AI — پل تعامل با JOMA (تمرین‌ها)
 * ---------------------------------------------------------------------
 * ⚠️ وضعیت: **آماده اما غیرفعال**.
 *
 * API تمرین‌های JOMA در این مرحله در دسترس نیست. طبق سیاست پروژه:
 *   • اتصال قلابی ساخته نمی‌شود.
 *   • هیچ تمرینی به‌صورت خودکار برای بیمار ساخته نمی‌شود.
 *   • هر تمرین پیشنهادی هوش مصنوعی باید تأیید درمانگر بگیرد.
 *
 * وقتی API آماده شد، فقط این سه تابع پیاده‌سازی می‌شوند و بقیه کد
 * دست نمی‌خورد (طراحی ماژولار).
 */

declare(strict_types=1);

/** آیا اتصال JOMA واقعاً برقرار است؟ (همیشه از تنظیمات خوانده می‌شود) */
function javad_joma_available(): bool
{
    $s = javad_settings_get();
    if (empty($s['features']['joma_exercises'])) {
        return false;
    }
    // هیچ نقطه پایانی پیکربندی‌نشده‌ای «متصل» شمرده نمی‌شود
    $ep = (string)($s['joma_endpoint'] ?? '');
    return $ep !== '';
}

/**
 * تمرین‌های اختصاص‌یافته به **همین** بیمار.
 * جداسازی داده: شناسه بیمار از نشست گرفته می‌شود، هرگز از ورودی.
 *
 * @return array{ok:bool,exercises:array,reason:string}
 */
function javad_joma_patient_exercises(): array
{
    if (!javad_joma_available()) {
        return ['ok' => false, 'exercises' => [], 'reason' => 'not_connected'];
    }
    $user = javad_current_user();
    if ($user === null) {
        return ['ok' => false, 'exercises' => [], 'reason' => 'no_patient_session'];
    }
    // 🔒 شناسه بیمار فقط از نشست — نه از پارامتر درخواست
    $patientId = (string)$user['id'];

    $s = javad_settings_get();
    $ep = rtrim((string)$s['joma_endpoint'], '/');

    $ch = curl_init($ep . '/exercises?patient_id=' . rawurlencode($patientId));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'X-Patient-Scope: self',
        ],
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false || $code !== 200) {
        return ['ok' => false, 'exercises' => [], 'reason' => 'upstream_error'];
    }
    $j = json_decode((string)$raw, true);
    if (!is_array($j) || !isset($j['exercises']) || !is_array($j['exercises'])) {
        return ['ok' => false, 'exercises' => [], 'reason' => 'bad_shape'];
    }

    // 🔒 فیلتر دوم در سمت ما: هر تمرین باید همان بیمار را داشته باشد
    $safe = [];
    foreach ($j['exercises'] as $ex) {
        if (!is_array($ex)) { continue; }
        if ((string)($ex['patient_id'] ?? '') !== $patientId) { continue; }
        if (($ex['approved'] ?? false) !== true) { continue; } // فقط تمرین تأییدشده درمانگر
        $safe[] = [
            'title' => (string)($ex['title'] ?? ''),
            'summary' => (string)($ex['summary'] ?? ''),
            'status' => (string)($ex['status'] ?? ''),
        ];
    }
    return ['ok' => true, 'exercises' => $safe, 'reason' => 'ok'];
}

/**
 * ثبت گزارش تمرین توسط بیمار.
 * ⚠️ فقط گزارش؛ تغییر برنامه ممنوع.
 */
function javad_joma_submit_report(int $exerciseId, string $note): array
{
    if (!javad_joma_available()) {
        return ['ok' => false, 'reason' => 'not_connected'];
    }
    $user = javad_current_user();
    if ($user === null) {
        return ['ok' => false, 'reason' => 'no_patient_session'];
    }
    return ['ok' => false, 'reason' => 'adapter_pending', 'note' => 'ثبت گزارش پس از فعال‌سازی API.'];
}

/**
 * پیشنهاد تمرین جدید — ⚠️ هرگز مستقیماً اعمال نمی‌شود.
 * فقط یک «درخواست بررسی» برای درمانگر می‌سازد.
 */
function javad_joma_propose_exercise(string $title, string $rationale): array
{
    if (!javad_joma_available()) {
        return ['ok' => false, 'reason' => 'not_connected'];
    }
    return ['ok' => false, 'reason' => 'requires_clinician_approval'];
}
