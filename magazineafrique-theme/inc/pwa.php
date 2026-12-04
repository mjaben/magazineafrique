<?php
/**
 * Magazine Afrique — Progressive Web App (PWA) & Push Notifications Module
 * Complete Engine:
 * - Full PWA & Apple iOS Metadata & Manifest
 * - Push Notification Alert Banner (7-day dismissal memory)
 * - Floating Notification Bell (for unsubscribed readers)
 * - Interactive PWA Install Guide Modal (iOS Safari & Android Chrome)
 *
 * @package MagazineAfrique
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 0a. Centralized PWA & SEO Identity Settings Helper
 */
if (!function_exists('magazineafrique_get_pwa_seo_settings')) {
    function magazineafrique_get_pwa_seo_settings() {
        $saved = get_option('magazineafrique_pwa_seo_settings', array());
        if (!is_array($saved)) {
            $saved = array();
        }
        $theme_uri = get_theme_file_uri();
        $ver       = defined('MAGAZINEAFRIQUE_VERSION') ? MAGAZINEAFRIQUE_VERSION : '1.9.18';

        return array(
            'app_name'         => !empty($saved['app_name']) ? (string) $saved['app_name'] : 'MGA',
            'short_name'       => !empty($saved['short_name']) ? (string) $saved['short_name'] : 'MGA',
            'app_description'  => !empty($saved['app_description']) ? (string) $saved['app_description'] : 'Breaking News',
            'theme_color'      => !empty($saved['theme_color']) ? (string) $saved['theme_color'] : '#171513',
            'theme_color_light'=> !empty($saved['theme_color_light']) ? (string) $saved['theme_color_light'] : '#FAF8F5',
            'background_color' => !empty($saved['background_color']) ? (string) $saved['background_color'] : '#171513',
            'custom_icon_url'  => !empty($saved['custom_icon_url']) ? (string) $saved['custom_icon_url'] : '',
            'seo_home_title'   => !empty($saved['seo_home_title']) ? (string) $saved['seo_home_title'] : 'MGA — Magazine Afrique | Breaking News, Geopolitics, Enterprise & Culture',
            'seo_home_desc'    => !empty($saved['seo_home_desc']) ? (string) $saved['seo_home_desc'] : 'MGA (Magazine Afrique) — Breaking News, pan-African geopolitical analysis, macroeconomic intelligence, business, technology, and culture across all 54 African states.',
            'seo_og_image'     => !empty($saved['seo_og_image']) ? (string) $saved['seo_og_image'] : ($theme_uri . '/assets/images/og-share-card.png?v=' . $ver),
            'twitter_handle'   => !empty($saved['twitter_handle']) ? (string) $saved['twitter_handle'] : '@magazineafrique',
        );
    }
}

/**
 * 0b. Build Dynamic W3C Web App Manifest Array (with Rich Install Screenshots & Launch Handler)
 */
