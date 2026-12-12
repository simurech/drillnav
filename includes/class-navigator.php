<?php
/**
 * Builds the hierarchical navigation data for the current page.
 *
 * @package DrillNav
 */

namespace DrillNav;

defined( 'ABSPATH' ) || exit;

/**
 * Assembles the tree of items the frontend needs:
 *  - ancestors (path from root, used for back navigation)
 *  - current level items (siblings of current page + current page itself)
 *  - children of the current page (if any)
 *
 * All data is cached via the Cache class.
 */
class Navigator {

	public function __construct(
		private readonly Context  $context,
		private readonly Cache    $cache,
		private readonly Settings $settings
	) {}

	/**
	 * Returns the complete navigation data array for the frontend.
	 *
	 * @param array<string,mixed> $args Override defaults (post_type, depth, show_home).
	 * @return array<string,mixed>
	 */
	public function get_nav_data( array $args = array() ): array {
		$args = wp_parse_args(
			$args,
			array(
				'post_type'              => $this->settings->get( 'post_types' )[0] ?? 'page',
				'depth'                  => (int) $this->settings->get( 'depth' ),
				'show_home'              => (bool) $this->settings->get( 'show_home' ),
				'home_label'             => (string) $this->settings->get( 'home_label' ),
				'show_back'              => (bool) $this->settings->get( 'show_back_button' ),
				'animation'              => (string) $this->settings->get( 'animation' ),
				'color_scheme'           => (string) $this->settings->get( 'color_scheme' ),
				'nav_label'              => (string) $this->settings->get( 'nav_label' ),
				'max_width'              => (string) $this->settings->get( 'max_width' ),
				'multiple_back_buttons'  => (bool) $this->settings->get( 'multiple_back_buttons' ),
				'layout'                 => (string) $this->settings->get( 'layout' ),
				'style_preset'           => (string) $this->settings->get( 'style_preset' ),
				'custom_font_size'        => (string) ( $this->settings->get( 'custom_font_size' ) ?? '' ),
				'custom_padding_y'        => (string) ( $this->settings->get( 'custom_padding_y' ) ?? '' ),
				'custom_padding_x'        => (string) ( $this->settings->get( 'custom_padding_x' ) ?? '' ),
				'custom_border_radius'    => (string) ( $this->settings->get( 'custom_border_radius' ) ?? '' ),
				'custom_transition_speed' => (string) ( $this->settings->get( 'custom_transition_speed' ) ?? '' ),
				'custom_color_link'       => (string) ( $this->settings->get( 'custom_color_link' ) ?? '' ),
				'custom_color_current_bg' => (string) ( $this->settings->get( 'custom_color_current_bg' ) ?? '' ),
				'custom_color_hover'      => (string) ( $this->settings->get( 'custom_color_hover' ) ?? '' ),
				'custom_color_arrow'      => (string) ( $this->settings->get( 'custom_color_arrow' ) ?? '' ),
				'search_filter'           => (bool) ( $this->settings->get( 'search_filter' ) ?? false ),
				'accordion_lazy'          => (bool) ( $this->settings->get( 'accordion_lazy' ) ?? false ),
				'menu_id'                 => (int) ( $this->settings->get( 'menu_id' ) ?? 0 ),
				'ajax_content'            => (bool) ( $this->settings->get( 'ajax_content' ) ?? false ),
				'content_selector'        => (string) ( $this->settings->get( 'content_selector' ) ?? 'main' ),
				'root_id'                 => (int) ( $this->settings->get( 'root_id' ) ?? 0 ),
				'exclude_ids'             => (array) ( $this->settings->get( 'exclude_ids' ) ?? array() ),
				'nav_title'               => (string) ( $this->settings->get( 'nav_title' ) ?? '' ),
			)
		);

		$args['root_id']     = max( -1, (int) $args['root_id'] );
		$args['exclude_ids'] = Settings::id_list( $args['exclude_ids'] );
		sort( $args['exclude_ids'] );

		$ctx     = $this->context->get();
		$post_id = (int) $ctx['post_id'];
		$lang    = (string) apply_filters( 'drillnav_language', '' );
		// The full context is part of the key so that archives (term ID instead
		// of post ID) and integration data (blog/taxonomy/WooCommerce) each get
		// their own cache entry.
		$cache_key = 'nav_' . md5( wp_json_encode( $args ) . '_' . wp_json_encode( $ctx ) . '_' . $lang );

		$cached = $this->cache->get( $cache_key );
		if ( false !== $cached ) {
			return $this->attach_tree( (array) $cached, $args );
		}

		// Pro feature guards – reset flags for non-Pro users.
		$is_pro = \DrillNav\Plugin::is_pro();
		if ( ! empty( $args['search_filter'] ) && ! $is_pro ) {
			$args['search_filter'] = false;
		}
		if ( ! empty( $args['accordion_lazy'] ) && ! $is_pro ) {
			$args['accordion_lazy'] = false;
		}
		if ( ! empty( $args['ajax_content'] ) && ! $is_pro ) {
			$args['ajax_content'] = false;
		}

		// Section navigation: resolve the effective root page ("auto" = the
		// top-level ancestor of the current page).
		$args['root_id'] = $this->resolve_root_id( $args, $ctx );

		$data = array(
			'post_id'         => $post_id,
			'post_type'       => $ctx['post_type'] ?: $args['post_type'],
			'ancestors'       => $this->get_ancestor_items( $ctx, $args ),
			'current_level'   => $this->get_current_level_items( $ctx, $args ),
			'children'        => $post_id > 0 ? $this->get_children( $post_id, $args ) : array(),
			'has_children'    => false,
			'settings'        => array(
				'show_home'              => $args['show_home'],
				'show_back'              => $args['show_back'],
				'animation'              => $args['animation'],
				'color_scheme'           => $args['color_scheme'],
				'home_label'             => (string) apply_filters( 'drillnav_translate_string', $args['home_label'], 'home_label' ) ?: get_bloginfo( 'name' ),
				'nav_label'              => (string) apply_filters( 'drillnav_translate_string', $args['nav_label'], 'nav_label' ),
				'max_width'              => $args['max_width'],
				'multiple_back_buttons'  => $args['multiple_back_buttons'],
				'layout'                 => $args['layout'],
				'style_preset'           => $args['style_preset'],
				'custom_font_size'        => $args['custom_font_size'],
				'custom_padding_y'        => $args['custom_padding_y'],
				'custom_padding_x'        => $args['custom_padding_x'],
				'custom_border_radius'    => $args['custom_border_radius'],
				'custom_transition_speed' => $args['custom_transition_speed'],
				'custom_color_link'       => $args['custom_color_link'],
				'custom_color_current_bg' => $args['custom_color_current_bg'],
				'custom_color_hover'      => $args['custom_color_hover'],
				'custom_color_arrow'      => $args['custom_color_arrow'],
				'search_filter'           => $args['search_filter'],
				'accordion_lazy'          => $args['accordion_lazy'],
				'ajax_content'            => $args['ajax_content'],
				'content_selector'        => $args['content_selector'],
				'nav_title'               => (string) apply_filters( 'drillnav_translate_string', $args['nav_title'], 'nav_title' ),
				// Passed back to the REST endpoint when drilling down.
				'exclude_ids'             => $args['exclude_ids'],
				// Global-only settings (no per-instance override).
				'search_filter_min_items' => (int) ( $this->settings->get( 'search_filter_min_items' ) ?? 5 ),
				'expand_icon'             => (string) ( $this->settings->get( 'expand_icon' ) ?: '›' ),
				'back_icon'               => (string) ( $this->settings->get( 'back_icon' ) ?: '←' ),
				'mobile_breakpoint'       => (int) ( $this->settings->get( 'mobile_breakpoint' ) ?: 768 ),
				'mobile_toggle_type'      => (string) ( $this->settings->get( 'mobile_toggle_type' ) ?: 'drawer' ),
				'drawer_effect'           => (string) ( $this->settings->get( 'drawer_effect' ) ?: 'default' ),
				'drawer_position'         => (string) ( $this->settings->get( 'drawer_position' ) ?: 'left' ),
			),
		);

		$data['has_children'] = ! empty( $data['children'] );

		/**
		 * Filters the assembled navigation data.
		 *
		 * @param array<string,mixed> $data
		 * @param array<string,mixed> $args
		 */
		$data = (array) apply_filters( 'drillnav_nav_items', $data, $args );

		// The page-hierarchy accordion tree is identical on every page, so it
		// is cached once (see get_tree()) instead of inside every per-page
		// entry. Trees supplied by integrations (e.g. menus) stay in $data.
		$this->cache->set( $cache_key, $data );
		return $this->attach_tree( $data, $args );
	}

