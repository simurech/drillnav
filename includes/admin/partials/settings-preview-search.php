<?php
/**
 * Live preview: search filter demo.
 *
 * Included from settings-page.php (same variable scope). Part of DrillNav Pro.
 *
 * @package DrillNav
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- intentional template scope.
defined( 'ABSPATH' ) || exit;
?>
<div class="drillnav__search"<?php echo ! empty( $pv_search_filter ) ? '' : ' hidden'; ?> id="drillnav-preview-search">
	<input type="search" class="drillnav__search-input" placeholder="<?php esc_attr_e( 'Filter…', 'drillnav-drilldown-navigation' ); ?>" tabindex="-1" readonly>
</div>
