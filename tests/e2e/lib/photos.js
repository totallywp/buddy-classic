// The photo tests of this suite check how Photos looks and works inside Buddy
// Classic. They ask the theme whether a plugin runs Photos, make their photos
// and albums through the pages a
// member uses, and read the answers from the page; of the plugin's own
// settings they set only which page shows everyone's photos.

import fs from 'node:fs';
import { expect } from '@playwright/test';
import { PHOTO, php } from './wp.js';

/** Whether any active plugin runs Photos (as the theme asks it). */
export const photosRun = () => php('return buddy_classic_extras_active( "photos" );');

/** The message of a photo test that skips itself. */
export const NO_PHOTOS = 'no active plugin runs Photos';

/** Sets the page that shows everyone's photos (0: none); the other settings stay. */
export const setPhotosPage = (id) => php('$s = get_option( "mediakit_bp_settings", array() ); update_option( "mediakit_bp_settings", array_merge( is_array( $s ) ? $s : array(), array( "photos_page" => (int) $args ) ) ); return true;', id);

/** The Photos tab slug (the plugin's setting, as the theme reads it; `photos` while nothing runs Photos). */
export const photosSlug = () => php('$slug = buddy_classic_extras_photos_slug(); return "" !== $slug ? $slug : "photos";');

/** The message of a privacy test that skips itself. */
export const NO_ALBUM_PRIVACY = 'the plugin that runs Photos offers no privacy choice for albums on this site';

/**
 * Whether the album form offers a privacy choice. The plugin that runs
 * Photos offers it only when an add-on adds levels, and else says that
 * everyone can see the album.
 *
 * @param {import('@playwright/test').Page} page      The owner's page.
 * @param {string}                          albumsUrl The albums page, ending in a slash.
 */
export async function albumPrivacyOffered(page, albumsUrl) {
	await page.goto(albumsUrl + '?album=new');
	await expect(page.getByLabel('Title (required)')).toBeVisible();
	return (await page.getByLabel('Who can see this album').count()) > 0;
}

/** The fixture photo under another name. */
export const photoFile = (name) => ({ name, mimeType: 'image/jpeg', buffer: fs.readFileSync(PHOTO) });

/** The id of an activity item (a locator of its <li>). */
export const activityId = async (item) => parseInt((await item.getAttribute('id')).replace('activity-', ''), 10);

/**
 * Posts `count` photos with a text through the post form of a page and
 * returns the activity id. On an album's page they go into the album.
 *
 * @param {import('@playwright/test').Page} page  The poster's page.
 * @param {string}                          url   A page with the post form.
 * @param {number}                          count How many photos.
 * @param {string}                          text  The post's text.
 */
export async function postPhotos(page, url, count, text) {
	await page.goto(url);
	const form = page.locator('#whats-new-form');
	await form.locator('#whats-new').click();
	await form.locator('.mediakit-bp-uploader input[type=file]').first().setInputFiles(Array.from({ length: count }, (_, i) => photoFile(`e2e-theme-seed-${i}.jpg`)));
	await expect(form.locator('.mediakit-bp-uploader__item.is-done')).toHaveCount(count);
	await form.locator('#whats-new').fill(text);
	const done = page.waitForResponse((r) => r.url().includes('admin-ajax.php') && (r.request().postData() || '').includes('action=post_update'));
	await form.locator('#aw-whats-new-submit').click();
	await done;
	const id = php('global $wpdb; return (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE content LIKE %s ORDER BY id DESC LIMIT 1", buddypress()->activity->table_name, "%" . $wpdb->esc_like( $args ) . "%" ) );', text);
	expect(id, 'the photo post is stored').toBeGreaterThan(0);
	return id;
}

/**
 * Makes an album with the form on a member's or group's albums page and
 * returns its id. Leaves the page on the album.
 *
 * @param {import('@playwright/test').Page} page      The owner's page.
 * @param {string}                          albumsUrl The albums page, ending in a slash.
 * @param {string}                          title     Title (unique).
 * @param {{privacy?: string, description?: string}} more  Value of the privacy choice, description.
 */
export async function createAlbum(page, albumsUrl, title, { privacy, description } = {}) {
	await page.goto(albumsUrl + '?album=new');
	await page.getByLabel('Title (required)').fill(title);
	if (description) {
		await page.getByLabel('Description').fill(description);
	}
	// Without MediaKit Pro an album is for everyone and there is nothing to choose.
	const choice = page.getByRole('combobox', { name: 'Who can see this album' });
	if (privacy && (privacy !== 'public' || (await choice.count()))) {
		await choice.selectOption(privacy);
	}
	await page.getByRole('button', { name: 'Create album' }).click();
	await expect(page.getByRole('heading', { name: title })).toBeVisible();
	return albumId(page, albumsUrl, title);
}

/** The id of the album with this title, from its card on the albums page. */
export async function albumId(page, albumsUrl, title) {
	await page.goto(albumsUrl);
	const card = page.locator('li[id^="mediakit-bp-album-card-"]', { hasText: title });
	await expect(card).toHaveCount(1);
	return parseInt((await card.getAttribute('id')).replace('mediakit-bp-album-card-', ''), 10);
}
