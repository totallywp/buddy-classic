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
// - The member card is a compact row: small photo, name, @handle, button;
//   its links are not underlined.
// - A 700 x 250 login logo shows at 320 x 114.
// - axe finds nothing serious in the header with everything on.

import AxeBuilder from '@axe-core/playwright';
import { test, expect, expectThemePage, isPhone } from '../lib/fixtures.js';
import { createMembers, deleteUsers, php, uniq } from '../lib/wp.js';
import { enableRegistration } from '../lib/data.js';
import { expectNoSideScroll } from '../lib/layout.js';

test.describe.configure({ mode: 'serial' });

const MODS = ['buddy_classic_header_banner', 'buddy_classic_header_banner_image', 'buddy_classic_header_banner_link', 'buddy_classic_header_banner_alt', 'buddy_classic_header_cta', 'buddy_classic_header_cta_text', 'buddy_classic_header_cta_link', 'buddy_classic_logo_phone', 'buddy_classic_logo_phone_image', 'buddy_classic_logo'];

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
