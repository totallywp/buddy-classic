<?php
/**
 * The template helper of BuddyBoss 3.x's Wall, for child themes, when no
 * plugin declared it. Loaded only by buddy_classic_wall_declare_old_names()
 * (inc/deprecated.php), which says why nothing else may load it.
 *
 * @package Buddy_Classic
 * @since 1.4.2
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- BuddyBoss 3.x's name, kept for child themes.

if ( ! function_exists( 'wall_add_likes_comments' ) ) {
	/**
	 * Deprecated, use buddy_extras_wall_likes(). Prints who likes the current
	 * activity item; nothing while the Wall is off.
	 *
	 * @since 1.4.2
	 * @deprecated 1.0.0
	 */
	function wall_add_likes_comments() {
		_deprecated_function( __FUNCTION__, '1.0.0', 'buddy_extras_wall_likes' );
		if ( function_exists( 'buddy_extras_wall_likes' ) ) {
			buddy_extras_wall_likes();
		}
	}
}

// phpcs:enable
