<?php
/**
 * Migration from BuddyBoss 3.x and 4.x (and older Buddy Classic data) to Buddy Classic.
 *
 * Buddy Classic 1.0.0 renamed every stored key (options, theme mods, the login
 * widget). This class copies the old values to the new keys so a site that
 * switches from BuddyBoss 3.x or 4.x keeps its settings.
 *
 * BuddyBoss 4.x stores the same options, theme mods, menu locations, sidebars
 * and login widget as 3.1, plus a few of its own (see v4_theme_mods() and
 * v4_options()): its Custom CSS is appended to WordPress's Additional CSS, its
 * relative logo URL is made absolute, and the settings Buddy Classic has no
 * equivalent for are reported, not copied.
 *
 * The Wall's data (module switch, activity meta) is copied by the Buddy Extras
 * plugin (Buddy_Extras_Migration), and that of Photos by the plugin that runs
 * them. Theme and plugins never touch each other's keys.
 *
 * Slides belong to whoever runs them (buddy_classic_slides_owner()). While a
 * Buddy Extras does, its migration copies them and this one leaves them alone.
 * While the theme does, migrate_slides() copies the plugin's switch to the
 * theme's setting (one option for the site, not a theme mod), renames
 * BuddyBoss 3.x's slides and gives their pictures the current size name: once
 * each time the theme takes Slides over (SLIDES_OWNED_OPTION), and on every
 * full run.
 *
 * Rules:
 * - Copy, never delete. Old keys stay, so switching back to BuddyBoss still works.
 *   The exceptions are core's Settings > Discussion default avatar, which
 *   has a single option (see migrate_avatar_default()), and the post type of
 *   the slides, which is renamed in place because copying posts would double
 *   them. The renamed ids are recorded, and revert_slides() undoes it.
 * - Never overwrite a value that already exists under the new key, i.e. one the
 *   user set in Buddy Classic.
 * - Idempotent: running it again only copies what is still missing.
 *
 * Runs on `after_switch_theme` and, via a stored version number, once after an
 * update. `wp buddy-classic migrate [--dry-run]` runs it by hand and reports.
 * The full list of keys is in the phase 02 inventory.
 *
 * @package Buddy_Classic
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Copies BuddyBoss 3.x settings and content into Buddy Classic.
 */
class Buddy_Classic_Migration {

	/**
	 * Version of the data layout. Bump it when a new migration step is added.
	 */
	const DB_VERSION = 4;

	/**
	 * Option that stores the migrated data version (the done-flag).
	 */
	const VERSION_OPTION = 'buddy_classic_db_version';

	/**
	 * Option that stores the summary of the last run.
	 */
	const LOG_OPTION = 'buddy_classic_migration_log';

	/**
	 * Option that keeps the Settings > Discussion default avatar the migration replaced.
	 */
	const AVATAR_BACKUP_OPTION = 'buddy_classic_migrated_avatar_default';

	/**
	 * Option with the ids of the slides this migration renamed. The theme's
	 * from before Slides moved to Buddy Extras; the name stays.
	 */
	const SLIDES_OPTION = 'buddy_classic_migrated_slide_ids';

	/**
	 * Where Buddy Extras recorded the slides it renamed. Read only.
	 */
	const PLUGIN_SLIDES_OPTION = 'bc_extras_migrated_slide_ids';

	/**
	 * Option that exists while the theme runs Slides and has taken them over:
	 * the setting it copied then ('switch', null when it copied none).
	 */
	const SLIDES_OWNED_OPTION = 'buddy_classic_slides_owned';

	/**
	 * Option with the theme's own switch of the slideshow, '1' or ''. One for
	 * the site, not a theme mod: see buddy_classic_slides_enabled().
	 */
	const SLIDES_SWITCH_OPTION = 'buddy_classic_slides';

	/**
	 * Old and new slides post type; their image sizes have the same names.
	 */
	const OLD_SLIDES_TYPE = 'buddyboss_slides';
	const NEW_SLIDES_TYPE = 'buddy_classic_slides';

	/**
	 * Old and new login widget id_base.
	 */
	const OLD_WIDGET_BASE = 'buddybossloginwidget';
	const NEW_WIDGET_BASE = 'buddy_classic_login_widget';

	/**
	 * Comment put above the BuddyBoss 4.x Custom CSS in Additional CSS.
	 */
	const CUSTOM_CSS_HEADER = '/* Custom CSS from the BuddyBoss theme (Customize > Custom CSS), copied by Buddy Classic. */';

	/**
	 * Whether to only report what would change.
	 *
	 * @var bool
	 */
	protected $dry_run = false;

	/**
	 * Report rows: step, from, to, result, count.
	 *
	 * @var array<int, array<string, string|int>>
	 */
	protected $log = array();

	/**
	 * Hooks the automatic runs.
	 */
	public static function register() {
		// After WordPress's own menu/sidebar mapping (priority 10).
		add_action( 'after_switch_theme', array( __CLASS__, 'run_on_switch' ), 20 );
		// After widgets_init (init priority 1), before check_theme_switched (99).
		add_action( 'init', array( __CLASS__, 'maybe_run' ), 20 );
	}

	/**
	 * Runs the migration if the stored data version is older than this code,
	 * or if the theme runs Slides now and did not before.
	 */
	public static function maybe_run() {
		$owner = buddy_classic_slides_owner();
		$owned = false !== get_option( self::SLIDES_OWNED_OPTION );

		if ( 'plugin' === $owner && $owned ) {
			self::hand_slides_back();
		}

		if ( (int) get_option( self::VERSION_OPTION, 0 ) >= self::DB_VERSION && ( 'theme' !== $owner || $owned ) ) {
			return;
		}

		// A theme switch is pending: after_switch_theme runs us once WordPress has mapped menus and widgets.
		if ( get_option( 'theme_switched' ) ) {
			return;
		}

		// A preview of this theme while another one is active: that one may
		// still use the old slides.
		if ( ! self::is_really_active() && (int) get_option( self::VERSION_OPTION, 0 ) >= self::DB_VERSION ) {
			return;
		}

		self::run_locked();
	}

