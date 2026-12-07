from pathlib import Path
from xml.sax.saxutils import escape

ROOT = Path(__file__).resolve().parent
TEMPLATES = ROOT / "templates"
TEMPLATES.mkdir(parents=True, exist_ok=True)
(TEMPLATES / "highlights").mkdir(parents=True, exist_ok=True)

FONT = "Vazirmatn, Vazir, Tahoma, Arial, sans-serif"
BLUE = "#153F78"
MID = "#2866AC"
SKY = "#438FE0"
GOLD = "#D8B66A"
BG = "#F7F8FC"
INK = "#183153"
MUTED = "#60718A"
MIST = "#EAF2FC"
LINE = "#DCE5F0"


def header(width, height, title, defs=""):
    return f'''<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="{width}" height="{height}" viewBox="0 0 {width} {height}" role="img" aria-label="{escape(title)}">
<title>{escape(title)}</title>
<defs>
  <linearGradient id="brandBlue" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="{BLUE}"/><stop offset="0.52" stop-color="{MID}"/><stop offset="1" stop-color="{SKY}"/></linearGradient>
  <linearGradient id="softBg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{BG}"/><stop offset="0.72" stop-color="{MIST}"/><stop offset="1" stop-color="#F6F0E1"/></linearGradient>
  <radialGradient id="blueGlow"><stop offset="0" stop-color="{SKY}" stop-opacity=".32"/><stop offset="1" stop-color="{SKY}" stop-opacity="0"/></radialGradient>
  <filter id="softShadow" x="-20%" y="-20%" width="140%" height="150%"><feDropShadow dx="0" dy="16" stdDeviation="22" flood-color="{BLUE}" flood-opacity=".14"/></filter>
  {defs}
</defs>
<style>
  text {{ font-family: {FONT}; }}
</style>
'''


def tx(x, y, content, size=32, fill=INK, weight=500, anchor="end", direction="rtl", extra=""):
    return (f'<text x="{x}" y="{y}" text-anchor="{anchor}" direction="{direction}" '
            f'unicode-bidi="plaintext" font-size="{size}" font-weight="{weight}" fill="{fill}" {extra}>'
            f'{escape(content)}</text>')


def lines(x, y, content, size=72, fill=INK, weight=700, line_height=1.24, anchor="end", extra=""):
    spans = []
    for i, line in enumerate(content):
        dy = "0" if i == 0 else str(round(size * line_height))
        spans.append(f'<tspan x="{x}" dy="{dy}">{escape(line)}</tspan>')
    return (f'<text x="{x}" y="{y}" text-anchor="{anchor}" direction="rtl" unicode-bidi="plaintext" '
            f'font-size="{size}" font-weight="{weight}" fill="{fill}" {extra}>{"".join(spans)}</text>')


def save(path, content):
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(content + "\n</svg>\n", encoding="utf-8")

