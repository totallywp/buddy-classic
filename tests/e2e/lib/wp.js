// WP-CLI helpers for the end-to-end tests.
//
// Every call goes through WP_CLI_BIN (default: the local dev wrapper
// ../../../../dev/wp next to the site, then a bare `wp`). PHP snippets run
// with `wp eval-file -`, so several steps cost one WP-CLI start.

import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));

/** The theme folder (the repo root). */
export const THEME_DIR = path.resolve(here, '../../..');

/** The WP-CLI binary. */
export const WP_CLI = (() => {
	if (process.env.WP_CLI_BIN) {
		return process.env.WP_CLI_BIN;
	}
	const local = path.resolve(THEME_DIR, '../../../../dev/wp');
	return fs.existsSync(local) ? local : 'wp';
})();

// Every WP-CLI call boots WordPress; without a warm opcache that costs about
// 1.7 s, with PHP's opcache file cache about 0.7 s. PHP reads extra ini files
// from PHP_INI_SCAN_DIR (even with -c), so point it at one that turns the file
// cache on. Child processes (composer test, test-update, customizer.mjs)
// inherit it. The cache lives in test-results/ (git-ignored) and checks file
// timestamps, so edited PHP files are picked up.
(() => {
	const dir = path.join(THEME_DIR, 'test-results', 'php');
	const cache = path.join(dir, 'opcache');
	try {
		fs.mkdirSync(cache, { recursive: true });
		fs.writeFileSync(path.join(dir, 'zz-e2e-opcache.ini'), `opcache.file_cache="${cache}"\n`);
		const current = process.env.PHP_INI_SCAN_DIR;
		if (!current || !current.split(':').includes(dir)) {
			// A leading ':' keeps PHP's compiled-in scan dir as well.
			process.env.PHP_INI_SCAN_DIR = (current ? current : '') + ':' + dir;
		}
	} catch (e) {
		// Only slower without it.
	}
})();

/**
 * The site address, without a trailing slash: SITE_URL, else the site's own
 * home URL from WP-CLI (so the tests follow whichever site WP_CLI_BIN points
 * at), else the Local site. Saved in SITE_URL so workers and child processes
 * don't ask again.
 */
export const SITE_URL = (() => {
	if (!process.env.SITE_URL) {
		let home = '';
		try {
			const out = execFileSync(WP_CLI, ['option', 'get', 'home'], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] });
			home = (out.split('\n').map((l) => l.trim()).filter((l) => /^https?:\/\//.test(l)).pop() || '');
		} catch (e) {
			// Falls back below.
		}
		process.env.SITE_URL = home || 'http://buddyboss-27.local';
	}
	return process.env.SITE_URL.replace(/\/$/, '');
})();

/**
 * Runs WP-CLI and returns its output (trimmed).
 *
 * @param {...string} args WP-CLI arguments.
 * @returns {string}
 */
export function wp(...args) {
	return execFileSync(WP_CLI, args, { encoding: 'utf8', stdio: ['pipe', 'pipe', 'pipe'], maxBuffer: 64 * 1024 * 1024 }).trim();
}

/**
 * Runs WP-CLI and ignores a failure (for cleanup).
 *
 * @param {...string} args WP-CLI arguments.
 * @returns {string}
 */
export function wpQuiet(...args) {
	try {
		return wp(...args);
	} catch (e) {
		return '';
	}
}

/**
 * Runs PHP inside WordPress and returns what it echoes as JSON.
 *
 * The code gets `$args` (the decoded `args`) and must `return` a value; the
 * value comes back decoded.
 *
 * @param {string} code      PHP code (no opening tag).
 * @param {*}      args      Any JSON value, available as $args.
 * @param {string[]} extra   Extra WP-CLI arguments (for example --skip-plugins).
 * @returns {*}
 */
export function php(code, args = null, extra = []) {
	const marker = '@@BC_E2E@@';
	const src = `<?php $args = json_decode( base64_decode( '${Buffer.from(JSON.stringify(args)).toString('base64')}' ), true );\n` +
		`$bc_e2e_result = ( function () use ( $args ) { ${code}\n } )();\n` +
		`echo "\\n${marker}" . wp_json_encode( $bc_e2e_result );`;
	const out = execFileSync(WP_CLI, ['eval-file', '-', ...extra], { input: src, encoding: 'utf8', stdio: ['pipe', 'pipe', 'pipe'], maxBuffer: 64 * 1024 * 1024 });
	const i = out.lastIndexOf(marker);
	if (i < 0) {
		throw new Error('No result from PHP: ' + out.slice(-2000));
	}
	return JSON.parse(out.slice(i + marker.length).trim());
}

const cookieCache = new Map();

/**
 * Logged-in cookies for a user (a real session, so nonces work), in
 * Playwright's format.
 *
 * @param {number} userId User id.
 * @returns {object[]}
 */
