<?php
/**
 * Integration test for Buddy_Classic_Migration on a site coming from BuddyBoss 4.x.
 *
 * Run through tests/integration/run.sh (wp eval-file) on a site where Buddy
 * Classic is the active theme. It seeds the database the way BuddyBoss 4.3.4
 * leaves it on a live site: the parent theme in the folder "buddyboss"
 * (theme_mods_buddyboss) and an active child theme with its own folder name
 * that is no longer installed (theme_mods_e2e-bb4-collector), runs the
 * migration and checks the result, the 4.x-only settings, idempotency and the
 * case of a 4.x child theme that now runs on Buddy Classic as its parent.
 * Everything it seeds or changes is restored afterwards.
 *
 * Seeded value shapes follow wp-content/themes/buddyboss-4.3.4: colours and
 * the activity/minify switches are options, the rest theme mods; the logo is
 * a root-relative URL (buddyboss_customizer_fix_logo_url()).
 *
 * @package Buddy_Classic
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Test script run by wp eval-file, not theme code.

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( 1 );
}

// wp eval-file runs this file inside a function: make the shared state real globals.
global $v_failures, $v_passes, $v_backup, $v_posts, $v_restored, $v_css_backup;

$v_failures = array();
$v_passes   = 0;

/**
 * Records an assertion.
 *
 * @param bool   $condition Assertion.
 * @param string $message   What is being checked.
 */
