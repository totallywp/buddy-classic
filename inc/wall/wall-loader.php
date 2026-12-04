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
 *
 * TODO: Move functions below main class into proper files
 * denoting their utility. For example:
 * Filters should be in buddyboss-wall-filters.php
 * Actions should be in buddyboss-wall-actions.php
 * Class should be in buddyboss-wall-classes.php
 */

class Buddy_Classic_Wall extends BP_Component {

	/**
	 * BUDDYPRESS ACTIVITIES
	 *
	 * @since BuddyBoss 1.5
	 */
	public $activities;
	public $activity_count = 0;
	public $filter_qs      = false;

	/**
	 * OPTIONS
	 *
	 * @since BuddyBoss 1.5
	 */
	private $options;

	/**
	 * STORAGE
	 *
	 * @since BuddyBoss 2.0
	 */
	public $cache;

	/**
	 * LIKES
	 *
	 * @since BuddyBoss 2.0
	 */
	public $likes_store = array();

	/**
	 * INITIALIZE CLASS
	 *
	 * @since BuddyBoss 1.5
	 */
	public function __construct( $options = null ) {
		// The name is translated in setup_globals(): this runs while the theme
		// loads, and translations must not be loaded before init.
		parent::start(
			'wall',
			'Wall',
			__DIR__
		);
	}

	/**
	 * SETUP BUDDYPRESS GLOBAL OPTIONS
	 *
	 * @since   BuddyBoss 2.0
	 */
	public function setup_globals( $args = array() ) {
		global $activity_template;

		$this->name = __( 'Wall', 'buddy-classic' );

		// DEFAULT CONFIGURATION OPTIONS
		$this->options = array(
			'POST_IN_WIRE_OPTIONS' => array(),
			'UPDATE_MENUS'         => true,
			'PERSONAL_TAB_NAME'    => __( 'Wall', 'buddy-classic' ),
			'FEED_TAB_NAME'        => __( 'News Feed', 'buddy-classic' ),
			'FAV_TAB_NAME'         => __( 'My Likes', 'buddy-classic' ),
			'MENU_NAME'            => __( 'Wall', 'buddy-classic' ),
		);

		// Log
		buddy_classic_log( $this->options );

		// Update menu text
		if ( isset( $this->options['UPDATE_MENUS'] ) && $this->options['UPDATE_MENUS'] == true ) {
			add_action( 'wp_before_admin_bar_render', array( $this, 'update_wp_menus' ), 99 );
			add_action( 'bp_setup_nav', array( $this, 'update_bp_menus' ), 98 );
			add_action( 'bp_setup_nav', array( $this, 'bbg_remove_activity_friends_subnav' ), 99 );
			add_filter( 'bp_get_displayed_user_nav_activity', array( $this, 'bbg_replace_activity_link' ) );
		}

		// Add body class
		add_filter( 'body_class', array( $this, 'add_body_class' ) );

		// Caching
		$this->cache = get_transient( 'buddy_classic_wall_cache' );
		add_action( 'wp_shutdown', array( $this, 'shutdown' ) );

		// Actions/filters
		add_action( 'template_redirect', array( $this, 'newsfeed_logout_redirect_url' ) );

		parent::setup_globals();
	}

	/**
	 * SAVES CACHE @ WP SHUTDOWN
	 *
	 * @since BuddyBoss 1.5
	 */
	function shutdown() {
		set_transient( 'buddy_classic_wall_cache', $this->cache );
	}

	/**
	 * GET OPTION
	 *
	 * @since BuddyBoss 1.5
	 */
	function get_option( $name ) {
		if ( isset( $this->options[ $name ] ) ) {
			return $this->options[ $name ];
		}
		return false;
	}

	/**
	 * Add active wall class
	 *
	 * @since BuddyBoss 2.0
	 */
	function add_body_class( $classes ) {
		$classes[] = 'buddyboss-active-wall';
		return $classes;
	}

	/**
	 * RENAME ACTIVITY LINK ON PROFILE SIDEBAR MENU
	 *
	 * @since BuddyBoss 1.5
	 */
	function bbg_replace_activity_link( $v ) {
		return str_replace( 'Activity', $this->options['MENU_NAME'], $v );
	}

