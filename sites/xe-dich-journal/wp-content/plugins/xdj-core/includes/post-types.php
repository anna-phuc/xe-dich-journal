<?php
/**
 * Destination post type, Region taxonomy and registered meta.
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the `destination` post type.
 *
 * @return void
 */
function xdj_core_register_post_types() {
	$labels = array(
		'name'                  => _x( 'Destinations', 'post type general name', 'xdj' ),
		'singular_name'         => _x( 'Destination', 'post type singular name', 'xdj' ),
		'menu_name'             => _x( 'Destinations', 'admin menu', 'xdj' ),
		'add_new'               => __( 'Add New', 'xdj' ),
		'add_new_item'          => __( 'Add New Destination', 'xdj' ),
		'edit_item'             => __( 'Edit Destination', 'xdj' ),
		'new_item'              => __( 'New Destination', 'xdj' ),
		'view_item'             => __( 'View Destination', 'xdj' ),
		'view_items'            => __( 'View Destinations', 'xdj' ),
		'search_items'          => __( 'Search Destinations', 'xdj' ),
		'not_found'             => __( 'No destinations found.', 'xdj' ),
		'not_found_in_trash'    => __( 'No destinations found in Trash.', 'xdj' ),
		'all_items'             => __( 'All Destinations', 'xdj' ),
		'archives'              => __( 'Destination Archives', 'xdj' ),
		'featured_image'        => __( 'Destination image', 'xdj' ),
		'set_featured_image'    => __( 'Set destination image', 'xdj' ),
		'remove_featured_image' => __( 'Remove destination image', 'xdj' ),
		'use_featured_image'    => __( 'Use as destination image', 'xdj' ),
		'item_published'        => __( 'Destination published.', 'xdj' ),
		'item_updated'          => __( 'Destination updated.', 'xdj' ),
	);

	register_post_type(
		'destination',
		array(
			'labels'        => $labels,
			'description'   => __( 'Places in Vietnam and nearby covered by the journal.', 'xdj' ),
			'public'        => true,
			'has_archive'   => 'destinations',
			'rewrite'       => array(
				'slug'       => 'destinations',
				'with_front' => false,
			),
			'menu_position' => 5,
			'menu_icon'     => 'dashicons-location-alt',
			'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields', 'revisions' ),
			'show_in_rest'  => true,
			'taxonomies'    => array( 'region' ),
		)
	);
}
add_action( 'init', 'xdj_core_register_post_types' );

/**
 * Register the hierarchical `region` taxonomy for destinations.
 *
 * @return void
 */
function xdj_core_register_taxonomies() {
	$labels = array(
		'name'          => _x( 'Regions', 'taxonomy general name', 'xdj' ),
		'singular_name' => _x( 'Region', 'taxonomy singular name', 'xdj' ),
		'search_items'  => __( 'Search Regions', 'xdj' ),
		'all_items'     => __( 'All Regions', 'xdj' ),
		'parent_item'   => __( 'Parent Region', 'xdj' ),
		'edit_item'     => __( 'Edit Region', 'xdj' ),
		'update_item'   => __( 'Update Region', 'xdj' ),
		'add_new_item'  => __( 'Add New Region', 'xdj' ),
		'new_item_name' => __( 'New Region Name', 'xdj' ),
		'menu_name'     => __( 'Regions', 'xdj' ),
		'not_found'     => __( 'No regions found.', 'xdj' ),
	);

	register_taxonomy(
		'region',
		array( 'destination' ),
		array(
			'labels'            => $labels,
			'hierarchical'      => true,
			'public'            => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array(
				'slug'       => 'region',
				'with_front' => false,
			),
		)
	);
}
add_action( 'init', 'xdj_core_register_taxonomies' );

/**
 * Meta auth callback: only users who can edit the post may change its meta.
 *
 * @param bool   $allowed  Whether the user can edit the meta (unused).
 * @param string $meta_key Meta key (unused).
 * @param int    $post_id  Post ID.
 * @return bool
 */
function xdj_core_meta_auth( $allowed, $meta_key, $post_id ) {
	return current_user_can( 'edit_post', (int) $post_id );
}

/**
 * Sanitize a non-negative whole number of US dollars.
 *
 * @param mixed $value Raw value.
 * @return int
 */
function xdj_core_sanitize_cost( $value ) {
	return absint( $value );
}

/**
 * Sanitize a destination ID: must point at an existing `destination`, else 0.
 *
 * @param mixed $value Raw value.
 * @return int
 */
function xdj_core_sanitize_destination_id( $value ) {
	$id = absint( $value );
	if ( $id && 'destination' === get_post_type( $id ) ) {
		return $id;
	}
	return 0;
}

/**
 * Register meta for destinations and the post -> destination link.
 *
 * @return void
 */
function xdj_core_register_meta() {
	$destination_meta = array(
		'xdj_best_time'      => array(
			'type'              => 'string',
			'description'       => __( 'Best time to visit, e.g. "October to April".', 'xdj' ),
			'sanitize_callback' => 'sanitize_text_field',
		),
		'xdj_cost_per_day'   => array(
			'type'              => 'integer',
			'description'       => __( 'Estimated cost per day in USD.', 'xdj' ),
			'sanitize_callback' => 'xdj_core_sanitize_cost',
		),
		'xdj_getting_around' => array(
			'type'              => 'string',
			'description'       => __( 'How to get around.', 'xdj' ),
			'sanitize_callback' => 'sanitize_textarea_field',
		),
	);

	foreach ( $destination_meta as $key => $args ) {
		register_post_meta(
			'destination',
			$key,
			array_merge(
				$args,
				array(
					'single'        => true,
					'show_in_rest'  => true,
					'auth_callback' => 'xdj_core_meta_auth',
				)
			)
		);
	}

	register_post_meta(
		'post',
		'xdj_destination_id',
		array(
			'type'              => 'integer',
			'description'       => __( 'ID of the destination this story is about.', 'xdj' ),
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'xdj_core_sanitize_destination_id',
			'auth_callback'     => 'xdj_core_meta_auth',
		)
	);
}
add_action( 'init', 'xdj_core_register_meta' );
