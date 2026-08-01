# الزامات Mock Server قرارداد v1

Mock برای ادامه توسعه تا آماده‌شدن سامانه واسط است و باید رفتار قرارداد واقعی را بازسازی کند، نه اینکه مسیر امنیتی ساده‌تری بسازد.

## آدرس و جداسازی

- Base URL پیشنهادی محلی: `https://partner-mock.test`
- Mock فقط در محیط local/test قابل فعال‌سازی است.
- دامنه Mock، secret عمومی fixture و کنترل‌های سناریو نباید وارد پیکربندی یا artifact Production شوند.
- افزونه همچنان allowlist دامنه، HTTPS، HMAC، timestamp، nonce، idempotency و response signature را بررسی می‌کند.

## رفتار لازم

Mock باید این endpointها را دقیقاً مطابق OpenAPI ارائه کند:

- `POST /api/v1/payment-requests`
- `GET /api/v1/payments/{payment_id}`

پس از ایجاد درخواست، `redirect_url` به صفحه تستی مانند `/pay/{payment_id}` اشاره می‌کند. آن صفحه فقط در Mock وجود دارد و دکمه‌های زیر را برای تغییر سناریو ارائه می‌دهد:

- پرداخت موفق و ارسال notification
- پرداخت ناموفق
- لغو کاربر
- انقضا
- باقی‌ماندن در `pending`
- ارسال دوباره همان notification

کنترل سناریو نباید با header یا field خصوصی در API اصلی انجام شود؛ در غیر این صورت احتمال نشت shortcut تست به Production وجود دارد.

## سناریوهای اجباری آزمون

1. create موفق، redirect، notification و status=`paid`
2. بازگشت مرورگر پیش از notification
3. notification پیش از بازگشت مرورگر
4. notification تکراری و idempotent
5. notification با امضای نامعتبر
6. nonce تکراری
7. timestamp منقضی
8. response با body دستکاری‌شده
9. create retry با idempotency یکسان و body یکسان
10. idempotency یکسان با body متفاوت
11. timeout در create با نتیجه مبهم و سپس reconciliation
12. status با مبلغ/ارز/سفارش ناسازگار
13. status ناشناخته
14. دو attempt موفق برای یک سفارش
15. failure موقت notification و اجرای retry schedule

## state و داده

- هر پرداخت `payment_id`، `payment_request_id`، `merchant_order_id`، amount، currency، status، transaction_id و timestampها را نگه می‌دارد.
- transitionها فقط طبق `statuses-and-errors.md` هستند.
- `paid` یک `transaction_id` یکتا و ثابت دارد.
- state تست باید reset صریح و محدود به محیط تست داشته باشد؛ reset عمومی یا بدون کنترل مجاز نیست.
- پیاده‌سازی می‌تواند از حافظه یا یک storage محلی disposable استفاده کند، اما نتیجه تست‌ها باید deterministic باشد.

## معیار خروج

Mock زمانی قابل اتکا است که:

- `test-vectors.json` را بدون اختلاف پاس کند؛
- نمونه‌های OpenAPI را تولید/مصرف کند؛
- هیچ مسیر bypass امضا نداشته باشد؛
- تست‌های success، duplicate، replay، tamper و timeout سبز باشند؛
- افزونه بدون تغییر کد، فقط با تعویض config و secret محیط، بتواند بعداً به Test واقعی متصل شود.

