# Magazine Afrique — Design System & Brand Guidelines
> **Living Specification & Single Source of Truth**  
> *Version: 1.9.26 · Last Updated: 2026-12-08*  
> *Applies to: User Frontend (Desktop & Mobile) and WordPress Admin Console (ArtCraft)*

---

## 1. Brand Identity & Editorial Mission

### 1.1 The Journal
**Magazine Afrique** is an independent, pan-African broadsheet magazine and journal of record established in 2024. It provides strategic geopolitical analysis, macroeconomic intelligence, continental trade monitoring, and cultural dossiers across Africa's five regional economic communities.

### 1.2 Official Meta Description
```text
Independent pan-African journal of strategic analysis, macroeconomic intelligence, geopolitics, trade, and culture.
```
*Note: This exact sentence is the canonical brand description and must be used in the footer brand lockup, SEO metadata, PWA manifests, and social graph tags.*

### 1.3 Core Visual Philosophy
- **Vintage Broadsheet Integrity:** Dignified typography inspired by century-old broadsheet gazettes (*The Financial Times*, *Le Monde Diplomatique*, historic African print journals).
- **Tactile Box UI (Neo-Brutalist Frame):** Solid 2px dark borders paired with crisp, unblurred 5px solid offset black drop shadows.
- **Calm Restraint:** Zero screaming colors, zero fluorescent banners, zero flashing badges.
- **Warm Contrast in All Modes:** 
  - **Light Mode:** Warm alabaster paper (`#FAF8F5` ground, `#FFFFFF` cards, `#171513` ink).
  - **Dark Mode:** Deep warm charcoal (`#0E0C0B` / `#171513` ground, `#FAF7F2` headlines, `#E2DACD` reader text, pitch-black offset shadows).

---

## 2. Color Palette & Design Tokens

### 2.1 Core Palette

| Role | Token / Value | Dark Mode Override | Usage |
| :--- | :--- | :--- | :--- |
| **Savannah Ochre / Gold** | `#B45309` | `#FBBF24` / `#D4AF37` | Desk tags, kickers, active nav links, glyphs (`❖`), subtle focus rings |
| **Sahel Forest** | `#0B5128` | `#10B981` (Accents) | Brand identity mark (`MA` badge), historic seal. **Never use as loud background!** |
| **Paper Ground** | `#FAF8F5` | `#0E0C0B` | Page canvas background |
| **Card Surface** | `#FFFFFF` | `#1A1715` / `#171513` | Postcards, article containers, desk cards, form boxes |
| **Ink Headline** | `#171513` | `#FAF7F2` | Large titles, broadsheet headlines, author bylines |
| **Ink Reading Text** | `#2E2925` | `#E2DACD` | Long-form body paragraphs, excerpts, leads, drop caps |
| **Muted Meta** | `#78716C` | `#A39A8E` | Datelines, reading times, kicker metadata, photo captions |
| **Tactile Border** | `#231F1D` (2px) | `rgba(255, 255, 255, 0.22)` | Postcards, image frames, input borders, button outlines |
| **Tactile Shadow** | `#231F1D` (5px) | `#000000` (5px) | Hard solid offset drop shadow (`5px 5px 0px`) |

### 2.2 The "No Green Everywhere" Rule
- **Loud neon greens are strictly prohibited** across all floating components, cards, and buttons.
- The **WhatsApp Floating Intelligence Pill** must use **frosted glassmorphism** (`backdrop-filter: blur(18px)`, translucent dark background, subtle white border, white/gold typography).
- Buttons and cards must use tactile broadsheet borders and offset shadows—not flat neon blocks.

---

## 3. Typography Hierarchy

### 3.1 Font Families
- **Headlines & Long-Form Reading:** `'Newsreader'`, `'Playfair Display'`, `Georgia`, serif
- **Second Title (Deck / Sub-Headline):** `'Newsreader'`, `Georgia`, serif italic
- **Telegraph, Kickers, Datelines & Desks:** `'Geist Mono'`, `'JetBrains Mono'`, monospace
- **Admin Workspace & Technical UI:** `'Archivo'`, sans-serif

### 3.2 Type Scale & Styling

