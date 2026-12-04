<?php

/**
 * buddy_classic_wall is a BuddyPress plugin combining user activity feeds into a Facebook-like wall.
 *
 * Since 3.0, we use the BP components API
 *
 * @package WordPress
 * @subpackage Buddy_Classic
 * @since 3.0
 * @credits     Brajesh Singh for his tutorial on in profile posting
 */

require_once __DIR__ . '/class-buddy-classic-wall.php';

/**
 * ACTIVATION AND DEACTIVATION CODE
 */
function buddy_classic_wall_on_activate() {
	return 'The Profile Wall was activated successfully';
}


/**
 * Deregister the BuddyBoss Wall Component
 *
 * @since BuddyBoss 2.0
 */
function buddy_classic_wall_on_deactivate() {
	return '';
}

/**
 * Format @mention notifications to redirect to the wall
 *
 * @param  [type] $notification [description]
 * @return [type]              [description]
 */
function buddy_classic_format_mention_notification( $notification, $at_mention_link, $total_items, $activity_id, $poster_user_id ) {
	global $wp_admin_bar, $bp;

	$domain           = $bp->loggedin_user->domain;
	$activity_link    = trailingslashit( $domain . $bp->activity->slug );
	$at_mention_link  = bp_loggedin_user_domain() . bp_get_activity_slug() . '/mentions/';
	$at_mention_title = sprintf( /* translators: %s: member username */ __( '@%s Mentions', 'buddy-classic' ), bp_get_loggedin_user_username() );

	if ( (int) $total_items > 1 ) {
		/* translators: %1$d: number of new mentions */
		$text = sprintf( __( 'You have %1$d new mentions', 'buddy-classic' ), (int) $total_items );
	} else {
		$user_fullname = bp_core_get_user_displayname( $poster_user_id );
		/* translators: %1$s: member name */
		$text          = sprintf( __( '%1$s mentioned you', 'buddy-classic' ), $user_fullname );
	}

	if ( is_array( $notification ) ) {
		$notification['link'] = $activity_link;
	} else {
		$notification = '<a href="' . esc_url( $activity_link ) . '" title="' . esc_attr( $at_mention_title ) . '">' . esc_html( $text ) . '</a>';
	}

	return $notification;
}

/* FILTERS */
if ( BUDDY_CLASSIC_WALL_ENABLED ) {
	add_action( 'bp_before_activity_comment', 'buddy_classic_wall_add_likes_comments' );
	add_filter( 'bp_get_activity_action', 'buddy_classic_wall_read_filter' );
	add_filter( 'bp_activity_after_save', 'buddy_classic_wall_input_filter' );
	add_filter( 'bp_ajax_querystring', 'buddy_classic_wall_qs_filter', 111 );
	add_filter( 'bp_activity_multiple_at_mentions_notification', 'buddy_classic_format_mention_notification', 10, 5 );
	add_filter( 'bp_activity_single_at_mentions_notification', 'buddy_classic_format_mention_notification', 10, 5 );
	add_action( 'bp_activity_screen_my_activity', 'buddy_classic_wall_reset_my_new_mentions' );
}

/**
 * Clears the new mentions count when a member views their own Wall, which
 * also lists their mentions.
 *
 * BuddyPress does the same on the Mentions screen with
 * bp_activity_reset_my_new_mentions(), which is only loaded on that screen.
 *
 * @since 0.9.0
 */
function buddy_classic_wall_reset_my_new_mentions() {
	if ( bp_is_my_profile() ) {
		bp_activity_clear_new_mentions( bp_loggedin_user_id() );
	}
}

/**
 * This adds how many people liked an item
 *
 * @since BuddyBoss 2.0
 */
