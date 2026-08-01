# پروپوزال فنی و نیازمندی‌های سامانه واسط پرداخت

تاریخ تهیه: ۱۴۰۵/۰۵/۰۸  
پروژه: فروشگاه «آخر رهبر»  
وضعیت سند: نسخه پیشنهادی برای مذاکره، برآورد و عقد قرارداد فنی

## ۱. خلاصه مدیریتی

هدف این پروژه جایگزین‌کردن اتصال مستقیم فروشگاه به درگاه بانکی با یک «سامانه واسط پرداخت متعلق به مجموعه» است. کاربر پس از ثبت سفارش از فروشگاه به سامانه واسط هدایت می‌شود؛ سامانه واسط درگاه واقعی را انتخاب می‌کند، پرداخت را انجام می‌دهد و نتیجه را از طریق ارتباط امن سروربه‌سرور به فروشگاه اعلام می‌کند. فروشگاه پس از راستی‌آزمایی مستقل نتیجه، سفارش را پرداخت‌شده می‌کند و دسترسی دوره را برای همان کاربر فعال می‌سازد.

تصمیم معماری اصلی:

- تغییر ساده لینک دکمه پرداخت کافی و امن نیست.
- باید در فروشگاه یک افزونه درگاه ووکامرس جدید و مستقل ساخته شود.
- نتیجه‌ای که در مرورگر یا query string برمی‌گردد، هرگز مبنای بازکردن دوره نیست.
- مرجع نهایی پرداخت، پاسخ امضاشده سرور واسط به‌علاوه استعلام سروربه‌سرور است.
- ایجاد دسترسی دوره باید idempotent و ترجیحاً از طریق صف پس‌زمینه انجام شود.

## ۲. نتیجه بررسی وضعیت فعلی پروژه

بر اساس بررسی کد موجود:

- پروژه WordPress 7.0.2 و WooCommerce 10.8.1 است.
- افزونه فعلی درگاه، `gateway-woocommerce-multiplexing-main` نسخه 1.6 و متصل به زیبال است.
- افزونه دوره/لایسنس، SpotPlayer نسخه 17.0.1 است.
- درگاه فعلی سفارش را به صفحه پرداخت زیبال می‌برد و در callback پس از verify، متد `payment_complete()` را اجرا می‌کند.
- درگاه فعلی برای callback از MD5 روی شناسه سفارش، مبلغ و merchant استفاده می‌کند و داده امنیتی را در URL می‌گذارد. این الگو نباید به سامانه جدید منتقل شود.
- افزونه فعلی در بعضی نقاط از `new WC_Order` و `update_post_meta` استفاده می‌کند و اعلام سازگاری HPOS ندارد؛ افزونه جدید باید فقط از WooCommerce CRUD استفاده کند.
- SpotPlayer فعلی ایجاد لایسنس را هنگام مشاهده جزئیات سفارش اجرا می‌کند. برای فعال‌سازی فوری، باید پس از قطعی‌شدن پرداخت یک job مستقل و idempotent برای ایجاد لایسنس زمان‌بندی شود.
- به‌دلیل در دسترس نبودن دیتابیس در محیط بررسی، فعال‌بودن HPOS، نوع checkout کلاسیک/Block و تنظیم واحد پول در مرحله Discovery محیط staging باید قطعی شود.

نتیجه: افزونه فعلی نباید با چند تغییر جزئی به واسط جدید تبدیل شود. ساخت افزونه‌ای کوچک، مستقل و قابل rollback ریسک کمتری دارد.

## ۳. محدوده پروژه

### ۳.۱. محدوده MVP

- ایجاد session پرداخت در واسط
- دریافت URL امن پرداخت و انتقال کاربر
- انتخاب درگاه توسط واسط
- دریافت و نگهداری نتیجه پرداخت در واسط
- ارسال webhook امضاشده به فروشگاه
- استعلام نتیجه توسط فروشگاه
- تطبیق مبلغ، ارز، شناسه سفارش و شناسه پرداخت
- پرداخت‌شده‌کردن سفارش با API ووکامرس
- فعال‌سازی دوره/ساخت لایسنس SpotPlayer
- مدیریت callback تکراری، تأخیر و قطعی
- گزارش و لاگ ممیزی
- sandbox و سناریوهای تست
- سازگاری با HPOS و Checkout Blocks

