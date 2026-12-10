#!/usr/bin/env node
/**
 * بررسی سلامت کلید چابکان
 * ---------------------------------------------------------------------
 * اجرا:  node tools/check-key.mjs
 *
 * این ابزار چه می‌کند:
 *   ۱. کلید را از config.local.php یا محیط می‌خواند (هرگز چاپ نمی‌کند)
 *   ۲. فهرست مدل‌های قابل‌دسترس را می‌گیرد (رایگان است، توکن مصرف نمی‌کند)
 *   ۳. وضعیت اعتبار را از هدرهای پاسخ گزارش می‌دهد
 *
 * ⚠️ هیچ پیامی به مدل نمی‌فرستد. هزینه‌ای ندارد.
 */

import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');

/** خواندن کلید از config.local.php بدون اجرای PHP. */
function keyFromLocalConfig() {
  const file = path.join(ROOT, 'panel', 'config.local.php');
  if (!fs.existsSync(file)) return null;
  const src = fs.readFileSync(file, 'utf8');
  const m = src.match(/define\(\s*['"]JOMA_AI_API_KEY['"]\s*,\s*['"]([^'"]+)['"]\s*\)/);
  if (!m) return null;
  const v = m[1].trim();
  // مقدار قالب نمونه را کلید حساب نکنید
  if (v.includes('اینجا-کلید') || v === '') return null;
  return v;
}

const KEY = process.env.CHABOKAN_API_KEY || process.env.BENCH_API_KEY || keyFromLocalConfig() || '';
const BASE = 'https://ai.chabokan.net/v1';

function line(s = '') { console.log(s); }

line('');
line('══════════════════════════════════════════');
line('  بررسی کلید چابکان');
line('══════════════════════════════════════════');
line('');

if (!KEY) {
  line('❌ کلیدی پیدا نشد.');
  line('');
  line('   کلید را در یکی از این دو جا بگذارید:');
  line('   ۱) فایل panel/config.local.php  (پیشنهاد می‌شود)');
  line('   ۲) یا:  export CHABOKAN_API_KEY="sk-chbk-..."');
  line('');
  process.exit(3);
}

line(`✅ کلید پیدا شد · طول ${KEY.length} کاراکتر`);
line(`   شروع با: ${KEY.slice(0, 8)}…  (بقیه چاپ نمی‌شود)`);
line(`   قالب: ${/^sk-chbk-/.test(KEY) ? '✅ درست' : '⚠️ غیرمنتظره — معمولاً با sk-chbk- شروع می‌شود'}`);
line('');

// ── فهرست مدل‌ها
line('── در حال بررسی اتصال (بدون مصرف توکن) …');
let res;
try {
  const ctrl = new AbortController();
  const t = setTimeout(() => ctrl.abort(), 20000);
  res = await fetch(`${BASE}/models`, {
    headers: { Authorization: `Bearer ${KEY}`, Accept: 'application/json' },
    signal: ctrl.signal,
  });
  clearTimeout(t);
} catch (e) {
  line('');
  line(`❌ اتصال برقرار نشد: ${e.name === 'AbortError' ? 'مهلت تمام شد' : e.message}`);
  line('   احتمال: اینترنت قطع است، یا از داخل ایران دسترسی محدود شده.');
  process.exit(1);
}

line('');
line(`── پاسخ سرور: ${res.status}`);

if (res.status === 401 || res.status === 403) {
  line('');
  line('❌ کلید معتبر نیست.');
  line('   کلید را دوباره کپی کنید — مطمئن شوید فاصله یا کاراکتر اضافه ندارد.');
  process.exit(1);
}
if (res.status === 402) {
  line('');
  line('⚠️ اعتبار حساب صفر است.');
  line('   باید کیف پول را شارژ کنید (حداقل ۱ دلار).');
  process.exit(1);
}
if (!res.ok) {
  line('');
  line(`⚠️ سرور پاسخ ${res.status} داد.`);
  process.exit(1);
}

// ── هدرهای اعتبار (اگر موجود باشند)
line('');
const interesting = ['x-ratelimit-limit', 'x-ratelimit-remaining',
  'x-chabokan-credit', 'x-credit-remaining', 'x-balance',
  'x-chabokan-balance', 'x-quota-remaining'];
let sawCredit = false;
for (const h of interesting) {
  const v = res.headers.get(h);
  if (v) { line(`   ${h}: ${v}`); sawCredit = true; }
}
if (!sawCredit) {
  line('   (سرور اطلاعات اعتبار را در هدر نفرستاد — در پنل چابکان ببینید)');
}

// ── مدل‌ها
let data = null;
try { data = await res.json(); } catch { /* بدنه غیر JSON */ }
const ids = (data?.data ?? []).map((m) => m.id).filter(Boolean).sort();

line('');
line('✅ اتصال برقرار است — کلید کار می‌کند.');
line('');
line(`── ${ids.length} مدل در دسترس است`);

if (ids.length) {
  const free = ids.filter((id) => /(:free|free$)/i.test(id));
  line('');
  line(`مدل‌های رایگان (${free.length}):`);
  for (const f of free.slice(0, 15)) line(`   • ${f}`);

  // مدل‌های منتخب پروژه در دسترس‌اند؟
  const wanted = [
    'meta/muse-ember-1.1:free',
    'nvidia/nemotron-3.5-lightning:free',
    'deepseek/deepseek-flash-latest',
    'qwen/qwen4-35b-a3b',
    'anthropic/claude-haiku-5.5',
    'anthropic/claude-sonnet-5.5',
  ];
  line('');
  line('مدل‌های منتخب پروژه:');
  for (const w of wanted) {
    line(`   ${ids.includes(w) ? '✅' : '❌'} ${w}`);
  }
}

line('');
line('══════════════════════════════════════════');
line('  گام بعد: node tools/benchmark/run.mjs --list-models');
line('══════════════════════════════════════════');
line('');
