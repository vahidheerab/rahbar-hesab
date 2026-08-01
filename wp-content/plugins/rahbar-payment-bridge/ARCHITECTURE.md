# معماری و نقشه راه پلاگین Rahbar Payment Bridge

> وضعیت سند: مرجع اصلی و الزام‌آور پروژه  
> نسخه معماری: 1.2.0  
> آخرین به‌روزرسانی: 2026-08-01  
> وضعیت پیاده‌سازی: Phase 1 (`IN PROGRESS`) — اسکلت و ابزارهای کیفیت در حال ساخت است؛ مسیر خارجی Phase 0 همچنان منتظر تیم سامانه و `BLOCKED` است.

این سند «منبع حقیقت» معماری پلاگین است. هر توسعه‌دهنده انسانی یا عامل هوش مصنوعی باید پیش از تغییر کد آن را کامل بخواند. کدی که با این سند تعارض داشته باشد، حتی اگر ظاهراً کار کند، قابل پذیرش نیست.

سند محصول مرتبط:

- `../../../docs/PRD-PARTNER-PAYMENT-BRIDGE-FA.docx`

---

## 1. تعریف دقیق محصول

`Rahbar Payment Bridge` یک پلاگین مستقل WooCommerce است که سفارش فروشگاه را به سامانه واسط همکاران متصل می‌کند.

پلاگین:

1. سفارش WooCommerce را دریافت می‌کند.
2. در سامانه همکاران یک درخواست پرداخت ایجاد می‌کند.
3. کاربر را به آدرس برگردانده‌شده توسط سامانه همکاران منتقل می‌کند.
4. نتیجه قطعی پرداخت را به‌صورت امن از سامانه همکاران دریافت و استعلام می‌کند.
5. سفارش معتبر را با API رسمی WooCommerce پرداخت‌شده می‌کند.
6. صدور لایسنس دوره را در یک فرایند مستقل و قابل retry آغاز می‌کند.

سامانه همکاران مالک کامل این تصمیم‌هاست:

- انتخاب PSP یا درگاه بانکی؛
- انتخاب حساب یا مسیر مالی؛
- قواعد مالیاتی و حسابداری؛
- failover بین درگاه‌ها؛
- ارتباط و verify با PSP؛
- تولید نتیجه قطعی مالی.

فروشگاه و کاربر در انتخاب درگاه دخالت ندارند. پلاگین نباید نام، SDK یا منطق هیچ بانک یا PSP مشخصی را بشناسد.

---

## 2. اصول ثابت معماری (Architectural Invariants)

این اصول بدون ADR تأییدشده قابل تغییر نیستند.

### INV-01 — مرز سامانه

پلاگین فقط با API سامانه همکاران صحبت می‌کند. اتصال مستقیم یا fallback مستقیم به PSP ممنوع است.

### INV-02 — مرجع نتیجه

بازگشت مرورگر (`return_url`) فقط برای UX است. query string، فرم POST مرورگر یا مقدار `status=success` هرگز منبع اعتماد مالی نیست.

### INV-03 — تأیید سروربه‌سرور

پرداخت فقط پس از این مراحل قطعی می‌شود:

1. notification معتبر از سامانه همکاران یا reconciliation؛
2. احراز امضای پیام؛
3. استعلام وضعیت از API سامانه همکاران؛
4. تطبیق `payment_id`، سفارش، مبلغ، ارز و وضعیت؛
5. claim اتمیک انتقال وضعیت؛
6. اجرای یک‌باره `WC_Order::payment_complete()`.

### INV-04 — Idempotency سراسری

ایجاد درخواست، پردازش notification، تکمیل سفارش و صدور لایسنس باید مستقل از تعداد retryها دقیقاً یک اثر منطقی داشته باشند.

### INV-05 — WooCommerce منبع وضعیت سفارش

وضعیت تجاری سفارش در WooCommerce نگهداری می‌شود. جدول‌های پلاگین منبع وضعیت integration، attempt، event و audit هستند؛ جایگزین سفارش WooCommerce نیستند.

### INV-06 — لایسنس بعد از پرداخت

SpotPlayer فقط بعد از paid شدن قطعی سفارش اجرا می‌شود. شکست صدور لایسنس نباید پرداخت را failed یا rollback کند.

### INV-07 — عملیات کند خارج از callback

notification باید سریع پاسخ داده شود. network callهای طولانی، reconciliation و صدور لایسنس با Action Scheduler اجرا می‌شوند.

### INV-08 — Secret خارج از دیتابیس عمومی

secret اصلی در source code، Git، order meta، option قابل نمایش یا log قرار نمی‌گیرد.

### INV-09 — سازگاری WooCommerce

تمام دسترسی‌های سفارش با WooCommerce CRUD انجام می‌شود. سازگاری HPOS و Checkout Blocks از ابتدا جزو معماری است، نه کار آینده.

### INV-10 — هیچ تغییر vendor

ویرایش مستقیم WooCommerce، SpotPlayer، WordPress Core یا پوسته برای پیاده‌سازی این پلاگین ممنوع است.

---

## 3. واقعیات و محدودیت‌های پروژه

وضعیت مشاهده‌شده در مخزن:

- WordPress: `7.0.2`
- WooCommerce: `10.8.1`
- SpotPlayer: `17.0.1`
- PHP CLI فعال: `8.1.32`
- PHP وب فعال Laragon: `8.1.32` از `php-cgi.exe`؛
- محیط محلی از backup کامل سرور ساخته شده و طبق اعلام مالک پروژه، نسخه‌های PHP/WordPress/pluginها با سرور یکسان‌اند.
- currency فروشگاه: `IRT` با صفر رقم اعشار.
- HPOS در snapshot فعلی خاموش است.
- checkout فعال فعلی Classic و صفحه checkout برابر ID 20 است.
- Action Scheduler در دسترس است.
- نسخه PHP وب و وضعیت featureها باید پیش از Production دوباره توسط health check ثبت شوند؛ این کنترل انتشار است، نه مانع توسعه Mock.

تصمیم سازگاری تا زمان تکمیل Discovery:

- حداقل زبان PHP هدف: `8.1`؛
- استفاده از قابلیت اختصاصی PHP 8.2/8.3 ممنوع؛
- پشتیبانی از HPOS روشن و خاموش؛
- عدم فرض درباره Classic یا Block بودن checkout؛
- تست هر دو حالت و محدود کردن پشتیبانی فقط با تصمیم ثبت‌شده مجاز است.

این پلاگین خصوصی است و برای WordPress.org طراحی نمی‌شود، اما استانداردهای WordPress Coding Standards، i18n، امنیت و lifecycle را رعایت می‌کند.

---

## 4. نمای کلی سیستم

```text
┌──────────┐       ┌──────────────────────────┐       ┌────────────────────┐
│  کاربر   │ ────> │ فروشگاه + Payment Bridge │ ────> │  سامانه همکاران    │
└──────────┘       └──────────────────────────┘       └─────────┬──────────┘
     ▲                         ▲                                │
     │                         │ notification / status          │ انتخاب داخلی
     │                         └────────────────────────────────┤
     │                                                          ▼
     └──────── browser return ────────────────────────────  PSP / بانک
```

نکته: فلش بین فروشگاه و PSP عمداً وجود ندارد.

### توالی موفق

