<?php
/**
 * Site header: brand, primary menu (desktop), search and mobile menu (<details>, no JS).
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="xdj-skip" href="#main"><?php esc_html_e( 'Skip to content', 'xdj' ); ?></a>

<header class="xdj-header">
	<div class="xdj-wrap xdj-header__bar">
		<?php xdj_child_brand(); ?>

		<nav class="xdj-nav" aria-label="<?php esc_attr_e( 'Primary', 'xdj' ); ?>">
			<?php xdj_child_menu( 'primary', 'xdj-nav__list', 2, true ); ?>
		</nav>

		<div class="xdj-tools">
			<details class="xdj-drop xdj-search-drop">
				<summary class="xdj-icon-btn" aria-label="<?php esc_attr_e( 'Search', 'xdj' ); ?>">
					<?php xdj_child_icon( 'search', 'xdj-icon--open' ); ?>
					<?php xdj_child_icon( 'close', 'xdj-icon--close' ); ?>
				</summary>
				<div class="xdj-drop__panel xdj-search-panel">
					<?php get_search_form( array( 'aria_label' => __( 'Site search', 'xdj' ) ) ); ?>
				</div>
			</details>

			<details class="xdj-drop xdj-mnav">
				<summary class="xdj-icon-btn" aria-label="<?php esc_attr_e( 'Menu', 'xdj' ); ?>">
					<?php xdj_child_icon( 'menu', 'xdj-icon--open' ); ?>
					<?php xdj_child_icon( 'close', 'xdj-icon--close' ); ?>
				</summary>
				<div class="xdj-drop__panel">
					<nav aria-label="<?php esc_attr_e( 'Mobile', 'xdj' ); ?>">
						<?php xdj_child_menu( 'primary', 'xdj-mnav__list', 2 ); ?>
					</nav>
				</div>
			</details>
		</div>
	</div>
</header>
