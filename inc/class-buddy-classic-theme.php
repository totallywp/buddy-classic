<?php
/**
 * The main theme class: loads the theme files and modules and holds the
 * theme options.
 *
 * @package WordPress
 * @subpackage Buddy_Classic
 * @since BuddyBoss 2.0
 */

/****************************** MAIN BUDDY CLASSIC THEME CLASS ******************************/

class Buddy_Classic_Theme {

	/**
	 * Parent theme path
	 *
	 * @var string
	 */
	public $tpl_dir;

	/**
	 * Parent theme URL
	 *
	 * @var string
	 */
	public $tpl_url;

	/**
	 * Includes path
	 *
	 * @var string
	 */
	public $inc_dir;

	/**
	 * Includes URL
	 *
	 * @var string
	 */
	public $inc_url;

	/**
	 * Theme options
	 *
	 * @var array
	 */
	public $opt;

	/**
	 * Theme modules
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
		 * Load the theme options
		 */
		$this->options();

		/**
		 * Load required theme files
		 */
		$this->includes();

		/**
		 * Load the theme modules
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
			define( 'BUDDY_CLASSIC_DEBUG', false );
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
		$buddy_classic_js_params = array_merge( buddy_classic_legacy_js_params(), (array) $buddy_classic_js_params );
	}

	/**
	 * Load options
	 *
	 * The Wall is in the Buddy Extras plugin, Photos in the plugin that runs
	 * them (see inc/extras.php); mod_wall and mod_pics say whether they are
	 * active, for is_active().
	 */
	public function options() {
		$this->opt = array(
			'mod_wall' => buddy_classic_extras_active( 'wall' ),
			'mod_pics' => buddy_classic_extras_active( 'photos' ),
		);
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

		// Styles (alternative looks), read by the Customizer and the asset loader.
		require_once $this->inc_dir . '/styles.php';

		// Theme customizer
		require_once $this->inc_dir . '/customizer/customizer-loader.php';

		// Default member and group avatars (Customizer > Buddy Classic > Default Avatars)
		require_once $this->inc_dir . '/avatars.php';

		// BuddyPress legacy plugin support
		require_once $this->inc_dir . '/bp-legacy/bp-legacy-loader.php';

		// Debug functions
		require_once $this->inc_dir . '/debug.php';

		// BuddyPress Modules
		if ( class_exists( 'BP_Component' ) ) {
			// Widgets
			require_once $this->inc_dir . '/widgets/profile-widget-loader.php';
		}
	}

	/**
	 * Load the theme modules
	 *
	 * The Wall and Photos modules are in plugins (see inc/extras.php); Slides
	 * load themselves (inc/slides/). Kept for child themes that call it.
	 */
	public function modules() {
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
				&& true == $this->mods[ $name ]['active'] ) {
			$active = true;
		}

		// Check for active module (old way, soon to be deprecated)
		if ( isset( $this->opt[ 'mod_' . $name ] ) ) {
			return $this->opt[ 'mod_' . $name ];
		}

		return $active;
	}
}
