from pathlib import Path
from xml.sax.saxutils import escape

ROOT = Path(__file__).resolve().parent
OUT = ROOT / "templates"
OUT.mkdir(parents=True, exist_ok=True)
BLUE, MID, SKY, GOLD = "#153F78", "#2866AC", "#438FE0", "#D8B66A"
BG, INK, MUTED, MIST, LINE = "#F7F8FC", "#183153", "#60718A", "#EAF2FC", "#DCE5F0"
FONT = "Vazirmatn, Vazir, Tahoma, Arial, sans-serif"


def start(title, defs=""):
    return f'''<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="1080" height="1350" viewBox="0 0 1080 1350" role="img" aria-label="{escape(title)}">
<title>{escape(title)}</title>
<defs>
 <linearGradient id="brandBlue" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="{BLUE}"/><stop offset=".52" stop-color="{MID}"/><stop offset="1" stop-color="{SKY}"/></linearGradient>
 <linearGradient id="softBg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{BG}"/><stop offset=".78" stop-color="{MIST}"/><stop offset="1" stop-color="#F6F0E1"/></linearGradient>
 <radialGradient id="glow"><stop offset="0" stop-color="{SKY}" stop-opacity=".28"/><stop offset="1" stop-color="{SKY}" stop-opacity="0"/></radialGradient>
 <filter id="shadow" x="-20%" y="-20%" width="140%" height="150%"><feDropShadow dx="0" dy="12" stdDeviation="18" flood-color="{BLUE}" flood-opacity=".12"/></filter>
 {defs}
</defs>
<style>text {{ font-family:{FONT}; }}</style>
'''


def text(x, y, value, size=30, fill=INK, weight=500, anchor="end", direction="rtl"):
    return (f'<text x="{x}" y="{y}" text-anchor="{anchor}" direction="{direction}" unicode-bidi="plaintext" '
            f'font-size="{size}" font-weight="{weight}" fill="{fill}">{escape(value)}</text>')


def multiline(x, y, rows, size=66, fill=INK, weight=800, step=1.2, anchor="end"):
    spans=[]
    for i,row in enumerate(rows):
        spans.append(f'<tspan x="{x}" dy="{"0" if i == 0 else round(size*step)}">{escape(row)}</tspan>')
    return (f'<text x="{x}" y="{y}" text-anchor="{anchor}" direction="rtl" unicode-bidi="plaintext" '
            f'font-size="{size}" font-weight="{weight}" fill="{fill}">{"".join(spans)}</text>')


def write(name, s):
    (OUT / name).write_text(s + "\n</svg>\n", encoding="utf-8")

