<?php
/**
 * Comments are switched off site-wide (CR-01.4, the owner asked to drop the comment form).
 *
 * Nothing is deleted: comments already in the database stay in the admin, they are simply
 * no longer accepted or shown on the front end.
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'comments_open', '__return_false', 20 );
add_filter( 'pings_open', '__return_false', 20 );

/*
 * No comment feeds in <head> (`/comments/feed/`, `/<post>/feed/`) and no X-Pingback header,
 * since nothing can be commented on or pinged any more.
 */
add_filter( 'feed_links_show_comments_feed', '__return_false' );

/**
 * Drop the X-Pingback response header.
 *
 * @param array $headers Response headers.
 * @return array
 */
function xdj_core_remove_pingback_header( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers;
}
add_filter( 'wp_headers', 'xdj_core_remove_pingback_header' );

/**
 * Never print existing comments through a theme's comments template.
 *
 * @return array
 */
function xdj_core_hide_comments() {
	return array();
}
add_filter( 'comments_array', 'xdj_core_hide_comments', 20 );

/**
 * Report zero comments on the front end so no "N comments" link or count is printed.
 *
 * @param int|string $count Comment count.
 * @return int|string
 */
function xdj_core_zero_comment_count( $count ) {
	return is_admin() ? $count : 0;
}
add_filter( 'get_comments_number', 'xdj_core_zero_comment_count', 20 );
