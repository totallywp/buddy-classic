// The admin side, as the administrator (user 1): the Customizer, widgets,
// menus, Appearance > Buddy Classic and the notice that recommends Buddy
// Classic Extras. (Saving the plugin's settings page is tested by the
// plugin's own suite, settings.spec.js.)

import { spawnSync } from 'node:child_process';
import path from 'node:path';
import { test, expect } from '../lib/fixtures.js';
import { THEME_DIR, WP_CLI, cookiesFor, createMembers, deleteUsers, php, wp } from '../lib/wp.js';
import { createGroup } from '../lib/data.js';

const ADMIN = 1;

test.use({ storageState: { cookies: [], origins: [] } });
test.beforeEach(async ({ context }) => {
	await context.addCookies(cookiesFor(ADMIN));
});

// Opens the Customizer at a section and waits until the preview is ready.
async function openCustomizer(page, section, url = '/') {
	await page.goto(`/wp-admin/customize.php?url=${encodeURIComponent(url)}&autofocus[section]=${section}`);
	await page.waitForFunction(() => window.wp && wp.customize && wp.customize.state && wp.customize.state('previewerAlive').get() && wp.customize.previewer.preview, null, { timeout: 60000 });
	await expect(page.locator(`#sub-accordion-section-${section}`)).toBeVisible();
}

async function publish(page) {
	await page.locator('#save').click();
	await page.waitForFunction(() => wp.customize.state('saved').get() && !wp.customize.state('saving').get(), null, { timeout: 30000 });
}

async function previewBodyClass(page) {
	const frame = page.frameLocator('#customize-preview iframe').last();
	return frame.locator('body').getAttribute('class');
}

test('Customizer: every Buddy Classic setting, live and published, in both styles', async () => {
	// tests/visual/customizer.mjs sets every setting the way the controls do
	// (wp.customize) and checks the preview and the front end. It needs a
	// group with user 1 as admin.
	const group = php('return (bool) groups_get_id( "test-group" );') ? null : createGroup(ADMIN, 'customizer');
	const run = spawnSync(process.execPath, [path.join(THEME_DIR, 'tests/visual/customizer.mjs')], {
		cwd: THEME_DIR,
		env: { ...process.env, WP_CLI_BIN: WP_CLI, ...(group ? { GROUP: group.url } : {}) },
		encoding: 'utf8',
		timeout: 600000,
	});
	if (group) {
		php('groups_delete_group( (int) $args ); return true;', group.id);
	}
	console.log(run.stdout.trim().split('\n').slice(-3).join('\n'));
	expect(run.status, run.stdout + run.stderr).toBe(0);
	expect(run.stdout).toMatch(/ 0 failures/);
});

test('Customizer: switch the style with its control and publish', async ({ page }) => {
	await openCustomizer(page, 'buddy_classic_style_section');
	await page.locator('#sub-accordion-section-buddy_classic_style_section label', { hasText: 'Classic (3.0)' }).click();
	await expect.poll(() => previewBodyClass(page), { timeout: 30000 }).toMatch(/buddy-classic-style-classic-306/);
	await publish(page);
	expect(php('return get_theme_mod( "buddy_classic_style" );')).toBe('classic-306');

	const front = await page.context().newPage();
	await front.goto('/');
	await expect(front.locator('body')).toHaveClass(/buddy-classic-style-classic-306/);

	await page.locator('#sub-accordion-section-buddy_classic_style_section label', { hasText: /^\s*Default\s*$/ }).click();
	await expect.poll(() => previewBodyClass(page), { timeout: 30000 }).toMatch(/buddy-classic-style-default/);
	await publish(page);
	await front.reload();
	await expect(front.locator('body')).toHaveClass(/buddy-classic-style-default/);
	php('remove_theme_mod( "buddy_classic_style" ); return true;');
});

