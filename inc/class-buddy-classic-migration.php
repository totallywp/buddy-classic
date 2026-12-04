<?php
/**
 * Migration from BuddyBoss 3.x (and older Buddy Classic data) to Buddy Classic.
 *
 * Buddy Classic 0.9.0 renamed every stored key (options, theme mods, activity
 * meta, the slides post type, image sizes, the login widget). This class copies
 * the old values to the new keys so a site that switches from BuddyBoss 3.x keeps
 * its settings and content.
 *
 * Rules:
 * - Copy, never delete. Old keys stay, so switching back to BuddyBoss still works.
 * - Never overwrite a value that already exists under the new key, i.e. one the
 *   user set in Buddy Classic.
 * - Idempotent: running it again only copies what is still missing.
 * - The one in-place change is the slides post type (copying posts would
 *   duplicate them). Migrated slide ids are recorded and revert_slides() undoes it.
 *
 * Runs on `after_switch_theme` and, via a stored version number, once after an
 * update. `wp buddy-classic migrate [--dry-run]` runs it by hand and reports.
 * The full list of keys is in the phase 02 inventory; Wall/Photos/Slides keys
 * move to the companion plugin later.
 *
 * @package Buddy_Classic
 * @since 0.9.0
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
	const DB_VERSION = 1;

	/**
	 * Option that stores the migrated data version (the done-flag).
	 */
	const VERSION_OPTION = 'buddy_classic_db_version';

	/**
	 * Option that stores the summary of the last run.
	 */
	const LOG_OPTION = 'buddy_classic_migration_log';

	/**
	 * Option that stores the ids of slides whose post type was renamed.
	 */
	const SLIDES_OPTION = 'buddy_classic_migrated_slide_ids';

	/**
	 * Old and new slides post type.
	 */
	const OLD_SLIDES_TYPE = 'buddyboss_slides';
	const NEW_SLIDES_TYPE = 'buddy_classic_slides';

	/**
	 * Old and new login widget id_base.
	 */
	const OLD_WIDGET_BASE = 'buddybossloginwidget';
	const NEW_WIDGET_BASE = 'buddy_classic_login_widget';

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
	 * Runs the migration if the stored data version is older than this code.
	 */
	public static function maybe_run() {
		if ( (int) get_option( self::VERSION_OPTION, 0 ) >= self::DB_VERSION ) {
			return;
		}

		// A theme switch is pending: after_switch_theme runs us once WordPress has mapped menus and widgets.
		if ( get_option( 'theme_switched' ) ) {
			return;
		}

		self::run_locked();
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
		$this->migrate_activity_meta();
		$this->migrate_slides();
		$this->migrate_image_sizes();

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
		return in_array( $row['result'], array( 'copied', 'would copy', 'renamed', 'would rename', 'placed', 'would place', 'reverted', 'would revert' ), true );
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
		$map = array(
			'buddyboss_wall_on'       => 'buddy_classic_wall_on',
			'buddyboss_pics_on'       => 'buddy_classic_pics_on',
			'buddyboss_theme_options' => 'buddy_classic_theme_options',
		);

		// Customizer colours, stored as options ('type' => 'option').
		foreach ( self::color_setting_suffixes() as $suffix ) {
			$map[ 'boss_' . $suffix ] = 'buddy_classic_' . $suffix;
		}

		return $map;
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
	 * Activity meta keys, copied per activity. Earlier entries win.
	 *
	 * @return array<int, array{0: string, 1: string}> List of array( old key, new key ).
	 */
	public static function activity_meta_map() {
		return array(
			array( 'buddyboss_wall_action', 'buddy_classic_wall_action' ),
			array( 'buddyboss_pics_action', 'buddy_classic_pics_action' ),
			array( 'buddyboss_pics_aid', 'buddy_classic_pics_aid' ),
			// Pre-3.0 keys, which BuddyBoss 3.x still read as a fallback.
			array( 'bboss_pics_action', 'buddy_classic_pics_action' ),
			array( 'bboss_pics_aid', 'buddy_classic_pics_aid' ),
		);
	}

	/**
	 * Image sizes, stored by name in attachment metadata.
	 *
	 * @return array<string, string> Old size => new size.
	 */
	public static function image_size_map() {
		return array(
			'buddyboss_pic_tn'    => 'buddy_classic_pic_tn',
			'buddyboss_pic_med'   => 'buddy_classic_pic_med',
			'buddyboss_pic_wide'  => 'buddy_classic_pic_wide',
			'buddyboss_pic_large' => 'buddy_classic_pic_large',
			'buddyboss_slides'    => 'buddy_classic_slides',
		);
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

			if ( ! $this->dry_run ) {
				add_option( $new, $value );
			}
			$this->add_log( 'option', $old, $new, $this->dry_run ? 'would copy' : 'copied' );
		}
	}

	/**
	 * Copies theme mods from legacy themes into the active Buddy Classic stylesheet.
	 */
	protected function migrate_theme_mods() {
		$target_slug = get_stylesheet();
		$target_key  = 'theme_mods_' . $target_slug;
		$target      = get_option( $target_key, array() );
		$target      = is_array( $target ) ? $target : array();
		$changed     = false;
		$map         = self::theme_mod_map();
		$css_source  = '';

		foreach ( $this->legacy_theme_slugs() as $slug ) {
			$mods = get_option( 'theme_mods_' . $slug );
			if ( ! is_array( $mods ) ) {
				continue;
			}

			foreach ( $mods as $key => $value ) {
				// Skip the stray numeric keys some old themes left, and WordPress's own per-theme state.
				if ( is_int( $key ) || 'sidebars_widgets' === $key ) {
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
	 * Buddy Classic, and puts back login widgets that were dropped.
	 */
	protected function migrate_sidebars() {
		$legacy = $this->legacy_sidebars();
		if ( empty( $legacy ) ) {
			return;
		}

		$current = get_option( 'sidebars_widgets' );
		$current = is_array( $current ) ? $current : array( 'array_version' => 3 );
		$changed = false;

		foreach ( self::sidebar_ids() as $sidebar_id ) {
			if ( empty( $legacy[ $sidebar_id ] ) || ! is_array( $legacy[ $sidebar_id ] ) ) {
				continue;
			}

			$placed = $this->placed_widget_ids( $current );
			$empty  = empty( $current[ $sidebar_id ] );
			$added  = 0;

			foreach ( $legacy[ $sidebar_id ] as $widget_id ) {
				$widget_id = $this->map_widget_id( $widget_id );

				// Into an empty sidebar every widget goes back; otherwise only dropped login widgets.
				if ( ! $empty && 0 !== strpos( $widget_id, self::NEW_WIDGET_BASE . '-' ) ) {
					continue;
				}
				if ( in_array( $widget_id, $placed, true ) || ! $this->widget_instance_exists( $widget_id ) ) {
					continue;
				}

				$current[ $sidebar_id ]   = isset( $current[ $sidebar_id ] ) && is_array( $current[ $sidebar_id ] ) ? $current[ $sidebar_id ] : array();
				$current[ $sidebar_id ][] = $widget_id;
				$placed[]                 = $widget_id;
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
	 * Copies Wall/Photos activity meta to the new keys.
	 */
	protected function migrate_activity_meta() {
		global $wpdb;

		$table = $this->activity_meta_table();
		if ( '' === $table ) {
			$this->add_log( 'activity_meta', '*', '*', 'skipped (no BuddyPress activity table)' );
			return;
		}

		$copied_any = false;
		foreach ( self::activity_meta_map() as $keys ) {
			list( $old, $new ) = $keys;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off migration over all activities; no API copies meta in bulk.
			$count = (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(*) FROM %i o WHERE o.meta_key = %s AND NOT EXISTS ( SELECT 1 FROM %i n WHERE n.activity_id = o.activity_id AND n.meta_key = %s )',
					$table,
					$old,
					$table,
					$new
				)
			);

			if ( 0 === $count ) {
				$this->add_log( 'activity_meta', $old, $new, 'nothing to copy' );
				continue;
			}

			if ( ! $this->dry_run ) {
				$copied_any = true;

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bulk copy, see above; the cache is flushed below.
				$count = (int) $wpdb->query(
					$wpdb->prepare(
						'INSERT INTO %i ( activity_id, meta_key, meta_value ) SELECT o.activity_id, %s, o.meta_value FROM %i o WHERE o.meta_key = %s AND NOT EXISTS ( SELECT 1 FROM %i n WHERE n.activity_id = o.activity_id AND n.meta_key = %s )',
						$table,
						$new,
						$table,
						$old,
						$table,
						$new
					)
				);
			}
			$this->add_log( 'activity_meta', $old, $new, $this->dry_run ? 'would copy' : 'copied', $count );
		}

		if ( $copied_any ) {
			$this->flush_cache_group( 'activity_meta' );
		}
	}

	/**
	 * Renames the slides post type (in place, recorded for revert_slides()).
	 */
	protected function migrate_slides() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off migration; the post type may not be registered, so WP_Query cannot find these posts.
		$ids = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", self::OLD_SLIDES_TYPE ) ) );

		if ( empty( $ids ) ) {
			$this->add_log( 'post_type', self::OLD_SLIDES_TYPE, self::NEW_SLIDES_TYPE, 'nothing to rename' );
			return;
		}

		if ( ! $this->dry_run ) {
			$recorded = get_option( self::SLIDES_OPTION, array() );
			$recorded = is_array( $recorded ) ? array_map( 'intval', $recorded ) : array();
			update_option( self::SLIDES_OPTION, array_values( array_unique( array_merge( $recorded, $ids ) ) ), false );

			foreach ( $ids as $id ) {
				// @phpstan-ignore argument.type (the WordPress stubs narrow $post_type to 'page'|'post'; any post type is valid.)
				set_post_type( $id, self::NEW_SLIDES_TYPE );
			}
		}
		$this->add_log( 'post_type', self::OLD_SLIDES_TYPE, self::NEW_SLIDES_TYPE, $this->dry_run ? 'would rename' : 'renamed', count( $ids ) );
	}

	/**
	 * Puts the migrated slides back to the old post type.
	 *
	 * Only slides recorded by migrate_slides() are changed, so slides created
	 * in Buddy Classic stay. Run it before switching back to BuddyBoss 3.x.
	 *
	 * @return array<int, array<string, string|int>> Report rows.
	 */
	public function revert_slides() {
		$this->log = array();
		$recorded  = get_option( self::SLIDES_OPTION, array() );
		$recorded  = is_array( $recorded ) ? array_map( 'intval', $recorded ) : array();
		$reverted  = 0;

		foreach ( $recorded as $id ) {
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

	/**
	 * Adds the new image size names to attachment metadata, pointing at the same files.
	 */
	protected function migrate_image_sizes() {
		global $wpdb;

		$likes = array();
		foreach ( array_keys( self::image_size_map() ) as $old ) {
			$likes[] = $wpdb->prepare( 'meta_value LIKE %s', '%' . $wpdb->esc_like( '"' . $old . '"' ) . '%' );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- One-off migration; each LIKE clause is prepared above.
		$ids = $wpdb->get_col( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attachment_metadata' AND ( " . implode( ' OR ', $likes ) . ' )' );

		$updated = 0;
		foreach ( $ids as $id ) {
			$meta = get_post_meta( (int) $id, '_wp_attachment_metadata', true );
			if ( ! is_array( $meta ) || empty( $meta['sizes'] ) || ! is_array( $meta['sizes'] ) ) {
				continue;
			}

			$changed = false;
			foreach ( self::image_size_map() as $old => $new ) {
				if ( isset( $meta['sizes'][ $old ] ) && ! isset( $meta['sizes'][ $new ] ) ) {
					$meta['sizes'][ $new ] = $meta['sizes'][ $old ];
					$changed               = true;
				}
			}

			if ( $changed ) {
				if ( ! $this->dry_run ) {
					update_post_meta( (int) $id, '_wp_attachment_metadata', $meta );
				}
				++$updated;
			}
		}

		$this->add_log( 'image_sizes', 'buddyboss_pic_*, buddyboss_slides', 'buddy_classic_*', $updated ? ( $this->dry_run ? 'would copy' : 'copied' ) : 'nothing to copy', $updated );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Helpers
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Legacy theme slugs whose theme mods are copied, most relevant first.
	 *
	 * Order: the theme that was active before Buddy Classic, installed child
	 * themes of a legacy parent, the known BuddyBoss folder names, then any other
	 * theme_mods_buddyboss* option. Only slugs that have theme mods are returned.
	 *
	 * @return string[]
	 */
	public function legacy_theme_slugs() {
		global $wpdb;

		$slugs    = array();
		$children = array();
		$parents  = array();

		$previous = get_option( 'theme_switched' );
		if ( is_string( $previous ) && '' !== $previous && $this->is_legacy_theme( $previous ) ) {
			$slugs[] = $previous;
		}

		foreach ( wp_get_themes( array( 'errors' => null ) ) as $slug => $theme ) {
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

		$known = array( 'buddyboss', 'buddyboss-3.1.3', 'buddyboss-3.0.6' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Finds theme mods of BuddyBoss copies that are no longer installed.
		$options = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'theme_mods_buddyboss' ) . '%' ) );
		$others  = array();
		foreach ( $options as $option ) {
			$others[] = substr( $option, strlen( 'theme_mods_' ) );
		}

		sort( $children );
		sort( $parents );
		$slugs = array_merge( $slugs, $children, array_intersect( $known, array_merge( $parents, $others ) ), $parents, $others );

		$result = array();
		foreach ( array_unique( $slugs ) as $slug ) {
			if ( get_stylesheet() !== $slug && is_array( get_option( 'theme_mods_' . $slug ) ) ) {
				$result[] = $slug;
			}
		}

		return $result;
	}

	/**
	 * Whether a theme slug is BuddyBoss 3.x or a child theme of it.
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
	 * The BuddyPress activity meta table, or '' if it does not exist.
	 *
	 * @return string
	 */
	protected function activity_meta_table() {
		global $wpdb;

		$prefix = function_exists( 'bp_core_get_table_prefix' ) ? bp_core_get_table_prefix() : $wpdb->base_prefix;
		$table  = $prefix . 'bp_activity_meta';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Checks whether BuddyPress created its table.
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );

		return $found === $table ? $table : '';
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
	 * Flushes one object cache group, or the whole cache if groups are not supported.
	 *
	 * @param string $group Cache group.
	 */
	protected function flush_cache_group( $group ) {
		if ( function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_group' ) ) {
			wp_cache_flush_group( $group );
		} else {
			wp_cache_flush();
		}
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
