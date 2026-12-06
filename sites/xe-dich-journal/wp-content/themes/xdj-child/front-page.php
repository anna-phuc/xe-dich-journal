<?php
/**
 * Home: the content of the Home page (Pages → Home), made of the xdj-core blocks – home hero (featured story),
 * latest stories, destinations by region, Subscribe band – all edited on the block editor canvas.
 *
 * If the hero block was removed from the page, the hero is printed here anyway (it carries the only H1).
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main">
	<?php
	while ( have_posts() ) {
		the_post();
		if ( ! has_block( 'xdj/home-hero' ) ) {
			echo xdj_child_home_hero( xdj_child_home_hero_attrs() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in xdj_child_home_hero().
		}
		the_content();
	}
	?>
</main>

<?php
get_footer();
