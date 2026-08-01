## Purpose

این قابلیت رفتار روش پرداخت مستقل در checkout ووکامرس، ساخت تلاش محلی و انتقال امن مشتری به سامانه واسط را مشخص می‌کند.

## ADDED Requirements

### Requirement: روش پرداخت فقط در شرایط آماده‌بودن نمایش داده می‌شود
روش `rahbar_payment_bridge` SHALL فقط زمانی قابل انتخاب باشد که افزونه فعال، WooCommerce سازگار، تنظیمات اجباری معتبر، secret محیط قابل دسترس، currency پشتیبانی‌شده و اتصال production مبتنی بر HTTPS باشد. این روش MUST هیچ تنظیم یا انتخابی برای بانک، PSP، حساب یا مالیات نمایش ندهد.

#### Scenario: پیکربندی کامل
- **WHEN** تمام dependencyها و تنظیمات اتصال معتبر هستند
- **THEN** روش پرداخت با عنوان و توضیح تنظیم‌شده در checkout نمایش داده می‌شود

#### Scenario: پیکربندی ناقص
- **WHEN** merchant ID، key ID، secret یا base URL معتبر در دسترس نیست
- **THEN** روش پرداخت برای مشتری مخفی یا unavailable است و دلیل قابل اقدام فقط به مدیر نمایش داده می‌شود

### Requirement: مبلغ فقط از snapshot سفارش خوانده می‌شود
هنگام آغاز پرداخت، افزونه MUST سفارش را با WooCommerce CRUD بارگذاری و مبلغ و currency را از snapshot همان سفارش استخراج کند. currency فروشگاه برای این روش MUST برابر `IRT` باشد و مبلغ MUST با حساب صحیح و ضریب دقیق ۱۰ به integer `IRR` مرزی تبدیل شود. مبلغ ارسالی مرورگر یا query string MUST نادیده گرفته شود و float MUST استفاده نشود.

#### Scenario: دست‌کاری مبلغ مرورگر
- **WHEN** مشتری مقداری متفاوت از total سفارش در request مرورگر قرار می‌دهد
- **THEN** افزونه مقدار مرورگر را استفاده نمی‌کند و فقط مبلغ `IRR` تبدیل‌شده از snapshot سفارش را به سامانه می‌فرستد

#### Scenario: تبدیل تومان به ریال
- **WHEN** snapshot سفارش amount برابر ۱۲۵۰۰۰ و currency برابر `IRT` دارد
- **THEN** attempt مقدار اصلی قابل audit را حفظ و API مقدار integer برابر ۱۲۵۰۰۰۰ با currency=`IRR` دریافت می‌کند

#### Scenario: ارز یا مبلغ غیرقابل تبدیل
- **WHEN** currency سفارش غیر از `IRT` است یا تبدیل صحیح باعث overflow/مقدار نامعتبر می‌شود
- **THEN** create API فراخوانی نمی‌شود و روش پرداخت با خطای قابل اقدام برای مدیر unavailable می‌ماند

### Requirement: تلاش محلی پیش از تماس خارجی ایجاد می‌شود
افزونه MUST پیش از create API یک payment attempt با request ID یکتا، order ID، amount، currency و status برابر created ثبت کند. تماس خارجی MUST خارج از transaction یا lock دیتابیس انجام شود.

#### Scenario: ایجاد موفق attempt
- **WHEN** یک سفارش معتبر برای اولین بار process_payment می‌شود
- **THEN** یک attempt قابل audit پیش از ارسال درخواست خارجی ایجاد می‌گردد

#### Scenario: شکست API پس از ایجاد attempt
- **WHEN** تماس create با خطای قطعی یا transient شکست می‌خورد
- **THEN** attempt حذف نمی‌شود و نتیجه typed برای retry یا پشتیبانی ثبت می‌گردد

### Requirement: شروع پرداخت در برابر double-submit ایمن است
پردازش چندباره یک checkout request MUST پرداخت ناخواسته تکراری ایجاد نکند. retry همان create نامطمئن MUST از همان request ID و idempotency key استفاده کند؛ تصمیم به ساخت attempt جدید MUST فقط پس از تعیین تکلیف attempt قبلی و مطابق state machine باشد.

#### Scenario: دوبار کلیک روی پرداخت
- **WHEN** دو درخواست هم‌زمان برای یک order و همان attempt منطقی وارد می‌شود
- **THEN** حداکثر یک create منطقی در سامانه واسط ساخته می‌شود و هر دو مسیر به نتیجه سازگار می‌رسند

#### Scenario: تلاش جدید پس از شکست نهایی
- **WHEN** attempt قبلی failed، canceled یا expired قطعی است و کاربر دوباره پرداخت را آغاز می‌کند
- **THEN** attempt جدید با request ID جدید ساخته می‌شود و تاریخچه attempt قبلی حفظ می‌گردد

### Requirement: فقط redirect تأییدشده سامانه استفاده می‌شود
پس از پاسخ create معتبر، افزونه MUST payment ID و redirect URL امن را به attempt متصل و مشتری را به همان URL هدایت کند. افزونه یا مشتری MUST هیچ PSP یا مسیر مالی جایگزینی انتخاب نکنند.

#### Scenario: پاسخ create معتبر
- **WHEN** پاسخ create امضا، schema و allowlist معتبر دارد
- **THEN** attempt به redirect_ready منتقل و redirect همان سامانه به WooCommerce برگردانده می‌شود

#### Scenario: پاسخ ناقص
- **WHEN** payment ID، redirect URL یا فیلد اجباری پاسخ وجود ندارد
- **THEN** redirect انجام نمی‌شود و سفارش paid نمی‌گردد

### Requirement: خطای شروع پرداخت برای کاربر قابل بازیابی است
خطای create MUST پیام عمومی و غیرحساس به مشتری بدهد، سفارش را paid نکند و امکان retry امن از checkout یا My Account را حفظ کند. جزئیات typed خطا MUST فقط در audit/log امن در دسترس مدیر باشد.

#### Scenario: timeout سامانه
- **WHEN** create API timeout می‌شود و نتیجه ساخت پرداخت نامعلوم است
- **THEN** افزونه وضعیت را مبهم ثبت می‌کند، با همان idempotency key قابل بازیابی می‌ماند و پرداخت دوم حدسی نمی‌سازد

### Requirement: بازگشت مرورگر فقط تجربه کاربر را هدایت می‌کند
route بازگشت مرورگر MUST هیچ state مالی را تغییر ندهد و MUST به پارامتر status اعتماد نکند. route MAY یک verify job idempotent برای attempt شناخته‌شده schedule کند و سپس کاربر را به صفحه امن وضعیت/سفارش هدایت نماید.

#### Scenario: return جعلی با success
- **WHEN** مهاجم route بازگشت را با `status=success` یا payment ID ساختگی فراخوانی می‌کند
- **THEN** هیچ سفارش paid و هیچ لایسنس صادر نمی‌شود

#### Scenario: بازگشت قبل از notification
- **WHEN** کاربر پیش از رسیدن اعلان معتبر به فروشگاه برمی‌گردد
- **THEN** پیام «در حال بررسی» می‌بیند و verify پس‌زمینه بدون تغییر مستقیم مالی schedule می‌شود

#### Scenario: کاربر بازنمی‌گردد
- **WHEN** پرداخت انجام شده ولی مرورگر هرگز به فروشگاه بازنمی‌گردد
- **THEN** notification یا reconciliation مستقل می‌تواند سفارش را پس از verify کامل کند
