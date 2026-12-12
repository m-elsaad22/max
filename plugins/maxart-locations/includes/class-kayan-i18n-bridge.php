<?php
defined( 'ABSPATH' ) || exit;

/**
 * Planned kayan-i18n /en/ bridge for GENERATED pages only.
 *
 * STATUS: SHIPS DISABLED (MAXART_LOCATIONS_ENABLE_EN_REWRITE_FIX = false).
 * Do not enable until the site owner reviews this file and confirms backup.
 *
 * Intended hooks (when enabled later):
 * - `init` priority 20: strip only the broad kayan-i18n rewrite patterns that
 *   collapse deep /en/... paths, without changing the existing /en/ homepage
 *   behaviour unless a generated EN page is being requested.
 * - `request` / `parse_request`: if the path matches a generated EN page
 *   identity (`_maxart_generated=1` + `_maxart_lang=en`), let WordPress/Polylang
 *   resolve the page and skip kayan-i18n's force-home logic for that request.
 *
 * Non-generated routes such as today's /en/ homepage must remain untouched.
 * Proof baseline captured in site/maxart-locations/en-baseline-before-stage2.json.
 */
final class MaxArt_Locations_Kayan_I18n_Bridge {
	public static function init(): void {
		if ( ! MAXART_LOCATIONS_ENABLE_EN_REWRITE_FIX ) {
			return;
		}
		// Enabled path reserved for a later approved stage.
		add_filter( 'rewrite_rules_array', array( __CLASS__, 'filter_rewrite_rules' ), 20 );
		add_action( 'parse_request', array( __CLASS__, 'maybe_protect_generated_en_request' ), 0 );
	}

	/**
	 * Removes only kayan-i18n single-segment catch-alls that break
	 * /en/{country}/{city}/… page paths. Does not delete Polylang rules.
	 *
	 * @param array<string,string> $rules
	 * @return array<string,string>
	 */
	public static function filter_rewrite_rules( array $rules ): array {
		$drop_patterns = array(
			'^en/([^/]+)/?$',
			'^en/([^/]+)/page/([0-9]+)/?$',
		);
		foreach ( $drop_patterns as $pattern ) {
			unset( $rules[ $pattern ] );
		}
		return $rules;
	}

	/**
	 * For generated EN pages only: clear kayan_lang hijack that forces home.
	 */
	public static function maybe_protect_generated_en_request( WP $wp ): void {
		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path = (string) wp_parse_url( $path, PHP_URL_PATH );
		if ( ! is_string( $path ) || ! preg_match( '#^/en/.+#', $path ) ) {
			return;
		}
		// Only intervene when the request maps to a generated page.
		// Exact lookup is deferred to Stage 3 when pages exist; guard stays no-op until then.
		if ( empty( $wp->query_vars['pagename'] ) && empty( $wp->query_vars['page_id'] ) ) {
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
		// Stop kayan-i18n from treating this as a fake home request.
		unset( $wp->query_vars['kayan_lang'] );
	}
}
