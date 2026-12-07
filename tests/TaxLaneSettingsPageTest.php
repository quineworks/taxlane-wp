<?php

use PHPUnit\Framework\TestCase;

final class TaxLaneSettingsPageTest extends TestCase {

	protected function setUp(): void {
		taxlane_wp_test_reset();
	}

	public function test_render_page_has_no_inline_script_tag(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['manage_options'] = true;

		ob_start();
		TaxLane_Settings_Page::render_page();
		$html = ob_get_clean();

		self::assertStringNotContainsString( '<script', $html );
		self::assertStringNotContainsString( 'style=', $html );
	}

	public function test_enqueue_assets_registers_script_and_style_only_on_own_settings_page(): void {
		$hook_suffix = TaxLane_Settings_Page::add_menu();

		TaxLane_Settings_Page::enqueue_assets( $hook_suffix );

		self::assertArrayHasKey(
			TaxLane_Settings_Page::SCRIPT_HANDLE,
			$GLOBALS['taxlane_wp_test']['enqueued_scripts']
		);
		self::assertArrayHasKey(
			TaxLane_Settings_Page::STYLE_HANDLE,
			$GLOBALS['taxlane_wp_test']['enqueued_styles']
		);
	}

	public function test_enqueue_assets_does_nothing_on_a_different_admin_page(): void {
		TaxLane_Settings_Page::add_menu();

		TaxLane_Settings_Page::enqueue_assets( 'some-other-page' );

		self::assertSame( array(), $GLOBALS['taxlane_wp_test']['enqueued_scripts'] );
		self::assertSame( array(), $GLOBALS['taxlane_wp_test']['enqueued_styles'] );
	}

	public function test_notice_for_refresh_result_success(): void {
		$notice = TaxLane_Settings_Page::notice_for_refresh_result( true );

		self::assertSame( 'success', $notice['type'] );
		self::assertSame( 'Calculator list refreshed.', $notice['message'] );
	}

	public function test_notice_for_refresh_result_failure_shows_cached_list_message(): void {
		$notice = TaxLane_Settings_Page::notice_for_refresh_result( new WP_Error( 'x', 'network down' ) );

		self::assertSame( 'error', $notice['type'] );
		self::assertSame( "Couldn't refresh — showing last cached list.", $notice['message'] );
	}

	public function test_handle_refresh_without_manage_options_cap_dies(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['manage_options'] = false;

		$this->expectException( WP_Die_Exception::class );

		TaxLane_Settings_Page::handle_refresh();
	}

	public function test_sanitize_default_theme_whitelists_light_and_dark(): void {
		self::assertSame( 'light', TaxLane_Settings_Page::sanitize_default_theme( 'light' ) );
		self::assertSame( 'dark', TaxLane_Settings_Page::sanitize_default_theme( 'dark' ) );
	}

	public function test_sanitize_default_theme_degrades_a_tampered_value_to_follow_device(): void {
		self::assertSame( '', TaxLane_Settings_Page::sanitize_default_theme( 'not-a-real-theme' ) );
		self::assertSame( '', TaxLane_Settings_Page::sanitize_default_theme( '' ) );
	}

	public function test_sanitize_default_locale_whitelists_a_supported_locale_code(): void {
		self::assertSame( 'ha', TaxLane_Settings_Page::sanitize_default_locale( 'ha' ) );
	}

	public function test_sanitize_default_locale_degrades_a_tampered_value_to_english(): void {
		self::assertSame( 'en', TaxLane_Settings_Page::sanitize_default_locale( 'fr' ) );
		self::assertSame( 'en', TaxLane_Settings_Page::sanitize_default_locale( '' ) );
	}

	public function test_default_theme_is_follow_device_on_a_fresh_install(): void {
		self::assertSame( '', TaxLane_Settings_Page::default_theme() );
	}

