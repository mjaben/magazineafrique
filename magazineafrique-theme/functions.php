<?php
/**
 * Magazine Afrique — Theme Functions & Engine Core
 *
 * @package MagazineAfrique
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('MAGAZINEAFRIQUE_VERSION')) {
    define('MAGAZINEAFRIQUE_VERSION', '1.9.26');
}

if (!defined('MAGAZINEAFRIQUE_XMAS_CAP')) {
    define('MAGAZINEAFRIQUE_XMAS_CAP', true);
}

/**
 * Render Seasonal Christmas Santa Cap Overlay for the Logo Area
 * Anchored cleanly onto the capital "M" inside .ma-logo-stage.
 *
 * @param string $context Unique placement suffix (header, drawer, footer) for SVG gradient IDs.
 */
if (!function_exists('magazineafrique_render_logo_xmas_cap')) {
    function magazineafrique_render_logo_xmas_cap($context = 'header') {
        $enabled = apply_filters('magazineafrique_show_xmas_cap', defined('MAGAZINEAFRIQUE_XMAS_CAP') && MAGAZINEAFRIQUE_XMAS_CAP, $context);
        if (!$enabled) {
            return;
        }
        $uid = preg_replace('/[^a-z0-9_-]/i', '', (string) $context);
        if ($uid === '') {
            $uid = 'header';
        }
        ?>
        <span class="ma-logo-xmas-cap ma-logo-xmas-cap--<?php echo esc_attr($uid); ?>" aria-hidden="true">
            <svg viewBox="0 0 88 60" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                <defs>
                    <linearGradient id="ma-xmas-red-<?php echo esc_attr($uid); ?>" x1="14" y1="8" x2="64" y2="44" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#E11D2E"/>
                        <stop offset="52%" stop-color="#B91C1C"/>
                        <stop offset="100%" stop-color="#7F1D1D"/>
                    </linearGradient>
                    <linearGradient id="ma-xmas-fur-<?php echo esc_attr($uid); ?>" x1="34" y1="37" x2="34" y2="54" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#FFFFFF"/>
                        <stop offset="65%" stop-color="#F7F3EB"/>
                        <stop offset="100%" stop-color="#E2D9CB"/>
                    </linearGradient>
                    <radialGradient id="ma-xmas-pom-<?php echo esc_attr($uid); ?>" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(71 25.5) rotate(48) scale(13)">
                        <stop offset="0%" stop-color="#FFFFFF"/>
                        <stop offset="65%" stop-color="#F6F1E8"/>
                        <stop offset="100%" stop-color="#D8CFC0"/>
                    </radialGradient>
                </defs>
                <!-- Velvet Crimson Crown & Draped Tail -->
                <path d="M12 43C13 20 26 6 44 6C58 6 68 14 74 26L63 30C60 22 55 19 49 20C52 27 54 34 55 41L12 43Z" fill="url(#ma-xmas-red-<?php echo esc_attr($uid); ?>)" stroke="#5C1111" stroke-width="1.35" stroke-linejoin="round"/>
                <!-- Draped Tail Crease Shadow -->
                <path d="M46 19C53 18 60 21 63.5 29L72 25.5C67.5 19 59.5 15 49 16.5L46 19Z" fill="#6B1212" opacity="0.42"/>
                <!-- Warm Velvet Highlight -->
                <path d="M19 37C21 22 30 12 43 10.5C33.5 14 26.5 23 24.5 37H19Z" fill="#FFF1E6" opacity="0.22"/>
                <!-- Signature Savannah Gold Seam Accent -->
                <path d="M13 41.2Q33.5 36.2 54.5 40.2" stroke="#F59E0B" stroke-width="1.6" stroke-linecap="round" opacity="0.88"/>
                <!-- Fluffy Ivory Pom-Pom -->
                <circle cx="74" cy="29" r="8.2" fill="url(#ma-xmas-pom-<?php echo esc_attr($uid); ?>)" stroke="#231F1D" stroke-opacity="0.26" stroke-width="1.25"/>
                <circle cx="71.4" cy="26.4" r="2.3" fill="#FFFFFF" opacity="0.9"/>
                <!-- Plush Scalloped Ivory Fur Cuff -->
                <path d="M10.5 42C6 43.2 6.2 51.8 13.2 52.6C18.5 53.5 24 52 29.5 51.5C35.2 51 41.2 51.4 47.2 52.1C55 52.8 60.8 48.2 59.2 42.6C58 38.6 52.5 38 47.2 39C40.2 37.3 31 37.3 24 39C18 38 13 39.4 10.5 42Z" fill="url(#ma-xmas-fur-<?php echo esc_attr($uid); ?>)" stroke="#231F1D" stroke-opacity="0.28" stroke-width="1.35" stroke-linejoin="round"/>
                <!-- Subtle Cuff Top Sheen -->
                <path d="M15 43.2C23.5 40.6 39.5 40.4 53 43.2" stroke="#FFFFFF" stroke-width="1.6" stroke-linecap="round" opacity="0.75"/>
            </svg>
        </span>
        <?php
    }
}

