<?php

/**
 * BuddyPress - Users Activity
 *
 * @package BuddyPress
 * @subpackage Buddy_Classic
 */

?>

<div class="item-list-tabs no-ajax" id="subnav" role="navigation">
	<ul>

		<?php bp_get_options_nav(); ?>

		<?php if ( BUDDY_CLASSIC_WALL_ENABLED ) : ?>

		<li id="activity-filter-select" class="last">
			<label for="activity-filter-by"><?php esc_html_e( 'Show:', 'buddy-classic' ); ?></label>
			<select id="activity-filter-by">
				<option value="-1"><?php esc_html_e( 'Everything', 'buddy-classic' ); ?></option>
				<option value="activity_update"><?php esc_html_e( 'Updates', 'buddy-classic' ); ?></option>

				<?php
				if ( ! bp_is_current_action( 'groups' ) ) :
					if ( bp_is_active( 'blogs' ) ) : ?>

						<option value="new_blog_post"><?php esc_html_e( 'Posts', 'buddy-classic' ); ?></option>
						<option value="new_blog_comment"><?php esc_html_e( 'Comments', 'buddy-classic' ); ?></option>

						<?php
					endif;

					if ( bp_is_active( 'friends' ) ) : ?>

						<option value="friendship_accepted,friendship_created"><?php esc_html_e( 'Friendships', 'buddy-classic' ); ?></option>

					<?php endif;

				endif;

				if ( bp_is_active( 'forums' ) ) : ?>

					<option value="new_forum_topic"><?php esc_html_e( 'Forum Topics', 'buddy-classic' ); ?></option>
					<option value="new_forum_post"><?php esc_html_e( 'Forum Replies', 'buddy-classic' ); ?></option>

				<?php endif;

				if ( bp_is_active( 'groups' ) ) : ?>

					<option value="created_group"><?php esc_html_e( 'New Groups', 'buddy-classic' ); ?></option>
					<option value="joined_group"><?php esc_html_e( 'Group Memberships', 'buddy-classic' ); ?></option>

				<?php endif;

				do_action( 'bp_member_activity_filter_options' ); ?>

			</select>
		</li>

		<?php endif; ?>

	</ul>
</div><!-- .item-list-tabs -->

<?php do_action( 'bp_before_member_activity_post_form' ) ?>

<?php if ( BUDDY_CLASSIC_WALL_ENABLED && ( '' == bp_current_action() || 'just-me' == bp_current_action() )
			|| ! BUDDY_CLASSIC_WALL_ENABLED && bp_is_my_profile() ) : ?>

	<?php bp_get_template_part( 'activity/post-form' ) ?>

<?php endif; ?>

<?php do_action( 'bp_after_member_activity_post_form' ) ?>

<?php do_action( 'bp_before_member_activity_content' ) ?>

<div class="activity" role="main">

	<?php bp_get_template_part( 'activity/activity-loop' ) ?>

</div><!-- .activity -->

<?php do_action( 'bp_after_member_activity_content' ) ?>