function buddy_classic_wall_add_like_action() {
	global $buddy_classic_wall;

	// Likes are shown on the parent item, not on a comment that is being posted.
	if ( doing_action( 'wp_ajax_new_activity_comment' ) ) {
		return false;
	}

	$actid = (int) bp_get_activity_id();

	if ( 0 === $actid ) {
		return false;
	}

	if ( isset( $buddy_classic_wall->likes_store[ $actid ] ) ) {
		return false;
	}

	$count = (int) bp_activity_get_meta( $actid, 'favorite_count' );

	$buddy_classic_wall->likes_store[ $actid ] = 1;

	if ( 0 === $count ) {
		return false;
	}

	$subject  = ( 1 == $count ) ? __( 'person', 'buddy-classic' ) : __( 'people', 'buddy-classic' );
	$verb     = ( $count > 1 ) ? __( 'like', 'buddy-classic' ) : __( 'likes', 'buddy-classic' );
	$this_txt = __( 'this', 'buddy-classic' );

	printf( '<li class="activity-like-count">%d %s %s %s.</li>', (int) $count, esc_html( $subject ), esc_html( $verb ), esc_html( $this_txt ) );
}

/**
 * This adds how many people liked an item
 *
 * @since BuddyBoss 2.0
 */
function buddy_classic_wall_add_likes_comments() {
	echo wp_kses_post( (string) buddy_classic_get_wall_add_likes_comments( bp_get_activity_id() ) );
}
function buddy_classic_get_wall_add_likes_comments( $actid ) {
	global $bp;
	static $ran = array();

	// Only get likes for parent comment items, this can be done else where
	// but let's take care if it at the source of the action
	if ( doing_action( 'wp_ajax_new_activity_comment' ) ) {
		return;
	}

	// Only run once
	if ( isset( $ran[ $actid ] ) && true === $ran[ $actid ] ) {
		return;
	}

	$ran[ $actid ] = true;

	$actid = (int) $actid;

	if ( 0 === $actid ) {
		return false;
	}

	$count = (int) bp_activity_get_meta( $actid, 'favorite_count' );

	if ( 0 === $count ) {
		return false;
	}

	$subject   = ( 1 == $count ) ? __( 'person', 'buddy-classic' ) : __( 'people', 'buddy-classic' );
	$verb      = ( $count > 1 ) ? __( 'like', 'buddy-classic' ) : __( 'likes', 'buddy-classic' );
	$count_txt = number_format_i18n( $count ) . ' ';

	// Change wording to YOU like this if the user is logged in and likes this item
	if ( is_user_logged_in() ) {
		$user_id = $bp->loggedin_user->id;

		$favorite_activity_entries = bp_get_user_meta( $user_id, 'bp_favorite_activities', true );

		if ( ! empty( $favorite_activity_entries ) && in_array( $actid, $favorite_activity_entries ) ) {
			$count_txt = '';
			$verb      = __( 'like', 'buddy-classic' );

			if ( 1 == $count ) {
				// If count is 1, only you like this.
				$subject = __( 'You', 'buddy-classic' );
			} else {
				// If count is > 1, you and $count-1 other people like this.
				$others = $count - 1;
				/* translators: %s: number of other people who like the item. */
				$subject = sprintf( _n( 'You and %s other person', 'You and %s other people', $others, 'buddy-classic' ), number_format_i18n( $others ) );
			}
		}
	}

	$like_html = '<li class="activity-like-count">' . esc_html( $count_txt . $subject . ' ' . $verb . ' ' . __( 'this', 'buddy-classic' ) ) . '.</li>';

	$wrap_in_ul = false;

	// If we don't have a current activity ID we're not in the loop and
	// this is and AJAX request
	if ( ! buddy_classic_get_loop_activity_id() ) {
		if ( bp_has_activities( 'include=' . $actid ) ) :
			while ( bp_activities() ) :
				bp_the_activity();

				// If there are no comments we need to wrap this in a UL
				if ( ! bp_activity_get_comment_count() ) {
					$wrap_in_ul = true;
				}

		endwhile;
endif;
	} elseif ( ! bp_activity_get_comment_count() ) {
		// If we do have an activity ID we can get the comment count easily.
		// If there are no comments we need to wrap this in a UL.
		$wrap_in_ul = true;
	}

	if ( $wrap_in_ul ) {
		$like_html = '<ul>' . $like_html . '</ul>';
	}

	return $like_html;
}

/**
 * This filters wall actions, when reading an item it will convert it to use wall markup
 *
 * @since BuddyBoss 2.0
 */
