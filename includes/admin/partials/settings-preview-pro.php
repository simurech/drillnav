<?php
/**
 * Live preview: Pro layouts, presets, icons and granular styling.
 *
 * Included from settings-page.php (same variable scope). Part of DrillNav Pro.
 *
 * @package DrillNav
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- intentional template scope.
defined( 'ABSPATH' ) || exit;

$pv_raw_layout = sanitize_key( (string) ( $preview_opts['layout'] ?? 'list' ) );
if ( 'accordion' === $pv_raw_layout ) {
	$pv_layout = 'accordion';
}
if ( 'cards' === sanitize_key( (string) ( $preview_opts['style_preset'] ?? 'default' ) ) ) {
	$pv_preset = 'cards';
}
$pv_search_filter = ! empty( $preview_opts['search_filter'] );
if ( '' !== (string) ( $preview_opts['expand_icon'] ?? '' ) ) {
	$pv_expand_icon = (string) $preview_opts['expand_icon'];
}
if ( '' !== (string) ( $preview_opts['back_icon'] ?? '' ) ) {
	$pv_back_icon = (string) $preview_opts['back_icon'];
}
$pv_css_map = array_merge(
	$pv_css_map,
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
