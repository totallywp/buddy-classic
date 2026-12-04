<?php
/**
 * @package WordPress
 * @subpackage Buddy_Classic
 * @since BuddyBoss 3.1
 */

/**
 * TABLE OF CONTENTS
 * ************************************************************
 * 1 - INIT FUNCTIONS
 * 2 - CUSTOMIZER OPTIONS
 * 3 - CUSTOMIZER UTILITY FUNCTIONS
 * 4 - CUSTOMIZER CSS OUPUT
 */


/*************************************************************
 * 1 - INIT FUNCTIONS
 */

/**
 * Load customizer javascript
 *
 * @since  BuddyBoss 3.1
 */
function buddy_classic_customizer_live_preview() {
	// load script in Preview only
	wp_enqueue_script( 'buddy_classic_theme_customizer', get_template_directory_uri() . '/inc/customizer/js/customizer.js', array( 'jquery', 'customize-preview' ), BUDDY_CLASSIC_VERSION, true );
}
add_action( 'customize_preview_init', 'buddy_classic_customizer_live_preview' );

/*************************************************************
 * 2 - CUSTOMIZER OPTIONS
 */

/**
 * Sets up theme customizer
 *
 * @since  BuddyBoss 3.1
 */
function buddy_classic_customize_register( $wp_customize ) {

	/****************************** STYLE */

	/**
	 * Add Style Section
	 *
	 * Picks one of the looks in css/styles/ (see inc/styles.php). A style
	 * swaps whole stylesheets, so the preview reloads.
	 *
	 * @since 0.9.0
	 */

	$wp_customize->add_section(
		'buddy_classic_style_section',
		array(
			'title'       => __( 'Style', 'buddy-classic' ),
			'priority'    => 25,
			'description' => __( 'The overall look of the theme. The colour, font and Toolbar settings apply to every style.', 'buddy-classic' ),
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

	/****************************** LOGO */

	/**
	 * Add Logo Section
	 * Replaces the old logo upload from the theme settings page
	 *
	 * @since BuddyBoss 3.1
	 */

	$wp_customize->add_section(
		'buddy_classic_logo_section',
		array(
			'title'       => __( 'Logo', 'buddy-classic' ),
			'priority'    => 30,
			'description' => 'Upload logo in place of site title and tagline.',
		)
	);

		// Logo Upload
		$wp_customize->add_setting(
			'buddy_classic_logo',
			array(
				'transport'         => 'postMessage',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Image_Control(
				$wp_customize,
				'buddy_classic_logo',
				array(
					'label'    => __( 'Logo', 'buddy-classic' ),
					'section'  => 'buddy_classic_logo_section',
					'settings' => 'buddy_classic_logo',
				)
			)
		);

	/****************************** ADMIN BAR */

	/**
	 * Add Toolbar Section
	 *
	 * @since BuddyBoss 3.1.1
	 */

	$wp_customize->add_section(
		'buddy_classic_adminbar_section',
		array(
			'title'       => __( 'WordPress Toolbar', 'buddy-classic' ),
			'priority'    => 40,
			'description' => __( 'Dock a full-width Toolbar to the top of the page, or float it to the right.', 'buddy-classic' ),
		)
	);

		// Toolbar layout
		$wp_customize->add_setting(
			'buddy_classic_adminbar_layout',
			array(
				// Full Width, or Float Right in the Classic (3.0) style, as in BuddyBoss 3.0.
				'default'           => buddy_classic_default_adminbar_layout(),
				'sanitize_callback' => 'buddy_classic_sanitize_adminbar_dropdown',
			)
		);
		$wp_customize->add_control(
			'buddy_classic_adminbar_layout',
			array(
				'label'    => __( 'Toolbar Layout', 'buddy-classic' ),
				'section'  => 'buddy_classic_adminbar_section',
				'priority' => 1,
				'type'     => 'select',
				'choices'  => array(
					'fixed'    => 'Full Width',
					'floating' => 'Float Right',
				),
			)
		);

	/****************************** COLORS > LAYOUT */

	/**
	 * Add Colors > Layout Section
	 *
	 * @since BuddyBoss 3.1
	 */

	$wp_customize->add_section(
		'buddy_classic_colors_layout_section',
		array(
			'title'       => __( 'Colors &rarr; Layout', 'buddy-classic' ),
			'priority'    => 50,
			'description' => __( 'Select your color scheme. To preview in mobile, just collapse the width of this browser window.', 'buddy-classic' ),
		)
	);

		// Toolbar Background Color
		$wp_customize->add_setting(
			'buddy_classic_adminbar_bg_color',
			array(
				'default'           => '#555',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'sanitize_hex_color',
				'capability'        => 'edit_theme_options',
				'type'              => 'option',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				'buddy_classic_adminbar_bg_color',
				array(
					'label'    => __( 'WordPress Toolbar', 'buddy-classic' ),
					'section'  => 'buddy_classic_colors_layout_section',
					'settings' => 'buddy_classic_adminbar_bg_color',
					'priority' => 1,
				)
			)
		);

		// Header Background Color
		$wp_customize->add_setting(
			'buddy_classic_header_bg_color',
			array(
				'default'           => '#fff',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'sanitize_hex_color',
				'capability'        => 'edit_theme_options',
				'type'              => 'option',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				'buddy_classic_header_bg_color',
				array(
					'label'    => __( 'Header', 'buddy-classic' ),
					'section'  => 'buddy_classic_colors_layout_section',
					'settings' => 'buddy_classic_header_bg_color',
					'priority' => 2,
				)
			)
		);

		// Navigation Color
		$wp_customize->add_setting(
			'buddy_classic_navigation_color',
			array(
				'default'           => '#1db4da',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'sanitize_hex_color',
				'capability'        => 'edit_theme_options',
				'type'              => 'option',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				'buddy_classic_navigation_color',
				array(
					'label'    => __( 'Navigation', 'buddy-classic' ),
					'section'  => 'buddy_classic_colors_layout_section',
					'settings' => 'buddy_classic_navigation_color',
					'priority' => 3,
				)
			)
		);

		// Links & Buttons Color
		$wp_customize->add_setting(
			'buddy_classic_links_color',
			array(
				'default'           => '#1db4da',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'sanitize_hex_color',
				'capability'        => 'edit_theme_options',
				'type'              => 'option',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				'buddy_classic_links_color',
				array(
					'label'    => __( 'Links &amp; Buttons', 'buddy-classic' ),
					'section'  => 'buddy_classic_colors_layout_section',
					'settings' => 'buddy_classic_links_color',
					'priority' => 4,
				)
			)
		);

		// Icons & Indicators Color
		$wp_customize->add_setting(
			'buddy_classic_icon_color',
			array(
				'default'           => '#1db4da',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'sanitize_hex_color',
				'capability'        => 'edit_theme_options',
				'type'              => 'option',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				'buddy_classic_icon_color',
				array(
					'label'    => __( 'Icons & Indicators', 'buddy-classic' ),
					'section'  => 'buddy_classic_colors_layout_section',
					'settings' => 'buddy_classic_icon_color',
					'priority' => 5,
				)
			)
		);

		// Body Background Color
		$wp_customize->add_setting(
			'buddy_classic_body_bg_color',
			array(
				'default'           => '#fff',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'sanitize_hex_color',
				'capability'        => 'edit_theme_options',
				'type'              => 'option',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				'buddy_classic_body_bg_color',
				array(
					'label'    => __( 'Background (large screens)', 'buddy-classic' ),
					'section'  => 'buddy_classic_colors_layout_section',
					'settings' => 'buddy_classic_body_bg_color',
					'priority' => 6,
				)
			)
		);

		// 1st Footer Background Color
		$wp_customize->add_setting(
			'buddy_classic_footer_top_bg_color',
			array(
				'default'           => '#f5f6f7',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'sanitize_hex_color',
				'capability'        => 'edit_theme_options',
				'type'              => 'option',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				'buddy_classic_footer_top_bg_color',
				array(
					'label'    => __( 'Footer #1 (widget area)', 'buddy-classic' ),
					'section'  => 'buddy_classic_colors_layout_section',
					'settings' => 'buddy_classic_footer_top_bg_color',
					'priority' => 7,
				)
			)
		);

		// 2nd Footer Background Color
		$wp_customize->add_setting(
			'buddy_classic_footer_bottom_bg_color',
			array(
				'default'           => '#242424',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'sanitize_hex_color',
				'capability'        => 'edit_theme_options',
				'type'              => 'option',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				'buddy_classic_footer_bottom_bg_color',
				array(
					'label'    => __( 'Footer #2', 'buddy-classic' ),
					'section'  => 'buddy_classic_colors_layout_section',
					'settings' => 'buddy_classic_footer_bottom_bg_color',
					'priority' => 8,
				)
			)
		);

	/****************************** COLORS > TEXT */

	/**
	 * Add Colors > Text Section
	 *
	 * @since BuddyBoss 3.1
	 */

	$wp_customize->add_section(
		'buddy_classic_colors_text_section',
		array(
			'title'       => __( 'Colors &rarr; Text', 'buddy-classic' ),
			'priority'    => 60,
			'description' => __( 'Text color options. To preview in mobile, just collapse the width of this browser window.', 'buddy-classic' ),
		)
	);

		// Site Title & Tagline Color
		$wp_customize->add_setting(
			'buddy_classic_site_title_color',
			array(
				'default'           => '#666',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'sanitize_hex_color',
				'capability'        => 'edit_theme_options',
				'type'              => 'option',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				'buddy_classic_site_title_color',
				array(
					'label'    => __( 'Site Title &amp; Tagline', 'buddy-classic' ),
					'section'  => 'buddy_classic_colors_text_section',
					'settings' => 'buddy_classic_site_title_color',
					'priority' => 1,
				)
			)
		);

		// Slideshow Text Color
		$wp_customize->add_setting(
			'buddy_classic_slideshow_font_color',
			array(
				'default'           => '#fff',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'sanitize_hex_color',
				'capability'        => 'edit_theme_options',
				'type'              => 'option',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				'buddy_classic_slideshow_font_color',
				array(
					'label'    => __( 'Slide Titles', 'buddy-classic' ),
					'section'  => 'buddy_classic_colors_text_section',
					'settings' => 'buddy_classic_slideshow_font_color',
					'priority' => 2,
				)
			)
		);

		// Heading Text Color

		$wp_customize->add_setting(
			'buddy_classic_heading_font_color',
			array(
				'default'           => '#555',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'sanitize_hex_color',
				'capability'        => 'edit_theme_options',
				'type'              => 'option',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				'buddy_classic_heading_font_color',
				array(
					'label'    => __( 'Headings', 'buddy-classic' ),
					'section'  => 'buddy_classic_colors_text_section',
					'settings' => 'buddy_classic_heading_font_color',
					'priority' => 3,
				)
			)
		);

		// Body Text Color
		$wp_customize->add_setting(
			'buddy_classic_body_font_color',
			array(
				'default'           => '#333',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'sanitize_hex_color',
				'capability'        => 'edit_theme_options',
				'type'              => 'option',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				'buddy_classic_body_font_color',
				array(
					'label'    => __( 'Body Content', 'buddy-classic' ),
					'section'  => 'buddy_classic_colors_text_section',
					'settings' => 'buddy_classic_body_font_color',
					'priority' => 4,
				)
			)
		);

	/****************************** TYPOGRAPHY */

	/**
	 * Add Typography Section
	 *
	 * @since BuddyBoss 3.1
	 */

	$wp_customize->add_section(
		'buddy_classic_body_font_section',
		array(
			'title'       => __( 'Typography', 'buddy-classic' ),
			'priority'    => 70,
			'description' => __( 'Select your desired fonts.', 'buddy-classic' ),
		)
	);

		// Site Title Font
		$wp_customize->add_setting(
			'buddy_classic_site_title_font_family',
			array(
				'default'           => 'helvetica',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'buddy_classic_sanitize_font_dropdown',
			)
		);
		$wp_customize->add_control(
			'buddy_classic_site_title_font_family',
			array(
				'label'    => __( 'Site Title', 'buddy-classic' ),
				'section'  => 'buddy_classic_body_font_section',
				'priority' => 1,
				'type'     => 'select',
				'choices'  => buddy_classic_customizer_default_fonts(),
			)
		);

		// Slideshow Title Font
		$wp_customize->add_setting(
			'buddy_classic_slideshow_font_family',
			array(
				'default'           => 'helvetica',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'buddy_classic_sanitize_font_dropdown',
			)
		);
		$wp_customize->add_control(
			'buddy_classic_slideshow_font_family',
			array(
				'label'    => __( 'Slide Titles', 'buddy-classic' ),
				'section'  => 'buddy_classic_body_font_section',
				'priority' => 2,
				'type'     => 'select',
				'choices'  => buddy_classic_customizer_default_fonts(),
			)
		);

		// Heading Font
		$wp_customize->add_setting(
			'buddy_classic_heading_font_family',
			array(
				'default'           => 'opensans',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'buddy_classic_sanitize_font_dropdown',
			)
		);
		$wp_customize->add_control(
			'buddy_classic_heading_font_family',
			array(
				'label'    => __( 'Headings', 'buddy-classic' ),
				'section'  => 'buddy_classic_body_font_section',
				'priority' => 3,
				'type'     => 'select',
				'choices'  => buddy_classic_customizer_default_fonts(),
			)
		);

		// Body Font
		$wp_customize->add_setting(
			'buddy_classic_body_font_family',
			array(
				'default'           => 'opensans',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'buddy_classic_sanitize_font_dropdown',
			)
		);
		$wp_customize->add_control(
			'buddy_classic_body_font_family',
			array(
				'label'    => __( 'Body Content', 'buddy-classic' ),
				'section'  => 'buddy_classic_body_font_section',
				'priority' => 4,
				'type'     => 'select',
				'choices'  => buddy_classic_customizer_default_fonts(),
			)
		);

	/****************************** SOCIAL MEDIA LINKS */

	/**
	 * Add Social Media Links Section
	 *
	 * @since BuddyBoss 3.1
	 */

	$wp_customize->add_section(
		'buddy_classic_social_section',
		array(
			'title'       => __( 'Social Media Links', 'buddy-classic' ),
			'priority'    => 80,
			'description' => __( 'Social media links will display in the footer after you click Save &amp; Publish.', 'buddy-classic' ),
		)
	);

		// Facebook
		$wp_customize->add_setting(
			'buddy_classic_link_facebook',
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			'buddy_classic_link_facebook',
			array(
				'label'    => __( 'Facebook', 'buddy-classic' ),
				'section'  => 'buddy_classic_social_section',
				'type'     => 'text',
				'priority' => 1,
			)
		);

		// Twitter
		$wp_customize->add_setting(
			'buddy_classic_link_twitter',
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			'buddy_classic_link_twitter',
			array(
				'label'    => __( 'Twitter', 'buddy-classic' ),
				'section'  => 'buddy_classic_social_section',
				'type'     => 'text',
				'priority' => 2,
			)
		);

		// LinkedIn
		$wp_customize->add_setting(
			'buddy_classic_link_linkedin',
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			'buddy_classic_link_linkedin',
			array(
				'label'    => __( 'LinkedIn', 'buddy-classic' ),
				'section'  => 'buddy_classic_social_section',
				'type'     => 'text',
				'priority' => 3,
			)
		);

		// Google+
		$wp_customize->add_setting(
			'buddy_classic_link_googleplus',
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			'buddy_classic_link_googleplus',
			array(
				'label'    => __( 'Google+', 'buddy-classic' ),
				'section'  => 'buddy_classic_social_section',
				'type'     => 'text',
				'priority' => 4,
			)
		);

		// Youtube
		$wp_customize->add_setting(
			'buddy_classic_link_youtube',
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			'buddy_classic_link_youtube',
			array(
				'label'    => __( 'Youtube', 'buddy-classic' ),
				'section'  => 'buddy_classic_social_section',
				'type'     => 'text',
				'priority' => 5,
			)
		);

		// Instagram
		$wp_customize->add_setting(
			'buddy_classic_link_instagram',
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			'buddy_classic_link_instagram',
			array(
				'label'    => __( 'Instagram', 'buddy-classic' ),
				'section'  => 'buddy_classic_social_section',
				'type'     => 'text',
				'priority' => 6,
			)
		);

		// Pinterest
		$wp_customize->add_setting(
			'buddy_classic_link_pinterest',
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			'buddy_classic_link_pinterest',
			array(
				'label'    => __( 'Pinterest', 'buddy-classic' ),
				'section'  => 'buddy_classic_social_section',
				'type'     => 'text',
				'priority' => 7,
			)
		);

		// Email Address
		$wp_customize->add_setting(
			'buddy_classic_link_email',
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_email',
			)
		);
		$wp_customize->add_control(
			'buddy_classic_link_email',
			array(
				'label'    => __( 'Email Address', 'buddy-classic' ),
				'section'  => 'buddy_classic_social_section',
				'type'     => 'text',
				'priority' => 8,
			)
		);
} // End of the Customizer function

add_action( 'customize_register', 'buddy_classic_customize_register' );


/*************************************************************
 * 3 - CUSTOMIZER UTILITY FUNCTIONS
 */

/**
 * Returns default fonts
 *
 * @since  BuddyBoss 3.1
 */
function buddy_classic_customizer_default_fonts() {
	// Websafe font reference: http://www.w3schools.com/cssref/css_websafe_fonts.asp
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
 * Sanitize font dropdown data
 *
 * @param  [type] $input [description]
 * @return [type]        [description]
 *
 * @since  BuddyBoss 3.1
 */
function buddy_classic_sanitize_font_dropdown( $input ) {
	$valid = buddy_classic_customizer_default_fonts();

	if ( array_key_exists( $input, $valid ) ) {
		return $input;
	} else {
		return '';
	}
}

/**
 * Get font stack for font key and escapes data
 *
 * The result is safe in a <style> block: the font names come from
 * buddy_classic_customizer_default_fonts(), never from the stored value.
 *
 * @param  string $fontkey Theme mod that holds the font key.
 * @return string CSS font-family value.
 *
 * @since  BuddyBoss 3.1
 */
function buddy_classic_get_fontstack( $fontkey ) {
	$fonts = buddy_classic_customizer_default_fonts();
	$key   = get_theme_mod( $fontkey );

	if ( ! empty( $key ) && ! empty( $fonts[ $key ] ) ) {
		return "'" . esc_attr( $fonts[ $key ] ) . "', sans-serif";
	} elseif ( ! buddy_classic_is_style( 'default' ) ) {
		// Nothing chosen: other styles keep the fonts of their own stylesheets.
		return '';
	} else {
		return "'Open Sans', sans-serif";
	}
}

/**
 * Sanitize text input data
 *
 * @since  BuddyBoss 3.1
 */
function buddy_classic_sanitize_text( $input ) {
	return wp_kses_post( force_balance_tags( $input ) );
}


/**
 * Sanitize adminbar dropdown data
 *
 * @param  [type] $input [description]
 * @return [type]        [description]
 *
 * @since  BuddyBoss 3.1.1
 */
function buddy_classic_sanitize_adminbar_dropdown( $input ) {
	$valid = array(
		'fixed'    => 'Full Width',
		'floating' => 'Float Right',
	);

	if ( array_key_exists( $input, $valid ) ) {
		return $input;
	} else {
		return '';
	}
}


/*************************************************************
 * 4 - CUSTOMIZER CSS OUPUT
 */

// Custom CSS For Customizer
function buddy_classic_customizer_css() {
	?>

	<style type="text/css">

		/* Header Background color */
		.site-header {
			background-color: <?php echo esc_attr( (string) sanitize_hex_color( get_option( 'buddy_classic_header_bg_color' ) ) ); ?>;
		}
	
		/* Links & Buttons color */
		a {
			color: <?php echo esc_attr( (string) sanitize_hex_color( get_option( 'buddy_classic_links_color' ) ) ); ?>;
		}
		button,
		input[type="submit"],
		input[type="button"],
		input[type="reset"],
		article.post-password-required input[type=submit],
		a.comment-reply-link,
		a.comment-edit-link,
		li.bypostauthor cite span,
		a.button, #buddypress ul.button-nav li a,
		#buddypress div.generic-button a,
		#buddypress .comment-reply-link,
		.entry-header .entry-title a.button,
		a.bp-title-button,
		#buddypress div.activity-comments form input[disabled] {
			background-color: <?php echo esc_attr( (string) sanitize_hex_color( get_option( 'buddy_classic_links_color' ) ) ); ?>;
		}

		/* Heading Text color */
		h1, h2, h3, h4, h5, h6 {
			color: <?php echo esc_attr( (string) sanitize_hex_color( get_option( 'buddy_classic_heading_font_color' ) ) ); ?>;
		}

		/* Site Title & Tagline color */
		.site-header h1.site-title,
		.site-header h1.site-title a,
		.site-header p.site-description {
			color: <?php echo esc_attr( (string) sanitize_hex_color( get_option( 'buddy_classic_site_title_color' ) ) ); ?>;
		}

		/* Slideshow Text color */
		#fwslider .title,
		#fwslider .description {
			color: <?php echo esc_attr( (string) sanitize_hex_color( get_option( 'buddy_classic_slideshow_font_color' ) ) ); ?>;
		}

		/* Icons & Indicators color */
		#fwslider .progress,
		#fwslider .readmore a,
		.pagination .current,
		.bbp-pagination-links span {
			background-color: <?php echo esc_attr( (string) sanitize_hex_color( get_option( 'buddy_classic_icon_color' ) ) ); ?>;
		}
		.bbp-topics-front ul.super-sticky div.bbp-topic-title-content:before,
		.bbp-topics ul.super-sticky div.bbp-topic-title-content:before,
		.bbp-topics ul.sticky div.bbp-topic-title-content:before,
		.bbp-forum-content ul.sticky:before {
			color: <?php echo esc_attr( (string) sanitize_hex_color( get_option( 'buddy_classic_icon_color' ) ) ); ?>;
		}		

		/* 1st Footer Background Color */
		div.footer-inner-top {
			background-color: <?php echo esc_attr( (string) sanitize_hex_color( get_option( 'buddy_classic_footer_top_bg_color' ) ) ); ?>;
		}

		/* 2nd Footer Background Color */
		div.footer-inner-bottom {
			background-color: <?php echo esc_attr( (string) sanitize_hex_color( get_option( 'buddy_classic_footer_bottom_bg_color' ) ) ); ?>;
		}

		/* Body Text color */
		body {
			color: <?php echo esc_attr( (string) sanitize_hex_color( get_option( 'buddy_classic_body_font_color' ) ) ); ?>;
		}

		/* Fonts */
		<?php
		$buddy_classic_font_rules = array(
			'body'                       => 'buddy_classic_body_font_family',
			'h1, h2, h3, h4, h5, h6'     => 'buddy_classic_heading_font_family',
			'.site-header h1.site-title' => 'buddy_classic_site_title_font_family',
			'#fwslider .slide .title'    => 'buddy_classic_slideshow_font_family',
		);
		foreach ( $buddy_classic_font_rules as $buddy_classic_selector => $buddy_classic_font_mod ) {
			$buddy_classic_stack = buddy_classic_get_fontstack( $buddy_classic_font_mod );
			if ( '' !== $buddy_classic_stack ) {
				// Selector is a literal above; the font stack comes from the fixed font list (HTML escaping would break the quotes).
				echo "\t\t" . $buddy_classic_selector . " {\n\t\t\tfont-family: " . $buddy_classic_stack . ";\n\t\t}\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- see the comment above.
			}
		}
		?>

		@media screen and (max-width: 720px) {
			
			/* Navigation color */
			#main-wrap #mobile-header {
				background-color: <?php echo esc_attr( (string) sanitize_hex_color( get_option( 'buddy_classic_navigation_color' ) ) ); ?>;
			}
			/* Icons & Indicators color */
			#buddypress div.item-list-tabs ul li.current,
			#buddypress div.item-list-tabs ul li.selected,
			#buddypress div#group-create-tabs ul li.current,
			#buddypress div#group-create-tabs ul li.selected,
			#buddypress #mobile-item-nav ul li:active,
			#buddypress #mobile-item-nav ul li.current,
			#buddypress #mobile-item-nav ul li.selected,
			#buddypress .activity-list li.load-more a {
				background-color: <?php echo esc_attr( (string) sanitize_hex_color( get_option( 'buddy_classic_icon_color' ) ) ); ?>;
			}
		}
		@media screen and (min-width: 721px) {

			/* WordPress Toolbar color */
			#wpadminbar,
			#wpadminbar .ab-top-menu,
			#wpadminbar .ab-top-secondary,
			#wpadminbar .menupop .ab-sub-wrapper {
				background-color: <?php echo esc_attr( (string) sanitize_hex_color( get_option( 'buddy_classic_adminbar_bg_color' ) ) ); ?>;
			}
			
			/* Navigation color */
			.main-navigation,
			.main-navigation ul.nav-menu {
				background-color: <?php echo esc_attr( (string) sanitize_hex_color( get_option( 'buddy_classic_navigation_color' ) ) ); ?>;
			}

			/* Icons & Indicators color */
			#buddypress div#subnav.item-list-tabs ul li a span,
			#buddypress .dir-form div.item-list-tabs ul li a span,
			.bp-legacy div#item-body div.item-list-tabs ul li a span,
			#buddypress div#item-nav .item-list-tabs ul li a span {
				background-color: <?php echo esc_attr( (string) sanitize_hex_color( get_option( 'buddy_classic_icon_color' ) ) ); ?>;
			}
			#whats-new-pic {
				color: <?php echo esc_attr( (string) sanitize_hex_color( get_option( 'buddy_classic_icon_color' ) ) ); ?>;
			}

			/* Body Background color */
			body #main-wrap {
				background-color: <?php echo esc_attr( (string) sanitize_hex_color( get_option( 'buddy_classic_body_bg_color' ) ) ); ?>;
			}
		}
	</style>

	<?php
	if ( buddy_classic_is_style( 'classic-306' ) ) {
		buddy_classic_customizer_css_classic_306();
	}
} // End of the Customizer CSS

