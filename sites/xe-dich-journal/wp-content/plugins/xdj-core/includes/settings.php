<?php
/**
 * Settings → Xê Dịch Journal: every text the site prints outside post content, in one option.
 *
 * Option `xdj_site_settings` (one array), grouped on the screen:
 * - Footer: about text, demo notice (required), the two column headings (BE-XDJ-01, BE-XDJ-09);
 * - Destinations page: heading (H1, breadcrumb, document title), intro, meta description (BE-XDJ-01, -09);
 * - Subscribe band: heading, text, background photo – read by the block xdj/subscribe-band (A5);
 * - "Plan this trip": eyebrow, heading, text, steps, small print – read by the block xdj/plan-trip (A5);
 * - Forms: reply-time promises, thank-you messages, contact topics, quote budgets and interests (BE-XDJ-07).
 * Defaults are exactly the strings that were hard-coded, so nothing changes until someone saves.
 *
 * The section blocks that are shared by the whole site (Subscribe band, "Plan this trip") have no text of their own:
 * their sidebar links here. Texts that belong to one page (home hero labels, section headings) are block attributes,
 * edited on the canvas.
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

const XDJ_CORE_SETTINGS = 'xdj_site_settings';

add_action( 'init', 'xdj_core_register_site_settings' );
add_action( 'init', 'xdj_core_maybe_migrate_settings', 20 );
add_action( 'admin_menu', 'xdj_core_settings_menu' );
add_action( 'admin_init', 'xdj_core_settings_fields' );
add_action( 'admin_enqueue_scripts', 'xdj_core_settings_assets' );
add_action( 'update_option_' . XDJ_CORE_SETTINGS, 'xdj_core_settings_flush_page_cache' );
add_filter( 'plugin_action_links_' . plugin_basename( XDJ_CORE_FILE ), 'xdj_core_settings_action_link' );

/**
 * Defaults (the strings the templates and patterns printed before the settings existed).
 *
 * @return array<string,mixed>
 */
function xdj_core_settings_defaults() {
	return array(
		'footer_about'         => __( 'A minimalist travel magazine for curious visitors exploring Vietnam, one slow story at a time.', 'xdj' ),
		'footer_demo'          => __( 'Portfolio demo website – not a real business', 'xdj' ),
		'footer_explore_title' => __( 'Explore', 'xdj' ),
		'footer_project_title' => __( 'Project', 'xdj' ),
		'destinations_title'   => __( 'Destinations', 'xdj' ),
		'destinations_intro'   => __( 'Places we know well, with the best time to go, what a day costs and how to get around.', 'xdj' ),
		'destinations_meta'    => __( 'Destinations in Vietnam and nearby, with the best time to go, what a day costs and how to get around.', 'xdj' ),
		'band_heading'         => __( 'One good story a week', 'xdj' ),
		'band_text'            => __( 'Slow-travel notes from Vietnam and its neighbours, every Sunday. No spam, ever.', 'xdj' ),
		'band_image'           => 0,
		'plan_eyebrow'         => __( 'Free, no obligation', 'xdj' ),
		'plan_heading'         => __( 'Plan this trip – request a free quote', 'xdj' ),
		'plan_text'            => __( 'Tell us when you would like to visit {destination} and who is coming. A local expert will put together a route and a price for you.', 'xdj' ),
		'plan_steps'           => array(
			__( 'Send the form – it takes about two minutes.', 'xdj' ),
			__( 'Get a reference number straight away.', 'xdj' ),
			__( 'Receive a tailored plan and price {reply_time}.', 'xdj' ),
		),
		'plan_hint'            => __( 'A quote is not a booking and nothing is paid on this site.', 'xdj' ),
		'quote_reply'          => __( 'within two working days', 'xdj' ),
		'contact_reply'        => __( 'within a week', 'xdj' ),
		'contact_thanks'       => __( 'Thank you – your message has been sent.', 'xdj' ),
		'quote_thanks'         => __( 'Thank you – your quote request is in.', 'xdj' ),
		'newsletter_thanks'    => __( "You're on the list. Thank you for subscribing!", 'xdj' ),
		'contact_topics'       => array(
			'general'     => __( 'General question', 'xdj' ),
			'story-idea'  => __( 'Story idea', 'xdj' ),
			'partnership' => __( 'Partnership', 'xdj' ),
			'trip'        => __( 'Trip question', 'xdj' ),
		),
		'quote_budgets'        => array(
			'under-500' => __( 'Under $500', 'xdj' ),
			'500-1000'  => __( '$500–1,000', 'xdj' ),
			'1000-2000' => __( '$1,000–2,000', 'xdj' ),
			'2000-plus' => __( '$2,000+', 'xdj' ),
		),
		'quote_interests'      => array(
			'food'    => __( 'Food', 'xdj' ),
			'culture' => __( 'Culture & history', 'xdj' ),
			'nature'  => __( 'Nature & trekking', 'xdj' ),
			'beaches' => __( 'Beaches', 'xdj' ),
			'slow'    => __( 'Slow travel', 'xdj' ),
		),
	);
}

