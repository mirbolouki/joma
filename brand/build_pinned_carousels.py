from pathlib import Path
from xml.sax.saxutils import escape

ROOT = Path(__file__).resolve().parent
OUT = ROOT / "templates"
OUT.mkdir(parents=True, exist_ok=True)
BLUE, MID, SKY, GOLD = "#153F78", "#2866AC", "#438FE0", "#D8B66A"
BG, INK, MUTED, MIST, LINE = "#F7F8FC", "#183153", "#60718A", "#EAF2FC", "#DCE5F0"
FONT = "Vazirmatn, Vazir, Tahoma, Arial, sans-serif"


def start_svg(title):
    return f'''<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="1080" height="1350" viewBox="0 0 1080 1350" role="img" aria-label="{escape(title)}">
<title>{escape(title)}</title>
<defs>
 <linearGradient id="brandBlue" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="{BLUE}"/><stop offset=".52" stop-color="{MID}"/><stop offset="1" stop-color="{SKY}"/></linearGradient>
 <linearGradient id="softBg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{BG}"/><stop offset=".78" stop-color="{MIST}"/><stop offset="1" stop-color="#F6F0E1"/></linearGradient>
 <radialGradient id="glow"><stop offset="0" stop-color="{SKY}" stop-opacity=".26"/><stop offset="1" stop-color="{SKY}" stop-opacity="0"/></radialGradient>
 <filter id="shadow" x="-20%" y="-20%" width="140%" height="150%"><feDropShadow dx="0" dy="10" stdDeviation="16" flood-color="{BLUE}" flood-opacity=".10"/></filter>
 <marker id="arrow" markerWidth="10" markerHeight="10" refX="7" refY="5" orient="auto"><path d="M0 0 L10 5 L0 10 Z" fill="{GOLD}"/></marker>
 <clipPath id="owlClip"><rect x="78" y="648" width="276" height="400" rx="30"/></clipPath>
</defs>
<style>text {{ font-family:{FONT}; }}</style>
'''


def tx(x, y, value, size=28, fill=INK, weight=500, anchor="end", direction="rtl"):
    return (f'<text x="{x}" y="{y}" text-anchor="{anchor}" direction="{direction}" unicode-bidi="plaintext" '
            f'font-size="{size}" font-weight="{weight}" fill="{fill}">{escape(value)}</text>')


def multi(x, y, rows, size=50, fill=INK, weight=800, line=1.15, anchor="end"):
    spans=[]
    for i,row in enumerate(rows):
        dy="0" if i == 0 else str(round(size*line))
        spans.append(f'<tspan x="{x}" dy="{dy}">{escape(row)}</tspan>')
    return (f'<text x="{x}" y="{y}" text-anchor="{anchor}" direction="rtl" unicode-bidi="plaintext" '
            f'font-size="{size}" font-weight="{weight}" fill="{fill}">{"".join(spans)}</text>')


def base(deck, idx, total, title, subtitle, page_title):
    global _current_svg
    _current_svg = start_svg(page_title)
    bg = "#FFFFFF" if idx % 2 == 0 else "url(#softBg)"
    _current_svg += f'<rect width="1080" height="1350" fill="{bg}"/>'
    _current_svg += '''<path d="M0 0 H1080 V188 C780 244 340 230 0 188 Z" fill="url(#brandBlue)"/>
<circle cx="935" cy="90" r="112" fill="none" stroke="#D8B66A" stroke-width="2" stroke-opacity=".52"/>
<circle cx="935" cy="90" r="72" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-opacity=".2"/>
'''
    _current_svg += tx(948, 79, deck, 23, "#FFFFFF", 600)
    _current_svg += '<circle cx="128" cy="82" r="34" fill="#D8B66A"/>'
    _current_svg += tx(128, 90, f"{idx:02d}", 19, BLUE, 800, anchor="middle", direction="ltr")
    rows = title if isinstance(title, list) else [title]
    _current_svg += multi(970, 310, rows, 50, BLUE, 800, 1.12)
    _current_svg += tx(970, 430 if len(rows) == 1 else 456, subtitle, 25, MUTED, 500)
    _current_svg += '''<circle cx="970" cy="482" r="6" fill="#D8B66A"/>
<path d="M740 482 H950" stroke="#D8B66A" stroke-width="2" stroke-linecap="round"/>
'''
    return _current_svg


