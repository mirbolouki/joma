/**
 * اجرای یک اسکریپت PHP در WebAssembly (بدون نیاز به نصب PHP روی سیستم)
 * استفاده:  node tools/php-wasm-driver.mjs panel/tests/run.php
 * پيش‌نياز:  npm install  (در همین پوشه tools)
 */
import { loadNodeRuntime, useHostFilesystem } from '@php-wasm/node';
import { PHP } from '@php-wasm/universal';
import path from 'node:path';

const file = process.argv[2];
if (!file) {
  console.error('مسیر فایل PHP را بدهید');
  process.exit(2);
}
const abs = path.resolve(file);
const rt = await loadNodeRuntime('8.4', { emscriptenOptions: { processId: 4242 } });
const php = new PHP(rt);
useHostFilesystem(php);
const r = await php.run({ scriptPath: abs });
process.stdout.write(r.text);
if (r.errors) process.stderr.write(r.errors);
process.exit(0);
