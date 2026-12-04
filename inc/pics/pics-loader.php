<?php

/**
 * buddy_classic_pics is a BuddyPress plugin combining user activity feeds with photo uploading
 *
 * Since 3.0, we use the BP components API
 *
 * @package WordPress
 * @subpackage Buddy_Classic
 * @since BuddyBoss 2.0
 */

// Indicate whether to show debug msgs on screen
if ( ! defined( 'BUDDY_CLASSIC_PICS_SLUG' ) ) {
	define( 'BUDDY_CLASSIC_PICS_SLUG', buddy_classic_legacy_constant( 'BUDDYBOSS_PICS_SLUG', 'pictures' ) );
}

require_once __DIR__ . '/class-buddy-classic-pics.php';

/**
 * Generate content for our picture grid
 *
 * @since BuddyBoss 2.0
 * @todo    Update the theme file (members/single/pictures.php) and create a WordPress like loop for the images
					e.g.
					<?php if ( buddy_classic_picgrid_has_pics() ): while( buddy_classic_picgrid_has_pics() ): ?>
						<?php buddy_classic_picgrid_thumbnail(); ?>
						- and -
						<a href="<?php buddy_classic_picgrid_fullsize_url(); ?>" title="<?php buddy_classic_picgrid_image_title(); ?>">
							<img src="<?php buddy_classic_picgrid_thumbnail_url(); ?>" width="<?php buddy_classic_picgrid_thumbnail_width(); ?>" height="<?php buddy_classic_picgrid_thumbnail_height(); ?>" />
						</a>
					<?php endwhile; endif; ?>


					(need to rename these for clarity, I think they're too long (JP))

 * functions to create:

					buddy_classic_picgrid_has_pics()                            For the if/while WordPress style loop
					buddy_classic_picgrid_attachment_id()                   Returns the ID of the current image
					buddy_classic_picgrid_thumbnail()                           Echo '<li><a><img>' tags for you of the current thumbnail
					buddy_classic_picgrid_thumbnail_url()                   Echos the url location of the current thumbnail
					buddy_classic_get_picgrid_thumbnail_url()           Returns the url location of the current thumbnail
					buddy_classic_picgrid_thumbnail_width()             Echos the current thumbnail width
					buddy_classic_get_picgrid_thumbnail_width()     Returns the current thumbnail width
					buddy_classic_picgrid_thumbnail_height()            Echos the current thumbnail height
					buddy_classic_get_picgrid_thumbnail_height()    Returns the current thumbnail height
					buddy_classic_picgrid_fullsize_url()                    Echos the url location of the current full size image
					buddy_classic_get_picgrid_fullsize_url()            Returns the url location of the current thumbnail
					buddy_classic_picgrid_fullsize_width()              Echos the current full size image width
					buddy_classic_get_picgrid_fullsize_width()      Returns the current full size image width
					buddy_classic_picgrid_fullsize_height()             Echos the current full size image height
					buddy_classic_get_picgrid_fullsize_height()     Returns the current full size image height
 */
