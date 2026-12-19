<?php
/**
 * Integration test: who runs Slides beside the Buddy Extras of this site, and
 * that the theme keeps out of it when that plugin does, or when it cannot be
 * told. Changes nothing but the theme's own note that it took Slides over,
 * which is put back.
 *
 * Run through tests/integration/run.sh, as it is and with
 * --skip-plugins=buddy-extras. test-slides.php has the theme's side.
 *
 * @package Buddy_Classic
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Test script run by wp eval-file, not theme code.

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( 1 );
}

$o_failed = 0;
$o_passed = 0;
$o_check  = static function ( $condition, $message ) use ( &$o_failed, &$o_passed ) {
	if ( $condition ) {
		++$o_passed;
	} else {
		++$o_failed;
		WP_CLI::warning( 'FAIL: ' . $message );
	}
};

$o_owner  = buddy_classic_slides_owner();
$o_loaded = defined( 'BUDDY_EXTRAS_VERSION' );
$o_has    = function_exists( 'buddy_extras_slides_init' );
WP_CLI::log( 'Owner: ' . $o_owner . ( $o_loaded ? ', Buddy Extras is loaded and has ' . ( $o_has ? '' : 'no ' ) . 'Slides.' : ', Buddy Extras is not loaded.' ) );

if ( $o_has ) {
	$o_check( 'plugin' === $o_owner, 'a Buddy Extras with Slides runs them' );
	$o_settings = get_option( 'bc_extras_settings', array( 'slides' => true ) );
	$o_check( ! empty( $o_settings['slides'] ) === buddy_classic_slides_active(), 'its switch counts' );
} elseif ( $o_loaded ) {
	$o_check( 'theme' === $o_owner, 'beside a Buddy Extras without Slides the theme runs them' );
} else {
	$o_check( ( buddy_classic_extras_switched_on() ? 'none' : 'theme' ) === $o_owner, 'active but not loaded: it cannot be told' );
}

if ( 'theme' !== $o_owner ) {
	$o_check( false === has_action( 'save_post_buddy_classic_slides', 'buddy_classic_slides_save_meta' ), 'the theme has no meta boxes' );
	$o_check( false === has_action( 'wp_enqueue_scripts', 'buddy_classic_slides_register_assets' ), 'and no assets' );
	$o_check( ! shortcode_exists( 'buddy_classic_slides' ), 'and no shortcode of its own' );
	$o_check( ! buddy_classic_slides_on_this_page(), 'and no slideshow' );

	$o_result = '';
	foreach ( ( new Buddy_Classic_Migration( true ) )->run() as $o_row ) {
		$o_check( 'slides' === $o_row['step'] || ( ! in_array( $o_row['step'], array( 'post_type', 'image_sizes' ), true ) && 'buddy_classic_slides' !== $o_row['to'] ), 'the migration leaves Slides alone: ' . $o_row['step'] );
		$o_result = 'slides' === $o_row['step'] ? $o_row['result'] : $o_result;
	}
	$o_check( 0 === strpos( $o_result, 'plugin' === $o_owner ? 'left to' : 'skipped' ), 'and says so: ' . $o_result );
}

if ( 'plugin' === $o_owner ) {
	// The theme ran Slides for a while and copied the switch; the plugin is back.
	$o_mods  = get_option( 'theme_mods_' . get_stylesheet(), null );
	$o_owned = get_option( 'buddy_classic_slides_owned', null );
	$o_note  = array(
		'switch'     => false,
		'stylesheet' => get_stylesheet(),
	);

	set_theme_mod( 'buddy_classic_slides', false );
	update_option( 'buddy_classic_slides_owned', $o_note );
	Buddy_Classic_Migration::maybe_run();
	$o_check( false === get_option( 'buddy_classic_slides_owned' ) && ! array_key_exists( 'buddy_classic_slides', (array) get_theme_mods() ), 'the plugin is back: the copied switch is let go' );

	set_theme_mod( 'buddy_classic_slides', true );
	update_option( 'buddy_classic_slides_owned', $o_note );
	Buddy_Classic_Migration::maybe_run();
	$o_check( true === get_theme_mod( 'buddy_classic_slides' ), 'one the owner changed stays' );

	if ( null === $o_mods ) {
		delete_option( 'theme_mods_' . get_stylesheet() );
	} else {
		update_option( 'theme_mods_' . get_stylesheet(), $o_mods );
	}
	if ( null !== $o_owned ) {
		update_option( 'buddy_classic_slides_owned', $o_owned );
	}
}

if ( $o_failed ) {
	WP_CLI::error( $o_failed . ' assertions failed.' );
}
WP_CLI::success( $o_passed . ' assertions passed.' );
