<?php
/**
 * The homepage slideshow.
 *
 * The slides and the slideshow come from the Buddy Classic Extras plugin;
 * without it, or with its Slides module off, nothing is shown. The theme
 * styles the slideshow (css/wordpress.css and the Customizer).
 *
 * @package WordPress
 * @subpackage Buddy_Classic
 * @since BuddyBoss 3.1
 */

if ( function_exists( 'bc_extras_slides' ) ) {
	bc_extras_slides();
}
