<?php
/**
 * BuddyPress - Users Header
 *
 * Used when cover images are off. Based on bp-legacy
 * members/single/member-header.php (BuddyPress 3.0.0). The theme leaves out
 * the latest update and shows the buttons after the header content.
 *
 * @package BuddyPress
 * @subpackage Buddy_Classic
 */

/**
 * Fires before the display of a member's header.
 *
 * @since 1.2.0
 */
do_action( 'bp_before_member_header' );
?>

<div id="item-header-avatar">
	<a href="<?php bp_displayed_user_link(); ?>">

		<?php bp_displayed_user_avatar( 'type=full' ); ?>

	</a>
</div><!-- #item-header-avatar -->

<div id="item-header-content">

	<?php if ( bp_is_active( 'activity' ) && bp_activity_do_mentions() ) : ?>
		<h2 class="user-nicename">@<?php bp_displayed_user_mentionname(); ?></h2>
	<?php endif; ?>

	<span class="activity"><?php bp_last_activity( bp_displayed_user_id() ); ?></span>

	<?php
	/**
	 * Fires before the display of the member's header meta.
	 *
	 * @since 1.2.0
	 */
	do_action( 'bp_before_member_header_meta' );
	?>

</div><!-- #item-header-content -->

<div id="item-buttons" class="profile">

	<?php
	/**
	 * Fires in the member header actions section.
	 *
	 * @since 1.2.6
	 */
	do_action( 'bp_member_header_actions' );
	?>

</div><!-- #item-buttons -->

<?php
/**
 * Fires after the group header actions section.
 *
 * If you'd like to show specific profile fields here use:
 * bp_member_profile_data( 'field=About Me' ); -- Pass the name of the field
 *
 * @since 1.2.0
 */
do_action( 'bp_profile_header_meta' );

/**
 * Fires after the display of a member's header.
 *
 * @since 1.2.0
 */
do_action( 'bp_after_member_header' );
?>

<div id="template-notices" role="alert" aria-atomic="true">
	<?php
	/** This action is documented in bp-templates/bp-legacy/buddypress/activity/index.php */
	do_action( 'template_notices' );
	?>
</div>
