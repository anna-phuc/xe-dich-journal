<?php
/**
 * Content seed for Xê Dịch Journal, run by seed/seed.sh through `wp eval-file`.
 *
 *   wp eval-file seed/seed.php base    <content-dir> [update]   authors, categories, tags
 *   wp eval-file seed/seed.php content <content-dir> [update]   destinations, posts, pages, menus, reading settings
 *
 * Idempotent: every seeded item carries the meta `xdj_seed_key` (users: matched by login, terms: by slug)
 * and is only created when missing. With `update`, items that already carry their seed key are refreshed
 * from the text files. Nothing is ever deleted; items in the trash are left alone.
 *
 * @package Xdj_Seed
 */

if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_CLI' ) ) {
	exit;
}

$xdj_seed_phase  = isset( $args[0] ) ? $args[0] : '';
$xdj_seed_dir    = isset( $args[1] ) ? rtrim( $args[1], '/' ) : '';
$xdj_seed_update = in_array( 'update', $args, true );

if ( ! in_array( $xdj_seed_phase, array( 'base', 'content' ), true ) || ! is_dir( $xdj_seed_dir ) ) {
	WP_CLI::error( 'Usage: wp eval-file seed.php <base|content> <content-dir> [update]' );
}

$xdj_seed_site = json_decode( (string) file_get_contents( $xdj_seed_dir . '/site.json' ), true );
if ( ! is_array( $xdj_seed_site ) ) {
	WP_CLI::error( 'content/site.json is missing or invalid.' );
}

/**
 * Count one seed action and/or return the totals. (`wp eval-file` runs this file inside a
 * function, so a static is used instead of a global.)
 *
 * @param string $action created|updated|skipped, or '' to only read.
 * @return array<string,int>
 */
function xdj_seed_count( $action = '' ) {
	static $counts = array(
		'created' => 0,
		'updated' => 0,
		'skipped' => 0,
	);
	if ( '' !== $action ) {
		++$counts[ $action ];
	}
	return $counts;
}

/**
 * Read a Markdown file with a simple `key: value` front matter.
 *
 * @param string $file Path.
 * @return array{0: array<string,string>, 1: string} Meta and block markup.
 */
function xdj_seed_read( $file ) {
	$raw = str_replace( "\r", '', (string) file_get_contents( $file ) );
	if ( ! preg_match( '/\A---\n(.*?)\n---\n(.*)\z/s', $raw, $m ) ) {
		WP_CLI::error( "No front matter in $file" );
	}

	$meta = array();
	foreach ( explode( "\n", $m[1] ) as $line ) {
		if ( '' === trim( $line ) || false === strpos( $line, ':' ) ) {
			continue;
		}
		list( $key, $value ) = explode( ':', $line, 2 );
		$meta[ trim( $key ) ] = trim( $value );
	}

	$blocks = xdj_seed_blocks( $m[2] );

	// T09 / A5: `{{trip-info-box}}` on its own line becomes the block xdj/trip-info-box (one xdj/trip-fact child
	// per fact), filled from the front matter (`trip_box: Label = value | Label = value`, optional `trip_note:`).
	if ( false !== strpos( $blocks, '{{trip-info-box}}' ) ) {
		if ( empty( $meta['trip_box'] ) ) {
			WP_CLI::error( "$file uses {{trip-info-box}} but trip_box is empty." );
		}
		$facts = array();
		foreach ( explode( '|', $meta['trip_box'] ) as $pair ) {
			list( $label, $value ) = array_map( 'trim', explode( '=', $pair, 2 ) + array( '', '' ) );
			if ( '' !== $label && '' !== $value ) {
				$facts[ $label ] = $value;
			}
		}
		$note   = isset( $meta['trip_note'] ) ? $meta['trip_note'] : '';
		$blocks = str_replace( '{{trip-info-box}}', xdj_seed_trip_info_box( $facts, $note ), $blocks );
	}

	// The round-1 placeholders {{pattern:…}} / {{block:…}} (block patterns, synced patterns) are retired (A5).
	if ( preg_match( '/\{\{(pattern|block):[a-z-]+\}\}/', $blocks ) ) {
		WP_CLI::error( "$file: {{pattern:…}} / {{block:…}} are no longer supported – write the xdj/… block comment instead." );
	}

	return array( $meta, $blocks );
}

