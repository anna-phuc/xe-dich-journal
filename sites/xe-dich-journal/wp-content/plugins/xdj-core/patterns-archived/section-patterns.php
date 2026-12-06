<?php
/**
 * ARCHIVED (A5, 2026-12-05): not loaded by xdj-core.php any more. The custom blocks in blocks/ (home-hero,
 * latest-stories, destinations-section, subscribe-band, plan-trip) replace these patterns; the helpers that are
 * still needed (render of shared sections, cache flush) moved to includes/blocks.php. Kept for reference only.
 *
 * Section patterns (QC-BACKEND BE-XDJ-01…04): the home sections, the Subscribe band and "Plan this trip" are block
 * content, so every heading, sentence, button label and the band photo can be edited in the block editor.
 *
 * Patterns:
 *   xdj/home-latest       "Latest stories" heading + "All stories" link + [xdj_latest_stories]
 *   xdj/home-destinations  "Destinations" heading + "Explore all destinations" button + [xdj_destination_regions]
 *   xdj/subscribe-band     band photo (Image block) + heading + text + [xdj_newsletter_form]
 *   xdj/plan-trip          eyebrow, heading, text, 3 steps, small print + [xdj_quote_form]
 *
 * Only core blocks with the theme's existing class names (group, heading, paragraph, list, image, shortcode), so
 * the theme CSS styles them exactly like the old template markup. seed/seed.php writes the Home page with the
 * first two patterns and a reference to the synced pattern "Subscribe band", and creates the synced pattern
 * "Plan this trip" that single-destination.php prints (Settings → Xê Dịch Journal picks which one).
 * Pattern content is loaded lazily (filePath, patterns/*.php), so the front end does no extra work.
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'xdj_core_register_section_patterns', 11 );
add_filter( 'render_block_core/group', 'xdj_core_section_labelledby', 10, 2 );
add_action( 'save_post_wp_block', 'xdj_core_flush_cache_on_pattern_save' );

/**
 * Register the section patterns (category `xdj` is registered in includes/patterns.php).
 *
 * @return void
 */
function xdj_core_register_section_patterns() {
	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}
	$dir      = XDJ_CORE_DIR . 'patterns/';
	$patterns = array(
		'home-latest'       => array( __( 'Home: latest stories', 'xdj' ), __( 'Section heading, a link to all stories and the newest stories as cards.', 'xdj' ) ),
		'home-destinations' => array( __( 'Home: destinations by region', 'xdj' ), __( 'Section heading, a button to all destinations and the destinations grouped by region.', 'xdj' ) ),
		'subscribe-band'    => array( __( 'Subscribe band', 'xdj' ), __( 'Dark band with a background photo, heading, text and the newsletter form.', 'xdj' ) ),
		'plan-trip'         => array( __( 'Plan this trip (quote request)', 'xdj' ), __( 'Quote request section with three steps and the trip quote form. On a story, set destination="hanoi" in the shortcode.', 'xdj' ) ),
	);
	foreach ( $patterns as $slug => $info ) {
		register_block_pattern(
			'xdj/' . $slug,
			array(
				'title'       => $info[0],
				'description' => $info[1],
				'categories'  => array( 'xdj' ),
				'keywords'    => array( 'xdj', 'section' ),
				'filePath'    => $dir . $slug . '.php',
			)
		);
	}
}

/**
 * Group block markup with a class (and an optional tag/anchor) around inner blocks.
 *
 * @param string $inner   Inner block markup.
 * @param string $classes CSS classes.
 * @param string $tag     div or section.
 * @param string $anchor  HTML id.
 * @return string
 */
