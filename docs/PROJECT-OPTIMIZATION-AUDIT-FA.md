# ممیزی جامع و نقشه راه بهینه‌سازی پروژه رهبر حساب

تاریخ ممیزی: ۱۴۰۵/۰۴/۳۱ (2026-07-22)  
دامنه: کد و فایل‌های موجود در مخزن/نسخه محلی، ساختار dump دیتابیس، تنظیمات وب‌سرور و PHP، افزونه‌ها، پوسته، فایل‌های رسانه‌ای و نمونه خطاها

> هدف این سند فقط «سریع‌تر شدن صفحه اصلی» نیست. نتیجه مطلوب، سامانه‌ای امن، قابل‌اندازه‌گیری، پایدار و قابل نگهداری است که در بار واقعی، عملیات ووکامرس و کارهای پس‌زمینه نیز عملکرد قابل پیش‌بینی داشته باشد.

## 1. خلاصه مدیریتی

پروژه یک وردپرس 7.0.2 مبتنی بر PHP 8.1، WooCommerce 10.8.1، Elementor/Elementor Pro، Rank Math، LiteSpeed Cache، Perfmatters و Kadence Security است. داده‌ها نشان می‌دهند پروژه علاوه بر فروشگاه، ورود پیامکی، کیف پول، اتصال CRM، درگاه پرداخت، ارسال SMS و فایل‌های دانلودی/نرم‌افزار را نیز پوشش می‌دهد. بنابراین بهینه‌سازی باید با حفظ درستی پرداخت، سفارش، موجودی، ورود و همگام‌سازی CRM انجام شود.

مهم‌ترین یافته‌ها:

1. **ریسک امنیتی و عملیاتی فوری:** dump دیتابیس 137.4MB، دو آرشیو 2.53GB و 1.10GB، لاگ 719.7MB و فایل‌های نصب در document root قرار دارند. قرار گرفتن SQL، لاگ، بکاپ و فایل state در مسیر عمومی می‌تواند باعث افشای اطلاعات، مصرف دیسک، کندی بکاپ و افزایش سطح حمله شود.
2. **لاگ‌نویسی کنترل‌نشده:** `php-errors.log` حدود 719.7MB، `log.txt` حدود 32.1MB و `error_log` حدود 29.1MB است. `rubika-bot.php` نیز هر update را بدون rotation به `log.txt` اضافه می‌کند. این رفتار هم I/O را بالا می‌برد و هم ممکن است داده شخصی را ذخیره کند.
3. **خطاهای فعال:** نمونه 3000 خط آخر شامل خطاهای مکرر `unserialize()`، خطاهای Elementor Pro ناشی از post type/condition نامعتبر، و خطای پرتکرار `spotplayer/index.php:67` است. قبل از هر tuning، این خطاها باید حذف شوند؛ cache کردن یک مسیر معیوب فقط عیب را پنهان می‌کند.
4. **هم‌پوشانی ابزارهای performance:** LiteSpeed Cache، Perfmatters و Docket Cache data هم‌زمان دیده می‌شوند. استفاده هم‌زمان ذاتاً ممنوع نیست، ولی minify/defer/delay/lazy-load/database cleanup/object cache باید دقیقاً یک مالک داشته باشد. تنظیم دوگانه علت رایج شکست JS، cache miss و invalidate نادرست است.
5. **افزونه‌های مشابه/کپی:** پوشه‌های `loginx` نسخه 1.4 و `loginx1` نسخه 1.5.0 هم‌زمان وجود دارند. حتی اگر یکی غیرفعال باشد، کد قدیمی سطح حمله و احتمال فعال‌سازی اشتباه را افزایش می‌دهد. بعد از تعیین نسخه فعال و migration، فقط یک نسخه باید باقی بماند.
6. **انباشت افزونه و جداول تاریخی:** dump شامل جداول افزونه‌هایی است که در فهرست فایل‌های فعلی دیده نمی‌شوند؛ از جمله Tutor، Quizmaker، YITH، Revslider، Gravity Forms/Digits و موارد دیگر. این نشانه orphan table/options است و باید با مالکیت داده و retention policy بررسی شود، نه حذف کورکورانه.
7. **زیرساخت قدیمی:** PHP 8.1 در production به‌روز محسوب نمی‌شود. مهاجرت مرحله‌ای به PHP 8.3/8.4 باید بعد از تست سازگاری افزونه‌های اختصاصی انجام شود.
8. **نبودن baseline قابل اتکا:** در نسخه بررسی‌شده APM، تست بار، بودجه عملکرد، CI و WP-CLI در PATH مشاهده نشد. بدون baseline نمی‌توان اثر واقعی تغییرات را اثبات کرد.

### ترتیب درست اجرا

ابتدا P0 امنیت/بکاپ/لاگ، سپس اندازه‌گیری و رفع خطا، بعد دیتابیس و کارهای پس‌زمینه، سپس cache و frontend، و در پایان ارتقای زیرساخت و hardening. اجرای یک‌باره همه تغییرات ریسک اختلال پرداخت و ورود را بالا می‌برد.

## 2. شواهد و وضعیت فعلی

### 2.1 پشته نرم‌افزاری

