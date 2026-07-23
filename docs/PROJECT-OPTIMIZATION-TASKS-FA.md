# برنامه اجرایی تسک‌های بهینه‌سازی پروژه رهبر حساب

مبنای این سند: `docs/PROJECT-OPTIMIZATION-AUDIT-FA.md`  
تاریخ تدوین: ۱۴۰۵/۰۴/۳۱ (2026-07-22)

این سند بخش «کارهایی که باید انجام شود» را به تسک‌های اجرایی، زیرتسک‌ها و مراحل قدم‌به‌قدم تبدیل می‌کند. ترتیب اجرا مهم است؛ انجام هم‌زمان تغییرات امنیتی، دیتابیس، کش، PHP و فرانت‌اند ریسک اختلال ورود، پرداخت، سفارش و CRM را بالا می‌برد.

## اصول اجرای کل پروژه

1. هر تغییر ابتدا روی staging یا محیط جدا تست شود.
2. قبل از پاک‌سازی، حذف، truncate یا migration، بکاپ قابل restore گرفته و تست شود.
3. برای هر تسک، وضعیت قبل و بعد ثبت شود: لاگ، اسکرین‌شات، خروجی SQL، metric یا نتیجه تست.
4. هیچ فایل حساس، dump، لاگ یا بکاپ نباید داخل document root باقی بماند.
5. cart، checkout، My Account، callback پرداخت، OTP و endpointهای پویا نباید full-page cache شوند.
6. پاک‌سازی دیتابیس فقط با export، dry-run و شناخت مالک داده انجام شود.
7. موفقیت performance فقط با Lighthouse desktop سنجیده نشود؛ baseline واقعی لازم است.

## فاز 0 — مهار ریسک فوری، 1 تا 2 روز

هدف: جلوگیری از افشای فایل حساس، کنترل رشد لاگ و ایمن‌سازی حداقلی قبل از هر بهینه‌سازی.

### تسک 0.1 — snapshot و تست اولیه restore

زیرتسک‌ها:

- گرفتن snapshot کامل فایل‌ها و دیتابیس.
- محاسبه checksum برای فایل‌های بکاپ.
- تست restore روی مسیر یا دیتابیس جدا.
- ثبت نتیجه restore و زمان بازیابی.

مراحل اجرا:

1. یک مقصد امن خارج از document root تعیین کنید.
2. از دیتابیس و فایل‌های اصلی بکاپ بگیرید.
3. برای بکاپ‌ها hash/checksum ثبت کنید.
4. بکاپ دیتابیس را روی دیتابیس تست restore کنید.
5. چند صفحه کلیدی، ورود، سبد و checkout تست smoke شوند.
6. فقط بعد از موفقیت restore، اجازه پاک‌سازی فایل‌های عمومی داده شود.

معیار پذیرش:

- بکاپ کامل موجود است.
- حداقل یک restore واقعی با موفقیت انجام شده است.
- مسیر بازیابی و زمان تقریبی RTO ثبت شده است.

### تسک 0.2 — قرنطینه فایل‌های SQL/ZIP/LOG/backup/config

زیرتسک‌ها:

- شناسایی فایل‌های `.sql`, `.zip`, `.log`, `.bak`, `.old`, `.txt`, `.ini`, `.env`, `wp-config-bak*.php`.
- بررسی دسترسی HTTP به فایل‌ها.
- انتقال فایل‌های حساس و حجیم به storage خصوصی.
- حذف کپی عمومی فقط بعد از restore test.

مراحل اجرا:

1. فهرست فایل‌های حساس داخل ریشه سایت، `wp-content`، plugins و themes را استخراج کنید.
2. برای هر فایل مشخص کنید: نوع داده، اندازه، مالک، نیاز نگهداری، مقصد انتقال.
3. فایل‌های حساس را به مسیر خارج از web root منتقل کنید.
4. برای فایل‌هایی که باید نگهداری شوند، encryption، retention و دسترسی حداقلی تعریف کنید.
5. rule دفاعی Apache/LiteSpeed/Nginx برای deny فایل‌های حساس اضافه کنید.
6. با مرورگر یا curl تست کنید فایل‌ها 403 یا 404 می‌دهند.
7. پس از تأیید backup و restore، کپی عمومی را حذف کنید.

معیار پذیرش:

- هیچ SQL، log، backup، config backup یا آرشیو حساس از HTTP قابل دانلود نیست.
- فایل‌های حجیم عمومی از document root خارج شده‌اند.
- تست 403/404 مستند شده است.

### تسک 0.3 — rotate کردن secretهای احتمالا افشاشده

زیرتسک‌ها:

- شناسایی secretهای موجود در dump، backup، config و log.
- rotate کردن DB password، salts، API keyها و tokenها.
- به‌روزرسانی تنظیمات production و staging.
- تست اتصال سرویس‌ها بعد از rotate.

مراحل اجرا:

1. بررسی کنید آیا dump یا `wp-config` backup قبلا public بوده است یا نه.
2. اگر احتمال public بودن وجود دارد، همه secretهای مرتبط را compromised فرض کنید.
3. DB password و WordPress salts را rotate کنید.
4. کلیدهای SMS، CRM، payment، webhook و bot را rotate کنید.
5. secretها را از source خارج و در environment/secret manager قرار دهید.
6. ورود، پرداخت، SMS، CRM و bot را smoke test کنید.

معیار پذیرش:

- هیچ secret قدیمی در config فعال استفاده نمی‌شود.
- سرویس‌های حیاتی بعد از rotate کار می‌کنند.
- secret جدید در log یا repository ذخیره نشده است.

### تسک 0.4 — مهار لاگ و توقف payload logging

زیرتسک‌ها:

- کنترل `php-errors.log`, `error_log`, `log.txt`.
- فعال‌سازی log rotation.
- اصلاح `rubika-bot.php` برای حذف payload خام.
- انتقال لاگ production به خارج از web root یا syslog.

مراحل اجرا:

1. اندازه و نرخ رشد لاگ‌ها را ثبت کنید.
2. نمایش خطا در production را خاموش کنید: `WP_DEBUG=false`, `WP_DEBUG_DISPLAY=false`, `display_errors=Off`.
3. مسیر ذخیره لاگ را خارج از web root تنظیم کنید.
4. rotation روزانه با نگهداری 7 تا 14 روز و سقف 50 تا 100MB تعریف کنید.
5. در `rubika-bot.php` به‌جای ذخیره payload کامل، فقط request id، status، duration و error code ذخیره شود.
6. موبایل، token، متن پیام و payload کامل از لاگ حذف یا mask شود.
7. پس از چند ساعت مشاهده، لاگ‌های قدیمی archive یا truncate کنترل‌شده شوند.

معیار پذیرش:

- لاگ جدید bounded و قابل rotation است.
- payload خام کاربر یا token در لاگ ذخیره نمی‌شود.
- رشد لاگ غیرعادی متوقف شده است.

### تسک 0.5 — هشدار دیسک و پاک‌سازی امن

زیرتسک‌ها:

- ثبت وضعیت disk usage و inode.
- تعریف alert در 70% و 85%.
- پاک‌سازی فایل‌های منتقل‌شده بعد از تأیید backup.
- مستندسازی فایل‌های حذف‌شده.

مراحل اجرا:

1. مصرف دیسک، inode و بزرگ‌ترین فایل‌ها را ثبت کنید.
2. alert هشدار و بحرانی تعریف کنید.
3. فایل‌هایی که restore/backups آن‌ها تأیید شده را از document root حذف کنید.
4. حذف را مرحله‌ای انجام دهید؛ ابتدا فایل‌های بزرگ‌تر و حساس‌تر.
5. بعد از پاک‌سازی، سایت و checkout را smoke test کنید.

معیار پذیرش:

- فضای آزاد امن ایجاد شده است.
- حذف‌ها قابل ردیابی‌اند.
- هیچ پاک‌سازی بدون بکاپ انجام نشده است.

## فاز 1 — baseline و تثبیت، هفته 1

هدف: ساخت محیط قابل تست، ثبت وضعیت واقعی و حذف خطاهای فعال قبل از tuning.

### تسک 1.1 — ساخت staging مشابه production

زیرتسک‌ها:

- ساخت محیط staging با نسخه مشابه PHP، وردپرس، افزونه‌ها و وب‌سرور.
- وارد کردن دیتابیس anonymized.
- غیرفعال کردن ارسال واقعی SMS، CRM و payment.
- تعریف دسترسی محدود.

مراحل اجرا:

1. نسخه PHP، افزونه‌ها، theme، mu-pluginها و تنظیمات کش production را ثبت کنید.
2. یک staging جدا با همان ساختار بسازید.
3. دیتابیس را restore و داده‌های حساس مانند موبایل، ایمیل، IP، token و پیام فرم را anonymize کنید.
4. payment gateway را sandbox یا mock کنید.
5. SMS/CRM/bot را به mock endpoint وصل کنید.
6. چند مسیر اصلی سایت را تست کنید.

معیار پذیرش:

- staging رفتار production را تا حد قابل قبول بازتولید می‌کند.
- داده حساس واقعی در staging وجود ندارد.
- تست تغییرات بدون آسیب به production ممکن است.

