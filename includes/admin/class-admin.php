<?php
/**
 * Admin menu and settings page.
 *
 * @package DrillNav
 */

namespace DrillNav\Admin;

defined( 'ABSPATH' ) || exit;

use DrillNav\Cache;
use DrillNav\Loader;
use DrillNav\Settings;

/**
 * Registers the admin menu, settings page, and admin-only AJAX handlers.
 */
class Admin {

	public function __construct(
		private readonly Settings $settings,
		private readonly Cache    $cache
	) {}

	/**
	 * Registers all admin hooks.
	 *
	 * @param Loader $loader
	 */
	public function register( Loader $loader ): void {
		$loader->add_action( 'admin_menu',                        array( $this, 'add_menu_page' ) );
		$loader->add_action( 'admin_init',                        array( $this, 'register_settings' ) );
		$loader->add_action( 'admin_enqueue_scripts',             array( $this, 'enqueue_assets' ) );
		$loader->add_action( 'admin_enqueue_scripts',             array( $this, 'enqueue_onboarding_script' ) );
		$loader->add_action( 'wp_ajax_drillnav_clear_cache',      array( $this, 'ajax_clear_cache' ) );
		$loader->add_action( 'admin_notices',                     array( $this, 'onboarding_notice' ) );
		$loader->add_action( 'wp_ajax_drillnav_dismiss_onboard',  array( $this, 'ajax_dismiss_onboarding' ) );

		// Note: cache-invalidation hooks (save_post etc.) are registered in
		// Plugin::init_components so they also run outside wp-admin (REST, CLI).
	}

	/** Adds the DrillNav settings page under the Settings menu. */
	public function add_menu_page(): void {
		$hook = add_options_page(
			__( 'DrillNav Settings', 'drillnav-drilldown-navigation' ),
			__( 'DrillNav', 'drillnav-drilldown-navigation' ),
			'manage_options',
			'drillnav-drilldown-navigation',
			array( $this, 'render_settings_page' )
		);

		// Hook help tabs to load when this specific page loads.
		if ( $hook ) {
			add_action( "load-{$hook}", array( $this, 'add_help_tabs' ) );
		}
	}

	/**
	 * Adds WordPress contextual help tabs to the settings page.
	 * This is the primary documentation surface – no external docs needed.
	 */
	public function add_help_tabs(): void {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}

		// ---- Tab 1: Getting Started ----
		$screen->add_help_tab(
			array(
				'id'      => 'drillnav-getting-started',
				'title'   => __( 'Getting started', 'drillnav-drilldown-navigation' ),
				'content' =>
					'<h2>' . esc_html__( 'Getting started with DrillNav', 'drillnav-drilldown-navigation' ) . '</h2>' .
					'<p>' . esc_html__( 'DrillNav shows a contextual, drill-down navigation based on the current page\'s position in the site hierarchy. No manual configuration of individual pages is needed – the plugin detects the hierarchy automatically.', 'drillnav-drilldown-navigation' ) . '</p>' .
					'<h3>' . esc_html__( 'Three ways to place the navigation', 'drillnav-drilldown-navigation' ) . '</h3>' .
					'<ul>' .
					'<li><strong>' . esc_html__( 'Block (recommended):', 'drillnav-drilldown-navigation' ) . '</strong> ' . esc_html__( 'Open a page in the block editor and insert the "DrillNav" block. The Inspector panel (right sidebar) lets you configure depth, home link, animation and more.', 'drillnav-drilldown-navigation' ) . '</li>' .
					'<li><strong>' . esc_html__( 'Shortcode:', 'drillnav-drilldown-navigation' ) . '</strong> ' . esc_html__( 'Add [drillnav] to any page, post, or text widget. Supports attributes: depth, show_home, home_label.', 'drillnav-drilldown-navigation' ) . '</li>' .
					'<li><strong>' . esc_html__( 'Widget:', 'drillnav-drilldown-navigation' ) . '</strong> ' . esc_html__( 'Go to Appearance > Widgets and add "DrillNav – Contextual Navigation" to any sidebar.', 'drillnav-drilldown-navigation' ) . '</li>' .
					'</ul>' .
					'<h3>' . esc_html__( 'Blog / Posts', 'drillnav-drilldown-navigation' ) . '</h3>' .
					'<p>' . esc_html__( 'DrillNav automatically detects blog pages (posts index, category archives, single posts) and shows post categories as the navigation hierarchy. Individual posts appear as leaf items within their category.', 'drillnav-drilldown-navigation' ) . '</p>' .
					'<p>' . esc_html__( 'Tip: set a "Posts page" in Settings > Reading so DrillNav can use its title as the blog root label.', 'drillnav-drilldown-navigation' ) . '</p>',
			)
		);

		// ---- Tab 2: Shortcode Reference ----
		$screen->add_help_tab(
			array(
				'id'      => 'drillnav-shortcode',
				'title'   => __( 'Shortcode reference', 'drillnav-drilldown-navigation' ),
				'content' =>
					'<h2>' . esc_html__( 'Shortcode reference', 'drillnav-drilldown-navigation' ) . '</h2>' .
					'<p><code>[drillnav]</code> — ' . esc_html__( 'renders the contextual navigation using global plugin settings.', 'drillnav-drilldown-navigation' ) . '</p>' .
					'<h3>' . esc_html__( 'Attributes', 'drillnav-drilldown-navigation' ) . '</h3>' .
					'<table class="widefat striped">' .
					'<thead><tr><th>' . esc_html__( 'Attribute', 'drillnav-drilldown-navigation' ) . '</th><th>' . esc_html__( 'Default', 'drillnav-drilldown-navigation' ) . '</th><th>' . esc_html__( 'Description', 'drillnav-drilldown-navigation' ) . '</th></tr></thead>' .
					'<tbody>' .
					'<tr><td><code>depth</code></td><td><code>0</code></td><td>' . esc_html__( 'Maximum number of levels to display. 0 = unlimited.', 'drillnav-drilldown-navigation' ) . '</td></tr>' .
					'<tr><td><code>show_home</code></td><td><code>yes</code></td><td>' . esc_html__( 'Show/hide the home link as the first back-navigation step. Values: yes / no.', 'drillnav-drilldown-navigation' ) . '</td></tr>' .
					'<tr><td><code>home_label</code></td><td>' . esc_html__( 'Site name', 'drillnav-drilldown-navigation' ) . '</td><td>' . esc_html__( 'Custom label for the home link.', 'drillnav-drilldown-navigation' ) . '</td></tr>' .
					'<tr><td><code>post_type</code></td><td><code>page</code></td><td>' . esc_html__( 'Hierarchical post type to navigate (e.g. page, product). Overrides the global setting for this instance only.', 'drillnav-drilldown-navigation' ) . '</td></tr>' .
					'</tbody></table>' .
					'<h3>' . esc_html__( 'Examples', 'drillnav-drilldown-navigation' ) . '</h3>' .
					'<p><code>[drillnav depth="3"]</code><br>' .
					'<code>[drillnav show_home="no" home_label="Start"]</code><br>' .
					'<code>[drillnav post_type="services"]</code></p>',
			)
		);

