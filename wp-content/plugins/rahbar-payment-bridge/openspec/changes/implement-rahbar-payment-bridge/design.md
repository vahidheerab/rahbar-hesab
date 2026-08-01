## Context

مرجع معماری این Change فایل `ARCHITECTURE.md` نسخه 1.2.0 و ADRهای 0001 و 0002 است و انگیزه/محدوده محصول در `proposal.md` آمده است. گیت داخلی Contract v1 پاس شده و Phase 1 فعال است؛ دامنه‌ها/credentialهای واقعی، پذیرش تیم سامانه، سیاست guest checkout و UAT مشترک همچنان گیت اتصال واقعی هستند.

محیط محلیِ همسان با backup سرور شامل PHP وب/CLI فعال 8.1.32، WordPress 7.0.2، WooCommerce 10.8.1 و SpotPlayer 17.0.1 است؛ HPOS فعلاً خاموش، checkout فعال Classic و Action Scheduler در دسترس است. baseline کد PHP 8.1 باقی می‌ماند و افزونه خصوصی، WordPress Coding Standards، i18n، HPOS، Checkout Blocks و lifecycle امن را رعایت می‌کند.

منبع حقیقت وضعیت تجاری سفارش WooCommerce است. جداول افزونه فقط state و audit ارتباط با سامانه واسط را نگه می‌دارند. سامانه واسط تنها component مجاز برای انتخاب PSP، حساب، routing مالی، قواعد مالیاتی و verify بانکی است.

## Goals / Non-Goals

**Goals:**

- پیاده‌سازی جریان create → redirect → notification/reconciliation → status verify → `payment_complete()` با اثر مالی دقیقاً یک‌باره.
- جداسازی کامل Domain/Application از WordPress، WooCommerce، HTTP و SpotPlayer برای تست‌پذیری و جلوگیری از gateway/controller همه‌کاره.
- قابل بازیابی‌کردن timeout، notification گم‌شده، event تکراری، crash worker و failure لایسنس.
- حفظ یک قرارداد امنیتی قابل تست با canonicalization و fixture مشترک دو تیم.
- فراهم‌کردن مسیر انتشار مرحله‌ای، مشاهده‌پذیری و rollback بدون حذف یا معکوس‌کردن داده مالی.

**Non-Goals:**

- اتصال مستقیم یا fallback به PSP/بانک و هر نوع انتخاب درگاه در سایت.
- پیاده‌سازی مالیات، حسابداری، تسهیم و تسویه در افزونه.
- اعتماد مالی به browser return یا نمایش جزئیات routing سامانه واسط به کاربر.
- ذخیره اطلاعات کارت یا secret در دیتابیس/لاگ/UI.
- force-paid مدیریتی یا دورزدن verification.
- refund، chargeback و revoke خودکار لایسنس در نسخه اول؛ افزودن آن‌ها نیازمند Change و در صورت تغییر معماری ADR جداست.

## Decisions

### 1. معماری لایه‌ای با composition root واحد

کد در چهار لایه نگه داشته می‌شود:

```text
Presentation ─────┐
Infrastructure ──┼──> Application ──> Domain
Bootstrap ────────┘
```

- `Domain`: Money، statusها، entityها، transition ruleها و resultهای typed؛ بدون WordPress/WooCommerce.
- `Application`: use caseها و portها؛ orchestration بدون جزئیات transport/persistence.
- `Infrastructure`: HTTP، HMAC، repository، Woo order adapter، Action Scheduler، logging، settings و SpotPlayer adapter.
- `Presentation`: gateway، Blocks registration، REST notification، browser return و admin health؛ controllerها نازک می‌مانند.
- `Plugin.php` composition root وابستگی‌ها را صریح می‌سازد؛ service locator، singleton سراسری و mutable global state استفاده نمی‌شود.

این تصمیم مانع نشت API داخلی SpotPlayer یا WooCommerce به منطق مالی می‌شود. گزینه ردشده، یک کلاس `WC_Payment_Gateway` بزرگ برای همه کارهاست؛ چون تست، امنیت و idempotency را به transport گره می‌زند.

### 2. ساختار فایل و کیفیت از ابتدای کدنویسی

