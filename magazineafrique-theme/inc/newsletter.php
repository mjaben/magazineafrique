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

                <p class="newsletter-card-subtitle">
                    <?php echo esc_html($subtitle); ?>
                </p>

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
 * Automatically inject newsletter block into articles
 */
if (!function_exists('magazineafrique_inject_in_article_newsletter')) {
    function magazineafrique_inject_in_article_newsletter($content) {
        if (!is_singular('post') || !in_the_loop() || !is_main_query()) {
            return $content;
        }

        $paragraphs = explode('</p>', $content);
        if (count($paragraphs) < 7) {
            return $content;
        }

        $newsletter_html = magazineafrique_render_newsletter_card();
        $new_content = '';

        foreach ($paragraphs as $index => $paragraph) {
            if (trim($paragraph)) {
                $new_content .= $paragraph . '</p>';
            }

            if ($index === 5) {
                $new_content .= $newsletter_html;
            }
        }

        return $new_content;
    }
    add_filter('the_content', 'magazineafrique_inject_in_article_newsletter', 15);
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
