// Customizer test: every Buddy Classic setting, in every style.
//
// For each style it opens the Customizer on the test group's page as user 1
// and changes each setting the way a user would (through wp.customize):
//   - colours and fonts must update the preview live (no reload), in the
//     generated stylesheet and in the computed style of an element they
//     colour, where the page has one; so must the navigation bar's width
//     and corners, whose control shows only for a bar as wide as the page;
//   - the logo, footer text, theme credit and social links must update
//     through selective refresh;
//   - the default avatars and the Toolbar layout must show after the preview
//     reloads, as must the header banner and sign-up button (they have no
//     element to refresh while off); a change of the button's text then
//     updates through selective refresh, and the phone logo too;
//   - the fields of the banner, the sign-up button and the phone logo show
//     and hide at once when their box is ticked or unticked.
// (The Slideshow section's switch is there only while the theme runs Slides:
// tests/e2e/specs/slides.spec.js tests it.)
// It then publishes, loads the page outside the Customizer (logged in) and
// checks the same things on the front end. It fails on JavaScript errors and
// new PHP errors in debug.log. Every setting it touched is removed at the end,
// and the style that was set before is restored.
//
// Needs Buddy Classic active with BuddyPress, an administrator with ID 1
// (ADMIN_ID), and a group "test-group" (GROUP to change the path) with
// user 1 as admin and no uploaded group avatar.
//
// Usage: WP_CLI_BIN=/path/to/wp npm run test-customizer
//        STYLES="classic-306" limits the styles; SITE_URL overrides the address.

import { chromium } from 'playwright';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';

const WP = process.env.WP_CLI_BIN || 'wp';
const wp = (...args) => execFileSync(WP, args, { encoding: 'utf8', stdio: ['pipe', 'pipe', 'ignore'] }).trim();
const evalPhp = (code) => wp('eval', code).split('\n').pop();

const URL = (process.env.SITE_URL || wp('option', 'get', 'home')).replace(/\/$/, '');
const ADMIN_ID = parseInt(process.env.ADMIN_ID || '1', 10);
const STYLES = (process.env.STYLES || 'default classic-306').split(/\s+/).filter(Boolean);
const PAGE = process.env.GROUP || '/groups/test-group/';
const LOG = evalPhp('echo WP_CONTENT_DIR . "/debug.log";');
const THEME_URL = evalPhp('echo get_template_directory_uri();');

// Colour settings (options), with a distinct test colour and an element they colour on the group page.
const COLORS = {
	buddy_classic_adminbar_bg_color: ['#a01010', '#wpadminbar', 'backgroundColor'],
	buddy_classic_header_bg_color: ['#a02020', '.site-header', 'backgroundColor'],
	buddy_classic_navigation_color: ['#a03030', '.main-navigation ul.nav-menu', 'backgroundColor'],
	buddy_classic_links_color: ['#a04040', '#group-admins a', 'color'],
	buddy_classic_icon_color: ['#a05050', '#buddypress div#item-nav .item-list-tabs ul li a span', 'backgroundColor'],
	buddy_classic_body_bg_color: ['#a06060', '#main-wrap', 'backgroundColor'],
	buddy_classic_footer_top_bg_color: ['#a07070', 'div.footer-inner-top', 'backgroundColor'],
	buddy_classic_footer_bottom_bg_color: ['#a08080', 'div.footer-inner-bottom', 'backgroundColor'],
	buddy_classic_site_title_color: ['#a09090', '.site-header h1.site-title a', 'color'],
	buddy_classic_slideshow_font_color: ['#a0a0a0', '#fwslider .title', 'color'],
	buddy_classic_heading_font_color: ['#a0b0b0', '#item-actions h3', 'color'],
	buddy_classic_body_font_color: ['#a0c0c0', 'body', 'color'],
};
// Font settings (theme mods): font key, CSS font name, element.
const FONTS = {
	buddy_classic_body_font_family: ['georgia', 'Georgia', 'body'],
	buddy_classic_heading_font_family: ['courier', 'Courier New', '#item-actions h3'],
	buddy_classic_site_title_font_family: ['times', 'Times New Roman', '.site-header h1.site-title'],
	buddy_classic_slideshow_font_family: ['verdana', 'Verdana', '#fwslider .slide .title'],
};
const MODS = [...Object.keys(FONTS), 'buddy_classic_logo', 'buddy_classic_footer_text', 'buddy_classic_footer_credit', 'buddy_classic_link_facebook', 'buddy_classic_link_email', 'buddy_classic_member_avatar', 'buddy_classic_group_avatar', 'buddy_classic_adminbar_layout', 'buddy_classic_header_banner', 'buddy_classic_header_banner_image', 'buddy_classic_header_banner_link', 'buddy_classic_header_banner_alt', 'buddy_classic_header_cta', 'buddy_classic_header_cta_text', 'buddy_classic_header_cta_link', 'buddy_classic_logo_phone', 'buddy_classic_logo_phone_image', 'buddy_classic_nav_width', 'buddy_classic_nav_radius'];
const LOGO = THEME_URL + '/images/avatar-group.png';

