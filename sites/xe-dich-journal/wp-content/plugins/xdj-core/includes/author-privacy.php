<?php
/**
 * Author archive privacy: no archive for accounts without public content,
 * and no ?author=N redirect that would reveal a login name.
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Post types that count as public authorship.
 *
 * @return string[]
 */
function xdj_core_author_post_types() {
	return array( 'post', 'page', 'destination' );
}

/**
 * Send a 404 for author archives that should not exist.
 *
 * - /?author=N (query string): always 404, so the canonical redirect to
 *   /author/<login>/ never runs and user IDs cannot be enumerated.
 * - /author/<slug>/: 404 when the user has no published post, page or destination
 *   (for example the administrator account).
 *
 * Runs before redirect_canonical() (priority 10 on the same hook).
 *
 * @return void
 */
function xdj_core_author_archive_404() {
	if ( is_admin() || ! is_author() ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check of a public query var.
	$by_id = isset( $_GET['author'] );

	$author = get_queried_object();
	$hide   = $by_id || ! ( $author instanceof WP_User );

	if ( ! $hide ) {
		$hide = 0 === (int) count_user_posts( $author->ID, xdj_core_author_post_types(), true );
	}

	if ( ! $hide ) {
		return;
	}

	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
	remove_action( 'template_redirect', 'redirect_canonical' );
}
add_action( 'template_redirect', 'xdj_core_author_archive_404', 1 );

/**
 * REST users list for visitors: only authors of public content (post, page, destination).
 *
 * WordPress lists every user with a published item of any REST post type, so a global styles or synced pattern
 * post saved by the administrator in the Site Editor would publish the administrator's login in /wp-json/wp/v2/users.
 *
 * @param array $args WP_User_Query arguments.
 * @return array
 */
function xdj_core_rest_user_query( $args ) {
	if ( ! empty( $args['has_published_posts'] ) && ! current_user_can( 'list_users' ) ) {
		$asked                       = true === $args['has_published_posts'] ? xdj_core_author_post_types() : (array) $args['has_published_posts'];
		$types                       = array_values( array_intersect( $asked, xdj_core_author_post_types() ) );
		$args['has_published_posts'] = $types ? $types : xdj_core_author_post_types();
	}
	return $args;
}
add_filter( 'rest_user_query', 'xdj_core_rest_user_query' );

/**
 * Same rule for /wp-json/wp/v2/users/<id>: during a REST request by a visitor, the published-post count that
 * makes a user readable only counts public content types.
 *
 * @param int          $count       Number of posts.
 * @param int          $userid      User ID.
 * @param string|array $post_type   Post type(s) counted.
 * @param bool         $public_only Only public posts.
 * @return int
 */
function xdj_core_rest_user_post_count( $count, $userid, $post_type, $public_only ) {
	static $busy = false;
	if ( $busy || ! $count || ! defined( 'REST_REQUEST' ) || ! REST_REQUEST || current_user_can( 'list_users' ) ) {
		return $count;
	}
	$asked = (array) $post_type;
	$types = array_values( array_intersect( $asked, xdj_core_author_post_types() ) );
	if ( count( $types ) === count( $asked ) ) {
		return $count;
	}
	$busy  = true;
	$count = $types ? (int) count_user_posts( $userid, $types, $public_only ) : 0;
	$busy  = false;
	return $count;
}
add_filter( 'get_usernumposts', 'xdj_core_rest_user_post_count', 10, 4 );
