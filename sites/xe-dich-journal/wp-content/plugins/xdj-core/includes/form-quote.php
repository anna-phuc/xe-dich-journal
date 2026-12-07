<?php
/**
 * CR-01.6 – Trip quote request on every destination: xdj_core_quote_form( $destination_id )
 * (called by the theme inside section#quote) + admin-post handler.
 *
 * A quote request is a lead only: no payment, no booking, no email to the visitor.
 * Estimate = cost per day × days × (adults + 0.5 × children), shown live by assets/js/quote.js
 * and always recalculated on the server.
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * A choice list from Settings → Xê Dịch Journal → Forms (BE-XDJ-07), the default list when the stored one is unusable.
 *
 * @param string $key Setting key.
 * @return array<string,string>
 */
function xdj_core_quote_choices( $key ) {
	$list = xdj_core_setting( $key );
	return is_array( $list ) && $list ? $list : xdj_core_settings_defaults()[ $key ];
}

/**
 * Budget choices (per person): "No preference" first, then the list from the settings.
 *
 * @return array<string,string>
 */
function xdj_core_quote_budgets() {
	return array( '' => __( 'No preference', 'xdj' ) ) + xdj_core_quote_choices( 'quote_budgets' );
}

/**
 * Interest choices (from the settings).
 *
 * @return array<string,string>
 */
function xdj_core_quote_interests() {
	return xdj_core_quote_choices( 'quote_interests' );
}

/**
 * Numeric limits of the trip fields.
 *
 * @return array<string,array{min:int,max:int,default:int}>
 */
function xdj_core_quote_limits() {
	return array(
		'days'     => array(
			'min'     => 1,
			'max'     => 30,
			'default' => 7,
		),
		'adults'   => array(
			'min'     => 1,
			'max'     => 12,
			'default' => 2,
		),
		'children' => array(
			'min'     => 0,
			'max'     => 8,
			'default' => 0,
		),
	);
}

/**
 * Whether an ID is a published destination.
 *
 * @param int $id Post ID.
 * @return bool
 */
function xdj_core_is_live_destination( $id ) {
	return $id > 0 && 'destination' === get_post_type( $id ) && 'publish' === get_post_status( $id );
}

/**
 * Rough estimate in USD (0 when the destination has no daily cost).
 *
 * @param int $destination_id Destination.
 * @param int $days           Days.
 * @param int $adults         Adults.
 * @param int $children       Children.
 * @return int
 */
function xdj_core_quote_estimate( $destination_id, $days, $adults, $children ) {
	$per_day = (int) get_post_meta( $destination_id, 'xdj_cost_per_day', true );

	return (int) round( $per_day * $days * ( $adults + 0.5 * $children ) );
}

/**
 * Estimate sentence (plain text).
 *
 * @param int $amount USD.
 * @return string
 */
function xdj_core_quote_estimate_text( $amount ) {
	/* translators: %s: estimated total in US dollars, e.g. 630. */
	return sprintf( __( 'Estimated from $%s – a local expert will confirm the final price.', 'xdj' ), number_format_i18n( $amount ) );
}

/**
 * Today in the site's timezone (Y-m-d).
 *
 * @return string
 */
function xdj_core_today() {
	return wp_date( 'Y-m-d' );
}

/**
 * Message after a quote request was sent: thank-you text, reference (when known) and reply time,
 * from Settings → Xê Dịch Journal → Forms (BE-XDJ-07). Also used by the static demo (includes/static-demo.php).
 *
 * @param string $ref Reference such as XDJ-202642, or '' (hand-made URL: generic thank-you).
 * @return string Plain text.
 */
function xdj_core_quote_success_message( $ref ) {
	$success = array( (string) xdj_core_setting( 'quote_thanks' ) );
	if ( '' !== (string) $ref ) {
		/* translators: %s: reference number such as XDJ-202642. */
		$success[] = sprintf( __( 'Your reference is %s.', 'xdj' ), $ref );
	}
	/* translators: %s: reply time from the settings, e.g. "within two working days". */
	$success[] = sprintf( __( 'A local expert will reply %s.', 'xdj' ), xdj_core_setting( 'quote_reply' ) );

	return trim( implode( ' ', $success ) );
}

/**
 * Print the quote form for a destination.
 *
 * @param int $destination_id Destination ID.
 * @return void
 */
