<?php
/**
 * The stylesheet generated from the Customizer colours and fonts.
 *
 * One inline stylesheet (handle buddy_classic_customizer), printed after all
 * the theme's stylesheets. It sets a CSS custom property for every colour and
 * font that has a value, and the rules that use it:
 *
 *     :root { --buddy-classic-links-color: #c00; }
 *     a { color: var(--buddy-classic-links-color); }
 *
 * Nothing is printed for an option without a value, so each style keeps its
 * own look until an option is set. Child themes can use the properties in
 * their own CSS, e.g. `color: var(--buddy-classic-links-color, #137790)`.
 *
 * The rules are defined once, in buddy_classic_customizer_css_rules(). The
 * Customizer preview gets the same table and rebuilds the stylesheet in the
 * browser while an option is changed (inc/customizer/js/customizer.js), so
 * the preview matches the front end in every style.
 *
 * @package Buddy_Classic
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The colour and font settings that feed the stylesheet.
 *
 * Colours are stored as options (as in BuddyBoss 3.1), fonts and the
 * navigation bar's corner radius (since 1.2.0) as theme mods.
 *
 * @since 1.0.0
 *
 * @return array<string, array{type: string, var: string}> Setting id => type ('color', 'font' or 'radius') and custom property.
 */
function buddy_classic_customizer_css_settings() {
	$settings = array();

	foreach ( array( 'adminbar_bg_color', 'header_bg_color', 'navigation_color', 'links_color', 'icon_color', 'body_bg_color', 'footer_top_bg_color', 'footer_bottom_bg_color', 'site_title_color', 'slideshow_font_color', 'heading_font_color', 'body_font_color' ) as $suffix ) {
		$settings[ 'buddy_classic_' . $suffix ] = array(
			'type' => 'color',
			'var'  => '--buddy-classic-' . str_replace( '_', '-', $suffix ),
		);
	}

	foreach ( array( 'site_title', 'slideshow', 'heading', 'body' ) as $font ) {
		$settings[ 'buddy_classic_' . $font . '_font_family' ] = array(
			'type' => 'font',
			'var'  => '--buddy-classic-' . str_replace( '_', '-', $font ) . '-font',
		);
	}

	// The corners of a navigation bar as wide as the page. The stylesheets use
	// it with the style's own radius as the fallback, so it has no rules here.
	$settings['buddy_classic_nav_radius'] = array(
		'type' => 'radius',
		'var'  => '--buddy-classic-nav-radius',
	);

	return $settings;
}

/**
 * The rules that use the custom properties, in output order.
 *
 * Each rule belongs to one setting and is printed only when that setting has
 * a value. `media` is a media query or ''.
 *
 * @since 1.0.0
 *
 * @param string|null $style Style slug; the selected style when null.
 * @return array<int, array{setting: string, media: string, css: string}>
 */
