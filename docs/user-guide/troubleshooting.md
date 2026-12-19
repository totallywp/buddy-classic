# Troubleshooting Buddy Classic

This page lists problems and messages you may meet, with the cause and what to do. Find the symptom, then follow the steps.

## BuddyPress pages look wrong

**Cause.** BuddyPress is set to the **BP Nouveau** template pack. Buddy Classic needs **BP Legacy**. Administrators see a warning that says so on the Dashboard, on **Appearance > Themes** and on **Appearance > Buddy Classic**.

**What to do.**

1. Go to **Settings > BuddyPress** and open the **Options** tab.
2. In the **Template Pack** list, choose **BP Legacy**.
3. Select **Save Settings**.

See [Requirements for Buddy Classic](requirements.md#choose-the-bp-legacy-template-pack).

## The site stops with "Buddy Classic cannot find the starter file"

**Cause.** Some of the theme's files are missing, for example after an upload that did not finish.

**What to do.** Delete the theme and install `buddy-classic.zip` from the latest release on the [releases page](https://github.com/totallywp/buddy-classic/releases) again. Do not use GitHub's "Source code" zip. See [Installing Buddy Classic](installation.md).

## The slideshow is missing

**Cause.** No slide is published, or the slideshow is switched off.

**What to do.** Open **Slides** in the admin menu and publish a slide. If there is no **Slides** menu, go to **Appearance > Customize > Buddy Classic > Slideshow**, tick **Use slides** and select **Publish**. If the Customizer has no **Slideshow** section, your Buddy Extras runs the slides: switch **Slides** on under **Settings > Buddy Extras**. See [Slides and the homepage slideshow](slides.md).

## Walls or likes are missing

**Cause.** These features are in the Buddy Extras plugin, not in the theme. The plugin is missing, inactive, older than 1.3.0, or the older "Buddy Classic Extras" is installed instead. Or the plugin is active but the feature is switched off in its settings. You may also see no notice about the plugin, because the notice is hidden for users who cannot install or activate plugins, or who selected **Dismiss**.

**What to do.** Install and activate Buddy Extras 1.3.0 or newer. See [Installing Buddy Classic](installation.md#the-buddy-extras-notice). Then switch the feature on under **Settings > Buddy Extras**: see [The settings page and switching features on](https://github.com/totallywp/buddy-extras/blob/main/docs/user-guide/settings-overview.md#switch-features-on-and-off).

## The slide title colour or font is missing in the Customizer

**Cause.** Both **Slide titles** settings only show while the slideshow is on.

**What to do.** Switch the slideshow on, as under [The slideshow is missing](#the-slideshow-is-missing). See also [Colours and fonts](colours-and-fonts.md).

## Messages about posting on a Wall

These messages show on member profiles while the Buddy Extras Wall is on.

- "You and *name* are not friends. Request friendship to post to their Wall." You can only post on the Wall of a friend. Administrators are exempt.
- "You need to log in to post to this user's Wall." Visitors who are not logged in must log in first. While registration is open, the message also offers to create an account.

## Login and Register links are missing for visitors

**Cause.** BuddyPress's **Show the Toolbar for logged out users** setting is off. The header's **Login** and **Register** links on large screens, and the account button on phones, depend on it.

**What to do.** Go to **Settings > BuddyPress > Options**, tick **Show the Toolbar for logged out users** and select **Save Settings**. In the Classic (3.0) style, visitors on large screens then also see the Toolbar with its **Log In** link, and the header's **Login** button stays hidden. See [Toolbar and menus](toolbar-and-menus.md#who-sees-the-toolbar).

## The Register link or sign-up button is missing

**Cause.** Registration is closed. On a single site, **Settings > General** has the option **Anyone can register**.

**What to do.** Open registration. The header's **Register** link also needs BuddyPress's **Show the Toolbar for logged out users** setting (see the previous section). For the sign-up button, also tick **Show a sign-up button** in the **Header** section of the Customizer. See [Logo and header](logo-and-header.md#add-a-sign-up-button).

## A page says "Add widgets to the "Page → Left Sidebar" widget area."

**Cause.** The page uses the **Left Sidebar** or **Three Columns (two sidebars)** template, and the **Page → Left Sidebar** widget area is empty. Only users who can change widgets, such as administrators, see this message, with an **Add Widgets »** link. Visitors and members see an empty left column.

**What to do.** Add widgets to **Page → Left Sidebar** under **Appearance > Widgets**, or give the page another template. See [Widget areas and page templates](widget-areas-and-page-templates.md#the-left-sidebar-message).

## The Default Avatars section is missing in the Customizer

**Cause.** BuddyPress is not active.

**What to do.** Activate BuddyPress. See [Default avatars](default-avatars.md).

## A group's Send Invites tab says "Group invitations can only be extended to friends."

**Cause.** Members can only invite their friends to a group. The member has no friends on the site yet.

**What to do.** Make friends first. When the **Send Invites** tab is missing altogether, the **Friend Connections** component is off: turn it on under **Settings > BuddyPress > Components**.

## The logo on the login page is too big or too small

**Cause.** The login page shows your logo at its own size, scaled down to at most 320 pixels wide. A smaller logo is not enlarged. If WordPress cannot read the image's size, for example for an image that is not in the media library, it uses a fixed size of 320 by 85 pixels.

**What to do.** Choose a logo from the media library, at the width you want up to 320 pixels. See [Logo and header](logo-and-header.md#the-login-screen).

## Updates are not offered, or the check fails

- **"Version-control checkout"** and "Updates are not offered for a git checkout. Update it with git." Your theme folder came from git. Update it with git, or install the release zip.
- **"Could not check for updates"** with a reason. Your site cannot reach github.com, or GitHub had a problem. Try **Check for updates now** later.
- **"Version *x* cannot be installed"** with "This release needs WordPress *x* and PHP *x* or newer, so it will not be installed here." Upgrade WordPress or PHP, then check again.
- **"The update package does not contain the Buddy Classic theme."** or **"Could not prepare the Buddy Classic update folder."** Retry, check the file permissions on your server, or install the zip by hand.

See [Updating Buddy Classic](updates.md).

## Settings from BuddyBoss were not carried over

**Cause.** The copy runs when you activate the theme, and after an update only when the new version needs it.

**What to do.** Activate the theme again, or run the copy by hand. See [Switching from BuddyBoss 3.x or 4.x](switching-from-buddyboss.md).

A BuddyBoss child theme that still lists BuddyBoss as its parent needs `Template: buddy-classic` in its `style.css`. After that, activate the child theme again. See [Child themes](child-themes.md).

## Related

- [Requirements for Buddy Classic](requirements.md)
- [Installing Buddy Classic](installation.md)
- [Updating Buddy Classic](updates.md)