/**
 * Current settings (saved values over the defaults; get_option() is cached by WordPress).
 *
 * @return array<string,mixed>
 */
function xdj_core_settings() {
	$saved = get_option( XDJ_CORE_SETTINGS, array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), xdj_core_settings_defaults() );
}

/**
 * One setting.
 *
 * @param string $key Key.
 * @return mixed '' for unknown keys.
 */
function xdj_core_setting( $key ) {
	$all = xdj_core_settings();
	return $all[ $key ] ?? '';
}

/**
 * Inline HTML allowed in the longer texts (links, bold, italic).
 *
 * @return array<string,array<string,bool>>
 */
function xdj_core_inline_html() {
	return array(
		'a'      => array( 'href' => true ),
		'strong' => array(),
		'em'     => array(),
	);
}

/**
 * Replace the placeholders of the "Plan this trip" texts: {destination} and {reply_time} (both escaped).
 *
 * @param string $html           Text (inline HTML already allowed by wp_kses()).
 * @param int    $destination_id Destination (0 = "this destination").
 * @return string
 */
function xdj_core_fill_placeholders( $html, $destination_id = 0 ) {
	return strtr(
		$html,
		array(
			'{destination}' => $destination_id ? esc_html( get_the_title( $destination_id ) ) : esc_html__( 'this destination', 'xdj' ),
			'{reply_time}'  => esc_html( (string) xdj_core_setting( 'quote_reply' ) ),
		)
	);
}

/**
 * Register the option (on init: the admin page and WP-CLI share the same sanitizing).
 *
 * @return void
 */
function xdj_core_register_site_settings() {
	register_setting(
		'xdj_core_settings',
		XDJ_CORE_SETTINGS,
		array(
			'type'              => 'array',
			'description'       => __( 'Xê Dịch Journal footer, destinations page, shared sections and form texts.', 'xdj' ),
			'sanitize_callback' => 'xdj_core_sanitize_settings',
			'show_in_rest'      => false,
			'default'           => array(),
		)
	);
}

/**
 * Settings → Xê Dịch Journal.
 *
 * @return void
 */
function xdj_core_settings_menu() {
	add_options_page( __( 'Xê Dịch Journal settings', 'xdj' ), __( 'Xê Dịch Journal', 'xdj' ), 'manage_options', 'xdj-settings', 'xdj_core_settings_page' );
}

/**
 * URL of the settings screen, optionally at a section (#xdj-sec-band, #xdj-sec-plan, …).
 *
 * @param string $section Section slug ('' = top).
 * @return string
 */
function xdj_core_settings_url( $section = '' ) {
	return admin_url( 'options-general.php?page=xdj-settings' ) . ( '' !== $section ? '#xdj-sec-' . $section : '' );
}

/**
 * "Settings" link on the Plugins screen.
 *
 * @param string[] $links Links.
 * @return string[]
 */