function buddy_classic_customizer_css_rules( $style = null ) {
	$style   = null === $style ? buddy_classic_get_style() : $style;
	$phone   = 'screen and (max-width: 720px)';
	$desktop = 'screen and (min-width: 721px)';

	$buttons = 'button, input[type="submit"], input[type="button"], input[type="reset"], article.post-password-required input[type=submit], a.comment-reply-link, a.comment-edit-link, li.bypostauthor cite span, a.button, #buddypress ul.button-nav li a, #buddypress div.generic-button a, #buddypress .comment-reply-link, .entry-header .entry-title a.button, a.bp-title-button, #buddypress div.activity-comments form input[disabled]';

	$rules = array(
		array( 'buddy_classic_header_bg_color', '', '.site-header { background-color: var(--buddy-classic-header-bg-color); }' ),
		array( 'buddy_classic_links_color', '', 'a { color: var(--buddy-classic-links-color); }' ),
		array( 'buddy_classic_links_color', '', $buttons . ' { background-color: var(--buddy-classic-links-color); }' ),
		array( 'buddy_classic_heading_font_color', '', 'h1, h2, h3, h4, h5, h6 { color: var(--buddy-classic-heading-font-color); }' ),
		array( 'buddy_classic_site_title_color', '', '.site-header h1.site-title, .site-header h1.site-title a, .site-header p.site-description { color: var(--buddy-classic-site-title-color); }' ),
		array( 'buddy_classic_slideshow_font_color', '', '#fwslider .title, #fwslider .description { color: var(--buddy-classic-slideshow-font-color); }' ),
		array( 'buddy_classic_icon_color', '', '#fwslider .progress, #fwslider .readmore a, .pagination .current, .bbp-pagination-links span { background-color: var(--buddy-classic-icon-color); }' ),
		array( 'buddy_classic_icon_color', '', '.bbp-topics-front ul.super-sticky div.bbp-topic-title-content:before, .bbp-topics ul.super-sticky div.bbp-topic-title-content:before, .bbp-topics ul.sticky div.bbp-topic-title-content:before, .bbp-forum-content ul.sticky:before { color: var(--buddy-classic-icon-color); }' ),
		array( 'buddy_classic_footer_top_bg_color', '', 'div.footer-inner-top { background-color: var(--buddy-classic-footer-top-bg-color); }' ),
		array( 'buddy_classic_footer_bottom_bg_color', '', 'div.footer-inner-bottom { background-color: var(--buddy-classic-footer-bottom-bg-color); }' ),
		array( 'buddy_classic_body_font_color', '', 'body { color: var(--buddy-classic-body-font-color); }' ),
		array( 'buddy_classic_body_font_family', '', 'body { font-family: var(--buddy-classic-body-font); }' ),
		array( 'buddy_classic_heading_font_family', '', 'h1, h2, h3, h4, h5, h6 { font-family: var(--buddy-classic-heading-font); }' ),
		array( 'buddy_classic_site_title_font_family', '', '.site-header h1.site-title { font-family: var(--buddy-classic-site-title-font); }' ),
		array( 'buddy_classic_slideshow_font_family', '', '#fwslider .slide .title { font-family: var(--buddy-classic-slideshow-font); }' ),
		array( 'buddy_classic_navigation_color', $phone, '#main-wrap #mobile-header { background-color: var(--buddy-classic-navigation-color); }' ),
		array( 'buddy_classic_icon_color', $phone, '#buddypress div.item-list-tabs ul li.current, #buddypress div.item-list-tabs ul li.selected, #buddypress div#group-create-tabs ul li.current, #buddypress div#group-create-tabs ul li.selected, #buddypress #mobile-item-nav ul li:active, #buddypress #mobile-item-nav ul li.current, #buddypress #mobile-item-nav ul li.selected, #buddypress .activity-list li.load-more a { background-color: var(--buddy-classic-icon-color); }' ),
		array( 'buddy_classic_adminbar_bg_color', $desktop, '#wpadminbar, #wpadminbar .ab-top-menu, #wpadminbar .ab-top-secondary, #wpadminbar .menupop .ab-sub-wrapper { background-color: var(--buddy-classic-adminbar-bg-color); }' ),
		array( 'buddy_classic_navigation_color', $desktop, '.main-navigation, .main-navigation ul.nav-menu { background-color: var(--buddy-classic-navigation-color); }' ),
		array( 'buddy_classic_icon_color', $desktop, '#buddypress div#subnav.item-list-tabs ul li a span, #buddypress .dir-form div.item-list-tabs ul li a span, .bp-legacy div#item-body div.item-list-tabs ul li a span, #buddypress div#item-nav .item-list-tabs ul li a span { background-color: var(--buddy-classic-icon-color); }' ),
		array( 'buddy_classic_icon_color', $desktop, '#whats-new-pic { color: var(--buddy-classic-icon-color); }' ),
		array( 'buddy_classic_body_bg_color', $desktop, 'body #main-wrap { background-color: var(--buddy-classic-body-bg-color); }' ),
	);

	if ( 'classic-306' === $style ) {
		$rules = array_merge( $rules, buddy_classic_customizer_css_rules_classic_306() );
	}

	$rules = array_map(
		static function ( $rule ) {
			return array(
				'setting' => $rule[0],
				'media'   => $rule[1],
				'css'     => $rule[2],
			);
		},
		$rules
	);

	/**
	 * Filters the rules of the Customizer stylesheet.
	 *
	 * Each rule is printed only when its setting has a value. The rules are
	 * also sent to the Customizer preview, so a rule added here previews live.
	 *
	 * @since 1.0.0
	 *
	 * @param array  $rules Rules: setting id, media query ('' for none) and CSS.
	 * @param string $style Style slug.
	 */
	return apply_filters( 'buddy_classic_customizer_css_rules', $rules, $style );
}