test('Customizer: default member avatar with its control and publish', async ({ page }) => {
	const [m] = createMembers(1, 'e2ea');
	try {
		await openCustomizer(page, 'buddy_classic_avatars_section', '/members/');
		await page.locator('#customize-control-buddy_classic_member_avatar label', { hasText: 'Buddy Classic silhouette' }).click();
		await publish(page);
		const front = await page.context().newPage();
		await front.goto(m.url + '/');
		await expect(front.locator('#item-header-avatar img').first()).toHaveAttribute('src', /\/images\/avatar-member\.png/);

		await page.locator('#customize-control-buddy_classic_member_avatar label', { hasText: 'BuddyPress default' }).click();
		await publish(page);
		await front.reload();
		await expect(front.locator('#item-header-avatar img').first()).not.toHaveAttribute('src', /\/images\/avatar-member\.png/);
	} finally {
		php('remove_theme_mod( "buddy_classic_member_avatar" ); return true;');
		deleteUsers([m.id]);
	}
});

test('widgets screen shows the theme\'s widget areas', async ({ page }) => {
	await page.goto('/wp-admin/widgets.php');
	const guide = page.locator('.edit-widgets-welcome-guide, .components-guide');
	if (await guide.first().isVisible().catch(() => false)) {
		await page.keyboard.press('Escape');
	}
	for (const name of ['Page → Right Sidebar (default)', 'Footer #1']) {
		await expect(page.getByText(name, { exact: false }).first()).toBeVisible({ timeout: 30000 });
	}
});

test('menus: create a primary menu and see it on the site', async ({ page }) => {
	const name = 'E2E menu ' + Date.now();
	const { locations, last } = php('global $wpdb; return array( "locations" => get_theme_mod( "nav_menu_locations", array() ), "last" => (int) $wpdb->get_var( "SELECT MAX(ID) FROM $wpdb->posts" ) );');
	try {
		await page.goto('/wp-admin/nav-menus.php?action=edit&menu=0');
		await page.locator('#menu-name').fill(name);
		await page.locator('#locations-primary-menu').check();
		await page.locator('input.menu-save:visible').first().click();
		await expect(page).toHaveURL(/[?&]menu=\d+/);

		// Add the Sample Page.
		// nav-menus.js opens the first section after load; check its class only
		// then, or a click meant to open it closes it again.
		const box = page.locator('#posttype-page');
		const section = page.locator('#add-post-type-page');
		await page.waitForLoadState('load');
		if (!(await section.evaluate((el) => el.classList.contains('open')))) {
			await section.locator('.accordion-section-title').click();
		}
		await expect(box).toBeVisible();
		await box.locator('label', { hasText: 'Sample Page' }).first().locator('input').check();
		await box.locator('.submit-add-to-menu').click();
		await expect(page.locator('#menu-to-edit li', { hasText: 'Sample Page' })).toBeVisible();
		// Core scrolls the page when a field or button near the bottom of the
		// window gets the focus (the end of nav-menu.js). On a page of a certain
		// height that moves Save Menu away between mouse down and mouse up, and
		// nothing is clicked. At the end of the page there is nothing to scroll.
		await page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight));
		await Promise.all([page.waitForNavigation(), page.locator('input.menu-save:visible').first().click()]);

		const menuId = php('$m = wp_get_nav_menu_object( $args ); return $m ? $m->term_id : 0;', name);
		expect(menuId).toBeGreaterThan(0);
		expect(php('return wp_list_pluck( wp_get_nav_menu_items( (int) $args ), "title" );', menuId)).toContain('Sample Page');
		expect(php('return (int) ( get_nav_menu_locations()["primary-menu"] ?? 0 );')).toBe(menuId);
		const front = await page.context().newPage();
		await front.goto('/');
		await expect(front.locator('#site-navigation, .main-navigation').first().locator('a', { hasText: 'Sample Page' }).first()).toBeAttached();
	} finally {
		// Also after a failure half-way: the menu, its place, and the item that
		// was added but not saved (a draft, which belongs to no menu yet).
		php(
			`$m = wp_get_nav_menu_object( $args['name'] ); if ( $m ) { wp_delete_nav_menu( $m->term_id ); }
			set_theme_mod( 'nav_menu_locations', $args['locations'] );
			foreach ( get_posts( array( 'post_type' => 'nav_menu_item', 'post_status' => 'draft', 'numberposts' => 20, 'fields' => 'ids' ) ) as $id ) { if ( $args['last'] > 0 && $id > $args['last'] ) { wp_delete_post( $id, true ); } }
			return true;`,
			{ name, locations, last }
		);
	}
});

