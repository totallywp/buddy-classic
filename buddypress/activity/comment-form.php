<?php
/**
 * Activity comment form, shared by entry-default.php and entry-wall.php.
 *
 * Based on the form in bp-legacy activity/entry.php (BuddyPress 12.0.0),
 * with the theme's button and desktop/mobile cancel links.
 *
 * @package BuddyPress
 * @subpackage Buddy_Classic
 */

?>
<form action="<?php bp_activity_comment_form_action(); ?>" method="post" id="ac-form-<?php bp_activity_id(); ?>" class="ac-form"<?php bp_activity_comment_form_nojs_display(); ?>>
	<div class="ac-reply-avatar"><?php bp_loggedin_user_avatar( 'width=' . BP_AVATAR_THUMB_WIDTH . '&height=' . BP_AVATAR_THUMB_HEIGHT ); ?></div>
	<div class="ac-reply-content">
		<div class="ac-textarea">
			<label for="ac-input-<?php bp_activity_id(); ?>" class="bp-screen-reader-text">
				<?php
				/* translators: accessibility text */
				esc_html_e( 'Comment', 'buddy-classic' );
				?>
			</label>
			<textarea id="ac-input-<?php bp_activity_id(); ?>" class="ac-input bp-suggestions" name="ac_input_<?php bp_activity_id(); ?>"></textarea>
		</div>
		<button type="submit" name="ac_form_submit"><?php esc_html_e( 'Post', 'buddy-classic' ); ?></button> &nbsp; <a href="<?php bp_activity_comment_cancel_url(); ?>" class="ac-reply-cancel desktop"><?php esc_html_e( 'or press esc to cancel', 'buddy-classic' ); ?></a> <a href="<?php bp_activity_comment_cancel_url(); ?>" class="ac-reply-cancel mobile"><?php esc_html_e( 'Cancel', 'buddy-classic' ); ?></a>
		<input type="hidden" name="comment_form_id" value="<?php bp_activity_id(); ?>" />
	</div>

	<?php
	/**
	 * Fires after the activity entry comment form.
	 *
	 * @since 1.5.0
	 */
	do_action( 'bp_activity_entry_comments' );
	?>

	<?php wp_nonce_field( 'new_activity_comment', '_wpnonce_new_activity_comment_' . bp_get_activity_id() ); ?>

</form>
