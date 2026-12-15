<?php
/**
 * Integration test for the header extras (Customizer > Buddy Classic >
 * Header and Logo) and the login logo size.
 *
 * - The banner, the sign-up button and the phone logo are off by default and
 *   print nothing until turned on.
 * - The sign-up button shows to logged-out visitors only while registration
 *   is open, links to the registration page unless a link is set, and
 *   escapes its text.
 * - The banner needs an image, names its link for screen readers and drops
 *   unsafe links (the settings' sanitize callbacks).
 * - The login logo is at most 320 pixels wide and keeps its proportions.
 * - The corners of a navigation bar as wide as the page: the setting's
 *   default (the style's radius), its sanitizing, when the Customizer shows
 *   it, and the custom property it prints.
 * - The account menu's heading (the phone account panel) shows the name
 *   without core's "Howdy,".
 *
 * Run through tests/integration/run.sh. Restores every theme mod and option
 * it touches.
 *
 * @package Buddy_Classic
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Test script run by wp eval-file, not theme code.

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( 1 );
}

// wp eval-file runs this file inside a function: make the shared state real globals.
global $h_failures, $h_passes;

$h_failures = array();
$h_passes   = 0;

/**
 * Records an assertion.
 *
 * @param bool   $condition Assertion.
 * @param string $message   What is being checked.
 */
function h_assert( $condition, $message ) {
	global $h_failures, $h_passes;
	if ( $condition ) {
		++$h_passes;
	} else {
		$h_failures[] = $message;
		WP_CLI::warning( 'FAIL: ' . $message );
	}
}

/**
 * Output of a function.
 *
 * @param callable $callback Function.
 * @param mixed    ...$args  Arguments.
 * @return string
 */
function h_out( $callback, ...$args ) {
	ob_start();
	call_user_func_array( $callback, $args );
	return (string) ob_get_clean();
}

$h_mods  = array( 'buddy_classic_header_banner', 'buddy_classic_header_banner_image', 'buddy_classic_header_banner_link', 'buddy_classic_header_banner_alt', 'buddy_classic_header_cta', 'buddy_classic_header_cta_text', 'buddy_classic_header_cta_link', 'buddy_classic_logo_phone', 'buddy_classic_logo_phone_image', 'buddy_classic_logo', 'buddy_classic_nav_width', 'buddy_classic_nav_radius' );
$h_saved = array();
foreach ( $h_mods as $h_mod ) {
	$h_saved[ $h_mod ] = get_theme_mod( $h_mod, null );
	remove_theme_mod( $h_mod );
}
$h_saved_register = get_option( 'users_can_register', null );

/**
 * Opens or closes registration (BuddyPress reads WordPress's option on a single site).
 *
 * @param bool $open Open.
 */
function h_registration( $open ) {
	update_option( 'users_can_register', $open ? 1 : 0 );
}

wp_set_current_user( 0 );
h_registration( true );

