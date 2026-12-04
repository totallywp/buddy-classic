# AGENTS.md

Notes for AI coding agents (and humans) working on Buddy Classic. Read this before changing code, checks or version numbers. This file is listed in `.distignore`, so it stays out of release zips.

## What this is

Buddy Classic is a community-maintained, GPL fork of the abandoned BuddyBoss 3.x theme for BuddyPress and bbPress. It is not affiliated with or endorsed by BuddyBoss.

- Classic (PHP template) WordPress theme. Requires PHP 7.4+, WordPress 6.4+, BuddyPress 12+ with the **legacy** template pack; bbPress is optional.
- Distributed through **GitHub releases only** (built so a later WordPress.org submission stays possible). Version stays `0.9.0` until the first public release, `1.0.0`. The version is in `style.css` (`Version:`) and `BUDDY_CLASSIC_VERSION` in `inc/init.php`; keep them equal. The theme's own assets use the constant as their version. The migration has its own schema number (`Buddy_Classic_Migration::DB_VERSION`): raise it, and add the step, when a new release needs to copy more data.
- No build step: the release zip is the repo minus everything in `.distignore`.
- Wall, Photos and Slides live in the companion plugin **Buddy Classic Extras** (`buddy-classic-extras`, its own git repo in `wp-content/plugins/buddy-classic-extras`, with its own `AGENTS.md`). The theme must work, and degrade safely, without it. See "The plugin split" below.

## Fixed decisions

- Name "Buddy Classic"; slug, folder and text domain `buddy-classic`.
- Prefixes: `buddy_classic_` (functions, options, theme mods, hooks, script/style handles, global variables), `Buddy_Classic_` (classes), `BUDDY_CLASSIC_` (constants). PHPCS enforces them. The old `buddyboss_`, `BuddyBoss_`, `BUDDYBOSS_`, `boss_` and `bboss_` names may only appear in `inc/deprecated.php` (back-compat) and `inc/class-buddy-classic-migration.php` (old keys it reads).
- CSS classes and ids and JavaScript globals that carried the BuddyBoss name were renamed in phase 04: Wall, Photos and Slides use neutral names (`#photos-grid`, `.photos-progress`, `body.wall-active`, `.slides-container`), theme-wide ones the `buddy-classic-` prefix, JS globals `BuddyClassic` (`window.BuddyClassic`, `BuddyClassic_is_mobile`). The README has the full map for child themes; add to it when renaming another class or global. `window.BuddyBoss` and `BuddyBoss_is_mobile` stay as deprecated aliases in the JS. Other CSS classes and ids are unchanged, as are sidebar ids and menu-location ids, so child-theme CSS, widgets and menus survive a theme switch. A class or id is shared by PHP templates, CSS and JS: rename every side in the same commit.
- Existing BuddyBoss 3.x sites must be able to switch to Buddy Classic and keep their settings and content. Migration copies, it never deletes, and never overwrites a value already set in Buddy Classic (`Buddy_Classic_Migration`, see below).
- Child themes for BuddyBoss 3.x keep working once their `Template:` is `buddy-classic`: old hooks, pluggable functions, the main helper functions, constants and globals are kept in `inc/deprecated.php`. Add to that file when renaming anything else a child theme could use; never remove from it without a deprecation period.
- GPL: keep the original copyright and licence notices (`_license.txt`) and the "fork of BuddyBoss 3.x, not affiliated" credit. Don't add BuddyBoss branding anywhere new.
- Every bundled third-party file (JS, CSS, fonts, images) and every remote resource is listed in `LICENSES.md` with origin, version and licence. Update it when adding, upgrading or removing one; only GPL-compatible licences.

## Layout

