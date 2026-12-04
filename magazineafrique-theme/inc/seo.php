<?php
/**
 * Magazine Afrique — Comprehensive Editorial SEO, Open Graph & Structured Data Engine
 * 
 * Provides end-to-end SEO optimization across all page types:
 * - Dynamically generated editorial meta titles & descriptions
 * - Self-referencing canonical URLs
 * - Google Discover optimized robots directives (max-image-preview:large)
 * - Complete Open Graph (Facebook, WhatsApp, LinkedIn, Telegram) & Twitter Card markup
 * - Google News & AI compliant JSON-LD Schemas:
 *   - NewsMediaOrganization (all pages with bureaus & governance)
 *   - WebSite with SearchAction (homepage)
 *   - AnalysisNewsArticle / NewsArticle with Speakable & Author data (single articles)
 *   - CollectionPage (category/tag archives)
 *   - ProfilePage (author archives)
 *   - AboutPage / ContactPage / WebPage (static pages)
 *   - BreadcrumbList (navigational schema for rich SERP snippets)
 *
 * @package MagazineAfrique
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 1. Editorial Document Title Separator & Parts Filter
 */
function magazineafrique_seo_document_title_separator($sep) {
    return '—';
}
add_filter('document_title_separator', 'magazineafrique_seo_document_title_separator');

function magazineafrique_seo_document_title_parts($title) {
    if (is_front_page()) {
        $title['title'] = 'MGA — ' . get_bloginfo('name');
        $title['tagline'] = 'Breaking News, Geopolitics, Enterprise & Culture';
    } elseif (is_category()) {
        $cat = get_queried_object();
        $title['title'] = $cat ? $cat->name . ' Intelligence & Wire' : single_cat_title('', false);
        $title['site'] = get_bloginfo('name');
    } elseif (is_tag()) {
        $tag = get_queried_object();
        $title['title'] = '#' . ($tag ? $tag->name : single_tag_title('', false)) . ' Dossiers';
        $title['site'] = get_bloginfo('name');
    } elseif (is_author()) {
        $author = get_queried_object();
        $title['title'] = ($author ? $author->display_name : 'Correspondent') . ' Dispatches';
        $title['site'] = get_bloginfo('name');
    } elseif (is_search()) {
        $title['title'] = 'Search: "' . get_search_query() . '"';
        $title['site'] = get_bloginfo('name');
    } elseif (is_404()) {
        $title['title'] = '404 Dispatch Not Found';
        $title['site'] = get_bloginfo('name');
    } elseif (is_page()) {
        if (is_page('about') || is_page_template('template-about.php')) {
            $title['title'] = 'Institutional Charter & Editorial Board';
        } elseif (is_page('contact') || is_page_template('template-contact.php')) {
            $title['title'] = 'Continental Bureaus & Editorial Desks';
        } elseif (is_page('advertise') || is_page('buy-ad-space') || is_page_template('template-buy-ad-space.php')) {
            $title['title'] = 'Brand Reach Advertising & Sponsored Dossiers';
        } elseif (is_page('subscribe') || is_page_template('template-subscribe.php')) {
            $title['title'] = 'Club Prestige Membership & Subscription';
        } elseif (is_page('feed') || is_page_template('template-feed.php')) {
            $title['title'] = 'Pan-African Intelligence Wire & Reader Feed';
        }
        $title['site'] = get_bloginfo('name');
    }
    return $title;
}
add_filter('document_title_parts', 'magazineafrique_seo_document_title_parts');

/**
 * 2. Helper: Get Dynamic Meta Description
 */
function magazineafrique_seo_get_description() {
    $desc = '';

    if (is_front_page() || is_home()) {
        $pwa_seo = function_exists('magazineafrique_get_pwa_seo_settings') ? magazineafrique_get_pwa_seo_settings() : array();
        $desc = !empty($pwa_seo['seo_home_desc'])
            ? $pwa_seo['seo_home_desc']
            : "MGA (Magazine Afrique) — Breaking News, pan-African geopolitical analysis, macroeconomic intelligence, business, technology, and culture across all 54 African states.";
    } elseif (is_single()) {
        $post = get_post();
        if ($post) {
            if (!empty($post->post_excerpt)) {
                $desc = wp_strip_all_tags($post->post_excerpt);
            } else {
                $desc = wp_trim_words(wp_strip_all_tags(strip_shortcodes($post->post_content)), 28, '...');
            }
        }
    } elseif (is_page()) {
        $post = get_post();
        if ($post) {
            if (is_page('about') || is_page_template('template-about.php')) {
                $desc = "Magazine Afrique Institutional Charter — Pan-African journal dedicated to independent geopolitical analysis, economic sovereignty, and intellectual inquiry across all 54 African states.";
            } elseif (is_page('contact') || is_page_template('template-contact.php')) {
                $desc = "Contact Magazine Afrique editorial desks, foreign correspondents, and bureau chiefs in Dakar, Lagos, Nairobi, Johannesburg, Cairo, London, and headquarters.";
            } elseif (is_page('privacy-policy')) {
                $desc = "Magazine Afrique Privacy Policy & Data Governance — How we collect, safeguard, and respect reader information under GDPR and continental privacy regulations.";
            } elseif (is_page('terms')) {
                $desc = "Magazine Afrique Terms of Service, Syndication Rights, Editorial Copyright, and Reader License.";
            } elseif (is_page('advertise') || is_page('buy-ad-space') || is_page_template('template-buy-ad-space.php')) {
                $desc = "Reach 1.8M+ continental decision-makers, executives, and sovereign founders through Magazine Afrique Brand Reach, sponsored intelligence dossiers, and display advertising.";
            } elseif (is_page('subscribe') || is_page_template('template-subscribe.php')) {
                $desc = "Join the Magazine Afrique Club Prestige — Sovereign membership providing unrestricted access to classified dossiers, real-time geopolitical intelligence, executive briefings, and ad-free journalism.";
            } elseif (is_page('feed') || is_page_template('template-feed.php')) {
                $desc = "Personalized Pan-African Wire — Live dispatches, following feeds, and curated geopolitical reports tailored to your sovereign interests.";
            } elseif (is_page('newsletter')) {
                $desc = "Subscribe to The Africa Brief — Essential continental intelligence, macroeconomic trends, and diplomatic briefings delivered every Thursday.";
            } elseif (!empty($post->post_excerpt)) {
                $desc = wp_strip_all_tags($post->post_excerpt);
            } else {
                $desc = wp_trim_words(wp_strip_all_tags(strip_shortcodes($post->post_content)), 28, '...');
            }
        }
    } elseif (is_category()) {
        $cat_desc = category_description();
        if (!empty($cat_desc)) {
            $desc = wp_strip_all_tags($cat_desc);
        } else {
            $cat_name = single_cat_title('', false);
            $desc = "Latest investigative dossiers, market wires, policy analysis, and reports on " . $cat_name . " across Africa from Magazine Afrique.";
        }
    } elseif (is_tag()) {
        $tag_name = single_tag_title('', false);
        $desc = "Special coverage, news dispatches, and deep-dive investigations tagged #" . $tag_name . " across the African continent.";
    } elseif (is_author()) {
        $author = get_queried_object();
        $author_name = $author ? $author->display_name : 'Author';
        $desc = "Author archive: Read the latest dispatches, investigations, and commentary by " . $author_name . " on Magazine Afrique.";
    } elseif (is_search()) {
        $desc = 'Editorial search results for "' . get_search_query() . '" across Magazine Afrique dossiers, investigations, and archives.';
    } elseif (is_404()) {
        $desc = 'The requested dispatch or dossier could not be located in the Magazine Afrique archives.';
    }

    if (empty($desc)) {
        $desc = get_bloginfo('description') ?: "Pan-African journal of geopolitics, macroeconomic intelligence, and sovereign enterprise.";
    }

    return esc_attr(trim(preg_replace('/\s+/', ' ', $desc)));
}

