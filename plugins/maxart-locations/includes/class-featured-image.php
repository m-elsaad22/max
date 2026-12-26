<?php
defined( 'ABSPATH' ) || exit;

/**
 * Assigns one of the approved Max Art images as the featured image.
 */
final class MaxArt_Locations_Featured_Image {
	public const FILES = array(
		'2026/12/293589.webp',
		'2026/12/cropped-293585.webp',
		'2026/12/293585.webp',
	);

	/** @var list<int>|null */
	private static ?array $ids = null;

	public static function assign( int $post_id ): void {
		if ( $post_id < 1 || has_post_thumbnail( $post_id ) ) {
			return;
		}
		$attachment_id = self::pick( $post_id );
		if ( $attachment_id > 0 ) {
			set_post_thumbnail( $post_id, $attachment_id );
		}
	}

	public static function pick( int $seed ): int {
		$ids = self::attachment_ids();
		if ( ! $ids ) {
			return 0;
		}
		$index = abs( $seed ) % count( $ids );
		return (int) $ids[ $index ];
	}

	/** @return list<int> */
	private static function attachment_ids(): array {
		if ( null !== self::$ids ) {
			return self::$ids;
		}
		self::$ids = array();
		foreach ( self::FILES as $file ) {
			$id = self::find_attachment( $file );
			if ( $id > 0 ) {
				self::$ids[] = $id;
			}
		}
		return self::$ids;
	}

	private static function find_attachment( string $file ): int {
		$uploads = wp_get_upload_dir();
		$base    = isset( $uploads['baseurl'] ) ? untrailingslashit( (string) $uploads['baseurl'] ) : '';
		if ( '' !== $base ) {
			$id = attachment_url_to_postid( $base . '/' . ltrim( $file, '/' ) );
			if ( $id > 0 ) {
				return $id;
			}
		}

		$found = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'     => '_wp_attached_file',
						'value'   => $file,
						'compare' => '=',
					),
				),
			)
		);
		return $found ? (int) $found[0] : 0;
	}
}
