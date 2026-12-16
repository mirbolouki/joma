#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
ساخت بستهٔ به‌روزرسانی Javad AI با «بستن حلقهٔ وابستگی» (require-closure).
================================================================================
چرا این اسکریپت وجود دارد:
  بستهٔ قبلی با فهرست دستی و قدیمی ساخته می‌شد و ۱۱ فایل requireشده توسط
  config.php (و ۹ فایل درخت llm و تصاویر owl-poses) را کم داشت → خطای 500
  روی هاست. این اسکریپت:
    ۱) از نقاط ورود (embed/config/api/ui/owl/widget/admin) شروع می‌کند و
       همهٔ require/includeهای استاتیک را دنبال می‌کند (closure).
    ۲) همان closure + کل پوشهٔ assets (به‌جز فایل‌های build) را کپی می‌کند.
    ۳) README فارسی و SHA256SUMS می‌سازد.
    ۴) zip را می‌سازد، دوباره extract می‌کند و روی همان extract دوباره
       closure-audit می‌زند — یعنی «تستِ zip استخراج‌شده» بخشی از ساخت است.
  هیچ فایلی از data/، knowledge/، config.local.php، tests/ یا .htaccess
  وارد بسته نمی‌شود (نباید شود — محتوای محرمانه/تنظیمات هاست).

استفاده:  python3 tools/build-update-zip.py
خروجی:   downloads/JAVAD-MODULE-UPDATE-V2-EMBEDFIX.zip
"""
import hashlib
import os
import re
import shutil
import sys
import tempfile
import zipfile

REPO = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
ROOT = os.path.join(REPO, 'javad-ai')
# نام خروجی با آرگومان قابل تغییر است: python3 tools/build-update-zip.py [out.zip]
OUT = sys.argv[1] if len(sys.argv) > 1 else os.path.join(
    REPO, 'downloads', 'JAVAD-MODULE-UPDATE-V2-EMBEDFIX.zip')
if not os.path.isabs(OUT):
    OUT = os.path.join(REPO, OUT)

ENTRIES = [
    'embed.php', 'config.php', 'api/chat.php', 'api/status.php',
    'ui.php', 'owl.php', 'widget.php', 'admin/index.php',
    # صفحهٔ تنظیمات مدیریتی (با کلید نصب) — برای دسترسی مراجعین و provider
    'settings.php',
]
# فایل‌های build که هیچ‌جا در کد اجراشدنی ارجاع ندارند
ASSET_EXCLUDE = {'owl.svg', 'owl.datauri.txt'}

REQ = re.compile(r"""(?:require(?:_once)?|include(?:_once)?)\s*\(?\s*(__DIR__|JAVAD_ROOT|JAVAD_LLM_DIR)\s*\.\s*'([^']*)'""")

