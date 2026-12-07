<?php
/**
 * Settings → TaxLane Calculators (tax-lane#2706, spec
 * docs/product/wordpress-calculator-plugin.md Part B): lists the cached
 * catalog with a ready-to-copy shortcode per calculator, plus a "Refresh
 * calculator list" button that's the only thing on this page that ever
 * triggers a live fetch (see TaxLane_Catalog's class docblock).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TaxLane_Settings_Page {

	const PAGE_SLUG            = 'taxlane-calculators';
	const REFRESH_ACTION       = 'taxlane_calculators_refresh';
	const SAVE_DEFAULTS_ACTION = 'taxlane_calculators_save_defaults';
	const NOTICE_TRANSIENT     = 'taxlane_calculators_refresh_notice';
	const SCRIPT_HANDLE        = 'taxlane-calculators-settings-page';
	const STYLE_HANDLE         = 'taxlane-calculators-settings-page';

	// Site-wide fallbacks consulted by TaxLane_Shortcode::render() only
	// when a given instance's own `theme`/`locale` attribute is empty
	// (taxlane-wp#69, spec
	// docs/product/wordpress-plugin-sitewide-defaults.md) -- an explicit
	// attribute on any instance always overrides these, unchanged.
	const OPTION_DEFAULT_THEME  = 'taxlane_calculators_default_theme';
	const OPTION_DEFAULT_LOCALE = 'taxlane_calculators_default_locale';

	/** @var string Set by add_menu() to whatever add_options_page() returns, so enqueue_assets() can gate on it. */
	private static $hook_suffix = '';

	// Display labels for the per-calculator language dropdown (tax-
	// lane#2836, spec docs/product/embed-widget-locale-selection.md) --
	// same label set EmbedPanel.tsx's own selector uses. `en` is listed
	// first so it's always the dropdown's (and every calculator's) default
	// option, matching the shortcode's own "locale omitted" default.
	const LOCALE_LABELS = array(
		'en'  => 'English',
		'pcm' => 'Pidgin',
		'ha'  => 'Hausa',
		'yo'  => 'Yorùbá',
		'ig'  => 'Igbo',
	);

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_post_' . self::REFRESH_ACTION, array( __CLASS__, 'handle_refresh' ) );
		add_action( 'admin_post_' . self::SAVE_DEFAULTS_ACTION, array( __CLASS__, 'handle_save_defaults' ) );
		add_action( 'admin_notices', array( __CLASS__, 'maybe_render_notice' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	/**
	 * @return string|false The hook suffix add_options_page() assigned this page, for enqueue_assets() to gate on.
	 */
	public static function add_menu() {
		self::$hook_suffix = add_options_page(
			__( 'TaxLane Calculators', 'taxlane-calculators' ),
			__( 'TaxLane Calculators', 'taxlane-calculators' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);

		return self::$hook_suffix;
	}

	/**
	 * Enqueued only on this plugin's own settings screen -- Plugin
	 * Check's Performance category flags admin assets loaded on every
	 * wp-admin page, not just the one that uses them. $hook_suffix is the
	 * exact value add_menu() above just got back from add_options_page().
	 *
	 * @param string $hook_suffix
	 */
	public static function enqueue_assets( $hook_suffix ) {
		if ( self::$hook_suffix !== $hook_suffix ) {
			return;
		}

		wp_enqueue_script(
			self::SCRIPT_HANDLE,
			TAXLANE_CALCULATORS_URL . 'assets/js/settings-page.js',
			array(),
			TAXLANE_CALCULATORS_VERSION,
			true
		);

		// Strings the copy-to-clipboard button's "copied" success state
		// swaps its aria-label to/from (tax-lane#3528) -- localized rather
		// than hardcoded in the no-build settings-page.js so they stay
		// translatable, same wp_localize_script() pattern
		// class-taxlane-block.php already uses for block-editor.js.
		wp_localize_script(
			self::SCRIPT_HANDLE,
			'taxlaneSettingsPageL10n',
			array(
				'copyShortcode' => __( 'Copy shortcode', 'taxlane-calculators' ),
				'copied'        => __( 'Copied!', 'taxlane-calculators' ),
			)
		);

		wp_enqueue_style(
			self::STYLE_HANDLE,
			TAXLANE_CALCULATORS_URL . 'assets/css/settings-page.css',
			array(),
			TAXLANE_CALCULATORS_VERSION
		);
	}

	/**
	 * Handles the "Refresh calculator list" button's admin-post submit.
	 * On failure this leaves the existing cache untouched (TaxLane_Catalog::refresh()'s
	 * job) and shows the "couldn't refresh — showing last cached list"
	 * notice rather than a blank screen or a fatal error.
	 */
	public static function handle_refresh() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'taxlane-calculators' ) );
		}

		check_admin_referer( self::REFRESH_ACTION );

		$result = TaxLane_Catalog::refresh();
		set_transient( self::NOTICE_TRANSIENT, self::notice_for_refresh_result( $result ), 60 );

		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE_SLUG ), admin_url( 'options-general.php' ) ) );
		exit;
	}

	/**
	 * Pulled out of handle_refresh() so it can be unit-tested directly --
	 * everything else in that method either has a side effect the test
	 * stubs can't meaningfully assert on (wp_die) or ends in a real
	 * `exit` a test can't safely call through.
	 *
	 * @param true|WP_Error $result TaxLane_Catalog::refresh()'s return value.
	 * @return array{type: string, message: string}
	 */
	public static function notice_for_refresh_result( $result ) {
		return is_wp_error( $result )
			? array(
				'type'    => 'error',
				'message' => __( "Couldn't refresh — showing last cached list.", 'taxlane-calculators' ),
			)
			: array(
				'type'    => 'success',
				'message' => __( 'Calculator list refreshed.', 'taxlane-calculators' ),
			);
	}

	/**
	 * Handles the "Save defaults" form's admin-post submit. Mirrors
	 * handle_refresh()'s cap/nonce checks; the actual sanitization is
	 * pulled out into sanitize_default_theme()/sanitize_default_locale()
	 * for the same reason notice_for_refresh_result() is pulled out of
	 * handle_refresh() -- this method ends in wp_die()/exit, which a test
	 * can't safely call through.
	 */
	public static function handle_save_defaults() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'taxlane-calculators' ) );
		}

		check_admin_referer( self::SAVE_DEFAULTS_ACTION );

		update_option(
			self::OPTION_DEFAULT_THEME,
			self::sanitize_default_theme( isset( $_POST['taxlane_default_theme'] ) ? wp_unslash( $_POST['taxlane_default_theme'] ) : '' )
		);
		update_option(
			self::OPTION_DEFAULT_LOCALE,
			self::sanitize_default_locale( isset( $_POST['taxlane_default_locale'] ) ? wp_unslash( $_POST['taxlane_default_locale'] ) : '' )
		);

		set_transient(
			self::NOTICE_TRANSIENT,
			array(
				'type'    => 'success',
				'message' => __( 'Defaults saved.', 'taxlane-calculators' ),
			),
			60
		);

		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE_SLUG ), admin_url( 'options-general.php' ) ) );
		exit;
	}

	/**
	 * Whitelist-checks a candidate default theme value -- the exact same
	 * `sanitize_key()` + `array( 'light', 'dark' )` check
	 * TaxLane_Shortcode::render() already applies to the `theme`
	 * attribute. A tampered/invalid POST value, or a stale option value
	 * from some future rollback, degrades to `''` ("Follow visitor's
	 * device") rather than reaching `update_option()` or the shortcode's
	 * output unsanitized.
	 *
	 * @param mixed $raw
	 * @return string '', 'light', or 'dark'.
	 */
	public static function sanitize_default_theme( $raw ) {
		$theme = sanitize_key( (string) $raw );
		return in_array( $theme, array( 'light', 'dark' ), true ) ? $theme : '';
	}

	/**
	 * Same whitelist pattern as sanitize_default_theme(), against the
	 * same LOCALE_LABELS set the per-row language dropdown already uses.
	 * Degrades to 'en', never to a fatal error or an unsanitized string.
	 *
	 * @param mixed $raw
	 * @return string One of LOCALE_LABELS' keys.
	 */
	public static function sanitize_default_locale( $raw ) {
		$locale = sanitize_key( (string) $raw );
		return array_key_exists( $locale, self::LOCALE_LABELS ) ? $locale : 'en';
	}

	/**
	 * @return string '', 'light', or 'dark' -- consulted by
	 *     TaxLane_Shortcode::render() only when an instance's own `theme`
	 *     attribute is empty.
	 */
	public static function default_theme() {
		return self::sanitize_default_theme( get_option( self::OPTION_DEFAULT_THEME, '' ) );
	}

	/**
	 * @return string One of LOCALE_LABELS' keys -- consulted by
	 *     TaxLane_Shortcode::resolve_locale_path() only when an instance's
	 *     own `locale` attribute is empty.
	 */
	public static function default_locale() {
		return self::sanitize_default_locale( get_option( self::OPTION_DEFAULT_LOCALE, 'en' ) );
	}

	/**
	 * The exact `[taxlane_calculator]` shortcode for one calculator at one
	 * locale -- `en` (the default) omits the `locale` attribute entirely,
	 * identical to how a hand-typed shortcode looks today, rather than
	 * printing a redundant `locale="en"` no real author would type.
	 *
	 * @param string $id
	 * @param string $locale
	 * @return string
	 */
	public static function shortcode_for( $id, $locale = 'en' ) {
		if ( 'en' === $locale ) {
			return sprintf( '[taxlane_calculator type="%s"]', $id );
		}

		return sprintf( '[taxlane_calculator type="%s" locale="%s"]', $id, $locale );
	}

	/**
	 * @param array{id: string, locales?: array<int, string>} $calculator
	 * @return array<int, string>
	 */
	private static function locales_for( $calculator ) {
		return isset( $calculator['locales'] ) && is_array( $calculator['locales'] ) && ! empty( $calculator['locales'] )
			? $calculator['locales']
			: array( 'en' );
	}

	public static function maybe_render_notice() {
		$notice = get_transient( self::NOTICE_TRANSIENT );
		if ( ! $notice ) {
			return;
		}

		delete_transient( self::NOTICE_TRANSIENT );

		printf(
			'<div class="notice notice-%1$s"><p>%2$s</p></div>',
			'error' === $notice['type'] ? 'error' : 'success',
			esc_html( $notice['message'] )
		);
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$catalog        = TaxLane_Catalog::get_cached();
		$default_theme  = self::default_theme();
		$default_locale = self::default_locale();
		?>
		<div class="wrap">
			<div class="taxlane-settings-page__brand-bar">
				<span class="taxlane-settings-page__brand-mark" aria-hidden="true">
					<svg width="20" height="20" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
						<rect x="6" y="23" width="5" height="9" rx="1.5" fill="currentColor" />
						<rect x="13.5" y="18" width="5" height="14" rx="1.5" fill="currentColor" />
						<rect x="21" y="12" width="5" height="20" rx="1.5" fill="#0B8457" />
					</svg>
				</span>
				<span class="taxlane-settings-page__brand-wordmark"><?php esc_html_e( 'TaxLane', 'taxlane-calculators' ); ?></span>
				<span class="taxlane-settings-page__brand-sep" aria-hidden="true">&rsaquo;</span>
				<span class="taxlane-settings-page__brand-page-name"><?php esc_html_e( 'Settings', 'taxlane-calculators' ); ?></span>
			</div>

			<h1><?php esc_html_e( 'TaxLane Calculators', 'taxlane-calculators' ); ?></h1>
			<p><?php esc_html_e( 'Copy a shortcode below onto any page or post to embed that calculator.', 'taxlane-calculators' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::REFRESH_ACTION ); ?>" />
				<?php wp_nonce_field( self::REFRESH_ACTION ); ?>
				<?php submit_button( __( 'Refresh calculator list', 'taxlane-calculators' ), 'secondary', 'submit', false ); ?>
			</form>

			<div class="taxlane-settings-page__defaults-card">
				<h2 class="taxlane-settings-page__defaults-heading">
					<svg class="taxlane-settings-page__defaults-heading-icon" width="15" height="15" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
						<path d="M2 5h8M2 8h12M2 11h6" stroke="#0b8457" stroke-width="1.6" stroke-linecap="round" />
						<circle cx="11" cy="5" r="1.6" fill="#0b8457" />
						<circle cx="6" cy="11" r="1.6" fill="#0b8457" />
					</svg>
					<?php esc_html_e( 'Defaults', 'taxlane-calculators' ); ?>
				</h2>
				<p class="description">
					<?php esc_html_e( 'Applied to any shortcode or block instance on this site that leaves its own Theme or Language blank. An explicit attribute on an instance always overrides these.', 'taxlane-calculators' ); ?>
				</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="<?php echo esc_attr( self::SAVE_DEFAULTS_ACTION ); ?>" />
					<?php wp_nonce_field( self::SAVE_DEFAULTS_ACTION ); ?>
					<table class="form-table taxlane-settings-page__defaults-table" role="presentation">
						<tbody>
							<tr>
								<th scope="row">
									<label for="taxlane-default-theme"><?php esc_html_e( 'Default theme', 'taxlane-calculators' ); ?></label>
								</th>
								<td>
									<select id="taxlane-default-theme" name="taxlane_default_theme" class="taxlane-settings-page__defaults-select">
										<option value=""<?php selected( '', $default_theme ); ?>><?php esc_html_e( "Follow visitor's device", 'taxlane-calculators' ); ?></option>
										<option value="light"<?php selected( 'light', $default_theme ); ?>><?php esc_html_e( 'Light', 'taxlane-calculators' ); ?></option>
										<option value="dark"<?php selected( 'dark', $default_theme ); ?>><?php esc_html_e( 'Dark', 'taxlane-calculators' ); ?></option>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row">
									<label for="taxlane-default-locale"><?php esc_html_e( 'Default language', 'taxlane-calculators' ); ?></label>
								</th>
								<td>
									<select id="taxlane-default-locale" name="taxlane_default_locale" class="taxlane-settings-page__defaults-select">
										<?php foreach ( self::LOCALE_LABELS as $code => $label ) : ?>
											<option value="<?php echo esc_attr( $code ); ?>"<?php selected( $code, $default_locale ); ?>><?php echo esc_html( $label ); ?></option>
										<?php endforeach; ?>
									</select>
								</td>
							</tr>
						</tbody>
					</table>
					<?php submit_button( __( 'Save defaults', 'taxlane-calculators' ), 'primary taxlane-settings-page__save-defaults-button' ); ?>
				</form>
			</div>

			<?php if ( empty( $catalog['calculators'] ) ) : ?>
				<p class="taxlane-settings-page__empty">
					<?php esc_html_e( 'No calculators loaded yet — click "Refresh calculator list" above.', 'taxlane-calculators' ); ?>
				</p>
			<?php else : ?>
				<div class="taxlane-settings-page__search">
					<input
						type="search"
						class="taxlane-settings-page__search-input"
						placeholder="<?php echo esc_attr( __( 'Search calculators…', 'taxlane-calculators' ) ); ?>"
						aria-label="<?php echo esc_attr( __( 'Search calculators by name', 'taxlane-calculators' ) ); ?>"
					/>
				</div>
				<table class="widefat striped taxlane-settings-page__table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Calculator', 'taxlane-calculators' ); ?></th>
							<th><?php esc_html_e( 'Language', 'taxlane-calculators' ); ?></th>
							<th><?php esc_html_e( 'Shortcode', 'taxlane-calculators' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $catalog['calculators'] as $calculator ) : ?>
							<tr class="taxlane-settings-page__row">
								<td><?php echo esc_html( $calculator['title'] ); ?></td>
								<td>
									<select class="taxlane-locale-select">
										<?php foreach ( self::locales_for( $calculator ) as $locale ) : ?>
											<option
												value="<?php echo esc_attr( $locale ); ?>"
												data-shortcode="<?php echo esc_attr( self::shortcode_for( $calculator['id'], $locale ) ); ?>"
											>
												<?php echo esc_html( self::LOCALE_LABELS[ $locale ] ?? $locale ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</td>
								<td>
									<div class="taxlane-shortcode-row">
										<input
											type="text"
											readonly="readonly"
											onclick="this.select();"
											class="taxlane-shortcode-input"
											value="<?php echo esc_attr( self::shortcode_for( $calculator['id'] ) ); ?>"
										/>
										<button
											type="button"
											class="taxlane-shortcode-copy-button"
											aria-label="<?php echo esc_attr( __( 'Copy shortcode', 'taxlane-calculators' ) ); ?>"
										>
											<svg class="taxlane-shortcode-copy-button__icon taxlane-shortcode-copy-button__icon--copy" width="14" height="14" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
												<rect x="5" y="5" width="9" height="9" rx="1.5" stroke="currentColor" stroke-width="1.4" />
												<rect x="2" y="2" width="9" height="9" rx="1.5" stroke="currentColor" stroke-width="1.4" fill="#fff" />
											</svg>
											<svg class="taxlane-shortcode-copy-button__icon taxlane-shortcode-copy-button__icon--check" width="14" height="14" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
												<path d="M3 8.5L6.5 12L13 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
											</svg>
										</button>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p class="taxlane-settings-page__no-matches" hidden>
					<?php esc_html_e( 'No calculators match your search.', 'taxlane-calculators' ); ?>
				</p>
				<?php if ( $catalog['updatedAt'] ) : ?>
					<p class="description">
						<?php
						printf(
							/* translators: %s: ISO date the catalog was last updated on taxlane.ng. */
							esc_html__( 'Catalog last updated: %s', 'taxlane-calculators' ),
							esc_html( $catalog['updatedAt'] )
						);
						?>
					</p>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}
}
