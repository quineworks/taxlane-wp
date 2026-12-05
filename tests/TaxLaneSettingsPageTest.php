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

	public function test_render_page_shows_empty_state_when_catalog_never_fetched(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['manage_options'] = true;

		ob_start();
		TaxLane_Settings_Page::render_page();
		$html = ob_get_clean();

		self::assertStringContainsString( 'No calculators loaded yet', $html );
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

		self::assertSame( 1, substr_count( $html, '<option' ) );
		self::assertStringContainsString( 'English', $html );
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