	public function test_default_locale_is_english_on_a_fresh_install(): void {
		self::assertSame( 'en', TaxLane_Settings_Page::default_locale() );
	}

	public function test_default_theme_reads_back_a_saved_option(): void {
		$GLOBALS['taxlane_wp_test']['options'][ TaxLane_Settings_Page::OPTION_DEFAULT_THEME ] = 'dark';

		self::assertSame( 'dark', TaxLane_Settings_Page::default_theme() );
	}

	public function test_default_locale_reads_back_a_saved_option(): void {
		$GLOBALS['taxlane_wp_test']['options'][ TaxLane_Settings_Page::OPTION_DEFAULT_LOCALE ] = 'ha';

		self::assertSame( 'ha', TaxLane_Settings_Page::default_locale() );
	}

	public function test_default_theme_degrades_a_stale_invalid_option_value_instead_of_erroring(): void {
		$GLOBALS['taxlane_wp_test']['options'][ TaxLane_Settings_Page::OPTION_DEFAULT_THEME ] = 'blue';

		self::assertSame( '', TaxLane_Settings_Page::default_theme() );
	}

	public function test_handle_save_defaults_without_manage_options_cap_dies(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['manage_options'] = false;

		$this->expectException( WP_Die_Exception::class );

		TaxLane_Settings_Page::handle_save_defaults();
	}

	public function test_render_page_shows_empty_state_when_catalog_never_fetched(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['manage_options'] = true;

		ob_start();
		TaxLane_Settings_Page::render_page();
		$html = ob_get_clean();

		self::assertStringContainsString( 'No calculators loaded yet', $html );
		self::assertStringNotContainsString( 'taxlane-settings-page__search-input', $html );
	}

	public function test_render_page_shows_search_box_and_no_matches_message_when_catalog_populated(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['manage_options'] = true;
		$GLOBALS['taxlane_wp_test']['options']['taxlane_calculators_catalog'] = array(
			'calculators' => array(
				array( 'id' => 'paye', 'path' => '/calculator/paye', 'title' => 'Nigeria PAYE Calculator 2026 — TaxLane' ),
			),
			'updatedAt'   => '2026-10-06',
			'fetchedAt'   => time(),
		);

		ob_start();
		TaxLane_Settings_Page::render_page();
		$html = ob_get_clean();

		self::assertStringContainsString( 'taxlane-settings-page__search-input', $html );
		self::assertStringContainsString( 'type="search"', $html );
		self::assertStringContainsString( 'aria-label="Search calculators by name"', $html );
		self::assertStringContainsString( 'taxlane-settings-page__no-matches', $html );
		self::assertMatchesRegularExpression(
			'/taxlane-settings-page__no-matches"[^>]*\bhidden\b/',
			$html
		);
	}

	public function test_render_page_lists_cached_calculators_with_copyable_shortcode(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['manage_options'] = true;
		$GLOBALS['taxlane_wp_test']['options']['taxlane_calculators_catalog'] = array(
			'calculators' => array(
				array( 'id' => 'paye', 'path' => '/calculator/paye', 'title' => 'Nigeria PAYE Calculator 2026 — TaxLane' ),
			),
			'updatedAt'   => '2026-10-06',
			'fetchedAt'   => time(),
		);

		ob_start();
		TaxLane_Settings_Page::render_page();
		$html = ob_get_clean();

		self::assertStringContainsString( 'Nigeria PAYE Calculator 2026', $html );
		self::assertStringContainsString( '[taxlane_calculator type=&quot;paye&quot;]', $html );
		self::assertStringContainsString( '2026-10-06', $html );
	}

