<?php
defined( 'ABSPATH' ) || exit;

final class MaxArt_Locations_Content {
	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_front_assets' ) );
		add_filter( 'the_content', array( __CLASS__, 'ensure_contact_shortcode' ), 12 );
		add_filter( 'the_content', array( __CLASS__, 'wrap_generated_content' ), 20 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	public static function enqueue_front_assets(): void {
		if ( ! self::is_generated_page_view() ) {
			return;
		}
		wp_enqueue_style(
			'maxart-locations-front',
			MAXART_LOCATIONS_URL . 'assets/front.css',
			array(),
			MAXART_LOCATIONS_VERSION
		);
	}

	public static function is_generated_page_view(): bool {
		if ( ! is_singular( 'page' ) ) {
			return false;
		}
		$id = get_queried_object_id();
		return $id > 0 && '1' === (string) get_post_meta( $id, '_maxart_generated', true );
	}

	public static function wrap_generated_content( string $content ): string {
		if ( ! is_singular( 'page' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$id = get_the_ID();
		if ( ! $id || '1' !== (string) get_post_meta( $id, '_maxart_generated', true ) ) {
			return $content;
		}
		if ( false !== strpos( $content, 'class="maxart-page"' ) ) {
			return $content;
		}
		return '<div class="maxart-page">' . $content . '</div>';
	}

	/** @param list<string> $classes */
	public static function body_class( array $classes ): array {
		if ( ! is_singular( 'page' ) ) {
			return $classes;
		}
		$id = get_queried_object_id();
		if ( '1' !== (string) get_post_meta( $id, '_maxart_generated', true ) ) {
			return $classes;
		}
		$lang = (string) get_post_meta( $id, '_maxart_lang', true );
		$classes[] = 'maxart-generated';
		$classes[] = 'maxart-lang-' . sanitize_html_class( $lang ?: 'ar' );
		if ( 'en' === $lang ) {
			$classes[] = 'maxart-ltr';
		} else {
			$classes[] = 'maxart-rtl';
		}
		return $classes;
	}

	public static function ensure_contact_shortcode( string $content ): string {
		if ( ! is_singular( 'page' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$id = get_the_ID();
		if ( ! $id || '1' !== (string) get_post_meta( $id, '_maxart_generated', true ) ) {
			return $content;
		}
		if ( false !== strpos( $content, '[post_call]' ) || false !== strpos( $content, '[post-call]' ) ) {
			return $content;
		}
		return rtrim( $content ) . "\n\n[post_call]";
	}

	/**
	 * @param array{type:string,lang:string,country:WP_Term,city?:?WP_Term,service?:?WP_Post} $ctx
	 */
	public static function build_page_title( array $ctx ): string {
		$lang = $ctx['lang'];
		$country = $ctx['country'];
		$city = $ctx['city'] ?? null;
		$service = $ctx['service'] ?? null;
		$country_name = self::place_name( $country, $lang );
		$city_name = $city ? self::place_name( $city, $lang ) : '';
		$service_name = $service ? self::service_name( $service, $lang ) : '';

		$place_label = self::place_label( $city, $country, $lang );
		if ( 'service' === $ctx['type'] ) {
			return 'en' === $lang
				? sprintf( '%s in %s', $service_name, $place_label )
				: sprintf( '%s في %s', $service_name, $place_label );
		}
		if ( 'city' === $ctx['type'] ) {
			return 'en' === $lang
				? sprintf( '%s — %s', $place_label, $country_name )
				: sprintf( '%s — %s', $place_label, $country_name );
		}
		return $country_name;
	}

	private static function place_label( ?WP_Term $place, WP_Term $country, string $lang ): string {
		if ( ! $place instanceof WP_Term ) {
			return self::place_name( $country, $lang );
		}
		$name = self::place_name( $place, $lang );
		$kind = MaxArt_Locations_Taxonomy::kind( $place );
		if ( in_array( $kind, array( 'neighborhood', 'area' ), true ) && (int) $place->parent > 0 ) {
			$parent = get_term( (int) $place->parent, MaxArt_Locations_Taxonomy::TAXONOMY );
			if ( $parent instanceof WP_Term && ! MaxArt_Locations_Taxonomy::is_country( $parent ) ) {
				$parent_name = self::place_name( $parent, $lang );
				if ( $parent_name && $parent_name !== $name ) {
					return $name . '، ' . $parent_name;
				}
			}
		}
		return $name;
	}

	/**
	 * @param array{type:string,lang:string,country:WP_Term,city?:?WP_Term,service?:?WP_Post} $ctx
	 */
	public static function build_page_content( array $ctx ): string {
		$lang = $ctx['lang'];
		$type = $ctx['type'];
		$vars = self::vars( $ctx );
		$parts = array();

		$h1 = self::build_page_title( $ctx );
		$parts[] = '<h1>' . esc_html( $h1 ) . '</h1>';

		if ( 'service' === $type && ! empty( $ctx['service'] ) ) {
			$sid = (int) $ctx['service']->ID;
			$blocks = array(
				'explanation' => 'en' === $lang ? 'maxart_explanation_en' : 'maxart_explanation_ar',
				'problems'    => 'en' === $lang ? 'maxart_problems_en' : 'maxart_problems_ar',
				'process'     => 'en' === $lang ? 'maxart_process_en' : 'maxart_process_ar',
				'benefits'    => 'en' === $lang ? 'maxart_benefits_en' : 'maxart_benefits_ar',
				'faqs'        => 'en' === $lang ? 'maxart_faqs_en' : 'maxart_faqs_ar',
			);
			foreach ( $blocks as $label => $meta_key ) {
				$text = trim( MaxArt_Locations_Services_Meta::get( $sid, $meta_key ) );
				if ( '' === $text ) {
					continue;
				}
				$parts[] = '<section class="maxart-block maxart-block-' . esc_attr( $label ) . '">' . wp_kses_post( wpautop( $text ) ) . '</section>';
			}
			$person  = 'person' === MaxArt_Locations_Services_Meta::kind( $sid );
			$tpl_key = $person
				? ( 'en' === $lang ? 'tpl_service_person_en' : 'tpl_service_person_ar' )
				: ( 'en' === $lang ? 'tpl_service_en' : 'tpl_service_ar' );
		} elseif ( 'city' === $type ) {
			$intro = MaxArt_Locations_Taxonomy::meta_get( (int) $ctx['city']->term_id, 'en' === $lang ? 'maxart_intro_en' : 'maxart_intro_ar' );
			if ( '' !== trim( $intro ) ) {
				$parts[] = '<section class="maxart-intro">' . wp_kses_post( wpautop( $intro ) ) . '</section>';
			}
			$tpl_key = 'en' === $lang ? 'tpl_city_en' : 'tpl_city_ar';
		} else {
			$intro = MaxArt_Locations_Taxonomy::meta_get( (int) $ctx['country']->term_id, 'en' === $lang ? 'maxart_intro_en' : 'maxart_intro_ar' );
			if ( '' !== trim( $intro ) ) {
				$parts[] = '<section class="maxart-intro">' . wp_kses_post( wpautop( $intro ) ) . '</section>';
			}
			$tpl_key = 'en' === $lang ? 'tpl_country_en' : 'tpl_country_ar';
		}

		$tpl = (string) MaxArt_Locations_Settings::get( $tpl_key, '' );
		$parts[] = self::apply_vars( $tpl, $vars );

		$content = implode( "\n\n", array_filter( $parts ) );
		if ( false === strpos( $content, '[post_call]' ) && false === strpos( $content, '[post-call]' ) ) {
			$content .= "\n\n[post_call]";
		}
		return $content;
	}

	/**
	 * @param array{type:string,lang:string,country:WP_Term,city?:?WP_Term,service?:?WP_Post} $ctx
	 * @return array{service:string,city:string,country:string}
	 */
	public static function vars( array $ctx ): array {
		return array(
			'service' => ! empty( $ctx['service'] ) ? self::service_name( $ctx['service'], $ctx['lang'] ) : '',
			'city'    => ! empty( $ctx['city'] ) ? self::place_label( $ctx['city'], $ctx['country'], $ctx['lang'] ) : self::place_name( $ctx['country'], $ctx['lang'] ),
			'country' => self::place_name( $ctx['country'], $ctx['lang'] ),
		);
	}

	/** @param array<string,string> $vars */
	public static function apply_vars( string $template, array $vars ): string {
		$replace = array(
			'{service}' => $vars['service'] ?? '',
			'{city}'    => $vars['city'] ?? '',
			'{country}' => $vars['country'] ?? '',
		);
		return strtr( $template, $replace );
	}

	public static function place_name( WP_Term $term, string $lang ): string {
		if ( 'en' === $lang ) {
			$en = MaxArt_Locations_Taxonomy::meta_get( (int) $term->term_id, 'maxart_name_en' );
			if ( '' !== $en ) {
				return $en;
			}
		}
		return $term->name;
	}

	public static function service_name( WP_Post $service, string $lang ): string {
		return MaxArt_Locations_Services_Meta::display_name( $service, $lang );
	}
}
