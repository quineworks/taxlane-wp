<?php
/**
 * Plugin Name:       TaxLane Nigeria Tax Calculators
 * Plugin URI:        https://taxlane.ng/developers
 * Description:       Embed TaxLane's free Nigeria tax calculators (PAYE, VAT, CIT, Land Use Charge, and more) on any page with a single shortcode.
 * Version:           1.2.0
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

define( 'TAXLANE_CALCULATORS_VERSION', '1.2.0' );
define( 'TAXLANE_CALCULATORS_DIR', plugin_dir_path( __FILE__ ) );
define( 'TAXLANE_CALCULATORS_URL', plugin_dir_url( __FILE__ ) );

require_once TAXLANE_CALCULATORS_DIR . 'includes/class-taxlane-catalog.php';
require_once TAXLANE_CALCULATORS_DIR . 'includes/class-taxlane-multilingual.php';
require_once TAXLANE_CALCULATORS_DIR . 'includes/class-taxlane-shortcode.php';
require_once TAXLANE_CALCULATORS_DIR . 'includes/template-tags.php';
require_once TAXLANE_CALCULATORS_DIR . 'includes/class-taxlane-settings-page.php';
require_once TAXLANE_CALCULATORS_DIR . 'includes/class-taxlane-block.php';
require_once TAXLANE_CALCULATORS_DIR . 'includes/class-taxlane-block-patterns.php';
require_once TAXLANE_CALCULATORS_DIR . 'includes/class-taxlane-embed-handler.php';
// Not required here alongside the classes above -- see
// class-taxlane-elementor-widget.php's own docblock for why it's required
// from inside an `elementor/widgets/register` callback instead.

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
		TaxLane_Block_Patterns::init();
		TaxLane_Embed_Handler::init();

		// `\Elementor\Widget_Base` is NOT reliably autoloadable yet at this
		// point -- confirmed live against both Elementor 4.4.2 and 3.35.9:
		// Elementor's own autoloader (includes/autoloader.php) has no
		// classes_map entry for `Widget_Base`, so class_exists()'s default
		// autoload falls through to a naming-convention guess
		// (`widget-base.php` at the plugin root) that doesn't match the
		// real file (`includes/base/widget-base.php`) and silently fails.
		// Elementor only actually requires that file for real from inside
		// its own `init` hook callback, well after `plugins_loaded`. A
		// `class_exists( '\Elementor\Widget_Base' )` guard here is
		// therefore always false and this widget never registered on any
		// site, regardless of Elementor being active -- hooking
		// `elementor/widgets/register` directly instead (only ever fired
		// by Elementor's own Widgets_Manager, by which point it has
		// already required Widget_Base for real) is the pattern Elementor
		// itself documents for third-party widgets, and is what actually
		// works.
		add_action(
			'elementor/widgets/register',
			function ( $widgets_manager ) {
				require_once TAXLANE_CALCULATORS_DIR . 'includes/class-taxlane-elementor-widget.php';
				if ( class_exists( 'TaxLane_Elementor_Widget' ) ) {
					TaxLane_Elementor_Widget::register_widget( $widgets_manager );
					add_action( 'elementor/editor/before_enqueue_styles', array( 'TaxLane_Elementor_Widget', 'enqueue_icon_style' ) );
				}
			}
		);
	}
);
