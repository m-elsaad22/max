<?php
defined( 'ABSPATH' ) || exit;

final class MaxArt_Locations_Shortcodes {
	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register' ), 20 );
	}

	public static function register(): void {
		global $shortcode_tags;
		if ( isset( $shortcode_tags['post_call'] ) && is_callable( $shortcode_tags['post_call'] ) ) {
			add_shortcode( 'post-call', $shortcode_tags['post_call'] );
		} else {
			add_shortcode( 'post-call', array( __CLASS__, 'fallback_contact' ) );
			if ( ! shortcode_exists( 'post_call' ) ) {
				add_shortcode( 'post_call', array( __CLASS__, 'fallback_contact' ) );
			}
		}
		add_shortcode( 'maxart_city_services', array( __CLASS__, 'city_services' ) );
		add_shortcode( 'maxart_country_cities', array( __CLASS__, 'country_cities' ) );
	}

	public static function fallback_contact(): string {
		return current_user_can( 'manage_options' )
			? '<!-- maxart-locations: theme [post_call] missing -->'
			: '';
	}

	public static function city_services(): string {
		if ( ! is_singular( 'page' ) ) {
			return '';
		}
		$page_id = get_the_ID();
		if ( '1' !== (string) get_post_meta( $page_id, '_maxart_generated', true ) ) {
			return '';
		}
		if ( 'city' !== (string) get_post_meta( $page_id, '_maxart_type', true ) ) {
			return '';
		}
		// Place pages at region, city, neighborhood, and area levels share this list.
		$lang = (string) get_post_meta( $page_id, '_maxart_lang', true );
		$country_id = absint( get_post_meta( $page_id, '_maxart_country_id', true ) );
		$city_id = absint( get_post_meta( $page_id, '_maxart_city_id', true ) );
		$q = new WP_Query(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'posts_per_page' => 500,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'meta_query'     => array(
					'relation' => 'AND',
					array( 'key' => '_maxart_generated', 'value' => '1' ),
					array( 'key' => '_maxart_type', 'value' => 'service' ),
					array( 'key' => '_maxart_lang', 'value' => $lang ),
					array( 'key' => '_maxart_country_id', 'value' => (string) $country_id ),
					array( 'key' => '_maxart_city_id', 'value' => (string) $city_id ),
				),
			)
		);
		if ( ! $q->have_posts() ) {
			return '<p class="maxart-empty-list"></p>';
		}
		$html = '<ul class="maxart-list maxart-city-services">';
		while ( $q->have_posts() ) {
			$q->the_post();
			$html .= sprintf( '<li><a href="%s">%s</a></li>', esc_url( get_permalink() ), esc_html( get_the_title() ) );
		}
		wp_reset_postdata();
		$html .= '</ul>';
		return $html;
	}

	public static function country_cities(): string {
		if ( ! is_singular( 'page' ) ) {
			return '';
		}
		$page_id = get_the_ID();
		if ( '1' !== (string) get_post_meta( $page_id, '_maxart_generated', true ) ) {
			return '';
		}
		if ( 'country' !== (string) get_post_meta( $page_id, '_maxart_type', true ) ) {
			return '';
		}
		$lang = (string) get_post_meta( $page_id, '_maxart_lang', true );
		$country_id = absint( get_post_meta( $page_id, '_maxart_country_id', true ) );
		$q = new WP_Query(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'posts_per_page' => 500,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'meta_query'     => array(
					'relation' => 'AND',
					array( 'key' => '_maxart_generated', 'value' => '1' ),
					array( 'key' => '_maxart_type', 'value' => 'city' ),
					array( 'key' => '_maxart_lang', 'value' => $lang ),
					array( 'key' => '_maxart_country_id', 'value' => (string) $country_id ),
				),
			)
		);
		if ( ! $q->have_posts() ) {
			return '<p class="maxart-empty-list"></p>';
		}
		$html = '<ul class="maxart-list maxart-country-cities">';
		while ( $q->have_posts() ) {
			$q->the_post();
			$html .= sprintf( '<li><a href="%s">%s</a></li>', esc_url( get_permalink() ), esc_html( get_the_title() ) );
		}
		wp_reset_postdata();
		$html .= '</ul>';
		return $html;
	}
}
