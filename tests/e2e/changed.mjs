// npm run test:changed: the quick tier, plus the release-tier specs for the
// risky areas that changed since origin/main (committed, staged, unstaged
// and untracked files, in this repo and in CommunityKit next to it). A change
// in CommunityKit adds the theme's specs that test the plugin inside the
// theme; the plugin's own tests are run in its repo (its npm run test:changed).
//
// The mapping is the table below: a path pattern and the specs it needs. A
// page spec (visitor, member, forums, extras, layout) then runs in every
// style and width of the release tier; a site spec in the `site` project.
// Usage: npm run test:changed [-- --base <ref>]
//
// npm run test:patch is the same with --base last-release: each repo is
// compared with its own newest release tag. It is the check before a patch
// release (AGENTS.md, "Releases").

import { execFileSync, spawnSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const THEME = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const PLUGIN = path.resolve(THEME, '../../plugins/communitykit-for-buddypress');
const i = process.argv.indexOf('--base');
const BASE = i > 0 ? process.argv[i + 1] : 'origin/main';

// [repo, path pattern, specs of the theme's suite]
const MAP = [
	['theme', /^inc\/class-buddy-classic-updater\.php$|^\.github\/scripts\/|^\.distignore$|^tests\/update\//, ['updates']],
	['theme', /^inc\/customizer\/|^js\/customizer\.js$|^tests\/visual\/customizer\.mjs$|^inc\/avatars\.php$|^inc\/admin|^inc\/class-buddy-classic-admin/, ['admin']],
	['theme', /^inc\/class-buddy-classic-(migration|cli)\.php$|^inc\/deprecated\.php$|^tests\/integration\//, ['migration']],
	['theme', /^inc\/extras\.php$|^css\/(styles\/[^/]+\/)?extras\.css$/, ['extras', 'admin']],
	['theme', /^inc\/(extras\.php$|slides\/)|^css\/slides\.css$|^js\/slider\.js$|^template-parts\/slides\.php$|^content-slides\.php$/, ['slides']],
	['theme', /^bbpress\/|^css\/(styles\/[^/]+\/)?bbpress\.css$/, ['forums', 'visitor']],
	['theme', /^buddypress\/|^inc\/bp-legacy\/|^css\/(styles\/[^/]+\/)?buddypress\.css$|^js\/buddypress\.js$/, ['member', 'visitor']],
	['theme', /^inc\/init\.php$|^functions\.php$|^inc\/theme-functions\.php$/, ['resilience']],
	['theme', /^[^/]+\.php$|^template-parts\/|^css\/|^js\//, ['visitor']],
	['plugin', /./, ['extras', 'migration']],
];

function changed(dir) {
	if (!fs.existsSync(path.join(dir, '.git'))) {
		return [];
	}
	const git = (...a) => execFileSync('git', ['-C', dir, ...a], { encoding: 'utf8' }).split('\n').filter(Boolean);
	let base = BASE;
	try {
		if ('last-release' === BASE) {
			base = git('describe', '--tags', '--abbrev=0', '--match', 'v*')[0];
			console.log(`${path.basename(dir)}: compared with its last release, ${base}.`);
		}
		return [...new Set([...git('diff', '--name-only', base), ...git('ls-files', '--others', '--exclude-standard')])];
	} catch (e) {
		console.log(`${dir}: cannot compare with ${base}; only uncommitted changes count.`);
		return [...new Set([...git('diff', '--name-only', 'HEAD'), ...git('ls-files', '--others', '--exclude-standard')])];
	}
}

const files = { theme: changed(THEME), plugin: changed(PLUGIN) };
const specs = new Set();
for (const [repo, re, add] of MAP) {
	const hits = files[repo].filter((f) => re.test(f));
	if (hits.length) {
		add.forEach((s) => specs.add(s));
		console.log(`${repo}: ${hits.slice(0, 3).join(', ')}${hits.length > 3 ? ', …' : ''} → ${add.join(', ')}`);
	}
}

const run = (cmd, args, env = {}) => {
	console.log(`\n$ ${cmd} ${args.join(' ')}`);
	const r = spawnSync(cmd, args, { cwd: THEME, stdio: 'inherit', env: { ...process.env, ...env } });
	return r.status === 0;
};

let ok = run('npx', ['playwright', 'test', '-c', 'tests/e2e/playwright.config.js'], { E2E_TIER: 'quick' });
if (specs.size) {
	ok = run('npx', ['playwright', 'test', '-c', 'tests/e2e/playwright.config.js', ...[...specs].map((s) => `specs/${s}.spec.js`)], { E2E_TIER: 'release' }) && ok;
} else {
	console.log('\nNo risky area changed: the quick tier is enough.');
}
process.exit(ok ? 0 : 1);
