<?php
/**
 * Home sections (QC-BACKEND BE-XDJ-01…03, Minor/Nit A5).
 *
 * The Home page (Pages → Home) is made of the custom blocks of xdj-core (home hero, latest stories, destinations,
 * subscribe band). This file adds what only the theme knows:
 * - xdj_child_home_hero(): the hero markup, printed by the block xdj/home-hero (labels and photo from the block);
 * - [xdj_latest_stories count="6"]: the newest stories as cards (the featured story of the hero left out);
 * - [xdj_destination_regions]: destinations grouped by region with the best season;
 * - render filters for content still made of the round-1 patterns (core Group/Paragraph/Image blocks): arrow icons
 *   on .xdj-link-arrow / .xdj-btn links, the parallax attribute of the band, the band photo as a lazy background.
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'xdj_latest_stories', 'xdj_child_latest_stories_shortcode' );
add_shortcode( 'xdj_destination_regions', 'xdj_child_destination_regions_shortcode' );
add_filter( 'render_block_core/paragraph', 'xdj_child_link_icons' );
add_filter( 'render_block_core/group', 'xdj_child_band_parallax', 10, 2 );
add_filter( 'render_block_core/image', 'xdj_child_band_image', 10, 2 );

/**
 * Default attributes of the home hero (same as blocks/home-hero/block.json in xdj-core).
 *
 * @return array{label:string,buttonText:string,imageId:int,priority:bool}
 */
function xdj_child_home_hero_defaults() {
	return array(
		'label'      => __( 'Featured', 'xdj' ),
		'buttonText' => __( 'Read the story', 'xdj' ),
		'imageId'    => 0,
		'priority'   => true,
	);
}

/**
 * Attributes of the hero block on the static front page (parsed once; defaults when the page has no hero block).
 * Used by the LCP preload in <head> (inc/performance.php) before the content is rendered.
 *
 * @return array{label:string,buttonText:string,imageId:int,priority:bool}
 */
function xdj_child_home_hero_attrs() {
	static $attrs = null;
	if ( null === $attrs ) {
		$attrs = xdj_child_home_hero_defaults();
		$page  = 'page' === get_option( 'show_on_front' ) ? get_post( (int) get_option( 'page_on_front' ) ) : null;
		if ( $page && has_block( 'xdj/home-hero', $page ) ) {
			foreach ( parse_blocks( $page->post_content ) as $block ) {
				if ( 'xdj/home-hero' === $block['blockName'] ) {
					$attrs = array_merge( $attrs, array_intersect_key( (array) $block['attrs'], $attrs ) );
					break;
				}
			}
		}
	}
	return $attrs;
}

/**
 * Hero of the home page: the featured story (newest sticky post) with its photo, as in the CR-01.5 design.
 * Called by the block xdj/home-hero (xdj-core) and by front-page.php when the Home page has no hero block.
 *
 * @param array  $attributes Block attributes: label, buttonText (RichText, plain), imageId (0 = story image), priority.
 * @param string $wrapper    Wrapper attributes (get_block_wrapper_attributes(), already escaped).
 * @return string HTML.
 */
function xdj_child_home_hero( $attributes, $wrapper = 'class="xdj-wrap"' ) {
	$attributes = wp_parse_args( (array) $attributes, xdj_child_home_hero_defaults() );
	$label      = trim( wp_strip_all_tags( (string) $attributes['label'] ) );
	$button     = trim( wp_strip_all_tags( (string) $attributes['buttonText'] ) );
	$priority   = (bool) $attributes['priority'];
	$featured   = xdj_child_featured_query();

	ob_start();
	echo '<div ' . $wrapper . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by get_block_wrapper_attributes() or a literal.
	if ( $featured->posts ) {
		$featured->rewind_posts();
		$featured->the_post();
		$image_id = absint( $attributes['imageId'] );
		$image_id = $image_id && wp_attachment_is_image( $image_id ) ? $image_id : (int) get_post_thumbnail_id();
		// CR-01.5: two equal columns from 1024 px (image about half the wrap, bleeding to its right edge), full
		// width 4:3 above the text below that. LCP image: fetchpriority high, never lazy (unless switched off).
		$image_attr = array(
			'alt'      => '',
			'loading'  => false,
			'decoding' => 'async',
			'sizes'    => xdj_child_hero_sizes( 'home' ),
		);
		if ( $priority ) {
			$image_attr['fetchpriority'] = 'high';
		}
		$hero = $image_id ? wp_get_attachment_image( $image_id, 'full', false, $image_attr ) : '';
		?>
		<section class="xdj-featured" aria-labelledby="xdj-feat-h">
			<div>
				<?php xdj_child_category_eyebrow( $label ); ?>
				<h1 id="xdj-feat-h"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h1>
				<?php if ( has_excerpt() ) : ?>
					<p class="xdj-lede"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
				<?php xdj_child_post_meta( array( 'date' => true ) ); ?>
				<?php if ( '' !== $button ) : ?>
					<a class="xdj-btn" href="<?php the_permalink(); ?>"><?php echo esc_html( $button ); ?><?php xdj_child_icon( 'arrow-right' ); ?></a>
				<?php endif; ?>
			</div>
			<?php if ( $hero ) : ?>
				<a class="xdj-featured__thumb" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php echo $hero; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() output. ?></a>
			<?php endif; ?>
		</section>
		<?php
		wp_reset_postdata();
	} else {
		?>
		<section class="xdj-featured">
			<div>
				<h1><?php bloginfo( 'name' ); ?></h1>
				<p class="xdj-lede"><?php bloginfo( 'description' ); ?></p>
			</div>
		</section>
		<?php
	}
	echo '</div>';
	return (string) ob_get_clean();
}

