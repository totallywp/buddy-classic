<?php
/**
 * Integration test for Slides while the theme runs them: the post type and its
 * boxes, the switch, the migration and --revert-slides, the slideshow's markup
 * and shortcodes, and that none of Buddy Extras' names is declared here.
 *
 * Run through tests/integration/run.sh with
 * --require=without-buddy-extras.php. Makes its own slides and pictures and
 * deletes them; every option and theme mod it touches is put back.
 *
 * @package Buddy_Classic
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Test script run by wp eval-file, not theme code.

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( 1 );
}

global $s_failures, $s_passes, $s_saved, $s_posts, $s_files, $wpdb;
$s_failures = array();
$s_passes   = 0;
$s_posts    = array();

/**
 * Records an assertion.
 *
 * @param mixed  $expected Expected value.
 * @param mixed  $actual   Actual value.
 * @param string $message  What is being checked.
 */
function s_equals( $expected, $actual, $message ) {
	global $s_failures, $s_passes;
	if ( $expected === $actual ) {
		++$s_passes;
		return;
	}
	$s_failures[] = $message;
	WP_CLI::warning( 'FAIL: ' . $message . ' (expected ' . wp_json_encode( $expected ) . ', got ' . wp_json_encode( $actual ) . ')' );
}

/**
 * Results of the migration's rows of one step, joined.
 *
 * @param array  $rows Report rows.
 * @param string $step Step.
 * @param string $from Source, or '' for any.
 * @return string
 */
function s_result( $rows, $step, $from = '' ) {
	$found = array();
	foreach ( $rows as $row ) {
		if ( $step === $row['step'] && ( '' === $from || $from === $row['from'] ) ) {
			$found[] = $row['result'];
		}
	}

	return implode( ',', $found );
}

/**
 * Makes a post of this test.
 *
 * @param array $args For wp_insert_post().
 * @return int
 */
function s_post( $args ) {
	global $s_posts;
	$id        = (int) wp_insert_post( $args );
	$s_posts[] = $id;

	return $id;
}

$s_names = array( 'bc_extras_settings', 'bc_extras_migrated_slide_ids', 'buddy_classic_migrated_slide_ids', 'buddy_classic_slides', 'buddy_classic_slides_owned', 'theme_switched', 'theme_mods_bc-test-child', 'buddy_classic_db_version', 'buddy_classic_migration_log', 'theme_mods_' . get_stylesheet() );
$s_saved = array();
foreach ( $s_names as $s_name ) {
	$s_saved[ $s_name ] = get_option( $s_name, null );
}

/**
 * Puts everything back, whatever happened.
 */
function s_restore() {
	global $s_saved, $s_posts;
	foreach ( $s_posts as $id ) {
		wp_delete_post( $id, true );
	}
	$s_posts = array();
	foreach ( $s_saved as $name => $value ) {
		if ( null === $value ) {
			delete_option( $name );
		} else {
			update_option( $name, $value );
		}
	}
}
register_shutdown_function( 's_restore' );

// Slides of BuddyBoss 3.x that are really on this site: the migration of this
// test would rename them.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One look at the test site.
if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s", 'buddyboss_slides' ) ) ) {
	WP_CLI::error( 'This site has buddyboss_slides posts of its own; the test would rename them.' );
}

WP_CLI::log( '1. The theme runs Slides' );
s_equals( 'theme', buddy_classic_slides_owner(), 'without Buddy Extras the theme owns Slides' );
foreach ( array( 'buddy_extras_slides', 'bc_extras_slides', 'buddy_extras_slides_init', 'bc_extras_slides_init' ) as $s_function ) {
	s_equals( false, function_exists( $s_function ), $s_function . '() is not declared in WP-CLI' );
}
do_action( 'template_redirect' );
$s_declared = array_merge( get_defined_functions()['user'], array_map( 'strtolower', array_keys( get_defined_constants( true )['user'] ) ) );
foreach ( $s_declared as $s_function ) {
	if ( 0 === strpos( $s_function, 'buddy_extras_' ) || 0 === strpos( $s_function, 'bc_extras_' ) ) {
		$s_file = function_exists( $s_function ) ? (string) ( new ReflectionFunction( $s_function ) )->getFileName() : '';
		s_equals( false, 0 === strpos( $s_file, get_template_directory() . '/' ), $s_function . ' is not the theme\'s' );
	}
}
s_equals( false, defined( 'BUDDY_EXTRAS_SLIDES_IMAGE_SIZE' ), 'the constants neither, also after template_redirect in WP-CLI' );

