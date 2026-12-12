<?php
/**
 * [drillnav] shortcode handler.
 *
 * @package DrillNav
 */

namespace DrillNav;

defined( 'ABSPATH' ) || exit;

/**
 * Registers and renders the [drillnav] shortcode.
 *
 * Usage: [drillnav depth="0" show_home="yes" title="Navigation"]
 */
class Shortcode {

	/** Tracks whether assets have been enqueued this request. */
	private static bool $assets_enqueued = false;

	public function __construct(
		private readonly Navigator $navigator,
		private readonly Settings  $settings
	) {}

	/**
	 * Registers the shortcode and asset hooks with the loader.
	 *
	 * @param Loader $loader
	 */
	public function register( Loader $loader ): void {
		$loader->add_action( 'init', array( $this, 'register_shortcode' ) );
		// Registered on init (not wp_enqueue_scripts): block themes render
		// blocks – and enqueue their styles – before wp_head runs.
		$loader->add_action( 'init', array( $this, 'register_assets' ), 20 );
	}

	/** Registers the shortcode with WordPress. */
	public function register_shortcode(): void {
		add_shortcode( 'drillnav', array( $this, 'render' ) );
	}

	/** Registers (but does not enqueue) the frontend assets. */
	public function register_assets(): void {
		if ( $this->settings->get( 'load_css' ) ) {
			wp_register_style(
				'drillnav-frontend',
				DRILLNAV_PLUGIN_URL . 'assets/css/frontend.css',
				array(),
				DRILLNAV_VERSION
			);
		}

		if ( $this->settings->get( 'load_a11y_css' ) ) {
			wp_register_style(
				'drillnav-a11y',
				DRILLNAV_PLUGIN_URL . 'assets/css/a11y.css',
				array( 'drillnav-frontend' ),
				DRILLNAV_VERSION
			);
		}

		wp_register_script(
			'drillnav-frontend',
			DRILLNAV_PLUGIN_URL . 'assets/js/frontend.js',
			array(),
			DRILLNAV_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		// Localised strings for JS (translated, safe for JS).
		$expand_icon = '›';
		$back_icon   = '←';
		$tracking    = null;
		if ( drillnav_fs()->is__premium_only() ) {
			$this->register_pro_assets__premium_only();
			if ( \DrillNav\Plugin::is_pro() ) {
				$expand_icon = (string) ( $this->settings->get( 'expand_icon' ) ?: '›' );
				$back_icon   = (string) ( $this->settings->get( 'back_icon' ) ?: '←' );
				$tracking    = $this->tracking_config__premium_only();
			}
		}

		// Note: no REST nonce here on purpose. The drillnav endpoints are
		// public, and a nonce baked into page-cached HTML expires and would
		// make WordPress reject the request entirely.
		// Translatable strings are assigned first so the translator comments stay
		// directly above them (comments inside array literals get lost in the
		// generated free version).
		/* translators: %s: parent page title */
		$back_to = __( 'Back to %s', 'drillnav-drilldown-navigation' );
		/* translators: %s: page title */
		$show_sub_pages = __( 'Show sub-pages of %s', 'drillnav-drilldown-navigation' );
		wp_localize_script(
			'drillnav-frontend',
			'drillnavL10n',
			array(
				'back'         => __( 'Back', 'drillnav-drilldown-navigation' ),
				'backTo'       => $back_to,
				'showSubPages' => $show_sub_pages,
				'restUrl'      => esc_url_raw( rest_url( 'drillnav/v1/' ) ),
				'expandIcon'   => $expand_icon,
				'backIcon'     => $back_icon,
				'tracking'     => $tracking,
			)
		);
	}

	/** Registers the Pro frontend script and styles. */
	private function register_pro_assets__premium_only(): void {
		if ( $this->settings->get( 'load_css' ) ) {
			wp_register_style(
				'drillnav-frontend-pro',
				DRILLNAV_PLUGIN_URL . 'assets/css/frontend-pro.css',
				array( 'drillnav-frontend' ),
				DRILLNAV_VERSION
			);
		}
		wp_register_script(
			'drillnav-frontend-pro',
			DRILLNAV_PLUGIN_URL . 'assets/js/frontend-pro.js',
			array(),
			DRILLNAV_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Analytics event configuration passed to the frontend.
	 *
	 * @return array<string,array<string,mixed>>|null
	 */
	private function tracking_config__premium_only(): ?array {
		if ( ! $this->settings->get( 'tracking_enabled' ) ) {
			return null;
		}
		return array(
			'drilldown' => array(
				'enabled' => (bool) $this->settings->get( 'tracking_event_drilldown' ),
				'name'    => (string) $this->settings->get( 'tracking_event_drilldown_name' ),
			),
			'back'      => array(
				'enabled' => (bool) $this->settings->get( 'tracking_event_back' ),
				'name'    => (string) $this->settings->get( 'tracking_event_back_name' ),
			),
			'accordion' => array(
				'enabled' => (bool) $this->settings->get( 'tracking_event_accordion' ),
				'name'    => (string) $this->settings->get( 'tracking_event_accordion_name' ),
			),
		);
	}

	/**
	 * Renders the shortcode.
	 *
	 * @param array<string,string>|string $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function render( $atts ): string {
		// phpcs:disable WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- 'exclude' is a shortcode attribute, not a query arg.
		$atts = shortcode_atts(
			array(
				'depth'         => '',
				'show_home'     => '',
				'home_label'    => '',
				'title'         => '',
				'post_type'     => '',
				'mobile_toggle' => '',
				'max_width'             => '',
				'multiple_back_buttons' => '',
				'layout'                => '',
				'style_preset'          => '',
				'search_filter'         => '',
				'accordion_lazy'        => '',
				'menu_id'               => '',
				'ajax_content'          => '',
				'content_selector'      => '',
				'root'                  => '',
				'exclude'               => '',
			),
			$atts,
			'drillnav'
		);
		// phpcs:enable WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude

		$args = $this->parse_atts( $atts );

		$this->enqueue_assets();

		return $this->render_navigation( $args );
	}

	/**
	 * Converts raw shortcode attributes to Navigator args.
	 *
	 * @param array<string,string> $atts
	 * @return array<string,mixed>
	 */
	private function parse_atts( array $atts ): array {
		$args = array();

		if ( '' !== $atts['depth'] ) {
			$args['depth'] = absint( $atts['depth'] );
		}
		if ( '' !== $atts['show_home'] ) {
			$args['show_home'] = in_array( strtolower( $atts['show_home'] ), array( 'yes', '1', 'true' ), true );
		}
		if ( '' !== $atts['home_label'] ) {
			$args['home_label'] = sanitize_text_field( $atts['home_label'] );
		}
		if ( '' !== $atts['post_type'] && in_array( $atts['post_type'], $this->settings->get_hierarchical_post_types(), true ) ) {
			$args['post_type'] = sanitize_key( $atts['post_type'] );
		}
		if ( '' !== $atts['mobile_toggle'] ) {
			$args['mobile_toggle'] = in_array( strtolower( $atts['mobile_toggle'] ), array( 'yes', '1', 'true' ), true );
		}
		if ( '' !== $atts['max_width'] ) {
			$args['max_width'] = Settings::css_value( (string) $atts['max_width'] );
		}
		if ( '' !== $atts['multiple_back_buttons'] ) {
			$args['multiple_back_buttons'] = in_array( strtolower( $atts['multiple_back_buttons'] ), array( 'yes', '1', 'true' ), true );
		}
		if ( '' !== $atts['layout'] ) {
			$args['layout'] = sanitize_key( $atts['layout'] );
		}
		if ( '' !== $atts['style_preset'] ) {
			$args['style_preset'] = sanitize_key( $atts['style_preset'] );
		}
		if ( '' !== $atts['search_filter'] ) {
			$args['search_filter'] = in_array( strtolower( $atts['search_filter'] ), array( 'yes', '1', 'true' ), true );
		}
		if ( '' !== $atts['accordion_lazy'] ) {
			$args['accordion_lazy'] = in_array( strtolower( $atts['accordion_lazy'] ), array( 'yes', '1', 'true' ), true );
		}
		if ( '' !== $atts['menu_id'] ) {
			$args['menu_id'] = absint( $atts['menu_id'] );
		}
		if ( '' !== $atts['ajax_content'] ) {
			$args['ajax_content'] = in_array( strtolower( $atts['ajax_content'] ), array( 'yes', '1', 'true' ), true );
		}
		if ( '' !== $atts['title'] ) {
			$args['nav_title'] = sanitize_text_field( $atts['title'] );
		}
		if ( '' !== $atts['root'] ) {
			$root = strtolower( trim( $atts['root'] ) );
			$args['root_id'] = 'auto' === $root ? -1 : ( 'all' === $root ? 0 : absint( $root ) );
		}
		if ( '' !== $atts['exclude'] ) {
			$args['exclude_ids'] = Settings::id_list( $atts['exclude'] );
		}
		if ( '' !== $atts['content_selector'] ) {
			$args['content_selector'] = sanitize_text_field( $atts['content_selector'] );
		}

		return $args;
	}

	/**
	 * Renders the navigation HTML.
	 *
	 * @param array<string,mixed> $args
	 * @return string
	 */
	public function render_navigation( array $args = array() ): string {
		$mobile_toggle = array_key_exists( 'mobile_toggle', $args )
			? ! empty( $args['mobile_toggle'] )
			: (bool) $this->settings->get( 'mobile_toggle' );
		unset( $args['mobile_toggle'] );

		$nav_data = $this->navigator->get_nav_data( $args );

		if ( empty( $nav_data['current_level'] ) ) {
			return '';
		}

		$instance = 'drillnav-' . uniqid();

		ob_start();
		include DRILLNAV_PLUGIN_DIR . 'includes/views/navigation.php';
		return ob_get_clean() ?: '';
	}

	/** Enqueues assets once per page load. */
	private function enqueue_assets(): void {
		if ( self::$assets_enqueued ) {
			return;
		}
		self::$assets_enqueued = true;

		if ( $this->settings->get( 'load_css' ) ) {
			wp_enqueue_style( 'drillnav-frontend' );
		}
		if ( $this->settings->get( 'load_a11y_css' ) ) {
			wp_enqueue_style( 'drillnav-a11y' );
		}
		\DrillNav\Plugin::enqueue_frontend_script();
	}
}
