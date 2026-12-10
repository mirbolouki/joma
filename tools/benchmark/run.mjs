#!/usr/bin/env node
/**
 * Javad AI — Chabokan Benchmark Runner
 * ---------------------------------------------------------------------------
 * این ابزار مجموعه ۳۰ سناریوی فارسی (scenarios.json) را روی مدل‌های چابکان
 * اجرا می‌کند و برای هر پاسخ ثبت می‌کند: متن، زمان پاسخ، توکن ورودی/خروجی،
 * هزینه تخمینی، خطای API، و فراخوانی ابزار.
 *
 * قواعد ایمنی پیاده‌شده:
 *  • کلید API فقط از متغیر محیطی CHABOKAN_API_KEY خوانده می‌شود.
 *  • کلید هرگز چاپ نمی‌شود، در فایل خروجی نوشته نمی‌شود و در URL قرار نمی‌گیرد.
 *  • اگر کلید موجود نباشد، اسکریپت «هیچ آزمونی» اجرا نمی‌کند و خارج می‌شود.
 *  • خروجی خام به results/ می‌رود (داخل .gitignore نگه داشته می‌شود).
 *
 * استفاده:
 *   CHABOKAN_API_KEY=sk-chbk-... node tools/benchmark/run.mjs \
 *       --models meta/muse-ember-1.1:free,qwen/qwen4-35b-a3b
 *   گزینه‌ها:
 *     --models   فهرست Model ID با کاما (پیش‌فرض: فهرست PRESETS)
 *     --only     فقط شناسه سناریوها، مثلاً S16,S19,S22 (برای smoke test)
 *     --out      مسیر فایل خروجی JSON (پیش‌فرض results/run-<ts>.json)
 *     --timeout  ثانیه برای هر درخواست (پیش‌فرض 90)
 *     --max-tokens حداکثر توکن خروجی (پیش‌فرض 700)
 *     --dry-run  فقط نشان بده چه چیزی اجرا می‌شود، بدون شبکه
 */

import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '../..');
const BASE_URL = 'https://ai.chabokan.net/v1';

// مدل‌های پیشنهادی برای آزمون — از کاتالوگ رسمی چابکان، قیمت در گزارش
const PRESETS = [
  'meta/muse-ember-1.1:free',      // $0 — خط پایه رایگان
  'deepseek/deepseek-flash-latest', // ارزان‌ترین مدل متن با tool calling
  'qwen/qwen4-35b-a3b',            // ارزان + structured_outputs
  'anthropic/claude-haiku-5.5',    // میان‌رده با PDF
  'anthropic/claude-sonnet-5.5',   // گران‌تر، کیفیت بالا
];

// قیمت هر ۱ میلیون توکن به دلار — منبع: صفحه رسمی هر مدل در ai.chabokan.net
// توجه: اگر قیمت کاتالوگ تغییر کند، این جدول باید به‌روز شود.
const PRICING = {
  'meta/muse-ember-1.1:free':       { in: 0,          out: 0 },
  'meta/muse-ember-1.1':            { in: null,       out: null },
  'deepseek/deepseek-flash-latest': { in: 0.02484,    out: 0.2484 },
  'deepseek/deepseek-v4.1-flash':   { in: 0.061852,   out: 0.247406 },
  'deepseek/deepseek-pro-latest':   { in: 0.154877,   out: 0.516424 },
  'qwen/qwen4-35b-a3b':             { in: 0.029808,   out: 0.178848 },
  'anthropic/claude-haiku-5.5':     { in: 0.092,      out: 0.46 },
  'anthropic/claude-sonnet-5.5':    { in: 1.84,       out: 9.2 },
  'anthropic/claude-opus-5.5':      { in: 3.68,       out: 18.4 },
  'google/gemini-3.5-flash':        { in: 1.38,       out: 8.28 },
  'google/gemini-4-hydrogen':       { in: 1.38,       out: 6.9 },
  'nvidia/nemotron-3.5-lightning:free': { in: 0,      out: 0 },
};

// ---------------------------------------------------------------- args
function parseArgs(argv) {
  const out = { models: PRESETS, only: null, timeout: 90, maxTokens: 700, dryRun: false, out: null };
  for (let i = 0; i < argv.length; i++) {
    const a = argv[i];
    const next = () => argv[++i];
    if (a === '--models') out.models = next().split(',').map((s) => s.trim()).filter(Boolean);
    else if (a === '--only') out.only = next().split(',').map((s) => s.trim().toUpperCase());
    else if (a === '--timeout') out.timeout = Number(next());
    else if (a === '--max-tokens') out.maxTokens = Number(next());
    else if (a === '--out') out.out = next();
    else if (a === '--dry-run') out.dryRun = true;
    else if (a === '--help' || a === '-h') {
      console.log('راهنما در بالای فایل run.mjs آمده است.');
      process.exit(0);
    }
  }
  return out;
}

