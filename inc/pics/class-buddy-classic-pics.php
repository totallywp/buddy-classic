<?php
/**
 * The Photos component.
 *
 * @package WordPress
 * @subpackage Buddy_Classic
 * @since BuddyBoss 2.0
 */

/**
 * BuddyPress component for Photos.
 */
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
	public function __construct( $options = null ) {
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

		// Default configuration. Built here, not when the file loads, because
		// translations must not be loaded before init.
		$this->options = array(
			'MENU_NAME' => __( 'Photos', 'buddy-classic' ),
		);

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

		if ( true === $this->redirect_single ) {
			add_filter( 'bp_activity_permalink_redirect_url', array( $this, 'single_pic_uri' ) );
		}

		// Show single picture without header or footer for inline lightbox
		$this->show_single = ( isset( $_GET['buddy_classic_ajax_pic_page'] ) && 'true' === $_GET['buddy_classic_ajax_pic_page'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view switch.

		if ( true === $this->show_single ) {
			add_filter( 'bp_activity_template_profile_activity_permalink', array( $this, 'single_pic_template' ) );
			add_action( 'after_setup_theme', array( $this, 'single_pic_remove_confirmation_js' ) );
		}

		// Before the theme's own styles (priority 10), so the stylesheet order stays the same.
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ), 5 );

		parent::setup_actions();
	}

	/**
	 * LOAD ASSETS
	 *
	 * @since  BuddyBoss 3.0
	 */
	public function assets() {
		if ( ! is_admin() ) { // no loading in the dashboard

			// Styles
			wp_enqueue_style( 'buddy_classic_pics_main', get_template_directory_uri() . '/inc/pics/css/pics.css', array(), BUDDY_CLASSIC_VERSION, 'all' );

			// Scripts
			wp_enqueue_script( 'buddy_classic_pics_klass', get_template_directory_uri() . '/inc/pics/js/klass.min.js', array(), '1.0', false );
			wp_enqueue_script( 'buddy_classic_pics_popup', get_template_directory_uri() . '/inc/pics/js/code.photoswipe.jquery-3.0.5.min.js', array( 'jquery', 'buddy_classic_pics_klass' ), '3.0.5', false );
			wp_enqueue_script( 'plupload' );
		}
	}

	/**
	 * SETUP MENU, ADD NAVIGATION OPTIONS
	 *
	 * @since   BuddyBoss 2.0
	 * @todo: cache the amount of pics
	 */
	public function setup_bp_menu() {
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
	public function shutdown() {
		set_transient( 'buddy_classic_pics_cache', $this->cache );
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
}
