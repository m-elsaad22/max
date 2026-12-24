<?php
defined( 'ABSPATH' ) || exit;

/**
 * Extends KAYAN CPT `services` with MAX ART bilingual fields.
 * Does not register a duplicate services system.
 */
final class MaxArt_Locations_Services_Meta {
	public const META_NAME_EN = 'maxart_name_en';
	public const META_STATUS  = 'maxart_service_status';
	public const META_KIND    = 'maxart_service_kind';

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
			'ماكس آرت — حقول ثنائية اللغة',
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
		echo '<div dir="rtl" class="maxart-service-meta">';
		echo '<p class="description">هذه الحقول تُستخدم في صفحات المواقع المولَّدة. الاسم الإنجليزي إلزامي قبل توليد أي صفحة إنجليزية لهذه الخدمة.</p>';
		echo '<p><label for="maxart_name_en"><strong>الاسم بالإنجليزية</strong></label><br />';
		printf(
			'<input type="text" class="widefat" id="maxart_name_en" name="maxart_name_en" value="%s" /></p>',
			esc_attr( $name_en )
		);
		echo '<p class="description">مثال: Gypsum Board Ceiling. بدون هذا الحقل تُحظر النسخة الإنجليزية تلقائياً.</p>';
		$kind_setting = self::kind_setting( $post->ID );
		echo '<p><label for="maxart_service_kind"><strong>تصنيف الخدمة</strong></label><br />';
		echo '<select id="maxart_service_kind" name="maxart_service_kind">';
		foreach ( self::kind_options() as $value => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( $kind_setting, $value, false ), esc_html( $label ) );
		}
		echo '</select><br /><span class="description">«شركة»: يُضاف قبل اسم الخدمة كلمة شركة (مثل: شركة تنظيف). «شخص/حرفي»: بدون كلمة شركة (مثل: نجار، سباك). «تلقائي»: تُحدَّد من الاسم حسب قائمة الكلمات في الإعدادات.</span></p>';
		echo '<p><label for="maxart_service_status"><strong>حالة الخدمة في ماكس آرت</strong></label><br />';
		echo '<select id="maxart_service_status" name="maxart_service_status">';
		foreach ( array( 'active' => 'نشط', 'inactive' => 'غير نشط' ) as $value => $label ) {
			printf(
				'<option value="%s"%s>%s</option>',
				esc_attr( $value ),
				selected( $status, $value, false ),
				esc_html( $label )
			);
		}
		echo '</select></p>';

		$labels = array(
			'explanation_ar' => array( 'شرح الخدمة (عربي)', 'فقرة توضح طبيعة الخدمة للزائر العربي.' ),
			'explanation_en' => array( 'شرح الخدمة (إنجليزي)', 'فقرة توضح طبيعة الخدمة للزائر الإنجليزي.' ),
			'problems_ar'    => array( 'المشكلات التي نحلّها (عربي)', 'ما المشاكل التي تعالجها الخدمة؟' ),
			'problems_en'    => array( 'المشكلات التي نحلّها (إنجليزي)', 'What problems does this service solve?' ),
			'process_ar'     => array( 'خطوات العمل (عربي)', 'كيف تتم الخدمة خطوة بخطوة؟' ),
			'process_en'     => array( 'خطوات العمل (إنجليزي)', 'How the service is delivered step by step.' ),
			'benefits_ar'    => array( 'الفوائد (عربي)', 'مزايا اختيار ماكس آرت لهذه الخدمة.' ),
			'benefits_en'    => array( 'الفوائد (إنجليزي)', 'Benefits of choosing MAX ART for this service.' ),
			'faqs_ar'        => array( 'أسئلة شائعة (عربي)', 'سؤال وجواب مختصر يظهر في صفحة الخدمة.' ),
			'faqs_en'        => array( 'أسئلة شائعة (إنجليزي)', 'Short FAQ block for the English page.' ),
		);
		foreach ( $labels as $key => $meta ) {
			$value = self::get( $post->ID, 'maxart_' . $key );
			printf(
				'<p><label for="maxart_%1$s"><strong>%2$s</strong></label><br /><textarea class="widefat" rows="4" id="maxart_%1$s" name="maxart_%1$s">%3$s</textarea><br /><span class="description">%4$s</span></p>',
				esc_attr( $key ),
				esc_html( $meta[0] ),
				esc_textarea( $value ),
				esc_html( $meta[1] )
			);
		}
		if ( '' === trim( $name_en ) ) {
			echo '<p style="color:#b32d2e;"><strong>توليد الإنجليزية محظور:</strong> أضف الاسم الإنجليزي أولاً.</p>';
		}
		echo '</div>';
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
		$kind = isset( $_POST['maxart_service_kind'] ) ? sanitize_key( wp_unslash( (string) $_POST['maxart_service_kind'] ) ) : 'auto';
		update_post_meta( $post_id, self::META_KIND, in_array( $kind, array( 'auto', 'company', 'person' ), true ) ? $kind : 'auto' );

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

	/** @return array<string,string> */
	public static function kind_options(): array {
		return array(
			'auto'    => 'تلقائي (حسب الاسم)',
			'company' => 'شركة (يُضاف: شركة …)',
			'person'  => 'شخص / حرفي (بدون كلمة شركة)',
		);
	}

	public static function kind_setting( int $post_id ): string {
		$v = self::get( $post_id, self::META_KIND, 'auto' );
		return in_array( $v, array( 'auto', 'company', 'person' ), true ) ? $v : 'auto';
	}

	/** Effective kind: company or person. */
	public static function kind( int $post_id ): string {
		$setting = self::kind_setting( $post_id );
		if ( 'auto' !== $setting ) {
			return $setting;
		}
		$post = get_post( $post_id );
		return $post && self::title_looks_like_person( $post->post_title ) ? 'person' : 'company';
	}

	public static function title_looks_like_person( string $title ): bool {
		$raw = (string) MaxArt_Locations_Settings::get( 'person_keywords_ar', '' );
		$keywords = array_filter( array_map( 'trim', preg_split( '/[\r\n,،]+/u', $raw ) ?: array() ) );
		if ( ! $keywords ) {
			return false;
		}
		$words = preg_split( '/\s+/u', trim( $title ) ) ?: array();
		foreach ( $words as $word ) {
			if ( in_array( $word, $keywords, true ) ) {
				return true;
			}
		}
		return false;
	}

	/** Service name as shown on generated pages (company gets prefix/suffix). */
	public static function display_name( WP_Post $service, string $lang ): string {
		$id   = (int) $service->ID;
		$base = $service->post_title;
		if ( 'en' === $lang ) {
			$en = self::english_name( $id );
			if ( '' !== $en ) {
				$base = $en;
			}
		}
		if ( 'company' !== self::kind( $id ) || str_starts_with( $base, 'مكتب' ) ) {
			return $base;
		}
		if ( 'en' === $lang ) {
			$suffix = trim( (string) MaxArt_Locations_Settings::get( 'company_suffix_en', 'Company' ) );
			if ( '' === $suffix || false !== stripos( $base, $suffix ) ) {
				return $base;
			}
			return $base . ' ' . $suffix;
		}
		$prefix = trim( (string) MaxArt_Locations_Settings::get( 'company_prefix_ar', 'شركة' ) );
		if ( '' === $prefix || str_starts_with( $base, $prefix ) ) {
			return $base;
		}
		return $prefix . ' ' . $base;
	}
}