README = """================================================================
بستهٔ به‌روزرسانی دستیار هوش مصنوعی (Javad AI) — نسخه ۲ (اصلاح کلیک جغد)
================================================================
نام فایل: JAVAD-MODULE-UPDATE-V2-EMBEDFIX.zip
نسخه: 2.0 — تاریخ: ۲۰۲۶/۱۲/۱۰

⚠️ این نسخه جایگزین نسخهٔ قبلی (JAVAD-MODULE-UPDATE-VERIFIED.zip)
می‌شود. تنها فایل محصولی که تغییر کرده embed.php است.

چه چیزی در این نسخه اصلاح شد (نسخه ۲):
  ۰) ★ مشکل کلیک جغد حل شد: در نسخهٔ قبلی وقتی embed.php از
     سایت اصلی بار می‌شد، حلقهٔ کد یکی از دو تگ اسکریپت را
     جا می‌انداخت و فایل اصلی javad.js هرگز اجرا نمی‌شد —
     یعنی روی جغد کلیک می‌شد ولی پنجره باز نمی‌شد. اکنون:
     • هر دو تگ اسکریپت (پیکربندی درون‌خطی + javad.js)
       بدون جا افتادن بازسازی می‌شوند.
     • محتوای اسکریپت درون‌خطی و تنظیمات JAVAD_UI حفظ می‌شود.
     • javad.js واقعاً توسط مرورگر دریافت و اجرا می‌شود.
     • پیکربندی همیشه قبل از فایل اصلی اجرا می‌شود.
     • بارگذاری/نصب تکراری ویجت جلوگیری می‌شود.
     (آزمون رفتاری: ۹۰/۹۰ روی PHP 7.4 و 8.3 — کلیک، باز شدن،
      aria-expanded، پیام خوشامد، بستن/بازکردن، بدون خطای JS)

چه چیزی از نسخه‌های قبلی اصلاح/به‌روز می‌شود:
  ۱) ارتباط امن بین سایت اصلی (mirbolouki.com) و دستیار
     (my.mirbolouki.com) — دو دامنهٔ مختلف‌اند.
  ۲) لینک‌های داخل پاسخ‌های ربات کلیک‌شونده می‌شوند
     (لینک خام و لینک شکل [متن](آدرس)).
  ۳) فیلتر متن، شمارهٔ تماس کلینیک را حذف نمی‌کند.
  ۴) رابط کاربری نسخهٔ هماهنگ + تصاویر جغد (پوشهٔ owl-poses).
  ۵) سازگاری با PHP 7 تا 8 (کف PHP 5.6).
  ۶) کتابخانه‌های کامل (online, risk, store, settings,
     rate-limit, crisis-library, ...) و درخت کامل ارتباط با
     سرویس هوش مصنوعی (llm).

فایل‌هایی که هرگز دست نمی‌خورند و در هاست می‌مانند:
  - data/            (کلید نصب و آمار — محرمانه)
  - knowledge/       (بانک دانش — محرمانه)
  - config.local.php (تنظیمات اتصال سرور)
این بسته هیچ کلید، رمز یا محتوای بانک دانش ندارد.

مراحل نصب (توسط مدیر هاست، از پنل فایل):
  ۱) پشتیبان: قبل از هر کاری، پوشهٔ javad-ai فعلی را zip و
     دانلود کنید.
  ۲) این فایل را در پوشهٔ my.mirbolouki.com استخراج کنید و
     گزینهٔ «جایگزینی / Overwrite» را بزنید.
     (هیچ فایلی حذف نمی‌شود — فقط جایگزین و اضافه می‌شود.)
  ۳) دسترسی مراجعین: صفحهٔ «تنظیمات دستیار» را با کلید نصب باز
     کنید (همان کلیدی که data/install.key نام دارد و صفحهٔ نصب
     به شما داده است):
       my.mirbolouki.com/javad-ai/settings.php?k=کلید-شما
     و «دسترسی مراجعین» را روی «عمومی» بگذارید و ذخیره کنید.
     (بدون این قدم، پیام‌های بیماران «ابتدا وارد حساب شوید»
     نشان داده می‌شود.)
  ۴) تست خودِ بسته: آدرس زیر در مرورگر باید «JavaScript»
     نشان دهد، نه خطای 500:
     my.mirbolouki.com/javad-ai/embed.php
  ۵) تست نهایی: صفحهٔ اصلی سایت را باز کنید — حباب دستیار
     باید گوشهٔ صفحه بیاید و با یک سؤال جواب دهد.
     نکته: نسخهٔ PHP زیردامنه my باید بین ۷.۱ تا ۸.x باشد
     (در cPanel بخش «Select PHP Version» قابل مشاهده است).

بازگردانی به حالت قبل:
  پوشهٔ پشتیبانِ مرحلهٔ ۱ را دوباره روی my/ استخراج کنید.

سازگاری: دروپال 7.101 / PHP 5.6 تا 8.x — بدون وابستگی به
composer یا دسترسی خط فرمان.
================================================================
"""


def closure():
    """همهٔ فایل‌های PHP که از نقاط ورود با require قابل دسترسی‌اند."""
    scanned = set()

    def scan(path):
        if path in scanned or not os.path.isfile(path):
            return
        scanned.add(path)
        src = open(path, encoding='utf-8', errors='replace').read()
        for m in REQ.finditer(src):
            base, tail = m.group(1), m.group(2)
            if base == 'JAVAD_LLM_DIR':
                tgt = os.path.join(ROOT, 'lib', 'llm', tail.lstrip('/'))
            elif base == 'JAVAD_ROOT':
                tgt = os.path.join(ROOT, tail.lstrip('/'))
            else:
                tgt = os.path.normpath(os.path.join(os.path.dirname(path), tail.lstrip('/')))
            scan(tgt)

    for e in ENTRIES:
        scan(os.path.join(ROOT, e))
    return sorted(scanned)