WP_CLI::log( '2. The switch' );
delete_option( 'buddy_classic_slides' );
delete_option( 'bc_extras_settings' );
s_equals( true, buddy_classic_slides_active(), 'on by default' );
update_option( 'bc_extras_settings', array( 'slides' => false ) );
s_equals( false, buddy_classic_slides_active(), 'until it is set, what the plugin\'s switch said' );
update_option( 'buddy_classic_slides', '1' );
s_equals( true, buddy_classic_slides_active(), 'the theme\'s own setting wins' );
s_equals( true, buddy_classic_customizer_slides_active(), 'the slide colour and font follow it' );
s_equals( false, buddy_classic_extras_active( 'slides' ), 'and the plugin has no slides' );
update_option( 'buddy_classic_slides', '' );
unregister_post_type( 'buddy_classic_slides' );
buddy_classic_slides_init();
s_equals( false, post_type_exists( 'buddy_classic_slides' ), 'off: no post type, so no menu' );
update_option( 'buddy_classic_slides', '1' );
buddy_classic_slides_init();

WP_CLI::log( '3. The post type and its boxes' );
$s_type = get_post_type_object( 'buddy_classic_slides' );
s_equals( true, $s_type instanceof WP_Post_Type, 'post type buddy_classic_slides registered' );
s_equals( array( false, true, false, 'post' ), array( $s_type->public, $s_type->show_ui, $s_type->publicly_queryable, $s_type->capability_type ), 'in the admin only, edited like posts' );
s_equals( array( true, true, false ), array( post_type_supports( 'buddy_classic_slides', 'title' ), post_type_supports( 'buddy_classic_slides', 'thumbnail' ), post_type_supports( 'buddy_classic_slides', 'editor' ) ), 'title and picture, no editor' );
$s_sizes = wp_get_additional_image_sizes();
s_equals(
	array(
		'width'  => 1040,
		'height' => 400,
		'crop'   => true,
	),
	$s_sizes['buddy_classic_slides'] ?? null,
	'image size'
);

$s_admin = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
		'fields' => 'ID',
	)
);
wp_set_current_user( (int) $s_admin[0] );
$s_slide = s_post(
	array(
		'post_type'   => 'buddy_classic_slides',
		'post_status' => 'publish',
		'post_title'  => 'BC test slide',
	)
);
$_POST   = wp_slash(
	array(
		'_subtitle' => 'It\'s <b>text</b>',
		'_text'     => 'Go',
		'_url'      => 'https://example.com/a?b=1&c=2',
	)
);
wp_update_post( array( 'ID' => $s_slide ) );
s_equals( '', get_post_meta( $s_slide, '_subtitle', true ), 'nothing is saved without the nonce' );
$_POST['buddy_classic_slide_nonce'] = wp_create_nonce( 'buddy_classic_save_slide' );
wp_update_post( array( 'ID' => $s_slide ) );
s_equals( array( 'It\'s text', 'Go', 'https://example.com/a?b=1&c=2' ), array( get_post_meta( $s_slide, '_subtitle', true ), get_post_meta( $s_slide, '_text', true ), get_post_meta( $s_slide, '_url', true ) ), 'the boxes save the keys the plugin saved' );
$_POST['_text'] = '';
wp_update_post( array( 'ID' => $s_slide ) );
s_equals( false, metadata_exists( 'post', $s_slide, '_text' ), 'an emptied field is removed' );
$_POST = array();
update_post_meta( $s_slide, '_text', 'Go' );
ob_start();
buddy_classic_slides_subtitle_box( get_post( $s_slide ) );
buddy_classic_slides_learnmore_box( get_post( $s_slide ) );
$s_boxes = (string) ob_get_clean();
s_equals( 3, substr_count( $s_boxes, 'name="_subtitle"' ) + substr_count( $s_boxes, 'name="_text"' ) + substr_count( $s_boxes, 'name="_url"' ), 'the boxes have the three fields' );

