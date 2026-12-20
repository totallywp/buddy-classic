<?php
/**
 * Customizer: the theme's settings.
 *
 * Everything is in one panel, "Buddy Classic" (Appearance > Customize):
 * Style, Logo, Colors (layout and text), Typography, Slideshow (while the theme
 * runs Slides), Default avatars, Footer, Social links and WordPress Toolbar. The site icon (favicon) is core's Site
 * Icon under Site Identity, and one-off CSS goes in core's Additional CSS.
 *
 * The colours and fonts are printed by the stylesheet in css.php. The
 * avatars are in inc/avatars.php, the footer text in inc/theme-functions.php.
 *
 * Stored names (unchanged from BuddyBoss 3.1, renamed in 1.0.0, see the
 * migration): the colours are options, everything else is a theme mod.
 *
 * @package Buddy_Classic
 * @since BuddyBoss 3.1
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/css.php';

/*************************************************************
 * 1 - PREVIEW SCRIPT
 */

/**
 * Loads the live preview script, with the stylesheet rules it rebuilds.
 *
 * @since BuddyBoss 3.1
 */
function buddy_classic_customizer_live_preview() {
	wp_enqueue_script( 'buddy_classic_theme_customizer', get_template_directory_uri() . '/inc/customizer/js/customizer.js', array( 'jquery', 'customize-preview' ), BUDDY_CLASSIC_VERSION, true );

	$fonts = array();
	foreach ( buddy_classic_customizer_default_fonts() as $key => $label ) {
		$fonts[ $key ] = buddy_classic_font_stack( $key );
	}

	wp_localize_script(
		'buddy_classic_theme_customizer',
		'buddyClassicCustomizer',
		array(
			'settings'    => buddy_classic_customizer_css_settings(),
			'rules'       => buddy_classic_customizer_css_rules(),
			'fonts'       => $fonts,
			// What an unset font shows: Open Sans in the default style, the stylesheets' own fonts in other styles.
			'defaultFont' => buddy_classic_is_style( 'default' ) ? buddy_classic_font_stack( 'opensans' ) : '',
			'styleId'     => 'buddy_classic_customizer-inline-css',
		)
	);
}
add_action( 'customize_preview_init', 'buddy_classic_customizer_live_preview' );

/**
 * Loads the script that shows or hides controls while a live setting they
 * depend on changes (e.g. the bar's corners with the bar's width).
 *
 * @since 1.2.0
 */
function buddy_classic_customizer_controls_script() {
	wp_enqueue_script( 'buddy_classic_customizer_controls', get_template_directory_uri() . '/inc/customizer/js/customizer-controls.js', array( 'customize-controls' ), BUDDY_CLASSIC_VERSION, true );
}
add_action( 'customize_controls_enqueue_scripts', 'buddy_classic_customizer_controls_script' );

/*************************************************************
 * 2 - SETTINGS AND CONTROLS
 */