/**
 * Extra rules for the Classic (3.0) style.
 *
 * The rules above set background colours. 3.0.6's stylesheets draw buttons and
 * the phone header with gradients, which would hide them, and use dark text on
 * light buttons. For each colour that is set, these replace the gradient with a
 * light sheen over the chosen colour and make the text white.
 *
 * @since 1.0.0
 *
 * @return array<int, array{0: string, 1: string, 2: string}> Setting id, media query, CSS.
 */
function buddy_classic_customizer_css_rules_classic_306() {
	$buttons = array( 'button', 'input[type="submit"]', 'input[type="button"]', 'input[type="reset"]', 'a.comment-reply-link', 'a.comment-edit-link', 'a.button', '#buddypress button', '#buddypress a.button', '#buddypress input[type=submit]', '#buddypress input[type=button]', '#buddypress ul.button-nav li a', '#buddypress div.generic-button a', '#buddypress .comment-reply-link', '#buddypress .activity-list li.load-more a', '#bbpress-forums button', '.entry-header .entry-title a.button', 'a.bp-title-button' );
	$hover   = array_map(
		static function ( $selector ) {
			return $selector . ':hover';
		},
		$buttons
	);

	return array(
		array( 'buddy_classic_links_color', '', implode( ', ', array_merge( $buttons, $hover ) ) . ' { background-color: var(--buddy-classic-links-color); background-image: linear-gradient(to bottom, rgba(255, 255, 255, 0.15), rgba(0, 0, 0, 0.08)); border-color: rgba(0, 0, 0, 0.2); color: #fff; text-shadow: none; }' ),
		array( 'buddy_classic_links_color', '', implode( ', ', $hover ) . ' { background-image: linear-gradient(to bottom, rgba(255, 255, 255, 0.25), rgba(0, 0, 0, 0.02)); }' ),
		array( 'buddy_classic_links_color', '', '#buddypress div#item-nav .item-list-tabs ul li a, #buddypress .activity-header a, .site-content .entry-title a { color: var(--buddy-classic-links-color); }' ),
		array( 'buddy_classic_site_title_color', '', '.buddy-classic-style-classic-306 .site-header h1.site-title a, .buddy-classic-style-classic-306 .site-header h1.site-title a:hover { color: var(--buddy-classic-site-title-color); }' ),
		array( 'buddy_classic_site_title_font_family', '', '.buddy-classic-style-classic-306 .site-header h1.site-title { font-family: var(--buddy-classic-site-title-font); }' ),
		array( 'buddy_classic_navigation_color', '', '#main-wrap #mobile-header { background-color: var(--buddy-classic-navigation-color); background-image: linear-gradient(to bottom, rgba(255, 255, 255, 0.08), rgba(0, 0, 0, 0.08)); }' ),
		array( 'buddy_classic_icon_color', 'screen and (min-width: 721px)', '#buddypress div#subnav.item-list-tabs ul li a span, #buddypress .dir-form div.item-list-tabs ul li a span, .bp-legacy div#item-body div.item-list-tabs ul li a span, #buddypress div#item-nav .item-list-tabs ul li a span { border-color: var(--buddy-classic-icon-color); color: #fff; }' ),
	);
}