	/**
	 * REMOVE TABS FROM PROFILE HEADER
	 *
	 * @since BuddyBoss 1.5
	 */
	function bbg_remove_activity_friends_subnav() {

		global $bp;

		bp_core_remove_subnav_item( 'activity', 'friends' );
		bp_core_remove_subnav_item( 'activity', 'mentions' );
		bp_core_remove_subnav_item( 'activity', 'groups' );

		if ( ! bp_is_my_profile() ) {
			bp_core_remove_subnav_item( 'activity', 'favorites' );
		}
	}

	/**
	 * RENAME MENU TABS ON PROFILE
	 */
	function update_bp_menus() {
		buddy_classic_log( 'Updating Menus' );
		global $bp;

		$domain = ( ! empty( $bp->displayed_user->id ) ) ? $bp->displayed_user->domain : $bp->loggedin_user->domain;

		$profile_link = $domain . $bp->activity->slug . '/';

		// RENAME PERSONAL/WALL TAB
		bp_core_new_subnav_item(
			array(
				'name'            => $this->options['PERSONAL_TAB_NAME'],
				'slug'            => 'just-me',
				'parent_url'      => $profile_link,
				'parent_slug'     => $bp->activity->slug,
				'screen_function' =>
				'bp_activity_screen_my_activity',
				'position'        => 10,
			)
		);

		// ADD NEWS FEED TAB
		if ( bp_is_my_profile() ) {
			bp_core_new_subnav_item(
				array(
					'name'            => $this->options['FEED_TAB_NAME'],
					'slug'            => 'news-feed',
					'parent_url'      => $profile_link,
					'parent_slug'     => $bp->activity->slug,
					'screen_function' =>
					'bp_activity_screen_my_activity',
					'position'        => 11,
				)
			);
		}

		// RENAME FAVORITES TAB
		bp_core_new_subnav_item(
			array(
				'name'            => $this->options['FAV_TAB_NAME'],
				'slug'            => 'favorites',
				'parent_url'      => $profile_link,
				'parent_slug'     => $bp->activity->slug,
				'screen_function' => 'bp_activity_screen_favorites',
				'position'        => 12,
			)
		);
	}

	/**
	 * REDIRECT LOGOUT FROM NEWSFEED
	 *
	 * @since BuddyBoss 3.0
	 */
	function newsfeed_logout_redirect_url() {
		global $bp;

		$action = $bp->current_action;

		if ( $action == 'news-feed' ) {
			add_filter( 'logout_url', array( $this, 'set_newsfeed_logout_url' ) );
		}
	}
	function set_newsfeed_logout_url( $logout_url ) {
		global $bp;

		$parts = explode( 'redirect_to', $logout_url );

		if ( count( $parts ) > 1 ) {
			$domain = ( ! empty( $bp->displayed_user->id ) ) ? $bp->displayed_user->domain : $bp->loggedin_user->domain;

			$profile_link = $domain . $bp->activity->slug . '/';

			$logout_url = $parts[0] . '&redirect_to=' . urlencode( $profile_link );
		}

		return $logout_url;
	}

