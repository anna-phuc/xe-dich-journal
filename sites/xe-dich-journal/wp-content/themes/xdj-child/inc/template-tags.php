<?php
/**
 * Template helpers shared by the templates and template parts.
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Icon names available in the inline sprite (design/icons, drawn for this site).
 *
 * @return string[]
 */
function xdj_child_icon_names() {
	return array( 'search', 'menu', 'close', 'clock', 'map-pin', 'share', 'link', 'facebook', 'arrow-right', 'chevron-down', 'calendar', 'wallet', 'route' );
}

/**
 * Print the SVG sprite once, right after <body>, so icons cost no extra request.
 *
 * @return void
 */
function xdj_child_icon_sprite() {
	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup, no dynamic data.
	echo '<svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true">'
		. '<symbol id="xdj-i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></symbol>'
		. '<symbol id="xdj-i-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>'
		. '<symbol id="xdj-i-close" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></symbol>'
		. '<symbol id="xdj-i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>'
		. '<symbol id="xdj-i-map-pin" viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></symbol>'
		. '<symbol id="xdj-i-share" viewBox="0 0 24 24"><circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="m8.2 10.8 7.6-4.6M8.2 13.2l7.6 4.6"/></symbol>'
		. '<symbol id="xdj-i-link" viewBox="0 0 24 24"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></symbol>'
		. '<symbol id="xdj-i-facebook" viewBox="0 0 24 24"><path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8z"/></symbol>'
		. '<symbol id="xdj-i-arrow-right" viewBox="0 0 24 24"><path d="M4 12h16M14 6l6 6-6 6"/></symbol>'
		. '<symbol id="xdj-i-chevron-down" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></symbol>'
		. '<symbol id="xdj-i-calendar" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/></symbol>'
		. '<symbol id="xdj-i-wallet" viewBox="0 0 24 24"><path d="M4 7a2 2 0 0 1 2-2h12v4"/><path d="M4 7v10a2 2 0 0 0 2 2h14V9H6a2 2 0 0 1-2-2z"/><circle cx="16" cy="14" r="1"/></symbol>'
		. '<symbol id="xdj-i-route" viewBox="0 0 24 24"><circle cx="6" cy="18" r="2.5"/><circle cx="18" cy="6" r="2.5"/><path d="M8.5 18H15a3 3 0 0 0 0-6H9a3 3 0 0 1 0-6h6.5"/></symbol>'
		. "</svg>\n";
	// phpcs:enable
}
add_action( 'wp_body_open', 'xdj_child_icon_sprite', 5 );

/**
 * Markup for one decorative icon (always aria-hidden).
 *
 * @param string $name  Icon name from xdj_child_icon_names().
 * @param string $extra Extra CSS class.
 * @return string Safe HTML.
 */
function xdj_child_get_icon( $name, $extra = '' ) {
	if ( ! in_array( $name, xdj_child_icon_names(), true ) ) {
		return '';
	}

	return sprintf(
		'<svg class="%1$s" aria-hidden="true" focusable="false"><use href="#xdj-i-%2$s"></use></svg>',
		esc_attr( trim( 'xdj-icon ' . $extra ) ),
		esc_attr( $name )
	);
}

/**
 * Echo one decorative icon.
 *
 * @param string $name  Icon name.
 * @param string $extra Extra CSS class.
 * @return void
 */