/**
 * Block markup of xdj/trip-info-box with one xdj/trip-fact per fact (values escaped as the round-1 pattern did, so
 * the page prints the same characters). The saved HTML is the same as the blocks' save() in the editor, so the
 * blocks are valid there and the text is part of the post content.
 *
 * @param array<string,string> $facts Label => value (plain text).
 * @param string               $note  Small print (plain text, may be empty).
 * @return string
 */
function xdj_seed_trip_info_box( $facts, $note ) {
	$title   = esc_html__( 'Trip at a glance', 'xdj' );
	$inner   = array();
	$content = array( '<aside class="wp-block-xdj-trip-info-box wp-block-group xdj-trip-box"><h2 class="wp-block-heading xdj-trip-box__title">' . $title . '</h2><ul class="wp-block-list xdj-trip-box__list">' );
	foreach ( $facts as $label => $value ) {
		$label     = esc_html( $label );
		$value     = esc_html( $value );
		$html      = '<li><strong>' . $label . ':</strong> ' . $value . '</li>';
		$inner[]   = array(
			'blockName'    => 'xdj/trip-fact',
			'attrs'        => array(
				'label' => $label,
				'value' => $value,
			),
			'innerBlocks'  => array(),
			'innerHTML'    => $html,
			'innerContent' => array( $html ),
		);
		$content[] = null;
	}
	$attrs = array( 'title' => $title );
	$end   = '</ul>';
	if ( '' !== $note ) {
		$attrs['note'] = esc_html( $note );
		$end          .= '<p class="xdj-trip-box__note">' . $attrs['note'] . '</p>';
	}
	$content[] = $end . '</aside>';

	return serialize_block(
		array(
			'blockName'    => 'xdj/trip-info-box',
			'attrs'        => $attrs,
			'innerBlocks'  => $inner,
			'innerHTML'    => implode( '', array_filter( $content ) ),
			'innerContent' => $content,
		)
	);
}

/**
 * Inline Markdown: escape, then **bold** and [links](/path/).
 *
 * @param string $text Raw text.
 * @return string HTML.
 */
function xdj_seed_inline( $text ) {
	$text = htmlspecialchars( $text, ENT_NOQUOTES, 'UTF-8' );
	$text = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text );

	// {{setting:contact_reply}}: inline token "value from Site settings" (xdj-core includes/setting-tokens.php).
	$text = preg_replace_callback(
		'/\{\{setting:([a-z_]+)\}\}/',
		function ( $m ) {
			$markup = xdj_core_setting_token_markup( $m[1] );
			if ( '' === $markup ) {
				WP_CLI::error( "Unknown setting token {{setting:{$m[1]}}}." );
			}
			return $markup;
		},
		$text
	);

	return preg_replace_callback(
		'/\[([^\]]+)\]\(([^)\s]+)\)/',
		function ( $m ) {
			$url = 0 === strpos( $m[2], '/' ) ? home_url( $m[2] ) : $m[2];
			return '<a href="' . esc_url( $url ) . '">' . $m[1] . '</a>';
		},
		$text
	);
}

/**
 * Convert the Markdown subset used in seed/content (## / ### headings, "- " lists,
 * "> " quotes, paragraphs) to Gutenberg block markup.
 *
 * @param string $md Markdown.
 * @return string Block markup.
 */
