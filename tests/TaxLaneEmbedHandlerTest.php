<?php

use PHPUnit\Framework\TestCase;

/**
 * Covers the spec's "Test cases for the implementer"
 * (docs/product/wordpress-plugin-paste-link-embed.md) for the paste-link
 * embed handler.
 */
final class TaxLaneEmbedHandlerTest extends TestCase {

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

	public function test_init_registers_the_handler_with_wp_embed(): void {
		TaxLane_Embed_Handler::init();

		self::assertArrayHasKey( 'taxlane_calculator', $GLOBALS['taxlane_wp_test']['registered_embed_handlers'] );
		self::assertSame(
			TaxLane_Embed_Handler::REGEX,
			$GLOBALS['taxlane_wp_test']['registered_embed_handlers']['taxlane_calculator']['regex']
		);
	}

	/**
	 * @dataProvider matching_url_provider
	 */
	public function test_regex_matches_calculator_urls( string $url, ?string $expected_locale, string $expected_type ): void {
		$matched = preg_match( TaxLane_Embed_Handler::REGEX, $url, $matches );

		self::assertSame( 1, $matched, "Expected {$url} to match." );
		self::assertSame( $expected_type, $matches['type'] );
		self::assertSame( $expected_locale, '' === ( $matches['locale'] ?? '' ) ? null : $matches['locale'] );
	}

	/**
	 * @return array<string, array{0: string, 1: ?string, 2: string}>
	 */
	public static function matching_url_provider(): array {
		return array(
			'non-prefixed'        => array( 'https://taxlane.ng/calculator/paye', null, 'paye' ),
			'locale-prefixed'     => array( 'https://taxlane.ng/ha/calculator/paye', 'ha', 'paye' ),
			'trailing slash'      => array( 'https://taxlane.ng/calculator/paye/', null, 'paye' ),
			'query string'        => array( 'https://taxlane.ng/calculator/paye?utm_source=x', null, 'paye' ),
			'www prefix'          => array( 'https://www.taxlane.ng/calculator/paye', null, 'paye' ),
			'state calculator id' => array( 'https://taxlane.ng/calculator/lagos-land-use-charge', null, 'lagos-land-use-charge' ),
		);
	}

	/**
	 * @dataProvider non_matching_url_provider
	 */
	public function test_regex_does_not_match_non_calculator_urls( string $url ): void {
		self::assertSame( 0, preg_match( TaxLane_Embed_Handler::REGEX, $url ), "Expected {$url} not to match." );
	}

	/**
	 * @return array<string, array{0: string}>
	 */
	public static function non_matching_url_provider(): array {
		return array(
			'homepage'              => array( 'https://taxlane.ng/' ),
			'guides page'           => array( 'https://taxlane.ng/guides/paye-explained' ),
			'unsupported locale'    => array( 'https://taxlane.ng/fr/calculator/paye' ),
			'different domain'      => array( 'https://example.com/calculator/paye' ),
		);
	}

	public function test_render_without_locale_matches_the_equivalent_shortcode(): void {
		preg_match( TaxLane_Embed_Handler::REGEX, 'https://taxlane.ng/calculator/paye', $matches );

		$embed_html     = TaxLane_Embed_Handler::render( $matches, array(), 'https://taxlane.ng/calculator/paye' );
		$shortcode_html = TaxLane_Shortcode::render( array( 'type' => 'paye' ) );

		self::assertSame( $shortcode_html, $embed_html );
	}

	public function test_render_with_locale_matches_the_equivalent_shortcode(): void {
		preg_match( TaxLane_Embed_Handler::REGEX, 'https://taxlane.ng/ha/calculator/paye', $matches );

		$embed_html     = TaxLane_Embed_Handler::render( $matches, array(), 'https://taxlane.ng/ha/calculator/paye' );
		$shortcode_html = TaxLane_Shortcode::render( array( 'type' => 'paye', 'locale' => 'ha' ) );

		self::assertSame( $shortcode_html, $embed_html );
	}

	public function test_render_for_an_unknown_type_shows_the_same_admin_only_notice_as_the_shortcode(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['edit_posts'] = true;
		preg_match( TaxLane_Embed_Handler::REGEX, 'https://taxlane.ng/calculator/not-a-real-calculator', $matches );

		$html = TaxLane_Embed_Handler::render( $matches, array(), 'https://taxlane.ng/calculator/not-a-real-calculator' );

		self::assertStringContainsString( 'unknown calculator type', $html );
	}

	public function test_render_for_an_unknown_type_renders_nothing_for_a_logged_out_visitor(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['edit_posts'] = false;
		preg_match( TaxLane_Embed_Handler::REGEX, 'https://taxlane.ng/calculator/not-a-real-calculator', $matches );

		$html = TaxLane_Embed_Handler::render( $matches, array(), 'https://taxlane.ng/calculator/not-a-real-calculator' );

		self::assertSame( '', $html );
	}
}
