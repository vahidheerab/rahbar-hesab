# ADR-0002: ابزارهای توسعه Phase 1 و مرز CI مستقل پلاگین

- وضعیت: پذیرفته‌شده
- تاریخ: 2026-08-01
- تصمیم‌گیرنده: مالک فنی Rahbar Payment Bridge

## زمینه

Phase 1 به autoload استاندارد، lint، static analysis، تست و CI قابل تکرار نیاز دارد. پلاگین در حال حاضر داخل یک backup کامل WordPress قرار دارد، اما محصول باید مستقل و قابل انتقال به مخزن اختصاصی خود باقی بماند. همچنین GitHub فقط workflow پوشه `.github/workflows` در ریشه همان repository را اجرا می‌کند و قوانین پروژه اجازه پخش‌کردن کد پلاگین در روت سایت را نمی‌دهد.

## تصمیم

1. ریشه `wp-content/plugins/rahbar-payment-bridge/` ریشه منطقی پروژه مستقل پلاگین است.
2. workflow در `.github/workflows/` همین پوشه نگهداری می‌شود تا هنگام انتقال/استفاده به‌عنوان repository مستقل، بدون تغییر فعال باشد. در repository والد سایت، این فایل صرفاً template قابل‌نسخه‌بندی است و نباید به‌صورت پنهان به `.github` روت سایت کپی شود.
3. Composer تنها autoload runtime پلاگین و dependencyهای توسعه را مدیریت می‌کند. کد runtime هیچ library شخص‌ثالث جدیدی ندارد.
4. dependencyهای توسعه PHP شامل PHPUnit، WordPress Coding Standards و PHPStan WordPress هستند. baseline PHPStan در شروع ساخته نمی‌شود.
5. Redocly CLI فقط dependency توسعه Node برای lint قرارداد OpenAPI است و با نسخه دقیق و lockfile نگهداری می‌شود.
6. `composer.lock` و `package-lock.json` commit می‌شوند؛ `vendor/` و `node_modules/` commit نمی‌شوند.
7. artifact قابل انتشار باید با `composer install --no-dev --classmap-authoritative` ساخته شود و `vendor/autoload.php` را داشته باشد؛ tests، OpenSpec، node_modules و ابزارهای توسعه وارد artifact Production نمی‌شوند.
8. CI فقط مجوز read برای repository دارد، secret یا deploy job ندارد و lint/analyse/unit/contract/OpenAPI را اجرا می‌کند.

## گزینه‌های ردشده

- workflow در روت backup سایت بدون ثبت استثنا: scope پروژه را می‌شکند و پلاگین را به repository والد وابسته می‌کند.
- autoloader دست‌ساز: با PSR-4 و build قابل تکرار ناسازگار است.
- نصب global ابزارها بدون lockfile: نتیجه local و CI را ناپایدار می‌کند.
- baseline اولیه PHPStan: خطاهای اسکلت جدید را پنهان می‌کند.
- اجرای `npx ...@latest` در CI: supply-chain و reproducibility ضعیف‌تری از dependency نسخه‌ثابت دارد.

## پیامدها

- تا وقتی پلاگین داخل repository والد سایت است، workflow nested خودکار اجرا نمی‌شود؛ quality gate محلی اجرا می‌شود و در زمان ایجاد repository مستقل همان workflow فعال خواهد شد.
- نصب dependencyها فقط برای توسعه لازم است و ممکن است به دسترسی شبکه نیاز داشته باشد.
- هر dependency runtime آینده همچنان ADR جدا و بررسی امنیت/لایسنس می‌خواهد.
- فایل release باید vendor تولیدشده بدون dev dependency را حمل کند.

