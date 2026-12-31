<?php
/**
 * Frontend multi-step golf registration form shortcode.
 *
 * @package HFO_Golf_Registration
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and processes the [hfo_golf_registration_form] shortcode.
 */
class HFO_Golf_Registration_Form_Shortcode {

	/**
	 * Admin-post action used by the frontend form.
	 *
	 * @var string
	 */
	const ACTION = 'hfo_golf_registration_form_submit';

	/**
	 * Nonce action used by the frontend form.
	 *
	 * @var string
	 */
	const NONCE_ACTION = 'hfo_golf_registration_form_submit';

	/**
	 * Nonce field used by the frontend form.
	 *
	 * @var string
	 */
	const NONCE_NAME = 'hfo_golf_registration_form_nonce';

	/**
	 * Option key for custom frontend CSS.
	 *
	 * @var string
	 */
	const CUSTOM_FRONTEND_CSS_OPTION = 'hfo_golf_registration_custom_frontend_css';

	const RECAPTCHA_SITE_KEY_OPTION = 'hfo_golf_registration_recaptcha_site_key';
	const RECAPTCHA_SECRET_KEY_OPTION = 'hfo_golf_registration_recaptcha_secret_key';
	const RECAPTCHA_MINIMUM_SCORE_OPTION = 'hfo_golf_registration_recaptcha_minimum_score';
	const RECAPTCHA_ACTION = 'hfo_golf_registration_submit';
	const RECAPTCHA_TOKEN_FIELD = 'hfo_golf_registration_recaptcha_token';
	const HONEYPOT_FIELD = 'hfo_golf_registration_website';

