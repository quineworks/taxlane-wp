<?php
/**
 * The `[taxlane_calculator]` shortcode (tax-lane#2706, spec
 * docs/product/wordpress-calculator-plugin.md Part B) and the resize
 * script it shares across every instance on a page (Part C).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TaxLane_Shortcode {

	const SCRIPT_HANDLE = 'taxlane-calculators-resize';
	const SITE_URL       = 'https://taxlane.ng';
	const DEFAULT_HEIGHT = 700;

	public static function init() {
		add_shortcode( 'taxlane_calculator', array( __CLASS__, 'render' ) );
	}

	/**
	 * @param array<string, string>|string $atts
	 * @return string
	 */
	public static function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'type'   => '',
				'theme'  => '',
				'height' => (string) self::DEFAULT_HEIGHT,
			),
			$atts,
			'taxlane_calculator'
		);

		$type       = sanitize_key( $atts['type'] );
		$calculator = TaxLane_Catalog::find( $type );

		if ( null === $calculator ) {
			// Admin-only notice (per the spec) so a logged-out visitor
			// never sees a broken embed or debug text -- only someone who
			// can edit the page that mistyped the shortcode does.
			if ( current_user_can( 'edit_posts' ) ) {
				return self::admin_notice( $atts['type'] );
			}

			return '';
		}

		self::enqueue_resize_script();

		$height = absint( $atts['height'] );
		if ( $height <= 0 ) {
			$height = self::DEFAULT_HEIGHT;
		}

		$src   = self::SITE_URL . $calculator['path'] . '?embed=1';
		$theme = sanitize_key( $atts['theme'] );
		if ( in_array( $theme, array( 'light', 'dark' ), true ) ) {
			$src .= '&theme=' . $theme;
		}

		// Same markup shape as buildEmbedSnippet() (tax-lane
		// web/src/lib/embed/resizeMessage.ts) -- minus that function's own
		// inline <script>, since this plugin enqueues one shared resize
		// script for every shortcode instance on the page instead (see
		// that file's comment and assets/js/resize-listener.js for why).
		return sprintf(
			'<iframe class="taxlane-calculator-embed" src="%1$s" width="100%%" height="%2$d" style="border:1px solid #e5e7eb;border-radius:12px;" title="%3$s" loading="lazy"></iframe>',
			esc_url( $src ),
			$height,
			esc_attr( $calculator['title'] )
		);
	}

	/**
	 * @param string $raw_type The exact, unsanitized `type` attribute the
	 *     page author typed, so the notice can tell them what they wrote.
	 * @return string
	 */
	private static function admin_notice( $raw_type ) {
		return sprintf(
			'<p style="padding:12px;border:1px dashed #d63638;border-radius:6px;color:#d63638;">%s</p>',
			esc_html(
				sprintf(
					/* translators: %s: the invalid calculator type the author typed into the shortcode. */
					__( 'TaxLane: unknown calculator type "%s" — check taxlane.ng/embeddable-calculators.json for valid ids. (Only visible to logged-in editors.)', 'taxlane-calculators' ),
					$raw_type
				)
			)
		);
	}

	private static function enqueue_resize_script() {
		// wp_enqueue_script is idempotent per handle, so calling this once
		// per [taxlane_calculator] instance on a page still only ever
		// prints a single <script> tag no matter how many instances
		// there are.
		wp_enqueue_script(
			self::SCRIPT_HANDLE,
			TAXLANE_CALCULATORS_URL . 'assets/js/resize-listener.js',
			array(),
			TAXLANE_CALCULATORS_VERSION,
			true
		);
	}
}
