<?php
defined( 'ABSPATH' ) || exit;

final class MaxArt_Locations_Diagnostics {
	public static function init(): void {
		// Rendered via Admin menu callback.
	}

	/** @return array<string,mixed> */
	public static function run(): array {
		$rewrite = get_option( 'rewrite_rules' );
		$kayan_rules = array();
		if ( is_array( $rewrite ) ) {
			foreach ( array( '^en/?$', '^en/([^/]+)/?$', '^en/([^/]+)/page/([0-9]+)/?$' ) as $pattern ) {
				if ( isset( $rewrite[ $pattern ] ) ) {
					$kayan_rules[ $pattern ] = $rewrite[ $pattern ];
				}
			}
		}

		$conflicts = array();
		foreach ( MaxArt_Locations_Taxonomy::get_countries() as $country ) {
			$page = get_page_by_path( $country->slug );
			if ( $page && '1' !== (string) get_post_meta( $page->ID, '_maxart_generated', true ) ) {
				$conflicts[] = array(
					'slug'  => $country->slug,
					'page'  => (int) $page->ID,
					'title' => $page->post_title,
				);
			}
		}

		$dry = self::dry_run_sample();

		return array(
			'php_version'         => PHP_VERSION,
			'wp_version'          => get_bloginfo( 'version' ),
			'plugin_version'      => MAXART_LOCATIONS_VERSION,
			'polylang'            => array(
				'active'    => function_exists( 'pll_languages_list' ),
				'languages' => function_exists( 'pll_languages_list' ) ? pll_languages_list() : array(),
			),
			'rank_math'           => array(
				'active' => defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' ),
			),
			'shortcodes'          => array(
				'post_call'             => shortcode_exists( 'post_call' ),
				'post-call'             => shortcode_exists( 'post-call' ),
				'maxart_city_services'  => shortcode_exists( 'maxart_city_services' ),
				'maxart_country_cities' => shortcode_exists( 'maxart_country_cities' ),
			),
			'en_bridge_enabled'   => MaxArt_Locations_Settings::en_rewrite_enabled(),
			'kayan_en_rules'      => $kayan_rules,
			'country_slug_conflicts' => $conflicts,
			'counts'              => array(
				'countries' => count( MaxArt_Locations_Taxonomy::get_countries() ),
				'cities'    => self::count_cities(),
				'generated' => MaxArt_Locations_Generator::count_generated(),
				'pages'     => MaxArt_Locations_Generator::count_pages(),
			),
			'dry_run'             => $dry,
		);
	}

	private static function count_cities(): int {
		$n = 0;
		foreach ( MaxArt_Locations_Taxonomy::get_countries() as $c ) {
			$n += count( MaxArt_Locations_Taxonomy::get_descendants( (int) $c->term_id ) );
		}
		return $n;
	}

	/** @return array<string,mixed> */
	private static function dry_run_sample(): array {
		$countries = MaxArt_Locations_Taxonomy::get_countries();
		if ( ! $countries ) {
			return array(
				'ok'      => false,
				'message' => 'لا توجد دول مُضافة بعد.',
				'writes'  => 0,
			);
		}
		$country = $countries[0];
		$cities = MaxArt_Locations_Taxonomy::get_descendants( (int) $country->term_id );
		$city = $cities[0] ?? null;
		$services = get_posts(
			array(
				'post_type'      => 'services',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
			)
		);
		$service_ids = $services ? array( (int) $services[0]->ID ) : array();
		$before = MaxArt_Locations_Generator::count_pages();
		$plan = MaxArt_Locations_Generator::build_plan(
			array( (int) $country->term_id ),
			$city ? array( (int) $city->term_id ) : array(),
			$service_ids,
			array( 'country', 'city', 'service' ),
			array( 'ar' )
		);
		$after = MaxArt_Locations_Generator::count_pages();
		return array(
			'ok'                => true,
			'writes'            => 0,
			'page_count_before' => $before,
			'page_count_after'  => $after,
			'page_count_delta'  => $after - $before,
			'sample_country'    => $country->slug,
			'sample_city'       => $city ? $city->slug : '',
			'totals'            => array(
				'create'    => count( $plan['create'] ),
				'skip'      => count( $plan['skip'] ),
				'blocked'   => count( $plan['blocked'] ),
				'conflicts' => count( $plan['conflicts'] ),
			),
			'message'           => 'التجربة الجافة بنت خطة فقط. لم تُنشأ أي صفحات.',
		);
	}
}
