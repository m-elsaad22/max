<?php
defined( 'ABSPATH' ) || exit;

final class MaxArt_Locations_Generator {
	public static function init(): void {
		add_action( 'wp_ajax_maxart_preview_generate', array( __CLASS__, 'ajax_preview' ) );
		add_action( 'wp_ajax_maxart_generate_batch', array( __CLASS__, 'ajax_generate_batch' ) );
		add_action( 'wp_ajax_maxart_generate_run', array( __CLASS__, 'ajax_generate_run' ) );
		add_action( 'wp_ajax_maxart_generate_status', array( __CLASS__, 'ajax_generate_status' ) );
		add_action( 'wp_ajax_maxart_generate_tick', array( __CLASS__, 'ajax_generate_tick' ) );
		add_action( 'wp_ajax_nopriv_maxart_generate_tick', array( __CLASS__, 'ajax_generate_tick' ) );
		add_action( 'maxart_locations_generate_tick', array( __CLASS__, 'cron_generate_tick' ) );
		add_action( 'wp_ajax_maxart_ping', array( __CLASS__, 'ajax_ping' ) );
		add_action( 'admin_post_maxart_generator_submit', array( __CLASS__, 'handle_form_submit' ) );
	}

	/**
	 * Non-AJAX fallback: preview and generate work even when admin-ajax is blocked.
	 */
	public static function handle_form_submit(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'غير مسموح.' );
		}
		check_admin_referer( 'maxart_generator_form' );
		if ( function_exists( 'wp_raise_memory_limit' ) ) {
			wp_raise_memory_limit( 'admin' );
		}

		$do = isset( $_POST['maxart_do'] ) ? sanitize_key( wp_unslash( (string) $_POST['maxart_do'] ) ) : '';
		self::record_attempt(
			array(
				'via'    => 'form',
				'do'     => $do,
				'result' => 'received',
			)
		);

		if ( 'continue' === $do ) {
			self::process_form_job();
		}

		$selection   = self::selection_from_request();
		$fingerprint = self::fingerprint_selection( $selection );
		$stored      = get_transient( self::preview_transient_key() );
		$token_ok    = self::preview_token_matches( $stored, self::posted_preview_token() );

		if ( 'preview' === $do ) {
			self::store_selection( $selection );
			try {
				$plan = self::build_plan_from_request();
			} catch ( \Throwable $e ) {
				self::store_form_error( 'تعذّر بناء المعاينة: ' . $e->getMessage() );
				self::redirect_generator( 'error' );
			}
			self::store_preview( $fingerprint, $plan, $selection );
			self::redirect_generator( 'preview' );
		}

		if ( 'generate' !== $do ) {
			self::record_attempt(
				array(
					'via'    => 'form',
					'do'     => $do,
					'result' => 'bad',
					'message'=> 'طلب غير معروف.',
				)
			);
			self::redirect_generator( 'bad' );
		}

		self::store_selection( $selection );

		$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( (string) $_POST['status'] ) ) : 'draft';
		if ( ! in_array( $status, array( 'draft', 'publish' ), true ) ) {
			$status = 'draft';
		}
		if ( 'publish' === $status ) {
			$ack = isset( $_POST['publish_ack'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['publish_ack'] ) ) : '';
			if ( '1' !== $ack ) {
				self::redirect_generator( 'need_ack' );
			}
		}

		$reason = self::selection_block_reason( $selection );
		if ( '' !== $reason ) {
			self::record_attempt(
				array(
					'via'     => 'form',
					'do'      => 'generate',
					'result'  => 'empty',
					'message' => $reason,
				)
			);
			set_transient(
				self::report_transient_key(),
				array(
					'created' => array(),
					'skipped' => array(),
					'failed'  => array(),
					'empty'   => true,
					'reason'  => $reason,
				),
				30 * MINUTE_IN_SECONDS
			);
			self::redirect_generator( 'generated' );
		}
		$create_parents = ! empty( $_POST['create_missing_parents'] );

		self::start_job( $selection, $status, $create_parents );
		self::record_attempt(
			array(
				'via'     => 'form',
				'do'      => 'generate',
				'result'  => 'started',
				'message' => 'بدأ التوليد في الخلفية.',
				'count'   => self::estimate_selection_size( $selection ),
			)
		);
		self::kick_background();
		self::run_job_slice( 8 );
		self::redirect_generator( get_transient( self::job_transient_key() ) ? 'continue' : 'generated' );
	}

	public static function preview_transient_key(): string {
		return 'maxart_preview_' . get_current_user_id();
	}

	public static function report_transient_key(): string {
		return 'maxart_report_' . get_current_user_id();
	}

	public static function job_transient_key(): string {
		return 'maxart_job_' . get_current_user_id();
	}

	public static function selection_transient_key(): string {
		return 'maxart_selection_' . get_current_user_id();
	}

	public static function error_transient_key(): string {
		return 'maxart_form_error_' . get_current_user_id();
	}

	public static function attempt_transient_key(): string {
		return 'maxart_attempt_' . get_current_user_id();
	}

	/** @param array<string,mixed> $attempt */
	public static function record_attempt( array $attempt ): void {
		$attempt['time'] = time();
		set_transient( self::attempt_transient_key(), $attempt, HOUR_IN_SECONDS );
	}

	/** @return array<string,mixed>|null */
	public static function last_attempt(): ?array {
		$attempt = get_transient( self::attempt_transient_key() );
		return is_array( $attempt ) ? $attempt : null;
	}

	public static function posted_preview_token(): string {
		$token = isset( $_POST['maxart_preview_fingerprint'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['maxart_preview_fingerprint'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return preg_match( '/^[a-f0-9]{32}$/', $token ) ? $token : '';
	}

	/**
	 * @param array<string,mixed>|null $stored
	 */
	public static function preview_token_matches( $stored, string $token ): bool {
		return is_array( $stored ) && '' !== $token && hash_equals( (string) ( $stored['fingerprint'] ?? '' ), $token );
	}

	/**
	 * @param array<string,mixed> $plan
	 */
	public static function store_preview( string $fingerprint, array $plan, array $selection ): void {
		set_transient(
			self::preview_transient_key(),
			array(
				'fingerprint' => $fingerprint,
				'plan'        => $plan,
				'pages'       => self::count_pages(),
				'selection'   => $selection,
			),
			30 * MINUTE_IN_SECONDS
		);
	}

	/** @return array{countries:list<int>,cities:list<int>,services:list<int>,types:list<string>,lang:string,parents:string,status:string} */
	public static function selection_from_request(): array {
		$countries = isset( $_POST['countries'] ) ? array_values( array_filter( array_map( 'absint', (array) wp_unslash( $_POST['countries'] ) ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$cities    = isset( $_POST['cities'] ) ? array_values( array_filter( array_map( 'absint', (array) wp_unslash( $_POST['cities'] ) ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$cities    = array_merge( $cities, self::posted_id_list( 'maxart_cities' ) );
		$countries = array_merge( $countries, self::posted_id_list( 'maxart_countries' ) );
		$all_places = isset( $_POST['all_places'] ) ? array_values( array_filter( array_map( 'absint', (array) wp_unslash( $_POST['all_places'] ) ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		foreach ( $all_places as $country_id ) {
			foreach ( MaxArt_Locations_Taxonomy::get_descendants( (int) $country_id ) as $place ) {
				$cities[] = (int) $place->term_id;
			}
			$countries[] = (int) $country_id;
		}
		$cities    = array_values( array_unique( array_filter( array_map( 'intval', $cities ) ) ) );
		$countries = self::expand_countries_from_cities( $countries, $cities );
		$services  = isset( $_POST['services'] ) ? array_values( array_filter( array_map( 'absint', (array) wp_unslash( $_POST['services'] ) ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$services  = array_merge( $services, self::posted_id_list( 'maxart_services' ) );
		if ( ! empty( $_POST['all_services'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$services = array_map(
				'intval',
				get_posts(
					array(
						'post_type'      => 'services',
						'post_status'    => 'publish',
						'posts_per_page' => -1,
						'fields'         => 'ids',
						'orderby'        => 'ID',
						'order'          => 'ASC',
					)
				)
			);
		}
		$types     = isset( $_POST['types'] ) ? array_values( array_filter( array_map( 'sanitize_key', (array) wp_unslash( $_POST['types'] ) ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$lang      = isset( $_POST['lang'] ) ? sanitize_key( wp_unslash( (string) $_POST['lang'] ) ) : 'ar'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! in_array( $lang, array( 'ar', 'en', 'both' ), true ) ) {
			$lang = 'ar';
		}
		$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( (string) $_POST['status'] ) ) : 'draft'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! in_array( $status, array( 'draft', 'publish' ), true ) ) {
			$status = 'draft';
		}
		sort( $countries );
		sort( $cities );
		sort( $services );
		sort( $types );
		return array(
			'countries' => $countries,
			'cities'    => $cities,
			'services'  => $services,
			'types'     => $types,
			'lang'      => $lang,
			'parents'   => ! empty( $_POST['create_missing_parents'] ) ? '1' : '0', // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'status'    => $status,
		);
	}

	/** @param array{countries:list<int>,cities:list<int>,services:list<int>,types:list<string>,lang:string,parents:string,status?:string} $selection */
	public static function fingerprint_selection( array $selection ): string {
		return md5(
			wp_json_encode(
				array(
					$selection['countries'],
					$selection['cities'],
					$selection['services'],
					$selection['types'],
					$selection['lang'],
					$selection['parents'],
				)
			)
		);
	}

	public static function selection_fingerprint_from_request(): string {
		return self::fingerprint_selection( self::selection_from_request() );
	}

	/** @return list<int> */
	private static function posted_id_list( string $key ): array {
		if ( empty( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return array();
		}
		$raw = wp_unslash( $_POST[ $key ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( is_array( $raw ) ) {
			return array_values( array_filter( array_map( 'absint', $raw ) ) );
		}
		$parts = preg_split( '/\s*,\s*/', (string) $raw ) ?: array();
		return array_values( array_filter( array_map( 'absint', $parts ) ) );
	}

	/** @param array<string,mixed> $selection */
	public static function selection_block_reason( array $selection ): string {
		$countries = array_filter( array_map( 'intval', (array) ( $selection['countries'] ?? array() ) ) );
		$cities    = array_filter( array_map( 'intval', (array) ( $selection['cities'] ?? array() ) ) );
		$services  = array_filter( array_map( 'intval', (array) ( $selection['services'] ?? array() ) ) );
		$types     = array_values( array_filter( array_map( 'sanitize_key', (array) ( $selection['types'] ?? array() ) ) ) );
		if ( ! $countries && ! $cities ) {
			return 'لم يصل أي اختيار للدولة أو المدينة. حدّد مدينة واحدة على الأقل ثم أعد المحاولة.';
		}
		if ( ! $types ) {
			return 'لم يُحدد أي نوع صفحة. فعّل صفحة الدولة أو المدينة أو الخدمة ثم أعد المحاولة.';
		}
		if ( in_array( 'service', $types, true ) && ! $services && ! in_array( 'country', $types, true ) && ! in_array( 'city', $types, true ) ) {
			return 'حدّد خدمة واحدة على الأقل لإنشاء صفحات الخدمة.';
		}
		if ( in_array( 'city', $types, true ) && ! $cities && ! in_array( 'country', $types, true ) && ! in_array( 'service', $types, true ) ) {
			return 'صفحات المنطقة والمدينة والحي تحتاج اختيار موقع. حدّد مكاناً واحداً على الأقل.';
		}
		return '';
	}

	/** @param array<string,mixed> $selection */
	public static function estimate_selection_size( array $selection ): int {
		$countries = count( array_filter( array_map( 'intval', (array) ( $selection['countries'] ?? array() ) ) ) );
		$cities    = count( array_filter( array_map( 'intval', (array) ( $selection['cities'] ?? array() ) ) ) );
		$services  = count( array_filter( array_map( 'intval', (array) ( $selection['services'] ?? array() ) ) ) );
		$types     = array_map( 'strval', (array) ( $selection['types'] ?? array() ) );
		$langs     = 'both' === (string) ( $selection['lang'] ?? 'ar' ) ? 2 : 1;
		$total     = 0;
		if ( in_array( 'country', $types, true ) ) {
			$total += $countries * $langs;
		}
		if ( in_array( 'city', $types, true ) ) {
			$total += $cities * $langs;
		}
		if ( in_array( 'service', $types, true ) && $services > 0 ) {
			$total += ( $cities > 0 ? $cities : $countries ) * $services * $langs;
		}
		return $total;
	}

	/** @param array<string,mixed> $selection */
	public static function store_selection( array $selection ): void {
		set_transient( self::selection_transient_key(), $selection, 30 * MINUTE_IN_SECONDS );
	}

	public static function store_form_error( string $message ): void {
		set_transient( self::error_transient_key(), $message, 10 * MINUTE_IN_SECONDS );
	}

	/**
	 * @param array<string,mixed> $plan
	 * @return list<array<string,mixed>>
	 */
	private static function items_to_create( array $plan, bool $create_parents ): array {
		$items = isset( $plan['create'] ) && is_array( $plan['create'] ) ? $plan['create'] : array();
		if ( $create_parents && ! empty( $plan['missing_parents'] ) && is_array( $plan['missing_parents'] ) ) {
			foreach ( $plan['missing_parents'] as $parent ) {
				$parsed = self::item_from_identity( (string) ( $parent['identity'] ?? '' ) );
				if ( $parsed ) {
					array_unshift( $items, $parsed );
				}
			}
		}
		$ready = array();
		$seen  = array();
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$identity = (string) ( $item['identity'] ?? '' );
			if ( '' === $identity || isset( $seen[ $identity ] ) ) {
				continue;
			}
			$seen[ $identity ] = true;
			$ready[]           = $item;
		}
		return $ready;
	}

	private static function process_form_job(): void {
		$slice = self::run_job_slice( 12 );
		if ( empty( $slice['ok'] ) ) {
			self::redirect_generator( 'need_preview' );
		}
		if ( empty( $slice['done'] ) ) {
			self::redirect_generator( 'continue' );
		}
		self::redirect_generator( 'generated' );
	}

	/**
	 * @param array<string,mixed> $selection
	 */
	public static function start_job( array $selection, string $status, bool $create_parents ): void {
		$token = wp_generate_password( 32, false, false );
		set_transient(
			self::job_transient_key(),
			array(
				'selection'      => $selection,
				'offset'         => 0,
				'total'          => self::estimate_selection_size( $selection ),
				'cursor'         => self::empty_cursor(),
				'status'         => $status,
				'create_parents' => $create_parents,
				'user_id'        => get_current_user_id(),
				'token'          => $token,
				'results'        => array(
					'created' => array(),
					'skipped' => array(),
					'failed'  => array(),
				),
				'counts'         => array(
					'created' => 0,
					'skipped' => 0,
					'failed'  => 0,
				),
			),
			2 * DAY_IN_SECONDS
		);
		update_option(
			'maxart_locations_active_job',
			array(
				'user_id' => get_current_user_id(),
				'token'   => $token,
			),
			false
		);
		self::kick_background();
	}

	/** @return array{lang:int,country:int,place:int,service:int,stage:string} */
	private static function empty_cursor(): array {
		return array(
			'lang'    => 0,
			'country' => 0,
			'place'   => 0,
			'service' => 0,
			'stage'   => 'country',
		);
	}

	/**
	 * Create pages until the time budget ends or the selection is finished.
	 *
	 * @return array{ok:bool,done:bool,offset:int,total:int,counts:array<string,int>,results:array<string,mixed>}
	 */
	public static function run_job_slice( float $seconds = 12 ): array {
		$job = get_transient( self::job_transient_key() );
		if ( ! is_array( $job ) || empty( $job['selection'] ) || ! is_array( $job['selection'] ) ) {
			return array(
				'ok'      => false,
				'done'    => false,
				'offset'  => 0,
				'total'   => 0,
				'counts'  => array( 'created' => 0, 'skipped' => 0, 'failed' => 0 ),
				'results' => array(),
			);
		}
		if ( ! self::acquire_job_lock() ) {
			return array(
				'ok'      => true,
				'done'    => false,
				'busy'    => true,
				'offset'  => (int) ( $job['offset'] ?? 0 ),
				'total'   => (int) ( $job['total'] ?? 0 ),
				'counts'  => is_array( $job['counts'] ?? null ) ? $job['counts'] : array( 'created' => 0, 'skipped' => 0, 'failed' => 0 ),
				'results' => array(),
			);
		}
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 45 );
		}
		if ( function_exists( 'wp_raise_memory_limit' ) ) {
			wp_raise_memory_limit( 'admin' );
		}
		self::begin_bulk();

		$status         = in_array( (string) ( $job['status'] ?? '' ), array( 'draft', 'publish' ), true ) ? (string) $job['status'] : 'draft';
		$create_parents = ! empty( $job['create_parents'] );
		$results        = is_array( $job['results'] ?? null ) ? $job['results'] : array( 'created' => array(), 'skipped' => array(), 'failed' => array() );
		$counts         = is_array( $job['counts'] ?? null ) ? $job['counts'] : array( 'created' => 0, 'skipped' => 0, 'failed' => 0 );
		$cursor         = is_array( $job['cursor'] ?? null ) ? $job['cursor'] : self::empty_cursor();
		$offset         = (int) ( $job['offset'] ?? 0 );
		$total          = (int) ( $job['total'] ?? self::estimate_selection_size( $job['selection'] ) );
		$deadline       = microtime( true ) + max( 3, $seconds );
		$done           = false;

		while ( microtime( true ) < $deadline ) {
			$next = self::advance_selection( $job['selection'], $cursor );
			$cursor = $next['cursor'];
			if ( ! empty( $next['done'] ) ) {
				$done = true;
				break;
			}
			$item = $next['item'];
			if ( ! is_array( $item ) ) {
				break;
			}
			$identity = (string) ( $item['identity'] ?? '' );
			try {
				$outcome = self::create_one( $item, $status, $create_parents, true );
			} catch ( \Throwable $e ) {
				$outcome = array(
					'status'   => 'failed',
					'identity' => $identity,
					'reason'   => 'خطأ: ' . $e->getMessage(),
				);
			}
			$bucket = in_array( $outcome['status'] ?? '', array( 'created', 'skipped', 'failed' ), true ) ? $outcome['status'] : 'failed';
			$counts[ $bucket ] = (int) ( $counts[ $bucket ] ?? 0 ) + 1;
			if ( count( $results[ $bucket ] ) < 40 ) {
				$results[ $bucket ][] = $outcome;
			}
			++$offset;
		}

		self::end_bulk( $done );
		$results['counts'] = $counts;
		$results           = self::fill_report_links( $results );
		if ( ! $done ) {
			$job['offset']  = $offset;
			$job['total']   = $total;
			$job['cursor']  = $cursor;
			$job['results'] = $results;
			$job['counts']  = $counts;
			set_transient( self::job_transient_key(), $job, 2 * DAY_IN_SECONDS );
			self::release_job_lock();
			self::kick_background();
			return array(
				'ok'      => true,
				'done'    => false,
				'offset'  => $offset,
				'total'   => $total,
				'counts'  => $counts,
				'results' => $results,
			);
		}

		delete_transient( self::job_transient_key() );
		delete_transient( self::preview_transient_key() );
		delete_option( 'maxart_locations_active_job' );
		self::release_job_lock();
		wp_clear_scheduled_hook( 'maxart_locations_generate_tick' );
		set_transient( self::report_transient_key(), $results, 2 * DAY_IN_SECONDS );
		self::record_attempt(
			array(
				'via'     => 'form',
				'do'      => 'generate',
				'result'  => 'generated',
				'message' => 'انتهى التوليد.',
				'created' => (int) ( $counts['created'] ?? 0 ),
				'failed'  => (int) ( $counts['failed'] ?? 0 ),
			)
		);
		return array(
			'ok'      => true,
			'done'    => true,
			'offset'  => $offset,
			'total'   => $total,
			'counts'  => $counts,
			'results' => $results,
		);
	}

	/**
	 * @param array<string,mixed> $results
	 * @return array<string,mixed>
	 */
	private static function fill_report_links( array $results ): array {
		foreach ( array( 'created', 'skipped' ) as $bucket ) {
			if ( empty( $results[ $bucket ] ) || ! is_array( $results[ $bucket ] ) ) {
				continue;
			}
			foreach ( $results[ $bucket ] as $i => $row ) {
				if ( ! is_array( $row ) || empty( $row['page_id'] ) || ! empty( $row['view'] ) ) {
					continue;
				}
				$page_id = (int) $row['page_id'];
				$link    = get_permalink( $page_id ) ?: '';
				$results[ $bucket ][ $i ]['url']  = $link;
				$results[ $bucket ][ $i ]['view'] = $link;
				$results[ $bucket ][ $i ]['edit'] = get_edit_post_link( $page_id, 'raw' ) ?: '';
			}
		}
		return $results;
	}

	private static function begin_bulk(): void {
		if ( ! defined( 'WP_IMPORTING' ) ) {
			define( 'WP_IMPORTING', true );
		}
		wp_defer_term_counting( true );
		wp_defer_comment_counting( true );
		add_filter( 'wp_revisions_to_keep', array( __CLASS__, 'no_revisions' ), 100, 2 );
	}

	private static function end_bulk( bool $finished ): void {
		wp_defer_term_counting( false );
		wp_defer_comment_counting( false );
		remove_filter( 'wp_revisions_to_keep', array( __CLASS__, 'no_revisions' ), 100 );
		if ( $finished ) {
			do_action( 'litespeed_purge_all' );
		}
	}

	/** @param mixed $post */
	public static function no_revisions( $keep, $post = null ): int {
		unset( $keep, $post );
		return 0;
	}

	private static function redirect_generator( string $flag ): void {
		wp_safe_redirect( add_query_arg( array( 'page' => 'maxart-locations-generator', 'maxart_step' => $flag ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Keep AJAX replies clean JSON even when other plugins print notices,
	 * and turn PHP fatals into a readable JSON error instead of an empty 500.
	 */
	public static function ajax_guard(): void {
		if ( ! headers_sent() ) {
			ob_start();
		}
		register_shutdown_function(
			static function () {
				$err = error_get_last();
				if ( ! $err || ! in_array( $err['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR ), true ) ) {
					return;
				}
				while ( ob_get_level() > 0 ) {
					ob_end_clean();
				}
				if ( ! headers_sent() ) {
					status_header( 200 );
					header( 'Content-Type: application/json; charset=utf-8' );
				}
				echo wp_json_encode(
					array(
						'success' => false,
						'data'    => array(
							'message' => sprintf( 'خطأ PHP قاتل: %s (%s:%d)', $err['message'], basename( $err['file'] ), (int) $err['line'] ),
						),
					)
				);
			}
		);
	}

	public static function send_clean( bool $success, array $data, int $status = 200 ): void {
		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}
		if ( $success ) {
			wp_send_json_success( $data, $status );
		}
		wp_send_json_error( $data, $status );
	}

	public static function ajax_ping(): void {
		self::ajax_guard();
		self::require_cap();
		if ( ! check_ajax_referer( 'maxart_preview', 'nonce', false ) ) {
			self::send_clean( false, array( 'message' => 'انتهت صلاحية الصفحة. حدّث الصفحة (F5) ثم أعد المحاولة.' ), 403 );
		}
		$polylang_lang = function_exists( 'pll_current_language' ) ? (string) pll_current_language() : '';
		self::send_clean(
			true,
			array(
				'plugin_version'   => MAXART_LOCATIONS_VERSION,
				'php'              => PHP_VERSION,
				'memory_limit'     => ini_get( 'memory_limit' ),
				'max_execution'    => ini_get( 'max_execution_time' ),
				'polylang'         => function_exists( 'pll_languages_list' ),
				'polylang_current' => $polylang_lang,
				'countries'        => count( MaxArt_Locations_Taxonomy::get_countries() ),
				'services'         => (int) wp_count_posts( 'services' )->publish,
				'pages'            => self::count_pages(),
			)
		);
	}

	public static function ajax_preview(): void {
		self::ajax_guard();
		self::require_cap();
		if ( ! check_ajax_referer( 'maxart_preview', 'nonce', false ) ) {
			self::send_clean( false, array( 'message' => 'انتهت صلاحية الصفحة. حدّث الصفحة (F5) ثم أعد المحاولة.' ), 403 );
		}
		try {
			$plan = self::build_plan_from_request();
		} catch ( \Throwable $e ) {
			self::send_clean( false, array( 'message' => 'تعذّر بناء المعاينة: ' . $e->getMessage() ), 500 );
		}
		$selection = self::selection_from_request();
		self::store_selection( $selection );
		$fingerprint = self::fingerprint_selection( $selection );
		self::store_preview( $fingerprint, $plan, $selection );
		$before = self::count_pages();
		$after  = self::count_pages();
		self::send_clean(
			true,
			array(
				'read_only'         => true,
				'writes'            => 0,
				'page_count_before' => $before,
				'page_count_after'  => $after,
				'page_count_delta'  => 0,
				'create'            => $plan['create'],
				'skip'              => $plan['skip'],
				'blocked'           => $plan['blocked'],
				'conflicts'         => $plan['conflicts'],
				'missing_parents'   => $plan['missing_parents'],
				'selection'         => $plan['selection'] ?? array(),
				'empty_reason'      => $plan['empty_reason'] ?? '',
				'fingerprint'       => $fingerprint,
				'totals'            => is_array( $plan['totals'] ?? null ) ? $plan['totals'] : array(
					'create'          => count( $plan['create'] ),
					'skip'            => count( $plan['skip'] ),
					'blocked'         => count( $plan['blocked'] ),
					'conflicts'       => count( $plan['conflicts'] ),
					'missing_parents' => count( $plan['missing_parents'] ),
				),
				'message'           => 'معاينة فقط. لم تُنشأ أي صفحات.',
			)
		);
	}

	public static function ajax_generate_run(): void {
		self::ajax_guard();
		self::require_cap();
		if ( ! check_ajax_referer( 'maxart_generate', 'nonce', false ) ) {
			self::send_clean( false, array( 'message' => 'انتهت صلاحية الصفحة. حدّث الصفحة (F5) ثم أعد المحاولة.' ), 403 );
		}
		$resume = ! empty( $_POST['resume'] );
		if ( ! $resume ) {
			$selection = self::selection_from_request();
			$reason    = self::selection_block_reason( $selection );
			if ( '' !== $reason ) {
				self::send_clean( false, array( 'message' => $reason ), 400 );
			}
			$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( (string) $_POST['status'] ) ) : 'draft';
			if ( ! in_array( $status, array( 'draft', 'publish' ), true ) ) {
				$status = 'draft';
			}
			if ( 'publish' === $status ) {
				$ack = isset( $_POST['publish_ack'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['publish_ack'] ) ) : '';
				if ( '1' !== $ack ) {
					self::send_clean( false, array( 'message' => 'يلزم تأكيد أنك تفهم أن الصفحات ستظهر للزوار.' ), 400 );
				}
			}
			self::store_selection( $selection );
			self::start_job( $selection, $status, ! empty( $_POST['create_missing_parents'] ) );
		}
		self::kick_background();
		$slice = self::run_job_slice( 8 );
		if ( empty( $slice['ok'] ) ) {
			self::send_clean( false, array( 'message' => 'لا يوجد توليد جارٍ. ابدأ التوليد من جديد.' ), 400 );
		}
		self::send_clean(
			true,
			array(
				'done'    => ! empty( $slice['done'] ),
				'offset'  => (int) $slice['offset'],
				'total'   => (int) $slice['total'],
				'counts'  => $slice['counts'],
				'results' => ! empty( $slice['done'] ) ? $slice['results'] : array(),
				'message' => ! empty( $slice['done'] ) ? 'انتهى التوليد.' : 'التوليد مستمر.',
			)
		);
	}

	public static function ajax_generate_status(): void {
		self::ajax_guard();
		self::require_cap();
		if ( ! check_ajax_referer( 'maxart_generate', 'nonce', false ) ) {
			self::send_clean( false, array( 'message' => 'انتهت صلاحية الصفحة. حدّث الصفحة (F5) ثم أعد المحاولة.' ), 403 );
		}
		$job = get_transient( self::job_transient_key() );
		if ( is_array( $job ) ) {
			self::kick_background();
			self::send_clean(
				true,
				array(
					'done'    => false,
					'offset'  => (int) ( $job['offset'] ?? 0 ),
					'total'   => (int) ( $job['total'] ?? 0 ),
					'counts'  => is_array( $job['counts'] ?? null ) ? $job['counts'] : array(),
					'results' => array(),
					'message' => 'التوليد مستمر في الخلفية. يمكنك إغلاق الصفحة.',
				)
			);
		}
		$report = get_transient( self::report_transient_key() );
		self::send_clean(
			true,
			array(
				'done'    => true,
				'offset'  => 0,
				'total'   => 0,
				'counts'  => is_array( $report['counts'] ?? null ) ? $report['counts'] : array(),
				'results' => is_array( $report ) ? $report : array( 'created' => array(), 'skipped' => array(), 'failed' => array() ),
				'message' => 'انتهى التوليد.',
			)
		);
	}

	public static function ajax_generate_tick(): void {
		$active = get_option( 'maxart_locations_active_job' );
		$token  = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['token'] ) ) : '';
		if ( ! is_array( $active ) || '' === $token || ! hash_equals( (string) ( $active['token'] ?? '' ), $token ) ) {
			status_header( 403 );
			exit;
		}
		wp_set_current_user( (int) ( $active['user_id'] ?? 0 ) );
		self::background_tick();
		exit;
	}

	public static function cron_generate_tick(): void {
		$active = get_option( 'maxart_locations_active_job' );
		if ( ! is_array( $active ) || empty( $active['user_id'] ) ) {
			return;
		}
		wp_set_current_user( (int) $active['user_id'] );
		self::background_tick();
	}

	public static function kick_background(): void {
		$active = get_option( 'maxart_locations_active_job' );
		if ( ! is_array( $active ) || empty( $active['token'] ) ) {
			return;
		}
		if ( ! wp_next_scheduled( 'maxart_locations_generate_tick' ) ) {
			wp_schedule_single_event( time() + 30, 'maxart_locations_generate_tick' );
		}
		wp_remote_post(
			admin_url( 'admin-ajax.php' ),
			array(
				'timeout'   => 0.01,
				'blocking'  => false,
				'sslverify' => false,
				'body'      => array(
					'action' => 'maxart_generate_tick',
					'token'  => (string) $active['token'],
				),
			)
		);
	}

	private static function background_tick(): void {
		$slice = self::run_job_slice( 20 );
		if ( ! empty( $slice['ok'] ) && empty( $slice['done'] ) ) {
			self::kick_background();
		}
	}

	private static function acquire_job_lock(): bool {
		$locked_at = (int) get_option( 'maxart_locations_job_lock', 0 );
		if ( $locked_at > 0 && ( time() - $locked_at ) < 50 ) {
			return false;
		}
		update_option( 'maxart_locations_job_lock', time(), false );
		return true;
	}

	private static function release_job_lock(): void {
		delete_option( 'maxart_locations_job_lock' );
	}

	public static function ajax_generate_batch(): void {
		self::ajax_guard();
		self::require_cap();
		if ( ! check_ajax_referer( 'maxart_generate', 'nonce', false ) ) {
			self::send_clean( false, array( 'message' => 'انتهت صلاحية الصفحة. حدّث الصفحة (F5) ثم أعد المحاولة.' ), 403 );
		}

		self::record_attempt(
			array(
				'via'    => 'ajax',
				'do'     => 'generate',
				'result' => 'received',
			)
		);

		$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( (string) $_POST['status'] ) ) : 'draft';
		if ( ! in_array( $status, array( 'draft', 'publish' ), true ) ) {
			$status = 'draft';
		}
		if ( 'publish' === $status ) {
			$ack = isset( $_POST['publish_ack'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['publish_ack'] ) ) : '';
			if ( '1' !== $ack ) {
				self::send_clean( false, array( 'message' => 'يلزم تأكيد أنك تفهم أن الصفحات ستظهر للزوار.' ), 400 );
			}
		}

		$items_raw = isset( $_POST['items'] ) ? wp_unslash( $_POST['items'] ) : array();
		if ( is_string( $items_raw ) ) {
			$decoded = json_decode( $items_raw, true );
			$items_raw = is_array( $decoded ) ? $decoded : array( $items_raw );
		}
		if ( ! is_array( $items_raw ) ) {
			$items_raw = array();
		}
		$items_raw = array_map( array( __CLASS__, 'item_from_identity' ), $items_raw );

		$create_parents = ! empty( $_POST['create_missing_parents'] );
		$results = array(
			'created' => array(),
			'skipped' => array(),
			'failed'  => array(),
		);

		foreach ( $items_raw as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			try {
				$outcome = self::create_one( $item, $status, $create_parents );
			} catch ( \Throwable $e ) {
				$outcome = array(
					'status'   => 'failed',
					'identity' => (string) ( $item['identity'] ?? '' ),
					'reason'   => 'خطأ: ' . $e->getMessage(),
				);
			}
			$bucket = in_array( $outcome['status'], array( 'created', 'skipped', 'failed' ), true ) ? $outcome['status'] : 'failed';
			$results[ $bucket ][] = $outcome;
		}

		self::send_clean(
			true,
			array(
				'results' => $results,
				'counts'  => array(
					'created' => count( $results['created'] ),
					'skipped' => count( $results['skipped'] ),
					'failed'  => count( $results['failed'] ),
				),
			)
		);
	}

	/**
	 * Accepts a compact identity string (type|country|city|service|lang) or a legacy item array.
	 *
	 * @param mixed $raw
	 * @return array<string,mixed>
	 */
	private static function item_from_identity( $raw ): array {
		if ( is_array( $raw ) ) {
			return $raw;
		}
		$parts = explode( '|', (string) $raw );
		if ( 5 !== count( $parts ) ) {
			return array();
		}
		return array(
			'type'       => $parts[0],
			'country_id' => $parts[1],
			'city_id'    => $parts[2],
			'service_id' => $parts[3],
			'lang'       => $parts[4],
			'identity'   => (string) $raw,
		);
	}

	/** @return array{create:list<array<string,mixed>>,skip:list<array<string,mixed>>,blocked:list<array<string,mixed>>,conflicts:list<array<string,mixed>>,missing_parents:list<array<string,mixed>>} */
	public static function build_plan_from_request(): array {
		$selection = self::selection_from_request();
		$countries = $selection['countries'];
		$cities    = $selection['cities'];
		$services  = $selection['services'];
		$types     = $selection['types'];
		$lang      = $selection['lang'];
		$langs     = 'both' === $lang ? array( 'ar', 'en' ) : array( $lang );
		if ( self::estimate_selection_size( $selection ) > 800 ) {
			$plan = self::sample_plan( $selection );
			$plan['selection'] = array(
				'countries' => count( array_filter( array_map( 'intval', $countries ) ) ),
				'cities'    => count( array_filter( array_map( 'intval', $cities ) ) ),
				'services'  => count( array_filter( array_map( 'intval', $services ) ) ),
				'types'     => array_values( array_filter( array_map( 'sanitize_key', $types ) ) ),
				'lang'      => $lang,
			);
			$plan['empty_reason'] = self::empty_plan_reason( $plan );
			return $plan;
		}
		$plan      = self::build_plan( $countries, $cities, $services, $types, $langs );
		$plan['selection'] = array(
			'countries' => count( array_filter( array_map( 'intval', $countries ) ) ),
			'cities'    => count( array_filter( array_map( 'intval', $cities ) ) ),
			'services'  => count( array_filter( array_map( 'intval', $services ) ) ),
			'types'     => array_values( array_filter( array_map( 'sanitize_key', $types ) ) ),
			'lang'      => $lang,
		);
		$plan['empty_reason'] = self::empty_plan_reason( $plan );
		return $plan;
	}

	/**
	 * A city selection is enough: its parent country is included automatically.
	 *
	 * @param list<int> $country_ids
	 * @param list<int> $city_ids
	 * @return list<int>
	 */
	public static function expand_countries_from_cities( array $country_ids, array $city_ids ): array {
		$country_ids = array_values( array_unique( array_filter( array_map( 'intval', $country_ids ) ) ) );
		foreach ( $city_ids as $city_id ) {
			$city = get_term( (int) $city_id, MaxArt_Locations_Taxonomy::TAXONOMY );
			if ( $city instanceof WP_Term ) {
				$country = MaxArt_Locations_Taxonomy::root_country( $city );
				if ( $country instanceof WP_Term ) {
					$country_ids[] = (int) $country->term_id;
				}
			}
		}
		$country_ids = array_values( array_unique( array_filter( $country_ids ) ) );
		sort( $country_ids );
		return $country_ids;
	}

	/** @param array<string,mixed> $plan */
	public static function empty_plan_reason( array $plan ): string {
		$created = count( $plan['create'] ?? array() ) + count( $plan['skip'] ?? array() ) + count( $plan['blocked'] ?? array() ) + count( $plan['conflicts'] ?? array() ) + count( $plan['missing_parents'] ?? array() );
		if ( $created > 0 ) {
			return '';
		}
		$selection = is_array( $plan['selection'] ?? null ) ? $plan['selection'] : array();
		$countries = (int) ( $selection['countries'] ?? 0 );
		$cities    = (int) ( $selection['cities'] ?? 0 );
		$services  = (int) ( $selection['services'] ?? 0 );
		$types     = isset( $selection['types'] ) && is_array( $selection['types'] ) ? $selection['types'] : array();
		if ( $countries < 1 && $cities < 1 ) {
			return 'لم يصل أي اختيار للدولة أو المدينة. حدّد مدينة واحدة على الأقل ثم أعد المعاينة.';
		}
		if ( ! $types ) {
			return 'لم يُحدد أي نوع صفحة. فعّل صفحة الدولة أو المدينة أو الخدمة ثم أعد المعاينة.';
		}
		if ( in_array( 'service', $types, true ) && $services < 1 && ! in_array( 'country', $types, true ) && ! in_array( 'city', $types, true ) ) {
			return 'حدّد خدمة واحدة على الأقل لإنشاء صفحات الخدمة.';
		}
		if ( in_array( 'city', $types, true ) && $cities < 1 ) {
			return 'صفحات المنطقة والمدينة والحي تحتاج اختيار موقع. حدّد مكاناً واحداً على الأقل.';
		}
		return 'التحديد الحالي لم ينتج أي صفحة. راجع الدولة والمدينة ونوع الصفحة ثم أعد المعاينة.';
	}

	/**
	 * @param list<int> $country_ids
	 * @param list<int> $city_ids
	 * @param list<int> $service_ids
	 * @param list<string> $types
	 * @param list<string> $langs
	 * @return array{create:list<array<string,mixed>>,skip:list<array<string,mixed>>,blocked:list<array<string,mixed>>,conflicts:list<array<string,mixed>>,missing_parents:list<array<string,mixed>>}
	 */
	public static function build_plan( array $country_ids, array $city_ids, array $service_ids, array $types, array $langs ): array {
		$create = array();
		$skip = array();
		$blocked = array();
		$conflicts = array();
		$missing_parents = array();
		$queued = array();

		$country_ids = array_values( array_unique( array_filter( array_map( 'intval', $country_ids ) ) ) );
		$city_ids = array_values( array_unique( array_filter( array_map( 'intval', $city_ids ) ) ) );
		$service_ids = array_values( array_unique( array_filter( array_map( 'intval', $service_ids ) ) ) );

		foreach ( $langs as $lang ) {
			foreach ( $country_ids as $country_id ) {
				$country = get_term( $country_id, MaxArt_Locations_Taxonomy::TAXONOMY );
				if ( ! $country instanceof WP_Term || (int) $country->parent !== 0 ) {
					continue;
				}
				if ( in_array( 'country', $types, true ) ) {
					self::push_item( $create, $skip, $blocked, $conflicts, $queued, 'country', $lang, $country, null, null );
				}
				$country_places = array();
				foreach ( $city_ids as $city_id ) {
					$city = get_term( $city_id, MaxArt_Locations_Taxonomy::TAXONOMY );
					if ( ! $city instanceof WP_Term ) {
						continue;
					}
					$root = MaxArt_Locations_Taxonomy::root_country( $city );
					if ( ! $root instanceof WP_Term || (int) $root->term_id !== (int) $country->term_id ) {
						continue;
					}
					$country_places[] = $city;
				}
				if ( in_array( 'service', $types, true ) && ! $country_places ) {
					foreach ( $service_ids as $service_id ) {
						$service = get_post( $service_id );
						if ( ! $service || 'services' !== $service->post_type ) {
							continue;
						}
						if ( 'en' === $lang && ! MaxArt_Locations_En_Gate::service_allows_english( (int) $service->ID ) ) {
							$blocked[] = array(
								'type'     => 'service',
								'lang'     => 'en',
								'url'      => self::public_url( 'en', $country->slug, '', $service->post_name ),
								'identity' => self::identity( 'service', 'en', (int) $country->term_id, 0, (int) $service->ID ),
								'reason'   => 'الخدمة بلا اسم إنجليزي: ' . $service->post_title,
							);
							continue;
						}
						self::push_item( $create, $skip, $blocked, $conflicts, $queued, 'service', $lang, $country, null, $service );
					}
				}
				foreach ( $country_places as $city ) {
					$city_id = (int) $city->term_id;
					if ( in_array( 'city', $types, true ) ) {
						$item = self::make_item( 'city', $lang, $country, $city, null );
						$existing = self::find_by_identity( $item['identity'] );
						if ( ! $existing && ! self::find_by_identity( self::identity( 'country', $lang, (int) $country->term_id, 0, 0 ) ) && ! in_array( 'country', $types, true ) ) {
							$parent_identity = self::identity( 'country', $lang, (int) $country->term_id, 0, 0 );
							if ( empty( $queued[ $parent_identity ] ) ) {
								$missing_parents[] = array(
									'type'     => 'country',
									'lang'     => $lang,
									'url'      => $item['url_parent_country'],
									'identity' => $parent_identity,
									'reason'   => 'صفحة المدينة تحتاج صفحة الدولة الأب. ستُنشأ الأب فقط إذا أكّدت الخيار.',
								);
							}
						}
						self::push_item( $create, $skip, $blocked, $conflicts, $queued, 'city', $lang, $country, $city, null );
					}
					if ( in_array( 'service', $types, true ) ) {
						foreach ( $service_ids as $service_id ) {
							$service = get_post( $service_id );
							if ( ! $service || 'services' !== $service->post_type ) {
								continue;
							}
							if ( 'en' === $lang && ! MaxArt_Locations_En_Gate::service_allows_english( (int) $service->ID ) ) {
								$blocked[] = array(
									'type'     => 'service',
									'lang'     => 'en',
									'url'      => self::public_url( 'en', $country->slug, $city->slug, $service->post_name ),
									'identity' => self::identity( 'service', 'en', (int) $country->term_id, (int) $city->term_id, (int) $service->ID ),
									'reason'   => 'الخدمة بلا اسم إنجليزي: ' . $service->post_title,
								);
								continue;
							}
							$item = self::make_item( 'service', $lang, $country, $city, $service );
							$city_identity = self::identity( 'city', $lang, (int) $country->term_id, (int) $city->term_id, 0 );
							$country_identity = self::identity( 'country', $lang, (int) $country->term_id, 0, 0 );
							if ( ! self::find_by_identity( $city_identity ) && empty( $queued[ $city_identity ] ) && ! in_array( 'city', $types, true ) ) {
								$missing_parents[] = array(
									'type'     => 'city',
									'lang'     => $lang,
									'url'      => self::public_url( $lang, $country->slug, $city->slug, '' ),
									'identity' => $city_identity,
									'reason'   => 'صفحة الخدمة تحتاج صفحة المدينة الأب. ستُنشأ الأب فقط إذا أكّدت الخيار.',
								);
							}
							if ( ! self::find_by_identity( $country_identity ) && empty( $queued[ $country_identity ] ) && ! in_array( 'country', $types, true ) && ! in_array( 'city', $types, true ) ) {
								$missing_parents[] = array(
									'type'     => 'country',
									'lang'     => $lang,
									'url'      => self::public_url( $lang, $country->slug, '', '' ),
									'identity' => $country_identity,
									'reason'   => 'صفحة الخدمة تحتاج صفحة الدولة الجد. ستُنشأ الأب فقط إذا أكّدت الخيار.',
								);
							}
							self::push_item( $create, $skip, $blocked, $conflicts, $queued, 'service', $lang, $country, $city, $service );
						}
					}
				}
			}
		}

		// Deduplicate missing parents.
		$seen = array();
		$unique_missing = array();
		foreach ( $missing_parents as $row ) {
			$id = $row['identity'];
			if ( isset( $seen[ $id ] ) ) {
				continue;
			}
			$seen[ $id ] = true;
			$unique_missing[] = $row;
		}

		$plan = array(
			'create'          => array_values( $create ),
			'skip'            => $skip,
			'blocked'         => $blocked,
			'conflicts'       => $conflicts,
			'missing_parents' => $unique_missing,
		);
		$plan['totals'] = array(
			'create'          => count( $plan['create'] ),
			'skip'            => count( $plan['skip'] ),
			'blocked'         => count( $plan['blocked'] ),
			'conflicts'       => count( $plan['conflicts'] ),
			'missing_parents' => count( $plan['missing_parents'] ),
		);
		foreach ( array( 'create', 'skip', 'blocked', 'conflicts', 'missing_parents' ) as $bucket ) {
			if ( count( $plan[ $bucket ] ) > 40 ) {
				$plan[ $bucket ] = array_slice( $plan[ $bucket ], 0, 40 );
				$plan['truncated'] = true;
			}
		}
		return $plan;
	}

	/**
	 * Large selections are previewed from a short sample so the request cannot exhaust memory.
	 *
	 * @param array<string,mixed> $selection
	 * @return array<string,mixed>
	 */
	private static function sample_plan( array $selection ): array {
		$create = array();
		foreach ( self::iterate_selection_items( $selection ) as $item ) {
			$create[] = $item;
			if ( count( $create ) >= 40 ) {
				break;
			}
		}
		$estimate = self::estimate_selection_size( $selection );
		return array(
			'create'          => $create,
			'skip'            => array(),
			'blocked'         => array(),
			'conflicts'       => array(),
			'missing_parents' => array(),
			'truncated'       => true,
			'approximate'     => true,
			'totals'          => array(
				'create'          => $estimate,
				'skip'            => 0,
				'blocked'         => 0,
				'conflicts'       => 0,
				'missing_parents' => 0,
			),
		);
	}

	/**
	 * @param list<array<string,mixed>> $create
	 * @param list<array<string,mixed>> $skip
	 * @param list<array<string,mixed>> $blocked
	 * @param list<array<string,mixed>> $conflicts
	 * @param array<string,bool> $queued
	 */
	private static function push_item( array &$create, array &$skip, array &$blocked, array &$conflicts, array &$queued, string $type, string $lang, WP_Term $country, ?WP_Term $city, ?WP_Post $service ): void {
		$item = self::make_item( $type, $lang, $country, $city, $service );
		$existing = self::find_by_identity( $item['identity'] );
		if ( $existing ) {
			$skip[] = array_merge(
				$item,
				array(
					'reason'  => 'موجودة مسبقاً كصفحة رقم #' . $existing,
					'page_id' => $existing,
				)
			);
			return;
		}
		$conflict = self::path_conflict( $item );
		if ( $conflict ) {
			$conflicts[] = array_merge( $item, array( 'reason' => $conflict ) );
			return;
		}
		$queued[ $item['identity'] ] = true;
		$create[] = $item;
	}

	/** @return array<string,mixed> */
	private static function make_item( string $type, string $lang, WP_Term $country, ?WP_Term $city, ?WP_Post $service ): array {
		$city_id = $city ? (int) $city->term_id : 0;
		$service_id = $service ? (int) $service->ID : 0;
		$service_slug = $service ? $service->post_name : '';
		$city_slug = $city ? $city->slug : '';
		$path      = $city ? MaxArt_Locations_Taxonomy::slug_path( $city ) : array( $country->slug );
		$ctx = array(
			'type'    => $type,
			'lang'    => $lang,
			'country' => $country,
			'city'    => $city,
			'service' => $service,
		);
		return array(
			'type'                => $type,
			'lang'                => $lang,
			'country_id'          => (int) $country->term_id,
			'city_id'             => $city_id,
			'service_id'          => $service_id,
			'country_slug'        => $country->slug,
			'city_slug'           => $city_slug,
			'service_slug'        => $service_slug,
			'path'                => $path,
			'identity'            => self::identity( $type, $lang, (int) $country->term_id, $city_id, $service_id ),
			'url'                 => self::public_url_path( $lang, $path, 'service' === $type ? $service_slug : '' ),
			'url_parent_country'  => self::public_url( $lang, $country->slug, '', '' ),
			'title'               => MaxArt_Locations_Content::build_page_title( $ctx ),
		);
	}

	/** @param list<string> $path */
	public static function public_url_path( string $lang, array $path, string $service_slug = '' ): string {
		$parts = array();
		if ( 'en' === $lang ) {
			$parts[] = 'en';
		}
		foreach ( $path as $slug ) {
			if ( '' !== $slug ) {
				$parts[] = $slug;
			}
		}
		if ( '' !== $service_slug ) {
			$parts[] = $service_slug;
		}
		return home_url( '/' . implode( '/', $parts ) . '/' );
	}

	public static function identity( string $type, string $lang, int $country_id, int $city_id, int $service_id ): string {
		return implode( '|', array( $type, (string) $country_id, (string) $city_id, (string) $service_id, $lang ) );
	}

	public static function public_url( string $lang, string $country_slug, string $city_slug = '', string $service_slug = '' ): string {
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

	/** @var array<string,int>|null */
	private static $identity_cache = null;

	public static function find_by_identity( string $identity ): int {
		if ( null === self::$identity_cache ) {
			self::$identity_cache = array();
		}
		if ( isset( self::$identity_cache[ $identity ] ) ) {
			return (int) self::$identity_cache[ $identity ];
		}
		$found = get_posts(
			array(
				'post_type'              => 'page',
				'post_status'            => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'lang'                   => '',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_key'               => '_maxart_identity',
				'meta_value'             => $identity,
			)
		);
		$id = $found ? (int) $found[0] : 0;
		if ( $id > 0 ) {
			self::$identity_cache[ $identity ] = $id;
		}
		return $id;
	}

	public static function remember_identity( string $identity, int $page_id ): void {
		if ( null === self::$identity_cache ) {
			self::$identity_cache = array();
		}
		self::$identity_cache[ $identity ] = $page_id;
	}

	/** @param array<string,mixed> $item */
	private static function path_conflict( array $item ): string {
		$path_parts = isset( $item['path'] ) && is_array( $item['path'] ) ? $item['path'] : array( (string) ( $item['country_slug'] ?? '' ) );
		if ( empty( $item['path'] ) && ! empty( $item['city_slug'] ) ) {
			$path_parts[] = (string) $item['city_slug'];
		}
		if ( ! empty( $item['service_slug'] ) ) {
			$path_parts[] = (string) $item['service_slug'];
		}
		$path = implode( '/', array_filter( array_map( 'strval', $path_parts ) ) );
		$page = get_page_by_path( $path );
		if ( $page instanceof WP_Post ) {
			if ( '1' === (string) get_post_meta( $page->ID, '_maxart_generated', true ) ) {
				return '';
			}
			if ( '1' === (string) get_post_meta( $page->ID, MaxArt_Locations_Country_Home::META, true ) && 'country' === (string) ( $item['type'] ?? '' ) ) {
				return '';
			}
			return 'URL path occupied by existing page #' . $page->ID . ' (' . $page->post_title . ')';
		}
		return '';
	}

	/**
	 * @param array<string,mixed> $item
	 * @return array{status:string,identity:string,page_id?:int,url?:string,edit?:string,view?:string,reason?:string,title?:string}
	 */
	public static function create_one( array $item, string $status, bool $create_missing_parents, bool $bulk = false ): array {
		$type = sanitize_key( (string) ( $item['type'] ?? '' ) );
		$lang = sanitize_key( (string) ( $item['lang'] ?? 'ar' ) );
		$country_id = absint( $item['country_id'] ?? 0 );
		$city_id = absint( $item['city_id'] ?? 0 );
		$service_id = absint( $item['service_id'] ?? 0 );
		$identity = self::identity( $type, $lang, $country_id, $city_id, $service_id );

		$existing = self::find_by_identity( $identity );
		if ( ! $existing && 'country' === $type ) {
			$country_for_home = get_term( $country_id, MaxArt_Locations_Taxonomy::TAXONOMY );
			if ( $country_for_home instanceof WP_Term ) {
				$home = get_page_by_path( $country_for_home->slug );
				if ( $home instanceof WP_Post && '1' === (string) get_post_meta( $home->ID, MaxArt_Locations_Country_Home::META, true ) ) {
					$existing = (int) $home->ID;
				}
			}
		}
		if ( $existing ) {
			if ( ! $bulk ) {
				MaxArt_Locations_Featured_Image::assign( $existing );
			}
			return array(
				'status'   => 'skipped',
				'identity' => $identity,
				'page_id'  => $existing,
				'reason'   => 'موجودة مسبقاً',
				'edit'     => $bulk ? '' : ( get_edit_post_link( $existing, 'raw' ) ?: '' ),
				'view'     => $bulk ? '' : ( get_permalink( $existing ) ?: '' ),
			);
		}

		$country = get_term( $country_id, MaxArt_Locations_Taxonomy::TAXONOMY );
		if ( ! $country instanceof WP_Term ) {
			return array( 'status' => 'failed', 'identity' => $identity, 'reason' => 'الدولة غير موجودة' );
		}
		$city = $city_id ? get_term( $city_id, MaxArt_Locations_Taxonomy::TAXONOMY ) : null;
		$service = $service_id ? get_post( $service_id ) : null;
		if ( 'city' === $type && ! $city instanceof WP_Term ) {
			return array( 'status' => 'failed', 'identity' => $identity, 'reason' => 'الموقع غير موجود' );
		}
		if ( 'service' === $type && $city_id && ! $city instanceof WP_Term ) {
			return array( 'status' => 'failed', 'identity' => $identity, 'reason' => 'الموقع غير موجود' );
		}
		if ( 'service' === $type && ( ! $service || 'services' !== $service->post_type ) ) {
			return array( 'status' => 'failed', 'identity' => $identity, 'reason' => 'الخدمة غير موجودة' );
		}
		if ( 'en' === $lang && 'service' === $type && $service && ! MaxArt_Locations_En_Gate::service_allows_english( (int) $service->ID ) ) {
			return array( 'status' => 'failed', 'identity' => $identity, 'reason' => 'الاسم الإنجليزي مطلوب' );
		}

		$parent_id = 0;
		if ( 'country' !== $type ) {
			$country_page = self::ensure_location_page( 'country', $lang, $country_id, 0, $status, $create_missing_parents, $bulk );
			if ( ! $country_page ) {
				return array( 'status' => 'failed', 'identity' => $identity, 'reason' => 'صفحة الدولة الأب ناقصة' );
			}
			$parent_id = $country_page;
			if ( $city instanceof WP_Term ) {
				$chain = MaxArt_Locations_Taxonomy::chain_from_country( $city );
				$place_parent = $country_page;
				foreach ( $chain as $place ) {
					$is_target = (int) $place->term_id === (int) $city->term_id;
					if ( 'city' === $type && $is_target ) {
						$parent_id = $place_parent;
						break;
					}
					$place_page = self::ensure_location_page( 'city', $lang, $country_id, (int) $place->term_id, $status, $create_missing_parents || 'service' === $type && $create_missing_parents, $bulk );
					if ( ! $place_page && ( 'service' === $type || ! $is_target ) ) {
						if ( ! $create_missing_parents ) {
							return array( 'status' => 'failed', 'identity' => $identity, 'reason' => 'صفحة الموقع الأب ناقصة' );
						}
					}
					if ( ! $place_page ) {
						return array( 'status' => 'failed', 'identity' => $identity, 'reason' => 'صفحة الموقع الأب ناقصة' );
					}
					$place_parent = $place_page;
					if ( 'service' === $type && $is_target ) {
						$parent_id = $place_page;
					}
				}
			}
		}

		$ctx = array(
			'type'    => $type,
			'lang'    => $lang,
			'country' => $country,
			'city'    => $city instanceof WP_Term ? $city : null,
			'service' => $service instanceof WP_Post ? $service : null,
		);
		$title = MaxArt_Locations_Content::build_page_title( $ctx );
		$content = MaxArt_Locations_Content::build_page_content( $ctx );
		$slug = 'country' === $type ? $country->slug : ( 'city' === $type ? $city->slug : $service->post_name );

		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => $status,
				'post_title'   => $title,
				'post_content' => $content,
				'post_name'    => $slug,
				'post_parent'  => $parent_id,
				'meta_input'   => array(
					'_maxart_generated'  => '1',
					'_maxart_type'       => $type,
					'_maxart_lang'       => $lang,
					'_maxart_country_id' => (string) $country_id,
					'_maxart_city_id'    => (string) $city_id,
					'_maxart_service_id' => (string) $service_id,
					'_maxart_identity'   => $identity,
					'_maxart_noindex'    => '0',
				),
			),
			true
		);
		if ( is_wp_error( $page_id ) ) {
			return array( 'status' => 'failed', 'identity' => $identity, 'reason' => $page_id->get_error_message() );
		}
		$page_id = (int) $page_id;
		self::remember_identity( $identity, $page_id );
		MaxArt_Locations_Featured_Image::assign( $page_id );

		if ( function_exists( 'pll_set_post_language' ) ) {
			pll_set_post_language( $page_id, $lang );
			$other = 'ar' === $lang ? 'en' : 'ar';
			$twin_identity = self::identity( $type, $other, $country_id, $city_id, $service_id );
			$twin_id = self::find_by_identity( $twin_identity );
			if ( $twin_id && function_exists( 'pll_save_post_translations' ) ) {
				$pair = array(
					$lang  => $page_id,
					$other => $twin_id,
				);
				pll_save_post_translations( $pair );
				update_post_meta( $page_id, '_maxart_twin_id', (string) $twin_id );
				update_post_meta( $twin_id, '_maxart_twin_id', (string) $page_id );
			}
		}

		MaxArt_Locations_Seo::apply_to_page( $page_id, $ctx );

		$permalink = $bulk ? '' : ( get_permalink( $page_id ) ?: '' );
		return array(
			'status'   => 'created',
			'identity' => $identity,
			'page_id'  => $page_id,
			'title'    => $title,
			'url'      => $permalink,
			'edit'     => $bulk ? '' : ( get_edit_post_link( $page_id, 'raw' ) ?: '' ),
			'view'     => $permalink,
		);
	}

	private static function ensure_location_page( string $type, string $lang, int $country_id, int $city_id, string $status, bool $create_missing_parents, bool $bulk = false ): int {
		$identity = self::identity( $type, $lang, $country_id, $city_id, 0 );
		$existing = self::find_by_identity( $identity );
		if ( $existing ) {
			return $existing;
		}
		if ( ! $create_missing_parents ) {
			return 0;
		}
		$result = self::create_one(
			array(
				'type'       => $type,
				'lang'       => $lang,
				'country_id' => $country_id,
				'city_id'    => $city_id,
				'service_id' => 0,
			),
			$status,
			true,
			$bulk
		);
		return (int) ( $result['page_id'] ?? 0 );
	}

	/** @var array<string,array<int,list<WP_Term>>> */
	private static array $place_groups = array();

	/**
	 * @param array<string,mixed> $selection
	 * @return array<int,list<WP_Term>>
	 */
	private static function places_by_country( array $selection ): array {
		$city_ids = array_map( 'intval', (array) ( $selection['cities'] ?? array() ) );
		$key      = md5( implode( ',', $city_ids ) );
		if ( isset( self::$place_groups[ $key ] ) ) {
			return self::$place_groups[ $key ];
		}
		$groups = array();
		foreach ( $city_ids as $city_id ) {
			$place = get_term( $city_id, MaxArt_Locations_Taxonomy::TAXONOMY );
			if ( ! $place instanceof WP_Term ) {
				continue;
			}
			$root = MaxArt_Locations_Taxonomy::root_country( $place );
			if ( ! $root instanceof WP_Term ) {
				continue;
			}
			$groups[ (int) $root->term_id ][] = $place;
		}
		self::$place_groups[ $key ] = $groups;
		return $groups;
	}

	/**
	 * Resume the selection from a saved cursor instead of rescanning earlier pages.
	 *
	 * @param array<string,mixed> $selection
	 * @param array<string,mixed> $cursor
	 * @return array{item:?array<string,mixed>,cursor:array<string,mixed>,done:bool}
	 */
	private static function advance_selection( array $selection, array $cursor ): array {
		$country_ids = array_values( array_map( 'intval', (array) ( $selection['countries'] ?? array() ) ) );
		$service_ids = array_values( array_map( 'intval', (array) ( $selection['services'] ?? array() ) ) );
		$types       = array_map( 'strval', (array) ( $selection['types'] ?? array() ) );
		$lang_code   = (string) ( $selection['lang'] ?? 'ar' );
		$langs       = 'both' === $lang_code ? array( 'ar', 'en' ) : array( $lang_code );
		$groups      = self::places_by_country( $selection );
		$cursor      = array_merge( self::empty_cursor(), $cursor );
		$guard       = 0;

		while ( $guard < 10000 ) {
			++$guard;
			if ( (int) $cursor['lang'] >= count( $langs ) ) {
				return array( 'item' => null, 'cursor' => $cursor, 'done' => true );
			}
			if ( (int) $cursor['country'] >= count( $country_ids ) ) {
				$cursor['lang']    = (int) $cursor['lang'] + 1;
				$cursor['country'] = 0;
				$cursor['place']   = 0;
				$cursor['service'] = 0;
				$cursor['stage']   = 'country';
				continue;
			}
			$lang    = $langs[ (int) $cursor['lang'] ];
			$country = get_term( (int) $country_ids[ (int) $cursor['country'] ], MaxArt_Locations_Taxonomy::TAXONOMY );
			if ( ! $country instanceof WP_Term || (int) $country->parent !== 0 ) {
				$cursor['country'] = (int) $cursor['country'] + 1;
				$cursor['place']   = 0;
				$cursor['service'] = 0;
				$cursor['stage']   = 'country';
				continue;
			}
			$places = $groups[ (int) $country->term_id ] ?? array();
			if ( 'country' === $cursor['stage'] ) {
				$cursor['stage']   = 'places';
				$cursor['place']   = 0;
				$cursor['service'] = 0;
				if ( in_array( 'country', $types, true ) ) {
					return array(
						'item'   => self::make_item( 'country', $lang, $country, null, null ),
						'cursor' => $cursor,
						'done'   => false,
					);
				}
				continue;
			}
			if ( ! $places ) {
				if ( ! in_array( 'service', $types, true ) || (int) $cursor['service'] >= count( $service_ids ) ) {
					$cursor['country'] = (int) $cursor['country'] + 1;
					$cursor['stage']   = 'country';
					$cursor['place']   = 0;
					$cursor['service'] = 0;
					continue;
				}
				$service = get_post( (int) $service_ids[ (int) $cursor['service'] ] );
				$cursor['service'] = (int) $cursor['service'] + 1;
				if ( ! $service || 'services' !== $service->post_type ) {
					continue;
				}
				if ( 'en' === $lang && ! MaxArt_Locations_En_Gate::service_allows_english( (int) $service->ID ) ) {
					continue;
				}
				return array(
					'item'   => self::make_item( 'service', $lang, $country, null, $service ),
					'cursor' => $cursor,
					'done'   => false,
				);
			}
			if ( (int) $cursor['place'] >= count( $places ) ) {
				$cursor['country'] = (int) $cursor['country'] + 1;
				$cursor['stage']   = 'country';
				$cursor['place']   = 0;
				$cursor['service'] = 0;
				continue;
			}
			$place = $places[ (int) $cursor['place'] ];
			if ( 'places' === $cursor['stage'] ) {
				$cursor['stage']   = 'service';
				$cursor['service'] = 0;
				if ( in_array( 'city', $types, true ) ) {
					return array(
						'item'   => self::make_item( 'city', $lang, $country, $place, null ),
						'cursor' => $cursor,
						'done'   => false,
					);
				}
				continue;
			}
			if ( ! in_array( 'service', $types, true ) || (int) $cursor['service'] >= count( $service_ids ) ) {
				$cursor['place']   = (int) $cursor['place'] + 1;
				$cursor['stage']   = 'places';
				$cursor['service'] = 0;
				continue;
			}
			$service = get_post( (int) $service_ids[ (int) $cursor['service'] ] );
			$cursor['service'] = (int) $cursor['service'] + 1;
			if ( ! $service || 'services' !== $service->post_type ) {
				continue;
			}
			if ( 'en' === $lang && ! MaxArt_Locations_En_Gate::service_allows_english( (int) $service->ID ) ) {
				continue;
			}
			return array(
				'item'   => self::make_item( 'service', $lang, $country, $place, $service ),
				'cursor' => $cursor,
				'done'   => false,
			);
		}
		return array( 'item' => null, 'cursor' => $cursor, 'done' => false );
	}

	/**
	 * @param array<string,mixed> $selection
	 * @return \Generator<int,array<string,mixed>>
	 */
	private static function iterate_selection_items( array $selection ): \Generator {
		$cursor = self::empty_cursor();
		$guard  = 0;
		while ( $guard < 100000 ) {
			++$guard;
			$next = self::advance_selection( $selection, $cursor );
			$cursor = $next['cursor'];
			if ( ! empty( $next['done'] ) ) {
				return;
			}
			if ( is_array( $next['item'] ) ) {
				yield $next['item'];
			}
		}
	}

	public static function count_pages(): int {
		$counts = wp_count_posts( 'page' );
		$total = 0;
		if ( is_object( $counts ) ) {
			foreach ( get_object_vars( $counts ) as $n ) {
				$total += (int) $n;
			}
		}
		return $total;
	}

	public static function count_generated( bool $include_trash = false ): int {
		$statuses = array( 'publish', 'draft', 'pending', 'private', 'future' );
		if ( $include_trash ) {
			$statuses[] = 'trash';
		}
		$q = new WP_Query(
			array(
				'post_type'      => 'page',
				'post_status'    => $statuses,
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'lang'           => '',
				'meta_key'       => '_maxart_generated',
				'meta_value'     => '1',
			)
		);
		return (int) $q->found_posts;
	}

	private static function require_cap(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			self::send_clean( false, array( 'message' => 'غير مسموح' ), 403 );
		}
	}
}
