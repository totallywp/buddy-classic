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
 * @return string         Current template
 */
function buddy_classic_get_current_template( $echo = false ) {
	if ( ! isset( $GLOBALS['buddy_classic_current_template'] ) ) {
		return false;
	}

	if ( $echo ) {
		echo $GLOBALS['buddy_classic_current_template'];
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
 * Lists all hooked functions
 *
 * @param  string $tag Will list only functions specific to this tag
 */
function buddy_classic_list_hooked_functions( $tag = false ) {
	global $wp_filter;

	if ( $tag ) {
		$hook[ $tag ] = $wp_filter[ $tag ];

		if ( ! is_array( $hook[ $tag ] ) ) {
			trigger_error( "Nothing found for '$tag' hook", E_USER_WARNING );

			return;
		}
	} else {
		$hook = $wp_filter;
		ksort( $hook );
	}

	echo '<pre>';

	foreach ( $hook as $tag => $priority ) {
		echo "<br />&gt;&gt;&gt;&gt;&gt;\t<strong>$tag</strong><br />";

		ksort( $priority );

		foreach ( $priority as $priority => $function ) {
			echo $priority;

			foreach ( $function as $name => $properties ) {
				echo "\t$name<br />";
			}
		}
	}

	echo '</pre>';

	return;
}

/**
 * Add to debug log
 */
function buddy_classic_log( $msg ) {
	if ( ! BUDDY_CLASSIC_DEBUG ) {
		return false;
	}

	global $buddy_classic_debug_log;

	$buddy_classic_debug_log .= ' <li> <pre>' . print_r( $msg, true ) . '</pre> </li>';
}

/**
 * Prints the debug log
 */
function buddy_classic_dump_log() {
	if ( ! BUDDY_CLASSIC_DEBUG ) {
		return false;
	}

	return;

	global $buddy_classic_debug_log;

	?>
	<style type="text/css">
	.buddy_classic_debug {
	clear: both;
	font: 16px Consolas, monospace;
	padding: 20px;
	background: #101011;
	color: #f9f9ff;
	}
	.buddy_classic_debug ul {
	list-style: none;
	}
	.buddy_classic_debug li {
	margin: 6px 0;
	}
	</style>
	<div class="clearfix buddy_classic_debug">
	<h2>DEBUG LOG</h2>
	<pre><code>
		<ul><?php echo $buddy_classic_debug_log?></ul>
	</code></pre>
	</div>
	<?php
}

/**
 * Determine if we're on a local host or live/production
 *
 * @return boolean
 */
function buddy_classic_is_dev() {
	return (bool) stristr( home_url(), 'buddyboss.comd' );
}

/**
 * Force all user meta last activity to be updated
 */
function buddy_classic_update_all_user_meta() {
	global $wpdb;

	// Get all users
	$user_sql = 'SELECT ID from wp_users WHERE user_status = 0';

	$users = $wpdb->get_results( $user_sql, ARRAY_A );

	foreach ( $users as $user ) {
		// Get current time
		$current_time = bp_core_current_time();

		// bp_update_user_meta( $user['ID'], 'last_activity', $current_time );
	}
}
?>