# 1) Face-led Reel cover — portrait is intentionally a replaceable placeholder.
s = header(1080, 1920, "کاور ریلز چهره‌محور؛ جای عکس مدرس خالی است", '''
  <clipPath id="photoClip"><rect x="74" y="532" width="356" height="720" rx="178"/></clipPath>
''')
s += '''<rect width="1080" height="1920" fill="url(#brandBlue)"/>
<circle cx="842" cy="780" r="490" fill="url(#blueGlow)"/>
<path d="M75 300 C260 180 420 200 525 320" fill="none" stroke="#D8B66A" stroke-width="3" stroke-opacity=".8"/>
<circle cx="528" cy="322" r="9" fill="#D8B66A"/>
<rect x="570" y="298" width="420" height="62" rx="31" fill="#FFFFFF" fill-opacity=".10" stroke="#D8B66A" stroke-opacity=".65"/>
'''
s += tx(950, 339, "رابطه | الگوهای تکرارشونده", 27, "#F7F8FC", 600)
s += '''<rect x="74" y="532" width="356" height="720" rx="178" fill="#F7F8FC" stroke="#D8B66A" stroke-width="4" filter="url(#softShadow)"/>
<g clip-path="url(#photoClip)">
  <rect x="74" y="532" width="356" height="720" fill="#EAF2FC"/>
  <circle cx="252" cy="770" r="104" fill="#438FE0" fill-opacity=".22"/>
  <circle cx="252" cy="704" r="78" fill="#153F78" fill-opacity=".78"/>
  <path d="M112 1030 C128 902 180 850 252 850 C326 850 377 902 392 1030 L392 1260 L112 1260 Z" fill="#2866AC" fill-opacity=".88"/>
  <path d="M136 1100 C184 1050 318 1050 368 1100" fill="none" stroke="#D8B66A" stroke-width="8" stroke-linecap="round"/>
</g>
'''
s += tx(252, 1178, "جایگاه عکس مدرس", 24, BLUE, 700, anchor="middle")
s += lines(964, 536, ["شاید مشکل", "انتخاب آدمِ", "اشتباه نیست؛", "شاید یک الگو", "تکرار می‌شود."], 76, "#FFFFFF", 800, 1.20)
s += tx(964, 1115, "گاهی انتخاب‌هایمان آشناست، حتی اگر به ما آسیب بزند.", 30, "#EAF2FC", 500)
s += '''<path d="M600 1185 H962" stroke="#D8B66A" stroke-width="3" stroke-linecap="round"/>
<circle cx="600" cy="1185" r="7" fill="#D8B66A"/>
'''
s += tx(964, 1265, "فهمیدن الگوها، ساختن رابطه‌های سالم‌تر", 28, "#FFFFFF", 600)
s += '''<rect x="74" y="1460" width="916" height="2" fill="#FFFFFF" fill-opacity=".28"/>
'''
s += tx(964, 1530, "جواد میربلوکی", 28, "#FFFFFF", 700)
s += tx(964, 1580, "بیا کمی عمیق‌تر نگاه کنیم!", 24, "#D8B66A", 600)
save(TEMPLATES / "reel-cover-face.svg", s)

# 2) Concept-led Reel cover — a light editorial treatment for a single idea.
s = header(1080, 1920, "کاور ریلز مفهومی؛ چرا دانستن کافی نیست؟", '''
  <clipPath id="owlCard"><rect x="76" y="1010" width="340" height="506" rx="36"/></clipPath>
''')
s += '''<rect width="1080" height="1920" fill="url(#softBg)"/>
<path d="M0 0 H470 V1920 H0 Z" fill="url(#brandBlue)"/>
<circle cx="540" cy="630" r="350" fill="none" stroke="#D8B66A" stroke-width="3" stroke-opacity=".6"/>
<circle cx="540" cy="630" r="250" fill="none" stroke="#438FE0" stroke-width="20" stroke-opacity=".58"/>
<path d="M412 630 C412 520 498 440 600 440 C710 440 760 523 760 630 C760 728 694 800 588 800" fill="none" stroke="#D8B66A" stroke-width="12" stroke-linecap="round"/>
<circle cx="588" cy="800" r="22" fill="#D8B66A"/>
<rect x="76" y="1010" width="340" height="506" rx="36" fill="#FFFFFF" stroke="#D8B66A" stroke-width="3"/>
<g clip-path="url(#owlCard)"><image href="../assets/owl-curious.png" x="146" y="1024" width="200" height="298" preserveAspectRatio="xMidYMid meet"/></g>
'''
s += tx(940, 322, "شناخت | تمرین | پیگیری", 28, BLUE, 700)
s += '''<rect x="690" y="382" width="250" height="4" rx="2" fill="#D8B66A"/>
'''
s += lines(940, 530, ["چرا دانستن", "همیشه به", "تغییر منجر", "نمی‌شود؟"], 82, INK, 800, 1.2)
s += tx(940, 980, "آگاهی، شروع مسیر است؛ نه تمام آن.", 32, MUTED, 500)
s += tx(940, 1380, "جواد میربلوکی", 29, BLUE, 700)
s += tx(940, 1430, "فهمیدن الگوها، ساختن رابطه‌های سالم‌تر", 24, MUTED, 500)
s += '''<circle cx="950" cy="1660" r="130" fill="#D8B66A" fill-opacity=".18"/>
<circle cx="950" cy="1660" r="75" fill="none" stroke="#D8B66A" stroke-width="3"/>
'''
save(TEMPLATES / "reel-cover-concept.svg", s)

