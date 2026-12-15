# Toolbar and menus

This page is for site owners. It covers the WordPress Toolbar setting, who sees the Toolbar, the Login and Register links for visitors, every menu location, and the two slide-in panels on phones.

## The WordPress Toolbar

The Toolbar is the bar at the top of the page that members see when they are logged in. The theme restyles it. On large screens it shows the member's display name and a small picture in place of "Howdy". The WordPress logo menu and the Toolbar search are removed for everyone. The site name menu is removed for everyone except administrators.

![The top of the site for a logged-in member: the Toolbar, the header and the navigation bar](images/toolbar-desktop.png)

### Choose the layout

1. Go to **Appearance > Customize > Buddy Classic > WordPress Toolbar**.
2. Under **Toolbar layout**, choose **Full width** or **Float right**.
3. Select **Publish**.

| Choice | What it does |
| --- | --- |
| **Full width** | The Toolbar is docked across the top of the page and stays there when you scroll. It is the default in the Default style. |
| **Float right** | The Toolbar's menus float at the top right, over the header, and scroll away with the page. It is the default in the Classic (3.0) style. |

The style's own choice is used until you save a layout yourself. The setting applies to large screens only. The preview reloads when you change it. To colour the Toolbar, use **WordPress Toolbar (large screens)** in **Colors: Layout**: see [Colours and fonts](colours-and-fonts.md).

![The WordPress Toolbar section of the Customizer with the Toolbar layout list](images/customizer-toolbar.png)

### Who sees the Toolbar

Logged-in members always see the Toolbar. What visitors who are not logged in see depends on BuddyPress's **Show the Toolbar for logged out users** option, under **Settings > BuddyPress > Options** in the **Toolbar** row, and on the style.

| Situation | Default style | Classic (3.0) style |
| --- | --- | --- |
| Option on, large screens | No Toolbar. The header shows a **Login** button, and a **Register** link while registration is open. | The Toolbar, with a **Log In** link. The header shows a **Register** link while registration is open. |
| Option on, phones | The account button, which opens a panel with **Log In**. | The same as the Default style. |
| Option off | No Toolbar, no account button and no header links. | The same as the Default style. |

The section's description says "The Toolbar only shows to logged-in members." That is exact for large screens in the Default style only. The optional [sign-up button](logo-and-header.md#add-a-sign-up-button) is separate from these links.

## Menu locations

Create menus under **Appearance > Menus**, then assign each one on the **Manage Locations** tab. The theme has up to four locations.

| Location | Where it shows |
| --- | --- |
| **Primary Menu** | On large screens, the navigation bar under the header. On phones, inside the site menu panel. |
| **Footer Menu** | In the bottom bar of the footer, next to the footer text. Nothing shows until you assign a menu. |
| **Profile: Extra Links** | Extra tabs added at the end of every member profile's main tab bar. |
| **Group: Extra Links** | Extra tabs added at the end of every group's main tab bar. |

**Profile: Extra Links** and **Group: Extra Links** only exist while BuddyPress is active. On phones, these extra links appear in the swipeable row of tabs with the others.

If no menu is assigned to **Primary Menu**, the navigation bar lists your pages with a **Home** link.

![The Manage Locations tab of the Menus screen listing the theme's menu locations](images/menu-locations.png)

### Menu levels

The theme sets no limit on the number of levels. Only the primary menu has drop-down styling for sub-items. Keep the footer menu and the two **Extra Links** menus to a single level of links.

## On phones

On screens 720 pixels wide and narrower, the header becomes a coloured bar with a button on each side. Each button opens a panel that slides in.

### The site menu panel

The button on the right opens the site menu. The panel slides in from the right with your **Primary Menu**. Tap the button again, or swipe, to close it.

![The site menu panel open on a phone](images/phone-menu.png)

### The account menu panel

The button on the left opens the account menu. It slides the Toolbar in from the left as a panel, so members reach the same links as on large screens. Tap the button again, or swipe, to close it. On screens narrower than 600 pixels, the number of unread notifications is shown on the button.

Logged-in members always see the button. Visitors see it only when BuddyPress is active and its **Show the Toolbar for logged out users** option is on.

![The account menu panel open on a phone](images/phone-account.png)

## Related

- [Logo and header](logo-and-header.md)
- [Colours and fonts](colours-and-fonts.md)
- [Footer and social links](footer-and-social-links.md)
- [BuddyPress pages with Buddy Classic](buddypress.md)
