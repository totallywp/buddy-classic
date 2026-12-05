<?php
/**
 * BuddyPress - `new_avatar` activity type content part.
 *
 * Based on BuddyPress 14's legacy content-new-avatar.php. The only changes:
 * the profile photo has the member's name as its alt text, so the link around
 * it has a name for screen readers (BuddyPress leaves the alt empty), and the
 * cover image link, which repeats the profile link, is out of the tab order.
 *
 * @package BuddyPress
 * @subpackage Buddy_Classic
 */

?>
<div class="bp-member-activity-preview">

	<?php if ( bp_activity_has_generated_content_part( 'user_cover_image' ) ) : ?>
		<div class="bp-member-preview-cover">
			<a href="<?php bp_activity_generated_content_part( 'user_url' ); ?>" tabindex="-1" aria-hidden="true">
				<img src="<?php bp_activity_generated_content_part( 'user_cover_image' ); ?>" alt=""/>
			</a>
		</div>
	<?php endif; ?>

	<div class="bp-member-short-description">
		<?php if ( bp_activity_has_generated_content_part( 'user_profile_photo' ) ) : ?>
			<div class="bp-member-avatar-content <?php echo bp_activity_has_generated_content_part( 'user_cover_image' ) ? 'has-cover-image' : ''; ?>">
				<a href="<?php bp_activity_generated_content_part( 'user_url' ); ?>">
					<img src="<?php bp_activity_generated_content_part( 'user_profile_photo' ); ?>" class="profile-photo avatar aligncenter" alt="<?php echo esc_attr( wp_strip_all_tags( bp_activity_get_generated_content_part( 'user_display_name' ) ) ); ?>"/>
				</a>
			</div>
		<?php endif; ?>

		<p class="bp-member-short-description-title">
			<a href="<?php bp_activity_generated_content_part( 'user_url' ); ?>"><?php bp_activity_generated_content_part( 'user_display_name' ); ?></a>
		</p>

		<p class="bp-member-nickname">
			<a href="<?php is_user_logged_in() ? bp_activity_generated_content_part( 'user_mention_url' ) : bp_activity_generated_content_part( 'user_url' ); ?>">@<?php bp_activity_generated_content_part( 'user_mention_name' ); ?></a>
		</p>

		<div class="bp-profile-button">
			<a href="<?php bp_activity_generated_content_part( 'user_url' ); ?>" class="button large primary button-primary" role="button"><?php esc_html_e( 'View Profile', 'buddy-classic' ); ?></a>
		</div>
	</div>
</div>