def card(x, y, w, h, number, title, body, accent=SKY, body_size=24):
    out = f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="26" fill="#FFFFFF" stroke="{LINE}" stroke-width="2" filter="url(#shadow)"/>'
    out += f'<rect x="{x+w-10}" y="{y+22}" width="6" height="{h-44}" rx="3" fill="{accent}"/>'
    if number:
        out += f'<circle cx="{x+40}" cy="{y+42}" r="21" fill="{accent}" fill-opacity=".18" stroke="{accent}" stroke-width="1.5"/>'
        out += tx(x+40, y+49, number, 17, BLUE, 700, anchor="middle", direction="ltr")
    out += tx(x+w-32, y+56, title, 27, BLUE, 700)
    for i,line in enumerate(body):
        out += tx(x+w-32, y+105+i*34, line, body_size, INK if i == 0 else MUTED, 500)
    return out


def note_box(text, y=1080, fill=MIST, color=BLUE):
    out = f'<rect x="80" y="{y}" width="920" height="86" rx="24" fill="{fill}" stroke="{LINE}" stroke-width="1.5"/>'
    out += tx(958, y+53, text, 23, color, 600)
    return out


def footer(idx, total, footer_text="فهمیدن الگوها، ساختن رابطه‌های سالم‌تر"):
    out = '<rect x="80" y="1210" width="920" height="3" rx="2" fill="#DCE5F0"/>'
    out += f'<rect x="80" y="1210" width="{round(920*idx/total)}" height="3" rx="2" fill="#438FE0"/>'
    out += tx(970, 1280, footer_text, 20, MUTED, 500)
    out += tx(110, 1280, f"{idx:02d}/{total:02d}", 20, BLUE, 700, anchor="start", direction="ltr")
    return out


def save(slug, idx, svg):
    path = OUT / f"{slug}-{idx:02d}.svg"
    path.write_text(svg + "\n</svg>\n", encoding="utf-8")
    return path


def add_grid_slide(slug, idx, total, deck, title, subtitle, cards, note, page_title):
    out = base(deck, idx, total, title, subtitle, page_title)
    positions=[(80,520),(555,520),(80,790),(555,790)]
    for (x,y), item in zip(positions,cards):
        out += card(x,y,445,230,item[0],item[1],item[2],item[3] if len(item)>3 else SKY,22)
    out += note_box(note, 1060)
    out += footer(idx,total)
    return save(slug,idx,out)


def add_stack_slide(slug, idx, total, deck, title, subtitle, cards, note, page_title):
    out=base(deck,idx,total,title,subtitle,page_title)
    y=520
    for item in cards:
        out += card(80,y,920,160,item[0],item[1],item[2],item[3] if len(item)>3 else SKY,23)
        y+=182
    out += note_box(note,1080)
    out += footer(idx,total)
    return save(slug,idx,out)


def add_flow_slide(slug, idx, total, deck, title, subtitle, nodes, note, page_title):
    out=base(deck,idx,total,title,subtitle,page_title)
    centers=[900,650,400,160]
    y=720
    out += '<path d="M824 720 H730 M574 720 H480 M324 720 H240" fill="none" stroke="#D8B66A" stroke-width="5" marker-end="url(#arrow)"/>'
    for i,(heading,body) in enumerate(nodes):
        cx=centers[i]
        out += f'<circle cx="{cx}" cy="{y}" r="74" fill="#FFFFFF" stroke="{[BLUE,SKY,GOLD,MID][i]}" stroke-width="4" filter="url(#shadow)"/>'
        out += f'<circle cx="{cx}" cy="{y}" r="57" fill="{[BLUE,SKY,GOLD,MID][i]}" fill-opacity=".10"/>'
        out += tx(cx,y+10,str(i+1),27,BLUE,800,anchor="middle",direction="ltr")
        out += tx(cx,y+120,heading,25,BLUE,700,anchor="middle")
        out += tx(cx,y+161,body,19,MUTED,500,anchor="middle")
    out += note_box(note,1000)
    out += footer(idx,total)
    return save(slug,idx,out)


