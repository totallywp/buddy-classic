// Moving from BuddyBoss 3.x and 4.x to Buddy Classic.
//
// 1. The WP-CLI migration and back-compat tests of both repos (composer test).
// 2. Real switches: with BuddyBoss 3.1.3 or 4.3.4 active and its settings and
//    content seeded the way it stored them, the administrator activates
//    Buddy Classic on the Themes screen, and the site shows the old settings
//    and content.
// 3. A BuddyBoss 4.x child theme, pointed at Buddy Classic, activated on the
//    Themes screen: its settings carry over and its functions.php, styles and
//    scripts work (a temporary theme the test creates and deletes).
//
// While an old theme is active its own code runs, and it is not clean on
// current PHP, WordPress and BuddyPress. The tests allow PHP messages from
// that theme's own files only (by path), plus the few messages it causes in
// core files, listed by their text; anything from Buddy Classic still fails.

import { spawnSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { test, expect } from '../lib/fixtures.js';
import { THEME_DIR, WP_CLI, cookiesFor, php, uniq, wp } from '../lib/wp.js';
import { restoreState } from '../lib/state.js';
import { expectSite } from '../lib/site-watch.js';
import { PHOTO } from '../lib/wp.js';
import { photosRun } from '../lib/photos.js';

const PLUGIN_DIR = path.resolve(THEME_DIR, '../../plugins/buddy-extras');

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
	test.skip(!fs.existsSync(path.join(PLUGIN_DIR, 'composer.json')), 'Buddy Extras repo not found next to the theme');
	const { status, out } = composerTest(PLUGIN_DIR);
	expect(status, out).toBe(0);
	expect(out).not.toMatch(/FAIL/);
});

