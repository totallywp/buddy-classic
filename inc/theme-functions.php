<?php
/**
 * @package Buddy_Classic
 */

/**
 * Sets up the content width value based on the theme's design and stylesheet.
 */
if ( ! isset( $content_width ) ) {
	$content_width = 625;
}

/**
 * Sets up theme defaults and registers the various WordPress features that Buddy Classic supports.
 *
 * @uses load_theme_textdomain() For translation/localization support.
 * @uses add_editor_style() To add a Visual Editor stylesheet.
 * @uses add_theme_support() To add support for post thumbnails and automatic feed links.
 * @uses register_nav_menu() To add support for navigation menus.
 * @uses set_post_thumbnail_size() To set a custom post thumbnail size.
 *
 * @since BuddyBoss 1.0
 */
function buddy_classic_setup() {
	/*
	 * Makes Buddy Classic available for translation.
	 */
	load_theme_textdomain( 'buddy-classic', get_template_directory() . '/languages' );

	// This theme styles the visual editor with editor-style.css to match the theme style.
	add_editor_style();

	// Adds RSS feed links to <head> for posts and comments.
	add_theme_support( 'automatic-feed-links' );

	// Let WordPress print the <title> tag.
	add_theme_support( 'title-tag' );

	// HTML5 markup where the theme's CSS does not depend on the old markup.
	// Not for the search and comment forms (the CSS styles their
	// input[type="text"] fields) or galleries (styled as dl.gallery-item).
	add_theme_support( 'html5', array( 'comment-list', 'caption', 'style', 'script', 'navigation-widgets' ) );

	// Edit widgets in the Customizer without reloading the whole preview.
	add_theme_support( 'customize-selective-refresh-widgets' );

	// The theme's own admin bar styles position the page, so core must not
	// add its "bump" margin.
	add_theme_support( 'admin-bar', array( 'callback' => '__return_false' ) );

	// Declare theme support for WooCommerce
	add_theme_support( 'woocommerce' );

	// Adds wp_nav_menu() in two locations with BuddyPress deactivated.
		register_nav_menus(
			array(
				'primary-menu'   => __( 'Primary Menu', 'buddy-classic' ),
				'secondary-menu' => __( 'Footer Menu', 'buddy-classic' ),
			)
		);
	// Adds wp_nav_menu() in two additional locations with BuddyPress activated.
	if ( function_exists( 'bp_is_active' ) ) {
		register_nav_menus(
			array(
				'profile-menu' => __( 'Profile: Extra Links', 'buddy-classic' ),
				'group-menu'   => __( 'Group: Extra Links', 'buddy-classic' ),
			)
		);
	}

	// This theme uses a custom image size for featured images, displayed on "standard" posts.
	add_theme_support( 'post-thumbnails' );
	set_post_thumbnail_size( 624, 9999 ); // Unlimited height, soft crop
}
add_action( 'after_setup_theme', 'buddy_classic_setup' );


/**
 * Adds Profile menu to BuddyPress profiles
 *
 * @since BuddyBoss 3.1
 */
function buddy_classic_add_profile_menu() {
	if ( function_exists( 'bp_is_active' ) ) {
		if ( has_nav_menu( 'profile-menu' ) ) {
			wp_nav_menu(
				array(
					'container'      => false,
					'theme_location' => 'profile-menu',
					'items_wrap'     => '%3$s',
				)
			);
		}
	}
}
add_action( 'bp_member_options_nav', 'buddy_classic_add_profile_menu' );

/**
 * Adds Group menu to BuddyPress groups
 *
 * @since BuddyBoss 3.1
 */
function buddy_classic_add_group_menu() {
	if ( function_exists( 'bp_is_active' ) ) {
		if ( has_nav_menu( 'group-menu' ) ) {
			wp_nav_menu(
				array(
					'container'      => false,
					'theme_location' => 'group-menu',
					'items_wrap'     => '%3$s',
				)
			);
		}
	}
}
add_action( 'bp_group_options_nav', 'buddy_classic_add_group_menu' );


/**
 * Enqueues scripts and styles for front-end.
 *
 * @since BuddyBoss 1.0
 */