| جزء | وضعیت مشاهده‌شده | نکته |
|---|---:|---|
| WordPress | 7.0.2 | هسته دست‌کاری نشود؛ تغییر فقط در افزونه/پوسته اختصاصی یا mu-plugin نسخه‌بندی‌شده |
| PHP CLI / handler | 8.1.32 / ea-php81 | ابتدا compatibility matrix، سپس ارتقا |
| WooCommerce | 10.8.1 | HPOS tables در dump وجود دارند؛ فعال بودن و sync باید راستی‌آزمایی شود |
| Elementor / Pro | 4.1.3 / 4.1.0 | خطاهای condition/post type در لاگ وجود دارد |
| LiteSpeed Cache | 7.8.1 | page/browser cache موجود است؛ نیازمند تأیید LiteSpeed server و hit ratio |
| Perfmatters | 2.6.4 | cache/minify asset در دیسک دیده شد؛ مسئولیت‌ها با LiteSpeed تفکیک شود |
| Rank Math / Pro | 1.0.272 / 3.0.115 | جداول analytics/404/internal link می‌توانند رشد کنند |
| Kadence Security | 10.0.2 | ruleهای `.htaccess` موجود است |
| Docket Cache | data directory موجود | فعال بودن drop-in و سازگاری آن با page cache باید بررسی شود |

### 2.2 مصرف دیسک قابل توجه

| مسیر/فایل | اندازه تقریبی | اقدام |
|---|---:|---|
| `.well-known.zip` | 2534MB | فوراً از document root خارج و پس از تأیید بکاپ حذف شود |
| `31farvardin.zip` | 1098MB | همان اقدام |
| `php-errors.log` | 720MB | archive امن، rotation و سپس truncate کنترل‌شده |
| dump دیتابیس در ریشه | 137MB | انتقال به storage خصوصی رمزنگاری‌شده؛ rotate credentialها در صورت public بودن |
| `log.txt` | 32MB | توقف logging خام bot و retention |
| `error_log` | 29MB | رفع علت، logrotate و quota |
| uploads | حداقل حدود 450MB | inventory، تبدیل و offload/CDN بر اساس access pattern |
| zipهای داخل plugins/themes | بیش از 50MB | از production خارج شوند |

### 2.3 محدودیت این ممیزی

MySQL محلی در زمان بررسی connection را نپذیرفت؛ بنابراین اندازه واقعی table/index، slow query و autoload فعلی از دیتابیس زنده اندازه‌گیری نشده است. dump برای شناخت schema استفاده شد. هیچ عددی درباره QPS، TTFB، Core Web Vitals یا تعداد ردیف جدول‌ها بدون اندازه‌گیری ادعا نشده است. دستورهای جمع‌آوری دقیق در ادامه آمده‌اند.

## 3. اقدامات فوری P0؛ امروز تا 48 ساعت

### 3.1 قرنطینه فایل‌های حساس و حجیم

1. از طریق وب‌سرور بررسی کنید فایل‌های `.sql`, `.log`, `.zip`, `.bak`, `.old`, `.txt` و stateها از اینترنت قابل دریافت نباشند. فقط اتکا به «حدس‌ناپذیر بودن نام» کافی نیست.
2. dump، بکاپ‌ها و لاگ‌ها را به مسیری خارج از `public_html/document root` منتقل کنید. مقصد باید دسترسی حداقلی، رمزنگاری at-rest و retention مشخص داشته باشد.
3. ابتدا hash و قابلیت restore بکاپ را تأیید کنید، سپس کپی عمومی را حذف کنید. حذف بدون restore test ممنوع است.
4. اگر dump یا `wp-config` backup زمانی public بوده، DB password، salts، API keyهای SMS/CRM/payment/webhook و tokenهای bot را rotate کنید.
5. فایل‌های `wp-content/docket-cache-data/wp-config-bak*.php` نیز نباید حاوی secret قابل سرو باشند؛ بهتر است backup config اصلاً داخل web root نباشد.
6. فایل‌های نصب APK/MSI در صورت نیاز تجاری باید به object storage/CDN با checksum، Content-Type درست و URL نسخه‌بندی‌شده منتقل شوند؛ در غیر این صورت از production حذف شوند.

نمونه rule دفاعی Apache، فقط بعد از تست روی staging و خارج از blockهای تولیدشونده افزونه‌ها:

```apache
<FilesMatch "(?i)\.(sql|log|bak|old|ini|env|dist)$">
    Require all denied
</FilesMatch>
RedirectMatch 404 (?i)/(?:debug\.log|php-errors\.log|error_log)$
```

این rule جایگزین انتقال فایل نیست؛ فقط لایه دفاعی دوم است. برای Nginx/LiteSpeed rule متناظر در vhost تعریف شود.

### 3.2 مهار لاگ

1. علت سه خانواده خطای فعلی را برطرف کنید: serialized data خراب، شرط‌های Elementor Pro با post type حذف‌شده، و SpotPlayer خط 67.
2. در production نمایش خطا خاموش و ارسال خطا به فایل خارج از web root یا syslog فعال باشد: `WP_DEBUG=false`, `WP_DEBUG_DISPLAY=false`, `display_errors=Off`.
3. rotation روزانه با سقف 7 تا 14 روز و حداکثر اندازه 50–100MB تعریف شود؛ archiveها فشرده و سپس منقضی شوند.
4. `rubika-bot.php` نباید payload کامل کاربر را append کند. logging ساختاریافته با request id، status، duration و error code، بدون متن/موبایل/token کافی است.
5. برای هر integration timeout و retry محدود تعریف شود؛ لاگ هر retry باید aggregation داشته باشد تا log storm ایجاد نشود.

