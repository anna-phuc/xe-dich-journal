<?php
/**
 * CR-01.1 – Contact form: shortcode [xdj_contact_form] + admin-post handler.
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Topic choices (Settings → Xê Dịch Journal → Forms; BE-XDJ-07).
 *
 * @return array<string,string>
 */
function xdj_core_contact_topics() {
	$topics = xdj_core_setting( 'contact_topics' );
	return is_array( $topics ) && $topics ? $topics : xdj_core_settings_defaults()['contact_topics'];
}

/**
 * Message after a contact message was sent: thank-you text + reply-time promise (both from the settings).
 *
 * @return string Plain text.
 */
function xdj_core_contact_success_message() {
	/* translators: %s: reply time from the settings, e.g. "within a week". */
	return trim( xdj_core_setting( 'contact_thanks' ) . ' ' . sprintf( __( 'We usually reply %s.', 'xdj' ), xdj_core_setting( 'contact_reply' ) ) );
}

/**
 * Shortcode output.
 *
 * @return string
 */
function xdj_core_contact_shortcode() {
	$state  = xdj_core_form_state( 'contact' );
	$values = 'error' === $state['status'] ? $state['values'] : array();
	$errors = $state['errors'];
	$val    = static function ( $key, $fallback = '' ) use ( $values ) {
		return isset( $values[ $key ] ) ? $values[ $key ] : $fallback;
	};
	$err    = static function ( $key ) use ( $errors ) {
		return isset( $errors[ $key ] ) ? $errors[ $key ] : '';
	};

	ob_start();
	?>
	<section class="xdj-form-card" id="contact-form" aria-labelledby="xdj-contact-h">
		<h2 id="xdj-contact-h"><?php esc_html_e( 'Send us a message', 'xdj' ); ?></h2>
		<p class="xdj-form-note"><?php esc_html_e( 'Fields marked * are required.', 'xdj' ); ?></p>
		<?php xdj_core_form_status( 'contact', $state, xdj_core_contact_success_message() ); ?>
		<form class="xdj-form" id="xdj-contact-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" novalidate>
			<?php xdj_core_form_hidden_fields( 'contact' ); ?>
			<div class="xdj-form__row">
				<?php
				xdj_core_form_field(
					array(
						'form'     => 'contact',
						'name'     => 'name',
						'label'    => __( 'Name', 'xdj' ),
						'required' => true,
						'value'    => $val( 'name' ),
						'error'    => $err( 'name' ),
						'attrs'    => array(
							'autocomplete' => 'name',
							'minlength'    => 2,
							'maxlength'    => 80,
						),
					)
				);
				xdj_core_form_field(
					array(
						'form'     => 'contact',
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
				?>
			</div>
			<?php
			xdj_core_form_field(
				array(
					'form'    => 'contact',
					'name'    => 'topic',
					'label'   => __( 'Topic', 'xdj' ),
					'type'    => 'select',
					'value'   => $val( 'topic', (string) array_key_first( xdj_core_contact_topics() ) ),
					'error'   => $err( 'topic' ),
					'options' => xdj_core_contact_topics(),
				)
			);
			xdj_core_form_field(
				array(
					'form'     => 'contact',
					'name'     => 'message',
					'label'    => __( 'Message', 'xdj' ),
					'type'     => 'textarea',
					'required' => true,
					'value'    => $val( 'message' ),
					'error'    => $err( 'message' ),
					'hint'     => __( '20 to 2,000 characters.', 'xdj' ),
					'attrs'    => array(
						'minlength' => 20,
						'maxlength' => 2000,
						'rows'      => 6,
					),
				)
			);
			xdj_core_form_field(
				array(
					'form'     => 'contact',
					'name'     => 'consent',
					'label'    => xdj_core_consent_label( __( 'I agree that the site may store my message to reply to me, as described in the', 'xdj' ) ),
					'type'     => 'checkbox',
					'required' => true,
					'value'    => $val( 'consent' ),
					'error'    => $err( 'consent' ),
				)
			);
			?>
			<button class="xdj-btn" type="submit"><?php esc_html_e( 'Send message', 'xdj' ); ?></button>
		</form>
	</section>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'xdj_contact_form', 'xdj_core_contact_shortcode' );

/**
 * Handle a contact submission (logged-in or not).
 *
 * @return void
 */
function xdj_core_contact_handle() {
	$topics    = xdj_core_contact_topics();
	$values    = array(
		'name'    => trim( (string) xdj_core_post( 'name' ) ),
		'email'   => trim( (string) xdj_core_post( 'email', 'sanitize_email' ) ),
		'topic'   => (string) xdj_core_post( 'topic', 'sanitize_key' ),
		'message' => trim( (string) xdj_core_post( 'message', 'sanitize_textarea_field' ) ),
		'consent' => '1' === xdj_core_post( 'consent' ) ? '1' : '',
	);
	$raw_email = trim( xdj_core_post( 'email' ) );

	xdj_core_form_guard( 'contact', $values );
	xdj_core_form_check_content( 'contact', array( 'name' ), array( 'message' ) );
	$line_breaks = xdj_core_form_header_fields( 'contact', array( 'name', 'email' ) );

	$errors = array();
	$len    = xdj_core_strlen( $values['name'] );
	if ( 0 === $len ) {
		$errors['name'] = __( 'Please enter your name.', 'xdj' );
	} elseif ( in_array( 'name', $line_breaks, true ) ) {
		$errors['name'] = __( 'Please enter your name on one line.', 'xdj' );
	} elseif ( $len < 2 || $len > 80 ) {
		$errors['name'] = __( 'Your name should be between 2 and 80 characters.', 'xdj' );
	}
	if ( '' === $raw_email ) {
		$errors['email'] = __( 'Please enter your email address.', 'xdj' );
	} elseif ( ! is_email( $values['email'] ) || $values['email'] !== $raw_email || ! xdj_core_form_email_ok( xdj_core_post_raw( 'email' ) ) ) {
		$errors['email'] = __( 'Please enter a valid email address, like name@example.com.', 'xdj' );
	}
	if ( ! isset( $topics[ $values['topic'] ] ) ) {
		$values['topic'] = (string) array_key_first( $topics );
	}
	$len = xdj_core_strlen( $values['message'] );
	if ( 0 === $len ) {
		$errors['message'] = __( 'Please write a message.', 'xdj' );
	} elseif ( $len < 20 ) {
		$errors['message'] = __( 'Your message is a little short – please use at least 20 characters.', 'xdj' );
	} elseif ( $len > 2000 ) {
		$errors['message'] = __( 'Your message is too long – please keep it under 2,000 characters.', 'xdj' );
	}
	if ( '1' !== $values['consent'] ) {
		$errors['consent'] = __( 'Please agree to the privacy policy so we can store your message.', 'xdj' );
	}

	if ( $errors ) {
		if ( isset( $errors['email'] ) ) {
			$values['email'] = sanitize_text_field( $raw_email );
		}
		xdj_core_form_fail( 'contact', $values, $errors );
	}

	xdj_core_form_check_rate( 'contact', $values );

	$id = xdj_core_create_inquiry(
		'contact',
		/* translators: %s: sender name. */
		sprintf( __( 'Contact message from %s', 'xdj' ), $values['name'] ),
		array(
			'name'    => $values['name'],
			'email'   => $values['email'],
			'topic'   => $topics[ $values['topic'] ],
			'message' => $values['message'],
			'consent' => time(),
			'source'  => xdj_core_form_return_url(),
		)
	);
	if ( ! $id ) {
		xdj_core_form_fail( 'contact', $values, array( '_form' => __( 'Sorry, your message could not be saved. Please try again later.', 'xdj' ) ) );
	}
	xdj_core_rate_hit();

	xdj_core_notify(
		'contact',
		/* translators: %s: sender name. */
		sprintf( __( 'New contact message from %s', 'xdj' ), $values['name'] ),
		array(
			__( 'Name', 'xdj' )    => $values['name'],
			__( 'Email', 'xdj' )   => $values['email'],
			__( 'Topic', 'xdj' )   => $topics[ $values['topic'] ],
			__( 'Message', 'xdj' ) => "\n" . $values['message'] . "\n",
			__( 'Admin', 'xdj' )   => admin_url( 'post.php?post=' . $id . '&action=edit' ),
		),
		$values['email']
	);

	xdj_core_form_redirect( 'contact', 'sent' );
}
add_action( 'admin_post_nopriv_xdj_core_contact', 'xdj_core_contact_handle' );
add_action( 'admin_post_xdj_core_contact', 'xdj_core_contact_handle' );