/**
 * [xdj_latest_stories count="6" exclude_featured="1"]: card grid of the newest stories. The home hero story is left
 * out when exclude_featured="1", or on the front page when the attribute is not given.
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function xdj_child_latest_stories_shortcode( $atts ) {
	$atts    = shortcode_atts(
		array(
			'count'            => 6,
			'exclude_featured' => '',
		),
		is_array( $atts ) ? $atts : array(),
		'xdj_latest_stories'
	);
	$skip    = '' === $atts['exclude_featured'] ? is_front_page() : '1' === (string) $atts['exclude_featured'];
	$exclude = $skip ? wp_list_pluck( xdj_child_featured_query()->posts, 'ID' ) : array();
	$latest  = new WP_Query(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, min( 12, absint( $atts['count'] ) ) ),
			'post__not_in'        => $exclude, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- At most one ID.
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
	if ( ! $latest->have_posts() ) {
		return '';
	}
	ob_start();
	echo '<div class="xdj-grid xdj-grid--c3">';
	while ( $latest->have_posts() ) {
		$latest->the_post();
		get_template_part( 'template-parts/card-post' );
	}
	echo '</div>';
	wp_reset_postdata();
	return (string) ob_get_clean();
}

/**
 * [xdj_destination_regions]: every destination, grouped by region (one query, no query in the loop).
 *
 * @return string
 */
function xdj_child_destination_regions_shortcode() {
	$destinations = get_posts(
		array(
			'post_type'      => 'destination',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'no_found_rows'  => true,
		)
	);
	$by_region    = array();
	foreach ( $destinations as $dest ) {
		$region = xdj_child_destination_region( $dest->ID );
		if ( $region ) {
			$by_region[ $region->term_id ][] = $dest;
		}
	}
	$regions = get_terms(
		array(
			'taxonomy'   => 'region',
			'hide_empty' => true,
			'orderby'    => 'term_id',
		)
	);
	if ( ! $by_region || is_wp_error( $regions ) ) {
		return '';
	}

	ob_start();
	?>
	<div class="xdj-regions">
		<?php foreach ( $regions as $region ) : ?>
			<?php
			if ( empty( $by_region[ $region->term_id ] ) ) {
				continue;
			}
			?>
			<div class="xdj-reveal">
				<h3><a href="<?php echo esc_url( get_term_link( $region ) ); ?>"><?php echo esc_html( $region->name ); ?></a></h3>
				<ul>
					<?php foreach ( $by_region[ $region->term_id ] as $dest ) : ?>
						<?php $facts = xdj_child_destination_facts( $dest->ID ); ?>
						<li><a href="<?php echo esc_url( get_permalink( $dest ) ); ?>"><?php echo esc_html( get_the_title( $dest ) ); ?>
							<?php if ( $facts['best_time'] ) : ?>
								<small><span class="screen-reader-text"><?php esc_html_e( 'Best time:', 'xdj' ); ?> </span><?php echo esc_html( xdj_child_short_season( $facts['best_time'] ) ); ?></small>
							<?php endif; ?>
						</a></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Arrow icon after the text of .xdj-link-arrow and .xdj-btn links written in a paragraph block.
 *
 * @param string $html Block HTML.
 * @return string
 */
function xdj_child_link_icons( $html ) {
	if ( ! str_contains( $html, 'xdj-link-arrow' ) && ! str_contains( $html, 'xdj-btn' ) ) {
		return $html;
	}
	return (string) preg_replace_callback(
		'#(<a\b[^>]*\bclass="[^"]*\b(?:xdj-link-arrow|xdj-btn)\b[^"]*"[^>]*>)(.*?)(</a>)#s',
		static function ( $m ) {
			return str_contains( $m[2], '<svg' ) ? $m[0] : $m[1] . $m[2] . xdj_child_get_icon( 'arrow-right' ) . $m[3];
		},
		$html
	);
}

/**
 * The Subscribe band group moves its photo on scroll (assets/js/motion.js reads data-xdj-parallax).
 *
 * @param string $html  Block HTML.
 * @param array  $block Block.
 * @return string
 */
function xdj_child_band_parallax( $html, $block ) {
	$classes = isset( $block['attrs']['className'] ) && is_string( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';
	if ( ! preg_match( '/(^|\s)xdj-subscribe(\s|$)/', $classes ) ) {
		return $html;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	if ( $tags->next_tag() ) {
		$tags->set_attribute( 'data-xdj-parallax', true );
	}
	return $tags->get_updated_html();
}

/**
 * The band photo (Image block with the class xdj-parallax-bg) is decorative and below the fold: hidden from
 * assistive technology, lazy, never high priority, full-width `sizes`.
 *
 * @param string $html  Block HTML.
 * @param array  $block Block.
 * @return string
 */
function xdj_child_band_image( $html, $block ) {
	$classes = isset( $block['attrs']['className'] ) && is_string( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';
	if ( ! preg_match( '/(^|\s)xdj-parallax-bg(\s|$)/', $classes ) ) {
		return $html;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	if ( $tags->next_tag( 'figure' ) ) {
		$tags->set_attribute( 'aria-hidden', 'true' );
	}
	if ( $tags->next_tag( 'img' ) ) {
		$tags->set_attribute( 'alt', '' );
		$tags->set_attribute( 'loading', 'lazy' );
		$tags->set_attribute( 'decoding', 'async' );
		$tags->set_attribute( 'sizes', '100vw' );
		$tags->remove_attribute( 'fetchpriority' );
	}
	return $tags->get_updated_html();
}