def add_quote_slide(slug, idx, total, deck, title, subtitle, quote, supports, note, page_title):
    out=base(deck,idx,total,title,subtitle,page_title)
    out += '<rect x="80" y="535" width="920" height="290" rx="34" fill="url(#brandBlue)" filter="url(#shadow)"/>'
    out += '<path d="M130 590 H255" stroke="#D8B66A" stroke-width="5" stroke-linecap="round"/>'
    out += multi(940,640,quote,38,"#FFFFFF",700,1.26)
    y=905
    for i,line in enumerate(supports):
        out += f'<circle cx="940" cy="{y-7}" r="7" fill="#D8B66A"/>'
        out += tx(916,y,line,23,INK,500)
        y+=44
    out += note_box(note,1090)
    out += footer(idx,total)
    return save(slug,idx,out)


def add_triad_slide(slug, idx, total, deck, title, subtitle, cards, note, page_title):
    out=base(deck,idx,total,title,subtitle,page_title)
    positions=[(80,580),(390,580),(700,580)]
    for (x,y),item in zip(positions,cards):
        out += card(x,y,300,310,item[0],item[1],item[2],item[3] if len(item)>3 else SKY,22)
    out += note_box(note,1005)
    out += footer(idx,total)
    return save(slug,idx,out)


def add_cta_slide(slug, idx, total, deck, title, subtitle, bullets, note, page_title, owl=False):
    out=base(deck,idx,total,title,subtitle,page_title)
    if owl:
        out += '<rect x="78" y="648" width="276" height="400" rx="30" fill="#FFFFFF" stroke="#D8B66A" stroke-width="2"/>'
        out += '<g clip-path="url(#owlClip)"><image href="../assets/owl-curious.png" x="120" y="650" width="192" height="285" preserveAspectRatio="xMidYMid meet"/></g>'
        out += tx(216,1002,"بیا کمی عمیق‌تر نگاه کنیم!",19,BLUE,700,anchor="middle")
        bx=410; bw=590
    else:
        bx=80; bw=920
    y=570
    for i,(heading,body) in enumerate(bullets,1):
        out += f'<rect x="{bx}" y="{y}" width="{bw}" height="126" rx="25" fill="#FFFFFF" stroke="{LINE}" stroke-width="2" filter="url(#shadow)"/>'
        out += f'<circle cx="{bx+bw-54}" cy="{y+48}" r="24" fill="#D8B66A" fill-opacity=".28"/>'
        out += tx(bx+bw-54,y+55,f"۰{i}",17,BLUE,700,anchor="middle")
        out += tx(bx+bw-94,y+52,heading,24,BLUE,700)
        out += tx(bx+bw-94,y+91,body,20,MUTED,500)
        y+=150
    out += note_box(note,1082)
    out += footer(idx,total)
    return save(slug,idx,out)