	/**
	 * Buddy Extras has Slides again (it was only switched off for a while, or
	 * an older copy was put back): forgets that the theme took them over, and
	 * the copy of the plugin's switch if it is still as it was copied. So the
	 * next time the theme copies what the plugin says then.
	 *
	 * @since 1.4.0
	 */
	protected static function hand_slides_back() {
		$owned = get_option( self::SLIDES_OWNED_OPTION );

		if ( is_array( $owned ) && isset( $owned['switch'] ) && (bool) get_option( self::SLIDES_SWITCH_OPTION ) === $owned['switch'] ) {
			delete_option( self::SLIDES_SWITCH_OPTION );
		}

		delete_option( self::SLIDES_OWNED_OPTION );
	}

	/**
	 * Whether this theme (or this child theme of it) is the site's active
	 * theme, not one that is only previewed: a preview filters the options
	 * that name the active theme, so this reads them as stored.
	 *
	 * @since 1.4.0
	 *
	 * @return bool
	 */
	protected static function is_really_active() {
		$options = wp_load_alloptions();

		return isset( $options['template'], $options['stylesheet'] ) && get_template() === $options['template'] && get_stylesheet() === $options['stylesheet'];
	}

	/**
	 * Runs the migration after a theme switch. Idempotent, so it always runs.
	 */
	public static function run_on_switch() {
		self::run_locked();
	}

	/**
	 * Runs the migration unless another request is already running it.
	 */
	protected static function run_locked() {
		if ( get_transient( 'buddy_classic_migration_lock' ) ) {
			return;
		}
		set_transient( 'buddy_classic_migration_lock', 1, 5 * MINUTE_IN_SECONDS );

		$migration = new self();
		$migration->run();

		delete_transient( 'buddy_classic_migration_lock' );
	}

	/**
	 * Constructor.
	 *
	 * @param bool $dry_run Only report what would change.
	 */
	public function __construct( $dry_run = false ) {
		$this->dry_run = (bool) $dry_run;
	}

	/**
	 * Runs every step.
	 *
	 * @return array<int, array<string, string|int>> Report rows.
	 */
	public function run() {
		$this->log = array();

		$this->migrate_options();
		$this->migrate_theme_mods();
		$this->migrate_login_widget();
		$this->migrate_sidebars();
		$this->migrate_avatar_default();
		$this->migrate_slides();

		if ( ! $this->dry_run ) {
			update_option( self::VERSION_OPTION, self::DB_VERSION );
			update_option(
				self::LOG_OPTION,
				array(
					'time'       => time(),
					'db_version' => self::DB_VERSION,
					'changes'    => array_values( array_filter( $this->get_log(), array( $this, 'is_change' ) ) ),
				),
				false
			);
		}

		return $this->log;
	}

	/**
	 * Report rows from the last run().
	 *
	 * @return array<int, array<string, string|int>>
	 */
	public function get_log() {
		return $this->log;
	}

