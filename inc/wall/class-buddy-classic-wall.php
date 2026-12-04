<?php
/**
 * The Wall component: member Walls and the News Feed.
 *
 * @package WordPress
 * @subpackage Buddy_Classic
 * @since 3.0
 */

/**
 * BuddyPress component for the Wall.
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
		if ( isset( $this->options['UPDATE_MENUS'] ) && true == $this->options['UPDATE_MENUS'] ) {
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
	public function shutdown() {
		set_transient( 'buddy_classic_wall_cache', $this->cache );
	}

	/**
	 * GET OPTION
	 *
	 * @since BuddyBoss 1.5
	 */
	public function get_option( $name ) {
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
	public function add_body_class( $classes ) {
		$classes[] = 'buddyboss-active-wall';
		return $classes;
	}

	/**
	 * RENAME ACTIVITY LINK ON PROFILE SIDEBAR MENU
	 *
	 * @since BuddyBoss 1.5
	 */
	public function bbg_replace_activity_link( $v ) {
		return str_replace( 'Activity', $this->options['MENU_NAME'], $v );
	}

	/**
	 * REMOVE TABS FROM PROFILE HEADER
	 *
	 * @since BuddyBoss 1.5
	 */
	public function bbg_remove_activity_friends_subnav() {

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
	public function update_bp_menus() {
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
	public function newsfeed_logout_redirect_url() {
		global $bp;

		$action = $bp->current_action;

		if ( 'news-feed' == $action ) {
			add_filter( 'logout_url', array( $this, 'set_newsfeed_logout_url' ) );
		}
	}
	public function set_newsfeed_logout_url( $logout_url ) {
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
	public function update_wp_menus() {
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
	public function is_friend( $id ) {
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
	public function get_wall_activities( $page = 0, $per_page = 20 ) {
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
	public function get_feed_activities( $page = 0, $per_page = 20 ) {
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
	public function has_likes( $actid = null ) {
		if ( null === $actid ) {
			$actid = bp_get_activity_id();
		}

		return bp_activity_get_meta( $actid, 'favorite_count' );
	}
}
