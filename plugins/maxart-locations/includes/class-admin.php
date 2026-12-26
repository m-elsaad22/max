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
		add_action( 'admin_post_maxart_save_service_kinds', array( __CLASS__, 'handle_save_service_kinds' ) );
		add_action( 'admin_post_maxart_generated_action', array( __CLASS__, 'handle_generated_action' ) );
	}

	public static function register_menu(): void {
		add_menu_page( 'صفحات ماكس آرت', 'صفحات ماكس آرت', 'manage_options', 'maxart-locations', array( __CLASS__, 'render_services' ), 'dashicons-location-alt', 58 );
		add_submenu_page( 'maxart-locations', 'الخدمات', 'الخدمات', 'manage_options', 'maxart-locations', array( __CLASS__, 'render_services' ) );
		add_submenu_page( 'maxart-locations', 'الدول', 'الدول', 'manage_options', 'maxart-locations-countries', array( __CLASS__, 'render_countries' ) );
		add_submenu_page( 'maxart-locations', 'المدن', 'المدن', 'manage_options', 'maxart-locations-cities', array( __CLASS__, 'render_cities' ) );
		add_submenu_page( 'maxart-locations', 'مولّد الصفحات', 'مولّد الصفحات', 'manage_options', 'maxart-locations-generator', array( __CLASS__, 'render_generator' ) );
		add_submenu_page( 'maxart-locations', 'الصفحات المُنشأة', 'الصفحات المُنشأة', 'manage_options', 'maxart-locations-generated', array( __CLASS__, 'render_generated' ) );
		add_submenu_page( 'maxart-locations', 'الإعدادات', 'الإعدادات', 'manage_options', 'maxart-locations-settings', array( __CLASS__, 'render_settings' ) );
		add_submenu_page( 'maxart-locations', 'التشخيص', 'التشخيص', 'manage_options', 'maxart-locations-diagnostics', array( __CLASS__, 'render_diagnostics' ) );
		add_submenu_page( 'maxart-locations', 'التراجع (Undo)', 'التراجع (Undo)', 'manage_options', 'maxart-locations-undo', array( __CLASS__, 'render_undo' ) );
	}

	public static function assets( string $hook ): void {
		if ( false === strpos( $hook, 'maxart-locations' ) ) {
			return;
		}
		$css_ver = MAXART_LOCATIONS_VERSION . '.' . (int) @filemtime( MAXART_LOCATIONS_DIR . 'assets/admin.css' );
		$js_ver  = MAXART_LOCATIONS_VERSION . '.' . (int) @filemtime( MAXART_LOCATIONS_DIR . 'assets/admin.js' );
		wp_enqueue_style( 'maxart-locations-admin', MAXART_LOCATIONS_URL . 'assets/admin.css', array(), $css_ver );
		wp_enqueue_script( 'maxart-locations-admin', MAXART_LOCATIONS_URL . 'assets/admin.js', array( 'jquery' ), $js_ver, true );
		wp_localize_script(
			'maxart-locations-admin',
			'MaxArtLocationsAdmin',
			array(
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'previewNonce'  => wp_create_nonce( 'maxart_preview' ),
				'generateNonce' => wp_create_nonce( 'maxart_generate' ),
				'undoNonce'     => wp_create_nonce( 'maxart_undo' ),
				'batchSize'     => (int) MaxArt_Locations_Settings::get( 'batch_size', 5 ),
				'i18n'          => array(
					'previewOnly'        => 'المعاينة للقراءة فقط — لا تُنشئ أي صفحات.',
					'previewRequired'    => 'شغّل المعاينة أولاً لنفس التحديد الحالي قبل التوليد.',
					'selectionChanged'   => 'تغيّر التحديد. شغّل المعاينة من جديد قبل التوليد.',
					'previewMatches'     => 'المعاينة مطابقة للتحديد الحالي — يمكنك التوليد.',
					'publishAckRequired' => 'فعّل خانة «أفهم أن هذه الصفحات ستظهر للزوار» قبل توليد صفحات منشورة.',
					'confirmTitle'       => 'تأكيد التوليد',
					'confirmProceed'     => 'هل تريد إنشاء هذه الصفحات الآن؟',
					'nothingToCreate'    => 'المعاينة تقول: لا صفحات جديدة للإنشاء (0).',
					'progress'           => 'جاري التوليد…',
					'done'               => 'انتهى التوليد.',
					'undoConfirm'        => 'اكتب TRASH_GENERATED للتأكيد.',
					'undoAsk'            => 'هل تريد نقل دفعة من الصفحات المُولَّدة إلى سلة المهملات الآن؟',
					'langArabic'         => 'العربية',
					'langEnglish'        => 'الإنجليزية',
					'langBoth'           => 'الاثنان (عربي + إنجليزي)',
					'statusDraft'        => 'مسودة',
					'statusPublish'      => 'منشورة',
					'typeCountry'        => 'صفحة الدولة',
					'typeCity'           => 'صفحة المدينة',
					'typeService'        => 'خدمة داخل مدينة',
					'none'               => '(لا شيء)',
					'language'           => 'اللغة',
					'status'             => 'الحالة',
					'pageTypes'          => 'أنواع الصفحات',
					'pagesToCreate'      => 'عدد الصفحات المراد إنشاؤها',
					'runningPreview'     => 'جاري تشغيل معاينة للقراءة فقط…',
					'previewFailed'      => 'فشلت المعاينة.',
					'ajaxError'          => 'خطأ في الاتصال (AJAX).',
					'writes'             => 'عمليات كتابة',
					'pagesBeforeAfter'   => 'عدد الصفحات قبل/بعد',
					'delta'              => 'الفرق',
					'wouldCreate'        => 'سيتم إنشاؤها',
					'skip'               => 'تخطّي (موجودة مسبقاً)',
					'blocked'            => 'محظورة',
					'conflicts'          => 'تعارضات',
					'missingParents'     => 'صفحات أب ناقصة',
					'reportTitle'        => 'تقرير التوليد',
					'created'            => 'تم إنشاؤها',
					'skipped'            => 'تم تخطّيها',
					'failed'             => 'فشلت',
					'colType'            => 'النوع',
					'colLang'            => 'اللغة',
					'colTitle'           => 'العنوان',
					'colUrl'             => 'الرابط',
					'colIdentity'        => 'المعرّف',
					'colReason'          => 'السبب',
					'colEdit'            => 'تعديل',
					'colView'            => 'عرض',
					'undoFailed'         => 'فشل التراجع.',
					'batchFailed'        => 'فشلت الدفعة',
					'batchFailedRetry'   => 'فشلت الدفعة بعد إعادة المحاولة',
					'networkRetry'       => 'خطأ شبكة بعد إعادة المحاولة',
				),
			)
		);
	}

	private static function require_cap(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'غير مسموح.' );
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

	/**
	 * @param list<int> $saved_cities
	 */
	private static function render_place_tree( int $parent_id, int $country_id, array $saved_cities, int $depth ): void {
		foreach ( MaxArt_Locations_Taxonomy::get_children( $parent_id ) as $place ) {
			$kind  = MaxArt_Locations_Taxonomy::kind( $place );
			$label = MaxArt_Locations_Taxonomy::kind_label( $kind );
			$kids  = MaxArt_Locations_Taxonomy::get_children( (int) $place->term_id );
			printf(
				'<div class="maxart-place" data-title="%s" style="margin-right:%dpx">',
				esc_attr( strtolower( $place->name . ' ' . $place->slug . ' ' . $label ) ),
				(int) ( $depth * 14 )
			);
			printf(
				'<label class="maxart-city"><input type="checkbox" class="maxart-city-cb" data-country="%d" name="cities[]" value="%d"%s /> %s <span class="maxart-chip">%s</span> <code>%s</code></label>',
				$country_id,
				(int) $place->term_id,
				checked( in_array( (int) $place->term_id, $saved_cities, true ), true, false ),
				esc_html( $place->name ),
				esc_html( $label ),
				esc_html( $place->slug )
			);
			if ( $kids ) {
				echo '<details class="maxart-place-children"><summary>عرض المواقع التابعة</summary>';
				self::render_place_tree( (int) $place->term_id, $country_id, $saved_cities, $depth + 1 );
				echo '</details>';
			}
			echo '</div>';
		}
	}

	private static function section_help( string $title, string $text ): void {
		echo '<div class="maxart-section-help">';
		printf( '<h2>%s</h2>', esc_html( $title ) );
		printf( '<p class="description">%s</p>', esc_html( $text ) );
		echo '</div>';
	}

	public static function render_services(): void {
		self::require_cap();
		$services = get_posts( array( 'post_type' => 'services', 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
		$company = 0;
		$person  = 0;
		foreach ( $services as $service ) {
			'person' === MaxArt_Locations_Services_Meta::kind( (int) $service->ID ) ? $person++ : $company++;
		}
		echo '<div class="wrap maxart-wrap" dir="rtl"><h1>الخدمات</h1>';
		self::notice_from_query();
		self::section_help(
			'ما هذا القسم؟',
			'يعرض خدمات قالب كيان الحالية. عنوان الصفحة يستخدم اسم الخدمة بدون كلمة شركة. الاستقدام يظهر كمكتب، وأعمال الحدادة والنجارة كورشة، والتصنيع كمصنع. التصنيف يحدد قالب المحتوى فقط. الاسم الإنجليزي مطلوب قبل توليد الصفحات الإنجليزية.'
		);
		printf( '<p class="maxart-summary"><span class="maxart-chip maxart-chip-company">شركات: %d</span> <span class="maxart-chip maxart-chip-person">أشخاص / حرفيون: %d</span></p>', (int) $company, (int) $person );
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" autocomplete="off">';
		wp_nonce_field( 'maxart_save_service_kinds' );
		echo '<input type="hidden" name="action" value="maxart_save_service_kinds" />';
		echo '<p class="maxart-bulk"><button type="button" class="button" data-maxart-kind-all="company">تعيين الكل: خدمة عامة</button> <button type="button" class="button" data-maxart-kind-all="person">تعيين الكل: شخص / حرفي</button> <button type="button" class="button" data-maxart-kind-all="auto">تعيين الكل: تلقائي</button></p>';
		echo '<div class="maxart-table-scroll"><table class="widefat striped maxart-cards"><thead><tr><th>العنوان العربي</th><th>التصنيف</th><th>الاسم الظاهر في الصفحة (AR)</th><th>الاسم الإنجليزي</th><th>جاهزة للإنجليزية؟</th><th>الحالة</th><th></th></tr></thead><tbody>';
		foreach ( $services as $service ) {
			$id      = (int) $service->ID;
			$en      = MaxArt_Locations_Services_Meta::english_name( $id );
			$setting = MaxArt_Locations_Services_Meta::kind_setting( $id );
			$select  = '<select name="kinds[' . $id . ']" class="maxart-kind-select">';
			foreach ( MaxArt_Locations_Services_Meta::kind_options() as $value => $label ) {
				$select .= sprintf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( $setting, $value, false ), esc_html( $label ) );
			}
			$select .= '</select>';
			printf(
				'<tr><td data-label="العنوان"><strong>%s</strong><br /><code>%s</code></td><td data-label="التصنيف">%s</td><td data-label="الاسم الظاهر">%s</td><td data-label="الإنجليزي">%s</td><td data-label="إنجليزي جاهزة؟">%s</td><td data-label="الحالة">%s</td><td><a class="button" href="%s">تعديل</a></td></tr>',
				esc_html( $service->post_title ),
				esc_html( $service->post_name ),
				$select, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				esc_html( MaxArt_Locations_Services_Meta::display_name( $service, 'ar' ) ),
				esc_html( $en !== '' ? MaxArt_Locations_Services_Meta::display_name( $service, 'en' ) : '—' ),
				$en !== '' ? '<span class="maxart-ok">نعم</span>' : '<span class="maxart-bad">لا</span>', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				esc_html( self::status_label_ar( $service->post_status ) ),
				esc_url( get_edit_post_link( $service->ID, 'raw' ) )
			);
		}
		echo '</tbody></table></div>';
		submit_button( 'حفظ تصنيف الخدمات' );
		echo '</form></div>';
	}

	public static function handle_save_service_kinds(): void {
		self::require_cap();
		check_admin_referer( 'maxart_save_service_kinds' );
		$kinds = isset( $_POST['kinds'] ) && is_array( $_POST['kinds'] ) ? wp_unslash( $_POST['kinds'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$saved = 0;
		foreach ( $kinds as $service_id => $kind ) {
			$service_id = absint( $service_id );
			$kind       = sanitize_key( (string) $kind );
			if ( ! $service_id || 'services' !== get_post_type( $service_id ) || ! in_array( $kind, array( 'auto', 'company', 'person' ), true ) ) {
				continue;
			}
			update_post_meta( $service_id, MaxArt_Locations_Services_Meta::META_KIND, $kind );
			++$saved;
		}
		self::redirect_msg( 'maxart-locations', sprintf( 'تم حفظ تصنيف %d خدمة.', $saved ) );
	}

	public static function render_countries(): void {
		self::require_cap();
		self::notice_from_query();
		$edit_id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$edit = $edit_id ? get_term( $edit_id, MaxArt_Locations_Taxonomy::TAXONOMY ) : null;
		$countries = MaxArt_Locations_Taxonomy::get_countries();
		echo '<div class="wrap maxart-wrap" dir="rtl"><h1>الدول</h1>';
		self::section_help(
			'ما هذا القسم؟',
			'إدارة الدول المستخدمة في صفحات المواقع. تُحفظ داخل تصنيف داخلي خاص بالإضافة ولا تمسّ تصنيف cities في القالب. الاسم العربي والإنجليزي إلزاميان. الرابط المختصر (slug) يظهر في عنوان الصفحة.'
		);
		echo '<h2>' . ( $edit instanceof WP_Term ? 'تعديل دولة' : 'إضافة دولة' ) . '</h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="maxart-form" autocomplete="off">';
		wp_nonce_field( 'maxart_save_country' );
		echo '<input type="hidden" name="action" value="maxart_save_country" />';
		printf( '<input type="hidden" name="term_id" value="%d" />', $edit instanceof WP_Term ? (int) $edit->term_id : 0 );
		self::field_text( 'name_ar', 'الاسم بالعربية', $edit instanceof WP_Term ? $edit->name : '', 'يظهر في عناوين الصفحات العربية.' );
		self::field_text( 'name_en', 'الاسم بالإنجليزية', $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_name_en' ) : '', 'يظهر في الصفحات الإنجليزية.' );
		self::field_text( 'slug', 'الرابط المختصر (slug)', $edit instanceof WP_Term ? $edit->slug : '', 'حروف لاتينية صغيرة وأرقام وشرطات فقط، مثال: uae' );
		self::field_text( 'iso', 'رمز الدولة (ISO)', $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_iso' ) : '', 'اختياري، مثل AE أو SA.' );
		self::field_textarea( 'intro_ar', 'مقدمة الصفحة (عربي)', $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_intro_ar' ) : '', 'فقرة افتتاحية لصفحة الدولة بالعربية.' );
		self::field_textarea( 'intro_en', 'مقدمة الصفحة (إنجليزي)', $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_intro_en' ) : '', 'فقرة افتتاحية لصفحة الدولة بالإنجليزية.' );
		self::field_status( $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_status', 'active' ) : 'active' );
		submit_button( $edit instanceof WP_Term ? 'حفظ الدولة' : 'إضافة الدولة' );
		echo '</form><h2>كل الدول</h2><div class="maxart-table-scroll"><table class="widefat striped"><thead><tr><th>المعرّف</th><th>عربي</th><th>إنجليزي</th><th>Slug</th><th>ISO</th><th>المدن</th><th>الحالة</th><th></th></tr></thead><tbody>';
		foreach ( $countries as $term ) {
			$edit_url = add_query_arg( array( 'page' => 'maxart-locations-countries', 'edit' => (int) $term->term_id ), admin_url( 'admin.php' ) );
			$del_url = wp_nonce_url( add_query_arg( array( 'action' => 'maxart_delete_country', 'term_id' => (int) $term->term_id ), admin_url( 'admin-post.php' ) ), 'maxart_delete_country_' . (int) $term->term_id );
			printf(
				'<tr><td data-label="المعرّف">%d</td><td data-label="عربي">%s</td><td data-label="إنجليزي">%s</td><td data-label="Slug"><code>%s</code></td><td data-label="ISO">%s</td><td data-label="المدن">%d</td><td data-label="الحالة">%s</td><td><a href="%s">تعديل</a> | <a class="maxart-danger" href="%s" onclick="return confirm(%s)">حذف</a></td></tr>',
				(int) $term->term_id,
				esc_html( $term->name ),
				esc_html( MaxArt_Locations_Taxonomy::meta_get( (int) $term->term_id, 'maxart_name_en' ) ),
				esc_html( $term->slug ),
				esc_html( MaxArt_Locations_Taxonomy::meta_get( (int) $term->term_id, 'maxart_iso' ) ),
				count( MaxArt_Locations_Taxonomy::get_descendants( (int) $term->term_id ) ),
				esc_html( self::active_label_ar( MaxArt_Locations_Taxonomy::meta_get( (int) $term->term_id, 'maxart_status', 'active' ) ) ),
				esc_url( $edit_url ),
				esc_url( $del_url ),
				esc_attr( wp_json_encode( 'هل تريد حذف هذه الدولة؟' ) )
			);
		}
		echo '</tbody></table></div></div>';
	}

	public static function render_cities(): void {
		self::require_cap();
		self::notice_from_query();
		$countries = MaxArt_Locations_Taxonomy::get_countries();
		$edit_id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$edit = $edit_id ? get_term( $edit_id, MaxArt_Locations_Taxonomy::TAXONOMY ) : null;
		$filter_country = isset( $_GET['country_id'] ) ? absint( $_GET['country_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="wrap maxart-wrap" dir="rtl"><h1>المدن</h1>';
		self::section_help(
			'ما هذا القسم؟',
			'إدارة المدن تحت كل دولة. كل مدينة يجب أن ترتبط بدولة أب. الاسم العربي والإنجليزي إلزاميان. لا يمكن حذف مدينة إذا وُجدت صفحات مولَّدة تعتمد عليها.'
		);
		echo '<form method="get" class="maxart-inline"><input type="hidden" name="page" value="maxart-locations-cities" /><select name="country_id"><option value="0">كل الدول</option>';
		foreach ( $countries as $c ) {
			printf( '<option value="%d"%s>%s</option>', (int) $c->term_id, selected( $filter_country, (int) $c->term_id, false ), esc_html( $c->name ) );
		}
		echo '</select> ';
		submit_button( 'تصفية', 'secondary', '', false );
		echo '</form>';
		echo '<h2>' . ( $edit instanceof WP_Term ? 'تعديل مدينة' : 'إضافة مدينة' ) . '</h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="maxart-form" autocomplete="off">';
		wp_nonce_field( 'maxart_save_city' );
		echo '<input type="hidden" name="action" value="maxart_save_city" />';
		printf( '<input type="hidden" name="term_id" value="%d" />', $edit instanceof WP_Term ? (int) $edit->term_id : 0 );
		$parent = $edit instanceof WP_Term ? (int) $edit->parent : $filter_country;
		echo '<p><label><strong>الموقع الأب</strong></label><br /><select name="country_id" required><option value="">— اختر موقعاً أباً —</option>';
		foreach ( $countries as $c ) {
			printf( '<option value="%d"%s>%s (دولة)</option>', (int) $c->term_id, selected( $parent, (int) $c->term_id, false ), esc_html( $c->name ) );
			foreach ( MaxArt_Locations_Taxonomy::get_descendants( (int) $c->term_id ) as $place ) {
				printf( '<option value="%d"%s>%s — %s</option>', (int) $place->term_id, selected( $parent, (int) $place->term_id, false ), esc_html( $c->name ), esc_html( $place->name ) );
			}
		}
		echo '</select><span class="description">يمكن وضع المنطقة تحت الدولة، والمدينة تحت المنطقة، والحي تحت المدينة.</span></p>';
		self::field_text( 'name_ar', 'الاسم بالعربية', $edit instanceof WP_Term ? $edit->name : '', 'مثال: دبي' );
		self::field_text( 'name_en', 'الاسم بالإنجليزية', $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_name_en' ) : '', 'مثال: Dubai' );
		self::field_text( 'slug', 'الرابط المختصر (slug)', $edit instanceof WP_Term ? $edit->slug : '', 'مثال: dubai' );
		self::field_textarea( 'intro_ar', 'مقدمة الصفحة (عربي)', $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_intro_ar' ) : '', 'فقرة افتتاحية لصفحة المدينة بالعربية.' );
		self::field_textarea( 'intro_en', 'مقدمة الصفحة (إنجليزي)', $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_intro_en' ) : '', 'فقرة افتتاحية لصفحة المدينة بالإنجليزية.' );
		self::field_status( $edit instanceof WP_Term ? MaxArt_Locations_Taxonomy::meta_get( (int) $edit->term_id, 'maxart_status', 'active' ) : 'active' );
		submit_button( $edit instanceof WP_Term ? 'حفظ المدينة' : 'إضافة المدينة' );
		echo '</form><h2>قائمة المدن</h2><div class="maxart-table-scroll"><table class="widefat striped"><thead><tr><th>المعرّف</th><th>عربي</th><th>إنجليزي</th><th>Slug</th><th>الدولة</th><th>الحالة</th><th></th></tr></thead><tbody>';
		foreach ( $countries as $c ) {
			if ( $filter_country && (int) $c->term_id !== $filter_country ) {
				continue;
			}
			foreach ( MaxArt_Locations_Taxonomy::get_descendants( (int) $c->term_id ) as $city ) {
				$edit_url = add_query_arg( array( 'page' => 'maxart-locations-cities', 'edit' => (int) $city->term_id, 'country_id' => (int) $c->term_id ), admin_url( 'admin.php' ) );
				$del_url = wp_nonce_url( add_query_arg( array( 'action' => 'maxart_delete_city', 'term_id' => (int) $city->term_id ), admin_url( 'admin-post.php' ) ), 'maxart_delete_city_' . (int) $city->term_id );
				printf(
					'<tr><td data-label="المعرّف">%d</td><td data-label="عربي">%s</td><td data-label="إنجليزي">%s</td><td data-label="Slug"><code>%s</code></td><td data-label="الدولة">%s</td><td data-label="الحالة">%s</td><td><a href="%s">تعديل</a> | <a class="maxart-danger" href="%s" onclick="return confirm(%s)">حذف</a></td></tr>',
					(int) $city->term_id,
					esc_html( $city->name ),
					esc_html( MaxArt_Locations_Taxonomy::meta_get( (int) $city->term_id, 'maxart_name_en' ) ),
					esc_html( $city->slug ),
					esc_html( $c->name ),
					esc_html( self::active_label_ar( MaxArt_Locations_Taxonomy::meta_get( (int) $city->term_id, 'maxart_status', 'active' ) ) ),
					esc_url( $edit_url ),
					esc_url( $del_url ),
					esc_attr( wp_json_encode( 'هل تريد حذف هذه المدينة؟' ) )
				);
			}
		}
		echo '</tbody></table></div></div>';
	}

	public static function render_generator(): void {
		self::require_cap();
		$countries = MaxArt_Locations_Taxonomy::get_countries();
		$services = get_posts( array( 'post_type' => 'services', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
		echo '<div class="wrap maxart-wrap" dir="rtl"><h1>مولّد الصفحات</h1>';
		echo '<div class="notice notice-info"><p><strong>مهم للسلامة:</strong> زر التوليد يعمل دائماً، والمعاينة اختيارية. الحالة الافتراضية مسودة. النشر يتطلب تأكيداً منفصلاً. الصفحات الموجودة مسبقاً تُتخطّى ولا تُعدَّل أبداً.</p></div>';

		$missing_en = 0;
		foreach ( $services as $service ) {
			if ( '' === MaxArt_Locations_Services_Meta::english_name( (int) $service->ID ) ) {
				++$missing_en;
			}
		}
		printf(
			'<div class="notice notice-warning"><p>حالة الموقع الآن: <strong>%d</strong> صفحة مولَّدة. الخدمات بلا اسم إنجليزي: <strong>%d</strong> من %d. التوليد بالعربية لا يحتاج الاسم الإنجليزي. زر التوليد مفعّل دائماً، حتى بدون معاينة.</p></div>',
			(int) MaxArt_Locations_Generator::count_generated(),
			(int) $missing_en,
			count( $services )
		);
		$step = isset( $_GET['maxart_step'] ) ? sanitize_key( wp_unslash( (string) $_GET['maxart_step'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'need_ack' === $step ) {
			echo '<div class="notice notice-error"><p>لنشر الصفحات يجب تفعيل خانة «أفهم أن هذه الصفحات ستظهر للزوار».</p></div>';
		} elseif ( 'error' === $step ) {
			$err = get_transient( MaxArt_Locations_Generator::error_transient_key() );
			delete_transient( MaxArt_Locations_Generator::error_transient_key() );
			echo '<div class="notice notice-error"><p>' . esc_html( is_string( $err ) && '' !== $err ? $err : 'تعذّر إكمال الطلب.' ) . '</p></div>';
		} elseif ( 'bad' === $step ) {
			echo '<div class="notice notice-error"><p>طلب غير معروف. استخدم زر المعاينة أو زر التوليد.</p></div>';
		}
		$attempt = MaxArt_Locations_Generator::last_attempt();
		if ( is_array( $attempt ) && 'generated' !== ( $attempt['result'] ?? '' ) ) {
			$when = ! empty( $attempt['time'] ) ? wp_date( 'H:i:s', (int) $attempt['time'] ) : '';
			$msg  = (string) ( $attempt['message'] ?? '' );
			if ( 'received' === ( $attempt['result'] ?? '' ) && '' === $msg ) {
				$msg = 'وصل طلب إلى الخادم ولم يكتمل.';
			}
			if ( '' !== $msg ) {
				echo '<div class="notice notice-warning"><p>آخر طلب توليد وصل للخادم' . ( $when ? ' الساعة ' . esc_html( $when ) : '' ) . ': ' . esc_html( $msg ) . '</p></div>';
			}
		}
		self::render_saved_generator_output();

		$job = get_transient( MaxArt_Locations_Generator::job_transient_key() );
		if ( is_array( $job ) ) {
			$done  = (int) ( $job['offset'] ?? 0 );
			$total = (int) ( $job['total'] ?? 0 );
			$left  = max( 0, $total - $done );
			echo '<div class="notice notice-info" id="maxart-job-resume" data-resume="1"><p>التوليد يعمل في الخلفية. يمكنك إغلاق الصفحة والرجوع لاحقاً. تم: <strong>' . (int) $done . '</strong> من <strong>' . (int) $total . '</strong>. المتبقي تقريباً: <strong>' . (int) $left . '</strong>.</p></div>';
			echo '<form id="maxart-continue-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'maxart_generator_form' );
			echo '<input type="hidden" name="action" value="maxart_generator_submit" />';
			echo '<input type="hidden" name="maxart_do" value="continue" />';
			echo '<p><button type="submit" class="button button-primary">متابعة التوليد</button></p></form>';
			if ( 'continue' === $step ) {
				echo '</div>';
				return;
			}
		}

		$saved = get_transient( MaxArt_Locations_Generator::selection_transient_key() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$preview = get_transient( MaxArt_Locations_Generator::preview_transient_key() );
		$has_preview = is_array( $preview ) && ! empty( $preview['fingerprint'] ) && is_array( $preview['plan'] ?? null );
		$server_preview = $has_preview ? '1' : '0';
		$create_count = 0;
		if ( $has_preview ) {
			$create_count = count( $preview['plan']['create'] ?? array() );
			$saved_parents = ! is_array( $saved ) || ! array_key_exists( 'parents', $saved ) || '1' === (string) $saved['parents'];
			if ( $saved_parents ) {
				$create_count += count( $preview['plan']['missing_parents'] ?? array() );
			}
		}
		$empty_reason = $has_preview ? (string) ( $preview['plan']['empty_reason'] ?? '' ) : '';

		$preview_fingerprint = $has_preview ? (string) $preview['fingerprint'] : '';
		$preview_identities  = array();
		if ( $has_preview ) {
			foreach ( (array) ( $preview['plan']['create'] ?? array() ) as $row ) {
				if ( is_array( $row ) && ! empty( $row['identity'] ) ) {
					$preview_identities[] = (string) $row['identity'];
				}
			}
			if ( $saved_parents ) {
				foreach ( (array) ( $preview['plan']['missing_parents'] ?? array() ) as $row ) {
					if ( is_array( $row ) && ! empty( $row['identity'] ) ) {
						$preview_identities[] = (string) $row['identity'];
					}
				}
			}
		}

		echo '<form id="maxart-generator-form" class="maxart-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" autocomplete="off" data-server-preview="' . esc_attr( $server_preview ) . '" data-create-count="' . esc_attr( (string) $create_count ) . '" data-empty-reason="' . esc_attr( $empty_reason ) . '">';
		wp_nonce_field( 'maxart_generator_form' );
		echo '<input type="hidden" name="action" value="maxart_generator_submit" />';
		echo '<input type="hidden" name="maxart_do" id="maxart-do" value="" />';
		echo '<input type="hidden" name="maxart_preview_fingerprint" id="maxart-preview-fingerprint" value="' . esc_attr( $preview_fingerprint ) . '" />';
		echo '<input type="hidden" name="maxart_countries" id="maxart-compact-countries" value="" />';
		echo '<input type="hidden" name="maxart_cities" id="maxart-compact-cities" value="" />';
		echo '<input type="hidden" name="maxart_services" id="maxart-compact-services" value="" />';
		echo '<script type="application/json" id="maxart-preview-plan">' . wp_json_encode( array( 'fingerprint' => $preview_fingerprint, 'identities' => array_values( array_unique( $preview_identities ) ) ) ) . '</script>';
		self::section_help(
			'١) الدول والمناطق والمدن والأحياء',
			'لكل موقع صفحة مستقلة: الدولة، المنطقة، المحافظة، المدينة، الحي. تحديد الحي يكفي، ودولته تُضاف تلقائياً. ابحث باسم الحي أو المنطقة. «تحديد كل المواقع» يجهّز كل الأماكن داخل الدولة.'
		);
		echo '<p><input type="search" id="maxart-place-search" placeholder="بحث في المناطق والمدن والأحياء…" autocomplete="off" /></p>';
		echo '<div class="maxart-tree">';
		$saved_cities = array_map( 'intval', (array) ( $saved['cities'] ?? array() ) );
		foreach ( $countries as $country ) {
			$cid = (int) $country->term_id;
			printf( '<fieldset class="maxart-country"><legend><label><input type="checkbox" class="maxart-country-toggle" data-country="%d" name="countries[]" value="%d"%s /> %s <code>%s</code></label></legend>', $cid, $cid, checked( in_array( $cid, array_map( 'intval', (array) ( $saved['countries'] ?? array() ) ), true ), true, false ), esc_html( $country->name ), esc_html( $country->slug ) );
			echo '<input type="hidden" class="maxart-all-places" name="all_places[]" value="' . esc_attr( (string) $cid ) . '" disabled />';
			echo '<p><button type="button" class="button maxart-select-cities" data-country="' . esc_attr( (string) $cid ) . '">تحديد كل المواقع</button> ';
			echo '<button type="button" class="button maxart-clear-cities" data-country="' . esc_attr( (string) $cid ) . '">مسح</button></p>';
			self::render_place_tree( $cid, $cid, $saved_cities, 0 );
			echo '</fieldset>';
		}
		echo '</div>';

		self::section_help(
			'٢) الخدمات',
			'اختر الخدمات المراد إنشاء صفحات «خدمة في مدينة» لها. الشارة الحمراء تعني أن الاسم الإنجليزي ناقص — لن تُولَّد نسخة إنجليزية لهذه الخدمة.'
		);
		echo '<input type="hidden" id="maxart-all-services" name="all_services" value="1" disabled />';
		echo '<p><input type="search" id="maxart-service-search" placeholder="بحث في الخدمات…" autocomplete="off" /> <button type="button" class="button" id="maxart-select-services">تحديد الكل</button> <button type="button" class="button maxart-select-kind" data-kind="company">تحديد الشركات</button> <button type="button" class="button maxart-select-kind" data-kind="person">تحديد الحرفيين</button> <button type="button" class="button" id="maxart-clear-services">مسح</button></p><div class="maxart-services">';
		foreach ( $services as $service ) {
			$en = MaxArt_Locations_Services_Meta::english_name( (int) $service->ID );
			$badge = '' === $en ? ' <span class="maxart-bad">الإنجليزية محظورة</span>' : ' <span class="maxart-ok">جاهزة للإنجليزية</span>';
			$kind  = MaxArt_Locations_Services_Meta::kind( (int) $service->ID );
			$badge .= 'person' === $kind ? ' <span class="maxart-chip maxart-chip-person">حرفي</span>' : ' <span class="maxart-chip maxart-chip-company">شركة</span>';
			printf( '<label class="maxart-service" data-kind="%s" data-title="%s"><input type="checkbox" name="services[]" value="%d"%s /> %s <code>%s</code>%s</label> ', esc_attr( $kind ), esc_attr( strtolower( $service->post_title . ' ' . $service->post_name ) ), (int) $service->ID, checked( in_array( (int) $service->ID, array_map( 'intval', (array) ( $saved['services'] ?? array() ) ), true ), true, false ), esc_html( MaxArt_Locations_Services_Meta::display_name( $service, 'ar' ) ), esc_html( $service->post_name ), $badge );
		}
		echo '</div>';

		self::section_help(
			'٣) اللغة',
			'العربية فقط، الإنجليزية فقط، أو الاثنان معاً. الإنجليزية تُحظر تلقائياً لأي خدمة بلا اسم إنجليزي.'
		);
		$saved_lang = isset( $saved['lang'] ) ? (string) $saved['lang'] : 'ar';
		echo '<label><input type="radio" name="lang" value="ar"' . checked( $saved_lang, 'ar', false ) . ' /> العربية</label> <label><input type="radio" name="lang" value="en"' . checked( $saved_lang, 'en', false ) . ' /> الإنجليزية</label> <label><input type="radio" name="lang" value="both"' . checked( $saved_lang, 'both', false ) . ' /> الاثنان</label>';

		self::section_help(
			'٤) أنواع الصفحات',
			'صفحة الدولة، وصفحة الموقع لأي منطقة أو محافظة أو مدينة أو حي، وصفحة الخدمة داخل الدولة أو داخل الموقع المحدد.'
		);
		$saved_types = array_key_exists( 'types', $saved ) ? array_map( 'strval', (array) $saved['types'] ) : array( 'country', 'city', 'service' );
		echo '<label><input type="checkbox" name="types[]" value="country"' . checked( in_array( 'country', $saved_types, true ), true, false ) . ' /> صفحة الدولة</label> <label><input type="checkbox" name="types[]" value="city"' . checked( in_array( 'city', $saved_types, true ), true, false ) . ' /> صفحة الموقع</label> <label><input type="checkbox" name="types[]" value="service"' . checked( in_array( 'service', $saved_types, true ), true, false ) . ' /> صفحة خدمة</label>';

		self::section_help(
			'٥) حالة الصفحات',
			'المسودة آمنة للتجربة. المنشور يظهر للزوار ومحركات البحث — يتطلب خانة التأكيد أدناه.'
		);
		$saved_status  = isset( $saved['status'] ) ? (string) $saved['status'] : 'draft';
		$saved_parents = ! array_key_exists( 'parents', $saved ) || '1' === (string) $saved['parents'];
		echo '<label><input type="radio" name="status" value="draft"' . checked( $saved_status, 'draft', false ) . ' /> مسودة (افتراضي)</label> <label><input type="radio" name="status" value="publish"' . checked( $saved_status, 'publish', false ) . ' /> منشورة</label>';
		echo '<p id="maxart-publish-ack-wrap" class="maxart-publish-ack"><label><input type="checkbox" name="publish_ack" id="maxart-publish-ack" value="1" autocomplete="off" /> أفهم أن هذه الصفحات ستظهر للزوار مباشرة</label></p>';
		echo '<p><label><input type="checkbox" name="create_missing_parents" id="maxart-create-parents" value="1"' . checked( $saved_parents, true, false ) . ' /> إنشاء صفحات الأب الناقصة عند التأكيد (مثل صفحة الدولة إن وُجدت خدمة بدونها)</label></p>';
		echo '<p class="submit"><button type="submit" class="button button-primary" id="maxart-run-preview" name="maxart_do" value="preview">معاينة (قراءة فقط)</button> <button type="submit" class="button button-secondary" id="maxart-run-generate" name="maxart_do" value="generate">توليد</button> <button type="button" class="button" id="maxart-generate-all">توليد كل الصفحات</button></p>';
		echo '<p id="maxart-generate-status" class="description" role="status"></p>';
		echo '<p id="maxart-generate-hint" class="description">زر التوليد مفعّل دائماً. اختر المدن والخدمات ثم اضغط توليد، أو اضغط «توليد كل الصفحات». التوليد يستمر في الخلفية حتى لو أغلقت الصفحة، والصفحات تُنشأ كمسودة.</p><p id="maxart-js-status" class="description maxart-bad">⚠ لم يُحمَّل سكربت المولّد. المعاينة والتوليد ما زالا يعملان عبر أزرار النموذج. حدّث الصفحة إن أردت شريط التقدّم.</p></form>';
		echo '<form id="maxart-generate-form" class="maxart-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'maxart_generator_form' );
		echo '<input type="hidden" name="action" value="maxart_generator_submit" />';
		echo '<input type="hidden" name="maxart_do" value="generate" />';
		echo '<input type="hidden" name="maxart_preview_fingerprint" id="maxart-generate-fingerprint" value="' . esc_attr( $preview_fingerprint ) . '" />';
		echo '<input type="hidden" name="status" id="maxart-generate-status-field" value="draft" />';
		echo '<input type="hidden" name="publish_ack" id="maxart-generate-ack-field" value="" />';
		echo '<input type="hidden" name="create_missing_parents" id="maxart-generate-parents-field" value="1" />';
		echo '<div id="maxart-generate-confirm" class="maxart-generate-confirm" hidden><p id="maxart-generate-confirm-text"></p><p><button type="button" class="button button-primary" id="maxart-confirm-generate">تأكيد التوليد</button> <button type="button" class="button" id="maxart-cancel-generate">إلغاء</button></p></div>';
		echo '</form>';
		echo '<div id="maxart-progress" class="maxart-progress" hidden><div class="maxart-progress-bar"><span></span></div><p class="maxart-progress-text"></p></div>';
		echo '<div id="maxart-preview-out" class="maxart-preview" aria-live="polite"></div></div>';
	}

	private static function render_saved_generator_output(): void {
		$step = isset( $_GET['maxart_step'] ) ? sanitize_key( wp_unslash( (string) $_GET['maxart_step'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$stored_preview = get_transient( MaxArt_Locations_Generator::preview_transient_key() );
		if ( 'generated' !== $step && is_array( $stored_preview ) && isset( $stored_preview['plan'] ) && is_array( $stored_preview['plan'] ) ) {
			$stored = $stored_preview;
			$plan = $stored['plan'];
			echo '<div class="maxart-preview"><p><strong>المعاينة للقراءة فقط — لا تُنشئ أي صفحات.</strong></p>';
			$selection = is_array( $plan['selection'] ?? null ) ? $plan['selection'] : array();
			printf(
				'<p>الاختيار الذي وصل: دول %d · مدن %d · خدمات %d · اللغة %s</p>',
				(int) ( $selection['countries'] ?? 0 ),
				(int) ( $selection['cities'] ?? 0 ),
				(int) ( $selection['services'] ?? 0 ),
				esc_html( (string) ( $selection['lang'] ?? 'ar' ) )
			);
			if ( ! empty( $plan['empty_reason'] ) ) {
				echo '<div class="notice notice-error"><p>' . esc_html( (string) $plan['empty_reason'] ) . '</p></div>';
			}
			$totals = is_array( $plan['totals'] ?? null ) ? $plan['totals'] : array();
			printf( '<p>صفحات الموقع الحالية: %d · سيتم إنشاؤها: %d · تخطّي: %d · محظورة: %d · تعارضات: %d</p>', (int) ( $stored['pages'] ?? 0 ), (int) ( $totals['create'] ?? count( $plan['create'] ) ), (int) ( $totals['skip'] ?? count( $plan['skip'] ) ), (int) ( $totals['blocked'] ?? count( $plan['blocked'] ) ), (int) ( $totals['conflicts'] ?? count( $plan['conflicts'] ) ) );
			if ( ! empty( $plan['truncated'] ) ) {
				echo '<p>القائمة طويلة، لذلك تظهر أول 40 صفحة فقط. التوليد ينشئ كل الصفحات المحددة على دفعات.</p>';
			}
			self::render_plan_table( 'سيتم إنشاؤها', $plan['create'], array( 'type', 'lang', 'title', 'url' ) );
			self::render_plan_table( 'تخطّي', $plan['skip'], array( 'type', 'lang', 'url', 'reason' ) );
			self::render_plan_table( 'محظورة', $plan['blocked'], array( 'type', 'lang', 'url', 'reason' ) );
			self::render_plan_table( 'تعارضات', $plan['conflicts'], array( 'type', 'lang', 'url', 'reason' ) );
			self::render_plan_table( 'صفحات أب ناقصة', $plan['missing_parents'] ?? array(), array( 'type', 'lang', 'url', 'reason' ) );
			echo '<p>بعد مراجعة القائمة اضغط <strong>توليد</strong> ثم <strong>تأكيد التوليد</strong>. الصفحات تُنشأ كمسودة ما لم تختر منشورة.</p></div>';
		}
		$report = get_transient( MaxArt_Locations_Generator::report_transient_key() );
		if ( 'generated' === $step || ( is_array( $report ) && ! get_transient( MaxArt_Locations_Generator::job_transient_key() ) ) ) {
			$report = get_transient( MaxArt_Locations_Generator::report_transient_key() );
			if ( is_array( $report ) ) {
				echo '<div class="maxart-preview"><h2>تقرير التوليد</h2>';
				if ( ! empty( $report['empty'] ) ) {
					echo '<p>' . esc_html( ! empty( $report['reason'] ) ? (string) $report['reason'] : 'لا توجد صفحات جديدة للإنشاء. راجع التحديد أو أقسام التخطّي والمحظور والتعارض.' ) . '</p>';
				}
				$counts = is_array( $report['counts'] ?? null ) ? $report['counts'] : array();
				printf(
					'<p>تم إنشاؤها: %d · تم تخطّيها: %d · فشلت: %d</p>',
					(int) ( $counts['created'] ?? count( $report['created'] ?? array() ) ),
					(int) ( $counts['skipped'] ?? count( $report['skipped'] ?? array() ) ),
					(int) ( $counts['failed'] ?? count( $report['failed'] ?? array() ) )
				);
				self::render_plan_table( 'تم إنشاؤها', $report['created'] ?? array(), array( 'title', 'view', 'identity' ) );
				self::render_plan_table( 'تم تخطّيها', $report['skipped'] ?? array(), array( 'identity', 'reason' ) );
				self::render_plan_table( 'فشلت', $report['failed'] ?? array(), array( 'identity', 'reason' ) );
				echo '</div>';
				delete_transient( MaxArt_Locations_Generator::report_transient_key() );
			}
		}
	}

	/**
	 * @param list<array<string,mixed>> $rows
	 * @param list<string> $fields
	 */
	private static function render_plan_table( string $title, array $rows, array $fields ): void {
		printf( '<h3>%s (%d)</h3>', esc_html( $title ), count( $rows ) );
		if ( ! $rows ) {
			echo '<p>لا شيء.</p>';
			return;
		}
		$labels = array(
			'type'     => 'النوع',
			'lang'     => 'اللغة',
			'title'    => 'العنوان',
			'url'      => 'الرابط',
			'reason'   => 'السبب',
			'identity' => 'المعرّف',
			'view'     => 'عرض',
		);
		echo '<div class="maxart-table-scroll"><table class="widefat striped"><thead><tr>';
		foreach ( $fields as $field ) {
			printf( '<th>%s</th>', esc_html( $labels[ $field ] ?? $field ) );
		}
		echo '</tr></thead><tbody>';
		foreach ( $rows as $row ) {
			echo '<tr>';
			foreach ( $fields as $field ) {
				printf( '<td>%s</td>', esc_html( (string) ( $row[ $field ] ?? '' ) ) );
			}
			echo '</tr>';
		}
		echo '</tbody></table></div>';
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
			'lang'           => '',
			'post_status'    => $status ? array( $status ) : array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => 200,
			'meta_query'     => $meta_query,
			'orderby'        => 'modified',
			'order'          => 'DESC',
		);
		$q = new WP_Query( $args );
		echo '<div class="wrap maxart-wrap" dir="rtl"><h1>الصفحات المُنشأة</h1>';
		self::section_help(
			'ما هذا القسم؟',
			'جدول بكل الصفحات التي أنشأتها هذه الإضافة فقط (وسم _maxart_generated). يمكنك التصفية، النشر/المسودة، فهرسة/إخفاء من البحث، أو النقل لسلة المهملات — دون المساس بباقي صفحات الموقع.'
		);
		echo '<form method="get" class="maxart-inline"><input type="hidden" name="page" value="maxart-locations-generated" />';
		echo '<select name="type"><option value="">كل الأنواع</option><option value="country"' . selected( $type, 'country', false ) . '>دولة</option><option value="city"' . selected( $type, 'city', false ) . '>مدينة</option><option value="service"' . selected( $type, 'service', false ) . '>خدمة</option></select> ';
		echo '<select name="lang"><option value="">كل اللغات</option><option value="ar"' . selected( $lang, 'ar', false ) . '>عربي</option><option value="en"' . selected( $lang, 'en', false ) . '>إنجليزي</option></select> ';
		echo '<select name="status"><option value="">كل الحالات</option><option value="draft"' . selected( $status, 'draft', false ) . '>مسودة</option><option value="publish"' . selected( $status, 'publish', false ) . '>منشورة</option></select> ';
		submit_button( 'تصفية', 'secondary', '', false );
		echo '</form>';
		echo '<div class="maxart-table-scroll"><table class="widefat striped"><thead><tr><th>المعرّف</th><th>العنوان</th><th>النوع</th><th>اللغة</th><th>الدولة</th><th>المدينة</th><th>الخدمة</th><th>الحالة</th><th>الفهرسة</th><th>الرابط</th><th>إجراءات</th></tr></thead><tbody>';
		if ( ! $q->have_posts() ) {
			echo '<tr><td colspan="11">لا توجد صفحات مولَّدة بعد.</td></tr>';
		}
		while ( $q->have_posts() ) {
			$q->the_post();
			$id = get_the_ID();
			$noindex = '1' === (string) get_post_meta( $id, '_maxart_noindex', true );
			$action_base = wp_nonce_url( admin_url( 'admin-post.php?action=maxart_generated_action&page_id=' . $id ), 'maxart_generated_' . $id );
			$type_raw = (string) get_post_meta( $id, '_maxart_type', true );
			$lang_raw = (string) get_post_meta( $id, '_maxart_lang', true );
			printf(
				'<tr><td data-label="المعرّف">%d</td><td data-label="العنوان">%s</td><td data-label="النوع">%s</td><td data-label="اللغة">%s</td><td data-label="الدولة">%s</td><td data-label="المدينة">%s</td><td data-label="الخدمة">%s</td><td data-label="الحالة">%s</td><td data-label="الفهرسة">%s</td><td data-label="الرابط"><a href="%s" target="_blank" rel="noopener">عرض</a></td><td data-label="إجراءات"><a href="%s">تعديل</a> | <a href="%s">%s</a> | <a href="%s">%s</a> | <a class="maxart-danger" href="%s">سلة المهملات</a></td></tr>',
				(int) $id,
				esc_html( get_the_title() ),
				esc_html( self::type_label_ar( $type_raw ) ),
				esc_html( 'en' === $lang_raw ? 'إنجليزي' : 'عربي' ),
				esc_html( (string) get_post_meta( $id, '_maxart_country_id', true ) ),
				esc_html( (string) get_post_meta( $id, '_maxart_city_id', true ) ),
				esc_html( (string) get_post_meta( $id, '_maxart_service_id', true ) ),
				esc_html( self::status_label_ar( (string) get_post_status( $id ) ) ),
				$noindex ? 'مخفية عن البحث' : 'مفهرسة',
				esc_url( get_permalink( $id ) ),
				esc_url( get_edit_post_link( $id, 'raw' ) ),
				esc_url( $action_base . '&do=toggle_status' ),
				'publish' === get_post_status( $id ) ? 'تحويل لمسودة' : 'نشر',
				esc_url( $action_base . '&do=toggle_noindex' ),
				$noindex ? 'تفعيل الفهرسة' : 'إخفاء عن البحث',
				esc_url( $action_base . '&do=trash' )
			);
		}
		wp_reset_postdata();
		echo '</tbody></table></div></div>';
	}

	public static function render_settings(): void {
		self::require_cap();
		self::notice_from_query();
		$opt = MaxArt_Locations_Settings::all();
		echo '<div class="wrap maxart-wrap" dir="rtl"><h1>الإعدادات</h1>';
		self::section_help(
			'ما هذا القسم؟',
			'تحكّم بسلوك الإضافة دون إعادة رفع ملف ZIP: جسر /en/، حجم دفعات التوليد، قوالب المحتوى، وعناوين ووصف SEO. الرموز {service} و{city} و{country} تُستبدل تلقائياً عند التوليد.'
		);
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="maxart-form" autocomplete="off">';
		wp_nonce_field( 'maxart_save_settings' );
		echo '<input type="hidden" name="action" value="maxart_save_settings" />';

		self::section_help(
			'جسر المسار /en/',
			'افتراضياً معطّل. فعّله فقط إذا احتجت أن تعمل روابط الصفحات الإنجليزية المولَّدة تحت /en/ مع kayan-i18n. بعد التغيير أعد حفظ الروابط الدائمة من إعدادات ووردبريس.'
		);
		echo '<p><label><input type="checkbox" name="enable_en_rewrite_fix" value="1"' . checked( ! empty( $opt['enable_en_rewrite_fix'] ), true, false ) . ' /> تفعيل جسر /en/ للصفحات الإنجليزية المولَّدة فقط</label></p>';

		self::section_help(
			'مولّد الصفحات',
			'حجم الدفعة يحدد كم صفحة تُنشأ في كل طلب AJAX أثناء التوليد. رقم أصغر = أبطأ وأكثر استقراراً على الاستضافة الضعيفة.'
		);
		printf( '<p><label><strong>حجم دفعة AJAX</strong> <input type="number" min="1" max="25" name="batch_size" value="%d" /></label><span class="description">من 1 إلى 25 (الافتراضي 5).</span></p>', (int) $opt['batch_size'] );

		self::section_help(
			'تقسيم الخدمات: شركات وحرفيون',
			'عنوان الصفحة يستخدم اسم الخدمة كما هو، بدون كلمة شركة. الخدمات المصنّفة «شخص / حرفي» تستخدم قالب الحرفي. التصنيف التلقائي يقرأ كلمات الحرفيين من القائمة. يمكنك تغيير تصنيف أي خدمة من صفحة «الخدمات».'
		);
		self::field_text( 'company_prefix_ar', 'بادئة اختيارية لاسم الخدمة (عربي)', (string) $opt['company_prefix_ar'], 'اتركها فارغة. لا تُضاف كلمة شركة تلقائياً.' );
		self::field_text( 'company_suffix_en', 'لاحقة اختيارية لاسم الخدمة (إنجليزي)', (string) $opt['company_suffix_en'], 'اتركها فارغة حتى لا تُضاف Company.' );
		self::field_textarea( 'person_keywords_ar', 'كلمات الحرفيين للتصنيف التلقائي (كلمة في كل سطر)', (string) $opt['person_keywords_ar'], 'إذا احتوى عنوان الخدمة على إحدى هذه الكلمات تُعدّ حرفياً (بدون كلمة شركة).' );

		self::section_help(
			'قوالب محتوى الصفحات',
			'النص الأساسي الذي يُدرج في الصفحات الجديدة. أبقِ [post_call] أو [post-call] لزر التواصل. في صفحات الدولة/المدينة يمكن استخدام [maxart_country_cities] و[maxart_city_services].'
		);
		$tpl_fields = array(
			'tpl_service_ar'  => array( 'قالب خدمة (عربي)', 'محتوى صفحة «خدمة في مدينة» بالعربية.' ),
			'tpl_service_en'  => array( 'قالب خدمة (إنجليزي)', 'محتوى صفحة «خدمة في مدينة» بالإنجليزية.' ),
			'tpl_service_person_ar' => array( 'قالب خدمة حرفي (عربي)', 'للخدمات المصنّفة شخص / حرفي مثل نجار وسباك.' ),
			'tpl_service_person_en' => array( 'قالب خدمة حرفي (إنجليزي)', 'للخدمات المصنّفة شخص / حرفي بالإنجليزية.' ),
			'tpl_city_ar'     => array( 'قالب مدينة (عربي)', 'محتوى صفحة المدينة بالعربية.' ),
			'tpl_city_en'     => array( 'قالب مدينة (إنجليزي)', 'محتوى صفحة المدينة بالإنجليزية.' ),
			'tpl_country_ar'  => array( 'قالب دولة (عربي)', 'محتوى صفحة الدولة بالعربية.' ),
			'tpl_country_en'  => array( 'قالب دولة (إنجليزي)', 'محتوى صفحة الدولة بالإنجليزية.' ),
		);
		foreach ( $tpl_fields as $key => $meta ) {
			self::field_textarea( $key, $meta[0] . ' — استخدم {service} {city} {country}', (string) $opt[ $key ], $meta[1] );
		}

		self::section_help(
			'عناوين SEO (Rank Math)',
			'عنوان يظهر في نتائج البحث وعلامة العنوان. اترك الرموز {service} {city} {country} ليتم استبدالها.'
		);
		$seo_title_fields = array(
			'seo_title_service_ar'  => 'عنوان SEO للخدمة (عربي)',
			'seo_title_service_en'  => 'عنوان SEO للخدمة (إنجليزي)',
			'seo_title_city_ar'     => 'عنوان SEO للمدينة (عربي)',
			'seo_title_city_en'     => 'عنوان SEO للمدينة (إنجليزي)',
			'seo_title_country_ar'  => 'عنوان SEO للدولة (عربي)',
			'seo_title_country_en'  => 'عنوان SEO للدولة (إنجليزي)',
		);
		foreach ( $seo_title_fields as $key => $label ) {
			self::field_textarea( $key, $label, (string) $opt[ $key ], 'يُكتب في حقل عنوان Rank Math عند إنشاء الصفحة.' );
		}

		self::section_help(
			'وصف SEO (Meta Description)',
			'الوصف المختصر تحت العنوان في نتائج البحث. يُفضَّل جملة واضحة بين 120–160 حرفاً تقريباً.'
		);
		$seo_desc_fields = array(
			'seo_desc_service_ar'  => 'وصف SEO للخدمة (عربي)',
			'seo_desc_service_en'  => 'وصف SEO للخدمة (إنجليزي)',
			'seo_desc_city_ar'     => 'وصف SEO للمدينة (عربي)',
			'seo_desc_city_en'     => 'وصف SEO للمدينة (إنجليزي)',
			'seo_desc_country_ar'  => 'وصف SEO للدولة (عربي)',
			'seo_desc_country_en'  => 'وصف SEO للدولة (إنجليزي)',
		);
		foreach ( $seo_desc_fields as $key => $label ) {
			self::field_textarea( $key, $label, (string) $opt[ $key ], 'يُكتب في حقل الوصف في Rank Math.' );
		}

		submit_button( 'حفظ الإعدادات' );
		echo '</form></div>';
	}

	public static function render_diagnostics(): void {
		self::require_cap();
		$d = MaxArt_Locations_Diagnostics::run();
		echo '<div class="wrap maxart-wrap" dir="rtl"><h1>التشخيص</h1>';
		self::section_help(
			'ما هذا القسم؟',
			'فحص سريع لحالة الإضافة والاعتماديات دون إنشاء أي صفحات. استخدمه قبل التوليد أو عند الشك في مشكلة.'
		);

		echo '<table class="widefat striped maxart-diag-table"><tbody>';
		self::diag_row( 'إصدار PHP', (string) $d['php_version'] );
		self::diag_row( 'إصدار ووردبريس', (string) $d['wp_version'] );
		self::diag_row( 'إصدار الإضافة', (string) $d['plugin_version'] );
		self::diag_row( 'Polylang', ! empty( $d['polylang']['active'] ) ? 'مفعّل — اللغات: ' . implode( ', ', (array) $d['polylang']['languages'] ) : 'غير مفعّل' );
		self::diag_row( 'Rank Math', ! empty( $d['rank_math']['active'] ) ? 'مفعّل' : 'غير مفعّل' );
		$sc = $d['shortcodes'];
		self::diag_row( 'الرمز القصير [post_call]', ! empty( $sc['post_call'] ) ? 'موجود' : 'غير موجود' );
		self::diag_row( 'الرمز القصير [post-call]', ! empty( $sc['post-call'] ) ? 'موجود' : 'غير موجود' );
		self::diag_row( 'الرمز القصير [maxart_city_services]', ! empty( $sc['maxart_city_services'] ) ? 'موجود' : 'غير موجود' );
		self::diag_row( 'الرمز القصير [maxart_country_cities]', ! empty( $sc['maxart_country_cities'] ) ? 'موجود' : 'غير موجود' );
		self::diag_row( 'جسر /en/', ! empty( $d['en_bridge_enabled'] ) ? 'مفعّل' : 'معطّل (افتراضي)' );
		$counts = $d['counts'];
		self::diag_row( 'عدد الدول', (string) $counts['countries'] );
		self::diag_row( 'عدد المدن', (string) $counts['cities'] );
		self::diag_row( 'الصفحات المولَّدة', (string) $counts['generated'] );
		self::diag_row( 'إجمالي صفحات الموقع', (string) $counts['pages'] );
		$conflict_n = is_array( $d['country_slug_conflicts'] ) ? count( $d['country_slug_conflicts'] ) : 0;
		self::diag_row( 'تعارضات روابط الدول', $conflict_n ? (string) $conflict_n . ' تعارض — راجع التفاصيل أدناه' : 'لا يوجد' );
		$dry = $d['dry_run'];
		self::diag_row( 'تجربة جافة (بدون كتابة)', ! empty( $dry['ok'] ) ? (string) $dry['message'] : (string) ( $dry['message'] ?? 'فشل' ) );
		if ( ! empty( $dry['ok'] ) ) {
			self::diag_row( 'التجربة — فرق عدد الصفحات', (string) ( $dry['page_count_delta'] ?? '?' ) . ' (يجب أن يكون 0)' );
			$totals = $dry['totals'] ?? array();
			self::diag_row( 'التجربة — إنشاء/تخطّي/حظر/تعارض', sprintf( '%d / %d / %d / %d', (int) ( $totals['create'] ?? 0 ), (int) ( $totals['skip'] ?? 0 ), (int) ( $totals['blocked'] ?? 0 ), (int) ( $totals['conflicts'] ?? 0 ) ) );
		}
		echo '</tbody></table>';

		echo '<h2>فحص اتصال AJAX</h2><p class="description">يتأكد أن لوحة التحكم تستطيع الاتصال بخادم الإضافة (المعاينة والتوليد يعتمدان عليه). إن فشل سيظهر رمز الخطأ والنص الراجع.</p>';
		echo '<p><button type="button" class="button button-secondary" id="maxart-run-ping">تشغيل فحص AJAX</button></p><div id="maxart-ping-out" class="maxart-preview"></div>';

		if ( $conflict_n ) {
			echo '<h2>تفاصيل تعارضات الروابط</h2><p class="description">صفحات موجودة مسبقاً بنفس رابط الدولة وليست مولَّدة بهذه الإضافة.</p><pre class="maxart-diag">';
			echo esc_html( wp_json_encode( $d['country_slug_conflicts'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
			echo '</pre>';
		}
		echo '<h2>بيانات تقنية كاملة (JSON)</h2><pre class="maxart-diag">';
		echo esc_html( wp_json_encode( $d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
		echo '</pre></div>';
	}

	public static function render_undo(): void {
		self::require_cap();
		$count = MaxArt_Locations_Generator::count_generated();
		echo '<div class="wrap maxart-wrap" dir="rtl"><h1>التراجع (Undo)</h1>';
		self::section_help(
			'ما هذا القسم؟',
			'ينقل إلى سلة المهملات فقط الصفحات التي أنشأتها هذه الإضافة (وسم _maxart_generated=1). لا يمسّ المقالات أو الصفحات الأخرى أبداً. اكتب عبارة التأكيد حرفياً قبل التنفيذ.'
		);
		echo '<div class="notice notice-warning"><p>تحذير: العملية تنقل الصفحات لسلة المهملات على دفعات. يمكن استعادتها من سلة مهملات ووردبريس إن لزم.</p></div>';
		printf( '<p>عدد الصفحات المولَّدة حالياً: <strong>%d</strong></p>', (int) $count );
		echo '<p><label><strong>حجم الدفعة</strong> <input type="number" id="maxart-undo-batch" min="1" max="50" value="20" /></label><span class="description">كم صفحة تُنقل في كل طلب.</span></p>';
		echo '<p><label><strong>للتأكيد اكتب</strong> <code>TRASH_GENERATED</code> <input type="text" id="maxart-undo-confirm" autocomplete="off" /></label></p>';
		echo '<p><button type="button" class="button button-danger" id="maxart-run-undo">نقل الصفحات المولَّدة لسلة المهملات (دفعة)</button></p>';
		echo '<div id="maxart-undo-out" class="maxart-preview"></div></div>';
	}

	public static function handle_generated_action(): void {
		self::require_cap();
		$page_id = isset( $_GET['page_id'] ) ? absint( $_GET['page_id'] ) : 0;
		check_admin_referer( 'maxart_generated_' . $page_id );
		if ( '1' !== (string) get_post_meta( $page_id, '_maxart_generated', true ) ) {
			self::redirect_msg( 'maxart-locations-generated', 'هذه ليست صفحة مولَّدة بالإضافة.', true );
		}
		$do = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( (string) $_GET['do'] ) ) : '';
		if ( 'trash' === $do ) {
			wp_trash_post( $page_id );
			self::redirect_msg( 'maxart-locations-generated', 'تم نقل الصفحة لسلة المهملات.' );
		}
		if ( 'toggle_status' === $do ) {
			$status = get_post_status( $page_id );
			wp_update_post( array( 'ID' => $page_id, 'post_status' => 'publish' === $status ? 'draft' : 'publish' ) );
			self::redirect_msg( 'maxart-locations-generated', 'تم تحديث حالة الصفحة.' );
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
			self::redirect_msg( 'maxart-locations-generated', 'تم تحديث إعداد الفهرسة.' );
		}
		self::redirect_msg( 'maxart-locations-generated', 'إجراء غير معروف.', true );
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
		self::redirect_msg( 'maxart-locations-settings', 'تم حفظ الإعدادات.' );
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
			self::redirect_msg( 'maxart-locations-countries', 'الاسم العربي والإنجليزي مطلوبان.', true );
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
		self::redirect_msg( 'maxart-locations-countries', 'تم حفظ الدولة.' );
	}

	public static function handle_delete_country(): void {
		self::require_cap();
		$term_id = isset( $_GET['term_id'] ) ? absint( $_GET['term_id'] ) : 0;
		check_admin_referer( 'maxart_delete_country_' . $term_id );
		if ( MaxArt_Locations_Taxonomy::dependent_page_count( $term_id ) > 0 ) {
			self::redirect_msg( 'maxart-locations-countries', 'تعذّر الحذف: توجد صفحات مولَّدة تعتمد على هذه الدولة.', true );
		}
		foreach ( MaxArt_Locations_Taxonomy::get_descendants( $term_id ) as $city ) {
			if ( MaxArt_Locations_Taxonomy::dependent_page_count( (int) $city->term_id ) > 0 ) {
				self::redirect_msg( 'maxart-locations-countries', 'تعذّر الحذف: أحد المواقع لديها صفحات مولَّدة.', true );
			}
		}
		foreach ( array_reverse( MaxArt_Locations_Taxonomy::get_descendants( $term_id ) ) as $city ) {
			wp_delete_term( (int) $city->term_id, MaxArt_Locations_Taxonomy::TAXONOMY );
		}
		wp_delete_term( $term_id, MaxArt_Locations_Taxonomy::TAXONOMY );
		self::redirect_msg( 'maxart-locations-countries', 'تم حذف الدولة.' );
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
		if ( ! $country instanceof WP_Term ) {
			self::redirect_msg( 'maxart-locations-cities', 'يجب اختيار موقع أب صحيح.', true );
		}
		$valid = MaxArt_Locations_Slug::validate( $slug, 'city', $term_id );
		if ( is_wp_error( $valid ) ) {
			self::redirect_msg( 'maxart-locations-cities', $valid->get_error_message(), true );
		}
		if ( '' === $name_ar || '' === $name_en ) {
			self::redirect_msg( 'maxart-locations-cities', 'الاسم العربي والإنجليزي مطلوبان.', true );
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
		self::redirect_msg( 'maxart-locations-cities', 'تم حفظ المدينة.' );
	}

	public static function handle_delete_city(): void {
		self::require_cap();
		$term_id = isset( $_GET['term_id'] ) ? absint( $_GET['term_id'] ) : 0;
		check_admin_referer( 'maxart_delete_city_' . $term_id );
		if ( MaxArt_Locations_Taxonomy::dependent_page_count( $term_id ) > 0 ) {
			self::redirect_msg( 'maxart-locations-cities', 'تعذّر الحذف: توجد صفحات مولَّدة تعتمد على هذه المدينة.', true );
		}
		wp_delete_term( $term_id, MaxArt_Locations_Taxonomy::TAXONOMY );
		self::redirect_msg( 'maxart-locations-cities', 'تم حذف المدينة.' );
	}

	private static function redirect_msg( string $page, string $msg, bool $error = false ): void {
		wp_safe_redirect( add_query_arg( array( 'page' => $page, 'maxart_msg' => $msg, 'maxart_err' => $error ? '1' : '0' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	private static function field_text( string $name, string $label, string $value, string $help = '' ): void {
		printf( '<p><label for="%1$s"><strong>%2$s</strong></label><br /><input class="regular-text" type="text" id="%1$s" name="%1$s" value="%3$s" autocomplete="off" />', esc_attr( $name ), esc_html( $label ), esc_attr( $value ) );
		if ( '' !== $help ) {
			printf( '<br /><span class="description">%s</span>', esc_html( $help ) );
		}
		echo '</p>';
	}

	private static function field_textarea( string $name, string $label, string $value, string $help = '' ): void {
		printf( '<p><label for="%1$s"><strong>%2$s</strong></label><br /><textarea class="large-text" rows="4" id="%1$s" name="%1$s">%3$s</textarea>', esc_attr( $name ), esc_html( $label ), esc_textarea( $value ) );
		if ( '' !== $help ) {
			printf( '<br /><span class="description">%s</span>', esc_html( $help ) );
		}
		echo '</p>';
	}

	private static function field_status( string $status ): void {
		echo '<p><label for="status"><strong>الحالة</strong></label><br /><select id="status" name="status">';
		foreach ( array( 'active' => 'نشط', 'inactive' => 'غير نشط' ) as $value => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( $status, $value, false ), esc_html( $label ) );
		}
		echo '</select><br /><span class="description">غير النشط يبقى في القائمة لكنه يُستبعد من التوليد الجديد إن طُبّقت التصفية لاحقاً.</span></p>';
	}

	private static function diag_row( string $label, string $value ): void {
		printf( '<tr><th style="width:280px">%s</th><td>%s</td></tr>', esc_html( $label ), esc_html( $value ) );
	}

	private static function status_label_ar( string $status ): string {
		$map = array(
			'publish' => 'منشورة',
			'draft'   => 'مسودة',
			'pending' => 'بانتظار المراجعة',
			'private' => 'خاصة',
			'future'  => 'مجدولة',
			'trash'   => 'في سلة المهملات',
		);
		return $map[ $status ] ?? $status;
	}

	private static function active_label_ar( string $status ): string {
		return 'inactive' === $status ? 'غير نشط' : 'نشط';
	}

	private static function type_label_ar( string $type ): string {
		$map = array(
			'country' => 'دولة',
			'city'    => 'مدينة',
			'service' => 'خدمة',
		);
		return $map[ $type ] ?? $type;
	}
}
