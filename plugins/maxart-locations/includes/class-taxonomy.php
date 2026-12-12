<?php
defined( 'ABSPATH' ) || exit;

/**
 * Hierarchical location taxonomy for countries (parent=0) and cities (child).
 *
 * Justification (no custom tables): WordPress term hierarchy already models
 * country→city by parent term_id, supports term meta for AR/EN fields, and
 * keeps admin CRUD simple. We deliberately do NOT touch KAYAN's `cities`
 * taxonomy. public/rewrite are off so this taxonomy never owns front URLs —
 * generated Pages will own /{country}/{city}/… in later stages.
 */
final class MaxArt_Locations_Taxonomy {
	public const TAXONOMY = 'maxart_location';

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register' ), 6 );
	}

	public static function register(): void {
		register_taxonomy(
			self::TAXONOMY,
			array( 'page' ),
			array(
				'labels'            => array(
					'name'          => 'MAX ART Locations',
					'singular_name' => 'Location',
					'search_items'  => 'Search locations',
					'all_items'     => 'All locations',
					'parent_item'   => 'Parent country',
					'edit_item'     => 'Edit location',
					'add_new_item'  => 'Add location',
					'menu_name'     => 'Locations',
				),
				'public'            => false,
				'publicly_queryable'=> false,
				'show_ui'           => false,
				'show_in_menu'      => false,
				'show_admin_column' => false,
				'show_in_rest'      => false,
				'hierarchical'      => true,
				'rewrite'           => false,
				'query_var'         => false,
			)
		);
	}

	public static function get_countries( array $args = array() ): array {
		$defaults = array(
			'taxonomy'   => self::TAXONOMY,
			'hide_empty' => false,
			'parent'     => 0,
			'orderby'    => 'name',
			'order'      => 'ASC',
		);
		$terms = get_terms( array_merge( $defaults, $args ) );
		return is_array( $terms ) ? $terms : array();
	}

	public static function get_cities( int $country_id, array $args = array() ): array {
		if ( $country_id < 1 ) {
			return array();
		}
		$defaults = array(
			'taxonomy'   => self::TAXONOMY,
			'hide_empty' => false,
			'parent'     => $country_id,
			'orderby'    => 'name',
			'order'      => 'ASC',
		);
		$terms = get_terms( array_merge( $defaults, $args ) );
		return is_array( $terms ) ? $terms : array();
	}

	public static function is_country( WP_Term $term ): bool {
		return (int) $term->parent === 0;
	}

	public static function meta_get( int $term_id, string $key, string $default = '' ): string {
		$value = get_term_meta( $term_id, $key, true );
		return is_string( $value ) ? $value : $default;
	}

	public static function meta_update( int $term_id, string $key, string $value ): void {
		update_term_meta( $term_id, $key, $value );
	}

	/**
	 * Count generated pages that depend on a location term.
	 * Stage 2: always 0 until Stage 3 creates pages with this meta.
	 */
	public static function dependent_page_count( int $term_id ): int {
		$q = new WP_Query(
			array(
				'post_type'              => 'page',
				'post_status'            => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_query'             => array(
					'relation' => 'AND',
					array(
						'key'   => '_maxart_generated',
						'value' => '1',
					),
					array(
						'relation' => 'OR',
						array(
							'key'   => '_maxart_country_id',
							'value' => (string) $term_id,
						),
						array(
							'key'   => '_maxart_city_id',
							'value' => (string) $term_id,
						),
					),
				),
			)
		);
		return (int) $q->found_posts;
	}
}
