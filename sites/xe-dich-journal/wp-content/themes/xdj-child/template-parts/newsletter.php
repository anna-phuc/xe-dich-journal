<?php
/**
 * Legacy fallback, no longer loaded by front-page.php: the band is the block xdj/subscribe-band of xdj-core
 * (texts and photo in Settings → Xê Dịch Journal → Subscribe band). Kept for reference only.
 *
 * Subscribe band (home only). The form and its handling live in xdj-core
 * (xdj_core_newsletter_form(), CR-01.2); without the plugin only the text is shown.
 *
 * Background: a darkened Ha Long Bay photo (assets/img, credit in README) that moves slightly
 * on scroll (CR-01.3, assets/js/motion.js). Below the fold, so it is lazy-loaded.
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

$xdj_img = get_stylesheet_directory_uri() . '/assets/img/';
?>
<section class="xdj-subscribe" id="xdj-subscribe" aria-labelledby="xdj-sub-h" data-xdj-parallax>
	<div class="xdj-parallax-bg" aria-hidden="true">
		<img src="<?php echo esc_url( $xdj_img . 'subscribe-ha-long-800.jpg' ); ?>" srcset="<?php echo esc_url( $xdj_img . 'subscribe-ha-long-800.jpg' ); ?> 800w, <?php echo esc_url( $xdj_img . 'subscribe-ha-long-1400.jpg' ); ?> 1400w" sizes="100vw" width="1400" height="685" alt="" loading="lazy" decoding="async">
	</div>
	<div class="xdj-wrap xdj-reveal">
		<div>
			<h2 id="xdj-sub-h"><?php esc_html_e( 'One good story a week', 'xdj' ); ?></h2>
			<p><?php esc_html_e( 'Slow-travel notes from Vietnam and its neighbours, every Sunday. No spam, ever.', 'xdj' ); ?></p>
		</div>
		<?php
		if ( function_exists( 'xdj_core_newsletter_form' ) ) {
			xdj_core_newsletter_form();
		}
		?>
	</div>
</section>
