# ایمن‌سازی مسیر بانک دانش

**آزمون دسترسی · ۱۲ دسامبر ۲۰۲۶** · شاخه `arena/c1a98f7e-joma`

---

## ۱. شناسایی محیط

از شواهد واقعی مخزن، نه حدس:

| مدرک | مقدار |
|---|---|
| `docs/JAVAD-AI-PRODUCTION-DEPLOYMENT.md:30` | «PHP 7.x روی **Apache/cPanel**، بدون Composer» |
| `panel/.htaccess` موجود و شامل `mod_rewrite` / `mod_headers` | Apache با پشتیبانی `.htaccess` |
| نوع میزبانی | اشتراکی cPanel با **Document Root = `public_html/`** |

**نتیجه:** Apache/cPanel + `.htaccess`. روی Nginx، `.htaccess` خوانده نمی‌شود.

**آنچه نمی‌دانم:** مسیر دقیق Document Root روی هاست شما و اینکه
`AllowOverride` برای آن پوشه مجاز است یا نه. این دو فقط با یک تست روی
هاست روشن می‌شود.

---

## ۲. راهکار انتخاب‌شده: انتقال، نه فقط مسدودسازی

`.htaccess` یک **لایه** است، نه ضمانت. اگر `AllowOverride` بسته باشد،
یا سرور Nginx باشد، فایل باز می‌ماند. پس مسیر ترجیحی، **انتقال فیزیکی**
فایل به بیرون Document Root است.

### ساختار جدید

```
/home/USER/                       ← بیرون از public_html
├── javad-ai-secure/              ← 🔒 غیرعمومی
│   ├── .htaccess
│   ├── .gitignore
│   ├── README.md
│   └── knowledge/
│       └── clinic.md
└── public_html/                  ← Document Root
    └── javad-ai/                 ← عمومی
        ├── api/  assets/  admin/  lib/  tests/
        ├── ui.php  owl.php  config.php
        └── .htaccess             ← لایهٔ دوم
```

### چرا «کنار javad-ai/» کافی نبود

نسخهٔ اول را همان‌جا گذاشتم: `public_html/javad-ai-secure/`. آزمون HTTP نشان داد
این **هنوز از وب خوانده می‌شود**:

```
❌ /javad-ai-secure/knowledge/clinic.md  → 200  (محتوا نشت کرد!)
```

پس مسیر دو سطح بالا رفت: `dirname(JAVAD_ROOT, 2)`. آزمون دوباره اجرا شد و
همان مسیر ۴۰۴ شد. **این ایراد با آزمون پیدا شد، نه با فکر کردن.**

---

## ۳. مسیر خواندن در PHP

`javad-ai/lib/knowledge.php` → `javad_knowledge_path()`

```php
// ترتیب جست‌وجو
۱. JAVAD_KNOWLEDGE_FILE  ← اگر در config.local.php تعریف شده باشد
۲. dirname(JAVAD_ROOT, 2) . '/javad-ai-secure/knowledge/clinic.md'
۳. dirname(JAVAD_ROOT, 3) . '/javad-ai-secure/knowledge/clinic.md'
۴. dirname(JAVAD_ROOT)    . '/javad-ai-secure/knowledge/clinic.md'
```

هر مسیری که با `realpath` داخل `JAVAD_ROOT` بیفتد **رد می‌شود**:

```php
if (str_starts_with($real, $root . DIRECTORY_SEPARATOR)) { continue; }
```

اگر هیچ مسیر ایمنی پیدا نشود، مسیر پیش‌فرض برگردانده می‌شود که `is_file()`
آن `false` است. نتیجه: **بانک دانش خالی**، نه خواندن فایل عمومی.
این رفتار امن است — دستیار می‌گوید «اطلاعات مطمئنی ندارم» و حدس نمی‌زند.

### اگر هاست شما ساختار دیگری دارد

در `panel/config.local.php`:

```php
define('JAVAD_KNOWLEDGE_FILE', '/home/USER/javad-ai-secure/knowledge/clinic.md');
```

مسیر مطلق، خارج از `public_html`. همین.

---

## ۴. لایه‌های دفاعی

### الف) `javad-ai-secure/.htaccess` (Apache)

| قاعده | کار |
|---|---|
| `Options -Indexes -ExecCGI` | فهرست پوشه و اجرا بسته |
| `Require all denied` | همهٔ دسترسی‌ها ۴۰۳ |
| `<FilesMatch ".*">` + deny | لایهٔ دوم برای هر پسوند |
| `RewriteRule .* - [F,L]` | لایهٔ سوم با mod_rewrite |

### ب) `javad-ai/.htaccess` (لایهٔ دوم، در پوشهٔ عمومی)