/**
 * Theme Setup
 */
if (!function_exists('magazineafrique_setup')) {
    function magazineafrique_setup() {
        // Translation support
        load_theme_textdomain('magazineafrique', __DIR__ . '/languages');

        // Feed links
        add_theme_support('automatic-feed-links');

        // Document title
        add_theme_support('title-tag');

        // Post thumbnails
        add_theme_support('post-thumbnails');

        // Custom image sizes optimized for editorial & Google Discover
        set_post_thumbnail_size(1200, 675, true);
        add_image_size('magazine-hero', 1200, 675, true);
        add_image_size('magazine-card', 600, 400, true);
        add_image_size('magazine-thumb', 300, 200, true);

        // Register Nav Menus
        register_nav_menus(array(
            'primary' => esc_html__('Main Menu (Header)', 'magazineafrique'),
            'footer'  => esc_html__('Footer Menu', 'magazineafrique'),
        ));

        // HTML5 support
        add_theme_support('html5', array(
            'search-form',
            'comment-form',
            'comment-list',
            'gallery',
            'caption',
            'style',
            'script',
        ));

        // Responsive embeds
        add_theme_support('responsive-embeds');

        // Custom Logo Support
        add_theme_support('custom-logo', array(
            'height'      => 80,
            'width'       => 320,
            'flex-width'  => true,
            'flex-height' => true,
        ));
    }
}
add_action('after_setup_theme', 'magazineafrique_setup');

/**
 * Enqueue scripts and styles
 */
