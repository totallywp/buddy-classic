<?php
/**
 * DEBUG Functions
 *
 * @since BuddyBoss 2.0
 */

/**
 * Get the current template
 *
 * @param  boolean $echo  Print the current template
 * @return string|false|void Current template file name
 */
function buddy_classic_get_current_template( $echo = false ) {
	if ( ! isset( $GLOBALS['buddy_classic_current_template'] ) ) {
		return false;
	}

	if ( $echo ) {
		echo esc_html( $GLOBALS['buddy_classic_current_template'] );
	} else {
		return $GLOBALS['buddy_classic_current_template'];
	}
}

/**
 * Store the template file that will be called
 */
function buddy_classic_var_template_include( $t ) {
	$GLOBALS['buddy_classic_current_template'] = basename( $t );

	return $t;
}
add_filter( 'template_include', 'buddy_classic_var_template_include', 1000 );

/**
 * Add to debug log
 *
 * Only collects messages in the $buddy_classic_debug_log global when
 * BUDDY_CLASSIC_DEBUG is true; nothing is printed or written to disk.
 *
 * @param mixed $msg Message or value to record.
 * @return false|void
 */
function buddy_classic_log( $msg ) {
	if ( ! BUDDY_CLASSIC_DEBUG ) {
		return false;
	}

	global $buddy_classic_debug_log;

	if ( ! is_array( $buddy_classic_debug_log ) ) {
		$buddy_classic_debug_log = array();
	}

	$buddy_classic_debug_log[] = $msg;
}