function buddy_classic_scripts_styles() {

	/****************************** SCRIPTS */

	global $bp, $buddy_classic, $buddy_classic_js_params;

	// Core jQuery in the head: the inline scripts printed in the header use it.
	wp_enqueue_script( 'jquery' );

	/*
	 * Adds JavaScript to pages with the comment form to support
	 * sites with threaded comments (when in use).
	 */
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}

	/*
	 * Adds mobile JavaScript functionality.
	 */
	if ( ! is_admin() ) {
		wp_register_script( 'buddy_classic_touchswipe', get_template_directory_uri() . '/js/jquery.touchSwipe.min.js', array( 'jquery' ), '1.6.19', true );
		wp_register_script( 'buddy_classic_swiper', get_template_directory_uri() . '/js/idangerous.swiper.js', array( 'jquery' ), '1.9.2', true );
		wp_register_script( 'buddy_classic_fitvids', get_template_directory_uri() . '/js/jquery.fitvids.js', array( 'jquery' ), '1.1', true );
		wp_enqueue_script( 'buddy_classic_mobile_main', get_template_directory_uri() . '/js/mobile-main.js', array( 'jquery', 'buddy_classic_touchswipe', 'buddy_classic_swiper', 'buddy_classic_fitvids' ), BUDDY_CLASSIC_VERSION, true );
	}

	/*
	 * Load our BuddyPress JavaScript manually if plugin is active.
	 * We need to deregister the BuddyPress JS first then load our own.
	 * AJAX will not work without it.
	 */
	if ( $buddy_classic->buddypress_active && ! is_admin() ) {
		wp_dequeue_script( 'bp-legacy-js' );
		wp_dequeue_script( 'bp-parent-js' );
		// BuddyPress registers the query-string, cookie and scrollTo helpers this script uses.
		wp_enqueue_script( 'buddy_classic_buddypress_js', get_template_directory_uri() . '/js/buddypress.js', array( 'jquery', 'bp-jquery-query', 'bp-jquery-cookie', 'bp-jquery-scroll-to' ), BUDDY_CLASSIC_VERSION );
	}

		$user_profile = null;

	if ( is_object( $bp ) && is_object( $bp->displayed_user )
				&& ! empty( $bp->displayed_user->domain ) ) {
		$user_profile = $bp->displayed_user->domain;
	}

		// Add words that we need to use in JS to the end of the page
		// so they can be translated and still used.
		$params = array(
			'accepted'            => __( 'Accepted', 'buddy-classic' ),
			'close'               => __( 'Close', 'buddy-classic' ),
			'clear_search'        => __( 'Clear search', 'buddy-classic' ),
			'comments'            => __( 'comments', 'buddy-classic' ),
			'leave_group_confirm' => __( 'Are you sure you want to leave this group?', 'buddy-classic' ),
			'mark_as_fav'         => __( 'Like', 'buddy-classic' ),
			'my_favs'             => __( 'My Likes', 'buddy-classic' ),
			'rejected'            => __( 'Rejected', 'buddy-classic' ),
			'remove_fav'          => __( 'Unlike', 'buddy-classic' ),
			'show_all'            => __( 'Show all', 'buddy-classic' ),
			'show_all_comments'   => __( 'Show all comments for this thread', 'buddy-classic' ),
			/* translators: %d: number of comments */
			'show_x_comments'     => __( 'Show all %d comments', 'buddy-classic' ),
			'unsaved_changes'     => __( 'Your profile has unsaved changes. If you leave the page, the changes will be lost.', 'buddy-classic' ),
			'view'                => __( 'View', 'buddy-classic' ),
			'cancel'              => __( 'Cancel', 'buddy-classic' ),
			'failed'              => __( 'Failed', 'buddy-classic' ),
			'person'              => __( 'person', 'buddy-classic' ),
			'people'              => __( 'people', 'buddy-classic' ),
			'like'                => __( 'like', 'buddy-classic' ),
			'likes'               => __( 'likes', 'buddy-classic' ),
			'this_1'              => __( 'this', 'buddy-classic' ),
			'select_label'        => __( 'Show:', 'buddy-classic' ),
			'post_in_label'       => __( 'Post in:', 'buddy-classic' ),
			'star'                => __( 'Star', 'buddy-classic' ),
			'unstar'              => __( 'Unstar', 'buddy-classic' ),
			'tpl_url'             => get_template_directory_uri(),
			'child_url'           => get_stylesheet_directory_uri(),
			'user_profile'        => $user_profile,
		);
		// Child themes can add variables by adding them to $buddy_classic_js_params global
		$js_params = array_merge( $params, (array) $buddy_classic_js_params );

		wp_localize_script( 'buddy_classic_buddypress_js', 'BP_DTheme', $js_params );

		/*
		* Adds the theme JavaScript.
		*/
		if ( ! is_admin() ) {
			wp_enqueue_script( 'buddy_classic_main', get_template_directory_uri() . '/js/buddy-classic.js', array( 'jquery' ), BUDDY_CLASSIC_VERSION );
		}

		// BuddyPress Activity Privacy plugin compatibility
		if ( function_exists( 'bp_activity_privacy_add_js' ) ) {
			wp_deregister_script( 'bp-activity-privacy-js' );
		}

		/****************************** STYLES */

		// Main WordPress stylesheet
		if ( ! is_admin() ) {
			wp_enqueue_style( 'buddy_classic_wp_frontend', buddy_classic_style_css_uri( 'wordpress.css' ), array(), BUDDY_CLASSIC_VERSION, 'all' );
		}

		/*
		* Load our BuddyPress styles manually if plugin is active.
		* We need to deregister the BuddyPress styles first then load our own.
		* We need to do this for proper CSS load order.
		*/
		if ( $buddy_classic->buddypress_active && ! is_admin() ) {
			wp_deregister_style( 'bp-child-css' );
			wp_deregister_style( 'bp-parent-css' );
			wp_enqueue_style( 'buddy_classic_bp_frontend' );
		}

		/*
		* Load our bbPress styles manually if plugin is active.
		* We need to deregister the bbPress style first then load our own.
		* We need to do this for proper CSS load order.
		*/
		if ( $buddy_classic->bbpress_active && ! is_admin() ) {
			wp_deregister_style( 'bbp-child-bbpress' );
			wp_deregister_style( 'bbp-parent-bbpress' );
			// The Classic (3.0) style keeps bbPress's own stylesheet under the
			// theme's: BuddyBoss 3.0 did not remove it (it used an older handle),
			// so its forum look includes it.
			if ( ! buddy_classic_is_style( 'classic-306' ) ) {
				wp_deregister_style( 'bbp-default' );
			}
			wp_enqueue_style( 'buddy_classic_bbpress_frontend', buddy_classic_style_css_uri( 'bbpress.css' ), array(), BUDDY_CLASSIC_VERSION, 'all' );
		}

		// Load our CSS support for 3rd party plugins here.
		if ( ! is_admin() ) {
			wp_enqueue_style( 'buddy_classic_wp_plugins', buddy_classic_style_css_uri( 'plugins.css' ), array(), BUDDY_CLASSIC_VERSION, 'all' );
		}

		// Load our adminbar aka Toolbar styles.
		if ( ! is_admin() ) {
			// Mobile
			wp_enqueue_style( 'buddy_classic_wp_adminbar_mobile', buddy_classic_style_css_uri( 'adminbar-mobile.css' ), array(), BUDDY_CLASSIC_VERSION, 'all' );
			// Fixed or Floating (defaults to Fixed, Floating in the Classic (3.0)
			// style).
			$adminbar_layout = buddy_classic_adminbar_layout();
			wp_enqueue_style( 'buddy_classic_wp_adminbar_desktop_' . $adminbar_layout, buddy_classic_style_css_uri( 'adminbar-desktop-' . $adminbar_layout . '.css' ), array(), BUDDY_CLASSIC_VERSION, 'all' );
			// The SVG icons WordPress 7.2 added to the admin bar.
			if ( is_admin_bar_showing() ) {
				wp_enqueue_style( 'buddy_classic_wp_adminbar_svg_icons', get_template_directory_uri() . '/css/adminbar-svg-icons.css', array( 'buddy_classic_wp_adminbar_desktop_' . $adminbar_layout ), BUDDY_CLASSIC_VERSION, 'all' );
			}
		}
}
add_action( 'wp_enqueue_scripts', 'buddy_classic_scripts_styles' );

/**
 * JavaScript mobile init
 *
 * @package  BuddyPress
 * @since    BuddyPress 3.0
 */
function buddy_classic_mobile_js_init() {
	?>
<!--
Buddy Classic Mobile Init
/////////////////////
-->
<div id="mobile-check"></div><!-- #mobile-check -->
<script>
// Globals
var BuddyClassic_is_mobile = false;

// Init scroll area
(function($, window){

// Check if on a mobile device
if ($('#mobile-check').is(':visible')){
	BuddyClassic_is_mobile = true;
}

// Deprecated: the BuddyBoss 3.x name of this global, kept for child-theme scripts.
window.BuddyBoss_is_mobile = BuddyClassic_is_mobile;

if ( BuddyClassic_is_mobile ) {
	$(window).on( 'resize', function() {
	$('body').css({
		height: $(window).height()-1
	});
	$('#main-wrap').css({
		height: $(window).height()-1
	});
	});
}

}(jQuery, window, undefined));
</script>
	<?php
}
add_action( 'buddy_classic_before_header', 'buddy_classic_mobile_js_init' );

/**
 * Dynamically removes the no-js class from the <body> element.
 *
 * By default, the no-js class is added to the body (see bp_dtheme_add_no_js_body_class()). The
 * JavaScript in this function is loaded into the <body> element immediately after the <body> tag
 * (note that it's hooked to bp_before_header), and uses JavaScript to switch the 'no-js' body class
 * to 'js'. If your theme has styles that should only apply for JavaScript-enabled users, apply them
 * to body.js.
 *
 * This technique is borrowed from WordPress, wp-admin/admin-header.php.
 *
 * @package BuddyPress
 * @since BuddyPress (1.5).1
 * @see bp_dtheme_add_nojs_body_class()
 */
function buddy_classic_remove_nojs_body_class() {
	?>
	<script type="text/JavaScript">//<![CDATA[
(function(){var c=document.body.className;c=c.replace(/no-js/,'js');document.body.className=c;})();
$=jQuery.noConflict();
//]]></script>
	<?php
}
add_action( 'buddy_classic_before_header', 'buddy_classic_remove_nojs_body_class' );

/**
 * Id of the current item in the BuddyPress activity loop.
 *
 * The activity filters also run outside the loop (for example in the
 *
 * @-mention e-mail or an AJAX response); there they get 0.
 *
 * @since 1.0.0
 *
 * @return int Activity id, or 0 outside the loop.
 */
function buddy_classic_get_loop_activity_id() {
	global $activities_template;

	if ( ! isset( $activities_template->current_activity, $activities_template->activities ) ) {
		return 0;
	}

	$current = $activities_template->activities[ $activities_template->current_activity ] ?? null;

	return isset( $current->id ) ? (int) $current->id : 0;
}

/**
 * Turns a BuddyPress count back into a number.
 *
 * BuddyPress formats most of its counts for display before it returns them
 * (`bp_get_total_member_count()`, `bp_get_total_friend_count()`, the group,
 * favourite and mention counts): from 1,000 on they are strings such as
 * "1,011" or "1.011". number_format_i18n() on such a string is a fatal
 * error on PHP 8, and (int) or absint() reads it as 1. A formatted count is
 * a whole number with only thousands separators, so its digits are the
 * number.
 *
 * @since 1.1.1
 *
 * @param int|string $count A count, formatted or not.
 * @return int
 */
function buddy_classic_count( $count ) {
	if ( is_int( $count ) ) {
		return max( 0, $count );
	}

	return (int) preg_replace( '/\D/', '', (string) $count );
}

