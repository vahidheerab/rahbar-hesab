# امنیت و امضای پیام — RPB-HMAC-V1

واژه‌های «باید»، «نباید» و «مجاز است» در این سند الزام قراردادی دارند.

## الگوریتم و کلید

- الگوریتم: `HMAC-SHA256`
- خروجی امضا: lowercase hexadecimal، دقیقاً ۶۴ کاراکتر ASCII
- کلید پایه: ۳۲ بایت تصادفی رمزنگاری‌شده و در زمان تبادل به‌شکل Base64
- کلید Test و Production باید جدا باشد.
- جهت افزونه→سامانه و سامانه→افزونه باید کلید جدا داشته باشد تا حمله reflection و گسترش دامنه افشای کلید محدود شود.
- secret نباید در دیتابیس WordPress، Git، log، exception، telemetry یا پنل HTML ذخیره/نمایش داده شود. تزریق از environment/secret manager الزامی است.
- `key_id` محرمانه نیست و برای rotation استفاده می‌شود.

## headerهای درخواست

تمام درخواست‌های machine-to-machine باید headerهای زیر را داشته باشند:

```text
X-RPB-Signature-Version: 1
X-RPB-Merchant-Id: <merchant_id>
X-RPB-Key-Id: <key_id>
X-RPB-Timestamp: <unix-seconds>
X-RPB-Nonce: <uuid-v4>
X-RPB-Signature: <64-char-lowercase-hex>
```

در `POST /api/v1/payment-requests` این header نیز اجباری است:

```text
Idempotency-Key: <uuid-v4>
```

در notification مقدار idempotency در canonical string خالی است؛ idempotency آن با `event_id` اعمال می‌شود.

## canonical request

رشته canonical دقیقاً با LF (`0x0A`) و بدون LF پایانی ساخته می‌شود:

```text
RPB-HMAC-V1
request
<merchant_id>
<key_id>
<UPPERCASE_HTTP_METHOD>
<canonical_path>
<unix_timestamp>
<nonce>
<idempotency_key_or_empty>
<sha256_hex_of_raw_body>
```

امضا:

```text
lowercase_hex(HMAC-SHA256(decoded_base64_secret, UTF8(canonical_request)))
```

## canonical response

تمام responseهای سامانه واسط، شامل خطاها، باید امضا شوند. رشته دقیقاً با LF و بدون LF پایانی است:

```text
RPB-HMAC-V1
response
<merchant_id>
<key_id>
<original_request_method>
<canonical_path>
<http_status_code>
<response_unix_timestamp>
<response_nonce>
<original_request_nonce>
<sha256_hex_of_raw_response_body>
```

headerهای response:

```text
X-RPB-Signature-Version: 1
X-RPB-Merchant-Id: <merchant_id>
X-RPB-Key-Id: <key_id>
X-RPB-Timestamp: <response-unix-seconds>
X-RPB-Nonce: <response-uuid-v4>
X-RPB-Request-Nonce: <original-request-nonce>
X-RPB-Signature: <64-char-lowercase-hex>
```

پاسخ notification فروشگاه نیز باید با کلید جهت فروشگاه→سامانه و قالب response امضا شود.

## قواعد path و body

- `canonical_path` فقط path خام URL است؛ scheme، host، port، fragment و query در آن نیست.
- path باید دقیقاً یکی از مسیرهای قرارداد، با `/` ابتدایی و بدون slash پایانی اضافی باشد.
- endpointهای امضاشده v1 نباید query string داشته باشند. وجود query باعث `invalid_request` می‌شود.
- body hash برابر SHA-256 بایت‌های خام body، دقیقاً همان چیزی است که روی wire ارسال شده است؛ parse و serialize مجدد JSON قبل از بررسی ممنوع است.
- encoding بدنه JSON باید UTF-8 باشد و `Content-Type: application/json` ارسال شود.
- GET body ندارد و hash آن SHA-256 رشته خالی است.
- فشرده‌سازی body در نسخه ۱ مجاز نیست.

## اعتبارسنجی ورودی

ترتیب پردازش گیرنده:

1. محدودیت اندازه و headerهای لازم را بررسی کند.
2. نسخه امضا، merchant و `key_id` را بررسی کند.
3. timestamp را با ساعت UTC معتبر بررسی کند؛ اختلاف مجاز حداکثر ۳۰۰ ثانیه است.
4. امضا را روی raw body محاسبه و با مقایسه constant-time مانند `hash_equals` تطبیق دهد.
5. nonce را به‌شکل اتمیک claim کند. استفاده مجدد از nonce در همان merchant/key جهت، رد می‌شود.
6. سپس JSON و schema را validate کند.
7. عملیات را idempotent انجام دهد.

nonce باید حداقل ۱۰ دقیقه نگهداری شود تا کل پنجره زمانی و اختلاف ساعت پوشش داده شود.

## idempotency

- `Idempotency-Key` یک UUID v4 است و حداقل ۲۴ ساعت توسط سامانه واسط نگهداری می‌شود.
- تکرار همان key با body hash یکسان باید همان نتیجه منطقی و همان `payment_id` را برگرداند.
- تکرار همان key با body متفاوت باید با HTTP 409 و `idempotency_conflict` رد شود.
- retry شبکه نباید یک پرداخت جدید بسازد.
- notification با `event_id` و body hash deduplicate می‌شود. event تکراری و یکسان موفق است؛ event یکسان با body متفاوت رخداد امنیتی و HTTP 409 است.

## کلیدها و rotation

- هر محیط حداقل یک `key_id` فعال دارد.
- در rotation، کلید قدیمی و جدید فقط در بازه توافق‌شده هم‌زمان معتبرند؛ ارسال‌کننده فقط با کلید جدید امضا می‌کند.
- revoke اضطراری باید فوری ممکن باشد.
- secret فقط از کانال امن مستقل از ایمیل/تیکت عمومی مبادله می‌شود.
- هیچ secret واقعی در بردارهای تست وجود ندارد؛ secret موجود در fixture عمومی و صرفاً آزمایشی است.

## پاسخ مرورگر

پارامترهای `payment_id`، status، transaction یا هر داده بازگشت مرورگر غیرقابل اعتماد هستند. handler مرورگر فقط کاربر را وارد حالت «در حال بررسی» می‌کند و یک استعلام امضاشده server-to-server را آغاز می‌کند.

