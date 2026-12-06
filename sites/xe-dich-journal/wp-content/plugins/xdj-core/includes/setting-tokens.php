<?php
/**
 * Inline "value from Site settings" tokens in block content (orchestrator R3, minor-fix brief A5).
 *
 * In any paragraph, heading or list item, the toolbar button "Insert value from Site settings" inserts a value of
 * Settings → Xê Dịch Journal (the reply times) as an inline token:
 *
 *   <span class="xdj-token" data-xdj-token="contact_reply">within a week</span>
 *
 * - Editor: the token shows the current value (never a raw shortcode), on a light background with the hint
 *   "Updates automatically from Site settings". The value inside the stored token is refreshed whenever a post is
 *   loaded into the editor (REST, edit context), so editors never see an outdated value.
 * - Front: render_block replaces the whole token by the current, escaped value on every page view (same HTML as the
 *   former shortcodes [xdj_quote_reply] / [xdj_contact_reply], which still work). Saving Settings empties the
 *   WP Super Cache page cache (includes/settings.php), so every page shows the new value at once.
 * - xdj_core_shortcodes_to_tokens() converts old shortcode content; seed/seed.php runs it once per post.
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'render_block', 'xdj_core_render_setting_tokens', 10, 2 );
add_action( 'enqueue_block_editor_assets', 'xdj_core_setting_tokens_editor_script' );
add_action( 'enqueue_block_assets', 'xdj_core_setting_tokens_editor_style' );
add_action( 'init', 'xdj_core_setting_tokens_rest_hooks', 20 );

/**
 * Settings that can be inserted as a token: key of xdj_site_settings => label shown in the toolbar menu.
 *
 * @return array<string,string>
 */
function xdj_core_setting_tokens() {
	$tokens = array(
		'contact_reply' => __( 'Contact reply time', 'xdj' ),
		'quote_reply'   => __( 'Trip quote reply time', 'xdj' ),
	);
	/**
	 * Filters the settings offered as inline tokens (string values of xdj_site_settings only).
	 *
	 * @param array<string,string> $tokens Key => label.
	 */
	return (array) apply_filters( 'xdj_core_setting_tokens', $tokens );
}

/**
 * Current plain-text value of a token, null for unknown keys.
 *
 * @param string $key Setting key.
 * @return string|null
 */
function xdj_core_setting_token_value( $key ) {
	if ( ! is_string( $key ) || ! array_key_exists( $key, xdj_core_setting_tokens() ) ) {
		return null;
	}
	$value = xdj_core_setting( $key );
	return is_scalar( $value ) ? trim( (string) $value ) : '';
}

/**
 * Token markup as stored in post content (value escaped).
 *
 * @param string $key Setting key.
 * @return string '' for unknown keys.
 */
function xdj_core_setting_token_markup( $key ) {
	$value = xdj_core_setting_token_value( $key );
	if ( null === $value ) {
		return '';
	}
	return '<span class="xdj-token" data-xdj-token="' . esc_attr( $key ) . '">' . esc_html( $value ) . '</span>';
}

/**
 * Apply a callback to every token of a HTML string.
 *
 * @param string   $html     HTML.
 * @param callable $callback Receives the setting key and the whole token, returns the replacement.
 * @return string
 */
function xdj_core_replace_setting_tokens( $html, $callback ) {
	if ( ! is_string( $html ) || ! str_contains( $html, 'data-xdj-token' ) ) {
		return $html;
	}
	return (string) preg_replace_callback(
		'#<span\b[^>]*\bdata-xdj-token="([a-z0-9_]+)"[^>]*>.*?</span>#s',
		static function ( $m ) use ( $callback ) {
			return (string) call_user_func( $callback, $m[1], $m[0] );
		},
		$html
	);
}

/**
 * Front: the token becomes the current value (escaped), exactly what the shortcode printed.
 *
 * @param string $content Block HTML.
 * @param array  $block   Block.
 * @return string
 */
function xdj_core_render_setting_tokens( $content, $block ) {
	unset( $block );
	return xdj_core_replace_setting_tokens(
		$content,
		static function ( $key, $token ) {
			$value = xdj_core_setting_token_value( $key );
			return null === $value ? $token : esc_html( $value );
		}
	);
}

/**
 * Stored tokens with the current value inside (unknown keys untouched).
 *
 * @param string $content Post content.
 * @return string
 */
function xdj_core_refresh_setting_tokens( $content ) {
	return xdj_core_replace_setting_tokens(
		$content,
		static function ( $key, $token ) {
			$markup = xdj_core_setting_token_markup( $key );
			return '' === $markup ? $token : $markup;
		}
	);
}

