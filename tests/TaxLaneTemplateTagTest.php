<?php

use PHPUnit\Framework\TestCase;

/**
 * Covers taxlane-wp#112's "Test cases for the implementer" (spec
 * docs/product/wordpress-plugin-template-tag.md) for the
 * `taxlane_calculator()` global PHP template tag -- mirrors
 * TaxLaneShortcodeTest's structure/fixture, since this function is a thin
 * caller of the same TaxLane_Shortcode::render() those tests already cover
 * in full; this file only re-checks the parts specific to being a
 * directly-callable function instead of a shortcode.
 */
final class TaxLaneTemplateTagTest extends TestCase {

	protected function setUp(): void {
		taxlane_wp_test_reset();

		$GLOBALS['taxlane_wp_test']['options']['taxlane_calculators_catalog'] = array(
			'calculators' => array(
				array(
					'id'      => 'paye',
					'path'    => '/calculator/paye',
					'title'   => 'Nigeria PAYE Calculator 2026 — TaxLane',
					'locales' => array( 'en', 'pcm', 'ha', 'yo', 'ig' ),
				),
				array( 'id' => 'lagos-land-use-charge', 'path' => '/calculator/lagos-land-use-charge', 'title' => 'Lagos Land Use Charge — TaxLane' ),
			),
			'updatedAt' => '2026-10-06',
			'fetchedAt' => time(),
		);
	}

	public function test_function_exists(): void {
		self::assertTrue( function_exists( 'taxlane_calculator' ) );
	}

	/** Requiring the defining file twice (e.g. a theme that also bundles a copy) must not fatal on a duplicate function declaration. */
	public function test_requiring_the_file_twice_does_not_redeclare_the_function(): void {
		require_once dirname( __DIR__ ) . '/includes/template-tags.php';
		require_once dirname( __DIR__ ) . '/includes/template-tags.php';

		self::assertTrue( function_exists( 'taxlane_calculator' ) );
	}

	public function test_echo_true_by_default_prints_the_same_markup_render_returns(): void {
		$expected = TaxLane_Shortcode::render( array( 'type' => 'paye' ) );

		ob_start();
		taxlane_calculator( array( 'type' => 'paye' ) );
		$printed = ob_get_clean();

		self::assertSame( $expected, $printed );
	}

	public function test_echo_false_returns_the_same_markup_instead_of_printing_it(): void {
		$expected = TaxLane_Shortcode::render( array( 'type' => 'paye' ) );

		ob_start();
		$returned = taxlane_calculator( array( 'type' => 'paye' ), false );
		$printed  = ob_get_clean();

		self::assertSame( '', $printed );
		self::assertSame( $expected, $returned );
	}

	public function test_omitting_atts_uses_the_same_defaults_as_the_shortcode(): void {
		ob_start();
		taxlane_calculator();
		$printed = ob_get_clean();

		self::assertSame( '', $printed );
	}

	public function test_unknown_type_shows_the_same_admin_only_notice_as_the_shortcode_when_echoed(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['edit_posts'] = true;

		ob_start();
		taxlane_calculator( array( 'type' => 'not-a-real-calculator' ) );
		$printed = ob_get_clean();

		self::assertStringContainsString( 'not-a-real-calculator', $printed );
		self::assertStringContainsString( 'unknown calculator type', $printed );
	}

	public function test_unknown_type_notice_parity_holds_for_the_return_string_path_too(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['edit_posts'] = true;

		$returned = taxlane_calculator( array( 'type' => 'not-a-real-calculator' ), false );

		self::assertStringContainsString( 'not-a-real-calculator', $returned );
		self::assertStringContainsString( 'unknown calculator type', $returned );
	}

	public function test_unknown_type_renders_nothing_for_a_logged_out_visitor(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['edit_posts'] = false;

		ob_start();
		taxlane_calculator( array( 'type' => 'not-a-real-calculator' ) );
		$printed = ob_get_clean();

		self::assertSame( '', $printed );
	}

	/** Two calls on the same "page" must still only enqueue the shared resize script once -- same discipline as two [taxlane_calculator] shortcode instances. */
	public function test_two_calls_on_one_page_enqueue_the_resize_script_exactly_once(): void {
		ob_start();
		taxlane_calculator( array( 'type' => 'paye' ) );
		taxlane_calculator( array( 'type' => 'lagos-land-use-charge' ) );
		ob_end_clean();

		self::assertCount( 2, $GLOBALS['taxlane_wp_test']['enqueue_script_calls'] );
		self::assertCount( 1, $GLOBALS['taxlane_wp_test']['enqueued_scripts'] );
		self::assertArrayHasKey( 'taxlane-calculators-resize', $GLOBALS['taxlane_wp_test']['enqueued_scripts'] );
	}

	public function test_theme_locale_and_height_attributes_all_pass_through_to_render(): void {
		$expected = TaxLane_Shortcode::render( array( 'type' => 'paye', 'theme' => 'dark', 'locale' => 'ha', 'height' => '400' ) );

		$returned = taxlane_calculator( array( 'type' => 'paye', 'theme' => 'dark', 'locale' => 'ha', 'height' => '400' ), false );

		self::assertSame( $expected, $returned );
	}
}
