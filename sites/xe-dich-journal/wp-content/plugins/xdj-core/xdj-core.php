<?php
/**
 * Plugin Name:       Xê Dịch Journal Core
 * Description:       Site data for Xê Dịch Journal: the Destination post type, the Region taxonomy, trip meta, SEO output and fields, the site's custom blocks and settings, and the contact, newsletter and quote forms (stored as private Inquiries). Kept out of the theme so content survives a theme switch.
 * Version:           0.6.0
 * Requires at least: 6.5
 * Requires PHP:      8.2
 * Author:            Xê Dịch Journal (portfolio demo)
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       xdj
 * Domain Path:       /languages
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

define( 'XDJ_CORE_VERSION', '0.6.0' );
define( 'XDJ_CORE_FILE', __FILE__ );
define( 'XDJ_CORE_DIR', plugin_dir_path( __FILE__ ) );

require_once XDJ_CORE_DIR . 'includes/post-types.php';
require_once XDJ_CORE_DIR . 'includes/meta-boxes.php';
require_once XDJ_CORE_DIR . 'includes/author-privacy.php';
require_once XDJ_CORE_DIR . 'includes/seo.php';
require_once XDJ_CORE_DIR . 'includes/comments.php';
require_once XDJ_CORE_DIR . 'includes/inquiries.php';
require_once XDJ_CORE_DIR . 'includes/forms.php';
require_once XDJ_CORE_DIR . 'includes/form-bot-guard.php';
require_once XDJ_CORE_DIR . 'includes/form-contact.php';
require_once XDJ_CORE_DIR . 'includes/form-newsletter.php';
require_once XDJ_CORE_DIR . 'includes/form-quote.php';
require_once XDJ_CORE_DIR . 'includes/static-demo.php';
require_once XDJ_CORE_DIR . 'includes/settings.php';
require_once XDJ_CORE_DIR . 'includes/shortcodes.php';
require_once XDJ_CORE_DIR . 'includes/setting-tokens.php';
require_once XDJ_CORE_DIR . 'includes/blocks.php';
require_once XDJ_CORE_DIR . 'includes/seo-fields.php';
// Block patterns (includes/patterns.php, includes/section-patterns.php, patterns/) were retired for the custom blocks
// above (QC-BACKEND Minor/Nit, A5); the files are kept, not loaded, in patterns-archived/.

/**
 * Load plugin translations.
 *
 * @return void
 */
function xdj_core_load_textdomain() {
	load_plugin_textdomain( 'xdj', false, dirname( plugin_basename( XDJ_CORE_FILE ) ) . '/languages' );
}
add_action( 'init', 'xdj_core_load_textdomain', 0 );

/**
 * On activation: register content types, then rebuild rewrite rules so
 * /destinations/ and /region/<slug>/ resolve immediately.
 *
 * @return void
 */
function xdj_core_activate() {
	xdj_core_register_post_types();
	xdj_core_register_taxonomies();
	flush_rewrite_rules();
}
register_activation_hook( XDJ_CORE_FILE, 'xdj_core_activate' );

/**
 * On deactivation: drop the custom rewrite rules (data is kept).
 *
 * @return void
 */
function xdj_core_deactivate() {
	unregister_post_type( 'destination' );
	unregister_taxonomy( 'region' );
	flush_rewrite_rules();
}
register_deactivation_hook( XDJ_CORE_FILE, 'xdj_core_deactivate' );
