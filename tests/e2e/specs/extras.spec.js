// Buddy Extras with the theme: the Wall, likes, photos and the
// homepage slideshow; then the same pages with the plugin deactivated and
// with each module switched off, where none of it may show or break
// anything. Everything runs in the default style at desktop width; in the
// release tier the tests whose result depends on the style (@style) also in
// the other styles, and those tagged @phone also at phone width (see
// playwright.config.js).

import fs from 'node:fs';
import { test, expect } from '../lib/fixtures.js';
import { PHOTO, createMembers, deleteUsers, php, setExtrasModules, uniq, wp } from '../lib/wp.js';
import { createForum, createGroup, createSlide, deleteForum, deleteSlide, makeFriends } from '../lib/data.js';
import { expectNoSideScroll, textContrast } from '../lib/layout.js';

const ALL_ON = { wall: true, photos: true, slides: true };

let A;
let B;
let slide;
let savedSettings;
const tag = uniq('x');

test.beforeAll(() => {
	[A, B] = createMembers(2, 'e2ex');
	makeFriends(A.id, B.id);
	savedSettings = php('return get_option( "bc_extras_settings", null );');
	setExtrasModules(ALL_ON);
	slide = createSlide(tag, PHOTO);
});

test.afterAll(() => {
	php('if ( null === $args ) { delete_option( "bc_extras_settings" ); } else { update_option( "bc_extras_settings", $args ); } return true;', savedSettings);
	if (slide) {
		deleteSlide(slide);
	}
	deleteUsers([A && A.id, B && B.id]);
});

/** The Photos tab slug (the plugin's setting; `photos` while it is off). */
const photosSlug = () => php('return defined( "BUDDY_EXTRAS_PHOTOS_SLUG" ) ? BUDDY_EXTRAS_PHOTOS_SLUG : "photos";');

async function postUpdate(page, text) {
	const box = page.locator('#whats-new');
	await box.click();
	await box.fill(text);
	await page.locator('#aw-whats-new-submit').click();
	const item = page.locator('#activity-stream > li.activity-item', { hasText: text }).first();
	await expect(item).toBeVisible();
	return item;
}

/** The fixture photo under another name. */
const photoFile = (name) => ({ name, mimeType: 'image/jpeg', buffer: fs.readFileSync(PHOTO) });

const activityId = async (item) => parseInt((await item.getAttribute('id')).replace('activity-', ''), 10);

