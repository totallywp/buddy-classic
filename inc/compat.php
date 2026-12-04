<?php
/**
 * Compatibility layer for modern BuddyPress (12+), WordPress and PHP 8.
 *
 * BuddyBoss 3.x was written against BuddyPress 1.8/1.9. This file restores
 * the functions that have since been removed from BuddyPress so
 * the theme templates keep working. Everything is guarded, so plugins such as
 * BP Classic can still provide their own versions.
 *
 * @package Buddy_Classic
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Polyfills for functions removed from BuddyPress; they must keep BuddyPress's names.
if ( function_exists( 'buddypress' ) ) :

	if ( ! function_exists( 'bp_is_page' ) ) :
		/**
		 * Removed from BuddyPress. Checks if the current page is a given BP component.
		 */
		function bp_is_page( $page = '' ) {
			if ( ! bp_is_user() && bp_is_current_component( $page ) ) {
				return true;
			}

			if ( 'home' == $page ) {
				return is_front_page();
			}

			return false;
		}
	endif;

	if ( ! function_exists( 'bp_is_home' ) ) :
		/** Removed from BuddyPress. Replaced by bp_is_my_profile(). */
		function bp_is_home() {
			return bp_is_my_profile();
		}
	endif;

	if ( ! function_exists( 'bp_is_member' ) ) :
		/** Removed from BuddyPress. Replaced by bp_is_user(). */
		function bp_is_member() {
			return bp_is_user();
		}
	endif;

	// The legacy (bbPress 1.x based) BuddyPress forums component no longer exists.
	if ( ! function_exists( 'bp_is_user_forums' ) ) :
		function bp_is_user_forums() {
			return false;
		}
	endif;

	if ( ! function_exists( 'bp_is_group_forum' ) ) :
		function bp_is_group_forum() {
			return false;
		}
	endif;

	if ( ! function_exists( 'bp_forums_is_installed_correctly' ) ) :
		function bp_forums_is_installed_correctly() {
			return false;
		}
	endif;

	if ( ! function_exists( 'bp_activity_reset_my_new_mentions' ) ) :
		/** Removed from BuddyPress. Replaced by bp_activity_clear_new_mentions(). */
		function bp_activity_reset_my_new_mentions() {
			if ( bp_is_my_profile() && function_exists( 'bp_activity_clear_new_mentions' ) ) {
				bp_activity_clear_new_mentions( bp_loggedin_user_id() );
			}
		}
	endif;

	if ( ! function_exists( 'bp_core_add_notification' ) ) :
		/** Removed from BuddyPress. Replaced by bp_notifications_add_notification(). */
		function bp_core_add_notification( $item_id, $user_id, $component_name, $component_action, $secondary_item_id = 0, $date_notified = false, $is_new = 1 ) {
			if ( ! bp_is_active( 'notifications' ) ) {
				return false;
			}

			return bp_notifications_add_notification(
				array(
					'item_id'           => $item_id,
					'user_id'           => $user_id,
					'component_name'    => $component_name,
					'component_action'  => $component_action,
					'secondary_item_id' => $secondary_item_id,
					'date_notified'     => $date_notified ? $date_notified : bp_core_current_time(),
					'is_new'            => $is_new,
				)
			);
		}
	endif;

endif;
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound
