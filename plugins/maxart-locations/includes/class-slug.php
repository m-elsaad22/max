<?php
defined( 'ABSPATH' ) || exit;

final class MaxArt_Locations_Slug {
	/** Reserved first-path segments that must never be used as country/city slugs. */
	private const RESERVED = array(
		'en',
		'ar',
		'services',
		'city',
		'blog',
		'ads',
		'about-us',
		'contact-us',
		'service',
		'privacy-policy',
		'wp-admin',
		'wp-content',
		'wp-json',
		'feed',
		'sitemap',
		'page',
		'search',
		'author',
		'category',
		'tag',
		'reviews',
		'faqs',
		'pricing',
		'portfolio',
		'before-after',
	);

	public static function normalize( string $slug ): string {
		$slug = strtolower( trim( $slug ) );
		$slug = str_replace( array( ' ', '_' ), '-', $slug );
		$slug = preg_replace( '/[^a-z0-9\-]+/', '', $slug ) ?? '';
		$slug = preg_replace( '/-+/', '-', $slug ) ?? '';
		return trim( $slug, '-' );
	}

	/**
	 * @return true|WP_Error
	 */
	public static function validate( string $slug, string $context = 'location', int $ignore_term_id = 0, int $ignore_post_id = 0 ) {
		$slug = self::normalize( $slug );
		if ( '' === $slug ) {
			return new WP_Error( 'maxart_slug_empty', 'الرابط المختصر مطلوب (حروف إنجليزية صغيرة وشرطات).' );
		}
		if ( ! preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug ) ) {
			return new WP_Error( 'maxart_slug_format', 'الرابط المختصر يجب أن يكون حروفاً إنجليزية صغيرة وأرقاماً وشرطات فقط.' );
		}
		if ( in_array( $slug, self::RESERVED, true ) ) {
			return new WP_Error( 'maxart_slug_reserved', 'هذا الرابط المختصر محجوز لمسارات الموقع أو صفحات موجودة.' );
		}

		// Conflict with posts/pages (any type publicly using post_name).
		$existing = get_posts(
			array(
				'name'                   => $slug,
				'post_type'              => 'any',
				'post_status'            => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'numberposts'            => 5,
				'suppress_filters'       => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		foreach ( $existing as $post ) {
			if ( (int) $post->ID === $ignore_post_id ) {
				continue;
			}
			// Hierarchical child pages may reuse city/service slugs under a parent.
			// Root-level conflicts still matter for country slugs.
			if ( 'country' === $context || (int) $post->post_parent === 0 ) {
				return new WP_Error(
					'maxart_slug_post',
					sprintf( 'الرابط المختصر مستخدم مسبقاً في %s #%d (%s).', $post->post_type, $post->ID, $post->post_title )
				);
			}
		}

		// Conflict inside our location taxonomy.
		$term = get_term_by( 'slug', $slug, MaxArt_Locations_Taxonomy::TAXONOMY );
		if ( $term instanceof WP_Term && (int) $term->term_id !== $ignore_term_id ) {
			return new WP_Error( 'maxart_slug_term', 'الرابط المختصر مستخدم مسبقاً لموقع آخر في ماكس آرت.' );
		}

		return true;
	}
}
