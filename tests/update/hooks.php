<?php
/**
 * WP-CLI --require file for tests/update/run.sh (not shipped).
 *
 * Loaded before WordPress. For this WP-CLI process only:
 * - UPDATE_TEST_URL: the test server the updater reads instead of GitHub;
 * - UPDATE_TEST_SLUG: a scratch copy of the theme that runs instead of the
 *   active theme, so its updater (not the git checkout's) is the one tested.
 *
 * The site's options are not changed: visitors keep seeing the active theme.
 *
 * @package Buddy_Classic
 */

$buddy_classic_test_url  = (string) getenv( 'UPDATE_TEST_URL' );
$buddy_classic_test_slug = (string) getenv( 'UPDATE_TEST_SLUG' );

if ( '' !== $buddy_classic_test_url ) {
	WP_CLI::add_wp_hook(
		'buddy_classic_update_base_url',
		static function () use ( $buddy_classic_test_url ) {
			return $buddy_classic_test_url;
		}
	);
}

if ( '' !== $buddy_classic_test_slug ) {
	$buddy_classic_test_theme = static function () use ( $buddy_classic_test_slug ) {
		return $buddy_classic_test_slug;
	};
	WP_CLI::add_wp_hook( 'template', $buddy_classic_test_theme );
	WP_CLI::add_wp_hook( 'stylesheet', $buddy_classic_test_theme );
}