### ۳.۲. خارج از MVP، مگر اینکه صریحاً سفارش داده شود

- بازپرداخت خودکار
- پرداخت چندمرحله‌ای یا قسطی
- تسهیم وجه
- کیف پول در خود سامانه واسط
- تسویه‌حساب مالی بین چند پذیرنده
- پرداخت دوره‌ای/اشتراک
- پنل گزارش مالی پیشرفته
- اپلیکیشن موبایل

این موارد باید در قرارداد به‌عنوان فاز دوم یا Change Request تعریف شوند.

## ۴. معماری و جریان استاندارد

سه جزء داریم:

1. فروشگاه: سایت فعلی و مالک سفارش/دوره
2. واسط: دامنه متعلق به مجموعه و هماهنگ‌کننده درگاه‌ها
3. PSP/درگاه: زیبال یا هر ارائه‌دهنده منتخب واسط

```mermaid
sequenceDiagram
    participant U as کاربر
    participant S as فروشگاه
    participant M as واسط پرداخت
    participant P as درگاه

    U->>S: ثبت سفارش و انتخاب پرداخت
    S->>S: ایجاد order در وضعیت pending
    S->>M: POST /payment-sessions (امضاشده و idempotent)
    M-->>S: payment_id + redirect_url (امضاشده)
    S-->>U: Redirect به دامنه واسط
    M->>P: ایجاد تراکنش در درگاه منتخب
    P-->>U: صفحه پرداخت
    P-->>M: callback نتیجه
    M->>P: verify تراکنش
    P-->>M: نتیجه قطعی
    M->>S: webhook امضاشده
    S->>M: GET /payments/{id} برای استعلام مستقل
    M-->>S: وضعیت قطعی + مبلغ + مرجع
    S->>S: payment_complete فقط یک‌بار
    S->>S: صف فعال‌سازی دوره/لایسنس
    S-->>M: HTTP 200
    M-->>U: Redirect به صفحه نتیجه فروشگاه
    U->>S: مشاهده نتیجه سفارش
```

### اصل حیاتی

`return_url` برای تجربه کاربر است؛ `webhook + verify` برای تغییر وضعیت مالی است. بازگشت مرورگر به‌تنهایی هیچ دسترسی ایجاد نمی‌کند.

## ۵. قرارداد API پیشنهادی

نسخه API باید از ابتدا در URL یا header مشخص باشد؛ برای نمونه:

`https://pay.example.com/api/v1`

### ۵.۱. ایجاد session پرداخت

`POST /api/v1/payment-sessions`

Headerهای الزامی:

```text
Content-Type: application/json
Accept: application/json
X-Merchant-Id: merchant_lastrahbar
X-Key-Id: store-2026-01
X-Timestamp: 1785400000
X-Nonce: 92c0ee56-5d6c-4abc-ae5f-d00f4a7d705a
Idempotency-Key: 30d69c35-6334-4c2a-8282-2d77772598c8
X-Content-SHA256: <base64-or-hex-digest>
X-Signature: <base64-signature>
```

Body پیشنهادی:

```json
{
  "api_version": "2026-01-01",
  "request_id": "30d69c35-6334-4c2a-8282-2d77772598c8",
  "order_ref": "ord_4ddff23f4a0b4ef9",
  "attempt_id": "att_89c648e45de64ba2",
  "amount": 1250000,
  "currency": "IRR",
  "description": "خرید دوره",
  "customer": {
    "mobile": "09xxxxxxxxx"
  },
  "return_url": "https://store.example.com/checkout/payment-result",
  "expires_at": "2026-07-30T12:30:00Z",
  "metadata": {
    "store_order_number": "12345"
  }
}
```

قواعد:

- `amount` فقط عدد صحیح و بدون اعشار است.
- واحد پول باید صریحاً `IRR` یا واحد توافق‌شده باشد؛ استفاده مبهم از «تومان» ممنوع است.
- پیشنهاد اصلی، نرمال‌سازی مبلغ به ریال در مرز ارتباطی است.
- `order_ref` باید شناسه عمومی غیرقابل‌حدس یا UUID باشد؛ شناسه خام دیتابیس به‌تنهایی کافی نیست.
- هر تلاش پرداخت `attempt_id` جدا دارد، اما به همان سفارش متصل است.
- `Idempotency-Key` با retry تغییر نمی‌کند.
- واسط باید برای یک idempotency key و body یکسان، دقیقاً همان پاسخ را برگرداند.
- استفاده مجدد از همان key با body متفاوت باید `409 Conflict` بدهد.
- URL وبهوک در هر درخواست ارسال نشود؛ در تنظیمات پذیرنده از قبل ثبت شود تا SSRF ایجاد نشود.
- `return_url` نیز باید روی allowlist دامنه و مسیرهای از قبل توافق‌شده بررسی شود.
- اطلاعات اقلام سفارش فقط در صورت نیاز نمایشی ارسال شود. برای پرداخت، مبلغ کل و مرجع سفارش کافی است.

پاسخ موفق:

```json
{
  "request_id": "30d69c35-6334-4c2a-8282-2d77772598c8",
  "payment_id": "pay_01J4H7M2R4K7X8",
  "status": "pending",
  "amount": 1250000,
  "currency": "IRR",
  "redirect_url": "https://pay.example.com/p/pay_01J4H7M2R4K7X8?t=<one-time-token>",
  "expires_at": "2026-07-30T12:30:00Z"
}
```

پاسخ نیز باید امضا شود. فروشگاه فقط `redirect_url` با HTTPS و host از پیش مجاز را قبول می‌کند.

### ۵.۲. استعلام قطعی پرداخت

`GET /api/v1/payments/{payment_id}`

این درخواست سروربه‌سرور و امضاشده است. پاسخ:

```json
{
  "payment_id": "pay_01J4H7M2R4K7X8",
  "order_ref": "ord_4ddff23f4a0b4ef9",
  "attempt_id": "att_89c648e45de64ba2",
  "status": "paid",
  "amount": 1250000,
  "currency": "IRR",
  "gateway": "zibal",
  "gateway_transaction_id": "48392101",
  "reference_number": "123456789012",
  "paid_at": "2026-07-30T12:04:31Z",
  "updated_at": "2026-07-30T12:04:34Z"
}
```

فروشگاه فقط وقتی سفارش را paid می‌کند که همه موارد زیر برقرار باشند:

- امضای پاسخ معتبر باشد.
- `payment_id` قبلاً برای همان سفارش ذخیره شده باشد.
- `order_ref` و `attempt_id` متعلق به همان سفارش باشند.
- `status` برابر `paid` باشد.
- مبلغ و ارز دقیقاً با سفارش تطبیق داشته باشند.
- transaction/reference نامعتبر یا متعلق به سفارش دیگری نباشد.
- سفارش قبلاً توسط پرداخت دیگری paid نشده باشد.

### ۵.۳. webhook نتیجه

Endpoint ثابت فروشگاه، برای نمونه:

`POST https://store.example.com/wp-json/rahbar-pay/v1/webhooks/payment`

Body:

```json
{
  "event_id": "evt_01J4H7P62B28CY",
  "event_type": "payment.updated",
  "created_at": "2026-07-30T12:04:35Z",
  "merchant_id": "merchant_lastrahbar",
  "data": {
    "payment_id": "pay_01J4H7M2R4K7X8",
    "order_ref": "ord_4ddff23f4a0b4ef9",
    "attempt_id": "att_89c648e45de64ba2",
    "status": "paid",
    "amount": 1250000,
    "currency": "IRR",
    "gateway": "zibal",
    "gateway_transaction_id": "48392101",
    "reference_number": "123456789012",
    "paid_at": "2026-07-30T12:04:31Z"
  }
}
```

قواعد webhook:

- Headerهای امضا، timestamp، nonce و key id اجباری‌اند.
- هر `event_id` یکتا است.
- retry همان رویداد باید همان `event_id` و همان body را داشته باشد.
- دریافت تکراری رویداد موفق، پاسخ `200` می‌گیرد و اثر مالی تکرار نمی‌شود.
- واسط در timeout یا پاسخ 5xx با backoff نمایی حداقل تا ۲۴ ساعت retry می‌کند.
- فروشگاه پس از اعتبارسنجی و ثبت امن رویداد، سریع پاسخ می‌دهد؛ عملیات کند مانند ساخت لایسنس داخل webhook انجام نمی‌شود.
- وبهوک `failed` یا `expired` اجازه ندارد سفارش paid را عقب برگرداند.
- وبهوک paid آغازگر استعلام مستقل است؛ داده مرورگر یا webhook بدون تطبیق نهایی کافی نیست.

