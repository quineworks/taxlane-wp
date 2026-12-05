<?php
/**
 * The `taxlane/calculator` Gutenberg block (taxlane-wp#60, spec
 * docs/product/wordpress-plugin-gutenberg-block.md). Registered alongside
 * the existing `[taxlane_calculator]` shortcode, not replacing it -- this
 * class's render_callback() delegates straight to
 * TaxLane_Shortcode::render() so there is exactly one rendering code path
 * for both surfaces (see that class's docblock for the iframe/resize-script
 * logic itself; this file only maps block attributes onto the shortcode's
 * own attribute shape).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TaxLane_Block {

	const SCRIPT_HANDLE = 'taxlane-calculators-block-editor';
	const STYLE_HANDLE   = 'taxlane-calculators-block-editor-style';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Registers the editor script/style as plain handles (no build step --
	 * same no-bundler approach as assets/js/resize-listener.js) *before*
	 * register_block_type() so block.json can reference them by handle
	 * instead of a `file:` path, which would otherwise require a generated
	 * `.asset.php` to pick up the wp-* script dependencies.
	 */
	public static function register() {
		wp_register_script(
			self::SCRIPT_HANDLE,
			TAXLANE_CALCULATORS_URL . 'assets/js/block-editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
			TAXLANE_CALCULATORS_VERSION,
			true
		);

		// The editor needs the cached catalog to populate the "Calculator
		// type"/"Locale" dropdowns -- same cached data the shortcode's
		// render() and the Settings page already read, no second fetch and
		// no new endpoint (per the spec's single-source-of-truth
		// requirement). `siteUrl` rides along so the placeholder card's
		// "Preview on taxlane.ng" link can build `siteUrl + calculator.path`
		// -- the same URL pattern TaxLane_Shortcode::render() already uses
		// for the embed iframe `src`, not a guessed route.
		wp_localize_script(
			self::SCRIPT_HANDLE,
			'taxlaneBlockCatalog',
			array(
				'calculators' => self::catalog_for_editor(),
				'siteUrl'     => TaxLane_Shortcode::SITE_URL,
			)
		);

		wp_register_style(
			self::STYLE_HANDLE,
			TAXLANE_CALCULATORS_URL . 'assets/css/block-editor.css',
			array(),
			TAXLANE_CALCULATORS_VERSION
		);

		register_block_type(
			dirname( __DIR__ ) . '/block.json',
			array(
				'render_callback' => array( __CLASS__, 'render' ),
			)
		);
	}

	/**
	 * @return array<int, array{id: string, path: string, title: string, locales?: array<int, string>}>
	 */
	public static function catalog_for_editor() {
		return TaxLane_Catalog::get_cached()['calculators'];
	}

	/**
	 * The block's render_callback -- same output as the equivalent
	 * `[taxlane_calculator]` shortcode for the same attributes, including
	 * the unknown-type/unsupported-locale admin notices and the shared
	 * resize-script enqueue, since it is the same method.
	 *
	 * @param array<string, mixed> $attributes Block attributes (as declared in block.json).
	 * @return string
	 */
	public static function render( $attributes ) {
		return TaxLane_Shortcode::render( self::to_shortcode_atts( $attributes ) );
	}

	/**
	 * Maps this block's attributes (block.json's native string/number
	 * types) onto TaxLane_Shortcode::render()'s expected shape (every
	 * value a string, same as a hand-typed shortcode attribute).
	 *
	 * @param array<string, mixed> $attributes
	 * @return array<string, string>
	 */
	private static function to_shortcode_atts( $attributes ) {
		$attributes = wp_parse_args(
			$attributes,
			array(
				'type'   => '',
				'theme'  => '',
				'locale' => '',
				'height' => TaxLane_Shortcode::DEFAULT_HEIGHT,
			)
		);

		return array(
			'type'   => (string) $attributes['type'],
			'theme'  => (string) $attributes['theme'],
			'locale' => (string) $attributes['locale'],
			'height' => (string) $attributes['height'],
		);
	}
}
