<?php
defined( 'ABSPATH' ) || exit;

/**
 * Ensures [post_call] works and adds [post-call] as an alias (plugin-side only).
 */
final class MaxArt_Locations_Shortcodes {
	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register_alias' ), 20 );
	}

	public static function register_alias(): void {
		// Prefer the theme-registered shortcode callback when present.
		global $shortcode_tags;
		if ( isset( $shortcode_tags['post_call'] ) && is_callable( $shortcode_tags['post_call'] ) ) {
			add_shortcode( 'post-call', $shortcode_tags['post_call'] );
			return;
		}
		// Fallback: if theme shortcode missing, alias still points to a safe empty render.
		add_shortcode( 'post-call', array( __CLASS__, 'fallback_render' ) );
		if ( ! shortcode_exists( 'post_call' ) ) {
			add_shortcode( 'post_call', array( __CLASS__, 'fallback_render' ) );
		}
	}

	public static function fallback_render(): string {
		if ( ! current_user_can( 'manage_options' ) ) {
			return '';
		}
		return '<!-- maxart-locations: [post_call] theme shortcode not found -->';
	}
}
