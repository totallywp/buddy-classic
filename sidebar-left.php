<?php
/**
 * The sidebar containing the secondary widget area for the left column, used in the three column layout.
 *
 * The column is always there. While it has no widgets, only users who can
 * change widgets see a line with a link to the Widgets screen.
 *
 * @package WordPress
 * @subpackage Buddy_Classic
 * @since BuddyBoss 3.0
 */
?>
	
<!-- left WordPress sidebar -->
<div id="secondary" class="widget-area left-widget-area" role="complementary">
	<?php if ( is_active_sidebar( 'sidebar-left' ) ) : ?>
		<?php dynamic_sidebar( 'sidebar-left' ); ?>
	<?php elseif ( current_user_can( 'edit_theme_options' ) ) : ?>
		<aside class="widget widget-error">
			<p>
				<?php
				global $wp_registered_sidebars;
				/* translators: %s: name of the widget area, as the Widgets screen shows it. */
				printf( esc_html__( 'Add widgets to the "%s" widget area.', 'buddy-classic' ), esc_html( $wp_registered_sidebars['sidebar-left']['name'] ?? 'sidebar-left' ) );
				?>
			</p>
			<p><a href="<?php echo esc_url( admin_url( 'widgets.php' ) ); ?>"><?php esc_html_e( 'Add Widgets &raquo;', 'buddy-classic' ); ?></a></p>
		</aside>
	<?php endif; ?>
</div><!-- #secondary -->
		