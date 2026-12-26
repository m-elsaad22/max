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
		add_action( 'init', array( __CLASS__, 'maybe_register_services' ), 99 );
		add_action( 'admin_init', array( 'MaxArt_Locations_Seed', 'maybe_upgrade_catalog' ), 5 );
		MaxArt_Locations_Settings::init();
		MaxArt_Locations_Services_Meta::init();
		MaxArt_Locations_Shortcodes::init();
		MaxArt_Locations_Content::init();
		MaxArt_Locations_Seo::init();
		MaxArt_Locations_Kayan_I18n_Bridge::init();
		MaxArt_Locations_Generator::init();
		MaxArt_Locations_Country_Home::init();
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
		self::maybe_register_services();
		MaxArt_Locations_Seed::maybe_upgrade_catalog();
		flush_rewrite_rules( false );
	}

	public static function maybe_register_services(): void {
		if ( post_type_exists( 'services' ) ) {
			return;
		}
		register_post_type(
			'services',
			array(
				'labels'       => array(
					'name'          => 'الخدمات',
					'singular_name' => 'خدمة',
				),
				'public'       => true,
				'show_ui'      => true,
				'show_in_rest' => true,
				'has_archive'  => true,
				'rewrite'      => array( 'slug' => 'services' ),
				'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
			)
		);
	}

	public static function deactivate(): void {
		flush_rewrite_rules( false );
	}
}
