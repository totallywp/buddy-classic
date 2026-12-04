# End-to-end tests

Playwright tests of Buddy Classic with Buddy Classic Extras against the local
site. They are not run in CI (they need the site); run them before every
release (see `AGENTS.md`, "Checks" and "Releases").

```
npm install && npx playwright install chromium   # once
npm run test:e2e                                 # this theme's suite
npm run test:e2e:all                             # and then the plugin's (tests/e2e in buddy-classic-extras)
```

Environment:

| Variable | Default | |
| --- | --- | --- |
| `SITE_URL` | `http://buddyboss-27.local` | The site |
| `WP_CLI_BIN` | `../../../../dev/wp`, else `wp` | WP-CLI for the site |
| `STYLES` | `default classic-306` | Styles for the page projects |
| `WIDTHS` | `desktop phone` | Widths for the page projects |
| `PHP` | WP-CLI's PHP | PHP for the release builds of `updates.spec.js` |

Projects: `<style>-<width>` runs `visitor`, `member`, `extras` and `forums`
in each style at 1440 and 390 px; `site` runs `a11y`, `admin`, `migration`,
`updates` and `resilience` once. Pick with `--project`, or a spec by name
(`npm run test:e2e -- forums`).

How they work:

- One worker, one test at a time: the site is shared.
- The site must start in its normal state (Buddy Classic active with
  BuddyPress and its legacy template pack, bbPress and Buddy Classic Extras).
  Global setup checks that and saves the options the tests change
  (`test-results/e2e-state.json`); global teardown restores them.
- Tests create their own members, content, groups, forums and slides with
  WP-CLI (`lib/wp.js`, `lib/data.js`) and delete them afterwards. Their
  names start with `e2e` (logins, group slugs) or `E2E ` (post titles);
  global teardown sweeps anything left with those names, so a run that
  stopped half-way leaves nothing behind.
- Every test fails on a JavaScript or console error, a failed request or an
  HTTP error for a local asset, a 5xx, a PHP error printed in a page, or a
  new PHP warning, notice or deprecation in `wp-content/debug.log`
  (`lib/fixtures.js`). Turn on `WP_DEBUG_LOG`.
- `a11y.spec.js` runs axe (WCAG 2.1 A and AA) and fails on serious or critical
  findings that are not in its `KNOWN` list; each run writes `axe.json`.
- `admin.spec.js` runs `tests/visual/customizer.mjs`, `migration.spec.js`
  runs `composer test` of both repos and `updates.spec.js` runs
  `composer test-update` of both repos (port 8080 must be free).

`lib/` is copied in Buddy Classic Extras' `tests/e2e/lib`; keep the two in step.