test('Appearance > Buddy Classic: header, tiles into the Customizer, Extras state and Updates', async ({ page }) => {
	await page.goto('/wp-admin/themes.php?page=buddy_classic_settings_menu');
	await expect(page.locator('.wrap h1')).toHaveText('Buddy Classic');
	await expect(page.locator('.buddy-classic-admin-badge')).toContainText(php('return BUDDY_CLASSIC_VERSION;'));
	await expect(page.locator('.buddy-classic-admin-description')).toContainText('Not affiliated with or endorsed by BuddyBoss');
	await expect(page.locator('.wp-header-end')).toHaveCount(1);
	await expect(page.getByRole('link', { name: 'Open the Customizer' })).toHaveAttribute('href', /autofocus%5Bpanel%5D=buddy_classic|autofocus\[panel\]=buddy_classic/);
	const tiles = page.locator('a.buddy-classic-admin-tile');
	await expect(tiles).toHaveCount(11);
	const styles = php('return buddy_classic_styles();');
	const style = php('return buddy_classic_get_style();');
	await expect(tiles.first()).toContainText('Current: ' + styles[style]);
	await expect(tiles.first()).toHaveAttribute('href', /buddy_classic_style_section/);
	// The plugin is active in the site's normal state.
	await expect(page.locator('.buddy-classic-admin-features li')).toHaveCount(Object.keys(php('return communitykit_modules();')).length);
	await expect(page.getByRole('link', { name: 'Open CommunityKit settings' })).toHaveAttribute('href', /page=communitykit/);
	await expect(page.locator('#buddy-classic-updates .buddy-classic-admin-status').first()).toBeVisible();
	await expect(page.locator('#buddy-classic-updates a.button', { hasText: 'Check for updates now' })).toHaveAttribute('href', /action=buddy_classic_check_updates.*_wpnonce=/);
	// Documentation opens the user guide on totallywp.com; problems and releases stay on GitHub.
	const docs = page.getByRole('link', { name: /^Documentation/ });
	await expect(docs).toHaveCount(2);
	for (const link of await docs.all()) {
		await expect(link).toHaveAttribute('href', 'https://totallywp.com/docs/product/buddy-classic/');
	}
	for (const link of await page.getByRole('link', { name: /^Report a problem/ }).all()) {
		await expect(link).toHaveAttribute('href', 'https://github.com/totallywp/buddy-classic/issues');
	}
	await expect(page.getByRole('link', { name: /^Releases and release notes/ })).toHaveAttribute('href', 'https://github.com/totallywp/buddy-classic/releases');
});