/**
 * 3. Helper: Get Canonical URL
 */
function magazineafrique_seo_get_canonical_url() {
    if (is_front_page() || is_home()) {
        return home_url('/');
    } elseif (is_single() || is_page()) {
        return get_permalink();
    } elseif (is_category() || is_tag() || is_tax()) {
        $term = get_queried_object();
        return $term ? get_term_link($term) : home_url('/');
    } elseif (is_author()) {
        $author = get_queried_object();
        return $author ? get_author_posts_url($author->ID) : home_url('/');
    } elseif (is_search()) {
        return home_url('/?s=' . urlencode(get_search_query()));
    }
    return home_url('/');
}

/**
 * 4. Helper: Get Primary Featured Image (Branded 1200x630 OG Share Card Fallback)
 */
function magazineafrique_seo_get_image() {
    $pwa_seo  = function_exists('magazineafrique_get_pwa_seo_settings') ? magazineafrique_get_pwa_seo_settings() : array();
    $ver      = defined('MAGAZINEAFRIQUE_VERSION') ? MAGAZINEAFRIQUE_VERSION : '1.9.18';
    $fallback = !empty($pwa_seo['seo_og_image'])
        ? $pwa_seo['seo_og_image']
        : (get_template_directory_uri() . '/assets/images/og-share-card.png?v=' . $ver);

    $image_data = array(
        'url'    => $fallback,
        'width'  => 1200,
        'height' => 630,
        'alt'    => 'MGA — Magazine Afrique Breaking News'
    );

    if (is_single() || is_page()) {
        $post_id = get_the_ID();
        if (has_post_thumbnail($post_id)) {
            $src = wp_get_attachment_image_src(get_post_thumbnail_id($post_id), 'magazine-hero');
            if ($src) {
                $image_data['url'] = $src[0];
                $image_data['width'] = $src[1];
                $image_data['height'] = $src[2];
                $image_data['alt'] = get_the_title($post_id);
            }
        }
    }

    return $image_data;
}

/**
 * 4b. Yoast SEO Integration — Prevent Duplicate Meta/OG/Canonical Tags When Yoast Is Active
 */
if (defined('WPSEO_VERSION')) {
    add_filter('wpseo_title', function ($title) {
        if (is_front_page() && function_exists('magazineafrique_get_pwa_seo_settings')) {
            $s = magazineafrique_get_pwa_seo_settings();
            if (!empty($s['seo_home_title'])) {
                return $s['seo_home_title'];
            }
        }
        return $title;
    }, 20);

    add_filter('wpseo_metadesc', function ($desc) {
        if (is_front_page() && function_exists('magazineafrique_get_pwa_seo_settings')) {
            $s = magazineafrique_get_pwa_seo_settings();
            if (!empty($s['seo_home_desc'])) {
                return $s['seo_home_desc'];
            }
        }
        return $desc;
    }, 20);

    add_filter('wpseo_opengraph_image', function ($img) {
        if (empty($img)) {
            $fallback = magazineafrique_seo_get_image();
            return $fallback['url'];
        }
        return $img;
    }, 20);

    add_filter('wpseo_twitter_image', function ($img) {
        if (empty($img)) {
            $fallback = magazineafrique_seo_get_image();
            return $fallback['url'];
        }
        return $img;
    }, 20);

    add_filter('wpseo_robots', function ($robots) {
        $is_private = is_search() || is_404() || is_page(array('onboarding', 'login', 'profile', 'notifications', 'change'))
            || is_page_template('template-onboarding.php') || is_page_template('template-profile.php') || is_page_template('template-notifications.php');
        if ($is_private) {
            return 'noindex, follow';
        }
        return $robots;
    }, 20);
}

/**
 * 5. Inject SEO Meta Tags, Canonical, OpenGraph & Twitter Cards into wp_head
 *    (Automatically yields to Yoast SEO when Yoast is active so zero duplicate tags are emitted)
 */
