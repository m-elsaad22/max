<?php
defined( 'ABSPATH' ) || exit;

final class MaxArt_Locations_Admin {
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_maxart_save_country', array( __CLASS__, 'handle_save_country' ) );
		add_action( 'admin_post_maxart_delete_country', array( __CLASS__, 'handle_delete_country' ) );
		add_action( 'admin_post_maxart_save_city', array( __CLASS__, 'handle_save_city' ) );
		add_action( 'admin_post_maxart_delete_city', array( __CLASS__, 'handle_delete_city' ) );
		add_action( 'admin_post_maxart_save_settings', array( __CLASS__, 'handle_save_settings' ) );
		add_action( 'wp_ajax_maxart_preview_generate', array( __CLASS__, 'ajax_preview_generate' ) );
	}

	public static function register_menu(): void {
		add_menu_page(
			'MAX ART Pages',
			'MAX ART Pages',
			'manage_options',
			'maxart-locations',
			array( __CLASS__, 'render_services' ),
			'dashicons-location-alt',
			58
		);
		add_submenu_page( 'maxart-locations', 'Services', 'Services', 'manage_options', 'maxart-locations', array( __CLASS__, 'render_services' ) );
		add_submenu_page( 'maxart-locations', 'Countries', 'Countries', 'manage_options', 'maxart-locations-countries', array( __CLASS__, 'render_countries' ) );
		add_submenu_page( 'maxart-locations', 'Cities', 'Cities', 'manage_options', 'maxart-locations-cities', array( __CLASS__, 'render_cities' ) );
		add_submenu_page( 'maxart-locations', 'Generator', 'Generator', 'manage_options', 'maxart-locations-generator', array( __CLASS__, 'render_generator' ) );
		add_submenu_page( 'maxart-locations', 'Generated Pages', 'Generated Pages', 'manage_options', 'maxart-locations-generated', array( __CLASS__, 'render_generated' ) );
		add_submenu_page( 'maxart-locations', 'Settings', 'Settings', 'manage_options', 'maxart-locations-settings', array( __CLASS__, 'render_settings' ) );
	}

	public static function assets( string $hook ): void {
		if ( false === strpos( $hook, 'maxart-locations' ) ) {
			return;
		}
		wp_enqueue_style( 'maxart-locations-admin', MAXART_LOCATIONS_URL . 'assets/admin.css', array(), MAXART_LOCATIONS_VERSION );
		wp_enqueue_script( 'maxart-locations-admin', MAXART_LOCATIONS_URL . 'assets/admin.js', array( 'jquery' ), MAXART_LOCATIONS_VERSION, true );
		wp_localize_script(
			'maxart-locations-admin',
			'MaxArtLocationsAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'maxart_preview' ),
				'i18n'    => array(
					'previewOnly'       => 'Preview is read-only. No pages will be created by Preview.',
					'previewRequired'   => 'Run Preview for the exact current selection before Generate.',
					'selectionChanged'  => 'Selection changed. Run Preview again before Generate.',
					'publishAckRequired'=> 'Check “I understand these pages will go live” before generating Published pages.',
					'confirmTitle'      => 'Confirm Generate',
					'confirmProceed'    => 'Generate pages now?',
					'nothingToCreate'   => 'Preview reports 0 pages to create. Nothing to generate.',
					'generateNotWired'  => 'Safety checks passed. Page creation runs only when you start Generate in an approved Stage 3 build — this build still does not write pages.',
				),
			)
		);
	}

	private static function require_cap(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Forbidden', 'maxart-locations' ) );
		}
	}

	private static function notice_from_query(): void {
		if ( empty( $_GET['maxart_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$msg = sanitize_text_field( wp_unslash( (string) $_GET['maxart_msg'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$type = ( ! empty( $_GET['maxart_err'] ) ) ? 'error' : 'updated'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		printf( '<div class="%s"><p>%s</p></div>', esc_attr( $type ), esc_html( $msg ) );
	}

	public static function render_services(): void {
		self::require_cap();
		$services = get_posts(
			array(
				'post_type'      => 'services',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		echo '<div class="wrap maxart-wrap"><h1>MAX ART — Services</h1>';
		echo '<p>Reuses the existing KAYAN <code>services</code> CPT. Edit English name and content blocks on each service. English generation is blocked when the English name is empty.</p>';
		echo '<table class="widefat striped"><thead><tr><th>ID</th><th>Arabic title</th><th>Slug</th><th>English name</th><th>EN ready?</th><th>Status</th><th></th></tr></thead><tbody>';
		foreach ( $services as $service ) {
			$en = MaxArt_Locations_Services_Meta::english_name( (int) $service->ID );
			$ready = '' !== $en;
			printf(
				'<tr><td>%d</td><td>%s</td><td><code>%s</code></td><td>%s</td><td>%s</td><td>%s</td><td><a class="button" href="%s">Edit</a></td></tr>',
				(int) $service->ID,
				esc_html( $service->post_title ),
				esc_html( $service->post_name ),
				esc_html( $en !== '' ? $en : '—' ),
				$ready ? '<span class="maxart-ok">Yes</span>' : '<span class="maxart-bad">No — blocked</span>',
				esc_html( $service->post_status ),
				esc_url( get_edit_post_link( $service->ID, 'raw' ) )
			);
		}
		if ( ! $services ) {
			echo '<tr><td colspan="7">No services found.</td></tr>';
		}
		echo '</tbody></table></div>';
	}

	public static function render_countries(): void {
		self::require_cap();
		self::notice_from_query();
		$edit_id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$edit = $edit_id ? get_term( $edit_id, MaxArt_Locations_Taxonomy::TAXONOMY ) : null;
		$countries = MaxArt_Locations_Taxonomy::get_countries();

		echo '<div class="wrap maxart-wrap"><h1>Countries</h1>';
		echo '<p>Stored as top-level terms in taxonomy <code>maxart_location</code> (not KAYAN <code>cities</code>). Seeding creates records only — never pages.</p>';

		echo '<h2>' . ( $edit instanceof WP_Term ? 'Edit country' : 'Add country' ) . '</h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="maxart-form">';
		wp_nonce_field( 'maxart_save_country' );
		echo '<input type="hidden" name="action" value="maxart_save_country" />';
		printf( '<input type="hidden" name="term_id" value="%d" />', $edit instanceof WP_Term ? (int) $edit->term_id : 0 );
		$name_ar = $edit instanceof WP_Term ? $edit->name : '';
		$slug    = $edit instanceof WP_Term ? $edit->slug : '';
		$name_en = $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_name_en' ) : '';
		$iso     = $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_iso' ) : '';
		$intro_ar= $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_intro_ar' ) : '';
		$intro_en= $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_intro_en' ) : '';
		$status  = $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_status', 'active' ) : 'active';
		self::field_text( 'name_ar', 'Name (AR)', $name_ar );
		self::field_text( 'name_en', 'Name (EN)', $name_en );
		self::field_text( 'slug', 'URL slug (EN, lowercase, hyphenated)', $slug );
		self::field_text( 'iso', 'ISO code', $iso );
		self::field_textarea( 'intro_ar', 'Intro (AR)', $intro_ar );
		self::field_textarea( 'intro_en', 'Intro (EN)', $intro_en );
		self::field_status( $status );
		submit_button( $edit instanceof WP_Term ? 'Update country' : 'Add country' );
		echo '</form>';

		echo '<h2>All countries</h2><table class="widefat striped"><thead><tr><th>ID</th><th>AR</th><th>EN</th><th>Slug</th><th>ISO</th><th>Cities</th><th>Status</th><th></th></tr></thead><tbody>';
		foreach ( $countries as $term ) {
			$cities = MaxArt_Locations_Taxonomy::get_cities( (int) $term->term_id );
			$edit_url = add_query_arg(
				array(
					'page' => 'maxart-locations-countries',
					'edit' => (int) $term->term_id,
				),
				admin_url( 'admin.php' )
			);
			$del_url = wp_nonce_url(
				add_query_arg(
					array(
						'action'  => 'maxart_delete_country',
						'term_id' => (int) $term->term_id,
					),
					admin_url( 'admin-post.php' )
				),
				'maxart_delete_country_' . (int) $term->term_id
			);
			printf(
				'<tr><td>%d</td><td>%s</td><td>%s</td><td><code>%s</code></td><td>%s</td><td>%d</td><td>%s</td><td><a href="%s">Edit</a> | <a href="%s" class="maxart-danger" onclick="return confirm(%s);">Delete</a></td></tr>',
				(int) $term->term_id,
				esc_html( $term->name ),
				esc_html( MaxArt_Locations_Taxonomy::meta_get( (int) $term->term_id, 'maxart_name_en' ) ),
				esc_html( $term->slug ),
				esc_html( MaxArt_Locations_Taxonomy::meta_get( (int) $term->term_id, 'maxart_iso' ) ),
				count( $cities ),
				esc_html( MaxArt_Locations_Taxonomy::meta_get( (int) $term->term_id, 'maxart_status', 'active' ) ),
				esc_url( $edit_url ),
				esc_url( $del_url ),
				esc_attr( wp_json_encode( 'Delete this country? Cities under it are also blocked if dependents exist.' ) )
			);
		}
		echo '</tbody></table></div>';
	}

	public static function render_cities(): void {
		self::require_cap();
		self::notice_from_query();
		$countries = MaxArt_Locations_Taxonomy::get_countries();
		$edit_id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$edit = $edit_id ? get_term( $edit_id, MaxArt_Locations_Taxonomy::TAXONOMY ) : null;
		$filter_country = isset( $_GET['country_id'] ) ? absint( $_GET['country_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		echo '<div class="wrap maxart-wrap"><h1>Cities</h1>';
		echo '<p>Child terms under a country in <code>maxart_location</code>. Parent is the country term ID. KAYAN <code>cities</code> taxonomy is never modified.</p>';

		echo '<form method="get" class="maxart-inline"><input type="hidden" name="page" value="maxart-locations-cities" />';
		echo '<label>Filter by country </label><select name="country_id"><option value="0">All</option>';
		foreach ( $countries as $c ) {
			printf( '<option value="%d"%s>%s</option>', (int) $c->term_id, selected( $filter_country, (int) $c->term_id, false ), esc_html( $c->name ) );
		}
		echo '</select> ';
		submit_button( 'Filter', 'secondary', '', false );
		echo '</form>';

		echo '<h2>' . ( $edit instanceof WP_Term ? 'Edit city' : 'Add city' ) . '</h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="maxart-form">';
		wp_nonce_field( 'maxart_save_city' );
		echo '<input type="hidden" name="action" value="maxart_save_city" />';
		printf( '<input type="hidden" name="term_id" value="%d" />', $edit instanceof WP_Term ? (int) $edit->term_id : 0 );
		$parent = $edit instanceof WP_Term ? (int) $edit->parent : $filter_country;
		echo '<p><label>Parent country</label><br /><select name="country_id" required><option value="">—</option>';
		foreach ( $countries as $c ) {
			printf( '<option value="%d"%s>%s (ID %d)</option>', (int) $c->term_id, selected( $parent, (int) $c->term_id, false ), esc_html( $c->name ), (int) $c->term_id );
		}
		echo '</select></p>';
		self::field_text( 'name_ar', 'Name (AR)', $edit instanceof WP_Term ? $edit->name : '' );
		self::field_text( 'name_en', 'Name (EN)', $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_name_en' ) : '' );
		self::field_text( 'slug', 'URL slug', $edit instanceof WP_Term ? $edit->slug : '' );
		self::field_textarea( 'intro_ar', 'Intro (AR)', $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_intro_ar' ) : '' );
		self::field_textarea( 'intro_en', 'Intro (EN)', $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_intro_en' ) : '' );
		self::field_status( $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_status', 'active' ) : 'active' );
		submit_button( $edit instanceof WP_Term ? 'Update city' : 'Add city' );
		echo '</form>';

		echo '<h2>Cities</h2><table class="widefat striped"><thead><tr><th>ID</th><th>AR</th><th>EN</th><th>Slug</th><th>Country ID</th><th>Status</th><th></th></tr></thead><tbody>';
		$rows = array();
		foreach ( $countries as $c ) {
			if ( $filter_country && (int) $c->term_id !== $filter_country ) {
				continue;
			}
			foreach ( MaxArt_Locations_Taxonomy::get_cities( (int) $c->term_id ) as $city ) {
				$rows[] = array( 'country' => $c, 'city' => $city );
			}
		}
		foreach ( $rows as $row ) {
			$city = $row['city'];
			$edit_url = add_query_arg(
				array(
					'page'       => 'maxart-locations-cities',
					'edit'       => (int) $city->term_id,
					'country_id' => (int) $city->parent,
				),
				admin_url( 'admin.php' )
			);
			$del_url = wp_nonce_url(
				add_query_arg(
					array(
						'action'  => 'maxart_delete_city',
						'term_id' => (int) $city->term_id,
					),
					admin_url( 'admin-post.php' )
				),
				'maxart_delete_city_' . (int) $city->term_id
			);
			printf(
				'<tr><td>%d</td><td>%s</td><td>%s</td><td><code>%s</code></td><td>%d</td><td>%s</td><td><a href="%s">Edit</a> | <a class="maxart-danger" href="%s" onclick="return confirm(%s);">Delete</a></td></tr>',
				(int) $city->term_id,
				esc_html( $city->name ),
				esc_html( MaxArt_Locations_Taxonomy::meta_get( (int) $city->term_id, 'maxart_name_en' ) ),
				esc_html( $city->slug ),
				(int) $city->parent,
				esc_html( MaxArt_Locations_Taxonomy::meta_get( (int) $city->term_id, 'maxart_status', 'active' ) ),
				esc_url( $edit_url ),
				esc_url( $del_url ),
				esc_attr( wp_json_encode( 'Delete this city?' ) )
			);
		}
		if ( ! $rows ) {
			echo '<tr><td colspan="7">No cities yet. Activate the plugin once to seed, or add manually.</td></tr>';
		}
		echo '</tbody></table></div>';
	}

	public static function render_generator(): void {
		self::require_cap();
		$countries = MaxArt_Locations_Taxonomy::get_countries();
		$services  = get_posts(
			array(
				'post_type'      => 'services',
				'post_status'    => array( 'publish' ),
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		echo '<div class="wrap maxart-wrap"><h1>Generator</h1>';
		echo '<div class="notice notice-info"><p><strong>Safety rules:</strong> Preview is required for the exact selection before Generate unlocks. Published requires an extra live-pages acknowledgement. Generate always asks for confirmation with a fresh status read. The agent never generates pages for you.</p></div>';

		echo '<form id="maxart-generator-form" class="maxart-form" method="post" action="" autocomplete="off">';
		wp_nonce_field( 'maxart_preview', 'maxart_preview_nonce' );
		echo '<h2>Countries &amp; cities</h2><div class="maxart-tree">';
		foreach ( $countries as $country ) {
			$cid = (int) $country->term_id;
			printf(
				'<fieldset class="maxart-country"><legend><label><input type="checkbox" class="maxart-country-toggle" data-country="%d" name="countries[]" value="%d" /> %s <code>%s</code></label></legend>',
				$cid,
				$cid,
				esc_html( $country->name ),
				esc_html( $country->slug )
			);
			echo '<p><button type="button" class="button maxart-select-cities" data-country="' . esc_attr( (string) $cid ) . '">Select all cities</button> ';
			echo '<button type="button" class="button maxart-clear-cities" data-country="' . esc_attr( (string) $cid ) . '">Clear cities</button></p>';
			foreach ( MaxArt_Locations_Taxonomy::get_cities( $cid ) as $city ) {
				printf(
					'<label class="maxart-city"><input type="checkbox" class="maxart-city-cb" data-country="%d" name="cities[]" value="%d" /> %s <code>%s</code></label> ',
					$cid,
					(int) $city->term_id,
					esc_html( $city->name ),
					esc_html( $city->slug )
				);
			}
			echo '</fieldset>';
		}
		echo '</div>';

		echo '<h2>Services</h2><p><button type="button" class="button" id="maxart-select-services">Select all services</button></p><div class="maxart-services">';
		foreach ( $services as $service ) {
			$en = MaxArt_Locations_Services_Meta::english_name( (int) $service->ID );
			$badge = '' === $en ? ' <span class="maxart-bad">EN blocked</span>' : ' <span class="maxart-ok">EN ready</span>';
			printf(
				'<label class="maxart-service"><input type="checkbox" name="services[]" value="%d" /> %s <code>%s</code>%s</label> ',
				(int) $service->ID,
				esc_html( $service->post_title ),
				esc_html( $service->post_name ),
				$badge
			);
		}
		echo '</div>';

		echo '<h2>Language</h2>';
		echo '<label><input type="radio" name="lang" value="ar" checked /> Arabic</label> ';
		echo '<label><input type="radio" name="lang" value="en" /> English</label> ';
		echo '<label><input type="radio" name="lang" value="both" /> Both</label>';

		echo '<h2>Page types</h2>';
		echo '<label><input type="checkbox" name="types[]" value="country" checked /> Country homepage</label> ';
		echo '<label><input type="checkbox" name="types[]" value="city" checked /> City homepage</label> ';
		echo '<label><input type="checkbox" name="types[]" value="service" checked /> Service-in-city</label>';

		echo '<h2>Status</h2>';
		echo '<label><input type="radio" name="status" value="draft" checked /> Draft (default)</label> ';
		echo '<label><input type="radio" name="status" value="publish" /> Published</label>';
		echo '<p id="maxart-publish-ack-wrap" class="maxart-publish-ack" hidden>';
		echo '<label><input type="checkbox" name="publish_ack" id="maxart-publish-ack" value="1" autocomplete="off" /> ';
		echo 'I understand these pages will go live</label></p>';

		echo '<p class="submit">';
		echo '<button type="button" class="button button-primary" id="maxart-run-preview">Preview (read-only)</button> ';
		echo '<button type="button" class="button button-secondary" id="maxart-run-generate" disabled title="Run Preview first">Generate</button>';
		echo '</p>';
		echo '<p id="maxart-generate-hint" class="description">Generate stays disabled until Preview succeeds for the exact current selection.</p>';
		echo '</form>';
		echo '<div id="maxart-preview-out" class="maxart-preview" aria-live="polite"></div></div>';
	}

	public static function render_generated(): void {
		self::require_cap();
		$q = new WP_Query(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
				'posts_per_page' => 100,
				'meta_key'       => '_maxart_generated',
				'meta_value'     => '1',
				'orderby'        => 'modified',
				'order'          => 'DESC',
			)
		);
		echo '<div class="wrap maxart-wrap"><h1>Generated Pages</h1>';
		echo '<p>Only pages tagged <code>_maxart_generated=1</code>. Stage 2 creates none. When you generate later, delete only these pages.</p>';
		echo '<table class="widefat striped"><thead><tr><th>ID</th><th>Title</th><th>Type</th><th>Lang</th><th>Status</th><th>URL</th></tr></thead><tbody>';
		if ( ! $q->have_posts() ) {
			echo '<tr><td colspan="6">No generated pages (expected for Stage 2).</td></tr>';
		}
		while ( $q->have_posts() ) {
			$q->the_post();
			$id = get_the_ID();
			printf(
				'<tr><td>%d</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td><a href="%s" target="_blank" rel="noopener">View</a></td></tr>',
				(int) $id,
				esc_html( get_the_title() ),
				esc_html( (string) get_post_meta( $id, '_maxart_type', true ) ),
				esc_html( (string) get_post_meta( $id, '_maxart_lang', true ) ),
				esc_html( get_post_status( $id ) ),
				esc_url( get_permalink( $id ) )
			);
		}
		wp_reset_postdata();
		echo '</tbody></table></div>';
	}

	public static function render_settings(): void {
		self::require_cap();
		self::notice_from_query();
		$opt = get_option( 'maxart_locations_settings', array() );
		if ( ! is_array( $opt ) ) {
			$opt = array();
		}
		echo '<div class="wrap maxart-wrap"><h1>Settings</h1>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="maxart-form">';
		wp_nonce_field( 'maxart_save_settings' );
		echo '<input type="hidden" name="action" value="maxart_save_settings" />';
		self::field_textarea( 'tpl_service_ar', 'Service template (AR)', (string) ( $opt['tpl_service_ar'] ?? "خدمة {service} في {city}، {country}.\n\n[post_call]" ) );
		self::field_textarea( 'tpl_service_en', 'Service template (EN)', (string) ( $opt['tpl_service_en'] ?? "{service} in {city}, {country}.\n\n[post_call]" ) );
		self::field_textarea( 'tpl_city_ar', 'City template (AR)', (string) ( $opt['tpl_city_ar'] ?? "خدماتنا في {city}.\n\n[post_call]" ) );
		self::field_textarea( 'tpl_city_en', 'City template (EN)', (string) ( $opt['tpl_city_en'] ?? "Our services in {city}.\n\n[post_call]" ) );
		self::field_textarea( 'tpl_country_ar', 'Country template (AR)', (string) ( $opt['tpl_country_ar'] ?? "خدماتنا في {country}.\n\n[post_call]" ) );
		self::field_textarea( 'tpl_country_en', 'Country template (EN)', (string) ( $opt['tpl_country_en'] ?? "Our services in {country}.\n\n[post_call]" ) );
		echo '<h2>kayan-i18n bridge</h2>';
		echo '<p>Constant <code>MAXART_LOCATIONS_ENABLE_EN_REWRITE_FIX</code> is <strong>' . ( MAXART_LOCATIONS_ENABLE_EN_REWRITE_FIX ? 'true' : 'false (disabled)' ) . '</strong>. Review <code>docs/KAYAN_I18N_BRIDGE.md</code> before enabling. Do not enable until you approve.</p>';
		echo '<h2>Seed</h2>';
		$seeded = get_option( MaxArt_Locations_Seed::OPTION_KEY );
		echo '<p>Seed flag: ' . ( $seeded ? 'set at ' . esc_html( (string) $seeded ) : 'not set' ) . '. Re-activation will not duplicate terms (slug upsert).</p>';
		submit_button( 'Save settings' );
		echo '</form></div>';
	}

	public static function ajax_preview_generate(): void {
		self::require_cap();
		check_ajax_referer( 'maxart_preview', 'nonce' );

		$countries = isset( $_POST['countries'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['countries'] ) ) : array();
		$cities    = isset( $_POST['cities'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['cities'] ) ) : array();
		$services  = isset( $_POST['services'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['services'] ) ) : array();
		$types     = isset( $_POST['types'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['types'] ) ) : array();
		$lang      = isset( $_POST['lang'] ) ? sanitize_key( wp_unslash( (string) $_POST['lang'] ) ) : 'ar';
		if ( ! in_array( $lang, array( 'ar', 'en', 'both' ), true ) ) {
			$lang = 'ar';
		}
		$langs = 'both' === $lang ? array( 'ar', 'en' ) : array( $lang );

		$before_pages = self::count_all_pages();
		$plan         = self::build_preview_plan( $countries, $cities, $services, $types, $langs );
		$after_pages  = self::count_all_pages();

		wp_send_json_success(
			array(
				'read_only'         => true,
				'writes'            => 0,
				'page_count_before' => $before_pages,
				'page_count_after'  => $after_pages,
				'page_count_delta'  => $after_pages - $before_pages,
				'create'            => $plan['create'],
				'skip'              => $plan['skip'],
				'blocked'           => $plan['blocked'],
				'conflicts'         => $plan['conflicts'],
				'totals'            => array(
					'create'  => count( $plan['create'] ),
					'skip'    => count( $plan['skip'] ),
					'blocked' => count( $plan['blocked'] ),
					'conflicts' => count( $plan['conflicts'] ),
				),
				'message'           => 'Preview only. Generate is locked in Stage 2.',
			)
		);
	}

	/**
	 * @param list<int>    $country_ids
	 * @param list<int>    $city_ids
	 * @param list<int>    $service_ids
	 * @param list<string> $types
	 * @param list<string> $langs
	 * @return array{create:list<array<string,string>>,skip:list<array<string,string>>,blocked:list<array<string,string>>,conflicts:list<array<string,string>>}
	 */
	private static function build_preview_plan( array $country_ids, array $city_ids, array $service_ids, array $types, array $langs ): array {
		$create = array();
		$skip = array();
		$blocked = array();
		$conflicts = array();

		$country_ids = array_values( array_unique( array_filter( $country_ids ) ) );
		$city_ids    = array_values( array_unique( array_filter( $city_ids ) ) );
		$service_ids = array_values( array_unique( array_filter( $service_ids ) ) );

		foreach ( $langs as $lang ) {
			foreach ( $country_ids as $country_id ) {
				$country = get_term( $country_id, MaxArt_Locations_Taxonomy::TAXONOMY );
				if ( ! $country instanceof WP_Term || (int) $country->parent !== 0 ) {
					continue;
				}
				if ( in_array( 'country', $types, true ) ) {
					self::push_plan_item( $create, $skip, $blocked, $conflicts, 'country', $lang, $country, null, null );
				}
				$selected_cities = array();
				foreach ( $city_ids as $city_id ) {
					$city = get_term( $city_id, MaxArt_Locations_Taxonomy::TAXONOMY );
					if ( ! $city instanceof WP_Term || (int) $city->parent !== (int) $country->term_id ) {
						continue;
					}
					$selected_cities[] = $city;
				}
				foreach ( $selected_cities as $city ) {
					if ( in_array( 'city', $types, true ) ) {
						self::push_plan_item( $create, $skip, $blocked, $conflicts, 'city', $lang, $country, $city, null );
					}
					if ( in_array( 'service', $types, true ) ) {
						foreach ( $service_ids as $service_id ) {
							$service = get_post( $service_id );
							if ( ! $service || 'services' !== $service->post_type ) {
								continue;
							}
							if ( 'en' === $lang && ! MaxArt_Locations_En_Gate::service_allows_english( (int) $service->ID ) ) {
								$blocked[] = array(
									'type'   => 'service',
									'lang'   => 'en',
									'url'    => self::build_url( 'en', $country->slug, $city->slug, $service->post_name ),
									'reason' => 'Service missing English name: ' . $service->post_title,
								);
								continue;
							}
							self::push_plan_item( $create, $skip, $blocked, $conflicts, 'service', $lang, $country, $city, $service );
						}
					}
				}
			}
		}

		return compact( 'create', 'skip', 'blocked', 'conflicts' );
	}

	/**
	 * @param list<array<string,string>> $create
	 * @param list<array<string,string>> $skip
	 * @param list<array<string,string>> $blocked
	 * @param list<array<string,string>> $conflicts
	 */
	private static function push_plan_item( array &$create, array &$skip, array &$blocked, array &$conflicts, string $type, string $lang, WP_Term $country, ?WP_Term $city, ?WP_Post $service ): void {
		$service_slug = $service ? $service->post_name : '';
		$city_slug    = $city ? $city->slug : '';
		$url          = self::build_url( $lang, $country->slug, $city_slug, $service_slug );
		$identity     = implode( '|', array( $type, (string) $country->term_id, $city ? (string) $city->term_id : '0', $service ? (string) $service->ID : '0', $lang ) );

		$existing = self::find_generated_page( $type, (int) $country->term_id, $city ? (int) $city->term_id : 0, $service ? (int) $service->ID : 0, $lang );
		if ( $existing ) {
			$skip[] = array(
				'type'     => $type,
				'lang'     => $lang,
				'url'      => $url,
				'identity' => $identity,
				'reason'   => 'Already generated as page #' . $existing,
			);
			return;
		}

		$path_conflict = self::path_occupied( $lang, $country->slug, $city_slug, $service_slug );
		if ( $path_conflict ) {
			$conflicts[] = array(
				'type'     => $type,
				'lang'     => $lang,
				'url'      => $url,
				'identity' => $identity,
				'reason'   => $path_conflict,
			);
			return;
		}

		$create[] = array(
			'type'     => $type,
			'lang'     => $lang,
			'url'      => $url,
			'identity' => $identity,
			'title'    => self::preview_title( $type, $lang, $country, $city, $service ),
		);
	}

	private static function build_url( string $lang, string $country_slug, string $city_slug = '', string $service_slug = '' ): string {
		$parts = array();
		if ( 'en' === $lang ) {
			$parts[] = 'en';
		}
		$parts[] = $country_slug;
		if ( '' !== $city_slug ) {
			$parts[] = $city_slug;
		}
		if ( '' !== $service_slug ) {
			$parts[] = $service_slug;
		}
		return home_url( '/' . implode( '/', $parts ) . '/' );
	}

	private static function preview_title( string $type, string $lang, WP_Term $country, ?WP_Term $city, ?WP_Post $service ): string {
		$country_name = 'en' === $lang
			? ( MaxArt_Locations_Taxonomy::meta_get( (int) $country->term_id, 'maxart_name_en' ) ?: $country->name )
			: $country->name;
		$city_name = '';
		if ( $city ) {
			$city_name = 'en' === $lang
				? ( MaxArt_Locations_Taxonomy::meta_get( (int) $city->term_id, 'maxart_name_en' ) ?: $city->name )
				: $city->name;
		}
		if ( 'country' === $type ) {
			return $country_name;
		}
		if ( 'city' === $type ) {
			return $city_name . ' — ' . $country_name;
		}
		$service_name = '';
		if ( $service ) {
			$service_name = 'en' === $lang
				? ( MaxArt_Locations_Services_Meta::english_name( (int) $service->ID ) ?: $service->post_title )
				: $service->post_title;
		}
		return $service_name . ' — ' . $city_name;
	}

	private static function find_generated_page( string $type, int $country_id, int $city_id, int $service_id, string $lang ): int {
		$meta_query = array(
			'relation' => 'AND',
			array(
				'key'   => '_maxart_generated',
				'value' => '1',
			),
			array(
				'key'   => '_maxart_type',
				'value' => $type,
			),
			array(
				'key'   => '_maxart_country_id',
				'value' => (string) $country_id,
			),
			array(
				'key'   => '_maxart_lang',
				'value' => $lang,
			),
		);
		if ( $city_id > 0 ) {
			$meta_query[] = array(
				'key'   => '_maxart_city_id',
				'value' => (string) $city_id,
			);
		}
		if ( $service_id > 0 ) {
			$meta_query[] = array(
				'key'   => '_maxart_service_id',
				'value' => (string) $service_id,
			);
		}
		$q = new WP_Query(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => $meta_query,
			)
		);
		return $q->posts ? (int) $q->posts[0] : 0;
	}

	private static function path_occupied( string $lang, string $country_slug, string $city_slug, string $service_slug ): string {
		$path = $country_slug;
		if ( '' !== $city_slug ) {
			$path .= '/' . $city_slug;
		}
		if ( '' !== $service_slug ) {
			$path .= '/' . $service_slug;
		}
		// For AR, hierarchical page path; for EN Polylang may prefix /en/ outside post_name path.
		$page = get_page_by_path( $path );
		if ( $page instanceof WP_Post ) {
			$generated = (string) get_post_meta( $page->ID, '_maxart_generated', true );
			if ( '1' === $generated ) {
				return '';
			}
			return 'URL path occupied by existing page #' . $page->ID . ' (' . $page->post_title . ')';
		}
		if ( 'en' === $lang ) {
			// No extra conflict check beyond AR path for Stage 2 preview.
		}
		unset( $lang );
		return '';
	}

	private static function count_all_pages(): int {
		$counts = wp_count_posts( 'page' );
		$total  = 0;
		if ( is_object( $counts ) ) {
			foreach ( get_object_vars( $counts ) as $n ) {
				$total += (int) $n;
			}
		}
		return $total;
	}

	public static function handle_save_country(): void {
		self::require_cap();
		check_admin_referer( 'maxart_save_country' );
		$term_id = isset( $_POST['term_id'] ) ? absint( $_POST['term_id'] ) : 0;
		$name_ar = isset( $_POST['name_ar'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['name_ar'] ) ) : '';
		$name_en = isset( $_POST['name_en'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['name_en'] ) ) : '';
		$slug    = isset( $_POST['slug'] ) ? MaxArt_Locations_Slug::normalize( wp_unslash( (string) $_POST['slug'] ) ) : '';
		$iso     = isset( $_POST['iso'] ) ? strtoupper( sanitize_text_field( wp_unslash( (string) $_POST['iso'] ) ) ) : '';
		$intro_ar= isset( $_POST['intro_ar'] ) ? wp_kses_post( wp_unslash( (string) $_POST['intro_ar'] ) ) : '';
		$intro_en= isset( $_POST['intro_en'] ) ? wp_kses_post( wp_unslash( (string) $_POST['intro_en'] ) ) : '';
		$status  = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( (string) $_POST['status'] ) ) : 'active';
		if ( ! in_array( $status, array( 'active', 'inactive' ), true ) ) {
			$status = 'active';
		}
		$valid = MaxArt_Locations_Slug::validate( $slug, 'country', $term_id );
		if ( is_wp_error( $valid ) ) {
			self::redirect_msg( 'maxart-locations-countries', $valid->get_error_message(), true );
		}
		if ( '' === $name_ar || '' === $name_en ) {
			self::redirect_msg( 'maxart-locations-countries', 'Arabic and English names are required.', true );
		}
		if ( $term_id > 0 ) {
			$result = wp_update_term(
				$term_id,
				MaxArt_Locations_Taxonomy::TAXONOMY,
				array(
					'name'   => $name_ar,
					'slug'   => $slug,
					'parent' => 0,
				)
			);
		} else {
			$result = wp_insert_term(
				$name_ar,
				MaxArt_Locations_Taxonomy::TAXONOMY,
				array(
					'slug'   => $slug,
					'parent' => 0,
				)
			);
		}
		if ( is_wp_error( $result ) ) {
			self::redirect_msg( 'maxart-locations-countries', $result->get_error_message(), true );
		}
		$term_id = (int) $result['term_id'];
		MaxArt_Locations_Taxonomy::meta_update( $term_id, 'maxart_name_en', $name_en );
		MaxArt_Locations_Taxonomy::meta_update( $term_id, 'maxart_iso', $iso );
		MaxArt_Locations_Taxonomy::meta_update( $term_id, 'maxart_intro_ar', $intro_ar );
		MaxArt_Locations_Taxonomy::meta_update( $term_id, 'maxart_intro_en', $intro_en );
		MaxArt_Locations_Taxonomy::meta_update( $term_id, 'maxart_status', $status );
		self::redirect_msg( 'maxart-locations-countries', 'Country saved (record only, no page created).' );
	}

	public static function handle_delete_country(): void {
		self::require_cap();
		$term_id = isset( $_GET['term_id'] ) ? absint( $_GET['term_id'] ) : 0;
		check_admin_referer( 'maxart_delete_country_' . $term_id );
		$deps = MaxArt_Locations_Taxonomy::dependent_page_count( $term_id );
		$cities = MaxArt_Locations_Taxonomy::get_cities( $term_id );
		if ( $deps > 0 ) {
			self::redirect_msg( 'maxart-locations-countries', 'Delete blocked: ' . $deps . ' generated page(s) depend on this country.', true );
		}
		foreach ( $cities as $city ) {
			$city_deps = MaxArt_Locations_Taxonomy::dependent_page_count( (int) $city->term_id );
			if ( $city_deps > 0 ) {
				self::redirect_msg( 'maxart-locations-countries', 'Delete blocked: city ' . $city->name . ' has generated pages.', true );
			}
		}
		foreach ( $cities as $city ) {
			wp_delete_term( (int) $city->term_id, MaxArt_Locations_Taxonomy::TAXONOMY );
		}
		wp_delete_term( $term_id, MaxArt_Locations_Taxonomy::TAXONOMY );
		self::redirect_msg( 'maxart-locations-countries', 'Country deleted.' );
	}

	public static function handle_save_city(): void {
		self::require_cap();
		check_admin_referer( 'maxart_save_city' );
		$term_id    = isset( $_POST['term_id'] ) ? absint( $_POST['term_id'] ) : 0;
		$country_id = isset( $_POST['country_id'] ) ? absint( $_POST['country_id'] ) : 0;
		$name_ar = isset( $_POST['name_ar'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['name_ar'] ) ) : '';
		$name_en = isset( $_POST['name_en'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['name_en'] ) ) : '';
		$slug    = isset( $_POST['slug'] ) ? MaxArt_Locations_Slug::normalize( wp_unslash( (string) $_POST['slug'] ) ) : '';
		$intro_ar= isset( $_POST['intro_ar'] ) ? wp_kses_post( wp_unslash( (string) $_POST['intro_ar'] ) ) : '';
		$intro_en= isset( $_POST['intro_en'] ) ? wp_kses_post( wp_unslash( (string) $_POST['intro_en'] ) ) : '';
		$status  = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( (string) $_POST['status'] ) ) : 'active';
		if ( ! in_array( $status, array( 'active', 'inactive' ), true ) ) {
			$status = 'active';
		}
		$country = get_term( $country_id, MaxArt_Locations_Taxonomy::TAXONOMY );
		if ( ! $country instanceof WP_Term || (int) $country->parent !== 0 ) {
			self::redirect_msg( 'maxart-locations-cities', 'Valid parent country is required.', true );
		}
		$valid = MaxArt_Locations_Slug::validate( $slug, 'city', $term_id );
		if ( is_wp_error( $valid ) ) {
			self::redirect_msg( 'maxart-locations-cities', $valid->get_error_message(), true );
		}
		if ( '' === $name_ar || '' === $name_en ) {
			self::redirect_msg( 'maxart-locations-cities', 'Arabic and English names are required.', true );
		}
		if ( $term_id > 0 ) {
			$result = wp_update_term(
				$term_id,
				MaxArt_Locations_Taxonomy::TAXONOMY,
				array(
					'name'   => $name_ar,
					'slug'   => $slug,
					'parent' => $country_id,
				)
			);
		} else {
			$result = wp_insert_term(
				$name_ar,
				MaxArt_Locations_Taxonomy::TAXONOMY,
				array(
					'slug'   => $slug,
					'parent' => $country_id,
				)
			);
		}
		if ( is_wp_error( $result ) ) {
			self::redirect_msg( 'maxart-locations-cities', $result->get_error_message(), true );
		}
		$term_id = (int) $result['term_id'];
		MaxArt_Locations_Taxonomy::meta_update( $term_id, 'maxart_name_en', $name_en );
		MaxArt_Locations_Taxonomy::meta_update( $term_id, 'maxart_intro_ar', $intro_ar );
		MaxArt_Locations_Taxonomy::meta_update( $term_id, 'maxart_intro_en', $intro_en );
		MaxArt_Locations_Taxonomy::meta_update( $term_id, 'maxart_status', $status );
		self::redirect_msg( 'maxart-locations-cities', 'City saved (record only, no page created).' );
	}

	public static function handle_delete_city(): void {
		self::require_cap();
		$term_id = isset( $_GET['term_id'] ) ? absint( $_GET['term_id'] ) : 0;
		check_admin_referer( 'maxart_delete_city_' . $term_id );
		$deps = MaxArt_Locations_Taxonomy::dependent_page_count( $term_id );
		if ( $deps > 0 ) {
			self::redirect_msg( 'maxart-locations-cities', 'Delete blocked: ' . $deps . ' generated page(s) depend on this city.', true );
		}
		wp_delete_term( $term_id, MaxArt_Locations_Taxonomy::TAXONOMY );
		self::redirect_msg( 'maxart-locations-cities', 'City deleted.' );
	}

	public static function handle_save_settings(): void {
		self::require_cap();
		check_admin_referer( 'maxart_save_settings' );
		$keys = array( 'tpl_service_ar', 'tpl_service_en', 'tpl_city_ar', 'tpl_city_en', 'tpl_country_ar', 'tpl_country_en' );
		$opt  = array();
		foreach ( $keys as $key ) {
			$opt[ $key ] = isset( $_POST[ $key ] ) ? wp_kses_post( wp_unslash( (string) $_POST[ $key ] ) ) : '';
		}
		update_option( 'maxart_locations_settings', $opt, false );
		self::redirect_msg( 'maxart-locations-settings', 'Settings saved.' );
	}

	private static function redirect_msg( string $page, string $msg, bool $error = false ): void {
		$url = add_query_arg(
			array(
				'page'       => $page,
				'maxart_msg' => $msg,
				'maxart_err' => $error ? '1' : '0',
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}

	private static function field_text( string $name, string $label, string $value ): void {
		printf(
			'<p><label for="%1$s"><strong>%2$s</strong></label><br /><input class="regular-text" type="text" id="%1$s" name="%1$s" value="%3$s" /></p>',
			esc_attr( $name ),
			esc_html( $label ),
			esc_attr( $value )
		);
	}

	private static function field_textarea( string $name, string $label, string $value ): void {
		printf(
			'<p><label for="%1$s"><strong>%2$s</strong></label><br /><textarea class="large-text" rows="4" id="%1$s" name="%1$s">%3$s</textarea></p>',
			esc_attr( $name ),
			esc_html( $label ),
			esc_textarea( $value )
		);
	}

	private static function field_status( string $status ): void {
		echo '<p><label for="status"><strong>Status</strong></label><br /><select id="status" name="status">';
		foreach ( array( 'active' => 'Active', 'inactive' => 'Inactive' ) as $value => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( $status, $value, false ), esc_html( $label ) );
		}
		echo '</select></p>';
	}
}
