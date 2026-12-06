<?php
/**
 * Fallback template (any view without a more specific template).
 *
 * The parent theme's templates expect its own header/footer wrappers, so the child
 * keeps a complete fallback of its own.
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main">
	<div class="xdj-wrap">
		<header class="xdj-page-head">
			<h1><?php echo esc_html( is_singular() ? single_post_title( '', false ) : wp_strip_all_tags( get_the_archive_title() ) ); ?></h1>
		</header>
		<?php if ( is_singular() ) : ?>
			<?php
			while ( have_posts() ) {
				the_post();
				echo '<div class="xdj-prose">';
				the_content();
				echo '</div>';
			}
			?>
		<?php elseif ( have_posts() ) : ?>
			<?php get_template_part( 'template-parts/post-grid' ); ?>
		<?php else : ?>
			<p class="xdj-empty"><?php esc_html_e( 'Nothing here yet.', 'xdj' ); ?></p>
		<?php endif; ?>
		<div class="xdj-bottom-space"></div>
	</div>
</main>
<?php
get_footer();