# POST 1 — INTRO (cover is pinned-01-intro.svg; these are slides 2–6 of 6)
slug="pinned-01-intro"
add_grid_slide(slug,2,6,"معرفی نگاه برند","این صفحه دربارهٔ چیست؟","چهار محور اصلی؛ یک نگاه مشترک: شناخت، بدون برچسب‌زدن.",[
    ("۰۱","رابطه‌ها",["عاطفی و بین‌فردی؛ از انتخاب", "تا فهم بهتر تجربهٔ خود."],BLUE),
    ("۰۲","زوج‌ها",["تعارض، گفت‌وگو، فاصله و", "مرزهای رابطه."],SKY),
    ("۰۳","اعتماد",["خیانت، اعتماد و تصمیم‌گیری", "بدون قضاوت شتاب‌زده."],GOLD),
    ("۰۴","خودشناسی",["طرحواره‌ها و الگوها؛ نه", "تشخیص از روی یک پست."],MID),
],"این موضوع‌ها آموزشی‌اند؛ تجربه و مسیر هر فرد متفاوت است.","پست سنجاق‌شدهٔ اول · محورهای صفحه")
add_flow_slide(slug,3,6,"معرفی نگاه برند","به‌جای برچسب، چرخه را ببین","در یک موقعیت چند بخش می‌توانند روی هم اثر بگذارند.",[
    ("موقعیت","چه رخ داد؟"),("برداشت","چه معنایی دادم؟"),("احساس","چه برانگیخته شد؟"),("رفتار","چه انتخاب کردم؟")
],"این مدل برای مشاهده است؛ به‌تنهایی تشخیص یا داوری دربارهٔ فرد نیست.","پست سنجاق‌شدهٔ اول · از برچسب تا مشاهده")
add_stack_slide(slug,4,6,"معرفی نگاه برند","مسیر محتوا: از شناخت تا تمرین","هدف، وعدهٔ نتیجهٔ قطعی نیست؛ ساختن یک مسیر روشن‌تر است.",[
    ("۰۱","شناخت",["ببینیم چه چیزی در موقعیت‌های شبیه تکرار می‌شود."],BLUE),
    ("۰۲","تمرین",["یک رفتار کوچک و متناسب با هدف را امتحان کنیم."],SKY),
    ("۰۳","پیگیری",["تجربه را مرور کنیم و قدم بعدی را انتخاب کنیم."],GOLD),
],"آگاهی می‌تواند شروع باشد؛ تغییر برای همه یک شکل و زمان ندارد.","پست سنجاق‌شدهٔ اول · مسیر برند")
add_triad_slide(slug,5,6,"معرفی نگاه برند","یک پست چه کاری نمی‌کند؟","مرزهای محتوا را روشن نگه می‌داریم.",[
    ("۰۱","تشخیص نمی‌دهد",["یک نشانه یا آزمون", "تشخیص قطعی نیست."],BLUE),
    ("۰۲","نسخه نمی‌دهد",["یک راهکار واحد", "برای همه مناسب نیست."],SKY),
    ("۰۳","جای درمان نیست",["محتوای عمومی", "جای ارزیابی فردی نیست."],GOLD),
],"کاربرد محتوا: ساختن پرسش بهتر و افزایش آگاهی عمومی.","پست سنجاق‌شدهٔ اول · مرزهای محتوا")
add_cta_slide(slug,6,6,"معرفی نگاه برند","اگر تازه رسیدی، از اینجا شروع کن","سه مسیر ساده برای آشنایی با صفحه.",[
    ("هایلایت «شروع از اینجا»","موضوع‌های صفحه را مرور کن."),
    ("کاروسل‌ها را ذخیره کن","نکته‌ها و تمرین‌ها را بعداً مرور کن."),
    ("لینک بیو","جزئیات خدمات و مسیر رزرو را ببین.")
],"موضوع خصوصی یا جزئیات درمانی را در کامنت و استوری عمومی ننویس.","پست سنجاق‌شدهٔ اول · دعوت به شروع",owl=True)

