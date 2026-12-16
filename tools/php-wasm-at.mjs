/** اجرای یک فایل PHP با نسخهٔ دلخواه: node tools/php-wasm-at.mjs 8.3 file.php */
import { loadNodeRuntime, useHostFilesystem } from '@php-wasm/node';
import { PHP } from '@php-wasm/universal';
import path from 'node:path';
const ver = process.argv[2];
const file = process.argv[3];
if (!ver || !file) { console.error('usage: node tools/php-wasm-at.mjs <7.4|8.0|8.1|8.2|8.3|8.4> <file.php>'); process.exit(2); }
const rt = await loadNodeRuntime(ver, { emscriptenOptions: { processId: 4243 } });
const php = new PHP(rt);
useHostFilesystem(php);
const r = await php.run({ scriptPath: path.resolve(file) });
process.stdout.write(r.text);
if (r.errors) process.stderr.write(r.errors);
process.exit(0);
