<?php
/**
 * JOMA Studio — لایه ذخیره‌سازی فایل‌محور
 * ---------------------------------------------------------------------
 * چرا فایل و نه MySQL؟
 *   ۱) هیچ تغییری در دیتابیس موجود سامانه آزمون‌ها لازم نیست (بدون ریسک).
 *   ۲) بدون نیاز به اجرای SQL روی هاست ممکن است.
 *   ۳) هر رکورد پشتیبان نسخه‌دار دارد و بازگشت به نسخه قبل یک کلیک است.
 * اگر بعداً خواستید به MySQL مهاجرت کنید، فقط همین فایل عوض می‌شود.
 */

declare(strict_types=1);

/** مسیر پوشه یک مجموعه داده */
function store_dir(string $collection): string
{
    $allowed = ['brands', 'campaigns', 'content', 'seo', 'images', 'settings'];
    if (!in_array($collection, $allowed, true)) {
        throw new InvalidArgumentException('مجموعه داده نامعتبر است');
    }
    return JOMA_DATA . '/' . $collection;
}

/** قفل نوشتن روی یک مجموعه */
function store_lock(string $collection)
{
    $dir = JOMA_DATA . '/.locks';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $fh = @fopen($dir . '/' . $collection . '.lock', 'c');
    if ($fh) {
        @flock($fh, LOCK_EX);
    }
    return $fh;
}

function store_unlock($fh): void
{
    if (is_resource($fh)) {
        @flock($fh, LOCK_UN);
        @fclose($fh);
    }
}

/** فهرست شناسه‌های موجود در یک مجموعه */
function store_ids(string $collection): array
{
    $dir = store_dir($collection);
    if (!is_dir($dir)) {
        return [];
    }
    $ids = [];
    foreach ((array)scandir($dir) as $f) {
        if (!is_string($f) || $f === '' || $f[0] === '.') {
            continue;
        }
        if (substr($f, -5) === '.json') {
            $ids[] = substr($f, 0, -5);
        }
    }
    sort($ids);
    return $ids;
}

function store_path(string $collection, string $id): string
{
    $id = safe_id($id);
    if ($id === '') {
        throw new InvalidArgumentException('شناسه نامعتبر است');
    }
    return store_dir($collection) . '/' . $id . '.json';
}

/**
 * خواندن یک رکورد. برای مجموعه settings شناسه «app» رکورد تنظیمات است.
 */
function store_get(string $collection, string $id, array $default = []): array
{
    return json_read(store_path($collection, $id), $default);
}

/** خواندن همه رکوردهای یک مجموعه */
function store_all(string $collection): array
{
    $out = [];
    foreach (store_ids($collection) as $id) {
        $row = json_read(store_path($collection, $id), []);
        if ($row) {
            $row['_id'] = $id;
            $out[] = $row;
        }
    }
    return $out;
}

/** نوشتن رکورد همراه با پشتیبان نسخه قبل */
function store_put(string $collection, string $id, array $data, bool $backup = true): bool
{
    $id = safe_id($id);
    if ($id === '') {
        return false;
    }
    $file = store_path($collection, $id);

    if ($backup && is_file($file)) {
        store_backup($collection, $id, 'auto');
    }

    $data['_id'] = $id;
    $data['_updated_at'] = now_iso();
    if (empty($data['_created_at'])) {
        $data['_created_at'] = $data['_updated_at'];
    }
    return json_write($file, $data);
}

function store_delete(string $collection, string $id): bool
{
    $id = safe_id($id);
    if ($id === '') {
        return false;
    }
    $file = store_path($collection, $id);
    if (!is_file($file)) {
        return false;
    }
    store_backup($collection, $id, 'delete');
    return @unlink($file);
}

/** مسیر پوشه پشتیبان یک مجموعه */
function backup_dir(string $collection, string $id): string
{
    return JOMA_DATA . '/backups/' . $collection . '/' . safe_id($id);
}

/** ساخت نسخه پشتیبان از وضعیت فعلی یک رکورد */
function store_backup(string $collection, string $id, string $tag = 'manual'): ?string
{
    $file = store_path($collection, $id);
    if (!is_file($file)) {
        return null;
    }
    $dir = backup_dir($collection, $id);
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        return null;
    }
    $stamp = date('Ymd-His') . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
    $target = $dir . '/' . $stamp . '_' . preg_replace('/[^a-z]/', '', strtolower($tag)) . '.json';
    if (!@copy($file, $target)) {
        return null;
    }
    store_prune_backups($collection, $id);
    return basename($target);
}

/** نگه‌داشتن فقط N نسخه آخر */
function store_prune_backups(string $collection, string $id): void
{
    $dir = backup_dir($collection, $id);
    if (!is_dir($dir)) {
        return;
    }
    $files = array_values(array_filter((array)scandir($dir), static function ($f) {
        return is_string($f) && substr($f, -5) === '.json';
    }));
    sort($files);
    $extra = count($files) - JOMA_BACKUP_KEEP;
    if ($extra > 0) {
        foreach (array_slice($files, 0, $extra) as $old) {
            @unlink($dir . '/' . $old);
        }
    }
}

/** فهرست نسخه‌های پشتیبان یک رکورد (جدیدترین اول) */
function store_backups(string $collection, string $id): array
{
    $dir = backup_dir($collection, $id);
    if (!is_dir($dir)) {
        return [];
    }
    $files = array_values(array_filter((array)scandir($dir), static function ($f) {
        return is_string($f) && substr($f, -5) === '.json';
    }));
    rsort($files);
    $out = [];
    foreach ($files as $f) {
        $out[] = ['file' => $f, 'size' => (int)@filesize($dir . '/' . $f)];
    }
    return $out;
}

/** بازگردانی یک نسخه پشتیبان مشخص */
function store_restore(string $collection, string $id, string $backupFile): bool
{
    $backupFile = basename($backupFile);
    if (!preg_match('/^[0-9]{8}-[0-9]{6}-[a-f0-9]{4}_[a-z]*\.json$/', $backupFile)) {
        return false;
    }
    $src = backup_dir($collection, $id) . '/' . $backupFile;
    if (!is_file($src)) {
        return false;
    }
    store_backup($collection, $id, 'before-restore');
    $data = json_read($src, []);
    if (!$data) {
        return false;
    }
    return json_write(store_path($collection, $id), $data);
}

/** شمارش ساده رکوردها برای داشبورد */
function store_count(string $collection): int
{
    return count(store_ids($collection));
}