ساختار هدف دقیقاً مطابق `ARCHITECTURE.md` خواهد بود: main file حداقلی، namespace برابر `Rahbar\PaymentBridge`، PSR-4، `declare(strict_types=1)` و prefixهای ثابت `rpb_`/`_rpb_`. Composer scriptهای lint، analyse و test را فراهم می‌کند و CI حداقل PHP 8.1 و نسخه runtime هدف را پوشش می‌دهد.

هر use case یک مسئولیت دارد؛ network call یا hook registration در constructor ممنوع است. componentها hook/route را با متد صریح ثبت می‌کنند. تغییر نام‌های ثابت، dependency direction یا ساختار معماری بعد از شروع داده production بدون ADR مجاز نیست.

### 3. Contract v1 تحت مالکیت فروشگاه freeze شده و توسعه Mock-first است

Contract قطعی v1 شامل این مسیرهاست:

```text
POST /api/v1/payment-requests
GET  /api/v1/payments/{payment_id}
POST /wp-json/rpb/v1/payment-notifications
GET  /?wc-api=rahbar_payment_bridge_return&payment_id=...
```

این endpointها و semantics آن‌ها دیگر پیشنهادی نیستند و مرجع نسخه ۱ در `docs/contracts/v1/` قرار دارد: create idempotent، status authoritative، notification trigger و browser return غیرقابل اعتماد. OpenAPI 3.1.1، schemaها، catalog خطا/status، timeout/retry، HMAC و سه test vector بخشی از گیت داخلی هستند. پس از گیت داخلی، Phaseهای داخلی علیه Mock مجازند؛ اتصال به سامانه واقعی، UAT و Production تا گیت انطباق خارجی ممنوع است.

گزینه ردشده، توسعه هم‌زمان با payloadهای موقت و اصلاح بعدی است؛ چون داده مالی، امضا و migration را ناپایدار می‌کند.

### 4. پروفایل امنیتی HMAC-SHA256 و replay guard دیتابیسی

هر پیام ماشین‌به‌ماشین با کلید ۳۲ بایتی مستقل برای environment، merchant و جهت پیام و با key ID امضا می‌شود. canonical request قرارداد v1 دقیقاً این اجزا را با LF و بدون newline پایانی دارد:

```text
RPB-HMAC-V1
request
MERCHANT_ID
KEY_ID
HTTP_METHOD
CANONICAL_PATH
UNIX_TIMESTAMP
NONCE
IDEMPOTENCY_KEY_OR_EMPTY
SHA256_RAW_BODY
```

canonical response علاوه بر marker و شناسه‌ها، method/path درخواست اصلی، HTTP status، nonce پاسخ و nonce درخواست اصلی را bind می‌کند. headerها با prefix `X-RPB-` مطابق `security.md` هستند و پاسخ `X-RPB-Request-Nonce` دارد. endpointهای ماشینی v1 query string را رد می‌کنند. hash روی raw UTF-8 body، signature به‌صورت lowercase hex، مقایسه با `hash_equals()`، پنجره ۳۰۰ ثانیه و ساعت UTC/NTP اعمال می‌شود. سه خروجی دقیق request/response/notification در `test-vectors.json` قفل شده‌اند.

nonce ورودی با hash و unique constraint در جدول اختصاصی claim می‌شود. transient یا object cache برای replay protection کافی نیست. secret از Secret Manager، `wp-config.php` خارج Git یا config خارج web root خوانده می‌شود؛ UI مقدار آن را نمی‌بیند.

گزینه‌های ردشده عبارت‌اند از WordPress nonce برای machine auth، secret در URL، IP allowlist به‌عنوان authentication و MD5. IP/rate control فقط دفاع تکمیلی است.

### 5. مدل state و Money سخت‌گیرانه است

`Money` شامل amount صحیح و currency صریح است؛ float مجاز نیست. currency فروشگاه `IRT` است و در boundary فقط با ضرب صحیح ۱۰ به `IRR` تبدیل می‌شود؛ API v1 currency دیگری نمی‌پذیرد. state attempt:

```text
created
  ├──> redirect_ready ───> pending ───> paid
  │                           ├───────> failed
  │                           ├───────> canceled
  │                           └───────> expired
  └──> create_failed
```

