#!/usr/bin/env node
/**
 * بررسی نحوی همهٔ فایل‌های PHP بدون اجرا.
 * استفاده:  node tools/php-lint.mjs            (همهٔ فایل‌ها)
 *           node tools/php-lint.mjs path.php   (یک فایل)
 *
 * چرا لازم است: یک خطای نحوی در فایلی که به هاست می‌رود یعنی
 * «خطای ۵۰۰» برای مالک سایت — و آزمون‌هایی که فایل را فقط
 * می‌خوانند آن را نمی‌گیرند.
 */
import { loadNodeRuntime, useHostFilesystem } from '@php-wasm/node';
import { PHP } from '@php-wasm/universal';
import { readdirSync } from 'node:fs';
import path from 'node:path';

const target = process.argv[2];
const files = [];

function walk(dir) {
  for (const e of readdirSync(dir, { withFileTypes: true })) {
    const p = path.join(dir, e.name);
    if (e.isDirectory()) {
      if (['node_modules', '.git', 'data', 'downloads'].includes(e.name)) continue;
      walk(p);
    } else if (e.name.endsWith('.php')) {
      files.push(p);
    }
  }
}

if (target) { files.push(path.resolve(target)); }
else { walk(process.cwd()); }

const rt = await loadNodeRuntime('8.4', { emscriptenOptions: { processId: 4243 } });
const php = new PHP(rt);
useHostFilesystem(php);

let bad = 0;
for (const f of files) {
  const code = `<?php $c = file_get_contents(${JSON.stringify(f)}); token_get_all($c, TOKEN_PARSE); echo "OK";`;
  const r = await php.run({ code });
  if (!r.text.includes('OK')) {
    bad++;
    console.log('❌ ' + path.relative(process.cwd(), f));
    console.log('   ' + (r.errors || r.text).split('\n').filter(Boolean).slice(0, 3).join('\n   '));
  }
}
console.log(`\n${files.length} فایل بررسی شد — ${bad} خطای نحوی`);
process.exit(bad === 0 ? 0 : 1);
