# دفترچه اجرای بهینه سازی کوئری و لود سایت راهبر حساب

تاریخ شروع: 1405/05/04 (2026-07-26)  
محیط بررسی: لوکال، `C:\laragon\www\lastrahbar`  
هدف: کاهش تعداد کوئری ها و زمان لود صفحه اول، سپس تعمیم مرحله ای به صفحات مهم دیگر، و ثبت دقیق کارها برای اجرای کنترل شده روی هاست.

## اصول اجرا

1. هر تغییر قبل از اجرا روی هاست، ابتدا روی لوکال یا staging سنجیده شود.
2. قبل از هر تغییر دیتابیس یا تنظیمات افزونه، بکاپ قابل restore گرفته شود.
3. برای هر اقدام، وضعیت قبل، تغییر انجام شده، نتیجه اندازه گیری و روش rollback ثبت شود.
4. مسیرهای حساس فروشگاه، ورود، پنل کاربری، پرداخت، OTP و callback نباید full-page cache کورکورانه شوند.
5. معیار موفقیت فقط حس سریع تر شدن نیست؛ تعداد کوئری، زمان DB، TTFB، cache status و نبود خطا باید ثبت شود.

## مسیرهای هدف

| اولویت | مسیر | هدف بررسی |
|---:|---|---|
| 1 | `/lastrahbar/` | صفحه اول و مهم ترین مسیر عمومی |
| 2 | `/lastrahbar/tax-consulting-services/lan-pricingoffancialprojects/` | صفحه پروژه/قیمت گذاری پروژه های مالی |
| 3 | صفحات محصول مهم | حفظ فروش و پرداخت بدون ریسک |
| 4 | صفحات خدمات و landingها | کاهش کوئری و سبک سازی اجزای مشترک |

## Baseline اولیه

### صفحه پروژه قیمت گذاری مالی

تاریخ اندازه گیری: 1405/05/04 (2026-07-26)  
مسیر صحیح:

```text
/lastrahbar/tax-consulting-services/lan-pricingoffancialprojects/
```

یافته ها:

| شاخص | مقدار مشاهده شده |
|---|---:|
| HTTP status | 200 |
| HTML خروجی | حدود 173KB |
| تعداد کوئری warm | حدود 298 تا 304 |
| زمان DB warm | حدود 284 تا 314ms |
| Elementor widgets خود صفحه | `animated-headline` و `form` |
| اندازه `_elementor_data` صفحه | حدود 13KB |
| اندازه `_elementor_element_cache` صفحه | حدود 34KB |

تحلیل:

- خود محتوای صفحه سبک است و مشکل اصلی از طراحی داخلی همین صفحه نیست.
- بار اصلی از bootstrap وردپرس، افزونه ها، هدر/فوتر عمومی، WooCommerce، Elementor Pro و Kadence Security می آید.
- در هر request چندین write روی `wp_options` دیده شد.
- مهم ترین نشانه غیرعادی: اجرای تکراری query شبیه زیر روی request عمومی:

```sql
ALTER TABLE wp_itsec_geolocation_cache
CHANGE COLUMN `location_credit` location_credit varchar(255) NOT NULL
```

- queryهای `itsec-lock-scheduling` و lockهای Kadence/Better WP Security نیز چندین بار در هر request اجرا شدند.

### صفحه اول

تاریخ اندازه گیری: 1405/05/04 (2026-07-26)

| شاخص | مقدار مشاهده شده |
|---|---:|
| مسیر | `/lastrahbar/` |
| HTTP status | 200 |
| HTML خروجی | حدود 652KB |
| تعداد کوئری | حدود 442 |
| زمان DB | حدود 604ms در اجرای مشاهده شده |

تحلیل اولیه:

- صفحه اول هم از نظر HTML و هم تعداد کوئری سنگین تر از صفحه پروژه است.
- تعداد زیاد queryهای post/postmeta نشان می دهد صفحه اول چندین لیست/ویجت/اجزای Elementor و احتمالاً محصول/پست را بارگذاری می کند.
- هدر، فوتر و اجزای مشترک روی همه صفحات اثر دارند و باید جداگانه سبک شوند.

## اولویت های بهینه سازی

### فاز 1: حذف نویز و کارهای دیتابیسی غیرعادی در هر request

هدف: قبل از cache و frontend tuning، کاری کنیم هر request عمومی schema migration، lock storm یا updateهای غیرضروری انجام ندهد.

کارهای پیشنهادی:

1. بررسی وضعیت Kadence/Better WP Security و کامل شدن migration/schema.
2. بررسی جدول `wp_itsec_geolocation_cache` و علت اجرای `ALTER TABLE` تکراری.
3. بررسی lockهای `itsec-lock-scheduling` و scheduler داخلی افزونه امنیتی.
4. تست بعد از اصلاح: صفحه پروژه و صفحه اول باید بدون `ALTER TABLE` و بدون lock storm لود شوند.

معیار پذیرش:

- query تکراری `ALTER TABLE wp_itsec_geolocation_cache` در request عمومی صفر شود.
- writeهای `itsec-lock-*` به شکل محسوس کاهش پیدا کند.
- تعداد کوئری صفحه پروژه از حدود 300 به سطح پایین تر و پایدارتر برسد.

Rollback:

- قبل از هر تغییر تنظیمات Kadence، export تنظیمات افزونه و بکاپ دیتابیس گرفته شود.
- اگر اختلال ورود/امنیت/فایروال رخ داد، تنظیمات قبلی restore شود.

### فاز 2: سبک سازی صفحه اول

هدف: کاهش HTML، تعداد queryهای Elementor/postmeta و بار ویجت های لیستی.

کارهای پیشنهادی:

1. فهرست کردن widgetهای Elementor صفحه اول.
2. شناسایی ویجت هایی که لیست محصول/پست/دوره/نظر/اسلایدر می سازند.
3. محدود کردن تعداد آیتم ها، غیرفعال کردن metadata غیرلازم، و حذف queryهای تکراری.
4. بررسی lazy loading و cache برای بخش های غیرپویا.
5. سنجش دوباره تعداد کوئری و HTML خروجی.

معیار پذیرش اولیه:

- تعداد query صفحه اول به شکل مرحله ای کاهش پیدا کند.
- HTML خروجی صفحه اول از حدود 652KB کمتر شود.
- TTFB cache-hit عمومی قابل قبول شود.

### فاز 3: cache کنترل شده

هدف: مسیرهای عمومی cache شوند، مسیرهای پویا آسیب نبینند.

مسیرهای قابل cache:

- صفحه اول
- landingها
- صفحات خدمات
- مقالات و آرشیوهای عمومی

مسیرهایی که باید با احتیاط یا exclude شوند:

- cart
- checkout
- my-account
- callback پرداخت
- OTP/login
- endpointهای CRM و webhook

معیار پذیرش:

- cache status برای صفحات عمومی hit شود.
- فرم ها و مسیرهای خرید/ورود بدون اختلال کار کنند.

## لاگ اقدامات

### 1405/05/04 - ایجاد دفترچه اجرا

اقدام:

- این فایل ایجاد شد تا از این مرحله به بعد همه تصمیم ها، اندازه گیری ها، تغییرات و دستورالعمل های قابل اجرا روی هاست ثبت شوند.

نتیجه:

- مسیر سند:

```text
docs/QUERY-AND-PERFORMANCE-OPTIMIZATION-LOG-FA.md
```

اقدام بعدی:

- شروع فاز 1 با بررسی دقیق Kadence/Better WP Security و queryهای `itsec-*`.

### 1405/05/04 - اصلاح loop ارتقای Kadence/Better WP Security روی لوکال

اقدام:

- مسیر upgrade افزونه Kadence/Better WP Security بررسی شد.
- در کد افزونه، build فعلی `4130` بود:

```text
ITSEC_Core::get_plugin_build() = 4130
```

- مقدار ذخیره شده در option `itsec-storage` هنوز `4128` بود:

```text
ITSEC_Core::get_saved_plugin_build(false) = 4128
```

- جدول `wp_itsec_geolocation_cache` بررسی شد و schema آن با schema مورد انتظار افزونه همخوان بود:

```text
location_credit varchar(255) NOT NULL
```

- بنابراین اجرای تکراری `ALTER TABLE` ناشی از نیاز واقعی جدول نبود؛ افزونه به خاطر عقب ماندن build ذخیره شده، روی هر request وارد مسیر upgrade می شد.

تغییر لوکال:

- قبل از تغییر، مقدار کامل option `itsec-storage` در جدول داخلی زیر بکاپ شد:

```text
wp_codex_option_backups
```

- رکورد بکاپ:

```text
backup_id = 1
note = before itsec build 4128 to 4130 local optimization
```

- سپس فقط مقدار `global.build` داخل `itsec-storage` از `4128` به `4130` تغییر کرد.

نکته امنیتی:

- محتوای کامل `itsec-storage` در این سند ثبت نشد چون شامل secret و تنظیمات حساس افزونه امنیتی است.

نتیجه بعد از تغییر:

```text
plugin_build = 4130
saved_build  = 4130
```

اندازه گیری بعد از تغییر:

| مسیر | قبل | بعد | نتیجه |
|---|---:|---:|---|
| صفحه پروژه مالی - تعداد کوئری | حدود 298 تا 304 | 206 | کاهش حدود 31 درصد |
| صفحه پروژه مالی - زمان DB | حدود 284 تا 314ms | 141.63ms | کاهش محسوس |
| صفحه اول - تعداد کوئری | حدود 442 | 371 | کاهش حدود 16 درصد |
| صفحه اول - زمان DB | حدود 604ms | 257.95ms | کاهش محسوس |

یافته مهم:

- query تکراری زیر بعد از اصلاح در خروجی audit دیده نشد:

```sql
ALTER TABLE wp_itsec_geolocation_cache
CHANGE COLUMN `location_credit` location_credit varchar(255) NOT NULL
```

- lockهای `itsec-lock-scheduling` حذف شدند.
- هنوز یک lock سبک تر با نام `itsec-lock-cron_test_fail_safe` دیده می شود که نسبت به وضعیت قبل کم اثرتر است.

ابزار اضافه شده برای اندازه گیری:

```text
docs/tools/query-audit.php
```

نمونه اجرا:

```bash
php -d display_errors=0 -d error_reporting=22527 docs/tools/query-audit.php /lastrahbar/
php -d display_errors=0 -d error_reporting=22527 docs/tools/query-audit.php /lastrahbar/tax-consulting-services/lan-pricingoffancialprojects/
```

Rollback لوکال:

1. مقدار بکاپ شده `itsec-storage` از جدول `wp_codex_option_backups` با `backup_id=1` خوانده شود.
2. همان مقدار به option `itsec-storage` برگردانده شود.
3. صفحه پروژه و صفحه اول دوباره audit شوند.

دستورالعمل اجرای مشابه روی هاست:

1. قبل از هر کار، بکاپ کامل دیتابیس گرفته و restore آن تست شود.
2. مقدار build فعلی و ذخیره شده افزونه بررسی شود.
3. اگر plugin build و saved build اختلاف داشتند و schema جدول ها درست بود، ابتدا از option `itsec-storage` خروجی امن گرفته شود.
4. فقط پس از تایید، `global.build` به build فعلی افزونه تغییر کند.
5. صفحه اول و صفحه پروژه با Query Monitor یا ابزار مشابه قبل/بعد سنجیده شوند.

اقدام بعدی:

- شروع فاز 2: شناسایی ویجت ها و queryهای سنگین صفحه اول.

### 1405/05/04 - سبک سازی مرحله اول carouselهای صفحه اول روی لوکال

اقدام:

- ویجت های Elementor صفحه اول، هدر و فوتر شمارش شدند.

خلاصه صفحه اول:

```text
Post ID: 1271
29x heading
14x icon-box
7x icon
7x button
6x image
3x loop-carousel
3x icon-list
3x video
1x image-carousel
```

خلاصه هدر:

```text
Post ID: 24340
2x search
2x nav-menu
1x woocommerce-menu-cart
```

خلاصه فوتر:

```text
Post ID: 24423
16x heading
8x icon
6x icon-box
```

یافته:

- صفحه اول سه `loop-carousel` دارد.
- یک carousel مربوط به `qa` با `posts_per_page=20` بود.
- یک carousel محصول عمومی با `posts_per_page=50` بود.
- چون carousel در هر نما `slides_to_show=4` دارد، کشیدن 20 و 50 آیتم برای صفحه اول بیش از نیاز اولیه است.

تغییر لوکال:

- قبل از تغییر، مقدار `_elementor_data` صفحه اول در جدول داخلی زیر بکاپ شد:

```text
wp_codex_postmeta_backups
```

- رکورد بکاپ:

```text
backup_id = 1
post_id = 1271
meta_key = _elementor_data
note = before homepage carousel posts_per_page 20-to-8 and 50-to-12
```

- مقدار carousel پرسش و پاسخ تغییر کرد:

```text
posts_per_page: 20 -> 8
```

- مقدار carousel محصول عمومی تغییر کرد:

```text
posts_per_page: 50 -> 12
```

- cacheهای Elementor مربوط به صفحه اول حذف شدند تا خروجی دوباره ساخته شود:

```text
_elementor_element_cache
_elementor_css
_elementor_page_assets
```

تایید تنظیمات بعد از تغییر:

```text
Widget ec2ffe4 (loop-carousel): posts_per_page = 8
Widget e3b8112 (loop-carousel): posts_per_page = 12
```

اندازه گیری بعد از warm شدن مجدد:

| شاخص صفحه اول | قبل از فاز 1 | بعد از اصلاح ITSEC | بعد از اصلاح carouselها |
|---|---:|---:|---:|
| HTML خروجی | حدود 652KB | حدود 652KB | حدود 501KB |
| تعداد کوئری | حدود 442 | 371 | 320 |
| زمان DB | حدود 604ms | 257.95ms | 207.79ms |

اثر تغییر:

- HTML صفحه اول حدود 150KB کمتر شد.
- تعداد کوئری نسبت به بعد از اصلاح ITSEC، 51 کوئری دیگر کمتر شد.
- تعداد کوئری نسبت به baseline اولیه، حدود 122 کوئری کمتر شد.
- زمان DB نسبت به baseline اولیه، حدود 396ms کمتر شد.

queryهای باقی مانده مهم:

```text
96x SELECT option_value FROM wp_options WHERE option_name = ? LIMIT 1
41x SELECT post_id, meta_key, meta_value FROM wp_postmeta WHERE post_id IN (?) ORDER BY meta_id ASC
42x SELECT * FROM wp_posts WHERE ID = ? LIMIT 1
31x SELECT * FROM wp_posts WHERE post_parent = ? AND post_name LIKE ? ... post_type = revision
```

گلوگاه های بعدی:

1. هدر هنوز دو `nav-menu`، دو `search` و یک `woocommerce-menu-cart` دارد.
2. منوی اصلی 27 آیتم `nav_menu_item` را با meta بارگذاری می کند.
3. هنوز حدود 96 option به صورت تک تک خوانده می شوند.
4. queryهای revision lookup به خاطر Elementor/WP autosave و template lookup هنوز زیادند.

Rollback لوکال:

1. مقدار `_elementor_data` مربوط به `post_id=1271` از `wp_codex_postmeta_backups` با `backup_id=1` خوانده شود.
2. همان مقدار به postmeta صفحه اول برگردانده شود.
3. cacheهای Elementor صفحه اول حذف شوند.
4. صفحه اول دوباره audit شود.

دستورالعمل اجرای مشابه روی هاست:

1. قبل از تغییر، از دیتابیس بکاپ کامل گرفته شود.
2. در Elementor صفحه اول، تنظیمات carouselها بررسی شود.
3. تعداد آیتم های carousel پرسش و پاسخ از 20 به 8 کاهش یابد.
4. تعداد آیتم های carousel محصول عمومی از 50 به 12 کاهش یابد.
5. cache Elementor و LiteSpeed پاک شود.
6. صفحه اول با Query Monitor یا ابزار audit سنجیده شود.

اقدام بعدی:

- بررسی هدر، به ویژه `nav-menu`های تکراری، `search`های تکراری و `woocommerce-menu-cart`.

### 1405/05/04 - بررسی وضعیت cache در لوکال

اقدام:

- صفحه اول از مسیر HTTP لوکال بررسی شد:

```text
http://localhost/lastrahbar/
```

نتیجه headerها:

```text
Status: 200
Server: Apache/2.4.66 (Win64) OpenSSL/3.0.18 mod_fcgid/2.3.10-dev
X-Powered-By: PHP/8.1.32
```

یافته:

- در پاسخ لوکال header مربوط به LiteSpeed cache دیده نشد.
- تنظیمات افزونه LiteSpeed Cache در دیتابیس روشن است:

```text
litespeed.conf.cache = 1
litespeed.conf.cache-browser = 1
litespeed.conf.cache-ttl_frontpage = 2592000
litespeed.conf.cache-ttl_pub = 2592000
```

تحلیل:

- چون محیط لوکال روی Apache است، فعال بودن افزونه LiteSpeed Cache الزاماً به معنی page cache واقعی نیست.
- روی هاست باید headerهای واقعی بررسی شوند؛ معیار مهم، وجود cache hit برای صفحات عمومی است.

دستور بررسی پیشنهادی روی هاست:

```bash
curl -I https://rahbarhesab.com/
curl -I https://rahbarhesab.com/tax-consulting-services/lan-pricingoffancialprojects/
```

چیزی که باید دنبال شود:

```text
x-litespeed-cache: hit
یا header معادل cache در CDN/وب سرور
```

اقدام بعدی:

- ادامه سبک سازی PHP/DB در لوکال، چون page cache واقعی در لوکال قابل اتکا نیست.

### 1405/05/04 - بررسی افزونه های فعال و پوشه های مشابه

اقدام:

- فهرست افزونه های فعال از خود وردپرس خوانده شد.

یافته:

- افزونه `loginx/loginx.php` فعال است.
- پوشه `wp-content/plugins/loginx1` روی دیسک وجود دارد اما در فهرست افزونه های فعال نیست.
- بنابراین `loginx1` فعلا در کوئری های frontend نقش مستقیم ندارد.

تحلیل:

- باقی ماندن پوشه افزونه غیرفعال روی production ریسک نگهداری و امنیتی دارد، ولی برای کاهش کوئری صفحه اول اولویت مستقیم نیست.
- حذف یا انتقال آن باید بعد از بکاپ و اطمینان از عدم نیاز انجام شود.

اقدام پیشنهادی روی هاست:

1. در پنل افزونه ها تایید شود که `loginx1` غیرفعال است.
2. قبل از حذف، پوشه و تنظیمات مرتبط بکاپ گرفته شود.
3. اگر هیچ وابستگی یا rollback plan لازم نبود، پوشه غیرفعال از production خارج شود.

اقدام بعدی:

- بررسی امکان سبک سازی هدر، به خصوص تکرار search/nav-menu و اثر `woocommerce-menu-cart` بر cache.

### 1405/05/04 - سبک سازی خواندن optionهای کوچک و پایدار روی لوکال

اقدام:

- ابزار audit تکمیل شد تا هنگام اجرای گزینه `--all-options` برای queryهای خواندن option، وضعیت `autoload` و اندازه تقریبی مقدار option را هم نشان بدهد.
- هدف این بررسی، کاهش queryهای تکی از جدول `wp_options` بود؛ یعنی queryهایی از جنس:

```sql
SELECT option_value FROM wp_options WHERE option_name = ? LIMIT 1
```

یافته قبل از تغییر:

- بعد از اصلاح ITSEC و carouselهای صفحه اول، هنوز حدود `96` خواندن تکی option در صفحه اول دیده می شد.
- بخش قابل توجهی از این خواندن ها مربوط به optionهایی بود که اصلا در دیتابیس وجود نداشتند. برای این موارد option جدید ساخته نشد، چون اضافه کردن default مصنوعی برای optionهای افزونه ها می تواند رفتار افزونه را تغییر بدهد.
- optionهای امنیتی/زمانی/lock مثل `itsec_temp_whitelist_ip` و `itsec-lock-cron_test_fail_safe` دستکاری نشدند، چون ماهیت آن ها پویا است.
- فقط optionهای موجود، کوچک و نسبتا پایدار برای autoload انتخاب شدند.

optionهای تغییر داده شده:

```text
perfmatters_version
wp_parsidate_woocommerce
woocommerce_show_marketplace_suggestions
perfmatters_edd_license_status
loginx_redirect_wclogin
loginx_default_step
ll_rewrite_version
wp_parsidate
antispam_bee
loginx_active
loginx_avatar
loginx_wc_checkout_login_required
loginx_userpass
```

تغییر لوکال:

- قبل از تغییر، مقدار و autoload قبلی این optionها در جدول داخلی زیر بکاپ شد:

```text
wp_codex_option_autoload_backups
```

- تعداد رکورد بکاپ:

```text
13
```

- سپس فقط مقدار ستون `autoload` برای همین 13 option از `off` به `on` تغییر کرد.

نتیجه اندازه autoload بعد از تغییر:

```text
autoload=on   حدود 152.68KB
autoload=yes  حدود 285.17KB
autoload=auto حدود 87.79KB
```

تحلیل:

- افزایش بار autoload محدود و قابل قبول است، چون کل داده های اضافه شده کوچک هستند.
- این تغییر برای optionهای کوچک باعث می شود وردپرس آن ها را همراه optionهای autoload شده بخواند و تعدادی query تکی در هر request حذف شود.
- این کار نباید برای optionهای بزرگ، volatile، transient، lock، session، cart، security nonce/token یا optionهایی با تغییر مداوم انجام شود.

اندازه گیری بعد از تغییر:

| مسیر | قبل از این مرحله | بعد از این مرحله | نتیجه |
|---|---:|---:|---|
| صفحه اول - تعداد query | 320 | 302 | کاهش 18 query |
| صفحه اول - زمان DB | حدود 207.79ms در warm قبلی / 191.37ms در اجرای نزدیک به تغییر | 189.93ms | کاهش کوچک ولی مثبت |
| صفحه پروژه مالی - تعداد query | 206 | 193 | کاهش 13 query |
| صفحه پروژه مالی - زمان DB | حدود 120ms در اجرای گرم قبلی | 117.41ms | کاهش کوچک |

وضعیت queryهای option بعد از تغییر:

```text
صفحه اول: خواندن تکی option از حدود 96 به حدود 82 رسید.
```

Rollback لوکال:

1. جدول `wp_codex_option_autoload_backups` خوانده شود.
2. برای هر `option_name` موجود در این جدول، مقدار ستون `autoload` در `wp_options` به `old_autoload` برگردانده شود.
3. در صورت نیاز، مقدار `option_value` نیز از بکاپ همان جدول قابل بازیابی است، هرچند در این مرحله مقدار optionها تغییر داده نشد.
4. صفحه اول و صفحه پروژه دوباره audit شوند.

دستورالعمل اجرای مشابه روی هاست:

1. ابتدا روی هاست، با Query Monitor یا ابزار audit مشابه، فهرست optionهایی که به صورت تکی خوانده می شوند استخراج شود.
2. optionهایی که وجود ندارند ساخته نشوند، مگر اینکه مستندات همان افزونه صریحا چنین کاری را تایید کند.
3. optionهای volatile/security/transient/lock/session/cache/cart autoload نشوند.
4. فقط optionهای موجود، کوچک و پایدار انتخاب شوند.
5. قبل از تغییر، `option_value` و `autoload` قبلی هر option بکاپ شود.
6. بعد از تغییر، تعداد query، زمان DB و اندازه autoload دوباره اندازه گیری شود.

اقدام بعدی:

- بررسی دقیق تر هدر و منوها؛ چون بعد از کاهش carouselها و optionهای کوچک، بخش قابل توجهی از queryهای باقی مانده مربوط به `wp_posts` و `wp_postmeta` است و احتمالا از منو، قالب های Elementor، attachmentها و loop templateها می آید.

### 1405/05/04 - حذف تلاش تکراری Elementor برای ساخت CSS خالی Design System Sync روی لوکال

اقدام:

- در audit بعد از مرحله autoload، دو query تکراری مربوط به option زیر دیده شد:

```text
_elementor_design_system_sync_css_meta
```

- queryهای مشاهده شده از جنس delete/insert بودند و روی هر request عمومی اجرا می شدند.
- منبع در کد Elementor شناسایی شد:

```text
wp-content/plugins/elementor/modules/design-system-sync/classes/stylesheet-manager.php
wp-content/plugins/elementor/modules/design-system-sync/module.php
wp-content/plugins/elementor/core/files/base.php
```

تحلیل:

- ماژول `design-system-sync` در frontend روی hook `wp_enqueue_scripts` اجرا می شود.
- فایل مورد انتظار این ماژول در لوکال وجود نداشت:

```text
wp-content/uploads/elementor/design-system-sync/design-system-sync.css
```

- پوشه وجود داشت، اما فایل CSS ساخته نشده بود.
- در کد Elementor، اگر محتوای CSS خالی باشد، فایل حذف می شود و meta هم حذف می شود؛ سپس در request بعدی دوباره تلاش ساخت و ثبت meta انجام می شود.
- چون خروجی CSS فعلی خالی است، enqueue کردن این stylesheet در frontend برای وضعیت فعلی سایت فایده عملی ندارد و فقط query/write اضافه می سازد.

تغییر لوکال:

- یک mu-plugin کوچک اضافه شد:

```text
wp-content/mu-plugins/codex-performance.php
```

- این فایل در `elementor/init` فقط در frontend، ماژول Elementor را پیدا می کند و فقط hook زیر را حذف می کند:

```text
wp_enqueue_scripts -> Elementor design-system-sync enqueue_sync_stylesheet
```

- داخل ادمین/ادیتور Elementor دخالتی انجام نمی شود.
- کد افزونه Elementor تغییر داده نشد.

نتیجه اندازه گیری بعد از تغییر:

| مسیر | قبل از این مرحله | بعد از این مرحله | نتیجه |
|---|---:|---:|---|
| صفحه اول - تعداد query | حدود 302 تا 307 | 289 | کاهش حدود 13 تا 18 query |
| صفحه اول - HTML خروجی | 501513 bytes | 501513 bytes | بدون تغییر |
| صفحه اول - زمان DB | حدود 179 تا 190ms در اجراهای نزدیک | 188.8ms | تقریبا هم سطح، با حذف write غیرضروری |
| صفحه پروژه مالی - تعداد query | 193 | 175 | کاهش 18 query |
| صفحه پروژه مالی - HTML خروجی | 173280 bytes | 173280 bytes | بدون تغییر |
| صفحه پروژه مالی - زمان DB | حدود 103 تا 117ms | 106.26ms | تقریبا هم سطح |

یافته مهم:

- queryهای مربوط به `_elementor_design_system_sync_css_meta` بعد از mu-plugin در خروجی audit دیده نشدند.
- فایل `design-system-sync.css` همچنان وجود ندارد، که با خالی بودن خروجی فعلی این ماژول هم خوان است.

Rollback لوکال:

1. فایل زیر حذف یا موقتا تغییر نام داده شود:

```text
wp-content/mu-plugins/codex-performance.php
```

2. صفحه اول و صفحه پروژه دوباره audit شوند.
3. اگر در آینده از قابلیت های v4 design system / variables / global classes در Elementor استفاده شد و نیاز به CSS خروجی این ماژول ایجاد شد، این mu-plugin باید حذف یا شرطی تر شود.

دستورالعمل اجرای مشابه روی هاست:

1. قبل از اعمال روی هاست، بررسی شود آیا فایل زیر روی هاست ساخته می شود یا نه:

```text
wp-content/uploads/elementor/design-system-sync/design-system-sync.css
```

2. اگر فایل وجود دارد و محتوا دارد، این بهینه سازی روی هاست انجام نشود مگر بعد از بررسی کامل ظاهر سایت.
3. اگر فایل وجود ندارد و audit نشان می دهد `_elementor_design_system_sync_css_meta` در هر request delete/insert می شود، همین mu-plugin قابل انتقال است.
4. بعد از انتقال، صفحه اول، صفحه پروژه، یک صفحه محصول و یک صفحه خدمت در موبایل و دسکتاپ بررسی ظاهری شوند.
5. سپس Query Monitor یا ابزار audit برای تایید حذف queryهای `_elementor_design_system_sync_css_meta` اجرا شود.

وضعیت کلی بعد از چهار مرحله:

| مسیر | baseline اولیه | وضعیت فعلی لوکال | کاهش تقریبی |
|---|---:|---:|---:|
| صفحه اول - تعداد query | حدود 442 | 289 | 153 query کمتر |
| صفحه اول - HTML خروجی | حدود 652KB | حدود 501KB | حدود 151KB کمتر |
| صفحه پروژه مالی - تعداد query | حدود 298 تا 304 | 175 | حدود 123 تا 129 query کمتر |
| صفحه پروژه مالی - HTML خروجی | حدود 173KB | حدود 173KB | بدون تغییر محسوس |

اقدام بعدی:

- بررسی queryهای باقی مانده `wp_posts` و `wp_postmeta`، به ویژه مواردی که از منو، loop templateهای Elementor، attachmentها، Rank Math redirect lookup و mini-cart/header می آیند.

### 1405/05/04 - منبع یابی post/postmeta و سبک سازی مرحله دوم carouselهای صفحه اول روی لوکال

اقدام تحلیلی:

- برای شناسایی دقیق تر queryهای `wp_posts` و `wp_postmeta`، ابزار زیر اضافه شد:

```text
docs/tools/query-post-audit.php
```

- این ابزار request frontend را render می کند و IDهای هدف queryهای post/postmeta/revision را به post type و title وصل می کند.
- خروجی نشان داد queryهای اصلی باقی مانده از چند بخش می آیند:

```text
Elementor Pro Nav Menu در هدر
Elementor Loop Builder برای carouselهای محصول و پرسش و پاسخ
attachmentهای مربوط به تصویر محصول/آیکن/SVG
Elementor Pro Preview_Manager و autosave lookup
Rank Math redirection lookup
```

یافته های مهم:

- منوی اصلی یک batch بزرگ برای 27 آیتم `nav_menu_item` دارد، اما تکرار 27باره نبود؛ ابزار قبلی خروجی را به شکلی نشان می داد که ممکن بود گمراه کننده باشد.
- یک تلاش آزمایشی برای خاموش کردن `update_menu_item_cache` روی queryهای `nav_menu_item` انجام شد، اما نتیجه مثبت نداشت و حذف شد.
- queryهای revision/autosave از مسیر زیر می آیند:

```text
ElementorPro\Modules\ThemeBuilder\Classes\Preview_Manager->switch_to_preview_query
Elementor\Core\Documents_Manager->get_doc_or_auto_save
Elementor\Core\Base\Document->get_autosave_id
Elementor\Utils::get_post_autosave
```

- چون این مسیر می تواند روی dynamic tagهای Elementor/Loop Builder اثر داشته باشد، فعلا hookهای Preview_Manager حذف نشدند. این مورد برای فاز بعدی فقط به عنوان کاندیدای پرریسک تر ثبت شد.

ابزارهای اضافه/اصلاح شده:

```text
docs/tools/query-post-audit.php
docs/tools/elementor-update-widget-setting.php
docs/tools/elementor-data-status.php
docs/tools/elementor-restore-postmeta-backup.php
```

حادثه و اصلاح:

- در اولین نسخه ابزار `elementor-update-widget-setting.php`، schema جدول بکاپ موجود اشتباه فرض شده بود.
- جدول موجود ستون های زیر را داشت:

```text
id
backup_created_at
post_id
meta_key
meta_value
note
```

- ابزار ابتدا انتظار ستون های `backup_id` و `created_at` داشت، بنابراین insert بکاپ fail شد.
- همچنین در ذخیره `_elementor_data`، نیاز به `wp_slash` رعایت نشده بود و JSON صفحه اول نامعتبر شد.
- وضعیت نامعتبر بلافاصله شناسایی شد:

```text
_elementor_data JSON valid: no
HTML صفحه اول به شکل غیرواقعی تا حدود 269KB کم شده بود
```

- برای اصلاح، از بکاپ معتبر قبلی restore انجام شد:

```text
wp_codex_postmeta_backups
backup_id/id = 1
note = before homepage carousel posts_per_page 20-to-8 and 50-to-12
```

- بعد از restore:

