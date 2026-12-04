<?php

/**
 * BuddyPress - Activity Stream File Loader (Single Item)
 *
 * This template is used by activity-loop.php and AJAX functions to show
 * each activity.
 *
 * @package BuddyPress
 * @subpackage Buddy_Classic
 */

if ( buddy_classic_extras_active( 'wall' ) ) :

	// With the Wall of Buddy Classic Extras on: Like buttons and the likes list.
	locate_template( array( 'buddypress/activity/entry-wall.php' ), true, false );

else :

	// If the Wall isn't enabled, load the default entry.php
	locate_template( array( 'buddypress/activity/entry-default.php' ), true, false );

endif;
