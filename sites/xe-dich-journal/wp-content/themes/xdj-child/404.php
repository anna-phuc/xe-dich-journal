<?php
/**
 * 404: friendly message, search form, back-home link and three recent stories.
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

get_header();

$xdj_suggest = new WP_Query(
	array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => 3,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	)
);
?>
<main id="main">
	<div class="xdj-wrap">
		<section class="xdj-nf">
			<p class="xdj-nf__big" aria-hidden="true">404</p>
			<h1><?php esc_html_e( 'This road leads nowhere', 'xdj' ); ?></h1>
			<p><?php esc_html_e( 'The page you are looking for has moved or never existed. Try a search, or head back to the start.', 'xdj' ); ?></p>
			<?php get_search_form( array( 'aria_label' => __( 'Search the journal', 'xdj' ) ) ); ?>
			<a class="xdj-btn xdj-btn--sec" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to home', 'xdj' ); ?></a>
		</section>

		<?php if ( $xdj_suggest->have_posts() ) : ?>
			<section class="xdj-section xdj-section--flush-top" aria-labelledby="xdj-nf-h">
				<h2 id="xdj-nf-h"><?php esc_html_e( 'Or start with one of these', 'xdj' ); ?></h2>
				<div class="xdj-grid xdj-grid--c3">
					<?php
					while ( $xdj_suggest->have_posts() ) {
						$xdj_suggest->the_post();
						get_template_part( 'template-parts/card-post' );
					}
					wp_reset_postdata();
					?>
				</div>
			</section>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
