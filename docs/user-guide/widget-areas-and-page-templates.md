# Widget areas and page templates

This page is for site owners. It lists every widget area the theme adds, the theme's own widget, and the page templates you can choose for a page.

Add widgets under **Appearance > Widgets**, or in the Customizer under **Widgets**. In the Customizer, a widget area only shows on the pages where it is displayed.

![The Widgets screen listing the widget areas of the theme](images/widgets-screen.png)

## Widget areas

The names use an arrow, exactly as shown here.

### Pages, posts and blog

| Widget area | Where it shows |
| --- | --- |
| **Page → Right Sidebar (default)** | The right column of pages, posts, the blog index, archives, search results and author pages. The column is always there, even when empty. |
| **Page → Left Sidebar** | The left column of the **Left Sidebar** and **Three Columns (two sidebars)** page templates. |

### The front page

| Widget area | Where it shows |
| --- | --- |
| **Homepage → Left Sidebar** | The left column of the front page. It appears only if you add widgets. |
| **Homepage → Right Sidebar** | The right column of the front page. It appears only if you add widgets. |

### Community pages

| Widget area | Where it shows |
| --- | --- |
| **Members → Directory** | The members directory. |
| **Member → Single Profile** | Every member profile. |
| **Groups → Directory** | The groups directory. |
| **Group → Single Group** | Every single group page. |
| **Activity → Directory** | The sitewide activity page, not a member's own activity. |
| **Forums → Directory & Single** | All forum pages. |
| **Blogs → Directory (multisite)** | The sites directory, on a multisite network only. |

These areas add a right column only when you put widgets in them. Without widgets, the page uses the full width. See [BuddyPress pages with Buddy Classic](buddypress.md) and [Forums (bbPress)](forums.md).

### Footer

| Widget area | Where it shows |
| --- | --- |
| **Footer #1** to **Footer #5** | The top band of the footer, one column for each area that has widgets. The band shows only if at least one has widgets. |

## The Left Sidebar message

The **Page → Left Sidebar** area is always present on the templates that use it. When it has no widgets, the left column shows a message to everyone who views the page:

- Visitors who are not logged in see "Please log in and add widgets to the "Left Sidebar" widget area.", with "log in" as a link to the login page.
- Logged-in users, members included, see "Please add widgets to the "Left Sidebar" widget area." and an **Add Widgets »** link to the Widgets screen.

Add a widget to the area to remove the message.

## The Profile Login Widget

The theme adds one widget of its own: **(Buddy Classic) Profile Login Widget**, described as "Displays BuddyPress login and profile info." It is available only while BuddyPress is active.

- For a logged-in member, it shows their picture, their name linked to their profile, and the links **Edit Profile** and **Log out**.
- For a visitor, it shows a login form with **Username**, **Password**, **Remember Me** and a **Log In** button, plus **Register** while registration is open.
- Its **Title:** field is shown to visitors only.

## Page templates

When you edit a page, choose a template in the page settings. These are the choices.

| Template | What it does |
| --- | --- |
| **Default template** | Content with the right column (**Page → Right Sidebar (default)**), and comments. |
| **Front Page Template** | The slideshow from Buddy Extras, then the content between the two Homepage areas. |
| **Full Width Content** | No sidebars. |
| **Left Sidebar** | Content with the left column. |
| **Right Sidebar** | The same as the default template: content with the right column. |
| **Three Columns (two sidebars)** | The left column, the content and the right column. |

The theme contains two files that are both named **Right Sidebar**. WordPress shows only one in the list. They look the same as the default template. A page that was set to the other one keeps working.

## The front page

WordPress uses the Front Page Template for your site's front page, whether the front page shows your latest posts or a static page. You can also choose it for any other page.

At the top, the front page shows the Buddy Extras slideshow. Without the plugin, or with its slideshow turned off, nothing shows there. See [Walls, likes, photos and the slideshow](wall-likes-photos-slideshow.md).

The columns depend on the Homepage widget areas:

| Widgets in | Layout |
| --- | --- |
| Both Homepage areas | Three columns |
| Only **Homepage → Left Sidebar** | Content with a left column |
| Only **Homepage → Right Sidebar** | Content with a right column |
| Neither | Full width |

The content is the static page, or the latest posts as excerpts when the front page shows posts. Choose what the front page shows under **Settings > Reading**.

![The front page for a visitor: the header with the Login button, the slideshow, and the latest post at full width](images/front-page.png)

## Blog and other pages

- The blog index, archives and search results show posts as excerpts, with the right column and page numbers.
- If you set a static Posts page, its title and content show above the posts.
- A page that is not found is full width, with a message and a search form.
- Image attachment pages have no sidebar.

## Related

- [Footer and social links](footer-and-social-links.md)
- [BuddyPress pages with Buddy Classic](buddypress.md)
- [Walls, likes, photos and the slideshow](wall-likes-photos-slideshow.md)
