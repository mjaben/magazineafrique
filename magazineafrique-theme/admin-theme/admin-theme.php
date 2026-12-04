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
    $ver = defined('MAGAZINEAFRIQUE_VERSION') ? MAGAZINEAFRIQUE_VERSION : '1.9.19';
    return '<span class="ma-sovereign-footer-ver">Sovereign Admin Theme v' . esc_html($ver) . '</span>';
}, 9999);

/**
 * 6. Docked Mobile Bottom Quick-Navigation Bar (<= 782px, hidden in Gutenberg Block Editor)
 */
if (!function_exists('magazineafrique_render_admin_mobile_dock')) {
    function magazineafrique_render_admin_mobile_dock() {
        if (!is_user_logged_in() || !current_user_can('edit_posts')) {
            return;
        }

        $screen     = function_exists('get_current_screen') ? get_current_screen() : null;
        $screen_id  = $screen ? (string) $screen->id : '';
        $page_slug  = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';

        $is_dash  = ($screen_id === 'dashboard');
        $is_posts = ($screen_id === 'edit-post' || $screen_id === 'edit-page');
        $is_new   = ($screen_id === 'post' && isset($_GET['post_type']) === false && empty($_GET['post']));
        $is_push  = ($page_slug === 'magazineafrique-push');
        ?>
        <div id="ma-admin-drawer-backdrop" class="ma-admin-drawer-backdrop" aria-hidden="true"></div>
        <nav id="ma-admin-mobile-dock" class="ma-admin-mobile-dock" aria-label="Quick Admin Navigation">
            <a href="<?php echo esc_url(admin_url('index.php')); ?>" class="ma-dock-item <?php echo $is_dash ? 'is-active' : ''; ?>">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect></svg>
                <span>Desk</span>
            </a>
            <a href="<?php echo esc_url(admin_url('edit.php')); ?>" class="ma-dock-item <?php echo $is_posts ? 'is-active' : ''; ?>">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                <span>Posts</span>
            </a>
            <a href="<?php echo esc_url(admin_url('post-new.php')); ?>" class="ma-dock-item ma-dock-cta <?php echo $is_new ? 'is-active' : ''; ?>" aria-label="New Dispatch">
                <span class="ma-dock-cta-pill">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                </span>
                <span>New</span>
            </a>
            <a href="<?php echo esc_url(admin_url('admin.php?page=magazineafrique-push')); ?>" class="ma-dock-item <?php echo $is_push ? 'is-active' : ''; ?>">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                <span>Push</span>
            </a>
            <button type="button" id="ma-mobile-menu-toggle" class="ma-dock-item ma-dock-menu-btn" aria-expanded="false" aria-controls="adminmenuwrap">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
                <span>Menu</span>
            </button>
        </nav>
        <?php
    }
    add_action('admin_footer', 'magazineafrique_render_admin_mobile_dock', 99);
}
