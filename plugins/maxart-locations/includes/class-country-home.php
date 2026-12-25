<?php
defined( 'ABSPATH' ) || exit;

/**
 * Country homepages reuse the live main homepage sections and swap in country copy.
 */
final class MaxArt_Locations_Country_Home {
	public const META = '_maxart_country_home';

	public static function init(): void {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render' ), 1 );
		add_action( 'admin_init', array( __CLASS__, 'ensure_pages' ), 20 );
	}

	/** @return array<string,array<string,mixed>> */
	public static function countries(): array {
		return array(
			'uae'          => array(
				'slug'     => 'uae',
				'name'     => 'الإمارات',
				'full'     => 'الإمارات العربية المتحدة',
				'coverage' => 'الإمارات السبع',
				'hq'       => 'دبي',
				'unit'     => 'إمارة',
				'cities'   => array( 'دبي', 'أبوظبي', 'العين', 'الشارقة', 'عجمان', 'الفجيرة', 'رأس الخيمة', 'أم القيوين', 'خورفكان', 'دبا' ),
			),
			'saudi-arabia' => array(
				'slug'     => 'saudi-arabia',
				'name'     => 'السعودية',
				'full'     => 'المملكة العربية السعودية',
				'coverage' => 'مناطق المملكة',
				'hq'       => 'الرياض',
				'unit'     => 'منطقة',
				'cities'   => array( 'الرياض', 'جدة', 'مكة', 'المدينة', 'الدمام', 'الخبر', 'الطائف', 'تبوك', 'أبها', 'جازان' ),
			),
			'qatar'        => array(
				'slug'     => 'qatar',
				'name'     => 'قطر',
				'full'     => 'قطر',
				'coverage' => 'مدن قطر',
				'hq'       => 'الدوحة',
				'unit'     => 'مدينة',
				'cities'   => array( 'الدوحة', 'الريان', 'الوكرة', 'الخور', 'لوسيل', 'الشحانية', 'أم صلال', 'مسيعيد', 'دخان', 'الخيسة' ),
			),
			'oman'         => array(
				'slug'     => 'oman',
				'name'     => 'عُمان',
				'full'     => 'سلطنة عمان',
				'coverage' => 'مدن السلطنة',
				'hq'       => 'مسقط',
				'unit'     => 'ولاية',
				'cities'   => array( 'مسقط', 'صلالة', 'صحار', 'نزوى', 'صور', 'بركاء', 'عبري', 'الرستاق', 'البريمي', 'خصب' ),
			),
			'bahrain'      => array(
				'slug'     => 'bahrain',
				'name'     => 'البحرين',
				'full'     => 'البحرين',
				'coverage' => 'مدن البحرين',
				'hq'       => 'المنامة',
				'unit'     => 'مدينة',
				'cities'   => array( 'المنامة', 'المحرق', 'الرفاع', 'مدينة عيسى', 'مدينة حمد', 'سترة', 'البديع', 'الزلاق', 'عالي', 'جدحفص' ),
			),
			'kuwait'       => array(
				'slug'     => 'kuwait',
				'name'     => 'الكويت',
				'full'     => 'الكويت',
				'coverage' => 'مدن الكويت',
				'hq'       => 'مدينة الكويت',
				'unit'     => 'منطقة',
				'cities'   => array( 'مدينة الكويت', 'حولي', 'السالمية', 'الفروانية', 'الجهراء', 'الأحمدي', 'الفحيحيل', 'الجابرية', 'صباح السالم', 'الفنيطيس' ),
			),
		);
	}

	public static function ensure_pages(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		foreach ( self::countries() as $country ) {
			self::ensure_page( $country );
		}
	}

