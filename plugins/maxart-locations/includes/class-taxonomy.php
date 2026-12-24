<?php
defined( 'ABSPATH' ) || exit;

/**
 * Hierarchical location taxonomy:
 * country → region/governorate → city → area/neighborhood.
 *
 * Public/rewrite stay off so generated Pages own the front URLs.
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
					'parent_item'   => 'Parent location',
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
		return self::get_children( $country_id, $args );
	}

	/** @return list<WP_Term> */
	public static function get_children( int $parent_id, array $args = array() ): array {
		if ( $parent_id < 1 ) {
			return array();
		}
		$defaults = array(
			'taxonomy'   => self::TAXONOMY,
			'hide_empty' => false,
			'parent'     => $parent_id,
			'orderby'    => 'name',
			'order'      => 'ASC',
		);
		$terms = get_terms( array_merge( $defaults, $args ) );
		return is_array( $terms ) ? $terms : array();
	}

	/** @return list<WP_Term> */
	public static function get_descendants( int $parent_id ): array {
		$out = array();
		foreach ( self::get_children( $parent_id ) as $child ) {
			$out[] = $child;
			foreach ( self::get_descendants( (int) $child->term_id ) as $grand ) {
				$out[] = $grand;
			}
		}
		return $out;
	}

	public static function is_country( WP_Term $term ): bool {
		return (int) $term->parent === 0;
	}

	public static function kind( WP_Term $term ): string {
		if ( self::is_country( $term ) ) {
			return 'country';
		}
		$kind = self::meta_get( (int) $term->term_id, 'maxart_kind' );
		$allowed = array( 'region', 'governorate', 'city', 'area', 'neighborhood' );
		return in_array( $kind, $allowed, true ) ? $kind : 'city';
	}

	public static function kind_label( string $kind ): string {
		$map = array(
			'country'      => 'دولة',
			'region'       => 'منطقة',
			'governorate'  => 'محافظة',
			'city'         => 'مدينة',
			'area'         => 'منطقة فرعية',
			'neighborhood' => 'حي',
		);
		return $map[ $kind ] ?? $kind;
	}

	public static function root_country( WP_Term $term ): ?WP_Term {
		$guard = 0;
		$current = $term;
		while ( $current instanceof WP_Term && (int) $current->parent !== 0 && $guard < 12 ) {
			$parent = get_term( (int) $current->parent, self::TAXONOMY );
			if ( ! $parent instanceof WP_Term ) {
				return null;
			}
			$current = $parent;
			++$guard;
		}
		return ( $current instanceof WP_Term && (int) $current->parent === 0 ) ? $current : null;
	}

	/**
	 * Ancestors from the first child of the country down to this term.
	 *
	 * @return list<WP_Term>
	 */
	public static function chain_from_country( WP_Term $term ): array {
		$chain = array();
		$guard = 0;
		$current = $term;
		while ( $current instanceof WP_Term && (int) $current->parent !== 0 && $guard < 12 ) {
			array_unshift( $chain, $current );
			$parent = get_term( (int) $current->parent, self::TAXONOMY );
			if ( ! $parent instanceof WP_Term ) {
				break;
			}
			$current = $parent;
			++$guard;
		}
		return $chain;
	}

	/** @return list<string> */
	public static function slug_path( WP_Term $place ): array {
		$country = self::root_country( $place );
		$slugs = array();
		if ( $country instanceof WP_Term ) {
			$slugs[] = $country->slug;
		}
		foreach ( self::chain_from_country( $place ) as $term ) {
			$slugs[] = $term->slug;
		}
		return $slugs;
	}

	public static function meta_get( int $term_id, string $key, string $default = '' ): string {
		$value = get_term_meta( $term_id, $key, true );
		return is_string( $value ) ? $value : $default;
	}

	public static function meta_update( int $term_id, string $key, string $value ): void {
		update_term_meta( $term_id, $key, $value );
	}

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
