# BuddyPress pages with Buddy Classic

This page describes what Buddy Classic gives each BuddyPress screen, for the site owner who sets the community up and for the members who use it. It assumes BuddyPress is set to its **BP Legacy** template pack.

## Before you start

Buddy Classic is built for BuddyPress's **BP Legacy** template pack. Choose it under **Settings > BuddyPress > Options**, in the **Template Pack** list. If the list shows another pack, such as **BP Nouveau**, BuddyPress pages look wrong. Administrators then see a warning on the Dashboard, on **Appearance > Themes** and on **Appearance > Buddy Classic**, with a button that opens the BuddyPress options. See [Requirements for Buddy Classic](requirements.md) for the full list.

The theme does not add Member Walls, likes or photo uploads. Walls and likes come from the plugin Buddy Extras, and photos from a plugin of their own. The sections below say where a screen changes when the plugin is active and its feature is switched on. Without the plugins, BuddyPress behaves as it normally does.

## What every BuddyPress page has

- The page title. On directories, the title and the text of the WordPress page that BuddyPress uses for that directory are shown, so you can add an introduction by editing that page.
- A right-hand column only when the matching widget area has widgets. Otherwise the page uses the full width. See [Widget areas and page templates](widget-areas-and-page-templates.md).
- Counts of 1,000 or more shown correctly.

Sitewide notices (sent with **This is a notice to all users.** when composing a message) appear to logged-in members at the top of every page, under the header, not in the footer.

## Activity

The activity page shows the post form to logged-in members, then one row of tabs. Visitors who are not logged in see only **All Members**, **RSS** and the **Show:** list.

| Tab | Shows | Appears when |
| --- | --- | --- |
| **All Members** | All activity. The number beside it is the count of members. | Always |
| **My Friends** | Friends' activity | You are logged in, **Friend Connections** is on and you have friends |
| **My Groups** | Your groups' activity | You are logged in, **User Groups** is on and you belong to a group |
| **My Favorites** | Posts you marked as favourites | You are logged in and have favourites. With the Buddy Extras Wall on, this tab is called **My Likes** and lists the posts you liked. |
| **Mentions** | Posts that mention you, with "*n* new" when there are new mentions | You are logged in |
| **RSS** | The sitewide feed | The sitewide feed is available (it is by default) |

After the tabs, a **Show:** list filters by type, starting with **Everything**. A **Load More** button loads older items. There is no endless scrolling.

### The post form

The greeting depends on where you are:

- On the activity page or your own profile: "What's new, *first name*?"
- In a group: "What's new in *group name*, *first name*?"
- On another member's Wall: "Write something to *name*?"
- On the photo screens, with the plugin that runs Photos: "Add a photo, *first name*"

The buttons are **Post Update** and, with the plugin that runs Photos, **Add Photos**. On the activity page, **Post in:** lets you choose **My Profile** or one of your groups.

With the Wall on, you cannot post on another member's profile unless you are friends. You see "You and *name* are not friends. Request friendship to post to their Wall." Administrators can always post. Visitors who are logged out see "You need to log in to post to this user's Wall.", or "You need to log in or create an account to post to this user's Wall." while registration is open. Without the Wall, the form appears on your own profile and not on other members' profiles.

Under each item, logged-in members see **Comment** with the number of comments, **Delete** where allowed, and either **Favorite** / **Remove Favorite** or, with the Wall on, **Like** / **Unlike**. The comment form has a **Post** button and, beside it, "or press esc to cancel" on large screens or **Cancel** on phones. Cards for new members, new profile photos and new groups are compact rows with a **View Profile** or **View group** button.

## Members and groups directories

![The members directory with its search box, tabs and member rows](images/members-directory.png)

