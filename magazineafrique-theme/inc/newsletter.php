<?php
/**
 * Magazine Afrique — Newsletter Integration & Subscription Engine
 *
 * @package MagazineAfrique
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Render the Newsletter Signup Card
 */
if (!function_exists('magazineafrique_render_newsletter_card')) {
    function magazineafrique_render_newsletter_card($title = null, $subtitle = null) {
        if (!$title) {
            $title = "The Africa Brief: Essential continental intelligence every Thursday";
        }
        if (!$subtitle) {
            $subtitle = "Join 45,000 leaders, investors, and policymakers receiving our curated economic and geopolitical analysis directly in their inbox.";
        }

        ob_start();
        ?>
        <div class="newsletter-card">
            <div class="newsletter-card-inner">
                <div class="newsletter-card-badge">
                    <span>✉</span> Weekly Newsletter
                </div>

                <h3 class="font-serif newsletter-card-title">
                    <?php echo esc_html($title); ?>
                </h3>

                <div class="newsletter-card-subtitle">
                    <?php echo esc_html($subtitle); ?>
                </div>

                <form class="magazine-newsletter-form newsletter-card-form">
                    <div class="newsletter-form-row">
                        <input type="email" name="email" placeholder="Your work email address" required class="newsletter-input" />
                        <button type="submit" class="btn-newsletter-submit">
                            Subscribe Free
                        </button>
                    </div>
                    <div class="newsletter-feedback"></div>
                    <span class="newsletter-privacy-note">
                        🔒 Zero spam. Unsubscribe in 1-click anytime.
                    </span>
                </form>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

/**
 * Automatically inject newsletter block into articles (top-level body paragraphs only)
 * Runs at priority 25 (AFTER in-article ads at priority 20) and inserts cleanly after
 * top-level paragraph #4 so it NEVER collides with ads (para 2 / para 6) or nests inside containers.
 */
if (!function_exists('magazineafrique_inject_in_article_newsletter')) {
    function magazineafrique_inject_in_article_newsletter($content) {
        if (!is_singular('post') || !in_the_loop() || !is_main_query()) {
            return $content;
        }

        $chunks = explode('</p>', $content);
        if (count($chunks) < 7) {
            return $content;
        }

        // Track top-level body paragraphs (skip paragraphs nested inside divs, ads, blockquotes, forms, etc.)
        $eligible = array();
        $nest_depth = 0;
        $last_idx = count($chunks) - 1;

        foreach ($chunks as $idx => $chunk) {
            if ($idx === $last_idx) {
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
            if (mb_strlen($plain) >= 30) {
                $eligible[] = $idx;
            }
        }

        if (count($eligible) < 6 || !isset($eligible[3])) {
            return $content;
        }

        $target_chunk_idx = $eligible[3]; // After 4th top-level body paragraph (cleanly between Ad #1 and Ad #2)
        $newsletter_html  = magazineafrique_render_newsletter_card();
        $new_content      = '';

        foreach ($chunks as $idx => $chunk) {
            if ($idx === $last_idx) {
                $new_content .= $chunk;
                continue;
            }
            $new_content .= $chunk . '</p>';
            if ($idx === $target_chunk_idx) {
                $new_content .= $newsletter_html;
            }
        }

        return $new_content;
    }
    add_filter('the_content', 'magazineafrique_inject_in_article_newsletter', 25);
}

/**
 * Handle AJAX subscription submission
 */
if (!function_exists('magazineafrique_handle_newsletter_subscription')) {
    function magazineafrique_handle_newsletter_subscription() {
        $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';

        if (!is_email($email)) {
            wp_send_json_error('Please provide a valid email address.');
        }

        $subscribers = get_option('magazineafrique_newsletter_subscribers', array());
        if (!in_array($email, $subscribers)) {
            $subscribers[] = $email;
            update_option('magazineafrique_newsletter_subscribers', $subscribers);
        }

        $webhook_url = get_option('magazineafrique_newsletter_webhook_url');
        if ($webhook_url) {
            wp_remote_post($webhook_url, array(
                'body' => json_encode(array('email' => $email, 'date' => current_time('mysql'))),
                'headers' => array('Content-Type' => 'application/json'),
                'timeout' => 5
            ));
        }

        wp_send_json_success('Subscription confirmed! Welcome to The Africa Brief.');
    }
    add_action('wp_ajax_nopriv_magazineafrique_subscribe', 'magazineafrique_handle_newsletter_subscription');
    add_action('wp_ajax_magazineafrique_subscribe', 'magazineafrique_handle_newsletter_subscription');
}