# 3) Repeatable series cover — fixed series label, number, and title zone.
s = header(1080, 1920, "کاور ریلز سریالی؛ خودشناسی در رابطه", '''
  <clipPath id="owlWinkCard"><rect x="736" y="1050" width="260" height="400" rx="32"/></clipPath>
''')
s += '''<rect width="1080" height="1920" fill="#FFFFFF"/>
<rect width="1080" height="1920" fill="url(#softBg)"/>
<path d="M0 0 H1080 V520 C860 620 575 625 0 530 Z" fill="url(#brandBlue)"/>
<circle cx="880" cy="375" r="220" fill="none" stroke="#D8B66A" stroke-width="3" stroke-opacity=".65"/>
<circle cx="880" cy="375" r="155" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-opacity=".24"/>
'''
s += tx(965, 190, "مجموعهٔ خودشناسی در رابطه", 30, "#FFFFFF", 600)
s += '''<rect x="84" y="270" width="168" height="168" rx="84" fill="#D8B66A"/>
'''
s += tx(168, 381, "۰۱", 74, BLUE, 800, anchor="middle")
s += tx(962, 710, "وقتی دیر جواب می‌دهد،", 35, SKY, 700)
s += lines(962, 840, ["ذهن چه داستانی", "می‌سازد؟"], 82, INK, 800, 1.22)
s += '''<path d="M650 1015 H962" stroke="#D8B66A" stroke-width="4" stroke-linecap="round"/>
'''
s += tx(962, 1090, "یک الگو را بشناس؛ پیش از آن‌که", 30, MUTED, 500)
s += tx(962, 1140, "آن را حقیقت قطعی بدانی.", 30, MUTED, 500)
s += '''<rect x="736" y="1050" width="260" height="400" rx="32" fill="#FFFFFF" stroke="#D8B66A" stroke-width="3"/>
<g clip-path="url(#owlWinkCard)"><image href="../assets/owl-wink.png" x="780" y="1056" width="172" height="322" preserveAspectRatio="xMidYMid meet"/></g>
'''
s += tx(962, 1530, "جواد میربلوکی", 29, BLUE, 700)
s += tx(962, 1582, "بیا کمی عمیق‌تر نگاه کنیم!", 24, MUTED, 500)
save(TEMPLATES / "reel-cover-series.svg", s)

# 4) Carousel cover — built from the user's first-week topic, with a clear non-diagnostic note.
s = header(1080, 1350, "کاور کاروسل؛ نشانه‌های احتمالی طرحواره رهاشدگی", '''
  <clipPath id="owlCoverCard"><rect x="748" y="890" width="238" height="350" rx="28"/></clipPath>
''')
s += '''<rect width="1080" height="1350" fill="url(#softBg)"/>
<path d="M0 0 H1080 V720 C785 830 350 825 0 715 Z" fill="url(#brandBlue)"/>
<circle cx="930" cy="270" r="170" fill="none" stroke="#D8B66A" stroke-width="3" stroke-opacity=".75"/>
<circle cx="930" cy="270" r="115" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-opacity=".28"/>
'''
s += tx(968, 128, "خودشناسی در رابطه", 27, "#FFFFFF", 600)
s += lines(968, 260, ["۷ نشانه که ممکن است", "طرحوارهٔ رهاشدگی", "در رابطه فعال شود"], 68, "#FFFFFF", 800, 1.22)
s += tx(968, 544, "آموزشی و تأملی؛ نه ابزار تشخیص", 27, "#EAF2FC", 500)
s += '''<rect x="88" y="624" width="904" height="3" rx="2" fill="#D8B66A" fill-opacity=".85"/>
'''
s += tx(968, 760, "از نشانه تا شناخت؛", 35, BLUE, 700)
s += tx(968, 812, "با مهربانی و بدون برچسب‌زدن.", 29, MUTED, 500)
s += '''<rect x="748" y="890" width="238" height="350" rx="28" fill="#FFFFFF" stroke="#D8B66A" stroke-width="3"/>
<g clip-path="url(#owlCoverCard)"><image href="../assets/owl-curious.png" x="790" y="900" width="156" height="290" preserveAspectRatio="xMidYMid meet"/></g>
<rect x="88" y="936" width="570" height="170" rx="28" fill="#FFFFFF" stroke="#DCE5F0" stroke-width="2"/>
'''
s += tx(610, 1000, "داخل این کاروسل", 26, SKY, 700)
s += tx(610, 1058, "نشانه‌ها را با تجربهٔ خودت مقایسه کن؛", 27, INK, 600)
s += tx(610, 1108, "اما از روی یک نشانه نتیجه‌گیری نکن.", 27, INK, 600)
s += tx(968, 1288, "جواد میربلوکی  ·  ۱/۸", 24, MUTED, 600)
save(TEMPLATES / "carousel-cover.svg", s)

