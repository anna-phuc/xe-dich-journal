<?php
/**
 * Destinations archive (/destinations/).
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

get_header();

get_template_part(
	'template-parts/destination-archive',
	null,
	array(
		'title'       => post_type_archive_title( '', false ),
		// Intro text from Settings → Xê Dịch Journal (BE-XDJ-01); built-in sentence without xdj-core.
		'description' => '<p>' . ( function_exists( 'xdj_core_setting' ) ? wp_kses_post( (string) xdj_core_setting( 'destinations_intro' ) ) : esc_html__( 'Places we know well, with the best time to go, what a day costs and how to get around.', 'xdj' ) ) . '</p>',
		'current'     => 0,
	)
);

get_footer();
