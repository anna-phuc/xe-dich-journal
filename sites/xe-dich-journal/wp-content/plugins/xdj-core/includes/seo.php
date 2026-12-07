<?php
/**
 * Hand-written SEO (no SEO plugin): meta description, canonical for archives, Open Graph,
 * JSON-LD Article + BreadcrumbList, noindex for search results and a safer core sitemap.
 *
 * WordPress core already prints <title> (theme support `title-tag`), rel=canonical on singular
 * views, robots.txt, the RSS feed and /wp-sitemap.xml; this file only adds what core lacks.
 *
 * The breadcrumb trail is built once here (xdj_core_breadcrumb_trail()); the JSON-LD below and the
 * visible breadcrumb in the theme (T09, via the `xdj_breadcrumbs` hook) both read it.
 *
 * @package Xdj_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Longest meta description, in characters.
 */
const XDJ_CORE_DESCRIPTION_LENGTH = 155;

/**
 * Plain text from HTML: no tags, shortcodes or entities, single spaces.
 *
 * @param string $html HTML or text.
 * @return string
 */
function xdj_core_plain_text( $html ) {
	$text = wp_strip_all_tags( strip_shortcodes( (string) $html ) );
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

	return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
}

/**
 * Shorten text to at most $length characters on a word boundary, adding "…" when cut.
 *
 * @param string $text   Plain text.
 * @param int    $length Maximum length in characters.
 * @return string
 */
function xdj_core_truncate( $text, $length = XDJ_CORE_DESCRIPTION_LENGTH ) {
	$text = xdj_core_plain_text( $text );
	if ( mb_strlen( $text ) <= $length ) {
		return $text;
	}

	$cut   = mb_substr( $text, 0, $length - 1 );
	$space = mb_strrpos( $cut, ' ' );
	if ( false !== $space && $space > $length / 2 ) {
		$cut = mb_substr( $cut, 0, $space );
	}

	return rtrim( $cut, " \t,.;:–-" ) . '…';
}

/**
 * Summary of a post: its excerpt, or the start of its content. Nothing for protected posts.
 *
 * @param WP_Post|null $post Post.
 * @return string Plain text (not shortened).
 */
function xdj_core_post_summary( $post ) {
	if ( ! $post instanceof WP_Post || post_password_required( $post ) ) {
		return '';
	}

	$text = '' !== trim( $post->post_excerpt ) ? $post->post_excerpt : $post->post_content;

	return xdj_core_plain_text( excerpt_remove_blocks( $text ) );
}

/**
 * Meta description for the current request (one for every view, never empty).
 *
 * @return string Plain text, at most 155 characters (escape on output).
 */
function xdj_core_meta_description() {
	// The "SEO" box of the post/page/destination wins (includes/seo-fields.php, BE-XDJ-06); already ≤ 160 characters.
	$custom = function_exists( 'xdj_core_seo_field' ) ? xdj_core_seo_field( 'xdj_meta_description' ) : '';
	if ( '' !== $custom ) {
		return (string) apply_filters( 'xdj_core_meta_description', $custom );
	}

	$site = get_bloginfo( 'name' );
	$text = '';

	if ( is_singular() ) {
		$text = xdj_core_post_summary( get_queried_object() );
	} elseif ( is_home() ) {
		$page_id = (int) get_option( 'page_for_posts' );
		$text    = $page_id ? xdj_core_post_summary( get_post( $page_id ) ) : '';
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$text = xdj_core_plain_text( $term->description );
			if ( '' === $text ) {
				/* translators: 1: term name, 2: site name. */
				$text = sprintf( __( 'Stories and places filed under %1$s on %2$s.', 'xdj' ), $term->name, $site );
			}
		}
	} elseif ( is_post_type_archive( 'destination' ) ) {
		$text = (string) xdj_core_setting( 'destinations_meta' ); // Settings → Xê Dịch Journal.
	} elseif ( is_author() ) {
		$author = get_queried_object();
		if ( $author instanceof WP_User ) {
			$text = xdj_core_plain_text( $author->description );
			if ( '' === $text ) {
				/* translators: 1: author name, 2: site name. */
				$text = sprintf( __( 'Stories by %1$s on %2$s.', 'xdj' ), $author->display_name, $site );
			}
		}
	} elseif ( is_search() ) {
		/* translators: 1: search terms, 2: site name. */
		$text = sprintf( __( 'Search results for "%1$s" on %2$s.', 'xdj' ), get_search_query( false ), $site );
	} elseif ( is_404() ) {
		/* translators: %s: site name. */
		$text = sprintf( __( 'This page could not be found on %s. Search the stories or head back to the home page.', 'xdj' ), $site );
	}

	if ( '' === $text ) {
		$text = get_bloginfo( 'description' );
	}

	/**
	 * Filter the meta description (plain text) before it is shortened.
	 *
	 * @param string $text Description.
	 */
	$text = (string) apply_filters( 'xdj_core_meta_description', $text );

	return xdj_core_truncate( $text );
}

