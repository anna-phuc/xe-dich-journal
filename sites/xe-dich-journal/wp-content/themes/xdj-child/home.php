<?php
/**
 * Posts page ("Stories"): every story, newest first, with category chips.
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

get_header();

$xdj_posts_page = (int) get_option( 'page_for_posts' );
$xdj_title      = $xdj_posts_page ? get_the_title( $xdj_posts_page ) : __( 'Stories', 'xdj' );
$xdj_intro      = $xdj_posts_page ? get_the_excerpt( $xdj_posts_page ) : '';
?>
<main id="main">
	<div class="xdj-wrap">
		<?php do_action( 'xdj_breadcrumbs' ); ?>
		<header class="xdj-page-head">
			<h1><?php echo esc_html( $xdj_title ); ?></h1>
			<?php if ( $xdj_intro ) : ?>
				<p><?php echo esc_html( $xdj_intro ); ?></p>
			<?php endif; ?>
		</header>

		<?php xdj_child_category_chips( __( 'Browse by category', 'xdj' ) ); ?>

		<?php if ( have_posts() ) : ?>
			<?php get_template_part( 'template-parts/post-grid' ); ?>
		<?php else : ?>
			<p class="xdj-empty"><?php esc_html_e( 'No stories yet.', 'xdj' ); ?></p>
		<?php endif; ?>
		<div class="xdj-bottom-space"></div>
	</div>
</main>
<?php
get_footer();