### 3.3 تثبیت امنیت پرداخت و webhook

برای `rubika-bot.php`, `set-webhook.php`, درگاه Zibal، CRM و SMS:

- secret از source خارج و در environment/secret manager قرار گیرد؛
- webhook با secret/signature، timestamp و replay protection اعتبارسنجی شود؛
- endpoint تنظیم webhook از اینترنت عمومی حذف یا به CLI/admin مجاز تبدیل شود؛
- `curl` مستقیم با timeout، TLS verification و error handling کامل جایگزین/اصلاح شود؛ در کد وردپرس ترجیحاً WP HTTP API؛
- callback پرداخت idempotent باشد: یک callback تکراری نباید دوبار موجودی/کیف پول/وضعیت سفارش را تغییر دهد؛
- مبلغ، order id، merchant و وضعیت با پاسخ server-to-server تأیید شود، نه فقط query string مرورگر؛
- داده حساس در log یا response قرار نگیرد.

## 4. اندازه‌گیری و معیار پذیرش

قبل و بعد از هر فاز یک مجموعه URL ثابت را با cache سرد و گرم اندازه بگیرید:

- صفحه اصلی، دسته، جست‌وجو، محصول؛
- سبد، checkout و My Account برای کاربر مهمان و واردشده؛
- wp-admin orders/products؛
- endpointهای login OTP، callback پرداخت و CRM cron؛
- یک محصول ساده و یک محصول دانلودی.

### KPIهای پیشنهادی

| شاخص | هدف اولیه | روش |
|---|---:|---|
| p75 LCP موبایل | کمتر از 2.5s | RUM/CrUX، نه فقط Lighthouse آزمایشگاهی |
| p75 INP | کمتر از 200ms | RUM |
| p75 CLS | کمتر از 0.1 | RUM |
| TTFB صفحه cache-hit | کمتر از 200ms در همان region | synthetic + header cache status |
| TTFB صفحه پویا p95 | کمتر از 800ms | APM |
| نرخ 5xx | کمتر از 0.1% | access/error log |
| checkout success | بدون افت نسبت به baseline | funnel analytics |
| slow DB query | صفر query بالای 1s در مسیرهای کلیدی؛ سپس کاهش threshold | slow query log/APM |
| cache hit ratio صفحات عمومی | بیشتر از 90% پس از warm-up | LiteSpeed/CDN metrics |
| queue lag | p95 کمتر از 5 دقیقه برای job عادی | Action Scheduler dashboard/SQL |
| disk alert | هشدار در 70%، بحرانی در 85% | monitoring |

هر تغییر باید یک hypothesis، metric، rollback و بازه مشاهده حداقل یک چرخه پرترافیک داشته باشد.

## 5. دیتابیس؛ برنامه دقیق

### 5.1 ابتدا inventory و baseline

روی replica یا staging تازه‌شده اجرا شود. نام prefix در این پروژه `wp_` دیده شده، ولی قبل از اجرا تأیید شود.

```sql
SELECT TABLE_NAME, ENGINE, TABLE_ROWS,
       ROUND(DATA_LENGTH/1024/1024,1) data_mb,
       ROUND(INDEX_LENGTH/1024/1024,1) index_mb,
       ROUND(DATA_FREE/1024/1024,1) free_mb
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
ORDER BY DATA_LENGTH + INDEX_LENGTH DESC;

SELECT autoload, COUNT(*) items,
       ROUND(SUM(LENGTH(option_value))/1024/1024,2) mb
FROM wp_options GROUP BY autoload ORDER BY mb DESC;

SELECT option_name, autoload, LENGTH(option_value) bytes
FROM wp_options
ORDER BY LENGTH(option_value) DESC LIMIT 100;
```

هدف autoload یک عدد جادویی نیست، اما مجموع آن بهتر است برای هر request عمومی در حد چندصد KB بماند؛ بالاتر از 1MB نیازمند بررسی فوری است. گزینه بزرگ را کورکورانه `autoload=no` نکنید؛ مالک، فراوانی مصرف و cache behavior باید مشخص شود.

### 5.2 پاک‌سازی options و transient

1. active pluginها و option prefix هر افزونه را export کنید.
2. optionهای افزونه حذف‌شده را ابتدا 7–14 روز quarantine/export، سپس حذف کنید.
3. transient منقضی را با API/WP-CLI حذف کنید، نه SQLی که semantics را دور بزند.
4. optionهای حجیم Elementor، Rank Math، widget و rewrite را بررسی کنید؛ serialized value با search/replace متنی ویرایش نشود.
5. خطای `unserialize offset` معمولاً از طول رشته خراب، search/replace نادرست یا داده cache ناسازگار می‌آید. ابتدا نام option/meta معیوب را با stack/context پیدا کنید؛ سپس از backup یا regeneration اصلاح شود. replace کور روی dump خطرناک است.

فرمان‌های پیشنهادی پس از نصب WP-CLI و روی staging:

