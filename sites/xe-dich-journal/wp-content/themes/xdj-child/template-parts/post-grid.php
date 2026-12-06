<?php
/**
 * Main-query grid of cards + pagination (archives, Stories page, search).
 * Posts use the story card, destinations the destination card.
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="xdj-grid xdj-grid--c3">
	<?php
	while ( have_posts() ) {
		the_post();
		if ( 'destination' === get_post_type() ) {
			get_template_part( 'template-parts/card-destination', null, array( 'heading' => 'h2' ) );
		} else {
			get_template_part( 'template-parts/card-post', null, array( 'heading' => 'h2' ) );
		}
	}
	?>
</div>
<?php
xdj_child_pagination();
