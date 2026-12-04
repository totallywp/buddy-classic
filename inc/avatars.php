<?php
/**
 * Default member and group avatars.
 *
 * Customizer > Buddy Classic > Default Avatars picks, for members and for
 * groups, BuddyPress's own default, the picture bundled with the theme
 * (images/avatar-member.png, images/avatar-group.png) or an uploaded one. The
 * choice is applied through BuddyPress's default-avatar filters, so uploaded
 * avatars are never replaced and BuddyPress keeps sizes, classes and alt text.
 *
 * Defaults match the look before this setting existed: BuddyPress's default
 * for members, the bundled globe for groups.
 *
 * @package Buddy_Classic
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The choice used when none was saved.
 *
 * @since 1.0.0
 *
 * @param string $kind 'member' or 'group'.
 * @return string 'buddypress', 'theme' or 'custom'.
 */
function buddy_classic_default_avatar_choice( $kind ) {
	return 'group' === $kind ? 'theme' : 'buddypress';
}

/**
 * Sanitizes an avatar choice.
 *
 * @since 1.0.0
 *
 * @param mixed $input Choice.
 * @return string 'buddypress', 'theme' or 'custom' ('buddypress' when unknown).
 */
function buddy_classic_sanitize_avatar_choice( $input ) {
	return ( is_string( $input ) && in_array( $input, array( 'buddypress', 'theme', 'custom' ), true ) ) ? $input : 'buddypress';
}

/**
 * URL of the default avatar for members or groups, if the theme sets one.
 *
 * @since 1.0.0
 *
 * @param string $kind 'member' or 'group'.
 * @return string Image URL, or '' to leave BuddyPress's default.
 */
function buddy_classic_default_avatar_url( $kind ) {
	$choice = buddy_classic_sanitize_avatar_choice( get_theme_mod( 'buddy_classic_' . $kind . '_avatar', buddy_classic_default_avatar_choice( $kind ) ) );
	$url    = '';

	if ( 'theme' === $choice ) {
		$url = get_template_directory_uri() . '/images/avatar-' . $kind . '.png';
	} elseif ( 'custom' === $choice ) {
		$url = (string) get_theme_mod( 'buddy_classic_' . $kind . '_avatar_image', '' );
	}

	/**
	 * Filters the default avatar URL set by the theme.
	 *
	 * Return '' to leave BuddyPress's default.
	 *
	 * @since 1.0.0
	 *
	 * @param string $url    Image URL, or ''.
	 * @param string $kind 'member' or 'group'.
	 * @param string $choice 'buddypress', 'theme' or 'custom'.
	 */
	return (string) apply_filters( 'buddy_classic_default_avatar_url', esc_url_raw( $url ), $kind, $choice );
}

/**
 * Maps a BuddyPress avatar object to the theme's name for it.
 *
 * @since 1.0.0
 *
 * @param array $params bp_core_fetch_avatar() parameters.
 * @return string 'member', 'group' or ''.
 */
function buddy_classic_avatar_object( $params ) {
	$kind = isset( $params['object'] ) ? $params['object'] : '';

	if ( 'user' === $kind ) {
		return 'member';
	}

	return 'group' === $kind ? 'group' : '';
}

/**
 * Skips Gravatar when the theme provides the default picture.
 *
 * BuddyPress only reaches this for items without an uploaded avatar. Gravatar
 * would show its own default image, or a Gravatar the member set up elsewhere,
 * instead of the chosen picture.
 *
 * @since 1.0.0
 *
 * @param bool  $no_grav Whether to skip Gravatar.
 * @param array $params  bp_core_fetch_avatar() parameters.
 * @return bool
 */
function buddy_classic_avatar_no_gravatar( $no_grav, $params ) {
	$kind = buddy_classic_avatar_object( $params );

	if ( '' !== $kind && '' !== buddy_classic_default_avatar_url( $kind ) ) {
		return true;
	}

	return $no_grav;
}
add_filter( 'bp_core_fetch_avatar_no_grav', 'buddy_classic_avatar_no_gravatar', 10, 2 );

/**
 * The default member avatar.
 *
 * @since 1.0.0
 *
 * @param string $url BuddyPress's default avatar URL.
 * @return string
 */
function buddy_classic_default_member_avatar( $url ) {
	$theme = buddy_classic_default_avatar_url( 'member' );

	return '' !== $theme ? $theme : $url;
}
add_filter( 'bp_core_default_avatar_user', 'buddy_classic_default_member_avatar' );

/**
 * The default group avatar.
 *
 * @since 1.0.0
 *
 * @param string $url BuddyPress's default avatar URL.
 * @return string
 */
function buddy_classic_default_group_avatar( $url ) {
	$theme = buddy_classic_default_avatar_url( 'group' );

	return '' !== $theme ? $theme : $url;
}
add_filter( 'bp_core_default_avatar_group', 'buddy_classic_default_group_avatar' );

if ( ! function_exists( 'buddy_classic_addgravatar' ) ) {
	/**
	 * Offers the bundled silhouette under Settings > Discussion > Default Avatar.
	 *
	 * That setting is used by Gravatar for blog comments, so it only works
	 * when Gravatar can fetch the image (a publicly reachable site).
	 * Pluggable: a child theme can define its own.
	 *
	 * @since BuddyBoss 2.0
	 *
	 * @param array<string, string> $avatar_defaults Image URL or key => label.
	 * @return array<string, string>
	 */
	function buddy_classic_addgravatar( $avatar_defaults ) {
		$avatar_defaults[ get_template_directory_uri() . '/images/avatar-member.png' ] = __( 'Buddy Classic silhouette', 'buddy-classic' );

		return $avatar_defaults;
	}
	add_filter( 'avatar_defaults', 'buddy_classic_addgravatar' );
}