/**
 * Canonical URL of the current view: core's for singular views, built here for archives,
 * empty for search results and 404 pages.
 *
 * @return string
 */
function xdj_core_canonical_url() {
	if ( is_singular() ) {
		return (string) wp_get_canonical_url();
	}

	$url = '';
	if ( is_front_page() ) {
		$url = home_url( '/' );
	} elseif ( is_home() ) {
		$page_id = (int) get_option( 'page_for_posts' );
		$url     = $page_id ? (string) get_permalink( $page_id ) : home_url( '/' );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$link = get_term_link( get_queried_object() );
		$url  = is_wp_error( $link ) ? '' : $link;
	} elseif ( is_post_type_archive() ) {
		$post_type = get_query_var( 'post_type' );
		$post_type = is_array( $post_type ) ? (string) reset( $post_type ) : (string) $post_type;
		$url       = (string) get_post_type_archive_link( $post_type );
	} elseif ( is_author() ) {
		$url = get_author_posts_url( get_queried_object_id() );
	}

	$paged = (int) get_query_var( 'paged' );
	if ( $url && $paged > 1 ) {
		$url = get_option( 'permalink_structure' )
			? user_trailingslashit( trailingslashit( $url ) . 'page/' . $paged, 'paged' )
			: add_query_arg( 'paged', $paged, $url );
	}

	return $url;
}

/**
 * Breadcrumb trail of the current view, built once and shared by the JSON-LD BreadcrumbList
 * and the visible breadcrumb of the theme.
 *
 * Empty on the front page, search results and 404 pages.
 *
 * @return array<int, array{label: string, url: string}> Labels are plain text (escape on output).
 */
function xdj_core_breadcrumb_trail() {
	if ( is_front_page() || is_search() || is_404() ) {
		return array();
	}

	$trail = array(
		array(
			'label' => __( 'Home', 'xdj' ),
			'url'   => home_url( '/' ),
		),
	);
	$add   = static function ( $label, $url ) use ( &$trail ) {
		$trail[] = array(
			'label' => xdj_core_plain_text( $label ),
			'url'   => (string) $url,
		);
	};

	// Heading of /destinations/ from Settings → Xê Dịch Journal (BE-XDJ-09), same as the H1.
	$dest_label = xdj_core_destinations_title( __( 'Destinations', 'xdj' ), 'destination' );
	$dest_url   = (string) get_post_type_archive_link( 'destination' );

	if ( is_singular() ) {
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			return array();
		}

		if ( 'post' === $post->post_type ) {
			$cats = get_the_category( $post->ID );
			if ( $cats ) {
				$add( $cats[0]->name, get_category_link( $cats[0] ) );
			}
		} elseif ( 'destination' === $post->post_type ) {
			$add( $dest_label, $dest_url );
			$regions = get_the_terms( $post, 'region' );
			if ( $regions && ! is_wp_error( $regions ) ) {
				$add( $regions[0]->name, get_term_link( $regions[0] ) );
			}
		} elseif ( is_post_type_hierarchical( $post->post_type ) ) {
			foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor_id ) {
				$add( get_the_title( $ancestor_id ), get_permalink( $ancestor_id ) );
			}
		}

		$add( get_the_title( $post ), get_permalink( $post ) );
	} elseif ( is_home() ) {
		$page_id = (int) get_option( 'page_for_posts' );
		if ( $page_id ) {
			$add( get_the_title( $page_id ), get_permalink( $page_id ) );
		}
	} elseif ( is_post_type_archive( 'destination' ) ) {
		$add( $dest_label, $dest_url );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( ! $term instanceof WP_Term ) {
			return array();
		}
		if ( 'region' === $term->taxonomy ) {
			$add( $dest_label, $dest_url );
		}
		foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $ancestor_id ) {
			$ancestor = get_term( $ancestor_id, $term->taxonomy );
			if ( $ancestor instanceof WP_Term ) {
				$add( $ancestor->name, get_term_link( $ancestor ) );
			}
		}
		$add( $term->name, get_term_link( $term ) );
	} elseif ( is_author() ) {
		$author = get_queried_object();
		if ( $author instanceof WP_User ) {
			$add( $author->display_name, get_author_posts_url( $author->ID ) );
		}
	} else {
		return array();
	}

	/**
	 * Filter the breadcrumb trail.
	 *
	 * @param array $trail List of array( 'label' => string, 'url' => string ).
	 */
	return (array) apply_filters( 'xdj_core_breadcrumb_trail', $trail );
}