function xdj_core_settings_action_link( $links ) {
	array_unshift( $links, '<a href="' . esc_url( xdj_core_settings_url() ) . '">' . esc_html__( 'Settings', 'xdj' ) . '</a>' );
	return $links;
}

/**
 * Sections: slug => [title, description].
 *
 * @return array<string,array{0:string,1:string}>
 */
function xdj_core_settings_sections() {
	return array(
		'footer'       => array( __( 'Footer', 'xdj' ), __( 'Shown at the bottom of every page. The links of the two columns are the menus in Appearance → Menus.', 'xdj' ) ),
		'destinations' => array( __( 'Destinations page', 'xdj' ), __( 'The list of all destinations at /destinations/.', 'xdj' ) ),
		'band'         => array( __( 'Subscribe band', 'xdj' ), __( 'Used by every "Subscribe band" block (on the home page and wherever an editor adds it).', 'xdj' ) ),
		'plan'         => array( __( '"Plan this trip" section', 'xdj' ), __( 'Shown under every destination and by every "Plan this trip" block. {destination} is replaced by the name of the destination, {reply_time} by the quote reply time below.', 'xdj' ) ),
		'forms'        => array( __( 'Forms', 'xdj' ), __( 'Business texts of the contact, quote and newsletter forms. Field labels and error messages are part of the interface and are translated with the files in languages/.', 'xdj' ) ),
	);
}

/**
 * Field list: key => [label, type, hint, section, required].
 * Types: text (one line), html (textarea, links/bold/italic), plain (textarea, no HTML), lines (one item per line), image.
 *
 * @return array<string,array{0:string,1:string,2:string,3:string,4:bool}>
 */