	/**
	 * RENAME WordPress MENU ITEMS
	 *
	 * @since BuddyBoss 2.0
	 */
	function update_wp_menus() {
		global $wp_admin_bar, $bp;

		$domain = $bp->loggedin_user->domain;

		$profile_link = $domain . $bp->activity->slug . '/';

		$activity_link = trailingslashit( $domain . $bp->activity->slug );

		// ADD ITEMS
		if ( is_user_logged_in() ) {
			// REMOVE ITEMS
			$wp_admin_bar->remove_menu( 'my-account-activity-mentions' );
			$wp_admin_bar->remove_menu( 'my-account-activity-personal' );
			$wp_admin_bar->remove_menu( 'my-account-activity-favorites' );
			$wp_admin_bar->remove_menu( 'my-account-activity-friends' );
			$wp_admin_bar->remove_menu( 'my-account-activity-groups' );

			// Change menus item to link to wall
			$user_info = $wp_admin_bar->get_node( 'user-info' );
			if ( ! is_object( $user_info ) ) {
				$user_info = new stdClass();
			}
			$user_info->href = trailingslashit( $activity_link );
			$wp_admin_bar->add_node( $user_info );

			$my_acct = $wp_admin_bar->get_node( 'my-account' );
			if ( ! is_object( $my_acct ) ) {
				$my_acct = new stdClass();
			}
			$my_acct->href = trailingslashit( $activity_link );
			$wp_admin_bar->add_node( $my_acct );

			// Change 'Activity' to 'Wall'
			$wp_admin_bar->add_menu(
				array(
					'parent' => 'my-account-buddypress',
					'id'     => 'my-account-' . $bp->activity->id,
					'title'  => $this->options['PERSONAL_TAB_NAME'],
					'href'   => trailingslashit( $activity_link ),
				)
			);

			// Personal/Wall
			$wp_admin_bar->add_menu(
				array(
					'parent' => 'my-account-' . $bp->activity->id,
					'id'     => 'my-account-' . $bp->activity->id . '-wall',
					'title'  => $this->options['PERSONAL_TAB_NAME'],
					'href'   => trailingslashit( $activity_link ),
				)
			);

			// News Feed
			$wp_admin_bar->add_menu(
				array(
					'parent' => 'my-account-' . $bp->activity->id,
					'id'     => 'my-account-' . $bp->activity->id . '-feed',
					'title'  => $this->options['FEED_TAB_NAME'],
					'href'   => trailingslashit( $activity_link . 'news-feed' ),
				)
			);

			// Favorites
			$wp_admin_bar->add_menu(
				array(
					'parent' => 'my-account-' . $bp->activity->id,
					'id'     => 'my-account-' . $bp->activity->id . '-favorites',
					'title'  => $this->options['FAV_TAB_NAME'],
					'href'   => trailingslashit( $activity_link . 'favorites' ),
				)
			);
		}
	}

	/**
	 * WRAPPER FUNCTION, WILL BE DEPRECATED
	 */
	function is_friend( $id ) {
		return buddy_classic_is_my_friend( $id );
	}

	/**
	 * Activity types from the activity filter in the BuddyPress AJAX query string.
	 *
	 * The query string comes from the visitor's filter cookie and POST data, so
	 * every type is reduced to a sanitize_key() value and only ever used as a
	 * prepared-statement argument.
	 *
	 * @return string[]|false The types, or false when no filter is set.
	 */
	public function get_filter_types() {
		global $buddy_classic_ajax_qs;

		$ajax_qs = ! empty( $buddy_classic_ajax_qs ) ? wp_parse_args( $buddy_classic_ajax_qs ) : false;

		if ( ! is_array( $ajax_qs ) || ! isset( $ajax_qs['action'] ) || ! is_string( $ajax_qs['action'] ) ) {
			return false;
		}

		$types = array_filter( array_map( 'sanitize_key', explode( ',', $ajax_qs['action'] ) ) );

		return empty( $types ) ? false : array_values( array_unique( $types ) );
	}

