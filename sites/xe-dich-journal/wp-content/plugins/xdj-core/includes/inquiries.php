<?php
/**
 * Inquiries (CR-01): private records created by the contact, newsletter and quote forms.
 *
 * - Post type `xdj_inquiry`: not public, no REST, no sitemap, cannot be created by hand.
 * - Meta `xdj_inquiry_type` = contact | quote | newsletter, plus `xdj_inquiry_*` fields per form.
 * - Admin: Type/Name/Email/Destination/Date columns, a Type filter and a read-only details box.
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Inquiry types and their admin labels.
 *
 * @return array<string,string>
 */
function xdj_core_inquiry_types() {
	return array(
		'contact'    => __( 'Contact', 'xdj' ),
		'quote'      => __( 'Quote', 'xdj' ),
		'newsletter' => __( 'Newsletter', 'xdj' ),
	);
}

/**
 * Capabilities of `xdj_inquiry`: personal data, so every primitive capability maps to
 * `manage_options` (only administrators see the Inquiries menu, the list and the details).
 * Meta caps (edit/read/delete one inquiry) are mapped by core onto these through map_meta_cap.
 * Nobody can create an inquiry by hand; they come from the site forms only.
 *
 * @return array<string,string>
 */
function xdj_core_inquiry_caps() {
	$admin = 'manage_options';

	return array(
		'edit_posts'             => $admin,
		'edit_others_posts'      => $admin,
		'edit_private_posts'     => $admin,
		'edit_published_posts'   => $admin,
		'publish_posts'          => $admin,
		'read_private_posts'     => $admin,
		'delete_posts'           => $admin,
		'delete_private_posts'   => $admin,
		'delete_published_posts' => $admin,
		'delete_others_posts'    => $admin,
		'create_posts'           => 'do_not_allow',
	);
}

/**
 * Register the `xdj_inquiry` post type.
 *
 * @return void
 */
