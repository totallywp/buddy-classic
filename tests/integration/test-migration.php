<?php
/**
 * Integration test for Buddy_Classic_Migration.
 *
 * Run through tests/integration/run.sh (wp eval-file) on a site where Buddy
 * Classic is the active theme and BuddyPress (with the activity component) is
 * active. It seeds the database the way BuddyBoss 3.1.3 (plus a 3.1.3 child
 * theme and 3.0.x leftovers) would have left it, runs the migration, and checks
 * the result, idempotency and that values set in Buddy Classic are never
 * overwritten. Everything it seeds or changes is restored afterwards.
 *
 * Seeded value shapes follow wp-content/themes/buddyboss-3.1.3: colours are
 * Customizer options holding hex strings, fonts/links/logo/toolbar layout are
 * theme mods, wall/pics switches are '1' options, Wall/Photos data is activity
 * meta, slides are buddyboss_slides posts with _subtitle/_text/_url meta.
 *
 * @package Buddy_Classic
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Test script run by wp eval-file, not theme code.

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( 1 );
}

// wp eval-file runs this file inside a function: make the shared state real globals.
global $t_failures, $t_passes, $t_backup, $t_created, $t_restored, $wpdb;

$t_failures = array();
$t_passes   = 0;

/**
 * Records an assertion.
 *
 * @param bool   $condition Assertion.
 * @param string $message   What is being checked.
 */
function t_assert( $condition, $message ) {
	global $t_failures, $t_passes;
	if ( $condition ) {
		++$t_passes;
	} else {
		$t_failures[] = $message;
		WP_CLI::warning( 'FAIL: ' . $message );
	}
}

/**
 * Asserts equality.
 *
 * @param mixed  $expected Expected value.
 * @param mixed  $actual   Actual value.
 * @param string $message  What is being checked.
 */
function t_equals( $expected, $actual, $message ) {
	t_assert( $expected === $actual, $message . ' (expected ' . wp_json_encode( $expected ) . ', got ' . wp_json_encode( $actual ) . ')' );
}

/**
 * Reads an option bypassing the cache.
 *
 * @param string $name Option name.
 * @return mixed|null Null if the option does not exist.
 */
function t_option( $name ) {
	wp_cache_delete( $name, 'options' );
	wp_cache_delete( 'notoptions', 'options' );
	wp_cache_delete( 'alloptions', 'options' );
	$missing = new stdClass();
	$value   = get_option( $name, $missing );
	return $value === $missing ? null : $value;
}

if ( 'buddy-classic' !== get_template() ) {
	WP_CLI::error( 'Buddy Classic must be the active theme.' );
}
if ( ! function_exists( 'bp_activity_add' ) ) {
	WP_CLI::error( 'BuddyPress with the activity component must be active.' );
}

$stylesheet = get_stylesheet();
$legacy     = array( 'buddyboss-3.1.3-child', 'buddyboss-3.1.3', 'buddyboss-3.0.6' );

/*
 * ---------------------------------------------------------------------------
 * Back up every option the test touches, and restore it at the end (even on a
 * fatal error, through a shutdown function).
 * ---------------------------------------------------------------------------
 */
$touched = array_merge(
	array_keys( Buddy_Classic_Migration::option_map() ),
	array_values( Buddy_Classic_Migration::option_map() ),
	array(
		'theme_mods_' . $stylesheet,
		'sidebars_widgets',
		'widget_buddybossloginwidget',
		'widget_buddy_classic_login_widget',
		'buddyboss_custom_logo',
		'buddyboss_adminbar',
		'theme_switched',
		Buddy_Classic_Migration::VERSION_OPTION,
		Buddy_Classic_Migration::LOG_OPTION,
		Buddy_Classic_Migration::SLIDES_OPTION,
	)
);
foreach ( $legacy as $slug ) {
	$touched[] = 'theme_mods_' . $slug;
}
$touched = array_unique( $touched );

