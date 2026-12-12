=== DrillNav – Smart Contextual Navigation for Deeply Nested Sites ===
Contributors:      simon61
Tags:              navigation, contextual navigation, drilldown, page hierarchy, multilingual
Requires at least: 6.3
Tested up to:      7.2
Requires PHP:      8.3
Stable tag:        1.9.1
License:           GPL-2.0-or-later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Smart drill-down navigation that adapts to the current page – perfect for deeply nested WordPress sites with many hierarchy levels.

== Description ==

**Visitors get lost in deep page hierarchies.** Standard WordPress navigation shows every page at once – overwhelming on sites with hundreds of nested pages. DrillNav solves this with a contextual, drill-down navigation that shows only what's relevant **right now**.

On any page, DrillNav automatically displays:

* The **ancestor path** (where you came from)
* The **current level** (siblings of the active page)
* An expandable **drill-down** into child pages

No configuration required. Place the block, add the shortcode, or drop in the widget – DrillNav does the rest.

= Key Features =

* **Zero configuration** – works out of the box, adapts to any page hierarchy
* **Gutenberg block** with live editor preview and four ready-made block variations in the inserter (five with Pro, which adds Accordion)
* **Shortcode** `[drillnav]` and **sidebar widget** for classic themes
* **Native page builder widgets** – dedicated modules for Elementor, Beaver Builder, and Divi
* **Unlimited depth** – works with any number of hierarchy levels
* **Section navigation** – start the navigation at a specific page or automatically at the current top-level section
* **Hide pages** – exclude individual pages (incl. their sub-pages) via a checkbox in the page editor or an ID list
* **Optional heading** above the navigation, globally or per block/shortcode
* **Blog category navigation** with optional post counts
* **Three layouts** – List (default), Horizontal, Accordion (Pro)
* **Style presets** – Default, Compact, Comfortable, Cards (Pro)
* **Mobile hamburger toggle** – optional side-drawer mode for themes without an off-canvas menu
* **Colour scheme presets** – Default (inherits theme), Light, Dark, and Auto (follows OS dark/light preference)
* **RTL support** – full right-to-left layout with mirrored animations and logical CSS properties
* **Admin settings in 6 tabs** – General (incl. Blog & Posts), Appearance & Styling, Behaviour, WooCommerce, Tracking, Advanced
* **Live settings preview** – see colour scheme, layout, and style changes instantly on the Settings page
* **WCAG 2.1 AA accessible** – full keyboard navigation, correct ARIA attributes, automatic focus management after drill-down
* **Blazing fast** – assets load only on pages where the navigation is used; hover-preloading makes drill-down feel instant; 7-day intelligent caching with automatic cache invalidation
* **No jQuery** – pure vanilla JavaScript, no bloat
* **Developer-friendly** – filter hooks, REST API endpoint, CSS custom properties for easy theming
* **Translation ready** – fully internationalised
* **WPML & Polylang compatible** – navigation, cache, and label strings are fully language-aware

= Perfect For =

* Corporate websites with deep service or department hierarchies
* Knowledge bases and documentation sites
* Government and institutional sites
* Large school or university websites
* Any site with more than 3 levels of pages

= Pro Version =