function buddy_classic_wall_read_filter( $action ) {
	$act_id = buddy_classic_get_loop_activity_id();

	if ( ! $act_id ) {
		return $action;
	}

	$bbwall_action = bp_activity_get_meta( $act_id, 'buddy_classic_wall_action' );

	if ( $bbwall_action ) {
		// The stored action is HTML built when the item was saved (also by BuddyBoss
		// 3.x, whose values the migration copied). BuddyPress's own kses filter on
		// this hook runs before this one, so filter it here.
		return wp_kses_post( $bbwall_action ) . ' <a class="activity-time-since"><span class="time-since">' . esc_html( bp_core_time_since( bp_get_activity_date_recorded() ) ) . '</span></a>';
	}

	return $action;
}

/**
 * This will save wall related data to the activity meta table when a new wall post happens
 *
 * @since BuddyBoss 2.0
 */
function buddy_classic_wall_input_filter( &$activity ) {
	global $bp, $buddy_classic_wall;

	$user       = $bp->loggedin_user;
	$tgt        = $bp->displayed_user;
	$new_action = false;

	// If we're on an activity page (user's own profile or a friends), check for a target ID
	if ( 'just-me' == $bp->current_action && ( ! isset( $tgt->id ) || 0 == $tgt->id ) ) {
		return;
	}

	// It's either an @ mention, status update, or forum post.
	if ( ( 'just-me' == $bp->current_action && $user->id == $tgt->id ) || 'forum' == $bp->current_action ) {
		if ( ! empty( $activity->content ) ) {
			$mentioned = bp_activity_find_mentions( $activity->content );
			$uids      = array();
			$usernames = array();

			// Get all the mentions and store valid usernames in a new array
			foreach ( (array) $mentioned as $mention ) {
				if ( bp_is_username_compatibility_mode() ) {
					$user_id = username_exists( $mention );
				} else {
					$user_id = bp_core_get_userid_from_nicename( $mention );
				}

				if ( empty( $user_id ) ) {
					continue;
				}

				$uids[]      = $user_id;
				$usernames[] = $mention;
			}

			$len             = count( $uids );
			$mentions_action = '';

			if ( 1 == $len ) {
				// It's mentioning one person.
				$tgt      = bp_core_get_core_userdata( (int) $uids[0] );
				$user_url = '<a href="' . esc_url( $user->domain ) . '">' . esc_html( $user->fullname ) . '</a>';
				$tgt_url  = '<a href="' . esc_url( bp_core_get_userlink( $uids[0], false, true ) ) . '">@' . esc_html( $tgt->user_login ) . '</a>';

				$mentions_action = ' ' . esc_html__( 'mentioned', 'buddy-classic' ) . ' ' . $tgt_url;
			} elseif ( $len > 1 ) {
				// It's mentioning multiple people.
				$user_url        = '<a href="' . esc_url( $user->domain ) . '">' . esc_html( $user->fullname ) . '</a>';
				$mentions_action = $user_url . ' ' . esc_html__( 'mentioned', 'buddy-classic' ) . ' ' . (int) $len . ' ' . esc_html__( 'people', 'buddy-classic' );
			}

			if ( 'forum' == $bp->current_action ) {
				// If it's a forum post let's define some forum topic text.
				$new_action = str_replace( ' replied to the forum topic', $mentions_action . ' in the forum topic', $activity->action );
			} elseif ( $len > 0 ) {
				// If it's a public message let's define that text as well.
				$new_action = $user_url . ' ' . $mentions_action . ' ' . esc_html__( 'in a public message', 'buddy-classic' );
			} else {
				// Otherwise it's a normal status update.
				$new_action = false;
			}
		}
	} elseif ( 'just-me' == $bp->current_action && $user->id != $tgt->id
			&& ( buddy_classic_is_my_friend( $tgt->id ) || is_super_admin() || buddy_classic_is_admin() ) ) {
		// It's a normal wall post because the displayed ID doesn't match the logged in ID
		// And we're on activity page. As in the post form, only friends (and site
		// admins) write on a Wall; anyone else's post stays a plain @mention.
		$user_url = '<a href="' . esc_url( $user->domain ) . '">' . esc_html( $user->fullname ) . '</a>';
		$tgt_url  = '<a href="' . esc_url( $tgt->domain ) . '">' . esc_html( $tgt->fullname ) . '\'s</a>';

		// if a user is on his own page it is an update
		/* translators: 1: link to the poster's profile, 2: link to the profile owner's profile (with "'s"). */
		$new_action = sprintf( esc_html__( '%1$s wrote on %2$s Wall', 'buddy-classic' ), $user_url, $tgt_url );
	}

	if ( $new_action ) {
		bp_activity_update_meta( $activity->id, 'buddy_classic_wall_action', $new_action );
	}
}

