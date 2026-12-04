<?php
/**
 * Back-compat layer for child themes written for BuddyBoss 3.x.
 *
 * Buddy Classic renamed every buddyboss_* / BuddyBoss_* / BUDDYBOSS_* identifier
 * to buddy_classic_* / Buddy_Classic_* / BUDDY_CLASSIC_* (version 0.9.0). This
 * file keeps the old public names working for child themes that were pointed at
 * Buddy Classic (`Template: buddy-classic`):
 *
 * - the old custom hooks still fire, through do_action_deprecated() and
 *   apply_filters_deprecated() (they only emit a notice when something is hooked);
 * - the buddyboss() accessor, commonly used template helpers and the pluggable
 *   functions keep working as thin deprecated wrappers;
 * - a child theme that still defines one of the old pluggable functions
 *   (e.g. buddyboss_entry_meta()) still overrides the theme's version;
 * - the old constants and globals stay available as aliases.
 *
 * This file is loaded before the rest of the theme code, so the pluggable
 * overrides below are in place before the theme defines its defaults.
 *
 * @package Buddy_Classic
 * @since 0.9.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.NamingConventions.PrefixAllGlobals.VariableConstantNameFound -- Back-compat aliases must keep the BuddyBoss 3.x names.

/**
 * Old custom hooks, mapped to their replacements.
 *
 * @since 0.9.0
 *
 * @return array<string, array{0: string, 1: string}> New hook => array( old hook, 'action'|'filter' ).
 */
function buddy_classic_deprecated_hooks() {
	return array(
		'buddy_classic_before_header'          => array( 'buddyboss_before_header', 'action' ),
		'buddy_classic_after_header'           => array( 'buddyboss_after_header', 'action' ),
		'buddy_classic_inside_wrapper'         => array( 'buddyboss_inside_wrapper', 'action' ),
		'buddy_classic_pics_pic_posted'        => array( 'buddyboss_pics_pic_posted', 'action' ),
		'buddy_classic_add_attachment'         => array( 'buddyboss_add_attachment', 'action' ),
		'buddy_classic_author_bio_avatar_size' => array( 'buddyboss_author_bio_avatar_size', 'filter' ),
		'buddy_classic_attachment_size'        => array( 'buddyboss_attachment_size', 'filter' ),
		'buddy_classic_pics_pictures'          => array( 'buddyboss_pics_pictures', 'filter' ),
	);
}

/**
 * Fires the deprecated action that matches the current (new) action.
 *
 * @since 0.9.0
 *
 * @param mixed ...$args Arguments passed to the new action.
 */
function buddy_classic_fire_deprecated_action( ...$args ) {
	$map = buddy_classic_deprecated_hooks();
	$new = current_action();

	if ( isset( $map[ $new ] ) ) {
		do_action_deprecated( $map[ $new ][0], $args, '0.9.0', $new );
	}
}

/**
 * Applies the deprecated filter that matches the current (new) filter.
 *
 * @since 0.9.0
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
		$value = apply_filters_deprecated( $map[ $new ][0], $args, '0.9.0', $new );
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
		 * @since 0.9.0
		 */
		function buddy_classic_entry_meta() {
			_deprecated_function( 'buddyboss_entry_meta', '0.9.0', 'buddy_classic_entry_meta' );
			buddyboss_entry_meta();
		}
	}
} else {
	/**
	 * Deprecated, use buddy_classic_entry_meta().
	 *
	 * @deprecated 0.9.0
	 */
	function buddyboss_entry_meta() {
		_deprecated_function( __FUNCTION__, '0.9.0', 'buddy_classic_entry_meta' );
		buddy_classic_entry_meta();
	}
}

if ( function_exists( 'buddyboss_comment' ) ) {
	if ( ! function_exists( 'buddy_classic_comment' ) ) {
		/**
		 * Child theme override defined under the old name.
		 *
		 * @since 0.9.0
		 *
		 * @param WP_Comment $comment Comment.
		 * @param array      $args    wp_list_comments() arguments.
		 * @param int        $depth   Comment depth.
		 */
		function buddy_classic_comment( $comment, $args, $depth ) {
			_deprecated_function( 'buddyboss_comment', '0.9.0', 'buddy_classic_comment' );
			buddyboss_comment( $comment, $args, $depth );
		}
	}
} else {
	/**
	 * Deprecated, use buddy_classic_comment().
	 *
	 * @deprecated 0.9.0
	 *
	 * @param WP_Comment $comment Comment.
	 * @param array      $args    wp_list_comments() arguments.
	 * @param int        $depth   Comment depth.
	 */
	function buddyboss_comment( $comment, $args, $depth ) {
		_deprecated_function( __FUNCTION__, '0.9.0', 'buddy_classic_comment' );
		buddy_classic_comment( $comment, $args, $depth );
	}
}

if ( function_exists( 'buddyboss_content_nav' ) ) {
	if ( ! function_exists( 'buddy_classic_content_nav' ) ) {
		/**
		 * Child theme override defined under the old name.
		 *
		 * @since 0.9.0
		 *
		 * @param string $nav_id Navigation element id.
		 */
		function buddy_classic_content_nav( $nav_id ) {
			_deprecated_function( 'buddyboss_content_nav', '0.9.0', 'buddy_classic_content_nav' );
			buddyboss_content_nav( $nav_id );
		}
	}
} else {
	/**
	 * Deprecated, use buddy_classic_content_nav().
	 *
	 * @deprecated 0.9.0
	 *
	 * @param string $nav_id Navigation element id.
	 */
	function buddyboss_content_nav( $nav_id ) {
		_deprecated_function( __FUNCTION__, '0.9.0', 'buddy_classic_content_nav' );
		buddy_classic_content_nav( $nav_id );
	}
}

