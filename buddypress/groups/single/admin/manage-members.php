<?php
/**
 * BuddyPress - Groups Admin - Manage Members
 *
 * Based on bp-legacy groups/single/admin/manage-members.php (BuddyPress
 * 3.0.0). The theme keeps its single-line lists and the "Show Options"
 * toggle for the member actions.
 *
 * @package BuddyPress
 * @subpackage Buddy_Classic
 */

?>

<h2 class="bp-screen-reader-text"><?php esc_html_e( 'Manage Members', 'buddy-classic' ); ?></h2>

<?php
/**
 * Fires before the group manage members admin display.
 *
 * @since 1.1.0
 */
do_action( 'bp_before_group_manage_members_admin' );
?>

<div aria-live="polite" aria-relevant="all" aria-atomic="true">

	<div class="bp-widget group-members-list group-admins-list">
		<h4><?php esc_html_e( 'Administrators', 'buddy-classic' ); ?></h4>

		<?php
		if ( bp_group_has_members(
			array(
				'per_page'   => 15,
				'group_role' => array( 'admin' ),
				'page_arg'   => 'mlpage-admin',
			)
		) ) :
			?>

			<?php if ( bp_group_member_needs_pagination() ) : ?>
				<div class="pagination no-ajax">
					<div class="pag-count"><?php bp_group_member_pagination_count(); ?></div>
					<div class="pagination-links"><?php bp_group_member_admin_pagination(); ?></div>
				</div>
			<?php endif; ?>

			<ul id="admins-list" class="item-list single-line">
				<?php
				while ( bp_group_members() ) :
					bp_group_the_member();
					?>
					<li>
						<?php bp_group_member_avatar_mini(); ?>

						<h5><?php bp_group_member_link(); ?></h5>

						<?php
						/** This action is documented in bp-templates/bp-legacy/buddypress/groups/single/admin/manage-members.php */
						do_action( 'bp_group_manage_members_admin_item', 'admins-list' );
						?>

						<span class="small">
							<?php if ( count( bp_group_admin_ids( false, 'array' ) ) > 1 ) : ?>
								<a class="button confirm admin-demote-to-member" href="<?php bp_group_member_demote_link(); ?>"><?php esc_html_e( 'Demote to Member', 'buddy-classic' ); ?></a>
							<?php endif; ?>

							<?php
							/** This action is documented in bp-templates/bp-legacy/buddypress/groups/single/admin/manage-members.php */
							do_action( 'bp_group_manage_members_admin_actions', 'admins-list' );
							?>
						</span>
					</li>
				<?php endwhile; ?>
			</ul>

		<?php else : ?>

			<div id="message" class="info">
				<p><?php esc_html_e( 'No group administrators were found.', 'buddy-classic' ); ?></p>
			</div>

		<?php endif; ?>
	</div>

	<?php
	if ( bp_group_has_members(
		array(
			'per_page'   => 15,
			'group_role' => array( 'mod' ),
			'page_arg'   => 'mlpage-mod',
		)
	) ) :
		?>
		<div class="bp-widget group-members-list group-mods-list">
			<h4><?php esc_html_e( 'Moderators', 'buddy-classic' ); ?></h4>

			<?php if ( bp_group_member_needs_pagination() ) : ?>
				<div class="pagination no-ajax">
					<div class="pag-count"><?php bp_group_member_pagination_count(); ?></div>
					<div class="pagination-links"><?php bp_group_member_admin_pagination(); ?></div>
				</div>
			<?php endif; ?>

			<ul id="mods-list" class="item-list single-line">
				<?php
				while ( bp_group_members() ) :
					bp_group_the_member();
					?>
					<li>
						<?php bp_group_member_avatar_mini(); ?>

						<h5><?php bp_group_member_link(); ?></h5>

						<?php
						/** This action is documented in bp-templates/bp-legacy/buddypress/groups/single/admin/manage-members.php */
						do_action( 'bp_group_manage_members_admin_item', 'mods-list' );
						?>

						<span class="small">
							<a href="<?php bp_group_member_promote_admin_link(); ?>" class="button confirm mod-promote-to-admin"><?php esc_html_e( 'Promote to Admin', 'buddy-classic' ); ?></a>
							<a class="button confirm mod-demote-to-member" href="<?php bp_group_member_demote_link(); ?>"><?php esc_html_e( 'Demote to Member', 'buddy-classic' ); ?></a>

							<?php
							/** This action is documented in bp-templates/bp-legacy/buddypress/groups/single/admin/manage-members.php */
							do_action( 'bp_group_manage_members_admin_actions', 'mods-list' );
							?>
						</span>
					</li>
				<?php endwhile; ?>
			</ul>
		</div>
	<?php endif; ?>

	<div class="bp-widget group-members-list">
		<h4><?php esc_html_e( 'Members', 'buddy-classic' ); ?></h4>

		<?php
		if ( bp_group_has_members(
			array(
				'per_page'       => 15,
				'exclude_banned' => 0,
			)
		) ) :
			?>

			<?php if ( bp_group_member_needs_pagination() ) : ?>
				<div class="pagination no-ajax">
					<div id="member-count" class="pag-count"><?php bp_group_member_pagination_count(); ?></div>
					<div id="member-admin-pagination" class="pagination-links"><?php bp_group_member_admin_pagination(); ?></div>
				</div>
			<?php endif; ?>

			<ul id="members-list" class="item-list single-line" aria-live="assertive" aria-relevant="all">
				<?php
				while ( bp_group_members() ) :
					bp_group_the_member();
					?>
					<li class="<?php bp_group_member_css_class(); ?>">
						<?php bp_group_member_avatar_mini(); ?>

						<h5>
							<?php bp_group_member_link(); ?>
							<?php if ( bp_get_group_member_is_banned() ) : ?>
								<span class="banned"><?php esc_html_e( '(banned)', 'buddy-classic' ); ?></span>
							<?php endif; ?>
						</h5>

						<?php
						/** This action is documented in bp-templates/bp-legacy/buddypress/groups/single/admin/manage-members.php */
						do_action( 'bp_group_manage_members_admin_item', 'members-list' );
						?>

						<a class="show-options" href="#"><?php esc_html_e( 'Show Options', 'buddy-classic' ); ?></a>
						<span class="small inactive">

							<?php if ( bp_get_group_member_is_banned() ) : ?>

								<a href="<?php bp_group_member_unban_link(); ?>" class="button confirm member-unban"><?php esc_html_e( 'Remove Ban', 'buddy-classic' ); ?></a>

							<?php else : ?>

								<a href="<?php bp_group_member_ban_link(); ?>" class="button confirm member-ban"><?php esc_html_e( 'Kick &amp; Ban', 'buddy-classic' ); ?></a>
								<a href="<?php bp_group_member_promote_mod_link(); ?>" class="button confirm member-promote-to-mod"><?php esc_html_e( 'Promote to Mod', 'buddy-classic' ); ?></a>
								<a href="<?php bp_group_member_promote_admin_link(); ?>" class="button confirm member-promote-to-admin"><?php esc_html_e( 'Promote to Admin', 'buddy-classic' ); ?></a>

							<?php endif; ?>

							<a href="<?php bp_group_member_remove_link(); ?>" class="button confirm"><?php esc_html_e( 'Remove from group', 'buddy-classic' ); ?></a>

							<?php
							/** This action is documented in bp-templates/bp-legacy/buddypress/groups/single/admin/manage-members.php */
							do_action( 'bp_group_manage_members_admin_actions', 'members-list' );
							?>
						</span>
					</li>
				<?php endwhile; ?>
			</ul>

		<?php else : ?>

			<div id="message" class="info">
				<p><?php esc_html_e( 'This group has no members.', 'buddy-classic' ); ?></p>
			</div>

		<?php endif; ?>
	</div>

</div>

<?php
/**
 * Fires after the group manage members admin display.
 *
 * @since 1.1.0
 */
do_action( 'bp_after_group_manage_members_admin' );
