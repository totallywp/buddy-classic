<?php
/**
 * BuddyPress - Activity Stream (Single Item)
 *
 * This template is used by activity-loop.php and AJAX functions to show
 * each activity, when the Wall is off.
 *
 * Based on bp-legacy activity/entry.php (BuddyPress 12.0.0). Differences:
 * the meta buttons sit outside .activity-content, and the comment form
 * has a button with desktop and mobile cancel links.
 *
 * @package BuddyPress
 * @subpackage Buddy_Classic
 */

/**
 * Fires before the display of an activity entry.
 *
 * @since 1.2.0
 */
do_action( 'bp_before_activity_entry' ); ?>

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

				<?php bp_get_template_part( 'activity/type-parts/content', bp_activity_type_part() ); ?>

			</div>

		<?php endif; ?>

		<?php
		/**
		 * Fires after the display of an activity entry content.
		 *
		 * @since 1.2.0
		 */
		do_action( 'bp_activity_entry_content' );
		?>
	</div>

	<?php if ( is_user_logged_in() || 'activity_comment' === bp_get_activity_type() ) : ?>

	<div class="activity-meta">

		<?php if ( 'activity_comment' === bp_get_activity_type() ) : ?>

			<a href="<?php bp_activity_thread_permalink(); ?>" class="button view bp-secondary-action"><?php esc_html_e( 'View Conversation', 'buddy-classic' ); ?></a>

		<?php endif; ?>

		<?php if ( is_user_logged_in() ) : ?>

			<?php if ( bp_activity_can_comment() ) : ?>

				<a href="<?php bp_activity_comment_link(); ?>" class="button acomment-reply bp-primary-action" id="acomment-comment-<?php bp_activity_id(); ?>">
					<?php
					/* translators: %s: number of activity comments */
					printf( esc_html__( 'Comment %s', 'buddy-classic' ), '<span>' . esc_html( number_format_i18n( bp_activity_get_comment_count() ) ) . '</span>' );
					?>
				</a>

			<?php endif; ?>

			<?php if ( bp_activity_can_favorite() ) : ?>

				<?php if ( ! bp_get_activity_is_favorite() ) : ?>

					<a href="<?php bp_activity_favorite_link(); ?>" class="button fav bp-secondary-action"><?php esc_html_e( 'Favorite', 'buddy-classic' ); ?></a>

				<?php else : ?>

					<a href="<?php bp_activity_unfavorite_link(); ?>" class="button unfav bp-secondary-action"><?php esc_html_e( 'Remove Favorite', 'buddy-classic' ); ?></a>

				<?php endif; ?>

			<?php endif; ?>

			<?php
			if ( bp_activity_user_can_delete() ) {
				bp_activity_delete_link();
			}
			?>

			<?php
			/**
			 * Fires at the end of the activity entry meta data area.
			 *
			 * @since 1.2.0
			 */
			do_action( 'bp_activity_entry_meta' );
			?>

		<?php endif; ?>

	</div>

	<?php endif; ?>

	<?php
	/**
	 * Fires before the display of the activity entry comments.
	 *
	 * @since 1.2.0
	 */
	do_action( 'bp_before_activity_entry_comments' );
	?>

	<?php if ( ( bp_activity_get_comment_count() || bp_activity_can_comment() ) || bp_is_single_activity() ) : ?>

		<div class="activity-comments">

			<?php bp_activity_comments(); ?>

			<?php if ( is_user_logged_in() && bp_activity_can_comment() ) : ?>

				<?php get_template_part( 'buddypress/activity/comment-form' ); ?>

			<?php endif; ?>

		</div>

	<?php endif; ?>

	<?php
	/**
	 * Fires after the display of the activity entry comments.
	 *
	 * @since 1.2.0
	 */
	do_action( 'bp_after_activity_entry_comments' );
	?>

</li>

<?php
/**
 * Fires after the display of an activity entry.
 *
 * @since 1.2.0
 */
do_action( 'bp_after_activity_entry' );