function xdj_core_quote_form( $destination_id ) {
	$destination_id = (int) $destination_id;
	if ( ! xdj_core_is_live_destination( $destination_id ) ) {
		return;
	}

	$state  = xdj_core_form_state( 'quote' );
	$values = 'error' === $state['status'] ? $state['values'] : array();
	$errors = $state['errors'];
	$limits = xdj_core_quote_limits();
	$val    = static function ( $key, $fallback = '' ) use ( $values ) {
		return isset( $values[ $key ] ) ? $values[ $key ] : $fallback;
	};
	$err    = static function ( $key ) use ( $errors ) {
		return isset( $errors[ $key ] ) ? $errors[ $key ] : '';
	};

	$days     = (int) $val( 'days', $limits['days']['default'] );
	$adults   = (int) $val( 'adults', $limits['adults']['default'] );
	$children = (int) $val( 'children', $limits['children']['default'] );
	$per_day  = (int) get_post_meta( $destination_id, 'xdj_cost_per_day', true );
	$estimate = xdj_core_quote_estimate( $destination_id, min( 30, max( 1, $days ) ), min( 12, max( 1, $adults ) ), min( 8, max( 0, $children ) ) );
	$today    = xdj_core_today();
	$max_date = wp_date( 'Y-m-d', strtotime( '+2 years' ) );

	$success = xdj_core_quote_success_message( $state['ref'] );

	wp_enqueue_script( 'xdj-core-quote' );
	?>
	<div class="xdj-quote__form">
		<?php xdj_core_form_status( 'quote', $state, $success ); ?>
		<form class="xdj-form" id="xdj-quote-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" novalidate data-cost-per-day="<?php echo esc_attr( (string) $per_day ); ?>">
			<?php xdj_core_form_hidden_fields( 'quote' ); ?>
			<input type="hidden" name="destination_id" value="<?php echo esc_attr( (string) $destination_id ); ?>">
			<p class="xdj-form-note"><?php esc_html_e( 'Fields marked * are required.', 'xdj' ); ?></p>
			<div class="xdj-form__row">
				<?php
				xdj_core_form_field(
					array(
						'form'     => 'quote',
						'name'     => 'name',
						'label'    => __( 'Name', 'xdj' ),
						'required' => true,
						'value'    => $val( 'name' ),
						'error'    => $err( 'name' ),
						'attrs'    => array(
							'autocomplete' => 'name',
							'maxlength'    => 80,
						),
					)
				);
				xdj_core_form_field(
					array(
						'form'     => 'quote',
						'name'     => 'email',
						'label'    => __( 'Email', 'xdj' ),
						'type'     => 'email',
						'required' => true,
						'value'    => $val( 'email' ),
						'error'    => $err( 'email' ),
						'attrs'    => array(
							'autocomplete' => 'email',
							'maxlength'    => 100,
						),
					)
				);
				xdj_core_form_field(
					array(
						'form'  => 'quote',
						'name'  => 'phone',
						'label' => __( 'Phone (optional)', 'xdj' ),
						'type'  => 'tel',
						'value' => $val( 'phone' ),
						'error' => $err( 'phone' ),
						'attrs' => array(
							'autocomplete' => 'tel',
							'maxlength'    => 20,
						),
					)
				);
				xdj_core_form_field(
					array(
						'form'     => 'quote',
						'name'     => 'start_date',
						'label'    => __( 'Start date', 'xdj' ),
						'type'     => 'date',
						'required' => true,
						'value'    => $val( 'start_date' ),
						'error'    => $err( 'start_date' ),
						'attrs'    => array(
							'min' => $today,
							'max' => $max_date,
						),
					)
				);
				?>
			</div>
			<div class="xdj-form__row xdj-form__row--3">
				<?php
				$labels = array(
					'days'     => __( 'Trip length (days)', 'xdj' ),
					'adults'   => __( 'Adults', 'xdj' ),
					'children' => __( 'Children', 'xdj' ),
				);
				foreach ( $labels as $key => $label ) {
					xdj_core_form_field(
						array(
							'form'     => 'quote',
							'name'     => $key,
							'label'    => $label,
							'type'     => 'number',
							'required' => 'children' !== $key,
							'value'    => $val( $key, $limits[ $key ]['default'] ),
							'error'    => $err( $key ),
							'attrs'    => array(
								'min'       => $limits[ $key ]['min'],
								'max'       => $limits[ $key ]['max'],
								'step'      => 1,
								'inputmode' => 'numeric',
							),
						)
					);
				}
				?>
			</div>
			<?php
			xdj_core_form_field(
				array(
					'form'    => 'quote',
					'name'    => 'budget',
					'label'   => __( 'Budget per person', 'xdj' ),
					'type'    => 'select',
					'value'   => $val( 'budget' ),
					'error'   => $err( 'budget' ),
					'options' => xdj_core_quote_budgets(),
				)
			);

			$picked = (array) $val( 'interests', array() );
			?>
			<fieldset class="xdj-field xdj-fieldset">
				<legend><?php esc_html_e( 'Interests', 'xdj' ); ?></legend>
				<div class="xdj-checks">
					<?php foreach ( xdj_core_quote_interests() as $key => $label ) : ?>
						<div class="xdj-check">
							<input type="checkbox" id="xdj-quote-int-<?php echo esc_attr( $key ); ?>" name="interests[]" value="<?php echo esc_attr( $key ); ?>"<?php checked( in_array( $key, $picked, true ) ); ?>>
							<label for="xdj-quote-int-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
						</div>
					<?php endforeach; ?>
				</div>
			</fieldset>
			<?php
			xdj_core_form_field(
				array(
					'form'  => 'quote',
					'name'  => 'notes',
					'label' => __( 'Notes (optional)', 'xdj' ),
					'type'  => 'textarea',
					'value' => $val( 'notes' ),
					'error' => $err( 'notes' ),
					'hint'  => __( 'Pace, places you already know, dietary needs… Up to 1,500 characters.', 'xdj' ),
					'attrs' => array(
						'maxlength' => 1500,
						'rows'      => 4,
					),
				)
			);
			?>
			<?php if ( $per_day ) : ?>
				<div class="xdj-estimate">
					<p class="xdj-estimate__label"><?php esc_html_e( 'Rough estimate for your group', 'xdj' ); ?></p>
					<p class="xdj-estimate__value" id="xdj-quote-estimate" aria-live="polite"><?php echo esc_html( xdj_core_quote_estimate_text( $estimate ) ); ?></p>
					<p class="xdj-estimate__note">
						<?php
						/* translators: %s: cost per day in US dollars. */
						echo esc_html( sprintf( __( 'Based on about $%s per adult per day (children count as half). Not a binding price.', 'xdj' ), number_format_i18n( $per_day ) ) );
						?>
					</p>
				</div>
			<?php endif; ?>
			<?php
			xdj_core_form_field(
				array(
					'form'     => 'quote',
					'name'     => 'consent',
					'label'    => xdj_core_consent_label( __( 'I agree that the site may store these details to prepare my quote, as described in the', 'xdj' ) ),
					'type'     => 'checkbox',
					'required' => true,
					'value'    => $val( 'consent' ),
					'error'    => $err( 'consent' ),
				)
			);
			?>
			<button class="xdj-btn" type="submit"><?php esc_html_e( 'Request my free quote', 'xdj' ); ?></button>
		</form>
	</div>
	<?php
}