function magazineafrique_seo_meta_tags() {
    if (defined('WPSEO_VERSION')) {
        return;
    }

    $pwa_seo       = function_exists('magazineafrique_get_pwa_seo_settings') ? magazineafrique_get_pwa_seo_settings() : array();
    $description   = magazineafrique_seo_get_description();
    $canonical_url = magazineafrique_seo_get_canonical_url();
    $image         = magazineafrique_seo_get_image();
    $site_name     = get_bloginfo('name');
    $site_locale   = get_locale();
    $twitter_h     = !empty($pwa_seo['twitter_handle']) ? $pwa_seo['twitter_handle'] : '@magazineafrique';

    // Standard Document Meta
    echo "\n    <!-- ========================================================================== -->\n";
    echo "    <!-- MAGAZINE AFRIQUE SEO ENGINE (Google, Bing, Social & AI Discover) -->\n";
    echo "    <!-- ========================================================================== -->\n";
    echo '    <meta name="description" content="' . $description . '" />' . "\n";
    echo '    <link rel="canonical" href="' . esc_url($canonical_url) . '" />' . "\n";

    // Robots Meta Directives
    $is_private_page = is_search() || is_404() || is_page(array('onboarding', 'login', 'profile', 'notifications', 'change'))
        || is_page_template('template-onboarding.php') || is_page_template('template-profile.php') || is_page_template('template-notifications.php');

    if ($is_private_page) {
        echo '    <meta name="robots" content="noindex, follow" />' . "\n";
    } else {
        echo '    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1" />' . "\n";
    }

    // Editorial Author
    if (is_single()) {
        $author_name = get_the_author();
        echo '    <meta name="author" content="' . esc_attr($author_name) . '" />' . "\n";
    } else {
        echo '    <meta name="author" content="Magazine Afrique Editorial Board" />' . "\n";
    }

    // Open Graph Metadata (Facebook, WhatsApp, LinkedIn, Telegram)
    echo '    <meta property="og:site_name" content="' . esc_attr($site_name) . '" />' . "\n";
    echo '    <meta property="og:locale" content="' . esc_attr($site_locale) . '" />' . "\n";
    echo '    <meta property="og:url" content="' . esc_url($canonical_url) . '" />' . "\n";
    echo '    <meta property="og:title" content="' . esc_attr(wp_get_document_title()) . '" />' . "\n";
    echo '    <meta property="og:description" content="' . $description . '" />' . "\n";
    echo '    <meta property="og:image" content="' . esc_url($image['url']) . '" />' . "\n";
    echo '    <meta property="og:image:width" content="' . esc_attr($image['width']) . '" />' . "\n";
    echo '    <meta property="og:image:height" content="' . esc_attr($image['height']) . '" />' . "\n";
    echo '    <meta property="og:image:alt" content="' . esc_attr($image['alt']) . '" />' . "\n";

    if (is_single()) {
        echo '    <meta property="og:type" content="article" />' . "\n";
        echo '    <meta property="article:published_time" content="' . esc_attr(get_the_date('c')) . '" />' . "\n";
        echo '    <meta property="article:modified_time" content="' . esc_attr(get_the_modified_date('c')) . '" />' . "\n";
        echo '    <meta property="article:author" content="' . esc_attr(get_the_author()) . '" />' . "\n";
        echo '    <meta property="article:publisher" content="' . esc_url(home_url('/')) . '" />' . "\n";

        $categories = get_the_category();
        if (!empty($categories)) {
            echo '    <meta property="article:section" content="' . esc_attr($categories[0]->name) . '" />' . "\n";
        }

        $tags = get_the_tags();
        if ($tags) {
            foreach ($tags as $tg) {
                echo '    <meta property="article:tag" content="' . esc_attr($tg->name) . '" />' . "\n";
            }
        }
    } else {
        echo '    <meta property="og:type" content="website" />' . "\n";
    }

    // Twitter Card Metadata (X)
    echo '    <meta name="twitter:card" content="summary_large_image" />' . "\n";
    echo '    <meta name="twitter:site" content="' . esc_attr($twitter_h) . '" />' . "\n";
    echo '    <meta name="twitter:creator" content="' . esc_attr($twitter_h) . '" />' . "\n";
    echo '    <meta name="twitter:title" content="' . esc_attr(wp_get_document_title()) . '" />' . "\n";
    echo '    <meta name="twitter:description" content="' . $description . '" />' . "\n";
    echo '    <meta name="twitter:image" content="' . esc_url($image['url']) . '" />' . "\n";
    echo '    <meta name="twitter:image:alt" content="' . esc_attr($image['alt']) . '" />' . "\n";
}
add_action('wp_head', 'magazineafrique_seo_meta_tags', 1);

/**
 * 6. Inject Google & AI Compliant JSON-LD Structured Data Schemas
 */