[DrillNav Pro](https://github.com/simurech/drillnav) extends the plugin with powerful advanced features:

**Navigation sources**
* WP nav menu as navigation source – use any classic WordPress menu (including custom links and manual sorting)
* Hybrid menus – combine a WP menu with auto-populated WooCommerce sub-categories
* General hierarchical taxonomy navigation – navigate custom taxonomies on any post type

**WooCommerce**
* Drill-down through product categories (unlimited depth)
* Live product count per category
* Smart empty-category filtering (checks actual stock availability, not just post count)
* Exclude specific categories from the navigation

**Layouts & appearance**
* Accordion layout with lazy-loading deeper levels via REST
* Cards style preset
* Granular CSS overrides (9 custom properties settable globally and per block instance)
* Icon support – assign Dashicons, SVG, or emoji to individual navigation items
* Highlight / Featured badges – mark items with a custom label (e.g. "New", "Sale")
* Custom navigation label per page – use a shorter title in the navigation than on the page
* Off-canvas drawer enhancements – glassmorphism blur, slide-from-right animation
* Arrow icon selector (8 options) and back button icon selector (7 options)
* Fullscreen menu overlay mode

**Behaviour**
* Search / filter – live text filter above navigation items; configurable minimum item threshold
* Configurable mobile breakpoint (default 768 px)
* AJAX content loading – SPA-style page content loading with History API (`pushState`)

**Analytics**
* Event tracking – DataLayer push for Google Tag Manager; configurable event names; per-event toggles for drill-down, back, and accordion interactions

**Support**

= Multilingual Support =

DrillNav works out of the box on multilingual sites built with **WPML** or **Polylang**:

* Navigation tree always reflects the **active language** — pages, categories, and the blog page are automatically resolved to their translated equivalents
* Cache keys are **language-aware**, so each language gets its own cached navigation without interference
* Custom labels configured in **Settings > DrillNav** (Home label, Nav label, Blog label) can be translated via the respective plugin's string translation interface (WPML String Translation / Polylang)
* `get_posts()` queries pass `suppress_filters => false` so multilingual plugins can rewrite queries correctly

No additional configuration is required — just activate WPML or Polylang and DrillNav adapts automatically.

= Accessibility =

DrillNav is built accessibility-first:

* `<nav>` landmark with descriptive `aria-label`
* `aria-expanded` on expandable items, updated in real time
* `aria-current="page"` on the active item
* Keyboard focus automatically placed on the back button after each drill-down
* Escape key closes the current drill-down level
* Full `Tab`/`Shift+Tab` navigation without traps
* Visible `:focus-visible` styles (WCAG 1.4.11 compliant contrast)
* Respects `prefers-reduced-motion`

= Developer Hooks =

```php
// Filter the navigation items before rendering
add_filter( 'drillnav_nav_items', function( $data, $args ) {
    return $data;
}, 10, 2 );

// Filter the resolved page context
add_filter( 'drillnav_current_context', function( $context ) {
    return $context;
} );

// Add CSS classes to a navigation item's <li>
add_filter( 'drillnav_item_classes', function( $classes, $item, $layout ) {
    if ( $item['is_current'] ) {
        $classes[] = 'my-active-item';
    }
    return $classes;
}, 10, 3 );

// Add HTML attributes to a navigation item's <a>
add_filter( 'drillnav_item_attrs', function( $attrs, $item, $layout ) {
    $attrs['data-post-id'] = $item['id'];
    return $attrs;
}, 10, 3 );

// Change the HTML tag of the navigation heading (default: h2)
add_filter( 'drillnav_title_tag', function( $tag ) {
    return 'h3';
} );

// Adjust cache duration (default: 7 days)
add_filter( 'drillnav_cache_duration', function( $seconds ) {
    return WEEK_IN_SECONDS * 2;
} );
```

REST API: `GET /wp-json/drillnav/v1/children?post_id=123&post_type=page`

= Privacy =

The free version of DrillNav does not collect or transmit any personal data and makes no external connections. Fully GDPR-compliant.

= External Services =

This plugin uses **Freemius**, a third-party platform for managing licenses, subscriptions, and plugin updates for the Pro version.

During plugin activation, you can opt-in to data sharing with Freemius. Basic information about your website (WordPress version, PHP version, active plugins) is transmitted to Freemius to enable license validation and usage analysis. **Opt-in is completely optional.** All free core features work without opt-in.

* Freemius Privacy Policy: https://freemius.com/privacy/
* Freemius Terms of Service: https://freemius.com/terms/

No data is sent to Freemius if you skip or decline the opt-in during activation.

== Installation ==

1. Upload the `drillnav-drilldown-navigation` folder to `/wp-content/plugins/`.
2. Activate the plugin in **Plugins > Installed Plugins**.
3. You'll see a brief notice with the three ways to use DrillNav:

**Option A – Gutenberg Block (recommended)**
Open any page in the block editor, search for **DrillNav**, and insert the block. A live preview appears immediately.

**Option B – Shortcode**
Add `[drillnav]` anywhere in a page, post, or widget area.

Available attributes:
`[drillnav depth="3" show_home="yes" home_label="Start" mobile_toggle="yes"]`

**Option C – Sidebar Widget**
Go to **Appearance > Widgets**, find **DrillNav – Contextual Navigation**, and drag it to any sidebar.

That's it. DrillNav automatically detects the page hierarchy and renders the correct navigation.

== Frequently Asked Questions ==

= Does it work with WPML or Polylang? =

Yes. DrillNav 1.1.0+ includes built-in WPML and Polylang compatibility. The navigation tree, cache keys, and blog page detection are all language-aware. Custom label strings (Home, Nav, Blog) registered in **Settings > DrillNav** can be translated via WPML String Translation or Polylang's string translation interface. No extra configuration is needed — just activate your multilingual plugin and DrillNav adapts automatically.

= Does this work with WooCommerce product categories? =

WooCommerce product category navigation is available in [DrillNav Pro](https://github.com/simurech/drillnav). The free version supports all hierarchical WordPress post types (Pages, and any custom post type with `hierarchical => true`).

= Does it work with my theme? =

Yes. DrillNav uses semantic HTML and CSS custom properties (`--drillnav-color-*`, `--drillnav-font-*`, etc.), making it easy to match any theme's design. You can also disable the plugin's CSS entirely in **Settings > DrillNav** and supply your own styles.

= My pages are flat (no hierarchy). Will this work? =

DrillNav is designed for hierarchical page structures. On pages without a parent/child relationship, it will show all top-level pages. For best results, make sure your pages have parent pages set in WordPress.

= How do I control which page types are used? =

In **Settings > DrillNav**, under **Post types**, select all hierarchical post types you want the navigation to respond to (e.g. Pages, a custom `services` post type, etc.).

= How do I customise the appearance? =

Override any CSS custom property in your theme's stylesheet:

```css
.drillnav {
    --drillnav-color-current-bg: #e8f4ff;
    --drillnav-color-link: #0073aa;
    --drillnav-transition-speed: 150ms;
}
```

= Is the navigation accessible for keyboard and screen reader users? =

Yes. DrillNav was built with WCAG 2.1 AA compliance from the start. All interactive elements are reachable by keyboard, ARIA states are updated dynamically, and focus is managed correctly during drill-down interactions.

= Does the plugin add any database tables? =

No. DrillNav uses standard WordPress options and transients – no custom database tables.

= Will it slow down my site? =

No. Assets are loaded only on pages where DrillNav is placed. Navigation data is cached for 7 days and automatically invalidated when pages change. The JavaScript is pure vanilla (no jQuery), weighing in at under 5 KB minified.

= Can I use multiple instances on one page? =

Yes. Each DrillNav block, shortcode, or widget instance is fully independent.

== Screenshots ==

1. Contextual sidebar navigation on a deeply nested page – only the current level, with a back link to the parent
2. One level deeper: the navigation follows the visitor and always shows the relevant section
3. Layouts and styles: List, Horizontal, Dark colour scheme and Cards (Pro)
4. Accordion layout (Pro) with the path to the current page expanded automatically
5. Optional mobile drawer with heading and keyboard-accessible focus handling
6. Settings page with live preview

== Changelog ==

= 1.9.1 =
* Fix: Code-quality annotations and translator comments are kept in the generated free version.
* Changed: Plugin and author links point to the English pages on pulacha-labs.ch.
* Changed: The readme now states the number of block variations in the free version (four) and in Pro (five).

= 1.9.0 =
* Changed: The free version no longer contains code for Pro features; Pro features ship only with DrillNav Pro.
* Changed: Pro options are no longer shown as locked fields in the free version; a short note points to DrillNav Pro instead.

= 1.8.3 =
* Changed: Tested with WordPress 7.2.

= 1.8.2 =
* Fix: Accordion sub-levels no longer show list bullets in themes without a CSS reset
* Fix: Mobile drawer text stays readable when the navigation is placed in a dark header
* Fix: Mobile drawer with the "Auto" colour scheme now uses the dark background in dark mode

= 1.8.1 =
* Fix: Hidden pages now respect the current language on multilingual sites (WPML/Polylang)
* Maintenance: Code standards compliance for the WordPress.org Plugin Check

= 1.8.0 =
* New: Section navigation – start the navigation at a specific page or automatically at the current top-level section (setting, block option, shortcode `root`)
* New: Hide pages from the navigation, including their sub-pages – via a "DrillNav" box in the page editor or a list of page IDs (setting, block option, shortcode `exclude`)
* New: Optional heading above the navigation (setting, block option, shortcode `title`)
* New: Post counts next to blog category names (optional)
* New (Pro): Custom navigation label per page
* New: Filter `drillnav_title_tag` to change the heading tag
* Improvement: Changes to icons, badges and labels in the page editor are visible immediately

= 1.7.9 =
* Fix: Block settings for colours, spacing, typography, alignment and additional CSS classes are now applied on the frontend
* Fix: Accordion layout showed no expand arrow
* Fix: Page titles with dashes or apostrophes showed HTML entities after drilling down
* Fix: Drill-down and AJAX content loading now work with plain permalinks
* Fix: Drill-down with a navigation menu as source (Pro) showed the wrong sub-items; the current menu item is now highlighted in the accordion
* Fix: Failed requests now fall back to opening the page instead of doing nothing
* Fix: The back button no longer includes product counts in its label
* Security: Stricter validation of custom style values (max width, colours, spacing)
* Security: Only public hierarchical post types can be used as navigation source
* Security: Password-protected content is no longer returned by AJAX content loading (Pro)
* Improvement: Accordion tree is cached once for all pages instead of per page
* Improvement: The navigation cache is no longer cleared when saving drafts or uploading media
* Improvement: In block themes, the navigation styles load in the page head (no flash of unstyled content)
* Improvement: Faster sub-item loading for taxonomies
* Accessibility: The mobile drawer keeps keyboard focus inside while open and is announced as a dialog
* Pro: Pro features now require an active licence or trial

= 1.7.8 =
* Update: Minimum PHP version raised to 8.3 (older PHP versions no longer receive security fixes)

= 1.7.7 =
* Fix: Simplified the Freemius SDK loading so the SDK version is detected correctly

= 1.7.6 =
* Update: Updated Freemius SDK to the latest version

= 1.7.5 =
* Update: Confirmed compatibility with WordPress 7.1

= 1.7.4 =
* Fix: The settings page live preview let "Accordion" and "Cards" (Pro layout/style options) be selected and previewed without an active Pro license; those options are now disabled for free installs, matching the frontend
* Fix: The live preview did not update for several appearance/behavior settings (multiple back buttons, search filter, expand/back icons); the preview now reflects all of these instantly

= 1.7.3 =
* Fix: Sub-page detection in the list/horizontal layout was broken – navigation items never showed the expand arrow or a working drill-down, even when a page had children
* Fix: Coding standards cleanup in the Beaver Builder module template

= 1.7.2 =
* Update: Freemius SDK updated to 2.13.4

= 1.7.1 =
* Update: Freemius SDK updated to 2.13.3

= 1.7.0 =
* New: WooCommerce display settings (Pro) – the previously hardcoded category display behaviour is now configurable in Settings → DrillNav → WooCommerce
* New: Shop root label setting (Pro), translatable via WPML String Translation / Polylang
* New: "Hide empty categories" toggle (Pro) – disable the stock-availability check on very large shops to speed up uncached page loads
* New: "Show Uncategorized" toggle (Pro)
* New: Product counts next to category names (Pro), rendered in server-side and lazily loaded navigation levels
* New: Exclude specific product categories from the navigation via a checkbox list (Pro)
* Fix: Navigation caches are now flushed automatically when plugin settings are saved

= 1.6.4 =
* Fix: Current-page highlighting no longer leaks between sibling pages via shared cache entries – the current flag is now applied at render time
* Fix: Cache is now invalidated when pages are saved via the block editor, the REST API, or WP-CLI (previously only classic admin saves triggered a flush)
* Fix: Cache invalidation now also runs when categories, tags, or other public taxonomy terms are created, edited, or deleted, and when navigation menus are saved
* Fix: Cache flushing now works reliably on hosts with a persistent object cache (Redis/Memcached) via a cache generation number
* Fix: Drill-down expand now works for blog categories, product categories, and custom taxonomy terms – the /children REST endpoint accepts hierarchical taxonomies
* Fix: Frontend no longer sends a REST nonce to the public endpoints; expired nonces baked into page-cached HTML caused 403 errors on drill-down
* Fix: Blog, taxonomy, and WooCommerce navigation context is now detected on archives and single posts (the context filter previously only ran for hierarchical post types)
* Fix: Expand/back icon selection, mobile breakpoint, fullscreen toggle type, drawer position/effect, and search filter minimum items now reach the frontend template (previously always defaults)
* Fix: Icons and badges now also render on drill-down levels loaded via REST, using the configured arrow icons
* Fix: Implemented the documented drillnav_cache_duration filter
* Fix: Empty has-children results are now cached correctly (previously re-queried on every request)
* Fix: Widget settings form now offers the post type selection it already saved
* Performance: Child pages are checked for grandchildren with a single batch query instead of one query per item
* Performance: Dashicons are only enqueued on pages that actually render a navigation (Pro)
* Performance: Plugin activation and uninstall no longer flush the entire site object cache
* Security: The /content REST endpoint (AJAX content loading) is only registered when Pro is active
* Security: Onboarding notice and its dismiss handler now require the manage_options capability
* Cache is automatically cleared once after updating to this version

= 1.6.3 =
* Fix: Replace raw inline script with wp_enqueue_script() for onboarding notice dismiss handler
* Fix: REST /children endpoint now rejects non-public post types
* Fix: Replace Freemius license-check calls with is__premium_only() throughout; add @fs_premium_only annotation for Pro-only files

= 1.6.2 =
* Fix: Suppress back button when the back target is the current page (home page with show_home enabled)
* New: Expand arrow icon selector (Pro) – choose from 8 predefined symbols
* New: Back button icon selector (Pro) – choose from 7 predefined symbols
* New: Configurable mobile breakpoint (Pro) – override the default 768 px threshold
* New: Fullscreen overlay mobile menu type (Pro) – alternative to the side drawer
* New: Search / filter min-items threshold – only show search bar when item count meets the minimum
* New: Drawer position "right" replaces "top"; slide-from-right animation added
* Update: Admin settings layout overhauled – sticky live preview panel, Quick Start card in General tab
* Update: Expand button now has a thin separator line from the item link
* Update: Mega layout removed (reserved for a future release)
* Update: Drawer logo URL removed
* Fix: Block variation names now include "DrillNav – " prefix for easier discovery in the inserter

= 1.6.1 =
* Fix: Fatal error on activation — class-item-meta.php renamed to match PSR-4 autoloader convention (class-itemmeta.php)

= 1.6.0 =
* New: Auto colour scheme – follows OS light/dark preference automatically via `prefers-color-scheme`
* New: Admin settings reorganised into 7 tabs (General, Appearance & Styling, Behaviour, Blog, WooCommerce, Advanced, Tracking)
* New: Native page builder widgets – dedicated modules for Elementor, Beaver Builder, and Divi
* New: WP nav menu as navigation source (Pro) – use any classic WordPress menu as the drill-down tree
* New: Hybrid menus (Pro) – combine a WP menu with auto-populated WooCommerce sub-categories
* New: General hierarchical taxonomy navigation (Pro) – navigate any custom hierarchical taxonomy on any post type
* New: AJAX content loading (Pro) – SPA-style page content loading with History API `pushState`; back/forward navigation preserved
* New: Analytics & Event Tracking (Pro) – DataLayer push for Google Tag Manager; configurable event names; per-event toggles
* New: Icon support (Pro) – assign Dashicons, SVG, or emoji to individual navigation items
* New: Highlight / Featured badges (Pro) – mark items with a custom badge label
* New: Off-canvas drawer enhancements (Pro) – glassmorphism blur, custom logo integration, top-slide animation

= 1.5.0 =
* New: Search/Filter (Pro) – live text filter above navigation items; debounced input hides non-matching items instantly; resets automatically on drill-down and back
* New: Lazy-loading Accordion (Pro) – accordion renders only the first level server-side; deeper levels are fetched via REST on expand; hover-preloading reduces perceived latency

= 1.4.0 =
* New: RTL support – logical CSS properties and mirrored slide animations for right-to-left layouts
* New: Block variations – five ready-made variations in the block inserter (Horizontal, Compact, Dark, Accordion Pro, Mega Pro)
* New: Item filter hooks – `drillnav_item_classes` and `drillnav_item_attrs` for per-item customisation
* New: Hover-preloading – children fetched on hover so drill-down clicks feel instant
* New: Live preview on the Settings page – colour scheme, layout, style preset, and custom CSS changes appear instantly
* New: Global settings for mobile toggle and all nine Pro CSS custom properties (previously only settable per block instance)
* Fix: Theme CSS compatibility – navigation links no longer inherit `text-decoration` from themes like Astra

= 1.3.0 =
* New: Layout option – Horizontal (Free), Accordion (Pro), Mega/CSS-Grid (Pro)
* New: Accordion layout server-side renders the full page tree with JS-powered expand/collapse
* New: Keyboard navigation – Escape closes the active accordion level

= 1.2.0 =
* New: Style presets – Compact, Comfortable, Cards (Pro)
* New: Nine granular Pro styling options via CSS custom properties (font size, padding, colours, border radius, transition speed)

= 1.1.0 =
* New: WPML compatibility – navigation, cache keys, and blog page detection are now language-aware
* New: Polylang compatibility – same language-aware behaviour via Polylang API
* New: Filter hook `drillnav_language` – return the active language code for custom integrations
* New: Filter hook `drillnav_translate_post_id` – translate a post ID to the current language
* New: Filter hook `drillnav_translate_string` – translate custom label strings (home_label, nav_label, blog_label)
* New: Custom labels registered with WPML String Translation and Polylang string translation
* Fix: `get_posts()` calls now pass `suppress_filters => false` so multilingual plugins can filter results correctly

= 1.0.1 =
* Fix: Escaped integer output in admin number field to satisfy WordPress coding standards
* Update: Freemius premium slug updated to `drillnav-drilldown-navigation-pro`
* Update: Freemius premium suffix changed to `(Pro)`

= 1.0.0 =
* Initial release
* Gutenberg block with live ServerSideRender preview in the editor
* Shortcode `[drillnav]` with depth, show_home, home_label, post_type, mobile_toggle attributes
* Sidebar widget
* Blog / Posts integration: category hierarchy, single post context, tag archives
* Mobile hamburger toggle: optional side-drawer mode (shortcode/block attribute)
* Colour scheme presets: Default, Light, Dark – fully customisable via CSS custom properties
* Block/shortcode settings override global plugin settings per instance
* WCAG 2.1 AA accessible: ARIA attributes, keyboard focus management, Escape key support
* 7-day transient caching with automatic invalidation on post save/delete
* REST API endpoint `GET /wp-json/drillnav/v1/children`
* Freemius integration for Pro licence management
* WooCommerce Pro integration (inactive without valid licence)
* Translation-ready with .pot file
* WordPress Coding Standards compliant

== Upgrade Notice ==

= 1.9.1 =
Maintenance release without functional changes.

= 1.9.0 =
The free version now contains only free features. Settings, shortcodes and blocks keep working.

= 1.8.2 =
Display fixes for the accordion layout and the mobile drawer.

= 1.8.1 =
Maintenance release: language-aware page hiding and code standards compliance.

= 1.8.0 =
New: section navigation, hiding pages from the navigation, optional heading and blog post counts.

= 1.7.9 =
Bugfix, security and performance release: block style settings now work on the frontend, accordion arrows are back and special characters in titles display correctly.

= 1.7.8 =
Requires PHP 8.3 or higher. Sites on older PHP versions keep the current version until PHP is updated.

= 1.7.7 =
Maintenance release: simplified Freemius SDK loading, no functional changes.

= 1.7.6 =
Updated Freemius SDK to the latest version.

= 1.7.5 =
Maintenance release: confirmed compatibility with WordPress 7.1, no functional changes.

= 1.7.4 =
Settings page fix: the live preview no longer previews Pro-only options without a license and now updates for all appearance/behavior settings.

= 1.7.3 =
Recommended update: fixes broken sub-page drill-down in the list/horizontal layout.

= 1.7.1 =
Maintenance release: updated Freemius SDK, no functional changes.

= 1.7.0 =
No upgrade steps required. New WooCommerce display settings default to the previous behaviour.

= 1.6.4 =
No upgrade steps required. The navigation cache is cleared automatically once after the update.

= 1.6.3 =
No upgrade steps required.

= 1.6.2 =
No upgrade steps required. The drawer_position "top" value is replaced by "right" — if you had "top" saved, it will reset to "left" on next save.

= 1.6.1 =
No upgrade steps required.

= 1.6.0 =
No upgrade steps required. All new features are disabled by default; enable them in Settings → DrillNav.

= 1.5.0 =
No upgrade steps required. New Pro features (Search/Filter, Lazy Accordion) are disabled by default.

= 1.4.0 =
No upgrade steps required. Global settings for `mobile_toggle` and custom CSS properties are now available in Settings > DrillNav.

= 1.1.0 =
No upgrade steps required. Cache is automatically cleared on upgrade.

= 1.0.1 =
No upgrade steps required.

= 1.0.0 =
Initial release. No upgrade steps required.
