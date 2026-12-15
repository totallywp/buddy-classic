<?php
/**
 * Integration test for the BP Legacy template pack notice (inc/admin.php).
 *
 * While BuddyPress uses another template pack, the Dashboard, Themes and
 * Appearance > Buddy Classic screens warn users who can change BuddyPress's
 * settings, with a link to Settings > BuddyPress > Options. Other screens,
 * other users and the BP Legacy pack get no notice.
 *
 * Run through tests/integration/run.sh. Changes the pack through the
 * bp_get_theme_package_id filter only: nothing is stored.
 *
 * @package Buddy_Classic
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Test script run by wp eval-file, not theme code.

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( 1 );
}

if ( ! function_exists( 'bp_get_theme_package_id' ) ) {
	WP_CLI::error( 'BuddyPress is not active.' );
}

require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php';
require_once ABSPATH . 'wp-admin/includes/screen.php';

// wp eval-file runs this file inside a function: make the shared state real globals.
global $p_failures, $p_passes, $p_pack;

$p_failures = array();
$p_passes   = 0;
$p_pack     = 'legacy';

/**
 * Records an assertion.
 *
 * @param bool   $condition Assertion.
 * @param string $message   What is being checked.
 */
function p_assert( $condition, $message ) {
	global $p_failures, $p_passes;
	if ( $condition ) {
		++$p_passes;
	} else {
		$p_failures[] = $message;
		WP_CLI::warning( 'FAIL: ' . $message );
	}
}

/**
 * The notice as the current user sees it on a screen, with a template pack.
 *
 * @param string $screen Screen id.
 * @param string $pack   Template pack id bp_get_theme_package_id() answers.
 * @return string HTML.
 */
function p_notice( $screen, $pack ) {
	global $p_pack;
	$p_pack = $pack;
	set_current_screen( $screen );
	ob_start();
	buddy_classic_template_pack_notice();
	return (string) ob_get_clean();
}

$p_filter = function () {
	return $GLOBALS['p_pack'];
};
add_filter( 'bp_get_theme_package_id', $p_filter, 99 );

$p_admin  = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
		'fields' => 'ID',
	)
);
$p_member = get_users(
	array(
		'role__not_in' => array( 'administrator', 'editor' ),
		'number'       => 1,
		'fields'       => 'ID',
	)
);

try {
	p_assert( false !== has_action( 'admin_notices', 'buddy_classic_template_pack_notice' ), 'the notice is hooked to admin_notices' );

	wp_set_current_user( $p_admin ? (int) $p_admin[0] : 1 );

	foreach ( array( 'dashboard', 'themes', BUDDY_CLASSIC_ADMIN_PAGE_HOOK ) as $p_screen ) {
		$p_html = p_notice( $p_screen, 'nouveau' );
		p_assert( false !== strpos( $p_html, 'buddy-classic-template-pack-notice' ), "with BP Nouveau, an administrator sees the notice on $p_screen" );
		p_assert( false !== strpos( $p_html, esc_url( bp_get_admin_url( add_query_arg( 'page', 'bp-settings', 'admin.php' ) ) ) ), "the notice on $p_screen links to the BuddyPress options" );
		p_assert( false === strpos( $p_html, 'is-dismissible' ) && false === strpos( $p_html, 'Dismiss' ), "the notice on $p_screen cannot be dismissed" );
	}

	p_assert( '' === p_notice( 'dashboard', 'legacy' ), 'with BP Legacy there is no notice' );
	p_assert( '' === p_notice( 'edit-post', 'nouveau' ), 'other screens get no notice' );
	p_assert( '' !== p_notice( 'dashboard', 'some-custom-pack' ), 'any pack other than BP Legacy gets the notice' );

	if ( $p_member && ! user_can( (int) $p_member[0], 'manage_options' ) ) {
		wp_set_current_user( (int) $p_member[0] );
		p_assert( '' === p_notice( 'dashboard', 'nouveau' ), 'a user who cannot change the BuddyPress options sees no notice' );
	} else {
		WP_CLI::warning( 'No member without manage_options on the site: that case was skipped.' );
	}
} finally {
	remove_filter( 'bp_get_theme_package_id', $p_filter, 99 );
	wp_set_current_user( 0 );
}

// @phpstan-ignore if.alwaysFalse ($p_failures is filled by p_assert() through a global.)
if ( $p_failures ) {
	WP_CLI::error( sprintf( 'Template pack tests: %d passed, %d failed.', $p_passes, count( $p_failures ) ) );
}
WP_CLI::success( sprintf( 'Template pack tests: %d passed.', $p_passes ) );
