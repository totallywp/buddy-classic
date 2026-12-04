// Restores the state saved by global setup (theme, plugins, style, Extras
// settings, registration, BuddyPress pages), whatever happened in the run.

import { restoreState } from './lib/state.js';

export default async function globalTeardown() {
	restoreState();
}
