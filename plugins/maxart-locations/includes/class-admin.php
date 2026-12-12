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
		add_action( 'admin_post_maxart_generated_action', array( __CLASS__, 'handle_generated_action' ) );
	}

	public static function register_menu(): void {
		add_menu_page( 'MAX ART Pages', 'MAX ART Pages', 'manage_options', 'maxart-locations', array( __CLASS__, 'render_services' ), 'dashicons-location-alt', 58 );
		add_submenu_page( 'maxart-locations', 'Services', 'Services', 'manage_options', 'maxart-locations', array( __CLASS__, 'render_services' ) );
		add_submenu_page( 'maxart-locations', 'Countries', 'Countries', 'manage_options', 'maxart-locations-countries', array( __CLASS__, 'render_countries' ) );
		add_submenu_page( 'maxart-locations', 'Cities', 'Cities', 'manage_options', 'maxart-locations-cities', array( __CLASS__, 'render_cities' ) );
		add_submenu_page( 'maxart-locations', 'Generator', 'Generator', 'manage_options', 'maxart-locations-generator', array( __CLASS__, 'render_generator' ) );
		add_submenu_page( 'maxart-locations', 'Generated Pages', 'Generated Pages', 'manage_options', 'maxart-locations-generated', array( __CLASS__, 'render_generated' ) );
		add_submenu_page( 'maxart-locations', 'Settings', 'Settings', 'manage_options', 'maxart-locations-settings', array( __CLASS__, 'render_settings' ) );
		add_submenu_page( 'maxart-locations', 'Diagnostics', 'Diagnostics', 'manage_options', 'maxart-locations-diagnostics', array( __CLASS__, 'render_diagnostics' ) );
		add_submenu_page( 'maxart-locations', 'Undo', 'Undo', 'manage_options', 'maxart-locations-undo', array( __CLASS__, 'render_undo' ) );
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
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'previewNonce' => wp_create_nonce( 'maxart_preview' ),
				'generateNonce' => wp_create_nonce( 'maxart_generate' ),
				'undoNonce' => wp_create_nonce( 'maxart_undo' ),
				'batchSize' => (int) MaxArt_Locations_Settings::get( 'batch_size', 5 ),
				'i18n'      => array(
					'previewOnly'        => 'Preview is read-only.',
					'previewRequired'    => 'Run Preview for the exact current selection before Generate.',
					'selectionChanged'   => 'Selection changed. Run Preview again before Generate.',
					'publishAckRequired' => 'Check “I understand these pages will go live” before generating Published pages.',
					'confirmTitle'       => 'Confirm Generate',
					'confirmProceed'     => 'Generate these pages now?',
					'nothingToCreate'    => 'Preview reports 0 pages to create.',
					'missingParents'     => 'Missing parent pages will also be created because you confirmed.',
					'progress'           => 'Generating…',
					'done'               => 'Generation finished.',
					'undoConfirm'        => 'Type TRASH_GENERATED to confirm.',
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
		$services = get_posts( array( 'post_type' => 'services', 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'posts_per_page' => 200, 'orderby' => 'title', 'order' => 'ASC' ) );
		echo '<div class="wrap maxart-wrap"><h1>MAX ART — Services</h1>';
		echo '<p>Reuses KAYAN <code>services</code> CPT. English name required before English generation.</p>';
		echo '<table class="widefat striped"><thead><tr><th>ID</th><th>Arabic title</th><th>Slug</th><th>English name</th><th>EN ready?</th><th>Status</th><th></th></tr></thead><tbody>';
		foreach ( $services as $service ) {
			$en = MaxArt_Locations_Services_Meta::english_name( (int) $service->ID );
			printf(
				'<tr><td>%d</td><td>%s</td><td><code>%s</code></td><td>%s</td><td>%s</td><td>%s</td><td><a class="button" href="%s">Edit</a></td></tr>',
				(int) $service->ID,
				esc_html( $service->post_title ),
				esc_html( $service->post_name ),
				esc_html( $en !== '' ? $en : '—' ),
				$en !== '' ? '<span class="maxart-ok">Yes</span>' : '<span class="maxart-bad">No</span>',
				esc_html( $service->post_status ),
				esc_url( get_edit_post_link( $service->ID, 'raw' ) )
			);
		}
		echo '</tbody></table></div>';
	}

	public static function render_countries(): void {
		self::require_cap();
		self::notice_from_query();
		$edit_id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$edit = $edit_id ? get_term( $edit_id, MaxArt_Locations_Taxonomy::TAXONOMY ) : null;
		$countries = MaxArt_Locations_Taxonomy::get_countries();
		echo '<div class="wrap maxart-wrap"><h1>Countries</h1><p>Taxonomy <code>maxart_location</code> (does not modify KAYAN <code>cities</code>).</p>';
		echo '<h2>' . ( $edit instanceof WP_Term ? 'Edit country' : 'Add country' ) . '</h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="maxart-form" autocomplete="off">';
		wp_nonce_field( 'maxart_save_country' );
		echo '<input type="hidden" name="action" value="maxart_save_country" />';
		printf( '<input type="hidden" name="term_id" value="%d" />', $edit instanceof WP_Term ? (int) $edit->term_id : 0 );
		self::field_text( 'name_ar', 'Name (AR)', $edit instanceof WP_Term ? $edit->name : '' );
		self::field_text( 'name_en', 'Name (EN)', $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_name_en' ) : '' );
		self::field_text( 'slug', 'URL slug', $edit instanceof WP_Term ? $edit->slug : '' );
		self::field_text( 'iso', 'ISO code', $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_iso' ) : '' );
		self::field_textarea( 'intro_ar', 'Intro (AR)', $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_intro_ar' ) : '' );
		self::field_textarea( 'intro_en', 'Intro (EN)', $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_intro_en' ) : '' );
		self::field_status( $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_status', 'active' ) : 'active' );
		submit_button( $edit instanceof WP_Term ? 'Update country' : 'Add country' );
		echo '</form><h2>All countries</h2><table class="widefat striped"><thead><tr><th>ID</th><th>AR</th><th>EN</th><th>Slug</th><th>ISO</th><th>Cities</th><th>Status</th><th></th></tr></thead><tbody>';
		foreach ( $countries as $term ) {
			$edit_url = add_query_arg( array( 'page' => 'maxart-locations-countries', 'edit' => (int) $term->term_id ), admin_url( 'admin.php' ) );
			$del_url = wp_nonce_url( add_query_arg( array( 'action' => 'maxart_delete_country', 'term_id' => (int) $term->term_id ), admin_url( 'admin-post.php' ) ), 'maxart_delete_country_' . (int) $term->term_id );
			printf(
				'<tr><td>%d</td><td>%s</td><td>%s</td><td><code>%s</code></td><td>%s</td><td>%d</td><td>%s</td><td><a href="%s">Edit</a> | <a class="maxart-danger" href="%s" onclick="return confirm(%s)">Delete</a></td></tr>',
				(int) $term->term_id,
				esc_html( $term->name ),
				esc_html( MaxArt_Locations_Taxonomy::meta_get( (int) $term->term_id, 'maxart_name_en' ) ),
				esc_html( $term->slug ),
				esc_html( MaxArt_Locations_Taxonomy::meta_get( (int) $term->term_id, 'maxart_iso' ) ),
				count( MaxArt_Locations_Taxonomy::get_cities( (int) $term->term_id ) ),
				esc_html( MaxArt_Locations_Taxonomy::meta_get( (int) $term->term_id, 'maxart_status', 'active' ) ),
				esc_url( $edit_url ),
				esc_url( $del_url ),
				esc_attr( wp_json_encode( 'Delete this country?' ) )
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
		echo '<form method="get" class="maxart-inline"><input type="hidden" name="page" value="maxart-locations-cities" /><select name="country_id"><option value="0">All</option>';
		foreach ( $countries as $c ) {
			printf( '<option value="%d"%s>%s</option>', (int) $c->term_id, selected( $filter_country, (int) $c->term_id, false ), esc_html( $c->name ) );
		}
		echo '</select> ';
		submit_button( 'Filter', 'secondary', '', false );
		echo '</form>';
		echo '<h2>' . ( $edit instanceof WP_Term ? 'Edit city' : 'Add city' ) . '</h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="maxart-form" autocomplete="off">';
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
		echo '</form><h2>Cities</h2><table class="widefat striped"><thead><tr><th>ID</th><th>AR</th><th>EN</th><th>Slug</th><th>Country</th><th>Status</th><th></th></tr></thead><tbody>';
		foreach ( $countries as $c ) {
			if ( $filter_country && (int) $c->term_id !== $filter_country ) {
				continue;
			}
			foreach ( MaxArt_Locations_Taxonomy::get_cities( (int) $c->term_id ) as $city ) {
				$edit_url = add_query_arg( array( 'page' => 'maxart-locations-cities', 'edit' => (int) $city->term_id, 'country_id' => (int) $city->parent ), admin_url( 'admin.php' ) );
				$del_url = wp_nonce_url( add_query_arg( array( 'action' => 'maxart_delete_city', 'term_id' => (int) $city->term_id ), admin_url( 'admin-post.php' ) ), 'maxart_delete_city_' . (int) $city->term_id );
				printf(
					'<tr><td>%d</td><td>%s</td><td>%s</td><td><code>%s</code></td><td>%d</td><td>%s</td><td><a href="%s">Edit</a> | <a class="maxart-danger" href="%s" onclick="return confirm(%s)">Delete</a></td></tr>',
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
		}
		echo '</tbody></table></div>';
	}

	public static function render_generator(): void {
		self::require_cap();
		$countries = MaxArt_Locations_Taxonomy::get_countries();
		$services = get_posts( array( 'post_type' => 'services', 'post_status' => 'publish', 'posts_per_page' => 200, 'orderby' => 'title', 'order' => 'ASC' ) );
		echo '<div class="wrap maxart-wrap"><h1>Generator</h1>';
		echo '<div class="notice notice-info"><p>Preview required before Generate. Draft is default. Published needs live acknowledgement. Existing pages are skipped and never modified.</p></div>';
		echo '<form id="maxart-generator-form" class="maxart-form" method="post" action="" autocomplete="off">';
		echo '<h2>Countries &amp; cities</h2><div class="maxart-tree">';
		foreach ( $countries as $country ) {
			$cid = (int) $country->term_id;
			printf( '<fieldset class="maxart-country"><legend><label><input type="checkbox" class="maxart-country-toggle" data-country="%d" name="countries[]" value="%d" /> %s <code>%s</code></label></legend>', $cid, $cid, esc_html( $country->name ), esc_html( $country->slug ) );
			echo '<p><button type="button" class="button maxart-select-cities" data-country="' . esc_attr( (string) $cid ) . '">Select all cities</button> ';
			echo '<button type="button" class="button maxart-clear-cities" data-country="' . esc_attr( (string) $cid ) . '">Clear</button></p>';
			foreach ( MaxArt_Locations_Taxonomy::get_cities( $cid ) as $city ) {
				printf( '<label class="maxart-city"><input type="checkbox" class="maxart-city-cb" data-country="%d" name="cities[]" value="%d" /> %s <code>%s</code></label> ', $cid, (int) $city->term_id, esc_html( $city->name ), esc_html( $city->slug ) );
			}
			echo '</fieldset>';
		}
		echo '</div><h2>Services</h2><p><input type="search" id="maxart-service-search" placeholder="Search services" autocomplete="off" /> <button type="button" class="button" id="maxart-select-services">Select all</button></p><div class="maxart-services">';
		foreach ( $services as $service ) {
			$en = MaxArt_Locations_Services_Meta::english_name( (int) $service->ID );
			$badge = '' === $en ? ' <span class="maxart-bad">EN blocked</span>' : ' <span class="maxart-ok">EN ready</span>';
			printf( '<label class="maxart-service" data-title="%s"><input type="checkbox" name="services[]" value="%d" /> %s <code>%s</code>%s</label> ', esc_attr( strtolower( $service->post_title . ' ' . $service->post_name ) ), (int) $service->ID, esc_html( $service->post_title ), esc_html( $service->post_name ), $badge );
		}
		echo '</div>';
		echo '<h2>Language</h2><label><input type="radio" name="lang" value="ar" checked /> Arabic</label> <label><input type="radio" name="lang" value="en" /> English</label> <label><input type="radio" name="lang" value="both" /> Both</label>';
		echo '<h2>Page types</h2><label><input type="checkbox" name="types[]" value="country" checked /> Country homepage</label> <label><input type="checkbox" name="types[]" value="city" checked /> City homepage</label> <label><input type="checkbox" name="types[]" value="service" checked /> Service-in-city</label>';
		echo '<h2>Status</h2><label><input type="radio" name="status" value="draft" checked /> Draft (default)</label> <label><input type="radio" name="status" value="publish" /> Published</label>';
		echo '<p id="maxart-publish-ack-wrap" class="maxart-publish-ack" hidden><label><input type="checkbox" name="publish_ack" id="maxart-publish-ack" value="1" autocomplete="off" /> I understand these pages will go live</label></p>';
		echo '<p><label><input type="checkbox" name="create_missing_parents" id="maxart-create-parents" value="1" checked /> Create missing parent pages when confirmed</label></p>';
		echo '<p class="submit"><button type="button" class="button button-primary" id="maxart-run-preview">Preview (read-only)</button> <button type="button" class="button button-secondary" id="maxart-run-generate" disabled>Generate</button></p>';
		echo '<p id="maxart-generate-hint" class="description">Generate stays disabled until Preview matches the current selection.</p></form>';
		echo '<div id="maxart-progress" class="maxart-progress" hidden><div class="maxart-progress-bar"><span></span></div><p class="maxart-progress-text"></p></div>';
		echo '<div id="maxart-preview-out" class="maxart-preview" aria-live="polite"></div></div>';
	}

	public static function render_generated(): void {
		self::require_cap();
		self::notice_from_query();
		$type = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( (string) $_GET['type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$lang = isset( $_GET['lang'] ) ? sanitize_key( wp_unslash( (string) $_GET['lang'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( (string) $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$meta_query = array( array( 'key' => '_maxart_generated', 'value' => '1' ) );
		if ( $type ) {
			$meta_query[] = array( 'key' => '_maxart_type', 'value' => $type );
		}
		if ( $lang ) {
			$meta_query[] = array( 'key' => '_maxart_lang', 'value' => $lang );
		}
		$args = array(
			'post_type'      => 'page',
			'post_status'    => $status ? array( $status ) : array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => 200,
			'meta_query'     => $meta_query,
			'orderby'        => 'modified',
			'order'          => 'DESC',
		);
		$q = new WP_Query( $args );
		echo '<div class="wrap maxart-wrap"><h1>Generated Pages</h1>';
		echo '<form method="get" class="maxart-inline"><input type="hidden" name="page" value="maxart-locations-generated" />';
		echo '<select name="type"><option value="">All types</option><option value="country"' . selected( $type, 'country', false ) . '>Country</option><option value="city"' . selected( $type, 'city', false ) . '>City</option><option value="service"' . selected( $type, 'service', false ) . '>Service</option></select> ';
		echo '<select name="lang"><option value="">All langs</option><option value="ar"' . selected( $lang, 'ar', false ) . '>AR</option><option value="en"' . selected( $lang, 'en', false ) . '>EN</option></select> ';
		echo '<select name="status"><option value="">All statuses</option><option value="draft"' . selected( $status, 'draft', false ) . '>Draft</option><option value="publish"' . selected( $status, 'publish', false ) . '>Published</option></select> ';
		submit_button( 'Filter', 'secondary', '', false );
		echo '</form>';
		echo '<table class="widefat striped"><thead><tr><th>ID</th><th>Title</th><th>Type</th><th>Lang</th><th>Country</th><th>City</th><th>Service</th><th>Status</th><th>Index</th><th>URL</th><th>Actions</th></tr></thead><tbody>';
		if ( ! $q->have_posts() ) {
			echo '<tr><td colspan="11">No generated pages.</td></tr>';
		}
		while ( $q->have_posts() ) {
			$q->the_post();
			$id = get_the_ID();
			$noindex = '1' === (string) get_post_meta( $id, '_maxart_noindex', true );
			$action_base = wp_nonce_url( admin_url( 'admin-post.php?action=maxart_generated_action&page_id=' . $id ), 'maxart_generated_' . $id );
			printf(
				'<tr><td>%d</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td><a href="%s" target="_blank" rel="noopener">View</a></td><td><a href="%s">Edit</a> | <a href="%s">%s</a> | <a href="%s">%s</a> | <a class="maxart-danger" href="%s">Trash</a></td></tr>',
				(int) $id,
				esc_html( get_the_title() ),
				esc_html( (string) get_post_meta( $id, '_maxart_type', true ) ),
				esc_html( (string) get_post_meta( $id, '_maxart_lang', true ) ),
				esc_html( (string) get_post_meta( $id, '_maxart_country_id', true ) ),
				esc_html( (string) get_post_meta( $id, '_maxart_city_id', true ) ),
				esc_html( (string) get_post_meta( $id, '_maxart_service_id', true ) ),
				esc_html( get_post_status( $id ) ),
				$noindex ? 'noindex' : 'index',
				esc_url( get_permalink( $id ) ),
				esc_url( get_edit_post_link( $id, 'raw' ) ),
				esc_url( $action_base . '&do=toggle_status' ),
				'publish' === get_post_status( $id ) ? 'Set draft' : 'Publish',
				esc_url( $action_base . '&do=toggle_noindex' ),
				$noindex ? 'Set index' : 'Set noindex',
				esc_url( $action_base . '&do=trash' )
			);
		}
		wp_reset_postdata();
		echo '</tbody></table></div>';
	}

	public static function render_settings(): void {
		self::require_cap();
		self::notice_from_query();
		$opt = MaxArt_Locations_Settings::all();
		echo '<div class="wrap maxart-wrap"><h1>Settings</h1><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="maxart-form" autocomplete="off">';
		wp_nonce_field( 'maxart_save_settings' );
		echo '<input type="hidden" name="action" value="maxart_save_settings" />';
		echo '<h2>/en/ bridge</h2><p><label><input type="checkbox" name="enable_en_rewrite_fix" value="1"' . checked( ! empty( $opt['enable_en_rewrite_fix'] ), true, false ) . ' /> Enable kayan-i18n /en/ bridge for generated EN pages (default OFF). Flush permalinks after changing.</label></p>';
		echo '<h2>Generator</h2>';
		printf( '<p><label>AJAX batch size <input type="number" min="1" max="25" name="batch_size" value="%d" /></label></p>', (int) $opt['batch_size'] );
		$fields = array(
			'tpl_service_ar' => 'Service template AR', 'tpl_service_en' => 'Service template EN',
			'tpl_city_ar' => 'City template AR', 'tpl_city_en' => 'City template EN',
			'tpl_country_ar' => 'Country template AR', 'tpl_country_en' => 'Country template EN',
			'seo_title_service_ar' => 'SEO title service AR', 'seo_title_service_en' => 'SEO title service EN',
			'seo_title_city_ar' => 'SEO title city AR', 'seo_title_city_en' => 'SEO title city EN',
			'seo_title_country_ar' => 'SEO title country AR', 'seo_title_country_en' => 'SEO title country EN',
			'seo_desc_service_ar' => 'SEO desc service AR', 'seo_desc_service_en' => 'SEO desc service EN',
			'seo_desc_city_ar' => 'SEO desc city AR', 'seo_desc_city_en' => 'SEO desc city EN',
			'seo_desc_country_ar' => 'SEO desc country AR', 'seo_desc_country_en' => 'SEO desc country EN',
		);
		foreach ( $fields as $key => $label ) {
			self::field_textarea( $key, $label . ' ({service} {city} {country})', (string) $opt[ $key ] );
		}
		submit_button( 'Save settings' );
		echo '</form></div>';
	}

	public static function render_diagnostics(): void {
		self::require_cap();
		$d = MaxArt_Locations_Diagnostics::run();
		echo '<div class="wrap maxart-wrap"><h1>Diagnostics</h1><pre class="maxart-diag">';
		echo esc_html( wp_json_encode( $d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
		echo '</pre></div>';
	}

	public static function render_undo(): void {
		self::require_cap();
		$count = MaxArt_Locations_Generator::count_generated();
		echo '<div class="wrap maxart-wrap"><h1>Undo</h1>';
		echo '<div class="notice notice-warning"><p>Trashes <strong>only</strong> pages with <code>_maxart_generated=1</code>. Other content is never touched.</p></div>';
		printf( '<p>Generated pages currently found: <strong>%d</strong></p>', (int) $count );
		echo '<p><label>Batch size <input type="number" id="maxart-undo-batch" min="1" max="50" value="20" /></label></p>';
		echo '<p><label>Type <code>TRASH_GENERATED</code> to confirm <input type="text" id="maxart-undo-confirm" autocomplete="off" /></label></p>';
		echo '<p><button type="button" class="button button-danger" id="maxart-run-undo">Trash generated pages (batch)</button></p>';
		echo '<div id="maxart-undo-out" class="maxart-preview"></div></div>';
	}

	public static function handle_generated_action(): void {
		self::require_cap();
		$page_id = isset( $_GET['page_id'] ) ? absint( $_GET['page_id'] ) : 0;
		check_admin_referer( 'maxart_generated_' . $page_id );
		if ( '1' !== (string) get_post_meta( $page_id, '_maxart_generated', true ) ) {
			self::redirect_msg( 'maxart-locations-generated', 'Not a generated page.', true );
		}
		$do = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( (string) $_GET['do'] ) ) : '';
		if ( 'trash' === $do ) {
			wp_trash_post( $page_id );
			self::redirect_msg( 'maxart-locations-generated', 'Page trashed.' );
		}
		if ( 'toggle_status' === $do ) {
			$status = get_post_status( $page_id );
			wp_update_post( array( 'ID' => $page_id, 'post_status' => 'publish' === $status ? 'draft' : 'publish' ) );
			self::redirect_msg( 'maxart-locations-generated', 'Status updated.' );
		}
		if ( 'toggle_noindex' === $do ) {
			$cur = '1' === (string) get_post_meta( $page_id, '_maxart_noindex', true );
			update_post_meta( $page_id, '_maxart_noindex', $cur ? '0' : '1' );
			$post = get_post( $page_id );
			$country = get_term( absint( get_post_meta( $page_id, '_maxart_country_id', true ) ), MaxArt_Locations_Taxonomy::TAXONOMY );
			if ( $post && $country instanceof WP_Term ) {
				$city_id = absint( get_post_meta( $page_id, '_maxart_city_id', true ) );
				$service_id = absint( get_post_meta( $page_id, '_maxart_service_id', true ) );
				$ctx = array(
					'type' => (string) get_post_meta( $page_id, '_maxart_type', true ),
					'lang' => (string) get_post_meta( $page_id, '_maxart_lang', true ),
					'country' => $country,
					'city' => $city_id ? get_term( $city_id, MaxArt_Locations_Taxonomy::TAXONOMY ) : null,
					'service' => $service_id ? get_post( $service_id ) : null,
				);
				MaxArt_Locations_Seo::apply_to_page( $page_id, $ctx );
			}
			self::redirect_msg( 'maxart-locations-generated', 'Index flag updated.' );
		}
		self::redirect_msg( 'maxart-locations-generated', 'Unknown action.', true );
	}

	public static function handle_save_settings(): void {
		self::require_cap();
		check_admin_referer( 'maxart_save_settings' );
		$data = array(
			'enable_en_rewrite_fix' => ! empty( $_POST['enable_en_rewrite_fix'] ) ? 1 : 0,
			'batch_size' => isset( $_POST['batch_size'] ) ? absint( $_POST['batch_size'] ) : 5,
		);
		foreach ( array_keys( MaxArt_Locations_Settings::defaults() ) as $key ) {
			if ( isset( $_POST[ $key ] ) && ! in_array( $key, array( 'enable_en_rewrite_fix', 'batch_size' ), true ) ) {
				$data[ $key ] = wp_kses_post( wp_unslash( (string) $_POST[ $key ] ) );
			}
		}
		MaxArt_Locations_Settings::update( $data );
		if ( ! empty( $data['enable_en_rewrite_fix'] ) ) {
			flush_rewrite_rules( false );
		}
		self::redirect_msg( 'maxart-locations-settings', 'Settings saved.' );
	}

	public static function handle_save_country(): void {
		self::require_cap();
		check_admin_referer( 'maxart_save_country' );
		$term_id = isset( $_POST['term_id'] ) ? absint( $_POST['term_id'] ) : 0;
		$name_ar = isset( $_POST['name_ar'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['name_ar'] ) ) : '';
		$name_en = isset( $_POST['name_en'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['name_en'] ) ) : '';
		$slug = isset( $_POST['slug'] ) ? MaxArt_Locations_Slug::normalize( wp_unslash( (string) $_POST['slug'] ) ) : '';
		$iso = isset( $_POST['iso'] ) ? strtoupper( sanitize_text_field( wp_unslash( (string) $_POST['iso'] ) ) ) : '';
		$intro_ar = isset( $_POST['intro_ar'] ) ? wp_kses_post( wp_unslash( (string) $_POST['intro_ar'] ) ) : '';
		$intro_en = isset( $_POST['intro_en'] ) ? wp_kses_post( wp_unslash( (string) $_POST['intro_en'] ) ) : '';
		$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( (string) $_POST['status'] ) ) : 'active';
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
		$result = $term_id > 0
			? wp_update_term( $term_id, MaxArt_Locations_Taxonomy::TAXONOMY, array( 'name' => $name_ar, 'slug' => $slug, 'parent' => 0 ) )
			: wp_insert_term( $name_ar, MaxArt_Locations_Taxonomy::TAXONOMY, array( 'slug' => $slug, 'parent' => 0 ) );
		if ( is_wp_error( $result ) ) {
			self::redirect_msg( 'maxart-locations-countries', $result->get_error_message(), true );
		}
		$term_id = (int) $result['term_id'];
		MaxArt_Locations_Taxonomy::meta_update( $term_id, 'maxart_name_en', $name_en );
		MaxArt_Locations_Taxonomy::meta_update( $term_id, 'maxart_iso', $iso );
		MaxArt_Locations_Taxonomy::meta_update( $term_id, 'maxart_intro_ar', $intro_ar );
		MaxArt_Locations_Taxonomy::meta_update( $term_id, 'maxart_intro_en', $intro_en );
		MaxArt_Locations_Taxonomy::meta_update( $term_id, 'maxart_status', $status );
		self::redirect_msg( 'maxart-locations-countries', 'Country saved.' );
	}

	public static function handle_delete_country(): void {
		self::require_cap();
		$term_id = isset( $_GET['term_id'] ) ? absint( $_GET['term_id'] ) : 0;
		check_admin_referer( 'maxart_delete_country_' . $term_id );
		if ( MaxArt_Locations_Taxonomy::dependent_page_count( $term_id ) > 0 ) {
			self::redirect_msg( 'maxart-locations-countries', 'Delete blocked: generated pages depend on this country.', true );
		}
		foreach ( MaxArt_Locations_Taxonomy::get_cities( $term_id ) as $city ) {
			if ( MaxArt_Locations_Taxonomy::dependent_page_count( (int) $city->term_id ) > 0 ) {
				self::redirect_msg( 'maxart-locations-countries', 'Delete blocked: city has generated pages.', true );
			}
		}
		foreach ( MaxArt_Locations_Taxonomy::get_cities( $term_id ) as $city ) {
			wp_delete_term( (int) $city->term_id, MaxArt_Locations_Taxonomy::TAXONOMY );
		}
		wp_delete_term( $term_id, MaxArt_Locations_Taxonomy::TAXONOMY );
		self::redirect_msg( 'maxart-locations-countries', 'Country deleted.' );
	}

	public static function handle_save_city(): void {
		self::require_cap();
		check_admin_referer( 'maxart_save_city' );
		$term_id = isset( $_POST['term_id'] ) ? absint( $_POST['term_id'] ) : 0;
		$country_id = isset( $_POST['country_id'] ) ? absint( $_POST['country_id'] ) : 0;
		$name_ar = isset( $_POST['name_ar'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['name_ar'] ) ) : '';
		$name_en = isset( $_POST['name_en'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['name_en'] ) ) : '';
		$slug = isset( $_POST['slug'] ) ? MaxArt_Locations_Slug::normalize( wp_unslash( (string) $_POST['slug'] ) ) : '';
		$intro_ar = isset( $_POST['intro_ar'] ) ? wp_kses_post( wp_unslash( (string) $_POST['intro_ar'] ) ) : '';
		$intro_en = isset( $_POST['intro_en'] ) ? wp_kses_post( wp_unslash( (string) $_POST['intro_en'] ) ) : '';
		$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( (string) $_POST['status'] ) ) : 'active';
		if ( ! in_array( $status, array( 'active', 'inactive' ), true ) ) {
			$status = 'active';
		}
		$country = get_term( $country_id, MaxArt_Locations_Taxonomy::TAXONOMY );
		if ( ! $country instanceof WP_Term || (int) $country->parent !== 0 ) {
			self::redirect_msg( 'maxart-locations-cities', 'Valid parent country required.', true );
		}
		$valid = MaxArt_Locations_Slug::validate( $slug, 'city', $term_id );
		if ( is_wp_error( $valid ) ) {
			self::redirect_msg( 'maxart-locations-cities', $valid->get_error_message(), true );
		}
		if ( '' === $name_ar || '' === $name_en ) {
			self::redirect_msg( 'maxart-locations-cities', 'Arabic and English names are required.', true );
		}
		$result = $term_id > 0
			? wp_update_term( $term_id, MaxArt_Locations_Taxonomy::TAXONOMY, array( 'name' => $name_ar, 'slug' => $slug, 'parent' => $country_id ) )
			: wp_insert_term( $name_ar, MaxArt_Locations_Taxonomy::TAXONOMY, array( 'slug' => $slug, 'parent' => $country_id ) );
		if ( is_wp_error( $result ) ) {
			self::redirect_msg( 'maxart-locations-cities', $result->get_error_message(), true );
		}
		$term_id = (int) $result['term_id'];
		MaxArt_Locations_Taxonomy::meta_update( $term_id, 'maxart_name_en', $name_en );
		MaxArt_Locations_Taxonomy::meta_update( $term_id, 'maxart_intro_ar', $intro_ar );
		MaxArt_Locations_Taxonomy::meta_update( $term_id, 'maxart_intro_en', $intro_en );
		MaxArt_Locations_Taxonomy::meta_update( $term_id, 'maxart_status', $status );
		self::redirect_msg( 'maxart-locations-cities', 'City saved.' );
	}

	public static function handle_delete_city(): void {
		self::require_cap();
		$term_id = isset( $_GET['term_id'] ) ? absint( $_GET['term_id'] ) : 0;
		check_admin_referer( 'maxart_delete_city_' . $term_id );
		if ( MaxArt_Locations_Taxonomy::dependent_page_count( $term_id ) > 0 ) {
			self::redirect_msg( 'maxart-locations-cities', 'Delete blocked: generated pages depend on this city.', true );
		}
		wp_delete_term( $term_id, MaxArt_Locations_Taxonomy::TAXONOMY );
		self::redirect_msg( 'maxart-locations-cities', 'City deleted.' );
	}

	private static function redirect_msg( string $page, string $msg, bool $error = false ): void {
		wp_safe_redirect( add_query_arg( array( 'page' => $page, 'maxart_msg' => $msg, 'maxart_err' => $error ? '1' : '0' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	private static function field_text( string $name, string $label, string $value ): void {
		printf( '<p><label for="%1$s"><strong>%2$s</strong></label><br /><input class="regular-text" type="text" id="%1$s" name="%1$s" value="%3$s" autocomplete="off" /></p>', esc_attr( $name ), esc_html( $label ), esc_attr( $value ) );
	}

	private static function field_textarea( string $name, string $label, string $value ): void {
		printf( '<p><label for="%1$s"><strong>%2$s</strong></label><br /><textarea class="large-text" rows="4" id="%1$s" name="%1$s">%3$s</textarea></p>', esc_attr( $name ), esc_html( $label ), esc_textarea( $value ) );
	}

	private static function field_status( string $status ): void {
		echo '<p><label for="status"><strong>Status</strong></label><br /><select id="status" name="status">';
		foreach ( array( 'active' => 'Active', 'inactive' => 'Inactive' ) as $value => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( $status, $value, false ), esc_html( $label ) );
		}
		echo '</select></p>';
	}
}