test.describe('with Buddy Extras', () => {
	test('wall post on a friend\'s profile, liked and unliked', async ({ as }) => {
		const page = await as(A);
		await page.goto(B.url + '/');
		await expect(page.locator('body')).toHaveClass(/\bwall-active\b/);
		const item = await postUpdate(page, 'Wall post ' + tag);
		const id = await activityId(item);
		expect(php('return bp_activity_get_meta( (int) $args, "buddy_classic_wall_action" );', id)).toMatch(/wrote on/);

		// B sees it on their own Wall, and likes it.
		const pageB = await as(B);
		await pageB.goto(B.url + '/');
		const onWall = pageB.locator('#activity-' + id);
		await expect(onWall).toBeVisible();
		await expect(onWall.locator('.activity-header')).toContainText(/wrote on/);
		await onWall.locator('a.fav').first().click();
		await expect(onWall.locator('a.unfav')).toHaveCount(1);
		await pageB.reload();
		await expect(pageB.locator('#activity-' + id)).toContainText(/likes? this/i);
		await pageB.locator('#activity-' + id + ' a.unfav').first().click();
		await expect(pageB.locator('#activity-' + id + ' a.fav')).toHaveCount(1);
		expect(php('return (int) bp_activity_get_meta( (int) $args, "favorite_count" );', id)).toBe(0);
	});

	test('photo upload, Photos tab, viewer and delete', { tag: '@style' }, async ({ as }) => {
		const page = await as(A);
		await page.goto(A.url + '/');
		await expect(page.locator('body')).toHaveClass(/\bphotos-active\b/);
		await expect(page.locator('#whats-new-icons button#whats-new-pic')).toBeVisible();
		// Two photos through the uploader, one removed again before posting.
		const uploader = page.locator('#whats-new-icons .buddy-extras-uploader');
		await uploader.locator('input[type=file]').first().setInputFiles([photoFile('e2e-theme-a.jpg'), photoFile('e2e-theme-b.jpg')]);
		await expect(uploader.locator('.buddy-extras-uploader__item.is-done')).toHaveCount(2);
		await uploader.getByRole('button', { name: /Remove e2e-theme-b/ }).click();
		await expect(uploader.locator('.buddy-extras-uploader__item')).toHaveCount(1);
		const item = await postUpdate(page, 'Photo post ' + tag);
		const id = await activityId(item);
		await expect(uploader.locator('.buddy-extras-uploader__item')).toHaveCount(0);
		const attachment = php('return (int) bp_activity_get_meta( (int) $args, "buddy_classic_pics_aid" );', id);
		expect(attachment, 'photo stored with the activity').toBeGreaterThan(0);
		expect(php('return count( buddy_extras_get_photos( array( "activity_id" => (int) $args, "viewer_id" => false ) )["photos"] );', id), 'one photo row').toBe(1);

		// The stream shows the photo and opens it in the viewer.
		await page.reload();
		const streamItem = page.locator('#activity-' + id);
		await expect(streamItem.locator('.buddy-extras-photo-grid--1 a.photos-picture-wrap img.photos-picture')).toBeVisible();
		await expect(streamItem.locator('.activity-header')).toContainText(/posted a photo/);
		// The raw link to the file in the post text is not shown.
		await expect(streamItem.locator('.activity-inner a:not(.photos-picture-wrap)')).toHaveCount(0);
		// The photo viewer (PhotoSwipe 5): with the theme's Like buttons,
		// favorites are "Like"; the post's text is the caption.
		const photoLink = streamItem.locator('a.photos-picture-wrap').first();
		await photoLink.click();
		const dialog = page.getByRole('dialog', { name: 'Photo viewer' });
		await expect(dialog).toBeVisible();
		await expect(page.locator('.pswp')).toHaveClass(/buddy-extras-pswp--open/);
		await expect(page.locator('.pswp .buddy-extras-pswp__caption')).toHaveText('Photo post ' + tag);
		const like = dialog.getByRole('button', { name: 'Like', exact: true });
		await like.click();
		await expect(like).toHaveAttribute('aria-pressed', 'true');
		await expect(dialog.getByRole('button', { name: 'Delete photo' })).toBeVisible();
		await page.keyboard.press('Escape');
		await expect(dialog).toHaveCount(0);
		await expect(photoLink).toBeFocused();
		// The post's own Like button follows.
		await expect(streamItem.locator('a.unfav')).toHaveCount(1);
		expect(php('return in_array( (int) $args[1], array_map( "intval", bp_activity_get_user_favorites( (int) $args[0] ) ), true );', [A.id, id])).toBe(true);

		// Photos tab: the count, the post form above the grid (own tab), the viewer.
		const res = await page.goto(A.url + '/' + photosSlug() + '/');
		expect(res.status()).toBe(200);
		await expect(page.locator('#pictures-personal-li .count')).toHaveText('1');
		await expect(page.locator('.buddy-extras-photos-uploads #whats-new-form .buddy-extras-uploader')).toHaveCount(1);
		const grid = page.locator('#photos-grid .gallery-item');
		await expect(grid.first()).toBeVisible();
		await page.locator('#photos-grid .gallery-icon > a').first().click();
		await expect(dialog).toBeVisible();
		await page.keyboard.press('Escape');
		// The Photos 1.0 address redirects to it.
		const old = await page.request.get(A.url + '/pictures/', { maxRedirects: 0 });
		if ('pictures' !== photosSlug()) {
			expect(old.status()).toBe(301);
			expect(old.headers().location).toBe(A.url + '/' + photosSlug() + '/');
		}

		// The single-photo page of Photos 1.0 opens the post with the viewer.
		const viewer = await as(A);
		const vr = await viewer.goto(A.url + '/activity/' + id + '/?bc_extras_photo_page=true');
		expect(vr.status()).toBe(200);
		await expect(viewer.getByRole('dialog', { name: 'Photo viewer' })).toBeVisible();
		await expect(viewer.locator('#activity-' + id)).toHaveCount(1);

		// Delete the photo post.
		await page.goto(A.url + '/');
		await page.locator('#activity-' + id + ' a.delete-activity').first().click();
		await expect(page.locator('#activity-' + id)).toBeHidden();
		await page.reload();
		await expect(page.locator('#activity-' + id)).toHaveCount(0);
		await page.goto(A.url + '/' + photosSlug() + '/');
		await expect(page.locator('#photos-grid .gallery-item')).toHaveCount(0);
		expect(php('return (bool) bp_activity_get( array( "in" => array( (int) $args ), "show_hidden" => true ) )["activities"];', id)).toBe(false);
	});

	// Each style and width (release tier): the plugin's "Album" button
	// (move the post's photos into an album) sits with the post's meta
	// links and looks like them; it needs JavaScript and stays hidden
	// without (the 3.0 style's phone CSS makes every button a block).
	test('the Album button of a photo post looks like the meta links', { tag: ['@phone', '@style'] }, async ({ as }) => {
		const page = await as(A);
		await page.goto(A.url + '/');
		await page.locator('#whats-new-icons .buddy-extras-uploader input[type=file]').first().setInputFiles([photoFile('e2e-theme-album.jpg')]);
		await expect(page.locator('#whats-new-icons .buddy-extras-uploader__item.is-done')).toHaveCount(1);
		const item = await postUpdate(page, 'Album button ' + tag);
		const id = await activityId(item);
		await page.reload();
		const meta = page.locator('#activity-' + id + ' .activity-meta');
		const button = meta.locator('button.buddy-extras-album-button');
		await expect(button).toBeVisible();
		const look = (el) => {
			const s = getComputedStyle(el);
			return { fontSize: s.fontSize, color: s.color, background: s.backgroundColor, border: s.borderTopStyle, height: Math.round(el.getBoundingClientRect().height) };
		};
		const link = await meta.locator('a.fav').evaluate(look);
		const own = await button.evaluate(look);
		expect(own.fontSize, 'font size').toBe(link.fontSize);
		expect(own.color, 'colour').toBe(link.color);
		expect(own.background, 'background').toBe(link.background);
		expect(own.border, 'border').toBe(link.border);
		expect(Math.abs(own.height - link.height), 'height').toBeLessThanOrEqual(2);
		const widths = await button.evaluate((el) => [el.getBoundingClientRect().width, el.parentElement.getBoundingClientRect().width]);
		expect(widths[0], 'not a full-width block').toBeLessThan(widths[1] / 2);

		// Without the plugin's script (no class on <html>) it stays hidden.
		await page.evaluate(() => document.documentElement.classList.remove('buddy-extras-albums-js'));
		await expect(button).toBeHidden();

		php('bp_activity_delete( array( "id" => (int) $args ) ); return true;', id);
	});

	// Each style and width (release tier): the plugin's "Tag friends"
	// button (for the poster) and "Remove tag" button (for a tagged friend)
	// of a photo post look like the meta links, stay hidden without the
	// plugin's script, and "with A" is in the post's action.
	test('the tag buttons of a photo post look like the meta links', { tag: ['@phone', '@style'] }, async ({ as }) => {
		test.skip(!php('return function_exists( "buddy_extras_photos_set_tags" ) && bp_is_active( "friends" );'), 'needs Buddy Extras 1.1.0 and the Friends component');
		const id = php(
			`require_once ABSPATH . 'wp-admin/includes/image.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			list( $user, $friend, $photo, $text ) = $args;
			$activity = bp_activity_post_update( array( 'user_id' => $user, 'content' => $text ) );
			$tmp = wp_tempnam( 'e2e-theme-tags.jpg' );
			copy( $photo, $tmp );
			$att = media_handle_sideload( array( 'name' => 'e2e-theme-tags-' . $activity . '.jpg', 'tmp_name' => $tmp ), 0, null, array( 'post_author' => $user ) );
			buddy_extras_add_photo( array( 'attachment_id' => $att, 'user_id' => $user, 'activity_id' => $activity, 'position' => 0 ) );
			buddy_extras_photos_set_tags( $activity, array( $friend ), $user );
			return (int) $activity;`,
			[A.id, B.id, PHOTO, 'Tag buttons ' + tag]
		);
		const look = (el) => {
			const s = getComputedStyle(el);
			return { fontSize: s.fontSize, color: s.color, background: s.backgroundColor, border: s.borderTopStyle, height: Math.round(el.getBoundingClientRect().height) };
		};
		try {
			for (const [user, name, js] of [[A, 'Tag friends', 'buddy-extras-tags-js'], [B, 'Remove tag', 'buddy-extras-tags-js']]) {
				const page = await as(user);
				await page.goto(A.url + '/');
				const item = page.locator('#activity-' + id);
				await expect(item.locator('.activity-header')).toContainText('posted a photo with');
				const meta = item.locator('.activity-meta');
				const button = meta.getByRole('button', { name });
				await expect(button).toBeVisible();
				const link = await meta.locator('a.fav').evaluate(look);
				const own = await button.evaluate(look);
				expect(own.fontSize, name + ': font size').toBe(link.fontSize);
				expect(own.color, name + ': colour').toBe(link.color);
				expect(own.background, name + ': background').toBe(link.background);
				expect(own.border, name + ': border').toBe(link.border);
				expect(Math.abs(own.height - link.height), name + ': height').toBeLessThanOrEqual(2);
				const widths = await button.evaluate((el) => [el.getBoundingClientRect().width, el.parentElement.getBoundingClientRect().width]);
				expect(widths[0], name + ': not a full-width block').toBeLessThan(widths[1] / 2);
				await page.evaluate((cls) => document.documentElement.classList.remove(cls), js);
				await expect(button).toBeHidden();
			}
		} finally {
			php('bp_activity_delete( array( "id" => (int) $args ) ); return true;', id);
		}
	});

	// Each style and width (release tier): the plugin's group Photos tab
	// (Buddy Extras 1.1.0) with its count, its Uploads and Albums
	// subnav, the post form with the uploader, the grid, and on phones the
	// Photos icon in the group's nav carousel.
	test('group Photos tab: count, subnav, posting and the nav icon', { tag: ['@phone', '@style'] }, async ({ as }, testInfo) => {
		const group = createGroup(A.id, uniq('xg'));
		try {
			const page = await as(A);
			const tabUrl = group.url.replace(/\/?$/, '/') + photosSlug() + '/';
			await page.goto(tabUrl);
			const subnav = page.getByRole('navigation', { name: 'Group photos' });
			await expect(subnav.getByRole('link', { name: 'Uploads' })).toBeVisible();
			await expect(subnav.getByRole('link', { name: 'Albums' })).toBeVisible();
			await page.locator('#whats-new-icons .buddy-extras-uploader input[type=file]').first().setInputFiles([photoFile('e2e-theme-group.jpg')]);
			await expect(page.locator('#whats-new-icons .buddy-extras-uploader__item.is-done')).toHaveCount(1);
			await page.locator('#whats-new').click();
			await page.locator('#whats-new').fill('Group photo ' + tag);
			await page.locator('#aw-whats-new-submit').click();
			await expect(page.locator('#photos-grid a[data-buddy-extras-photo]')).toHaveCount(1);
			await page.reload();
			// (On phones the nav is there twice: the carousel copies it.)
			await expect(page.locator('#nav-' + photosSlug() + '-groups-li .count').first()).toHaveText('1');
			await expect(page.locator('#photos-grid a[data-buddy-extras-photo]')).toHaveCount(1);
			expect(php('return array_map( function ( $p ) { return (int) $p->group_id; }, buddy_extras_get_photos( array( "group_id" => (int) $args, "viewer_id" => false ) )["photos"] );', group.id)).toEqual([group.id]);

			if (testInfo.project.use.isMobile) {
				const icon = await page.locator('#mobile-item-nav li[id="nav-' + photosSlug() + '-groups-li"]').evaluate((li) => [getComputedStyle(li, '::before').content, getComputedStyle(li).backgroundImage]);
				const generic = await page.locator('#mobile-item-nav li[id="invite-groups-li"], #mobile-item-nav li[id="members-groups-li"]').first().evaluate((li) => [getComputedStyle(li, '::before').content, getComputedStyle(li).backgroundImage]);
				expect(icon.join(' ')).toMatch(/\uf030|g_photos\.svg/);
				expect(icon).not.toEqual(generic);
			}

			await subnav.getByRole('link', { name: 'Albums' }).click();
			await expect(page.getByRole('link', { name: 'Create album' })).toBeVisible();
		} finally {
			php('groups_delete_group( (int) $args ); return true;', group.id);
		}
	});

	// Also at phone width (release tier, @phone): the plugin's global photos page
	// (Buddy Extras 1.1.0) inside the theme's page template: the
	// page's own text, the All Photos | All Albums tabs, the post form with
	// the uploader in the theme's icon row, posting, and All Albums.
	test('global photos page: tabs, post form, posting and All Albums', { tag: '@phone' }, async ({ as }) => {
		const photosPage = php(
			`$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'E2E photos page ' . $args, 'post_name' => 'e2e-photos-' . $args, 'post_content' => '<p>E2E intro of the photos page.</p>' ) );
			return array( 'id' => (int) $id, 'url' => wp_make_link_relative( get_permalink( $id ) ) );`,
			tag
		);
		try {
			setExtrasModules({ photos_page: photosPage.id });
			const page = await as(A);
			await page.goto(photosPage.url);
			await expect(page.locator('body')).toHaveClass(/\bbuddy-extras-photos-page-photos\b/);
			await expect(page.getByText('E2E intro of the photos page.')).toBeVisible();
			const tabs = page.getByRole('navigation', { name: 'Photos and albums' });
			await expect(tabs.getByRole('link', { name: 'All Photos' })).toHaveAttribute('aria-current', 'page');
			await page.locator('#whats-new-icons .buddy-extras-uploader input[type=file]').first().setInputFiles([photoFile('e2e-theme-global.jpg')]);
			await expect(page.locator('#whats-new-icons .buddy-extras-uploader__item.is-done')).toHaveCount(1);
			await page.locator('#whats-new').click();
			await page.locator('#whats-new').fill('Global page photo ' + tag);
			await page.locator('#aw-whats-new-submit').click();
			const posted = () =>
				php(
					`$a = bp_activity_get( array( 'filter' => array( 'user_id' => (int) $args[0] ), 'search_terms' => $args[1] ) )['activities'];
					$r = $a ? buddy_extras_get_photos( array( 'activity_id' => (int) $a[0]->id, 'viewer_id' => false ) )['photos'] : array();
					return $r ? (int) $r[0]->id : 0;`,
					[A.id, 'Global page photo ' + tag]
				);
			await expect.poll(posted).toBeGreaterThan(0);
			const photo = posted();
			await expect(page.locator('#photos-grid a[data-buddy-extras-photo]').first()).toHaveAttribute('data-buddy-extras-photo-id', String(photo));

			await tabs.getByRole('link', { name: 'All Albums' }).click();
			await expect(page).toHaveURL(photosPage.url + 'albums/');
			await expect(page.getByRole('navigation', { name: 'Photos and albums' }).getByRole('link', { name: 'All Albums' })).toHaveAttribute('aria-current', 'page');
			await expect(page.locator('.buddy-extras-albums')).toBeVisible();
		} finally {
			setExtrasModules({ photos_page: 0 });
			php('wp_delete_post( (int) $args, true ); return true;', photosPage.id);
		}
	});

	// Also at phone width (release tier, @phone): the plugin's forum photos
	// (Buddy Extras 1.1.0) in bbPress's reply form and in the
	// theme's own loop-single-reply.php: the uploader, the grid under the
	// reply's text, and the viewer.
	test('forum photos: the uploader in the reply form, the grid and the viewer', { tag: '@phone' }, async ({ as }) => {
		test.skip(!php('return function_exists( "bbp_insert_forum" );'), 'bbPress is not active');
		const forum = createForum(uniq('xf'));
		try {
			const page = await as(A);
			await page.goto(forum.topic.url);
			const form = page.locator('#new-post');
			await form.locator('#bbp_reply_content').fill('Forum photo ' + tag);
			await expect(form.locator('.buddy-extras-forum-photos .buddy-extras-uploader')).toHaveCount(1);
			await form.locator('.buddy-extras-uploader input[type=file]').first().setInputFiles([photoFile('e2e-theme-forum.jpg')]);
			await expect(form.locator('.buddy-extras-uploader__item.is-done')).toHaveCount(1);
			await form.locator('#bbp_reply_submit').click();
			const reply = () => php('$r = get_posts( array( "post_type" => bbp_get_reply_post_type(), "post_parent" => (int) $args[0], "author" => (int) $args[1], "fields" => "ids" ) ); return $r ? (int) $r[0] : 0;', [forum.topic.id, A.id]);
			await expect.poll(reply).toBeGreaterThan(0);
			const grid = page.locator('.buddy-extras-forum-photos-grid [data-buddy-extras-forum-post="' + reply() + '"] a[data-buddy-extras-photo]');
			await expect(grid).toHaveCount(1);
			await expect(grid).toBeVisible();
			await grid.click();
			await expect(page.locator('.pswp')).toHaveClass(/buddy-extras-pswp--open/);
			await expect(page.locator('.pswp .buddy-extras-pswp__caption')).toHaveText('Forum photo ' + tag);
			await page.keyboard.press('Escape');
			await expect(page.getByRole('dialog', { name: 'Photo viewer' })).toHaveCount(0);
		} finally {
			deleteForum(forum.forum.id);
		}
	});

	test('homepage slideshow with a slide', { tag: '@style' }, async ({ page }) => {
		await page.goto('/');
		const slider = page.locator('.slides-container #fwslider');
		await expect(slider).toBeVisible();
		await expect(slider.locator('.slide img').first()).toBeAttached();
		await expect(slider).toContainText('E2E slide ' + tag);
		await expect(slider).toContainText('Slide subtitle ' + tag);
	});
});

