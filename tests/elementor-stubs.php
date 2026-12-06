<?php
/**
 * Minimal stand-ins for the handful of Elementor classes
 * class-taxlane-elementor-widget.php depends on, in the same spirit as
 * tests/wp-stubs.php's own WordPress-function stubs -- just enough of
 * Elementor's real `Widget_Base`/`Controls_Manager`/`Widgets_Manager` shape
 * to unit-test this plugin's own widget logic without a real Elementor
 * install.
 *
 * Deliberately NOT required from tests/bootstrap.php: TaxLaneElementorWidgetTest
 * requires this file itself, only from the tests that need Elementor
 * "active", so the one test asserting the "Elementor not installed" case
 * (run via #[RunInSeparateProcess], a fresh PHP process that reruns
 * bootstrap.php from scratch) never sees these classes defined at all.
 */

namespace Elementor;

if ( ! class_exists( __NAMESPACE__ . '\Controls_Manager' ) ) {
	class Controls_Manager {
		const SELECT = 'select';
		const NUMBER = 'number';
	}
}

if ( ! class_exists( __NAMESPACE__ . '\Widgets_Manager' ) ) {
	class Widgets_Manager {
		/** @var array<int, Widget_Base> */
		public $registered = array();

		public function register( $widget_instance ) {
			$this->registered[] = $widget_instance;
			return true;
		}
	}
}

if ( ! class_exists( __NAMESPACE__ . '\Widget_Base' ) ) {
	abstract class Widget_Base {

		/** @var array<string, mixed> */
		private $settings = array();

		/** @var array<string, array<string, mixed>> Control id => its add_control() args, in registration order. */
		public $controls = array();

		/**
		 * @param array{settings?: array<string, mixed>} $data
		 */
		public function __construct( $data = array() ) {
			if ( isset( $data['settings'] ) && is_array( $data['settings'] ) ) {
				$this->settings = $data['settings'];
			}
			$this->register_controls();
		}

		abstract public function get_name();

		abstract public function get_title();

		public function get_icon() {
			return 'eicon-info-circle';
		}

		public function get_categories() {
			return array( 'general' );
		}

		public function get_keywords() {
			return array();
		}

		abstract protected function register_controls();

		protected function start_controls_section( $section_id, $args = array() ) {}

		protected function end_controls_section() {}

		/**
		 * Records the control and, same as real Elementor, falls back to
		 * its declared `default` for any setting not already present in
		 * the instance's own saved settings.
		 *
		 * @param string $id
		 * @param array<string, mixed> $args
		 */
		protected function add_control( $id, $args = array() ) {
			$this->controls[ $id ] = $args;
			if ( ! array_key_exists( $id, $this->settings ) && array_key_exists( 'default', $args ) ) {
				$this->settings[ $id ] = $args['default'];
			}
		}

		/**
		 * @param string|null $setting_key
		 * @return mixed
		 */
		public function get_settings_for_display( $setting_key = null ) {
			if ( null !== $setting_key ) {
				return isset( $this->settings[ $setting_key ] ) ? $this->settings[ $setting_key ] : null;
			}
			return $this->settings;
		}

		abstract protected function render();

		/**
		 * Test-only helper -- real Elementor's own render pipeline
		 * captures render()'s echo output via its own output buffering;
		 * this does the same so a test can assert on the resulting string
		 * the way TaxLaneBlockTest already does against
		 * TaxLane_Block::render()'s return value.
		 *
		 * @return string
		 */
		public function render_for_test() {
			ob_start();
			$this->render();
			return ob_get_clean();
		}
	}
}
