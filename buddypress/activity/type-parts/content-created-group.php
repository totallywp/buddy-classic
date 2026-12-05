<?php
/**
 * BuddyPress - `created_group` activity type content part.
 *
 * Based on BuddyPress 14's legacy content-created-group.php. The only changes:
 * the group photo has the group's name as its alt text, so the link around
 * it has a name for screen readers (BuddyPress leaves the alt empty), and the
 * cover image link, which repeats the group link, is out of the tab order.
 *
 * @package BuddyPress
 * @subpackage Buddy_Classic
 */

?>
<div class="bp-group-activity-preview">

	<?php if ( bp_activity_has_generated_content_part( 'group_cover_image' ) ) : ?>
		<div class="bp-group-preview-cover">
			<a href="<?php bp_activity_generated_content_part( 'group_url' ); ?>" tabindex="-1" aria-hidden="true">
				<img src="<?php bp_activity_generated_content_part( 'group_cover_image' ); ?>" alt=""/>
			</a>
		</div>
	<?php endif; ?>

	<div class="bp-group-short-description">
		<?php if ( bp_activity_has_generated_content_part( 'group_profile_photo' ) ) : ?>
			<div class="bp-group-avatar-content <?php echo bp_activity_has_generated_content_part( 'group_cover_image' ) ? 'has-cover-image' : ''; ?>">
				<a href="<?php bp_activity_generated_content_part( 'group_url' ); ?>">
					<img src="<?php bp_activity_generated_content_part( 'group_profile_photo' ); ?>" class="profile-photo avatar aligncenter" alt="<?php echo esc_attr( wp_strip_all_tags( bp_activity_get_generated_content_part( 'group_name' ) ) ); ?>"/>
				</a>
			</div>
		<?php endif; ?>

		<p class="bp-group-short-description-title">
			<a href="<?php bp_activity_generated_content_part( 'group_url' ); ?>"><?php bp_activity_generated_content_part( 'group_name' ); ?></a>
		</p>

		<div class="bp-profile-button">
			<a href="<?php bp_activity_generated_content_part( 'group_url' ); ?>" class="button large primary button-primary" role="button"><?php esc_html_e( 'View group', 'buddy-classic' ); ?></a>
		</div>
	</div>
</div>
