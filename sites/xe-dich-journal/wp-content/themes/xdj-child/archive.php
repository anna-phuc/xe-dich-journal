<?php
/**
 * Story archives: category, tag, author (and date archives as a fallback).
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

get_header();

$xdj_is_author = is_author();
$xdj_author_id = $xdj_is_author ? (int) get_queried_object_id() : 0;

if ( is_category() || is_tag() ) {
	$xdj_title       = single_term_title( '', false );
	$xdj_description = term_description();
	$xdj_eyebrow     = is_category() ? __( 'Stories', 'xdj' ) : __( 'Tag', 'xdj' );
} elseif ( $xdj_is_author ) {
	$xdj_title       = (string) get_the_author_meta( 'display_name', $xdj_author_id );
	$xdj_bio         = (string) get_the_author_meta( 'description', $xdj_author_id );
	$xdj_description = $xdj_bio ? '<p>' . esc_html( $xdj_bio ) . '</p>' : '';
	$xdj_eyebrow     = __( 'Author', 'xdj' );
} else {
	$xdj_title       = wp_strip_all_tags( get_the_archive_title() );
	$xdj_description = get_the_archive_description();
	$xdj_eyebrow     = __( 'Archive', 'xdj' );
}
?>
<main id="main">
	<div class="xdj-wrap">
		<?php do_action( 'xdj_breadcrumbs' ); ?>
		<header class="xdj-page-head<?php echo $xdj_is_author ? ' xdj-page-head--author' : ''; ?>">
			<?php
			if ( $xdj_is_author ) {
				xdj_child_avatar_initial( $xdj_author_id );
				echo '<div>';
			}
			?>
			<span class="xdj-eyebrow"><?php echo esc_html( $xdj_eyebrow ); ?></span>
			<h1><?php echo esc_html( $xdj_title ); ?></h1>
			<?php if ( $xdj_description ) : ?>
				<div class="xdj-page-head__desc"><?php echo wp_kses_post( $xdj_description ); ?></div>
			<?php endif; ?>
			<?php
			if ( $xdj_is_author ) {
				echo '</div>';
			}
			?>
		</header>

		<?php if ( is_category() ) : ?>
			<?php xdj_child_category_chips( __( 'Browse by category', 'xdj' ) ); ?>
		<?php endif; ?>

		<?php if ( have_posts() ) : ?>
			<?php get_template_part( 'template-parts/post-grid' ); ?>
		<?php else : ?>
			<p class="xdj-empty"><?php esc_html_e( 'No stories here yet.', 'xdj' ); ?></p>
		<?php endif; ?>
		<div class="xdj-bottom-space"></div>
	</div>
</main>
<?php
get_footer();