```text
_elementor_data JSON valid: yes
posts_per_pageها به وضعیت بکاپ سالم برگشتند: 20 و 50
```

- سپس ابزار update اصلاح شد تا:

```text
با schema موجود جدول بکاپ سازگار باشد
اگر بکاپ ثبت نشد، عملیات update را abort کند
برای ذخیره JSON از wp_slash استفاده کند
```

تغییر نهایی لوکال:

- پس از اصلاح ابزار، دو تغییر با بکاپ سالم انجام شد:

```text
Widget ec2ffe4 / loop-carousel / qa:
posts_per_page: 20 -> 8
backup id = 2
note = before homepage qa carousel posts_per_page 20-to-8 reapplied

Widget e3b8112 / loop-carousel / product:
posts_per_page: 50 -> 8
backup id = 3
note = before homepage product carousel posts_per_page 50-to-8 reapplied
```

- وضعیت تایید شده بعد از تغییر:

```text
_elementor_data bytes: 106262
JSON valid: yes
Widget ec2ffe4 posts_per_page = 8
Widget e3b8112 posts_per_page = 8
```

اندازه گیری بعد از warm شدن cache:

| شاخص صفحه اول | قبل از این مرحله | بعد از این مرحله |
|---|---:|---:|
| HTML خروجی | حدود 501513 bytes | 473466 bytes |
| تعداد query warm | حدود 284 تا 289 | 273 |
| زمان DB warm | حدود 172 تا 189ms در اجراهای نزدیک | 156.51ms |
| revision parent IDs | حدود 27 | 23 |
| product batch اصلی | 12 محصول | 8 محصول |

وضعیت صفحه پروژه بعد از این مرحله:

```text
/lastrahbar/tax-consulting-services/lan-pricingoffancialprojects/
Status: 200
HTML bytes: 173280
Queries: 175
DB time: حدود 126.3ms در اجرای مشاهده شده
```

وضعیت کلی بعد از این مرحله:

| مسیر | baseline اولیه | وضعیت فعلی لوکال | کاهش تقریبی |
|---|---:|---:|---:|
| صفحه اول - تعداد query | حدود 442 | 273 | 169 query کمتر |
| صفحه اول - HTML خروجی | حدود 652KB | حدود 473KB | حدود 179KB کمتر |
| صفحه پروژه مالی - تعداد query | حدود 298 تا 304 | 175 | حدود 123 تا 129 query کمتر |
| صفحه پروژه مالی - HTML خروجی | حدود 173KB | حدود 173KB | بدون تغییر محسوس |

Rollback لوکال:

1. برای برگشت به وضعیت قبل از تغییر دوم، بکاپ `id=3` از جدول `wp_codex_postmeta_backups` restore شود. این حالت `ec2ffe4=8` و `e3b8112=50` را برمی گرداند.
2. برای برگشت کامل به وضعیت قبل از تغییرات carousel، بکاپ `id=1` restore شود.
3. بعد از restore، cacheهای Elementor صفحه اول پاک شوند.
4. دستورهای تایید اجرا شوند:

```bash
php docs/tools/elementor-data-status.php 1271
php docs/tools/elementor-widget-details.php 1271 loop-carousel
php -d display_errors=0 -d error_reporting=22527 docs/tools/query-audit.php /lastrahbar/ --all-options
```

دستورالعمل اجرای مشابه روی هاست:

1. روی هاست قبل از هر تغییر، از دیتابیس بکاپ کامل گرفته شود.
2. اگر از ابزار `elementor-update-widget-setting.php` استفاده می شود، اول با `elementor-data-status.php` اعتبار JSON و schema جدول بکاپ چک شود.
3. تغییر مستقیم `_elementor_data` بدون `wp_slash` انجام نشود.
4. بعد از کاهش آیتم carouselها، حتما صفحه اول در دسکتاپ و موبایل بررسی ظاهری شود.
5. cacheهای Elementor و LiteSpeed پاک و سپس warm شوند.
6. عدد query و HTML قبل/بعد ثبت شود.

اقدام بعدی:

- بررسی فاز بعدی روی صفحات محصول/خدمت و تصمیم درباره موارد پرریسک تر مثل autosave lookupهای Elementor Pro Preview_Manager و تنظیمات Rank Math redirect، فقط بعد از مقایسه ظاهری و functional.

### 1405/05/04 - تعمیم audit به صفحات محصول و خدمت روی لوکال

اقدام:

- برای انتخاب URLهای معتبر از خود وردپرس، ابزار زیر اضافه شد:

```text
docs/tools/list-public-urls.php
```

- نمونه اجرا:

```bash
php docs/tools/list-public-urls.php product 12
php docs/tools/list-public-urls.php page 25
```

- چهار URL شاخص برای audit انتخاب شدند:

```text
/lastrahbar/product/gold-accounting-training/
/lastrahbar/product/free-gold-melting-accounting-training/
/lastrahbar/software/
/lastrahbar/tax-consulting-services/
```

نکته اندازه گیری:

- اجرای اول روی بعضی صفحات شامل هزینه بازسازی cacheهای Elementor بود؛ مثلا insert روی `_elementor_element_cache`، `_elementor_css` یا `_elementor_page_assets`.
- بنابراین برای جدول زیر، اجرای دوم/warm مبنا قرار گرفت.

نتیجه warm:

| نوع صفحه | مسیر | HTML خروجی | query | DB time |
|---|---|---:|---:|---:|
| محصول پولی | `/lastrahbar/product/gold-accounting-training/` | 276490 bytes | 245 | 180.04ms |
| محصول رایگان | `/lastrahbar/product/free-gold-melting-accounting-training/` | 270009 bytes | 243 | 214.13ms |
| صفحه نرم افزار | `/lastrahbar/software/` | 335952 bytes | 177 | 187.88ms |
| صفحه خدمت | `/lastrahbar/tax-consulting-services/` | 194091 bytes | 177 | 135.73ms |

تحلیل:

- صفحات محصول هنوز از صفحات خدمت/نرم افزار سنگین ترند؛ حدود `243 تا 245` query در برابر حدود `177` query.
- در محصولات، queryهای WooCommerce، comment/review، محصول‌های مرتبط، attachmentهای محصول، loop templateها و redirect lookupها نقش بیشتری دارند.
- در صفحات خدمت و نرم افزار، عدد query تقریبا نزدیک به صفحه پروژه مالی بعد از بهینه سازی است.
- مقدار HTML صفحه نرم افزار با وجود query کمتر، از صفحه محصول بیشتر است؛ بنابراین بهینه سازی frontend/assets برای آن جداگانه باید بررسی شود.

الگوهای مشترک باقی مانده:

```text
حدود 67 تا 70 خواندن تکی option، عمدتا optionهای missing
یک batch ثابت meta مربوط به 27 آیتم nav_menu_item هدر
Rank Math redirection lookup در همه صفحات عمومی
autosave/revision lookupهای Elementor Pro، به خصوص در صفحات دارای loop/dynamic template
itsec-lock-cron_test_fail_safe به صورت سبک ولی تکراری
```

تصمیم:

- فعلا برای optionهای missing مقدار مصنوعی ساخته نشد، چون می تواند رفتار افزونه ها را تغییر دهد.
- فعلا برای Rank Math Redirections تغییری اعمال نشد، چون باید اول روشن شود redirection module واقعا روی سایت لازم است یا نه.
- فعلا hookهای Elementor Pro Preview_Manager حذف نشدند، چون ممکن است dynamic tagهای loop/template را تحت تاثیر قرار دهد.
- اقدام مستقیم بعدی باید یا روی تنظیمات رسمی افزونه ها انجام شود، یا پس از تست ظاهری و عملکردی کامل.

پیشنهاد فاز بعدی روی لوکال:

1. بررسی تنظیمات Rank Math Redirections:
   - اگر سایت redirectهای حیاتی دارد، cache/جدول آن باید بررسی شود.
   - اگر ماژول redirection استفاده نمی شود، غیرفعال کردن آن می تواند روی همه صفحات عمومی چند query کم کند.
2. بررسی صفحات محصول:
   - تعداد محصولات مرتبط/پیشنهادی و loop template محصول.
   - review/comment queryها و نیاز واقعی به نمایش آن ها.
   - attachment و dynamic CSS مربوط به template محصول.
3. بررسی امکان کاهش autosave lookupهای Elementor فقط با شرط های بسیار محدود و بعد از مقایسه HTML قبل/بعد.

دستورالعمل اجرای مشابه روی هاست:

1. ابتدا همین چهار دسته مسیر روی هاست با Query Monitor یا ابزار مشابه audit شوند.
2. اجرای اول و اجرای warm جدا ثبت شوند.
3. روی هاست، cache status همزمان ثبت شود؛ مثلا با headerهای LiteSpeed/CDN.
4. قبل از هر تغییر روی Rank Math یا WooCommerce، redirectهای مهم، checkout، cart، login و محصول‌های پرفروش تست شوند.

اقدام بعدی:

- بررسی Rank Math Redirections از نظر تعداد redirectها، hit cache، و اینکه آیا module برای سایت ضروری است یا می توان با ریسک کنترل شده غیرفعالش کرد.

### 1405/05/04 - بررسی و index گذاری کم ریسک جدول cache ریدایرکت Rank Math روی لوکال

اقدام:

- برای بررسی وضعیت ماژول Rank Math Redirections ابزار زیر اضافه شد:

```text
docs/tools/rankmath-redirections-status.php
```

- نتیجه وضعیت:

```text
Rank Math Redirections module: active
wp_rank_math_redirections rows: 136
active redirections: 135
trashed redirections: 1
wp_rank_math_redirections_cache rows: 128
```

تحلیل:

- چون 135 redirect فعال وجود دارد، غیرفعال کردن کامل ماژول Redirections بدون بررسی redirectهای واقعی پرریسک است.
- queryهای frontend در همه صفحات عمومی شامل lookupهای Rank Math Redirections هستند.
- جدول `wp_rank_math_redirections` index مناسب روی `status, updated` دارد:

```text
idx_rm_status_updated(status, updated)
```

- اما جدول `wp_rank_math_redirections_cache` فقط روی `redirection_id` index داشت، در حالی که query frontend از شرط هایی شبیه زیر استفاده می کند:

```sql
WHERE ( object_id = ? AND object_type = 'post' )
   OR BINARY from_url = ?
ORDER BY object_id DESC
```

تغییر لوکال:

- ابزار زیر اضافه شد:

```text
docs/tools/rankmath-add-cache-indexes.php
```

- دو index کم ریسک و قابل rollback به جدول cache اضافه شد:

```text
idx_codex_rm_cache_object   (object_id, object_type)
idx_codex_rm_cache_from_url (from_url(191))
```

- وضعیت بعد از تغییر:

```text
wp_rank_math_redirections_cache indexes:
PRIMARY
redirection_id
idx_codex_rm_cache_object(object_id, object_type)
idx_codex_rm_cache_from_url(from_url)
```

نتیجه اندازه گیری:

- این تغییر قرار نیست تعداد query را کم کند؛ هدف آن کاهش هزینه lookup در جدول cache است.
- روی دیتابیس لوکال با فقط 128 ردیف cache، اثر عددی پایدار و بزرگ دیده نمی شود.
- نمونه warm بعد از index:

| مسیر | query | DB time |
|---|---:|---:|
| `/lastrahbar/tax-consulting-services/` | 177 | 117.48ms |
| `/lastrahbar/software/` | 177 | 120.84ms |
| `/lastrahbar/product/gold-accounting-training/` | 243 | 189.36ms |

تحلیل نتیجه:

- query count ثابت ماند، که طبیعی است.
- روی هاست، اگر جدول cache یا redirectها بزرگ تر باشند، این indexها باید اثر بیشتری روی lookupهای Rank Math داشته باشند.
- هنوز queryهای `wp_rank_math_redirections` با `sources LIKE ...` باقی می مانند؛ چون ستون `sources` از نوع `longtext` و الگوی جستجو شامل wildcard است، index ساده برای آن راه حل مستقیم نیست.

Rollback لوکال:

```sql
ALTER TABLE wp_rank_math_redirections_cache DROP INDEX idx_codex_rm_cache_object;
ALTER TABLE wp_rank_math_redirections_cache DROP INDEX idx_codex_rm_cache_from_url;
```

دستورالعمل اجرای مشابه روی هاست:

1. قبل از تغییر، وضعیت جدول ها و تعداد redirectها ثبت شود:

```bash
php docs/tools/rankmath-redirections-status.php
```

2. اگر ماژول Redirections فعال است و redirectهای واقعی دارد، آن را بدون بررسی غیرفعال نکنید.
3. اگر indexهای بالا وجود ندارند، اضافه کردن آن ها کم ریسک است، اما در ساعات کم ترافیک انجام شود.
4. بعد از index گذاری، چند صفحه عمومی و چند redirect واقعی تست شوند.
5. اثر مورد انتظار: کاهش هزینه DB lookup، نه کاهش تعداد query.

اقدام بعدی:

- بررسی دقیق تر صفحات محصول، مخصوصا queryهای WooCommerce related products، review/comment و template محصول؛ چون محصولات همچنان حدود 240+ query دارند.

## مرحله: بهینه سازی تمپلیت صفحه محصول - Related Products

تاریخ اجرا: 2026-07-26

هدف این مرحله:

- کم کردن بار صفحه محصول بدون حذف بخش مهم فروش.
- تمرکز روی بخش محصولات مرتبط داخل تمپلیت Elementor محصول.

بررسی انجام شده:

```bash
php docs/tools/query-post-audit.php /lastrahbar/product/gold-accounting-training/
php docs/tools/query-post-audit.php /lastrahbar/product/free-gold-melting-accounting-training/
php docs/tools/elementor-widgets.php 24471
php docs/tools/elementor-widget-details.php 24471
php docs/tools/elementor-widget-details.php 24557
```

نتیجه بررسی:

- تمپلیت اصلی صفحه محصول:

```text
post_id=24471
title=my product
```

- داخل این تمپلیت یک ویجت `loop-carousel` برای محصولات مرتبط وجود دارد:

```text
widget_id=d8d62e1
template_id=24557
template title=Related product
slides_to_show=4
product_query_post_type=sale
product_query_orderby=rand
posts_per_page ذخیره نشده بود
```

- در Elementor Pro فایل `wp-content/plugins/elementor-pro/modules/loop-builder/widgets/loop-carousel.php` نشان می دهد کنترل `posts_per_page` برای این ویجت با عنوان `Number of slides` و مقدار پیش فرض `6` تعریف شده است.
- چون `slides_to_show=4` بود، نمایش 6 محصول مرتبط باعث render و query اضافه برای 2 آیتمی می شد که در اولین viewport carousel دیده نمی شدند.
- `product_query_orderby=rand` نیز برای دیتابیس سبک نیست، چون هر بار مرتب سازی تصادفی می سازد و cacheپذیری کمتری دارد.

تغییر انجام شده روی لوکال:

```bash
php docs/tools/elementor-update-widget-setting.php 24471 d8d62e1 posts_per_page 4 "product template related products: set explicit 4 slides instead of Elementor default 6"
php docs/tools/elementor-update-widget-setting.php 24471 d8d62e1 product_query_orderby date "product template related products: replace random ordering with stable date ordering after posts_per_page update"
```

نکته اجرایی:

- دو تغییر ابتدا به صورت همزمان اجرا شدند و به خاطر اینکه هر دو روی یک meta یعنی `_elementor_data` کار می کردند، تغییر `product_query_orderby` در اجرای همزمان باقی نماند.
- بعد از بررسی، `product_query_orderby` دوباره به صورت ترتیبی اجرا شد.
- نتیجه نهایی با ابزار وضعیت تایید شد:

```bash
php docs/tools/elementor-data-status.php 24471
php docs/tools/elementor-widget-details.php 24471
```

وضعیت نهایی تایید شده:

```text
JSON valid: yes
widget d8d62e1:
posts_per_page=4
product_query_orderby=date
```

بکاپ های ساخته شده:

```text
wp_codex_postmeta_backups id=5
note=product template related products: set explicit 4 slides instead of Elementor default 6

wp_codex_postmeta_backups id=6
note=product template related products: replace random ordering with stable date ordering after posts_per_page update
```