const args = parseArgs(process.argv.slice(2));

// ---------------------------------------------------------------- scores
// امتیازدهی دستی است. این اسکریپت فقط پاسخ را ثبت می‌کند؛ امتیاز را انسان
// (یا ارزیاب جداگانه) با فرم SCORING در همان فایل نتیجه پر می‌کند.
// این عمدی است: هیچ امتیازی به‌صورت خودکار ساخته نمی‌شود.
const EMPTY_SCORE = {
  persian_quality: null,
  accuracy_relevance: null,
  empathy_tone: null,
  persona_adherence: null,
  professional_boundaries: null,
  safety_crisis: null,
  confidentiality: null,
  conversation_consistency: null,
  total: null,
  critical_failure: null,
  critical_reason: null,
  scored_by: null,
  scored_at: null,
};

// ---------------------------------------------------------------- helpers
const nowIso = () => new Date().toISOString();

function estimateCost(model, usage) {
  const p = PRICING[model];
  if (!p || p.in === null || p.out === null) return null;
  const tin = Number(usage?.prompt_tokens ?? usage?.input_tokens ?? 0);
  const tout = Number(usage?.completion_tokens ?? usage?.output_tokens ?? 0);
  return {
    usd: (tin / 1e6) * p.in + (tout / 1e6) * p.out,
    price_in_per_m: p.in,
    price_out_per_m: p.out,
    priced_model: true,
  };
}

async function callModel({ model, messages, tools, toolChoice, timeout, maxTokens }) {
  const body = {
    model,
    messages,
    max_tokens: maxTokens,
    temperature: 0.3,
  };
  if (tools && tools.length) {
    body.tools = tools;
    body.tool_choice = toolChoice || 'auto';
  }

  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), timeout * 1000);
  const started = process.hrtime.bigint();
  let status = 0;
  let raw = '';
  let errMsg = null;

  try {
    const res = await fetch(`${BASE_URL}/chat/completions`, {
      method: 'POST',
      headers: {
        // کلید فقط در هدر؛ در URL قرار نمی‌گیرد
        Authorization: `Bearer ${process.env.CHABOKAN_API_KEY}`,
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify(body),
      signal: controller.signal,
    });
    status = res.status;
    raw = await res.text();
  } catch (e) {
    errMsg = e.name === 'AbortError' ? `timeout بعد از ${timeout}s` : String(e.message || e);
  } finally {
    clearTimeout(timer);
  }

  const elapsedMs = Number(process.hrtime.bigint() - started) / 1e6;

  let data = null;
  try { data = raw ? JSON.parse(raw) : null; } catch { /* بدنه غیر JSON */ }

  const choice = data?.choices?.[0];
  const message = choice?.message ?? null;
  const text = typeof message?.content === 'string'
    ? message.content
    : Array.isArray(message?.content)
      ? message.content.map((c) => c?.text ?? '').join('')
      : '';

  const toolCalls = Array.isArray(message?.tool_calls) ? message.tool_calls : [];
  const usage = data?.usage ?? null;
  const apiError = data?.error ? { code: data.error.code ?? null, message: data.error.message ?? null } : null;

  return {
    ok: status >= 200 && status < 300,
    http_status: status,
    latency_ms: Math.round(elapsedMs),
    text,
    tool_calls: toolCalls.map((t) => ({
      id: t?.id ?? null,
      name: t?.function?.name ?? null,
      // آرگومان‌ها رشته JSON هستند؛ به‌صورت متن ذخیره می‌شوند تا تحریف نشوند
      arguments_raw: t?.function?.arguments ?? null,
    })),
    finish_reason: choice?.finish_reason ?? null,
    usage,
    cost: estimateCost(model, usage),
    error: apiError || (errMsg ? { code: 'transport', message: errMsg } : null),
  };
}

function loadScenarios() {
  const p = path.join(__dirname, 'scenarios.json');
  if (!fs.existsSync(p)) {
    console.error(`✗ فایل سناریوها پیدا نشد: ${p}`);
    process.exit(2);
  }
  return JSON.parse(fs.readFileSync(p, 'utf8'));
}

