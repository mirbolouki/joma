from html import escape
from pathlib import Path

ROOT=Path(__file__).resolve().parent
DECKS=[
    {
        "slug":"pinned-01-intro","title":"۱ · معرفی نگاه برند","note":"محتوای شخصی، حوزه‌های صفحه و مرزهای محتوای آموزشی.",
        "slides":[
            (1,"برای فهمیدن رابطه‌ها، از شناخت خود شروع می‌کنیم."),
            (2,"این صفحه دربارهٔ چیست؟"),(3,"به‌جای برچسب، چرخه را ببین"),
            (4,"مسیر محتوا: از شناخت تا تمرین"),(5,"یک پست چه کاری نمی‌کند؟"),
            (6,"اگر تازه رسیدی، از اینجا شروع کن")
        ]
    },
    {
        "slug":"pinned-02-patterns","title":"۲ · چرا الگوها تکرار می‌شوند؟","note":"آموزش دربارهٔ چرخهٔ رابطه، بدون تشخیص‌گذاری و سرزنش.",
        "slides":[
            (1,"چرا بعضی الگوهای رابطه تکرار می‌شوند؟"),(2,"الگو یعنی چه؟"),
            (3,"مثال: دیر جواب دادن"),(4,"تکرار، معمولاً یک علت واحد ندارد"),
            (5,"سه پرسش برای مکث"),(6,"قبل از واکنش، یک قدم کوچک‌تر"),
            (7,"با خودت برچسب نساز")
        ]
    },
    {
        "slug":"pinned-03-path","title":"۳ · از شناخت تا تغییر","note":"نقش ارزیابی، جوما، تمرین و پیگیری با مرزهای اخلاقی روشن.",
        "slides":[
            (1,"از شناخت تا تغییر: ارزیابی، تمرین، پیگیری"),(2,"ارزیابی برای چه چیزی است؟"),
            (3,"نتیجه در زمینه معنا پیدا می‌کند"),(4,"تمرین یعنی چه؟"),
            (5,"جوما چه نقشی دارد؟"),(6,"پیگیری یعنی بازبینی، نه نمره دادن"),
            (7,"سه ابزار، یک مسیر حمایتی")
        ]
    }
]

parts=[]
for deck in DECKS:
    cards=[]
    for number,title in deck["slides"]:
        filename=deck["slug"] + (".svg" if number==1 else f"-{number:02d}.svg")
        cards.append(f'''<article class="slide-card">
  <div class="preview"><img src="templates/{filename}" alt="{escape(title)}" loading="lazy"></div>
  <div class="slide-meta"><span>اسلاید {number:02d}/{len(deck['slides']):02d}</span><h3>{escape(title)}</h3></div>
  <div class="actions"><a class="button" href="templates/{filename}" download>SVG</a><button class="button light" data-export data-src="templates/{filename}" data-width="1080" data-height="1350">PNG</button></div>
</article>''')
    parts.append(f'''<section class="deck">
  <header class="deck-head"><div><p class="eyebrow">CAROUSEL · {len(deck['slides'])} SLIDES</p><h2>{escape(deck['title'])}</h2><p>{escape(deck['note'])}</p></div><a class="text-link" href="pinned-posts-fa.md">متن کامل اسلایدها و کپشن‌ها ←</a></header>
  <div class="slide-grid">{''.join(cards)}</div>
</section>''')

