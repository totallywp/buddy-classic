// The admin side, as the administrator (user 1): the Customizer, widgets,
// menus, the Buddy Classic Extras settings page and the notice that
// recommends the plugin.

import { spawnSync } from 'node:child_process';
import path from 'node:path';
import { test, expect } from '../lib/fixtures.js';
import { THEME_DIR, WP_CLI, cookiesFor, createMembers, deleteUsers, php, setExtrasModules, wp } from '../lib/wp.js';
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
	await page.goto('/wp-admin/nav-menus.php?action=edit&menu=0');
	await page.locator('#menu-name').fill(name);
	await page.locator('#locations-primary-menu').check();
	await page.locator('input.menu-save:visible').first().click();
	await expect(page).toHaveURL(/[?&]menu=\d+/);

	// Add the Sample Page.
	const box = page.locator('#posttype-page');
	if (!(await box.isVisible())) {
		await page.locator('#add-post-type-page .accordion-section-title').click();
	}
	await box.locator('label', { hasText: 'Sample Page' }).first().locator('input').check();
	await box.locator('.submit-add-to-menu').click();
	await expect(page.locator('#menu-to-edit li', { hasText: 'Sample Page' })).toBeVisible();
	await Promise.all([page.waitForNavigation(), page.locator('input.menu-save:visible').first().click()]);

	const menuId = php('$m = wp_get_nav_menu_object( $args ); return $m ? $m->term_id : 0;', name);
	expect(menuId).toBeGreaterThan(0);
	expect(php('return wp_list_pluck( wp_get_nav_menu_items( (int) $args ), "title" );', menuId)).toContain('Sample Page');
	expect(php('return (int) ( get_nav_menu_locations()["primary-menu"] ?? 0 );')).toBe(menuId);
	try {
		const front = await page.context().newPage();
		await front.goto('/');
		await expect(front.locator('#site-navigation, .main-navigation').first().locator('a', { hasText: 'Sample Page' }).first()).toBeAttached();
	} finally {
		php('wp_delete_nav_menu( (int) $args ); $l = get_theme_mod( "nav_menu_locations", array() ); unset( $l["primary-menu"] ); set_theme_mod( "nav_menu_locations", $l ); return true;', menuId);
	}
});

test('Buddy Classic Extras settings page saves the modules', async ({ page }) => {
	setExtrasModules({ wall: true, photos: true, slides: true });
	await page.goto('/wp-admin/options-general.php?page=buddy-classic-extras');
	await expect(page.locator('#bc-extras-slides')).toBeChecked();
	await page.locator('#bc-extras-slides').uncheck();
	await page.locator('#submit').click();
	await expect(page.locator('#setting-error-settings_updated, .notice-success, .updated').first()).toBeVisible();
	expect(php('return get_option( "bc_extras_settings" )["slides"];')).toBe(false);
	await expect(page.locator('#bc-extras-slides')).not.toBeChecked();
	await page.locator('#bc-extras-slides').check();
	await page.locator('#submit').click();
	expect(php('return get_option( "bc_extras_settings" )["slides"];')).toBe(true);
});

test('the Buddy Classic Extras notice shows only while the plugin is missing', async ({ page }) => {
	const notice = page.locator('.buddy-classic-extras-notice');
	php('delete_user_meta( 1, "buddy_classic_extras_notice_dismissed" ); return true;');
	for (const screen of ['/wp-admin/', '/wp-admin/themes.php', '/wp-admin/plugins.php']) {
		await page.goto(screen);
		await expect(notice, screen + ' with the plugin active').toHaveCount(0);
	}

	wp('plugin', 'deactivate', 'buddy-classic-extras');
	try {
		for (const screen of ['/wp-admin/', '/wp-admin/themes.php', '/wp-admin/plugins.php']) {
			await page.goto(screen);
			await expect(notice, screen + ' without the plugin').toBeVisible();
		}
		await page.goto('/wp-admin/options-general.php');
		await expect(notice, 'not on other screens').toHaveCount(0);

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
		expect(php('return in_array( "buddy-classic-extras/buddy-classic-extras.php", (array) get_option( "active_plugins" ), true );')).toBe(true);
		await page.goto('/wp-admin/');
		await expect(notice).toHaveCount(0);
	} finally {
		php('delete_user_meta( 1, "buddy_classic_extras_notice_dismissed" ); return true;');
		if (!php('return in_array( "buddy-classic-extras/buddy-classic-extras.php", (array) get_option( "active_plugins" ), true );')) {
			wp('plugin', 'activate', 'buddy-classic-extras');
		}
	}
});
