<?php
/**
 * Hand-written meta boxes: Trip info (destination) and Related destination (post).
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the meta boxes.
 *
 * @return void
 */
function xdj_core_add_meta_boxes() {
	add_meta_box(
		'xdj_trip_info',
		__( 'Trip info', 'xdj' ),
		'xdj_core_render_trip_info_meta_box',
		'destination',
		'normal',
		'high'
	);

	add_meta_box(
		'xdj_related_destination',
		__( 'Related destination', 'xdj' ),
		'xdj_core_render_destination_meta_box',
		'post',
		'side',
		'default'
	);
}
add_action( 'add_meta_boxes', 'xdj_core_add_meta_boxes' );

/**
 * Render the Trip info meta box.
 *
 * @param WP_Post $post Current destination.
 * @return void
 */
function xdj_core_render_trip_info_meta_box( $post ) {
	$best_time      = (string) get_post_meta( $post->ID, 'xdj_best_time', true );
	$cost           = get_post_meta( $post->ID, 'xdj_cost_per_day', true );
	$getting_around = (string) get_post_meta( $post->ID, 'xdj_getting_around', true );

	wp_nonce_field( 'xdj_save_trip_info', 'xdj_trip_info_nonce' );
	?>
	<p>
		<label for="xdj_best_time"><strong><?php esc_html_e( 'Best time to visit', 'xdj' ); ?></strong></label><br>
		<input type="text" id="xdj_best_time" name="xdj_best_time" class="widefat" value="<?php echo esc_attr( $best_time ); ?>" placeholder="<?php esc_attr_e( 'October to April', 'xdj' ); ?>">
	</p>
	<p>
		<label for="xdj_cost_per_day"><strong><?php esc_html_e( 'Cost per day (USD)', 'xdj' ); ?></strong></label><br>
		<input type="number" id="xdj_cost_per_day" name="xdj_cost_per_day" min="0" step="1" class="small-text" value="<?php echo esc_attr( '' === $cost ? '' : (string) absint( $cost ) ); ?>">
	</p>
	<p>
		<label for="xdj_getting_around"><strong><?php esc_html_e( 'Getting around', 'xdj' ); ?></strong></label><br>
		<textarea id="xdj_getting_around" name="xdj_getting_around" class="widefat" rows="3"><?php echo esc_textarea( $getting_around ); ?></textarea>
	</p>
	<?php
}

/**
 * Render the Related destination dropdown on posts.
 *
 * @param WP_Post $post Current post.
 * @return void
 */
function xdj_core_render_destination_meta_box( $post ) {
	$current  = absint( get_post_meta( $post->ID, 'xdj_destination_id', true ) );
	$statuses = array( 'publish' );
	if ( current_user_can( 'read_private_posts' ) ) {
		$statuses[] = 'private';
	}
	// Only published destinations are offered: unpublished ones would give dead links on the front end.
	$destinations = get_posts(
		array(
			'post_type'              => 'destination',
			'post_status'            => $statuses,
			'posts_per_page'         => 100,
			'orderby'                => 'title',
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	// Keep the saved choice selectable even if that destination is no longer published, so saving does not drop it.
	if ( $current && ! in_array( $current, wp_list_pluck( $destinations, 'ID' ), true ) ) {
		$current_destination = get_post( $current );
		if ( $current_destination instanceof WP_Post && 'destination' === $current_destination->post_type ) {
			$destinations[] = $current_destination;
		}
	}

	wp_nonce_field( 'xdj_save_destination_link', 'xdj_destination_nonce' );
	?>
	<p>
		<label for="xdj_destination_id"><?php esc_html_e( 'This story is about', 'xdj' ); ?></label>
		<select id="xdj_destination_id" name="xdj_destination_id" class="widefat">
			<option value="0"><?php esc_html_e( '— No destination —', 'xdj' ); ?></option>
			<?php foreach ( $destinations as $destination ) : ?>
				<option value="<?php echo esc_attr( (string) $destination->ID ); ?>" <?php selected( $current, $destination->ID ); ?>>
					<?php echo esc_html( get_the_title( $destination ) ); ?>
				</option>
			<?php endforeach; ?>
		</select>
	</p>
	<?php
}

/**
 * Shared guard for meta box saves: nonce, autosave/revision, capability.
 *
 * @param int    $post_id     Post ID.
 * @param string $nonce_field Nonce field name in $_POST.
 * @param string $action      Nonce action.
 * @return bool True when it is safe to save.
 */
function xdj_core_can_save_meta_box( $post_id, $nonce_field, $action ) {
	if ( ! isset( $_POST[ $nonce_field ] ) ) {
		return false;
	}
	$nonce = sanitize_text_field( wp_unslash( $_POST[ $nonce_field ] ) );
	if ( ! wp_verify_nonce( $nonce, $action ) ) {
		return false;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return false;
	}
	return current_user_can( 'edit_post', $post_id );
}

/**
 * Save Trip info meta for destinations.
 *
 * @param int $post_id Post ID.
 * @return void
 */
function xdj_core_save_trip_info_meta( $post_id ) {
	if ( ! xdj_core_can_save_meta_box( $post_id, 'xdj_trip_info_nonce', 'xdj_save_trip_info' ) ) {
		return;
	}

	// Nonce verified in xdj_core_can_save_meta_box().
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$fields = array(
		'xdj_best_time'      => isset( $_POST['xdj_best_time'] ) ? sanitize_text_field( wp_unslash( $_POST['xdj_best_time'] ) ) : '',
		'xdj_cost_per_day'   => isset( $_POST['xdj_cost_per_day'] ) ? sanitize_text_field( wp_unslash( $_POST['xdj_cost_per_day'] ) ) : '',
		'xdj_getting_around' => isset( $_POST['xdj_getting_around'] ) ? sanitize_textarea_field( wp_unslash( $_POST['xdj_getting_around'] ) ) : '',
	);
	// phpcs:enable WordPress.Security.NonceVerification.Missing

	foreach ( $fields as $key => $value ) {
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
			continue;
		}
		if ( 'xdj_cost_per_day' === $key ) {
			$value = absint( $value );
		}
		update_post_meta( $post_id, $key, $value );
	}
}
add_action( 'save_post_destination', 'xdj_core_save_trip_info_meta' );

/**
 * Save the Related destination link for posts.
 *
 * @param int $post_id Post ID.
 * @return void
 */
function xdj_core_save_destination_link_meta( $post_id ) {
	if ( ! xdj_core_can_save_meta_box( $post_id, 'xdj_destination_nonce', 'xdj_save_destination_link' ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in xdj_core_can_save_meta_box().
	$destination_id = isset( $_POST['xdj_destination_id'] ) ? xdj_core_sanitize_destination_id( absint( wp_unslash( $_POST['xdj_destination_id'] ) ) ) : 0;

	if ( $destination_id ) {
		update_post_meta( $post_id, 'xdj_destination_id', $destination_id );
	} else {
		delete_post_meta( $post_id, 'xdj_destination_id' );
	}
}
add_action( 'save_post_post', 'xdj_core_save_destination_link_meta' );
