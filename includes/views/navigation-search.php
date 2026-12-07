<?php
/**
 * Search filter above the navigation items (List and Horizontal layouts).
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
?>
	<?php
	$search_min = (int) ( $settings['search_filter_min_items'] ?? 5 );
	$show_search = ! empty( $settings['search_filter'] )
		&& in_array( $layout, array( 'list', 'horizontal' ), true )
		&& ( 0 === $search_min || count( $current_level ) >= $search_min );
	?>
	<?php if ( $show_search ) : ?>
	<div class="drillnav__search">
		<input
			type="search"
			class="drillnav__search-input"
			placeholder="<?php esc_attr_e( 'Filter…', 'drillnav-drilldown-navigation' ); ?>"
			aria-label="<?php esc_attr_e( 'Filter navigation items', 'drillnav-drilldown-navigation' ); ?>"
			autocomplete="off"
		>
		<button type="button" class="drillnav__search-clear" hidden aria-label="<?php esc_attr_e( 'Clear filter', 'drillnav-drilldown-navigation' ); ?>">&#215;</button>
	</div>
	<?php endif; ?>