	/**
	 * Adds the shared accordion tree to the navigation data when needed.
	 *
	 * @param array<string,mixed> $data
	 * @param array<string,mixed> $args
	 * @return array<string,mixed>
	 */
	private function attach_tree( array $data, array $args ): array {
		if ( 'accordion' === ( $args['layout'] ?? '' ) && ! isset( $data['tree'] ) ) {
			$args['root_id'] = $this->resolve_root_id( $args, $this->context->get() );
			$data['tree'] = $this->get_tree( $args );
		}
		return $data;
	}

	/**
	 * Returns the full accordion tree for the page hierarchy.
	 *
	 * Cached once per post type / depth / lazy mode and language; the
	 * current page is marked after retrieval so the entry can be shared.
	 *
	 * @param array<string,mixed> $args
	 * @return array<int,array<string,mixed>>
	 */
	private function get_tree( array $args ): array {
		$lang      = (string) apply_filters( 'drillnav_language', '' );
		$cache_key = 'tree_' . md5(
			wp_json_encode(
				array(
					(string) ( $args['post_type'] ?? 'page' ),
					(int) ( $args['depth'] ?? 0 ),
					! empty( $args['accordion_lazy'] ),
					(int) ( $args['root_id'] ?? 0 ),
					$this->get_excluded_ids( $args ),
					$lang,
				)
			)
		);

		$tree = $this->cache->get( $cache_key );
		if ( false === $tree ) {
			$root = max( 0, (int) ( $args['root_id'] ?? 0 ) );
			$tree = $this->mark_current_in_tree( $this->get_subtree( $root, $args ), 0 );
			$this->cache->set( $cache_key, $tree );
		}

		return $this->mark_current_in_tree( (array) $tree, $this->context->post_id() );
	}

