<?php
/**
 * Pro settings for the navigation template: layouts, presets, drawer variants,
 * breakpoint, icons, granular styling, AJAX content, item icons and badges.
 *
 * Included from navigation.php (same variable scope). Part of DrillNav Pro.
 *
 * @package DrillNav
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- intentional template scope.
defined( 'ABSPATH' ) || exit;

if ( ! \DrillNav\Plugin::is_pro() ) {
	return;
}

$pro_layout = (string) ( $settings['layout'] ?? 'list' );
if ( 'accordion' === $pro_layout ) {
	$layout = 'accordion';
}
if ( 'cards' === (string) ( $settings['style_preset'] ?? 'default' ) ) {
	$style_preset = 'cards';
}

if ( $mobile_toggle ) {
	if ( 'fullscreen' === ( $settings['mobile_toggle_type'] ?? 'drawer' ) ) {
		$mobile_toggle_type  = 'fullscreen';
		$extra_nav_classes[] = 'drillnav--fullscreen-nav';
	}
	if ( 'glassmorphism' === (string) ( $settings['drawer_effect'] ?? 'default' ) ) {
		$extra_nav_classes[] = 'drillnav--drawer-effect-glass';
	}
	if ( 'right' === (string) ( $settings['drawer_position'] ?? 'left' ) ) {
		$extra_nav_classes[] = 'drillnav--drawer-position-right';
	}
}
$mobile_breakpoint = max( 320, (int) ( $settings['mobile_breakpoint'] ?? 768 ) );
$expand_icon       = esc_html( (string) ( $settings['expand_icon'] ?? '›' ) );
$back_icon         = esc_html( (string) ( $settings['back_icon'] ?? '←' ) );

$css_prop_map = array_merge(
	$css_prop_map,
	array(
		'custom_font_size'        => '--drillnav-font-size',
		'custom_padding_y'        => '--drillnav-item-padding-y',
		'custom_padding_x'        => '--drillnav-item-padding-x',
		'custom_border_radius'    => '--drillnav-border-radius',
		'custom_transition_speed' => '--drillnav-transition-speed',
		'custom_color_link'       => '--drillnav-color-link',
		'custom_color_current_bg' => '--drillnav-color-current-bg',
		'custom_color_hover'      => '--drillnav-color-btn-hover',
		'custom_color_arrow'      => '--drillnav-color-arrow',
	)
);

$ajax_content     = ! empty( $settings['ajax_content'] );
$content_selector = $ajax_content ? (string) ( $settings['content_selector'] ?? 'main' ) : '';

// Helper: renders the optional icon prefix inside a link.
$render_icon = static function( array $item ): void {
	if ( empty( $item['icon'] ) ) {
		return;
	}
	$icon = (string) $item['icon'];
	if ( str_starts_with( $icon, 'dashicons-' ) ) {
		printf( '<span class="dashicons %s drillnav__icon" aria-hidden="true"></span>', esc_attr( $icon ) );
	} else {
		printf( '<span class="drillnav__icon" aria-hidden="true">%s</span>', esc_html( $icon ) );
	}
};

// Helper: renders the optional badge after a link (inside the row div).
$render_badge = static function( array $item ): void {
	if ( empty( $item['badge'] ) ) {
		return;
	}
	$valid_colors = array( 'red', 'green', 'blue', 'orange', 'gray' );
	$color        = in_array( $item['badge_color'] ?? 'red', $valid_colors, true ) ? $item['badge_color'] : 'red';
	printf(
		'<span class="drillnav__badge drillnav__badge--%s" aria-hidden="true">%s</span>',
		esc_attr( $color ),
		esc_html( (string) $item['badge'] )
	);
};