```text
1. WooCommerce order = pending
2. Plugin creates local payment attempt
3. Plugin -> Partner: create payment (idempotent)
4. Partner -> Plugin: payment_id + redirect_url
5. Browser -> Partner
6. Partner selects PSP and completes payment flow
7. PSP -> Partner; Partner verifies payment
8. Partner -> Plugin: signed notification
9. Plugin queues verification
10. Plugin -> Partner: get authoritative payment status
11. Plugin validates identifiers + amount + currency + paid
12. Plugin atomically claims paid transition
13. Plugin -> WooCommerce: payment_complete(transaction_id)
14. Plugin queues SpotPlayer license issuance
15. Browser returns to store and sees final/pending result
```

---

## 5. سبک معماری پلاگین

الگوی انتخاب‌شده:

- Namespace-based؛
- PSR-4 autoloading با Composer؛
- Composition Root در bootstrap؛
- لایه‌بندی Domain / Application / Infrastructure / Presentation؛
- dependency injection صریح؛
- interface در مرز تمام I/Oها؛
- بدون Service Locator و بدون singleton سراسری قابل تغییر.

هدف از لایه‌ها نمایش معماری نیست؛ هدف جلوگیری از قاطی شدن HTTP، WooCommerce، امنیت و SpotPlayer در یک کلاس بزرگ است.

### قانون وابستگی

```text
Presentation ─────┐
Infrastructure ───┼──> Application ───> Domain
Bootstrap ────────┘
```

- `Domain` به WordPress، WooCommerce، HTTP یا SpotPlayer وابسته نیست.
- `Application` فقط به Domain و interfaceهای تعریف‌شده وابسته است.
- `Infrastructure` interfaceها را با WordPress/WooCommerce پیاده می‌کند.
- `Presentation` ورودی‌های checkout، REST، return و admin را به use caseها تحویل می‌دهد.
- فقط bootstrap اجازه ساخت و اتصال concrete dependencyها را دارد.

وابستگی برعکس، برای مثال `Domain -> WC_Order`، ممنوع است.

---

## 6. نام‌ها و شناسه‌های ثابت

| مورد | مقدار |
|---|---|
| Plugin slug | `rahbar-payment-bridge` |
| Main file | `rahbar-payment-bridge.php` |
| PHP namespace | `Rahbar\PaymentBridge` |
| Function/option/meta prefix | `rpb_` / `_rpb_` |
| Text domain | `rahbar-payment-bridge` |
| REST namespace | `rpb/v1` |
| Action Scheduler group | `rahbar-payment-bridge` |
| Logger source | `rahbar-payment-bridge` |
| Gateway/payment method ID | `rahbar_payment_bridge` |

تغییر این نام‌ها پس از ایجاد داده production نیازمند migration و ADR است.

---

## 7. ساختار فایل هدف

```text
rahbar-payment-bridge/
├── AGENTS.md
├── ARCHITECTURE.md
├── CHANGELOG.md
├── README.md
├── .github/
│   └── workflows/
│       └── ci.yml
├── composer.json
├── composer.lock
├── package.json
├── package-lock.json
├── redocly.yaml
├── phpcs.xml.dist
├── phpstan.neon.dist
├── phpunit.xml.dist
├── rahbar-payment-bridge.php
├── uninstall.php
├── docs/
│   ├── adr/
│   │   └── 0001-freeze-partner-contract-v1.md
│   └── contracts/
│       └── v1/
│           ├── README.md
│           ├── openapi.yaml
│           ├── security.md
│           ├── statuses-and-errors.md
│           ├── mock-server.md
│           ├── test-vectors.json
│           └── examples/
├── languages/
├── assets/
│   └── blocks/
├── src/
│   ├── Plugin.php
│   ├── Domain/
│   │   ├── Payment/
│   │   │   ├── PaymentAttempt.php
│   │   │   ├── PaymentStatus.php
│   │   │   ├── Money.php
│   │   │   └── PaymentResult.php
│   │   └── License/
│   │       └── LicenseStatus.php
│   ├── Application/
│   │   ├── Contract/
│   │   │   ├── PartnerApiClient.php
│   │   │   ├── PaymentAttemptRepository.php
│   │   │   ├── PaymentEventRepository.php
│   │   │   ├── ReplayGuard.php
│   │   │   ├── OrderGateway.php
│   │   │   ├── OrderLock.php
│   │   │   ├── LicenseProvider.php
│   │   │   ├── JobDispatcher.php
│   │   │   └── Clock.php
│   │   ├── Payment/
│   │   │   ├── InitiatePayment.php
│   │   │   ├── AcceptNotification.php
│   │   │   ├── VerifyPayment.php
│   │   │   ├── CompletePaidOrder.php
│   │   │   └── ReconcilePendingPayments.php
│   │   └── License/
│   │       └── IssueOrderLicense.php
│   ├── Infrastructure/
│   │   ├── Http/
│   │   │   ├── WordPressPartnerApiClient.php
│   │   │   ├── HmacRequestSigner.php
│   │   │   └── PartnerResponseMapper.php
│   │   ├── Persistence/
│   │   │   ├── DbPaymentAttemptRepository.php
│   │   │   ├── DbPaymentEventRepository.php
│   │   │   ├── WooOrderGateway.php
│   │   │   └── DbOrderLock.php
│   │   ├── Queue/
│   │   │   └── ActionSchedulerDispatcher.php
│   │   ├── License/
│   │   │   └── SpotPlayerLicenseProvider.php
│   │   ├── Logging/
│   │   │   └── WooLogger.php
│   │   └── WordPress/
│   │       ├── Settings.php
│   │       ├── Activator.php
│   │       ├── Deactivator.php
│   │       └── Migrations.php
│   └── Presentation/
│       ├── WooCommerce/
│       │   ├── PaymentGateway.php
│       │   └── BlocksPaymentMethod.php
│       ├── Rest/
│       │   └── NotificationController.php
│       ├── ReturnFlow/
│       │   └── BrowserReturnController.php
│       └── Admin/
│           └── HealthController.php
├── templates/
└── tests/
    ├── Unit/
    ├── Integration/
    ├── Contract/
    └── E2E/
```

### قواعد ساختار

- فایل اصلی فقط plugin header، constantهای پایه، autoloader و bootstrap را دارد.
- business logic در فایل اصلی یا controller نوشته نمی‌شود.
- constructor فقط dependency می‌گیرد؛ network call و hook registration در constructor ممنوع است.
- هر component متد صریح `register_hooks()` یا `register_routes()` دارد.
- helper عمومی بی‌مالک ساخته نمی‌شود؛ رفتار باید در سرویس مرتبط قرار گیرد.
- class با پسوندهای مبهم `Manager`, `Helper`, `Utils` فقط با مسئولیت دقیق و توجیه معماری مجاز است.

---

## 8. اجزای اصلی و مسئولیت آن‌ها

### 8.1 `PaymentGateway`

Adapter ووکامرس برای نمایش روش پرداخت و آغاز use case است.

مجاز است:

- بررسی در دسترس بودن تنظیمات اتصال؛
- گرفتن `WC_Order` از `wc_get_order()`؛
- ساخت command ورودی؛
- فراخوانی `InitiatePayment`؛
- برگرداندن `result=success` و `redirect`؛
- نمایش خطای عمومی با `wc_add_notice()`.

ممنوع است:

- امضای HTTP؛
- ساخت JSON دستی API؛
- query دیتابیس؛
- verify نتیجه؛
- صدور لایسنس؛
- تصمیم درباره PSP.

### 8.2 `InitiatePayment`

مسئول orchestration ایجاد attempt است:

1. validate سفارش و مبلغ؛
2. ایجاد یا بازیابی attempt محلی؛
3. فراخوانی idempotent API؛
4. validate پاسخ؛
5. ذخیره `payment_id` و redirect امن؛
6. برگرداندن نتیجه به adapter.

### 8.3 `NotificationController`

فقط transport adapter است:

1. محدود کردن method و content type؛
2. گرفتن raw body و headerها؛
3. authentication امضا در `permission_callback`؛
4. schema validation؛
5. ثبت اتمیک event؛
6. queue کردن verify؛
7. پاسخ سریع و idempotent.

این controller اجازه `payment_complete()` یا call به SpotPlayer ندارد.

### 8.4 `VerifyPayment`

تنها use case مجاز برای تبدیل نتیجه خارجی به نتیجه معتبر داخلی است:

- دریافت وضعیت authoritative از Partner API؛
- تطبیق شناسه‌ها و Money؛
- رد status ناشناخته؛
- ثبت نتیجه verify؛
- فراخوانی `CompletePaidOrder` فقط برای `paid`.

### 8.5 `CompletePaidOrder`

در یک critical section اتمیک:

1. lock سفارش/attempt؛
2. reload آخرین وضعیت؛
3. تشخیص پرداخت قبلی؛
4. validate transaction uniqueness؛
5. اجرای `payment_complete($transaction_id)`؛
6. ذخیره meta از طریق CRUD و `save()`؛
7. ثبت audit؛
8. queue صدور لایسنس؛
9. release lock.

هیچ external HTTP call داخل lock یا transaction انجام نمی‌شود.

### 8.6 `SpotPlayerLicenseProvider`

تمام وابستگی به SpotPlayer در این adapter محدود می‌شود.

- ابتدا `function_exists()`/قابلیت integration بررسی می‌شود.
- در نسخه فعلی پروژه، در صورت نبود API رسمی پایدار، استفاده کنترل‌شده از seam موجود SpotPlayer فقط داخل همین کلاس مجاز است.
- نام function یا ساختار داخلی SpotPlayer نباید به Domain/Application نشت کند.
- adapter باید طوری تست شود که نبود یا تغییر SpotPlayer پرداخت را خراب نکند.
- در صورت ارائه API رسمی در آینده، فقط این adapter تعویض می‌شود.

---

## 9. قراردادهای داخلی (Ports)

نمونه interfaceها؛ امضای نهایی می‌تواند در فاز پیاده‌سازی دقیق شود، اما مسئولیت‌ها نباید ادغام شوند.

```php
interface PartnerApiClient {
    public function createPayment(CreatePaymentRequest $request): CreatePaymentResponse;
    public function getPayment(string $paymentId): PartnerPaymentResult;
}

interface PaymentAttemptRepository {
    public function create(PaymentAttempt $attempt): void;
    public function findByRequestId(string $requestId): ?PaymentAttempt;
    public function findByPaymentId(string $paymentId): ?PaymentAttempt;
    public function attachPartnerPayment(string $requestId, string $paymentId): void;
    public function claimPaidTransition(string $paymentId, string $transactionId): bool;
}

interface PaymentEventRepository {
    public function acceptOnce(PaymentEvent $event): EventAcceptance;
    public function markProcessed(string $eventId): void;
    public function markRejected(string $eventId, string $reasonCode): void;
}

interface ReplayGuard {
    public function claim(string $keyId, string $nonce, int $timestamp): bool;
}

interface OrderGateway {
    public function snapshot(int $orderId): OrderSnapshot;
    public function completePayment(int $orderId, string $transactionId): void;
    public function addPrivateNote(int $orderId, string $message): void;
}

interface LicenseProvider {
    public function issueForOrder(int $orderId): LicenseIssueResult;
}
```

قواعد DTO/Value Object:

- آرایه associative آزاد بین لایه‌ها ممنوع است.
- مبلغ همیشه `Money` با `amount` صحیح و `currency` مشخص است.
- status خارجی ابتدا map و validate می‌شود؛ string خام وارد منطق سفارش نمی‌شود.
- زمان‌ها UTC و immutable هستند.
- identifier خالی یا نامعتبر در constructor رد می‌شود.

---

## 10. مدل وضعیت

### 10.1 وضعیت Payment Attempt

```text
created
  ├──> redirect_ready ───> pending ───> paid
  │                           ├───────> failed
  │                           ├───────> canceled
  │                           └───────> expired
  └──> create_failed
```

قواعد:

- `paid` terminal است؛ پیام failed/canceled/expired آن را تغییر نمی‌دهد.
- `create_failed` می‌تواند با همان idempotency key بازیابی شود.
- status ناشناخته از partner به `unknown` داخلی map نمی‌شود؛ رد و alert می‌شود.
- تلاش پرداخت جدید برای همان سفارش یک `payment_request_id` جدید می‌گیرد.

### 10.2 وضعیت Event

```text
received -> authenticated -> queued -> processed
              └───────────> rejected
```

- `event_id` یکتا است.
- nonce ورودی با `ReplayGuard` و unique constraint فقط یک بار claim می‌شود.
- تکرار همان event پاسخ 2xx می‌گیرد و دوباره queue نمی‌شود.
- همان event ID با payload hash متفاوت رخداد امنیتی است و reject می‌شود.

### 10.3 وضعیت License

```text
not_required
pending -> issuing -> issued
             └────> retrying -> issued
                         └───> failed_manual_action
```

- `issued` terminal و idempotent است.
- نبود دوره در سفارش `not_required` است، نه error.
- شکست license وضعیت paid سفارش را تغییر نمی‌دهد.

---

## 11. مدل داده و persistence

برای هم‌زمانی و audit مالی، تکیه صرف بر order meta ممنوع است. دو جدول business integration و یک جدول کوچک امنیتی نیاز است.

### 11.1 جدول `{$wpdb->prefix}rpb_payment_attempts`

| ستون | نوع مفهومی | قاعده |
|---|---|---|
| `id` | bigint unsigned | primary key |
| `order_id` | bigint unsigned | index؛ شناسه Woo order |
| `request_id` | char(36) | unique؛ UUID هر attempt |
| `payment_id` | varchar(191), nullable | unique پس از attach |
| `status` | varchar(32) | status داخلی allowlist |
| `amount` | bigint signed | integer؛ بدون float |
| `currency` | char(3) | uppercase ISO-like code |
| `transaction_id` | varchar(191), nullable | unique برای paid |
| `failure_code` | varchar(64), nullable | کد داخلی بدون secret |
| `created_at` | datetime UTC | immutable |
| `updated_at` | datetime UTC | آخرین تغییر |
| `verified_at` | datetime UTC, nullable | آخرین verify موفق |
| `version` | bigint unsigned | optimistic concurrency |

### 11.2 جدول `{$wpdb->prefix}rpb_payment_events`

