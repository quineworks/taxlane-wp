<?php
/**
 * A fourth, zero-syntax placement route (tax-lane#3461 /
 * taxlane-wp#94, spec docs/product/wordpress-plugin-paste-link-embed.md):
 * pasting a bare `https://taxlane.ng/calculator/<id>` link on its own
 * line auto-embeds it, via core's own `wp_embed_register_handler()` -- a
 * purely local regex match, no network request, same mechanism core uses
 * for YouTube/Twitter/Spotify links. render() is a thin caller of
 * TaxLane_Shortcode::render(), identical output (including the
 * unknown-type admin notice and the shared resize-script enqueue) to the
 * shortcode/block/settings-page routes, since it's now a fourth caller of
 * that one method -- no second embed implementation to keep in sync.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TaxLane_Embed_Handler {

	/**
	 * Matches the exact `{locale}/calculator/{id}` shape
	 * TaxLane_Shortcode::localized_path() already produces -- an optional
	 * `pcm`/`ha`/`yo`/`ig` locale segment, the calculator `type`, an
	 * optional trailing slash, and an optional query string. A
	 * non-calculator taxlane.ng path (e.g. `/guides/...` or the bare
	 * homepage) doesn't match and is left to WordPress's normal
	 * link/oEmbed-discovery behavior.
	 */
	const REGEX = '#^https?://(?:www\.)?taxlane\.ng/(?:(?P<locale>pcm|ha|yo|ig)/)?calculator/(?P<type>[a-z0-9-]+)/?(?:\?.*)?$#i';

	public static function init() {
		wp_embed_register_handler( 'taxlane_calculator', self::REGEX, array( __CLASS__, 'render' ) );
	}

	/**
	 * @param array<string, string> $matches The named capture groups from self::REGEX.
	 * @param array<string, string> $attr Unused -- a bare pasted URL carries no attribute syntax.
	 * @param string $url Unused -- $matches already carries everything render() needs.
	 * @return string
	 */
	public static function render( $matches, $attr, $url ) {
		return TaxLane_Shortcode::render(
			array(
				'type'   => $matches['type'],
				'locale' => empty( $matches['locale'] ) ? '' : $matches['locale'],
			)
		);
	}
}