function xdj_core_settings_schema() {
	return array(
		'footer_about'         => array( __( 'Footer about text', 'xdj' ), 'html', __( 'Under the logo in the footer of every page. Links, bold and italic are allowed.', 'xdj' ), 'footer', false ),
		'footer_demo'          => array( __( 'Footer demo notice', 'xdj' ), 'text', __( 'Required on every page of this portfolio site; it cannot be left empty.', 'xdj' ), 'footer', true ),
		'footer_explore_title' => array( __( 'Heading of the first menu column', 'xdj' ), 'text', __( 'Above the Primary menu in the footer.', 'xdj' ), 'footer', true ),
		'footer_project_title' => array( __( 'Heading of the second menu column', 'xdj' ), 'text', __( 'Above the Footer menu.', 'xdj' ), 'footer', true ),
		'destinations_title'   => array( __( 'Destinations page heading', 'xdj' ), 'text', __( 'The H1 of /destinations/, also used in the breadcrumb and the browser tab title.', 'xdj' ), 'destinations', true ),
		'destinations_intro'   => array( __( 'Destinations page intro', 'xdj' ), 'html', __( 'Paragraph under the heading of /destinations/.', 'xdj' ), 'destinations', false ),
		'destinations_meta'    => array( __( 'Destinations page meta description', 'xdj' ), 'plain', __( 'Shown by search engines for /destinations/ (about 150 characters).', 'xdj' ), 'destinations', false ),
		'band_heading'         => array( __( 'Heading', 'xdj' ), 'text', __( 'Leave empty to hide it.', 'xdj' ), 'band', false ),
		'band_text'            => array( __( 'Text', 'xdj' ), 'html', __( 'Leave empty to hide it.', 'xdj' ), 'band', false ),
		'band_image'           => array( __( 'Background photo', 'xdj' ), 'image', __( 'A wide landscape photo (about 1400 × 700 px). It is darkened behind the text. No photo = plain dark band.', 'xdj' ), 'band', false ),
		'plan_eyebrow'         => array( __( 'Small line above the heading', 'xdj' ), 'text', __( 'Leave empty to hide it.', 'xdj' ), 'plan', false ),
		'plan_heading'         => array( __( 'Heading', 'xdj' ), 'text', '', 'plan', false ),
		'plan_text'            => array( __( 'Text', 'xdj' ), 'html', __( 'You can use {destination} and {reply_time}.', 'xdj' ), 'plan', false ),
		'plan_steps'           => array( __( 'Steps', 'xdj' ), 'lines', __( 'One step per line (up to 8). You can use {destination} and {reply_time}.', 'xdj' ), 'plan', false ),
		'plan_hint'            => array( __( 'Small print', 'xdj' ), 'text', __( 'Leave empty to hide it.', 'xdj' ), 'plan', false ),
		'quote_reply'          => array( __( 'Quote reply time', 'xdj' ), 'text', __( 'Ends the sentence "A local expert will reply …" after a quote request; {reply_time} above; in content use [xdj_quote_reply].', 'xdj' ), 'forms', true ),
		'contact_reply'        => array( __( 'Contact reply time', 'xdj' ), 'text', __( 'Ends the sentence "We usually reply …" after a contact message; in content use [xdj_contact_reply].', 'xdj' ), 'forms', true ),
		'contact_thanks'       => array( __( 'Contact form: thank-you message', 'xdj' ), 'text', __( 'Shown after a message is sent, followed by "We usually reply …".', 'xdj' ), 'forms', true ),
		'contact_topics'       => array( __( 'Contact form: topics', 'xdj' ), 'lines', __( 'One topic per line (up to 12). The first one is preselected.', 'xdj' ), 'forms', true ),
		'quote_thanks'         => array( __( 'Quote form: thank-you message', 'xdj' ), 'text', __( 'Shown after a quote request, followed by the reference number and "A local expert will reply …".', 'xdj' ), 'forms', true ),
		'quote_budgets'        => array( __( 'Quote form: budgets per person', 'xdj' ), 'lines', __( 'One choice per line (up to 12). "No preference" is always offered first.', 'xdj' ), 'forms', true ),
		'quote_interests'      => array( __( 'Quote form: interests', 'xdj' ), 'lines', __( 'One choice per line (up to 12).', 'xdj' ), 'forms', true ),
		'newsletter_thanks'    => array( __( 'Newsletter: thank-you message', 'xdj' ), 'text', __( 'Shown after someone subscribes.', 'xdj' ), 'forms', true ),
	);
}

/**
 * Register the sections and fields.
 *
 * @return void
 */
function xdj_core_settings_fields() {
	foreach ( xdj_core_settings_sections() as $slug => $section ) {
		add_settings_section(
			'xdj-sec-' . $slug,
			$section[0],
			static function () use ( $section ) {
				echo '<p>' . esc_html( $section[1] ) . '</p>';
			},
			'xdj-settings',
			array(
				'before_section' => '<div id="xdj-sec-' . esc_attr( $slug ) . '" class="xdj-settings-section">',
				'after_section'  => '</div>',
			)
		);
	}
	foreach ( xdj_core_settings_schema() as $key => $field ) {
		add_settings_field(
			'xdj-set-' . $key,
			$field[0],
			'xdj_core_settings_field',
			'xdj-settings',
			'xdj-sec-' . $field[3],
			array(
				'key'       => $key,
				'type'      => $field[1],
				'hint'      => $field[2],
				'label_for' => 'xdj-set-' . $key,
			)
		);
	}
}

/**
 * Media picker script on the settings screen only.
 *
 * @param string $hook Admin page hook.
 * @return void
 */