/**
 * Print the meta description, archive canonical and Open Graph tags.
 *
 * @return void
 */
function xdj_core_print_meta_tags() {
	$description = xdj_core_meta_description();
	$canonical   = xdj_core_canonical_url();
	$tags        = array();

	printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $description ) );

	// Core prints rel=canonical for singular views only (rel_canonical()).
	if ( ! is_singular() && $canonical ) {
		printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( $canonical ) );
	}

	$post      = is_singular() ? get_queried_object() : null;
	$seo_title = function_exists( 'xdj_core_seo_field' ) ? xdj_core_seo_field( 'xdj_seo_title' ) : '';
	if ( '' !== $seo_title ) {
		$title = $seo_title;
	} elseif ( is_front_page() ) {
		$title = get_bloginfo( 'name' );
	} elseif ( $post instanceof WP_Post ) {
		$title = get_the_title( $post );
	} else {
		$title = wp_get_document_title();
	}

	$tags['og:locale']      = get_locale();
	$tags['og:type']        = is_singular( 'post' ) ? 'article' : 'website';
	$tags['og:site_name']   = get_bloginfo( 'name' );
	$tags['og:title']       = xdj_core_plain_text( $title );
	$tags['og:description'] = $description;
	if ( $canonical ) {
		$tags['og:url'] = $canonical;
	}

	$image = $post instanceof WP_Post ? xdj_core_featured_image( $post ) : array();
	if ( ! $image ) {
		$image = xdj_core_default_share_image();
	}
	if ( $image ) {
		$tags['og:image']        = $image['url'];
		$tags['og:image:width']  = (string) $image['width'];
		$tags['og:image:height'] = (string) $image['height'];
		if ( '' !== $image['alt'] ) {
			$tags['og:image:alt'] = $image['alt'];
		}
	}

	if ( $post instanceof WP_Post && 'post' === $post->post_type ) {
		$tags['article:published_time'] = (string) get_post_time( 'c', false, $post );
		$tags['article:modified_time']  = (string) get_post_modified_time( 'c', false, $post );
		$cats                           = get_the_category( $post->ID );
		if ( $cats ) {
			$tags['article:section'] = $cats[0]->name;
		}
	}

	foreach ( $tags as $property => $content ) {
		printf( '<meta property="%s" content="%s" />' . "\n", esc_attr( $property ), esc_attr( $content ) );
	}
	printf( '<meta name="twitter:card" content="%s" />' . "\n", esc_attr( $image ? 'summary_large_image' : 'summary' ) );
}
add_action( 'wp_head', 'xdj_core_print_meta_tags', 3 );

/**
 * Featured image data of a post.
 *
 * @param WP_Post $post Post.
 * @return array{url: string, width: int, height: int, alt: string}|array{} Empty without an image.
 */
function xdj_core_featured_image( $post ) {
	$id  = (int) get_post_thumbnail_id( $post );
	$src = $id ? wp_get_attachment_image_src( $id, 'full' ) : false;
	if ( ! $src ) {
		return array();
	}

	return array(
		'url'    => $src[0],
		'width'  => (int) $src[1],
		'height' => (int) $src[2],
		'alt'    => xdj_core_plain_text( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ),
	);
}

/**
 * Share image for pages without a featured image of their own (home, archives, plain pages):
 * the featured (sticky) story's image, or the newest story's when no sticky story has one.
 *
 * @return array{url: string, width: int, height: int, alt: string}|array{} Empty when no story has an image.
 */
function xdj_core_default_share_image() {
	$args   = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => 1,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'meta_key'            => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
	);
	$sticky = array_filter( array_map( 'absint', (array) get_option( 'sticky_posts', array() ) ) );
	$posts  = $sticky ? get_posts( $args + array( 'post__in' => $sticky ) ) : array();
	if ( ! $posts ) {
		$posts = get_posts( $args );
	}

	return $posts ? xdj_core_featured_image( $posts[0] ) : array();
}