	/**
	 * Recursively sets the is_current flag on every tree node.
	 *
	 * @param array<int,array<string,mixed>> $items
	 * @param int                            $current_id 0 = no current item.
	 * @return array<int,array<string,mixed>>
	 */
	private function mark_current_in_tree( array $items, int $current_id ): array {
		foreach ( $items as &$item ) {
			$item['is_current'] = $current_id > 0 && isset( $item['id'] ) && (int) $item['id'] === $current_id;
			if ( ! empty( $item['children'] ) && is_array( $item['children'] ) ) {
				$item['children'] = $this->mark_current_in_tree( $item['children'], $current_id );
			}
		}
		unset( $item );
		return $items;
	}

	/**
	 * Returns ancestor items (path from root to parent, used for back navigation).
	 *
	 * @param array<string,mixed> $ctx
	 * @param array<string,mixed> $args
	 * @return array<int,array<string,mixed>>
	 */
	private function get_ancestor_items( array $ctx, array $args ): array {
		$items   = array();
		$root_id = (int) ( $args['root_id'] ?? 0 );

		if ( $root_id > 0 ) {
			// Section mode: the path starts at the section root page; pages
			// above it (and the home link) are not part of the navigation.
			$position = array_search( $root_id, array_map( 'intval', $ctx['ancestors'] ), true );
			if ( false === $position ) {
				return array();
			}
			foreach ( array_slice( $ctx['ancestors'], (int) $position ) as $ancestor_id ) {
				$post = get_post( $ancestor_id );
				if ( $post ) {
					$items[] = $this->post_to_item( $post );
				}
			}
			return $items;
		}

		if ( $args['show_home'] ) {
			$items[] = $this->make_home_item( $args['home_label'] );
		}

		foreach ( $ctx['ancestors'] as $ancestor_id ) {
			$post = get_post( $ancestor_id );
			if ( $post ) {
				$items[] = $this->post_to_item( $post );
			}
		}

		return $items;
	}

