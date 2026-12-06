<?php

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * Covers taxlane-wp#85's "Test cases for the implementer" (spec
 * docs/product/wordpress-plugin-elementor-widget.md via taxlane-wp#83) for
 * the `TaxLane_Elementor_Widget` native Elementor widget.
 */
final class TaxLaneElementorWidgetTest extends TestCase {

	protected function setUp(): void {
		taxlane_wp_test_reset();

		$GLOBALS['taxlane_wp_test']['options']['taxlane_calculators_catalog'] = array(
			'calculators' => array(
				array(
					'id'      => 'paye',
					'path'    => '/calculator/paye',
					'title'   => 'Nigeria PAYE Calculator 2026 — TaxLane',
					'locales' => array( 'en', 'pcm', 'ha', 'yo', 'ig' ),
				),
				array( 'id' => 'lagos-land-use-charge', 'path' => '/calculator/lagos-land-use-charge', 'title' => 'Lagos Land Use Charge — TaxLane' ),
			),
			'updatedAt' => '2026-10-06',
			'fetchedAt' => time(),
		);
	}

	/** Loads the Elementor stubs, then the widget class itself, as if Elementor were active. */
	private function load_widget_class(): void {
		require_once __DIR__ . '/elementor-stubs.php';
		require_once dirname( __DIR__ ) . '/includes/class-taxlane-elementor-widget.php';
	}

	/**
	 * Run in a fresh process (bootstrap.php reruns from scratch, having
	 * never loaded tests/elementor-stubs.php) so this is the one test that
	 * can honestly assert `\Elementor\Widget_Base` doesn't exist yet --
	 * every other test in this file calls load_widget_class() first, which
	 * would otherwise make this assertion vacuous from then on.
	 */
	#[RunInSeparateProcess]
	public function test_widget_class_is_never_defined_without_elementor(): void {
		self::assertFalse( class_exists( '\Elementor\Widget_Base', false ) );

		require_once dirname( __DIR__ ) . '/includes/class-taxlane-elementor-widget.php';

		self::assertFalse( class_exists( 'TaxLane_Elementor_Widget', false ) );
	}

	public function test_get_name_title_categories_and_keywords(): void {
		$this->load_widget_class();

		$widget = new TaxLane_Elementor_Widget();

		self::assertSame( 'taxlane-calculator', $widget->get_name() );
		self::assertSame( 'TaxLane Calculator', $widget->get_title() );
		self::assertSame( array( 'general' ), $widget->get_categories() );
		self::assertContains( 'tax calculator', $widget->get_keywords() );
	}

	public function test_render_matches_the_equivalent_shortcode_for_a_federal_calculator(): void {
		$this->load_widget_class();

		$widget = new TaxLane_Elementor_Widget( array( 'settings' => array( 'calculator_type' => 'paye' ) ) );

		$widget_html    = $widget->render_for_test();
		$shortcode_html = TaxLane_Shortcode::render( array( 'type' => 'paye' ) );

		self::assertSame( $shortcode_html, $widget_html );
		self::assertStringContainsString( 'src="https://taxlane.ng/calculator/paye?embed=1"', $widget_html );
		self::assertStringContainsString( 'height="700"', $widget_html );
	}

	public function test_render_matches_the_equivalent_shortcode_for_a_state_calculator_with_theme_and_height(): void {
		$this->load_widget_class();

		$widget = new TaxLane_Elementor_Widget(
			array( 'settings' => array( 'calculator_type' => 'lagos-land-use-charge', 'theme' => 'dark', 'height' => 800 ) )
		);

		$widget_html    = $widget->render_for_test();
		$shortcode_html = TaxLane_Shortcode::render(
			array( 'type' => 'lagos-land-use-charge', 'theme' => 'dark', 'height' => '800' )
		);

		self::assertSame( $shortcode_html, $widget_html );
		self::assertStringContainsString( 'src="https://taxlane.ng/calculator/lagos-land-use-charge?embed=1&amp;theme=dark"', $widget_html );
		self::assertStringContainsString( 'height="800"', $widget_html );
	}

	public function test_render_with_only_calculator_type_set_uses_the_same_defaults_as_an_omitted_shortcode_attribute(): void {
		$this->load_widget_class();

		$widget = new TaxLane_Elementor_Widget( array( 'settings' => array( 'calculator_type' => 'paye' ) ) );
		$html   = $widget->render_for_test();

		self::assertStringContainsString( 'height="700"', $html );
		self::assertStringNotContainsString( 'theme=', $html );
	}