### تسک 1.2 — ثبت baseline عملکرد و خطا

زیرتسک‌ها:

- فعال‌سازی RUM/APM یا ابزار معادل.
- فعال‌سازی slow query log کنترل‌شده.
- ثبت cache hit/miss، TTFB، Core Web Vitals و نرخ 5xx.
- تعریف URLهای ثابت تست.

مراحل اجرا:

1. URLهای تست را ثابت کنید: صفحه اصلی، دسته، جست‌وجو، محصول، cart، checkout، My Account، OTP، callback و CRM cron.
2. هر URL را در حالت cache سرد و گرم اندازه‌گیری کنید.
3. TTFB، LCP، INP، CLS، status code، query count و خطاهای PHP را ثبت کنید.
4. slow query log را با threshold اولیه 1 ثانیه فعال کنید.
5. dashboard ساده برای web، DB، cache، Woo و queue بسازید.
6. baseline را قبل از هر تغییر در سند یا issue ثبت کنید.

معیار پذیرش:

- وضعیت فعلی با عدد قابل ارجاع ثبت شده است.
- بعد از هر تغییر امکان مقایسه قبل/بعد وجود دارد.
- مسیرهای پرداخت و ورود در baseline پوشش داده شده‌اند.

### تسک 1.3 — رفع خطاهای فعال SpotPlayer، unserialize و Elementor

زیرتسک‌ها:

- پیدا کردن منبع خطای `unserialize()`.
- اصلاح conditionهای Elementor Pro مربوط به post type حذف‌شده.
- رفع خطای `spotplayer/index.php:67`.
- پاک‌سازی cache و تأیید نبود خطای پرتکرار.

مراحل اجرا:

1. آخرین لاگ‌ها را دسته‌بندی کنید و تعداد هر خانواده خطا را بشمارید.
2. برای `unserialize()`، option/meta یا transient معیوب را با context و stack trace پیدا کنید.
3. داده serialized را با search/replace متنی اصلاح نکنید؛ از backup، regeneration یا API افزونه استفاده کنید.
4. در Elementor، templateها و theme-builder conditionهای مرتبط با post type حذف‌شده را اصلاح یا حذف کنید.
5. در SpotPlayer خط 67، null guard، validation پاسخ API و error handling اضافه کنید.
6. cache را پاک کنید و همان مسیرها را دوباره اجرا کنید.
7. لاگ 24 ساعت بعد را بررسی کنید.

معیار پذیرش:

- سه خطای پرتکرار در مسیرهای اصلی به صفر یا سطح غیرتکرارشونده رسیده‌اند.
- اصلاحات روی staging تست شده‌اند.
- production بدون fatal/warning تکراری در مسیرهای کلیدی است.

### تسک 1.4 — inventory افزونه، option، table و cron

زیرتسک‌ها:

- استخراج فهرست افزونه‌های فعال/غیرفعال.
- ثبت optionهای autoload و حجیم.
- ثبت بزرگ‌ترین جداول دیتابیس.
- ثبت cron/action scheduler hookها.
- تعیین مالک هر افزونه و داده.

مراحل اجرا:

1. فهرست افزونه‌ها را با نسخه، وضعیت، منبع، owner و هدف تجاری ثبت کنید.
2. optionهای autoload و 100 option بزرگ را استخراج کنید.
3. بزرگ‌ترین جداول دیتابیس را بر اساس data و index ثبت کنید.
4. cronها و Action Scheduler hookهای پرتعداد یا پرتکرار را استخراج کنید.
5. برای افزونه‌های حذف‌شده یا ناموجود، جدول‌ها و optionهای احتمالا orphan را برچسب‌گذاری کنید.
6. هیچ داده‌ای را در این مرحله حذف نکنید؛ فقط مالکیت و ریسک را مشخص کنید.

معیار پذیرش:

- inventory قابل تصمیم‌گیری وجود دارد.
- `loginx` و `loginx1` در inventory مشخص شده‌اند.
- جداول orphan کاندید شده‌اند، اما هنوز بدون تأیید حذف نشده‌اند.

### تسک 1.5 — تست‌های smoke مسیرهای حیاتی

زیرتسک‌ها:

- تست OTP/login.
- تست add-to-cart و checkout.
- تست پرداخت موفق/ناموفق و callback تکراری.
- تست wallet و محصول دانلودی.
- تست CRM/SMS با mock یا sandbox.

مراحل اجرا:

