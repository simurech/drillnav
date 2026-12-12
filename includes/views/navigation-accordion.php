<?php
/**
 * Accordion layout markup (full tree with expandable levels).
 *
 * Included from navigation.php (same variable scope). Part of DrillNav Pro.
 *
 * @package DrillNav
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- intentional template scope.
defined( 'ABSPATH' ) || exit;
?>
	<?php
	$tree         = $nav_data['tree'] ?? array();
	$render_items = null;
	$accordion_lazy = ! empty( $settings['accordion_lazy'] );
	$render_items = function( array $items ) use ( &$render_items, $current_post_id, $layout, $render_extra_attrs, $accordion_lazy, $render_icon, $render_badge, $render_count, $expand_icon ): void {
		foreach ( $items as $item ) {
			$item_id      = (int) $item['id'];
			$item_title   = (string) $item['title'];
			$item_url     = (string) $item['url'];
			$is_current   = (bool) $item['is_current'];
			$has_children = ! empty( $item['has_children'] );

			$li_classes = array( 'drillnav__item' );
			if ( $is_current ) {
				$li_classes[] = 'drillnav__item--current';
			}
			if ( $has_children ) {
				$li_classes[] = 'drillnav__item--has-children';
			}
			$li_classes  = (array) apply_filters( 'drillnav_item_classes', $li_classes, $item, $layout );
			$extra_attrs = (array) apply_filters( 'drillnav_item_attrs', array(), $item, $layout );
			?>
			<li class="<?php echo esc_attr( implode( ' ', $li_classes ) ); ?>" role="listitem">
				<div class="drillnav__row">
					<a
						href="<?php echo esc_url( $item_url ); ?>"
						class="drillnav__link"
						<?php
							// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper.
							$render_extra_attrs( $extra_attrs );
						?>
						<?php if ( $is_current ) : ?>
						aria-current="page"
						<?php endif; ?>
					><?php
						// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper.
						$render_icon( $item );
					?>
						<?php echo esc_html( $item_title ); ?>
						<?php
							// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper.
							$render_count( $item );
						?>
					</a>
					<?php
						// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper.
						$render_badge( $item );
					?>
					<?php if ( $has_children ) : ?>
					<button
						type="button"
						class="drillnav__expand-btn"
						aria-label="<?php
							/* translators: %s: page title */
							echo esc_attr( sprintf( __( 'Show sub-pages of %s', 'drillnav-drilldown-navigation' ), $item_title ) );
						?>"
						aria-expanded="false"
						data-drillnav-item-id="<?php echo esc_attr( (string) $item_id ); ?>"
						data-drillnav-item-type="<?php echo esc_attr( (string) ( $item['post_type'] ?? 'page' ) ); ?>"
						<?php if ( $accordion_lazy ) : ?>data-drillnav-lazy="1"<?php endif; ?>
					>
						<span class="drillnav__arrow" aria-hidden="true"><?php
							// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already escaped above.
							echo $expand_icon;
						?></span>
					</button>
					<?php endif; ?>
				</div>
				<?php if ( $has_children ) : ?>
				<ul class="drillnav__sublist" role="list" data-drillnav-sub aria-hidden="true">
					<?php $render_items( $item['children'] ); ?>
				</ul>
				<?php endif; ?>
			</li>
			<?php
		}
	};
	?>
	<div class="drillnav__panel" id="<?php echo esc_attr( $instance ); ?>-panel">
		<ul class="drillnav__list" role="list">
			<?php $render_items( $tree ); ?>
		</ul>
	</div>
