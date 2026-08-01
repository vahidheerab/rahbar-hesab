## Purpose

این قابلیت ابزارهای تنظیم، پایش، پشتیبانی و نگهداری امن افزونه را فراهم می‌کند تا خطاهای مالی و لایسنس قابل تشخیص و بازیابی باشند.

## ADDED Requirements

### Requirement: تنظیمات فقط محدوده مسئولیت افزونه را پوشش می‌دهند
مدیر مجاز SHALL بتواند enabled، title/description، environment، partner base URL، merchant ID، key ID، timeout و logging level را تنظیم کند. UI MUST هیچ انتخاب PSP، بانک، حساب، شبا، تسهیم، مالیات یا notify URL دلخواه برای هر سفارش ارائه نکند.

#### Scenario: ذخیره تنظیمات معتبر
- **WHEN** مدیر دارای `manage_woocommerce` فرم دارای nonce معتبر را با مقادیر مجاز ذخیره می‌کند
- **THEN** مقادیر sanitize/validate شده ذخیره و در محیط مربوط اعمال می‌شوند

#### Scenario: درخواست بدون مجوز
- **WHEN** کاربر فاقد capability یا nonce معتبر تلاش به تغییر تنظیمات دارد
- **THEN** تغییر رد و هیچ setting به‌روزرسانی نمی‌شود

### Requirement: secret خارج از تنظیمات قابل مشاهده نگهداری می‌شود
secret اصلی MUST از Secret Manager، constant خارج Git یا config خارج web root تأمین شود. UI MUST فقط وضعیت وجود secret و key ID را نشان دهد و MUST secret را ذخیره عمومی، بازنمایش یا export نکند.

#### Scenario: secret موجود است
- **WHEN** health check منبع امن secret را پیدا می‌کند
- **THEN** UI فقط آماده‌بودن credential را بدون نمایش مقدار تأیید می‌کند

#### Scenario: secret غایب است
- **WHEN** secret محیط در دسترس نیست
- **THEN** روش پرداخت unavailable و راهنمای تنظیم امن برای مدیر نمایش داده می‌شود

### Requirement: health check بدون ایجاد پرداخت است
مدیر مجاز SHALL بتواند اتصال، DNS/TLS، پاسخ endpoint سلامت/قرارداد، ساعت سرور، تنظیمات و dependencyها را بدون ساخت تراکنش مالی آزمایش کند. نتیجه MUST typed، زمان‌دار و فاقد داده حساس باشد.

#### Scenario: تست اتصال موفق
- **WHEN** تنظیمات و endpoint غیرمالی سامانه سالم هستند
- **THEN** health view نتیجه موفق، زمان و correlation ID امن را نمایش می‌دهد

#### Scenario: تست اتصال ناموفق
- **WHEN** TLS، host allowlist، clock skew یا contract version نامعتبر است
- **THEN** health view دلیل قابل اقدام می‌دهد و هیچ payment request ساخته نمی‌شود

### Requirement: لاگ‌ها ساخت‌یافته و redacted هستند
رخدادهای افزونه MUST با source ثابت و context شامل identifierهای لازم، operation، result code، duration و attempt number ثبت شوند. raw payload، PAN، CVV2، OTP، cookie/session، mobile کامل، secret، signature و redirect token کامل MUST ثبت نشوند.

#### Scenario: خطای API
- **WHEN** create یا status با خطا تمام می‌شود
- **THEN** log شامل code و correlation identifierها است اما header امضا، secret و raw body را ندارد

#### Scenario: اسکن نشت اطلاعات
- **WHEN** مجموعه logهای سناریوهای موفق و شکست اسکن می‌شود
- **THEN** هیچ الگوی secret یا داده ممنوعه پیدا نمی‌شود

### Requirement: وضعیت‌های نیازمند اقدام قابل مشاهده‌اند
مدیر مجاز SHALL فهرست محدود و صفحه‌بندی‌شده pendingهای قدیمی، verifyهای شکست‌خورده، mismatchهای مالی و licenseهای failed را با شناسه‌ها و اقدام پیشنهادی مشاهده کند. اطلاعات مشتری MUST حداقلی و escape‌شده باشد.

#### Scenario: pending قدیمی
- **WHEN** سن attempt از آستانه عملیاتی عبور می‌کند
- **THEN** مورد در health/status view با امکان reconcile امن ظاهر می‌شود

#### Scenario: mismatch مالی
- **WHEN** amount، currency یا identifier mismatch ثبت شده است
- **THEN** مورد با severity بحرانی و بدون امکان force-paid نمایش داده می‌شود

### Requirement: اقدامات پشتیبانی idempotent و محافظت‌شده‌اند
reconcile payment و retry license دستی MUST نیازمند capability و nonce معتبر، دارای rate control و مبتنی بر همان use caseهای idempotent پس‌زمینه باشند. UI MUST دکمه force-paid یا bypass verification نداشته باشد.

#### Scenario: reconcile دستی معتبر
- **WHEN** مدیر مجاز برای یک pending شناخته‌شده reconcile را درخواست می‌کند
- **THEN** verify job واحد schedule و نتیجه قابل پیگیری نمایش داده می‌شود

#### Scenario: تکرار کلیک مدیر
- **WHEN** reconcile یا retry چند بار درخواست می‌شود
- **THEN** queue و handler اثر مالی یا لایسنس تکراری ایجاد نمی‌کنند

### Requirement: پاک‌سازی محدود و audit-friendly است
nonceهای منقضی MUST به‌صورت batch محدود پاک شوند. deactivation MUST داده مالی را حفظ کند و uninstall MUST به‌طور پیش‌فرض attempts، events و order references را حذف نکند؛ حذف مالی فقط با تصمیم محصول، flag صریح و ADR مجاز است.

#### Scenario: پاک‌سازی nonce
- **WHEN** cleanup زمان‌بندی‌شده اجرا می‌شود
- **THEN** فقط nonceهای منقضی تا سقف batch حذف و رکوردهای مالی دست‌نخورده می‌مانند

#### Scenario: غیرفعال‌سازی افزونه
- **WHEN** افزونه deactivate می‌شود
- **THEN** داده‌های attempts، events و سوابق سفارش حفظ می‌شوند

### Requirement: runbook و هشدارهای عملیاتی وجود دارد
پروژه MUST برای outage سامانه واسط، notification auth failure، pending age، mismatch مالی، duplicate conflict، paid-without-license و key rotation مالک، آستانه، مسیر escalation و روش بازیابی ثبت‌شده داشته باشد.

#### Scenario: رخداد production
- **WHEN** یکی از شاخص‌های بحرانی از آستانه مصوب عبور می‌کند
- **THEN** تیم مسئول alert قابل اقدام با correlation ID دریافت و مطابق runbook عمل می‌کند