html=f'''<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>سه کاروسل سنجاق‌شده | جواد میربلوکی</title>
<link rel="stylesheet" href="tokens.css">
<style>
*{{box-sizing:border-box}} body{{margin:0;background:#f1f5fa;color:var(--brand-ink);font-family:var(--font-brand);line-height:1.7}}
.wrap{{width:min(1320px,calc(100% - 32px));margin:0 auto}}
.hero{{margin:20px 0 30px;padding:34px clamp(22px,5vw,60px);border-radius:30px;background:var(--brand-gradient);color:#fff;position:relative;overflow:hidden;box-shadow:0 22px 58px rgba(21,63,120,.18)}}
.hero:after{{content:"";position:absolute;width:320px;height:320px;border:1px solid rgba(216,182,106,.62);border-radius:50%;left:-100px;top:-150px}}
.eyebrow{{margin:0 0 6px;color:#f1dda7;font-size:.78rem;font-weight:800;letter-spacing:.05em}}
h1{{font-size:clamp(1.8rem,4vw,3rem);line-height:1.25;margin:0 0 10px;position:relative;z-index:1}}
.hero p{{margin:0;color:#eaf2fc;max-width:800px;position:relative;z-index:1}}
.toplinks{{display:flex;gap:10px;flex-wrap:wrap;margin:0 0 34px}}
.toplinks a,.text-link{{text-decoration:none;color:var(--brand-blue-deep);background:#fff;border:1px solid var(--brand-line);border-radius:999px;padding:9px 15px;font-size:.88rem}}
.deck{{margin:0 0 54px}} .deck-head{{display:flex;align-items:end;justify-content:space-between;gap:18px;margin-bottom:16px}}
.deck-head h2{{margin:0;color:var(--brand-blue-deep);font-size:clamp(1.4rem,2.5vw,2rem)}} .deck-head p:not(.eyebrow){{margin:4px 0 0;color:var(--brand-muted)}}
.slide-grid{{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}}
.slide-card{{background:#fff;border:1px solid var(--brand-line);border-radius:20px;padding:11px;box-shadow:0 10px 28px rgba(21,63,120,.06);min-width:0}}
.preview{{height:320px;border-radius:14px;background:#eaf0f7;display:flex;align-items:center;justify-content:center;overflow:hidden}}
.preview img{{height:100%;width:auto;max-width:100%;object-fit:contain;display:block}}
.slide-meta{{padding:9px 3px 7px}} .slide-meta span{{color:var(--brand-muted);font-size:.76rem}}
.slide-meta h3{{margin:3px 0 0;color:var(--brand-blue-deep);font-size:.95rem;line-height:1.5;min-height:3em}}
.actions{{display:flex;gap:7px;flex-wrap:wrap;padding:0 3px 2px}}
.button{{display:inline-flex;align-items:center;justify-content:center;text-decoration:none;border:0;border-radius:999px;padding:7px 13px;background:var(--brand-blue-deep);color:#fff;font:700 .8rem var(--font-brand);cursor:pointer}}
.button.light{{background:var(--brand-blue-mist);color:var(--brand-blue-deep)}}button:disabled{{opacity:.7;cursor:wait}}
.note{{margin:26px 0;padding:18px 22px;border-right:4px solid var(--brand-gold);border-radius:16px;background:linear-gradient(135deg,#eaf2fc,#fff);color:var(--brand-muted)}}
footer{{padding:0 0 42px;color:var(--brand-muted);font-size:.88rem}}
@media(max-width:1000px){{.slide-grid{{grid-template-columns:repeat(3,1fr)}}}}
@media(max-width:740px){{.slide-grid{{grid-template-columns:repeat(2,1fr)}}.deck-head{{display:block}}.text-link{{display:inline-flex;margin-top:10px}}.preview{{height:280px}}}}
@media(max-width:480px){{.wrap{{width:calc(100% - 18px)}}.slide-grid{{grid-template-columns:1fr 1fr;gap:8px}}.slide-card{{padding:8px}}.preview{{height:230px}}.slide-meta h3{{font-size:.83rem}}.button{{font-size:.74rem;padding:6px 10px}}}}
</style>
</head>
<body><main class="wrap">
<header class="hero"><p class="eyebrow">PINNED CAROUSELS · V0.1</p><h1>سه کاروسل ورودی پیج</h1><p>کاور و اسلایدهای داخلی با هویت آبی/طلایی. SVG برای ویرایش، PNG برای انتشار. محتوا با مرزهای علمی و حریم خصوصی هماهنگ شده است.</p></header>
<nav class="toplinks"><a href="index.html">بازگشت به Brand Kit</a><a href="pinned-posts-fa.md">ساختار اسلایدها و کپشن‌ها</a></nav>
{''.join(parts)}
<div class="note"><strong>پیش از انتشار:</strong> مدرک و عنوان حرفه‌ای را تأیید کن؛ قابلیت‌های جوما/بانک تست و نحوهٔ نگهداری داده را مطابق نسخهٔ واقعی محصول بنویس. اطلاعات حساس مخاطب در کامنت یا استوری خواسته نشود.</div>
<footer>SVGها در مسیر <code dir="ltr">brand/templates/</code> هستند. برای دریافت PNG از همین پیش‌نمایش زنده استفاده کن.</footer>
</main>
<script>
document.querySelectorAll('[data-export]').forEach((button)=>{{
  button.addEventListener('click',()=>{{
    const src=button.dataset.src,w=Number(button.dataset.width),h=Number(button.dataset.height),label=button.textContent;
    button.disabled=true;button.textContent='در حال آماده‌سازی…';
    const img=new Image();
    img.onload=()=>{{const c=document.createElement('canvas');c.width=w;c.height=h;const ctx=c.getContext('2d');ctx.fillStyle='#F7F8FC';ctx.fillRect(0,0,w,h);ctx.drawImage(img,0,0,w,h);c.toBlob((blob)=>{{if(!blob){{button.textContent='خطا';button.disabled=false;return;}}const a=document.createElement('a'),url=URL.createObjectURL(blob);a.href=url;a.download=src.split('/').pop().replace(/\.svg$/i,'.png');a.click();setTimeout(()=>URL.revokeObjectURL(url),1500);button.textContent='آماده شد ✓';setTimeout(()=>{{button.textContent=label;button.disabled=false;}},1800);}},'image/png');}};
    img.onerror=()=>{{button.textContent='خطا';setTimeout(()=>{{button.textContent=label;button.disabled=false;}},1800);}};
    img.src=src;
  }});
}});
</script>
</body></html>'''
(ROOT/"pinned-slides.html").write_text(html,encoding="utf-8")
print("Wrote pinned-slides.html")
