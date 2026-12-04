// Moving from BuddyBoss 3.x to Buddy Classic.
//
// 1. The WP-CLI migration and back-compat tests of both repos (composer test).
// 2. A real switch: with BuddyBoss 3.1.3 active and its settings and content
//    seeded the way it stored them, the administrator activates Buddy
//    Classic on the Themes screen, and the site shows the old settings and
//    content.

import { spawnSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { test, expect } from '../lib/fixtures.js';
import { THEME_DIR, WP_CLI, cookiesFor, php, wp } from '../lib/wp.js';
import { restoreState } from '../lib/state.js';
import { PHOTO } from '../lib/wp.js';

const PLUGIN_DIR = path.resolve(THEME_DIR, '../../plugins/buddy-classic-extras');

function composerTest(dir) {
	const run = spawnSync('composer', ['test'], { cwd: dir, env: { ...process.env, WP_CLI_BIN: WP_CLI }, encoding: 'utf8', timeout: 600000 });
	const out = run.stdout + run.stderr;
	console.log(out.split('\n').filter((l) => /passed|failed|FAIL/i.test(l)).join('\n'));
	return { status: run.status, out };
}

test('theme migration and back-compat tests (composer test)', async () => {
	const { status, out } = composerTest(THEME_DIR);
	expect(status, out).toBe(0);
	expect(out).not.toMatch(/FAIL/);
});

test('plugin migration and back-compat tests (composer test)', async () => {
	test.skip(!fs.existsSync(path.join(PLUGIN_DIR, 'composer.json')), 'Buddy Classic Extras repo not found next to the theme');
	const { status, out } = composerTest(PLUGIN_DIR);
	expect(status, out).toBe(0);
	expect(out).not.toMatch(/FAIL/);
});

test('switch from BuddyBoss 3.1.3 to Buddy Classic on the Themes screen, with Buddy Classic Extras already active', async ({ page, context, guard }) => {
	const OLD = 'buddyboss-3.1.3';
	test.skip(!php('return wp_get_theme( $args )->exists();', OLD), OLD + ' is not installed');

	// The old theme's own code runs in wp-admin while it is active; its PHP
	// notices are not Buddy Classic's: its files, the handles it enqueues
	// too early, the Toolbar style and jQuery it deregisters, and the
	// translations it loads too early.
	guard.allow(/themes\/buddyboss-3\.1\.3\//);
	guard.allow(/Scripts and styles should not be registered or enqueued until|<code>admin-bar<\/code>|"bp-admin-bar" was enqueued with dependencies|deregister the <code>jquery<\/code>|<code>buddypress<\/code> domain was triggered too early/);

	const LOGO = php('return get_template_directory_uri() . "/images/avatar-group.png";');
	const KEYS = ['boss_header_bg_color', 'buddy_classic_header_bg_color', 'boss_links_color', 'buddy_classic_links_color', `theme_mods_${OLD}`, 'buddy_classic_migration_log', 'bc_extras_migration_log', 'buddy_classic_db_version', 'bc_extras_db_version', 'buddy_classic_migrated_avatar_default'];
	const backup = php('$o = array(); foreach ( $args as $k ) { $m = new stdClass(); $v = get_option( $k, $m ); $o[ $k ] = $v === $m ? null : $v; } return $o;', KEYS);
	let seeded = {};

	try {
		// Seed what BuddyBoss 3.1.3 left: colours as options, logo and links
		// as theme mods, a slide of the old post type, a Wall post's meta.
		seeded = php(
			`require_once ABSPATH . 'wp-admin/includes/image.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			foreach ( array( 'buddy_classic_header_bg_color', 'buddy_classic_links_color' ) as $k ) { delete_option( $k ); }
			$mods = get_option( 'theme_mods_buddy-classic', array() );
			foreach ( array( 'buddy_classic_logo', 'buddy_classic_link_facebook' ) as $k ) { unset( $mods[ $k ] ); }
			update_option( 'theme_mods_buddy-classic', $mods );
			update_option( 'boss_header_bg_color', '#123456' );
			update_option( 'boss_links_color', '#654321' );
			update_option( 'theme_mods_' . $args['old'], array( 'buddyboss_logo' => $args['logo'], 'boss_link_facebook' => 'https://example.com/e2e-facebook' ) );
			register_post_type( 'buddyboss_slides' );
			$slide = wp_insert_post( array( 'post_type' => 'buddyboss_slides', 'post_status' => 'publish', 'post_title' => 'E2E Old BuddyBoss slide' ) );
			$tmp = wp_tempnam( 'e2e.jpg' ); copy( $args['photo'], $tmp );
			$att = media_handle_sideload( array( 'name' => 'e2e-old-slide.jpg', 'tmp_name' => $tmp ), $slide );
			set_post_thumbnail( $slide, $att );
			$act = bp_activity_add( array( 'user_id' => 1, 'component' => 'activity', 'type' => 'activity_update', 'content' => 'E2E Old wall post', 'item_id' => 1, 'secondary_item_id' => 0 ) );
			bp_activity_update_meta( $act, 'buddyboss_wall_action', 'aronprins wrote on the Wall (old)' );
			return array( 'slide' => $slide, 'attachment' => $att, 'activity' => $act );`,
			{ old: OLD, logo: LOGO, photo: PHOTO }
		);

		wp('theme', 'activate', OLD);
		await context.addCookies(cookiesFor(1));
		await page.goto('/wp-admin/themes.php');
		const card = page.locator('.theme[data-slug="buddy-classic"]');
		await card.hover();
		await card.locator('a.activate').click();
		await expect(page.locator('#message2, .notice-success, .updated').first()).toBeVisible();
		expect(php('return get_stylesheet();')).toBe('buddy-classic');

		// Settings carried over.
		expect(php('return get_option( "buddy_classic_header_bg_color" );')).toBe('#123456');
		expect(php('return get_theme_mod( "buddy_classic_logo" );')).toBe(LOGO);
		expect(php('return get_option( "boss_header_bg_color" );'), 'the old option is kept (copy, not move)').toBe('#123456');

		// Content carried over: the slide (plugin migration on the switch) and the Wall post's meta.
		expect(php('return get_post_type( (int) $args );', seeded.slide)).toBe('buddy_classic_slides');
		expect(php('return bp_activity_get_meta( (int) $args, "buddy_classic_wall_action" );', seeded.activity)).toBe('aronprins wrote on the Wall (old)');

		// And the site shows them.
		await page.goto('/');
		await expect(page.locator('.site-header').first()).toHaveCSS('background-color', 'rgb(18, 52, 86)');
		await expect(page.locator('#masthead #logo img, #mastlogo img, .site-header img').first()).toHaveAttribute('src', LOGO);
		await expect(page.locator('#footer-icons a.link-facebook')).toHaveAttribute('href', 'https://example.com/e2e-facebook');
		await expect(page.locator('#fwslider')).toContainText('Old BuddyBoss slide');
		await page.goto('/activity/');
		await expect(page.locator('#activity-' + seeded.activity)).toContainText('Old wall post');
	} finally {
		// Back to the state before: Buddy Classic active with its own settings.
		if (php('return get_stylesheet();') !== 'buddy-classic') {
			wp('theme', 'activate', 'buddy-classic');
		}
		php(
			`if ( ! empty( $args['seeded']['attachment'] ) ) { wp_delete_attachment( (int) $args['seeded']['attachment'], true ); }
			if ( ! empty( $args['seeded']['slide'] ) ) { wp_delete_post( (int) $args['seeded']['slide'], true ); }
			if ( ! empty( $args['seeded']['activity'] ) ) { bp_activity_delete( array( 'id' => (int) $args['seeded']['activity'] ) ); }
			foreach ( $args['backup'] as $k => $v ) { if ( null === $v ) { delete_option( $k ); } else { update_option( $k, $v ); } }
			return true;`,
			{ seeded, backup }
		);
		restoreState();
	}
});