پاسخ نمونه:

```json
{
  "received": true,
  "event_id": "evt_01J4H7P62B28CY"
}
```

### ۵.۴. API مغایرت‌گیری

حداقل یکی از این دو قابلیت لازم است:

- `GET /api/v1/payments?updated_since=<timestamp>&cursor=<cursor>`
- گزارش روزانه امضاشده تراکنش‌های paid/refunded

این قابلیت برای بازیابی webhook ازدست‌رفته و مغایرت‌گیری مالی ضروری است.

## ۶. امضا و امنیت رفت‌وبرگشت

### ۶.۱. گزینه پیشنهادی

برای اجرای ساده و قابل‌اعتماد:

- HTTPS اجباری
- HMAC-SHA256 با دو secret مستقل برای دو جهت ارتباط
- `key_id` برای rotation
- timestamp و nonce برای جلوگیری از replay
- digest بدنه و canonical string مشخص

دو کلید مستقل:

- کلید امضای درخواست‌های فروشگاه به واسط
- کلید امضای webhook/پاسخ‌های واسط به فروشگاه

استفاده از یک secret مشترک برای همه پذیرندگان یا هر دو جهت ممنوع است.

برای سطح امنیت و قابلیت تفکیک مسئولیت بالاتر، Ed25519 یا HTTP Message Signatures مطابق RFC 9421 با private key جدا برای هر طرف ترجیح دارد.

### ۶.۲. رشته canonical برای HMAC

تیم واسط باید دقیقاً شیوه canonicalization را در مستند API تثبیت کند. نمونه:

```text
HTTP_METHOD
PATH_AND_QUERY
X_TIMESTAMP
X_NONCE
IDEMPOTENCY_KEY
LOWERCASE_HEX_SHA256_OF_RAW_BODY
```

سپس:

```text
signature = Base64(HMAC-SHA256(secret, canonical_string))
```

قواعد اعتبارسنجی:

- مقایسه signature به‌شکل constant-time
- حداکثر اختلاف ساعت پیشنهادی: ۵ دقیقه
- nonce یک‌بارمصرف و ثبت‌شده حداقل تا پایان پنجره replay
- پوشش method، path، query، timestamp، nonce، idempotency key و hash بدنه در امضا
- امضا روی raw body پیش از parse
- ردکردن body تغییرکرده، timestamp قدیمی و nonce تکراری
- همگام‌سازی ساعت سرورها با NTP

### ۶.۳. کنترل‌های امنیتی الزامی

- فقط TLS 1.2 یا بالاتر و certificate معتبر
- امکان mTLS برای ارتباطات با ارزش بالا
- allowlist دامنه redirect و return
- IP allowlist فقط لایه کمکی است و جای امضا را نمی‌گیرد
- rate limit بر اساس merchant و endpoint
- محدودیت اندازه body و فقط `application/json`
- ردکردن methodهای غیرمجاز
- اعتبارسنجی schema و نوع تمام فیلدها
- timeout مشخص برای ارتباطات
- عدم retry کورِ ایجاد پرداخت بدون idempotency
- عدم ذخیره secret در Git، دیتابیس عمومی یا پنل قابل‌مشاهده
- نگهداری secret در Secret Manager؛ در هاست ساده، فایل خارج web root با دسترسی محدود
- پشتیبانی از rotation بدون downtime: پذیرش موقت کلید قبلی و جدید با `key_id`
- فرآیند revoke فوری در رخداد امنیتی
- WAF و مانیتورینگ روی endpointهای عمومی
- ثبت audit log قبل و بعد از تغییر وضعیت مالی
- حذف/ماسک‌کردن موبایل، token، signature و اطلاعات حساس در log
- عدم نمایش stack trace یا خطای داخلی در پاسخ عمومی
- `Cache-Control: no-store` برای پاسخ‌های حساس
- عدم cache کامل endpoint وبهوک و صفحه نتیجه

### ۶.۴. داده‌هایی که نباید مبادله شوند