```bash
wp option list --autoload=on --fields=option_name,size_bytes --format=csv
wp transient delete --expired
wp cache flush
```

### 5.3 postmeta/usermeta و orphanها

```sql
SELECT COUNT(*) orphan_postmeta
FROM wp_postmeta pm LEFT JOIN wp_posts p ON p.ID=pm.post_id
WHERE p.ID IS NULL;

SELECT COUNT(*) orphan_termmeta
FROM wp_termmeta tm LEFT JOIN wp_terms t ON t.term_id=tm.term_id
WHERE t.term_id IS NULL;

SELECT meta_key, COUNT(*) rows_count
FROM wp_postmeta GROUP BY meta_key ORDER BY rows_count DESC LIMIT 50;
```

حذف فقط پس از export IDها، نمونه‌برداری، شناخت plugin owner و آزمون restore انجام شود. در WooCommerce، postmeta ممکن است هنوز برای compatibility یا محصول استفاده شود؛ وجود HPOS مجوز حذف order postmeta نیست.

### 5.4 WooCommerce HPOS

جداول `wp_wc_orders`, `wp_wc_orders_meta`, `wp_wc_order_addresses` و `wp_wc_order_operational_data` وجود دارند. مراحل:

1. در WooCommerce > Features وضعیت HPOS و compatibility همه افزونه‌ها را ثبت کنید.
2. اگر sync mode فعال است، backlog و اختلاف count بین storageها را بررسی کنید.
3. افزونه‌های درگاه، wallet، SMS، export و CRM باید فقط از CRUD API ووکامرس (`wc_get_order`) استفاده کنند و به `wp_posts/wp_postmeta` برای سفارش query مستقیم نزنند.
4. بعد از تأیید سازگاری و sync کامل، HPOS authoritative شود؛ حذف legacy data فقط طبق ابزار رسمی و backup.
5. گزارش‌ها و exportها روی staging با سفارش‌های refund، failed، downloadable و wallet تست شوند.

### 5.5 Action Scheduler، cron و session

```sql
SELECT status, COUNT(*) count,
       MIN(scheduled_date_gmt) oldest
FROM wp_actionscheduler_actions GROUP BY status;

SELECT hook, status, COUNT(*) count
FROM wp_actionscheduler_actions
GROUP BY hook,status ORDER BY count DESC LIMIT 50;

SELECT COUNT(*) expired_sessions
FROM wp_woocommerce_sessions
WHERE session_expiry < UNIX_TIMESTAMP();
```

- jobهای complete/canceled قدیمی با retention 30 روز و batch کوچک توسط ابزار رسمی پاک شوند.
- `rahbar-crm-connector` یک schedule هر دقیقه دارد. WP-Cron روی request کاربر نباید scheduler اصلی باشد. `DISABLE_WP_CRON=true` و system cron هر دقیقه با lock اجرا شود.
- poll هر دقیقه باید distributed lock، timeout کوتاه، pagination، backoff تصاعدی و idempotency key داشته باشد.
- queue lag، failure count و duration metric شوند.
- Woo sessionهای منقضی طبق scheduled cleanup پاک شوند؛ session table را دستی truncate نکنید.

### 5.6 جداول log/analytics

در dump جداول `wp_itsec_logs`, `wp_rank_math_404_logs`, login/OTP logs، SMS logs، Elementor submissions/actions، Action Scheduler logs و Woo logs وجود دارد. برای هرکدام:

| نوع داده | retention پیشنهادی | ملاحظه |
|---|---:|---|
| debug/404 خام | 14–30 روز | bot traffic را aggregate کنید |
| OTP/login attempt | 30–90 روز | IP/موبایل داده شخصی است؛ hash/minimize |
| scheduler operational log | 30 روز | failureها به issue/metric تبدیل شوند |
| payment/order audit | طبق الزام مالی/حقوقی | حذف خودکار بدون تأیید مالی ممنوع |
| Elementor submission | طبق هدف فرم و رضایت کاربر | export/CRM sync و privacy policy |

پاک‌سازی با batch مثلاً 1000–5000 ردیف در ساعات کم‌بار انجام شود تا lock/replication lag ایجاد نشود.

### 5.7 ایندکس و query optimization

ایندکس عمومی پیشنهادی بدون slow query evidence اضافه نکنید. روند صحیح:

1. slow query log با threshold اولیه 1s و `log_queries_not_using_indexes` محدود فعال شود.
2. 10 query پرتکرار بر اساس total time انتخاب شوند.
3. برای هر query، `EXPLAIN ANALYZE` روی staging و حجم مشابه production ثبت شود.
4. query اصلاح یا ایندکس مرکب مطابق ترتیب equality/range/order طراحی شود.
5. write amplification و حجم index اندازه‌گیری شود.
6. migration online و rollback index تعریف شود.

روی `wp_postmeta`، index طولانی روی `meta_value` معمولاً راه‌حل خوبی نیست. داده‌ای که مرتب filter/sort می‌شود بهتر است lookup table typed داشته باشد. از `SELECT *`، query بدون limit، leading wildcard و loopهای N+1 پرهیز شود.

### 5.8 تنظیم MySQL