/**
 * Determines if the currently logged in user is a site administrator.
 *
 * Checks the manage_options capability, which administrators have, instead
 * of the role name.
 *
 * @return bool
 */
function buddy_classic_is_admin() {
	return is_user_logged_in() && current_user_can( 'manage_options' );
}

function buddy_classic_members_latest_update_filter( $latest ) {
	$latest = str_replace( array( '- &quot;', '&quot;' ), '', $latest );

	return $latest;
}
add_filter( 'bp_get_activity_latest_update_excerpt', 'buddy_classic_members_latest_update_filter' );

/**
 * Moves the BuddyPress sitewide notices from the footer to the header.
 *
 * BuddyPress's legacy template pack prints them in wp_footer (priority
 * 9999) from a BP_Legacy object that it doesn't keep anywhere else, so the
 * callback is looked up on the hook.
 *
 * @since BuddyBoss 3.0
 */
function buddy_classic_fix_sitewide_notices() {
	global $wp_filter;

	if ( ! class_exists( 'BP_Legacy' ) || ! bp_is_active( 'messages' ) || empty( $wp_filter['wp_footer']->callbacks[9999] ) ) {
		return;
	}

	foreach ( $wp_filter['wp_footer']->callbacks[9999] as $callback ) {
		$function = $callback['function'];

		if ( is_array( $function ) && $function[0] instanceof BP_Legacy && 'sitewide_notices' === $function[1] ) {
			remove_action( 'wp_footer', $function, 9999 );
			buddy_classic_sitewide_notices_callback( $function );
			add_action( 'buddy_classic_inside_wrapper', 'buddy_classic_print_sitewide_notices', 9999 );
		}
	}
}
add_action( 'wp', 'buddy_classic_fix_sitewide_notices' );

/**
 * Stores and returns BuddyPress's sitewide notices callback.
 *
 * @since 1.0.0
 *
 * @param callable|null $callback The callback to store, or null to read it.
 * @return callable|null
 */
function buddy_classic_sitewide_notices_callback( $callback = null ) {
	static $stored = null;

	if ( null !== $callback ) {
		$stored = $callback;
	}

	return $stored;
}

/**
 * Prints the BuddyPress sitewide notices.
 *
 * @since BuddyBoss 3.0
 */
function buddy_classic_print_sitewide_notices() {
	$callback = buddy_classic_sitewide_notices_callback();

	if ( is_callable( $callback ) ) {
		call_user_func( $callback );
	}
}

/**
 * Load admin bar in header (fixes JetPack chart issue)
 */
function buddy_classic_admin_bar_in_header() {
	if ( ! is_admin() ) {
		remove_action( 'wp_footer', 'wp_admin_bar_render', 1000 );
		add_action( 'buddy_classic_before_header', 'wp_admin_bar_render' );
	}
}
add_action( 'wp', 'buddy_classic_admin_bar_in_header' );

/**
 * Separator in the document title, as in the theme's old wp_title() call.
 *
 * @since 1.0.0
 *
 * @return string
 */
function buddy_classic_document_title_separator() {
	return '|';
}
add_filter( 'document_title_separator', 'buddy_classic_document_title_separator' );

/**
 * Makes our wp_nav_menu() fallback -- wp_page_menu() -- show a home link.
 *
 * @since BuddyBoss 1.0
 */
function buddy_classic_page_menu_args( $args ) {
	$args['show_home'] = true;
	return $args;
}
add_filter( 'wp_page_menu_args', 'buddy_classic_page_menu_args' );

/**
 * Registers all of our widget areas.
 *
 * @since BuddyBoss 3.0
 */
function buddy_classic_widgets_init() {
	// Area 1, located in the pages and posts right column.
	register_sidebar(
		array(
			'name'          => 'Page → Right Sidebar (default)',
			'id'            => 'sidebar',
			'description'   => 'The default Page/Post widget area. Right column is always present.',
			'before_widget' => '<aside id="%1$s" class="widget %2$s">',
			'after_widget'  => '</aside>',
			'before_title'  => '<h3 class="widgettitle">',
			'after_title'   => '</h3>',
		)
	);

	// Area 2, located in the pages and posts right column.
	register_sidebar(
		array(
			'name'          => 'Page → Left Sidebar',
			'id'            => 'sidebar-left',
			'description'   => 'The Left Sidebar template and Three Column template left widget area. Left column is always present.',
			'before_widget' => '<aside id="%1$s" class="widget %2$s">',
			'after_widget'  => '</aside>',
			'before_title'  => '<h3 class="widgettitle">',
			'after_title'   => '</h3>',
		)
	);

	// Area 3, located in the homepage right column.
	register_sidebar(
		array(
			'name'          => 'Homepage → Right Sidebar',
			'id'            => 'home-right',
			'description'   => 'The Homepage Right widget area. Right column only appears if widgets are added.',
			'before_widget' => '<aside id="%1$s" class="widget %2$s">',
			'after_widget'  => '</aside>',
			'before_title'  => '<h3 class="widgettitle">',
			'after_title'   => '</h3>',
		)
	);

	// Area 4, located in the homepage left column.
	register_sidebar(
		array(
			'name'          => 'Homepage → Left Sidebar',
			'id'            => 'home-left',
			'description'   => 'The Homepage Left widget area. Left column only appears if widgets are added.',
			'before_widget' => '<aside id="%1$s" class="widget %2$s">',
			'after_widget'  => '</aside>',
			'before_title'  => '<h3 class="widgettitle">',
			'after_title'   => '</h3>',
		)
	);

	// Area 5, located in the Members Directory right column. Right column only appears if widgets are added.
	register_sidebar(
		array(
			'name'          => 'Members → Directory',
			'id'            => 'members',
			'description'   => 'The Members Directory widget area. Right column only appears if widgets are added.',
			'before_widget' => '<aside id="%1$s" class="widget %2$s">',
			'after_widget'  => '</aside>',
			'before_title'  => '<h3 class="widgettitle">',
			'after_title'   => '</h3>',
		)
	);
	// Area 6, located in the Individual Member Profile right column. Right column only appears if widgets are added.
	register_sidebar(
		array(
			'name'          => 'Member → Single Profile',
			'id'            => 'profile',
			'description'   => 'The Individual Profile widget area. Right column only appears if widgets are added.',
			'before_widget' => '<aside id="%1$s" class="widget %2$s">',
			'after_widget'  => '</aside>',
			'before_title'  => '<h3 class="widgettitle">',
			'after_title'   => '</h3>',
		)
	);
	// Area 7, located in the Groups Directory right column. Right column only appears if widgets are added.
	register_sidebar(
		array(
			'name'          => 'Groups → Directory',
			'id'            => 'groups',
			'description'   => 'The Groups Directory widget area. Right column only appears if widgets are added.',
			'before_widget' => '<aside id="%1$s" class="widget %2$s">',
			'after_widget'  => '</aside>',
			'before_title'  => '<h3 class="widgettitle">',
			'after_title'   => '</h3>',
		)
	);
	// Area 8, located in the Individual Group right column. Right column only appears if widgets are added.
	register_sidebar(
		array(
			'name'          => 'Group → Single Group',
			'id'            => 'group',
			'description'   => 'The Individual Group widget area. Right column only appears if widgets are added.',
			'before_widget' => '<aside id="%1$s" class="widget %2$s">',
			'after_widget'  => '</aside>',
			'before_title'  => '<h3 class="widgettitle">',
			'after_title'   => '</h3>',
		)
	);
	// Area 9, located in the Activity Directory right column. Right column only appears if widgets are added.
	register_sidebar(
		array(
			'name'          => 'Activity → Directory',
			'id'            => 'activity',
			'description'   => 'The Activity Directory widget area. Right column only appears if widgets are added.',
			'before_widget' => '<aside id="%1$s" class="widget %2$s">',
			'after_widget'  => '</aside>',
			'before_title'  => '<h3 class="widgettitle">',
			'after_title'   => '</h3>',
		)
	);
	// Area 10, located in the Forums Directory right column. Right column only appears if widgets are added.
	register_sidebar(
		array(
			'name'          => 'Forums → Directory & Single',
			'id'            => 'forums',
			'description'   => 'The Forums Directory widget area. Right column only appears if widgets are added.',
			'before_widget' => '<aside id="%1$s" class="widget %2$s">',
			'after_widget'  => '</aside>',
			'before_title'  => '<h3 class="widgettitle">',
			'after_title'   => '</h3>',
		)
	);
	// Area 11, located in the Members Directory right column. Right column only appears if widgets are added.
	register_sidebar(
		array(
			'name'          => 'Blogs → Directory (multisite)',
			'id'            => 'blogs',
			'description'   => 'The Blogs Directory widget area (only for Multisite). Right column only appears if widgets are added.',
			'before_widget' => '<aside id="%1$s" class="widget %2$s">',
			'after_widget'  => '</aside>',
			'before_title'  => '<h3 class="widgettitle">',
			'after_title'   => '</h3>',
		)
	);
	// Area 12, located in the Footer column 1. Only appears if widgets are added.
	register_sidebar(
		array(
			'name'          => 'Footer #1',
			'id'            => 'footer-1',
			'description'   => 'The first footer widget area. Only appears if widgets are added.',
			'before_widget' => '<aside id="%1$s" class="widget %2$s">',
			'after_widget'  => '</aside>',
			'before_title'  => '<h4 class="widgettitle">',
			'after_title'   => '</h4>',
		)
	);
	// Area 13, located in the Footer column 2. Only appears if widgets are added.
	register_sidebar(
		array(
			'name'          => 'Footer #2',
			'id'            => 'footer-2',
			'description'   => 'The second footer widget area. Only appears if widgets are added.',
			'before_widget' => '<aside id="%1$s" class="widget %2$s">',
			'after_widget'  => '</aside>',
			'before_title'  => '<h4 class="widgettitle">',
			'after_title'   => '</h4>',
		)
	);
	// Area 14, located in the Footer column 3. Only appears if widgets are added.
	register_sidebar(
		array(
			'name'          => 'Footer #3',
			'id'            => 'footer-3',
			'description'   => 'The third footer widget area. Only appears if widgets are added.',
			'before_widget' => '<aside id="%1$s" class="widget %2$s">',
			'after_widget'  => '</aside>',
			'before_title'  => '<h4 class="widgettitle">',
			'after_title'   => '</h4>',
		)
	);
	// Area 15, located in the Footer column 4. Only appears if widgets are added.
	register_sidebar(
		array(
			'name'          => 'Footer #4',
			'id'            => 'footer-4',
			'description'   => 'The fourth footer widget area. Only appears if widgets are added.',
			'before_widget' => '<aside id="%1$s" class="widget %2$s">',
			'after_widget'  => '</aside>',
			'before_title'  => '<h4 class="widgettitle">',
			'after_title'   => '</h4>',
		)
	);
	// Area 16, located in the Footer column 5. Only appears if widgets are added.
	register_sidebar(
		array(
			'name'          => 'Footer #5',
			'id'            => 'footer-5',
			'description'   => 'The fifth footer widget area. Only appears if widgets are added.',
			'before_widget' => '<aside id="%1$s" class="widget %2$s">',
			'after_widget'  => '</aside>',
			'before_title'  => '<h4 class="widgettitle">',
			'after_title'   => '</h4>',
		)
	);
}
add_action( 'widgets_init', 'buddy_classic_widgets_init' );