- شماره کامل کارت
- CVV2
- رمز پویا/OTP
- تاریخ انقضای کارت
- رمز ورود کاربر
- session/cookie وردپرس
- merchant secret در URL یا body
- اطلاعات شخصی غیرضروری

در صورت نیاز پشتیبانی، فقط شماره کارت ماسک‌شده‌ای که خود PSP برمی‌گرداند نگهداری شود؛ مانند `6037-99**-****-1234`.

## ۷. ماشین وضعیت

وضعیت استاندارد پرداخت:

- `created`
- `pending`
- `paid`
- `failed`
- `canceled`
- `expired`
- `refunded`
- `partially_refunded`

قواعد:

- `paid` یک وضعیت مالی قطعی است و با callback متأخر به failed/canceled برنمی‌گردد.
- چند تلاش پرداخت برای یک سفارش مجاز است، اما فقط یک تلاش می‌تواند سفارش را paid کند.
- اگر دو پرداخت برای یک سفارش واقعاً موفق شدند، مورد دوم باید وارد صف مغایرت و بازپرداخت دستی/خودکار شود.
- `pending` نباید دوره را باز کند.
- `failed/canceled/expired` دسترسی ایجاد نمی‌کنند.
- بازپرداخت الزاماً به معنی لغو خودکار دسترسی دوره نیست؛ سیاست کسب‌وکار باید جداگانه تعیین شود.

نگاشت پیشنهادی به ووکامرس:

| وضعیت واسط | وضعیت/عمل فروشگاه |
|---|---|
| created/pending | pending payment |
| paid | `payment_complete(transaction_id)` |
| failed | failed، فقط اگر سفارش paid نشده |
| canceled | cancelled یا بازگشت به پرداخت طبق سیاست |
| expired | failed/cancelled طبق سیاست انقضا |
| refunded | استفاده از API refund ووکامرس در فاز مربوط |

## ۸. پیاده‌سازی در فروشگاه فعلی

افزونه جدید پیشنهادی: `rahbar-payment-bridge`

اجزای افزونه:

- کلاس Gateway مبتنی بر `WC_Payment_Gateway`
- تنظیمات sandbox/production
- client امضاشده برای API واسط
- endpoint وبهوک REST
- سرویس verify و تطبیق مبلغ
- لایه idempotency و قفل هم‌زمانی
- ذخیره metadata با WooCommerce CRUD
- jobهای Action Scheduler برای verify، retry و SpotPlayer
- صفحه وضعیت/گزارش سلامت برای مدیر
- WooCommerce logger با redaction
- سازگاری HPOS
- integration مجزای Checkout Blocks در صورت Block بودن checkout

metadata پیشنهادی روی سفارش:

- `_rahbar_pay_order_ref`
- `_rahbar_pay_attempt_id`
- `_rahbar_pay_payment_id`
- `_rahbar_pay_status`
- `_rahbar_pay_gateway`
- `_rahbar_pay_reference_number`
- `_rahbar_pay_verified_at`
- `_rahbar_pay_last_event_id`
- `_rahbar_pay_course_activation_state`

هیچ secret یا raw webhook حساس در order meta ذخیره نشود.

### فعال‌سازی دوره

پس از verify موفق:

1. قفل سفارش گرفته شود.
2. وضعیت و مبلغ دوباره بررسی شود.
3. `payment_complete()` فقط یک‌بار اجرا شود.
4. transaction ID و یادداشت سفارش از طریق CRUD ذخیره شود.
5. job فعال‌سازی SpotPlayer با کلید یکتای order ID زمان‌بندی شود.
6. job بررسی کند لایسنس قبلاً ساخته نشده است.
7. در خطای موقت، retry با backoff انجام شود.
8. در خطای نهایی، سفارش paid باقی می‌ماند ولی وضعیت «نیازمند رسیدگی لایسنس» و alert مدیریتی ثبت می‌شود.

نکته: شکست SpotPlayer نباید پاسخ webhook را 5xx کند و نباید پرداخت موفق را failed کند.

## ۹. نیازمندی‌های تیم سازنده واسط

تیم واسط باید موارد زیر را تحویل دهد:

- سند OpenAPI 3.1 کامل
- فایل Postman/Insomnia و مثال امضا برای PHP
- sandbox مجزا با کلید مجزا
- production با کلید مجزا
- روش امن تبادل کلید اولیه
- مستند canonicalization و test vector امضا
- دامنه‌ها و IPهای خروجی ثابت، در صورت امکان
- فهرست دقیق statusها و کدهای خطا
- سیاست timeout و retry
- تضمین idempotency ایجاد پرداخت
- webhook retry حداقل ۲۴ ساعته
- API استعلام و API/گزارش مغایرت‌گیری
- پنل مشاهده timeline هر پرداخت
- نمایش correlation/request/event ID در پنل
- امکان rotate/revoke کلید
- امکان فعال/غیرفعال‌کردن درگاه‌ها
- الگوریتم انتخاب/failover درگاه و رفتار آن در خطا
- SLA، کانال incident و ساعات پشتیبانی
- retention لاگ مالی و سیاست backup
- runbook قطعی درگاه، قطعی فروشگاه و webhook معوق
- مستند فرآیند refund، حتی اگر خارج MVP باشد
- گزارش تست امنیت و رفع آسیب‌پذیری‌های بحرانی

### پاسخ‌هایی که باید قبل از شروع از تیم واسط گرفته شود

1. واسط مالک نتیجه قطعی کدام endpoint است؟
2. آیا قبل از paidکردن نتیجه، خودش PSP را verify می‌کند؟
3. idempotency دقیقاً چند روز نگهداری می‌شود؟
4. webhook تا چه مدت و با چه الگویی retry می‌شود؟
5. آیا API استعلام و لیست تغییرات دارد؟
6. مبلغ در چه واحدی است و چگونه round می‌شود؟
7. payment ID و transaction ID در کل سامانه یکتا هستند؟
8. چند پرداخت موفق تصادفی برای یک سفارش چگونه مدیریت می‌شود؟
9. کلیدها چگونه ساخته، تحویل، rotate و revoke می‌شوند؟
10. return URL و webhook URL چگونه allowlist می‌شوند؟
11. failover بین درگاه‌ها پیش از پرداخت و حین پرداخت چه رفتاری دارد؟
12. timeout و خطاهای نامشخص چگونه از شکست قطعی تفکیک می‌شوند؟
13. retention داده و لاگ چقدر است؟
14. مالک پاسخ‌گویی رخداد مالی و امنیتی چه کسی است؟

## ۱۰. الزامات غیرعملکردی و SLA پیشنهادی

- دسترس‌پذیری ماهانه واسط: حداقل 99.9%، به‌جز بازه نگهداری اعلام‌شده
- p95 ایجاد session در حالت عادی: کمتر از ۲ ثانیه
- timeout اتصال فروشگاه به واسط: حدود ۳ ثانیه
- timeout کل پاسخ ایجاد session: حداکثر ۱۰ ثانیه
- تحویل اولین webhook پس از قطعی‌شدن پرداخت: هدف کمتر از ۱۰ ثانیه
- retry وبهوک: backoff نمایی با jitter، حداقل تا ۲۴ ساعت
- RPO داده تراکنش: نزدیک صفر/طبق زیرساخت مورد توافق
- RTO سرویس: عدد صریح در قرارداد، پیشنهاد اولیه حداکثر ۶۰ دقیقه
- alert برای افزایش 5xx، شکست verify، webhook backlog، اختلاف مبلغ و expiry گواهی
- تمام زمان‌ها در API به UTC و ISO-8601
- correlation ID در همه درخواست‌ها و لاگ‌ها

## ۱۱. کدهای HTTP و خطای قراردادی

حداقل رفتار:

| HTTP | کاربرد |
|---|---|
| 200/201 | موفق |
| 400 | schema یا ورودی نامعتبر |
| 401 | key/signature نامعتبر |
| 403 | merchant یا عملیات غیرمجاز |
| 404 | payment پیدا نشد |
| 409 | تعارض idempotency یا وضعیت |
| 422 | مبلغ/ارز/قانون تجاری نامعتبر |
| 429 | rate limit |
| 500 | خطای داخلی |
| 502/503/504 | خطای موقت سرویس یا PSP |

ساختار خطا:

```json
{
  "error": {
    "code": "PAYMENT_AMOUNT_INVALID",
    "message": "Request could not be processed.",
    "request_id": "req_...",
    "retryable": false
  }
}
```

پیام عمومی نباید stack trace، secret یا جزئیات اتصال PSP را افشا کند.

## ۱۲. تست‌های پذیرش

تحویل زمانی پذیرفته می‌شود که موارد زیر در staging و سپس smoke production اثبات شوند:

### مسیر عادی

- ایجاد سفارش و session
- redirect فقط به دامنه مجاز
- پرداخت موفق
- webhook معتبر
- verify موفق
- paidشدن سفارش
- فعال‌شدن یک‌باره دوره/لایسنس
- نمایش صحیح صفحه تشکر

### امنیت و دستکاری

- تغییر amount در body باعث رد امضا شود.
- تغییر order_ref یا payment_id رد شود.
- signature غلط، key ناشناخته و timestamp قدیمی رد شوند.
- nonce تکراری اثر دوباره ایجاد نکند.
- پرداخت با مبلغ یا ارز متفاوت سفارش را باز نکند.
- بازگشت مرورگر جعلی، بدون webhook/verify، هیچ اثری نداشته باشد.
- redirect URL با host غیرمجاز پذیرفته نشود.
- secret و token در log ظاهر نشوند.

### تکرار و هم‌زمانی

- کلیک دوباره کاربر دو سفارش/پرداخت ناخواسته نسازد.
- retry درخواست session با همان idempotency key همان payment را برگرداند.
- webhook یکسان ۱۰ بار ارسال شود؛ فقط یک payment و یک لایسنس ایجاد شود.
- دو webhook هم‌زمان فقط یک بار اثر مالی داشته باشند.
- webhook بعد از return و webhook قبل از return هر دو درست کار کنند.
- webhook paid پس از failed سفارش را صحیح paid کند.
- webhook failed پس از paid وضعیت را عقب نبرد.

### قطعی و بازیابی

- timeout پس از ارسال create با استعلام/idempotency بازیابی شود.
- فروشگاه موقتاً 5xx بدهد و retry واسط تحویل را کامل کند.
- webhook کاملاً گم شود و reconciliation پرداخت را پیدا کند.
- PSP پاسخ نامشخص بدهد و واسط بدون verify، paid اعلام نکند.
- SpotPlayer قطع باشد؛ پرداخت حفظ و job لایسنس retry شود.

### سازگاری پروژه

- Checkout کلاسیک و/یا Block طبق وضعیت واقعی سایت
- HPOS روشن و خاموش در تست سازگاری
- پرداخت کاربر مهمان و واردشده
- محصولات مجازی/دانلودی و محصول دارای SpotPlayer
- کوپن، مالیات و مبلغ صفر
- Woo Wallet و وضعیت partial-payment در صورت باقی‌ماندن در scope
- retry پرداخت از My Account
- refund طبق scope نهایی

## ۱۳. مانیتورینگ و عملیات

داشبورد حداقل باید این شاخص‌ها را نشان دهد:

- تعداد sessionهای ساخته‌شده
- نسبت pending/paid/failed/expired
- نرخ موفقیت به تفکیک درگاه
- p95 زمان create و verify
- backlog و سن قدیمی‌ترین webhook
- تعداد signature failure و replay
- اختلاف مبلغ/ارز
- پرداخت paid بدون سفارش paid
- سفارش paid بدون لایسنس دوره
- تعداد duplicate payment برای یک سفارش

job زمان‌بندی‌شده فروشگاه:

- بررسی pendingهای قدیمی، مثلاً هر ۵ دقیقه
- reconciliation دوره‌ای با cursor
- گزارش روزانه مغایرت مالی
- retry فعال‌سازی دوره

برای هر alert باید owner، روش تشخیص، mitigation و rollback نوشته شود.

## ۱۴. برنامه اجرا و برآورد اولیه

برآورد پس از نهایی‌شدن قرارداد API دقیق می‌شود. برآورد اولیه برای MVP:

