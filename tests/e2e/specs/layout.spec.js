// The layout pass: cheap checks that run in every style and width, in the
// quick tier and the release tier. Pages load without errors (the guard in
// lib/fixtures.js), never scroll sideways, the menus open on top of the
// content, and the regressions found in review stay fixed:
//
// - the forum index search field is visible and clear of the breadcrumb;
// - a block Search button in a sidebar has readable text;
// - "Create a Group" in the groups directory opens the create screen;
// - nothing scrolls sideways at 1920, 1280, 1024 and 390 px;
// - a menu dropdown opens above the homepage slideshow.
//
// It uses the shared fixtures of global setup (lib/data.js, prepareSite), so
// it makes no WP-CLI call of its own.

import { test, expect, expectThemePage, isPhone } from '../lib/fixtures.js';
import { siteFixtures } from '../lib/state.js';
import { colours, contrast, expectDropdownOnTop, expectNoSideScroll } from '../lib/layout.js';

let fx;
test.beforeAll(() => {
	fx = siteFixtures();
});

// Widths checked for sideways scroll: the phone project's own width, or
// these desktop widths in the desktop projects.
const DESKTOP_WIDTHS = [1920, 1440, 1280, 1024];

const widths = (testInfo) => (isPhone(testInfo) ? [testInfo.project.use.viewport.width] : DESKTOP_WIDTHS);

test.describe('layout', { tag: '@layout' }, () => {
	test('visitor pages: no sideways scroll at any width', async ({ page, bcStyle }, testInfo) => {
		const urls = ['/', fx.blog, fx.page.url, '/activity/', '/members/', '/groups/', fx.member.url + '/', '/forums/'];
		// Each width in its own tab, all at once (the pages only read the site).
		await Promise.all(
			widths(testInfo).map(async (width, i) => {
				const tab = i ? await page.context().newPage() : page;
				await tab.setViewportSize({ width, height: 900 });
				for (const url of urls) {
					const res = await tab.goto(url);
					expect(res.status(), url).toBe(200);
					await expectThemePage(tab, bcStyle);
					await expectNoSideScroll(tab, `${url} at ${width}px`);
				}
			})
		);
	});

	test('member pages: no sideways scroll', async ({ as, bcStyle }, testInfo) => {
		const page = await as(fx.member);
		const urls = ['/', '/activity/', fx.member.url + '/', fx.member.url + '/profile/edit/', fx.member.url + '/messages/', fx.member.url + '/settings/', '/groups/', '/forums/'];
		for (const url of urls) {
			const res = await page.goto(url);
			expect(res.status(), url).toBe(200);
			await expectThemePage(page, bcStyle);
			await expect(page.locator('body')).toHaveClass(/\blogged-in\b/);
			await expectNoSideScroll(page, `${url} as a member at ${testInfo.project.use.viewport.width}px`);
		}
	});

	test('menu: dropdown opens above the homepage slideshow', async ({ page }, testInfo) => {
		test.skip(isPhone(testInfo), 'Phones have no hover dropdowns (see "menu: phone panels")');
		await page.goto('/');
		await expect(page.locator('#fwslider').first()).toBeVisible();
		await expectDropdownOnTop(page, fx.menu.item, fx.menu.child);
	});

	test('menu: phone panels open', async ({ page }, testInfo) => {
		test.skip(!isPhone(testInfo), 'Phone only');
		await page.goto('/');
		// Site menu (right header button): the primary menu shows.
		await page.locator('#main-nav').click();
		await expect(page.locator(`#site-navigation #menu-item-${fx.menu.item} > a`)).toBeVisible();
		await expectNoSideScroll(page, 'home with the site menu open');
		// Account panel (left header button): the login link shows.
		await page.goto('/');
		await page.locator('#user-nav').click();
		await expect(page.locator('a[href*="wp-login.php"]:visible').first()).toBeVisible();
	});

	test('forum index: search field visible and clear of the breadcrumb', async ({ page }) => {
		await page.goto('/forums/');
		const form = page.locator('#bbpress-forums > #bbp-search-index-form');
		const field = form.locator('#bbp_search');
		await expect(field).toBeVisible();
		const f = await field.boundingBox();
		expect(f.width, 'search field width').toBeGreaterThan(40);
		expect(f.height, 'search field height').toBeGreaterThan(10);
		const crumb = page.locator('#bbpress-forums .bbp-breadcrumb').first();
		await expect(crumb).toBeVisible();
		const [a, b] = [await form.boundingBox(), await crumb.locator('p').first().boundingBox()];
		const overlap = a.x < b.x + b.width && b.x < a.x + a.width && a.y < b.y + b.height && b.y < a.y + a.height;
		expect(overlap, `search form ${JSON.stringify(a)} overlaps the breadcrumb ${JSON.stringify(b)}`).toBe(false);
	});

	test('block Search button in a sidebar has readable text', async ({ page, bcStyle }) => {
		await page.goto(fx.page.url);
		const button = page.locator('.widget .wp-block-search__button, aside .wp-block-search__button').first();
		await expect(button).toBeVisible();
		const c = await colours(button);
		const ratio = contrast(c.color, c.background);
		// 3:1 (large text / UI component) in Classic (3.0), whose palette
		// is 3.0.6's (see KNOWN in a11y.spec.js); 4.5:1 in the default style.
		expect(ratio, `${bcStyle}: text ${c.color} on ${c.background}`).toBeGreaterThanOrEqual(bcStyle === 'default' ? 4.5 : 3);
	});

	test('groups directory: Create a Group opens the create screen', async ({ as }) => {
		const page = await as(fx.member);
		await page.goto('/groups/');
		const link = page.locator('#group-create-nav a');
		await expect(link).toBeVisible();
		await link.click();
		await expect(page).toHaveURL(/\/groups\/create\//);
		await expect(page.locator('#group-name')).toBeVisible();
	});
});
