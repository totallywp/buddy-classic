// A visitor (logged out) on every kind of page, in each style and width.

import { test, expect, expectThemePage, isPhone } from '../lib/fixtures.js';
import { uniq } from '../lib/wp.js';
import { createContent, createForum, deleteForum, deletePosts, enableRegistration } from '../lib/data.js';

test.describe.configure({ mode: 'serial' });

let content;
let forum;
let undoRegistration;
const tag = uniq('v');

test.beforeAll(() => {
	content = createContent(tag);
	forum = createForum(tag);
	undoRegistration = enableRegistration();
});

test.afterAll(() => {
	if (content) {
		deletePosts(content.ids);
	}
	if (forum) {
		deleteForum(forum.forum.id);
	}
	if (undoRegistration) {
		undoRegistration();
	}
});

// Every visitor test also runs at phone width (@phone) and in the other
// styles (@style) in the release tier: each page type in each style.
test.describe('visitor', { tag: ['@phone', '@style'] }, () => {
	test('home page', async ({ page, bcStyle }) => {
		const res = await page.goto('/');
		expect(res.status()).toBe(200);
		await expectThemePage(page, bcStyle);
		await expect(page.locator('#colophon')).toBeAttached();
		await expect(page.locator('#page')).toBeVisible();
	});

	test('blog post with comments', async ({ page, bcStyle }) => {
		const res = await page.goto(content.post.url);
		expect(res.status()).toBe(200);
		await expectThemePage(page, bcStyle);
		await expect(page.locator('h1.entry-title, .entry-title').first()).toContainText(content.post.title);
		await expect(page.getByText('First comment ' + tag)).toBeVisible();
		await expect(page.getByText('Second comment ' + tag)).toBeVisible();
		await expect(page.locator('#respond, #commentform').first()).toBeAttached();
	});

	test('page templates', async ({ page, bcStyle }) => {
		for (const p of content.pages) {
			const res = await page.goto(p.url);
			expect(res.status(), p.template).toBe(200);
			await expectThemePage(page, bcStyle);
			await expect(page.getByText('Page content for ' + p.template + '.'), p.template).toBeVisible();
		}
	});

	test('search with and without results', async ({ page, bcStyle }) => {
		let res = await page.goto('/?s=' + encodeURIComponent('E2E post ' + tag));
		expect(res.status()).toBe(200);
		await expectThemePage(page, bcStyle);
		await expect(page.locator('body')).toHaveClass(/\bsearch-results\b/);
		await expect(page.getByRole('link', { name: content.post.title }).first()).toBeVisible();

		res = await page.goto('/?s=nothing-matches-' + tag);
		expect(res.status()).toBe(200);
		await expect(page.locator('body')).toHaveClass(/\bsearch-no-results\b/);
	});

	test('search form in the page', async ({ page }, testInfo) => {
		await page.goto(content.pages[0].url);
		const field = page.locator('input[name="s"]:visible').first();
		if (!(await field.count())) {
			test.skip(true, 'No search widget on this layout');
		}
		await field.fill('E2E post ' + tag);
		await field.press('Enter');
		await expect(page).toHaveURL(/[?&]s=/);
		await expect(page.getByRole('link', { name: content.post.title }).first()).toBeVisible();
	});

	test('404 page', async ({ page, bcStyle }) => {
		const res = await page.goto('/e2e-not-found-' + tag + '/');
		expect(res.status()).toBe(404);
		await expectThemePage(page, bcStyle);
		await expect(page.locator('body')).toHaveClass(/\berror404\b/);
	});

	test('register page', async ({ page, bcStyle }) => {
		const res = await page.goto('/register/');
		expect(res.status()).toBe(200);
		await expectThemePage(page, bcStyle);
		await expect(page.locator('#signup_form')).toBeVisible();
		await expect(page.locator('#signup_username')).toBeVisible();
		await expect(page.locator('#signup_submit')).toBeVisible();
	});

	test('login link opens the login form', async ({ page }, testInfo) => {
		await page.goto('/');
		if (isPhone(testInfo)) {
			// On phones the account links are in the panel behind the left header button.
			await page.locator('#user-nav').click();
		}
		const link = page.locator('a[href*="wp-login.php"]:visible').first();
		await expect(link).toBeVisible();
		await link.click();
		await expect(page).toHaveURL(/wp-login\.php/);
		await expect(page.locator('#loginform')).toBeVisible();
	});

	test('members, groups and activity directories', async ({ page, bcStyle }) => {
		for (const [path, item] of [['/members/', '#members-list > li'], ['/groups/', '#groups-list > li'], ['/activity/', '#activity-stream > li.activity-item']]) {
			const res = await page.goto(path);
			expect(res.status(), path).toBe(200);
			await expectThemePage(page, bcStyle);
			await expect(page.locator(item).first(), path).toBeVisible();
		}
	});

	test('a member profile and a group page', async ({ page, bcStyle }, testInfo) => {
		let res = await page.goto('/members/');
		await page.locator('#members-list li .item-title a:visible, #members-list li .item-avatar a:visible').first().click();
		await expect(page.locator('#item-header-content').first()).toBeVisible();
		await expectThemePage(page, bcStyle);

		res = await page.goto('/groups/');
		expect(res.status()).toBe(200);
		await page.locator('#groups-list li .item-title a:visible, #groups-list li .item-avatar a:visible').first().click();
		await expect(page.locator('#item-header-content').first()).toBeVisible();

		// The group's RSS link is the only item of the bar under the header:
		// a plain link, not a lone tab (in Classic (3.0) on phones, 3.0.6's
		// button in its own box).
		const feed = page.locator('#item-body #subnav li.feed a');
		if ((await feed.count()) && !(bcStyle === 'classic-306' && isPhone(testInfo))) {
			const look = await feed.evaluate((a) => ({ bg: getComputedStyle(a).backgroundColor, li: getComputedStyle(a.parentElement).backgroundColor, border: getComputedStyle(a).borderTopColor }));
			expect(look, 'the RSS link has no tab background or border').toEqual({ bg: 'rgba(0, 0, 0, 0)', li: 'rgba(0, 0, 0, 0)', border: 'rgba(0, 0, 0, 0)' });
		}
	});

	test('forums index, forum and topic', async ({ page, bcStyle }) => {
		let res = await page.goto('/forums/');
		expect(res.status()).toBe(200);
		await expectThemePage(page, bcStyle);
		await expect(page.locator('#bbpress-forums')).toBeVisible();
		await expect(page.getByRole('link', { name: 'E2E forum ' + tag }).first()).toBeVisible();

		res = await page.goto(forum.forum.url);
		expect(res.status()).toBe(200);
		await expect(page.getByRole('link', { name: forum.topic.title }).first()).toBeVisible();

		res = await page.goto(forum.topic.url);
		expect(res.status()).toBe(200);
		await expect(page.getByText('Topic body ' + tag)).toBeVisible();
		await expect(page.getByText('Reply body ' + tag)).toBeVisible();
	});
});