/**
 * Convert old content: the value shortcodes [xdj_contact_reply] / [xdj_quote_reply] become tokens, and a Shortcode
 * block holding only [xdj_contact_form] / [xdj_newsletter_form] / [xdj_quote_form] becomes the matching block.
 *
 * @param string $content Post content.
 * @return string Same string when there is nothing to convert.
 */
function xdj_core_shortcodes_to_tokens( $content ) {
	if ( ! is_string( $content ) || ! str_contains( $content, '[xdj_' ) ) {
		return $content;
	}
	$forms   = array(
		'xdj_contact_form'    => 'xdj/contact-form',
		'xdj_newsletter_form' => 'xdj/newsletter-form',
		'xdj_quote_form'      => 'xdj/quote-form',
	);
	$content = (string) preg_replace_callback(
		'#<!-- wp:shortcode -->\s*\[(xdj_[a-z_]+)\]\s*<!-- /wp:shortcode -->#',
		static function ( $m ) use ( $forms ) {
			return isset( $forms[ $m[1] ] ) ? '<!-- wp:' . $forms[ $m[1] ] . ' /-->' : $m[0];
		},
		$content
	);
	foreach ( array_keys( xdj_core_setting_tokens() ) as $key ) {
		$content = str_replace( '[xdj_' . $key . ']', xdj_core_setting_token_markup( $key ), $content );
	}
	return $content;
}

/**
 * Refresh the token values in the raw content the block editor loads (post, page, destination, synced patterns).
 *
 * @return void
 */
function xdj_core_setting_tokens_rest_hooks() {
	foreach ( array( 'post', 'page', 'destination', 'wp_block' ) as $post_type ) {
		add_filter( 'rest_prepare_' . $post_type, 'xdj_core_setting_tokens_rest_content', 10, 3 );
	}
}

/**
 * REST (edit context): tokens in content.raw carry the current value.
 *
 * @param WP_REST_Response $response Response.
 * @param WP_Post          $post     Post.
 * @param WP_REST_Request  $request  Request.
 * @return WP_REST_Response
 */
function xdj_core_setting_tokens_rest_content( $response, $post, $request ) {
	unset( $post );
	if ( ! $response instanceof WP_REST_Response || 'edit' !== $request['context'] ) {
		return $response;
	}
	$data = $response->get_data();
	if ( isset( $data['content']['raw'] ) && is_string( $data['content']['raw'] ) && str_contains( $data['content']['raw'], 'data-xdj-token' ) ) {
		$data['content']['raw'] = xdj_core_refresh_setting_tokens( $data['content']['raw'] );
		$response->set_data( $data );
	}
	return $response;
}

/**
 * Editor script of the inline format, with the current values.
 *
 * @return void
 */
function xdj_core_setting_tokens_editor_script() {
	$file   = 'assets/js/setting-tokens.js';
	$tokens = array();
	foreach ( xdj_core_setting_tokens() as $key => $label ) {
		$tokens[] = array(
			'key'   => (string) $key,
			'label' => (string) $label,
			'text'  => (string) xdj_core_setting_token_value( $key ),
		);
	}
	wp_enqueue_script(
		'xdj-core-setting-tokens',
		plugins_url( $file, XDJ_CORE_FILE ),
		array( 'wp-rich-text', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		XDJ_CORE_VERSION . '.' . (string) filemtime( XDJ_CORE_DIR . $file ),
		true
	);
	$data = array(
		'tokens'      => $tokens,
		'settingsUrl' => current_user_can( 'manage_options' ) ? xdj_core_settings_url( 'forms' ) : '',
	);
	wp_add_inline_script( 'xdj-core-setting-tokens', 'window.xdjSettingTokens = ' . wp_json_encode( $data ) . ';', 'before' );
	wp_set_script_translations( 'xdj-core-setting-tokens', 'xdj', XDJ_CORE_DIR . 'languages' );
}

/**
 * Editor canvas only (the iframe gets enqueue_block_assets): light background and hover hint of the tokens.
 *
 * @return void
 */
function xdj_core_setting_tokens_editor_style() {
	if ( ! is_admin() ) {
		return;
	}
	$file = 'assets/css/setting-tokens-editor.css';
	wp_enqueue_style( 'xdj-core-setting-tokens', plugins_url( $file, XDJ_CORE_FILE ), array(), XDJ_CORE_VERSION . '.' . (string) filemtime( XDJ_CORE_DIR . $file ) );
	$hint = str_replace( array( '\\', '"', '<', '>', "\n" ), '', __( 'Updates automatically from Site settings', 'xdj' ) );
	wp_add_inline_style( 'xdj-core-setting-tokens', '.xdj-token:hover::after{content:"' . $hint . '";}' );
}
