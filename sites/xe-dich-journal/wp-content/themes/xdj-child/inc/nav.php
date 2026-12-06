<?php
/**
 * Navigation helpers: menu rendering and current-item states.
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Print a menu location (no container, no fallback).
 *
 * @param string $location   Theme location.
 * @param string $menu_class Class of the <ul>.
 * @param int    $depth      Depth (0 = all).
 * @param bool   $chevron    Add a chevron to parent items.
 * @return void
 */
function xdj_child_menu( $location, $menu_class, $depth = 0, $chevron = false ) {
	if ( ! has_nav_menu( $location ) ) {
		return;
	}

	wp_nav_menu(
		array(
			'theme_location' => $location,
			'container'      => false,
			'menu_class'     => $menu_class,
			'depth'          => $depth,
			'fallback_cb'    => false,
			'xdj_chevron'    => $chevron,
		)
	);
}

/**
 * Chevron icon after top-level parent items in the desktop menu.
 *
 * @param string   $title     Item title (already filtered HTML).
 * @param WP_Post  $menu_item Menu item.
 * @param stdClass $args      wp_nav_menu() arguments.
 * @param int      $depth     Item depth.
 * @return string
 */
function xdj_child_menu_chevron( $title, $menu_item, $args, $depth ) {
	if ( 0 === $depth && ! empty( $args->xdj_chevron ) && in_array( 'menu-item-has-children', (array) $menu_item->classes, true ) ) {
		$title .= xdj_child_get_icon( 'chevron-down' );
	}

	return $title;
}
add_filter( 'nav_menu_item_title', 'xdj_child_menu_chevron', 10, 4 );

/**
 * Mark the "Destinations" item as current on single destinations and region pages, and the
 * posts page ("Stories") on stories and story archives. WordPress's own `current_page_parent`
 * is not used because it also flags the posts page on destination views.
 *
 * @param string[] $classes   Item classes.
 * @param WP_Post  $menu_item Menu item.
 * @return string[]
 */
function xdj_child_menu_current_section( $classes, $menu_item ) {
	if ( is_singular( 'destination' ) || is_tax( 'region' ) ) {
		$archive = get_post_type_archive_link( 'destination' );
		if ( $archive && untrailingslashit( $menu_item->url ) === untrailingslashit( $archive ) ) {
			$classes[] = 'current-menu-ancestor';
		}
	}

	$posts_page = (int) get_option( 'page_for_posts' );
	if ( $posts_page && 'post_type' === $menu_item->type && (int) $menu_item->object_id === $posts_page
		&& ( is_singular( 'post' ) || is_category() || is_tag() || is_author() ) ) {
		$classes[] = 'current-menu-ancestor';
	}

	return $classes;
}
add_filter( 'nav_menu_css_class', 'xdj_child_menu_current_section', 10, 2 );