if ( ! function_exists( 'buddy_classic_content_nav' ) ) :
	/**
	 * Displays navigation to next/previous pages when applicable.
	 *
	 * @since BuddyBoss 1.0
	 */
	function buddy_classic_content_nav( $nav_id ) {
		global $wp_query;

		if ( $wp_query->max_num_pages > 1 ) :
			?>
		<nav id="<?php echo esc_attr( $nav_id ); ?>" class="navigation" role="navigation">
			<h3 class="assistive-text"><?php esc_html_e( 'Post navigation', 'buddy-classic' ); ?></h3>
			<div class="nav-previous alignleft"><?php next_posts_link( __( '<span class="meta-nav">&larr;</span> Older posts', 'buddy-classic' ) ); ?></div>
			<div class="nav-next alignright"><?php previous_posts_link( __( 'Newer posts <span class="meta-nav">&rarr;</span>', 'buddy-classic' ) ); ?></div>
		</nav><!-- #<?php echo esc_attr( $nav_id ); ?> .navigation -->
			<?php
		endif;
	}
endif;

if ( ! function_exists( 'buddy_classic_comment' ) ) :
	/**
	 * Template for comments and pingbacks.
	 *
	 * To override this walker in a child theme without modifying the comments template
	 * simply create your own buddy_classic_comment(), and that function will be used instead.
	 *
	 * Used as a callback by wp_list_comments() for displaying the comments.
	 *
	 * @since Twenty Twelve 1.0
	 */
	function buddy_classic_comment( $comment, $args, $depth ) {
		$GLOBALS['comment'] = $comment; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- A wp_list_comments() callback sets the current comment for the comment template tags, as Walker_Comment does.
		switch ( $comment->comment_type ) :
			case 'pingback':
			case 'trackback':
				// Display trackbacks differently than normal comments.
				?>
	<li <?php comment_class(); ?> id="comment-<?php comment_ID(); ?>">
		<p><?php esc_html_e( 'Pingback:', 'buddy-classic' ); ?> <?php comment_author_link(); ?> <?php edit_comment_link( __( '(Edit)', 'buddy-classic' ), '<span class="edit-link">', '</span>' ); ?></p>
				<?php
				break;
			default:
				// Proceed with normal comments.
				global $post;
				?>
	<li <?php comment_class(); ?> id="li-comment-<?php comment_ID(); ?>">
		<article id="comment-<?php comment_ID(); ?>" class="comment">
			<header class="comment-meta comment-author vcard">
				<?php
					echo get_avatar( $comment, 44 );
					printf(
						'<cite class="fn">%1$s %2$s</cite>',
						wp_kses_post( get_comment_author_link() ),
						// If current post author is also comment author, make it known visually.
						( $comment->user_id === $post->post_author ) ? '<span> ' . esc_html__( 'Post author', 'buddy-classic' ) . '</span>' : ''
					);
					printf(
						'<a href="%1$s"><time pubdate datetime="%2$s">%3$s</time></a>',
						esc_url( get_comment_link( $comment->comment_ID ) ),
						esc_attr( get_comment_time( 'c' ) ),
						/* translators: 1: date, 2: time */
						esc_html( sprintf( __( '%1$s at %2$s', 'buddy-classic' ), get_comment_date(), get_comment_time() ) )
					);
				?>
			</header><!-- .comment-meta -->

				<?php if ( '0' == $comment->comment_approved ) : ?>
				<p class="comment-awaiting-moderation"><?php esc_html_e( 'Your comment is awaiting moderation.', 'buddy-classic' ); ?></p>
			<?php endif; ?>

			<section class="comment-content comment">
				<?php comment_text(); ?>
			</section><!-- .comment-content -->

			<div class="reply">
				<?php edit_comment_link( __( 'Edit', 'buddy-classic' ), '<span class="edit-link">', '</span>' ); ?>
				<?php
				comment_reply_link(
					array_merge(
						$args,
						array(
							'reply_text' => __( 'Reply <span>&darr;</span>', 'buddy-classic' ),
							'depth'      => $depth,
							'max_depth'  => $args['max_depth'],
						)
					)
				);
				?>
			</div><!-- .reply -->
		</article><!-- #comment-## -->
				<?php
				break;
		endswitch; // end comment_type check
	}
endif;

