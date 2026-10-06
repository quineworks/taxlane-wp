<?php

use PHPUnit\Framework\TestCase;

/**
 * Covers the spec's "Test cases for the implementer"
 * (docs/product/wordpress-calculator-plugin.md) that apply to the
 * shortcode itself.
 */
final class TaxLaneShortcodeTest extends TestCase {

	protected function setUp(): void {
		taxlane_wp_test_reset();

		$GLOBALS['taxlane_wp_test']['options']['taxlane_calculators_catalog'] = array(
			'calculators' => array(
				array( 'id' => 'paye', 'path' => '/calculator/paye', 'title' => 'Nigeria PAYE Calculator 2026 — TaxLane' ),
				array( 'id' => 'lagos-land-use-charge', 'path' => '/calculator/lagos-land-use-charge', 'title' => 'Lagos Land Use Charge — TaxLane' ),
			),
			'updatedAt'   => '2026-10-06',
			'fetchedAt'   => time(),
		);
	}

	public function test_valid_type_renders_default_height_english_path(): void {
		$html = TaxLane_Shortcode::render( array( 'type' => 'paye' ) );

		self::assertStringContainsString( 'src="https://taxlane.ng/calculator/paye?embed=1"', $html );
		self::assertStringContainsString( 'height="700"', $html );
		self::assertStringNotContainsString( 'theme=', $html );
	}

	public function test_state_calculator_type_is_not_hardcoded_to_federal_types(): void {
		$html = TaxLane_Shortcode::render( array( 'type' => 'lagos-land-use-charge' ) );

		self::assertStringContainsString( 'src="https://taxlane.ng/calculator/lagos-land-use-charge?embed=1"', $html );
	}

	public function test_invalid_type_shows_admin_only_notice_to_an_editor(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['edit_posts'] = true;

		$html = TaxLane_Shortcode::render( array( 'type' => 'not-a-real-calculator' ) );

		self::assertStringContainsString( 'not-a-real-calculator', $html );
		self::assertStringContainsString( 'unknown calculator type', $html );
	}

	public function test_invalid_type_renders_nothing_for_a_logged_out_visitor(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['edit_posts'] = false;

		$html = TaxLane_Shortcode::render( array( 'type' => 'not-a-real-calculator' ) );

		self::assertSame( '', $html );
	}

	public function test_theme_dark_forces_theme_param_on_iframe_src(): void {
		$html = TaxLane_Shortcode::render( array( 'type' => 'paye', 'theme' => 'dark' ) );

		self::assertStringContainsString( 'src="https://taxlane.ng/calculator/paye?embed=1&amp;theme=dark"', $html );
	}

	public function test_theme_omitted_leaves_no_theme_param(): void {
		$html = TaxLane_Shortcode::render( array( 'type' => 'paye' ) );

		self::assertStringNotContainsString( 'theme=', $html );
	}

	public function test_custom_height_overrides_the_700px_default(): void {
		$html = TaxLane_Shortcode::render( array( 'type' => 'paye', 'height' => '400' ) );

		self::assertStringContainsString( 'height="400"', $html );
	}

	public function test_two_shortcodes_on_one_page_enqueue_the_resize_script_exactly_once(): void {
		TaxLane_Shortcode::render( array( 'type' => 'paye' ) );
		TaxLane_Shortcode::render( array( 'type' => 'lagos-land-use-charge' ) );

		self::assertCount( 2, $GLOBALS['taxlane_wp_test']['enqueue_script_calls'] );
		self::assertCount( 1, $GLOBALS['taxlane_wp_test']['enqueued_scripts'] );
		self::assertArrayHasKey( 'taxlane-calculators-resize', $GLOBALS['taxlane_wp_test']['enqueued_scripts'] );
	}

	public function test_each_rendered_iframe_carries_the_shared_resize_listener_target_class(): void {
		$paye = TaxLane_Shortcode::render( array( 'type' => 'paye' ) );
		$luc  = TaxLane_Shortcode::render( array( 'type' => 'lagos-land-use-charge' ) );

		self::assertStringContainsString( 'class="taxlane-calculator-embed"', $paye );
		self::assertStringContainsString( 'class="taxlane-calculator-embed"', $luc );
	}
}
