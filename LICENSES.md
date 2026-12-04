# Licences of bundled and loaded resources

Buddy Classic is released under the GNU General Public License, version 3 or later (see `_license.txt`). It is a fork of the BuddyBoss 3.x theme, Copyright BuddyBoss.com, which was released under the same licence. Buddy Classic is not affiliated with or endorsed by BuddyBoss.

This file lists every third-party file in the theme and every remote resource it loads, with its origin, version and licence. All of them are compatible with GPLv3. "UNVERIFIED" means the file itself states no version or licence and it could not be checked offline; each such entry says what is known.

## Theme code

| Files | Origin | Licence | GPL-compatible |
| --- | --- | --- | --- |
| All PHP, CSS and JavaScript not listed below | BuddyBoss 3.x theme (Copyright BuddyBoss.com), modified by Buddy Classic contributors | GPLv3 or later | Yes |
| `buddypress/**`, `css/buddypress.css`, most of `js/buddypress.js` | Based on the BuddyPress legacy template pack and the old bp-default theme (Copyright BuddyPress contributors) | GPLv2 or later | Yes |
| `bbpress/**`, `css/bbpress.css` | Based on the bbPress default templates (Copyright bbPress contributors) | GPLv2 or later | Yes |
| `inc/slides/js/slider.js` | Written for Buddy Classic (replaces the earlier third-party slider) | GPLv2 or later | Yes |
| `screenshot.png` | Drawn for Buddy Classic (HTML/CSS wireframe, no photos) | GPLv3 or later, with the theme | Yes |

## Bundled JavaScript libraries

| File | Library | Version | Origin | Licence | GPL-compatible |
| --- | --- | --- | --- | --- | --- |
| `js/html5.js` | HTML5 Shiv | 3.6 | https://github.com/aFarkas/html5shiv | MIT or GPLv2 (dual) | Yes |
| `js/respond.min.js` | Respond.js (Scott Jehl), with the matchMedia polyfill (Scott Jehl, Paul Irish, Nicholas Zakas) | 1.1.0 | https://github.com/scottjehl/Respond | Respond.js: MIT or GPLv2. matchMedia polyfill: MIT or BSD | Yes |
| `js/modernizr.min.js` | Modernizr (custom build) | 2.6.2 | https://modernizr.com | MIT and BSD | Yes |
| `js/idangerous.swiper.js` | Swiper by iDangero.us (Vladimir Kharlampidi) | 1.9.2+ | https://idangero.us/swiper/ | GPL and MIT (header says "Licensed under GPL & MIT") | Yes |
| `js/jquery.fitvids.js` | FitVids (Chris Coyier, Dave Rupert) | 1.0 | https://github.com/davatron5000/FitVids.js | WTFPL | Yes |
| `js/jquery.touchSwipe.min.js` | jQuery TouchSwipe (Matt Bryson) | UNVERIFIED (about 1.5–1.6, judging by its options) | https://github.com/mattbryson/TouchSwipe-Jquery-Plugin | UNVERIFIED: the minified file has no header. The project was dual-licensed MIT/GPLv2 in the 1.x series and is MIT now | Yes, either way |
| `inc/pics/js/code.photoswipe.jquery-3.0.5.js`, `.min.js` | PhotoSwipe (Code Computerlove) | 3.0.5 | https://github.com/dimsemenov/PhotoSwipe (formerly codecomputerlove/PhotoSwipe; v3 history) | MIT | Yes |
| `inc/pics/js/klass.min.js` | Klass (Dustin Diaz) | 1.0 | https://github.com/ded/klass | MIT | Yes |
| `js/buddypress.js` (bottom of file) | jQuery ScrollTo (Ariel Flesler), inlined and minified | UNVERIFIED | https://github.com/flesler/jquery.scrollTo | MIT, earlier dual MIT/GPL | Yes |
| `js/buddypress.js` (bottom of file) | jQuery Easing (George McGinley Smith) | 1.3 | http://gsgd.co.uk/sandbox/jquery/easing/ | BSD | Yes |
| `js/buddypress.js` (bottom of file) | jQuery Cookie (Klaus Hartl) | UNVERIFIED | https://github.com/carhartl/jquery-cookie | MIT, earlier dual MIT/GPL | Yes |
| `js/buddypress.js` (bottom of file) | jQuery Query / querystring (Blair Mitchelmore) | UNVERIFIED | — | WTFPL | Yes |

The four plugins at the bottom of `js/buddypress.js` were copied from the BuddyPress bp-default `global.js`, which shipped them in the same form.

## Bundled CSS and images

| File | Origin | Licence | GPL-compatible |
| --- | --- | --- | --- |
| `inc/pics/css/pics.css` (the "photoswipe.css" part) | PhotoSwipe 3 default styles (Code Computerlove) | MIT | Yes |
| `inc/pics/images/loader.gif`, `inc/pics/images/error.gif` | Shipped with BuddyBoss 3.0.6 next to PhotoSwipe 3; the PhotoSwipe 3 package has images of these names. Origin UNVERIFIED | MIT if from PhotoSwipe, otherwise GPLv3 with the theme | Yes |
| `images/avatar-member.jpg`, `images/avatar-group.jpg`, `images/favicon.ico` | Shipped with BuddyBoss 3.1.3 (plain silhouette, globe and silhouette icon). Origin UNVERIFIED, assumed to be BuddyBoss's own work | GPLv3 with the theme (assumed) | Yes |

## Loaded from outside the theme

These are not in the theme folder; the theme asks the browser or WordPress to load them.

| Resource | Where from | Licence | GPL-compatible |
| --- | --- | --- | --- |
| Open Sans font | Google Fonts, `https://fonts.googleapis.com` | Apache 2.0 (font) | Yes (with GPLv3) |
| Font Awesome 4.0.3 (CSS and icon font) | `https://netdna.bootstrapcdn.com/font-awesome/4.0.3/` | Font: SIL OFL 1.1. CSS: MIT | Yes |
| jQuery, jQuery Migrate, Plupload, Dashicons | WordPress core | Their WordPress licences (MIT, GPLv2) | Yes |

## Removed during the licence audit

| File | Why |
| --- | --- |
| `inc/slides/js/fwslider.js`, `fwslider.min.js` ("Full Width Slider 2.0", eightyclouds) | No licence statement, so it could not be shown to be GPL-compatible. Replaced by `inc/slides/js/slider.js`. |
| `screenshot.png` (BuddyBoss marketing image) | BuddyBoss branding, an iPhone mock-up, a portrait and a flower photo with no known licence or model release. Replaced by a wireframe drawn for Buddy Classic. |
| `js/jquery.1.10.2.min.js` | MIT, but outdated with known XSS bugs. The theme uses WordPress's jQuery now. |
| `inc/pics/assets/plupload*` (Plupload 1.5.7 with Flash and Silverlight binaries) | GPLv2, but unused apart from the Flash file, which is the kind WordPress removed for security reasons. The theme uses WordPress's Plupload now. |