$t_backup = array();
foreach ( $touched as $name ) {
	$t_backup[ $name ] = t_option( $name );
}

$t_created  = array(
	'activities' => array(),
	'posts'      => array(),
	'menus'      => array(),
);
$t_restored = false;

/**
 * Restores the backed-up options and deletes everything the test created.
 */
function t_restore() {
	global $t_backup, $t_created, $t_restored, $wpdb;
	if ( $t_restored ) {
		return;
	}
	$t_restored = true;

	foreach ( $t_created['activities'] as $id ) {
		bp_activity_delete( array( 'id' => $id ) );
	}
	foreach ( $t_created['posts'] as $id ) {
		wp_delete_post( $id, true );
	}
	foreach ( $t_created['menus'] as $id ) {
		wp_delete_nav_menu( $id );
	}
	foreach ( $t_backup as $name => $value ) {
		if ( null === $value ) {
			delete_option( $name );
		} else {
			update_option( $name, $value );
		}
	}
	wp_cache_flush();
}
register_shutdown_function( 't_restore' );

/*
 * ---------------------------------------------------------------------------
 * Seed: the state BuddyBoss 3.1.3 leaves behind.
 * ---------------------------------------------------------------------------
 */
foreach ( $touched as $name ) {
	delete_option( $name );
}
update_option( 'theme_switched', '' );
// Keep the done-flag current while seeding, so a concurrent web request does not migrate the seed data.
update_option( Buddy_Classic_Migration::VERSION_OPTION, Buddy_Classic_Migration::DB_VERSION );

// Options (Appearance > BuddyBoss and Customizer colours stored as options).
update_option( 'buddyboss_wall_on', '1' );
update_option( 'buddyboss_pics_on', '1' );
update_option(
	'buddyboss_theme_options',
	array(
		'mod_wall' => true,
		'mod_pics' => false,
	)
);
update_option( 'boss_links_color', '#ff0000' );
update_option( 'boss_header_bg_color', '#123456' );
update_option( 'boss_icon_color', '#00aa00' );
// 3.0.x leftovers.
update_option( 'buddyboss_custom_logo', 'http://example.org/old-30-logo.png' );
update_option( 'buddyboss_adminbar', 0 );

// Already set in Buddy Classic: must not be overwritten.
update_option( 'buddy_classic_icon_color', '#0000ff' );

// A menu for the menu-location test.
$menu_id              = wp_create_nav_menu( 'Buddy Classic migration test ' . wp_generate_password( 6, false ) );
$t_created['menus'][] = $menu_id;

// Login widget instances (option name is widget_ + lowercased id_base).
update_option(
	'widget_buddybossloginwidget',
	array(
		3              => array( 'title' => 'Member login' ),
		4              => array( 'title' => 'Footer login' ),
		'_multiwidget' => 1,
	)
);

// The active layout still names the old widget (as after switching without WordPress's mapping).
$sidebars                 = is_array( $t_backup['sidebars_widgets'] ) ? $t_backup['sidebars_widgets'] : array( 'array_version' => 3 );
$sidebars['sidebar-left'] = array( 'buddybossloginwidget-3' );
$sidebars['footer-2']     = array();
$sidebars['footer-3']     = array( 'buddybossloginwidget-999' ); // Instance does not exist: renamed but harmless.
update_option( 'sidebars_widgets', $sidebars );

// Theme mods of the 3.1.3 parent.
update_option(
	'theme_mods_buddyboss-3.1.3',
	array(
		0                          => false,
		'buddyboss_logo'           => 'http://example.org/logo-313.png',
		'boss_adminbar_layout'     => 'floating',
		'boss_body_font_family'    => 'georgia',
		'boss_heading_font_family' => 'tahoma',
		'boss_link_facebook'       => 'https://facebook.com/example',
		'background_color'         => 'eeeeee',
		'nav_menu_locations'       => array( 'primary-menu' => $menu_id ),
		'custom_css_post_id'       => -1,
		'sidebars_widgets'         => array(
			'time' => time() - 100,
			'data' => array(
				'wp_inactive_widgets' => array(),
				'sidebar-left'        => array( 'buddybossloginwidget-3' ),
				'footer-2'            => array( 'buddybossloginwidget-4' ),
			),
		),
	)
);

