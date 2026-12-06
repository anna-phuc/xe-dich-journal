<?php
/**
 * Xê Dịch Journal child theme bootstrap.
 *
 * Display only: templates, styles and small template helpers. Content types and
 * meta live in the xdj-core plugin so the data survives a theme switch.
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

define( 'XDJ_CHILD_VERSION', '0.4.0' );

require_once get_stylesheet_directory() . '/inc/setup.php';
require_once get_stylesheet_directory() . '/inc/performance.php';
require_once get_stylesheet_directory() . '/inc/reading-time.php';
require_once get_stylesheet_directory() . '/inc/toc.php';
require_once get_stylesheet_directory() . '/inc/related.php';
require_once get_stylesheet_directory() . '/inc/template-tags.php';
require_once get_stylesheet_directory() . '/inc/nav.php';
require_once get_stylesheet_directory() . '/inc/breadcrumbs.php';
require_once get_stylesheet_directory() . '/inc/share.php';
require_once get_stylesheet_directory() . '/inc/home-sections.php';