# Pinned post 1: introduce the person and the editorial promise without overclaiming credentials.
s = start("پست سنجاق‌شدهٔ اول؛ معرفی نگاه برند", '<clipPath id="portrait"><circle cx="260" cy="560" r="190"/></clipPath>')
s += '''<rect width="1080" height="1350" fill="url(#softBg)"/>
<path d="M0 0 H1080 V580 C780 720 370 710 0 590 Z" fill="url(#brandBlue)"/>
<circle cx="260" cy="560" r="218" fill="#D8B66A"/>
<circle cx="260" cy="560" r="204" fill="#FFFFFF"/>
<g clip-path="url(#portrait)"><image href="../assets/avatar-profile.png" x="70" y="370" width="380" height="380" preserveAspectRatio="xMidYMid slice"/></g>
<circle cx="260" cy="560" r="192" fill="none" stroke="#D8B66A" stroke-width="5"/>
<rect x="610" y="112" width="350" height="48" rx="24" fill="#FFFFFF" fill-opacity=".12" stroke="#D8B66A" stroke-opacity=".75"/>
'''
s += text(930, 143, "جواد میربلوکی · روان‌شناسی روابط", 24, "#FFFFFF", 600)
s += multiline(962, 264, ["برای فهمیدن", "رابطه‌ها، از", "شناخت خود", "شروع می‌کنیم."], 65, "#FFFFFF", 800, 1.2)
s += text(962, 552, "کارشناسی ارشد روان‌شناسی عمومی", 25, "#EAF2FC", 500)
s += '''<path d="M82 846 H998" stroke="#D8B66A" stroke-width="3" stroke-linecap="round"/>
<circle cx="82" cy="846" r="8" fill="#D8B66A"/>
'''
s += text(962, 932, "اینجا دربارهٔ رابطه‌های عاطفی، تعارض،", 31, BLUE, 700)
s += text(962, 984, "اعتماد و الگوهای تکرارشونده حرف می‌زنیم.", 31, BLUE, 700)
s += text(962, 1078, "با زبان ساده، بدون برچسب‌زدن و بدون وعدهٔ قطعی.", 25, MUTED, 500)
s += '''<rect x="82" y="1150" width="916" height="112" rx="28" fill="#FFFFFF" stroke="#DCE5F0" stroke-width="2" filter="url(#shadow)"/>
'''
s += text(950, 1198, "تازه رسیدی؟ از هایلایت «شروع از اینجا» آغاز کن.", 26, BLUE, 700)
s += text(950, 1238, "برای خدمات و رزرو، لینک بیو را ببین.", 24, MUTED, 500)
s += text(962, 1306, "محتوای آموزشی جایگزین ارزیابی فردی نیست.  ·  ۱/۶", 19, MUTED, 500)
write("pinned-01-intro.svg", s)

# Pinned post 2: explain repetition as a learnable cycle, not a diagnosis.
s = start("پست سنجاق‌شدهٔ دوم؛ چرا الگوهای رابطه تکرار می‌شوند؟")
s += '''<rect width="1080" height="1350" fill="#F7F8FC"/>
<path d="M0 0 H1080 V690 C790 790 360 770 0 680 Z" fill="url(#brandBlue)"/>
<circle cx="900" cy="265" r="180" fill="none" stroke="#D8B66A" stroke-width="3" stroke-opacity=".65"/>
<circle cx="900" cy="265" r="120" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-opacity=".25"/>
<rect x="80" y="72" width="220" height="48" rx="24" fill="#D8B66A"/>
'''
s += text(190, 104, "الگوهای رابطه", 23, BLUE, 700, anchor="middle")
s += multiline(960, 254, ["چرا بعضی", "الگوهای رابطه", "تکرار می‌شوند؟"], 68, "#FFFFFF", 800, 1.2)
s += text(960, 500, "یک پاسخ ساده و یکسان برای همه وجود ندارد.", 26, "#EAF2FC", 500)
s += '''<rect x="80" y="626" width="920" height="148" rx="28" fill="#FFFFFF" stroke="#DCE5F0" stroke-width="2" filter="url(#shadow)"/>
'''
s += text(944, 684, "یک چرخهٔ قابل‌مشاهده", 25, SKY, 700)
s += text(944, 738, "موقعیت  →  برداشت  →  واکنش  →  پیامد", 29, BLUE, 700)
# Three short cards keep the cover legible while previewing the post's model.
items=[("۱", "موقعیت", "چه اتفاقی افتاد؟"), ("۲", "برداشت", "من چه معنایی ساختم؟"), ("۳", "واکنش", "برای چه نیازی اقدام کردم؟")]
for i,(n,title,body) in enumerate(items):
    x=80+i*310
    s += f'<rect x="{x}" y="824" width="286" height="186" rx="24" fill="#FFFFFF" stroke="#DCE5F0" stroke-width="2"/>'
    s += f'<circle cx="{x+238}" cy="{875}" r="25" fill="#D8B66A" fill-opacity=".28"/>'
    s += text(x+238, 883, n, 19, BLUE, 700, anchor="middle")
    s += text(x+238, 937, title, 26, BLUE, 700)
    s += text(x+238, 977, body, 20, MUTED, 500)
