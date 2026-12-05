<?php

use PHPUnit\Framework\TestCase;

/**
 * Covers the spec's "Test cases for the implementer"
 * (docs/product/wordpress-plugin-gutenberg-block.md) for the
 * `taxlane/calculator` block.
 */
final class TaxLaneBlockTest extends TestCase {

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
			'updatedAt'   => '2026-10-06',
			'fetchedAt'   => time(),
		);
	}

	public function test_render_matches_the_equivalent_shortcode_for_a_federal_calculator(): void {
		$block_html     = TaxLane_Block::render( array( 'type' => 'paye' ) );
		$shortcode_html = TaxLane_Shortcode::render( array( 'type' => 'paye' ) );

		self::assertSame( $shortcode_html, $block_html );
		self::assertStringContainsString( 'src="https://taxlane.ng/calculator/paye?embed=1"', $block_html );
		self::assertStringContainsString( 'height="700"', $block_html );
	}

	public function test_render_matches_the_equivalent_shortcode_for_a_state_calculator_with_theme_and_height(): void {
		$attributes = array( 'type' => 'lagos-land-use-charge', 'theme' => 'dark', 'height' => 800 );

		$block_html     = TaxLane_Block::render( $attributes );
		$shortcode_html = TaxLane_Shortcode::render(
			array( 'type' => 'lagos-land-use-charge', 'theme' => 'dark', 'height' => '800' )
		);

		self::assertSame( $shortcode_html, $block_html );
		self::assertStringContainsString( 'src="https://taxlane.ng/calculator/lagos-land-use-charge?embed=1&amp;theme=dark"', $block_html );
		self::assertStringContainsString( 'height="800"', $block_html );
	}

	public function test_render_casts_a_numeric_height_attribute_to_the_string_shortcode_expects(): void {
		$html = TaxLane_Block::render( array( 'type' => 'paye', 'height' => 500 ) );

		self::assertStringContainsString( 'height="500"', $html );
	}

	public function test_render_with_only_type_set_uses_the_same_defaults_as_an_omitted_shortcode_attribute(): void {
		$html = TaxLane_Block::render( array( 'type' => 'paye' ) );

		self::assertStringContainsString( 'height="700"', $html );
		self::assertStringNotContainsString( 'theme=', $html );
	}

	/**
	 * taxlane-wp#69 -- spec docs/product/wordpress-plugin-sitewide-defaults.md.
	 * The block's render_callback() delegates straight to
	 * TaxLane_Shortcode::render(), so the site-wide default theme/locale it
	 * consults applies identically to both surfaces with no block-specific
	 * code -- this is the one test confirming that stays true.
	 */
	public function test_render_respects_the_site_wide_default_theme_and_locale_same_as_the_shortcode(): void {
		$GLOBALS['taxlane_wp_test']['options'][ TaxLane_Settings_Page::OPTION_DEFAULT_THEME ]  = 'dark';
		$GLOBALS['taxlane_wp_test']['options'][ TaxLane_Settings_Page::OPTION_DEFAULT_LOCALE ] = 'ha';

		$block_html     = TaxLane_Block::render( array( 'type' => 'paye' ) );
		$shortcode_html = TaxLane_Shortcode::render( array( 'type' => 'paye' ) );

		self::assertSame( $shortcode_html, $block_html );
		self::assertStringContainsString( 'src="https://taxlane.ng/ha/calculator/paye?embed=1&amp;theme=dark"', $block_html );
	}

	public function test_unsupported_locale_falls_back_to_english_with_the_same_admin_notice_as_the_shortcode(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['edit_posts'] = true;

		// `lagos-land-use-charge` has no `locales` key at all in this test's
		// cached catalog -- same "cache fetched before locale support
		// shipped" fixture TaxLaneShortcodeTest uses.
		$block_html     = TaxLane_Block::render( array( 'type' => 'lagos-land-use-charge', 'locale' => 'ha' ) );
		$shortcode_html = TaxLane_Shortcode::render( array( 'type' => 'lagos-land-use-charge', 'locale' => 'ha' ) );

		self::assertSame( $shortcode_html, $block_html );
		self::assertStringContainsString( 'src="https://taxlane.ng/calculator/lagos-land-use-charge?embed=1"', $block_html );
		self::assertStringContainsString( 'isn&#039;t available in locale', $block_html );
	}

	public function test_invalid_type_renders_nothing_for_a_logged_out_visitor_same_as_the_shortcode(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['edit_posts'] = false;

		$html = TaxLane_Block::render( array( 'type' => 'not-a-real-calculator' ) );

		self::assertSame( '', $html );
	}

	public function test_two_block_instances_on_one_page_enqueue_the_resize_script_exactly_once(): void {
		TaxLane_Block::render( array( 'type' => 'paye' ) );
		TaxLane_Block::render( array( 'type' => 'lagos-land-use-charge' ) );

		self::assertCount( 2, $GLOBALS['taxlane_wp_test']['enqueue_script_calls'] );
		self::assertCount( 1, $GLOBALS['taxlane_wp_test']['enqueued_scripts'] );
	}

	public function test_catalog_for_editor_returns_the_same_cached_calculators_the_shortcode_reads(): void {
		self::assertSame(
			TaxLane_Catalog::get_cached()['calculators'],
			TaxLane_Block::catalog_for_editor()
		);
	}

	public function test_catalog_for_editor_is_empty_when_nothing_has_ever_been_cached(): void {
		taxlane_wp_test_reset();

		self::assertSame( array(), TaxLane_Block::catalog_for_editor() );
	}

	public function test_register_registers_the_editor_script_with_the_required_wp_dependencies(): void {
		TaxLane_Block::register();

		$scripts = $GLOBALS['taxlane_wp_test']['registered_scripts'];
		self::assertArrayHasKey( 'taxlane-calculators-block-editor', $scripts );
		self::assertSame(
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
			$scripts['taxlane-calculators-block-editor']['deps']
		);
	}

	public function test_register_localizes_the_cached_catalog_onto_the_editor_script(): void {
		TaxLane_Block::register();

		$localized = $GLOBALS['taxlane_wp_test']['localized_scripts']['taxlane-calculators-block-editor']['taxlaneBlockCatalog'];

		self::assertSame( TaxLane_Catalog::get_cached()['calculators'], $localized['calculators'] );
	}

	public function test_register_localizes_the_site_url_the_placeholder_cards_preview_link_needs(): void {
		TaxLane_Block::register();

		$localized = $GLOBALS['taxlane_wp_test']['localized_scripts']['taxlane-calculators-block-editor']['taxlaneBlockCatalog'];

		self::assertSame( TaxLane_Shortcode::SITE_URL, $localized['siteUrl'] );
	}

	public function test_register_registers_the_block_type_with_this_classs_render_callback(): void {
		TaxLane_Block::register();

		$registered = $GLOBALS['taxlane_wp_test']['registered_blocks'];
		self::assertCount( 1, $registered );
		self::assertStringEndsWith( 'block.json', $registered[0]['block_type'] );
		self::assertSame( array( 'TaxLane_Block', 'render' ), $registered[0]['args']['render_callback'] );
	}
}