function magazineafrique_seo_json_ld_schemas() {
    $site_url = home_url('/');
    $site_name = get_bloginfo('name');
    $logo_url = get_template_directory_uri() . '/assets/images/logo.png';

    // 1. Core Organization Schema
    $org_schema = array(
        '@context'             => 'https://schema.org',
        '@type'                => 'NewsMediaOrganization',
        '@id'                  => $site_url . '#organization',
        'name'                 => $site_name,
        'alternateName'        => array('MGA', 'Magazine Afrique'),
        'url'                  => $site_url,
        'logo'                 => array(
            '@type'  => 'ImageObject',
            'url'    => $logo_url,
            'width'  => 729,
            'height' => 200
        ),
        'sameAs'               => array(
            'https://twitter.com/magazineafrique',
            'https://youtube.com/@magazineafrique',
            'https://www.linkedin.com/company/magazineafrique'
        ),
        'description'          => 'Independent pan-African journal of strategic analysis, macroeconomic intelligence, geopolitics, trade, and culture.',
        'foundingDate'         => '2024',
        'publishingPrinciples' => $site_url . 'about/',
        'masthead'             => $site_url . 'about/',
        'correctionsPolicy'    => $site_url . 'terms/',
        'diversityPolicy'      => $site_url . 'about/',
        'ethicsPolicy'         => $site_url . 'about/',
        'address'              => array(
            '@type'           => 'PostalAddress',
            'addressLocality' => 'Lagos',
            'addressCountry'  => 'NG'
        ),
        'location'             => array(
            array('@type' => 'Place', 'name' => 'Dakar Bureau'),
            array('@type' => 'Place', 'name' => 'Lagos Bureau'),
            array('@type' => 'Place', 'name' => 'Nairobi Bureau'),
            array('@type' => 'Place', 'name' => 'Johannesburg Bureau'),
            array('@type' => 'Place', 'name' => 'Cairo Bureau'),
            array('@type' => 'Place', 'name' => 'London Bureau')
        )
    );

    $schemas = array($org_schema);

    // 2. WebSite Schema with Sitelinks SearchBox (Front Page)
    if (is_front_page()) {
        $website_schema = array(
            '@context'        => 'https://schema.org',
            '@type'           => 'WebSite',
            '@id'             => $site_url . '#website',
            'url'             => $site_url,
            'name'            => $site_name,
            'alternateName'   => 'MGA',
            'description'     => magazineafrique_seo_get_description(),
            'publisher'       => array('@id' => $site_url . '#organization'),
            'inLanguage'      => get_locale(),
            'potentialAction' => array(
                '@type'       => 'SearchAction',
                'target'      => array(
                    '@type'       => 'EntryPoint',
                    'urlTemplate' => $site_url . '?s={search_term_string}'
                ),
                'query-input' => 'required name=search_term_string'
            )
        );
        $schemas[] = $website_schema;

        // 2b. Progressive Web App (MGA) Application Schema (Dynamic from PWA & SEO Desk)
        $pwa_cfg = function_exists('magazineafrique_get_pwa_seo_settings') ? magazineafrique_get_pwa_seo_settings() : array();
        $schemas[] = array(
            '@context'            => 'https://schema.org',
            '@type'               => 'WebApplication',
            '@id'                 => $site_url . '#app',
            'name'                => !empty($pwa_cfg['app_name']) ? $pwa_cfg['app_name'] : 'MGA',
            'alternateName'       => 'Magazine Afrique App',
            'description'         => !empty($pwa_cfg['app_description']) ? $pwa_cfg['app_description'] : 'Breaking News',
            'url'                 => $site_url,
            'applicationCategory' => 'NewsApplication',
            'operatingSystem'     => 'iOS, Android, Web',
            'browserRequirements' => 'Requires JavaScript and Service Worker support',
            'offers'              => array(
                '@type'         => 'Offer',
                'price'         => '0',
                'priceCurrency' => 'USD'
            ),
            'publisher'           => array('@id' => $site_url . '#organization')
        );
    }

    // 3. Single Article Schema (Google News & Discover Rich Results)
    if (is_single()) {
        $post = get_post();
        $author_id = $post->post_author;
        $author_name = get_the_author_meta('display_name', $author_id) ?: 'Correspondent Desk';
        $post_url = get_permalink($post->ID);
        $image_info = magazineafrique_seo_get_image();
        $categories = wp_get_post_categories($post->ID, array('fields' => 'names'));
        $tags = wp_get_post_tags($post->ID, array('fields' => 'names'));
        $clean_content = wp_strip_all_tags(strip_shortcodes($post->post_content));
        $word_count = str_word_count($clean_content);
        $is_premium = function_exists('magazineafrique_is_premium_post') && magazineafrique_is_premium_post($post->ID);

        $article_schema = array(
            '@context'         => 'https://schema.org',
            '@type'            => 'AnalysisNewsArticle',
            '@id'              => $post_url . '#article',
            'isPartOf'         => array('@id' => $site_url . '#website'),
            'headline'         => wp_strip_all_tags($post->post_title),
            'description'      => magazineafrique_seo_get_description(),
            'url'              => $post_url,
            'mainEntityOfPage' => array(
                '@type' => 'WebPage',
                '@id'   => $post_url
            ),
            'datePublished'    => get_the_date('c', $post->ID),
            'dateModified'     => get_the_modified_date('c', $post->ID),
            'image'            => array(
                '@type'  => 'ImageObject',
                'url'    => $image_info['url'],
                'width'  => $image_info['width'],
                'height' => $image_info['height']
            ),
            'author'           => array(
                '@type'       => 'Person',
                'name'        => $author_name,
                'url'         => get_author_posts_url($author_id),
                'affiliation' => array('@id' => $site_url . '#organization')
            ),
            'publisher'        => array('@id' => $site_url . '#organization'),
            'articleSection'   => !empty($categories) ? $categories[0] : 'Intelligence Wire',
            'keywords'         => implode(', ', array_merge($categories, $tags)),
            'wordCount'        => $word_count,
            'inLanguage'       => get_locale(),
            'isAccessibleForFree' => !$is_premium,
            'speakable'        => array(
                '@type'       => 'SpeakableSpecification',
                'cssSelector' => array('.single-hero-title', '.single-article-deck', '.article-lead-paragraph')
            )
        );

        if ($is_premium) {
            $article_schema['hasPart'] = array(
                '@type' => 'WebPageElement',
                'isAccessibleForFree' => false,
                'cssSelector' => '.paywall-wrapper'
            );
        }

        $schemas[] = $article_schema;

        // Navigational Breadcrumb Schema for Articles
        $breadcrumb_items = array(
            array(
                '@type'    => 'ListItem',
                'position' => 1,
                'name'     => 'Home',
                'item'     => $site_url
            )
        );

        $pos = 2;
        $cats = get_the_category($post->ID);
        if (!empty($cats)) {
            $breadcrumb_items[] = array(
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => $cats[0]->name,
                'item'     => get_category_link($cats[0]->term_id)
            );
        }

        $breadcrumb_items[] = array(
            '@type'    => 'ListItem',
            'position' => $pos,
            'name'     => wp_strip_all_tags($post->post_title),
            'item'     => $post_url
        );

        $schemas[] = array(
            '@context'        => 'https://schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => $breadcrumb_items
        );
    }

    // 4. Archive & Category CollectionPage Schema
    if (is_category() || is_tag()) {
        $term = get_queried_object();
        if ($term) {
            $schemas[] = array(
                '@context'    => 'https://schema.org',
                '@type'       => 'CollectionPage',
                '@id'         => get_term_link($term) . '#collection',
                'name'        => $term->name,
                'description' => magazineafrique_seo_get_description(),
                'url'         => get_term_link($term),
                'publisher'   => array('@id' => $site_url . '#organization')
            );

            $schemas[] = array(
                '@context'        => 'https://schema.org',
                '@type'           => 'BreadcrumbList',
                'itemListElement' => array(
                    array(
                        '@type'    => 'ListItem',
                        'position' => 1,
                        'name'     => 'Home',
                        'item'     => $site_url
                    ),
                    array(
                        '@type'    => 'ListItem',
                        'position' => 2,
                        'name'     => $term->name,
                        'item'     => get_term_link($term)
                    )
                )
            );
        }
    }

    // 5. Author ProfilePage Schema
    if (is_author()) {
        $author = get_queried_object();
        if ($author) {
            $author_url = get_author_posts_url($author->ID);
            $schemas[] = array(
                '@context'    => 'https://schema.org',
                '@type'       => 'ProfilePage',
                '@id'         => $author_url . '#profile',
                'name'        => $author->display_name . ' Correspondent Archive',
                'description' => magazineafrique_seo_get_description(),
                'url'         => $author_url,
                'publisher'   => array('@id' => $site_url . '#organization'),
                'mainEntity'  => array(
                    '@type'       => 'Person',
                    'name'        => $author->display_name,
                    'description' => get_the_author_meta('description', $author->ID) ?: 'Editorial Correspondent for Magazine Afrique',
                    'url'         => $author_url,
                    'affiliation' => array('@id' => $site_url . '#organization')
                )
            );

            $schemas[] = array(
                '@context'        => 'https://schema.org',
                '@type'           => 'BreadcrumbList',
                'itemListElement' => array(
                    array(
                        '@type'    => 'ListItem',
                        'position' => 1,
                        'name'     => 'Home',
                        'item'     => $site_url
                    ),
                    array(
                        '@type'    => 'ListItem',
                        'position' => 2,
                        'name'     => 'Correspondents',
                        'item'     => $site_url
                    ),
                    array(
                        '@type'    => 'ListItem',
                        'position' => 3,
                        'name'     => $author->display_name,
                        'item'     => $author_url
                    )
                )
            );
        }
    }

    // 6. Static Pages Schema (AboutPage, ContactPage, WebPage)
    if (is_page() && !is_front_page()) {
        $post = get_post();
        if ($post) {
            $page_url = get_permalink($post->ID);
            $page_type = 'WebPage';
            if (is_page('about') || is_page_template('template-about.php')) {
                $page_type = 'AboutPage';
            } elseif (is_page('contact') || is_page_template('template-contact.php')) {
                $page_type = 'ContactPage';
            }

            $schemas[] = array(
                '@context'    => 'https://schema.org',
                '@type'       => $page_type,
                '@id'         => $page_url . '#webpage',
                'name'        => wp_strip_all_tags($post->post_title),
                'description' => magazineafrique_seo_get_description(),
                'url'         => $page_url,
                'publisher'   => array('@id' => $site_url . '#organization')
            );

            $schemas[] = array(
                '@context'        => 'https://schema.org',
                '@type'           => 'BreadcrumbList',
                'itemListElement' => array(
                    array(
                        '@type'    => 'ListItem',
                        'position' => 1,
                        'name'     => 'Home',
                        'item'     => $site_url
                    ),
                    array(
                        '@type'    => 'ListItem',
                        'position' => 2,
                        'name'     => wp_strip_all_tags($post->post_title),
                        'item'     => $page_url
                    )
                )
            );
        }
    }

    // Output All Structured Data in Single Clean JSON-LD Block
    echo "    <!-- Structured Data JSON-LD Schemas -->\n";
    foreach ($schemas as $schema) {
        echo '    <script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "</script>\n";
    }
}
add_action('wp_head', 'magazineafrique_seo_json_ld_schemas', 2);