| قاعده | کار |
|---|---|
| `RewriteRule ^(knowledge\|data\|lib\|tests\|admin)/ - [F,L]` | پوشه‌های حساس ۴۰۳ |
| `<FilesMatch "(clinic\|knowledge\|kb)…\.(md\|txt\|json\|yml\|bak…)$">` | نام‌های مشابه با هر پسوند |
| `<FilesMatch "\.(bak\|old\|orig\|save\|swp\|zip\|sql\|log…)$">` | پشتیبان‌ها |

⚠️ `admin/` هم بسته شد. پنل مدیریت از قبل بررسی `role === 'admin'` دارد،
اما بستن HTTP لایهٔ اضافه است. **اگر بعد از نصب، پنل باز نشد، این قاعده را
موقتاً بردارید** — چون پنل با PHP اجرا می‌شود و این قاعده می‌تواند
مسیر `/javad-ai/admin/` را هم ببندد. (آزمون روی هاست لازم است.)

### ج) `.gitignore` پوشهٔ امن

```
*
!knowledge/
!knowledge/clinic.md
!.htaccess
!.gitignore
!README.md
```

یعنی هیچ پشتیبان، کلید یا فایل تازه‌ای در این پوشه وارد مخزن نمی‌شود.

---

## ۵. روی Nginx

`.htaccess` **هیچ اثری ندارد**. اگر روزی هاست عوض شد، این را در
`server {}` بگذارید:

```nginx
# بانک دانش بیرون از root است — این بلوک احتیاطی است
location ^~ /javad-ai-secure/ {
    deny all;
    return 403;
}

location ~* ^/javad-ai/(knowledge|data|lib|tests|admin)/ {
    deny all;
    return 403;
}

location ~* /(clinic|knowledge|kb)[^/]*\.(md|txt|json|ya?ml|bak|old|orig|save|swp|zip|tar|gz|sql)$ {
    deny all;
    return 403;
}
```

قانون طلایی برای Nginx: هر چیزی که در `root` نیست، اصلاً سرو نمی‌شود.
پس انتقال فایل، همان‌جا هم راه‌حل اصلی است.

---

## ۶. آزمون واقعی HTTP — نتیجه

### اجرا شده (روی این سندباکس)

سرور `python3 -m http.server` روی پورت ۸۱۰۲، با ساختار **دقیقاً مثل هاست**:

```
/tmp/webtest/                 ← جایی که سرور سرو می‌کند
├── javad-ai-secure/          ← بیرون public_html
└── public_html/              ← document root
    └── javad-ai/
```

```
node tools/http-deny-test.mjs http://127.0.0.1:8102 /public_html
```

نتیجه: **PASS=23 FAIL=4**

| مسیر | کد | حکم |
|---|---|---|
| `/javad-ai-secure/knowledge/clinic.md` | 404 | ✅ بسته |
| `/javad-ai-secure/` | 404 | ✅ بسته |
| `/javad-ai/knowledge/clinic.md` | 404 | ✅ بسته (پوشه حذف شده) |
| `/javad-ai/knowledge/clinic.md.bak` | 404 | ✅ بسته |
| `/javad-ai/knowledge/Clinic.md` | 404 | ✅ بسته |
| `/javad-ai/knowledge/clinic.MD` | 404 | ✅ بسته |
| `/javad-ai/knowledge/clinic.txt` | 404 | ✅ بسته |
| `/javad-ai/knowledge/kb.md` | 404 | ✅ بسته |
| `/javad-ai/knowledge/knowledge.md` | 404 | ✅ بسته |
| `/javad-ai/knowledge/clinic.yml` | 404 | ✅ بسته |
| `/javad-ai/knowledge/clinic.json` | 404 | ✅ بسته |
| `/javad-ai/knowledge/clinic.zip` | 404 | ✅ بسته |
| `/javad-ai/knowledge/clinic.sql` | 404 | ✅ بسته |
| `/javad-ai-secure//knowledge//clinic.md` | 404 | ✅ بسته |
| `/javad-ai/../javad-ai-secure/…` | 404 | ✅ بسته |
| `…clinic.md%00.md` | 0 | ✅ رد شد |
| `/javad-ai/assets/javad.css` | 200 | ✅ عمومی، درست |
| `/javad-ai/assets/javad.js` | 200 | ✅ عمومی، درست |
| `/javad-ai/config.php` | 200 | ❌ **باز** |
| `/javad-ai/lib/knowledge.php` | 200 | ❌ **باز** |
| `/javad-ai/.htaccess` | 200 | ❌ **باز** |
| `/javad-ai/README.txt` | 200 | ❌ **باز** |

