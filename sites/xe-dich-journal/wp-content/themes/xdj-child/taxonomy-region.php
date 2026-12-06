<?php
/**
 * Region archive (/region/<slug>/): same layout as the destinations archive.
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

get_header();

get_template_part(
	'template-parts/destination-archive',
	null,
	array(
		'title'       => single_term_title( '', false ),
		'description' => term_description(),
		'current'     => get_queried_object_id(),
	)
);

get_footer();
