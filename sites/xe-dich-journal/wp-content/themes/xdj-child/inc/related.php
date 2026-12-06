<?php
/**
 * Related content: stories from the same category under a story, the destination a story is
 * linked to (meta `xdj_destination_id`, registered in xdj-core), and the stories linked to a
 * destination on its page.
 *
 * Every list is one WP_Query (a second one only when the first is empty), run once per page, never
 * inside a loop; `no_found_rows` skips the row count and featured images are primed in one go.
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Number of cards in a related list.
 */
const XDJ_CHILD_RELATED_COUNT = 3;

/**
 * Run a small post query for a related list.
 *
 * @param array $args WP_Query arguments (merged over the defaults).
 * @return WP_Query
 */
function xdj_child_related_query( $args ) {
	$query = new WP_Query(
		array_merge(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => XDJ_CHILD_RELATED_COUNT,
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			),
			$args
		)
	);
	update_post_thumbnail_cache( $query );

	return $query;
}

/**
 * "More from <category>" under a single story: up to three other stories from the same category
 * (never the current one). Only when the category has no other story are the newest stories
 * shown instead, under "Keep reading".
 *
 * @return void
 */
function xdj_child_related_stories() {
	if ( ! is_singular( 'post' ) ) {
		return;
	}

	$post_id = get_the_ID();
	$cat     = xdj_child_primary_category( $post_id );
	$posts   = $cat ? xdj_child_related_query(
		array(
			'cat'          => $cat->term_id,
			'post__not_in' => array( $post_id ),
		)
	)->posts : array();

	if ( $posts ) {
		/* translators: %s: category name. */
		$title = sprintf( __( 'More from %s', 'xdj' ), $cat->name );
	} else {
		$posts = xdj_child_related_query( array( 'post__not_in' => array( $post_id ) ) )->posts;
		$title = __( 'Keep reading', 'xdj' );
	}

	get_template_part(
		'template-parts/related-posts',
		null,
		array(
			'id'    => 'xdj-related-h',
			'title' => $title,
			'posts' => $posts,
			'alt'   => false,
		)
	);
}
add_action( 'xdj_after_post', 'xdj_child_related_stories' );

/**
 * "Stories about <destination>" on a destination page: up to three stories linked to it through
 * `xdj_destination_id`. Only when none is linked are the newest stories from the category that
 * matches its region shown instead, under "Stories from <region>".
 *
 * @return void
 */
function xdj_child_destination_stories() {
	if ( ! is_singular( 'destination' ) ) {
		return;
	}

	$dest_id = get_queried_object_id();
	$posts   = xdj_child_related_query(
		array(
			'meta_key'   => 'xdj_destination_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One indexed meta lookup per destination page, 3 posts, no_found_rows; the story-destination link is post meta by design (T02).
			'meta_value' => $dest_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Same query as the line above.
		)
	)->posts;

	/* translators: %s: destination name. */
	$title = sprintf( __( 'Stories about %s', 'xdj' ), get_the_title( $dest_id ) );

	if ( ! $posts ) {
		$region   = xdj_child_destination_region( $dest_id );
		$category = $region ? get_category_by_slug( $region->slug ) : false;
		if ( $category ) {
			$posts = xdj_child_related_query( array( 'cat' => $category->term_id ) )->posts;
			/* translators: %s: region name. */
			$title = sprintf( __( 'Stories from %s', 'xdj' ), $region->name );
		}
	}

	get_template_part(
		'template-parts/related-posts',
		null,
		array(
			'id'    => 'xdj-dest-stories-h',
			'title' => $title,
			'posts' => $posts,
			'alt'   => true,
		)
	);
}
add_action( 'xdj_after_destination', 'xdj_child_destination_stories' );

/**
 * "Related destination" box at the end of a story (wireframe single-post: after the author box).
 *
 * @param int $post_id Story ID.
 * @return void
 */
function xdj_child_related_destination( $post_id ) {
	$dest_id = (int) get_post_meta( $post_id, 'xdj_destination_id', true );
	if ( ! $dest_id || 'destination' !== get_post_type( $dest_id ) || 'publish' !== get_post_status( $dest_id ) ) {
		return;
	}

	$facts = xdj_child_destination_facts( $dest_id );
	$name  = get_the_title( $dest_id );
	?>
	<aside class="xdj-rel-dest" aria-labelledby="xdj-rel-dest-h">
		<div>
			<a class="xdj-eyebrow" href="<?php echo esc_url( (string) get_post_type_archive_link( 'destination' ) ); ?>"><?php esc_html_e( 'Related destination', 'xdj' ); ?></a>
			<h2 id="xdj-rel-dest-h"><?php echo esc_html( $name ); ?></h2>
		</div>
		<?php if ( $facts['best_time'] || $facts['cost'] ) : ?>
			<div class="xdj-meta">
				<?php if ( $facts['best_time'] ) : ?>
					<span><?php xdj_child_icon( 'calendar' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Best time:', 'xdj' ); ?> </span><?php echo esc_html( $facts['best_time'] ); ?></span>
				<?php endif; ?>
				<?php if ( $facts['cost'] ) : ?>
					<span><?php xdj_child_icon( 'wallet' ); ?><?php echo esc_html( xdj_child_cost_label( $facts['cost'] ) ); ?></span>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<a class="xdj-link-arrow" href="<?php echo esc_url( (string) get_permalink( $dest_id ) ); ?>">
			<?php
			/* translators: %s: destination name. */
			echo esc_html( sprintf( __( 'Open the %s guide', 'xdj' ), $name ) );
			xdj_child_icon( 'arrow-right' );
			?>
		</a>
	</aside>
	<?php
}