function xdj_seed_blocks( $md ) {
	$out = array();

	foreach ( preg_split( "/\n\s*\n/", trim( $md ) ) as $chunk ) {
		$lines = explode( "\n", trim( $chunk ) );

		// Placeholder replaced in xdj_seed_read(): {{trip-info-box}} (T09; the old {{pattern:…}} / {{block:…}} are
		// kept as text here so xdj_seed_read() can stop with a clear message).
		if ( 1 === count( $lines ) && preg_match( '/^\{\{(trip-info-box|pattern:[a-z-]+|block:[a-z-]+)\}\}$/', trim( $lines[0] ) ) ) {
			$out[] = trim( $lines[0] );
			continue;
		}

		// A5: a self-closing block comment on its own line (the site's dynamic blocks), e.g. <!-- wp:xdj/home-hero /-->.
		if ( 1 === count( $lines ) && preg_match( '#^<!-- wp:[a-z0-9-]+/[a-z0-9-]+( \{.*\})? /-->$#', trim( $lines[0] ) ) ) {
			$out[] = trim( $lines[0] );
			continue;
		}

		// A shortcode on its own line becomes a Shortcode block, e.g. [xdj_contact_form] (CR-01.1).
		if ( 1 === count( $lines ) && preg_match( '/^\[xdj_[a-z_]+\]$/', $lines[0] ) ) {
			$out[] = "<!-- wp:shortcode -->\n" . $lines[0] . "\n<!-- /wp:shortcode -->";
			continue;
		}

		if ( 1 === count( $lines ) && preg_match( '/^(#{2,3}) (.+)$/', $lines[0], $h ) ) {
			$level = strlen( $h[1] );
			$attrs = 2 === $level ? '' : ' {"level":' . $level . '}';
			$out[] = "<!-- wp:heading$attrs -->\n<h$level class=\"wp-block-heading\">" . xdj_seed_inline( $h[2] ) . "</h$level>\n<!-- /wp:heading -->";
			continue;
		}

		if ( ! array_filter( $lines, fn( $l ) => 0 !== strpos( $l, '- ' ) ) ) {
			$items = array_map( fn( $l ) => "<!-- wp:list-item -->\n<li>" . xdj_seed_inline( substr( $l, 2 ) ) . "</li>\n<!-- /wp:list-item -->", $lines );
			$out[] = "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . implode( "\n\n", $items ) . "</ul>\n<!-- /wp:list -->";
			continue;
		}

		if ( ! array_filter( $lines, fn( $l ) => 0 !== strpos( $l, '> ' ) ) ) {
			$text  = implode( ' ', array_map( fn( $l ) => substr( $l, 2 ), $lines ) );
			$out[] = "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\"><!-- wp:paragraph -->\n<p>" . xdj_seed_inline( $text ) . "</p>\n<!-- /wp:paragraph --></blockquote>\n<!-- /wp:quote -->";
			continue;
		}

		$out[] = "<!-- wp:paragraph -->\n<p>" . xdj_seed_inline( implode( ' ', array_map( 'trim', $lines ) ) ) . "</p>\n<!-- /wp:paragraph -->";
	}

	return implode( "\n\n", $out );
}

/**
 * Find a seeded post by its seed key (any status, trash included).
 *
 * @param string $key       Seed key.
 * @param string $post_type Post type.
 * @return int Post ID or 0.
 */
function xdj_seed_find( $key, $post_type ) {
	$ids = get_posts(
		array(
			'post_type'        => $post_type,
			'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future', 'inherit', 'trash' ),
			'meta_key'         => 'xdj_seed_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_key -- one-off seed lookup.
			'meta_value'       => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_value -- one-off seed lookup.
			'fields'           => 'ids',
			'posts_per_page'   => 1,
			'no_found_rows'    => true,
			'suppress_filters' => true,
		)
	);

	return $ids ? (int) $ids[0] : 0;
}

/**
 * User ID from a login, or stop.
 *
 * @param string $login Login.
 * @return int
 */
function xdj_seed_user( $login ) {
	$user = get_user_by( 'login', $login );
	if ( ! $user ) {
		WP_CLI::error( "Author $login not found – run the base phase first." );
	}
	return (int) $user->ID;
}

/**
 * Term ID from a slug, or stop.
 *
 * @param string $slug     Term slug.
 * @param string $taxonomy Taxonomy.
 * @return int
 */
function xdj_seed_term( $slug, $taxonomy ) {
	$term = get_term_by( 'slug', $slug, $taxonomy );
	if ( ! $term ) {
		WP_CLI::error( "Term $taxonomy/$slug not found." );
	}
	return (int) $term->term_id;
}

/**
 * Seeded attachment ID for an image file name (without extension), 0 when missing.
 *
 * @param string $name Image name.
 * @return int
 */
function xdj_seed_image( $name ) {
	return '' === $name ? 0 : xdj_seed_find( 'img-' . $name, 'attachment' );
}