| ستون | نوع مفهومی | قاعده |
|---|---|---|
| `id` | bigint unsigned | primary key |
| `event_id` | varchar(191) | unique |
| `payment_id` | varchar(191) | index |
| `payload_hash` | char(64) | SHA-256؛ نه payload خام |
| `state` | varchar(32) | received/queued/processed/rejected |
| `reason_code` | varchar(64), nullable | کد خطا |
| `received_at` | datetime UTC | زمان دریافت |
| `processed_at` | datetime UTC, nullable | زمان پایان |

identifierهای خارجی در دیتابیس با collation حساس به حروف نگهداری می‌شوند؛ تغییر حروف کوچک/بزرگ نباید دو شناسه مستقل را یکی کند.

### 11.3 جدول `{$wpdb->prefix}rpb_replay_nonces`

این جدول فقط برای جلوگیری اتمیک از replay پیام‌های ورودی است و داده مالی محسوب نمی‌شود.

| ستون | نوع مفهومی | قاعده |
|---|---|---|
| `id` | bigint unsigned | primary key |
| `key_id` | varchar(64) | شناسه کلید امضاکننده |
| `nonce_hash` | char(64) | SHA-256 nonce؛ unique همراه key ID |
| `signature_timestamp` | bigint signed | زمان ادعاشده پیام |
| `expires_at` | datetime UTC | زمان امن پاک‌سازی |
| `created_at` | datetime UTC | زمان claim |

- claim باید با unique constraint اتمیک باشد؛ check-then-insert مجاز نیست.
- nonce خام لازم نیست ذخیره شود.
- cleanup فقط nonceهای منقضی را batch و محدود حذف می‌کند.
- object cache یا transient جایگزین این جدول نیست.

### 11.4 Order Meta مجاز

فقط برای نمایش و اتصال سریع به WooCommerce، با API خود order:

- `_rpb_payment_id`
- `_rpb_request_id`
- `_rpb_transaction_id`
- `_rpb_verified_at`
- `_rpb_license_state`

نمونه مجاز:

```php
$order = wc_get_order($orderId);
$order->update_meta_data('_rpb_payment_id', $paymentId);
$order->save();
```

نمونه ممنوع:

```php
update_post_meta($orderId, '_rpb_payment_id', $paymentId);
```

### 11.5 Migration

- schema version در option اختصاصی نگهداری می‌شود.
- migrationها versioned، forward-only و قابل اجرای مجدد هستند.
- ساخت/تغییر جدول با `dbDelta()` و تست integration انجام می‌شود.
- هیچ migration سنگین در request کاربر اجرا نمی‌شود.
- اطلاعات مالی در deactivation حذف نمی‌شود.
- uninstall به‌طور پیش‌فرض داده مالی را حفظ می‌کند؛ حذف فقط با تصمیم محصول، flag صریح و ADR مجاز است.

---

## 12. قرارداد خارجی با سامانه همکاران

Contract v1 طبق ADR-0001 تثبیت شده و مرجع normative آن پوشه `docs/contracts/v1/` است. در صورت اختلاف این بخش با فایل‌های قرارداد، ترتیب اعتبار درج‌شده در `docs/contracts/v1/README.md` ملاک است.

مالک قرارداد فروشگاه است و تیم سامانه واسط پیاده‌سازی خود را با آن منطبق می‌کند. تغییر شکستن‌زا فقط در `v2` و با ADR جدید مجاز است.

### 12.1 Create Payment

```http
POST /api/v1/payment-requests
Idempotency-Key: <payment_request_id>
X-RPB-Signature-Version: 1
X-RPB-Merchant-Id: <merchant_id>
X-RPB-Key-Id: <key_id>
X-RPB-Timestamp: <unix-seconds>
X-RPB-Nonce: <uuid-v4>
X-RPB-Signature: <lowercase-hex>
Content-Type: application/json
```

body باید schema کامل OpenAPI را پاس کند. نمونه:

```json
{
  "api_version": "1",
  "merchant_order_id": "12345",
  "payment_request_id": "550e8400-e29b-41d4-a716-446655440000",
  "amount": 1250000,
  "currency": "IRR",
  "return_url": "https://store.example/?wc-api=rahbar_payment_bridge_return",
  "notify_url": "https://store.example/wp-json/rpb/v1/payment-notifications"
}
```

`amount` از snapshot صحیح `IRT` سفارش با تبدیل دقیق `IRT × 10` تولید می‌شود. float و currency دیگر در API v1 ممنوع است. `customer_mobile` اختیاری و در صورت ارسال باید E.164 باشد.

پاسخ create باید امضاشده، bindشده به request nonce و مطابق schema باشد:

```json
{
  "api_version": "1",
  "payment_id": "pay_test_01J00000000000000000000000",
  "payment_request_id": "550e8400-e29b-41d4-a716-446655440000",
  "merchant_order_id": "12345",
  "status": "pending",
  "redirect_url": "https://partner-test.example.com/pay/pay_test_01J00000000000000000000000",
  "created_at": "2026-08-01T08:30:00Z",
  "expires_at": "2026-08-01T08:45:00Z"
}
```

### 12.2 Notification

```http
POST /wp-json/rpb/v1/payment-notifications
```

notification یک trigger حداقل یک‌بارمصرف است و هرگز proof مالی نیست. body نمونه:

```json
{
  "api_version": "1",
  "event_id": "2f1c5f42-a5b7-4cc4-88a8-7cf8c46a1e21",
  "event_type": "payment.status_changed",
  "payment_id": "pay_test_01J00000000000000000000000",
  "payment_request_id": "550e8400-e29b-41d4-a716-446655440000",
  "merchant_order_id": "12345",
  "amount": 1250000,
  "currency": "IRR",
  "status": "paid",
  "transaction_id": "trx_test_987654321",
  "paid_at": "2026-08-01T08:32:10Z",
  "occurred_at": "2026-08-01T08:32:11Z"
}
```

event جدید پس از authentication/schema/dedup و queue شدن، HTTP 202 می‌گیرد. duplicate یکسان HTTP 200 و event ID یکسان با body متفاوت HTTP 409 می‌گیرد.

### 12.3 Status

```http
GET /api/v1/payments/{payment_id}
```

پاسخ status تنها مرجع authoritative خارجی برای `VerifyPayment` است و باید شناسه‌های payment/request/order، amount، currency، status، transaction ID و timestampها را برگرداند. `paid` فقط بعد از verify قطعی سامانه با PSP صادر می‌شود.

### 12.4 Browser Return

```http
GET /?wc-api=rahbar_payment_bridge_return&payment_id=pay_987654
```

این route:

- هیچ state مالی را تغییر نمی‌دهد؛
- در صورت pending بودن فقط verify job را schedule می‌کند؛
- کاربر را به order received/status page هدایت می‌کند؛
- پیام «در حال بررسی» یا نتیجه ذخیره‌شده را نشان می‌دهد.

### 12.5 قواعد client

- فقط WordPress HTTP API؛ cURL خام ممنوع.
- base URL از تنظیمات trusted؛ URL دلخواه request ممنوع.
- HTTPS در production اجباری.
- connect timeout: 5 ثانیه؛ total timeout: 15 ثانیه.
- retry POST فقط با همان Idempotency-Key.
- endpointهای machine-to-machine v1 هیچ query string نمی‌پذیرند.
- تمام پاسخ‌ها، شامل خطاها، پیش از parse تجاری از نظر HMAC و request nonce بررسی می‌شوند.
- response غیر JSON، schema ناقص و status ناشناخته خطای typed هستند.
- redirect URL فقط با scheme `https` و host allowlisted پذیرفته می‌شود.
- هیچ network call در constructor، hook registration یا DB transaction انجام نمی‌شود.
- Mock محلی باید همین قرارداد و همه کنترل‌های امنیتی را اجرا کند؛ bypass تستی در client ممنوع است.