	/**
	 * Returns the items that should be visible at the current navigation level
	 * (i.e. siblings of the current page, including the current page itself).
	 * Falls back to children of the current page if it has no siblings.
	 *
	 * @param array<string,mixed> $ctx
	 * @param array<string,mixed> $args
	 * @return array<int,array<string,mixed>>
	 */
	private function get_current_level_items( array $ctx, array $args ): array {
		$post_id   = (int) $ctx['post_id'];
		$parent_id = (int) $ctx['parent_id'];
		$root_id   = (int) ( $args['root_id'] ?? 0 );

		if ( $root_id > 0 ) {
			$in_section = in_array( $root_id, array_map( 'intval', $ctx['ancestors'] ), true );
			if ( ! $in_section ) {
				// Root page itself, or a page outside the section: show the
				// first level of the section.
				return $this->get_children( $root_id, $args );
			}
		}

		if ( $post_id <= 0 ) {
			// Front page or non-singular: show top-level pages.
			return $this->get_children( 0, $args );
		}

		$siblings = $this->get_children( $parent_id, $args );

		if ( ! empty( $siblings ) ) {
			return $siblings;
		}

		// Edge case: page has no siblings — show children of current page.
		return $this->get_children( $post_id, $args );
	}

	/**
	 * Returns direct children of a given post.
	 *
	 * @param int                 $parent_id 0 = top-level.
	 * @param array<string,mixed> $args
	 * @return array<int,array<string,mixed>>
	 */
	public function get_children( int $parent_id, array $args = array() ): array {
		$args = wp_parse_args(
			$args,
			array(
				'post_type'   => $this->settings->get( 'post_types' )[0] ?? 'page',
				'depth'       => 0,
				'exclude_ids' => (array) ( $this->settings->get( 'exclude_ids' ) ?? array() ),
			)
		);

		$excluded  = $this->get_excluded_ids( $args );
		$lang      = (string) apply_filters( 'drillnav_language', '' );
		$cache_key = 'children_' . $args['post_type'] . '_' . $parent_id . '_' . $lang
			. ( $excluded ? '_x' . md5( implode( ',', $excluded ) ) : '' );
		$cached    = $this->cache->get( $cache_key );
		if ( false !== $cached ) {
			return $this->mark_current_items( (array) $cached );
		}

		$post_type = sanitize_key( $args['post_type'] );

		$query_args = array(
			'post_type'        => $post_type,
			'post_parent'      => $parent_id,
			'post_status'      => 'publish',
			'posts_per_page'   => -1,
			'orderby'          => 'menu_order title',
			'order'            => 'ASC',
			'no_found_rows'    => true,
			'suppress_filters' => false,
		);
		if ( $excluded ) {
			// Small, cached ID list; results are cached as well.
			// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
			$query_args['post__not_in'] = $excluded;
		}

		$posts = get_posts( $query_args );
		$items = array_map( fn( $p ) => $this->post_to_item( $p ), $posts );

		// Tag items that have children (for arrow indicator, ARIA) with a
		// single batch query instead of one query per item.
		$parents_with_children = $this->parents_with_children(
			array_map( static fn( $item ) => (int) $item['id'], $items ),
			$post_type,
			$excluded
		);
		foreach ( $items as &$item ) {
			$item['has_children'] = in_array( (int) $item['id'], $parents_with_children, true );
		}
		unset( $item );

		/**
		 * Filters the children item list.
		 *
		 * @param array<int,array<string,mixed>> $items
		 * @param int                            $parent_id
		 * @param array<string,mixed>            $args
		 */
		$items = (array) apply_filters( 'drillnav_children_items', $items, $parent_id, $args );

		$this->cache->set( $cache_key, $items );
		return $this->mark_current_items( $items );
	}