/**
 * Create or (in update mode) refresh one seeded post.
 *
 * @param string $key     Seed key.
 * @param array  $postarr wp_insert_post() arguments (post_type, post_name required).
 * @param bool   $update  Refresh existing seeded items.
 * @param bool   $adopt   Adopt an unseeded item with the same slug (WordPress default pages only).
 * @param int    $rev     Content revision from the front matter (`rev:`, default 1). A seeded item whose
 *                        stored `xdj_seed_rev` is lower is refreshed once, even without update mode.
 * @return array{0:int,1:string} Post ID and action (created|updated|skipped).
 */
function xdj_seed_upsert( $key, $postarr, $update, $adopt = false, $rev = 1 ) {
	$id = xdj_seed_find( $key, $postarr['post_type'] );

	if ( $id && 'trash' === get_post_status( $id ) ) {
		WP_CLI::warning( "$key (#$id) is in the trash – left alone." );
		xdj_seed_count( 'skipped' );
		return array( $id, 'skipped' );
	}

	$stored_rev = $id ? max( 1, (int) get_post_meta( $id, 'xdj_seed_rev', true ) ) : 0;
	if ( $id && ! $update && $rev <= $stored_rev ) {
		xdj_seed_count( 'skipped' );
		return array( $id, 'skipped' );
	}

	// A new `rev:` only replaces content the seed wrote itself: when the content was edited in wp-admin since the
	// last seed write (md5 differs from xdj_seed_hash), the item is left alone (forced update mode still refreshes).
	$stored_hash = $id ? (string) get_post_meta( $id, 'xdj_seed_hash', true ) : '';
	if ( $id && ! $update && '' !== $stored_hash && md5( (string) get_post_field( 'post_content', $id, 'raw' ) ) !== $stored_hash ) {
		WP_CLI::warning( "$key (#$id) was edited in wp-admin since the last seed – rev $rev not applied (run with XDJ_SEED_UPDATE=1 to overwrite)." );
		xdj_seed_count( 'skipped' );
		return array( $id, 'skipped' );
	}

	if ( ! $id ) {
		$existing = get_page_by_path( $postarr['post_name'], OBJECT, $postarr['post_type'] );
		if ( $existing && ! $adopt ) {
			WP_CLI::warning( "{$postarr['post_type']} '{$postarr['post_name']}' (#{$existing->ID}) exists without a seed key – not touched." );
			xdj_seed_count( 'skipped' );
			return array( (int) $existing->ID, 'skipped' );
		}
		if ( $existing ) {
			$id = (int) $existing->ID;
		}
	}

	if ( $id ) {
		$postarr['ID'] = $id;
		$result        = wp_update_post( wp_slash( $postarr ), true );
		$action        = 'updated';
	} else {
		$result = wp_insert_post( wp_slash( $postarr ), true );
		$action = 'created';
	}

	if ( is_wp_error( $result ) ) {
		WP_CLI::error( "$key: " . $result->get_error_message() );
	}

	update_post_meta( (int) $result, 'xdj_seed_key', $key );
	update_post_meta( (int) $result, 'xdj_seed_rev', max( 1, (int) $rev ) );
	update_post_meta( (int) $result, 'xdj_seed_hash', md5( (string) get_post_field( 'post_content', (int) $result, 'raw' ) ) );
	xdj_seed_count( $action );
	WP_CLI::log( "• {$postarr['post_type']} '{$postarr['post_title']}' $action (#$result)" );

	return array( (int) $result, $action );
}

/**
 * Set or clear the featured image.
 *
 * @param int    $post_id Post ID.
 * @param string $image   Image name.
 * @return void
 */
function xdj_seed_thumbnail( $post_id, $image ) {
	$att = xdj_seed_image( $image );
	if ( $att ) {
		set_post_thumbnail( $post_id, $att );
	} elseif ( '' !== $image ) {
		WP_CLI::warning( "Image $image not imported yet (post #$post_id)." );
	}
}

/* -------------------------------------------------------------------------
 * Phase "base": authors, categories, tags.
 * ---------------------------------------------------------------------- */