	/**
	 * taxlane-wp#69 -- spec docs/product/wordpress-plugin-sitewide-defaults.md.
	 * render() delegates straight to TaxLane_Shortcode::render(), so the
	 * site-wide default theme/locale it consults applies identically here
	 * with no widget-specific code -- same confirmation
	 * TaxLaneBlockTest's equivalent test already gives for the block.
	 */
	public function test_render_respects_the_site_wide_default_theme_and_locale_same_as_the_shortcode(): void {
		$GLOBALS['taxlane_wp_test']['options'][ TaxLane_Settings_Page::OPTION_DEFAULT_THEME ]  = 'dark';
		$GLOBALS['taxlane_wp_test']['options'][ TaxLane_Settings_Page::OPTION_DEFAULT_LOCALE ] = 'ha';

		$this->load_widget_class();
		$widget = new TaxLane_Elementor_Widget( array( 'settings' => array( 'calculator_type' => 'paye' ) ) );

		$widget_html    = $widget->render_for_test();
		$shortcode_html = TaxLane_Shortcode::render( array( 'type' => 'paye' ) );

		self::assertSame( $shortcode_html, $widget_html );
		self::assertStringContainsString( 'src="https://taxlane.ng/ha/calculator/paye?embed=1&amp;theme=dark"', $widget_html );
	}

	public function test_unsupported_locale_falls_back_to_english_with_the_same_admin_notice_as_the_shortcode(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['edit_posts'] = true;

		$this->load_widget_class();
		// `lagos-land-use-charge` has no `locales` key at all in this
		// fixture -- same "cache fetched before locale support shipped"
		// case TaxLaneShortcodeTest/TaxLaneBlockTest both exercise.
		$widget = new TaxLane_Elementor_Widget(
			array( 'settings' => array( 'calculator_type' => 'lagos-land-use-charge', 'locale' => 'ha' ) )
		);

		$widget_html    = $widget->render_for_test();
		$shortcode_html = TaxLane_Shortcode::render( array( 'type' => 'lagos-land-use-charge', 'locale' => 'ha' ) );

		self::assertSame( $shortcode_html, $widget_html );
		self::assertStringContainsString( 'src="https://taxlane.ng/calculator/lagos-land-use-charge?embed=1"', $widget_html );
		self::assertStringContainsString( 'isn&#039;t available in locale', $widget_html );
	}

	public function test_unknown_type_shows_the_same_admin_notice_as_the_shortcode_for_a_logged_in_editor(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['edit_posts'] = true;

		$this->load_widget_class();
		$widget = new TaxLane_Elementor_Widget( array( 'settings' => array( 'calculator_type' => 'not-a-real-calculator' ) ) );

		self::assertStringContainsString( 'unknown calculator type', $widget->render_for_test() );
	}

	public function test_invalid_type_renders_nothing_for_a_logged_out_visitor_same_as_the_shortcode(): void {
		$GLOBALS['taxlane_wp_test']['current_user_can']['edit_posts'] = false;

		$this->load_widget_class();
		$widget = new TaxLane_Elementor_Widget( array( 'settings' => array( 'calculator_type' => 'not-a-real-calculator' ) ) );

		self::assertSame( '', $widget->render_for_test() );
	}

	public function test_two_widget_instances_on_one_page_enqueue_the_resize_script_exactly_once(): void {
		$this->load_widget_class();

		( new TaxLane_Elementor_Widget( array( 'settings' => array( 'calculator_type' => 'paye' ) ) ) )->render_for_test();
		( new TaxLane_Elementor_Widget( array( 'settings' => array( 'calculator_type' => 'lagos-land-use-charge' ) ) ) )->render_for_test();

		self::assertCount( 2, $GLOBALS['taxlane_wp_test']['enqueue_script_calls'] );
		self::assertCount( 1, $GLOBALS['taxlane_wp_test']['enqueued_scripts'] );
	}

	public function test_locale_options_for_narrows_to_the_calculators_own_supported_locales(): void {
		$this->load_widget_class();

		self::assertSame(
			array(
				''    => 'Site default',
				'pcm' => 'Pidgin',
				'ha'  => 'Hausa',
				'yo'  => 'Yorùbá',
				'ig'  => 'Igbo',
			),
			TaxLane_Elementor_Widget::locale_options_for( 'paye' )
		);
	}

	public function test_locale_options_for_is_english_only_when_the_catalog_entry_has_no_locales_key(): void {
		$this->load_widget_class();

		self::assertSame(
			array( '' => 'Site default' ),
			TaxLane_Elementor_Widget::locale_options_for( 'lagos-land-use-charge' )
		);
	}

