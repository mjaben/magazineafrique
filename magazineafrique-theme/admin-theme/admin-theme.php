<?php
/**
 * Magazine Afrique — Sovereign Broadsheet Admin Theme
 * Dedicated WordPress Admin Theme unified 100% with the Buy Ad Space design system:
 * - Warm Espresso Obsidian palette (#0E0D0C / #13110F / #171513 / #11100F)
 * - Newsreader Editorial Serif + Geist Mono Typography
 * - Savannah Ochre (#D97706) & Savannah Gold (#FBBF24) Accents
 * - Universal Dark-Mode Collision Shield for all WP screens & third-party plugins
 *
 * @package MagazineAfrique
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 1. Register Official WordPress Admin Color Scheme ("Sovereign Broadsheet")
 */
if (!function_exists('magazineafrique_register_admin_theme_scheme')) {
    function magazineafrique_register_admin_theme_scheme() {
        $uri = get_theme_file_uri();
        $ver = defined('MAGAZINEAFRIQUE_VERSION') ? MAGAZINEAFRIQUE_VERSION : '1.9.14';

        wp_admin_css_color(
            'magazineafrique_sovereign',
            esc_html__('Sovereign Broadsheet (Magazine Afrique)', 'magazineafrique'),
            $uri . '/admin-theme/sovereign-admin.css?ver=' . rawurlencode($ver),
            array('#0E0D0C', '#171513', '#D97706', '#FBBF24'),
            array(
                'base'    => '#A39A8E',
                'focus'   => '#FBBF24',
                'current' => '#FAF7F2',
            )
        );
    }
    add_action('admin_init', 'magazineafrique_register_admin_theme_scheme');
}

/**
 * 2. Default All Admin Users to the Sovereign Broadsheet Scheme
 */
add_filter('get_user_option_admin_color', function($color_scheme) {
    return 'magazineafrique_sovereign';
}, 99);

/**
 * 3. Add Dedicated Admin Body Class for Sovereign Broadsheet Theme Scoping
 */
add_filter('admin_body_class', function($classes) {
    return $classes . ' ma-sovereign-admin';
});

/**
 * 4. Enqueue Sovereign Broadsheet Fonts & Master Admin Theme Stylesheet (Priority 9999)
 */
if (!function_exists('magazineafrique_enqueue_sovereign_admin_theme')) {
    function magazineafrique_enqueue_sovereign_admin_theme() {
        $uri = get_theme_file_uri();
        $ver = defined('MAGAZINEAFRIQUE_VERSION') ? MAGAZINEAFRIQUE_VERSION : '1.9.14';

        // Load Newsreader (Editorial Broadsheet Serif) + Geist Mono + Archivo
        wp_enqueue_style(
            'magazineafrique-sovereign-fonts',
            'https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,600;0,6..72,700;0,6..72,800;1,6..72,600&family=Geist+Mono:wght@400;500;600;700;800&family=Archivo:wght@400;500;600;700;800&display=swap',
            array(),
            null
        );

        // Master Sovereign Broadsheet Admin Theme CSS (loads AFTER core + all plugins)
        wp_enqueue_style(
            'magazineafrique-sovereign-admin-theme',
            $uri . '/admin-theme/sovereign-admin.css',
            array('magazineafrique-admin-style'),
            $ver
        );
    }
    add_action('admin_enqueue_scripts', 'magazineafrique_enqueue_sovereign_admin_theme', 9999);
}

/**
 * 5. Branded Editorial Admin Footer (Replaces WordPress Credit Completely)
 */
add_filter('admin_footer_text', function() {
    return '<span class="ma-sovereign-footer-brand"><span class="ma-footer-badge">MGA</span> SOVEREIGN BROADSHEET CONSOLE · MAGAZINE AFRIQUE</span>';
}, 9999);

add_filter('update_footer', function() {
    $ver = defined('MAGAZINEAFRIQUE_VERSION') ? MAGAZINEAFRIQUE_VERSION : '1.9.14';
    return '<span class="ma-sovereign-footer-ver">Sovereign Admin Theme v' . esc_html($ver) . '</span>';
}, 9999);
