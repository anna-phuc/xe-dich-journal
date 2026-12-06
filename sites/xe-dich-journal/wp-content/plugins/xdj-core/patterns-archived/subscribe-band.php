<?php
/**
 * Pattern content of xdj/subscribe-band (loaded only when the block editor asks for it, see includes/section-patterns.php).
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

echo xdj_core_pattern_subscribe_band( xdj_core_seed_attachment( 'img-subscribe-ha-long' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- block markup built from escaped parts.