The members directory has a search box, tabs for **All Members** and, when you have friends, **My Friends** (and any member types), and a **Show:** list that sorts by **Last Active**, **Newest Registered** or **Alphabetical**. **Alphabetical** needs the **Extended Profiles** component. On phones, the list shows the chosen order in place of **Show:**. Each row has a 70 px avatar, the name, when the member was last active, their latest update and buttons such as **Add Friend**. An empty result says "Sorry, no members were found."

![The groups directory with its search box, tabs and group rows](images/groups-directory.png)

The groups directory has the same layout with **All Groups** and, when you belong to a group, **My Groups** tabs, plus BuddyPress's **Create a Group** tab for members who may create groups. Its **Show:** list sorts by **Last Active**, **Most Members**, **Newly Created** or **Alphabetical**. Each row has the avatar (unless **Allow customizable avatars for groups** is off in the BuddyPress settings), the name, when the group was last active, a description excerpt, a join or leave button and the group type and member count. An empty result says "There were no groups found."

## Member profiles

![A member profile with the header, tabs and first items](images/member-profile.png)

The header depends on BuddyPress's cover image setting.

- **Cover images on:** on large screens, a cover image the member uploaded appears as a banner above the header, and the title and tabs move down under it. Without an uploaded cover image, no banner shows. On phones there is no cover, only a compact header.
- **Cover images off:** the header shows the avatar, the @name, when the member was last active and the action buttons.

The tabs are BuddyPress's own, followed by any items you put in the **Profile: Extra Links** menu. See [Toolbar and menus](toolbar-and-menus.md). With the Buddy Extras Wall on, the Activity tab is called **Wall**. With the plugin that runs Photos, a **Photos** tab is added. On the activity sub-tabs, the **Show:** filter appears only with the Wall on.

## Groups

![A group home page with the group header and its tabs](images/group-home.png)

A group page shows the group header, then the tabs. With cover images off, the header lists **Group Admins**, and **Group Mods** when the group has moderators. With cover images on, **Group Admins** appears under the banner on large screens. Any items in **Group: Extra Links** are added to the tabs. Above the group's activity, an **RSS** link with the feed icon leads to the group's feed, and a **Show:** list filters the activity.

The **Send Invites** tab only exists while the **Friend Connections** component is on, because invitations go to friends. A member with no friends yet sees "Group invitations can only be extended to friends." there. In **Manage**, the **Manage Members** screen lists **Administrators**, **Moderators** and **Members**. Administrators and moderators have their buttons, such as **Promote to Admin** and **Demote to Member**, shown directly. For a member, **Show Options** reveals **Kick & Ban**, **Promote to Mod**, **Promote to Admin** and **Remove from group**, or **Remove Ban** and **Remove from group** for a banned member.

## Messages, notifications, settings and registration

- **Messages:** each conversation is a list item with **From:** or **To:**, the subject (which opens the conversation) and a **Delete** button. You can select one or all, star them and use bulk actions. Administrators see a **This is a notice to all users.** checkbox when composing.
- **Notifications, Settings, Profile edit, Registration and Activation:** these are BuddyPress's own screens, styled by the theme.

## On a phone

The phone layout applies at 720 px and narrower. The profile and group tabs become a row of icons you swipe sideways, and any **Profile: Extra Links** or **Group: Extra Links** items are in it. The profile header is compact, without a cover image.

![A member profile on a phone with the compact header and the swipeable tabs](images/phone-profile.png)

## Optional components

The theme checks which BuddyPress components are on and leaves out what is not available. Without **Friend Connections** there is no **My Friends** tab, and BuddyPress removes the **Send Invites** tab from groups. Without **User Groups** there is no **My Groups** tab and no **Post in:** list. Without **Private Messaging** there are no sitewide notices. The sites directory exists only on a multisite network, so its widget area is used only there.

## Related

- [Requirements for Buddy Classic](requirements.md)
- [Walls, likes and photos](wall-likes-photos-slideshow.md)
- [Toolbar and menus](toolbar-and-menus.md)
- [Widget areas and page templates](widget-areas-and-page-templates.md)