	/**
	 * Registers WordPress hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_shortcode( 'hfo_golf_registration_form', array( $this, 'render_shortcode' ) );
		add_shortcode( 'hfo_golf_event_details', array( $this, 'render_event_details_shortcode' ) );
		add_shortcode( 'hfo_golf_event_pricing', array( $this, 'render_event_pricing_shortcode' ) );
		add_shortcode( 'hfo_golf_event_schedule', array( $this, 'render_event_schedule_shortcode' ) );
		add_action( 'admin_post_nopriv_' . self::ACTION, array( $this, 'handle_submission' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle_submission' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Renders the multi-step registration form.
	 *
	 * @param array<string,mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'event_id' => 0,
			),
			$atts,
			'hfo_golf_registration_form'
		);

		$event_id = absint( $atts['event_id'] );

		if ( ! $this->get_valid_open_event( $event_id ) ) {
			return '<p class="hfo-golf-registration-message">' . esc_html__( 'Registration is not currently available for this event.', 'hfo-golf-registration' ) . '</p>';
		}

		$redirect_to = get_permalink();
		if ( ! $redirect_to ) {
			$redirect_to = home_url( '/' );
		}

		ob_start();
		$this->enqueue_assets( true );

		$recaptcha_site_key = trim( (string) get_option( self::RECAPTCHA_SITE_KEY_OPTION, '' ) );
		?>
		<form class="hfo-golf-registration-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-hfo-golf-registration-form data-recaptcha-site-key="<?php echo esc_attr( $recaptcha_site_key ); ?>" data-recaptcha-action="<?php echo esc_attr( self::RECAPTCHA_ACTION ); ?>" data-golf-price="<?php echo esc_attr( $this->get_event_price( $event_id, 'golf_price' ) ); ?>" data-lunch-price="<?php echo esc_attr( $this->get_event_price( $event_id, 'lunch_price' ) ); ?>" data-dinner-price="<?php echo esc_attr( $this->get_event_price( $event_id, 'dinner_price' ) ); ?>" data-platinum-sponsor-price="<?php echo esc_attr( $this->get_event_price( $event_id, 'platinum_sponsor_price' ) ); ?>" data-gold-sponsor-price="<?php echo esc_attr( $this->get_event_price( $event_id, 'gold_sponsor_price' ) ); ?>" data-silver-sponsor-price="<?php echo esc_attr( $this->get_event_price( $event_id, 'silver_sponsor_price' ) ); ?>" data-tee-sponsor-price="<?php echo esc_attr( $this->get_event_price( $event_id, 'tee_sponsor_price' ) ); ?>" novalidate>
			<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>" />
			<input type="hidden" name="event_id" value="<?php echo esc_attr( $event_id ); ?>" />
			<input type="hidden" name="related_event" value="<?php echo esc_attr( $event_id ); ?>" />
			<input type="hidden" name="redirect_to" value="<?php echo esc_url( $redirect_to ); ?>" />
			<input type="hidden" name="<?php echo esc_attr( self::RECAPTCHA_TOKEN_FIELD ); ?>" value="" data-hfo-golf-registration-recaptcha-token />
			<div style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden;" aria-hidden="true">
				<label for="<?php echo esc_attr( self::HONEYPOT_FIELD ); ?>"><?php esc_html_e( 'Website', 'hfo-golf-registration' ); ?></label>
				<input id="<?php echo esc_attr( self::HONEYPOT_FIELD ); ?>" type="text" name="<?php echo esc_attr( self::HONEYPOT_FIELD ); ?>" value="" tabindex="-1" autocomplete="off" aria-hidden="true" />
			</div>
			<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>

			<?php $this->render_step_header(); ?>

			<section class="hfo-golf-registration-step" data-hfo-golf-registration-step data-step-key="registration_type">
				<h3><?php esc_html_e( 'Step 1: Registration Type', 'hfo-golf-registration' ); ?></h3>
				<?php
				$this->render_select_field(
					'registration_type',
					esc_html__( 'Registration Type', 'hfo-golf-registration' ),
					array(
						'team'              => esc_html__( 'Team Registration', 'hfo-golf-registration' ),
						'individual'        => esc_html__( 'Individual Player Registration', 'hfo-golf-registration' ),
						'additional_guests' => esc_html__( 'Guest Meal Registration', 'hfo-golf-registration' ),
						'sponsor_only'      => esc_html__( 'Sponsor Registration', 'hfo-golf-registration' ),
					),
					true
				);
				?>
			</section>

			<section class="hfo-golf-registration-step" data-hfo-golf-registration-step data-step-key="main_contact" hidden>
				<h3><?php esc_html_e( 'Step 2: Main Contact', 'hfo-golf-registration' ); ?></h3>
				<?php $this->render_text_field( 'main_contact_name', esc_html__( 'Name', 'hfo-golf-registration' ), true ); ?>
				<?php $this->render_email_field( 'main_contact_email', esc_html__( 'Email', 'hfo-golf-registration' ), true ); ?>
				<?php $this->render_text_field( 'main_contact_phone', esc_html__( 'Phone', 'hfo-golf-registration' ) ); ?>
				<?php $this->render_text_field( 'main_contact_address', esc_html__( 'Address', 'hfo-golf-registration' ) ); ?>
				<?php $this->render_text_field( 'main_contact_city', esc_html__( 'City', 'hfo-golf-registration' ) ); ?>
				<?php $this->render_state_select_field( 'main_contact_state', esc_html__( 'State', 'hfo-golf-registration' ) ); ?>
				<?php $this->render_text_field( 'main_contact_zip', esc_html__( 'ZIP', 'hfo-golf-registration' ) ); ?>
				<div data-team-only hidden>
					<?php $this->render_text_field( 'hfo_golf_team_name', esc_html__( 'Team Name', 'hfo-golf-registration' ) ); ?>
				</div>
			</section>

			<section class="hfo-golf-registration-step" data-hfo-golf-registration-step data-step-key="captain" hidden>
				<h3 data-participant-title data-team-label="<?php esc_attr_e( 'Step 3: Captain / Player 1', 'hfo-golf-registration' ); ?>" data-individual-label="<?php esc_attr_e( 'Step 2: Player 1', 'hfo-golf-registration' ); ?>"><?php esc_html_e( 'Step 3: Captain / Player 1', 'hfo-golf-registration' ); ?></h3>
				<?php $this->render_participant_fields( 'captain', esc_html__( 'Captain / Player 1', 'hfo-golf-registration' ) ); ?>
			</section>

			<section class="hfo-golf-registration-step" data-hfo-golf-registration-step data-step-key="member_2" hidden>
				<h3><?php esc_html_e( 'Step 4: Member #2', 'hfo-golf-registration' ); ?></h3>
				<?php $this->render_participant_fields( 'member_2', esc_html__( 'Member #2', 'hfo-golf-registration' ) ); ?>
			</section>

			<section class="hfo-golf-registration-step" data-hfo-golf-registration-step data-step-key="member_3" hidden>
				<h3><?php esc_html_e( 'Step 5: Member #3', 'hfo-golf-registration' ); ?></h3>
				<?php $this->render_participant_fields( 'member_3', esc_html__( 'Member #3', 'hfo-golf-registration' ) ); ?>
			</section>

			<section class="hfo-golf-registration-step" data-hfo-golf-registration-step data-step-key="member_4" hidden>
				<h3><?php esc_html_e( 'Step 6: Member #4', 'hfo-golf-registration' ); ?></h3>
				<?php $this->render_participant_fields( 'member_4', esc_html__( 'Member #4', 'hfo-golf-registration' ) ); ?>
			</section>

			<section class="hfo-golf-registration-step" data-hfo-golf-registration-step data-step-key="additional_guests" hidden>
				<h3><?php esc_html_e( 'Step 7: Additional Guests', 'hfo-golf-registration' ); ?></h3>
				<?php $this->render_number_field( 'additional_lunch_count', esc_html__( 'Additional Lunch Count', 'hfo-golf-registration' ) ); ?>
				<?php $this->render_number_field( 'additional_dinner_count', esc_html__( 'Additional Dinner Count', 'hfo-golf-registration' ) ); ?>
				<div data-hfo-golf-guest-names hidden>
					<?php $this->render_textarea_field( 'hfo_golf_guest_names', esc_html__( 'Guest Name(s)', 'hfo-golf-registration' ), esc_html__( 'Enter one guest name per line or separate names with commas.', 'hfo-golf-registration' ) ); ?>
				</div>
			</section>

			<section class="hfo-golf-registration-step" data-hfo-golf-registration-step data-step-key="sponsorship" hidden>
				<h3><?php esc_html_e( 'Step 8: Sponsorship', 'hfo-golf-registration' ); ?></h3>
				<?php
				$this->render_select_field(
					'sponsorship_level',
					esc_html__( 'Sponsorship Level', 'hfo-golf-registration' ),
					array(
						''         => esc_html__( 'None', 'hfo-golf-registration' ),
						'platinum' => esc_html__( 'Platinum Sponsor', 'hfo-golf-registration' ),
						'gold'     => esc_html__( 'Gold Sponsor', 'hfo-golf-registration' ),
						'silver'   => esc_html__( 'Silver Sponsor', 'hfo-golf-registration' ),
					)
				);
				?>
				<?php $this->render_checkbox_field( 'tee_sponsor_selected', esc_html__( 'Add Tee Sponsor', 'hfo-golf-registration' ) ); ?>
				<div data-hfo-golf-sponsor-fields hidden>
					<?php $this->render_text_field( 'sponsor_program_name', esc_html__( 'Sponsor Name', 'hfo-golf-registration' ) ); ?>
					<?php $this->render_text_field( 'sponsor_contact_name', esc_html__( 'Sponsor Contact Name', 'hfo-golf-registration' ) ); ?>
					<?php $this->render_email_field( 'sponsor_email', esc_html__( 'Sponsor Email', 'hfo-golf-registration' ) ); ?>
					<?php $this->render_text_field( 'sponsor_phone', esc_html__( 'Sponsor Phone', 'hfo-golf-registration' ) ); ?>
					<?php $this->render_text_field( 'sponsor_address', esc_html__( 'Sponsor Address', 'hfo-golf-registration' ) ); ?>
					<?php $this->render_text_field( 'sponsor_city', esc_html__( 'Sponsor City', 'hfo-golf-registration' ) ); ?>
					<?php $this->render_state_select_field( 'sponsor_state', esc_html__( 'Sponsor State', 'hfo-golf-registration' ) ); ?>
					<?php $this->render_text_field( 'sponsor_zip', esc_html__( 'Sponsor ZIP', 'hfo-golf-registration' ) ); ?>
				</div>

			</section>

			<section class="hfo-golf-registration-step" data-hfo-golf-registration-step data-step-key="review" hidden>
				<h3><?php esc_html_e( 'Step 9: Review & Checkout', 'hfo-golf-registration' ); ?></h3>
				<dl class="hfo-golf-registration-review" aria-live="polite">
					<dt><?php esc_html_e( 'Registration Type', 'hfo-golf-registration' ); ?></dt><dd data-summary="registration_type">&mdash;</dd>
					<dt data-team-name-summary hidden><?php esc_html_e( 'Team Name', 'hfo-golf-registration' ); ?></dt><dd data-summary="hfo_golf_team_name" data-team-name-summary hidden></dd>
					<dt><?php esc_html_e( 'Golf Quantity', 'hfo-golf-registration' ); ?></dt><dd data-summary="golf_qty">0</dd>
					<dt><?php esc_html_e( 'Player Lunch Quantity', 'hfo-golf-registration' ); ?></dt><dd data-summary="player_lunch_qty">0</dd>
					<dt><?php esc_html_e( 'Player Dinner Quantity', 'hfo-golf-registration' ); ?></dt><dd data-summary="player_dinner_qty">0</dd>
					<dt><?php esc_html_e( 'Additional Lunch Quantity', 'hfo-golf-registration' ); ?></dt><dd data-summary="additional_lunch_qty">0</dd>
					<dt><?php esc_html_e( 'Additional Dinner Quantity', 'hfo-golf-registration' ); ?></dt><dd data-summary="additional_dinner_qty">0</dd>
					<dt><?php esc_html_e( 'Main Sponsor Level', 'hfo-golf-registration' ); ?></dt><dd data-summary="sponsorship_level"><?php esc_html_e( 'None', 'hfo-golf-registration' ); ?></dd>
					<dt><?php esc_html_e( 'Tee Sponsor', 'hfo-golf-registration' ); ?></dt><dd data-summary="tee_sponsor_selected"><?php esc_html_e( 'No', 'hfo-golf-registration' ); ?></dd>
					<dt><?php esc_html_e( 'Subtotal', 'hfo-golf-registration' ); ?></dt><dd data-summary="subtotal">$0.00</dd>
					<dt><?php esc_html_e( 'Grand Total', 'hfo-golf-registration' ); ?></dt><dd data-summary="grand_total">$0.00</dd>
				</dl>
			</section>

			<div class="hfo-golf-registration-navigation">
				<button type="button" data-hfo-golf-registration-back><?php esc_html_e( 'Back', 'hfo-golf-registration' ); ?></button>
				<button type="button" data-hfo-golf-registration-next><?php esc_html_e( 'Next', 'hfo-golf-registration' ); ?></button>
				<button class="hfo-golf-registration-submit" type="submit" hidden><?php esc_html_e( 'Checkout', 'hfo-golf-registration' ); ?></button>
			</div>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Renders public event detail content for single event templates.
	 *
	 * @param array<string,mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public function render_event_details_shortcode( $atts ) {
		$event_id = $this->get_shortcode_event_id( $atts, 'hfo_golf_event_details' );

		if ( ! $event_id ) {
			return '';
		}

		$caption           = (string) get_post_meta( $event_id, 'event_caption', true );
		$date              = (string) get_post_meta( $event_id, 'event_date', true );
		$start_time        = (string) get_post_meta( $event_id, 'event_start_time', true );
		$end_time          = (string) get_post_meta( $event_id, 'event_end_time', true );
		$venue             = $this->get_event_venue( $event_id );
		$address_parts     = $this->get_event_address_parts( $event_id );
		$contact_name      = sanitize_text_field( get_post_meta( $event_id, 'hfo_event_contact_name', true ) );
		$contact_phone     = sanitize_text_field( get_post_meta( $event_id, 'hfo_event_contact_phone', true ) );
		$status            = sanitize_key( (string) get_post_meta( $event_id, 'registration_status', true ) );
		$why               = (string) get_post_meta( $event_id, 'why_this_tournament_matters', true );
		$included          = (string) get_post_meta( $event_id, 'whats_included', true );
		$packet_url        = (string) get_post_meta( $event_id, 'sponsor_packet_pdf_url', true );
		$flyer_url         = (string) get_post_meta( $event_id, 'event_flyer_image_url', true );
		$hotel_enabled     = '1' === (string) get_post_meta( $event_id, 'hfo_event_hotel_offer_enabled', true );
		$hotel_title       = sanitize_text_field( get_post_meta( $event_id, 'hfo_event_hotel_offer_title', true ) );
		$hotel_description = wp_kses_post( get_post_meta( $event_id, 'hfo_event_hotel_offer_description', true ) );
		$hotel_image       = esc_url_raw( get_post_meta( $event_id, 'hfo_event_hotel_offer_image', true ) );
		$hotel_link        = esc_url_raw( get_post_meta( $event_id, 'hfo_event_hotel_offer_link', true ) );
		$hotel_label       = sanitize_text_field( get_post_meta( $event_id, 'hfo_event_hotel_offer_link_label', true ) );
		$hotel_deadline    = sanitize_text_field( get_post_meta( $event_id, 'hfo_event_hotel_offer_deadline', true ) );
		$show_hotel        = $hotel_enabled && ( '' !== $hotel_title || '' !== $hotel_description || '' !== $hotel_image || '' !== $hotel_link || '' !== $hotel_deadline );

		ob_start();
		?>
		<div class="hfo-golf-event-details">
			<h2><?php echo esc_html( get_the_title( $event_id ) ); ?></h2>
			<?php if ( '' !== trim( $caption ) ) : ?>
				<p class="hfo-golf-event-caption"><?php echo esc_html( $caption ); ?></p>
			<?php endif; ?>
			<ul class="hfo-golf-event-facts">
				<?php if ( '' !== $date ) : ?><li><strong><?php esc_html_e( 'Date:', 'hfo-golf-registration' ); ?></strong> <?php echo esc_html( $date ); ?></li><?php endif; ?>
				<?php if ( '' !== $start_time || '' !== $end_time ) : ?><li><strong><?php esc_html_e( 'Time:', 'hfo-golf-registration' ); ?></strong> <?php echo esc_html( $this->format_time_range( $start_time, $end_time ) ); ?></li><?php endif; ?>
				<?php if ( '' !== $venue ) : ?><li><strong><?php esc_html_e( 'Venue:', 'hfo-golf-registration' ); ?></strong> <?php echo esc_html( $venue ); ?></li><?php endif; ?>
				<?php if ( ! empty( $address_parts ) ) : ?><li><strong><?php esc_html_e( 'Address:', 'hfo-golf-registration' ); ?></strong> <?php echo esc_html( implode( ' ', $address_parts ) ); ?></li><?php endif; ?>
				<?php if ( '' !== $contact_name || '' !== $contact_phone ) : ?><li><strong><?php esc_html_e( 'Contact:', 'hfo-golf-registration' ); ?></strong> <?php if ( '' !== $contact_name ) : ?><?php echo esc_html( $contact_name ); ?><?php endif; ?><?php if ( '' !== $contact_name && '' !== $contact_phone ) : ?><br /><?php endif; ?><?php if ( '' !== $contact_phone ) : ?><?php echo esc_html( $contact_phone ); ?><?php endif; ?></li><?php endif; ?>
				<?php if ( '' !== $status ) : ?><li><strong><?php esc_html_e( 'Registration:', 'hfo-golf-registration' ); ?></strong> <?php echo esc_html( ucwords( str_replace( '_', ' ', $status ) ) ); ?></li><?php endif; ?>
			</ul>
			<?php if ( $show_hotel ) : ?>
				<section class="hfo-golf-event-section hfo-golf-hotel-offer">
					<h3><?php esc_html_e( 'Hotel Information', 'hfo-golf-registration' ); ?></h3>
					<?php if ( '' !== $hotel_title ) : ?><h4><?php echo esc_html( $hotel_title ); ?></h4><?php endif; ?>
					<?php if ( '' !== $hotel_image ) : ?><p class="hfo-golf-hotel-offer-image"><img src="<?php echo esc_url( $hotel_image ); ?>" alt="<?php echo esc_attr( '' !== $hotel_title ? $hotel_title : __( 'Hotel offer image', 'hfo-golf-registration' ) ); ?>" /></p><?php endif; ?>
					<?php if ( '' !== $hotel_description ) : ?><div class="hfo-golf-hotel-offer-description"><?php echo wpautop( $hotel_description ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div><?php endif; ?>
					<?php if ( '' !== $hotel_deadline ) : ?><p><strong><?php esc_html_e( 'Booking Deadline:', 'hfo-golf-registration' ); ?></strong> <?php echo esc_html( $hotel_deadline ); ?></p><?php endif; ?>
					<?php if ( '' !== $hotel_link ) : ?><p><a class="button hfo-golf-hotel-offer-link" href="<?php echo esc_url( $hotel_link ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( '' !== $hotel_label ? $hotel_label : __( 'Book Preferred Rate', 'hfo-golf-registration' ) ); ?></a></p><?php endif; ?>
				</section>
			<?php endif; ?>
			<?php if ( '' !== trim( $why ) ) : ?>
				<section class="hfo-golf-event-section"><h3><?php esc_html_e( 'Why This Tournament Matters', 'hfo-golf-registration' ); ?></h3><?php echo wpautop( wp_kses_post( $why ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></section>
			<?php endif; ?>
			<?php if ( '' !== trim( $included ) ) : ?>
				<section class="hfo-golf-event-section"><h3><?php esc_html_e( 'What’s Included', 'hfo-golf-registration' ); ?></h3><?php echo wpautop( wp_kses_post( $included ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></section>
			<?php endif; ?>
			<?php if ( '' !== $packet_url ) : ?>
				<p><a class="button hfo-golf-event-sponsor-packet" href="<?php echo esc_url( $packet_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Download Sponsor Packet', 'hfo-golf-registration' ); ?></a></p>
			<?php endif; ?>
			<?php if ( '' !== $flyer_url ) : ?>
				<p class="hfo-golf-event-flyer"><img src="<?php echo esc_url( $flyer_url ); ?>" alt="<?php echo esc_attr( get_the_title( $event_id ) ); ?>" /></p>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Renders event pricing cards for templates.
	 *
	 * @param array<string,mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public function render_event_pricing_shortcode( $atts ) {
		$event_id = $this->get_shortcode_event_id( $atts, 'hfo_golf_event_pricing' );

		if ( ! $event_id ) {
			return '';
		}

		$fields = array(
			'golf_price'             => __( 'Golf', 'hfo-golf-registration' ),
			'lunch_price'            => __( 'Lunch', 'hfo-golf-registration' ),
			'dinner_price'           => __( 'Dinner', 'hfo-golf-registration' ),
			'platinum_sponsor_price' => __( 'Platinum Sponsor', 'hfo-golf-registration' ),
			'gold_sponsor_price'     => __( 'Gold Sponsor', 'hfo-golf-registration' ),
			'silver_sponsor_price'   => __( 'Silver Sponsor', 'hfo-golf-registration' ),
			'tee_sponsor_price'      => __( 'Tee Sponsor', 'hfo-golf-registration' ),
		);

		ob_start();
		?>
		<div class="hfo-golf-event-pricing">
			<?php foreach ( $fields as $key => $label ) : ?>
				<?php $price = $this->get_event_price( $event_id, $key ); ?>
				<?php if ( $price > 0 ) : ?>
					<div class="hfo-golf-event-price-card"><strong><?php echo esc_html( $label ); ?></strong><span><?php echo esc_html( '$' . number_format( $price, 2 ) ); ?></span></div>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Renders the event schedule list for templates.
	 *
	 * @param array<string,mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public function render_event_schedule_shortcode( $atts ) {
		$event_id = $this->get_shortcode_event_id( $atts, 'hfo_golf_event_schedule' );

		if ( ! $event_id ) {
			return '';
		}

		$schedule = (string) get_post_meta( $event_id, 'event_schedule', true );

		if ( '' === trim( $schedule ) ) {
			return '';
		}

		return '<div class="hfo-golf-event-schedule"><h3>' . esc_html__( 'Event Schedule', 'hfo-golf-registration' ) . '</h3>' . wpautop( wp_kses_post( $schedule ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Handles the frontend form submit.
	 *
	 * @return void
	 */
	public function handle_submission() {
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION ) ) {
			wp_die( esc_html__( 'Invalid registration request.', 'hfo-golf-registration' ) );
		}

		$this->validate_anti_spam();

		$event_id = isset( $_POST['event_id'] ) ? absint( wp_unslash( $_POST['event_id'] ) ) : 0;
		$event    = $this->get_valid_open_event( $event_id );

		if ( ! $event ) {
			wp_die( esc_html__( 'Registration is not currently available for this event.', 'hfo-golf-registration' ) );
		}

		$meta = $this->get_sanitized_submission_meta( $event_id );
		$this->validate_golfer_handicaps( $meta );
		if ( absint( $meta['additional_lunch_count'] ) + absint( $meta['additional_dinner_count'] ) > 0 && '' === trim( (string) $meta['hfo_golf_guest_names'] ) ) {
			wp_die( esc_html__( 'Please enter at least one guest name.', 'hfo-golf-registration' ) );
		}

		if ( 'sponsor_only' !== $meta['registration_type'] && ! is_email( $meta['main_contact_email'] ) ) {
			wp_die( esc_html__( 'Please enter a valid main contact email address.', 'hfo-golf-registration' ) );
		}

		if ( 'additional_guests' === $meta['registration_type'] ) {
			$this->validate_additional_guests_only_submission( $meta );
		}

		if ( 'sponsor_only' === $meta['registration_type'] && '' !== $meta['sponsor_email'] && ! is_email( $meta['sponsor_email'] ) ) {
			wp_die( esc_html__( 'Please enter a valid sponsor email address.', 'hfo-golf-registration' ) );
		}

		if ( 'sponsor_only' === $meta['registration_type'] && '' === $meta['sponsorship_level'] && '1' !== $meta['tee_sponsor_selected'] ) {
			wp_die( esc_html__( 'Please select at least one sponsorship item for Sponsor Registration.', 'hfo-golf-registration' ) );
		}

		if ( ! $this->has_billable_checkout_items( $meta ) ) {
			wp_die( esc_html__( 'Please select at least one golfer, guest, or sponsorship before continuing to checkout.', 'hfo-golf-registration' ) );
		}

		if ( (float) $meta['grand_total'] <= 0 ) {
			wp_die( esc_html__( 'Unable to continue to checkout with a zero total registration.', 'hfo-golf-registration' ) );
		}

		$registration_title_contact = $this->get_registration_title_contact( $meta );

		$registration_id = wp_insert_post(
			array(
				'post_type'   => HFO_Golf_Registration_Post_Type::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => sprintf(
					/* translators: %s: main contact name. */
					__( 'Registration - %s', 'hfo-golf-registration' ),
					$registration_title_contact
				),
			),
			true
		);

		if ( is_wp_error( $registration_id ) || ! $registration_id ) {
			wp_die( esc_html__( 'Unable to save registration.', 'hfo-golf-registration' ) );
		}

		foreach ( $meta as $key => $value ) {
			update_post_meta( $registration_id, $key, $value );
		}

		$this->populate_checkout_customer_data( $meta );

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG && function_exists( 'wc_get_checkout_url' ) ) {
			error_log( 'HFO Golf Registration checkout redirect URL: ' . wc_get_checkout_url() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}

		$checkout_handler = new HFO_Golf_Registration_Checkout_Handler();
		$checkout_handler->send_registration_to_checkout( $registration_id );
	}

	/**
	 * Populates WooCommerce checkout customer data from the submitted registration.
	 *
	 * @param array<string,string> $meta Sanitized submitted meta.
	 * @return void
	 */
	private function populate_checkout_customer_data( $meta ) {
		if ( ! function_exists( 'WC' ) ) {
			return;
		}

		if ( function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}

		if ( ! WC()->session && method_exists( WC(), 'initialize_session' ) ) {
			WC()->initialize_session();
		}

		if ( WC()->session && method_exists( WC()->session, 'set_customer_session_cookie' ) && ! WC()->session->has_session() ) {
			WC()->session->set_customer_session_cookie( true );
		}

		if ( ! WC()->cart && function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}

		if ( ! WC()->customer && class_exists( 'WC_Customer' ) ) {
			WC()->customer = new WC_Customer( get_current_user_id(), true );
		}

		if ( ! WC()->customer ) {
			return;
		}

		if ( ! is_user_logged_in() && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'HFO Golf Registration guest submission detected.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}

		$contact = $this->get_checkout_billing_contact_from_meta( $meta );

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'HFO Golf Registration setting WooCommerce checkout customer billing data.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}

		WC()->customer->set_billing_first_name( $contact['first_name'] );
		WC()->customer->set_billing_last_name( $contact['last_name'] );
		WC()->customer->set_billing_email( $contact['email'] );
		WC()->customer->set_billing_phone( $contact['phone'] );
		WC()->customer->set_billing_address_1( $contact['address_1'] );
		WC()->customer->set_billing_city( $contact['city'] );
		WC()->customer->set_billing_state( $contact['state'] );
		WC()->customer->set_billing_postcode( $contact['postcode'] );
		WC()->customer->set_billing_country( $contact['country'] );
		WC()->customer->save();
	}

	/**
	 * Gets checkout billing contact fields from registration meta.
	 *
	 * @param array<string,string> $meta Sanitized submitted meta.
	 * @return array<string,string>
	 */
	private function get_checkout_billing_contact_from_meta( $meta ) {
		$is_sponsor_only = isset( $meta['registration_type'] ) && 'sponsor_only' === $meta['registration_type'];
		$name            = $is_sponsor_only && ! empty( $meta['sponsor_contact_name'] ) ? $meta['sponsor_contact_name'] : $meta['main_contact_name'];
		$name_parts      = preg_split( '/\s+/', trim( sanitize_text_field( $name ) ), 2 );

		return array(
			'first_name' => isset( $name_parts[0] ) ? sanitize_text_field( $name_parts[0] ) : '',
			'last_name'  => isset( $name_parts[1] ) ? sanitize_text_field( $name_parts[1] ) : '',
			'email'      => sanitize_email( $is_sponsor_only && ! empty( $meta['sponsor_email'] ) ? $meta['sponsor_email'] : $meta['main_contact_email'] ),
			'phone'      => sanitize_text_field( $is_sponsor_only && ! empty( $meta['sponsor_phone'] ) ? $meta['sponsor_phone'] : $meta['main_contact_phone'] ),
			'address_1'  => sanitize_text_field( $is_sponsor_only && ! empty( $meta['sponsor_address'] ) ? $meta['sponsor_address'] : $meta['main_contact_address'] ),
			'city'       => sanitize_text_field( $is_sponsor_only && ! empty( $meta['sponsor_city'] ) ? $meta['sponsor_city'] : $meta['main_contact_city'] ),
			'state'      => $this->sanitize_state_code( $is_sponsor_only && ! empty( $meta['sponsor_state'] ) ? $meta['sponsor_state'] : $meta['main_contact_state'] ),
			'postcode'   => sanitize_text_field( $is_sponsor_only && ! empty( $meta['sponsor_zip'] ) ? $meta['sponsor_zip'] : $meta['main_contact_zip'] ),
			'country'    => sanitize_text_field( ! empty( $meta['billing_country'] ) ? $meta['billing_country'] : 'US' ),
		);
	}

	/**
	 * Validates mandatory honeypot and Google reCAPTCHA v3 fields.
	 *
	 * @return void
	 */
	public function validate_anti_spam() {
		$result = self::check_anti_spam( $_POST );
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 403 ) );
		}
	}

	/**
	 * Checks a slashed WordPress request before any registration side effects.
	 *
	 * @param array $request Raw request fields.
	 * @return true|WP_Error
	 */
	public static function check_anti_spam( $request, $expected_action = self::RECAPTCHA_ACTION ) {
		$failure = new WP_Error( 'hfo_verification_failed', __( 'Verification failed. Please try again.', 'hfo-golf-registration' ) );

		// Reject missing, malformed and populated honeypot fields before calling Google.
		if ( ! isset( $request[ self::HONEYPOT_FIELD ] ) || ! is_string( $request[ self::HONEYPOT_FIELD ] ) || '' !== wp_unslash( $request[ self::HONEYPOT_FIELD ] ) ) {
			return $failure;
		}

		$site_key   = trim( (string) get_option( self::RECAPTCHA_SITE_KEY_OPTION, '' ) );
		$secret_key = trim( (string) get_option( self::RECAPTCHA_SECRET_KEY_OPTION, '' ) );

		if ( '' === $site_key || '' === $secret_key ) {
			return new WP_Error( 'hfo_verification_not_configured', __( 'Registration verification is not configured. Please contact the event organizer.', 'hfo-golf-registration' ) );
		}

		if ( ! isset( $request[ self::RECAPTCHA_TOKEN_FIELD ] ) || ! is_string( $request[ self::RECAPTCHA_TOKEN_FIELD ] ) ) {
			return $failure;
		}

		$token = trim( wp_unslash( $request[ self::RECAPTCHA_TOKEN_FIELD ] ) );
		if ( '' === $token || strlen( $token ) > 16384 ) {
			return $failure;
		}

		$args = array(
			'timeout'     => 10,
			'redirection' => 0,
			'body'        => array(
				'secret'   => $secret_key,
				'response' => $token,
			),
		);

		if ( ! empty( $_SERVER['REMOTE_ADDR'] ) && filter_var( $_SERVER['REMOTE_ADDR'], FILTER_VALIDATE_IP ) ) {
			$args['body']['remoteip'] = $_SERVER['REMOTE_ADDR'];
		}

		$response = wp_remote_post( 'https://www.google.com/recaptcha/api/siteverify', $args );
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return $failure;
		}

		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) || true !== ( $body['success'] ?? false ) || $expected_action !== ( $body['action'] ?? '' ) ) {
			return $failure;
		}

		// Match the configured public WordPress hostname, allowing only its www alias.
		$expected_hostname = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
		$token_hostname    = isset( $body['hostname'] ) && is_string( $body['hostname'] ) ? strtolower( $body['hostname'] ) : '';
		if ( '' === $expected_hostname || '' === $token_hostname || preg_replace( '/^www\./', '', $token_hostname ) !== preg_replace( '/^www\./', '', $expected_hostname ) ) {
			return $failure;
		}

		// v3 must return an actual score, including when the configured minimum is zero.
		if ( ! isset( $body['score'] ) || ( ! is_int( $body['score'] ) && ! is_float( $body['score'] ) ) || $body['score'] < 0 || $body['score'] > 1 ) {
			return $failure;
		}

		$configured_score = get_option( self::RECAPTCHA_MINIMUM_SCORE_OPTION, 0.5 );
		$minimum_score    = is_numeric( $configured_score ) && (float) $configured_score >= 0 && (float) $configured_score <= 1 ? (float) $configured_score : 0.5;
		if ( $body['score'] < $minimum_score ) {
			return $failure;
		}

		return true;
	}


	/**
	 * Gets the best available contact label for the registration post title.
	 *
	 * @param array<string,string> $meta Sanitized submitted meta.
	 * @return string
	 */
	private function get_registration_title_contact( $meta ) {
		foreach ( array( 'main_contact_name', 'main_contact_email', 'sponsor_program_name', 'sponsor_contact_name', 'sponsor_email' ) as $key ) {
			if ( ! empty( $meta[ $key ] ) ) {
				return $meta[ $key ];
			}
		}

		return __( 'Sponsor Registration', 'hfo-golf-registration' );
	}

	/**
	 * Enqueues frontend form assets.
	 *
	 * @return void
	 */
	public function enqueue_assets( $force = false ) {
		if ( ! $force && ! $this->current_page_has_registration_form_shortcode() ) {
			return;
		}

		if ( wp_style_is( 'hfo-golf-registration-form', 'enqueued' ) ) {
			return;
		}

		wp_enqueue_style(
			'hfo-golf-registration-form',
			plugins_url( 'assets/css/hfo-golf-registration-form.css', HFO_GOLF_REGISTRATION_FILE ),
			array(),
			HFO_GOLF_REGISTRATION_VERSION
		);

		$custom_css = (string) get_option( self::CUSTOM_FRONTEND_CSS_OPTION, '' );

		if ( '' !== trim( $custom_css ) ) {
			wp_add_inline_style( 'hfo-golf-registration-form', $custom_css );
		}

		self::enqueue_recaptcha_assets();

		wp_enqueue_script(
			'hfo-golf-registration-form',
			plugins_url( 'assets/js/hfo-golf-registration-form.js', HFO_GOLF_REGISTRATION_FILE ),
			array( 'hfo-golf-registration-recaptcha-submit' ),
			HFO_GOLF_REGISTRATION_VERSION,
			true
		);
	}

	/**
	 * Enqueue the shared token acquisition script for both native forms.
	 */
	public static function enqueue_recaptcha_assets() {
		$site_key = trim( (string) get_option( self::RECAPTCHA_SITE_KEY_OPTION, '' ) );
		$dependencies = array();
		if ( '' !== $site_key ) {
			wp_enqueue_script(
				'hfo-golf-registration-recaptcha',
				'https://www.google.com/recaptcha/api.js?render=' . rawurlencode( $site_key ),
				array(),
				null,
				true
			);
			$dependencies[] = 'hfo-golf-registration-recaptcha';
		}
		wp_enqueue_script(
			'hfo-golf-registration-recaptcha-submit',
			plugins_url( 'assets/js/hfo-golf-registration-recaptcha-submit.js', HFO_GOLF_REGISTRATION_FILE ),
			$dependencies,
			HFO_GOLF_REGISTRATION_VERSION,
			true
		);
	}

	/**
	 * Checks whether the current page content contains the public registration form shortcode.
	 *
	 * @return bool
	 */
	private function current_page_has_registration_form_shortcode() {
		$post = get_post();

		return $post instanceof WP_Post && has_shortcode( (string) $post->post_content, 'hfo_golf_registration_form' );
	}


	/**
	 * Validates fields that are required for Additional Guests-only registrations.
	 *
	 * @param array<string,string> $meta Sanitized submitted meta.
	 * @return void
	 */
	private function validate_additional_guests_only_submission( $meta ) {
		foreach ( array( 'main_contact_name', 'main_contact_email', 'main_contact_phone', 'main_contact_address', 'main_contact_city', 'main_contact_state', 'main_contact_zip' ) as $field_key ) {
			if ( '' === trim( (string) $meta[ $field_key ] ) ) {
				wp_die( esc_html__( 'Please complete all main contact fields.', 'hfo-golf-registration' ) );
			}
		}

		if ( ! is_email( $meta['main_contact_email'] ) ) {
			wp_die( esc_html__( 'Please enter a valid main contact email address.', 'hfo-golf-registration' ) );
		}

		if ( absint( $meta['additional_lunch_count'] ) + absint( $meta['additional_dinner_count'] ) <= 0 ) {
			wp_die( esc_html__( 'Please enter at least one additional lunch or dinner guest.', 'hfo-golf-registration' ) );
		}
	}

	/**
	 * Gets sanitized meta and calculated quantities/totals.
	 *
	 * @param int $event_id Event post ID.
	 * @return array<string,string>
	 */
	private function get_sanitized_submission_meta( $event_id ) {
		$registration_type = $this->sanitize_choice( 'registration_type', array( 'team', 'individual', 'sponsor_only', 'additional_guests' ), 'individual' );
		$sponsorship_level    = $this->sanitize_choice( 'sponsorship_level', array( 'platinum', 'gold', 'silver', '' ), '' );
		$tee_sponsor_selected = $this->sanitize_post_checkbox( 'tee_sponsor_selected' );

		$meta = array(
			'related_event'             => (string) $event_id,
			'registration_type'         => $registration_type,
			'registration_status'       => 'submitted',
			'payment_status'            => 'pending',
			'main_contact_name'         => $this->sanitize_post_text( 'main_contact_name' ),
			'main_contact_email'        => sanitize_email( $this->sanitize_post_text( 'main_contact_email' ) ),
			'main_contact_phone'        => $this->sanitize_post_text( 'main_contact_phone' ),
			'main_contact_address'      => $this->sanitize_post_text( 'main_contact_address' ),
			'main_contact_city'         => $this->sanitize_post_text( 'main_contact_city' ),
			'main_contact_state'        => $this->sanitize_post_state( 'main_contact_state' ),
			'main_contact_zip'          => $this->sanitize_post_text( 'main_contact_zip' ),
			'hfo_golf_team_name'        => 'team' === $registration_type ? $this->sanitize_post_text( 'hfo_golf_team_name' ) : '',
			'additional_lunch_count'    => (string) $this->sanitize_post_count( 'additional_lunch_count' ),
			'additional_dinner_count'   => (string) $this->sanitize_post_count( 'additional_dinner_count' ),
			'additional_guests_details' => $this->sanitize_post_textarea( 'additional_guests_details' ),
			'hfo_golf_guest_names'      => hfo_golf_normalize_guest_names( $this->sanitize_post_textarea( 'hfo_golf_guest_names' ) ),
			'sponsorship_level'         => $sponsorship_level,
			'tee_sponsor_selected'      => $tee_sponsor_selected,
			'sponsorship_amount'        => '0.00',
			'sponsor_program_name'      => $this->sanitize_post_text( 'sponsor_program_name' ),
			'sponsor_contact_name'      => $this->sanitize_post_text( 'sponsor_contact_name' ),
			'sponsor_email'             => sanitize_email( $this->sanitize_post_text( 'sponsor_email' ) ),
			'sponsor_phone'             => $this->sanitize_post_text( 'sponsor_phone' ),
			'sponsor_address'           => $this->sanitize_post_text( 'sponsor_address' ),
			'sponsor_city'              => $this->sanitize_post_text( 'sponsor_city' ),
			'sponsor_state'             => $this->sanitize_post_state( 'sponsor_state' ),
			'sponsor_zip'               => $this->sanitize_post_text( 'sponsor_zip' ),
			'discount_code_used'        => '',
			'discount_amount'           => '0.00',
			'woocommerce_order_id'       => '0',
		);

		foreach ( array( 'captain', 'member_2', 'member_3', 'member_4' ) as $participant ) {
			$meta = array_merge( $meta, $this->get_sanitized_participant_meta( $participant ) );
		}

		if ( 'individual' === $registration_type ) {
			$meta = $this->copy_captain_to_main_contact_meta( $meta );
		}

		$meta = $this->normalize_participant_meta_for_registration_type( $meta );

		$calculated = $this->calculate_quantities_and_totals( $event_id, $meta );

		return array_merge( $meta, $calculated );
	}

	/** Enforces a non-blank flexible-text handicap for each actual golfer. */
	private function validate_golfer_handicaps( $meta ) {
		$participants = 'team' === $meta['registration_type'] ? array( 'captain', 'member_2', 'member_3', 'member_4' ) : ( 'individual' === $meta['registration_type'] ? array( 'captain' ) : array() );
		foreach ( $participants as $participant ) {
			if ( '' === trim( (string) $meta[ $participant . '_handicap' ] ) ) {
				wp_die( esc_html__( 'Please enter a handicap or status for each golfer.', 'hfo-golf-registration' ) );
			}
		}
	}

	/**
	 * Gets sanitized participant meta for a participant prefix.
	 *
	 * @param string $prefix Participant meta key prefix.
	 * @return array<string,string>
	 */
	private function get_sanitized_participant_meta( $prefix ) {
		return array(
			$prefix . '_name'               => $this->sanitize_post_text( $prefix . '_name' ),
			$prefix . '_email'              => sanitize_email( $this->sanitize_post_text( $prefix . '_email' ) ),
			$prefix . '_phone'              => $this->sanitize_post_text( $prefix . '_phone' ),
			$prefix . '_address'            => $this->sanitize_post_text( $prefix . '_address' ),
			$prefix . '_city'               => $this->sanitize_post_text( $prefix . '_city' ),
			$prefix . '_state'              => $this->sanitize_post_state( $prefix . '_state' ),
			$prefix . '_zip'                => $this->sanitize_post_text( $prefix . '_zip' ),
			$prefix . '_handicap'           => $this->sanitize_post_text( $prefix . '_handicap' ),
			$prefix . '_golf_selected'      => $this->sanitize_post_checkbox( $prefix . '_golf_selected' ),
			$prefix . '_lunch_selected'     => $this->sanitize_post_checkbox( $prefix . '_lunch_selected' ),
			$prefix . '_dinner_selected'    => $this->sanitize_post_checkbox( $prefix . '_dinner_selected' ),
			$prefix . '_participation_type' => $this->sanitize_choice( $prefix . '_participation_type', array( '', 'golf', 'lunch', 'dinner' ), '' ),
		);
	}

	/**
	 * Normalizes participant meta for the selected registration type.
	 *
	 * Hidden participant fields can still be posted by the browser. This keeps the
	 * backend authoritative before totals are calculated or registration meta is saved.
	 *
	 * @param array<string,string> $meta Sanitized submitted meta.
	 * @return array<string,string>
	 */
	private function normalize_participant_meta_for_registration_type( $meta ) {
		$registration_type = isset( $meta['registration_type'] ) ? $meta['registration_type'] : 'individual';

		if ( 'team' === $registration_type ) {
			return $meta;
		}

		$participants_to_clear = array();

		if ( 'individual' === $registration_type ) {
			$participants_to_clear = array( 'member_2', 'member_3', 'member_4' );
		} elseif ( 'sponsor_only' === $registration_type || 'additional_guests' === $registration_type ) {
			$participants_to_clear = array( 'captain', 'member_2', 'member_3', 'member_4' );
		}

		foreach ( $participants_to_clear as $participant ) {
			$meta = $this->clear_participant_meta( $meta, $participant );
		}

		return $meta;
	}

	/**
	 * Clears participant contact fields and selected options.
	 *
	 * @param array<string,string> $meta        Sanitized submitted meta.
	 * @param string               $participant Participant meta key prefix.
	 * @return array<string,string>
	 */
	private function clear_participant_meta( $meta, $participant ) {
		foreach ( array( 'golf_selected', 'lunch_selected', 'dinner_selected' ) as $selection_field ) {
			$meta[ $participant . '_' . $selection_field ] = '0';
		}

		foreach ( array( 'name', 'email', 'phone', 'address', 'city', 'state', 'zip', 'handicap', 'participation_type' ) as $contact_field ) {
			$meta[ $participant . '_' . $contact_field ] = '';
		}

		return $meta;
	}

	/**
	 * Copies captain/player fields to main contact fields for individual registrations.
	 *
	 * @param array<string,string> $meta Sanitized submitted meta.
	 * @return array<string,string>
	 */
	private function copy_captain_to_main_contact_meta( $meta ) {
		$field_map = array(
			'main_contact_name'    => 'captain_name',
			'main_contact_email'   => 'captain_email',
			'main_contact_phone'   => 'captain_phone',
			'main_contact_address' => 'captain_address',
			'main_contact_city'    => 'captain_city',
			'main_contact_state'   => 'captain_state',
			'main_contact_zip'     => 'captain_zip',
		);

		foreach ( $field_map as $main_contact_key => $captain_key ) {
			$meta[ $main_contact_key ] = isset( $meta[ $captain_key ] ) ? $meta[ $captain_key ] : '';
		}

		return $meta;
	}

	/**
	 * Calculates basic checkout quantities and totals from submitted meta.
	 *
	 * @param int                  $event_id Event post ID.
	 * @param array<string,string> $meta     Sanitized submitted meta.
	 * @return array<string,string>
	 */
	private function calculate_quantities_and_totals( $event_id, $meta ) {
		$golf_qty              = 0;
		$player_lunch_qty      = 0;
		$player_dinner_qty     = 0;
		$additional_lunch_qty  = absint( $meta['additional_lunch_count'] );
		$additional_dinner_qty = absint( $meta['additional_dinner_count'] );

		if ( 'team' === $meta['registration_type'] ) {
			$golf_qty = 4;
		} elseif ( 'individual' === $meta['registration_type'] ) {
			$golf_qty = 1;
		}

		foreach ( $this->get_visible_participant_keys_for_registration_type( $meta['registration_type'] ) as $participant ) {
			$legacy_participation_type = isset( $meta[ $participant . '_participation_type' ] ) ? $meta[ $participant . '_participation_type' ] : '';

			if ( '1' === $meta[ $participant . '_lunch_selected' ] || 'lunch' === $legacy_participation_type ) {
				$player_lunch_qty++;
			}

			if ( '1' === $meta[ $participant . '_dinner_selected' ] || 'dinner' === $legacy_participation_type ) {
				$player_dinner_qty++;
			}
		}

		if ( 'additional_guests' === $meta['registration_type'] ) {
			$meta['sponsorship_level']    = '';
			$meta['tee_sponsor_selected'] = '0';
		}

		$sponsor_quantities = array(
			'platinum_sponsor_qty' => '0',
			'gold_sponsor_qty'     => '0',
			'silver_sponsor_qty'   => '0',
			'tee_sponsor_qty'      => '0',
		);

		if ( 'platinum' === $meta['sponsorship_level'] ) {
			$sponsor_quantities['platinum_sponsor_qty'] = '1';
		} elseif ( 'gold' === $meta['sponsorship_level'] ) {
			$sponsor_quantities['gold_sponsor_qty'] = '1';
		} elseif ( 'silver' === $meta['sponsorship_level'] ) {
			$sponsor_quantities['silver_sponsor_qty'] = '1';
		}

		if ( '1' === $meta['tee_sponsor_selected'] ) {
			$sponsor_quantities['tee_sponsor_qty'] = '1';
		}

		$subtotal = ( $golf_qty * $this->get_event_price( $event_id, 'golf_price' ) )
			+ ( $additional_lunch_qty * $this->get_event_price( $event_id, 'lunch_price' ) )
			+ ( $additional_dinner_qty * $this->get_event_price( $event_id, 'dinner_price' ) )
			+ ( absint( $sponsor_quantities['platinum_sponsor_qty'] ) * $this->get_event_price( $event_id, 'platinum_sponsor_price' ) )
			+ ( absint( $sponsor_quantities['gold_sponsor_qty'] ) * $this->get_event_price( $event_id, 'gold_sponsor_price' ) )
			+ ( absint( $sponsor_quantities['silver_sponsor_qty'] ) * $this->get_event_price( $event_id, 'silver_sponsor_price' ) )
			+ ( absint( $sponsor_quantities['tee_sponsor_qty'] ) * $this->get_event_price( $event_id, 'tee_sponsor_price' ) );

		return array_merge(
			array(
				'golf_qty'              => (string) $golf_qty,
				'player_lunch_qty'      => (string) $player_lunch_qty,
				'player_dinner_qty'     => (string) $player_dinner_qty,
				'additional_lunch_qty'  => (string) $additional_lunch_qty,
				'additional_dinner_qty' => (string) $additional_dinner_qty,
				'lunch_qty'             => (string) $additional_lunch_qty,
				'dinner_qty'            => (string) $additional_dinner_qty,
				'subtotal'              => number_format( (float) $subtotal, 2, '.', '' ),
				'grand_total'           => number_format( (float) $subtotal, 2, '.', '' ),
			),
			$sponsor_quantities
		);
	}

	/**
	 * Gets participant keys visible for a registration type.
	 *
	 * @param string $registration_type Registration type.
	 * @return array<int,string>
	 */
	private function get_visible_participant_keys_for_registration_type( $registration_type ) {
		if ( 'team' === $registration_type ) {
			return array( 'captain', 'member_2', 'member_3', 'member_4' );
		}

		if ( 'individual' === $registration_type ) {
			return array( 'captain' );
		}

		return array();
	}

	/**
	 * Checks whether sanitized submission meta has checkout items with billable quantities.
	 *
	 * @param array<string,string> $meta Sanitized submitted meta.
	 * @return bool
	 */
	private function has_billable_checkout_items( $meta ) {
		foreach (
			array(
				'golf_qty',
				'lunch_qty',
				'dinner_qty',
				'platinum_sponsor_qty',
				'gold_sponsor_qty',
				'silver_sponsor_qty',
				'tee_sponsor_qty',
			) as $quantity_key
		) {
			if ( ! empty( $meta[ $quantity_key ] ) && absint( $meta[ $quantity_key ] ) > 0 ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Gets a valid published and open golf event.
	 *
	 * @param int $event_id Event post ID.
	 * @return WP_Post|false
	 */
	private function get_valid_open_event( $event_id ) {
		$event = get_post( $event_id );

		if ( ! $event || HFO_Golf_Event_Post_Type::POST_TYPE !== $event->post_type || 'publish' !== $event->post_status ) {
			return false;
		}

		$registration_status = sanitize_key( (string) get_post_meta( $event_id, 'registration_status', true ) );

		return 'open' === $registration_status ? $event : false;
	}

	/**
	 * Gets an event ID from shortcode attributes or the current golf event post.
	 *
	 * @param array<string,mixed> $atts          Shortcode attributes.
	 * @param string              $shortcode_tag Shortcode tag.
	 * @return int
	 */
	private function get_shortcode_event_id( $atts, $shortcode_tag ) {
		$atts = shortcode_atts(
			array(
				'event_id' => 0,
			),
			$atts,
			$shortcode_tag
		);

		$event_id = absint( $atts['event_id'] );

		if ( ! $event_id && is_singular( HFO_Golf_Event_Post_Type::POST_TYPE ) ) {
			$event_id = get_the_ID();
		}

		$event = get_post( $event_id );

		return ( $event && HFO_Golf_Event_Post_Type::POST_TYPE === $event->post_type && 'publish' === $event->post_status ) ? $event_id : 0;
	}

	/**
	 * Gets the preferred public event venue, falling back to legacy location.
	 *
	 * @param int $event_id Event post ID.
	 * @return string
	 */
	private function get_event_venue( $event_id ) {
		$venue = (string) get_post_meta( $event_id, 'event_venue', true );

		if ( '' === trim( $venue ) ) {
			$venue = (string) get_post_meta( $event_id, 'event_location', true );
		}

		return $venue;
	}

	/**
	 * Gets formatted public event address parts.
	 *
	 * @param int $event_id Event post ID.
	 * @return array<int,string>
	 */
	private function get_event_address_parts( $event_id ) {
		$street = trim( (string) get_post_meta( $event_id, 'event_address', true ) );
		$city   = trim( (string) get_post_meta( $event_id, 'event_city', true ) );
		$state  = trim( (string) get_post_meta( $event_id, 'event_state', true ) );
		$zip    = trim( (string) get_post_meta( $event_id, 'event_zip', true ) );
		$city_state_zip = trim( implode( ' ', array_filter( array( $state, $zip ) ) ) );

		if ( '' !== $city && '' !== $city_state_zip ) {
			$city_state_zip = $city . ', ' . $city_state_zip;
		} elseif ( '' !== $city ) {
			$city_state_zip = $city;
		}

		return array_values( array_filter( array( $street, $city_state_zip ) ) );
	}

	/**
	 * Formats an event time range.
	 *
	 * @param string $start_time Start time.
	 * @param string $end_time   End time.
	 * @return string
	 */
	private function format_time_range( $start_time, $end_time ) {
		if ( '' !== $start_time && '' !== $end_time ) {
			return $start_time . ' - ' . $end_time;
		}

		return '' !== $start_time ? $start_time : $end_time;
	}

	/**
	 * Renders sanitized textarea lines as a list.
	 *
	 * @param string $value Textarea value.
	 * @return string
	 */
	private function render_line_list( $value ) {
		$lines = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $value ) ) );

		if ( empty( $lines ) ) {
			return '';
		}

		$output = '<ul>';

		foreach ( $lines as $line ) {
			$output .= '<li>' . esc_html( $line ) . '</li>';
		}

		$output .= '</ul>';

		return $output;
	}

	/**
	 * Gets an event price as a float.
	 *
	 * @param int    $event_id Event post ID.
	 * @param string $meta_key Price meta key.
	 * @return float
	 */
	private function get_event_price( $event_id, $meta_key ) {
		return (float) get_post_meta( $event_id, $meta_key, true );
	}

	/**
	 * Sanitizes a posted choice against allowed values.
	 *
	 * @param string        $key     Posted key.
	 * @param array<int,string> $allowed Allowed values.
	 * @param string        $default Default value.
	 * @return string
	 */
	private function sanitize_choice( $key, $allowed, $default ) {
		$value = sanitize_key( $this->sanitize_post_text( $key ) );

		return in_array( $value, $allowed, true ) ? $value : $default;
	}

	/**
	 * Sanitizes a posted text field.
	 *
	 * @param string $key Posted key.
	 * @return string
	 */
	private function sanitize_post_text( $key ) {
		$value = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
		return sanitize_text_field( $value );
	}

	/**
	 * Sanitizes a posted US state field to a WooCommerce-compatible state code.
	 *
	 * @param string $key Posted key.
	 * @return string
	 */
	private function sanitize_post_state( $key ) {
		return $this->sanitize_state_code( $this->sanitize_post_text( $key ) );
	}

	/**
	 * Sanitizes a US state value to a known uppercase state code.
	 *
	 * @param string $value Submitted state value.
	 * @return string
	 */
	private function sanitize_state_code( $value ) {
		$state_code = strtoupper( sanitize_key( (string) $value ) );
		$states     = $this->get_us_state_options();

		return isset( $states[ $state_code ] ) ? $state_code : '';
	}

	/**
	 * Gets WooCommerce US state options with a hardcoded fallback.
	 *
	 * @return array<string,string>
	 */
	private function get_us_state_options() {
		if ( function_exists( 'WC' ) && WC() && isset( WC()->countries ) && is_callable( array( WC()->countries, 'get_states' ) ) ) {
			$woocommerce_states = WC()->countries->get_states( 'US' );

			if ( is_array( $woocommerce_states ) && ! empty( $woocommerce_states ) ) {
				return $woocommerce_states;
			}
		}

		return array(
			'AL' => __( 'Alabama', 'hfo-golf-registration' ),
			'AK' => __( 'Alaska', 'hfo-golf-registration' ),
			'AZ' => __( 'Arizona', 'hfo-golf-registration' ),
			'AR' => __( 'Arkansas', 'hfo-golf-registration' ),
			'CA' => __( 'California', 'hfo-golf-registration' ),
			'CO' => __( 'Colorado', 'hfo-golf-registration' ),
			'CT' => __( 'Connecticut', 'hfo-golf-registration' ),
			'DE' => __( 'Delaware', 'hfo-golf-registration' ),
			'DC' => __( 'District of Columbia', 'hfo-golf-registration' ),
			'FL' => __( 'Florida', 'hfo-golf-registration' ),
			'GA' => __( 'Georgia', 'hfo-golf-registration' ),
			'HI' => __( 'Hawaii', 'hfo-golf-registration' ),
			'ID' => __( 'Idaho', 'hfo-golf-registration' ),
			'IL' => __( 'Illinois', 'hfo-golf-registration' ),
			'IN' => __( 'Indiana', 'hfo-golf-registration' ),
			'IA' => __( 'Iowa', 'hfo-golf-registration' ),
			'KS' => __( 'Kansas', 'hfo-golf-registration' ),
			'KY' => __( 'Kentucky', 'hfo-golf-registration' ),
			'LA' => __( 'Louisiana', 'hfo-golf-registration' ),
			'ME' => __( 'Maine', 'hfo-golf-registration' ),
			'MD' => __( 'Maryland', 'hfo-golf-registration' ),
			'MA' => __( 'Massachusetts', 'hfo-golf-registration' ),
			'MI' => __( 'Michigan', 'hfo-golf-registration' ),
			'MN' => __( 'Minnesota', 'hfo-golf-registration' ),
			'MS' => __( 'Mississippi', 'hfo-golf-registration' ),
			'MO' => __( 'Missouri', 'hfo-golf-registration' ),
			'MT' => __( 'Montana', 'hfo-golf-registration' ),
			'NE' => __( 'Nebraska', 'hfo-golf-registration' ),
			'NV' => __( 'Nevada', 'hfo-golf-registration' ),
			'NH' => __( 'New Hampshire', 'hfo-golf-registration' ),
			'NJ' => __( 'New Jersey', 'hfo-golf-registration' ),
			'NM' => __( 'New Mexico', 'hfo-golf-registration' ),
			'NY' => __( 'New York', 'hfo-golf-registration' ),
			'NC' => __( 'North Carolina', 'hfo-golf-registration' ),
			'ND' => __( 'North Dakota', 'hfo-golf-registration' ),
			'OH' => __( 'Ohio', 'hfo-golf-registration' ),
			'OK' => __( 'Oklahoma', 'hfo-golf-registration' ),
			'OR' => __( 'Oregon', 'hfo-golf-registration' ),
			'PA' => __( 'Pennsylvania', 'hfo-golf-registration' ),
			'RI' => __( 'Rhode Island', 'hfo-golf-registration' ),
			'SC' => __( 'South Carolina', 'hfo-golf-registration' ),
			'SD' => __( 'South Dakota', 'hfo-golf-registration' ),
			'TN' => __( 'Tennessee', 'hfo-golf-registration' ),
			'TX' => __( 'Texas', 'hfo-golf-registration' ),
			'UT' => __( 'Utah', 'hfo-golf-registration' ),
			'VT' => __( 'Vermont', 'hfo-golf-registration' ),
			'VA' => __( 'Virginia', 'hfo-golf-registration' ),
			'WA' => __( 'Washington', 'hfo-golf-registration' ),
			'WV' => __( 'West Virginia', 'hfo-golf-registration' ),
			'WI' => __( 'Wisconsin', 'hfo-golf-registration' ),
			'WY' => __( 'Wyoming', 'hfo-golf-registration' ),
		);
	}

	/**
	 * Sanitizes a posted textarea field.
	 *
	 * @param string $key Posted key.
	 * @return string
	 */
	private function sanitize_post_textarea( $key ) {
		$value = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
		return sanitize_textarea_field( $value );
	}

	/**
	 * Sanitizes a posted count field.
	 *
	 * @param string $key Posted key.
	 * @return int
	 */
	private function sanitize_post_count( $key ) {
		return max( 0, absint( $this->sanitize_post_text( $key ) ) );
	}

	/**
	 * Sanitizes a posted checkbox field to a stored 1/0 string.
	 *
	 * @param string $key Posted key.
	 * @return string
	 */
	private function sanitize_post_checkbox( $key ) {
		$value = isset( $_POST[ $key ] ) ? sanitize_key( wp_unslash( $_POST[ $key ] ) ) : '';

		return in_array( $value, array( '1', 'yes', 'on', 'true' ), true ) ? '1' : '0';
	}

	/**
	 * Sanitizes a posted amount field.
	 *
	 * @param string $key Posted key.
	 * @return string
	 */
	private function sanitize_post_amount( $key ) {
		$value  = $this->sanitize_post_text( $key );
		$amount = (float) preg_replace( '/[^0-9.\-]/', '', $value );

		return number_format( max( 0, $amount ), 2, '.', '' );
	}

	/**
	 * Renders the form step header.
	 *
	 * @return void
	 */
	private function render_step_header() {
		?>
		<ol class="hfo-golf-registration-steps" data-hfo-golf-registration-steps>
			<li class="is-active" data-step-key="registration_type"><?php esc_html_e( 'Registration Type', 'hfo-golf-registration' ); ?></li>
			<li data-step-key="main_contact"><?php esc_html_e( 'Main Contact', 'hfo-golf-registration' ); ?></li>
			<li data-step-key="captain" data-team-label="<?php esc_attr_e( 'Captain / Player 1', 'hfo-golf-registration' ); ?>" data-individual-label="<?php esc_attr_e( 'Player 1', 'hfo-golf-registration' ); ?>"><?php esc_html_e( 'Captain / Player 1', 'hfo-golf-registration' ); ?></li>
			<li data-step-key="member_2"><?php esc_html_e( 'Member #2', 'hfo-golf-registration' ); ?></li>
			<li data-step-key="member_3"><?php esc_html_e( 'Member #3', 'hfo-golf-registration' ); ?></li>
			<li data-step-key="member_4"><?php esc_html_e( 'Member #4', 'hfo-golf-registration' ); ?></li>
			<li data-step-key="additional_guests"><?php esc_html_e( 'Additional Guests', 'hfo-golf-registration' ); ?></li>
			<li data-step-key="sponsorship"><?php esc_html_e( 'Sponsorship', 'hfo-golf-registration' ); ?></li>
			<li data-step-key="review"><?php esc_html_e( 'Review & Checkout', 'hfo-golf-registration' ); ?></li>
		</ol>
		<?php
	}

	/**
	 * Renders participant fields.
	 *
	 * @param string $prefix Participant prefix.
	 * @param string $legend Fieldset legend.
	 * @return void
	 */
	private function render_participant_fields( $prefix, $legend ) {
		?>
		<fieldset class="hfo-golf-registration-fieldset">
			<legend data-participant-legend data-team-label="<?php echo esc_attr( $legend ); ?>" data-individual-label="<?php esc_attr_e( 'Player 1', 'hfo-golf-registration' ); ?>"><?php echo esc_html( $legend ); ?></legend>
			<?php $this->render_text_field( $prefix . '_name', esc_html__( 'Name', 'hfo-golf-registration' ) ); ?>
			<?php $this->render_email_field( $prefix . '_email', esc_html__( 'Email', 'hfo-golf-registration' ) ); ?>
			<?php $this->render_text_field( $prefix . '_phone', esc_html__( 'Phone', 'hfo-golf-registration' ) ); ?>
			<?php $this->render_text_field( $prefix . '_address', esc_html__( 'Address', 'hfo-golf-registration' ) ); ?>
			<?php $this->render_text_field( $prefix . '_city', esc_html__( 'City', 'hfo-golf-registration' ) ); ?>
			<?php $this->render_state_select_field( $prefix . '_state', esc_html__( 'State', 'hfo-golf-registration' ) ); ?>
			<?php $this->render_text_field( $prefix . '_zip', esc_html__( 'ZIP', 'hfo-golf-registration' ) ); ?>
			<?php $this->render_text_field( $prefix . '_handicap', esc_html__( 'Handicap', 'hfo-golf-registration' ), true, 50 ); ?>
			<input type="hidden" name="<?php echo esc_attr( $prefix . '_golf_selected' ); ?>" value="1" />
			<?php $this->render_checkbox_field( $prefix . '_lunch_selected', esc_html__( 'Lunch', 'hfo-golf-registration' ), true ); ?>
			<?php $this->render_checkbox_field( $prefix . '_dinner_selected', esc_html__( 'Dinner', 'hfo-golf-registration' ), true ); ?>
		</fieldset>
		<?php
	}

	/**
	 * Renders a text input field.
	 *
	 * @param string $name Field name.
	 * @param string $label Field label.
	 * @param bool   $required Whether the field is required.
	 * @return void
	 */
	private function render_text_field( $name, $label, $required = false, $maxlength = 0 ) {
		$this->render_input_field( $name, $label, 'text', $required, '', $maxlength );
	}

	/**
	 * Renders an email input field.
	 *
	 * @param string $name Field name.
	 * @param string $label Field label.
	 * @param bool   $required Whether the field is required.
	 * @return void
	 */
	private function render_email_field( $name, $label, $required = false ) {
		$this->render_input_field( $name, $label, 'email', $required );
	}

	/**
	 * Renders a number input field.
	 *
	 * @param string $name Field name.
	 * @param string $label Field label.
	 * @param string $step Number step.
	 * @return void
	 */
	private function render_number_field( $name, $label, $step = '1' ) {
		$this->render_input_field( $name, $label, 'number', false, $step );
	}

	/**
	 * Renders a checkbox field.
	 *
	 * @param string $name Field name.
	 * @param string $label Field label.
	 * @param bool   $checked Whether the checkbox is checked by default.
	 * @return void
	 */
	private function render_checkbox_field( $name, $label, $checked = false ) {
		?>
		<p class="hfo-golf-registration-field hfo-golf-registration-field--checkbox">
			<label for="<?php echo esc_attr( $name ); ?>">
				<input id="<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" type="checkbox" value="1"<?php checked( $checked ); ?> />
				<?php echo esc_html( $label ); ?>
			</label>
		</p>
		<?php
	}

	/**
	 * Renders a basic input field.
	 *
	 * @param string $name Field name.
	 * @param string $label Field label.
	 * @param string $type Input type.
	 * @param bool   $required Whether the field is required.
	 * @param string $step Number step.
	 * @return void
	 */
	private function render_input_field( $name, $label, $type, $required = false, $step = '', $maxlength = 0 ) {
		?>
		<p class="hfo-golf-registration-field">
			<label for="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label>
			<input id="<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" type="<?php echo esc_attr( $type ); ?>"<?php echo $required ? ' required' : ''; ?><?php echo 'number' === $type ? ' min="0"' : ''; ?><?php echo '' !== $step ? ' step="' . esc_attr( $step ) . '"' : ''; ?><?php echo $maxlength > 0 ? ' maxlength="' . esc_attr( $maxlength ) . '"' : ''; ?> />
		</p>
		<?php
	}

	/**
	 * Renders a US state select field using WooCommerce-compatible state codes.
	 *
	 * @param string $field_name     Field name.
	 * @param string $label          Field label.
	 * @param string $selected_value Selected state code.
	 * @return void
	 */
	private function render_state_select_field( $field_name, $label, $selected_value = '' ) {
		if ( '' === $selected_value && isset( $_POST[ $field_name ] ) ) {
			$selected_value = $this->sanitize_post_state( $field_name );
		} else {
			$selected_value = $this->sanitize_state_code( $selected_value );
		}

		?>
		<p class="hfo-golf-registration-field">
			<label for="<?php echo esc_attr( $field_name ); ?>"><?php echo esc_html( $label ); ?></label>
			<select id="<?php echo esc_attr( $field_name ); ?>" name="<?php echo esc_attr( $field_name ); ?>">
				<option value=""><?php esc_html_e( 'Select a state', 'hfo-golf-registration' ); ?></option>
				<?php foreach ( $this->get_us_state_options() as $state_code => $state_name ) : ?>
					<option value="<?php echo esc_attr( $state_code ); ?>"<?php selected( $selected_value, $state_code ); ?>><?php echo esc_html( $state_name ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<?php
	}

	/**
	 * Renders a select field.
	 *
	 * @param string               $name Field name.
	 * @param string               $label Field label.
	 * @param array<string,string> $options Select options.
	 * @param bool                 $required Whether the field is required.
	 * @return void
	 */
	private function render_select_field( $name, $label, $options, $required = false ) {
		?>
		<p class="hfo-golf-registration-field">
			<label for="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label>
			<select id="<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>"<?php echo $required ? ' required' : ''; ?>>
				<?php foreach ( $options as $value => $option_label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $option_label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<?php
	}

	/**
	 * Renders a textarea field.
	 *
	 * @param string $name Field name.
	 * @param string $label Field label.
	 * @return void
	 */
	private function render_textarea_field( $name, $label, $help = '' ) {
		?>
		<p class="hfo-golf-registration-field hfo-golf-registration-field--wide">
			<label for="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label>
			<textarea id="<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" rows="4"></textarea>
			<?php if ( '' !== $help ) : ?><span class="description"><?php echo esc_html( $help ); ?></span><?php endif; ?>
		</p>
		<?php
	}
}

