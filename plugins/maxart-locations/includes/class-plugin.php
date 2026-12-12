<?php
defined( 'ABSPATH' ) || exit;

final class MaxArt_Locations_Plugin {
	private static ?self $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function init(): void {
		MaxArt_Locations_Taxonomy::init();
		MaxArt_Locations_Settings::init();
		MaxArt_Locations_Services_Meta::init();
		MaxArt_Locations_Shortcodes::init();
		MaxArt_Locations_Content::init();
		MaxArt_Locations_Seo::init();
		MaxArt_Locations_Kayan_I18n_Bridge::init();
		MaxArt_Locations_Generator::init();
		MaxArt_Locations_Undo::init();
		if ( is_admin() ) {
			MaxArt_Locations_Admin::init();
			MaxArt_Locations_Diagnostics::init();
		}
	}

	public static function activate(): void {
		MaxArt_Locations_Taxonomy::register();
		MaxArt_Locations_Settings::ensure_defaults();
		MaxArt_Locations_Seed::run_once();
		flush_rewrite_rules( false );
	}

	public static function deactivate(): void {
		flush_rewrite_rules( false );
	}
}