/**
 * Registers the panel, sections, settings and controls.
 *
 * @since BuddyBoss 3.1
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function buddy_classic_customize_register( $wp_customize ) {

	$wp_customize->add_panel(
		'buddy_classic',
		array(
			'title'       => __( 'Buddy Classic', 'buddy-classic' ),
			'description' => __( 'The theme settings. The site icon (favicon) is under Site Identity, and your own CSS goes in Additional CSS.', 'buddy-classic' ),
			'priority'    => 25,
		)
	);

	/****************************** STYLE */

	// Picks one of the looks in css/styles/ (see inc/styles.php). A style swaps whole stylesheets, so the preview reloads.
	$wp_customize->add_section(
		'buddy_classic_style_section',
		array(
			'title'       => __( 'Style', 'buddy-classic' ),
			'panel'       => 'buddy_classic',
			'priority'    => 10,
			'description' => __( 'The overall look of the theme. The color, font and Toolbar settings apply to every style.', 'buddy-classic' ),
		)
	);

	$wp_customize->add_setting(
		'buddy_classic_style',
		array(
			'default'           => 'default',
			'transport'         => 'refresh',
			'sanitize_callback' => 'buddy_classic_sanitize_style',
			'capability'        => 'edit_theme_options',
		)
	);
	$wp_customize->add_control(
		'buddy_classic_style',
		array(
			'label'   => __( 'Style', 'buddy-classic' ),
			'section' => 'buddy_classic_style_section',
			'type'    => 'radio',
			'choices' => buddy_classic_styles(),
		)
	);

	// Full-width bar, or a bar as wide as the page. Large screens only; a body class, so the preview updates live.
	$wp_customize->add_setting(
		'buddy_classic_nav_width',
		array(
			'default'           => 'full',
			'transport'         => 'postMessage',
			'sanitize_callback' => 'buddy_classic_sanitize_nav_width',
			'capability'        => 'edit_theme_options',
		)
	);
	$wp_customize->add_control(
		'buddy_classic_nav_width',
		array(
			'label'       => __( 'Navigation bar width', 'buddy-classic' ),
			'description' => __( 'On screens wider than 720 pixels. Narrower screens keep the mobile menu.', 'buddy-classic' ),
			'section'     => 'buddy_classic_style_section',
			'type'        => 'radio',
			'choices'     => array(
				'full'  => __( 'Full width', 'buddy-classic' ),
				'boxed' => __( 'Same width as the page', 'buddy-classic' ),
			),
		)
	);

	// Corners of the bar when it is as wide as the page. A custom property
	// (inc/customizer/css.php), so the preview updates live; empty keeps the
	// style's own radius, the one of its buttons and tabs.
	$wp_customize->add_setting(
		'buddy_classic_nav_radius',
		array(
			'default'           => '',
			'transport'         => 'postMessage',
			'sanitize_callback' => 'buddy_classic_sanitize_nav_radius',
			'capability'        => 'edit_theme_options',
		)
	);
	$wp_customize->add_control(
		'buddy_classic_nav_radius',
		array(
			'label'           => __( 'Navigation bar corners', 'buddy-classic' ),
			'description'     => __( 'Also used for the sign-up button next to the bar (Header section). A full-width bar keeps square corners.', 'buddy-classic' ),
			'section'         => 'buddy_classic_style_section',
			'type'            => 'select',
			'choices'         => buddy_classic_nav_radius_choices(),
			'active_callback' => static function ( $control ) {
				return 'boxed' === $control->manager->get_setting( 'buddy_classic_nav_width' )->value();
			},
		)
	);

	/****************************** LOGO */

	$wp_customize->add_section(
		'buddy_classic_logo_section',
		array(
			'title'       => __( 'Logo', 'buddy-classic' ),
			'panel'       => 'buddy_classic',
			'priority'    => 20,
			'description' => __( 'Shown in place of the site title and tagline, and on the login page.', 'buddy-classic' ),
		)
	);

	$wp_customize->add_setting(
		'buddy_classic_logo',
		array(
			'default'           => '',
			'transport'         => 'postMessage',
			'sanitize_callback' => 'esc_url_raw',
			'capability'        => 'edit_theme_options',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Image_Control(
			$wp_customize,
			'buddy_classic_logo',
			array(
				'label'   => __( 'Logo', 'buddy-classic' ),
				'section' => 'buddy_classic_logo_section',
			)
		)
	);
	$wp_customize->selective_refresh->add_partial(
		'buddy_classic_logo',
		array(
			'selector'            => '#masthead #logo, #masthead .site-name',
			'container_inclusive' => true,
			'render_callback'     => 'buddy_classic_site_branding',
		)
	);

	// Phones show the site title in the coloured header bar unless this is on.
	$wp_customize->add_setting(
		'buddy_classic_logo_phone',
		array(
			'default'           => '',
			'transport'         => 'postMessage',
			'sanitize_callback' => 'buddy_classic_sanitize_checkbox',
			'capability'        => 'edit_theme_options',
		)
	);
	$wp_customize->add_control(
		'buddy_classic_logo_phone',
		array(
			'label'       => __( 'Show the logo on phones', 'buddy-classic' ),
			'description' => __( 'In the colored bar at the top of the page on phones, in place of the site title. To preview it, use the phone button at the bottom of this panel.', 'buddy-classic' ),
			'section'     => 'buddy_classic_logo_section',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'buddy_classic_logo_phone_image',
		array(
			'default'           => '',
			'transport'         => 'postMessage',
			'sanitize_callback' => 'esc_url_raw',
			'capability'        => 'edit_theme_options',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Image_Control(
			$wp_customize,
			'buddy_classic_logo_phone_image',
			array(
				'label'           => __( 'Phone logo (optional)', 'buddy-classic' ),
				'description'     => __( 'A version of the logo that reads well on the colored bar, for example in white. Leave empty to use the logo above.', 'buddy-classic' ),
				'section'         => 'buddy_classic_logo_section',
				'active_callback' => static function ( $control ) {
					return (bool) $control->manager->get_setting( 'buddy_classic_logo_phone' )->value();
				},
			)
		)
	);
	$wp_customize->selective_refresh->add_partial(
		'buddy_classic_phone_title',
		array(
			'selector'            => '#mobile-header .mobile-site-title',
			'settings'            => array( 'buddy_classic_logo_phone', 'buddy_classic_logo_phone_image', 'buddy_classic_logo' ),
			'container_inclusive' => true,
			'render_callback'     => 'buddy_classic_phone_site_title',
		)
	);

	/****************************** HEADER */

	// A banner in the header and a sign-up button. Both off by default.
	$wp_customize->add_section(
		'buddy_classic_header_section',
		array(
			'title'       => __( 'Header', 'buddy-classic' ),
			'panel'       => 'buddy_classic',
			'priority'    => 25,
			'description' => __( 'Optional extras for the header. Each one can be turned on by itself.', 'buddy-classic' ),
		)
	);

	$header = array(
		'buddy_classic_header_banner'       => array(
			'default'  => '',
			'sanitize' => 'buddy_classic_sanitize_checkbox',
			'label'    => __( 'Show a banner in the header', 'buddy-classic' ),
			'desc'     => __( 'An image next to the logo on large screens, for example a promotion. It is not shown on phones.', 'buddy-classic' ),
			'type'     => 'checkbox',
		),
		'buddy_classic_header_banner_image' => array(
			'default'  => '',
			'sanitize' => 'esc_url_raw',
			'label'    => __( 'Banner image', 'buddy-classic' ),
			'desc'     => __( 'Up to 90 pixels high is shown at full size; a taller image is scaled down.', 'buddy-classic' ),
			'type'     => 'image',
			'parent'   => 'buddy_classic_header_banner',
		),
		'buddy_classic_header_banner_link'  => array(
			'default'  => '',
			'sanitize' => 'esc_url_raw',
			'label'    => __( 'Banner link', 'buddy-classic' ),
			'desc'     => __( 'Where the banner leads. Leave empty for an image without a link.', 'buddy-classic' ),
			'type'     => 'url',
			'parent'   => 'buddy_classic_header_banner',
		),
		'buddy_classic_header_banner_alt'   => array(
			'default'  => '',
			'sanitize' => 'sanitize_text_field',
			'label'    => __( 'Banner text for screen readers', 'buddy-classic' ),
			'desc'     => __( 'What the banner says, or where it leads, for visitors who can\'t see it.', 'buddy-classic' ),
			'type'     => 'text',
			'parent'   => 'buddy_classic_header_banner',
		),
		'buddy_classic_header_cta'          => array(
			'default'  => '',
			'sanitize' => 'buddy_classic_sanitize_checkbox',
			'label'    => __( 'Show a sign-up button', 'buddy-classic' ),
			'desc'     => __( 'For visitors who are not logged in, while registration is open: on large screens at the end of the navigation bar, or next to it when the bar is as wide as the page; on phones as a bar under the header. To see it here while you are logged in, it is always shown in this preview.', 'buddy-classic' ),
			'type'     => 'checkbox',
		),
		'buddy_classic_header_cta_text'     => array(
			'default'     => '',
			'sanitize'    => 'sanitize_text_field',
			'label'       => __( 'Button text', 'buddy-classic' ),
			'desc'        => '',
			'type'        => 'text',
			'parent'      => 'buddy_classic_header_cta',
			'placeholder' => buddy_classic_header_cta_default_text(),
		),
		'buddy_classic_header_cta_link'     => array(
			'default'  => '',
			'sanitize' => 'esc_url_raw',
			'label'    => __( 'Button link', 'buddy-classic' ),
			'desc'     => __( 'Leave empty for the registration page.', 'buddy-classic' ),
			'type'     => 'url',
			'parent'   => 'buddy_classic_header_cta',
		),
	);

	foreach ( $header as $id => $field ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $field['default'],
				'transport'         => 'postMessage',
				'sanitize_callback' => $field['sanitize'],
				'capability'        => 'edit_theme_options',
			)
		);

		$args = array(
			'label'       => $field['label'],
			'description' => $field['desc'],
			'section'     => 'buddy_classic_header_section',
		);
		if ( ! empty( $field['parent'] ) ) {
			$parent                  = $field['parent'];
			$args['active_callback'] = static function ( $control ) use ( $parent ) {
				return (bool) $control->manager->get_setting( $parent )->value();
			};
		}

		if ( 'image' === $field['type'] ) {
			$wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, $id, $args ) );
		} else {
			$args['type'] = $field['type'];
			if ( ! empty( $field['placeholder'] ) ) {
				$args['input_attrs'] = array( 'placeholder' => $field['placeholder'] );
			}
			$wp_customize->add_control( $id, $args );
		}
	}

	$wp_customize->selective_refresh->add_partial(
		'buddy_classic_header_banner',
		array(
			'selector'            => '#masthead .buddy-classic-header-banner',
			'settings'            => array( 'buddy_classic_header_banner', 'buddy_classic_header_banner_image', 'buddy_classic_header_banner_link', 'buddy_classic_header_banner_alt' ),
			'container_inclusive' => true,
			'render_callback'     => 'buddy_classic_header_banner',
		)
	);
	$wp_customize->selective_refresh->add_partial(
		'buddy_classic_header_cta',
		array(
			'selector'            => '.buddy-classic-header-cta',
			'settings'            => array( 'buddy_classic_header_cta', 'buddy_classic_header_cta_text', 'buddy_classic_header_cta_link' ),
			'container_inclusive' => true,
			'render_callback'     => 'buddy_classic_header_cta_partial',
		)
	);

	/****************************** COLORS */

	$color_description = __( 'Leave a color empty to keep the color of the selected style. To preview the phone layout, use the device buttons at the bottom of this panel.', 'buddy-classic' );

	$wp_customize->add_section(
		'buddy_classic_colors_layout_section',
		array(
			'title'       => __( 'Colors: Layout', 'buddy-classic' ),
			'panel'       => 'buddy_classic',
			'priority'    => 30,
			'description' => $color_description,
		)
	);
	$wp_customize->add_section(
		'buddy_classic_colors_text_section',
		array(
			'title'       => __( 'Colors: Text', 'buddy-classic' ),
			'panel'       => 'buddy_classic',
			'priority'    => 40,
			'description' => $color_description,
		)
	);

	$colors = array(
		'buddy_classic_adminbar_bg_color'      => array( 'layout', __( 'WordPress Toolbar (large screens)', 'buddy-classic' ) ),
		'buddy_classic_header_bg_color'        => array( 'layout', __( 'Header', 'buddy-classic' ) ),
		'buddy_classic_navigation_color'       => array( 'layout', __( 'Navigation', 'buddy-classic' ) ),
		'buddy_classic_links_color'            => array( 'layout', __( 'Links and buttons', 'buddy-classic' ) ),
		'buddy_classic_icon_color'             => array( 'layout', __( 'Icons and indicators', 'buddy-classic' ) ),
		'buddy_classic_body_bg_color'          => array( 'layout', __( 'Background (large screens)', 'buddy-classic' ) ),
		'buddy_classic_footer_top_bg_color'    => array( 'layout', __( 'Footer widget area', 'buddy-classic' ) ),
		'buddy_classic_footer_bottom_bg_color' => array( 'layout', __( 'Footer bottom bar', 'buddy-classic' ) ),
		'buddy_classic_site_title_color'       => array( 'text', __( 'Site title and tagline', 'buddy-classic' ) ),
		'buddy_classic_slideshow_font_color'   => array( 'text', __( 'Slide titles', 'buddy-classic' ) ),
		'buddy_classic_heading_font_color'     => array( 'text', __( 'Headings', 'buddy-classic' ) ),
		'buddy_classic_body_font_color'        => array( 'text', __( 'Body text', 'buddy-classic' ) ),
	);

	$priority = 0;
	foreach ( $colors as $id => $color ) {
		$wp_customize->add_setting(
			$id,
			array(
				// Empty: the selected style's own colour (nothing is printed).
				'default'           => '',
				'type'              => 'option',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'sanitize_hex_color',
				'capability'        => 'edit_theme_options',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				$id,
				array(
					'label'           => $color[1],
					'section'         => 'buddy_classic_colors_' . $color[0] . '_section',
					'priority'        => ++$priority,
					'active_callback' => 'buddy_classic_slideshow_font_color' === $id ? 'buddy_classic_customizer_slides_active' : null,
				)
			)
		);
	}

	/****************************** TYPOGRAPHY */

	$wp_customize->add_section(
		'buddy_classic_body_font_section',
		array(
			'title'       => __( 'Typography', 'buddy-classic' ),
			'panel'       => 'buddy_classic',
			'priority'    => 50,
			'description' => __( '"Style default" keeps the fonts of the selected style: Open Sans in the Default style, Helvetica or Arial in Classic (3.0).', 'buddy-classic' ),
		)
	);

	$fonts = array(
		'buddy_classic_site_title_font_family' => __( 'Site title', 'buddy-classic' ),
		'buddy_classic_slideshow_font_family'  => __( 'Slide titles', 'buddy-classic' ),
		'buddy_classic_heading_font_family'    => __( 'Headings', 'buddy-classic' ),
		'buddy_classic_body_font_family'       => __( 'Body text', 'buddy-classic' ),
	);

	$priority = 0;
	foreach ( $fonts as $id => $label ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => '',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'buddy_classic_sanitize_font_dropdown',
				'capability'        => 'edit_theme_options',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'           => $label,
				'section'         => 'buddy_classic_body_font_section',
				'priority'        => ++$priority,
				'type'            => 'select',
				'choices'         => array( '' => __( 'Style default', 'buddy-classic' ) ) + buddy_classic_customizer_default_fonts(),
				'active_callback' => 'buddy_classic_slideshow_font_family' === $id ? 'buddy_classic_customizer_slides_active' : null,
			)
		);
	}

	/****************************** SLIDESHOW */

	// Only while the theme runs Slides: otherwise Buddy Extras has the switch.
	if ( 'theme' === buddy_classic_slides_owner() ) {
		$wp_customize->add_section(
			'buddy_classic_slides_section',
			array(
				'title'       => __( 'Slideshow', 'buddy-classic' ),
				'panel'       => 'buddy_classic',
				'priority'    => 55,
				'description' => __( 'The slideshow at the top of the front page shows the published slides, newest first. You add and change them under Slides in the admin menu.', 'buddy-classic' ),
			)
		);
		$wp_customize->add_setting(
			'buddy_classic_slides',
			array(
				// For the whole site, whichever child theme is active.
				'type'              => 'option',
				'default'           => buddy_classic_slides_default() ? '1' : '',
				'transport'         => 'refresh',
				'sanitize_callback' => 'buddy_classic_slides_sanitize_switch',
				'capability'        => 'edit_theme_options',
			)
		);
		$wp_customize->add_control(
			'buddy_classic_slides',
			array(
				'label'       => __( 'Use slides', 'buddy-classic' ),
				'description' => __( 'When this is off, there is no slideshow and no Slides menu. Your slides are kept and show again when you switch it on.', 'buddy-classic' ),
				'section'     => 'buddy_classic_slides_section',
				'type'        => 'checkbox',
			)
		);
	}

	/****************************** DEFAULT AVATARS */

	$wp_customize->add_section(
		'buddy_classic_avatars_section',
		array(
			'title'           => __( 'Default Avatars', 'buddy-classic' ),
			'panel'           => 'buddy_classic',
			'priority'        => 60,
			'description'     => __( 'The picture shown for members and groups that have not uploaded one. Uploaded pictures are never replaced.', 'buddy-classic' ),
			'active_callback' => 'buddy_classic_is_bp_active',
		)
	);

	$avatars = array(
		'member' => array(
			'label'       => __( 'Members', 'buddy-classic' ),
			'image_label' => __( 'Custom member avatar', 'buddy-classic' ),
			'description' => __( 'With the bundled or a custom picture, BuddyPress stops looking up Gravatar for members, so members who have only a Gravatar show this picture too.', 'buddy-classic' ),
			'choices'     => array(
				'buddypress' => __( 'BuddyPress default (Gravatar, or its "mystery person")', 'buddy-classic' ),
				'theme'      => __( 'Buddy Classic silhouette', 'buddy-classic' ),
				'custom'     => __( 'Custom picture', 'buddy-classic' ),
			),
		),
		'group'  => array(
			'label'       => __( 'Groups', 'buddy-classic' ),
			'image_label' => __( 'Custom group avatar', 'buddy-classic' ),
			'description' => '',
			'choices'     => array(
				'theme'      => __( 'Buddy Classic globe', 'buddy-classic' ),
				'buddypress' => __( 'BuddyPress default', 'buddy-classic' ),
				'custom'     => __( 'Custom picture', 'buddy-classic' ),
			),
		),
	);

	foreach ( $avatars as $object => $avatar ) {
		$id = 'buddy_classic_' . $object . '_avatar';

		$wp_customize->add_setting(
			$id,
			array(
				'default'           => buddy_classic_default_avatar_choice( $object ),
				'transport'         => 'refresh',
				'sanitize_callback' => 'buddy_classic_sanitize_avatar_choice',
				'capability'        => 'edit_theme_options',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'       => $avatar['label'],
				'description' => $avatar['description'],
				'section'     => 'buddy_classic_avatars_section',
				'type'        => 'radio',
				'choices'     => $avatar['choices'],
			)
		);

		$wp_customize->add_setting(
			$id . '_image',
			array(
				'default'           => '',
				'transport'         => 'refresh',
				'sanitize_callback' => 'esc_url_raw',
				'capability'        => 'edit_theme_options',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Image_Control(
				$wp_customize,
				$id . '_image',
				array(
					'label'           => $avatar['image_label'],
					'description'     => __( 'A square picture, at least 150 by 150 pixels.', 'buddy-classic' ),
					'section'         => 'buddy_classic_avatars_section',
					'active_callback' => static function ( $control ) use ( $id ) {
						return 'custom' === $control->manager->get_setting( $id )->value();
					},
				)
			)
		);
	}

	/****************************** FOOTER */

	$wp_customize->add_section(
		'buddy_classic_footer_section',
		array(
			'title'    => __( 'Footer', 'buddy-classic' ),
			'panel'    => 'buddy_classic',
			'priority' => 70,
		)
	);

	$wp_customize->add_setting(
		'buddy_classic_footer_text',
		array(
			'default'           => '',
			'transport'         => 'postMessage',
			'sanitize_callback' => 'buddy_classic_sanitize_footer_text',
			'capability'        => 'edit_theme_options',
		)
	);
	$wp_customize->add_control(
		'buddy_classic_footer_text',
		array(
			'label'       => __( 'Footer text', 'buddy-classic' ),
			/* translators: 1: {year}, 2: {site}. Keep the placeholders untranslated. */
			'description' => sprintf( __( 'Leave empty for the copyright line. %1$s is replaced by the current year and %2$s by the site title. Links and bold or italic text are allowed.', 'buddy-classic' ), '<code>{year}</code>', '<code>{site}</code>' ),
			'section'     => 'buddy_classic_footer_section',
			'type'        => 'textarea',
			'input_attrs' => array(
				'placeholder' => buddy_classic_default_footer_text(),
			),
		)
	);

	$wp_customize->add_setting(
		'buddy_classic_footer_credit',
		array(
			'default'           => '1',
			'transport'         => 'postMessage',
			'sanitize_callback' => 'buddy_classic_sanitize_checkbox',
			'capability'        => 'edit_theme_options',
		)
	);
	$wp_customize->add_control(
		'buddy_classic_footer_credit',
		array(
			'label'   => __( 'Show "Powered by Buddy Classic"', 'buddy-classic' ),
			'section' => 'buddy_classic_footer_section',
			'type'    => 'checkbox',
		)
	);

	$wp_customize->selective_refresh->add_partial(
		'buddy_classic_footer_credits',
		array(
			'selector'        => '#footer-links .footer-credits',
			'settings'        => array( 'buddy_classic_footer_text', 'buddy_classic_footer_credit' ),
			'render_callback' => 'buddy_classic_footer_credits',
		)
	);

	/****************************** SOCIAL LINKS */

	$wp_customize->add_section(
		'buddy_classic_social_section',
		array(
			'title'       => __( 'Social Links', 'buddy-classic' ),
			'panel'       => 'buddy_classic',
			'priority'    => 80,
			'description' => __( 'Icons for these links show in the footer. Leave a field empty to hide its icon.', 'buddy-classic' ),
		)
	);

	$priority = 0;
	foreach ( buddy_classic_social_networks() as $network => $label ) {
		$id = 'buddy_classic_link_' . $network;

		$wp_customize->add_setting(
			$id,
			array(
				'default'           => '',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'email' === $network ? 'sanitize_email' : 'esc_url_raw',
				'capability'        => 'edit_theme_options',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'    => $label,
				'section'  => 'buddy_classic_social_section',
				'type'     => 'email' === $network ? 'email' : 'url',
				'priority' => ++$priority,
			)
		);
	}

	$wp_customize->selective_refresh->add_partial(
		'buddy_classic_social_links',
		array(
			'selector'        => '#footer-icons',
			'settings'        => array_map(
				static function ( $network ) {
					return 'buddy_classic_link_' . $network;
				},
				array_keys( buddy_classic_social_networks() )
			),
			'render_callback' => 'buddy_classic_social_links',
		)
	);

	/****************************** TOOLBAR */

	$wp_customize->add_section(
		'buddy_classic_adminbar_section',
		array(
			'title'       => __( 'WordPress Toolbar', 'buddy-classic' ),
			'panel'       => 'buddy_classic',
			'priority'    => 90,
			'description' => __( 'Dock a full-width Toolbar to the top of the page, or float it to the right. Visitors who are not logged in see the Toolbar only if Settings > BuddyPress > Options shows it to them, and then on phones and in the Classic (3.0) style; on large screens the Default style shows a Login button in the header instead.', 'buddy-classic' ),
		)
	);

	$wp_customize->add_setting(
		'buddy_classic_adminbar_layout',
		array(
			// Full Width, or Float Right in the Classic (3.0) style, as in BuddyBoss 3.0.
			'default'           => buddy_classic_default_adminbar_layout(),
			'sanitize_callback' => 'buddy_classic_sanitize_adminbar_dropdown',
			'capability'        => 'edit_theme_options',
		)
	);
	$wp_customize->add_control(
		'buddy_classic_adminbar_layout',
		array(
			'label'   => __( 'Toolbar layout', 'buddy-classic' ),
			'section' => 'buddy_classic_adminbar_section',
			'type'    => 'select',
			'choices' => buddy_classic_adminbar_layouts(),
		)
	);
}
add_action( 'customize_register', 'buddy_classic_customize_register' );

