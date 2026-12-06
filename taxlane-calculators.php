<?php
/**
 * Plugin Name:       TaxLane Nigeria Tax Calculators
 * Plugin URI:        https://taxlane.ng/developers
 * Description:       Embed TaxLane's free Nigeria tax calculators (PAYE, VAT, CIT, Land Use Charge, and more) on any page with a single shortcode.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            TaxLane
 * Author URI:        https://taxlane.ng
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       taxlane-calculators
 * Domain Path:       /languages
 *
 * tax-lane#2706 (2/3 of tax-lane#2692's WordPress plugin build, spec
 * docs/product/wordpress-calculator-plugin.md Parts B+C). #2705 (1/3)
 * shipped the embeddable-calculators.json catalog this plugin reads from;
 * #2707 (3/3) adds CI packaging, the public `quineworks/taxlane-wp`
 * mirror, and the taxlane.ng/developers card -- not this file's job.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No direct access.
}

define( 'TAXLANE_CALCULATORS_VERSION', '1.0.0' );
define( 'TAXLANE_CALCULATORS_DIR', plugin_dir_path( __FILE__ ) );
define( 'TAXLANE_CALCULATORS_URL', plugin_dir_url( __FILE__ ) );

require_once TAXLANE_CALCULATORS_DIR . 'includes/class-taxlane-catalog.php';
require_once TAXLANE_CALCULATORS_DIR . 'includes/class-taxlane-multilingual.php';
require_once TAXLANE_CALCULATORS_DIR . 'includes/class-taxlane-shortcode.php';
require_once TAXLANE_CALCULATORS_DIR . 'includes/class-taxlane-settings-page.php';
require_once TAXLANE_CALCULATORS_DIR . 'includes/class-taxlane-block.php';
require_once TAXLANE_CALCULATORS_DIR . 'includes/class-taxlane-embed-handler.php';
// Not required here alongside the classes above -- see
// class-taxlane-elementor-widget.php's own docblock for why it's required
// from inside the `plugins_loaded` callback below instead.

register_activation_hook( __FILE__, 'taxlane_calculators_activate' );
register_deactivation_hook( __FILE__, 'taxlane_calculators_deactivate' );

/**
 * Warms the catalog cache immediately on activation (so the first page a
 * site owner adds a shortcode to isn't stuck on an empty cache) and
 * schedules the daily background refresh. Both run independently of the
 * settings page's "Refresh calculator list" button -- see
 * TaxLane_Catalog's class docblock for why the shortcode itself never
 * fetches live.
 */
function taxlane_calculators_activate() {
	TaxLane_Catalog::refresh();

	if ( ! wp_next_scheduled( TaxLane_Catalog::CRON_HOOK ) ) {
		wp_schedule_event( time(), 'daily', TaxLane_Catalog::CRON_HOOK );
	}
}

function taxlane_calculators_deactivate() {
	wp_clear_scheduled_hook( TaxLane_Catalog::CRON_HOOK );
}

add_action( TaxLane_Catalog::CRON_HOOK, array( 'TaxLane_Catalog', 'refresh' ) );

add_action(
	'plugins_loaded',
	function () {
		TaxLane_Shortcode::init();
		TaxLane_Settings_Page::init();
		TaxLane_Block::init();
		TaxLane_Embed_Handler::init();

		// Elementor's own classes (e.g. \Elementor\Widget_Base) are only
		// guaranteed loaded by this point -- WordPress includes every
		// active plugin's main file in one pass before firing
		// `plugins_loaded` for any of them, so this check doesn't depend
		// on which plugin happens to load first. Required here, not
		// unconditionally alongside this plugin's own classes above, for
		// the same reason.
		if ( class_exists( '\Elementor\Widget_Base' ) ) {
			require_once TAXLANE_CALCULATORS_DIR . 'includes/class-taxlane-elementor-widget.php';
			TaxLane_Elementor_Widget::register();
		}
	}
);
