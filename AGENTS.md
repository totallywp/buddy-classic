# AGENTS.md

Notes for AI coding agents (and humans) working on Buddy Classic. Read this before changing code, checks, version numbers, the updater or the release workflow. It is meant to be enough to work on the theme and to cut releases without asking anyone. This file is listed in `.distignore`, so it stays out of release zips.

## One site, one folder (the owner's rule, 2026-12-19)

It comes before any other instruction in this repository or in a task brief:

- **One WordPress site.** Work and test on the one existing development site of this project: since 2026-12-21 the WordPress Studio site "Buddy Classic Dev" (see "Local development"). Never create another WordPress site or a copy of one: not for a test, not for CI, not for a second agent.
- **One folder.** Everything a task needs or produces (briefs, notes, reports, logs, scripts, screenshots, scratch files) stays inside this repository, in a git-ignored folder when it must not be committed. No work folders elsewhere on the machine. Remove scratch files when the task is done.
- **One writer.** One agent changes this repository at a time; others may read and review.
- **Parallel work only when the owner asks for it**, for that job only. Then each agent gets a git worktree in `.worktrees/<branch>` (git-ignored) without a site of its own and runs the code checks there. The main checkout, in the development site, is where branches are merged and tested in the browser, one at a time. Remove a worktree once its branch is merged.
- **Small checks often, the full suite once.** After a change: the code checks and the tests of what changed. The full suite runs once, before a release.
- If this stands in the way of a task, stop and ask the owner. Permission for an exception ends with that job: do not write it into a brief for another agent.

## What this is

Buddy Classic is a community-maintained, GPL fork of the abandoned BuddyBoss 4.x theme for BuddyPress and bbPress. It is not affiliated with or endorsed by BuddyBoss.

- Classic (PHP template) WordPress theme. Requires PHP 7.4+, WordPress 6.4+, BuddyPress 12+ with the **legacy** template pack (with any other pack `inc/admin.php` shows administrators a notice that cannot be dismissed; the theme does not force the pack, because the `buddypress-use-legacy` theme support leaves `bp_get_theme_package_id()` saying the other pack); bbPress is optional.
- Distributed through **GitHub releases only** (repo `totallywp/buddy-classic`; built so a later WordPress.org submission stays possible), and updates itself from them through the normal WordPress update screens. See "Releases" and "The updater contract" below. The version is in three places that must always be equal: `Version:` in `style.css`, `BUDDY_CLASSIC_VERSION` in `inc/init.php` and `Stable tag:` in `readme.txt`. The theme's own assets use the constant as their version. The migration has its own schema number (`Buddy_Classic_Migration::DB_VERSION`): raise it, and add the step, when a new release needs to copy more data.
- No build step: the release zip is the repo minus everything in `.distignore`.
- **Slides**, the homepage slideshow, are the theme's own since 1.4.0 (`inc/slides/`), unless a Buddy Extras that still has them is active.
- The Wall lives in the plugin **Buddy Extras** (social features for BuddyPress communities: member Walls with likes, reactions, polls, post editing, privacy and safety tools; it works with any theme and both template packs). Photos were in it up to its 1.6.0 (later versions leave Photos to another plugin, which answers to the same function names; this repository is public and calls it "the plugin that runs Photos"). Buddy Extras is its own git repo in `wp-content/plugins/buddy-extras`, with its own `AGENTS.md`. It was called Buddy Classic Extras (`buddy-classic-extras`, code prefix `bc_extras_`) until its 1.3.0, released together with the theme's 1.3.0 on 2026-12-14; the theme calls only the new names. The plugin's stored names (options such as `bc_extras_settings`, meta keys, tables, query arguments) kept their `bc_extras_` values, so tests and the migration still use those. The theme must work, and degrade safely, without it. See "The plugin split" below.

## Fixed decisions

- Name "Buddy Classic"; slug, folder and text domain `buddy-classic`.
- Prefixes: `buddy_classic_` (functions, options, theme mods, hooks, script/style handles, global variables), `Buddy_Classic_` (classes), `BUDDY_CLASSIC_` (constants). PHPCS enforces them. The old `buddyboss_`, `BuddyBoss_`, `BUDDYBOSS_`, `boss_` and `bboss_` names may only appear in `inc/deprecated.php` (back-compat) and `inc/class-buddy-classic-migration.php` (old keys it reads).
- CSS classes and ids and JavaScript globals that carried the BuddyBoss name were renamed in phase 04: Wall, Photos and Slides use neutral names (`#photos-grid`, `.photos-picture`, `body.wall-active`, `.slides-container`), theme-wide ones the `buddy-classic-` prefix, JS globals `BuddyClassic` (`window.BuddyClassic`, `BuddyClassic_is_mobile`). The README has the full map for child themes; add to it when renaming another class or global. `window.BuddyBoss` and `BuddyBoss_is_mobile` stay as deprecated aliases in the JS. Other CSS classes and ids are unchanged, as are sidebar ids and menu-location ids, so child-theme CSS, widgets and menus survive a theme switch. A class or id is shared by PHP templates, CSS and JS: rename every side in the same commit.
- Existing BuddyBoss 3.x and 4.x sites must be able to switch to Buddy Classic and keep their settings and content. Migration copies, it never deletes, and never overwrites a value already set in Buddy Classic (`Buddy_Classic_Migration`, see below). The one in-place change is core's Settings > Discussion default avatar (a single option): BuddyBoss 3.x's "BuddyBoss Man" URL becomes the bundled silhouette, and the old value is kept in `buddy_classic_migrated_avatar_default`.
- Child themes for BuddyBoss 3.x and 4.x keep working once their `Template:` is `buddy-classic`: old hooks, pluggable functions, the main helper functions, constants, globals, style/script handles (as aliases) and 4.x's `BuddyBossOptions` are kept in `inc/deprecated.php`. Add to that file when renaming anything else a child theme could use; never remove from it without a deprecation period.
- **Slides belong to the theme** (the owner's decision, 19 December 2026), although WordPress.org calls post types and shortcodes plugin territory. Their stored names never change: post type and image size `buddy_classic_slides`, the meta keys `_subtitle`, `_text` and `_url`, the options `buddy_classic_migrated_slide_ids` (ours) and `bc_extras_migrated_slide_ids` (the plugin's: read it, never write it). The markup, ids and classes of the slideshow are those the plugin printed. The theme never deletes a slide.
- **The theme never declares a `buddy_extras_` or `bc_extras_` function** outside `inc/slides/slides-old-names.php`, which is loaded on `template_redirect` only. An older Buddy Extras declares its functions without asking, and WordPress loads a plugin in the request that activates it, after the theme: a name of ours would stop the site with "Cannot redeclare".
- GPL: keep the original copyright and licence notices (`_license.txt`) and the "fork of BuddyBoss 4.x, not affiliated" credit. Don't add BuddyBoss branding anywhere new.
- Every bundled third-party file (JS, CSS, fonts, images) and every remote resource is listed in `LICENSES.md` with origin, version and licence. Update it when adding, upgrading or removing one; only GPL-compatible licences.