/*************************************************************
 * 3 - UTILITY AND SANITIZE FUNCTIONS
 */

/**
 * The fonts offered for the site title, slides, headings and body text.
 *
 * @since BuddyBoss 3.1
 *
 * @return array<string, string> Key => font name.
 */
function buddy_classic_customizer_default_fonts() {
	return array(
		'opensans'  => 'Open Sans',
		'arial'     => 'Arial',
		'helvetica' => 'Helvetica',
		'verdana'   => 'Verdana',
		'lucida'    => 'Lucida Sans Unicode',
		'trebuchet' => 'Trebuchet MS',
		'tahoma'    => 'Tahoma',
		'georgia'   => 'Georgia',
		'palatino'  => 'Palatino Linotype',
		'times'     => 'Times New Roman',
		'courier'   => 'Courier New',
	);
}

/**
 * Sanitizes a font key.
 *
 * @since BuddyBoss 3.1
 *
 * @param mixed $input Font key.
 * @return string A key of buddy_classic_customizer_default_fonts(), or '' (style default).
 */
function buddy_classic_sanitize_font_dropdown( $input ) {
	return ( is_string( $input ) && array_key_exists( $input, buddy_classic_customizer_default_fonts() ) ) ? $input : '';
}

/**
 * Sanitizes the navigation bar width.
 *
 * @since 1.0.0
 *
 * @param mixed $input Value.
 * @return string 'full' or 'boxed'.
 */
