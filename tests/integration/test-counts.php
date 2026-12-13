<?php
/**
 * Integration test for the counts in the directory tabs.
 *
 * BuddyPress formats most counts before it returns them ("1,011"). The
 * directory templates must print them without a fatal error on PHP 8 and
 * without reading them as 1.
 *
 * Run through tests/integration/run.sh.
 *
 * @package Buddy_Classic
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Test script run by wp eval-file, not theme code.

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( 1 );
}

// wp eval-file runs this file inside a function: make the shared state real globals.
global $c_failures, $c_passes;

$c_failures = array();
$c_passes   = 0;

/**
 * Records an assertion.
 *
 * @param bool   $condition Assertion.
 * @param string $message   What is being checked.
 */
function c_assert( $condition, $message ) {
	global $c_failures, $c_passes;
	if ( $condition ) {
		++$c_passes;
	} else {
		$c_failures[] = $message;
		WP_CLI::warning( 'FAIL: ' . $message );
	}
}

// The helper.
c_assert( 1011 === buddy_classic_count( '1,011' ), 'buddy_classic_count() reads "1,011" as 1011' );
c_assert( 1011 === buddy_classic_count( '1.011' ), 'buddy_classic_count() reads "1.011" as 1011' );
c_assert( 1234567 === buddy_classic_count( "1\u{a0}234\u{a0}567" ), 'buddy_classic_count() reads a count with non-breaking spaces' );
c_assert( 7 === buddy_classic_count( 7 ), 'buddy_classic_count() keeps a number' );
c_assert( 0 === buddy_classic_count( '' ), 'buddy_classic_count() reads an empty count as 0' );

/**
 * Renders a BuddyPress template part of the theme and reports any error
 * raised in the theme's files.
 *
 * @param string $part Template part, such as 'members/index'.
 * @return array{0: string, 1: string} The output, and the first error or ''.
 */
function c_render( $part ) {
	$error = '';
	// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- Turns warnings into a test failure.
	set_error_handler(
		function ( $errno, $errstr, $file, $line ) use ( &$error ) {
			if ( '' === $error && false !== strpos( (string) $file, get_template_directory() ) ) {
				$error = $errstr . ' in ' . basename( (string) $file ) . ':' . $line;
			}
			return true;
		}
	);
	ob_start();
	try {
		bp_get_template_part( $part );
	} catch ( \Throwable $e ) {
		$error = get_class( $e ) . ': ' . $e->getMessage();
	}
	$html = (string) ob_get_clean();
	restore_error_handler();
	return array( $html, $error );
}

// Every count a directory tab shows, formatted as BuddyPress formats 1,011.
$c_formatted = function () {
	return '1,011';
};
$c_filters   = array(
	'bp_get_total_member_count',
	'bp_get_total_friend_count',
	'bp_get_total_group_count',
	'bp_get_total_group_count_for_user',
	'bp_get_total_favorite_count_for_user',
	'bp_get_total_mention_count_for_user',
	'bp_get_total_blog_count',
	'bp_get_total_blog_count_for_user',
);
foreach ( $c_filters as $c_filter ) {
	add_filter( $c_filter, $c_formatted, 99 );
}

$c_user = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
		'fields' => 'ID',
	)
);
wp_set_current_user( $c_user ? (int) $c_user[0] : 1 );

$c_parts = array( 'members/index', 'activity/index' );
if ( bp_is_active( 'groups' ) ) {
	$c_parts[] = 'groups/index';
}
foreach ( $c_parts as $c_part ) {
	list( $c_html, $c_error ) = c_render( $c_part );
	c_assert( '' === $c_error, "$c_part renders a count of 1,011 without an error" . ( $c_error ? " ($c_error)" : '' ) );
	c_assert( false !== strpos( $c_html, number_format_i18n( 1011 ) ), "$c_part shows the count as " . number_format_i18n( 1011 ) );
}

foreach ( $c_filters as $c_filter ) {
	remove_filter( $c_filter, $c_formatted, 99 );
}
wp_set_current_user( 0 );

// @phpstan-ignore if.alwaysFalse ($c_failures is filled by c_assert() through a global.)
if ( $c_failures ) {
	WP_CLI::error( sprintf( 'Count tests: %d passed, %d failed.', $c_passes, count( $c_failures ) ) );
}
WP_CLI::success( sprintf( 'Count tests: %d passed.', $c_passes ) );
