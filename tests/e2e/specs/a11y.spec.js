// Accessibility of the key pages with axe-core (WCAG 2.1 A and AA rules),
// logged out and as a member. Release tier only (@slow); the result depends
// on the style and the width, so it runs in every page project (@style,
// @phone): each test scans in its project's style, at its width.
//
// The test fails on any serious or critical violation that is not listed in
// KNOWN below. KNOWN holds the issues that are not cheap to fix (each with
// its reason); remove an entry when it is fixed. Every finding, minor and
// moderate ones included, is written to axe.json in the test's output folder.

import AxeBuilder from '@axe-core/playwright';
import fs from 'node:fs';
import { test, expect } from '../lib/fixtures.js';
import { cookiesFor, createMembers, deleteUsers, getOption, php, setExtrasModules, setOptions, uniq } from '../lib/wp.js';
import { createForum, createGroup, deleteForum, deletePosts, makeFriends } from '../lib/data.js';
import { NO_PHOTOS, createAlbum, extrasHas, photoFile, photosRun, photosSlug, postPhotos } from '../lib/photos.js';

// Known serious/critical findings that are not cheap to fix, node by node.
// Each: the axe rule, the styles it applies to, a test on the node, and why
// it stays. Listed in the report of phase 09 and in AGENTS.md.
const KNOWN = [
	{
		id: 'color-contrast',
		styles: 'all',
		test: (n) => /^#qt_/.test(n.target),
		reason: 'WordPress core\'s quicktags toolbar of the bbPress editor (core CSS, 4.3:1).',
	},
	{
		id: 'color-contrast',
		styles: ['classic-306'],
		test: () => true,
		reason: 'Classic (3.0) reproduces the BuddyBoss 3.0.6 palette (light greys, white on blue gradients) on purpose; the contrast pass covered the default style.',
	},
	{
		id: 'link-name',
		styles: 'all',
		test: (n) => n.target === '#header-cover-image',
		reason: 'The empty cover-image link comes from BuddyPress\'s own legacy template (members|groups/single/cover-image-header.php), which the theme does not override.',
	},
	{
		id: 'list',
		styles: 'all',
		test: (n) => /^#friends-list-/.test(n.target) && n.html.includes('widget-error'),
		reason: 'BuddyPress\'s own Friends block (bp-friends/blocks/dynamic-widget) writes its "no members" message as a <div> inside the <ul> from its JavaScript.',
	},
	{
		id: 'label-content-name-mismatch',
		styles: 'all',
		test: (n) => n.target === '#collapse-button',
		reason: 'WordPress core\'s "Collapse Main menu" button in wp-admin (aria-label differs from its visible text).',
	},
];
// Release tier only, in every style and width (see the header).
const TAGS = ['@slow', '@style', '@phone'];

/** The width the project scans at, and whether it is a phone. */
const scanSize = (testInfo) => ({ width: testInfo.project.use.viewport.width, phone: !!testInfo.project.use.isMobile });

// The scans only read the site, and the site serves requests in parallel:
// each context scans with this many pages at once (axe takes most of the
// time, in the browser).
const LANES = 3;

/** Runs axe on the page as it is now and adds the findings to `found`. */
async function scan(page, label, found) {
	const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
	for (const v of results.violations) {
		for (const n of v.nodes) {
			found.push({ page: label, id: v.id, impact: v.impact, help: v.help, target: n.target.join(' '), data: ((n.any[0] || {}).data) || {}, html: n.html.slice(0, 200) });
		}
	}
}

/**
 * Loads and scans [label, url] pairs in a context, LANES pages at once,
 * and adds the findings to `found`.
 */
async function scanPages(ctx, list, found) {
	const queue = [...list];
	await Promise.all(
		Array.from({ length: Math.min(LANES, queue.length) }, async () => {
			const page = await ctx.newPage();
			for (let item = queue.shift(); item; item = queue.shift()) {
				await page.goto(item[1]);
				await scan(page, item[0], found);
			}
			await page.close();
		})
	);
}

