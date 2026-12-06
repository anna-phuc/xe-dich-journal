<?php
/**
 * Pattern content of xdj/home-latest (loaded only when the block editor asks for it, see includes/section-patterns.php).
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

echo xdj_core_pattern_home_latest(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- block markup built from escaped parts.
