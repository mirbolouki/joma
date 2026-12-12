<?php
/**
 * Javad AI — Provider مدل محلی
 * ---------------------------------------------------------------------
 * Ollama، llama.cpp server و LM Studio همگی endpoint سازگار با OpenAI
 * دارند. ریجستری `local` را به همان Provider سازگار وصل می‌کند، اما
 * با پیش‌فرض‌های محلی و بدون نیاز به کلید.
 *
 * چرا مهم است: اگر همه Providerهای بیرونی قطع شوند، مدل محلی روی
 * زیرساخت کلینیک تنها مسیر «هوش مصنوعی واقعی» باقی می‌ماند.
 */

declare(strict_types=1);

function llm_provider_local(array $req, array $cfg): array
{
    $cfg['provider_name'] = 'local';
    $cfg['base_url'] = $cfg['base_url'] ?: 'http://127.0.0.1:11434/v1'; // Ollama default
    $cfg['api_key'] = '';
    return llm_provider_openai_compatible($req, $cfg);
}

/** آیا مدل محلی پاسخ می‌دهد؟ بدون ارسال هیچ داده‌ای از مراجع. */
function llm_local_probe(array $cfg): bool
{
    $base = rtrim((string)($cfg['base_url'] ?? 'http://127.0.0.1:11434/v1'), '/');
    $res = llm_http_get($base . '/models', [], 2);
    return (bool)($res['ok'] ?? false);
}
