<?php
/**
 * Plugin Name: Codex LiteSpeed Cache Deployment Guide
 * Description: A comprehensive guide (mu-plugin wrapper) for configuring LiteSpeed Cache on production.
 * This file is SAFE — it does NOT change any settings. It only provides configuration arrays
 * that document the recommended settings for the production host.
 * 
 * To apply these settings, use the LiteSpeed Cache admin panel on the production server.
 * 
 * Created: 2026-07-26 (1405/05/04)
 */

defined( 'ABSPATH' ) || exit;

/**
 * ============================================================
 * LITESPEED CACHE — PRODUCTION CONFIGURATION GUIDE
 * ============================================================
 * 
 * Current State (localhost):
 *   - Cache enabled:       YES (litespeed.conf.cache = 1)
 *   - HTML minification:   YES (litespeed.conf.optm-html_min = 1)
 *   - CSS minification:    NO  (empty/unset)
 *   - JS minification:     NO  (empty/unset)
 *   - JS defer:            NO  (litespeed.conf.optm-js_defer = 0)
 *   - Lazy-load images:    NO  (empty/unset)
 *   - WebP:                NO  (empty/unset)
 *   - UCSS (unique CSS):   NO  (empty/unset)
 *   - CCSS (critical CSS): NO  (empty/unset)
 *   - VPI (viewport images): NO (empty/unset)
 *   - Object cache:        NO  (persistent = empty, though host/port configured)
 *   - Cache URI excludes:  NONE
 * 
 * Overlap with Perfmatters (see separate guide below):
 *   Both plugins compete for: emoji removal, dashicons, embeds, jQuery migrate,
 *   JS defer/delay, CSS minification, unused CSS removal, lazy-loading, fonts.
 *   ➜ MUST resolve overlap BEFORE enabling LiteSpeed optimization features.
 */

/**
 * STEP 1 — Check if LiteSpeed Server is Active
 * 
 * On production, run:
 *   curl -I https://rahbarhesab.com/
 * 
 * Look for:
 *   x-litespeed-cache: hit      ← Page cache is working!
 *   x-litespeed-cache: miss     ← Cache exists but not hit yet (warm it)
 *   x-litespeed-cache: HIT      ← Same as hit
 * 
 * If NO x-litespeed-cache header is present, the server may NOT be running
 * LiteSpeed Web Server (e.g. Apache/Nginx). In that case, LiteSpeed Cache plugin
 * CANNOT do full-page caching. Use Perfmatters or another caching solution.
 */

/**
 * STEP 2 — Resolve Overlap with Perfmatters
 * 
 * CRITICAL: Do NOT enable both plugins for the same optimization feature.
 * Choose ONE owner per feature. Recommended split:
 * 
 * ┌─────────────────────────────┬─────────────────┬──────────────────┐
 * │ Feature                     │ Owner            │ Disable in Other │
 * ├─────────────────────────────┼─────────────────┼──────────────────┤
 * │ Full-page caching           │ LiteSpeed Cache │ —                │
 * │ Browser caching (expires)   │ LiteSpeed Cache │ —                │
 * │ HTML minification           │ LiteSpeed Cache │ Perfmatters HTML │
 * │ CSS minification            │ Perfmatters     │ LiteSpeed CSS    │
 * │ JS minification             │ Perfmatters     │ LiteSpeed JS     │
 * │ JS defer/delay              │ Perfmatters     │ LiteSpeed JS     │
 * │ Unused CSS removal          │ Perfmatters     │ LiteSpeed UCSS   │
 * │ Critical CSS                │ Perfmatters     │ LiteSpeed CCSS   │
 * │ Lazy-load images            │ Perfmatters     │ LiteSpeed Media  │
 * │ Emoji/Dashicons/Embeds      │ Perfmatters     │ LiteSpeed Tuning │
 * │ WebP conversion             │ LiteSpeed Cache │ Perfmatters WebP │
 * │ Google Fonts local          │ Perfmatters     │ LiteSpeed Font   │
 * │ Object cache                │ LiteSpeed Cache │ —                │
 * └─────────────────────────────┴─────────────────┴──────────────────┘
 * 
 * WHY this split:
 * - LiteSpeed's full-page cache is superior when server is LiteSpeed.
 * - Perfmatters' JS/CSS handling (defer, delay, minify) is simpler and less prone to
 *   breaking layouts than LiteSpeed's aggressive optimization pipeline.
 * - Perfmatters' unused CSS removal at the plugin level gives more granular control.
 * - LiteSpeed's WebP is efficient when server handles it via .htaccess rewrite.
 * - Keeping Perfmatters cleanup (emojis, dashicons, etc.) is lighter to configure.
 * 
 * IMPORTANT: If the server is NOT LiteSpeed (no x-litespeed-cache header):
 *   → Move full-page caching to Perfmatters or another solution (e.g., WP Rocket).
 *   → Keep Perfmatters as the primary optimization plugin.
 *   → Remove or disable LiteSpeed Cache entirely.
 */