`paid` terminal است. status خارجی ابتدا allowlist/map می‌شود و مقدار ناشناخته reject و alert می‌گردد. attempt جدید همان order، request ID جدید دارد؛ retry create نامطمئن همان attempt از همان idempotency key استفاده می‌کند. اولین attempt معتبر paid سفارش را claim می‌کند و paid دوم فقط incident بحرانی برای رسیدگی دستی است؛ تکمیل/لایسنس دوم یا refund خودکار انجام نمی‌شود.

License state:

```text
not_required
pending -> issuing -> issued
             └────> retrying -> issued
                           └-> failed_manual_action
```

`issued` terminal و مستقل از paid order است.

### 6. persistence اختصاصی برای هم‌زمانی و audit

سه جدول versioned با `dbDelta()` ساخته می‌شود:

- `{$wpdb->prefix}rpb_payment_attempts`: order/request/payment/transaction، Money، status، failure code، timestampها و version؛ unique روی request ID، payment ID و transaction ID.
- `{$wpdb->prefix}rpb_payment_events`: event ID، payment ID، payload hash، state، reason و زمان‌ها؛ payload خام ذخیره نمی‌شود.
- `{$wpdb->prefix}rpb_replay_nonces`: key ID، nonce hash، timestamp و expiry؛ unique روی key ID + nonce hash.

شناسه‌های خارجی با collation حساس به حروف نگهداری می‌شوند. repository از prepared query و conditional update برای claim استفاده می‌کند؛ pattern ناامن check-then-insert کنار گذاشته می‌شود. order meta فقط `_rpb_payment_id`، `_rpb_request_id`، `_rpb_transaction_id`، `_rpb_verified_at` و `_rpb_license_state` است و فقط با WC CRUD خوانده/نوشته می‌شود.

schema migrationها forward-only و idempotent هستند. deactivation داده مالی را نگه می‌دارد. حذف داده مالی در uninstall پیش‌فرض نیست و تنها با flag محصول + ADR ممکن است.

### 7. جریان initiation کوتاه و قابل بازیابی است

`PaymentGateway::process_payment()` فقط order را با `wc_get_order()` می‌گیرد، command می‌سازد و `InitiatePayment` را فراخوانی می‌کند. use case:

1. snapshot و Money `IRT` سفارش را validate و با حساب صحیح به `IRR` تبدیل می‌کند.
2. attempt را ایجاد یا attempt نامطمئن قبلی را بازیابی می‌کند.
3. خارج از lock/transaction، create API را با idempotency key اجرا می‌کند.
4. response signature/schema/status و redirect HTTPS/allowlist را validate می‌کند.
5. payment ID و redirect امن را ثبت و نتیجه adapter را برمی‌گرداند.

timeout create به معنی «پرداخت ساخته نشده» نیست؛ بنابراین attempt حفظ و retry با همان key انجام می‌شود. دو کلیک با قید و claim کنترل می‌شود.

### 8. browser return از جریان مالی جداست

`BrowserReturnController` فقط attempt/order را با identifierهای امن correlation پیدا می‌کند، در صورت نیاز verify job deduplicated می‌سازد و کاربر را به order status/received هدایت می‌کند. query `status=success`، POST مرورگر یا متن بازگشتی هیچ transition مالی ایجاد نمی‌کند.

این route بدون login نیز باید برای guest policy مصوب امن باشد؛ order key/مالکیت برای نمایش اطلاعات کنترل می‌شود. نبود return هیچ اثری بر notification/reconciliation ندارد.

### 9. notification فقط event را می‌پذیرد و queue می‌کند

REST route `rpb/v1/payment-notifications` فقط POST JSON با body limit است. `permission_callback` raw body و headerها را برای signature/timestamp/nonce بررسی می‌کند. سپس schema validation و `acceptOnce()` اجرا می‌شود:

- event جدید معتبر: hash ذخیره و verify enqueue می‌شود.
- event تکراری با همان hash: پاسخ 2xx بدون enqueue دوباره.
- event ID یکسان با hash متفاوت: reject و alert امنیتی.

هیچ status API، `payment_complete()` یا SpotPlayer call داخل controller انجام نمی‌شود. پاسخ `Cache-Control: no-store` و خطا عمومی است.

### 10. VerifyPayment تنها مرز اعتماد مالی است

worker وضعیت authoritative را می‌گیرد و exact match این موارد را الزامی می‌کند:

