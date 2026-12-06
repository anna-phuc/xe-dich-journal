<?php
/**
 * Reading time (200 words per minute). T07 extends this file with the table of contents.
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Estimated reading time of a post in whole minutes (at least 1).
 *
 * @param int|WP_Post|null $post Post or ID; defaults to the current post.
 * @return int
 */
function xdj_child_reading_time( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return 1;
	}

	$text  = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
	$words = str_word_count( $text );

	return max( 1, (int) ceil( $words / 200 ) );
}

/**
 * Reading time label, e.g. "6 min read".
 *
 * @param int|WP_Post|null $post Post or ID; defaults to the current post.
 * @return string Plain text (escape on output).
 */
function xdj_child_reading_time_label( $post = null ) {
	$minutes = xdj_child_reading_time( $post );

	/* translators: %d: number of minutes. */
	return sprintf( _n( '%d min read', '%d min read', $minutes, 'xdj' ), $minutes );
}