/**
 * STEP 3 — Configure LiteSpeed Cache (if server is LiteSpeed)
 * 
 * 3a. Cache Exclusions — CRITICAL FOR WOOCOMMERCE
 * 
 * These URIs must NEVER be cached (dynamic/cart/checkout/account):
 * 
 *   /cart/
 *   /checkout/
 *   /my-account/
 *   /wc-api/*
 *   /wc-ajax/*
 *   /wp-json/*
 *   /otp*
 *   /login*
 *   /callback*
 *   /webhook*
 * 
 * These cookies must vary the cache (different cache per user state):
 *   woocommerce_cart_hash
 *   woocommerce_items_in_cart
 *   wp_woocommerce_session_*
 *   comment_author_*
 * 
 * These user roles should never get cached pages:
 *   administrator
 *   editor
 *   shop_manager
 *   (any logged-in role that should see dynamic admin bars)
 * 
 * 3b. Cache TTL Recommendations
 * 
 *   Front page:      7 days (604800s) — unless content changes daily
 *   Public pages:    7 days (604800s)
 *   Product pages:   3 days (259200s) — price changes 
 *   Category pages:  1 day (86400s)   — inventory/availability changes
 *   Feed:            1 hour (3600s)
 *   Browser cache:   30 days (2592000s) — for static assets
 *   404 pages:       1 hour (3600s)
 * 
 * 3c. Optimization Features (enable ONE at a time, test each):
 * 
 *   ⚡ HTML Minification:           ON (already enabled)
 *   ⚡ CSS Minification:            OFF (use Perfmatters)
 *   ⚡ JS Minification:             OFF (use Perfmatters)
 *   ⚡ Load JS Deferred:            OFF (use Perfmatters defer_js)
 *   ⚡ Combine CSS:                 OFF (can break layouts)
 *   ⚡ Combine JS:                  OFF (can break layouts)
 *   ⚡ Generate UCSS (Unique CSS):  OFF (use Perfmatters remove_unused_css)
 *   ⚡ Generate CCSS (Critical CSS):OFF (use Perfmatters)
 *   ⚡ Load CSS Asynchronously:     OFF (can cause CLS issues)
 *   ⚡ Eliminate render-blocking:   OFF
 *   ⚡ Optimize images:             ON (LiteSpeed for WebP + Perfmatters for lazy)
 *     - WebP Replace:               ON (with .htaccess rewrite)
 *     - Lazy Load Images:           OFF (use Perfmatters)
 *     - Lazy Load Iframes:          OFF (use Perfmatters)
 *   ⚡ Database Optimizer:          ON (weekly schedule)
 * 
 * 3d. Object Cache (if Redis/Memcached available):
 * 
 *   Enable Object Cache with either:
 *   - Redis (recommended):  Install Redis on server + PhpRedis extension
 *   - Memcached:            Port 11211, localhost (currently configured but disabled)
 * 
 *   ⚠️  IMPORTANT: Test thoroughly after enabling. Object cache can conflict with
 *   WooCommerce HPOS, sessions, and transients if not configured correctly.
 */

/**
 * STEP 4 — Perfmatters Configuration for the Split Plan
 * 
 * Keep Perfmatters for:
 *   ✅ JS defer (+ delay 1 second)
 *   ✅ JS minification
 *   ✅ CSS minification
 *   ✅ Remove unused CSS (file method, async)
 *   ✅ Lazy-load images (exclude first 3)
 *   ✅ Lazy-load iframes
 *   ✅ Local Google Fonts (subsets: latin)
 *   ✅ Display swap for fonts
 *   ✅ Disable emojis, dashicons, embeds, RSD, shortlink, XML-RPC
 *   ✅ Remove jQuery migrate
 *   ✅ WooCommerce scripts & cart fragmentation disable
 *   ✅ Speculative prerender (moderate eagerness)
 *   ✅ Image dimensions + fade-in
 *   ✅ Preload critical images (first 3)
 * 
 * Disable in Perfmatters if LiteSpeed takes over:
 *   ❌ HTML minification (let LiteSpeed handle)
 *   ❌ WebP (let LiteSpeed handle)
 * 
 * Current Perfmatters settings (already correct for this split):
 *   - All above ✅ items ARE already enabled
 *   - defer_js:      enabled ✓
 *   - delay_js:      enabled, 1s ✓
 *   - minify_js:     enabled ✓
 *   - minify_css:    enabled ✓
 *   - remove_unused_css: enabled ✓
 *   - lazy_loading:  images + iframes ✓
 *   - local_google_fonts: enabled ✓
 *   - cleanup:       emojis, dashicons, embeds, migrate ✓
 */

/**
 * STEP 5 — Verification Checklist (run on production AFTER changes)
 * 
 * □ curl -I https://rahbarhesab.com/  →  x-litespeed-cache: hit
 * □ Cart page NOT cached (loads fresh each time)
 * □ Checkout page NOT cached
 * □ My Account page NOT cached
 * □ Admin sees uncached pages (no stale admin bar issues)
 * □ Product page shows correct price after update (cache purges properly)
 * □ Mini-cart updates after add/remove (AJAX works)
 * □ Mobile layout unchanged
 * □ No PHP warnings/errors in debug.log
 * □ Core Web Vitals improved (Lighthouse desktop & mobile)
 * □ Query Monitor shows reduced DB query count due to cache hits
 */

/**
 * STEP 6 — Rollback Plan
 * 
 * If any issues arise after enabling cache:
 * 1. Purge ALL cache:  LiteSpeed → Cache → Purge All
 * 2. Disable cache:     LiteSpeed → Cache → Enable Cache → OFF
 * 3. If layout broken:  Clear Perfmatters cache + Elementor cache
 * 4. If checkout broken: Check URI exclusions first, then disable cache
 * 5. Restore from:      Database backup (taken before changes)
 */

/**
 * STEP 7 — One-Time Production Audit Command
 * 
 * Run these on production (via WP-CLI or PHP shell):
 * 
 *   # Check LiteSpeed headers
 *   curl -I https://rahbarhesab.com/
 *   curl -I https://rahbarhesab.com/cart/
 *   curl -I https://rahbarhesab.com/checkout/
 * 
 *   # Check current cache status
 *   wp litespeed-option get cache
 *   wp litespeed-option get cache-uri_exc
 * 
 *   # Purge and warm
 *   wp litespeed-purge all
 *   wp litespeed-crawler trigger
 */
