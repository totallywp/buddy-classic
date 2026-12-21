<?php
/**
 * Back-compat layer for child themes written for BuddyBoss 3.x and 4.x.
 *
 * Buddy Classic renamed every buddyboss_* / BuddyBoss_* / BUDDYBOSS_* identifier
 * to buddy_classic_* / Buddy_Classic_* / BUDDY_CLASSIC_* (version 1.0.0). This
 * file keeps the old public names working for child themes that were pointed at
 * Buddy Classic (`Template: buddy-classic`). BuddyBoss 4.x has the same
 * template helpers, hooks, constant and globals as 3.1; what it added that a
 * child theme can use is at the end of this file (since 1.1.0).
 *
 * - the old custom hooks still fire, through do_action_deprecated() and
 *   apply_filters_deprecated() (they only emit a notice when something is hooked);
 * - the buddyboss() accessor, commonly used template helpers and the pluggable
 *   functions keep working as thin deprecated wrappers;
 * - a child theme that still defines one of the old pluggable functions
 *   (e.g. buddyboss_entry_meta()) still overrides the theme's version;
 * - the old constants and globals stay available as aliases.
 *
 * The Wall is in the Buddy Extras plugin, and Photos are in a plugin of their
 * own (in Buddy Extras up to 1.6.0). The plugins kept the old names (hooks, template
 * helpers, BUDDYBOSS_WALL_ENABLED and the other module constants,
 * $buddyboss_wall, $buddyboss_pics); newer versions drop them. Whatever the
 * plugins no longer define, this file does, from what the plugins say under
 * their own names: the module constants (false while a module is off, so old
 * templates that test them still run), the globals and
 * wall_add_likes_comments(). Slides
 * came back from Buddy Extras in 1.4.0: while the theme runs them,
 * buddy_classic_slides_declare_old_names() offers the plugin's names.
 *
 * This file is loaded before the rest of the theme code, so the pluggable
 * overrides below are in place before the theme defines its defaults.
 *
 * @package Buddy_Classic
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.NamingConventions.PrefixAllGlobals.VariableConstantNameFound -- Back-compat aliases must keep the BuddyBoss 3.x names.

/**
 * Old custom hooks, mapped to their replacements.
 *
 * @since 1.0.0
 *
 * @return array<string, array{0: string, 1: string}> New hook => array( old hook, 'action'|'filter' ).
 */
function buddy_classic_deprecated_hooks() {
	return array(
		'buddy_classic_before_header'          => array( 'buddyboss_before_header', 'action' ),
		'buddy_classic_after_header'           => array( 'buddyboss_after_header', 'action' ),
		'buddy_classic_inside_wrapper'         => array( 'buddyboss_inside_wrapper', 'action' ),
		'buddy_classic_author_bio_avatar_size' => array( 'buddyboss_author_bio_avatar_size', 'filter' ),
		'buddy_classic_attachment_size'        => array( 'buddyboss_attachment_size', 'filter' ),
	);
}

/**
 * Fires the deprecated action that matches the current (new) action.
 *
 * @since 1.0.0
 *
 * @param mixed ...$args Arguments passed to the new action.
 */
function buddy_classic_fire_deprecated_action( ...$args ) {
	$map = buddy_classic_deprecated_hooks();
	$new = current_action();

	if ( isset( $map[ $new ] ) ) {
		do_action_deprecated( $map[ $new ][0], $args, '1.0.0', $new );
	}
}

/**
 * Applies the deprecated filter that matches the current (new) filter.
 *
 * @since 1.0.0
 *
 * @param mixed $value   Value being filtered.
 * @param mixed ...$args Further arguments passed to the new filter.
 * @return mixed
 */
function buddy_classic_apply_deprecated_filter( $value, ...$args ) {
	$map = buddy_classic_deprecated_hooks();
	$new = current_filter();

	if ( isset( $map[ $new ] ) ) {
		array_unshift( $args, $value );
		$value = apply_filters_deprecated( $map[ $new ][0], $args, '1.0.0', $new );
	}

	return $value;
}

