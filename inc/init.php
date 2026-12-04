<?php
/**
 * @package WordPress
 * @subpackage Buddy_Classic
 * @since BuddyBoss 2.0
 */


// Back-compat for child themes written for BuddyBoss 3.x. Loaded first: see the file header.
require_once __DIR__ . '/deprecated.php';

/**
 * Theme version. Keep equal to "Version" in style.css; also used to bust the
 * browser cache of the theme's own scripts and styles.
 */
define( 'BUDDY_CLASSIC_VERSION', '0.9.0' );

/****************************** MAIN BUDDY CLASSIC THEME CLASS ******************************/

class Buddy_Classic_Theme {

	/**
	 * BuddyBoss parent/main theme path
	 *
	 * @var string
	 */
	public $tpl_dir;

	/**
	 * BuddyBoss parent theme url
	 *
	 * @var string
	 */
	public $tpl_url;

	/**
	 * BuddyBoss includes path
	 *
	 * @var string
	 */
	public $inc_dir;

	/**
	 * BuddyBoss includes url
	 *
	 * @var string
	 */
	public $inc_url;

	/**
	 * BuddyBoss options array
	 *
	 * @var array
	 */
	public $opt;

	/**
	 * BuddyBoss modules array
	 *
	 * @var array
	 */
	public $mods;

	/**
	 * Check if BuddyPress is active
	 */
	public $buddypress_active;

	/**
	 * Check if BBPress is active
	 */
	public $bbpress_active;

	/**
	 * Helper for the BuddyPress legacy template pages, set on init.
	 *
	 * @var Buddy_Classic_BP_Legacy|null
	 */
	public $bp_legacy;

	/**
	 * Constructor
	 */
	public function __construct() {
		/**
		 * Globals, constants, theme path etc
		 */
		$this->globals();

		/**
		 * Load BuddyBoss options
		 */
		$this->options();

		/**
		 * Load required theme files
		 */
		$this->includes();

		/**
		 * Load BuddyBoss modules
		 */
		$this->modules();

		/**
		 * Actions/filters
		 */
		$this->actions_filters();

		/**
		 * Assets
		 */
		$this->assets();
	}

	/**
	 * Global variables
	 */
	public function globals() {
		global $bp, $buddy_classic_debug_log, $buddy_classic_js_params;

		// Get theme path
		$this->tpl_dir = get_template_directory();

		// Get theme url
		$this->tpl_url = get_template_directory_uri();

		// Get includes path
		$this->inc_dir = $this->tpl_dir . '/inc';

		// Get includes url
		$this->inc_url = $this->tpl_url . '/inc';

		if ( ! defined( 'BUDDY_CLASSIC_DEBUG' ) ) {
			define( 'BUDDY_CLASSIC_DEBUG', (bool) buddy_classic_legacy_constant( 'BUDDYBOSS_DEBUG', false ) );
		}

		// Set BuddyPress and BBPress as inactive by default, then we hook into
		// their init actions to set these variables to true when they're active
		$this->buddypress_active = false;
		$this->bbpress_active    = false;

		// Messages collected by buddy_classic_log() when BUDDY_CLASSIC_DEBUG is on.
		$buddy_classic_debug_log = array();

		// Child themes can add variables to this array for JS on the front end
		if ( empty( $buddy_classic_js_params ) ) {
			$buddy_classic_js_params = array();
		}

		// Child themes written for BuddyBoss 3.x use the old global name.
		if ( ! empty( $GLOBALS['buddyboss_js_params'] ) && is_array( $GLOBALS['buddyboss_js_params'] ) ) {
			$buddy_classic_js_params = array_merge( $GLOBALS['buddyboss_js_params'], (array) $buddy_classic_js_params );
		}
	}

	/**
	 * Load options
	 */
	public function options() {
		$opt = get_option( 'buddy_classic_theme_options' );

		$old_wall_opt = get_option( 'buddy_classic_wall_on' );
		$old_pics_opt = get_option( 'buddy_classic_pics_on' );

		$wall_enabled = $old_wall_opt == true || ( isset( $opt['mod_wall'] ) && $opt['mod_wall'] == true );
		$pics_enabled = $old_pics_opt == true || ( isset( $opt['mod_pics'] ) && $opt['mod_pics'] == true );

		if ( ! defined( 'BUDDY_CLASSIC_WALL_ENABLED' ) ) {
			define( 'BUDDY_CLASSIC_WALL_ENABLED', (bool) buddy_classic_legacy_constant( 'BUDDYBOSS_WALL_ENABLED', $wall_enabled ) );
		}
		if ( ! defined( 'BUDDY_CLASSIC_PICS_ENABLED' ) ) {
			define( 'BUDDY_CLASSIC_PICS_ENABLED', (bool) buddy_classic_legacy_constant( 'BUDDYBOSS_PICS_ENABLED', $pics_enabled ) );
		}

		$this->opt['mod_wall'] = $wall_enabled;
		$this->opt['mod_pics'] = $pics_enabled;
	}

