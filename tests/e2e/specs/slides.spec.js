// The slideshow while the theme runs Slides itself: no active Buddy Extras
// that still has them (up to 1.6.0). So Buddy Extras is deactivated for this
// file and activated again at the end, on the Plugins screen and with
// WP-CLI: the theme and an older plugin must never stop the site over a name
// both declare. The slideshow of the plugin is tested in extras.spec.js.
//
// @style and @phone as in the other specs (playwright.config.js): the looks
// in each style and at phone width, the admin screens and the switch once.

import { test, expect } from '../lib/fixtures.js';
import { PHOTO, cookiesFor, php, uniq, wp } from '../lib/wp.js';
import { createSlide, deletePosts, deleteSlide } from '../lib/data.js';
import { expectNoSideScroll } from '../lib/layout.js';

const ADMIN = 1;
const tag = uniq('s');
const pluginActive = () => php('return in_array( "buddy-extras/buddy-extras.php", (array) get_option( "active_plugins" ), true );');
const slideshowFiles = (page) => page.evaluate(() => [...document.querySelectorAll('link[rel=stylesheet], script[src]')].map((e) => e.href || e.src).filter((u) => /slides\.css|slider\.js/.test(u)).map((u) => new URL(u).pathname.replace(/^.*\/(themes|plugins)\//, '$1/')));
const THEME_FILES = ['themes/buddy-classic/css/slides.css', 'themes/buddy-classic/js/slider.js'];

let older;
let newer;
let shortcodePage;

test.beforeAll(() => {
	wp('plugin', 'deactivate', 'buddy-extras');
	// Whatever the owner chose; global teardown puts the theme mods back.
	php('set_theme_mod( "buddy_classic_slides", "1" ); return true;');
	older = createSlide(tag + 'older', PHOTO);
	newer = createSlide(tag + 'newer', PHOTO);
	// Not in the same second.
	php('wp_update_post( array( "ID" => (int) $args, "post_date" => wp_date( "Y-m-d H:i:s", time() - 1 ), "post_date_gmt" => gmdate( "Y-m-d H:i:s", time() - 1 ), "edit_date" => true ) ); return true;', older.id);
	shortcodePage = php(
		`$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'E2E slideshow page ' . $args, 'post_content' => "<p>E2E before the slideshow.</p>\\n\\n[buddy_extras_slides]" ) );
		return array( 'id' => (int) $id, 'url' => wp_make_link_relative( get_permalink( $id ) ) );`,
		tag
	);
});

test.afterAll(() => {
	if (!pluginActive()) {
		wp('plugin', 'activate', 'buddy-extras');
	}
	[older, newer].filter(Boolean).forEach(deleteSlide);
	if (shortcodePage) {
		deletePosts([shortcodePage.id]);
	}
});

/** The titles, in the order of the slideshow. */
const titles = (page) => page.locator('#fwslider .slide .title').allTextContents();

test('homepage: the theme\'s own slideshow, newest first, with working arrows', { tag: ['@style', '@phone'] }, async ({ page }) => {
	expect(php('return buddy_classic_slides_owner();')).toBe('theme');
	await page.goto('/');
	const slider = page.locator('.slides-container #fwslider');
	await expect(slider).toHaveCount(1);
	await expect(slider).toBeVisible();
	expect(await slideshowFiles(page)).toEqual(THEME_FILES);

	const order = await titles(page);
	expect(order[0]).toBe('E2E slide ' + tag + 'newer');
	expect(order.indexOf('E2E slide ' + tag + 'older')).toBe(1);

	// The first slide: image, title, text and button.
	const slides = slider.locator('.slide');
	await expect(slider.locator('.timers .timer')).toHaveCount(order.length);
	const first = slides.nth(0);
	await expect(first.locator('.title')).toHaveCSS('opacity', '1');
	await expect(first.locator('.title')).toBeVisible();
	await expect(first.locator('.description')).toHaveText('Slide subtitle ' + tag + 'newer');
	await expect(first.locator('.readmore a')).toHaveText('Learn more');
	await expect(first.locator('.readmore a')).toHaveAttribute('href', /\/members\/$/);
	const image = first.locator('img');
	expect(await image.evaluate((i) => i.complete && i.naturalWidth > 0), 'the image is loaded').toBe(true);
	const [i, s] = [await image.boundingBox(), await slider.boundingBox()];
	expect(Math.abs(i.width - s.width), 'the image fills the slideshow').toBeLessThanOrEqual(1);
	await expectNoSideScroll(page, 'homepage with the slideshow');

	// Next, and back again. (The arrows come in from the edge on hover.) Each
	// well within the 6 seconds after which the slideshow moves on by itself.
	await slider.hover();
	await slider.locator('.slideNext').click();
	await expect(slides.nth(0)).toBeHidden({ timeout: 3000 });
	await expect(slides.nth(1)).toBeVisible();
	await slider.locator('.slidePrev').click();
	await expect(slides.nth(1)).toBeHidden({ timeout: 3000 });
	await expect(slides.nth(0)).toBeVisible();
});

test('a page with the old shortcode shows the slideshow; a page without one loads none of it', { tag: ['@style', '@phone'] }, async ({ page }) => {
	await page.goto(shortcodePage.url);
	await expect(page.locator('.slides-container #fwslider')).toHaveCount(1);
	await expect(page.locator('#fwslider .slide').first().locator('.title')).toHaveText('E2E slide ' + tag + 'newer');
	await expect(page.locator('body')).not.toContainText('[buddy_extras_slides]');
	expect(await slideshowFiles(page)).toEqual(THEME_FILES);
	await expectNoSideScroll(page, 'page with the slideshow');

	await page.goto('/members/');
	await expect(page.locator('#fwslider')).toHaveCount(0);
	expect(await slideshowFiles(page)).toEqual([]);
});

test('admin: add a slide, edit it and move it to the trash', async ({ as, page }) => {
	const title = 'E2E slide by hand ' + tag;
	const admin = await as(ADMIN);
	let id = 0;
	try {
		await admin.goto('/wp-admin/edit.php?post_type=buddy_classic_slides');
		await expect(admin.locator('#adminmenu a[href="edit.php?post_type=buddy_classic_slides"]').first()).toBeVisible();
		await admin.locator('.page-title-action').first().click();
		await expect(admin.locator('.wrap h1')).toHaveText('Add New Slide');
		await admin.locator('#title').fill(title);
		await admin.getByLabel('What should the text below the title say?').fill('Text by hand');
		await admin.getByLabel('What should the button say?').fill('Go there');
		await admin.getByLabel('Enter the URL for the button.').fill('https://example.com/by-hand');
		// The featured image, from the library.
		await admin.locator('#set-post-thumbnail').click();
		const modal = admin.locator('.media-modal:visible');
		await modal.getByRole('tab', { name: 'Media Library' }).click();
		await modal.locator(`li.attachment[data-id="${newer.attachment}"]`).click();
		await modal.getByRole('button', { name: 'Set featured image' }).click();
		await expect(admin.locator('#postimagediv img')).toBeVisible();
		await admin.locator('#publish').click();
		await expect(admin.locator('#message')).toContainText('Slide published.');
		id = parseInt(await admin.locator('#post_ID').inputValue(), 10);
		expect(php('$i = (int) $args; return array( get_post_type( $i ), get_post_meta( $i, "_subtitle", true ), get_post_meta( $i, "_text", true ), get_post_meta( $i, "_url", true ), (int) get_post_thumbnail_id( $i ) );', id)).toEqual(['buddy_classic_slides', 'Text by hand', 'Go there', 'https://example.com/by-hand', newer.attachment]);

		await page.goto('/');
		const slide = page.locator('#fwslider .slide', { hasText: title });
		await expect(slide.locator('.description')).toHaveText('Text by hand');
		await expect(slide.locator('.readmore a')).toHaveAttribute('href', 'https://example.com/by-hand');

		// Edit: another text, and no button any more.
		await admin.getByLabel('What should the text below the title say?').fill('Another text');
		await admin.getByLabel('Enter the URL for the button.').fill('');
		await admin.locator('#publish').click();
		await expect(admin.locator('#message')).toContainText('Slide updated.');
		await page.goto('/');
		await expect(slide.locator('.description')).toHaveText('Another text');
		await expect(slide.locator('.readmore')).toHaveCount(0);

		await admin.locator('#delete-action a').click();
		await expect(admin).toHaveURL(/edit\.php\?post_type=buddy_classic_slides/);
		expect(php('return get_post_status( (int) $args );', id)).toBe('trash');
		await page.goto('/');
		await expect(page.locator('#fwslider')).toHaveCount(1);
		await expect(slide).toHaveCount(0);
	} finally {
		if (id) {
			deletePosts([id]);
		}
	}
});

test('Customizer: "Use slides" off and on again, in the preview and published', async ({ as, page }) => {
	const admin = await as(ADMIN);
	const open = async () => {
		await admin.goto('/wp-admin/customize.php?url=%2F&autofocus[section]=buddy_classic_slides_section');
		await admin.waitForFunction(() => window.wp && wp.customize && wp.customize.state && wp.customize.state('previewerAlive').get() && wp.customize.previewer.preview, null, { timeout: 60000 });
	};
	const publish = async () => {
		await admin.locator('#save').click();
		await admin.waitForFunction(() => wp.customize.state('saved').get() && !wp.customize.state('saving').get(), null, { timeout: 30000 });
	};
	const preview = () => admin.frameLocator('#customize-preview iframe').last().locator('#fwslider');
	const slidesMenu = admin.locator('#adminmenu a[href="edit.php?post_type=buddy_classic_slides"]').first();

	await open();
	await expect(preview()).toHaveCount(1);
	await admin.getByLabel('Use slides').uncheck();
	await expect(preview()).toHaveCount(0);
	await publish();
	await page.goto('/');
	await expect(page.locator('#fwslider')).toHaveCount(0);
	expect(await slideshowFiles(page)).toEqual([]);
	await admin.goto('/wp-admin/');
	await expect(slidesMenu).toHaveCount(0);
	// Switched off is not deleted.
	expect(php('return get_post_status( (int) $args );', newer.id)).toBe('publish');

	await open();
	await expect(preview()).toHaveCount(0);
	await admin.getByLabel('Use slides').check();
	await expect(preview()).toHaveCount(1);
	await publish();
	await page.goto('/');
	await expect(page.locator('#fwslider')).toHaveCount(1);
	await admin.goto('/wp-admin/');
	await expect(slidesMenu).toBeVisible();
});

// Last: it ends the state the tests above need.
test('activating Buddy Extras, on the Plugins screen and with WP-CLI, beside the theme\'s slideshow', async ({ context, page }) => {
	await context.addCookies(cookiesFor(ADMIN));
	// Straight after a page of the theme's own slideshow, as an owner would.
	await page.goto('/');
	await expect(page.locator('#fwslider')).toHaveCount(1);
	await page.goto('/wp-admin/plugins.php');
	await page.locator('#activate-buddy-extras').click();
	await expect(page.locator('#message')).toContainText('Plugin activated.');
	expect(pluginActive()).toBe(true);

	const owner = php('return array( buddy_classic_slides_owner(), function_exists( "buddy_extras_slides_init" ) );');
	expect(owner[0], 'one owner: the plugin while it has Slides').toBe(owner[1] ? 'plugin' : 'theme');
	await page.goto('/');
	await expect(page.locator('#fwslider')).toHaveCount(1);
	await expect(page.locator('#fwslider')).toContainText('E2E slide ' + tag + 'newer');
	await page.goto('/wp-admin/');
	await expect(page.locator('#adminmenu a[href="edit.php?post_type=buddy_classic_slides"]').first()).toBeVisible();

	wp('plugin', 'deactivate', 'buddy-extras');
	await page.goto('/');
	await expect(page.locator('#fwslider')).toHaveCount(1);
	expect(await slideshowFiles(page)).toEqual(THEME_FILES);
	// With WP-CLI (the test bridge does not activate plugins, see lib/bridge.php).
	expect(wp('plugin', 'activate', 'buddy-extras')).toContain('Success');
	await page.goto('/');
	await expect(page.locator('#fwslider')).toHaveCount(1);
});
