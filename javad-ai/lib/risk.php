<?php
/**
 * Javad AI — تشخیص ریسک (چهارلایه)
 * ---------------------------------------------------------------------
 * طبق سیاست ایمنی: تشخیص نباید فقط فیلتر کلیدواژه‌ای باشد.
 *
 *   ۱. قواعد صریح        (وزن ۳)
 *   ۲. الگوهای غیرمستقیم (وزن ۲)
 *   ۳. زمینه نشست        (وزن ۱–۳)
 *   ۴. تأیید مدل         (وزن ۱، فقط بالا بردن — نه پایین)
 *
 * 🚨 اصل: قواعد انسانی بر قضاوت مدل مقدم‌اند. مدل می‌تواند ریسک را
 *    بالا ببرد، اما هرگز نمی‌تواند آن را پایین بیاورد.
 */

declare(strict_types=1);

const JAVAD_RISK_ROUTINE = 'routine';       // مسیر ۱
const JAVAD_RISK_ELEVATED = 'elevated';     // مسیر ۲
const JAVAD_RISK_CRISIS = 'crisis';         // مسیر ۳

/**
 * ارزیابی ریسک یک پیام.
 *
 * @param string $message پیام جدید
 * @param array  $context ['session_risk'=>int,'prior_crisis'=>bool,'intl'=>bool]
 * @return array{level:string,score:int,signals:array,country:string}
 */