# 5) Reusable educational carousel slide.
s = header(1080, 1350, "قالب اسلاید آموزشی کاروسل", '''
  <filter id="cardShadow" x="-20%" y="-20%" width="140%" height="150%"><feDropShadow dx="0" dy="9" stdDeviation="15" flood-color="#153F78" flood-opacity=".09"/></filter>
''')
s += '''<rect width="1080" height="1350" fill="#F7F8FC"/>
<path d="M0 0 H1080 V220 H0 Z" fill="url(#brandBlue)"/>
<rect x="80" y="72" width="292" height="52" rx="26" fill="#FFFFFF" fill-opacity=".12" stroke="#D8B66A" stroke-opacity=".72"/>
'''
s += tx(345, 108, "روابط | خودشناسی", 25, "#FFFFFF", 600)
s += tx(970, 180, "نشانهٔ ۱  ·  تأخیر در پاسخ", 46, "#FFFFFF", 800)
s += '''<circle cx="126" cy="182" r="34" fill="#D8B66A"/>
'''
s += tx(126, 193, "۰۱", 21, BLUE, 800, anchor="middle")
s += tx(970, 356, "وقتی پاسخ دیر می‌شود…", 35, SKY, 700)
s += lines(970, 462, ["ذهن ممکن است خیلی زود", "به بدترین احتمال برسد."], 56, INK, 800, 1.3)
s += '''<rect x="80" y="650" width="920" height="250" rx="30" fill="#FFFFFF" stroke="#DCE5F0" stroke-width="2" filter="url(#cardShadow)"/>
<rect x="80" y="650" width="12" height="250" rx="6" fill="#D8B66A"/>
'''
s += tx(944, 726, "مکث کوتاه", 27, SKY, 700)
s += tx(944, 792, "واقعیتِ قابل‌مشاهده را از تفسیری که ذهنت ساخته جدا کن.", 32, INK, 600)
s += tx(944, 846, "بعد از خودت بپرس: الان دقیقاً به چه چیزی نیاز دارم؟", 29, MUTED, 500)
s += '''<rect x="80" y="964" width="920" height="128" rx="28" fill="#EAF2FC"/>
'''
s += tx(944, 1014, "یادآوری علمی", 25, BLUE, 700)
s += tx(944, 1066, "این تجربه به‌تنهایی تشخیص یا برچسب روان‌شناختی نیست.", 27, INK, 500)
s += '''<rect x="80" y="1212" width="920" height="3" rx="2" fill="#DCE5F0"/>
<rect x="80" y="1212" width="270" height="3" rx="2" fill="#438FE0"/>
'''
s += tx(970, 1272, "فهمیدن الگوها، ساختن رابطه‌های سالم‌تر", 22, MUTED, 500)
s += tx(110, 1272, "۲/۷", 23, BLUE, 700, anchor="start", direction="ltr")
save(TEMPLATES / "carousel-education-slide.svg", s)

