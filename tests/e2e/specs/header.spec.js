// The optional header extras (Customizer > Buddy Classic > Header and Logo),
// BuddyPress's member card in the activity stream, and the login logo size.
// Their looks depend on the style and the width, so every test is tagged
// @style and @phone: the release tier runs them in both styles at 1440 and
// 390 px, the quick tier once (default style, 1440 px).
//
// - The banner, the sign-up button and the phone logo are off by default.
// - Turned on, the banner shows next to the logo on large screens (hidden on
//   phones), the sign-up button at the end of the navigation bar (large
//   screens) or as a bar under the phone header, to logged-out visitors only
//   while registration is open, and the phone header shows the logo.
// - With a bar as wide as the page, the sign-up button stands next to the
//   bar, as tall as it, at the right edge of the page, and comes right after
//   the menu for the keyboard; members get the whole width, with the Toolbar
//   on and off. The bar has the style's button radius (3px), or the
//   Customizer's, also on the first and last items and the button; a
//   full-width bar stays square.
// - The member card is a compact row: small photo, name, @handle, button;
//   its links are not underlined.
// - A 700 x 250 login logo shows at 320 x 114.
// - axe finds nothing serious in the header with everything on.
// - WordPress 7.2's admin bar icons: the theme's own icons show once, and the
//   site icon stays out of the site name, so the bar keeps its height.

import AxeBuilder from '@axe-core/playwright';
import { test, expect, expectThemePage, isPhone } from '../lib/fixtures.js';
import { createMembers, deleteUsers, php, uniq } from '../lib/wp.js';
import { enableRegistration } from '../lib/data.js';
import { expectNoSideScroll } from '../lib/layout.js';

test.describe.configure({ mode: 'serial' });

const MODS = ['buddy_classic_header_banner', 'buddy_classic_header_banner_image', 'buddy_classic_header_banner_link', 'buddy_classic_header_banner_alt', 'buddy_classic_header_cta', 'buddy_classic_header_cta_text', 'buddy_classic_header_cta_link', 'buddy_classic_logo_phone', 'buddy_classic_logo_phone_image', 'buddy_classic_logo', 'buddy_classic_nav_width', 'buddy_classic_nav_radius'];

let undoRegistration;
let saved;
let member;
let site;

/** Sets theme mods (null removes one). */
const setMods = (map) => php('foreach ( $args as $k => $v ) { if ( null === $v ) { remove_theme_mod( $k ); } else { set_theme_mod( $k, $v ); } } return true;', map);

test.beforeAll(() => {
	undoRegistration = enableRegistration();
	saved = php('$o = array(); foreach ( $args as $k ) { $o[ $k ] = get_theme_mod( $k, null ); } return $o;', MODS);
	setMods(Object.fromEntries(MODS.map((k) => [k, null])));
	// A wide picture for the banner (1200 x 900) and a square one for the logo.
	site = php("return array( 'name' => get_bloginfo( 'name', 'display' ), 'signup' => wp_make_link_relative( bp_get_signup_page() ), 'image' => get_template_directory_uri() . '/screenshot.png', 'logo' => get_template_directory_uri() . '/images/avatar-group.png' );");
	[member] = createMembers(1, 'e2ehdr');
});

test.afterAll(() => {
	if (saved) {
		setMods(saved);
	}
	if (undoRegistration) {
		undoRegistration();
	}
	if (member) {
		deleteUsers([member.id]);
	}
});

test.afterEach(() => {
	setMods(Object.fromEntries(MODS.map((k) => [k, null])));
});