1. سناریوهای اصلی کاربر را به چک‌لیست تبدیل کنید.
2. هر سناریو را روی staging اجرا کنید.
3. برای پرداخت، callback تکراری را عمدا اجرا کنید و idempotency را بررسی کنید.
4. سفارش، موجودی، کیف پول، SMS و CRM را بعد از هر سناریو بررسی کنید.
5. نتیجه را به‌عنوان معیار rollback ثبت کنید.

معیار پذیرش:

- مسیرهای درآمدی و ورود قبل از بهینه‌سازی تست شده‌اند.
- rollback behavior مشخص است.
- تغییرات بعدی معیار مقایسه دارند.

## فاز 2 — دیتابیس و background jobs، هفته 2 تا 3

هدف: کاهش زمان دیتابیس، کنترل jobها و حذف انباشت‌ها بدون آسیب به سفارش و داده مالی.

### تسک 2.1 — کنترل autoload و options حجیم

زیرتسک‌ها:

- اندازه‌گیری مجموع autoload.
- شناسایی optionهای بزرگ.
- تعیین مالک هر option.
- quarantine/export قبل از حذف یا تغییر.

مراحل اجرا:

1. queryهای inventory `wp_options` را روی replica/staging اجرا کنید.
2. مجموع autoload را ثبت کنید.
3. optionهای بزرگ را بر اساس افزونه مالک دسته‌بندی کنید.
4. برای هر option تصمیم بگیرید: نگهداری، تغییر autoload، regeneration، حذف بعد از quarantine.
5. تغییرات را batch کوچک انجام دهید.
6. بعد از هر batch، صفحه اصلی، محصول، cart و checkout را تست کنید.

معیار پذیرش:

- autoload زیر کنترل و مستند است.
- optionهای حجیم بدون شکستن سایت مدیریت شده‌اند.
- هیچ serialized data با replace متنی خراب نشده است.

### تسک 2.2 — پاک‌سازی orphanها و جدول‌های تاریخی

زیرتسک‌ها:

- شناسایی orphan postmeta، termmeta و جدول‌های افزونه‌های حذف‌شده.
- export IDها و نمونه‌برداری.
- تعیین retention و مالک داده.
- حذف مرحله‌ای فقط بعد از dry-run.

مراحل اجرا:

1. queryهای orphan را روی staging اجرا کنید.
2. نتایج را export کنید.
3. از هر گروه داده نمونه‌برداری کنید و مالک افزونه را مشخص کنید.
4. برای داده‌های مالی، سفارش، wallet و payment حذف خودکار انجام ندهید.
5. داده‌های کم‌ریسک را ابتدا quarantine کنید.
6. cleanup را با batch کوچک در ساعات کم‌بار انجام دهید.
7. بعد از هر batch، تست‌های smoke را اجرا کنید.

معیار پذیرش:

- orphanها مستند و کنترل شده‌اند.
- حذف بدون export و backup انجام نشده است.
- سفارش و گزارش مالی آسیب ندیده است.

### تسک 2.3 — retention لاگ‌ها و جدول‌های analytics

زیرتسک‌ها:

- تعیین retention برای 404، OTP، scheduler، payment audit و فرم‌ها.
- پاک‌سازی batch جداول لاگ.
- aggregate کردن داده‌های کم‌ارزش.
- حذف داده حساس از logهای غیرضروری.

مراحل اجرا:

1. جدول‌های log/analytics را فهرست کنید.
2. برای هر جدول نوع داده، حساسیت، owner و retention را تعیین کنید.
3. rule نگهداری 14، 30، 90 روز یا retention مالی/حقوقی را اعمال کنید.
4. حذف را batch 1000 تا 5000 ردیف انجام دهید.
5. روی production lock و replication lag را مانیتور کنید.
6. برای 404 و bot traffic به‌جای نگهداری خام طولانی، aggregate نگهدارید.

معیار پذیرش:

- رشد جدول‌های log کنترل شده است.
- داده حساس فقط به‌اندازه نیاز نگهداری می‌شود.
- cleanup باعث lock سنگین نشده است.

### تسک 2.4 — Action Scheduler، WP-Cron و صف CRM/SMS

زیرتسک‌ها:

- بررسی backlog و failed jobها.
- فعال‌سازی system cron با lock.
- انتقال کارهای SMS/CRM به queue.
- تعریف retry/backoff و dead-letter.

مراحل اجرا:

1. وضعیت Action Scheduler را بر اساس status، hook و oldest job استخراج کنید.
2. jobهای complete/canceled قدیمی را با ابزار رسمی و batch کوچک پاک کنید.
3. `DISABLE_WP_CRON=true` را بعد از آماده‌سازی system cron فعال کنید.
4. system cron هر دقیقه با lock اجرا شود تا هم‌زمانی ایجاد نشود.
5. تماس‌های SMS/CRM از مسیر checkout/order hook مستقیم خارج و به queue منتقل شوند.
6. برای jobها unique key، timeout، retry با backoff و dead-letter تعریف کنید.
7. queue lag، success rate و oldest pending را مانیتور کنید.