def audit_tree(base):
    """closure-audit روی یک درخت استخراج‌شده؛ فهرست فایل‌های غایب را برمی‌گرداند."""
    missing = []
    scanned = set()
    root = os.path.join(base, 'javad-ai')

    def scan(path):
        if path in scanned or not os.path.isfile(path):
            return
        scanned.add(path)
        src = open(path, encoding='utf-8', errors='replace').read()
        for m in REQ.finditer(src):
            base_c, tail = m.group(1), m.group(2)
            if base_c == 'JAVAD_LLM_DIR':
                tgt = os.path.join(root, 'lib', 'llm', tail.lstrip('/'))
            elif base_c == 'JAVAD_ROOT':
                tgt = os.path.join(root, tail.lstrip('/'))
            else:
                tgt = os.path.normpath(os.path.join(os.path.dirname(path), tail.lstrip('/')))
            if not os.path.isfile(tgt):
                if 'config.local' in tgt or '/data/' in tgt or '/knowledge/' in tgt:
                    continue  # اختیاری / متعلق به هاست
                missing.append((os.path.relpath(path, base), os.path.relpath(tgt, base)))
            else:
                scan(tgt)

    for dp, dn, fn in os.walk(root):
        for f in fn:
            if f.endswith('.php'):
                scan(os.path.join(dp, f))
    return sorted(missing), len(scanned)


def main():
    php_files = closure()
    if len(php_files) < 30:
        print('FAIL: closure خیلی کوچک است — نقاط ورود یا require الگو تغییر کرده؟', len(php_files))
        return 1

    asset_files = []
    for dp, dn, fn in os.walk(os.path.join(ROOT, 'assets')):
        for f in sorted(fn):
            if f in ASSET_EXCLUDE:
                continue
            asset_files.append(os.path.join(dp, f))

    stage = tempfile.mkdtemp(prefix='javadzip-')
    try:
        for p in php_files + asset_files:
            dst = os.path.join(stage, os.path.relpath(p, REPO))
            os.makedirs(os.path.dirname(dst), exist_ok=True)
            shutil.copy2(p, dst)
        with open(os.path.join(stage, 'README-FA.txt'), 'w', encoding='utf-8') as fh:
            fh.write(README)

        lines = []
        for dp, dn, fn in os.walk(stage):
            dn.sort()
            for f in sorted(fn):
                if f == 'SHA256SUMS.txt':
                    continue
                p = os.path.join(dp, f)
                h = hashlib.sha256(open(p, 'rb').read()).hexdigest()
                lines.append(f'{h}  {os.path.relpath(p, stage)}')
        with open(os.path.join(stage, 'SHA256SUMS.txt'), 'w', encoding='utf-8') as fh:
            fh.write('\n'.join(lines) + '\n')

        os.makedirs(os.path.dirname(OUT), exist_ok=True)
        if os.path.exists(OUT):
            os.remove(OUT)
        with zipfile.ZipFile(OUT, 'w', zipfile.ZIP_DEFLATED) as z:
            for dp, dn, fn in os.walk(stage):
                dn.sort()
                for f in sorted(fn):
                    p = os.path.join(dp, f)
                    z.write(p, os.path.relpath(p, stage))

        # ── تستِ zip استخراج‌شده (بخش اجباریِ ساخت) ──
        verify_dir = tempfile.mkdtemp(prefix='javadzip-verify-')
        try:
            with zipfile.ZipFile(OUT) as z:
                if z.testzip() is not None:
                    print('FAIL: zip خراب است')
                    return 1
                names = z.namelist()
                z.extractall(verify_dir)
            banned = [n for n in names if any(x in n for x in
                      ('data/', 'knowledge/', 'config.local', '.key', 'tests/',
                       '.htaccess', 'panel/'))]
            if banned:
                print('FAIL: فایل ممنوع در بسته:', banned)
                return 1
            missing, n_scanned = audit_tree(verify_dir)
            if missing:
                print('FAIL: فایل غایب در zip استخراج‌شده:')
                for a, b in missing:
                    print('  ', a, '->', b)
                return 1
            size = os.path.getsize(OUT)
            sha = hashlib.sha256(open(OUT, 'rb').read()).hexdigest()
            print('OK')
            print('  zip:', OUT)
            print('  entries:', len(names), '| php:', sum(1 for n in names if n.endswith('.php')))
            print('  closure audited on extracted zip:', n_scanned, 'files, 0 missing')
            print('  banned-file check: clean')
            print('  size:', size, 'bytes')
            print('  sha256:', sha)
            return 0
        finally:
            shutil.rmtree(verify_dir, ignore_errors=True)
    finally:
        shutil.rmtree(stage, ignore_errors=True)


if __name__ == '__main__':
    sys.exit(main())
