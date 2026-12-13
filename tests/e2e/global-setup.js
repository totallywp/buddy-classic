// Checks the site is in its normal state (Buddy Classic active with
// BuddyPress, bbPress and Buddy Classic Extras), saves the state that the
// tests may change, so global teardown can restore it, then sets the options
// the tests rely on and creates the shared fixtures (lib/data.js,
// prepareSite).

import { PHOTO, php } from './lib/wp.js';
import fs from 'node:fs';
import { FIXTURES_FILE, STATE_FILE, restoreState, saveState } from './lib/state.js';
import { prepareSite, sweepTestData } from './lib/data.js';
import { expectSite } from './lib/site-watch.js';
import { installBridge, removeBridge } from './lib/bridge.js';

export default async function globalSetup() {
	// First: everything below already goes through the bridge. It also
	// removes a bridge that a killed run left in mu-plugins.
	const ms = installBridge();
	console.log(ms ? `Test bridge installed (a call took ${ms} ms).` : 'Test bridge not used: WP-CLI for every call.');
	try {
		// A state file left behind means the previous run was killed before its
		// teardown: put the site back first, so its leftovers are not saved as
		// the normal state.
		if (fs.existsSync(STATE_FILE)) {
			console.log('The previous run did not finish; restoring the state it saved.');
			restoreState();
		}
		const removed = sweepTestData();
		if (Object.values(removed).some(Boolean)) {
			console.log('Removed leftover test data: ' + JSON.stringify(removed));
		}
		const env = php(
			`return array(
				'template' => get_template(),
				'bp' => function_exists( 'buddypress' ),
				'legacy' => function_exists( 'bp_get_theme_package_id' ) ? bp_get_theme_package_id() : '',
				'bbp' => function_exists( 'bbpress' ),
				'extras' => defined( 'BC_EXTRAS_VERSION' ),
				'env' => wp_get_environment_type(),
			);`
		);
		const problems = [];
		if (env.template !== 'buddy-classic') {
			problems.push(`the active theme is ${env.template}, not buddy-classic`);
		}
		if (!env.bp || env.legacy !== 'legacy') {
			problems.push('BuddyPress with the legacy template pack must be active');
		}
		if (!env.bbp) {
			problems.push('bbPress must be active');
		}
		if (!env.extras) {
			problems.push('Buddy Classic Extras must be active');
		}
		if (problems.length) {
			throw new Error('The site is not in its normal state (a previous run may have stopped half-way): ' + problems.join('; '));
		}
		saveState();
		// Tests compare against this after a failure (lib/site-watch.js).
		expectSite();
		// From here on teardown puts everything back: the settings the tests
		// need, whatever the owner last switched, and the shared fixtures.
		fs.writeFileSync(FIXTURES_FILE, JSON.stringify(prepareSite(PHOTO), null, 1));
	} catch (e) {
		// Teardown does not run after a failed setup.
		removeBridge();
		throw e;
	}
}
