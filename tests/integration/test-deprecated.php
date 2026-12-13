<?php
/**
 * Integration test for inc/deprecated.php (back-compat for BuddyBoss 3.x child themes).
 *
 * Run through tests/integration/run.sh, which loads child-theme-stub.php with
 * `wp --require` so it is defined before the theme, like a child theme.
 *
 * @package Buddy_Classic
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Test script run by wp eval-file, not theme code.

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( 1 );
}

// wp eval-file runs this file inside a function: make the shared state real globals.
global $d_failures, $d_passes;

$d_failures = array();
$d_passes   = 0;

/**
 * Records an assertion.
 *
 * @param bool   $condition Assertion.
 * @param string $message   What is being checked.
 */
function d_assert( $condition, $message ) {
	global $d_failures, $d_passes;
	if ( $condition ) {
		++$d_passes;
	} else {
		$d_failures[] = $message;
		WP_CLI::warning( 'FAIL: ' . $message );
	}
}

// Deprecation notices are expected here; record them instead of printing them.
$d_deprecated = array();
add_action(
	'deprecated_function_run',
	function ( $name ) use ( &$d_deprecated ) {
		$d_deprecated[] = $name;
	}
);
add_action(
	'deprecated_hook_run',
	function ( $name ) use ( &$d_deprecated ) {
		$d_deprecated[] = $name;
	}
);
add_filter( 'deprecated_function_trigger_error', '__return_false' );
add_filter( 'deprecated_hook_trigger_error', '__return_false' );

// Pluggable override under the old name wins.
ob_start();
buddy_classic_entry_meta();
d_assert( 'CHILD-ENTRY-META' === ob_get_clean(), 'child override of buddyboss_entry_meta() replaces the theme default' );
d_assert( in_array( 'buddyboss_entry_meta', $d_deprecated, true ), 'using the old pluggable name is reported as deprecated' );

// Old names that the child did not define are wrappers around the new ones.
d_assert( function_exists( 'buddyboss_comment' ) && function_exists( 'buddyboss_content_nav' ), 'old pluggable names exist as wrappers' );
d_assert( buddyboss() === buddy_classic(), 'buddyboss() returns the theme object' );
d_assert( in_array( 'buddyboss', $d_deprecated, true ), 'buddyboss() is reported as deprecated' );
d_assert( buddyboss_is_bp_active() === buddy_classic_is_bp_active(), 'buddyboss_is_bp_active() wraps the new function' );

// Old hooks still fire from the new ones.
$d_fired = 0;
add_action(
	'buddyboss_before_header',
	function () use ( &$d_fired ) {
		++$d_fired;
	}
);
ob_start();
do_action( 'buddy_classic_before_header' );
ob_end_clean();
d_assert( 1 === $d_fired, 'buddyboss_before_header fires from buddy_classic_before_header' );
d_assert( in_array( 'buddyboss_before_header', $d_deprecated, true ), 'old action reported as deprecated' );

add_filter(
	'buddyboss_attachment_size',
	function () {
		return array( 1, 2 );
	}
);
d_assert( array( 1, 2 ) === apply_filters( 'buddy_classic_attachment_size', array( 960, 960 ) ), 'buddyboss_attachment_size filters buddy_classic_attachment_size' );

$d_args = null;
add_action(
	'buddyboss_after_header',
	function ( ...$args ) use ( &$d_args ) {
		$d_args = $args;
	},
	10,
	2
);
do_action( 'buddy_classic_after_header', 42, 'x' );
d_assert( array( 42, 'x' ) === $d_args, 'old action receives the arguments' );

// Old constants and globals.
d_assert( defined( 'BUDDYBOSS_DEBUG' ) && BUDDYBOSS_DEBUG === BUDDY_CLASSIC_DEBUG, 'BUDDYBOSS_DEBUG aliases BUDDY_CLASSIC_DEBUG' );
d_assert( defined( 'BUDDYBOSS_WALL_ENABLED' ) && BUDDYBOSS_WALL_ENABLED === BUDDY_CLASSIC_WALL_ENABLED, 'BUDDYBOSS_WALL_ENABLED aliases the new constant' );
d_assert( $GLOBALS['buddyboss'] === $GLOBALS['buddy_classic'], '$buddyboss global aliases the theme object' );

