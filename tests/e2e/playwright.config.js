// End-to-end tests of Buddy Classic (with Buddy Classic Extras) against the
// local site. See tests/e2e/README.md and AGENTS.md ("Checks").
//
// The site is one shared WordPress install, so everything runs in one worker,
// one test at a time. PHP snippets and WP-CLI commands go through the test
// bridge that global setup installs (lib/bridge.js), not a WP-CLI start each.
// Two tiers, picked with E2E_TIER (the npm scripts set it):
//
// quick (npm run test:quick, after every change):
//   default-desktop      the functional flows once (visitor, member, forums,
//                        header, extras) except tests tagged @slow, plus the layout
//                        pass;
//   the other three      the layout pass only (layout.spec.js).
// release (npm run test:release, before a release; the default):
//   default-desktop      every flow once, the layout pass and axe (a11y);
//   classic-306-desktop  the layout pass and the tests tagged @style: those
//                        whose result depends on the style (the visitor
//                        pages, the looks of the photo buttons, the forum and
//                        activity screens, the uploader, the slideshow, axe);
//   default-phone        the layout pass and the tests tagged @phone (visitor
//                        pages, a logged-in update, the forum flow, the photo
//                        screens, axe);
//   classic-306-phone    the layout pass and the tests tagged both @phone and
//                        @style;
//   site                 admin/Customizer, migration, updates, resilience.
//
// Tags: @slow is left out of the quick tier; @style also runs in the other
// styles; @phone also runs at phone width (in the other styles only with
// @style); @layout runs everywhere. A test with neither runs once, in
// default-desktop.

import { defineConfig } from '@playwright/test';
import { SITE_URL } from './lib/wp.js';

const desktop = { viewport: { width: 1440, height: 900 }, isMobile: false, hasTouch: false };
const phone = { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true };

const MAX_FAILURES = process.env.E2E_MAX_FAILURES !== undefined ? Number(process.env.E2E_MAX_FAILURES) : 10;
const TIER = process.env.E2E_TIER === 'quick' ? 'quick' : 'release';
const PAGE_SPECS = /(visitor|member|extras|forums|header|layout|a11y)\.spec\.js$/;
const LAYOUT_SPEC = /layout\.spec\.js$/;
const STYLES = (process.env.STYLES || 'default classic-306').split(/\s+/).filter(Boolean);
const WIDTHS = (process.env.WIDTHS || 'desktop phone').split(/\s+/).filter(Boolean);

function pageProject(style, width) {
	const name = `${style}-${width}`;
	const project = { name, testMatch: PAGE_SPECS, use: { ...(width === 'phone' ? phone : desktop), bcStyle: style } };
	const first = style === STYLES[0];
	if (TIER === 'quick') {
		if (first && width === 'desktop') {
			project.grepInvert = /@slow/;
		} else {
			project.testMatch = LAYOUT_SPEC;
		}
	} else if (width === 'phone') {
		// The other styles: only the phone tests whose result depends on the style.
		project.grep = first ? /@layout|@phone/ : /@layout|^(?=.*@phone)(?=.*@style)/;
	} else if (!first) {
		project.grep = /@layout|@style/;
	}
	return project;
}

const pageProjects = [];
for (const style of STYLES) {
	for (const width of WIDTHS) {
		pageProjects.push(pageProject(style, width));
	}
}

const siteProjects = TIER === 'quick' ? [] : [
	{
		name: 'site',
		testMatch: /(admin|migration|updates|resilience)\.spec\.js$/,
		use: { ...desktop, bcStyle: 'default' },
	},
];

export default defineConfig({
	testDir: './specs',
	outputDir: '../../test-results/e2e',
	globalSetup: './global-setup.js',
	globalTeardown: './global-teardown.js',
	workers: 1,
	fullyParallel: false,
	retries: 0,
	// Stop after this many failures: a broken site (or one changed by
	// something else, see lib/site-watch.js) fails test after test on
	// timeouts. E2E_MAX_FAILURES=0 runs everything.
	maxFailures: MAX_FAILURES,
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
	projects: [...pageProjects, ...siteProjects],
});
