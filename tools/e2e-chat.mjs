#!/usr/bin/env node
/**
 * آزمون سرتاسری گفت‌وگو — بدون مرورگر
 * =====================================================================
 * همان کاری را می‌کند که یک مرورگر می‌کند:
 *   ۱. صفحه را می‌گیرد و شناسهٔ نشست و توکن CSRF را برمی‌دارد
 *   ۲. با همان نشست، پیام را به endpoint می‌فرستد
 *
 * اگر این آزمون «نشست منقضی» بدهد، در نصب واقعی هم همان اتفاق می‌افتد.
 *
 * استفاده:  node tools/e2e-chat.mjs /tmp/site
 */
import { PHP } from '@php-wasm/universal';
import { loadNodeRuntime, useHostFilesystem } from '@php-wasm/node';
import { writeFileSync, mkdirSync } from 'node:fs';

const siteDir = process.argv[2] || '/tmp/e2e/site';
const appDir = siteDir + '/javad-ai';
mkdirSync('/tmp/e2e-run', { recursive: true });

const rt = await loadNodeRuntime('8.4', { emscriptenOptions: { processId: 4244 } });
const php = new PHP(rt);
useHostFilesystem(php);

async function run(rel, { sid = '', post = null, query = '' } = {}) {
  const runner = `/tmp/e2e-run/${rel.replace(/\W/g, '_')}.php`;
  const lines = [
    '<?php',
    "$sp = '/proc/nonexistent'; session_save_path($sp);",
    `$_SERVER['REQUEST_METHOD'] = ${JSON.stringify(post ? 'POST' : 'GET')};`,
    `$_SERVER['SCRIPT_NAME'] = ${JSON.stringify('/javad-ai/' + rel)};`,
    `$_SERVER['DOCUMENT_ROOT'] = ${JSON.stringify(siteDir)};`,
    "$_SERVER['HTTP_HOST'] = 'my.mirbolouki.com';",
    "$_SERVER['HTTPS'] = 'on';",
    `$_SERVER['REQUEST_URI'] = ${JSON.stringify('/javad-ai/' + rel + query)};`,
  ];
  if (sid) lines.push(`$_COOKIE[session_name()] = ${JSON.stringify(sid)};`);
  if (post) {
    const kv = Object.entries(post).map(([k, v]) => `${JSON.stringify(k)} => ${JSON.stringify(v)}`);
    lines.push(`$_POST = [${kv.join(', ')}];`);
  }
  if (query) lines.push(`parse_str(${JSON.stringify(query.replace(/^\?/, ''))}, $_GET);`);
  lines.push(`chdir(${JSON.stringify(appDir)});`);
  lines.push("ob_start();");
  lines.push(`include ${JSON.stringify(appDir + '/' + rel)};`);
  lines.push("$out = ob_get_clean();");
  lines.push('echo $out;');
  lines.push('echo "\\n@@SESS@@";');
  lines.push('echo session_status();');
  lines.push('echo "|";');
  lines.push("echo session_id();");
  lines.push('echo "|";');
  lines.push("echo isset($_SESSION['javad_csrf']) ? 'csrf' : 'nocsrf';");
  writeFileSync(runner, lines.join('\n'));

  const r = await php.run({ scriptPath: runner });
  const text = r.text || '';
  const i = text.lastIndexOf('@@SESS@@');
  const body = i >= 0 ? text.slice(0, i) : text;
  const parts = i >= 0 ? text.slice(i + 8).trim().split('|') : [];
  return { body, status: parts[0] || '', sid: parts[1] || '', csrf: parts[2] === 'csrf' };
}

const page = await run('demo.php');
const tok = page.body.match(/"csrf":"([0-9a-f.]+)"/) || page.body.match(/csrf:\s*"([0-9a-f.]+)"/);
const token = tok ? tok[1] : '';

console.log('صفحه:      نشست=' + (page.sid ? page.sid.slice(0, 10) : 'هیچ') +
            '  توکن=' + (token ? token.slice(0, 10) : 'ندارد') + '  (' + page.body.length + ' بایت)');

let bad = 0;
// نشست دیگر لازم نیست — توکن امضاشده است. فقط توکن مهم است.
if (!page.sid) { console.log('ℹ️  نشست ساخته نشد (ذخیره‌سازی شکسته) — باید با توکن امضاشده کار کند'); }
if (!token)    { console.log('❌ توکن CSRF در صفحه نیست'); bad++; }

if (bad === 0) {
  const res = await run('api/chat.php', { sid: page.sid, post: { csrf: token, message: 'سلام' } });
  console.log('پاسخ API:  ' + res.body.slice(0, 160).replace(/\s+/g, ' '));
  if (res.body.includes('نشست شما منقضی') || res.body.includes('دوباره بارگذاری کنید')) {
    console.log('❌ توکن رد شد — آزمون CSRF شکست');
    bad++;
  }
  if (!res.body.includes('"ok"')) { console.log('❌ پاسخ JSON معتبر نیست'); bad++; }
}

console.log(bad === 0 ? '\n✅ آزمون سرتاسری درست است' : `\n${bad} خرابی`);
process.exit(bad === 0 ? 0 : 1);
