<?php

use PHPUnit\Framework\TestCase;

/**
 * Covers the spec's "Test cases for the implementer"
 * (docs/product/wordpress-plugin-block-patterns.md) for the "PAYE
 * Calculator Section" / "VAT Calculator Section" block patterns.
 */
final class TaxLaneBlockPatternsTest extends TestCase {

	protected function setUp(): void {
		taxlane_wp_test_reset();
	}

	public function test_register_registers_the_taxlane_pattern_category(): void {
		TaxLane_Block_Patterns::register();

		$categories = $GLOBALS['taxlane_wp_test']['registered_pattern_categories'];
		self::assertArrayHasKey( 'taxlane', $categories );
		self::assertSame( 'TaxLane Calculators', $categories['taxlane']['label'] );
	}

	public function test_register_registers_exactly_two_patterns_in_the_taxlane_category(): void {
		TaxLane_Block_Patterns::register();

		$patterns = $GLOBALS['taxlane_wp_test']['registered_patterns'];
		self::assertCount( 2, $patterns );

		foreach ( $patterns as $pattern ) {
			self::assertSame( array( 'taxlane' ), $pattern['categories'] );
		}
	}

	public function test_paye_pattern_has_the_expected_title_and_embeds_a_calculator_block_preset_to_paye(): void {
		TaxLane_Block_Patterns::register();

		$pattern = $GLOBALS['taxlane_wp_test']['registered_patterns']['taxlane/paye-calculator-section'];

		self::assertSame( 'PAYE Calculator Section', $pattern['title'] );
		self::assertStringContainsString( 'Nigeria PAYE Calculator', $pattern['content'] );
		self::assertStringContainsString( '<!-- wp:taxlane/calculator {"type":"paye"} /-->', $pattern['content'] );
	}

	public function test_vat_pattern_has_the_expected_title_and_embeds_a_calculator_block_preset_to_vat(): void {
		TaxLane_Block_Patterns::register();

		$pattern = $GLOBALS['taxlane_wp_test']['registered_patterns']['taxlane/vat-calculator-section'];

		self::assertSame( 'VAT Calculator Section', $pattern['title'] );
		self::assertStringContainsString( 'Nigeria VAT Calculator', $pattern['content'] );
		self::assertStringContainsString( '<!-- wp:taxlane/calculator {"type":"vat"} /-->', $pattern['content'] );
	}

	/**
	 * Only `type` is preset -- every other `taxlane/calculator` attribute
	 * (theme/locale/height) is left unset so the embedded block follows the
	 * same site-wide/omitted-attribute defaults a freshly inserted bare
	 * block already follows.
	 */
	public function test_calculator_block_in_either_pattern_sets_no_attribute_besides_type(): void {
		TaxLane_Block_Patterns::register();

		foreach ( $GLOBALS['taxlane_wp_test']['registered_patterns'] as $pattern ) {
			self::assertMatchesRegularExpression(
				'/<!-- wp:taxlane\/calculator \{"type":"(paye|vat)"\} \/-->/',
				$pattern['content']
			);
		}
	}

	public function test_each_pattern_contains_a_heading_and_a_paragraph_block(): void {
		TaxLane_Block_Patterns::register();

		foreach ( $GLOBALS['taxlane_wp_test']['registered_patterns'] as $pattern ) {
			self::assertStringContainsString( '<!-- wp:heading -->', $pattern['content'] );
			self::assertStringContainsString( '<!-- wp:paragraph -->', $pattern['content'] );
		}
	}

	public function test_init_hooks_register_onto_the_init_action(): void {
		TaxLane_Block_Patterns::init();

		self::assertArrayHasKey( 'init', $GLOBALS['taxlane_wp_test']['actions'] );
		self::assertContains(
			array( 'TaxLane_Block_Patterns', 'register' ),
			$GLOBALS['taxlane_wp_test']['actions']['init']
		);
	}
}
