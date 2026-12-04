// Accessibility of the key pages with axe-core (WCAG 2.1 A and AA rules), in
// both styles, at desktop and phone width, logged out and as a member.
//
// The test fails on any serious or critical violation that is not listed in
// KNOWN below. KNOWN holds the issues that are not cheap to fix (each with
// its reason); remove an entry when it is fixed. Every finding, minor and
// moderate ones included, is written to axe.json in the test's output folder.

import AxeBuilder from '@axe-core/playwright';
import fs from 'node:fs';
import { test, expect } from '../lib/fixtures.js';
import { cookiesFor, createMembers, deleteUsers, php, setStyle, uniq } from '../lib/wp.js';
import { createForum, createGroup, deleteForum } from '../lib/data.js';

// Known serious/critical findings that are not cheap to fix, node by node.
// Each: the axe rule, the styles it applies to, a test on the node, and why
// it stays. Listed in the report of phase 09 and in AGENTS.md.
const KNOWN = [
	{
		id: 'color-contrast',
		styles: ['default'],
		test: (n) => /^#1[de]b4da$/i.test(n.data.bgColor || '') || /^#1[de]b4da$/i.test(n.data.fgColor || ''),
		reason: 'The default style\'s cyan brand colour (#1db4da): white text on the navigation bar, phone header and buttons, and cyan links on white or light grey (2.4:1). Changing it changes the theme\'s look, a design decision for the owner. Sites can pick darker colours in Customizer > Buddy Classic (layout and link colours).',
	},
	{
		id: 'color-contrast',
		styles: 'all',
		test: (n) => /^#qt_/.test(n.target),
		reason: 'WordPress core\'s quicktags toolbar of the bbPress editor (core CSS, 4.3:1).',
	},
	{
		id: 'color-contrast',
		styles: ['classic-306'],
		test: () => true,
		reason: 'Classic (3.0) reproduces the BuddyBoss 3.0.6 palette (light greys, white on blue gradients) on purpose; the contrast pass covered the default style.',
	},
	{
		id: 'link-name',
		styles: 'all',
		test: (n) => n.target === '#header-cover-image',
		reason: 'The empty cover-image link comes from BuddyPress\'s own legacy template (members|groups/single/cover-image-header.php), which the theme does not override.',
	},
];
const isKnown = (n, style) => KNOWN.some((k) => k.id === n.id && (k.styles === 'all' || k.styles.includes(style)) && k.test(n));

let M;
let group;
let forum;
const tag = uniq('a');

test.beforeAll(() => {
	[M] = createMembers(1, 'e2ey');
	group = createGroup(M.id, tag);
	forum = createForum(tag);
});

test.afterAll(() => {
	php('groups_delete_group( (int) $args ); return true;', group.id);
	deleteForum(forum.forum.id);
	deleteUsers([M.id]);
	setStyle('default');
});

const pages = () => ({
	home: '/',
	post: '/hello-world/',
	search: '/?s=hello',
	404: '/e2e-a11y-404/',
	register: '/register/',
	activity: '/activity/',
	members: '/members/',
	profile: M.url + '/',
	groups: '/groups/',
	group: group.url,
	forums: '/forums/',
	topic: forum.topic.url,
});

for (const style of ['default', 'classic-306']) {
	for (const [width, phone] of [[1440, false], [390, true]]) {
		test(`axe: ${style} at ${width}px`, async ({ browser, guard }, testInfo) => {
			setStyle(style);
			const found = [];
			for (const who of ['visitor', 'member']) {
				const ctx = await browser.newContext({ viewport: { width, height: 900 }, isMobile: phone, hasTouch: phone, baseURL: testInfo.project.use.baseURL });
				await guard.watch(ctx);
				if (who === 'member') {
					await ctx.addCookies(cookiesFor(M.id));
				}
				const page = await ctx.newPage();
				for (const [name, url] of Object.entries(pages())) {
					if (who === 'member' && name === 'register') {
						continue;
					}
					await page.goto(url);
					const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
					for (const v of results.violations) {
						for (const n of v.nodes) {
							found.push({ page: `${who} ${name}`, id: v.id, impact: v.impact, help: v.help, target: n.target.join(' '), data: ((n.any[0] || {}).data) || {}, html: n.html.slice(0, 200) });
						}
					}
				}
				await ctx.close();
			}
			fs.writeFileSync(testInfo.outputPath('axe.json'), JSON.stringify(found, null, 1));
			await testInfo.attach('axe', { path: testInfo.outputPath('axe.json'), contentType: 'application/json' });
			const summary = {};
			for (const f of found) {
				const k = `${f.impact} ${f.id}: ${f.help}`;
				summary[k] = summary[k] || new Set();
				summary[k].add(f.page);
			}
			console.log(`== ${style} ${width}px`);
			for (const [k, p] of Object.entries(summary)) {
				console.log(`  ${k} [${[...p].join(', ')}]`);
			}
			const blocking = found.filter((f) => ['serious', 'critical'].includes(f.impact) && !isKnown(f, style));
			expect(blocking.map((f) => `${f.page}: ${f.impact} ${f.id} (${f.help}) ${f.target} ${f.html}`)).toEqual([]);
		});
	}
}