test('Updates: once the cached answer is gone, the card shows the last release found and when, without asking GitHub', async ({ page }) => {
	const saved = php('return array( get_site_transient( Buddy_Classic_Updater::CACHE ), get_option( Buddy_Classic_Updater::LAST_RELEASE_OPTION, null ) );');
	try {
		php('delete_site_transient( Buddy_Classic_Updater::CACHE ); update_option( Buddy_Classic_Updater::LAST_RELEASE_OPTION, array( "version" => "7.7.7", "published" => "2026-12-01", "checked" => time() - HOUR_IN_SECONDS * 8, "base" => Buddy_Classic_Updater::base_url() ), false ); return true;');
		let asked = false;
		page.on('request', (request) => {
			if (request.url().includes('github.com')) {
				asked = true;
			}
		});
		await page.goto('/wp-admin/themes.php?page=buddy_classic_settings_menu');
		const card = page.locator('#buddy-classic-updates');
		await expect(card).not.toContainText('Not checked yet');
		await expect(card.locator('dl')).toContainText('Latest release');
		await expect(card.locator('dl')).toContainText('7.7.7');
		await expect(card.locator('dl')).toContainText('Last checked');
		await expect(card.locator('dl')).toContainText('8 hours ago');
		expect(asked).toBe(false);
		// The page read the option; it did not fetch (which would cache again).
		expect(php('return get_site_transient( Buddy_Classic_Updater::CACHE );')).toBe(false);
		// Not autoloaded.
		expect(php('global $wpdb; return $wpdb->get_var( $wpdb->prepare( "SELECT autoload FROM {$wpdb->options} WHERE option_name = %s", Buddy_Classic_Updater::LAST_RELEASE_OPTION ) );')).toMatch(/^(no|off)$/);
	} finally {
		php('if ( $args[0] ) { set_site_transient( Buddy_Classic_Updater::CACHE, $args[0], Buddy_Classic_Updater::CACHE_TTL ); } else { delete_site_transient( Buddy_Classic_Updater::CACHE ); } if ( null === $args[1] ) { delete_option( Buddy_Classic_Updater::LAST_RELEASE_OPTION ); } else { update_option( Buddy_Classic_Updater::LAST_RELEASE_OPTION, $args[1], false ); } return true;', saved);
	}
});

test('the CommunityKit notice shows only while the plugin is missing', async ({ page }) => {
	const notice = page.locator('.buddy-classic-extras-notice');
	php('delete_user_meta( 1, "buddy_classic_extras_notice_dismissed" ); return true;');
	for (const screen of ['/wp-admin/', '/wp-admin/themes.php', '/wp-admin/plugins.php']) {
		await page.goto(screen);
		await expect(notice, screen + ' with the plugin active').toHaveCount(0);
	}

	wp('plugin', 'deactivate', 'communitykit-for-buddypress');
	try {
		for (const screen of ['/wp-admin/', '/wp-admin/themes.php', '/wp-admin/plugins.php']) {
			await page.goto(screen);
			await expect(notice, screen + ' without the plugin').toBeVisible();
		}
		await page.goto('/wp-admin/options-general.php');
		await expect(notice, 'not on other screens').toHaveCount(0);

		// The overview page says the plugin is installed but not active.
		await page.goto('/wp-admin/themes.php?page=buddy_classic_settings_menu');
		const card = page.locator('.buddy-classic-admin-card', { hasText: 'CommunityKit and Slideshow' });
		await expect(card).toContainText('installed but not active');
		await expect(card.locator('a.button-primary[href*="action=activate"]')).toBeVisible();
		await expect(card.getByRole('link', { name: 'Go to Plugins' })).toBeVisible();

		// Dismiss: gone for this user.
		await page.goto('/wp-admin/');
		await notice.locator('a', { hasText: 'Dismiss' }).click();
		await expect(notice).toHaveCount(0);
		await page.goto('/wp-admin/themes.php');
		await expect(notice).toHaveCount(0);
		php('delete_user_meta( 1, "buddy_classic_extras_notice_dismissed" ); return true;');

		// The notice's own link activates the plugin.
		await page.goto('/wp-admin/plugins.php');
		await notice.locator('a[href*="action=activate"]').click();
		await expect(page.locator('#message, .notice-success, .updated').first()).toBeVisible();
		expect(php('return in_array( "communitykit-for-buddypress/communitykit-for-buddypress.php", (array) get_option( "active_plugins" ), true );')).toBe(true);
		await page.goto('/wp-admin/');
		await expect(notice).toHaveCount(0);
	} finally {
		php('delete_user_meta( 1, "buddy_classic_extras_notice_dismissed" ); return true;');
		if (!php('return in_array( "communitykit-for-buddypress/communitykit-for-buddypress.php", (array) get_option( "active_plugins" ), true );')) {
			wp('plugin', 'activate', 'communitykit-for-buddypress');
		}
	}
});