function buddy_classic_pics_screen_picture_grid_content() {
	global $bp, $wpdb, $buddy_classic_pics;

	$wpdb->show_errors = BUDDY_CLASSIC_DEBUG;

	// $img_size = is_active_sidebar( 'Profile' ) ? 'buddy_classic_pic_med' : 'buddy_classic_pic_wide';
	$img_size = 'buddy_classic_pic_wide';

	$gallery_class = is_active_sidebar( 'Profile' ) ? 'gallery has-sidebar' : 'gallery';

	$user_id             = (int) $bp->displayed_user->id;
	$activity_table      = bp_core_get_table_prefix() . 'bp_activity';
	$activity_meta_table = bp_core_get_table_prefix() . 'bp_activity_meta';

	$buddy_classic_pics->grid_num_pics = buddy_classic_pics_count_user_pictures( $user_id );

	// Page number of the grid: a read-only listing parameter.
	$buddy_classic_pics->grid_current_page = isset( $_GET['page'] ) ? absint( $_GET['page'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination.

	// Retrieve the activity posts that have pictures associated with them.
	// Spam is never listed; items hidden from the site-wide stream (for
	// example from a private group) only for the member and moderators, as
	// BuddyPress does on a profile.
	$pics = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT a.*, am.meta_value, am2.meta_value as privacy FROM %i a
				INNER JOIN %i am ON a.id = am.activity_id
				LEFT JOIN (SELECT activity_id, meta_key, meta_value FROM %i
				WHERE meta_key = 'activityprivacy') am2 ON a.id = am2.activity_id
				WHERE a.user_id = %d
				AND am.meta_key = 'buddy_classic_pics_aid'
				AND a.is_spam = 0
				AND ( a.hide_sitewide = 0 OR %d = 1 )
				ORDER BY a.date_recorded DESC",
			$activity_table,
			$activity_meta_table,
			$activity_meta_table,
			$user_id,
			buddy_classic_pics_can_see_hidden( $user_id ) ? 1 : 0
		),
		ARRAY_A
	);

	$buddy_classic_pics->grid_pagination = new Buddy_Classic_Paginated( $pics, $buddy_classic_pics->grid_pics_per_page, $buddy_classic_pics->grid_current_page );

	buddy_classic_log( $pics );

	// If we have results let's print out a simple grid
	if ( ! empty( $pics ) ) {
		$buddy_classic_pics->grid_had_pics = true;
		$buddy_classic_pics->grid_num_pics = count( $pics );

		/**
		 * DEBUG
		 */
		// echo '<br/><br/><div style="display:block;background:#f0f0f0;border:2px solid #ccc;margin:20px;padding:15px;color:#333;"><pre>';
		// var_dump( $pics );
		// echo '</pre></div><hr/><br/><br/><br/><br/>';
		// die;

		$html_grid = '<ul class="' . esc_attr( $gallery_class ) . '" id="buddyboss-pics-grid">' . "\n";

		foreach ( $pics as $pic ) {
			/**
			 * DEBUG
			 */
			// echo '<br/><br/><div style="display:block;background:#f0f0f0;border:2px solid #ccc;margin:20px;padding:15px;color:#333;"><pre>';
			// var_dump( bp_activity_get_permalink($pic['id']), $pic );
			// echo '</pre></div><hr/><br/><br/><br/><br/>';
			// die;

			// BP ACTIVITY PRIVACY FIX
			if ( function_exists( 'bp_activity_privacy_add_js' ) ) {
				$is_super_admin       = is_super_admin();
				$bp_displayed_user_id = bp_displayed_user_id();
				$bp_loggedin_user_id  = bp_loggedin_user_id();
				if ( 'loggedin' == $pic['privacy'] && ! $bp_loggedin_user_id ) {
						continue;
				}
				if ( 'friends' == $pic['privacy'] && ! friends_check_friendship( $bp_loggedin_user_id, $bp_displayed_user_id ) ) {
						continue;
				}
				if ( 'groupfriends' == $pic['privacy'] && ( ! friends_check_friendship( $bp_loggedin_user_id, $bp_displayed_user_id || ! groups_is_user_member( $bp_loggedin_user_id, $bp_displayed_user_id ) ) ) ) {
						continue;
				}
				if ( 'grouponly' == $pic['privacy'] && ! groups_is_user_member( $bp_loggedin_user_id, $bp_displayed_user_id ) ) {
						continue;
				}
				if ( 'groupmoderators' == $pic['privacy'] && ! groups_is_user_mod( $bp_loggedin_user_id, $bp_displayed_user_id ) ) {
						continue;
				}
				if ( 'groupadmins' == $pic['privacy'] && ! groups_is_user_admin( $bp_loggedin_user_id, $bp_displayed_user_id ) ) {
						continue;
				}
				if ( 'adminsonly' == $pic['privacy'] && ! $is_super_admin ) {
						continue;
				}
				if ( 'onlyme' == $pic['privacy'] && $bp_loggedin_user_id != $bp_displayed_user_id ) {
						continue;
				}
			}
			$attachment_id = isset( $pic['meta_value'] ) ? (int) $pic['meta_value'] : 0;

			// Make sure we have a valid attachment ID
			if ( $attachment_id > 0 ) {
				// Let's get the permalink of this attachment to show within a lightbox
				$permalink = bp_activity_get_permalink( $pic['id'] );
				$ajax_link = rtrim( $permalink, '/' ) . '/?buddy_classic_ajax_pic=true';

				// Let's get the caption
				$action = '';
				if ( bp_has_activities( 'include=' . $pic['id'] ) ) {
					while ( bp_activities() ) {
						bp_the_activity();
						$action = '<div class="buddyboss_pics_action">' . bp_get_activity_action() . '</div>';
					}
				}

				// Grab the image details
				$image = wp_get_attachment_image_src( $attachment_id, $img_size );

				// grab the thumbnail details
				$tn = wp_get_attachment_image_src( $attachment_id, 'buddy_classic_pic_tn' );

				if ( is_array( $tn ) && ! empty( $tn ) && isset( $tn[0] ) && '' != $tn[0] ) {
					$buddy_classic_pics->grid_data[] = array(
						'attachment' => $attachment_id,
						'action'     => $action,
						'image'      => $image,
						'tn'         => $tn,
						'permalink'  => $permalink,
						'ajaxlink'   => $ajax_link,
					);

					$html_grid .= '<li class="gallery-item"><div><a rel="gal_item" href="' . esc_url( $image[0] ) . '"><img src="' . esc_url( $tn[0] ) . '" width="' . (int) $tn[1] . '" height="' . (int) $tn[2] . '" /></a></div></li>' . "\n";
				}
			}
		}

		$html_grid .= '</ul>' . "\n\n";

		$buddy_classic_pics->grid_html = $html_grid;

		$buddy_classic_pics->grid_has_pics = true;
	} else {
		$buddy_classic_pics->grid_has_pics    = false;
		$buddy_classic_pics->grid_num_pics    = 0;
		$buddy_classic_pics->grid_current_pic = null;
		$buddy_classic_pics->grid_data        = array();
		$buddy_classic_pics->grid_html        = null;
	}
}