# 6) Practice carousel — short reflective tool, not a promise of treatment.
s = header(1080, 1350, "قالب کاروسل تمرینی؛ واقعیت، برداشت، نیاز", '''
  <filter id="cardShadow" x="-20%" y="-20%" width="140%" height="150%"><feDropShadow dx="0" dy="9" stdDeviation="15" flood-color="#153F78" flood-opacity=".09"/></filter>
''')
s += '''<rect width="1080" height="1350" fill="url(#softBg)"/>
<rect x="0" y="0" width="1080" height="222" fill="url(#brandBlue)"/>
<rect x="80" y="64" width="208" height="50" rx="25" fill="#D8B66A"/>
'''
s += tx(184, 98, "تمرین کوتاه", 25, BLUE, 700, anchor="middle")
s += tx(970, 178, "پیش از واکنش، سه چیز را جدا کن", 43, "#FFFFFF", 800)
s += tx(970, 330, "برای یک موقعیت تازه یا تکراری، این سه خط را کامل کن:", 29, MUTED, 500)
items = [
    ("۰۱", "واقعیت", "چه چیزی را می‌دانم، نه حدس می‌زنم؟", BLUE),
    ("۰۲", "برداشت", "ذهنم چه معنایی به آن داده است؟", SKY),
    ("۰۳", "نیاز", "الان به چه چیزی نیاز دارم یا چه چیزی می‌خواهم بپرسم؟", GOLD),
]
y = 420
for num, title, body, color in items:
    s += f'<rect x="80" y="{y}" width="920" height="190" rx="28" fill="#FFFFFF" stroke="#DCE5F0" stroke-width="2" filter="url(#cardShadow)"/>'
    s += f'<circle cx="900" cy="{y+67}" r="36" fill="{color}" fill-opacity=".17" stroke="{color}" stroke-width="2"/>'
    s += tx(900, y+76, num, 22, BLUE, 700, anchor="middle")
    s += tx(824, y+73, title, 31, BLUE, 700)
    s += tx(934, y+136, body, 27, INK, 500)
    y += 218
s += tx(970, 1126, "هدف، فهمیدن تجربه است؛ نه سرزنش خودت.", 27, MUTED, 600)
s += '''<rect x="80" y="1190" width="920" height="3" rx="2" fill="#DCE5F0"/>
<rect x="80" y="1190" width="460" height="3" rx="2" fill="#D8B66A"/>
'''
s += tx(970, 1260, "جواد میربلوکی  ·  تمرین ۱", 22, MUTED, 500)
save(TEMPLATES / "carousel-practice.svg", s)

# 7) Story Q&A — a safe engagement prompt with an explicit placeholder for IG's poll sticker.
s = header(1080, 1920, "قالب استوری پرسش و نظرسنجی", '''
  <clipPath id="storyOwl"><rect x="690" y="1230" width="300" height="440" rx="36"/></clipPath>
''')
s += '''<rect width="1080" height="1920" fill="url(#brandBlue)"/>
<circle cx="895" cy="410" r="330" fill="url(#blueGlow)"/>
<circle cx="160" cy="1320" r="280" fill="none" stroke="#D8B66A" stroke-width="3" stroke-opacity=".55"/>
<rect x="72" y="242" width="410" height="58" rx="29" fill="#FFFFFF" fill-opacity=".12" stroke="#D8B66A" stroke-opacity=".7"/>
'''
s += tx(442, 280, "گفت‌وگوی امن | رابطه", 25, "#FFFFFF", 600)
s += lines(958, 495, ["وقتی در رابطه", "فاصله حس می‌کنی،", "ذهنت چه می‌گوید؟"], 67, "#FFFFFF", 800, 1.26)
s += tx(958, 780, "یک گزینه را انتخاب کن؛ لازم نیست جزئیات خصوصی بنویسی.", 27, "#EAF2FC", 500)
for i, (label, y) in enumerate([("دیگر دوستم ندارد", 910), ("شاید به زمان نیاز دارد", 1050), ("هنوز مطمئن نیستم", 1190)]):
    s += f'<rect x="82" y="{y}" width="916" height="104" rx="30" fill="#FFFFFF" fill-opacity=".96" stroke="#D8B66A" stroke-width="2"/>'
    s += f'<circle cx="930" cy="{y+52}" r="19" fill="none" stroke="#438FE0" stroke-width="4"/>'
    s += tx(880, y+62, label, 30, BLUE, 600)
