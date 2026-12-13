<?php
/**
 * WP-CLI commands for Buddy Classic.
 *
 * @package Buddy_Classic
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages Buddy Classic.
 */
class Buddy_Classic_CLI {

	/**
	 * Copies settings and content from BuddyBoss 3.x or 4.x into Buddy Classic.
	 *
	 * Copies old options, theme mods (from every BuddyBoss 3.x or 4.x theme or
	 * child theme found), menu locations and widgets to their Buddy Classic
	 * names, and appends BuddyBoss 4.x's Custom CSS to Additional CSS. BuddyBoss
	 * 4.x settings Buddy Classic has no equivalent for are listed as
	 * "no equivalent" and left where they are. Old
	 * values are never deleted and values already set in Buddy Classic are never
	 * overwritten. Safe to run more than once. Runs automatically when the theme
	 * is activated; Buddy Classic (or a child of it) must be the active theme.
	 *
	 * The Wall, Photos and Slides data is migrated by the Buddy Classic Extras
	 * plugin: `wp buddy-classic-extras migrate`.
	 *
	 * ## OPTIONS
	 *
	 * [--dry-run]
	 * : Report what would be migrated without changing anything.
	 *
	 * [--all]
	 * : Also list keys that were missing or already set.
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - csv
	 *   - yaml
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     # See what would be copied.
	 *     $ wp buddy-classic migrate --dry-run
	 *
	 *     # Run the migration.
	 *     $ wp buddy-classic migrate
	 *
	 * @when after_wp_load
	 *
	 * @param array $args       Positional arguments (unused).
	 * @param array $assoc_args Associative arguments.
	 */
	public function migrate( $args, $assoc_args ) {
		$dry_run   = (bool) \WP_CLI\Utils\get_flag_value( $assoc_args, 'dry-run', false );
		$show_all  = (bool) \WP_CLI\Utils\get_flag_value( $assoc_args, 'all', false );
		$format    = \WP_CLI\Utils\get_flag_value( $assoc_args, 'format', 'table' );
		$migration = new Buddy_Classic_Migration( $dry_run );
		$rows      = $migration->run();

		$changes = array_values( array_filter( $rows, array( $migration, 'is_change' ) ) );
		$shown   = $show_all ? $rows : array_values(
			array_filter(
				$rows,
				static function ( $row ) use ( $migration ) {
					return $migration->is_change( $row ) || 'no equivalent' === $row['result'];
				}
			)
		);

		if ( ! empty( $shown ) ) {
			\WP_CLI\Utils\format_items( $format, $shown, array( 'step', 'from', 'to', 'result', 'count' ) );
		}

		if ( 'table' !== $format ) {
			return;
		}

		$items = array_sum( wp_list_pluck( $changes, 'count' ) );
		if ( $dry_run ) {
			WP_CLI::success( sprintf( 'Dry run: %d change(s) would be made (%d item(s)). Nothing was changed.', count( $changes ), $items ) );
		} elseif ( empty( $changes ) ) {
			WP_CLI::success( 'Nothing to migrate.' );
		} else {
			WP_CLI::success( sprintf( 'Migrated: %d change(s) (%d item(s)).', count( $changes ), $items ) );
		}
	}
}
