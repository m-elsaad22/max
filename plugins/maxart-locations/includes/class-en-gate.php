<?php
defined( 'ABSPATH' ) || exit;

/**
 * Blocks English page generation when a service has no English name.
 */
final class MaxArt_Locations_En_Gate {
	public static function service_allows_english( int $service_id ): bool {
		if ( $service_id < 1 ) {
			return false;
		}
		$post = get_post( $service_id );
		if ( ! $post || 'services' !== $post->post_type ) {
			return false;
		}
		return MaxArt_Locations_Services_Meta::english_name( $service_id ) !== '';
	}

	/**
	 * @param list<int> $service_ids
	 * @return list<array{id:int,title:string,reason:string}>
	 */
	public static function blocked_services( array $service_ids ): array {
		$blocked = array();
		foreach ( $service_ids as $id ) {
			$id = (int) $id;
			if ( self::service_allows_english( $id ) ) {
				continue;
			}
			$post = get_post( $id );
			$blocked[] = array(
				'id'     => $id,
				'title'  => $post ? (string) $post->post_title : (string) $id,
				'reason' => 'Missing English name (maxart_name_en).',
			);
		}
		return $blocked;
	}
}