if ( ! function_exists( 'buddy_classic_entry_meta' ) ) :
	/**
	 * Prints HTML with meta information for current post: categories, tags, permalink, author, and date.
	 *
	 * Create your own buddy_classic_entry_meta() to override in a child theme.
	 *
	 * @since BuddyBoss 1.0
	 */
	function buddy_classic_entry_meta() {
		// Translators: used between list items, there is a space after the comma.
		$categories_list = get_the_category_list( __( ', ', 'buddy-classic' ) );

		// Translators: used between list items, there is a space after the comma.
		$tag_list = get_the_tag_list( '', __( ', ', 'buddy-classic' ) );

		$date = sprintf(
			'<a href="%1$s" title="%2$s" rel="bookmark"><time class="entry-date" datetime="%3$s" pubdate>%4$s</time></a>',
			esc_url( get_permalink() ),
			esc_attr( get_the_time() ),
			esc_attr( get_the_date( 'c' ) ),
			esc_html( get_the_date() )
		);

		$author = sprintf(
			'<span class="author vcard"><a class="url fn n" href="%1$s" title="%2$s" rel="author">%3$s</a></span>',
			esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ),
			/* translators: %s: author name. */
			esc_attr( sprintf( __( 'View all posts by %s', 'buddy-classic' ), get_the_author() ) ),
			esc_html( get_the_author() )
		);

		if ( $tag_list ) {
			/* translators: 3: date, 4: author name */
			$utility_text = __( '%3$s <span class="by-author"> by %4$s</span>', 'buddy-classic' );
		} elseif ( $categories_list ) {
			/* translators: 3: date, 4: author name */
			$utility_text = __( '%3$s <span class="by-author"> by %4$s</span>', 'buddy-classic' );
		} else {
			/* translators: 3: date, 4: author name */
			$utility_text = __( '%3$s <span class="by-author"> by %4$s</span>', 'buddy-classic' );
		}

		// The parts are escaped above (category and tag lists come from core).
		echo wp_kses_post(
			sprintf(
				$utility_text,
				$categories_list,
				$tag_list,
				$date,
				$author
			)
		);
	}
endif;

/**
 * Extends the default WordPress body classes.
 *
 * @since BuddyBoss 1.0
 *
 * @param array Existing class values.
 * @return array Filtered class values.
 */
function buddy_classic_body_class( $classes ) {
	global $wp_customize;

	if ( ! empty( $wp_customize ) ) {
		$classes[] = 'wp-customizer';
	}
	if ( ! is_multi_author() ) {
		$classes[] = 'single-author';
	}

	if ( current_user_can( 'manage_options' ) ) {
		$classes[] = 'role-admin';
	}

	if ( bp_is_user_activity() || ( bp_is_group_home() && bp_is_active( 'activity' ) )
			|| bp_is_group_activity() || bp_is_current_component( 'activity' ) ) {
		$classes[] = 'has-activity';
	}

	return array_unique( $classes );
}
if ( buddy_classic_is_bp_active() ) {
	add_filter( 'body_class', 'buddy_classic_body_class' );
}


/**
 * Cover images (BuddyPress 2.4+).
 *
 * BuddyPress adds the cover image CSS inline to its own stylesheet, which
 * the theme replaces with css/buddypress.css. Send it to the theme's
 * stylesheet instead, with the theme's own rules: from tablet width up the
 * cover is a banner above the usual header, and the title and navigation
 * move down with it. Phones keep the compact mobile header without it.
 * Without a cover image nothing is added and the header looks as before.
 *
 * @since 1.0.0
 *
 * @param array $settings Cover image settings.
 * @return array
 */
function buddy_classic_cover_image_settings( $settings ) {
	$settings['theme_handle'] = 'buddy_classic_bp_frontend';
	$settings['callback']     = 'buddy_classic_cover_image_css';

	return $settings;
}
add_filter( 'bp_after_members_cover_image_settings_parse_args', 'buddy_classic_cover_image_settings' );
add_filter( 'bp_after_groups_cover_image_settings_parse_args', 'buddy_classic_cover_image_settings' );

/**
 * Inline CSS for a member or group cover image.
 *
 * @since 1.0.0
 *
 * @param array $params Cover image parameters from BuddyPress.
 * @return string CSS, or an empty string when there is no cover image.
 */
function buddy_classic_cover_image_css( $params = array() ) {
	if ( empty( $params['cover_image'] ) ) {
		return '';
	}

	$height = isset( $params['height'] ) ? absint( $params['height'] ) : 225;
	$offset = $height + 20;

	return '
		@media screen and (min-width: 721px) {
			#buddypress #cover-image-container {
				padding-top: ' . $offset . 'px;
				position: relative;
			}

			#buddypress #header-cover-image {
				background-color: #c5c5c5;
				background-image: url(' . esc_url_raw( $params['cover_image'] ) . ');
				background-position: center top;
				background-repeat: no-repeat;
				background-size: cover;
				height: ' . $height . 'px;
				left: 0;
				position: absolute;
				top: 0;
				width: 100%;
			}

			body.bp-user .entry-header,
			body.single-item.groups .entry-header {
				padding-top: ' . $offset . 'px;
			}

			/* Group Admins: under the banner, not on top of its right edge. */
			#buddypress div#item-header #cover-image-container div#item-actions {
				top: ' . $offset . 'px;
			}

			#buddypress div#item-nav {
				top: ' . ( 160 + $offset ) . 'px;
			}
		}

		@media screen and (min-width: 1040px) {
			#buddypress div#item-nav {
				top: ' . ( 180 + $offset ) . 'px;
			}
		}
	';
}

/**
 * Registers the BuddyPress stylesheet before BuddyPress adds inline CSS to
 * it (cover images, at wp_enqueue_scripts priority 10).
 *
 * @since 1.0.0
 */
function buddy_classic_register_bp_styles() {
	wp_register_style( 'buddy_classic_bp_frontend', buddy_classic_style_css_uri( 'buddypress.css' ), array(), BUDDY_CLASSIC_VERSION, 'all' );
}
add_action( 'wp_enqueue_scripts', 'buddy_classic_register_bp_styles', 1 );


/**
 * Load custom fonts
 *
 * Open Sans and Font Awesome are bundled in fonts/ (see LICENSES.md), so
 * no request goes to Google or a CDN. Enqueued after the theme
 * stylesheets, where the old wp_print_styles hook put them.
 *
 * @since BuddyBoss 3.1
 */
function buddy_classic_load_fonts() {
	$fonts_url = get_template_directory_uri() . '/fonts';

	wp_enqueue_style( 'buddy_classic_open_sans', $fonts_url . '/open-sans/open-sans.css', array(), '5.3.0' );
	wp_enqueue_style( 'buddy_classic_font_awesome', $fonts_url . '/font-awesome/css/font-awesome.min.css', array(), '4.7.0' );

	// Dashicons (WordPress 3.8+)
	wp_enqueue_style( 'dashicons' );
}
add_action( 'wp_enqueue_scripts', 'buddy_classic_load_fonts', 20 );


/**
 * Adjusts content_width value for full-width and single image attachment
 * templates, and when there are no active widgets in the sidebar.
 *
 * @since BuddyBoss 1.0
 */
function buddy_classic_content_width() {
	if ( is_page_template( 'full-width.php' ) || is_attachment() || ! is_active_sidebar( 'sidebar-1' ) ) {
		global $content_width;
		$content_width = 960;
	}
}
add_action( 'template_redirect', 'buddy_classic_content_width' );



/****************************** LOGIN FUNCTIONS ******************************/
function buddy_classic_is_login_page() {
	return in_array( $GLOBALS['pagenow'], array( 'wp-login.php', 'wp-register.php' ) );
}

// remove_all_filters( 'login_redirect', 99 );
add_filter( 'login_redirect', 'buddy_classic_redirect_previous_page', 10, 3 );
// add_filter( 'bbp_user_login_redirect_to', 'buddy_classic_redirect_previous_page', 10, 3 );

/**
 * Whether a URL (absolute or a path) is BuddyPress's account activation page.
 *
 * @since 1.3.1
 *
 * @param string $url URL or path.
 * @return bool
 */
