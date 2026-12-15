# Walls, likes, photos and the slideshow

Member Walls, likes, photo uploads and the homepage slideshow are not part of Buddy Classic. They come from the companion plugin Buddy Extras, and Buddy Classic presents them. This page shows what you see with the theme and what you see without the plugin.

## What the theme does and what the plugin does

Buddy Classic places the buttons and styles them. Buddy Extras provides the features and holds every setting for them, under **Settings > Buddy Extras**. The theme works without the plugin.

If BuddyPress is active and Buddy Extras is not, the **Dashboard**, **Appearance > Themes** and **Plugins** screens show a notice with a button to activate or download the plugin. Only users who may activate or install plugins see it, and each of them can dismiss it. See [The Buddy Extras notice](installation.md#the-buddy-extras-notice).

The theme has a version of these styles for each of its two styles, **Default** and **Classic (3.0)**, so the features match the style you chose. See [Choosing a style](styles.md).

## Without the plugin

| Feature | With Buddy Extras | Without it, or with the feature switched off |
| --- | --- | --- |
| Wall | Member activity becomes a Wall, with the post form on friends' profiles and a **Show:** filter | Plain BuddyPress: the post form shows only on your own profile |
| Likes | **Like** and **Unlike** | **Favorite** and **Remove Favorite** |
| Photos | **Add Photos** button, photo grids, albums | Not shown |
| Slideshow | At the top of the front page | Nothing is shown |

## The Wall and likes

![The activity page with the post form, an Add Photos button, Like buttons and a likes line](images/extras-activity.png)

With the Wall on, a member's Activity tab is called **Wall**. Friends of the member can write on it, and so can administrators. Other logged-in members see the message "You and *name* are not friends. Request friendship to post to their Wall." Visitors who are not logged in are asked to log in.

Under each post, logged-in members see **Like** or **Unlike**, **Delete** where allowed, and **Comment** with the number of comments. A line in the comments area says who likes the post, for example "1 person likes this." or "You and 1 other person like this." A comment that shows as its own item in the stream has an "In reply to:" line with a **View** link. Once you have liked something, the activity page has a **My Likes** tab. Without the Wall, the same tab is called **My Favorites**.

For how members use these, see the Buddy Extras pages [Your Wall and News Feed](https://github.com/totallywp/buddy-extras/blob/main/docs/user-guide/wall-and-news-feed.md) and [Liking posts](https://github.com/totallywp/buddy-extras/blob/main/docs/user-guide/liking-posts.md). To set the Wall up, see [Setting up the Wall](https://github.com/totallywp/buddy-extras/blob/main/docs/user-guide/wall-settings.md).

## Photos

With Photos on, the post form has an **Add Photos** button in its icon area. It looks like a small link with a camera icon. On large screens it takes the **Icons and indicators** colour. The upload progress and the album and tag dialogs use the theme's accent colour.

![A member's Photos tab with the photo grid](images/extras-photos-grid.png)

The theme styles the photo grid and the album screens. The **Album**, **Edit** and tag buttons under a post look like the other links there, on large screens and on phones. On your own **Photos** tab and on the site-wide photos page, the post form sits above the photos. The photo viewer is styled by the plugin alone.

Member pages in the Buddy Extras guide: [Adding photos to posts and replies](https://github.com/totallywp/buddy-extras/blob/main/docs/user-guide/adding-photos.md), [Your Photos tab](https://github.com/totallywp/buddy-extras/blob/main/docs/user-guide/your-photos.md), [Albums](https://github.com/totallywp/buddy-extras/blob/main/docs/user-guide/albums.md) and [The photo viewer](https://github.com/totallywp/buddy-extras/blob/main/docs/user-guide/photo-viewer.md). For the owner's settings, see [Photos settings](https://github.com/totallywp/buddy-extras/blob/main/docs/user-guide/photos-settings.md) and [Edit Activity settings](https://github.com/totallywp/buddy-extras/blob/main/docs/user-guide/edit-activity-settings.md).

## The homepage slideshow

![The homepage slideshow with a slide title over a picture](images/extras-slideshow.png)

The slideshow appears at the top of the front page, above the content and the Homepage sidebars. It also appears on any page that uses the **Front Page Template** page template. It shows only while the Slides feature of Buddy Extras is on and at least one slide exists. You add the slides in Buddy Extras and the theme styles them. Two Buddy Classic options affect it:

- **Slide titles** under **Colors: Text** sets the colour of the slide title and the text under it.
- **Slide titles** under **Typography** sets the font of the slide title.

Both options appear in the Customizer only while the Slides feature is on. **Icons and indicators** under **Colors: Layout** also colours the slideshow's progress bar and the slide's button. See [Colours and fonts](colours-and-fonts.md).

To add slides, see [Slides and the homepage slideshow](https://github.com/totallywp/buddy-extras/blob/main/docs/user-guide/slides.md).

## Related

- [BuddyPress pages with Buddy Classic](buddypress.md)
- [Colours and fonts](colours-and-fonts.md)
- [Widget areas and page templates](widget-areas-and-page-templates.md)
- [Requirements for Buddy Classic](requirements.md)
