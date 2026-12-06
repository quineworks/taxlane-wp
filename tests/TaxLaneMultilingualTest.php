<?php

use PHPUnit\Framework\TestCase;

/**
 * Covers tax-lane#3569's test matrix for
 * `TaxLane_Multilingual::current_page_locale()` (spec
 * docs/product/wordpress-plugin-multilingual-plugin-locale-sync.md)
 * directly, independent of TaxLane_Shortcode's own resolve_locale_path()
 * matrix in TaxLaneShortcodeTest.
 *
 * `pll_current_language()` is intentionally *not* defined in
 * tests/wp-stubs.php -- `function_exists( 'pll_current_language' )` being
 * false there matches the real default state of a site with no Polylang
 * installed, the same state every other test file in this suite already
 * runs under. This class defines it once, lazily, the first time a test
 * needs to simulate Polylang being active (PHP can't undefine a function
 * once declared), which is why the "neither plugin active" test below is
 * declared first: PHPUnit runs this class's methods in declaration order,
 * so it always executes before any later method defines the stub.
 */
final class TaxLaneMultilingualTest extends TestCase {

	protected function setUp(): void {
		taxlane_wp_test_reset();
	}

	public function test_neither_plugin_active_returns_empty_string(): void {
		self::assertFalse( function_exists( 'pll_current_language' ) );
		self::assertSame( '', TaxLane_Multilingual::current_page_locale() );
	}

	public function test_polylang_active_with_a_code_is_detected(): void {
		$this->define_pll_stub_if_needed();
		$GLOBALS['taxlane_wp_test']['pll_current_language'] = 'ha';

		self::assertSame( 'ha', TaxLane_Multilingual::current_page_locale() );
	}

	public function test_wpml_active_with_a_code_is_detected(): void {
		$this->define_pll_stub_if_needed();
		$GLOBALS['taxlane_wp_test']['pll_current_language'] = '';
		add_filter( 'wpml_current_language', fn( $value ) => 'yo' );

		self::assertSame( 'yo', TaxLane_Multilingual::current_page_locale() );
	}

	public function test_polylang_is_checked_before_wpml_when_both_report_a_code(): void {
		$this->define_pll_stub_if_needed();
		$GLOBALS['taxlane_wp_test']['pll_current_language'] = 'ig';
		add_filter( 'wpml_current_language', fn( $value ) => 'yo' );

		self::assertSame( 'ig', TaxLane_Multilingual::current_page_locale() );
	}

	public function test_both_detected_but_returning_empty_is_treated_as_no_signal(): void {
		$this->define_pll_stub_if_needed();
		$GLOBALS['taxlane_wp_test']['pll_current_language'] = '';
		add_filter( 'wpml_current_language', fn( $value ) => '' );

		self::assertSame( '', TaxLane_Multilingual::current_page_locale() );
	}

	public function test_wpml_filter_returning_false_is_treated_as_no_signal(): void {
		$this->define_pll_stub_if_needed();
		$GLOBALS['taxlane_wp_test']['pll_current_language'] = '';
		add_filter( 'wpml_current_language', fn( $value ) => false );

		self::assertSame( '', TaxLane_Multilingual::current_page_locale() );
	}

	private function define_pll_stub_if_needed(): void {
		if ( function_exists( 'pll_current_language' ) ) {
			return;
		}

		function pll_current_language() {
			return $GLOBALS['taxlane_wp_test']['pll_current_language'];
		}
	}
}
