<?php
/**
 * Registers the BuddyPress profile login widget.
 *
 * @package WordPress
 * @subpackage Buddy_Classic
 * @since 3.0
 */

require_once __DIR__ . '/class-buddy-classic-login-widget.php';

/**
 * Registers the login widget.
 */
function buddy_classic_register_login_widget() {
	register_widget( 'buddy_classic_login_widget' );
}
add_action( 'widgets_init', 'buddy_classic_register_login_widget' );
