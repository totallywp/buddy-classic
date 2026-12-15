<?php
/**
 * Integration test for an empty Left Sidebar (sidebar-left.php).
 *
 * The column stays. While it has no widgets, users who can change widgets
 * see a line naming the widget area and a link to the Widgets screen;
 * members and visitors see nothing in it, as in the other sidebars.
 *
 * Run through tests/integration/run.sh. Empties the widget area through the
 * sidebars_widgets filter only: nothing is stored.
 *
 * @package Buddy_Classic
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Test script run by wp eval-file, not theme code.

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( 1 );
}

// wp eval-file runs this file inside a function: make the shared state real globals.
global $s_failures, $s_passes;

$s_failures = array();
$s_passes   = 0;

/**
 * Records an assertion.
 *
 * @param bool   $condition Assertion.
 * @param string $message   What is being checked.
 */
function s_assert( $condition, $message ) {
	global $s_failures, $s_passes;
	if ( $condition ) {
		++$s_passes;
	} else {
		$s_failures[] = $message;
		WP_CLI::warning( 'FAIL: ' . $message );
	}
}

/**
 * The Left Sidebar as the current user sees it.
 *
 * @return string HTML.
 */
function s_left_sidebar() {
	ob_start();
	load_template( get_template_directory() . '/sidebar-left.php', false );
	return (string) ob_get_clean();
}

$s_empty = function ( $widgets ) {
	$widgets['sidebar-left'] = array();
	return $widgets;
};
add_filter( 'sidebars_widgets', $s_empty, 99 );

$s_admin  = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
		'fields' => 'ID',
	)
);
$s_member = get_users(
	array(
		'role__not_in' => array( 'administrator', 'editor' ),
		'number'       => 1,
		'fields'       => 'ID',
	)
);

try {
	wp_set_current_user( 0 );
	$s_html = s_left_sidebar();
	s_assert( false !== strpos( $s_html, 'id="secondary"' ), 'the empty column is still printed for a visitor' );
	s_assert( false === strpos( $s_html, 'widget-error' ) && false === strpos( $s_html, 'widgets.php' ), 'a visitor sees no message and no link to wp-admin' );

	if ( $s_member && ! user_can( (int) $s_member[0], 'edit_theme_options' ) ) {
		wp_set_current_user( (int) $s_member[0] );
		$s_html = s_left_sidebar();
		s_assert( false === strpos( $s_html, 'widget-error' ) && false === strpos( $s_html, 'widgets.php' ), 'a member sees no message and no link to wp-admin' );
	} else {
		WP_CLI::warning( 'No member without edit_theme_options on the site: that case was skipped.' );
	}

	wp_set_current_user( $s_admin ? (int) $s_admin[0] : 1 );
	$s_html = s_left_sidebar();
	s_assert( false !== strpos( $s_html, esc_url( admin_url( 'widgets.php' ) ) ), 'an administrator gets the link to the Widgets screen' );
	s_assert( false !== strpos( $s_html, esc_html( $GLOBALS['wp_registered_sidebars']['sidebar-left']['name'] ) ), 'the message names the widget area as the Widgets screen does' );
	s_assert( false === strpos( $s_html, 'log in' ), 'the old "Please log in and" text is gone' );
} finally {
	remove_filter( 'sidebars_widgets', $s_empty, 99 );
	wp_set_current_user( 0 );
}

// @phpstan-ignore if.alwaysFalse ($s_failures is filled by s_assert() through a global.)
if ( $s_failures ) {
	WP_CLI::error( sprintf( 'Sidebar tests: %d passed, %d failed.', $s_passes, count( $s_failures ) ) );
}
WP_CLI::success( sprintf( 'Sidebar tests: %d passed.', $s_passes ) );
