<?php
/**
 * Table of contents for long stories.
 *
 * A `the_content` filter gives every H2/H3 of a single story a unique `id` and, when the story has
 * at least three of them, puts a `nav.xdj-toc` (a <details> list, open by default) above the text.
 * Both come from the same pass over the final HTML, so every TOC link points at an existing heading.
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Minimum number of H2/H3 headings before a table of contents is shown.
 */
const XDJ_CHILD_TOC_MIN_HEADINGS = 3;

/**
 * Add ids to the H2/H3 headings of an HTML fragment and list them.
 *
 * Existing ids are kept. New ids are made from the heading text and made unique within the
 * fragment (and against ids used elsewhere on a single post page).
 *
 * @param string $html HTML.
 * @return array{html: string, headings: array<int, array{level: int, id: string, text: string}>}
 */
function xdj_child_toc_parse( $html ) {
	$headings = array();
	$used     = array_fill_keys( array( 'main', 'content', 'page', 'comments', 'respond', 'reply-title', 'commentform', 'xdj-toc' ), true );

	// Ids already present anywhere in the fragment (figures, anchors, headings) are taken too.
	if ( preg_match_all( '/\sid\s*=\s*(["\'])(.*?)\1/i', (string) $html, $existing ) ) {
		$used += array_fill_keys( array_filter( $existing[2], 'strlen' ), true );
	}

	$html = preg_replace_callback(
		'#<h([23])(\s[^>]*)?>(.*?)</h\1>#is',
		static function ( $m ) use ( &$headings, &$used ) {
			$level = (int) $m[1];
			$attrs = isset( $m[2] ) ? $m[2] : '';
			$text  = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $m[3] ) ) );

			if ( preg_match( '/\sid\s*=\s*(["\'])(.*?)\1/i', $attrs, $id_match ) && '' !== $id_match[2] ) {
				$id = $id_match[2];
			} else {
				$base = sanitize_title( $text );
				$base = '' !== $base ? $base : 'section';
				$id   = $base;
				for ( $n = 2; isset( $used[ $id ] ); $n++ ) {
					$id = $base . '-' . $n;
				}
				$attrs = ' id="' . esc_attr( $id ) . '"' . $attrs;
			}
			$used[ $id ] = true;

			if ( '' !== $text ) {
				$headings[] = array(
					'level' => $level,
					'id'    => $id,
					'text'  => $text,
				);
			}

			return '<h' . $level . $attrs . '>' . $m[3] . '</h' . $level . '>';
		},
		(string) $html
	);

	return array(
		'html'     => (string) $html,
		'headings' => $headings,
	);
}

/**
 * Table of contents markup: H2 entries, with following H3 entries nested under them.
 *
 * @param array $headings Headings from xdj_child_toc_parse().
 * @return string Safe HTML, or '' below the minimum number of headings.
 */
function xdj_child_toc_markup( $headings ) {
	if ( count( $headings ) < XDJ_CHILD_TOC_MIN_HEADINGS ) {
		return '';
	}

	$items = '';
	$open  = false; // Is a nested <ol> of H3 entries open?
	$first = true;
	foreach ( $headings as $heading ) {
		$link = '<a href="#' . esc_attr( $heading['id'] ) . '">' . esc_html( $heading['text'] ) . '</a>';

		if ( 3 === $heading['level'] && ! $first ) {
			$items .= ( $open ? '' : '<ol>' ) . '<li>' . $link . '</li>';
			$open   = true;
			continue;
		}

		if ( $open ) {
			$items .= '</ol>';
			$open   = false;
		}
		$items .= ( $first ? '' : '</li>' ) . '<li>' . $link;
		$first  = false;
	}
	$items .= ( $open ? '</ol>' : '' ) . '</li>';

	return '<nav class="xdj-toc" aria-label="' . esc_attr__( 'Table of contents', 'xdj' ) . '">'
		. '<details open><summary>' . esc_html__( 'In this guide', 'xdj' ) . xdj_child_get_icon( 'chevron-down' ) . '</summary>'
		. '<ol>' . $items . '</ol></details></nav>';
}

/**
 * On a single story: add heading ids and prepend the table of contents.
 *
 * Runs after wpautop/shortcodes/blocks (priority 12) so it sees the final heading markup,
 * and only for the main story in the loop (not feeds, excerpts or related cards).
 *
 * @param string $content Post content HTML.
 * @return string
 */
function xdj_child_toc_filter( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() || get_the_ID() !== get_queried_object_id() ) {
		return $content;
	}

	$parsed = xdj_child_toc_parse( $content );

	return xdj_child_toc_markup( $parsed['headings'] ) . $parsed['html'];
}
add_filter( 'the_content', 'xdj_child_toc_filter', 12 );
