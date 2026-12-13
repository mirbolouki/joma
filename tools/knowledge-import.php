<?php
/**
 * ابزار توسعه — ورود بستهٔ محتوای مالک به بانک دانش.
 * روی هاست اجرا نمی‌شود؛ فقط در مخزن.
 *
 *   node tools/php-wasm-driver.mjs tools/knowledge-import.php <input.json> [--write]
 *
 * بدون --write فقط گزارش می‌دهد و چیزی را تغییر نمی‌دهد.
 */

declare(strict_types=1);

define('JAVAD_ROOT', dirname(__DIR__) . '/javad-ai');
require __DIR__ . '/../javad-ai/lib/knowledge-import.php';

$args = array_slice($argv, 1);
$write = in_array('--write', $args, true);
$args = array_values(array_filter($args, static fn($a) => $a !== '--write'));

$in = $args[0] ?? '';
if ($in === '' || !is_file($in)) {
    fwrite(STDERR, "input json not found: {$in}\n");
    exit(2);
}

$raw = (string)file_get_contents($in);
$json = json_decode($raw, true);
if (!is_array($json)) {
    fwrite(STDERR, "invalid json: " . json_last_error_msg() . "\n");
    exit(2);
}

$sections = javad_knowledge_import_normalize($json);
if ($sections === []) {
    fwrite(STDERR, "no sections found in json\n");
    exit(2);
}

$result = javad_knowledge_import_build($sections);

echo "sections: {$result['sections']}\n";
echo "approved: {$result['approved']}\n";
echo "pending:  " . ($result['sections'] - $result['approved']) . "\n";
foreach ($result['warnings'] as $w) {
    echo "  ! {$w}\n";
}

$dest = dirname(__DIR__) . '/javad-ai-secure/knowledge/clinic.md';
if ($write) {
    if (is_file($dest)) {
        copy($dest, $dest . '.bak-' . date('Ymd-His'));
    }
    file_put_contents($dest, $result['markdown'], LOCK_EX);
    echo "written: {$dest} (" . strlen($result['markdown']) . " bytes)\n";
} else {
    echo "\n(dry run — add --write to apply)\n";
}
