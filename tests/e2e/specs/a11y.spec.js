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
import { PHOTO, cookiesFor, createMembers, deleteUsers, php, uniq } from '../lib/wp.js';
import { createForum, createGroup, deleteForum } from '../lib/data.js';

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

// The photo screens of Buddy Extras 1.1.0 (Photos 2.0), in each
// style and width: the Photos tab with the post form and a queued
// upload, the albums directory, an album page and the album form, the
// group Photos tab and its albums, the global photos page and All Albums,
// a forum topic with photos, the photo viewer and the tag dialog open; and
// once per width (wp-admin does not change with the style) the settings
// page's Photos section and the BuddyBoss Media copy card. Same rules as
// above: serious and critical findings fail unless listed in KNOWN.
test.describe('photo screens', () => {
	let A; // Owner of everything.
	let B; // A's friend (taggable).
	let seed;
	const ptag = uniq('ap');

	test.beforeAll(() => {
		test.skip(!php('return function_exists( "buddy_extras_photos_set_tags" ) && function_exists( "bbp_insert_forum" );'), 'needs Buddy Extras 1.1.0 and bbPress');
		[A, B] = createMembers(2, 'e2eap');
		php('friends_add_friend( (int) $args[0], (int) $args[1], true ); return true;', [A.id, B.id]);
		seed = php(
			`require_once ABSPATH . 'wp-admin/includes/image.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			list( $a, $photo, $tag ) = $args;
			$s = get_option( 'bc_extras_settings', array() );
			$saved = $s;
			$page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'E2E a11y photos ' . $tag, 'post_name' => 'e2e-a11y-photos-' . $tag, 'post_content' => '<p>E2E photos page.</p>' ) );
			update_option( 'bc_extras_settings', array_merge( is_array( $s ) ? $s : array(), array( 'photos' => true, 'photos_layout' => 'grid', 'photos_albums' => true, 'photos_groups' => true, 'photos_group_albums' => true, 'photos_tagging' => true, 'photos_forums' => true, 'photos_page' => $page ) ) );
			$img = function ( $name ) use ( $a, $photo ) {
				$tmp = wp_tempnam( 'e2e-a11y.jpg' );
				copy( $photo, $tmp );
				$att = media_handle_sideload( array( 'name' => 'e2e-a11y-' . $name . '.jpg', 'tmp_name' => $tmp ), 0, null, array( 'post_author' => $a ) );
				if ( is_wp_error( $att ) ) { throw new Exception( $att->get_error_message() ); }
				return (int) $att;
			};
			$group = groups_create_group( array( 'creator_id' => $a, 'name' => 'E2E a11y group ' . $tag, 'slug' => 'e2e-group-a11y-' . $tag, 'status' => 'public', 'enable_forum' => 0 ) );
			$album = buddy_extras_add_album( array( 'user_id' => $a, 'title' => 'E2E a11y album ' . $tag, 'description' => 'An album for the accessibility test.', 'privacy' => 'public' ) );
			$galbum = buddy_extras_add_album( array( 'user_id' => $a, 'group_id' => $group, 'title' => 'E2E a11y group album ' . $tag, 'privacy' => 'grouponly' ) );
			$post = bp_activity_post_update( array( 'user_id' => $a, 'content' => 'E2E a11y photo post ' . $tag ) );
			for ( $i = 0; $i < 3; $i++ ) {
				buddy_extras_add_photo( array( 'attachment_id' => $img( 'post-' . $i ), 'user_id' => $a, 'activity_id' => $post, 'position' => $i, 'album_id' => 0 === $i ? $album : 0 ) );
			}
			$gpost = bp_activity_add( array( 'user_id' => $a, 'component' => 'groups', 'type' => 'activity_update', 'item_id' => $group, 'content' => 'E2E a11y group photo ' . $tag ) );
			buddy_extras_add_photo( array( 'attachment_id' => $img( 'group' ), 'user_id' => $a, 'activity_id' => $gpost, 'group_id' => $group, 'album_id' => $galbum ) );
			$forum = bbp_insert_forum( array( 'post_title' => 'E2E a11y forum ' . $tag, 'post_content' => 'Forum.' ) );
			$topic = bbp_insert_topic( array( 'post_parent' => $forum, 'post_title' => 'E2E a11y topic ' . $tag, 'post_content' => 'Topic with a photo.', 'post_author' => $a ), array( 'forum_id' => $forum ) );
			buddy_extras_add_photo( array( 'attachment_id' => $img( 'forum' ), 'user_id' => $a, 'post_id' => $topic ) );
			$g = groups_get_group( $group );
			return array(
				'saved' => $saved,
				'page' => (int) $page,
				'pageUrl' => wp_make_link_relative( get_permalink( $page ) ),
				'group' => (int) $group,
				'groupUrl' => wp_make_link_relative( buddy_extras_photos_group_url( $g ) ),
				'album' => (int) $album,
				'albumUrl' => wp_make_link_relative( buddy_extras_photos_album_url( buddy_extras_get_album( $album ) ) ),
				'galbumUrl' => wp_make_link_relative( buddy_extras_photos_album_url( buddy_extras_get_album( $galbum ) ) ),
				'photosUrl' => wp_make_link_relative( buddy_extras_photos_member_url( $a ) ),
				'albumsUrl' => wp_make_link_relative( buddy_extras_photos_member_albums_url( $a ) ),
				'post' => (int) $post,
				'postUrl' => wp_make_link_relative( bp_activity_get_permalink( $post ) ),
				'forum' => (int) $forum,
				'topicUrl' => wp_make_link_relative( get_permalink( $topic ) ),
			);`,
			[A.id, PHOTO, ptag]
		);
	});

	test.afterAll(() => {
		if (seed) {
			php(
				`if ( null === $args['saved'] || false === $args['saved'] ) { delete_option( 'bc_extras_settings' ); } else { update_option( 'bc_extras_settings', $args['saved'] ); }
				wp_delete_post( $args['page'], true );
				groups_delete_group( $args['group'] );
				return true;`,
				seed
			);
			deleteForum(seed.forum);
		}
		php('foreach ( $args as $id ) { if ( $id ) { Buddy_Extras_Album::delete_by( "user_id", array( (int) $id ) ); } } return true;', [A && A.id]);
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

	test('axe: photo screens', { tag: TAGS }, async ({ browser, guard, bcStyle: style }, testInfo) => {
		const { width, phone } = scanSize(testInfo);
		const found = [];
		const screens = {
			photos: seed.photosUrl,
			albums: seed.albumsUrl,
			album: seed.albumUrl,
			'group photos': seed.groupUrl,
			'group album': seed.galbumUrl,
			'photos page': seed.pageUrl,
			'all albums': seed.pageUrl + 'albums/',
			'forum topic': seed.topicUrl,
		};
		// A visitor sees the public screens, the owner every screen (at the
		// same time: they only read).
		const visitor = await open(browser, guard, testInfo, width, phone, 0);
		let { ctx, page } = await open(browser, guard, testInfo, width, phone, A.id);
		await Promise.all([
			scanPages(visitor.ctx, Object.entries(screens).filter(([name]) => 'group album' !== name).map(([name, url]) => ['visitor ' + name, url]), found),
			scanPages(ctx, Object.entries(screens).map(([name, url]) => ['owner ' + name, url]), found),
		]);
		await visitor.ctx.close();

		// Then the owner's album form, a queued upload, the viewer and the
		// tag dialog.
		await page.goto(seed.albumsUrl + '?album=new');
		await expect(page.locator('form.buddy-extras-album-form, #buddy-extras-album-form').first()).toBeVisible();
		await scan(page, 'owner album form', found);

		await page.goto(seed.photosUrl);
		const uploader = page.locator('#whats-new-form .buddy-extras-uploader').first();
		await uploader.locator('input[type=file]').first().setInputFiles([{ name: 'e2e-a11y-queued.jpg', mimeType: 'image/jpeg', buffer: fs.readFileSync(PHOTO) }]);
		await expect(uploader.locator('.buddy-extras-uploader__item.is-done')).toHaveCount(1);
		await scan(page, 'owner queued upload', found);
		await uploader.getByRole('button', { name: /Remove e2e-a11y-queued/ }).click();
		await expect(uploader.locator('.buddy-extras-uploader__item')).toHaveCount(0);

		await page.goto(seed.postUrl);
		const item = page.locator('#activity-' + seed.post);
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

		// wp-admin is the same in both styles: once per width.
		if ('default' === style) {
			({ ctx, page } = await open(browser, guard, testInfo, width, phone, 1));
			await page.goto('/wp-admin/options-general.php?page=buddy-extras');
			await scan(page, 'admin settings', found);
			// The settings page is in tabs since Buddy Extras 1.2.0.
			const tabbed = php('return method_exists( "Buddy_Extras_Settings", "tabs" );');
			const settingsUrl = (tab) => '/wp-admin/options-general.php?page=buddy-extras' + (tabbed ? '&tab=' + tab : '');
			await page.goto(settingsUrl('photos'));
			await expect(page.locator('#buddy-extras-photos_slug, [name="bc_extras_settings[photos_slug]"]').first()).toBeVisible();
			await scan(page, 'admin settings: Photos', found);
			if (tabbed) {
				for (const tab of ['wall', 'slides', 'tabs', 'edit-activity', 'tools']) {
					await page.goto(settingsUrl(tab));
					await expect(page.locator('#buddy-extras-tab-' + tab)).toHaveAttribute('aria-current', 'page');
					await scan(page, 'admin settings: ' + tab, found);
				}
			}

			// The BuddyBoss Media copy card, before and after a copy
			// (the plugin's fixture dataset, Media inactive).
			const fixture = php('return WP_PLUGIN_DIR . "/buddy-extras/tests/integration/fixtures/media-seed.php";');
			const keep = ['bc_extras_settings', 'bc_extras_media_copy_state', 'bc_extras_media_copied', 'bc_extras_media_album_map', 'bc_extras_media_settings_copied'];
			const saved = php('$o = array(); foreach ( $args as $k ) { $o[ $k ] = get_option( $k, null ); } foreach ( array_slice( $args, 1 ) as $k ) { delete_option( $k ); } return $o;', keep);
			const media = php('require_once $args; return bcx_media_seed( "e2ea" );', fixture);
			try {
				await page.goto(settingsUrl('tools'));
				const card = page.locator('#buddy-extras-media');
				await expect(card.getByRole('button', { name: 'Copy BuddyBoss Media data' })).toBeVisible();
				await scan(page, 'admin Media copy', found);
				await card.getByRole('button', { name: 'Copy BuddyBoss Media data' }).click();
				await expect(card.getByRole('status')).toContainText('The copy is finished; its report is below.', { timeout: 60000 });
				await card.locator('summary').click();
				await scan(page, 'admin Media copy report', found);
			} finally {
				php(
					'require_once $args["file"]; bcx_media_seed_clean( $args["seed"] ); foreach ( $args["saved"] as $k => $v ) { if ( null === $v ) { delete_option( $k ); } else { update_option( $k, $v ); } } delete_transient( Buddy_Extras_Media_Migration::MEDIA_LOCK ); delete_option( "rewrite_rules" ); return true;',
					{ file: fixture, seed: media, saved }
				);
			}
			await ctx.close();
		}
		report(found, style, width, testInfo);
	});
});