foreach ( buddy_classic_deprecated_hooks() as $buddy_classic_new_hook => $buddy_classic_old_hook ) {
	if ( 'filter' === $buddy_classic_old_hook[1] ) {
		add_filter( $buddy_classic_new_hook, 'buddy_classic_apply_deprecated_filter', 10, 99 );
	} else {
		add_action( $buddy_classic_new_hook, 'buddy_classic_fire_deprecated_action', 10, 99 );
	}
}
unset( $buddy_classic_new_hook, $buddy_classic_old_hook );

/*
 * Pluggable functions.
 *
 * A child theme may still define the old name. Child theme functions.php files
 * load before the parent's, so if the old function exists here it came from the
 * child theme: route the new name to it, so the theme's default is skipped.
 * Otherwise define the old name as a deprecated wrapper around the new one.
 */

if ( function_exists( 'buddyboss_entry_meta' ) ) {
	if ( ! function_exists( 'buddy_classic_entry_meta' ) ) {
		/**
		 * Child theme override defined under the old name.
		 *
		 * @since 1.0.0
		 */
		function buddy_classic_entry_meta() {
			_deprecated_function( 'buddyboss_entry_meta', '1.0.0', 'buddy_classic_entry_meta' );
			buddyboss_entry_meta();
		}
	}
} else {
	/**
	 * Deprecated, use buddy_classic_entry_meta().
	 *
	 * @deprecated 1.0.0
	 */
	function buddyboss_entry_meta() {
		_deprecated_function( __FUNCTION__, '1.0.0', 'buddy_classic_entry_meta' );
		buddy_classic_entry_meta();
	}
}

if ( function_exists( 'buddyboss_comment' ) ) {
	if ( ! function_exists( 'buddy_classic_comment' ) ) {
		/**
		 * Child theme override defined under the old name.
		 *
		 * @since 1.0.0
		 *
		 * @param WP_Comment $comment Comment.
		 * @param array      $args    wp_list_comments() arguments.
		 * @param int        $depth   Comment depth.
		 */
		function buddy_classic_comment( $comment, $args, $depth ) {
			_deprecated_function( 'buddyboss_comment', '1.0.0', 'buddy_classic_comment' );
			buddyboss_comment( $comment, $args, $depth );
		}
	}
} else {
	/**
	 * Deprecated, use buddy_classic_comment().
	 *
	 * @deprecated 1.0.0
	 *
	 * @param WP_Comment $comment Comment.
	 * @param array      $args    wp_list_comments() arguments.
	 * @param int        $depth   Comment depth.
	 */
	function buddyboss_comment( $comment, $args, $depth ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'buddy_classic_comment' );
		buddy_classic_comment( $comment, $args, $depth );
	}
}

if ( function_exists( 'buddyboss_content_nav' ) ) {
	if ( ! function_exists( 'buddy_classic_content_nav' ) ) {
		/**
		 * Child theme override defined under the old name.
		 *
		 * @since 1.0.0
		 *
		 * @param string $nav_id Navigation element id.
		 */
		function buddy_classic_content_nav( $nav_id ) {
			_deprecated_function( 'buddyboss_content_nav', '1.0.0', 'buddy_classic_content_nav' );
			buddyboss_content_nav( $nav_id );
		}
	}
} else {
	/**
	 * Deprecated, use buddy_classic_content_nav().
	 *
	 * @deprecated 1.0.0
	 *
	 * @param string $nav_id Navigation element id.
	 */
	function buddyboss_content_nav( $nav_id ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'buddy_classic_content_nav' );
		buddy_classic_content_nav( $nav_id );
	}
}

