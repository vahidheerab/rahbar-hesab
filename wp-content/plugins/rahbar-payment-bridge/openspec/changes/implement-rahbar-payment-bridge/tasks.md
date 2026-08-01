> وضعیت شروع: گیت داخلی Contract v1 با ADR-0001 از گیت خارجی سامانه جدا شده است. پس از اعتبارسنجی اسناد و test vectorها، Phase 1 و توسعه Mock-only مجاز است؛ اتصال Test واقعی، UAT و Production تا تکمیل 0.1، 0.2، 0.18، 0.23، 0.25 و Exit Gate خارجی ممنوع می‌ماند. هر فاز فقط پس از Exit Gate خودش بسته می‌شود.

## 0. Phase 0 — Discovery و Contract Freeze

- [ ] 0.1 نام رسمی سامانه واسط، مالک فنی و مالک رخداد production در هر دو تیم را ثبت کنید.
- [ ] 0.2 base URL و host allowlist محیط‌های test و production را از تیم سامانه دریافت و تأیید کنید.
- [x] 0.3 PHP وب و CLI فعال Laragon برابر 8.1.32 ثبت و baseline PHP 8.1 تصویب شد؛ پیش از Production دوباره در health check اندازه‌گیری شود.
- [x] 0.4 وضعیت جاری HPOS خاموش، checkout فعال Classic و در دسترس‌بودن Action Scheduler ثبت شد؛ سازگاری HPOS/Blocks همچنان در تست‌ها الزامی است.
- [x] 0.5 currency فروشگاه `IRT` و مرز API برابر integer `IRR` با تبدیل دقیق `IRT × 10` در Contract v1 تثبیت شد.
- [x] 0.6 OpenAPI v1 برای create payment با فیلدها، validation، response و idempotency نهایی شد.
- [x] 0.7 OpenAPI v1 برای authoritative status با identifierها، Money، transaction ID و timestampها نهایی شد.
- [x] 0.8 schema و delivery semantics اعلان notification نهایی شد.
- [x] 0.9 catalog کامل statusها و transitionهای مجاز قفل شد.
- [x] 0.10 catalog خطاها، HTTP status و retryable semantics تثبیت شد.
- [x] 0.11 `paid` فقط پس از verify قطعی سامانه واسط با PSP تعریف شد.
- [x] 0.12 canonicalization دقیق request/response HMAC در `security.md` بایت‌به‌بایت نهایی شد و query در endpointهای ماشینی v1 ممنوع شد.
- [x] 0.13 encoding امضا/body، newline، empty body و headerهای نسخه ۱ صریح شد.
- [x] 0.14 سه test vector برای request، response و notification با PHP تولید و مستقل با HMACSHA256 در .NET/PowerShell یکسان‌سازی شد.
- [x] 0.15 برنامه key provisioning، کلیدهای جهت‌دار، key ID، rotation، overlap، revoke و جداسازی test/production تصویب شد.
- [x] 0.16 window برابر ۳۰۰ ثانیه، UTC/NTP، nonce UUID، retention حداقل ۱۰ دقیقه و bind شدن response به request nonce نهایی شد.
- [x] 0.17 connect timeout برابر ۵ ثانیه، total timeout برابر ۱۵ ثانیه و برنامه retry مشترک تا ۲۴ ساعت نهایی شد.
- [ ] 0.18 حداکثر payload، rate-control، SLA، retention event و correlation ID بین دو تیم را تعیین کنید.
- [x] 0.19 سیاست چند attempt و دو پرداخت موفق ثبت شد: اولین paid معتبر claim می‌کند و paid دوم incident بحرانی با رسیدگی مالی دستی و بدون تکمیل/لایسنس/refund خودکار است.
- [ ] 0.20 سیاست guest checkout و هویت گیرنده لایسنس را با محصول و تیم SpotPlayer نهایی کنید.
- [ ] 0.21 seam/API واقعی SpotPlayer 17.0.1، mapping محصول به دوره و روش تشخیص لایسنس قبلی را مستند کنید.
- [x] 0.22 refund، chargeback و revoke خودکار رسماً خارج از محدوده v1 ثبت شد و افزودن آن Change/ADR جدا می‌خواهد.
- [ ] 0.23 sandbox قابل دسترس، credential تستی و مجموعه fixtureهای success/pending/failed/canceled/expired/error را تحویل بگیرید.
- [x] 0.24 ADR-0001، Contract v1، `ARCHITECTURE.md` و artifactهای OpenSpec با تصمیم‌های داخلی Phase 0 همگام شدند.
- [ ] 0.25 Contract v1 و test vectorها را توسط نماینده فنی هر دو تیم sign-off کنید.
- [ ] 0.26 Exit Gate فاز صفر را ثبت کنید: create/status/notification تأیید شده، واحد مبلغ و source of truth قطعی و هیچ ابهام امنیتی باقی نمانده است.
- [x] 0.27 گیت داخلی با parse YAML، validation ساختار و local refهای OpenAPI، parse تمام JSONها، بازمحاسبه مستقل سه test vector، OpenSpec strict و `git diff --check` پاس شد. lint شخص‌ثالث دانلودی به‌دلیل policy محیط اجرا نشد و در CI فاز ۱ اضافه می‌شود.

