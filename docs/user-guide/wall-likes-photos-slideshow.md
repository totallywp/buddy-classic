# Walls, likes and photos

Member Walls and likes are not part of Buddy Classic. They come from the plugin Buddy Extras, which adds social features to a BuddyPress community, and Buddy Classic gives them its look. Photo uploads come from a plugin of their own, or from Buddy Extras up to version 1.6.0. The homepage slideshow is part of the theme: see [Slides and the homepage slideshow](slides.md). This page shows what you see with the theme and what you see without the plugins.

## What the theme does and what the plugins do

Buddy Classic places the buttons and styles them. The plugins provide the features and hold every setting for them. For Buddy Extras that is **Settings > Buddy Extras**, where you switch each feature on or off. The theme works without the plugins.

If BuddyPress is active and Buddy Extras is not, the **Dashboard**, **Appearance > Themes** and **Plugins** screens show a notice with a button to activate or download Buddy Extras. Only users who may activate or install plugins see it, and each of them can dismiss it. See [The Buddy Extras notice](installation.md#the-buddy-extras-notice).

The theme has a version of these styles for each of its two styles, **Default** and **Classic (3.0)**, so the features match the style you chose. See [Choosing a style](styles.md).

## Without the plugin

| Feature | With the plugin | Without it, or with the feature switched off |
| --- | --- | --- |
| Wall | Member activity becomes a Wall, with the post form on friends' profiles and a **Show:** filter | Plain BuddyPress: the post form shows only on your own profile |
| Likes | **Like** and **Unlike** | **Favorite** and **Remove Favorite** |
| Photos | **Add Photos** button, photo grids, albums | Not shown |

## The Wall and likes

![The activity page with the post form, an Add Photos button, Like buttons and a likes line](images/extras-activity.png)

With the Wall on, a member's Activity tab is called **Wall**. Friends of the member can write on it, and so can administrators. Other logged-in members see the message "You and *name* are not friends. Request friendship to post to their Wall." Visitors who are not logged in are asked to log in.

Under each post, logged-in members see **Like** or **Unlike**, **Delete** where allowed, and **Comment** with the number of comments. A line in the comments area says who likes the post, for example "1 person likes this." or "You and 1 other person like this." A comment that shows as its own item in the stream has an "In reply to:" line with a **View** link. Once you have liked something, the activity page has a **My Likes** tab. Without the Wall, the same tab is called **My Favorites**.

For how members use these, see the Buddy Extras pages [Your Wall and News Feed](https://github.com/totallywp/buddy-extras/blob/main/docs/user-guide/wall-and-news-feed.md) and [Liking posts](https://github.com/totallywp/buddy-extras/blob/main/docs/user-guide/liking-posts.md). To set the Wall up, see [Setting up the Wall](https://github.com/totallywp/buddy-extras/blob/main/docs/user-guide/wall-settings.md). Buddy Extras has more features, such as post editing, reactions, polls, privacy and safety tools. See [The settings page and switching features on](https://github.com/totallywp/buddy-extras/blob/main/docs/user-guide/settings-overview.md).

## Photos

With the plugin that runs Photos, the post form has an **Add Photos** button in its icon area. It looks like a small link with a camera icon. On large screens it takes the **Icons and indicators** colour. The upload progress and the album and tag dialogs use the theme's accent colour.

![A member's Photos tab with the photo grid](images/extras-photos-grid.png)

The theme styles the photo grid and the album screens. The **Album**, **Edit** and tag buttons under a post look like the other links there, on large screens and on phones. On your own **Photos** tab and on the site-wide photos page, the post form sits above the photos. The photo viewer is styled by the plugin alone.

How members use photos and albums, and the settings for them, are in the guide of the plugin that runs Photos. If your photos came from Buddy Extras and no longer show after an update to version 2.0.0 or newer, see [the page about photos in the Buddy Extras guide](https://github.com/totallywp/buddy-extras/blob/main/docs/user-guide/photos.md).

## Related

- [Slides and the homepage slideshow](slides.md)
- [BuddyPress pages with Buddy Classic](buddypress.md)
- [Colours and fonts](colours-and-fonts.md)
- [Widget areas and page templates](widget-areas-and-page-templates.md)
- [Requirements for Buddy Classic](requirements.md)
