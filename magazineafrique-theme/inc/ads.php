<?php
/**
 * Magazine Afrique — High-RPM Manual Google AdSense Monetization Engine
 * Auto Ads: OFF (100% publisher-controlled editorial positions)
 * Publisher Client: ca-pub-7175564788277515
 * Unified Responsive Display Unit: 9866978622
 *
 * Viewability & High-Bid Strategy:
 * - Multi-size programmatic auction via format hints (970x250, 728x90, 336x280, 300x600, 300x250)
 * - IntersectionObserver lazy hydration (rootMargin 320px) for >75% Active View viewability
 * - Hidden-slot skip guard (never fires wasted 0%-viewability requests on display:none breakpoints)
 * - Strict density caps (max 3 in-article units, max 3 homepage units, 0 on utility/checkout pages)
 * - Direct Brand Reach sponsor priority + post-hydration unfilled fallback
 * - 100% Ad-Free for paying Club Prestige subscribers; always visible for staff auditing
 *
 * @package MagazineAfrique
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('MAGAZINEAFRIQUE_ADSENSE_CLIENT')) {
    define('MAGAZINEAFRIQUE_ADSENSE_CLIENT', 'ca-pub-7175564788277515');
}

if (!defined('MAGAZINEAFRIQUE_ADSENSE_SLOT')) {
    define('MAGAZINEAFRIQUE_ADSENSE_SLOT', '9866978622');
}

/**
 * Determine if ads should be displayed on the current request
 */
if (!function_exists('magazineafrique_should_display_ads')) {
    function magazineafrique_should_display_ads() {
        if (is_admin() || is_404() || is_feed() || is_preview()) {
            return false;
        }

        // Never place AdSense on utility, auth, checkout, or direct-ad-sales pages
        $excluded_templates = array(
            'template-subscribe.php',
            'template-buy-ad-space.php',
            'template-onboarding.php',
            'template-profile.php',
            'template-notifications.php',
            'template-contact.php',
        );
        if (is_page_template($excluded_templates)) {
            return false;
        }

        $excluded_slugs = array(
            'subscribe',
            'advertise',
            'buy-ad-space',
            'onboarding',
            'profile',
            'notifications',
            'contact',
            'login',
            'register',
        );
        if (is_page($excluded_slugs)) {
            return false;
        }

        // Administrators and Editors always see live ads on editorial pages for auditing
        if (current_user_can('edit_posts')) {
            return true;
        }

        // 100% Ad-Free reading experience for paying Club Prestige subscribers
        $user_id = get_current_user_id();
        if ($user_id) {
            $sub_status = get_user_meta($user_id, 'magazineafrique_sub_status', true);
            if ($sub_status === 'active') {
                return false;
            }
            if (function_exists('wc_memberships_is_user_active_member') && wc_memberships_is_user_active_member($user_id, 'premium')) {
                return false;
            }
        }

        return true;
    }
}

/**
 * Enqueue Single Clean Google AdSense Script + Zero-CLS Broadsheet Ad Styles
 */