if ( 'base' === $xdj_seed_phase ) {
	foreach ( $xdj_seed_site['authors'] as $xdj_author ) {
		$xdj_fields = array(
			'first_name'   => $xdj_author['first_name'],
			'last_name'    => $xdj_author['last_name'],
			'display_name' => $xdj_author['display_name'],
			'nickname'     => $xdj_author['display_name'],
			'description'  => $xdj_author['description'],
		);
		$xdj_user   = get_user_by( 'login', $xdj_author['login'] );

		if ( ! $xdj_user ) {
			$xdj_uid = wp_insert_user(
				$xdj_fields + array(
					'user_login' => $xdj_author['login'],
					'user_email' => $xdj_author['email'],
					'user_pass'  => wp_generate_password( 32, true, true ),
					'role'       => 'author',
				)
			);
			if ( is_wp_error( $xdj_uid ) ) {
				WP_CLI::error( $xdj_uid->get_error_message() );
			}
			xdj_seed_count( 'created' );
			WP_CLI::log( "• author {$xdj_author['login']} created (#$xdj_uid)" );
		} elseif ( $xdj_seed_update ) {
			wp_update_user( $xdj_fields + array( 'ID' => $xdj_user->ID ) );
			xdj_seed_count( 'updated' );
		} else {
			xdj_seed_count( 'skipped' );
		}
	}

	$xdj_terms = array();
	foreach ( $xdj_seed_site['categories'] as $xdj_t ) {
		$xdj_terms[] = array( 'category', $xdj_t );
	}
	foreach ( $xdj_seed_site['tags'] as $xdj_t ) {
		$xdj_terms[] = array( 'post_tag', $xdj_t );
	}

	foreach ( $xdj_terms as list( $xdj_tax, $xdj_t ) ) {
		$xdj_desc     = isset( $xdj_t['description'] ) ? $xdj_t['description'] : '';
		$xdj_existing = get_term_by( 'slug', $xdj_t['slug'], $xdj_tax );
		if ( ! $xdj_existing ) {
			$xdj_res = wp_insert_term(
				$xdj_t['name'],
				$xdj_tax,
				array(
					'slug'        => $xdj_t['slug'],
					'description' => $xdj_desc,
				)
			);
			if ( is_wp_error( $xdj_res ) ) {
				WP_CLI::error( $xdj_res->get_error_message() );
			}
			xdj_seed_count( 'created' );
			WP_CLI::log( "• $xdj_tax '{$xdj_t['name']}' created (#{$xdj_res['term_id']})" );
		} elseif ( $xdj_seed_update ) {
			wp_update_term(
				$xdj_existing->term_id,
				$xdj_tax,
				array(
					'name'        => $xdj_t['name'],
					'description' => $xdj_desc,
				)
			);
			xdj_seed_count( 'updated' );
		} else {
			xdj_seed_count( 'skipped' );
		}
	}
}

/* -------------------------------------------------------------------------
 * Phase "content": destinations, posts, pages, reading settings, menus.
 * ---------------------------------------------------------------------- */