---

## 13. امنیت

### 13.1 Authentication ماشین‌به‌ماشین

پروفایل نهایی `RPB-HMAC-V1`:

- HMAC-SHA256؛
- secret پایه ۳۲ بایت تصادفی و در زمان تبادل Base64؛
- کلید مستقل test/production، merchant و جهت پیام؛
- `key_id` برای rotation؛
- headerهای namespaceدار `X-RPB-*`؛
- request canonical شامل marker/type، merchant، key ID، method، path، timestamp، nonce، idempotency key و SHA-256 raw body؛
- response canonical شامل marker/type، merchant، key ID، method/path اصلی، HTTP status، timestamp، nonce پاسخ، nonce درخواست و SHA-256 raw body؛
- query در endpointهای امضاشده v1 ممنوع؛
- JSON با UTF-8 و hash روی بایت‌های خام wire؛ GET با hash رشته خالی؛
- خروجی امضا lowercase hexadecimal؛ LF بین خطوط و بدون LF پایانی؛
- مقایسه با `hash_equals()`؛
- پنجره زمانی حداکثر ۳۰۰ ثانیه؛
- nonce UUID یک‌بارمصرف با retention حداقل ۱۰ دقیقه؛
- UTC/NTP روی دو سرور.

جزئیات بایت‌به‌بایت در `docs/contracts/v1/security.md` و سه fixture عمومی در `test-vectors.json` قفل شده‌اند. اتصال واقعی تنها پس از یکسان‌شدن خروجی پیاده‌سازی مستقل تیم سامانه مجاز است.

### 13.2 REST route

- namespace نسخه‌دار: `rpb/v1`؛
- فقط `POST`؛
- `permission_callback` واقعی برای verify signature؛
- raw body قبل از parse برای امضا؛
- `Content-Type: application/json`؛
- حداکثر body size مشخص؛
- schema و type validation برای تمام فیلدها؛
- خطای عمومی بدون stack trace؛
- response با `Cache-Control: no-store`؛
- rate limiting دفاعی بدون اتکا به IP به‌عنوان authentication.

Nonce وردپرس جایگزین امضای server-to-server نیست.

### 13.3 Secret Management

ترتیب ترجیح:

1. Secret Manager زیرساخت؛
2. constant امن در `wp-config.php` خارج از Git؛
3. فایل config خارج web root با permission محدود.

نمونه نام constant:

```php
define('RPB_PARTNER_API_SECRET', 'loaded-outside-repository');
```

UI فقط وجود secret و `key_id` را نشان می‌دهد، نه مقدار secret را.

### 13.4 داده ممنوع

ذخیره یا log این موارد ممنوع است:

- PAN کامل؛
- CVV2؛
- OTP؛
- password/cookie/session کاربر؛
- secret و signature؛
- redirect token کامل؛
- raw request/response بدون redaction.

### 13.5 WordPress Admin

- capability برای تنظیمات: حداقل `manage_woocommerce`؛
- nonce برای تمام فرم‌های تغییر state؛
- sanitize هنگام ورود و escape هنگام خروج؛
- nonce هرگز جای capability را نمی‌گیرد؛
- `is_admin()` مجوز دسترسی محسوب نمی‌شود.

---

## 14. هم‌زمانی، Idempotency و قفل

### مشکل

دو notification هم‌زمان، refresh کاربر و reconciliation ممکن است در یک لحظه یک پرداخت را پردازش کنند. الگوی «اول بخوان، بعد اگر paid نبود بنویس» race condition دارد.

### راهکار

- `request_id`، `payment_id`، `event_id` و `transaction_id` دارای unique constraint هستند.
- repository از conditional update برای claim استفاده می‌کند.
- `claimPaidTransition()` فقط برای یک worker مقدار `true` می‌دهد.
- workerهای دیگر نتیجه already-processed می‌گیرند و 2xx/موفق تمام می‌شوند.
- lock قبل از network call گرفته نمی‌شود.
- lock هنگام تغییر نهایی Woo order کوتاه و محدود است.
- پس از crash بین claim و `payment_complete`، reconciliation وضعیت attempt و `WC_Order::is_paid()` را ترمیم می‌کند.

### ممنوع

- transient به‌عنوان تنها lock مالی؛
- object cache به‌عنوان تنها منبع idempotency؛
- کنترل تکرار فقط با order status؛
- sleep و polling داخل HTTP callback؛
- DB transaction باز هنگام call به partner یا SpotPlayer.

---

## 15. WooCommerce Integration

### Gateway API

- کلاس adapter از `WC_Payment_Gateway` ارث می‌برد.
- `process_payment()` فقط use case initiation را فراخوانی می‌کند.
- مبلغ از order گرفته می‌شود؛ هیچ مبلغی از request مرورگر پذیرفته نمی‌شود.
- `payment_complete()` فقط در `CompletePaidOrder` اجرا می‌شود.
- status نهایی بعد از `payment_complete()` به تصمیم WooCommerce وابسته است؛ کد نباید کورکورانه `completed` تحمیل کند.
- empty کردن cart فقط در flow مناسب Woo و پس از موفقیت انجام می‌شود.

### HPOS

- در `before_woocommerce_init` سازگاری `custom_order_tables` اعلام می‌شود، فقط بعد از پاس تست‌ها.
- order با `wc_get_order()` گرفته می‌شود.
- meta با `$order->get_meta()`, `update_meta_data()` و `save()` مدیریت می‌شود.
- query سفارش با `wc_get_orders()` است.
- direct SQL فقط برای جدول‌های خود پلاگین مجاز است و همیشه با `$wpdb->prepare()`.

### Checkout Blocks

- adapter server-side و registration client-side جداست.
- gateway classic و Blocks هر دو همان Application use case را صدا می‌زنند.
- business logic در JavaScript ممنوع است.
- تشخیص نهایی نیاز Blocks در Discovery انجام می‌شود، اما ساختار از ابتدا محل آن را دارد.

### Action Scheduler

نام hookهای پیشنهادی:

- `rpb_verify_payment`
- `rpb_issue_order_license`
- `rpb_reconcile_pending_payments`

تمام actionها:

- group برابر `rahbar-payment-bridge`؛
- آرگومان کوچک و غیرحساس؛
- handler idempotent؛
- retry کنترل‌شده؛
- خطای قابل مشاهده در admin/log.

---

## 16. SpotPlayer Integration

Core پرداخت نباید به SpotPlayer وابسته باشد.

قواعد:

1. `IssueOrderLicense` فقط interface `LicenseProvider` را می‌شناسد.
2. concrete adapter در `Infrastructure/License` قرار دارد.
3. اگر SpotPlayer غیرفعال است، نتیجه typed `provider_unavailable` تولید می‌شود.
4. order paid باقی می‌ماند و job retry/alert می‌شود.
5. قبل از issue، وجود لایسنس قبلی بررسی می‌شود.
6. عدم وجود محصول دوره‌ای `not_required` است.
7. اطلاعات خطای حساس یا پاسخ خام SpotPlayer در order note نوشته نمی‌شود.
8. هیچ فراخوانی SpotPlayer در notification controller انجام نمی‌شود.
9. integration با نسخه نصب‌شده `17.0.1` تست contract/integration دارد.