WP_CLI::log( '4. The migration' );
$s_old = s_post(
	array(
		'post_type'   => 'buddyboss_slides',
		'post_status' => 'publish',
		'post_title'  => 'BC test old slide',
	)
);
$s_pic = s_post(
	array(
		'post_type'   => 'attachment',
		'post_status' => 'inherit',
		'post_title'  => 'BC test picture',
	)
);
$s_meta = array(
	'file'  => 'bc\\test.jpg',
	'sizes' => array( 'buddyboss_slides' => array( 'file' => 'bc-test-1040x400.jpg' ) ),
);
update_post_meta( $s_pic, '_wp_attachment_metadata', wp_slash( $s_meta ) );
delete_option( 'buddy_classic_migrated_slide_ids' );
delete_option( 'buddy_classic_slides_owned' );
delete_option( 'buddy_classic_slides' );
$s_plugin = array(
	'slides' => false,
	'wall'   => true,
);
update_option( 'bc_extras_settings', $s_plugin );
update_option( 'bc_extras_migrated_slide_ids', array( $s_slide ), false );

$s_rows = ( new Buddy_Classic_Migration( true ) )->run();
s_equals( 'would rename', s_result( $s_rows, 'post_type' ), 'a dry run says what it would do' );
s_equals( array( 'buddyboss_slides', false, true ), array( get_post_type( $s_old ), get_option( 'buddy_classic_slides_owned' ), null === get_option( 'buddy_classic_slides', null ) ), 'and changes nothing' );

Buddy_Classic_Migration::maybe_run();
s_equals( '', get_option( 'buddy_classic_slides', 'unset' ), 'taking over copies the plugin\'s switch' );
s_equals( $s_plugin, get_option( 'bc_extras_settings' ), 'the plugin\'s settings stay as they are' );
s_equals( 'buddy_classic_slides', get_post_type( $s_old ), 'the old slide has the current post type' );
s_equals( array( $s_old ), get_option( 'buddy_classic_migrated_slide_ids' ), 'its id is recorded' );
$s_new = get_post_meta( $s_pic, '_wp_attachment_metadata', true );
s_equals( array( $s_meta['file'], $s_meta['sizes']['buddyboss_slides'], $s_meta['sizes']['buddyboss_slides'] ), array( $s_new['file'], $s_new['sizes']['buddy_classic_slides'] ?? null, $s_new['sizes']['buddyboss_slides'] ?? null ), 'its picture has the size under both names' );
s_equals( Buddy_Classic_Migration::DB_VERSION, (int) get_option( 'buddy_classic_db_version' ), 'data version stored' );

update_option( 'buddy_classic_slides', '1' );
$s_rows = ( new Buddy_Classic_Migration() )->run();
s_equals( array( 'exists', 'nothing to rename', 'nothing to copy' ), array( s_result( $s_rows, 'option', 'bc_extras_settings[slides]' ), s_result( $s_rows, 'post_type' ), s_result( $s_rows, 'image_sizes' ) ), 'a second run has nothing to do' );
s_equals( '1', get_option( 'buddy_classic_slides' ), 'and leaves the setting the owner changed' );