function v_assert( $condition, $message ) {
	global $v_failures, $v_passes;
	if ( $condition ) {
		++$v_passes;
	} else {
		$v_failures[] = $message;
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
function v_equals( $expected, $actual, $message ) {
	v_assert( $expected === $actual, $message . ' (expected ' . wp_json_encode( $expected ) . ', got ' . wp_json_encode( $actual ) . ')' );
}

/**
 * Reads an option bypassing the cache.
 *
 * @param string $name Option name.
 * @return mixed|null Null if the option does not exist.
 */
function v_option( $name ) {
	wp_cache_delete( $name, 'options' );
	wp_cache_delete( 'notoptions', 'options' );
	wp_cache_delete( 'alloptions', 'options' );
	$missing = new stdClass();
	$value   = get_option( $name, $missing );
	return $value === $missing ? null : $value;
}

/**
 * The Additional CSS of a stylesheet, '' when it has none.
 *
 * @param string $slug Stylesheet.
 * @return string
 */
function v_css( $slug ) {
	wp_cache_flush();
	$css_post = wp_get_custom_css_post( $slug );
	return $css_post ? (string) $css_post->post_content : '';
}

/**
 * Report rows with a given result.
 *
 * @param array  $rows   Report rows.
 * @param string $result Result.
 * @return string[] The rows' "from" keys.
 */
function v_rows( $rows, $result ) {
	return array_values( wp_list_pluck( wp_list_filter( $rows, array( 'result' => $result ) ), 'from' ) );
}

if ( 'buddy-classic' !== get_template() ) {
	WP_CLI::error( 'Buddy Classic must be the active theme.' );
}

$stylesheet = get_stylesheet();
$child      = 'e2e-bb4-collector'; // A BuddyBoss 4.x child theme, deleted since.
$self_child       = 'e2e-bb4-self-child'; // A BuddyBoss 4.x child theme now on Buddy Classic.

if ( wp_get_theme( $child )->exists() || wp_get_theme( $self_child )->exists() ) {
	WP_CLI::error( 'Themes named ' . $child . ' or ' . $self_child . ' must not be installed.' );
}

/*
 * ---------------------------------------------------------------------------
 * Back up every option the test touches, and the Additional CSS of the
 * stylesheets it writes to; restore them at the end.
 * ---------------------------------------------------------------------------
 */
$touched = array_merge(
	array_keys( Buddy_Classic_Migration::option_map() ),
	array_values( Buddy_Classic_Migration::option_map() ),
	Buddy_Classic_Migration::v4_options(),
	array(
		'theme_mods_' . $stylesheet,
		'theme_mods_buddyboss',
		// Other BuddyBoss copies on the dev site: out of the way while the test runs.
		'theme_mods_buddyboss-4.3.4',
		'theme_mods_buddyboss-3.1.3',
		'theme_mods_buddyboss-3.0.6',
		'theme_mods_buddyboss-3.1.3-child',
		'theme_mods_' . $child,
		'theme_mods_' . $self_child,
		'theme_switched',
		'sidebars_widgets',
		'widget_buddybossloginwidget',
		'widget_buddy_classic_login_widget',
		'buddyboss_custom_logo',
		'buddyboss_adminbar',
		'avatar_default',
		Buddy_Classic_Migration::AVATAR_BACKUP_OPTION,
		Buddy_Classic_Migration::SLIDES_SWITCH_OPTION,
		Buddy_Classic_Migration::SLIDES_OWNED_OPTION,
		Buddy_Classic_Migration::SLIDES_OPTION,
		Buddy_Classic_Migration::VERSION_OPTION,
		Buddy_Classic_Migration::LOG_OPTION,
	)
);
$touched = array_unique( $touched );

$v_backup = array();
foreach ( $touched as $name ) {
	$v_backup[ $name ] = v_option( $name );
}

$v_css_backup = array();
foreach ( array( $stylesheet, 'buddyboss', $child, $self_child ) as $slug ) {
	$css_post                  = wp_get_custom_css_post( $slug );
	$v_css_backup[ $slug ] = $css_post ? array( $css_post->ID, $css_post->post_content, $css_post->post_content_filtered ) : null;
}
if ( null !== $v_css_backup['buddyboss'] || null !== $v_css_backup[ $child ] || null !== $v_css_backup[ $self_child ] ) {
	WP_CLI::error( 'The site already has Additional CSS for buddyboss, ' . $child . ' or ' . $self_child . '.' );
}

$v_posts    = array();
$v_restored = false;

/**
 * Restores the backed-up options and Additional CSS.
 */
function v_restore() {
	global $v_backup, $v_posts, $v_restored, $v_css_backup;
	if ( $v_restored ) {
		return;
	}
	$v_restored = true;

	remove_all_filters( 'pre_option_stylesheet' );

	foreach ( $v_css_backup as $slug => $saved ) {
		$post = wp_get_custom_css_post( $slug );
		if ( null === $saved ) {
			if ( $post ) {
				wp_delete_post( $post->ID, true );
			}
		} elseif ( $post ) {
			wp_update_post(
				array(
					'ID'                    => $post->ID,
					'post_content'          => $saved[1],
					'post_content_filtered' => $saved[2],
				)
			);
		}
	}
	foreach ( $v_posts as $id ) {
		wp_delete_post( $id, true );
	}
	foreach ( $v_backup as $name => $value ) {
		if ( null === $value ) {
			delete_option( $name );
		} else {
			update_option( $name, $value );
		}
	}
	wp_cache_flush();
}
register_shutdown_function( 'v_restore' );

/*
 * ---------------------------------------------------------------------------
 * Seed: the state BuddyBoss 4.3.4 with an active child theme leaves behind.
 * ---------------------------------------------------------------------------
 */
foreach ( $touched as $name ) {
	delete_option( $name );
}
$css_before = v_css( $stylesheet );
if ( '' !== $css_before ) {
	wp_update_custom_css_post( '', array( 'stylesheet' => $stylesheet ) );
}
// Keep the done-flag current while seeding, so a concurrent web request does not migrate the seed data.
update_option( Buddy_Classic_Migration::VERSION_OPTION, Buddy_Classic_Migration::DB_VERSION );
// The child theme was active before Buddy Classic.
update_option( 'theme_switched', $child );

update_option( 'boss_links_color', '#ff0000' );
update_option( 'boss_header_bg_color', '#123456' );
update_option( 'buddyboss_activity_infinite', 'off' );
update_option( 'buddyboss_optimization_minify_css', 'off' );

$child_css  = ".collector-header {\n\tborder-bottom: 2px solid #c00;\n}";
$parent_css = '.only-in-the-parent { color: red; }';

// The parent's mods, from before the child theme was activated.
update_option(
	'theme_mods_buddyboss',
	array(
		'buddyboss_logo'                     => '/wp-content/uploads/2019/04/e2e-bb4-logo.png',
		'boss_link_facebook'                 => 'https://facebook.com/bb4',
		'boss_body_font_family'              => 'arial',
		'buddyboss_custom_css'               => $parent_css,
		'buddyboss_slider_shortcode'         => '[rev_slider alias="old-home"]',
		'buddyboss_post_featured_image_size' => 'large',
	)
);
// The active child theme's mods: the values the site showed.
update_option(
	'theme_mods_' . $child,
	array(
		'boss_body_font_family'              => 'verdana',
		'boss_adminbar_layout'               => 'floating',
		'buddyboss_custom_css'               => $child_css,
		'buddyboss_slider_shortcode'         => '[rev_slider alias="home"]',
		'buddyboss_post_featured_image_size' => 'medium',
		'header_textcolor'                   => 'blank',
	)
);

wp_cache_flush();

$origin   = wp_parse_url( home_url() );
$abs_logo = $origin['scheme'] . '://' . $origin['host'] . ( isset( $origin['port'] ) ? ':' . $origin['port'] : '' ) . '/wp-content/uploads/2019/04/e2e-bb4-logo.png';

try {
	/*
	 * -----------------------------------------------------------------------
	 * 1. Sources: the deleted child theme is found, before the parent.
	 * -----------------------------------------------------------------------
	 */
	WP_CLI::log( '1. Sources' );
	$slugs = ( new Buddy_Classic_Migration( true ) )->legacy_theme_slugs();
	v_assert( in_array( $child, $slugs, true ), 'theme mods of a deleted BuddyBoss 4.x child theme are found' );
	v_assert( in_array( 'buddyboss', $slugs, true ), 'theme mods of the BuddyBoss 4.x parent ("buddyboss") are found' );
	v_equals( 0, array_search( $child, $slugs, true ), 'the theme that was active before comes first' );
	v_assert( ! in_array( $stylesheet, $slugs, true ), 'Buddy Classic\'s own mods are not a source' );
	v_assert( Buddy_Classic_Migration::has_legacy_mods( array( 'buddyboss_custom_css' => 'x' ) ), 'a 4.x-only mod marks BuddyBoss theme mods' );
	v_assert( ! Buddy_Classic_Migration::has_legacy_mods( array( 'background_color' => 'fff' ) ), 'core mods alone do not' );

	/*
	 * -----------------------------------------------------------------------
	 * 2. Dry run.
	 * -----------------------------------------------------------------------
	 */
	WP_CLI::log( '2. Dry run' );
	$dry  = new Buddy_Classic_Migration( true );
	$rows = $dry->run();
	v_equals( array( $child . ':buddyboss_custom_css' ), v_rows( $rows, 'would append' ), 'dry run: the child theme\'s Custom CSS would be appended' );
	v_equals( '', v_css( $stylesheet ), 'dry run: Additional CSS unchanged' );
	v_equals( null, v_option( 'buddy_classic_links_color' ), 'dry run: nothing copied' );

	$cli = WP_CLI::runcommand(
		'buddy-classic migrate --dry-run --format=json',
		array(
			'return'     => true,
			'parse'      => 'json',
			'launch'     => false,
			'exit_error' => false,
		)
	);
	v_assert( is_array( $cli ) && in_array( 'no equivalent', wp_list_pluck( $cli, 'result' ), true ), 'wp buddy-classic migrate lists the settings without an equivalent' );

	/*
	 * -----------------------------------------------------------------------
	 * 3. Real run.
	 * -----------------------------------------------------------------------
	 */
	WP_CLI::log( '3. Migration' );
	$rows = ( new Buddy_Classic_Migration() )->run();
	wp_cache_flush();

	v_equals( '#ff0000', v_option( 'buddy_classic_links_color' ), 'colour option copied (same names as 3.x)' );
	$mods = v_option( 'theme_mods_' . $stylesheet );
	v_equals( 'verdana', $mods['buddy_classic_body_font_family'] ?? null, 'the child theme\'s value wins over the parent\'s' );
	v_equals( 'floating', $mods['buddy_classic_adminbar_layout'] ?? null, 'child-only mod copied' );
	v_equals( 'https://facebook.com/bb4', $mods['buddy_classic_link_facebook'] ?? null, 'parent-only mod copied' );
	v_equals( $abs_logo, $mods['buddy_classic_logo'] ?? null, '4.x root-relative logo URL made absolute' );
	v_equals( 'blank', $mods['header_textcolor'] ?? null, 'core mod copied unchanged' );
	foreach ( array_keys( Buddy_Classic_Migration::v4_theme_mods() ) as $key ) {
		v_assert( ! array_key_exists( $key, $mods ), $key . ' is not copied as a theme mod' );
	}

	$css = v_css( $stylesheet );
	v_assert( false !== strpos( $css, $child_css ), 'the child theme\'s Custom CSS is in Additional CSS' );
	v_assert( false !== strpos( $css, Buddy_Classic_Migration::CUSTOM_CSS_HEADER ), 'under a comment saying where it came from' );
	v_assert( false === strpos( $css, $parent_css ), 'the parent\'s Custom CSS, which the site did not show, is not' );
	v_equals( $child_css, v_option( 'theme_mods_' . $child )['buddyboss_custom_css'] ?? null, 'old Custom CSS kept' );
	$css_post = wp_get_custom_css_post( $stylesheet );
	v_equals( $css_post ? $css_post->ID : null, get_theme_mod( 'custom_css_post_id' ), 'Additional CSS post recorded for Buddy Classic' );

	$none = v_rows( $rows, 'no equivalent' );
	foreach ( array( $child . ':buddyboss_slider_shortcode', $child . ':buddyboss_post_featured_image_size', 'buddyboss_activity_infinite', 'buddyboss_optimization_minify_css' ) as $from ) {
		v_assert( in_array( $from, $none, true ), $from . ' reported as having no equivalent' );
	}
	v_assert( ! in_array( 'buddyboss_optimization_minify_js', $none, true ), 'an option the site never saved is not reported' );
	$log = v_option( Buddy_Classic_Migration::LOG_OPTION );
	v_assert( in_array( 'appended', wp_list_pluck( $log['changes'] ?? array(), 'result' ), true ), 'migration log records the appended CSS' );

	/*
	 * -----------------------------------------------------------------------
	 * 4. Rerun: nothing changes, the CSS is not added twice.
	 * -----------------------------------------------------------------------
	 */
	WP_CLI::log( '4. Idempotency' );
	$again = new Buddy_Classic_Migration();
	$rows  = $again->run();
	wp_cache_flush();
	v_equals( array(), array_values( array_filter( $rows, array( $again, 'is_change' ) ) ), 'second run makes no changes' );
	v_equals( $css, v_css( $stylesheet ), 'Additional CSS unchanged by the second run' );
	v_equals( 1, substr_count( v_css( $stylesheet ), $child_css ), 'Custom CSS is in Additional CSS once' );

	/*
	 * -----------------------------------------------------------------------
	 * 5. Additional CSS the site already had: kept, the 4.x CSS goes after it.
	 * -----------------------------------------------------------------------
	 */
	WP_CLI::log( '5. Appending to existing Additional CSS' );
	$mine = '.mine { color: green; }';
	wp_update_custom_css_post( $mine, array( 'stylesheet' => $stylesheet ) );
	( new Buddy_Classic_Migration() )->run();
	$css = v_css( $stylesheet );
	v_assert( 0 === strpos( $css, $mine ), 'existing Additional CSS kept at the top' );
	v_assert( strpos( $css, $child_css ) > strlen( $mine ), 'the 4.x Custom CSS appended after it' );
	( new Buddy_Classic_Migration() )->run();
	v_equals( $css, v_css( $stylesheet ), 'a rerun does not append it again' );

	// Edited by the owner meanwhile (whitespace around it changed): still found.
	wp_update_custom_css_post( "\n" . $child_css . "\n\n" . $mine . "\n", array( 'stylesheet' => $stylesheet ) );
	( new Buddy_Classic_Migration() )->run();
	v_equals( 1, substr_count( v_css( $stylesheet ), $child_css ), 'CSS the owner moved around is not appended again' );

	/*
	 * -----------------------------------------------------------------------
	 * 6. URLs.
	 * -----------------------------------------------------------------------
	 */
	WP_CLI::log( '6. URLs' );
	v_equals( 'https://cdn.example/logo.png', Buddy_Classic_Migration::absolute_url( 'https://cdn.example/logo.png' ), 'absolute URL unchanged' );
	v_equals( '//cdn.example/logo.png', Buddy_Classic_Migration::absolute_url( '//cdn.example/logo.png' ), 'protocol-relative URL unchanged' );
	v_equals( '', Buddy_Classic_Migration::absolute_url( '' ), 'empty value unchanged' );
	v_equals( false, Buddy_Classic_Migration::absolute_url( false ), 'non-string value unchanged' );

	/*
	 * -----------------------------------------------------------------------
	 * 7. A BuddyBoss 4.x child theme that now says `Template: buddy-classic`
	 *    and is the active theme: its own mods are renamed in place and its
	 *    Custom CSS goes into its own Additional CSS.
	 * -----------------------------------------------------------------------
	 */
	WP_CLI::log( '7. 4.x child theme on Buddy Classic' );
	delete_option( 'theme_mods_' . $child );
	delete_option( 'theme_mods_buddyboss' );
	update_option( 'theme_switched', $self_child );
	update_option(
		'theme_mods_' . $self_child,
		array(
			'buddyboss_logo'       => '/wp-content/uploads/e2e-self-logo.png',
			'boss_link_twitter'    => 'https://twitter.com/bb4',
			'buddyboss_custom_css' => '.self-child { margin: 0; }',
			'background_color'     => 'eeeeee',
			'custom_css_post_id'   => -1,
		)
	);
	add_filter(
		'pre_option_stylesheet',
		static function () use ( $self_child ) {
			return $self_child;
		}
	);
	wp_cache_flush();
	v_equals( $self_child, get_stylesheet(), 'the child theme is the active stylesheet' );
	v_equals( 'buddy-classic', get_template(), 'with Buddy Classic as its parent' );

	$rows = ( new Buddy_Classic_Migration() )->run();
	wp_cache_flush();
	$mods = v_option( 'theme_mods_' . $self_child );
	v_equals( preg_replace( '#/wp-content/.*$#', '', $abs_logo ) . '/wp-content/uploads/e2e-self-logo.png', $mods['buddy_classic_logo'] ?? null, 'old logo renamed in place and made absolute' );
	v_equals( 'https://twitter.com/bb4', $mods['buddy_classic_link_twitter'] ?? null, 'old social link renamed in place' );
	v_equals( '/wp-content/uploads/e2e-self-logo.png', $mods['buddyboss_logo'] ?? null, 'old key kept' );
	v_equals( 'eeeeee', $mods['background_color'] ?? null, 'core mod untouched' );
	v_assert( ! in_array( $self_child . ':background_color', wp_list_pluck( $rows, 'from' ), true ), 'its other mods are not reported' );
	v_assert( false !== strpos( v_css( $self_child ), '.self-child { margin: 0; }' ), 'its Custom CSS is in its own Additional CSS' );
	v_equals( '', v_css( 'buddyboss' ), 'no Additional CSS created for another stylesheet' );

	$again = new Buddy_Classic_Migration();
	$rows  = $again->run();
	v_equals( array(), array_values( array_filter( $rows, array( $again, 'is_change' ) ) ), 'second run on the child theme makes no changes' );

	// A Buddy Classic child theme without BuddyBoss mods is left alone.
	update_option( 'theme_mods_' . $self_child, array( 'buddy_classic_logo' => 'https://example.org/x.png' ) );
	$rows = ( new Buddy_Classic_Migration() )->run();
	v_equals( array( 'buddy_classic_logo' => 'https://example.org/x.png' ), v_option( 'theme_mods_' . $self_child ), 'a plain Buddy Classic child theme\'s mods are untouched' );

	/*
	 * -----------------------------------------------------------------------
	 * 8. Found by the collectorplayingcards.com rehearsal: the login widgets
	 *    WordPress dropped at the switch go back where they were (not last),
	 *    also in a widget area a plugin registered.
	 * -----------------------------------------------------------------------
	 */
	WP_CLI::log( '8. Dropped login widgets: their place, and plugin widget areas' );
	remove_all_filters( 'pre_option_stylesheet' );
	delete_option( 'theme_mods_' . $self_child );
	update_option( 'theme_switched', $child );
	register_sidebar(
		array(
			'id'   => 'e2e-plugin-area',
			'name' => 'E2E plugin area',
		)
	);
	update_option(
		'widget_buddybossloginwidget',
		array(
			2              => array( 'title' => 'Your Account' ),
			3              => array( 'title' => 'Your Account' ),
			'_multiwidget' => 1,
		)
	);
	delete_option( 'widget_buddy_classic_login_widget' );
	// The layout the child theme had (WordPress saves it in its mods at the switch),
	// with one of its 4.x settings, which marks the deleted theme as BuddyBoss...
	update_option(
		'theme_mods_' . $child,
		array(
			'buddyboss_post_featured_image_size' => 'large',
			'sidebars_widgets'                   => array(
				'time' => time(),
				'data' => array(
					'activity'        => array( 'buddybossloginwidget-2', 'search-91', 'recent-posts-91' ),
					'e2e-plugin-area' => array( 'buddybossloginwidget-3', 'categories-91' ),
				),
			),
		)
	);
	// ... and what WordPress leaves once it dropped the widgets whose class is gone.
	update_option(
		'sidebars_widgets',
		array(
			'wp_inactive_widgets' => array(),
			'activity'            => array( 'search-91', 'recent-posts-91' ),
			'e2e-plugin-area'     => array( 'categories-91' ),
			'array_version'       => 3,
		)
	);
	wp_cache_flush();

	$rows     = ( new Buddy_Classic_Migration() )->run();
	$sidebars = v_option( 'sidebars_widgets' );
	v_equals( array( 'buddy_classic_login_widget-2', 'search-91', 'recent-posts-91' ), $sidebars['activity'] ?? null, 'a dropped login widget goes back first, where it was' );
	v_equals( array( 'buddy_classic_login_widget-3', 'categories-91' ), $sidebars['e2e-plugin-area'] ?? null, 'a login widget in a plugin\'s widget area goes back too' );
	v_assert( in_array( 'legacy:e2e-plugin-area', v_rows( $rows, 'placed' ), true ), 'the plugin\'s widget area is reported' );

	$again = new Buddy_Classic_Migration();
	$rows  = $again->run();
	v_equals( array(), array_values( array_filter( $rows, array( $again, 'is_change' ) ) ), 'second run: the widgets are not placed twice' );
	unregister_sidebar( 'e2e-plugin-area' );

} catch ( Throwable $e ) {
	v_assert( false, 'exception: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine() );
}

/*
 * ---------------------------------------------------------------------------
 * Clean up and report.
 * ---------------------------------------------------------------------------
 */
v_restore();
v_equals( $v_backup[ 'theme_mods_' . $stylesheet ], v_option( 'theme_mods_' . $stylesheet ), 'cleanup: theme mods restored' );
v_equals( $css_before, v_css( $stylesheet ), 'cleanup: Additional CSS restored' );
v_equals( '', v_css( $self_child ), 'cleanup: the child theme\'s Additional CSS removed' );
v_equals( null, v_option( 'theme_mods_' . $child ), 'cleanup: seeded child theme mods removed' );

// @phpstan-ignore if.alwaysFalse ($v_failures is filled by v_assert() through a global.)
if ( $v_failures ) {
	WP_CLI::error( sprintf( 'BuddyBoss 4.x migration tests: %d passed, %d failed.', $v_passes, count( $v_failures ) ) );
}
WP_CLI::success( sprintf( 'BuddyBoss 4.x migration tests: %d passed.', $v_passes ) );
