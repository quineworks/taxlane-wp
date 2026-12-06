<?php
/**
 * The native `TaxLane Calculator` Elementor widget (taxlane-wp#85, spec
 * docs/product/wordpress-plugin-elementor-widget.md via taxlane-wp#83).
 * Registered alongside the existing `[taxlane_calculator]` shortcode and
 * `taxlane/calculator` Gutenberg block, not replacing either -- render()
 * delegates straight to TaxLane_Shortcode::render(), the same single
 * rendering path the shortcode and the block (class-taxlane-block.php)
 * already share, so there is exactly one rendering code path for all three
 * surfaces. This plugin has no hard Elementor dependency: the class is
 * declared only when `\Elementor\Widget_Base` already exists, same
 * optional-integration discipline TaxLane_Multilingual::current_page_locale()
 * already uses for Polylang/WPML via function_exists() guards, just against
 * a class instead of a function.
 *
 * taxlane-calculators.php only requires this file, and only calls
 * register(), from inside its `plugins_loaded` callback -- by that point
 * WordPress has already included every active plugin's main file (that is
 * what `plugins_loaded` means), so Elementor's own classes are reliably
 * loaded by then if Elementor is active at all, regardless of which
 * plugin's file WordPress happened to include first. The guard below is
 * kept anyway so this file stays safe to require directly (e.g. from a
 * test) without relying on that caller discipline.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( '\Elementor\Widget_Base' ) ) :

	class TaxLane_Elementor_Widget extends \Elementor\Widget_Base {

		/**
		 * Stock Elementor icon glyph -- Elementor's own numeric-display
		 * ("Counter") widget icon, the closest stock match to a
		 * calculator. A custom icon matching the Gutenberg block
		 * inserter's "colored tile" (taxlane-wp#61/#62 Candidate B) is cut
		 * to taxlane-wp#86, not this sub-issue's scope.
		 */
		const ICON = 'eicon-counter';

		public static function register() {
			add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widget' ) );
		}

		/**
		 * @param \Elementor\Widgets_Manager $widgets_manager
		 */
		public static function register_widget( $widgets_manager ) {
			$widgets_manager->register( new self() );
		}

		public function get_name() {
			return 'taxlane-calculator';
		}

		public function get_title() {
			return __( 'TaxLane Calculator', 'taxlane-calculators' );
		}

		public function get_icon() {
			return self::ICON;
		}

		public function get_categories() {
			return array( 'general' );
		}

		/**
		 * Extra panel-search terms beyond get_title() itself -- parity with
		 * the spec's "Test cases for the implementer" (searching "TaxLane",
		 * "Tax Calculator", or "calculator" all find this widget).
		 *
		 * @return array<int, string>
		 */
		public function get_keywords() {
			return array( 'tax', 'tax calculator', 'paye' );
		}

		/**
		 * One "Calculator Settings" section, same four fields and option
		 * shapes as the Gutenberg block's InspectorControls panel
		 * (assets/js/block-editor.js).
		 */
		protected function register_controls() {
			$this->start_controls_section(
				'section_calculator_settings',
				array(
					// Same exact string as the Gutenberg block's own
					// PanelBody title (assets/js/block-editor.js) -- one
					// translation covers both surfaces' section heading.
					'label' => __( 'Calculator settings', 'taxlane-calculators' ),
				)
			);

			$this->add_control(
				'calculator_type',
				array(
					'label'   => __( 'Calculator type', 'taxlane-calculators' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => self::calculator_type_options(),
					'default' => self::default_calculator_type(),
				)
			);

			$this->add_control(
				'theme',
				array(
					'label'   => __( 'Theme', 'taxlane-calculators' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => array(
						''      => __( 'Site default', 'taxlane-calculators' ),
						'light' => __( 'Light', 'taxlane-calculators' ),
						'dark'  => __( 'Dark', 'taxlane-calculators' ),
					),
					'default' => '',
				)
			);

			$this->add_control(
				'locale',
				array(
					'label'   => __( 'Language', 'taxlane-calculators' ),
					// Narrowed to the *default* calculator's own supported
					// locales (same list TaxLane_Block's own
					// localeOptionsFor() would show for that calculator) --
					// Elementor registers a widget type's controls once per
					// type, not per placed instance, so unlike the
					// Gutenberg block's own onChangeType() there is no live
					// re-narrowing of this list as the Calculator type
					// control above is changed in-panel.
					// TaxLane_Shortcode::render()'s existing
					// unsupported-locale fallback (English + an admin-only
					// notice) still keeps every submitted combination
					// correct either way -- see render() below.
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => self::locale_options_for( self::default_calculator_type() ),
					'default' => '',
				)
			);

			$this->add_control(
				'height',
				array(
					'label'   => __( 'Height (px)', 'taxlane-calculators' ),
					'type'    => \Elementor\Controls_Manager::NUMBER,
					'default' => TaxLane_Shortcode::DEFAULT_HEIGHT,
				)
			);

			$this->end_controls_section();
		}

		/**
		 * Same output as the equivalent `[taxlane_calculator]` shortcode
		 * for the same settings, including the unknown-type/unsupported-
		 * locale admin notices and the shared resize-script enqueue, since
		 * it is the same method.
		 */
		protected function render() {
			// TaxLane_Shortcode::render() already escapes every dynamic
			// value it outputs (esc_url()/esc_attr()/esc_html(), see that
			// method) -- Plugin Check's escaping sniff can't see that
			// through this call, the same false positive WordPress core
			// itself documents for a trusted function's return value
			// (https://developer.wordpress.org/apis/security/escaping/#custom-escaping-functions).
			echo TaxLane_Shortcode::render( self::to_shortcode_atts( $this->get_settings_for_display() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		/**
		 * Same source TaxLane_Block::catalog_for_editor() reads -- no
		 * second fetch, no hardcoded list.
		 *
		 * @return array<string, string> calculator id => title.
		 */
		private static function calculator_type_options() {
			$options = array();
			foreach ( TaxLane_Catalog::get_cached()['calculators'] as $calculator ) {
				if ( isset( $calculator['id'], $calculator['title'] ) ) {
					$options[ $calculator['id'] ] = $calculator['title'];
				}
			}
			return $options;
		}

		/**
		 * @return string The first cached calculator's id, or '' when nothing has been cached yet.
		 */
		private static function default_calculator_type() {
			$calculators = TaxLane_Catalog::get_cached()['calculators'];
			return isset( $calculators[0]['id'] ) ? $calculators[0]['id'] : '';
		}

		/**
		 * PHP re-implementation of block-editor.js's localesFor()/
		 * localeOptionsFor() against TaxLane_Settings_Page::LOCALE_LABELS
		 * (Elementor's control registration is server-side, not a JS
		 * bundle, so this can't reuse that file directly). A `$type` not
		 * in the catalog, or a catalog entry with no `locales` key at all,
		 * is treated as English-only -- the same fallback
		 * TaxLane_Shortcode::resolve_locale_path() already applies.
		 *
		 * @param string $type
		 * @return array<string, string> '' => "Site default" plus one entry per non-English supported locale.
		 */
		public static function locale_options_for( $type ) {
			$calculator = TaxLane_Catalog::find( $type );
			$locales    = ( $calculator && isset( $calculator['locales'] ) && is_array( $calculator['locales'] ) && ! empty( $calculator['locales'] ) )
				? $calculator['locales']
				: array( 'en' );

			$options = array( '' => __( 'Site default', 'taxlane-calculators' ) );
			foreach ( $locales as $code ) {
				if ( 'en' === $code ) {
					continue;
				}
				$options[ $code ] = isset( TaxLane_Settings_Page::LOCALE_LABELS[ $code ] ) ? TaxLane_Settings_Page::LOCALE_LABELS[ $code ] : $code;
			}
			return $options;
		}

		/**
		 * Maps this widget's settings (Elementor's own control names,
		 * native string/number types) onto TaxLane_Shortcode::render()'s
		 * expected attribute shape -- same mapping
		 * TaxLane_Block::to_shortcode_atts() already does for the
		 * Gutenberg block's own attributes.
		 *
		 * @param array<string, mixed> $settings
		 * @return array<string, string>
		 */
		private static function to_shortcode_atts( $settings ) {
			$settings = wp_parse_args(
				$settings,
				array(
					'calculator_type' => '',
					'theme'           => '',
					'locale'          => '',
					'height'          => TaxLane_Shortcode::DEFAULT_HEIGHT,
				)
			);

			return array(
				'type'   => (string) $settings['calculator_type'],
				'theme'  => (string) $settings['theme'],
				'locale' => (string) $settings['locale'],
				'height' => (string) $settings['height'],
			);
		}
	}

endif;