if ( function_exists( 'buddyboss_addgravatar' ) ) {
	if ( ! function_exists( 'buddy_classic_addgravatar' ) ) {
		/**
		 * Child theme override defined under the old name. As in BuddyBoss 3.x,
		 * an override is not hooked automatically; the child theme hooks it.
		 *
		 * @since 0.9.0
		 *
		 * @param array $avatar_defaults Default avatars.
		 * @return array
		 */
		function buddy_classic_addgravatar( $avatar_defaults ) {
			_deprecated_function( 'buddyboss_addgravatar', '0.9.0', 'buddy_classic_addgravatar' );
			return buddyboss_addgravatar( $avatar_defaults );
		}
	}
} else {
	/**
	 * Deprecated, use buddy_classic_addgravatar().
	 *
	 * @deprecated 0.9.0
	 *
	 * @param array $avatar_defaults Default avatars.
	 * @return array
	 */
	function buddyboss_addgravatar( $avatar_defaults ) {
		_deprecated_function( __FUNCTION__, '0.9.0', 'buddy_classic_addgravatar' );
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
	 * @deprecated 0.9.0
	 *
	 * @return Buddy_Classic_Theme
	 */
	function buddyboss() {
		_deprecated_function( __FUNCTION__, '0.9.0', 'buddy_classic' );
		return buddy_classic();
	}
}

if ( ! function_exists( 'buddyboss_pagination' ) ) {
	/**
	 * Deprecated, use buddy_classic_pagination().
	 *
	 * @deprecated 0.9.0
	 *
	 * @param string|int $pages Number of pages, '' to read it from the main query.
	 * @param int        $range Number of page links around the current page.
	 */
	function buddyboss_pagination( $pages = '', $range = 2 ) {
		_deprecated_function( __FUNCTION__, '0.9.0', 'buddy_classic_pagination' );
		buddy_classic_pagination( $pages, $range );
	}
}

if ( ! function_exists( 'buddyboss_is_admin' ) ) {
	/**
	 * Deprecated, use buddy_classic_is_admin().
	 *
	 * @deprecated 0.9.0
	 *
	 * @return bool
	 */
	function buddyboss_is_admin() {
		_deprecated_function( __FUNCTION__, '0.9.0', 'buddy_classic_is_admin' );
		return buddy_classic_is_admin();
	}
}

if ( ! function_exists( 'buddyboss_is_bp_active' ) ) {
	/**
	 * Deprecated, use buddy_classic_is_bp_active().
	 *
	 * @deprecated 0.9.0
	 *
	 * @return bool
	 */
	function buddyboss_is_bp_active() {
		_deprecated_function( __FUNCTION__, '0.9.0', 'buddy_classic_is_bp_active' );
		return buddy_classic_is_bp_active();
	}
}

if ( ! function_exists( 'buddyboss_log' ) ) {
	/**
	 * Deprecated, use buddy_classic_log().
	 *
	 * @deprecated 0.9.0
	 *
	 * @param mixed $msg Message to log.
	 */
	function buddyboss_log( $msg ) {
		_deprecated_function( __FUNCTION__, '0.9.0', 'buddy_classic_log' );
		buddy_classic_log( $msg );
	}
}

/**
 * Defines the old constants and globals as aliases of the new ones.
 *
 * Called right after the theme object is created (inc/init.php), when the
 * Wall/Photos modules already exist. Old constants that a site already
 * defined (e.g. in wp-config.php) were honoured when the new ones were set.
 *
 * @since 0.9.0
 */
function buddy_classic_define_legacy_aliases() {
	$constants = array(
		'BUDDYBOSS_DEBUG'        => 'BUDDY_CLASSIC_DEBUG',
		'BUDDYBOSS_WALL_ENABLED' => 'BUDDY_CLASSIC_WALL_ENABLED',
		'BUDDYBOSS_PICS_ENABLED' => 'BUDDY_CLASSIC_PICS_ENABLED',
		'BUDDYBOSS_PICS_SLUG'    => 'BUDDY_CLASSIC_PICS_SLUG',
	);

	foreach ( $constants as $old => $new ) {
		if ( ! defined( $old ) && defined( $new ) ) {
			define( $old, constant( $new ) );
		}
	}

	// Child theme templates reference these globals directly.
	$GLOBALS['buddyboss'] = $GLOBALS['buddy_classic'];

	if ( isset( $GLOBALS['buddy_classic_wall'] ) ) {
		$GLOBALS['buddyboss_wall'] = $GLOBALS['buddy_classic_wall'];
	}

	if ( isset( $GLOBALS['buddy_classic_pics'] ) ) {
		$GLOBALS['buddyboss_pics'] = $GLOBALS['buddy_classic_pics'];
	}
}

/**
 * Returns the value of a legacy constant if a site defined it, else a default.
 *
 * Used when the theme defines its BUDDY_CLASSIC_* constants, so a
 * define( 'BUDDYBOSS_DEBUG', true ) in wp-config.php keeps working.
 *
 * @since 0.9.0
 *
 * @param string $old     Legacy constant name.
 * @param mixed  $fallback Value to use when the legacy constant is not defined.
 * @return mixed
 */
function buddy_classic_legacy_constant( $old, $fallback ) {
	return defined( $old ) ? constant( $old ) : $fallback;
}

// phpcs:enable