if ( function_exists( 'buddyboss_addgravatar' ) ) {
	if ( ! function_exists( 'buddy_classic_addgravatar' ) ) {
		/**
		 * Child theme override defined under the old name. As in BuddyBoss 3.x,
		 * an override is not hooked automatically; the child theme hooks it.
		 *
		 * @since 1.0.0
		 *
		 * @param array $avatar_defaults Default avatars.
		 * @return array
		 */
		function buddy_classic_addgravatar( $avatar_defaults ) {
			_deprecated_function( 'buddyboss_addgravatar', '1.0.0', 'buddy_classic_addgravatar' );
			return buddyboss_addgravatar( $avatar_defaults );
		}
	}
} else {
	/**
	 * Deprecated, use buddy_classic_addgravatar().
	 *
	 * @deprecated 1.0.0
	 *
	 * @param array $avatar_defaults Default avatars.
	 * @return array
	 */
	function buddyboss_addgravatar( $avatar_defaults ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'buddy_classic_addgravatar' );
		return buddy_classic_addgravatar( $avatar_defaults );
	}
}

/*
 * Accessor and template helpers that child theme templates call.
 */

if ( ! function_exists( 'buddyboss' ) ) {
	/**
	 * Deprecated, use buddy_classic().
	 *
	 * @deprecated 1.0.0
	 *
	 * @return Buddy_Classic_Theme
	 */
	function buddyboss() {
		_deprecated_function( __FUNCTION__, '1.0.0', 'buddy_classic' );
		return buddy_classic();
	}
}

if ( ! function_exists( 'buddyboss_pagination' ) ) {
	/**
	 * Deprecated, use buddy_classic_pagination().
	 *
	 * @deprecated 1.0.0
	 *
	 * @param string|int $pages Number of pages, '' to read it from the main query.
	 * @param int        $range Number of page links around the current page.
	 */
	function buddyboss_pagination( $pages = '', $range = 2 ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'buddy_classic_pagination' );
		buddy_classic_pagination( $pages, $range );
	}
}

if ( ! function_exists( 'buddyboss_is_admin' ) ) {
	/**
	 * Deprecated, use buddy_classic_is_admin().
	 *
	 * @deprecated 1.0.0
	 *
	 * @return bool
	 */
	function buddyboss_is_admin() {
		_deprecated_function( __FUNCTION__, '1.0.0', 'buddy_classic_is_admin' );
		return buddy_classic_is_admin();
	}
}

if ( ! function_exists( 'buddyboss_is_bp_active' ) ) {
	/**
	 * Deprecated, use buddy_classic_is_bp_active().
	 *
	 * @deprecated 1.0.0
	 *
	 * @return bool
	 */
	function buddyboss_is_bp_active() {
		_deprecated_function( __FUNCTION__, '1.0.0', 'buddy_classic_is_bp_active' );
		return buddy_classic_is_bp_active();
	}
}

if ( ! function_exists( 'buddyboss_log' ) ) {
	/**
	 * Deprecated, use buddy_classic_log().
	 *
	 * @deprecated 1.0.0
	 *
	 * @param mixed $msg Message to log.
	 */
	function buddyboss_log( $msg ) {
		_deprecated_function( __FUNCTION__, '1.0.0', 'buddy_classic_log' );
		buddy_classic_log( $msg );
	}
}

/**
 * Defines the old constants and globals as aliases of the new ones.
 *
 * Called right after the theme object is created (inc/init.php). Old
 * constants that a site already defined (e.g. in wp-config.php) were honoured
 * when the new ones were set.
 *
 * @since 1.0.0
 */
