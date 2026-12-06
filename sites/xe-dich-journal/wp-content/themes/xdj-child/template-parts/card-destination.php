<?php
/**
 * Destination card: image, region, name, best time, cost per day and a secondary "Get a quote" link
 * to the destination's #quote form (CR-01.6; only when xdj-core provides the form). No nested links.
 *
 * Args: heading (h2|h3, default h3).
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

$xdj_heading = ( isset( $args['heading'] ) && 'h2' === $args['heading'] ) ? 'h2' : 'h3';
$xdj_facts   = xdj_child_destination_facts();
$xdj_region  = xdj_child_destination_region();
$xdj_thumb   = xdj_child_thumbnail(
	'xdj-card',
	array(
		'alt'     => '',
		'loading' => 'lazy',
		'sizes'   => '(min-width: 1024px) 373px, (min-width: 768px) 50vw, 100vw',
	)
);
?>
<article class="xdj-card xdj-card--dest xdj-reveal">
	<?php if ( $xdj_thumb ) : ?>
		<a class="xdj-card__thumb" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php echo $xdj_thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() output. ?></a>
	<?php endif; ?>
	<div class="xdj-card__body">
		<?php if ( $xdj_region ) : ?>
			<a class="xdj-eyebrow" href="<?php echo esc_url( get_term_link( $xdj_region ) ); ?>"><?php echo esc_html( $xdj_region->name ); ?></a>
		<?php endif; ?>
		<<?php echo esc_html( $xdj_heading ); ?> class="xdj-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></<?php echo esc_html( $xdj_heading ); ?>>
		<dl class="xdj-facts">
			<?php if ( $xdj_facts['best_time'] ) : ?>
				<div>
					<dt class="screen-reader-text"><?php esc_html_e( 'Best time', 'xdj' ); ?></dt>
					<dd><?php xdj_child_icon( 'calendar' ); ?><?php echo esc_html( $xdj_facts['best_time'] ); ?></dd>
				</div>
			<?php endif; ?>
			<?php if ( $xdj_facts['cost'] ) : ?>
				<div>
					<dt class="screen-reader-text"><?php esc_html_e( 'Cost per day', 'xdj' ); ?></dt>
					<dd><?php xdj_child_icon( 'wallet' ); ?><?php echo esc_html( xdj_child_cost_label( $xdj_facts['cost'] ) ); ?></dd>
				</div>
			<?php endif; ?>
		</dl>
		<?php if ( function_exists( 'xdj_core_quote_form' ) ) : ?>
			<a class="xdj-btn xdj-btn--sec xdj-btn--sm xdj-card__quote" href="<?php echo esc_url( get_permalink() . '#quote' ); ?>"><?php esc_html_e( 'Get a quote', 'xdj' ); ?><span class="screen-reader-text">
				<?php
				/* translators: %s: destination name. Read after the visible "Get a quote" by screen readers. */
				echo ' ' . esc_html( sprintf( __( 'for %s', 'xdj' ), get_the_title() ) );
				?>
			</span></a>
		<?php endif; ?>
	</div>
</article>