| Path | What |
| --- | --- |
| `style.css`, `functions.php`, `*.php` | Theme header, bootstrap and WordPress templates |
| `readme.txt` | WordPress-format readme with the copyright notice (ships in the zip; `README.md` does not) |
| `inc/` | Theme code: setup (`init.php`), `theme-functions.php`, admin, Customizer, widgets, BP legacy loader (`bp-legacy/`), and the Buddy Classic Extras integration (`extras.php`). One class per file, named `class-buddy-classic-*.php` and required by the loader next to it (`init.php` loads `class-buddy-classic-theme.php`) |
| `inc/deprecated.php` | Back-compat for BuddyBoss 3.x child themes (old hooks, functions, constants, globals). Loaded first |
| `inc/class-buddy-classic-migration.php`, `inc/class-buddy-classic-cli.php` | Migration of BuddyBoss 3.x theme settings, and the `wp buddy-classic migrate` command |
| `css/extras.css` | The theme's look for the plugin's Photos button, progress bar, grid, viewer icons and slideshow. Loaded only while the plugin is active |
| `inc/styles.php`, `css/styles/<style>/` | Styles (Customizer > Buddy Classic > Style): `default` uses `css/`; `classic-306` ("Classic (3.0)") loads its own copies of the stylesheets from `css/styles/classic-306/` plus `classic-306.css`, the layer that adapts 3.0.6's CSS to the current markup. See "Styles" below |
| `template-parts/<style>/` | The few template parts where a style's markup must differ (only `classic-306/entry-meta.php`) |
| `buddypress/`, `bbpress/` | Template overrides for BuddyPress (legacy pack) and bbPress |
| `css/`, `js/`, `images/` | Assets. Bundled third-party libraries are excluded from PHPCS |
| `languages/buddy-classic.pot` | Translation template. Regenerate after changing strings, from the theme folder: `../../../../dev/wp i18n make-pot "$PWD" "$PWD/languages/buddy-classic.pot" --slug=buddy-classic --domain=buddy-classic --exclude=vendor,tests,dev,.phpstan-cache,node_modules,build --headers='{"Report-Msgid-Bugs-To":"https://github.com/aronprins/buddy-classic/issues"}'` |
| `tests/phpstan/bootstrap.php` | Constants defined at runtime, declared for PHPStan only |
| `tests/integration/` | WP-CLI integration tests for the migration and back-compat (`composer test`) |
| `tests/http/` | HTTP tests for the login redirect, the settings page and the Buddy Classic Extras notice (`composer test-http`) |
| `inc/customizer/` | The Customizer panel and settings (`customizer-loader.php`), the generated colour and font stylesheet (`css.php`) and its live preview (`js/customizer.js`). See "Customizer" below |
| `inc/avatars.php` | Default member and group avatars (BuddyPress default-avatar filters) |
| `docs/` | Starter child theme (`docs/child-theme/`) and the SVG sources of `images/avatar-*.png`. Not shipped (`.distignore`) |
| `tests/visual/` | Playwright tests: every style (`npm run test-visual`) and every Customizer setting (`npm run test-customizer`) |
| `composer.json`, `package.json`, `phpcs.xml.dist`, `phpstan.neon.dist`, `phpstan-baseline.neon` | Dev tooling (not shipped) |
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
| `composer test` | Integration tests, run with `wp eval-file` against the local site (no Docker). Set `WP_CLI_BIN` to the site's wrapper: `WP_CLI_BIN=../../../../dev/wp composer test`. They back up and restore every option they touch. Run them after changing the migration or `inc/deprecated.php`. Not run in CI (no WordPress there yet) |
| `composer test-http` | HTTP tests with curl against the local site: login redirect, settings CSRF, and (while the plugin is inactive) the Buddy Classic Extras notice and its dismissal. Creates the members `bc-sec-a` and `bc-sec-b` and deletes them at the end; `KEEP=1` keeps them. Same `WP_CLI_BIN` as `composer test`. Run them after changing the login, the settings page or `inc/extras.php`. The Wall, likes and photo-upload tests are in the plugin. Not run in CI |
| `npm run test-visual` | Playwright smoke test of the styles (install once with `npm install && npx playwright install chromium`; `package.json` is dev-only). Sets each style, loads 13 pages at 1440 and 390 px, logged out and as user 1, and fails on JS/console errors, PHP errors (page or `debug.log`), wrong HTTP status or missing style CSS; restores the previous style. `WP_CLI_BIN=../../../../dev/wp npm run test-visual`, `STYLES=classic-306` for one style, `SHOTS=<dir>` for screenshots. Run it after changing templates or CSS. Not run in CI |
| `npm run test-customizer` | Playwright test of the Customizer, in each style: sets every Buddy Classic setting through `wp.customize` and checks the live preview (generated stylesheet and computed styles, selective refresh, refresh), then publishes and checks the front end. Needs the group `test-group` with user 1 as admin; refuses to run if any of the settings is set on the site, and removes them at the end. Same `WP_CLI_BIN` and `STYLES`. Run it after changing the Customizer, `css.php` or `customizer.js`. Not run in CI |

