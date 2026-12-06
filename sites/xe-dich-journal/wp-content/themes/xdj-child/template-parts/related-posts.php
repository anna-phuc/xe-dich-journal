<?php
/**
 * Related stories section: heading + up to three story cards.
 *
 * Args: id (heading id), title (plain text), posts (WP_Post[]), alt (bool: full-width tinted band,
 * used on destination pages).
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

$xdj_args = wp_parse_args(
	$args,
	array(
		'id'    => 'xdj-related-h',
		'title' => '',
		'posts' => array(),
		'alt'   => false,
	)
);

if ( ! $xdj_args['posts'] ) {
	return;
}
?>
<section class="xdj-section xdj-related<?php echo $xdj_args['alt'] ? ' xdj-section--alt' : ''; ?>" aria-labelledby="<?php echo esc_attr( $xdj_args['id'] ); ?>">
	<?php if ( $xdj_args['alt'] ) : ?>
		<div class="xdj-wrap">
	<?php endif; ?>
	<div class="xdj-section-head xdj-reveal">
		<h2 id="<?php echo esc_attr( $xdj_args['id'] ); ?>"><?php echo esc_html( $xdj_args['title'] ); ?></h2>
	</div>
	<div class="xdj-grid xdj-grid--c3">
		<?php
		foreach ( $xdj_args['posts'] as $xdj_related_post ) {
			$GLOBALS['post'] = $xdj_related_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restored by wp_reset_postdata() below.
			setup_postdata( $xdj_related_post );
			get_template_part( 'template-parts/card-post', null, array( 'heading' => 'h3' ) );
		}
		wp_reset_postdata();
		?>
	</div>
	<?php if ( $xdj_args['alt'] ) : ?>
		</div>
	<?php endif; ?>
</section>