#### A. Broadsheet Headline (`.vintage-newspaper-headline`, `.article-title-main`)
```css
font-family: 'Newsreader', 'Playfair Display', Georgia, serif !important;
font-weight: 700 !important;
font-size: clamp(2rem, 5.2vw, 3.25rem);
line-height: 1.12 !important;
letter-spacing: -0.025em !important;
color: #171513;
/* Dark Mode */
[data-theme="dark"] .vintage-newspaper-headline { color: #FAF7F2 !important; }
```

#### B. Second Title / Broadsheet Deck (`.vintage-newspaper-deck`, `.broadsheet-deck-subhead`)
*Rule: Every single article MUST display a second title/deck. If the author did not specify a manual excerpt, generate a 24–28 word summary deck automatically.*
```css
font-family: 'Newsreader', Georgia, serif !important;
font-style: italic !important;
font-size: clamp(1.15rem, 2.3vw, 1.35rem) !important;
line-height: 1.48 !important;
color: #575149;
/* Dark Mode */
[data-theme="dark"] .vintage-newspaper-deck { color: #D6CEC3 !important; }
```

#### C. Kicker Eyebrow (`.vintage-headline-kicker-strip`, `.broadsheet-kicker-row`)
```css
font-family: 'Geist Mono', monospace;
font-size: 0.6875rem;
font-weight: 700;
letter-spacing: 0.1em;
text-transform: uppercase;
color: #B45309;
/* Dark Mode */
[data-theme="dark"] .kicker-desk-tag { color: #FBBF24 !important; }
```

#### D. Long-Form Reading Body (`.article-reading-body p`)
```css
font-family: 'Newsreader', Georgia, serif;
font-size: 1.125rem;
line-height: 1.78;
color: #2E2925;
/* Dark Mode */
[data-theme="dark"] .article-reading-body p { color: #E2DACD !important; }
```

#### E. Classic Drop Cap (`.drop-cap-classic:first-letter`)
```css
font-family: 'Newsreader', Georgia, serif;
font-size: 3.5rem;
line-height: 0.85;
float: left;
margin-right: 0.65rem;
margin-bottom: -0.25rem;
font-weight: 700;
color: #171513;
/* Dark Mode: MUST NEVER BE INVISIBLE BLACK! */
[data-theme="dark"] .drop-cap-classic:first-letter { color: #FAF7F2 !important; }
```

---

## 4. Component Standards & The Tactile Box UI

### 4.1 The Tactile Box UI (Mandatory Pattern)
Used across Postcards, Image Frames, Notice Boxes, and Submit Buttons:

```css
/* Light Mode */
border: 2px solid #231F1D !important;
box-shadow: 5px 5px 0px #231F1D !important;
border-radius: 2px !important;
background: #FFFFFF !important;
transition: transform 0.15s ease, box-shadow 0.15s ease !important;

/* Interactive Hover Lift */
&:hover {
  transform: translate(-2px, -2px) !important;
  box-shadow: 7px 7px 0px #231F1D !important;
}

/* Dark Mode */
[data-theme="dark"] & {
  border-color: rgba(255, 255, 255, 0.22) !important;
  box-shadow: 5px 5px 0px #000000 !important;
  background: #1A1715 !important;
}
[data-theme="dark"] &:hover {
  box-shadow: 7px 7px 0px #000000 !important;
}
```

### 4.2 Featured Image Frame (Zero Overflow Architecture)
Featured images on single articles and landing pages must **never overflow horizontally**:
- Container: `max-width: 100% !important; width: 100% !important; box-sizing: border-box !important; overflow: hidden !important;`
- Frame: Tactile Box UI with 6px internal padding.
- Image: `width: 100% !important; max-width: 100% !important; height: auto !important; max-height: 520px !important; object-fit: cover !important; display: block !important;`
- Caption: Monospace archival archive stamp `[PHOTO ARCHIVE]` right-aligned.

### 4.3 Vintage Broadsheet Byline Strip
- Positioned immediately beneath the Second Title (Deck) and above the Featured Image.
- Top and bottom rules: `border-top: 2px solid #231F1D; border-bottom: 1px solid #231F1D;`.
- Left Cluster: `SPECIAL DESPATCH · BY [AUTHOR] · [DATE] · [READING TIME]`.
- Right Cluster:
  - Applaud / Like Button with live count (`♥ 12`).
  - Minimalist Broadsheet Wire Shares: `SHARE: WA / 𝕏 / IN / LINK`.