```text
payment_id
payment_request_id
merchant_order_id
amount
currency
status == paid
transaction_id unique and non-empty
```

پس از match، repository transition را atomically claim می‌کند. `CompletePaidOrder` در critical section کوتاه order/attempt را reload، `WC_Order::is_paid()` و transaction uniqueness را بررسی، فقط یک بار `payment_complete($transactionId)` را اجرا، meta را با CRUD ذخیره و license job را enqueue می‌کند. external call داخل lock انجام نمی‌شود.

اگر process بین claim و Woo completion crash کند، reconciliation با مقایسه attempt و `is_paid()` repair می‌کند. هیچ worker با mismatch اجازه retry خودکار به سمت paid ندارد؛ مورد نیازمند بررسی می‌شود.

### 11. Action Scheduler مسیر همه کارهای کند است

hookها و group ثابت هستند:

```text
rpb_verify_payment
rpb_issue_order_license
rpb_reconcile_pending_payments
group: rahbar-payment-bridge
```

آرگومان job فقط identifierهای غیرحساس است. handlerها idempotent و خطاها typed هستند. verify و notification با برنامه `immediate, 1m, 5m, 15m, 1h, 6h, 24h` و license با `1m, 5m, 30m, 2h` محدود می‌شوند. `Retry-After` برای 429 مقدم است و پس از سقف retry، بررسی دستی لازم می‌شود.

reconciliation pendingهای قدیمی را batch/paginated با سقف تعداد و زمان می‌خواند و همان `VerifyPayment` را استفاده می‌کند؛ منطق verify دوم ساخته نمی‌شود.

### 12. SpotPlayer پشت adapter محدود می‌شود

`IssueOrderLicense` فقط `LicenseProvider` را می‌شناسد. `SpotPlayerLicenseProvider` تنها محل دسترسی به seam نسخه 17.0.1 است و availability را پیش از call بررسی می‌کند. هر entitlement کلید یکتا دارد، صدور قبلی بررسی و نتیجه typed ثبت می‌شود.

نبود provider یا failure آن paid order را تغییر نمی‌دهد. پس از retry محدود، status به `failed_manual_action` می‌رود. نبود محصول دوره‌ای `not_required` است. mapping دوره و هویت guest باید در Phase 0 قفل شود.

گزینه ردشده، صدور sync داخل notification یا hook عمومی paid بدون idempotency است.

### 13. WooCommerce تنها از API رسمی مصرف می‌شود

- gateway کلاسیک از `WC_Payment_Gateway` ارث می‌برد ولی business logic ندارد.
- Blocks adapter server/client فقط روش را register و use case مشترک را اجرا می‌کند.
- سفارش با `wc_get_order()`/`wc_get_orders()` و meta با object CRUD مدیریت می‌شود.
- نتیجه status پس از `payment_complete()` به WooCommerce واگذار می‌شود و افزونه `completed` را تحمیل نمی‌کند.
- سازگاری HPOS روشن و خاموش در integration suite اثبات و سپس declare می‌شود.

گزینه ردشده، `update_post_meta()`/SQL مستقیم روی جداول Woo یا business logic در JavaScript است.

### 14. تنظیمات و مشاهده‌پذیری محدود و امن است

WooCommerce Settings API فقط تنظیمات اتصال مجاز معماری را ذخیره می‌کند. state-changing admin action نیازمند `manage_woocommerce` + nonce است. health test تراکنش نمی‌سازد و dependency، TLS/DNS، ساعت، contract و credential presence را بررسی می‌کند.

logging با `wc_get_logger()` و source ثابت انجام می‌شود. context استاندارد شامل request/payment/event/order IDs، operation، result code، duration و attempt number است. redactor مرکزی mobile، token، signature، header و payload حساس را حذف می‌کند. UI فارسی/قابل ترجمه است ولی codeهای log پایدار و جست‌وجوپذیر می‌مانند.

admin ابزارهای reconcile/retry را فقط به‌صورت enqueue idempotent ارائه می‌کند؛ force-paid وجود ندارد.

### 15. تست به‌عنوان بخشی از هر فاز تحویل می‌شود