// Edit Activity and Profile & Group Tabs (Buddy Extras 1.2.0)
// inside Buddy Classic, in each style and at phone width (release tier):
// the Edit button looks like the post's meta links, the post is edited in
// place without side scrolling, and the profile and group tabs (also in
// the phone menu) and the Toolbar follow the chosen order.
test.describe('Edit Activity and Profile & Group Tabs with Buddy Classic', () => {
	test.beforeAll(() => {
		test.skip(!php('return function_exists( "buddy_extras_edit_activity_setup" ) && function_exists( "buddy_extras_tabs_setup" );'), 'needs Buddy Extras 1.2.0');
		setExtrasModules({ ...ALL_ON, edit_activity: true, edit_activity_access: 'author', edit_activity_updates: true, edit_activity_comments: true, edit_activity_timeout: 0, tabs: true });
		php('delete_option( "bc_extras_tabs" ); return true;');
	});

	test.afterAll(() => {
		php('delete_option( "bc_extras_tabs" ); return true;');
	});

	test('the Edit button looks like the meta links and edits the post in place', { tag: ['@phone', '@style'] }, async ({ as }) => {
		const id = php('return (int) bp_activity_post_update( array( "user_id" => $args[0], "content" => $args[1] ) );', [A.id, 'Edit me ' + tag]);
		try {
			const page = await as(A);
			await page.goto(A.url + '/');
			const item = page.locator('#activity-' + id);
			const meta = item.locator('.activity-meta');
			const button = meta.getByRole('button', { name: 'Edit', exact: true });
			await expect(button).toBeVisible();
			const look = (el) => {
				const st = getComputedStyle(el);
				return { fontSize: st.fontSize, color: st.color, background: st.backgroundColor, border: st.borderTopStyle, height: Math.round(el.getBoundingClientRect().height) };
			};
			const link = await meta.locator('a.fav').evaluate(look);
			const own = await button.evaluate(look);
			expect(own.fontSize, 'font size').toBe(link.fontSize);
			expect(own.color, 'colour').toBe(link.color);
			expect(own.background, 'background').toBe(link.background);
			expect(own.border, 'border').toBe(link.border);
			expect(Math.abs(own.height - link.height), 'height').toBeLessThanOrEqual(2);

			await button.click();
			const box = item.getByRole('textbox', { name: 'Edit your update' });
			await expect(box).toBeFocused();
			await expectNoSideScroll(page, 'edit form');
			// The focus ring is not cut off by the stream's list item (overflow: hidden).
			const ring = await box.evaluate((el) => {
				const st = getComputedStyle(el);
				const out = 'none' === st.outlineStyle ? 0 : Math.max(0, parseFloat(st.outlineWidth) + parseFloat(st.outlineOffset));
				return { right: el.getBoundingClientRect().right + out, limit: el.closest('li.activity-item').getBoundingClientRect().right };
			});
			expect(ring.right, 'right edge of the focus ring').toBeLessThanOrEqual(ring.limit + 0.5);
			await box.fill('Edited 漢字 😀 ' + tag);
			await item.getByRole('button', { name: 'Save' }).click();
			await expect(item.locator('.activity-inner')).toContainText('Edited 漢字 😀 ' + tag);
			await expect(item.locator('.buddy-extras-edited')).toBeVisible();
			await expect(meta.getByRole('button', { name: 'Edit', exact: true })).toBeFocused();
		} finally {
			php('bp_activity_delete( array( "id" => (int) $args ) ); return true;', id);
		}
	});

	// The theme's rules for BuddyPress's own reply box (no edge on the
	// textarea) and nested replies (a white list) also matched the Edit form
	// of a reply, and in the 3.0 style its label wrapped round the avatar.
	test('a reply\'s Edit form: a framed text box and the photos on the reply\'s background', { tag: '@style' }, async ({ as }) => {
		const parent = php('return (int) bp_activity_post_update( array( "user_id" => $args[0], "content" => $args[1] ) );', [A.id, 'Reply to me ' + tag]);
		const reply = php('return (int) bp_activity_new_comment( array( "activity_id" => (int) $args[0], "parent_id" => (int) $args[0], "user_id" => (int) $args[1], "content" => $args[2] ) );', [parent, A.id, 'My reply ' + tag]);
		try {
			const page = await as(A);
			await page.goto(A.url + '/');
			const comment = page.locator('#acomment-' + reply);
			await comment.locator('.buddy-extras-edit-button').first().click();
			const form = comment.locator('form.buddy-extras-edit-form');
			const box = form.getByRole('textbox', { name: 'Edit your reply' });
			await expect(box).toBeVisible();
			await form.locator('.buddy-extras-uploader input[type=file]').first().setInputFiles([photoFile('e2e-theme-reply.jpg')]);
			await expect(form.locator('.buddy-extras-uploader__item.is-done')).toHaveCount(1);
			const look = await form.evaluate((f) => {
				const text = f.querySelector('textarea');
				const st = getComputedStyle(text);
				const range = document.createRange();
				range.selectNodeContents(f.querySelector('label'));
				return {
					border: st.borderTopStyle,
					padding: parseFloat(st.paddingLeft),
					labelText: range.getClientRects()[0].left,
					boxLeft: text.getBoundingClientRect().left,
					queue: getComputedStyle(f.querySelector('.buddy-extras-uploader__queue')).backgroundColor,
				};
			});
			expect(look.border, 'the text box has an edge').not.toBe('none');
			expect(look.padding, 'the text box has padding').toBeGreaterThanOrEqual(6);
			expect(Math.abs(look.labelText - look.boxLeft), 'the label starts above the text box').toBeLessThanOrEqual(1);
			expect(look.queue, 'no band of its own behind the photos').toBe('rgba(0, 0, 0, 0)');
			await form.getByRole('button', { name: 'Cancel' }).click();
		} finally {
			php('bp_activity_delete( array( "id" => (int) $args[0] ) ); bp_activity_delete( array( "id" => (int) $args[1] ) ); return true;', [reply, parent]);
		}
	});

	test('profile and group tabs, and the Toolbar, in the chosen order', { tag: ['@phone', '@style'] }, async ({ as }) => {
		const group = createGroup(A.id, uniq('xt'));
		php('update_option( "bc_extras_tabs", array( "profile" => array( "order" => array( "friends", "activity" ), "subnavs" => array(), "default" => "friends" ), "groups" => array( "order" => array( "members", "home" ), "default" => "" ), "toolbar" => true ) ); return true;');
		try {
			const page = await as(A);
			await page.goto(B.url + '/');
			// Opens on Friends, the first tab in every copy of the nav (phones
			// also have the carousel's).
			const firsts = (id) => page.locator('ul:has(> li#' + id + ')').evaluateAll((uls) => uls.map((ul) => ul.querySelector(':scope > li[id]').id));
			const profileNavs = await firsts('friends-personal-li');
			expect(profileNavs.length).toBeGreaterThan(0);
			expect(profileNavs.every((id) => id === 'friends-personal-li'), profileNavs.join()).toBe(true);
			await expect(page.locator('#object-nav #friends-personal-li').first()).toHaveClass(/current|selected/);
			await expectNoSideScroll(page, 'profile');

			await page.goto(group.url);
			const groupNavs = await firsts('members-groups-li');
			expect(groupNavs.length).toBeGreaterThan(0);
			expect(groupNavs.every((id) => id === 'members-groups-li'), groupNavs.join()).toBe(true);

			// The Toolbar's account menu follows the profile order.
			await page.goto('/wp-admin/profile.php');
			const bar = page.locator('#wp-admin-bar-my-account-buddypress > li').first();
			expect(await bar.getAttribute('id')).toBe('wp-admin-bar-my-account-friends');
		} finally {
			php('groups_delete_group( (int) $args ); return true;', group.id);
		}
	});
});