function buddy_classic_cancel_bp_has_activities() {
	return false;
}
function buddy_classic_wall_qs_filter( $qs ) {
	global $bp, $buddy_classic_wall, $buddy_classic_ajax_qs;

	$buddy_classic_ajax_qs = $qs;

	$action = $bp->current_action;

	if ( 'just-me' != $action && 'news-feed' != $action ) {
		// if we're on a different page than wall pass qs as is
		return $qs;
	}

	// else modify it to include wall activities

	// see if we have a page string
	$page = 1;
	if ( preg_match( '/page=\d+/', $qs, $m ) ) {
		$page = intval( str_replace( 'page=', '', $m[0] ) ); // if so grab the number
	}

	$activities = 'just-me' == $action
							? $buddy_classic_wall->get_wall_activities( $page ) // load wall activities for this page
							: $buddy_classic_wall->get_feed_activities( $page ); // load feed activities for this page

	if ( ! $activities ) {
		add_filter( 'bp_has_activities', 'buddy_classic_cancel_bp_has_activities' );
	}

	$nqs = "include=$activities";

	return $nqs;
}

/**
 * Check if the current profile a user is on is a friend or not
 *
 * @since BuddyBoss 2.0
 */
function buddy_classic_is_my_friend( $id = null ) {
	global $bp;
	if ( null === $id ) {
		$id = $bp->displayed_user->id;
	}
	return 'is_friend' == BP_Friends_Friendship::check_is_friend( $bp->loggedin_user->id, $id );
}

