# Installing Buddy Classic

This page shows how to install and activate Buddy Classic, what the overview page offers, and what to do first.

Check [Requirements for Buddy Classic](requirements.md) before you start. The theme is distributed through its GitHub releases page.

## Install the theme

1. Open the [Buddy Classic releases page](https://github.com/totallywp/buddy-classic/releases) on GitHub.
2. Download the file `buddy-classic.zip` from the latest release.
3. In wp-admin, go to **Appearance > Themes** and select **Add Theme**.
4. Select **Upload Theme**.
5. Choose `buddy-classic.zip` and select **Install Now**.
6. When the upload finishes, select **Activate**.

> **Important:** Use the `buddy-classic.zip` file from the release's assets. Do not use GitHub's "Source code" download. It holds development files and unpacks to a folder with a different name.

If your site shows "Buddy Classic cannot find the starter file", some of the theme's files are missing. Delete the theme and install `buddy-classic.zip` again.

## What activation does

Activation writes no default settings and creates no pages, menus or widgets. Every setting has a built-in default that the theme uses until you change it.

If your site was running a BuddyBoss 3.x or 4.x theme, activation copies its settings across. See [Switching from BuddyBoss 3.x or 4.x](switching-from-buddyboss.md).

## The Buddy Extras notice

If BuddyPress is active and Buddy Extras is not, users who may install or activate plugins (normally administrators) see a notice on the **Dashboard**, **Appearance > Themes** and **Plugins** screens. An active copy of the older plugin "Buddy Classic Extras" does not count, so the notice still shows. The notice says "The plugin Buddy Extras adds social features to your community, such as member Walls with likes. Buddy Classic works without it."

The notice has one of two buttons:

- **Activate Buddy Extras**, when the plugin is installed but not active and you may activate plugins.
- **Download Buddy Extras**, when the plugin is not installed and you may install plugins. It opens the plugin's GitHub releases page in a new tab.

If you may do neither, you see no notice at all.

Select **Dismiss** to hide the notice. This hides it for you only. Other administrators still see it, and there is no screen to bring it back.

To install the plugin, follow the [Buddy Extras installation guide](https://github.com/totallywp/buddy-extras/blob/main/docs/user-guide/installation.md). The theme works without the plugin.

## The overview page

Go to **Appearance > Buddy Classic** for an overview with links. Users who may change the theme's options (normally administrators) see this page. It stores no settings. At the top you see the theme's version, links to **Documentation**, **Report a problem** and **Releases**, and a one-line description of the theme.

![The Buddy Classic overview page with its heading, the Customize card with its tiles, and the card about Buddy Extras](images/overview-page.png)

The page has these cards:

- **Customize.** A short text and an **Open the Customizer** button, which opens the **Buddy Classic** panel. Below it, tiles open each Customizer section: **Style**, **Logo**, **Header**, **Colors**, **Typography**, **Default avatars**, **Footer**, **Social links**, **Toolbar**, **Site icon** and **Additional CSS**. The **Style** tile shows the style in use, for example "Current: Default".
- **Buddy Extras and Slideshow.** Shows whether Buddy Extras is active. With the plugin active, it lists the plugin's features, each marked **On** or **Off**, and administrators see an **Open Buddy Extras settings** button. With the plugin installed but not active, it offers **Activate Buddy Extras** and a **Go to Plugins** link. Without the plugin, it offers **Download Buddy Extras**. Each button shows only to users who may take that action. While the theme runs the slideshow, the card also says whether it is on, with a **Manage the slides** button and a **Slideshow settings** link.
- **Updates.** Shows the installed version and whether a newer one exists. Only users who may update themes see it. See [Updating Buddy Classic](updates.md).
- **Help.** Links to **Documentation**, which opens this guide on totallywp.com, and to **Report a problem**, **Releases and release notes** and **Child themes** on GitHub.

## First steps

1. Set the BuddyPress template pack to **BP Legacy**. See [Requirements for Buddy Classic](requirements.md#choose-the-bp-legacy-template-pack).
2. Create a menu and assign it to the **Primary Menu** location. Without one, the theme lists your pages. See [Toolbar and menus](toolbar-and-menus.md).
3. Choose a look under **Style**. See [Choosing a style](styles.md).
4. Add your logo. See [Logo and header](logo-and-header.md).
5. Add your first slides for the front page. See [Slides and the homepage slideshow](slides.md).
6. Install Buddy Extras if you want Walls and likes.

## Related

- [Requirements for Buddy Classic](requirements.md)
- [Choosing a style](styles.md)
- [Updating Buddy Classic](updates.md)
