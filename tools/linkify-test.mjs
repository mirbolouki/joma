/**
 * Javad AI — آزمون رفتاری لینک‌ساز پاسخ‌ها (linkify)
 * ---------------------------------------------------------------------
 * اجرا: node tools/linkify-test.mjs
 *
 * هر سه نمایش‌دهنده (javad.js / owl.js / chat.js) باید:
 *   • لینک خام (bare URL) را کلیک‌شونده کند
 *   • لینک مارک‌داون [متن](لینک) را به‌صورت تمیز و کلیک‌شونده بسازد
 *   • آدرس‌های خطرناک (javascript:, data:) را لینک نکند
 *   • ایمیل، متن فارسی و اعداد را دست نزند
 *   • بدون تزریق HTML (فقط textContent) کار کند
 */
import fs from 'fs';

function loadFunc(file, name) {
  const src = fs.readFileSync(file, 'utf8');
  const m = src.match(new RegExp('function ' + name + '\\([\\s\\S]*?\\n  \\}'));
  if (!m) {
    console.error('FAIL | function ' + name + ' not found in ' + file);
    process.exit(1);
  }
  const el = (tag, cls, text) => ({
    tag, cls, text, style: {}, target: '', rel: '', kids: [],
    appendChild(c) { this.kids.push(c); },
  });
  const document = { createTextNode: (t) => ({ text: t }) };
  // eslint-disable-next-line no-eval
  return eval('(' + m[0].replace('function ' + name, 'function') + ')');
}

function fmt(node) {
  return node.kids
    .map((k) => (k.tag === 'a'
      ? `[A:${k.text}->${k.href}|t=${k.target}|r=${k.rel}]`
      : (k.tag ? `<${k.tag}>${k.text}</${k.tag}>` : `T:${k.text}`)))
    .join('');
}

let fails = 0;
function check(out, cond, label) {
  if (!cond) { fails++; }
  console.log((cond ? 'PASS' : 'FAIL') + ' | ' + label + ' | ' + out);
}

const targets = [
  ['javad-ai/assets/javad.js', 'inline'],
  ['javad-ai/assets/owl.js', 'linkify'],
  ['javad-ai/assets/chat.js', 'linkify'],
];

for (const [file, fn] of targets) {
  console.log('\n══ ' + file + ' :: ' + fn + '()');
  const f = loadFunc(file, fn);
  const run = (s) => {
    const node = { kids: [], appendChild(c) { this.kids.push(c); } };
    f(node, s);
    return fmt(node);
  };

  // ۱) لینک خام
  let o = run('برای رزرو: my.mirbolouki.com/booking.php');
  check(o, o.includes('[A:my.mirbolouki.com/booking.php->https://my.mirbolouki.com/booking.php'),
    'لینک خام → آنکر با https');

  // ۲) لینک مارک‌داون با متن فارسی (سناریوی واقعی مراجع)
  o = run('می‌توانید فرم را از [my.mirbolouki.com/booking.php](http://my.mirbolouki.com/booking.php) باز کنید');
  check(o,
    o.includes('[A:my.mirbolouki.com/booking.php->http://my.mirbolouki.com/booking.php|t=_blank|r=noopener noreferrer]')
    && !o.includes('T:[') && !o.includes(']('),
    'مارک‌داون [متن](لینک) → یک آنکر تمیز، بدون کروشه');

  // ۳) مارک‌داون بدون پروتکل
  o = run('[اینجا](www.example.com/x)');
  check(o, o.includes('[A:اینجا->https://www.example.com/x|'), 'مارک‌داون بدون https → https اضافه می‌شود');

  // ۴) آدرس خطرناک لینک نمی‌شود
  o = run('[خطر](javascript:alert(1))');
  check(o, !o.includes('[A:') && o.includes('T:[خطر]'), 'javascript: لینک نمی‌شود');
  o = run('[خطر](data:text/html,x)');
  check(o, !o.includes('[A:') && o.includes('T:[خطر]'), 'data: لینک نمی‌شود');

  // ۵) ایمیل لینک نمی‌شود
  o = run('ایمیل test@example.com است');
  check(o, !o.includes('[A:'), 'ایمیل لینک نمی‌شود');

  // ۶) متن فارسی و اعداد دست نمی‌خورند
  o = run('ساعت ۴۵ دقیقه و شماره ۱۲۳ و ۱۴۸۰');
  check(o, !o.includes('[A:'), 'متن فارسی/اعداد لینک نمی‌شوند');

  // ۷) لینک کامل https خام
  o = run('لینک https://my.mirbolouki.com/booking.php را ببین');
  check(o, o.includes('[A:https://my.mirbolouki.com/booking.php->https://my.mirbolouki.com/booking.php'),
    'لینک کامل https خام حفظ می‌شود');

  // ۸) نقطهٔ انتهایی بیرون لینک می‌ماند
  o = run('findahelpline.com.');
  check(o, o.includes('[A:findahelpline.com->https://findahelpline.com|') && o.includes('T:.'),
    'نقطهٔ انتهایی بیرون آنکر می‌ماند');

  // ۹) مخلوط: متن + مارک‌داون + لینک خام
  o = run('متن [با لینک](my.mirbolouki.com/booking.php) و خام ble.ir/mirbolouki ببین');
  const aCount = (o.match(/\[A:/g) || []).length;
  check(o, aCount === 2, 'هر دو لینک (مارک‌داون + خام) کلیک‌شونده می‌شوند');

  // ۱۰) مارک‌داون با نقطهٔ انتهای جمله
  o = run('از [فرم](my.mirbolouki.com/booking.php) استفاده کنید.');
  check(o, o.includes('[A:فرم->https://my.mirbolouki.com/booking.php|')
    && o.includes('T: استفاده کنید.') && !o.includes(']('),
    'نقطهٔ بعد از ) بیرون لینک می‌ماند');
}

// پررنگ — فقط javad.js
console.log('\n══ javad.js :: bold');
{
  const f = loadFunc('javad-ai/assets/javad.js', 'inline');
  const node = { kids: [], appendChild(c) { this.kids.push(c); } };
  f(node, '**مهم**: findahelpline.com');
  const o = fmt(node);
  check(o, o.includes('<b>مهم</b>') && o.includes('[A:findahelpline.com->https://findahelpline.com|'),
    'پررنگ و لینک با هم کار می‌کنند');
}

console.log('\n' + (fails === 0 ? '✅ همه موارد موفق' : '❌ ' + fails + ' مورد ناموفق'));
process.exit(fails === 0 ? 0 : 1);