	/**
	 * Marks the item matching the current page as current.
	 *
	 * Runs after cache retrieval so the current flag is never baked into
	 * cache entries that are shared between sibling pages.
	 *
	 * @param array<int,array<string,mixed>> $items
	 * @return array<int,array<string,mixed>>
	 */
	private function mark_current_items( array $items ): array {
		$current_id = $this->context->post_id();
		if ( $current_id <= 0 ) {
			return $items;
		}
		foreach ( $items as &$item ) {
			$item['is_current'] = isset( $item['id'] ) && (int) $item['id'] === $current_id;
		}
		unset( $item );
		return $items;
	}

	/**
	 * Returns the subset of the given post IDs that have published children.
	 *
	 * @param int[]  $ids       Candidate parent IDs.
	 * @param string $post_type
	 * @param int[]  $excluded  Post IDs hidden from the navigation.
	 * @return int[]
	 */
	private function parents_with_children( array $ids, string $post_type, array $excluded = array() ): array {
		$ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
		if ( empty( $ids ) ) {
			return array();
		}

		// phpcs:disable WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- small, cached ID list.
		$children = get_posts(
			array(
				'post_type'        => $post_type,
				'post_parent__in'  => $ids,
				'post_status'      => 'publish',
				'posts_per_page'   => -1,
				'fields'           => 'id=>parent',
				'no_found_rows'    => true,
				'suppress_filters' => false,
				'post__not_in'     => $excluded,
			)
		);
		// phpcs:enable WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in

		return array_values( array_unique( array_map( 'intval', $children ) ) );
	}

	/**
	 * Resolves the section root page for the navigation.
	 *
	 * @param array<string,mixed> $args
	 * @param array<string,mixed> $ctx
	 * @return int 0 = whole hierarchy.
	 */
	private function resolve_root_id( array $args, array $ctx ): int {
		$root_id = (int) ( $args['root_id'] ?? 0 );

		if ( -1 === $root_id ) {
			// Auto: top-level ancestor of the current page (or the page itself).
			$ancestors = array_map( 'intval', $ctx['ancestors'] ?? array() );
			$root_id   = $ancestors[0] ?? (int) ( $ctx['post_id'] ?? 0 );
			return max( 0, $root_id );
		}

		if ( $root_id <= 0 ) {
			return 0;
		}

		$post_type = (string) ( $args['post_type'] ?? 'page' );
		$root_id   = (int) apply_filters( 'drillnav_translate_post_id', $root_id, $post_type );
		$root      = get_post( $root_id );

		return ( $root && $root->post_type === $post_type && 'publish' === $root->post_status ) ? $root_id : 0;
	}

	/**
	 * Returns all post IDs hidden from the navigation: the IDs configured in
	 * the settings / block / shortcode plus pages flagged via the
	 * "Hide from navigation" checkbox. Sub-pages of hidden pages disappear
	 * automatically because the navigation never descends into them.
	 *
	 * @param array<string,mixed> $args
	 * @return int[] Sorted list of IDs.
	 */
	private function get_excluded_ids( array $args ): array {
		$ids = Settings::id_list( $args['exclude_ids'] ?? array() );

		$lang      = (string) apply_filters( 'drillnav_language', '' );
		$cache_key = 'excluded_meta_ids_' . $lang;
		$flagged   = $this->cache->get( $cache_key );
		if ( false === $flagged ) {
			$flagged = get_posts(
				array(
					'post_type'        => 'any',
					'post_status'      => 'any',
					'posts_per_page'   => -1,
					'fields'           => 'ids',
					'no_found_rows'    => true,
					'suppress_filters' => false,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value
					'meta_key'         => Admin\PageMeta::META_EXCLUDE,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
					'meta_value'       => '1',
				)
			);
			$flagged = array_map( 'intval', (array) $flagged );
			$this->cache->set( $cache_key, $flagged );
		}

		$ids = array_values( array_unique( array_merge( $ids, (array) $flagged ) ) );
		sort( $ids );
		return $ids;
	}

