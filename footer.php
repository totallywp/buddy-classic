<?php
/**
 * The template for displaying the footer.
 *
 * Contains footer content and the closing of the
 * #main and #page div elements.
 *
 * @package WordPress
 * @subpackage Buddy_Classic
 * @since BuddyBoss 3.0
 */
?>
	</div><!-- #main .wrapper -->
</div><!-- #page -->

<footer id="colophon" role="contentinfo">

	<?php if ( is_active_sidebar( 'footer-1' ) || is_active_sidebar( 'footer-2' ) || is_active_sidebar( 'footer-3' ) || is_active_sidebar( 'footer-4' ) || is_active_sidebar( 'footer-5' ) ) : ?>

		<div class="footer-inner-top">
			<div class="footer-inner widget-area">

				<?php if ( is_active_sidebar( 'footer-1' ) ) : ?>
					<div class="footer-widget">
						<?php dynamic_sidebar( 'footer-1' ); ?>
					</div><!-- .footer-widget -->
				<?php endif; ?>

				<?php if ( is_active_sidebar( 'footer-2' ) ) : ?>
					<div class="footer-widget">
						<?php dynamic_sidebar( 'footer-2' ); ?>
					</div><!-- .footer-widget -->
				<?php endif; ?>

				<?php if ( is_active_sidebar( 'footer-3' ) ) : ?>
					<div class="footer-widget">
						<?php dynamic_sidebar( 'footer-3' ); ?>
					</div><!-- .footer-widget -->
				<?php endif; ?>

				<?php if ( is_active_sidebar( 'footer-4' ) ) : ?>
					<div class="footer-widget">
						<?php dynamic_sidebar( 'footer-4' ); ?>
					</div><!-- .footer-widget -->
				<?php endif; ?>

				<?php if ( is_active_sidebar( 'footer-5' ) ) : ?>
					<div class="footer-widget last">
						<?php dynamic_sidebar( 'footer-5' ); ?>
					</div><!-- .footer-widget -->
				<?php endif; ?>

			</div><!-- .footer-inner -->
		</div><!-- .footer-inner-top -->

	<?php endif; ?>

	<div class="footer-inner-bottom">
		<div class="footer-inner">

			<div id="footer-links">
				
				<p class="footer-credits <?php if ( ! has_nav_menu( 'secondary-menu' ) ) :
					?>footer-credits-single<?php endif; ?>">
					<?php echo wp_kses_post( __( 'Copyright &copy;', 'buddy-classic' ) ); ?> <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?> <?php echo wp_kses_post( __( '&nbsp;&middot;&nbsp; Designed by <a href="http://www.buddyboss.com/" target="_blank" title="responsive BuddyPress theme">BuddyBoss</a>', 'buddy-classic' ) ); ?>
				</p>
				
				<ul class="footer-menu">
					<?php if ( has_nav_menu( 'secondary-menu' ) ) : ?>
						<?php wp_nav_menu(
							array(
								'container'      => false,
								'menu_id'        => 'nav',
								'theme_location' => 'secondary-menu',
								'items_wrap'     => '%3$s',
							)
						); ?>
					<?php endif; ?>
				</ul>

			</div>

			<div id="footer-icons">
				<ul class="social-icons">
					
					<!-- display social icons if added in Theme Customizer -->
					<?php if ( get_theme_mod( 'buddy_classic_link_facebook' ) !== '' ) : ?>
						<li><a class="link-facebook" title="<?php esc_attr_e( 'Facebook', 'buddy-classic' ); ?>" href="<?php echo esc_url( get_theme_mod( 'buddy_classic_link_facebook' ) ); ?>" target="_blank"><span></span></a></li>
					<?php endif; ?>

					<?php if ( get_theme_mod( 'buddy_classic_link_twitter' ) !== '' ) : ?>
						<li><a class="link-twitter" title="<?php esc_attr_e( 'Twitter', 'buddy-classic' ); ?>" href="<?php echo esc_url( get_theme_mod( 'buddy_classic_link_twitter' ) ); ?>" target="_blank"><span></span></a></li>
					<?php endif; ?>

					<?php if ( get_theme_mod( 'buddy_classic_link_linkedin' ) !== '' ) : ?>
						<li><a class="link-linkedin" title="<?php esc_attr_e( 'LinkedIn', 'buddy-classic' ); ?>" href="<?php echo esc_url( get_theme_mod( 'buddy_classic_link_linkedin' ) ); ?>" target="_blank"><span></span></a></li>
					<?php endif; ?>

					<?php if ( get_theme_mod( 'buddy_classic_link_googleplus' ) !== '' ) : ?>
						<li><a class="link-googleplus" title="<?php esc_attr_e( 'Google+', 'buddy-classic' ); ?>" href="<?php echo esc_url( get_theme_mod( 'buddy_classic_link_googleplus' ) ); ?>" target="_blank"><span></span></a></li>
					<?php endif; ?>

					<?php if ( get_theme_mod( 'buddy_classic_link_youtube' ) !== '' ) : ?>
						<li><a class="link-youtube" title="<?php esc_attr_e( 'Youtube', 'buddy-classic' ); ?>" href="<?php echo esc_url( get_theme_mod( 'buddy_classic_link_youtube' ) ); ?>" target="_blank"><span></span></a></li>
					<?php endif; ?>

					<?php if ( get_theme_mod( 'buddy_classic_link_instagram' ) !== '' ) : ?>
						<li><a class="link-instagram" title="<?php esc_attr_e( 'Instagram', 'buddy-classic' ); ?>" href="<?php echo esc_url( get_theme_mod( 'buddy_classic_link_instagram' ) ); ?>" target="_blank"><span></span></a></li>
					<?php endif; ?>

					<?php if ( get_theme_mod( 'buddy_classic_link_pinterest' ) !== '' ) : ?>
						<li><a class="link-pinterest" title="<?php esc_attr_e( 'Pinterest', 'buddy-classic' ); ?>" href="<?php echo esc_url( get_theme_mod( 'buddy_classic_link_pinterest' ) ); ?>" target="_blank"><span></span></a></li>
					<?php endif; ?>
					
					<?php if ( get_theme_mod( 'buddy_classic_link_email' ) !== '' ) : ?>
						<li><a class="link-email" title="<?php esc_attr_e( 'Email', 'buddy-classic' ); ?>" href="mailto:<?php echo esc_attr( get_theme_mod( 'buddy_classic_link_email' ) ); ?>" target="_blank"><span></span></a></li>
					<?php endif; ?>
				</ul>
			</div>

		</div><!-- .footer-inner -->
	</div><!-- .footer-inner-bottom -->

	<?php do_action( 'bp_footer' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- BuddyPress footer hook. ?>

</footer><!-- #colophon -->

</div> <!-- #inner-wrap -->

</div><!-- #main-wrap (Wrap For Mobile) -->

<?php wp_footer(); ?>


</body>
</html>