- Unit: Money، status، transition، HMAC canonicalization، timestamp/nonce، DTO، retry classification و redaction.
- Integration: migration/constraints/atomic claim، REST auth/schema، Woo CRUD با HPOS on/off، Action Scheduler، settings و SpotPlayer seam.
- Contract: OpenAPI fixtures، test vector امضا، create/status/error/timeout/malformed JSON و idempotency.
- E2E: Classic/Blocks، success/failure/cancel/expire، return قبل/بعد notification، no-return، duplicate/concurrent events، mismatch و license failure.
- Security: forged signature/body، expired/reused nonce، event collision، SSRF/redirect host، body size و secret leakage scan.

هر phase فقط پس از pass شدن Exit Gate همان phase در `ARCHITECTURE.md` DONE می‌شود.

## Risks / Trade-offs

- [سامانه واسط دیرتر آماده یا ناسازگار شود] → فروشگاه مالک Contract v1 است، توسعه علیه Mock ادامه می‌یابد و conformance/UAT گیت اتصال واقعی است.
- [timeout create باعث پرداخت دوگانه شود] → attempt پیش از call، idempotency key ثابت و بازیابی همان attempt استفاده می‌شود.
- [notification جعل یا replay شود] → HMAC، timestamp، nonce atomic، schema/body limit و rate control اعمال می‌شود.
- [eventهای هم‌زمان سفارش را چند بار کامل کنند] → unique constraints، conditional claim و critical section کوتاه اجرا می‌شود.
- [crash بین claim و payment_complete ناسازگاری بسازد] → reconciliation وضعیت integration و Woo را repair می‌کند.
- [notification هرگز نرسد یا مرورگر بازنگردد] → status API و reconciliation مستقل منبع بازیابی است.
- [SpotPlayer API داخلی تغییر کند] → seam فقط در adapter است، contract test نسخه نصب‌شده و failure مستقل از paid order است.
- [Action Scheduler backlog ایجاد کند] → batch limit، backoff محدود، pending-age metrics و admin alert اضافه می‌شود.
- [لاگ به نشت داده منجر شود] → log schema allowlist، redactor مرکزی و leakage scan release gate است.
- [custom table migration در production شکست بخورد] → migration idempotent، backup، staging rehearsal و rollout مرحله‌ای اجرا می‌شود.
- [پشتیبانی هر دو checkout هزینه تست را افزایش دهد] → Application مشترک و adapterهای نازک مانع دو مسیر business logic می‌شوند.

## Migration Plan

1. گیت داخلی Phase 0 را با Contract v1، test vectorهای ثابت و ADR-0001 ببندید و موارد خارجی را صریحاً blocked نگه دارید.
2. Mock قراردادمحور و سپس skeleton/tooling را بدون فعال‌کردن payment method در production بسازید.
3. migrationها را روی staging دارای backup اجرا و activation/deactivation/upgrade را چندباره تست کنید.
4. client و flow کامل را ابتدا فقط روی Mock و سپس Test واقعی با feature toggle/environment test فعال کنید.
5. E2E، concurrency، security و leakage scan را با HPOS روشن/خاموش و checkout واقعی سایت پاس کنید.
6. پس از پذیرش قرارداد، پاس‌شدن بردارها و UAT مشترک، production secret/key ID را خارج دیتابیس provision و health check بدون پرداخت را اجرا کنید.
7. rollout را ابتدا برای تیم داخلی/سفارش کنترل‌شده، سپس درصد محدود و بعد همه کاربران انجام دهید.
8. طی 72 ساعت اول create failure، notification auth، pending age، mismatch، queue backlog و paid-without-license نزدیک پایش شوند.
9. rollback با disable کردن gateway و بازگردانی artifact کد انجام می‌شود؛ داده مالی و جداول حذف نمی‌شوند و reconciliation موردهای in-flight ادامه/پس از رفع مشکل از سر گرفته می‌شود.

## Open Questions

این موارد با benchmark یا تصمیم عملیاتی در فازهای بعد مقداردهی می‌شوند و هیچ‌کدام مجوز حدس یا hard-code بی‌مدرک نیستند:

- مقدار نهایی آستانه‌های alert و retention لاگ در production بر اساس ظرفیت و SLA چیست؟
- batch size و time budget reconciliation پس از benchmark staging چه مقدار تنظیم شود؟
- rollout درصدی با چه ابزار عملیاتی موجود سایت اجرا شود؟