if (!function_exists('magazineafrique_build_manifest_data')) {
    function magazineafrique_build_manifest_data() {
        $s         = magazineafrique_get_pwa_seo_settings();
        $theme_rel = wp_make_link_relative(get_theme_file_uri());
        $ver       = defined('MAGAZINEAFRIQUE_VERSION') ? MAGAZINEAFRIQUE_VERSION : '1.9.18';
        $custom    = trim((string) $s['custom_icon_url']);

        if ($custom !== '') {
            $icons = array(
                array('src' => $custom, 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'),
                array('src' => $custom, 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'maskable'),
                array('src' => $custom, 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'),
                array('src' => $custom, 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'),
            );
            $shortcut_icon = $custom;
        } else {
            $icons = array(
                array('src' => $theme_rel . '/assets/images/icon-192.png?v=' . $ver, 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'),
                array('src' => $theme_rel . '/assets/images/icon-maskable-192.png?v=' . $ver, 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'maskable'),
                array('src' => $theme_rel . '/assets/images/icon-512.png?v=' . $ver, 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'),
                array('src' => $theme_rel . '/assets/images/icon-maskable-512.png?v=' . $ver, 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'),
            );
            $shortcut_icon = $theme_rel . '/assets/images/icon-192.png?v=' . $ver;
        }

        return array(
            'id'               => '/?source=pwa',
            'name'             => $s['app_name'],
            'short_name'       => $s['short_name'],
            'description'      => $s['app_description'],
            'start_url'        => '/?source=pwa',
            'scope'            => '/',
            'display'          => 'standalone',
            'display_override' => array('window-controls-overlay', 'standalone', 'minimal-ui'),
            'launch_handler'   => array('client_mode' => array('navigate-existing', 'auto')),
            'orientation'      => 'portrait-primary',
            'background_color' => $s['background_color'],
            'theme_color'      => $s['theme_color'],
            'categories'       => array('news', 'magazines', 'business', 'politics'),
            'lang'             => substr(get_locale(), 0, 2) ?: 'en',
            'dir'              => is_rtl() ? 'rtl' : 'ltr',
            'icons'            => $icons,
            'screenshots'      => array(
                array(
                    'src'         => $theme_rel . '/assets/images/pwa-screenshot-mobile.png?v=' . $ver,
                    'sizes'       => '540x960',
                    'type'        => 'image/png',
                    'form_factor' => 'narrow',
                    'label'       => $s['app_name'] . ' — Mobile Breaking News Wire',
                ),
                array(
                    'src'         => $theme_rel . '/assets/images/pwa-screenshot-desktop.png?v=' . $ver,
                    'sizes'       => '1280x720',
                    'type'        => 'image/png',
                    'form_factor' => 'wide',
                    'label'       => $s['app_name'] . ' — Desktop Pan-African Broadsheet',
                ),
            ),
            'shortcuts'        => array(
                array(
                    'name'        => 'Breaking News',
                    'short_name'  => 'Breaking',
                    'description' => 'Read latest ' . $s['short_name'] . ' Breaking News dispatches',
                    'url'         => '/?source=pwa_shortcut',
                    'icons'       => array(array('src' => $shortcut_icon, 'sizes' => '192x192', 'type' => 'image/png')),
                ),
                array(
                    'name'        => 'Live Reader Feed',
                    'short_name'  => 'Feed',
                    'description' => 'Browse personalized breaking news wire',
                    'url'         => '/feed/?source=pwa_shortcut',
                    'icons'       => array(array('src' => $shortcut_icon, 'sizes' => '192x192', 'type' => 'image/png')),
                ),
                array(
                    'name'        => 'Club Prestige',
                    'short_name'  => 'Prestige',
                    'description' => 'Exclusive subscriber dossiers & archival editions',
                    'url'         => '/subscribe/?source=pwa_shortcut',
                    'icons'       => array(array('src' => $shortcut_icon, 'sizes' => '192x192', 'type' => 'image/png')),
                ),
            ),
        );
    }
}

/**
 * 0. Serve /sw.js and Dynamic /manifest.json at Site Root Scope (Required for iOS & Android Web Push)
 */
if (!function_exists('magazineafrique_serve_root_pwa_assets')) {
    function magazineafrique_serve_root_pwa_assets() {
        $req_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
        $path = trim((string) wp_parse_url($req_uri, PHP_URL_PATH), '/');

        if ($path === 'sw.js') {
            $sw_file = get_theme_file_path('/sw.js');
            if (file_exists($sw_file)) {
                status_header(200);
                header('Content-Type: application/javascript; charset=utf-8');
                header('Service-Worker-Allowed: /');
                header('Cache-Control: no-cache, no-store, must-revalidate');
                header('Pragma: no-cache');
                readfile($sw_file);
                exit;
            }
        }

        if ($path === 'manifest.json' || $path === 'site.webmanifest') {
            status_header(200);
            header('Content-Type: application/manifest+json; charset=utf-8');
            header('Cache-Control: public, max-age=1800');
            echo wp_json_encode(magazineafrique_build_manifest_data(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            exit;
        }
    }
    add_action('init', 'magazineafrique_serve_root_pwa_assets', 1);
}

/**
 * 1. Output Rich PWA Meta Tags in wp_head (Adaptive Light/Dark Status Bars + Full iOS/Android Icon Matrix)
 */
if (!function_exists('magazineafrique_pwa_head_tags')) {
    function magazineafrique_pwa_head_tags() {
        $theme_uri = get_theme_file_uri();
        $ver       = defined('MAGAZINEAFRIQUE_VERSION') ? MAGAZINEAFRIQUE_VERSION : '1.9.18';
        $s         = magazineafrique_get_pwa_seo_settings();
        $custom    = trim((string) $s['custom_icon_url']);

        $icon_180 = $custom !== '' ? $custom : ($theme_uri . '/assets/images/apple-touch-icon.png?v=' . $ver);
        $icon_167 = $custom !== '' ? $custom : ($theme_uri . '/assets/images/apple-touch-icon-167.png?v=' . $ver);
        $icon_152 = $custom !== '' ? $custom : ($theme_uri . '/assets/images/apple-touch-icon-152.png?v=' . $ver);
        $icon_16  = $custom !== '' ? $custom : ($theme_uri . '/assets/images/favicon-16.png?v=' . $ver);
        $icon_32  = $custom !== '' ? $custom : ($theme_uri . '/assets/images/favicon-32.png?v=' . $ver);
        $icon_192 = $custom !== '' ? $custom : ($theme_uri . '/assets/images/icon-192.png?v=' . $ver);
        $icon_512 = $custom !== '' ? $custom : ($theme_uri . '/assets/images/icon-512.png?v=' . $ver);
        ?>
        <!-- PWA Web App Manifest (Dynamic Root Scope /) -->
        <link rel="manifest" href="<?php echo esc_url(home_url('/manifest.json?v=' . $ver)); ?>">

        <!-- Adaptive Theme Colors & App Identity for Android, iOS & Desktop -->
        <meta name="application-name" content="<?php echo esc_attr($s['app_name']); ?>">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="theme-color" media="(prefers-color-scheme: light)" content="<?php echo esc_attr($s['theme_color_light']); ?>">
        <meta name="theme-color" media="(prefers-color-scheme: dark)" content="<?php echo esc_attr($s['theme_color']); ?>">
        <meta name="msapplication-navbutton-color" content="<?php echo esc_attr($s['theme_color']); ?>">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

        <!-- iOS & iPadOS Web App Metadata -->
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="<?php echo esc_attr($s['short_name']); ?>">
        <link rel="apple-touch-icon" href="<?php echo esc_url($icon_180); ?>">
        <link rel="apple-touch-icon" sizes="152x152" href="<?php echo esc_url($icon_152); ?>">
        <link rel="apple-touch-icon" sizes="167x167" href="<?php echo esc_url($icon_167); ?>">
        <link rel="apple-touch-icon" sizes="180x180" href="<?php echo esc_url($icon_180); ?>">
        <link rel="shortcut icon" type="image/png" href="<?php echo esc_url($icon_32); ?>">
        <link rel="icon" type="image/png" sizes="16x16" href="<?php echo esc_url($icon_16); ?>">
        <link rel="icon" type="image/png" sizes="32x32" href="<?php echo esc_url($icon_32); ?>">
        <link rel="icon" type="image/png" sizes="192x192" href="<?php echo esc_url($icon_192); ?>">
        <link rel="icon" type="image/png" sizes="512x512" href="<?php echo esc_url($icon_512); ?>">

        <!-- Windows Tile Metadata -->
        <meta name="msapplication-TileImage" content="<?php echo esc_url($icon_512); ?>">
        <meta name="msapplication-TileColor" content="<?php echo esc_attr($s['theme_color']); ?>">
        <?php
    }
    add_action('wp_head', 'magazineafrique_pwa_head_tags', 2);
}

/**
 * 2. Enqueue PWA Client Script & Localize VAPID Public Key for PushManager
 */
if (!function_exists('magazineafrique_enqueue_pwa_script')) {
    function magazineafrique_enqueue_pwa_script() {
        $pwa_rel = file_exists(get_theme_file_path('/assets/js/pwa.min.js')) ? '/assets/js/pwa.min.js' : '/assets/js/pwa.js';
        wp_enqueue_script(
            'magazineafrique-pwa',
            get_theme_file_uri($pwa_rel),
            array(),
            MAGAZINEAFRIQUE_VERSION,
            true
        );

        $vapid_pub = function_exists('magafrique_push_get_public_key') ? magafrique_push_get_public_key() : '';

        wp_localize_script('magazineafrique-pwa', 'magafrique_pwa_vars', array(
            'ajax_url'         => admin_url('admin-ajax.php'),
            'nonce'            => wp_create_nonce('magafrique_pwa_nonce'),
            'vapid_public_key' => $vapid_pub,
            'sw_url'           => home_url('/sw.js'),
            'app_name'         => 'MGA',
        ));
    }
    add_action('wp_enqueue_scripts', 'magazineafrique_enqueue_pwa_script');
}

/**
 * 3. Render PWA Install Modals, Push Banners & Floating Bell in Footer
 */
if (!function_exists('magazineafrique_render_pwa_banners')) {
    function magazineafrique_render_pwa_banners() {
        $theme_uri = get_theme_file_uri();
        ?>
        <!-- 1. Floating Notification Bell (Visible if not subscribed) -->
        <button id="magafrique-floating-bell" class="magafrique-floating-bell hidden" aria-label="Enable Breaking News Alerts" title="Enable Breaking News Alerts">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
            </svg>
            <span class="bell-ping"></span>
        </button>

        <!-- 2. Push Notification Alert Banner (With 7-Day Dismissal Memory) -->
        <div id="magafrique-push-banner" class="magafrique-push-banner hidden" role="dialog" aria-modal="true">
            <div class="push-banner-inner">
                <div class="push-banner-icon-box">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#FAF7F2" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                    </svg>
                </div>
                <div class="push-banner-text">
                    <h4 class="push-banner-title">Turn on Breaking News Alerts</h4>
                    <p class="push-banner-desc">Get instant dispatches on major African geopolitical and economic developments.</p>
                </div>
                <div class="push-banner-actions">
                    <button type="button" id="push-allow-btn" class="push-btn-allow">Enable Alerts</button>
                    <button type="button" id="push-dismiss-btn" class="push-btn-dismiss">Later</button>
                </div>
            </div>
        </div>

        <!-- 3. Interactive PWA Install Guide Modal (Pop-up on Install App click) -->
        <div id="magafrique-pwa-install-modal" class="magafrique-pwa-modal-overlay hidden" role="dialog" aria-modal="true">
            <div class="magafrique-pwa-modal-card">
                
                <!-- Modal Header -->
                <div class="modal-card-header">
                    <div class="modal-brand-cluster">
                        <img src="<?php echo esc_url($theme_uri . '/assets/images/icon-192.png'); ?>" alt="Magazine Afrique" width="40" height="40" class="modal-app-icon" />
                        <div>
                            <span class="modal-eyebrow">MGA · BREAKING NEWS APP</span>
                            <h3 class="modal-title">Install MGA App</h3>
                        </div>
                    </div>
                    <button type="button" id="pwa-modal-close-btn" class="modal-close-btn" aria-label="Close">✕</button>
                </div>

                <!-- Modal Content -->
                <div class="modal-card-body">
                    
                    <!-- Dynamic View for iOS Safari -->
                    <div id="pwa-guide-ios" class="pwa-guide-section hidden">
                        <p class="guide-lead-text">Install Magazine Afrique on your iPhone or iPad for fullscreen offline reading and breaking alerts:</p>
                        <ol class="ios-install-steps">
                            <li>
                                <span class="step-num">1</span>
                                <span class="step-desc">Tap the <strong>Share button</strong> <span class="ios-share-badge"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><polyline points="16 6 12 2 8 6"/><line x1="12" y1="2" x2="12" y2="15"/></svg></span> in Safari toolbar below.</span>
                            </li>
                            <li>
                                <span class="step-num">2</span>
                                <span class="step-desc">Scroll down and tap <strong>"Add to Home Screen"</strong> <span class="ios-plus-badge">⊞</span>.</span>
                            </li>
                            <li>
                                <span class="step-num">3</span>
                                <span class="step-desc">Tap <strong>"Add"</strong> in the top-right corner to finish.</span>
                            </li>
                        </ol>
                    </div>

                    <!-- Dynamic View for Android / Chrome / Edge -->
                    <div id="pwa-guide-android" class="pwa-guide-section">
                        <p class="guide-lead-text">Install our high-speed editorial app directly to your home screen or desktop with zero app store download:</p>
                        <ul class="pwa-benefits-list">
                            <li>✓ Instant loading with offline archival access</li>
                            <li>✓ Push alerts on breaking Pan-African dispatches</li>
                            <li>✓ Fast, zero-clutter reading experience</li>
                        </ul>
                        <div class="modal-install-btn-row">
                            <button type="button" id="pwa-native-install-btn" class="btn-pwa-install-action">
                                📥 Install App Now
                            </button>
                        </div>
                    </div>

                </div>

                <!-- Modal Footer -->
                <div class="modal-card-footer">
                    <span class="modal-footer-note">Free · No Storage Bloat · High Speed</span>
                </div>

            </div>
        </div>

        <!-- 3b. First-Time Viewer Welcome Modal (Install PWA + Turn On Location)
             Shows for first-time / cleared-cache viewers; 7-day dismiss cooldown; never inside installed PWA -->
        <div id="magafrique-welcome-modal" class="magafrique-welcome-overlay hidden" role="dialog" aria-modal="true" aria-labelledby="welcome-modal-heading">
            <div class="magafrique-welcome-card">
                <div class="welcome-card-header">
                    <div class="welcome-brand-cluster">
                        <img src="<?php echo esc_url($theme_uri . '/assets/images/icon-192.png'); ?>" alt="Magazine Afrique" width="40" height="40" class="welcome-app-icon" />
                        <div>
                            <span class="welcome-eyebrow">WELCOME TO MAGAZINE AFRIQUE</span>
                            <h3 id="welcome-modal-heading" class="welcome-title">Personalize Your Edition</h3>
                        </div>
                    </div>
                    <button type="button" id="welcome-close-btn" class="welcome-close-btn" aria-label="Dismiss welcome prompt">✕</button>
                </div>

                <div class="welcome-card-body">
                    <p class="welcome-intro-text">
                        Get faster offline reading and regional market dispatches tailored to your desk in two quick steps.
                    </p>

                    <div class="welcome-action-stack">
                        <!-- Action 1: Install PWA App -->
                        <div class="welcome-action-item" id="welcome-pwa-row">
                            <div class="welcome-action-icon" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="5" y="2" width="14" height="20" rx="2" ry="2"/>
                                    <line x1="12" y1="18" x2="12.01" y2="18"/>
                                </svg>
                            </div>
                            <div class="welcome-action-copy">
                                <strong class="welcome-action-title">Install the Magazine Afrique App</strong>
                                <span class="welcome-action-desc">Instant home-screen access with offline reading.</span>
                                <div id="welcome-pwa-inline-tip" class="welcome-inline-tip hidden" aria-live="polite"></div>
                            </div>
                            <button type="button" id="welcome-install-pwa-btn" class="welcome-action-btn welcome-btn-primary">
                                Install App
                            </button>
                        </div>

                        <!-- Action 2: Turn On Location -->
                        <div class="welcome-action-item" id="welcome-location-row">
                            <div class="welcome-action-icon" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                                    <circle cx="12" cy="10" r="3"/>
                                </svg>
                            </div>
                            <div class="welcome-action-copy">
                                <strong class="welcome-action-title">Turn On Location</strong>
                                <span class="welcome-action-desc">Unlock regional bourses, local editions, and bureau alerts.</span>
                                <div id="welcome-location-status" class="welcome-inline-tip hidden" aria-live="polite"></div>
                            </div>
                            <button type="button" id="welcome-enable-location-btn" class="welcome-action-btn welcome-btn-secondary">
                                Enable
                            </button>
                        </div>
                    </div>
                </div>

                <div class="welcome-card-footer">
                    <span class="welcome-cooldown-note">You can dismiss and revisit this in 7 days.</span>
                    <button type="button" id="welcome-dismiss-btn" class="welcome-dismiss-link">
                        Continue to Edition →
                    </button>
                </div>
            </div>
        </div>

        <!-- 4. New Version / Cache Purge Toast Notification -->
        <div id="magafrique-update-toast" class="magafrique-update-toast" role="alert" aria-live="polite">
            <div class="toast-top-row">
                <div class="toast-pulse-icon"></div>
                <div class="toast-text-wrap">
                    <div class="toast-headline">New Edition Available</div>
                    <div class="toast-subtext">Magazine Afrique has been updated. Reload to view the latest edition.</div>
                </div>
            </div>
            <div class="toast-actions">
                <button id="toast-reload-btn" type="button" class="toast-btn-update">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/>
                    </svg>
                    Reload &amp; Update
                </button>
                <button id="toast-dismiss-btn" type="button" class="toast-btn-close" aria-label="Dismiss">✕</button>
            </div>
        </div>
        <?php
    }
    add_action('wp_footer', 'magazineafrique_render_pwa_banners', 50);
}

/**
 * 4. WP-Admin Control Desk: Gazette Desk -> PWA & SEO Identity
 */
add_action('admin_menu', function () {
    add_submenu_page(
        'magazineafrique-desk',
        'PWA Manifest, App Icon & SEO Identity',
        'PWA & SEO Identity',
        'manage_options',
        'magazineafrique-pwa-seo',
        'magazineafrique_render_pwa_seo_admin_page'
    );
}, 25);

add_action('admin_enqueue_scripts', function ($hook) {
    if (strpos((string) $hook, 'magazineafrique-pwa-seo') !== false) {
        wp_enqueue_media();
    }
});

if (!function_exists('magazineafrique_render_pwa_seo_admin_page')) {
    function magazineafrique_render_pwa_seo_admin_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        $saved_notice = '';
        if (isset($_POST['magafrique_pwa_seo_nonce']) && wp_verify_nonce($_POST['magafrique_pwa_seo_nonce'], 'magafrique_pwa_seo_save')) {
            $new_settings = array(
                'app_name'          => sanitize_text_field(wp_unslash($_POST['pwa_app_name'] ?? 'MGA')),
                'short_name'        => sanitize_text_field(wp_unslash($_POST['pwa_short_name'] ?? 'MGA')),
                'app_description'   => sanitize_textarea_field(wp_unslash($_POST['pwa_app_description'] ?? 'Breaking News')),
                'theme_color'       => sanitize_hex_color(wp_unslash($_POST['pwa_theme_color'] ?? '#171513')) ?: '#171513',
                'theme_color_light' => sanitize_hex_color(wp_unslash($_POST['pwa_theme_color_light'] ?? '#FAF8F5')) ?: '#FAF8F5',
                'background_color'  => sanitize_hex_color(wp_unslash($_POST['pwa_bg_color'] ?? '#171513')) ?: '#171513',
                'custom_icon_url'   => esc_url_raw(trim((string) wp_unslash($_POST['pwa_custom_icon_url'] ?? ''))),
                'seo_home_title'    => sanitize_text_field(wp_unslash($_POST['seo_home_title'] ?? '')),
                'seo_home_desc'     => sanitize_textarea_field(wp_unslash($_POST['seo_home_desc'] ?? '')),
                'seo_og_image'      => esc_url_raw(trim((string) wp_unslash($_POST['seo_og_image'] ?? ''))),
                'twitter_handle'    => sanitize_text_field(wp_unslash($_POST['seo_twitter_handle'] ?? '@magazineafrique')),
            );
            update_option('magazineafrique_pwa_seo_settings', $new_settings, false);
            $saved_notice = 'PWA Manifest, App Icon, and SEO Identity updated live across /manifest.json and site metadata.';
        }

        $s          = magazineafrique_get_pwa_seo_settings();
        $theme_uri  = get_theme_file_uri();
        $ver        = defined('MAGAZINEAFRIQUE_VERSION') ? MAGAZINEAFRIQUE_VERSION : '1.9.18';
        $active_ico = !empty($s['custom_icon_url']) ? $s['custom_icon_url'] : ($theme_uri . '/assets/images/icon-512.png?v=' . $ver);
        $yoast_on   = defined('WPSEO_VERSION');
        ?>
        <div class="wrap artcraft-dark-canvas">

            <!-- Masthead -->
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem; border-bottom: 1px solid rgba(255,255,255,0.12); padding-bottom: 1.25rem;">
                <div>
                    <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.4rem;">
                        <span style="background: #D97706; color: #171513; font-family: 'Geist Mono', monospace; font-size: 10px; font-weight: 900; padding: 2px 7px; border-radius: 3px; letter-spacing: 0.08em;">
                            PWA MANIFEST &amp; SEO IDENTITY DESK
                        </span>
                        <span style="font-family: 'Geist Mono', monospace; font-size: 11px; color: #A39A8E;">
                            iOS · ANDROID · CHROME RICH INSTALL · GOOGLE DISCOVER
                        </span>
                    </div>
                    <h1 style="color: #FFFFFF; font-family: 'Newsreader', Georgia, serif; font-size: 2rem; font-weight: 800; margin: 0; border: none; padding: 0;">
                        App Manifest, Icon &amp; Search Identity
                    </h1>
                </div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <a href="<?php echo esc_url(home_url('/manifest.json')); ?>" target="_blank" class="button">Inspect /manifest.json ↗</a>
                    <a href="<?php echo esc_url(home_url('/sw.js')); ?>" target="_blank" class="button">Inspect /sw.js ↗</a>
                    <a href="<?php echo esc_url(home_url('/news-sitemap.xml')); ?>" target="_blank" class="button">News Sitemap ↗</a>
                </div>
            </div>

            <?php if ($saved_notice) : ?>
                <div style="background: rgba(16, 185, 129, 0.14); border: 1px solid rgba(16, 185, 129, 0.4); border-left: 3px solid #10B981; color: #A7F3D0; padding: 11px 14px; border-radius: 4px; margin-bottom: 1.25rem; font-family: 'Geist Mono', monospace; font-size: 12px;">
                    ✓ <?php echo esc_html($saved_notice); ?>
                </div>
            <?php endif; ?>

            <!-- Lighthouse & Readiness Strip -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(185px, 1fr)); gap: 0.85rem; margin-bottom: 1.5rem;">
                <div style="background: #171513; border: 1px solid rgba(255,255,255,0.12); padding: 1rem; border-radius: 4px;">
                    <div style="font-family: 'Geist Mono', monospace; font-size: 10px; color: #A39A8E; text-transform: uppercase;">Dynamic Manifest</div>
                    <div style="font-family: 'Geist Mono', monospace; font-size: 13px; font-weight: 800; color: #34D399; margin-top: 5px;">● ACTIVE (ROOT /)</div>
                </div>
                <div style="background: #171513; border: 1px solid rgba(255,255,255,0.12); padding: 1rem; border-radius: 4px;">
                    <div style="font-family: 'Geist Mono', monospace; font-size: 10px; color: #A39A8E; text-transform: uppercase;">Rich Install UI</div>
                    <div style="font-family: 'Geist Mono', monospace; font-size: 13px; font-weight: 800; color: #34D399; margin-top: 5px;">● NARROW + WIDE</div>
                </div>
                <div style="background: #171513; border: 1px solid rgba(255,255,255,0.12); padding: 1rem; border-radius: 4px;">
                    <div style="font-family: 'Geist Mono', monospace; font-size: 10px; color: #A39A8E; text-transform: uppercase;">Icons &amp; Maskable</div>
                    <div style="font-family: 'Geist Mono', monospace; font-size: 13px; font-weight: 800; color: #FBBF24; margin-top: 5px;">● 16 → 512PX READY</div>
                </div>
                <div style="background: #171513; border: 1px solid rgba(255,255,255,0.12); padding: 1rem; border-radius: 4px;">
                    <div style="font-family: 'Geist Mono', monospace; font-size: 10px; color: #A39A8E; text-transform: uppercase;">Yoast Duplicate Guard</div>
                    <div style="font-family: 'Geist Mono', monospace; font-size: 13px; font-weight: 800; color: #34D399; margin-top: 5px;">● <?php echo $yoast_on ? 'YOAST SYNCED' : 'STANDALONE SEO'; ?></div>
                </div>
            </div>

            <!-- 2-Column Workspace: Left Form | Right Live Device & SERP Previews -->
            <div style="display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr); gap: 1.25rem; align-items: start;">

                <form method="post" action="" style="background: #171513; border: 1px solid rgba(255,255,255,0.12); border-radius: 4px; padding: 1.5rem; display: flex; flex-direction: column; gap: 1.15rem;">
                    <?php wp_nonce_field('magafrique_pwa_seo_save', 'magafrique_pwa_seo_nonce'); ?>

                    <h2 style="font-family: 'Newsreader', Georgia, serif; font-size: 1.35rem; color: #FFFFFF; margin: 0;">1. PWA Manifest &amp; App Icon</h2>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.9rem;">
                        <div>
                            <label style="display: block; font-family: 'Geist Mono', monospace; font-size: 10.5px; font-weight: 700; color: #FAF7F2; text-transform: uppercase; margin-bottom: 5px;">App Name</label>
                            <input type="text" id="pwa_app_name" name="pwa_app_name" value="<?php echo esc_attr($s['app_name']); ?>" style="width: 100%;" required />
                        </div>
                        <div>
                            <label style="display: block; font-family: 'Geist Mono', monospace; font-size: 10.5px; font-weight: 700; color: #FAF7F2; text-transform: uppercase; margin-bottom: 5px;">Home Screen Short Name</label>
                            <input type="text" id="pwa_short_name" name="pwa_short_name" value="<?php echo esc_attr($s['short_name']); ?>" maxlength="16" style="width: 100%;" required />
                        </div>
                    </div>

                    <div>
                        <label style="display: block; font-family: 'Geist Mono', monospace; font-size: 10.5px; font-weight: 700; color: #FAF7F2; text-transform: uppercase; margin-bottom: 5px;">App Manifest Description</label>
                        <input type="text" id="pwa_app_description" name="pwa_app_description" value="<?php echo esc_attr($s['app_description']); ?>" style="width: 100%;" required />
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.9rem;">
                        <div>
                            <label style="display: block; font-family: 'Geist Mono', monospace; font-size: 10.5px; font-weight: 700; color: #FAF7F2; text-transform: uppercase; margin-bottom: 5px;">Dark Theme Color</label>
                            <input type="text" name="pwa_theme_color" value="<?php echo esc_attr($s['theme_color']); ?>" style="width: 100%; font-family: 'Geist Mono', monospace;" />
                        </div>
                        <div>
                            <label style="display: block; font-family: 'Geist Mono', monospace; font-size: 10.5px; font-weight: 700; color: #FAF7F2; text-transform: uppercase; margin-bottom: 5px;">Light Theme Color</label>
                            <input type="text" name="pwa_theme_color_light" value="<?php echo esc_attr($s['theme_color_light']); ?>" style="width: 100%; font-family: 'Geist Mono', monospace;" />
                        </div>
                        <div>
                            <label style="display: block; font-family: 'Geist Mono', monospace; font-size: 10.5px; font-weight: 700; color: #FAF7F2; text-transform: uppercase; margin-bottom: 5px;">Splash Background</label>
                            <input type="text" name="pwa_bg_color" value="<?php echo esc_attr($s['background_color']); ?>" style="width: 100%; font-family: 'Geist Mono', monospace;" />
                        </div>
                    </div>

                    <div>
                        <label style="display: block; font-family: 'Geist Mono', monospace; font-size: 10.5px; font-weight: 700; color: #FAF7F2; text-transform: uppercase; margin-bottom: 5px;">Custom App Icon Override (512×512 PNG — leave blank for built-in Africa emblem)</label>
                        <div style="display: flex; gap: 8px; align-items: center;">
                            <input type="url" id="pwa_custom_icon_url" name="pwa_custom_icon_url" value="<?php echo esc_attr($s['custom_icon_url']); ?>" placeholder="Using built-in geometric Africa emblem" style="flex: 1; font-family: 'Geist Mono', monospace;" />
                            <button type="button" class="button mga-media-pick" data-target="#pwa_custom_icon_url" data-preview="#mga-live-icon-img">Choose Icon</button>
                            <button type="button" class="button" id="mga-reset-icon-btn">Reset</button>
                        </div>
                    </div>

                    <hr style="border: none; border-top: 1px solid rgba(255,255,255,0.1); margin: 4px 0;">

                    <h2 style="font-family: 'Newsreader', Georgia, serif; font-size: 1.35rem; color: #FFFFFF; margin: 0;">2. SEO Title, Meta Description &amp; Social Share Card</h2>

                    <div>
                        <label style="display: block; font-family: 'Geist Mono', monospace; font-size: 10.5px; font-weight: 700; color: #FAF7F2; text-transform: uppercase; margin-bottom: 5px;">Homepage SEO Title</label>
                        <input type="text" id="seo_home_title" name="seo_home_title" value="<?php echo esc_attr($s['seo_home_title']); ?>" style="width: 100%;" />
                    </div>

                    <div>
                        <label style="display: block; font-family: 'Geist Mono', monospace; font-size: 10.5px; font-weight: 700; color: #FAF7F2; text-transform: uppercase; margin-bottom: 5px;">Homepage Meta Description (145–160 chars ideal)</label>
                        <textarea id="seo_home_desc" name="seo_home_desc" rows="3" style="width: 100%;"><?php echo esc_textarea($s['seo_home_desc']); ?></textarea>
                    </div>

                    <div style="display: grid; grid-template-columns: 1.6fr 1fr; gap: 0.9rem;">
                        <div>
                            <label style="display: block; font-family: 'Geist Mono', monospace; font-size: 10.5px; font-weight: 700; color: #FAF7F2; text-transform: uppercase; margin-bottom: 5px;">Default Social Share Card (1200×630 OG Image)</label>
                            <div style="display: flex; gap: 8px;">
                                <input type="url" id="seo_og_image" name="seo_og_image" value="<?php echo esc_attr($s['seo_og_image']); ?>" style="flex: 1; font-family: 'Geist Mono', monospace;" />
                                <button type="button" class="button mga-media-pick" data-target="#seo_og_image" data-preview="#mga-live-og-img">Upload</button>
                            </div>
                        </div>
                        <div>
                            <label style="display: block; font-family: 'Geist Mono', monospace; font-size: 10.5px; font-weight: 700; color: #FAF7F2; text-transform: uppercase; margin-bottom: 5px;">X / Twitter Handle</label>
                            <input type="text" name="seo_twitter_handle" value="<?php echo esc_attr($s['twitter_handle']); ?>" style="width: 100%; font-family: 'Geist Mono', monospace;" />
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end; padding-top: 4px;">
                        <button type="submit" class="button button-primary">Save PWA &amp; SEO Settings</button>
                    </div>
                </form>

                <!-- Right: Live Previews -->
                <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                    <!-- iOS / Android Home Screen Icon Preview -->
                    <div style="background: #171513; border: 1px solid rgba(255,255,255,0.12); border-radius: 4px; padding: 1.35rem;">
                        <div style="font-family: 'Geist Mono', monospace; font-size: 10px; font-weight: 800; color: #FBBF24; letter-spacing: 0.1em; text-transform: uppercase; margin-bottom: 1rem;">
                            HOME SCREEN APP ICON PREVIEW (iOS &amp; ANDROID)
                        </div>
                        <div style="display: flex; align-items: center; gap: 1.5rem; background: #0E0D0C; border: 1px solid rgba(255,255,255,0.08); border-radius: 4px; padding: 1.25rem;">
                            <div style="text-align: center;">
                                <img id="mga-live-icon-img" src="<?php echo esc_url($active_ico); ?>" alt="App Icon" style="width: 72px; height: 72px; border-radius: 17px; object-fit: cover; border: 1px solid rgba(255,255,255,0.16); box-shadow: 0 8px 20px rgba(0,0,0,0.55); display: block; margin: 0 auto 6px;" />
                                <span id="mga-live-short-name" style="font-family: 'Archivo', sans-serif; font-size: 12px; font-weight: 600; color: #FAF7F2;"><?php echo esc_html($s['short_name']); ?></span>
                            </div>
                            <div style="flex: 1;">
                                <div id="mga-live-app-name" style="font-family: 'Newsreader', Georgia, serif; font-size: 1.25rem; font-weight: 800; color: #FFFFFF;"><?php echo esc_html($s['app_name']); ?></div>
                                <div id="mga-live-app-desc" style="font-size: 12.5px; color: #A39A8E; margin-top: 3px;"><?php echo esc_html($s['app_description']); ?></div>
                                <div style="font-family: 'Geist Mono', monospace; font-size: 10px; color: #34D399; margin-top: 8px;">✓ Standalone · Maskable · Rich Install Enabled</div>
                            </div>
                        </div>
                    </div>

                    <!-- Google Search SERP Live Preview -->
                    <div style="background: #171513; border: 1px solid rgba(255,255,255,0.12); border-radius: 4px; padding: 1.35rem;">
                        <div style="font-family: 'Geist Mono', monospace; font-size: 10px; font-weight: 800; color: #FBBF24; letter-spacing: 0.1em; text-transform: uppercase; margin-bottom: 0.85rem;">
                            GOOGLE SEARCH RESULT PREVIEW
                        </div>
                        <div style="background: #0E0D0C; border: 1px solid rgba(255,255,255,0.08); border-radius: 4px; padding: 1rem 1.15rem;">
                            <div style="font-size: 12px; color: #A39A8E; margin-bottom: 4px;">https://magazineafrique.org</div>
                            <div id="mga-live-serp-title" style="font-size: 17px; font-weight: 600; color: #8AB4F8; line-height: 1.3; margin-bottom: 5px;"><?php echo esc_html($s['seo_home_title']); ?></div>
                            <div id="mga-live-serp-desc" style="font-size: 12.5px; color: #D6CEC3; line-height: 1.5;"><?php echo esc_html($s['seo_home_desc']); ?></div>
                        </div>
                    </div>

                    <!-- Open Graph Social Card Preview -->
                    <div style="background: #171513; border: 1px solid rgba(255,255,255,0.12); border-radius: 4px; padding: 1.35rem;">
                        <div style="font-family: 'Geist Mono', monospace; font-size: 10px; font-weight: 800; color: #FBBF24; letter-spacing: 0.1em; text-transform: uppercase; margin-bottom: 0.85rem;">
                            WHATSAPP / X / LINKEDIN SOCIAL SHARE CARD (1200×630)
                        </div>
                        <div style="background: #0E0D0C; border: 1px solid rgba(255,255,255,0.12); border-radius: 4px; overflow: hidden;">
                            <img id="mga-live-og-img" src="<?php echo esc_url($s['seo_og_image']); ?>" alt="OG Share Card" style="width: 100%; height: auto; aspect-ratio: 1200 / 630; object-fit: cover; display: block;" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
        (function ($) {
          var defaultIcon = <?php echo wp_json_encode($theme_uri . '/assets/images/icon-512.png?v=' . $ver); ?>;

          // Live preview bindings
          $('#pwa_app_name').on('input', function () { $('#mga-live-app-name').text($(this).val() || 'MGA'); });
          $('#pwa_short_name').on('input', function () { $('#mga-live-short-name').text($(this).val() || 'MGA'); });
          $('#pwa_app_description').on('input', function () { $('#mga-live-app-desc').text($(this).val() || 'Breaking News'); });
          $('#seo_home_title').on('input', function () { $('#mga-live-serp-title').text($(this).val()); });
          $('#seo_home_desc').on('input', function () { $('#mga-live-serp-desc').text($(this).val()); });

          $('#mga-reset-icon-btn').on('click', function () {
            $('#pwa_custom_icon_url').val('');
            $('#mga-live-icon-img').attr('src', defaultIcon);
          });

          // WordPress Media Library Picker
          $('.mga-media-pick').on('click', function (e) {
            e.preventDefault();
            if (typeof wp === 'undefined' || !wp.media) return;
            var targetSel  = $(this).data('target');
            var previewSel = $(this).data('preview');
            var frame = wp.media({
              title: 'Select Image Asset',
              button: { text: 'Use This Image' },
              multiple: false,
              library: { type: 'image' }
            });
            frame.on('select', function () {
              var att = frame.state().get('selection').first().toJSON();
              if (att && att.url) {
                $(targetSel).val(att.url);
                if (previewSel) $(previewSel).attr('src', att.url);
              }
            });
            frame.open();
          });
        })(jQuery);
        </script>
        <?php
    }
}
