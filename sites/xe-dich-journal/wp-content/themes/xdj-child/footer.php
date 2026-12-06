<?php
/**
 * Site footer: brand + intro, two menu columns (Primary menu top level, Footer menu), demo notice (exactly once).
 *
 * @package Xdj_Child
 */

defined( 'ABSPATH' ) || exit;

// About text, column headings and demo notice from Settings → Xê Dịch Journal (BE-XDJ-01, BE-XDJ-09); the demo notice
// and the headings can never be empty (built-in texts when xdj-core is inactive).
$xdj_footer = array(
	'about'   => __( 'A minimalist travel magazine for curious visitors exploring Vietnam, one slow story at a time.', 'xdj' ),
	'demo'    => __( 'Portfolio demo website – not a real business', 'xdj' ),
	'explore' => __( 'Explore', 'xdj' ),
	'project' => __( 'Project', 'xdj' ),
);
if ( function_exists( 'xdj_core_setting' ) ) {
	foreach ( array(
		'about'   => 'footer_about',
		'demo'    => 'footer_demo',
		'explore' => 'footer_explore_title',
		'project' => 'footer_project_title',
	) as $xdj_part => $xdj_key ) {
		$xdj_value = trim( (string) xdj_core_setting( $xdj_key ) );
		if ( '' !== $xdj_value || 'about' === $xdj_part ) {
			$xdj_footer[ $xdj_part ] = $xdj_value;
		}
	}
}
?>
<footer class="xdj-footer">
	<div class="xdj-wrap">
		<div class="xdj-footer__cols">
			<div>
				<?php xdj_child_brand( 'footer' ); ?>
				<?php if ( '' !== $xdj_footer['about'] ) : ?>
					<p class="xdj-footer__about"><?php echo wp_kses_post( $xdj_footer['about'] ); ?></p>
				<?php endif; ?>
			</div>
			<nav aria-labelledby="xdj-footer-explore">
				<h2 id="xdj-footer-explore"><?php echo esc_html( $xdj_footer['explore'] ); ?></h2>
				<?php xdj_child_menu( 'primary', 'xdj-footer__list', 1 ); ?>
			</nav>
			<nav aria-labelledby="xdj-footer-project">
				<h2 id="xdj-footer-project"><?php echo esc_html( $xdj_footer['project'] ); ?></h2>
				<?php xdj_child_menu( 'footer', 'xdj-footer__list', 1 ); ?>
			</nav>
		</div>
		<p class="xdj-footer__demo"><?php echo esc_html( $xdj_footer['demo'] ); ?></p>
	</div>
</footer>

<?php /* Back to top (CR-01.3): shown by assets/js/motion.js after 600 px of scrolling; stays hidden without JS. */ ?>
<button class="xdj-top" type="button" aria-label="<?php esc_attr_e( 'Back to top', 'xdj' ); ?>" hidden><?php xdj_child_icon( 'arrow-right', 'xdj-icon--up' ); ?></button>

<?php wp_footer(); ?>
</body>
</html>
