<?php

use PHPUnit\Framework\TestCase;

final class TaxLaneSettingsPageTest extends TestCase {

	protected function setUp(): void {
		taxlane_wp_test_reset();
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