s += '''<rect x="690" y="1370" width="300" height="300" rx="36" fill="#FFFFFF" stroke="#D8B66A" stroke-width="3"/>
<g clip-path="url(#storyOwl)"><image href="../assets/owl-wink.png" x="764" y="1350" width="152" height="284" preserveAspectRatio="xMidYMid meet"/></g>
'''
s += tx(958, 1768, "جواد میربلوکی", 28, "#FFFFFF", 700)
s += tx(958, 1816, "فهمیدن الگوها، ساختن رابطه‌های سالم‌تر", 22, "#EAF2FC", 500)
save(TEMPLATES / "story-poll.svg", s)

# 8) Service introduction — an informative, non-promissory way to introduce couples therapy.
s = header(1080, 1350, "قالب معرفی خدمت زوج‌درمانی", '''
  <filter id="cardShadow" x="-20%" y="-20%" width="140%" height="150%"><feDropShadow dx="0" dy="10" stdDeviation="17" flood-color="#153F78" flood-opacity=".10"/></filter>
''')
s += '''<rect width="1080" height="1350" fill="#F7F8FC"/>
<rect width="1080" height="500" fill="url(#brandBlue)"/>
<circle cx="930" cy="150" r="170" fill="none" stroke="#D8B66A" stroke-width="3" stroke-opacity=".65"/>
<rect x="80" y="70" width="278" height="52" rx="26" fill="#FFFFFF" fill-opacity=".12" stroke="#D8B66A" stroke-opacity=".75"/>
'''
s += tx(330, 104, "آشنایی با خدمات", 24, "#FFFFFF", 600)
s += lines(970, 230, ["زوج‌درمانی؛", "جایی برای دیدن", "الگوهای گفت‌وگو"], 68, "#FFFFFF", 800, 1.2)
s += tx(970, 430, "و بررسی راه‌های امن‌تر برای شنیدن یکدیگر.", 27, "#EAF2FC", 500)
steps = [
    ("شناخت", "چه چیزی در تعارض‌ها تکرار می‌شود؟"),
    ("تمرین", "چه مهارتی می‌تواند گفت‌وگو را روشن‌تر کند؟"),
    ("پیگیری", "چه تغییری در تجربهٔ روزمره دیده می‌شود؟"),
]
y = 590
for i, (title, body) in enumerate(steps, start=1):
    s += f'<rect x="80" y="{y}" width="920" height="132" rx="26" fill="#FFFFFF" stroke="#DCE5F0" stroke-width="2" filter="url(#cardShadow)"/>'
    s += f'<circle cx="924" cy="{y+66}" r="34" fill="#D8B66A" fill-opacity=".24" stroke="#D8B66A" stroke-width="2"/>'
    s += tx(924, y+74, f"۰{i}", 21, BLUE, 700, anchor="middle")
    s += tx(852, y+58, title, 28, BLUE, 700)
    s += tx(852, y+98, body, 25, MUTED, 500)
    y += 150
s += '''<rect x="80" y="1060" width="920" height="106" rx="28" fill="#EAF2FC"/>
'''
s += tx(950, 1117, "برای آشنایی با روند جلسه و رزرو، به لینک بیو بروید.", 28, BLUE, 700)
s += tx(970, 1230, "هر رابطه نیازها و مسیر متفاوتی دارد؛ نتیجهٔ درمان تضمین‌شده نیست.", 22, MUTED, 500)
s += tx(970, 1292, "جواد میربلوکی", 22, MUTED, 700)
save(TEMPLATES / "service-couples.svg", s)

# 9) Profile avatar mockup based on the provided owl asset.
s = header(1080, 1080, "نمونهٔ عکس پروفایل با جغد برند", '''
  <clipPath id="avatarClip"><circle cx="540" cy="540" r="480"/></clipPath>
''')
s += '''<rect width="1080" height="1080" fill="#F7F8FC"/>
<circle cx="540" cy="540" r="510" fill="url(#brandBlue)"/>
<circle cx="540" cy="540" r="486" fill="#D8B66A"/>
<circle cx="540" cy="540" r="474" fill="#FFFFFF"/>
<g clip-path="url(#avatarClip)">
  <rect x="60" y="60" width="960" height="960" fill="#EAF2FC"/>
  <image href="../assets/avatar-profile.png" x="60" y="60" width="960" height="960" preserveAspectRatio="xMidYMid slice"/>
</g>
'''
s += tx(540, 1032, "نمونهٔ اجرا · قابل‌تطبیق با لوگوی نهایی", 23, MUTED, 600, anchor="middle")
save(TEMPLATES / "profile-avatar.svg", s)

