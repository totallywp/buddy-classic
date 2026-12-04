<?php

/**
 * BuddyPress - Activity Stream (Single Item)
 *
 * This template is used by activity-loop.php and AJAX functions to show
 * each activity.
 *
 * @package BuddyPress
 * @subpackage bp-default
 */

?>

<?php do_action( 'bp_before_activity_entry' ); ?>

<li class="<?php bp_activity_css_class(); ?>" id="activity-<?php bp_activity_id(); ?>">

		<div class="activity-avatar">
			<a href="<?php bp_activity_user_link(); ?>">
	
				<?php bp_activity_avatar(); ?>
	
			</a>
		</div>
	
		<div class="activity-content">
	
			<div class="activity-header">
	
				<?php bp_activity_action(); ?>
	
			</div>
	
			<?php if ( bp_activity_has_content() ) : ?>
	
				<div class="activity-inner">
	
					<?php bp_activity_content_body(); ?>
	
				</div>
	
			<?php endif; ?>
	
			<?php do_action( 'bp_activity_entry_content' ); ?>
		</div>

		<?php if ( is_user_logged_in() ) : ?>

			<div class="activity-meta">

				<?php if ( bp_activity_can_comment() ) : ?>

					<a href="<?php bp_activity_comment_link(); ?>" class="button acomment-reply bp-primary-action" id="acomment-comment-<?php bp_activity_id(); ?>"><?php printf( wp_kses_post( __( 'Comment <span>%s</span>', 'buddy-classic' ) ), esc_html( number_format_i18n( bp_activity_get_comment_count() ) ) ); ?></a>

				<?php endif; ?>

				<?php if ( bp_activity_can_favorite() ) : ?>

					<?php if ( ! bp_get_activity_is_favorite() ) : ?>

						<a href="<?php bp_activity_favorite_link(); ?>" class="button fav bp-secondary-action" title="<?php esc_attr_e( 'Mark as Favorite', 'buddy-classic' ); ?>"><?php esc_html_e( 'Favorite', 'buddy-classic' ); ?></a>

					<?php else : ?>

						<a href="<?php bp_activity_unfavorite_link(); ?>" class="button unfav bp-secondary-action" title="<?php esc_attr_e( 'Remove Favorite', 'buddy-classic' ); ?>"><?php esc_html_e( 'Remove Favorite', 'buddy-classic' ); ?></a>

					<?php endif; ?>

				<?php endif; ?>

				<?php if ( bp_activity_user_can_delete() ) {
					bp_activity_delete_link();} ?>

				<?php do_action( 'bp_activity_entry_meta' ); ?>

			</div>

		<?php endif; ?>

	<?php do_action( 'bp_before_activity_entry_comments' ); ?>

	<?php if ( ( is_user_logged_in() && bp_activity_can_comment() ) || bp_activity_get_comment_count() ) : ?>

		<div class="activity-comments">

			<?php bp_activity_comments(); ?>

			<?php if ( is_user_logged_in() ) : ?>

				<form action="<?php bp_activity_comment_form_action(); ?>" method="post" id="ac-form-<?php bp_activity_id(); ?>" class="ac-form"<?php bp_activity_comment_form_nojs_display(); ?>>
					<div class="ac-reply-avatar"><?php bp_loggedin_user_avatar( 'width=' . BP_AVATAR_THUMB_WIDTH . '&height=' . BP_AVATAR_THUMB_HEIGHT ); ?></div>
					<div class="ac-reply-content">
						<div class="ac-textarea">
							<textarea id="ac-input-<?php bp_activity_id(); ?>" class="ac-input" name="ac_input_<?php bp_activity_id(); ?>"></textarea>
						</div>
						<button type="submit" name="ac_form_submit"><?php esc_html_e( 'Post', 'buddy-classic' ); ?></button> &nbsp; <a href="#" class="ac-reply-cancel desktop"><?php esc_html_e( 'or press esc to cancel', 'buddy-classic' ); ?></a> <a href="#" class="ac-reply-cancel mobile"><?php esc_html_e( 'Cancel', 'buddy-classic' ); ?></a>
						<input type="hidden" name="comment_form_id" value="<?php bp_activity_id(); ?>" />
					</div>

					<?php do_action( 'bp_activity_entry_comments' ); ?>

					<?php wp_nonce_field( 'new_activity_comment', '_wpnonce_new_activity_comment' ); ?>

				</form>

			<?php endif; ?>

		</div>

	<?php endif; ?>

	<?php do_action( 'bp_after_activity_entry_comments' ); ?>

</li>

<?php do_action( 'bp_after_activity_entry' ); ?>