/**
 * ==========================================================================
 * 7. ROBUST XML SITEMAP & GOOGLE NEWS SITEMAP ENGINE
 * Works seamlessly with Yoast SEO Sitemaps + WordPress Core Sitemaps:
 * - Serves dedicated Google News Sitemap at /news-sitemap.xml (last 48h + fallback)
 * - Registers /news-sitemap.xml inside Yoast sitemap_index.xml & robots.txt
 * - Excludes private/noindex utility pages & duplicate feed-N pages from page-sitemap.xml
 * - Excludes internal non-editorial categories (uncategorized, featured, sponsored)
 * - Strips dead legacy jnews jeg-empty.png URLs & enriches homepage/article images
 * - Updates homepage lastmod dynamically to newest published article timestamp
 * ==========================================================================
 */

/**
 * 7.1 Serve Google News Sitemap at /news-sitemap.xml
 */
if (!function_exists('magazineafrique_serve_google_news_sitemap')) {
    function magazineafrique_serve_google_news_sitemap() {
        $req_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
        $path = trim((string) wp_parse_url($req_uri, PHP_URL_PATH), '/');

        if ($path !== 'news-sitemap.xml') {
            return;
        }

        // Google News prefers articles published within the last 48 hours
        $news_posts = get_posts(array(
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'posts_per_page' => 100,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'date_query'     => array(
                array(
                    'after'     => '48 hours ago',
                    'inclusive' => true,
                ),
            ),
        ));

        // Ensure sitemap is never empty in Search Console by falling back to latest 30 breaking dispatches
        if (count($news_posts) < 5) {
            $news_posts = get_posts(array(
                'post_type'      => 'post',
                'post_status'    => 'publish',
                'posts_per_page' => 30,
                'orderby'        => 'date',
                'order'          => 'DESC',
            ));
        }

        $pub_name = get_bloginfo('name') ?: 'Magazine Afrique';
        $pub_lang = substr(get_locale(), 0, 2) ?: 'en';

        status_header(200);
        header('Content-Type: application/xml; charset=utf-8');
        header('X-Robots-Tag: noindex, follow', true);
        header('Cache-Control: public, max-age=600');

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . "\n";
        echo '        xmlns:news="http://www.google.com/schemas/sitemap-news/0.9"' . "\n";
        echo '        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

        foreach ($news_posts as $np) {
            $loc = get_permalink($np->ID);
            $pub_date = get_post_time('c', true, $np->ID);
            $title = html_entity_decode(wp_strip_all_tags($np->post_title), ENT_QUOTES, 'UTF-8');

            // Build clean keywords list from categories + tags (excluding internal terms)
            $kw_items = array();
            $cats = get_the_category($np->ID);
            if (!empty($cats)) {
                foreach ($cats as $c) {
                    if (!in_array(strtolower($c->slug), array('uncategorized', 'featured', 'sponsored'), true)) {
                        $kw_items[] = $c->name;
                    }
                }
            }
            $tags = get_the_tags($np->ID);
            if (!empty($tags)) {
                foreach ($tags as $t) {
                    $kw_items[] = $t->name;
                }
            }
            $kw_items = array_slice(array_unique($kw_items), 0, 10);

            $thumb_url = has_post_thumbnail($np->ID) ? get_the_post_thumbnail_url($np->ID, 'magazine-hero') : '';

            echo "  <url>\n";
            echo '    <loc>' . esc_url($loc) . "</loc>\n";
            echo "    <news:news>\n";
            echo "      <news:publication>\n";
            echo '        <news:name>' . esc_xml($pub_name) . "</news:name>\n";
            echo '        <news:language>' . esc_xml($pub_lang) . "</news:language>\n";
            echo "      </news:publication>\n";
            echo '      <news:publication_date>' . esc_xml($pub_date) . "</news:publication_date>\n";
            echo '      <news:title>' . esc_xml($title) . "</news:title>\n";
            if (!empty($kw_items)) {
                echo '      <news:keywords>' . esc_xml(implode(', ', $kw_items)) . "</news:keywords>\n";
            }
            echo "    </news:news>\n";
            if (!empty($thumb_url)) {
                echo "    <image:image>\n";
                echo '      <image:loc>' . esc_url($thumb_url) . "</image:loc>\n";
                echo '      <image:title>' . esc_xml($title) . "</image:title>\n";
                echo "    </image:image>\n";
            }
            echo "  </url>\n";
        }

        echo "</urlset>\n";
        exit;
    }
    add_action('init', 'magazineafrique_serve_google_news_sitemap', 1);
}