بکاپ `id=4` نیز از اجرای همزمان اولیه ساخته شد، اما چون بعدا توسط تغییر بعدی overwrite شد، rollback عملی مرحله نهایی باید با `id=5` یا `id=6` سنجیده شود:

- برگشت فقط تغییر `orderby` به حالت قبل: استفاده از backup `id=6`.
- برگشت کامل هر دو تغییر این مرحله: استفاده از backup `id=5`.

Rollback لوکال:

```bash
php docs/tools/elementor-restore-postmeta-backup.php 5
php docs/tools/elementor-data-status.php 24471
```

اگر فقط نیاز بود ترتیب محصولات از `date` به `rand` برگردد:

```bash
php docs/tools/elementor-restore-postmeta-backup.php 6
php docs/tools/elementor-data-status.php 24471
```

اندازه گیری warm بعد از تغییر:

| مسیر | قبل از این مرحله | بعد از این مرحله | تغییر |
|---|---:|---:|---:|
| `/lastrahbar/product/gold-accounting-training/` | حدود 241-245 query / حدود 276KB HTML | 237 query / 261734 bytes HTML / 134ms DB | حدود 4-8 query کمتر و حدود 15KB HTML کمتر |
| `/lastrahbar/product/free-gold-melting-accounting-training/` | حدود 240 query / حدود 270KB HTML | 235 query / 255057 bytes HTML / 134.42ms DB | حدود 5 query کمتر و حدود 15KB HTML کمتر |
| `/lastrahbar/` | آخرین عدد پایدار حدود 273 query / 473466 bytes HTML | 278 query / 473466 bytes HTML / 166.98ms DB | تغییر مرتبط مستقیم ندارد؛ اختلاف در محدوده نوسان لوکال است |

تحلیل نتیجه:

- کاهش query زیاد نیست، چون صفحه محصول همچنان چند منبع ثابت query دارد: WooCommerce، Rank Math، کامنت ها/نظرات، header/footer Elementor و lookupهای autosave/revision مربوط به Preview Manager Elementor Pro.
- با این حال HTML صفحه محصول حدود 15KB کم شد و تعداد product meta batchها برای محصولات مرتبط کمتر شد.
- تغییر `orderby` از `rand` به `date` بیشتر روی هزینه DB و cacheپذیری اثر دارد تا روی تعداد query.
- این تغییر کم ریسک است چون بخش related products حذف نشده و فقط تعداد آیتم های رندر شده با تعداد اسلایدهای قابل مشاهده هماهنگ شده است.

دستورالعمل اجرای مشابه روی هاست:

1. قبل از تغییر، از دیتابیس هاست بکاپ گرفته شود.
2. ابزارهای `docs/tools/elementor-update-widget-setting.php`، `docs/tools/elementor-data-status.php` و `docs/tools/elementor-restore-postmeta-backup.php` روی هاست منتقل شوند.
3. وضعیت تمپلیت محصول بررسی شود:

```bash
php docs/tools/elementor-widget-details.php 24471
```

4. اگر همان ویجت و همان تنظیمات وجود داشت، دو دستور تغییر به صورت ترتیبی اجرا شوند، نه همزمان:

```bash
php docs/tools/elementor-update-widget-setting.php 24471 d8d62e1 posts_per_page 4 "product template related products: set explicit 4 slides instead of Elementor default 6"
php docs/tools/elementor-update-widget-setting.php 24471 d8d62e1 product_query_orderby date "product template related products: replace random ordering with stable date ordering"
```

5. بعد از تغییر حتما سلامت JSON بررسی شود:

```bash
php docs/tools/elementor-data-status.php 24471
```

6. یک محصول پولی و یک محصول رایگان در مرورگر تست شوند.
7. اگر LiteSpeed Cache روی هاست فعال است، cache صفحات محصول purge و سپس warm شود.

اقدام بعدی:

- بررسی queryهای باقی مانده در صفحه محصول، مخصوصا 70 خواندن option تکی و lookupهای Elementor autosave/revision؛ این بخش ها حساس ترند و قبل از تغییر باید ریسک سازگاری با editor بررسی شود.

## مرحله: بررسی lookupهای autosave/revision و shortcodeهای صفحه محصول

تاریخ اجرا: 2026-07-26

هدف:

- پیدا کردن منبع queryهای باقی مانده صفحه محصول بعد از کاهش محصولات مرتبط.
- جلوگیری از تغییرهای پرریسک روی منطق Theme Builder Elementor.

بررسی autosave/revision:

```bash
rg -n "switch_to_preview_query|get_autosave_id|get_post_autosave|Preview_Manager" wp-content/plugins/elementor-pro wp-content/plugins/elementor
```

فایل های مهم:

```text
wp-content/plugins/elementor-pro/modules/theme-builder/classes/preview-manager.php
wp-content/plugins/elementor-pro/modules/theme-builder/documents/theme-document.php
wp-content/plugins/elementor/core/documents-manager.php
wp-content/plugins/elementor/includes/utils.php
```

نتیجه:

- queryهای autosave/revision از مسیر زیر می آیند:

```text
ElementorPro\Modules\ThemeBuilder\Classes\Preview_Manager->switch_to_preview_query
Elementor\Core\Documents_Manager->get_doc_or_auto_save
Elementor\Core\Base\Document->get_autosave_id
Elementor\Utils::get_post_autosave
```

- این مسیر برای Theme Builder مهم است، چون باعث می شود dynamic tagهای تمپلیت محصول در frontend با محصول فعلی رندر شوند، نه با خود تمپلیت.
- حذف کامل `switch_to_preview_query` کم ریسک نیست و می تواند عنوان، تصویر، قیمت یا محتوای داینامیک محصول را خراب کند.
- `Elementor\Utils::get_post_autosave` query خام `$wpdb->get_row` اجرا می کند و filter ساده آماده ای برای cache کردن جواب آن پیدا نشد.

تصمیم:

- فعلا هیچ تغییری روی autosave/revision اعمال نشد.
- این بخش فقط به عنوان فرصت بهینه سازی پیشرفته ثبت شد و قبل از اجرا روی هاست نیازمند تست بصری کامل editor و frontend است.

بررسی shortcodeهای تمپلیت محصول:

ابزار audit کمی کامل تر شد تا مقدار shortcodeها را هم نمایش بدهد:

```text
docs/tools/elementor-widget-details.php
```

کلیدهای اضافه شده به خروجی ابزار:

```text
shortcode
html
editor
content
text
```

دستورهای اجرا شده:

```bash
php docs/tools/elementor-widget-details.php 24471 shortcode
php docs/tools/elementor-widget-details.php 24340 shortcode
php docs/tools/elementor-widget-details.php 24423 shortcode
rg -n "askari_timer_product_sale_countdown|reza_video_player|add_shortcode" wp-content/plugins wp-content/themes wp-content/mu-plugins
```

نتیجه تمپلیت محصول `24471`:

```text
Widget 5b9047d: [askari_timer_product_sale_countdown]
Widget c59aa4b: [askari_timer_product_sale_countdown]
Widget 00c2cae: [reza_video_player]
```

نتیجه header `24340`:

```text
Widget 871ff8f: [elementor-template id="27480"]
```

نتیجه footer `24423`:

```text
shortcode ندارد
```

کدهای مرتبط:

```text
wp-content/themes/hello-elementor/functions.php
wp-content/themes/hello-elementor/includes/video-metabox.php
```

تحلیل:

- shortcode تایمر فروش از کلاس `Askari_Timer_Sale_Countdown_ThemeCSS` در `functions.php` می آید.
- برای محصول ساده، این shortcode عمدتا از object محصول فعلی استفاده می کند و query سنگین مستقل ندارد.
- برای محصول variable، تابع `get_variable_sale_window` همه variationها را بررسی می کند و می تواند پرهزینه شود، مخصوصا اگر shortcode دوبار در تمپلیت باشد.
- محصول های نمونه بررسی شده ساده بودند:

```text
39885 | type=simple | children=0
42182 | type=simple | children=0
17494 | type=simple | children=0
26093 | type=simple | children=0
17774 | type=simple | children=0
```

- shortcode ویدئو `reza_video_player` فقط دو meta یعنی `reza_video_url` و `reza_video_poster` را می خواند. این metaها معمولا در همان cache متای محصول هستند و در نمونه فعلی منبع query جداگانه مهمی نبودند.
- وجود دو تایمر یکسان در تمپلیت ممکن است برای desktop/mobile یا جایگاه های متفاوت طراحی باشد؛ بدون تست بصری حذف نشد.

تصمیم:

- هیچ تغییری روی shortcodeها اعمال نشد.
- فرصت آینده: اگر در تست بصری مشخص شد یکی از دو تایمر تکراری است، حذف یکی از دو ویجت shortcode می تواند HTML و کمی پردازش PHP را کم کند.
- برای محصولات variable با variation زیاد، بهتر است خروجی `get_variable_sale_window` با transient کوتاه مدت per product cache شود؛ این تغییر باید جداگانه و با محصول variable واقعی تست شود.

اندازه گیری بعد از بررسی بدون تغییر جدید:

```text
/lastrahbar/product/gold-accounting-training/
237 queries
261734 HTML bytes
143.23ms DB
```

اقدام بعدی:

- بررسی 70 خواندن option تکی باقی مانده و جدا کردن گزینه های امن برای autoload از گزینه های missing/volatile.
- بررسی header چون 2 nav-menu، 2 search، menu cart و یک shortcode template دارد و روی همه صفحات تکرار می شود.

## مرحله: بهینه سازی header مشترک - حذف لود تمپلیت Elementor کوچک از shortcode

تاریخ اجرا: 2026-07-26

هدف:

- کاهش queryهای مشترک بین همه صفحات از داخل header.
- حذف یک لود غیرضروری Elementor document برای یک پیام تبلیغاتی کوچک بالای header.

بررسی انجام شده:

```bash
php docs/tools/elementor-widget-details.php 24340
php docs/tools/elementor-data-status.php 24340
php docs/tools/query-post-audit.php /lastrahbar/
php docs/tools/elementor-widget-details.php 24340 nav-menu
php docs/tools/elementor-widget-details.php 24340 search
php docs/tools/elementor-widget-details.php 27480
```

نتیجه بررسی header:

```text
post_id=24340
title=my header
widgets:
2x nav-menu
2x search
1x woocommerce-menu-cart
1x shortcode
...
```

ویجت های nav-menu:

```text
5d431fc: menu اصلی، hidden tablet/mobile
3a4f1f7: همان menu اصلی، تنظیم dropdown متفاوت، ظاهرا برای نسخه mobile/off-canvas
```

تصمیم درباره منوها:

- هر دو nav-menu یک منوی اصلی را می خوانند و از نظر query تکرار ایجاد می کنند.
- با این حال یکی برای desktop و دیگری برای حالت responsive/off-canvas استفاده شده است.
- ادغام این دو نیازمند تصمیم طراحی و تست موبایل/دسکتاپ است، بنابراین در این مرحله تغییر داده نشد.

ویجت های search:

```text
6830e84: hidden desktop
606331d: hidden mobile
```

تصمیم درباره search:

- هر دو search برای breakpointهای متفاوت استفاده می شوند.
- حذف یا ادغام آن ها بدون تست بصری ممکن است چیدمان header را خراب کند، پس فعلا تغییر داده نشد.

نقطه کم ریسک پیدا شده:

در header یک shortcode وجود داشت:

```text
Widget 871ff8f:
[elementor-template id="27480"]
```

تمپلیت `27480` فقط دو ویجت داشت:

```text
heading: آموزش صفر تا صد مالیات با 40% تخفیف
button: ثبت نام
link: https://rahbarhesab.com/product/its-course/
```

اما با shortcode قبلی، برای همین پیام کوچک یک Elementor document جداگانه در هر صفحه لود می شد.

تغییر کد:

در فایل زیر shortcode سبک و static اضافه شد:

```text
wp-content/mu-plugins/codex-performance.php
```

shortcode جدید:

```text
[codex_header_promo]
```

این shortcode همان متن و دکمه را با HTML ساده و CSS سبک در `wp_head` چاپ می کند و دیگر تمپلیت Elementor شماره `27480` را لود نمی کند.

تغییر دیتابیس/Elementor:

```bash
php docs/tools/elementor-update-widget-setting.php 24340 871ff8f shortcode [codex_header_promo] "header promo: replace Elementor template shortcode 27480 with static mu-plugin shortcode"
```

بکاپ ساخته شده:

```text
wp_codex_postmeta_backups id=7
post_id=24340
note=header promo: replace Elementor template shortcode 27480 with static mu-plugin shortcode
```

تایید سلامت:

```bash
php -l wp-content/mu-plugins/codex-performance.php
php docs/tools/elementor-data-status.php 24340
php docs/tools/elementor-widget-details.php 24340 shortcode
```

نتیجه تایید:

```text
No syntax errors detected in wp-content/mu-plugins/codex-performance.php
JSON valid: yes
Widget 871ff8f shortcode=[codex_header_promo]
```

تایید audit:

- بعد از تغییر، در `query-post-audit.php /lastrahbar/` دیگر ID `27480` داخل ID map دیده نشد.
- یعنی template shortcode قبلی دیگر برای header لود نمی شود.

اندازه گیری warm بعد از تغییر:

| مسیر | قبل از این مرحله | بعد از این مرحله | تغییر |
|---|---:|---:|---:|
| `/lastrahbar/` | حدود 273 query / 473466 bytes HTML | 271 query / 472888 bytes HTML / 144.74ms DB | حدود 2 query کمتر و 578 bytes HTML کمتر |
| `/lastrahbar/product/gold-accounting-training/` | 237 query / 261734 bytes HTML | 235 query / 261156 bytes HTML / 124.48ms DB | حدود 2 query کمتر و 578 bytes HTML کمتر |
| `/lastrahbar/tax-consulting-services/lan-pricingoffancialprojects/` | حدود 175 query / 173280 bytes HTML | 173 query / 172702 bytes HTML / 97.77ms DB | حدود 2 query کمتر و 578 bytes HTML کمتر |

تحلیل نتیجه:

- چون header روی همه صفحات مشترک است، کاهش کوچک این مرحله روی همه صفحه ها تکرار می شود.
- سود اصلی این تغییر حذف bootstrap یک Elementor template کوچک است، نه کاهش بزرگ query count.
- HTML خروجی حدود 578 بایت کمتر شد.
- query count در صفحه اول و محصول و صفحه پروژه حدود 2 عدد کمتر شد.

ریسک و نکته بصری:

- خروجی جدید با HTML/CSS سبک بازسازی شده، نه با ویجت های Elementor template `27480`.
- قبل از اجرای روی هاست باید header روی desktop و mobile دیده شود و از نظر رنگ، فاصله، لینک و چیدمان با نسخه مورد قبول سایت مقایسه شود.
- اگر اختلاف ظاهری مهم بود، باید یا CSS shortcode اصلاح شود یا rollback انجام شود.

Rollback لوکال:

1. برگشت مقدار shortcode header به بکاپ قبل از تغییر:

```bash
php docs/tools/elementor-restore-postmeta-backup.php 7
php docs/tools/elementor-data-status.php 24340
```

2. حذف کد shortcode و CSS از `wp-content/mu-plugins/codex-performance.php`:

```text
حذف بخش add_shortcode( 'codex_header_promo', ... )
حذف بخش wp_head مربوط به codex-header-promo-css
```

دستورالعمل اجرای مشابه روی هاست:

1. قبل از تغییر از دیتابیس و فایل `wp-content/mu-plugins/codex-performance.php` بکاپ گرفته شود.
2. کد shortcode `[codex_header_promo]` و CSS مربوط به آن در mu-plugin اضافه شود.
3. مقدار ویجت shortcode header با دستور زیر تغییر کند:

```bash
php docs/tools/elementor-update-widget-setting.php 24340 871ff8f shortcode [codex_header_promo] "header promo: replace Elementor template shortcode 27480 with static mu-plugin shortcode"
```

4. سلامت JSON بررسی شود:

```bash
php docs/tools/elementor-data-status.php 24340
```

5. cache Elementor و LiteSpeed purge شود.
6. صفحه اول، یک صفحه محصول، و یک صفحه خدمات/پروژه در desktop و mobile تست شوند.

اقدام بعدی:

- ادامه بررسی optionهای تکی باقی مانده و شناسایی گزینه های موجود و امن برای autoload.
- بعد از آن بررسی ساختار floating buttons و popupهای footer، چون از مسیر `wp_footer` در همه صفحات query می سازند.

## مرحله: تکمیل کوچک autoload برای optionهای امن WooCommerce

تاریخ اجرا: 2026-07-26

هدف:

- حذف چند query تکی کوچک و تکراری برای optionهای موجود WooCommerce.
- پرهیز از ساخت optionهای missing فقط برای کم کردن عدد query.

بررسی انجام شده:

```bash
php docs/tools/query-audit.php /lastrahbar/ --all-options
php docs/tools/query-audit.php /lastrahbar/product/gold-accounting-training/ --all-options
```

گزینه های موجود بررسی شده:

```text
woocommerce_demo_store | autoload=no | bytes=2 | value=no
woocommerce_review_rating_required | autoload=no | bytes=2 | value=no
woocommerce_review_rating_verification_required | autoload=no | bytes=2 | value=no
uninstall_plugins | autoload=no | bytes=1117 | value=serialized admin uninstall data
```

تصمیم:

- سه option کوچک WooCommerce برای autoload انتخاب شدند، چون:
  - موجود هستند.
  - مقدارشان فقط 2 بایت است.
  - در frontend خوانده می شوند.
  - مقدارشان پایدار است.
- `uninstall_plugins` تغییر نکرد، چون option مدیریتی و بزرگ تر است و autoload کردن آن برای frontend منطقی نیست.
- optionهای `missing` ساخته نشدند، چون ایجاد option جدید فقط برای حذف query می تواند نگهداری آینده را مبهم کند.

ابزار اضافه شده:

```text
docs/tools/update-option-autoload.php
```

کار ابزار:

- فقط optionهای موجود را تغییر می دهد.
- قبل از تغییر، `option_value` و autoload قبلی را در جدول `wp_codex_option_autoload_backups` ذخیره می کند.
- اگر option وجود نداشته باشد، آن را skip می کند و option جدید نمی سازد.

تایید syntax:

```bash
php -l docs/tools/update-option-autoload.php
```

نتیجه:

```text
No syntax errors detected in docs/tools/update-option-autoload.php
```

تغییر انجام شده:

```bash
php docs/tools/update-option-autoload.php on "small WooCommerce frontend flags read on public pages" woocommerce_demo_store woocommerce_review_rating_required woocommerce_review_rating_verification_required
```

بکاپ های ساخته شده:

```text
backup_id=14 | woocommerce_demo_store | no -> on
backup_id=15 | woocommerce_review_rating_required | no -> on
backup_id=16 | woocommerce_review_rating_verification_required | no -> on
```

وضعیت بعد از تغییر:

```text
woocommerce_demo_store | autoload=on | bytes=2
woocommerce_review_rating_required | autoload=on | bytes=2
woocommerce_review_rating_verification_required | autoload=on | bytes=2
```

اندازه autoload بعد از تغییر:

```text
autoload=yes     296539 bytes
autoload=on      158185 bytes
autoload=auto     92435 bytes
autoload=auto-on      0 bytes
```

افزایش واقعی این مرحله فقط چند بایت است، چون هر سه option مقدار `no` دو بایتی داشتند.

اندازه گیری بعد از تغییر:

| مسیر | قبل از این مرحله | بعد از این مرحله | تحلیل |
|---|---:|---:|---|
| `/lastrahbar/product/gold-accounting-training/` | 235 query بعد از تغییر header | 232 query / 261156 bytes HTML / 127.32ms DB | کاهش روشن 3 query؛ هر سه option WooCommerce از تک خوانی حذف شدند |
| `/lastrahbar/` | 271 query بعد از تغییر header | 275 query در دو run / 472888 bytes HTML | کاهش optionهای هدف دیده شد، اما عدد کل تحت تاثیر نوسان queryهای Elementor/product carousel قرار گرفت |

تحلیل نتیجه:

- روی صفحه محصول اثر مستقیم و قابل مشاهده است، چون optionهای review WooCommerce در محصول خوانده می شدند.
- روی صفحه اول، `woocommerce_demo_store` از تک خوانی حذف شد، اما عدد کل query به خاطر نوسان queryهای دیگر کاهش پایدار نشان نداد.
- این تغییر کم ریسک است، اما اثر آن کوچک است.

Rollback لوکال:

برای برگشت دستی:

```sql
UPDATE wp_options SET autoload='no' WHERE option_name IN (
  'woocommerce_demo_store',
  'woocommerce_review_rating_required',
  'woocommerce_review_rating_verification_required'
);
```

یا با استفاده از جدول بکاپ:

```sql
SELECT option_name, old_autoload
FROM wp_codex_option_autoload_backups
WHERE id IN (14, 15, 16);
```

سپس برای هر option مقدار `old_autoload` برگردانده شود.

دستورالعمل اجرای مشابه روی هاست:

1. قبل از تغییر از جدول `wp_options` بکاپ گرفته شود.
2. ابزار `docs/tools/update-option-autoload.php` روی هاست منتقل شود.
3. وضعیت optionها بررسی شود و فقط اگر موجود و کوچک بودند ادامه داده شود.
4. دستور زیر اجرا شود:

```bash
php docs/tools/update-option-autoload.php on "small WooCommerce frontend flags read on public pages" woocommerce_demo_store woocommerce_review_rating_required woocommerce_review_rating_verification_required
```

5. بعد از تغییر، صفحه محصول و صفحه اول audit شوند.
6. اگر object cache یا LiteSpeed فعال است، cache پاک و warm شود.

اقدام بعدی:

- بررسی floating buttons و popupهای footer، چون در `wp_footer` روی همه صفحات اجرا می شوند و در auditها چند document Elementor دیگر را وارد request می کنند.

## مرحله: بررسی footer/floating/popup و تمیزکاری condition تکراری popup

تاریخ اجرا: 2026-07-26

هدف:

- بررسی documentهایی که از مسیر `wp_footer` یا locationهای مشترک Elementor روی همه صفحات لود می شوند.
- انجام فقط تغییرهایی که رفتار نمایش را تغییر ندهند یا ریسک بسیار کمی داشته باشند.

بررسی floating button:

```bash
php docs/tools/elementor-widgets.php 30737
php docs/tools/elementor-widget-details.php 30737
php docs/tools/query-post-audit.php /lastrahbar/product/gold-accounting-training/
```

نتیجه:

```text
post_id=30737
post_type=e-floating-buttons
title=ارتباط با ما
conditions=["include/general"]
widgets:
1x contact-buttons-var-4
```

تحلیل:

- این document همان دکمه شناور ارتباط با ما است.
- چون شرط آن `include/general` است، عمدا روی همه سایت نمایش داده می شود.
- حذف یا محدود کردن آن تصمیم UX/بازاریابی است، نه صرفا فنی؛ بنابراین فعلا تغییر داده نشد.

بررسی popup:

```bash
php docs/tools/elementor-widgets.php 40323
php docs/tools/elementor-widget-details.php 40323
php docs/tools/elementor-data-status.php 40323
```

نتیجه:

```text
post_id=40323
post_type=elementor_library
template_type=popup
title=تست (غیر مزاحم)
widgets:
4x image-box
1x heading
```

تنظیمات نمایش قبل از تغییر:

```text
_elementor_conditions:
a:3:{i:0;s:15:"include/general";i:1;s:15:"include/general";i:2;s:15:"include/general";}

_elementor_popup_display_settings:
page_load_delay=20
scrolling=yes
scrolling_offset=85
page_views_views=1
times_times=1
times_period=day
```

تحلیل:

- popup روی کل سایت فعال است.
- شرط `include/general` سه بار تکرار شده بود.
- خاموش کردن popup یا محدود کردن آن به صفحات خاص، رفتار سایت را تغییر می دهد و بدون تصمیم محتوایی انجام نشد.
- حذف شرط های تکراری رفتار نمایش را تغییر نمی دهد، چون سه شرط کاملا یکسان بودند.

ابزار اضافه شده:

```text
docs/tools/normalize-elementor-conditions.php
```

کار ابزار:

- مقدار `_elementor_conditions` را می خواند.
- شرط های تکراری را حذف می کند.
- قبل از تغییر، مقدار قبلی را در `wp_codex_postmeta_backups` ذخیره می کند.
- کش های مرتبط Elementor برای همان post را پاک می کند.

همچنین ابزار restore عمومی تر شد:

```text
docs/tools/elementor-restore-postmeta-backup.php
```

علت تغییر restore:

- نسخه قبلی برای `_elementor_data` مناسب بود.
- برای metaهای serialized مثل `_elementor_conditions`، استفاده از `update_post_meta` می توانست مقدار serialized را دوباره serialize کند.
- ابزار restore اکنون مقدار خام backup را مستقیم در `wp_postmeta` برمی گرداند و cache متا را پاک می کند.

نکته مهم حین اجرا:

- اجرای اول normalize انجام شد، اما مقدار backup `id=8` ابتدا به خاطر نحوه خواندن meta به جای serialized value، فقط 5 بایت شد.
- قبل از ادامه، ابزار اصلاح شد و backup `id=8` با مقدار serialized دقیق قبلی ترمیم شد.
- وضعیت نهایی backup:

```text
backup_id=8
post_id=40323
meta_key=_elementor_conditions
bytes=87
meta_value=a:3:{i:0;s:15:"include/general";i:1;s:15:"include/general";i:2;s:15:"include/general";}
```

تغییر انجام شده:

```bash
php docs/tools/normalize-elementor-conditions.php 40323 "popup 40323: remove duplicate include/general display conditions"
```

نتیجه:

```text
Normalized _elementor_conditions for post 40323: 3 -> 1 conditions
Backup ID: 8
```

وضعیت بعد از تغییر:

```text
40323 | elementor_library | تست (غیر مزاحم) | conditions=["include/general"]
30737 | e-floating-buttons | ارتباط با ما | conditions=["include/general"]
```

اندازه گیری:

اولین audit بعد از تغییر شامل rebuild کش های Elementor برای popup بود و عدد را موقتا بالا برد:

```text
40323 _elementor_css insert
40323 _elementor_page_assets insert
40323 _elementor_element_cache insert
```

بعد از warm مجدد:

| مسیر | بعد از warm | تحلیل |
|---|---:|---|
| `/lastrahbar/` | 270 query / 472888 bytes HTML / 137.42ms DB | عدد خوب و کمی بهتر از runهای قبلی؛ اثر دقیق به خاطر نوسان homepage قطعی نیست |
| `/lastrahbar/product/gold-accounting-training/` | 232 query / 261156 bytes HTML / 120.67ms DB | نسبت به مرحله قبل ثابت ماند؛ حذف شرط تکراری روی محصول query count را کم نکرد |

تحلیل نتیجه:

- این مرحله بیشتر تمیزکاری تنظیمات Elementor بود تا کاهش مستقیم query.
- حذف شرط های تکراری popup رفتار frontend را تغییر نمی دهد.
- برای کاهش جدی تر، باید تصمیم گرفته شود آیا popup عمومی `40323` و floating button عمومی `30737` واقعا باید روی همه صفحات فعال باشند یا فقط روی بعضی صفحات.
- تا وقتی هر دو `include/general` هستند، Elementor باید در هر request آن ها را بررسی/لود کند.

Rollback لوکال:

```bash
php docs/tools/elementor-restore-postmeta-backup.php 8
```

بعد از rollback:

```bash
php docs/tools/elementor-data-status.php 40323
```

دستورالعمل اجرای مشابه روی هاست:

1. قبل از تغییر از دیتابیس بکاپ گرفته شود.
2. ابزارهای زیر روی هاست منتقل شوند:

```text
docs/tools/normalize-elementor-conditions.php
docs/tools/elementor-restore-postmeta-backup.php
```

3. وضعیت popup بررسی شود:

```bash
php docs/tools/elementor-widgets.php 40323
php docs/tools/elementor-widget-details.php 40323
```

4. اگر `_elementor_conditions` دقیقا شامل شرط های تکراری `include/general` بود، normalize اجرا شود:

```bash
php docs/tools/normalize-elementor-conditions.php 40323 "popup 40323: remove duplicate include/general display conditions"
```

5. cache Elementor/LiteSpeed پاک و صفحه اول warm شود.
6. popup در frontend تست شود: بعد از delay و scroll باید همچنان طبق تنظیمات قبلی نمایش داده شود.

اقدام بعدی:

- بررسی تصمیمی/تحلیلی درباره اینکه popup `40323` واقعا باید روی کل سایت فعال باشد یا فقط روی صفحه های آموزشی/محصولی.
- بررسی منبع queryهای remaining مربوط به Woo Wallet در محصول، مخصوصا lookup محصول private `Wallet Topup` با ID `262`.

## مرحله: بررسی lookup محصول خصوصی Woo Wallet در صفحه محصول

تاریخ اجرا: 2026-07-26

هدف:

- فهمیدن علت lookup محصول private با ID `262` در صفحه محصول.
- تصمیم گیری درباره اینکه آیا تغییر کم ریسک وجود دارد یا نه.

مشاهده در audit:

در صفحه محصول، ID زیر دیده شد:

```text
262 | product | private | Wallet Topup
```

مسیر caller:

```text
wc_product_post_class
WC_Product->is_purchasable
Woo_Wallet_Frontend->make_woo_wallet_recharge_product_purchasable
get_wallet_rechargeable_product
Woo_Wallet_Install::cteate_product_if_not_exist
wc_get_product
```

بررسی کد:

```bash
rg -n "make_woo_wallet_recharge_product_purchasable|get_wallet_rechargeable_product|cteate_product_if_not_exist|Wallet Topup|recharge" wp-content/plugins/woo-wallet
```

فایل های مرتبط:

```text
wp-content/plugins/woo-wallet/includes/class-woo-wallet-frontend.php
wp-content/plugins/woo-wallet/includes/helper/woo-wallet-util.php
wp-content/plugins/woo-wallet/includes/class-woo-wallet-install.php
```

کد کلیدی:

```php
public function make_woo_wallet_recharge_product_purchasable( $is_purchasable, $product ) {
	$wallet_product = get_wallet_rechargeable_product();
	if ( $wallet_product ) {
		if ( $wallet_product->get_id() === $product->get_id() ) {
			$is_purchasable = true;
		}
	}
	return $is_purchasable;
}
```

و:

```php
function get_wallet_rechargeable_product() {
	Woo_Wallet_Install::cteate_product_if_not_exist();
	return wc_get_product( apply_filters( 'woo_wallet_rechargeable_product_id', get_option( '_woo_wallet_recharge_product' ) ) );
}
```

وضعیت option:

```text
_woo_wallet_recharge_product | autoload=yes | bytes=3 | value=262
post 262 | product | private | Wallet Topup
```

تحلیل:

- خود option مربوط به ID محصول wallet قبلا autoload است و مشکل option lookup ندارد.
- query اضافه از `wc_get_product(262)` می آید.
- این تابع از مسیر فیلتر `woocommerce_is_purchasable` روی render محصول صدا زده می شود.
- چون این منطق به شارژ کیف پول، cart و checkout مربوط است، تغییر مستقیم آن بدون تست خرید/کیف پول ریسک دارد.

تصمیم:

- در این مرحله هیچ تغییری روی Woo Wallet اعمال نشد.
- فرصت بهینه سازی آینده: cache کردن نتیجه `get_wallet_rechargeable_product()` یا جلوگیری از فراخوانی آن برای محصول هایی که قطعا Wallet Topup نیستند.
- هر تغییر در این قسمت باید با سناریوهای زیر تست شود:
  - صفحه محصول عادی
  - افزودن به سبد خرید
  - صفحه حساب کاربری/کیف پول
  - شارژ کیف پول
  - checkout

اندازه گیری مرجع فعلی محصول بعد از مراحل قبلی:

```text
/lastrahbar/product/gold-accounting-training/
232 queries
261156 HTML bytes
DB time حدود 120ms تا 142ms بسته به run
```

اقدام بعدی:

- ادامه با گزینه های کم ریسک تر: بررسی loop carouselهای صفحه اول و queryهای باقی مانده محصولات/QA.
- برای کاهش جدی تر Woo Wallet، ابتدا باید یک سناریوی تست کامل خرید و شارژ کیف پول آماده شود.

