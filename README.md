<p align="center">
  <img src=".wordpress-org/banner-1544x500.png" alt="DrillNav" width="100%">
</p>

<h1 align="center">DrillNav – Smart Contextual Navigation for Deeply Nested Sites</h1>

<p align="center">
  <strong>Contextual drill-down navigation that adapts to the current page – built for deeply nested WordPress page structures.</strong>
</p>

<p align="center">
  <a href="https://github.com/simurech/drillnav/releases"><img src="https://img.shields.io/badge/stable-1.9.1-blue.svg" alt="Stable Tag"></a>
  <a href="https://wordpress.org/"><img src="https://img.shields.io/badge/WordPress-6.3%2B-21759b.svg" alt="WordPress 6.3+"></a>
  <a href="https://php.net/"><img src="https://img.shields.io/badge/PHP-8.3%2B-8892be.svg" alt="PHP 8.3+"></a>
  <a href="https://www.gnu.org/licenses/gpl-2.0.html"><img src="https://img.shields.io/badge/License-GPL--2.0--or--later-green.svg" alt="License GPL-2.0-or-later"></a>
</p>

<p align="center">
  <a href="https://github.com/simurech/drillnav/releases/latest">Download</a> ·
  <a href="#features">Features</a> ·
  <a href="#usage">Usage</a> ·
  <a href="#developer-hooks">Developer hooks</a> ·
  <a href="https://pulacha-labs.ch/en/plugins/drillnav/">Plugin page</a>
</p>

---