CI runs the composer commands on every push and pull request.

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
- Check both styles: `npm run test-visual` and `dev/smoke.sh -v` with the theme mod `buddy_classic_style` set to each.

## Customizer

- All theme settings live in the Customizer panel `buddy_classic`, one section per topic. Appearance > Buddy Classic is an overview with links into it; don't add options there.
- Every setting has a `sanitize_callback` and `capability => 'edit_theme_options'`. Colours are options (`type => 'option'`, the names BuddyBoss 3.x used, which the migration maps); everything else is a theme mod.
- Colours and fonts go through `inc/customizer/css.php` only: add a setting to `buddy_classic_customizer_css_settings()` (it becomes a `--buddy-classic-*` custom property) and its rules to `buddy_classic_customizer_css_rules()`, or to `..._classic_306()` for rules only the 3.0 style needs (scope those with `.buddy-classic-style-classic-306` when 3.0's own rule is more specific). `js/customizer.js` builds the same stylesheet from the same table in the preview, so new colours preview live without JS changes. A setting left empty prints nothing, which keeps each style's own look; keep defaults empty.
- Settings that change markup use selective refresh with a render function in `inc/theme-functions.php` (`buddy_classic_site_branding()`, `buddy_classic_footer_credits()`, `buddy_classic_social_links()`), also called by the templates.

## The plugin split

Phase 05 moved the Wall, Photos and Slides into Buddy Classic Extras. The theme keeps only presentation:

- `inc/extras.php` is the only place that talks to the plugin: `buddy_classic_extras_active( 'wall' | 'photos' | 'slides' )`, `add_theme_support( 'buddy-classic-extras' )` (tells the plugin the theme places the Like buttons, uploader and slideshow), `css/extras.css` (or the style's `extras.css`), and the dismissible admin notice with a download/activate link (Dashboard, Themes and Plugins screens, only while BuddyPress is active and the plugin is not).
- Templates call plugin functions only behind `function_exists()` or `buddy_classic_extras_active()`, and offer the `buddy_classic_activity_post_form_icons` action where the plugin prints "Add Photo". Never call a `bc_extras_` function unguarded, and never require a plugin file.
- The plugin keeps the stored data names (`buddy_classic_wall_action`, `buddy_classic_pics_aid`, `buddy_classic_pic_*` image sizes, post type `buddy_classic_slides`) and the shared CSS classes and ids. A rename in either repo needs a matching change in the other.
- Data: the theme's migration copies only theme settings (logo, colours, layout, ...). The plugin's migration owns the Wall and Photos switches, the activity meta, the slides and the image sizes; the two must never write the same key. Slides that an earlier theme version migrated are recorded in `buddy_classic_migrated_slide_ids`; the plugin's `wp buddy-classic-extras migrate --revert-slides` includes them.
- Back-compat: the plugin defines `BUDDYBOSS_WALL_ENABLED`, `BUDDYBOSS_PICS_ENABLED`, `BUDDYBOSS_PICS_SLUG`, their `BUDDY_CLASSIC_` versions and the `$buddyboss_wall` / `$buddyboss_pics` globals, and fires the old Photos hooks. `inc/deprecated.php` defines the constants as `false` (`'pictures'` for the slug) when the plugin did not, so child themes can always read them.
- Test both states: `dev/smoke.sh -v` and the theme tests with the plugin active and inactive; the plugin's own tests with it active.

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