Retry اولیه پیشنهادی:

```text
1 دقیقه -> 5 دقیقه -> 30 دقیقه -> 2 ساعت -> نیازمند بررسی مدیر
```

این زمان‌ها config داخلی‌اند، نه تنظیمات عمومی کاربر، و پس از داده production قابل بازبینی‌اند.

---

## 17. خطا، retry و بازیابی

خطاها باید typed و قابل تصمیم‌گیری باشند.

### دسته‌ها

| دسته | نمونه | retry |
|---|---|---|
| Validation | مبلغ نامعتبر، فیلد ناقص | خیر |
| Authentication | امضای غلط، key ناشناخته | خیر + alert |
| Transport | timeout، DNS، 502/503 | بله |
| Partner business | payment expired/failed | خیر |
| Conflict | payment متعلق به سفارش دیگر | خیر + alert بحرانی |
| Persistence | deadlock/DB unavailable | بله با محدودیت |
| License provider | SpotPlayer unavailable | بله |

### سیاست verify

پیشنهاد اولیه:

```text
فوری -> 1 دقیقه -> 5 دقیقه -> 15 دقیقه -> 1 ساعت -> 6 ساعت -> 24 ساعت
```

بعد از سقف retry:

- attempt حذف نمی‌شود؛
- status مبهم ثبت می‌شود؛
- alert مدیر ایجاد می‌شود؛
- امکان reconcile دستی امن وجود دارد.

### Reconciliation

- job دوره‌ای pendingهای قدیمی را batch و paginated بررسی می‌کند.
- هیچ query بدون limit مجاز نیست.
- هر run سقف زمانی و تعداد مشخص دارد.
- reconciliation همان `VerifyPayment` را استفاده می‌کند؛ مسیر دوم business logic نمی‌سازد.

---

## 18. تنظیمات

تنظیمات مجاز:

- enabled؛
- title/description checkout؛
- environment: test/production؛
- partner base URL؛
- merchant ID؛
- key ID؛
- timeout؛
- logging level؛
- دکمه تست اتصال بدون پرداخت.

تنظیمات ممنوع:

- انتخاب بانک/PSP؛
- شماره حساب یا شبا؛
- درصد تسهیم؛
- قواعد مالیاتی؛
- secret قابل مشاهده یا قابل export؛
- URL دلخواه notification برای هر سفارش.

تنظیمات با WooCommerce Settings API، sanitize callback و capability مناسب مدیریت می‌شوند.

---

## 19. Logging و Observability

از `wc_get_logger()` با source ثابت استفاده می‌شود.

context استاندارد:

```text
request_id
payment_id
event_id
order_id
operation
result_code
duration_ms
attempt_number
```

قواعد:

- متن log انگلیسی/قابل جست‌وجو و code-based باشد؛ UI می‌تواند فارسی باشد.
- raw payload log نمی‌شود.
- mobile ماسک می‌شود.
- secret، header امضا و token حذف می‌شوند.
- exception بلعیده نمی‌شود؛ به کد typed تبدیل و log می‌شود.
- order note فقط اطلاعات مفید پشتیبانی، نه جزئیات امنیتی، دارد.

شاخص‌های لازم:

- create success/failure؛
- verify success/failure؛
- notification authentication failure؛
- pending age؛
- amount/currency mismatch؛
- duplicate event؛
- paid order without issued license؛
- license retry/failure.

---

## 20. استانداردهای کدنویسی

### PHP

- PHP 8.1 baseline تا تأیید Discovery؛
- `declare(strict_types=1);` در فایل‌های class؛
- WordPress Coding Standards؛
- PSR-4 و namespace؛
- type declaration برای ورودی/خروجی‌های داخلی؛
- `final` برای concrete classهایی که extension point نیستند؛
- dependency injection از constructor؛
- `DateTimeImmutable` و UTC؛
- مبلغ فقط integer؛ float ممنوع؛
- status با enum/value object؛ magic string پراکنده ممنوع.

### WordPress

- `ABSPATH` guard در bootstrap/فایل‌های مستقیم لازم؛
- input: `wp_unslash()` سپس sanitize/validate؛
- output: escape late با تابع متناسب؛
- SQL: `$wpdb->prepare()`؛
- admin action: nonce + capability؛
- REST: permission callback + schema؛
- translation برای متن‌های UI؛
- option و hookها با prefix ثابت.

### طراحی

- controller نازک؛
- use case یک هدف؛
- repository تنها محل persistence integration؛
- هیچ business rule در template یا JavaScript؛
- هیچ class بزرگ همه‌کاره؛
- composition بر inheritance ترجیح دارد؛
- static state قابل تغییر ممنوع؛
- global function فقط bootstrapهای ضروری و نام‌گذاری‌شده.

### کیفیت

فرمان‌های هدف Composer:

```text
composer lint
composer analyse
composer test:unit
composer test:integration
composer test:contract
```

- PHPCS با WordPress/WooCommerce rules؛
- PHPStan با WordPress stubs و baseline کنترل‌شده؛
- PHPUnit؛
- baseline نباید برای پنهان کردن خطای جدید رشد کند؛
- warning جدید در PHP/WP debug log قابل پذیرش نیست.

---

## 21. استراتژی تست

### Unit

برای منطق خالص:

- Money equality و currency؛
- status mapping؛
- canonical string و HMAC؛
- timestamp/nonce policy؛
- DTO validation؛
- transition rules؛
- retry classification؛
- payload redaction.

### Integration

با WordPress/WooCommerce test environment:

- activation و migration؛
- unique constraints؛
- repository concurrency/claim؛
- REST auth و schema؛
- Woo order CRUD با HPOS on/off؛
- `payment_complete()` و hookها؛
- Action Scheduler enqueue/handler؛
- settings sanitize/capability؛
- SpotPlayer adapter با seam تستی.

### Contract

با mock server و fixtureهای مشترک دو تیم:

- create request/response؛
- signature test vectors؛
- status mapping؛
- error mapping؛
- timeout/retry؛
- malformed JSON/schema؛
- duplicate idempotency key.

### E2E

- checkout تا redirect؛
- پرداخت موفق؛
- failed/canceled/expired؛
- browser return قبل/بعد notification؛
- کاربر بدون return؛
- notification تکراری و هم‌زمان؛
- مبلغ/ارز ناهماهنگ؛
- retry پرداخت از My Account؛
- صدور لایسنس؛
- SpotPlayer unavailable؛
- checkout Classic/Block بر اساس scope نهایی.

### تست‌های اجباری امنیتی

- signature غلط؛
- body دستکاری‌شده؛
- timestamp منقضی؛
- nonce تکراری؛
- event ID یکسان با payload متفاوت؛
- host غیرمجاز در redirect؛
- method/content type اشتباه؛
- payload بزرگ؛
- secret leakage scan.

### Quality Gate هر Pull Request

هر تغییر باید حداقل این شرایط را پاس کند:

1. تست لایه مرتبط؛
2. PHPCS؛
3. PHPStan؛
4. عدم warning در WP_DEBUG؛
5. عدم تغییر فایل vendor؛
6. پوشش سناریوی شکست، نه فقط happy path؛
7. به‌روزرسانی سند/ADR در تغییر معماری.

---

## 22. نقشه راه اجرایی و Gateها

وضعیت‌ها فقط یکی از این‌ها هستند: `NOT STARTED`, `IN PROGRESS`, `BLOCKED`, `DONE`.

### Phase 0 — Discovery و Contract

وضعیت: `BLOCKED` — گیت داخلی `DONE`؛ گیت خارجی منتظر ورودی و انطباق تیم سامانه است.

خروجی‌ها:

- [x] PRD اولیه؛
- [x] Architecture v1.1 و ADR-0001؛
- [ ] نام رسمی سامانه و دامنه‌های test/production؛
- [x] ثبت PHP 8.3.30 و baseline کد PHP 8.1؛ اندازه‌گیری مجدد وب در release health gate؛
- [x] ثبت HPOS خاموش، checkout کلاسیک و الزام تست HPOS/Blocks؛
- [x] OpenAPI 3.1.1 Contract v1؛
- [x] canonicalization درخواست/پاسخ و سه test vector اولیه؛
- [x] status/error catalog؛
- [x] سیاست retry notification؛
- [x] تبدیل مرزی `IRT × 10 → IRR` بدون float؛
- [x] سیاست double-paid و خارج‌بودن refund/chargeback از v1؛
- [x] parse/validation ساختاری OpenAPI و JSON، بازمحاسبه مستقل test vectorها، OpenSpec strict و diff check؛
- [ ] تصمیم guest checkout و هویت لایسنس.

گیت داخلی — مجوز آغاز Skeleton و توسعه Mock-only:

- [x] OpenAPI و JSONها parse و از نظر ساختار/`$ref`های محلی validate شدند؛
- [x] هر سه test vector با پیاده‌سازی مستقل .NET/PowerShell باز‌محاسبه و با fixture یکسان شدند؛
- [x] consistency بین Architecture، ADR، OpenSpec و Contract و اعتبار OpenSpec strict تأیید شد؛

کنترل تکمیلی و غیرمسدودکننده گیت داخلی: linter کامل OpenAPI باید به‌صورت dependency نسخه‌ثابت در CI فاز ۱ اضافه شود؛ اجرای دانلودی موقت آن در این محیط توسط policy امنیتی رد شد.

گیت خارجی — مجوز اتصال واقعی/UAT/Production:

- نام/مالک‌ها، base URL/allowlist و credential محیط از تیم سامانه دریافت شده باشد؛
- تیم سامانه قرارداد create/status/notification و بردارهای تست را پاس و sign-off کرده باشد؛
- Mock به Test واقعی بدون تغییر کد client تعویض و contract/UAT موفق شده باشد؛
- SLA/rate/payload/retention عملیاتی نهایی شده باشد.

طبق ADR-0001، بازبودن گیت خارجی مانع Phase 1، Domain/Persistence و جریان‌های Mock-only نیست؛ ولی فعال‌سازی gateway روی Production و هر اعتماد به سامانه واقعی ممنوع است.

### Phase 1 — Skeleton و Quality Tooling

وضعیت: `IN PROGRESS`

خروجی‌ها:

- bootstrap، Composer و PSR-4؛
- Plugin composition root؛
- PHPCS/PHPStan/PHPUnit؛
- CI پایه؛
- activation/deactivation shell؛
- health checks وابستگی‌ها.

Exit Gate:

- پلاگین بدون warning فعال/غیرفعال شود.
- lint/analyse/test در CI سبز باشد.
- هنوز network/payment logic وارد gateway نشده باشد.

### Phase 2 — Domain و Persistence

وضعیت: `NOT STARTED`

خروجی‌ها:

- Money/Status/Attempt/Event value objects؛
- migration جدول‌ها؛
- repositoryها؛
- unique constraints و atomic claim؛
- تست concurrency و migration.

Exit Gate:

- event و payment تکراری در تست هم‌زمان فقط یک بار پذیرفته شوند.
- migration قابل اجرای مجدد باشد.

### Phase 3 — Partner API Client و Security

وضعیت: `NOT STARTED`

خروجی‌ها:

- HTTP client؛
- signer/verifier؛
- response mapper؛
- typed errors؛
- mock server/fixtures؛
- contract tests.

Exit Gate:

- test vector دو تیم یک نتیجه امضا تولید کند.
- create و status در sandbox mock پاس شوند.
- SSRF/host validation و redaction تست شده باشد.

### Phase 4 — WooCommerce Initiation و Redirect

وضعیت: `NOT STARTED`

خروجی‌ها:

- `WC_Payment_Gateway` adapter؛
- settings اتصال؛
- create attempt؛
- redirect allowlist؛
- خطا و retry UX.

Exit Gate:

- checkout سفارش را pending و attempt را دقیقاً یک بار ایجاد کند.
- double click تراکنش ناخواسته نسازد.
- هیچ نام/منطق PSP در پلاگین وجود نداشته باشد.

### Phase 5 — Notification، Verify و Order Completion

وضعیت: `NOT STARTED`

خروجی‌ها:

- REST notification route؛
- browser return route؛
- event idempotency؛
- async verification؛
- order completion؛
- reconciliation اولیه.

Exit Gate:

- جعل return نتیجه مالی ایجاد نکند.
- duplicate/concurrent notification فقط یک `payment_complete()` ایجاد کند.
- amount/currency mismatch سفارش را paid نکند.
- user-no-return scenario پاس شود.

### Phase 6 — SpotPlayer License Integration

وضعیت: `NOT STARTED`

خروجی‌ها:

- LicenseProvider port؛
- SpotPlayer adapter؛
- async license job؛
- retry و admin visibility؛
- تست لایسنس تکراری و provider unavailable.

Exit Gate:

- paid order حداکثر یک لایسنس بگیرد.
- خطای SpotPlayer پرداخت را rollback نکند.
- retry و manual recovery تست شود.

### Phase 7 — Blocks، Admin و Operations

وضعیت: `NOT STARTED`

خروجی‌ها:

- Checkout Blocks integration در صورت نیاز؛
- health/status admin UI؛
- safe logs؛
- reconciliation batch؛
- alertهای اصلی؛
- runbook پشتیبانی.

Exit Gate:

- checkout واقعی سایت کامل پاس شود.
- pending قدیمی و license failure قابل مشاهده و بازیابی باشند.
- log leakage scan پاک باشد.

### Phase 8 — Hardening و Release

وضعیت: `NOT STARTED`

خروجی‌ها:

- E2E کامل؛
- load/concurrency test notification؛
- security review؛
- backup/rollback plan؛
- staged rollout؛
- 72 ساعت پایش نزدیک.

Exit Gate:

- تمام معیارهای پذیرش PRD پاس شوند.
- هیچ blocker امنیتی/مالی باز نباشد.
- rollback آزمایش شده باشد.

---

## 23. فرایند تغییر معماری و ADR

هر تغییری که یکی از موارد زیر را عوض کند نیازمند ADR است:

- source of truth پرداخت؛
- مدل status؛
- schema جدول؛
- endpoint یا authentication؛
- dependency direction؛
- روش قفل/idempotency؛
- نحوه صدور لایسنس؛
- حداقل نسخه PHP/WP/Woo؛
- dependency خارجی جدید.

