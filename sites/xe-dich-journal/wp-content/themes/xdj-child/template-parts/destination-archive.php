<?php
/**
 * Shared body of the destination archive and region pages: heading, region chips, card grid, pagination.
 *
 * Args: title (string), description (HTML-safe string, may be empty), current (region term ID, 0 = All).
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

$xdj_args = wp_parse_args(
	$args,
	array(
		'title'       => '',
		'description' => '',
		'current'     => 0,
	)
);
?>
<main id="main">
	<div class="xdj-wrap">
		<?php do_action( 'xdj_breadcrumbs' ); ?>
		<header class="xdj-page-head">
			<h1><?php echo esc_html( $xdj_args['title'] ); ?></h1>
			<?php if ( $xdj_args['description'] ) : ?>
				<div class="xdj-page-head__desc"><?php echo wp_kses_post( $xdj_args['description'] ); ?></div>
			<?php endif; ?>
		</header>

		<?php xdj_child_region_chips( (int) $xdj_args['current'] ); ?>

		<?php if ( have_posts() ) : ?>
			<div class="xdj-grid xdj-grid--c3">
				<?php
				while ( have_posts() ) {
					the_post();
					get_template_part( 'template-parts/card-destination', null, array( 'heading' => 'h2' ) );
				}
				?>
			</div>
			<?php xdj_child_pagination(); ?>
		<?php else : ?>
			<p class="xdj-empty"><?php esc_html_e( 'No destinations here yet. Try another region.', 'xdj' ); ?></p>
		<?php endif; ?>
		<div class="xdj-bottom-space"></div>
	</div>
</main>
