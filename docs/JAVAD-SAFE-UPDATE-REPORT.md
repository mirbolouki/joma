# گزارش آماده‌سازی ابزار امن به‌روزرسانی — r41

## چه چیزی ساخته شد
- `downloads/JAVAD-SAFE-UPDATE.php` — یک فایل PHP مستقل (برای آپلود در `my/javad-ai/`).
  - کلید صفحه: `k=172b29702883fbcc`
  - SHA-256 فایل: `bf2c5a8902c657fcdfa069e13025063d3c1d6ad536ab1b3e0ed8eb750279c460`
- `downloads/JAVAD-SAFE-UPDATE-GUIDE.txt` — راهنمای فارسی مراحل.
- این گزارش.

## معماری ابزار
- فهرست ۶۹ فایل کد جدید در خود ابزار جاسازی شده (مسیر نسبی + حجم + SHA-256).
  منبع: پوشهٔ موقت `my/JAVAD-AI-MY/`؛ مقصد: `my/`.
  (`README.txt` سطح بالا که فقط توضیح بسته است منتقل نمی‌شود.)
- پیش‌فرض: حالت «بررسی» — هیچ نوشتنی انجام نمی‌شود.
- اجرا فقط با POST و فیلد `confirm=APPLY-UPDATE` (دکمهٔ تأیید + پنجرهٔ تأیید مرورگر).
- فایل‌های تحت محافظت در فهرست نیستند و در کد هم با تابع `ju_protected()` مسدود شده‌اند:
  `config.local.php` (و `config.local.*`)، `data/`، `install.key`، `clinic.md` و `clinic.template.md`، `*.bak-YYYYmmdd-HHMMSS`.
- قبل از هر جایگزینی: پشتیبان با همان مسیر نسبی در `/home/mirbolouki/backup-javad-update-YYYYmmdd-HHMMSS/` (بیرون از وب‌روت) و بررسی هش پشتیبان.
- نوشتن: کپی به فایل موقت `.tmp-<stamp>` سپس `rename` و بررسی هش مقصد.
- هیچ حذفی وجود ندارد؛ `JAVAD-AI-MY` دست‌نخورده می‌ماند. فایل‌های اضافی مقصد فقط گزارش می‌شوند.
- پس از اجرا: هش سه فایل محافظت‌شده با قبل مقایسه و «بدون تغییر/تغییر کرده» گزارش می‌شود.
- بار دوم اجرا: فایل‌های یکسان دوباره نوشته نمی‌شوند (idempotent).

## آزمون شبیه‌سازی در محیط محلی (بدون هاست)
با `node tools/php-wasm-driver.mjs` روی یک کپی ساختگی از پوشهٔ موقت و یک نصب قدیمی ساختگی:
- حالت بررسی: ۶۷ فایل جدید، ۱ فایل جایگزین‌شونده، ۰ خطا، ۳ فایل محافظت‌شده «موجود» — و هیچ فایلی تغییر نکرد.
- حالت تأیید: ۶۷ جدید + ۱ جایگزین نوشته شد، ۱ پشتیبان ساخته شد، ۳ محافظت‌شده «بدون تغییر ✔»، خطا = ۰؛ فایل اضافی قدیمی و فایل محافظت‌شده سر جای خود ماندند.
- این شبیه‌سازی محلی است، نه اجرای واقعی روی هاست.

## انتظار تقریبی روی هاست (فقط تخمین)
مقایسهٔ بستهٔ جدید با آخرین بستهٔ کامل شناخته‌شده (`JAVAD-ASSISTANT-ALL.zip`):
- ۱۰ فایل جدید (از جمله `javad-ai/lib/online.php`، `javad-ai/api/status.php`، `javad-ai/knowledge-editor.php`، `javad-ai/demo.php`، `javad-ai/embed.php`، `javad-ai/layout.php`، `javad-ai/lib/csrf.php`، `javad-ai/lib/knowledge-import.php`، `javad-ai-secure/knowledge/.htaccess`، `README.txt`)
- ۱۵ فایل جایگزین‌شونده (`api/chat.php`، `assets/javad.js`، `assets/javad.css`، `config.php`، `install.php`، `settings.php`، `ui.php`، `lib/knowledge.php`، `lib/risk.php`، `lib/store.php`، `lib/provider-test.php`، `lib/auth-bridge.php`، `lib/coexistence.php`، `diagnostics/selfcheck.php`، `javad-ai-secure/.gitignore`)
- ۴۵ فایل از قبل یکسان.
عدد دقیق را خود ابزار روی هاست در حالت «بررسی» گزارش می‌دهد.
