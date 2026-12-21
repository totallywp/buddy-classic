# End-to-end tests

Playwright tests of Buddy Classic with Buddy Extras against the local
site. They are not run in CI (they need the site). Three tiers (see
`AGENTS.md`, "Checks" and "Releases"):

```
npm install && npx playwright install chromium   # once
npm run test:quick      # after every change, about 2.5 minutes
npm run test:changed    # quick + the release-tier specs for risky areas changed since origin/main
npm run test:patch      # before a patch release: test:changed, compared with the last release tag
npm run test:release    # before a minor or major release: this repo's full suite (test:e2e is an alias)
npm run test:e2e:all    # this repo's full suite, then the plugin's: for a change that spans both
```

| Tier | Project | Runs |
| --- | --- | --- |
| quick | `default-desktop` | `visitor`, `member`, `forums`, `header`, `extras`, `slides` (without `@slow`), `layout` |
| quick | `default-phone`, `classic-306-desktop`, `classic-306-phone` | `layout` |
| release | `default-desktop` | every test of `visitor`, `member`, `forums`, `header`, `extras`, `slides`, `layout` and `a11y` |
| release | `classic-306-desktop` | `layout` and the `@style` tests: those whose result depends on the style (visitor pages, the forum flow, a logged-in update, the photo uploader, buttons and tabs, the slideshow, the header extras, the activity member card and the login logo, axe) |
| release | `default-phone` | `layout` and the `@phone` tests: every visitor test, "post an update, comment on it and like it", the forum flow, the photo buttons and tabs, the header extras, the activity member card and the login logo, axe |
| release | `classic-306-phone` | `layout` and the tests tagged both `@phone` and `@style` |
| release | `site` | `admin` (with the Customizer's every-setting test), `migration`, `updates`, `resilience` |

Every check runs in exactly one place: a test with no tag runs once, in
`default-desktop`; the plugin's own suite tests the plugin's settings page and
modules, so this suite doesn't repeat them, and it is not part of a theme
release.

Tags: `@slow` is left out of the quick tier; `@style` also runs in the other
styles; `@phone` also runs at phone width (in the other styles only with
`@style`); `@layout` marks the layout pass, which runs in every project. Tag a
new test `@style` only if its result can differ between the styles, and
`@phone` only if it can differ at phone width. `E2E_TIER=quick|release`
picks the tier (the npm scripts set it; default `release`). Pick a spec by
name (`npm run test:quick -- forums`) or a project with `--project`.
`tests/e2e/changed.mjs` holds the table of paths and specs for `test:changed`.

Measured on the local site (20 December 2026): quick about 2.5 minutes;
release about 12 minutes. Until then the release tier also ran the plugin's
`composer test` (over 4 minutes) and `composer test-update`, and chained the
plugin's suite (26 minutes for 452 tests): 45 minutes for a theme release.
About 1.5 of the 12 minutes are WP-CLI's own: `composer test`,
`composer test-update` and the Customizer test.

Environment:

| Variable | Default | |
| --- | --- | --- |
| `SITE_URL` | the home URL of the site `WP_CLI_BIN` points at, else `http://localhost:8886` | The site |
| `WP_CLI_BIN` | `.work/wp` (the site's wrapper, see AGENTS.md "Local development"), else `wp` | WP-CLI for the site |
| `E2E_TIER` | `release` | `quick` or `release` |
| `STYLES` | `default classic-306` | Styles for the page projects |
| `WIDTHS` | `desktop phone` | Widths for the page projects |
| `PHP` | WP-CLI's PHP | PHP for the release builds of `updates.spec.js` |
| `E2E_MAX_FAILURES` | `10` | Stop the run after this many failures; `0` runs everything |
| `E2E_BRIDGE` | on | `0` sends every call through WP-CLI instead of the test bridge |
| `E2E_CALL_LOG` | none | A file to append one line per call to: route (`bridge` or `wp-cli`), milliseconds, the command |

How they work:

- One worker, one test at a time: the site is shared.
- A run stops early instead of timing out test after test. It stops after
  10 failures (`E2E_MAX_FAILURES`). And after any failed test,
  `lib/site-watch.js` checks whether the active theme or the BuddyPress
  template pack changed since global setup. If something outside the run
  changed it (another test run, another session, the Themes screen), that
  test says what changed and every remaining test fails at once with the
  same message. Code that switches the theme on purpose records it with
  `expectSite()`; `activateTheme()` and `restoreState()` already do.
  The same file is in Buddy Extras; keep the two in step.
- The site must have Buddy Classic active with BuddyPress and its legacy
  template pack, bbPress and Buddy Extras; any content and settings
  may be there. Global setup checks that and saves the options the tests
  change (`test-results/e2e-state.json`: theme, plugins, theme mods with the
  style and menu locations, Extras settings, registration, BuddyPress pages,
  front page, widgets, group creation, bbPress's flood time); then it sets
  what the tests need (members may create groups, no flood delay, and of the
  modules of Buddy Extras only the Wall, Photos, Slides, Edit Activity and
  Tabs on, as far as the installed version has them) and creates shared fixtures for `layout.spec.js`
  (`test-results/e2e-fixtures.json`: a member, a page with a block Search
  widget in its sidebar, a primary menu item with children, a slide).
  Global teardown restores the state, also after a failed run; after a
  killed run the next setup restores it first.
- The test bridge: a WP-CLI call boots WordPress from scratch (about 0.6 s
  on the local site), and a run makes over a thousand. So global setup copies
  `lib/bridge.php` to `wp-content/mu-plugins/bc-e2e-bridge.php` and `php()`
  and `wp()` send their PHP or command to the site over HTTP instead (about
  0.05 s). The bridge answers only when `wp_get_environment_type()` is
  `local`, only POST requests from 127.0.0.1/::1, and only with the run's
  random token (its SHA-256 and a 12-hour expiry are written into the copy;
  the token is in a 0600 file in the system temp folder, and in
  `BC_E2E_BRIDGE` for the tests). It runs the PHP in the site's own request,
  after `wp_loaded`, and answers like WP-CLI: output, exit status, and a
  fatal error or uncaught exception as `PHP Fatal error: ...` with status 255.
  It knows `plugin deactivate`, `theme activate` and `option get` (a plugin is
  activated with WP-CLI: in a front-end request old names of it may already
  be declared for templates, which no site runs into);
  any other command, `php()` with `eval-file` arguments, or a failed install
  falls back to WP-CLI. Global teardown removes the copy, global setup removes
  one a killed run left behind, and the release build (`build.sh`) fails if
  the zip contains it. WP-CLI itself still runs `composer test`,
  `composer test-update` and the Customizer test. `lib/wp.js` turns on PHP's
  opcache file cache for those (`PHP_INI_SCAN_DIR`, cache in
  `test-results/php/`) and makes one login session per user. Prefer one
  `php()` call doing several steps over several calls, and shared fixtures
  from global setup over per-project `beforeAll` data.
- Tests create their own members, content, groups, forums and slides with
  WP-CLI (`lib/wp.js`, `lib/data.js`) and delete them afterwards. Their
  names start with `e2e` (logins, group slugs) or `E2E ` (post titles, nav
  menus);
  global teardown sweeps anything left with those names, so a run that
  stopped half-way leaves nothing behind.
- Every test fails on a JavaScript or console error, a failed request or an
  HTTP error for a local asset, a 5xx, a PHP error printed in a page, or a
  new PHP warning, notice or deprecation in `wp-content/debug.log`
  (`lib/fixtures.js`). Turn on `WP_DEBUG_LOG`.
- `a11y.spec.js` runs axe (WCAG 2.1 A and AA) and fails on serious or critical
  findings that are not in its `KNOWN` list; each run writes `axe.json`. Its
  "photo screens" tests scan every screen of Photos (tabs, albums, a forum
  topic, the album form, a queued upload, the viewer, the tag dialog; the
  photos page only beside a Buddy Extras with its own Photos) in every page
  project of the release tier (both styles, both widths), and the settings
  pages of Buddy Extras once per width.
  Read-only page scans run in parallel tabs inside a test (axe, the layout
  widths, the resilience pages, the privacy matrix); never in parallel
  workers, because tests change the shared site.
- `extras.spec.js` "Photos 2.0 with Buddy Classic" checks albums, the viewer
  by keyboard, the tag dialog and (`@slow`, once) who sees which album's photos; the screens whose looks depend on
  the style or width (`@style`, `@phone`) also in the other projects.
- Photos and Slides can each be run by more than one plugin, or by none, and
  the suite passes in every case. The photo tests ask the theme whether
  anything runs Photos (`photosRun()` in `lib/photos.js`), make their photos
  and albums through the pages and skip themselves when nothing does; they
  use no function, option or settings page of the plugin that runs it. A
  test of something only an older Buddy Extras has (its own slideshow, its
  Photos and Slides switches, its setting for the photos page) asks
  `extrasHas()` and skips itself, with the reason in the report.
- `slides.spec.js` tests the slideshow the theme runs: it deactivates Buddy
  Extras for its duration and activates it again, on the Plugins screen and
  with WP-CLI, which must never stop the site. The plugin's slideshow is
  tested in `extras.spec.js`.
- `admin.spec.js` runs `tests/visual/customizer.mjs`, `migration.spec.js`
  runs the theme's `composer test` and `updates.spec.js` the theme's
  `composer test-update` (port 8080 must be free). The plugin's own are run
  by Buddy Extras before its releases.

`lib/` is copied in Buddy Extras' `tests/e2e/lib`; keep the two in step
(`lib/layout.js` and `prepareSite` in `lib/data.js` are the theme's own).