// The module constants always exist (defined by Buddy Classic Extras, or false
// without it), and say whether the module is active.
d_assert( defined( 'BUDDYBOSS_PICS_ENABLED' ) && defined( 'BUDDYBOSS_PICS_SLUG' ), 'Photos constants defined with or without the plugin' );
d_assert( defined( 'BUDDYBOSS_WALL_ENABLED' ) && buddy_classic_extras_active( 'wall' ) === constant( 'BUDDYBOSS_WALL_ENABLED' ), 'BUDDYBOSS_WALL_ENABLED matches whether the Wall is active' );
d_assert( defined( 'BUDDYBOSS_PICS_ENABLED' ) && buddy_classic_extras_active( 'photos' ) === constant( 'BUDDYBOSS_PICS_ENABLED' ), 'BUDDYBOSS_PICS_ENABLED matches whether Photos is active' );
d_assert( buddy_classic()->is_active( 'wall' ) === buddy_classic_extras_active( 'wall' ), 'buddy_classic()->is_active( \'wall\' ) follows the plugin' );

// BuddyBoss 3.x and 4.x helpers a child theme's functions.php may call.
d_assert( buddyboss_is_plugin_active( 'buddypress/bp-loader.php' ) === buddy_classic_is_plugin_active( 'buddypress/bp-loader.php' ), 'buddyboss_is_plugin_active() wraps the new function' );
d_assert( buddyboss_is_login_page() === buddy_classic_is_login_page(), 'buddyboss_is_login_page() wraps the new function' );
d_assert( buddyboss_get_fontstack( 'boss_body_font_family' ) === buddy_classic_get_fontstack( 'buddy_classic_body_font_family' ), 'buddyboss_get_fontstack() reads the old font setting under its new name' );
d_assert( 'a <b>b</b>' === buddyboss_sanitize_text( 'a <b>b</b><script>x</script>' ), 'buddyboss_sanitize_text() still sanitizes as before (allowed HTML kept, scripts removed)' );
d_assert( in_array( 'buddyboss_sanitize_text', $d_deprecated, true ), 'buddyboss_sanitize_text() is reported as deprecated' );

// BuddyBoss 4.x: the featured image sizes and their filter.
add_filter(
	'buddyboss_post_featured_image_size',
	function ( $sizes ) {
		$sizes['full'] = 'Full';
		return $sizes;
	}
);
$d_sizes = buddyboss_post_featured_image_sizes();
d_assert( array( 'large', 'medium', 'thumbnail', 'full' ) === array_keys( $d_sizes ), 'buddyboss_post_featured_image_sizes() returns 4.x\'s sizes through its filter' );
d_assert( in_array( 'buddyboss_post_featured_image_size', $d_deprecated, true ), 'its filter is reported as deprecated' );

// BuddyBoss 4.x: the child theme's pluggable buddyboss_dequeue_styles() runs where 4.x hooked it.
d_assert( 20 === has_action( 'wp_enqueue_scripts', 'buddy_classic_legacy_dequeue_styles' ), 'the child theme\'s buddyboss_dequeue_styles() is hooked at priority 20' );
buddy_classic_legacy_dequeue_styles();
d_assert( 1 === ( $GLOBALS['child_dequeue_styles_ran'] ?? 0 ), 'the child theme\'s buddyboss_dequeue_styles() runs' );

// Old style and script handles are aliases of the new ones.
wp_register_style( 'buddy_classic_wp_frontend', 'https://example.org/wordpress.css', array(), '1' );
wp_register_script( 'buddy_classic_main', 'https://example.org/buddy-classic.js', array(), '1', false );
buddy_classic_register_legacy_handles();
d_assert( wp_style_is( 'buddyboss-wp-frontend', 'registered' ) && array( 'buddy_classic_wp_frontend' ) === wp_styles()->registered['buddyboss-wp-frontend']->deps, 'buddyboss-wp-frontend loads buddy_classic_wp_frontend' );
d_assert( wp_script_is( 'buddyboss-main', 'registered' ) && array( 'buddy_classic_main' ) === wp_scripts()->registered['buddyboss-main']->deps, 'buddyboss-main loads buddy_classic_main' );
d_assert( ! wp_style_is( 'buddyboss-bp-frontend', 'registered' ) || wp_style_is( 'buddy_classic_bp_frontend', 'registered' ), 'no alias for a handle the theme did not register' );

// @phpstan-ignore if.alwaysFalse ($d_failures is filled by d_assert() through a global.)
if ( $d_failures ) {
	WP_CLI::error( sprintf( 'Back-compat tests: %d passed, %d failed.', $d_passes, count( $d_failures ) ) );
}
WP_CLI::success( sprintf( 'Back-compat tests: %d passed.', $d_passes ) );