	public function test_render_page_shows_language_dropdown_for_each_locale(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['manage_options'] = true;
		$GLOBALS['taxlane_wp_test']['options']['taxlane_calculators_catalog'] = array(
			'calculators' => array(
				array(
					'id'      => 'paye',
					'path'    => '/calculator/paye',
					'title'   => 'Nigeria PAYE Calculator 2026 — TaxLane',
					'locales' => array( 'en', 'pcm', 'ha', 'yo', 'ig' ),
				),
			),
			'updatedAt'   => '2026-10-06',
			'fetchedAt'   => time(),
		);

		ob_start();
		TaxLane_Settings_Page::render_page();
		$html = ob_get_clean();

		self::assertStringContainsString( 'taxlane-locale-select', $html );
		self::assertStringContainsString( 'Yorùbá', $html );
		self::assertStringContainsString(
			'data-shortcode="[taxlane_calculator type=&quot;paye&quot; locale=&quot;ha&quot;]"',
			$html
		);
	}

	public function test_render_page_defaults_locale_dropdown_to_english_when_catalog_entry_predates_locales(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['manage_options'] = true;
		$GLOBALS['taxlane_wp_test']['options']['taxlane_calculators_catalog'] = array(
			'calculators' => array(
				array( 'id' => 'paye', 'path' => '/calculator/paye', 'title' => 'Nigeria PAYE Calculator 2026 — TaxLane' ),
			),
			'updatedAt'   => '2026-10-06',
			'fetchedAt'   => time(),
		);

		ob_start();
		TaxLane_Settings_Page::render_page();
		$html = ob_get_clean();

		// Scoped to the catalog table -- the page's own Defaults section
		// (taxlane-wp#69) has several unrelated <option> tags of its own.
		$table_html = substr( $html, strpos( $html, 'taxlane-settings-page__table' ) );
		self::assertSame( 1, substr_count( $table_html, '<option' ) );
		self::assertStringContainsString( 'English', $table_html );
	}

	public function test_render_page_shows_defaults_form_with_no_saved_defaults(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['manage_options'] = true;

		ob_start();
		TaxLane_Settings_Page::render_page();
		$html = ob_get_clean();

		self::assertStringContainsString( 'taxlane_calculators_save_defaults', $html );
		self::assertStringContainsString( '<option value="" selected="selected">', $html );
	}

	public function test_render_page_preselects_the_saved_default_theme_and_locale(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['manage_options']                     = true;
		$GLOBALS['taxlane_wp_test']['options'][ TaxLane_Settings_Page::OPTION_DEFAULT_THEME ]  = 'dark';
		$GLOBALS['taxlane_wp_test']['options'][ TaxLane_Settings_Page::OPTION_DEFAULT_LOCALE ] = 'ha';

		ob_start();
		TaxLane_Settings_Page::render_page();
		$html = ob_get_clean();

		self::assertStringContainsString( '<option value="dark" selected="selected">', $html );
		self::assertStringContainsString( '<option value="ha" selected="selected">', $html );
	}

	public function test_shortcode_for_omits_locale_attribute_for_english(): void {
		self::assertSame( '[taxlane_calculator type="paye"]', TaxLane_Settings_Page::shortcode_for( 'paye' ) );
		self::assertSame( '[taxlane_calculator type="paye"]', TaxLane_Settings_Page::shortcode_for( 'paye', 'en' ) );
	}

	public function test_shortcode_for_includes_locale_attribute_for_non_english(): void {
		self::assertSame(
			'[taxlane_calculator type="paye" locale="ha"]',
			TaxLane_Settings_Page::shortcode_for( 'paye', 'ha' )
		);
	}

	public function test_maybe_render_notice_renders_and_clears_a_pending_notice(): void {
		set_transient( TaxLane_Settings_Page::NOTICE_TRANSIENT, array( 'type' => 'error', 'message' => 'oops' ), 60 );

		ob_start();
		TaxLane_Settings_Page::maybe_render_notice();
		$html = ob_get_clean();

		self::assertStringContainsString( 'notice-error', $html );
		self::assertStringContainsString( 'oops', $html );
		self::assertFalse( get_transient( TaxLane_Settings_Page::NOTICE_TRANSIENT ) );
	}
}
