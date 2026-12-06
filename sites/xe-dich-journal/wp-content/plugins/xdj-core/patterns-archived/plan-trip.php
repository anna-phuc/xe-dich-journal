<?php
/**
 * Pattern content of xdj/plan-trip (loaded only when the block editor asks for it, see includes/section-patterns.php).
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

echo xdj_core_pattern_plan_trip(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- block markup built from escaped parts.
