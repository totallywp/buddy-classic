<?php
/**
 * To view theme functions, navigate to /inc/theme-functions.php
 *
 * @package Buddy_Classic
 * @since BuddyBoss 3.0
 */

$buddy_classic_init_file = get_template_directory() . '/inc/init.php';

if ( ! file_exists( $buddy_classic_init_file ) ) {
	$buddy_classic_err_msg = sprintf(
		/* translators: %s: full path of the missing file, e.g. /var/www/wp-content/themes/buddy-classic/inc/init.php. */
		__( 'Buddy Classic cannot find the starter file, which should be at %s.', 'buddy-classic' ),
		$buddy_classic_init_file
	);

	wp_die( esc_html( $buddy_classic_err_msg ) );
}

require_once $buddy_classic_init_file;
