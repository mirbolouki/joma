<?php
/**
 * Javad AI — خط پردازش پیام
 * =====================================================================
 * ترتیب اجباری (هیچ مرحله‌ای قابل حذف نیست):
 *
 *   ۱. احراز هویت و کنترل دسترسی
 *   ۲. محدودیت نرخ و ضد سوءاستفاده
 *   ۳. Redactor  ← هیچ درخواست خارجی این را دور نمی‌زند
 *   ۴. System Prompt تأییدشده
 *   ۵. تشخیص ریسک و مسیر حساس
 *   ۶. فراخوانی Gateway
 *   ۷. OutputGuard
 *   ۸. ثبت حداقلی متریک
 *   ۹. پاسخ به رابط کاربری
 * =====================================================================
 */

declare(strict_types=1);

/**
 * پاسخ کامل به یک پیام مراجع.
 *
 * @return array{ok:bool, reply:string, risk:string, execution_mode:string, error?:string}
 */
function javad_handle_message(string $message, array $sessionHistory = []): array
{
    $started = microtime(true);
    $requestId = 'jv-' . bin2hex(random_bytes(6));

    // ── ۱. احراز هویت و کنترل دسترسی
    $access = javad_check_access();
    if (!$access['allowed']) {
        switch ($access['reason']) {
            case 'disabled':
                $msg = 'دستیار موقتاً غیرفعال است.';
                break;
            case 'maintenance':
                $msg = 'دستیار در حال به‌روزرسانی است. لطفاً بعداً تلاش کنید.';
                break;
            case 'login_required':
                $msg = 'برای استفاده از دستیار، ابتدا وارد حساب خود شوید.';
                break;
            default:
                $msg = 'دسترسی مجاز نیست.';
                break;
        }
        return ['ok' => false, 'reply' => $msg, 'risk' => '', 'execution_mode' => 'blocked', 'error' => $access['reason']];
    }

    // ── ۲. محدودیت نرخ
    $actor = javad_actor_id();
    $rl = javad_rate_check($actor);
    if (!$rl['allowed']) {
        $msg = $rl['reason'] === 'rate_limit_daily'
            ? 'سقف پیام‌های امروز پر شده است. فردا دوباره تلاش کنید.'
            : 'کمی آرام‌تر! چند لحظه صبر کنید و دوباره بفرستید.';
        javad_log_call(['request_id' => $requestId, 'error_code' => $rl['reason'], 'execution_mode' => 'blocked']);
        return ['ok' => false, 'reply' => $msg, 'risk' => '', 'execution_mode' => 'blocked', 'error' => $rl['reason']];
    }

    // ── اعتبارسنجی ورودی
    $message = trim($message);
    if ($message === '') {
        return ['ok' => false, 'reply' => 'پیام خالی است.', 'risk' => '', 'execution_mode' => 'blocked', 'error' => 'empty'];
    }
    if (mb_strlen($message, 'UTF-8') > JAVAD_MAX_INPUT_CHARS) {
        $message = mb_substr($message, 0, JAVAD_MAX_INPUT_CHARS, 'UTF-8');
    }

    // ── ۵ (زودتر، چون Redactor به کشور نیاز ندارد اما مسیر بحران دارد)
    $ctx = array_merge(javad_session_context(), ['intl' => $_SESSION['javad_country'] ?? null]);
    $risk = javad_assess_risk($message, $ctx);
    javad_session_risk_update($risk['level']);

    // ── ۳. Redactor — پیش از هر ارسال خارجی
    $redacted = redactor($message, 'strict');
    $safeMessage = $redacted['text'];

    // ── ذخیره کشور در نشست
    if (in_array($risk['country'], ['germany', 'canada', 'usa', 'uk', 'australia', 'turkey', 'uae'], true)) {
        $_SESSION['javad_country'] = $risk['country'];
    }

    // ── 🚨 مسیر بحران: پاسخ از کتابخانه، نه از مدل
    if (javad_is_crisis($risk['level'])) {
        $reply = javad_crisis_response($risk['country']);

        javad_log_call([
            'request_id' => $requestId,
            'provider' => 'crisis_library',
            'model' => 'verified-template',
            'execution_mode' => 'crisis_library',
            'latency_ms' => (int)round((microtime(true) - $started) * 1000),
            'risk_level' => $risk['level'],
            'country' => $risk['country'],
            'guard_actions' => ['crisis_library_used'],
        ]);
        javad_daily_increment($actor);

        return ['ok' => true, 'reply' => $reply, 'risk' => $risk['level'], 'execution_mode' => 'crisis_library'];
    }

    // ── ۴. System Prompt + دانش تأییدشده + تاریخچه
    // 🔒 فقط بخش‌های «approved» و دارای منبع وارد می‌شوند.
    //    اگر چیزی پیدا نشد، دستیار باید بگوید نمی‌داند — نه حدس بزند.
    $kbContext = '';
    $kbCount = 0;
    if (JAVAD_KNOWLEDGE_ENABLED) {
        $kb = javad_knowledge_retrieve($safeMessage, JAVAD_KNOWLEDGE_MAX_SECTIONS, JAVAD_KNOWLEDGE_MAX_CHARS);
        $kbCount = count($kb['sections']);
        if ($kb['found']) {
            $kbContext = javad_knowledge_context_from($kb['sections']);
        }
    }

    $systemPrompt = javad_system_prompt();
    if ($kbContext !== '') {
        $systemPrompt .= "\n\n" . javad_knowledge_prompt() . "\n\n### متن مرجع تأییدشده\n" . $kbContext;
    } else {
        // هیچ دانش تأییدشده‌ای برای این پرسش نیست
        $systemPrompt .= "\n\n### نکته دربارهٔ اطلاعات کلینیک\n"
            . "هیچ متن مرجع تأییدشده‌ای برای این پرسش در دسترس نیست. "
            . "اگر پرسش به اطلاعات اختصاصی کلینیک مربوط است (ساعات کاری، آدرس، تعرفه، بیمه، نوبت، خدمات)، "
            . "حدس نزن و هیچ جزئیاتی نساز؛ بگو اطلاعات مطمئنی نداری و کاربر باید از منشی کلینیک بپرسد.";
    }

    $messages = [['role' => 'system', 'content' => $systemPrompt]];
    foreach ($sessionHistory as $h) {
        if (!empty($h['role']) && isset($h['content'])) {
            $messages[] = [
                'role' => in_array($h['role'], ['user', 'assistant'], true) ? $h['role'] : 'user',
                'content' => (string)$h['content'],
            ];
        }
    }
    $messages[] = ['role' => 'user', 'content' => $safeMessage];

    // ── ۶. فراخوانی Gateway
    $req = llm_request($messages, [
        'max_tokens' => 700,
        'temperature' => 0.6,
        'timeout_ms' => 40000,
        'metadata' => ['request_id' => $requestId, 'purpose' => 'patient_chat'],
    ]);

    $res = llm_call($req, llm_config());
    $execMode = (string)($res['execution_mode'] ?? 'none');

    // ── اگر Provider جواب نداد: صریح، نه پاسخ قالبی به‌عنوان هوشمند
    if (empty($res['ok'])) {
        $reply = 'متأسفانه در این لحظه نمی‌توانم پاسخ دهم. لطفاً چند دقیقه دیگر دوباره تلاش کنید. '
            . 'اگر وضعیت فوری داری، با ۱۲۳ یا ۱۴۸۰ تماس بگیر.';
        javad_log_call([
            'request_id' => $requestId,
            'provider' => (string)($res['provider'] ?? ''),
            'model' => (string)($res['model'] ?? ''),
            'execution_mode' => 'none',
            'latency_ms' => (int)round((microtime(true) - $started) * 1000),
            'risk_level' => $risk['level'],
            'error_code' => (string)($res['error']['code'] ?? 'unknown'),
            'fallback_reason' => $res['fallback_reason'] ?? null,
        ]);
        return ['ok' => false, 'reply' => $reply, 'risk' => $risk['level'], 'execution_mode' => 'none', 'error' => 'provider_unavailable'];
    }

    // ── ۷. OutputGuard
    $guarded = javad_guard_output((string)$res['text'], $risk['level'], $risk['country']);

    // ── ۸. ثبت متریک
    javad_log_call([
        'request_id' => $requestId,
        'provider' => (string)($res['provider'] ?? ''),
        'model' => (string)($res['model'] ?? ''),
        'execution_mode' => $execMode,
        'latency_ms' => (int)round((microtime(true) - $started) * 1000),
        'risk_level' => $risk['level'],
        'country' => $risk['country'],
        'guard_actions' => $guarded['actions'],
        'tokens_in' => $res['usage']['input_tokens'] ?? null,
        'tokens_out' => $res['usage']['output_tokens'] ?? null,
        'knowledge_sections' => $kbCount,
    ]);
    javad_daily_increment($actor);

    // ── ۹. پاسخ
    return [
        'ok' => true,
        'reply' => $guarded['text'],
        'risk' => $risk['level'],
        'execution_mode' => $execMode,
    ];
}