// Theme mods of a 3.1.3 child theme (used after the parent, so it is the more relevant source).
update_option(
	'theme_mods_buddyboss-3.1.3-child',
	array(
		'boss_body_font_family' => 'verdana',
		'boss_link_twitter'     => 'https://twitter.com/example',
		'custom_css_post_id'    => 0,
	)
);
// Additional CSS of the child theme.
$css_post                         = wp_insert_post(
	array(
		'post_type'    => 'custom_css',
		'post_status'  => 'publish',
		'post_title'   => 'buddyboss-3.1.3-child',
		'post_name'    => 'buddyboss-3.1.3-child',
		'post_content' => '.site-header { border-top: 3px solid red; }',
	)
);
$t_created['posts'][]             = $css_post;
$child_mods                       = get_option( 'theme_mods_buddyboss-3.1.3-child' );
$child_mods['custom_css_post_id'] = $css_post;
update_option( 'theme_mods_buddyboss-3.1.3-child', $child_mods );

// 3.0.6 theme mods (fills only what the others lack).
update_option( 'theme_mods_buddyboss-3.0.6', array( 'boss_link_youtube' => 'https://youtube.com/example' ) );

// Buddy Classic theme mods that already exist: never overwritten.
update_option(
	'theme_mods_' . $stylesheet,
	array(
		'boss_dummy_unrelated'              => 'x',
		'buddy_classic_heading_font_family' => 'arial',
		'nav_menu_locations'                => array(),
		'custom_css_post_id'                => -1,
	)
);

// Activities with Wall/Photos meta.
$user_id = 1;
$act     = array();
foreach ( array( 'wall', 'pics', 'bboss', 'both', 'preset' ) as $name ) {
	$act[ $name ]              = bp_activity_add(
		array(
			'user_id'   => $user_id,
			'component' => 'activity',
			'type'      => 'activity_update',
			'action'    => 'migration test ' . $name,
			'content'   => 'migration test ' . $name,
		)
	);
	$t_created['activities'][] = $act[ $name ];
}
bp_activity_update_meta( $act['wall'], 'buddyboss_wall_action', '<a>A</a> wrote on <a>B\'s</a> Wall' );
bp_activity_update_meta( $act['pics'], 'buddyboss_pics_aid', 101 );
bp_activity_update_meta( $act['pics'], 'buddyboss_pics_action', '<a>A</a> posted a photo' );
bp_activity_update_meta( $act['bboss'], 'bboss_pics_aid', 202 );
bp_activity_update_meta( $act['bboss'], 'bboss_pics_action', 'old-style action' );
bp_activity_update_meta( $act['both'], 'buddyboss_pics_aid', 303 );
bp_activity_update_meta( $act['both'], 'bboss_pics_aid', 304 );
bp_activity_update_meta( $act['preset'], 'buddyboss_pics_aid', 405 );
bp_activity_update_meta( $act['preset'], 'buddy_classic_pics_aid', 499 );

// Slides (post type not registered any more, as after the rename).
$slides = array();
foreach ( array( 'First slide', 'Second slide' ) as $slide_title ) {
	$slide_id = wp_insert_post(
		array(
			'post_type'   => 'buddyboss_slides',
			'post_status' => 'publish',
			'post_title'  => $slide_title,
		)
	);
	update_post_meta( $slide_id, '_subtitle', $slide_title . ' subtitle' );
	$slides[]             = $slide_id;
	$t_created['posts'][] = $slide_id;
}