### 4.4 Commentary Form (`comments.php`)
- Follows **shadcn/ui** minimalist dark aesthetics.
- Card wrapper `#respond` uses the Tactile Box UI.
- Inputs (`.editorial-comment-input`) and textarea (`.editorial-comment-textarea`):
  - Dark mode background: `#141210` with subtle border `rgba(255, 255, 255, 0.2)`.
  - Focus state: savannah gold ring (`border-color: #FBBF24; box-shadow: 0 0 0 2px rgba(251, 191, 36, 0.2)`).
  - Submit Button: Tactile Box UI with solid 4px offset shadow (`Post Commentary →`).

### 4.5 Floating WhatsApp Wire Pill
- Fixed to bottom right, dismissed with a 14-day expiry.
- Styling:
  ```css
  background: rgba(18, 17, 16, 0.82) !important;
  backdrop-filter: blur(18px) saturate(180%) !important;
  border: 1px solid rgba(255, 255, 255, 0.16) !important;
  border-radius: 8px !important;
  box-shadow: 0 16px 40px rgba(0, 0, 0, 0.55) !important;
  ```
- Action button uses translucent white background (`rgba(255, 255, 255, 0.1)`), zero green blocks.

### 4.6 Floating Broadsheet Scroll-to-Top Button (`#magafrique-scroll-top`)
- Fixed to bottom-right (`bottom: 24px; right: 24px;` on desktop; `bottom: calc(68px + env(safe-area-inset-bottom, 0px)); right: 16px;` on mobile above the docked `.vintage-bottom-nav`), flipping cleanly to `left` in RTL (`[dir="rtl"]`) mode.
- Uses the **Tactile Box UI** (`2px solid #231F1D` border, `4px 4px 0px #231F1D` offset shadow, warm white `#FFFFFF` surface in light mode; `#1A1715` surface, `rgba(255, 255, 255, 0.22)` border, `#000000` shadow, and `#FBBF24` Savannah Gold hover accent in dark mode).
- Includes an integrated 3px bottom **reading-progress indicator bar** (`#B45309` light / `#FBBF24` dark).
- Reveals smoothly after scrolling past `360px`, respects `prefers-reduced-motion: reduce`, manages `tabindex`/`aria-hidden` for accessibility, and automatically clears the WhatsApp Wire Pill on mobile when active.

### 4.7 First-Time Viewer Welcome Modal (`#magafrique-welcome-modal`) & PWA Splashscreen
- **Engagement-Gated Welcome Modal:** Appears for first-time viewers (and after local cache purge) ONLY after initial reader engagement (scroll `>= 140px`, click/tap, keydown, or `12s` post-load idle) so it never obstructs initial FCP, LCP, or Speed Index.
- Prompts two clean one-tap actions inside a Tactile Box UI modal: **Install PWA App** (native `beforeinstallprompt` or inline iOS/browser guidance) and **Turn On Location** (`navigator.geolocation` for regional bourses and bureau alerts).
- Dismissing sets a **7-day cooldown** (`magafrique_welcome_dismissed_at`), and it **never renders inside an installed PWA app** (`display-mode: standalone/fullscreen/minimal-ui`, `navigator.standalone`, or `android-app://`).
- **Standalone-Only Splashscreen:** `#magafrique-splashscreen` is hidden (`display: none`) on normal browser visits and only displays inside `@media (display-mode: standalone)` installed app launches.
- **Core Web Vitals & Edge Caching (`functions.php`, `header.php`, `inc/onboarding-profile.php`, `inc/ads.php`, `cookie-consent.js`, Cloudflare):** PHP sessions are scoped strictly to interactive/AJAX routes (zero `PHPSESSID` / `no-store` on public reads), Google Translate loads on-demand, Cookie Consent & Breaking Push banners are engagement-gated (zero mobile LCP hijack), Critical Above-the-Fold CSS is inlined while `main.min.css` & `theme-style.min.css` load non-blocking with preload, AdSense script hydrates post-LCP, frontend scripts are deferred & minified (`.min.js`), LCP hero images preload with `fetchpriority="high"` + mobile-tight `sizes`, and Cloudflare Early Hints, 0-RTT, Speed Brain, and anonymous HTML/static Cache Rules are active on the edge.

