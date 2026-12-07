<?php
/**
 * Static copy only (Vercel, no PHP): demo forms. Nothing here runs on a normal request.
 *
 * While scripts/static-export.sh exports the site (wpp_is_static_export(), shared mu-plugin), every form printed
 * on the page gets templates in the footer: the success box rendered by xdj_core_form_status() exactly as after a
 * real submit, the error summary, the field error line and the same checks + messages as the handlers in
 * form-contact.php, form-newsletter.php and form-quote.php. shared/static-demo/static-demo-forms.js (added to the
 * exported pages only) validates in the browser and shows them – no request is sent, nothing is stored.
 * Search (no results page in the static copy) shows a short notice instead. Docs: docs/static-demo-forms.md.
 *
 * When a handler message changes, change it here too (same msgid, so translations stay shared).
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Remember that a form was printed on this page (called from xdj_core_form_hidden_fields() while exporting).
 *
 * @param string|null $type Form type to add; null only reads.
 * @return string[] Form types printed so far.
 */
function xdj_core_static_demo_mark( $type = null ) {
	static $types = array();

	if ( null !== $type && ! in_array( $type, $types, true ) ) {
		$types[] = $type;
	}

	return $types;
}

/**
 * Captured output of xdj_core_form_status() for a given state.
 *
 * @param string $type    Form type.
 * @param string $status  sent|error.
 * @param string $success Success message.
 * @return string HTML.
 */
function xdj_core_static_demo_status( $type, $status, $success = '' ) {
	ob_start();
	xdj_core_form_status(
		$type,
		array(
			'status' => $status,
			'values' => array(),
			'errors' => array(),
			'ref'    => '',
		),
		$success
	);
	return (string) ob_get_clean();
}

/**
 * Checks of each form, in field order: the same rules and messages as the handlers.
 *
 * @param string $type Form type.
 * @return array<string,array> Field name => list of [ rule, …args, message ].
 */
function xdj_core_static_demo_rules( $type ) {
	$name  = array(
		array( 'required', __( 'Please enter your name.', 'xdj' ) ),
		array( 'length', 2, 80, __( 'Your name should be between 2 and 80 characters.', 'xdj' ) ),
	);
	$email = array(
		array( 'required', __( 'Please enter your email address.', 'xdj' ) ),
		array( 'email', __( 'Please enter a valid email address, like name@example.com.', 'xdj' ) ),
	);

	if ( 'newsletter' === $type ) {
		return array( 'email' => $email );
	}

	if ( 'contact' === $type ) {
		return array(
			'name'    => $name,
			'email'   => $email,
			'message' => array(
				array( 'required', __( 'Please write a message.', 'xdj' ) ),
				array( 'length', 20, 1000000, __( 'Your message is a little short – please use at least 20 characters.', 'xdj' ) ),
				array( 'length', 0, 2000, __( 'Your message is too long – please keep it under 2,000 characters.', 'xdj' ) ),
			),
			'consent' => array(
				array( 'checked', __( 'Please agree to the privacy policy so we can store your message.', 'xdj' ) ),
			),
		);
	}

	$limits = xdj_core_quote_limits();
	return array(
		'name'       => $name,
		'email'      => $email,
		'phone'      => array(
			array( 'optional' ),
			array( 'pattern', '^[0-9 +\\-()]{7,20}$', __( 'Please use 7 to 20 characters: digits, spaces, +, - and brackets.', 'xdj' ) ),
		),
		'start_date' => array(
			array( 'required', __( 'Please choose a start date.', 'xdj' ) ),
			array( 'date', __( 'Please enter the date as YYYY-MM-DD.', 'xdj' ) ),
			array( 'minDate', array( 'days' => 0 ), __( 'The start date is in the past. Please choose today or a later date.', 'xdj' ) ),
			array( 'maxDate', array( 'years' => 2 ), __( 'We can only plan trips up to two years ahead.', 'xdj' ) ),
		),
		'days'       => array(
			array( 'int', $limits['days']['min'], $limits['days']['max'], __( 'Trip length must be between 1 and 30 days.', 'xdj' ) ),
		),
		'adults'     => array(
			array( 'int', $limits['adults']['min'], $limits['adults']['max'], __( 'Please include at least 1 adult (12 at most).', 'xdj' ) ),
		),
		'children'   => array(
			array( 'optional' ),
			array( 'int', $limits['children']['min'], $limits['children']['max'], __( 'Children must be a number from 0 to 8.', 'xdj' ) ),
		),
		'notes'      => array(
			array( 'optional' ),
			array( 'length', 0, 1500, __( 'Your notes are too long – please keep them under 1,500 characters.', 'xdj' ) ),
		),
		'consent'    => array(
			array( 'checked', __( 'Please agree to the privacy policy so we can prepare your quote.', 'xdj' ) ),
		),
	);
}

