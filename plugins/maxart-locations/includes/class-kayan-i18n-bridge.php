<?php
defined( 'ABSPATH' ) || exit;

/**
 * Optional kayan-i18n /en/ bridge for generated EN pages.
 * Controlled from Settings (default OFF). No PHP constant required.
 */
final class MaxArt_Locations_Kayan_I18n_Bridge {
	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'maybe_hook' ), 20 );
	}

	public static function maybe_hook(): void {
		if ( ! MaxArt_Locations_Settings::en_rewrite_enabled() ) {
			return;
		}
		add_filter( 'rewrite_rules_array', array( __CLASS__, 'filter_rewrite_rules' ), 20 );
		add_action( 'parse_request', array( __CLASS__, 'maybe_protect_generated_en_request' ), 0 );
	}

	/**
	 * @param array<string,string> $rules
	 * @return array<string,string>
	 */
	public static function filter_rewrite_rules( array $rules ): array {
		unset( $rules['^en/([^/]+)/?$'], $rules['^en/([^/]+)/page/([0-9]+)/?$'] );
		return $rules;
	}

	public static function maybe_protect_generated_en_request( WP $wp ): void {
		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path = (string) wp_parse_url( $path, PHP_URL_PATH );
		if ( ! is_string( $path ) || ! preg_match( '#^/en/.+#', $path ) ) {
			return;
		}
		$page_id = 0;
		if ( ! empty( $wp->query_vars['page_id'] ) ) {
			$page_id = (int) $wp->query_vars['page_id'];
		} elseif ( ! empty( $wp->query_vars['pagename'] ) ) {
			$page = get_page_by_path( (string) $wp->query_vars['pagename'] );
			$page_id = $page ? (int) $page->ID : 0;
		}
		if ( $page_id < 1 ) {
			return;
		}
		if ( '1' !== (string) get_post_meta( $page_id, '_maxart_generated', true ) ) {
			return;
		}
		if ( 'en' !== (string) get_post_meta( $page_id, '_maxart_lang', true ) ) {
			return;
		}
		unset( $wp->query_vars['kayan_lang'] );
	}
}