### 4.8 Seasonal Masthead Ornament (Christmas Santa Cap)
- Controlled by `MAGAZINEAFRIQUE_XMAS_CAP` (`true` during the holiday season, filterable via `magazineafrique_show_xmas_cap`) and rendered by `magazineafrique_render_logo_xmas_cap($context)` inside `.ma-logo-stage` across the Header Masthead (`header.php`), Broadsheet Index Drawer (`header.php`), and Footer Masthead (`footer.php`).
- Uses a crisp inline vector SVG with unique per-context gradient IDs (warm editorial crimson `#B91C1C → #DC2626 → #881317`, plush ivory fur cuff `#FFFDF9`, soft pom-pom, and subtle dark-alpha definition strokes so it reads cleanly in both Light `#F6F1E8` and Dark `#0E0D0C` modes).
- Anchored using percentage coordinates directly onto the capital **"M"** of `Magazine` inside the logo's natural transparent headroom (`topY = 42.5%`), scaling proportionally across desktop, tablet, and compact mobile viewports with zero CLS and zero masthead clipping.

---

## 5. Landing Page Architecture (`front-page.php`)

1. **Above-the-Fold Hero & Continental Telegraph:** Single-query 6-post hero grid (`Lead Investigation` + flex-filling `16:9` hero photo + snug byline/CTA + 2-column `Front Desk Dispatches` strip aligned flush at the bottom with the right column's `Continental Telegraph` + `Continental Macro Radar` card — zero empty vertical dead-space) + **Mid-Home Commercial Leaderboard** (`magazineafrique_render_ad_mid_home(1)`).
2. **Business & Enterprise:** Asymmetric Financial Dossier + AfCFTA Bourse Ribbon + Corporate Wire Ledger.
3. **Lifestyle & Living:** Full-width inverted-contrast salon (`#141210` light / `#FAF7F2` dark) with Tactile Postcards.
4. **Gazette Video Broadcasts (YouTube):** 12-playlist selector bar, lazy-loaded widescreen player, live video details card & Broadcast Wire queue hydrated from YouTube's official playlist Atom feeds (30m WP Transient cache + AJAX playlist switcher — displays real active video title, description, publish date, and direct YouTube link with zero dummy text), and Field Shorts shelf.
5. **Entertainment & Sports:** Split Cinema & Music pair + dedicated Sports Arena column.
6. **The Pan-African Archive Vault (History):** Classified historical dossier cards.
7. **Technology & Innovation:** 4-column modern tech grid.
8. **The Continental Series:** Full-bleed **Savannah Ochre brand-tinted band** (`#F5E6D3 → #ECD7BC` sandstone wash with `#92400E` borders & offset shadows in light mode; `#25190F → #1B120B` roasted umber with ochre-gold shadows in dark mode). Displays sub-category & reading time — **never displays `PART I` / `PART II` numbering**.
9. **Health & Longevity:** 3-column medical & longevity research grid.
10. **How-To's & Practical Manuals:** Asymmetric **Field Playbook & Workbook Ledger** (featured drafting blueprint card on the left + numbered horizontal quick-action rows `02`–`04` on the right — visually distinct from Health).
11. **Biography & Changemakers:** Executive portrait gallery.
12. **Education & Society:** 2-column broadsheet knowledge split.
13. **The Afrique Chronicle & Opinion:** 3-column sovereign essays & columnists gallery.
14. **Pan-African Topic Radar** & **The Africa Brief (Circular Notice)**.

### 5.1 Mobile-First Editorial Carousels (`<= 768px`)
To keep the mobile homepage crisp without native horizontal scrollbars:
- **Zero Native Scrollbars:** All mobile carousel tracks suppress native scrollbars (`scrollbar-width: none`, `::-webkit-scrollbar { display: none }`).
- **Interactive Carousel Controls (`.ma-carousel-controls`):** Dynamically mounted beneath each multi-slide track (`initMobileCarousels()` in `reader-engine.js`) with expanding Savannah Ochre/Gold pagination dots, live `01 / 02` counter, and tactile `‹` / `›` slide buttons, synced live with touch-snap swipes and mouse drag.
- **2-Slide Companion Carousels** (`92%` width, `scroll-snap-stop: always`): Hero, Business (`AfCFTA Dossier` ⇄ `Corporate Wire`), YouTube (`Video Player` ⇄ `Broadcast Wire`), and How-To (`Field Playbook` ⇄ `Workbook Ledger`).
- **Multi-Card Carousels** (`88%` / `80%` / `74%` width): Entertainment & Sports (3-slide deck), Lifestyle, Series, History Vault, Technology, Health, Biography, Education, Chronicle & Opinion, and Field Shorts.

---

## 6. WordPress Admin Architecture (Sovereign Broadsheet Admin Theme)

### 6.1 Dedicated Sovereign Broadsheet Admin Theme (`admin-theme/`)
- **100% Unified with the Buy Ad Space Design System:** Implemented as a dedicated modular Admin Theme (`admin-theme/admin-theme.php` + `admin-theme/sovereign-admin.css`) and registered as the default WordPress Admin Color Scheme (`magazineafrique_sovereign`).
- **Warm Espresso Broadsheet Palette:** Deep Obsidian canvas (`#0E0D0C`), Warm Espresso chrome/topbar/sidebar/filter strips (`#13110F`), Signature Broadsheet Charcoal cards (`#171513`), Warm Inset inputs & matrices (`#11100F` / `#141210`), Warm Umber hover lift (`#1F1C19`), Warm Newsprint Ivory ink (`#FAF7F2`), Savannah Ochre (`#D97706`), Savannah Gold (`#FBBF24`), Emerald Verified (`#34D399`), and crisp `4px` architectural radii across every component.
- **Editorial Typography Pair:** `Newsreader` (800 serif) for all admin mastheads, panel titles, card headings, and Gutenberg post titles; `Geist Mono` for kickers, badges, tabs, buttons, KPI numbers, table headers, filter pills, pagination, and footer.
- **Single Unified Brand Header (`#wpadminbar`):** Fixed `48px` `#13110F` command strip spanning full width (`display: flex; justify-content: space-between;`) with `#wp-admin-bar-site-name` aligned flush with the `224px` sidebar (`60px` folded), styled WP 7.1.5 Command Palette (`Ctrl+K`) + `+ New` on the left, and `Geist Mono` action pills (`Purge Cache`, `Live Gazette ↗`, `Alerts`) + right-pinned user profile on the right.
- **Calm Editorial Sidebar (`224px` expanded / `60px` folded):** Clean `16px` stroke SVG icons with automatic fallback injection for every menu item, `#D97706` / `#FBBF24` active left border + amber wash, single-pill `#D97706` counters, zero WP active white arrows, zero duplicate branding, and `31px` compact rows fitting inside an `800px` viewport.
- **Full-Width Desktop Monitor Canvas & Responsive Tablet/Mobile Experience:** Removes `1400px` max-width caps on desktop monitors (`20px 28px` breathing margins), syncs the `783px–960px` tablet auto-fold sidebar seam (`60px`), stacks multi-column admin grids below `1080px`, and on mobile (`<= 782px`) renders a crisp off-canvas slide-out menu drawer, horizontally swipeable `.subsubsub` filter rail, iOS-zoom-safe `16px` inputs, and a docked **5-action Mobile Bottom Quick-Nav Bar** (`Desk`, `Posts`, `+ New` ochre pill, `Push`, `Menu`) with `env(safe-area-inset-bottom)` notch padding (auto-hidden inside fullscreen Gutenberg).
- **Clean Toolbars, Filter Strips, Dropdowns & Single-Layer Pagination:** `.subsubsub` strips literal `|` pipes & parentheses and tucks stray Yoast counts inside pill links; `.tablenav` renders as a unified `#13110F` toolbar strip with Savannah Gold-chevron `<select>` dropdowns, icon-prefixed command search, and single-layer pagination controls (`« ‹ [1] of 30 › »`) with zero nested double boxes.

### 6.2 Zero-Gap Submenu Hover Architecture
- Top-level menu items must have an invisible hover bridge (`::after` with `right: -10px; width: 18px; border: none;`) to prevent the cursor from dropping.
- Flyout submenus overlap the `224px` sidebar by 4px (`left: 220px !important;`, or `left: 56px !important;` when folded), completely eliminating dead-air gaps.
- Flyout submenus use dark charcoal `#171513` with `border: 1px solid rgba(255, 255, 255, 0.16) !important`.
- **Zero WordPress / Yoast Blue:** Hover and active states use neutral translucent highlights (`rgba(255, 255, 255, 0.08)`) and Savannah Gold (`#FBBF24`), never `#2271b1` or royal blue.

### 6.3 Full WP-Admin Dark System & Third-Party Plugin Collision Shield
- **Unified Surfaces & Controls:** All WP List Tables, Quick/Bulk Edit rows, Settings `.form-table` & `.nav-tab-wrapper` tabs, Plugins directory/cards, Users card/table views, Themes, Menus, Widgets, Site Health, Media Modals, Classic Editor, and Block Editor (Gutenberg) chrome use unified warm obsidian surfaces (`#111215` / `#16181D`) and **Savannah Ochre / Gold (`#D97706` / `#FBBF24`)** primary buttons, focus rings, custom checkboxes, radios, selects, and active pills — zero legacy `#2D81FF` blue.
- **Zero White/Black Collisions:** Dedicated dark-mode overrides neutralize white backgrounds across Yoast SEO (`.yst-root` / Tailwind `bg-white`), Google Site Kit, Mailchimp for WP (`#mc4wp-admin`), GoSMTP (`.gosmtp-wrap`), Gutenberg Inspector sidebar (Post/Block tabs, `.components-search-control` wrappers, checkbox/taxonomy labels, gold links, single checkmarks, tag tokens, modals), Gutenberg writing canvas (`.editor-styles-wrapper`), and rogue inline `background: #fff` plugin surfaces while guaranteeing readable light ink (`#FAF7F2` / `#D6CEC3`).
- **Branded Admin Footer:** WordPress core footer credit is replaced via `admin_footer_text` / `update_footer` with `MAGAZINE AFRIQUE EDITORIAL CONSOLE` and `MGA Theme vX.Y.Z`.

### 6.4 MGA Progressive Web App, Push Notifications & Sitemap Indexing Console (`inc/push-notifications.php`, `inc/seo.php`)
- **PWA Identity & Control Desk (`inc/pwa.php`, `manifest.json`, `inc/seo.php`):** Official app name **`MGA`**, description **`Breaking News`**, served dynamically at `/manifest.json` (with `launch_handler`, adaptive light/dark `theme-color`, full 16–512px iOS/Android/maskable icons, and narrow/wide Chrome Rich Install screenshots) alongside `WebApplication` JSON-LD schema and a branded `1200×630` `og-share-card.png` fallback. Manageable live in **Gazette Desk → PWA & SEO Identity** (`magazineafrique-pwa-seo`) with Media Library icon/OG overrides, live iOS/SERP/Social previews, and a Yoast SEO duplicate-meta guard.
- **Native Web Push Engine:** Pure PHP 8+ OpenSSL implementation of RFC 8292 (VAPID P-256 ES256) and RFC 8291 (`aes128gcm`) supporting iOS 16.4+ Safari Home Screen PWAs (APNs) and Android Chrome/Edge (FCM).
- **Admin Broadcast Dashboard:** Located at **Gazette Desk → Push Notifications** (`magazineafrique-push`), featuring live iOS/Android lockscreen previews, article quick-fill, audience platform targeting (`all`, `mobile`, `ios`, `android`, `desktop`), per-post publish push toggle, VAPID management, and delivery logs.
- **Automated Sitemap Indexing & Ping Scheduler (`inc/seo.php` & Gazette Desk):** Configurable WP-Cron ping cadence (`15m` / `30m` / `hourly` default / `6h` / `12h` / `daily`) plus instant rate-limited publish pings (5m cooldown) dispatching **IndexNow** (`api.indexnow.org` with virtual `/{key}.txt` verification), **Google WebSub / PubSubHubbub** hubs (`pubsubhubbub.appspot.com`, `superfeedr.com`), and `/news-sitemap.xml` cache warmups, with live telemetry and a 1-click **Ping Search Engines Now** trigger inside **Gazette Desk**.
- **Native Cloudflare R2 Media Offload & CDN Engine (`inc/r2-media.php`):** Pure PHP 8+ AWS Signature V4 S3-compatible R2 client located at **Gazette Desk → Cloudflare R2 Media** (`magazineafrique-r2`). Offloads all new uploads + thumbnails straight to R2, transparently rewrites `wp_get_attachment_url`, `srcset`, Media Library previews, and post content URLs to the R2 Custom Domain, cleans up R2 objects on delete, includes a resumable AJAX batch migrator for existing media, and safely retains local backups until the operator opts in to purge verified local copies.

---

## 7. Monetization Engine & Strategic Ad Inventory

### 7.1 High-RPM Manual Display Architecture (Auto Ads Off)
- **Publisher Client:** `ca-pub-7175564788277515`
- **Unified Responsive Display Unit:** `9866978622` (multi-size programmatic auction across `970×250`, `728×90`, `336×280`, `300×600`, and `300×250` via format hints + `data-full-width-responsive="true"`).
- **Single Script Loader:** `adsbygoogle.js` loads once via `inc/ads.php` (duplicate hardcoded tag removed from `header.php`) and never loads on utility/auth/checkout/404 pages or for paying Club Prestige subscribers.
- **Viewability-First Lazy Hydration:** Above-the-fold / desktop sticky slots fire eagerly; all mid-page, in-article, and pre-footer slots hydrate via `IntersectionObserver` (`rootMargin: '320px 0px'`) and skip hidden responsive containers (`offsetParent === null` or width `< 200px`) to keep Active View viewability `>75%` and attract top-tier CPM bids.
- **Disciplined Page Density (Zero Over-Population):**
  - **Homepage (`front-page.php`):** Zero above-the-fold ads; 2 lazy mid-home leaderboards (post-Hero + post-Sports) + 1 lazy pre-footer leaderboard (**3 total across 14 sections**).
  - **Single Articles (`single.php`):** Zero above-headline clutter; 1 sticky desktop sidebar unit (`vertical, rectangle` — hidden on `<1024px`), **max 3** smartly spaced in-article rectangles (Para 2, Para 6 if `>=7` paras, Para 11 if `>=13` paras — never adjacent to headings or final paragraph), and 1 lazy conclusion unit before Related Dossiers (footer bottom ad suppressed on `single.php` to prevent back-to-back stacking).
  - **Archives & Desks (`archive.php`, `index.php`):** 1 top desk leaderboard + 1 lazy pre-footer leaderboard (**2 total**).
  - **Utility / Conversion Pages (`/subscribe/`, `/advertise/`, `/onboarding/`, `/profile/`, `/notifications/`, `/contact/`, 404):** **0 ads**.
- **Direct Brand Reach Priority & Unfilled Fallback:** Active direct Brand Reach campaigns automatically take precedence over AdSense; the Brand Reach house fallback card only appears if a hydrated AdSense unit returns `unfilled` or is blocked.

### 7.2 Administrator Live Ad Auditing Rule
- `magazineafrique_should_display_ads()` **must always return `true` for administrators and editors** (`current_user_can('edit_posts')`), allowing staff to audit and test live ad inventory at all times.
- Paid non-staff subscribers (`magazineafrique_sub_status === 'active'`) receive a 100% ad-free experience.

---

## 8. Protocol for Future Updates

Whenever a change to the UI, UX, styling, or brand layout is implemented:
1. **Update this file (`BRANDING.md`) first** to reflect the new rule, component, token, or behavior.
2. **Apply the code changes** in `magazineafrique-theme/assets/css/main.css`, `style.css`, `admin-style.css`, and `admin-theme/sovereign-admin.css`.
3. **Bump the theme version** (`MAGAZINEAFRIQUE_VERSION` in `functions.php`, `style.css`, and `sw.js`) to invalidate browser, server, and CDN caches.
4. **Skip zipping** (`magazineafrique-theme.zip` is no longer rebuilt — GitHub Actions deploys directly from `magazineafrique-theme/` on push to `main`).
5. **Commit and push to Git** with a reference to the updated section in `BRANDING.md`.
