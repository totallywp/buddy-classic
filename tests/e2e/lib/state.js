// Saves and restores the site state the tests may change: the active theme
// and plugins, the style and menu locations (theme mods), the Buddy Classic
// Extras settings, registration, the BuddyPress pages, the front page,
// widgets, group creation, bbPress's flood time and what the theme noted when
// it took Slides over. Global setup saves it (once per run) and checks the
// normal state; global teardown and specs that change it restore it.

import fs from 'node:fs';
import path from 'node:path';
import { THEME_DIR, php } from './wp.js';
import { expectSite } from './site-watch.js';

export const STATE_FILE = path.join(THEME_DIR, 'test-results', 'e2e-state.json');

// The theme mods (style, nav menu locations, ...) are saved with them.
const OPTIONS = ['template', 'stylesheet', 'active_plugins', 'bc_extras_settings', 'users_can_register', 'bp-pages', 'show_on_front', 'page_on_front', 'page_for_posts', 'sidebars_widgets', 'widget_block', 'bp_restrict_group_creation', '_bbp_throttle_time', 'buddy_classic_slides', 'buddy_classic_slides_owned', 'buddy_classic_db_version'];

/** Reads the state from the database. */
export function readState() {
	return php(
		`$o = array(); foreach ( $args as $k ) { $m = new stdClass(); $v = get_option( $k, $m ); $o[ $k ] = $v === $m ? null : $v; }
		return array( 'options' => $o, 'theme_mods' => get_option( 'theme_mods_buddy-classic', null ) );`,
		OPTIONS
	);
}

/** Saves the state to STATE_FILE. */
export function saveState() {
	const state = readState();
	fs.mkdirSync(path.dirname(STATE_FILE), { recursive: true });
	fs.writeFileSync(STATE_FILE, JSON.stringify(state, null, 1));
	return state;
}

/** The saved state. */
export function savedState() {
	return JSON.parse(fs.readFileSync(STATE_FILE, 'utf8'));
}

/**
 * Restores the saved state: the options as they were and the theme mods of
 * Buddy Classic. Themes and plugins are switched by option, without running
 * activation hooks (the hooks ran when the state was first reached).
 */
export function restoreState() {
	if (!fs.existsSync(STATE_FILE)) {
		return;
	}
	const state = savedState();
	php(
		`foreach ( $args['options'] as $k => $v ) { if ( null === $v ) { delete_option( $k ); } else { update_option( $k, $v ); } }
		if ( null === $args['theme_mods'] ) { delete_option( 'theme_mods_buddy-classic' ); } else { update_option( 'theme_mods_buddy-classic', $args['theme_mods'] ); }
		wp_cache_flush();
		return true;`,
		state
	);
	// The theme may have changed back: that is the run's own doing.
	expectSite();
}

/** Shared fixtures that global setup creates (see prepareSite in data.js). */
export const FIXTURES_FILE = path.join(THEME_DIR, 'test-results', 'e2e-fixtures.json');

/** The shared fixtures of this run. */
export function siteFixtures() {
	return JSON.parse(fs.readFileSync(FIXTURES_FILE, 'utf8'));
}
