## Purpose

این قابلیت قرارداد قابل‌تست و امن میان فروشگاه و سامانه واسط را برای ایجاد درخواست پرداخت، دریافت اعلان و استعلام نتیجه قطعی تعریف می‌کند.

## ADDED Requirements

### Requirement: قرارداد API نسخه‌دار و مالکیت آن مشخص است
اسناد `docs/contracts/v1/` SHALL مرجع رسمی قرارداد فروشگاه باشند و تیم سامانه واسط MUST پیش از اتصال واقعی انطباق خود را با OpenAPI 3.1.1 و اسناد امنیت، وضعیت، خطا و بردارهای تست آن اثبات کند. endpointهای نسخه ۱ MUST دقیقاً `POST /api/v1/payment-requests`، `GET /api/v1/payments/{payment_id}` و notification فروشگاه در `POST /wp-json/rpb/v1/payment-notifications` باشند. تغییر شکستن‌زا MUST فقط با نسخه API جدید و ADR انجام شود.

#### Scenario: استفاده از نسخه پشتیبانی‌شده
- **WHEN** افزونه یک درخواست مطابق Contract v1 به endpoint نسخه v1 ارسال می‌کند
- **THEN** سامانه واسط آن را مطابق همان schema و catalog وضعیت پاسخ می‌دهد

#### Scenario: دریافت وضعیت ناشناخته
- **WHEN** پاسخ سامانه شامل status خارج از allowlist قرارداد است
- **THEN** افزونه پاسخ را نامعتبر ثبت می‌کند، سفارش را paid نمی‌کند و رخداد عملیاتی ایجاد می‌کند

#### Scenario: سامانه واقعی هنوز آماده نیست
- **WHEN** گیت داخلی قرارداد پاس شده ولی سامانه Test واقعی یا credential آن تحویل نشده است
- **THEN** توسعه افزونه فقط علیه Mock هم‌شکل قرارداد ادامه می‌یابد و اتصال Production تا conformance و UAT مشترک غیرفعال می‌ماند

### Requirement: مرز مبلغ فقط integer IRR است
فروشگاه با currency داخلی `IRT` MUST مبلغ snapshot سفارش را بدون float و با ضریب صحیح ۱۰ به `IRR` تبدیل کند. Contract v1 MUST فقط amount صحیح مثبت و currency ثابت `IRR` را بپذیرد. هر currency دیگر یا مقداری که تبدیل دقیق و بدون overflow ندارد MUST پیش از create رد شود.

#### Scenario: تبدیل مبلغ فروشگاه
- **WHEN** total قطعی سفارش برابر ۱۲۵۰۰۰ تومان است
- **THEN** درخواست API مقدار `amount=1250000` و `currency=IRR` دارد

#### Scenario: currency پشتیبانی‌نشده
- **WHEN** snapshot سفارش currency غیر از `IRT` دارد
- **THEN** روش پرداخت unavailable می‌شود و هیچ درخواست خارجی ساخته نمی‌شود

### Requirement: ایجاد پرداخت idempotent است
درخواست create MUST شامل `merchant_order_id`، `payment_request_id` یکتا، مبلغ integer، currency، `return_url` و `notify_url` باشد و header `Idempotency-Key` MUST برابر همان `payment_request_id` باشد. سامانه واسط MUST تکرار همان کلید با همان payload را به همان پرداخت منطقی نگاشت کند.

#### Scenario: تکرار create پس از timeout
- **WHEN** فروشگاه پاسخ create را دریافت نکرده و همان درخواست را با همان idempotency key و payload تکرار می‌کند
- **THEN** سامانه واسط همان `payment_id` و نتیجه منطقی قبلی را برمی‌گرداند و پرداخت دوم ایجاد نمی‌کند

#### Scenario: استفاده مجدد از کلید با payload متفاوت
- **WHEN** یک idempotency key با مبلغ، currency یا سفارش متفاوت ارسال می‌شود
- **THEN** سامانه واسط درخواست را با conflict صریح رد می‌کند و افزونه آن را رخداد امنیتی/مالی تلقی می‌کند

### Requirement: پیام‌های ماشین‌به‌ماشین امضاشده هستند
در Contract v1 تمام درخواست‌های create/status/notification و تمام پاسخ‌های آن‌ها، شامل خطا، MUST با `RPB-HMAC-V1` و HMAC-SHA256 امضا شوند. کلیدها MUST برای محیط و جهت پیام جدا باشند. headerهای `X-RPB-Signature-Version`، `X-RPB-Merchant-Id`، `X-RPB-Key-Id`، `X-RPB-Timestamp`، `X-RPB-Nonce` و `X-RPB-Signature` اجباری‌اند؛ response MUST علاوه بر آن `X-RPB-Request-Nonce` داشته باشد. canonicalization MUST دقیقاً مطابق `security.md`، روی raw UTF-8 body و با LF بدون newline پایانی انجام شود؛ endpoint امضاشده v1 MUST query string را رد کند و signature MUST lowercase hex باشد. مقایسه امضا MUST زمان‌ثابت باشد.

#### Scenario: امضای معتبر
- **WHEN** پیام با key ID شناخته‌شده، canonicalization مشترک و signature صحیح دریافت می‌شود
- **THEN** احراز هویت پیام موفق می‌شود و پردازش می‌تواند به مرحله schema validation برود

