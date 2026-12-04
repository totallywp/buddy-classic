<?php
/**
 * BuddyPress - Users Activity
 *
 * Based on bp-legacy members/single/activity.php (BuddyPress 12.0.0). The
 * theme shows the activity filter only when the Wall is on, and with the
 * Wall on, the post form on every member's Wall.
 *
 * @package BuddyPress
 * @subpackage Buddy_Classic
 */

?>

<div class="item-list-tabs no-ajax" id="subnav" aria-label="<?php esc_attr_e( 'Member secondary navigation', 'buddy-classic' ); ?>" role="navigation">
	<ul>

		<?php bp_get_options_nav(); ?>

		<?php if ( buddy_classic_extras_active( 'wall' ) ) : ?>

			<li id="activity-filter-select" class="last">
				<label for="activity-filter-by"><?php esc_html_e( 'Show:', 'buddy-classic' ); ?></label>
				<select id="activity-filter-by">
					<option value="-1"><?php esc_html_e( 'Everything', 'buddy-classic' ); ?></option>

					<?php bp_activity_show_filters(); ?>

					<?php
					/**
					 * Fires inside the select input for member activity filter options.
					 *
					 * @since 1.2.0
					 */
					do_action( 'bp_member_activity_filter_options' );
					?>

				</select>
			</li>

		<?php endif; ?>

	</ul>
</div><!-- .item-list-tabs -->

<?php
/**
 * Fires before the display of the member activity post form.
 *
 * @since 1.2.0
 */
do_action( 'bp_before_member_activity_post_form' );

$buddy_classic_show_post_form = buddy_classic_extras_active( 'wall' )
	? ( ! bp_current_action() || bp_is_current_action( 'just-me' ) )
	: bp_is_my_profile();

if ( $buddy_classic_show_post_form ) {
	bp_get_template_part( 'activity/post-form' );
}

/**
 * Fires after the display of the member activity post form.
 *
 * @since 1.2.0
 */
do_action( 'bp_after_member_activity_post_form' );

/**
 * Fires before the display of the member activities list.
 *
 * @since 1.2.0
 */
do_action( 'bp_before_member_activity_content' );
?>

<div class="activity" aria-live="polite" aria-atomic="true" aria-relevant="all">

	<?php bp_get_template_part( 'activity/activity-loop' ); ?>

</div><!-- .activity -->

<?php
/**
 * Fires after the display of the member activities list.
 *
 * @since 1.2.0
 */
do_action( 'bp_after_member_activity_content' );
