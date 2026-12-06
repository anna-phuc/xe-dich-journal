<?php
/**
 * Custom blocks of Xê Dịch Journal (QC-BACKEND Minor/Nit, A5): they replace the block patterns of round 1.
 *
 * Every block lives in blocks/<name>/ (block.json apiVersion 3 + index.js without a build step) and is rendered
 * here in PHP (dynamic, save = null; the trip info box saves only its inner blocks). The render callbacks print the
 * same DOM and class names as the old templates/patterns, so the theme CSS styles them unchanged.
 *
 * Section blocks, texts edited on the canvas (RichText attributes):
 *   xdj/home-hero              hero of the home page (featured story) – labels "Featured" / "Read the story", photo
 *   xdj/latest-stories         heading + link + newest stories (cards: xdj/story-grid)
 *   xdj/destinations-section   heading + button + destinations by region (xdj/destination-regions)
 *   xdj/trip-info-box          "Trip at a glance" box; facts are child blocks xdj/trip-fact
 * Sections shared by the whole site, texts in Settings → Xê Dịch Journal (sidebar links there):
 *   xdj/subscribe-band         band photo, heading, text + newsletter form
 *   xdj/plan-trip              "Plan this trip" + quote form (also printed under every destination)
 * Forms and dynamic parts (preview in the editor with ServerSideRender):
 *   xdj/newsletter-form, xdj/quote-form, xdj/contact-form, xdj/story-grid, xdj/destination-regions
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'block_categories_all', 'xdj_core_block_category' );
add_action( 'init', 'xdj_core_register_blocks' );
add_action( 'enqueue_block_editor_assets', 'xdj_core_block_editor_data' );
add_filter( 'render_block_core/group', 'xdj_core_section_labelledby', 10, 2 );
add_action( 'save_post_wp_block', 'xdj_core_flush_page_cache' );
add_filter( 'post_type_archive_title', 'xdj_core_destinations_title', 10, 2 );

/**
 * Block category "Xê Dịch Journal" (first in the inserter).
 *
 * @param array $categories Categories.
 * @return array
 */
function xdj_core_block_category( $categories ) {
	foreach ( $categories as $category ) {
		if ( isset( $category['slug'] ) && 'xdj' === $category['slug'] ) {
			return $categories;
		}
	}
	array_unshift(
		$categories,
		array(
			'slug'  => 'xdj',
			'title' => __( 'Xê Dịch Journal', 'xdj' ),
			'icon'  => null,
		)
	);
	return $categories;
}

/**
 * Block directory => render callback.
 *
 * @return array<string,string>
 */
function xdj_core_block_list() {
	return array(
		'home-hero'            => 'xdj_core_render_home_hero',
		'latest-stories'       => 'xdj_core_render_latest_stories',
		'story-grid'           => 'xdj_core_render_story_grid',
		'destinations-section' => 'xdj_core_render_destinations_section',
		'destination-regions'  => 'xdj_core_render_destination_regions',
		'subscribe-band'       => 'xdj_core_render_subscribe_band',
		'plan-trip'            => 'xdj_core_render_plan_trip',
		'trip-info-box'        => 'xdj_core_render_trip_info_box',
		'trip-fact'            => 'xdj_core_render_trip_fact',
		'newsletter-form'      => 'xdj_core_render_newsletter_form',
		'quote-form'           => 'xdj_core_render_quote_form',
		'contact-form'         => 'xdj_core_render_contact_form',
	);
}

/**
 * Register the shared editor script/style and every block.
 *
 * @return void
 */
function xdj_core_register_blocks() {
	$ver = static function ( $file ) {
		return XDJ_CORE_VERSION . '.' . ( file_exists( XDJ_CORE_DIR . $file ) ? (string) filemtime( XDJ_CORE_DIR . $file ) : '0' );
	};
	wp_register_script(
		'xdj-blocks-common',
		plugins_url( 'blocks/common/editor.js', XDJ_CORE_FILE ),
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-i18n', 'wp-server-side-render' ),
		$ver( 'blocks/common/editor.js' ),
		true
	);
	wp_set_script_translations( 'xdj-blocks-common', 'xdj', XDJ_CORE_DIR . 'languages' );
	wp_register_style( 'xdj-blocks-editor', plugins_url( 'blocks/common/editor.css', XDJ_CORE_FILE ), array(), $ver( 'blocks/common/editor.css' ) );

	foreach ( xdj_core_block_list() as $dir => $callback ) {
		$type = register_block_type( XDJ_CORE_DIR . 'blocks/' . $dir, array( 'render_callback' => $callback ) );
		if ( $type ) {
			foreach ( $type->editor_script_handles as $handle ) {
				wp_set_script_translations( $handle, 'xdj', XDJ_CORE_DIR . 'languages' );
			}
		}
	}
}

