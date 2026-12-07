<?php
/**
 * Two premade block patterns ("PAYE Calculator Section", "VAT Calculator
 * Section") under a dedicated "TaxLane Calculators" pattern category
 * (tax-lane#3672, spec docs/product/wordpress-plugin-block-patterns.md,
 * `taxlane-wp#100`/`#101`). Each pattern is just a `core/heading` +
 * `core/paragraph` + an unsynced `taxlane/calculator` block with its
 * `type` attribute pre-set -- no new rendering path, since the embedded
 * block still goes through TaxLane_Block::render() -> TaxLane_Shortcode::
 * render() exactly like any other inserted calculator block.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TaxLane_Block_Patterns {

	const CATEGORY = 'taxlane';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		register_block_pattern_category(
			self::CATEGORY,
			array( 'label' => __( 'TaxLane Calculators', 'taxlane-calculators' ) )
		);

		register_block_pattern(
			'taxlane/paye-calculator-section',
			array(
				'title'      => __( 'PAYE Calculator Section', 'taxlane-calculators' ),
				'categories' => array( self::CATEGORY ),
				'content'    => self::section_content(
					__( 'Nigeria PAYE Calculator', 'taxlane-calculators' ),
					__( 'Work out take-home pay after PAYE, pension, and NHF deductions.', 'taxlane-calculators' ),
					'paye'
				),
			)
		);

		register_block_pattern(
			'taxlane/vat-calculator-section',
			array(
				'title'      => __( 'VAT Calculator Section', 'taxlane-calculators' ),
				'categories' => array( self::CATEGORY ),
				'content'    => self::section_content(
					__( 'Nigeria VAT Calculator', 'taxlane-calculators' ),
					__( 'Check how much VAT applies to a sale or purchase.', 'taxlane-calculators' ),
					'vat'
				),
			)
		);
	}

	/**
	 * Serialized block markup for one pattern. The `taxlane/calculator`
	 * block only gets a `type` attribute -- every other attribute is left
	 * unset so it follows the same site-wide/omitted-attribute defaults a
	 * freshly inserted bare block already follows (TaxLane_Block's own
	 * `to_shortcode_atts()`).
	 *
	 * @param string $heading
	 * @param string $paragraph
	 * @param string $type
	 * @return string
	 */
	private static function section_content( $heading, $paragraph, $type ) {
		return sprintf(
			"<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">%s</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:taxlane/calculator %s /-->",
			esc_html( $heading ),
			esc_html( $paragraph ),
			wp_json_encode( array( 'type' => $type ) )
		);
	}
}