	/**
	 * Whether a report row describes a change (done, or would be done in a dry run).
	 *
	 * @param array<string, string|int> $row Report row.
	 * @return bool
	 */
	public function is_change( $row ) {
		return in_array( $row['result'], array( 'copied', 'would copy', 'renamed', 'would rename', 'placed', 'would place', 'replaced', 'would replace', 'appended', 'would append', 'reverted', 'would revert' ), true );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Key maps
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Options copied one to one.
	 *
	 * @return array<string, string> Old option => new option.
	 */
	public static function option_map() {
		$map = array();

		// Customizer colours, stored as options ('type' => 'option').
		foreach ( self::color_setting_suffixes() as $suffix ) {
			$map[ 'boss_' . $suffix ] = 'buddy_classic_' . $suffix;
		}

		return $map;
	}

	/**
	 * Whether an old option holds BuddyBoss 3.x's own default colour.
	 *
	 * BuddyBoss 3.1's Customizer defaulted the link, navigation and icon
	 * colours to the cyan #1db4da, and saved it as a value when "Default" was
	 * clicked. Buddy Classic's default is a darker shade of it that meets WCAG
	 * AA, so that value is left out: the site gets the theme's default, as a
	 * site that never touched the colour does. Other values are copied.
	 *
	 * @param string $old_option Old option name.
	 * @param mixed  $value      Its value.
	 * @return bool
	 */
	public static function is_legacy_default( $old_option, $value ) {
		$defaults = array(
			'boss_links_color'      => '#1db4da',
			'boss_navigation_color' => '#1db4da',
			'boss_icon_color'       => '#1db4da',
		);

		return isset( $defaults[ $old_option ] ) && is_string( $value ) && strtolower( trim( $value ) ) === $defaults[ $old_option ];
	}

	/**
	 * Customizer colour settings (stored as options), without prefix.
	 *
	 * @return string[]
	 */
	public static function color_setting_suffixes() {
		return array(
			'adminbar_bg_color',
			'header_bg_color',
			'navigation_color',
			'links_color',
			'icon_color',
			'body_bg_color',
			'footer_top_bg_color',
			'footer_bottom_bg_color',
			'site_title_color',
			'slideshow_font_color',
			'heading_font_color',
			'body_font_color',
		);
	}

	/**
	 * Theme mods that are renamed when copied.
	 *
	 * @return array<string, string> Old mod => new mod.
	 */
	public static function theme_mod_map() {
		$map = array(
			'buddyboss_logo'       => 'buddy_classic_logo',
			'boss_adminbar_layout' => 'buddy_classic_adminbar_layout',
		);

		foreach ( array( 'site_title', 'slideshow', 'heading', 'body' ) as $font ) {
			$map[ 'boss_' . $font . '_font_family' ] = 'buddy_classic_' . $font . '_font_family';
		}

		foreach ( array( 'facebook', 'twitter', 'linkedin', 'googleplus', 'youtube', 'instagram', 'pinterest', 'email' ) as $network ) {
			$map[ 'boss_link_' . $network ] = 'buddy_classic_link_' . $network;
		}

		return $map;
	}

	/**
	 * Theme mods only BuddyBoss 4.x has, and what the migration does with them.
	 *
	 * - buddyboss_custom_css (Customize > Custom CSS): appended to Additional CSS.
	 * - buddyboss_slider_shortcode (Customize > Slider): a shortcode the Front
	 *   Page template ran instead of the slideshow. Buddy Classic has no such
	 *   setting; the shortcode can go in the front page's content or a widget.
	 * - buddyboss_post_featured_image_size (Customize > Post): the size of the
	 *   featured image 4.x showed above single posts. Buddy Classic shows the
	 *   thumbnail in post lists only, as BuddyBoss 3.x did.
	 *
	 * The ones without an equivalent stay in the old theme's mods and are
	 * reported as "no equivalent".
	 *
	 * @return array<string, string> Mod => 'custom_css' or 'none'.
	 */
	public static function v4_theme_mods() {
		return array(
			'buddyboss_custom_css'               => 'custom_css',
			'buddyboss_slider_shortcode'         => 'none',
			'buddyboss_post_featured_image_size' => 'none',
		);
	}

	/**
	 * Options only BuddyBoss 4.x has. Buddy Classic has no equivalent: the
	 * activity stream loads more with its "Load More" button (no infinite
	 * scrolling), and the theme ships one copy of each stylesheet and script
	 * (no minify switches). They are reported as "no equivalent".
	 *
	 * @return string[]
	 */
	public static function v4_options() {
		return array( 'buddyboss_activity_infinite', 'buddyboss_optimization_minify_css', 'buddyboss_optimization_minify_js' );
	}

	/**
	 * Sidebar ids registered by the theme (unchanged from BuddyBoss 3.x).
	 *
	 * @return string[]
	 */
	public static function sidebar_ids() {
		return array( 'sidebar', 'sidebar-left', 'home-right', 'home-left', 'members', 'profile', 'groups', 'group', 'activity', 'forums', 'blogs', 'footer-1', 'footer-2', 'footer-3', 'footer-4', 'footer-5' );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Steps
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Copies plain options.
	 */
	protected function migrate_options() {
		foreach ( self::option_map() as $old => $new ) {
			$value = $this->get_existing_option( $old );

			if ( null === $value ) {
				$this->add_log( 'option', $old, $new, 'missing' );
				continue;
			}

			if ( null !== $this->get_existing_option( $new ) ) {
				$this->add_log( 'option', $old, $new, 'exists' );
				continue;
			}

			if ( self::is_legacy_default( $old, $value ) ) {
				$this->add_log( 'option', $old, $new, 'old default' );
				continue;
			}

			if ( ! $this->dry_run ) {
				add_option( $new, $value );
			}
			$this->add_log( 'option', $old, $new, $this->dry_run ? 'would copy' : 'copied' );
		}

		foreach ( self::v4_options() as $old ) {
			if ( null !== $this->get_existing_option( $old ) ) {
				$this->add_log( 'option', $old, '', 'no equivalent' );
			}
		}
	}

	/**
	 * Copies theme mods from legacy themes into the active Buddy Classic stylesheet.
	 *
	 * A BuddyBoss child theme whose `Template:` now says buddy-classic is itself
	 * the active stylesheet: its own mods still carry the old names, so they
	 * are renamed in place (the old keys stay).
	 */
	protected function migrate_theme_mods() {
		$target_slug = get_stylesheet();
		$target_key  = 'theme_mods_' . $target_slug;
		$target      = get_option( $target_key, array() );
		$target      = is_array( $target ) ? $target : array();
		$changed     = false;
		$map         = self::theme_mod_map();
		$v4          = self::v4_theme_mods();
		$css_source  = '';
		$v4_css      = null;

		$sources = $this->legacy_theme_slugs();
		if ( $this->is_legacy_child_of_buddy_classic( $target_slug, $target ) ) {
			array_unshift( $sources, $target_slug );
		}

		foreach ( $sources as $slug ) {
			$is_self = ( $slug === $target_slug );
			$mods    = $is_self ? $target : get_option( 'theme_mods_' . $slug );
			if ( ! is_array( $mods ) ) {
				continue;
			}

			foreach ( $mods as $key => $value ) {
				// Skip the stray numeric keys some old themes left, and WordPress's own per-theme state.
				if ( is_int( $key ) || 'sidebars_widgets' === $key ) {
					continue;
				}

				if ( isset( $v4[ $key ] ) ) {
					if ( 'custom_css' === $v4[ $key ] ) {
						if ( null === $v4_css && is_string( $value ) && '' !== trim( $value ) ) {
							$v4_css = array( $slug, $value );
						}
					} else {
						$this->add_log( 'theme_mod', $slug . ':' . $key, '', 'no equivalent' );
					}
					continue;
				}

				// The active child's own mods: only the renamed keys are new.
				if ( $is_self && ! isset( $map[ $key ] ) ) {
					continue;
				}

				if ( 'nav_menu_locations' === $key ) {
					$changed = $this->merge_menu_locations( $target, $value, $slug ) || $changed;
					continue;
				}

				if ( 'custom_css_post_id' === $key ) {
					if ( '' === $css_source && (int) $value > 0 ) {
						$css_source = $slug;
					}
					continue;
				}

				$new_key = isset( $map[ $key ] ) ? $map[ $key ] : $key;

				if ( array_key_exists( $new_key, $target ) ) {
					$this->add_log( 'theme_mod', $slug . ':' . $key, $new_key, 'exists' );
					continue;
				}

				if ( 'buddy_classic_logo' === $new_key ) {
					$value = self::absolute_url( $value );
				}

				$target[ $new_key ] = $value;
				$changed            = true;
				$this->add_log( 'theme_mod', $slug . ':' . $key, $new_key, $this->dry_run ? 'would copy' : 'copied' );
			}
		}

		// BuddyBoss 3.0.x kept the logo and the toolbar layout in plain options.
		$logo = $this->get_existing_option( 'buddyboss_custom_logo' );
		if ( null !== $logo && '' !== $logo ) {
			if ( empty( $target['buddy_classic_logo'] ) ) {
				$target['buddy_classic_logo'] = $logo;
				$changed                      = true;
				$this->add_log( 'theme_mod', 'option:buddyboss_custom_logo', 'buddy_classic_logo', $this->dry_run ? 'would copy' : 'copied' );
			} else {
				$this->add_log( 'theme_mod', 'option:buddyboss_custom_logo', 'buddy_classic_logo', 'exists' );
			}
		}

		$adminbar = $this->get_existing_option( 'buddyboss_adminbar' );
		if ( null !== $adminbar ) {
			if ( empty( $target['buddy_classic_adminbar_layout'] ) ) {
				$target['buddy_classic_adminbar_layout'] = ( 1 === (int) $adminbar ) ? 'fixed' : 'floating';
				$changed                                 = true;
				$this->add_log( 'theme_mod', 'option:buddyboss_adminbar', 'buddy_classic_adminbar_layout', $this->dry_run ? 'would copy' : 'copied' );
			} else {
				$this->add_log( 'theme_mod', 'option:buddyboss_adminbar', 'buddy_classic_adminbar_layout', 'exists' );
			}
		}

		if ( $changed && ! $this->dry_run ) {
			update_option( $target_key, $target );
		}

		if ( '' !== $css_source ) {
			$this->copy_custom_css( $css_source, $target_slug );
		}

		if ( null !== $v4_css ) {
			$this->append_custom_css( $v4_css[1], $v4_css[0], $target_slug );
		}
	}

	/**
	 * Whether the active stylesheet is a child theme of Buddy Classic that
	 * holds BuddyBoss theme mods: a BuddyBoss 3.x or 4.x child theme whose
	 * `Template:` was changed to buddy-classic.
	 *
	 * @param string $slug Active stylesheet.
	 * @param array  $mods Its theme mods.
	 * @return bool
	 */
	protected function is_legacy_child_of_buddy_classic( $slug, $mods ) {
		return get_template() !== $slug && self::has_legacy_mods( $mods );
	}

	/**
	 * Whether a set of theme mods was written by BuddyBoss 3.x or 4.x: it has
	 * at least one of their own keys.
	 *
	 * @param mixed $mods Theme mods.
	 * @return bool
	 */
	public static function has_legacy_mods( $mods ) {
		if ( ! is_array( $mods ) ) {
			return false;
		}

		$keys = array_merge( array_keys( self::theme_mod_map() ), array_keys( self::v4_theme_mods() ) );

		return array() !== array_intersect( $keys, array_keys( $mods ) );
	}

	/**
	 * Makes a root-relative URL absolute on this site's host.
	 *
	 * BuddyBoss 4.x stored its logo as a root-relative URL
	 * ("/wp-content/uploads/..."); Buddy Classic's logo, its login-page logo
	 * and the Customizer's image control expect a full URL.
	 *
	 * @param mixed $url URL.
	 * @return mixed The absolute URL, or the value unchanged.
	 */
	public static function absolute_url( $url ) {
		if ( ! is_string( $url ) || '' === $url || '/' !== $url[0] || 0 === strpos( $url, '//' ) ) {
			return $url;
		}

		$home = wp_parse_url( home_url() );
		if ( empty( $home['scheme'] ) || empty( $home['host'] ) ) {
			return $url;
		}

		return $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) . $url;
	}

	/**
	 * Fills unset menu locations from a legacy theme.
	 *
	 * @param array  $target    Target theme mods, by reference.
	 * @param mixed  $locations Legacy nav_menu_locations.
	 * @param string $slug      Legacy theme slug, for the report.
	 * @return bool Whether anything changed.
	 */
	protected function merge_menu_locations( &$target, $locations, $slug ) {
		if ( ! is_array( $locations ) ) {
			return false;
		}

		$changed = false;
		if ( ! isset( $target['nav_menu_locations'] ) || ! is_array( $target['nav_menu_locations'] ) ) {
			$target['nav_menu_locations'] = array();
		}

		foreach ( $locations as $location => $menu_id ) {
			if ( empty( $menu_id ) || ! is_nav_menu( $menu_id ) ) {
				continue;
			}

			if ( ! empty( $target['nav_menu_locations'][ $location ] ) ) {
				$this->add_log( 'menu_location', $slug . ':' . $location, $location, 'exists' );
				continue;
			}

			$target['nav_menu_locations'][ $location ] = (int) $menu_id;
			$changed                                   = true;
			$this->add_log( 'menu_location', $slug . ':' . $location, $location, $this->dry_run ? 'would copy' : 'copied' );
		}

		return $changed;
	}

	/**
	 * Copies a legacy theme's Additional CSS into a new custom_css post for Buddy Classic.
	 *
	 * @param string $source_slug Legacy theme slug.
	 * @param string $target_slug Buddy Classic stylesheet.
	 */
	protected function copy_custom_css( $source_slug, $target_slug ) {
		$source = wp_get_custom_css_post( $source_slug );
		if ( ! $source || '' === trim( $source->post_content ) ) {
			return;
		}

		$existing = wp_get_custom_css_post( $target_slug );
		if ( $existing && '' !== trim( $existing->post_content ) ) {
			$this->add_log( 'custom_css', $source_slug, $target_slug, 'exists' );
			return;
		}

		if ( ! $this->dry_run ) {
			wp_update_custom_css_post(
				$source->post_content,
				array(
					'stylesheet'   => $target_slug,
					'preprocessed' => $source->post_content_filtered,
				)
			);
		}
		$this->add_log( 'custom_css', $source_slug, $target_slug, $this->dry_run ? 'would copy' : 'copied' );
	}

	/**
	 * Appends BuddyBoss 4.x's Custom CSS to Buddy Classic's Additional CSS.
	 *
	 * BuddyBoss 4.x printed the theme mod buddyboss_custom_css on every page.
	 * It goes at the end of the Additional CSS of the active stylesheet, under
	 * a comment, unless that already contains it, so a rerun adds nothing.
	 *
	 * @param string $css         The Custom CSS.
	 * @param string $source_slug Theme slug it was read from, for the report.
	 * @param string $target_slug Buddy Classic stylesheet.
	 */
	protected function append_custom_css( $css, $source_slug, $target_slug ) {
		$css      = trim( $css );
		$existing = wp_get_custom_css_post( $target_slug );
		$current  = $existing ? (string) $existing->post_content : '';
		$from     = $source_slug . ':buddyboss_custom_css';

		if ( false !== strpos( $current, $css ) ) {
			$this->add_log( 'custom_css', $from, $target_slug, 'exists' );
			return;
		}

		if ( ! $this->dry_run ) {
			$block        = self::CUSTOM_CSS_HEADER . "\n" . $css . "\n";
			$preprocessed = $existing ? (string) $existing->post_content_filtered : '';

			wp_update_custom_css_post(
				'' === trim( $current ) ? $block : rtrim( $current ) . "\n\n" . $block,
				array(
					'stylesheet'   => $target_slug,
					// A preprocessor's source (where one is used) gets the plain CSS too.
					'preprocessed' => '' === trim( $preprocessed ) ? '' : rtrim( $preprocessed ) . "\n\n" . $block,
				)
			);
		}
		$this->add_log( 'custom_css', $from, $target_slug, $this->dry_run ? 'would append' : 'appended' );
	}

	/**
	 * Copies the login widget's instances to the new id_base and rewrites placed ids.
	 */
	protected function migrate_login_widget() {
		$old_option = 'widget_' . self::OLD_WIDGET_BASE;
		$new_option = 'widget_' . self::NEW_WIDGET_BASE;
		$old        = get_option( $old_option );

		if ( is_array( $old ) ) {
			$new    = get_option( $new_option );
			$new    = is_array( $new ) ? $new : array();
			$copied = 0;

			foreach ( $old as $number => $instance ) {
				if ( is_int( $number ) && ! isset( $new[ $number ] ) ) {
					$new[ $number ] = $instance;
					++$copied;
				}
			}
			$new['_multiwidget'] = 1;

			if ( $copied && ! $this->dry_run ) {
				update_option( $new_option, $new );
			}
			$this->add_log( 'widget', $old_option, $new_option, $copied ? ( $this->dry_run ? 'would copy' : 'copied' ) : 'exists', $copied );
		} else {
			$this->add_log( 'widget', $old_option, $new_option, 'missing' );
		}

		// Placed instances of the old widget in the active layout.
		$sidebars = get_option( 'sidebars_widgets' );
		if ( ! is_array( $sidebars ) ) {
			return;
		}

		$renamed = 0;
		foreach ( $sidebars as $sidebar_id => $widget_ids ) {
			if ( ! is_array( $widget_ids ) ) {
				continue;
			}
			foreach ( $widget_ids as $i => $widget_id ) {
				$new_id = $this->map_widget_id( $widget_id );
				if ( $new_id !== $widget_id ) {
					$sidebars[ $sidebar_id ][ $i ] = $new_id;
					++$renamed;
				}
			}
		}

		if ( $renamed ) {
			if ( ! $this->dry_run ) {
				update_option( 'sidebars_widgets', $sidebars );
			}
			$this->add_log( 'widget', 'sidebars_widgets:' . self::OLD_WIDGET_BASE . '-*', self::NEW_WIDGET_BASE . '-*', $this->dry_run ? 'would rename' : 'renamed', $renamed );
		}
	}

	/**
	 * Restores widget placements from a legacy theme's saved layout.
	 *
	 * WordPress maps sidebars itself on a direct theme switch, but drops widgets
	 * whose class no longer exists (the renamed login widget), and does nothing
	 * if Buddy Classic was active before. This fills sidebars that are empty in
	 * Buddy Classic, and puts back login widgets that were dropped, where they
	 * were (after the widget that preceded them), in the theme's sidebars and
	 * in sidebars registered by plugins.
	 */
	protected function migrate_sidebars() {
		$legacy = $this->legacy_sidebars();
		if ( empty( $legacy ) ) {
			return;
		}

		$current = get_option( 'sidebars_widgets' );
		$current = is_array( $current ) ? $current : array( 'array_version' => 3 );
		$changed = false;

		foreach ( $this->registered_sidebar_ids() as $sidebar_id ) {
			if ( empty( $legacy[ $sidebar_id ] ) || ! is_array( $legacy[ $sidebar_id ] ) ) {
				continue;
			}

			$placed = $this->placed_widget_ids( $current );
			$empty  = empty( $current[ $sidebar_id ] );
			$added  = 0;
			$old    = array_values( array_map( array( $this, 'map_widget_id' ), $legacy[ $sidebar_id ] ) );

			foreach ( $old as $index => $widget_id ) {
				// Into an empty sidebar every widget goes back; otherwise only dropped login widgets.
				if ( ! $empty && ( ! is_string( $widget_id ) || 0 !== strpos( $widget_id, self::NEW_WIDGET_BASE . '-' ) ) ) {
					continue;
				}
				if ( in_array( $widget_id, $placed, true ) || ! $this->widget_instance_exists( $widget_id ) ) {
					continue;
				}

				$list = isset( $current[ $sidebar_id ] ) && is_array( $current[ $sidebar_id ] ) ? array_values( $current[ $sidebar_id ] ) : array();

				// After the nearest widget that preceded it and is still there, or first.
				$at = 0;
				for ( $before = $index - 1; $before >= 0; $before-- ) {
					$found = array_search( $old[ $before ], $list, true );
					if ( false !== $found ) {
						$at = (int) $found + 1;
						break;
					}
				}
				array_splice( $list, $at, 0, array( $widget_id ) );

				$current[ $sidebar_id ] = $list;
				$placed[]               = $widget_id;
				++$added;

				// A widget WordPress parked as inactive is now placed again.
				if ( isset( $current['wp_inactive_widgets'] ) && is_array( $current['wp_inactive_widgets'] ) ) {
					$current['wp_inactive_widgets'] = array_values( array_diff( $current['wp_inactive_widgets'], array( $widget_id ) ) );
				}
			}

			if ( $added ) {
				$changed = true;
				$this->add_log( 'sidebar', 'legacy:' . $sidebar_id, $sidebar_id, $this->dry_run ? 'would place' : 'placed', $added );
			}
		}

		if ( $changed && ! $this->dry_run ) {
			update_option( 'sidebars_widgets', $current );
		}
	}

	/**
	 * Takes Slides over while the theme runs them: the switch, the slides of
	 * BuddyBoss 3.x and the size name of their pictures. Does nothing while
	 * Buddy Extras runs them, or may (it was not loaded in this request), or
	 * while this theme is only previewed.
	 *
	 * @since 1.4.0
	 */
	protected function migrate_slides() {
		$owner = buddy_classic_slides_owner();

		if ( 'theme' !== $owner ) {
			$this->add_log( 'slides', self::OLD_SLIDES_TYPE, self::NEW_SLIDES_TYPE, 'plugin' === $owner ? 'left to Buddy Extras' : 'skipped (Buddy Extras is active but was not loaded)', 0 );
			return;
		}
		if ( ! self::is_really_active() ) {
			$this->add_log( 'slides', self::OLD_SLIDES_TYPE, self::NEW_SLIDES_TYPE, 'skipped (this theme is not the active theme)', 0 );
			return;
		}

		$switch = $this->migrate_slides_switch();
		$this->migrate_slides_post_type();
		$this->migrate_slides_image_size();

		if ( ! $this->dry_run ) {
			add_option( self::SLIDES_OWNED_OPTION, array( 'switch' => $switch ) );
		}
	}

	/**
	 * Copies Buddy Extras' Slides switch to the theme's setting, unless that
	 * was set. The plugin's option is only read.
	 *
	 * @return bool|null The copied value, null when nothing was copied.
	 */
	protected function migrate_slides_switch() {
		$from   = 'bc_extras_settings[slides]';
		$plugin = get_option( 'bc_extras_settings' );

		if ( ! is_array( $plugin ) || ! isset( $plugin['slides'] ) ) {
			$this->add_log( 'option', $from, self::SLIDES_SWITCH_OPTION, 'missing' );
			return null;
		}
		if ( null !== $this->get_existing_option( self::SLIDES_SWITCH_OPTION ) ) {
			$this->add_log( 'option', $from, self::SLIDES_SWITCH_OPTION, 'exists' );
			return null;
		}

		$value = (bool) $plugin['slides'];
		if ( ! $this->dry_run ) {
			update_option( self::SLIDES_SWITCH_OPTION, buddy_classic_slides_sanitize_switch( $value ) );
		}
		$this->add_log( 'option', $from, self::SLIDES_SWITCH_OPTION, $this->dry_run ? 'would copy' : 'copied' );

		return $value;
	}

	/**
	 * Renames the slides post type of BuddyBoss 3.x, in place. The ids are
	 * recorded first, for revert_slides().
	 */
	protected function migrate_slides_post_type() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off migration; the old post type is not registered, so WP_Query cannot find these posts.
		$ids = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", self::OLD_SLIDES_TYPE ) ) );

		if ( empty( $ids ) ) {
			$this->add_log( 'post_type', self::OLD_SLIDES_TYPE, self::NEW_SLIDES_TYPE, 'nothing to rename', 0 );
			return;
		}

		if ( ! $this->dry_run ) {
			update_option( self::SLIDES_OPTION, array_values( array_unique( array_merge( $this->recorded_slide_ids( array( self::SLIDES_OPTION ) ), $ids ) ) ), false );

			foreach ( $ids as $id ) {
				// @phpstan-ignore argument.type (the WordPress stubs narrow $post_type to 'page'|'post'; any post type is valid.)
				set_post_type( $id, self::NEW_SLIDES_TYPE );
			}
		}
		$this->add_log( 'post_type', self::OLD_SLIDES_TYPE, self::NEW_SLIDES_TYPE, $this->dry_run ? 'would rename' : 'renamed', count( $ids ) );
	}

