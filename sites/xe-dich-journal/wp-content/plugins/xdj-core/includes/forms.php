<?php
/**
 * Shared form plumbing for the contact, newsletter and quote forms (CR-01).
 *
 * Flow: the form posts to admin-post.php → xdj_core_form_guard() checks the nonce, the honeypot,
 * the signed time trap (< 3 s or stamp field missing/forged = silently dropped; the stamp comes from the
 * uncached REST route GET /xdj/v1/form-token because pages are served from the WP Super Cache, CR-03; empty
 * stamp = JavaScript off = accepted and flagged `no_js`) → xdj_core_form_check_content() drops links/odd
 * characters (includes/form-bot-guard.php, block log in Inquiries → Blocked submissions)
 * → the form handler validates → on success one private
 * `xdj_inquiry` is stored, the admin is notified with wp_mail() and the rate counter is bumped →
 * Post/Redirect/Get back to the page with `xdj_status=sent|error` and the form's #anchor.
 * On error the entered values and field errors travel in a short-lived, read-once transient (token in
 * the URL) – only for requests that passed the guard, size- and count-limited (see xdj_core_form_fail()).
 * Every POST/GET value is type-checked first: single fields accept only strings, `interests[]` only a
 * list of whitelisted keys (xdj_core_post(), xdj_core_post_list(), xdj_core_get()).
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Per form: admin-post action, page anchor and DOM id prefix.
 *
 * @param string $type contact|newsletter|quote.
 * @return array{action:string,anchor:string,prefix:string}
 */
function xdj_core_form_config( $type ) {
	$forms = array(
		'contact'    => array(
			'action' => 'xdj_core_contact',
			'anchor' => 'contact-form',
			'prefix' => 'xdj-contact',
		),
		'newsletter' => array(
			'action' => 'xdj_core_subscribe',
			'anchor' => 'xdj-subscribe',
			'prefix' => 'xdj-sub',
		),
		'quote'      => array(
			'action' => 'xdj_core_quote',
			'anchor' => 'quote',
			'prefix' => 'xdj-quote',
		),
	);

	return $forms[ $type ];
}

/*
 * Rendering helpers.
 */

/**
 * URL of the page being rendered, without our status query args.
 *
 * @return string
 */
function xdj_core_form_current_url() {
	global $wp;

	if ( is_singular() ) {
		$url = get_permalink();
	} else {
		// Path WordPress resolved for this request (no Host header, no duplicated sub-directory).
		$path = ( $wp instanceof WP && '' !== $wp->request ) ? user_trailingslashit( $wp->request ) : '/';
		$url  = home_url( $path );
	}

	return remove_query_arg( xdj_core_form_query_keys(), (string) $url );
}

/**
 * Query args the forms add to the return URL (stripped before the next redirect).
 *
 * @return string[]
 */
function xdj_core_form_query_keys() {
	return array( 'xdj_status', 'xdj_form', 'xdj_token', 'xdj_ref', 'xdj_sig', 'xdj_err' );
}

/**
 * Keyed signature (HMAC-SHA256 with wp_salt( 'nonce' ), 16 hex characters) of the time-trap stamp.
 *
 * @param string $data Unix time as a string.
 * @return string
 */
function xdj_core_form_stamp_sig( $data ) {
	return substr( hash_hmac( 'sha256', 'xdj_form_ts|' . $data, wp_salt( 'nonce' ) ), 0, 16 );
}

/**
 * Signed timestamp for the time trap: "<unix time>.<signature>".
 *
 * @return string
 */
function xdj_core_form_timestamp() {
	$now = (string) time();
	return $now . '.' . xdj_core_form_stamp_sig( $now );
}

/**
 * Seconds a stamp stays valid (filter `xdj_core_form_stamp_ttl`, default 2 hours).
 *
 * @return int
 */
function xdj_core_form_stamp_ttl() {
	return max( 60, (int) apply_filters( 'xdj_core_form_stamp_ttl', 2 * HOUR_IN_SECONDS ) );
}

/**
 * CR-03 (QC-LK-005): REST route GET /xdj/v1/form-token. Pages come from the WP Super Cache, so a stamp
 * printed in the HTML would be frozen at cache time; the forms print an empty `xdj_ts` field and
 * assets/js/form-token.js asks this route for a fresh stamp once the page has loaded.
 *
 * @return void
 */
