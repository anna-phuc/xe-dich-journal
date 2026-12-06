<?php
/**
 * Pattern content of xdj/home-destinations (loaded only when the block editor asks for it, see includes/section-patterns.php).
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

echo xdj_core_pattern_home_destinations(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- block markup built from escaped parts.
