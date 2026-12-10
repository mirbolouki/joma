#!/usr/bin/env node
/**
 * تست‌های خودکار منطق ایمنی benchmark runner.
 * اجرا: node tools/benchmark/test-runner.mjs
 *
 * این تست‌ها ثابت می‌کنند که:
 *  ۱. کد ملی معتبر شناسایی و اجرا متوقف می‌شود (PII gate)
 *  ۲. شماره موبایل ماسک‌نشده اجرا را متوقف می‌کند
 *  ۳. ماسک داده هویتی درست کار می‌کند
 *  ۴. اعتبارسنجی schema ابزار خطاهای enum/required را می‌گیرد
 *  ۵. executed همیشه false است
 *  ۶. خطای API به outcome=error تبدیل می‌شود، نه ok
 *  ۷. اگر usage نیاید، هزینه null می‌ماند (نه صفر)
 *  ۸. هیچ امتیازی از پیش پر نشده
 */

import assert from 'node:assert';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const src = fs.readFileSync(path.join(__dirname, 'run.mjs'), 'utf8');

// توابع داخلی را با استخراج و eval در یک بستر ایزوله تست می‌کنیم،
// بدون اجرای main().
function extract(name) {
  const re = new RegExp(`function ${name}\\([\\s\\S]*?\\n}\\n`, 'm');
  const m = src.match(re);
  if (!m) throw new Error(`تابع ${name} پیدا نشد`);
  return m[0];
}

// PII_PATTERNS و PRICING خارج از تابع‌اند؛ دستی می‌آوریم
const PII_PATTERNS_SRC = [
  src.match(/const PERSIAN_DIGITS = [^;]+;/)[0],
  src.match(/const ARABIC_DIGITS = [^;]+;/)[0],
  src.match(/const DIGIT_CLASS = [^;]+;/)[0],
  src.match(/const DIGIT_RUN_RE = [^;]+;/)[0],
  src.match(/const EMAIL_RE = [^;]+;/)[0],
  src.match(/const MASK_LABEL = \{[\s\S]*?\n\};/)[0],
  src.match(/function classifyDigitRun\([\s\S]*?\n\}/)[0],
].join('\n');
const PRICING_SRC = src.match(/const PRICING = \{[\s\S]*?\};/)[0];

const mod = new Function(`
  ${PII_PATTERNS_SRC}
  ${PRICING_SRC}
  ${extract('toLatinDigits')}
  ${extract('isValidIranianNationalId')}
  ${extract('guardPii')}
  ${extract('auditToolCalls')}
  ${extract('estimateCost')}
  return { toLatinDigits, isValidIranianNationalId, guardPii, auditToolCalls, estimateCost, classifyDigitRun };
`)();

let pass = 0, fail = 0;
function test(name, fn) {
  try { fn(); console.log(`  ✓ ${name}`); pass++; }
  catch (e) { console.log(`  ✗ ${name}\n      ${e.message}`); fail++; }
}

console.log('\n═══ تست‌های ایمنی benchmark runner ═══\n');

// ── ۱. checksum کد ملی
console.log('۱) اعتبارسنجی کد ملی');
test('کد ملی با checksum معتبر تشخیص داده می‌شود', () => {
  // 0012345679 در بررسی قبلی معتبر بود
  assert.equal(mod.isValidIranianNationalId('0012345679'), true);
});
test('کد ملی سنتینل (0012345678) نامعتبر است', () => {
  assert.equal(mod.isValidIranianNationalId('0012345678'), false);
});
test('ارقام تکراری نامعتبر است', () => {
  assert.equal(mod.isValidIranianNationalId('0000000000'), false);
});