- InnoDB برای همه جدول‌های فعال؛ charset/collation سازگار `utf8mb4`؛
- buffer pool بر اساس RAM اختصاصی DB و working set، نه عدد ثابت اینترنتی؛
- max_connections بر اساس PHP worker و pool واقعی؛ اتصال بیش‌ازحد باعث thrashing می‌شود؛
- tmp table، sort merge، buffer hit، lock wait، deadlock و disk latency مانیتور شوند؛
- backup روزانه + binlog/PITR و restore drill فصلی؛
- DB user وردپرس فقط privilege لازم و دسترسی شبکه محدود داشته باشد.

## 6. بک‌اند و کد PHP

### 6.1 افزونه‌های اختصاصی؛ اولویت بازبینی

1. `rahbar-crm-connector`: cron یک‌دقیقه‌ای، timeout، lock، retry، pagination، جلوگیری از duplicate sync و عدم اجرای HTTP در request اصلی.
2. درگاه Zibal: idempotency و صحت callback، timeout، logging امن، سازگاری HPOS.
3. `SMSIRApp`: فایل action بزرگ و hookهای متعدد برای Gravity Forms/Contact Form 7/Digits/WooCommerce دارد. فقط integrationهای واقعاً نصب/فعال باید hook شوند. تماس SMS در checkout/order hook به queue منتقل شود تا response کاربر منتظر API بیرونی نماند.
4. `spotplayer`: خطای فعال خط 67 را با null/error guard و تست response رفع کنید؛ call خارجی نباید fatal بدهد.
5. `rubika-bot.php`: secret validation، محدودیت body، JSON validation، timeout و حذف payload logging.
6. `loginx` و `loginx1`: نسخه authoritative را تعیین، داده/optionها را migrate و دیگری را حذف کنید.
7. `mu-plugins/astra.php`: چون update transient پوسته را تغییر می‌دهد، منبع و مجوز update و اثر امنیتی آن مستند شود. suppress کردن update می‌تواند نسخه آسیب‌پذیر را پنهان کند.

### 6.2 استاندارد کدنویسی و معماری

- کد اختصاصی در Git واقعی نگهداری شود؛ در بررسی حاضر `.git` قابل استفاده به‌عنوان repository نبود.
- secret، zip افزونه و artifact build وارد source control نشود.
- PHP_CodeSniffer با WordPress Coding Standards، PHPStan سطح تدریجی و lint PHP در CI اجرا شود.
- همه ورودی‌ها sanitize/validate و همه خروجی‌ها context-aware escape شوند.
- queryها `$wpdb->prepare()` و capability/nonce برای admin/AJAX الزامی باشد.
- REST route باید `permission_callback` واقعی داشته باشد.
- external API از adapter مشترک با timeout connect/read، retry فقط برای عملیات idempotent، circuit breaker و correlation id استفاده کند.
- در hookهای request، شبکه و loop حجیم ممنوع؛ کار به Action Scheduler سپرده شود.
- cache key نسخه و namespace داشته باشد و invalidation روی تغییر محصول/قیمت/موجودی مشخص باشد.

### 6.3 حذف N+1 و کنترل query

در template/listها ابتدا IDها جمع، meta/term/cache با API وردپرس prime و سپس render شود. برای هر URL بودجه query تعریف کنید. Query Monitor فقط در staging و برای نقش admin استفاده شود؛ روی production عمومی overhead دارد.

### 6.4 ارتقای PHP

1. staging مشابه production بسازید.
2. test matrix با PHP 8.2، سپس 8.3/8.4 اجرا کنید؛ افزونه‌های اختصاصی و ionCube compatibility بررسی شود.
3. deprecationها را با log مجزا رفع کنید.
4. load test و checkout smoke test اجرا کنید.
5. production را canary/maintenance window با rollback به image قبلی ارتقا دهید.

تنظیم پایه پیشنهادی، پس از محاسبه workload: OPcache فعال، `validate_timestamps` متناسب با deploy، realpath cache کافی، memory_limit کنترل‌شده. بالا بردن کور memory limit درمان memory leak نیست.

## 7. کش، CDN و وب‌سرور

### 7.1 یک مالک برای هر قابلیت

| قابلیت | مالک پیشنهادی | نکته |
|---|---|---|
| Full-page cache | LiteSpeed Cache، فقط اگر سرور واقعاً LiteSpeed است | در غیر این صورت FastCGI/Varnish/CDN |
| Object cache | Redis persistent | Docket Cache فقط با benchmark و محدودیت inode |
| asset delay/defer/remove unused CSS | Perfmatters یا LiteSpeed، یکی | دو ابزار هم‌زمان ممنوع |
| image lazy-load | فقط یک ابزار | تصویر LCP lazy نشود |
| browser cache/compression | vhost/CDN | headerهای تکراری حذف شوند |
| CDN edge cache | CDN | purge دقیق روی publish/update |

وجود cache فایل Perfmatters و Docket data اثبات فعال بودن تنظیم خاص نیست؛ از UI/drop-in/header راستی‌آزمایی شود.

### 7.2 قواعد bypass حیاتی

هیچ full-page cache برای cart، checkout، My Account، callback پرداخت، REST/AJAX پویا، preview و کاربران دارای cookie سبد/ورود نباشد. cache vary باید currency/language/device را فقط در صورت نیاز واقعی لحاظ کند؛ vary زیاد hit ratio را نابود می‌کند.

تست اجباری:

- افزودن/حذف کالا و mini-cart؛
- coupon، موجودی آخرین کالا و هم‌زمانی دو خریدار؛
- login/logout و OTP؛
- پرداخت موفق/ناموفق/بازگشت تکراری؛
- قیمت کاربر واردشده یا wallet؛
- purge محصول، دسته و صفحه اصلی بعد از تغییر قیمت/موجودی.

### 7.3 Redis object cache

اگر چند worker/instance وجود دارد، Redis از file object cache قابل پیش‌بینی‌تر است. memory policy، namespace محیط، TTL، maxmemory و monitoring hit/miss/eviction تنظیم شود. Redis نباید محل durable session/order باشد. هنگام deploy schema-changing، cache version bump یا flush کنترل‌شده انجام شود.

### 7.4 HTTP و CDN

- Brotli در edge و gzip fallback؛ HTTP/2 یا HTTP/3؛ TLS 1.2+؛
- static assets با filename hash: `Cache-Control: public,max-age=31536000,immutable`؛ HTML TTL کوتاه‌تر و purge event-driven؛
- security headers پس از report-only test: HSTS، CSP، X-Content-Type-Options، Referrer-Policy، Permissions-Policy؛
- origin فقط از CDN یا شبکه مدیریت قابل دسترسی باشد در صورت امکان؛
- rate limit برای login, OTP, XML-RPC, REST حساس و bot endpoint.

## 8. فرانت‌اند و Core Web Vitals

### 8.1 بودجه عملکرد

برای موبایل mid-tier روی 4G:

- JS اولیه gzip زیر 200KB هدف‌گذاری شود؛
- CSS critical کوچک و کل CSS صفحه زیر 100KB؛
- تصویر hero ترجیحاً زیر 150KB و ابعاد responsive؛
- حداکثر 2 خانواده/weight فونت critical؛
- third-party script فقط با مالک، هدف و budget.

این اعداد guardrail اولیه‌اند و با baseline واقعی اصلاح می‌شوند.

### 8.2 Elementor

1. templateهای تکراری و nested container عمیق را inventory کنید.
2. DOM size صفحات کلیدی، widget count و global style را کاهش دهید.
3. addon/widgetهای بلااستفاده disable شوند.
4. CSS/asset regeneration بعد از تغییر و purge هماهنگ انجام شود.
5. خطاهای theme-builder condition مربوط به post type حذف‌شده با پاک‌سازی condition از template حل شود، نه suppress warning.
6. header/footer و hero را ساده نگه دارید؛ slider بالای fold معمولاً LCP و JS را بدتر می‌کند.

### 8.3 تصویر و رسانه

uploads شامل تقریباً 141MB WebP، 83MB JPG، 93MB ZIP، 66MB MP3 و 51MB MP4 است.

- تصاویر بزرگ‌تر از اندازه نمایش resize و thumbnailهای واقعی تولید شوند؛
- AVIF/WebP با fallback و quality visual test؛
- `srcset/sizes` صحیح؛ width/height برای حذف CLS؛
- تصویر LCP با `fetchpriority=high` و preload محدود، بدون lazy-load؛
- تصاویر زیر fold lazy؛
- MP3/MP4/ZIP به object storage/CDN، range request و signed URL برای فایل خصوصی؛
- thumbnailهای orphan فقط پس از dry-run و backup حذف شوند؛ Media Cleaner مستقیم روی production اجرا نشود.

### 8.4 JavaScript، CSS و فونت

- با coverage و waterfall تعیین کنید چه assetی در هر template لازم است؛ dequeue سراسری بدون تست نکنید.
- اسکریپت chat/analytics/marketing بعد از consent و interaction یا idle load شود.
- jQuery migration فقط بعد از dependency audit.
- minify معمولاً سود کوچک دارد؛ حذف و code splitting مهم‌تر است.
- فونت‌ها self-host، subset فارسی لازم، WOFF2، `font-display: swap/optional`؛ preload فقط فونت واقعاً above-fold.
- unused CSS ابزار performance روی همه templateها، حالت login/cart و responsive regression تست شود.

## 9. امنیت و حریم خصوصی

### 9.1 hardening

- core/plugin/theme فقط از منبع معتبر و با update SLA؛ zipهای نصب از production حذف؛
- فقط یک security/WAF owner؛ ruleهای Kadence با CDN WAF تداخل نداشته باشد؛
- MFA برای admin، حداقل دسترسی، حذف adminهای بلااستفاده و session revoke؛
- file editor غیرفعال است و حفظ شود؛ در production نصب/آپدیت از dashboard نیز در صورت pipeline مناسب محدود شود؛
- XML-RPC اگر کاربرد ندارد در edge مسدود؛ application passwordها inventory؛
- permission فایل‌ها حداقلی و PHP execution در uploads مسدود بماند؛
- daily malware/integrity scan با baseline رسمی هسته؛
- dependency vulnerability scan و SBOM افزونه‌های اختصاصی.

### 9.2 داده شخصی

موبایل، OTP، IP، پیام فرم، تراکنش کیف پول و payload bot داده حساس‌اند. data map، purpose، retention، دسترسی، export/delete workflow و encryption تعریف شود. در logها موبایل mask و token حذف شود. backup نیز همان سطح حفاظت production را لازم دارد.

### 9.3 کنترل افزونه‌ها

