<?php
defined( 'ABSPATH' ) || exit;

/**
 * Extends KAYAN CPT `services` with MAX ART bilingual fields.
 * Does not register a duplicate services system.
 */
final class MaxArt_Locations_Services_Meta {
	public const META_NAME_EN = 'maxart_name_en';
	public const META_STATUS  = 'maxart_service_status';

	/** @var list<string> */
	public const BLOCK_KEYS = array(
		'explanation_ar',
		'explanation_en',
		'problems_ar',
		'problems_en',
		'process_ar',
		'process_en',
		'benefits_ar',
		'benefits_en',
		'faqs_ar',
		'faqs_en',
	);

	public static function init(): void {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post_services', array( __CLASS__, 'save' ), 10, 2 );
	}

	public static function add_meta_box(): void {
		add_meta_box(
			'maxart_locations_service',
			'MAX ART — bilingual fields',
			array( __CLASS__, 'render_meta_box' ),
			'services',
			'normal',
			'high'
		);
	}

	public static function render_meta_box( WP_Post $post ): void {
		wp_nonce_field( 'maxart_service_meta_save', 'maxart_service_meta_nonce' );
		$name_en = self::get( $post->ID, self::META_NAME_EN );
		$status  = self::get( $post->ID, self::META_STATUS, 'active' );
		echo '<p><label for="maxart_name_en"><strong>English name</strong> (required before English page generation)</label><br />';
		printf(
			'<input type="text" class="widefat" id="maxart_name_en" name="maxart_name_en" value="%s" /></p>',
			esc_attr( $name_en )
		);
		echo '<p><label for="maxart_service_status"><strong>MAX ART status</strong></label><br />';
		echo '<select id="maxart_service_status" name="maxart_service_status">';
		foreach ( array( 'active' => 'Active', 'inactive' => 'Inactive' ) as $value => $label ) {
			printf(
				'<option value="%s"%s>%s</option>',
				esc_attr( $value ),
				selected( $status, $value, false ),
				esc_html( $label )
			);
		}
		echo '</select></p>';

		$labels = array(
			'explanation_ar' => 'Explanation (AR)',
			'explanation_en' => 'Explanation (EN)',
			'problems_ar'    => 'Problems (AR)',
			'problems_en'    => 'Problems (EN)',
			'process_ar'     => 'Process (AR)',
			'process_en'     => 'Process (EN)',
			'benefits_ar'    => 'Benefits (AR)',
			'benefits_en'    => 'Benefits (EN)',
			'faqs_ar'        => 'FAQs (AR)',
			'faqs_en'        => 'FAQs (EN)',
		);
		foreach ( $labels as $key => $label ) {
			$value = self::get( $post->ID, 'maxart_' . $key );
			printf(
				'<p><label for="maxart_%1$s"><strong>%2$s</strong></label><br /><textarea class="widefat" rows="4" id="maxart_%1$s" name="maxart_%1$s">%3$s</textarea></p>',
				esc_attr( $key ),
				esc_html( $label ),
				esc_textarea( $value )
			);
		}
		if ( '' === trim( $name_en ) ) {
			echo '<p style="color:#b32d2e;"><strong>English generation blocked:</strong> add an English name first.</p>';
		}
	}

	public static function save( int $post_id, WP_Post $post ): void {
		if ( ! isset( $_POST['maxart_service_meta_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( (string) $_POST['maxart_service_meta_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'maxart_service_meta_save' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$name_en = isset( $_POST['maxart_name_en'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['maxart_name_en'] ) ) : '';
		$status  = isset( $_POST['maxart_service_status'] ) ? sanitize_key( wp_unslash( (string) $_POST['maxart_service_status'] ) ) : 'active';
		if ( ! in_array( $status, array( 'active', 'inactive' ), true ) ) {
			$status = 'active';
		}
		update_post_meta( $post_id, self::META_NAME_EN, $name_en );
		update_post_meta( $post_id, self::META_STATUS, $status );

		foreach ( self::BLOCK_KEYS as $key ) {
			$field = 'maxart_' . $key;
			$raw   = isset( $_POST[ $field ] ) ? wp_unslash( (string) $_POST[ $field ] ) : '';
			update_post_meta( $post_id, $field, wp_kses_post( $raw ) );
		}
	}

	public static function get( int $post_id, string $key, string $default = '' ): string {
		$value = get_post_meta( $post_id, $key, true );
		return is_string( $value ) ? $value : $default;
	}

	public static function english_name( int $post_id ): string {
		return trim( self::get( $post_id, self::META_NAME_EN ) );
	}
}
