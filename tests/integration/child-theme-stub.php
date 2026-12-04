<?php
/**
 * Loaded with `wp --require` before WordPress, so it acts like a child theme's
 * functions.php that still uses the BuddyBoss 3.x names: it overrides a
 * pluggable function under its old name and hooks old actions and filters.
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