/**
 * Register the small estimate script (enqueued only where the form is printed).
 *
 * @return void
 */
function xdj_core_register_quote_script() {
	$file = XDJ_CORE_DIR . 'assets/js/quote.js';
	wp_register_script(
		'xdj-core-quote',
		plugins_url( 'assets/js/quote.js', XDJ_CORE_FILE ),
		array(),
		XDJ_CORE_VERSION . '.' . ( file_exists( $file ) ? (string) filemtime( $file ) : '0' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_localize_script(
		'xdj-core-quote',
		'xdjQuote',
		array(
			/* translators: %s: estimated total in US dollars. Keep the placeholder. */
			'template' => __( 'Estimated from $%s – a local expert will confirm the final price.', 'xdj' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'xdj_core_register_quote_script' );

/**
 * Integer field within limits; returns null when missing or out of range.
 *
 * @param string $key Field.
 * @param int    $min Min.
 * @param int    $max Max.
 * @return int|null
 */
function xdj_core_post_int( $key, $min, $max ) {
	$raw = trim( (string) xdj_core_post( $key ) );
	if ( '' === $raw || ! preg_match( '/^\d+$/', $raw ) ) {
		return null;
	}
	$num = (int) $raw;

	return ( $num < $min || $num > $max ) ? null : $num;
}

/**
 * Handle a quote request.
 *
 * @return void
 */
function xdj_core_quote_handle() {
	$limits    = xdj_core_quote_limits();
	$budgets   = xdj_core_quote_budgets();
	$interests = xdj_core_quote_interests();

	$raw_email = trim( xdj_core_post( 'email' ) );

	$values = array(
		'destination_id' => absint( xdj_core_post( 'destination_id' ) ),
		'name'           => trim( (string) xdj_core_post( 'name' ) ),
		'email'          => sanitize_text_field( $raw_email ),
		'phone'          => trim( (string) xdj_core_post( 'phone' ) ),
		'start_date'     => trim( (string) xdj_core_post( 'start_date' ) ),
		'days'           => trim( (string) xdj_core_post( 'days' ) ),
		'adults'         => trim( (string) xdj_core_post( 'adults' ) ),
		'children'       => trim( (string) xdj_core_post( 'children' ) ),
		'budget'         => (string) xdj_core_post( 'budget', 'sanitize_key' ),
		'interests'      => xdj_core_post_list( 'interests', array_keys( $interests ) ),
		'notes'          => trim( (string) xdj_core_post( 'notes', 'sanitize_textarea_field' ) ),
		'consent'        => '1' === xdj_core_post( 'consent' ) ? '1' : '',
	);

	xdj_core_form_guard( 'quote', $values );
	xdj_core_form_check_content( 'quote', array( 'name' ), array( 'notes' ) );
	$line_breaks = xdj_core_form_header_fields( 'quote', array( 'name', 'email' ) );

	$destination_id = $values['destination_id'];
	if ( ! xdj_core_is_live_destination( $destination_id ) ) {
		xdj_core_form_fail( 'quote', $values, array( '_form' => __( 'This destination is not available for quotes. Please choose another destination.', 'xdj' ) ) );
	}

	$errors = array();
	$len    = xdj_core_strlen( $values['name'] );
	if ( 0 === $len ) {
		$errors['name'] = __( 'Please enter your name.', 'xdj' );
	} elseif ( in_array( 'name', $line_breaks, true ) ) {
		$errors['name'] = __( 'Please enter your name on one line.', 'xdj' );
	} elseif ( $len < 2 || $len > 80 ) {
		$errors['name'] = __( 'Your name should be between 2 and 80 characters.', 'xdj' );
	}

	$email = sanitize_email( $raw_email );
	if ( '' === $raw_email ) {
		$errors['email'] = __( 'Please enter your email address.', 'xdj' );
	} elseif ( ! is_email( $email ) || $email !== $raw_email || ! xdj_core_form_email_ok( xdj_core_post_raw( 'email' ) ) ) {
		$errors['email'] = __( 'Please enter a valid email address, like name@example.com.', 'xdj' );
	}

	if ( '' !== $values['phone'] && ! preg_match( '/^[0-9 +\-()]{7,20}$/', $values['phone'] ) ) {
		$errors['phone'] = __( 'Please use 7 to 20 characters: digits, spaces, +, - and brackets.', 'xdj' );
	}

	$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $values['start_date'], wp_timezone() );
	if ( '' === $values['start_date'] ) {
		$errors['start_date'] = __( 'Please choose a start date.', 'xdj' );
	} elseif ( ! $date || $date->format( 'Y-m-d' ) !== $values['start_date'] ) {
		$errors['start_date'] = __( 'Please enter the date as YYYY-MM-DD.', 'xdj' );
	} elseif ( $values['start_date'] < xdj_core_today() ) {
		$errors['start_date'] = __( 'The start date is in the past. Please choose today or a later date.', 'xdj' );
	} elseif ( $values['start_date'] > wp_date( 'Y-m-d', strtotime( '+2 years' ) ) ) {
		$errors['start_date'] = __( 'We can only plan trips up to two years ahead.', 'xdj' );
	}

	$days     = xdj_core_post_int( 'days', $limits['days']['min'], $limits['days']['max'] );
	$adults   = xdj_core_post_int( 'adults', $limits['adults']['min'], $limits['adults']['max'] );
	$children = '' === $values['children'] ? 0 : xdj_core_post_int( 'children', $limits['children']['min'], $limits['children']['max'] );
	if ( null === $days ) {
		$errors['days'] = __( 'Trip length must be between 1 and 30 days.', 'xdj' );
	}
	if ( null === $adults ) {
		$errors['adults'] = __( 'Please include at least 1 adult (12 at most).', 'xdj' );
	}
	if ( null === $children ) {
		$errors['children'] = __( 'Children must be a number from 0 to 8.', 'xdj' );
	}

	if ( ! isset( $budgets[ $values['budget'] ] ) ) {
		$values['budget'] = '';
	}
	if ( xdj_core_strlen( $values['notes'] ) > 1500 ) {
		$errors['notes'] = __( 'Your notes are too long – please keep them under 1,500 characters.', 'xdj' );
	}
	if ( '1' !== $values['consent'] ) {
		$errors['consent'] = __( 'Please agree to the privacy policy so we can prepare your quote.', 'xdj' );
	}

	if ( $errors ) {
		xdj_core_form_fail( 'quote', $values, $errors );
	}

	xdj_core_form_check_rate( 'quote', $values );

	// Raw title (no texturize entities) for the plain-text email and the record title.
	$destination = wp_specialchars_decode( (string) get_post_field( 'post_title', $destination_id, 'raw' ), ENT_QUOTES );
	$estimate    = xdj_core_quote_estimate( $destination_id, (int) $days, (int) $adults, (int) $children );
	$picked      = array_map(
		static function ( $key ) use ( $interests ) {
			return $interests[ $key ];
		},
		$values['interests']
	);

	$id = xdj_core_create_inquiry(
		'quote',
		/* translators: 1: destination, 2: visitor name. */
		sprintf( __( 'Quote request – %1$s – %2$s', 'xdj' ), $destination, $values['name'] ),
		array(
			'name'           => $values['name'],
			'email'          => $email,
			'phone'          => $values['phone'],
			'destination_id' => $destination_id,
			'start_date'     => $values['start_date'],
			'days'           => (int) $days,
			'adults'         => (int) $adults,
			'children'       => (int) $children,
			'budget'         => $values['budget'] ? $budgets[ $values['budget'] ] : '',
			'interests'      => $picked,
			'notes'          => $values['notes'],
			'estimate'       => $estimate,
			'consent'        => time(),
			'source'         => xdj_core_form_return_url(),
		)
	);
	if ( ! $id ) {
		xdj_core_form_fail( 'quote', $values, array( '_form' => __( 'Sorry, your request could not be saved. Please try again later.', 'xdj' ) ) );
	}
	xdj_core_rate_hit();

	$ref = 'XDJ-' . wp_date( 'Y' ) . $id;
	update_post_meta( $id, 'xdj_inquiry_ref', $ref );
	wp_update_post(
		array(
			'ID'         => $id,
			/* translators: 1: reference, 2: destination, 3: visitor name. */
			'post_title' => sprintf( __( '%1$s – %2$s – %3$s', 'xdj' ), $ref, $destination, $values['name'] ),
		)
	);

	xdj_core_notify(
		'quote',
		/* translators: 1: destination, 2: reference. */
		sprintf( __( 'Quote request – %1$s – %2$s', 'xdj' ), $destination, $ref ),
		array(
			__( 'Reference', 'xdj' )         => $ref,
			__( 'Destination', 'xdj' )       => $destination,
			__( 'Name', 'xdj' )              => $values['name'],
			__( 'Email', 'xdj' )             => $email,
			__( 'Phone', 'xdj' )             => $values['phone'],
			__( 'Start date', 'xdj' )        => $values['start_date'],
			__( 'Trip length', 'xdj' )       => (int) $days,
			__( 'Adults', 'xdj' )            => (int) $adults,
			__( 'Children', 'xdj' )          => (int) $children,
			__( 'Budget per person', 'xdj' ) => $values['budget'] ? $budgets[ $values['budget'] ] : '',
			__( 'Interests', 'xdj' )         => implode( ', ', $picked ),
			__( 'Notes', 'xdj' )             => $values['notes'] ? "\n" . $values['notes'] . "\n" : '',
			__( 'Estimate (USD)', 'xdj' )    => $estimate ? '$' . number_format_i18n( $estimate ) : '',
			__( 'Admin', 'xdj' )             => admin_url( 'post.php?post=' . $id . '&action=edit' ),
		),
		$email
	);

	xdj_core_form_redirect(
		'quote',
		'sent',
		array(
			'xdj_ref' => $ref,
			'xdj_sig' => xdj_core_form_ref_sig( $ref ),
		)
	);
}
add_action( 'admin_post_nopriv_xdj_core_quote', 'xdj_core_quote_handle' );
add_action( 'admin_post_xdj_core_quote', 'xdj_core_quote_handle' );