	/**
	 * Checks whether a post has published children.
	 *
	 * @param int    $post_id
	 * @param string $post_type
	 * @return bool
	 */
	public function has_children( int $post_id, string $post_type = 'page' ): bool {
		$lang      = (string) apply_filters( 'drillnav_language', '' );
		$cache_key = 'has_children_' . $post_type . '_' . $post_id . '_' . $lang;
		$cached    = $this->cache->get( $cache_key );
		if ( false !== $cached ) {
			return (bool) $cached;
		}

		$children = get_posts(
			array(
				'post_type'        => sanitize_key( $post_type ),
				'post_parent'      => $post_id,
				'post_status'      => 'publish',
				'posts_per_page'   => 1,
				'no_found_rows'    => true,
				'fields'           => 'ids',
				'suppress_filters' => false,
			)
		);

		$result = ! empty( $children );
		// Stored as int: boolean false would be indistinguishable from a cache miss.
		$this->cache->set( $cache_key, (int) $result );
		return $result;
	}

	/**
	 * Converts a WP_Post to a normalised navigation item array.
	 *
	 * The is_current flag is intentionally left false here: items end up in
	 * caches shared between sibling pages, so the flag is applied at
	 * retrieval time via mark_current_items().
	 *
	 * @param \WP_Post $post
	 * @return array<string,mixed>
	 */
	private function post_to_item( \WP_Post $post ): array {
		return array(
			'id'           => $post->ID,
			'title'        => get_the_title( $post ),
			'url'          => get_permalink( $post ),
			'parent_id'    => (int) $post->post_parent,
			'post_type'    => $post->post_type,
			'menu_order'   => (int) $post->menu_order,
			'is_current'   => false,
			'has_children' => false, // Filled in by get_children().
		);
	}

	/**
	 * Returns the synthetic "Home" navigation item.
	 *
	 * @param string $label
	 * @return array<string,mixed>
	 */
	private function make_home_item( string $label ): array {
		return array(
			'id'           => 0,
			'title'        => (string) apply_filters( 'drillnav_translate_string', $label, 'home_label' ) ?: get_bloginfo( 'name' ),
			'url'          => home_url( '/' ),
			'parent_id'    => -1,
			'post_type'    => '',
			'menu_order'   => 0,
			'is_current'   => is_front_page(),
			'has_children' => true,
		);
	}

	/**
	 * Returns a recursive tree of items for the accordion layout.
	 *
	 * @param int                 $parent_id Starting parent (0 = top-level).
	 * @param array<string,mixed> $args
	 * @param int                 $level     Current recursion depth (0-based).
	 * @return array<int,array<string,mixed>>
	 */
	private function get_subtree( int $parent_id, array $args, int $level = 0 ): array {
		$items     = $this->get_children( $parent_id, $args );
		$max_depth = (int) ( $args['depth'] ?? 0 );
		$lazy      = ! empty( $args['accordion_lazy'] );

		foreach ( $items as &$item ) {
			if ( $item['has_children'] && ( $max_depth === 0 || $level < $max_depth - 1 ) ) {
				// Lazy mode: omit children – JS loads them on demand via REST.
				$item['children'] = $lazy
					? array()
					: $this->get_subtree( (int) $item['id'], $args, $level + 1 );
			} else {
				$item['children'] = array();
			}
		}
		unset( $item );

		return $items;
	}
}