function buddy_classic_is_activation_url( $url ) {
	if ( '' === $url || ! function_exists( 'bp_get_activation_page' ) ) {
		return false;
	}

	$page = bp_get_activation_page();
	$path = untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	$home = untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );

	// Without pretty permalinks the activation page is the home page with a query.
	$query = (string) wp_parse_url( $page, PHP_URL_QUERY );
	$page  = untrailingslashit( (string) wp_parse_url( $page, PHP_URL_PATH ) );
	if ( $page === $home ) {
		return '' !== $query && $path === $home && false !== strpos( $url, $query );
	}

	return $path === $page || 0 === strpos( $path, $page . '/' );
}

/**
 * After logging in, returns the visitor to the page they logged in from,
 * except from the account activation page, which leads to the home page.
 *
 * @param string           $redirect_to Where WordPress would send the user.
 * @param string           $request     The redirect_to the login form asked for.
 * @param WP_User|WP_Error $user        The user, or the login error.
 * @return string
 */
function buddy_classic_redirect_previous_page( $redirect_to, $request, $user ) {
	// Once the account is active, its activation page has nothing more to show.
	if ( buddy_classic_is_bp_active() && ( buddy_classic_is_activation_url( $request ) || buddy_classic_is_activation_url( (string) wp_get_raw_referer() ) ) ) {
		return home_url( '/' );
	}

	// The page the visitor logged in from. The Referer header is sent by the
	// browser, so only a URL on this site is accepted (wp_validate_redirect()),
	// whatever code later does the redirect.
	$request = wp_get_raw_referer();

	if ( ! $request ) {
		return $redirect_to;
	}

	$req_parts = explode( '/', $request );
	$req_part  = array_pop( $req_parts );

	if ( substr( $req_part, 0, 3 ) == 'wp-' ) {
		return $redirect_to;
	}

	$request = str_replace( array( '?loggedout=true', '&loggedout=true' ), '', $request );

	return wp_validate_redirect( $request, $redirect_to );
}


/**
 * The logo's size on the login page: its own size, scaled down to at most
 * 320 pixels wide (the width of the login form), keeping its proportions.
 *
 * @since 1.2.0
 *
 * @param int $width  Image width in pixels.
 * @param int $height Image height in pixels.
 * @return array{0: int, 1: int} Width and height to show.
 */
function buddy_classic_login_logo_size( $width, $height ) {
	$max = 320;

	if ( $width > $max ) {
		$height = (int) max( 1, round( $height * $max / $width ) );
		$width  = $max;
	}

	return array( (int) $width, (int) $height );
}

/**
 * Custom Login Logo
 *
 * @since BuddyBoss 1.0
 */
function buddy_classic_custom_login_logo() {
	$logo = get_theme_mod( 'buddy_classic_logo', false );

	if ( $logo ) {
		// The size comes from the attachment metadata. getimagesize() on the
		// URL fetched the image over HTTP on every login page view.
		$width         = 326;
		$height        = 87;
		$attachment_id = attachment_url_to_postid( $logo );
		$meta          = $attachment_id ? wp_get_attachment_metadata( $attachment_id ) : false;

		if ( is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
			$width  = (int) $meta['width'];
			$height = (int) $meta['height'];
		}

		// A large logo (say 700 x 250) is scaled to fit the login form.
		list( $width, $height ) = buddy_classic_login_logo_size( $width, $height );

		echo '<style type="text/css">
		        #login h1 a {
		        	background-image: url("' . esc_url( $logo ) . '");
		        	background-size: contain;
		        	background-position: center;
		        	width: ' . intval( $width ) . 'px;
		        	max-width: 100%;
		        	height: ' . intval( $height ) . 'px;
		        	overflow: hidden;
		        }
		        body.login {
		        	background: #fff !important;
		        }
		        .login form {
		        	-webkit-box-shadow: 0 1px 3px rgba(0,0,0,.3);
		        	-moz-box-shadow: 0 1px 3px rgba(0,0,0,.3);
		        	box-shadow: 0 1px 3px rgba(0,0,0,.3);
		        }
		    </style>';
	}
}
add_action( 'login_head', 'buddy_classic_custom_login_logo' );


/**
 * Custom Login Link
 *
 * @since BuddyBoss 1.0.8
 */
function buddy_classic_login_url() {
	return home_url();
}
function buddy_classic_login_title() {
	return get_option( 'blogname' );
}
add_filter( 'login_headerurl', 'buddy_classic_login_url' );
add_filter( 'login_headertext', 'buddy_classic_login_title' );




/****************************** ADMIN BAR FUNCTIONS ******************************/

/**
 * Remove certain admin bar links
 *
 * @since BuddyBoss 2.1
 */
function buddy_classic_remove_admin_bar_links() {
	global $wp_admin_bar;
	$wp_admin_bar->remove_menu( 'wp-logo' );
	$wp_admin_bar->remove_menu( 'search' );

	if ( ! current_user_can( 'manage_options' ) ) :
		$wp_admin_bar->remove_menu( 'site-name' );
	endif;
}
add_action( 'wp_before_admin_bar_render', 'buddy_classic_remove_admin_bar_links' );


/**
 * Replace admin bar "Howdy" text
 *
 * Shows only the display name and avatar in the account menu, and only the
 * name, without "Howdy,", at the top of its list (the heading of the phone
 * account panel). Core adds that menu at priority 9991, so this runs right
 * after it.
 *
 * @since BuddyBoss 2.1.1
 *
 * @param WP_Admin_Bar $wp_admin_bar The admin bar.
 */
function buddy_classic_replace_howdy( $wp_admin_bar ) {
	$my_account = $wp_admin_bar->get_node( 'my-account' );
	if ( ! $my_account ) {
		return;
	}

	$user = wp_get_current_user();
	$meta = (array) $my_account->meta;

	$meta['menu_title'] = $user->display_name;

	$wp_admin_bar->add_node(
		array(
			'id'    => 'my-account',
			'title' => '<span class="display-name">' . esc_html( $user->display_name ) . '</span>' . get_avatar( $user->ID, 28 ),
			'meta'  => $meta,
		)
	);

	// The heading of the account menu (the phone account panel): core
	// prints "Howdy, <span class='user-display-name'>Name</span>" there.
	$user_info = $wp_admin_bar->get_node( 'user-info' );
	if ( $user_info && is_string( $user_info->title ) ) {
		$name  = '<span class="display-name">' . esc_html( '' !== $user->display_name ? $user->display_name : $user->user_login ) . '</span>';
		$title = preg_replace_callback(
			'#<span class=([\'"])display-name howdy\1>.*?<span class=([\'"])user-display-name\2>.*?</span>.*?</span>#s',
			static function () use ( $name ) {
				return $name;
			},
			$user_info->title,
			1
		);
		if ( is_string( $title ) && $title !== $user_info->title ) {
			$wp_admin_bar->add_node(
				array(
					'id'    => 'user-info',
					'title' => $title,
				)
			);
		}
	}
}
add_action( 'admin_bar_menu', 'buddy_classic_replace_howdy', 9992 );


/**
 * Disable admin bar CSS except in Dashboard.
 * The theme loads its own admin bar stylesheets (css/adminbar-*.css), so
 * core's and BuddyPress's are left out on the front end. They stay
 * registered, so styles that depend on them still resolve.
 *
 * @since BuddyBoss 3.0
 */
function buddy_classic_dequeue_admin_bar_styles() {
	wp_dequeue_style( 'admin-bar' );
	wp_dequeue_style( 'bp-admin-bar' );
}
add_action( 'wp_enqueue_scripts', 'buddy_classic_dequeue_admin_bar_styles', 100 );

/**
 * Keeps BuddyPress's message recipient autocomplete working with jQuery 3.
 *
 * The legacy autocomplete BuddyPress loads on Messages > Compose
 * (bp-jquery-autocomplete) reads jQuery.browser.msie when it shows the
 * list of names. jQuery 1.9 removed jQuery.browser, so every suggestion
 * threw "Cannot read properties of undefined". An empty object answers
 * "not Internet Explorer", which is what the script needs.
 *
 * @since 1.0.0
 */
