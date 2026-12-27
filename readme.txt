=== Buddy Classic ===
Contributors: aronprins
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.2
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

A community-maintained fork of the BuddyBoss 4.x theme for BuddyPress and bbPress. Not affiliated with or endorsed by BuddyBoss.

== Description ==

Buddy Classic is the BuddyBoss 4.x theme for BuddyPress and bbPress, updated to run on current PHP, WordPress and BuddyPress. It needs BuddyPress 12 or newer with the "legacy" template pack; bbPress is optional.

Sites that used BuddyBoss 3.x or 4.x can switch to Buddy Classic and keep their settings and content: on activation the theme copies them to its own names, without deleting or overwriting anything. Child themes keep working once their `Template:` line is `buddy-classic`.

Two styles are available under Appearance > Customize > Buddy Classic > Style: "Default", which carries on the 3.1 look, and "Classic (3.0)", the look of BuddyBoss 3.0. The other settings in that panel (logo, header banner and sign-up button, colors, fonts, default avatars, footer text, social links and Toolbar layout) work in both. For small CSS changes use Customize > Additional CSS; no child theme is needed.

The homepage slideshow is part of the theme: add slides under Slides in the admin menu. The plugin CommunityKit adds social features to your community, such as member Walls with likes. The theme has its own styling for them, recommends the plugin, and works without it.

Buddy Classic is a community-maintained fork. It is not affiliated with or endorsed by BuddyBoss.

== Installation ==

