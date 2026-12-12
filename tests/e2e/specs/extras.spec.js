// Buddy Classic Extras with the theme, in each style and width: the Wall,
// likes, photos and the homepage slideshow; then the same pages with the
// plugin deactivated and with each module switched off, where none of it may
// show or break anything.

import fs from 'node:fs';
import { test, expect } from '../lib/fixtures.js';
import { PHOTO, createMembers, deleteUsers, php, setExtrasModules, uniq, wp } from '../lib/wp.js';
import { createForum, createGroup, createSlide, deleteForum, deleteSlide, makeFriends } from '../lib/data.js';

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
const photosSlug = () => php('return defined( "BC_EXTRAS_PHOTOS_SLUG" ) ? BC_EXTRAS_PHOTOS_SLUG : "photos";');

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

test.describe('with Buddy Classic Extras', () => {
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

	test('photo upload, Photos tab, viewer and delete', async ({ as }) => {
		const page = await as(A);
		await page.goto(A.url + '/');
		await expect(page.locator('body')).toHaveClass(/\bphotos-active\b/);
		await expect(page.locator('#whats-new-icons button#whats-new-pic')).toBeVisible();
		// Two photos through the uploader, one removed again before posting.
		const uploader = page.locator('#whats-new-icons .bc-extras-uploader');
		await uploader.locator('input[type=file]').first().setInputFiles([photoFile('e2e-theme-a.jpg'), photoFile('e2e-theme-b.jpg')]);
		await expect(uploader.locator('.bc-extras-uploader__item.is-done')).toHaveCount(2);
		await uploader.getByRole('button', { name: /Remove e2e-theme-b/ }).click();
		await expect(uploader.locator('.bc-extras-uploader__item')).toHaveCount(1);
		const item = await postUpdate(page, 'Photo post ' + tag);
		const id = await activityId(item);
		await expect(uploader.locator('.bc-extras-uploader__item')).toHaveCount(0);
		const attachment = php('return (int) bp_activity_get_meta( (int) $args, "buddy_classic_pics_aid" );', id);
		expect(attachment, 'photo stored with the activity').toBeGreaterThan(0);
		expect(php('return count( bc_extras_get_photos( array( "activity_id" => (int) $args, "viewer_id" => false ) )["photos"] );', id), 'one photo row').toBe(1);

		// The stream shows the photo and opens it in the viewer.
		await page.reload();
		const streamItem = page.locator('#activity-' + id);
		await expect(streamItem.locator('.bc-extras-photo-grid--1 a.photos-picture-wrap img.photos-picture')).toBeVisible();
		await expect(streamItem.locator('.activity-header')).toContainText(/posted a photo/);
		// The raw link to the file in the post text is not shown.
		await expect(streamItem.locator('.activity-inner a:not(.photos-picture-wrap)')).toHaveCount(0);
		// The photo viewer (PhotoSwipe 5): with the theme's Like buttons,
		// favorites are "Like"; the post's text is the caption.
		const photoLink = streamItem.locator('a.photos-picture-wrap').first();
		await photoLink.click();
		const dialog = page.getByRole('dialog', { name: 'Photo viewer' });
		await expect(dialog).toBeVisible();
		await expect(page.locator('.pswp')).toHaveClass(/bc-extras-pswp--open/);
		await expect(page.locator('.pswp .bc-extras-pswp__caption')).toHaveText('Photo post ' + tag);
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
		await expect(page.locator('.bc-extras-photos-uploads #whats-new-form .bc-extras-uploader')).toHaveCount(1);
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
	test('the Album button of a photo post looks like the meta links', { tag: '@phone' }, async ({ as }) => {
		const page = await as(A);
		await page.goto(A.url + '/');
		await page.locator('#whats-new-icons .bc-extras-uploader input[type=file]').first().setInputFiles([photoFile('e2e-theme-album.jpg')]);
		await expect(page.locator('#whats-new-icons .bc-extras-uploader__item.is-done')).toHaveCount(1);
		const item = await postUpdate(page, 'Album button ' + tag);
		const id = await activityId(item);
		await page.reload();
		const meta = page.locator('#activity-' + id + ' .activity-meta');
		const button = meta.locator('button.bc-extras-album-button');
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
		await page.evaluate(() => document.documentElement.classList.remove('bc-extras-albums-js'));
		await expect(button).toBeHidden();

		php('bp_activity_delete( array( "id" => (int) $args ) ); return true;', id);
	});

	// Each style and width (release tier): the plugin's "Tag friends"
	// button (for the poster) and "Remove tag" button (for a tagged friend)
	// of a photo post look like the meta links, stay hidden without the
	// plugin's script, and "with A" is in the post's action.
	test('the tag buttons of a photo post look like the meta links', { tag: '@phone' }, async ({ as }) => {
		test.skip(!php('return function_exists( "bc_extras_photos_set_tags" ) && bp_is_active( "friends" );'), 'needs Buddy Classic Extras 1.1.0 and the Friends component');
		const id = php(
			`require_once ABSPATH . 'wp-admin/includes/image.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			list( $user, $friend, $photo, $text ) = $args;
			$activity = bp_activity_post_update( array( 'user_id' => $user, 'content' => $text ) );
			$tmp = wp_tempnam( 'e2e-theme-tags.jpg' );
			copy( $photo, $tmp );
			$att = media_handle_sideload( array( 'name' => 'e2e-theme-tags-' . $activity . '.jpg', 'tmp_name' => $tmp ), 0, null, array( 'post_author' => $user ) );
			bc_extras_add_photo( array( 'attachment_id' => $att, 'user_id' => $user, 'activity_id' => $activity, 'position' => 0 ) );
			bc_extras_photos_set_tags( $activity, array( $friend ), $user );
			return (int) $activity;`,
			[A.id, B.id, PHOTO, 'Tag buttons ' + tag]
		);
		const look = (el) => {
			const s = getComputedStyle(el);
			return { fontSize: s.fontSize, color: s.color, background: s.backgroundColor, border: s.borderTopStyle, height: Math.round(el.getBoundingClientRect().height) };
		};
		try {
			for (const [user, name, js] of [[A, 'Tag friends', 'bc-extras-tags-js'], [B, 'Remove tag', 'bc-extras-tags-js']]) {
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
	// (Buddy Classic Extras 1.1.0) with its count, its Uploads and Albums
	// subnav, the post form with the uploader, the grid, and on phones the
	// Photos icon in the group's nav carousel.
	test('group Photos tab: count, subnav, posting and the nav icon', { tag: '@phone' }, async ({ as }, testInfo) => {
		const group = createGroup(A.id, uniq('xg'));
		try {
			const page = await as(A);
			const tabUrl = group.url.replace(/\/?$/, '/') + photosSlug() + '/';
			await page.goto(tabUrl);
			const subnav = page.getByRole('navigation', { name: 'Group photos' });
			await expect(subnav.getByRole('link', { name: 'Uploads' })).toBeVisible();
			await expect(subnav.getByRole('link', { name: 'Albums' })).toBeVisible();
			await page.locator('#whats-new-icons .bc-extras-uploader input[type=file]').first().setInputFiles([photoFile('e2e-theme-group.jpg')]);
			await expect(page.locator('#whats-new-icons .bc-extras-uploader__item.is-done')).toHaveCount(1);
			await page.locator('#whats-new').click();
			await page.locator('#whats-new').fill('Group photo ' + tag);
			await page.locator('#aw-whats-new-submit').click();
			await expect(page.locator('#photos-grid a[data-bc-extras-photo]')).toHaveCount(1);
			await page.reload();
			// (On phones the nav is there twice: the carousel copies it.)
			await expect(page.locator('#nav-' + photosSlug() + '-groups-li .count').first()).toHaveText('1');
			await expect(page.locator('#photos-grid a[data-bc-extras-photo]')).toHaveCount(1);
			expect(php('return array_map( function ( $p ) { return (int) $p->group_id; }, bc_extras_get_photos( array( "group_id" => (int) $args, "viewer_id" => false ) )["photos"] );', group.id)).toEqual([group.id]);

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

	// Each style and width (release tier): the plugin's global photos page
	// (Buddy Classic Extras 1.1.0) inside the theme's page template: the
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
			await expect(page.locator('body')).toHaveClass(/\bbc-extras-photos-page-photos\b/);
			await expect(page.getByText('E2E intro of the photos page.')).toBeVisible();
			const tabs = page.getByRole('navigation', { name: 'Photos and albums' });
			await expect(tabs.getByRole('link', { name: 'All Photos' })).toHaveAttribute('aria-current', 'page');
			await page.locator('#whats-new-icons .bc-extras-uploader input[type=file]').first().setInputFiles([photoFile('e2e-theme-global.jpg')]);
			await expect(page.locator('#whats-new-icons .bc-extras-uploader__item.is-done')).toHaveCount(1);
			await page.locator('#whats-new').click();
			await page.locator('#whats-new').fill('Global page photo ' + tag);
			await page.locator('#aw-whats-new-submit').click();
			const posted = () =>
				php(
					`$a = bp_activity_get( array( 'filter' => array( 'user_id' => (int) $args[0] ), 'search_terms' => $args[1] ) )['activities'];
					$r = $a ? bc_extras_get_photos( array( 'activity_id' => (int) $a[0]->id, 'viewer_id' => false ) )['photos'] : array();
					return $r ? (int) $r[0]->id : 0;`,
					[A.id, 'Global page photo ' + tag]
				);
			await expect.poll(posted).toBeGreaterThan(0);
			const photo = posted();
			await expect(page.locator('#photos-grid a[data-bc-extras-photo]').first()).toHaveAttribute('data-bc-extras-photo-id', String(photo));

			await tabs.getByRole('link', { name: 'All Albums' }).click();
			await expect(page).toHaveURL(photosPage.url + 'albums/');
			await expect(page.getByRole('navigation', { name: 'Photos and albums' }).getByRole('link', { name: 'All Albums' })).toHaveAttribute('aria-current', 'page');
			await expect(page.locator('.bc-extras-albums')).toBeVisible();
		} finally {
			setExtrasModules({ photos_page: 0 });
			php('wp_delete_post( (int) $args, true ); return true;', photosPage.id);
		}
	});

	// Each style and width (release tier): the plugin's forum photos
	// (Buddy Classic Extras 1.1.0) in bbPress's reply form and in the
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
			await expect(form.locator('.bc-extras-forum-photos .bc-extras-uploader')).toHaveCount(1);
			await form.locator('.bc-extras-uploader input[type=file]').first().setInputFiles([photoFile('e2e-theme-forum.jpg')]);
			await expect(form.locator('.bc-extras-uploader__item.is-done')).toHaveCount(1);
			await form.locator('#bbp_reply_submit').click();
			const reply = () => php('$r = get_posts( array( "post_type" => bbp_get_reply_post_type(), "post_parent" => (int) $args[0], "author" => (int) $args[1], "fields" => "ids" ) ); return $r ? (int) $r[0] : 0;', [forum.topic.id, A.id]);
			await expect.poll(reply).toBeGreaterThan(0);
			const grid = page.locator('.bc-extras-forum-photos-grid [data-bc-extras-forum-post="' + reply() + '"] a[data-bc-extras-photo]');
			await expect(grid).toHaveCount(1);
			await expect(grid).toBeVisible();
			await grid.click();
			await expect(page.locator('.pswp')).toHaveClass(/bc-extras-pswp--open/);
			await expect(page.locator('.pswp .bc-extras-pswp__caption')).toHaveText('Forum photo ' + tag);
			await page.keyboard.press('Escape');
			await expect(page.getByRole('dialog', { name: 'Photo viewer' })).toHaveCount(0);
		} finally {
			deleteForum(forum.forum.id);
		}
	});

	test('homepage slideshow with a slide', async ({ page }) => {
		await page.goto('/');
		const slider = page.locator('.slides-container #fwslider');
		await expect(slider).toBeVisible();
		await expect(slider.locator('.slide img').first()).toBeAttached();
		await expect(slider).toContainText('E2E slide ' + tag);
		await expect(slider).toContainText('Slide subtitle ' + tag);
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
// tier only (@slow), in the first desktop project only (@once).
for (const state of STATES) {
	test.describe(`with ${state.name}`, { tag: ['@slow', '@once'] }, () => {
		test.beforeAll(() => {
			if (state.plugin === false) {
				wp('plugin', 'deactivate', 'buddy-classic-extras');
			} else {
				setExtrasModules({ ...ALL_ON, ...state.modules });
			}
		});
		test.afterAll(() => {
			if (state.plugin === false) {
				wp('plugin', 'activate', 'buddy-classic-extras');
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
				await expect(page.locator('#whats-new-pic, .bc-extras-uploader, .bc-extras-photo-tools')).toHaveCount(0);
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
				const assets = await page.evaluate(() => [...document.querySelectorAll('link[rel=stylesheet], script[src]')].map((e) => e.href || e.src).filter((u) => /buddy-classic-extras|\/extras\.css/.test(u)));
				expect(assets).toEqual([]);
			}
		});
	});
}