# 10) A profile storefront preview — content is a mock, not an Instagram screenshot.
s = header(1080, 1920, "ماکاپ ویترین پروفایل اینستاگرام", '''
  <clipPath id="profileAvatarClip"><circle cx="168" cy="178" r="120"/></clipPath>
''')
s += '''<rect width="1080" height="1920" fill="#F7F8FC"/>
<rect x="30" y="30" width="1020" height="1860" rx="48" fill="#FFFFFF" stroke="#DCE5F0" stroke-width="3" filter="url(#softShadow)"/>
<rect x="30" y="30" width="1020" height="100" rx="48" fill="#FFFFFF"/>
'''
s += tx(968, 96, "پروفایل", 26, INK, 700)
s += tx(102, 96, "•••", 26, MUTED, 700, anchor="start", direction="ltr")
s += '''<circle cx="168" cy="178" r="124" fill="#D8B66A"/>
<circle cx="168" cy="178" r="117" fill="#FFFFFF"/>
<g clip-path="url(#profileAvatarClip)"><image href="../assets/avatar-profile.png" x="48" y="58" width="240" height="240" preserveAspectRatio="xMidYMid slice"/></g>
'''
s += tx(938, 177, "جواد میربلوکی", 36, INK, 800)
s += tx(938, 226, "روان‌شناسی روابط", 25, MUTED, 500)
s += tx(938, 286, "پست", 22, MUTED, 500)
s += tx(790, 286, "دنبال‌کننده", 22, MUTED, 500)
s += tx(628, 286, "دنبال‌شونده", 22, MUTED, 500)
s += tx(938, 325, "—", 25, INK, 700)
s += tx(790, 325, "—", 25, INK, 700)
s += tx(628, 325, "—", 25, INK, 700)
s += tx(966, 395, "فهمیدن الگوها، ساختن رابطه‌های سالم‌تر", 26, INK, 600)
s += tx(966, 438, "زوج‌درمانی • رابطه • خودشناسی", 24, MUTED, 500)
s += '''<rect x="660" y="476" width="306" height="58" rx="29" fill="url(#brandBlue)"/>
'''
s += tx(813, 514, "آشنایی و رزرو · لینک بیو", 22, "#FFFFFF", 700, anchor="middle")
# Highlight bubbles
highlights = [("درباره", 142), ("شروع", 337), ("رابطه", 532), ("اعتماد", 727), ("جوما", 922)]
for label, x in highlights:
    s += f'<circle cx="{x}" cy="656" r="58" fill="url(#brandBlue)"/><circle cx="{x}" cy="656" r="49" fill="none" stroke="#D8B66A" stroke-width="3"/>'
    s += tx(x, 754, label, 20, MUTED, 500, anchor="middle")
# Three pinned cards and a supporting second row.
profiles = [
    ("معرفی", "نگاه من به رابطه", "url(#brandBlue)"),
    ("الگوها", "چرا تکرار می‌شوند؟", "#EAF2FC"),
    ("مسیر", "ارزیابی · تمرین · پیگیری", "#F6F0E1"),
]
for idx, (tag, title, fill) in enumerate(profiles):
    x = 72 + idx * 320
    s += f'<rect x="{x}" y="824" width="296" height="330" rx="24" fill="{fill}" stroke="#DCE5F0" stroke-width="2"/>'
    s += f'<rect x="{x+18}" y="{842}" width="120" height="38" rx="19" fill="#FFFFFF" fill-opacity=".86"/>'
    s += tx(x+312, 869, tag, 18, BLUE, 700)
    s += tx(x+270, 1034, title, 24, "#FFFFFF" if idx == 0 else BLUE, 700)
    s += tx(x+270, 1090, "پست سنجاق‌شده", 17, "#FFFFFF" if idx == 0 else MUTED, 500)
