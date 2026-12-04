# Buddy Classic

A community-maintained fork of the BuddyBoss 3.x theme for BuddyPress and bbPress, updated to run on current PHP, WordPress and BuddyPress.

Not affiliated with or endorsed by BuddyBoss.

## Status

Early development (version 0.9.0, based on BuddyBoss 3.1.3). Distributed through GitHub releases.

## Requirements

- PHP 7.4 or newer
- WordPress 6.4 or newer
- BuddyPress 12 or newer, with the "legacy" template pack
- bbPress (optional)

## Switching from BuddyBoss 3.x

Activate Buddy Classic (or a child theme of it). On activation, and on the next page load after an update, the theme copies your BuddyBoss 3.x settings and content to the Buddy Classic names:

- theme options, Customizer colours, fonts, logo, Toolbar layout and social links;
- menu locations, widgets in the theme's sidebars, and the login widget;
- Wall and Photos activity data, and the homepage slides;
- the metadata of uploaded photos, so existing thumbnails are reused.

Settings are read from the BuddyBoss theme and from any BuddyBoss child theme you used. The migration only copies: old values are never deleted, and anything already set in Buddy Classic is never overwritten, so it is safe to run more than once and you can switch back. The one exception is the slides, whose post type is renamed in place (`buddyboss_slides` to `buddy_classic_slides`) so they are not duplicated.

With WP-CLI you can preview or rerun it:

```sh
wp buddy-classic migrate --dry-run       # show what would be copied
wp buddy-classic migrate                 # copy
wp buddy-classic migrate --revert-slides # give the slides their old post type back before switching back to BuddyBoss 3.x
```

## Child themes

A child theme must name Buddy Classic as its parent:

```
Template: buddy-classic
```

A child theme with `Template: buddyboss` cannot work with Buddy Classic. WordPress looks the parent up by folder name, and Buddy Classic lives in `buddy-classic`. Renaming the Buddy Classic folder to `buddyboss` is not supported either: it would clash with the original theme and break updates. Change the `Template:` line in your child theme's `style.css`.

All theme code was renamed to the `buddy_classic_` / `Buddy_Classic_` / `BUDDY_CLASSIC_` prefixes and the `buddy-classic` text domain. To give child themes time to update, the old names keep working for now and emit a deprecation notice when `WP_DEBUG` is on. The back-compat code lives in `inc/deprecated.php`:

- **Hooks:** `buddyboss_before_header`, `buddyboss_after_header`, `buddyboss_inside_wrapper`, `buddyboss_pics_pic_posted`, `buddyboss_add_attachment`, and the filters `buddyboss_author_bio_avatar_size`, `buddyboss_attachment_size` and `buddyboss_pics_pictures` still fire. Their new names start with `buddy_classic_` instead of `buddyboss_`.
- **Pluggable functions:** if your child theme defines `buddyboss_entry_meta()`, `buddyboss_comment()`, `buddyboss_content_nav()` or `buddyboss_addgravatar()`, it still overrides the theme's version.
- **Functions:** `buddyboss()`, `buddyboss_pagination()`, `buddyboss_is_admin()`, `buddyboss_is_bp_active()` and `buddyboss_log()` call their `buddy_classic_` replacements.
- **Constants and globals:** `BUDDYBOSS_DEBUG`, `BUDDYBOSS_WALL_ENABLED`, `BUDDYBOSS_PICS_ENABLED`, `BUDDYBOSS_PICS_SLUG`, `$buddyboss`, `$buddyboss_wall`, `$buddyboss_pics` and `$buddyboss_js_params` still work. Defining an old constant before the theme loads still sets the new one.

Other things to check in a child theme:

- The theme code moved from `buddyboss-inc/` to `inc/` (for example `buddyboss-inc/theme-functions.php` is now `inc/theme-functions.php`), and `js/buddyboss.js` is now `js/buddy-classic.js`.
- Script and style handles were renamed (for example `buddyboss-main` is now `buddy_classic_main`). Update any `wp_dequeue_script()` / `wp_dequeue_style()` calls.
- Most CSS classes and ids are unchanged (`#item-nav`, `#mobile-header`, `.activity-wall`, …). The ones that carried the BuddyBoss name were renamed; update child-theme CSS and scripts that use them:

  | Old | New |
  | --- | --- |
  | `#buddyboss-pics-grid` | `#photos-grid` |
  | `#is-buddyboss-pics-grid` | `#is-photos-grid` |
  | `.buddyboss-pics-progress`, `-progress-value`, `-progress-bar` | `.photos-progress`, `.photos-progress-value`, `.photos-progress-bar` |
  | `.buddyboss-pics-picture`, `-picture-wrap`, `-picture-link` | `.photos-picture`, `.photos-picture-wrap`, `.photos-picture-link` |
  | `.buddyboss_pics_action` | `.photos-action` |
  | `.buddyboss-popup`, `-popup-content`, `-popup-height`, `-popup-comments`, `-popup-image` | `.photos-popup`, `.photos-popup-content`, … |
  | `.buddyboss-activity-ajax` | `.photos-activity-ajax` |
  | `body.buddyboss-active-pics` | `body.photos-active` |
  | `body.buddyboss-active-wall` | `body.wall-active` |
  | `.buddyboss_slides_container` | `.slides-container` |
  | `.buddyboss-bp-legacy` | `.buddy-classic-bp-legacy` |
  | `.buddyboss-login-widget` (profile login widget) | `.buddy-classic-login-widget` |

- JavaScript globals were renamed: `window.BuddyBoss` is now `window.BuddyClassic` and `BuddyBoss_is_mobile` is now `BuddyClassic_is_mobile`. The old names are kept as deprecated aliases for now. `BuddyBossMobileJS` is now `BuddyClassicMobileJS`; the old global `BuddyBossSwiperClass` (Photos lightbox) is no longer global.

## Development

See `AGENTS.md` for the checks (`composer check`) and the integration and HTTP tests (`composer test`, `composer test-http`).

## License

GPL v3 or later, as the original theme. See `_license.txt`. Bundled third-party files and their licences are listed in `LICENSES.md`.
