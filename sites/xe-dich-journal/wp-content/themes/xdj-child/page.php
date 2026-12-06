<?php
/**
 * Static pages (About, Contact, About this project, Privacy Policy): one 680px reading column.
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main">
	<div class="xdj-wrap">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<?php do_action( 'xdj_breadcrumbs' ); ?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'xdj-page' ); ?>>
				<header class="xdj-post-head">
					<h1><?php the_title(); ?></h1>
					<?php if ( has_excerpt() ) : ?>
						<p class="xdj-lede"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>
				</header>
				<div class="xdj-prose">
					<?php the_content(); ?>
				</div>
			</article>
		<?php endwhile; ?>
		<div class="xdj-bottom-space"></div>
	</div>
</main>
<?php
get_footer();
