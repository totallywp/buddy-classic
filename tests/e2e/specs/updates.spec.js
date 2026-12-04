// The update path from one release to the next, for the theme and the plugin:
// tests/update/run.sh of each repo (composer test-update) builds two
// releases, serves them like GitHub on 127.0.0.1:8080 and updates a scratch
// copy through WordPress. Port 8080 must be free.

import { spawnSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { test, expect } from '../lib/fixtures.js';
import { THEME_DIR, WP_CLI, php } from '../lib/wp.js';

const PLUGIN_DIR = path.resolve(THEME_DIR, '../../plugins/buddy-classic-extras');

// The PHP binary for the builds: PHP from the environment, else the one WP-CLI runs on.
const PHP_BIN = process.env.PHP || php('return PHP_BINARY;');

function testUpdate(dir) {
	const run = spawnSync('composer', ['test-update'], {
		cwd: dir,
		env: { ...process.env, WP_CLI_BIN: WP_CLI, PHP: PHP_BIN },
		encoding: 'utf8',
		timeout: 900000,
	});
	const out = run.stdout + run.stderr;
	console.log(out.split('\n').filter((l) => /passed|failed|FAIL/i.test(l)).slice(-5).join('\n'));
	return { status: run.status, out };
}

test.describe.configure({ timeout: 900000 });

// The update checks also make WordPress core ask WordPress.org about every
// other installed theme and plugin. When that request fails (network), core
// logs this warning; it says nothing about Buddy Classic's updater, whose own
// checks run against the local server.
const WPORG_DOWN = /wp_update_(plugins|themes)\(\): An unexpected error occurred\..*WordPress could not establish a secure connection to WordPress\.org/;

test('theme: update from one GitHub release to the next (composer test-update)', async ({ guard }) => {
	guard.allow(WPORG_DOWN);
	const { status, out } = testUpdate(THEME_DIR);
	expect(status, out).toBe(0);
	expect(out).toMatch(/All update-path checks passed/);
});

test('plugin: update from one GitHub release to the next (composer test-update)', async ({ guard }) => {
	guard.allow(WPORG_DOWN);
	test.skip(!fs.existsSync(path.join(PLUGIN_DIR, 'composer.json')), 'Buddy Classic Extras repo not found next to the theme');
	const { status, out } = testUpdate(PLUGIN_DIR);
	expect(status, out).toBe(0);
	expect(out).toMatch(/All update-path checks passed/);
});
