<?php
/**
 * Buddy Extras' names of the slideshow, for child themes, while the theme runs
 * Slides. Loaded only by buddy_classic_slides_declare_old_names()
 * (inc/deprecated.php), which says why nothing else may load it.
 *
 * @package Buddy_Classic
 * @since 1.4.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- The plugin's names, kept for child themes.

if ( ! defined( 'BUDDY_EXTRAS_SLIDES_POST_TYPE' ) ) {
	define( 'BUDDY_EXTRAS_SLIDES_POST_TYPE', BUDDY_CLASSIC_SLIDES_POST_TYPE );
}
if ( ! defined( 'BUDDY_EXTRAS_SLIDES_IMAGE_SIZE' ) ) {
	define( 'BUDDY_EXTRAS_SLIDES_IMAGE_SIZE', BUDDY_CLASSIC_SLIDES_IMAGE_SIZE );
}

if ( ! function_exists( 'buddy_extras_slides' ) ) {
	/**
	 * Deprecated, use buddy_classic_slides().
	 *
	 * @since 1.4.0
	 * @deprecated 1.4.0
	 */
	function buddy_extras_slides() {
		buddy_classic_slides_old_name_used( __FUNCTION__ );
		buddy_classic_slides();
	}
}

if ( ! function_exists( 'bc_extras_slides' ) ) {
	/**
	 * Deprecated, use buddy_classic_slides().
	 *
	 * @since 1.4.0
	 * @deprecated 1.4.0
	 */
	function bc_extras_slides() {
		buddy_classic_slides_old_name_used( __FUNCTION__ );
		buddy_classic_slides();
	}
}