function buddy_classic_define_legacy_aliases() {
	if ( ! defined( 'BUDDYBOSS_DEBUG' ) && defined( 'BUDDY_CLASSIC_DEBUG' ) ) {
		define( 'BUDDYBOSS_DEBUG', BUDDY_CLASSIC_DEBUG );
	}

	// Buddy Extras and the plugin that runs Photos defined these (on
	// plugins_loaded, so before the theme loads) up to Buddy Extras 3.0.0
	// and the photos plugin's 0.3.0. What they did not define is defined here, from
	// what they say under their own names.
	foreach ( buddy_classic_legacy_module_constants() as $constant => $value ) {
		if ( ! defined( $constant ) ) {
			define( $constant, $value );
		}
	}
	foreach ( buddy_classic_legacy_module_globals() as $name => $component ) {
		if ( ! isset( $GLOBALS[ $name ] ) ) {
			$GLOBALS[ $name ] = $component;
		}
	}

	// Child theme templates reference this global directly.
	$GLOBALS['buddyboss'] = $GLOBALS['buddy_classic'];
}

/**
 * The module constants of BuddyBoss 3.x (and the BUDDY_CLASSIC_ names Buddy
 * Classic gave them), with the values they have on this site: whether the
 * Wall and Photos are on, and the slug of the Photos tab ('pictures' while
 * photos are off, as in BuddyBoss 3.x).
 *
 * The Wall and Photos are set up on bp_include, before the theme loads, so
 * this is known when buddy_classic_define_legacy_aliases() runs.
 *
 * @since 1.4.2
 *
 * @return array<string, bool|string> Constant => value.
 */
function buddy_classic_legacy_module_constants() {
	$wall   = buddy_classic_extras_active( 'wall' );
	$photos = buddy_classic_extras_active( 'photos' );
	$slug   = buddy_classic_extras_photos_slug();
	$slug   = '' !== $slug ? $slug : 'pictures';

	return array(
		'BUDDYBOSS_WALL_ENABLED'     => $wall,
		'BUDDY_CLASSIC_WALL_ENABLED' => $wall,
		'BUDDYBOSS_PICS_ENABLED'     => $photos,
		'BUDDY_CLASSIC_PICS_ENABLED' => $photos,
		'BUDDYBOSS_PICS_SLUG'        => $slug,
		'BUDDY_CLASSIC_PICS_SLUG'    => $slug,
	);
}

/**
 * The globals of BuddyBoss 3.x's Wall and Photos (and the buddy_classic_
 * names Buddy Classic gave them) that child theme templates use: the
 * plugins' components, for the modules that are on.
 *
 * @since 1.4.2
 *
 * @return array<string, object> Global => component.
 */
function buddy_classic_legacy_module_globals() {
	$globals = array();

	$wall = function_exists( 'buddy_extras_wall' ) ? buddy_extras_wall() : null;
	if ( is_object( $wall ) ) {
		$globals['buddyboss_wall']     = $wall;
		$globals['buddy_classic_wall'] = $wall;
	}

	$photos = buddy_classic_extras_photos_component();
	if ( is_object( $photos ) ) {
		$globals['buddyboss_pics']     = $photos;
		$globals['buddy_classic_pics'] = $photos;
	}

	return $globals;
}

/**
 * JavaScript parameters that a BuddyBoss 3.x child theme added to the old
 * $buddyboss_js_params global.
 *
 * @since 1.0.0
 *
 * @return array<string, mixed>
 */
function buddy_classic_legacy_js_params() {
	return ! empty( $GLOBALS['buddyboss_js_params'] ) && is_array( $GLOBALS['buddyboss_js_params'] ) ? $GLOBALS['buddyboss_js_params'] : array();
}

/**
 * Returns the value of a legacy constant if a site defined it, else a default.
 *
 * Used when the theme defines its BUDDY_CLASSIC_* constants, so a
 * define( 'BUDDYBOSS_DEBUG', true ) in wp-config.php keeps working.
 *
 * @since 1.0.0
 *
 * @param string $old     Legacy constant name.
 * @param mixed  $fallback Value to use when the legacy constant is not defined.
 * @return mixed
 */
function buddy_classic_legacy_constant( $old, $fallback ) {
	return defined( $old ) ? constant( $old ) : $fallback;
}

