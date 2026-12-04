<?php
/**
 * BuddyPress - Groups Header
 *
 * Used when cover images are off. Based on bp-legacy
 * groups/single/group-header.php (BuddyPress 12.0.0). The theme keeps the
 * h3 headings and the buttons after the header content.
 *
 * @package BuddyPress
 * @subpackage Buddy_Classic
 */

/**
 * Fires before the display of a group's header.
 *
 * @since 1.2.0
 */
do_action( 'bp_before_group_header' );
?>

<div id="item-actions">

	<?php if ( bp_group_is_visible() ) : ?>

		<h3><?php esc_html_e( 'Group Admins', 'buddy-classic' ); ?></h3>

		<?php
		bp_group_list_admins();

		/**
		 * Fires after the display of the group's administrators.
		 *
		 * @since 1.1.0
		 */
		do_action( 'bp_after_group_menu_admins' );

		if ( bp_group_has_moderators() ) :

			/**
			 * Fires before the display of the group's moderators, if there are any.
			 *
			 * @since 1.1.0
			 */
			do_action( 'bp_before_group_menu_mods' );
			?>

			<h3><?php esc_html_e( 'Group Mods', 'buddy-classic' ); ?></h3>

			<?php
			bp_group_list_mods();

			/**
			 * Fires after the display of the group's moderators, if there are any.
			 *
			 * @since 1.1.0
			 */
			do_action( 'bp_after_group_menu_mods' );

		endif;
		?>

	<?php endif; ?>

</div><!-- #item-actions -->

<?php if ( ! bp_disable_group_avatar_uploads() ) : ?>
	<div id="item-header-avatar">
		<a href="<?php bp_group_url(); ?>" title="<?php echo esc_attr( bp_get_group_name() ); ?>">

			<?php bp_group_avatar(); ?>

		</a>
	</div><!-- #item-header-avatar -->
<?php endif; ?>

<div id="item-header-content">

	<span class="highlight"><?php bp_group_type(); ?></span>
	<span class="activity">
		<?php
		/* translators: %s: last activity timestamp (e.g. "1 hour ago") */
		printf( esc_html__( 'active %s', 'buddy-classic' ), esc_html( bp_get_group_last_active() ) );
		?>
	</span>

	<?php
	/**
	 * Fires before the display of the group's header meta.
	 *
	 * @since 1.2.0
	 */
	do_action( 'bp_before_group_header_meta' );
	?>

	<div id="item-meta">

		<?php bp_group_description(); ?>

		<?php bp_group_type_list(); ?>

		<?php
		/**
		 * Fires after the group header actions section.
		 *
		 * @since 1.2.0
		 */
		do_action( 'bp_group_header_meta' );
		?>

	</div>
</div><!-- #item-header-content -->

<div id="item-buttons" class="group">

	<?php
	/**
	 * Fires in the group header actions section.
	 *
	 * @since 1.2.6
	 */
	do_action( 'bp_group_header_actions' );
	?>

</div><!-- #item-buttons -->

<?php
/**
 * Fires after the display of a group's header.
 *
 * @since 1.2.0
 */
do_action( 'bp_after_group_header' );
?>

<div id="template-notices" role="alert" aria-atomic="true">
	<?php
	/** This action is documented in bp-templates/bp-legacy/buddypress/activity/index.php */
	do_action( 'template_notices' );
	?>
</div>