/**
 * 7.2 Register /news-sitemap.xml inside Yoast SEO sitemap_index.xml
 */
add_filter('wpseo_sitemap_index', function ($sitemap_custom_items) {
    $last_mod = get_lastpostmodified('gmt', 'post');
    $lastmod_iso = $last_mod ? mysql2date('c', $last_mod, false) : gmdate('c');
    $news_url = home_url('/news-sitemap.xml');

    $sitemap_custom_items .= "\t<sitemap>\n";
    $sitemap_custom_items .= "\t\t<loc>" . esc_url($news_url) . "</loc>\n";
    $sitemap_custom_items .= "\t\t<lastmod>" . esc_xml($lastmod_iso) . "</lastmod>\n";
    $sitemap_custom_items .= "\t</sitemap>\n";

    return $sitemap_custom_items;
});

/**
 * 7.3 Helper: Collect Private/Utility & Duplicate Page IDs to Exclude from Sitemaps
 */
function magazineafrique_get_sitemap_excluded_page_ids() {
    static $cached_ids = null;
    if ($cached_ids !== null) {
        return $cached_ids;
    }

    global $wpdb;
    $excluded_slugs = array('onboarding', 'login', 'profile', 'notifications', 'change');
    $ids = array();

    foreach ($excluded_slugs as $slug) {
        $p = get_page_by_path($slug);
        if ($p && !empty($p->ID)) {
            $ids[] = (int) $p->ID;
        }
    }

    // Also exclude any duplicate feed-2, feed-3... pages
    $dup_feed_ids = $wpdb->get_col(
        "SELECT ID FROM {$wpdb->posts}
         WHERE post_type = 'page'
           AND post_name REGEXP '^feed-[0-9]+$'"
    );
    if (!empty($dup_feed_ids)) {
        foreach ($dup_feed_ids as $fid) {
            $ids[] = (int) $fid;
        }
    }

    $cached_ids = array_values(array_unique($ids));
    return $cached_ids;
}

/**
 * 7.4 Exclude Private/Utility/Duplicate Pages from Yoast & Core Sitemaps
 */
add_filter('wpseo_exclude_from_sitemap_by_post_ids', function ($excluded_ids) {
    if (!is_array($excluded_ids)) {
        $excluded_ids = array();
    }
    return array_values(array_unique(array_merge($excluded_ids, magazineafrique_get_sitemap_excluded_page_ids())));
});

add_filter('wp_sitemaps_posts_query_args', function ($args, $post_type) {
    if ($post_type === 'page') {
        $ex = magazineafrique_get_sitemap_excluded_page_ids();
        if (!empty($ex)) {
            $args['post__not_in'] = array_unique(array_merge((array) ($args['post__not_in'] ?? array()), $ex));
        }
    }
    return $args;
}, 10, 2);

/**
 * 7.5 Exclude Internal Non-Editorial Categories (uncategorized, featured, sponsored) from Sitemaps
 */
function magazineafrique_get_sitemap_excluded_term_ids() {
    $slugs = array('uncategorized', 'featured', 'sponsored');
    $term_ids = array(1);
    foreach ($slugs as $slug) {
        $cat = get_category_by_slug($slug);
        if ($cat && !is_wp_error($cat)) {
            $term_ids[] = (int) $cat->term_id;
        }
    }
    return array_values(array_unique($term_ids));
}

add_filter('wpseo_exclude_from_sitemap_by_term_ids', function ($excluded_ids) {
    if (!is_array($excluded_ids)) {
        $excluded_ids = array();
    }
    return array_values(array_unique(array_merge($excluded_ids, magazineafrique_get_sitemap_excluded_term_ids())));
});

add_filter('wp_sitemaps_taxonomies_query_args', function ($args, $taxonomy) {
    if ($taxonomy === 'category') {
        $args['exclude'] = array_unique(array_merge((array) ($args['exclude'] ?? array()), magazineafrique_get_sitemap_excluded_term_ids()));
    }
    return $args;
}, 10, 2);

/**
 * 7.6 Strip Dead Legacy jnews Placeholder Images & Enrich Homepage/Post Image Sitemaps
 */