/*
 * Helpers a child theme's functions.php may call (BuddyBoss 3.x and 4.x).
 */

if ( ! function_exists( 'buddyboss_is_plugin_active' ) ) {
	/**
	 * Deprecated, use buddy_classic_is_plugin_active().
	 *
	 * @since 1.1.0
	 * @deprecated 1.1.0
	 *
	 * @param string $plugin Plugin file, e.g. buddypress/bp-loader.php.
	 * @return bool
	 */
	function buddyboss_is_plugin_active( $plugin ) {
		_deprecated_function( __FUNCTION__, '1.1.0', 'buddy_classic_is_plugin_active' );
		return buddy_classic_is_plugin_active( $plugin );
	}
}

if ( ! function_exists( 'buddyboss_is_login_page' ) ) {
	/**
	 * Deprecated, use buddy_classic_is_login_page().
	 *
	 * @since 1.1.0
	 * @deprecated 1.1.0
	 *
	 * @return bool
	 */
	function buddyboss_is_login_page() {
		_deprecated_function( __FUNCTION__, '1.1.0', 'buddy_classic_is_login_page' );
		return buddy_classic_is_login_page();
	}
}

if ( ! function_exists( 'buddyboss_get_fontstack' ) ) {
	/**
	 * Deprecated, use buddy_classic_get_fontstack(). Takes a Buddy Classic
	 * font setting; an old boss_* one is read under its new name.
	 *
	 * @since 1.1.0
	 * @deprecated 1.1.0
	 *
	 * @param string $fontkey Font setting, e.g. boss_body_font_family.
	 * @return string CSS font stack.
	 */
	function buddyboss_get_fontstack( $fontkey ) {
		_deprecated_function( __FUNCTION__, '1.1.0', 'buddy_classic_get_fontstack' );
		return buddy_classic_get_fontstack( preg_replace( '/^boss_/', 'buddy_classic_', (string) $fontkey ) );
	}
}

if ( ! function_exists( 'buddyboss_sanitize_text' ) ) {
	/**
	 * Deprecated. The sanitize callback BuddyBoss 3.x and 4.x gave their text
	 * settings; a child theme that registers its own Customizer setting with
	 * it keeps working (a missing callback would be a fatal error).
	 *
	 * @since 1.1.0
	 * @deprecated 1.1.0
	 *
	 * @param string $input Value.
	 * @return string
	 */
	function buddyboss_sanitize_text( $input ) {
		_deprecated_function( __FUNCTION__, '1.1.0', 'wp_kses_post' );
		return wp_kses_post( force_balance_tags( (string) $input ) );
	}
}

/*
 * BuddyBoss 4.x.
 */

if ( ! function_exists( 'buddyboss_post_featured_image_sizes' ) ) {
	/**
	 * Deprecated. The choices of BuddyBoss 4.x's "Featured Image Size" setting,
	 * through its buddyboss_post_featured_image_size filter. Buddy Classic has
	 * no such setting: it shows the thumbnail in post lists only.
	 *
	 * @since 1.1.0
	 * @deprecated 1.1.0
	 *
	 * @return array<string, string> Image size => label.
	 */
	function buddyboss_post_featured_image_sizes() {
		_deprecated_function( __FUNCTION__, '1.1.0' );
		$sizes = array(
			'large'     => 'Large',
			'medium'    => 'Medium',
			'thumbnail' => 'Thumbnail',
		);
		return apply_filters_deprecated( 'buddyboss_post_featured_image_size', array( $sizes ), '1.1.0' );
	}
}

/**
 * Runs a child theme's buddyboss_dequeue_styles() where BuddyBoss 4.x did.
 *
 * BuddyBoss 4.2.5 made that function pluggable and hooked it to
 * wp_enqueue_scripts. Buddy Classic does not define it, so if it exists it
 * is the child theme's own version.
 *
 * @since 1.1.0
 */
