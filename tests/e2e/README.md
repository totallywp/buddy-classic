# End-to-end tests

Playwright tests of Buddy Classic with Buddy Classic Extras against the local
site. They are not run in CI (they need the site). Three tiers (see
`AGENTS.md`, "Checks" and "Releases"):

```
npm install && npx playwright install chromium   # once
npm run test:quick      # after every change, about 2.5 minutes
npm run test:changed    # quick + the release-tier specs for risky areas changed since origin/main
npm run test:release    # before a release only: the full suite, then the plugin's (test:e2e:all is an alias)
npm run test:e2e        # this repo's release tier only
```

| Tier | Project | Runs |
| --- | --- | --- |
| quick | `default-desktop` | `visitor`, `member`, `forums`, `extras` (without `@slow`), `layout` |
| quick | `default-phone`, `classic-306-desktop`, `classic-306-phone` | `layout` |
| release | `default-desktop` | `visitor`, `member`, `forums`, `extras`, `layout` |
| release | `classic-306-desktop` | the same without `@once` (the Extras plugin and module switches, which don't depend on the style) |
| release | `<style>-phone` | `layout` and the `@phone` tests: every visitor test, "post an update, comment on it and like it", the forum flow |
| release | `site` | `a11y` (both styles and widths), `admin` (with the Customizer's every-setting test), `migration`, `updates`, `resilience` |

Tags: `@slow` is left out of the quick tier, `@once` runs only in the first
desktop project, `@phone` also runs at phone width in the release tier,
`@layout` marks the layout pass. `E2E_TIER=quick|release` picks the tier (the npm scripts set it;
default `release`). Pick a spec by name (`npm run test:quick -- forums`) or a
project with `--project`. `tests/e2e/changed.mjs` holds the table of paths
and specs for `test:changed`.

Measured on the local site (December 2026, with the review content): quick
about 2.5 minutes (3.2 with one axe run, which is why axe is release-only);
release 12.0 minutes for this repo plus 2.1 for the plugin's suite. Before the split, the one full run took 26 minutes.

Environment:

| Variable | Default | |
| --- | --- | --- |
| `SITE_URL` | the home URL of the site `WP_CLI_BIN` points at, else `http://buddyboss-27.local` | The site |
| `WP_CLI_BIN` | `../../../../dev/wp`, else `wp` | WP-CLI for the site |
| `E2E_TIER` | `release` | `quick` or `release` |
| `STYLES` | `default classic-306` | Styles for the page projects |
| `WIDTHS` | `desktop phone` | Widths for the page projects |
| `PHP` | WP-CLI's PHP | PHP for the release builds of `updates.spec.js` |
| `E2E_MAX_FAILURES` | `10` | Stop the run after this many failures; `0` runs everything |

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
  The same file is in Buddy Classic Extras; keep the two in step.
- The site must have Buddy Classic active with BuddyPress and its legacy
  template pack, bbPress and Buddy Classic Extras; any content and settings
  may be there. Global setup checks that and saves the options the tests
  change (`test-results/e2e-state.json`: theme, plugins, theme mods with the
  style and menu locations, Extras settings, registration, BuddyPress pages,
  front page, widgets, group creation, bbPress's flood time); then it sets
  what the tests need (members may create groups, no flood delay, every
  Extras module on) and creates shared fixtures for `layout.spec.js`
  (`test-results/e2e-fixtures.json`: a member, a page with a block Search
  widget in its sidebar, a primary menu item with children, a slide).
  Global teardown restores the state, also after a failed run; after a
  killed run the next setup restores it first.
- Every WP-CLI call boots WordPress. `lib/wp.js` turns on PHP's opcache file
  cache for them (`PHP_INI_SCAN_DIR`, cache in `test-results/php/`), which
  halves the cost, and makes one login session per user. Prefer one `php()`
  call doing several steps over several calls, and shared fixtures from
  global setup over per-project `beforeAll` data.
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
  "photo screens" tests scan every Photos 2.0 screen of Buddy Classic Extras
  (tabs, albums, the photos page, a forum topic, the album form, a queued
  upload, the viewer, the tag dialog, the settings page and the Media copy
  card) in both styles and widths.
- `extras.spec.js` "Photos 2.0 with Buddy Classic" checks albums, the viewer
  by keyboard, the tag dialog and (`@slow`) who sees which album's photos, in
  both styles at both widths.
- `admin.spec.js` runs `tests/visual/customizer.mjs`, `migration.spec.js`
  runs `composer test` of both repos and `updates.spec.js` runs
  `composer test-update` of both repos (port 8080 must be free).

`lib/` is copied in Buddy Classic Extras' `tests/e2e/lib`; keep the two in step
(`lib/layout.js` and `prepareSite` in `lib/data.js` are the theme's own).