function buddy_classic_autocomplete_browser_shim() {
	if ( wp_script_is( 'bp-jquery-autocomplete', 'enqueued' ) ) {
		wp_add_inline_script( 'bp-jquery-autocomplete', 'window.jQuery.browser = window.jQuery.browser || {};', 'before' );
	}
}
add_action( 'wp_enqueue_scripts', 'buddy_classic_autocomplete_browser_shim', 100 );

/**
 * Labels for the bbPress topic and reply text areas.
 *
 * bbPress prints the editor without a label when it uses the WordPress
 * editor; screen readers then announce an unnamed text field. The label is
 * hidden on screen (.assistive-text), like the skip link.
 *
 * @since 1.0.0
 */
function buddy_classic_bbp_topic_content_label() {
	echo '<label class="assistive-text" for="bbp_topic_content">' . esc_html__( 'Topic text', 'buddy-classic' ) . '</label>';
}
add_action( 'bbp_theme_before_topic_form_content', 'buddy_classic_bbp_topic_content_label' );

/**
 * See buddy_classic_bbp_topic_content_label().
 *
 * @since 1.0.0
 */
function buddy_classic_bbp_reply_content_label() {
	echo '<label class="assistive-text" for="bbp_reply_content">' . esc_html__( 'Reply text', 'buddy-classic' ) . '</label>';
}
add_action( 'bbp_theme_before_reply_form_content', 'buddy_classic_bbp_reply_content_label' );

/**
 * Whether the current user may remove topics and forums from the displayed
 * user's favorites and subscriptions.
 *
 * Uses bbp_current_user_can_manage_engagements(), which newer releases of
 * bbPress 2.6 have. Earlier 2.6 releases (2.6.14, for one) don't have it:
 * calling it there was a fatal error on every topic list. Their own
 * templates show the links on the user's own profile only, and so does the
 * fallback.
 *
 * @since 1.1.1
 *
 * @param string $engagement 'favorite', 'subscription' or '' for the current view.
 * @return bool
 */
function buddy_classic_bbp_can_manage_engagements( $engagement = '' ) {
	if ( function_exists( 'bbp_current_user_can_manage_engagements' ) ) {
		return bbp_current_user_can_manage_engagements( $engagement );
	}

	return function_exists( 'bbp_is_user_home' ) && bbp_is_user_home();
}

// Default avatars: inc/avatars.php.


/****************************** WordPress FUNCTIONS ******************************/



/**
 * Custom Pagination
 * Credits: http://www.kriesi.at/archives/how-to-build-a-wordpress-post-pagination-without-plugin
 *
 * @since BuddyBoss 3.0
 */
function buddy_classic_pagination( $pages = '', $range = 2 ) {
	$showitems = ( $range * 2 ) + 1;

	global $paged;
	$current = empty( $paged ) ? 1 : (int) $paged;

	if ( '' == $pages ) {
		global $wp_query;
		$pages = $wp_query->max_num_pages;
		if ( ! $pages ) {
			$pages = 1;
		}
	}

	if ( 1 != $pages ) {
		echo "<div class='pagination'>";
		if ( $current > 2 && $current > $range + 1 && $showitems < $pages ) {
			echo "<a href='" . esc_url( get_pagenum_link( 1 ) ) . "'>&laquo;</a>";
		}
		if ( $current > 1 && $showitems < $pages ) {
			echo "<a href='" . esc_url( get_pagenum_link( $current - 1 ) ) . "'>&lsaquo;</a>";
		}

		for ( $i = 1; $i <= $pages; $i++ ) {
			if ( 1 != $pages && ( ! ( $i >= $current + $range + 1 || $i <= $current - $range - 1 ) || $pages <= $showitems ) ) {
				echo ( $current == $i ) ? "<span class='current'>" . intval( $i ) . '</span>' : "<a href='" . esc_url( get_pagenum_link( $i ) ) . "' class='inactive' >" . intval( $i ) . '</a>';
			}
		}

		if ( $current < $pages && $showitems < $pages ) {
			echo "<a href='" . esc_url( get_pagenum_link( $current + 1 ) ) . "'>&rsaquo;</a>";
		}
		if ( $current < $pages - 1 && $current + $range - 1 < $pages && $showitems < $pages ) {
			echo "<a href='" . esc_url( get_pagenum_link( $pages ) ) . "'>&raquo;</a>";
		}
		echo "</div>\n";
	}
}


/**
 * Checks if a plugin is active.
 *
 * @since BuddyBoss 2.0
 */
function buddy_classic_is_plugin_active( $plugin ) {
	return in_array( $plugin, (array) get_option( 'active_plugins', array() ) );
}


/**
 * Return the ID of a page set as the home page.
 *
 * @return false|int ID of page set as the home page
 * @since BuddyBoss 3.0
 */

if ( ! function_exists( 'bp_dtheme_page_on_front' ) ) :
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Legacy bp-default function name, kept for plugins.
	function bp_dtheme_page_on_front() {
		if ( 'page' != get_option( 'show_on_front' ) ) {
			return false;
		}

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Legacy bp-default hook, kept for plugins.
		return apply_filters( 'bp_dtheme_page_on_front', get_option( 'page_on_front' ) );
	}
endif;


/**
 * Add a View Profile link in Dashboard > Users panel
 *
 * @since BuddyBoss 2.0
 */
function buddy_classic_user_row_actions_bp_view( $actions, $user_object ) {
	if ( function_exists( 'bp_members_get_user_url' ) ) {
		$actions['view'] = '<a href="' . esc_url( bp_members_get_user_url( $user_object->ID ) ) . '">' . esc_html__( 'View Profile', 'buddy-classic' ) . '</a>';
	}

	return $actions;
}
add_filter( 'user_row_actions', 'buddy_classic_user_row_actions_bp_view', 10, 2 );


/**
 * Function that checks if BuddyPress plugin is active
 *
 * @since BuddyBoss 3.0
 */
function buddy_classic_is_bp_active() {
	if ( function_exists( 'bp_is_active' ) ) {
		return true;
	} else {
		return false;
	}
}


/****************************** HEADER AND FOOTER ******************************/


/**
 * Prints the logo, or the site title and tagline when no logo is set.
 *
 * Also the render callback of the logo's Customizer partial.
 *
 * @since 1.0.0
 */
function buddy_classic_site_branding() {
	$logo = (string) get_theme_mod( 'buddy_classic_logo', '' );
	$name = get_bloginfo( 'name', 'display' );

	if ( '' !== $logo ) :
		?>
		<div id="logo">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" title="<?php echo esc_attr( $name ); ?>" rel="home"><img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( $name ); ?>"></a>
		</div>
	<?php else : ?>
		<div class="site-name">
			<h1 class="site-title">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" title="<?php echo esc_attr( $name ); ?>">
					<?php bloginfo( 'name' ); ?>
				</a>
			</h1>
			<p class="site-description"><?php bloginfo( 'description' ); ?></p>
		</div>
		<?php
	endif;
}

/**
 * Prints the site title link of the phone header: the site title, or the
 * logo when "Show the logo on phones" is on (Customizer > Buddy Classic >
 * Logo) and a logo is set.
 *
 * Also the render callback of its Customizer partial.
 *
 * @since 1.2.0
 */
function buddy_classic_phone_site_title() {
	$name = get_bloginfo( 'name', 'display' );
	$logo = '';

	if ( get_theme_mod( 'buddy_classic_logo_phone', false ) ) {
		$logo = (string) get_theme_mod( 'buddy_classic_logo_phone_image', '' );
		if ( '' === $logo ) {
			$logo = (string) get_theme_mod( 'buddy_classic_logo', '' );
		}
	}

	if ( '' !== $logo ) :
		?>
		<a class="mobile-site-title mobile-site-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( $name ); ?>"></a>
	<?php else : ?>
		<a class="mobile-site-title" href="<?php echo esc_url( home_url( '/' ) ); ?>" title="<?php echo esc_attr( $name ); ?>" rel="home"><?php bloginfo( 'name' ); ?></a>
		<?php
	endif;
}