// AJAX update posting
// Credt: POST IN WIRE by Brajesh Singh
// Follows BuddyPress's bp_legacy_theme_post_update(); the difference is that a
// post on another member's profile mentions that member, so it shows on their Wall.
function buddy_classic_wall_post_update() {
	if ( ! bp_is_post_request() ) {
		return;
	}

	// Check the nonce
	check_admin_referer( 'post_update', '_wpnonce_post_update' );

	if ( ! is_user_logged_in() ) {
		exit( '-1' );
	}

	if ( empty( $_POST['content'] ) || ! is_string( $_POST['content'] ) ) {
		exit( '-1<div id="message" class="error"><p>' . esc_html__( 'Please enter some content to post.', 'buddy-classic' ) . '</p></div>' );
	}

	// Passed on as BuddyPress's own handler does: BuddyPress filters activity
	// content with kses before saving it and strips the slashes on output.
	$content     = $_POST['content']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised by BuddyPress (bp_activity_filter_kses), like bp_legacy_theme_post_update().
	$object      = isset( $_POST['object'] ) ? sanitize_key( wp_unslash( $_POST['object'] ) ) : '';
	$item_id     = isset( $_POST['item_id'] ) ? absint( $_POST['item_id'] ) : 0;
	$activity_id = false;

	if ( '' === $object && function_exists( 'bp_activity_post_update' ) ) {
		if ( ! bp_is_my_profile() && bp_is_user() ) {
			$content = '@' . bp_get_displayed_user_username() . ' ' . $content;
		}

		$activity_id = bp_activity_post_update(
			array(
				'content'    => $content,
				'error_type' => 'wp_error',
			)
		);
	} elseif ( 'groups' === $object ) {
		// groups_post_update() checks that the user is a member of the group.
		if ( $item_id && function_exists( 'groups_post_update' ) ) {
			$activity_id = groups_post_update(
				array(
					'content'    => $content,
					'group_id'   => $item_id,
					'error_type' => 'wp_error',
				)
			);
		}
	} else {
		/** This filter is documented in bp-activity/actions/post.php (BuddyPress). */
		$activity_id = apply_filters( 'bp_activity_custom_update', false, $object, $item_id, $content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- BuddyPress hook for custom activity objects.
	}

	if ( is_wp_error( $activity_id ) ) {
		exit( '-1<div id="message" class="error"><p>' . esc_html( $activity_id->get_error_message() ) . '</p></div>' );
	}

	if ( ! $activity_id ) {
		exit( '-1<div id="message" class="error"><p>' . esc_html__( 'There was a problem posting your update, please try again.', 'buddy-classic' ) . '</p></div>' );
	}

	if ( bp_has_activities( 'include=' . (int) $activity_id ) ) {
		while ( bp_activities() ) {
			bp_the_activity();
			bp_get_template_part( 'activity/entry' );
		}
	}

	exit;
}

/**
 * Checks a like/unlike request and returns the activity id.
 *
 * Same checks as BuddyPress's own handlers: a POST from a logged-in user, a
 * valid mark/unmark nonce (the one in the Like link), and an item the user
 * may see. Ends the request with "-1" otherwise.
 *
 * @since 0.9.0
 *
 * @return int Activity id.
 */
function buddy_classic_verify_favorite_request() {
	if ( ! bp_is_post_request() || ! is_user_logged_in() ) {
		exit( '-1' );
	}

	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';

	// Either the 'mark' or 'unmark' nonce is accepted, as in BuddyPress.
	if ( ! wp_verify_nonce( $nonce, 'mark_favorite' ) && ! wp_verify_nonce( $nonce, 'unmark_favorite' ) ) {
		exit( '-1' );
	}

	$activity_id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$activity    = new BP_Activity_Activity( $activity_id );

	if ( empty( $activity->id ) || ! bp_activity_user_can_read( $activity, bp_loggedin_user_id() ) ) {
		exit( '-1' );
	}

	return (int) $activity->id;
}

/**
 * Mark an activity as a favourite via a POST request.
 *
 * @return string HTML
 * @since BuddyBoss 3.0
 */
function buddy_classic_mark_activity_favorite() {
	$activity_id = buddy_classic_verify_favorite_request();

	if ( bp_activity_add_user_favorite( $activity_id ) ) {
		$resp['but_text'] = __( 'Unlike', 'buddy-classic' );
	} else {
		$resp['but_text'] = __( 'Like', 'buddy-classic' );
	}

	$resp['num_likes']  = buddy_classic_get_wall_add_likes_comments( $activity_id );
	$resp['like_count'] = (int) bp_activity_get_meta( $activity_id, 'favorite_count' );

	wp_send_json( $resp );
}


/**
 * Un-favourite an activity via a POST request.
 *
 * @return string HTML
 * @since BuddyBoss 3.0
 */
function buddy_classic_unmark_activity_favorite() {
	$activity_id = buddy_classic_verify_favorite_request();

	if ( bp_activity_remove_user_favorite( $activity_id ) ) {
		$resp['but_text'] = __( 'Like', 'buddy-classic' );
	} else {
		$resp['but_text'] = __( 'Unlike', 'buddy-classic' );
	}

	$resp['num_likes']  = buddy_classic_get_wall_add_likes_comments( $activity_id );
	$resp['like_count'] = (int) bp_activity_get_meta( $activity_id, 'favorite_count' );

	wp_send_json( $resp );
}

function buddy_classic_remove_original_update_functions() {
	/* actions */
	if ( BUDDY_CLASSIC_WALL_ENABLED ) {
		// Remove actions related to posting and likes
		remove_action( 'wp_ajax_post_update', 'bp_dtheme_post_update' );
		remove_action( 'wp_ajax_post_update', 'bp_legacy_theme_post_update' );
		remove_action( 'wp_ajax_activity_mark_fav', 'bp_legacy_theme_mark_activity_favorite' );
		remove_action( 'wp_ajax_activity_mark_unfav', 'bp_legacy_theme_unmark_activity_favorite' );

		// Add our custom actions to handle posting and likes
		add_action( 'wp_ajax_activity_mark_unfav', 'buddy_classic_unmark_activity_favorite' );
		add_action( 'wp_ajax_activity_mark_fav', 'buddy_classic_mark_activity_favorite' );
		add_action( 'wp_ajax_post_update', 'buddy_classic_wall_post_update' );
	}
}
add_action( 'after_setup_theme', 'buddy_classic_remove_original_update_functions', 9999 );