add_filter('wpseo_sitemap_urlimages', function ($images, $post_id) {
    $clean = array();
    $seen = array();

    if (is_array($images)) {
        foreach ($images as $img) {
            $src = isset($img['src']) ? (string) $img['src'] : '';
            if (empty($src)) {
                continue;
            }
            // Purge broken legacy jnews placeholder URLs
            if (stripos($src, '/themes/jnews/') !== false || stripos($src, 'jeg-empty.png') !== false) {
                continue;
            }
            if (isset($seen[$src])) {
                continue;
            }
            $seen[$src] = true;
            $clean[] = $img;
        }
    }

    // For homepage, attach real featured images from the latest 6 lead dispatches
    $front_page_id = (int) get_option('page_on_front');
    if ($front_page_id && (int) $post_id === $front_page_id) {
        $latest = get_posts(array(
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'posts_per_page' => 6,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ));
        foreach ($latest as $lp) {
            if (has_post_thumbnail($lp->ID)) {
                $thumb = get_the_post_thumbnail_url($lp->ID, 'magazine-hero');
                if ($thumb && !isset($seen[$thumb])) {
                    $seen[$thumb] = true;
                    $clean[] = array(
                        'src'   => $thumb,
                        'title' => wp_strip_all_tags($lp->post_title),
                        'alt'   => wp_strip_all_tags($lp->post_title),
                    );
                }
            }
        }
    } elseif ($post_id && has_post_thumbnail($post_id)) {
        // Guarantee high-res featured image is present on every article URL for Google Discover
        $thumb = get_the_post_thumbnail_url($post_id, 'magazine-hero');
        if ($thumb && !isset($seen[$thumb])) {
            $title = wp_strip_all_tags(get_the_title($post_id));
            array_unshift($clean, array(
                'src'   => $thumb,
                'title' => $title,
                'alt'   => $title,
            ));
        }
    }

    return $clean;
}, 20, 2);

/**
 * 7.7 Keep Homepage <lastmod> Fresh in Yoast Sitemap (Reflects Latest Breaking Article)
 */
add_filter('wpseo_sitemap_entry', function ($url, $type, $object) {
    if ($type === 'post' && isset($object->ID)) {
        $front_page_id = (int) get_option('page_on_front');
        if ($front_page_id && (int) $object->ID === $front_page_id) {
            $latest_mod = get_lastpostmodified('gmt', 'post');
            if ($latest_mod) {
                $url['mod'] = $latest_mod;
            }
        }
    }
    return $url;
}, 10, 3);

/**
 * 7.8 Enhance robots.txt with Google News Sitemap & Clean Crawl Directives
 */
add_filter('robots_txt', function ($output, $public) {
    if (!$public) {
        return $output;
    }

    $news_sitemap = home_url('/news-sitemap.xml');
    $lines = "\n# Magazine Afrique (MGA) — Crawl Budget & Google News Directives\n";
    $lines .= "User-agent: *\n";
    $lines .= "Disallow: /?s=\n";
    $lines .= "Disallow: /search/\n";
    $lines .= "Disallow: /onboarding/\n";
    $lines .= "Disallow: /login/\n";
    $lines .= "Disallow: /profile/\n";
    $lines .= "Disallow: /notifications/\n";
    $lines .= "Disallow: /change/\n";
    $lines .= "Allow: /wp-admin/admin-ajax.php\n";

    if (stripos($output, $news_sitemap) === false) {
        $lines .= "\nSitemap: " . esc_url($news_sitemap) . "\n";
    }

    return $output . $lines;
}, 999999, 2);

/**
 * ==========================================================================
 * 8. AUTOMATED SITEMAP INDEXING & PING SCHEDULER (WP-CRON + INDEXNOW + WEBSUB)
 * - Configurable recurring ping schedule (15m / 30m / hourly / 6h / 12h / daily)
 * - Automatic rate-limited ping on every new published dispatch (5m cooldown)
 * - Native IndexNow key generation + virtual /{key}.txt verification endpoint
 * - Google WebSub (PubSubHubbub) real-time discovery pings for RSS & News
 * - Rolling ping log + next scheduled ping timestamp for Gazette Desk UI
 * ==========================================================================
 */

/**
 * 8.1 Register Custom Cron Schedules for Sitemap Indexing Pings
 */
add_filter('cron_schedules', function ($schedules) {
    if (!isset($schedules['magafrique_15min'])) {
        $schedules['magafrique_15min'] = array(
            'interval' => 15 * MINUTE_IN_SECONDS,
            'display'  => esc_html__('Every 15 Minutes', 'magazineafrique'),
        );
    }
    if (!isset($schedules['magafrique_30min'])) {
        $schedules['magafrique_30min'] = array(
            'interval' => 30 * MINUTE_IN_SECONDS,
            'display'  => esc_html__('Every 30 Minutes', 'magazineafrique'),
        );
    }
    if (!isset($schedules['magafrique_6hours'])) {
        $schedules['magafrique_6hours'] = array(
            'interval' => 6 * HOUR_IN_SECONDS,
            'display'  => esc_html__('Every 6 Hours', 'magazineafrique'),
        );
    }
    return $schedules;
});

/**
 * 8.2 Get or Generate Persistent IndexNow Key & Serve /{key}.txt Virtually
 */
if (!function_exists('magazineafrique_get_indexnow_key')) {
    function magazineafrique_get_indexnow_key() {
        $key = get_option('magazineafrique_indexnow_key', '');
        if (empty($key) || !preg_match('/^[a-f0-9]{32}$/', $key)) {
            $key = md5(home_url('/') . wp_salt('auth') . 'mga_indexnow');
            update_option('magazineafrique_indexnow_key', $key, false);
        }
        return $key;
    }
}

add_action('init', function () {
    $req_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
    $path = trim((string) wp_parse_url($req_uri, PHP_URL_PATH), '/');
    if (empty($path) || substr($path, -4) !== '.txt') {
        return;
    }
    $key = magazineafrique_get_indexnow_key();
    if ($path === $key . '.txt') {
        status_header(200);
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: public, max-age=86400');
        echo $key;
        exit;
    }
}, 1);

/**
 * 8.3 Advertise Google WebSub Hub in RSS2 & HTML Head for Instant News Crawling
 */
add_action('rss2_head', function () {
    echo "\t<atom:link rel=\"hub\" href=\"https://pubsubhubbub.appspot.com/\" />\n";
    echo "\t<atom:link rel=\"hub\" href=\"https://pubsubhubbub.superfeedr.com/\" />\n";
});

add_action('wp_head', function () {
    echo '    <link rel="hub" href="https://pubsubhubbub.appspot.com/" />' . "\n";
}, 3);