معیار پذیرش:

- request کاربر منتظر سرویس خارجی نمی‌ماند.
- queue lag در SLO تعریف‌شده است.
- duplicate SMS/CRM یا سفارش تکراری ایجاد نمی‌شود.

### تسک 2.5 — audit HPOS و سازگاری سفارش‌ها

زیرتسک‌ها:

- بررسی فعال بودن HPOS و sync mode.
- بررسی افزونه‌های درگاه، wallet، SMS و CRM.
- تست سفارش‌های مختلف.
- رفع query مستقیم به `wp_posts/wp_postmeta`.

مراحل اجرا:

1. وضعیت HPOS را در WooCommerce Features ثبت کنید.
2. count و sync storageهای سفارش را مقایسه کنید.
3. کدهای اختصاصی را برای query مستقیم سفارش روی `wp_posts/wp_postmeta` بررسی کنید.
4. کدها باید از Woo CRUD مثل `wc_get_order()` استفاده کنند.
5. سفارش موفق، failed، refund، محصول دانلودی و wallet را تست کنید.
6. callback تکراری پرداخت را تست کنید.
7. تا قبل از sync کامل، legacy data حذف نشود.

معیار پذیرش:

- HPOS و integrationهای سفارش سازگارند.
- اختلاف dual-write وجود ندارد.
- گزارش‌ها و exportها سفارش‌ها را درست نشان می‌دهند.

### تسک 2.6 — اصلاح 10 slow query اول

زیرتسک‌ها:

- انتخاب queryها بر اساس total time.
- اجرای `EXPLAIN ANALYZE`.
- اصلاح query یا طراحی index.
- تست write amplification و rollback.

مراحل اجرا:

1. slow query log را جمع‌آوری کنید.
2. queryها را بر اساس مجموع زمان مصرفی رتبه‌بندی کنید.
3. 10 مورد اول را روی staging با داده مشابه production اجرا کنید.
4. برای هر query، علت کندی را مشخص کنید: join، filesort، full scan، N+1، missing index.
5. ابتدا query و الگوی دسترسی را اصلاح کنید؛ index فقط با evidence اضافه شود.
6. index مرکب را با ترتیب equality/range/order طراحی کنید.
7. migration و rollback index را تعریف کنید.
8. بعد از rollout، total DB time را مقایسه کنید.

معیار پذیرش:

- slow queryهای اصلی با evidence اصلاح شده‌اند.
- index حدسی اضافه نشده است.
- زمان دیتابیس در مسیرهای کلیدی کاهش یافته است.

## فاز 3 — cache و frontend، هفته 3 تا 5

هدف: بهبود TTFB و Core Web Vitals بدون شکستن ووکامرس، پرداخت و ورود.

### تسک 3.1 — ماتریس مالکیت کش و performance tools

زیرتسک‌ها:

- تعیین مالک full-page cache، object cache، defer/delay، lazy-load، image optimization و database cleanup.
- حذف overlap بین LiteSpeed، Perfmatters و Docket/Redis.
- مستندسازی تنظیمات.

مراحل اجرا:

1. تنظیمات LiteSpeed Cache، Perfmatters و object cache را export کنید.
2. برای هر قابلیت فقط یک مالک انتخاب کنید.
3. اگر سرور LiteSpeed واقعی است، full-page cache با LiteSpeed مدیریت شود.
4. asset delay/defer/remove unused CSS فقط در یک ابزار فعال باشد.
5. lazy-load تصویر فقط در یک ابزار فعال باشد و تصویر LCP lazy نشود.
6. object cache با Redis یا Docket فقط بعد از benchmark انتخاب شود.
7. بعد از هر تغییر، cart، checkout، login و payment callback تست شوند.

معیار پذیرش:

- overlap تنظیمات حذف شده است.
- مالک هر قابلیت مشخص است.
- checkout و login regression ندارند.

### تسک 3.2 — تست bypass ووکامرس و invalidation

زیرتسک‌ها:

- تعریف bypass برای cart، checkout، My Account، callback، REST/AJAX پویا.
- تست cookieهای سبد و ورود.
- تست purge بعد از تغییر قیمت/موجودی.

مراحل اجرا:

1. مسیرها و cookieهای حساس ووکامرس را فهرست کنید.
2. همه مسیرهای پویا را از full-page cache خارج کنید.
3. برای کاربر مهمان و واردشده تست کنید.
4. کالا اضافه/حذف کنید و mini-cart را بررسی کنید.
5. coupon و آخرین موجودی کالا را تست کنید.
6. پرداخت موفق، ناموفق و callback تکراری را تست کنید.
7. قیمت یا موجودی محصول را تغییر دهید و purge محصول، دسته و صفحه اصلی را بررسی کنید.

معیار پذیرش:

- هیچ صفحه پویا cache اشتباه نمی‌شود.
- cache hit صفحات عمومی بالا می‌ماند.
- تغییر موجودی/قیمت درست invalidate می‌شود.

### تسک 3.3 — تصمیم Redis/CDN بر اساس benchmark

زیرتسک‌ها:

- benchmark object cache.
- انتخاب Redis یا Docket با معیار hit/miss/eviction/inode.
- تنظیم CDN برای static و HTML TTL.
- تعریف purge event-driven.

مراحل اجرا:

1. وضعیت فعلی object cache را اندازه‌گیری کنید.
2. Redis را روی staging تست کنید: namespace، TTL، maxmemory و eviction.
3. Docket را از نظر inode، hit ratio و سازگاری بررسی کنید.
4. گزینه بهتر را با عدد انتخاب کنید.
5. برای CDN، assetهای hashدار را با cache بلندمدت تنظیم کنید.
6. HTML TTL کوتاه‌تر و purge مبتنی بر publish/update تعریف کنید.
7. cache headers را با curl یا ابزار مرورگر بررسی کنید.

معیار پذیرش:

- تصمیم cache بر اساس benchmark است.
- eviction و purge قابل مشاهده‌اند.
- TTFB cache-hit به هدف نزدیک شده است.

### تسک 3.4 — بهینه‌سازی 10 template پرترافیک Elementor

زیرتسک‌ها:

- انتخاب templateها بر اساس RUM/traffic.
- کاهش DOM، widget، nested container و addonهای غیرضروری.
- اصلاح conditionهای theme-builder.
- تست visual regression.

مراحل اجرا:

1. 10 template پرترافیک یا کند را انتخاب کنید.
2. DOM size، widget count، JS/CSS و LCP element هر template را ثبت کنید.
3. containerهای عمیق و widgetهای غیرضروری را حذف یا ساده کنید.
4. addonهای Elementor بلااستفاده را disable کنید.
5. header، footer و hero را ساده کنید؛ slider بالای fold را بازبینی کنید.
6. CSS/asset regeneration و purge هماهنگ انجام دهید.
7. mobile/tablet/desktop visual regression تست شود.

معیار پذیرش:

- LCP/CLS/INP در templateهای کلیدی بهتر شده است.
- ظاهر صفحات اصلی خراب نشده است.
- Elementor warning مرتبط با condition باقی نمانده است.

### تسک 3.5 — بهینه‌سازی تصویر، رسانه و فایل‌های سنگین

زیرتسک‌ها:

- inventory تصاویر و فایل‌های MP3/MP4/ZIP.
- resize و تولید thumbnail واقعی.
- AVIF/WebP با fallback.
- انتقال فایل سنگین به object storage/CDN.

مراحل اجرا:

1. بزرگ‌ترین تصاویر و رسانه‌ها را استخراج کنید.
2. تصاویر بزرگ‌تر از ابعاد نمایش را resize کنید.
3. برای تصاویر، `srcset/sizes`، width و height درست تنظیم کنید.
4. تصویر LCP را preload محدود و `fetchpriority=high` کنید؛ lazy-load نشود.
5. تصاویر زیر fold lazy شوند.
6. MP3/MP4/ZIP را در صورت نیاز به object storage/CDN منتقل کنید.
7. برای فایل خصوصی signed URL و range request تنظیم کنید.
8. orphan thumbnailها فقط با dry-run و backup حذف شوند.

معیار پذیرش:

- وزن تصویر و رسانه در صفحات کلیدی کاهش یافته است.
- CLS ناشی از تصویر حذف یا کم شده است.
- فایل‌های سنگین بی‌دلیل روی production باقی نمانده‌اند.

### تسک 3.6 — کاهش JS/CSS/font و third-party

زیرتسک‌ها:

- تحلیل coverage و waterfall.
- dequeue هدفمند assetها.
- delay scriptهای غیرحیاتی.
- self-host و subset فونت فارسی.

مراحل اجرا:

1. برای templateهای کلیدی coverage و waterfall بگیرید.
2. assetهای غیرضروری را فقط در همان template dequeue کنید، نه سراسری و کور.
3. scriptهای chat، analytics و marketing بعد از consent، interaction یا idle load شوند.
4. jQuery migration فقط بعد از dependency audit حذف شود.
5. فونت‌ها را WOFF2، self-host و subset کنید.
6. فقط فونت واقعاً above-fold preload شود.
7. responsive و login/cart/checkout regression تست شود.

معیار پذیرش:

- JS/CSS اولیه کاهش یافته است.
- third-partyها مالک و budget دارند.
- تعامل، فرم، checkout و login خراب نشده‌اند.

## فاز 4 — پلتفرم، CI/CD، امنیت و تحویل، هفته 5 تا 7

هدف: تبدیل تغییرات به فرایند قابل تکرار با تست، rollback، backup و monitoring.

### تسک 4.1 — Git، CI/CD و artifact immutable

زیرتسک‌ها:

- ساخت repository قابل اتکا برای کد اختصاصی.
- حذف secret و artifactهای نصب از source.
- اضافه کردن lint، static analysis و تست.
- ساخت artifact deployشدنی و rollbackپذیر.

مراحل اجرا:

1. محدوده کد اختصاصی، theme و mu-pluginها را مشخص کنید.
2. فایل‌های secret، dump، log و zip نصب را از source exclude کنید.
3. secret scan و file policy اضافه کنید.
4. PHP lint، PHP_CodeSniffer و PHPStan تدریجی را اضافه کنید.
5. unit/integration testهای مسیرهای مالی و integration را اضافه کنید.
6. artifact build را immutable کنید.
7. deploy staging، smoke test و سپس production canary را تعریف کنید.

معیار پذیرش:

- deploy بدون ویرایش دستی production ممکن است.
- rollback artifact قبلی قابل اجراست.
- pipeline جلوی secret و فایل حجیم حساس را می‌گیرد.

### تسک 4.2 — ارتقای مرحله‌ای PHP به 8.3/8.4

زیرتسک‌ها:

- ساخت compatibility matrix.
- تست PHP 8.2، سپس 8.3/8.4.
- رفع deprecation و fatal.
- canary upgrade با rollback.

مراحل اجرا:

1. همه افزونه‌های اختصاصی و تجاری را از نظر سازگاری PHP بررسی کنید.
2. staging را با PHP 8.2 تست کنید.
3. خطاها و deprecationها را با لاگ جدا رفع کنید.
4. سپس PHP 8.3/8.4 را تست کنید.
5. ionCube یا dependencyهای binary را بررسی کنید.
6. load test و checkout smoke test اجرا کنید.
7. production را در maintenance window یا canary ارتقا دهید.
8. rollback به handler/image قبلی را آماده نگه دارید.

معیار پذیرش:

- PHP پشتیبانی‌شده بدون fatal در مسیرهای کلیدی اجرا می‌شود.
- checkout، OTP، payment و CRM بعد از ارتقا سالم‌اند.
- rollback تست شده است.

### تسک 4.3 — تست خودکار، load test و security scan

زیرتسک‌ها:

- unit برای محاسبه مبلغ، اعتبار، signature و status mapping.
- integration برای Woo CRUD/HPOS و API adapter.
- E2E برای login، cart، checkout، wallet، download و callback.
- load و security scan روی staging.

مراحل اجرا:

1. تست‌های unit برای منطق مالی و validation بنویسید.
2. APIهای SMS/CRM/payment را با mock server تست کنید.
3. سناریوهای E2E کاربر را automate کنید.
4. visual regression Elementor را برای mobile/tablet/desktop اضافه کنید.
5. load test را با نسبت واقعی browse/cart/checkout اجرا کنید.
6. secret scan، dependency scan، SAST و DAST staging اجرا کنید.
7. fail/pass thresholdها را در CI تعریف کنید.

معیار پذیرش:

- مسیرهای درآمدی تست خودکار دارند.
- تغییرات پرریسک بدون تست وارد production نمی‌شوند.
- خطاهای امنیتی بحرانی قبل از deploy شناسایی می‌شوند.

### تسک 4.4 — بکاپ، PITR و restore drill

زیرتسک‌ها:

- پیاده‌سازی قانون 3-2-1.
- DB backup روزانه و binlog/PITR.
- uploads incremental.
- restore drill فصلی.

مراحل اجرا:

1. سیاست RPO/RTO را تعیین کنید؛ برای سفارش‌ها RPO کوتاه‌تر لازم است.
2. سه کپی، دو media و یک offsite تعریف کنید.
3. بکاپ‌ها را encrypt و checksum کنید.
4. دسترسی بکاپ را حداقلی کنید.
5. restore دیتابیس و فایل را روی محیط جدا تمرین کنید.
6. نتیجه restore drill و زمان بازیابی را ثبت کنید.
7. بکاپ‌های داخل document root را نامعتبر و ممنوع اعلام کنید.

