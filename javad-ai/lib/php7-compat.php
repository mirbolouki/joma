<?php
/**
 * Javad AI — سازگاری با PHP 7
 * ---------------------------------------------------------------------
 * تابع‌های زیر فقط در PHP 8 اضافه شده‌اند. بعضی هاست‌های اشتراکی هنوز
 * PHP 7 دارند — این فایل نسخهٔ معادل را تعریف می‌کند (فقط اگر نباشد).
 *
 * هیچ رفتاری عوض نمی‌شود؛ خروجی دقیقاً همان تابع‌های PHP 8 است.
 */

declare(strict_types=1);

if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool
    {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool
    {
        return $needle === '' || strpos($haystack, $needle) === 0;
    }
}

if (!function_exists('str_ends_with')) {
    function str_ends_with(string $haystack, string $needle): bool
    {
        if ($needle === '') {
            return true;
        }
        return substr($haystack, -strlen($needle)) === $needle;
    }
}
