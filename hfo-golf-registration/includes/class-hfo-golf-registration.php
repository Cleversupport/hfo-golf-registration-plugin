<?php
/**
 * Main plugin bootstrap.
 *
 * @package HFO_Golf_Registration
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers plugin hooks.
 */
class HFO_Golf_Registration {

	/**
	 * Registers WordPress hooks used by the plugin.
	 *
	 * @return void
	 */
	public function run() {
		add_action( 'init', array( $this, 'register_post_types' ) );

		$event_meta_boxes = new HFO_Golf_Event_Meta_Boxes();
		$event_meta_boxes->register_hooks();

		$registration_meta_boxes = new HFO_Golf_Registration_Meta_Boxes();
		$registration_meta_boxes->register_hooks();

		$settings = new HFO_Golf_Registration_Settings();
		$settings->register_hooks();

		$github_updater = new HFO_Golf_Registration_GitHub_Updater();
		$github_updater->register_hooks();

		$checkout_handler = new HFO_Golf_Registration_Checkout_Handler();
		$checkout_handler->register_hooks();

		$checkout_security = new HFO_Golf_Checkout_Security();
		$checkout_security->register_hooks();

		$frontend = new HFO_Golf_Registration_Frontend();
		$frontend->register_hooks();

		$form_shortcode = new HFO_Golf_Registration_Form_Shortcode();
		$form_shortcode->register_hooks();

		$meal_coupon_manager_shortcode = new HFO_Golf_Meal_Coupon_Manager_Shortcode();
		$meal_coupon_manager_shortcode->register_hooks();

		$registration_lookup_shortcode = new HFO_Golf_Registration_Lookup_Shortcode();
		$registration_lookup_shortcode->register_hooks();

		$reports_dashboard_shortcode = new HFO_Golf_Reports_Dashboard_Shortcode( $registration_lookup_shortcode );
		$reports_dashboard_shortcode->register_hooks();

		$my_account = new HFO_Golf_My_Account( $registration_lookup_shortcode );
		$my_account->register_hooks();

		$jetformbuilder = new HFO_Golf_Registration_JetFormBuilder();
		$jetformbuilder->register_hooks();
	}

	/**
	 * Registers the plugin custom post types.
	 *
	 * @return void
	 */
	public function register_post_types() {
		HFO_Golf_Event_Post_Type::register();
		HFO_Golf_Registration_Post_Type::register();
	}
}
