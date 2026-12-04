<?php
/**
 * BuddyPress - Groups Send Invites
 *
 * Based on bp-legacy groups/single/send-invites.php (BuddyPress 3.0.0). The
 * theme keeps the invite list in this file (no paginated invites-loop.php)
 * and wraps the member name in #item-content.
 *
 * @package BuddyPress
 * @subpackage Buddy_Classic
 */

/**
 * Fires before the send invites content.
 *
 * @since 1.1.0
 */
do_action( 'bp_before_group_send_invites_content' );
?>

<?php if ( ! bp_is_active( 'friends' ) ) : ?>

	<div id="message" class="info">
		<p class="notice"><?php esc_html_e( 'Group invitations can only be extended to friends.', 'buddy-classic' ); ?></p>
	</div>

<?php elseif ( bp_get_new_group_invite_friend_list() ) : ?>

	<h2 class="bp-screen-reader-text"><?php esc_html_e( 'Send invites', 'buddy-classic' ); ?></h2>

	<?php /* 'send-invite-form' is important for AJAX support */ ?>
	<form action="<?php bp_group_send_invite_form_action(); ?>" method="post" id="send-invite-form" class="standard-form">

		<div class="left-menu">

			<div id="invite-list">
				<ul>
					<?php bp_new_group_invite_friend_list(); ?>
				</ul>

				<?php wp_nonce_field( 'groups_invite_uninvite_user', '_wpnonce_invite_uninvite_user' ); ?>
			</div>

		</div><!-- .left-menu -->

		<div class="main-column" aria-live="polite" aria-atomic="false" aria-relevant="all">

			<div id="message" class="info">
				<p><?php esc_html_e( 'Select people to invite from your friends list.', 'buddy-classic' ); ?></p>
			</div>

			<?php
			/**
			 * Fires before the display of the group send invites list.
			 *
			 * @since 1.1.0
			 */
			do_action( 'bp_before_group_send_invites_list' );
			?>

			<?php /* The ID 'friend-list' is important for AJAX support. */ ?>
			<ul id="friend-list" class="item-list groups">
				<?php if ( bp_group_has_invites() ) : ?>

					<?php
					while ( bp_group_invites() ) :
						bp_group_the_invite();
						?>

						<li id="<?php bp_group_invite_item_id(); ?>">
							<?php bp_group_invite_user_avatar(); ?>
							<div id="item-content" class="groups">
								<h5><?php bp_group_invite_user_link(); ?></h5>
								<span class="activity"><?php bp_group_invite_user_last_active(); ?></span>

								<?php
								/**
								 * Fires inside the invite item listing.
								 *
								 * @since 1.1.0
								 */
								do_action( 'bp_group_send_invites_item' );
								?>
							</div>
							<div class="action">
								<a class="button remove" href="<?php bp_group_invite_user_remove_invite_url(); ?>" id="<?php bp_group_invite_item_id(); ?>"><?php esc_html_e( 'Remove Invite', 'buddy-classic' ); ?></a>

								<?php
								/**
								 * Fires inside the action area for a send invites item.
								 *
								 * @since 1.1.0
								 */
								do_action( 'bp_group_send_invites_item_action' );
								?>
							</div>
						</li>

					<?php endwhile; ?>

				<?php endif; ?>
			</ul><!-- #friend-list -->

			<?php
			/**
			 * Fires after the display of the group send invites list.
			 *
			 * @since 1.1.0
			 */
			do_action( 'bp_after_group_send_invites_list' );
			?>

		</div><!-- .main-column -->

		<div class="clear"></div>

		<div class="submit">
			<input type="submit" name="submit" id="submit" value="<?php esc_attr_e( 'Send Invites', 'buddy-classic' ); ?>" />
		</div>

		<?php wp_nonce_field( 'groups_send_invites', '_wpnonce_send_invites' ); ?>

		<?php /* This is important, don't forget it */ ?>
		<input type="hidden" name="group_id" id="group_id" value="<?php bp_group_id(); ?>" />

	</form><!-- #send-invite-form -->

<?php elseif ( ! bp_get_total_friend_count( bp_loggedin_user_id() ) ) : ?>

	<div id="message" class="info">
		<p class="notice"><?php esc_html_e( 'Group invitations can only be extended to friends.', 'buddy-classic' ); ?></p>
		<p class="message-body"><?php esc_html_e( "Once you've made some friendships, you'll be able to invite those members to this group.", 'buddy-classic' ); ?></p>
	</div>

<?php else : ?>

	<div id="message" class="info">
		<p class="notice"><?php esc_html_e( 'All of your friends already belong to this group.', 'buddy-classic' ); ?></p>
	</div>

<?php endif; ?>

<?php
/**
 * Fires after the send invites content.
 *
 * @since 1.1.0
 */
do_action( 'bp_after_group_send_invites_content' );