// Photos 2.0 (Buddy Extras 1.1.0), also at phone width: an album made with the form and filled from its page, the viewer
// and the tag dialog of a photo post, and (release tier, once) who sees
// which photos and albums: a visitor, a member, a friend, the owner and a site admin. The
// plugin's own suite checks the same rules in depth with another theme;
// here they are checked inside Buddy Classic's templates, with the layout
// check of layout.spec.js on each screen.
test.describe('Photos 2.0 with Buddy Classic', () => {
	let O; // Owner.
	let F; // O's friend.
	let S; // Another member.
	let D; // Site admin.
	const ptag = uniq('xp');
	const posts = [];

	test.beforeAll(() => {
		test.skip(!php('return function_exists( "buddy_extras_photos_set_tags" ) && bp_is_active( "friends" );'), 'needs Buddy Extras 1.1.0 and the Friends component');
		[O, F, S, D] = createMembers(4, 'e2exp');
		makeFriends(O.id, F.id);
		php('( new WP_User( (int) $args ) )->set_role( "administrator" ); return true;', D.id);
		setExtrasModules({ ...ALL_ON, photos_layout: 'grid', photos_albums: true, photos_tagging: true });
	});

	test.afterAll(() => {
		php('foreach ( $args as $id ) { bp_activity_delete( array( "id" => (int) $id ) ); } return true;', posts);
		php('if ( $args ) { Buddy_Extras_Album::delete_by( "user_id", array( (int) $args ) ); } return true;', O ? O.id : 0);
		deleteUsers([O && O.id, F && F.id, S && S.id, D && D.id]);
	});

	/**
	 * A photo post of O with `count` real images, its first photo in
	 * `album` (0: none). Returns the activity id.
	 */
	function seedPost(count, album, text) {
		const id = php(
			`require_once ABSPATH . 'wp-admin/includes/image.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			list( $user, $count, $album, $text, $photo ) = $args;
			$activity = bp_activity_post_update( array( 'user_id' => $user, 'content' => $text ) );
			for ( $i = 0; $i < $count; $i++ ) {
				$tmp = wp_tempnam( 'e2e-theme-p2.jpg' );
				copy( $photo, $tmp );
				$att = media_handle_sideload( array( 'name' => 'e2e-theme-p2-' . $activity . '-' . $i . '.jpg', 'tmp_name' => $tmp ), 0, null, array( 'post_author' => $user ) );
				if ( is_wp_error( $att ) ) { throw new Exception( $att->get_error_message() ); }
				buddy_extras_add_photo( array( 'attachment_id' => $att, 'user_id' => $user, 'activity_id' => $activity, 'position' => $i, 'album_id' => 0 === $i ? (int) $album : 0 ) );
			}
			return (int) $activity;`,
			[O.id, count, album, text, PHOTO]
		);
		posts.push(id);
		return id;
	}

	const albumsUrl = () => O.url + '/' + photosSlug() + '/albums/';
	const tiles = (page) => page.locator('#photos-grid a[data-buddy-extras-photo]');

	// Typed text was #A7A7A7 (Default) or #888 (3.0) when the field was not
	// focused, lighter than a placeholder: an album's title on its edit form
	// looked empty.
	test('album form: the text you type is easy to read', { tag: '@style' }, async ({ as }) => {
		const page = await as(O);
		await page.goto(albumsUrl() + '?album=new');
		for (const [label, value] of [['Title (required)', 'Readable ' + ptag], ['Description', 'Readable text.']]) {
			const field = page.getByLabel(label);
			await field.fill(value);
			// Out of focus: the focus style has its own, darker colour.
			await field.blur();
			expect(await textContrast(field), `contrast of the text in ${label}`).toBeGreaterThanOrEqual(4.5);
		}
	});

	test('albums: create one with the form, post photos on its page, open them', { tag: '@phone' }, async ({ as }) => {
		const page = await as(O);
		await page.goto(O.url + '/' + photosSlug() + '/');
		await expectNoSideScroll(page, 'Photos tab');
		await page.locator('#subnav').getByRole('link', { name: 'Albums' }).click();
		await expect(page).toHaveURL(albumsUrl());
		await page.getByRole('link', { name: 'Create album' }).click();
		await expect(page.getByRole('heading', { name: 'Create an album' })).toBeVisible();
		await expectNoSideScroll(page, 'album form');
		await page.getByLabel('Title (required)').fill('Theme album ' + ptag);
		await page.getByLabel('Description').fill('Made in the theme test.');
		await page.getByLabel('Who can see this album').selectOption({ label: 'Logged-in members' });
		await page.getByRole('button', { name: 'Create album' }).click();
		await expect(page.getByRole('heading', { name: 'Theme album ' + ptag })).toBeVisible();
		await expect(page.locator('.buddy-extras-album__privacy')).toContainText('Logged-in members');
		const album = php('$a = buddy_extras_get_albums( array( "user_id" => (int) $args, "viewer_id" => false ) )["albums"]; return $a ? (int) $a[0]->id : 0;', O.id);
		expect(album).toBeGreaterThan(0);

		// The album page's post form (the theme's icon row) puts the photos in the album.
		const form = page.locator('.buddy-extras-album #whats-new-form');
		await expect(form.locator('#whats-new-icons .buddy-extras-uploader')).toHaveCount(1);
		await page.locator('#whats-new').click();
		await form.locator('.buddy-extras-uploader input[type=file]').first().setInputFiles([photoFile('e2e-theme-p2-a.jpg'), photoFile('e2e-theme-p2-b.jpg')]);
		await expect(form.locator('.buddy-extras-uploader__item.is-done')).toHaveCount(2);
		await page.locator('#whats-new').fill('Into the theme album ' + ptag);
		await page.locator('#aw-whats-new-submit').click();
		await expect(tiles(page)).toHaveCount(2);
		await expect(page.locator('.buddy-extras-album__count')).toHaveText('2 photos');
		posts.push(...php('return array_values( array_unique( array_map( function ( $p ) { return (int) $p->activity_id; }, buddy_extras_get_photos( array( "album_id" => (int) $args, "viewer_id" => false ) )["photos"] ) ) );', album));
		await page.reload();
		await expectNoSideScroll(page, 'album page');
		await tiles(page).first().click();
		await expect(page.getByRole('dialog', { name: 'Photo viewer' })).toBeVisible();
		await expect(page.locator('.pswp')).toHaveClass(/buddy-extras-pswp--open/);
		await expect(page.locator('.pswp .pswp__counter')).toHaveText('1 / 2');
		await expect(page.locator('.pswp').getByRole('button', { name: 'Move to album' })).toBeVisible();
		await page.keyboard.press('Escape');
		await expect(page.getByRole('dialog', { name: 'Photo viewer' })).toHaveCount(0);

		// The directory lists it with its cover and count.
		await page.goto(albumsUrl());
		const card = page.locator('#buddy-extras-album-card-' + album);
		await expect(card.locator('.buddy-extras-album-card__count')).toHaveText('2 photos');
		await expect(card.locator('img').first()).toBeVisible();
		await expectNoSideScroll(page, 'albums directory');
	});

	test('a photo post: the viewer by keyboard and the tag dialog', { tag: '@phone' }, async ({ as }) => {
		const id = seedPost(3, 0, 'Viewer and tags ' + ptag);
		const page = await as(O);
		await page.goto(O.url + '/');
		const item = page.locator('#activity-' + id);
		const first = item.locator('a[data-buddy-extras-photo]').first();
		await first.click();
		const viewer = page.getByRole('dialog', { name: 'Photo viewer' });
		await expect(viewer).toBeVisible();
		await expect(page.locator('.pswp')).toHaveClass(/buddy-extras-pswp--open/);
		await expect(page.locator('.pswp .pswp__counter')).toHaveText('1 / 3');
		await page.keyboard.press('ArrowRight');
		await expect(page.locator('.pswp .pswp__counter')).toHaveText('2 / 3');
		// Every button of the toolbar is inside the screen.
		const off = await page.locator('.pswp button:visible, .pswp a:visible').evaluateAll((els) => els.filter((el) => { const r = el.getBoundingClientRect(); return r.left < 0 || r.right > document.documentElement.clientWidth; }).map((el) => el.getAttribute('aria-label') || el.textContent));
		expect(off, 'viewer buttons off the screen').toEqual([]);
		await page.keyboard.press('Escape');
		await expect(viewer).toHaveCount(0);
		await expect(first).toBeFocused();

		// The tag dialog: search, tick, save; the action names the friend.
		const button = item.getByRole('button', { name: 'Tag friends' });
		await button.click();
		const dialog = page.getByRole('dialog', { name: 'Tag friends' });
		await expect(dialog).toBeVisible();
		const search = dialog.getByRole('searchbox', { name: 'Search friends' });
		await expect(search).toBeFocused();
		const box = await dialog.boundingBox();
		expect(box.x).toBeGreaterThanOrEqual(0);
		expect(box.x + box.width).toBeLessThanOrEqual(await page.evaluate(() => document.documentElement.clientWidth) + 1);
		await search.fill(F.login);
		await expect(dialog.getByRole('status')).toHaveText('1 friend found');
		await page.keyboard.press('Tab');
		await page.keyboard.press('Space');
		await expect(dialog.getByRole('list', { name: 'Tagged' }).getByRole('listitem')).toHaveCount(1);
		await dialog.getByRole('button', { name: 'Save tags' }).click();
		await expect(dialog).toHaveCount(0);
		await expect(button).toBeFocused();
		await expect(item.locator('.activity-header')).toContainText('posted 3 photos with E2E ' + F.login);
	});

	// The matrix (release tier only): who sees what. It doesn't depend on the
	// style or width (the screens' layout is checked above): once.
	test('privacy: a visitor, a member, a friend, the owner and an admin see what the albums allow', { tag: '@slow' }, async ({ as }) => {
		const levels = ['public', 'loggedin', 'friends', 'onlyme'];
		const albums = php(
			'$o = array(); foreach ( $args[1] as $p ) { $o[ $p ] = (int) buddy_extras_add_album( array( "user_id" => (int) $args[0], "title" => "Theme " . $p . " " . $args[2], "privacy" => $p ) ); } return $o;',
			[O.id, levels, ptag]
		);
		const photo = {}; // Level => activity id.
		const row = {}; // Level => photo id.
		for (const level of levels) {
			photo[level] = seedPost(1, albums[level], 'Privacy ' + level + ' ' + ptag);
			row[level] = php('return (int) buddy_extras_get_photos( array( "activity_id" => (int) $args, "viewer_id" => false ) )["photos"][0]->id;', photo[level]);
		}
		const sees = {
			visitor: ['public'],
			member: ['public', 'loggedin'],
			friend: ['public', 'loggedin', 'friends'],
			owner: levels,
			admin: levels,
		};
		const who = { visitor: null, member: S, friend: F, owner: O, admin: D };
		// The five only read the site: all at once, each in its own context.
		await Promise.all(Object.entries(who).map(async ([name, user]) => {
			const page = await as(user);
			// The Photos tab's grid.
			await page.goto(O.url + '/' + photosSlug() + '/');
			for (const level of levels) {
				const tile = page.locator('#photos-grid [data-buddy-extras-photo-id="' + row[level] + '"]');
				await expect(tile, name + ' / Photos tab / ' + level).toHaveCount(sees[name].includes(level) ? 1 : 0);
			}
			await expectNoSideScroll(page, name + ' Photos tab');
			// The albums directory and the album pages.
			await page.goto(albumsUrl());
			for (const level of levels) {
				await expect(page.locator('#buddy-extras-album-card-' + albums[level]), name + ' / albums / ' + level).toHaveCount(sees[name].includes(level) ? 1 : 0);
			}
			await expectNoSideScroll(page, name + ' albums');
			const statuses = await Promise.all(levels.map((level) => page.request.get(albumsUrl() + albums[level] + '/').then((res) => res.status())));
			expect(statuses, name + ' / album pages').toEqual(levels.map((level) => (sees[name].includes(level) ? 200 : 404)));
			// The post in the stream: the grid only where the album allows.
			await page.goto(O.url + '/');
			for (const level of levels) {
				const post = page.locator('#activity-' + photo[level]);
				if (await post.count()) {
					await expect(post.locator('a[data-buddy-extras-photo]'), name + ' / stream / ' + level).toHaveCount(sees[name].includes(level) ? 1 : 0);
				} else {
					expect(sees[name].includes(level), name + ' / stream / ' + level + ' missing').toBe(false);
				}
			}
		}));
	});
});

