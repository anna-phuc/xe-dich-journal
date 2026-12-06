<?php
/**
 * Single destination: photo header band (parallax, CR-01.3), description + Trip info,
 * "Plan this trip" quote section (CR-01.6; block content from xdj-core, editable as a synced pattern), related stories.
 *
 * Hooks: `xdj_breadcrumbs` (T09), `xdj_after_destination` (T08 related stories, inc/related.php).
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main">
	<?php
	while ( have_posts() ) :
		the_post();
		$xdj_facts  = xdj_child_destination_facts();
		$xdj_region = xdj_child_destination_region();
		$xdj_quote  = function_exists( 'xdj_core_quote_form' );
		$xdj_bg     = xdj_child_thumbnail(
			'full',
			array(
				'alt'           => '',
				'loading'       => false,
				'fetchpriority' => 'high',
				'decoding'      => 'async',
				'sizes'         => xdj_child_hero_sizes( 'destination' ),
			)
		);
		?>
		<div class="xdj-wrap">
			<?php do_action( 'xdj_breadcrumbs' ); ?>
		</div>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'xdj-destination' ); ?>>
			<header class="xdj-dest-head<?php echo $xdj_bg ? ' xdj-dest-head--photo' : ''; ?>"<?php echo $xdj_bg ? ' data-xdj-parallax' : ''; ?>>
				<?php if ( $xdj_bg ) : ?>
					<div class="xdj-parallax-bg" aria-hidden="true"><?php echo $xdj_bg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() output. ?></div>
				<?php endif; ?>
				<div class="xdj-wrap xdj-dest-head__inner">
					<?php if ( $xdj_region ) : ?>
						<a class="xdj-eyebrow" href="<?php echo esc_url( get_term_link( $xdj_region ) ); ?>"><?php echo esc_html( $xdj_region->name ); ?></a>
					<?php endif; ?>
					<h1><?php the_title(); ?></h1>
					<?php if ( has_excerpt() ) : ?>
						<p><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>
					<?php if ( $xdj_quote ) : ?>
						<a class="xdj-btn xdj-btn--light" href="#quote"><?php esc_html_e( 'Get a free quote', 'xdj' ); ?><?php xdj_child_icon( 'arrow-right' ); ?></a>
					<?php endif; ?>
				</div>
			</header>

			<div class="xdj-wrap">
				<div class="xdj-dest-layout">
					<div class="xdj-prose xdj-dest-body">
						<?php the_content(); ?>
					</div>
					<aside class="xdj-trip" aria-labelledby="xdj-trip-h">
						<h2 id="xdj-trip-h"><?php esc_html_e( 'Trip info', 'xdj' ); ?></h2>
						<dl>
							<?php if ( $xdj_facts['best_time'] ) : ?>
								<div>
									<dt><?php xdj_child_icon( 'calendar' ); ?><?php esc_html_e( 'Best time', 'xdj' ); ?></dt>
									<dd><?php echo esc_html( $xdj_facts['best_time'] ); ?></dd>
								</div>
							<?php endif; ?>
							<?php if ( $xdj_facts['cost'] ) : ?>
								<div>
									<dt><?php xdj_child_icon( 'wallet' ); ?><?php esc_html_e( 'Cost per day', 'xdj' ); ?></dt>
									<dd><?php echo esc_html( xdj_child_cost_label( $xdj_facts['cost'] ) ); ?></dd>
								</div>
							<?php endif; ?>
							<?php if ( $xdj_facts['getting_around'] ) : ?>
								<div>
									<dt><?php xdj_child_icon( 'route' ); ?><?php esc_html_e( 'Getting around', 'xdj' ); ?></dt>
									<dd><?php echo esc_html( $xdj_facts['getting_around'] ); ?></dd>
								</div>
							<?php endif; ?>
						</dl>
					</aside>
				</div>
			</div>
		</article>

		<?php
		if ( $xdj_quote && function_exists( 'xdj_core_plan_trip_section' ) ) {
			// "Plan this trip" (id="quote"): synced pattern chosen in Settings → Xê Dịch Journal, with the quote form.
			echo xdj_core_plan_trip_section(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered block content.
		}
		?>
	<?php endwhile; ?>
	<?php do_action( 'xdj_after_destination' ); ?>
	<div class="xdj-bottom-space"></div>
</main>
<?php
get_footer();