## Layout

| Path | What |
| --- | --- |
| `style.css`, `functions.php`, `*.php` | Theme header, bootstrap and WordPress templates |
| `readme.txt` | WordPress-format readme with the copyright notice (ships in the zip; `README.md` does not) |
| `inc/` | Theme code: setup (`init.php`), `theme-functions.php`, admin, Customizer, widgets, BP legacy loader (`bp-legacy/`), and the Buddy Extras integration (`extras.php`). One class per file, named `class-buddy-classic-*.php` and required by the loader next to it (`init.php` loads `class-buddy-classic-theme.php`) |
| `inc/deprecated.php` | Back-compat for BuddyBoss 3.x and 4.x child themes (old hooks, functions, constants, globals, handles). Loaded first |
| `inc/class-buddy-classic-migration.php`, `inc/class-buddy-classic-cli.php` | Migration of BuddyBoss 3.x and 4.x theme settings (4.x's Custom CSS goes to Additional CSS; its settings without an equivalent are reported as "no equivalent") and, while the theme runs them, of the slides; and the `wp buddy-classic migrate` command (`--revert-slides` gives the slides their old post type back) |
| `css/extras.css` | The theme's look for Photos (button, progress bar, grid, the photo posts' Album button) and for the slideshow (the photo viewer is styled by the plugin that runs Photos alone). Loaded while the plugin is active, and on a page with the theme's own slideshow |
| `inc/slides/`, `template-parts/slides.php`, `content-slides.php`, `css/slides.css`, `js/slider.js` | Slides: the post type with its meta boxes, the switch, the shortcodes and the slideshow; its markup; where the front page asks for it; its own stylesheet and script. Loaded on pages with a slideshow only |
| `inc/styles.php`, `css/styles/<style>/` | Styles (Customizer > Buddy Classic > Style): `default` uses `css/`; `classic-306` ("Classic (3.0)") loads its own copies of the stylesheets from `css/styles/classic-306/` plus `classic-306.css`, the layer that adapts 3.0.6's CSS to the current markup. See "Styles" below |
| `template-parts/<style>/` | The few template parts where a style's markup must differ (only `classic-306/entry-meta.php`) |
| `buddypress/`, `bbpress/` | Template overrides for BuddyPress (legacy pack) and bbPress |
| `css/`, `js/`, `images/` | Assets. Bundled third-party libraries are excluded from PHPCS |
| `languages/buddy-classic.pot` | Translation template. Regenerate after changing strings, from the theme folder: `$WP_CLI_BIN i18n make-pot "$PWD" "$PWD/languages/buddy-classic.pot" --slug=buddy-classic --domain=buddy-classic --exclude=vendor,tests,dev,.work,.phpstan-cache,node_modules,build --headers='{"Report-Msgid-Bugs-To":"https://github.com/totallywp/buddy-classic/issues"}'` |
| `tests/phpstan/bootstrap.php` | Constants defined at runtime, declared for PHPStan only |
| `tests/integration/` | WP-CLI integration tests for the migration from 3.x and 4.x, back-compat, the counts in the directory tabs, the header extras and login logo size, the empty Left Sidebar, and Slides (`composer test`). `test-slides-owner.php` runs beside the site's own Buddy Extras, and again with it skipped; `test-slides.php` with `without-buddy-extras.php`, which hides the plugin from that one process and changes nothing on the site |
| `tests/http/` | HTTP tests for the login redirect, the settings page and the Buddy Extras notice (`composer test-http`) |
| `inc/customizer/` | The Customizer panel and settings (`customizer-loader.php`), the generated colour and font stylesheet (`css.php`) and its live preview (`js/customizer.js`). See "Customizer" below |
| `inc/avatars.php` | Default member and group avatars (BuddyPress default-avatar filters) |
| `docs/` | The user guide for site owners and members (`docs/user-guide/`, screenshots in `docs/user-guide/images/`, writing rules in `docs/README.md`; also published at totallywp.com/docs/product/buddy-classic/), the starter child theme (`docs/child-theme/`) and the SVG sources of `images/avatar-*.png`. Not shipped (`.distignore`). Update the guide's page and picture when a change alters what it describes |
| `tests/visual/` | Playwright tests: every style (`npm run test-visual`) and every Customizer setting (`npm run test-customizer`) |
| `tests/e2e/` | Playwright end-to-end suite (`npm run test:quick` / `test:changed` / `test:release`, see its `README.md`): `specs/`, the WP-CLI helpers, the test bridge (`lib/bridge.php`, a must-use plugin global setup installs so PHP snippets run over HTTP instead of a WP-CLI start each; local sites, 127.0.0.1 and a per-run token only; teardown removes it and `build.sh` fails if it ships) and the error guard in `lib/` (copied in Buddy Extras' `tests/e2e/lib`; keep the two in step) |
| `inc/class-buddy-classic-updater.php` | Updates from GitHub releases (`Update URI` in `style.css`, `update_themes_github.com`), the release details popup and the Updates section of Appearance > Buddy Classic. See "The updater contract" |
| `tests/update/` | Update-path test (`composer test-update`): builds two releases, serves them locally and updates a scratch copy of the theme from one to the other |
| `.github/scripts/build.sh`, `.github/scripts/release-meta.php` | The release build, used by the Release workflow and locally: checks versions and changelog, writes `build/buddy-classic.zip`, `build/update.json`, `build/notes.md` and `build/files.txt` (what ships). Not shipped |
| `.github/workflows/release.yml` | Release: on a `v*` tag, runs `ci.yml`, builds with `build.sh` and publishes the GitHub release |
| `composer.json`, `package.json`, `phpcs.xml.dist`, `phpstan.neon.dist`, `phpstan-baseline.neon` | Dev tooling (not shipped) |
| `.github/workflows/ci.yml` | CI: lint on PHP 7.4–8.4, PHPCS, PHPStan, on every branch push and pull request, and called by `release.yml` on tags |

## Checks

Install the dev tools once with `composer install` (Composer is dev-only; `vendor/` is git-ignored, `composer.lock` is committed and pinned to the PHP 7.4 platform).

`.work/` is the git-ignored folder of "One site, one folder": briefs, notes, reports, logs, scripts and screenshots of a task go there, nowhere else on the machine. The code checks and the release zip leave it out.

| Command | What it does |
| --- | --- |
| `composer lint` | `php -l` over every PHP file |
| `composer phpcs` | WordPress-Extra, WordPress-Docs (warnings), PHPCompatibilityWP (PHP 7.4+, WP 6.4+), text domain and prefixes. Fails on errors only |
| `composer phpcbf` | Auto-fix. Leaves out `Universal.Operators.StrictComparisons` (changes `==` to `===`) and `Squiz.PHP.EmbeddedPhp` (changes rendered HTML). Review the diff and commit it on its own |
| `composer phpstan` | PHPStan level 5 with the WordPress extension and `phpstan-baseline.neon`; scans BuddyPress and bbPress from `../../plugins/` |
| `composer check` | lint + phpcs + phpstan. Must pass before every commit |
| `composer test` | Integration tests, run with `wp eval-file` against the local site (no Docker). Set `WP_CLI_BIN` to the site's wrapper: `WP_CLI_BIN=.work/wp composer test` (see "Local development"). They back up and restore every option they touch. Run them after changing the migration or `inc/deprecated.php`. Not run in CI (no WordPress there yet) |
| `composer test-http` | HTTP tests with curl against the local site: login redirect, settings CSRF, and (while the plugin is inactive) the Buddy Extras notice and its dismissal. Creates the members `bc-sec-a` and `bc-sec-b` and deletes them at the end; `KEEP=1` keeps them. Same `WP_CLI_BIN` as `composer test`. Run them after changing the login, the settings page or `inc/extras.php`. The tests of the Wall and likes are in Buddy Extras, those of photo uploads in the plugin that runs Photos. Not run in CI |
| `npm run test-visual` | Playwright smoke test of the styles (install once with `npm install && npx playwright install chromium`; `package.json` is dev-only). Sets each style, loads 13 pages at 1440 and 390 px, logged out and as user 1, and fails on JS/console errors, PHP errors (page or `debug.log`), wrong HTTP status or missing style CSS; restores the previous style. `WP_CLI_BIN=.work/wp npm run test-visual`, `STYLES=classic-306` for one style, `SHOTS=<dir>` for screenshots. Run it after changing templates or CSS. Not run in CI |
| `composer test-update` | Update-path test (`tests/update/run.sh`), see "Releases". Builds the current version and a fake 9.9.9 with `.github/scripts/build.sh`, serves them from `php -S` on 127.0.0.1:8080 in GitHub's URL layout, unzips the old one into `wp-content/themes/buddy-classic-updatetest` and, through a WP-CLI `--require` file, makes that copy the running theme for the WP-CLI process only. Checks the update is offered with the right package and details, pre-releases, incompatible releases and a missing `update.json` are not installable, the git checkout is never offered an update, and `wp theme update` installs 9.9.9 into the same folder. Removes everything afterwards. `WP_CLI_BIN=.work/wp PHP=<php binary> composer test-update`; port 8080 must be free (WordPress only downloads from 80, 443 and 8080). Run it after changing the updater, `build.sh`, `release-meta.php` or `.distignore`. Not run in CI |
| `.github/scripts/build.sh vX.Y.Z` | The release build (see "Releases"). Run it to check a release before tagging; `build/files.txt` lists every shipped file. Uses `php` from PATH or `PHP=` |
| `smoke.sh` | A crawler of ~30 URLs that the old development site had beside it, not in the repo. The Buddy Classic Dev site has none: `npm run test:quick` does its work (every page fails on a PHP warning, notice or deprecation in `debug.log`, or a bad status). Where these notes said to run it, run `test:quick`, with the plugin active and, where a change concerns that, inactive |
| `npm run test:quick` | **After every change.** The quick tier of the end-to-end suite (`tests/e2e/README.md`; install once like `test-visual`), about 2.5 minutes: the functional flows once in the default style at 1440 px (visitor pages, member flows, the Wall and likes of Buddy Extras, photos, the slideshow, the forums), the layout pass (`layout.spec.js`) in both styles at 1440 and 390 px (no sideways scroll at 1920/1440/1280/1024/390 px, menu dropdown above the slideshow, phone panels, forum search, block button contrast, Create a Group). Every test fails on a JavaScript or console error, a failed local request, an HTTP error for an asset, a 5xx or a new PHP warning, notice or deprecation in `debug.log`. Needs the site with the theme, BuddyPress (legacy pack), bbPress and Buddy Extras active; any content and settings may be there: global setup saves the state, sets what the tests need and teardown restores it. Not run in CI |
| `npm run test:changed` | The quick tier plus the release-tier specs for the risky areas changed since `origin/main` in either repo (updater/build → update path; Customizer → admin; migration/`deprecated.php` → migration; `bbpress/` → forums; `buddypress/` → member flows; the plugin → the theme's extras and migration specs; the plugin's own tests are run in its repo, with its `npm run test:changed`). The table is in `tests/e2e/changed.mjs`. Use it when a change touches one of those areas. `npm run test:patch` is the same, but compares each repo with its own last release tag: it is the check before a patch release |
| `npm run test:release` | **Before a minor or major release** (`test:e2e` is an alias). This repo's full suite, about 12 minutes: every flow once in the default style at 1440 px; the layout pass in both styles and widths; the tests whose result depends on the style (`@style`: visitor pages, a logged-in update, the forum flow, the photo uploader, buttons and tabs, the slideshow, axe) also in the Classic (3.0) style; the tests whose result depends on the width (`@phone`) also at 390 px (in the Classic style only those tagged both); axe in both styles and widths (WCAG 2.1 A/AA; fails on serious/critical findings not in its `KNOWN` list); the plugin and module switches of Buddy Extras; and once: the Customizer (runs `test-customizer`), Widgets, Menus, the Buddy Extras notice (the plugin's settings page is tested by the plugin's suite), the migration (the theme's `composer test`, real switches from BuddyBoss 3.1.3 and 4.3.4 on the Themes screen, and a temporary BuddyBoss 4.x child theme on Buddy Classic; PHP messages from the outgoing reference theme are allowed by its file path only, never fatal errors), the update path (the theme's `composer test-update`) and BuddyPress and/or bbPress deactivated. It runs `composer test`, `composer test-update` and `test-customizer` itself: do not run those separately before it. The plugin's own suite is not part of it: Buddy Extras runs that, and its `composer test` and `composer test-update`, before its own releases, and `npm run test:e2e:all` runs both suites for a change that spans both repos. Not run in CI |
| `npm run test-customizer` | Playwright test of the Customizer, in each style: sets every Buddy Classic setting through `wp.customize` and checks the live preview (generated stylesheet and computed styles, selective refresh, refresh), then publishes and checks the front end. Needs the group `test-group` with user 1 as admin; refuses to run if any of the settings is set on the site, and removes them at the end. Same `WP_CLI_BIN` and `STYLES`. Run it after changing the Customizer, `css.php` or `customizer.js`. Not run in CI |

CI runs lint, PHPCS and PHPStan on every branch push and pull request, and again on the tagged commit before a release is published. The WordPress tests (`composer test`, `test-http`, `test-update`, and the Playwright tests) need the local site and are not run in CI: run them yourself. Which end-to-end tier when: `npm run test:quick` after every change; `npm run test:changed` when a change touches a risky area (updater, build, Customizer, migration, forums, BuddyPress templates, the plugin); before a release, once: **`npm run test:patch` for a patch release** (x.y.Z: fixes and texts only) and **`npm run test:release` for a minor or major release**. The full tier is not the check for a small CSS fix. A release candidate (`-rc` tag) needs `test:quick` plus the specs for what changed (`test:changed`), unless the owner asks for the full run.

Rules for the checks:

- `WordPress.Security.*` (including `ValidatedSanitizedInput` and `NonceVerification.Recommended`) and `WordPress.DB.PreparedSQL*` are errors and at zero. Escape late, check a nonce and a capability on every request that changes something, and build SQL with `$wpdb->prepare()` (`%i` for identifiers).
- Don't weaken a check to make it pass. No blanket ignores. A `phpcs:ignore` needs the exact sniff code and a one-line reason.
- WordPress-Extra errors are at zero (the temporary relaxations block was removed in phase 04). Warnings (WordPress-Docs, loose comparisons) are reported but do not fail the run; don't demote an error code to a warning again.
- The PHPStan baseline may only shrink. Fix the code instead of adding entries. When fixes remove entries, regenerate it with `vendor/bin/phpstan analyse --generate-baseline phpstan-baseline.neon --memory-limit=2G`.
- PHPCS turns off the hook-name prefix check only for the BuddyPress/bbPress template folders, which must fire the plugins' own hooks. Anywhere else, an unprefixed hook, function or global needs a `phpcs:ignore` with a reason.
- An inline `@phpstan-ignore` needs the identifier and a reason in brackets, like the `phpcs:ignore` rule. WP-CLI classes come from `php-stubs/wp-cli-stubs`.
- PHPStan reads BuddyPress and bbPress from the plugin folders next to the theme. CI downloads the versions pinned in `ci.yml` (`BP_VERSION`, `BBP_VERSION`); keep them equal to the local ones, or the baseline drifts.

## Styles

- One set of templates for every style. A style differs in CSS only: `buddy_classic_style_css_uri()` swaps `css/<file>` for `css/styles/<style>/<file>` under the same handle, and `inc/styles.php` adds `<style>.css` last and the body class `buddy-classic-style-<style>`. Markup changes for a style go in a small `template-parts/<style>/` part behind `buddy_classic_is_style()`, only where CSS cannot do it.
- The default style must stay visually unchanged by work on another style. Scope every rule in `classic-306.css` to `.buddy-classic-style-classic-306` (the 3.0 Customizer rules in `buddy_classic_customizer_css_rules_classic_306()` are only printed in that style); don't edit `css/*.css` for the 3.0 style.
- `css/styles/classic-306/*.css` (apart from `classic-306.css` and `extras.css`) are 3.0.6's files with few changes, listed in their headers; prefer overriding in `classic-306.css` to editing them, so they stay comparable with 3.0.6. When a class is renamed in the templates (see "Fixed decisions"), rename it in these copies too.
- Customizer options apply to every style. A new colour option needs checking in the 3.0 style, where gradients can hide a plain colour (`buddy_classic_customizer_css_rules_classic_306()`); `npm run test-customizer` checks each colour on the page in both styles.
- Check both styles: `npm run test-visual` with the theme mod `buddy_classic_style` set to each (`npm run test:quick` and `test:release` run in both).
- Accessibility: links in running text are underlined and every link and control has a visible `:focus-visible` outline (the "Accessibility" sections at the end of `css/wordpress.css` and `classic-306.css`); text greys in the default style are at least `#6b6b6b` on white. The default style's accent (links, buttons, menu bar, active pagination) is `#137790` (5.2:1 with white, 4.5:1 on the lightest grey panels), with `#0f5f73` (7.2:1) for the darker shade (count badges, pagination hover); a new use of the accent must keep 4.5:1. Known findings that stay are listed, with reasons, in `KNOWN` of `tests/e2e/specs/a11y.spec.js`: the Classic (3.0) palette, core's quicktags toolbar and BuddyPress's empty cover-image link.

## Customizer

- All theme settings live in the Customizer panel `buddy_classic`, one section per topic. Appearance > Buddy Classic is an overview with links into it; don't add options there.
- Every setting has a `sanitize_callback` and `capability => 'edit_theme_options'`. Colours are options (`type => 'option'`, the names BuddyBoss 3.x used, which the migration maps); everything else is a theme mod, except the switch of the slideshow (`buddy_classic_slides`, see "Who runs Slides").
- Colours and fonts go through `inc/customizer/css.php` only: add a setting to `buddy_classic_customizer_css_settings()` (it becomes a `--buddy-classic-*` custom property) and its rules to `buddy_classic_customizer_css_rules()`, or to `..._classic_306()` for rules only the 3.0 style needs (scope those with `.buddy-classic-style-classic-306` when 3.0's own rule is more specific). `js/customizer.js` builds the same stylesheet from the same table in the preview, so new colours preview live without JS changes. A setting left empty prints nothing, which keeps each style's own look; keep defaults empty. The table also has one non-colour setting, the corners of a bar as wide as the page (`buddy_classic_nav_radius`, type `radius`, `--buddy-classic-nav-radius`); it has no rules: the stylesheets use it with each style's `--buddy-classic-button-radius` (set in `css/wordpress.css` and `classic-306.css`) as the fallback.
- Settings that change markup use selective refresh with a render function in `inc/theme-functions.php` (`buddy_classic_site_branding()`, `buddy_classic_phone_site_title()`, `buddy_classic_header_banner()`, `buddy_classic_header_cta()`, `buddy_classic_footer_credits()`, `buddy_classic_social_links()`), also called by the templates.
- A control that depends on a live (postMessage) setting has a PHP `active_callback` and an entry in `js/customizer-controls.js`, which shows or hides it while the setting changes (the preview doesn't reload then).
- The header extras (Header section: banner, sign-up button; Logo section: logo on phones) are off by default and are not copied by the migration: BuddyBoss had no such settings (a child theme's hard-coded banner or button is the site's to set up again).

## The plugin split

Phase 05 moved the Wall, Photos and Slides into Buddy Extras. Slides came back in 1.4.0 (below). Of the Wall and Photos the theme keeps only presentation:

- `inc/extras.php` is the only place that talks to the plugin: `buddy_classic_extras_active( 'wall' | 'photos' | 'slides' )`, `buddy_classic_slides_owner()`, `add_theme_support( 'buddy-extras' )` (tells the plugin that the theme has its own places for the Like buttons and the tools of the post form, and for the slideshow of a version that still has Slides), `css/extras.css` (or the style's `extras.css`), and the dismissible admin notice with a download/activate link (Dashboard, Themes and Plugins screens, only while BuddyPress is active and the plugin is not).
- Photos may be run by Buddy Extras (up to 1.6.0) or by another plugin. That plugin answers to its own names (`buddy_media_photos()`, `buddy_media_photos_slug()`, `buddy_media_photos_is_global_page()`) and, up to its 0.3.0, to Buddy Extras' as well; its 0.4.0 has only its own, Buddy Extras up to 1.6.0 only the old ones. `inc/extras.php` asks the `buddy_media_` names first, then the old ones (`buddy_classic_extras_photos_names()`, `_component()`, `_slug()`, `_is_global_page()`): ask those or `buddy_classic_extras_active( 'photos' )`, never for a plugin or its settings. On the front end the other plugin may also declare `buddy_extras_is_module_active()`: that function says nothing about Buddy Extras being there.
- Templates call plugin functions only behind `function_exists()` or `buddy_classic_extras_active()`, and offer the `buddy_classic_activity_post_form_icons` action where the plugin that runs Photos prints "Add Photos" and Buddy Extras the other tools. Both also print theirs on `bp_activity_post_form_options` for a post form that did not fire that action (a child theme's copy of bp-legacy's or 4.x's form; `migration.spec.js` checks it), so keep firing it once per form in the theme's own `post-form.php`. Never call a `buddy_extras_` function unguarded, and never require a plugin file.
- The plugins keep the stored data names (Buddy Extras `buddy_classic_wall_action`, the plugin that runs Photos `buddy_classic_pics_aid` and the `buddy_classic_pic_*` image sizes) and the shared CSS classes and ids. A rename in one repo needs a matching change in the others.
- Data: the theme's migration copies theme settings (logo, colours, layout, ...) and, while the theme runs them, the slides. The plugin's migration owns the Wall switch and the activity meta, and the slides while the plugin runs them; the two must never write the same key.
- Back-compat: up to Buddy Extras 3.0.0 and the photos plugin's 0.3.0, Buddy Extras defines `BUDDYBOSS_WALL_ENABLED`, the `$buddyboss_wall` global and `wall_add_likes_comments()`; the plugin that runs Photos defines `BUDDYBOSS_PICS_ENABLED`, `BUDDYBOSS_PICS_SLUG` and `$buddyboss_pics`, and fires the old Photos hooks (both also the `BUDDY_CLASSIC_` versions; while nothing runs Photos, Buddy Extras 2.0.0 defines the Photos switch as `false` and the slug as the stored one). Their later versions drop these names. `inc/deprecated.php` defines whatever constant or global no plugin did, from what the plugins say under their own names (`buddy_classic_legacy_module_constants()`, `_globals()`: `false` and `'pictures'` while a module is off), so child themes can always read them; and offers `wall_add_likes_comments()` where a template is printed (`buddy_classic_wall_declare_old_names()`, like the Slides names).
- Test both states: the theme tests with the plugin active and inactive (`composer test` also runs with Buddy Extras, or both plugins, skipped for one process: `--skip-plugins=`, or a `--require` file that hides them); the plugin's own tests with it active.

### Who runs Slides

Exactly one of the two does. `buddy_classic_slides_owner()` is the only place that asks, and everything else asks it:

- `plugin`: a Buddy Extras that has Slides (and the old Buddy Classic Extras), told by its own set-up function, never by its version. It keeps its post type, switch, shortcodes and migration, also while its switch is off, and the theme does nothing of its own.
- `theme`: nobody else has them. The switch is the option `buddy_classic_slides` (`'1'` or `''`; Customizer > Slideshow); while it was never set, the plugin's old switch `bc_extras_settings['slides']` counts, else on. It is an option and not a theme mod because theme mods belong to one stylesheet: a site that switched the slideshow off would get it back by changing to a child theme, or from one.
- `none`: Buddy Extras is active but was not loaded in this request (`--skip-plugins`, recovery mode), so it cannot be told. Nobody does anything.

Taking over (`Buddy_Classic_Migration::migrate_slides()`) happens once, on the first request in which the theme is the owner: it copies the plugin's switch, renames `buddyboss_slides` posts and adds the new image size name. The option `buddy_classic_slides_owned` says it was done. When a plugin with Slides comes back, that option goes, and with it the copied switch if nobody changed it, so a later take-over copies a fresh one. Slides are not taken over while the theme, or a child theme of it, is only previewed: the active theme may be a BuddyBoss 3.x that still needs its slides.

## Commits

- Small, logically separate commits on `main` with an imperative subject and a body that explains why.
- Keep purely mechanical commits (auto-formatting, mass renames) separate from behaviour changes.
- Don't rewrite history.

## Local development

- The theme folder on the dev site is a git checkout. **Never use the WordPress "Update" button or `wp theme update` for this theme**: WordPress replaces the whole folder, including `.git`. The updater refuses to offer an update to a folder with `.git`, `.svn` or `.hg`, but don't rely on that; test updates only with `composer test-update`, which uses a scratch copy.
- The development site (since 2026-12-21) is the WordPress Studio site **Buddy Classic Dev**: folder `~/Studio/buddy-classic-dev`, address http://localhost:8886, administrator `admin`, permalinks `/%postname%/`. Active: this theme, BuddyPress with the legacy template pack and the Groups, Friends and Messages components, bbPress, Buddy Extras and the plugin that runs Photos (git clones of their `main` in `wp-content/plugins/`, for testing only: their changes are made in their own repos). Installed but inactive: Plugin Check and Theme Check, and the themes BuddyBoss 3.1.3 and 4.3.4 (`buddyboss-3.1.3`, `buddyboss-4.3.4`), which the migration specs switch from. The older `~/Studio/buddy-dev` site and its checkouts are not this project's development site any more: don't use or change them.
- Run WP-CLI through the site's wrapper `.work/wp`, not a bare `wp`, so it uses the site's PHP and database. It is git-ignored, so make it once in a fresh clone (and `chmod +x` it):

  ```sh
  #!/bin/sh
  # WP-CLI for the Buddy Classic Dev site (WordPress Studio).
  cd "$HOME/Studio/buddy-classic-dev" && exec studio wp "$@"
  ```

  It runs in the site folder, so give it absolute paths (the test scripts do). The end-to-end suite uses it without `WP_CLI_BIN`; the other scripts need `WP_CLI_BIN=.work/wp`. Install the dev tools once: `composer install`, `npm install`, `npx playwright install chromium`.
- Turn on `WP_DEBUG` and `WP_DEBUG_LOG` and check `wp-content/debug.log` after loading the pages you touched. New warnings caused by your change must be fixed.
- The site's environment type is `local`, which is what lets the updater's test override (below) work.

## Theme Check

Check what ships, not the repo: build the zip (`.github/scripts/build.sh vX.Y.Z`), unzip it into a temporary theme folder and run `wp theme-check run <folder>` (plugin `theme-check`; `--format=json` is also available; exit code 1 means REQUIRED findings). Delete the folder afterwards. Run against the git checkout it also flags the dev files (`phpcs.xml.dist`, `tests/*/run.sh`), which `.distignore` keeps out of the zip; in a folder with another name it warns that the folder doesn't match the theme's slug.

Expected findings on the shipped files, which stay:

- REQUIRED `Update URI` in `style.css`: the update feature itself. It only matters for themes hosted on WordPress.org; remove the header (and the updater) only for such a submission.
- WARNING `wp_deregister_script( 'bp-activity-privacy-js' )`: a third-party plugin script, which is allowed.
- WARNING `#wpadminbar` in the Toolbar stylesheets (`css/adminbar-*.css` and their Classic (3.0) copies): they restyle the Toolbar, they don't hide it.
- WARNING hard-coded `role="search"` forms in `buddypress/{members,groups,blogs}/index.php` and `bbpress/form-search.php`: BuddyPress and bbPress directory searches, not the WordPress search form.
- RECOMMENDED/INFO: block patterns and styles, `wp-block-styles`, `responsive-embeds`, `align-wide`, `custom-logo`, `custom-header`, `custom-background` theme supports, `Author URI`, `Tags`, `site_url()` in the login widget, one text domain.

- REQUIRED plugin territory, new in 1.4.0: `register_post_type()` and `add_shortcode()` in `inc/slides/slides-functions.php`. The owner decided that Slides belong to the theme. They only matter for themes hosted on WordPress.org.

A new REQUIRED or WARNING finding means a change to fix before releasing.

## Releases

### Naming

**A release is named exactly after its tag: tag `v1.2.0`, release name `v1.2.0`.** Never add the theme name or anything else. The Release workflow sets this; a release made or edited by hand must follow it too. Use a plain tag (`git tag v1.2.0`), not an annotated one with its own message.

### Where the version lives

| Place | Example |
| --- | --- |
| `style.css` header | `Version:        1.2.0` |
| `inc/init.php` | `define( 'BUDDY_CLASSIC_VERSION', '1.2.0' );` |
| `readme.txt` header | `Stable tag: 1.2.0` |

`readme.txt` also repeats `Requires at least` and `Requires PHP` from `style.css`; the build fails if they differ. `update.json` takes the requirements and `Tested up to` from `readme.txt`. When you raise a requirement, change both files and say so in the changelog.

### Changelog format

At the top of `== Changelog ==` in `readme.txt`, newest first, one entry per release; it becomes the release notes and the "Changelog" in the update popup:

```
= 1.2.0 =
* New: what a site owner can now do.
* Changed: what works differently.
* Fix: what was broken, as the site owner saw it.
* Security: what was fixed (no exploit details). Update as soon as possible.
* Requires: Buddy Extras 1.1.0 or newer for …   (only when it does)
```

Write for site owners, not developers. Keep earlier entries. Add the entry to the changelog as you make changes, under the version you expect to release (see "Choosing the version"); adjust the number when you cut the release.

### Steps

1. Make sure `main` is clean and up to date (`git status` clean, `git pull`) and CI is green on `main` (`gh run list --branch main --limit 1`). Then run the release check, **once**: `composer check`, `composer test-http`, and `npm run test:patch` for a patch release (x.y.Z: fixes and texts only) or `npm run test:release` for a minor or major release (see "Checks"; not for a pre-release unless the owner asks). Both run `composer test`, `composer test-update` and the Customizer test themselves where the change needs them, so do not run those separately as well. Do not repeat the check after setting the version in step 2: the Release workflow checks the tagged commit. The plugin's suite is not part of a theme release.
2. Set the new version in the three places above and make sure `readme.txt` has its `= x.y.z =` changelog entry.
3. Check the release locally: `.github/scripts/build.sh vx.y.z` must pass; look at `build/notes.md` and `build/files.txt`. Then `rm -rf build`.
4. Commit (`Release x.y.z`), push `main`, then tag and push the tag: `git tag vx.y.z && git push origin main vx.y.z`.
5. Watch the Release workflow: `gh run watch $(gh run list --workflow release.yml --limit 1 --json databaseId -q '.[0].databaseId')`.
6. Confirm: `gh release view vx.y.z` shows the name `vx.y.z` with `buddy-classic.zip` and `update.json` attached, and `curl -sL https://github.com/totallywp/buddy-classic/releases/latest/download/update.json` shows `"version": "x.y.z"`. Sites see it within a day (WordPress checks twice a day; the updater caches for 6 hours), or at once with "Check for updates now".

### What the Release workflow does

On a pushed `v*` tag (`.github/workflows/release.yml`):

1. Runs `ci.yml` on the tagged commit (lint on PHP 7.4–8.4, PHPCS, PHPStan). Nothing is published unless it passes.
2. On PHP 7.4, lints again and runs `.github/scripts/build.sh <tag>`, which fails unless every version string equals the tag (without `v` and anything after a hyphen), `readme.txt` repeats the requirements of `style.css`, and `readme.txt` has a changelog entry for the version. It then copies the repo minus `.distignore` (read with `.gitignore` rules: a leading `/` anchors to the root) into `buddy-classic/`, zips it, and checks the zip: one top folder `buddy-classic/` with `style.css` at the tagged version and no development files. It writes `update.json` (version, tag, package, requirements, readme sections) and the release notes (the changelog entry).
3. Publishes the release named after the tag with both files. If a draft release for the tag already exists, it attaches the files to it and publishes it, keeping its notes.

### Pre-releases

A tag with a hyphen (`v1.2.0-beta.1`, `v1.2.0-rc.1`) becomes a GitHub pre-release. GitHub never makes a pre-release the "latest" release, and the updater ignores pre-release versions anyway, so sites never see it; testers install its zip by hand. Its version strings and changelog entry use the part before the hyphen (`1.2.0`). Don't publish a pre-release unless someone asked to test one. A pre-release needs `npm run test:quick` and `npm run test:changed`, not the release tier, unless the owner asks for it.

### Release cadence (automatic, no human sign-off needed)

An agent working on this repo cuts releases itself; don't wait to be asked.

- **When:** at the end of a working session in which changes to shipped files (anything not excluded by `.distignore`) landed on `main`, with CI green and the local checks passing. Batch the session's changes into one release; don't release after every commit.
- **Security fixes** are released at once as a patch release, on their own, without waiting for the end of the session. Keep the changelog line free of exploit details.
- **No release** for changes that don't ship: docs (`README.md`, `AGENTS.md`, `docs/`), CI, tests, dev tooling, `.distignore` changes that don't change the zip's contents.
- **Never release** from a dirty tree, with failing checks or red CI, or without a changelog entry for the version.
- **Theme and plugin are versioned independently.** When a change spans both repos and the theme depends on new plugin behaviour, release the plugin first, then the theme, and state the minimum version in the theme's changelog ("Requires: Buddy Extras 1.1.0 or newer for …"). The theme must still degrade safely with an older plugin or none (check with `function_exists()`, not version numbers). Mention the change in both changelogs.
- **If the Release workflow fails:** read the log (`gh run view --log-failed`), fix the cause on `main`, and release the next patch version with a new tag. Never move, delete or re-push a published tag, and never delete a published release: sites may already have installed it. A tag whose workflow failed before publishing produced no release; leave the tag, and use the next patch number.

### Choosing the version (SemVer)

- **Patch** (`1.0.0` → `1.0.1`): bug fixes and security fixes that change no setting, template contract or requirement. Examples: a PHP warning on a profile page; a CSS fix in one style; a broken string; a missing escape; a migration step that fixes old data.
- **Minor** (`1.0.1` → `1.1.0`): new features or options that existing sites don't have to act on, and anything that changes what a child theme sees in a backward-compatible way. Examples: a new Customizer setting or style; a new template part or hook; supporting a new BuddyPress version; deprecating (not removing) a function; a new migration step for data that wasn't copied before.
- **Major** (`1.x` → `2.0.0`): changes that can break a site or a child theme. Examples: raising the minimum PHP, WordPress or BuddyPress version; removing anything from `inc/deprecated.php`; renaming or removing a hook, pluggable function, template, CSS class/id or setting; changing stored data so that older versions can't read it. Avoid these; if one is unavoidable, explain it in the changelog with what a site must do.

## The updater contract: don't break existing installs

Every installed copy carries its own updater (`inc/class-buddy-classic-updater.php`) and reads releases the same way, so these must never change, or sites stop updating:

- The repository `totallywp/buddy-classic` (`Buddy_Classic_Updater::REPO`) and the `Update URI: https://github.com/totallywp/buddy-classic` header in `style.css`. The repository moved from `aronprins/buddy-classic` in December 2026; releases before the move still read the old path through GitHub's redirect, so never create a repository at `aronprins/buddy-classic`. If the repository ever moves again, keep GitHub's redirect working.
- The release asset names `buddy-classic.zip` and `update.json`, attached to every release, and the URL `https://github.com/totallywp/buddy-classic/releases/latest/download/update.json`.
- The zip's single top folder `buddy-classic/`, with `style.css` and `inc/class-buddy-classic-updater.php` (the updater checks that file is in the package).
- The fields of `update.json`: `version`, `tag`, `package`, `requires`, `tested`, `requires_php`, `published`, `notes`, `sections`. Only add fields; never rename or remove one or change its meaning.
- The plain tag format `vX.Y.Z`, and pre-releases only with a hyphen.

How the updater behaves (change it only with these in mind): it reads `update.json` of GitHub's latest release, never the REST API and never GitHub's source zip; it caches the answer in the site transient `buddy_classic_github_release` for 6 hours (1 hour after a failure) and fails quietly; it keeps the last release a check found (version, date, check time, the server it came from) in the option `buddy_classic_last_release`, not autoloaded and never expiring, which the Updates card falls back to once the transient is gone (the card never fetches); it ignores versions with a hyphen; it reports a release whose `requires`/`requires_php` the site doesn't meet without a package, so it can't be installed; it never offers an update to a git/svn/hg checkout; and it moves the unpacked update into the folder the theme is installed in. It only runs while Buddy Classic or a child theme of it is active (theme code isn't loaded otherwise).

For testing only, `BUDDY_CLASSIC_UPDATE_URL` (constant) or the `buddy_classic_update_base_url` filter point the updater at another server with GitHub's URL layout. Both are ignored unless `wp_get_environment_type()` is `local` or `development`. `composer test-update` uses the filter.