/**
 * Show the grid of uploaded pictures for a user
 *
 * @since BuddyBoss 2.0
 */
function buddy_classic_pics_screen_picture_grid() {
	// With BuddyPress theme compatibility (BuddyPress 12+, this theme) the
	// full-page template below is not used: BuddyPress shows members/single/plugins.php
	// and fires bp_template_content, so print the grid there.
	add_action( 'bp_template_content', 'buddy_classic_pics_template_content' );

	bp_core_load_template( apply_filters( 'buddy_classic_pics_pictures', 'buddypress/members/single/pictures' ) );
}

/**
 * Prints the upload form and photo grid on the bp_template_content hook.
 *
 * @since 0.9.0
 */
function buddy_classic_pics_template_content() {
	bp_get_template_part( 'members/single/pictures-loop' );
}
$buddy_classic_ii = 0;
/**
 * Check if a picture grid has pictures
 *
 * Advances the loop, so it returns a different value on each call.
 *
 * @since BuddyBoss 2.0
 *
 * @phpstan-impure
 */
function buddy_classic_has_pics() {
	global $buddy_classic_pics, $buddy_classic_ii;
	++$buddy_classic_ii;
	if ( $buddy_classic_ii > 25 ) {
		return false;
	}
	if ( false === $buddy_classic_pics->grid_has_run ) {
		buddy_classic_pics_screen_picture_grid_content();
		$buddy_classic_pics->grid_has_run = true;
		return $buddy_classic_pics->grid_has_pics;
	}

	if ( true === $buddy_classic_pics->grid_has_pics ) {
		if ( true === $buddy_classic_pics->grid_has_run ) {
			if ( $buddy_classic_pics->grid_num_pics < $buddy_classic_pics->grid_pic_index ) {
				return false;
			}
		}

		$buddy_classic_pics->grid_current_pic = $buddy_classic_pics->grid_pagination->fetch_paged_row();

		if ( false === $buddy_classic_pics->grid_current_pic ) {
			return false;
		}
	}

	return $buddy_classic_pics->grid_has_pics;
}

/**
 * Handles the enxt picture in the loop
 *
 * @since BuddyBoss 2.0
 */
