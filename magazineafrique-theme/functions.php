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
    define('MAGAZINEAFRIQUE_VERSION', '1.9.23');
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
    if (is_front_page() || is_archive() || is_home()) {
        $async_handles[] = 'wp-block-library';
    }
    if (in_array($handle, $async_handles, true)) {
        return '<link rel="stylesheet" id="' . esc_attr($handle) . '-css" href="' . esc_url($href) . '" media="print" onload="this.media=\'all\'">'
            . '<noscript><link rel="stylesheet" href="' . esc_url($href) . '"></noscript>' . "\n";
    }
    return $html;
}, 10, 4);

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