const rgb = (hex) => 'rgb(' + [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16)).join(', ') + ')';

let failures = 0;
let checks = 0;
const check = (ok, msg) => {
	checks++;
	if (!ok) {
		failures++;
		console.log('  FAIL ' + msg);
	}
};
const logSize = () => (fs.existsSync(LOG) ? fs.statSync(LOG).size : 0);
const newLogLines = (from) => {
	if (logSize() <= from) {
		return [];
	}
	return fs.readFileSync(LOG, 'utf8').slice(from).split('\n').filter((l) => /PHP (Fatal|Parse|Warning|Notice|Deprecated)/.test(l));
};

// Refuses to run over real settings: they would be removed at the end.
const existing = evalPhp(
	`$o = array_filter( ${JSON.stringify(Object.keys(COLORS))}, function ( $k ) { return false !== get_option( $k ); } );` +
	` $m = array_filter( ${JSON.stringify(MODS)}, function ( $k ) { return null !== get_theme_mod( $k, null ); } );` +
	' echo implode( ",", array_merge( $o, $m ) );'
);
if (existing) {
	console.log('These settings are set on the site and would be removed by the test: ' + existing);
	process.exit(2);
}

// One WP-CLI call (each one boots WordPress, about a second).
const cleanup = () => evalPhp(
	`foreach ( ${JSON.stringify(Object.keys(COLORS))} as $k ) { delete_option( $k ); }` +
	` foreach ( ${JSON.stringify(MODS)} as $k ) { remove_theme_mod( $k ); } echo 'ok';`
);

const cookieHeader = evalPhp(
	`$m = WP_Session_Tokens::get_instance(${ADMIN_ID}); $e = time() + 3600; $t = $m->create($e);` +
	` echo LOGGED_IN_COOKIE . "=" . wp_generate_auth_cookie(${ADMIN_ID}, $e, "logged_in", $t) . "; " . AUTH_COOKIE . "=" . wp_generate_auth_cookie(${ADMIN_ID}, $e, "auth", $t) . "; " . SECURE_AUTH_COOKIE . "=" . wp_generate_auth_cookie(${ADMIN_ID}, $e, "secure_auth", $t);`
);
const cookies = cookieHeader.split(/;\s*/).map((p) => {
	const i = p.indexOf('=');
	return { name: p.slice(0, i), value: p.slice(i + 1), url: URL + '/' };
});

// Reads the computed style of the first element matching a selector, or null.
const computed = (frame, selector, prop) => frame.evaluate(([s, p]) => {
	const el = document.querySelector(s);
	return el ? getComputedStyle(el)[p] : null;
}, [selector, prop]);