# POST 2 — RELATIONSHIP PATTERNS (cover is pinned-02-patterns.svg; slides 2–7 of 7)
slug="pinned-02-patterns"
add_quote_slide(slug,2,7,"الگوهای رابطه","الگو یعنی چه؟","یک توصیف برای مشاهده؛ نه یک برچسب برای هویت.",[
    "در موقعیت‌های شبیه،",
    "برداشت و واکنش آشنایی",
    "ممکن است تکرار شود."
],[
    "چرخه را می‌شود مشاهده کرد؛ لازم نیست فوراً برای خودت تشخیص بسازی.",
    "تکرار تجربه به‌تنهایی اختلال یا طرحوارهٔ مشخصی را ثابت نمی‌کند."
],"این تعریف، شروعِ مشاهده است؛ زمینه و تفاوت‌های فردی مهم‌اند.","پست سنجاق‌شدهٔ دوم · تعریف الگو")
add_stack_slide(slug,3,7,"الگوهای رابطه","مثال: دیر جواب دادن","واقعیت را از برداشتی که به آن اضافه می‌کنیم جدا کنیم.",[
    ("۰۱","واقعیت",["هنوز پاسخی نیامده."],BLUE),
    ("۰۲","برداشت احتمالی",["شاید دیگر علاقه‌ای ندارد."],SKY),
    ("۰۳","واکنش احتمالی",["پیام‌های پی‌درپی یا سکوت."],GOLD),
],"این فقط یک مثال است؛ معنای رفتار را باید در زمینهٔ رابطه دید.","پست سنجاق‌شدهٔ دوم · مثال")
add_grid_slide(slug,4,7,"الگوهای رابطه","تکرار، معمولاً یک علت واحد ندارد","چند عامل ممکن است هم‌زمان نقش داشته باشند.",[
    ("۰۱","تجربه‌ها",["آموخته‌ها و تجربه‌های", "گذشته، در کنار امروز."],BLUE),
    ("۰۲","انتظارها",["باورها و معنایی که از", "رفتارها می‌سازیم."],SKY),
    ("۰۳","شرایط فعلی",["بافت رابطه، گفت‌وگو و", "اتفاق‌های روزمره."],GOLD),
    ("۰۴","آرامش کوتاه‌مدت",["بعضی واکنش‌ها موقتاً", "اضطراب را کم می‌کنند."],MID),
],"از روی یک ریل یا یک نشانه نمی‌شود علت یک رابطه را تعیین کرد.","پست سنجاق‌شدهٔ دوم · عوامل احتمالی")
add_triad_slide(slug,5,7,"الگوهای رابطه","سه پرسش برای مکث","یک تمرین مشاهده‌ای؛ نه آزمون تشخیصی.",[
    ("۰۱","واقعیت",["چه چیزی را واقعاً", "می‌دانم؟"],BLUE),
    ("۰۲","برداشت",["چه معنایی به آن", "داده‌ام؟"],SKY),
    ("۰۳","نیاز",["الان چه چیزی لازم", "دارم یا می‌خواهم؟"],GOLD),
],"پاسخ درست و غلط ندارد؛ هدف، روشن‌تر دیدن تجربه است.","پست سنجاق‌شدهٔ دوم · تمرین")
add_stack_slide(slug,6,7,"الگوهای رابطه","قبل از واکنش، یک قدم کوچک‌تر","اگر موقعیت امن است، این گزینه‌ها را بررسی کن.",[
    ("۰۱","مکث کوتاه",["واقعیت را دوباره بخوان؛ لازم نیست فوراً نتیجه بگیری."],BLUE),
    ("۰۲","پرسش روشن",["به‌جای حدس‌زدن، دربارهٔ چیزی که نمی‌دانی سؤال کن."],SKY),
    ("۰۳","بیان نیاز یا مرز",["با جمله‌ای ساده بگو چه چیزی برایت مهم است."],GOLD),
],"این‌ها پیشنهادهای عمومی‌اند؛ برای همهٔ موقعیت‌ها مناسب نیستند.","پست سنجاق‌شدهٔ دوم · قدم کوچک")
add_quote_slide(slug,7,7,"الگوهای رابطه","با خودت برچسب نساز","مهم است مشاهده را با تشخیص اشتباه نگیریم.",[
    "یک رفتار یا تجربه،",
    "به‌تنهایی اختلال یا",
    "طرحوارهٔ مشخصی را",
    "ثابت نمی‌کند."
],[
    "اگر رابطه برایت دشوار یا آسیب‌زاست، مسیر کمک حرفه‌ای را بررسی کن.",
    "اطلاعات حساس را در فضای عمومی منتشر نکن."
],"این پست را ذخیره کن؛ موقعیت، برداشت و واکنش را جدا ببین.","پست سنجاق‌شدهٔ دوم · مرز تشخیصی")

