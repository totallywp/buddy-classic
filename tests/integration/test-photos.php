<?php
/**
 * Integration test: the theme finds Photos through the functions of the plugin
 * that runs them (mediakit_bp_photos() and the others), and gives child themes
 * the old constants and globals from that.
 *
 * Run through tests/integration/run.sh twice: as the site is, and with
 * --skip-plugins=communitykit-for-buddypress.
 *
 * Changes nothing stored but a page it creates for the photos page
 * and deletes again.
 *
 * @package Buddy_Classic
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Test script run by wp eval-file, not theme code.

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( 1 );
}

$p_failed = 0;
$p_passed = 0;
$p_check  = static function ( $condition, $message ) use ( &$p_failed, &$p_passed ) {
	if ( $condition ) {
		++$p_passed;
	} else {
		++$p_failed;
		WP_CLI::warning( 'FAIL: ' . $message );
	}
};

$p_component = function_exists( 'mediakit_bp_photos' ) ? mediakit_bp_photos() : null;
$p_slug      = function_exists( 'mediakit_bp_photos_slug' ) ? mediakit_bp_photos_slug() : '';

if ( null === $p_component ) {
	WP_CLI::error( 'Photos are off: activate the plugin that runs Photos, with Photos on.' );
}

$p_check( true === buddy_classic_extras_active( 'photos' ), 'buddy_classic_extras_active( \'photos\' ) says Photos are on' );
$p_check( buddy_classic_extras_photos_component() === $p_component, 'the component is the plugin\'s' );
$p_check( '' !== $p_slug && buddy_classic_extras_photos_slug() === $p_slug, 'the Photos tab slug is the plugin\'s (' . $p_slug . ')' );

// The old constants and globals, as the theme would define them.
$p_constants = buddy_classic_legacy_module_constants();
$p_check( true === $p_constants['BUDDYBOSS_PICS_ENABLED'] && true === $p_constants['BUDDY_CLASSIC_PICS_ENABLED'], 'the theme\'s BUDDYBOSS_PICS_ENABLED would be true' );
$p_check( $p_slug === $p_constants['BUDDYBOSS_PICS_SLUG'] && $p_slug === $p_constants['BUDDY_CLASSIC_PICS_SLUG'], 'the theme\'s BUDDYBOSS_PICS_SLUG would be the slug' );
$p_check( buddy_classic_extras_active( 'wall' ) === $p_constants['BUDDYBOSS_WALL_ENABLED'], 'the theme\'s BUDDYBOSS_WALL_ENABLED follows the Wall' );
$p_check( defined( 'BUDDYBOSS_PICS_ENABLED' ) && true === constant( 'BUDDYBOSS_PICS_ENABLED' ), 'BUDDYBOSS_PICS_ENABLED is true in this process' );
$p_globals = buddy_classic_legacy_module_globals();
$p_check( isset( $p_globals['buddyboss_pics'], $p_globals['buddy_classic_pics'] ) && $p_component === $p_globals['buddyboss_pics'] && $p_component === $p_globals['buddy_classic_pics'], 'the theme\'s $buddyboss_pics would be the component' );
$p_check( isset( $GLOBALS['buddyboss_pics'] ) && $p_component === $GLOBALS['buddyboss_pics'], '$buddyboss_pics is the component in this process' );
if ( function_exists( 'communitykit_wall' ) && null !== communitykit_wall() ) {
	$p_check( isset( $GLOBALS['buddyboss_wall'], $GLOBALS['buddy_classic_wall'] ) && communitykit_wall() === $GLOBALS['buddyboss_wall'] && communitykit_wall() === $GLOBALS['buddy_classic_wall'], '$buddyboss_wall is the Wall' );
} else {
	$p_check( ! isset( $p_globals['buddyboss_wall'] ) && false === $p_constants['BUDDYBOSS_WALL_ENABLED'], 'no Wall: no $buddyboss_wall, BUDDYBOSS_WALL_ENABLED false' );
}

// The global photos page.
$p_page = wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'bc-test photos page',
	)
);
add_filter(
	'option_mediakit_bp_settings',
	static function ( $value ) use ( $p_page ) {
		$value                = is_array( $value ) ? $value : array();
		$value['photos_page'] = $p_page;
		return $value;
	}
);

// A query of the front end: BuddyPress reads the requested address, which a
// WP-CLI process does not have.
$p_server = array_intersect_key( $_SERVER, array_flip( array( 'HTTP_HOST', 'REQUEST_URI' ) ) );
$p_home   = wp_parse_url( home_url() );
$_SERVER['HTTP_HOST']   = $p_home['host'] . ( isset( $p_home['port'] ) ? ':' . $p_home['port'] : '' );
$_SERVER['REQUEST_URI'] = (string) wp_parse_url( (string) get_permalink( $p_page ), PHP_URL_PATH );

$GLOBALS['wp_query']->query( array( 'page_id' => $p_page ) );
$p_check( true === buddy_classic_extras_photos_is_global_page(), 'the global photos page is told' );
$p_check( true === buddy_classic_extras_is_photos_screen(), 'the post form shows on the global photos page' );

$GLOBALS['wp_query']->query( array( 'page_id' => (int) get_option( 'page_on_front' ) ) );
$p_check( false === buddy_classic_extras_photos_is_global_page(), 'another page is not the photos page' );
wp_delete_post( $p_page, true );
wp_reset_query();
unset( $_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI'] );
$_SERVER = array_merge( $_SERVER, $p_server );

// A member's Photos tab.
$p_bp        = $GLOBALS['bp']; // BuddyPress, read as mixed: its properties are magic.
$p_displayed = $p_bp->displayed_user;
$p_current   = $p_bp->current_component;
$p_bp->displayed_user    = (object) array( 'id' => 1 );
$p_bp->current_component = $p_slug;
$p_check( true === buddy_classic_extras_is_photos_screen(), 'the post form shows on a member\'s Photos tab' );
$p_bp->current_component = 'activity';
$p_check( false === buddy_classic_extras_is_photos_screen(), 'a member\'s Activity tab is not a Photos screen' );
$p_bp->displayed_user    = $p_displayed;
$p_bp->current_component = $p_current;

// Never declared in WP-CLI (see buddy_classic_wall_declare_old_names()).
if ( ! defined( 'COMMUNITYKIT_VERSION' ) ) {
	buddy_classic_wall_declare_old_names();
	$p_check( ! function_exists( 'wall_add_likes_comments' ), 'wall_add_likes_comments() is not declared in WP-CLI' );
}

if ( $p_failed ) {
	WP_CLI::error( $p_failed . ' assertions failed.' );
}
WP_CLI::success( $p_passed . ' assertions passed.' );
