# Requirements for Buddy Classic

This page lists what your site needs before you install Buddy Classic, and which plugins and settings it works with.

Buddy Classic is a WordPress theme for community sites that run BuddyPress and bbPress. It is a community-maintained GPL fork of the BuddyBoss 4.x theme. It is not affiliated with or endorsed by BuddyBoss.

## Versions

| Item | You need |
| --- | --- |
| PHP | 7.4 or newer |
| WordPress | 6.4 or newer |
| BuddyPress | 12 or newer, with the **BP Legacy** template pack |
| bbPress | Optional. The theme is written for bbPress 2.6 |
| Buddy Extras | Optional but recommended. Version 1.3.0 or newer for Walls, photos and the slideshow |

The theme is tested up to WordPress 7.2. WordPress checks the PHP and WordPress versions when you install the theme, and the theme's updater checks them before it offers an update. BuddyPress's version is not checked.

## Choose the BP Legacy template pack

Buddy Classic is built for BuddyPress's **BP Legacy** template pack. It is not made for **BP Nouveau**.

With another pack, BuddyPress pages look wrong. Buddy Classic then shows administrators a warning on the Dashboard, on **Appearance > Themes** and on **Appearance > Buddy Classic**: "Buddy Classic needs the BP Legacy template pack. While BuddyPress uses another pack, its pages do not look right with this theme." Its button, **Choose BP Legacy in the BuddyPress options**, opens the screen below. The warning cannot be dismissed; it goes away once the pack is BP Legacy.

To check or change the pack:

1. Go to **Settings > BuddyPress**.
2. Open the **Options** tab.
3. In the **Template Pack** list, choose **BP Legacy**.
4. Select **Save Settings**.

![The Template Pack row in the BuddyPress settings with BP Legacy chosen](images/template-pack-setting.png)

## BuddyPress components

Buddy Classic works when you switch BuddyPress components off. The theme checks for each optional component before it shows anything that depends on it. For example, the friends tabs only appear when **Friend Connections** is on, and the **Alphabetical** order in the members directory needs **Extended Profiles**.

The theme also has a sidebar for the blogs directory. It only shows on a multisite network.

## bbPress and other plugins

- **bbPress** is optional. With it active, forums get the theme's own templates and styles. See [Forums (bbPress)](forums.md).
- **WooCommerce**: the theme declares support for it and shows shop pages full width.
- The theme carries styling for a number of older plugins, such as Gravity Forms, Invite Anyone and BuddyDrive. These styles are carried over from the BuddyBoss theme.
- **Buddy Extras** adds Member Walls with likes, photo uploads and the homepage slideshow. These are not part of the theme. The theme works without the plugin. The older plugin called "Buddy Classic Extras" does not count: install Buddy Extras instead. See [Walls, likes, photos and the slideshow](wall-likes-photos-slideshow.md).

## Phones and other devices

The phone layout applies when the browser window is 720 pixels wide or narrower. A tablet wider than that gets the large-screen layout.

The theme includes its fonts and icons, so visitors' browsers make no request to Google Fonts or a content delivery network.

## Translations and right-to-left languages

The theme is ready for translation, but it ships no translations. WordPress can load translation files from its own languages folder. The names of the widget areas and a few other messages are English only.

For right-to-left languages WordPress loads the theme's right-to-left stylesheet. It covers general WordPress markup and has no rules for BuddyPress or bbPress pages, so check those pages in your language before you go live.

## Related

- [Installing Buddy Classic](installation.md)
- [BuddyPress pages with Buddy Classic](buddypress.md)
- [Troubleshooting Buddy Classic](troubleshooting.md)
