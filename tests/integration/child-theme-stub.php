<?php
/**
 * Loaded with `wp --require` before WordPress, so it acts like a child theme's
 * functions.php that still uses the BuddyBoss 3.x and 4.x names: it overrides
 * pluggable functions under their old names and hooks old actions and filters.
 *
 * @package Buddy_Classic
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Simulates a BuddyBoss 3.x child theme.

/**
 * Old-style pluggable override.
 */
function buddyboss_entry_meta() {
	echo 'CHILD-ENTRY-META';
}

/**
 * BuddyBoss 4.x pluggable override (4.2.5+), which the parent theme hooked.
 */
function buddyboss_dequeue_styles() {
	$GLOBALS['child_dequeue_styles_ran'] = ( $GLOBALS['child_dequeue_styles_ran'] ?? 0 ) + 1;
}