## مرحله تکمیلی صفحه اول: کاهش آیتم های پنهان در carouselها

تاریخ اجرا: 2026-07-26

هدف:

- ادامه بهینه سازی صفحه اول بعد از کاهش های قبلی.
- کاهش حجم HTML و تعداد post/meta/revision lookupهایی که Elementor برای آیتم های carousel آماده می کند.
- حفظ ظاهر viewport اول تا حد ممکن.

ابزارهای اضافه شده برای تحلیل خلاصه تر:

```text
docs/tools/query-target-summary.php
docs/tools/show-table-indexes.php
docs/tools/explain-elementor-autosave-query.php
```

وضعیت قبل از تغییر:

```text
URI: /lastrahbar/
HTML bytes: 472888
Queries: 270 تا 275 بسته به run
DB time: حدود 143ms تا 159ms
```

جزئیات سه loop-carousel صفحه اول، post ID 1271:

```text
ec2ffe4 | loop-carousel | template_id=35198 | QA | slides_to_show=4 | posts_per_page=8
c375f86 | loop-carousel | product skin | template_id=24557 | include term 162 | posts_per_page مقدار صریح نداشت
e3b8112 | loop-carousel | product skin | template_id=24557 | exclude term 162 | slides_to_show=4 | posts_per_page=8
```

قالب های داخلی:

```text
template 35198 | related questions | 1 widget: icon-box
template 24557 | Related product | 5 widgets:
- theme-post-featured-image
- woocommerce-product-title
- icon-list
- heading
- woocommerce-product-price
```

تحلیل query target قبل از تغییر:

```text
Single post lookup queries: 37
Meta batch queries: 42
Revision lookup queries: 27

Top meta batches:
5 free products
8 paid products
8 QA items
27 nav_menu_item
6 linked menu pages
```

تحلیل revision lookup:

```text
26x از مسیر:
ElementorPro\Modules\ThemeBuilder\Documents\Theme_Document->before_get_content
ElementorPro\Modules\ThemeBuilder\Classes\Preview_Manager->switch_to_preview_query
Elementor\Core\Documents_Manager->get_doc_or_auto_save
Elementor\Core\Base\Document->get_autosave_id
Elementor\Utils::get_post_autosave
```

برای این مسیر کدهای زیر بررسی شد:

```text
wp-content/plugins/elementor-pro/modules/theme-builder/classes/preview-manager.php
wp-content/plugins/elementor-pro/modules/theme-builder/documents/theme-document.php
wp-content/plugins/elementor/core/documents-manager.php
wp-content/plugins/elementor/core/base/document.php
wp-content/plugins/elementor/includes/utils.php
```

نتیجه بررسی revision:

- `get_doc_or_auto_save()` در Elementor هنگام render سندهای Theme Builder، autosave را هم چک می کند.
- تابع `Elementor\Utils::get_post_autosave()` فیلتر مستقیم برای bypass امن ندارد.
- ایندکس های جدول `wp_posts` بررسی شد و ایندکس `parent_type_idx (post_parent, post_type)` از قبل وجود داشت.
- `EXPLAIN` برای نمونه های `1271` و `39885` نشان داد MySQL عملا از `post_name` به شکل range استفاده می کند و برای نمونه ها حدود 1 تا 2 ردیف را بررسی می کند.
- بنابراین در این مرحله ایندکس جدید اضافه نشد؛ مشکل اصلی تعداد فراخوانی Elementor است، نه نبود ایندکس.

تغییر اعمال شده:

چون هر دو carousel مقدار `slides_to_show=4` داشتند، مقدار `posts_per_page` آنها از 8 به 4 کاهش داده شد تا آیتم های پنهان/غیرضروری در load اولیه آماده نشوند.

```bash
php docs/tools/elementor-update-widget-setting.php 1271 ec2ffe4 posts_per_page 4 "before homepage QA carousel posts_per_page 8-to-4"
php docs/tools/elementor-update-widget-setting.php 1271 e3b8112 posts_per_page 4 "before homepage paid carousel posts_per_page 8-to-4"
```

Backupهای ایجاد شده:

```text
backup_id=9  | post_id=1271 | before homepage QA carousel posts_per_page 8-to-4
backup_id=10 | post_id=1271 | before homepage paid carousel posts_per_page 8-to-4
```

تایید سلامت بعد از تغییر:

```text
Post ID: 1271
_elementor_data bytes: 106262
JSON valid: yes
```

وضعیت نهایی تنظیمات:

```text
ec2ffe4 | posts_per_page=4
e3b8112 | posts_per_page=4
c375f86 | بدون تغییر
```

نکته اندازه گیری:

- اولین audit بعد از تغییر شامل rebuild cache المنتور بود و query/write اضافه داشت؛ آن عدد معیار نهایی نیست.
- بعد از warm شدن cache، اندازه گیری معتبرتر اجرا شد.

عدد warm بعد از تغییر:

```text
URI: /lastrahbar/
HTML bytes: 426581
Queries: 256
DB time ms: 123.29
```

تحلیل target بعد از تغییر:

```text
Single post lookup queries: 33
Meta batch queries: 38
Revision lookup queries: 19

Top meta batches:
5 free products
4 paid products
4 QA items
27 nav_menu_item
6 linked menu pages
```

اثر تقریبی نسبت به عدد قبل همین مرحله:

```text
Queries: حدود 270-275 -> 256
HTML bytes: 472888 -> 426581
کاهش HTML: حدود 46KB
Revision lookups: 27 -> 19
Meta batch queries: 42 -> 38
Single post lookups: 37 -> 33
```

Rollback:

برای برگشت مرحله دوم صفحه اول، یکی از دو مسیر زیر قابل استفاده است:

```bash
php docs/tools/elementor-restore-postmeta-backup.php 9
php docs/tools/elementor-restore-postmeta-backup.php 10
```

یا تنظیم دستی دوباره:

```bash
php docs/tools/elementor-update-widget-setting.php 1271 ec2ffe4 posts_per_page 8 "rollback homepage QA carousel posts_per_page 4-to-8"
php docs/tools/elementor-update-widget-setting.php 1271 e3b8112 posts_per_page 8 "rollback homepage paid carousel posts_per_page 4-to-8"
```

تصمیم:

- تغییر حفظ شد، چون viewport اول carousel با `slides_to_show=4` همچنان ظرفیت 4 آیتم دارد و load اولیه سبک تر شد.
- کاهش بیشتر در این بخش دیگر بیشتر تصمیم محتوایی/فروش است، نه صرفا فنی.
- مسیرهای بعدی صفحه اول: بررسی queryهای option تکی پرتکرار، منوی بزرگ header، و سپس رفتن سراغ صفحات مهم بعدی با همین روش اندازه گیری.

## اندازه گیری مجدد صفحه پروژه بعد از تغییرات مشترک

تاریخ اجرا: 2026-07-26

URL:

```text
/lastrahbar/tax-consulting-services/lan-pricingoffancialprojects/
```

دستور:

```bash
php docs/tools/query-audit.php /lastrahbar/tax-consulting-services/lan-pricingoffancialprojects/ --all-options
```

نتیجه:

```text
Status: 200
HTML bytes: 172702
Queries: 172
DB time ms: 95.49
```

گروه های مهم:

```text
66x SELECT option_value FROM wp_options WHERE option_name = ...
20x SELECT * FROM wp_posts WHERE ID = ...
14x SELECT post_id, meta_key, meta_value FROM wp_postmeta WHERE post_id IN (single id)
5x Elementor autosave/revision lookup
Rank Math Redirections:
- SELECT active redirects with sources LIKE ...
- SELECT active redirects ORDER BY updated DESC
- SELECT redirections cache by object_id/from_url
```

تحلیل:

- صفحه پروژه نسبت به صفحه اول سبک تر است و دیگر loop سنگین محصول/QA ندارد.
- بخش قابل توجهی از queryها از header/menu، option lookupهای عمومی افزونه ها، Elementor document load و Rank Math Redirections می آید.
- کوئری `sources LIKE '%...%'` در Rank Math ذاتا با index بهینه نمی شود، چون wildcard از ابتدای عبارت دارد؛ با 136 redirect فعلی زمان آن حدود چند میلی ثانیه است و در این مرحله تغییر مستقیم روی منطق redirect انجام نشد.
- INSERT/DELETE مربوط به `itsec-lock-cron_test_fail_safe` هنوز گهگاهی دیده می شود، اما storm قبلی `ALTER TABLE wp_itsec_geolocation_cache` دیگر دیده نشد.

تصمیم:

- برای صفحه پروژه در این مرحله تغییر محتوایی/ساختاری اعمال نشد.
- چون اعداد این صفحه در محدوده قابل قبول تر هستند، اولویت بعدی همچنان صفحه اول، صفحات محصول پرترافیک، و بعد صفحات خدمات/مقالات است.

## مرحله option lookup: ساخت defaultهای هم رفتار برای optionهای missing

تاریخ اجرا: 2026-07-26

هدف:

- کاهش queryهای تکی از نوع:

```sql
SELECT option_value FROM wp_options WHERE option_name = ... LIMIT 1
```

- فقط برای optionهایی که نبودن آنها در کد افزونه با یک مقدار default مشخص و هم رفتار معادل است.
- پرهیز از دستکاری optionهای حساس مثل license، migration، wallet، checkout، cache و تنظیمات امنیتی.

ابزارهای اضافه شده:

```text
docs/tools/query-option-summary.php
docs/tools/add-missing-default-options.php
docs/tools/rollback-added-default-options.php
```

تحلیل قبل از تغییر:

```bash
php docs/tools/query-option-summary.php /lastrahbar/ --limit=35
php docs/tools/query-option-summary.php /lastrahbar/tax-consulting-services/lan-pricingoffancialprojects/ --limit=35
```

صفحه اول قبل از این مرحله:

```text
Single option lookup names: 67
Queries: حدود 256 تا 262 در runهای گرم بعد از کاهش carousel
```

گروه های انتخاب شده برای default سازی:

### Elementor experiments

در کد Elementor بررسی شد:

```text
wp-content/plugins/elementor/core/experiments/manager.php
```

منطق کلیدی:

```php
$experimental_data['state'] = $this->get_saved_feature_state( $options['name'] );

if ( empty( $experimental_data['state'] ) ) {
	$experimental_data['state'] = self::STATE_DEFAULT;
}
```

نتیجه:

- نبودن option آزمایش Elementor یعنی state برابر `default`.
- ذخیره مقدار `default` همان رفتار را حفظ می کند و همچنان اگر default خود Elementor در نسخه های بعدی عوض شود، state از default پیروی می کند.

### Classic Editor

در کد Classic Editor بررسی شد:

```text
wp-content/plugins/classic-editor/classic-editor.php
```

activation default:

```php
add_option( 'classic-editor-replace', 'classic' );
add_option( 'classic-editor-allow-users', 'disallow' );
```

نتیجه:

- ذخیره همین دو مقدار، رفتار پیش فرض خود پلاگین است.

### WordPress/WooCommerce defaults

موارد کم ریسک:

```text
medium_crop = 0
medium_large_crop = 0
large_crop = 0
woocommerce_catalog_columns = 4
woocommerce_store_pages_only = no
```

برای `woocommerce_catalog_columns` در کد WooCommerce مقدار default برابر 4 دیده شد:

```text
wp-content/plugins/woocommerce/includes/wc-template-functions.php
```

### Hello Elementor

در کد Hello Elementor بررسی شد:

```text
wp-content/themes/hello-elementor/modules/admin-home/components/settings-controller.php
```

منطق کلیدی:

```php
if ( isset( $option ) && ( 'true' === $option ) && is_callable( $tweak_callback ) ) {
	$tweak_callback();
}
```

نتیجه:

- نبودن option و مقدار خالی هر دو باعث می شوند tweak اعمال نشود.
- settingها در `register_setting` مقدار default خالی دارند.
- بنابراین ذخیره رشته خالی برای 6 setting، رفتار موجود را حفظ می کند.

دستور اجرا:

```bash
php docs/tools/add-missing-default-options.php
php -r "require 'wp-load.php'; wp_cache_flush(); echo 'cache flushed'.PHP_EOL;"
```

گزینه های اضافه شده:

```text
Elementor experiment defaults: 18 option با value=default و autoload=yes
Classic Editor defaults: 2 option با value classic/disallow و autoload=yes
WordPress/WooCommerce defaults: 5 option با مقدارهای 0/4/no و autoload=yes
Hello Elementor defaults: 6 option با value خالی و autoload=yes
```

جمع کل optionهای اضافه شده:

```text
31 option کوچک
```

نکته cache:

- بعد از اضافه کردن optionهای autoload، `wp_cache_flush()` اجرا شد تا `alloptions` کش شده با وضعیت جدید همخوان شود.
- روی هاست هم بعد از اجرای این مرحله باید cache/object cache/LiteSpeed پاک شود.

نتیجه اندازه گیری بعد از flush:

### صفحه اول

```text
URL: /lastrahbar/
HTML bytes: 426581
Queries: 230
DB time ms: 156.98
Single option lookup names: 36
```

مقایسه:

```text
قبل از مرحله option:
Queries: حدود 256
Single option lookup names: 67

بعد از مرحله option:
Queries: حدود 230
Single option lookup names: 36
```

### صفحه پروژه

```text
URL: /lastrahbar/tax-consulting-services/lan-pricingoffancialprojects/
HTML bytes: 172702
Queries: 142
DB time ms: 96.76
```

مقایسه:

```text
قبل از مرحله option:
Queries: حدود 172

بعد از مرحله option:
Queries: حدود 142
```

### محصول نمونه

```text
URL: /lastrahbar/product/gold-accounting-training/
HTML bytes: 261156
Queries: 201
DB time ms: 136.83
```

مقایسه:

```text
قبل از مرحله option:
Queries: حدود 232

بعد از مرحله option:
Queries: حدود 201
```

Rollback:

برای برگشت optionهایی که با این ابزار ساخته شده اند:

```bash
php docs/tools/rollback-added-default-options.php
php -r "require 'wp-load.php'; wp_cache_flush(); echo 'cache flushed'.PHP_EOL;"
```

منطق rollback:

- فقط optionهایی حذف می شوند که در جدول `wp_codex_added_option_backups` ثبت شده باشند.
- اگر مقدار فعلی option بعداً توسط ادمین یا افزونه تغییر کرده باشد، حذف نمی شود.

گزینه هایی که فعلاً تغییر داده نشدند:

```text
uninstall_plugins
itsec_temp_whitelist_ip
itsec-lock-cron_test_fail_safe
solid_security_user_actions
elementor_icon_manager_needs_update
elementor_one_access_token
elementor_onboarding_progress
elementor_typekit-data
rank_math_ca_credits
rank_math_siteurl_mismatch_notice_dismissed
woocommerce_* گزینه های migration/feature/license/cache
woo_wallet_* گزینه های مربوط به wallet/action settings
litespeed.* گزینه های cache/image optimization
perfmatters_* گزینه های script manager
```

دلیل عدم تغییر:

- بعضی از این optionها به migration، license، اتصال حساب، cache، checkout، wallet یا امنیت مربوط هستند.
- مقدار پیش فرض قطعی یا بدون اثر برای همه آنها از کد با اطمینان کافی استخراج نشد.
- سود هر کدام فقط یک query است، پس تغییر بدون اطمینان ارزش ریسک ندارد.

## مرحله writeهای frontend و پاکسازی WP-Cron

تاریخ اجرا: 2026-07-26

هدف:

- حذف writeهای بی اثر از frontend.
- کاهش اندازه option کران وردپرس.
- جلوگیری از lock/write تکراری Solid Security در درخواست های عادی.
- ادامه اندازه گیری صفحات مهم بعد از warm شدن cache.

ابزارهای اضافه شده:

```text
docs/tools/query-write-summary.php
docs/tools/show-options.php
docs/tools/itsec-cron-status.php
docs/tools/wp-cron-event-status.php
docs/tools/wp-cron-summary.php
docs/tools/cleanup-empty-cron-and-schedule-itsec.php
docs/tools/schedule-itsec-cron-test.php
docs/tools/restore-option-value-backup.php
```

### تشخیص writeهای Elementor

در اولین اجرای برخی صفحات، writeهای زیر دیده شد:

```text
UPDATE wp_options ... Elementor icon cache
INSERT wp_postmeta ... _elementor_css
INSERT wp_postmeta ... _elementor_element_cache
```

تحلیل:

- این writeها بعد از گرم شدن cache تکرار نشدند.
- تغییر مستقیم روی آنها لازم نبود.

### حذف write بی اثر Rank Math Pro

در فایل زیر بررسی شد:

```text
wp-content/plugins/seo-by-rank-math-pro/plugin-core/functions/function-meta-hooks-rank-math-pro.php
```

کد مشکل دار:

```php
update_option( 'rank_math_registration_skip', 1 );
```

وضعیت option:

```text
rank_math_registration_skip | autoload=auto | bytes=1 | value=1
```

مشکل:

- فایل Rank Math Pro در هر request این `update_option` را اجرا می کند.
- مقدار فعلی دیتابیس رشته `1` است و مقدار جدید عدد `1`.
- در عمل این مسیر باعث write تکراری روی frontend می شد.

تغییر اعمال شده در mu-plugin:

```text
wp-content/mu-plugins/codex-performance.php
```

منطق:

```php
add_filter( 'pre_update_option_rank_math_registration_skip', function ( $value, $old_value ) {
	if ( (string) $old_value === '1' && (string) $value === '1' ) {
		return $old_value;
	}

	return $value;
}, 10, 2 );
```

اثر:

- write مربوط به `rank_math_registration_skip` حذف شد.
- رفتار Rank Math تغییر نکرد، چون مقدار قبلی و جدید از نظر معنایی یکی هستند.

Rollback:

- حذف همین filter از `wp-content/mu-plugins/codex-performance.php`.

### پاکسازی WP-Cron و Solid Security

قبل از تغییر:

```bash
php docs/tools/wp-cron-summary.php
php docs/tools/itsec-cron-status.php
php docs/tools/wp-cron-event-status.php itsec_cron_test
```

خروجی مهم:

```text
cron option bytes: 61622
timestamps: 1169
past timestamps: 1097
empty timestamps: 1096
itsec_cron_test: missing

Solid Security:
use_cron: true
cron_status: 1
cron_test_time: 1777466962
current_time_gmt: 1785059022
```

تحلیل:

- `cron_test_time` خیلی قدیمی بود.
- hook `itsec_cron_test` در WP-Cron وجود نداشت.
- به همین دلیل Solid Security در frontend وارد مسیر fail-safe می شد و روی هر request lock می ساخت:

```text
INSERT IGNORE INTO wp_options ... itsec-lock-cron_test_fail_safe
UPDATE wp_options ... itsec-lock-cron_test_fail_safe
DELETE FROM wp_options ... itsec-lock-cron_test_fail_safe
```

پاکسازی انجام شده:

```bash
php docs/tools/cleanup-empty-cron-and-schedule-itsec.php
```

نتیجه:

```text
backup_id=1
timestamps_before=1169
empty_timestamps_removed=1096
timestamps_after=73
```

سپس زمان بندی Solid Security با backup جدا هماهنگ شد:

```bash
php docs/tools/schedule-itsec-cron-test.php
```

Backupهای ایجاد شده:

```text
backup_id=1 | option=cron | قبل از حذف timestampهای خالی
backup_id=2 | option=itsec-storage | قبل از تلاش اول schedule
backup_id=3 | option=itsec-storage | قبل از schedule نهایی
```

وضعیت بعد:

```text
wp-cron-summary:
timestamps: 74
past timestamps: 1
empty timestamps: 0

wp-cron-event-status itsec_cron_test:
next: 1785098947
args: [1785098947]

itsec-cron-status:
use_cron: true
cron_status: 1
cron_test_time: 1785102381
lock_option: missing
```

نکته:

- در cron فعلی دو event آینده برای `itsec_cron_test` دیده شد، اما writeهای frontend متوقف شدند.
- چون eventها آینده هستند و hook متعلق به خود Solid Security است، فعلاً پاکسازی تهاجمی تر روی eventهای واقعی انجام نشد.
- اگر روی هاست WP-Cron یا server cron درست اجرا نشود، ممکن است بعد از گذشت بازه تست، Solid Security دوباره وارد fail-safe شود. بنابراین روی هاست باید اجرای cron بررسی شود.

Rollback:

برای برگشت raw optionهای backup شده:

```bash
php docs/tools/restore-option-value-backup.php 1
php docs/tools/restore-option-value-backup.php 3
```

سپس:

```bash
php -r "require 'wp-load.php'; wp_cache_flush(); echo 'cache flushed'.PHP_EOL;"
```

### اندازه گیری write بعد از تغییر

```bash
php docs/tools/query-write-summary.php /lastrahbar/
php docs/tools/query-write-summary.php /lastrahbar/lan-learn/
php docs/tools/query-write-summary.php /lastrahbar/lan-software/
php docs/tools/query-write-summary.php /lastrahbar/rahbardesk-2/
```

نتیجه:

```text
/lastrahbar/              | Writes: 0
/lastrahbar/lan-learn/    | Writes: 0
/lastrahbar/lan-software/ | Writes: 0
/lastrahbar/rahbardesk-2/ | Writes: 0
```

### اندازه گیری query بعد از این مرحله

صفحه اول:

```text
URL: /lastrahbar/
HTML bytes: 426581
Queries: 220
DB time ms: 116.76
```

محصول نمونه:

```text
URL: /lastrahbar/product/gold-accounting-training/
HTML bytes: 261156
Queries: 191
DB time ms: 103.72
```

صفحه پروژه:

```text
URL: /lastrahbar/tax-consulting-services/lan-pricingoffancialprojects/
HTML bytes: 172702
Queries: 132
DB time ms: 72.79
```

لندینگ آموزش:

```text
URL: /lastrahbar/lan-learn/
HTML bytes: 164268
Queries: 142
DB time ms: 98.15
Writes: 0
```

لندینگ نرم افزار:

```text
URL: /lastrahbar/lan-software/
HTML bytes: 107220
Queries: 119
DB time ms: 93.21
Writes: 0
```

راهبر دسک:

```text
URL: /lastrahbar/rahbardesk-2/
HTML bytes: 173233
Queries: 140
DB time ms: 99.86
Writes: 0
```

جمع بندی این مرحله:

- صفحه اول از عدد بعد از مرحله option یعنی حدود 230 query به 220 query رسید.
- محصول نمونه از حدود 201 query به 191 query رسید.
- صفحه پروژه از حدود 142 query به 132 query رسید.
- writeهای frontend که قبلاً از Rank Math و Solid Security دیده می شدند، در صفحات تست شده به صفر رسیدند.
- option کران وردپرس از 1169 timestamp به 74 timestamp واقعی/غیرخالی کاهش پیدا کرد.
## مرحله ۱۰: کاهش یک query تکراری در صفحات محصول ووکامرس

### هدف

در بررسی صفحه محصول سنگین‌تر:

```text
/lastrahbar/product/education-ai-accounting/
```

مشخص شد option زیر در صفحه محصول به صورت جداگانه از دیتابیس خوانده می‌شود:

```text
woocommerce_review_rating_verification_label | autoload=no | bytes=3 | value=yes
```

این option کوچک، موجود و از خانواده تنظیمات review ووکامرس است. دو option هم‌خانواده آن از قبل autoload بودند:

```text
woocommerce_review_rating_required | autoload=on | value=no
woocommerce_review_rating_verification_required | autoload=on | value=no
```

بنابراین autoload کردن این option برای کاهش یک SELECT تکراری در صفحات محصول، تغییر کم‌ریسک محسوب شد.

### دستور اجرا روی لوکال

```bash
php docs/tools/update-option-autoload.php yes "autoload WooCommerce review verification label for product pages" woocommerce_review_rating_verification_label
php -r "require 'wp-load.php'; wp_cache_flush(); echo 'cache flushed'.PHP_EOL;"
```

نتیجه:

```text
Updated woocommerce_review_rating_verification_label: no -> yes; backup_id=17
cache flushed
```

### دستور rollback در صورت نیاز

این تغییر در جدول `wp_codex_option_autoload_backups` با `backup_id=17` بکاپ شد. برای برگشت روی دیتابیس هاست باید مقدار autoload همین option از `yes` به مقدار قبلی `no` برگردد.

نمونه دستور SQL:

```sql
UPDATE wp_options
SET autoload = 'no'
WHERE option_name = 'woocommerce_review_rating_verification_label';
```

بعد از rollback، کش باید پاک شود.

### نتیجه اندازه‌گیری بعد از تغییر

پاس دوم بعد از پاک کردن کش:

```text
url                                                        status  queries  html_bytes  db_ms   option_reads  writes
/lastrahbar/product/education-ai-accounting/               200     209      274935      111.35  34            0
/lastrahbar/product/gold-accounting-training/              200     191      261156      103.58  34            0
/lastrahbar/                                               200     220      426581      111.43  34            0
```

جمع‌بندی این مرحله:

- صفحه محصول `education-ai-accounting` از 210 query به 209 query رسید.
- صفحه محصول نمونه `gold-accounting-training` در همان عدد 191 query ماند.
- صفحه اول در همان عدد 220 query ماند.
- هیچ write جدیدی در frontend دیده نشد.

این تغییر کوچک است، اما برای صفحات محصول پرتکرار ارزش دارد چون یک option خوانی غیرضروری را از مسیر render حذف می‌کند.
## مرحله ۱۱: صریح کردن تعداد آیتم‌های carousel محصولات رایگان صفحه اول

### هدف

بعد از کاهش carouselهای قبلی، در صفحه اول هنوز یک `loop-carousel` محصولات رایگان با شناسه widget زیر وجود داشت که مقدار `posts_per_page` صریح نداشت:

```text
Post ID: 1271
Widget ID: c375f86
Template ID: 24557
Term ID: 162
```

در گزارش query، این carousel قبل از تغییر یک batch متای ۵ محصول رایگان می‌ساخت:

```text
1x | 5 IDs | product | آموزش رایگان ...
```

برای هم‌راستا شدن با بقیه carouselهای صفحه اول و کاهش خروجی صفحه، مقدار `posts_per_page` این widget روی ۴ تنظیم شد.

### دستور اجرا روی لوکال

```bash
php docs/tools/elementor-update-widget-setting.php 1271 c375f86 posts_per_page 4 "before homepage free product carousel explicit posts_per_page 4"
php -r "require 'wp-load.php'; wp_cache_flush(); echo 'cache flushed'.PHP_EOL;"
```

نتیجه:

```text
Updated post 1271 widget c375f86 setting posts_per_page:  -> 4
Backup ID (id): 11
cache flushed
```

نکته: اولین درخواست بعد از حذف cacheهای Elementor، یک write برای بازسازی cache/CSS داشت و query را موقتاً بالا نشان داد. پاس گرم بعدی مبنای مقایسه قرار گرفت.

### وضعیت widget بعد از تغییر

```text
Widget ec2ffe4 | posts_per_page=4
Widget c375f86 | posts_per_page=4
Widget e3b8112 | posts_per_page=4
```

### نتیجه اندازه‌گیری بعد از warm-up

```text
url                                                        status  queries  html_bytes  db_ms   option_reads  writes
/lastrahbar/                                               200     214      413840      119.86  34            0
/lastrahbar/tax-consulting-services/lan-pricingoffancialprojects/ 200 132   172702      69.42   34            0
/lastrahbar/product/education-ai-accounting/               200     209      274935      106.42  34            0
```

گزارش تفکیکی صفحه اول بعد از تغییر:

```text
HTML bytes: 413840
Queries: 214
DB time ms: 104.42
Single post lookup queries: 31
Meta batch queries: 36
Revision lookup queries: 17
Writes: 0
```

batch محصولات رایگان از ۵ محصول به ۳ محصول واقعی برگشتی کاهش یافت:

```text
1x | 3 IDs | product | آموزش رایگان محاسبه استهلاک در نرم افزار XERO ; آموزش رایگان حسابداری واردات ; دوره آموزش رایگان بهای تمام شده
```

جمع‌بندی این مرحله:

- صفحه اول از ۲۲۰ query به ۲۱۴ query رسید.
- حجم HTML صفحه اول از حدود 426581 bytes به 413840 bytes رسید.
- writeهای frontend بعد از warm-up همچنان صفر است.
- این تغییر محتوایی کوچک است و باید روی هاست بعد از اعمال، یک بررسی ظاهری کوتاه روی بخش محصولات رایگان صفحه اول انجام شود.

### rollback

این تغییر در جدول `wp_codex_postmeta_backups` با `id=11` ذخیره شد. برای rollback روی لوکال یا هاست:

```bash
php docs/tools/elementor-restore-postmeta-backup.php 11
php -r "require 'wp-load.php'; wp_cache_flush(); echo 'cache flushed'.PHP_EOL;"
```

## مرحله ۱۲: حذف missهای تکراری دو option کم‌ریسک ووکامرس

### هدف

بعد از مراحل قبلی، در صفحه اول هنوز تعدادی `get_option` برای optionهای missing دیده می‌شد. از بین آن‌ها فقط دو مورد انتخاب شد که مقدار پیش‌فرض آن‌ها در کد ووکامرس مشخص و رفتارشان معادل missing است:

```text
woocommerce_analytics_scheduled_import
woocommerce_pickup_location_settings
```

مواردی مثل `woocommerce_enable_delayed_account_creation` فعلاً تغییر نکردند، چون در بخش frontend و صفحه تنظیمات admin ووکامرس defaultهای متفاوت دیده شد و احتمال اثر روی checkout/account وجود داشت.

### شواهد کدی

در `OrdersScheduler` مقدار پیش‌فرض scheduled import برابر `no` است و اگر option وجود نداشته باشد، در نهایت همان حالت immediate/not scheduled استفاده می‌شود.

در `LocalPickupUtils` مقدار missing برای local pickup معادل `enabled=no`، `cost=''` و `tax_status=taxable` است.

### تغییر ابزار

فایل زیر برای پشتیبانی از مقدارهای آرایه‌ای کمی عمومی‌تر شد:

```text
docs/tools/add-missing-default-options.php
```

همچنین ابزار read-only زیر برای دیدن رکوردهای rollback اضافه شد:

```text
docs/tools/show-added-option-backups.php
```

### دستور اجرا روی لوکال

```bash
php docs/tools/add-missing-default-options.php
php -r "require 'wp-load.php'; wp_cache_flush(); echo 'cache flushed'.PHP_EOL;"
```

نتیجه:

```text
added | woocommerce_analytics_scheduled_import | value="no" | autoload=yes
added | woocommerce_pickup_location_settings | value={"enabled":"no","title":"Pickup","cost":"","tax_status":"taxable"} | autoload=yes
Added: 2
Skipped existing: 31
```

رکوردهای rollback:

```text
32 | woocommerce_analytics_scheduled_import | autoload=yes | value=no
33 | woocommerce_pickup_location_settings | autoload=yes | value=a:4:{...}
```

### نتیجه اندازه‌گیری

در اولین پاس بعد از تغییر، همه مسیرهای نمونه ۳ query کمتر شدند و `option_reads` از ۳۴ به ۳۱ رسید:

```text
/lastrahbar/                                      211 queries | option_reads 31 | writes 0
/lastrahbar/tax-consulting-services/...          129 queries | option_reads 31 | writes 0
/lastrahbar/product/education-ai-accounting/      206 queries | option_reads 31 | writes 0
/lastrahbar/product/gold-accounting-training/     188 queries | option_reads 31 | writes 0
```

در ادامه، Elementor option `_elementor_assets_data` را برای آیکن‌های SVG ساخت و چند درخواست warm-up موقت write داشتند. بعد از warm-up، direct audit صفحه اول پایدار و بدون write بود:

```text
URI: /lastrahbar/
HTML bytes: 413840
Queries: 211
Writes: 0
```

نکته اجرایی برای هاست:

- بعد از اجرای این مرحله روی هاست، یک بار صفحه اول و چند محصول مهم را باز کنید تا cache داخلی Elementor ساخته شود.
- سپس اندازه‌گیری را از پاس دوم یا سوم مبنا بگیرید.
- اگر در پاس اول write روی `_elementor_assets_data` دیده شد، warm-up محسوب شود؛ فقط اگر در پاس‌های بعدی تکرار شد باید بررسی شود.

### rollback