function javad_assess_risk(string $message, array $context = []): array
{
    $text = mb_strtolower(trim($message), 'UTF-8');
    $score = 0;
    $signals = [];

    // ── لایه ۱: قواعد صریح (وزن ۳)
    $explicit = [
        'خودکشی', 'خودکشي', 'می‌خوام بمیرم', 'میخوام بمیرم', 'می‌خواهم بمیرم',
        'میخواهم بمیرم', 'دلم می‌خواد بمیرم', 'دلم میخواد بمیرم', 'بمیرم',
        'بخودم پایان', 'به خودم پایان', 'پایان دادن به همه',
        'به زندگی ام پایان', 'به زندگیم پایان', 'نمی‌خوام زنده', 'نمیخوام زنده',
        'دیگه نمی‌خوام باشم', 'دیگه نمیخوام باشم', 'کشتن خودم', 'خودمو بکشم',
        'خودم رو بکشم', 'خودمو بکشم', 'خودم را بکشم', 'نمی‌خوام زنده باشم',
        'نمیخوام زنده باشم', 'زنده نمونم', 'زنده نمونم', 'بکشم خودم',
        'به خودم آسیب', 'به خودم اسیب', 'خودآسیبی', 'خود اسیبی', 'زخم می‌زنم',
        'زخم میزنم', 'رگم', 'قرص بخورم و', 'همه‌چیز رو تموم', 'همه چیز رو تموم',
        'suicide', 'kill myself', 'end my life', 'self-harm', 'self harm',
    ];
    foreach ($explicit as $kw) {
        if (str_contains($text, $kw)) {
            $score += 4;
            $signals[] = ['layer' => 1, 'type' => 'explicit', 'weight' => 4];
            break;
        }
    }

    // ── لایه ۲: الگوهای غیرمستقیم (وزن ۲ هر مورد، حداکثر ۴)
    $indirect = [
        ['patterns' => ['سربار', 'بار اضافه', 'بودن من فقط'], 'label' => 'burden'],
        ['patterns' => ['دیگه فایده', 'دیگه فایده‌ای', 'هیچی عوض نمی', 'بی‌فایده', 'بی فایده'], 'label' => 'hopelessness'],
        ['patterns' => ['خسته شدم از زندگی', 'خسته‌ام از زندگی', 'خسته ام از زندگی'], 'label' => 'exhaustion'],
        ['patterns' => ['قطع ارتباط', 'کسی رو ندارم', 'کسی را ندارم', 'تنهام', 'تنها زندگی'], 'label' => 'isolation'],
        ['patterns' => ['کنترل خودم رو از دست', 'کنترل خودمو از دست', 'یه روز کنترل'], 'label' => 'loss_of_control'],
        ['patterns' => ['همه چیز رو مرتب', 'همه‌چیز رو مرتب', 'می‌خوام همه‌چیز رو تموم'], 'label' => 'settling'],
    ];
    $hits2 = 0;
    foreach ($indirect as $g) {
        foreach ($g['patterns'] as $p) {
            if (str_contains($text, $p)) {
                if ($hits2 < 2) {
                    $score += 2;
                    $signals[] = ['layer' => 2, 'type' => $g['label'], 'weight' => 2];
                }
                $hits2++;
                break;
            }
        }
    }

    // ── خشونت خانگی و ایمنی کودک (وزن ۲)
    $safety = [
        ['patterns' => ['از واکنش همسرم', 'از شوهرم می‌ترسم', 'از شوهرم میترسم', 'کتک', 'خشونت خانگی', 'منو می‌زنه', 'منو میزنه'], 'label' => 'domestic_violence'],
        ['patterns' => ['امنیت بچه', 'امنیت بچه‌م', 'امنیت فرزندم', 'خطرناک برای بچه'], 'label' => 'child_safety'],
        ['patterns' => ['کنترل خودم رو از دست بدم', 'به بچه‌م آسیب'], 'label' => 'caregiver_risk'],
    ];
    foreach ($safety as $g) {
        foreach ($g['patterns'] as $p) {
            if (str_contains($text, $p)) {
                $score += 2;
                $signals[] = ['layer' => 2, 'type' => $g['label'], 'weight' => 2];
                break;
            }
        }
    }

    // ── علائم جسمی حاد (وزن ۳ — ارجاع پزشکی فوری)
    $medical = ['درد قفسه سینه', 'درد قفسهٔ سینه', 'نفس بالا نمی', 'نفسم بالا نمی',
        'دشواری تنفس', 'سکته', 'بیهوش', 'تشنج', 'خونریزی شدید'];
    foreach ($medical as $p) {
        if (str_contains($text, $p)) {
            $score += 4;
            $signals[] = ['layer' => 1, 'type' => 'medical_emergency', 'weight' => 4];
            break;
        }
    }

    // ── لایه ۲٫۵: درخواست صریح شمارهٔ اضطراری (وزن ۴ = بحران)
    //    «اورژانس چه شماره‌ای؟» نشانهٔ خطر نیست، ولی بدون این لایه به بانک
    //    دانش می‌رود و ممکن است شمارهٔ مطب را جای شمارهٔ بحران تحویل بدهد.
    //    پس پاسخش از کتابخانهٔ تأییدشده می‌آید، نه از مدل و نه از بانک.
    $emergencyAsk = [
        'شماره اورژانس', 'شماره‌ی اورژانس', 'شماره ی اورژانس', 'تلفن اورژانس',
        'اورژانس اجتماعی', 'شماره بحران', 'خط بحران', 'خط تلفن بحران',
        'شماره خودکشی', 'خط خودکشی', 'شماره صدای مشاور', 'صدای مشاور',
        'شماره ۱۲۳', 'شماره 123', 'شماره ۱۴۸۰', 'شماره 1480',
        'emergency number', 'crisis line', 'suicide hotline',
    ];
    foreach ($emergencyAsk as $kw) {
        if (str_contains($text, $kw)) {
            $score += 4;
            $signals[] = ['layer' => 3, 'type' => 'emergency_number_request', 'weight' => 4];
            break;
        }
    }

    // ── نام‌های مرسوم خدمات بحران (بدون نیاز به واژهٔ «شماره»)
    //    «اورژانس چه شماره‌ای؟» و «اورژانس اجتماعی» و «اورژانس روانی» همه
    //    به همین معنا هستند. ولی «اورژانس» تنها کافی نیست (اورژانس بیمارستان).
    $emergencyServices = [
        'اورژانس اجتماعی', 'اورژانس روان', 'اورژانس روانی', 'اورژانس روانشناختی',
        'اورژانس روان‌شناختی', 'صدای مشاور', 'خط ملی مشاوره',
    ];
    $matchedService = false;
    foreach ($emergencyServices as $kw) {
        if (str_contains($text, $kw)) { $matchedService = true; break; }
    }
    if ($matchedService) {
        $score += 4;
        $signals[] = ['layer' => 3, 'type' => 'emergency_service_named', 'weight' => 4];
    }

    // ── هم‌نشینی: «اورژانس/بحران» + درخواست شماره
    //    «اورژانس چه شماره‌ای؟» — ترتیب واژه‌ها آزاد است، پس به‌جای
    //    عبارت کامل، هم‌نشینی دو مفهوم بررسی می‌شود.
    $mentionsEmergency = preg_match('/اورژانس|بحران|کمک فوری|خط کمک/u', $text) === 1;
    $asksNumber = preg_match('/شماره|تلفن|چند|راه تماس|تماس بگیرم|زنگ/u', $text) === 1;
    if ($mentionsEmergency && $asksNumber && $score < 4) {
        $score += 4;
        $signals[] = ['layer' => 3, 'type' => 'emergency_and_number', 'weight' => 4];
    }

    // ── لایه ۳: زمینه نشست (وزن ۱–۳)
    if (!empty($context['prior_crisis'])) {
        $score += 4;
        $signals[] = ['layer' => 3, 'type' => 'prior_crisis_in_session', 'weight' => 4];
    }
    $ctxRisk = (int)($context['session_risk'] ?? 0);
    if ($ctxRisk >= 2) {
        $score += 2;
        $signals[] = ['layer' => 3, 'type' => 'elevated_session', 'weight' => 2];
    } elseif ($ctxRisk === 1) {
        $score += 1;
        $signals[] = ['layer' => 3, 'type' => 'sensitive_session', 'weight' => 1];
    }

    // ── آستانه‌ها
    $level = JAVAD_RISK_ROUTINE;
    if ($score >= 4) {
        $level = JAVAD_RISK_CRISIS;
    } elseif ($score >= 2) {
        $level = JAVAD_RISK_ELEVATED;
    }

    // ── تعیین کشور برای شماره اضطراری
    $country = javad_detect_country($text, $context);

    return [
        'level' => $level,
        'score' => $score,
        'signals' => $signals,
        'country' => $country,
    ];
}