function xdj_child_icon( $name, $extra = '' ) {
	echo xdj_child_get_icon( $name, $extra ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_attr() parts in xdj_child_get_icon().
}

/**
 * Site brand: logo + wordmark (Settings → General → Site Title), the last word of the site name in italics.
 *
 * Logo (BE-XDJ-05, A1): the Custom Logo of Appearance → Customize → Site Identity when one is set (alt = site name,
 * never lazy in the header), otherwise the X mark SVG. The custom logo image is printed inside the brand link
 * instead of the_custom_logo(), which would add a second link to the home page next to the wordmark.
 *
 * @param string $context 'header' or 'footer'.
 * @return void
 */
function xdj_child_brand( $context = 'header' ) {
	$name    = get_bloginfo( 'name' );
	$parts   = preg_split( '/\s+(?=\S+$)/u', $name );
	$logo_id = (int) get_theme_mod( 'custom_logo' );
	$logo    = $logo_id ? wp_get_attachment_image(
		$logo_id,
		'medium',
		false,
		array(
			'class'         => 'custom-logo',
			'alt'           => $name,
			'sizes'         => '160px',
			// Small image: never lazy in the header, and never takes fetchpriority="high" from the LCP hero image.
			'loading'       => 'footer' === $context ? 'lazy' : false,
			'fetchpriority' => 'auto',
			'decoding'      => 'async',
		)
	) : '';
	?>
	<a class="xdj-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: site name. */ __( '%s, home', 'xdj' ), $name ) ); ?>">
		<?php if ( $logo ) : ?>
			<?php echo $logo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() output. ?>
		<?php else : ?>
		<svg viewBox="0 0 64 64" aria-hidden="true" focusable="false"><rect width="64" height="64" rx="14" fill="#24211E"/><g fill="none" stroke-linecap="round" stroke-width="7"><path d="M18 18 46 46" stroke="#FAF7F0"/><path d="M46 18 18 46" stroke="#E8885A"/></g></svg>
		<?php endif; ?>
		<span>
		<?php
		if ( 2 === count( $parts ) ) {
			echo esc_html( $parts[0] ) . ' <em>' . esc_html( $parts[1] ) . '</em>';
		} else {
			echo esc_html( $name );
		}
		?>
		</span>
	</a>
	<?php
}

/**
 * First category of a post.
 *
 * @param int|null $post_id Post ID; defaults to the current post.
 * @return WP_Term|null
 */
function xdj_child_primary_category( $post_id = null ) {
	$cats = get_the_category( $post_id ? $post_id : get_the_ID() );
	return $cats ? $cats[0] : null;
}

/**
 * Eyebrow link to the post's first category.
 *
 * @param string $prefix Optional text before the category name (e.g. "Featured").
 * @return void
 */
function xdj_child_category_eyebrow( $prefix = '' ) {
	$cat = xdj_child_primary_category();
	if ( ! $cat ) {
		return;
	}

	$label = $prefix ? $prefix . ' · ' . $cat->name : $cat->name;
	printf(
		'<a class="xdj-eyebrow" href="%s">%s</a>',
		esc_url( get_category_link( $cat ) ),
		esc_html( $label )
	);
}

/**
 * Post meta line: author, optional date, reading time.
 *
 * @param array $args {
 *     Optional. What to show next to the author.
 *
 *     @type bool $date        Show the publish date. Default false.
 *     @type bool $author_link Link the author name to the author archive. Default false.
 * }
 * @return void
 */
function xdj_child_post_meta( $args = array() ) {
	$args   = wp_parse_args(
		$args,
		array(
			'date'        => false,
			'author_link' => false,
		)
	);
	$author = get_the_author();
	?>
	<div class="xdj-meta">
		<span>
			<?php
			if ( $args['author_link'] ) {
				printf(
					/* translators: %s: author name, linked. */
					esc_html__( 'By %s', 'xdj' ),
					'<a href="' . esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID' ) ) ) . '">' . esc_html( $author ) . '</a>'
				);
			} else {
				/* translators: %s: author name. */
				echo esc_html( sprintf( __( 'By %s', 'xdj' ), $author ) );
			}
			?>
		</span>
		<?php if ( $args['date'] ) : ?>
			<span><?php xdj_child_icon( 'calendar' ); ?><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></span>
		<?php endif; ?>
		<span><?php xdj_child_icon( 'clock' ); ?><?php echo esc_html( xdj_child_reading_time_label() ); ?></span>
	</div>
	<?php
}

/**
 * Trip facts of a destination (meta registered in xdj-core).
 *
 * @param int|null $post_id Destination ID; defaults to the current post.
 * @return array{best_time:string,cost:int,getting_around:string}
 */
function xdj_child_destination_facts( $post_id = null ) {
	$post_id = $post_id ? $post_id : get_the_ID();

	return array(
		'best_time'      => (string) get_post_meta( $post_id, 'xdj_best_time', true ),
		'cost'           => (int) get_post_meta( $post_id, 'xdj_cost_per_day', true ),
		'getting_around' => (string) get_post_meta( $post_id, 'xdj_getting_around', true ),
	);
}

/**
 * "From $45 a day".
 *
 * @param int $cost Cost per day in USD.
 * @return string Plain text.
 */
function xdj_child_cost_label( $cost ) {
	/* translators: %d: cost per day in US dollars. */
	return sprintf( __( 'From $%d a day', 'xdj' ), (int) $cost );
}

/**
 * Short season label for compact lists: "October to April" -> "Oct – Apr".
 * Only the first range (before a comma) is kept.
 *
 * @param string $best_time Best time text.
 * @return string Plain text.
 */
function xdj_child_short_season( $best_time ) {
	$first = trim( (string) strtok( (string) $best_time, ',' ) );
	$first = preg_replace( '/\b(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*\b/', '$1', $first );

	return str_replace( ' to ', ' – ', (string) $first );
}

/**
 * First region term of a destination.
 *
 * @param int|null $post_id Destination ID; defaults to the current post.
 * @return WP_Term|null
 */
function xdj_child_destination_region( $post_id = null ) {
	$terms = get_the_terms( $post_id ? $post_id : get_the_ID(), 'region' );
	return ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
}

/**
 * Region filter chips for the destination archive and region pages.
 *
 * @param int $current_term_id Active region term ID (0 = All).
 * @return void
 */
function xdj_child_region_chips( $current_term_id = 0 ) {
	$regions = get_terms(
		array(
			'taxonomy'   => 'region',
			'hide_empty' => true,
			'orderby'    => 'term_id',
		)
	);
	if ( is_wp_error( $regions ) || ! $regions ) {
		return;
	}
	?>
	<ul class="xdj-chips" aria-label="<?php esc_attr_e( 'Filter by region', 'xdj' ); ?>">
		<li><a class="xdj-chip" href="<?php echo esc_url( (string) get_post_type_archive_link( 'destination' ) ); ?>"<?php echo 0 === $current_term_id ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'All', 'xdj' ); ?></a></li>
		<?php foreach ( $regions as $region ) : ?>
			<li><a class="xdj-chip" href="<?php echo esc_url( get_term_link( $region ) ); ?>"<?php echo $region->term_id === $current_term_id ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $region->name ); ?></a></li>
		<?php endforeach; ?>
	</ul>
	<?php
}

