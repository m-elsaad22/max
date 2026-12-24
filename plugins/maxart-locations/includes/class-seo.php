<?php
defined( 'ABSPATH' ) || exit;

final class MaxArt_Locations_Seo {
	public static function init(): void {
		add_action( 'wp_head', array( __CLASS__, 'output_hreflang' ), 5 );
		add_filter( 'rank_math/frontend/robots', array( __CLASS__, 'filter_robots' ) );
		add_filter( 'rank_math/frontend/canonical', array( __CLASS__, 'filter_canonical' ) );
		add_filter( 'rank_math/frontend/title', array( __CLASS__, 'filter_title' ) );
		add_filter( 'rank_math/frontend/description', array( __CLASS__, 'filter_description' ) );
		add_filter( 'rank_math/sitemap/entry', array( __CLASS__, 'filter_sitemap_entry' ), 10, 3 );
		add_filter( 'wp_get_nav_menu_items', array( __CLASS__, 'noop_nav' ), 10, 1 );
	}

	/** @param mixed $items */
	public static function noop_nav( $items ) {
		return $items;
	}

	/**
	 * @param array{type:string,lang:string,country:WP_Term,city?:?WP_Term,service?:?WP_Post} $ctx
	 */
	public static function apply_to_page( int $page_id, array $ctx ): void {
		$vars = MaxArt_Locations_Content::vars( $ctx );
		$type = $ctx['type'];
		$lang = $ctx['lang'];
		$seo_type  = 'city' === $type ? 'city' : $type;
		$title_key = sprintf( 'seo_title_%s_%s', $seo_type, $lang );
		$desc_key  = sprintf( 'seo_desc_%s_%s', $seo_type, $lang );
		$title = MaxArt_Locations_Content::apply_vars( (string) MaxArt_Locations_Settings::get( $title_key, '' ), $vars );
		$desc  = MaxArt_Locations_Content::apply_vars( (string) MaxArt_Locations_Settings::get( $desc_key, '' ), $vars );
		if ( '' === $title ) {
			$title = MaxArt_Locations_Content::build_page_title( $ctx );
		}
		update_post_meta( $page_id, 'rank_math_title', $title );
		update_post_meta( $page_id, 'rank_math_description', $desc );
		$permalink = get_permalink( $page_id );
		if ( is_string( $permalink ) && $permalink ) {
			update_post_meta( $page_id, 'rank_math_canonical_url', $permalink );
		}
		$noindex = '1' === (string) get_post_meta( $page_id, '_maxart_noindex', true );
		$robots  = $noindex ? array( 'noindex', 'follow' ) : array( 'index', 'follow' );
		update_post_meta( $page_id, 'rank_math_robots', $robots );
	}

	/** @param mixed $robots */
	public static function filter_robots( $robots ) {
		if ( ! is_singular( 'page' ) ) {
			return $robots;
		}
		$id = get_queried_object_id();
		if ( '1' !== (string) get_post_meta( $id, '_maxart_generated', true ) ) {
			return $robots;
		}
		if ( '1' === (string) get_post_meta( $id, '_maxart_noindex', true ) ) {
			if ( is_array( $robots ) ) {
				$robots['index'] = 'noindex';
			} elseif ( is_string( $robots ) ) {
				$robots = 'noindex, follow';
			}
		}
		return $robots;
	}

	/** @param mixed $canonical */
	public static function filter_canonical( $canonical ) {
		if ( ! is_singular( 'page' ) ) {
			return $canonical;
		}
		$id = get_queried_object_id();
		if ( '1' !== (string) get_post_meta( $id, '_maxart_generated', true ) ) {
			return $canonical;
		}
		$self = get_permalink( $id );
		return $self ? $self : $canonical;
	}

	/** @param mixed $title */
	public static function filter_title( $title ) {
		return $title;
	}

	/** @param mixed $description */
	public static function filter_description( $description ) {
		return $description;
	}

	/**
	 * Exclude noindexed generated pages from Rank Math sitemap entries when possible.
	 *
	 * @param mixed $url
	 * @param mixed $type
	 * @param mixed $object
	 * @return mixed
	 */
	public static function filter_sitemap_entry( $url, $type, $object ) {
		if ( ! is_object( $object ) || empty( $object->ID ) ) {
			return $url;
		}
		$id = (int) $object->ID;
		if ( '1' === (string) get_post_meta( $id, '_maxart_generated', true ) && '1' === (string) get_post_meta( $id, '_maxart_noindex', true ) ) {
			return false;
		}
		return $url;
	}

	public static function output_hreflang(): void {
		if ( ! is_singular( 'page' ) ) {
			return;
		}
		$id = get_queried_object_id();
		if ( '1' !== (string) get_post_meta( $id, '_maxart_generated', true ) ) {
			return;
		}
		if ( 'publish' !== get_post_status( $id ) ) {
			return;
		}
		$lang = (string) get_post_meta( $id, '_maxart_lang', true );
		$twin = absint( get_post_meta( $id, '_maxart_twin_id', true ) );
		if ( ! $twin ) {
			$type = (string) get_post_meta( $id, '_maxart_type', true );
			$country_id = absint( get_post_meta( $id, '_maxart_country_id', true ) );
			$city_id = absint( get_post_meta( $id, '_maxart_city_id', true ) );
			$service_id = absint( get_post_meta( $id, '_maxart_service_id', true ) );
			$other = 'ar' === $lang ? 'en' : 'ar';
			$twin = MaxArt_Locations_Generator::find_by_identity(
				MaxArt_Locations_Generator::identity( $type, $other, $country_id, $city_id, $service_id )
			);
		}
		if ( ! $twin || 'publish' !== get_post_status( $twin ) ) {
			return;
		}
		$twin_lang = (string) get_post_meta( $twin, '_maxart_lang', true );
		$self_url = get_permalink( $id );
		$twin_url = get_permalink( $twin );
		if ( ! $self_url || ! $twin_url || ! $lang || ! $twin_lang ) {
			return;
		}
		printf( '<link rel="alternate" hreflang="%s" href="%s" />' . "\n", esc_attr( $lang ), esc_url( $self_url ) );
		printf( '<link rel="alternate" hreflang="%s" href="%s" />' . "\n", esc_attr( $twin_lang ), esc_url( $twin_url ) );
		printf( '<link rel="alternate" hreflang="x-default" href="%s" />' . "\n", esc_url( 'ar' === $lang ? $self_url : $twin_url ) );
	}
}