function xdj_core_settings_assets( $hook ) {
	if ( 'settings_page_xdj-settings' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	$file = XDJ_CORE_DIR . 'assets/js/settings.js';
	wp_enqueue_script( 'xdj-core-settings', plugins_url( 'assets/js/settings.js', XDJ_CORE_FILE ), array( 'jquery', 'media-editor', 'wp-i18n' ), XDJ_CORE_VERSION . '.' . ( file_exists( $file ) ? (string) filemtime( $file ) : '0' ), true );
	wp_set_script_translations( 'xdj-core-settings', 'xdj', XDJ_CORE_DIR . 'languages' );
}

/**
 * Render one field.
 *
 * @param array{key:string,type:string,hint:string} $args Field.
 * @return void
 */
function xdj_core_settings_field( $args ) {
	$key   = $args['key'];
	$value = xdj_core_setting( $key );
	$name  = XDJ_CORE_SETTINGS . '[' . $key . ']';
	$id    = 'xdj-set-' . $key;

	switch ( $args['type'] ) {
		case 'html':
		case 'plain':
			printf( '<textarea id="%1$s" name="%2$s" rows="3" class="large-text">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( (string) $value ) );
			break;
		case 'lines':
			$lines = is_array( $value ) ? implode( "\n", array_map( 'strval', $value ) ) : '';
			printf( '<textarea id="%1$s" name="%2$s" rows="5" class="large-text">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $lines ) );
			break;
		case 'image':
			$image_id = (int) $value;
			$preview  = $image_id ? wp_get_attachment_image( $image_id, 'medium', false, array( 'style' => 'max-width:300px;height:auto;display:block;margin-bottom:8px' ) ) : '';
			printf( '<input type="hidden" id="%1$s" name="%2$s" value="%3$s">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $image_id ) );
			echo '<div class="xdj-media-preview" data-for="' . esc_attr( $id ) . '">' . wp_kses_post( $preview ) . '</div>';
			printf(
				'<button type="button" class="button xdj-media-pick" data-for="%1$s">%2$s</button> <button type="button" class="button-link xdj-media-clear" data-for="%1$s"%3$s>%4$s</button>',
				esc_attr( $id ),
				esc_html__( 'Choose photo', 'xdj' ),
				$image_id ? '' : ' hidden',
				esc_html__( 'Remove photo', 'xdj' )
			);
			break;
		default:
			printf( '<input type="text" id="%1$s" name="%2$s" value="%3$s" class="regular-text">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ) );
	}
	if ( '' !== $args['hint'] ) {
		echo '<p class="description">' . esc_html( $args['hint'] ) . '</p>';
	}
}

/**
 * Settings page.
 *
 * @return void
 */
function xdj_core_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Xê Dịch Journal settings', 'xdj' ); ?></h1>
		<p><?php esc_html_e( 'Home page sections are blocks in Pages → Home: click a text on the page to change it. The Subscribe band and "Plan this trip" are shared by the whole site, so their texts are edited here.', 'xdj' ); ?></p>
		<form action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" method="post">
			<?php
			settings_fields( 'xdj_core_settings' );
			do_settings_sections( 'xdj-settings' );
			submit_button();
			?>
		</form>
	</div>
	<?php
}

/**
 * Report an invalid value (admin screen only).
 *
 * @param string $key     Field key.
 * @param string $message Message.
 * @return void
 */
function xdj_core_settings_error( $key, $message ) {
	if ( function_exists( 'add_settings_error' ) ) {
		add_settings_error( XDJ_CORE_SETTINGS, 'xdj-set-' . $key, $message );
	}
}

/**
 * A list from a textarea (one item per line) → key => label. Keys of unchanged labels are kept (forms and saved
 * inquiries use them); new labels get a slug.
 *
 * @param string               $text  Submitted text.
 * @param array<string,string> $old   Current list.
 * @param int                  $limit Most items.
 * @return array<string,string>
 */
function xdj_core_sanitize_lines( $text, $old, $limit ) {
	$by_label = array_flip( array_map( 'strval', $old ) );
	$out      = array();
	foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $line ) {
		$label = mb_substr( trim( sanitize_text_field( $line ) ), 0, 80 );
		if ( '' === $label || in_array( $label, $out, true ) ) {
			continue;
		}
		$key = $by_label[ $label ] ?? sanitize_title( $label );
		if ( '' === $key || isset( $out[ $key ] ) ) {
			$key = 'item-' . ( count( $out ) + 1 );
		}
		$out[ (string) $key ] = $label;
		if ( count( $out ) >= $limit ) {
			break;
		}
	}
	return $out;
}

/**
 * Sanitize callback: each value by its type; invalid or empty required values keep the saved one.
 *
 * @param mixed $input Submitted value.
 * @return array
 */
function xdj_core_sanitize_settings( $input ) {
	$old = xdj_core_settings();
	if ( ! is_array( $input ) ) {
		return $old;
	}
	$out = $old;

	foreach ( xdj_core_settings_schema() as $key => $field ) {
		if ( ! array_key_exists( $key, $input ) ) {
			continue;
		}
		$raw   = $input[ $key ];
		$type  = $field[1];
		$value = null;

		if ( 'image' === $type ) {
			$id = is_scalar( $raw ) ? absint( $raw ) : 0;
			if ( 0 === $id || wp_attachment_is_image( $id ) ) {
				$out[ $key ] = $id;
			} else {
				xdj_core_settings_error( $key, __( 'Please choose an image from the Media Library.', 'xdj' ) );
			}
			continue;
		}
		if ( ! is_string( $raw ) ) {
			continue;
		}
		switch ( $type ) {
			case 'html':
				$value = trim( wp_kses( mb_substr( $raw, 0, 600 ), xdj_core_inline_html() ) );
				break;
			case 'plain':
				$value = mb_substr( sanitize_textarea_field( $raw ), 0, 300 );
				break;
			case 'lines':
				$old_list = is_array( $old[ $key ] ) ? $old[ $key ] : array();
				$value    = xdj_core_sanitize_lines( $raw, $old_list, 'plan_steps' === $key ? 8 : 12 );
				if ( 'plan_steps' === $key ) {
					$value = array_values( $value );
				}
				break;
			default:
				$value = mb_substr( trim( sanitize_text_field( $raw ) ), 0, 160 );
		}
		if ( $field[4] && ( '' === $value || array() === $value ) ) {
			/* translators: %s: field label. */
			xdj_core_settings_error( $key, sprintf( __( '"%s" cannot be empty. The previous text was kept.', 'xdj' ), $field[0] ) );
			continue;
		}
		$out[ $key ] = $value;
	}

	return array_intersect_key( $out, xdj_core_settings_defaults() );
}

/**
 * The footer, the destination pages and the shared blocks show these values: empty the WP Super Cache page cache
 * after a save.
 *
 * @return void
 */
function xdj_core_settings_flush_page_cache() {
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
}

/**
 * Plain text of the first block of a type in a block tree, or null.
 *
 * @param array  $blocks     Parsed blocks.
 * @param string $name       Block name.
 * @param string $class_name Required class in attrs.className ('' = none, '-' = must have no class).
 * @return array|null The block.
 */
function xdj_core_find_block( $blocks, $name, $class_name = '' ) {
	foreach ( $blocks as $block ) {
		$classes = isset( $block['attrs']['className'] ) && is_string( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';
		if ( $name === $block['blockName'] && ( '' === $class_name || ( '-' === $class_name ? '' === $classes : in_array( $class_name, explode( ' ', $classes ), true ) ) ) ) {
			return $block;
		}
		$found = empty( $block['innerBlocks'] ) ? null : xdj_core_find_block( $block['innerBlocks'], $name, $class_name );
		if ( $found ) {
			return $found;
		}
	}
	return null;
}

/**
 * Inner HTML of a block's first element (e.g. the text of <p>…</p>), shortcodes of the old patterns as placeholders.
 *
 * @param array|null $block Block.
 * @return string|null
 */
function xdj_core_block_inner_text( $block ) {
	if ( ! $block || ! preg_match( '#^\s*<(\w+)[^>]*>(.*)</\1>\s*$#s', (string) $block['innerHTML'], $m ) ) {
		return null;
	}
	$text = trim( wp_kses( $m[2], xdj_core_inline_html() ) );
	return strtr(
		$text,
		array(
			'[xdj_destination_name]' => '{destination}',
			'[xdj_quote_reply]'      => '{reply_time}',
		)
	);
}

/**
 * Values of the former synced patterns "Subscribe band" and "Plan this trip" (QC-BACKEND round 1), so an
 * administrator's edits there move into the settings. Only keys that are not stored yet are returned.
 *
 * @param array $stored Stored option.
 * @return array<string,mixed>
 */
function xdj_core_settings_from_patterns( $stored ) {
	$found = array();
	$band  = get_page_by_path( 'subscribe-band', OBJECT, 'wp_block' );
	if ( $band ) {
		$blocks              = parse_blocks( $band->post_content );
		$image               = xdj_core_find_block( $blocks, 'core/image' );
		$found              += array_filter(
			array(
				'band_heading' => xdj_core_block_inner_text( xdj_core_find_block( $blocks, 'core/heading' ) ),
				'band_text'    => xdj_core_block_inner_text( xdj_core_find_block( $blocks, 'core/paragraph', '-' ) ),
			),
			'is_string'
		);
		$found['band_image'] = $image && ! empty( $image['attrs']['id'] ) ? absint( $image['attrs']['id'] ) : 0;
	}
	$plan_id = isset( $stored['quote_block'] ) ? absint( $stored['quote_block'] ) : 0;
	$plan    = $plan_id && 'wp_block' === get_post_type( $plan_id ) ? get_post( $plan_id ) : get_page_by_path( 'plan-this-trip', OBJECT, 'wp_block' );
	if ( $plan ) {
		$blocks = parse_blocks( $plan->post_content );
		$found += array_filter(
			array(
				'plan_eyebrow' => xdj_core_block_inner_text( xdj_core_find_block( $blocks, 'core/paragraph', 'xdj-eyebrow' ) ),
				'plan_heading' => xdj_core_block_inner_text( xdj_core_find_block( $blocks, 'core/heading' ) ),
				'plan_text'    => xdj_core_block_inner_text( xdj_core_find_block( $blocks, 'core/paragraph', '-' ) ),
				'plan_hint'    => xdj_core_block_inner_text( xdj_core_find_block( $blocks, 'core/paragraph', 'xdj-hint' ) ),
			),
			'is_string'
		);
		$list   = xdj_core_find_block( $blocks, 'core/list' );
		if ( $list && ! empty( $list['innerBlocks'] ) ) {
			$found['plan_steps'] = array_values( array_filter( array_map( 'xdj_core_block_inner_text', $list['innerBlocks'] ), 'is_string' ) );
		}
	}
	return array_diff_key( $found, $stored );
}

/**
 * One-time move to xdj-core 0.5.0: settings that did not exist yet are filled from the former synced patterns
 * (never overwriting a stored value). Runs once per plugin version; the seed runs it too.
 *
 * @param bool $force Run even when the stored version is current.
 * @return bool Whether the option changed.
 */
function xdj_core_maybe_migrate_settings( $force = false ) {
	if ( ! $force && version_compare( (string) get_option( 'xdj_core_settings_version', '0' ), XDJ_CORE_VERSION, '>=' ) ) {
		return false;
	}
	$stored  = get_option( XDJ_CORE_SETTINGS, false );
	$changed = false;
	if ( is_array( $stored ) ) {
		$add = xdj_core_settings_from_patterns( $stored );
		if ( $add ) {
			// Only the new keys are added (already sanitized above); the form's sanitize callback would fill every
			// missing key with its default, so it is bypassed for this one write.
			remove_filter( 'sanitize_option_' . XDJ_CORE_SETTINGS, 'xdj_core_sanitize_settings' );
			$changed = update_option( XDJ_CORE_SETTINGS, $stored + $add );
			add_filter( 'sanitize_option_' . XDJ_CORE_SETTINGS, 'xdj_core_sanitize_settings' );
		}
	}
	update_option( 'xdj_core_settings_version', XDJ_CORE_VERSION, false );
	return $changed;
}
