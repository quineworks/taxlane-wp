<?php
/**
 * Minimal stand-ins for the WordPress functions includes/*.php calls,
 * just enough to unit-test this plugin's own logic without pulling in a
 * full WordPress install (mirrors sdk-php/tests/CurlStub.php's role for
 * that package's curl calls). State each stub reads/writes lives in
 * $GLOBALS['taxlane_wp_test'] so every test starts clean via reset().
 *
 * These are deliberately not faithful reimplementations of WordPress --
 * only of the exact behavior this plugin's code depends on.
 */

class WP_Error {
	private $code;
	private $message;

	public function __construct( $code = '', $message = '' ) {
		$this->code    = $code;
		$this->message = $message;
	}

	public function get_error_code() {
		return $this->code;
	}

	public function get_error_message() {
		return $this->message;
	}
}

/** Thrown by the wp_die() stub so a "no permission" path is catchable in a test instead of killing the process the way the real wp_die() would. */
class WP_Die_Exception extends \RuntimeException {}

function taxlane_wp_test_reset() {
	$GLOBALS['taxlane_wp_test'] = array(
		'options'              => array(),
		'transients'           => array(),
		'current_user_can'     => array(),
		'enqueued_scripts'     => array(),
		'enqueue_script_calls' => array(),
		'enqueued_styles'      => array(),
		'scheduled'            => array(),
		'redirected_to'        => null,
		'http_response'        => null,
		'registered_scripts'   => array(),
		'registered_styles'    => array(),
		'localized_scripts'    => array(),
		'registered_blocks'    => array(),
		'registered_embed_handlers' => array(),
		'registered_pattern_categories' => array(),
		'registered_patterns'  => array(),
		'filters'              => array(),
		'pll_current_language' => '',
	);
}
taxlane_wp_test_reset();

function get_option( $key, $default = false ) {
	$options = $GLOBALS['taxlane_wp_test']['options'];
	return array_key_exists( $key, $options ) ? $options[ $key ] : $default;
}

function update_option( $key, $value, $autoload = null ) {
	$GLOBALS['taxlane_wp_test']['options'][ $key ] = $value;
	return true;
}

function get_transient( $key ) {
	$transients = $GLOBALS['taxlane_wp_test']['transients'];
	return isset( $transients[ $key ] ) ? $transients[ $key ] : false;
}

function set_transient( $key, $value, $expiration = 0 ) {
	$GLOBALS['taxlane_wp_test']['transients'][ $key ] = $value;
	return true;
}

function delete_transient( $key ) {
	unset( $GLOBALS['taxlane_wp_test']['transients'][ $key ] );
	return true;
}

function current_user_can( $capability ) {
	$caps = $GLOBALS['taxlane_wp_test']['current_user_can'];
	return ! empty( $caps[ $capability ] );
}

function is_wp_error( $thing ) {
	return $thing instanceof WP_Error;
}

/** Configured per-test via $GLOBALS['taxlane_wp_test']['http_response'] = callable|array|WP_Error. */
function wp_remote_get( $url, $args = array() ) {
	$response = $GLOBALS['taxlane_wp_test']['http_response'];
	if ( is_callable( $response ) ) {
		return $response( $url, $args );
	}
	if ( null === $response ) {
		return new WP_Error( 'http_request_failed', 'No stub HTTP response configured for this test.' );
	}
	return $response;
}

function wp_remote_retrieve_body( $response ) {
	return is_array( $response ) && isset( $response['body'] ) ? $response['body'] : '';
}

function wp_remote_retrieve_response_code( $response ) {
	return is_array( $response ) && isset( $response['response']['code'] ) ? $response['response']['code'] : 0;
}

function sanitize_key( $key ) {
	$key = strtolower( (string) $key );
	return preg_replace( '/[^a-z0-9_\-]/', '', $key );
}

function absint( $value ) {
	return abs( (int) $value );
}

function esc_url( $url ) {
	return htmlspecialchars( (string) $url, ENT_QUOTES );
}

function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES );
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES );
}

/**
 * Real wp_kses() strips anything outside $allowed_html; every caller in
 * this plugin only ever passes it markup that is already within its own
 * declared allowed_html() shape (TaxLane_Shortcode::render()'s own
 * esc_url()/esc_attr()/esc_html()-escaped output), so a pass-through stub
 * is accurate for this test suite's purposes.
 */
function wp_kses( $content, $allowed_html, $allowed_protocols = array() ) {
	return (string) $content;
}

function esc_html_e( $text, $domain = null ) {
	echo esc_html( __( $text, $domain ) );
}

function esc_attr_e( $text, $domain = null ) {
	echo esc_attr( __( $text, $domain ) );
}

function esc_html__( $text, $domain = null ) {
	return esc_html( __( $text, $domain ) );
}

function __( $text, $domain = null ) {
	return $text;
}

function shortcode_atts( $pairs, $atts, $shortcode = '' ) {
	$atts = (array) $atts;
	$out  = array();
	foreach ( $pairs as $name => $default ) {
		$out[ $name ] = array_key_exists( $name, $atts ) ? $atts[ $name ] : $default;
	}
	return $out;
}

function add_shortcode( $tag, $callback ) {
	$GLOBALS['taxlane_wp_test']['shortcodes'][ $tag ] = $callback;
}

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['taxlane_wp_test']['actions'][ $hook ][] = $callback;
}

function wp_enqueue_script( $handle, $src = '', $deps = array(), $ver = false, $in_footer = false ) {
	$GLOBALS['taxlane_wp_test']['enqueued_scripts'][ $handle ] = compact( 'src', 'deps', 'ver', 'in_footer' );
	$GLOBALS['taxlane_wp_test']['enqueue_script_calls'][]      = $handle;
}