#### Scenario: امضای غلط یا بدنه دست‌کاری‌شده
- **WHEN** signature با canonical string محاسبه‌شده تطابق ندارد
- **THEN** پیام بدون ایجاد تغییر مالی رد می‌شود و خطای sanitize‌شده ثبت می‌گردد

#### Scenario: چرخش کلید
- **WHEN** در بازه rotation دو key ID معتبر طبق برنامه عملیاتی وجود دارد
- **THEN** هر پیام فقط با secret متناظر key ID خودش بررسی می‌شود و secret در response یا log افشا نمی‌گردد

#### Scenario: پاسخ معتبر به درخواست دیگری تعلق دارد
- **WHEN** امضای response معتبر است اما `X-RPB-Request-Nonce` با nonce درخواست جاری یکسان نیست
- **THEN** افزونه پاسخ را رد می‌کند و هیچ state مالی تغییر نمی‌یابد

### Requirement: replay پیام ورودی مسدود می‌شود
هر پیام ورودی machine-to-machine MUST دارای timestamp و nonce UUID یک‌بارمصرف باشد. گیرنده MUST پنجره زمانی حداکثر ۳۰۰ ثانیه را اعمال کند و claim کردن nonce را بر اساس merchant، جهت، key ID و hash nonce به‌صورت اتمیک انجام دهد. nonce MUST حداقل ۱۰ دقیقه نگهداری شود.

#### Scenario: timestamp منقضی
- **WHEN** اختلاف timestamp پیام با ساعت معتبر سرور از پنجره مجاز بیشتر است
- **THEN** پیام پیش از هر تغییر وضعیت مالی رد می‌شود

#### Scenario: nonce تکراری
- **WHEN** nonce قبلاً برای همان key ID claim شده است
- **THEN** تلاش replay رد می‌شود و verify یا تکمیل سفارش دوباره schedule نمی‌شود

### Requirement: status API تنها مرجع قطعی نتیجه خارجی است
سامانه واسط MUST endpoint استعلامی ارائه کند که `payment_id`، `merchant_order_id`، `payment_request_id`، amount، currency، status، transaction ID و زمان‌های مرتبط را برگرداند. status برابر paid MUST فقط پس از verify قطعی سامانه واسط با PSP تولید شود.

#### Scenario: استعلام پرداخت موفق
- **WHEN** افزونه یک `payment_id` موجود را استعلام می‌کند و سامانه آن را قطعی verify کرده است
- **THEN** پاسخ امضاشده status برابر paid و شناسه تراکنش پایدار را برمی‌گرداند

#### Scenario: پرداخت هنوز تعیین تکلیف نشده
- **WHEN** نتیجه قطعی مالی هنوز در سامانه واسط موجود نیست
- **THEN** پاسخ status غیرنهایی و قابل‌طبقه‌بندی برمی‌گرداند و هرگز موفقیت حدسی اعلام نمی‌کند

### Requirement: خطاها typed و قابل تصمیم‌گیری هستند
هر endpoint MUST خطاهای validation، authentication، authorization، conflict، business، rate limit و transient service را با code پایدار، HTTP status مشخص، `retryable` و correlation ID مطابق `statuses-and-errors.md` برگرداند. هیچ خطا MUST شامل secret، signature، اطلاعات کارت یا stack trace داخلی نباشد و response خطا نیز MUST امضا شود.

#### Scenario: خطای قابل retry
- **WHEN** سامانه با خطای transient تعریف‌شده مانند 503، 429 یا timeout مواجه است
- **THEN** افزونه خطا را retryable طبقه‌بندی می‌کند بدون اینکه سفارش را paid یا failed قطعی کند

#### Scenario: خطای business نهایی
- **WHEN** سامانه وضعیت expired، canceled یا failed معتبر برمی‌گرداند
- **THEN** افزونه همان نتیجه غیرموفق را ثبت می‌کند و retry مالی بی‌نهایت انجام نمی‌دهد

### Requirement: ارتباط و مقصد redirect محدود و امن است
تمام ارتباط production MUST روی HTTPS باشد. base URL و redirect hostها MUST از allowlist محیط انتخاب شوند و افزونه MUST URL دلخواه از ورودی مرورگر یا payload سفارش را رد کند.

#### Scenario: redirect به host غیرمجاز
- **WHEN** پاسخ create شامل redirect URL با scheme غیر HTTPS یا host خارج از allowlist است
- **THEN** افزونه redirect را رد می‌کند، تلاش را create_failed نگه می‌دارد و به مشتری پیام عمومی می‌دهد

### Requirement: داده مبادله‌شده حداقلی است
درخواست‌ها MUST فقط داده لازم برای routing پرداخت و تطبیق سفارش را حمل کنند. افزونه و سامانه MUST از ارسال، ذخیره یا log کردن PAN کامل، CVV2، OTP، session/cookie، secret، signature و payload خام حساس خودداری کنند.

#### Scenario: ثبت رخداد ارتباط
- **WHEN** create، status یا notification ثبت عملیاتی می‌شود
- **THEN** log فقط identifierها، result code، مدت اجرا و داده redacted را نگه می‌دارد
