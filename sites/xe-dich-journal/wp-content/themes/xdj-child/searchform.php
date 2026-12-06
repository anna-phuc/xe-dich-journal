<?php
/**
 * Search form (label above the field, 48px controls). Used by get_search_form().
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

$xdj_field_id = wp_unique_id( 'xdj-s-' );
$xdj_label    = ! empty( $args['aria_label'] ) ? $args['aria_label'] : __( 'Search the journal', 'xdj' );
?>
<form role="search" method="get" class="xdj-searchform" action="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( $xdj_label ); ?>">
	<div class="xdj-field">
		<label for="<?php echo esc_attr( $xdj_field_id ); ?>"><?php esc_html_e( 'Search the journal', 'xdj' ); ?></label>
		<input id="<?php echo esc_attr( $xdj_field_id ); ?>" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Try Hanoi or street food', 'xdj' ); ?>">
	</div>
	<button class="xdj-btn" type="submit"><?php xdj_child_icon( 'search' ); ?><?php esc_html_e( 'Search', 'xdj' ); ?></button>
</form>