function xdj_core_register_inquiry_type() {
	register_post_type(
		'xdj_inquiry',
		array(
			'labels'              => array(
				'name'               => __( 'Inquiries', 'xdj' ),
				'singular_name'      => __( 'Inquiry', 'xdj' ),
				'menu_name'          => __( 'Inquiries', 'xdj' ),
				'all_items'          => __( 'All inquiries', 'xdj' ),
				'edit_item'          => __( 'Inquiry details', 'xdj' ),
				'view_item'          => __( 'View inquiry', 'xdj' ),
				'search_items'       => __( 'Search inquiries', 'xdj' ),
				'not_found'          => __( 'No inquiries yet.', 'xdj' ),
				'not_found_in_trash' => __( 'No inquiries in the trash.', 'xdj' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_nav_menus'   => false,
			'show_in_admin_bar'   => false,
			'show_in_rest'        => false,
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'menu_position'       => 26,
			'menu_icon'           => 'dashicons-email-alt',
			'supports'            => false,
			'capability_type'     => array( 'xdj_inquiry', 'xdj_inquiries' ),
			'capabilities'        => xdj_core_inquiry_caps(),
			'map_meta_cap'        => true,
		)
	);
}
add_action( 'init', 'xdj_core_register_inquiry_type' );

/**
 * Keep inquiries out of the core sitemap (belt and braces: the type is not public anyway).
 *
 * @param array $post_types Post types in the sitemap.
 * @return array
 */
function xdj_core_inquiry_sitemap( $post_types ) {
	unset( $post_types['xdj_inquiry'] );
	return $post_types;
}
add_filter( 'wp_sitemaps_post_types', 'xdj_core_inquiry_sitemap' );

/**
 * CR-02: a new inquiry is private data and changes no public page, so it must not empty the
 * WP Super Cache (with "clear cache on post edit" every saved private post would wipe it).
 * Filter `wp_super_cache_clear_post_cache` is only applied when WP Super Cache is active.
 *
 * @param bool    $clear Whether WP Super Cache may clear the cache for this post.
 * @param WP_Post $post  Post being saved.
 * @return bool
 */
function xdj_core_inquiry_keep_page_cache( $clear, $post ) {
	if ( $post instanceof WP_Post && 'xdj_inquiry' === $post->post_type ) {
		return false;
	}
	return $clear;
}
add_filter( 'wp_super_cache_clear_post_cache', 'xdj_core_inquiry_keep_page_cache', 10, 2 );

/**
 * Human labels of every stored field, in display order.
 *
 * @return array<string,string> Meta suffix => label.
 */
function xdj_core_inquiry_fields() {
	return array(
		'type'           => __( 'Type', 'xdj' ),
		'ref'            => __( 'Reference', 'xdj' ),
		'name'           => __( 'Name', 'xdj' ),
		'email'          => __( 'Email', 'xdj' ),
		'phone'          => __( 'Phone', 'xdj' ),
		'topic'          => __( 'Topic', 'xdj' ),
		'message'        => __( 'Message', 'xdj' ),
		'destination_id' => __( 'Destination', 'xdj' ),
		'start_date'     => __( 'Start date', 'xdj' ),
		'days'           => __( 'Trip length (days)', 'xdj' ),
		'adults'         => __( 'Adults', 'xdj' ),
		'children'       => __( 'Children', 'xdj' ),
		'budget'         => __( 'Budget per person', 'xdj' ),
		'interests'      => __( 'Interests', 'xdj' ),
		'notes'          => __( 'Notes', 'xdj' ),
		'estimate'       => __( 'Estimate (USD)', 'xdj' ),
		'consent'        => __( 'Consent given', 'xdj' ),
		'source'         => __( 'Sent from', 'xdj' ),
		'no_js'          => __( 'Sent without JavaScript (no time check)', 'xdj' ),
	);
}

/**
 * Create one private inquiry and store its fields as `xdj_inquiry_<key>` meta.
 *
 * @param string $type   contact|quote|newsletter.
 * @param string $title  Admin title.
 * @param array  $fields Field values (already sanitized), keyed like xdj_core_inquiry_fields().
 * @return int Post ID, 0 on failure.
 */
function xdj_core_create_inquiry( $type, $title, $fields ) {
	$id = wp_insert_post(
		array(
			'post_type'      => 'xdj_inquiry',
			'post_status'    => 'private',
			'post_title'     => $title,
			'post_author'    => 0,
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
		),
		true
	);
	if ( is_wp_error( $id ) || ! $id ) {
		return 0;
	}

	update_post_meta( $id, 'xdj_inquiry_type', $type );
	// CR-03: sent without the time-trap stamp (JavaScript off) – flag it for the owner.
	if ( function_exists( 'xdj_core_form_no_js' ) && xdj_core_form_no_js() ) {
		$fields['no_js'] = '1';
	}
	foreach ( $fields as $key => $value ) {
		if ( '' === $value || array() === $value || null === $value ) {
			continue;
		}
		update_post_meta( $id, 'xdj_inquiry_' . sanitize_key( $key ), $value );
	}

	return (int) $id;
}

/**
 * Display value of one stored field (plain text, escaped by the caller).
 *
 * @param int    $post_id Inquiry ID.
 * @param string $key     Field key.
 * @return string
 */
function xdj_core_inquiry_value( $post_id, $key ) {
	$value = get_post_meta( $post_id, 'xdj_inquiry_' . $key, true );

	switch ( $key ) {
		case 'type':
			$types = xdj_core_inquiry_types();
			return isset( $types[ $value ] ) ? $types[ $value ] : (string) $value;
		case 'destination_id':
			return $value ? get_the_title( (int) $value ) : '';
		case 'interests':
			return is_array( $value ) ? implode( ', ', array_map( 'strval', $value ) ) : (string) $value;
		case 'estimate':
			return $value ? '$' . number_format_i18n( (float) $value ) : '';
		case 'consent':
			return $value ? wp_date( 'Y-m-d H:i', (int) $value ) : '';
		case 'no_js':
			return $value ? __( 'yes', 'xdj' ) : '';
		default:
			return is_scalar( $value ) ? (string) $value : '';
	}
}

/**
 * Admin list columns.
 *
 * @param array $columns Columns.
 * @return array
 */
function xdj_core_inquiry_columns( $columns ) {
	return array(
		'cb'              => isset( $columns['cb'] ) ? $columns['cb'] : '<input type="checkbox" />',
		'title'           => __( 'Inquiry', 'xdj' ),
		'xdj_type'        => __( 'Type', 'xdj' ),
		'xdj_name'        => __( 'Name', 'xdj' ),
		'xdj_email'       => __( 'Email', 'xdj' ),
		'xdj_destination' => __( 'Destination', 'xdj' ),
		'date'            => __( 'Date', 'xdj' ),
	);
}
add_filter( 'manage_xdj_inquiry_posts_columns', 'xdj_core_inquiry_columns' );

/**
 * Admin list cells.
 *
 * @param string $column  Column key.
 * @param int    $post_id Inquiry ID.
 * @return void
 */
function xdj_core_inquiry_column( $column, $post_id ) {
	$map = array(
		'xdj_type'        => 'type',
		'xdj_name'        => 'name',
		'xdj_email'       => 'email',
		'xdj_destination' => 'destination_id',
	);
	if ( ! isset( $map[ $column ] ) ) {
		return;
	}

	$value = xdj_core_inquiry_value( $post_id, $map[ $column ] );
	if ( 'xdj_email' === $column && is_email( $value ) ) {
		printf( '<a href="%s">%s</a>', esc_url( 'mailto:' . $value ), esc_html( $value ) );
		return;
	}
	echo '' === $value ? '&mdash;' : esc_html( $value );
}
add_action( 'manage_xdj_inquiry_posts_custom_column', 'xdj_core_inquiry_column', 10, 2 );

/**
 * "All types" filter above the admin list.
 *
 * @param string $post_type Current post type.
 * @return void
 */
function xdj_core_inquiry_type_filter( $post_type ) {
	if ( 'xdj_inquiry' !== $post_type ) {
		return;
	}
	$current = isset( $_GET['xdj_type'] ) ? sanitize_key( wp_unslash( $_GET['xdj_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.
	?>
	<label class="screen-reader-text" for="xdj-type-filter"><?php esc_html_e( 'Filter by type', 'xdj' ); ?></label>
	<select name="xdj_type" id="xdj-type-filter">
		<option value=""><?php esc_html_e( 'All types', 'xdj' ); ?></option>
		<?php foreach ( xdj_core_inquiry_types() as $key => $label ) : ?>
			<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $current, $key ); ?>><?php echo esc_html( $label ); ?></option>
		<?php endforeach; ?>
	</select>
	<?php
}
add_action( 'restrict_manage_posts', 'xdj_core_inquiry_type_filter' );

/**
 * Apply the Type filter to the admin list query.
 *
 * @param WP_Query $query Query.
 * @return void
 */
function xdj_core_inquiry_filter_query( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || 'xdj_inquiry' !== $query->get( 'post_type' ) ) {
		return;
	}
	$type = isset( $_GET['xdj_type'] ) ? sanitize_key( wp_unslash( $_GET['xdj_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.
	if ( isset( xdj_core_inquiry_types()[ $type ] ) ) {
		$query->set( 'meta_key', 'xdj_inquiry_type' );
		$query->set( 'meta_value', $type );
	}
}
add_action( 'pre_get_posts', 'xdj_core_inquiry_filter_query' );

/**
 * Read-only details box on the inquiry screen.
 *
 * @return void
 */
function xdj_core_inquiry_meta_box() {
	add_meta_box( 'xdj-inquiry-details', __( 'Inquiry details', 'xdj' ), 'xdj_core_inquiry_meta_box_render', 'xdj_inquiry', 'normal', 'high' );
}
add_action( 'add_meta_boxes_xdj_inquiry', 'xdj_core_inquiry_meta_box' );

/**
 * Render the details box (every value escaped, nothing editable).
 *
 * @param WP_Post $post Inquiry.
 * @return void
 */
function xdj_core_inquiry_meta_box_render( $post ) {
	echo '<table class="widefat striped"><tbody>';
	foreach ( xdj_core_inquiry_fields() as $key => $label ) {
		$value = xdj_core_inquiry_value( $post->ID, $key );
		if ( '' === $value ) {
			continue;
		}
		printf(
			'<tr><th scope="row" style="width:12em">%s</th><td>%s</td></tr>',
			esc_html( $label ),
			nl2br( esc_html( $value ) )
		);
	}
	echo '</tbody></table>';
	echo '<p class="description">' . esc_html__( 'Submitted through the site form. These details are read-only.', 'xdj' ) . '</p>';
}