/**
 * Prints the header banner (Customizer > Buddy Classic > Header), when it is
 * on and has an image. Large screens only; the CSS hides it on phones.
 *
 * Also the render callback of its Customizer partial.
 *
 * @since 1.2.0
 */
function buddy_classic_header_banner() {
	$image = (string) get_theme_mod( 'buddy_classic_header_banner_image', '' );

	if ( ! get_theme_mod( 'buddy_classic_header_banner', false ) || '' === $image ) {
		return;
	}

	$link = (string) get_theme_mod( 'buddy_classic_header_banner_link', '' );
	$alt  = trim( (string) get_theme_mod( 'buddy_classic_header_banner_alt', '' ) );

	// A linked image needs a name for screen readers; fall back to the site title.
	if ( '' === $alt && '' !== $link ) {
		$alt = get_bloginfo( 'name', 'display' );
	}

	$img = '<img src="' . esc_url( $image ) . '" alt="' . esc_attr( $alt ) . '">';
	?>
	<div class="buddy-classic-header-banner">
		<?php if ( '' !== $link ) : ?>
			<a href="<?php echo esc_url( $link ); ?>"><?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built above from escaped parts. ?></a>
		<?php else : ?>
			<?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built above from escaped parts. ?>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * The sign-up button's text when none is set.
 *
 * @since 1.2.0
 *
 * @return string
 */
function buddy_classic_header_cta_default_text() {
	return __( 'Create Your Account', 'buddy-classic' );
}

/**
 * Whether the sign-up button (Customizer > Buddy Classic > Header) shows on
 * this page: it is on, the visitor is not logged in and registration is open
 * (BuddyPress's setting, or WordPress's when BuddyPress is off). The
 * Customizer preview always shows it, so the admin can see it there.
 *
 * @since 1.2.0
 *
 * @return bool
 */
function buddy_classic_header_cta_visible() {
	if ( ! get_theme_mod( 'buddy_classic_header_cta', false ) ) {
		return false;
	}

	if ( is_customize_preview() ) {
		return true;
	}

	if ( is_user_logged_in() ) {
		return false;
	}

	$open = function_exists( 'bp_get_signup_allowed' ) ? bp_get_signup_allowed() : (bool) get_option( 'users_can_register' );

	/**
	 * Filters whether the header sign-up button shows to this visitor.
	 *
	 * @since 1.2.0
	 *
	 * @param bool $open Whether registration is open.
	 */
	return (bool) apply_filters( 'buddy_classic_header_cta_visible', $open );
}

/**
 * The sign-up button's link: the one set in the Customizer, or the
 * registration page (BuddyPress's, or WordPress's when BuddyPress is off).
 *
 * @since 1.2.0
 *
 * @return string URL.
 */
function buddy_classic_header_cta_url() {
	$url = (string) get_theme_mod( 'buddy_classic_header_cta_link', '' );

	if ( '' === $url ) {
		$url = function_exists( 'bp_get_signup_page' ) ? bp_get_signup_page() : wp_registration_url();
	}

	return $url;
}

/**
 * Prints the sign-up button.
 *
 * It is printed twice: in the navigation bar ('nav', large screens) and as a
 * bar under the phone header ('phone'). The CSS shows one of them for each
 * width, so screen readers and the keyboard meet it once.
 *
 * @since 1.2.0
 *
 * @param string $where 'nav' or 'phone'.
 */
function buddy_classic_header_cta( $where = 'nav' ) {
	if ( ! buddy_classic_header_cta_visible() ) {
		return;
	}

	$where = 'phone' === $where ? 'phone' : 'nav';
	$text  = trim( (string) get_theme_mod( 'buddy_classic_header_cta_text', '' ) );
	$text  = '' === $text ? buddy_classic_header_cta_default_text() : $text;
	?>
	<div class="buddy-classic-header-cta buddy-classic-header-cta-<?php echo esc_attr( $where ); ?>" data-customize-partial-placement-context="<?php echo esc_attr( (string) wp_json_encode( array( 'where' => $where ) ) ); ?>">
		<a href="<?php echo esc_url( buddy_classic_header_cta_url() ); ?>" class="buddy-classic-header-cta-link"><?php echo esc_html( $text ); ?></a>
	</div>
	<?php
}

/**
 * Render callback of the sign-up button's Customizer partial.
 *
 * @since 1.2.0
 *
 * @param WP_Customize_Partial|null $partial Partial.
 * @param array<string, mixed>|null $context Placement context: 'where'.
 */
function buddy_classic_header_cta_partial( $partial = null, $context = null ) {
	buddy_classic_header_cta( is_array( $context ) && isset( $context['where'] ) ? (string) $context['where'] : 'nav' );
}

/**
 * The footer text used when none is set in the Customizer.
 *
 * @since 1.0.0
 *
 * @return string Text with the {year} and {site} placeholders.
 */
function buddy_classic_default_footer_text() {
	/* translators: Footer copyright line. Keep {year} (the current year) and {site} (the site title) untranslated. */
	return __( 'Copyright &copy; {year} {site}', 'buddy-classic' );
}

/**
 * The footer text, with the placeholders filled in.
 *
 * @since 1.0.0
 *
 * @return string HTML.
 */
function buddy_classic_footer_text() {
	$text = buddy_classic_sanitize_footer_text( get_theme_mod( 'buddy_classic_footer_text', '' ) );

	if ( '' === $text ) {
		$text = buddy_classic_default_footer_text();
	}

	$text = str_replace(
		array( '{year}', '{site}' ),
		array( esc_html( wp_date( 'Y' ) ), esc_html( get_bloginfo( 'name', 'display' ) ) ),
		$text
	);

	/**
	 * Filters the footer text.
	 *
	 * @since 1.0.0
	 *
	 * @param string $text HTML.
	 */
	return (string) apply_filters( 'buddy_classic_footer_text', $text );
}

/**
 * The theme credit in the footer.
 *
 * @since 1.0.0
 *
 * @return string HTML, or '' when hidden.
 */
function buddy_classic_footer_credit() {
	$credit = '';

	if ( get_theme_mod( 'buddy_classic_footer_credit', true ) ) {
		$credit = sprintf(
			/* translators: %s: the theme name, linked to its website. */
			__( 'Powered by %s', 'buddy-classic' ),
			'<a href="https://github.com/totallywp/buddy-classic">' . esc_html__( 'Buddy Classic', 'buddy-classic' ) . '</a>'
		);
	}

	/**
	 * Filters the theme credit in the footer.
	 *
	 * Return '' to remove it, or other HTML to replace it. The Customizer has an
	 * option to hide it.
	 *
	 * @since 1.0.0
	 *
	 * @param string $credit HTML, or '' when hidden in the Customizer.
	 */
	return (string) apply_filters( 'buddy_classic_footer_credit', $credit );
}

/**
 * Prints the footer text and the theme credit.
 *
 * Also the render callback of the footer's Customizer partial.
 *
 * @since 1.0.0
 */
function buddy_classic_footer_credits() {
	$parts = array_filter( array( buddy_classic_footer_text(), buddy_classic_footer_credit() ) );

	echo wp_kses_post( implode( ' &nbsp;&middot;&nbsp; ', $parts ) );
}

/**
 * Prints the footer's social icons.
 *
 * Also the render callback of the social links' Customizer partial.
 *
 * @since 1.0.0
 */
function buddy_classic_social_links() {
	echo '<ul class="social-icons">';

	foreach ( buddy_classic_social_networks() as $network => $label ) {
		$value = (string) get_theme_mod( 'buddy_classic_link_' . $network, '' );

		if ( '' === $value ) {
			continue;
		}

		$href = 'email' === $network ? 'mailto:' . antispambot( sanitize_email( $value ) ) : esc_url( $value );

		printf(
			'<li><a class="link-%1$s" title="%2$s" href="%3$s"%4$s><span></span></a></li>',
			esc_attr( $network ),
			esc_attr( $label ),
			esc_attr( $href ),
			'email' === $network ? '' : ' target="_blank" rel="noopener"'
		);
	}

	echo '</ul>';
}