function buddy_classic_sanitize_nav_width( $input ) {
	return 'boxed' === $input ? 'boxed' : 'full';
}

/**
 * The corner choices of a navigation bar as wide as the page.
 *
 * '' is the style's own radius (that of its buttons and tabs, 3 pixels in
 * both styles that ship), '0' square, any other number a radius in pixels.
 *
 * @since 1.2.0
 *
 * @return array<int|string, string> Value => label (PHP stores the numbers as integer keys).
 */
function buddy_classic_nav_radius_choices() {
	$choices = array(
		''  => __( 'Rounded (theme default)', 'buddy-classic' ),
		'0' => __( 'Square', 'buddy-classic' ),
	);

	foreach ( array( 2, 4, 6, 8, 10, 12, 16, 20 ) as $px ) {
		/* translators: %d: corner radius in pixels. */
		$choices[ (string) $px ] = sprintf( _n( '%d pixel', '%d pixels', $px, 'buddy-classic' ), $px );
	}

	return $choices;
}

/**
 * Sanitizes the corner radius of a navigation bar as wide as the page.
 *
 * Takes a value of the list or any whole number of pixels (e.g. from WP-CLI);
 * "square" is 0, numbers are kept between 0 and 30. Anything else is the
 * style default.
 *
 * @since 1.2.0
 *
 * @param mixed $input Value.
 * @return string '' (style default), or a number of pixels from '0' to '30'.
 */
