<?php
/**
 * Javad AI — تنظیمات محلی (نمونه)
 * =====================================================================
 * این فایل را کپی کنید و نامش را بگذارید:  config.local.php
 * همان پوشهٔ javad-ai/.
 *
 * ⚠️ فایل config.local.php در .gitignore است — هرگز کامیت نمی‌شود.
 * ⚠️ هیچ کلیدی را در چت، ایمیل یا GitHub نگذارید.
 * =====================================================================
 */

declare(strict_types=1);

// ── ۱. کلید صفحه‌های بررسی ────────────────────────────────────────────
// یک واژهٔ خودتان. بدون فاصله.
define('JAVAD_DIAG_KEY', 'کلیدمن');

// ── ۲. محل بانک دانش (بیرون از پوشهٔ سایت) ────────────────────────────
// مسیر کامل را از File Manager کپی کنید.
// define('JAVAD_KNOWLEDGE_FILE', '/home/USER/javad-ai-secure/knowledge/clinic.md');

// ── ۳. اتصال به سرویس هوش مصنوعی (چابکان) ─────────────────────────────
// define('JOMA_LLM_PROVIDER', 'openai_compatible');
// define('JOMA_AI_BASE_URL', 'https://ai.chabokan.net/v1');
// define('JOMA_AI_MODEL', 'openai/gpt-4o-mini');
// define('JOMA_AI_API_KEY', 'کلید-را-اینجا-بگذارید');

// ── ۴. دسترسی ─────────────────────────────────────────────────────────
// internal = فقط کاربر واردشده   |   public = برای همه
// define('JAVAD_ACCESS_MODE', 'internal');
