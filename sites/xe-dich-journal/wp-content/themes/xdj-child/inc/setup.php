<?php
/**
 * Theme setup: supports, menus, image sizes, assets and archive queries.
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Load the text domain, register the footer menu and image sizes.
 *
 * GeneratePress already declares title-tag, post-thumbnails, html5 and the
 * `primary` menu location.
 *
 * @return void
 */
function xdj_child_setup() {
	load_child_theme_textdomain( 'xdj', get_stylesheet_directory() . '/languages' );

	register_nav_menus(
		array(
			'footer' => esc_html__( 'Footer menu', 'xdj' ),
		)
	);

	// 3:2 card crop used by post and destination cards.
	add_image_size( 'xdj-card', 800, 533, true );

	// T13: 3:2 file for phones (cards and heroes at 360–430 px CSS width on 2x screens), saved at a
	// lower JPEG quality (inc/performance.php). It joins the srcset of every 3:2 image.
	add_image_size( 'xdj-mobile', 720, 480, true );

	// BE-XDJ-05 (A1): logo from Appearance → Customize → Site Identity; without one the X mark SVG stays.
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 64,
			'width'       => 64,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);

	// A5: the block editor canvas uses the site stylesheet, so the xdj-core blocks look like the pages (WYSIWYG).
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/main.css' );
}
add_action( 'after_setup_theme', 'xdj_child_setup', 20 );

/*
 * GeneratePress enqueues the child style.css on its own; turn that off so the
 * child theme controls its own assets (handle, dependencies, version).
 */
add_filter( 'generate_load_child_theme_stylesheet', '__return_false' );

/**
 * Enqueue the child stylesheet after the parent one and drop parent scripts
 * whose markup (GeneratePress navigation) is not used by this theme.
 *
 * @return void
 */
function xdj_child_enqueue_assets() {
	$main = xdj_child_stylesheet( 'main' );
	wp_enqueue_style( 'xdj-child', $main['url'], array(), $main['ver'] );

	/*
	 * Every template in this child theme prints its own `xdj-` markup (no GeneratePress markup),
	 * so the parent's render-blocking main.min.css (and its inline dynamic CSS) is not used.
	 * Dropping it keeps the home LCP from regressing after CR-01 (computed styles compared on
	 * 14 URLs at 375/1280 before and after: see BUILD-LOG CR-01).
	 */
	wp_dequeue_style( 'generate-style' );

	// Form layouts (contact + quote forms from xdj-core) only where such a form is printed.
	if ( xdj_child_page_has_form() ) {
		$forms = xdj_child_stylesheet( 'forms' );
		wp_enqueue_style( 'xdj-child-forms', $forms['url'], array( 'xdj-child' ), $forms['ver'] );
	}

	// The header uses <details> menus without JavaScript.
	wp_dequeue_script( 'generate-menu' );

	// CR-01.3: scroll reveal, back-to-top button and parallax (no library, < 3 KB, deferred).
	$js_path = get_stylesheet_directory() . '/assets/js/motion.js';
	wp_enqueue_script(
		'xdj-child-motion',
		get_stylesheet_directory_uri() . '/assets/js/motion.js',
		array(),
		XDJ_CHILD_VERSION . '.' . ( file_exists( $js_path ) ? (string) filemtime( $js_path ) : '0' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'xdj_child_enqueue_assets', 20 );

/**
 * URL and version of a theme stylesheet: the minified copy (assets/css/<name>.min.css, built by
 * tools/minify-css.mjs, T13) when it exists, is at least as new as the source and SCRIPT_DEBUG is
 * off; otherwise the readable source file.
 *
 * @param string $name File name without extension: 'main' or 'forms'.
 * @return array{url:string,ver:string}
 */
function xdj_child_stylesheet( $name ) {
	$dir  = get_stylesheet_directory() . '/assets/css/';
	$file = $name . '.css';
	$src  = $dir . $file;
	$min  = $dir . $name . '.min.css';

	$use_min = ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG )
		&& file_exists( $min )
		&& ( ! file_exists( $src ) || filemtime( $min ) >= filemtime( $src ) );
	if ( $use_min ) {
		$file = $name . '.min.css';
	}

	return array(
		'url' => get_stylesheet_directory_uri() . '/assets/css/' . $file,
		'ver' => XDJ_CHILD_VERSION . '.' . ( file_exists( $dir . $file ) ? (string) filemtime( $dir . $file ) : '0' ),
	);
}

/**
 * Whether the current page prints the contact form or a trip quote form (CR-01).
 *
 * @return bool
 */
function xdj_child_page_has_form() {
	if ( is_singular( 'destination' ) ) {
		return function_exists( 'xdj_core_quote_form' );
	}

	$post = is_singular() ? get_post() : null;
	if ( ! $post ) {
		return false;
	}

	// Shortcodes (still supported) and the form blocks of xdj-core (A5).
	foreach ( array( 'xdj/contact-form', 'xdj/quote-form', 'xdj/plan-trip' ) as $block ) {
		if ( has_block( $block, $post ) ) {
			return true;
		}
	}
	return has_shortcode( $post->post_content, 'xdj_contact_form' ) || has_shortcode( $post->post_content, 'xdj_quote_form' );
}

/*
 * No emoji polyfill: modern browsers render emoji natively, and the inline detection script in
 * <head> plus wp-emoji-release.min.js only cost time on every page (CR-01 LCP budget).
 */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );

/**
 * Archive query tweaks for the grid layouts.
 *
 * - Destinations and regions: every destination, ordered north to south (menu_order).
 * - Post archives and search: 9 posts per page (3 x 3 grid); search covers posts and destinations.
 *
 * @param WP_Query $query Current query.
 * @return void
 */
function xdj_child_archive_queries( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	if ( $query->is_post_type_archive( 'destination' ) || $query->is_tax( 'region' ) ) {
		$query->set( 'posts_per_page', 12 );
		$query->set(
			'orderby',
			array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			)
		);
		return;
	}

	if ( $query->is_search() ) {
		$query->set( 'post_type', array( 'post', 'destination' ) );
		$query->set( 'posts_per_page', 9 );
		return;
	}

	if ( $query->is_home() || $query->is_category() || $query->is_tag() || $query->is_author() ) {
		$query->set( 'posts_per_page', 9 );
	}
}
add_action( 'pre_get_posts', 'xdj_child_archive_queries' );

/**
 * Favicon (T14): the X mark from design/favicon.svg, with a 32 px PNG for browsers without SVG
 * icons and a 180 px square PNG for iOS home screens. Skipped when a Site Icon is set in the
 * Customizer, so WordPress prints that one instead (no duplicates).
 *
 * @return void
 */
function xdj_child_favicon() {
	if ( has_site_icon() ) {
		return;
	}

	$base = get_stylesheet_directory_uri() . '/assets/icons/';

	$svg = (string) file_get_contents( get_stylesheet_directory() . '/assets/icons/favicon.svg' );
	printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_attr( 'data:image/svg+xml,' . rawurlencode( $svg ) ) );
	printf( '<link rel="icon" href="%s" type="image/png" sizes="32x32">' . "\n", esc_url( $base . 'favicon-32.png' ) );
	printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( $base . 'apple-touch-icon.png' ) );
}
add_action( 'wp_head', 'xdj_child_favicon', 5 );