معیار پذیرش:

- بکاپ خارج از web root و offsite وجود دارد.
- restore واقعی تست شده است.
- RPO/RTO مستند و قابل اجراست.

### تسک 4.5 — SLO، alert، dashboard و runbook

زیرتسک‌ها:

- تعریف SLO برای latency، 5xx، cache hit، queue lag و checkout.
- داشبورد web، DB، cache، Woo، queue، external API و host.
- alertهای actionable.
- runbook حادثه و rollback.

مراحل اجرا:

1. شاخص‌های SLO را تعریف کنید: p95 latency، نرخ 5xx، queue lag، checkout success، cache hit.
2. داشبوردهای web، DB، cache، Woo، queue، external API و host را بسازید.
3. alert برای 5xx spike، checkout failure، disk >85%، DB saturation، queue lag و certificate expiry تعریف کنید.
4. برای هر alert owner، روش تشخیص، mitigation و rollback بنویسید.
5. synthetic checkout بدون پرداخت واقعی تنظیم کنید.
6. incident game day دوره‌ای اجرا کنید.

معیار پذیرش:

- وضعیت سیستم قابل مشاهده است.
- alertها قابل اقدام‌اند، نه صرفا نویز.
- تیم برای حادثه و rollback دستورالعمل دارد.

## فاز 5 — بهبود مستمر ماهانه

هدف: جلوگیری از برگشت مشکلات و حفظ performance پایدار.

### چک‌لیست ماهانه

- [ ] بررسی update هسته، افزونه و theme با SLA مشخص.
- [ ] بازبینی top slow transactions و slow queryها.
- [ ] بررسی Core Web Vitals واقعی کاربران.
- [ ] بررسی budget فرانت‌اند: JS، CSS، font، image و third-party.
- [ ] پاک‌سازی جدول‌های log طبق retention.
- [ ] بررسی افزونه‌های غیرفعال، تکراری و بدون مالک.
- [ ] کنترل backup و اجرای restore drill دوره‌ای.
- [ ] capacity forecast برای CPU، RAM، disk، inode، DB و CDN/storage.
- [ ] مرور runbook حادثه و تست rollback.

## ده اقدام اول پیشنهادی برای شروع

1. قرنطینه فایل‌های SQL/ZIP/LOG و rotate کردن secretهای مشکوک.
2. راه‌اندازی log rotation و حذف logging خام Rubika.
3. ساخت staging و ثبت baseline APM/RUM/slow query.
4. رفع خطاهای فعال `unserialize()`، Elementor و SpotPlayer.
5. استخراج inventory افزونه، cron، autoload و table size از دیتابیس زنده.
6. تعیین تکلیف `loginx` در برابر `loginx1` و جدول‌های orphan.
7. تبدیل WP-Cron به system cron و صف‌محور کردن CRM/SMS.
8. تفکیک مسئولیت LiteSpeed، Perfmatters و object cache.
9. audit HPOS و تست end-to-end سفارش، پرداخت و کیف پول.
10. بهینه‌سازی templateهای پرترافیک و رسانه بر اساس RUM و waterfall.

## Definition of Done نهایی

- [ ] هیچ secret، dump، backup یا log عمومی وجود ندارد.
- [ ] لاگ‌ها محدود، ساختاریافته و فاقد داده حساس‌اند.
- [ ] fatal/warning تکرارشونده در مسیرهای اصلی صفر است.
- [ ] Core Web Vitals واقعی کاربران در محدوده good است.
- [ ] p95 latency، نرخ 5xx، cache hit و queue lag دارای SLO هستند.
- [ ] checkout، OTP، wallet، payment callback و CRM تست خودکار دارند.
- [ ] دیتابیس بر اساس evidence، autoload، slow query و retention بهینه شده است.
- [ ] HPOS و integrationهای سفارش بدون mismatch کار می‌کنند.
- [ ] full-page/object/CDN cache مالک، bypass و invalidation مشخص دارد.
- [ ] deploy و rollback بدون ویرایش دستی production انجام می‌شود.
- [ ] backup رمزنگاری‌شده و restore آزمایش‌شده وجود دارد.
- [ ] افزونه غیرفعال/تکراری و artifact نصب در production باقی نمانده است.
- [ ] PHP پشتیبانی‌شده و dependencyها دارای SLA update هستند.
- [ ] runbook حادثه، owner و داشبورد عملیاتی موجود است.