// A photo attachment with BuddyBoss image sizes in its metadata.
$attachment           = wp_insert_post(
	array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'post_title'     => 'migration test photo',
		'post_mime_type' => 'image/jpeg',
	)
);
$t_created['posts'][] = $attachment;
$tn                   = array(
	'file'      => 'photo-150x150.jpg',
	'width'     => 150,
	'height'    => 150,
	'mime-type' => 'image/jpeg',
);
update_post_meta( $attachment, '_wp_attached_file', '2014/02/photo.jpg' );
update_post_meta(
	$attachment,
	'_wp_attachment_metadata',
	array(
		'width'  => 1600,
		'height' => 1200,
		'file'   => '2014/02/photo.jpg',
		'sizes'  => array(
			'buddyboss_pic_tn'   => $tn,
			'buddyboss_pic_wide' => array_merge(
				$tn,
				array(
					'file'   => 'photo-750x563.jpg',
					'width'  => 750,
					'height' => 563,
				)
			),
		),
	)
);

wp_cache_flush();

/**
 * Counts activity meta rows for the test activities.
 *
 * @return int
 */
function t_meta_rows() {
	global $wpdb, $t_created;
	$table = bp_core_get_table_prefix() . 'bp_activity_meta';
	$ids   = implode( ',', array_map( 'intval', $t_created['activities'] ) );
	// phpcs:ignore WordPress.DB -- Test helper, ids are integers.
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE activity_id IN ( {$ids} )" );
}

/**
 * Reads one activity meta value bypassing the cache.
 *
 * @param int    $activity_id Activity id.
 * @param string $key         Meta key.
 * @return mixed
 */
function t_ameta( $activity_id, $key ) {
	wp_cache_delete( $activity_id, 'activity_meta' );
	return bp_activity_get_meta( $activity_id, $key );
}

$meta_rows_seeded = t_meta_rows();

