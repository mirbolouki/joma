#!/usr/bin/env node
/**
 * آزمون رفتاری embed — اجرای واقعی جاوااسکریپت + کلیک شبیه‌سازی‌شده (jsdom)
 * ========================================================================
 * چه چیزی اثبات می‌شود (رفتاری، نه متنی):
 *   ۱) خروجی embed.php با PHP واقعی تولید و در DOM اجرا می‌شود.
 *   ۲) javad.js واقعاً توسط مرورگر (jsdom) دریافت و اجرا می‌شود.
 *   ۳) تنظیمات JAVAD_UI (embed و اسکریپت درون‌خطی ui.php) اجرا می‌شوند.
 *   ۴) کلیک روی جغد → باز شدن پنجره؛ aria-expanded=true؛ پیام خوشامد.
 *   ۵) بستن و باز کردن دوباره.
 *   ۶) هیچ خطای جاوااسکریپتی رخ نمی‌دهد.
 *   ۷) بارگذاری/نصب تکراری ویجت جلوگیری می‌شود (دو سناریو).
 *   ۸) هیچ تگ <script> جا نمی‌افتد و محتوای درون‌خطی حفظ می‌شود.
 *
 * اجرا:  node tools/embed-behavior-test.mjs [7.4|8.3|...]
 *        (پیش‌فرض: هر دو ۷.۴ و ۸.۳)
 */
import jsdomPkg from 'jsdom';
const { JSDOM, VirtualConsole, requestInterceptor } = jsdomPkg;
import { spawnSync } from 'node:child_process';
import { readFileSync, mkdtempSync, writeFileSync, rmSync } from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const REPO = path.dirname(path.dirname(fileURLToPath(import.meta.url)));
// JAVAD_DIR: پوشهٔ javad-ai هدف (پیش‌فرض: مخزن). برای آزمون روی ZIP استخراج‌شده:
//   JAVAD_DIR=/tmp/audit/v2/javad-ai node tools/embed-behavior-test.mjs
const JAVAD_DIR = process.env.JAVAD_DIR || path.join(REPO, 'javad-ai');
const args = process.argv.slice(2);
const PHP_VERSIONS = args.length ? args : ['7.4', '8.3'];

let PASS = 0, FAIL = 0;
const FAILS = [];
function ok(cond, label) {
  if (cond) { PASS++; console.log('  ✅ ' + label); }
  else { FAIL++; FAILS.push(label); console.log('  ❌ ' + label); }
}
function group(t) { console.log('\n══ ' + t); }
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
async function waitFor(fn, timeoutMs = 10000) {
  const t0 = Date.now();
  for (;;) {
    let v; try { v = fn(); } catch { v = undefined; }
    if (v) return v;
    if (Date.now() - t0 > timeoutMs) return undefined;
    await sleep(20);
  }
}

// ── تولید خروجی embed.php با PHP واقعی ─────────────────────────────────
function generateEmbed(phpVer) {
  const tmp = mkdtempSync(path.join(os.tmpdir(), 'javad-embedgen-'));
  const wrapper = path.join(tmp, 'host.php');
  writeFileSync(wrapper, `<?php
\$dataDir = sys_get_temp_dir() . '/javad-gen-' . bin2hex(random_bytes(4));
@mkdir(\$dataDir, 0775, true);
putenv('JAVAD_DATA_DIR=' . \$dataDir);
putenv('JOMA_LLM_PROVIDER=mock');
putenv('JAVAD_ENABLED=1');
putenv('JAVAD_ACCESS_MODE=internal');
\$sessDir = \$dataDir . '/sessions';
@mkdir(\$sessDir, 0775, true);
session_save_path(\$sessDir);
ini_set('session.use_cookies', '0');
ini_set('session.cache_limiter', '');
session_id('gen' . substr(bin2hex(random_bytes(6)), 0, 8));
@session_start();
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'javad-behavior-test';
$_SERVER['HTTP_HOST'] = 'my.mirbolouki.com';
$_SERVER['SCRIPT_NAME'] = '/javad-ai/embed.php';
$_SERVER['REQUEST_URI'] = '/javad-ai/embed.php';
$_SERVER['HTTPS'] = 'on';
require '${JAVAD_DIR.replace(/\\/g, '/')}/embed.php';
`);
  const r = spawnSync('node', [path.join(REPO, 'tools/php-wasm-at.mjs'), phpVer, wrapper],
    { cwd: REPO, encoding: 'utf8', maxBuffer: 32 * 1024 * 1024 });
  rmSync(tmp, { recursive: true, force: true });
  if (r.status !== 0) throw new Error(`php-wasm-at ${phpVer} failed: ${r.stderr}`);
  return r.stdout;
}

