<?php
/**
 * `taxlane_calculator()` -- a global PHP template tag (taxlane-wp#112,
 * spec docs/product/wordpress-plugin-template-tag.md) for a theme or
 * child-theme developer to call directly from a template file instead of
 * falling back to `do_shortcode( '[taxlane_calculator ...]' )`, the
 * plugin's only previous (undocumented) option for that use case. A thin
 * caller of TaxLane_Shortcode::render() -- same attributes, same
 * defaults, same admin-only unknown-type/unsupported-locale notices, same
 * site-wide-default/Polylang/WPML locale fallback order as the shortcode,
 * the Gutenberg block, and the Elementor widget that already share that
 * one rendering path. No new rendering logic lives here.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'taxlane_calculator' ) ) {
	/**
	 * @param array<string, string> $atts Same attributes as the
	 *     `[taxlane_calculator]` shortcode: `type`, `theme`, `height`,
	 *     `locale`.
	 * @param bool $echo Prints the markup directly when true (the
	 *     default), matching WP core's `the_title()`/`wp_login_form()`
	 *     convention for a direct-template helper; returns it as a string
	 *     instead when false.
	 * @return string|void The markup when `$echo` is false; nothing otherwise.
	 */
	function taxlane_calculator( array $atts = array(), bool $echo = true ) {
		$html = TaxLane_Shortcode::render( $atts );

		if ( ! $echo ) {
			return $html;
		}

		// Same wp_kses()-against-allowed_html() escaping
		// TaxLane_Elementor_Widget::render() already uses for its own
		// direct echo -- a shortcode callback's return value is already
		// treated by WordPress as final output, but printing straight to
		// a template file is a genuine "echo" for Plugin Check's
		// output-escaping check, which render()'s own internal
		// esc_url()/esc_attr()/esc_html() calls don't satisfy on their own.
		echo wp_kses( $html, TaxLane_Shortcode::allowed_html() );
	}
}