function xdj_core_form_token_route() {
	register_rest_route(
		'xdj/v1',
		'/form-token',
		array(
			'methods'             => 'GET',
			'callback'            => 'xdj_core_form_token_rest',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'xdj_core_form_token_route' );

/**
 * Callback of GET /xdj/v1/form-token: never cached (DONOTCACHEPAGE for WP Super Cache,
 * Cache-Control: no-store for browsers and proxies). The signed stamp is the only data.
 *
 * @return WP_REST_Response
 */
function xdj_core_form_token_rest() {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WP Super Cache constant.
	}

	$response = new WP_REST_Response( array( 'ts' => xdj_core_form_timestamp() ) );
	$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
	$response->header( 'Expires', 'Wed, 11 Jan 1984 05:00:00 GMT' );

	return $response;
}

/**
 * Register the small script that fills the stamp (enqueued only where a form is printed).
 *
 * @return void
 */
function xdj_core_register_form_token_script() {
	$file = XDJ_CORE_DIR . 'assets/js/form-token.js';
	wp_register_script(
		'xdj-core-form-token',
		plugins_url( 'assets/js/form-token.js', XDJ_CORE_FILE ),
		array(),
		XDJ_CORE_VERSION . '.' . ( file_exists( $file ) ? (string) filemtime( $file ) : '0' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'xdj_core_register_form_token_script' );

/*
 * Themed select + date picker (assets/js/form-controls.js + assets/css/form-controls.css), ported from
 * the An Khang Dental component (docs/form-controls-ux.md in the project root). Desktop with a fine
 * pointer only; phones/tablets keep the native pickers (kept light by xdj-child forms.css). Without
 * JavaScript the native fields work as before, and the server validates every value as before.
 */

/**
 * Register the form-controls stylesheet and script. The stylesheet goes into <head> on pages known to
 * print a form with a select or a date field (core may inline it, it is small); the script and,
 * anywhere else, the stylesheet are enqueued by xdj_core_form_field() when such a field is printed.
 *
 * @return void
 */
function xdj_core_register_form_controls() {
	$css = XDJ_CORE_DIR . 'assets/css/form-controls.css';
	$js  = XDJ_CORE_DIR . 'assets/js/form-controls.js';

	wp_register_style(
		'xdj-core-form-controls',
		plugins_url( 'assets/css/form-controls.css', XDJ_CORE_FILE ),
		array(),
		XDJ_CORE_VERSION . '.' . ( file_exists( $css ) ? (string) filemtime( $css ) : '0' )
	);
	if ( file_exists( $css ) ) {
		wp_style_add_data( 'xdj-core-form-controls', 'path', $css );
	}

	wp_register_script(
		'xdj-core-form-controls',
		plugins_url( 'assets/js/form-controls.js', XDJ_CORE_FILE ),
		array(),
		XDJ_CORE_VERSION . '.' . ( file_exists( $js ) ? (string) filemtime( $js ) : '0' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_add_inline_script( 'xdj-core-form-controls', 'window.xdjFormControls = ' . wp_json_encode( xdj_core_form_controls_config() ) . ';', 'before' );

	/**
	 * Whether to load the form-controls stylesheet in <head> on this page.
	 *
	 * @param bool $load Default: the page prints the contact form or a trip quote form.
	 */
	if ( apply_filters( 'xdj_core_enqueue_form_controls', xdj_core_page_has_field_form() ) ) {
		wp_enqueue_style( 'xdj-core-form-controls' );
	}
}
add_action( 'wp_enqueue_scripts', 'xdj_core_register_form_controls' );

/**
 * Whether the current page prints a form with a select or a date field: the trip quote form (under
 * every destination, or the quote/plan-trip blocks and shortcode) or the contact form (topic select).
 *
 * @return bool
 */
function xdj_core_page_has_field_form() {
	if ( is_singular( 'destination' ) ) {
		return true;
	}

	$post = is_singular() ? get_queried_object() : null;
	if ( ! $post instanceof WP_Post ) {
		return false;
	}

	foreach ( array( 'xdj/contact-form', 'xdj/quote-form', 'xdj/plan-trip' ) as $block ) {
		if ( has_block( $block, $post ) ) {
			return true;
		}
	}

	return has_shortcode( $post->post_content, 'xdj_contact_form' ) || has_shortcode( $post->post_content, 'xdj_quote_form' );
}

/**
 * Settings and strings for form-controls.js (window.xdjFormControls).
 *
 * @return array
 */
function xdj_core_form_controls_config() {
	$config = array(
		// Typed / shown date: month, day, year with "/" (en_US); the submitted value is always YYYY-MM-DD.
		'dateOrder'     => 'mdy',
		'dateSeparator' => '/',
		'weekStart'     => (int) get_option( 'start_of_week', 1 ),
		// Popups go into the form's <main> (a plain, static element on every XDJ template), not <body>, so
		// the open list stays inside a landmark (axe "region").
		'popupHost'     => 'main',
		'i18n'          => array(
			'placeholder' => _x( 'MM/DD/YYYY', 'date field placeholder, same order as the typed date', 'xdj' ),
			'format'      => __( 'Type the date as MM/DD/YYYY, or use the calendar button.', 'xdj' ),
			'choose'      => __( 'Choose date', 'xdj' ),
			/* translators: %s: selected date such as "Monday, December 14, 2026". */
			'change'      => __( 'Change date, %s', 'xdj' ),
			'dialog'      => __( 'Choose date', 'xdj' ),
			'prevMonth'   => __( 'Previous month', 'xdj' ),
			'nextMonth'   => __( 'Next month', 'xdj' ),
			'today'       => __( 'Today', 'xdj' ),
			'clear'       => __( 'Clear', 'xdj' ),
		),
	);

	/**
	 * Filter the form-controls settings (date order mdy|dmy|ymd, separator, week start, strings).
	 *
	 * @param array $config Settings.
	 */
	return (array) apply_filters( 'xdj_core_form_controls_config', $config );
}

/**
 * Enqueue the form controls (called for every select/date field printed by xdj_core_form_field()).
 *
 * @return void
 */
function xdj_core_form_controls_enqueue() {
	if ( wp_style_is( 'xdj-core-form-controls', 'registered' ) && ! wp_style_is( 'xdj-core-form-controls', 'enqueued' ) ) {
		wp_enqueue_style( 'xdj-core-form-controls' );
	}
	if ( wp_script_is( 'xdj-core-form-controls', 'registered' ) && ! wp_script_is( 'xdj-core-form-controls', 'enqueued' ) ) {
		wp_enqueue_script( 'xdj-core-form-controls' );
	}
}

/**
 * Whether the request being handled came without a stamp (JavaScript off): set by the guard and
 * stored on the inquiry as `no_js`, so the owner can tell these apart.
 *
 * @param bool|null $flag Set the flag (internal use by the guard).
 * @return bool
 */
function xdj_core_form_no_js( $flag = null ) {
	static $no_js = false;

	if ( null !== $flag ) {
		$no_js = (bool) $flag;
	}

	return $no_js;
}

/**
 * Print the hidden fields every form needs: action, nonce, return URL, time trap and honeypot.
 * The time-trap field is printed empty (CR-03): form-token.js fills it from the uncached REST route.
 * The static copy has no REST API, so there neither the route URL nor the script is printed.
 *
 * @param string $type Form type.
 * @return void
 */
function xdj_core_form_hidden_fields( $type ) {
	$config = xdj_core_form_config( $type );

	printf( '<input type="hidden" name="action" value="%s">', esc_attr( $config['action'] ) );
	wp_nonce_field( 'xdj_core_form_' . $type, '_xdj_nonce', false );
	printf( '<input type="hidden" name="xdj_return" value="%s">', esc_url( xdj_core_form_current_url() ) );
	if ( function_exists( 'wpp_is_static_export' ) && wpp_is_static_export() ) {
		echo '<input type="hidden" name="xdj_ts" value="">';
		xdj_core_static_demo_mark( $type ); // Demo templates for this form go into the footer (includes/static-demo.php).
	} else {
		printf( '<input type="hidden" name="xdj_ts" value="" data-xdj-ts="%s">', esc_url( rest_url( 'xdj/v1/form-token' ) ) );
		wp_enqueue_script( 'xdj-core-form-token' );
	}

	// Honeypot: invisible to people (hidden from screen readers, out of the tab order), tempting for bots.
	printf(
		'<div class="xdj-hp" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden"><label for="%1$s-website">%2$s</label><input type="text" id="%1$s-website" name="xdj_website" value="" tabindex="-1" autocomplete="off"></div>',
		esc_attr( $config['prefix'] ),
		esc_html__( 'Leave this field empty', 'xdj' )
	);
}

/**
 * State of a form for the current request (after a redirect back from the handler).
 *
 * @param string $type Form type.
 * @return array{status:string,values:array,errors:array,ref:string}
 */
function xdj_core_form_state( $type ) {
	$state = array(
		'status' => '',
		'values' => array(),
		'errors' => array(),
		'ref'    => '',
	);

	// Display only (nothing is changed); every value is type-checked by xdj_core_get().
	if ( sanitize_key( xdj_core_get( 'xdj_form' ) ) !== $type ) {
		return $state;
	}
	$status = sanitize_key( xdj_core_get( 'xdj_status' ) );
	if ( ! in_array( $status, array( 'sent', 'error' ), true ) ) {
		return $state;
	}
	$state['status'] = $status;

	if ( 'sent' === $status ) {
		// Only a reference signed by the quote handler is shown (a hand-made URL gets the generic thank-you).
		$ref = xdj_core_get( 'xdj_ref' );
		if ( preg_match( '/^XDJ-\d{5,}$/', $ref ) && hash_equals( xdj_core_form_ref_sig( $ref ), xdj_core_get( 'xdj_sig' ) ) ) {
			$state['ref'] = $ref;
		}
		return $state;
	}

	$messages = xdj_core_form_error_codes();
	$code     = sanitize_key( xdj_core_get( 'xdj_err' ) );
	if ( isset( $messages[ $code ] ) ) {
		$state['errors'] = array( '_form' => $messages[ $code ] );
	}

	$token = preg_replace( '/[^A-Za-z0-9]/', '', xdj_core_get( 'xdj_token' ) );
	$saved = '' !== $token ? xdj_core_form_take_state( $token ) : false;
	if ( is_array( $saved ) && isset( $saved['type'] ) && $saved['type'] === $type ) {
		$state['values'] = isset( $saved['values'] ) ? (array) $saved['values'] : array();
		$state['errors'] = isset( $saved['errors'] ) ? (array) $saved['errors'] : array();
	}

	return $state;
}

/**
 * Read the saved state of a failed submission once: the transient is removed after the first read
 * (cached for the rest of the request, in case the form is rendered twice).
 *
 * @param string $token Token from the URL (letters and digits only).
 * @return array|false
 */
function xdj_core_form_take_state( $token ) {
	static $cache = array();

	if ( ! array_key_exists( $token, $cache ) ) {
		$cache[ $token ] = get_transient( 'xdj_fs_' . $token );
		if ( false !== $cache[ $token ] ) {
			delete_transient( 'xdj_fs_' . $token );
		}
	}

	return $cache[ $token ];
}

/**
 * Whole-form messages that travel as a short code in the URL (nothing is stored for them).
 *
 * @return array<string,string>
 */
function xdj_core_form_error_codes() {
	return array(
		'expired' => __( 'Your session has expired. Please send the form again.', 'xdj' ),
		'limit'   => __( 'Too many attempts from your connection. Please wait ten minutes and try again.', 'xdj' ),
		'busy'    => __( 'The form is very busy right now. Please check your details and send it again in a few minutes.', 'xdj' ),
	);
}

/**
 * Signature of a quote reference shown on the thank-you message.
 *
 * @param string $ref Reference such as XDJ-202660.
 * @return string
 */
function xdj_core_form_ref_sig( $ref ) {
	return substr( wp_hash( 'xdj_ref|' . $ref, 'nonce' ), 0, 16 );
}

/**
 * The live region above a form: success text, or an error summary.
 *
 * @param string $type    Form type.
 * @param array  $state   From xdj_core_form_state().
 * @param string $success Success message (plain text).
 * @return void
 */
function xdj_core_form_status( $type, $state, $success ) {
	$config  = xdj_core_form_config( $type );
	$message = '';
	$class   = 'xdj-form-status';

	if ( 'sent' === $state['status'] ) {
		$message = $success;
		$class  .= ' xdj-form-status--ok';
	} elseif ( 'error' === $state['status'] ) {
		$message = isset( $state['errors']['_form'] ) ? $state['errors']['_form'] : __( 'Please check the fields marked below and try again.', 'xdj' );
		$class  .= ' xdj-form-status--err';
	}

	printf(
		'<div id="%1$s-status" class="%2$s" role="status" aria-live="polite">%3$s</div>',
		esc_attr( $config['prefix'] ),
		esc_attr( $class ),
		$message ? '<p>' . esc_html( $message ) . '</p>' : ''
	);
}

/**
 * Print one labelled field with its error (aria-describedby) and optional hint.
 *
 * @param array $args {
 *     Field settings.
 *
 *     @type string $form     Form type (for the id prefix).
 *     @type string $name     Field name.
 *     @type string $label    Visible label.
 *     @type string $type     text|email|tel|number|date|select|textarea|checkbox.
 *     @type bool   $required Required.
 *     @type mixed  $value    Current value.
 *     @type string $error    Error message.
 *     @type string $hint     Hint under the label.
 *     @type array  $attrs    Extra attributes (min, max, maxlength, autocomplete, inputmode…).
 *     @type array  $options  Select options value => label.
 *     @type string $class    Extra wrapper class.
 * }
 * @return void
 */
function xdj_core_form_field( $args ) {
	$args   = wp_parse_args(
		$args,
		array(
			'form'     => '',
			'name'     => '',
			'label'    => '',
			'type'     => 'text',
			'required' => false,
			'value'    => '',
			'error'    => '',
			'hint'     => '',
			'attrs'    => array(),
			'options'  => array(),
			'class'    => '',
		)
	);
	$config = xdj_core_form_config( $args['form'] );
	$id     = $config['prefix'] . '-' . str_replace( '_', '-', $args['name'] );

	// Themed select / date picker on desktop (progressive enhancement, see xdj_core_register_form_controls()).
	if ( in_array( $args['type'], array( 'select', 'date' ), true ) ) {
		xdj_core_form_controls_enqueue();
	}

	$described = array();
	if ( $args['hint'] ) {
		$described[] = $id . '-hint';
	}
	if ( $args['error'] ) {
		$described[] = $id . '-err';
	}

	$attrs = $args['attrs'];
	if ( $args['required'] ) {
		$attrs['required'] = true;
	}
	if ( $args['error'] ) {
		$attrs['aria-invalid'] = 'true';
	}
	if ( $described ) {
		$attrs['aria-describedby'] = implode( ' ', $described );
	}
	$attr_html = '';
	foreach ( $attrs as $key => $val ) {
		$attr_html .= true === $val ? ' ' . esc_attr( $key ) : sprintf( ' %s="%s"', esc_attr( $key ), esc_attr( (string) $val ) );
	}

	$req = $args['required']
		? '<span class="xdj-req" aria-hidden="true">*</span><span class="screen-reader-text"> ' . esc_html__( '(required)', 'xdj' ) . '</span>'
		: '';

	$wrap = trim( 'xdj-field ' . ( 'checkbox' === $args['type'] ? 'xdj-field--check ' : '' ) . ( $args['error'] ? 'xdj-field--invalid ' : '' ) . $args['class'] );
	echo '<div class="' . esc_attr( $wrap ) . '">';

	if ( 'checkbox' === $args['type'] ) {
		printf(
			'<div class="xdj-check"><input type="checkbox" id="%1$s" name="%2$s" value="1"%3$s%4$s><label for="%1$s">%5$s%6$s</label></div>',
			esc_attr( $id ),
			esc_attr( $args['name'] ),
			checked( ! empty( $args['value'] ), true, false ),
			$attr_html, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_attr() above.
			wp_kses( $args['label'], array( 'a' => array( 'href' => true ) ) ),
			$req // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup with esc_html__().
		);
	} else {
		printf( '<label for="%1$s">%2$s%3$s</label>', esc_attr( $id ), esc_html( $args['label'] ), $req ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $req is static markup.
		if ( $args['hint'] ) {
			printf( '<p class="xdj-field__hint" id="%s">%s</p>', esc_attr( $id . '-hint' ), esc_html( $args['hint'] ) );
		}

		if ( 'textarea' === $args['type'] ) {
			printf( '<textarea id="%1$s" name="%2$s"%3$s>%4$s</textarea>', esc_attr( $id ), esc_attr( $args['name'] ), $attr_html, esc_textarea( (string) $args['value'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attr_html escaped above.
		} elseif ( 'select' === $args['type'] ) {
			printf( '<select id="%1$s" name="%2$s"%3$s>', esc_attr( $id ), esc_attr( $args['name'] ), $attr_html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attr_html escaped above.
			foreach ( $args['options'] as $val => $label ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( (string) $val ), selected( (string) $args['value'], (string) $val, false ), esc_html( $label ) );
			}
			echo '</select>';
		} else {
			printf(
				'<input type="%1$s" id="%2$s" name="%3$s" value="%4$s"%5$s>',
				esc_attr( $args['type'] ),
				esc_attr( $id ),
				esc_attr( $args['name'] ),
				esc_attr( (string) $args['value'] ),
				$attr_html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			);
		}
	}

	if ( $args['error'] ) {
		echo xdj_core_form_error_html( $id . '-err', $args['error'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in xdj_core_form_error_html().
	}
	echo '</div>';
}

/**
 * Error line under a field (also the template of the static demo, includes/static-demo.php).
 *
 * @param string $id      Element id (field id + "-err").
 * @param string $message Error message (plain text).
 * @return string HTML.
 */
function xdj_core_form_error_html( $id, $message ) {
	return sprintf( '<p class="xdj-field__err" id="%s">%s</p>', esc_attr( $id ), esc_html( $message ) );
}

/**
 * Consent checkbox label with a link to the privacy policy.
 *
 * @param string $text Sentence before the link.
 * @return string Limited HTML (only <a href>).
 */
function xdj_core_consent_label( $text ) {
	$privacy = get_privacy_policy_url();
	if ( ! $privacy ) {
		return esc_html( $text );
	}

	return esc_html( $text ) . ' <a href="' . esc_url( $privacy ) . '">' . esc_html__( 'Privacy Policy', 'xdj' ) . '</a>.';
}

/*
 * Submission helpers.
 */

/**
 * One single-value POST field, unslashed and run through a sanitizer.
 *
 * Only a string is accepted: a missing field, an array (`name[]=x`) or anything else counts as
 * empty, so it fails validation like an empty field instead of reaching the sanitizer.
 *
 * @param string   $key      Field name.
 * @param callable $sanitize Sanitizer (receives a string).
 * @return string
 */
function xdj_core_post( $key, $sanitize = 'sanitize_text_field' ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in xdj_core_form_guard(); this only reads.
	if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) {
		return '';
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- see above; sanitized by $sanitize.
	return (string) call_user_func( $sanitize, wp_unslash( $_POST[ $key ] ) );
}

/**
 * A multi-value POST field (`name[]`): only a list of strings, each a key from $allowed.
 * Anything else (a plain string, nested arrays, unknown keys) is dropped.
 *
 * @param string   $key     Field name without [].
 * @param string[] $allowed Allowed keys.
 * @return string[]
 */
function xdj_core_post_list( $key, $allowed ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in xdj_core_form_guard(); this only reads.
	if ( ! isset( $_POST[ $key ] ) || ! is_array( $_POST[ $key ] ) ) {
		return array();
	}

	$picked = array();
	// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each item is type-checked, sanitize_key()'d and whitelisted below.
	foreach ( wp_unslash( $_POST[ $key ] ) as $item ) {
		if ( ! is_string( $item ) ) {
			continue;
		}
		$item = sanitize_key( $item );
		if ( in_array( $item, $allowed, true ) && ! in_array( $item, $picked, true ) ) {
			$picked[] = $item;
		}
	}

	return $picked;
}

/**
 * Whether a POST field was sent with any content (a non-empty string, or any non-string value).
 * Used for the honeypot: a bot that fills it, even as `xdj_website[]=x`, is caught.
 *
 * @param string $key Field name.
 * @return bool
 */
function xdj_core_post_filled( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked first in xdj_core_form_guard(); presence check only.
	if ( ! isset( $_POST[ $key ] ) ) {
		return false;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only compared with ''.
	return ! is_string( $_POST[ $key ] ) || '' !== trim( wp_unslash( $_POST[ $key ] ) );
}

/**
 * One GET query arg as a sanitized string ('' when missing or not a string, e.g. `xdj_token[]=x`).
 *
 * @param string $key Query arg.
 * @return string
 */
function xdj_core_get( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only status args.
	if ( ! isset( $_GET[ $key ] ) || ! is_string( $_GET[ $key ] ) ) {
		return '';
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- see above.
	return sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
}

/**
 * Length of a string in characters.
 *
 * @param string $text Text.
 * @return int
 */
function xdj_core_strlen( $text ) {
	return function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );
}

/**
 * Safe page to come back to (same site only).
 *
 * @return string
 */
function xdj_core_form_return_url() {
	$url = esc_url_raw( xdj_core_post( 'xdj_return', 'trim' ) );
	$url = '' !== $url ? wp_validate_redirect( $url, home_url( '/' ) ) : '';
	$url = '' !== $url ? $url : home_url( '/' );

	return remove_query_arg( xdj_core_form_query_keys(), $url );
}

/**
 * Redirect (303, Post/Redirect/Get) back to the form and stop.
 *
 * @param string $type   Form type.
 * @param string $status sent|error.
 * @param array  $extra  Extra query args.
 * @return never
 */
function xdj_core_form_redirect( $type, $status, $extra = array() ) {
	$config = xdj_core_form_config( $type );
	$url    = add_query_arg(
		array_merge(
			array(
				'xdj_status' => $status,
				'xdj_form'   => $type,
			),
			$extra
		),
		xdj_core_form_return_url()
	);

	wp_safe_redirect( $url . '#' . $config['anchor'], 303 );
	exit;
}

/**
 * Most characters kept per field when a failed submission is saved for redisplay
 * (the same limits as the fields' maxlength; unknown keys are not kept).
 *
 * @return array<string,int>
 */
function xdj_core_form_value_limits() {
	return array(
		'name'           => 80,
		'email'          => 100,
		'phone'          => 20,
		'topic'          => 20,
		'message'        => 2000,
		'notes'          => 1500,
		'destination_id' => 10,
		'start_date'     => 10,
		'days'           => 3,
		'adults'         => 3,
		'children'       => 3,
		'budget'         => 20,
		'interests'      => 10, // Number of items; each item is a short whitelisted key.
		'consent'        => 1,
	);
}

/**
 * Cut a string to a number of characters.
 *
 * @param string $text  Text.
 * @param int    $limit Characters.
 * @return string
 */
function xdj_core_cut( $text, $limit ) {
	return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $limit ) : substr( $text, 0, $limit );
}

/**
 * Values that may be saved for redisplay: known fields only, strings cut to their limit,
 * interests as a short list of keys.
 *
 * @param array $values Entered (sanitized) values.
 * @return array
 */
function xdj_core_form_trim_values( $values ) {
	$limits = xdj_core_form_value_limits();
	$kept   = array();

	foreach ( (array) $values as $key => $value ) {
		if ( ! isset( $limits[ $key ] ) ) {
			continue;
		}
		if ( 'interests' === $key ) {
			$kept[ $key ] = array_slice( array_map( 'sanitize_key', array_filter( (array) $value, 'is_string' ) ), 0, $limits[ $key ] );
		} elseif ( is_scalar( $value ) ) {
			$kept[ $key ] = xdj_core_cut( (string) $value, $limits[ $key ] );
		}
	}

	return $kept;
}

/**
 * Whether the request passed the nonce, the honeypot and the signed time stamp
 * (set by xdj_core_form_guard(); nothing is ever saved for a request that did not).
 *
 * @param bool|null $passed Set the flag (internal use by the guard).
 * @return bool
 */
function xdj_core_form_trusted( $passed = null ) {
	static $trusted = false;

	if ( null !== $passed ) {
		$trusted = (bool) $passed;
	}

	return $trusted;
}

/**
 * Redirect with status=error and a whole-form message code; nothing is stored.
 *
 * @param string $type Form type.
 * @param string $code Key of xdj_core_form_error_codes().
 * @return never
 */
function xdj_core_form_fail_code( $type, $code ) {
	xdj_core_form_redirect( $type, 'error', array( 'xdj_err' => $code ) );
}

/**
 * A submission that passed the guard but has errors: keep the entered values and the errors
 * for at most 10 minutes (read once), then redirect with status=error.
 *
 * Limits so the options table cannot be filled from outside:
 * - only after xdj_core_form_guard() passed (nonce, honeypot, signed time stamp);
 * - every value cut to its field limit, the whole payload at most 8 KB (long texts are dropped first);
 * - failed submissions are counted per hashed visitor key (IPv4 address or IPv6 /64 network,
 *   60 per 10 minutes by default, filter `xdj_core_form_fail_limit`) and for the whole site
 *   (500 saved states per 10 minutes, filter `xdj_core_form_state_site_limit`); above either limit
 *   only a short message code is sent, nothing is stored (RV-210).
 *
 * @param string $type   Form type.
 * @param array  $values Entered (sanitized) values.
 * @param array  $errors Field => message ('_form' for a message about the whole form).
 * @return never
 */
function xdj_core_form_fail( $type, $values, $errors ) {
	if ( ! xdj_core_form_trusted() ) {
		xdj_core_form_fail_code( $type, 'expired' );
	}

	$blocked = xdj_core_form_state_blocked();
	if ( '' !== $blocked ) {
		xdj_core_form_fail_code( $type, $blocked );
	}

	$clean = array();
	foreach ( (array) $errors as $field => $message ) {
		$clean[ sanitize_key( $field ) ] = xdj_core_cut( (string) $message, 300 );
	}

	$payload = array(
		'type'   => $type,
		'values' => xdj_core_form_trim_values( $values ),
		'errors' => $clean,
	);

	// At most 8 KB per saved state: drop the long free-text fields first, then every value.
	foreach ( array( 'notes', 'message', '*' ) as $drop ) {
		if ( strlen( maybe_serialize( $payload ) ) <= 8 * KB_IN_BYTES ) {
			break;
		}
		if ( '*' === $drop ) {
			$payload['values'] = array();
		} else {
			unset( $payload['values'][ $drop ] );
		}
	}

	$token = wp_generate_password( 20, false, false );
	set_transient( 'xdj_fs_' . $token, $payload, 10 * MINUTE_IN_SECONDS );

	xdj_core_form_redirect( $type, 'error', array( 'xdj_token' => $token ) );
}

/**
 * Visitor IP used for the limits. Only REMOTE_ADDR by default (headers such as X-Forwarded-For
 * can be forged). Behind a trusted reverse proxy/CDN, return the real client IP through the
 * `xdj_core_form_client_ip` filter – see README.
 *
 * @return string Valid IP or ''.
 */
function xdj_core_client_ip() {
	$remote = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$ip     = apply_filters( 'xdj_core_form_client_ip', $remote );

	return is_string( $ip ) && filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
}

/**
 * The part of the visitor IP that the limits count (RV-210): a whole IPv4 address, or the /64
 * network of an IPv6 address (one home or server connection usually owns a full /64, so counting
 * single IPv6 addresses would let one machine rotate past every limit). IPv4-mapped IPv6
 * addresses (::ffff:a.b.c.d) count as the IPv4 address.
 *
 * @param string $ip Valid IP address or ''.
 * @return string IPv4 address, IPv6 network such as "2001:db8:1:2::/64", or ''.
 */
function xdj_core_client_network( $ip ) {
	if ( '' === $ip || ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
		return $ip;
	}

	$packed = inet_pton( $ip );
	if ( false === $packed || 16 !== strlen( $packed ) ) {
		return $ip;
	}

	if ( str_repeat( "\0", 10 ) . "\xff\xff" === substr( $packed, 0, 12 ) ) {
		return (string) inet_ntop( substr( $packed, 12 ) );
	}

	return inet_ntop( substr( $packed, 0, 8 ) . str_repeat( "\0", 8 ) ) . '/64';
}

/**
 * Transient name of a limit bucket. Per-visitor buckets use a keyed hash of the visitor network
 * (the raw IP is never stored); the site bucket is one shared counter.
 *
 * @param string $bucket 'sent' (accepted submissions), 'fail' (failed submissions of this visitor)
 *                       or 'site' (saved form states of every visitor).
 * @return string Transient name.
 */
function xdj_core_rate_key( $bucket = 'sent' ) {
	if ( 'site' === $bucket ) {
		return 'xdj_core_states_site';
	}

	$prefix = 'fail' === $bucket ? 'xdj_fl_' : 'xdj_rl_';

	return $prefix . substr( hash_hmac( 'sha256', xdj_core_client_network( xdj_core_client_ip() ), wp_salt( 'nonce' ) ), 0, 32 );
}

/**
 * Whether one more form state (entered values + errors) may be saved, counting it when yes.
 *
 * Two limits in the same 10-minute window: per visitor (filter `xdj_core_form_fail_limit`,
 * default 60) and for the whole site (filter `xdj_core_form_state_site_limit`, default 500, so
 * at most about 500 × 8 KB = 4 MB of states can wait for the daily transient clean-up per window,
 * however many addresses are used).
 *
 * @return string '' when allowed, otherwise the message code ('limit' or 'busy').
 */
function xdj_core_form_state_blocked() {
	$max_fails = (int) apply_filters( 'xdj_core_form_fail_limit', 60 );
	if ( xdj_core_rate_limited( 'fail', $max_fails ) ) {
		return 'limit';
	}

	$max_site = (int) apply_filters( 'xdj_core_form_state_site_limit', 500 );
	if ( xdj_core_rate_limited( 'site', $max_site ) ) {
		return 'busy';
	}

	xdj_core_rate_hit( 'fail' );
	xdj_core_rate_hit( 'site' );

	return '';
}

/**
 * Whether this visitor reached the limit of a bucket in the 10-minute window.
 * Default: 5 accepted submissions (filter `xdj_core_form_rate_limit`).
 *
 * @param string   $bucket 'sent', 'fail' or 'site'.
 * @param int|null $max    Limit (null = accepted-submission limit).
 * @return bool
 */
function xdj_core_rate_limited( $bucket = 'sent', $max = null ) {
	$max  = null === $max ? (int) apply_filters( 'xdj_core_form_rate_limit', 5 ) : (int) $max;
	$data = get_transient( xdj_core_rate_key( $bucket ) );

	return is_array( $data ) && isset( $data['count'] ) && (int) $data['count'] >= $max;
}

/**
 * Count one submission in a bucket.
 *
 * @param string $bucket 'sent', 'fail' or 'site'.
 * @return void
 */
function xdj_core_rate_hit( $bucket = 'sent' ) {
	$key    = xdj_core_rate_key( $bucket );
	$window = 10 * MINUTE_IN_SECONDS;
	$data   = get_transient( $key );
	$now    = time();

	if ( ! is_array( $data ) || ! isset( $data['count'], $data['start'] ) || $now - (int) $data['start'] >= $window ) {
		$data = array(
			'count' => 0,
			'start' => $now,
		);
	}
	++$data['count'];

	set_transient( $key, $data, max( 1, $window - ( $now - (int) $data['start'] ) ) );
}

/**
 * Checks shared by every handler. Stops with a redirect when the request must not go further.
 * Bot-looking requests are blocked silently (generic thank-you) and noted in the block log
 * (includes/form-bot-guard.php, anti-bot audit 2026-12-07); nothing is stored before every check passed.
 *
 * - bad/expired nonce, or a time stamp older than 2 hours → "session expired" message, nothing stored;
 * - honeypot filled → silent block;
 * - time-stamp field missing from the request (BOT-04) → silent block: every form prints the field, empty, so
 *   only a hand-made request leaves it out (a browser without JavaScript still sends it, empty);
 * - forged stamp (wrong format, signature or type) → silent block;
 * - sent less than 3 seconds after the stamp was issued (GET /xdj/v1/form-token, called when the page loads,
 *   so the check also works on pages served from the WP Super Cache) → silent block (BOT-05: no message
 *   telling a bot about the threshold);
 * - empty stamp (JavaScript off or the token request failed) → accepted like the An Khang Dental reference:
 *   honeypot, the stricter content check (no link at all, see xdj_core_form_check_content()) and the rate
 *   limit still apply, and the inquiry is flagged `no_js` (CR-03).
 *
 * @param string $type   Form type.
 * @param array  $values Sanitized values (unused since the time trap blocks silently; kept for callers).
 * @return void
 */
function xdj_core_form_guard( $type, $values = array() ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- kept for the existing handler calls.
	xdj_core_form_trusted( false );
	xdj_core_form_no_js( false );

	if ( ! wp_verify_nonce( xdj_core_post( '_xdj_nonce' ), 'xdj_core_form_' . $type ) ) {
		xdj_core_form_log_block( $type, 'nonce' );
		xdj_core_form_fail_code( $type, 'expired' );
	}

	if ( xdj_core_post_filled( 'xdj_website' ) ) {
		xdj_core_form_block( $type, 'honeypot' );
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked above; presence/type check only.
	if ( ! isset( $_POST['xdj_ts'] ) ) {
		xdj_core_form_block( $type, 'stamp-missing' );
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- see above.
	if ( ! is_string( $_POST['xdj_ts'] ) ) {
		xdj_core_form_block( $type, 'stamp' );
	}

	// Empty stamp = JavaScript off (form-token.js fills it). A real visitor must not be blocked.
	$stamp = xdj_core_post( 'xdj_ts' );
	if ( '' === $stamp ) {
		xdj_core_form_no_js( true );
		xdj_core_form_trusted( true );
		return;
	}

	$parts = explode( '.', $stamp, 2 );
	$time  = preg_match( '/^\d{1,12}$/', $parts[0] ) ? (int) $parts[0] : 0;
	$sig   = isset( $parts[1] ) ? $parts[1] : '';
	if ( ! $time || ! hash_equals( xdj_core_form_stamp_sig( (string) $time ), $sig ) ) {
		xdj_core_form_block( $type, 'stamp' );
	}
	$age = time() - $time;
	if ( $age > xdj_core_form_stamp_ttl() ) {
		xdj_core_form_log_block( $type, 'expired' );
		xdj_core_form_fail_code( $type, 'expired' );
	}
	if ( $age < 3 ) {
		xdj_core_form_block( $type, 'too-fast' );
	}

	xdj_core_form_trusted( true );
}

/**
 * Stop with an error when the visitor hit the rate limit (a visible message: a person who sends many
 * messages should know to wait). Logged as "rate".
 *
 * @param string $type   Form type.
 * @param array  $values Values to keep.
 * @return void
 */
function xdj_core_form_check_rate( $type, $values ) {
	if ( xdj_core_rate_limited() ) {
		xdj_core_form_log_block( $type, 'rate' );
		xdj_core_form_fail( $type, $values, array( '_form' => __( 'Too many messages from your connection. Please wait ten minutes and try again.', 'xdj' ) ) );
	}
}

/**
 * Email the site owner about a new inquiry. Stays on the machine in local development
 * (the PHP sendmail path writes .eml files); SMTP is never configured here.
 *
 * @param string $type     Form type (passed to the recipient filter).
 * @param string $subject  Subject without the site prefix.
 * @param array  $lines    Label => value lines of the body.
 * @param string $reply_to Sender email for Reply-To (optional).
 * @return bool
 */
function xdj_core_notify( $type, $subject, $lines, $reply_to = '' ) {
	$to = (string) apply_filters( 'xdj_core_form_recipient', get_option( 'admin_email' ), $type );
	if ( ! is_email( $to ) ) {
		return false;
	}

	$site    = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$subject = sprintf( '[%s] %s', $site, $subject );

	$body = '';
	foreach ( $lines as $label => $value ) {
		if ( '' === (string) $value ) {
			continue;
		}
		$body .= $label . ': ' . $value . "\n";
	}
	$body .= "\n-- \n" . sprintf( /* translators: %s: site URL. */ __( 'Sent by the form on %s', 'xdj' ), home_url( '/' ) ) . "\n";

	$headers  = array( 'Content-Type: text/plain; charset=UTF-8' );
	$reply_to = sanitize_email( $reply_to );
	if ( $reply_to && is_email( $reply_to ) ) {
		$headers[] = 'Reply-To: ' . $reply_to;
	}

	// The default "wordpress@<host>" is invalid on a dot-less host such as localhost; fall back to the admin address.
	$from = static function ( $address ) {
		return is_email( $address ) ? $address : (string) get_option( 'admin_email' );
	};
	$name = static function ( $label ) use ( $site ) {
		return 'WordPress' === $label ? $site : $label;
	};
	add_filter( 'wp_mail_from', $from );
	add_filter( 'wp_mail_from_name', $name );
	$sent = wp_mail( $to, $subject, $body, $headers );
	remove_filter( 'wp_mail_from', $from );
	remove_filter( 'wp_mail_from_name', $name );

	return $sent;
}
