<?php
/**
 * Buddy Classic Child: functions.
 *
 * Buddy Classic's own functions.php is loaded after this file. Functions it
 * wraps in function_exists() (for example buddy_classic_entry_meta()) can be
 * replaced by defining them here.
 *
 * @package Buddy_Classic_Child
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the child theme's translations from its languages/ folder.
 */
function buddy_classic_child_setup() {
	load_child_theme_textdomain( 'buddy-classic-child', get_stylesheet_directory() . '/languages' );
}
add_action( 'after_setup_theme', 'buddy_classic_child_setup' );

/**
 * Loads the child theme's style.css after Buddy Classic's stylesheets.
 *
 * Buddy Classic loads its stylesheets at the default priority, the selected
 * style's own stylesheet at 30 and the Customizer colours at 40.
 */
function buddy_classic_child_styles() {
	wp_enqueue_style(
		'buddy-classic-child',
		get_stylesheet_uri(),
		array( 'buddy_classic_wp_frontend' ),
		wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'buddy_classic_child_styles', 50 );

/*
 * Your own functions go below.
 */