test('switch from BuddyBoss 3.1.3 to Buddy Classic on the Themes screen, with Buddy Extras already active', async ({ page, context, guard }) => {
	const OLD = 'buddyboss-3.1.3';
	test.skip(!php('return wp_get_theme( $args )->exists();', OLD), OLD + ' is not installed');

	// The old theme's own code runs in wp-admin while it is active; its PHP
	// notices are not Buddy Classic's: its files, the handles it enqueues
	// too early, the Toolbar style and jQuery it deregisters, and the
	// translations it loads too early.
	// Its own files, by path (e.g. replace_howdy() reading the Toolbar's
	// my-account node without checking it), but never a fatal error.
	guard.allow(/^(?!.*Fatal).*themes\/buddyboss-3\.1\.3\//);
	guard.allow(/Scripts and styles should not be registered or enqueued until|<code>admin-bar<\/code>|"bp-admin-bar" was enqueued with dependencies|deregister the <code>jquery<\/code>|<code>buddypress<\/code> domain was triggered too early/);

	const LOGO = php('return get_template_directory_uri() . "/images/avatar-group.png";');
	const KEYS = ['boss_header_bg_color', 'buddy_classic_header_bg_color', 'boss_links_color', 'buddy_classic_links_color', `theme_mods_${OLD}`, 'buddy_classic_migration_log', 'bc_extras_migration_log', 'buddy_classic_db_version', 'bc_extras_db_version', 'buddy_classic_migrated_avatar_default', 'buddy_classic_migrated_slide_ids', 'buddy_classic_slides_owned'];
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

		// Content carried over: the slide (by whoever runs Slides) and the Wall post's meta.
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

// What BuddyBoss 4.3.4 seeds, and the marker the sweep in lib/data.js looks for.
const BB4_CSS = '.site-header { outline: 3px solid rgb(1, 2, 3); } /* e2e-bb4 */';

// The Additional CSS of a stylesheet ('' for none), to put back afterwards.
// Looked up by post name: the theme mod that points at the post is restored
// separately (restoreState), so it may point at an older post or at none.
const CSS_POSTS = `get_posts( array( 'post_type' => 'custom_css', 'post_status' => 'any', 'name' => sanitize_title( $args['slug'] ), 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC' ) )`;
const customCss = (slug) => php(`$p = ${CSS_POSTS}; return $p ? $p[0]->post_content : '';`, { slug });
const putCustomCss = (slug, css) =>
	php(
		`foreach ( ${CSS_POSTS} as $p ) { wp_delete_post( $p->ID, true ); }
		if ( '' !== $args['css'] ) {
			$id = wp_insert_post( array( 'post_type' => 'custom_css', 'post_status' => 'publish', 'post_title' => $args['slug'], 'post_name' => sanitize_title( $args['slug'] ), 'post_content' => $args['css'] ) );
			if ( get_stylesheet() === $args['slug'] ) { set_theme_mod( 'custom_css_post_id', $id ); }
		}
		return true;`,
		{ slug, css }
	);

test('switch from BuddyBoss 4.3.4 to Buddy Classic on the Themes screen, with Buddy Extras already active', async ({ page, context, guard }) => {
	const OLD = 'buddyboss-4.3.4';
	test.skip(!php('return wp_get_theme( $args )->exists();', OLD), OLD + ' is not installed');

	// BuddyBoss 4.3.4's own files, and what it triggers in core: it loads
	// its translations and enqueues on the Toolbar too early.
	guard.allow(/^(?!.*Fatal).*themes\/buddyboss-4\.3\.4\//);
	guard.allow(/Scripts and styles should not be registered or enqueued until|<code>admin-bar<\/code>|"bp-admin-bar" was enqueued with dependencies|deregister the <code>jquery<\/code>|<code>(buddypress|buddyboss)<\/code> domain was triggered too early/);

	const LOGO = php('return get_template_directory_uri() . "/images/avatar-group.png";');
	const KEYS = ['boss_header_bg_color', 'buddy_classic_header_bg_color', `theme_mods_${OLD}`, 'buddy_classic_migration_log', 'bc_extras_migration_log', 'buddy_classic_db_version', 'bc_extras_db_version', 'buddy_classic_migrated_avatar_default', 'buddy_classic_migrated_slide_ids', 'buddy_classic_slides_owned'];
	const backup = php('$o = array(); foreach ( $args as $k ) { $m = new stdClass(); $v = get_option( $k, $m ); $o[ $k ] = $v === $m ? null : $v; } return $o;', KEYS);
	const cssBefore = customCss('buddy-classic');

	try {
		// BuddyBoss 4.x stores the logo as a root-relative URL, and adds its
		// Custom CSS, slider shortcode and featured image size.
		php(
			`delete_option( 'buddy_classic_header_bg_color' );
			$mods = get_option( 'theme_mods_buddy-classic', array() );
			foreach ( array( 'buddy_classic_logo', 'buddy_classic_link_facebook' ) as $k ) { unset( $mods[ $k ] ); }
			update_option( 'theme_mods_buddy-classic', $mods );
			update_option( 'boss_header_bg_color', '#123456' );
			update_option( 'theme_mods_' . $args['old'], array(
				'buddyboss_logo'                     => wp_make_link_relative( $args['logo'] ),
				'boss_link_facebook'                 => 'https://example.com/e2e-facebook-4x',
				'buddyboss_custom_css'               => $args['css'],
				'buddyboss_slider_shortcode'         => '[caption width="300"]E2E slider[/caption]',
				'buddyboss_post_featured_image_size' => 'medium',
			) );
			return true;`,
			{ old: OLD, logo: LOGO, css: BB4_CSS }
		);

		wp('theme', 'activate', OLD);
		await context.addCookies(cookiesFor(1));
		await page.goto('/wp-admin/themes.php');
		const card = page.locator('.theme[data-slug="buddy-classic"]');
		await card.hover();
		await card.locator('a.activate').click();
		await expect(page.locator('#message2, .notice-success, .updated').first()).toBeVisible();
		expect(php('return get_stylesheet();')).toBe('buddy-classic');

		// Settings carried over: the same options as 3.x, the logo made
		// absolute, the Custom CSS in Additional CSS, the rest reported.
		expect(php('return get_option( "buddy_classic_header_bg_color" );')).toBe('#123456');
		expect(php('return get_theme_mod( "buddy_classic_logo" );')).toBe(LOGO);
		expect(customCss('buddy-classic')).toContain(BB4_CSS);
		const log = php('$l = get_option( "buddy_classic_migration_log" ); return array_values( wp_list_pluck( wp_list_filter( $l["changes"], array( "result" => "appended" ) ), "from" ) );');
		expect(log).toEqual([`${OLD}:buddyboss_custom_css`]);
		const none = php('$r = ( new Buddy_Classic_Migration( true ) )->run(); return array_values( wp_list_pluck( wp_list_filter( $r, array( "result" => "no equivalent" ) ), "from" ) );');
		expect(none).toEqual(expect.arrayContaining([`${OLD}:buddyboss_slider_shortcode`, `${OLD}:buddyboss_post_featured_image_size`]));
		expect(php('$m = get_theme_mods(); return isset( $m["buddyboss_custom_css"] ) || isset( $m["buddyboss_slider_shortcode"] );')).toBe(false);

		// And the site shows them.
		await page.goto('/');
		await expect(page.locator('.site-header').first()).toHaveCSS('background-color', 'rgb(18, 52, 86)');
		await expect(page.locator('.site-header').first()).toHaveCSS('outline-color', 'rgb(1, 2, 3)');
		await expect(page.locator('#masthead #logo img, #mastlogo img, .site-header img').first()).toHaveAttribute('src', LOGO);
		await expect(page.locator('#footer-icons a.link-facebook')).toHaveAttribute('href', 'https://example.com/e2e-facebook-4x');

		// A rerun adds nothing.
		php('( new Buddy_Classic_Migration() )->run(); return true;');
		expect(customCss('buddy-classic').split(BB4_CSS).length - 1).toBe(1);
	} finally {
		if (php('return get_stylesheet();') !== 'buddy-classic') {
			wp('theme', 'activate', 'buddy-classic');
		}
		php('foreach ( $args as $k => $v ) { if ( null === $v ) { delete_option( $k ); } else { update_option( $k, $v ); } } return true;', backup);
		restoreState();
		putCustomCss('buddy-classic', cssBefore);
	}
});

// A child theme written for BuddyBoss 4.x, with `Template:` changed to
// buddy-classic: what the owner of a 4.x site with a child theme does.
test('a BuddyBoss 4.x child theme runs on Buddy Classic and keeps its settings', async ({ page, context, guard }) => {
	const CHILD = uniq('e2e-bb4-child-');
	// The child theme calls the old names on purpose: their deprecation notices are expected.
	guard.allow(/(Function|Hook) buddyboss_[a-z_]+ is <strong>deprecated<\/strong>/);

	const LOGO = php('return get_template_directory_uri() . "/images/avatar-group.png";');
	const CSS = '#e2e-bb4-before-header { outline: 2px solid rgb(4, 5, 6); }';
	const cssBefore = customCss('buddy-classic');
	const files = {
		'style.css': '/*\nTheme Name: E2E BuddyBoss 4.x child\nTemplate: buddy-classic\nVersion: 4.3.4\n*/\n',
		'functions.php': `<?php
// As BuddyBoss 4.x's child themes do: styles and scripts after the parent's, on its handles.
function e2e_bb4_child_scripts_styles() {
	wp_enqueue_style( 'buddyboss-child-custom', get_stylesheet_directory_uri() . '/css/custom.css', array( 'buddyboss-wp-frontend' ) );
	wp_enqueue_script( 'buddyboss-child-js', get_stylesheet_directory_uri() . '/js/custom.js', array( 'buddyboss-main' ) );
}
add_action( 'wp_enqueue_scripts', 'e2e_bb4_child_scripts_styles', 9999 );

// Pluggable in BuddyBoss 4.2.5+.
function buddyboss_dequeue_styles() {
	global $buddyboss;
	$GLOBALS['e2e_bb4_dequeue'] = $buddyboss->buddypress_active ? 'bp' : 'no-bp';
}

add_action( 'buddyboss_before_header', function () {
	printf(
		'<div id="e2e-bb4-before-header" data-bp="%d" data-plugin="%d" data-dequeue="%s" data-font="%s"></div>',
		buddyboss_is_bp_active() ? 1 : 0,
		buddyboss_is_plugin_active( 'buddypress/bp-loader.php' ) ? 1 : 0,
		esc_attr( isset( $GLOBALS['e2e_bb4_dequeue'] ) ? $GLOBALS['e2e_bb4_dequeue'] : '' ),
		esc_attr( buddyboss_get_fontstack( 'boss_body_font_family' ) )
	);
} );

add_filter( 'buddyboss_js_vars', function ( $vars ) {
	$vars['e2e'] = 'child';
	return $vars;
} );
`,
		'css/custom.css': '#e2e-bb4-before-header { display: block; width: 7px; height: 1px; }\n',
		'js/custom.js': "document.documentElement.setAttribute( 'data-e2e-bb4', window.BuddyBossOptions ? BuddyBossOptions.e2e + '|' + BuddyBossOptions.tpl_url : 'none' );\n",
		// 4.x child themes often carry bp-legacy's post form, without
		// Buddy Classic's icons action.
		'buddypress/activity/post-form.php': php('return file_get_contents( buddypress()->plugin_dir . "bp-templates/bp-legacy/buddypress/activity/post-form.php" );'),
	};

	try {
		php(
			`$dir = get_theme_root() . '/' . $args['slug'];
			foreach ( $args['files'] as $file => $content ) { wp_mkdir_p( dirname( $dir . '/' . $file ) ); file_put_contents( $dir . '/' . $file, $content ); }
			wp_clean_themes_cache();
			// The child theme's own settings, saved while it ran on BuddyBoss 4.x.
			update_option( 'theme_mods_' . $args['slug'], array(
				'buddyboss_logo'        => wp_make_link_relative( $args['logo'] ),
				'boss_body_font_family' => 'georgia',
				'buddyboss_custom_css'  => $args['css'],
			) );
			return true;`,
			{ slug: CHILD, files, logo: LOGO, css: CSS }
		);
		expect(php('$t = wp_get_theme( $args ); return array( $t->exists(), $t->get_template(), $t->errors() ? $t->errors()->get_error_message() : "" );', CHILD)).toEqual([true, 'buddy-classic', '']);

		// An owner who switched the slideshow off, while the plugin's old switch
		// says on: it must not come back with the child theme.
		const themeRunsSlides = php('return "theme" === buddy_classic_slides_owner();');
		if (themeRunsSlides) {
			php('$s = (array) get_option( "bc_extras_settings", array() ); $s["slides"] = true; update_option( "bc_extras_settings", $s ); update_option( "buddy_classic_slides", "" ); return true;');
		}

		await context.addCookies(cookiesFor(1));
		await page.goto('/wp-admin/themes.php');
		const card = page.locator(`.theme[data-slug="${CHILD}"]`);
		await card.hover();
		await card.locator('a.activate').click();
		await expect(page.locator('#message2, .notice-success, .updated').first()).toBeVisible();
		expect(php('return array( get_stylesheet(), get_template() );')).toEqual([CHILD, 'buddy-classic']);
		expectSite();

		// Its settings, renamed in place.
		expect(php('return array( get_theme_mod( "buddy_classic_logo" ), get_theme_mod( "buddy_classic_body_font_family" ) );')).toEqual([LOGO, 'georgia']);
		expect(customCss(CHILD)).toContain(CSS);
		if (themeRunsSlides) {
			expect(php('return array( buddy_classic_slides_active(), array_key_exists( "buddy_classic_slides", (array) get_theme_mods() ) );'), 'the slideshow stays off, and the child theme has no switch of its own').toEqual([false, false]);
			await page.goto('/');
			await expect(page.locator('#fwslider')).toHaveCount(0);
		}

		// Its functions.php, styles and scripts, on the pages members use.
		for (const url of ['/', '/activity/', '/members/', '/groups/', '/forums/']) {
			const res = await page.goto(url);
			expect(res.status(), url).toBe(200);
			const marker = page.locator('#e2e-bb4-before-header');
			await expect(marker, url).toHaveAttribute('data-bp', '1');
			await expect(marker).toHaveAttribute('data-plugin', '1');
			await expect(marker).toHaveAttribute('data-dequeue', 'bp');
			await expect(marker).toHaveAttribute('data-font', /Georgia/);
			await expect(marker, 'the child theme stylesheet, on the old handle, is loaded').toHaveCSS('width', '7px');
			await expect(marker, 'its Custom CSS is in Additional CSS').toHaveCSS('outline-color', 'rgb(4, 5, 6)');
			await expect(page.locator('html')).toHaveAttribute('data-e2e-bb4', 'child|' + php('return get_template_directory_uri();'));
		}
		await expect(page.locator('#masthead #logo img, #mastlogo img, .site-header img').first()).toHaveAttribute('src', LOGO);
		// Its own post form still gets the photo uploader, whichever plugin runs Photos.
		if (photosRun()) {
			await page.goto('/activity/');
			await expect(page.locator('#whats-new-form #whats-new-icons')).toHaveCount(0);
			await expect(page.locator('#whats-new-form .buddy-extras-photo-tools #whats-new-pic')).toHaveCount(1);
		}
		await context.clearCookies();
		await page.goto('/');
		await expect(page.locator('#e2e-bb4-before-header')).toHaveCSS('width', '7px');
	} finally {
		// Remove the child theme and its data first, then switch back in the
		// same request without a pending theme switch: WordPress runs
		// after_switch_theme on the next request after a switch (WP-CLI ones
		// too), and the migration would copy the child theme's settings into
		// Buddy Classic's.
		// (switch_theme() also saves the outgoing theme's mods, so they are deleted after it.)
		php(
			`$p = wp_get_custom_css_post( $args );
			if ( 'buddy-classic' !== get_option( 'stylesheet' ) ) { switch_theme( 'buddy-classic' ); }
			delete_option( 'theme_switched' );
			if ( $p ) { wp_delete_post( $p->ID, true ); }
			delete_option( 'theme_mods_' . $args );
			require_once ABSPATH . 'wp-admin/includes/file.php';
			WP_Filesystem();
			global $wp_filesystem;
			$wp_filesystem->delete( get_theme_root() . '/' . $args, true );
			wp_clean_themes_cache();
			return true;`,
			CHILD
		);
		restoreState();
		putCustomCss('buddy-classic', cssBefore);
		expect(php('return array( wp_get_theme( $args )->exists(), get_option( "theme_mods_" . $args ) );', CHILD), 'the temporary child theme and its settings are deleted').toEqual([false, false]);
	}
});
