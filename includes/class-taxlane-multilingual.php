<?php
/**
 * Polylang/WPML current-page-language detection (tax-lane#3569, spec
 * docs/product/wordpress-plugin-multilingual-plugin-locale-sync.md).
 * Pulled out of TaxLane_Shortcode::resolve_locale_path() so both
 * integration points are independently unit-testable (tests/wp-stubs.php's
 * apply_filters()/add_filter() stubs) and that method stays readable.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TaxLane_Multilingual {

	/**
	 * Polylang checked first, then WPML -- a site is extremely unlikely to
	 * run both competing multilingual plugins at once, and the
	 * `function_exists()` guard costs nothing when neither is active
	 * (true for the overwhelming majority of installs). Returns the exact
	 * code either plugin reports, with no normalization and no comparison
	 * against TaxLane's own supported-locale set -- that exact-match check
	 * is resolve_locale_path()'s job, same discipline it already applies
	 * to the explicit `locale` attribute and the site-wide default.
	 *
	 * @return string The current page's language code, or '' if neither
	 *     plugin is active or neither reports one.
	 */
	public static function current_page_locale() {
		if ( function_exists( 'pll_current_language' ) ) {
			$locale = pll_current_language();
			if ( is_string( $locale ) && '' !== $locale ) {
				return $locale;
			}
		}

		// Reading WPML's own filter (its hook, not one this plugin defines)
		// to ask what language WPML currently thinks the page is in --
		// not a hook this plugin should prefix.
		$locale = apply_filters( 'wpml_current_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		if ( is_string( $locale ) && '' !== $locale ) {
			return $locale;
		}

		return '';
	}
}