/**
 * JSON-LD `Article` for a story.
 *
 * @param WP_Post $post Post.
 * @return array<string, mixed>
 */
function xdj_core_article_schema( $post ) {
	$author = get_userdata( (int) $post->post_author );
	$image  = xdj_core_featured_image( $post );
	$url    = (string) get_permalink( $post );
	$data   = array(
		'@context'         => 'https://schema.org',
		'@type'            => 'Article',
		'headline'         => xdj_core_truncate( get_the_title( $post ), 110 ),
		'description'      => xdj_core_truncate( xdj_core_post_summary( $post ) ),
		'datePublished'    => (string) get_post_time( 'c', false, $post ),
		'dateModified'     => (string) get_post_modified_time( 'c', false, $post ),
		'mainEntityOfPage' => array(
			'@type' => 'WebPage',
			'@id'   => $url,
		),
		'url'              => $url,
		'inLanguage'       => get_bloginfo( 'language' ),
		'publisher'        => array(
			'@type' => 'Organization',
			'name'  => get_bloginfo( 'name' ),
			'url'   => home_url( '/' ),
		),
	);

	if ( $author ) {
		$data['author'] = array(
			'@type' => 'Person',
			'name'  => $author->display_name,
			'url'   => get_author_posts_url( $author->ID ),
		);
	}

	if ( $image ) {
		$data['image'] = array(
			'@type'  => 'ImageObject',
			'url'    => $image['url'],
			'width'  => $image['width'],
			'height' => $image['height'],
		);
	}

	$icon = get_site_icon_url( 512 );
	if ( $icon ) {
		$data['publisher']['logo'] = array(
			'@type' => 'ImageObject',
			'url'   => $icon,
		);
	}

	$cats = get_the_category( $post->ID );
	if ( $cats ) {
		$data['articleSection'] = $cats[0]->name;
	}

	$tags = get_the_tags( $post->ID );
	if ( $tags && ! is_wp_error( $tags ) ) {
		$data['keywords'] = implode( ', ', wp_list_pluck( $tags, 'name' ) );
	}

	return $data;
}

/**
 * JSON-LD `BreadcrumbList` from the shared trail.
 *
 * @param array $trail Trail from xdj_core_breadcrumb_trail().
 * @return array<string, mixed>
 */
function xdj_core_breadcrumb_schema( $trail ) {
	$items = array();
	foreach ( array_values( $trail ) as $index => $crumb ) {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => $index + 1,
			'name'     => $crumb['label'],
			'item'     => $crumb['url'],
		);
	}

	return array(
		'@context'        => 'https://schema.org',
		'@type'           => 'BreadcrumbList',
		'itemListElement' => $items,
	);
}

/**
 * Print JSON-LD: Article on stories, BreadcrumbList wherever there is a trail.
 *
 * @return void
 */
function xdj_core_print_json_ld() {
	$graphs = array();

	if ( is_singular( 'post' ) ) {
		$graphs[] = xdj_core_article_schema( get_queried_object() );
	}

	$trail = xdj_core_breadcrumb_trail();
	if ( count( $trail ) > 1 ) {
		$graphs[] = xdj_core_breadcrumb_schema( $trail );
	}

	foreach ( $graphs as $graph ) {
		// JSON_HEX_TAG turns < and > into < / >, so the data cannot close the script element.
		echo '<script type="application/ld+json">'
			. wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoded with JSON_HEX_TAG.
			. "</script>\n";
	}
}
add_action( 'wp_head', 'xdj_core_print_json_ld', 20 );

/**
 * Keep search results out of the index (links are still followed).
 *
 * @param array $robots Robots directives.
 * @return array
 */
function xdj_core_robots( $robots ) {
	if ( is_search() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}

	return $robots;
}
add_filter( 'wp_robots', 'xdj_core_robots' );

/**
 * Users sitemap: only authors (the fictional writers), never administrators or editors.
 *
 * @param array $args WP_User_Query arguments.
 * @return array
 */
function xdj_core_sitemap_users( $args ) {
	$args['role__in'] = array( 'author' );

	return $args;
}
add_filter( 'wp_sitemaps_users_query_args', 'xdj_core_sitemap_users' );
