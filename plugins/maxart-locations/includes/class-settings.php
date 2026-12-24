<?php
defined( 'ABSPATH' ) || exit;

final class MaxArt_Locations_Settings {
	public const OPTION = 'maxart_locations_settings';

	public static function init(): void {
		// Loaded early for bridge/content.
	}

	/** @return array<string,mixed> */
	public static function all(): array {
		$opt = get_option( self::OPTION, array() );
		if ( ! is_array( $opt ) ) {
			$opt = array();
		}
		$merged = array_merge( self::defaults(), $opt );
		foreach ( self::legacy_defaults() as $key => $old ) {
			if ( isset( $opt[ $key ] ) && $opt[ $key ] === $old ) {
				$merged[ $key ] = self::defaults()[ $key ];
			}
		}
		return $merged;
	}

	/** @return array<string,string> Previous shipped defaults, upgraded automatically if never edited. */
	private static function legacy_defaults(): array {
		return array(
			'tpl_service_ar' => "نقدم خدمة {service} في {city} ضمن {country} بفريق متخصص ومعاينة واضحة قبل التنفيذ.\n\n[post_call]",
			'tpl_service_en' => "We provide {service} in {city}, {country}, with a clear site visit before work begins.\n\n[post_call]",
		);
	}

	public static function get( string $key, mixed $default = null ): mixed {
		$all = self::all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	public static function ensure_defaults(): void {
		$current = get_option( self::OPTION, null );
		if ( null === $current ) {
			update_option( self::OPTION, self::defaults(), false );
		}
	}

	/** @return array<string,mixed> */
	public static function defaults(): array {
		return array(
			'enable_en_rewrite_fix' => 0,
			'batch_size'              => 5,
			'company_prefix_ar'       => 'شركة',
			'company_suffix_en'       => 'Company',
			'person_keywords_ar'      => "نقاش\nنجار\nحداد\nكهربائي\nسباك\nفني\nعامل\nعاملات\nشغالات\nخادمات\nخدم\nمبلط\nمبيض\nسمكري\nميكانيكي\nبناء\nمعلم\nصباغ\nبنشر\nمقاول",
			'tpl_service_ar'          => "{service} في {city} ضمن {country}: فريق متخصص ومعاينة واضحة قبل التنفيذ.\n\n[post_call]",
			'tpl_service_person_ar'   => "هل تبحث عن {service} في {city}؟ نوفر لك محترفاً متخصصاً في {country} مع معاينة واضحة قبل التنفيذ.\n\n[post_call]",
			'tpl_service_person_en'   => "Looking for a {service} in {city}? We send an experienced professional in {country} with a clear visit before work begins.\n\n[post_call]",
			'tpl_service_en'          => "{service} in {city}, {country}: a specialised team with a clear site visit before work begins.\n\n[post_call]",
			'tpl_city_ar'             => "خدمات ماكس آرت في {city}، {country}.\n\n[maxart_city_services]\n\n[post_call]",
			'tpl_city_en'             => "MAX ART services in {city}, {country}.\n\n[maxart_city_services]\n\n[post_call]",
			'tpl_country_ar'          => "تغطية ماكس آرت في {country}.\n\n[maxart_country_cities]\n\n[post_call]",
			'tpl_country_en'          => "MAX ART coverage in {country}.\n\n[maxart_country_cities]\n\n[post_call]",
			'seo_title_service_ar'    => '{service} في {city} | ماكس آرت',
			'seo_title_service_en'    => '{service} in {city} | MAX ART',
			'seo_title_city_ar'       => 'خدمات {city} | ماكس آرت',
			'seo_title_city_en'       => '{city} Services | MAX ART',
			'seo_title_country_ar'    => 'خدمات {country} | ماكس آرت',
			'seo_title_country_en'    => '{country} Services | MAX ART',
			'seo_desc_service_ar'     => 'اطلب {service} في {city}، {country}. معاينة وخطة عمل واضحة.',
			'seo_desc_service_en'     => 'Request {service} in {city}, {country}. Clear visit and work plan.',
			'seo_desc_city_ar'        => 'تعرّف على خدمات ماكس آرت في {city}.',
			'seo_desc_city_en'        => 'Explore MAX ART services in {city}.',
			'seo_desc_country_ar'     => 'تعرّف على مدن وخدمات ماكس آرت في {country}.',
			'seo_desc_country_en'     => 'Explore MAX ART cities and services in {country}.',
		);
	}

	/** @param array<string,mixed> $data */
	public static function update( array $data ): void {
		$merged = array_merge( self::all(), $data );
		$merged['enable_en_rewrite_fix'] = empty( $merged['enable_en_rewrite_fix'] ) ? 0 : 1;
		$merged['batch_size'] = max( 1, min( 25, (int) $merged['batch_size'] ) );
		$keys = array(
			'company_prefix_ar', 'company_suffix_en', 'person_keywords_ar', 'tpl_service_person_ar', 'tpl_service_person_en',
			'tpl_service_ar', 'tpl_service_en', 'tpl_city_ar', 'tpl_city_en', 'tpl_country_ar', 'tpl_country_en',
			'seo_title_service_ar', 'seo_title_service_en', 'seo_title_city_ar', 'seo_title_city_en',
			'seo_title_country_ar', 'seo_title_country_en',
			'seo_desc_service_ar', 'seo_desc_service_en', 'seo_desc_city_ar', 'seo_desc_city_en',
			'seo_desc_country_ar', 'seo_desc_country_en',
		);
		foreach ( $keys as $key ) {
			if ( isset( $merged[ $key ] ) ) {
				$merged[ $key ] = wp_kses_post( (string) $merged[ $key ] );
			}
		}
		update_option( self::OPTION, $merged, false );
	}

	public static function en_rewrite_enabled(): bool {
		return (int) self::get( 'enable_en_rewrite_fix', 0 ) === 1;
	}
}
