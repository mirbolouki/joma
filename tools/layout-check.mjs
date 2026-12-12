#!/usr/bin/env node
/**
 * بررسی هندسی چیدمان پنل گفت‌وگو — بدون مرورگر
 * =====================================================================
 * مسئله: پنل ۴۰۸ پیکسل عرض دارد و از لبه فاصله می‌گیرد. اگر صفحه
 * باریک‌تر از ۴۰۸ + ۲×فاصله باشد، پنل از لبه بیرون می‌زند و بخشی
 * از متن دیده نمی‌شود.
 *
 * این اسکریپت همان حساب را انجام می‌دهد تا معلوم شود در چه عرض‌هایی
 * مشکل هست و آیا قاعدهٔ جدید آن را حل کرده یا نه.
 */

const PANEL = 408;

// قاعدهٔ قدیمی: فاصله ثابت ۲۴، فقط max-width: calc(100vw - 32px)
function oldBox(vw) {
  const gap = 24;
  const maxW = Math.min(PANEL, vw - 32);
  // پنل به لبهٔ سمت مقابل چسبیده، پس از سمت دیگر بیرون می‌زند
  const overflow = gap + maxW - vw;
  return { w: maxW, overflow: Math.max(0, overflow) };
}

// قاعدهٔ جدید: فاصله clamp، و max-width: min(408, 100vw-24)
function newBox(vw) {
  const gap = Math.min(24, Math.max(12, vw * 0.03));
  const maxW = Math.min(PANEL, vw - 24);
  const overflow = gap + maxW - vw;
  return { w: Math.round(maxW), gap: Math.round(gap), overflow: Math.max(0, overflow) };
}

const widths = [320, 360, 390, 414, 480, 560, 640, 768, 820, 1024, 1280, 1440];
let oldBad = 0, newBad = 0;

console.log('عرض صفحه | قدیمی: عرض/بیرون‌زدگی | جدید: عرض/فاصله/بیرون‌زدگی');
console.log('─'.repeat(66));
for (const vw of widths) {
  const o = oldBox(vw);
  const n = newBox(vw);
  if (o.overflow > 0) oldBad++;
  if (n.overflow > 0) newBad++;
  const flag = n.overflow > 0 ? ' ❌' : (o.overflow > 0 ? ' ✅ اصلاح شد' : '');
  console.log(
    String(vw).padStart(7) + ' | ' +
    String(o.w).padStart(3) + 'px / ' + String(o.overflow).padStart(3) + 'px   | ' +
    String(n.w).padStart(3) + 'px / ' + String(n.gap).padStart(2) + 'px / ' +
    String(n.overflow).padStart(3) + 'px' + flag
  );
}

console.log('─'.repeat(66));
console.log(`قدیمی: ${oldBad} عرض مشکل‌دار   جدید: ${newBad} عرض مشکل‌دار`);
process.exit(newBad === 0 ? 0 : 1);