	/**
	 * GET WALL ACTIVITES
	 *
	 * @param int $page     Page number.
	 * @param int $per_page Items per page (used for the offset; 40 rows are fetched).
	 * @return string|null Comma-separated activity ids, or null when there are none.
	 */
	function get_wall_activities( $page = 0, $per_page = 20 ) {
		global $bp, $wpdb;

		$page     = (int) $page;
		$per_page = (int) $per_page;
		$min      = ( $page > 0 ) ? ( $page - 1 ) * $per_page : 0;

		$wpdb->show_errors = BUDDY_CLASSIC_DEBUG;
		$user_id           = (int) $bp->displayed_user->id;

		buddy_classic_log( "Looking at $user_id" );
		$user_filter = (string) $bp->displayed_user->domain;

		$table = bp_core_get_table_prefix() . 'bp_activity';
		$types = $this->get_filter_types();

		if ( $types ) {
			// A filter is set: only the displayed user's items of those types.
			$activities = $wpdb->get_col(
				$wpdb->prepare(
					'SELECT DISTINCT id FROM %i WHERE user_id = %d AND type IN (' . implode( ', ', array_fill( 0, count( $types ), '%s' ) ) . ') ORDER BY date_recorded DESC LIMIT %d, 40',
					array_merge( array( $table, $user_id ), $types, array( $min ) )
				)
			);
		} else {
			// The displayed user's own items, plus items that mention them (link to their profile).
			$activities = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT id FROM %i WHERE ( user_id = %d AND type != 'activity_comment' AND type != 'friends' ) OR ( content LIKE %s AND type != 'activity_comment' ) ORDER BY date_recorded DESC LIMIT %d, 40",
					$table,
					$user_id,
					'%' . $wpdb->esc_like( $user_filter ) . '%',
					$min
				)
			);
		}

		buddy_classic_log( $activities );

		if ( empty( $activities ) ) {
			return null;
		}

		return implode( ',', array_map( 'intval', $activities ) );
	}


	/**
	 * GET FEED ACTIVITES
	 *
	 * @param int $page     Page number.
	 * @param int $per_page Items per page (used for the offset; 40 rows are fetched).
	 * @return string|null Comma-separated activity ids, or null when there are none.
	 */
	function get_feed_activities( $page = 0, $per_page = 20 ) {
		global $bp, $wpdb;

		$page     = (int) $page;
		$per_page = (int) $per_page;
		$min      = ( $page > 0 ) ? ( $page - 1 ) * $per_page : 0;

		$wpdb->show_errors = BUDDY_CLASSIC_DEBUG;

		$user_id = (int) $bp->displayed_user->id;

		buddy_classic_log( "Looking at $user_id" );

		// Get friend's user IDs.
		$user_ids = array_filter( array_map( 'intval', (array) friends_get_friend_user_ids( $user_id, false, false ) ) );

		// Without friends there is nothing in the feed (the old query failed on "IN ()" here).
		if ( empty( $user_ids ) ) {
			return null;
		}

		$table = bp_core_get_table_prefix() . 'bp_activity';
		$types = $this->get_filter_types();

		if ( $types ) {
			// A filter is set: only the friends' items of those types.
			$activities = $wpdb->get_col(
				$wpdb->prepare(
					'SELECT DISTINCT id FROM %i WHERE user_id IN (' . implode( ', ', array_fill( 0, count( $user_ids ), '%d' ) ) . ') AND type IN (' . implode( ', ', array_fill( 0, count( $types ), '%s' ) ) . ') ORDER BY date_recorded DESC LIMIT %d, 40',
					array_merge( array( $table ), $user_ids, $types, array( $min ) )
				)
			);
		} else {
			// The friends' items, plus the groups the displayed user joined.
			$activities = $wpdb->get_col(
				$wpdb->prepare(
					'SELECT DISTINCT id FROM %i WHERE ( user_id IN (' . implode( ', ', array_fill( 0, count( $user_ids ), '%d' ) ) . ") AND type != 'activity_comment' ) OR ( user_id = %d AND component = 'groups' ) ORDER BY date_recorded DESC LIMIT %d, 40",
					array_merge( array( $table ), $user_ids, array( $user_id, $min ) )
				)
			);
		}

		buddy_classic_log( $activities );

		if ( empty( $activities ) ) {
			return null;
		}

		return implode( ',', array_map( 'intval', $activities ) );
	}

	/**
	 * Retrieve likes for current activity (within activity loop)
	 *
	 * @since 2.0
	 */
	function has_likes( $actid = null ) {
		if ( $actid === null ) {
			$actid = bp_get_activity_id();
		}

		return bp_activity_get_meta( $actid, 'favorite_count' );
	}
} // end of BUDDY_CLASSIC_WALL class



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
	$at_mention_title = sprintf( __( '@%s Mentions', 'buddy-classic' ), bp_get_loggedin_user_username() );

	if ( (int) $total_items > 1 ) {
		$text = sprintf( __( 'You have %1$d new mentions', 'buddy-classic' ), (int) $total_items );
	} else {
		$user_fullname = bp_core_get_user_displayname( $poster_user_id );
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

	if ( $actid === 0 ) {
		return false;
	}

	if ( isset( $buddy_classic_wall->likes_store[ $actid ] ) ) {
		return false;
	}

	$count = (int) bp_activity_get_meta( $actid, 'favorite_count' );

	$buddy_classic_wall->likes_store[ $actid ] = 1;

	if ( $count === 0 ) {
		return false;
	}

	$subject  = ( $count == 1 ) ? __( 'person', 'buddy-classic' ) : __( 'people', 'buddy-classic' );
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
	if ( isset( $ran[ $actid ] ) && $ran[ $actid ] === true ) {
		return;
	}

	$ran[ $actid ] = true;

	$actid = (int) $actid;

	if ( $actid === 0 ) {
		return false;
	}

	$count = (int) bp_activity_get_meta( $actid, 'favorite_count' );

	if ( $count === 0 ) {
		return false;
	}

	$subject   = ( $count == 1 ) ? __( 'person', 'buddy-classic' ) : __( 'people', 'buddy-classic' );
	$verb      = ( $count > 1 ) ? __( 'like', 'buddy-classic' ) : __( 'likes', 'buddy-classic' );
	$count_txt = number_format_i18n( $count ) . ' ';

	// Change wording to YOU like this if the user is logged in and likes this item
	if ( is_user_logged_in() ) {
		$user_id = $bp->loggedin_user->id;

		$favorite_activity_entries = bp_get_user_meta( $user_id, 'bp_favorite_activities', true );

		if ( ! empty( $favorite_activity_entries ) && in_array( $actid, $favorite_activity_entries ) ) {
			$count_txt = '';
			$verb      = __( 'like', 'buddy-classic' );

			// If count is 1, only you like this
			if ( $count == 1 ) {
				$subject = __( 'You', 'buddy-classic' );
			}
			// If count is > 1, you and $count-1 other people like this
			else {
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
	}

	// If we do have an activity ID we can get comment count easily
	else {

		// If there are no comments we need to wrap this in a UL
		if ( ! bp_activity_get_comment_count() ) {
			$wrap_in_ul = true;
		}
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
	if ( $bp->current_action == 'just-me' && ( ! isset( $tgt->id ) || $tgt->id == 0 ) ) {
		return;
	}

	// It's either an @ mention, status update, or forum post.
	if ( ( $bp->current_action == 'just-me' && $user->id == $tgt->id ) || $bp->current_action == 'forum' ) {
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

			// It's mentioning one person
			if ( $len == 1 ) {
				$user_id  =
				$tgt      = bp_core_get_core_userdata( (int) $uids[0] );
				$user_url = '<a href="' . esc_url( $user->domain ) . '">' . esc_html( $user->fullname ) . '</a>';
				$tgt_url  = '<a href="' . esc_url( bp_core_get_userlink( $uids[0], false, true ) ) . '">@' . esc_html( $tgt->user_login ) . '</a>';

				$mentions_action = ' ' . esc_html__( 'mentioned', 'buddy-classic' ) . ' ' . $tgt_url;
			}

			// It's mentioning multiple people
			elseif ( $len > 1 ) {
				$user_url        = '<a href="' . esc_url( $user->domain ) . '">' . esc_html( $user->fullname ) . '</a>';
				$mentions_action = $user_url . ' ' . esc_html__( 'mentioned', 'buddy-classic' ) . ' ' . (int) $len . ' ' . esc_html__( 'people', 'buddy-classic' );
			}

			// If it's a forum post let's define some forum topic text
			if ( $bp->current_action == 'forum' ) {
				$new_action = str_replace( ' replied to the forum topic', $mentions_action . ' in the forum topic', $activity->action );
			}

			// If it's a plublic message let's define that text as well
			elseif ( $len > 0 ) {
				$new_action = $user_url . ' ' . $mentions_action . ' ' . esc_html__( 'in a public message', 'buddy-classic' );
			}

			// Otherwise it's a normal status update
			else {
				$new_action = false;
			}
		}
	}

	// It's a normal wall post because the displayed ID doesn't match the logged in ID
	// And we're on activity page. As in the post form, only friends (and site
	// admins) write on a Wall; anyone else's post stays a plain @mention.
	elseif ( $bp->current_action == 'just-me' && $user->id != $tgt->id
			&& ( buddy_classic_is_my_friend( $tgt->id ) || is_super_admin() || buddy_classic_is_admin() ) ) {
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

	if ( $action != 'just-me' && $action != 'news-feed' ) {
		// if we're on a different page than wall pass qs as is
		return $qs;
	}

	// else modify it to include wall activities

	// see if we have a page string
	$page = 1;
	if ( preg_match( '/page=\d+/', $qs, $m ) ) {
		$page = intval( str_replace( 'page=', '', $m[0] ) ); // if so grab the number
	}

	$activities = $action == 'just-me'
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
	if ( $id === null ) {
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