function buddy_classic_the_pic() {
	global $buddy_classic_pics;

	buddy_classic_setup_next_pic();
}

/**
 * Setup the next picture
 *
 * @since BuddyBoss 2.0
 */
function buddy_classic_setup_next_pic() {
	global $buddy_classic_pics;

	++$buddy_classic_pics->grid_pic_index;
}

/**
 * buddy_classic_pics_html_grid
 * buddy_classic_pic_attachment_id
 * buddy_classic_pic_image
 * buddy_classic_pic_tn
 * buddy_classic_pic_permalink
 */
function buddy_classic_get_pics_html_grid() {
	return $buddy_classic_pics->html_grid;
}
function buddy_classic_get_pic_attachment_id() {
	global $buddy_classic_pics;

	if ( isset( $buddy_classic_pics->grid_data[ $buddy_classic_pics->grid_current_pic ]['attachment_id'] ) ) {
		return $buddy_classic_pics->grid_data[ $buddy_classic_pics->grid_current_pic ]['attachment_id'];
	}

	return '';
}
function buddy_classic_get_pic_image() {
	global $buddy_classic_pics;

	if ( isset( $buddy_classic_pics->grid_data[ $buddy_classic_pics->grid_current_pic ]['image'] ) ) {
		return $buddy_classic_pics->grid_data[ $buddy_classic_pics->grid_current_pic ]['image'];
	}

	return array();
}
function buddy_classic_get_pic_tn() {
	global $buddy_classic_pics;

	if ( isset( $buddy_classic_pics->grid_data[ $buddy_classic_pics->grid_current_pic ]['tn'] ) ) {
		return $buddy_classic_pics->grid_data[ $buddy_classic_pics->grid_current_pic ]['tn'];
	}

	return array();
}
function buddy_classic_get_pic_permalink() {
	global $buddy_classic_pics;

	if ( isset( $buddy_classic_pics->grid_data[ $buddy_classic_pics->grid_current_pic ]['permalink'] ) ) {
		return $buddy_classic_pics->grid_data[ $buddy_classic_pics->grid_current_pic ]['permalink'];
	}

	return '';
}
function buddy_classic_get_pic_ajaxlink() {
	global $buddy_classic_pics;

	if ( isset( $buddy_classic_pics->grid_data[ $buddy_classic_pics->grid_current_pic ]['ajaxlink'] ) ) {
		return $buddy_classic_pics->grid_data[ $buddy_classic_pics->grid_current_pic ]['ajaxlink'];
	}

	return '';
}
function buddy_classic_get_pic_link() {
	global $buddy_classic_pics;

	if ( isset( $buddy_classic_pics->grid_data[ $buddy_classic_pics->grid_current_pic ]['image'][0] ) ) {
		return $buddy_classic_pics->grid_data[ $buddy_classic_pics->grid_current_pic ]['image'][0];
	}

	return '';
}
function buddy_classic_get_pic_action() {
	global $buddy_classic_pics;

	if ( isset( $buddy_classic_pics->grid_data[ $buddy_classic_pics->grid_current_pic ]['action'] ) ) {
		return $buddy_classic_pics->grid_data[ $buddy_classic_pics->grid_current_pic ]['action'];
	}

	return '';
}
function buddy_classic_pics_pagination() {
	global $buddy_classic_pics;

	echo wp_kses_post( (string) $buddy_classic_pics->grid_pagination->fetch_paged_navigation() );
}
function buddy_classic_pics_ajax_picture( $activity_id ) {
	global $bp, $wpdb, $buddy_classic_pics;

	$user_id             = (int) $bp->displayed_user->id;
	$activity_id         = (int) $activity_id;
	$activity_table      = bp_core_get_table_prefix() . 'bp_activity';
	$activity_meta_table = bp_core_get_table_prefix() . 'bp_activity_meta';

	$wpdb->show_errors = BUDDY_CLASSIC_DEBUG;

	$pic_res = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT a.*, am.meta_value FROM
				%i a INNER JOIN %i am
				ON a.id = am.activity_id
				WHERE a.user_id = %d
				AND meta_key = 'buddy_classic_pics_aid'
				AND activity_id = %d
				ORDER BY a.date_recorded DESC",
			$activity_table,
			$activity_meta_table,
			$user_id,
			$activity_id
		),
		ARRAY_A
	);

	$html = '';

	// If we have results
	if ( ! empty( $pic_res ) ) {
		$pic = array_pop( $pic_res );

		$attachment_id = isset( $pic['meta_value'] ) ? (int) $pic['meta_value'] : 0;

		// Make sure we have a valid attachment ID
		if ( $attachment_id > 0 ) {
			$img = wp_get_attachment_image_src( $attachment_id, 'buddy_classic_pic_large' );

			if ( is_array( $img ) && ! empty( $img ) && isset( $img[0] ) && '' != $img[0] ) {
				$html = '<img src="' . esc_url( $img[0] ) . '" />';
			}
		}
	}

	return $html;
}

