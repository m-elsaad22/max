<?php
defined( 'ABSPATH' ) || exit;

/**
 * One-time seed of countries and cities. Never creates pages.
 * Dibba is intentionally omitted per Stage 2 approval.
 */
final class MaxArt_Locations_Seed {
	public const OPTION_KEY = 'maxart_locations_seeded_v1';

	public static function run_once(): void {
		if ( get_option( self::OPTION_KEY ) ) {
			return;
		}
		self::seed();
		update_option( self::OPTION_KEY, time(), false );
	}

	public static function seed(): void {
		foreach ( self::dataset() as $country ) {
			$country_id = self::ensure_term(
				$country['name_ar'],
				$country['slug'],
				0,
				array(
					'maxart_name_en'  => $country['name_en'],
					'maxart_iso'      => $country['iso'],
					'maxart_intro_ar' => '',
					'maxart_intro_en' => '',
					'maxart_status'   => 'active',
				)
			);
			if ( $country_id < 1 ) {
				continue;
			}
			foreach ( $country['cities'] as $city ) {
				self::ensure_term(
					$city['name_ar'],
					$city['slug'],
					$country_id,
					array(
						'maxart_name_en'  => $city['name_en'],
						'maxart_intro_ar' => '',
						'maxart_intro_en' => '',
						'maxart_status'   => 'active',
					)
				);
			}
		}
	}

	/**
	 * @param array<string,string> $meta
	 */
	private static function ensure_term( string $name_ar, string $slug, int $parent, array $meta ): int {
		$slug = MaxArt_Locations_Slug::normalize( $slug );
		$existing = get_term_by( 'slug', $slug, MaxArt_Locations_Taxonomy::TAXONOMY );
		if ( $existing instanceof WP_Term ) {
			$term_id = (int) $existing->term_id;
		} else {
			$result = wp_insert_term(
				$name_ar,
				MaxArt_Locations_Taxonomy::TAXONOMY,
				array(
					'slug'   => $slug,
					'parent' => $parent,
				)
			);
			if ( is_wp_error( $result ) ) {
				return 0;
			}
			$term_id = (int) $result['term_id'];
		}
		foreach ( $meta as $key => $value ) {
			MaxArt_Locations_Taxonomy::meta_update( $term_id, $key, $value );
		}
		return $term_id;
	}

