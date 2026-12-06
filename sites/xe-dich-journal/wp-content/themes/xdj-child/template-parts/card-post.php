<?php
/**
 * Story card: 3:2 image, category eyebrow, title (the only link for screen readers), excerpt, meta.
 *
 * Args: heading (h2|h3, default h3) – pick the level that follows the section heading.
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

$xdj_heading = ( isset( $args['heading'] ) && 'h2' === $args['heading'] ) ? 'h2' : 'h3';
$xdj_thumb   = xdj_child_thumbnail(
	'xdj-card',
	array(
		'alt'     => '',
		'loading' => 'lazy',
		'sizes'   => '(min-width: 1024px) 373px, (min-width: 768px) 50vw, 100vw',
	)
);
?>
<article class="xdj-card xdj-reveal">
	<?php if ( $xdj_thumb ) : ?>
		<a class="xdj-card__thumb" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php echo $xdj_thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() output. ?></a>
	<?php endif; ?>
	<?php xdj_child_category_eyebrow(); ?>
	<<?php echo esc_html( $xdj_heading ); ?> class="xdj-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></<?php echo esc_html( $xdj_heading ); ?>>
	<?php if ( has_excerpt() ) : ?>
		<p class="xdj-card__ex"><?php echo esc_html( get_the_excerpt() ); ?></p>
	<?php endif; ?>
	<?php xdj_child_post_meta(); ?>
</article>
