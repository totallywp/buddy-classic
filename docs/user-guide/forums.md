# Forums (bbPress)

Buddy Classic styles the bbPress forums so they match the rest of your community. This page covers what the theme gives the forum screens, for the site owner and for members.

## What you need

Forums are optional. Install and activate the bbPress plugin to get them. The theme is written for bbPress 2.6. It replaces bbPress's own stylesheet with its own, so forums take the colours, fonts and style you choose in the Customizer. With the **Classic (3.0)** style, bbPress's own default stylesheet stays loaded underneath the theme's. See [Choosing a style](styles.md).

## The forum index

![The forum index with the search box, breadcrumb and forum list](images/forums-index.png)

The page shows its title, a breadcrumb such as "Home › Forums" and a search form. The search form has a field that reads "Search for:" and a **Search** button. It sits beside the breadcrumb and appears only while **Allow forum wide search** is ticked under **Settings > Forums**. On phones, a × at the right end of the field empties it. The same form shows on the list of all topics and on search results.

Below that are the forums. If you have not created any, bbPress shows its own message, "Oh, bother! No forums were found here."

If you show bbPress's forum statistics, for example with the **(bbPress) Statistics** widget, they appear as a list of labels and numbers, such as **Registered Users** and **Topics**.

## Topics and replies

![A forum topic with its replies](images/forum-topic.png)

In a list of topics outside their own forum, such as a member's topics, each topic shows "in:" with the name of its forum. On a member's list of replies, each reply shows "in reply to:" with its topic. The topic and reply text boxes have the hidden labels **Topic text** and **Reply text** for screen readers.

Logged-in members see **Subscribe** and **Favorite** as two buttons in a row under a topic's breadcrumb, and **Subscribe** under a forum's breadcrumb. After a click they read **Unsubscribe** and **Unfavorite**.

The links on topics and replies, such as **Edit** and **Close**, are shown on phones too.

On a member's lists of favourite and subscribed topics, a × link removes a topic from the list. It shows only to people who may manage that list, such as the member on their own profile.

Sticky and super-sticky icons and the current page number in the page links use the **Icons and indicators** colour. See [Colours and fonts](colours-and-fonts.md).

## The forum sidebar

Forum pages have a right-hand column only when the **Forums → Directory & Single** widget area has widgets. Without widgets, the forum content uses the full width. See [Widget areas and page templates](widget-areas-and-page-templates.md).

## Forums on member profiles

With BuddyPress and bbPress both active, a member's profile has a **Forums** tab. bbPress adds it. It sits with the other profile tabs described in [BuddyPress pages with Buddy Classic](buddypress.md).

## Photos in forums

With Buddy Extras, members can add photos to topics and replies. The plugin provides the feature and its settings. See [Photos in the forums](https://github.com/totallywp/buddy-extras/blob/main/docs/user-guide/forum-photos.md).

## Related

- [BuddyPress pages with Buddy Classic](buddypress.md)
- [Widget areas and page templates](widget-areas-and-page-templates.md)
- [Colours and fonts](colours-and-fonts.md)
