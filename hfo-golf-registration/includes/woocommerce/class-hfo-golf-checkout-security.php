<?php
/**
 * Protect public WooCommerce checkout submissions with existing HFO reCAPTCHA keys.
 *
 * @package HFO_Golf_Registration
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HFO_Golf_Checkout_Security {
	const ACTION = 'hfo_golf_checkout';
	const TOKEN_HEADER = 'x-hfo-checkout-token';
	const TRAP_HEADER = 'x-hfo-checkout-trap';

	public function register_hooks() {
		add_filter( 'rest_pre_dispatch', array( $this, 'verify_store_checkout' ), 1, 3 );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'verify_classic_checkout' ), 1, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_checkout_assets' ) );
	}

	/**
	 * Guard actual payment submissions; non-payment cart reads and checkout edits remain untouched.
	 */
	public static function is_store_checkout( $method, $route ) {
		return 'POST' === strtoupper( $method ) && 1 === preg_match( '#^/wc/store(?:/v[0-9]+)?/checkout(?:/[0-9]+)?/?$#iD', $route );
	}

	public function verify_store_checkout( $result, $server, $request ) {
		if ( null !== $result || ! self::is_store_checkout( $request->get_method(), $request->get_route() ) ) {
			return $result;
		}

		$token = $request->get_header( self::TOKEN_HEADER );
		$trap  = $request->get_header( self::TRAP_HEADER );
		if ( 'empty' !== $trap || ! is_string( $token ) || '' === $token ) {
			return new WP_Error( 'hfo_checkout_verification_failed', __( 'Security verification failed. Please refresh the checkout and try again.', 'hfo-golf-registration' ), array( 'status' => 403 ) );
		}

		$verified = HFO_Golf_Registration_Form_Shortcode::check_anti_spam(
			array(
				HFO_Golf_Registration_Form_Shortcode::RECAPTCHA_TOKEN_FIELD => wp_slash( $token ),
				HFO_Golf_Registration_Form_Shortcode::HONEYPOT_FIELD => '',
			),
			self::ACTION
		);
		if ( is_wp_error( $verified ) ) {
			return new WP_Error( 'hfo_checkout_verification_failed', $verified->get_error_message(), array( 'status' => 403 ) );
		}

		return $result;
	}

	public function verify_classic_checkout( $data, $errors ) {
		$verified = HFO_Golf_Registration_Form_Shortcode::check_anti_spam( $_POST, self::ACTION );
		if ( is_wp_error( $verified ) ) {
			$errors->add( 'hfo_checkout_verification_failed', $verified->get_error_message() );
		}
	}

	public function enqueue_checkout_assets() {
		if ( ! function_exists( 'is_checkout' ) || ! ( is_checkout() || is_cart() || is_product() ) ) {
			return;
		}
		$site_key = trim( (string) get_option( HFO_Golf_Registration_Form_Shortcode::RECAPTCHA_SITE_KEY_OPTION, '' ) );
		HFO_Golf_Registration_Form_Shortcode::enqueue_recaptcha_assets();
		wp_enqueue_script(
			'hfo-golf-checkout-security',
			plugins_url( 'assets/js/hfo-golf-checkout-security.js', HFO_GOLF_REGISTRATION_FILE ),
			array( 'wp-api-fetch', 'jquery', 'hfo-golf-registration-recaptcha-submit' ),
			HFO_GOLF_REGISTRATION_VERSION,
			true
		);
		wp_localize_script( 'hfo-golf-checkout-security', 'HFOGolfCheckoutSecurity', array(
			'siteKey' => $site_key,
			'action' => self::ACTION,
			'tokenField' => HFO_Golf_Registration_Form_Shortcode::RECAPTCHA_TOKEN_FIELD,
			'trapField' => HFO_Golf_Registration_Form_Shortcode::HONEYPOT_FIELD,
			'errorMessage' => __( 'Security verification failed. Please refresh the checkout and try again.', 'hfo-golf-registration' ),
		) );
	}
}