		// ---- Tab 3: Developer Reference ----
		$screen->add_help_tab(
			array(
				'id'      => 'drillnav-developer',
				'title'   => __( 'Developer reference', 'drillnav-drilldown-navigation' ),
				'content' =>
					'<h2>' . esc_html__( 'Developer reference', 'drillnav-drilldown-navigation' ) . '</h2>' .

					'<h3>' . esc_html__( 'PHP Filter hooks', 'drillnav-drilldown-navigation' ) . '</h3>' .
					'<table class="widefat striped">' .
					'<thead><tr><th>' . esc_html__( 'Hook', 'drillnav-drilldown-navigation' ) . '</th><th>' . esc_html__( 'Arguments', 'drillnav-drilldown-navigation' ) . '</th><th>' . esc_html__( 'Description', 'drillnav-drilldown-navigation' ) . '</th></tr></thead>' .
					'<tbody>' .
					'<tr><td><code>drillnav_nav_items</code></td><td><code>$data, $args</code></td><td>' . esc_html__( 'Filter the complete navigation data array before rendering.', 'drillnav-drilldown-navigation' ) . '</td></tr>' .
					'<tr><td><code>drillnav_current_context</code></td><td><code>$context</code></td><td>' . esc_html__( 'Filter the resolved page context (post_id, ancestors, blog_type, etc.).', 'drillnav-drilldown-navigation' ) . '</td></tr>' .
					'<tr><td><code>drillnav_children_items</code></td><td><code>$items, $parent_id, $args</code></td><td>' . esc_html__( 'Filter the child items before they are cached and returned.', 'drillnav-drilldown-navigation' ) . '</td></tr>' .
					'<tr><td><code>drillnav_cache_duration</code></td><td><code>$seconds</code></td><td>' . esc_html__( 'Adjust the transient TTL (default: WEEK_IN_SECONDS = 604 800).', 'drillnav-drilldown-navigation' ) . '</td></tr>' .
					'<tr><td><code>drillnav_language</code></td><td><code>$lang</code></td><td>' . esc_html__( 'Return the active language code for cache key scoping (used by the WPML/Polylang integration).', 'drillnav-drilldown-navigation' ) . '</td></tr>' .
					'<tr><td><code>drillnav_translate_post_id</code></td><td><code>$post_id, $post_type</code></td><td>' . esc_html__( 'Translate a post ID to its equivalent in the current language (used by the WPML/Polylang integration).', 'drillnav-drilldown-navigation' ) . '</td></tr>' .
					'<tr><td><code>drillnav_translate_string</code></td><td><code>$value, $key</code></td><td>' . esc_html__( 'Translate a user-defined label string (home_label, nav_label, blog_label) to the current language (used by the WPML/Polylang integration).', 'drillnav-drilldown-navigation' ) . '</td></tr>' .
					'<tr><td><code>drillnav_item_classes</code></td><td><code>$classes, $item, $layout</code></td><td>' . esc_html__( 'Filter the CSS class array on each navigation item\'s &lt;li&gt; element. $item contains id, title, url, is_current, has_children.', 'drillnav-drilldown-navigation' ) . '</td></tr>' .
					'<tr><td><code>drillnav_item_attrs</code></td><td><code>$attrs, $item, $layout</code></td><td>' . esc_html__( 'Add or modify HTML attributes on the item\'s &lt;a&gt; element. Return an associative array of attribute name → value pairs.', 'drillnav-drilldown-navigation' ) . '</td></tr>' .
					'</tbody></table>' .

					'<h3>' . esc_html__( 'REST API', 'drillnav-drilldown-navigation' ) . '</h3>' .
					'<p><code>GET /wp-json/drillnav/v1/children?post_id=123&amp;post_type=page</code><br>' .
					esc_html__( 'Returns the direct children of a hierarchical post as a JSON array. Used by the frontend JavaScript for lazy-loading drill-down levels. Also accepts a hierarchical taxonomy slug (e.g. category, product_cat) as post_type together with a term ID to return child terms.', 'drillnav-drilldown-navigation' ) . '</p>' .
					'<p><code>GET /wp-json/drillnav/v1/woo-children?cat_id=5</code> <em>(' . esc_html__( 'Pro', 'drillnav-drilldown-navigation' ) . ')</em><br>' .
					esc_html__( 'Returns direct child product categories as JSON.', 'drillnav-drilldown-navigation' ) . '</p>' .

					'<h3>' . esc_html__( 'CSS Custom Properties', 'drillnav-drilldown-navigation' ) . '</h3>' .
					'<p>' . esc_html__( 'Override any of the following in your theme\'s stylesheet:', 'drillnav-drilldown-navigation' ) . '</p>' .
					'<pre style="background:#f0f0f1;padding:10px;overflow:auto;font-size:12px;">' .
					".drillnav {\n" .
					"  --drillnav-font-size:         1rem;\n" .
					"  --drillnav-color-bg:          transparent;\n" .
					"  --drillnav-color-text:         inherit;\n" .
					"  --drillnav-color-link:         inherit;\n" .
					"  --drillnav-color-current:      currentColor;\n" .
					"  --drillnav-color-current-bg:   rgba(0,0,0,.06);\n" .
					"  --drillnav-color-border:       rgba(0,0,0,.1);\n" .
					"  --drillnav-item-padding-y:     .5rem;\n" .
					"  --drillnav-item-padding-x:     .75rem;\n" .
					"  --drillnav-transition-speed:   200ms;\n" .
					"  --drillnav-border-radius:      4px;\n" .
					"}" .
					'</pre>',
			)
		);

