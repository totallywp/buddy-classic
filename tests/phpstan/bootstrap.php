<?php
/**
 * PHPStan bootstrap: constants that are defined at runtime inside functions or
 * methods, which PHPStan cannot discover by scanning. Analysis only; this file
 * is never loaded by WordPress and does not ship (tests/ is in .distignore).
 *
 * Their values are declared as dynamic in phpstan.neon.dist (dynamicConstantNames),
 * so PHPStan does not assume the placeholder values below.
 *
 * @package Buddy_Classic
 */

// Theme constants, defined in Buddy_Classic_Theme::globals() and, for the modules
// of Buddy Classic Extras, by that plugin or in buddy_classic_define_legacy_aliases()
// (inc/deprecated.php) from a loop PHPStan cannot evaluate.
define( 'BUDDY_CLASSIC_DEBUG', false );
define( 'BUDDY_CLASSIC_WALL_ENABLED', false );
define( 'BUDDY_CLASSIC_PICS_ENABLED', false );
define( 'BUDDY_CLASSIC_PICS_SLUG', 'pictures' );

// BuddyPress constants, defined in BuddyPress::constants() and bp_core_set_avatar_constants().
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- BuddyPress's own constants, declared for analysis only.
define( 'BP_PLUGIN_URL', '' );
define( 'BP_AVATAR_THUMB_WIDTH', 50 );
define( 'BP_AVATAR_THUMB_HEIGHT', 50 );
define( 'BP_AVATAR_FULL_WIDTH', 150 );
define( 'BP_AVATAR_FULL_HEIGHT', 150 );
// phpcs:enable