export function cookiesFor(userId) {
	// One session per user and process is enough (it lasts 6 hours).
	if (cookieCache.has(userId)) {
		return cookieCache.get(userId);
	}
	const pairs = php(
		`$id = (int) $args; $m = WP_Session_Tokens::get_instance( $id ); $e = time() + 6 * HOUR_IN_SECONDS; $t = $m->create( $e );
		return array(
			LOGGED_IN_COOKIE => wp_generate_auth_cookie( $id, $e, 'logged_in', $t ),
			AUTH_COOKIE => wp_generate_auth_cookie( $id, $e, 'auth', $t ),
			SECURE_AUTH_COOKIE => wp_generate_auth_cookie( $id, $e, 'secure_auth', $t ),
		);`,
		userId
	);
	const cookies = Object.entries(pairs).map(([name, value]) => ({ name, value, url: SITE_URL + '/' }));
	cookieCache.set(userId, cookies);
	return cookies;
}

let counter = 0;

/**
 * A unique, lower-case name for test data.
 *
 * @param {string} prefix Prefix.
 * @returns {string}
 */
export function uniq(prefix) {
	counter++;
	return `${prefix}${Date.now().toString(36)}${process.pid.toString(36)}${counter}`.toLowerCase();
}

/**
 * Creates members (subscribers with an xprofile name and a password), returns
 * [{ id, login, pass, slug, url }].
 *
 * @param {number} n      How many.
 * @param {string} prefix Login prefix.
 * @returns {object[]}
 */
export function createMembers(n, prefix = 'e2e') {
	const logins = Array.from({ length: n }, () => uniq(prefix));
	return php(
		`$out = array();
		foreach ( $args as $login ) {
			$pass = 'Pw-' . $login . '-9x!';
			$id = wp_insert_user( array( 'user_login' => $login, 'user_pass' => $pass, 'user_email' => $login . '@example.invalid', 'display_name' => 'E2E ' . $login, 'role' => 'subscriber' ) );
			if ( is_wp_error( $id ) ) { throw new Exception( $id->get_error_message() ); }
			if ( function_exists( 'xprofile_set_field_data' ) ) { xprofile_set_field_data( 1, $id, 'E2E ' . $login ); }
			if ( function_exists( 'bp_update_user_last_activity' ) ) { bp_update_user_last_activity( $id ); }
			$u = get_userdata( $id );
			$out[] = array( 'id' => $id, 'login' => $login, 'pass' => $pass, 'slug' => $u->user_nicename, 'url' => function_exists( 'bp_members_get_user_url' ) ? untrailingslashit( bp_members_get_user_url( $id ) ) : '' );
		}
		return $out;`,
		logins
	);
}

/**
 * Deletes users and everything they posted (activity, groups they created,
 * forum posts, messages, uploads).
 *
 * @param {number[]} ids User ids.
 */
export function deleteUsers(ids) {
	ids = ids.filter(Boolean);
	if (!ids.length) {
		return;
	}
	php(
		`require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $args as $id ) {
			$id = (int) $id;
			if ( ! get_userdata( $id ) ) { continue; }
			if ( function_exists( 'groups_get_groups' ) ) {
				$g = groups_get_groups( array( 'user_id' => $id, 'per_page' => 100, 'show_hidden' => true ) );
				foreach ( $g['groups'] as $group ) { if ( (int) $group->creator_id === $id ) { groups_delete_group( $group->id ); } }
			}
			foreach ( get_posts( array( 'author' => $id, 'post_type' => 'any', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $p ) { wp_delete_post( $p, true ); }
			foreach ( get_posts( array( 'author' => $id, 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $p ) { wp_delete_attachment( $p, true ); }
			if ( function_exists( 'bp_core_delete_existing_avatar' ) ) { bp_core_delete_existing_avatar( array( 'item_id' => $id, 'object' => 'user' ) ); }
			wp_delete_user( $id );
		}
		return true;`,
		ids
	);
}

/**
 * Reads an option, or null when it does not exist.
 *
 * @param {string} name Option name.
 * @returns {*}
 */
export function getOption(name) {
	return php('$m = new stdClass(); $v = get_option( $args, $m ); return $v === $m ? null : $v;', name);
}

/**
 * Sets (value) or deletes (null) options in one call.
 *
 * @param {object} map Option name => value or null.
 */
export function setOptions(map) {
	php('foreach ( $args as $k => $v ) { if ( null === $v ) { delete_option( $k ); } else { update_option( $k, $v ); } } return true;', map);
}

/**
 * Sets the Buddy Classic style ('default' or 'classic-306').
 *
 * @param {string} style Style.
 */
export function setStyle(style) {
	php("if ( 'default' === $args ) { remove_theme_mod( 'buddy_classic_style' ); } else { set_theme_mod( 'buddy_classic_style', $args ); } return true;", style);
}

/**
 * Sets the Buddy Classic Extras modules (merged into the current settings).
 *
 * @param {object} modules For example { wall: true, photos: false }.
 */
export function setExtrasModules(modules) {
	php("$s = get_option( 'bc_extras_settings', array() ); $s = is_array( $s ) ? $s : array(); update_option( 'bc_extras_settings', array_merge( $s, $args ) ); return true;", modules);
}

/** The path of wp-content/debug.log. */
export const DEBUG_LOG = path.resolve(THEME_DIR, '../../debug.log');

/** A small JPEG for uploads (400x300). */
export const PHOTO = path.resolve(here, '../fixtures/photo.jpg');