// -----------------------------------------------------------------------------
// Helpers.
// -----------------------------------------------------------------------------

/**
 * Plain text of a RichText attribute without formatting (labels, headings), escaped.
 *
 * @param mixed $value Attribute.
 * @return string
 */
function xdj_core_block_text( $value ) {
	return is_string( $value ) ? trim( esc_html( wp_strip_all_tags( $value ) ) ) : '';
}

/**
 * RichText attribute with inline formatting (bold, italic, links), sanitized.
 *
 * @param mixed $value Attribute.
 * @return string
 */
function xdj_core_block_inline( $value ) {
	return is_string( $value ) ? trim( wp_kses( $value, xdj_core_inline_html() ) ) : '';
}

/**
 * Unique HTML id per request: the first block keeps the id of the old markup (#quote, #xdj-subscribe…), a second
 * copy on the same page gets -2, -3…
 *
 * @param string $base Id.
 * @return string
 */
function xdj_core_unique_id( $base ) {
	static $seen   = array();
	$seen[ $base ] = ( $seen[ $base ] ?? 0 ) + 1;
	return 1 === $seen[ $base ] ? $base : $base . '-' . $seen[ $base ];
}

/**
 * Decorative theme icon (empty without xdj-child).
 *
 * @param string $name Icon name.
 * @return string
 */
function xdj_core_icon( $name ) {
	return function_exists( 'xdj_child_get_icon' ) ? xdj_child_get_icon( $name ) : '';
}

/**
 * Whether the block is rendered for the editor preview (ServerSideRender REST request).
 *
 * @return bool
 */
function xdj_core_is_block_preview() {
	return defined( 'REST_REQUEST' ) && REST_REQUEST;
}

/**
 * Add the wrapper classes of the current block (wp-block-xdj-…, Additional CSS class) to the first tag of the HTML
 * printed by a form function, so the form keeps its exact DOM.
 *
 * @param string $html HTML.
 * @return string
 */