	/**
	 * Adds the current name of the slide size to the pictures that have the
	 * old one, pointing at the same file.
	 */
	protected function migrate_slides_image_size() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off migration; no API finds attachments by the name of a size.
		$ids     = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attachment_metadata' AND meta_value LIKE %s", '%' . $wpdb->esc_like( '"' . self::OLD_SLIDES_TYPE . '"' ) . '%' ) );
		$updated = 0;

		foreach ( $ids as $id ) {
			$meta = get_post_meta( (int) $id, '_wp_attachment_metadata', true );
			if ( ! is_array( $meta ) || ! isset( $meta['sizes'][ self::OLD_SLIDES_TYPE ] ) || isset( $meta['sizes'][ self::NEW_SLIDES_TYPE ] ) ) {
				continue;
			}

			$meta['sizes'][ self::NEW_SLIDES_TYPE ] = $meta['sizes'][ self::OLD_SLIDES_TYPE ];
			if ( ! $this->dry_run ) {
				// Slashed: update_post_meta() takes a level of slashes off.
				update_post_meta( (int) $id, '_wp_attachment_metadata', wp_slash( $meta ) );
			}
			++$updated;
		}

		$this->add_log( 'image_sizes', self::OLD_SLIDES_TYPE, self::NEW_SLIDES_TYPE, $updated ? ( $this->dry_run ? 'would copy' : 'copied' ) : 'nothing to copy', $updated );
	}

	/**
	 * Gives the slides that were renamed their old post type back, for a site
	 * that switches back to BuddyBoss 3.x. Only slides recorded when they were
	 * renamed, by this theme or by Buddy Extras: slides made later stay. The
	 * plugin's record is read and left as it is.
	 *
	 * @since 1.4.0
	 *
	 * @return array<int, array<string, string|int>> Report rows.
	 */
	public function revert_slides() {
		$this->log = array();
		$reverted  = 0;

		foreach ( $this->recorded_slide_ids( array( self::SLIDES_OPTION, self::PLUGIN_SLIDES_OPTION ) ) as $id ) {
			if ( self::NEW_SLIDES_TYPE !== get_post_type( $id ) ) {
				continue;
			}
			if ( ! $this->dry_run ) {
				// @phpstan-ignore argument.type (the WordPress stubs narrow $post_type to 'page'|'post'; any post type is valid.)
				set_post_type( $id, self::OLD_SLIDES_TYPE );
			}
			++$reverted;
		}

		if ( ! $this->dry_run ) {
			delete_option( self::SLIDES_OPTION );
		}
		$this->add_log( 'post_type', self::NEW_SLIDES_TYPE, self::OLD_SLIDES_TYPE, $reverted ? ( $this->dry_run ? 'would revert' : 'reverted' ) : 'nothing to revert', $reverted );

		return $this->log;
	}

	/*
	 * ---------------------------------------------------------------------
	 * Helpers
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Ids of renamed slides recorded in these options.
	 *
	 * @param string[] $options Option names.
	 * @return int[]
	 */
	protected function recorded_slide_ids( $options ) {
		$ids = array();

		foreach ( $options as $option ) {
			$recorded = get_option( $option, array() );
			if ( is_array( $recorded ) ) {
				$ids = array_merge( $ids, array_map( 'intval', $recorded ) );
			}
		}

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Settings > Discussion > Default Avatar: replaces BuddyBoss 3.x's picture
	 * with the one Buddy Classic offers there.
	 *
	 * BuddyBoss 3.x added "BuddyBoss Man", <its theme folder>/images/avatar-member.jpg,
	 * to that setting (development copies of Buddy Classic offered the same file
	 * in their own folder). Buddy Classic has no such file, so a site that chose
	 * it would show a missing picture, or one from a theme it no longer uses,
	 * and no choice would be ticked on the settings screen. The URL becomes
	 * Buddy Classic's images/avatar-member.png, its "Buddy Classic silhouette".
	 *
	 * Core keeps this setting in a single option, so this is the theme
	 * migration's one in-place change. The replaced value is kept in
	 * AVATAR_BACKUP_OPTION (the first one only), so it can be put back.
	 */
	protected function migrate_avatar_default() {
		$old = $this->get_existing_option( 'avatar_default' );
		$new = get_template_directory_uri() . '/images/avatar-member.png';

		$path = is_string( $old ) ? (string) wp_parse_url( $old, PHP_URL_PATH ) : '';
		if ( ! preg_match( '#/themes/([^/]+)/images/avatar-member\.jpg$#i', $path, $m ) || ! ( $this->is_legacy_theme( $m[1] ) || get_template() === $m[1] ) ) {
			$this->add_log( 'avatar_default', 'avatar_default', 'avatar_default', 'not a BuddyBoss picture' );
			return;
		}

		if ( ! $this->dry_run ) {
			add_option( self::AVATAR_BACKUP_OPTION, $old, '', false );
			update_option( 'avatar_default', $new );
		}
		$this->add_log( 'avatar_default', (string) $old, $new, $this->dry_run ? 'would replace' : 'replaced' );
	}

	/**
	 * Legacy theme slugs whose theme mods are copied, most relevant first.
	 *
	 * Order: the theme that was active before Buddy Classic, installed child
	 * themes of a legacy parent, the theme mods of child themes that are no
	 * longer installed (one with its own folder name that holds BuddyBoss
	 * settings, or one named as a child of BuddyBoss, such as BuddyBoss's own
	 * "buddyboss-child"), the known BuddyBoss folder names, then any other
	 * theme_mods_buddyboss* option. Only slugs that have theme mods are
	 * returned; never Buddy Classic's own.
	 *
	 * BuddyBoss 4.x is installed in the folder "buddyboss" (its child themes
	 * say `Template: buddyboss`), so its mods are in theme_mods_buddyboss, or
	 * in the child theme's.
	 *
	 * @return string[]
	 */
	public function legacy_theme_slugs() {
		global $wpdb;

		$slugs    = array();
		$children = array();
		$parents  = array();

		$previous = get_option( 'theme_switched' );
		if ( is_string( $previous ) && '' !== $previous && ( $this->is_legacy_theme( $previous ) || self::has_legacy_mods( get_option( 'theme_mods_' . $previous ) ) ) ) {
			$slugs[] = $previous;
		}

		$installed = wp_get_themes( array( 'errors' => null ) );
		foreach ( $installed as $slug => $theme ) {
			$slug = (string) $slug;
			if ( ! $this->is_legacy_theme( $slug ) ) {
				continue;
			}
			if ( $theme->get_stylesheet() !== $theme->get_template() ) {
				$children[] = $slug;
			} else {
				$parents[] = $slug;
			}
		}

		$known = array( 'buddyboss', 'buddyboss-4.3.4', 'buddyboss-3.1.3', 'buddyboss-3.0.6' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Finds theme mods of BuddyBoss copies that are no longer installed.
		$options = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'theme_mods_' ) . '%' ) );
		$others  = array();
		$orphans = array();
		foreach ( $options as $option ) {
			$slug = substr( $option, strlen( 'theme_mods_' ) );
			if ( 0 === strpos( $slug, 'buddyboss' ) ) {
				// A deleted child theme is as relevant as an installed one:
				// its settings were the ones the site showed.
				if ( ! isset( $installed[ $slug ] ) && self::is_child_slug( $slug ) ) {
					$orphans[] = $slug;
				} else {
					$others[] = $slug;
				}
			} elseif ( ! isset( $installed[ $slug ] ) && get_template() !== $slug && self::has_legacy_mods( get_option( $option ) ) ) {
				$orphans[] = $slug;
			}
		}

		sort( $children );
		sort( $parents );
		sort( $orphans );
		$slugs = array_merge( $slugs, $children, $orphans, array_intersect( $known, array_merge( $parents, $others ) ), $parents, $others );

		$result = array();
		foreach ( array_unique( $slugs ) as $slug ) {
			if ( get_stylesheet() !== $slug && get_template() !== $slug && is_array( get_option( 'theme_mods_' . $slug ) ) ) {
				$result[] = $slug;
			}
		}

		return $result;
	}

	/**
	 * Whether a theme's folder name says it is a child theme: "child" as a
	 * word of its own, as in "buddyboss-child" or "buddyboss-3.1.3-child".
	 * For themes that are no longer installed, whose `Template:` cannot be read.
	 *
	 * @since 1.3.1
	 *
	 * @param string $slug Theme folder name.
	 * @return bool
	 */
	public static function is_child_slug( $slug ) {
		return 1 === preg_match( '/(^|[-_. ])child([-_. ]|$)/i', (string) $slug );
	}

	/**
	 * Whether a theme slug is BuddyBoss 3.x or 4.x, or a child theme of it.
	 *
	 * @param string $slug Theme folder name.
	 * @return bool
	 */
	protected function is_legacy_theme( $slug ) {
		if ( 0 === strpos( $slug, 'buddyboss' ) ) {
			return true;
		}

		$theme = wp_get_theme( $slug );
		if ( $theme->exists() ) {
			return 0 === strpos( $theme->get_template(), 'buddyboss' );
		}

		return false;
	}

	/**
	 * The sidebar layout saved by the most relevant legacy theme.
	 *
	 * @return array<string, mixed> Stored data, not validated: callers check each value.
	 */
	protected function legacy_sidebars() {
		foreach ( $this->legacy_theme_slugs() as $slug ) {
			$mods = get_option( 'theme_mods_' . $slug );
			if ( isset( $mods['sidebars_widgets']['data'] ) && is_array( $mods['sidebars_widgets']['data'] ) ) {
				return $mods['sidebars_widgets']['data'];
			}
		}

		return array();
	}

	/**
	 * Maps an old login widget id to the new one; other ids are returned unchanged.
	 *
	 * @param mixed $widget_id Widget id, e.g. buddybossloginwidget-2.
	 * @return mixed
	 */
	protected function map_widget_id( $widget_id ) {
		if ( is_string( $widget_id ) && preg_match( '/^' . self::OLD_WIDGET_BASE . '-(\d+)$/', $widget_id, $m ) ) {
			return self::NEW_WIDGET_BASE . '-' . $m[1];
		}

		return $widget_id;
	}

	/**
	 * The theme's sidebar ids and those plugins registered (a site plugin's
	 * widget area keeps its widgets across the switch too).
	 *
	 * @return string[]
	 */
	protected function registered_sidebar_ids() {
		global $wp_registered_sidebars;

		$ids = self::sidebar_ids();
		if ( is_array( $wp_registered_sidebars ) ) {
			$ids = array_merge( $ids, array_map( 'strval', array_keys( $wp_registered_sidebars ) ) );
		}

		return array_values( array_diff( array_unique( $ids ), array( 'wp_inactive_widgets' ) ) );
	}

	/**
	 * All widget ids placed in any sidebar, including inactive ones except wp_inactive_widgets.
	 *
	 * @param array $sidebars sidebars_widgets option.
	 * @return string[]
	 */
	protected function placed_widget_ids( $sidebars ) {
		$ids = array();
		foreach ( $sidebars as $sidebar_id => $widget_ids ) {
			if ( 'wp_inactive_widgets' === $sidebar_id || ! is_array( $widget_ids ) ) {
				continue;
			}
			$ids = array_merge( $ids, $widget_ids );
		}

		return $ids;
	}

	/**
	 * Whether the settings of a multi-widget instance exist.
	 *
	 * @param string $widget_id Widget id, e.g. block-3.
	 * @return bool
	 */
	protected function widget_instance_exists( $widget_id ) {
		if ( ! preg_match( '/^(.+)-(\d+)$/', (string) $widget_id, $m ) ) {
			return false;
		}

		$instances = get_option( 'widget_' . $m[1] );

		// In a dry run the login widget instances have not been copied yet.
		if ( $this->dry_run && self::NEW_WIDGET_BASE === $m[1] ) {
			$instances = get_option( 'widget_' . self::OLD_WIDGET_BASE );
		}

		return is_array( $instances ) && isset( $instances[ (int) $m[2] ] );
	}

	/**
	 * Returns an option's value, or null if the option does not exist.
	 *
	 * @param string $name Option name.
	 * @return mixed|null
	 */
	protected function get_existing_option( $name ) {
		$missing = new stdClass();
		$value   = get_option( $name, $missing );

		return $missing === $value ? null : $value;
	}

	/**
	 * Adds a report row.
	 *
	 * @param string $step   Step name.
	 * @param string $from   Source key.
	 * @param string $to     Target key.
	 * @param string $result What happened.
	 * @param int    $count  Number of items, where it applies.
	 */
	protected function add_log( $step, $from, $to, $result, $count = 1 ) {
		$this->log[] = array(
			'step'   => $step,
			'from'   => $from,
			'to'     => $to,
			'result' => $result,
			'count'  => (int) $count,
		);
	}
}