WP_CLI::log( '5. Reverting' );
$s_rows = ( new Buddy_Classic_Migration( true ) )->revert_slides();
s_equals( array( 'would revert', 2, 'buddy_classic_slides' ), array( $s_rows[0]['result'], $s_rows[0]['count'], get_post_type( $s_old ) ), 'a dry run counts what either option recorded' );
$s_later = s_post(
	array(
		'post_type'   => 'buddy_classic_slides',
		'post_status' => 'publish',
		'post_title'  => 'BC test later slide',
	)
);
( new Buddy_Classic_Migration() )->revert_slides();
s_equals( array( 'buddyboss_slides', 'buddyboss_slides', 'buddy_classic_slides' ), array( get_post_type( $s_old ), get_post_type( $s_slide ), get_post_type( $s_later ) ), 'recorded slides go back, a later one stays' );
s_equals( array( false, array( $s_slide ) ), array( get_option( 'buddy_classic_migrated_slide_ids' ), get_option( 'bc_extras_migrated_slide_ids' ) ), 'the theme\'s record goes, the plugin\'s stays' );
$s_rows = ( new Buddy_Classic_Migration() )->revert_slides();
s_equals( 'nothing to revert', $s_rows[0]['result'], 'twice does no harm' );
( new Buddy_Classic_Migration() )->run();
s_equals( array( 'buddy_classic_slides', 'buddy_classic_slides' ), array( get_post_type( $s_old ), get_post_type( $s_slide ) ), 'and the migration takes them again' );

WP_CLI::log( '6. A preview of the theme renames nothing' );
// @phpstan-ignore argument.type (the WordPress stubs narrow $post_type to 'page'|'post'; any post type is valid.)
set_post_type( $s_old, 'buddyboss_slides' );
add_filter(
	'alloptions',
	static function ( $options ) {
		if ( ! empty( $GLOBALS['s_preview'] ) ) {
			$options['template'] = 'buddyboss-3.1.3';
		}
		return $options;
	}
);
// What a preview does: the stored theme is another one, WordPress is told this one.
add_filter(
	'template',
	static function ( $template ) {
		return empty( $GLOBALS['s_preview'] ) ? $template : 'buddy-classic';
	}
);
$GLOBALS['s_preview'] = true;
$s_rows               = ( new Buddy_Classic_Migration() )->run();
$GLOBALS['s_preview'] = false;
s_equals( array( 'skipped (this theme is not the active theme)', 'buddyboss_slides' ), array( s_result( $s_rows, 'slides' ), get_post_type( $s_old ) ), 'skipped while another theme is the active one' );

WP_CLI::log( '7. A change of child theme leaves the switch alone' );
$s_theme             = get_stylesheet();
$GLOBALS['s_active'] = $s_theme;
$GLOBALS['s_shown']  = $s_theme;
// The stored theme ($s_active) and the one WordPress is told ($s_shown): the
// same for a theme that is active, another one while it is only previewed.
add_filter(
	'alloptions',
	static function ( $options ) {
		// Always, not only for the child theme: update_option() keeps what
		// this returns in the cache.
		$options['stylesheet'] = $GLOBALS['s_active'];
		return $options;
	}
);
add_filter(
	'pre_option_stylesheet',
	static function () {
		return $GLOBALS['s_shown'];
	}
);
$s_parent_mods = get_option( 'theme_mods_' . $s_theme );
$s_plain       = array( 'buddy_classic_logo' => 'https://example.org/x.png' );
foreach ( array(
	'on'     => true,
	'off'    => false,
	'absent' => null,
) as $s_about => $s_stored ) {
	foreach ( array(
		'never set' => null,
		'on'        => '1',
		'off'       => '',
	) as $s_set => $s_value ) {
		$s_case = 'plugin\'s switch ' . $s_about . ', theme\'s ' . $s_set . ': ';
		$s_on   = null === $s_value ? false !== $s_stored : '1' === $s_value;
		delete_option( 'buddy_classic_slides' );
		delete_option( 'buddy_classic_slides_owned' );
		delete_option( 'theme_switched' );
		update_option( 'theme_mods_bc-test-child', $s_plain );
		update_option( 'bc_extras_settings', null === $s_stored ? array( 'wall' => true ) : array( 'slides' => $s_stored ) );

		// Only previewed, and the theme has not taken Slides over yet.
		$GLOBALS['s_shown'] = 'bc-test-child';
		Buddy_Classic_Migration::maybe_run();
		s_equals( array( null, null, $s_plain ), array( get_option( 'buddy_classic_slides', null ), get_option( 'buddy_classic_slides_owned', null ), get_option( 'theme_mods_bc-test-child' ) ), $s_case . 'a preview of a child theme writes nothing' );
		$GLOBALS['s_shown'] = $s_theme;

		Buddy_Classic_Migration::maybe_run();
		s_equals( array( 'switch' => $s_stored ), get_option( 'buddy_classic_slides_owned' ), $s_case . 'taken over by the active theme' );
		if ( null !== $s_value ) {
			update_option( 'buddy_classic_slides', $s_value );
		}
		s_equals( $s_on, buddy_classic_slides_active(), $s_case . 'before the change' );

		$GLOBALS['s_active'] = 'bc-test-child';
		$GLOBALS['s_shown']  = 'bc-test-child';
		Buddy_Classic_Migration::run_on_switch();
		Buddy_Classic_Migration::maybe_run();
		s_equals( array( 'bc-test-child', $s_on ), array( get_stylesheet(), buddy_classic_slides_active() ), $s_case . 'the same with a child theme' );
		s_equals( $s_plain, get_option( 'theme_mods_bc-test-child' ), $s_case . 'nothing is written to the child theme\'s own settings' );

		// Changed while the child theme is active.
		update_option( 'buddy_classic_slides', $s_on ? '' : '1' );
		$GLOBALS['s_active'] = $s_theme;
		$GLOBALS['s_shown']  = $s_theme;
		Buddy_Classic_Migration::run_on_switch();
		s_equals( ! $s_on, buddy_classic_slides_active(), $s_case . 'what was chosen there holds with the parent theme' );
	}
}
s_equals( $s_parent_mods, get_option( 'theme_mods_' . $s_theme ), 'nor to the parent theme\'s' );
s_equals( array( '', '', '1', '1' ), array_map( 'buddy_classic_slides_sanitize_switch', array( false, 'false', true, '1' ) ), 'the switch is stored as text, so that off is stored too' );
update_option( 'bc_extras_settings', $s_plugin );
update_option( 'buddy_classic_slides', '1' );

