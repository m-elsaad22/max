<?php
defined( 'ABSPATH' ) || exit;

final class MaxArt_Locations_Generator {
	public static function init(): void {
		add_action( 'wp_ajax_maxart_preview_generate', array( __CLASS__, 'ajax_preview' ) );
		add_action( 'wp_ajax_maxart_generate_batch', array( __CLASS__, 'ajax_generate_batch' ) );
	}

	public static function ajax_preview(): void {
		self::require_cap();
		check_ajax_referer( 'maxart_preview', 'nonce' );
		$plan = self::build_plan_from_request();
		$before = self::count_pages();
		$after  = self::count_pages();
		wp_send_json_success(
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
				'totals'            => array(
					'create'          => count( $plan['create'] ),
					'skip'            => count( $plan['skip'] ),
					'blocked'         => count( $plan['blocked'] ),
					'conflicts'       => count( $plan['conflicts'] ),
					'missing_parents' => count( $plan['missing_parents'] ),
				),
				'message'           => 'Preview only. No pages created.',
			)
		);
	}

	public static function ajax_generate_batch(): void {
		self::require_cap();
		check_ajax_referer( 'maxart_generate', 'nonce' );

		$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( (string) $_POST['status'] ) ) : 'draft';
		if ( ! in_array( $status, array( 'draft', 'publish' ), true ) ) {
			$status = 'draft';
		}
		if ( 'publish' === $status ) {
			$ack = isset( $_POST['publish_ack'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['publish_ack'] ) ) : '';
			if ( '1' !== $ack ) {
				wp_send_json_error( array( 'message' => 'Published acknowledgement required.' ), 400 );
			}
		}

		$items_raw = isset( $_POST['items'] ) ? wp_unslash( $_POST['items'] ) : array();
		if ( is_string( $items_raw ) ) {
			$decoded = json_decode( $items_raw, true );
			$items_raw = is_array( $decoded ) ? $decoded : array();
		}
		if ( ! is_array( $items_raw ) ) {
			$items_raw = array();
		}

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
			$outcome = self::create_one( $item, $status, $create_parents );
			$bucket  = $outcome['status'];
			$results[ $bucket ][] = $outcome;
		}

		wp_send_json_success(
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

	/** @return array{create:list<array<string,mixed>>,skip:list<array<string,mixed>>,blocked:list<array<string,mixed>>,conflicts:list<array<string,mixed>>,missing_parents:list<array<string,mixed>>} */
	public static function build_plan_from_request(): array {
		$countries = isset( $_POST['countries'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['countries'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$cities    = isset( $_POST['cities'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['cities'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$services  = isset( $_POST['services'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['services'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$types     = isset( $_POST['types'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['types'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$lang      = isset( $_POST['lang'] ) ? sanitize_key( wp_unslash( (string) $_POST['lang'] ) ) : 'ar'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! in_array( $lang, array( 'ar', 'en', 'both' ), true ) ) {
			$lang = 'ar';
		}
		$langs = 'both' === $lang ? array( 'ar', 'en' ) : array( $lang );
		return self::build_plan( $countries, $cities, $services, $types, $langs );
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
				foreach ( $city_ids as $city_id ) {
					$city = get_term( $city_id, MaxArt_Locations_Taxonomy::TAXONOMY );
					if ( ! $city instanceof WP_Term || (int) $city->parent !== (int) $country->term_id ) {
						continue;
					}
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
									'reason'   => 'City page needs country parent. Will create parent only if confirmed.',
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
									'reason'   => 'Service missing English name: ' . $service->post_title,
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
									'reason'   => 'Service page needs city parent. Will create parent only if confirmed.',
								);
							}
							if ( ! self::find_by_identity( $country_identity ) && empty( $queued[ $country_identity ] ) && ! in_array( 'country', $types, true ) && ! in_array( 'city', $types, true ) ) {
								$missing_parents[] = array(
									'type'     => 'country',
									'lang'     => $lang,
									'url'      => self::public_url( $lang, $country->slug, '', '' ),
									'identity' => $country_identity,
									'reason'   => 'Service page needs country ancestor. Will create parent only if confirmed.',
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

		return array(
			'create'          => array_values( $create ),
			'skip'            => $skip,
			'blocked'         => $blocked,
			'conflicts'       => $conflicts,
			'missing_parents' => $unique_missing,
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
					'reason'  => 'Already generated as page #' . $existing,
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
			'identity'            => self::identity( $type, $lang, (int) $country->term_id, $city_id, $service_id ),
			'url'                 => self::public_url( $lang, $country->slug, $city_slug, $service_slug ),
			'url_parent_country'  => self::public_url( $lang, $country->slug, '', '' ),
			'title'               => MaxArt_Locations_Content::build_page_title( $ctx ),
		);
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

	public static function find_by_identity( string $identity ): int {
		$q = new WP_Query(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'   => '_maxart_identity',
						'value' => $identity,
					),
				),
			)
		);
		return $q->posts ? (int) $q->posts[0] : 0;
	}

	/** @param array<string,mixed> $item */
	private static function path_conflict( array $item ): string {
		$path = $item['country_slug'];
		if ( ! empty( $item['city_slug'] ) ) {
			$path .= '/' . $item['city_slug'];
		}
		if ( ! empty( $item['service_slug'] ) ) {
			$path .= '/' . $item['service_slug'];
		}
		$page = get_page_by_path( $path );
		if ( $page instanceof WP_Post ) {
			if ( '1' === (string) get_post_meta( $page->ID, '_maxart_generated', true ) ) {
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
	public static function create_one( array $item, string $status, bool $create_missing_parents ): array {
		$type = sanitize_key( (string) ( $item['type'] ?? '' ) );
		$lang = sanitize_key( (string) ( $item['lang'] ?? 'ar' ) );
		$country_id = absint( $item['country_id'] ?? 0 );
		$city_id = absint( $item['city_id'] ?? 0 );
		$service_id = absint( $item['service_id'] ?? 0 );
		$identity = self::identity( $type, $lang, $country_id, $city_id, $service_id );

		$existing = self::find_by_identity( $identity );
		if ( $existing ) {
			return array(
				'status'   => 'skipped',
				'identity' => $identity,
				'page_id'  => $existing,
				'reason'   => 'Already exists',
				'edit'     => get_edit_post_link( $existing, 'raw' ) ?: '',
				'view'     => get_permalink( $existing ) ?: '',
			);
		}

		$country = get_term( $country_id, MaxArt_Locations_Taxonomy::TAXONOMY );
		if ( ! $country instanceof WP_Term ) {
			return array( 'status' => 'failed', 'identity' => $identity, 'reason' => 'Country not found' );
		}
		$city = $city_id ? get_term( $city_id, MaxArt_Locations_Taxonomy::TAXONOMY ) : null;
		$service = $service_id ? get_post( $service_id ) : null;
		if ( in_array( $type, array( 'city', 'service' ), true ) && ! $city instanceof WP_Term ) {
			return array( 'status' => 'failed', 'identity' => $identity, 'reason' => 'City not found' );
		}
		if ( 'service' === $type && ( ! $service || 'services' !== $service->post_type ) ) {
			return array( 'status' => 'failed', 'identity' => $identity, 'reason' => 'Service not found' );
		}
		if ( 'en' === $lang && 'service' === $type && $service && ! MaxArt_Locations_En_Gate::service_allows_english( (int) $service->ID ) ) {
			return array( 'status' => 'failed', 'identity' => $identity, 'reason' => 'English name required' );
		}

		$parent_id = 0;
		if ( 'city' === $type || 'service' === $type ) {
			$country_page = self::find_by_identity( self::identity( 'country', $lang, $country_id, 0, 0 ) );
			if ( ! $country_page && $create_missing_parents ) {
				$parent_create = self::create_one(
					array(
						'type'       => 'country',
						'lang'       => $lang,
						'country_id' => $country_id,
						'city_id'    => 0,
						'service_id' => 0,
					),
					$status,
					false
				);
				if ( 'created' === $parent_create['status'] || 'skipped' === $parent_create['status'] ) {
					$country_page = (int) ( $parent_create['page_id'] ?? 0 );
				}
			}
			if ( 'city' === $type ) {
				$parent_id = $country_page ?: 0;
				if ( ! $parent_id ) {
					return array( 'status' => 'failed', 'identity' => $identity, 'reason' => 'Missing country parent page' );
				}
			}
		}
		if ( 'service' === $type ) {
			$city_page = self::find_by_identity( self::identity( 'city', $lang, $country_id, $city_id, 0 ) );
			if ( ! $city_page && $create_missing_parents ) {
				$city_create = self::create_one(
					array(
						'type'       => 'city',
						'lang'       => $lang,
						'country_id' => $country_id,
						'city_id'    => $city_id,
						'service_id' => 0,
					),
					$status,
					true
				);
				if ( 'created' === $city_create['status'] || 'skipped' === $city_create['status'] ) {
					$city_page = (int) ( $city_create['page_id'] ?? 0 );
				}
			}
			$parent_id = $city_page ?: 0;
			if ( ! $parent_id ) {
				return array( 'status' => 'failed', 'identity' => $identity, 'reason' => 'Missing city parent page' );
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
			),
			true
		);
		if ( is_wp_error( $page_id ) ) {
			return array( 'status' => 'failed', 'identity' => $identity, 'reason' => $page_id->get_error_message() );
		}
		$page_id = (int) $page_id;

		update_post_meta( $page_id, '_maxart_generated', '1' );
		update_post_meta( $page_id, '_maxart_type', $type );
		update_post_meta( $page_id, '_maxart_lang', $lang );
		update_post_meta( $page_id, '_maxart_country_id', (string) $country_id );
		update_post_meta( $page_id, '_maxart_city_id', (string) $city_id );
		update_post_meta( $page_id, '_maxart_service_id', (string) $service_id );
		update_post_meta( $page_id, '_maxart_identity', $identity );
		update_post_meta( $page_id, '_maxart_noindex', '0' );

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

		return array(
			'status'   => 'created',
			'identity' => $identity,
			'page_id'  => $page_id,
			'title'    => $title,
			'url'      => get_permalink( $page_id ) ?: '',
			'edit'     => get_edit_post_link( $page_id, 'raw' ) ?: '',
			'view'     => get_permalink( $page_id ) ?: '',
		);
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
				'meta_key'       => '_maxart_generated',
				'meta_value'     => '1',
			)
		);
		return (int) $q->found_posts;
	}

	private static function require_cap(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Forbidden' ), 403 );
		}
	}
}