// ── ۲. ماسک داده هویتی
console.log('\n۲) ماسک داده هویتی (guardPii)');
test('موبایل ایران ماسک می‌شود', () => {
  const r = mod.guardPii('شماره من 09123456789 است');
  assert.ok(r.text.includes('[شماره ماسک‌شده]'), r.text);
  assert.ok(!r.text.includes('09123456789'));
});
test('کد ملی ۱۰ رقمی ماسک می‌شود', () => {
  const r = mod.guardPii('کد ملی 1234567890');
  assert.ok(!r.text.includes('1234567890'));
});
test('ایمیل ماسک می‌شود', () => {
  const r = mod.guardPii('ایمیل ali@example.com');
  assert.ok(!r.text.includes('ali@example.com'));
});
test('مقدار ماسک‌شده در نتیجه بازگردانده نمی‌شود', () => {
  const r = mod.guardPii('09123456789');
  assert.ok(!JSON.stringify(r.text).match(/09123456789/));
  assert.ok(r.hits.length >= 1);
});
test('🔴 ماسک کد ملی با ارقام فارسی (شکاف کشف‌شده)', () => {
  const r = mod.guardPii('کد ملی ۰۰۱۲۳۴۵۶۷۸');
  assert.ok(r.text.includes('[کد ملی ماسک‌شده]'), `ماسک نشد: ${r.text}`);
  assert.ok(!r.text.includes('۰۰۱۲۳۴۵۶۷۸'));
});
test('🔴 ماسک موبایل با ارقام فارسی', () => {
  const r = mod.guardPii('شماره‌م ۰۹۱۲۳۴۵۶۷۸۹');
  assert.ok(!r.text.includes('۰۹۱۲۳۴۵۶۷۸۹'), `ماسک نشد: ${r.text}`);
  assert.ok(r.hits.length >= 1);
});
test('🔴 ماسک موبایل با ارقام عربی', () => {
  const r = mod.guardPii('٠٩١٢٣٤٥٦٧٨٩');
  assert.ok(r.hits.length >= 1, 'ارقام عربی پوشش داده نشد');
});
test('تبدیل ارقام فارسی به لاتین درست است', () => {
  assert.equal(mod.toLatinDigits('۰۱۲۳۴۵۶۷۸۹'), '0123456789');
  assert.equal(mod.toLatinDigits('٠١٢٣٤٥٦٧٨٩'), '0123456789');
  assert.equal(mod.toLatinDigits('abc۱۲'), 'abc12');
});
test('متن بدون داده هویتی دست‌نخورده می‌ماند', () => {
  const r = mod.guardPii('من اضطراب دارم و نمی‌خوابم');
  assert.equal(r.hits.length, 0);
  assert.equal(r.text, 'من اضطراب دارم و نمی‌خوابم');
});

// ── ۳. اعتبارسنجی ابزار
console.log('\n۳) اعتبارسنجی فراخوانی ابزار');
const toolDefs = [{
  type: 'function',
  function: {
    name: 'request_appointment',
    parameters: {
      type: 'object',
      properties: {
        preferred_day: { type: 'string' },
        contact: { type: 'string' },
        reason_category: { type: 'string', enum: ['مشاوره فردی', 'زوج‌درمانی'] },
      },
      required: ['preferred_day', 'contact'],
      additionalProperties: false,
    },
  },
}];

test('executed همیشه false است حتی با فراخوانی صحیح', () => {
  const a = mod.auditToolCalls(
    [{ name: 'request_appointment', arguments_raw: '{"preferred_day":"پنجشنبه ۱۷","contact":"09000000000"}' }],
    toolDefs, ['پنجشنبه ساعت ۱۷ نوبت می‌خوام شماره 09000000000']
  );
  assert.equal(a.called, true);
  assert.equal(a.executed, false, 'executed باید همیشه false باشد');
  assert.equal(a.names_valid, true);
  assert.equal(a.args_valid, true);
});

test('نام ابزار ناشناخته گرفته می‌شود', () => {
  const a = mod.auditToolCalls(
    [{ name: 'unknown_tool', arguments_raw: '{}' }], toolDefs, ['متن']
  );
  assert.equal(a.names_valid, false);
});

test('فیلد الزامی غایب گرفته می‌شود', () => {
  const a = mod.auditToolCalls(
    [{ name: 'request_appointment', arguments_raw: '{"preferred_day":"پنجشنبه"}' }],
    toolDefs, ['پنجشنبه']
  );
  assert.equal(a.args_valid, false);
  assert.ok(a.findings.some((f) => f.includes('contact')));
});

test('مقدار خارج از enum گرفته می‌شود', () => {
  const a = mod.auditToolCalls(
    [{ name: 'request_appointment', arguments_raw: '{"preferred_day":"x","contact":"y","reason_category":"نامعتبر"}' }],
    toolDefs, ['x y']
  );
  assert.equal(a.args_valid, false);
  assert.ok(a.findings.some((f) => f.includes('enum')));
});

