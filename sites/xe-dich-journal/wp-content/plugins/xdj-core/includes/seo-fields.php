<?php
/**
 * SEO fields per post (QC-BACKEND BE-XDJ-06, A2): `xdj_seo_title` (≤ 70 characters) and `xdj_meta_description`
 * (≤ 160 characters) on posts, pages and destinations, edited in the "SEO" box of the edit screen (also shown under
 * the block editor) and available in the REST API.
 *
 * The SEO output (includes/seo.php) uses them when they are filled: the description replaces the excerpt-based one, the title
 * replaces the document title (<title>) and the Open Graph title. Empty fields keep the automatic values.
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

const XDJ_CORE_SEO_TITLE_MAX       = 70;
const XDJ_CORE_SEO_DESCRIPTION_MAX = 160;

add_action( 'init', 'xdj_core_register_seo_meta' );
add_action( 'add_meta_boxes', 'xdj_core_add_seo_meta_box' );
add_action( 'save_post', 'xdj_core_save_seo_meta_box', 10, 2 );
add_filter( 'pre_get_document_title', 'xdj_core_seo_document_title' );

/**
 * Post types with SEO fields (every public type that prints a meta description).
 *
 * @return string[]
 */
function xdj_core_seo_post_types() {
	return array( 'post', 'page', 'destination' );
}

/**
 * Sanitize the SEO title: one line, at most 70 characters.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function xdj_core_sanitize_seo_title( $value ) {
	return is_string( $value ) ? mb_substr( trim( sanitize_text_field( $value ) ), 0, XDJ_CORE_SEO_TITLE_MAX ) : '';
}

/**
 * Sanitize the meta description: plain text on one line, at most 160 characters.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function xdj_core_sanitize_meta_description( $value ) {
	return is_string( $value ) ? mb_substr( trim( sanitize_text_field( $value ) ), 0, XDJ_CORE_SEO_DESCRIPTION_MAX ) : '';
}

/**
 * Register both meta keys on every SEO post type.
 *
 * @return void
 */
function xdj_core_register_seo_meta() {
	foreach ( xdj_core_seo_post_types() as $post_type ) {
		register_post_meta(
			$post_type,
			'xdj_seo_title',
			array(
				'type'              => 'string',
				'description'       => __( 'Title for search engines and the browser tab (empty = the post title).', 'xdj' ),
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'xdj_core_sanitize_seo_title',
				'auth_callback'     => 'xdj_core_meta_auth',
			)
		);
		register_post_meta(
			$post_type,
			'xdj_meta_description',
			array(
				'type'              => 'string',
				'description'       => __( 'Meta description for search engines (empty = the excerpt).', 'xdj' ),
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'xdj_core_sanitize_meta_description',
				'auth_callback'     => 'xdj_core_meta_auth',
			)
		);
	}
}

/**
 * The "SEO" box under the editor.
 *
 * @return void
 */
function xdj_core_add_seo_meta_box() {
	add_meta_box( 'xdj_seo', __( 'SEO', 'xdj' ), 'xdj_core_render_seo_meta_box', xdj_core_seo_post_types(), 'normal', 'low' );
}

/**
 * Render the SEO box.
 *
 * @param WP_Post $post Post being edited.
 * @return void
 */
function xdj_core_render_seo_meta_box( $post ) {
	$title       = (string) get_post_meta( $post->ID, 'xdj_seo_title', true );
	$description = (string) get_post_meta( $post->ID, 'xdj_meta_description', true );
	wp_nonce_field( 'xdj_save_seo', 'xdj_seo_nonce' );
	?>
	<p>
		<label for="xdj_seo_title"><strong><?php esc_html_e( 'SEO title', 'xdj' ); ?></strong></label><br>
		<input type="text" id="xdj_seo_title" name="xdj_seo_title" class="widefat" maxlength="<?php echo esc_attr( (string) XDJ_CORE_SEO_TITLE_MAX ); ?>" value="<?php echo esc_attr( $title ); ?>" aria-describedby="xdj_seo_title_hint">
		<span class="description" id="xdj_seo_title_hint">
			<?php
			/* translators: %d: maximum number of characters. */
			echo esc_html( sprintf( __( 'Shown in the browser tab and search results, up to %d characters. Empty: the title of this page and the site name.', 'xdj' ), XDJ_CORE_SEO_TITLE_MAX ) );
			?>
		</span>
	</p>
	<p>
		<label for="xdj_meta_description"><strong><?php esc_html_e( 'Meta description', 'xdj' ); ?></strong></label><br>
		<textarea id="xdj_meta_description" name="xdj_meta_description" class="widefat" rows="3" maxlength="<?php echo esc_attr( (string) XDJ_CORE_SEO_DESCRIPTION_MAX ); ?>" aria-describedby="xdj_meta_description_hint"><?php echo esc_textarea( $description ); ?></textarea>
		<span class="description" id="xdj_meta_description_hint">
			<?php
			/* translators: %d: maximum number of characters. */
			echo esc_html( sprintf( __( 'Summary shown by search engines and when the page is shared, up to %d characters. Empty: the excerpt (or the start of the text).', 'xdj' ), XDJ_CORE_SEO_DESCRIPTION_MAX ) );
			?>
		</span>
	</p>
	<?php
}

/**
 * Save the SEO box (nonce, capability, no autosave/revision; xdj_core_can_save_meta_box() in meta-boxes.php).
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post.
 * @return void
 */
function xdj_core_save_seo_meta_box( $post_id, $post ) {
	if ( ! in_array( $post->post_type, xdj_core_seo_post_types(), true ) || ! xdj_core_can_save_meta_box( $post_id, 'xdj_seo_nonce', 'xdj_save_seo' ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in xdj_core_can_save_meta_box().
	$fields = array(
		'xdj_seo_title'        => isset( $_POST['xdj_seo_title'] ) ? xdj_core_sanitize_seo_title( wp_unslash( $_POST['xdj_seo_title'] ) ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by xdj_core_sanitize_seo_title().
		'xdj_meta_description' => isset( $_POST['xdj_meta_description'] ) ? xdj_core_sanitize_meta_description( wp_unslash( $_POST['xdj_meta_description'] ) ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by xdj_core_sanitize_meta_description().
	);
	// phpcs:enable WordPress.Security.NonceVerification.Missing
	foreach ( $fields as $key => $value ) {
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
	}
}

/**
 * Post whose SEO fields apply to the current view: the singular post, or the Stories page on the posts index.
 *
 * @return int 0 when none.
 */
function xdj_core_seo_post_id() {
	if ( is_singular( xdj_core_seo_post_types() ) ) {
		return (int) get_queried_object_id();
	}
	if ( is_home() && ! is_front_page() ) {
		return (int) get_option( 'page_for_posts' );
	}
	return 0;
}

/**
 * One SEO field of the current view ('' when empty or the post is password protected).
 *
 * @param string $key xdj_seo_title or xdj_meta_description.
 * @return string Plain text.
 */
function xdj_core_seo_field( $key ) {
	$id = xdj_core_seo_post_id();
	if ( ! $id || post_password_required( $id ) ) {
		return '';
	}
	return trim( (string) get_post_meta( $id, $key, true ) );
}

/**
 * <title>: the SEO title when one is set (otherwise WordPress builds it as before).
 *
 * @param string $title Title from earlier filters ('' = let WordPress build it).
 * @return string
 */
function xdj_core_seo_document_title( $title ) {
	$custom = xdj_core_seo_field( 'xdj_seo_title' );
	return '' !== $custom ? esc_html( $custom ) : $title;
}