/**
 * The CSS value of each setting that has one.
 *
 * Colours are hex colours; fonts are font stacks from the fixed font list
 * (see buddy_classic_get_fontstack()); the radius is a whole number of
 * pixels. Settings without a value are left out.
 *
 * @since 1.0.0
 *
 * @return array<string, string> Setting id => CSS value.
 */
function buddy_classic_customizer_css_values() {
	$values = array();

	foreach ( buddy_classic_customizer_css_settings() as $id => $setting ) {
		if ( 'font' === $setting['type'] ) {
			$value = buddy_classic_get_fontstack( $id );
		} elseif ( 'radius' === $setting['type'] ) {
			$value = buddy_classic_sanitize_nav_radius( get_theme_mod( $id, '' ) );
			$value = '' === $value ? '' : $value . 'px';
		} else {
			$value = (string) sanitize_hex_color( (string) get_option( $id, '' ) );
		}

		if ( '' !== $value ) {
			$values[ $id ] = $value;
		}
	}

	return $values;
}

/**
 * Builds the Customizer stylesheet.
 *
 * @since 1.0.0
 *
 * @param array<string, string>|null $values Setting id => CSS value; the saved values when null.
 * @param string|null                $style  Style slug; the selected style when null.
 * @return string CSS, or '' when no option is set.
 */
function buddy_classic_customizer_css( $values = null, $style = null ) {
	$values   = null === $values ? buddy_classic_customizer_css_values() : $values;
	$settings = buddy_classic_customizer_css_settings();
	$vars     = array();

	foreach ( $settings as $id => $setting ) {
		if ( isset( $values[ $id ] ) && '' !== $values[ $id ] ) {
			$vars[] = "\t" . $setting['var'] . ': ' . $values[ $id ] . ';';
		}
	}

	if ( empty( $vars ) ) {
		return '';
	}

	// Rules grouped by media query, keeping the order in which each query first appears.
	$groups = array();
	foreach ( buddy_classic_customizer_css_rules( $style ) as $rule ) {
		if ( isset( $values[ $rule['setting'] ] ) && '' !== $values[ $rule['setting'] ] ) {
			$groups[ $rule['media'] ][] = $rule['css'];
		}
	}

	$css = ":root {\n" . implode( "\n", $vars ) . "\n}\n";
	foreach ( $groups as $media => $group ) {
		if ( '' === $media ) {
			$css .= implode( "\n", $group ) . "\n";
		} else {
			$css .= '@media ' . $media . " {\n\t" . implode( "\n\t", $group ) . "\n}\n";
		}
	}

	/**
	 * Filters the Customizer stylesheet.
	 *
	 * @since 1.0.0
	 *
	 * @param string                $css    The CSS.
	 * @param array<string, string> $values Setting id => CSS value.
	 */
	return (string) apply_filters( 'buddy_classic_customizer_css', $css, $values );
}

/**
 * Prints the Customizer stylesheet after the theme's stylesheets.
 *
 * The handle has no file; WordPress prints the inline CSS on its own. In the
 * Customizer preview the stylesheet is always printed, even when empty, so
 * the preview script has an element to update.
 *
 * @since 1.0.0
 */
function buddy_classic_enqueue_customizer_css() {
	$css = buddy_classic_customizer_css();

	if ( '' === $css && ! is_customize_preview() ) {
		return;
	}

	wp_register_style( 'buddy_classic_customizer', false, array(), BUDDY_CLASSIC_VERSION );
	wp_enqueue_style( 'buddy_classic_customizer' );
	// Inline styles are not printed when empty; a comment keeps the element in the preview.
	wp_add_inline_style( 'buddy_classic_customizer', '' === $css ? '/* Buddy Classic Customizer */' : wp_strip_all_tags( $css ) );
}
// After the style's own stylesheet (priority 30, inc/styles.php).
add_action( 'wp_enqueue_scripts', 'buddy_classic_enqueue_customizer_css', 40 );
