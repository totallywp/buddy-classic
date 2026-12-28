# Licences of bundled and loaded resources

Buddy Classic is released under the GNU General Public License, version 3 or later (see `_license.txt`). It is a fork of the BuddyBoss 3.x theme, Copyright BuddyBoss.com, which was released under the same licence. Buddy Classic is not affiliated with or endorsed by BuddyBoss.

This file lists every third-party file in the theme and every remote resource it loads, with its origin, version and licence. All of them are compatible with GPLv3. Where a file states no origin or licence itself, the entry says how it was checked.

## Theme code

| Files | Origin | Licence | GPL-compatible |
| --- | --- | --- | --- |
| All PHP, CSS and JavaScript not listed below | BuddyBoss 3.x theme (Copyright BuddyBoss.com), modified by Buddy Classic contributors | GPLv3 or later | Yes |
| `buddypress/**`, `css/buddypress.css`, most of `js/buddypress.js` | Based on the BuddyPress legacy template pack and the old bp-default theme (Copyright BuddyPress contributors) | GPLv2 or later | Yes |
| `bbpress/**`, `css/bbpress.css` | Based on the bbPress default templates (Copyright bbPress contributors) | GPLv2 or later | Yes |
| `js/slider.js`, `css/slides.css` | The homepage slideshow, written for Buddy Classic (the script replaced an earlier third-party slider whose licence could not be established; see "Removed during the licence audit"). In the plugin Buddy Extras (now CommunityKit) from 1.0.0 until Buddy Classic 1.4.0 | Script GPLv2 or later, stylesheet GPLv3 or later | Yes |
| `screenshot.png` | A screenshot of Buddy Classic itself (a member profile on a test site, taken with Playwright at 1200×900; the avatars are BuddyPress's bundled `bp-core/images/mystery-man.jpg`, GPLv2 or later, served in place of Gravatar while taking it; no photos) | GPLv3 or later, with the theme | Yes |

## Bundled JavaScript libraries

| File | Library | Version | Origin | Licence | GPL-compatible |
| --- | --- | --- | --- | --- | --- |
| `js/idangerous.swiper.js` | Swiper by iDangero.us (Vladimir Kharlampidi) | 1.9.2+ | https://idangero.us/swiper/ | GPL and MIT (header says "Licensed under GPL & MIT") | Yes |
| `js/jquery.fitvids.js` | FitVids (Chris Coyier, Dave Rupert) | 1.1 (npm `fitvids.js` 1.2.0) | https://github.com/davatron5000/FitVids.js | WTFPL | Yes |
| `js/jquery.touchSwipe.min.js` | jQuery TouchSwipe (Matt Bryson) | 1.6.19 (file header says 1.6.18) | https://github.com/mattbryson/TouchSwipe-Jquery-Plugin (npm `jquery-touchswipe`) | MIT or GPLv2 (dual, stated in the file header) | Yes |
| `js/buddypress.js` (bottom of file) | jQuery Easing (George McGinley Smith) | 1.3 | http://gsgd.co.uk/sandbox/jquery/easing/ | BSD | Yes |

jQuery Easing was copied from the BuddyPress bp-default `global.js`, which shipped it in the same form. `js/buddypress.js` used to inline three more plugins from the same file (jQuery ScrollTo, jQuery Cookie and jQuery Query, whose versions could not be established); it now uses the copies BuddyPress registers itself (`bp-jquery-scroll-to`, `bp-jquery-cookie`, `bp-jquery-query`), which BuddyPress lists with their versions and licences.

## Bundled fonts

| Files | Font | Version | Origin | Licence | GPL-compatible |
| --- | --- | --- | --- | --- | --- |
| `fonts/open-sans/*.woff2`, `fonts/open-sans/open-sans.css` | Open Sans (variable, weights 300–800, normal and italic; latin, latin-ext, cyrillic, cyrillic-ext, greek, greek-ext, vietnamese and hebrew subsets) | 5.3.0 of the npm package `@fontsource-variable/open-sans` | https://github.com/googlefonts/opensans via https://fontsource.org | SIL OFL 1.1 (`fonts/open-sans/OFL.txt`). The CSS was written for Buddy Classic from the package's CSS | Yes (with GPLv3) |
| `fonts/font-awesome/fonts/fontawesome-webfont.woff2`, `.woff` | Font Awesome (Dave Gandy) | 4.7.0 (npm `font-awesome`) | https://fontawesome.com/v4/ | SIL OFL 1.1 | Yes |
| `fonts/font-awesome/css/font-awesome.min.css` | Font Awesome CSS | 4.7.0, with the `@font-face` trimmed to the two bundled formats | https://fontawesome.com/v4/ | MIT | Yes |

## Bundled CSS and images

| File | Origin | Licence | GPL-compatible |
| --- | --- | --- | --- |
| `images/avatar-member.png`, `images/avatar-group.png` | The default member and group pictures, drawn for Buddy Classic (a silhouette and a globe, after the BuddyBoss 3.1.3 pictures they replace). Sources: `docs/images/*.svg` in the git repository | GPLv3 or later, with the theme | Yes |

## "Classic (3.0)" style (`css/styles/classic-306/`)

The style's stylesheets (`wordpress.css`, `buddypress.css`, `bbpress.css`, `plugins.css`, `adminbar-*.css`) are the BuddyBoss 3.0.6 theme's, Copyright BuddyBoss.com, GPLv3 or later like the rest of the theme code, with changes for Buddy Classic. `classic-306.css` and `extras.css` were written for Buddy Classic (the Photos part of `extras.css` follows 3.0.6's `buddyboss-pics.css`). The images in `css/styles/classic-306/images/` are:

| Files in `css/styles/classic-306/images/` | Origin | Licence | GPL-compatible |
| --- | --- | --- | --- |
| `admin-bar-sprite.png`, `admin-bar-sprite-2x.png`, `wpmini-blue.png`, `wpmini-blue-2x.png` | WordPress 3.5, `wp-includes/images/` (byte-identical). The Toolbar icons and the small WordPress logo, which only shows on the Toolbar's WordPress menu that the theme removes | GPLv2 or later (WordPress); the WordPress logo is a trademark of the WordPress Foundation | Yes |
| `ajax-loader.gif` | BuddyPress 1.6–2.0, `bp-themes/bp-default/_inc/images/ajax-loader.gif` (byte-identical) | GPLv2 or later | Yes |
| All `*.svg` files, including `carousel/*.svg` | Drawn for Buddy Classic at the sizes of the BuddyBoss 3.0.6 images they replace (the forum and activity icons, checkboxes, radio buttons, menu buttons, arrows and the 10 phone menu icons) | GPLv3 or later, with the theme | Yes |

The BuddyBoss logos and `favicon.ico` were never copied.

## Moved to Buddy Extras

The Wall and Photos moved to the plugin Buddy Extras, now called CommunityKit, in phase 05, with their bundled files. Photos left it with Buddy Extras 2.0.0 for a plugin of their own. The `LICENSES.md` of CommunityKit lists the files it has. Slides moved with them and came back in 1.4.0 (see "Theme code").

| File in the theme before | In the plugin |
| --- | --- |
| `inc/pics/js/code.photoswipe.jquery-3.0.5.js`, `.min.js` (PhotoSwipe 3.0.5, MIT) | `assets/js/vendor/` |
| `inc/pics/js/klass.min.js` (Klass 1.0, MIT) | `assets/js/vendor/` |
| `inc/pics/css/pics.css`, the "photoswipe.css" part (MIT) | `assets/css/photos.css` |
| `inc/pics/images/loader.gif`, `error.gif` (were UNVERIFIED; now verified as PhotoSwipe 3's own MIT images) | `assets/images/` |

Buddy Extras 1.1.0 replaced PhotoSwipe 3.0.5, Klass, the "photoswipe.css" part and the two images with PhotoSwipe 5 (MIT), which is now in the plugin that runs Photos.

`css/extras.css` (the Buddy Classic look of Photos and the slideshow) is theme code, GPLv3 or later.

## Loaded from outside the theme

These are not in the theme folder; the theme asks WordPress to load them. The theme loads nothing from other sites.

| Resource | Where from | Licence | GPL-compatible |
| --- | --- | --- | --- |
| jQuery, jQuery Migrate, Dashicons | WordPress core | Their WordPress licences (MIT, GPLv2) | Yes |

## Removed during the licence audit

| File | Why |
| --- | --- |
| `inc/slides/js/fwslider.js`, `fwslider.min.js` ("Full Width Slider 2.0", eightyclouds) | No licence statement, so it could not be shown to be GPL-compatible. Replaced by a script of our own, now `js/slider.js`. |
| `screenshot.png` (BuddyBoss marketing image) | BuddyBoss branding, an iPhone mock-up, a portrait and a flower photo with no known licence or model release. Replaced by a screenshot of Buddy Classic. |
| `js/jquery.1.10.2.min.js` | MIT, but outdated with known XSS bugs. The theme uses WordPress's jQuery now. |
| `inc/pics/assets/plupload*` (Plupload 1.5.7 with Flash and Silverlight binaries) | GPLv2, but unused apart from the Flash file, which is the kind WordPress removed for security reasons. Photos (now in a plugin) uses WordPress's Plupload. |
| `js/html5.js` (HTML5 Shiv 3.6), `js/respond.min.js` (Respond.js 1.1.0), `js/modernizr.min.js` (Modernizr 2.6.2) | Only needed by Internet Explorer 8 and older, which WordPress no longer supports. Modernizr was not loaded at all. |
| Google Fonts (Open Sans) and Font Awesome 4.0.3 from `netdna.bootstrapcdn.com` | Loaded from other sites, which tells them who visits. Replaced by the bundled copies above (Font Awesome 4.7.0 keeps every 4.0 icon name). |
| `images/favicon.ico` | Hard-coded in the header, which overrode the site's own icon. Sites set their icon under Customizer → Site Identity (Site Icon) now. |
| `images/avatar-member.jpg`, `images/avatar-group.jpg` | Their origin could not be established. Replaced by Buddy Classic's own drawings (`images/avatar-*.png`). |
| 30 GIF and PNG images in `css/styles/classic-306/images/` (copied from BuddyBoss 3.0.6) | None states an origin or licence and none matches a file in WordPress 3.5, BuddyPress 1.6–2.0 or bbPress 2.0–2.5. Redrawn as SVG for Buddy Classic (see above). |
| jQuery ScrollTo, jQuery Cookie and jQuery Query, inlined in `js/buddypress.js` | Versions unknown. BuddyPress's own registered copies are used instead. |