test.describe('header extras', { tag: ['@phone', '@style'] }, () => {
	test('off by default: no banner, no sign-up button, the site title on phones', async ({ page, bcStyle }) => {
		const res = await page.goto('/');
		expect(res.status()).toBe(200);
		await expectThemePage(page, bcStyle);
		await expect(page.locator('.buddy-classic-header-banner')).toHaveCount(0);
		await expect(page.locator('.buddy-classic-header-cta')).toHaveCount(0);
		await expect(page.locator('#mobile-header a.mobile-site-title img')).toHaveCount(0);
		await expect(page.locator('#mobile-header a.mobile-site-title')).toContainText(site.name);
	});

	test('banner, sign-up button and phone logo turned on', async ({ page, bcStyle }, testInfo) => {
		setMods({
			buddy_classic_header_banner: true,
			buddy_classic_header_banner_image: site.image,
			buddy_classic_header_banner_link: '/members/',
			buddy_classic_header_banner_alt: 'E2E banner text',
			buddy_classic_header_cta: true,
			buddy_classic_logo: site.logo,
			buddy_classic_logo_phone: true,
		});
		const res = await page.goto('/');
		expect(res.status()).toBe(200);
		await expectThemePage(page, bcStyle);
		const banner = page.locator('#masthead .buddy-classic-header-banner a[href="/members/"] img[alt="E2E banner text"]');
		const navCta = page.locator('.main-navigation .buddy-classic-header-cta-nav a');
		const phoneCta = page.locator('#main-wrap > .buddy-classic-header-cta-phone a');

		// One sign-up link for screen readers and the keyboard at any width.
		await expect(page.getByRole('link', { name: 'Create Your Account' })).toHaveCount(1);

		if (isPhone(testInfo)) {
			await expect(banner).toBeHidden();
			await expect(navCta).toBeHidden();
			await expect(phoneCta).toBeVisible();
			await expect(phoneCta).toHaveText('Create Your Account');
			await expect(phoneCta).toHaveAttribute('href', new RegExp(site.signup.replace(/[.*+?^${}()|[\]\\/]/g, '\\$&') + '$'));
			// The bar spans the width under the coloured header, the link inside it.
			const bar = await page.locator('#main-wrap > .buddy-classic-header-cta-phone').boundingBox();
			const header = await page.locator('#mobile-header').boundingBox();
			expect(Math.abs(bar.y - (header.y + header.height))).toBeLessThan(2);
			expect(bar.width).toBeGreaterThan(testInfo.project.use.viewport.width - 2);
			// The logo in the phone header: inside its 45px bar, proportions kept.
			const logo = page.locator('#mobile-header a.mobile-site-logo img');
			await expect(logo).toBeVisible();
			await expect(logo).toHaveAttribute('alt', site.name);
			const box = await logo.boundingBox();
			expect(box.height).toBeLessThanOrEqual(34);
			expect(Math.abs(box.width - box.height)).toBeLessThan(1);
		} else {
			await expect(banner).toBeVisible();
			const img = await banner.boundingBox();
			expect(img.height).toBeLessThanOrEqual(90.5);
			expect(Math.abs(img.width / img.height - 1200 / 900)).toBeLessThan(0.05);
			// Right of the logo, inside the header.
			const logo = await page.locator('#masthead #logo img').boundingBox();
			expect(img.x).toBeGreaterThan(logo.x + logo.width);
			await expect(navCta).toBeVisible();
			await expect(phoneCta).toBeHidden();
			await expect(navCta).toHaveText('Create Your Account');
			// Inside the bar, on the right, on the same line as the menu.
			const bar = await page.locator('#site-navigation').boundingBox();
			const cta = await navCta.boundingBox();
			const first = await page.locator('#site-navigation .nav-menu > li').first().boundingBox();
			expect(cta.y).toBeGreaterThanOrEqual(bar.y);
			expect(cta.y + cta.height).toBeLessThanOrEqual(bar.y + bar.height + 0.5);
			const inner = await page.locator('#site-navigation .nav-inner').boundingBox();
			expect(cta.x + cta.width).toBeGreaterThan(inner.x + inner.width - 60);
			expect(cta.y).toBeLessThan(first.y + first.height);
			// Links that look like buttons are not underlined.
			expect(await navCta.evaluate((a) => getComputedStyle(a).textDecorationLine)).toBe('none');
			// The keyboard reaches it and shows where it is.
			await navCta.focus();
			expect(await navCta.evaluate((a) => getComputedStyle(a).outlineStyle)).not.toBe('none');
			for (const width of [1920, 1280, 1024, 800]) {
				await page.setViewportSize({ width, height: 900 });
				await expectNoSideScroll(page, `header extras at ${width}px`);
				const c = await navCta.boundingBox();
				const b = await page.locator('#site-navigation').boundingBox();
				expect(c.y + c.height, `button inside the bar at ${width}px`).toBeLessThanOrEqual(b.y + b.height + 0.5);
			}
		}

		// axe: nothing serious in the header parts.
		const results = await new AxeBuilder({ page }).include('#masthead').include('#mobile-header').include('#main-wrap > .buddy-classic-header-cta-phone').withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
		const serious = results.violations.filter((v) => ['serious', 'critical'].includes(v.impact) && !(bcStyle === 'classic-306' && v.id === 'color-contrast'));
		expect(serious.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`)).toEqual([]);
	});

	test('bar as wide as the page: the sign-up button stands next to it, with the bar\'s corners', async ({ page, bcStyle }, testInfo) => {
		setMods({ buddy_classic_nav_width: 'boxed', buddy_classic_header_cta: true });
		const res = await page.goto('/');
		expect(res.status()).toBe(200);
		await expectThemePage(page, bcStyle);
		const navCta = page.locator('.main-navigation .buddy-classic-header-cta-nav a');
		const phoneCta = page.locator('#main-wrap > .buddy-classic-header-cta-phone a');
		await expect(page.getByRole('link', { name: 'Create Your Account' })).toHaveCount(1);

		if (isPhone(testInfo)) {
			// Phones keep the bar under the coloured header.
			await expect(navCta).toBeHidden();
			await expect(phoneCta).toBeVisible();
			const bar = await page.locator('#main-wrap > .buddy-classic-header-cta-phone').boundingBox();
			const header = await page.locator('#mobile-header').boundingBox();
			expect(Math.abs(bar.y - (header.y + header.height))).toBeLessThan(2);
			await expectNoSideScroll(page, 'sign-up button with a bar as wide as the page');
			return;
		}

		// The painted bar (the menu) and the button, side by side in the navigation.
		const geometry = () => page.evaluate(() => {
			const box = (el) => {
				const r = el.getBoundingClientRect();
				return { x: r.x, y: r.y, w: r.width, h: r.height, right: r.right, bottom: r.bottom };
			};
			const nav = document.querySelector('#site-navigation');
			const bar = nav.querySelector('.nav-inner > div:not(.buddy-classic-header-cta), .nav-inner > ul');
			const cta = nav.querySelector('.buddy-classic-header-cta-nav a');
			const cs = (el) => getComputedStyle(el);
			const first = nav.querySelector('.nav-inner > div > ul > li:first-child > a, .nav-inner > ul > li:first-child > a');
			const last = nav.querySelector('.nav-inner > div > ul > li:last-child > a, .nav-inner > ul > li:last-child > a');
			return {
				nav: box(nav), bar: box(bar), cta: box(cta),
				navBg: cs(nav).backgroundImage === 'none' ? cs(nav).backgroundColor : 'image',
				barBg: cs(bar).backgroundColor,
				ctaBg: cs(cta).backgroundImage !== 'none' ? 'image' : cs(cta).backgroundColor,
				radius: { bar: cs(bar).borderTopLeftRadius, barEnd: cs(bar).borderBottomRightRadius, cta: cs(cta).borderTopRightRadius, first: cs(first).borderTopLeftRadius, firstRight: cs(first).borderTopRightRadius, last: cs(last).borderBottomRightRadius, nav: cs(nav).borderTopLeftRadius },
			};
		});
		const expectBeside = (g, label) => {
			// The bar starts at the page's left edge, the button ends at its right edge.
			expect(Math.abs(g.bar.x - g.nav.x), `${label}: bar at the left edge`).toBeLessThan(1);
			expect(Math.abs(g.cta.right - g.nav.right), `${label}: button at the right edge`).toBeLessThan(1);
			// A gap between them, no overlap.
			expect(g.cta.x - g.bar.right, `${label}: gap between bar and button`).toBeGreaterThanOrEqual(20);
			// As tall as the bar, on the same line.
			expect(Math.abs(g.cta.y - g.bar.y), `${label}: button top`).toBeLessThan(1);
			expect(Math.abs(g.cta.h - g.bar.h), `${label}: button height`).toBeLessThan(1);
			// The navigation keeps the page's width; it is not painted, the menu is.
			expect(g.nav.w, `${label}: navigation as wide as the page`).toBeLessThanOrEqual(1040.5);
			expect(g.navBg, `${label}: the navigation itself is not painted`).toBe('rgba(0, 0, 0, 0)');
			expect(g.barBg, `${label}: the bar is painted`).not.toBe('rgba(0, 0, 0, 0)');
			expect(g.ctaBg, `${label}: the button is painted`).not.toBe('rgba(0, 0, 0, 0)');
		};

		let g = await geometry();
		expectBeside(g, '1440px');
		expect(g.nav.w).toBeGreaterThan(1039);
		// The style's button radius by default (3px in both styles), on the
		// bar, its first and last items' outer corners and the button.
		expect(g.radius).toEqual({ bar: '3px', barEnd: '3px', cta: '3px', first: '3px', firstRight: '0px', last: '3px', nav: '0px' });

		// The keyboard reaches the button right after the menu, then leaves the navigation.
		await page.locator('#site-navigation .nav-menu > li > a').last().focus();
		let reached = false;
		for (let i = 0; i < 12 && !reached; i++) {
			await page.keyboard.press('Tab');
			const where = await page.evaluate(() => {
				const a = document.activeElement;
				return a.classList.contains('buddy-classic-header-cta-link') ? 'cta' : (a.closest('#site-navigation .nav-menu') ? 'menu' : 'elsewhere');
			});
			expect(where, 'Tab from the last menu item stays in the menu until the button').not.toBe('elsewhere');
			reached = where === 'cta';
		}
		expect(reached, 'Tab from the menu reaches the sign-up button').toBe(true);
		expect(await navCta.evaluate((a) => getComputedStyle(a).outlineStyle)).not.toBe('none');
		await page.keyboard.press('Tab');
		expect(await page.evaluate(() => !document.activeElement.closest('#site-navigation'))).toBe(true);

		// Other widths: still beside the bar, as tall (also when the menu wraps), no sideways scroll.
		for (const width of [1920, 1280, 1024, 800]) {
			await page.setViewportSize({ width, height: 900 });
			await expectNoSideScroll(page, `sign-up button next to the bar at ${width}px`);
			expectBeside(await geometry(), `${width}px`);
		}
		await page.setViewportSize(testInfo.project.use.viewport);

		const results = await new AxeBuilder({ page }).include('#masthead').withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
		const serious = results.violations.filter((v) => ['serious', 'critical'].includes(v.impact) && !(bcStyle === 'classic-306' && v.id === 'color-contrast'));
		expect(serious.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`)).toEqual([]);

		// That is the radius of the style's BuddyPress tabs and buttons.
		await page.goto('/members/');
		const tab = await page.locator('#buddypress div.item-list-tabs ul li a').first().evaluate((a) => getComputedStyle(a).borderTopLeftRadius);
		expect((await geometry()).radius.bar).toBe(tab);

		// The corner setting: a number of pixels, or square.
		for (const [value, px] of [['12', '12px'], ['0', '0px']]) {
			setMods({ buddy_classic_nav_radius: value });
			await page.reload();
			g = await geometry();
			expect(g.radius, `corners "${value}"`).toEqual({ bar: px, barEnd: px, cta: px, first: px, firstRight: '0px', last: px, nav: '0px' });
			expectBeside(g, `corners "${value}"`);
		}

		// A full-width bar stays square, with the button inside it.
		setMods({ buddy_classic_nav_width: null, buddy_classic_nav_radius: '12' });
		await page.reload();
		const nav = await page.locator('#site-navigation').boundingBox();
		const cta = await navCta.boundingBox();
		expect(await page.locator('#site-navigation').evaluate((n) => getComputedStyle(n).borderTopLeftRadius)).toBe('0px');
		expect(await page.locator('#site-navigation .nav-menu > li > a').first().evaluate((a) => getComputedStyle(a).borderTopLeftRadius)).toBe('0px');
		expect(cta.y).toBeGreaterThanOrEqual(nav.y);
		expect(cta.y + cta.height).toBeLessThanOrEqual(nav.y + nav.height + 0.5);
	});

	test('bar as wide as the page: members get the whole bar, with the Toolbar on and off', async ({ as }, testInfo) => {
		setMods({ buddy_classic_nav_width: 'boxed', buddy_classic_header_cta: true });
		try {
			for (const toolbar of [true, false]) {
				php("update_user_meta( (int) $args[0], 'show_admin_bar_front', $args[1] ? 'true' : 'false' ); return true;", [member.id, toolbar]);
				const p = await as(member);
				await p.goto('/');
				await expect(p.locator('.buddy-classic-header-cta')).toHaveCount(0);
				await expectNoSideScroll(p, `member, Toolbar ${toolbar ? 'on' : 'off'}`);
				if (isPhone(testInfo)) {
					continue;
				}
				// (The Classic (3.0) style floats it into the header's corner.)
				await expect(p.locator('body.admin-bar #wpadminbar')).toHaveCount(toolbar ? 1 : 0);
				const nav = await p.locator('#site-navigation').boundingBox();
				expect(nav.width, 'the bar takes the page width').toBeGreaterThan(1039);
				expect(nav.width).toBeLessThanOrEqual(1040.5);
				const style = await p.locator('#site-navigation').evaluate((n) => ({ bg: getComputedStyle(n).backgroundColor, r: getComputedStyle(n).borderTopLeftRadius }));
				expect(style.bg).not.toBe('rgba(0, 0, 0, 0)');
				expect(style.r).toBe('3px');
				expect(await p.locator('#site-navigation .nav-menu > li > a').first().evaluate((a) => getComputedStyle(a).borderBottomLeftRadius)).toBe('3px');
			}
		} finally {
			php("delete_user_meta( (int) $args, 'show_admin_bar_front' ); return true;", member.id);
		}
	});

	test('sign-up button: own text and link; hidden from members and while registration is closed', async ({ page, as }, testInfo) => {
		setMods({ buddy_classic_header_cta: true, buddy_classic_header_cta_text: 'E2E join us', buddy_classic_header_cta_link: '/groups/' });
		await page.goto('/');
		const link = page.locator(isPhone(testInfo) ? '#main-wrap > .buddy-classic-header-cta-phone a' : '.main-navigation .buddy-classic-header-cta-nav a');
		await expect(link).toHaveText('E2E join us');
		await expect(link).toHaveAttribute('href', '/groups/');
		await link.click();
		await expect(page).toHaveURL(/\/groups\/$/);

		const memberPage = await as(member);
		await memberPage.goto('/');
		await expect(memberPage.locator('.buddy-classic-header-cta')).toHaveCount(0);

		php("update_option( 'users_can_register', 0 ); return true;");
		try {
			await page.goto('/');
			await expect(page.locator('.buddy-classic-header-cta')).toHaveCount(0);
		} finally {
			php("update_option( 'users_can_register', 1 ); return true;");
		}
	});

	test('member card in the activity stream: compact, links not underlined', async ({ page }, testInfo) => {
		const activity = php("return bp_activity_add( array( 'user_id' => (int) $args, 'component' => 'members', 'type' => 'new_member', 'recorded_time' => bp_core_current_time() ) );", member.id);
		try {
			await page.goto('/activity/');
			const item = page.locator(`#activity-${activity}`);
			const card = item.locator('.bp-member-activity-preview');
			await expect(card).toBeVisible();
			const photo = card.locator('.bp-member-avatar-content img');
			const name = card.locator('.bp-member-short-description-title a');
			const handle = card.locator('.bp-member-nickname a');
			const button = card.locator('.bp-profile-button a');
			for (const l of [photo, name, handle, button]) {
				await expect(l).toBeVisible();
			}
			await expect(handle).toHaveText('@' + member.slug);
			await expect(photo).toHaveAttribute('alt', /E2E/);
			const c = await card.boundingBox();
			const p = await photo.boundingBox();
			const n = await name.boundingBox();
			const h = await handle.boundingBox();
			const b = await button.boundingBox();
			// Small photo, one compact row: photo, then name over handle, then the button.
			expect(p.width).toBeLessThanOrEqual(44);
			// (On phones the test member's long login wraps onto more lines.)
			expect(c.height).toBeLessThan(isPhone(testInfo) ? 140 : 80);
			expect(n.x).toBeGreaterThan(p.x + p.width);
			expect(h.y).toBeGreaterThan(n.y);
			expect(b.x).toBeGreaterThan(n.x);
			expect(b.y).toBeLessThan(p.y + p.height);
			expect(c.x + c.width).toBeLessThanOrEqual((await item.boundingBox()).x + (await item.boundingBox()).width + 0.5);
			// Not underlined (only links inside sentences are), not even the photo.
			for (const l of [name, handle, button]) {
				expect(await l.evaluate((a) => getComputedStyle(a).textDecorationLine)).toBe('none');
			}
			await expectNoSideScroll(page, 'activity stream with a member card');
			const results = await new AxeBuilder({ page }).include(`#activity-${activity}`).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
			const serious = results.violations.filter((v) => ['serious', 'critical'].includes(v.impact) && v.id !== 'color-contrast');
			expect(serious.map((v) => `${v.id}: ${v.nodes.map((x) => x.target.join(' ')).join(', ')}`)).toEqual([]);
		} finally {
			php('bp_activity_delete( array( "id" => (int) $args ) ); return true;', activity);
		}
	});

	test('a large login logo shows at most 320 pixels wide', async ({ page }) => {
		const tag = uniq('logo');
		const logo = php(
			`$up = wp_upload_dir();
			$file = $up['path'] . '/e2e-' . $args . '.png';
			$im = imagecreatetruecolor( 700, 250 );
			imagefill( $im, 0, 0, imagecolorallocate( $im, 20, 20, 20 ) );
			imagepng( $im, $file );
			imagedestroy( $im );
			$id = wp_insert_attachment( array( 'post_title' => 'E2E logo ' . $args, 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ), $file );
			wp_update_attachment_metadata( $id, array( 'width' => 700, 'height' => 250, 'file' => _wp_relative_upload_path( $file ) ) );
			set_theme_mod( 'buddy_classic_logo', wp_get_attachment_url( $id ) );
			return $id;`,
			tag
		);
		try {
			const res = await page.goto('/wp-login.php');
			expect(res.status()).toBe(200);
			const box = await page.locator('#login h1 a').boundingBox();
			expect(box.width).toBeLessThanOrEqual(320);
			expect(Math.abs(box.height - (box.width * 250) / 700)).toBeLessThan(1.5);
			expect(await page.locator('#login h1 a').evaluate((a) => getComputedStyle(a).backgroundSize)).toBe('contain');
			await expectNoSideScroll(page, 'login page with a large logo');
		} finally {
			php('wp_delete_attachment( (int) $args, true ); return true;', logo);
		}
	});
});