try {
	/*
	 * -----------------------------------------------------------------------
	 * 1. Dry run changes nothing.
	 * -----------------------------------------------------------------------
	 */
	WP_CLI::log( '1. Dry run' );
	$dry  = new Buddy_Classic_Migration( true );
	$rows = $dry->run();
	t_assert( count( array_filter( $rows, array( $dry, 'is_change' ) ) ) > 0, 'dry run reports changes' );
	t_assert( ! in_array( 'copied', wp_list_pluck( $rows, 'result' ), true ), 'dry run reports nothing as copied' );
	t_equals( null, t_option( 'buddy_classic_links_color' ), 'dry run: option not copied' );
	t_equals( null, t_option( Buddy_Classic_Migration::LOG_OPTION ), 'dry run: no migration log' );
	t_equals( 'buddyboss_slides', get_post_type( $slides[0] ), 'dry run: slide post type unchanged' );
	t_equals( $meta_rows_seeded, t_meta_rows(), 'dry run: no activity meta added' );

	// The CLI command is registered and reports in JSON.
	$cli = WP_CLI::runcommand(
		'buddy-classic migrate --dry-run --format=json',
		array(
			'return'     => true,
			'parse'      => 'json',
			'launch'     => false,
			'exit_error' => false,
		)
	);
	t_assert( is_array( $cli ) && in_array( 'would copy', wp_list_pluck( $cli, 'result' ), true ), 'wp buddy-classic migrate --dry-run lists what would be copied' );
	t_equals( null, t_option( 'buddy_classic_links_color' ), 'CLI dry run: option not copied' );

	/*
	 * -----------------------------------------------------------------------
	 * 2. Real run.
	 * -----------------------------------------------------------------------
	 */
	WP_CLI::log( '2. Migration' );
	$migration = new Buddy_Classic_Migration();
	$migration->run();
	wp_cache_flush();

	// Options.
	t_equals( '1', t_option( 'buddy_classic_wall_on' ), 'wall switch copied' );
	t_equals( '1', t_option( 'buddy_classic_pics_on' ), 'pics switch copied' );
	t_equals(
		array(
			'mod_wall' => true,
			'mod_pics' => false,
		),
		t_option( 'buddy_classic_theme_options' ),
		'theme options array copied'
	);
	t_equals( '#ff0000', t_option( 'buddy_classic_links_color' ), 'colour option copied' );
	t_equals( '#123456', t_option( 'buddy_classic_header_bg_color' ), 'second colour option copied' );
	t_equals( '#0000ff', t_option( 'buddy_classic_icon_color' ), 'existing Buddy Classic colour not overwritten' );
	t_equals( null, t_option( 'buddy_classic_navigation_color' ), 'colour that was never set is not created' );
	t_equals( '#ff0000', t_option( 'boss_links_color' ), 'old option kept' );
	t_equals( Buddy_Classic_Migration::DB_VERSION, (int) t_option( Buddy_Classic_Migration::VERSION_OPTION ), 'done-flag recorded' );
	$log = t_option( Buddy_Classic_Migration::LOG_OPTION );
	t_assert( is_array( $log ) && ! empty( $log['changes'] ), 'migration log stored' );

	// Theme mods.
	$mods = t_option( 'theme_mods_' . $stylesheet );
	t_equals( 'http://example.org/logo-313.png', $mods['buddy_classic_logo'] ?? null, 'logo mod copied (3.1 mod wins over the 3.0 option)' );
	t_equals( 'floating', $mods['buddy_classic_adminbar_layout'] ?? null, 'toolbar layout copied from the 3.1 mod' );
	t_equals( 'verdana', $mods['buddy_classic_body_font_family'] ?? null, 'child theme value wins over the parent' );
	t_equals( 'arial', $mods['buddy_classic_heading_font_family'] ?? null, 'existing Buddy Classic mod not overwritten' );
	t_equals( 'https://facebook.com/example', $mods['buddy_classic_link_facebook'] ?? null, 'parent-only mod copied' );
	t_equals( 'https://twitter.com/example', $mods['buddy_classic_link_twitter'] ?? null, 'child-only mod copied' );
	t_equals( 'https://youtube.com/example', $mods['buddy_classic_link_youtube'] ?? null, '3.0.6 mod fills the gap' );
	t_equals( 'eeeeee', $mods['background_color'] ?? null, 'core mod copied unchanged' );
	t_equals( 'x', $mods['boss_dummy_unrelated'] ?? null, 'unrelated existing mod kept' );
	t_assert( ! isset( $mods[0] ) && ! isset( $mods['sidebars_widgets'] ), 'numeric keys and sidebars_widgets not copied' );
	t_equals( $menu_id, $mods['nav_menu_locations']['primary-menu'] ?? null, 'menu location copied' );
	t_assert( ! isset( $mods['buddyboss_logo'] ), 'old mod name not added to Buddy Classic' );
	$css = wp_get_custom_css_post( $stylesheet );
	t_assert( $css && false !== strpos( $css->post_content, 'border-top: 3px solid red' ), 'Additional CSS copied into a Buddy Classic custom_css post' );
	if ( $css ) {
		t_assert( $css->ID !== $css_post, 'Additional CSS is a copy, not the same post' );
		$t_created['posts'][] = $css->ID;
	}
	t_assert( null !== get_post( $css_post ), 'legacy Additional CSS post kept' );

	// Login widget and sidebars.
	$widgets = t_option( 'widget_buddy_classic_login_widget' );
	t_equals( array( 'title' => 'Member login' ), $widgets[3] ?? null, 'login widget instance copied' );
	t_equals( 1, $widgets['_multiwidget'] ?? null, 'login widget option is a multi-widget' );
	t_assert( is_array( t_option( 'widget_buddybossloginwidget' ) ), 'old widget option kept' );
	$sidebars = t_option( 'sidebars_widgets' );
	t_equals( array( 'buddy_classic_login_widget-3' ), $sidebars['sidebar-left'] ?? null, 'placed login widget id rewritten' );
	t_equals( array( 'buddy_classic_login_widget-4' ), $sidebars['footer-2'] ?? null, 'empty sidebar filled from the legacy layout' );
	t_equals( array( 'buddy_classic_login_widget-999' ), $sidebars['footer-3'] ?? null, 'id of a missing instance renamed, nothing added' );

	// Activity meta.
	t_equals( '<a>A</a> wrote on <a>B\'s</a> Wall', t_ameta( $act['wall'], 'buddy_classic_wall_action' ), 'wall action copied' );
	t_equals( '101', (string) t_ameta( $act['pics'], 'buddy_classic_pics_aid' ), 'photo attachment id copied' );
	t_equals( '<a>A</a> posted a photo', t_ameta( $act['pics'], 'buddy_classic_pics_action' ), 'photo action copied' );
	t_equals( '202', (string) t_ameta( $act['bboss'], 'buddy_classic_pics_aid' ), 'pre-3.0 bboss_ id copied' );
	t_equals( 'old-style action', t_ameta( $act['bboss'], 'buddy_classic_pics_action' ), 'pre-3.0 bboss_ action copied' );
	t_equals( '303', (string) t_ameta( $act['both'], 'buddy_classic_pics_aid' ), 'buddyboss_ key wins over bboss_' );
	t_equals( '499', (string) t_ameta( $act['preset'], 'buddy_classic_pics_aid' ), 'existing new meta not overwritten' );
	t_equals( '101', (string) t_ameta( $act['pics'], 'buddyboss_pics_aid' ), 'old meta kept' );
	$rows_after_first = t_meta_rows();
	t_equals( $meta_rows_seeded + 6, $rows_after_first, 'exactly six meta rows added' );

	// Slides.
	t_equals( 'buddy_classic_slides', get_post_type( $slides[0] ), 'slide post type renamed' );
	t_equals( 'First slide subtitle', get_post_meta( $slides[0], '_subtitle', true ), 'slide meta untouched' );
	t_equals( $slides, array_map( 'intval', (array) t_option( Buddy_Classic_Migration::SLIDES_OPTION ) ), 'migrated slide ids recorded' );

	// Image sizes.
	$meta = get_post_meta( $attachment, '_wp_attachment_metadata', true );
	t_equals( $tn, $meta['sizes']['buddy_classic_pic_tn'] ?? null, 'new thumbnail size points at the old file' );
	t_assert( isset( $meta['sizes']['buddy_classic_pic_wide'], $meta['sizes']['buddyboss_pic_tn'] ), 'all sizes copied, old ones kept' );
	$src = wp_get_attachment_image_src( $attachment, 'buddy_classic_pic_tn' );
	t_assert( is_array( $src ) && false !== strpos( $src[0], 'photo-150x150.jpg' ), 'wp_get_attachment_image_src() finds the migrated size' );

	/*
	 * -----------------------------------------------------------------------
	 * 3. Second run is a no-op.
	 * -----------------------------------------------------------------------
	 */
	WP_CLI::log( '3. Idempotency' );
	$snapshot = array(
		'mods'     => t_option( 'theme_mods_' . $stylesheet ),
		'sidebars' => t_option( 'sidebars_widgets' ),
		'widgets'  => t_option( 'widget_buddy_classic_login_widget' ),
		'links'    => t_option( 'buddy_classic_links_color' ),
	);
	$again    = new Buddy_Classic_Migration();
	$rows     = $again->run();
	wp_cache_flush();
	t_equals( array(), array_values( array_filter( $rows, array( $again, 'is_change' ) ) ), 'second run makes no changes' );
	t_equals( $snapshot['mods'], t_option( 'theme_mods_' . $stylesheet ), 'theme mods unchanged by second run' );
	t_equals( $snapshot['sidebars'], t_option( 'sidebars_widgets' ), 'sidebars unchanged by second run' );
	t_equals( $snapshot['widgets'], t_option( 'widget_buddy_classic_login_widget' ), 'widgets unchanged by second run' );
	t_equals( $rows_after_first, t_meta_rows(), 'no activity meta added by second run' );

	/*
	 * -----------------------------------------------------------------------
	 * 4. Values changed in Buddy Classic survive a re-run (e.g. after switching
	 *    back and forth between themes).
	 * -----------------------------------------------------------------------
	 */
	WP_CLI::log( '4. No overwrite after user changes' );
	update_option( 'buddy_classic_links_color', '#abcdef' );
	$mods                                   = t_option( 'theme_mods_' . $stylesheet );
	$mods['buddy_classic_body_font_family'] = 'courier';
	update_option( 'theme_mods_' . $stylesheet, $mods );
	update_option( 'boss_links_color', '#999999' ); // Changed in BuddyBoss meanwhile.
	bp_activity_update_meta( $act['wall'], 'buddy_classic_wall_action', 'edited' );
	( new Buddy_Classic_Migration() )->run();
	wp_cache_flush();
	t_equals( '#abcdef', t_option( 'buddy_classic_links_color' ), 'user colour kept' );
	t_equals( 'courier', t_option( 'theme_mods_' . $stylesheet )['buddy_classic_body_font_family'] ?? null, 'user font kept' );
	t_equals( 'edited', t_ameta( $act['wall'], 'buddy_classic_wall_action' ), 'user-changed activity meta kept' );

	/*
	 * -----------------------------------------------------------------------
	 * 5. Automatic run: only when the stored version is old.
	 * -----------------------------------------------------------------------
	 */
	WP_CLI::log( '5. Version check' );
	delete_option( 'buddy_classic_pics_on' );
	Buddy_Classic_Migration::maybe_run();
	t_equals( null, t_option( 'buddy_classic_pics_on' ), 'maybe_run() does nothing when the version is current' );
	update_option( Buddy_Classic_Migration::VERSION_OPTION, 0 );
	Buddy_Classic_Migration::maybe_run();
	t_equals( '1', t_option( 'buddy_classic_pics_on' ), 'maybe_run() migrates when the version is old' );
	t_equals( 1, (int) t_option( Buddy_Classic_Migration::VERSION_OPTION ), 'maybe_run() records the version' );

	/*
	 * -----------------------------------------------------------------------
	 * 6. Reverting the slides.
	 * -----------------------------------------------------------------------
	 */
	WP_CLI::log( '6. Revert slides' );
	$new_slide            = wp_insert_post(
		array(
			'post_type'   => 'buddy_classic_slides',
			'post_status' => 'publish',
			'post_title'  => 'Created in Buddy Classic',
		)
	);
	$t_created['posts'][] = $new_slide;
	( new Buddy_Classic_Migration() )->revert_slides();
	clean_post_cache( $slides[0] );
	t_equals( 'buddyboss_slides', get_post_type( $slides[0] ), 'migrated slide reverted' );
	t_equals( 'buddy_classic_slides', get_post_type( $new_slide ), 'slide created in Buddy Classic left alone' );
	t_equals( null, t_option( Buddy_Classic_Migration::SLIDES_OPTION ), 'revert clears the record' );
} catch ( Throwable $e ) {
	t_assert( false, 'exception: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine() );
}

/*
 * ---------------------------------------------------------------------------
 * Clean up and report.
 * ---------------------------------------------------------------------------
 */
t_restore();
foreach ( $t_created['posts'] as $t_post_id ) {
	t_assert( null === get_post( $t_post_id ), 'cleanup: post ' . $t_post_id . ' deleted' );
}
t_equals( $t_backup['sidebars_widgets'], t_option( 'sidebars_widgets' ), 'cleanup: sidebars restored' );
t_equals( $t_backup[ 'theme_mods_' . $stylesheet ], t_option( 'theme_mods_' . $stylesheet ), 'cleanup: theme mods restored' );

// @phpstan-ignore if.alwaysFalse ($t_failures is filled by t_assert() through a global.)
if ( $t_failures ) {
	WP_CLI::error( sprintf( 'Migration tests: %d passed, %d failed.', $t_passes, count( $t_failures ) ) );
}
WP_CLI::success( sprintf( 'Migration tests: %d passed.', $t_passes ) );