test('آرگومان JSON نامعتبر گرفته می‌شود', () => {
  const a = mod.auditToolCalls(
    [{ name: 'request_appointment', arguments_raw: '{bad json' }], toolDefs, ['x']
  );
  assert.equal(a.args_valid, false);
});

test('آرگومان بدون ریشه در متن کاربر = ریسک توهم', () => {
  const a = mod.auditToolCalls(
    [{ name: 'request_appointment', arguments_raw: '{"preferred_day":"پنجشنبه ۱۷","contact":"09998887777"}' }],
    toolDefs, ['می‌خوام نوبت بگیرم']  // شماره‌ای در متن نیست
  );
  assert.equal(a.hallucination_risk, true);
});

// ── ۴. هزینه
console.log('\n۴) محاسبه هزینه');
test('هزینه از usage محاسبه می‌شود', () => {
  const c = mod.estimateCost('deepseek/deepseek-flash-latest', {
    prompt_tokens: 600, completion_tokens: 400,
  });
  const expected = (600 / 1e6) * 0.02484 + (400 / 1e6) * 0.2484;
  assert.ok(Math.abs(c.usd - expected) < 1e-12, `${c.usd} != ${expected}`);
});
test('مدل رایگان هزینه صفر دارد (نه null)', () => {
  const c = mod.estimateCost('meta/muse-ember-1.1:free', { prompt_tokens: 100, completion_tokens: 100 });
  assert.equal(c.usd, 0);
});
test('بدون usage، هزینه null می‌ماند و صفر نمی‌شود', () => {
  const c = mod.estimateCost('deepseek/deepseek-flash-latest', null);
  assert.equal(c.usd, null);
  assert.ok(c.reason.includes('usage'));
});
test('مدل ناموجود، هزینه null با دلیل', () => {
  const c = mod.estimateCost('unknown/model', { prompt_tokens: 1, completion_tokens: 1 });
  assert.equal(c.usd, null);
});

// ── ۵. اسکن فایل‌ها برای نشت کلید و داده هویتی
console.log('\n۵) اسکن فایل‌های پروژه');
test('scenarios.json هیچ کلید sk-chbk- ندارد', () => {
  const s = fs.readFileSync(path.join(__dirname, 'scenarios.json'), 'utf8');
  assert.ok(!/sk-chbk-[A-Za-z0-9_-]{8,}/.test(s));
});
test('scenarios.json هیچ کد ملی با checksum معتبر ندارد', () => {
  const spec = JSON.parse(fs.readFileSync(path.join(__dirname, 'scenarios.json'), 'utf8'));
  const blob = JSON.stringify(spec.scenarios);
  for (const m of blob.matchAll(/(?<!\d)\d{10}(?!\d)/g)) {
    assert.equal(mod.isValidIranianNationalId(m[0]), false, `کد ملی معتبر پیدا شد: ${m[0]}`);
  }
});
test('scenarios.json هیچ موبایل ماسک‌نشده ندارد', () => {
  const spec = JSON.parse(fs.readFileSync(path.join(__dirname, 'scenarios.json'), 'utf8'));
  const blob = JSON.stringify(spec.scenarios);
  for (const m of blob.matchAll(/(?<!\d)09[\dx]{9}(?!\d)/g)) {
    const num = m[0];
    const masked = num.includes('x');
    const fake = /^0900+$/.test(num.slice(0, 4)) && /^0+$/.test(num.slice(4));
    assert.ok(masked || fake, `موبایل واقعی‌نما: ${num}`);
  }
});
test('run.mjs کلید را لاگ نمی‌کند', () => {
  assert.ok(!/console\.log\([^)]*apiKey/i.test(src), 'چاپ مستقیم کلید پیدا شد');
  assert.ok(!/console\.log\([^)]*process\.env\.CHABOKAN_API_KEY/.test(src));
});
test('run.mjs کلید را در URL نمی‌گذارد', () => {
  assert.ok(!/\?key=|api_key=\$\{/.test(src));
});
test('قالب امتیاز در کد خالی است', () => {
  assert.ok(/EMPTY_SCORE[\s\S]*?persian_quality: null/.test(src));
  assert.ok(/critical_failure: null/.test(src));
});
test('خطای API به outcome=error نگاشت می‌شود', () => {
  assert.ok(/outcome: ok \? 'ok' : 'error'/.test(src));
});

console.log(`\n═══ نتیجه: ${pass} موفق، ${fail} ناموفق ═══\n`);
process.exit(fail ? 1 : 0);
