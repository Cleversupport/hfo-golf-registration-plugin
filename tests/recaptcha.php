<?php
// Standalone WordPress API stubs. No real Google calls or database writes.
define( 'ABSPATH', __DIR__ );
class WP_Error {
	private $message;
	public function __construct( $code, $message ) { $this->message = $message; }
	public function get_error_message() { return $this->message; }
}
function __( $message, $domain = '' ) { return $message; }
function esc_html( $message ) { return $message; }
function esc_html__( $message, $domain = '' ) { return $message; }
function wp_die( $message, $title = '', $args = array() ) { throw new RuntimeException( $message ); }
function wp_unslash( $value ) { return is_array( $value ) ? array_map( 'wp_unslash', $value ) : stripslashes( $value ); }
function sanitize_text_field( $value ) { return trim( $value ); }
function wp_verify_nonce( $nonce, $action ) { return 'test-nonce' === $nonce; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function get_option( $key, $default = false ) { return $GLOBALS['options'][$key] ?? $default; }
function wp_remote_post( $url, $args ) {
	$GLOBALS['calls']++;
	if ( $url !== 'https://www.google.com/recaptcha/api/siteverify' || $args['body']['secret'] !== 'test-secret' || $args['body']['response'] !== 'test-token' ) {
		throw new LogicException( 'Unexpected verification request' );
	}
	return $GLOBALS['response'];
}
function wp_remote_retrieve_body( $response ) { return $response['body']; }
function wp_remote_retrieve_response_code( $response ) { return $response['code']; }
function home_url( $path = '' ) { return 'https://example.test' . $path; }
function wp_parse_url( $url, $component ) { return parse_url( $url, $component ); }
function wp_insert_post( $data, $error = false ) { throw new LogicException( 'Unexpected registration write' ); }
class JetFormBuilderTestPlugin {}
class_alias( 'JetFormBuilderTestPlugin', 'Jet_Form_Builder\\Plugin' );
require __DIR__ . '/../hfo-golf-registration/includes/frontend/class-hfo-golf-registration-form-shortcode.php';
require __DIR__ . '/../hfo-golf-registration/includes/class-hfo-golf-registration-frontend.php';
require __DIR__ . '/../hfo-golf-registration/includes/class-hfo-golf-registration-jetformbuilder.php';

$c = 'HFO_Golf_Registration_Form_Shortcode';
$base_options = array( $c::RECAPTCHA_SITE_KEY_OPTION => 'test-site', $c::RECAPTCHA_SECRET_KEY_OPTION => 'test-secret', $c::RECAPTCHA_MINIMUM_SCORE_OPTION => '0.5' );
$base = array( $c::HONEYPOT_FIELD => '', $c::RECAPTCHA_TOKEN_FIELD => 'test-token' );
$good = array( 'success' => true, 'action' => $c::RECAPTCHA_ACTION, 'hostname' => 'example.test', 'score' => 0.8 );
function check_case( $name, $request, $body, $expected, $options = null, $code = 200, $calls = 1 ) {
	$GLOBALS['options'] = $options ?? $GLOBALS['base_options'];
	$GLOBALS['response'] = $body instanceof WP_Error ? $body : array( 'code' => $code, 'body' => is_array( $body ) ? json_encode( $body ) : $body );
	$GLOBALS['calls'] = 0;
	$result = HFO_Golf_Registration_Form_Shortcode::check_anti_spam( $request );
	if ( ( true === $result ) !== $expected || $calls !== $GLOBALS['calls'] ) {
		throw new RuntimeException( 'Failed: ' . $name );
	}
	echo "PASS: $name\n";
}
check_case( 'valid token', $base, $good, true );
check_case( 'www alias', $base, array_replace( $good, array( 'hostname' => 'www.example.test' ) ), true );
check_case( 'missing honeypot', array( $c::RECAPTCHA_TOKEN_FIELD => 'test-token' ), $good, false, null, 200, 0 );
check_case( 'honeypot filled', array_replace( $base, array( $c::HONEYPOT_FIELD => 'bot' ) ), $good, false, null, 200, 0 );
check_case( 'honeypot array', array_replace( $base, array( $c::HONEYPOT_FIELD => array() ) ), $good, false, null, 200, 0 );
check_case( 'missing token', array( $c::HONEYPOT_FIELD => '' ), $good, false, null, 200, 0 );
check_case( 'array token', array_replace( $base, array( $c::RECAPTCHA_TOKEN_FIELD => array() ) ), $good, false, null, 200, 0 );
check_case( 'missing keys', $base, $good, false, array(), 200, 0 );
check_case( 'network error', $base, new WP_Error( 'network', 'error' ), false );
check_case( 'HTTP error', $base, $good, false, null, 500 );
check_case( 'malformed JSON', $base, 'invalid', false );
check_case( 'invalid or replayed token', $base, array( 'success' => false, 'error-codes' => array( 'timeout-or-duplicate' ) ), false );
check_case( 'nonboolean success', $base, array_replace( $good, array( 'success' => 'true' ) ), false );
check_case( 'incorrect action', $base, array_replace( $good, array( 'action' => 'other' ) ), false );
check_case( 'foreign hostname', $base, array_replace( $good, array( 'hostname' => 'example.test.other.test' ) ), false );
check_case( 'low score', $base, array_replace( $good, array( 'score' => 0.1 ) ), false );
check_case( 'missing score even at threshold zero', $base, array_diff_key( $good, array( 'score' => 0 ) ), false, array_replace( $base_options, array( $c::RECAPTCHA_MINIMUM_SCORE_OPTION => 0 ) ) );
check_case( 'malformed score', $base, array_replace( $good, array( 'score' => '0.9' ) ), false );
check_case( 'invalid configured threshold defaults to 0.5', $base, array_replace( $good, array( 'score' => 0.1 ) ), false, array_replace( $base_options, array( $c::RECAPTCHA_MINIMUM_SCORE_OPTION => 'invalid' ) ) );

$GLOBALS['options'] = $base_options;
foreach ( array( new HFO_Golf_Registration_Form_Shortcode(), new HFO_Golf_Registration_Frontend(), new HFO_Golf_Registration_JetFormBuilder() ) as $intake ) {
	// Valid nonce/flag but no anti-spam fields. Stop before event lookup and database writes.
	$_POST = array( 'hfo_golf_registration_form' => '1' );
	if ( $intake instanceof HFO_Golf_Registration_JetFormBuilder ) {
		$callback = function () use ( $intake ) { $intake->maybe_process_submission( null ); };
	} else {
		$_POST[ $intake::NONCE_NAME ] = 'test-nonce';
		$callback = array( $intake, 'handle_submission' );
	}
	try {
		$callback();
		throw new LogicException( 'Intake did not reject: ' . get_class( $intake ) );
	} catch ( Exception $error ) {
		if ( 'Verification failed. Please try again.' !== $error->getMessage() ) {
			throw $error;
		}
		echo 'PASS: blocked intake ' . get_class( $intake ) . "\n";
	}
}

function wp_slash( $value ) { return addslashes( $value ); }
require __DIR__ . '/../hfo-golf-registration/includes/woocommerce/class-hfo-golf-checkout-security.php';
class CheckoutRequestStub {
	private $method;
	private $route;
	private $headers;
	public function __construct( $method, $route, $headers = array() ) { $this->method = $method; $this->route = $route; $this->headers = $headers; }
	public function get_method() { return $this->method; }
	public function get_route() { return $this->route; }
	public function get_header( $name ) { return $this->headers[$name] ?? ''; }
}
class CheckoutErrorsStub {
	public $count = 0;
	public function add( $code, $message ) { $this->count++; }
}
$guard = new HFO_Golf_Checkout_Security();
$checkout_good = array_replace( $good, array( 'action' => HFO_Golf_Checkout_Security::ACTION ) );
$headers = array( HFO_Golf_Checkout_Security::TOKEN_HEADER => 'test-token', HFO_Golf_Checkout_Security::TRAP_HEADER => 'empty' );
function checkout_case( $name, $method, $route, $headers, $body, $blocked, $calls ) {
	$GLOBALS['response'] = array( 'code' => 200, 'body' => json_encode( $body ) );
	$GLOBALS['calls'] = 0;
	$result = $GLOBALS['guard']->verify_store_checkout( null, null, new CheckoutRequestStub( $method, $route, $headers ) );
	if ( $blocked !== is_wp_error( $result ) || $calls !== $GLOBALS['calls'] ) {
		throw new RuntimeException( 'Failed: ' . $name );
	}
	echo "PASS: $name\n";
}
checkout_case( 'checkout GET unchanged', 'GET', '/wc/store/v1/checkout', array(), $checkout_good, false, 0 );
checkout_case( 'checkout PUT unchanged', 'PUT', '/wc/store/v1/checkout', array(), $checkout_good, false, 0 );
checkout_case( 'cart POST unchanged', 'POST', '/wc/store/v1/cart/add-item', array(), $checkout_good, false, 0 );
checkout_case( 'payment POST missing proof blocked', 'POST', '/wc/store/v1/checkout', array(), $checkout_good, true, 0 );
checkout_case( 'existing order POST missing proof blocked', 'POST', '/wc/store/v1/checkout/123', array(), $checkout_good, true, 0 );
checkout_case( 'honeypot filled blocked', 'POST', '/wc/store/v1/checkout', array_replace( $headers, array( 'x-hfo-checkout-trap' => 'filled' ) ), $checkout_good, true, 0 );
checkout_case( 'registration action cannot authorize checkout', 'POST', '/wc/store/v1/checkout', $headers, $good, true, 1 );
checkout_case( 'validated checkout POST allowed', 'POST', '/wc/store/v1/checkout', $headers, $checkout_good, false, 1 );
checkout_case( 'verified order payment allowed', 'POST', '/wc/store/v1/checkout/123', $headers, $checkout_good, false, 1 );
checkout_case( 'low score checkout blocked', 'POST', '/wc/store/v1/checkout', $headers, array_replace( $checkout_good, array( 'score' => 0.1 ) ), true, 1 );
$_POST = array();
$errors = new CheckoutErrorsStub();
$guard->verify_classic_checkout( array(), $errors );
if ( 1 !== $errors->count ) throw new RuntimeException( 'Classic checkout did not reject missing token' );
echo "PASS: classic checkout missing token blocked\n";
