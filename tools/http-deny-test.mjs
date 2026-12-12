#!/usr/bin/env node
/**
 * Javad AI — آزمون دسترسی HTTP به بانک دانش
 * ---------------------------------------------------------------------
 * روی پوشه‌ای که سرو می‌شود اجرا می‌شود و بررسی می‌کند:
 *   ۱. فایل دانش با URL مستقیم در دسترس نباشد
 *   ۲. مسیرهای جایگزین و نام‌های مشابه هم بسته باشند
 *   ۳. پشتیبان‌ها بسته باشند
 *   ۴. فیلدهای دیگری از ماژول که باید عمومی باشند، هنوز کار کنند
 *
 * اجرا:
 *   node tools/http-deny-test.mjs http://127.0.0.1:8102
 *
 * ⚠️ اگر .htaccess توسط وب‌سرور خوانده نشود (مثلاً python http.server)،
 *    این آزمون شکست می‌خورد — و همین، پیام درست است: روی این سرور
 *    مسدودسازی Apache اعمال نمی‌شود.
 */

const rawBase = (process.argv[2] || 'http://127.0.0.1:8102').replace(/\/$/, '');
// ریشهٔ سایت (document root) — چون این سرویس‌کننده یک سطح بالاتر از public_html است
const base = rawBase + (process.argv[3] || '');

const MUST_BE_BLOCKED = [
  '/javad-ai/knowledge/clinic.md',
  '/javad-ai/knowledge/',
  '/javad-ai/knowledge',
  '/javad-ai/knowledge/clinic.md.bak',
  '/javad-ai/knowledge/clinic.md~',
  '/javad-ai/knowledge/Clinic.md',
  '/javad-ai/knowledge/clinic.MD',
  '/javad-ai/knowledge/clinic.txt',
  '/javad-ai/knowledge/kb.md',
  '/javad-ai/knowledge/knowledge.md',
  '/javad-ai/knowledge/clinic.yml',
  '/javad-ai/knowledge/clinic.json',
  '/javad-ai/knowledge/clinic.zip',
  '/javad-ai/knowledge/clinic.sql',
  '/javad-ai-secure/knowledge/clinic.md',
  '/javad-ai-secure/knowledge/',
  '/javad-ai-secure/',
  '/javad-ai/knowledge/clinic.md.bak.md',
  '/javad-ai/../javad-ai-secure/knowledge/clinic.md',
  '/javad-ai-secure/knowledge/clinic.md%00.md',
  '/javad-ai-secure//knowledge//clinic.md',
  '/javad-ai/config.php',
  '/javad-ai/lib/knowledge.php',
  '/javad-ai/.htaccess',
  '/javad-ai/README.txt',
];

const MUST_STILL_WORK = [
  '/javad-ai/assets/javad.css',
  '/javad-ai/assets/javad.js',
];

let pass = 0, fail = 0;
const fails = [];

async function probe(path) {
  try {
    const res = await fetch(base + path, { redirect: 'manual' });
    const body = res.status === 200 ? await res.text() : '';
    return { status: res.status, body };
  } catch (e) {
    return { status: 0, body: '', err: String(e.message) };
  }
}

console.log('Javad AI — آزمون مسدودسازی HTTP');
console.log('میزبان: ' + base + '\n');

for (const p of MUST_BE_BLOCKED) {
  const r = await probe(p);
  // 0 یعنی اتصال بسته شد یا درخواست رد شد — بلاک محسوب می‌شود
  const blocked = r.status === 403 || r.status === 404 || r.status === 401 || r.status === 0 || r.status === 400;
  // اگر ۲۰۰ داد ولی محتوای دانش در بدنه بود، شکست قطعی
  const leaked = r.status === 200 && /وضعیت\s*:/.test(r.body);
  const ok = blocked && !leaked;

  if (ok) { pass++; console.log(`  ✅ ${p}  → ${r.status}`); }
  else {
    fail++;
    fails.push(p);
    console.log(`  ❌ ${p}  → ${r.status}${leaked ? '  (محتوا نشت کرد!)' : ''}`);
  }
}

console.log('');
for (const p of MUST_STILL_WORK) {
  const r = await probe(p);
  const ok = r.status === 200 && r.body.length > 100;
  if (ok) { pass++; console.log(`  ✅ ${p}  → 200 (عمومی، درست)`); }
  else { fail++; fails.push(p); console.log(`  ❌ ${p}  → ${r.status} (باید عمومی باشد)`); }
}

console.log('\n' + '═'.repeat(60));
console.log(`PASS=${pass} FAIL=${fail} TOTAL=${pass + fail}`);
if (fail > 0) {
  console.log('ناموفق: ' + fails.join(', '));
  console.log('\n⚠️ اگر میزبان python http.server است، .htaccess اجرا نمی‌شود.');
  console.log('   این آزمون باید روی Apache/cPanel با .htaccess واقعی اجرا شود.');
  process.exit(1);
}
console.log('✅ همهٔ مسیرهای حساس بسته و مسیرهای عمومی سالم');
