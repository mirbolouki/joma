#!/usr/bin/env node
/**
 * Javad AI — بررسی یک نصب روی دامنه/ساب‌دامین واقعی
 * ---------------------------------------------------------------------
 * اجرا:
 *   node tools/subdomain-check.mjs https://my.mirbolouki.com
 *
 * فقط GET می‌فرستد. هیچ تغییری روی سرور نمی‌دهد. هیچ کلیدی ارسال نمی‌کند.
 * کد وضعیت هر آدرس را با انتظار مقایسه می‌کند.
 *
 * ⚠️ اگر آدرس‌های محافظت‌شده با 200 پاسخ دهند، هشدار می‌دهد.
 *    پاسخ 403 قرمز «اخطار» نیست — همان «سلامت» است.
 */

const base = (process.argv[2] || '').replace(/\/$/, '');
if (!base) {
  console.error('استفاده: node tools/subdomain-check.mjs https://my.example.com');
  process.exit(2);
}

// [path, انتظار(ها), توضیح]
const CASES = [
  ['/javad-ai/diagnostics/selfcheck.php', [403], 'صفحهٔ بررسی بدون کلید — باید بسته باشد'],
  ['/javad-ai/diagnostics/knowledge.php', [403], 'صفحهٔ عیب‌یابی بدون کلید — باید بسته باشد'],
  ['/javad-ai/config.php', [403], 'پیکربندی — باید بسته باشد'],
  ['/javad-ai/lib/knowledge.php', [403], 'کد موتور دانش — باید بسته باشد'],
  ['/javad-ai/lib/pipeline.php', [403], 'خط پردازش — باید بسته باشد'],
  ['/javad-ai/.htaccess', [403], 'قواعد امنیتی — باید بسته باشد'],
  ['/javad-ai/README.txt', [403], 'راهنمای داخلی — باید بسته باشد'],
  ['/javad-ai/knowledge/clinic.md', [403, 404], 'مسیر قدیمی دانش — باید نباشد'],
  ['/javad-ai/knowledge/', [403, 404], 'پوشهٔ قدیمی — باید نباشد'],
  ['/javad-ai-secure/knowledge/clinic.md', [403, 404], 'بانک دانش — باید بسته باشد'],
  ['/javad-ai-secure/', [403, 404], 'پوشهٔ خصوصی — باید بسته باشد'],
  ['/javad-ai/tests/knowledge.php', [403, 404], 'آزمون‌ها — باید بسته باشند'],
  ['/javad-ai/assets/javad.css', [200], 'استایل — باید باز باشد'],
  ['/javad-ai/assets/javad.js', [200], 'اسکریپت — باید باز باشد'],
  ['/javad-ai/assets/owl-poses/agent3.png', [200], 'تصویر جغد — باید باز باشد'],
];

let pass = 0, fail = 0;
const bad = [];
const warn = [];

async function probe(path) {
  try {
    const ctl = AbortSignal.timeout(15000);
    const res = await fetch(base + path, { redirect: 'manual', signal: ctl });
    const body = res.status === 200 ? (await res.text()).slice(0, 4000) : '';
    return { status: res.status, body };
  } catch (e) {
    return { status: 0, body: '', err: String(e.message) };
  }
}

console.log('بررسی نصب — ' + base);
console.log('');

for (const [path, expect, label] of CASES) {
  const r = await probe(path);
  const okStatus = expect.includes(r.status);
  // نشت: اگر ۲۰۰ داد ولی محتوای حساس در بدنه بود
  const leak = r.status === 200 && (
    /<\?php|وضعیت\s*:/.test(r.body) || /api_key|JAVAD_/i.test(r.body)
  );

  if (okStatus && !leak) {
    pass++;
    console.log(`  ✅ ${label}  →  ${r.status}`);
  } else if (expect.includes(200)) {
    fail++;
    bad.push(label);
    console.log(`  ❌ ${label}  →  ${r.status || 'اتصال برقرار نشد'}`);
  } else {
    fail++;
    bad.push(label);
    console.log(`  ❌ ${label}  →  ${r.status}${leak ? '  (نشت محتوا!)' : ''}`);
  }
}

console.log('\n' + '═'.repeat(64));
console.log(`PASS=${pass}  FAIL=${fail}  TOTAL=${pass + fail}`);
if (fail === 0) {
  console.log('✅ همهٔ مسیرهای حساس بسته و همهٔ مسیرهای عمومی سالم');
} else {
  console.log('ناموفق:');
  bad.forEach((b) => console.log('  • ' + b));
}
console.log('═'.repeat(64));
