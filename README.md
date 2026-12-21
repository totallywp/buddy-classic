# Buddy Classic

A community-maintained fork of the BuddyBoss 4.x theme for BuddyPress and bbPress, updated to run on current PHP, WordPress and BuddyPress.

Not affiliated with or endorsed by BuddyBoss.

## Status

Based on BuddyBoss 4.x. The first public release is 1.0.0. Distributed through [GitHub releases](https://github.com/totallywp/buddy-classic/releases) only.

## Documentation

The [user guide](docs/user-guide/README.md) covers installing the theme, every Customizer setting, BuddyPress and bbPress, switching from BuddyBoss and child themes. It is also published at [totallywp.com/docs/product/buddy-classic/](https://totallywp.com/docs/product/buddy-classic/).

## Installation and updates

1. Install BuddyPress and choose the "BP Legacy" template pack (Settings > BuddyPress > Options).
2. Download **`buddy-classic.zip`** from the [latest release](https://github.com/totallywp/buddy-classic/releases/latest) and upload it under Appearance > Themes > Add New > Upload Theme. Don't use GitHub's "Source code" zip: it contains the development files and unpacks to the wrong folder name.
3. Activate Buddy Classic. Optionally install [Buddy Extras](https://github.com/totallywp/buddy-extras/releases/latest).

Updates come from the same GitHub releases and appear under Dashboard > Updates like any other theme update (`style.css` has `Update URI: https://github.com/totallywp/buddy-classic`, so WordPress.org is never asked). Appearance > Buddy Classic shows the installed and latest version, has a "Check for updates now" button and a switch for automatic updates. Pre-releases and releases that need a newer WordPress or PHP than the site has are never installed. A site checks for updates while Buddy Classic, or a child theme of it, is the active theme. A copy that is a git checkout is never offered an update (WordPress would replace the folder, `.git` included): update it with git.

## Requirements

- PHP 7.4 or newer
- WordPress 6.4 or newer
- BuddyPress 12 or newer, with the "legacy" template pack
- bbPress (optional)
- [Buddy Extras](https://github.com/totallywp/buddy-extras) (optional, recommended): social features for your community, such as member Walls with likes, reactions, polls, post editing, privacy and safety tools

## Slides: the homepage slideshow

The slideshow of BuddyBoss 3.x is part of the theme (`inc/slides/`). It was in the plugin Buddy Extras from 1.0.0 until 1.4.0.

- Slides are posts of the type `buddy_classic_slides`, under **Slides** in the admin menu. The front page and the Front Page Template show the published ones; `[buddy_classic_slides]` shows them on any other page. The shortcodes of the plugin, `[buddy_extras_slides]` and `[bc_extras_slides]`, keep working.
- The switch is Customize > Buddy Classic > Slideshow. Without a choice there, the one made in the plugin counts.
- A Buddy Extras that still has Slides keeps running them, and the theme then only shows them. `buddy_classic_slides_owner()` (in `inc/extras.php`) says who does: `plugin`, `theme` or `none` (the plugin is active but was not loaded in this request).
- Child themes: the markup, ids and classes are those the plugin printed. Override it with `template-parts/slides.php`; a copy of the plugin's template in `buddy-extras/slides.php` still works, and so does a `content-slides.php` that calls `buddy_extras_slides()` (with a deprecation notice; use `buddy_classic_slides()`). The timing has the filter `buddy_classic_slides_options`; `buddy_extras_slides_options` still works. The handles are `buddy_classic_slides` (style) and `buddy_classic_slider` (script).
- The theme never deletes slides.

## Wall and Photos

The Wall of BuddyBoss 3.x is in the plugin **Buddy Extras** (`buddy-extras`), which adds social features to BuddyPress communities. Photos were in it too, up to its version 1.6.0; newer versions leave them to a plugin of their own, which answers to the same names. The theme has the look of both (`css/extras.css`) and the places in its templates where they appear; the plugins hold the features, their settings (for the Wall: Settings > Buddy Extras) and their data.

- Without these plugins the theme works as a plain BuddyPress theme: no Walls (members' activity, "My Favorites"), no photo uploads. While Buddy Extras is not active, the Dashboard, Themes and Plugins screens show a notice with a link to download or activate it; it can be dismissed.
- The theme calls the plugins only through `function_exists()`-guarded calls and the `buddy_classic_activity_post_form_icons` action (in `buddypress/activity/post-form.php`, where the plugin that runs Photos prints its "Add Photos" button, and Buddy Extras the other tools of the post form). A child theme with its own copy of the post form (from bp-legacy or BuddyBoss 4.x) needs no change: the plugins add their buttons to a form without that action themselves. `buddy_classic_extras_active( 'wall' | 'photos' | 'slides' )` (in `inc/extras.php`) says whether a module is on.
- The theme declares `add_theme_support( 'buddy-extras' )`, which tells the plugin that the theme has its own places for the Like buttons and the tools of the post form (and for the slideshow, with a Buddy Extras that still has Slides).
- Buddy Classic 1.1.0 styles Photos 2.0 of Buddy Extras 1.1.0 (several photos per post, albums, group photos, the photos page, friend tagging, forum photos) in both styles, on desktop and phone. Photos 2.0 replaces the BuddyBoss Media plugin; where to find the move from it is in the Buddy Extras [README](https://github.com/totallywp/buddy-extras#moving-from-buddyboss-media).

## Customizer settings

Everything the theme lets you set is under Appearance > Customize > **Buddy Classic** (Appearance > Buddy Classic links to each section):

| Section | Settings |
| --- | --- |
| Style | Default or Classic (3.0), see below; the navigation bar full width or as wide as the page, and for the latter its corners (rounded like the style's buttons by default, square, or 2 to 20 pixels) |
| Logo | An image in place of the site title, also on the login page (at most 320 pixels wide there); optionally in the phone header too, with an optional version for its coloured bar |
| Header | Off by default, each on its own: a banner image (with a link and a text for screen readers) next to the logo on large screens, and a sign-up button for logged-out visitors while registration is open (your text and link; the registration page by default), at the end of a full-width navigation bar, next to a bar as wide as the page (the bar makes room for it, and the button is as tall), or as a bar under the phone header |
| Layout colours, Text colours | Toolbar, header, navigation, links and buttons, icons, page background, footer top and bottom, site title, slideshow text, headings, body text |
| Fonts | Site title, slideshow, headings and body text, from a fixed list of system and bundled fonts |
| Slideshow | Whether to use slides (only while the theme runs them, see above) |
| Default avatars | The picture for members and groups without one of their own: BuddyPress's default (Gravatar, or its "mystery person"), the bundled silhouette and globe, or your own image |
| Footer | The footer text (`{year}` and `{site}` are filled in; links and simple formatting are allowed) and whether to show the "Powered by Buddy Classic" credit |
| Social links | Footer icons for Facebook, X (Twitter), LinkedIn, YouTube, Instagram, Pinterest and an e-mail address |
| Toolbar | The Toolbar layout on desktop (full width or floating on the right) |

Colours, fonts and the navigation bar's width and corners change the preview as you edit; the logo, header extras, footer and social links refresh only their part of the page (turning the banner or the button on reloads the preview once). The sign-up button always shows in the preview, also while you are logged in. A colour or font left empty keeps the style's own, so each style keeps its look until you change something.

The site icon (favicon) is WordPress's Site Icon (Customize > Site Identity), and one-off CSS goes in Customize > **Additional CSS**: neither needs a child theme. This replaces the BuddyBoss 3.x child theme's `images/favicon.ico`, `images/avatar-*.jpg` and `css/custom.css`; Buddy Classic does not read those files.

The colours and fonts end up in one inline stylesheet (handle `buddy_classic_customizer`), printed after the theme's stylesheets. The values are CSS custom properties on `:root`, so child-theme CSS can use them: `--buddy-classic-links-color`, `--buddy-classic-header-bg-color` and so on (one per colour setting, named after it), and `--buddy-classic-body-font`, `--buddy-classic-heading-font`, `--buddy-classic-site-title-font`, `--buddy-classic-slideshow-font`, and `--buddy-classic-nav-radius` (the corners of a bar as wide as the page, e.g. `12px`). A property exists only while its setting has a value. The theme's stylesheets also set `--buddy-classic-button-radius`, the radius of the style's buttons and tabs (3px in both styles), which the bar and the sign-up button use when no corners are chosen.

Filters for child themes and plugins:

- `buddy_classic_customizer_css_rules` (rules, style) and `buddy_classic_customizer_css` (CSS, values): change which elements a colour or font applies to, or the finished stylesheet.
- `buddy_classic_default_avatar_url` (URL, `'member'` or `'group'`, choice): the default avatar picture.
- `buddy_classic_footer_text` and `buddy_classic_footer_credit` (HTML): the two parts of the footer line; return `''` to hide one.

## Styles: Default and Classic (3.0)

Appearance > Customize > Buddy Classic > Style offers two looks for the same templates:

- **Default**: the Buddy Classic look, which carries on BuddyBoss 3.1 (dark Toolbar, coloured navigation, Open Sans, flat buttons, dark footer).
- **Classic (3.0)**: the BuddyBoss 3.0 look (white header with the logo on the left, floating grey Toolbar buttons, dark navigation bar, Helvetica/Arial, grey gradient buttons, a white page box on a light grey background, and the blue header bar on phones).

All the Customizer settings apply to both styles. In Classic (3.0) the Toolbar is floating unless you chose Fixed, and the colours you leave empty keep 3.0's own. Switching style changes no other setting.

For child themes:

- A style only swaps stylesheets, under the same handles: `css/wordpress.css`, `buddypress.css`, `bbpress.css`, `plugins.css`, `adminbar-*.css` and `extras.css` are loaded from `css/styles/classic-306/` instead, followed by `css/styles/classic-306/classic-306.css` (handle `buddy_classic_style_classic_306`). Dequeueing a handle or depending on one works in both styles.
- The body gets the class `buddy-classic-style-default` or `buddy-classic-style-classic-306`; scope child-theme CSS for one style with it.
- The only template difference is the post meta, which Classic (3.0) prints under the post in 3.0's wording (`template-parts/classic-306/entry-meta.php`, which a child theme can override).
- The `buddy_classic_style` filter forces a style, for example `add_filter( 'buddy_classic_style', fn() => 'classic-306' );`. `buddy_classic_get_style()` and `buddy_classic_is_style( 'classic-306' )` tell which one is active.

## Switching from BuddyBoss 3.x or 4.x

Activate Buddy Classic (or a child theme of it). On activation, and on the next page load after an update, the theme copies your BuddyBoss 3.x or 4.x settings and content to the Buddy Classic names:

- theme options, Customizer colours, fonts, logo, Toolbar layout and social links;
- menu locations, widgets in the theme's sidebars, and the login widget;
- the "BuddyBoss Man" picture under Settings > Discussion > Default Avatar, which becomes the "Buddy Classic silhouette" (the one setting changed in place, because WordPress keeps it in a single option; the old value is kept in the option `buddy_classic_migrated_avatar_default`).

BuddyBoss 4.x stores the same settings as 3.1, plus a few of its own:

- its Custom CSS (Customize > Custom CSS) is added at the end of Customize > Additional CSS, under a comment saying where it came from, and only once;
- its logo, which 4.x saved as a relative URL, becomes a full URL;
- the front page slider shortcode, the featured image size of single posts, infinite scrolling of the activity stream and the minify switches have no equivalent in Buddy Classic. They are left where they are and `wp buddy-classic migrate` lists them as "no equivalent". To keep a slider, put its shortcode in the front page's content or in a Shortcode block in a Homepage widget area.

Settings are read from the BuddyBoss theme (installed as `buddyboss` for 4.x) and from any BuddyBoss child theme you used, also one you deleted since; the theme that was active before the switch wins. A BuddyBoss child theme that now runs on Buddy Classic (see "Child themes") has its own settings copied when you activate it. The migration only copies: old values are never deleted, and anything already set in Buddy Classic is never overwritten, so it is safe to run more than once and you can switch back.

The homepage slides of BuddyBoss 3.x get their current post type (`buddyboss_slides` becomes `buddy_classic_slides`, in place, because a copy would double them) and the picture size its current name. The ids are recorded, and `--revert-slides` undoes it before you return to BuddyBoss 3.x. While Buddy Extras runs Slides, the plugin does this instead.

The Wall switch and the Wall's activity data are copied by Buddy Extras when you activate it (see its readme), and photos by the plugin that runs them; the two never touch each other's data. A BuddyBoss 4.x site that used the BuddyBoss Media plugin gets its photos, albums and tags copied by the plugin that runs Photos, after switching the theme: see [Moving from BuddyBoss Media](https://github.com/totallywp/buddy-extras#moving-from-buddyboss-media).

With WP-CLI you can preview or rerun it:

```sh
wp buddy-classic migrate --dry-run         # show what would be copied
wp buddy-classic migrate                   # copy
wp buddy-classic migrate --revert-slides   # give migrated slides their old post type back
wp buddy-extras migrate --dry-run  # the same for the Wall (plugin active)
```

## Child themes

Most sites don't need one: see "Customizer settings" above. For template or PHP changes, start from the starter child theme in `docs/child-theme/` of the git repository (it is not in the release zip): copy the folder to `wp-content/themes/`, and activate it.

A child theme must name Buddy Classic as its parent:

```
Template: buddy-classic
```

A child theme with `Template: buddyboss` (every BuddyBoss 4.x child theme) cannot work with Buddy Classic. WordPress looks the parent up by folder name, and Buddy Classic lives in `buddy-classic`. Renaming the Buddy Classic folder to `buddyboss` is not supported either: it would clash with the original theme and break updates. Change the `Template:` line in your child theme's `style.css`, then activate the child theme again under Appearance > Themes: until then WordPress keeps the parent it had. On that activation the theme copies the child theme's own BuddyBoss settings to the Buddy Classic names.

All theme code was renamed to the `buddy_classic_` / `Buddy_Classic_` / `BUDDY_CLASSIC_` prefixes and the `buddy-classic` text domain. To give child themes time to update, the old names keep working for now. The old hooks and functions emit a deprecation notice when `WP_DEBUG` is on (a hook only when something is hooked to it); the old constants, globals, style and script handles and JavaScript objects do not. The back-compat code lives in `inc/deprecated.php`:

- **Hooks:** `buddyboss_before_header`, `buddyboss_after_header`, `buddyboss_inside_wrapper`, and the filters `buddyboss_author_bio_avatar_size` and `buddyboss_attachment_size` still fire. Their new names start with `buddy_classic_` instead of `buddyboss_`. The Photos hooks (`buddyboss_pics_pic_posted`, `buddyboss_add_attachment`, `buddyboss_pics_pictures`) still fire when the plugin that runs Photos is active; in Buddy Extras up to 1.6.0 their new names are `buddy_extras_photo_posted`, `buddy_extras_photo_uploaded` and `buddy_extras_photos_template`.
- **Pluggable functions:** if your child theme defines `buddyboss_entry_meta()`, `buddyboss_comment()`, `buddyboss_content_nav()` or `buddyboss_addgravatar()`, it still overrides the theme's version.
- **Functions:** `buddyboss()`, `buddyboss_pagination()`, `buddyboss_is_admin()`, `buddyboss_is_bp_active()` and `buddyboss_log()` call their `buddy_classic_` replacements.
- **Constants and globals:** `BUDDYBOSS_DEBUG`, `$buddyboss` and `$buddyboss_js_params` still work; a `BUDDYBOSS_DEBUG` defined in `wp-config.php` still sets the new constant. `BUDDYBOSS_WALL_ENABLED`, `BUDDYBOSS_PICS_ENABLED` and `BUDDYBOSS_PICS_SLUG` always exist, and so do the `$buddyboss_wall` and `$buddyboss_pics` globals while the Wall and Photos are on. Older versions of Buddy Extras and of the plugin that runs Photos define them; whatever they no longer define, the theme defines (since 1.4.2) from what the plugins say under their own names. Without the plugin the switch is `false`, and the slug is the one stored on the site or `'pictures'`. A `BUDDYBOSS_WALL_ENABLED` or `BUDDYBOSS_PICS_ENABLED` defined in `wp-config.php` still switches the module on or off; one defined in a child theme's `functions.php` comes too late now, because plugins load before themes.
- **More helpers** (since 1.1.0): `buddyboss_is_plugin_active()`, `buddyboss_is_login_page()`, `buddyboss_get_fontstack()` and `buddyboss_sanitize_text()` (still usable as a Customizer `sanitize_callback`).
- **BuddyBoss 4.x** (since 1.1.0): `buddyboss_post_featured_image_sizes()` and its `buddyboss_post_featured_image_size` filter; a child theme's own `buddyboss_dequeue_styles()` (pluggable since 4.2.5) runs on `wp_enqueue_scripts` as in 4.x; while a child theme is active the `BuddyBossOptions` JavaScript object (`select_label`, `post_in_label`, `tpl_url`, `child_url`, `user_profile`) is printed, through the `buddyboss_js_vars` filter. 4.x's `buddyboss_guard()` (slides need a featured image) is not run: the theme has its own slides (see "Slides: the homepage slideshow").
- **Photos and Wall template helpers** of 3.x templates copied into a child theme (`buddyboss_has_pics()`, `buddyboss_the_pic()`, `get_buddyboss_pic_*()`, `buddyboss_pics_pagination()`, `wall_add_likes_comments()`) are kept by the plugins: the last one by Buddy Extras up to 3.0.0 (and by the theme since 1.4.2, on the pages it prints, when no plugin has it), the others by the plugin that runs Photos.

Other things to check in a child theme:

- Its own PHP may be older than the PHP your site runs now, and its CSS may assume BuddyBoss's colours: check its `functions.php` and includes with `WP_DEBUG` on (a hooked callback that asks for more arguments than the hook passes is a fatal error on PHP 8), and its colour overrides against the Buddy Classic style you chose. A BuddyBoss 4.x child theme's copies of BuddyBoss Media templates are covered by the plugin that runs Photos (see its README).

- The theme code moved from `buddyboss-inc/` to `inc/` (for example `buddyboss-inc/theme-functions.php` is now `inc/theme-functions.php`), and `js/buddyboss.js` is now `js/buddy-classic.js`.
- Script and style handles were renamed (for example `buddyboss-main` is now `buddy_classic_main`). The old names `buddyboss-wp-frontend`, `buddyboss-bp-frontend`, `buddyboss-bbpress-frontend`, `buddyboss-wp-plugins`, `buddyboss-main` and `buddyboss-buddypress-js` are registered as aliases that load the new ones, so a child theme's stylesheet or script that depends on them still loads after them. Dequeueing an old name does not remove the new one: update any `wp_dequeue_script()` / `wp_dequeue_style()` calls.
- Most CSS classes and ids are unchanged (`#item-nav`, `#mobile-header`, `.activity-wall`, …). The ones that carried the BuddyBoss name were renamed; update child-theme CSS and scripts that use them:

  | Old | New |
  | --- | --- |
  | `#buddyboss-pics-grid` | `#photos-grid` |
  | `.buddyboss-pics-picture`, `-picture-wrap`, `-picture-link` | `.photos-picture`, `.photos-picture-wrap`, `.photos-picture-link` |
  | `.buddyboss_pics_action` | `.photos-action` |
  | `body.buddyboss-active-pics` | `body.photos-active` |
  | `body.buddyboss-active-wall` | `body.wall-active` |
  | `.buddyboss_slides_container` | `.slides-container` |
  | `.buddyboss-bp-legacy` | `.buddy-classic-bp-legacy` |
  | `.buddyboss-login-widget` (profile login widget) | `.buddy-classic-login-widget` |

- Copies of the old `buddypress/members/single/pictures.php` or `pictures-loop.php` in a child theme: the Photos tab now uses `buddypress/members/single/pictures-loop.php` of the plugin that runs Photos (a child theme can still override it), shown inside the theme's own profile layout. Since Buddy Extras 1.1.0 photos open in a viewer on the page itself; links to the 1.0 photo page (`?bc_extras_photo_page=true`) redirect to the post and open the viewer there.
- A BuddyBoss 3.x child theme's `images/avatar-member.jpg`, `images/avatar-group.jpg` and `images/favicon.ico` are no longer used: choose the pictures in Customize > Buddy Classic > Default avatars and the icon in Customize > Site Identity. Its `css/custom.css` still loads if its `functions.php` enqueues it, but Additional CSS does the same without a child theme.
- The footer's "Designed by BuddyBoss" credit is gone. The footer line is `buddy_classic_footer_credits()` now (text and credit, see the filters above) and the social icons `buddy_classic_social_links()`; the header's logo or site title is `buddy_classic_site_branding()`. A child theme's copy of `header.php` or `footer.php` keeps working, but its own markup does not update live in the Customizer.
- JavaScript globals were renamed: `window.BuddyBoss` is now `window.BuddyClassic` and `BuddyBoss_is_mobile` is now `BuddyClassic_is_mobile`. The old names are kept as deprecated aliases for now. `BuddyBossMobileJS` is now `BuddyClassicMobileJS`; the old global `BuddyBossSwiperClass` (Photos lightbox) is no longer global.

## Development

See `AGENTS.md` for the checks (`composer check`), the integration, HTTP and update-path tests (`composer test`, `composer test-http`, `composer test-update`), the Playwright tests of the styles and the Customizer (`npm run test-visual`, `npm run test-customizer`) and the release process. Buddy Extras is a separate repository with the same tooling.

Releases are built by `.github/workflows/release.yml` when a `vX.Y.Z` tag is pushed: it checks the version numbers and the changelog, builds `buddy-classic.zip` (the repository minus `.distignore`) and `update.json` with `.github/scripts/build.sh`, and publishes the release. Run `.github/scripts/build.sh vX.Y.Z` locally to see exactly what would ship (`build/files.txt`).

## License

GPL v3 or later, as the original theme. See `_license.txt`. Bundled third-party files and their licences are listed in `LICENSES.md`.