function wp_enqueue_style( $handle, $src = '', $deps = array(), $ver = false ) {
	$GLOBALS['taxlane_wp_test']['enqueued_styles'][ $handle ] = compact( 'src', 'deps', 'ver' );
}

function plugin_dir_path( $file ) {
	return rtrim( dirname( $file ), '/' ) . '/';
}

function plugin_dir_url( $file ) {
	return 'http://example.test/wp-content/plugins/taxlane-calculators/';
}

function register_activation_hook( $file, $callback ) {
	$GLOBALS['taxlane_wp_test']['activation_hook'] = $callback;
}

function register_deactivation_hook( $file, $callback ) {
	$GLOBALS['taxlane_wp_test']['deactivation_hook'] = $callback;
}

function wp_next_scheduled( $hook ) {
	$scheduled = $GLOBALS['taxlane_wp_test']['scheduled'];
	return isset( $scheduled[ $hook ] ) ? $scheduled[ $hook ] : false;
}

function wp_schedule_event( $timestamp, $recurrence, $hook ) {
	$GLOBALS['taxlane_wp_test']['scheduled'][ $hook ] = $timestamp;
	return true;
}

function wp_clear_scheduled_hook( $hook ) {
	unset( $GLOBALS['taxlane_wp_test']['scheduled'][ $hook ] );
	return true;
}

function add_options_page( $page_title, $menu_title, $capability, $menu_slug, $callback ) {
	$GLOBALS['taxlane_wp_test']['options_page'] = compact( 'page_title', 'menu_title', 'capability', 'menu_slug' );
	return $menu_slug;
}

function admin_url( $path = '' ) {
	return 'http://example.test/wp-admin/' . $path;
}

function add_query_arg( $args, $url ) {
	$separator = ( false === strpos( $url, '?' ) ) ? '?' : '&';
	return $url . $separator . http_build_query( $args );
}

function wp_nonce_field( $action = -1, $name = '_wpnonce', $referer = true, $echo = true ) {
	$field = '<input type="hidden" name="' . esc_attr( $name ) . '" value="stub-nonce" />';
	if ( $echo ) {
		echo $field;
	}
	return $field;
}

function check_admin_referer( $action = -1, $query_arg = '_wpnonce' ) {
	return true;
}

function wp_safe_redirect( $location, $status = 302 ) {
	$GLOBALS['taxlane_wp_test']['redirected_to'] = $location;
	return true;
}

function wp_die( $message = '' ) {
	throw new WP_Die_Exception( is_string( $message ) ? $message : 'wp_die' );
}

function submit_button( $text = 'Save Changes', $type = 'primary', $name = 'submit', $wrap = true, $other_attributes = null ) {
	echo '<button type="submit" name="' . esc_attr( $name ) . '">' . esc_html( $text ) . '</button>';
}

function wp_unslash( $value ) {
	return is_array( $value ) ? array_map( 'wp_unslash', $value ) : stripslashes( (string) $value );
}

function selected( $selected, $current = true, $echo = true ) {
	$result = ( (string) $selected === (string) $current ) ? ' selected="selected"' : '';
	if ( $echo ) {
		echo $result;
	}
	return $result;
}

function wp_parse_args( $args, $defaults = array() ) {
	if ( is_object( $args ) ) {
		$args = get_object_vars( $args );
	} elseif ( ! is_array( $args ) ) {
		$args = array();
	}
	return array_merge( $defaults, $args );
}

function wp_json_encode( $data ) {
	return json_encode( $data );
}

function wp_register_script( $handle, $src = '', $deps = array(), $ver = false, $args = array() ) {
	$GLOBALS['taxlane_wp_test']['registered_scripts'][ $handle ] = compact( 'src', 'deps', 'ver', 'args' );
	return true;
}

function wp_register_style( $handle, $src = '', $deps = array(), $ver = false ) {
	$GLOBALS['taxlane_wp_test']['registered_styles'][ $handle ] = compact( 'src', 'deps', 'ver' );
	return true;
}

function wp_add_inline_style( $handle, $data ) {
	$GLOBALS['taxlane_wp_test']['inline_styles'][ $handle ][] = $data;
	return true;
}

function wp_localize_script( $handle, $object_name, $l10n ) {
	$GLOBALS['taxlane_wp_test']['localized_scripts'][ $handle ][ $object_name ] = $l10n;
	return true;
}

function register_block_type( $block_type, $args = array() ) {
	$GLOBALS['taxlane_wp_test']['registered_blocks'][] = compact( 'block_type', 'args' );
	return true;
}

function register_block_pattern_category( $pattern_category_name, $pattern_category_properties = array() ) {
	$GLOBALS['taxlane_wp_test']['registered_pattern_categories'][ $pattern_category_name ] = $pattern_category_properties;
	return true;
}

function register_block_pattern( $pattern_name, $pattern_properties ) {
	$GLOBALS['taxlane_wp_test']['registered_patterns'][ $pattern_name ] = $pattern_properties;
	return true;
}

function wp_embed_register_handler( $id, $regex, $callback, $priority = 95 ) {
	$GLOBALS['taxlane_wp_test']['registered_embed_handlers'][ $id ] = compact( 'regex', 'callback', 'priority' );
	return true;
}

/** Used by TaxLane_Multilingual::current_page_locale() to read WPML's `wpml_current_language` filter. */
function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['taxlane_wp_test']['filters'][ $hook ][] = $callback;
}

function apply_filters( $hook, $value ) {
	foreach ( $GLOBALS['taxlane_wp_test']['filters'][ $hook ] ?? array() as $callback ) {
		$value = call_user_func( $callback, $value );
	}
	return $value;
}
