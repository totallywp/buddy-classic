<?php
/**
 * Loaded with `wp --require` before WordPress: this process runs as on a site
 * where Buddy Extras is not active, so the theme runs Slides. Nothing stored
 * changes: the plugin is taken out of the list of active plugins as it is
 * read, both the option and the stored list that
 * buddy_classic_extras_switched_on() looks at (WP-CLI's --skip-plugins only
 * does the first, and then the theme rightly does nothing).
 *
 * The automatic migration does not run in such a process: it would write that
 * the theme took Slides over to a site where the plugin still runs them.
 *
 * @package Buddy_Classic
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Test helper, not theme code.

if ( ! class_exists( 'WP_CLI' ) ) {
	exit( 1 );
}

/**
 * Takes Buddy Extras out of a list of plugin files.
 *
 * @param mixed $plugins Plugin files.
 * @return mixed
 */
function bc_test_drop_buddy_extras( $plugins ) {
	if ( ! is_array( $plugins ) ) {
		return $plugins;
	}

	return array_values(
		array_filter(
			$plugins,
			static function ( $file ) {
				return ! in_array( basename( (string) $file ), array( 'buddy-extras.php', 'buddy-classic-extras.php' ), true );
			}
		)
	);
}

WP_CLI::add_wp_hook( 'option_active_plugins', 'bc_test_drop_buddy_extras' );
WP_CLI::add_wp_hook(
	'alloptions',
	static function ( $options ) {
		if ( is_array( $options ) && isset( $options['active_plugins'] ) ) {
			$options['active_plugins'] = maybe_serialize( bc_test_drop_buddy_extras( maybe_unserialize( $options['active_plugins'] ) ) );
		}
		return $options;
	}
);
WP_CLI::add_wp_hook(
	'after_setup_theme',
	static function () {
		remove_action( 'init', array( 'Buddy_Classic_Migration', 'maybe_run' ), 20 );
	},
	99
);
