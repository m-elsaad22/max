<?php
defined( 'ABSPATH' ) || exit;

final class MaxArt_Locations_Undo {
	public static function init(): void {
		add_action( 'wp_ajax_maxart_undo_batch', array( __CLASS__, 'ajax_undo_batch' ) );
	}

	public static function ajax_undo_batch(): void {
		MaxArt_Locations_Generator::ajax_guard();
		if ( ! current_user_can( 'manage_options' ) ) {
			MaxArt_Locations_Generator::send_clean( false, array( 'message' => 'غير مسموح' ), 403 );
		}
		if ( ! check_ajax_referer( 'maxart_undo', 'nonce', false ) ) {
			MaxArt_Locations_Generator::send_clean( false, array( 'message' => 'انتهت صلاحية الصفحة. حدّث الصفحة (F5) ثم أعد المحاولة.' ), 403 );
		}
		$confirm = isset( $_POST['confirm'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['confirm'] ) ) : '';
		if ( 'TRASH_GENERATED' !== $confirm ) {
			MaxArt_Locations_Generator::send_clean( false, array( 'message' => 'عبارة التأكيد غير مطابقة.' ), 400 );
		}
		$batch = isset( $_POST['batch_size'] ) ? absint( $_POST['batch_size'] ) : 20;
		$batch = max( 1, min( 50, $batch ) );

		$q = new WP_Query(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => $batch,
				'fields'         => 'ids',
				'lang'           => '',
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
		MaxArt_Locations_Generator::send_clean(
			true,
			array(
				'trashed'   => $trashed,
				'count'     => count( $trashed ),
				'remaining' => $remaining,
			)
		);
	}
}
