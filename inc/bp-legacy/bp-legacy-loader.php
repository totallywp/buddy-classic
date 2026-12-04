<?php
/**
 * @package Buddy_Classic
 */

require_once __DIR__ . '/class-buddy-classic-bp-legacy.php';

function buddy_classic_bp_legacy_init() {
	global $buddy_classic;
	$buddy_classic->bp_legacy = new Buddy_Classic_BP_Legacy();
}
add_action( 'init', 'buddy_classic_bp_legacy_init' );

function buddy_classic_bp_legacy_title() {
	echo wp_kses_post( buddy_classic_get_bp_legacy_title() );
}
function buddy_classic_get_bp_legacy_title() {
	return buddy_classic()->bp_legacy->get_legacy_title();
}