/**
 * Customizer colours in the Classic (3.0) style.
 *
 * The rules above set background colours. The 3.0.6 stylesheets draw buttons
 * and the phone header with gradients, which would hide them, and use dark
 * text on light buttons. For each colour that is set, this removes the
 * gradient and lightens the text. Nothing is printed for unset colours, so the
 * style keeps its own look until a colour is chosen.
 *
 * @since 0.9.0
 */
function buddy_classic_customizer_css_classic_306() {
	$links = (string) sanitize_hex_color( get_option( 'buddy_classic_links_color' ) );
	$nav   = (string) sanitize_hex_color( get_option( 'buddy_classic_navigation_color' ) );
	$icons = (string) sanitize_hex_color( get_option( 'buddy_classic_icon_color' ) );

	if ( '' === $links && '' === $nav && '' === $icons ) {
		return;
	}
	?>
	<style type="text/css">
	<?php if ( '' !== $links ) : ?>
		/* Links & Buttons colour on the 3.0 buttons (desktop and phone rules) */
		<?php
		$buddy_classic_buttons = array(
			'button',
			'input[type="submit"]',
			'input[type="button"]',
			'input[type="reset"]',
			'a.comment-reply-link',
			'a.comment-edit-link',
			'a.button',
			'#buddypress button',
			'#buddypress a.button',
			'#buddypress input[type=submit]',
			'#buddypress input[type=button]',
			'#buddypress ul.button-nav li a',
			'#buddypress div.generic-button a',
			'#buddypress .comment-reply-link',
			'#buddypress .activity-list li.load-more a',
			'#bbpress-forums button',
			'.entry-header .entry-title a.button',
			'a.bp-title-button',
		);
		$buddy_classic_hover   = array_map(
			static function ( $selector ) {
				return $selector . ':hover';
			},
			$buddy_classic_buttons
		);
		// Literal selectors from the list above.
		echo implode( ",\n\t\t", array_merge( $buddy_classic_buttons, $buddy_classic_hover ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed selectors.
		?>
		{
			background-color: <?php echo esc_attr( $links ); ?>;
			background-image: linear-gradient(to bottom, rgba(255, 255, 255, 0.15), rgba(0, 0, 0, 0.08));
			border-color: rgba(0, 0, 0, 0.2);
			color: #fff;
			text-shadow: none;
		}
		<?php echo implode( ",\n\t\t", $buddy_classic_hover ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed selectors. ?>
		{
			background-image: linear-gradient(to bottom, rgba(255, 255, 255, 0.25), rgba(0, 0, 0, 0.02));
		}
		#buddypress div#item-nav .item-list-tabs ul li a,
		#buddypress .activity-header a,
		.site-content .entry-title a {
			color: <?php echo esc_attr( $links ); ?>;
		}
	<?php endif; ?>
	<?php if ( '' !== $nav ) : ?>
		/* Navigation colour on the 3.0 phone header */
		#main-wrap #mobile-header {
			background-color: <?php echo esc_attr( $nav ); ?>;
			background-image: linear-gradient(to bottom, rgba(255, 255, 255, 0.08), rgba(0, 0, 0, 0.08));
		}
	<?php endif; ?>
	<?php if ( '' !== $icons ) : ?>
		/* Icons & Indicators colour on the 3.0 tab counts */
		@media screen and (min-width: 721px) {
			#buddypress div#subnav.item-list-tabs ul li a span,
			#buddypress .dir-form div.item-list-tabs ul li a span,
			.bp-legacy div#item-body div.item-list-tabs ul li a span,
			#buddypress div#item-nav .item-list-tabs ul li a span {
				border-color: <?php echo esc_attr( $icons ); ?>;
				color: #fff;
			}
		}
	<?php endif; ?>
	</style>
	<?php
}

add_action( 'wp_head', 'buddy_classic_customizer_css' );

?>