# POST 3 — ASSESSMENT, PRACTICE, FOLLOW-UP (cover is pinned-03-path.svg; slides 2–7 of 7)
slug="pinned-03-path"
add_quote_slide(slug,2,7,"ارزیابی · تمرین · پیگیری","ارزیابی برای چه چیزی است؟","برای روشن‌تر کردن پرسش؛ نه گرفتن یک حکم قطعی.",[
    "آزمون می‌تواند",
    "یکی از منابع اطلاعات باشد؛",
    "نه پاسخ کامل."
],[
    "نتیجه را باید در کنار گفت‌وگو و شرایط فرد دید.",
    "یک نمره به‌تنهایی تشخیص قطعی نیست."
],"بانک تست، جای ارزیابی حرفه‌ای یا گفت‌وگو با متخصص را نمی‌گیرد.","پست سنجاق‌شدهٔ سوم · ارزیابی")
add_triad_slide(slug,3,7,"ارزیابی · تمرین · پیگیری","نتیجه در زمینه معنا پیدا می‌کند","یک نمره، تصویر کامل یک فرد نیست.",[
    ("۰۱","آزمون",["یک منبع اطلاعات", "در کنار منابع دیگر."],BLUE),
    ("۰۲","گفت‌وگو",["پرسش‌ها و هدف‌های", "فرد روشن می‌شوند."],SKY),
    ("۰۳","زمینه",["تجربه و شرایط فعلی", "هم در نظر گرفته می‌شود."],GOLD),
],"تفسیر را از فرد، هدف و شرایطش جدا نکنیم.","پست سنجاق‌شدهٔ سوم · زمینهٔ ارزیابی")
add_stack_slide(slug,4,7,"ارزیابی · تمرین · پیگیری","تمرین یعنی چه؟","یک قدم کوچک، مشخص و قابل‌بررسی؛ متناسب با هدف.",[
    ("۰۱","هدف را روشن کن",["این تمرین قرار است به کدام مهارت یا پرسش کمک کند؟"],BLUE),
    ("۰۲","رفتار کوچک انتخاب کن",["چه کاری را، در چه موقعیتی، می‌توانم امتحان کنم؟"],SKY),
    ("۰۳","تجربه را مرور کن",["چه چیزی آسان یا دشوار بود؟ قدم بعدی چیست؟"],GOLD),
],"تمرین به‌تنهایی نتیجهٔ درمان را تضمین نمی‌کند.","پست سنجاق‌شدهٔ سوم · تمرین")
add_quote_slide(slug,5,7,"ارزیابی · تمرین · پیگیری","جوما چه نقشی دارد؟","ابزار ثبت و پیگیری تمرین؛ نه درمانگر دیجیتال.",[
    "جوما برای ثبت عادت‌ها",
    "و تمرین‌ها کمک می‌کند؛",
    "نه برای تشخیص."
],[
    "اشتراک‌گذاری فقط با رضایت آگاهانه باشد.",
    "روشن باشد چه داده‌ای، با چه کسی و برای چه هدفی",
    "به‌اشتراک گذاشته می‌شود."
],"جوما تشخیص نمی‌دهد و جایگزین رابطهٔ درمانی نیست.","پست سنجاق‌شدهٔ سوم · جوما")
add_triad_slide(slug,6,7,"ارزیابی · تمرین · پیگیری","پیگیری یعنی بازبینی، نه نمره دادن","برای گفت‌وگو دربارهٔ تجربه، سه پرسش ساده.",[
    ("۰۱","چه شد؟",["کدام بخش تمرین", "انجام شد؟"],BLUE),
    ("۰۲","چه آموختم؟",["چه چیزی کمک کرد یا", "مانع شد؟"],SKY),
    ("۰۳","قدم بعد؟",["چه تغییری منطقی و", "قابل‌انجام است؟"],GOLD),
],"دادهٔ ثبت‌شده فقط با رضایت و دسترسی محدود به اشتراک گذاشته شود.","پست سنجاق‌شدهٔ سوم · پیگیری")
add_cta_slide(slug,7,7,"ارزیابی · تمرین · پیگیری","سه ابزار، یک مسیر حمایتی","هر ابزار یک نقش محدود و مشخص دارد.",[
    ("بانک تست","آزمون و تفسیر؛ نه تشخیص خودکار."),
    ("جوما","ثبت عادت و تمرین؛ نه جایگزین درمانگر."),
    ("گفت‌وگو حرفه‌ای","زمینه، هدف و قدم بعد را با متخصص بررسی کن.")
],"برای جزئیات خدمات و ابزارها، لینک بیو را ببین؛ اطلاعات حساس را عمومی ننویس.","پست سنجاق‌شدهٔ سوم · جمع‌بندی")

print("Wrote 17 interior slides for the three pinned carousels.")