s += '''<rect x="80" y="1060" width="920" height="104" rx="26" fill="#EAF2FC"/>
'''
s += text(950, 1105, "آشنایی با یک الگو، تشخیص روان‌شناختی نیست.", 25, BLUE, 700)
s += text(950, 1142, "تجربه‌ها، شرایط فعلی و تفاوت‌های فردی مهم‌اند.", 23, MUTED, 500)
s += '''<rect x="80" y="1214" width="920" height="3" rx="2" fill="#DCE5F0"/>
<rect x="80" y="1214" width="310" height="3" rx="2" fill="#438FE0"/>
'''
s += text(962, 1280, "موقعیت، برداشت یا واکنش؟ کدام بخش را زودتر متوجه می‌شوی؟", 22, MUTED, 500)
s += text(110, 1280, "۱/۷", 22, BLUE, 700, anchor="start", direction="ltr")
write("pinned-02-patterns.svg", s)

# Pinned post 3: make the assessment/practice/follow-up pathway concrete and ethically bounded.
s = start("پست سنجاق‌شدهٔ سوم؛ مسیر ارزیابی، تمرین و پیگیری")
s += '''<rect width="1080" height="1350" fill="url(#softBg)"/>
<path d="M0 0 H1080 V410 C810 495 365 495 0 410 Z" fill="url(#brandBlue)"/>
<circle cx="920" cy="180" r="170" fill="none" stroke="#D8B66A" stroke-width="3" stroke-opacity=".6"/>
<rect x="80" y="70" width="260" height="48" rx="24" fill="#FFFFFF" fill-opacity=".13" stroke="#D8B66A" stroke-opacity=".8"/>
'''
s += text(310, 102, "ابزارهای برند · مسیر کار", 23, "#FFFFFF", 600)
s += multiline(960, 235, ["از شناخت تا تغییر:", "ارزیابی، تمرین،", "پیگیری"], 60, "#FFFFFF", 800, 1.18)
s += text(960, 484, "سه بخش مکمل؛ نه میان‌بُر و نه جایگزین رابطهٔ حرفه‌ای.", 24, MUTED, 500)
steps=[
    ("۰۱", "ارزیابی", "پرسش دقیق‌تر؛ آزمون فقط یکی از منابع اطلاعات است.", BLUE),
    ("۰۲", "تمرین", "مهارت یا رفتار کوچک متناسب با هدف را امتحان کن.", SKY),
    ("۰۳", "پیگیری", "روند را مرور کن و دربارهٔ قدم بعد تصمیم بگیر.", GOLD),
]
y=560
for num,title,body,color in steps:
    s += f'<rect x="80" y="{y}" width="920" height="160" rx="28" fill="#FFFFFF" stroke="#DCE5F0" stroke-width="2" filter="url(#shadow)"/>'
    s += f'<circle cx="910" cy="{y+80}" r="43" fill="{color}" fill-opacity=".18" stroke="{color}" stroke-width="2"/>'
    s += text(910, y+88, num, 20, BLUE, 700, anchor="middle", direction="ltr")
    s += text(830, y+66, title, 29, BLUE, 700)
    s += text(830, y+111, body, 24, INK, 500)
    y += 182
s += '''<rect x="80" y="1118" width="920" height="110" rx="26" fill="#153F78"/>
'''
s += text(950, 1163, "بانک تست برای ارزیابی؛ جوما برای ثبت تمرین و عادت.", 24, "#FFFFFF", 700)
s += text(950, 1201, "هیچ‌کدام به‌تنهایی تشخیص یا جایگزین درمانگر نیستند.", 22, "#EAF2FC", 500)
s += text(962, 1294, "برای آشنایی با ابزارها و خدمات، لینک بیو را ببین.  ·  ۱/۷", 21, MUTED, 500)
write("pinned-03-path.svg", s)

print(f"Wrote pinned-post cover designs to {OUT}")