if (!function_exists('magazineafrique_enqueue_adsense_script')) {
    function magazineafrique_enqueue_adsense_script() {
        if (!magazineafrique_should_display_ads()) {
            return;
        }
        ?>
        <style id="magazineafrique-ads-css">
            /* Calm Broadsheet Ad Framing (Zero CLS & Invalid-Click Safe Breathing Room) */
            .vintage-ad-container {
                margin: 2rem auto;
                padding: 0.85rem 0;
                text-align: center;
                clear: both;
                width: 100%;
                box-sizing: border-box;
                border-top: 1px solid rgba(35, 31, 29, 0.12);
                border-bottom: 1px solid rgba(35, 31, 29, 0.12);
            }
            [data-theme="dark"] .vintage-ad-container {
                border-top-color: rgba(255, 255, 255, 0.1);
                border-bottom-color: rgba(255, 255, 255, 0.1);
            }
            .vintage-ad-container.sidebar-ad-zone {
                margin: 0 auto 0.5rem;
                padding: 0.75rem;
                background: rgba(35, 31, 29, 0.025);
                border: 1px solid rgba(35, 31, 29, 0.14);
                border-radius: 3px;
            }
            [data-theme="dark"] .vintage-ad-container.sidebar-ad-zone {
                background: rgba(255, 255, 255, 0.025);
                border-color: rgba(255, 255, 255, 0.12);
            }
            /* Hide desktop sticky sidebar ad on <1024px so mobile never stacks extra ads at page bottom */
            @media (max-width: 1023px) {
                .vintage-ad-container.sidebar-ad-zone {
                    display: none !important;
                }
            }
            .vintage-ad-label {
                font-family: 'Geist Mono', 'JetBrains Mono', monospace;
                font-size: 0.6rem;
                font-weight: 700;
                letter-spacing: 0.16em;
                text-transform: uppercase;
                color: var(--text-muted, #857D73);
                margin-bottom: 0.55rem;
                line-height: 1;
            }
            .vintage-ad-box {
                background: transparent;
                border: none !important;
                padding: 0;
                display: block;
                width: 100%;
                box-sizing: border-box;
                margin: 0 auto;
                position: relative;
                overflow: hidden;
            }
            .vintage-ad-box--leaderboard {
                max-width: 970px;
                min-height: 90px;
            }
            .vintage-ad-box--in-article {
                max-width: 728px;
                min-height: 250px;
            }
            .vintage-ad-box--sidebar {
                width: 300px;
                max-width: 100%;
                min-height: 250px;
            }
            @media (min-width: 768px) {
                .vintage-ad-box--leaderboard {
                    min-height: 90px;
                }
                .vintage-ad-box--in-article {
                    min-height: 250px;
                }
            }
            .vintage-ad-box ins.adsbygoogle {
                display: block !important;
                width: 100%;
                margin: 0 auto;
            }
            .vintage-ad-box--sidebar ins.adsbygoogle {
                width: 300px;
                max-width: 100%;
            }
            .vintage-ad-box ins.adsbygoogle[data-ad-status="unfilled"],
            .vintage-ad-box.ad-slot-unfilled ins.adsbygoogle {
                display: none !important;
            }

            /* Direct Brand Reach Fallback (ONLY visible after a hydrated slot comes back unfilled/blocked) */
            .ad-house-fallback {
                display: none;
                align-items: center;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 1rem;
                padding: 1rem 1.4rem;
                background: linear-gradient(135deg, #171513 0%, #26211C 100%);
                color: #FAF7F2;
                border: 2px solid #000000;
                box-shadow: 4px 4px 0px #000000;
                border-radius: 3px;
                text-align: left;
                width: 100%;
                box-sizing: border-box;
            }
            .vintage-ad-box ins.adsbygoogle[data-ad-status="unfilled"] ~ .ad-house-fallback,
            .vintage-ad-box:has(ins.adsbygoogle[data-ad-status="unfilled"]) .ad-house-fallback,
            .vintage-ad-box.ad-slot-unfilled .ad-house-fallback {
                display: flex !important;
            }
            .vintage-ad-box:has(ins.adsbygoogle[data-ad-status="filled"]) .ad-house-fallback,
            .vintage-ad-box:has(ins.adsbygoogle iframe) .ad-house-fallback,
            .vintage-ad-box.ad-slot-filled .ad-house-fallback {
                display: none !important;
            }
            .ad-house-fallback-left {
                flex: 1 1 260px;
            }
            .ad-house-fallback-kicker {
                font-family: 'Geist Mono', 'JetBrains Mono', monospace;
                font-size: 0.625rem;
                font-weight: 800;
                color: #FBBF24;
                letter-spacing: 0.1em;
                text-transform: uppercase;
                margin-bottom: 0.2rem;
            }
            .ad-house-fallback-title {
                font-family: 'Newsreader', 'Playfair Display', Georgia, serif;
                font-size: 1.05rem;
                font-weight: 700;
                color: #FAF7F2;
                margin: 0 0 0.25rem;
                line-height: 1.3;
            }
            .ad-house-fallback-desc {
                font-family: 'Plus Jakarta Sans', sans-serif;
                font-size: 0.78rem;
                color: #D6CEC3;
                margin: 0;
                line-height: 1.4;
            }
            .ad-house-fallback-btn {
                font-family: 'Geist Mono', 'JetBrains Mono', monospace;
                font-size: 0.72rem;
                font-weight: 800;
                text-transform: uppercase;
                letter-spacing: 0.06em;
                background-color: #D97706;
                color: #0E0D0C !important;
                padding: 0.55rem 1.05rem;
                border: 2px solid #000000;
                box-shadow: 3px 3px 0px #000000;
                border-radius: 2px;
                text-decoration: none !important;
                white-space: nowrap;
                transition: transform 0.15s ease, background-color 0.15s ease;
            }
            .ad-house-fallback-btn:hover {
                background-color: #FBBF24;
                transform: translate(-1px, -1px);
            }
            .ad-house-fallback--sidebar {
                padding: 1.25rem 1rem;
                text-align: center;
                flex-direction: column;
            }
            .ad-house-fallback--sidebar .ad-house-fallback-btn {
                width: 100%;
                text-align: center;
                box-sizing: border-box;
            }
        </style>
        <?php
    }
    add_action('wp_head', 'magazineafrique_enqueue_adsense_script', 5);
}

/**
 * Unified High-RPM Ad Unit Renderer (Direct Brand Reach priority + AdSense Slot 9866978622)
 *
 * @param array $args Configuration options for the placement.
 * @return string Rendered HTML markup.
 */
if (!function_exists('magazineafrique_build_ad_unit')) {
    function magazineafrique_build_ad_unit($args = array()) {
        if (!magazineafrique_should_display_ads()) {
            return '';
        }

        $defaults = array(
            'placement'        => 'mid_home',
            'container_class'  => 'container-editorial',
            'box_variant'      => 'leaderboard', // leaderboard | in-article | sidebar
            'ad_format'        => 'horizontal',  // horizontal | rectangle, horizontal | vertical, rectangle
            'full_width_resp'  => 'true',
            'hydration'        => 'lazy',        // eager | lazy
            'direct_spot'      => '',
            'direct_zone'      => '',
            'sidebar_fallback' => false,
        );
        $cfg = wp_parse_args($args, $defaults);

        // 1. Direct Brand Reach Partner campaign always takes top priority
        if (!empty($cfg['direct_spot']) && function_exists('magazineafrique_get_active_brand_ad')) {
            $direct_ad = magazineafrique_get_active_brand_ad($cfg['direct_spot'], $cfg['direct_zone']);
            if ($direct_ad) {
                $max_w = ($cfg['box_variant'] === 'sidebar') ? 'width: 300px; margin: 0 auto;' : 'max-width: 970px;';
                ob_start();
                ?>
                <div class="vintage-ad-container <?php echo esc_attr($cfg['container_class']); ?>" data-ad-placement="<?php echo esc_attr($cfg['placement']); ?>">
                    <div class="vintage-ad-label">— CONTINENTAL BRAND REACH PARTNER —</div>
                    <div class="vintage-ad-box direct-brand-reach-box" style="<?php echo esc_attr($max_w); ?> padding: 0; background: transparent; border: 1px solid rgba(0,0,0,0.15);">
                        <a href="<?php echo esc_url($direct_ad->destination_url); ?>" target="_blank" rel="sponsored noopener" class="direct-brand-ad-link" data-campaign-id="<?php echo esc_attr($direct_ad->id); ?>" style="display: block; width: 100%;">
                            <img src="<?php echo esc_url($direct_ad->creative_url); ?>" alt="<?php echo esc_attr($direct_ad->brand_name); ?>" class="direct-brand-ad-img" style="max-width: 100%; height: auto; display: block; margin: 0 auto;" />
                        </a>
                    </div>
                </div>
                <?php
                return ob_get_clean();
            }
        }

        // 2. Programmatic AdSense Display Unit (ca-pub-7175564788277515 / 9866978622)
        $box_class = 'vintage-ad-box vintage-ad-box--' . sanitize_html_class($cfg['box_variant']);
        ob_start();
        ?>
        <aside class="vintage-ad-container <?php echo esc_attr($cfg['container_class']); ?>" aria-label="Advertisement" data-ad-placement="<?php echo esc_attr($cfg['placement']); ?>">
            <div class="vintage-ad-label">— ADVERTISEMENT —</div>
            <div class="<?php echo esc_attr($box_class); ?>" data-ad-hydration="<?php echo esc_attr($cfg['hydration']); ?>" data-ad-placement="<?php echo esc_attr($cfg['placement']); ?>">
                <ins class="adsbygoogle"
                     style="display:block"
                     data-ad-client="<?php echo esc_attr(MAGAZINEAFRIQUE_ADSENSE_CLIENT); ?>"
                     data-ad-slot="<?php echo esc_attr(MAGAZINEAFRIQUE_ADSENSE_SLOT); ?>"
                     data-ad-format="<?php echo esc_attr($cfg['ad_format']); ?>"
                     data-full-width-responsive="<?php echo esc_attr($cfg['full_width_resp']); ?>"></ins>
                <?php if (!empty($cfg['sidebar_fallback'])) : ?>
                <div class="ad-house-fallback ad-house-fallback--sidebar">
                    <div class="ad-house-fallback-kicker">✦ Continental Brand Reach</div>
                    <h4 class="ad-house-fallback-title">Reach 1.8M+ Decision Makers</h4>
                    <p class="ad-house-fallback-desc">Premium sticky sidebar placement across all editorial desks.</p>
                    <a href="<?php echo esc_url(home_url('/advertise/')); ?>" class="ad-house-fallback-btn">
                        Reserve Ad →
                    </a>
                </div>
                <?php else : ?>
                <div class="ad-house-fallback">
                    <div class="ad-house-fallback-left">
                        <div class="ad-house-fallback-kicker">✦ Pan-African Brand Reach Inventory</div>
                        <h4 class="ad-house-fallback-title">Reach 1.8M+ Continental Decision Makers &amp; Founders</h4>
                        <p class="ad-house-fallback-desc">Promote your brand directly across our investigative dossiers and regional economic briefings.</p>
                    </div>
                    <a href="<?php echo esc_url(home_url('/advertise/')); ?>" class="ad-house-fallback-btn">
                        Reserve Ad Space →
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </aside>
        <?php
        return ob_get_clean();
    }
}

/**
 * 1. Top Desk Leaderboard (Archives, Categories, Tags, Search — NOT Homepage or Single Articles)
 */
if (!function_exists('magazineafrique_render_ad_header')) {
    function magazineafrique_render_ad_header() {
        echo magazineafrique_build_ad_unit(array(
            'placement'       => 'header_leaderboard',
            'container_class' => 'header-ad-zone container-editorial',
            'box_variant'     => 'leaderboard',
            'ad_format'       => 'horizontal',
            'full_width_resp' => 'true',
            'hydration'       => 'eager',
            'direct_spot'     => 'header_masthead',
            'direct_zone'     => 'header',
        ));
    }
}

/**
 * 2. In-Article Prime Unit (After Paragraph 2 — Peak Attention & High CTR)
 */
if (!function_exists('magazineafrique_render_article_ad_1')) {
    function magazineafrique_render_article_ad_1($hydration = 'eager') {
        return magazineafrique_build_ad_unit(array(
            'placement'       => 'in_article_primary',
            'container_class' => 'in-article-ad-1 my-6',
            'box_variant'     => 'in-article',
            'ad_format'       => 'rectangle, horizontal',
            'full_width_resp' => 'true',
            'hydration'       => ($hydration === 'lazy') ? 'lazy' : 'eager',
            'direct_spot'     => 'in_article',
            'direct_zone'     => 'article_1',
        ));
    }
}

/**
 * 3. In-Article Secondary Unit (Mid-Article & Deep Reads — Lazy Hydrated for High Viewability)
 */
if (!function_exists('magazineafrique_render_article_ad_2')) {
    function magazineafrique_render_article_ad_2() {
        return magazineafrique_build_ad_unit(array(
            'placement'       => 'in_article_mid',
            'container_class' => 'in-article-ad-2 my-6',
            'box_variant'     => 'in-article',
            'ad_format'       => 'rectangle, horizontal',
            'full_width_resp' => 'true',
            'hydration'       => 'lazy',
            'direct_spot'     => 'in_article',
            'direct_zone'     => 'article_2',
        ));
    }
}

/**
 * 4. Sticky Desktop Sidebar Unit (300x600 Half-Page / 300x250 Rectangle — #1 Desktop RPM Slot)
 */
if (!function_exists('magazineafrique_render_ad_sidebar')) {
    function magazineafrique_render_ad_sidebar() {
        echo magazineafrique_build_ad_unit(array(
            'placement'        => 'sidebar_sticky',
            'container_class'  => 'sidebar-ad-zone',
            'box_variant'      => 'sidebar',
            'ad_format'        => 'vertical, rectangle',
            'full_width_resp'  => 'false',
            'hydration'        => 'eager',
            'direct_spot'      => 'sidebar',
            'direct_zone'      => 'sidebar',
            'sidebar_fallback' => true,
        ));
    }
}

/**
 * 5. Conclusion / Pre-Footer Leaderboard (Lazy Hydrated — Suppressed on Footer of Single Posts)
 */
if (!function_exists('magazineafrique_render_ad_bottom')) {
    function magazineafrique_render_ad_bottom($placement = 'bottom_leaderboard') {
        echo magazineafrique_build_ad_unit(array(
            'placement'       => sanitize_key($placement),
            'container_class' => 'bottom-ad-zone container-editorial',
            'box_variant'     => 'leaderboard',
            'ad_format'       => 'horizontal',
            'full_width_resp' => 'true',
            'hydration'       => 'lazy',
            'direct_spot'     => 'bottom',
            'direct_zone'     => 'bottom',
        ));
    }
}

/**
 * 6. Mid-Home Editorial Leaderboard (Lazy Hydrated between Major Front Page Desks)
 */
if (!function_exists('magazineafrique_render_ad_mid_home')) {
    function magazineafrique_render_ad_mid_home($slot_index = 1) {
        $zone_key = ($slot_index === 2) ? 'mid_home_lower' : 'mid_home_upper';
        echo magazineafrique_build_ad_unit(array(
            'placement'       => $zone_key,
            'container_class' => 'mid-home-ad-zone container-editorial',
            'box_variant'     => 'leaderboard',
            'ad_format'       => 'horizontal',
            'full_width_resp' => 'true',
            'hydration'       => 'lazy',
            'direct_spot'     => ($slot_index === 1) ? 'header_masthead' : '',
            'direct_zone'     => $zone_key,
        ));
    }
}

/**
 * Smart High-RPM In-Article Ad Injector
 * Disciplined, non-intrusive spacing with a strict MAX 3 cap:
 * - < 3 body paragraphs:  0 in-article ads (Article Conclusion unit covers brief dispatches)
 * - 3–6 body paragraphs:  1 ad  (after body paragraph 2 — eager)
 * - 7–12 body paragraphs: 2 ads (after body paragraphs 2 & 6 — #2 lazy)
 * - 13+ body paragraphs:  3 ads (after body paragraphs 2, 6 & 11 — #2 & #3 lazy)
 *
 * Skips empty paragraphs, image-only paragraphs, short subhead lines (<25 chars),
 * blockquote interiors, and never injects immediately before the final paragraph.
 */
if (!function_exists('magazineafrique_inject_in_article_ads')) {
    function magazineafrique_inject_in_article_ads($content) {
        if (!is_singular('post') || !is_main_query() || !magazineafrique_should_display_ads()) {
            return $content;
        }

        // Do not inject inside paywall preview excerpts
        if (function_exists('magazineafrique_is_premium_post') && magazineafrique_is_premium_post() &&
            (!function_exists('magazineafrique_user_has_active_subscription') || !magazineafrique_user_has_active_subscription())) {
            return $content;
        }

        $chunks = explode('</p>', $content);
        if (count($chunks) < 4) {
            return $content;
        }

        // Identify eligible TOP-LEVEL meaningful body paragraph indices (never inside divs, forms, newsletter cards, blockquotes, tables, figures, or sections)
        $eligible = array();
        $nest_depth = 0;

        foreach ($chunks as $idx => $chunk) {
            // Last trailing chunk after final </p> is not a closed paragraph
            if ($idx === count($chunks) - 1) {
                break;
            }

            $opens  = preg_match_all('/<(div|aside|form|blockquote|section|figure|table|details)\b[^>]*>/i', $chunk);
            $closes = preg_match_all('/<\/(div|aside|form|blockquote|section|figure|table|details)>/i', $chunk);
            $nest_depth += ($opens - $closes);
            if ($nest_depth < 0) {
                $nest_depth = 0;
            }
            if ($nest_depth > 0) {
                continue;
            }

            $plain = trim(wp_strip_all_tags($chunk));
            $plain = html_entity_decode($plain, ENT_QUOTES, 'UTF-8');
            $plain = trim(preg_replace('/\s+/u', ' ', $plain));

            // Require at least 35 characters of real prose so we never inject right after captions/labels
            if (mb_strlen($plain) >= 35) {
                $eligible[] = $idx;
            }
        }

        $eligible_count = count($eligible);
        if ($eligible_count < 3) {
            return $content;
        }

        // Determine insertion points (0-based positions within $eligible; never after the last eligible para)
        $target_positions = array();
        if ($eligible_count <= 6) {
            $target_positions[] = 1; // After 2nd meaningful paragraph
        } elseif ($eligible_count <= 12) {
            $target_positions[] = 1; // After 2nd
            $target_positions[] = 5; // After 6th
        } else {
            $target_positions[] = 1;  // After 2nd
            $target_positions[] = 5;  // After 6th
            $target_positions[] = 10; // After 11th (hard cap: 3 units max)
        }

        // Map to actual chunk indices while guaranteeing at least 1 paragraph remains after the last ad
        $last_eligible_idx = $eligible[$eligible_count - 1];
        $insert_map = array(); // chunk_index => ordinal (1, 2, 3)
        $ordinal = 1;
        foreach ($target_positions as $pos) {
            if (isset($eligible[$pos]) && $eligible[$pos] < $last_eligible_idx) {
                $insert_map[$eligible[$pos]] = $ordinal;
                $ordinal++;
            }
        }

        if (empty($insert_map)) {
            return $content;
        }

        $output = '';
        $last_idx = count($chunks) - 1;
        foreach ($chunks as $idx => $chunk) {
            if ($idx === $last_idx) {
                $output .= $chunk;
                continue;
            }
            $output .= $chunk . '</p>';
            if (isset($insert_map[$idx])) {
                $slot_num = $insert_map[$idx];
                $output .= ($slot_num === 1)
                    ? magazineafrique_render_article_ad_1('eager')
                    : magazineafrique_render_article_ad_2();
            }
        }

        return $output;
    }
    add_filter('the_content', 'magazineafrique_inject_in_article_ads', 20);
}

/**
 * Shortcode support for manual ad placement: [magazineafrique_ad type="article_1|article_2|sidebar|bottom|header"]
 */
add_shortcode('magazineafrique_ad', function($atts) {
    $atts = shortcode_atts(array(
        'type' => 'article_1',
    ), $atts);

    switch ($atts['type']) {
        case 'article_2':
            return magazineafrique_render_article_ad_2();
        case 'sidebar':
            ob_start();
            magazineafrique_render_ad_sidebar();
            return ob_get_clean();
        case 'bottom':
            ob_start();
            magazineafrique_render_ad_bottom();
            return ob_get_clean();
        case 'header':
            ob_start();
            magazineafrique_render_ad_header();
            return ob_get_clean();
        case 'article_1':
        default:
            return magazineafrique_render_article_ad_1('lazy');
    }
});

/**
 * Centralized Viewability-First Ad Hydration & Unfilled Fallback Engine
 * - Hydrates eager slots immediately ONLY when visible (width >= 200px)
 * - Lazy-hydrates below-the-fold slots via IntersectionObserver (rootMargin: 320px)
 * - Prevents TagError on hidden responsive slots and prevents premature fallback cards
 */
if (!function_exists('magazineafrique_ad_hydration_engine')) {
    function magazineafrique_ad_hydration_engine() {
        if (!magazineafrique_should_display_ads()) {
            return;
        }
        ?>
        <script id="magazineafrique-ad-engine">
        (function () {
            var adsenseSrc = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=<?php echo esc_js(MAGAZINEAFRIQUE_ADSENSE_CLIENT); ?>';
            var adsenseRequested = false;

            function ensureAdsenseScript() {
                if (adsenseRequested || document.querySelector('script[src*="pagead2.googlesyndication.com/pagead/js/adsbygoogle.js"]')) {
                    adsenseRequested = true;
                    return;
                }
                adsenseRequested = true;
                var s = document.createElement('script');
                s.async = true;
                s.src = adsenseSrc;
                s.crossOrigin = 'anonymous';
                document.head.appendChild(s);
            }

            function isVisibleSlot(box) {
                if (!box || box.offsetParent === null) return false;
                var rect = box.getBoundingClientRect();
                return rect.width >= 200;
            }

            function evaluateAdSlot(box) {
                var ins = box.querySelector('ins.adsbygoogle');
                if (!ins) return;
                var status = ins.getAttribute('data-ad-status');
                var hasIframe = !!ins.querySelector('iframe');
                var hasVisibleContent = hasIframe || ins.offsetHeight >= 40 || ins.childElementCount > 0;

                if (status === 'filled' || (status !== 'unfilled' && hasVisibleContent)) {
                    box.classList.add('ad-slot-filled');
                    box.classList.remove('ad-slot-unfilled');
                } else if (status === 'unfilled') {
                    box.classList.remove('ad-slot-filled');
                    box.classList.add('ad-slot-unfilled');
                }
            }

            function hydrateSlot(box) {
                if (!box || box.getAttribute('data-ma-ad-pushed') === '1') return true;
                if (!isVisibleSlot(box)) return false;

                var ins = box.querySelector('ins.adsbygoogle');
                if (!ins) return true;

                box.setAttribute('data-ma-ad-pushed', '1');
                ensureAdsenseScript();

                if (typeof MutationObserver !== 'undefined') {
                    var mo = new MutationObserver(function () {
                        evaluateAdSlot(box);
                    });
                    mo.observe(ins, {
                        attributes: true,
                        attributeFilter: ['data-ad-status', 'data-adsbygoogle-status', 'style'],
                        childList: true,
                        subtree: true
                    });
                }

                try {
                    (window.adsbygoogle = window.adsbygoogle || []).push({});
                } catch (err) {
                    box.classList.add('ad-slot-unfilled');
                }

                // Evaluate 3.5s AFTER this specific slot was pushed so lazy slots never flash fallback early
                setTimeout(function () {
                    evaluateAdSlot(box);
                    if (!box.classList.contains('ad-slot-filled')) {
                        var hasIframe = !!ins.querySelector('iframe');
                        if (!hasIframe && ins.offsetHeight < 30) {
                            box.classList.add('ad-slot-unfilled');
                        }
                    }
                }, 3500);

                return true;
            }

            function initAdEngine() {
                var boxes = Array.prototype.slice.call(document.querySelectorAll('.vintage-ad-box[data-ad-hydration]'));
                if (!boxes.length) return;

                var lazyObserver = null;
                if (typeof IntersectionObserver !== 'undefined') {
                    lazyObserver = new IntersectionObserver(function (entries) {
                        entries.forEach(function (entry) {
                            if (entry.isIntersecting) {
                                var target = entry.target;
                                if (hydrateSlot(target)) {
                                    lazyObserver.unobserve(target);
                                }
                            }
                        });
                    }, {
                        rootMargin: '320px 0px 320px 0px',
                        threshold: 0.01
                    });
                }

                boxes.forEach(function (box) {
                    var mode = box.getAttribute('data-ad-hydration');
                    if (mode === 'eager') {
                        // Give LCP hero image a short 650ms bandwidth head start on Slow 4G before fetching AdSense
                        setTimeout(function () { hydrateSlot(box); }, 650);
                    } else if (lazyObserver) {
                        lazyObserver.observe(box);
                    } else {
                        setTimeout(function () { hydrateSlot(box); }, 650);
                    }
                });

                // Re-check previously hidden responsive slots on orientation change / resize
                var resizeTimer = null;
                window.addEventListener('resize', function () {
                    clearTimeout(resizeTimer);
                    resizeTimer = setTimeout(function () {
                        boxes.forEach(function (box) {
                            if (box.getAttribute('data-ma-ad-pushed') === '1') return;
                            if (box.getAttribute('data-ad-hydration') === 'eager') {
                                hydrateSlot(box);
                            } else if (lazyObserver && isVisibleSlot(box)) {
                                lazyObserver.observe(box);
                            }
                        });
                    }, 250);
                }, { passive: true });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initAdEngine);
            } else {
                initAdEngine();
            }
        })();
        </script>
        <?php
    }
    add_action('wp_footer', 'magazineafrique_ad_hydration_engine', 95);
}
