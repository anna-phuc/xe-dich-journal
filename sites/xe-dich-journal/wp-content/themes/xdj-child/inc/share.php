<?php
/**
 * Share buttons for a single story (T09): written by hand, no third-party script or tracking.
 *
 * - Facebook: a plain link to the Facebook share URL (works without JavaScript), opens a new tab
 *   and says so to screen readers.
 * - Copy link: a button that copies the story URL (navigator.clipboard, with a fallback) and
 *   announces the result in an aria-live region. Shown by assets/js/share.js only.
 * - Share: the device share sheet (navigator.share), shown by the script only where supported.
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Print the share block on the `xdj_after_post_content` hook (single posts only).
 *
 * @return void
 */
function xdj_child_share_buttons() {
	if ( ! is_singular( 'post' ) ) {
		return;
	}

	$url   = (string) get_permalink();
	$title = wp_strip_all_tags( get_the_title() );

	/*
	 * The permalink goes into `u=` as it is (":" and "/" are allowed in a query string, RFC 3986) so
	 * the static export can rewrite the host like every other link; share.js replaces the href with
	 * a fully encoded URL built from the address the page is actually served from.
	 */
	$fb = 'https://www.facebook.com/sharer/sharer.php?u=' . $url;
	?>
	<div class="xdj-share" role="group" aria-labelledby="xdj-share-label" data-xdj-share data-url="<?php echo esc_url( $url ); ?>" data-title="<?php echo esc_attr( $title ); ?>" data-copied="<?php esc_attr_e( 'Link copied to the clipboard.', 'xdj' ); ?>" data-copy-failed="<?php esc_attr_e( 'Copying is blocked here. Select the link below and copy it.', 'xdj' ); ?>">
		<strong id="xdj-share-label" class="xdj-share__label"><?php esc_html_e( 'Share this story', 'xdj' ); ?></strong>
		<a class="xdj-btn xdj-btn--sec xdj-btn--sm" href="<?php echo esc_url( $fb ); ?>" target="_blank" rel="noopener" data-xdj-facebook><?php xdj_child_icon( 'facebook' ); ?><?php esc_html_e( 'Facebook', 'xdj' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'xdj' ); ?></span></a>
		<button type="button" class="xdj-btn xdj-btn--sec xdj-btn--sm" data-xdj-copy hidden><?php xdj_child_icon( 'link' ); ?><?php esc_html_e( 'Copy link', 'xdj' ); ?></button>
		<button type="button" class="xdj-btn xdj-btn--sec xdj-btn--sm" data-xdj-native hidden><?php xdj_child_icon( 'share' ); ?><?php esc_html_e( 'Share', 'xdj' ); ?></button>
		<p class="xdj-share__status" role="status" aria-live="polite"></p>
		<input class="xdj-share__url" type="text" readonly value="<?php echo esc_url( $url ); ?>" aria-label="<?php esc_attr_e( 'Story link', 'xdj' ); ?>" hidden>
	</div>
	<?php
}
add_action( 'xdj_after_post_content', 'xdj_child_share_buttons' );

/**
 * Load the small share script (deferred) on single posts only.
 *
 * @return void
 */
function xdj_child_share_assets() {
	if ( ! is_singular( 'post' ) ) {
		return;
	}

	$path = get_stylesheet_directory() . '/assets/js/share.js';
	wp_enqueue_script(
		'xdj-child-share',
		get_stylesheet_directory_uri() . '/assets/js/share.js',
		array(),
		XDJ_CHILD_VERSION . '.' . ( file_exists( $path ) ? (string) filemtime( $path ) : '0' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'xdj_child_share_assets', 20 );