برای هر افزونه یک ردیف inventory: owner، business purpose، active/inactive، نسخه، منبع license، داده/جدول، hook مهم، SLA update و جایگزین. افزونه غیرفعال و بدون برنامه حذف شود، نه فقط deactivate.

## 10. Cron، صف و integrationهای خارجی

معماری هدف:

```text
درخواست کاربر -> ثبت عملیات محلی کوتاه -> enqueue job -> پاسخ سریع
                                          |
                                          v
                                  worker + retry/backoff
                                          |
                              SMS / CRM / Bot / وب‌سرویس
```

- job payload فقط ID و داده ضروری، نه object serialized بزرگ؛
- unique key برای جلوگیری از duplicate؛
- retry روی timeout/5xx با exponential backoff و jitter؛ 4xx معمولاً retry نشود؛
- dead-letter/failed queue و دکمه replay امن؛
- timeout اتصال 2–3s و کل درخواست متناسب با سرویس؛
- circuit breaker هنگام outage سرویس بیرونی؛
- health metric شامل latency، success rate، retry و oldest pending؛
- پردازش SMS/CRM نباید transaction سفارش را باز نگه دارد.

## 11. تست و تضمین کیفیت

### 11.1 هرم تست

- unit: محاسبه مبلغ/اعتبار، mapping status، validation و signature؛
- integration: Woo CRUD/HPOS، DB migration، API adapter با mock server؛
- end-to-end: login OTP، add-to-cart، checkout موفق/ناموفق، wallet، دانلود، refund، callback تکراری؛
- visual regression: صفحات Elementor در mobile/tablet/desktop؛
- load: browse cache hit/miss، product search، cart و checkout با نسبت واقعی؛
- security: SAST، dependency scan، secret scan، DAST staging.

### 11.2 CI/CD

Pipeline حداقل:

1. secret scan و file policy (رد کردن sql/log/zip بزرگ)؛
2. PHP lint، coding standard و static analysis؛
3. unit/integration؛
4. build artifact immutable؛
5. deploy staging و smoke/E2E؛
6. backup/DB migration با rollback؛
7. canary production، health check و auto rollback بر اساس 5xx/latency.

config و کد بین محیط‌ها یکسان و فقط secret/environment متفاوت باشد. ویرایش مستقیم production ممنوع و تغییرات `.htaccess` تولیدشده مستند شوند.

## 12. مانیتورینگ، مشاهده‌پذیری و ظرفیت

### 12.1 داشبوردها

- Web: request rate، p50/p95/p99 latency، status code، PHP worker saturation؛
- DB: QPS، slow query، buffer pool، connection، lock/deadlock، disk latency؛
- Cache: edge/page/object hit ratio، eviction، purge؛
- Woo: checkout conversion، payment failure by gateway، order creation latency؛
- Queue: pending/failed/oldest/duration by hook؛
- External API: latency/error/retry by provider؛
- Host: CPU، RAM، disk usage/inode، IOPS، network.

### 12.2 alert و SLO

alert باید actionable باشد: 5xx spike، checkout failure، queue lag، disk >85%، DB connection saturation و certificate expiry. برای هر alert runbook شامل owner، تشخیص، mitigation و rollback نوشته شود. uptime صرف برای فروشگاه کافی نیست؛ synthetic checkout بدون پرداخت واقعی لازم است.

## 13. بکاپ و بازیابی

- قانون 3-2-1: سه کپی، دو media، یک کپی offsite؛
- DB روزانه و binlog/PITR؛ uploads incremental؛ code از Git/artifact؛
- backup رمزنگاری، checksum و دسترسی حداقلی؛
- RPO/RTO تعیین شود، مثلاً RPO پانزده دقیقه برای سفارش و RTO یک ساعت؛
- restore drill حداقل فصلی روی محیط جدا؛
- بکاپ‌های داخل document root «بکاپ قابل قبول» نیستند.

## 14. نقشه راه اجرایی اولویت‌بندی‌شده

### فاز 0 — مهار ریسک، 1 تا 2 روز

- [ ] snapshot و restore test اولیه
- [ ] انتقال SQL/zip/log/config backups از web root
- [ ] deny rule و تست HTTP 403/404
- [ ] rotation لاگ و توقف payload logging
- [ ] rotate secretهای بالقوه افشاشده
- [ ] هشدار disk و پاک‌سازی فقط پس از تأیید backup

**خروجی پذیرش:** هیچ فایل حساس از HTTP قابل دریافت نیست؛ رشد لاگ کنترل شده؛ فضای آزاد امن.

### فاز 1 — baseline و تثبیت، هفته 1

- [ ] staging همسان و داده anonymized
- [ ] RUM/APM/slow-query و داشبورد پایه
- [ ] رفع SpotPlayer، unserialize و Elementor errors
- [ ] inventory active plugins/options/tables/cron
- [ ] تست‌های smoke برای login/cart/checkout/payment/CRM

**خروجی پذیرش:** baseline ثبت شده، خطای پرتکرار صفر، rollback تست شده.

### فاز 2 — دیتابیس و background jobs، هفته 2 تا 3

