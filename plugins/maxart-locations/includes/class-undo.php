<?php
defined( 'ABSPATH' ) || exit;

final class MaxArt_Locations_Undo {
	public static function init(): void {
		add_action( 'wp_ajax_maxart_undo_batch', array( __CLASS__, 'ajax_undo_batch' ) );
	}

	public static function ajax_undo_batch(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Forbidden' ), 403 );
		}
		check_ajax_referer( 'maxart_undo', 'nonce' );
		$confirm = isset( $_POST['confirm'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['confirm'] ) ) : '';
		if ( 'TRASH_GENERATED' !== $confirm ) {
			wp_send_json_error( array( 'message' => 'Confirmation phrase mismatch.' ), 400 );
		}
		$batch = isset( $_POST['batch_size'] ) ? absint( $_POST['batch_size'] ) : 20;
		$batch = max( 1, min( 50, $batch ) );

		$q = new WP_Query(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => $batch,
				'fields'         => 'ids',
				'meta_key'       => '_maxart_generated',
				'meta_value'     => '1',
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		$trashed = array();
		foreach ( $q->posts as $id ) {
			$id = (int) $id;
			if ( '1' !== (string) get_post_meta( $id, '_maxart_generated', true ) ) {
				continue;
			}
			$r = wp_trash_post( $id );
			if ( $r ) {
				$trashed[] = $id;
			}
		}
		$remaining = MaxArt_Locations_Generator::count_generated();
		wp_send_json_success(
			array(
				'trashed'   => $trashed,
				'count'     => count( $trashed ),
				'remaining' => $remaining,
			)
		);
	}
}
