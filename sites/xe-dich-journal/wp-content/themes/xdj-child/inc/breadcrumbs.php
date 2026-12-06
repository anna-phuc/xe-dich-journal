<?php
/**
 * Visible breadcrumb (T09).
 *
 * The trail is built once in the xdj-core plugin (xdj_core_breadcrumb_trail(), also the source of
 * the BreadcrumbList JSON-LD), so what people see and what search engines read always match.
 * The theme only renders it on the `xdj_breadcrumbs` hook. Without the plugin nothing is printed.
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Print the breadcrumb: `nav.xdj-breadcrumb` with an ordered list, the last item is the current
 * page (`aria-current="page"`, not a link).
 *
 * @return void
 */
function xdj_child_breadcrumbs() {
	if ( ! function_exists( 'xdj_core_breadcrumb_trail' ) ) {
		return;
	}

	$trail = xdj_core_breadcrumb_trail();
	if ( count( $trail ) < 2 ) {
		return;
	}

	$last = count( $trail ) - 1;
	?>
	<nav class="xdj-breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'xdj' ); ?>">
		<ol>
			<?php foreach ( array_values( $trail ) as $xdj_i => $xdj_crumb ) : ?>
				<?php
				$xdj_label = isset( $xdj_crumb['label'] ) ? (string) $xdj_crumb['label'] : '';
				$xdj_url   = isset( $xdj_crumb['url'] ) ? (string) $xdj_crumb['url'] : '';
				?>
				<?php if ( $xdj_i === $last ) : ?>
					<li><span aria-current="page"><?php echo esc_html( $xdj_label ); ?></span></li>
				<?php elseif ( '' !== $xdj_url ) : ?>
					<li><a href="<?php echo esc_url( $xdj_url ); ?>"><?php echo esc_html( $xdj_label ); ?></a></li>
				<?php else : ?>
					<li><?php echo esc_html( $xdj_label ); ?></li>
				<?php endif; ?>
			<?php endforeach; ?>
		</ol>
	</nav>
	<?php
}
add_action( 'xdj_breadcrumbs', 'xdj_child_breadcrumbs' );
