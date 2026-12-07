<?php
/**
 * CR-01.2 – Newsletter sign-up: xdj_core_newsletter_form() (called by the theme's Subscribe band)
 * + admin-post handler. One `xdj_inquiry` (type newsletter) per email address.
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Print the sign-up form: label on top, email + button on one row, privacy line, live status.
 *
 * @return void
 */
function xdj_core_newsletter_form() {
	$state = xdj_core_form_state( 'newsletter' );
	$value = ( 'error' === $state['status'] && isset( $state['values']['email'] ) ) ? (string) $state['values']['email'] : '';
	$error = isset( $state['errors']['email'] ) ? (string) $state['errors']['email'] : '';

	$described = array( 'xdj-sub-hint' );
	if ( $error ) {
		array_unshift( $described, 'xdj-sub-email-err' );
	}
	?>
	<form class="xdj-subform" id="xdj-subscribe-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" novalidate>
		<?php xdj_core_form_hidden_fields( 'newsletter' ); ?>
		<label for="xdj-sub-email"><?php esc_html_e( 'Email address', 'xdj' ); ?><span class="xdj-req" aria-hidden="true">*</span><span class="screen-reader-text"> <?php esc_html_e( '(required)', 'xdj' ); ?></span></label>
		<div class="xdj-subform__row">
			<input id="xdj-sub-email" type="email" name="email" value="<?php echo esc_attr( $value ); ?>" autocomplete="email" maxlength="100" placeholder="<?php esc_attr_e( 'you@example.com', 'xdj' ); ?>" required aria-describedby="<?php echo esc_attr( implode( ' ', $described ) ); ?>"<?php echo $error ? ' aria-invalid="true"' : ''; ?>>
			<button class="xdj-btn" type="submit"><?php esc_html_e( 'Subscribe', 'xdj' ); ?></button>
		</div>
		<?php
		if ( $error ) {
			echo xdj_core_form_error_html( 'xdj-sub-email-err', $error ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in xdj_core_form_error_html().
		}
		?>
		<p class="xdj-hint" id="xdj-sub-hint"><?php esc_html_e( "We'll only use your email to send the newsletter.", 'xdj' ); ?></p>
		<?php xdj_core_form_status( 'newsletter', $state, (string) xdj_core_setting( 'newsletter_thanks' ) ); ?>
	</form>
	<?php
}

/**
 * Existing newsletter inquiry for an email address.
 *
 * @param string $email Lower-case email.
 * @return int Post ID or 0.
 */
function xdj_core_find_subscriber( $email ) {
	$ids = get_posts(
		array(
			'post_type'        => 'xdj_inquiry',
			'post_status'      => array( 'private', 'publish', 'draft', 'pending', 'trash' ),
			'posts_per_page'   => 1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One lookup per accepted sign-up (after the rate limit), on the small private xdj_inquiry type; prevents duplicate subscribers.
			'meta_query'       => array(
				'relation' => 'AND',
				array(
					'key'   => 'xdj_inquiry_type',
					'value' => 'newsletter',
				),
				array(
					'key'   => 'xdj_inquiry_email',
					'value' => $email,
				),
			),
		)
	);

	return $ids ? (int) $ids[0] : 0;
}

/**
 * Handle a sign-up.
 *
 * @return void
 */
function xdj_core_newsletter_handle() {
	$raw    = trim( xdj_core_post( 'email' ) );
	$email  = strtolower( sanitize_email( $raw ) );
	$values = array( 'email' => sanitize_text_field( $raw ) );

	xdj_core_form_guard( 'newsletter', $values );

	if ( '' === $raw ) {
		xdj_core_form_fail( 'newsletter', $values, array( 'email' => __( 'Please enter your email address.', 'xdj' ) ) );
	}
	xdj_core_form_header_fields( 'newsletter', array( 'email' ) ); // Logs a line break; the check below rejects it.
	if ( ! is_email( $email ) || strtolower( $raw ) !== $email || ! xdj_core_form_email_ok( xdj_core_post_raw( 'email' ) ) ) {
		xdj_core_form_fail( 'newsletter', $values, array( 'email' => __( 'Please enter a valid email address, like name@example.com.', 'xdj' ) ) );
	}

	// Rate limit first, so a blocked visitor cannot tell which addresses are already on the list.
	xdj_core_form_check_rate( 'newsletter', $values );

	// Already on the list: same friendly answer, no second record, no second email.
	if ( xdj_core_find_subscriber( $email ) ) {
		xdj_core_form_redirect( 'newsletter', 'sent' );
	}

	$id = xdj_core_create_inquiry(
		'newsletter',
		/* translators: %s: email address. */
		sprintf( __( 'Subscriber %s', 'xdj' ), $email ),
		array(
			'email'   => $email,
			'consent' => time(),
			'source'  => xdj_core_form_return_url(),
		)
	);
	if ( ! $id ) {
		xdj_core_form_fail( 'newsletter', $values, array( '_form' => __( 'Sorry, we could not save your sign-up. Please try again later.', 'xdj' ) ) );
	}
	xdj_core_rate_hit();

	xdj_core_notify(
		'newsletter',
		__( 'New subscriber', 'xdj' ),
		array(
			__( 'Email', 'xdj' ) => $email,
			__( 'Admin', 'xdj' ) => admin_url( 'post.php?post=' . $id . '&action=edit' ),
		),
		$email
	);

	xdj_core_form_redirect( 'newsletter', 'sent' );
}
add_action( 'admin_post_nopriv_xdj_core_subscribe', 'xdj_core_newsletter_handle' );
add_action( 'admin_post_xdj_core_subscribe', 'xdj_core_newsletter_handle' );
