## Purpose

این قابلیت تضمین می‌کند افزونه در lifecycle وردپرس و ووکامرس، HPOS و هر دو checkout کلاسیک و Blocks رفتاری پایدار و قابل انتشار داشته باشد.

## ADDED Requirements

### Requirement: افزونه dependencyها و نسخه‌ها را پیش از اجرا بررسی می‌کند
افزونه MUST حداقل PHP 8.1 و نسخه‌های پشتیبانی‌شده WordPress/WooCommerce را بررسی کند. نبود WooCommerce MUST از bootstrap منطق پرداخت جلوگیری کند و یک پیام مدیریتی قابل اقدام بدون fatal error ایجاد نماید.

#### Scenario: WooCommerce غیرفعال است
- **WHEN** افزونه فعال می‌شود ولی WooCommerce در دسترس نیست
- **THEN** سایت و admin بدون fatal error بالا می‌آیند و payment method ثبت نمی‌شود

#### Scenario: PHP ناسازگار است
- **WHEN** runtime پایین‌تر از baseline مصوب است
- **THEN** activation/boot به‌شکل امن متوقف و دلیل سازگاری به مدیر اعلام می‌شود

### Requirement: lifecycle و migration قابل تکرار است
activation MUST schema موردنیاز و jobهای دوره‌ای را به‌صورت versioned و idempotent آماده کند. migrationها MUST forward-only و قابل اجرای مجدد باشند؛ deactivation MUST scheduleهای افزونه را متوقف کند اما داده مالی را حذف نکند.

#### Scenario: activation دوباره
- **WHEN** افزونه با همان schema version چند بار activate یا boot می‌شود
- **THEN** جدول یا schedule تکراری و خطای مخرب ایجاد نمی‌شود

#### Scenario: ارتقای schema
- **WHEN** نسخه کد جدید schema version بالاتری نیاز دارد
- **THEN** migrationهای باقی‌مانده به ترتیب ثبت‌شده اجرا و نتیجه قابل audit می‌شود

### Requirement: دسترسی سفارش با HPOS سازگار است
تمام خواندن و نوشتن سفارش MUST از WooCommerce CRUD انجام شود و هیچ direct SQL یا post meta API برای داده سفارش استفاده نشود. افزونه MUST پس از پاس تست‌ها سازگاری `custom_order_tables` را اعلام کند.

#### Scenario: HPOS روشن
- **WHEN** checkout و verify روی سایتی با HPOS فعال اجرا می‌شوند
- **THEN** initiation، meta مجاز و payment completion با همان رفتار مورد انتظار کار می‌کنند

#### Scenario: HPOS خاموش
- **WHEN** همان سناریو روی storage قدیمی سفارش اجرا می‌شود
- **THEN** رفتار بیرونی و نتیجه سفارش با حالت HPOS برابر است

### Requirement: Checkout کلاسیک و Blocks رفتار پرداخت یکسان دارند
هر دو checkout MUST روش پرداخت یکسان و همان Application use case را اجرا کنند. JavaScript Blocks MUST فقط registration و UI را انجام دهد و MUST مبلغ، امضا، verify یا انتخاب routing مالی را پیاده‌سازی نکند.

#### Scenario: checkout کلاسیک
- **WHEN** مشتری روش را در checkout کلاسیک انتخاب می‌کند
- **THEN** همان initiation و redirect امن تعریف‌شده اجرا می‌شود

#### Scenario: Checkout Block
- **WHEN** مشتری روش را در Checkout Block انتخاب می‌کند
- **THEN** همان نتیجه و کنترل‌های server-side بدون business logic مالی در JavaScript اعمال می‌شود

### Requirement: Action Scheduler تنها مسیر کارهای کند است
verify، reconciliation و صدور لایسنس MUST با Action Scheduler و group ثابت افزونه اجرا شوند. handlerها MUST idempotent، دارای آرگومان حداقلی غیرحساس، retry محدود و خطای قابل مشاهده باشند.

#### Scenario: تحویل مجدد action
- **WHEN** Action Scheduler یک action را به علت retry دوباره اجرا می‌کند
- **THEN** handler نتیجه قبلی را تشخیص می‌دهد و اثر تکراری ایجاد نمی‌کند

#### Scenario: Action Scheduler در دسترس نیست
- **WHEN** dependency لازم برای queue آماده نیست
- **THEN** مسیر حساس payment method unavailable یا پردازش قابل بازیابی می‌شود و عملیات کند داخل callback هم‌زمان اجرا نمی‌گردد

### Requirement: افزونه هیچ فایل vendor یا سیستم دیگر را تغییر نمی‌دهد
تمام کد، asset، migration و تست این قابلیت MUST در پوشه `rahbar-payment-bridge` باقی بماند. افزونه MUST برای integration هیچ فایل WordPress Core، WooCommerce، SpotPlayer، theme یا plugin ثالث را patch نکند.

#### Scenario: نصب نسخه جدید dependency
- **WHEN** WooCommerce یا SpotPlayer ارتقا می‌یابد
- **THEN** سازگاری از طریق adapter و contract test افزونه بررسی می‌شود و فایل dependency ویرایش نمی‌گردد

### Requirement: تجربه مدیریتی و مشتری قابل ترجمه و امن است
تمام متن‌های UI MUST از text domain افزونه استفاده کنند، ورودی‌ها MUST validate/sanitize و خروجی‌ها MUST متناسب با context escape شوند. خطای عمومی MUST فاقد stack trace و جزئیات امنیتی باشد.

#### Scenario: نمایش خطا در checkout
- **WHEN** initiation با خطای داخلی شکست می‌خورد
- **THEN** مشتری پیام قابل فهم و ترجمه‌پذیر می‌بیند و جزئیات فنی فقط در log امن ثبت می‌شود

### Requirement: بسته انتشار مستقل و قابل بازگشت است
artifact انتشار MUST فقط فایل‌های runtime لازم، dependencyهای production و مستندات الزامی را شامل شود و MUST فایل secret، test fixture حساس یا ابزار توسعه غیرلازم نداشته باشد. نسخه قبلی MUST بدون حذف داده مالی قابل بازگردانی باشد.

#### Scenario: نصب artifact در staging پاک
- **WHEN** بسته release روی staging سازگار نصب می‌شود
- **THEN** activation، migration، checkout و health checks بدون اتکا به فایل workspace توسعه کار می‌کنند

#### Scenario: rollback کد
- **WHEN** rollout متوقف و نسخه قبلی بازگردانده می‌شود
- **THEN** داده مالی حفظ و سفارش‌های قبلاً paid معکوس نمی‌شوند