function buddy_classic_legacy_dequeue_styles() {
	if ( function_exists( 'buddyboss_dequeue_styles' ) ) {
		buddyboss_dequeue_styles();
	}
}
add_action( 'wp_enqueue_scripts', 'buddy_classic_legacy_dequeue_styles', 20 );

/**
 * Old style and script handles a child theme may list as dependencies, and
 * the Buddy Classic handles they stand for.
 *
 * A child stylesheet that depends on a handle that is not registered is not
 * loaded at all, so the old handles are registered as empty aliases that
 * load the new ones.
 *
 * @since 1.1.0
 *
 * @return array{styles: array<string, string>, scripts: array<string, string>}
 */
function buddy_classic_legacy_handles() {
	return array(
		'styles'  => array(
			'buddyboss-wp-frontend'      => 'buddy_classic_wp_frontend',
			'buddyboss-bp-frontend'      => 'buddy_classic_bp_frontend',
			'buddyboss-bbpress-frontend' => 'buddy_classic_bbpress_frontend',
			'buddyboss-wp-plugins'       => 'buddy_classic_wp_plugins',
			// Buddy Extras' handles of the slideshow, while the theme runs it.
			'buddy_extras_slides'        => 'buddy_classic_slides',
		),
		'scripts' => array(
			'buddyboss-main'          => 'buddy_classic_main',
			'buddyboss-buddypress-js' => 'buddy_classic_buddypress_js',
			'buddy_extras_slider'     => 'buddy_classic_slider',
		),
	);
}

/**
 * Registers the old handles (after the theme's own, before child themes,
 * which BuddyBoss told to use priority 9999), and gives a child theme's
 * scripts BuddyBoss 4.x's BuddyBossOptions JavaScript object.
 *
 * @since 1.1.0
 */
function buddy_classic_register_legacy_handles() {
	if ( is_admin() ) {
		return;
	}

	$handles = buddy_classic_legacy_handles();
	foreach ( $handles['styles'] as $old => $new ) {
		if ( wp_style_is( $new, 'registered' ) && ! wp_style_is( $old, 'registered' ) ) {
			wp_register_style( $old, false, array( $new ), BUDDY_CLASSIC_VERSION );
		}
	}
	foreach ( $handles['scripts'] as $old => $new ) {
		if ( wp_script_is( $new, 'registered' ) && ! wp_script_is( $old, 'registered' ) ) {
			wp_register_script( $old, false, array( $new ), BUDDY_CLASSIC_VERSION, false );
		}
	}

	// Only a child theme can have scripts that read it.
	if ( is_child_theme() && wp_script_is( 'buddy_classic_main', 'registered' ) ) {
		$options = array(
			'select_label'  => __( 'Show:', 'buddy-classic' ),
			'post_in_label' => __( 'Post in:', 'buddy-classic' ),
			'tpl_url'       => get_template_directory_uri(),
			'child_url'     => get_stylesheet_directory_uri(),
			'user_profile'  => function_exists( 'bp_displayed_user_url' ) && bp_displayed_user_id() ? bp_displayed_user_url() : null,
		);
		$options = apply_filters_deprecated( 'buddyboss_js_vars', array( $options ), '1.1.0' );

		wp_add_inline_script( 'buddy_classic_main', 'var BuddyBossOptions = ' . wp_json_encode( $options ) . ';', 'before' );
	}
}
add_action( 'wp_enqueue_scripts', 'buddy_classic_register_legacy_handles', 11 );

/*
 * Slides: the names of Buddy Extras, which ran them until 1.4.0.
 */

/**
 * Offers the names of Buddy Extras' slideshow that a child theme's templates
 * may use (a copy of content-slides.php calls buddy_extras_slides(), a copy of
 * the plugin's slides.php names its image size), while the theme runs Slides.
 *
 * On template_redirect, right before a page of the front end is printed, and
 * nowhere else. An older Buddy Extras declares these names without asking
 * whether they exist, and WordPress loads a plugin in the request that
 * activates it, after the theme: a name declared in wp-admin, WP-CLI, REST,
 * AJAX or cron would stop the site there with "Cannot redeclare". None of
 * those gets to template_redirect. Never declare a buddy_extras_ or
 * bc_extras_ name anywhere else.
 *
 * @since 1.4.0
 */