// ── interceptor: javad.js را از دیسک محلی سرو کن؛ بقیه را رد کن ────────
function makeLoader(fetched) {
  return {
    interceptors: [
      requestInterceptor((request) => {
        const u = String(request.url);
        fetched.push(u);
        if (u.endsWith('/javad.js')) {
          return new Response(readFileSync(path.join(JAVAD_DIR, 'assets/javad.js')), {
            headers: { 'Content-Type': 'application/javascript' },
          });
        }
        // css/img/غیره: پاسخ خالی (خواستهٔ آزمون — فقط مسیر JS مهم است)
        if (u.endsWith('.css')) {
          return new Response('', { headers: { 'Content-Type': 'text/css' } });
        }
        return new Response('', { status: 200 });
      }),
    ],
  };
}

async function runSuite(phpVer) {
  console.log(`\n${'═'.repeat(60)}\n  نسخهٔ PHP: ${phpVer}\n${'═'.repeat(60)}`);

  group('۱. تولید خروجی embed.php با PHP واقعی');
  const embedJs = generateEmbed(phpVer);
  ok(embedJs.length > 500, `خروجی embed تولید شد (${embedJs.length} بایت)`);
  ok(embedJs.includes('function jwMount'), 'توابع بارگذاری در خروجی هست');
  ok(embedJs.includes('/javad.js'), 'آدرس javad.js در خروجی هست');
  ok(!embedJs.includes('found[i].src'), 'الگوی قدیمیِ خراب (s.src = found[i].src) نیست');
  ok(embedJs.includes('snapshot'), 'عکس‌برداری از فهرست زنده (snapshot) هست');
  ok(embedJs.includes('__javadMounted'), 'محافظ نصب تکراری هست');
  ok(!/\bs\s*=\s*""/.test(embedJs), 'تگ خالی src="" ساخته نمی‌شود');

  // ── جاودوم با نصب fetch و شنوندهٔ خطا «قبل از» هر اسکریپتی ──────────
  const errors = [];
  const fetchCalls = [];
  const vc = new VirtualConsole();
  vc.on('jsdomError', (e) => {
    const m = String((e && e.message) || e);
    if (m.includes('Could not parse CSS')) return; // محدودیت jsdom — خطای JS نیست
    errors.push(m + (e && e.detail && e.detail.stack ? ' | ' + e.detail.stack : ''));
  });
  const fetched = [];

  const dom = new JSDOM('<!DOCTYPE html><html><head></head><body></body></html>', {
    url: 'https://my.mirbolouki.com/',
    runScripts: 'dangerously',
    resources: makeLoader(fetched),
    virtualConsole: vc,
    beforeParse(window) {
      // jsdom.fetch ندارد؛ refreshOnline قبل از bind کلیک اجرا می‌شود
      window.__fetchCalls = fetchCalls;
      window.fetch = (url) => {
        fetchCalls.push(String(url));
        // پاسخ خنثیِ غیرسبز: offline تا هم مسیر پردازش اثبات شود هم نقطهٔ سبز جعلی نشود
        return Promise.resolve({ ok: true, status: 200, json: () => Promise.resolve({ state: 'offline' }) });
      };
      window.addEventListener('error', (e) => errors.push('window.error: ' + String(e.message || e.error || '')));
      // جاسوس اجرای تنظیمات: هر بار window.JAVAD_UI = {...} ثبت شود
      let _v = null, assigns = 0;
      Object.defineProperty(window, 'JAVAD_UI', {
        configurable: true,
        get() { return _v; },
        set(v) { _v = v; assigns++; window.__javadUiAssigns = assigns; window.__javadUiLastKeys = Object.keys(v); },
      });
      window.__javadUiAssigns = 0;
    },
  });
  const w = dom.window;
  const d = w.document;

  group('۲. اجرای embed و دریافت/اجرای واقعی javad.js');
  try { w.eval(embedJs); }
  catch (e) { errors.push('eval embed: ' + (e && e.stack || e)); }

  // javad.js اجرا شد؟ → updateCount متن شمارنده را به «۰ / ۱۲۰۰» (فارسی) تغییر می‌دهد
  const countReady = await waitFor(() => {
    const el = d.querySelector('[data-jw="count"]');
    return el && el.textContent.includes('۱۲۰۰');
  });
  ok(!!countReady, 'javad.js اجرا شد (شمارنده «۰ / ۱۲۰۰» فارسی شد)');
  ok(fetched.some((u) => u.endsWith('/javad.js')), 'javad.js واقعاً دریافت شد (fetch واقعی مرورگر)');
  ok(fetchCalls.some((u) => u.includes('status.php')), 'fetch به statusEndpoint تنظیمات زده شد (اجرای تنظیمات)');

  group('۳. ساختار DOM — هیچ تگ اسکریپتی جا نیفتاده');
  const extScripts = [...d.querySelectorAll('script')].filter((s) => (s.getAttribute('src') || '').endsWith('/javad.js'));
  const inlineScripts = [...d.querySelectorAll('script:not([src])')].filter((s) => s.textContent.includes('JAVAD_UI'));
  const emptySrc = [...d.querySelectorAll('script')].filter((s) => s.hasAttribute('src') && !s.getAttribute('src'));
  ok(extScripts.length === 1, `دقیقاً یک تگ javad.js هست (${extScripts.length})`);
  ok(inlineScripts.length === 1, `دقیقاً یک اسکریپت درون‌خطی JAVAD_UI هست (${inlineScripts.length})`);
  ok(inlineScripts.length === 1 && inlineScripts[0].textContent.includes('statusEndpoint'),
     'محتوای درون‌خطی حفظ شده (statusEndpoint داخلش هست)');
  ok(emptySrc.length === 0, 'هیچ تگ script با src خالی (باگ قدیمی) نیست');
  ok(!!d.querySelector('.jw-root[data-javad]'), 'ریشهٔ ویجت در DOM هست');
  ok(!!d.querySelector('link[rel="stylesheet"][href*="javad.css"]'), 'تگ لینک استایل هم نصب شد');
  ok(!!d.querySelector('.jw-launcher'), 'دکمهٔ جغد هست');

  group('۴. اجرای تنظیمات JAVAD_UI (دو نویسنده)');
  const assigns = w.__javadUiAssigns;
  const cfg = w.JAVAD_UI;
  ok(assigns === 2, `window.JAVAD_UI دو بار نوشته شد — embed سپس اسکریپت درون‌خطی (${assigns})`);
  ok(cfg && cfg.maxlen === 1200, 'maxlen برابر ۱۲۰۰ است');
  ok(cfg && typeof cfg.endpoint === 'string' && cfg.endpoint.endsWith('/api/chat.php'), 'endpoint درست است');
  ok(cfg && typeof cfg.statusEndpoint === 'string' && cfg.statusEndpoint.endsWith('/api/status.php'), 'statusEndpoint درست است');
  ok(cfg && typeof cfg.csrf === 'string' && cfg.csrf.length > 0, 'csrf تولید شده');
  ok(cfg && typeof cfg.maintenance === 'boolean', 'maintenance بولی است');
  ok(cfg && typeof cfg.avatar === 'string' && cfg.avatar.includes('avatar.png'), 'آواتار درست است');
  ok(w.__javadUiLastKeys && !w.__javadUiLastKeys.includes('intro'),
     'نویسندهٔ آخر همان اسکریپت درون‌خطی ui.php است (کلیدهای اختصاصی embed جایگزین شد)');

  group('۵. کلیک روی جغد → باز شدن پنجره');
  const launcher = d.querySelector('.jw-launcher');
  ok(launcher && launcher.getAttribute('aria-expanded') === 'false', 'aria-expanded اولیه=false است');
  launcher.click();
  const root = d.querySelector('.jw-root[data-javad]');
  ok(root.classList.contains('is-open'), 'کلیک جغد پنجره را باز کرد (is-open)');
  ok(launcher.getAttribute('aria-expanded') === 'true', 'aria-expanded=true شد');
  const intro = d.querySelector('.jw-intro');
  ok(!!intro, 'پیام خوشامد (jw-intro) رندر شد');
  ok(!!d.querySelector('.jw-intro h2') && d.querySelector('.jw-intro h2').textContent.includes('سلام، خوش آمدی!'),
     'متن خوشامد درست است');
  const statusEl = d.querySelector('[data-jw="status"]');
  ok(!!statusEl && statusEl.textContent.includes('آمادهٔ گفت‌وگو'), 'وضعیت «آمادهٔ گفت‌وگو» نمایش داده شد');
  const onlineDot = d.querySelector('[data-jw="online"]');
  ok(!!onlineDot && onlineDot.getAttribute('data-state') === 'offline',
     'نشانگر آنلاین از مسیر fetch به offline رسید (غیرسبز، پردازش‌شده)');

  group('۶. بستن و باز کردن دوباره');
  const closeBtn = d.querySelector('[data-jw="close"]');
  ok(!!closeBtn, 'دکمهٔ بستن هست');
  closeBtn.click();
  ok(!root.classList.contains('is-open'), 'بستن: is-open حذف شد');
  ok(launcher.getAttribute('aria-expanded') === 'false', 'بستن: aria-expanded=false شد');
  launcher.click();
  ok(root.classList.contains('is-open'), 'باز کردن دوباره: is-open برگشت');
  ok(launcher.getAttribute('aria-expanded') === 'true', 'باز کردن دوباره: aria-expanded=true');
  ok(d.querySelectorAll('.jw-intro').length === 1, 'خوشامد دوباره تکرار نشد (یک jw-intro بیشتر نیست)');

  group('۷. جلوگیری از بارگذاری تکراری (اجرای دوبارهٔ embed)');
  const rootsBefore = d.querySelectorAll('.jw-root[data-javad]').length;
  const extBefore = [...d.querySelectorAll('script')].filter((s) => (s.getAttribute('src') || '').endsWith('/javad.js')).length;
  const fetchBefore = fetchCalls.length;
  try { w.eval(embedJs); } catch (e) { errors.push('eval embed دوم: ' + (e && e.stack || e)); }
  await sleep(150);
  ok(d.querySelectorAll('.jw-root[data-javad]').length === rootsBefore, 'ریشهٔ ویجت دوباره ساخته نشد');
  ok([...d.querySelectorAll('script')].filter((s) => (s.getAttribute('src') || '').endsWith('/javad.js')).length === extBefore,
     'تگ javad.js دوباره اضافه نشد');
  ok(fetchCalls.length === fetchBefore, 'fetch جدیدی (بارگذاری دوباره) انجام نشد');

  group('۸. محافظ نصب روی صفحهٔ دارای ویجت از قبل (سناریوی دوم)');
  const dom2 = new JSDOM('<!DOCTYPE html><html><head></head><body><div class="jw-root" data-javad="1"></div></body></html>', {
    url: 'https://my.mirbolouki.com/',
    runScripts: 'dangerously',
    resources: makeLoader([]),
    virtualConsole: vc,
    beforeParse(window) {
      window.fetch = () => Promise.resolve({ ok: true, status: 200, json: () => Promise.resolve({ state: 'offline' }) });
      window.addEventListener('error', (e) => errors.push('سناریو۲ window.error: ' + String(e.message || e.error || '')));
    },
  });
  try { dom2.window.eval(embedJs); } catch (e) { errors.push('سناریو۲ eval: ' + (e && e.stack || e)); }
  await sleep(200);
  const d2 = dom2.window.document;
  ok(d2.querySelectorAll('.jw-root[data-javad]').length === 1, 'ویجت از قبل موجود، دوباره ساخته نشد');
  ok([...d2.querySelectorAll('script')].filter((s) => (s.getAttribute('src') || '').endsWith('/javad.js')).length === 0,
     'روی صفحهٔ دارای ویجت، javad.js دوباره بار نشد');
  ok(dom2.window.__javadMounted === true, 'محافظ نصب فعال شد');
  dom2.window.close();

  group('۹. جمع‌بندی خطاهای جاوااسکریپت');
  ok(errors.length === 0, `هیچ خطای جاوااسکریپتی رخ نداد (${errors.length})`);
  if (errors.length) errors.slice(0, 5).forEach((e) => console.log('    ⚠️ ' + e));

  w.close();
  return { PASS, FAIL, FAILS };
}

// ── اجرا ────────────────────────────────────────────────────────────────
let totalFail = 0;
for (const ver of PHP_VERSIONS) {
  const before = FAIL;
  try {
    await runSuite(ver);
  } catch (e) {
    FAIL++; FAILS.push(`استثنای کلی ${ver}: ${e && e.message}`);
    console.error(e);
  }
  if (FAIL > before) totalFail += FAIL - before;
}

console.log(`\n${'═'.repeat(60)}`);
console.log(`  نتیجه:  ✅ ${PASS} موفق   ❌ ${FAIL} ناموفق`);
if (FAIL) { FAILS.forEach((f) => console.log('   - ' + f)); }
console.log('═'.repeat(60));
process.exit(FAIL ? 1 : 0);