function buddy_classic_sanitize_nav_radius( $input ) {
	if ( is_string( $input ) ) {
		$input = strtolower( trim( $input ) );
		if ( 'square' === $input ) {
			return '0';
		}
		// "8" or "8px".
		$input = preg_match( '/^\d+(px)?$/', $input ) ? (int) $input : null;
	}

	if ( ! is_int( $input ) || $input < 0 ) {
		return '';
	}

	return (string) min( 30, $input );
}

/**
 * CSS font stack for a font key.
 *
 * Safe in a stylesheet: the name comes from the fixed font list.
 *
 * @since 1.0.0
 *
 * @param string $key Font key.
 * @return string Font stack, or '' for an unknown key.
 */
function buddy_classic_font_stack( $key ) {
	$fonts = buddy_classic_customizer_default_fonts();

	return isset( $fonts[ $key ] ) ? "'" . $fonts[ $key ] . "', sans-serif" : '';
}

/**
 * Font stack for one of the font settings.
 *
 * @since BuddyBoss 3.1
 *
 * @param string $fontkey Theme mod that holds the font key.
 * @return string CSS font-family value, or '' to keep the style's font.
 */
function buddy_classic_get_fontstack( $fontkey ) {
	$stack = buddy_classic_font_stack( (string) get_theme_mod( $fontkey, '' ) );

	if ( '' !== $stack ) {
		return $stack;
	}

	// Nothing chosen: Open Sans in the default style, as in BuddyBoss 3.1; other styles keep their stylesheets' fonts.
	return buddy_classic_is_style( 'default' ) ? buddy_classic_font_stack( 'opensans' ) : '';
}

/**
 * The Toolbar layouts.
 *
 * @since 1.0.0
 *
 * @return array<string, string> Key => label.
 */
function buddy_classic_adminbar_layouts() {
	return array(
		'fixed'    => __( 'Full width', 'buddy-classic' ),
		'floating' => __( 'Float right', 'buddy-classic' ),
	);
}

/**
 * Sanitizes the Toolbar layout.
 *
 * @since BuddyBoss 3.1.1
 *
 * @param mixed $input Layout key.
 * @return string 'fixed', 'floating' or ''.
 */
function buddy_classic_sanitize_adminbar_dropdown( $input ) {
	return ( is_string( $input ) && in_array( $input, array( 'fixed', 'floating' ), true ) ) ? $input : '';
}

/**
 * Sanitizes a checkbox.
 *
 * @since 1.0.0
 *
 * @param mixed $input Value.
 * @return bool
 */
function buddy_classic_sanitize_checkbox( $input ) {
	return (bool) $input && 'false' !== $input;
}

/**
 * Sanitizes the footer text: plain text with links and bold or italic text.
 *
 * @since 1.0.0
 *
 * @param mixed $input Text.
 * @return string
 */
function buddy_classic_sanitize_footer_text( $input ) {
	$allowed = array(
		'a'      => array(
			'href'   => true,
			'title'  => true,
			'rel'    => true,
			'target' => true,
		),
		'strong' => array(),
		'em'     => array(),
		'b'      => array(),
		'i'      => array(),
		'br'     => array(),
		'span'   => array( 'class' => true ),
	);

	return trim( wp_kses( (string) $input, $allowed ) );
}

/**
 * Whether the homepage slideshow is on, whoever runs it (for the slide options).
 *
 * @since 1.0.0
 *
 * @return bool
 */
function buddy_classic_customizer_slides_active() {
	return buddy_classic_slides_active();
}

/**
 * The social networks of the footer icons, as key => label.
 *
 * Google+ closed in 2019; its link is no longer offered or shown, but a saved
 * value is kept.
 *
 * @since 1.0.0
 *
 * @return array<string, string>
 */
function buddy_classic_social_networks() {
	return array(
		'facebook'  => __( 'Facebook', 'buddy-classic' ),
		'twitter'   => __( 'X (Twitter)', 'buddy-classic' ),
		'linkedin'  => __( 'LinkedIn', 'buddy-classic' ),
		'youtube'   => __( 'YouTube', 'buddy-classic' ),
		'instagram' => __( 'Instagram', 'buddy-classic' ),
		'pinterest' => __( 'Pinterest', 'buddy-classic' ),
		'email'     => __( 'Email address', 'buddy-classic' ),
	);
}
