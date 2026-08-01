## Purpose

این قابلیت صدور، تحویل، retry و بازیابی لایسنس دوره را پس از پرداخت قطعی و مستقل از حساسیت مسیر مالی سفارش تعریف می‌کند.

## ADDED Requirements

### Requirement: لایسنس فقط پس از پرداخت قطعی صادر می‌شود
فرایند صدور لایسنس MUST فقط پس از تکمیل موفق و verify‌شده سفارش آغاز شود. browser return، notification تأییدنشده، pending order یا صرف وجود payment ID MUST هیچ مجوزی برای صدور لایسنس ایجاد نکند.

#### Scenario: سفارش پرداخت‌نشده
- **WHEN** سفارش pending، failed، canceled یا expired است
- **THEN** هیچ درخواست صدور لایسنس برای اقلام آن اجرا نمی‌شود

#### Scenario: سفارش paid و verify‌شده
- **WHEN** CompletePaidOrder اثر مالی موفق را ثبت می‌کند
- **THEN** یک job idempotent صدور لایسنس برای سفارش schedule می‌شود

### Requirement: تشخیص نیاز لایسنس قطعی و قابل اعتبارسنجی است
افزونه MUST اقلام سفارش را به دوره‌های SpotPlayer بر اساس mapping مورد توافق پروژه تبدیل کند و هویت گیرنده لایسنس را طبق سیاست guest checkout تأییدشده تعیین نماید. سفارش بدون محصول دوره‌ای MUST با `not_required` تمام شود، نه با خطا.

#### Scenario: سفارش بدون دوره
- **WHEN** هیچ line item سفارش mapping معتبر SpotPlayer ندارد
- **THEN** وضعیت fulfillment برابر not_required ثبت و هیچ call خارجی اجرا نمی‌شود

#### Scenario: mapping ناقص دوره
- **WHEN** یک محصولی که باید دوره باشد mapping معتبر ندارد
- **THEN** fulfillment به حالت خطای قابل اقدام می‌رود، مدیر مطلع می‌شود و paid بودن سفارش تغییر نمی‌کند

#### Scenario: هویت guest نامشخص
- **WHEN** سفارش مهمان است و داده لازم برای هویت لایسنس طبق سیاست مصوب موجود نیست
- **THEN** صدور متوقف و نیازمند اقدام پشتیبانی می‌شود بدون ایجاد لایسنس برای هویت حدسی

### Requirement: صدور لایسنس idempotent است
برای هر entitlement منطقی سفارش MUST یک کلید idempotency پایدار وجود داشته باشد. پیش از صدور، وجود نتیجه قبلی MUST بررسی شود و اجرای هم‌زمان یا retry MUST حداکثر یک لایسنس قابل استفاده برای همان entitlement ایجاد کند.

#### Scenario: اجرای تکراری job
- **WHEN** Action Scheduler همان job را بیش از یک بار تحویل می‌دهد
- **THEN** نتیجه issued قبلی بازاستفاده می‌شود و لایسنس تکراری ساخته نمی‌شود

#### Scenario: دو worker هم‌زمان
- **WHEN** دو worker صدور یک entitlement را هم‌زمان آغاز می‌کنند
- **THEN** claim/قید یکتایی فقط به یک اثر منطقی صدور اجازه می‌دهد

### Requirement: صدور لایسنس غیرهم‌زمان و مستقل از پرداخت است
ارتباط با SpotPlayer MUST خارج از notification، browser return، lock مالی و transaction دیتابیس اجرا شود. خطای SpotPlayer MUST سفارش را paid نگه دارد و MUST وضعیت پرداخت را rollback یا failed نکند.

#### Scenario: SpotPlayer در دسترس نیست
- **WHEN** provider غیرفعال، timeout یا موقتاً unavailable است
- **THEN** سفارش paid باقی می‌ماند، fulfillment retrying می‌شود و retry محدود schedule می‌گردد

### Requirement: retry محدود و بازیابی دستی وجود دارد
خطاهای transient صدور MUST با برنامه `1m, 5m, 30m, 2h` retry شوند و سپس به `failed_manual_action` برسند. مدیر دارای capability لازم MUST بتواند retry idempotent را دستی آغاز کند.

#### Scenario: موفقیت در retry
- **WHEN** provider در یکی از retryهای محدود پاسخ موفق می‌دهد
- **THEN** entitlement issued ثبت و retryهای بعدی لغو یا بی‌اثر می‌شوند

#### Scenario: پایان retry خودکار
- **WHEN** تمام retryهای محدود شکست می‌خورند
- **THEN** وضعیت failed_manual_action، alert و راهنمای اقدام ایجاد می‌شود و loop بی‌نهایت شکل نمی‌گیرد

### Requirement: نتیجه لایسنس قابل مشاهده و امن است
وضعیت fulfillment و اطلاعات غیرحساس تحویل MUST در سفارش/حساب کاربر قابل مشاهده باشد. raw response، token حساس یا جزئیات امنیتی SpotPlayer MUST در order note، log یا UI ذخیره/نمایش داده نشود.

#### Scenario: صدور موفق
- **WHEN** لایسنس با موفقیت صادر می‌شود
- **THEN** وضعیت issued و اطلاعات امن موردنیاز دسترسی برای کاربر مجاز نمایش داده می‌شود

#### Scenario: مشاهده توسط کاربر دیگر
- **WHEN** کاربری بدون مالکیت سفارش یا capability مدیریتی URL/شناسه سفارش را درخواست می‌کند
- **THEN** هیچ اطلاعات لایسنس یا جزئیات fulfillment به او نمایش داده نمی‌شود

### Requirement: تغییر SpotPlayer از هسته پرداخت جدا است
نبودن یا تغییر seam نسخه نصب‌شده SpotPlayer MUST فقط fulfillment adapter را unavailable کند. منطق پرداخت، verify و paid شدن WooCommerce MUST بدون وابستگی runtime مستقیم به API داخلی SpotPlayer کار کند.

#### Scenario: افزونه SpotPlayer غیرفعال است
- **WHEN** پرداخت معتبر تکمیل می‌شود اما SpotPlayer فعال نیست
- **THEN** سفارش paid می‌شود، fulfillment provider_unavailable ثبت و مسیر retry/alert فعال می‌گردد

