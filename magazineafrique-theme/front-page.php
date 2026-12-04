<?php
/**
 * Magazine Afrique — Front Page Template
 * Reuters & Essence Inspired Editorial Broadsheet
 * Distinct Layout UI for Each Section, Brand-Tinted Series Band, Playbook How-To Desk, & YouTube Broadcasts
 *
 * @package MagazineAfrique
 */

get_header(); ?>

<main id="primary" class="site-main container-editorial broadsheet-main">

    <!-- ==========================================================================
         0. ABOVE-THE-FOLD VIEWPORT HERO SECTION (News & Geopolitics)
         Strictly 100% visible on load with zero scrolling required!
         ========================================================================== -->
    <section class="viewport-hero-section" aria-label="Lead Investigation &amp; Continental Telegraph">
        <div class="viewport-hero-grid">
            
            <?php
            $displayed_post_ids = array();

            // Single unified Hero Query: Post #1 = Lead Story, Posts #2–4 = Continental Telegraph, Posts #5–6 = Front Desk Dispatches
            $hero_query = new WP_Query(array(
                'posts_per_page'      => 6,
                'ignore_sticky_posts' => 1,
                'post_status'         => 'publish'
            ));
            $hero_posts        = !empty($hero_query->posts) ? $hero_query->posts : array();
            $lead_post         = !empty($hero_posts[0]) ? $hero_posts[0] : null;
            $telegraph_posts   = array_slice($hero_posts, 1, 3);
            $front_desk_briefs = array_slice($hero_posts, 4, 2);

            if ($lead_post) :
                global $post;
                $post = $lead_post;
                setup_postdata($post);
                $displayed_post_ids[] = get_the_ID();
                $cats = get_the_category();
                $lead_cat_name = (!empty($cats) && strtolower($cats[0]->slug) !== 'uncategorized') ? $cats[0]->name : 'GEOPOLITICS';
            ?>
            <!-- Main Lead Story (Left Column: Dominant Editorial Investigation + Front Desk Dispatches) -->
            <article class="hero-lead-card">
                <div class="hero-lead-header">
                    <div class="hero-kicker-cluster">
                        <span class="hero-kicker-lead-badge">★ LEAD INVESTIGATION</span>
                        <span class="hero-kicker-cat"><?php echo esc_html(strtoupper($lead_cat_name)); ?></span>
                        <span class="hero-kicker-sep">·</span>
                        <span class="hero-kicker-time"><?php echo esc_html(magazineafrique_reading_time()); ?></span>
                    </div>
                </div>

                <h1 class="hero-lead-headline vintage-newspaper-headline">
                    <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                </h1>

                <?php
                $lead_deck = get_the_excerpt();
                if (empty($lead_deck) || trim($lead_deck) === '') {
                    $lead_deck = wp_trim_words(strip_shortcodes(get_the_content()), 20, '...');
                }
                ?>
                <p class="hero-lead-deck">
                    <?php echo esc_html(wp_trim_words($lead_deck, 22)); ?>
                </p>

                <?php if (has_post_thumbnail()) : ?>
                    <figure class="hero-lead-figure">
                        <a href="<?php the_permalink(); ?>" class="hero-lead-img-wrap">
                            <?php
                            the_post_thumbnail('magazine-hero', array(
                                'class'         => 'hero-lead-img skip-lazy',
                                'loading'       => 'eager',
                                'decoding'      => 'async',
                                'fetchpriority' => 'high',
                                'data-no-lazy'  => '1',
                                'sizes'         => '(max-width: 768px) 92vw, (max-width: 1200px) 58vw, 760px',
                            ));
                            ?>
                        </a>
                    </figure>
                <?php endif; ?>

                <div class="hero-lead-footer">
                    <span class="hero-lead-byline">
                        By <?php the_author(); ?> · <?php echo esc_html(get_the_date('M j, Y')); ?>
                    </span>
                    <a href="<?php the_permalink(); ?>" class="hero-lead-cta">
                        Read Story →
                    </a>
                </div>

                <?php if (!empty($front_desk_briefs)) : ?>
                <!-- 2-Column Front Desk Companion Dispatches (Aligns Left Hero Flush with Right Macro Radar) -->
                <div class="hero-lead-briefs" aria-label="Front Desk Dispatches">
                    <div class="hero-briefs-header">
                        <span class="hero-briefs-kicker">FRONT DESK DISPATCHES</span>
                        <span class="hero-briefs-rule" aria-hidden="true"></span>
                        <span class="hero-briefs-tag">BRIEFING</span>
                    </div>
                    <div class="hero-briefs-grid">
                        <?php
                        foreach ($front_desk_briefs as $brief_post) :
                            $post = $brief_post;
                            setup_postdata($post);
                            $displayed_post_ids[] = get_the_ID();
                            $b_cats = get_the_category();
                            $b_cat_name = (!empty($b_cats) && strtolower($b_cats[0]->slug) !== 'uncategorized') ? $b_cats[0]->name : 'DISPATCH';
                        ?>
                        <div class="hero-brief-item">
                            <div class="hero-brief-meta">
                                <span class="kicker-tag"><?php echo esc_html(strtoupper($b_cat_name)); ?></span>
                                <span class="kicker-dot">·</span>
                                <span class="kicker-time"><?php echo esc_html(magazineafrique_reading_time()); ?></span>
                            </div>
                            <h3 class="hero-brief-title vintage-newspaper-headline">
                                <a href="<?php the_permalink(); ?>">
                                    <span class="telegraph-arrow">›</span> <?php the_title(); ?>
                                </a>
                            </h3>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </article>
            <?php
                wp_reset_postdata();
            endif;
            ?>

            <!-- The Continental Telegraph (Right Column: 3 Aligned Companion Stories) -->
            <aside class="hero-telegraph-col">
                <div class="telegraph-header-bar">
                    <div class="telegraph-title-wrap">
                        <span class="pulse-amber-dot">●</span>
                        <h2 class="telegraph-main-title">THE CONTINENTAL TELEGRAPH</h2>
                    </div>
                    <span class="telegraph-badge">LIVE WIRE</span>
                </div>

                <div class="telegraph-stories-stack">
                    <?php
                    $tel_idx = 0;
                    if (!empty($telegraph_posts)) :
                        global $post;
                        foreach ($telegraph_posts as $tel_post) :
                            $post = $tel_post;
                            setup_postdata($post);
                            $displayed_post_ids[] = get_the_ID();
                            $tel_idx++;
                            $t_cats = get_the_category();
                            $t_cat_name = (!empty($t_cats) && strtolower($t_cats[0]->slug) !== 'uncategorized') ? $t_cats[0]->name : 'INTELLIGENCE';
                    ?>
                        <?php if ($tel_idx === 1) : ?>
                            <article class="telegraph-featured-item">
                                <?php if (has_post_thumbnail()) : ?>
                                    <a href="<?php the_permalink(); ?>" class="telegraph-thumb-link">
                                        <?php
                                        the_post_thumbnail('magazine-card', array(
                                            'class'    => 'telegraph-thumb-img',
                                            'loading'  => 'lazy',
                                            'decoding' => 'async',
                                            'sizes'    => '(max-width: 768px) 84vw, 340px',
                                        ));
                                        ?>
                                    </a>
                                <?php endif; ?>
                                <div class="telegraph-item-content">
                                    <div class="telegraph-item-kicker">
                                        <span class="kicker-tag"><?php echo esc_html(strtoupper($t_cat_name)); ?></span>
                                        <span class="kicker-dot">·</span>
                                        <span class="kicker-time"><?php echo esc_html(magazineafrique_reading_time()); ?></span>
                                    </div>
                                    <h3 class="telegraph-item-title vintage-newspaper-headline">
                                        <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                                    </h3>
                                </div>
                            </article>
                        <?php else : ?>
                            <article class="telegraph-compact-item">
                                <div class="telegraph-item-kicker">
                                    <span class="kicker-tag"><?php echo esc_html(strtoupper($t_cat_name)); ?></span>
                                    <span class="kicker-dot">·</span>
                                    <span class="kicker-time"><?php echo esc_html(get_the_date('j M')); ?></span>
                                </div>
                                <h3 class="telegraph-compact-title vintage-newspaper-headline">
                                    <a href="<?php the_permalink(); ?>">
                                        <span class="telegraph-arrow">›</span> <?php the_title(); ?>
                                    </a>
                                </h3>
                                <div class="telegraph-compact-meta">
                                    <span><?php echo esc_html(magazineafrique_reading_time()); ?></span>
                                </div>
                            </article>
                        <?php endif; ?>
                    <?php
                        endforeach;
                        wp_reset_postdata();
                    endif;
                    ?>
                </div>

                <!-- Continental Macro Radar Pill -->
                <div class="telegraph-macro-radar">
                    <div class="radar-label-row">
                        <span class="radar-title">CONTINENTAL MACRO RADAR</span>
                        <span class="radar-glyph" aria-hidden="true"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle;"><circle cx="12" cy="12" r="2"/><path d="M16.24 7.76a6 6 0 0 1 0 8.49m-8.48-.01a6 6 0 0 1 0-8.49"/></svg></span>
                    </div>
                    <div class="radar-pills-row">
                        <div class="radar-pill">
                            <span class="radar-lbl">AfCFTA</span>
                            <span class="radar-val" style="color: #D97706;">+18.4%</span>
                        </div>
                        <div class="radar-pill">
                            <span class="radar-lbl">RESERVES</span>
                            <span class="radar-val" style="color: #B45309;">$412B</span>
                        </div>
                        <div class="radar-pill">
                            <span class="radar-lbl">ENERGY</span>
                            <span class="radar-val" style="color: #D97706;">$24.2B</span>
                        </div>
                    </div>
                </div>
            </aside>

        </div>
    </section>

    <!-- Clean Editorial Hairline Divider -->
    <div class="editorial-section-divider"></div>

    <!-- ==========================================================================
         STRATEGIC COMMERCIAL LEADERBOARD (Mid-Home Ad Zone)
         ========================================================================== -->
    <?php
    if (function_exists('magazineafrique_render_ad_mid_home')) {
        magazineafrique_render_ad_mid_home(1);
    }
    ?>

    <!-- ==========================================================================
         1. BUSINESS, ENTERPRISE & AfCFTA INTELLIGENCE DESK
         UI: Asymmetric Financial Dossier & Continental Market Wire Ledger
         ========================================================================== -->
    <section class="desk-section desk-business-split" aria-label="Business &amp; Economy">
        <div class="desk-section-header biz-section-header">
            <div class="desk-heading-left">
                <span class="desk-bullet" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/><circle cx="19" cy="9" r="1.5" fill="currentColor"/></svg></span>
                <h2 class="desk-main-heading font-serif vintage-newspaper-headline">Business &amp; Enterprise</h2>
                <span class="desk-section-tag">AfCFTA · MACRO MARKETS · BANKING &amp; ENERGY</span>
            </div>
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('business')); ?>" class="desk-view-index-btn">
                Business Index →
            </a>
        </div>

        <!-- Pan-African Financial Indicators & Bourse Ticker (Seamless Marquee on Desktop & Mobile) -->
        <div class="biz-markets-ribbon" aria-label="Key African Market Indices">
            <div class="biz-ribbon-tag">
                <span class="biz-ribbon-pulse">●</span> AfCFTA BOURSE WIRE
            </div>
            <div class="biz-ribbon-viewport">
                <div class="biz-ribbon-track">
                    <div class="biz-ribbon-items">
                        <span class="biz-ticker-chip"><span class="ticker-sym">NGX 30</span> <span class="ticker-up">▲ 104,285 (+1.1%)</span></span>
                        <span class="biz-ticker-sep">/</span>
                        <span class="biz-ticker-chip"><span class="ticker-sym">JSE ALL SHARE</span> <span class="ticker-down">▼ 78,920 (-0.3%)</span></span>
                        <span class="biz-ticker-sep">/</span>
                        <span class="biz-ticker-chip"><span class="ticker-sym">EGX 30</span> <span class="ticker-up">▲ 31,450 (+0.8%)</span></span>
                        <span class="biz-ticker-sep">/</span>
                        <span class="biz-ticker-chip"><span class="ticker-sym">BRVM COMP</span> <span class="ticker-up">▲ 272.40 (+0.3%)</span></span>
                        <span class="biz-ticker-sep">/</span>
                        <span class="biz-ticker-chip"><span class="ticker-sym">NSE 20</span> <span class="ticker-up">▲ 1,842 (+0.4%)</span></span>
                        <span class="biz-ticker-sep">/</span>
                        <span class="biz-ticker-chip"><span class="ticker-sym">BRENT CRUDE</span> <span class="ticker-up">▲ $82.40/bbl</span></span>
                        <span class="biz-ticker-sep">/</span>
                        <span class="biz-ticker-chip"><span class="ticker-sym">COCOA FUTURES</span> <span class="ticker-up">▲ $7,650/t</span></span>
                        <span class="biz-ticker-sep">/</span>
                    </div>
                    <div class="biz-ribbon-items" aria-hidden="true">
                        <span class="biz-ticker-chip"><span class="ticker-sym">NGX 30</span> <span class="ticker-up">▲ 104,285 (+1.1%)</span></span>
                        <span class="biz-ticker-sep">/</span>
                        <span class="biz-ticker-chip"><span class="ticker-sym">JSE ALL SHARE</span> <span class="ticker-down">▼ 78,920 (-0.3%)</span></span>
                        <span class="biz-ticker-sep">/</span>
                        <span class="biz-ticker-chip"><span class="ticker-sym">EGX 30</span> <span class="ticker-up">▲ 31,450 (+0.8%)</span></span>
                        <span class="biz-ticker-sep">/</span>
                        <span class="biz-ticker-chip"><span class="ticker-sym">BRVM COMP</span> <span class="ticker-up">▲ 272.40 (+0.3%)</span></span>
                        <span class="biz-ticker-sep">/</span>
                        <span class="biz-ticker-chip"><span class="ticker-sym">NSE 20</span> <span class="ticker-up">▲ 1,842 (+0.4%)</span></span>
                        <span class="biz-ticker-sep">/</span>
                        <span class="biz-ticker-chip"><span class="ticker-sym">BRENT CRUDE</span> <span class="ticker-up">▲ $82.40/bbl</span></span>
                        <span class="biz-ticker-sep">/</span>
                        <span class="biz-ticker-chip"><span class="ticker-sym">COCOA FUTURES</span> <span class="ticker-up">▲ $7,650/t</span></span>
                        <span class="biz-ticker-sep">/</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="biz-ledger-grid">
            <?php
            $biz_query = magazineafrique_query_category_posts(array('business', 'economy', 'fintech', 'cryptocurrency'), 5, $displayed_post_ids);
            $b_idx = 0;
            if ($biz_query->have_posts()) :
                while ($biz_query->have_posts()) : $biz_query->the_post();
                    $b_idx++;
                    $displayed_post_ids[] = get_the_ID();
                    $b_cats = get_the_category();
                    $b_name = (!empty($b_cats) && strtolower($b_cats[0]->slug) !== 'uncategorized') ? $b_cats[0]->name : 'BUSINESS';
            ?>
                <?php if ($b_idx === 1) : ?>
                    <!-- Left: Dominant Enterprise Feature -->
                    <article class="biz-lead-card">
                        <div class="biz-lead-top-strip">
                            <span class="biz-lead-dossier-pill">★ AfCFTA INTELLIGENCE DOSSIER</span>
                            <span class="biz-lead-date"><?php echo esc_html(get_the_date('M j, Y')); ?></span>
                        </div>
                        <?php if (has_post_thumbnail()) : ?>
                            <a href="<?php the_permalink(); ?>" class="biz-lead-thumb-wrap">
                                <?php the_post_thumbnail('magazine-hero', array('class' => 'biz-lead-thumb-img')); ?>
                                <span class="biz-lead-cat-tag"><?php echo esc_html(strtoupper($b_name)); ?></span>
                            </a>
                        <?php endif; ?>
                        <div class="biz-lead-body">
                            <div class="card-kicker-row">
                                <span class="card-kicker-badge"><?php echo esc_html(strtoupper($b_name)); ?></span>
                                <span class="card-meta-dot">·</span>
                                <span class="card-date-stamp"><?php echo esc_html(magazineafrique_reading_time()); ?></span>
                            </div>
                            <h3 class="biz-lead-title">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h3>
                            <p class="biz-lead-excerpt">
                                <?php echo wp_trim_words(get_the_excerpt(), 24); ?>
                            </p>
                            <div class="biz-lead-footer">
                                <span class="biz-lead-byline">Correspondent Desk · Financial Despatch</span>
                                <a href="<?php the_permalink(); ?>" class="biz-lead-btn">Analyze Flow →</a>
                            </div>
                        </div>
                    </article>

                    <!-- Start Right: Continental Market Wire Ledger Container -->
                    <div class="biz-wire-ledger-box">
                        <div class="biz-wire-ledger-header">
                            <span class="biz-ledger-pill">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" style="margin-right: 4px; vertical-align: middle;">
                                    <polygon points="5 3 19 12 5 21 5 3"/>
                                </svg>
                                CORPORATE WIRE
                            </span>
                            <span class="biz-ledger-live">● LIVE DESK</span>
                        </div>
                        <div class="biz-wire-items-stack">
                <?php else : ?>
                    <!-- Right: Structured Dispatch Row with Thumbnail and Meta -->
                    <article class="biz-wire-card">
                        <?php if (has_post_thumbnail()) : ?>
                            <a href="<?php the_permalink(); ?>" class="biz-wire-thumb-link">
                                <?php the_post_thumbnail('magazine-thumb', array('class' => 'biz-wire-thumb-img')); ?>
                            </a>
                        <?php endif; ?>
                        <div class="biz-wire-content">
                            <div class="card-kicker-row">
                                <span class="card-kicker-badge"><?php echo esc_html(strtoupper($b_name)); ?></span>
                                <span class="card-meta-dot">·</span>
                                <span class="card-date-stamp"><?php echo esc_html(get_the_date('j M')); ?></span>
                            </div>
                            <h4 class="biz-wire-title">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h4>
                            <div class="biz-wire-meta">
                                <span><?php echo esc_html(magazineafrique_reading_time()); ?></span>
                                <a href="<?php the_permalink(); ?>" class="card-read-more-link">Read →</a>
                            </div>
                        </div>
                    </article>
                <?php endif; ?>
            <?php
                endwhile;
                if ($b_idx > 1) {
                    echo '</div>'; // close biz-wire-items-stack
                    echo '<div class="biz-wire-ledger-footer">';
                    echo '<a href="' . esc_url(magazineafrique_get_cat_url('business')) . '" class="biz-ledger-more-link">View Full Corporate Index &amp; Earnings Archive →</a>';
                    echo '</div>';
                    echo '</div>'; // close biz-wire-ledger-box
                }
                wp_reset_postdata();
            endif;
            ?>
        </div>
    </section>

    <!-- Clean Editorial Hairline Divider -->
    <div class="editorial-section-divider"></div>

    <!-- ==========================================================================
         2. LIFESTYLE & LIVING SALON (Full-Width Inverted Contrast Desk)
         ========================================================================== -->
    <section class="desk-section desk-lifestyle-fullwidth desk-lifestyle-inverted" aria-label="Lifestyle &amp; Living">
        <div class="lifestyle-fullwidth-inner">
            <div class="desk-section-header lifestyle-inverted-header">
                <div class="desk-heading-left">
                    <span class="desk-bullet" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M6 3h12l4 6-10 12L2 9z"/><path d="M11 3 8 9l4 12 4-12-3-6"/><path d="M2 9h20"/></svg></span>
                    <h2 class="desk-main-heading font-serif vintage-newspaper-headline">Lifestyle &amp; Living</h2>
                    <span class="desk-section-tag">AFRICAN LUXURY · HAUTE COUTURE · ESCAPES &amp; DESIGN</span>
                </div>
                <a href="<?php echo esc_url(magazineafrique_get_cat_url('lifestyle')); ?>" class="lifestyle-index-club-btn">
                    Lifestyle Salon ↗
                </a>
            </div>

            <div class="lifestyle-postcards-grid">
                <?php
                $life_query = magazineafrique_query_category_posts(array('lifestyle'), 4, $displayed_post_ids);
                if ($life_query->have_posts()) :
                    while ($life_query->have_posts()) : $life_query->the_post();
                        $displayed_post_ids[] = get_the_ID();

                        $life_tags = get_the_tags();
                        $life_tag_name = '';
                        if (!empty($life_tags) && is_array($life_tags)) {
                            $first_tag = reset($life_tags);
                            if (!empty($first_tag->name)) {
                                $life_tag_name = $first_tag->name;
                            }
                        }
                ?>
                    <article class="lifestyle-postcard">
                        <div class="lifestyle-postcard-stamp-header">
                            <?php if (!empty($life_tag_name)) : ?>
                                <span class="lifestyle-club-badge"><?php echo esc_html(strtoupper($life_tag_name)); ?></span>
                            <?php endif; ?>
                            <span class="lifestyle-postal-mark">AFRIQUE № <?php the_ID(); ?></span>
                        </div>
                        <?php if (has_post_thumbnail()) : ?>
                            <a href="<?php the_permalink(); ?>" class="lifestyle-postcard-img-wrap">
                                <?php the_post_thumbnail('magazine-card', array('class' => 'lifestyle-postcard-img')); ?>
                            </a>
                        <?php endif; ?>
                        <div class="lifestyle-postcard-body">
                            <h3 class="lifestyle-postcard-title">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h3>
                            <p class="lifestyle-postcard-excerpt">
                                <?php echo wp_trim_words(get_the_excerpt(), 16); ?>
                            </p>
                            <div class="lifestyle-postcard-footer">
                                <span class="lifestyle-postcard-meta"><?php echo esc_html(magazineafrique_reading_time()); ?></span>
                                <a href="<?php the_permalink(); ?>" class="lifestyle-postcard-btn">
                                    READ ↗
                                </a>
                            </div>
                        </div>
                    </article>
                <?php
                    endwhile;
                    wp_reset_postdata();
                endif;
                ?>
            </div>
        </div>
    </section>

    <!-- Clean Editorial Hairline Divider -->
    <div class="editorial-section-divider"></div>

    <!-- ==========================================================================
         3. YOUTUBE MULTIMEDIA BROADCASTS NETWORK (Long-Form & Shorts)
         Official Channel: @magazineafrique
         ========================================================================== -->
    <section class="desk-section desk-youtube-broadcasts" aria-label="YouTube Video Network">
        <div class="desk-section-header yt-network-header">
            <div class="desk-heading-left">
                <span class="youtube-live-dot">●</span>
                <h2 class="desk-main-heading font-serif vintage-newspaper-headline">Gazette Video Broadcasts</h2>
                <span class="desk-section-tag">YOUTUBE MULTIMEDIA · INVESTIGATIONS, BRIEFINGS &amp; SHORTS</span>
            </div>
            <div class="yt-header-actions">
                <a href="https://www.youtube.com/@magazineafrique/playlists" target="_blank" rel="noopener" class="youtube-all-playlists-btn">
                    All Playlists ↗
                </a>
                <a href="https://www.youtube.com/@magazineafrique?sub_confirmation=1" target="_blank" rel="noopener" class="youtube-channel-subscribe-btn">
                    <svg width="18" height="14" viewBox="0 0 24 18" fill="currentColor" style="color: #FF0000; vertical-align: middle; margin-right: 4px;">
                        <path d="M23.498 2.628a3.008 3.008 0 0 0-2.119-2.128C19.505 0 12 0 12 0S4.495 0 2.621.5C1.684.75 1.002 1.488.752 2.628 0 4.512 0 8.5 0 8.5s0 3.988.752 5.872c.25.99.932 1.728 1.869 1.978C4.495 17 12 17 12 17s7.505 0 9.379-.5a3.008 3.008 0 0 0 2.119-2.128C24 12.488 24 8.5 24 8.5s0-3.988-.502-5.872zM9.545 12.115V4.885L15.818 8.5l-6.273 3.615z"/>
                    </svg>
                    Subscribe ↗
                </a>
            </div>
        </div>

        <!-- Playlist Selector Tabs: All 12 Official Playlists from @magazineafrique -->
        <div class="yt-playlist-nav-bar" role="tablist" aria-label="Gazette Video Playlists">
            <button class="yt-playlist-tab-btn is-active" data-playlist="PLnGpogtv2UARznTBTJ_TknKHKhWVk4qtv">
                ★ Politics
            </button>
            <button class="yt-playlist-tab-btn" data-playlist="PLnGpogtv2UATSqmBn9XqTU4IMn6l0TAik">
                Business &amp; Economy
            </button>
            <button class="yt-playlist-tab-btn" data-playlist="PLnGpogtv2UATD_q30h64Xr5YsBQADyOrI">
                Weekly Recap
            </button>
            <button class="yt-playlist-tab-btn" data-playlist="PLLAt7u0bxSBg">
                News
            </button>
            <button class="yt-playlist-tab-btn" data-playlist="PLnGpogtv2UATQd69yfPpidtZRPBpb00DK">
                Health
            </button>
            <button class="yt-playlist-tab-btn" data-playlist="PLnGpogtv2UASAbRuiVSsjFjeqH5S_DbKV">
                Lifestyle
            </button>
            <button class="yt-playlist-tab-btn" data-playlist="PLnGpogtv2UAQ4NEsMmTVDH5GlBNQv5Jwh">
                Trend
            </button>
            <button class="yt-playlist-tab-btn" data-playlist="PLXG609iDRBIk">
                History
            </button>
            <button class="yt-playlist-tab-btn" data-playlist="PLD7ZNgg8ggj8">
                Sports
            </button>
            <button class="yt-playlist-tab-btn" data-playlist="PLDNmDjH5G7Uc">
                Technology
            </button>
            <button class="yt-playlist-tab-btn" data-playlist="PLnGpogtv2UATgW12_6pUg-QLTfrZuECUf">
                Entertainment &amp; Celebrities
            </button>
            <button class="yt-playlist-tab-btn" data-playlist="PLnGpogtv2UAT7lLVZ-JOAvFt6Ell87pm7">
                Education
            </button>
        </div>

        <div class="youtube-studio-grid">
            
            <!-- Left (62%): Embedded Interactive Widescreen Player -->
            <div class="youtube-longform-column">
                <div class="yt-player-container-card">
                    <div class="yt-video-responsive-frame">
                        <iframe id="gazette-youtube-player" 
                                src="https://www.youtube-nocookie.com/embed/videoseries?list=PLnGpogtv2UARznTBTJ_TknKHKhWVk4qtv" 
                                title="Magazine Afrique YouTube Player" 
                                frameborder="0" 
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" 
                                referrerpolicy="strict-origin-when-cross-origin" 
                                allowfullscreen>
                        </iframe>
                    </div>
                    <div class="yt-feature-meta-block">
                        <div class="yt-meta-badge-row">
                            <span class="yt-broadcast-kicker" id="yt-active-kicker">★ CONTINENTAL BROADCAST DESK</span>
                            <span class="yt-meta-live-badge">FULL ARCHIVE</span>
                        </div>
                        <h3 class="yt-feature-title" id="yt-active-title">
                            <a href="https://www.youtube.com/@magazineafrique" target="_blank" rel="noopener">
                                Magazine Afrique Video Despatches &amp; Investigative Series
                            </a>
                        </h3>
                        <p class="yt-feature-desc" id="yt-active-desc">
                            Direct from our correspondents across Dakar, Lagos, Nairobi, Johannesburg and London. Select any playlist tab above or video from the broadcast wire on the right to stream curated investigations, geopolitical deep-dives, economic masterclasses, and cultural portraits.
                        </p>
                        <div class="yt-quick-playlist-links">
                            <a href="https://youtube.com/playlist?list=PLnGpogtv2UARznTBTJ_TknKHKhWVk4qtv" target="_blank" rel="noopener" class="yt-pill-link">Politics ↗</a>
                            <a href="https://youtube.com/playlist?list=PLnGpogtv2UATSqmBn9XqTU4IMn6l0TAik" target="_blank" rel="noopener" class="yt-pill-link">Business Desk ↗</a>
                            <a href="https://youtube.com/playlist?list=PLnGpogtv2UATD_q30h64Xr5YsBQADyOrI" target="_blank" rel="noopener" class="yt-pill-link">Weekly Recap ↗</a>
                            <a href="https://youtube.com/playlist?list=PLLAt7u0bxSBg" target="_blank" rel="noopener" class="yt-pill-link">News Wire ↗</a>
                            <a href="https://youtube.com/playlist?list=PLDNmDjH5G7Uc" target="_blank" rel="noopener" class="yt-pill-link">Tech &amp; Innovation ↗</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right (38%): Up Next Broadcast Dispatches Queue -->
            <div class="youtube-queue-column">
                <div class="yt-queue-header">
                    <span class="yt-queue-pill">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" style="margin-right: 4px; vertical-align: middle;">
                            <polygon points="5 3 19 12 5 21 5 3"/>
                        </svg>
                        BROADCAST WIRE
                    </span>
                    <span class="yt-queue-count">4 Episodes</span>
                </div>

                <div class="yt-queue-list">
                    <!-- Queue Item 1 -->
                    <div class="yt-queue-item is-playing" data-video-id="AvJa2PomdbE" data-playlist-id="PLnGpogtv2UATgW12_6pUg-QLTfrZuECUf" data-kicker="★ GEOPOLITICS &amp; SAHEL" data-title="Sovereignty, Suspicion, and the Sahel: The Shifting Balance of Power" data-desc="Analyzing political transitions, sovereign security alliances, and strategic diplomatic realignments across the Sahel region.">
                        <div class="yt-queue-thumb-wrap">
                            <img src="https://i.ytimg.com/vi/AvJa2PomdbE/hqdefault.jpg" alt="Sovereignty, Suspicion, and the Sahel" class="yt-queue-thumb-img" loading="lazy" />
                            <div class="yt-queue-thumb-scrim"></div>
                            <span class="yt-queue-play-btn">▶</span>
                            <span class="yt-queue-duration">12:45</span>
                        </div>
                        <div class="yt-queue-info">
                            <span class="yt-queue-cat">#GEOPOLITICS</span>
                            <h4 class="yt-queue-item-title">Sovereignty, Suspicion, and the Sahel: Balance of Power</h4>
                            <span class="yt-queue-meta">Magazine Afrique · Now Playing</span>
                        </div>
                    </div>

                    <!-- Queue Item 2 -->
                    <div class="yt-queue-item" data-video-id="0Mao6iEAUL4" data-playlist-id="PLnGpogtv2UATgW12_6pUg-QLTfrZuECUf" data-kicker="★ HISTORICAL RETROSPECTIVE" data-title="NIGERIA AT 64 : What Has Changed &amp; The Governance Roadmap" data-desc="A critical editorial documentary evaluating macroeconomic policies, fiscal federalism, and the governance roadmap for Africa's largest democracy.">
                        <div class="yt-queue-thumb-wrap">
                            <img src="https://i.ytimg.com/vi/0Mao6iEAUL4/hqdefault.jpg" alt="NIGERIA AT 64" class="yt-queue-thumb-img" loading="lazy" />
                            <div class="yt-queue-thumb-scrim"></div>
                            <span class="yt-queue-play-btn">▶</span>
                            <span class="yt-queue-duration">18:10</span>
                        </div>
                        <div class="yt-queue-info">
                            <span class="yt-queue-cat">#GOVERNANCE</span>
                            <h4 class="yt-queue-item-title">NIGERIA AT 64 : What Has Changed &amp; The Road Ahead</h4>
                            <span class="yt-queue-meta">Special Documentary · Stream</span>
                        </div>
                    </div>

                    <!-- Queue Item 3 -->
                    <div class="yt-queue-item" data-video-id="blvP6oNSW1U" data-playlist-id="PLnGpogtv2UASAbRuiVSsjFjeqH5S_DbKV" data-kicker="★ BUSINESS &amp; STRATEGIC RESOURCES" data-title="America Wants Congo Minerals: Where Are The Real Continental Investments?" data-desc="From Katanga's cobalt belt to global supply chains: examining how African nations are demanding domestic beneficiation.">
                        <div class="yt-queue-thumb-wrap">
                            <img src="https://i.ytimg.com/vi/blvP6oNSW1U/hqdefault.jpg" alt="America Wants Congo Minerals" class="yt-queue-thumb-img" loading="lazy" />
                            <div class="yt-queue-thumb-scrim"></div>
                            <span class="yt-queue-play-btn">▶</span>
                            <span class="yt-queue-duration">01:00</span>
                        </div>
                        <div class="yt-queue-info">
                            <span class="yt-queue-cat">#MINERALS</span>
                            <h4 class="yt-queue-item-title">America Wants Congo Minerals: Investment vs Scramble</h4>
                            <span class="yt-queue-meta">Business Desk · Stream</span>
                        </div>
                    </div>

                    <!-- Queue Item 4 -->
                    <div class="yt-queue-item" data-video-id="AaKx7GOLQ0c" data-playlist-id="PLLAt7u0bxSBg" data-kicker="★ MACRO-ECONOMY &amp; FINANCE" data-title="The Gambia to Receive $28 Million from IMF: Fiscal Realities Explained" data-desc="Analyzing debt sustainability, structural fiscal reforms, and foreign currency liquidity in West Africa.">
                        <div class="yt-queue-thumb-wrap">
                            <img src="https://i.ytimg.com/vi/AaKx7GOLQ0c/hqdefault.jpg" alt="Gambia IMF Funding" class="yt-queue-thumb-img" loading="lazy" />
                            <div class="yt-queue-thumb-scrim"></div>
                            <span class="yt-queue-play-btn">▶</span>
                            <span class="yt-queue-duration">01:00</span>
                        </div>
                        <div class="yt-queue-info">
                            <span class="yt-queue-cat">#MACRO</span>
                            <h4 class="yt-queue-item-title">The Gambia to Receive $28M from IMF: What It Means</h4>
                            <span class="yt-queue-meta">Finance Wire · Stream</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Dedicated Lower Shelf: Field Shorts & Vertical Reels -->
        <div class="yt-shorts-shelf">
            <div class="yt-shorts-shelf-header">
                <div class="yt-shorts-shelf-title">
                    <span class="yt-shorts-pill">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" style="margin-right: 4px; vertical-align: middle;">
                            <path d="M10 15l5.19-3L10 9v6m11.5-6.6a2.6 2.6 0 00-1.8-1.8C18 6.1 12 6.1 12 6.1s-6 0-7.7.5a2.6 2.6 0 00-1.8 1.8A27.2 27.2 0 002 12a27.2 27.2 0 00.5 5.6 2.6 2.6 0 001.8 1.8c1.7.5 7.7.5 7.7.5s6 0 7.7-.5a2.6 2.6 0 001.8-1.8A27.2 27.2 0 0022 12a27.2 27.2 0 00-.5-6.6z"/>
                        </svg>
                        FIELD SHORTS
                    </span>
                    <span class="yt-shorts-shelf-desc">Vertical Despatches &amp; On-the-Ground Correspondent Reels</span>
                </div>
                <a href="https://www.youtube.com/@magazineafrique/shorts" target="_blank" rel="noopener" class="yt-shorts-channel-link">
                    @magazineafrique/shorts ↗
                </a>
            </div>

            <div class="yt-shorts-shelf-grid">
                <!-- Reel 1: Congo Minerals -->
                <a href="https://www.youtube.com/shorts/blvP6oNSW1U" target="_blank" rel="noopener" class="yt-short-shelf-card">
                    <div class="yt-short-shelf-wrap">
                        <img src="https://i.ytimg.com/vi/blvP6oNSW1U/hqdefault.jpg" alt="America Wants Congo Minerals" class="yt-short-shelf-bg-img" loading="lazy" />
                        <div class="yt-short-shelf-scrim"></div>
                        <span class="yt-short-shelf-play">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="#FFFFFF"><polygon points="6 3 20 12 6 21 6 3"/></svg>
                        </span>
                        <div class="yt-short-shelf-caption">
                            <span class="yt-short-shelf-cat">#RESOURCES</span>
                            <h4 class="yt-short-shelf-title">America Wants Congo Minerals: Where Are The Real Investments?</h4>
                            <span class="yt-short-shelf-cta">Watch on Shorts ↗</span>
                        </div>
                    </div>
                </a>

                <!-- Reel 2: Gambia IMF -->
                <a href="https://www.youtube.com/shorts/AaKx7GOLQ0c" target="_blank" rel="noopener" class="yt-short-shelf-card">
                    <div class="yt-short-shelf-wrap">
                        <img src="https://i.ytimg.com/vi/AaKx7GOLQ0c/hqdefault.jpg" alt="Gambia IMF Funding" class="yt-short-shelf-bg-img" loading="lazy" />
                        <div class="yt-short-shelf-scrim"></div>
                        <span class="yt-short-shelf-play">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="#FFFFFF"><polygon points="6 3 20 12 6 21 6 3"/></svg>
                        </span>
                        <div class="yt-short-shelf-caption">
                            <span class="yt-short-shelf-cat">#MACRO</span>
                            <h4 class="yt-short-shelf-title">The Gambia Set to Receive $28M from IMF: What It Means</h4>
                            <span class="yt-short-shelf-cta">Watch on Shorts ↗</span>
                        </div>
                    </div>
                </a>

                <!-- Reel 3: Lagos Calabar Highway -->
                <a href="https://www.youtube.com/shorts/mWK05rniLe8" target="_blank" rel="noopener" class="yt-short-shelf-card">
                    <div class="yt-short-shelf-wrap">
                        <img src="https://i.ytimg.com/vi/mWK05rniLe8/hqdefault.jpg" alt="Lagos-Calabar Coastal Highway" class="yt-short-shelf-bg-img" loading="lazy" />
                        <div class="yt-short-shelf-scrim"></div>
                        <span class="yt-short-shelf-play">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="#FFFFFF"><polygon points="6 3 20 12 6 21 6 3"/></svg>
                        </span>
                        <div class="yt-short-shelf-caption">
                            <span class="yt-short-shelf-cat">#INFRASTRUCTURE</span>
                            <h4 class="yt-short-shelf-title">Lagos–Calabar Coastal Highway: Is the Route Changing?</h4>
                            <span class="yt-short-shelf-cta">Watch on Shorts ↗</span>
                        </div>
                    </div>
                </a>

                <!-- Reel 4: Health Alert -->
                <a href="https://www.youtube.com/shorts/icgp_N16u58" target="_blank" rel="noopener" class="yt-short-shelf-card">
                    <div class="yt-short-shelf-wrap">
                        <img src="https://i.ytimg.com/vi/icgp_N16u58/hqdefault.jpg" alt="WHO Health Alert" class="yt-short-shelf-bg-img" loading="lazy" />
                        <div class="yt-short-shelf-scrim"></div>
                        <span class="yt-short-shelf-play">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="#FFFFFF"><polygon points="6 3 20 12 6 21 6 3"/></svg>
                        </span>
                        <div class="yt-short-shelf-caption">
                            <span class="yt-short-shelf-cat">#HEALTH</span>
                            <h4 class="yt-short-shelf-title">Ebola &amp; Mpox Warning: Regional Health Surveillance Update</h4>
                            <span class="yt-short-shelf-cta">Watch on Shorts ↗</span>
                        </div>
                    </div>
                </a>
            </div>
        </div>

    </section>

    <!-- Clean Editorial Hairline Divider -->
    <div class="editorial-section-divider"></div>

    <!-- ==========================================================================
         4. ENTERTAINMENT & SPORTS (UI: Split Pop-Culture & Athletics Marquee)
         ========================================================================== -->
    <section class="desk-section desk-entertainment-sports" aria-label="Entertainment &amp; Sports">
        <div class="desk-section-header">
            <div class="desk-heading-left">
                <span class="desk-bullet" aria-hidden="true"><svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></span>
                <h2 class="desk-main-heading font-serif vintage-newspaper-headline">Entertainment &amp; Sports</h2>
                <span class="desk-section-tag">AFROBEATS · CINEMA · CELEBRITIES · ATHLETICS</span>
            </div>
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('entertainment')); ?>" class="desk-view-index-btn">
                Entertainment Index →
            </a>
        </div>

        <div class="marquee-ent-sports-grid">
            <!-- Left: 2 Large Photo Cards (Entertainment & Cinema) -->
            <div class="ent-cards-pair">
                <?php
                $ent_query = magazineafrique_query_category_posts(array('entertainment', 'celebrities'), 2, $displayed_post_ids);
                if ($ent_query->have_posts()) :
                    while ($ent_query->have_posts()) : $ent_query->the_post();
                        $displayed_post_ids[] = get_the_ID();
                ?>
                    <article class="standard-editorial-card">
                        <?php if (has_post_thumbnail()) : ?>
                            <a href="<?php the_permalink(); ?>" class="card-thumb-wrap">
                                <?php the_post_thumbnail('magazine-card', array('class' => 'card-media-img')); ?>
                            </a>
                        <?php endif; ?>
                        <div class="card-content-wrap">
                            <div class="card-kicker-row">
                                <span class="card-kicker-badge">CINEMA &amp; MUSIC</span>
                                <span class="card-meta-dot">·</span>
                                <span class="card-date-stamp"><?php echo esc_html(get_the_date('M j')); ?></span>
                            </div>
                            <h3 class="card-headline-clamped vintage-newspaper-headline">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h3>
                            <p class="card-excerpt-clamped">
                                <?php echo wp_trim_words(get_the_excerpt(), 18); ?>
                            </p>
                            <div class="card-footer-meta">
                                <span><?php echo esc_html(magazineafrique_reading_time()); ?></span>
                                <a href="<?php the_permalink(); ?>" class="card-read-more-link">Explore →</a>
                            </div>
                        </div>
                    </article>
                <?php
                    endwhile;
                    wp_reset_postdata();
                endif;
                ?>
            </div>

            <!-- Right: Dedicated Sports Arena Column -->
            <aside class="sports-arena-col">
                <div class="sports-arena-header">
                    <span class="sports-arena-badge">🏟 SPORTS ARENA</span>
                    <a href="<?php echo esc_url(magazineafrique_get_cat_url('sports')); ?>" class="sports-arena-link">All Sports →</a>
                </div>
                <div class="sports-fixtures-stack">
                    <?php
                    $sports_query = magazineafrique_query_category_posts(array('sports'), 3, $displayed_post_ids);
                    if ($sports_query->have_posts()) :
                        while ($sports_query->have_posts()) : $sports_query->the_post();
                            $displayed_post_ids[] = get_the_ID();
                    ?>
                        <article class="sports-wire-item">
                            <span class="sports-wire-kicker">ATHLETICS &amp; FOOTBALL</span>
                            <h4 class="sports-wire-title vintage-newspaper-headline">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h4>
                            <div class="sports-wire-meta">
                                <span><?php echo esc_html(get_the_date('j M')); ?> · <?php echo esc_html(magazineafrique_reading_time()); ?></span>
                            </div>
                        </article>
                    <?php
                        endwhile;
                        wp_reset_postdata();
                    endif;
                    ?>
                </div>
            </aside>
        </div>
    </section>

    <!-- Clean Editorial Hairline Divider -->
    <div class="editorial-section-divider"></div>

    <!-- Strategic Mid-Home Lower Leaderboard (Lazy Hydrated, Slot 9866978622) -->
    <?php
    if (function_exists('magazineafrique_render_ad_mid_home')) {
        magazineafrique_render_ad_mid_home(2);
    }
    ?>

    <!-- ==========================================================================
         5. PAN-AFRICAN ARCHIVE VAULT (History, Culture & Liberation Papers)
         UI: Historic Classified Dossiers & Archival Records
         ========================================================================== -->
    <section class="desk-section desk-archive-vault" aria-label="Pan-African Culture &amp; History Archive">
        <div class="desk-section-header">
            <div class="desk-heading-left">
                <span class="desk-bullet" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/><circle cx="12" cy="13" r="2"/><path d="M12 15v2"/></svg></span>
                <h2 class="desk-main-heading font-serif vintage-newspaper-headline">The Pan-African Archive Vault</h2>
                <span class="desk-section-tag">CLASSIFIED HISTORICAL DOSSIERS · LIBERATION PAPERS</span>
            </div>
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('culture-history')); ?>" class="desk-view-index-btn">
                Archive Registry →
            </a>
        </div>

        <div class="archive-vault-grid">
            <?php
            $hist_query = magazineafrique_query_category_posts(array('culture-history'), 3, $displayed_post_ids);
            if ($hist_query->have_posts()) :
                while ($hist_query->have_posts()) : $hist_query->the_post();
                    $displayed_post_ids[] = get_the_ID();
            ?>
                <article class="archive-vault-card">
                    <div class="vault-card-stamp-row">
                        <span class="vault-stamp-tag">HISTORICAL RECORD</span>
                        <span class="vault-serial-num">#DOSSIER-<?php the_ID(); ?></span>
                    </div>
                    <?php if (has_post_thumbnail()) : ?>
                        <a href="<?php the_permalink(); ?>" class="vault-thumb-wrap">
                            <?php the_post_thumbnail('magazine-card', array('class' => 'vault-thumb-img')); ?>
                        </a>
                    <?php endif; ?>
                    <div class="vault-card-body">
                        <h3 class="vault-card-title vintage-newspaper-headline">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h3>
                        <p class="vault-card-excerpt">
                            <?php echo wp_trim_words(get_the_excerpt(), 18); ?>
                        </p>
                        <div class="vault-card-footer">
                            <span>ARCHIVE RECORD · <?php echo esc_html(get_the_date('M Y')); ?></span>
                            <a href="<?php the_permalink(); ?>" class="card-read-more-link">Unseal File →</a>
                        </div>
                    </div>
                </article>
            <?php
                endwhile;
                wp_reset_postdata();
            endif;
            ?>
        </div>
    </section>

    <!-- Clean Editorial Hairline Divider -->
    <div class="editorial-section-divider"></div>

    <!-- ==========================================================================
         6. TECHNOLOGY & INNOVATION (UI: 4-Column Modern Tech Grid)
         ========================================================================== -->
    <section class="desk-section desk-technology-modern" aria-label="Technology &amp; Innovation">
        <div class="desk-section-header">
            <div class="desk-heading-left">
                <span class="desk-bullet" aria-hidden="true"><svg viewBox="0 0 24 24"><rect width="16" height="16" x="4" y="4" rx="2"/><rect width="6" height="6" x="9" y="9"/><path d="M9 1v3"/><path d="M15 1v3"/><path d="M9 20v3"/><path d="M15 20v3"/><path d="M20 9h3"/><path d="M20 14h3"/><path d="M1 9h3"/><path d="M1 14h3"/></svg></span>
                <h2 class="desk-main-heading font-serif vintage-newspaper-headline">Technology &amp; Innovation</h2>
                <span class="desk-section-tag">LEAPFROGGING · AI · STARTUPS · CLEAN TECH</span>
            </div>
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('technology')); ?>" class="desk-view-index-btn">
                Tech Desk →
            </a>
        </div>

        <div class="tech-grid-4col">
            <?php
            $tech_query = magazineafrique_query_category_posts(array('technology', 'fintech'), 4, $displayed_post_ids);
            if ($tech_query->have_posts()) :
                while ($tech_query->have_posts()) : $tech_query->the_post();
                    $displayed_post_ids[] = get_the_ID();
            ?>
                <article class="tech-card-compact">
                    <?php if (has_post_thumbnail()) : ?>
                        <a href="<?php the_permalink(); ?>" class="card-thumb-wrap">
                            <?php the_post_thumbnail('magazine-card', array('class' => 'card-media-img')); ?>
                        </a>
                    <?php endif; ?>
                    <div class="tech-card-body">
                        <div class="card-kicker-row">
                            <span class="card-kicker-badge">INNOVATION</span>
                            <span class="card-meta-dot">·</span>
                            <span class="card-date-stamp"><?php echo esc_html(get_the_date('M j')); ?></span>
                        </div>
                        <h4 class="tech-card-title vintage-newspaper-headline">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h4>
                        <div class="tech-card-footer">
                            <span><?php echo esc_html(magazineafrique_reading_time()); ?></span>
                            <a href="<?php the_permalink(); ?>" class="card-read-more-link">Tech →</a>
                        </div>
                    </div>
                </article>
            <?php
                endwhile;
                wp_reset_postdata();
            endif;
            ?>
        </div>
    </section>

    <!-- Clean Editorial Hairline Divider -->
    <div class="editorial-section-divider"></div>

    <!-- ==========================================================================
         7. THE CONTINENTAL SERIES & SPECIAL INVESTIGATIONS
         Full-Bleed Savannah Ochre Brand Band · Clean Dossier Cards (No Part Numbers)
         ========================================================================== -->
    <section class="desk-section desk-series-showcase desk-series-fullwidth" aria-label="Special Series &amp; Investigative Dossiers">
        <div class="series-showcase-inner">
            <div class="desk-section-header series-section-header">
                <div class="desk-heading-left">
                    <span class="desk-bullet series-bullet" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/>
                            <path d="M6 6h10"/>
                            <path d="M6 10h10"/>
                            <path d="M6 14h6"/>
                            <path d="M2 6v14a2 2 0 0 0 2 2h14"/>
                        </svg>
                    </span>
                    <h2 class="desk-main-heading font-serif vintage-newspaper-headline">The Continental Series</h2>
                    <span class="desk-section-tag">SPECIAL INVESTIGATIVE DOSSIERS · SERIALIZED REPORTS</span>
                </div>
                <a href="<?php echo esc_url(magazineafrique_get_cat_url('series')); ?>" class="desk-view-index-btn series-index-btn">
                    Series Index →
                </a>
            </div>

            <?php
            $series_data = function_exists('magazineafrique_get_series_data') ? magazineafrique_get_series_data(4, $displayed_post_ids) : array('category' => null, 'subcategories' => array(), 'query' => null);
            $series_cat = isset($series_data['category']) ? $series_data['category'] : null;
            $series_subcats = isset($series_data['subcategories']) ? $series_data['subcategories'] : array();
            $series_query = isset($series_data['query']) ? $series_data['query'] : null;
            $series_cat_id = ($series_cat && !is_wp_error($series_cat)) ? $series_cat->term_id : 0;
            ?>

            <!-- Sub-Category & Series Filter Ribbon -->
            <div class="series-nav-ribbon">
                <div class="series-ribbon-label">
                    <span>SUB-SERIES DOSSIERS:</span>
                </div>
                <div class="series-subcat-pills">
                    <a href="<?php echo esc_url(magazineafrique_get_cat_url('series')); ?>" class="series-subcat-pill active">
                        ● All Series
                    </a>
                    <?php if (!empty($series_subcats)) : ?>
                        <?php foreach ($series_subcats as $subcat) : ?>
                            <a href="<?php echo esc_url(get_category_link($subcat->term_id)); ?>" class="series-subcat-pill">
                                <?php echo esc_html($subcat->name); ?> (<?php echo esc_html($subcat->count); ?>)
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 4-Column Series Dossier Grid -->
            <div class="series-dossier-grid">
                <?php
                if ($series_query && $series_query->have_posts()) :
                    while ($series_query->have_posts()) : $series_query->the_post();
                        $displayed_post_ids[] = get_the_ID();

                        // Determine sub-category name
                        $post_subcat_name = 'Special Report';
                        $post_cats = get_the_category();
                        if (!empty($post_cats)) {
                            foreach ($post_cats as $pc) {
                                if ($series_cat_id && $pc->parent == $series_cat_id) {
                                    $post_subcat_name = $pc->name;
                                    break;
                                } elseif ($pc->slug !== 'series' && $post_subcat_name === 'Special Report') {
                                    $post_subcat_name = $pc->name;
                                }
                            }
                        }

                        $post_tags = get_the_tags();
                ?>
                    <article class="series-dossier-card">
                        <div class="series-card-top-bar">
                            <div class="series-subcat-cluster">
                                <span class="series-marker-dot">●</span>
                                <span class="series-subcat-name"><?php echo esc_html($post_subcat_name); ?></span>
                            </div>
                            <span class="series-read-time"><?php echo esc_html(magazineafrique_reading_time()); ?></span>
                        </div>

                        <?php if (has_post_thumbnail()) : ?>
                            <a href="<?php the_permalink(); ?>" class="series-card-media-wrap" aria-label="<?php the_title_attribute(); ?>">
                                <?php the_post_thumbnail('magazine-card', array('class' => 'series-card-img', 'alt' => get_the_title())); ?>
                                <span class="series-ribbon-flag">SERIES</span>
                            </a>
                        <?php endif; ?>

                        <div class="series-card-content">
                            <h3 class="series-card-title vintage-newspaper-headline">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h3>

                            <p class="series-card-excerpt">
                                <?php echo wp_trim_words(get_the_excerpt(), 18); ?>
                            </p>

                            <!-- Tags Strip -->
                            <?php if ($post_tags) : ?>
                                <div class="series-card-tags">
                                    <?php foreach (array_slice($post_tags, 0, 3) as $st) : ?>
                                        <a href="<?php echo esc_url(get_tag_link($st->term_id)); ?>" class="series-tag-pill">
                                            #<?php echo esc_html($st->name); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <div class="series-card-footer">
                                <span class="series-card-date"><?php echo esc_html(get_the_date('M j, Y')); ?></span>
                                <a href="<?php the_permalink(); ?>" class="series-read-link">
                                    Read Dossier →
                                </a>
                            </div>
                        </div>
                    </article>
                <?php
                    endwhile;
                    wp_reset_postdata();
                endif;
                ?>
            </div>
        </div>
    </section>

    <!-- Clean Editorial Hairline Divider -->
    <div class="editorial-section-divider"></div>

    <!-- ==========================================================================
         8. HEALTH & WELLNESS INTELLIGENCE (UI: 3-Card Medical & Longevity Grid)
         ========================================================================== -->
    <section class="desk-section desk-health-wellness" aria-label="Health &amp; Longevity">
        <div class="desk-section-header">
            <div class="desk-heading-left">
                <span class="desk-bullet" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg></span>
                <h2 class="desk-main-heading font-serif vintage-newspaper-headline">Health &amp; Longevity</h2>
                <span class="desk-section-tag">PUBLIC HEALTH · RESEARCH · AFRICAN BOTANICALS</span>
            </div>
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('health')); ?>" class="desk-view-index-btn">
                Health Index →
            </a>
        </div>

        <div class="grid-aligned-3col">
            <?php
            $health_query = magazineafrique_query_category_posts(array('health'), 3, $displayed_post_ids);
            if ($health_query->have_posts()) :
                while ($health_query->have_posts()) : $health_query->the_post();
                    $displayed_post_ids[] = get_the_ID();
            ?>
                <article class="standard-editorial-card">
                    <?php if (has_post_thumbnail()) : ?>
                        <a href="<?php the_permalink(); ?>" class="card-thumb-wrap">
                            <?php the_post_thumbnail('magazine-card', array('class' => 'card-media-img')); ?>
                        </a>
                    <?php endif; ?>
                    <div class="card-content-wrap">
                        <div class="card-kicker-row">
                            <span class="card-kicker-badge">HEALTH INTELLIGENCE</span>
                            <span class="card-meta-dot">·</span>
                            <span class="card-date-stamp"><?php echo esc_html(get_the_date('M j')); ?></span>
                        </div>
                        <h3 class="card-headline-clamped vintage-newspaper-headline">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h3>
                        <p class="card-excerpt-clamped">
                            <?php echo wp_trim_words(get_the_excerpt(), 18); ?>
                        </p>
                        <div class="card-footer-meta">
                            <span><?php echo esc_html(magazineafrique_reading_time()); ?></span>
                            <a href="<?php the_permalink(); ?>" class="card-read-more-link">Read Research →</a>
                        </div>
                    </div>
                </article>
            <?php
                endwhile;
                wp_reset_postdata();
            endif;
            ?>
        </div>
    </section>

    <!-- Clean Editorial Hairline Divider -->
    <div class="editorial-section-divider"></div>

    <!-- ==========================================================================
         9. HOW-TO'S & PRACTICAL MANUALS (UI: Asymmetric Field Playbook & Step Ledger)
         Distinct horizontal blueprint layout — zero visual overlap with Health grid
         ========================================================================== -->
    <section class="desk-section desk-howtos-guides" aria-label="How-To's &amp; Guides">
        <div class="desk-section-header">
            <div class="desk-heading-left">
                <span class="desk-bullet" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/><path d="M6 6h10"/><path d="M6 10h10"/><path d="M6 14h6"/></svg></span>
                <h2 class="desk-main-heading font-serif vintage-newspaper-headline">How-To's &amp; Practical Manuals</h2>
                <span class="desk-section-tag">STEP-BY-STEP PLAYBOOKS · ACTIONABLE FIELD GUIDES</span>
            </div>
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('how-tos')); ?>" class="desk-view-index-btn">
                All Guides →
            </a>
        </div>

        <div class="howtos-playbook-grid">
            <?php
            $how_query = magazineafrique_query_category_posts(array('how-tos'), 4, $displayed_post_ids);
            $h_num = 0;
            if ($how_query->have_posts()) :
                while ($how_query->have_posts()) : $how_query->the_post();
                    $h_num++;
                    $displayed_post_ids[] = get_the_ID();
            ?>
                <?php if ($h_num === 1) : ?>
                    <!-- Left: Featured Field Playbook Blueprint Card -->
                    <article class="manual-featured-playbook">
                        <div class="manual-blueprint-bar">
                            <span class="manual-blueprint-code">FIELD MANUAL · 01</span>
                            <span class="manual-blueprint-time"><?php echo esc_html(magazineafrique_reading_time()); ?></span>
                        </div>

                        <?php if (has_post_thumbnail()) : ?>
                            <a href="<?php the_permalink(); ?>" class="manual-playbook-media" aria-label="<?php the_title_attribute(); ?>">
                                <?php the_post_thumbnail('magazine-hero', array('class' => 'manual-playbook-img', 'loading' => 'lazy')); ?>
                                <span class="manual-playbook-stamp">PLAYBOOK</span>
                            </a>
                        <?php endif; ?>

                        <div class="manual-playbook-body">
                            <h3 class="manual-playbook-title vintage-newspaper-headline">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h3>
                            <p class="manual-playbook-excerpt">
                                <?php echo wp_trim_words(get_the_excerpt(), 26); ?>
                            </p>
                            <div class="manual-playbook-footer">
                                <span class="manual-playbook-date">Updated <?php echo esc_html(get_the_date('M j, Y')); ?></span>
                                <a href="<?php the_permalink(); ?>" class="manual-playbook-cta">
                                    Open Playbook →
                                </a>
                            </div>
                        </div>
                    </article>

                    <!-- Right: Stacked Numbered Practical Guide Ledger -->
                    <div class="manual-index-ledger">
                        <div class="manual-ledger-topbar">
                            <span class="manual-ledger-heading">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                                QUICK-ACTION FIELD GUIDES
                            </span>
                            <span class="manual-ledger-tag">WORKBOOK</span>
                        </div>
                        <div class="manual-ledger-list">
                <?php else : ?>
                    <!-- Compact Horizontal Numbered Guide Row -->
                    <article class="manual-index-row">
                        <div class="manual-row-num" aria-hidden="true">0<?php echo esc_html($h_num); ?></div>
                        <div class="manual-row-body">
                            <div class="manual-row-meta">
                                <span class="manual-row-kicker">PRACTICAL GUIDE</span>
                                <span class="card-meta-dot">·</span>
                                <span class="manual-row-time"><?php echo esc_html(magazineafrique_reading_time()); ?></span>
                            </div>
                            <h4 class="manual-row-title vintage-newspaper-headline">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h4>
                            <p class="manual-row-excerpt">
                                <?php echo wp_trim_words(get_the_excerpt(), 14); ?>
                            </p>
                        </div>
                        <?php if (has_post_thumbnail()) : ?>
                            <a href="<?php the_permalink(); ?>" class="manual-row-thumb-wrap" aria-label="<?php the_title_attribute(); ?>">
                                <?php the_post_thumbnail('magazine-thumb', array('class' => 'manual-row-thumb-img', 'loading' => 'lazy')); ?>
                            </a>
                        <?php endif; ?>
                    </article>
                <?php endif; ?>
            <?php
                endwhile;
                if ($h_num >= 1) {
                    echo '</div>'; // close manual-ledger-list
                    echo '<div class="manual-ledger-footer">';
                    echo '<a href="' . esc_url(magazineafrique_get_cat_url('how-tos')) . '" class="manual-ledger-all-link">Explore Complete How-To Library &amp; Checklists →</a>';
                    echo '</div>';
                    echo '</div>'; // close manual-index-ledger
                }
                wp_reset_postdata();
            endif;
            ?>
        </div>
    </section>

    <!-- Clean Editorial Hairline Divider -->
    <div class="editorial-section-divider"></div>

    <!-- ==========================================================================
         10. BIOGRAPHY & CONTINENTAL CHANGEMAKERS (UI: Executive Portrait Gallery)
         ========================================================================== -->
    <section class="desk-section desk-biography-profiles" aria-label="Biography &amp; Changemakers">
        <div class="desk-section-header">
            <div class="desk-heading-left">
                <span class="desk-bullet" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span>
                <h2 class="desk-main-heading font-serif vintage-newspaper-headline">Biography &amp; Changemakers</h2>
                <span class="desk-section-tag">STATESMEN · FOUNDERS · CONTINENTAL VOICES</span>
            </div>
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('biography')); ?>" class="desk-view-index-btn">
                Biography Index →
            </a>
        </div>

        <div class="bio-portrait-grid">
            <?php
            $bio_query = magazineafrique_query_category_posts(array('biography'), 3, $displayed_post_ids);
            if ($bio_query->have_posts()) :
                while ($bio_query->have_posts()) : $bio_query->the_post();
                    $displayed_post_ids[] = get_the_ID();
            ?>
                <article class="bio-profile-card">
                    <div class="bio-card-top-row">
                        <div class="bio-avatar-ring">
                            <?php if (has_post_thumbnail()) : ?>
                                <?php the_post_thumbnail('thumbnail', array('class' => 'bio-avatar-img')); ?>
                            <?php else : ?>
                                <span class="bio-avatar-initial"><?php echo esc_html(substr(get_the_title(), 0, 1)); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="bio-kicker-stack">
                            <span class="bio-badge">EXECUTIVE PROFILE</span>
                            <span class="bio-year"><?php echo esc_html(get_the_date('Y')); ?></span>
                        </div>
                    </div>
                    <h3 class="bio-profile-name vintage-newspaper-headline">
                        <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                    </h3>
                    <p class="bio-quote-deck">
                        “<?php echo wp_trim_words(get_the_excerpt(), 18); ?>”
                    </p>
                    <div class="card-footer-meta">
                        <span><?php echo esc_html(magazineafrique_reading_time()); ?></span>
                        <a href="<?php the_permalink(); ?>" class="card-read-more-link">Read Profile →</a>
                    </div>
                </article>
            <?php
                endwhile;
                wp_reset_postdata();
            endif;
            ?>
        </div>
    </section>

    <!-- Clean Editorial Hairline Divider -->
    <div class="editorial-section-divider"></div>

    <!-- ==========================================================================
         11. EDUCATION & SOCIETY (UI: 2-Column Broadsheet Knowledge Split)
         ========================================================================== -->
    <section class="desk-section desk-education-split" aria-label="Education &amp; Society">
        <div class="desk-section-header">
            <div class="desk-heading-left">
                <span class="desk-bullet" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/></svg></span>
                <h2 class="desk-main-heading font-serif vintage-newspaper-headline">Education &amp; Society</h2>
                <span class="desk-section-tag">DEMOGRAPHIC DIVIDEND · UNIVERSITIES · RESEARCH</span>
            </div>
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('education')); ?>" class="desk-view-index-btn">
                Education Index →
            </a>
        </div>

        <div class="grid-2col-knowledge">
            <?php
            $edu_query = magazineafrique_query_category_posts(array('education'), 2, $displayed_post_ids);
            if ($edu_query->have_posts()) :
                while ($edu_query->have_posts()) : $edu_query->the_post();
                    $displayed_post_ids[] = get_the_ID();
            ?>
                <article class="knowledge-split-card">
                    <?php if (has_post_thumbnail()) : ?>
                        <a href="<?php the_permalink(); ?>" class="card-thumb-wrap">
                            <?php the_post_thumbnail('medium_large', array('class' => 'card-media-img')); ?>
                        </a>
                    <?php endif; ?>
                    <div class="card-content-wrap">
                        <div class="card-kicker-row">
                            <span class="card-kicker-badge">KNOWLEDGE ECONOMY</span>
                            <span class="card-meta-dot">·</span>
                            <span class="card-date-stamp"><?php echo esc_html(get_the_date('M j')); ?></span>
                        </div>
                        <h3 class="card-headline-clamped vintage-newspaper-headline">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h3>
                        <p class="card-excerpt-clamped">
                            <?php echo wp_trim_words(get_the_excerpt(), 20); ?>
                        </p>
                        <div class="card-footer-meta">
                            <span><?php echo esc_html(magazineafrique_reading_time()); ?></span>
                            <a href="<?php the_permalink(); ?>" class="card-read-more-link">Read Dispatch →</a>
                        </div>
                    </div>
                </article>
            <?php
                endwhile;
                wp_reset_postdata();
            endif;
            ?>
        </div>
    </section>

    <!-- Clean Editorial Hairline Divider -->
    <div class="editorial-section-divider"></div>

    <!-- ==========================================================================
         12. THE AFRIQUE CHRONICLE & OPINION (UI: Columnists Gallery)
         ========================================================================== -->
    <section class="desk-section desk-chronicle-opinion" aria-label="The Afrique Chronicle &amp; Opinion">
        <div class="desk-section-header">
            <div class="desk-heading-left">
                <span class="desk-bullet" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 19l7-7 3 3-7 7-3-3z"/><path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"/><circle cx="11" cy="11" r="2"/></svg></span>
                <h2 class="desk-main-heading font-serif vintage-newspaper-headline">The Afrique Chronicle &amp; Opinion</h2>
                <span class="desk-section-tag">SOVEREIGN ESSAYS · INTELLECTUAL COMMENTARY</span>
            </div>
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('opinion')); ?>" class="desk-view-index-btn">
                Chronicle Hall →
            </a>
        </div>

        <div class="grid-aligned-3col">
            <?php
            $op_query = magazineafrique_query_category_posts(array('opinion', 'editorial'), 3, $displayed_post_ids);
            if ($op_query->have_posts()) :
                while ($op_query->have_posts()) : $op_query->the_post();
                    $displayed_post_ids[] = get_the_ID();
            ?>
                <article class="standard-editorial-card opinion-columnist-card">
                    <div class="card-content-wrap" style="padding-top: 1.35rem;">
                        <div class="card-kicker-row">
                            <span class="card-kicker-badge">OP-ED ESSAY</span>
                            <span class="card-meta-dot">·</span>
                            <span class="card-date-stamp"><?php echo esc_html(get_the_date('M j')); ?></span>
                        </div>
                        <h3 class="card-headline-clamped vintage-newspaper-headline">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h3>
                        <p class="card-excerpt-clamped font-serif" style="font-style: italic;">
                            <?php echo wp_trim_words(get_the_excerpt(), 18); ?>
                        </p>
                        <div class="opinion-author-row" style="display: flex; align-items: center; gap: 0.65rem; margin-top: auto; padding-top: 0.75rem; border-top: 1px dashed var(--border-color, #E8E2D8);">
                            <div style="width: 28px; height: 28px; border-radius: 50%; overflow: hidden; background: #171513; flex-shrink: 0;">
                                <?php echo get_avatar(get_the_author_meta('ID'), 28); ?>
                            </div>
                            <span style="font-size: 0.75rem; font-weight: 700; color: var(--text-primary, #171513);">
                                <?php the_author(); ?>
                            </span>
                            <span style="margin-left: auto; font-family: 'Geist Mono', monospace; font-size: 0.6875rem; color: #B45309; font-weight: 700;">
                                Column →
                            </span>
                        </div>
                    </div>
                </article>
            <?php
                endwhile;
                wp_reset_postdata();
            endif;
            ?>
        </div>
    </section>

    <!-- Clean Editorial Hairline Divider -->
    <div class="editorial-section-divider"></div>

    <!-- ==========================================================================
         13. PAN-AFRICAN TOPIC RADAR (Topic Explorer Strip)
         ========================================================================== -->
    <section class="vintage-dispatch-compass-strip">
        <div class="compass-label-wrap">
            <span class="compass-glyph" aria-hidden="true"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: -2px; margin-right: 5px;"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg></span>
            <span class="compass-title">PAN-AFRICAN TOPIC RADAR:</span>
        </div>
        <div class="compass-tags-row">
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('international-news')); ?>" class="compass-topic-chip">#InternationalNews</a>
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('business')); ?>" class="compass-topic-chip">#Business</a>
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('fintech')); ?>" class="compass-topic-chip">#Fintech</a>
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('technology')); ?>" class="compass-topic-chip">#Technology</a>
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('lifestyle')); ?>" class="compass-topic-chip">#Lifestyle</a>
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('health')); ?>" class="compass-topic-chip">#Health</a>
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('how-tos')); ?>" class="compass-topic-chip">#HowTos</a>
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('culture-history')); ?>" class="compass-topic-chip">#CultureHistory</a>
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('biography')); ?>" class="compass-topic-chip">#Biography</a>
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('entertainment')); ?>" class="compass-topic-chip">#Entertainment</a>
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('sports')); ?>" class="compass-topic-chip">#Sports</a>
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('education')); ?>" class="compass-topic-chip">#Education</a>
            <a href="<?php echo esc_url(magazineafrique_get_cat_url('opinion')); ?>" class="compass-topic-chip">#Opinion</a>
        </div>
    </section>

    <!-- Clean Editorial Hairline Divider -->
    <div class="editorial-section-divider"></div>

    <!-- ==========================================================================
         14. CIRCULAR NOTICE (The Africa Brief Newsletter)
         ========================================================================== -->
    <section class="vintage-circular-notice">
        <div class="circular-notice-badge">CIRCULAR NOTICE TO READERS</div>
        <h3 class="circular-notice-title">THE AFRICA BRIEF — DELIVERED BY WIRE</h3>
        <p class="circular-notice-desc">
            Over forty-five thousand leaders, diplomats, and macro analysts receive our weekly intelligence dispatch every Thursday morning.
        </p>
        <form class="magazine-newsletter-form circular-notice-form">
            <input type="email" name="email" placeholder="Your work email address" required class="circular-notice-input" />
            <button type="submit" class="circular-notice-btn">Subscribe Gratis</button>
            <div class="newsletter-feedback"></div>
        </form>
    </section>

</main>

<?php get_footer(); ?>
