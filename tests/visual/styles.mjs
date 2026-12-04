// Visual smoke test of the theme styles (Customizer > Style).
//
// For each style it sets the theme mod with WP-CLI, then loads the key pages
// in Chromium at 1440 and 390 pixels wide, logged out and as an administrator,
// and fails on:
//   - a JavaScript error (uncaught exception or console error),
//   - a PHP error printed in the page (Fatal error, Warning, Notice, ...),
//   - a new PHP Fatal/Warning/Notice/Deprecated line in wp-content/debug.log,
//   - an HTTP status other than 200 (404 for the not-found page),
//   - a style stylesheet missing from the page, or the wrong body class.
// It restores the style that was set before. Screenshots are saved when
// SHOTS=<dir> is set; there is no pixel comparison.
//
// Needs Buddy Classic active with BuddyPress and bbPress, an administrator
// with ID 1 (ADMIN_ID to change it), and a forum topic "first-topic" (TOPIC
// to change the path). Gravatar requests are answered locally.
//
// Usage: WP_CLI_BIN=/path/to/wp npm run test-visual
//        STYLES="classic-306" limits the styles; SITE_URL overrides the address.

import { chromium } from 'playwright';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const WP = process.env.WP_CLI_BIN || 'wp';
const wp = (...args) => execFileSync(WP, args, { encoding: 'utf8', stdio: ['pipe', 'pipe', 'ignore'] }).trim();
const evalPhp = (code) => wp('eval', code).split('\n').pop();

const URL = (process.env.SITE_URL || wp('option', 'get', 'home')).replace(/\/$/, '');
const ADMIN_ID = parseInt(process.env.ADMIN_ID || '1', 10);
const ADMIN = evalPhp(`echo get_userdata(${ADMIN_ID})->user_nicename;`);
const STYLES = (process.env.STYLES || 'default classic-306').split(/\s+/).filter(Boolean);
const SHOTS = process.env.SHOTS || '';
const LOG = evalPhp('echo WP_CONTENT_DIR . "/debug.log";');

const PAGES = {
	home: '/',
	post: '/hello-world/',
	page: '/sample-page/',
	activity: '/activity/',
	'member-activity': `/members/${ADMIN}/`,
	'member-profile': `/members/${ADMIN}/profile/`,
	'member-settings': `/members/${ADMIN}/settings/`,
	members: '/members/',
	groups: '/groups/',
	forums: '/forums/',
	topic: process.env.TOPIC || '/forums/topic/first-topic/',
	search: '/?s=hello',
	404: '/buddy-classic-visual-test-404/',
};
const LOGGED_IN_ONLY = new Set(['member-settings']);

// A logged-in session for the administrator, so pages render as for a real user.
const cookieHeader = evalPhp(
	`$m = WP_Session_Tokens::get_instance(${ADMIN_ID}); $e = time() + 3600; $t = $m->create($e);` +
	` echo LOGGED_IN_COOKIE . "=" . wp_generate_auth_cookie(${ADMIN_ID}, $e, "logged_in", $t) . "; " . AUTH_COOKIE . "=" . wp_generate_auth_cookie(${ADMIN_ID}, $e, "auth", $t);`
);
const cookies = cookieHeader.split(/;\s*/).map((p) => {
	const i = p.indexOf('=');
	return { name: p.slice(0, i), value: p.slice(i + 1), url: URL + '/' };
});

const logSize = () => (fs.existsSync(LOG) ? fs.statSync(LOG).size : 0);
const newLogLines = (from) => {
	if (!fs.existsSync(LOG) || fs.statSync(LOG).size <= from) {
		return [];
	}
	const fd = fs.openSync(LOG, 'r');
	const buf = Buffer.alloc(fs.statSync(LOG).size - from);
	fs.readSync(fd, buf, 0, buf.length, from);
	fs.closeSync(fd);
	return buf.toString('utf8').split('\n').filter((l) => /PHP (Fatal|Parse|Warning|Notice|Deprecated)/.test(l));
};

let failures = 0;
let checks = 0;
const fail = (msg) => {
	failures++;
	console.log('  FAIL ' + msg);
};

// The style set before the test, restored at the end ('' when none was set).
const before = evalPhp('echo (string) get_theme_mod( "buddy_classic_style", "" );');

const browser = await chromium.launch();
try {
	for (const style of STYLES) {
		wp('theme', 'mod', 'set', 'buddy_classic_style', style);
		console.log(`== Style: ${style}`);
		for (const who of ['out', 'in']) {
			for (const width of [1440, 390]) {
				const phone = width < 500;
				const ctx = await browser.newContext({ viewport: { width, height: 900 }, isMobile: phone, hasTouch: phone });
				await ctx.route(/gravatar\.com/, (r) => r.fulfill({ status: 404, body: '' }));
				if (who === 'in') {
					await ctx.addCookies(cookies);
				}
				const page = await ctx.newPage();
				let errors = [];
				page.on('pageerror', (e) => errors.push('JavaScript error: ' + e.message));
				page.on('console', (m) => {
					if (m.type() === 'error' && !/gravatar|Failed to load resource/.test(m.text())) {
						errors.push('console error: ' + m.text());
					}
				});
				for (const [name, p] of Object.entries(PAGES)) {
					if (who === 'out' && LOGGED_IN_ONLY.has(name)) {
						continue;
					}
					const label = `${style} ${who} ${width} ${name}`;
					errors = [];
					checks++;
					const logFrom = logSize();
					const res = await page.goto(URL + p, { waitUntil: 'load' });
					await page.waitForTimeout(300);
					const expected = name === '404' ? 404 : 200;
					if (!res || res.status() !== expected) {
						fail(`${label}: HTTP ${res ? res.status() : 'none'} (expected ${expected})`);
					}
					const html = await page.content();
					const php = html.match(/<b>(Fatal error|Warning|Notice|Deprecated|Parse error)<\/b>:[^<]*/);
					if (php) {
						fail(`${label}: PHP error in the page: ${php[0]}`);
					}
					const bodyClass = await page.evaluate(() => document.body.className);
					if (!bodyClass.split(' ').includes('buddy-classic-style-' + style)) {
						fail(`${label}: body class buddy-classic-style-${style} missing`);
					}
					if (style !== 'default') {
						const loaded = await page.evaluate((s) => [...document.querySelectorAll('link[rel=stylesheet]')].some((l) => l.href.includes('/css/styles/' + s + '/')), style);
						if (!loaded) {
							fail(`${label}: the ${style} stylesheets are not loaded`);
						}
					}
					errors.forEach((e) => fail(`${label}: ${e}`));
					newLogLines(logFrom).forEach((l) => fail(`${label}: debug.log: ${l.replace(/^\[[^\]]*\] /, '').slice(0, 300)}`));
					if (SHOTS) {
						fs.mkdirSync(path.join(SHOTS, style), { recursive: true });
						await page.screenshot({ path: path.join(SHOTS, style, `${name}-${width}-${who}.png`), fullPage: true });
					}
				}
				await ctx.close();
			}
		}
	}
} finally {
	await browser.close();
	if (before) {
		wp('theme', 'mod', 'set', 'buddy_classic_style', before);
	} else {
		wp('theme', 'mod', 'remove', 'buddy_classic_style');
	}
}

console.log(`${checks} page loads, ${failures} failures`);
process.exit(failures ? 1 : 0);
