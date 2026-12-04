<?php
/**
 * BuddyPress - Members Messages Loop
 *
 * Based on bp-legacy members/single/messages/messages-loop.php
 * (BuddyPress 12.0.0). The theme shows each thread as a list instead of a
 * table row; the bulk actions use BuddyPress's bulk management form (the
 * old AJAX actions for this were removed from BuddyPress).
 *
 * @package BuddyPress
 * @subpackage Buddy_Classic
 */

/**
 * Fires before the members messages loop.
 *
 * @since 1.2.0
 */
do_action( 'bp_before_member_messages_loop' );
?>

<?php if ( bp_has_message_threads( bp_ajax_querystring( 'messages' ) ) ) : ?>

	<h2 class="bp-screen-reader-text">
		<?php
		/* translators: accessibility text */
		esc_html_e( 'Messages', 'buddy-classic' );
		?>
	</h2>

	<div class="pagination no-ajax" id="user-pag">

		<div class="pag-count" id="messages-dir-count">
			<?php bp_messages_pagination_count(); ?>
		</div>

		<div class="pagination-links" id="messages-dir-pag">
			<?php bp_messages_pagination(); ?>
		</div>

	</div><!-- .pagination -->

	<?php
	/**
	 * Fires after the members messages pagination display.
	 *
	 * @since 1.2.0
	 */
	do_action( 'bp_after_member_messages_pagination' );
	?>

	<?php
	/**
	 * Fires before the members messages threads.
	 *
	 * @since 1.2.0
	 */
	do_action( 'bp_before_member_messages_threads' );
	?>

	<form action="<?php bp_displayed_user_link( array( bp_get_messages_slug(), bp_current_action(), 'bulk-manage' ) ); ?>" method="post" id="messages-bulk-management">

		<div id="message-threads" class="messages-notices">
			<?php
			while ( bp_message_threads() ) :
				bp_message_thread();
				?>
				<ul id="m-<?php bp_message_thread_id(); ?>" class="<?php bp_message_css_class(); ?> <?php echo bp_message_thread_has_unread() ? 'unread' : 'read'; ?>">
					<li class="thread-count">
						<span class="unread-count"><?php bp_message_thread_unread_count(); ?></span>
					</li>
					<li class="thread-avatar">
						<?php bp_message_thread_avatar(); ?>
					</li>

					<?php if ( 'sentbox' !== bp_current_action() ) : ?>
						<li class="thread-from">
							<?php esc_html_e( 'From:', 'buddy-classic' ); ?> <?php bp_message_thread_from(); ?><br />
							<span class="activity"><?php bp_message_thread_last_post_date(); ?></span>
						</li>
					<?php else : ?>
						<li class="thread-from">
							<?php esc_html_e( 'To:', 'buddy-classic' ); ?> <?php bp_message_thread_to(); ?><br />
							<span class="activity"><?php bp_message_thread_last_post_date(); ?></span>
						</li>
					<?php endif; ?>

					<li class="thread-info">
						<p><a href="<?php bp_message_thread_view_link( bp_get_message_thread_id(), bp_displayed_user_id() ); ?>" title="<?php esc_attr_e( 'View Message', 'buddy-classic' ); ?>"><?php bp_message_thread_subject(); ?></a></p>
						<p class="thread-excerpt"><?php bp_message_thread_excerpt(); ?></p>
					</li>

					<?php
					/**
					 * Fires inside the messages box list to add a new item.
					 *
					 * @since 1.1.0
					 */
					do_action( 'bp_messages_inbox_list_item' );
					?>

					<?php if ( bp_is_active( 'messages', 'star' ) ) : ?>
						<li class="thread-star">
							<?php bp_the_message_star_action_link( array( 'thread_id' => bp_get_message_thread_id() ) ); ?>
						</li>
					<?php endif; ?>

					<li class="thread-options">
						<a class="button confirm" href="<?php bp_message_thread_delete_link( bp_displayed_user_id() ); ?>" title="<?php esc_attr_e( 'Delete Message', 'buddy-classic' ); ?>"><?php esc_html_e( 'Delete', 'buddy-classic' ); ?></a> &nbsp;
						<span class="checkbox">
							<input type="checkbox" name="message_ids[]" id="message_ids_<?php bp_message_thread_id(); ?>" class="message-check" value="<?php bp_message_thread_id(); ?>" />
							<label for="message_ids_<?php bp_message_thread_id(); ?>"><span class="btn"></span><span class="bp-screen-reader-text">
								<?php
								/* translators: accessibility text */
								esc_html_e( 'Select this message', 'buddy-classic' );
								?>
							</span></label>
						</span>

						<?php
						/**
						 * Fires after the thread options links for each message in the messages loop list.
						 *
						 * @since 2.5.0
						 */
						do_action( 'bp_messages_thread_options' );
						?>
					</li>
				</ul>
			<?php endwhile; ?>
		</div><!-- #message-threads -->

		<div class="messages-options-nav">
			<label for="select-all-messages"><input id="select-all-messages" type="checkbox" /> <?php esc_html_e( 'Select all', 'buddy-classic' ); ?></label> &nbsp;
			<?php bp_messages_bulk_management_dropdown(); ?>
		</div><!-- .messages-options-nav -->

		<?php wp_nonce_field( 'messages_bulk_nonce', 'messages_bulk_nonce' ); ?>
	</form>

	<?php
	/**
	 * Fires after the members messages threads.
	 *
	 * @since 1.2.0
	 */
	do_action( 'bp_after_member_messages_threads' );
	?>

	<?php
	/**
	 * Fires and displays member messages options.
	 *
	 * @since 1.2.0
	 */
	do_action( 'bp_after_member_messages_options' );
	?>

<?php else : ?>

	<div id="message" class="info">
		<p><?php esc_html_e( 'Sorry, no messages were found.', 'buddy-classic' ); ?></p>
	</div>

<?php endif; ?>

<?php
/**
 * Fires after the members messages loop.
 *
 * @since 1.2.0
 */
do_action( 'bp_after_member_messages_loop' );