/* FILTERS */
if ( BUDDY_CLASSIC_PICS_ENABLED ) {
	add_filter( 'bp_activity_after_save', 'buddy_classic_pics_input_filter' );
	add_filter( 'bp_get_activity_action', 'buddy_classic_pics_read_activity_filter' );
	add_filter( 'bp_get_activity_content_body', 'buddy_classic_pics_read_content_filter' );
	// add_action( 'buddy_classic_pics_pic_posted', 'buddy_classic_pics_send_notification' );
} else {
	add_filter( 'bp_get_activity_content_body', 'buddy_classic_pics_off_read_content_filter' );
}

/**
 * This will save some data to the activity meta table when someone posts a picture
 *
 * @since BuddyBoss 2.0
 */
function buddy_classic_pics_input_filter( &$activity ) {
	global $bp;

	// Only for an update posted through the activity form (admin-ajax "post_update"),
	// whose handler has checked the same nonce.
	if ( ! doing_action( 'wp_ajax_post_update' )
			|| ! isset( $_POST['_wpnonce_post_update'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce_post_update'] ) ), 'post_update' ) ) {
		return;
	}

	$user = $bp->loggedin_user;

	// The photo's link used to be recognised by its class, but BuddyPress
	// strips class attributes from activity content, so the posted attachment
	// id is used, after the checks below.
	if ( isset( $_POST['has_pic']['attachment_id'] ) ) {
		$attachment_id = absint( wp_unslash( $_POST['has_pic']['attachment_id'] ) );

		// The attachment must be an image the poster uploaded, so nobody can
		// attach (and reveal) someone else's media.
		if ( ! buddy_classic_pics_is_own_picture( $attachment_id, (int) $activity->user_id ) || (int) $activity->user_id !== (int) $user->id ) {
			return;
		}

		$action = '<a href="' . esc_url( $user->domain ) . '">' . esc_html( $user->fullname ) . '</a> '
			. esc_html__( 'posted a new picture', 'buddy-classic' );

		bp_activity_update_meta( $activity->id, 'buddy_classic_pics_action', $action );
		bp_activity_update_meta( $activity->id, 'buddy_classic_pics_aid', $attachment_id );

		// Execute our after save action
		do_action( 'buddy_classic_pics_pic_posted', $activity, $attachment_id, $action );

		// Prevent BuddyPress from sending notifications, we'll send our own

	}
}

/**
 * This filters pics actions, when reading an item it will convert it to use pics language
 *
 * @since BuddyBoss 2.0
 */
function buddy_classic_pics_read_activity_filter( $action ) {
	$current_activity_id = buddy_classic_get_loop_activity_id();

	if ( ! $current_activity_id ) {
		return $action;
	}

	$buddy_classic_pics_action = bp_activity_get_meta( $current_activity_id, 'buddy_classic_pics_action' );

	if ( $buddy_classic_pics_action ) {
		// Stored HTML (also copied from BuddyBoss 3.x by the migration). BuddyPress's
		// own kses filter on this hook runs before this one, so filter it here.
		return wp_kses_post( $buddy_classic_pics_action ) . ' <a class="activity-time-since"><span class="time-since">' . esc_html( bp_core_time_since( bp_get_activity_date_recorded() ) ) . '</span></a>';
	}

	return $action;
}

/**
 * This filters pics content, when reading an item it will convert it to use pics language
 *
 * @since BuddyBoss 2.0
 */
function buddy_classic_pics_read_content_filter( $filter ) {
	$act_id = buddy_classic_get_loop_activity_id();

	if ( ! $act_id ) {
		return $filter;
	}

	$buddy_classic_pics_aid = bp_activity_get_meta( $act_id, 'buddy_classic_pics_aid' );

	$img_size = is_active_sidebar( 'Profile' ) ? 'buddy_classic_pic_med' : 'buddy_classic_pic_wide';

	$image = wp_get_attachment_image_src( $buddy_classic_pics_aid, $img_size );

	if ( false !== $image && is_array( $image ) && count( $image ) > 2 ) {
		$src = $image[0];
		$w   = $image[1];
		$h   = $image[2];

		$full = wp_get_attachment_image_src( $buddy_classic_pics_aid, 'full' );

		$width_markup = $w > 0 ? ' width="' . (int) $w . '"' : '';

		if ( false !== $full && is_array( $full ) && count( $full ) > 2 ) {
			$filter .= '<a class="buddyboss-pics-picture-wrap" href="' . esc_url( $full[0] ) . '">';
			$filter .= '<img data-permalink="' . esc_url( bp_get_activity_thread_permalink() ) . '" class="buddyboss-pics-picture" src="' . esc_url( $src ) . '"' . $width_markup . ' /></a>';
		} else {
			$filter .= '<img data-permalink="' . esc_url( bp_get_activity_thread_permalink() ) . '" class="buddyboss-pics-picture" src="' . esc_url( $src ) . '"' . $width_markup . ' /></a>';
		}
	}

	return $filter;
}

/**
 * This filters pics content when off, when reading an item it will convert it to the image filename
 *
 * @since BuddyBoss 2.0
 */
function buddy_classic_pics_off_read_content_filter( $filter ) {
	$act_id = buddy_classic_get_loop_activity_id();

	if ( ! $act_id ) {
		return $filter;
	}

	$buddy_classic_pics_aid = bp_activity_get_meta( $act_id, 'buddy_classic_pics_aid' );

	$image = wp_get_attachment_image_src( $buddy_classic_pics_aid, 'full' );

	if ( false !== $image && is_array( $image ) && count( $image ) > 2 ) {
		$src     = $image[0];
		$w       = $image[1];
		$h       = $image[2];
		$filter .= '<a href="' . esc_url( $image[0] ) . '" target="_blank">' . esc_html( basename( $image[0] ) ) . '</a>';
	}

	return $filter;
}

/**
 * CLEANUP DATABASE AND RECONCILE WITH WP MEDIA LIBRARY
 * This ensures that attachments deleted from the WP-admin also
 * delete associated BP activity and BuddyBoss pics
 */
function buddy_classic_pics_cleanup_db() {
	global $wpdb, $bp;

	// We don't need to do anything unless BP Activity component is active
	if ( ! bp_is_active( 'activity' ) ) {
		return;
	}

	$activity_table      = $bp->activity->table_name;
	$activity_meta_table = $bp->activity->table_name_meta;
	$posts_table         = $wpdb->posts;

	// Query the database for all attachment IDs of activity posts that have
	// pictures associated with them.
	$all_aids = (array) $wpdb->get_results(
		$wpdb->prepare(
			"SELECT am.meta_value, am.activity_id FROM %i a
				INNER JOIN %i am ON a.id = am.activity_id
				WHERE am.meta_key = 'buddy_classic_pics_aid'",
			$activity_table,
			$activity_meta_table
		),
		ARRAY_A
	);

	// Query the database for all of those pictures that are still published in
	// the media library.
	$existing_aids = (array) $wpdb->get_col(
		$wpdb->prepare(
			"SELECT am.meta_value FROM %i a
				INNER JOIN %i am ON a.id = am.activity_id
				INNER JOIN %i p ON am.meta_value = p.ID
				WHERE am.meta_key = 'buddy_classic_pics_aid'
				AND p.post_status = 'inherit'
				AND p.post_parent = 0",
			$activity_table,
			$activity_meta_table,
			$posts_table
		)
	);

	// If we have a result set
	if ( ! empty( $all_aids ) ) {
		// Prepare array
		$attachment_ids = array();
		$activity_ids   = array();
		$aids2activity  = array();
		foreach ( $all_aids as $aid ) {
			$attachment_ids[]                    = $aid['meta_value'];
			$activity_ids[]                      = $aid['activity_id'];
			$aids2activity[ $aid['meta_value'] ] = $aid['activity_id'];
		}

		// Lets get the difference of our published vs. orphaned IDs
		$orphans = array_diff( $attachment_ids, $existing_aids );

		// Delete related activity stream posts
		if ( ! empty( $orphans ) ) {
			$orphan_acitivity_ids = array();

			foreach ( $orphans as $orphan ) {
				if ( isset( $aids2activity[ $orphan ] ) ) {
					$orphan_acitivity_ids[] = (int) $aids2activity[ $orphan ];
				}
			}

			if ( empty( $orphan_acitivity_ids ) ) {
				return;
			}

			$wpdb->query(
				$wpdb->prepare(
					'DELETE FROM %i WHERE id IN (' . implode( ', ', array_fill( 0, count( $orphan_acitivity_ids ), '%d' ) ) . ')',
					array_merge( array( $activity_table ), $orphan_acitivity_ids )
				)
			);

			BP_Activity_Activity::delete_activity_item_comments( $orphan_acitivity_ids );
			BP_Activity_Activity::delete_activity_meta_entries( $orphan_acitivity_ids );
		}
	}
}

/**
 * HOOK INTO MEDIA LIBRARY ON ITEM DELETE
 */
function buddy_classic_after_attachment_deleted() {
	add_action( 'clean_post_cache', 'buddy_classic_pics_cleanup_db' );
}
add_action( 'delete_attachment', 'buddy_classic_after_attachment_deleted' );


/**
 * ACTIVATION AND DEACTIVATION CODE
 */
function buddy_classic_pics_on_activate() {
	buddy_classic_pics_cleanup_db();

	return 'The Picture Gallery was activated successfully';
}


/**
 * Deregister the BuddyBoss Pics Component
 *
 * @since BuddyBoss 2.0
 */
function buddy_classic_pics_on_deactivate() {
	buddy_classic_pics_cleanup_db();

	return '';
}

function buddy_classic_pics_upload_dir( $filter ) {
	return $filter;
}

/**
 * Number of photos a member posted that the current visitor may see.
 *
 * @since 0.9.0
 *
 * @param int $user_id Member id.
 * @return int
 */
function buddy_classic_pics_count_user_pictures( $user_id ) {
	global $wpdb;

	return (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM %i a
				INNER JOIN %i am ON a.id = am.activity_id
				WHERE a.user_id = %d
				AND am.meta_key = 'buddy_classic_pics_aid'
				AND a.is_spam = 0
				AND ( a.hide_sitewide = 0 OR %d = 1 )",
			bp_core_get_table_prefix() . 'bp_activity',
			bp_core_get_table_prefix() . 'bp_activity_meta',
			(int) $user_id,
			buddy_classic_pics_can_see_hidden( $user_id ) ? 1 : 0
		)
	);
}

/**
 * Whether the current user may see a member's photos that are hidden from the
 * site-wide activity stream (posted in a private or hidden group): only the
 * member and moderators can, as on BuddyPress profiles.
 *
 * @since 0.9.0
 *
 * @param int $user_id Member id.
 * @return bool
 */
function buddy_classic_pics_can_see_hidden( $user_id ) {
	$current = (int) bp_loggedin_user_id();

	return ( $current && $current === (int) $user_id ) || bp_current_user_can( 'bp_moderate' );
}

/**
 * File types accepted for photo uploads: the image types the uploader offers,
 * limited to what the site allows.
 *
 * @since 0.9.0
 *
 * @return array<string, string> Extension pattern => MIME type, as for wp_handle_upload().
 */
function buddy_classic_pics_allowed_mimes() {
	$images = array(
		'jpg|jpeg|jpe' => 'image/jpeg',
		'gif'          => 'image/gif',
		'png'          => 'image/png',
	);

	/**
	 * Filters the file types accepted for photo uploads.
	 *
	 * @since 0.9.0
	 *
	 * @param array<string, string> $images Extension pattern => MIME type. Only image types are kept.
	 */
	$images = (array) apply_filters( 'buddy_classic_pics_allowed_mimes', $images );

	return array_intersect_assoc( $images, get_allowed_mime_types() );
}

/**
 * Whether an attachment is an image uploaded by the given user.
 *
 * @since 0.9.0
 *
 * @param int $attachment_id Attachment id.
 * @param int $user_id       User id.
 * @return bool
 */
function buddy_classic_pics_is_own_picture( $attachment_id, $user_id ) {
	$attachment = get_post( (int) $attachment_id );

	return $attachment instanceof WP_Post
		&& 'attachment' === $attachment->post_type
		&& (int) $user_id > 0
		&& (int) $attachment->post_author === (int) $user_id
		&& wp_attachment_is_image( $attachment );
}

/**
 * Sends a JSON error for the photo uploader and ends the request.
 *
 * @since 0.9.0
 *
 * @param string $message Error message (plain text).
 * @return never
 */
function buddy_classic_pics_upload_error( $message ) {
	wp_send_json(
		array(
			'error'   => true,
			'message' => $message,
		)
	);
}

// AJAX update picture
function buddy_classic_post_picture() {
	// Check the nonce
	if ( ! check_ajax_referer( 'post_update', '_wpnonce_post_update', false ) ) {
		buddy_classic_pics_upload_error( __( 'Your session has expired. Please reload the page and try again.', 'buddy-classic' ) );
	}

	if ( ! is_user_logged_in() || ! BUDDY_CLASSIC_PICS_ENABLED ) {
		buddy_classic_pics_upload_error( __( 'You are not allowed to upload photos.', 'buddy-classic' ) );
	}

	if ( empty( $_FILES['file'] ) || ! is_array( $_FILES['file'] ) ) {
		buddy_classic_pics_upload_error( __( 'No file was uploaded.', 'buddy-classic' ) );
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	add_filter( 'upload_dir', 'buddy_classic_pics_upload_dir' );

	// media_handle_upload() moves the file with wp_handle_upload(), which checks
	// the real file type (wp_check_filetype_and_ext()) against the image types
	// below and gives it a safe, unique name. The client's name and MIME type
	// are not trusted.
	$aid = media_handle_upload(
		'file',
		0,
		array(),
		array(
			'test_form' => false,
			'mimes'     => buddy_classic_pics_allowed_mimes(),
		)
	);

	remove_filter( 'upload_dir', 'buddy_classic_pics_upload_dir' );

	if ( is_wp_error( $aid ) ) {
		buddy_classic_pics_upload_error( $aid->get_error_message() );
	}

	if ( ! wp_attachment_is_image( $aid ) ) {
		wp_delete_attachment( $aid, true );
		buddy_classic_pics_upload_error( __( 'Sorry, this file type is not permitted. Please upload a photo.', 'buddy-classic' ) );
	}

	// Kept for child themes and plugins (WordPress rotates JPEGs from their EXIF data itself).
	do_action( 'buddy_classic_add_attachment', $aid );

	$attachment = get_post( $aid );

	$name = null;
	$url  = null;

	if ( null !== $attachment ) {
		$name = $attachment->post_title;

		$img_size = is_active_sidebar( 'Profile' ) ? 'buddy_classic_pic_med' : 'buddy_classic_pic_wide';

		$url_nfo = wp_get_attachment_image_src( $aid, $img_size );

		$url = is_array( $url_nfo ) && ! empty( $url_nfo ) ? $url_nfo[0] : null;
	}

	// The browser script puts these values into HTML, so escape them here.
	wp_send_json(
		array(
			'status'        => ( null !== $attachment ),
			'attachment_id' => (int) $aid,
			'url'           => $url ? esc_url( $url ) : null,
			'name'          => null !== $name ? esc_attr( $name ) : null,
		)
	);
}
add_action( 'wp_ajax_buddy_classic_post_picture', 'buddy_classic_post_picture' );

require_once __DIR__ . '/class-buddy-classic-paginated.php';