function xdj_core_block_group( $inner, $classes = '', $tag = 'div', $anchor = '' ) {
	$attrs = array();
	if ( 'div' !== $tag ) {
		$attrs['tagName'] = $tag;
	}
	if ( '' !== $classes ) {
		$attrs['className'] = $classes;
	}
	$attrs['layout'] = array( 'type' => 'default' );
	$open            = '<' . $tag . ( '' !== $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '' ) . ' class="' . esc_attr( trim( 'wp-block-group ' . $classes ) ) . '">';

	return '<!-- wp:group ' . wp_json_encode( $attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . " -->\n" . $open . $inner . '</' . $tag . ">\n<!-- /wp:group -->";
}

/**
 * Heading block (h2 with an id).
 *
 * @param string $text   Text.
 * @param string $anchor HTML id.
 * @return string
 */
function xdj_core_block_heading( $text, $anchor ) {
	return "<!-- wp:heading -->\n" . '<h2 class="wp-block-heading" id="' . esc_attr( $anchor ) . '">' . esc_html( $text ) . "</h2>\n<!-- /wp:heading -->\n\n";
}

/**
 * Paragraph block.
 *
 * @param string $html    Inline HTML (already escaped).
 * @param string $classes CSS classes.
 * @return string
 */
function xdj_core_block_paragraph( $html, $classes = '' ) {
	$attrs = '' !== $classes ? ' ' . wp_json_encode( array( 'className' => $classes ) ) : '';
	return '<!-- wp:paragraph' . $attrs . " -->\n" . '<p' . ( '' !== $classes ? ' class="' . esc_attr( $classes ) . '"' : '' ) . '>' . $html . "</p>\n<!-- /wp:paragraph -->\n\n";
}

/**
 * Shortcode block.
 *
 * @param string $shortcode Shortcode.
 * @return string
 */
function xdj_core_block_shortcode( $shortcode ) {
	return "<!-- wp:shortcode -->\n" . $shortcode . "\n<!-- /wp:shortcode -->";
}

/**
 * "Latest stories" section.
 *
 * @return string Block markup.
 */
function xdj_core_pattern_home_latest() {
	$stories = (int) get_option( 'page_for_posts' );
	$url     = $stories ? (string) get_permalink( $stories ) : home_url( '/' );
	$head    = xdj_core_block_heading( __( 'Latest stories', 'xdj' ), 'xdj-latest-h' )
		. xdj_core_block_paragraph( '<a class="xdj-link-arrow" href="' . esc_url( $url ) . '">' . esc_html__( 'All stories', 'xdj' ) . '</a>', 'xdj-section-head__link' );

	return xdj_core_block_group(
		xdj_core_block_group(
			xdj_core_block_group( $head, 'xdj-section-head xdj-reveal' ) . "\n\n" . xdj_core_block_shortcode( '[xdj_latest_stories count="6"]' ),
			'xdj-wrap'
		),
		'xdj-section xdj-section--alt',
		'section'
	);
}

/**
 * "Destinations" section.
 *
 * @return string Block markup.
 */
function xdj_core_pattern_home_destinations() {
	$url  = (string) get_post_type_archive_link( 'destination' );
	$head = xdj_core_block_heading( __( 'Destinations', 'xdj' ), 'xdj-dest-h' )
		. xdj_core_block_paragraph( '<a class="xdj-btn xdj-btn--sec" href="' . esc_url( $url ) . '">' . esc_html__( 'Explore all destinations', 'xdj' ) . '</a>', 'xdj-section-head__link' );

	return xdj_core_block_group(
		xdj_core_block_group(
			xdj_core_block_group( $head, 'xdj-section-head xdj-reveal' ) . "\n\n" . xdj_core_block_shortcode( '[xdj_destination_regions]' ),
			'xdj-wrap'
		),
		'xdj-section',
		'section'
	);
}

/**
 * Subscribe band: Image block (the background photo, decorative), heading, text, newsletter form.
 *
 * @param int $image_id Attachment ID of the background photo (0 = no photo, the band stays dark).
 * @return string Block markup.
 */
function xdj_core_pattern_subscribe_band( $image_id = 0 ) {
	$image = '';
	$url   = $image_id ? (string) wp_get_attachment_url( $image_id ) : '';
	if ( '' !== $url ) {
		$image = '<!-- wp:image ' . wp_json_encode(
			array(
				'id'              => (int) $image_id,
				'sizeSlug'        => 'full',
				'linkDestination' => 'none',
				'className'       => 'xdj-parallax-bg',
			)
		) . " -->\n" . '<figure class="wp-block-image size-full xdj-parallax-bg"><img src="' . esc_url( $url ) . '" alt="" class="wp-image-' . (int) $image_id . '"/></figure>' . "\n<!-- /wp:image -->\n\n";
	}
	$text = xdj_core_block_group(
		xdj_core_block_heading( __( 'One good story a week', 'xdj' ), 'xdj-sub-h' )
		. xdj_core_block_paragraph( esc_html__( 'Slow-travel notes from Vietnam and its neighbours, every Sunday. No spam, ever.', 'xdj' ) )
	);

	return xdj_core_block_group(
		$image . xdj_core_block_group( $text . "\n\n" . xdj_core_block_shortcode( '[xdj_newsletter_form]' ), 'xdj-wrap xdj-reveal' ),
		'xdj-subscribe',
		'section',
		'xdj-subscribe'
	);
}

/**
 * "Plan this trip" section (quote request). [xdj_destination_name] and [xdj_quote_reply] keep the text in step
 * with the destination and with Settings → Xê Dịch Journal.
 *
 * @return string Block markup.
 */
function xdj_core_pattern_plan_trip() {
	$steps = array(
		__( 'Send the form – it takes about two minutes.', 'xdj' ),
		__( 'Get a reference number straight away.', 'xdj' ),
		__( 'Receive a tailored plan and price [xdj_quote_reply].', 'xdj' ),
	);
	$items = array();
	foreach ( $steps as $step ) {
		$items[] = "<!-- wp:list-item -->\n<li>" . esc_html( $step ) . "</li>\n<!-- /wp:list-item -->";
	}
	$list  = '<!-- wp:list ' . wp_json_encode(
		array(
			'ordered'   => true,
			'className' => 'xdj-quote__steps',
		)
	) . " -->\n" . '<ol class="wp-block-list xdj-quote__steps">' . implode( "\n\n", $items ) . "</ol>\n<!-- /wp:list -->\n\n";
	$intro = xdj_core_block_paragraph( esc_html__( 'Free, no obligation', 'xdj' ), 'xdj-eyebrow' )
		. xdj_core_block_heading( __( 'Plan this trip – request a free quote', 'xdj' ), 'xdj-quote-h' )
		. xdj_core_block_paragraph( esc_html__( 'Tell us when you would like to visit [xdj_destination_name] and who is coming. A local expert will put together a route and a price for you.', 'xdj' ) )
		. $list
		. xdj_core_block_paragraph( esc_html__( 'A quote is not a booking and nothing is paid on this site.', 'xdj' ), 'xdj-hint' );

	return xdj_core_block_group(
		xdj_core_block_group(
			xdj_core_block_group( $intro, 'xdj-quote__intro xdj-reveal' ) . "\n\n" . xdj_core_block_shortcode( '[xdj_quote_form]' ),
			'xdj-wrap xdj-quote__grid'
		),
		'xdj-section xdj-quote',
		'section',
		'quote'
	);
}

/**
 * Attachment imported by the seed (meta xdj_seed_key), e.g. 'img-subscribe-ha-long'.
 *
 * @param string $key Seed key.
 * @return int
 */
function xdj_core_seed_attachment( $key ) {
	$ids = get_posts(
		array(
			'post_type'        => 'attachment',
			'post_status'      => 'inherit',
			'posts_per_page'   => 1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
			'meta_key'         => 'xdj_seed_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- only when the editor loads the pattern (filePath) or the seed runs.
			'meta_value'       => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- same.
		)
	);
	return $ids ? (int) $ids[0] : 0;
}

/**
 * Render block markup outside the_content (template sections): blocks, curly quotes, shortcodes, image attributes.
 *
 * @param string $markup Block markup.
 * @return string HTML.
 */
function xdj_core_render_blocks( $markup ) {
	$html = do_blocks( $markup );
	$html = wptexturize( $html );
	$html = shortcode_unautop( $html );
	$html = do_shortcode( $html );
	return wp_filter_content_tags( $html, 'xdj_section' );
}

/**
 * The "Plan this trip" section of a destination: the synced pattern chosen in Settings → Xê Dịch Journal, or the
 * built-in pattern when none is chosen (or it was trashed).
 *
 * @return string HTML.
 */
function xdj_core_plan_trip_section() {
	$block  = (int) xdj_core_setting( 'quote_block' );
	$markup = ( $block && 'wp_block' === get_post_type( $block ) && 'publish' === get_post_status( $block ) )
		? '<!-- wp:block {"ref":' . $block . '} /-->'
		: xdj_core_pattern_plan_trip();
	return xdj_core_render_blocks( $markup );
}

/**
 * A <section> group of these patterns gets aria-labelledby = the id of its first h2, so it stays a named region
 * (the old template markup had it). Only for groups with an xdj- class.
 *
 * @param string $html  Block HTML.
 * @param array  $block Block.
 * @return string
 */
function xdj_core_section_labelledby( $html, $block ) {
	$classes = isset( $block['attrs']['className'] ) && is_string( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';
	if ( ! str_contains( $classes, 'xdj-' ) || ! str_starts_with( ltrim( $html ), '<section' ) || ! preg_match( '/<h2\b[^>]*\bid="([^"]+)"/', $html, $m ) ) {
		return $html;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	if ( $tags->next_tag( 'section' ) && null === $tags->get_attribute( 'aria-labelledby' ) ) {
		$tags->set_attribute( 'aria-labelledby', $m[1] );
	}
	return $tags->get_updated_html();
}

/**
 * A synced pattern can be on many pages (Home, every destination): empty the page cache when one is saved.
 *
 * @return void
 */
function xdj_core_flush_cache_on_pattern_save() {
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
}