	/**
	 * @return list<array{iso:string,slug:string,name_en:string,name_ar:string,cities:list<array{slug:string,name_en:string,name_ar:string}>}>
	 */
	public static function dataset(): array {
		return array(
			array(
				'iso'     => 'AE',
				'slug'    => 'uae',
				'name_en' => 'United Arab Emirates',
				'name_ar' => 'الإمارات العربية المتحدة',
				'cities'  => array(
					array( 'slug' => 'dubai', 'name_en' => 'Dubai', 'name_ar' => 'دبي' ),
					array( 'slug' => 'abu-dhabi', 'name_en' => 'Abu Dhabi', 'name_ar' => 'أبوظبي' ),
					array( 'slug' => 'al-ain', 'name_en' => 'Al Ain', 'name_ar' => 'العين' ),
					array( 'slug' => 'sharjah', 'name_en' => 'Sharjah', 'name_ar' => 'الشارقة' ),
					array( 'slug' => 'ajman', 'name_en' => 'Ajman', 'name_ar' => 'عجمان' ),
					array( 'slug' => 'fujairah', 'name_en' => 'Fujairah', 'name_ar' => 'الفجيرة' ),
					array( 'slug' => 'ras-al-khaimah', 'name_en' => 'Ras Al Khaimah', 'name_ar' => 'رأس الخيمة' ),
					array( 'slug' => 'umm-al-quwain', 'name_en' => 'Umm Al Quwain', 'name_ar' => 'أم القيوين' ),
					array( 'slug' => 'khor-fakkan', 'name_en' => 'Khor Fakkan', 'name_ar' => 'خورفكان' ),
					// Dibba omitted by approval.
				),
			),
			array(
				'iso'     => 'SA',
				'slug'    => 'saudi-arabia',
				'name_en' => 'Saudi Arabia',
				'name_ar' => 'المملكة العربية السعودية',
				'cities'  => array(
					array( 'slug' => 'riyadh', 'name_en' => 'Riyadh', 'name_ar' => 'الرياض' ),
					array( 'slug' => 'jeddah', 'name_en' => 'Jeddah', 'name_ar' => 'جدة' ),
					array( 'slug' => 'makkah', 'name_en' => 'Makkah', 'name_ar' => 'مكة' ),
					array( 'slug' => 'madinah', 'name_en' => 'Madinah', 'name_ar' => 'المدينة' ),
					array( 'slug' => 'dammam', 'name_en' => 'Dammam', 'name_ar' => 'الدمام' ),
					array( 'slug' => 'al-khobar', 'name_en' => 'Al Khobar', 'name_ar' => 'الخبر' ),
					array( 'slug' => 'taif', 'name_en' => 'Taif', 'name_ar' => 'الطائف' ),
					array( 'slug' => 'tabuk', 'name_en' => 'Tabuk', 'name_ar' => 'تبوك' ),
					array( 'slug' => 'abha', 'name_en' => 'Abha', 'name_ar' => 'أبها' ),
					array( 'slug' => 'jazan', 'name_en' => 'Jazan', 'name_ar' => 'جازان' ),
					array( 'slug' => 'buraidah', 'name_en' => 'Buraidah', 'name_ar' => 'بريدة' ),
					array( 'slug' => 'yanbu', 'name_en' => 'Yanbu', 'name_ar' => 'ينبع' ),
				),
			),
			array(
				'iso'     => 'QA',
				'slug'    => 'qatar',
				'name_en' => 'Qatar',
				'name_ar' => 'قطر',
				'cities'  => array(
					array( 'slug' => 'doha', 'name_en' => 'Doha', 'name_ar' => 'الدوحة' ),
					array( 'slug' => 'al-rayyan', 'name_en' => 'Al Rayyan', 'name_ar' => 'الريان' ),
					array( 'slug' => 'al-wakrah', 'name_en' => 'Al Wakrah', 'name_ar' => 'الوكرة' ),
					array( 'slug' => 'al-khor', 'name_en' => 'Al Khor', 'name_ar' => 'الخور' ),
					array( 'slug' => 'lusail', 'name_en' => 'Lusail', 'name_ar' => 'لوسيل' ),
					array( 'slug' => 'al-shahaniya', 'name_en' => 'Al Shahaniya', 'name_ar' => 'الشحانية' ),
				),
			),
			array(
				'iso'     => 'BH',
				'slug'    => 'bahrain',
				'name_en' => 'Bahrain',
				'name_ar' => 'البحرين',
				'cities'  => array(
					array( 'slug' => 'manama', 'name_en' => 'Manama', 'name_ar' => 'المنامة' ),
					array( 'slug' => 'muharraq', 'name_en' => 'Muharraq', 'name_ar' => 'المحرق' ),
					array( 'slug' => 'riffa', 'name_en' => 'Riffa', 'name_ar' => 'الرفاع' ),
					array( 'slug' => 'isa-town', 'name_en' => 'Isa Town', 'name_ar' => 'مدينة عيسى' ),
					array( 'slug' => 'hamad-town', 'name_en' => 'Hamad Town', 'name_ar' => 'مدينة حمد' ),
					array( 'slug' => 'sitra', 'name_en' => 'Sitra', 'name_ar' => 'سترة' ),
				),
			),
			array(
				'iso'     => 'OM',
				'slug'    => 'oman',
				'name_en' => 'Oman',
				'name_ar' => 'عُمان',
				'cities'  => array(
					array( 'slug' => 'muscat', 'name_en' => 'Muscat', 'name_ar' => 'مسقط' ),
					array( 'slug' => 'salalah', 'name_en' => 'Salalah', 'name_ar' => 'صلالة' ),
					array( 'slug' => 'sohar', 'name_en' => 'Sohar', 'name_ar' => 'صحار' ),
					array( 'slug' => 'nizwa', 'name_en' => 'Nizwa', 'name_ar' => 'نزوى' ),
					array( 'slug' => 'sur', 'name_en' => 'Sur', 'name_ar' => 'صور' ),
					array( 'slug' => 'barka', 'name_en' => 'Barka', 'name_ar' => 'بركاء' ),
					array( 'slug' => 'ibri', 'name_en' => 'Ibri', 'name_ar' => 'عبري' ),
				),
			),
			array(
				'iso'     => 'KW',
				'slug'    => 'kuwait',
				'name_en' => 'Kuwait',
				'name_ar' => 'الكويت',
				'cities'  => array(
					array( 'slug' => 'kuwait-city', 'name_en' => 'Kuwait City', 'name_ar' => 'مدينة الكويت' ),
					array( 'slug' => 'hawalli', 'name_en' => 'Hawalli', 'name_ar' => 'حولي' ),
					array( 'slug' => 'salmiya', 'name_en' => 'Salmiya', 'name_ar' => 'السالمية' ),
					array( 'slug' => 'farwaniya', 'name_en' => 'Farwaniya', 'name_ar' => 'الفروانية' ),
					array( 'slug' => 'jahra', 'name_en' => 'Jahra', 'name_ar' => 'الجهراء' ),
					array( 'slug' => 'ahmadi', 'name_en' => 'Ahmadi', 'name_ar' => 'الأحمدي' ),
				),
			),
			array(
				'iso'     => 'EG',
				'slug'    => 'egypt',
				'name_en' => 'Egypt',
				'name_ar' => 'مصر',
				'cities'  => array(
					array( 'slug' => 'cairo', 'name_en' => 'Cairo', 'name_ar' => 'القاهرة' ),
					array( 'slug' => 'giza', 'name_en' => 'Giza', 'name_ar' => 'الجيزة' ),
					array( 'slug' => 'alexandria', 'name_en' => 'Alexandria', 'name_ar' => 'الإسكندرية' ),
					array( 'slug' => 'nasr-city', 'name_en' => 'Nasr City', 'name_ar' => 'مدينة نصر' ),
					array( 'slug' => 'new-cairo', 'name_en' => 'New Cairo', 'name_ar' => 'القاهرة الجديدة' ),
					array( 'slug' => 'sheikh-zayed', 'name_en' => 'Sheikh Zayed', 'name_ar' => 'الشيخ زايد' ),
					array( 'slug' => '6th-of-october', 'name_en' => '6th of October', 'name_ar' => 'السادس من أكتوبر' ),
					array( 'slug' => 'tanta', 'name_en' => 'Tanta', 'name_ar' => 'طنطا' ),
					array( 'slug' => 'mansoura', 'name_en' => 'Mansoura', 'name_ar' => 'المنصورة' ),
					array( 'slug' => 'assiut', 'name_en' => 'Assiut', 'name_ar' => 'أسيوط' ),
				),
			),
			array(
				'iso'     => 'JO',
				'slug'    => 'jordan',
				'name_en' => 'Jordan',
				'name_ar' => 'الأردن',
				'cities'  => array(
					array( 'slug' => 'amman', 'name_en' => 'Amman', 'name_ar' => 'عمّان' ),
					array( 'slug' => 'zarqa', 'name_en' => 'Zarqa', 'name_ar' => 'الزرقاء' ),
					array( 'slug' => 'irbid', 'name_en' => 'Irbid', 'name_ar' => 'إربد' ),
					array( 'slug' => 'aqaba', 'name_en' => 'Aqaba', 'name_ar' => 'العقبة' ),
					array( 'slug' => 'salt', 'name_en' => 'Salt', 'name_ar' => 'السلط' ),
					array( 'slug' => 'madaba', 'name_en' => 'Madaba', 'name_ar' => 'مادبا' ),
				),
			),
			array(
				'iso'     => 'LB',
				'slug'    => 'lebanon',
				'name_en' => 'Lebanon',
				'name_ar' => 'لبنان',
				'cities'  => array(
					array( 'slug' => 'beirut', 'name_en' => 'Beirut', 'name_ar' => 'بيروت' ),
					array( 'slug' => 'tripoli', 'name_en' => 'Tripoli', 'name_ar' => 'طرابلس' ),
					array( 'slug' => 'sidon', 'name_en' => 'Sidon', 'name_ar' => 'صيدا' ),
					array( 'slug' => 'tyre', 'name_en' => 'Tyre', 'name_ar' => 'صور' ),
					array( 'slug' => 'jounieh', 'name_en' => 'Jounieh', 'name_ar' => 'جونيه' ),
					array( 'slug' => 'zahle', 'name_en' => 'Zahle', 'name_ar' => 'زحلة' ),
				),
			),
			array(
				'iso'     => 'IQ',
				'slug'    => 'iraq',
				'name_en' => 'Iraq',
				'name_ar' => 'العراق',
				'cities'  => array(
					array( 'slug' => 'baghdad', 'name_en' => 'Baghdad', 'name_ar' => 'بغداد' ),
					array( 'slug' => 'basra', 'name_en' => 'Basra', 'name_ar' => 'البصرة' ),
					array( 'slug' => 'erbil', 'name_en' => 'Erbil', 'name_ar' => 'أربيل' ),
					array( 'slug' => 'mosul', 'name_en' => 'Mosul', 'name_ar' => 'الموصل' ),
					array( 'slug' => 'najaf', 'name_en' => 'Najaf', 'name_ar' => 'النجف' ),
					array( 'slug' => 'karbala', 'name_en' => 'Karbala', 'name_ar' => 'كربلاء' ),
					array( 'slug' => 'sulaymaniyah', 'name_en' => 'Sulaymaniyah', 'name_ar' => 'السليمانية' ),
				),
			),
			array(
				'iso'     => 'SY',
				'slug'    => 'syria',
				'name_en' => 'Syria',
				'name_ar' => 'سوريا',
				'cities'  => array(
					array( 'slug' => 'damascus', 'name_en' => 'Damascus', 'name_ar' => 'دمشق' ),
					array( 'slug' => 'aleppo', 'name_en' => 'Aleppo', 'name_ar' => 'حلب' ),
					array( 'slug' => 'homs', 'name_en' => 'Homs', 'name_ar' => 'حمص' ),
					array( 'slug' => 'hama', 'name_en' => 'Hama', 'name_ar' => 'حماة' ),
					array( 'slug' => 'latakia', 'name_en' => 'Latakia', 'name_ar' => 'اللاذقية' ),
					array( 'slug' => 'tartus', 'name_en' => 'Tartus', 'name_ar' => 'طرطوس' ),
				),
			),
		);
	}
}
