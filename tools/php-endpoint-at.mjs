/** اجرای endpoint با شبیه‌سازی درخواست: وضعیت + هدرها + بدنه
 * usage: node tools/php-endpoint-at.mjs <8.3> <wrapper.php> */
import { loadNodeRuntime, useHostFilesystem } from '@php-wasm/node';
import { PHP } from '@php-wasm/universal';
import path from 'node:path';
const ver = process.argv[2], file = process.argv[3];
const rt = await loadNodeRuntime(ver, { emscriptenOptions: { processId: 4244 } });
const php = new PHP(rt);
useHostFilesystem(php);
const r = await php.run({ scriptPath: path.resolve(file) });
console.log('STATUS=' + (r.httpStatusCode ?? '?'));
const h = r.headers || {};
for (const k of Object.keys(h).sort()) console.log('H ' + k + ': ' + (Array.isArray(h[k]) ? h[k].join(', ') : h[k]));
console.log('--- BODY ---');
process.stdout.write(r.text || '');
if (r.errors) { console.log('--- PHP-ERRORS ---'); process.stdout.write(r.errors); }

process.exit(0);
