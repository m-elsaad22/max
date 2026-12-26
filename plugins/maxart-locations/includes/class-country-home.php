<?php
defined( 'ABSPATH' ) || exit;

/**
 * Country homepages reuse the live main homepage sections and swap in country copy.
 */
final class MaxArt_Locations_Country_Home {
	public const META = '_maxart_country_home';

	public static function init(): void {
		add_action( 'template_redirect', array( __CLASS__, 'start_buffer' ), 0 );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render' ), 1 );
		add_action( 'admin_init', array( __CLASS__, 'ensure_pages' ), 20 );
	}

	public static function start_buffer(): void {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || self::is_country_source_request() ) {
			return;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return;
		}
		ob_start( array( __CLASS__, 'inject_buffer' ) );
	}

	public static function inject_buffer( string $html, int $phase = 0 ): string {
		unset( $phase );
		if ( '' === $html || false === stripos( $html, '<header' ) ) {
			return $html;
		}
		$html = self::strip_bottom_switcher( $html );
		return self::inject_header_switcher( $html, self::current_country_slug() );
	}

	/** @return array<string,array<string,mixed>> */
	public static function countries(): array {
		return array(
			'uae'          => array(
				'slug'     => 'uae',
				'name'     => 'الإمارات',
				'name_en'  => 'UAE',
				'full'     => 'الإمارات العربية المتحدة',
				'coverage' => 'الإمارات السبع',
				'hq'       => 'دبي',
				'unit'     => 'إمارة',
				'cities'   => array( 'دبي', 'أبوظبي', 'العين', 'الشارقة', 'عجمان', 'الفجيرة', 'رأس الخيمة', 'أم القيوين', 'خورفكان', 'دبا' ),
			),
			'saudi-arabia' => array(
				'slug'     => 'saudi-arabia',
				'name'     => 'السعودية',
				'name_en'  => 'Saudi Arabia',
				'full'     => 'المملكة العربية السعودية',
				'coverage' => 'مناطق المملكة',
				'hq'       => 'الرياض',
				'unit'     => 'منطقة',
				'cities'   => array( 'الرياض', 'جدة', 'مكة', 'المدينة', 'الدمام', 'الخبر', 'الطائف', 'تبوك', 'أبها', 'جازان' ),
			),
			'qatar'        => array(
				'slug'     => 'qatar',
				'name'     => 'قطر',
				'name_en'  => 'Qatar',
				'full'     => 'قطر',
				'coverage' => 'مدن قطر',
				'hq'       => 'الدوحة',
				'unit'     => 'مدينة',
				'cities'   => array( 'الدوحة', 'الريان', 'الوكرة', 'الخور', 'لوسيل', 'الشحانية', 'أم صلال', 'مسيعيد', 'دخان', 'الخيسة' ),
			),
			'oman'         => array(
				'slug'     => 'oman',
				'name'     => 'عُمان',
				'name_en'  => 'Oman',
				'full'     => 'سلطنة عمان',
				'coverage' => 'مدن السلطنة',
				'hq'       => 'مسقط',
				'unit'     => 'ولاية',
				'cities'   => array( 'مسقط', 'صلالة', 'صحار', 'نزوى', 'صور', 'بركاء', 'عبري', 'الرستاق', 'البريمي', 'خصب' ),
			),
			'bahrain'      => array(
				'slug'     => 'bahrain',
				'name'     => 'البحرين',
				'name_en'  => 'Bahrain',
				'full'     => 'البحرين',
				'coverage' => 'مدن البحرين',
				'hq'       => 'المنامة',
				'unit'     => 'مدينة',
				'cities'   => array( 'المنامة', 'المحرق', 'الرفاع', 'مدينة عيسى', 'مدينة حمد', 'سترة', 'البديع', 'الزلاق', 'عالي', 'جدحفص' ),
			),
			'kuwait'       => array(
				'slug'     => 'kuwait',
				'name'     => 'الكويت',
				'name_en'  => 'Kuwait',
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
		if ( get_transient( 'maxart_country_homes_ready' ) ) {
			return;
		}
		foreach ( self::countries() as $country ) {
			self::ensure_page( $country );
		}
		set_transient( 'maxart_country_homes_ready', 1, 6 * HOUR_IN_SECONDS );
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
			return self::strip_header_switcher( self::strip_bottom_switcher( $cached ) );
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
		$body = self::strip_bottom_switcher( $body );
		$body = self::strip_header_switcher( $body );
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
		return self::strip_bottom_switcher( $html );
	}

	private static function is_country_source_request(): bool {
		return ! empty( $_SERVER['HTTP_X_MAXART_COUNTRY_SOURCE'] );
	}

	private static function current_country_slug(): string {
		$request = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( (string) $_SERVER['REQUEST_URI'], PHP_URL_PATH ) : '';
		$request = trim( rawurldecode( $request ), '/' );
		if ( str_starts_with( $request, 'en/' ) ) {
			$request = substr( $request, 3 );
		}
		$countries = self::countries();
		if ( isset( $countries[ $request ] ) ) {
			return $request;
		}
		if ( '' === $request || 'en' === $request || is_front_page() || is_home() ) {
			return 'uae';
		}
		if ( is_singular( 'page' ) ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post ) {
				$country = self::country_for_page( $post );
				if ( $country ) {
					return (string) $country['slug'];
				}
			}
		}
		return '';
	}

	private static function strip_bottom_switcher( string $html ): string {
		return preg_replace( '/<nav class="maxart-country-switch"[\s\S]*?<\/nav>/i', '', $html ) ?? $html;
	}

	private static function strip_header_switcher( string $html ): string {
		return preg_replace( '/<div class="maxart-country-switch-header"[\s\S]*?<\/script>/i', '', $html ) ?? $html;
	}

	private static function inject_header_switcher( string $html, string $current ): string {
		$html = self::strip_header_switcher( $html );
		$markup = self::header_switcher_html( $current, $html );
		$anchor = '<div class="rukn-lc kayan-header-lang"';
		$pos    = strpos( $html, $anchor );
		if ( false !== $pos ) {
			return substr( $html, 0, $pos ) . $markup . substr( $html, $pos );
		}
		if ( preg_match( '/<div class="nav-cta">/i', $html, $match, PREG_OFFSET_CAPTURE ) ) {
			$insert_at = $match[0][1] + strlen( $match[0][0] );
			return substr( $html, 0, $insert_at ) . $markup . substr( $html, $insert_at );
		}
		return $html;
	}

	private static function header_switcher_html( string $current, string $html ): string {
		$english = (bool) preg_match( '/<html[^>]*\slang=("|\')en/i', $html );
		$label   = $english ? 'Switch country' : 'تبديل الدولة';
		$heading = $english ? 'Country' : 'الدولة';
		$items   = '';
		foreach ( self::countries() as $country ) {
			$slug  = (string) $country['slug'];
			$name  = $english ? (string) ( $country['name_en'] ?? $country['name'] ) : (string) $country['name'];
			$url   = 'uae' === $slug ? home_url( '/' ) : home_url( '/' . $slug . '/' );
			$on    = $slug === $current;
			$items .= '<a class="maxart-country-item' . ( $on ? ' is-on' : '' ) . '" href="' . esc_url( $url ) . '" role="menuitem"' . ( $on ? ' aria-current="page"' : '' ) . '>'
				. '<span class="maxart-country-name">' . esc_html( $name ) . '</span>'
				. '<i class="fas fa-check maxart-country-check" aria-hidden="true"></i>'
				. '</a>';
		}
		$globe = '<svg class="maxart-country-globe" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M3 12h18M12 3c2.6 2.8 3.9 5.8 3.9 9s-1.3 6.2-3.9 9c-2.6-2.8-3.9-5.8-3.9-9S9.4 5.8 12 3z" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>';
		return '<div class="maxart-country-switch-header" dir="' . ( $english ? 'ltr' : 'rtl' ) . '">'
			. '<button type="button" class="icon-btn maxart-country-btn" aria-haspopup="true" aria-expanded="false" aria-label="' . esc_attr( $label ) . '">' . $globe . '</button>'
			. '<div class="maxart-country-menu" role="menu"><div class="maxart-country-h">' . $globe . '<span>' . esc_html( $heading ) . '</span></div>'
			. $items
			. '</div></div>'
			. '<style id="maxart-country-switch-css">'
			. '.maxart-country-switch-header{position:relative;display:inline-flex;align-items:center;margin:0 2px;z-index:40}'
			. '.maxart-country-switch-header.open{z-index:90}'
			. '.maxart-country-btn{width:46px;height:46px;border-radius:13px;border:1.5px solid rgba(255,255,255,.35);background:rgba(255,255,255,.16);color:#fff;display:inline-flex;align-items:center;justify-content:center;cursor:pointer}'
			. '.maxart-country-btn:hover,.maxart-country-switch-header.open .maxart-country-btn{border-color:#fff;background:rgba(255,255,255,.28)}'
			. 'header.scrolled .maxart-country-btn{background:rgba(1,64,152,.08);color:#014098;border-color:rgba(1,64,152,.18)}'
			. 'header.scrolled .maxart-country-btn:hover,header.scrolled .maxart-country-switch-header.open .maxart-country-btn{background:linear-gradient(135deg,#014098,#2e9df7);color:#fff;border-color:transparent}'
			. '.maxart-country-menu{display:none;position:absolute;top:calc(100% + 8px);inset-inline-end:0;min-width:210px;background:#fff;color:#1f2937;border-radius:18px;box-shadow:0 18px 40px rgba(15,39,68,.16);padding:10px 8px 8px;text-align:start}'
			. '.maxart-country-switch-header.open .maxart-country-menu{display:block}'
			. '.maxart-country-h{display:flex;align-items:center;gap:8px;padding:6px 10px 8px;font-family:Cairo,sans-serif;font-weight:800;font-size:15px;color:#014098}'
			. '.maxart-country-globe{display:block;flex:none}'
			. '.maxart-country-h .maxart-country-globe{color:#2e9df7}'
			. '.maxart-country-item{display:flex;align-items:center;gap:10px;width:100%;padding:9px 10px;border-radius:12px;color:#1f2937;font-size:15px;font-weight:600;text-decoration:none}'
			. '.maxart-country-item:hover{background:#f4f7fb}'
			. '.maxart-country-item.is-on{background:rgba(46,157,247,.12);color:#014098}'
			. '.maxart-country-name{flex:1;text-align:start}'
			. '.maxart-country-check{width:18px;color:#2e9df7;font-size:14px;visibility:hidden}'
			. '.maxart-country-item.is-on .maxart-country-check{visibility:visible}'
			. '@media(max-width:768px){.maxart-country-menu{inset-inline-end:0;min-width:190px}}'
			. '</style>'
			. '<script>(function(){function closeAll(){document.querySelectorAll(".maxart-country-switch-header").forEach(function(n){n.classList.remove("open");var b=n.querySelector(".maxart-country-btn");if(b)b.setAttribute("aria-expanded","false");});}document.addEventListener("click",function(e){var btn=e.target.closest&&e.target.closest(".maxart-country-btn");if(btn){e.preventDefault();e.stopPropagation();var root=btn.closest(".maxart-country-switch-header");var open=root.classList.contains("open");closeAll();if(!open){root.classList.add("open");btn.setAttribute("aria-expanded","true");}return;}if(!e.target.closest||!e.target.closest(".maxart-country-switch-header"))closeAll();},true);})();</script>';
	}
}