WP_CLI::log( '8. The slideshow' );
( new Buddy_Classic_Migration() )->run();
$GLOBALS['wp_query']->is_home = true;
buddy_classic_slides_register_assets();
$s_html = do_shortcode( '[buddy_extras_slides]' );
foreach ( array( '<div class="slides-container">', '<div id="fwslider">', '<div class="slider_container">', '<h4 class="title">BC test slide</h4>', '<p class="description">It&#039;s text</p>', '<p class="readmore"><a href="https://example.com/a?b=1&#038;c=2" target="_blank" rel="noopener">Go</a></p>', '<div class="timers"></div>', '<div class="slidePrev"><span></span></div>', '<div class="slideNext"><span></span></div>' ) as $s_part ) {
	s_equals( true, false !== strpos( $s_html, $s_part ), 'the markup has ' . $s_part );
}
s_equals( array( true, true, true ), array( wp_style_is( 'buddy_classic_slides' ), wp_style_is( 'buddy_classic_extras' ), wp_script_is( 'buddy_classic_slider' ) ), 'it brings its styles and script' );
foreach ( array( 'bc_extras_slides', 'buddy_classic_slides' ) as $s_shortcode ) {
	s_equals( true, shortcode_exists( $s_shortcode ) && false !== strpos( do_shortcode( '[' . $s_shortcode . ']' ), '<!-- Buddy Classic: the slideshow is already on this page' ), $s_shortcode . ' works, once per page' );
}
add_filter(
	'buddy_extras_slides_options',
	static function ( $options ) {
		$options['pause'] = 3000;
		return $options;
	}
);
add_filter( 'deprecated_hook_trigger_error', '__return_false' );
s_equals( 3000, buddy_classic_slides_options()['pause'], 'a child theme\'s filter from the plugin\'s time still sets the timing' );

s_restore();
if ( count( $GLOBALS['s_failures'] ) ) {
	WP_CLI::error( count( $s_failures ) . ' of ' . ( $s_passes + count( $s_failures ) ) . ' assertions failed.' );
}
WP_CLI::success( $s_passes . ' assertions passed.' );
