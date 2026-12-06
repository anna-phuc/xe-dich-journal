<?php
/**
 * Front-end performance (T13): the hero image (Largest Contentful Paint element) and fonts.
 *
 * - The hero image of the home page, a story and a destination is preloaded from <head> with the
 *   same srcset/sizes the template prints (imagesrcset/imagesizes), so the browser fetches the
 *   right file at high priority before it reaches the <img>.
 * - The three font files every page needs above the fold are preloaded; every @font-face uses
 *   font-display: swap.
 * - Phones get a 720 x 480 image file at a lower JPEG quality; the default WordPress presets are
 *   dropped from the inline global styles.
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

/**
 * `sizes` of the hero images, shared by the templates and the preload so both pick the same file.
 *
 * @param string $context 'home', 'post' or 'destination'.
 * @return string
 */
function xdj_child_hero_sizes( $context ) {
	$sizes = array(
		// CR-01.5: two columns from 1024 px (image about half the 1200 px wrap), full width below.
		'home'        => '(min-width: 1280px) 600px, (min-width: 1024px) 50vw, calc(100vw - 40px)',
		// Story hero: 1040 px column, gutters of 20 px on small screens.
		'post'        => '(min-width: 1120px) 1040px, calc(100vw - 40px)',
		// Destination header band: full width.
		'destination' => '100vw',
	);

	return isset( $sizes[ $context ] ) ? $sizes[ $context ] : '100vw';
}

/**
 * The featured story of the home page (newest sticky post, otherwise the newest post).
 * One query per request, shared by the preload in <head> and front-page.php.
 *
 * @return WP_Query
 */
function xdj_child_featured_query() {
	static $query = null;

	if ( null === $query ) {
		$sticky = array_filter( array_map( 'absint', (array) get_option( 'sticky_posts', array() ) ) );
		$args   = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => 1,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);
		if ( $sticky ) {
			$args['post__in'] = $sticky;
		}
		$query = new WP_Query( $args );
	}

	return $query;
}

/**
 * The hero image of the current view: attachment ID and sizes, or null.
 *
 * @return array{id:int,sizes:string}|null
 */
function xdj_child_lcp_image() {
	$id      = 0;
	$context = '';

	if ( is_front_page() ) {
		// Same image as the hero block (inc/home-sections.php): the photo chosen in the block, else the story image;
		// no preload when "Load the photo first" is switched off in the block.
		$hero     = xdj_child_home_hero_attrs();
		$featured = xdj_child_featured_query();
		$chosen   = absint( $hero['imageId'] );
		$id       = $chosen && wp_attachment_is_image( $chosen ) ? $chosen : ( $featured->posts ? (int) get_post_thumbnail_id( $featured->posts[0] ) : 0 );
		$id       = $hero['priority'] && $featured->posts ? $id : 0;
		$context  = 'home';
	} elseif ( is_singular( 'post' ) ) {
		$id      = (int) get_post_thumbnail_id( get_queried_object_id() );
		$context = 'post';
	} elseif ( is_singular( 'destination' ) ) {
		$id      = (int) get_post_thumbnail_id( get_queried_object_id() );
		$context = 'destination';
	}

	if ( ! $id || post_password_required( get_queried_object_id() ) ) {
		return null;
	}

	return array(
		'id'    => $id,
		'sizes' => xdj_child_hero_sizes( $context ),
	);
}

/**
 * Preload the hero image with its srcset/sizes, at high priority.
 *
 * @return void
 */
function xdj_child_preload_lcp_image() {
	$hero = xdj_child_lcp_image();
	if ( ! $hero ) {
		return;
	}

	$src = wp_get_attachment_image_src( $hero['id'], 'full' );
	if ( ! $src ) {
		return;
	}
	$srcset = wp_get_attachment_image_srcset( $hero['id'], 'full' );

	if ( $srcset ) {
		printf(
			'<link rel="preload" as="image" imagesrcset="%1$s" imagesizes="%2$s" fetchpriority="high">' . "\n",
			esc_attr( $srcset ),
			esc_attr( $hero['sizes'] )
		);
	} else {
		printf(
			'<link rel="preload" as="image" href="%s" fetchpriority="high">' . "\n",
			esc_url( $src[0] )
		);
	}
}
add_action( 'wp_head', 'xdj_child_preload_lcp_image', 2 ); // After the viewport meta (GeneratePress, priority 1): imagesizes needs it.

/**
 * Preload the font files used above the fold on every page: Fraunces latin (brand, titles),
 * Fraunces Vietnamese (the "ị" of the brand "Xê Dịch" in the header) and Inter latin (body, menu).
 * The @font-face rules are printed by WordPress from theme.json; the Inter Vietnamese subset loads
 * only when a page needs it (unicode-range).
 *
 * Measured (Lighthouse mobile, BUILD-LOG T13): without a preload a font is found only after
 * main.css and First Contentful Paint is 0.15–0.45 s later.
 *
 * @return void
 */
function xdj_child_preload_fonts() {
	foreach ( array( 'fraunces-var-latin.woff2', 'fraunces-var-vietnamese.woff2', 'inter-var-latin.woff2' ) as $font ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( get_stylesheet_directory_uri() . '/assets/fonts/' . $font )
		);
	}
}
add_action( 'wp_head', 'xdj_child_preload_fonts', 3 );

/**
 * Lower JPEG quality for the 720×480 phone size only (registered in inc/setup.php). Every other
 * size keeps the WordPress default. Applies when WordPress creates the file (upload or
 * `wp media regenerate --only-missing`).
 *
 * @param int    $quality   Quality 1–100.
 * @param string $mime_type Output mime type.
 * @param array  $size      Target size: width, height (may be missing).
 * @return int
 */
function xdj_child_mobile_image_quality( $quality, $mime_type = '', $size = array() ) {
	if ( 'image/jpeg' === $mime_type && is_array( $size ) && isset( $size['width'], $size['height'] )
		&& 720 === (int) $size['width'] && 480 === (int) $size['height'] ) {
		return 64;
	}

	return $quality;
}
add_filter( 'wp_editor_set_quality', 'xdj_child_mobile_image_quality', 10, 3 );

/**
 * Drop the WordPress default presets (color palette, gradients, duotone filters, font sizes,
 * shadows, aspect ratios) from the global styles printed on every front-end page.
 * theme.json already hides them in the editor (defaultPalette/defaultGradients false), the site
 * content never uses them, and they made up about 8 KB of every HTML response (T13).
 * The presets of this theme (palette, font sizes, font families) and the spacing scale are kept.
 *
 * @param WP_Theme_JSON_Data $theme_json Default (core) theme.json data.
 * @return WP_Theme_JSON_Data
 */
function xdj_child_trim_default_presets( $theme_json ) {
	if ( is_admin() || ! class_exists( 'WP_Theme_JSON_Data' ) ) {
		return $theme_json;
	}

	$data  = $theme_json->get_data();
	$paths = array(
		array( 'color', 'palette' ),
		array( 'color', 'gradients' ),
		array( 'color', 'duotone' ),
		array( 'typography', 'fontSizes' ),
		array( 'shadow', 'presets' ),
		array( 'dimensions', 'aspectRatios' ),
	);
	foreach ( $paths as $path ) {
		unset( $data['settings'][ $path[0] ][ $path[1] ] );
	}

	return new WP_Theme_JSON_Data( $data, 'default' );
}
add_filter( 'wp_theme_json_data_default', 'xdj_child_trim_default_presets' );