if (!function_exists('magazineafrique_scripts')) {
    function magazineafrique_scripts() {
        $uri  = get_theme_file_uri();
        $path = get_theme_file_path();

        // Main compiled production styles (auto-serves minified bundle when available)
        $main_css_rel = file_exists($path . '/assets/css/main.min.css') ? '/assets/css/main.min.css' : '/assets/css/main.css';
        wp_enqueue_style(
            'magazineafrique-main',
            $uri . $main_css_rel,
            array(),
            MAGAZINEAFRIQUE_VERSION
        );

        // Theme style.css (auto-serves minified mirror when available)
        $theme_css_url = file_exists($path . '/assets/css/theme-style.min.css')
            ? $uri . '/assets/css/theme-style.min.css'
            : get_stylesheet_uri();
        wp_enqueue_style(
            'magazineafrique-style',
            $theme_css_url,
            array('magazineafrique-main'),
            MAGAZINEAFRIQUE_VERSION
        );

        // Main client script
        $main_js_rel = file_exists($path . '/assets/js/main.min.js') ? '/assets/js/main.min.js' : '/assets/js/main.js';
        wp_enqueue_script(
            'magazineafrique-script',
            $uri . $main_js_rel,
            array(),
            MAGAZINEAFRIQUE_VERSION,
            true
        );

        // Unified Reader Engine (Multilingual, Smart Scroll, Live Likes & Shares, Bookmarks, Dark Mode)
        $reader_js_rel = file_exists($path . '/assets/js/reader-engine.min.js') ? '/assets/js/reader-engine.min.js' : '/assets/js/reader-engine.js';
        wp_enqueue_script(
            'magazineafrique-reader-engine',
            $uri . $reader_js_rel,
            array(),
            MAGAZINEAFRIQUE_VERSION,
            true
        );

        // Detect reader country from proxy headers (Cloudflare, LiteSpeed, etc.)
        $detected_country = sanitize_text_field($_SERVER['HTTP_CF_IPCOUNTRY'] ?? $_SERVER['HTTP_X_COUNTRY_CODE'] ?? $_SERVER['GEOIP_COUNTRY_CODE'] ?? '');

        // Localize script with AJAX URL, nonce, and version (localized once to avoid duplicate global inline JSON)
        wp_localize_script('magazineafrique-script', 'magazineafrique_vars', array(
            'ajax_url'    => admin_url('admin-ajax.php'),
            'nonce'       => wp_create_nonce('magazineafrique_nonce'),
            'version'     => MAGAZINEAFRIQUE_VERSION,
            'geo_country' => $detected_country
        ));
    }
}
add_action('wp_enqueue_scripts', 'magazineafrique_scripts');

/**
 * Core Web Vitals & Lighthouse Performance Optimization Engine
 * - Preloads LCP hero WebP image with fetchpriority="high" in <head>
 * - Removes WP emoji bloat and unused logged-out dashicons
 * - Defers non-critical frontend JS and async-loads secondary plugin CSS
 * - Ensures below-the-fold images lazy-load cleanly with async decoding
 */
if (!function_exists('magazineafrique_preload_lcp_hero_image')) {
    function magazineafrique_preload_lcp_hero_image() {
        if (is_admin()) {
            return;
        }

        $thumb_id = 0;
        $size     = 'magazine-hero';
        $sizes    = '(max-width: 768px) 92vw, (max-width: 1200px) 58vw, 760px';

        if (is_front_page()) {
            $lead = get_posts(array(
                'numberposts'         => 1,
                'post_status'         => 'publish',
                'ignore_sticky_posts' => 1,
                'fields'              => 'ids',
                'no_found_rows'       => true,
            ));
            if (!empty($lead[0])) {
                $thumb_id = (int) get_post_thumbnail_id($lead[0]);
            }
        } elseif (is_singular('post')) {
            $thumb_id = (int) get_post_thumbnail_id(get_queried_object_id());
            $size     = 'large';
            $sizes    = '(max-width: 768px) 94vw, (max-width: 1200px) 66vw, 820px';
        }

        if (!$thumb_id) {
            return;
        }

        $src    = wp_get_attachment_image_url($thumb_id, $size);
        $srcset = wp_get_attachment_image_srcset($thumb_id, $size);
        if (!$src) {
            return;
        }

        echo '<link rel="preload" as="image" href="' . esc_url($src) . '"';
        if ($srcset) {
            echo ' imagesrcset="' . esc_attr($srcset) . '" imagesizes="' . esc_attr($sizes) . '"';
        }
        echo ' fetchpriority="high">' . "\n";
    }
    add_action('wp_head', 'magazineafrique_preload_lcp_hero_image', 2);
}

/**
 * Inline Minimal Critical Above-the-Fold CSS so Homepage, Single Posts & Archives
 * achieve instant FCP/LCP with zero FOUC and near-zero CLS while full CSS loads async.
 */