test.describe('admin bar on WordPress 7.2', { tag: ['@style'] }, () => {
	test('one icon per item, no site icon in the site name', async ({ as }, testInfo) => {
		test.skip(isPhone(testInfo), 'the phone header replaces the admin bar');
		const icon = php(
			`$up = wp_upload_dir();
			$file = $up['path'] . '/e2e-' . $args . '.png';
			$im = imagecreatetruecolor( 512, 512 );
			imagefill( $im, 0, 0, imagecolorallocate( $im, 230, 30, 40 ) );
			imagepng( $im, $file );
			imagedestroy( $im );
			$id = wp_insert_attachment( array( 'post_title' => 'E2E icon ' . $args, 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ), $file );
			wp_update_attachment_metadata( $id, array( 'width' => 512, 'height' => 512, 'file' => _wp_relative_upload_path( $file ) ) );
			update_option( 'site_icon', $id );
			return $id;`,
			uniq('icon')
		);
		try {
			const p = await as(1);
			await p.goto('/sample-page/');
			const bar = p.locator('#wpadminbar');
			await expect(bar.locator('#wp-admin-bar-site-name > .ab-item')).toBeVisible();
			test.skip((await bar.locator('.ab-icon.svg-icon').count()) === 0, 'WordPress before 7.2: no SVG icons');
			for (const id of ['site-name', 'customize', 'edit', 'my-account']) {
				await expect(bar.locator(`#wp-admin-bar-${id} > .ab-item > .ab-icon.svg-icon`), `${id}: no second icon`).toBeHidden();
			}
			await expect(bar.locator('#wp-admin-bar-site-name img.site-icon')).toBeHidden();
			for (const id of ['comments', 'new-content']) {
				const span = bar.locator(`#wp-admin-bar-${id} > .ab-item > .ab-icon`);
				await expect(span.locator('svg'), `${id}: the SVG is hidden`).toBeHidden();
				// A Dashicon (default style) or the sprite (Classic (3.0) style).
				const look = await span.evaluate((n) => ({ glyph: getComputedStyle(n, '::before').content, sprite: getComputedStyle(n).backgroundImage, w: n.getBoundingClientRect().width }));
				expect(!/^(none|normal|"")$/.test(look.glyph) || look.sprite !== 'none', `${id}: the theme's icon shows`).toBe(true);
				expect(look.w, `${id}: the icon takes room`).toBeGreaterThan(10);
			}
			const item = await bar.locator('#wp-admin-bar-site-name > .ab-item').boundingBox();
			expect(item.height, 'the site name stays on one line').toBeLessThanOrEqual(32);
		} finally {
			php("update_option( 'site_icon', 0 ); wp_delete_attachment( (int) $args, true ); return true;", icon);
		}
	});
});
