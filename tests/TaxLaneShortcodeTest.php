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
				array(
					'id'      => 'paye',
					'path'    => '/calculator/paye',
					'title'   => 'Nigeria PAYE Calculator 2026 — TaxLane',
					'locales' => array( 'en', 'pcm', 'ha', 'yo', 'ig' ),
				),
				array(
					'id'      => 'wht',
					'path'    => '/calculator/wht',
					'title'   => 'Nigeria Withholding Tax (WHT) Calculator — TaxLane',
					'locales' => array( 'en', 'pcm', 'ha', 'yo', 'ig' ),
				),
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

	/**
	 * tax-lane#2836 -- spec docs/product/embed-widget-locale-selection.md.
	 */
	public function test_omitted_locale_renders_the_plain_english_path_unchanged(): void {
		$html = TaxLane_Shortcode::render( array( 'type' => 'paye' ) );

		self::assertStringContainsString( 'src="https://taxlane.ng/calculator/paye?embed=1"', $html );
	}

	public function test_valid_locale_renders_the_locale_prefixed_path(): void {
		$html = TaxLane_Shortcode::render( array( 'type' => 'paye', 'locale' => 'ha' ) );

		self::assertStringContainsString( 'src="https://taxlane.ng/ha/calculator/paye?embed=1"', $html );
	}

	public function test_locale_en_renders_the_plain_english_path_with_no_prefix(): void {
		$html = TaxLane_Shortcode::render( array( 'type' => 'paye', 'locale' => 'en' ) );

		self::assertStringContainsString( 'src="https://taxlane.ng/calculator/paye?embed=1"', $html );
	}

	public function test_locale_composes_with_theme_on_the_locale_prefixed_path(): void {
		$html = TaxLane_Shortcode::render( array( 'type' => 'wht', 'locale' => 'ig', 'theme' => 'dark' ) );

		self::assertStringContainsString( 'src="https://taxlane.ng/ig/calculator/wht?embed=1&amp;theme=dark"', $html );
	}

	public function test_unsupported_locale_falls_back_to_english_for_every_visitor(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['edit_posts'] = false;

		$html = TaxLane_Shortcode::render( array( 'type' => 'paye', 'locale' => 'fr' ) );

		self::assertStringContainsString( 'src="https://taxlane.ng/calculator/paye?embed=1"', $html );
		self::assertStringNotContainsString( 'TaxLane:', $html );
	}

	public function test_unsupported_locale_shows_admin_only_notice_to_an_editor(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['edit_posts'] = true;

		$html = TaxLane_Shortcode::render( array( 'type' => 'paye', 'locale' => 'fr' ) );

		self::assertStringContainsString( 'src="https://taxlane.ng/calculator/paye?embed=1"', $html );
		self::assertStringContainsString( 'fr', $html );
		// esc_html() entity-encodes the apostrophe (ENT_QUOTES).
		self::assertStringContainsString( 'isn&#039;t available in locale', $html );
	}

	/**
	 * taxlane-wp#69 -- spec docs/product/wordpress-plugin-sitewide-defaults.md.
	 */
	public function test_site_default_theme_and_locale_apply_when_the_instance_omits_both_attributes(): void {
		$GLOBALS['taxlane_wp_test']['options'][ TaxLane_Settings_Page::OPTION_DEFAULT_THEME ]  = 'dark';
		$GLOBALS['taxlane_wp_test']['options'][ TaxLane_Settings_Page::OPTION_DEFAULT_LOCALE ] = 'ha';

		$html = TaxLane_Shortcode::render( array( 'type' => 'paye' ) );

		self::assertStringContainsString( 'src="https://taxlane.ng/ha/calculator/paye?embed=1&amp;theme=dark"', $html );
	}

	public function test_an_explicit_locale_attribute_overrides_the_site_default_both_directions(): void {
		$GLOBALS['taxlane_wp_test']['options'][ TaxLane_Settings_Page::OPTION_DEFAULT_LOCALE ] = 'ha';

		$html = TaxLane_Shortcode::render( array( 'type' => 'paye', 'locale' => 'en' ) );

		self::assertStringContainsString( 'src="https://taxlane.ng/calculator/paye?embed=1"', $html );
	}

	public function test_an_explicit_theme_attribute_overrides_the_site_default(): void {
		$GLOBALS['taxlane_wp_test']['options'][ TaxLane_Settings_Page::OPTION_DEFAULT_THEME ] = 'dark';

		$html = TaxLane_Shortcode::render( array( 'type' => 'paye', 'theme' => 'light' ) );

		self::assertStringContainsString( 'src="https://taxlane.ng/calculator/paye?embed=1&amp;theme=light"', $html );
	}

	public function test_site_default_locale_unsupported_by_a_calculator_falls_back_to_english_with_no_notice(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['edit_posts']                         = true;
		$GLOBALS['taxlane_wp_test']['options'][ TaxLane_Settings_Page::OPTION_DEFAULT_LOCALE ] = 'ha';

		// `lagos-land-use-charge` has no `locales` key in this test's cached
		// catalog -- falls back to `['en']`, which doesn't include `ha`.
		$html = TaxLane_Shortcode::render( array( 'type' => 'lagos-land-use-charge' ) );

		self::assertStringContainsString( 'src="https://taxlane.ng/calculator/lagos-land-use-charge?embed=1"', $html );
		self::assertStringNotContainsString( 'TaxLane:', $html );
	}

	public function test_a_fresh_install_with_no_saved_defaults_renders_byte_identical_to_today(): void {
		$with_defaults    = TaxLane_Shortcode::render( array( 'type' => 'paye' ) );
		$without_defaults = '<iframe class="taxlane-calculator-embed" src="https://taxlane.ng/calculator/paye?embed=1" width="100%" height="700" style="border:1px solid #e5e7eb;border-radius:12px;" title="Nigeria PAYE Calculator 2026 — TaxLane" loading="lazy"></iframe>';

		self::assertSame( $without_defaults, $with_defaults );
	}

	public function test_a_calculator_with_no_locales_field_in_the_cached_catalog_falls_back_to_english_for_a_non_en_locale(): void {
		// Simulates a catalog fetched before tax-lane#2836 shipped -- no
		// `locales` key at all, not an empty one.
		$GLOBALS['taxlane_wp_test']['current_user_can']['edit_posts'] = true;

		$html = TaxLane_Shortcode::render( array( 'type' => 'lagos-land-use-charge', 'locale' => 'ha' ) );

		self::assertStringContainsString( 'src="https://taxlane.ng/calculator/lagos-land-use-charge?embed=1"', $html );
		self::assertStringContainsString( 'isn&#039;t available in locale', $html );
	}

	/**
	 * tax-lane#3569 -- spec
	 * docs/product/wordpress-plugin-multilingual-plugin-locale-sync.md.
	 */
	public function test_polylang_tagged_page_with_a_supported_code_renders_that_locale_with_no_notice(): void {
		$this->define_pll_stub_if_needed();
		$GLOBALS['taxlane_wp_test']['pll_current_language']           = 'ha';
		$GLOBALS['taxlane_wp_test']['current_user_can']['edit_posts'] = true;

		$html = TaxLane_Shortcode::render( array( 'type' => 'paye' ) );

		self::assertStringContainsString( 'src="https://taxlane.ng/ha/calculator/paye?embed=1"', $html );
		self::assertStringNotContainsString( 'TaxLane:', $html );
	}

	public function test_polylang_code_unsupported_by_this_calculator_falls_through_to_the_site_default(): void {
		$this->define_pll_stub_if_needed();
		$GLOBALS['taxlane_wp_test']['pll_current_language']                              = 'ha';
		$GLOBALS['taxlane_wp_test']['options'][ TaxLane_Settings_Page::OPTION_DEFAULT_LOCALE ] = 'yo';

		// `lagos-land-use-charge` has no `locales` key, so it falls back to
		// `['en']`, which doesn't include either `ha` or `yo`.
		$html = TaxLane_Shortcode::render( array( 'type' => 'lagos-land-use-charge' ) );

		self::assertStringContainsString( 'src="https://taxlane.ng/calculator/lagos-land-use-charge?embed=1"', $html );
	}

	public function test_polylang_code_not_in_taxlanes_supported_set_falls_through_to_the_site_default(): void {
		$this->define_pll_stub_if_needed();
		$GLOBALS['taxlane_wp_test']['pll_current_language']                                   = 'fr';
		$GLOBALS['taxlane_wp_test']['options'][ TaxLane_Settings_Page::OPTION_DEFAULT_LOCALE ] = 'ha';

		$html = TaxLane_Shortcode::render( array( 'type' => 'paye' ) );

		self::assertStringContainsString( 'src="https://taxlane.ng/ha/calculator/paye?embed=1"', $html );
	}

	public function test_wpml_only_site_resolves_identically_to_the_polylang_case(): void {
		$this->define_pll_stub_if_needed();
		add_filter( 'wpml_current_language', fn( $value ) => 'yo' );

		$html = TaxLane_Shortcode::render( array( 'type' => 'paye' ) );

		self::assertStringContainsString( 'src="https://taxlane.ng/yo/calculator/paye?embed=1"', $html );
	}

	public function test_explicit_locale_attribute_still_wins_over_an_active_polylang_page_language(): void {
		$this->define_pll_stub_if_needed();
		$GLOBALS['taxlane_wp_test']['pll_current_language'] = 'ha';

		$html = TaxLane_Shortcode::render( array( 'type' => 'paye', 'locale' => 'en' ) );

		self::assertStringContainsString( 'src="https://taxlane.ng/calculator/paye?embed=1"', $html );
	}

	public function test_neither_polylang_nor_wpml_active_is_a_byte_identical_no_op(): void {
		$html = TaxLane_Shortcode::render( array( 'type' => 'paye' ) );

		self::assertSame(
			'<iframe class="taxlane-calculator-embed" src="https://taxlane.ng/calculator/paye?embed=1" width="100%" height="700" style="border:1px solid #e5e7eb;border-radius:12px;" title="Nigeria PAYE Calculator 2026 — TaxLane" loading="lazy"></iframe>',
			$html
		);
	}

	/**
	 * TaxLane_Elementor_Widget::render() must echo this method's output
	 * through `wp_kses( ..., TaxLane_Shortcode::allowed_html() )` instead
	 * of returning it, since Elementor's render contract (unlike a
	 * shortcode callback's return value) requires a direct echo -- this
	 * guards against allowed_html() drifting out of sync with a future
	 * change to render()'s actual tag/attribute shape, which would make
	 * a real wp_kses() silently strip markup Plugin Check would no
	 * longer have anything to complain about.
	 */
	public function test_allowed_html_covers_every_tag_and_attribute_render_can_output(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['edit_posts'] = true;

		$html = TaxLane_Shortcode::render( array( 'type' => 'does-not-exist' ) )
			. TaxLane_Shortcode::render( array( 'type' => 'paye' ) );

		$allowed = TaxLane_Shortcode::allowed_html();

		preg_match_all( '/<([a-z0-9]+)\b([^>]*)>/i', $html, $tags, PREG_SET_ORDER );
		self::assertNotEmpty( $tags, 'expected at least one HTML tag in the combined render() output' );

		foreach ( $tags as $tag ) {
			$tag_name = strtolower( $tag[1] );
			self::assertArrayHasKey( $tag_name, $allowed, "<$tag_name> is missing from TaxLane_Shortcode::allowed_html()" );

			preg_match_all( '/(?:^|\s)([a-zA-Z-]+)="/', $tag[2], $attr_matches );
			foreach ( $attr_matches[1] as $attr_name ) {
				self::assertArrayHasKey(
					strtolower( $attr_name ),
					$allowed[ $tag_name ],
					"<$tag_name>'s \"$attr_name\" attribute is missing from TaxLane_Shortcode::allowed_html()"
				);
			}
		}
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