مسیر ADRها:

```text
docs/adr/NNNN-short-title.md
```

قالب:

```markdown
# ADR-NNNN: عنوان

## وضعیت
Proposed | Accepted | Superseded | Rejected

## زمینه
مسئله واقعی چیست؟

## تصمیم
چه چیزی انتخاب شد؟

## گزینه‌های ردشده
چه گزینه‌هایی و چرا؟

## پیامدها
هزینه، ریسک، migration و تست لازم چیست؟
```

قواعد:

- ابتدا ADR، سپس کد؛
- ADR بدون دلیل «ساده‌تر است» پذیرفته نیست؛
- ADR پذیرفته‌شده باید این سند و roadmap را به‌روزرسانی کند.

---

## 24. فهرست ضدالگوهای ممنوع

هر مورد زیر blocker بازبینی است:

- اتصال مستقیم به بانک/PSP؛
- PSP switch/if داخل پلاگین؛
- اعتماد به `$_GET['status']` یا `$_POST['success']`؛
- `payment_complete()` در return controller؛
- صدور لایسنس قبل از verify؛
- صدور لایسنس هم‌زمان داخل notification؛
- `new WC_Order()` به‌جای `wc_get_order()` در Application/Infrastructure؛
- `get_post_meta()`/`update_post_meta()` برای order data؛
- SQL مستقیم روی جدول‌های WooCommerce؛
- float برای مبلغ؛
- MD5 یا secret در URL؛
- `permission_callback => __return_true` برای notification مالی؛
- nonce وردپرس به‌عنوان امضای سامانه همکاران؛
- log کردن raw payload/headerها؛
- `catch (Throwable) {}` یا return false مبهم؛
- retry بی‌نهایت؛
- network call در constructor یا hook registration؛
- DB transaction باز هنگام network call؛
- transient/object cache به‌عنوان lock اصلی؛
- business logic در controller/template/JavaScript؛
- class همه‌کاره Gateway/Manager؛
- global mutable state؛
- تغییر vendor/plugin/theme برای workaround؛
- TODO امنیتی در مسیر production؛
- تکمیل فاز بدون تست Exit Gate.

---

## 25. چک‌لیست بازبینی کد

### معماری

- [ ] تغییر در لایه درست قرار دارد.
- [ ] جهت dependency حفظ شده است.
- [ ] controller و Woo adapter نازک هستند.
- [ ] I/O پشت interface قرار دارد.
- [ ] تغییر معماری ADR دارد.

### پرداخت

- [ ] browser return هیچ state مالی تغییر نمی‌دهد.
- [ ] مبلغ/ارز/شناسه/status قبل از paid تطبیق می‌شوند.
- [ ] مسیر idempotency و concurrency تست دارد.
- [ ] `payment_complete()` فقط در سرویس مجاز اجرا می‌شود.
- [ ] paid با event دیرهنگام عقب نمی‌رود.

### WooCommerce

- [ ] فقط CRUD برای order استفاده شده است.
- [ ] HPOS بررسی شده است.
- [ ] Action Scheduler handler idempotent است.
- [ ] status سفارش دستی و کورکورانه completed نشده است.

### امنیت

- [ ] auth قبل از action است.
- [ ] nonce + capability برای admin وجود دارد.
- [ ] REST schema کامل است.
- [ ] input validate/sanitize و output escape شده است.
- [ ] secret/payload حساس log نشده است.
- [ ] host و HTTPS validate شده‌اند.

### تست و عملیات

- [ ] happy path و failure path تست دارند.
- [ ] خطا typed و قابل مشاهده است.
- [ ] retry محدود و قابل بازیابی است.
- [ ] PHPCS/PHPStan/tests سبز هستند.
- [ ] roadmap/documentation به‌روز شده است.

---

## 26. Definition of Done هر تغییر

یک تغییر زمانی تمام است که:

1. رفتار مورد نیاز را بدون شکستن invariantها پیاده کرده باشد؛
2. تست مناسب در سبک‌ترین لایه قابل اعتماد اضافه شده باشد؛
3. failure mode اصلی پوشش داده شده باشد؛
4. lint، static analysis و تست‌ها پاس باشند؛
5. log و error handling قابل پشتیبانی باشند؛
6. هیچ secret یا داده حساس اضافه نشده باشد؛
7. مستند، roadmap و ADR در صورت نیاز به‌روز باشند؛
8. reviewer بتواند با معیار پذیرش مشخص نتیجه را تأیید کند.

«روی سیستم من کار کرد» Definition of Done نیست.

---

## 27. دستور شروع هر جلسه توسعه

هر توسعه‌دهنده یا عامل کدنویسی باید در آغاز کار این ترتیب را اجرا کند:

1. `AGENTS.md` و این سند را کامل بخواند.
2. آخرین وضعیت roadmap را پیدا کند.
3. PRD/ADR مرتبط با کار را بررسی کند.
4. فایل‌ها و تست‌های فعلی همان بخش را inspect کند.
5. نتیجه مورد انتظار و failure mode را مشخص کند.
6. کمترین تغییر منطبق با معماری را پیاده کند.
7. تست‌ها و quality gate را اجرا کند.
8. وضعیت roadmap را فقط در صورت پاس Gate به‌روزرسانی کند.

اگر کد موجود با این سند تعارض داشت، تعارض باید گزارش و اصلاح شود؛ کد موجود به‌تنهایی مجوز ادامه ضدالگو نیست.

---

## 28. پرسش‌های باز فاز صفر

این موارد مانع گیت خارجی‌اند؛ فقط مورد هویت لایسنس می‌تواند طراحی داخلی مربوط به SpotPlayer را نیز متوقف کند:

1. نام رسمی، Base URL و allowlist دامنه‌های سامانه چیست؟
2. آیا guest checkout فعال است و هویت گیرنده لایسنس چگونه تعیین می‌شود؟
3. seam واقعی SpotPlayer 17.0.1 و mapping محصول به دوره چیست؟
4. حداکثر payload، rate limit، uptime/response SLA و retention عملیاتی مورد پذیرش تیم سامانه چیست؟
5. مالک فنی و مالک رخداد Production در هر دو تیم چه کسانی هستند؟
6. کلیدها و شناسه‌های واقعی Test/Production از چه کانال امنی provision می‌شوند؟

موارد حل‌شده: ارز مرزی `IRR` با تبدیل `IRT × 10`، schemaهای v1، `RPB-HMAC-V1`، سه بردار تست اولیه، status/errorها، تعریف `paid`، retry تا ۲۴ ساعت، سیاست double-paid و خارج‌بودن refund/chargeback از v1.

---

## 29. تاریخچه سند

| نسخه | تاریخ | تغییر |
|---|---|---|
| 1.2.0 | 2026-08-01 | شروع Phase 1، ثبت PHP فعال 8.1.32 و ADR-0002 برای toolchain و CI مستقل پلاگین |
| 1.1.0 | 2026-08-01 | تثبیت Contract v1 تحت مالکیت فروشگاه، HMAC دقیق، تبدیل IRT/IRR، Mock-first، گیت داخلی/خارجی و ADR-0001 |
| 1.0.0 | 2026-08-01 | ایجاد معماری پایه، invariants، لایه‌ها، مدل داده، امنیت، تست و نقشه راه |
