#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""تولید گزارش ممیزی فارسی: JAVAD-AI-PREINSTALL-AUDIT-FA.pdf
اجرا: /tmp/pdfenv/bin/python tools/make-audit-pdf.py
پیش‌نیاز: reportlab + arabic-reshaper + python-bidi + فونت وزیرمتن (/tmp/fonts)
"""
import glob
import os
import sys

from reportlab.lib.pagesizes import A4
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.pdfgen import canvas
import arabic_reshaper
from bidi.algorithm import get_display

OUT = sys.argv[1] if len(sys.argv) > 1 else 'downloads/JAVAD-AI-PREINSTALL-AUDIT-FA.pdf'

reg = [f for f in glob.glob('/tmp/fonts/**/Vazirmatn-Regular.ttf', recursive=True)
       if 'Round' not in f and 'FD' not in f][0]
bold = [f for f in glob.glob('/tmp/fonts/**/Vazirmatn-Bold.ttf', recursive=True)
        if 'Round' not in f and 'FD' not in f][0]
pdfmetrics.registerFont(TTFont('Vaz', reg))
pdfmetrics.registerFont(TTFont('VazB', bold))

RESHAPER = arabic_reshaper.ArabicReshaper({'delete_harakat': False, 'support_ligatures': True})


def vis(t):
    return get_display(RESHAPER.reshape(str(t)))


W, H = A4
M = 46  # حاشیه
y = 0
c = None
page_no = 0


def new_page():
    global y, page_no
    if page_no:
        c.setFont('Vaz', 8)
        c.drawRightString(W - M, 26, vis(f'— {page_no} —'))
    c.showPage()
    page_no += 1
    y = H - M


def need(h):
    global y
    if y - h < M + 20:
        new_page()


def wrap(text, font, size, maxw):
    words = vis(text).split(' ')
    lines, cur = [], ''
    for w in words:
        trial = (cur + ' ' + w).strip()
        if c.stringWidth(trial, font, size) <= maxw or not cur:
            cur = trial
        else:
            lines.append(cur)
            cur = w
    if cur:
        lines.append(cur)
    return lines


def h1(text):
    global y
    need(46)
    y -= 10
    c.setFillColorRGB(0.08, 0.42, 0.32)
    c.rect(M, y - 30, W - 2 * M, 32, fill=1, stroke=0)
    c.setFillColorRGB(1, 1, 1)
    c.setFont('VazB', 13)
    for ln in wrap(text, 'VazB', 13, W - 2 * M - 16):
        c.drawRightString(W - M - 8, y - 22, ln)
    c.setFillColorRGB(0, 0, 0)
    y -= 42


def h2(text):
    global y
    need(30)
    y -= 6
    c.setFont('VazB', 11.5)
    c.setFillColorRGB(0.12, 0.25, 0.45)
    for ln in wrap(text, 'VazB', 11.5, W - 2 * M):
        c.drawRightString(W - M, y - 12, ln)
        y -= 15
    c.setFillColorRGB(0, 0, 0)
    y -= 3


def p(text, size=9.8, color=(0, 0, 0), gap=4):
    global y
    c.setFont('Vaz', size)
    c.setFillColorRGB(*color)
    for ln in wrap(text, 'Vaz', size, W - 2 * M):
        need(size + 4)
        y -= size + 3.4
        c.drawRightString(W - M, y, ln)
    c.setFillColorRGB(0, 0, 0)
    y -= gap


def li(text, size=9.6):
    global y
    c.setFont('Vaz', size)
    lines = wrap('• ' + text, 'Vaz', size, W - 2 * M - 6)
    for i, ln in enumerate(lines):
        need(size + 4)
        y -= size + 3.4
        c.drawRightString(W - M - (0 if i == 0 else 10), y, ln)
    y -= 2


def kv(label, value):
    global y
    need(15)
    y -= 13
    c.setFont('VazB', 9.5)
    c.drawRightString(W - M, y, vis(label + ':'))
    c.setFont('Vaz', 9.5)
    c.drawRightString(W - M - c.stringWidth(vis(label + ':'), 'VazB', 9.5) - 8, y, vis(value))


def table(headers, rows, widths, size=8.3):
    """جدول ساده با ستون‌های کم‌عرض؛ سلول‌ها wrap می‌شوند."""
    global y
    total = sum(widths)
    x0 = W - M  # از راست
    # هدر
    hlines = [wrap(h, 'VazB', size, widths[i] - 8) for i, h in enumerate(headers)]
    hh = max(len(x) for x in hlines) * (size + 2.5) + 8
    need(hh + 20)
    y -= hh
    top = y + hh - 4
    c.setFillColorRGB(0.12, 0.25, 0.45)
    c.rect(M, y, total, hh, fill=1, stroke=0)
    c.setFillColorRGB(1, 1, 1)
    cx = x0
    for i, cell in enumerate(hlines):
        cx -= widths[i]
        ty = top
        c.setFont('VazB', size)
        for ln in cell:
            ty -= size + 2.5
            c.drawRightString(cx + widths[i] - 4, ty, ln)
    c.setFillColorRGB(0, 0, 0)
    # ردیف‌ها
    for r_i, row in enumerate(rows):
        cells = [wrap(str(cell), 'Vaz', size, widths[i] - 8) for i, cell in enumerate(row)]
        rh = max(len(x) for x in cells) * (size + 2.5) + 7
        need(rh + 6)
        y -= rh
        if r_i % 2 == 0:
            c.setFillColorRGB(0.95, 0.96, 0.97)
            c.rect(M, y, total, rh, fill=1, stroke=0)
            c.setFillColorRGB(0, 0, 0)
        ty = y + rh - 3
        cx = x0
        for i, cell in enumerate(cells):
            cx -= widths[i]
            c.setFont('Vaz', size)
            tyc = ty
            for ln in cell:
                tyc -= size + 2.5
                c.drawRightString(cx + widths[i] - 4, tyc, ln)
            c.setStrokeColorRGB(0.8, 0.8, 0.8)
            c.line(cx, y, cx, y + rh)
        c.setStrokeColorRGB(0.8, 0.8, 0.8)
        c.line(cx, y + rh, cx + total, y + rh)
    y -= 8


def badge(text, rgb):
    global y
    need(30)
    y -= 26
    c.setFillColorRGB(*rgb)
    c.rect(M, y, W - 2 * M, 26, fill=1, stroke=0)
    c.setFillColorRGB(1, 1, 1)
    c.setFont('VazB', 12)
    c.drawRightString(W - M - 10, y + 7, vis(text))
    c.setFillColorRGB(0, 0, 0)
    y -= 12


def code(text, size=8):
    """خط با پس‌زمینهٔ خاکستری (برای دستورها/خروجی‌ها)."""
    global y
    c.setFont('Vaz', size)
    for ln in wrap(text, 'Vaz', size, W - 2 * M - 12):
        need(size + 6)
        y -= size + 4
        c.setFillColorRGB(0.94, 0.94, 0.94)
        c.rect(M + 2, y - 2, W - 2 * M - 4, size + 6, fill=1, stroke=0)
        c.setFillColorRGB(0.1, 0.1, 0.1)
        c.drawRightString(W - M - 6, y, ln)
    c.setFillColorRGB(0, 0, 0)
    y -= 5


# ══════════════════════════ محتوا ══════════════════════════
c = canvas.Canvas(OUT, pagesize=A4)
c.setTitle('JAVAD-AI-PREINSTALL-AUDIT-FA')
c.setAuthor('ممیزی مستقل — Arena')
new_page()

# ── جلد ──
c.setFillColorRGB(0.08, 0.42, 0.32)
c.rect(0, H - 240, W, 240, fill=1, stroke=0)
c.setFillColorRGB(1, 1, 1)
c.setFont('VazB', 22)
c.drawRightString(W - M, H - 90, vis('گزارش ممیزی مستقل قبل از نصب'))
c.setFont('VazB', 15)
c.drawRightString(W - M, H - 125, vis('بستهٔ به‌روزرسانی Javad AI'))
c.setFont('Vaz', 12)
c.drawRightString(W - M, H - 160, vis('JAVAD-MODULE-UPDATE-VERIFIED.zip'))
c.setFont('Vaz', 10.5)
c.drawRightString(W - M, H - 190, vis('تاریخ ممیزی: ۱۶ دسامبر ۲۰۲۶ — برای سایت mirbolouki.com (درُپال 7.101)'))
c.setFillColorRGB(0, 0, 0)
y = H - 280

kv('نام بسته', 'JAVAD-MODULE-UPDATE-VERIFIED.zip')
kv('اندازه', '369,246 بایت (361 KB)')
kv('SHA-256', '9b71645bcb11fdc66183e205732a55d044c07052821d28a24bad66fb91c44748')
kv('تعداد فایل‌ها', '53 (چهل فایل PHP + 11 فایل تصویر/CSS/JS + راهنما + فهرست SHA)')
kv('ماژول دروپال (قدم ۲)', 'JOMA-JAVAD-AI-DRUPAL7.zip — 4,555 بایت — SHA-256: b5c1db5ddd40b6586ee2997c4ce60671ba41921600e58f8ad8e3d84163c89de8')
kv('حالت سرور دانلود', 'زنده روی پورت 8391')
y -= 6
badge('حکم نهایی: آماده نصب مشروط — شرایط در بخش ۱۱ آمده است', (0.75, 0.45, 0.05))

p('این گزارش به‌صورت مستقل تهیه شده است: کل بسته دوباره از فایل ZIP استخراج شده، '
  'روی همان نسخهٔ استخراج‌شده آزمایش شده و هیچ ادعایی بر پایهٔ گزارش‌های قبلی نیست. '
  'برای هر نتیجه، نوع شواهد مشخص شده است: (الف) تأییدشده با اجرای واقعی تست، '
  '(ب) بررسی‌شده از طریق تحلیل کد، (ج) تأییدنشده به علت نبود دسترسی به محیط واقعی.')

# ── ۱ خلاصه ──
h1('۱. خلاصه مدیریتی و حکم نهایی')
p('بستهٔ VERIFIED یک بستهٔ کامل و ایمن برای استخراج روی هاست است. در این ممیزی دو نقص '
  'بحرانی پیدا و رفع شد و یک شرط عملیاتی (دسترسی مراجعین) شناسایی شد:')
li('نقص ۱ (پیش‌تر رفع شده و تأیید شد): بستهٔ قبلی ۱۱ فایل کتابخانه‌ای که config.php لازم داشت را '
   'نداشت و باعث خطای HTTP 500 می‌شد (online.php و دیگران). بستهٔ فعلی با روش «بستن حلقهٔ '
   'وابستگی» ساخته شده و روی استخراج واقعی، صفر فایل غایب دارد.')
li('نقص ۲ (نو و رفع شده در همین ممیزی): ثابت FILTER_VALIDATE_BOOL فقط از PHP 8.0 وجود دارد. '
   'دو خط از config.php آن را استفاده می‌کرد؛ روی PHP 7.1/7.4 فاتال می‌شد یعنی همان خطای 500 '
   'تکرار می‌شد. هر دو خط به FILTER_VALIDATE_BOOLEAN (موجود در همهٔ نسخه‌ها) تغییر کرد و '
   'کل تست‌ها روی PHP 7.4 و 8.3 سبز شد.')
li('شرط (بحرانی برای کارکرد): حالت دسترسی پیش‌فرض «internal» است؛ اگر بعد از نصب تنظیم '
   '«دسترسی مراجعین = عمومی» انجام نشود، بیماران پیام «ابتدا وارد حساب خود شوید» می‌گیرند. '
   'صفحهٔ settings.php (با کلید نصب) به بسته اضافه شد و مرحلهٔ آن در راهنمای نصب هست.')
p('حکم: آماده نصب مشروط — تمام آزمون‌هایی که در این محیط ممکن بوده با موفقیت واقعی اجرا '
  'شده‌اند؛ آزمون‌هایی که فقط با هاست/مرورگر/سرویس هوش مصنوعی واقعی ممکن‌اند، صریحاً در '
  'بخش‌های ۸ و ۱۰ «انجام‌نشده» اعلام شده‌اند.', color=(0.55, 0.1, 0.1))

# ── ۲ روش ──
h1('۲. روش ممیزی و ابزارها')
li('استخراج تازهٔ ZIP در پوشهٔ خالی، سپس همهٔ آزمون‌ها روی همان استخراج — نه روی پوشهٔ توسعه.')
li('اجرای واقعی PHP با سه نسخهٔ WebAssembly: 7.4.33، 8.3.33 و 8.4.25 (ابزار tools/php-wasm-at.mjs).')
li('lint واقعی هر فایل با همان نسخهٔ اجرا (token_get_all با TOKEN_PARSE) روی استخراج بسته.')
li('دانلود سورخ واقعی Drupal 7.101 از مخزن رسمی drupal/drupal و تطبیق تک‌تک توابع ماژول با همان سورخ.')
li('شبیه‌سازی محیط هاست: مسیر my/javad-ai، HTTPS، میزبان my.mirbolouki.com، نشست، داده‌ها.')
li('تعریف شواهد: (الف) اجرای واقعی تست — (ب) تحلیل کد — (ج) تأییدنشده بدون محیط واقعی.')
p('محدودیت صادقانه: به هاست واقعی، مرورگر واقعی، اعتبار سرویس هوش مصنوعی و نسخهٔ PHP فعال '
  'زیردامنه دسترسی ندارم؛ این موارد هرگز «موفق» اعلام نشده‌اند.', color=(0.55, 0.1, 0.1))

# ── ۳ ساختار ──
h1('۳. ممیزی ساختار و محتویات ZIP')
p('ساختار استخراج در cPanel (با «استخراج» در پوشهٔ my.mirbolouki.com):')
code('/home/mirbolouki/my/README-FA.txt          ← راهنمای فارسی')
code('/home/mirbolouki/my/SHA256SUMS.txt         ← فهرست هش همه فایل‌ها')
code('/home/mirbolouki/my/javad-ai/              ← پوشهٔ اصلی (فقط یک بار)')
code('    embed.php  config.php  ui.php  owl.php  widget.php  settings.php')
code('    api/chat.php  api/status.php  admin/index.php')
code('    lib/… (26 فایل)  lib/llm/… (13 فایل)  assets/… (11 فایل)')
p('نتایج بررسی‌ها:')
table(['بررسی', 'نتیجه', 'شواهد'],
      [['پوشهٔ تو در توی اشتباه (javad-ai/javad-ai)', 'ندارد — (الف)',
        'همهٔ 53 مسیر یا javad-ai/… هستند یا دو فایل ریشه؛ تک‌پوشه تأیید شد'],
       ['وجود همهٔ فایل‌های موردنیاز', 'کامل — (الف)',
        'closure-audit روی استخراج: 40/40 فایل PHP، صفر غایب'],
       ['فایل ضروری حذف‌شده', 'ندارد — (الف)', 'مقایسهٔ با requireها + مانیفست پیوست A'],
       ['وابستگی به مسیر محیط توسعه', 'ندارد — (الف)', 'grep /home/user، /tmp/ در محتوا: صفر مورد'],
       ['تصاویر/CSS/JS موردنیاز', 'کامل — (الف)',
        '11 فایل assets شامل4 تصویر owl-poses که ui.php صدا می‌زند'],
       ['آدرس‌دهی فایل‌ها پس از استخراج', 'درست — (الف)',
        'embed.php خروجی URL مطلق https://my.mirbolouki.com/javad-ai/... داد'],
       ['فایل آزمون/موقت/محرمانه', 'ندارد — (الف)',
        'data/، knowledge/، config.local، .htaccess، tests، کلید: صفر مورد در ZIP'],
       ['مانیفست (مسیر+حجم+SHA-256)', 'تهیه شد — (الف)', 'پیوست A و فایل MANIFEST در کنار بسته']],
      [150, 78, 275])

# ── ۴ PHP ──
h1('۴. ممیزی وابستگی‌های PHP و سازگاری نسخه‌ها')
h2('۴.۱ تحلیل require / include')
p('همهٔ فایل‌های بسته از 9 نقطهٔ ورود (embed، config، apiها، ui، owl، widget، admin، settings) '
  'به‌صورت بازگشتی دنبال شدند:')
table(['بررسی', 'نتیجه', 'شواهد'],
      [['require/include استاتیک', '40/40 یافت شد — (الف)', 'closure-audit روی استخراج، صفر غایب'],
       ['وابستگی پویا (متغیر)', '5 فایل، همه امن — (ب)',
        'chat/status: $root=dirname(__DIR__) → config.php موجود؛ config: فقط config.local با is_file (اختیاری)؛ owl/widget: فقط در توضیحات'],
       ['config.local / data / knowledge', 'اختیاری و روی هاست — (ب)',
        'is_file نگهبان؛ هر دو در استخراج شبیه‌سازی‌شدهٔ ارتقا دست‌نخورده ماندند'],
       ['مسیر نسبی/مطلق', 'درست — (الف)', 'فقط __DIR__ و JAVAD_ROOT؛ هیچ مسیر مطلق سیستمی نیست'],
       ['وابستگی خارجی (composer/redis/…)', 'ندارد — (ب)', 'فقط هستهٔ PHP + فایل‌سیستم']],
      [130, 120, 253])
h2('۴.۲ lint و اجرای واقعی با نسخه‌های هدف')
table(['آزمون', 'PHP 7.4.33', 'PHP 8.3.33', 'نوع'],
      [['lint هر فایل استخراج‌شده (TOKEN_PARSE)', '40/40 صفر خطا', '40/40 صفر خطا', '(الف)'],
       ['اجرای config.php (بارگذاری کل کتابخانه)', 'بدون Fatal/Warning', 'بدون Fatal/Warning', '(الف)'],
       ['اجرای embed.php (شبیه هاست)', '6349 بایت، صفر خطا', '6349 بایت، صفر خطا', '(الف)'],
       ['مجموعهٔ تست‌های javad-ai (4 فایل)', '480/480', '480/480', '(الف)'],
       ['تست‌های ماژول دروپال', '57/57', '57/57', '(الف)'],
       ['endpointهای API (4 سناریو)', '405/400/200/200 درست', '8 سناریو درست', '(الف)'],
       ['Deprecated/Warning در خروجی‌ها', 'صفر', 'صفر', '(الف)']],
      [210, 118, 118, 57])
p('PHP 7.1: باینری 7.1 در دسترس نبود (نزدیک‌ترین نسخهٔ موجود7.4 است که اجرا شد). '
  'علاوه بر آن، کل بسته به‌صورت استاتیک روی ساختارها و توابع اضافه‌شده در 7.2 تا 8.4 '
  'اسکن شد (نتیجه در 4.3). ادعای اجرای واقعی روی 7.1 ندارم.', color=(0.55, 0.1, 0.1))
h2('۴.۳ نقص‌های پیدا‌شده و رفع‌شده در همین ممیزی')
li('FILTER_VALIDATE_BOOL (فقط PHP 8.0+) در config.php خطوط 62 و 122 — روی 7.x فاتال. '
   'رفع شد به FILTER_VALIDATE_BOOLEAN. (یک مورد مشابه در panel/config.php — خارج از بسته — هم رفع شد.)')
li('knowledge.php بدون config بارگذاری می‌شد و روی 7.x به پلی‌فیل str_* دسترسی نداشت. '
   'رفع شد: require_once php7-compat داخل خود فایل + در آزمون review.')
li('پس از رفع‌ها: هر 4 مجموعه تست در هر سه نسخه (7.4 / 8.3 / 8.4) = 480/480 سبز.')
p('استثناء صادقانه: کد پنل (panel/ — جدا از این بسته، روی هاست با PHP 8 کار می‌کند) دو مورد '
  'match (ساختار PHP 8) دارد و با 7.4 اجرا نمی‌شود؛ چون پنل داخل این بسته نیست و درخواست '
  'شما فقط بستهٔ به‌روزرسانی است، دست نخورد.', color=(0.4, 0.4, 0.4))

# ── ۵ امنیت ──
h1('۵. ممیزی امنیتی')
table(['مورد', 'نتیجه', 'شواهد'],
      [['حفاظت API', 'فعال — (الف)',
        'chat/status فقط POST (تست: GET→405)؛ پاسخ JSON بدون جزئیات خطا'],
       ['اعتبارسنجی ورودی', 'فعال — (الف)',
        'پیام خالی→400؛ بیش از حد طولانی→400؛ JSON خراب→مسیر امن؛ خروجی با json_encode'],
       ['جلوگیری از XSS', 'فعال — (ب)',
        'صفر echo خام از $_GET/POST/REQUEST؛ صفر innerHTML در JS؛ output-guard/redactor در خط پاسخ؛ خروجی embed فقط با escape'],
       ['SQL Injection', 'موضوع ندارد — (ب)',
        'هیچ mysqli/PDO/mysql_query در بسته؛ ذخیره‌سازی فایلی'],
       ['CSRF', 'فعال و تست‌شده — (الف)',
        'توکن HMAC-SHA256 با hash_equals؛ توکن نادرست→403 csrf_* (تست شد)؛ Origin غیرمجاز→بدون هدر CORS (تست شد)'],
       ['Rate Limiting', 'فعال و تست‌شده — (الف)',
        '12 پیام در دقیقه: دقیقاً 12 تا مجاز، بار سیزدهم blocked (اجرای واقعی روی 7.4 و 8.3)؛ سقف روزانه 150: blocked (اجرای واقعی)'],
       ['نشست و احراز هویت', 'فعال — (ب)',
        'کوکی HttpOnly + SameSite=Lax + Secure (در HTTPS)؛ کلیدهای نشست بررسی شد'],
       ['محافظت فایل تنظیمات', 'فعال — (الف)',
        'config.local در ZIP نیست (صفر مورد)؛ settings.php بدون کلید→403 و با کلید غلط→403 (تست شد)'],
       ['جلوگیری دسترسی مستقیم به فایل داخلی', 'مشروط به .htaccess هاست — (ب)/(ج)',
        'فایل‌های lib خودمحافظت PHP ندارند؛ .htaccess هاست باید lib/ و config.php را مسدود کند (در نصب چک شود — بخش ۱۱)؛ بسته .htaccess هاست را دست نمی‌زند'],
       ['عدم نمایش خطای حساس', 'فعال — (الف)',
        'display_errors=0 در endpointها؛ catch Throwable→پیام عمومی؛ در همهٔ اجراها صفر Fatal به خروجی'],
       ['عدم افشای API Key', 'فعال — (الف)',
        'grep کلیدهای sk-/ghp_/AIza در کل استخراج: صفر؛ خروجی embed: صفر؛ پاسخ chat: صفر'],
       ['عدم ذخیرهٔ ناخواستهٔ اطلاعات حساس', 'فعال — (ب)',
        'تاریخچه فقط در حافظهٔ نشست (حداکثر 12 پیام)؛ لاگ فایلی بدون متن کاربر؛ data/ بسته را دست نمی‌زند']],
      [118, 92, 305])

# ── ۶ دروپال ──
h1('۶. ممیزی سازگاری با Drupal 7')
h2('۶.۱ ماژول: JOMA-JAVAD-AI-DRUPAL7.zip (قدم ۲)')
table(['مورد', 'نتیجه', 'شواهد'],
      [['فایل .info معتبر', 'بلی — (الف)',
        'joma_javad_ai.info: name/description/core = 7.x/package/version/php = 5.6/configure — با الگوی ماژول مرجع یکسان'],
       ['نام و اطلاعات ماژول', 'درست — (الف)', 'Javad AI Assistant؛ در فهرست ماژول‌ها با توضیح فارسی دیده می‌شود'],
       ['hookهای سازگار با D7', 'بلی — (الف)',
        'hook_init + hook_menu + hook_permission + فرم تنظیمات؛ هیچ hook دگرگون‌شدهٔ D8+ نیست'],
       ['تنظیمات مدیریتی', 'دارد — (الف)',
        'admin/config/system/joma-javad-ai با drupal_get_form + system_settings_form (مسیر در .info هم هست)'],
       ['ثبت مسیرها و فایل‌ها', 'درست — (الف)', 'فقط .info/.module/.install در ریشهٔ پوشهٔ ماژول؛ بدون تو در تو'],
       ['سازگاری با قالب سایت', 'بلی — (ب)',
        'روش hook_init + drupal_add_js (external, footer) است — به قالب و بلوک وابسته نیست (توضیح6.2)'],
       ['نمایش دسکتاپ/موبایل', 'کد بررسی شد؛ مرورگر واقعی نه — (ب)/(ج)',
        'CSS ویجت responsive است (widthهای درصدی، پوزیشن ثابت)؛ تست بصری در مرورگر واقعی انجام نشده'],
       ['فعال/غیرفعال کردن دستیار', 'دارد — (الف)',
        'چک‌باکس «نمایش دستیار» در صفحهٔ تنظیمات ماژول؛ غیرفعال → فقط حذف اسکریپت، تنظیمات می‌ماند'],
       ['تنظیم محل و وضعیت نمایش', 'دارد — (الف)',
        'وضعیت: چک‌باکس؛ محل: آدرس بارگذاری (embed URL) با اعتبارسنجی https در فرم'],
       ['عدم تداخل با ماژول‌های موجود', 'بلی — (ب)',
        'پیشوند یکتا joma_javad_ai_ برای متغیرها/منو/مجوز؛ هیچ نام مشترکی با joma_owl_guide ندارد'],
       ['تست نصب و فعال‌سازی واقعی در دروپال', 'انجام نشد — (ج)',
        'دروپال واقعی در این محیط ندارم؛ در عوض:57 تست شبیه‌ساز + تطبیق سورخ واقعی7.101 (6.2)']],
      [130, 105, 280])
h2('۶.۲ تطبیق با سورخ واقعی Drupal 7.101 (دانلود از مخزن رسمی)')
p('سورخ drupal/drupal نسخهٔ 7.101 دانلود و هر تابعی که ماژول استفاده می‌کند در همان سورخ پیدا شد:')
code('drupal_add_js        → includes/common.inc:4337      valid_url → includes/common.inc:1312')
code('variable_get/set/del → includes/bootstrap.inc         path_is_admin → includes/path.inc:500')
code('drupal_get_form      → includes/form.inc:123          system_settings_form → modules/system/system.module:2824')
code("t / drupal_set_message → includes/bootstrap.inc      'access arguments' → الگوی استاندارد منوی هسته")
code('خواندن .info با کلید core → includes/common.inc (drupal_parse_info_file) — .info ما core = 7.x دارد')
p('همچنین هیچ ساختار PHP 8 یا API درُپال 8+ در ماژول پیدا نشد (grep جداگانه، صفر مورد). '
  'خودِ فایل‌های ماژول با PHP 7.4 و 8.3 lint شدند: صفر خطا.', color=(0.1, 0.35, 0.15))
h2('۶.۳ روش نمایش دستیار و دلیل سازگاری آن')
p('نمایش از طریق hook_init + drupal_add_js است، نه Block و نه تغییر قالب:')
li('در همهٔ صفحاتِ عمومیِ دامنهٔ مجاز (mirbolouki.com و www) — و فقط خارج از صفحات مدیریت و '
   'زیردامنه‌های my/test/joma — یک تگ script خارجی با defer به پایین صفحه اضافه می‌شود.')
li('به هیچ بلوک فرضی، فیلد سفارشی یا تنظیم قالب وابسته نیست؛ با هر قالبی (استاندارد یا سفارشی) '
   'کار می‌کند چون هستهٔ دروپال خودش اسکریپت را در footer صفحه چاپ می‌کند.')
li('اسکریپت embed.php است (نه embed.js): مرورگر یک درخواست به my.mirbolouki.com می‌فرستد و '
   'JavaScript کامل ویجت را می‌گیرد؛ همهٔ فایل‌های بعدی با URL مطلق از همان سرور خواسته می‌شوند.')
li('اگر دو ویجت هم‌زمان دیدید (ماژول قدیمی JoMa Owl Guide): ماژول قدیمی را غیرفعال کنید — '
   'تداخلی با ماژول جدید ندارد ولی دو حباب می‌سازد.')

# ── ۷ ارتباط ──
h1('۷. ممیزی ارتباط سه بخش (سایت اصلی ← زیرساخت ← ماژول)')
p('جریان کامل درخواست، بر اساس کد و آزمون‌های اجراشده:')
code('1) بازدیدکننده → mirbolouki.com (درُپال 7.101 + ماژول جدید)')
code('2) hook_init → تگ script با آدرس my.mirbolouki.com/javad-ai/embed.php (URL مطلق، defer)')
code('3) مرورگر → GET embed.php → پاسخ JavaScript (تست واقعی: خروجی معتبر، صفر خطا)')
code('4) JS → دریافت javad.css / javad.js / owl-poses (همه در ZIP — مانیفست پیوست A)')
code('5) حباب چت ساخته می‌شود (کد: ui.php + javad.js — تحلیل)')
code('6) ارسال پیام → POST api/chat.php با توکن csrf + Origin=https://mirbolouki.com')
code('7) سرور: CORS فقط برای mirbolouki.com/www (hash_equals) — تست: Origin غیرمجاز هدر نگرفت')
code('8) پردازش: نشست → محدودیت نرخ → اعتبارسنجی → ریسک/بحران/کتابخانه → سرویس هوش مصنوعی')
code('9) پاسخ JSON (فارسی، بدون کلید) → رندر راست‌چین در ویجت')
code('10) نشانگر وضعیت → POST api/status.php با csrf → فقط «آنلاین» با شاهد واقعی (تست: offline صادقانه)')
table(['مورد', 'نتیجه', 'شواهد'],
      [['دریافت embed', 'درست — (الف)', 'اجرای واقعی در هر دو نسخهٔ PHP با URL مطلق'],
       ['CSS و تصاویر جغد', 'در ZIP — (الف)', '11 فایل assets + تطابق ارجاع‌های ui.php'],
       ['ساخت حباب چت', 'کد سالم — (ب)', 'ui.php + javad.js؛ مرورگر واقعی: انجام نشده (ج)'],
       ['ارسال و دریافت پیام', 'مسیر کامل اجرا شد — (الف)',
        'POST با csrf معتبر →200 با پاسخ فارسی (بدون سرویس واقعی — بخش 8)'],
       ['مدیریت خطای شبکه', 'فعال — (ب)', 'fallback فارسی با شماره‌های بحران در پاسخ ناموفق (اجرای واقعی)'],
       ['پاسخ نامعتبر API', 'فعال — (ب)', 'execution_mode=none هرگز «موفق» شمرده نمی‌شود؛ نشانگر سبز بی‌شاهد ممنوع'],
       ['وضعیت مکالمه', 'به‌صورت طراحی‌شده — (ب)',
        'فقط در حافظهٔ نشست، حداکثر 6 نوبت / 12 پیام (کد chat.php خط 93 و 102)؛ چیزی ذخیرهٔ دائم نمی‌شود']],
      [120, 118, 275])

# ── ۸ AI ──
h1('۸. تست عملکرد هوش مصنوعی (صادقانه)')
table(['#', 'مورد', 'نتیجه', 'شواهد'],
      [['1', 'باز شدن رابط', 'انجام شد تا حد ممکن — (الف)/(ج)',
        'خروجی embed.php واقعاً اجرا و بررسی شد؛ باز شدن در مرورگر واقعی: انجام نشده'],
       ['2', 'ارسال پیام فارسی', 'انجام شد — (الف)', 'POST واقعی «سلام، حالت چطوره؟» با csrf معتبر'],
       ['3', 'دریافت پاسخ فارسی', 'فقط پاسخ جایگزین — (الف)',
        'پاسخ فارسی با شماره‌های 123/1480 دریافت شد؛ «از سرویس واقعی AI»: انجام نشده (ج)'],
       ['4', 'متن راست‌چین', 'در کد و تست — (ب)', 'json_encode + CSS راست‌چین؛ تست 34 لینک/فرمت سبز؛ مرورگر: نه'],
       ['5', 'پیام خالی', 'درست — (الف)', '400 «پیام خالی است»'],
       ['6', 'قطع ارتباط', 'منطق موجود — (ب)', 'fallback و پیام خطای موقت؛ قطع واقعی شبکه: انجام نشده (ج)'],
       ['7', 'خطای API', 'درست — (الف)', 'بدون کلید/سرویس: پاسخ امن با execution_mode=none'],
       ['8', 'محدودیت تعداد درخواست', 'فعال — (الف)', '12/دقیقه و 150/روز هر دو با اجرای واقعی تست شدند'],
       ['9', 'کلید API در مرورگر', 'افشا نشد — (الف)', 'grep خروجی embed و پاسخ‌ها: صفر کلید'],
       ['10', 'پاسخ از سرویس واقعی (نه Mock)', 'انجام نشد — (ج)',
        'بدون دسترسی به کلید/هاست؛ هرگز Mock به‌عنوان موفقیت شمرده نشد؛ نشانگر فقط با شاهد زنده سبز می‌شود']],
      [24, 96, 118, 275])

# ── ۹ نصب/ارتقا ──
h1('۹. تست نصب و به‌روزرسانی امن + نقشهٔ بازگشت')
h2('۹.۱ شبیه‌سازی ارتقا (استخراج بسته روی «وضعیت هاست»)')
p('یک پوشه شبیهٔ هاست ساخته شد (کلید نصب، بانک دانش، config.local با کلید سرویس، .htaccess، '
  'فایل‌های مخصوص هاست) و بستهٔ VERIFIED روی آن استخراج شد:')
table(['فایل', 'قبل از استخراج', 'بعد از استخراج'],
      [['data/install.key', 'SECRET-…', 'دست‌نخورده — (الف)'],
       ['knowledge/clinic.md (بانک دانش)', 'SECRET-…', 'دست‌نخورده — (الف)'],
       ['config.local.php (کلید و تنظیمات)', 'موجود', 'بایت‌به‌بایت یکسان — (الف)'],
       ['.htaccess هاست', 'موجود', 'دست‌نخورده — (الف)'],
       ['knowledge-editor.php (مخصوص هاست)', 'موجود', 'دست‌نخورده — (الف)'],
       ['config.php و lib/ (نسخهٔ قدیمی)', 'کهنه', 'با نسخهٔ جدید جایگزین شد — (الف)'],
       ['فایل‌های جدید (embed، settings، api)', 'نبود', 'اضافه شد — (الف)']],
      [170, 160, 183])
p('نتیجه: نصب مجدد هیچ‌کدام از اطلاعات و تنظیمات موجود را حذف یا بازنویسی نمی‌کند؛ فقط '
  'فایل‌های کدِ فهرست‌شده در بسته جایگزین می‌شوند.', color=(0.1, 0.35, 0.15))
h2('۹.۲ نقشهٔ Rollback (بازگردانی)')
li('قبل از نصب: مدیر هاست پوشهٔ javad-ai فعلی را zip و دانلود می‌کند (این تنها پشتیبان لازم است).')
li('اگر مشکلی پیش آمد: همان فایل پشتیبان را در my.mirbolouki.com استخراج می‌کند (Overwrite).')
li('هیچ فایلی از data/، knowledge/ و config.local در نصب تازه ایجاد یا پاک نمی‌شود؛ پس بازگشت '
   'هم فقط کدها را برمی‌گرداند و اطلاعات همیشه سر جای خود می‌ماند.')
li('ماژول دروپال: در ماژول‌ها غیرفعال می‌شود (تنظیمات می‌ماند)؛ حذف کامل = Uninstall که متغیرهای '
   'خود ماژول را پاک می‌کند و به هیچ فایل دیگری دست نمی‌زند.')

# ── ۱۰ جدول نهایی ──
h1('۱۰. جدول نهایی آزمون‌ها')
table(['مورد', 'نتیجه', 'نوع شواهد', 'دستور/شواهد کلیدی'],
      [['صحت ساختار ZIP', 'موفق', '(الف)',
        'استخراج + بررسی مسیرها؛ 53 فایل،0 تو در تو،0 ممنوع'],
       ['کامل بودن وابستگی‌ها', 'موفق', '(الف)', 'closure-audit روی استخراج: 40/40، صفر غایب'],
       ['سازگاری PHP 7.1', 'مشروط', '(الف)/(ب)',
        'اجرای واقعی 7.4.33 سبز (480 تست + lint 40/40) + اسکن استاتیک؛ اجرای واقعی 7.1 نشد'],
       ['سازگاری PHP 8.3', 'موفق', '(الف)', 'PHP 8.3.33: lint 40/40 +480/480 +8 سناریوی endpoint'],
       ['امنیت فایل‌ها', 'موفق', '(الف)/(ب)',
        'صفر کلید/محرمانه در ZIP؛ اسکن XSS/SQL/exec صفر؛ settings با کلید غلط 403'],
       ['صحت embed.php', 'موفق', '(الف)', 'اجرا در7.4 و8.3: خروجی JS معتبر، URL مطلق، صفر خطا'],
       ['عملکرد API', 'موفق', '(الف)', '405/403/400/200/204 در سناریوهای واقعی'],
       ['سازگاری Drupal 7', 'موفق (کد)', '(الف)/(ب)',
        '57/57 تست + تطبیق توابع با سورخ واقعی 7.101 + lint دو نسخه؛ نصب واقعی: نشد (ج)'],
       ['نمایش حباب چت', 'مشروط', '(ب)/(ج)', 'کد و دارایی‌ها تأیید شد؛ تست مرورگر واقعی انجام نشده'],
       ['ارسال و دریافت پیام', 'مشروط', '(الف)/(ج)',
        'مسیر کامل با پاسخ فارسی اجرا شد؛ پاسخ سرویس واقعی AI: نشد (ج)'],
       ['اتصال واقعی هوش مصنوعی', 'انجام نشد', '(ج)', 'به کلید و هاست دسترسی نیست؛ این مورد هرگز موفق اعلام نشد'],
       ['حفظ اطلاعات قبلی', 'موفق', '(الف)', 'شبیه‌سازی ارتقا:5 مورد محرمانه/تنظیمات دست‌نخورده'],
       ['امکان Rollback', 'موفق', '(الف)/(ب)', 'پشتیبان قبل از نصب + استخراج معکوس؛ تست شبیه‌سازی شد']],
      [104, 66, 62, 281])

# ── ۱۱ شرایط ──
h1('۱۱. شرایط نصب (آماده نصب مشروط)')
p('این چهار قدم/چک، قبل از اعلام «نصب شد» باید انجام شود:')
li('شرط ۱ — نسخهٔ PHP زیردامنه my باید بین 7.1 و 8.x باشد (در cPanel ← Select PHP Version دیده '
   'می‌شود). طبق خطای ثبت‌شدهٔ هاست، احتمالاً 8.x است؛ اگر 7.1 بود، بستهٔ فعلی با اصلاحات همین '
   'ممیزی سازگار است.')
li('شرط ۲ — بعد از استخراج، دسترسی مراجعین را «عمومی» کنید (بدون این، پیام «وارد حساب شوید» '
   'می‌آید): settings.php را با کلید نصب باز کنید و ذخیره کنید (مرحلهٔ3 راهنما).')
li('شرط ۳ — آدرس my.mirbolouki.com/javad-ai/embed.php در مرورگر باید JavaScript نشان دهد، '
   'نه خطای 500. (هاست الان خطای 500 دارد چون بستهٔ ناقص قبلی نصب شده؛ این بسته آن را کامل می‌کند.)')
li('شرط ۴ — وجود فایل .htaccess فعلی هاست در پوشهٔ javad-ai چک شود (جلوی خواندن مستقیم lib/ و '
   'config.php را می‌گیرد). بسته آن را دست نمی‌زند؛ اگر وجود نداشت، وبمستر نسخهٔ همراه پروژه را '
   'کپی کند (فقط با تأیید شما).')
li('شرط ۵ — پس از نصب، یک پیام واقعی در سایت اصلی تست شود تا اتصال به سرویس هوش مصنوعی روی '
   'هاست تأیید شود (تنها آزمونی که اینجا ممکن نبود).')

# ── 12 راهنما ──
h1('۱۲. راهنمای نصب مرحله‌به‌مرحله (برای کاربر غیرمتخصص)')
p('فایل لازم: JAVAD-MODULE-UPDATE-FIBED'.replace('FIBED', 'VERIFIED') + ' از صفحهٔ دانلود (قدم ۱).')
li('قدم ۰ — پشتیبان: از مدیر هاست بخواهید پوشهٔ javad-ai فعلی را zip و دانلود کند.')
li('قدم ۱ — فایل دانلودشده را در پوشهٔ my.mirbolouki.com با گزینهٔ Overwrite/جایگزینی استخراج کنید. '
   'هیچ فایلی حذف نمی‌شود.')
li('قدم ۲ — مرورگر: my.mirbolouki.com/javad-ai/embed.php → باید کد JavaScript ببینید، نه خطا.')
li('قدم ۳ — دسترسی مراجعین: آدرس settings.php?k=کلید-نصب را باز کنید (کلید داخل data/install.key '
   'است و صفحهٔ نصب به شما داده)، «دسترسی مراجعین» را «عمومی» کنید و ذخیره بزنید.')
li('قدم ۴ — قدم ۲ دانلود: JOMA-JAVAD-AI-DRUPAL7.zip را از پنل دروپال نصب کنید: '
   'ماژول‌ها ← نصب ماژول جدید ← انتخاب فایل ← Install ← تیک «Javad AI Assistant».')
li('قدم ۵ — پیکربندی ← سیستم ← Javad AI Assistant → چک‌باکس نمایش روشن → ذخیره.')
li('قدم ۶ — صفحهٔ اصلی mirbolouki.com را باز کنید: حباب گوشهٔ صفحه باید بیاید و به یک سؤال '
   'فارسی جواب دهد. (اگر ماژول قدیمی جغد فعال است و دو حباب می‌بینید، ماژول قدیمی را غیرفعال کنید.)')
li('در صورت بروز مشکل: پشتیبان قدم ۰ را دوباره روی my/ استخراج کنید (Rollback).')

# ── پیوست A مانیفست ──
new_page()
h1('پیوست A — مانیفست کامل فایل‌های بسته (مسیر، حجم، SHA-256)')
man = os.path.join(os.path.dirname(OUT), 'JAVAD-MODULE-UPDATE-VERIFIED-MANIFEST.txt')
if not os.path.isfile(man):
    man = 'downloads/JAVAD-MODULE-UPDATE-VERIFIED-MANIFEST.txt'
lines = open(man, encoding='utf-8').read().splitlines()
rows = []
for ln in lines[4:]:
    if not ln.strip():
        continue
    parts = ln.split()
    if len(parts) >= 3 and parts[1].isdigit():
        rows.append((parts[0], parts[1], parts[2][:16] + '…'))
table(['مسیر فایل', 'بایت', 'SHA-256 (کوتاه‌شده)'],
      rows, [270, 55, 188], size=7.2)
p('فهرست کامل هش‌ها (بدون کوتاه‌شدن) در فایل کنار بسته: '
  'JAVAD-MODULE-UPDATE-VERIFIED-MANIFEST.txt و همچنین SHA256SUMS.txt داخل خود ZIP.', size=8.5)

# ── پیوست B ──
h1('پیوست B — خلاصهٔ فنی برای وبمستر')
code('استخراج: my.mirbolouki.com ← JAVAD-MODULE-UPDATE-VERIFIED.zip (Overwrite)')
code('تست: my.mirbolouki.com/javad-ai/embed.php  →  باید JavaScript باشد نه 500')
code('دسترسی: settings.php?k=… ← «دسترسی مراجعین» = عمومی ← ذخیره')
code('ماژول: JOMA-JAVAD-AI-DRUPAL7.zip ← Modules → Install new module → فعال‌سازی')
code('بازگشت: zip پشتیبان قدیمیِ پوشه javad-ai را دوباره روی my/ استخراج کنید')
code('پاک‌نشدنی‌ها: data/، knowledge/، config.local.php، .htaccess (بسته دست نمی‌زند)')
y -= 6
p('SHA-256 بستهٔ VERIFIED: 9b71645bcb11fdc66183e205732a55d044c07052821d28a24bad66fb91c44748', size=8.6)
p('پایان گزارش — تمام نتایج با اجرای واقعی در همین محیط به‌دست آمده و موارد غیرممکن '
  '(هاست واقعی، مرورگر واقعی، سرویس واقعی AI، نصب واقعی دروپال) صریحاً «انجام نشد» '
  'اعلام شده‌اند.', size=8.6, color=(0.3, 0.3, 0.3))

c.save()
print('WROTE', OUT, os.path.getsize(OUT), 'bytes,', page_no, 'pages')
