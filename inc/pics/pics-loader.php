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

class Buddy_Classic_Pics extends BP_Component {

	/**
	 * BUDDYPRESS VARIABLES
	 *
	 * @since BuddyBoss 2.0
	 */

	/**
	 * OPTIONS
	 *
	 * @since BuddyBoss 2.0
	 */
	private $options;

	/**
	 * SHOW INLINE COMMENTS PIC PAGE
	 *
	 * @since BuddyBoss 2.0
	 */
	public $redirect_single = false;
	public $show_single     = false;

	/**
	 * PICTURE GRID TEMPLATE VARIABLS
	 *
	 * @since BuddyBoss 2.0
	 */
	public $grid_has_pics      = false;
	public $grid_num_pics      = 0;
	public $grid_current_pic   = null;
	public $grid_pic_index     = 0;
	public $grid_data          = array();
	public $grid_html          = null;
	public $grid_has_run       = false;
	public $grid_pagination    = null;
	public $grid_num_pages     = 0;
	public $grid_current_page  = 1;
	public $grid_pics_per_page = 15;

	/**
	 * STORAGE
	 *
	 * @since BuddyBoss 2.0
	 */
	public $cache;

	/**
	 * INITIALIZE CLASS
	 *
	 * @since BuddyBoss 2.0
	 */
	function __construct( $options = null ) {
		// The name is translated in setup_globals(): this runs while the theme
		// loads, and translations must not be loaded before init.
		parent::start(
			BUDDY_CLASSIC_PICS_SLUG,
			'Photos',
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

		$this->name = __( 'Photos', 'buddy-classic' );

		if ( isset( $options ) && $options != null ) {
			$this->options = $options;
		} else {
			// Default configuration. Built here, not when the file loads, because
			// translations must not be loaded before init.
			$this->options = array(
				'MENU_NAME' => __( 'Photos', 'buddy-classic' ),
			);
			buddy_classic_log( 'PICS Using default config' );
		}

		// Log
		buddy_classic_log( $this->options );

		parent::setup_globals(
			array(
				'has_directory' => false,
			)
		);
	}

	/**
	 * SETUP ACTIONS
	 *
	 * @since  BuddyBoss 3.0
	 */
	public function setup_actions() {
		global $buddy_classic;

		// Add body class
		add_filter( 'body_class', array( $this, 'add_body_class' ) );

		// Caching
		$this->cache = get_transient( 'buddy_classic_pics_cache' );
		add_action( 'wp_shutdown', array( $this, 'shutdown' ) );

		// Globals
		add_action( 'bp_setup_globals', array( $this, 'setup_globals' ) );

		// Menu
		add_action( 'bp_setup_nav', array( $this, 'setup_bp_menu' ), 100 );
		add_action( 'wp_before_admin_bar_render', array( $this, 'setup_wp_menu' ), 100 );

		// Add a query string to show inline content for single pictures.
		// Read-only view switches (they only pick a template), so no nonce.
		$this->redirect_single = ( isset( $_GET['buddy_classic_ajax_pic'] ) && 'true' === $_GET['buddy_classic_ajax_pic'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view switch.

		if ( $this->redirect_single === true ) {
			add_filter( 'bp_activity_permalink_redirect_url', array( $this, 'single_pic_uri' ) );
		}

		// Show single picture without header or footer for inline lightbox
		$this->show_single = ( isset( $_GET['buddy_classic_ajax_pic_page'] ) && 'true' === $_GET['buddy_classic_ajax_pic_page'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view switch.

		if ( $this->show_single === true ) {
			add_filter( 'bp_activity_template_profile_activity_permalink', array( $this, 'single_pic_template' ) );
			add_action( 'after_setup_theme', array( $this, 'single_pic_remove_confirmation_js' ) );
		}

		add_action( 'after_setup_theme', array( $this, 'assets' ) );

		parent::setup_actions();
	}

	/**
	 * LOAD ASSETS
	 *
	 * @since  BuddyBoss 3.0
	 */
	function assets() {
		if ( ! is_admin() ) { // no loading in the dashboard

			// Styles
			wp_enqueue_style( 'buddy_classic_pics_main', get_template_directory_uri() . '/inc/pics/css/pics.css', false, BUDDY_CLASSIC_VERSION, 'all' );

			// Scripts
			wp_enqueue_script( 'buddy_classic_pics_klass', get_template_directory_uri() . '/inc/pics/js/klass.min.js', array( 'jquery' ), '0.8.7', false );
			wp_enqueue_script( 'buddy_classic_pics_popup', get_template_directory_uri() . '/inc/pics/js/code.photoswipe.jquery-3.0.5.min.js', array( 'jquery' ), '0.8.7', false );
			wp_enqueue_script( 'plupload', false, array( 'jquery' ) );
			wp_enqueue_script( 'plupload-html5', false, array( 'jquery' ) );
			wp_enqueue_script( 'plupload-flash', false, array( 'jquery' ) );
		}
	}

	/**
	 * SETUP MENU, ADD NAVIGATION OPTIONS
	 *
	 * @since   BuddyBoss 2.0
	 * @todo: cache the amount of pics
	 */
	function setup_bp_menu() {
		global $wpdb, $bp;

		if ( ! isset( $bp->displayed_user->id ) ) {
			return;
		}
		$photos_cnt = buddy_classic_pics_count_user_pictures( (int) $bp->displayed_user->id );

		/* Add 'Photos' to the main user profile navigation */
		bp_core_new_nav_item(
			array(
				/* translators: %d: number of photos. */
				'name'                => sprintf( __( 'Photos <span>%d</span>', 'buddy-classic' ), $photos_cnt ),
				'slug'                => BUDDY_CLASSIC_PICS_SLUG,
				'position'            => 80,
				'screen_function'     => 'buddy_classic_pics_screen_picture_grid',
				'default_subnav_slug' => 'my-gallery',
			)
		);

		$buddy_classic_pics_link = $bp->displayed_user->domain . BUDDY_CLASSIC_PICS_SLUG . '/';

		bp_core_new_subnav_item(
			array(
				'name'            => __( 'Photos', 'buddy-classic' ),
				'slug'            => 'my-gallery',
				'parent_slug'     => BUDDY_CLASSIC_PICS_SLUG,
				'parent_url'      => $buddy_classic_pics_link,
				'screen_function' => 'buddy_classic_pics_screen_picture_grid',
				'position'        => 10,
			)
		);
	}

	public function setup_wp_menu() {
		// Photos
		if ( is_user_logged_in() ) {
			global $wp_admin_bar, $bp;

			$buddy_classic_pics_link = $bp->loggedin_user->domain . BUDDY_CLASSIC_PICS_SLUG . '/';

			$wp_admin_bar->add_menu(
				array(
					'parent' => 'my-account-buddypress',
					'id'     => 'my-account-photos',
					'title'  => __( 'Photos', 'buddy-classic' ),
					'href'   => $buddy_classic_pics_link,
				)
			);

			$wp_admin_bar->add_menu(
				array(
					'parent' => 'my-account-photos',
					'id'     => 'my-account-photos-view',
					'title'  => __( 'View', 'buddy-classic' ),
					'href'   => $buddy_classic_pics_link,
				)
			);
		}
	}

	/**
	 * SAVES CACHE @ WP SHUTDOWN
	 *
	 * @since BuddyBoss 1.5
	 */
	function shutdown() {
		set_transient( 'buddy_classic_pics_cache', $this->cache );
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
		$classes[] = 'buddyboss-active-pics';
		return $classes;
	}

	/**
	 * Filter current redirect URL to add single picture comment/view query string
	 *
	 * @since BuddyBoss 2.0
	 */
	public function single_pic_uri( $orig ) {
		$parts = parse_url( $orig );
		$new   = $parts['scheme'] . '://' . $parts['host'] . rtrim( $parts['path'], '/' ) . '/?buddy_classic_ajax_pic_page=true';
		return $new;
	}

	/**
	 * Filter current template file to use header and footer free ajax template
	 *
	 * @since BuddyBoss 2.0
	 */
	public function single_pic_template( $tpl ) {
		// With theme compatibility bp_core_load_template() does not look the
		// template up, so point it at the file directly.
		add_filter( 'bp_located_template', array( $this, 'locate_single_pic_template' ) );

		return '/inc/pics/templates/single-picture';
	}

	/**
	 * Uses the header- and footer-free single picture template for the lightbox.
	 *
	 * @since 0.9.0
	 *
	 * @param string $located Template BuddyPress found, if any.
	 * @return string
	 */
	public function locate_single_pic_template( $located ) {
		return $located ? $located : locate_template( array( 'inc/pics/templates/single-picture.php' ) );
	}

	public function single_pic_remove_confirmation_js() {
		remove_action( 'wp_head', 'bp_core_confirmation_js', 100 );
	}
} // end of BUDDY_CLASSIC_PICS class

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
				if ( $pic['privacy'] == 'loggedin' && ! $bp_loggedin_user_id ) {
						continue;
				}
				if ( $pic['privacy'] == 'friends' && ! friends_check_friendship( $bp_loggedin_user_id, $bp_displayed_user_id ) ) {
						continue;
				}
				if ( $pic['privacy'] == 'groupfriends' && ( ! friends_check_friendship( $bp_loggedin_user_id, $bp_displayed_user_id || ! groups_is_user_member( $bp_loggedin_user_id, $bp_displayed_user_id ) ) ) ) {
						continue;
				}
				if ( $pic['privacy'] == 'grouponly' && ! groups_is_user_member( $bp_loggedin_user_id, $bp_displayed_user_id ) ) {
						continue;
				}
				if ( $pic['privacy'] == 'groupmoderators' && ! groups_is_user_mod( $bp_loggedin_user_id, $bp_displayed_user_id ) ) {
						continue;
				}
				if ( $pic['privacy'] == 'groupadmins' && ! groups_is_user_admin( $bp_loggedin_user_id, $bp_displayed_user_id ) ) {
						continue;
				}
				if ( $pic['privacy'] == 'adminsonly' && ! $is_super_admin ) {
						continue;
				}
				if ( $pic['privacy'] == 'onlyme' && $bp_loggedin_user_id != $bp_displayed_user_id ) {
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

				if ( is_array( $tn ) && ! empty( $tn ) && isset( $tn[0] ) && $tn[0] != '' ) {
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
	if ( $buddy_classic_pics->grid_has_run === false ) {
		buddy_classic_pics_screen_picture_grid_content();
		$buddy_classic_pics->grid_has_run = true;
		return $buddy_classic_pics->grid_has_pics;
	}

	if ( $buddy_classic_pics->grid_has_pics === true ) {
		if ( $buddy_classic_pics->grid_has_run === true ) {
			if ( $buddy_classic_pics->grid_num_pics < $buddy_classic_pics->grid_pic_index ) {
				return false;
			}
		}

		$buddy_classic_pics->grid_current_pic = $buddy_classic_pics->grid_pagination->fetchPagedRow();

		if ( $buddy_classic_pics->grid_current_pic === false ) {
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

	echo wp_kses_post( (string) $buddy_classic_pics->grid_pagination->fetchPagedNavigation() );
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

			if ( is_array( $img ) && ! empty( $img ) && isset( $img[0] ) && $img[0] != '' ) {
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
	global $activities_template;

	$current_activity = $activities_template->current_activity;

	$current_activity_id = $activities_template->activities[ $current_activity ]->id;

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
	global $buddy_classic_pics_img_size, $activities_template;

	$curr_id = $activities_template->current_activity;

	$act_id = $activities_template->activities[ $curr_id ]->id;

	$buddy_classic_pics_aid = bp_activity_get_meta( $act_id, 'buddy_classic_pics_aid' );

	$img_size = is_active_sidebar( 'Profile' ) ? 'buddy_classic_pic_med' : 'buddy_classic_pic_wide';

	$image = wp_get_attachment_image_src( $buddy_classic_pics_aid, $img_size );

	if ( $image !== false && is_array( $image ) && count( $image ) > 2 ) {
		$src = $image[0];
		$w   = $image[1];
		$h   = $image[2];

		$full = wp_get_attachment_image_src( $buddy_classic_pics_aid, 'full' );

		$width_markup = $w > 0 ? ' width="' . (int) $w . '"' : '';

		if ( $full !== false && is_array( $full ) && count( $full ) > 2 ) {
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
	global $buddy_classic_pics_img_size, $activities_template;

	$curr_id = $activities_template->current_activity;

	$act_id = $activities_template->activities[ $curr_id ]->id;

	$buddy_classic_pics_aid = bp_activity_get_meta( $act_id, 'buddy_classic_pics_aid' );

	$image = wp_get_attachment_image_src( $buddy_classic_pics_aid, 'full' );

	if ( $image !== false && is_array( $image ) && count( $image ) > 2 ) {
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
		$attachment_ids = $activity_ids = $aids2activity = array();
		foreach ( $all_aids as $aid ) {
			$attachment_ids[]                    = $aid['meta_value'];
			$aids2activity[ $aid['meta_value'] ] = $activity_ids[] = $aid['activity_id'];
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

	$name = $url = null;

	if ( $attachment !== null ) {
		$name = $attachment->post_title;

		$img_size = is_active_sidebar( 'Profile' ) ? 'buddy_classic_pic_med' : 'buddy_classic_pic_wide';

		$url_nfo = wp_get_attachment_image_src( $aid, $img_size );

		$url = is_array( $url_nfo ) && ! empty( $url_nfo ) ? $url_nfo[0] : null;
	}

	// The browser script puts these values into HTML, so escape them here.
	wp_send_json(
		array(
			'status'        => ( $attachment !== null ),
			'attachment_id' => (int) $aid,
			'url'           => $url ? esc_url( $url ) : null,
			'name'          => null !== $name ? esc_attr( $name ) : null,
		)
	);
}
add_action( 'wp_ajax_buddy_classic_post_picture', 'buddy_classic_post_picture' );

class Buddy_Classic_Paginated {

	private $rs;                                    // result set
	private $pageSize;                      // number of records to display
	private $pageNumber;                    // the page to be displayed
	private $rowNumber;                     // the current row of data which must be less than the pageSize in keeping with the specified size
	private $offSet;
	private $layout;

	function __construct( $obj, $displayRows = 10, $pageNum = 1 ) {
		$this->setRs( $obj );
		$this->setPageSize( $displayRows );
		$this->assignPageNumber( $pageNum );
		$this->setRowNumber( 0 );
		$this->setOffSet( ( $this->getPageNumber() - 1 ) * ( $this->getPageSize() ) );
	}

	// implement getters and setters
	public function setOffSet( $offSet ) {
		$this->offSet = $offSet;
	}

	public function getOffSet() {
		return $this->offSet;
	}


	public function getRs() {
		return $this->rs;
	}

	public function setRs( $obj ) {
		$this->rs = $obj;
	}

	public function getPageSize() {
		return $this->pageSize;
	}

	public function setPageSize( $pages ) {
		$this->pageSize = $pages;
	}

	// accessor and mutator for page numbers
	public function getPageNumber() {
		return $this->pageNumber;
	}

	public function setPageNumber( $number ) {
		$this->pageNumber = $number;
	}

	// fetches the row number
	public function getRowNumber() {
		return $this->rowNumber;
	}

	public function setRowNumber( $number ) {
		$this->rowNumber = $number;
	}

	public function fetchNumberPages() {
		if ( ! $this->getRs() ) {
			return false;
		}

		$pages = ceil( count( $this->getRs() ) / (float) $this->getPageSize() );
		return $pages;
	}

	// sets the current page being viewed to the value of the parameter
	public function assignPageNumber( $page ) {
		if ( ( $page <= 0 ) || ( $page > $this->fetchNumberPages() ) || ( $page == '' ) ) {
			$this->setPageNumber( 1 );
		} else {
			$this->setPageNumber( $page );
		}
		// upon assigning the current page, move the cursor in the result set to (page number minus one) multiply by the page size
		// example  (2 - 1) * 10
	}

	public function fetchPagedRow() {
		if ( ( ! $this->getRs() ) || ( $this->getRowNumber() >= $this->getPageSize() ) ) {
			return false;
		}

		$this->setRowNumber( $this->getRowNumber() + 1 );
		$index = $this->getOffSet();
		$this->setOffSet( $this->getOffSet() + 1 );
		return $index;
	}

	public function isFirstPage() {
		return ( $this->getPageNumber() <= 1 );
	}

	public function isLastPage() {
		return ( $this->getPageNumber() >= $this->fetchNumberPages() );
	}

	public function fetchPagedLinks( $parent, $queryVars ) {
		$currentPage = $parent->getPageNumber();
		$str         = "<div class='pagination'>";

		if ( ! $parent->isFirstPage() ) {
			if ( $currentPage != 1 && $currentPage != 2 && $currentPage != 3 ) {
				$str .= "<a href='?page=1$queryVars' title='Start' class='pag-first'>" . __( 'First', 'buddy-classic' ) . ' (1)</a>';
			}
		}

		for ( $i = $currentPage - 2; $i <= $currentPage + 2; $i++ ) {
			// if i is less than one then continue to next iteration
			if ( $i < 1 ) {
				continue;
			}

			if ( $i > $parent->fetchNumberPages() ) {
				break;
			}

			if ( $i == $currentPage ) {
				$str .= "<span class='current'>$i</span>";
			} else {
				$str .= "<a class='pag-page' href=\"?page=$i$queryVars\">$i</a>";
			}

			if ( $currentPage != $parent->fetchNumberPages() || $i != $parent->fetchNumberPages() ) {
				$str .= '';
			}
		}//end for

		if ( ! $parent->isLastPage() ) {
			if ( $currentPage != $parent->fetchNumberPages() && $currentPage != $parent->fetchNumberPages() - 1 && $currentPage != $parent->fetchNumberPages() - 2 ) {
				$str .= "<a class='pag-last' href=\"?page=" . $parent->fetchNumberPages() . "$queryVars\" title=\"Last\">" . __( 'Last', 'buddy-classic' ) . ' (' . $parent->fetchNumberPages() . ')</a>';
			}
		}

		$str .= '</div>';

		return $str;
	}

	public function fetchPagedNavigation( $queryVars = '' ) {
		if ( count( $this->getRs() ) > $this->getPageSize() ) {
			return $this->fetchPagedLinks( $this, $queryVars );
		}
	}
} //end Buddy_Classic_Paginated
