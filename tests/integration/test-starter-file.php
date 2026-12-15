<?php
/**
 * Integration test for the "cannot find the starter file" message
 * (functions.php).
 *
 * When inc/init.php is missing, the theme stops with a message that gives
 * the real path where the file should be. The test points the theme
 * directory at a folder without the file through the template_directory
 * filter and catches wp_die(): no file is moved and nothing is stored.
 *
 * Run through tests/integration/run.sh.
 *
 * @package Buddy_Classic
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Test script run by wp eval-file, not theme code.

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( 1 );
}

$f_dir = trailingslashit( get_temp_dir() ) . 'buddy-classic-no-starter-' . wp_generate_password( 8, false );

$f_template = function () use ( $f_dir ) {
	return $f_dir;
};
$f_handler  = function () {
	return function ( $message ) {
		throw new RuntimeException( esc_html( is_string( $message ) ? $message : '' ) );
	};
};

add_filter( 'template_directory', $f_template, 99 );
add_filter( 'wp_die_handler', $f_handler, 99 );

$f_message = null;
try {
	require dirname( __DIR__, 2 ) . '/functions.php';
} catch ( RuntimeException $e ) {
	$f_message = $e->getMessage();
} finally {
	remove_filter( 'template_directory', $f_template, 99 );
	remove_filter( 'wp_die_handler', $f_handler, 99 );
}

$f_expected = esc_html( $f_dir . '/inc/init.php' );

if ( null === $f_message ) {
	WP_CLI::error( 'Starter file test: the theme did not stop when inc/init.php was missing.' );
}
if ( false === strpos( $f_message, $f_expected ) ) {
	WP_CLI::error( sprintf( 'Starter file test: the message does not give the real path %s: %s', $f_expected, $f_message ) );
}
if ( false !== strpos( $f_message, '*wp root*' ) ) {
	WP_CLI::error( 'Starter file test: the message still has the *wp root* placeholder.' );
}
WP_CLI::success( 'Starter file test: 3 passed.' );
