<?php
/**
 * Javad AI — نقطهٔ نصب ماژول
 * =====================================================================
 * نسخهٔ ۲.۰ — رابط کاربری بازطراحی‌شده.
 *
 * نصب — یک خط در includes/footer.php پیش از </body>:
 *
 *     <?php require_once $_SERVER['DOCUMENT_ROOT'] . '/javad-ai/owl.php'; ?>
 *
 * منطق، امنیت، پرامپت بالینی، تشخیص ریسک، کتابخانهٔ بحران، OutputGuard،
 * Redactor، احراز هویت و محدودیت نرخ همه دست‌نخورده در lib/ و api/ هستند.
 * این فایل فقط رابط نمایش را بار می‌کند.
 */

declare(strict_types=1);

if (!defined('JAVAD_ROOT')) {
    require_once __DIR__ . '/config.php';
}

// خاموش = هیچ اثری در صفحه، نه HTML نه CSS نه JS
if (!JAVAD_ENABLED) {
    return;
}

require __DIR__ . '/ui.php';