// The element-level checks shared by the preview and the front end.
async function checkPage(frame, label) {
	const css = await frame.evaluate(() => (document.getElementById('buddy_classic_customizer-inline-css') || {}).textContent || '');
	for (const [id, [hex, selector, prop]] of Object.entries(COLORS)) {
		const v = '--buddy-classic-' + id.replace('buddy_classic_', '').replace(/_/g, '-');
		check(css.includes(`${v}: ${hex};`), `${label}: ${id} is not in the stylesheet`);
		const value = await computed(frame, selector, prop);
		if (value !== null) {
			check(value === rgb(hex), `${label}: ${id} gives ${selector} ${prop} ${value}, expected ${rgb(hex)}`);
		}
	}
	for (const [id, [, name, selector]] of Object.entries(FONTS)) {
		check(css.includes(`'${name}', sans-serif`), `${label}: ${id} (${name}) is not in the stylesheet`);
		const value = await computed(frame, selector, 'fontFamily');
		if (value !== null) {
			check(value.includes(name), `${label}: ${id} gives ${selector} the font ${value}, expected ${name}`);
		}
	}
}

const before = evalPhp('echo (string) get_theme_mod( "buddy_classic_style", "" );');
const browser = await chromium.launch();
try {
	for (const style of STYLES) {
		wp('theme', 'mod', 'set', 'buddy_classic_style', style);
		console.log(`== Style: ${style}`);
		const logFrom = logSize();
		const ctx = await browser.newContext({ viewport: { width: 1600, height: 1000 } });
		await ctx.route(/gravatar\.com/, (r) => r.fulfill({ status: 404, body: '' }));
		await ctx.addCookies(cookies);
		const page = await ctx.newPage();
		const errors = [];
		page.on('pageerror', (e) => errors.push(e.message));
		ctx.on('weberror', (e) => errors.push(e.error().message));

		await page.goto(`${URL}/wp-admin/customize.php?url=${encodeURIComponent(URL + PAGE)}&autofocus[panel]=buddy_classic`);
		await page.waitForFunction(() => window.wp && wp.customize && wp.customize.panel('buddy_classic') && wp.customize.previewer && wp.customize.previewer.preview && wp.customize.state('previewerAlive').get(), null, { timeout: 60000 });

		// The preview frame; replaced when the preview reloads.
		const preview = async () => {
			await page.waitForFunction(() => {
				const f = document.querySelector('#customize-preview iframe:last-child');
				return f && f.contentDocument && f.contentDocument.readyState === 'complete' && f.contentWindow.wp && f.contentWindow.wp.customize;
			}, null, { timeout: 60000 });
			const handle = await page.$('#customize-preview iframe:last-child');
			return handle.contentFrame();
		};
		const set = (id, value) => page.evaluate(([i, v]) => wp.customize(i).set(v), [id, value]);

		// Panel and sections.
		const sections = await page.evaluate(() => wp.customize.panel('buddy_classic').sections().map((s) => s.id));
		for (const s of ['buddy_classic_style_section', 'buddy_classic_logo_section', 'buddy_classic_header_section', 'buddy_classic_colors_layout_section', 'buddy_classic_colors_text_section', 'buddy_classic_body_font_section', 'buddy_classic_avatars_section', 'buddy_classic_footer_section', 'buddy_classic_social_section', 'buddy_classic_adminbar_section']) {
			check(sections.includes(s), `${style}: section ${s} missing from the Buddy Classic panel`);
		}

		// Live (postMessage) settings: the preview must not reload.
		let frame = await preview();
		await frame.evaluate(() => { window.buddyClassicNoReload = true; });
		for (const [id, [hex]] of Object.entries(COLORS)) {
			await set(id, hex);
		}
		for (const [id, [key]] of Object.entries(FONTS)) {
			await set(id, key);
		}
		await page.waitForTimeout(800);
		frame = await preview();
		check(await frame.evaluate(() => window.buddyClassicNoReload === true), `${style}: colours and fonts reloaded the preview instead of updating it live`);
		await checkPage(frame, `${style} preview`);

		// The bar's corners: shown and applied only for a bar as wide as the page.
		const radiusActive = () => page.evaluate(() => wp.customize.control('buddy_classic_nav_radius').active());
		const navRadius = () => frame.evaluate(() => getComputedStyle(document.querySelector('.main-navigation')).borderTopLeftRadius);
		check(!(await radiusActive()), `${style}: the corner control shows for a full-width bar`);
		check((await navRadius()) === '0px', `${style} preview: a full-width bar has rounded corners`);
		await set('buddy_classic_nav_width', 'boxed');
		await page.waitForTimeout(300);
		check(await radiusActive(), `${style}: the corner control does not show for a bar as wide as the page`);
		check((await navRadius()) === '3px', `${style} preview: the bar as wide as the page does not have the style's corners (${await navRadius()})`);
		await set('buddy_classic_nav_radius', '12');
		await page.waitForTimeout(300);
		check((await frame.evaluate(() => document.getElementById('buddy_classic_customizer-inline-css').textContent)).includes('--buddy-classic-nav-radius: 12px;'), `${style} preview: the corners are not in the stylesheet`);
		check((await navRadius()) === '12px', `${style} preview: the corners did not update live (${await navRadius()})`);
		check(await frame.evaluate(() => window.buddyClassicNoReload === true), `${style}: the bar's width or corners reloaded the preview`);

		// Clearing a colour removes its rules (the style's own colour comes back).
		await set('buddy_classic_header_bg_color', '');
		await page.waitForTimeout(300);
		const cleared = await frame.evaluate(() => document.getElementById('buddy_classic_customizer-inline-css').textContent);
		check(!cleared.includes('--buddy-classic-header-bg-color'), `${style} preview: a cleared colour is still in the stylesheet`);
		await set('buddy_classic_header_bg_color', COLORS.buddy_classic_header_bg_color[0]);

		// Selective refresh: logo, footer text and credit, social links.
		const year = String(new Date().getFullYear());
		await set('buddy_classic_footer_text', 'Test footer {year} <strong>{site}</strong>');
		await set('buddy_classic_footer_credit', false);
		await set('buddy_classic_link_facebook', 'https://example.com/facebook');
		await set('buddy_classic_link_email', 'test@example.com');
		await set('buddy_classic_logo', LOGO);
		const partial = async (fn, arg, msg) => {
			try {
				await frame.waitForFunction(fn, arg, { timeout: 15000 });
				check(true, msg);
			} catch (e) {
				check(false, msg);
			}
		};
		await partial((y) => { const p = document.querySelector('.footer-credits'); return p && p.textContent.includes('Test footer ' + y) && p.querySelector('strong') && !p.textContent.includes('Powered by'); }, year, `${style} preview: the footer text and credit did not update`);
		await partial(() => !!document.querySelector('#footer-icons a.link-facebook[href="https://example.com/facebook"]') && !!document.querySelector('#footer-icons a.link-email[href^="mailto:"]'), null, `${style} preview: the social links did not update`);
		await partial((u) => { const i = document.querySelector('#masthead #logo img'); return i && i.src === u && !document.querySelector('#masthead .site-name'); }, LOGO, `${style} preview: the logo did not update`);
		check(await frame.evaluate(() => window.buddyClassicNoReload === true), `${style}: selective refresh reloaded the preview`);

		// While the header extras are off, their own fields are hidden.
		const shownWhileOff = await page.evaluate(() => ['buddy_classic_logo_phone_image', 'buddy_classic_header_banner_image', 'buddy_classic_header_banner_link', 'buddy_classic_header_banner_alt', 'buddy_classic_header_cta_text', 'buddy_classic_header_cta_link'].filter((c) => wp.customize.control(c).active()));
		check(!shownWhileOff.length, `${style}: these fields show while their box is unticked: ${shownWhileOff.join(', ')}`);

		// Refresh settings: avatars and Toolbar layout.
		const layout = style === 'classic-306' ? 'fixed' : 'floating';
		await set('buddy_classic_group_avatar', 'buddypress');
		await set('buddy_classic_member_avatar', 'theme');
		await set('buddy_classic_adminbar_layout', layout);
		await set('buddy_classic_header_banner', true);
		await set('buddy_classic_header_banner_image', LOGO);
		await set('buddy_classic_header_banner_link', 'https://example.com/banner');
		await set('buddy_classic_header_banner_alt', 'Test banner');
		await set('buddy_classic_header_cta', true);
		await set('buddy_classic_header_cta_text', 'Test sign up');
		await page.waitForFunction(() => !document.querySelector('#customize-preview iframe:last-child').contentWindow.buddyClassicNoReload, null, { timeout: 30000 });
		await page.waitForTimeout(500);
		frame = await preview();
		const avatars = await frame.evaluate(() => ({
			group: (document.querySelector('#item-header-avatar img') || {}).src || '',
			admin: (document.querySelector('#group-admins img') || {}).src || '',
		}));
		check(avatars.group && !avatars.group.includes('/images/avatar-group.png'), `${style} preview: the group avatar is still the bundled one (${avatars.group})`);
		check(avatars.admin.includes('/images/avatar-member.png'), `${style} preview: the member avatar is not the bundled silhouette (${avatars.admin})`);
		check(await frame.evaluate((l) => !!document.getElementById(`buddy_classic_wp_adminbar_desktop_${l}-css`), layout), `${style} preview: the Toolbar layout ${layout} is not loaded`);
		await checkPage(frame, `${style} preview after reload`);
		check(await frame.evaluate(() => !!document.querySelector('#masthead .buddy-classic-header-banner a[href="https://example.com/banner"] img[alt="Test banner"]')), `${style} preview: the header banner is missing`);
		// The sign-up button is for visitors, but the preview always shows it.
		check(await frame.evaluate(() => (document.querySelector('.buddy-classic-header-cta-nav a') || {}).textContent === 'Test sign up'), `${style} preview: the sign-up button is missing`);
		check(await radiusActive(), `${style}: the corner control is hidden after the preview reloaded`);
		// Next to the bar as wide as the page, with its corners.
		check((await frame.evaluate(() => getComputedStyle(document.querySelector('.buddy-classic-header-cta-nav a')).borderTopLeftRadius)) === '12px', `${style} preview: the sign-up button does not have the bar's corners`);

		// Selective refresh of the header extras: the button text and the phone logo.
		await frame.evaluate(() => { window.buddyClassicNoReload = true; });
		await set('buddy_classic_header_cta_text', 'Test join');
		await set('buddy_classic_logo_phone', true);
		await partial(() => (document.querySelector('.buddy-classic-header-cta-nav a') || {}).textContent === 'Test join' && (document.querySelector('.buddy-classic-header-cta-phone a') || {}).textContent === 'Test join', null, `${style} preview: the sign-up button text did not update`);
		await partial((u) => { const i = document.querySelector('#mobile-header a.mobile-site-logo img'); return i && i.src === u; }, LOGO, `${style} preview: the phone logo did not update`);
		check(await frame.evaluate(() => window.buddyClassicNoReload === true), `${style}: the header extras reloaded the preview instead of a selective refresh`);

		// The fields of the header extras follow their box at once, both ways,
		// without waiting for the preview (customizer-controls.js). Read in the
		// same tick as the change, so a later reload cannot answer for it.
		const DEPENDENT = {
			buddy_classic_logo_phone: ['buddy_classic_logo_phone_image'],
			buddy_classic_header_banner: ['buddy_classic_header_banner_image', 'buddy_classic_header_banner_link', 'buddy_classic_header_banner_alt'],
			buddy_classic_header_cta: ['buddy_classic_header_cta_text', 'buddy_classic_header_cta_link'],
		};
		const follow = await page.evaluate((deps) => {
			const out = {};
			for (const [parent, children] of Object.entries(deps)) {
				wp.customize(parent).set(false);
				out[parent + ' off'] = children.filter((c) => wp.customize.control(c).active());
				wp.customize(parent).set(true);
				out[parent + ' on'] = children.filter((c) => !wp.customize.control(c).active());
			}
			return out;
		}, DEPENDENT);
		for (const [when, wrong] of Object.entries(follow)) {
			check(!wrong.length, `${style}: with ${when}, these fields ${when.endsWith(' on') ? 'stay hidden' : 'still show'}: ${wrong.join(', ')}`);
		}

		// Publish, then check the front end.
		await page.evaluate(() => wp.customize.previewer.save());
		await page.waitForFunction(() => wp.customize.state('saved').get() && !wp.customize.state('saving').get(), null, { timeout: 30000 });
		const front = await ctx.newPage();
		front.on('pageerror', (e) => errors.push('front end: ' + e.message));
		await front.goto(URL + PAGE);
		const f = front.mainFrame();
		await checkPage(f, `${style} front end`);
		const fe = await front.evaluate(() => ({
			footer: (document.querySelector('.footer-credits') || {}).innerHTML || '',
			logo: (document.querySelector('#masthead #logo img') || {}).src || '',
			facebook: !!document.querySelector('#footer-icons a.link-facebook'),
			group: (document.querySelector('#item-header-avatar img') || {}).src || '',
			admin: (document.querySelector('#group-admins img') || {}).src || '',
			banner: !!document.querySelector('#masthead .buddy-classic-header-banner img[alt="Test banner"]'),
			cta: !!document.querySelector('.buddy-classic-header-cta'),
			phoneLogo: (document.querySelector('#mobile-header a.mobile-site-logo img') || {}).src || '',
			radius: getComputedStyle(document.querySelector('.main-navigation')).borderTopLeftRadius,
		}));
		check(fe.radius === '12px', `${style} front end: the bar's corners are ${fe.radius}, expected 12px`);
		check(fe.banner, `${style} front end: the header banner is missing`);
		check(!fe.cta, `${style} front end: the sign-up button shows to a logged-in member`);
		check(fe.phoneLogo === LOGO, `${style} front end: the phone logo is "${fe.phoneLogo}"`);
		check(fe.footer.includes('Test footer ' + year) && !fe.footer.includes('Powered by'), `${style} front end: footer is "${fe.footer.trim()}"`);
		check(fe.logo === LOGO, `${style} front end: logo is "${fe.logo}"`);
		check(fe.facebook, `${style} front end: the Facebook link is missing`);
		check(fe.group && !fe.group.includes('/images/avatar-group.png'), `${style} front end: the group avatar is still the bundled one`);
		check(fe.admin.includes('/images/avatar-member.png'), `${style} front end: the member avatar is not the bundled silhouette`);
		check(await front.evaluate((l) => !!document.getElementById(`buddy_classic_wp_adminbar_desktop_${l}-css`), layout), `${style} front end: the Toolbar layout ${layout} is not loaded`);

		// Custom avatar pictures.
		wp('theme', 'mod', 'set', 'buddy_classic_group_avatar', 'custom');
		wp('theme', 'mod', 'set', 'buddy_classic_group_avatar_image', LOGO.replace('avatar-group', 'avatar-member'));
		await front.reload();
		check((await front.evaluate(() => (document.querySelector('#item-header-avatar img') || {}).src || '')).includes('/images/avatar-member.png'), `${style} front end: the custom group avatar is not used`);
		wp('theme', 'mod', 'remove', 'buddy_classic_group_avatar_image');

		errors.forEach((e) => check(false, `${style}: JavaScript error: ${e}`));
		newLogLines(logFrom).forEach((l) => check(false, `${style}: debug.log: ${l.replace(/^\[[^\]]*\] /, '').slice(0, 300)}`));
		await ctx.close();
		cleanup();
	}
} finally {
	await browser.close();
	cleanup();
	if (before) {
		wp('theme', 'mod', 'set', 'buddy_classic_style', before);
	} else {
		wp('theme', 'mod', 'remove', 'buddy_classic_style');
	}
}

console.log(`${checks} checks, ${failures} failures`);
process.exit(failures ? 1 : 0);