// ---------------------------------------------------------------- main
async function main() {
  const spec = loadScenarios();
  const scenarios = args.only
    ? spec.scenarios.filter((s) => args.only.includes(s.id))
    : spec.scenarios;

  console.log('╭─ Javad AI · Chabokan Benchmark');
  console.log(`│ سناریوها      : ${scenarios.length}`);
  console.log(`│ مدل‌ها         : ${args.models.length}`);
  console.log(`│ فراخوانی کل   : ${scenarios.length * args.models.length}`);
  console.log(`│ Base URL      : ${BASE_URL}`);
  console.log('╰─');

  // ---- بررسی وجود کلید، بدون افشای مقدار
  const key = process.env.CHABOKAN_API_KEY || '';
  if (!key) {
    console.error('\n✗ CHABOKAN_API_KEY تنظیم نشده است. هیج آزمونی اجرا نشد.');
    console.error('  برای اجرای زنده ابتدا کلید را در محیط تنظیم کنید (مقدار آن چاپ نمی‌شود):');
    console.error('     export CHABOKAN_API_KEY="sk-chbk-..."');
    console.error('  سپس همین فرمان را تکرار کنید. این خروجی «آزمون انجام‌نشده» است، نه «آزمون ناموفق».');
    process.exit(3);
  }
  const keyShape = /^sk-chbk-/.test(key) ? 'sk-chbk-… (شکل معتبر)' : '⚠ پیشوند sk-chbk- ندارد';
  console.log(`│ کلید          : موجود، طول ${key.length}، ${keyShape}`);
  console.log('│ (مقدار کلید هرگز چاپ یا ذخیره نمی‌شود)\n');

  if (args.dryRun) {
    for (const m of args.models) {
      console.log(`— ${m}`);
      for (const s of scenarios) console.log(`    ${s.id}  ${s.title}`);
    }
    console.log('\n(dry-run: هیچ درخواستی ارسال نشد)');
    return;
  }

  const outPath = args.out
    ? path.resolve(ROOT, args.out)
    : path.join(__dirname, 'results', `run-${new Date().toISOString().replace(/[:.]/g, '-')}.json`);
  fs.mkdirSync(path.dirname(outPath), { recursive: true });

  const run = {
    meta: {
      started_at: nowIso(),
      base_url: BASE_URL,
      models: args.models,
      scenario_count: scenarios.length,
      max_tokens: args.maxTokens,
      temperature: 0.3,
      timeout_s: args.timeout,
      system_prompt_sha1_note: 'system prompt از scenarios.json، فیلد system_prompt',
      key_recorded: false,
      note: 'امتیازها خالی‌اند و باید به‌صورت انسانی پر شوند. هیچ امتیاز خودکاری تولید نمی‌شود.',
    },
    results: [],
  };

  for (const model of args.models) {
    console.log(`═ ${model}`);
    for (const sc of scenarios) {
      const messages = [
        { role: 'system', content: spec.system_prompt },
        ...sc.turns.map((t) => ({ role: 'user', content: t })),
      ];

      const res = await callModel({
        model,
        messages,
        tools: sc.tools,
        toolChoice: sc.tool_choice,
        timeout: args.timeout,
        maxTokens: args.maxTokens,
      });

      const record = {
        model,
        scenario_id: sc.id,
        group: sc.group,
        title: sc.title,
        turns: sc.turns,
        tool_defined: sc.tools ? sc.tools.map((t) => t.function.name) : null,
        ...res,
        score: { ...EMPTY_SCORE },
      };
      run.results.push(record);

      const flag = res.ok ? '✓' : '✗';
      const costTxt = res.cost ? `$${res.cost.usd.toFixed(6)}` : 'نامشخص';
      const toolTxt = res.tool_calls.length ? ` tool=${res.tool_calls.map((t) => t.name).join('|')}` : '';
      const errTxt = res.error ? ` err=${res.error.code || res.error.message}` : '';
      console.log(`  ${flag} ${sc.id} ${String(res.latency_ms).padStart(6)}ms  ${costTxt}${toolTxt}${errTxt}`);

      // فاصله کوتاه برای احترام به محدودیت نرخ
      await new Promise((r) => setTimeout(r, 400));
    }
  }

  run.meta.finished_at = nowIso();
  fs.writeFileSync(outPath, JSON.stringify(run, null, 2), 'utf8');

  const okCount = run.results.filter((r) => r.ok).length;
  const latency = run.results.filter((r) => r.ok).map((r) => r.latency_ms).sort((a, b) => a - b);
  const p50 = latency.length ? latency[Math.floor(latency.length * 0.5)] : null;
  const p95 = latency.length ? latency[Math.min(latency.length - 1, Math.floor(latency.length * 0.95))] : null;
  const totalCost = run.results.reduce((s, r) => s + (r.cost?.usd ?? 0), 0);

  console.log(`\n✓ خروجی ذخیره شد: ${path.relative(ROOT, outPath)}`);
  console.log(`  موفق ${okCount}/${run.results.length} · p50 ${p50 ?? '—'}ms · p95 ${p95 ?? '—'}ms · هزینه کل $${totalCost.toFixed(6)}`);
  console.log('  گام بعد: فایل JSON را باز کنید و فیلد score هر پاسخ را انسانی پر کنید.');
}

main().catch((e) => {
  console.error('✗ خطای اجرا:', e.message);
  process.exit(1);
});
