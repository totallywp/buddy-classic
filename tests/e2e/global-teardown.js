// Restores the state saved by global setup (theme, plugins, style, Extras
// settings, registration, BuddyPress pages) and removes leftover test data,
// whatever happened in the run.

import { restoreState } from './lib/state.js';
import { sweepTestData } from './lib/data.js';

export default async function globalTeardown() {
	try {
		restoreState();
	} finally {
		const removed = sweepTestData();
		if (Object.values(removed).some(Boolean)) {
			console.log('Removed leftover test data: ' + JSON.stringify(removed));
		}
	}
}
