# قرارداد سامانه واسط پرداخت — نسخه ۱

این پوشه مرجع رسمی ارتباط بین افزونه **Rahbar Payment Bridge** و سامانه واسط شرکت است. سامانه واسط مسئول انتخاب درگاه/حساب و تعامل با PSP است؛ افزونه فقط یک درخواست پرداخت ایجاد می‌کند، کاربر را به URL اعلام‌شده می‌فرستد و نتیجه را از مسیر server-to-server راستی‌آزمایی می‌کند.

## ترتیب اعتبار اسناد

در صورت تعارض، ترتیب زیر ملاک است:

1. `openapi.yaml` برای endpoint، header، schema و کد HTTP
2. `security.md` برای امضا، canonicalization، replay protection و کلیدها
3. `statuses-and-errors.md` برای معنای وضعیت، انتقال‌ها و خطاها
4. `test-vectors.json` برای خروجی دقیق رمزنگاری
5. فایل‌های `examples/` فقط برای نمونه خوانا

## جریان اصلی

1. افزونه مبلغ سفارش را از `IRT` به `IRR` با ضرب صحیح در ۱۰ تبدیل می‌کند.
2. افزونه با `POST /api/v1/payment-requests` یک پرداخت می‌سازد.
3. سامانه واسط یک `payment_id` و `redirect_url` برمی‌گرداند.
4. مرورگر کاربر به `redirect_url` می‌رود؛ تصمیم درباره PSP کاملاً داخل سامانه واسط است.
5. سامانه واسط پس از بازگشت از PSP، کاربر را به `return_url` فروشگاه برمی‌گرداند و notification امضاشده می‌فرستد.
6. افزونه هر داده مرورگر و notification را فقط trigger می‌داند و با `GET /api/v1/payments/{payment_id}` وضعیت معتبر را می‌گیرد.
7. فقط وضعیت `paid` همراه با تطبیق دقیق شناسه سفارش، شناسه درخواست، مبلغ، ارز و `transaction_id` اجازه تکمیل اتمیک سفارش را می‌دهد.
8. صدور لایسنس SpotPlayer بعد از پرداخت قطعی و به‌صورت asynchronous انجام می‌شود.

## endpointهای نسخه ۱

- سامانه واسط: `POST /api/v1/payment-requests`
- سامانه واسط: `GET /api/v1/payments/{payment_id}`
- فروشگاه: `POST /wp-json/rpb/v1/payment-notifications`
- بازگشت مرورگر: `GET /?wc-api=rahbar_payment_bridge_return&payment_id={payment_id}`

بازگشت مرورگر API مالی معتبر نیست و امضای آن نیز جای استعلام وضعیت را نمی‌گیرد.

## قواعد پایه

- همه ارتباط‌های غیرمحلی فقط روی HTTPS هستند.
- همه درخواست‌ها و پاسخ‌های machine-to-machine امضای HMAC دارند.
- endpointهای امضاشده نسخه ۱ query string نمی‌پذیرند.
- مبلغ فقط integer و ارز API فقط `IRR` است.
- `payment_request_id` و `Idempotency-Key` برای یک تلاش منطقی ثابت می‌مانند.
- notification تحویل حداقل یک‌باره دارد؛ گیرنده باید idempotent باشد.
- `paid` نهایی و برگشت‌ناپذیر است. refund/chargeback در قرارداد نسخه ۱ نیست.

## نسخه‌بندی و تغییر

- نسخه سند: `1.0.0`
- نسخه مسیر API: `v1`
- افزودن field اختیاری می‌تواند backward-compatible باشد.
- حذف/تغییر نوع field، تغییر canonical signature، تغییر معنای status یا endpoint شکستن‌زا است و به `v2` و ADR نیاز دارد.
- فروشگاه field ناشناخته را برای تصمیم مالی نادیده نمی‌گیرد؛ schemaهای حساس `additionalProperties: false` دارند.

## اطلاعاتی که تیم سامانه باید تحویل دهد

- نام رسمی سامانه و مالک فنی/عملیاتی
- Base URL واقعی Test و Production
- `merchant_id` هر محیط و `key_id`های فعال
- کلیدهای جهت‌دار هر محیط از کانال امن
- IPهای خروجی فقط برای دفاع تکمیلی، نه جایگزین HMAC
- محدودیت نرخ و ظرفیت مورد توافق
- راه ارتباط رخدادهای عملیاتی و SLA پاسخ‌گویی
- نتیجه تست بردارها، تست انطباق و صورت‌جلسه UAT

دامنه‌های نمونه در OpenAPI placeholder هستند و نباید در تنظیمات واقعی فعال شوند.

