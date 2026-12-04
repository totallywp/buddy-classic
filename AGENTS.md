# AGENTS.md

Notes for AI coding agents (and humans) working on Buddy Classic. Read this before changing code, checks or version numbers. This file is listed in `.distignore`, so it stays out of release zips.

## What this is

Buddy Classic is a community-maintained, GPL fork of the abandoned BuddyBoss 3.x theme for BuddyPress and bbPress. It is not affiliated with or endorsed by BuddyBoss.

- Classic (PHP template) WordPress theme. Requires PHP 7.4+, WordPress 6.4+, BuddyPress 12+ with the **legacy** template pack; bbPress is optional.
- Distributed through **GitHub releases only** (built so a later WordPress.org submission stays possible). Version stays `0.9.0` until the first public release, `1.0.0`.
- No build step: the release zip is the repo minus everything in `.distignore`.
- Wall, Photos and Slides are moving to the companion plugin **Buddy Classic Extras** (`buddy-classic-extras`). The theme must work, and degrade safely, without it.

## Fixed decisions

- Name "Buddy Classic"; slug, folder and text domain `buddy-classic`.
- Prefixes: `buddy_classic_` (functions, options, hooks, script/style handles), `Buddy_Classic_` (classes), `BUDDY_CLASSIC_` (constants). The inherited code still uses `buddyboss_`, `BuddyBoss_`, `BUDDYBOSS_`, `boss_` and `bboss_`; these are allowed in `phpcs.xml.dist` only until the rename (phase 02).
- Existing BuddyBoss 3.x sites must be able to switch to Buddy Classic and keep their settings and content. Migration copies, it never deletes.
- GPL: keep the original copyright and licence notices (`_license.txt`) and the "fork of BuddyBoss 3.x, not affiliated" credit. Don't add BuddyBoss branding anywhere new.

## Layout

| Path | What |
| --- | --- |
| `style.css`, `functions.php`, `*.php` | Theme header, bootstrap and WordPress templates |
| `buddyboss-inc/` | Theme code: setup (`init.php`), `theme-functions.php`, admin, Customizer, widgets, BP legacy loader, and the Wall/Photos/Slides modules |
| `buddypress/`, `bbpress/` | Template overrides for BuddyPress (legacy pack) and bbPress |
| `css/`, `js/`, `images/`, `languages/` | Assets and translations. Bundled third-party libraries are excluded from PHPCS |
| `tests/phpstan/bootstrap.php` | Constants defined at runtime, declared for PHPStan only |
| `composer.json`, `phpcs.xml.dist`, `phpstan.neon.dist`, `phpstan-baseline.neon` | Dev tooling (not shipped) |
| `.github/workflows/ci.yml` | CI: lint on PHP 7.4–8.4, PHPCS, PHPStan |

## Checks

Install the dev tools once with `composer install` (Composer is dev-only; `vendor/` is git-ignored, `composer.lock` is committed and pinned to the PHP 7.4 platform).

| Command | What it does |
| --- | --- |
| `composer lint` | `php -l` over every PHP file |
| `composer phpcs` | WordPress-Extra, WordPress-Docs (warnings), PHPCompatibilityWP (PHP 7.4+, WP 6.4+), text domain and prefixes. Fails on errors only |
| `composer phpcbf` | Auto-fix. Leaves out `Universal.Operators.StrictComparisons` (changes `==` to `===`) and `Squiz.PHP.EmbeddedPhp` (changes rendered HTML). Review the diff and commit it on its own |
| `composer phpstan` | PHPStan level 5 with the WordPress extension and `phpstan-baseline.neon`; scans BuddyPress and bbPress from `../../plugins/` |
| `composer check` | lint + phpcs + phpstan. Must pass before every commit |

CI runs the same commands on every push and pull request.

Rules for the checks:

- Don't weaken a check to make it pass. No blanket ignores. A `phpcs:ignore` needs the exact sniff code and a one-line reason.
- `phpcs.xml.dist` has a **temporary relaxations** block: inherited error codes demoted to warnings, each with its starting count and the phase that removes it. Only ever remove lines from that block.
- The PHPStan baseline may only shrink. Fix the code instead of adding entries. When fixes remove entries, regenerate it with `vendor/bin/phpstan analyse --generate-baseline phpstan-baseline.neon --memory-limit=2G`.
- PHPStan reads BuddyPress and bbPress from the plugin folders next to the theme. CI downloads the versions pinned in `ci.yml` (`BP_VERSION`, `BBP_VERSION`); keep them equal to the local ones, or the baseline drifts.

## Commits

- Small, logically separate commits on `main` with an imperative subject and a body that explains why.
- Keep purely mechanical commits (auto-formatting, mass renames) separate from behaviour changes.
- Don't rewrite history.

## Local development

- The theme folder on the dev site is a git checkout. **Never use the WordPress "Update" button or `wp theme update` for this theme**: WordPress replaces the whole folder, including `.git`.
- Run WP-CLI through the site's own wrapper (`dev/wp` in the local dev tools), not a bare `wp`, so it uses the site's PHP and database.
- Turn on `WP_DEBUG` and `WP_DEBUG_LOG` and check `wp-content/debug.log` after loading the pages you touched. New warnings caused by your change must be fixed.
- Theme Check: `wp theme-check run buddy-classic` (plugin `theme-check`; `--format=json` is also available; exit code 1 means REQUIRED findings). Run against a git checkout it also flags the dev files (`phpcs.xml.dist` etc.), which `.distignore` keeps out of the zip.

## Releases

Not set up yet. The release process (version numbers, tag, zip, updater) will be documented here before `1.0.0`.