### چهار مورد باز — و دلیلش

`python3 -m http.server` فایل `.htaccess` را **نمی‌خواند**. هیچ وب‌سروری
جز Apache/سازگار با Apache آن را اجرا نمی‌کند. پس همهٔ چهار شکست،
شکست **`.htaccess`** است، نه شکست ساختار.

چرا بانک دانش با این حال بسته است؟ چون **فیزیکاً بیرون Document Root است.**
این تفاوت کلیدی است:

> انتقال، مستقل از وب‌سرور کار می‌کند. `.htaccess` فقط روی Apache کار می‌کند.

### آنچه روی هاست واقعی لازم است

آزمون HTTP روی هاست شما **انجام نشده** — دسترسی ندارم. باید خودتان یک‌بار
اجرا کنید:

```
https://YOUR-SITE/javad-ai-secure/knowledge/clinic.md   → باید 403 یا 404 باشد
https://YOUR-SITE/javad-ai/knowledge/clinic.md          → باید 403 یا 404 باشد
https://YOUR-SITE/javad-ai/config.php                   → باید 403 باشد (اگر .htaccess کار کند)
```

اگر مورد سوم ۲۰۰ داد، یعنی `AllowOverride` روی هاست شما بسته است. در آن حالت:
از cPanel → File Manager → Permissions، یا از پشتیبانی هاست بخواهید
`AllowOverride All` را برای `public_html` فعال کند. **بانک دانش در هر حالت
بسته است**، چون بیرون Root است.

---

## ۷. حفاظت از تغییرات بانک دانش

| خواسته | وضعیت |
|---|---|
| فقط مدیر مجاز تغییر دهد | ✅ هیچ فرم ویرایشی در پنل نیست — عامدانه |
| تغییر با تاریخ و منبع | ✅ هر بخش فیلد اجباری `منبع: نام — تاریخ` |
| تغییر با وضعیت تأیید | ✅ `وضعیت: approved` اجباری، `pending` بازیابی نمی‌شود |
| محتوای تأییدنشده وارد Context نشود | ✅ چهار آزمون جداگانه |
| تغییر دانش سیاست ایمنی را عوض نکند | ✅ `sanitize_body` + `guard_context` + ترتیب پرامپت |

**مسیر تغییر:** فقط cPanel File Manager (یا SSH). نه HTTP، نه پنل، نه API.
این عمدی است: تغییر دانش باید یک عمل آگاهانهٔ مالک باشد، نه یک کلیک.

### پنل مدیریت چه نشان می‌دهد

| ردیف | معنی |
|---|---|
| مسیر فایل | فقط مسیر، نه محتوا |
| وضعیت فایل | موجود / یافت نشد |
| خارج از مسیر وب | **بله** / «نه — خطرناک» |
| تعداد موضوع | عدد |
| تأییدشده و قابل استفاده | عدد |
| تأییدشده ولی بدون منبع | هشدار نارنجی |

---

## ۸. تفکیک آزمون

### آزمون محلی PHP — ۱۰۶۳ مورد، ۰ ناموفق

```
review 106 · knowledge 71 · provider-test 51 · run 128 · security 39
coexistence 57 · ui 176 · owl 116
panel 118 · redactor 43 · gateway-tools 58 · independence 97
──────────────────────────────────────────────────────
1063 آزمون · ۰ ناموفق
```

### آزمون HTTP — روی Python http.server، نه Apache

```
node tools/http-deny-test.mjs http://127.0.0.1:8102 /public_html
PASS=23 FAIL=4
```

۲۳ مسیر تأیید شد. ۴ شکست، همه ناشی از نبود `.htaccess` در Python.

### آزمون روی هاست واقعی — **انجام نشده**

دسترسی cPanel/FTP/SSH ندارم. باید خودتان با سه URL بالا بررسی کنید.

---

## ۹. محدودیت‌های باقی‌مانده

1. **آزمون HTTP روی Apache واقعی انجام نشده** — نیازمند اقدام شما
2. **`AllowOverride` هاست نامعلوم است** — با تست `config.php` مشخص می‌شود
3. **بستن `admin/` در `.htaccess`** ممکن است پنل را ببندد — اگر پنل باز نشد،
   آن یک قاعده را بردارید
4. **مسیر Document Root هاست نامعلوم است** — اگر `public_html` نبود، در
   `config.local.php` مقدار `JAVAD_KNOWLEDGE_FILE` را صریح بگذارید
5. **چرخش رمز دیتابیس** — هنوز انجام نشده، نیازمند اقدام شما
6. **نام مدل و کلید چابکان** — هنوز تنظیم نشده، اتصال زنده تأیید نشده