function xdj_core_with_wrapper_class( $html ) {
	if ( '' === trim( $html ) ) {
		return '';
	}
	if ( ! preg_match( '/class="([^"]*)"/', get_block_wrapper_attributes(), $m ) ) {
		return $html;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	if ( $tags->next_tag() ) {
		foreach ( preg_split( '/\s+/', trim( $m[1] ) ) as $class ) {
			$tags->add_class( $class );
		}
	}
	return $tags->get_updated_html();
}

/**
 * Section markup of the home sections (same DOM as the former Group blocks, so the theme CSS applies).
 *
 * @param array{class:string,heading:string,heading_id:string,link:string,body:string} $args Parts (escaped HTML).
 * @return string
 */
function xdj_core_section_markup( $args ) {
	$flow  = ' is-layout-flow wp-block-group-is-layout-flow';
	$head  = '' !== $args['heading'] ? '<h2 class="wp-block-heading" id="' . esc_attr( $args['heading_id'] ) . '">' . $args['heading'] . "</h2>\n" : '';
	$head .= '' !== $args['link'] ? '<p class="xdj-section-head__link wp-block-paragraph">' . $args['link'] . "</p>\n" : '';
	$extra = array( 'class' => 'wp-block-group ' . $args['class'] . $flow );
	if ( '' !== $args['heading'] ) {
		$extra = array( 'aria-labelledby' => $args['heading_id'] ) + $extra;
	}

	return '<section ' . get_block_wrapper_attributes( $extra ) . ">\n"
		. '<div class="wp-block-group xdj-wrap' . $flow . "\">\n"
		. ( '' !== $head ? '<div class="wp-block-group xdj-section-head xdj-reveal' . $flow . "\">\n" . $head . "</div>\n" : '' )
		. $args['body']
		. "</div>\n</section>";
}

/**
 * Link target of a section link: the URL typed in the editor, or the default page.
 *
 * @param mixed  $url      Attribute.
 * @param string $fallback Default URL.
 * @return string
 */
function xdj_core_block_url( $url, $fallback ) {
	$url = is_string( $url ) ? trim( $url ) : '';
	return '' !== $url ? $url : $fallback;
}

/**
 * URL of the Stories page (posts page), or the home page.
 *
 * @return string
 */
function xdj_core_stories_url() {
	$page = (int) get_option( 'page_for_posts' );
	return $page ? (string) get_permalink( $page ) : home_url( '/' );
}

/**
 * Destination of a quote block: the chosen one, else the destination being viewed, else the destination linked to
 * the story being viewed (meta box "Related destination"). 0 when none is published.
 *
 * @param mixed $chosen Attribute (destination ID).
 * @return int
 */
function xdj_core_block_destination( $chosen ) {
	$candidates = array( is_scalar( $chosen ) ? absint( $chosen ) : 0 );
	$current    = (int) get_the_ID();
	if ( $current ) {
		$candidates[] = 'destination' === get_post_type( $current ) ? $current : (int) get_post_meta( $current, 'xdj_destination_id', true );
	}
	foreach ( $candidates as $id ) {
		if ( xdj_core_is_live_destination( $id ) ) {
			return $id;
		}
	}
	return 0;
}

/**
 * Featured story of the home page: the theme's query (newest sticky post, else the newest post) or the same rule.
 *
 * @return int Post ID or 0.
 */
function xdj_core_featured_post_id() {
	if ( function_exists( 'xdj_child_featured_query' ) ) {
		$query = xdj_child_featured_query();
		return $query->posts ? (int) $query->posts[0]->ID : 0;
	}
	$sticky = array_filter( array_map( 'absint', (array) get_option( 'sticky_posts', array() ) ) );
	$args   = array(
		'numberposts'         => 1,
		'fields'              => 'ids',
		'ignore_sticky_posts' => true,
	);
	if ( $sticky ) {
		$args['include'] = $sticky;
	}
	$ids = get_posts( $args );
	return $ids ? (int) $ids[0] : 0;
}

// -----------------------------------------------------------------------------
// Section blocks.
// -----------------------------------------------------------------------------

/**
 * Xdj/home-hero: the theme prints the hero (xdj_child_home_hero()); other themes get a plain teaser.
 *
 * @param array $attributes Attributes.
 * @return string
 */
function xdj_core_render_home_hero( $attributes ) {
	if ( function_exists( 'xdj_child_home_hero' ) ) {
		return xdj_child_home_hero( $attributes, get_block_wrapper_attributes( array( 'class' => 'xdj-wrap' ) ) );
	}
	$id = xdj_core_featured_post_id();
	if ( ! $id ) {
		return '';
	}
	$button = xdj_core_block_text( $attributes['buttonText'] ?? '' );
	return sprintf(
		'<div %1$s><p class="xdj-eyebrow">%2$s</p><h2><a href="%3$s">%4$s</a></h2>%5$s</div>',
		get_block_wrapper_attributes(),
		xdj_core_block_text( $attributes['label'] ?? '' ),
		esc_url( get_permalink( $id ) ),
		esc_html( get_the_title( $id ) ),
		'' !== $button ? '<p><a href="' . esc_url( get_permalink( $id ) ) . '">' . $button . '</a></p>' : ''
	);
}

/**
 * Xdj/latest-stories.
 *
 * @param array $attributes Attributes.
 * @return string
 */
function xdj_core_render_latest_stories( $attributes ) {
	$text = xdj_core_block_text( $attributes['linkText'] ?? '' );
	$url  = xdj_core_block_url( $attributes['linkUrl'] ?? '', xdj_core_stories_url() );
	return xdj_core_section_markup(
		array(
			'class'      => 'xdj-section xdj-section--alt',
			'heading'    => xdj_core_block_text( $attributes['heading'] ?? '' ),
			'heading_id' => xdj_core_unique_id( 'xdj-latest-h' ),
			'link'       => '' !== $text ? '<a class="xdj-link-arrow" href="' . esc_url( $url ) . '">' . $text . xdj_core_icon( 'arrow-right' ) . '</a>' : '',
			'body'       => xdj_core_render_story_grid( $attributes ),
		)
	);
}

/**
 * Xdj/story-grid: cards of the newest stories (theme shortcode; a link list without the theme).
 *
 * @param array $attributes Attributes: count, skipFeatured.
 * @return string
 */
function xdj_core_render_story_grid( $attributes ) {
	$count = isset( $attributes['count'] ) ? max( 1, min( 12, absint( $attributes['count'] ) ) ) : 6;
	$skip  = ! isset( $attributes['skipFeatured'] ) || $attributes['skipFeatured'];
	return do_shortcode( sprintf( '[xdj_latest_stories count="%d" exclude_featured="%d"]', $count, $skip ? 1 : 0 ) );
}

/**
 * Xdj/destinations-section.
 *
 * @param array $attributes Attributes.
 * @return string
 */
function xdj_core_render_destinations_section( $attributes ) {
	$text = xdj_core_block_text( $attributes['buttonText'] ?? '' );
	$url  = xdj_core_block_url( $attributes['buttonUrl'] ?? '', (string) get_post_type_archive_link( 'destination' ) );
	return xdj_core_section_markup(
		array(
			'class'      => 'xdj-section',
			'heading'    => xdj_core_block_text( $attributes['heading'] ?? '' ),
			'heading_id' => xdj_core_unique_id( 'xdj-dest-h' ),
			'link'       => '' !== $text ? '<a class="xdj-btn xdj-btn--sec" href="' . esc_url( $url ) . '">' . $text . xdj_core_icon( 'arrow-right' ) . '</a>' : '',
			'body'       => xdj_core_render_destination_regions(),
		)
	);
}

/**
 * Xdj/destination-regions: destinations grouped by region (theme shortcode; a link list without the theme).
 *
 * @return string
 */
function xdj_core_render_destination_regions() {
	return do_shortcode( '[xdj_destination_regions]' );
}

/**
 * Xdj/subscribe-band: texts and photo from Settings → Xê Dịch Journal → Subscribe band, plus the newsletter form.
 *
 * @param array $attributes Attributes: showImage, showText.
 * @return string
 */
function xdj_core_render_subscribe_band( $attributes ) {
	$flow     = ' is-layout-flow wp-block-group-is-layout-flow';
	$image_id = ! isset( $attributes['showImage'] ) || $attributes['showImage'] ? absint( xdj_core_setting( 'band_image' ) ) : 0;
	$image    = $image_id ? wp_get_attachment_image(
		$image_id,
		'full',
		false,
		array(
			'alt'      => '',
			'class'    => 'wp-image-' . $image_id,
			'loading'  => 'lazy',
			'decoding' => 'async',
			'sizes'    => '100vw',
		)
	) : '';
	$show_txt = ! isset( $attributes['showText'] ) || $attributes['showText'];
	$heading  = $show_txt ? esc_html( (string) xdj_core_setting( 'band_heading' ) ) : '';
	$text     = $show_txt ? xdj_core_block_inline( xdj_core_setting( 'band_text' ) ) : '';
	$head_id  = xdj_core_unique_id( 'xdj-sub-h' );

	$extra = array(
		'id'    => xdj_core_unique_id( 'xdj-subscribe' ),
		'class' => 'wp-block-group xdj-subscribe' . $flow,
	);
	if ( '' !== $heading ) {
		$extra = array( 'aria-labelledby' => $head_id ) + $extra;
	}
	if ( '' !== $image ) {
		$extra = array( 'data-xdj-parallax' => '' ) + $extra;
	}

	$intro = ( '' !== $heading ? '<h2 class="wp-block-heading" id="' . esc_attr( $head_id ) . '">' . $heading . "</h2>\n" : '' )
		. ( '' !== $text ? '<p class="wp-block-paragraph">' . $text . "</p>\n" : '' );

	ob_start();
	xdj_core_newsletter_form();
	$form = (string) ob_get_clean();

	return '<section ' . get_block_wrapper_attributes( $extra ) . ">\n"
		. ( '' !== $image ? '<figure aria-hidden="true" class="wp-block-image size-full xdj-parallax-bg">' . $image . "</figure>\n" : '' )
		. '<div class="wp-block-group xdj-wrap xdj-reveal' . $flow . "\">\n"
		. ( '' !== $intro ? '<div class="wp-block-group' . $flow . "\">\n" . $intro . "</div>\n" : '' )
		. $form
		. "</div>\n</section>";
}

/**
 * Xdj/plan-trip: texts from Settings → Xê Dịch Journal → "Plan this trip", plus the quote form of the destination.
 *
 * @param array $attributes Attributes: destination, showSteps, showHint.
 * @return string
 */
function xdj_core_render_plan_trip( $attributes ) {
	$flow    = ' is-layout-flow wp-block-group-is-layout-flow';
	$dest    = xdj_core_block_destination( $attributes['destination'] ?? 0 );
	$fill    = static function ( $html ) use ( $dest ) {
		return xdj_core_fill_placeholders( $html, $dest );
	};
	$eyebrow = $fill( esc_html( (string) xdj_core_setting( 'plan_eyebrow' ) ) );
	$heading = $fill( esc_html( (string) xdj_core_setting( 'plan_heading' ) ) );
	$text    = $fill( xdj_core_block_inline( xdj_core_setting( 'plan_text' ) ) );
	$hint    = ! isset( $attributes['showHint'] ) || $attributes['showHint'] ? $fill( esc_html( (string) xdj_core_setting( 'plan_hint' ) ) ) : '';
	$steps   = ! isset( $attributes['showSteps'] ) || $attributes['showSteps'] ? (array) xdj_core_setting( 'plan_steps' ) : array();
	$head_id = xdj_core_unique_id( 'xdj-quote-h' );

	$items = '';
	foreach ( $steps as $step ) {
		$items .= '<li>' . $fill( esc_html( (string) $step ) ) . "</li>\n";
	}
	$intro = ( '' !== $eyebrow ? '<p class="xdj-eyebrow wp-block-paragraph">' . $eyebrow . "</p>\n" : '' )
		. ( '' !== $heading ? '<h2 class="wp-block-heading" id="' . esc_attr( $head_id ) . '">' . $heading . "</h2>\n" : '' )
		. ( '' !== $text ? '<p class="wp-block-paragraph">' . $text . "</p>\n" : '' )
		. ( '' !== $items ? "<ol class=\"wp-block-list xdj-quote__steps\">\n" . $items . "</ol>\n" : '' )
		. ( '' !== $hint ? '<p class="xdj-hint wp-block-paragraph">' . $hint . "</p>\n" : '' );

	$form = '';
	if ( $dest ) {
		ob_start();
		xdj_core_quote_form( $dest );
		$form = (string) ob_get_clean();
	} elseif ( xdj_core_is_block_preview() ) {
		$form = '<p class="xdj-block-note">' . esc_html__( 'Choose a destination in the block settings to show the quote form.', 'xdj' ) . '</p>';
	}

	$extra = array(
		'id'    => xdj_core_unique_id( 'quote' ),
		'class' => 'wp-block-group xdj-section xdj-quote' . $flow,
	);
	if ( '' !== $heading ) {
		$extra = array( 'aria-labelledby' => $head_id ) + $extra;
	}

	return '<section ' . get_block_wrapper_attributes( $extra ) . ">\n"
		. '<div class="wp-block-group xdj-wrap xdj-quote__grid' . $flow . "\">\n"
		. ( '' !== $intro ? '<div class="wp-block-group xdj-quote__intro xdj-reveal' . $flow . "\">\n" . $intro . "</div>\n" : '' )
		. $form
		. "</div>\n</section>";
}

/**
 * Xdj/trip-info-box: heading, the facts (child blocks) and a small print line.
 *
 * The saved HTML of the block holds the same markup (text in the post content); the box is rebuilt from the
 * attributes and the rendered xdj/trip-fact children, so the output stays escaped and up to date.
 *
 * @param array         $attributes Attributes: title, note.
 * @param string        $content    Saved wrapper with the rendered children (used only without $block).
 * @param WP_Block|null $block      Block instance.
 * @return string
 */
function xdj_core_render_trip_info_box( $attributes, $content = '', $block = null ) {
	$title = xdj_core_block_text( $attributes['title'] ?? '' );
	$note  = xdj_core_block_inline( $attributes['note'] ?? '' );
	$items = '';
	if ( $block instanceof WP_Block ) {
		foreach ( $block->inner_blocks as $inner ) {
			$items .= $inner->render();
		}
	} elseif ( preg_match( '#<ul[^>]*>(.*)</ul>#s', (string) $content, $m ) ) {
		$items = $m[1];
	}
	$items = trim( $items );
	if ( '' === $title && '' === $items && '' === $note ) {
		return '';
	}
	return '<aside ' . get_block_wrapper_attributes( array( 'class' => 'wp-block-group xdj-trip-box is-layout-flow wp-block-group-is-layout-flow' ) ) . ">\n"
		. ( '' !== $title ? '<h2 class="wp-block-heading xdj-trip-box__title">' . $title . "</h2>\n" : '' )
		. ( '' !== $items ? "<ul class=\"wp-block-list xdj-trip-box__list\">\n" . $items . "\n</ul>\n" : '' )
		. ( '' !== $note ? '<p class="xdj-trip-box__note wp-block-paragraph">' . $note . "</p>\n" : '' )
		. '</aside>';
}

/**
 * Xdj/trip-fact: one "Label: value" line of the trip info box.
 *
 * @param array $attributes Attributes: label, value.
 * @return string
 */
function xdj_core_render_trip_fact( $attributes ) {
	$label = xdj_core_block_text( $attributes['label'] ?? '' );
	$value = xdj_core_block_inline( $attributes['value'] ?? '' );
	if ( '' === $label && '' === $value ) {
		return '';
	}
	$label = '' !== $label ? '<strong>' . rtrim( $label, ':' ) . ':</strong>' . ( '' !== $value ? ' ' : '' ) : '';
	return "\n<li>" . $label . $value . "</li>\n";
}

// -----------------------------------------------------------------------------
// Forms (they call the functions of the shortcodes, which stay for compatibility).
// -----------------------------------------------------------------------------

/**
 * Xdj/newsletter-form.
 *
 * @return string
 */
function xdj_core_render_newsletter_form() {
	ob_start();
	xdj_core_newsletter_form();
	return xdj_core_with_wrapper_class( (string) ob_get_clean() );
}

/**
 * Xdj/quote-form.
 *
 * @param array $attributes Attributes: destination (0 = automatic).
 * @return string
 */
function xdj_core_render_quote_form( $attributes ) {
	$dest = xdj_core_block_destination( $attributes['destination'] ?? 0 );
	if ( ! $dest ) {
		return xdj_core_is_block_preview() ? '<p class="xdj-block-note">' . esc_html__( 'Choose a destination in the block settings to show the quote form.', 'xdj' ) . '</p>' : '';
	}
	ob_start();
	xdj_core_quote_form( $dest );
	return xdj_core_with_wrapper_class( (string) ob_get_clean() );
}

/**
 * Xdj/contact-form.
 *
 * @return string
 */
function xdj_core_render_contact_form() {
	return xdj_core_with_wrapper_class( xdj_core_contact_shortcode() );
}

// -----------------------------------------------------------------------------
// Templates, editor data, compatibility.
// -----------------------------------------------------------------------------

/**
 * Render block markup outside the_content (template sections): blocks, curly quotes, shortcodes, image attributes.
 *
 * @param string $markup Block markup.
 * @return string HTML.
 */
function xdj_core_render_blocks( $markup ) {
	$html = do_blocks( $markup );
	$html = wptexturize( $html );
	$html = do_shortcode( $html );
	return wp_filter_content_tags( $html, 'xdj_section' );
}

/**
 * The "Plan this trip" section under a destination (single-destination.php): the xdj/plan-trip block with the
 * destination being viewed.
 *
 * @return string HTML.
 */
function xdj_core_plan_trip_section() {
	return xdj_core_render_blocks( '<!-- wp:xdj/plan-trip /-->' );
}

/**
 * Data for the editor previews: shared section texts, the featured story of the hero, destinations, settings URLs.
 * Printed before the shared editor script, only in the block editor.
 *
 * @return void
 */
function xdj_core_block_editor_data() {
	$settings = xdj_core_settings();
	$band_id  = absint( $settings['band_image'] );
	$band_src = $band_id ? wp_get_attachment_image_src( $band_id, 'large' ) : false;

	$destinations = array();
	foreach ( get_posts(
		array(
			'post_type'   => 'destination',
			'numberposts' => 50,
			'orderby'     => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
		)
	) as $dest ) {
		$destinations[] = array(
			'id'    => (int) $dest->ID,
			'title' => html_entity_decode( get_the_title( $dest ), ENT_QUOTES, 'UTF-8' ),
		);
	}

	$data = array(
		'settingsUrl'     => xdj_core_settings_url(),
		'bandUrl'         => xdj_core_settings_url( 'band' ),
		'planUrl'         => xdj_core_settings_url( 'plan' ),
		'formsUrl'        => xdj_core_settings_url( 'forms' ),
		'canManage'       => current_user_can( 'manage_options' ),
		'storiesUrl'      => xdj_core_stories_url(),
		'destinationsUrl' => (string) get_post_type_archive_link( 'destination' ),
		'hero'            => xdj_core_hero_preview(),
		'band'            => array(
			'heading' => (string) $settings['band_heading'],
			'text'    => xdj_core_block_inline( $settings['band_text'] ),
			'image'   => $band_src ? esc_url_raw( $band_src[0] ) : '',
		),
		'plan'            => array(
			'eyebrow' => (string) $settings['plan_eyebrow'],
			'heading' => (string) $settings['plan_heading'],
			'text'    => xdj_core_block_inline( $settings['plan_text'] ),
			'steps'   => array_values( array_map( 'strval', (array) $settings['plan_steps'] ) ),
			'hint'    => (string) $settings['plan_hint'],
			'reply'   => (string) $settings['quote_reply'],
		),
		'destinations'    => $destinations,
	);
	wp_add_inline_script( 'xdj-blocks-common', 'window.xdjBlocksData = ' . wp_json_encode( $data ) . ';', 'before' );
}

/**
 * Featured story for the hero preview in the editor (plain texts).
 *
 * @return array<string,mixed>|null
 */
function xdj_core_hero_preview() {
	$id = xdj_core_featured_post_id();
	if ( ! $id ) {
		return null;
	}
	$post  = get_post( $id );
	$cats  = get_the_category( $id );
	$thumb = get_post_thumbnail_id( $id );
	$src   = $thumb ? wp_get_attachment_image_src( $thumb, 'large' ) : false;
	$plain = static function ( $text ) {
		return html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
	};
	return array(
		'title'       => $plain( get_the_title( $id ) ),
		'excerpt'     => $plain( has_excerpt( $id ) ? get_the_excerpt( $id ) : '' ),
		'category'    => $cats ? $plain( $cats[0]->name ) : '',
		/* translators: %s: author name. */
		'byline'      => sprintf( __( 'By %s', 'xdj' ), $plain( get_the_author_meta( 'display_name', (int) $post->post_author ) ) ),
		'date'        => $plain( get_the_date( '', $id ) ),
		'readingTime' => function_exists( 'xdj_child_reading_time_label' ) ? xdj_child_reading_time_label( $id ) : '',
		'image'       => $src ? esc_url_raw( $src[0] ) : '',
		'editUrl'     => current_user_can( 'edit_post', $id ) ? (string) get_edit_post_link( $id, 'raw' ) : '',
	);
}

/**
 * Heading of /destinations/ (H1, document title) from Settings → Xê Dịch Journal (BE-XDJ-09).
 *
 * @param string $title     Archive title.
 * @param string $post_type Post type.
 * @return string
 */
function xdj_core_destinations_title( $title, $post_type = '' ) {
	if ( 'destination' !== $post_type ) {
		return $title;
	}
	$custom = (string) xdj_core_setting( 'destinations_title' );
	return '' !== $custom ? $custom : $title;
}

/**
 * Old content: a <section> Group block with an xdj- class gets aria-labelledby = the id of its first h2 (kept for
 * content still made of the round-1 patterns, e.g. a synced pattern an editor re-published).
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
 * Empty the WP Super Cache page cache (a saved synced pattern may be on many pages).
 *
 * @return void
 */
function xdj_core_flush_page_cache() {
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
}
