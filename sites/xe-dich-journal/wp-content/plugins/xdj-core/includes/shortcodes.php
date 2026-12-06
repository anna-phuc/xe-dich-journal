<?php
/**
 * Shortcodes for block content (QC-BACKEND BE-XDJ-01/04): the forms and small texts the section patterns need.
 *
 *   [xdj_newsletter_form]                    newsletter sign-up form (Subscribe band)
 *   [xdj_quote_form destination="hanoi"]     trip quote form; without destination: the destination being viewed
 *   [xdj_destination_name]                   title of the destination being viewed ("this destination" elsewhere)
 *   [xdj_quote_reply], [xdj_contact_reply]   reply-time promises from Settings → Xê Dịch Journal
 *
 * [xdj_contact_form] lives in includes/form-contact.php; [xdj_latest_stories] and [xdj_destination_regions] are
 * theme shortcodes (xdj-child, they print the theme's cards). If another theme is active, plain link lists
 * from xdj_core_section_fallbacks() stand in, so the Home page never shows raw shortcode text.
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'xdj_newsletter_form', 'xdj_core_newsletter_shortcode' );
add_shortcode( 'xdj_quote_form', 'xdj_core_quote_shortcode' );
add_shortcode( 'xdj_destination_name', 'xdj_core_destination_name_shortcode' );
add_shortcode( 'xdj_quote_reply', 'xdj_core_quote_reply_shortcode' );
add_shortcode( 'xdj_contact_reply', 'xdj_core_contact_reply_shortcode' );
add_action( 'init', 'xdj_core_section_fallbacks', 99 );

/**
 * Plain fallbacks for the theme's Home section shortcodes when xdj-child is not active.
 *
 * @return void
 */
function xdj_core_section_fallbacks() {
	if ( ! shortcode_exists( 'xdj_latest_stories' ) ) {
		add_shortcode( 'xdj_latest_stories', 'xdj_core_latest_stories_fallback' );
	}
	if ( ! shortcode_exists( 'xdj_destination_regions' ) ) {
		add_shortcode( 'xdj_destination_regions', 'xdj_core_destinations_fallback' );
	}
}

/**
 * Link list of posts or destinations.
 *
 * @param WP_Post[] $posts Posts.
 * @return string
 */
function xdj_core_link_list( $posts ) {
	if ( ! $posts ) {
		return '';
	}
	$items = '';
	foreach ( $posts as $item ) {
		$items .= sprintf( '<li><a href="%1$s">%2$s</a></li>', esc_url( get_permalink( $item ) ), esc_html( get_the_title( $item ) ) );
	}
	return '<ul class="xdj-link-list">' . $items . '</ul>';
}

/**
 * [xdj_latest_stories count="6"] without the theme.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function xdj_core_latest_stories_fallback( $atts ) {
	$atts = shortcode_atts( array( 'count' => 6 ), $atts, 'xdj_latest_stories' );
	return xdj_core_link_list(
		get_posts(
			array(
				'numberposts'      => min( 12, max( 1, absint( $atts['count'] ) ) ),
				'suppress_filters' => false,
			)
		)
	);
}

/**
 * [xdj_destination_regions] without the theme.
 *
 * @return string
 */
function xdj_core_destinations_fallback() {
	return xdj_core_link_list(
		get_posts(
			array(
				'post_type'        => 'destination',
				'numberposts'      => 24,
				'orderby'          => 'title',
				'order'            => 'ASC',
				'suppress_filters' => false,
			)
		)
	);
}

/**
 * [xdj_newsletter_form].
 *
 * @return string
 */
function xdj_core_newsletter_shortcode() {
	ob_start();
	xdj_core_newsletter_form();
	return (string) ob_get_clean();
}

/**
 * Destination from a shortcode attribute (slug or ID) or the destination being viewed.
 *
 * @param mixed $value Attribute value.
 * @return int 0 when none.
 */
function xdj_core_shortcode_destination( $value ) {
	$value = is_scalar( $value ) ? trim( (string) $value ) : '';
	if ( '' === $value ) {
		$id = (int) get_the_ID();
		return 'destination' === get_post_type( $id ) ? $id : 0;
	}
	if ( ctype_digit( $value ) ) {
		return (int) $value;
	}
	$post = get_page_by_path( sanitize_title( $value ), OBJECT, 'destination' );
	return $post ? (int) $post->ID : 0;
}

/**
 * [xdj_quote_form destination=""]: nothing when there is no published destination.
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function xdj_core_quote_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'destination' => '' ), is_array( $atts ) ? $atts : array(), 'xdj_quote_form' );
	$id   = xdj_core_shortcode_destination( $atts['destination'] );
	if ( ! xdj_core_is_live_destination( $id ) ) {
		return '';
	}
	ob_start();
	xdj_core_quote_form( $id );
	return (string) ob_get_clean();
}

/**
 * [xdj_destination_name destination=""].
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function xdj_core_destination_name_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'destination' => '' ), is_array( $atts ) ? $atts : array(), 'xdj_destination_name' );
	$id   = xdj_core_shortcode_destination( $atts['destination'] );
	return $id ? esc_html( get_the_title( $id ) ) : esc_html__( 'this destination', 'xdj' );
}

/**
 * [xdj_quote_reply] e.g. "within two working days".
 *
 * @return string
 */
function xdj_core_quote_reply_shortcode() {
	return esc_html( (string) xdj_core_setting( 'quote_reply' ) );
}

/**
 * [xdj_contact_reply] e.g. "within a week".
 *
 * @return string
 */
function xdj_core_contact_reply_shortcode() {
	return esc_html( (string) xdj_core_setting( 'contact_reply' ) );
}