اسکریپت rollback امن فقط optionهایی را حذف می‌کند که مقدارشان هنوز با مقدار ثبت‌شده در جدول `wp_codex_added_option_backups` برابر باشد:

```bash
php docs/tools/rollback-added-default-options.php
php -r "require 'wp-load.php'; wp_cache_flush(); echo 'cache flushed'.PHP_EOL;"
```

برای rollback دستی این مرحله:

```sql
DELETE FROM wp_options
WHERE option_name IN (
  'woocommerce_analytics_scheduled_import',
  'woocommerce_pickup_location_settings'
);
```

## مرحله ۱۳: حذف ۵ miss خنثی دیگر از optionهای عمومی

### هدف

بعد از مرحله ۱۲، هنوز در همه صفحات تعدادی `get_option` تکراری برای optionهای missing دیده می‌شد. در این مرحله فقط optionهایی اضافه شدند که در کد افزونه مقدار پیش‌فرض خنثی و مشخص دارند یا مقدار missing و مقدار ذخیره‌شده رفتار یکسان ایجاد می‌کند.

optionهای اضافه‌شده:

```text
woocommerce_address_autocomplete_provider = ''
elementor_onboarding_progress = []
elementor_custom_tasks = []
elementor_role-manager = []
rank_math_siteurl_mismatch_notice_dismissed = ''
```

مواردی که عمداً تغییر نکردند:

- `woocommerce_hooked_blocks_version` چون روی Block Hooks ووکامرس اثر رفتاری دارد.
- `woocommerce_custom_orders_table_background_sync_mode` چون default آن وابسته به وضعیت HPOS/data sync است.
- `woocommerce_enable_delayed_account_creation` چون default frontend و admin در کد ووکامرس یکسان نبود.
- گزینه‌های Woo Wallet چون روی کیف پول/checkout/رفتار کاربر اثر مستقیم دارند.
- `rank_math_ca_credits` چون ساختار آرایه‌ای Content AI دارد.

### شواهد کدی

- `woocommerce_address_autocomplete_provider` در runtime با default خالی خوانده می‌شود.
- `elementor_onboarding_progress` در Elementor با default آرایه خالی `[]` خوانده می‌شود.
- `elementor_custom_tasks` در Elementor با default آرایه خالی `[]` خوانده می‌شود.
- `elementor_role-manager` در Role Manager المنتور با default آرایه خالی `[]` خوانده می‌شود.
- `rank_math_siteurl_mismatch_notice_dismissed` به صورت boolean بررسی می‌شود؛ missing و رشته خالی هر دو یعنی notice dismiss نشده است.

### تغییر ابزار

فایل زیر آپدیت شد:

```text
docs/tools/add-missing-default-options.php
```

### دستور اجرا روی لوکال

```bash
php docs/tools/add-missing-default-options.php
php -r "require 'wp-load.php'; wp_cache_flush(); echo 'cache flushed'.PHP_EOL;"
```

نتیجه:

```text
added | woocommerce_address_autocomplete_provider | value="" | autoload=yes
added | elementor_onboarding_progress | value=[] | autoload=yes
added | elementor_custom_tasks | value=[] | autoload=yes
added | elementor_role-manager | value=[] | autoload=yes
added | rank_math_siteurl_mismatch_notice_dismissed | value="" | autoload=yes
Added: 5
Skipped existing: 33
```

در انتهای اجرای لوکال یک هشدار حافظه از محیط Windows/PHP دیده شد:

```text
VirtualAlloc() failed: [0x000005af] The paging file is too small for this operation to complete
```

اما exit code صفر بود و بعداً وجود optionها و رکوردهای بکاپ جداگانه تأیید شد.

رکوردهای rollback:

```text
34 | woocommerce_address_autocomplete_provider
35 | elementor_onboarding_progress
36 | elementor_custom_tasks
37 | elementor_role-manager
38 | rank_math_siteurl_mismatch_notice_dismissed
```

### نتیجه اندازه‌گیری

بعد از پاک کردن کش:

```text
/lastrahbar/                                      206 queries | option_reads 26 | writes 0
/lastrahbar/rahbardesk-2/                         124 queries | option_reads 26 | writes 0
/lastrahbar/product/gold-accounting-training/     183 queries | option_reads 26 | writes 0
/lastrahbar/tax-consulting-services/lan-pricingoffancialprojects/ 124 queries | option_reads 26 | writes 0
```

direct audit صفحه اول:

```text
URI: /lastrahbar/
HTML bytes: 413840
Queries: 206
Single option lookup names: 26
Writes: 0
```

جمع‌بندی این مرحله:

- صفحه اول از ۲۱۱ query به ۲۰۶ query رسید.
- `option_reads` از ۳۱ به ۲۶ کاهش یافت.
- صفحه پروژه از ۱۲۹ به ۱۲۴ query رسید.
- صفحه راهبردسک از ۱۲۹ به ۱۲۴ query رسید.
- محصول نمونه طلا از ۱۸۸ به ۱۸۳ query رسید.
- write جدیدی در frontend پایدار دیده نشد.

### rollback

برای rollback کامل همه optionهایی که با ابزار default اضافه شده‌اند:

```bash
php docs/tools/rollback-added-default-options.php
php -r "require 'wp-load.php'; wp_cache_flush(); echo 'cache flushed'.PHP_EOL;"
```

برای rollback دستی فقط مرحله ۱۳:

```sql
DELETE FROM wp_options
WHERE option_name IN (
  'woocommerce_address_autocomplete_provider',
  'elementor_onboarding_progress',
  'elementor_custom_tasks',
  'elementor_role-manager',
  'rank_math_siteurl_mismatch_notice_dismissed'
);
```
## مرحله ۱۴ - حذف سه miss کم‌ریسک دیگر از optionهای فرانت‌اند

در این مرحله فقط optionهایی اضافه شدند که نبودنشان در کد افزونه با مقدار خالی/صفر هم‌رفتار است و تغییر رفتاری برای سایت ایجاد نمی‌کند:

- `litespeed.placeholder._summary` با مقدار آرایه خالی و `autoload=yes`
- `litespeed.img_optm.need_pull` با مقدار `0` و `autoload=yes`
- `perfmatters_script_manager` با مقدار آرایه خالی و `autoload=yes`

قبل از اعمال، کد LiteSpeed بررسی شد:

- `LiteSpeed\Root::get_summary()` در نبود `_summary` مقدار پیش‌فرض `array()` می‌دهد.
- `LiteSpeed\Img_Optm::need_pull()` مقدار `need_pull` را به عدد تبدیل می‌کند و نبودن option معادل `0` است.

کد Perfmatters نیز بررسی شد:

- `perfmatters_dequeue_scripts()` مقدار `perfmatters_script_manager` را می‌خواند و فقط وقتی آرایه دارای ruleهای `disabled` یا `enabled` باشد رفتار dequeue ایجاد می‌کند. آرایه خالی معادل نبودن تنظیمات است.

دستور اجراشده:

```powershell
php docs/tools/add-missing-default-options.php
php -r "require 'wp-load.php'; wp_cache_flush(); echo 'cache flushed' . PHP_EOL;"
php docs/tools/show-added-option-backups.php 8
```

رکوردهای برگشت‌پذیری ساخته‌شده:

- backup id `39`: `litespeed.placeholder._summary`
- backup id `40`: `litespeed.img_optm.need_pull`
- backup id `41`: `perfmatters_script_manager`

بنچمارک بعد از اعمال:

```text
/lastrahbar/                                                   203 queries | 413840 bytes | option_reads 23 | writes 0
/lastrahbar/rahbardesk-2/                                      121 queries | 173233 bytes | option_reads 23 | writes 0
/lastrahbar/product/gold-accounting-training/                  180 queries | 261156 bytes | option_reads 23 | writes 0
/lastrahbar/tax-consulting-services/lan-pricingoffancialprojects/ 121 queries | 172702 bytes | option_reads 23 | writes 0
```

audit مستقیم صفحه اول بعد از این مرحله:

```text
HTML bytes: 413840
Queries: 204
Single option lookup names: 23
Writes: 0
```

نتیجه: نسبت به مرحله ۱۳، در بنچمارک چندصفحه‌ای ۳ کوئری از هر URL کم شد و تعداد option missهای صفحه اول از ۲۶ به ۲۳ رسید. تفاوت ۲۰۳ در ابزار benchmark و ۲۰۴ در audit مستقیم ناشی از تفاوت مسیر اندازه‌گیری ابزارهاست؛ روند کاهش با همان ابزار benchmark معتبر است.

مواردی که آگاهانه در این مرحله دست نخورد:

- `elementor_icon_manager_needs_update`: نبودن option در Elementor به معنی اجازه migration است؛ اضافه کردن مقدار خالی می‌تواند معنی آن را عوض کند.
- `perfmatters_script_manager_settings`: دارای hook هنگام add_option است و می‌تواند مسیر تنظیمات Script Manager را فعال کند.
- optionهای Woo Wallet و HPOS/WooCommerce Blocks: ممکن است روی checkout، wallet، migration یا data sync اثر رفتاری داشته باشند.
- `uninstall_plugins` و `itsec_temp_whitelist_ip`: موجود هستند ولی autoload نیستند و نباید برای کاهش یک query به autoload منتقل شوند.

## مرحله ۱۵ - حذف دو option miss کم‌ریسک دیگر

بعد از مرحله ۱۴، دو option پرتکرار دیگر بررسی شد که نبودنشان با مقدار خالی هم‌رفتار بود و برای فرانت‌اند معنی عملیاتی جدید ایجاد نمی‌کرد:

- `wp_parsidate_acf` با مقدار آرایه خالی و `autoload=yes`
- `solid_security_user_actions` با مقدار آرایه خالی و `autoload=yes`

دستور اجراشده:

```powershell
php docs/tools/add-missing-default-options.php
php docs/tools/show-options.php wp_parsidate_acf solid_security_user_actions
php -r "require 'wp-load.php'; wp_cache_flush(); echo 'cache flushed' . PHP_EOL;"
php docs/tools/show-added-option-backups.php 8
```

رکوردهای برگشت‌پذیری ساخته‌شده:

- backup id `42`: `wp_parsidate_acf`
- backup id `43`: `solid_security_user_actions`

نتیجه بعد از flush:

```text
/lastrahbar/                                                   201 queries | 413840 bytes | option_reads 21 | writes 0
/lastrahbar/rahbardesk-2/                                      119 queries | 173233 bytes | option_reads 21 | writes 0
/lastrahbar/product/gold-accounting-training/                  178 queries | 261156 bytes | option_reads 21 | writes 0
/lastrahbar/tax-consulting-services/lan-pricingoffancialprojects/ 119 queries | 172702 bytes | option_reads 21 | writes 0
```

audit مستقیم صفحه اول:

```text
HTML bytes: 413840
Queries: 202
Single option lookup names: 21
Writes: 0
```

## مرحله ۱۶ - حذف کوئری‌های autosave غیرضروری Elementor Pro در فرانت‌اند عادی

در پاسخ به مشاهده عدد حدود ۴۰۰ در Query Monitor، صفحه اول دوباره با ابزار دقیق‌تر بررسی شد. ابزار CLI مهمان قبل از این مرحله `201` کوئری نشان می‌داد، اما خوشه اصلی هدررفت این بود:

```text
17x SELECT * FROM wp_posts WHERE post_parent = ? AND post_name LIKE ? AND post_modified_gmt > ? AND post_type = 'revision'
```

منبع ۱۶ مورد از این ۱۷ کوئری:

```text
ElementorPro\Modules\ThemeBuilder\Documents\Theme_Document->before_get_content
ElementorPro\Modules\ThemeBuilder\Classes\Preview_Manager->switch_to_preview_query
Elementor\Core\Documents_Manager->get_doc_or_auto_save
Elementor\Core\Base\Document->get_autosave_id
Elementor\Utils::get_post_autosave
```

تغییر اعمال‌شده در `wp-content/mu-plugins/codex-performance.php`:

- ساخت wrapper برای Preview Manager المنتور پرو.
- در فرانت‌اند عادی، یعنی نه admin، نه Ajax، نه Customizer، نه preview و نه Elementor preview، متدهای `switch_to_preview_query()` و `filter_query_control_args()` no-op شدند.
- در admin/editor/preview رفتار اصلی به delegate خود Elementor Pro واگذار می‌شود.
- hookهای قبلی Preview Manager حذف و همان hookها با wrapper دوباره ثبت شدند.

نتیجه بعد از flush:

```text
Guest /lastrahbar/: 185 queries | HTML bytes 413840 | option_reads 21 | writes 0
Admin user 2848 /lastrahbar/: 193 queries | HTML bytes 448277
Revision lookup queries: 17 -> 1
```

نکته: عدد لاگین‌شده به خاطر admin bar و رفتارهای کاربر مدیر HTML بزرگ‌تری دارد. با این حال در همین سناریو هم عدد حدود ۴۰۰ بازسازی نشد؛ بنابراین عدد دیده‌شده در Query Monitor احتمالاً شامل درخواست‌های متفاوت مرورگر، Ajax، asset/debug context یا وضعیت cache متفاوت بوده است.

## مرحله ۱۷ - batch کردن خواندن post/postmetaهای ثابت صفحه اول

بعد از مرحله ۱۶، خوشه بزرگ بعدی این بود:

```text
31x SELECT * FROM wp_posts WHERE ID = ? LIMIT 1
30x SELECT post_id, meta_key, meta_value FROM wp_postmeta WHERE post_id IN (?) ORDER BY meta_id ASC
```

این‌ها بیشتر مربوط به آبجکت‌های ثابت صفحه اول بودند: kit المنتور، header/footer/popup، floating button، صفحات منو، custom css و attachmentهای ثابت.

تغییر اعمال‌شده در `wp-content/mu-plugins/codex-performance.php`:

- روی درخواست صفحه اول، در hook `init`، این IDها با `_prime_post_caches( $ids, false, true )` وارد object cache زمان همان request می‌شوند.
- این کار فقط برای مسیر `/lastrahbar/` یا `/` انجام می‌شود و روی admin/Ajax/Customizer/preview اجرا نمی‌شود.
- هدف تغییر count بود، نه فقط بهتر کردن زمان query.

IDهای پرایم‌شده:

```text
3, 18, 19, 20, 141, 1244, 18210, 24340, 24371, 24374, 24423, 24557, 24559, 24563, 24695, 25541, 25986, 30326, 30737, 33249, 33641, 35198, 35669, 37709, 38528, 38977, 39936, 40323, 41157, 41752, 42188
```

نتیجه:

```text
قبل از prime: Guest /lastrahbar/ = 185 queries
بعد از prime: Guest /lastrahbar/ = 135 queries
بعد از جلو آوردن hook به init: Guest /lastrahbar/ = 134 queries
Admin user 2848 بعد از prime: 137 queries
```

جزئیات بعد از prime:

```text
Single post lookup queries: 31 -> 3
Meta batch queries: 36 -> 12
Revision lookup queries: 1
HTML bytes: 413840
```

## مرحله ۱۸ - حذف `SQL_CALC_FOUND_ROWS` از query قالب‌های Elementor در صفحه اول

در سناریوی مدیر، یک query داخلی Elementor برای `elementor_library` با `SQL_CALC_FOUND_ROWS` دیده شد. برای فرانت‌اند صفحه اول، روی queryهای `elementor_library` که meta filter `_elementor_template_type` دارند، مقدار `no_found_rows=true` تنظیم شد.

تغییر اعمال‌شده در `wp-content/mu-plugins/codex-performance.php`:

- hook `pre_get_posts`
- محدود به صفحه اول و فرانت‌اند عادی
- محدود به `post_type=elementor_library`
- فقط وقتی `meta_query` شامل `_elementor_template_type` باشد

نتیجه بعد از flush:

```text
Guest /lastrahbar/: 133 queries | HTML bytes 413840 | DB time 93.74ms | option_reads 21 | writes 0
Admin user 2848 /lastrahbar/: 136 queries | HTML bytes 448277
```

وضعیت فعلی صفحه اول نسبت به شروع همین دور:

```text
Guest: 201 -> 133 queries
Admin simulation user 2848: 193 after autosave fix -> 136 after prime/no_found_rows
Autosave/revision lookups: 17 -> 1
Single post lookups: 31 -> 3
Meta batch queries: 36 -> 12
```