		// Help sidebar with links.
		$screen->set_help_sidebar(
			'<p><strong>' . esc_html__( 'More information', 'drillnav-drilldown-navigation' ) . '</strong></p>' .
			'<p><a href="https://wordpress.org/support/plugin/drillnav-drilldown-navigation/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Support forum', 'drillnav-drilldown-navigation' ) . '</a></p>' .
			'<p><a href="' . esc_url( $this->upgrade_url() ) . '">' . esc_html__( 'Upgrade to Pro', 'drillnav-drilldown-navigation' ) . '</a></p>'
		);
	}

	/** Registers settings sections and fields via the WordPress Settings API. */
	public function register_settings(): void {
		register_setting(
			'drillnav_settings_group',
			'drillnav_settings',
			array(
				'sanitize_callback' => array( $this->settings, 'sanitize' ),
				'default'           => Settings::defaults(),
			)
		);

		// --- General section ---
		add_settings_section(
			'drillnav_general',
			__( 'General', 'drillnav-drilldown-navigation' ),
			'__return_false',
			'drillnav-drilldown-navigation'
		);

		add_settings_field(
			'show_home',
			__( 'Show home link', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_checkbox' ),
			'drillnav-drilldown-navigation',
			'drillnav_general',
			array( 'key' => 'show_home', 'label' => __( 'Include a link to the site home as the first back-navigation step.', 'drillnav-drilldown-navigation' ) )
		);

		add_settings_field(
			'home_label',
			__( 'Home label', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_text' ),
			'drillnav-drilldown-navigation',
			'drillnav_general',
			array( 'key' => 'home_label', 'placeholder' => get_bloginfo( 'name' ), 'help' => __( 'Leave empty to use the site name.', 'drillnav-drilldown-navigation' ) )
		);

		add_settings_field(
			'depth',
			__( 'Max depth', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_number' ),
			'drillnav-drilldown-navigation',
			'drillnav_general',
			array( 'key' => 'depth', 'min' => 0, 'max' => 10, 'help' => __( '0 = unlimited levels.', 'drillnav-drilldown-navigation' ) )
		);

		add_settings_field(
			'root_id',
			__( 'Start from', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_root_page' ),
			'drillnav-drilldown-navigation',
			'drillnav_general',
			array( 'key' => 'root_id', 'help' => __( 'Limit the navigation to one section of the page tree. "Current top-level section" shows only the area the visitor is in.', 'drillnav-drilldown-navigation' ) )
		);

		add_settings_field(
			'exclude_ids',
			__( 'Hide pages', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_id_list' ),
			'drillnav-drilldown-navigation',
			'drillnav_general',
			array(
				'key'         => 'exclude_ids',
				'placeholder' => '12, 34',
				'help'        => __( 'Comma-separated page IDs hidden from the navigation, including their sub-pages. Individual pages can also be hidden via the "DrillNav" box in the page editor.', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'nav_title',
			__( 'Heading', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_text' ),
			'drillnav-drilldown-navigation',
			'drillnav_general',
			array( 'key' => 'nav_title', 'help' => __( 'Optional heading shown above the navigation. Leave empty for no heading.', 'drillnav-drilldown-navigation' ) )
		);

		add_settings_field(
			'post_types',
			__( 'Post types', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_post_types' ),
			'drillnav-drilldown-navigation',
			'drillnav_general',
			array( 'key' => 'post_types', 'help' => __( 'Which hierarchical post types the navigation should respond to. Only post types with parent–child relationships appear here. Regular Posts use a separate blog integration (categories &amp; tags) and are handled automatically.', 'drillnav-drilldown-navigation' ) )
		);

		add_settings_field(
			'nav_label',
			__( 'Navigation ARIA label', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_text' ),
			'drillnav-drilldown-navigation',
			'drillnav_general',
			array(
				'key'         => 'nav_label',
				'placeholder' => __( 'Page navigation', 'drillnav-drilldown-navigation' ),
				'help'        => __( 'Screen readers announce this label when entering the navigation landmark. Leave empty to use the translated default "Page navigation".', 'drillnav-drilldown-navigation' ),
			)
		);

		// --- Appearance section ---
		add_settings_section(
			'drillnav_appearance',
			__( 'Appearance', 'drillnav-drilldown-navigation' ),
			'__return_false',
			'drillnav-drilldown-navigation'
		);

		add_settings_field(
			'max_width',
			__( 'Max width', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_text' ),
			'drillnav-drilldown-navigation',
			'drillnav_appearance',
			array(
				'key'         => 'max_width',
				'placeholder' => __( 'e.g. 300px or 60%', 'drillnav-drilldown-navigation' ),
				'help'        => __( 'Limit the width of the navigation container. Leave empty for full width. Can be overridden per block or shortcode.', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'color_scheme',
			__( 'Colour scheme', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_select' ),
			'drillnav-drilldown-navigation',
			'drillnav_appearance',
			array(
				'key'     => 'color_scheme',
				'options' => array(
					'default' => __( 'Default (inherits theme)', 'drillnav-drilldown-navigation' ),
					'auto'    => __( 'Auto (follows OS light/dark preference)', 'drillnav-drilldown-navigation' ),
					'light'   => __( 'Light (white background)', 'drillnav-drilldown-navigation' ),
					'dark'    => __( 'Dark (dark background)', 'drillnav-drilldown-navigation' ),
				),
				'help'    => __( 'Applies a colour preset to the navigation. "Default" lets the active theme control all colours via CSS custom properties.', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'layout',
			__( 'Layout', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_select' ),
			'drillnav-drilldown-navigation',
			'drillnav_appearance',
			array(
				'key'         => 'layout',
				'options'     => array(
					'list'       => __( 'List (default)', 'drillnav-drilldown-navigation' ),
					'horizontal' => __( 'Horizontal', 'drillnav-drilldown-navigation' ),
				),
			)
		);

		add_settings_field(
			'style_preset',
			__( 'Style preset', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_select' ),
			'drillnav-drilldown-navigation',
			'drillnav_appearance',
			array(
				'key'         => 'style_preset',
				'options'     => array(
					'default'     => __( 'Default', 'drillnav-drilldown-navigation' ),
					'compact'     => __( 'Compact', 'drillnav-drilldown-navigation' ),
					'comfortable' => __( 'Comfortable', 'drillnav-drilldown-navigation' ),
				),
				'help'        => __( 'Controls spacing and visual density.', 'drillnav-drilldown-navigation' ),
			)
		);

		// --- Behavior section ---
		add_settings_section(
			'drillnav_behavior',
			__( 'Behavior', 'drillnav-drilldown-navigation' ),
			'__return_false',
			'drillnav-drilldown-navigation'
		);

		add_settings_field(
			'show_back_button',
			__( 'Show back button', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_checkbox' ),
			'drillnav-drilldown-navigation',
			'drillnav_behavior',
			array( 'key' => 'show_back_button', 'label' => __( 'Display a back-navigation link above the item list.', 'drillnav-drilldown-navigation' ) )
		);

		add_settings_field(
			'multiple_back_buttons',
			__( 'Multiple back buttons', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_checkbox' ),
			'drillnav-drilldown-navigation',
			'drillnav_behavior',
			array( 'key' => 'multiple_back_buttons', 'label' => __( 'Show one back button per drilled level (oldest first). Click any to jump directly to that level.', 'drillnav-drilldown-navigation' ) )
		);

		add_settings_field(
			'mobile_toggle',
			__( 'Mobile hamburger toggle', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_checkbox' ),
			'drillnav-drilldown-navigation',
			'drillnav_behavior',
			array(
				'key'   => 'mobile_toggle',
				'label' => __( 'On mobile (≤768 px) hide the navigation behind a hamburger icon that opens a side drawer.', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'animation',
			__( 'Animation', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_select' ),
			'drillnav-drilldown-navigation',
			'drillnav_behavior',
			array(
				'key'     => 'animation',
				'options' => array(
					'slide' => __( 'Slide (default)', 'drillnav-drilldown-navigation' ),
					'fade'  => __( 'Fade', 'drillnav-drilldown-navigation' ),
					'none'  => __( 'None', 'drillnav-drilldown-navigation' ),
				),
			)
		);

		// --- Performance section ---
		add_settings_section(
			'drillnav_performance',
			__( 'Performance', 'drillnav-drilldown-navigation' ),
			'__return_false',
			'drillnav-drilldown-navigation'
		);

		add_settings_field(
			'load_css',
			__( 'Load plugin CSS', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_checkbox' ),
			'drillnav-drilldown-navigation',
			'drillnav_performance',
			array( 'key' => 'load_css', 'label' => __( 'Disable if your theme provides its own DrillNav styles.', 'drillnav-drilldown-navigation' ) )
		);

		add_settings_field(
			'load_a11y_css',
			__( 'Load accessibility CSS', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_checkbox' ),
			'drillnav-drilldown-navigation',
			'drillnav_performance',
			array( 'key' => 'load_a11y_css', 'label' => __( 'Provides WCAG-compliant focus styles. Disable only if you supply equivalent styles.', 'drillnav-drilldown-navigation' ) )
		);

		// --- Blog / Posts section ---
		add_settings_section(
			'drillnav_blog',
			__( 'Blog &amp; Posts', 'drillnav-drilldown-navigation' ),
			function () {
				echo '<p class="description">' . esc_html__( 'Controls how DrillNav behaves on the blog index, category archives, tag archives, and single post pages.', 'drillnav-drilldown-navigation' ) . '</p>';
			},
			'drillnav-drilldown-navigation'
		);

		add_settings_field(
			'blog_show_posts',
			__( 'Show posts as navigation items', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_checkbox' ),
			'drillnav-drilldown-navigation',
			'drillnav_blog',
			array(
				'key'   => 'blog_show_posts',
				'label' => __( 'When enabled, individual posts appear as leaf items inside their category in the navigation.', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'blog_posts_per_page',
			__( 'Max. posts shown per category', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_number' ),
			'drillnav-drilldown-navigation',
			'drillnav_blog',
			array(
				'key'  => 'blog_posts_per_page',
				'min'  => 0,
				'max'  => 100,
				'help' => __( '0 = show all posts (may be slow for large categories). Only relevant when "Show posts" is enabled.', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'blog_hide_empty',
			__( 'Hide empty categories', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_checkbox' ),
			'drillnav-drilldown-navigation',
			'drillnav_blog',
			array(
				'key'   => 'blog_hide_empty',
				'label' => __( 'Do not show categories that have no published posts.', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'blog_show_count',
			__( 'Show post count', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_checkbox' ),
			'drillnav-drilldown-navigation',
			'drillnav_blog',
			array(
				'key'   => 'blog_show_count',
				'label' => __( 'Show the number of posts next to category names.', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'blog_label',
			__( 'Blog root label', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_text' ),
			'drillnav-drilldown-navigation',
			'drillnav_blog',
			array(
				'key'         => 'blog_label',
				'placeholder' => __( 'Auto (uses Posts page title)', 'drillnav-drilldown-navigation' ),
				'help'        => __( 'Label for the blog root link in back navigation. Leave empty to auto-detect from the Posts page title set in Settings > Reading.', 'drillnav-drilldown-navigation' ),
			)
		);


		if ( drillnav_fs()->is__premium_only() ) {
			if ( $this->is_pro_active() ) {
				$this->register_pro_settings__premium_only();
			}
		}
	}

	/**
	 * Registers the Pro settings fields and sections (DrillNav Pro only).
	 */
	private function register_pro_settings__premium_only(): void {
		// Pro layout and preset options.
		add_filter(
			'drillnav_admin_select_options',
			static function ( array $options, string $key ): array {
				if ( 'layout' === $key ) {
					$options['accordion'] = __( 'Accordion', 'drillnav-drilldown-navigation' );
				} elseif ( 'style_preset' === $key ) {
					$options['cards'] = __( 'Cards', 'drillnav-drilldown-navigation' );
				}
				return $options;
			},
			10,
			2
		);


		add_settings_field(
			'menu_id',
			__( 'Navigation menu source', 'drillnav-drilldown-navigation' ) . ' <span class="drillnav-pro-badge-inline">PRO</span>',
			array( $this, 'field_menu_select__premium_only' ),
			'drillnav-drilldown-navigation',
			'drillnav_general',
			array(
				'key'  => 'menu_id',
				'help' => __( 'Use a WordPress navigation menu instead of the page hierarchy. Pairs with WooCommerce for hybrid menus (product categories added automatically as sub-items). Can be overridden per block or shortcode.', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'accordion_lazy',
			__( 'Lazy-load Accordion', 'drillnav-drilldown-navigation' ) . ' <span class="drillnav-pro-badge-inline">PRO</span>',
			array( $this, 'field_checkbox_pro__premium_only' ),
			'drillnav-drilldown-navigation',
			'drillnav_appearance',
			array(
				'key'         => 'accordion_lazy',
				'label'       => __( 'Load accordion child levels on demand via REST API.', 'drillnav-drilldown-navigation' ),
				'description' => __( 'Only applies when Layout is Accordion. Reduces initial page weight on large trees.', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'search_filter',
			__( 'Search / Filter', 'drillnav-drilldown-navigation' ) . ' <span class="drillnav-pro-badge-inline">PRO</span>',
			array( $this, 'field_checkbox_pro__premium_only' ),
			'drillnav-drilldown-navigation',
			'drillnav_appearance',
			array(
				'key'         => 'search_filter',
				'label'       => __( 'Show a live text filter above navigation items.', 'drillnav-drilldown-navigation' ),
				'description' => __( 'Available for List and Horizontal layouts only.', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'search_filter_min_items',
			__( 'Search filter min. items', 'drillnav-drilldown-navigation' ) . ' <span class="drillnav-pro-badge-inline">PRO</span>',
			array( $this, 'field_number' ),
			'drillnav-drilldown-navigation',
			'drillnav_appearance',
			array(
				'key'  => 'search_filter_min_items',
				'min'  => 0,
				'max'  => 50,
				'help' => __( 'Only show the search field when the current level has at least this many items. 0 = always show. Default: 5.', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'drawer_effect',
			__( 'Drawer effect', 'drillnav-drilldown-navigation' ) . ' <span class="drillnav-pro-badge-inline">PRO</span>',
			array( $this, 'field_select_pro__premium_only' ),
			'drillnav-drilldown-navigation',
			'drillnav_behavior',
			array(
				'key'     => 'drawer_effect',
				'options' => array(
					'default'        => __( 'Default (solid background)', 'drillnav-drilldown-navigation' ),
					'glassmorphism'  => __( 'Glassmorphism (blur + transparency)', 'drillnav-drilldown-navigation' ),
				),
				'help'    => __( 'Only applies when Mobile hamburger toggle is enabled.', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'drawer_position',
			__( 'Drawer position', 'drillnav-drilldown-navigation' ) . ' <span class="drillnav-pro-badge-inline">PRO</span>',
			array( $this, 'field_select_pro__premium_only' ),
			'drillnav-drilldown-navigation',
			'drillnav_behavior',
			array(
				'key'     => 'drawer_position',
				'options' => array(
					'left'  => __( 'Slide in from left (default)', 'drillnav-drilldown-navigation' ),
					'right' => __( 'Slide in from right', 'drillnav-drilldown-navigation' ),
				),
			)
		);

		add_settings_field(
			'mobile_toggle_type',
			__( 'Mobile toggle type', 'drillnav-drilldown-navigation' ) . ' <span class="drillnav-pro-badge-inline">PRO</span>',
			array( $this, 'field_select_pro__premium_only' ),
			'drillnav-drilldown-navigation',
			'drillnav_behavior',
			array(
				'key'     => 'mobile_toggle_type',
				'options' => array(
					'drawer'     => __( 'Side drawer (default)', 'drillnav-drilldown-navigation' ),
					'fullscreen' => __( 'Fullscreen overlay', 'drillnav-drilldown-navigation' ),
				),
				'help'    => __( 'Only applies when Mobile hamburger toggle is enabled.', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'mobile_breakpoint',
			__( 'Mobile breakpoint', 'drillnav-drilldown-navigation' ) . ' <span class="drillnav-pro-badge-inline">PRO</span>',
			array( $this, 'field_number' ),
			'drillnav-drilldown-navigation',
			'drillnav_behavior',
			array(
				'key'  => 'mobile_breakpoint',
				'min'  => 320,
				'max'  => 1920,
				'help' => __( 'Viewport width in pixels at which the navigation switches to mobile mode (hamburger toggle). Default: 768.', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'expand_icon',
			__( 'Expand arrow icon', 'drillnav-drilldown-navigation' ) . ' <span class="drillnav-pro-badge-inline">PRO</span>',
			array( $this, 'field_icon_select_pro__premium_only' ),
			'drillnav-drilldown-navigation',
			'drillnav_behavior',
			array(
				'key'     => 'expand_icon',
				'options' => array( '›', '→', '▶', '▸', '⟩', '+', '»', '↓' ),
				'help'    => __( 'Icon shown on items that have child pages.', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'back_icon',
			__( 'Back button icon', 'drillnav-drilldown-navigation' ) . ' <span class="drillnav-pro-badge-inline">PRO</span>',
			array( $this, 'field_icon_select_pro__premium_only' ),
			'drillnav-drilldown-navigation',
			'drillnav_behavior',
			array(
				'key'     => 'back_icon',
				'options' => array( '←', '‹', '◀', '◂', '⟨', '↑', '«' ),
				'help'    => __( 'Icon shown on the back navigation button.', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'ajax_content',
			__( 'AJAX content loading', 'drillnav-drilldown-navigation' ) . ' <span class="drillnav-pro-badge-inline">PRO</span> <span class="drillnav-beta-badge">BETA</span>',
			array( $this, 'field_checkbox_pro__premium_only' ),
			'drillnav-drilldown-navigation',
			'drillnav_behavior',
			array(
				'key'         => 'ajax_content',
				'label'       => __( 'Replace page content on navigation click without a full page reload.', 'drillnav-drilldown-navigation' ),
				'description' => __( 'Enables SPA-style navigation. Uses the History API and a REST endpoint to load content into the configured content selector.', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'content_selector',
			__( 'Content selector', 'drillnav-drilldown-navigation' ) . ' <span class="drillnav-pro-badge-inline">PRO</span>',
			array( $this, 'field_text_pro__premium_only' ),
			'drillnav-drilldown-navigation',
			'drillnav_behavior',
			array(
				'key'         => 'content_selector',
				'placeholder' => 'main',
				'help'        => __( 'CSS selector for the element whose content will be replaced (e.g. main, #content, .entry-content). Only relevant when AJAX content loading is enabled.', 'drillnav-drilldown-navigation' ),
			)
		);
		// --- WooCommerce display section (Pro) ---
		add_settings_section(
			'drillnav_woo_display',
			__( 'WooCommerce Display', 'drillnav-drilldown-navigation' ) . ' <span class="drillnav-pro-badge-inline">PRO</span>',
			'__return_false',
			'drillnav-drilldown-navigation'
		);

		add_settings_field(
			'woo_group_title',
			__( 'Shop root label', 'drillnav-drilldown-navigation' ) . ' <span class="drillnav-pro-badge-inline">PRO</span>',
			array( $this, 'field_text_pro__premium_only' ),
			'drillnav-drilldown-navigation',
			'drillnav_woo_display',
			array(
				'key'         => 'woo_group_title',
				'placeholder' => __( 'Shop', 'drillnav-drilldown-navigation' ),
				'help'        => __( 'Label for the shop root link in back navigation. Leave empty for "Shop".', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'woo_hide_empty',
			__( 'Hide empty categories', 'drillnav-drilldown-navigation' ) . ' <span class="drillnav-pro-badge-inline">PRO</span>',
			array( $this, 'field_checkbox_pro__premium_only' ),
			'drillnav-drilldown-navigation',
			'drillnav_woo_display',
			array(
				'key'         => 'woo_hide_empty',
				'label'       => __( 'Hide categories that contain no in-stock or backorderable products.', 'drillnav-drilldown-navigation' ),
				'description' => __( 'Checks actual stock availability across the whole category subtree. Disable on very large shops if the first (uncached) page load feels slow.', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'woo_show_uncategorized',
			__( 'Show "Uncategorized"', 'drillnav-drilldown-navigation' ) . ' <span class="drillnav-pro-badge-inline">PRO</span>',
			array( $this, 'field_checkbox_pro__premium_only' ),
			'drillnav-drilldown-navigation',
			'drillnav_woo_display',
			array(
				'key'   => 'woo_show_uncategorized',
				'label' => __( 'Include the default "Uncategorized" product category in the navigation.', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'woo_show_count',
			__( 'Show product counts', 'drillnav-drilldown-navigation' ) . ' <span class="drillnav-pro-badge-inline">PRO</span>',
			array( $this, 'field_checkbox_pro__premium_only' ),
			'drillnav-drilldown-navigation',
			'drillnav_woo_display',
			array(
				'key'   => 'woo_show_count',
				'label' => __( 'Show the number of products next to each category name.', 'drillnav-drilldown-navigation' ),
			)
		);

		add_settings_field(
			'woo_excluded_categories',
			__( 'Exclude categories', 'drillnav-drilldown-navigation' ) . ' <span class="drillnav-pro-badge-inline">PRO</span>',
			array( $this, 'field_woo_excluded_categories__premium_only' ),
			'drillnav-drilldown-navigation',
			'drillnav_woo_display',
			array( 'key' => 'woo_excluded_categories' )
		);

		// --- WooCommerce Pro section (visible but locked without licence) ---
		add_settings_section(
			'drillnav_woo_filters',
			__( 'WooCommerce Product Filters', 'drillnav-drilldown-navigation' ) . ' <span class="drillnav-pro-badge-inline">PRO</span>',
			function () {
				if ( $this->is_pro_active() ) {
					echo '<p class="description">' . esc_html__( 'Define attribute-based filter rules. Categories are hidden when none of their products pass the active rules.', 'drillnav-drilldown-navigation' ) . '</p>';
				} else {
					echo '<p class="description">';
					printf(
						/* translators: %s: link to Pro upgrade page */
						esc_html__( 'Available in %s. Filter product categories by attribute value – e.g. show only categories that carry products of a specific brand.', 'drillnav-drilldown-navigation' ),
						'<a href="' . esc_url( $this->upgrade_url() ) . '">' . esc_html__( 'DrillNav Pro', 'drillnav-drilldown-navigation' ) . '</a>'
					);
					echo '</p>';
				}
			},
			'drillnav-drilldown-navigation'
		);

		add_settings_field(
			'woo_attribute_filters',
			__( 'Attribute filter rules', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_woo_attribute_filters__premium_only' ),
			'drillnav-drilldown-navigation',
			'drillnav_woo_filters',
			array( 'key' => 'woo_attribute_filters' )
		);

		// --- Customize (Pro) section ---
		add_settings_section(
			'drillnav_customize',
			__( 'Customize', 'drillnav-drilldown-navigation' ) . ' <span class="drillnav-pro-badge-inline">PRO</span>',
			function () {
				if ( $this->is_pro_active() ) {
					echo '<p class="description">' . esc_html__( 'Override individual CSS custom properties globally. Values set here apply to all navigation instances unless overridden per block.', 'drillnav-drilldown-navigation' ) . '</p>';
				} else {
					echo '<p class="description">';
					printf(
						/* translators: %s: link to Pro upgrade page */
						esc_html__( 'Granular styling options are available in %s.', 'drillnav-drilldown-navigation' ),
						'<a href="' . esc_url( $this->upgrade_url() ) . '">' . esc_html__( 'DrillNav Pro', 'drillnav-drilldown-navigation' ) . '</a>'
					);
					echo '</p>';
				}
			},
			'drillnav-drilldown-navigation'
		);

		$customize_fields = array(
			'custom_font_size'        => array(
				'label'       => __( 'Font size', 'drillnav-drilldown-navigation' ),
				'placeholder' => '1rem',
			),
			'custom_padding_y'        => array(
				'label'       => __( 'Padding top/bottom', 'drillnav-drilldown-navigation' ),
				'placeholder' => '0.5rem',
			),
			'custom_padding_x'        => array(
				'label'       => __( 'Padding left/right', 'drillnav-drilldown-navigation' ),
				'placeholder' => '0.75rem',
			),
			'custom_border_radius'    => array(
				'label'       => __( 'Border radius', 'drillnav-drilldown-navigation' ),
				'placeholder' => '4px',
			),
			'custom_transition_speed' => array(
				'label'       => __( 'Transition speed', 'drillnav-drilldown-navigation' ),
				'placeholder' => '200ms',
			),
			'custom_color_link'       => array(
				'label'       => __( 'Link colour', 'drillnav-drilldown-navigation' ),
				'placeholder' => 'inherit',
			),
			'custom_color_current_bg' => array(
				'label'       => __( 'Current item background', 'drillnav-drilldown-navigation' ),
				'placeholder' => 'rgba(0,0,0,0.06)',
			),
			'custom_color_hover'      => array(
				'label'       => __( 'Hover background', 'drillnav-drilldown-navigation' ),
				'placeholder' => 'rgba(0,0,0,0.08)',
			),
			'custom_color_arrow'      => array(
				'label'       => __( 'Arrow colour', 'drillnav-drilldown-navigation' ),
				'placeholder' => 'rgba(0,0,0,0.4)',
			),
		);

		foreach ( $customize_fields as $field_key => $field_cfg ) {
			add_settings_field(
				$field_key,
				esc_html( $field_cfg['label'] ),
				array( $this, 'field_text_pro__premium_only' ),
				'drillnav-drilldown-navigation',
				'drillnav_customize',
				array(
					'key'         => $field_key,
					'placeholder' => $field_cfg['placeholder'],
				)
			);
		}

		// --- Tracking section (Pro) ---
		add_settings_section(
			'drillnav_tracking',
			__( 'Analytics & Event Tracking', 'drillnav-drilldown-navigation' ) . ' <span class="drillnav-pro-badge-inline">PRO</span>',
			'__return_false',
			'drillnav-drilldown-navigation'
		);

		add_settings_field(
			'tracking_enabled',
			__( 'Enable tracking', 'drillnav-drilldown-navigation' ),
			array( $this, 'field_checkbox_pro__premium_only' ),
			'drillnav-drilldown-navigation',
			'drillnav_tracking',
			array(
				'key'   => 'tracking_enabled',
				'label' => __( 'Push navigation events to window.dataLayer (Google Tag Manager).', 'drillnav-drilldown-navigation' ),
			)
		);

		foreach ( array(
			'drilldown' => array(
				'label'       => __( 'Drill-down event', 'drillnav-drilldown-navigation' ),
				'name_key'    => 'tracking_event_drilldown_name',
				'enabled_key' => 'tracking_event_drilldown',
				'placeholder' => 'drillnav_drilldown',
			),
			'back'      => array(
				'label'       => __( 'Back event', 'drillnav-drilldown-navigation' ),
				'name_key'    => 'tracking_event_back_name',
				'enabled_key' => 'tracking_event_back',
				'placeholder' => 'drillnav_back',
			),
			'accordion' => array(
				'label'       => __( 'Accordion expand event', 'drillnav-drilldown-navigation' ),
				'name_key'    => 'tracking_event_accordion_name',
				'enabled_key' => 'tracking_event_accordion',
				'placeholder' => 'drillnav_accordion',
			),
		) as $ev_type => $ev_cfg ) {
			add_settings_field(
				$ev_cfg['enabled_key'],
				esc_html( $ev_cfg['label'] ),
				array( $this, 'field_tracking_event__premium_only' ),
				'drillnav-drilldown-navigation',
				'drillnav_tracking',
				array(
					'enabled_key' => $ev_cfg['enabled_key'],
					'name_key'    => $ev_cfg['name_key'],
					'placeholder' => $ev_cfg['placeholder'],
				)
			);
		}
	}

	/** @param array<string,mixed> $args */
	public function field_tracking_event__premium_only( array $args ): void {
		$enabled_key = $args['enabled_key'];
		$name_key    = $args['name_key'];
		$placeholder = $args['placeholder'] ?? '';

		if ( ! $this->is_pro_active() ) {
			printf(
				'<label><input type="checkbox" disabled> %s</label>
				 <input type="text" class="regular-text" disabled placeholder="%s" style="margin-left:.5rem;">',
				esc_html__( 'Enabled', 'drillnav-drilldown-navigation' ),
				esc_attr( $placeholder )
			);
			echo '<p class="description">' . esc_html__( 'Available in DrillNav Pro.', 'drillnav-drilldown-navigation' ) . '</p>';
			return;
		}

		$enabled = (bool) $this->settings->get( $enabled_key );
		$name    = (string) $this->settings->get( $name_key );
		printf(
			'<label><input type="checkbox" name="drillnav_settings[%s]" value="1" %s> %s</label>
			 <input type="text" name="drillnav_settings[%s]" value="%s" placeholder="%s" class="regular-text" style="margin-left:.5rem;">
			 <p class="description">%s</p>',
			esc_attr( $enabled_key ),
			checked( $enabled, true, false ),
			esc_html__( 'Enabled', 'drillnav-drilldown-navigation' ),
			esc_attr( $name_key ),
			esc_attr( $name ),
			esc_attr( $placeholder ),
			esc_html__( 'GTM event name pushed to window.dataLayer.', 'drillnav-drilldown-navigation' )
		);
	}

	/**
	 * Checks whether a Pro licence is active (used for conditional UI).
	 *
	 * @return bool
	 */
	private function is_pro_active(): bool {
		return \DrillNav\Plugin::is_pro();
	}

	/** Renders the settings page. */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		include DRILLNAV_PLUGIN_DIR . 'includes/admin/partials/settings-page.php';
	}

	/** Enqueues admin-only assets on the DrillNav settings page. */
	public function enqueue_assets( string $hook ): void {
		if ( 'settings_page_drillnav-drilldown-navigation' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'drillnav-admin',
			DRILLNAV_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			DRILLNAV_VERSION
		);

		// Load frontend CSS so the live preview renders correctly.
		wp_enqueue_style(
			'drillnav-frontend-preview',
			DRILLNAV_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			DRILLNAV_VERSION
		);

		wp_enqueue_script(
			'drillnav-admin',
			DRILLNAV_PLUGIN_URL . 'assets/js/admin.js',
			array(),
			DRILLNAV_VERSION,
			true
		);

		wp_localize_script(
			'drillnav-admin',
			'drillnavAdmin',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'drillnav_clear_cache' ),
				'clearLabel' => __( 'Clear cache', 'drillnav-drilldown-navigation' ),
				'clearing'   => __( 'Clearing…', 'drillnav-drilldown-navigation' ),
				'cleared'    => __( 'Cache cleared successfully.', 'drillnav-drilldown-navigation' ),
				'error'      => __( 'Could not clear cache. Please try again.', 'drillnav-drilldown-navigation' ),
			)
		);

		if ( drillnav_fs()->is__premium_only() ) {
			if ( $this->is_pro_active() ) {
				wp_enqueue_style(
					'drillnav-frontend-pro-preview',
					DRILLNAV_PLUGIN_URL . 'assets/css/frontend-pro.css',
					array( 'drillnav-frontend-preview' ),
					DRILLNAV_VERSION
				);
				wp_enqueue_script(
					'drillnav-admin-pro',
					DRILLNAV_PLUGIN_URL . 'assets/js/admin-pro.js',
					array( 'drillnav-admin' ),
					DRILLNAV_VERSION,
					true
				);
			}
		}
	}

	/** Enqueues the onboarding dismiss script on all admin pages (until dismissed). */
	public function enqueue_onboarding_script(): void {
		if ( get_option( 'drillnav_onboarding_dismissed' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_enqueue_script(
			'drillnav-onboarding',
			DRILLNAV_PLUGIN_URL . 'assets/js/onboarding.js',
			array(),
			DRILLNAV_VERSION,
			true
		);

		wp_localize_script(
			'drillnav-onboarding',
			'drillnavOnboarding',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'drillnav_dismiss_onboard' ),
			)
		);
	}

	/** AJAX handler: clears all DrillNav transients. */
	public function ajax_clear_cache(): void {
		check_ajax_referer( 'drillnav_clear_cache', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Insufficient permissions.' ), 403 );
		}

		$count = $this->cache->flush();
		wp_send_json_success( array( 'deleted' => $count ) );
	}

	/** Displays a one-time onboarding notice after activation. */
	public function onboarding_notice(): void {
		if ( get_option( 'drillnav_onboarding_dismissed' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		?>
		<div class="notice notice-info is-dismissible" id="drillnav-onboarding-notice">
			<p>
				<strong><?php esc_html_e( 'DrillNav is active!', 'drillnav-drilldown-navigation' ); ?></strong>
				<?php esc_html_e( 'Add the DrillNav block in the editor, use the', 'drillnav-drilldown-navigation' ); ?>
				<code>[drillnav]</code>
				<?php esc_html_e( 'shortcode, or place the DrillNav widget in a sidebar.', 'drillnav-drilldown-navigation' ); ?>
				&nbsp;<a href="<?php echo esc_url( admin_url( 'options-general.php?page=drillnav-drilldown-navigation' ) ); ?>">
					<?php esc_html_e( 'Open settings →', 'drillnav-drilldown-navigation' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	/** AJAX handler: persists the dismissed state of the onboarding notice. */
	public function ajax_dismiss_onboarding(): void {
		check_ajax_referer( 'drillnav_dismiss_onboard', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Insufficient permissions.' ), 403 );
		}

		update_option( 'drillnav_onboarding_dismissed', true );
		wp_send_json_success();
	}

	/* ------------------------------------------------------------------
	 * Settings field renderers
	 * ----------------------------------------------------------------- */

	/** @param array<string,mixed> $args */
	public function field_checkbox( array $args ): void {
		$value = $this->settings->get( $args['key'] );
		$id    = 'drillnav_' . $args['key'];
		printf(
			'<label><input type="checkbox" id="%s" name="drillnav_settings[%s]" value="1" %s> %s</label>',
			esc_attr( $id ),
			esc_attr( $args['key'] ),
			checked( (bool) $value, true, false ),
			isset( $args['label'] ) ? esc_html( $args['label'] ) : ''
		);
	}

	/** @param array<string,mixed> $args */
	public function field_text( array $args ): void {
		$value = (string) $this->settings->get( $args['key'] );
		$id    = 'drillnav_' . $args['key'];
		printf(
			'<input type="text" id="%s" name="drillnav_settings[%s]" value="%s" placeholder="%s" class="regular-text">',
			esc_attr( $id ),
			esc_attr( $args['key'] ),
			esc_attr( $value ),
			esc_attr( $args['placeholder'] ?? '' )
		);
		if ( ! empty( $args['help'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $args['help'] ) );
		}
	}

	/**
	 * Renders the section start select (whole tree / auto / specific page).
	 *
	 * @param array<string,mixed> $args
	 */
	public function field_root_page( array $args ): void {
		$value = (int) $this->settings->get( $args['key'] );
		$name  = 'drillnav_settings[' . $args['key'] . ']';
		$pages = get_pages(
			array(
				'sort_column' => 'menu_order,post_title',
				'post_status' => 'publish',
			)
		);
		echo '<select id="drillnav_' . esc_attr( $args['key'] ) . '" name="' . esc_attr( $name ) . '">';
		printf( '<option value="0"%s>%s</option>', selected( $value, 0, false ), esc_html__( 'Whole page hierarchy', 'drillnav-drilldown-navigation' ) );
		printf( '<option value="-1"%s>%s</option>', selected( $value, -1, false ), esc_html__( 'Current top-level section (automatic)', 'drillnav-drilldown-navigation' ) );
		if ( $pages ) {
			echo '<optgroup label="' . esc_attr__( 'Sub-pages of', 'drillnav-drilldown-navigation' ) . '">';
			foreach ( $pages as $page ) {
				$level = count( get_post_ancestors( $page ) );
				printf(
					'<option value="%d"%s>%s%s</option>',
					(int) $page->ID,
					selected( $value, (int) $page->ID, false ),
					esc_html( str_repeat( '— ', $level ) ),
					esc_html( get_the_title( $page ) ?: '#' . $page->ID )
				);
			}
			echo '</optgroup>';
		}
		echo '</select>';
		if ( ! empty( $args['help'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $args['help'] ) );
		}
	}

	/**
	 * Renders a comma-separated ID list input.
	 *
	 * @param array<string,mixed> $args
	 */
	public function field_id_list( array $args ): void {
		$value = implode( ', ', array_map( 'intval', (array) $this->settings->get( $args['key'] ) ) );
		printf(
			'<input type="text" id="drillnav_%1$s" name="drillnav_settings[%1$s]" value="%2$s" placeholder="%3$s" class="regular-text">',
			esc_attr( $args['key'] ),
			esc_attr( $value ),
			esc_attr( $args['placeholder'] ?? '' )
		);
		if ( ! empty( $args['help'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $args['help'] ) );
		}
	}

	/** @param array<string,mixed> $args */
	public function field_number( array $args ): void {
		$value = (int) $this->settings->get( $args['key'] );
		$id    = 'drillnav_' . $args['key'];
		printf(
			'<input type="number" id="%s" name="drillnav_settings[%s]" value="%d" min="%d" max="%d" class="small-text">',
			esc_attr( $id ),
			esc_attr( $args['key'] ),
			(int) $value,
			(int) ( $args['min'] ?? 0 ),
			(int) ( $args['max'] ?? 99 )
		);
		if ( ! empty( $args['help'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $args['help'] ) );
		}
	}

	/** @param array<string,mixed> $args */
	public function field_select( array $args ): void {
		$value   = (string) $this->settings->get( $args['key'] );
		$id      = 'drillnav_' . $args['key'];
		$options = (array) apply_filters( 'drillnav_admin_select_options', $args['options'] ?? array(), (string) $args['key'] );

		printf( '<select id="%s" name="drillnav_settings[%s]">', esc_attr( $id ), esc_attr( $args['key'] ) );
		foreach ( $options as $opt_value => $opt_label ) {
			printf(
				'<option value="%s" %s>%s</option>',
				esc_attr( (string) $opt_value ),
				selected( $value, (string) $opt_value, false ),
				esc_html( (string) $opt_label )
			);
		}
		echo '</select>';
		if ( ! empty( $args['help'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $args['help'] ) );
		}
	}

	/** @param array<string,mixed> $args */
	public function field_post_types( array $args ): void {
		$saved_types = (array) $this->settings->get( 'post_types' );
		$all_types   = $this->settings->get_hierarchical_post_types();

		foreach ( $all_types as $type_slug ) {
			$pto = get_post_type_object( $type_slug );
			if ( ! $pto ) {
				continue;
			}
			$id = 'drillnav_post_type_' . $type_slug;
			printf(
				'<label style="display:block;margin-bottom:4px;"><input type="checkbox" id="%s" name="drillnav_settings[post_types][]" value="%s" %s> %s <code>(%s)</code></label>',
				esc_attr( $id ),
				esc_attr( $type_slug ),
				checked( in_array( $type_slug, $saved_types, true ), true, false ),
				esc_html( $pto->label ),
				esc_html( $type_slug )
			);
		}

		if ( ! empty( $args['help'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $args['help'] ) );
		}
	}

	/**
	 * Returns the Freemius-generated upgrade/checkout URL.
	 * Falls back to '#' when the SDK is not initialised (e.g. stub mode).
	 */
	private function upgrade_url(): string {
		if ( function_exists( 'drillnav_fs' ) ) {
			$url = drillnav_fs()->get_upgrade_url();
			if ( is_string( $url ) && '' !== $url ) {
				return $url;
			}
		}
		return '#';
	}

	/** @param array<string,mixed> $args */
	public function field_select_pro__premium_only( array $args ): void {
		if ( ! $this->is_pro_active() ) {
			$options = $args['options'] ?? array();
			echo '<select disabled>';
			foreach ( $options as $val => $lbl ) {
				printf( '<option value="%s">%s</option>', esc_attr( (string) $val ), esc_html( (string) $lbl ) );
			}
			echo '</select>';
			if ( ! empty( $args['help'] ) ) {
				printf( '<p class="description">%s</p>', esc_html( $args['help'] ) );
			}
			return;
		}
		$this->field_select( $args );
		if ( ! empty( $args['help'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $args['help'] ) );
		}
	}

	/**
	 * Renders an icon selector (radio buttons showing the symbol) for Pro users.
	 *
	 * @param array<string,mixed> $args
	 */
	public function field_icon_select_pro__premium_only( array $args ): void {
		$key     = $args['key'];
		$options = $args['options'] ?? array();
		if ( ! $this->is_pro_active() ) {
			echo '<fieldset disabled style="opacity:.6">';
			foreach ( $options as $icon ) {
				printf( '<label style="margin-right:.75rem;font-size:1.3em;cursor:default">%s</label>', esc_html( $icon ) );
			}
			echo '</fieldset>';
			echo '<p class="description">' . esc_html__( 'Available in DrillNav Pro.', 'drillnav-drilldown-navigation' ) . '</p>';
			return;
		}
		$saved = (string) $this->settings->get( $key );
		$id    = 'drillnav_' . $key;
		echo '<fieldset>';
		foreach ( $options as $icon ) {
			printf(
				'<label style="margin-right:.75rem;font-size:1.3em;cursor:pointer">'
				. '<input type="radio" name="drillnav_settings[%s]" value="%s" %s style="margin-right:.25rem">'
				. '%s</label>',
				esc_attr( $key ),
				esc_attr( $icon ),
				checked( $saved, $icon, false ),
				esc_html( $icon )
			);
		}
		echo '</fieldset>';
		if ( ! empty( $args['help'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $args['help'] ) );
		}
	}

	/** @param array<string,mixed> $args */
	public function field_text_pro__premium_only( array $args ): void {
		if ( ! $this->is_pro_active() ) {
			printf(
				'<input type="text" class="regular-text" disabled placeholder="%s">',
				esc_attr( $args['placeholder'] ?? '' )
			);
			return;
		}
		$value = (string) $this->settings->get( $args['key'] );
		$id    = 'drillnav_' . $args['key'];
		printf(
			'<input type="text" id="%s" name="drillnav_settings[%s]" value="%s" placeholder="%s" class="regular-text">',
			esc_attr( $id ),
			esc_attr( $args['key'] ),
			esc_attr( $value ),
			esc_attr( $args['placeholder'] ?? '' )
		);
	}

	/** @param array<string,mixed> $args */
	public function field_checkbox_pro__premium_only( array $args ): void {
		$key   = $args['key'];
		$label = $args['label'] ?? '';
		if ( ! $this->is_pro_active() ) {
			printf(
				'<label><input type="checkbox" disabled> %s</label>',
				esc_html( $label )
			);
			printf(
				'<p class="description">%s</p>',
				wp_kses_post( $args['pro_hint'] ?? __( 'Available in DrillNav Pro.', 'drillnav-drilldown-navigation' ) )
			);
			return;
		}
		$value = (bool) $this->settings->get( $key );
		$id    = 'drillnav_' . $key;
		printf(
			'<label><input type="checkbox" id="%s" name="drillnav_settings[%s]" value="1" %s> %s</label>',
			esc_attr( $id ),
			esc_attr( $key ),
			checked( $value, true, false ),
			esc_html( $label )
		);
		if ( ! empty( $args['description'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $args['description'] ) );
		}
	}

	/** @param array<string,mixed> $args */
	public function field_menu_select__premium_only( array $args ): void {
		if ( ! $this->is_pro_active() ) {
			echo '<select disabled><option>' . esc_html__( '— Page hierarchy (default) —', 'drillnav-drilldown-navigation' ) . '</option></select>';
			echo '<p class="description">' . esc_html__( 'Available in DrillNav Pro.', 'drillnav-drilldown-navigation' ) . '</p>';
			return;
		}

		$saved   = (int) $this->settings->get( 'menu_id' );
		$all     = wp_get_nav_menus();
		$id      = 'drillnav_menu_id';
		printf( '<select id="%s" name="drillnav_settings[menu_id]">', esc_attr( $id ) );
		printf(
			'<option value="0"%s>%s</option>',
			selected( $saved, 0, false ),
			esc_html__( '— Page hierarchy (default) —', 'drillnav-drilldown-navigation' )
		);
		if ( is_array( $all ) ) {
			foreach ( $all as $menu ) {
				printf(
					'<option value="%d"%s>%s</option>',
					(int) $menu->term_id,
					selected( $saved, (int) $menu->term_id, false ),
					esc_html( $menu->name )
				);
			}
		}
		echo '</select>';
		if ( ! empty( $args['help'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $args['help'] ) );
		}
	}

	/**
	 * Renders a scrollable, hierarchy-indented checkbox list of product
	 * categories to exclude from the navigation.
	 *
	 * @param array<string,mixed> $args
	 */
	public function field_woo_excluded_categories__premium_only( array $args ): void {
		if ( ! $this->is_pro_active() ) {
			printf(
				'<label><input type="checkbox" disabled> %s</label>',
				esc_html__( 'Select categories to hide', 'drillnav-drilldown-navigation' )
			);
			echo '<p class="description">' . esc_html__( 'Available in DrillNav Pro.', 'drillnav-drilldown-navigation' ) . '</p>';
			return;
		}

		if ( ! taxonomy_exists( 'product_cat' ) ) {
			echo '<p class="description">' . esc_html__( 'WooCommerce must be installed and active to use this feature.', 'drillnav-drilldown-navigation' ) . '</p>';
			return;
		}

		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			echo '<p class="description">' . esc_html__( 'No product categories found.', 'drillnav-drilldown-navigation' ) . '</p>';
			return;
		}

		$saved = array_map( 'absint', (array) $this->settings->get( 'woo_excluded_categories' ) );

		echo '<div style="max-height:220px;overflow-y:auto;border:1px solid #c3c4c7;border-radius:4px;padding:.5rem .75rem;background:#fff;max-width:25rem;">';
		foreach ( $terms as $term ) {
			if ( ! $term instanceof \WP_Term ) {
				continue;
			}
			$depth = count( get_ancestors( $term->term_id, 'product_cat', 'taxonomy' ) );
			printf(
				'<label style="display:block;margin:2px 0;padding-left:%dpx;"><input type="checkbox" name="drillnav_settings[woo_excluded_categories][]" value="%d" %s> %s</label>',
				(int) ( $depth * 18 ),
				(int) $term->term_id,
				checked( in_array( (int) $term->term_id, $saved, true ), true, false ),
				esc_html( $term->name )
			);
		}
		echo '</div>';
		echo '<p class="description">' . esc_html__( 'Checked categories (including their subcategories via drill-down) are hidden from the navigation.', 'drillnav-drilldown-navigation' ) . '</p>';
	}

	/** @param array<string,mixed> $args */
	public function field_woo_attribute_filters__premium_only( array $args ): void {
		// Non-Pro: show a locked placeholder (section description already explains why).
		if ( ! $this->is_pro_active() ) {
			printf(
				'<button type="button" class="button" disabled>%s</button>',
				esc_html__( '+ Add rule', 'drillnav-drilldown-navigation' )
			);
			return;
		}

		// Pro but WooCommerce not active.
		if ( ! function_exists( 'wc_get_attribute_taxonomies' ) ) {
			echo '<p class="description">' . esc_html__( 'WooCommerce must be installed and active to use this feature.', 'drillnav-drilldown-navigation' ) . '</p>';
			return;
		}

		$saved_rules          = (array) $this->settings->get( 'woo_attribute_filters' );
		$attribute_taxonomies = wc_get_attribute_taxonomies();

		// Pre-load all attribute terms for the JS-powered taxonomy→term cascade.
		$terms_data = array();
		foreach ( $attribute_taxonomies as $tax ) {
			$taxonomy = 'pa_' . $tax->attribute_name;
			$terms    = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
			if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
				continue;
			}
			$terms_data[ $taxonomy ] = array_map(
				static function ( \WP_Term $term ): array {
					return array( 'id' => (int) $term->term_id, 'name' => $term->name );
				},
				$terms
			);
		}

		$empty_label = __( 'No rules yet. Click "+ Add rule" to create one.', 'drillnav-drilldown-navigation' );
		?>
		<div class="drillnav-filter-rules"
			 id="drillnav-woo-filters"
			 data-terms="<?php echo esc_attr( wp_json_encode( $terms_data ) ); ?>">

			<table class="widefat drillnav-filter-table" id="drillnav-filter-rules-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Attribute', 'drillnav-drilldown-navigation' ); ?></th>
						<th><?php esc_html_e( 'Term / Value', 'drillnav-drilldown-navigation' ); ?></th>
						<th><?php esc_html_e( 'Action', 'drillnav-drilldown-navigation' ); ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody id="drillnav-filter-rules-body"
					   data-empty-label="<?php echo esc_attr( $empty_label ); ?>">
					<?php
					if ( empty( $saved_rules ) ) :
						?>
						<tr id="drillnav-filter-empty-row">
							<td colspan="4"><em><?php esc_html_e( 'No rules yet. Click "+ Add rule" to create one.', 'drillnav-drilldown-navigation' ); ?></em></td>
						</tr>
					<?php else :
						foreach ( $saved_rules as $index => $rule ) {
							$this->render_filter_rule_row( (int) $index, $rule, $attribute_taxonomies, $terms_data );
						}
					endif;
					?>
				</tbody>
			</table>

			<p style="margin-top:.75rem;">
				<button type="button" class="button" id="drillnav-add-filter-rule">
					<?php esc_html_e( '+ Add rule', 'drillnav-drilldown-navigation' ); ?>
				</button>
			</p>

			<p class="description">
				<?php esc_html_e( 'A category is shown only when at least one of its products (including subcategory products) passes all active rules.', 'drillnav-drilldown-navigation' ); ?>
			</p>
		</div>

		<template id="drillnav-filter-rule-template">
			<tr class="drillnav-filter-row">
				<td>
					<select name="drillnav_settings[woo_attribute_filters][__INDEX__][taxonomy]"
							class="drillnav-filter-taxonomy">
						<option value=""><?php esc_html_e( '— Select attribute —', 'drillnav-drilldown-navigation' ); ?></option>
						<?php foreach ( $attribute_taxonomies as $tax ) : ?>
							<option value="<?php echo esc_attr( 'pa_' . $tax->attribute_name ); ?>">
								<?php echo esc_html( $tax->attribute_label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</td>
				<td>
					<select name="drillnav_settings[woo_attribute_filters][__INDEX__][term_id]"
							class="drillnav-filter-term"
							data-placeholder="<?php esc_attr_e( '— Select term —', 'drillnav-drilldown-navigation' ); ?>">
						<option value=""><?php esc_html_e( '— Select term —', 'drillnav-drilldown-navigation' ); ?></option>
					</select>
				</td>
				<td>
					<select name="drillnav_settings[woo_attribute_filters][__INDEX__][action]"
							class="drillnav-filter-action">
						<option value="exclude"><?php esc_html_e( 'Exclude categories without this term', 'drillnav-drilldown-navigation' ); ?></option>
						<option value="include"><?php esc_html_e( 'Include only categories with this term', 'drillnav-drilldown-navigation' ); ?></option>
					</select>
				</td>
				<td>
					<button type="button"
							class="button-link drillnav-remove-rule"
							aria-label="<?php esc_attr_e( 'Remove rule', 'drillnav-drilldown-navigation' ); ?>">
						&times;
					</button>
				</td>
			</tr>
		</template>
		<?php
	}

	/**
	 * Renders a single saved filter rule row.
	 *
	 * @param int                       $index                Row index.
	 * @param array<string,mixed>       $rule                 Saved rule (taxonomy, term_id, action).
	 * @param array<int,object>         $attribute_taxonomies WooCommerce attribute objects.
	 * @param array<string,array>       $terms_data           Pre-loaded terms by taxonomy.
	 */
	private function render_filter_rule_row( int $index, array $rule, array $attribute_taxonomies, array $terms_data ): void {
		$selected_tax    = sanitize_key( $rule['taxonomy'] ?? '' );
		$selected_term   = absint( $rule['term_id'] ?? 0 );
		$selected_action = in_array( $rule['action'] ?? '', array( 'include', 'exclude' ), true )
			? $rule['action']
			: 'exclude';
		$prefix          = "drillnav_settings[woo_attribute_filters][{$index}]";
		?>
		<tr class="drillnav-filter-row">
			<td>
				<select name="<?php echo esc_attr( $prefix ); ?>[taxonomy]"
						class="drillnav-filter-taxonomy">
					<option value=""><?php esc_html_e( '— Select attribute —', 'drillnav-drilldown-navigation' ); ?></option>
					<?php foreach ( $attribute_taxonomies as $tax ) :
						$tax_slug = 'pa_' . $tax->attribute_name;
					?>
						<option value="<?php echo esc_attr( $tax_slug ); ?>"
							<?php selected( $selected_tax, $tax_slug ); ?>>
							<?php echo esc_html( $tax->attribute_label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</td>
			<td>
				<select name="<?php echo esc_attr( $prefix ); ?>[term_id]"
						class="drillnav-filter-term"
						data-placeholder="<?php esc_attr_e( '— Select term —', 'drillnav-drilldown-navigation' ); ?>">
					<option value=""><?php esc_html_e( '— Select term —', 'drillnav-drilldown-navigation' ); ?></option>
					<?php
					if ( $selected_tax && isset( $terms_data[ $selected_tax ] ) ) {
						foreach ( $terms_data[ $selected_tax ] as $term ) {
							printf(
								'<option value="%d"%s>%s</option>',
								(int) $term['id'],
								selected( $selected_term, (int) $term['id'], false ),
								esc_html( $term['name'] )
							);
						}
					}
					?>
				</select>
			</td>
			<td>
				<select name="<?php echo esc_attr( $prefix ); ?>[action]"
						class="drillnav-filter-action">
					<option value="exclude"<?php selected( $selected_action, 'exclude' ); ?>><?php esc_html_e( 'Exclude categories without this term', 'drillnav-drilldown-navigation' ); ?></option>
					<option value="include"<?php selected( $selected_action, 'include' ); ?>><?php esc_html_e( 'Include only categories with this term', 'drillnav-drilldown-navigation' ); ?></option>
				</select>
			</td>
			<td>
				<button type="button"
						class="button-link drillnav-remove-rule"
						aria-label="<?php esc_attr_e( 'Remove rule', 'drillnav-drilldown-navigation' ); ?>">
					&times;
				</button>
			</td>
		</tr>
		<?php
	}
}