/**
 * Category chips (Stories page and empty search results).
 *
 * @param string $label Accessible label of the list.
 * @return void
 */
function xdj_child_category_chips( $label ) {
	$cats = get_categories(
		array(
			'hide_empty' => true,
			'orderby'    => 'term_id',
		)
	);
	if ( ! $cats ) {
		return;
	}
	$current = is_category() ? get_queried_object_id() : 0;
	?>
	<ul class="xdj-chips" aria-label="<?php echo esc_attr( $label ); ?>">
		<?php foreach ( $cats as $cat ) : ?>
			<li><a class="xdj-chip" href="<?php echo esc_url( get_category_link( $cat ) ); ?>"<?php echo $cat->term_id === $current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $cat->name ); ?></a></li>
		<?php endforeach; ?>
	</ul>
	<?php
}

/**
 * Numbered pagination for the main query.
 *
 * @return void
 */
function xdj_child_pagination() {
	$links = paginate_links(
		array(
			'type'      => 'array',
			'mid_size'  => 1,
			'prev_text' => xdj_child_get_icon( 'arrow-right', 'xdj-icon--flip' ) . esc_html__( 'Previous', 'xdj' ),
			'next_text' => esc_html__( 'Next', 'xdj' ) . xdj_child_get_icon( 'arrow-right' ),
		)
	);
	if ( ! $links ) {
		return;
	}

	echo '<nav class="xdj-pager" aria-label="' . esc_attr__( 'Pagination', 'xdj' ) . '">';
	foreach ( $links as $link ) {
		echo wp_kses( $link, xdj_child_kses_inline_svg() );
	}
	echo '</nav>';
}

/**
 * Allowed HTML for links that contain an icon.
 *
 * @return array
 */
function xdj_child_kses_inline_svg() {
	return array(
		'a'    => array(
			'class'        => true,
			'href'         => true,
			'aria-current' => true,
		),
		'span' => array(
			'class'        => true,
			'aria-current' => true,
		),
		'svg'  => array(
			'class'       => true,
			'aria-hidden' => true,
			'focusable'   => true,
		),
		'use'  => array( 'href' => true ),
	);
}

/**
 * Initial-letter avatar (design: accent circle + Fraunces letter).
 *
 * @param int $user_id User ID.
 * @return void
 */
function xdj_child_avatar_initial( $user_id ) {
	$name = (string) get_the_author_meta( 'display_name', $user_id );
	printf(
		'<div class="xdj-avatar" aria-hidden="true">%s</div>',
		esc_html( function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 1 ) : substr( $name, 0, 1 ) )
	);
}

/**
 * Author box shown under a story.
 *
 * @param int $user_id Author ID.
 * @return void
 */
function xdj_child_author_box( $user_id ) {
	$name  = (string) get_the_author_meta( 'display_name', $user_id );
	$bio   = (string) get_the_author_meta( 'description', $user_id );
	$first = (string) get_the_author_meta( 'first_name', $user_id );
	?>
	<aside class="xdj-author-box" aria-label="<?php esc_attr_e( 'About the author', 'xdj' ); ?>">
		<?php xdj_child_avatar_initial( $user_id ); ?>
		<div>
			<h2><?php echo esc_html( $name ); ?></h2>
			<?php if ( $bio ) : ?>
				<p><?php echo esc_html( $bio ); ?></p>
			<?php endif; ?>
			<a class="xdj-link-arrow" href="<?php echo esc_url( get_author_posts_url( $user_id ) ); ?>">
				<?php
				/* translators: %s: author first name. */
				echo esc_html( sprintf( __( 'More by %s', 'xdj' ), $first ? $first : $name ) );
				xdj_child_icon( 'arrow-right' );
				?>
			</a>
		</div>
	</aside>
	<?php
}

/**
 * Featured image of the current post, or nothing.
 *
 * @param string $size Image size.
 * @param array  $attr Extra attributes (alt, loading, fetchpriority…).
 * @return string Safe HTML from wp_get_attachment_image().
 */
function xdj_child_thumbnail( $size, $attr = array() ) {
	$thumb_id = get_post_thumbnail_id();
	if ( ! $thumb_id ) {
		return '';
	}

	return wp_get_attachment_image( $thumb_id, $size, false, $attr );
}