| فاز | خروجی | برآورد |
|---|---|---|
| Discovery و تثبیت قرارداد | وضعیت checkout/HPOS/currency، OpenAPI، state model | ۲ تا ۳ روز کاری |
| ساخت هسته واسط | session، connector، verify، webhook، idempotency | ۸ تا ۱۲ روز کاری |
| افزونه فروشگاه | Gateway، webhook، verify، HPOS/Blocks، logging | ۶ تا ۹ روز کاری |
| اتصال دوره و عملیات | Action Scheduler، SpotPlayer، reconciliation، alert | ۳ تا ۵ روز کاری |
| QA و امنیت | تست‌های منفی، هم‌زمانی، قطعی و UAT | ۴ تا ۶ روز کاری |
| rollout | canary، مانیتور و تحویل runbook | ۲ تا ۳ روز کاری |

با اجرای موازی دو تیم، زمان تقویمی واقع‌بینانه حدود ۳ تا ۵ هفته است. این عدد شامل اخذ قرارداد بانکی/PSP یا توسعه refund و تسهیم نیست.

### rollout پیشنهادی

1. ساخت sandbox و تست خودکار
2. staging با PSP آزمایشی
3. تولید با درصد محدود یا درگاه قابل‌فعال/غیرفعال‌سازی
4. نگه‌داشتن درگاه فعلی به‌عنوان rollback کوتاه‌مدت
5. مانیتورینگ نزدیک حداقل ۷۲ ساعت
6. افزایش کامل ترافیک
7. غیرفعال‌سازی درگاه قبلی پس از تأیید مغایرت مالی

## ۱۵. Definition of Done

پروژه تمام‌شده محسوب می‌شود اگر:

- OpenAPI، test vector امضا و runbook تحویل شده باشند.
- sandbox و production کاملاً جدا باشند.
- هیچ مسیر مرورگری نتواند سفارش را paid کند.
- تطبیق مبلغ/ارز/شناسه قبل از `payment_complete` انجام شود.
- idempotency در create، webhook، order update و license activation برقرار باشد.
- HPOS و checkout واقعی سایت تست شده باشند.
- همه تست‌های امنیتی و قطعی بحرانی قبول شوند.
- reconciliation و alert عملیاتی باشند.
- secrets قابل rotation و revoke باشند.
- rollback مستند و آزمایش شده باشد.
- مسئولیت incident مالی و امنیتی بین دو تیم مشخص باشد.

## ۱۶. متن کوتاه آماده ارسال به تیم واسط

«ما برای فروشگاه WooCommerce خود به یک سامانه واسط پرداخت نیاز داریم. فروشگاه باید از طریق API امضاشده یک payment session با مبلغ صحیح و شناسه یکتای سفارش بسازد و redirect URL دریافت کند. سامانه شما کاربر را به PSP منتخب هدایت، نتیجه را در سمت سرور verify و سپس webhook امضاشده و idempotent ارسال می‌کند. فروشگاه نتیجه را با API استعلام شما دوباره بررسی و فقط پس از تطبیق payment ID، order ref، مبلغ، ارز و status سفارش را paid می‌کند. API باید HTTPS، امضای HMAC-SHA256 یا Ed25519، timestamp، nonce، key rotation، idempotency، webhook retry حداقل ۲۴ ساعته، reconciliation API، sandbox، OpenAPI 3.1 و لاگ ممیزی داشته باشد. اطلاعات کامل کارت، CVV2 یا OTP نباید وارد هیچ‌یک از دو سامانه ما شود. لطفاً برآورد خود را بر اساس الزامات و تست‌های پذیرش این سند ارائه کنید.»

## ۱۷. منابع فنی مبنا

- WooCommerce Payment Gateway API: https://developer.woocommerce.com/docs/features/payments/payment-gateway-api/
- WooCommerce Checkout Block integration: https://developer.woocommerce.com/docs/block-development/extensible-blocks/cart-and-checkout-blocks/checkout-payment-methods/payment-method-integration
- WooCommerce HPOS recipe book: https://developer.woocommerce.com/docs/features/orders/high-performance-order-storage/recipe-book/
- OWASP REST Security Cheat Sheet: https://cheatsheetseries.owasp.org/cheatsheets/REST_Security_Cheat_Sheet.html
- OWASP Secrets Management Cheat Sheet: https://cheatsheetseries.owasp.org/cheatsheets/Secrets_Management_Cheat_Sheet.html
- RFC 9421 HTTP Message Signatures: https://www.rfc-editor.org/rfc/rfc9421.html
- PCI SSC e-commerce guidance: https://www.pcisecuritystandards.org/