/**
 * 8.4 Execute Sitemap & Search Engine Indexing Ping (Non-Blocking Safe Timeouts)
 */
if (!function_exists('magazineafrique_run_sitemap_indexing_ping')) {
    function magazineafrique_run_sitemap_indexing_ping($trigger = 'scheduled', $extra_urls = array()) {
        $site_url      = home_url('/');
        $host          = wp_parse_url($site_url, PHP_URL_HOST);
        $sitemap_index = home_url('/sitemap_index.xml');
        $news_sitemap  = home_url('/news-sitemap.xml');
        $feed_url      = get_feed_link('rss2');
        $indexnow_key  = magazineafrique_get_indexnow_key();

        // Collect latest 5 published dispatch URLs for IndexNow batch submission
        $url_list = array_merge(
            array($site_url, $sitemap_index, $news_sitemap),
            is_array($extra_urls) ? $extra_urls : array()
        );
        $recent = get_posts(array(
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'posts_per_page' => 5,
            'orderby'        => 'modified',
            'order'          => 'DESC',
            'fields'         => 'ids',
        ));
        foreach ($recent as $pid) {
            $url_list[] = get_permalink($pid);
        }
        $url_list = array_values(array_unique(array_filter($url_list)));

        $results = array();

        // 1. IndexNow Batch Submission (Bing, Yandex, DuckDuckGo, Seznam, Naver, Copilot)
        $indexnow_payload = wp_json_encode(array(
            'host'        => $host,
            'key'         => $indexnow_key,
            'keyLocation' => home_url('/' . $indexnow_key . '.txt'),
            'urlList'     => array_slice($url_list, 0, 20),
        ));

        $in_res = wp_remote_post('https://api.indexnow.org/indexnow', array(
            'timeout' => 6,
            'headers' => array('Content-Type' => 'application/json; charset=utf-8'),
            'body'    => $indexnow_payload,
        ));
        $results['indexnow'] = is_wp_error($in_res)
            ? 'ERR: ' . $in_res->get_error_message()
            : 'HTTP ' . (int) wp_remote_retrieve_response_code($in_res);

        // 2. Google WebSub / PubSubHubbub Real-Time Ping (Google News & Discover)
        $ws_res = wp_remote_post('https://pubsubhubbub.appspot.com/', array(
            'timeout' => 6,
            'body'    => array(
                'hub.mode' => 'publish',
                'hub.url'  => $feed_url,
            ),
        ));
        $results['websub_google'] = is_wp_error($ws_res)
            ? 'ERR: ' . $ws_res->get_error_message()
            : 'HTTP ' . (int) wp_remote_retrieve_response_code($ws_res);

        // 3. Superfeedr WebSub Hub Ping
        $sf_res = wp_remote_post('https://pubsubhubbub.superfeedr.com/', array(
            'timeout' => 5,
            'body'    => array(
                'hub.mode' => 'publish',
                'hub.url'  => $feed_url,
            ),
        ));
        $results['websub_superfeedr'] = is_wp_error($sf_res)
            ? 'ERR: ' . $sf_res->get_error_message()
            : 'HTTP ' . (int) wp_remote_retrieve_response_code($sf_res);

        // 4. Warm /news-sitemap.xml so edge cache is fresh for crawlers
        $nm_res = wp_remote_get($news_sitemap, array('timeout' => 5, 'sslverify' => false));
        $results['news_sitemap'] = is_wp_error($nm_res)
            ? 'ERR'
            : 'HTTP ' . (int) wp_remote_retrieve_response_code($nm_res);

        $now_ts = current_time('timestamp');
        $entry  = array(
            'time'      => $now_ts,
            'time_iso'  => gmdate('c'),
            'trigger'   => sanitize_key($trigger),
            'url_count' => count($url_list),
            'results'   => $results,
        );

        update_option('magazineafrique_sitemap_last_ping', $entry, false);

        $log = get_option('magazineafrique_sitemap_ping_log', array());
        if (!is_array($log)) {
            $log = array();
        }
        array_unshift($log, $entry);
        update_option('magazineafrique_sitemap_ping_log', array_slice($log, 0, 10), false);

        return $entry;
    }
}
add_action('magazineafrique_sitemap_ping_cron', function () {
    magazineafrique_run_sitemap_indexing_ping('scheduled');
});

/**
 * 8.5 Ensure Recurring Sitemap Ping Cron Event is Scheduled
 */
if (!function_exists('magazineafrique_sync_sitemap_ping_schedule')) {
    function magazineafrique_sync_sitemap_ping_schedule($force_reschedule = false) {
        $allowed  = array('magafrique_15min', 'magafrique_30min', 'hourly', 'magafrique_6hours', 'twicedaily', 'daily');
        $interval = get_option('magazineafrique_sitemap_ping_interval', 'hourly');
        if (!in_array($interval, $allowed, true)) {
            $interval = 'hourly';
        }

        $next = wp_next_scheduled('magazineafrique_sitemap_ping_cron');
        if ($force_reschedule && $next) {
            wp_clear_scheduled_hook('magazineafrique_sitemap_ping_cron');
            $next = false;
        }
        if (!$next) {
            wp_schedule_event(time() + 120, $interval, 'magazineafrique_sitemap_ping_cron');
        }
    }
}
add_action('init', function () {
    magazineafrique_sync_sitemap_ping_schedule(false);
}, 20);

/**
 * 8.6 Instant Rate-Limited Ping When a New Dispatch is Published (5-Min Cooldown)
 */
add_action('transition_post_status', function ($new_status, $old_status, $post) {
    if ($new_status !== 'publish' || !$post || $post->post_type !== 'post') {
        return;
    }
    if (get_transient('magafrique_sitemap_ping_cooldown')) {
        return;
    }
    set_transient('magafrique_sitemap_ping_cooldown', 1, 5 * MINUTE_IN_SECONDS);
    $permalink = get_permalink($post->ID);
    wp_schedule_single_event(time() + 10, 'magazineafrique_sitemap_ping_single', array($permalink));
}, 20, 3);

add_action('magazineafrique_sitemap_ping_single', function ($permalink = '') {
    $extra = !empty($permalink) ? array($permalink) : array();
    magazineafrique_run_sitemap_indexing_ping('publish', $extra);
});
