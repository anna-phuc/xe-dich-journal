<?php
/**
 * Single story.
 *
 * Hooks: `xdj_breadcrumbs` (T09), `xdj_before_post_content` (free; the T07 table of contents is
 * added by a `the_content` filter in inc/toc.php), `xdj_after_post_content` (T09 share buttons) and
 * `xdj_after_post` (T08 related stories, inc/related.php). The related destination box (T08) follows
 * the author box, as in the wireframe. Comments are switched off site-wide (CR-01.4, xdj-core), so
 * no comments template is loaded.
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
			$xdj_hero_id = get_post_thumbnail_id();
			?>
			<?php do_action( 'xdj_breadcrumbs' ); ?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'xdj-article' ); ?>>
				<header class="xdj-post-head">
					<?php xdj_child_category_eyebrow(); ?>
					<h1><?php the_title(); ?></h1>
					<?php if ( has_excerpt() ) : ?>
						<p class="xdj-lede"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>
					<?php
					xdj_child_post_meta(
						array(
							'date'        => true,
							'author_link' => true,
						)
					);
					?>
				</header>

				<?php if ( $xdj_hero_id ) : ?>
					<figure class="xdj-post-hero">
						<?php
						echo wp_get_attachment_image(
							$xdj_hero_id,
							'full',
							false,
							array(
								'loading'       => false,
								'fetchpriority' => 'high',
								'sizes'         => xdj_child_hero_sizes( 'post' ),
							)
						);
						$xdj_caption = wp_get_attachment_caption( $xdj_hero_id );
						if ( $xdj_caption ) {
							echo '<figcaption>' . esc_html( $xdj_caption ) . '</figcaption>';
						}
						?>
					</figure>
				<?php endif; ?>

				<div class="xdj-prose">
					<?php do_action( 'xdj_before_post_content' ); ?>
					<?php the_content(); ?>
				</div>

				<footer class="xdj-post-foot">
					<?php
					$xdj_tags = get_the_tags();
					if ( $xdj_tags && ! is_wp_error( $xdj_tags ) ) :
						?>
						<ul class="xdj-tags" aria-label="<?php esc_attr_e( 'Tags', 'xdj' ); ?>">
							<?php foreach ( $xdj_tags as $xdj_tag ) : ?>
								<li><a class="xdj-tag" href="<?php echo esc_url( get_tag_link( $xdj_tag ) ); ?>"><?php echo esc_html( $xdj_tag->name ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>

					<?php do_action( 'xdj_after_post_content' ); ?>

					<?php xdj_child_author_box( (int) get_the_author_meta( 'ID' ) ); ?>

					<?php xdj_child_related_destination( get_the_ID() ); ?>
				</footer>
			</article>

			<?php do_action( 'xdj_after_post' ); ?>
		<?php endwhile; ?>
		<div class="xdj-bottom-space"></div>
	</div>
</main>
<?php
get_footer();