const isKnown = (n, style) => KNOWN.some((k) => k.id === n.id && (k.styles === 'all' || k.styles.includes(style)) && k.test(n));

let M;
let group;
let forum;
const tag = uniq('a');

test.beforeAll(() => {
	[M] = createMembers(1, 'e2ey');
	group = createGroup(M.id, tag);
	forum = createForum(tag);
});

test.afterAll(() => {
	php('groups_delete_group( (int) $args ); return true;', group.id);
	deleteForum(forum.forum.id);
	deleteUsers([M.id]);
});

const pages = () => ({
	home: '/',
	post: '/hello-world/',
	search: '/?s=hello',
	404: '/e2e-a11y-404/',
	register: '/register/',
	activity: '/activity/',
	members: '/members/',
	profile: M.url + '/',
	groups: '/groups/',
	group: group.url,
	forums: '/forums/',
	topic: forum.topic.url,
});

test('axe: key pages', { tag: TAGS }, async ({ browser, guard, bcStyle: style }, testInfo) => {
	const { width, phone } = scanSize(testInfo);
	const found = [];
	// Logged out and as the member, at the same time.
	await Promise.all(
		['visitor', 'member'].map(async (who) => {
			const ctx = await browser.newContext({ viewport: { width, height: 900 }, isMobile: phone, hasTouch: phone, baseURL: testInfo.project.use.baseURL });
			await guard.watch(ctx);
			if (who === 'member') {
				await ctx.addCookies(cookiesFor(M.id));
			}
			const list = Object.entries(pages()).filter(([name]) => !(who === 'member' && name === 'register'));
			await scanPages(ctx, list.map(([name, url]) => [`${who} ${name}`, url]), found);
			await ctx.close();
		})
	);
	found.sort((a, b) => a.page.localeCompare(b.page));
	fs.writeFileSync(testInfo.outputPath('axe.json'), JSON.stringify(found, null, 1));
	await testInfo.attach('axe', { path: testInfo.outputPath('axe.json'), contentType: 'application/json' });
	const summary = {};
	for (const f of found) {
		const k = `${f.impact} ${f.id}: ${f.help}`;
		summary[k] = summary[k] || new Set();
		summary[k].add(f.page);
	}
	console.log(`== ${style} ${width}px`);
	for (const [k, p] of Object.entries(summary)) {
		console.log(`  ${k} [${[...p].join(', ')}]`);
	}
	const blocking = found.filter((f) => ['serious', 'critical'].includes(f.impact) && !isKnown(f, style));
	expect(blocking.map((f) => `${f.page}: ${f.impact} ${f.id} (${f.help}) ${f.target} ${f.html}`)).toEqual([]);
});