try {
	// 1. Off by default.
	h_assert( '' === trim( h_out( 'buddy_classic_header_banner' ) ), 'the banner prints nothing by default' );
	h_assert( '' === trim( h_out( 'buddy_classic_header_cta', 'nav' ) ), 'the sign-up button prints nothing by default' );
	h_assert( false === strpos( h_out( 'buddy_classic_phone_site_title' ), '<img' ), 'the phone header shows the site title by default' );

	// 2. The banner.
	set_theme_mod( 'buddy_classic_header_banner', true );
	h_assert( '' === trim( h_out( 'buddy_classic_header_banner' ) ), 'the banner prints nothing without an image' );

	set_theme_mod( 'buddy_classic_header_banner_image', 'https://example.com/banner.png' );
	$h_html = h_out( 'buddy_classic_header_banner' );
	h_assert( false !== strpos( $h_html, 'class="buddy-classic-header-banner"' ) && false !== strpos( $h_html, 'src="https://example.com/banner.png"' ), 'the banner shows its image' );
	h_assert( false === strpos( $h_html, '<a ' ), 'a banner without a link is not a link' );
	h_assert( false !== strpos( $h_html, 'alt=""' ), 'a banner without a link or text is decorative (empty alt)' );

	set_theme_mod( 'buddy_classic_header_banner_link', 'https://example.com/shop/?a=1&b=2' );
	$h_html = h_out( 'buddy_classic_header_banner' );
	h_assert( false !== strpos( $h_html, 'href="https://example.com/shop/?a=1&#038;b=2"' ), 'the banner links to its link, escaped' );
	h_assert( false !== strpos( $h_html, 'alt="' . esc_attr( get_bloginfo( 'name', 'display' ) ) . '"' ), 'a linked banner without text is named after the site' );

	set_theme_mod( 'buddy_classic_header_banner_alt', 'Shop "now" <b>' );
	$h_html = h_out( 'buddy_classic_header_banner' );
	h_assert( false !== strpos( $h_html, 'alt="Shop &quot;now&quot; &lt;b&gt;"' ), 'the banner text is the alt text, escaped' );

	set_theme_mod( 'buddy_classic_header_banner', false );
	h_assert( '' === trim( h_out( 'buddy_classic_header_banner' ) ), 'the banner turned off prints nothing' );

	// 3. The sign-up button.
	set_theme_mod( 'buddy_classic_header_cta', true );
	$h_signup = function_exists( 'bp_get_signup_page' ) ? bp_get_signup_page() : wp_registration_url();
	$h_nav    = h_out( 'buddy_classic_header_cta', 'nav' );
	$h_phone  = h_out( 'buddy_classic_header_cta', 'phone' );
	h_assert( false !== strpos( $h_nav, 'buddy-classic-header-cta-nav' ) && false !== strpos( $h_phone, 'buddy-classic-header-cta-phone' ), 'the button prints its navigation bar and phone versions' );
	h_assert( false !== strpos( $h_nav, 'href="' . esc_url( $h_signup ) . '"' ), 'the button links to the registration page by default (' . $h_signup . ')' );
	h_assert( false !== strpos( $h_nav, '>' . esc_html( buddy_classic_header_cta_default_text() ) . '</a>' ), 'the button has its default text' );

	set_theme_mod( 'buddy_classic_header_cta_text', 'Join <em>us</em> & more' );
	set_theme_mod( 'buddy_classic_header_cta_link', 'https://example.com/join/' );
	$h_nav = h_out( 'buddy_classic_header_cta', 'nav' );
	h_assert( false !== strpos( $h_nav, '>Join &lt;em&gt;us&lt;/em&gt; &amp; more</a>' ), 'the button text is escaped' );
	h_assert( false !== strpos( $h_nav, 'href="https://example.com/join/"' ), 'the button uses its own link when set' );

	h_registration( false );
	h_assert( ! buddy_classic_header_cta_visible() && '' === trim( h_out( 'buddy_classic_header_cta', 'nav' ) ), 'the button is hidden while registration is closed' );
	h_registration( true );

	$h_admin = get_users(
		array(
			'role'   => 'administrator',
			'number' => 1,
			'fields' => 'ID',
		)
	);
	wp_set_current_user( $h_admin ? (int) $h_admin[0] : 1 );
	h_assert( ! buddy_classic_header_cta_visible() && '' === trim( h_out( 'buddy_classic_header_cta', 'phone' ) ), 'the button is hidden from logged-in members' );
	wp_set_current_user( 0 );

	set_theme_mod( 'buddy_classic_header_cta', false );
	h_assert( ! buddy_classic_header_cta_visible(), 'the button turned off is hidden' );

	// 4. The phone logo.
	set_theme_mod( 'buddy_classic_logo_phone', true );
	h_assert( false === strpos( h_out( 'buddy_classic_phone_site_title' ), '<img' ), 'the phone logo needs a logo: without one the site title stays' );
	set_theme_mod( 'buddy_classic_logo', 'https://example.com/logo.png' );
	$h_html = h_out( 'buddy_classic_phone_site_title' );
	h_assert( false !== strpos( $h_html, 'src="https://example.com/logo.png"' ) && false !== strpos( $h_html, 'alt="' . esc_attr( get_bloginfo( 'name', 'display' ) ) . '"' ), 'the phone header shows the logo, named after the site' );
	set_theme_mod( 'buddy_classic_logo_phone_image', 'https://example.com/logo-white.png' );
	h_assert( false !== strpos( h_out( 'buddy_classic_phone_site_title' ), 'src="https://example.com/logo-white.png"' ), 'the phone logo image is used when set' );
	set_theme_mod( 'buddy_classic_logo_phone', false );
	h_assert( false === strpos( h_out( 'buddy_classic_phone_site_title' ), '<img' ), 'the phone logo turned off shows the site title' );

	// 5. The settings' sanitize callbacks (as registered in the Customizer).
	require_once ABSPATH . 'wp-includes/class-wp-customize-manager.php';
	$h_manager = new WP_Customize_Manager();
	buddy_classic_customize_register( $h_manager );
	foreach ( array_slice( $h_mods, 0, 9 ) as $h_mod ) {
		h_assert( null !== $h_manager->get_setting( $h_mod ), "the Customizer has the setting $h_mod" );
	}
	h_assert( null !== $h_manager->get_section( 'buddy_classic_header_section' ), 'the Customizer has the Header section' );
	h_assert( '' === $h_manager->get_setting( 'buddy_classic_header_banner_link' )->sanitize( 'javascript:alert(1)' ), 'a javascript: banner link is dropped' );
	h_assert( '' === $h_manager->get_setting( 'buddy_classic_header_cta_link' )->sanitize( 'javascript:alert(1)' ), 'a javascript: button link is dropped' );
	h_assert( 'Hello' === $h_manager->get_setting( 'buddy_classic_header_cta_text' )->sanitize( '<script>x</script>Hello' ), 'tags are removed from the button text' );
	h_assert( empty( $h_manager->get_setting( 'buddy_classic_header_cta' )->sanitize( 'false' ) ), 'a switch saved as "false" is off' );
	h_assert( ! empty( $h_manager->get_setting( 'buddy_classic_header_banner' )->sanitize( '1' ) ), 'a switch saved as "1" is on' );
	foreach ( array( 'buddy_classic_header_banner', 'buddy_classic_header_cta', 'buddy_classic_logo_phone' ) as $h_mod ) {
		h_assert( empty( $h_manager->get_setting( $h_mod )->default ), "$h_mod is off by default" );
	}

	// 6. The login logo size.
	h_assert( array( 320, 114 ) === buddy_classic_login_logo_size( 700, 250 ), 'a 700 x 250 login logo shows at 320 x 114' );
	h_assert( array( 200, 80 ) === buddy_classic_login_logo_size( 200, 80 ), 'a small login logo keeps its size' );
	h_assert( array( 320, 87 ) === buddy_classic_login_logo_size( 320, 87 ), 'a 320 pixel wide login logo keeps its size' );
	set_theme_mod( 'buddy_classic_logo', 'https://example.com/no-such-logo.png' );
	$h_css = h_out( 'buddy_classic_custom_login_logo' );
	h_assert( false !== strpos( $h_css, 'width: 320px' ) && false !== strpos( $h_css, 'background-size: contain' ), 'the login logo CSS has the capped width and keeps the proportions' );
	h_assert( false === strpos( $h_css, 'min-width' ), 'the login logo CSS has no minimum width wider than the cap' );

	// 7. The corners of a navigation bar as wide as the page.
	$h_radius = $h_manager->get_setting( 'buddy_classic_nav_radius' );
	h_assert( null !== $h_radius && '' === $h_radius->default, 'the corner setting exists and defaults to the style\'s radius (empty)' );
	h_assert( 'postMessage' === $h_radius->transport && 'edit_theme_options' === $h_radius->capability, 'the corner setting previews live and needs edit_theme_options' );
	$h_choices = $h_manager->get_control( 'buddy_classic_nav_radius' )->choices;
	h_assert( isset( $h_choices[''], $h_choices['0'], $h_choices['8'] ), 'the corner choices offer the theme default, square and pixel sizes' );
	$h_cases = array(
		array( '', '' ),
		array( null, '' ),
		array( 'square', '0' ),
		array( 'Square', '0' ),
		array( '0', '0' ),
		array( 0, '0' ),
		array( '8', '8' ),
		array( 8, '8' ),
		array( '8px', '8' ),
		array( ' 12 ', '12' ),
		array( '99', '30' ),
		array( 99, '30' ),
		array( '-4', '' ),
		array( -4, '' ),
		array( '3.5', '' ),
		array( 'abc', '' ),
		array( '8; } body { display: none', '' ),
		array( true, '' ),
		array( array( 8 ), '' ),
	);
	foreach ( $h_cases as $h_case ) {
		h_assert( $h_case[1] === $h_radius->sanitize( $h_case[0] ), 'the corner setting sanitizes ' . wp_json_encode( $h_case[0] ) . ' to "' . $h_case[1] . '"' );
	}
	foreach ( array_keys( $h_choices ) as $h_choice ) {
		h_assert( (string) $h_choice === $h_radius->sanitize( (string) $h_choice ), "the corner choice \"$h_choice\" is kept" );
	}

	// Shown only for a bar as wide as the page.
	$h_control = $h_manager->get_control( 'buddy_classic_nav_radius' );
	remove_theme_mod( 'buddy_classic_nav_width' );
	h_assert( ! $h_control->active(), 'the corner setting is hidden for a full-width bar (the default)' );
	set_theme_mod( 'buddy_classic_nav_width', 'boxed' );
	h_assert( $h_control->active(), 'the corner setting shows for a bar as wide as the page' );
	h_assert( in_array( 'buddy-classic-nav-boxed', get_body_class(), true ), 'a bar as wide as the page adds its body class' );

	// The custom property: none by default (the stylesheets fall back to
	// the style's button radius), the number of pixels when set.
	remove_theme_mod( 'buddy_classic_nav_radius' );
	h_assert( false === strpos( buddy_classic_customizer_css(), '--buddy-classic-nav-radius' ), 'no corner property by default' );
	set_theme_mod( 'buddy_classic_nav_radius', '0' );
	h_assert( false !== strpos( buddy_classic_customizer_css(), '--buddy-classic-nav-radius: 0px;' ), 'square corners print 0px' );
	set_theme_mod( 'buddy_classic_nav_radius', '12' );
	h_assert( false !== strpos( buddy_classic_customizer_css(), '--buddy-classic-nav-radius: 12px;' ), '12 prints 12px' );
	set_theme_mod( 'buddy_classic_nav_radius', '12px; } body { display: none' );
	h_assert( false === strpos( buddy_classic_customizer_css(), '--buddy-classic-nav-radius' ), 'a stored value that is not a number prints nothing' );

	// The style's default radius is that of its buttons and tabs (3px in both).
	$h_default = (string) file_get_contents( get_template_directory() . '/css/wordpress.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a local theme file in a test.
	$h_classic = (string) file_get_contents( get_template_directory() . '/css/styles/classic-306/classic-306.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a local theme file in a test.
	h_assert( false !== strpos( $h_default, '--buddy-classic-button-radius: 3px;' ), 'the default style sets its button radius (3px)' );
	h_assert( false !== strpos( $h_classic, '--buddy-classic-button-radius: 3px;' ), 'the Classic (3.0) style sets its button radius (3px)' );
	// The account menu's heading (the top of the phone account panel) shows
	// the name, like the Toolbar itself, not core's "Howdy, name".
	$h_member = get_users(
		array(
			'number' => 1,
			'fields' => 'ID',
		)
	);
	wp_set_current_user( (int) $h_member[0] );
	if ( ! class_exists( 'WP_Admin_Bar' ) ) {
		require_once ABSPATH . 'wp-includes/class-wp-admin-bar.php';
	}
	$h_bar = new WP_Admin_Bar();
	wp_admin_bar_my_account_item( $h_bar );
	wp_admin_bar_my_account_menu( $h_bar );
	buddy_classic_replace_howdy( $h_bar );
	$h_info  = $h_bar->get_node( 'user-info' );
	$h_title = $h_info ? (string) $h_info->title : '';
	$h_name  = wp_get_current_user()->display_name;
	h_assert( false === stripos( $h_title, 'howdy' ), 'the account menu heading has no "Howdy,": ' . $h_title );
	h_assert( false !== strpos( $h_title, '<span class="display-name">' . esc_html( '' !== $h_name ? $h_name : wp_get_current_user()->user_login ) . '</span>' ), 'the account menu heading shows the name' );
	h_assert( false !== strpos( $h_title, 'username' ) && false !== strpos( $h_title, 'edit-profile' ), 'the heading keeps the username and Edit Profile' );
	wp_set_current_user( 0 );
} finally {
	foreach ( $h_saved as $h_mod => $h_value ) {
		if ( null === $h_value ) {
			remove_theme_mod( $h_mod );
		} else {
			set_theme_mod( $h_mod, $h_value );
		}
	}
	if ( null === $h_saved_register ) {
		delete_option( 'users_can_register' );
	} else {
		update_option( 'users_can_register', $h_saved_register );
	}
	wp_set_current_user( 0 );
}

// @phpstan-ignore if.alwaysFalse ($h_failures is filled by h_assert() through a global.)
if ( $h_failures ) {
	WP_CLI::error( sprintf( 'Header tests: %d passed, %d failed.', $h_passes, count( $h_failures ) ) );
}
WP_CLI::success( sprintf( 'Header tests: %d passed.', $h_passes ) );
