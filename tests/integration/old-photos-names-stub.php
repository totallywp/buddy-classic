<?php
/**
 * Loaded with `wp --require` before WordPress, with Buddy Extras and Buddy
 * Media skipped: declares Photos under Buddy Extras' old names only, as Buddy
 * Extras up to 1.6.0 did while it ran Photos itself. For test-photos-names.php.
 *
 * @package Buddy_Classic
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Test stub, not theme code.

if ( ! class_exists( 'WP_CLI' ) ) {
	exit( 1 );
}

/**
 * The stub's component.
 *
 * @return object
 */
function bc_test_old_photos() {
	static $component = null;
	if ( null === $component ) {
		$component = new stdClass();
	}
	return $component;
}

/**
 * Buddy Extras' old name of the component (null while photos are off).
 *
 * @return object|null
 */
function buddy_extras_photos() {
	return empty( $GLOBALS['bc_test_photos_off'] ) ? bc_test_old_photos() : null;
}

/**
 * Buddy Extras' old name of the Photos tab slug.
 *
 * @return string
 */
function buddy_extras_photos_slug() {
	return 'old-pictures';
}

/**
 * Buddy Extras' old name of the global photos page check.
 *
 * @return bool
 */
function buddy_extras_photos_is_global_page() {
	return ! empty( $GLOBALS['bc_test_photos_page'] ) && is_page( $GLOBALS['bc_test_photos_page'] );
}