function buddy_classic_slides_declare_old_names() {
	if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) || 'theme' !== buddy_classic_slides_owner() ) {
		return;
	}

	require_once __DIR__ . '/slides/slides-old-names.php';
}
add_action( 'template_redirect', 'buddy_classic_slides_declare_old_names', 0 );

/*
 * The Wall: the template helper of BuddyBoss 3.x, which Buddy Extras kept up
 * to 3.0.0.
 */

/**
 * Offers wall_add_likes_comments(), which a child theme's copy of BuddyBoss
 * 3.x's activity/entry-wall.php calls, when no plugin declared it.
 *
 * Only where a template is printed: on template_redirect, and in AJAX
 * requests that are not WordPress's own (the activity stream's "Load More"
 * prints entries). Not in wp-admin, WP-CLI, REST or cron, and not in an AJAX
 * request that can activate a plugin: a plugin that declares the name without
 * asking, activated after the theme has loaded, would stop that request with
 * "Cannot redeclare".
 *
 * @since 1.4.2
 */
function buddy_classic_wall_declare_old_names() {
	if ( function_exists( 'wall_add_likes_comments' ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return;
	}

	if ( wp_doing_ajax() ) {
		if ( ! buddy_classic_ajax_may_print_templates() ) {
			return;
		}
	} elseif ( is_admin() ) {
		return;
	}

	require_once __DIR__ . '/wall-old-names.php';
}
add_action( 'template_redirect', 'buddy_classic_wall_declare_old_names', 0 );
add_action( 'admin_init', 'buddy_classic_wall_declare_old_names', 0 );

/**
 * Whether this AJAX request may print a template: its action is not one of
 * WordPress's own (admin-ajax.php declares a wp_ajax_{action} handler for
 * each of those before admin_init) and has nothing to do with plugins or
 * themes. Known from admin_init on; earlier, no.
 *
 * @since 1.4.2
 *
 * @return bool
 */
function buddy_classic_ajax_may_print_templates() {
	if ( ! did_action( 'admin_init' ) && 'admin_init' !== current_action() ) {
		return false;
	}

	// Read-only: which action this is. The action checks its own nonce.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing
	$action = isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
	if ( '' === $action || false !== strpos( $action, 'plugin' ) || false !== strpos( $action, 'theme' ) ) {
		return false;
	}

	return ! function_exists( 'wp_ajax_' . str_replace( '-', '_', $action ) );
}

/**
 * Says that an old name of the slideshow was used, when the active theme
 * called it: a plugin that calls it has Buddy Extras in mind and is right to.
 *
 * @since 1.4.0
 *
 * @param string $name The old function.
 */
function buddy_classic_slides_old_name_used( $name ) {
	// The caller of the old function: two frames up.
	$trace = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 2 ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- Only to tell whose code called the old name.
	$file  = isset( $trace[1]['file'] ) ? wp_normalize_path( (string) $trace[1]['file'] ) : '';

	if ( 0 === strpos( $file, trailingslashit( wp_normalize_path( get_stylesheet_directory() ) ) ) ) {
		_deprecated_function( esc_html( $name ), 'Buddy Classic 1.4.0', 'buddy_classic_slides' );
	}
}

// A BUDDYBOSS_DEBUG defined in wp-config.php still turns on debugging.
if ( ! defined( 'BUDDY_CLASSIC_DEBUG' ) && defined( 'BUDDYBOSS_DEBUG' ) ) {
	define( 'BUDDY_CLASSIC_DEBUG', (bool) BUDDYBOSS_DEBUG );
}

// phpcs:enable