if ( 'content' === $xdj_seed_phase ) {
	// Destinations.
	foreach ( glob( $xdj_seed_dir . '/destinations/*.md' ) as $xdj_file ) {
		list( $xdj_m, $xdj_body ) = xdj_seed_read( $xdj_file );
		list( $xdj_id, $xdj_act ) = xdj_seed_upsert(
			$xdj_m['key'],
			array(
				'post_type'    => 'destination',
				'post_status'  => 'publish',
				'post_title'   => $xdj_m['title'],
				'post_name'    => $xdj_m['slug'],
				'post_excerpt' => $xdj_m['excerpt'],
				'post_content' => $xdj_body,
				'post_author'  => xdj_seed_user( $xdj_m['author'] ),
				'menu_order'   => (int) $xdj_m['order'],
			),
			$xdj_seed_update
		);
		if ( 'skipped' === $xdj_act ) {
			continue;
		}
		wp_set_object_terms( $xdj_id, array( xdj_seed_term( $xdj_m['region'], 'region' ) ), 'region' );
		update_post_meta( $xdj_id, 'xdj_best_time', $xdj_m['best_time'] );
		update_post_meta( $xdj_id, 'xdj_cost_per_day', (int) $xdj_m['cost'] );
		update_post_meta( $xdj_id, 'xdj_getting_around', $xdj_m['getting_around'] );
		xdj_seed_thumbnail( $xdj_id, $xdj_m['image'] );
	}

	// Posts.
	foreach ( glob( $xdj_seed_dir . '/posts/*.md' ) as $xdj_file ) {
		list( $xdj_m, $xdj_body ) = xdj_seed_read( $xdj_file );
		list( $xdj_id, $xdj_act ) = xdj_seed_upsert(
			$xdj_m['key'],
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'post_title'     => $xdj_m['title'],
				'post_name'      => $xdj_m['slug'],
				'post_excerpt'   => $xdj_m['excerpt'],
				'post_content'   => $xdj_body,
				'post_author'    => xdj_seed_user( $xdj_m['author'] ),
				'post_date'      => $xdj_m['date'],
				'post_date_gmt'  => get_gmt_from_date( $xdj_m['date'] ),
				'comment_status' => 'open',
				'ping_status'    => 'closed',
			),
			$xdj_seed_update,
			false,
			isset( $xdj_m['rev'] ) ? (int) $xdj_m['rev'] : 1
		);
		if ( 'skipped' === $xdj_act ) {
			continue;
		}
		wp_set_post_terms( $xdj_id, array( xdj_seed_term( $xdj_m['category'], 'category' ) ), 'category' );
		$xdj_tag_ids = array_map( fn( $s ) => xdj_seed_term( trim( $s ), 'post_tag' ), explode( ',', $xdj_m['tags'] ) );
		wp_set_post_terms( $xdj_id, $xdj_tag_ids, 'post_tag' );
		xdj_seed_thumbnail( $xdj_id, $xdj_m['image'] );

		$xdj_dest = '' !== $xdj_m['destination'] ? xdj_seed_find( 'dest-' . $xdj_m['destination'], 'destination' ) : 0;
		if ( $xdj_dest ) {
			update_post_meta( $xdj_id, 'xdj_destination_id', $xdj_dest );
		}

		if ( '1' === $xdj_m['sticky'] ) {
			stick_post( $xdj_id );
		}
	}

	// Settings → Xê Dịch Journal: stored once with the defaults and the band photo (seed image); never overwritten.
	// The Subscribe band and "Plan this trip" texts live here since A5 (the round-1 synced patterns are retired):
	// on a site that already has the option, xdj-core fills only the missing keys from those patterns.
	if ( false === get_option( 'xdj_site_settings', false ) ) {
		add_option( 'xdj_site_settings', array_merge( xdj_core_settings_defaults(), array( 'band_image' => xdj_seed_image( 'subscribe-ha-long' ) ) ) );
		xdj_seed_count( 'created' );
		WP_CLI::log( '• option xdj_site_settings added' );
	} elseif ( xdj_core_maybe_migrate_settings( true ) ) {
		xdj_seed_count( 'updated' );
		WP_CLI::log( '• option xdj_site_settings: missing keys filled from the former synced patterns' );
	}

	// Pages (the WordPress default Privacy Policy draft is adopted instead of duplicated).
	$xdj_pages = array();
	foreach ( glob( $xdj_seed_dir . '/pages/*.md' ) as $xdj_file ) {
		list( $xdj_m, $xdj_body ) = xdj_seed_read( $xdj_file );
		list( $xdj_id )           = xdj_seed_upsert(
			$xdj_m['key'],
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'post_title'     => $xdj_m['title'],
				'post_name'      => $xdj_m['slug'],
				'post_excerpt'   => $xdj_m['excerpt'],
				'post_content'   => $xdj_body,
				'post_author'    => xdj_seed_user( $xdj_m['author'] ),
				'menu_order'     => (int) $xdj_m['order'],
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			),
			$xdj_seed_update,
			'privacy-policy' === $xdj_m['slug'],
			isset( $xdj_m['rev'] ) ? (int) $xdj_m['rev'] : 1
		);
		$xdj_pages[ $xdj_m['slug'] ] = $xdj_id;
	}

	// CR-01.1: the Contact page carries the contact form (block xdj/contact-form since A5, or the shortcode). Only
	// added when missing (e.g. the page was edited by hand); existing content is kept as it is.
	if ( ! empty( $xdj_pages['contact'] ) ) {
		$xdj_contact = get_post( $xdj_pages['contact'] );
		if ( $xdj_contact && ! has_block( 'xdj/contact-form', $xdj_contact ) && ! has_shortcode( $xdj_contact->post_content, 'xdj_contact_form' ) ) {
			wp_update_post(
				wp_slash(
					array(
						'ID'           => $xdj_contact->ID,
						'post_content' => rtrim( $xdj_contact->post_content ) . "\n\n<!-- wp:xdj/contact-form /-->",
					)
				)
			);
			xdj_seed_count( 'updated' );
			WP_CLI::log( "• page 'Contact' (#{$xdj_contact->ID}): contact form block added" );
		}
	}

	// R3: shortcodes left in block content ([xdj_contact_reply] showed as raw code on the editor canvas) become inline
	// tokens "value from Site settings" / site blocks (xdj_core_shortcodes_to_tokens()). Only post_content is changed;
	// when the content was the seed's own (xdj_seed_hash matched), the hash follows so later `rev:` bumps still apply.
	// Idempotent: a second run finds no `[xdj_` left. Other shortcodes (no token/block equivalent) are reported only.
	$xdj_sc_ids = get_posts(
		array(
			'post_type'        => array( 'post', 'page', 'destination' ),
			'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			's'                => '[xdj_',
			'search_columns'   => array( 'post_content' ),
			'fields'           => 'ids',
			'posts_per_page'   => -1,
			'suppress_filters' => true,
		)
	);
	foreach ( $xdj_sc_ids as $xdj_id ) {
		$xdj_old = (string) get_post_field( 'post_content', $xdj_id, 'raw' );
		$xdj_new = xdj_core_shortcodes_to_tokens( $xdj_old );
		if ( $xdj_new !== $xdj_old ) {
			$xdj_hash_was_seed = md5( $xdj_old ) === (string) get_post_meta( $xdj_id, 'xdj_seed_hash', true );
			$xdj_result        = wp_update_post(
				wp_slash(
					array(
						'ID'           => $xdj_id,
						'post_content' => $xdj_new,
					)
				),
				true
			);
			if ( is_wp_error( $xdj_result ) ) {
				WP_CLI::error( "#$xdj_id: " . $xdj_result->get_error_message() );
			}
			if ( $xdj_hash_was_seed ) {
				update_post_meta( $xdj_id, 'xdj_seed_hash', md5( (string) get_post_field( 'post_content', $xdj_id, 'raw' ) ) );
			}
			xdj_seed_count( 'updated' );
			WP_CLI::log( '• ' . get_post_type( $xdj_id ) . " #$xdj_id: shortcodes converted to setting tokens / blocks" );
		}
		if ( str_contains( $xdj_new, '[xdj_' ) ) {
			WP_CLI::warning( "#$xdj_id still contains an [xdj_…] shortcode without a token or block equivalent – left as it is (it still works on the site)." );
		}
	}

	// A5: the round-1 synced patterns "Subscribe band" / "Plan this trip" are replaced by the blocks xdj/subscribe-band
	// and xdj/plan-trip. Once no content refers to them they are set to draft, so they leave the inserter; they are
	// NOT deleted (listed in BUILD-LOG "Waiting for the owner to approve deletion").
	foreach ( array( 'block-subscribe-band', 'block-plan-this-trip' ) as $xdj_key ) {
		$xdj_id = xdj_seed_find( $xdj_key, 'wp_block' );
		if ( ! $xdj_id || 'publish' !== get_post_status( $xdj_id ) ) {
			continue;
		}
		$xdj_refs = get_posts(
			array(
				'post_type'        => array( 'post', 'page', 'destination', 'wp_block' ),
				'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				's'                => '"ref":' . $xdj_id . '}',
				'search_columns'   => array( 'post_content' ),
				'fields'           => 'ids',
				'posts_per_page'   => 1,
				'suppress_filters' => true,
			)
		);
		if ( $xdj_refs ) {
			WP_CLI::warning( "synced pattern #$xdj_id is still used by #{$xdj_refs[0]} – left published." );
			continue;
		}
		wp_update_post(
			array(
				'ID'          => $xdj_id,
				'post_status' => 'draft',
			)
		);
		xdj_seed_count( 'updated' );
		WP_CLI::log( "• synced pattern #$xdj_id set to draft (replaced by a block, not deleted)" );
	}

	// Reading settings: static front page "Home", posts page "Stories", privacy page.
	$xdj_options = array(
		'show_on_front'               => 'page',
		'page_on_front'               => $xdj_pages['home'],
		'page_for_posts'              => $xdj_pages['stories'],
		'wp_page_for_privacy_policy'  => $xdj_pages['privacy-policy'],
	);
	foreach ( $xdj_options as $xdj_opt => $xdj_val ) {
		if ( (string) get_option( $xdj_opt ) !== (string) $xdj_val ) {
			update_option( $xdj_opt, $xdj_val );
			WP_CLI::log( "• option $xdj_opt = $xdj_val" );
		}
	}

	// Menus: created once (items are never removed or duplicated), then assigned to their locations.
	$xdj_locations = (array) get_theme_mod( 'nav_menu_locations', array() );
	foreach ( $xdj_seed_site['menus'] as $xdj_location => $xdj_menu ) {
		$xdj_obj = wp_get_nav_menu_object( $xdj_menu['name'] );
		if ( $xdj_obj ) {
			$xdj_menu_id = (int) $xdj_obj->term_id;
			xdj_seed_count( 'skipped' );
		} else {
			$xdj_menu_id = (int) wp_create_nav_menu( $xdj_menu['name'] );
			$xdj_add     = function ( $item, $parent ) use ( &$xdj_add, $xdj_menu_id, $xdj_pages ) {
				$data = array(
					'menu-item-status'    => 'publish',
					'menu-item-parent-id' => $parent,
				);
				switch ( $item['type'] ) {
					case 'page':
						$data += array(
							'menu-item-type'      => 'post_type',
							'menu-item-object'    => 'page',
							'menu-item-object-id' => $xdj_pages[ $item['slug'] ],
							'menu-item-title'     => $item['title'],
						);
						break;
					case 'category':
						$data += array(
							'menu-item-type'      => 'taxonomy',
							'menu-item-object'    => 'category',
							'menu-item-object-id' => xdj_seed_term( $item['slug'], 'category' ),
						);
						break;
					case 'archive':
						$data += array(
							'menu-item-type'   => 'post_type_archive',
							'menu-item-object' => $item['post_type'],
							'menu-item-title'  => $item['title'],
						);
						break;
					case 'feed':
						$data += array(
							'menu-item-type'  => 'custom',
							'menu-item-url'   => get_feed_link(),
							'menu-item-title' => $item['title'],
						);
						break;
				}
				$item_id = wp_update_nav_menu_item( $xdj_menu_id, 0, $data );
				if ( is_wp_error( $item_id ) ) {
					WP_CLI::error( $item_id->get_error_message() );
				}
				foreach ( isset( $item['children'] ) ? $item['children'] : array() as $child ) {
					$xdj_add( $child, (int) $item_id );
				}
			};
			foreach ( $xdj_menu['items'] as $xdj_item ) {
				$xdj_add( $xdj_item, 0 );
			}
			xdj_seed_count( 'created' );
			WP_CLI::log( "• menu '{$xdj_menu['name']}' created (#$xdj_menu_id)" );
		}
		$xdj_locations[ $xdj_location ] = $xdj_menu_id;
	}
	if ( get_theme_mod( 'nav_menu_locations' ) !== $xdj_locations ) {
		set_theme_mod( 'nav_menu_locations', $xdj_locations );
		WP_CLI::log( '• menu locations assigned' );
	}
}

$xdj_seed_totals = xdj_seed_count();
WP_CLI::success(
	sprintf(
		'%s: %d created, %d updated, %d unchanged.',
		$xdj_seed_phase,
		$xdj_seed_totals['created'],
		$xdj_seed_totals['updated'],
		$xdj_seed_totals['skipped']
	)
);