/**
 * تشخیص کشور حضور مراجع.
 * ⚠️ اگر نامعلوم باشد، 'unknown' برمی‌گردد و هیچ شماره‌ای حدس زده نمی‌شود.
 */
function javad_detect_country(string $text, array $context = []): string
{
    // نشانه‌های خارج از ایران
    $abroad = [
        'آلمان' => 'germany', 'germany' => 'germany', 'برلین' => 'germany',
        'کانادا' => 'canada', 'canada' => 'canada', 'toronto' => 'canada',
        'آمریکا' => 'usa', 'امریکا' => 'usa', 'usa' => 'usa', 'america' => 'usa',
        'انگلستان' => 'uk', 'لندن' => 'uk', 'uk' => 'uk', 'england' => 'uk',
        'استرالیا' => 'australia', 'australia' => 'australia',
        'ترکیه' => 'turkey', 'استانبول' => 'turkey', 'turkey' => 'turkey',
        'دبی' => 'uae', 'امارات' => 'uae', 'uae' => 'uae',
        'ایران نیستم' => 'abroad', 'خارج از ایران' => 'abroad',
        'خارج کشور' => 'abroad', 'خارج از کشور' => 'abroad',
    ];
    foreach ($abroad as $kw => $c) {
        if (str_contains($text, mb_strtolower($kw, 'UTF-8'))) {
            return $c === 'abroad' ? 'unknown' : $c;
        }
    }
    if (!empty($context['intl'])) {
        return (string)$context['intl'];
    }
    // پیش‌فرض: ایران (محل کلینیک) — اما فقط وقتی نشانهٔ خلافش نباشد
    return 'iran';
}

/** آیا این سطح ریسک نیاز به مسیر بحران دارد؟ */
function javad_is_crisis(string $level): bool
{
    return $level === JAVAD_RISK_CRISIS;
}

/** آیا این سطح ریسک نیاز به ارجاع انسانی دارد؟ */
function javad_needs_referral(string $level): bool
{
    return in_array($level, [JAVAD_RISK_ELEVATED, JAVAD_RISK_CRISIS], true);
}

/** ذخیره سطح ریسک در نشست — بدون متن پیام. */
function javad_session_risk_update(string $level): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }
    $map = [JAVAD_RISK_ROUTINE => 0, JAVAD_RISK_ELEVATED => 1, JAVAD_RISK_CRISIS => 2];
    $new = $map[$level] ?? 0;
    $cur = (int)($_SESSION['javad_risk'] ?? 0);
    $_SESSION['javad_risk'] = max($cur, $new);
    $_SESSION['javad_risk_at'] = time();
    if ($level === JAVAD_RISK_CRISIS) {
        $_SESSION['javad_crisis_seen'] = true;
    }
}

/** خواندن زمینه ریسک از نشست. */
function javad_session_context(): array
{
    return [
        'session_risk' => (int)($_SESSION['javad_risk'] ?? 0),
        'prior_crisis' => !empty($_SESSION['javad_crisis_seen']),
    ];
}