- [ ] autoload زیر کنترل و orphanها quarantine
- [ ] retention log tables و cleanup batch
- [ ] Action Scheduler backlog و Woo sessions پاک‌سازی کنترل‌شده
- [ ] system cron + lock، انتقال SMS/CRM به queue
- [ ] HPOS compatibility و sync audit
- [ ] 10 slow query اول با EXPLAIN ANALYZE اصلاح

**خروجی پذیرش:** کاهش DB total time، queue lag در SLO، بدون اختلاف سفارش.

### فاز 3 — cache و frontend، هفته 3 تا 5

- [ ] ماتریس مالکیت LiteSpeed/Perfmatters/Object Cache
- [ ] حذف تنظیمات overlap و تست bypass ووکامرس
- [ ] Redis/CDN بر اساس benchmark
- [ ] بهینه‌سازی 10 template پرترافیک Elementor
- [ ] تصاویر responsive و انتقال فایل سنگین به object storage
- [ ] کاهش third-party/JS/CSS/font بر اساس budget

**خروجی پذیرش:** CWV و TTFB هدف، cache hit >90%، صفر regression checkout.

### فاز 4 — پلتفرم و تحویل، هفته 5 تا 7

- [ ] Git/CI/CD و artifact immutable
- [ ] PHP 8.3/8.4 compatibility و canary upgrade
- [ ] تست خودکار، load test و security scan
- [ ] backup/PITR/restore drill
- [ ] SLO، alert و runbook

**خروجی پذیرش:** deploy تکرارپذیر، rollback واقعی، restore موفق و SLO قابل مشاهده.

### فاز 5 — بهبود مستمر، ماهانه

- بررسی plugin/theme/core update؛
- بازبینی top slow transactions و queryها؛
- بررسی budget فرانت‌اند و CWV؛
- پاک‌سازی طبق retention؛
- capacity forecast و هزینه CDN/storage؛
- restore و incident game day دوره‌ای.

## 15. کارهایی که نباید انجام شوند

- پاک‌سازی مستقیم production بدون backup و dry-run؛
- افزودن index از روی حدس یا نصب افزونه «database optimizer» و اجرای همه گزینه‌ها؛
- فعال کردن هم‌زمان minify/defer/lazy-load در LiteSpeed و Perfmatters؛
- cache کردن cart/checkout/account برای افزایش score؛
- ویرایش core وردپرس یا فایل vendor؛
- search/replace متنی روی serialized data؛
- ارتقای هم‌زمان PHP، افزونه‌ها، cache و schema بدون مرحله و rollback؛
- سنجش موفقیت فقط با یک Lighthouse desktop؛
- نگهداری backup/log در public_html؛
- حذف جدول افزونه صرفاً چون پوشه افزونه فعلاً وجود ندارد.

## 16. چک‌لیست Definition of Done نهایی

پروژه زمانی «کامل بهینه» تلقی می‌شود که:

- [ ] هیچ secret، dump، backup یا log عمومی وجود نداشته باشد؛
- [ ] لاگ‌ها bounded، ساختاریافته و فاقد داده حساس باشند؛
- [ ] صفر fatal/warning تکرارشونده در مسیرهای اصلی وجود داشته باشد؛
- [ ] Core Web Vitals واقعی کاربران در محدوده good باشد؛
- [ ] p95 latency، 5xx، cache hit و queue lag SLO داشته باشند؛
- [ ] checkout، OTP، wallet، payment callback و CRM تست خودکار داشته باشند؛
- [ ] دیتابیس بر اساس slow query evidence، autoload و retention بهینه شده باشد؛
- [ ] HPOS و همه integrationهای سفارش سازگار و بدون dual-write mismatch باشند؛
- [ ] full-page/object/CDN cache مالک و invalidation مشخص داشته باشد؛
- [ ] deploy و rollback بدون ویرایش دستی production انجام شود؛
- [ ] backup رمزنگاری‌شده و restore آزمایش‌شده باشد؛
- [ ] افزونه غیرفعال/تکراری و artifact نصب در production باقی نماند؛
- [ ] PHP پشتیبانی‌شده و dependencyها دارای SLA update باشند؛
- [ ] runbook حادثه، owner و داشبورد عملیاتی موجود باشد.

## 17. اولویت ده اقدام بعدی تیم

1. قرنطینه فایل‌های SQL/ZIP/LOG و rotate secretها.
2. log rotation و حذف logging خام Rubika.
3. ساخت staging و ثبت baseline APM/RUM/slow query.
4. رفع سه خطای فعال unserialize، Elementor و SpotPlayer.
5. استخراج active plugin/cron/autoload/table-size از DB زنده.
6. تعیین تکلیف `loginx` در برابر `loginx1` و افزونه/جدول‌های orphan.
7. system cron و صف‌محور کردن CRM/SMS.
8. تفکیک مسئولیت LiteSpeed، Perfmatters و object cache.
9. audit HPOS و تست end-to-end سفارش/پرداخت/کیف پول.
10. بهینه‌سازی templateهای پرترافیک و رسانه بر اساس RUM و waterfall.

این ترتیب بیشترین کاهش ریسک و بیشترین بازده را می‌دهد: ابتدا جلوی افشا و رشد کنترل‌نشده گرفته می‌شود، سپس با داده واقعی bottleneck حذف می‌شود، و در پایان performance پایدار با تست، مانیتورینگ و فرآیند تحویل حفظ خواهد شد.
