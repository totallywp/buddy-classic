<?php
/**
 * @package WordPress
 * @subpackage Buddy_Classic
 * @since BuddyBoss 2.0
 */


// Back-compat for child themes written for BuddyBoss 3.x. Loaded first: see the file header.
require_once __DIR__ . '/deprecated.php';

/**
 * Theme version. Keep equal to "Version" in style.css; also used to bust the
 * browser cache of the theme's own scripts and styles.
 */
define( 'BUDDY_CLASSIC_VERSION', '1.4.0' );

// Buddy Extras (Wall, Photos) and who runs Slides: read by the theme options.
require_once __DIR__ . '/extras.php';

// Slides, the homepage slideshow, unless Buddy Extras runs them.
require_once __DIR__ . '/slides/slides-functions.php';

// Updates from GitHub releases.
require_once __DIR__ . '/class-buddy-classic-updater.php';
Buddy_Classic_Updater::init();

require_once __DIR__ . '/class-buddy-classic-theme.php';

$GLOBALS['buddy_classic'] = new Buddy_Classic_Theme();
buddy_classic_define_legacy_aliases();

function buddy_classic() {
	return $GLOBALS['buddy_classic'];
}
