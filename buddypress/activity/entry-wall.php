<?php
/**
 * BuddyPress - Activity Stream (Single Item), with the Wall on
 *
 * This template is used by activity-loop.php and AJAX functions to show
 * each activity.
 *
 * Based on bp-legacy activity/entry.php (BuddyPress 12.0.0), plus the
 * Wall's "in reply to" line, Like/Unlike buttons and likes list. Loaded
 * only when the Wall of the Buddy Extras plugin is on (entry.php).
 *
 * @package BuddyPress
 * @subpackage Buddy_Classic
 */

/** This action is documented in buddypress/activity/entry-default.php */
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

		<?php if ( 'activity_comment' === bp_get_activity_type() ) : ?>

			<div class="activity-inreplyto">
				<strong><?php esc_html_e( 'In reply to: ', 'buddy-classic' ); ?></strong><?php bp_activity_parent_content(); ?> <a href="<?php bp_activity_thread_permalink(); ?>" class="view" title="<?php esc_attr_e( 'View Thread / Permalink', 'buddy-classic' ); ?>"><?php esc_html_e( 'View', 'buddy-classic' ); ?></a>
			</div>

		<?php endif; ?>

		<?php if ( bp_activity_has_content() ) : ?>

			<div class="activity-inner">

				<?php bp_get_template_part( 'activity/type-parts/content', bp_activity_type_part() ); ?>

			</div>

		<?php endif; ?>

		<?php
		/** This action is documented in buddypress/activity/entry-default.php */
		do_action( 'bp_activity_entry_content' );
		?>

	</div>

	<?php if ( is_user_logged_in() ) : ?>

		<div class="activity-meta">

			<?php if ( bp_activity_can_favorite() ) : ?>

				<?php if ( ! bp_get_activity_is_favorite() ) : ?>

					<a href="<?php bp_activity_favorite_link(); ?>" class="button fav bp-secondary-action" title="<?php esc_attr_e( 'Like', 'buddy-classic' ); ?>"><?php esc_html_e( 'Like', 'buddy-classic' ); ?></a>

				<?php else : ?>

					<a href="<?php bp_activity_unfavorite_link(); ?>" class="button unfav bp-secondary-action" title="<?php esc_attr_e( 'Unlike', 'buddy-classic' ); ?>"><?php esc_html_e( 'Unlike', 'buddy-classic' ); ?></a>

				<?php endif; ?>

			<?php endif; ?>

			<?php if ( bp_activity_user_can_delete() ) : ?>

				<?php bp_activity_delete_link(); ?>

			<?php endif; ?>

			<?php if ( bp_activity_can_comment() ) : ?>

				<a href="<?php bp_activity_comment_link(); ?>" class="button acomment-reply bp-primary-action" id="acomment-comment-<?php bp_activity_id(); ?>">
					<?php
					/* translators: %s: number of activity comments */
					printf( esc_html__( 'Comment %s', 'buddy-classic' ), '<span>' . esc_html( number_format_i18n( bp_activity_get_comment_count() ) ) . '</span>' );
					?>
				</a>

			<?php endif; ?>

			<?php
			/** This action is documented in buddypress/activity/entry-default.php */
			do_action( 'bp_activity_entry_meta' );
			?>

		</div>

	<?php endif; ?>

	<?php
	/** This action is documented in buddypress/activity/entry-default.php */
	do_action( 'bp_before_activity_entry_comments' );
	?>

	<?php if ( ( is_user_logged_in() && bp_activity_can_comment() ) || bp_activity_get_comment_count() || bp_is_single_activity() || ( function_exists( 'buddy_extras_wall_has_likes' ) && buddy_extras_wall_has_likes( bp_get_activity_id() ) ) ) : ?>

		<div class="activity-comments">

			<?php if ( ! ( bp_activity_can_comment() ) || ! bp_activity_get_comment_count() ) : ?>

				<?php
				if ( function_exists( 'buddy_extras_wall_likes' ) ) {
					buddy_extras_wall_likes();
				}
				?>

			<?php else : ?>

				<?php bp_activity_comments(); ?>

			<?php endif; ?>

			<?php if ( is_user_logged_in() && bp_activity_can_comment() ) : ?>

				<?php get_template_part( 'buddypress/activity/comment-form' ); ?>

			<?php endif; ?>

		</div>

	<?php endif; ?>

	<?php
	/** This action is documented in buddypress/activity/entry-default.php */
	do_action( 'bp_after_activity_entry_comments' );
	?>

</li>

<?php
/** This action is documented in buddypress/activity/entry-default.php */
do_action( 'bp_after_activity_entry' );