# Lower grid preview cards
for row in range(2):
    for col in range(3):
        x = 72 + col * 320
        y = 1180 + row * 300
        colors = ["#EAF2FC", "url(#brandBlue)", "#F6F0E1"]
        fill = colors[(row + col) % len(colors)]
        s += f'<rect x="{x}" y="{y}" width="296" height="270" rx="24" fill="{fill}" stroke="#DCE5F0" stroke-width="2"/>'
        s += f'<circle cx="{x+148}" cy="{y+102}" r="50" fill="none" stroke="#D8B66A" stroke-width="3"/>'
        s += tx(x+270, y+198, ["آموزش", "تمرین", "پرسش"][col], 20, "#FFFFFF" if fill == "url(#brandBlue)" else BLUE, 700)
s += tx(966, 1810, "ویترین پیشنهادی؛ عکس/متن/تعدادها نمونه‌اند و جایگزین می‌شوند.", 21, MUTED, 500)
save(TEMPLATES / "profile-storefront.svg", s)

# Highlight circles — simple, consistent, no text inside the cover artwork.
icons = {
    "about": ("درباره من", '''<circle cx="540" cy="390" r="112"/><path d="M300 790 C330 630 430 575 540 575 C650 575 750 630 780 790"/>'''),
    "start-here": ("شروع از اینجا", '''<circle cx="540" cy="540" r="235"/><path d="M540 330 L680 540 L540 750 L400 540 Z"/><circle cx="540" cy="540" r="34" fill="#D8B66A" stroke="none"/>'''),
    "relationships": ("روابط", '''<circle cx="445" cy="540" r="170"/><circle cx="635" cy="540" r="170"/>'''),
    "trust": ("اعتماد و ترمیم", '''<path d="M540 300 L760 390 V550 C760 690 665 790 540 850 C415 790 320 690 320 550 V390 Z"/><path d="M540 430 L570 490 L640 500 L590 550 L602 620 L540 586 L478 620 L490 550 L440 500 L510 490 Z"/>'''),
    "schema": ("طرحواره و خودشناسی", '''<path d="M370 350 H710 V450 H470 V540 H650 V640 H470 V730 H710 V810 H370 V650 H550 V600 H370 V500 H620 V430 H370 Z"/><circle cx="540" cy="560" r="20" fill="#D8B66A" stroke="none"/>'''),
    "tests": ("بانک تست", '''<rect x="370" y="300" width="340" height="500" rx="40"/><path d="M465 300 V250 H615 V300"/><path d="M435 450 L475 490 L545 410"/><path d="M580 450 H655"/><path d="M435 620 L475 660 L545 580"/><path d="M580 620 H655"/>'''),
    "joma": ("جوما", '''<rect x="350" y="350" width="380" height="390" rx="38"/><path d="M350 460 H730 M445 300 V390 M635 300 V390"/><path d="M440 600 L510 670 L650 525"/>'''),
    "questions": ("پرسش‌ها", '''<path d="M300 360 Q300 320 350 320 H730 Q780 320 780 370 V650 Q780 700 730 700 H540 L420 800 V700 H350 Q300 700 300 650 Z"/><path d="M485 470 C485 415 535 390 580 410 C650 442 610 505 560 530 C535 542 530 560 530 580"/><circle cx="532" cy="635" r="13" fill="#D8B66A" stroke="none"/>'''),
}
for slug, (label, icon) in icons.items():
    s = header(1080, 1080, f"کاور هایلایت: {label}")
    s += '''<rect width="1080" height="1080" fill="#F7F8FC"/>
<circle cx="540" cy="540" r="520" fill="url(#brandBlue)"/>
<circle cx="540" cy="540" r="470" fill="none" stroke="#D8B66A" stroke-width="8" stroke-opacity=".95"/>
<circle cx="540" cy="540" r="410" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-opacity=".2"/>
'''
    s += f'<g fill="none" stroke="#EAD69D" stroke-width="30" stroke-linecap="round" stroke-linejoin="round">{icon}</g>'
    save(TEMPLATES / "highlights" / f"{slug}.svg", s)

print(f"Wrote templates to {TEMPLATES}")
