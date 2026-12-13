<?php
/**
 * Styles: alternative looks for the same templates.
 *
 * A style is a folder under css/styles/<style>/ holding its own versions of
 * the theme stylesheets (wordpress.css, buddypress.css, bbpress.css,
 * plugins.css, adminbar-*.css, extras.css) and a <style>.css loaded last.
 * When a style is selected the theme loads those files instead of the ones
 * in css/, under the same handles, and adds the body class
 * buddy-classic-style-<style>. The default style uses css/ as before.
 *
 * Styles:
 * - default:     the Buddy Classic look (BuddyBoss 3.1).
 * - classic-306: the BuddyBoss 3.0.6 look, adapted to Buddy Classic's markup.
 *
 * Selected in the Customizer (theme mod buddy_classic_style).
 *
 * @package Buddy_Classic
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The available styles, as slug => label.
 *
 * @since 1.0.0
 *
 * @return array<string, string>
 */
function buddy_classic_styles() {
	return array(
		'default'     => __( 'Default', 'buddy-classic' ),
		'classic-306' => __( 'Classic (3.0)', 'buddy-classic' ),
	);
}

/**
 * Sanitizes a style slug.
 *
 * @since 1.0.0
 *
 * @param mixed $input Value to check.
 * @return string A known style slug, or 'default'.
 */
function buddy_classic_sanitize_style( $input ) {
	return ( is_string( $input ) && array_key_exists( $input, buddy_classic_styles() ) ) ? $input : 'default';
}

/**
 * The selected style.
 *
 * @since 1.0.0
 *
 * @return string Style slug.
 */
function buddy_classic_get_style() {
	/**
	 * Filters the selected style, e.g. to force one from a child theme.
	 *
	 * @since 1.0.0
	 *
	 * @param string $style Style slug from the Customizer.
	 */
	$style = apply_filters( 'buddy_classic_style', get_theme_mod( 'buddy_classic_style', 'default' ) );

	return buddy_classic_sanitize_style( $style );
}

/**
 * Whether the given style is selected.
 *
 * @since 1.0.0
 *
 * @param string $style Style slug.
 * @return bool
 */
function buddy_classic_is_style( $style ) {
	return buddy_classic_get_style() === $style;
}

/**
 * URL of one of the theme stylesheets for the selected style.
 *
 * @since 1.0.0
 *
 * @param string $file File name in css/, e.g. 'wordpress.css'.
 * @return string Stylesheet URL.
 */
function buddy_classic_style_css_uri( $file ) {
	$style = buddy_classic_get_style();

	if ( 'default' !== $style && file_exists( get_template_directory() . '/css/styles/' . $style . '/' . $file ) ) {
		return get_template_directory_uri() . '/css/styles/' . $style . '/' . $file;
	}

	return get_template_directory_uri() . '/css/' . $file;
}

/**
 * The Toolbar layout used when none was chosen: 3.0.6 floated it to the right.
 *
 * @since 1.0.0
 *
 * @return string 'fixed' or 'floating'.
 */
function buddy_classic_default_adminbar_layout() {
	return buddy_classic_is_style( 'classic-306' ) ? 'floating' : 'fixed';
}

/**
 * The Toolbar layout in use: the Customizer's choice, or the style's default.
 *
 * The value may have been copied from an old theme by the migration, so only
 * the two known layouts.
 *
 * @since 1.2.0
 *
 * @return string 'fixed' or 'floating'.
 */
function buddy_classic_adminbar_layout() {
	$layout = buddy_classic_sanitize_adminbar_dropdown( get_theme_mod( 'buddy_classic_adminbar_layout', buddy_classic_default_adminbar_layout() ) );

	return '' === $layout ? buddy_classic_default_adminbar_layout() : $layout;
}

/**
 * Adds the style's body class.
 *
 * @since 1.0.0
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function buddy_classic_style_body_class( $classes ) {
	$classes[] = 'buddy-classic-style-' . buddy_classic_get_style();

	// Navigation bar as wide as the page (Customizer > Buddy Classic > Style).
	if ( 'boxed' === get_theme_mod( 'buddy_classic_nav_width', 'full' ) ) {
		$classes[] = 'buddy-classic-nav-boxed';
	}

	// The floating Toolbar sits in the header's top right corner; the header
	// banner moves out of its way (css/wordpress.css, classic-306.css).
	if ( 'floating' === buddy_classic_adminbar_layout() ) {
		$classes[] = 'buddy-classic-toolbar-floating';
	}

	return $classes;
}
add_filter( 'body_class', 'buddy_classic_style_body_class' );

/**
 * Loads the style's own stylesheet after all the others (fonts and the
 * Extras look included), for rules that adapt it to Buddy Classic's markup.
 *
 * @since 1.0.0
 */
function buddy_classic_style_stylesheet() {
	$style = buddy_classic_get_style();

	if ( 'default' === $style || ! file_exists( get_template_directory() . '/css/styles/' . $style . '/' . $style . '.css' ) ) {
		return;
	}

	wp_enqueue_style( 'buddy_classic_style_' . str_replace( '-', '_', $style ), get_template_directory_uri() . '/css/styles/' . $style . '/' . $style . '.css', array(), BUDDY_CLASSIC_VERSION, 'all' );
}
add_action( 'wp_enqueue_scripts', 'buddy_classic_style_stylesheet', 30 );