	public function test_locale_options_for_an_unknown_type_defaults_to_english_only(): void {
		$this->load_widget_class();

		self::assertSame(
			array( '' => 'Site default' ),
			TaxLane_Elementor_Widget::locale_options_for( 'not-a-real-calculator' )
		);
	}

	public function test_register_controls_declares_the_four_expected_controls_in_order(): void {
		$this->load_widget_class();

		$widget = new TaxLane_Elementor_Widget();

		self::assertSame(
			array( 'calculator_type', 'theme', 'locale', 'height' ),
			array_keys( $widget->controls )
		);
		self::assertSame( \Elementor\Controls_Manager::SELECT, $widget->controls['calculator_type']['type'] );
		self::assertSame(
			array(
				'paye'                   => 'Nigeria PAYE Calculator 2026 — TaxLane',
				'lagos-land-use-charge'  => 'Lagos Land Use Charge — TaxLane',
			),
			$widget->controls['calculator_type']['options']
		);
		self::assertSame( \Elementor\Controls_Manager::NUMBER, $widget->controls['height']['type'] );
		self::assertSame( TaxLane_Shortcode::DEFAULT_HEIGHT, $widget->controls['height']['default'] );
	}

	public function test_register_hooks_elementor_widgets_register(): void {
		$this->load_widget_class();

		TaxLane_Elementor_Widget::register();

		self::assertArrayHasKey( 'elementor/widgets/register', $GLOBALS['taxlane_wp_test']['actions'] );
		self::assertSame(
			array( 'TaxLane_Elementor_Widget', 'register_widget' ),
			$GLOBALS['taxlane_wp_test']['actions']['elementor/widgets/register'][0]
		);
	}

	public function test_register_widget_registers_an_instance_with_the_widgets_manager(): void {
		$this->load_widget_class();

		$widgets_manager = new \Elementor\Widgets_Manager();
		TaxLane_Elementor_Widget::register_widget( $widgets_manager );

		self::assertCount( 1, $widgets_manager->registered );
		self::assertInstanceOf( TaxLane_Elementor_Widget::class, $widgets_manager->registered[0] );
	}

	/**
	 * taxlane-wp#87 -- get_icon() returns a custom class, not a stock
	 * eicon, so the panel entry can show the Gutenberg block inserter's
	 * own "colored tile" instead of a generic dashicon/stock Elementor
	 * icon.
	 */
	public function test_get_icon_returns_a_custom_class_not_a_stock_eicon(): void {
		$this->load_widget_class();

		self::assertSame( 'taxlane-elementor-icon', ( new TaxLane_Elementor_Widget() )->get_icon() );
	}

	public function test_register_also_hooks_the_icon_style_enqueue(): void {
		$this->load_widget_class();

		TaxLane_Elementor_Widget::register();

		self::assertArrayHasKey( 'elementor/editor/before_enqueue_styles', $GLOBALS['taxlane_wp_test']['actions'] );
		self::assertSame(
			array( 'TaxLane_Elementor_Widget', 'enqueue_icon_style' ),
			$GLOBALS['taxlane_wp_test']['actions']['elementor/editor/before_enqueue_styles'][0]
		);
	}

	/**
	 * The registered inline CSS must target `get_icon()`'s own class and
	 * paint the exact same tile color/bar colors as assets/js/
	 * block-editor.js's `inserterIcon`, so the two surfaces' icons match.
	 */
	public function test_enqueue_icon_style_registers_inline_css_matching_the_block_inserter_tile(): void {
		$this->load_widget_class();

		TaxLane_Elementor_Widget::enqueue_icon_style();

		self::assertArrayHasKey( 'taxlane-elementor-widget-icon', $GLOBALS['taxlane_wp_test']['registered_styles'] );
		self::assertArrayHasKey( 'taxlane-elementor-widget-icon', $GLOBALS['taxlane_wp_test']['enqueued_styles'] );

		$css = $GLOBALS['taxlane_wp_test']['inline_styles']['taxlane-elementor-widget-icon'][0];
		self::assertStringContainsString( '.taxlane-elementor-icon', $css );

		preg_match( '/data:image\/svg\+xml;base64,([a-zA-Z0-9+\/=]+)/', $css, $matches );
		$svg = base64_decode( $matches[1] );
		self::assertStringContainsString( 'fill="#0B8457"', $svg );
		self::assertSame( 3, substr_count( $svg, 'fill="#ffffff"' ) );
		self::assertSame( 2, substr_count( $svg, 'fill-opacity="0.72"' ) );
	}
}