if (!function_exists('magazineafrique_inline_critical_css')) {
    function magazineafrique_inline_critical_css() {
        if (is_admin() || !(is_front_page() || is_singular('post') || is_archive() || is_home())) {
            return;
        }
        ?>
<style id="magazineafrique-critical-css">
*,*::before,*::after{box-sizing:border-box}
html,body{margin:0;padding:0;background:#FAF8F5;color:#171513;font-family:'Newsreader',Georgia,serif;-webkit-font-smoothing:antialiased;overflow-x:clip}
[data-theme="dark"],[data-theme="dark"] body{background:#0E0C0B;color:#FAF7F2}
img{max-width:100%;height:auto}
.hidden,.magafrique-splashscreen,.minimal-drawer-overlay,#magafrique-welcome-modal,#magafrique-push-banner,#magazineafrique-cookie-banner{display:none}
@media(display-mode:standalone){.magafrique-splashscreen{display:flex;position:fixed;inset:0;background:#171513;z-index:100000;align-items:center;justify-content:center}}
.container-editorial{width:100%;max-width:1280px;margin:0 auto;padding:0 1rem}
@media(min-width:768px){.container-editorial{padding:0 1.5rem}}
.site-masthead{background:#F6F1E8;border-bottom:2px solid #231F1D;position:sticky;top:0;z-index:40;width:100%;overflow-x:clip}
[data-theme="dark"] .site-masthead{background:#13110F;border-bottom-color:rgba(255,255,255,.16)}
.header-inner{display:flex;align-items:center;justify-content:space-between;height:64px;gap:.5rem}
@media(min-width:768px){.header-inner{height:76px}}
.header-left-cluster,.header-right-actions{display:flex;align-items:center;gap:.5rem}
.header-lang-pills{display:none}
@media(min-width:992px){.header-lang-pills{display:flex;align-items:center;gap:.35rem}}
.vintage-menu-btn{background:#FAF8F5;border:1.5px solid #231F1D;padding:4px 8px;font:700 .7rem/1 'JetBrains Mono',monospace;cursor:pointer;color:#171513}
[data-theme="dark"] .vintage-menu-btn{background:#171513;border-color:rgba(255,255,255,.25);color:#FAF7F2}
.brand-logo-wrap,.brand-nameplate-link{display:flex;align-items:center;justify-content:center;text-decoration:none}
.ma-logo-stage{position:relative;display:inline-flex;align-items:center;line-height:0}
.brand-logo-img{height:48px;width:auto;max-width:260px;object-fit:contain;display:block}
@media(max-width:640px){.brand-logo-img{height:36px;max-width:190px}}
@media(max-width:480px){.brand-logo-img{height:25px;max-width:115px}.header-right-actions #search-toggle{display:none}}
.logo-dark{display:none!important}.logo-light{display:block!important}
[data-theme="dark"] .logo-light{display:none!important}[data-theme="dark"] .logo-dark{display:block!important}
.ma-logo-xmas-cap{position:absolute;left:.4%;top:11.5%;width:17.5%;aspect-ratio:88/60;pointer-events:none;z-index:3;transform-origin:35% 78%;transform:rotate(-6deg)}
.ma-logo-xmas-cap svg{display:block;width:100%;height:100%}
.theme-toggle-btn,.header-action-icon-btn,.search-text-btn{background:none;border:none;color:inherit;padding:4px;display:inline-flex;align-items:center;cursor:pointer}
.theme-icon-sun{display:none}[data-theme="dark"] .theme-icon-moon{display:none}[data-theme="dark"] .theme-icon-sun{display:block}
.header-subscribe-pill{background:#B45309;color:#FAF7F2;padding:5px 10px;border-radius:3px;font:700 .72rem/1 'Plus Jakarta Sans',sans-serif;text-decoration:none}
.masthead-dateline-strip,.primary-nav-strip{border-top:1px solid rgba(35,31,29,.14);font-family:'JetBrains Mono',monospace;font-size:.68rem}
[data-theme="dark"] .masthead-dateline-strip,[data-theme="dark"] .primary-nav-strip{border-top-color:rgba(255,255,255,.1)}
.viewport-hero-section{margin:.75rem 0 1.75rem}
.viewport-hero-grid{display:grid;grid-template-columns:1fr;gap:1.75rem;align-items:stretch}
@media(min-width:992px){.viewport-hero-grid{grid-template-columns:1.55fr 1fr;gap:2.25rem}}
@media(max-width:768px){.viewport-hero-grid{display:flex;flex-wrap:nowrap;overflow-x:auto;gap:.85rem;scrollbar-width:none}.viewport-hero-grid>*{flex:0 0 92%;width:92%;max-width:92%}}
.hero-lead-card,.hero-telegraph-col{display:flex;flex-direction:column;height:100%}
.hero-kicker-cluster{display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;font:700 .68rem/1.2 'JetBrains Mono',monospace;text-transform:uppercase;color:#B45309}
.hero-lead-headline{font-family:'Playfair Display',Georgia,serif;font-size:clamp(1.55rem,2.2vw,2.15rem);font-weight:900;line-height:1.25;margin:.35rem 0 .45rem}
.hero-lead-headline a{color:inherit;text-decoration:none}
.hero-lead-deck{font-style:italic;font-size:.95rem;line-height:1.45;color:#575149;margin:0 0 .65rem}
[data-theme="dark"] .hero-lead-deck{color:#D6CEC3}
.hero-lead-figure{margin:0 0 .65rem;display:flex;flex:1 1 auto;min-height:200px}
.hero-lead-img-wrap{display:block;width:100%;aspect-ratio:16/9;max-height:335px;overflow:hidden;border-radius:4px;background:#231F1D}
.hero-lead-img{width:100%;height:100%;object-fit:cover;object-position:center top;display:block}
.hero-lead-footer{display:flex;justify-content:space-between;align-items:center;border-top:1px solid rgba(35,31,29,.14);padding-top:.55rem;font:600 .75rem 'JetBrains Mono',monospace}
.hero-lead-cta{color:#B45309;text-decoration:none}[data-theme="dark"] .hero-lead-cta{color:#FBBF24}
.article-title-main{font-family:'Newsreader','Playfair Display',Georgia,serif;font-weight:700;font-size:clamp(1.85rem,4.5vw,3rem);line-height:1.15;margin:.5rem 0 .75rem}
.vintage-featured-image-box{margin:1.25rem 0}
.vintage-framed-img{width:100%;height:auto;display:block;aspect-ratio:16/9;object-fit:cover}
</style>
        <?php
    }
    add_action('wp_head', 'magazineafrique_inline_critical_css', 3);
}

if (!function_exists('magazineafrique_perf_disable_bloat')) {
    function magazineafrique_perf_disable_bloat() {
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_filter('the_content_feed', 'wp_staticize_emoji');
        remove_filter('comment_text_rss', 'wp_staticize_emoji');
        remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
        remove_action('wp_head', 'wp_generator');
        remove_action('wp_head', 'wlwmanifest_link');
        remove_action('wp_head', 'rsd_link');
    }
    add_action('init', 'magazineafrique_perf_disable_bloat');
}

add_action('wp_enqueue_scripts', function() {
    if (!is_user_logged_in()) {
        wp_dequeue_style('dashicons');
    }
    if (is_front_page() || is_archive() || is_home()) {
        wp_dequeue_style('wp-block-library-theme');
        wp_dequeue_style('classic-theme-styles');
    }
}, 100);

add_filter('script_loader_tag', function($tag, $handle) {
    if (is_admin()) {
        return $tag;
    }
    $defer_handles = array(
        'magazineafrique-script',
        'magazineafrique-reader-engine',
        'magazineafrique-pwa',
        'magazineafrique-cookie-consent',
        'facebook-signal',
    );
    if (in_array($handle, $defer_handles, true) && strpos($tag, ' defer') === false && strpos($tag, ' async') === false) {
        return str_replace(' src=', ' defer src=', $tag);
    }
    return $tag;
}, 10, 2);

add_filter('style_loader_tag', function($html, $handle, $href, $media) {
    if (is_admin()) {
        return $html;
    }
    $async_handles = array('mc4wp-form-basic');
    $is_critical_page = is_front_page() || is_singular('post') || is_archive() || is_home();
    if ($is_critical_page) {
        $async_handles[] = 'magazineafrique-main';
        $async_handles[] = 'magazineafrique-style';
        $async_handles[] = 'wp-block-library';
    }
    if (in_array($handle, $async_handles, true)) {
        $preload = in_array($handle, array('magazineafrique-main', 'magazineafrique-style'), true)
            ? '<link rel="preload" as="style" href="' . esc_url($href) . '" data-no-optimize="1">' . "\n"
            : '';
        return $preload
            . '<link rel="stylesheet" id="' . esc_attr($handle) . '-css" href="' . esc_url($href) . '" media="print" onload="this.media=\'all\'" data-no-optimize="1">'
            . '<noscript><link rel="stylesheet" href="' . esc_url($href) . '" data-no-optimize="1"></noscript>' . "\n";
    }
    return $html;
}, 10, 4);

// LiteSpeed Cache Official Exclusions: prevent CSS Combine from re-blocking async stylesheets
// and prevent LiteSpeed JS Lazy-Load from hijacking above-the-fold LCP hero & logo images.
add_filter('litespeed_optm_css_exc', function($list) {
    if (!is_array($list)) {
        $list = array();
    }
    $list[] = 'main.min.css';
    $list[] = 'theme-style.min.css';
    $list[] = 'mc4wp-form-basic';
    return $list;
});

add_filter('litespeed_media_lazy_img_exc', function($list) {
    if (!is_array($list)) {
        $list = array();
    }
    $list[] = 'hero-lead-img';
    $list[] = 'vintage-framed-img';
    $list[] = 'brand-logo-img';
    $list[] = 'skip-lazy';
    $list[] = 'logo-1x.webp';
    $list[] = 'logo.webp';
    $list[] = 'logo-dark-1x.webp';
    $list[] = 'logo-dark.webp';
    return $list;
});

add_filter('wp_get_attachment_image_attributes', function($attr) {
    if (is_admin()) {
        return $attr;
    }
    if (empty($attr['decoding'])) {
        $attr['decoding'] = 'async';
    }
    if (empty($attr['loading']) && (empty($attr['fetchpriority']) || $attr['fetchpriority'] !== 'high')) {
        $attr['loading'] = 'lazy';
    }
    return $attr;
}, 20);

/**
 * Register Widget Area
 */
if (!function_exists('magazineafrique_widgets_init')) {
    function magazineafrique_widgets_init() {
        register_sidebar(array(
            'name'          => esc_html__('Editorial Sidebar', 'magazineafrique'),
            'id'            => 'sidebar-1',
            'description'   => esc_html__('Widgets added here appear in article and category sidebars.', 'magazineafrique'),
            'before_widget' => '<section id="%1$s" class="widget card-editorial p-4 mb-6 %2$s">',
            'after_widget'  => '</section>',
            'before_title'  => '<h4 class="font-serif font-bold text-base border-b border-[#E8E2D8] pb-2 mb-3 text-[#1C1917]">',
            'after_title'   => '</h4>',
        ));
    }
}
add_action('widgets_init', 'magazineafrique_widgets_init');

/**
 * Include Modular Features safely using __DIR__
 */
$inc_files = array(
    __DIR__ . '/inc/template-tags.php',
    __DIR__ . '/inc/paywall.php',
    __DIR__ . '/inc/ads.php',
    __DIR__ . '/inc/newsletter.php',
    __DIR__ . '/inc/subscribers-manager.php',
    __DIR__ . '/inc/ai-schema.php',
    __DIR__ . '/inc/pwa.php',
    __DIR__ . '/inc/push-notifications.php',
    __DIR__ . '/inc/r2-media.php',
    __DIR__ . '/inc/mail-template.php',
    __DIR__ . '/inc/onboarding-profile.php',
    __DIR__ . '/inc/admin-dashboard.php',
    __DIR__ . '/admin-theme/admin-theme.php',
    __DIR__ . '/inc/admin-security-login.php',
    __DIR__ . '/inc/brand-reach-ads.php',
    __DIR__ . '/inc/cookie-consent.php',
    __DIR__ . '/inc/seo.php'
);

foreach ($inc_files as $file) {
    if (file_exists($file)) {
        require_once $file;
    }
}

/**
 * Fetch & Cache Real Video Details from Official YouTube Playlist Atom Feed
 * Zero API key required; cached 30 minutes via WordPress Transients with curated fallback.
 *
 * @param string $playlist_id YouTube Playlist ID.
 * @param int    $limit       Max videos to return.
 * @return array List of video arrays (id, title, description, url, thumbnail, published, playlist_title).
 */
if (!function_exists('magazineafrique_get_youtube_playlist_videos')) {
    function magazineafrique_get_youtube_playlist_videos($playlist_id, $limit = 5) {
        $playlist_id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $playlist_id);
        $limit       = max(1, min(12, (int) $limit));

        if ($playlist_id === '') {
            return array();
        }

        $cache_key = 'ma_yt_pl_' . md5($playlist_id . '_' . $limit);
        $cached    = get_transient($cache_key);
        if (is_array($cached) && !empty($cached)) {
            return $cached;
        }

        $feed_url = 'https://www.youtube.com/feeds/videos.xml?playlist_id=' . rawurlencode($playlist_id);
        $response = wp_remote_get($feed_url, array(
            'timeout'    => 4,
            'user-agent' => 'MagazineAfrique/1.9 (+https://magazineafrique.org)',
        ));

        $videos = array();
        if (!is_wp_error($response) && (int) wp_remote_retrieve_response_code($response) === 200) {
            $body = wp_remote_retrieve_body($response);
            if ($body && function_exists('simplexml_load_string')) {
                $prev_errors = libxml_use_internal_errors(true);
                $xml = simplexml_load_string($body);
                libxml_clear_errors();
                libxml_use_internal_errors($prev_errors);

                if ($xml !== false) {
                    $pl_title = trim((string) $xml->title);
                    foreach ($xml->entry as $entry) {
                        if (count($videos) >= $limit) {
                            break;
                        }
                        $yt    = $entry->children('http://www.youtube.com/xml/schemas/2015');
                        $media = $entry->children('http://search.yahoo.com/mrss/');

                        $vid_id = trim((string) ($yt->videoId ?? ''));
                        if ($vid_id === '') {
                            continue;
                        }

                        $title = trim((string) $entry->title);
                        $raw_desc = '';
                        if (isset($media->group->description)) {
                            $raw_desc = (string) $media->group->description;
                        }
                        // Clean multi-line YouTube description into crisp editorial prose
                        $desc = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags($raw_desc)));
                        if ($desc === '') {
                            $desc = 'Official Magazine Afrique video despatch from the ' . ($pl_title ?: 'Continental Broadcast') . ' playlist.';
                        } elseif (mb_strlen($desc) > 280) {
                            $desc = rtrim(mb_substr($desc, 0, 277)) . '…';
                        }

                        $link = 'https://www.youtube.com/watch?v=' . $vid_id;
                        if (isset($entry->link['href'])) {
                            $href = trim((string) $entry->link['href']);
                            if ($href !== '') {
                                $link = $href;
                            }
                        }

                        $pub_raw = trim((string) $entry->published);
                        $pub_fmt = $pub_raw ? date_i18n('M j, Y', strtotime($pub_raw)) : '';

                        $videos[] = array(
                            'id'             => $vid_id,
                            'playlist_id'    => $playlist_id,
                            'playlist_title' => $pl_title ?: 'Broadcast Desk',
                            'title'          => $title,
                            'description'    => $desc,
                            'url'            => $link,
                            'thumbnail'      => 'https://i.ytimg.com/vi/' . $vid_id . '/hqdefault.jpg',
                            'published'      => $pub_fmt,
                        );
                    }
                }
            }
        }

        if (!empty($videos)) {
            set_transient($cache_key, $videos, 30 * MINUTE_IN_SECONDS);
            return $videos;
        }

        // Fallback curated real videos if YouTube feed is momentarily unavailable
        return array(
            array(
                'id'             => 'AvJa2PomdbE',
                'playlist_id'    => $playlist_id,
                'playlist_title' => 'Geopolitics & Sahel',
                'title'          => 'Sovereignty, Suspicion, and the Sahel: The Shifting Balance of Power',
                'description'    => 'Analyzing political transitions, sovereign security alliances, and strategic diplomatic realignments across the Sahel region.',
                'url'            => 'https://www.youtube.com/watch?v=AvJa2PomdbE',
                'thumbnail'      => 'https://i.ytimg.com/vi/AvJa2PomdbE/hqdefault.jpg',
                'published'      => 'Magazine Afrique',
            ),
            array(
                'id'             => '0Mao6iEAUL4',
                'playlist_id'    => $playlist_id,
                'playlist_title' => 'Historical Retrospective',
                'title'          => 'NIGERIA AT 64 : What Has Changed & The Governance Roadmap',
                'description'    => 'A critical editorial documentary evaluating macroeconomic policies, fiscal federalism, and the governance roadmap for Africa\'s largest democracy.',
                'url'            => 'https://www.youtube.com/watch?v=0Mao6iEAUL4',
                'thumbnail'      => 'https://i.ytimg.com/vi/0Mao6iEAUL4/hqdefault.jpg',
                'published'      => 'Special Documentary',
            ),
            array(
                'id'             => 'blvP6oNSW1U',
                'playlist_id'    => $playlist_id,
                'playlist_title' => 'Business & Resources',
                'title'          => 'America Wants Congo Minerals: Where Are The Real Continental Investments?',
                'description'    => 'From Katanga\'s cobalt belt to global supply chains: examining how African nations are demanding domestic beneficiation.',
                'url'            => 'https://www.youtube.com/watch?v=blvP6oNSW1U',
                'thumbnail'      => 'https://i.ytimg.com/vi/blvP6oNSW1U/hqdefault.jpg',
                'published'      => 'Business Desk',
            ),
            array(
                'id'             => 'AaKx7GOLQ0c',
                'playlist_id'    => $playlist_id,
                'playlist_title' => 'Macro-Economy & Finance',
                'title'          => 'The Gambia to Receive $28 Million from IMF: Fiscal Realities Explained',
                'description'    => 'Analyzing debt sustainability, structural fiscal reforms, and foreign currency liquidity in West Africa.',
                'url'            => 'https://www.youtube.com/watch?v=AaKx7GOLQ0c',
                'thumbnail'      => 'https://i.ytimg.com/vi/AaKx7GOLQ0c/hqdefault.jpg',
                'published'      => 'Finance Wire',
            ),
        );
    }
}

/**
 * Public AJAX Endpoint: Fetch real cached video details when switching YouTube playlist tabs
 */
if (!function_exists('magazineafrique_ajax_yt_playlist')) {
    function magazineafrique_ajax_yt_playlist() {
        $playlist_id = isset($_REQUEST['playlist_id']) ? sanitize_text_field(wp_unslash($_REQUEST['playlist_id'])) : '';
        if ($playlist_id === '') {
            wp_send_json_error(array('message' => 'Missing playlist_id'));
        }
        $videos = magazineafrique_get_youtube_playlist_videos($playlist_id, 5);
        wp_send_json_success(array(
            'playlist_id' => $playlist_id,
            'videos'      => $videos,
        ));
    }
    add_action('wp_ajax_magazineafrique_yt_playlist', 'magazineafrique_ajax_yt_playlist');
    add_action('wp_ajax_nopriv_magazineafrique_yt_playlist', 'magazineafrique_ajax_yt_playlist');
}