// The states in which the features must be gone and the theme must still work.
const STATES = [
	{ name: 'plugin deactivated', plugin: false },
	{ name: 'Wall off', modules: { wall: false } },
	{ name: 'Photos off', modules: { photos: false } },
	{ name: 'Slides off', modules: { slides: false } },
];

// The plugin and module switches don't depend on the style or width: release
// tier only (@slow), in the first desktop project only (not @style or @phone).
for (const state of STATES) {
	test.describe(`with ${state.name}`, { tag: '@slow' }, () => {
		test.beforeAll(() => {
			if (state.plugin === false) {
				wp('plugin', 'deactivate', 'buddy-extras');
			} else {
				setExtrasModules({ ...ALL_ON, ...state.modules });
			}
		});
		test.afterAll(() => {
			if (state.plugin === false) {
				wp('plugin', 'activate', 'buddy-extras');
			}
			setExtrasModules(ALL_ON);
		});

		const wallOn = state.plugin !== false && (state.modules || {}).wall !== false;
		const photosOn = state.plugin !== false && (state.modules || {}).photos !== false;
		const slidesOn = state.plugin !== false && (state.modules || {}).slides !== false;

		test('profile, posting and favourites', async ({ as }) => {
			const page = await as(A);
			await page.goto(B.url + '/');
			const body = page.locator('body');
			if (wallOn) {
				await expect(body).toHaveClass(/\bwall-active\b/);
			} else {
				await expect(body).not.toHaveClass(/\bwall-active\b/);
				// Without the Wall there is no form on someone else's profile.
				await expect(page.locator('#whats-new')).toHaveCount(0);
			}

			await page.goto(A.url + '/');
			if (photosOn) {
				await expect(page.locator('#whats-new-pic')).toBeAttached();
			} else {
				await expect(body).not.toHaveClass(/\bphotos-active\b/);
				await expect(page.locator('#whats-new-pic, .buddy-extras-uploader, .buddy-extras-photo-tools')).toHaveCount(0);
				await expect(page.locator('#whats-new-icons')).toBeAttached();
			}

			// A text update and a favourite (BuddyPress's own, or the Wall's Like).
			await page.goto('/activity/');
			const item = await postUpdate(page, `Plain post ${state.name} ${tag}`);
			const id = await activityId(item);
			await item.locator('a.fav').first().click();
			await expect(page.locator('#activity-' + id + ' a.unfav')).toHaveCount(1);
			expect(php('return array_map( "intval", (array) bp_activity_get_user_favorites( (int) $args ) );', A.id)).toContain(id);
			if (!wallOn) {
				await page.goto(A.url + '/activity/favorites/');
				await expect(page.locator('#activity-' + id)).toBeVisible();
			}
			await page.goto('/activity/');
			await page.locator('#activity-' + id + ' a.delete-activity').first().click();
			await expect(page.locator('#activity-' + id)).toBeHidden();
			await page.reload();
			await expect(page.locator('#activity-' + id)).toHaveCount(0);
		});

		test('Photos tab and slideshow', async ({ as }) => {
			const page = await as(A);
			const res = await page.goto(A.url + '/' + photosSlug() + '/');
			if (photosOn) {
				expect(res.status()).toBe(200);
			} else {
				expect(res.status()).toBe(404);
				await expect(page.locator('#photos-grid')).toHaveCount(0);
			}
			await page.goto('/');
			await expect(page.locator('.slides-container, #fwslider')).toHaveCount(slidesOn ? 2 : 0);
			if (state.plugin === false) {
				const assets = await page.evaluate(() => [...document.querySelectorAll('link[rel=stylesheet], script[src]')].map((e) => e.href || e.src).filter((u) => /buddy-extras|\/extras\.css/.test(u)));
				expect(assets).toEqual([]);
			}
		});
	});
}