1. Install and activate BuddyPress, and choose the "BP Legacy" template pack under Settings > BuddyPress > Options.
2. Download `buddy-classic.zip` from the latest release on GitHub (https://github.com/totallywp/buddy-classic/releases/latest) and upload it under Appearance > Themes > Add New > Upload Theme. Don't use the "Source code" zip GitHub also lists: it has the development files and the wrong folder name.
3. Activate Buddy Classic under Appearance > Themes. The theme settings are under Appearance > Customize > Buddy Classic; Appearance > Buddy Classic gives an overview.
4. Optional: install CommunityKit (https://github.com/totallywp/communitykit-for-buddypress/releases/latest) for the Wall and likes.

New versions then show up under Dashboard > Updates like any other theme update.

== Frequently Asked Questions ==

= I use BuddyBoss 3.x or 4.x. How do I switch? =

Install Buddy Classic next to it and activate it. On activation the theme copies the BuddyBoss 3.x options, Customizer colors, fonts, logo, Toolbar layout, social links, menu locations, sidebar widgets and the login widget to its own names, from the BuddyBoss theme and from a BuddyBoss child theme. After an update it copies them again only if that update changed what the copy covers. It never deletes the old values or overwrites one you already set in Buddy Classic, so you can switch back. If you had chosen "BuddyBoss Man" under Settings > Discussion > Default Avatar, it becomes the "Buddy Classic silhouette"; the old value is kept in the option `buddy_classic_migrated_avatar_default`.

From BuddyBoss 4.x the same settings are copied, and its Custom CSS (Customize > Custom CSS) is added at the end of Customize > Additional CSS. A few 4.x settings have no equivalent in Buddy Classic and are not copied: the front page "Slider" shortcode (put the shortcode in your front page's content, or in a Shortcode block in a Homepage widget area), the featured image size of single posts (Buddy Classic shows the featured image as a thumbnail in post lists only), infinite scrolling of the activity stream (Buddy Classic has a "Load More" button) and the minify switches.

With WP-CLI, `wp buddy-classic migrate --dry-run` shows what would be copied and `wp buddy-classic migrate` copies it; both also list the settings that have no equivalent.

= Where did the Wall, Photos and the slideshow go? =

The slideshow is in the theme.

The Wall is in the plugin CommunityKit. Install and activate it: it copies the Wall switch and the Wall data of existing posts, and the theme places and styles them as before. Photos are in a plugin of their own, and the theme styles them too. Without CommunityKit, Buddy Classic works as a plain BuddyPress theme, and the Dashboard shows a dismissible notice with a link to it.

= I used the BuddyBoss Media plugin. What about my photos? =

The plugin that runs Photos copies the photos, albums, tags and settings of BuddyBoss Media and keeps their addresses. Switch the theme first, then follow the guide of that plugin.

= Does my BuddyBoss 3.x or 4.x child theme still work? =

Mostly, after one change: its `style.css` must say `Template: buddy-classic` (BuddyBoss 4.x child themes say `Template: buddyboss`). Then activate the child theme again under Appearance > Themes, so WordPress uses Buddy Classic as its parent and the theme copies the child theme's settings. Old hooks, pluggable functions, helper functions, constants, globals, stylesheet and script names and 4.x's `BuddyBossOptions` JavaScript object still work. With `WP_DEBUG` on, the old hooks and functions show a deprecation notice: a function when it is called (or when the theme runs a child theme's own version of it), a hook when something is hooked to it. The constants, globals, stylesheet and script names and `BuddyBossOptions` show none. A few CSS classes and JavaScript globals that carried the BuddyBoss name were renamed; the README on GitHub lists them.

= How do updates work? =

Buddy Classic is distributed through GitHub releases. The theme checks the latest release twice a day, as WordPress does for every theme, and new versions appear under Dashboard > Updates. Appearance > Buddy Classic shows the installed and latest version, a "Check for updates now" button and a switch for automatic updates. A release that needs a newer WordPress or PHP than your site has is not installed. Updates are checked while Buddy Classic, or a child theme of it, is the active theme.

= Which plugins go with this version? =

CommunityKit 1.1.0 or newer. Its older versions were called Buddy Extras: this version of the theme does not work with those. If a later release of one needs a newer version of the other, its changelog says so.

= Where do I report a problem? =

On GitHub: https://github.com/totallywp/buddy-classic/issues

== Changelog ==

= 1.5.0 =
* Changed: the plugin Buddy Extras is now called CommunityKit. Update the theme and the plugins at the same time.
* Changed: the homepage slideshow is only in the theme now. Your slides stay, and there is nothing to do. The shortcode is `[buddy_classic_slides]`; if a page still has `[buddy_extras_slides]` or `[bc_extras_slides]`, change it to that. If you had switched Slides off in the plugin and have not used the theme's own switch, switch them off under Customize > Buddy Classic > Slideshow.
* Changed: a child theme that calls `buddy_extras_slides()`, or has a copy of the plugin's `slides.php`, needs `buddy_classic_slides()` and `template-parts/slides.php` instead.
* Requires: CommunityKit 1.1.0 or newer for the Wall and likes, and the matching version of the plugin that runs Photos.

= 1.4.2 =
* Fix: with newer versions of the plugin that runs Photos, the post form shows above the photos again, on a member's Photos tab and on the site-wide photos page. The theme now finds Photos under the plugin's own names, and still under the older ones.
* Fix: child themes made for BuddyBoss 3.x keep the old Wall and Photos switches and the Like line of their copied Wall template working when newer versions of Buddy Extras and of the photos plugin no longer provide them.

= 1.4.1 =
* Changed: the texts about Buddy Extras are up to date, in the admin notice, under Appearance > Buddy Classic and in the readme.

= 1.4.0 =
* New: the homepage slideshow is part of the theme. You no longer need Buddy Extras for it. Your slides, their pictures and the place of the slideshow stay the same, and there is nothing to do.
* New: a switch for the slideshow under Customize > Buddy Classic > Slideshow. If you had switched Slides off in Buddy Extras, it stays off.
* New: the shortcode `[buddy_classic_slides]` shows the slideshow on any page. Pages with `[buddy_extras_slides]` or `[bc_extras_slides]` keep working.
* New: slides of BuddyBoss 3.x come along when you activate the theme. `wp buddy-classic migrate --revert-slides` gives them back before you return to BuddyBoss 3.x.
* Changed: while a Buddy Extras that still has Slides is active, the plugin keeps running them, with its own switch. Once you update it to a version without Slides, or switch it off, the theme takes over by itself.
* Note: a Buddy Extras older than 2.0.0 deletes your slides when you delete the plugin with "Delete the slides and these settings when the plugin is deleted" ticked. Update Buddy Extras to 2.0.0 first, or untick it. It is off unless you ticked it.
* Changed: a page without a slideshow no longer loads the slideshow's styles and script when the theme runs it.
* Fixed: the previews of classic widgets on the Widgets screen run the theme's script without errors when BuddyPress is switched off.
* Fixed: the View link after a member's latest update, at the top of their profile, is underlined, so it stands out from the text without relying on colour.

= 1.3.1 =
* Fix: when a site switches from BuddyBoss, the settings of a BuddyBoss child theme that has since been deleted (such as "buddyboss-child") win over those of its parent theme, as an installed child theme's already did. Before, the parent's fonts, colors and links were copied instead. Sites that were already switched are not changed.
* Fix: in Customize > Buddy Classic, ticking "Show the logo on phones" did not show the "Phone logo (optional)" field, and unticking "Show a banner in the header" or "Show a sign-up button" left their fields showing, until a link in the preview was clicked. The fields now show and hide at once.
* Fix: two help texts in Customize > Buddy Classic were wrong. The WordPress Toolbar section said the Toolbar only shows to logged-in members; it now says when visitors see it. "Navigation bar width" said tablets keep the mobile menu; it now says the menu bar is used on screens wider than 720 pixels.
* Fix: on phones, the forum search field had no × to empty it, unlike the member and group searches. In the Classic (3.0) style its right edge was also cut off.
* Fix: on a forum topic, Favorite sat raised at the end of the breadcrumb and Subscribe started the next row after a lone "|". Both are now buttons in one row under the breadcrumb, in both styles; a forum's Subscribe matches them.
* Fix: on phones, a member's profile was wider than the screen, so the right edge of the Show: list and of the post form was cut off, in both styles.
* Fix: the phone account panel (and the account menu on large screens) still said "Howdy, Name", with the name indented under "Howdy,". It now shows the name, the username and Edit Profile lined up next to the picture; in the Classic (3.0) style Edit Profile no longer runs over Log Out.
* Fix: on a group's home page the group's RSS link looked like the only tab of an empty tab bar. It is now a plain link with the feed icon, in both styles.
* Fix: on pages with the Left Sidebar or Three Columns template, an empty Page → Left Sidebar widget area told visitors to "log in and add widgets" and showed every member a link to wp-admin. Now only users who can change widgets see the note and its Add Widgets link, and it can be translated.
* Fix: the Updates card on Appearance > Buddy Classic said "Not checked yet", without the latest release or when it was checked, for about half of each day. It now shows the last release a check found and when, until the next check.
* Fix: the FAQ said every old BuddyBoss name shows a deprecation notice and that the BuddyBoss settings are copied after each update. It now says which old names show one, and that an update copies the settings again only if it changed what is copied. The installation steps name the template pack "BP Legacy", as BuddyPress does.
* Fix: four help texts in Customize > Buddy Classic spelled "colour" while its section titles and the Buddy Classic screen say "Colors". They now all say "color".
* Fix: with BuddyPress set to the BP Nouveau template pack, the community pages looked broken and nothing said why. The Dashboard, Themes and Appearance > Buddy Classic screens now tell administrators that the theme needs BP Legacy, with a link to the BuddyPress options, until the pack is changed.
* Fix: logging in on the account activation page brought members back to that page instead of to the home page.
* Fix: when the theme's files are incomplete, the "cannot find the starter file" message now gives the real path of the missing file, instead of "*wp root*/wp-content/themes/buddy-classic/inc/init.php".
* Fix: Appearance > Buddy Classic called the theme a fork of BuddyBoss 3.x; like the theme's description, it now says 4.x.
* Changed: the Documentation links on Appearance > Buddy Classic open the user guide on totallywp.com instead of the README on GitHub. Report a problem and Releases stay on GitHub.
* Fix: text typed into or saved in a form field (an album's title on its edit form, a profile field, a group's name) was a light grey that looked like an empty field's hint. It is now dark grey, in both styles. The post box on another member's profile also stuck out a few pixels past the Post Update button; it now ends with it.
* Fix: in Buddy Extras' Edit form, the right edge of the text box's focus ring was cut off. In the Edit form of a reply, the text box had no edge, a white band ran behind the photos, and in the Classic (3.0) style the label sat next to the avatar instead of above the box.

= 1.3.0 =
* Changed: the plugin Buddy Classic Extras is now called Buddy Extras. Update both at the same time: Buddy Classic 1.3.0 needs Buddy Extras 1.3.0 for the Wall, photos and slideshow, and shows the "install Buddy Extras" notice while only the old plugin is active.
* Requires: Buddy Extras 1.3.0 or newer for the Wall, Photos and Slides.

= 1.2.1 =
* Fix: on WordPress 7.2 the admin bar showed two icons on most items (the theme's and WordPress's new ones) and the site icon in front of the site name, which pushed the name onto a second line. The theme's icons show once again and the site name stays on one line, in both styles. Icons that plugins add to the admin bar the new WordPress 7.2 way are sized to fit.
* Tested with WordPress 7.2.

= 1.2.0 =
* New: a large logo on the login page is shown at most 320 pixels wide (the width of the login form), keeping its proportions, instead of at its full size.
* New: the cards BuddyPress adds under "became a registered member", "changed their profile photo" and "created the group" in the activity stream are a compact row in both styles: a small photo, the name and @handle, and the button.
* New: an optional banner in the header (Customize > Buddy Classic > Header): an image next to the logo on large screens, with an optional link and a text for screen readers. Off by default.
* New: an optional sign-up button for logged-out visitors while registration is open (Customize > Buddy Classic > Header): on large screens at the end of a full-width navigation bar, or on its own next to a bar as wide as the page (as tall as the bar, at the right edge of the page; the bar makes room for it), and as a bar under the header on phones. The text and link can be changed; it links to the registration page by default. Off by default.
* New: the logo can be shown in the phone header in place of the site title (Customize > Buddy Classic > Logo), with an optional separate image that reads well on the coloured bar. Off by default.
* New: a navigation bar as wide as the page has rounded corners, like the buttons and tabs of the chosen style, also on the highlight of its first and last items. Customize > Buddy Classic > Style > "Navigation bar corners" makes them square or rounder; the sign-up button follows. A full-width bar stays square.
* Fix: in bp-classic's Groups and Members widgets, the "Active ..." line sat 50 pixels to the right of the name; it now lines up under it, in both styles.
* New: with Buddy Classic Extras 1.2.0, the Edit button of its Edit Activity feature looks like the other links under a post, in both styles and on phones.
* Requires: Buddy Classic Extras 1.2.0 or newer for the styling of its Edit Activity button. With an older version or without the plugin the theme works as before.

= 1.1.1 =
* Fix: when you switch from BuddyBoss 3.x or 4.x, widgets that WordPress had moved out of a widget area (such as the BuddyBoss login widget) go back to their old place in it instead of to the end, also in widget areas added by a plugin.
* Fix: on sites with 1,000 or more members, groups, friends, favorites or mentions, the activity, members, groups and sites pages no longer stop with "There has been a critical error", and counts from 1,000 on no longer show as 1.
* Fix: the forum topic lists no longer stop with "There has been a critical error" with bbPress 2.6.14 and other earlier 2.6 releases.
* Changed: member names, forum and topic lists, profile cards and other links outside running text are no longer underlined, as in BuddyBoss; they are underlined when you point at them. Links inside the text of posts, updates, forum posts and comments stay underlined, so they can be told apart without relying on colour.
* Fix: with the navigation bar as wide as the page, the thin line under the header that ran the full width of the window is gone.

= 1.1.0 =
* New: sites coming from the BuddyBoss 4.x theme keep their settings. The same colours, fonts, logo, Toolbar layout, social links, menus and widgets are copied as from 3.x, also from a 4.x child theme, even one that was deleted since. 4.x's Custom CSS is added once at the end of Customize > Additional CSS.
* New: child themes made for BuddyBoss 4.x work on Buddy Classic once their `Template:` line says `buddy-classic` and they are activated again: 4.x's helper functions, its pluggable "dequeue styles" function, the `BuddyBossOptions` JavaScript object and stylesheets or scripts that depend on the old BuddyBoss handles keep working. A BuddyBoss 3.x or 4.x child theme's own settings are now copied when it runs on Buddy Classic.
* Changed: the BuddyBoss 4.x settings Buddy Classic has no equivalent for (the front page slider shortcode, the featured image size of single posts, infinite scrolling of the activity stream and the minify switches) are left where they are; `wp buddy-classic migrate` lists them. To keep a slider, put its shortcode in the front page's content or in a Shortcode block in a Homepage widget area.
* New: support for Photos 2.0 of Buddy Classic Extras 1.1.0, in both styles, on desktop and phone: the uploader for several photos per post and for replies, the "Album", "Tag friends" and "Remove tag" links under photo posts (styled like the post's other links), the album screens, the "Move to album" and "Tag friends" dialogs and the upload progress (in the style's font and colours), and the photos icon for the group Photos tab in the phone menu.
* New: with Buddy Classic Extras 1.1.0, the post form is shown above the photos on your own Photos tab and, for members, on the photos page, so you can post photos from there.
* Changed: the theme no longer styles the photo viewer's buttons; the new viewer of Buddy Classic Extras looks the same in both styles.
* Fix: on phones, screen readers now read the account menu button with the number of unread notifications it shows.
* Requires: Buddy Classic Extras 1.1.0 or newer for the Photos 2.0 screens and styles above. With an older version or without the plugin the theme works as before.

= 1.0.0 =
* First public release of the community-maintained fork of BuddyBoss 4.x.
* New: works with PHP 7.4 and newer, WordPress 6.4 and newer and BuddyPress 12 and newer (legacy template pack), with bbPress 2.6 (tested with WordPress 7.1, BuddyPress 14.5 and PHP 8.2).
* New: everything is renamed to Buddy Classic. BuddyBoss 3.x settings, widgets and menus are copied on activation and never deleted, and the hooks and functions BuddyBoss 3.x child themes use keep working through a back-compat layer (a child theme needs `Template: buddy-classic`).
* New: the Wall, Photos and the slideshow moved to the plugin Buddy Classic Extras.
* New: a "Classic (3.0)" style with the look of BuddyBoss 3.0, next to the 3.1 look.
* New: all theme settings in Appearance > Customize > Buddy Classic, with live preview: logo, colours, fonts, default member and group avatars, footer text and credit, social links, Toolbar layout.
* New: the navigation bar can be full width or as wide as the page (Customize > Buddy Classic > Style).
* New: updates from GitHub releases through Dashboard > Updates, with optional automatic updates.
* New: accessibility improvements: stronger text contrast in the default style, visible keyboard focus, underlined links in text, labels for the menus, search and forum editors, and pinch zoom on phones.
* Changed: redesigned the Appearance > Buddy Classic page: links into each Customizer section, the state of Buddy Classic Extras, updates and help on one clear page.
* Changed: the default style's cyan for links, buttons and the menu bar is a darker teal (#137790) that meets WCAG AA contrast, with white text on it and as link text on white. Colours you chose in the Customizer stay as they are; a BuddyBoss 3.x link, menu or icon colour that was still the old default cyan is not copied, so the site gets the new default.
* Fixed: the forum search field is visible again and sits beside the breadcrumb, block search buttons use the theme's button colours, and the "Create a Group" tab opens the creation form.
* Fixed: pages no longer scroll sideways because of a hidden search label, and menu dropdowns open above the homepage slideshow.
* Security: output escaping, nonce and capability checks, and prepared SQL throughout.
* Fix: picking a recipient while writing a private message no longer stops with a script error.
* Fix: the Edit, Close and other topic and reply links of the forums now show on phones.
* Fix: widget area names show a real arrow instead of "&rarr;" on the Widgets screen, and member pages no longer print the profile header twice for screen readers.
* Fix: footer widget text and links in the default style are darker and easy to read; the forum statistics, the sidebar login fields, group and profile photos in the activity stream and links in lists and activity widgets now work with screen readers and keyboard users.
* Changed: the "BuddyBoss Man" default avatar under Settings > Discussion becomes the Buddy Classic silhouette.
* Changed: logging out now clears BuddyPress's activity and directory filters, so the next member on the same browser starts with the default views.
* Removed: the BuddyBoss branding and links, and images and scripts whose origin or licence could not be established (replaced by redrawn or bundled equivalents).

== Copyright ==

Buddy Classic, Copyright Buddy Classic contributors.
Based on the BuddyBoss 3.x theme, Copyright BuddyBoss.com.
Buddy Classic is distributed under the terms of the GNU GPL, version 3 or later (see `_license.txt`).

This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.

== Resources ==

Buddy Classic bundles third-party JavaScript libraries, fonts and images, all under GPL-compatible licences. The default avatar pictures (`images/avatar-*.png`) and the images of the Classic (3.0) style drawn as SVG were made for Buddy Classic and are GPLv3 or later. `LICENSES.md` lists each of them with its origin, version and licence.
