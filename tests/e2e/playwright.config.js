// End-to-end tests of Buddy Classic (with Buddy Classic Extras) against the
// local site. See tests/e2e/README.md and AGENTS.md ("Checks").
//
// The site is one shared WordPress install, so everything runs in one worker,
// one test at a time. The page tests run in four projects: each style
// (default, classic-306) at desktop and phone width. Site-wide tests (admin,
// migration, updates, plugin combinations, accessibility) run once.

import { defineConfig } from '@playwright/test';
import { SITE_URL } from './lib/wp.js';

const desktop = { viewport: { width: 1440, height: 900 }, isMobile: false, hasTouch: false };
const phone = { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true };

// Specs that run in every style and width.
const PAGE_SPECS = /(visitor|member|extras|forums)\.spec\.js$/;
const STYLES = (process.env.STYLES || 'default classic-306').split(/\s+/).filter(Boolean);
const WIDTHS = (process.env.WIDTHS || 'desktop phone').split(/\s+/).filter(Boolean);

const pageProjects = [];
for (const style of STYLES) {
	for (const width of WIDTHS) {
		pageProjects.push({
			name: `${style}-${width}`,
			testMatch: PAGE_SPECS,
			use: { ...(width === 'phone' ? phone : desktop), bcStyle: style },
		});
	}
}

export default defineConfig({
	testDir: './specs',
	outputDir: '../../test-results/e2e',
	globalSetup: './global-setup.js',
	globalTeardown: './global-teardown.js',
	workers: 1,
	fullyParallel: false,
	retries: 0,
	timeout: 120000,
	expect: { timeout: 15000 },
	reporter: [['list'], ['html', { open: 'never', outputFolder: '../../playwright-report' }]],
	use: {
		baseURL: SITE_URL,
		trace: 'retain-on-failure',
		screenshot: 'only-on-failure',
		actionTimeout: 20000,
		navigationTimeout: 60000,
	},
	projects: [
		...pageProjects,
		{
			name: 'site',
			testMatch: /(a11y|admin|migration|updates|resilience)\.spec\.js$/,
			use: { ...desktop, bcStyle: 'default' },
		},
	],
});
