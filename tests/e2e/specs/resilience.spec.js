// Buddy Classic with BuddyPress and/or bbPress deactivated (Buddy Classic
// Extras stays active, the worst case): every page must load without a PHP
// error or a JavaScript error, logged out and as the administrator, and the
// Customizer must still work. The plugins are reactivated afterwards.

import { test, expect } from '../lib/fixtures.js';
import { cookiesFor, php, uniq, wp } from '../lib/wp.js';
import { restoreState } from '../lib/state.js';
import { createContent, deletePosts } from '../lib/data.js';

const COMBOS = [
	{ name: 'BuddyPress deactivated', off: ['buddypress'] },
	{ name: 'bbPress deactivated', off: ['bbpress'] },
	{ name: 'BuddyPress and bbPress deactivated', off: ['buddypress', 'bbpress'] },
];

let content;

test.beforeAll(() => {
	content = createContent(uniq('r'));
});

test.afterAll(() => {
	if (content) {
		deletePosts(content.ids);
	}
});

function reactivate() {
	wp('plugin', 'activate', 'buddypress', 'bbpress');
	// Activation would send the next admin page to the plugins' welcome screens.
	php('delete_transient( "_bp_activation_redirect" ); delete_transient( "_bbp_activation_redirect" ); return true;');
	restoreState();
}

for (const combo of COMBOS) {
	test.describe(combo.name, () => {
		test.beforeAll(() => {
			wp('plugin', 'deactivate', ...combo.off);
		});
		test.afterAll(() => {
			reactivate();
		});

		test('front end, logged out and as the administrator', async ({ page, as }) => {
			const urls = ['/', content.post.url, ...content.pages.map((p) => p.url), '/?s=E2E', '/e2e-not-found/', '/members/', '/groups/', '/activity/', '/forums/', '/wp-login.php'];
			// Both at once, each in its own context (the pages only read the site).
			await Promise.all(
				['visitor', 'admin'].map(async (who) => {
					const tab = who === 'admin' ? await as(1) : page;
					for (const url of urls) {
						const res = await tab.goto(url);
						expect([200, 404], `${who} ${url}: HTTP ${res.status()}`).toContain(res.status());
						await expect(tab.locator('body')).toBeVisible();
					}
					await tab.goto(content.post.url);
					await expect(tab.locator('.entry-title, h1').first()).toBeVisible();
				})
			);
		});

		// The frames in which the Widgets screen shows classic widgets: a page
		// made by the REST API with the theme's scripts, but without its header
		// and templates, so without anything those bring. Opened on its own here:
		// on the Widgets screen its errors only show if the frame is done
		// before the test leaves.
		test('the preview of a widget on the Widgets screen', async ({ page, context }) => {
			await context.addCookies(cookiesFor(1));
			const nonce = await (await context.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text();
			const res = await context.request.post('/wp-json/wp/v2/widget-types/text/render', { headers: { 'X-WP-Nonce': nonce }, data: { instance: {} } });
			expect(res.status()).toBe(200);
			const { preview } = await res.json();
			await page.route('**/e2e-widget-preview/', (route) => route.fulfill({ status: 200, contentType: 'text/html; charset=utf-8', body: preview }));
			await page.goto('/e2e-widget-preview/');
			expect(await page.evaluate(() => [...document.scripts].some((s) => /\/js\/mobile-main\.js/.test(s.src))), 'the theme\'s scripts are in the frame').toBe(true);
		});

		test('wp-admin and the Customizer', async ({ page, context, guard }) => {
			// Sidebars may hold blocks of the deactivated plugin (bp/*, bbPress
			// widgets); core's block widgets editor then fails to fetch their
			// previews. That is core with a deactivated plugin, not the theme.
			guard.allow(/console error: \{code: fetch_error, .*\/wp-includes\/js\/dist\/widgets\.min\.js/);
			await context.addCookies(cookiesFor(1));
			for (const url of ['/wp-admin/', '/wp-admin/themes.php', '/wp-admin/themes.php?page=buddy_classic_settings_menu', '/wp-admin/widgets.php', '/wp-admin/nav-menus.php', '/wp-admin/plugins.php', '/wp-admin/options-general.php?page=buddy-extras']) {
				const res = await page.goto(url);
				expect(res.status(), url).toBe(200);
			}
			await page.goto('/wp-admin/customize.php?autofocus[panel]=buddy_classic');
			await page.waitForFunction(() => window.wp && wp.customize && wp.customize.panel('buddy_classic') && wp.customize.state('previewerAlive').get(), null, { timeout: 60000 });
			const sections = await page.evaluate(() => wp.customize.panel('buddy_classic').sections().length);
			expect(sections).toBeGreaterThan(3);
		});
	});
}
