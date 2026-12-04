<?php
/**
 * BuddyPress - Groups Admin - Group Settings
 *
 * Based on bp-legacy groups/single/admin/group-settings.php (BuddyPress
 * 3.0.0). The theme keeps its h4 headings, bold option names and
 * separators instead of fieldsets.
 *
 * @package BuddyPress
 * @subpackage Buddy_Classic
 */

$buddy_classic_statuses = array(
	'public'  => array(
		'label' => __( 'This is a public group', 'buddy-classic' ),
		'items' => array(
			__( 'Any site member can join this group.', 'buddy-classic' ),
			__( 'This group will be listed in the groups directory and in search results.', 'buddy-classic' ),
			__( 'Group content and activity will be visible to any site member.', 'buddy-classic' ),
		),
	),
	'private' => array(
		'label' => __( 'This is a private group', 'buddy-classic' ),
		'items' => array(
			__( 'Only users who request membership and are accepted can join the group.', 'buddy-classic' ),
			__( 'This group will be listed in the groups directory and in search results.', 'buddy-classic' ),
			__( 'Group content and activity will only be visible to members of the group.', 'buddy-classic' ),
		),
	),
	'hidden'  => array(
		'label' => __( 'This is a hidden group', 'buddy-classic' ),
		'items' => array(
			__( 'Only users who are invited can join the group.', 'buddy-classic' ),
			__( 'This group will not be listed in the groups directory or search results.', 'buddy-classic' ),
			__( 'Group content and activity will only be visible to members of the group.', 'buddy-classic' ),
		),
	),
);

$buddy_classic_group_types = bp_groups_get_group_types( array( 'show_in_create_screen' => true ), 'objects' );
?>

<h2 class="bp-screen-reader-text"><?php esc_html_e( 'Manage Group Settings', 'buddy-classic' ); ?></h2>

<?php
/**
 * Fires before the group settings admin display.
 *
 * @since 1.1.0
 */
do_action( 'bp_before_group_settings_admin' );
?>

<h4><?php esc_html_e( 'Privacy Options', 'buddy-classic' ); ?></h4>

<div class="radio">
	<?php foreach ( $buddy_classic_statuses as $buddy_classic_status => $buddy_classic_status_text ) : ?>
		<label for="group-status-<?php echo esc_attr( $buddy_classic_status ); ?>">
			<input type="radio" name="group-status" id="group-status-<?php echo esc_attr( $buddy_classic_status ); ?>" value="<?php echo esc_attr( $buddy_classic_status ); ?>"<?php bp_group_show_status_setting( $buddy_classic_status ); ?> aria-describedby="<?php echo esc_attr( $buddy_classic_status ); ?>-group-description" />
			<strong><?php echo esc_html( $buddy_classic_status_text['label'] ); ?></strong>
			<ul id="<?php echo esc_attr( $buddy_classic_status ); ?>-group-description">
				<?php foreach ( $buddy_classic_status_text['items'] as $buddy_classic_item ) : ?>
					<li><?php echo esc_html( $buddy_classic_item ); ?></li>
				<?php endforeach; ?>
			</ul>
		</label>
	<?php endforeach; ?>
</div>

<hr />

<?php if ( $buddy_classic_group_types ) : ?>

	<h4><?php esc_html_e( 'Group Types', 'buddy-classic' ); ?></h4>

	<p><?php esc_html_e( 'Select the types this group should be a part of.', 'buddy-classic' ); ?></p>

	<?php foreach ( $buddy_classic_group_types as $buddy_classic_type ) : ?>
		<div class="checkbox">
			<label for="<?php echo esc_attr( 'group-type-' . $buddy_classic_type->name ); ?>">
				<input type="checkbox" name="group-types[]" id="<?php echo esc_attr( 'group-type-' . $buddy_classic_type->name ); ?>" value="<?php echo esc_attr( $buddy_classic_type->name ); ?>" <?php checked( bp_groups_has_group_type( bp_get_current_group_id(), $buddy_classic_type->name ) ); ?>/>
				<strong><?php echo esc_html( $buddy_classic_type->labels['name'] ); ?></strong>
				<?php if ( ! empty( $buddy_classic_type->description ) ) : ?>
					&ndash; <span class="bp-group-type-desc"><?php echo esc_html( $buddy_classic_type->description ); ?></span>
				<?php endif; ?>
			</label>
		</div>
	<?php endforeach; ?>

	<hr />

<?php endif; ?>

<?php if ( bp_is_active( 'groups', 'invitations' ) ) : ?>

	<h4><?php esc_html_e( 'Group Invitations', 'buddy-classic' ); ?></h4>

	<p><?php esc_html_e( 'Which members of this group are allowed to invite others?', 'buddy-classic' ); ?></p>

	<div class="radio">
		<label for="group-invite-status-members">
			<input type="radio" name="group-invite-status" id="group-invite-status-members" value="members"<?php bp_group_show_invite_status_setting( 'members' ); ?> />
			<strong><?php esc_html_e( 'All group members', 'buddy-classic' ); ?></strong>
		</label>

		<label for="group-invite-status-mods">
			<input type="radio" name="group-invite-status" id="group-invite-status-mods" value="mods"<?php bp_group_show_invite_status_setting( 'mods' ); ?> />
			<strong><?php esc_html_e( 'Group admins and mods only', 'buddy-classic' ); ?></strong>
		</label>

		<label for="group-invite-status-admins">
			<input type="radio" name="group-invite-status" id="group-invite-status-admins" value="admins"<?php bp_group_show_invite_status_setting( 'admins' ); ?> />
			<strong><?php esc_html_e( 'Group admins only', 'buddy-classic' ); ?></strong>
		</label>
	</div>

	<hr />

<?php endif; ?>

<?php
/**
 * Fires after the group settings admin display.
 *
 * @since 1.1.0
 */
do_action( 'bp_after_group_settings_admin' );
?>

<input type="submit" value="<?php esc_attr_e( 'Save Changes', 'buddy-classic' ); ?>" id="save" name="save" />
<?php wp_nonce_field( 'groups_edit_group_settings' ); ?>
