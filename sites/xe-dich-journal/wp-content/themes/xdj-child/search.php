<?php
/**
 * Search results: form, result count, grid; empty state suggests categories.
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

get_header();

global $wp_query;
$xdj_query = get_search_query();
$xdj_found = (int) $wp_query->found_posts;
?>
<main id="main">
	<div class="xdj-wrap">
		<header class="xdj-page-head">
			<h1>
				<?php
				if ( '' === $xdj_query ) {
					esc_html_e( 'Search the journal', 'xdj' );
				} else {
					/* translators: %s: search terms. */
					echo esc_html( sprintf( __( 'Search results for “%s”', 'xdj' ), $xdj_query ) );
				}
				?>
			</h1>
			<?php get_search_form( array( 'aria_label' => __( 'Search again', 'xdj' ) ) ); ?>
			<?php if ( '' !== $xdj_query ) : ?>
				<p class="xdj-hint" role="status">
					<?php
					/* translators: %d: number of results. */
					echo esc_html( sprintf( _n( '%d result', '%d results', $xdj_found, 'xdj' ), $xdj_found ) );
					?>
				</p>
			<?php endif; ?>
		</header>

		<?php if ( '' !== $xdj_query && have_posts() ) : ?>
			<?php get_template_part( 'template-parts/post-grid' ); ?>
		<?php else : ?>
			<div class="xdj-empty">
				<?php if ( '' !== $xdj_query ) : ?>
					<h2><?php esc_html_e( 'No results', 'xdj' ); ?></h2>
					<p><?php esc_html_e( 'Nothing matched those words. Try a place name, or browse a category instead:', 'xdj' ); ?></p>
				<?php else : ?>
					<p><?php esc_html_e( 'Type a place, a dish or a topic above, or browse a category:', 'xdj' ); ?></p>
				<?php endif; ?>
				<?php xdj_child_category_chips( __( 'Categories', 'xdj' ) ); ?>
			</div>
		<?php endif; ?>
		<div class="xdj-bottom-space"></div>
	</div>
</main>
<?php
get_footer();