// The photo screens, whichever plugin runs Photos (lib/photos.js), in each
// style and width: the Photos tab with the post form and a queued
// upload, the albums directory, an album page and the album form, the
// group Photos tab and its albums, a forum topic with photos, the photo
// viewer and the tag dialog open; beside a Buddy Extras with its own Photos
// also the global photos page and All Albums. And once per width (wp-admin
// does not change with the style) the settings pages of Buddy Extras.
// Same rules as above: serious and critical findings fail unless listed in
// KNOWN.
test.describe('photo screens', () => {
	let A; // Owner of everything.
	let B; // A's friend (taggable).
	const ptag = uniq('ap');

	test.beforeAll(() => {
		[A, B] = createMembers(2, 'e2eap');
		makeFriends(A.id, B.id);
	});

	test.afterAll(() => {
		deleteUsers([A && A.id, B && B.id]);
	});

	function report(found, style, width, testInfo) {
		found.sort((a, b) => a.page.localeCompare(b.page));
		fs.writeFileSync(testInfo.outputPath('axe.json'), JSON.stringify(found, null, 1));
		const summary = {};
		for (const f of found) {
			const k = `${f.impact} ${f.id}: ${f.help}`;
			summary[k] = summary[k] || new Set();
			summary[k].add(f.page);
		}
		console.log(`== photos ${style} ${width}px`);
		for (const [k, p] of Object.entries(summary)) {
			console.log(`  ${k} [${[...p].join(', ')}]`);
		}
		const blocking = found.filter((f) => ['serious', 'critical'].includes(f.impact) && !isKnown(f, style));
		expect(blocking.map((f) => `${f.page}: ${f.impact} ${f.id} (${f.help}) ${f.target} ${f.html}`)).toEqual([]);
	}

	async function open(browser, guard, testInfo, width, phone, user) {
		const ctx = await browser.newContext({ viewport: { width, height: 900 }, isMobile: phone, hasTouch: phone, baseURL: testInfo.project.use.baseURL });
		await guard.watch(ctx);
		if (user) {
			await ctx.addCookies(cookiesFor(user));
		}
		const page = await ctx.newPage();
		return { ctx, page };
	}

	test('axe: photo screens', { tag: TAGS }, async ({ as, browser, guard, bcStyle: style }, testInfo) => {
		test.skip(!photosRun(), NO_PHOTOS);
		const { width, phone } = scanSize(testInfo);
		const found = [];
		// Made through the pages, as the member makes them.
		const maker = await as(A);
		const photosUrl = A.url + '/' + photosSlug() + '/';
		const albumsUrl = photosUrl + 'albums/';
		const aGroup = createGroup(A.id, ptag);
		const aForum = createForum(ptag);
		let photosPage = null;
		let savedSettings = null;
		try {
			const album = await createAlbum(maker, albumsUrl, 'E2E a11y album ' + ptag, { privacy: 'public', description: 'An album for the accessibility test.' });
			await postPhotos(maker, albumsUrl + album + '/', 1, 'E2E a11y album photo ' + ptag);
			const post = await postPhotos(maker, A.url + '/', 3, 'E2E a11y photo post ' + ptag);
			const groupUrl = aGroup.url.replace(/\/?$/, '/') + photosSlug() + '/';
			const groupAlbum = await createAlbum(maker, groupUrl + 'albums/', 'E2E a11y group album ' + ptag);
			await postPhotos(maker, groupUrl + 'albums/' + groupAlbum + '/', 1, 'E2E a11y group photo ' + ptag);
			await maker.goto(aForum.topic.url);
			const reply = maker.locator('#new-post');
			await reply.locator('#bbp_reply_content').fill('E2E a11y forum photo ' + ptag);
			await reply.locator('.buddy-extras-uploader input[type=file]').first().setInputFiles([photoFile('e2e-a11y-forum.jpg')]);
			await expect(reply.locator('.buddy-extras-uploader__item.is-done')).toHaveCount(1);
			await reply.locator('#bbp_reply_submit').click();
			await expect(maker.locator('.buddy-extras-forum-photos-grid a[data-buddy-extras-photo]')).toHaveCount(1);

			const screens = {
				photos: photosUrl,
				albums: albumsUrl,
				album: albumsUrl + album + '/',
				'group photos': groupUrl,
				'group album': groupUrl + 'albums/' + groupAlbum + '/',
				'forum topic': aForum.topic.url,
			};
			// The page of all photos is a setting of the plugin that runs Photos:
			// only Buddy Extras' own can be set here.
			if (extrasHas('photos')) {
				savedSettings = getOption('bc_extras_settings');
				photosPage = php("$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'E2E a11y photos ' . $args, 'post_content' => '<p>E2E photos page.</p>' ) ); return array( 'id' => (int) $id, 'url' => wp_make_link_relative( get_permalink( $id ) ) );", ptag);
				setExtrasModules({ photos_page: photosPage.id });
				screens['photos page'] = photosPage.url;
				screens['all albums'] = photosPage.url + 'albums/';
			}
			// A visitor sees the public screens, the owner every screen (at the
			// same time: they only read).
			const visitor = await open(browser, guard, testInfo, width, phone, 0);
			const { ctx, page } = await open(browser, guard, testInfo, width, phone, A.id);
			await Promise.all([
				scanPages(visitor.ctx, Object.entries(screens).filter(([name]) => 'group album' !== name).map(([name, url]) => ['visitor ' + name, url]), found),
				scanPages(ctx, Object.entries(screens).map(([name, url]) => ['owner ' + name, url]), found),
			]);
			await visitor.ctx.close();

			// Then the owner's album form, a queued upload, the viewer and the
			// tag dialog.
			await page.goto(albumsUrl + '?album=new');
			await expect(page.locator('form.buddy-extras-album-form, #buddy-extras-album-form').first()).toBeVisible();
			await scan(page, 'owner album form', found);

			await page.goto(photosUrl);
			const uploader = page.locator('#whats-new-form .buddy-extras-uploader').first();
			await uploader.locator('input[type=file]').first().setInputFiles([photoFile('e2e-a11y-queued.jpg')]);
			await expect(uploader.locator('.buddy-extras-uploader__item.is-done')).toHaveCount(1);
			await scan(page, 'owner queued upload', found);
			await uploader.getByRole('button', { name: /Remove e2e-a11y-queued/ }).click();
			await expect(uploader.locator('.buddy-extras-uploader__item')).toHaveCount(0);

			await page.goto(php('return wp_make_link_relative( bp_activity_get_permalink( (int) $args ) );', post));
			const item = page.locator('#activity-' + post);
			await item.locator('a[data-buddy-extras-photo]').first().click();
			const viewer = page.getByRole('dialog', { name: 'Photo viewer' });
			await expect(viewer).toBeVisible();
			await expect(page.locator('.pswp')).toHaveClass(/buddy-extras-pswp--open/);
			await scan(page, 'owner viewer', found);
			await page.keyboard.press('Escape');
			await expect(viewer).toHaveCount(0);

			await item.getByRole('button', { name: 'Tag friends' }).click();
			const dialog = page.getByRole('dialog', { name: 'Tag friends' });
			await expect(dialog.getByRole('checkbox')).toHaveCount(1);
			await scan(page, 'owner tag dialog', found);
			await page.keyboard.press('Escape');
			await expect(dialog).toHaveCount(0);
			await ctx.close();
		} finally {
			if (savedSettings) {
				setOptions({ bc_extras_settings: savedSettings });
			}
			if (photosPage) {
				deletePosts([photosPage.id]);
			}
			php('groups_delete_group( (int) $args ); return true;', aGroup.id);
			deleteForum(aForum.forum.id);
		}
		report(found, style, width, testInfo);
	});

	test('axe: the settings pages of Buddy Extras', { tag: ['@slow', '@phone'] }, async ({ browser, guard, bcStyle: style }, testInfo) => {
		const { width, phone } = scanSize(testInfo);
		const found = [];
		const { ctx, page } = await open(browser, guard, testInfo, width, phone, 1);
		const settingsUrl = (tab) => '/wp-admin/options-general.php?page=buddy-extras' + (tab ? '&tab=' + tab : '');
		await page.goto(settingsUrl());
		await scan(page, 'admin settings', found);
		// The pages the installed version has, of those that go with this theme.
		const tabs = php('return method_exists( "Buddy_Extras_Settings", "tabs" ) ? array_keys( Buddy_Extras_Settings::tabs() ) : array();');
		for (const tab of ['wall', 'photos', 'slides', 'tabs', 'edit-activity', 'tools'].filter((t) => tabs.includes(t))) {
			await page.goto(settingsUrl(tab));
			await expect(page.locator('#buddy-extras-tab-' + tab)).toHaveAttribute('aria-current', 'page');
			await scan(page, 'admin settings: ' + tab, found);
		}
		await ctx.close();
		report(found, style, width, testInfo);
	});
});