> [!NOTE]
> The WordPress.org submission is on its way. Until then, download the ZIP from [Releases](https://github.com/simurech/drillnav/releases/latest).

Plugin page with features, screenshots and FAQ: **[pulacha-labs.ch](https://pulacha-labs.ch/en/plugins/drillnav/)** (also [in German](https://pulacha-labs.ch/plugins/drillnav/)).

## Screenshots

<table>
  <tr>
    <td width="33%"><img src=".wordpress-org/screenshot-1.png" alt="Contextual sidebar navigation"></td>
    <td width="33%"><img src=".wordpress-org/screenshot-3.png" alt="Layouts and styles"></td>
    <td width="33%"><img src=".wordpress-org/screenshot-6.png" alt="Settings with live preview"></td>
  </tr>
  <tr>
    <td><sub>Contextual navigation on a deeply nested page – only the current level, with a back link</sub></td>
    <td><sub>Layouts and styles: List, Horizontal, dark colour scheme and Cards (Pro)</sub></td>
    <td><sub>Settings page with live preview</sub></td>
  </tr>
</table>

## What the plugin does

The default WordPress navigation shows every page at once — hard to use on sites with hundreds of nested pages. DrillNav only shows what is **relevant right now**:

- **Ancestor path** — breadcrumb-style navigation back up
- **Current level** — the siblings of the active page
- **Drill-down** — a click opens the child pages, lazy-loaded via the REST API

No manual configuration needed. Place the block, add the shortcode or the widget — DrillNav detects the hierarchy automatically.

## Features

| Feature | Free | Pro |
|---|:---:|:---:|
| Contextual drill-down navigation | ✓ | ✓ |
| Gutenberg block with live preview | ✓ | ✓ |
| Shortcode `[drillnav]` + sidebar widget | ✓ | ✓ |
| List layout | ✓ | ✓ |
| Horizontal layout | ✓ | ✓ |
| Block variations (4 ready-made presets, plus Accordion in Pro) | ✓ | ✓ |
| Style presets: Default, Compact, Comfortable | ✓ | ✓ |
| Colour schemes: Default, Light, Dark, Auto (OS) | ✓ | ✓ |
| Mobile hamburger toggle (side drawer) | ✓ | ✓ |
| RTL support | ✓ | ✓ |
| WPML & Polylang compatibility | ✓ | ✓ |
| Hover preloading (instant drill-down) | ✓ | ✓ |
| Live preview of the settings | ✓ | ✓ |
| Admin settings in 7 organised tabs | ✓ | ✓ |
| Native page builder widgets (Elementor, Beaver Builder, Divi) | ✓ | ✓ |
| WCAG 2.1 AA accessible | ✓ | ✓ |
| Section navigation (start from a page or automatically from the main section) | ✓ | ✓ |
| Hide pages (checkbox in the editor or list of IDs) | ✓ | ✓ |
| Optional heading above the navigation | ✓ | ✓ |
| Post counts in the blog category navigation | ✓ | ✓ |
| Accordion layout (full tree, expandable) | — | ✓ |
| Lazy-loading accordion (deeper levels via REST) | — | ✓ |
| "Cards" style preset | — | ✓ |
| Granular CSS overrides (9 custom properties) | — | ✓ |
| Search/filter within the navigation | — | ✓ |
| Minimum number of items for the search filter | — | ✓ |
| Arrow icon choice (8 options) | — | ✓ |
| Back button icon choice (7 options) | — | ✓ |
| Configurable mobile breakpoint | — | ✓ |
| Fullscreen menu overlay | — | ✓ |
| WP menu as navigation source | — | ✓ |
| Hybrid menus (WP menu + WooCommerce subcategories) | — | ✓ |
| Navigation for any hierarchical taxonomy | — | ✓ |
| AJAX content loading (SPA-like, History API) | — | ✓ |
| WooCommerce product category navigation | — | ✓ |
| Attribute-based product filtering | — | ✓ |
| Icon support (Dashicons, SVG, emoji) | — | ✓ |
| Highlight/featured badges | — | ✓ |
| Custom navigation title per page | — | ✓ |
| Analytics & event tracking (GTM / DataLayer) | — | ✓ |
| Off-canvas drawer: blur, logo, top slide | — | ✓ |

## Requirements

| Component | Minimum | Recommended |
|---|---|---|
| WordPress | 6.3 | Latest version |
| PHP | 8.3 | Latest version |
| WooCommerce (Pro only) | 8.0 | Latest version |

## Installation

1. Download the latest release `.zip` from the [releases page](https://github.com/simurech/drillnav/releases).
2. In WordPress, go to **Plugins → Add New → Upload Plugin** and activate the plugin.

Once it is approved on WordPress.org, you will find it directly under **Plugins → Add New**.

> [!NOTE]
> The GitHub release contains the complete code of the Pro version. Pro features can be tested in a 7-day trial; without a trial or license, the installation behaves like the free version.

**After activation:**
1. Insert the **DrillNav block** in the editor, place `[drillnav]` on a page or drag the widget into a sidebar.
2. Visit any page in the hierarchy — the navigation adapts automatically.
3. Configure global defaults under **Settings → DrillNav**.

## Usage

### Block (recommended)

Search for **DrillNav** in the block inserter. Each instance can be configured individually in the inspector panel. Four block variations are included, with Pro a fifth one:

| Variation | Layout | Description |
|---|---|---|
| DrillNav (default) | List | Standard contextual navigation |
| Horizontal Navigation | Horizontal | Items in a horizontal row |
| Compact List | List | Reduced padding for narrow sidebars |
| Dark Navigation | List | Dark colour scheme |
| DrillNav – Accordion (Pro) | Accordion | Full page tree, expandable |

### Shortcode

```
[drillnav]
```

All attributes are optional and override the global settings for this instance:

| Attribute | Default | Description |
|---|---|---|
| `depth` | `0` | Maximum hierarchy depth (0 = unlimited) |
| `show_home` | `yes` | Show a home link as the first step of the back navigation |
| `home_label` | Site name | Custom label for the home link |
| `post_type` | `page` | Hierarchical post type for the navigation |
| `title` | — | Heading above the navigation |
| `root` | — | Starting page: page ID, `auto` (current main section) or `all` (entire hierarchy) |
| `exclude` | — | Comma-separated page IDs to hide (including their child pages) |
| `layout` | `list` | `list`, `horizontal`, `accordion` (Pro) |
| `style_preset` | `default` | `default`, `compact`, `comfortable`, `cards` (Pro) |
| `mobile_toggle` | `no` | Hamburger icon + side drawer on mobile devices (`yes` / `no`) |
| `max_width` | — | Limit the container width, e.g. `300px` or `60%` |
| `multiple_back_buttons` | `no` | One back button per level passed (`yes` / `no`) |
| `search_filter` | `no` | Enable a live text filter above the navigation items (Pro) |
| `accordion_lazy` | `no` | Lazy-load deeper accordion levels via REST (Pro) |
| `menu_id` | `0` | Use a WP menu as navigation source (Pro) |
| `ajax_content` | `no` | Load page content via AJAX on click (Pro) |
| `content_selector` | `main` | CSS selector for the content container (Pro) |

Example:
```
[drillnav depth="3" layout="horizontal" style_preset="compact" mobile_toggle="yes"]
```

### Widget

Under **Appearance → Widgets**, add the **DrillNav – Contextual Navigation** widget to a sidebar.

## Layouts

### List (Free)
The default layout. Items are stacked vertically; a drill-down replaces the visible list.

### Horizontal (Free)
Items arranged in a row. Works well for headers and sticky bars.

### Accordion (Pro)
The full page tree is rendered on the server, with JS-powered expanding and collapsing. With lazy loading enabled (Pro), deeper levels are only loaded via REST when they are expanded.

## Developer hooks

```php
// Filter the complete navigation data before rendering
add_filter( 'drillnav_nav_items', function( $data, $args ) {
    return $data;
}, 10, 2 );

// Filter the resolved page context
add_filter( 'drillnav_current_context', function( $context ) {
    return $context;
} );

// Filter the list of children of a specific parent
add_filter( 'drillnav_children_items', function( $items, $parent_id, $args ) {
    return $items;
}, 10, 3 );

// Add CSS classes to the <li> of a navigation item
add_filter( 'drillnav_item_classes', function( $classes, $item, $layout ) {
    if ( $item['is_current'] ) {
        $classes[] = 'my-active-item';
    }
    return $classes;
}, 10, 3 );

// Add HTML attributes to the <a> of a navigation item
add_filter( 'drillnav_item_attrs', function( $attrs, $item, $layout ) {
    $attrs['data-post-id'] = $item['id'];
    return $attrs;
}, 10, 3 );

// Change the cache TTL (default: 7 days)
add_filter( 'drillnav_cache_duration', function( $seconds ) {
    return WEEK_IN_SECONDS * 2;
} );
```

**REST API:** `GET /wp-json/drillnav/v1/children?post_id=123&post_type=page`

## CSS custom properties

Override any value in your theme stylesheet:

```css
.drillnav {
    --drillnav-font-size:         1rem;
    --drillnav-color-bg:          transparent;
    --drillnav-color-text:        inherit;
    --drillnav-color-link:        inherit;
    --drillnav-color-current-bg:  rgba(0, 0, 0, 0.06);
    --drillnav-color-btn-hover:   rgba(0, 0, 0, 0.08);
    --drillnav-color-border:      rgba(0, 0, 0, 0.1);
    --drillnav-color-arrow:       rgba(0, 0, 0, 0.4);
    --drillnav-item-padding-y:    0.5rem;
    --drillnav-item-padding-x:    0.75rem;
    --drillnav-border-radius:     4px;
    --drillnav-transition-speed:  200ms;
    --drillnav-max-width:         none;
}
```

Pro users can set all nine properties globally under **Settings → DrillNav → Appearance & Styling** or per block instance in the inspector panel.

## Multilingual sites

DrillNav works out of the box with **WPML** and **Polylang** (since v1.1.0):

- The navigation tree always reflects the active language
- Cache keys are language-aware (each language is cached separately)
- Custom labels (Home, Nav, Blog) register with the string translation interface of the multilingual plugin
- Three filter hooks for custom integrations: `drillnav_language`, `drillnav_translate_post_id`, `drillnav_translate_string`

## RTL support

Full right-to-left layout support (since v1.4.0):

- CSS logical properties throughout (`padding-inline-start`, `inset-inline-start`)
- Slide animations are mirrored under `[dir="rtl"]`
- The mobile side drawer opens from the right in RTL
- Accordion indentation uses `padding-inline-start`

No JavaScript changes needed — RTL is handled entirely in CSS.

## License

**DrillNav** is licensed under the [GNU General Public License v2.0 or later](https://www.gnu.org/licenses/gpl-2.0.html).

Developed by [Pulacha Labs](https://pulacha-labs.ch/en/) · [@simurech](https://github.com/simurech)