## 1. Phase 1 — Skeleton و Quality Tooling

- [x] 1.1 Change implementation پس از گیت داخلی 0.27 فعال و scope طبق ADR-0002 به ریشه منطقی همین پلاگین محدود شد؛ اتصال واقعی تا گیت خارجی ممنوع است.
- [ ] 1.2 ساختار پوشه‌های `src/Domain`, `src/Application`, `src/Infrastructure`, `src/Presentation`, `tests`, `assets`, `languages` و `templates` را مطابق معماری ایجاد کنید.
- [ ] 1.3 `composer.json` را با PHP 8.1، PSR-4 برای `Rahbar\PaymentBridge\` و dependencyهای development لازم تعریف کنید.
- [ ] 1.4 فایل اصلی `rahbar-payment-bridge.php` را با plugin header، ABSPATH guard، ثابت‌های پایه و autoloader حداقلی ایجاد کنید.
- [ ] 1.5 `Plugin.php` را به‌عنوان composition root صریح بدون service locator یا singleton سراسری بسازید.
- [ ] 1.6 contract ثبت hookها/routeها را با متدهای صریح `register_hooks()` و `register_routes()` پایه‌گذاری کنید.
- [ ] 1.7 guard سازگاری PHP، WordPress و WooCommerce را بدون fatal error پیاده کنید.
- [ ] 1.8 رفتار نبود WooCommerce را پیاده کنید: عدم bootstrap payment و نمایش notice قابل اقدام فقط در admin.
- [ ] 1.9 shell اولیه Activator، Deactivator، Migrations و `uninstall.php` را بدون حذف داده مالی ایجاد کنید.
- [ ] 1.10 declaration سازگاری HPOS را پشت تست/feature readiness آماده کنید و تا پاس تست فعال نکنید.
- [ ] 1.11 PHPUnit bootstrap واحد و integration را با WordPress/WooCommerce test environment پیکربندی کنید.
- [ ] 1.12 PHPCS را با WordPress/WooCommerce rules و exclusionهای حداقلی قابل توجیه پیکربندی کنید.
- [ ] 1.13 PHPStan را با WordPress stubs و سطح مصوب پیکربندی کنید؛ baseline خالی یا کنترل‌شده باشد.
- [ ] 1.14 Composer scriptهای `lint`, `analyse`, `test:unit`, `test:integration` و `test:contract` را اضافه کنید.
- [ ] 1.15 CI پایه را برای نصب dependency، lint، static analysis و unit tests روی PHP 8.1 و runtime هدف بسازید.
- [ ] 1.16 smoke test فعال‌سازی/غیرفعال‌سازی با WooCommerce فعال و غیرفعال را اضافه کنید.
- [ ] 1.17 تست کنید constructorها network call و hook side effect ندارند و bootstrap فقط composition انجام می‌دهد.
- [ ] 1.18 README توسعه را با setup محلی، commandهای quality و قانون خواندن AGENTS/ARCHITECTURE اضافه کنید.
- [ ] 1.19 تمام lint/analyse/unit smoke tests را اجرا و warningهای WP_DEBUG را صفر کنید.
- [ ] 1.20 یک OpenAPI linter نسخه‌ثابت را به dev tooling/CI اضافه و Contract v1 را بدون error پاس کنید؛ warningها باید resolve یا با دلیل ثبت شوند.
- [ ] 1.21 Exit Gate فاز یک را ثبت کنید: activation/deactivation بدون warning، CI سبز و هنوز هیچ payment/network logic داخل gateway نیست.

## 2. Phase 2 — Domain و Persistence

- [ ] 2.1 `Money` immutable را با amount integer، currency allowlist و equality دقیق پیاده و unit test کنید.
- [ ] 2.2 `PaymentStatus` و transition policy را برای تمام stateهای معماری پیاده و transitionهای غیرمجاز را تست کنید.
- [ ] 2.3 `PaymentAttempt` را با invariantهای request/order/payment/transaction، Money، timestamp UTC و version بسازید.
- [ ] 2.4 مدل `PaymentEvent` و stateهای received/authenticated/queued/processed/rejected را بسازید.
- [ ] 2.5 `LicenseStatus` و transitionهای not_required/pending/issuing/retrying/issued/failed_manual_action را بسازید.
- [ ] 2.6 DTOهای typed برای create request/response، partner status، notification و resultهای داخلی را بسازید.
- [ ] 2.7 exception/resultهای typed برای validation، authentication، transport، business، conflict، persistence و provider را تعریف کنید.
- [ ] 2.8 retry classifier خالص را برای خطاهای retryable و terminal پیاده و unit test کنید.
- [ ] 2.9 portهای `PartnerApiClient`, `PaymentAttemptRepository`, `PaymentEventRepository`, `ReplayGuard`, `OrderGateway`, `OrderLock`, `LicenseProvider`, `JobDispatcher` و `Clock` را تعریف کنید.
- [ ] 2.10 schema version option و runner migrationهای forward-only/idempotent را پیاده کنید.
- [ ] 2.11 migration جدول `rpb_payment_attempts` را با همه ستون‌ها، indexها و unique constraintهای معماری بسازید.
- [ ] 2.12 collation حساس به حروف را برای identifierهای خارجی payment/request/transaction بررسی و در migration تثبیت کنید.
- [ ] 2.13 migration جدول `rpb_payment_events` را بدون ستون raw payload و با unique event ID بسازید.
- [ ] 2.14 migration جدول `rpb_replay_nonces` را با nonce hash، key ID، expiry و unique ترکیبی بسازید.
- [ ] 2.15 integration test نصب اولیه، اجرای مجدد و ارتقای schema را اضافه کنید.
- [ ] 2.16 `DbPaymentAttemptRepository` را با prepared query و mapping typed پیاده کنید.
- [ ] 2.17 ایجاد/recovery attempt و attach اتمیک payment ID را با conflictهای مشخص پیاده کنید.
- [ ] 2.18 `claimPaidTransition()` را با conditional update و transaction ID یکتا پیاده کنید.
- [ ] 2.19 `DbPaymentEventRepository::acceptOnce()` را برای new/duplicate/conflicting-payload پیاده کنید.
- [ ] 2.20 `ReplayGuard::claim()` را با insert اتمیک، hash nonce و بدون check-then-insert پیاده کنید.
- [ ] 2.21 queryهای batch/limited برای pending attempt و nonceهای منقضی را پیاده کنید.
- [ ] 2.22 `WooOrderGateway` را فقط با `wc_get_order()`, object meta CRUD, `is_paid()`, `payment_complete()` و `save()` بسازید.
- [ ] 2.23 `DbOrderLock`/critical-section strategy مصوب معماری را بدون network call داخل lock پیاده کنید.
- [ ] 2.24 unit/integration test unique request/payment/event/transaction و nonce را اضافه کنید.
- [ ] 2.25 concurrency test برای event acceptance و paid claim هم‌زمان را اضافه کنید.
- [ ] 2.26 تست کنید deactivation و اجرای مجدد migration هیچ داده مالی را حذف یا duplicate نمی‌کند.
- [ ] 2.27 PHPCS، PHPStan و test suite فاز دو را سبز کنید.
- [ ] 2.28 Exit Gate فاز دو را ثبت کنید: event/payment تکراری در تست هم‌زمان فقط یک بار پذیرفته و migration قابل اجرای مجدد است.

## 3. Phase 3 — Partner API Client و Security

- [ ] 3.1 provider تنظیمات immutable برای environment، base URL، merchant ID، key ID، timeout و allowlist بسازید.
- [ ] 3.2 secret provider را با اولویت Secret Manager/constant/config خارج web root و بدون fallback دیتابیسی ناامن پیاده کنید.
- [ ] 3.3 canonical path validator را دقیقاً مطابق test vector Contract v1 پیاده و هر query string را در endpointهای ماشینی v1 رد کنید.
- [ ] 3.4 raw body hasher و canonical string builder را با پوشش empty body، UTF-8 و query ordering پیاده کنید.
- [ ] 3.5 HMAC-SHA256 request signer را با timestamp، nonce، key ID و idempotency key پیاده کنید.
- [ ] 3.6 response/notification verifier را با `hash_equals()` و انتخاب secret بر اساس key ID پیاده کنید.
- [ ] 3.7 timestamp policy پنج‌دقیقه‌ای و Clock تزریق‌پذیر UTC را پیاده و boundaryها را unit test کنید.
- [ ] 3.8 replay flow را طوری متصل کنید که nonce فقط پس از signature معتبر و پیش از enqueue به‌صورت اتمیک claim شود.
- [ ] 3.9 `WordPressPartnerApiClient` را فقط با WordPress HTTP API و URL ثابت محیط پیاده کنید.
- [ ] 3.10 connect timeout سه‌ثانیه‌ای و total timeout ده‌ثانیه‌ای یا مقادیر نهایی Contract را اعمال کنید.
- [ ] 3.11 create request mapper را با فیلدهای حداقلی، Money integer و Idempotency-Key یکسان با request ID بسازید.
- [ ] 3.12 create response mapper را با verify امضا، JSON/schema، payment ID، status، expiry و redirect URL پیاده کنید.
- [ ] 3.13 status request/response mapper را با exact schema و امضای response پیاده کنید.
- [ ] 3.14 status/error catalog خارجی را به enum/resultهای داخلی typed نگاشت کنید و unknown را reject کنید.
- [ ] 3.15 HTTPS enforcement، base host allowlist، redirect host allowlist و محافظت SSRF را پیاده کنید.
- [ ] 3.16 retry policy POST را فقط با همان idempotency key و بدون retry خطاهای terminal پیاده کنید.
- [ ] 3.17 redactor مرکزی را برای secret، signature، token، mobile، cookie و raw payload بسازید.
- [ ] 3.18 Woo logger adapter را با source/context ثابت و result code پایدار پیاده کنید.
- [ ] 3.19 mock partner server یا test transport قابل کنترل را برای contract tests آماده کنید.
- [ ] 3.20 fixtureهای مشترک create/status/error و تمام signature test vectorهای دو تیم را وارد test suite کنید.
- [ ] 3.21 contract test create موفق، duplicate idempotency، conflict payload، malformed JSON و schema ناقص را اضافه کنید.
- [ ] 3.22 contract test statusهای paid/pending/failed/canceled/expired/unknown را اضافه کنید.
- [ ] 3.23 contract test timeout، DNS، 502/503، 4xx business و response بدون امضای معتبر را اضافه کنید.
- [ ] 3.24 security test امضای غلط، body دست‌کاری‌شده، key ناشناخته، timestamp منقضی و nonce تکراری را اضافه کنید.
- [ ] 3.25 security test redirect غیر HTTPS، host غیرمجاز و URL کنترل‌شده توسط browser را اضافه کنید.
- [ ] 3.26 leakage test تمام logهای client را برای secret/signature/raw payload اسکن کنید.
- [ ] 3.27 PHPCS، PHPStan، unit و contract suite فاز سه را سبز کنید.
- [ ] 3.28 Exit Gate فاز سه را ثبت کنید: test vector دو تیم یکسان، create/status sandbox پاس و SSRF/redaction اثبات شده است.

## 4. Phase 4 — WooCommerce Initiation و Redirect

- [ ] 4.1 WooCommerce Settings API را برای enabled، title، description، environment، base URL، merchant ID، key ID، timeout و logging level بسازید.
- [ ] 4.2 sanitize/validation تنظیمات و capability `manage_woocommerce` را تست کنید و از اضافه‌شدن fieldهای PSP/حساب/مالیات جلوگیری کنید.
- [ ] 4.3 availability policy gateway را بر اساس dependency، credential presence، HTTPS و currency پیاده کنید.
- [ ] 4.4 `PaymentGateway` را با ID ثابت `rahbar_payment_bridge` و متن‌های i18n ثبت کنید.
- [ ] 4.5 `process_payment()` نازک را فقط برای بارگذاری order، ساخت command، اجرای use case و نگاشت result به Woo بسازید.
- [ ] 4.6 `InitiatePayment` را برای validation snapshot سفارش و استخراج Money از Woo order پیاده کنید.
- [ ] 4.7 تولید UUID امن request ID و ایجاد attempt پیش از network call را پیاده کنید.
- [ ] 4.8 policy بازیابی همان attempt در timeout نامطمئن را پیاده کنید.
- [ ] 4.9 policy ساخت attempt جدید فقط پس از failed/canceled/expired قطعی را پیاده کنید.
- [ ] 4.10 create API call را خارج lock/transaction و با همان idempotency key اجرا کنید.
- [ ] 4.11 اتصال اتمیک payment ID و redirect امن به attempt و transition به redirect_ready را پیاده کنید.
- [ ] 4.12 نتیجه success/redirect استاندارد WooCommerce و پیام عمومی شکست با `wc_add_notice()` را پیاده کنید.
- [ ] 4.13 مسیر retry امن از checkout/My Account را بدون ساخت payment حدسی اضافه کنید.
- [ ] 4.14 double-submit protection را برای دو `process_payment()` هم‌زمان پیاده کنید.
- [ ] 4.15 unit test عدم استفاده از مبلغ browser و جلوگیری از float را اضافه کنید.
- [ ] 4.16 integration test نمایش/عدم نمایش gateway برای تنظیمات و dependencyهای مختلف را اضافه کنید.
- [ ] 4.17 integration test ایجاد attempt دقیقاً یک‌باره، timeout recovery و attempt جدید بعد از terminal failure را اضافه کنید.
- [ ] 4.18 E2E checkout کلاسیک تا redirect sandbox را با پاسخ معتبر اجرا کنید.
- [ ] 4.19 E2E redirect host نامعتبر، create error، timeout و double-click را اجرا کنید.
- [ ] 4.20 اسکن کد/تنظیمات/UI را برای نبود نام یا منطق هر PSP، بانک و حساب انجام دهید.
- [ ] 4.21 PHPCS، PHPStan و suite فاز چهار را سبز کنید.
- [ ] 4.22 Exit Gate فاز چهار را ثبت کنید: order pending، attempt یک‌باره، double-click امن و هیچ منطق PSP در افزونه نیست.

## 5. Phase 5 — Notification، Verify و Order Completion

- [ ] 5.1 REST route نسخه‌دار `rpb/v1/payment-notifications` را فقط برای POST ثبت کنید.
- [ ] 5.2 محدودیت Content-Type، body size، method و `Cache-Control: no-store` را اعمال کنید.
- [ ] 5.3 permission callback واقعی را برای signature، key ID، timestamp و nonce پیاده کنید؛ `__return_true` ممنوع است.
- [ ] 5.4 schema کامل notification را با type، length، format و allowlist status پیاده کنید.
- [ ] 5.5 rate control دفاعی endpoint را بدون جایگزین‌کردن authentication پیاده کنید.
- [ ] 5.6 `AcceptNotification` را برای payload hash، accept-once و conflict detection پیاده کنید.
- [ ] 5.7 event جدید معتبر را اتمیک ذخیره و `rpb_verify_payment` را deduplicated enqueue کنید.
- [ ] 5.8 پاسخ idempotent 2xx برای event تکراری با hash یکسان و پاسخ امن conflict برای hash متفاوت را پیاده کنید.
- [ ] 5.9 تضمین کنید controller هیچ status call، `payment_complete()` یا SpotPlayer call انجام نمی‌دهد.
- [ ] 5.10 `BrowserReturnController` را روی wc-api route ثبت و تمام statusهای browser را غیرقابل اعتماد تلقی کنید.
- [ ] 5.11 correlation امن attempt/order و کنترل order key/مالکیت را برای return و guest policy پیاده کنید.
- [ ] 5.12 return pending را فقط به enqueue verify و نمایش «در حال بررسی» محدود کنید.
- [ ] 5.13 redirect نهایی به order received/status را بدون افشای شناسه یا اطلاعات سفارش دیگر پیاده کنید.
- [ ] 5.14 handler `rpb_verify_payment` را با آرگومان غیرحساس و خطای typed ثبت کنید.
- [ ] 5.15 `VerifyPayment` را برای دریافت status authoritative از Partner API پیاده کنید.
- [ ] 5.16 exact match payment ID، request ID، merchant order ID، amount و currency را پیش از paid claim اعمال کنید.
- [ ] 5.17 الزام status=paid و transaction ID غیرخالی/یکتا را پیاده کنید.
- [ ] 5.18 رفتار pending/failed/canceled/expired و unknown را بدون `payment_complete()` پیاده کنید.
- [ ] 5.19 mismatch مالی/شناسه را non-retryable خودکار، alertable و بدون تغییر order ثبت کنید.
- [ ] 5.20 `CompletePaidOrder` را با lock کوتاه، reload attempt/order و `WC_Order::is_paid()` پیاده کنید.
- [ ] 5.21 paid claim اتمیک را پیش از اثر مالی اجرا و مسیر already-claimed را no-op موفق کنید.
- [ ] 5.22 `payment_complete($transactionId)` را فقط در همین use case و دقیقاً یک‌باره فراخوانی کنید.
- [ ] 5.23 metaهای مجاز `_rpb_*` و private order note غیرحساس را فقط با Woo CRUD ذخیره کنید.
- [ ] 5.24 enqueue دقیقاً یک‌باره job لایسنس را پس از completion موفق اضافه کنید.
- [ ] 5.25 repair سناریوی crash بین claim و Woo completion را با مقایسه attempt و `is_paid()` پیاده کنید.
- [ ] 5.26 verify backoff محدود و توقف terminal را مطابق Contract نهایی پیاده کنید.
- [ ] 5.27 scheduler دوره‌ای `rpb_reconcile_pending_payments` را با batch، pagination و time budget بسازید.
- [ ] 5.28 reconciliation را فقط به همان `VerifyPayment` متصل کنید و مسیر دوم business logic نسازید.
- [ ] 5.29 integration test method/content-type/body/schema نامعتبر را اضافه کنید.
- [ ] 5.30 security test signature جعلی، body دست‌کاری‌شده، timestamp منقضی، nonce replay و event collision را اضافه کنید.
- [ ] 5.31 concurrency test چند notification و reconciliation هم‌زمان را با assertion یک `payment_complete()` اجرا کنید.
- [ ] 5.32 integration test amount/currency/order/payment mismatch و transaction duplicate را اجرا کنید.
- [ ] 5.33 E2E return جعلی success، return قبل/بعد notification و user-no-return را اجرا کنید.
- [ ] 5.34 E2E notification گم‌شده و بازیابی توسط reconciliation را اجرا کنید.
- [ ] 5.35 E2E paid سپس event دیرهنگام failed/canceled را اجرا و terminal بودن paid را تأیید کنید.
- [ ] 5.36 PHPCS، PHPStan، unit، integration، contract و E2E فاز پنج را سبز کنید.
- [ ] 5.37 Exit Gate فاز پنج را ثبت کنید: return جعلی بی‌اثر، duplicate فقط یک completion، mismatch غیرقابل paid و no-return قابل بازیابی است.

## 6. Phase 6 — SpotPlayer License Integration

- [ ] 6.1 seam واقعی SpotPlayer 17.0.1 را فقط از adapter بررسی و contract fixture آن را تثبیت کنید.
- [ ] 6.2 mapping محصول/variation به course را طبق تصمیم Phase 0 با validation و خطای typed پیاده کنید.
- [ ] 6.3 resolver هویت لایسنس را برای کاربر ثبت‌نامی و guest طبق سیاست مصوب پیاده کنید.
- [ ] 6.4 entitlement key پایدار برای هر order item/course/recipient تعریف و uniqueness منطقی آن را تست کنید.
- [ ] 6.5 `SpotPlayerLicenseProvider` را بدون نشت function/class داخلی SpotPlayer به Application بسازید.
- [ ] 6.6 availability check و resultهای issued/already-issued/provider-unavailable/validation-failed/transient را پیاده کنید.
- [ ] 6.7 `IssueOrderLicense` را با guard قطعی paid order و بررسی fulfillment قبلی پیاده کنید.
- [ ] 6.8 سفارش بدون محصول دوره‌ای را `not_required` کنید و از call خارجی جلوگیری نمایید.
- [ ] 6.9 stateهای pending/issuing/retrying/issued/failed_manual_action را با `_rpb_license_state` و storage موجود SpotPlayer هماهنگ کنید.
- [ ] 6.10 handler `rpb_issue_order_license` را با claim idempotent و بدون lock مالی طولانی پیاده کنید.
- [ ] 6.11 retryهای محدود 1m/5m/30m/2h و توقف در failed_manual_action را پیاده کنید.
- [ ] 6.12 موفقیت retry را terminal کنید و actionهای بعدی را لغو یا no-op نمایید.
- [ ] 6.13 order note و log امن صدور/شکست را بدون raw response یا token پیاده کنید.
- [ ] 6.14 نمایش وضعیت و اطلاعات امن دسترسی را فقط برای مالک سفارش/مدیر مجاز پیاده کنید.
- [ ] 6.15 unit test guard پرداخت، not_required، identity و retry classification را اضافه کنید.
- [ ] 6.16 integration test adapter با SpotPlayer فعال، غیرفعال و seam تغییرکرده را اضافه کنید.
- [ ] 6.17 concurrency/retry test را با assertion حداکثر یک لایسنس برای entitlement اجرا کنید.
- [ ] 6.18 E2E paid order با صدور موفق، provider unavailable و manual recovery را اجرا کنید.
- [ ] 6.19 تست کنید تمام خطاهای SpotPlayer سفارش را paid نگه می‌دارند و هیچ rollback مالی رخ نمی‌دهد.
- [ ] 6.20 leakage test order note/log/UI را برای token و raw SpotPlayer response اجرا کنید.
- [ ] 6.21 PHPCS، PHPStan و suite فاز شش را سبز کنید.
- [ ] 6.22 Exit Gate فاز شش را ثبت کنید: حداکثر یک لایسنس، خطای provider بدون rollback و retry/manual recovery موفق است.

## 7. Phase 7 — Checkout Blocks، Admin و Operations

- [ ] 7.1 build tooling حداقلی assets Blocks را با dependencyهای version-pinned و artifact قابل انتشار اضافه کنید.
- [ ] 7.2 `BlocksPaymentMethod` server-side registration را با ID و availability مشترک gateway پیاده کنید.
- [ ] 7.3 client registration Checkout Blocks را فقط برای label/description/UI بسازید و هیچ business logic مالی در JS قرار ندهید.
- [ ] 7.4 parity test initiation/error/redirect را بین checkout کلاسیک و Blocks اجرا کنید.
- [ ] 7.5 declaration HPOS را پس از پاس test matrix روشن/خاموش فعال کنید.
- [ ] 7.6 health controller/view را برای dependency، config، credential presence، HTTPS، clock و partner contract بسازید.
- [ ] 7.7 دکمه test connection غیرمالی را با capability، nonce و نتیجه typed پیاده کنید.
- [ ] 7.8 فهرست صفحه‌بندی‌شده pending قدیمی، verify failure، mismatch و license failure را بسازید.
- [ ] 7.9 اقدام manual reconcile را فقط با capability+nonce+rate control و enqueue idempotent پیاده کنید.
- [ ] 7.10 اقدام manual license retry را فقط از همان use case پس‌زمینه و بدون صدور sync پیاده کنید.
- [ ] 7.11 اطمینان دهید هیچ UI یا CLI برای force-paid/bypass verification وجود ندارد.
- [ ] 7.12 cleanup دوره‌ای nonceهای منقضی را batch/limited و بدون لمس attempts/events پیاده کنید.
- [ ] 7.13 metric/log eventهای create، verify، auth failure، pending age، mismatch، duplicate و license state را کامل کنید.
- [ ] 7.14 آستانه‌های alert و retention را با داده benchmark/SLA Phase 0 تنظیم و در config عملیاتی ثبت کنید.
- [ ] 7.15 batch size و time budget reconciliation را در staging benchmark و مقدار امن را تثبیت کنید.
- [ ] 7.16 runbook outage سامانه، auth failure، mismatch، duplicate transaction، backlog، key rotation و paid-without-license را بنویسید.
- [ ] 7.17 capability/nonce/sanitize/escape tests تمام admin actionها و viewها را اضافه کنید.
- [ ] 7.18 pagination/limit tests را با تعداد زیاد attempt/event اجرا کنید.
- [ ] 7.19 i18n text domain و ترجمه فارسی متن‌های checkout/admin/error را کامل کنید.
- [ ] 7.20 keyboard access، labelها، focus و accessibility فرم‌های admin/checkout افزونه را بررسی کنید.
- [ ] 7.21 log leakage scan کامل روی happy/failure/admin paths را پاس کنید.
- [ ] 7.22 checkout واقعی staging را در حالت موجود سایت و هر دو حالت HPOS تست کنید.
- [ ] 7.23 PHPCS، PHPStan، asset build و همه تست‌های فاز هفت را سبز کنید.
- [ ] 7.24 Exit Gate فاز هفت را ثبت کنید: checkout واقعی پاس، pending/license failure قابل بازیابی و log leakage صفر است.

## 8. Phase 8 — Hardening، Release و پایان پروژه

- [ ] 8.1 matrix نهایی نسخه‌های PHP، WordPress، WooCommerce، SpotPlayer، HPOS on/off و Classic/Blocks را ثبت کنید.
- [ ] 8.2 تمام Composer quality commandها و CI کامل را بدون baseline/warning جدید پاس کنید.
- [ ] 8.3 E2E success از checkout تا redirect، notification، status verify، payment completion و license delivery را اجرا کنید.
- [ ] 8.4 E2E failed/canceled/expired و retry پرداخت از My Account را اجرا کنید.
- [ ] 8.5 E2E return قبل/بعد notification، عدم return و notification گم‌شده را اجرا کنید.
- [ ] 8.6 load/concurrency test burst notification، duplicate delivery و هم‌زمانی reconciliation را اجرا کنید.
- [ ] 8.7 crash-injection بین event accept، verify، paid claim، payment_complete و license enqueue را اجرا و recovery را اثبات کنید.
- [ ] 8.8 security review auth، authorization، CSRF، XSS، SQL injection، SSRF، replay، timing و data exposure را تکمیل کنید.
- [ ] 8.9 تست body بزرگ، malformed JSON، unknown status/error و event ID collision را نهایی کنید.
- [ ] 8.10 repository/artifact/log/database scan را برای secret، signature، token، PAN و payload خام پاس کنید.
- [ ] 8.11 performance test queryهای admin/reconciliation و index usage را با dataset نزدیک production اجرا کنید.
- [ ] 8.12 WP_DEBUG و Woo logs را در کل E2E برای warning/deprecation/fatal جدید پاک کنید.
- [ ] 8.13 README نصب، تنظیم secret، sandbox/production، checkout behavior و troubleshooting را تکمیل کنید.
- [ ] 8.14 runbook پشتیبانی، escalation matrix، key rotation، backup و incident recovery را نهایی کنید.
- [ ] 8.15 `CHANGELOG.md`، نسخه plugin، compatibility metadata و release notes را آماده کنید.
- [ ] 8.16 build script بسته release را بسازید تا dev dependency، test asset و فایل حساس را حذف کند.
- [ ] 8.17 محتوای ZIP را با allowlist فایل‌های runtime بازبینی و hash artifact را ثبت کنید.
- [ ] 8.18 نصب پاک artifact روی staging و activation/migration/deactivation/reactivation را تست کنید.
- [ ] 8.19 ارتقا از نسخه/مرحله قبلی و اجرای مجدد migration را روی کپی backupشده staging تمرین کنید.
- [ ] 8.20 rollback کد را با حفظ attempts/events/order state و بدون معکوس‌کردن paid order تمرین کنید.
- [ ] 8.21 production secret و key ID را خارج دیتابیس provision و health check غیرمالی را پاس کنید.
- [ ] 8.22 UAT مشترک دو تیم را با sandbox fixtureها و یک سفارش کنترل‌شده end-to-end sign-off کنید.
- [ ] 8.23 checklist go/no-go شامل Contract، backup، rollback، monitoring، owner و channel incident را امضا کنید.
- [ ] 8.24 rollout داخلی/محدود را با payment method قابل disable اجرا کنید.
- [ ] 8.25 metrics create failure، notification auth، pending age، mismatch، backlog و paid-without-license را در rollout بررسی کنید.
- [ ] 8.26 در صورت عبور هر شاخص از آستانه، gateway را disable و rollback/runbook مصوب را بدون حذف داده اجرا کنید.
- [ ] 8.27 پس از سلامت rollout محدود، rollout عمومی را انجام دهید.
- [ ] 8.28 پایش نزدیک 72 ساعته را کامل و تمام incidentها/adjustmentها را مستند کنید.
- [ ] 8.29 معیارهای پذیرش PRD و تمام Scenarioهای شش spec این Change را trace و sign-off کنید.
- [ ] 8.30 `ARCHITECTURE.md` roadmap را فقط پس از پاس Gateها به‌روزرسانی و هر تصمیم تغییریافته را با ADR ثبت کنید.
- [ ] 8.31 Exit Gate نهایی را ثبت کنید: هیچ blocker مالی/امنیتی باز نیست، rollback آزموده و همه معیارهای پذیرش پاس شده‌اند.
- [ ] 8.32 پس از اتمام واقعی تمام تسک‌ها، Change را با OpenSpec validate، specs را sync/archive و نسخه release را tag کنید.