	/**
	 * Includes
	 */
	public function includes() {
		// Admin options
		// Compatibility with current BuddyPress/WordPress/PHP
		require_once $this->inc_dir . '/compat.php';

		// Migration of BuddyBoss 3.x settings and content.
		require_once $this->inc_dir . '/class-buddy-classic-migration.php';
		Buddy_Classic_Migration::register();

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			require_once $this->inc_dir . '/class-buddy-classic-cli.php';
			WP_CLI::add_command( 'buddy-classic', 'Buddy_Classic_CLI' );
		}

		require_once $this->inc_dir . '/admin.php';

		// Theme setup
		require_once $this->inc_dir . '/theme-functions.php';

		// Theme customizer
		require_once $this->inc_dir . '/customizer/customizer-loader.php';

		// Slides
		require_once $this->inc_dir . '/slides/slides-loader.php';

		// BuddyPress legacy plugin support
		require_once $this->inc_dir . '/bp-legacy/bp-legacy-loader.php';

		// Debug functions
		require_once $this->inc_dir . '/debug.php';

		// BuddyPress Modules
		if ( class_exists( 'BP_Component' ) ) {
			// Widgets
			require_once $this->inc_dir . '/widgets/profile-widget-loader.php';

			// Wall
			if ( file_exists( $this->inc_dir . '/wall/wall-loader.php' ) ) {
				require_once $this->inc_dir . '/wall/wall-loader.php';
			}

			// Photos
			if ( file_exists( $this->inc_dir . '/pics/pics-loader.php' ) ) {
				require_once $this->inc_dir . '/pics/pics-loader.php';
			}
		}
	}

	/**
	 * Load BuddyBoss modules/plugins
	 */
	public function modules() {
		global $buddy_classic_wall, $buddy_classic_pics;

		// If Wall module is active instantiate class, only if the theme is still using
		// the packaged plugin/module
		if ( $this->opt['mod_wall'] && class_exists( 'Buddy_Classic_Wall' )
				&& file_exists( $this->inc_dir . '/wall/wall-loader.php' ) ) {
			$buddy_classic_wall = new Buddy_Classic_Wall();
		}

		// If Pics module is active instantiate class, only if the theme is still using
		// the packaged plugin/module
		if ( $this->opt['mod_pics'] && class_exists( 'Buddy_Classic_Pics' )
				&& file_exists( $this->inc_dir . '/pics/pics-loader.php' ) ) {
			$buddy_classic_pics = new Buddy_Classic_Pics();
		}
	}

	/**
	 * Actions and filters
	 */
	public function actions_filters() {
		// If BuddyPress or BBPress is active we'll update our
		// global variable (theme uses this later on)
		add_action( 'bp_init', array( $this, 'set_buddypress_active' ) );
		add_action( 'bbp_init', array( $this, 'set_bbpress_active' ) );
	}

	/**
	 * Assets
	 */
	public function assets() {
		if ( ! class_exists( 'BP_Legacy' ) ) {
			return false;
		}
	}

	/**
	 * Set BuddyPress global variable to true
	 */
	public function set_buddypress_active() {
		$this->buddypress_active = true;
	}

	/**
	 * Set BBPress global variable to true
	 */
	public function set_bbpress_active() {
		$this->bbpress_active = true;
	}

	/**
	 * Utility function for loading modules
	 */
	public function add_mod( $mod_info ) {
		if ( ! isset( $mod_info['name'] ) ) {
			wp_die( esc_html__( 'Module does not have the proper info array', 'buddy-classic' ) );
		}

		$this->mods[ $mod_info['name'] ] = $mod_info;

		return true;
	}

	/**
	 * Check if a module is active
	 */
	public function is_active( $name ) {
		$active = false;

		// Check for active module
		if ( isset( $this->mods[ $name ] )
				&& isset( $this->mods[ $name ]['active'] )
				&& $this->mods[ $name ]['active'] == true ) {
			$active = true;
		}

		// Check for active module (old way, soon to be deprecated)
		if ( isset( $this->opt[ 'mod_' . $name ] ) ) {
			return $this->opt[ 'mod_' . $name ];
		}

		return $active;
	}
}

$GLOBALS['buddy_classic'] = new Buddy_Classic_Theme();
buddy_classic_define_legacy_aliases();

function buddy_classic() {
	return $GLOBALS['buddy_classic'];
}
