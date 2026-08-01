## Purpose

این قابلیت چرخه عمر قابل‌اعتماد پرداخت را از دریافت اعلان تا استعلام قطعی، تکمیل یک‌باره سفارش و بازیابی وضعیت‌های مبهم تعریف می‌کند.

## ADDED Requirements

### Requirement: state machine پرداخت محدود و قابل audit است
attempt MUST فقط transitionهای تعریف‌شده `created`، `redirect_ready`، `pending`، `paid`، `failed`، `canceled`، `expired` و `create_failed` را بپذیرد. paid MUST terminal باشد و status ناشناخته MUST رد شود، نه اینکه به یک status داخلی دلخواه map گردد.

#### Scenario: transition مجاز
- **WHEN** نتیجه معتبر status API یک attempt در pending را paid اعلام می‌کند
- **THEN** attempt فقط از مسیر claim اتمیک به paid منتقل می‌شود

#### Scenario: downgrade پرداخت قطعی
- **WHEN** بعد از paid یک event دیرهنگام failed یا canceled دریافت می‌شود
- **THEN** attempt و سفارش paid باقی می‌مانند و event متناقض برای audit ثبت می‌شود

### Requirement: notification سریع، معتبر و idempotent پذیرفته می‌شود
endpoint notification MUST فقط POST JSON با اندازه و schema محدود را بپذیرد. signature، timestamp، nonce و event identity MUST پیش از queue بررسی شوند. endpoint MUST event را اتمیک ثبت، verify job را حداکثر یک بار enqueue و بدون انجام network call طولانی یا تکمیل سفارش پاسخ دهد.

#### Scenario: event جدید معتبر
- **WHEN** notification معتبر با event ID جدید دریافت می‌شود
- **THEN** event ثبت، verify job schedule و پاسخ 2xx سریع برگردانده می‌شود

#### Scenario: تحویل دوباره همان event
- **WHEN** همان event ID با همان payload hash دوباره دریافت می‌شود
- **THEN** پاسخ idempotent 2xx برمی‌گردد و job یا اثر مالی تکرار نمی‌شود

#### Scenario: event ID یکسان با payload متفاوت
- **WHEN** event ID موجود با payload hash متفاوت دریافت می‌شود
- **THEN** درخواست به‌عنوان conflict امنیتی رد و سفارش بدون تغییر باقی می‌ماند

### Requirement: هر نتیجه مالی با status API راستی‌آزمایی می‌شود
notification به‌تنهایی MUST مجوز paid کردن نباشد. worker MUST وضعیت authoritative را از سامانه واسط بگیرد و payment ID، request ID، merchant order ID، amount، currency، status و transaction ID را با attempt و سفارش تطبیق دهد.

#### Scenario: تمام فیلدها منطبق و status قطعی paid است
- **WHEN** پاسخ معتبر status تمام identifierها و Money را منطبق و نتیجه را paid اعلام می‌کند
- **THEN** use case اجازه تلاش برای claim paid transition را می‌دهد

#### Scenario: عدم تطابق مبلغ یا currency
- **WHEN** amount یا currency استعلام با snapshot ثبت‌شده attempt تفاوت دارد
- **THEN** سفارش paid نمی‌شود، رخداد بحرانی ثبت و پردازش خودکار متوقف می‌گردد

#### Scenario: عدم تطابق شناسه
- **WHEN** payment ID یا merchant order ID به attempt دیگری اشاره می‌کند
- **THEN** نتیجه رد، سفارش‌ها بدون تغییر و alert امنیتی ایجاد می‌شود

### Requirement: تکمیل پرداخت دقیقاً یک اثر منطقی دارد
transition به paid MUST با unique constraint و conditional atomic claim محافظت شود. فقط worker برنده MUST `WC_Order::payment_complete(transaction_id)` را از مسیر WooCommerce اجرا کند، meta مجاز را با CRUD ذخیره و صدور لایسنس را schedule نماید.

#### Scenario: دو worker هم‌زمان
- **WHEN** notification و reconciliation هم‌زمان همان پرداخت موفق را verify می‌کنند
- **THEN** فقط یک worker claim را می‌برد و `payment_complete()` و enqueue لایسنس هر کدام یک اثر منطقی دارند

#### Scenario: سفارش از قبل paid است
- **WHEN** worker پس از crash/retry سفارشی را می‌بیند که WooCommerce آن را paid می‌داند
- **THEN** وضعیت integration را بدون اجرای دوباره اثر مالی repair می‌کند و صدور لایسنس را idempotent تضمین می‌نماید

#### Scenario: transaction ID تکراری برای سفارش دیگر
- **WHEN** transaction ID قطعی قبلاً به payment دیگری متصل شده است
- **THEN** تکمیل سفارش جدید رد و رخداد مالی بحرانی ثبت می‌شود

### Requirement: status غیرموفق سفارش را paid نمی‌کند
نتایج pending، failed، canceled و expired MUST بدون فراخوانی payment_complete ثبت شوند. pending و خطاهای transient MUST طبق سیاست محدود retry شوند؛ نتیجه business نهایی MUST retry بی‌نهایت نداشته باشد.

#### Scenario: canceled قطعی
- **WHEN** status API نتیجه canceled معتبر برمی‌گرداند
- **THEN** attempt canceled ثبت می‌شود و سفارش و لایسنس paid/issued نمی‌شوند

#### Scenario: خطای transient استعلام
- **WHEN** status API موقتاً در دسترس نیست
- **THEN** worker retry محدود با backoff schedule می‌کند و وضعیت مالی سفارش را حدس نمی‌زند

### Requirement: reconciliation وضعیت‌های جاافتاده را بازیابی می‌کند
یک job دوره‌ای MUST attemptهای pending/مبهم قدیمی را به‌صورت batch، paginated و دارای سقف زمان بررسی کند و برای هر مورد همان VerifyPayment واحد را اجرا نماید. هیچ query بدون limit و هیچ مسیر دوم برای منطق verify مجاز نیست.

#### Scenario: notification نرسیده است
- **WHEN** پرداخت در سامانه واسط paid است ولی notification به فروشگاه نرسیده و attempt از سن مجاز pending عبور کرده است
- **THEN** reconciliation آن را پیدا، استعلام و از همان مسیر idempotent تکمیل می‌کند

#### Scenario: سقف اجرای batch
- **WHEN** pendingهای بیشتری از limit هر run وجود دارد
- **THEN** job فقط batch مجاز را پردازش و ادامه را بدون request طولانی برای اجرای بعد schedule می‌کند

### Requirement: تاریخچه مالی حذف یا پنهان نمی‌شود
attemptها و eventها MUST نتیجه، reason code، زمان‌ها و correlation identifierهای لازم را بدون payload خام نگه دارند. deactivation MUST این داده‌ها را حذف نکند و خطای پردازش MUST قابل مشاهده و بازیابی باشد.

#### Scenario: شکست پردازش event
- **WHEN** worker پس از پذیرش event با خطای persistence یا partner transport مواجه می‌شود
- **THEN** event و attempt با وضعیت قابل پیگیری باقی می‌مانند و retry/اقدام بعدی مشخص است

