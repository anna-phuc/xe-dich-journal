<?php
/**
 * ARCHIVED (A5, 2026-12-05): not loaded by xdj-core.php any more; the block xdj/trip-info-box (blocks/trip-info-box)
 * replaces this pattern. Kept for reference only.
 *
 * Block patterns (T09): `xdj/trip-info-box`, a "Trip at a glance" box for stories.
 *
 * Registered in the plugin (not the theme) so the pattern stays available after a theme switch.
 * Only core blocks are used (group as <aside>, heading, list, paragraph); the look comes from the
 * `.xdj-trip-box` rules of the theme, other themes show it as a plain list.
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Markup of the trip info box with the given facts (block grammar, same as the editor saves it).
 *
 * @param array  $facts Label => value pairs (plain text).
 * @param string $note  Optional small print under the list (plain text).
 * @return string Block markup.
 */
function xdj_core_trip_info_box_markup( $facts, $note = '' ) {
	$items = array();
	foreach ( $facts as $label => $value ) {
		$items[] = "<!-- wp:list-item -->\n<li><strong>" . esc_html( $label ) . ':</strong> ' . esc_html( $value ) . "</li>\n<!-- /wp:list-item -->";
	}

	$markup  = '<!-- wp:group {"tagName":"aside","className":"xdj-trip-box","layout":{"type":"default"}} -->' . "\n";
	$markup .= '<aside class="wp-block-group xdj-trip-box">';
	$markup .= '<!-- wp:heading {"className":"xdj-trip-box__title"} -->' . "\n";
	$markup .= '<h2 class="wp-block-heading xdj-trip-box__title">' . esc_html__( 'Trip at a glance', 'xdj' ) . "</h2>\n";
	$markup .= "<!-- /wp:heading -->\n\n";
	$markup .= '<!-- wp:list {"className":"xdj-trip-box__list"} -->' . "\n";
	$markup .= '<ul class="wp-block-list xdj-trip-box__list">' . implode( "\n\n", $items ) . "</ul>\n";
	$markup .= "<!-- /wp:list -->\n";
	if ( '' !== $note ) {
		$markup .= "\n" . '<!-- wp:paragraph {"className":"xdj-trip-box__note"} -->' . "\n";
		$markup .= '<p class="xdj-trip-box__note">' . esc_html( $note ) . "</p>\n";
		$markup .= "<!-- /wp:paragraph -->\n";
	}
	$markup .= "</aside>\n<!-- /wp:group -->";

	return $markup;
}

/**
 * Register the pattern category and the trip info box pattern.
 *
 * @return void
 */
function xdj_core_register_patterns() {
	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}

	register_block_pattern_category(
		'xdj',
		array( 'label' => __( 'Xê Dịch Journal', 'xdj' ) )
	);

	register_block_pattern(
		'xdj/trip-info-box',
		array(
			'title'       => __( 'Trip info box', 'xdj' ),
			'description' => __( 'A "Trip at a glance" box with the best time to go, trip length, daily budget and how to get there. Replace the example values with the facts of your story.', 'xdj' ),
			'categories'  => array( 'xdj', 'text' ),
			'keywords'    => array( 'trip', 'travel', 'facts', 'budget' ),
			'blockTypes'  => array( 'core/group' ),
			'content'     => xdj_core_trip_info_box_markup(
				array(
					__( 'Best time', 'xdj' )     => __( 'October to April', 'xdj' ),
					__( 'How long', 'xdj' )      => __( '3 days', 'xdj' ),
					__( 'Daily budget', 'xdj' )  => __( 'From $45 per person', 'xdj' ),
					__( 'Getting there', 'xdj' ) => __( 'Fly into the nearest airport, then take a taxi or Grab into town.', 'xdj' ),
				),
				__( 'Prices checked at the time of writing and given in US dollars.', 'xdj' )
			),
		)
	);
}
add_action( 'init', 'xdj_core_register_patterns' );