/**
 * Footer: demo templates for every form printed on the page.
 *
 * @return void
 */
function xdj_core_static_demo_print() {
	$forms = array(
		'contact'    => array( '#xdj-contact-form', xdj_core_contact_success_message() ),
		'newsletter' => array( '#xdj-subscribe-form', (string) xdj_core_setting( 'newsletter_thanks' ) ),
		// The real handler signs a reference "XDJ-<year><record id>"; the demo makes one of the same shape.
		'quote'      => array( '#xdj-quote-form', xdj_core_quote_success_message( '{{ref}}' ) ),
	);

	foreach ( xdj_core_static_demo_mark() as $type ) {
		if ( ! isset( $forms[ $type ] ) ) {
			continue;
		}
		$form_cfg = xdj_core_form_config( $type );
		$config   = array(
			'rules'     => xdj_core_static_demo_rules( $type ),
			'wrap'      => '.xdj-field',
			'wrapClass' => 'xdj-field--invalid',
			'anchor'    => $form_cfg['anchor'],
			'tz'        => wp_timezone_string(),
		);
		if ( 'newsletter' === $type ) {
			$config['fields'] = array(
				'email' => array(
					'wrap'        => '.xdj-subform__row',
					'wrapClass'   => '',
					'place'       => 'after',
					'describedBy' => 'first',
				),
			);
		}
		if ( 'quote' === $type ) {
			$config['ref'] = 'XDJ-{Y}{9}{9}{9}';
		}

		echo wpp_static_demo_templates( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup escaped by xdj_core_form_status() / xdj_core_form_error_html(); config escaped inside.
			$forms[ $type ][0],
			array(
				'success' => xdj_core_static_demo_status( $type, 'sent', $forms[ $type ][1] ),
				'summary' => xdj_core_static_demo_status( $type, 'error' ),
				'error'   => xdj_core_form_error_html( '{{id}}', '{{message}}' ),
			),
			$config
		);
	}
}

/**
 * Site settings of the demo script: words and look of the notice for search (no results page in the static copy).
 *
 * @param array $config Settings.
 * @return array
 */
function xdj_core_static_demo_site( $config ) {
	return array_merge(
		(array) $config,
		array(
			'strings'   => array(
				'note'    => __( '(Demo – this preview does not send or store data.)', 'xdj' ),
				'search'  => __( 'Search runs only in the full WordPress version of Xê Dịch Journal. Browse the destinations and stories from the menu instead.', 'xdj' ),
				'generic' => __( 'This feature runs only in the full WordPress version of Xê Dịch Journal.', 'xdj' ),
				'close'   => __( 'Close message', 'xdj' ),
			),
			'noticeTpl' => '<div class="xdj-form-status"><p>{{message}}</p></div>',
			'block'     => array(
				array(
					'sel'  => '.xdj-searchform',
					'kind' => 'search',
				),
			),
		)
	);
}

/**
 * Static copy: the Contact page note says messages "are stored privately on the demo site" – true for the
 * WordPress build, not for the preview. Swap the text of that paragraph block (page content stays unchanged).
 *
 * @param string $html Rendered paragraph block.
 * @return string
 */
function xdj_core_static_demo_paragraph( $html ) {
	if ( false === strpos( $html, 'Messages sent through this form are stored privately' ) ) {
		return $html;
	}

	$text = __( 'Please note that Xê Dịch Journal is a portfolio demo website. On this preview the form is a demo: messages are not sent or stored anywhere.', 'xdj' );

	return (string) preg_replace( '#(<p\b[^>]*>).*?(</p>)#s', '$1' . str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), esc_html( $text ) ) . '$2', $html, 1 );
}

if ( function_exists( 'wpp_is_static_export' ) && wpp_is_static_export() ) {
	add_action( 'wp_footer', 'xdj_core_static_demo_print', 20 );
	add_filter( 'wpp_static_demo_site_config', 'xdj_core_static_demo_site' );
	add_filter( 'render_block_core/paragraph', 'xdj_core_static_demo_paragraph' );
}