	/** @param array<string,mixed> $country */
	private static function ensure_page( array $country ): int {
		$slug = (string) $country['slug'];
		$existing = get_page_by_path( $slug );
		if ( $existing instanceof WP_Post ) {
			if ( '1' !== (string) get_post_meta( $existing->ID, self::META, true ) ) {
				update_post_meta( $existing->ID, self::META, '1' );
				update_post_meta( $existing->ID, '_maxart_country_slug', $slug );
			}
			return (int) $existing->ID;
		}
		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'الصفحة الرئيسية — ' . (string) $country['full'],
				'post_name'    => $slug,
				'post_content' => 'الخدمات المنزلية والصيانة في ' . (string) $country['full'] . '.',
			),
			true
		);
		if ( is_wp_error( $page_id ) || ! $page_id ) {
			return 0;
		}
		update_post_meta( (int) $page_id, self::META, '1' );
		update_post_meta( (int) $page_id, '_maxart_country_slug', $slug );
		return (int) $page_id;
	}

	public static function maybe_render(): void {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ! is_singular( 'page' ) ) {
			return;
		}
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		$country = self::country_for_page( $post );
		if ( ! $country ) {
			return;
		}
		$html = self::homepage_html();
		if ( '' === $html ) {
			return;
		}
		$page_url = get_permalink( $post );
		if ( ! is_string( $page_url ) || '' === $page_url ) {
			$page_url = home_url( '/' . $country['slug'] . '/' );
		}
		echo self::localize_html( $html, $country, $page_url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/** @return array<string,mixed>|null */
	public static function country_for_page( WP_Post $post ): ?array {
		$slug = (string) get_post_meta( $post->ID, '_maxart_country_slug', true );
		if ( '' === $slug ) {
			$slug = $post->post_name;
		}
		$countries = self::countries();
		if ( isset( $countries[ $slug ] ) && ( '1' === (string) get_post_meta( $post->ID, self::META, true ) || $post->post_name === $slug ) ) {
			return $countries[ $slug ];
		}
		return null;
	}

	private static function homepage_html(): string {
		$cached = get_transient( 'maxart_country_home_source' );
		if ( is_string( $cached ) && strlen( $cached ) > 2000 ) {
			return $cached;
		}
		$response = wp_remote_get(
			home_url( '/' ),
			array(
				'timeout'     => 25,
				'redirection' => 2,
				'headers'     => array(
					'X-MaxArt-Country-Source' => '1',
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return '';
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = (string) wp_remote_retrieve_body( $response );
		$doc = stripos( $body, '<!DOCTYPE' );
		if ( false === $doc ) {
			$doc = stripos( $body, '<html' );
		}
		if ( false !== $doc && $doc > 0 ) {
			$body = substr( $body, $doc );
		}
		if ( 200 !== $code || strlen( $body ) < 2000 || false === strpos( $body, 'نغطي' ) ) {
			return '';
		}
		set_transient( 'maxart_country_home_source', $body, 5 * MINUTE_IN_SECONDS );
		return $body;
	}

	/**
	 * @param array<string,mixed> $country
	 */
	public static function localize_html( string $html, array $country, string $page_url ): string {
		$uae = self::countries()['uae'];
		if ( 'uae' !== $country['slug'] ) {
			$replacements = array(
				'الإمارات العربية المتحدة' => (string) $country['full'],
				'نغطي الإمارات السبع'      => 'نغطي ' . (string) $country['coverage'],
				'الإمارات السبع'           => (string) $country['coverage'],
				'مناخ الإمارات'            => 'مناخ ' . (string) $country['name'],
				'في الإمارات'              => 'في ' . (string) $country['name'],
				'لكل إمارة'                => 'لكل ' . (string) $country['unit'],
				'مقرنا دبي'                => 'مقرنا ' . (string) $country['hq'],
				'المقر الرئيسي في دبي'     => 'المقر الرئيسي في ' . (string) $country['hq'],
				'المقر: دبي'               => 'المقر: ' . (string) $country['hq'],
				'الإمارات'                 => (string) $country['name'],
			);
			$html = strtr( $html, $replacements );

			$source_cities = $uae['cities'];
			$target_cities = $country['cities'];
			$city_map      = array();
			foreach ( $source_cities as $index => $source_city ) {
				if ( isset( $target_cities[ $index ] ) ) {
					$city_map[ $source_city ] = $target_cities[ $index ];
				}
			}
			uksort(
				$city_map,
				static function ( $left, $right ) {
					return strlen( (string) $right ) <=> strlen( (string) $left );
				}
			);
			$html = strtr( $html, $city_map );
		}

		$title = 'الخدمات المنزلية والصيانة العامة في ' . (string) $country['name'] . ' منذ 2008';
		$html  = preg_replace( '/<title>.*?<\/title>/is', '<title>' . esc_html( $title ) . '</title>', $html, 1 ) ?? $html;
		$html  = preg_replace( '/<link rel="canonical" href="[^"]*"\s*\/?>/i', '<link rel="canonical" href="' . esc_url( $page_url ) . '" />', $html, 1 ) ?? $html;
		$html  = preg_replace( '/<meta property="og:url" content="[^"]*"\s*\/?>/i', '<meta property="og:url" content="' . esc_attr( $page_url ) . '" />', $html, 1 ) ?? $html;
		$html  = preg_replace( '/<meta property="og:title" content="[^"]*"\s*\/?>/i', '<meta property="og:title" content="' . esc_attr( $title ) . '" />', $html, 1 ) ?? $html;

		$switcher = self::switcher_html( (string) $country['slug'] );
		if ( false !== stripos( $html, '</body>' ) ) {
			$html = preg_replace( '/<\/body>/i', $switcher . '</body>', $html, 1 ) ?? $html;
		} else {
			$html .= $switcher;
		}
		return $html;
	}

	private static function switcher_html( string $current ): string {
		$links = array();
		foreach ( self::countries() as $country ) {
			$label = esc_html( (string) $country['name'] );
			$url   = esc_url( home_url( '/' . $country['slug'] . '/' ) );
			if ( $country['slug'] === $current ) {
				$links[] = '<strong>' . $label . '</strong>';
			} else {
				$links[] = '<a href="' . $url . '">' . $label . '</a>';
			}
		}
		return '<nav class="maxart-country-switch" dir="rtl" aria-label="الصفحات الرئيسية للدول" style="position:sticky;bottom:0;z-index:40;background:#0f2744;color:#fff;padding:10px 16px;display:flex;gap:12px;flex-wrap:wrap;justify-content:center;font:600 14px/1.6 sans-serif">'
			. '<span>الصفحة الرئيسية:</span>'
			. implode( '<span aria-hidden="true">·</span>', $links )
			. '</nav>';
	}
}
