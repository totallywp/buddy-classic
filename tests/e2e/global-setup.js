// Checks the site is in its normal state (Buddy Classic active with
// BuddyPress, bbPress and Buddy Classic Extras) and saves the state that the
// tests may change, so global teardown can restore it.

import { php } from './lib/wp.js';
import { saveState } from './lib/state.js';

export default async function globalSetup() {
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
}
