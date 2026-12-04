<?php
/**
 * BuddyPress - Users Photos: the upload form and the photo grid.
 *
 * Used by members/single/pictures.php and, with BuddyPress theme compatibility
 * (where that full-page template is not used), on the bp_template_content hook.
 *
 * @package Buddy_Classic
 */

?>
<?php if ( bp_is_my_profile() ) : ?>

	<?php bp_get_template_part( 'activity/post-form' ); ?>

<?php endif; ?>

<?php if ( buddy_classic_has_pics() ) : ?>
	<div class="gallery has-sidebar" id="buddyboss-pics-grid">
	<?php
	while ( buddy_classic_has_pics() ) :
		buddy_classic_the_pic();
		?>

		<?php
			$buddy_classic_image = buddy_classic_get_pic_image();
			$buddy_classic_tn    = buddy_classic_get_pic_tn();
		if ( is_array( $buddy_classic_image ) && ! empty( $buddy_classic_image ) && is_array( $buddy_classic_tn ) && ! empty( $buddy_classic_tn ) ) :
			?>
			<dl class="gallery-item">
				<dt class="gallery-icon">
					<a rel="gal_item" href="<?php echo esc_url( buddy_classic_get_pic_link() ); ?>">
						<img src="<?php echo esc_url( $buddy_classic_tn[0] ); ?>" width="<?php echo (int) $buddy_classic_tn[1]; ?>" height="<?php echo (int) $buddy_classic_tn[2]; ?>" data-permalink="<?php echo esc_url( buddy_classic_get_pic_permalink() ); ?>" />
					</a>
				<?php echo wp_kses_post( buddy_classic_get_pic_action() ); ?>
				</dt>
			</dl>
		<?php endif; ?>

	<?php endwhile; ?>
	</div>

	<?php buddy_classic_pics_pagination(); ?>

<?php else : ?>

	<div class="info" id="message"><p><?php esc_html_e( 'There were no photos found.', 'buddy-classic' ); ?></p></div>

<?php endif; ?>

<div id="is-buddyboss-pics-grid" data-url="<?php echo esc_url( bp_loggedin_user_url( bp_members_get_path_chunks( array( BUDDY_CLASSIC_PICS_SLUG ) ) ) ); ?>"></div>
