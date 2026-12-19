# Switching from BuddyBoss 3.x or 4.x

This page is for site owners moving a community from the BuddyBoss 3.x or 4.x theme to Buddy Classic. Buddy Classic is a community-maintained GPL fork of the BuddyBoss 4.x theme. It is not affiliated with or endorsed by BuddyBoss. When you activate it, it copies your old theme's settings across.

## Before you switch

1. Make a full backup of your site, files and database.
2. Install Buddy Classic. See [Installing Buddy Classic](installation.md).
3. Install and activate Buddy Extras if your site uses the Wall. The theme does not move that data. See [Wall, Photos and Slides](#wall-photos-and-slides).
4. In **Settings > BuddyPress > Options**, set the **Template Pack** to **BP Legacy**. See [Requirements for Buddy Classic](requirements.md).
5. Activate Buddy Classic under **Appearance > Themes**.

The copy never deletes the old theme's settings, so you can switch back to BuddyBoss. It never overwrites a value you have already set in Buddy Classic, so you can run it again safely. The one setting it changes in place is the default avatar (see below).

## What is copied

| From your BuddyBoss theme | To Buddy Classic |
| --- | --- |
| The 12 Customizer colours | The matching colours in **Colors: Layout** and **Colors: Text** |
| Logo (also BuddyBoss 3.0.x's) | **Logo** |
| Toolbar layout (also BuddyBoss 3.0.x's) | **Toolbar layout** in **WordPress Toolbar** |
| Fonts for the site title, slideshow, headings and body | **Typography** |
| Social links: Facebook, Twitter, LinkedIn, Google+, YouTube, Instagram, Pinterest, email | **Social Links** (Twitter goes to **X (Twitter)**; Google+ is copied but not shown) |
| Menu locations | The same menu locations, where Buddy Classic's are empty and the menu still exists |
| Additional CSS | **Additional CSS**, if Buddy Classic has none yet |
| BuddyBoss 4.x **Custom CSS** | Added once to the end of **Additional CSS**, under a comment saying where it came from |
| The BuddyBoss profile login widget | **(Buddy Classic) Profile Login Widget**, also where it is placed |
| Widgets in the old theme's widget areas | The same widget areas in Buddy Classic, where they are empty. Login widgets that WordPress dropped during the switch are put back where they were. |
| Any other setting saved with the old theme | Copied under the same name, where Buddy Classic has no value for it yet |

A link, navigation or icon colour that is still BuddyBoss's old default cyan (`#1db4da`) is not copied. Your site gets Buddy Classic's new default, which has better contrast.

### Where the settings come from

The copy looks for BuddyBoss settings in this order. When a setting is found in more than one place, the first one wins.

1. The theme you switched from, when the copy runs because you activated Buddy Classic.
2. BuddyBoss child themes that are still installed.
3. Settings left behind by BuddyBoss child themes you have deleted. Deleting a theme does not delete its settings.
4. BuddyBoss itself, and any other copy of it.

So the settings your site showed with a BuddyBoss child theme win over those of the BuddyBoss parent theme, even if you have deleted the child theme.

## The default avatar change

If **Settings > Discussion > Default Avatar** was BuddyBoss 3.x's "BuddyBoss Man", it is changed to the "Buddy Classic silhouette". Other choices are left as they are. See [Default avatars](default-avatars.md).

## What has no equivalent

The copy lists these BuddyBoss 4.x settings as "no equivalent" and leaves them where they are.

- **Front page slider shortcode.** Put the shortcode in the front page content, or in a Shortcode block in a **Homepage** widget area.
- **Featured image size for posts.** Buddy Classic shows the featured image as a thumbnail in post lists only.
- **Infinite scroll in the activity page.** Buddy Classic has a **Load More** button instead.
- **CSS and JavaScript minify options.**

Some things are not part of the copy at all:

- **Child theme files** such as `images/favicon.ico`, `images/avatar-*.jpg` and `css/custom.css`. Buddy Classic does not load them. Set the site icon under **Site Identity** in the Customizer and the default pictures in [Default avatars](default-avatars.md).
- The header banner, sign-up button and phone logo are new. BuddyBoss had none.

### Wall, Photos and Slides

Your slides come along with the theme: they keep their title, text, button and picture. See [Slides and the homepage slideshow](slides.md). If you go back to BuddyBoss 3.x later, run `wp buddy-classic migrate --revert-slides` first, so that theme finds them again. While an older Buddy Extras runs the slides, use `wp buddy-extras migrate --revert-slides`.

The data and switches of the Wall are copied by Buddy Extras, not by the theme. Photos are copied by the plugin that runs them. See [Moving from BuddyBoss 3.x and its add-on plugins](https://github.com/totallywp/buddy-extras/blob/main/docs/user-guide/moving-from-buddyboss.md).

## When the copy runs

- Every time you activate Buddy Classic, or a child theme of it.
- After an update, on the next page load, but only when the update adds something new to the copy. An ordinary update does not run it.
- When you run it by hand.

If your BuddyBoss settings did not carry over after an update, run it by hand or activate the theme again.

## Running it by hand

You need WP-CLI, and Buddy Classic or a child theme of it must be the active theme.

1. Check what would happen:

```
wp buddy-classic migrate --dry-run
```

2. Run it for real:

```
wp buddy-classic migrate
```

| Option | What it does |
| --- | --- |
| `--dry-run` | Reports what would be copied without changing anything. |
| `--all` | Also lists what was not copied: settings that were missing, already set in Buddy Classic or still BuddyBoss's old default colour, and a default avatar that is not BuddyBoss's. |
| `--format=<format>` | Sets the report format: `table` (the default), `json`, `csv` or `yaml`. |

The report has the columns step, from, to, result and count. Without `--all` it lists the changes and the settings with no equivalent.

| Result | Meaning |
| --- | --- |
| `copied`, `renamed`, `placed`, `replaced`, `appended` | A change was made. With `--dry-run` these read `would copy`, `would rename`, `would place`, `would replace` and `would append`. |
| `no equivalent` | A BuddyBoss 4.x setting Buddy Classic has no place for. |
| `exists` | Buddy Classic already has a value, so nothing was copied (only with `--all`). |
| `missing` | The old setting does not exist on your site (only with `--all`). |
| `old default` | The colour is BuddyBoss's old default cyan, so it was left out (only with `--all`). |
| `not a BuddyBoss picture` | The default avatar is not BuddyBoss's, so it was left as it is (only with `--all`). |

The table format ends with one line: "Dry run: *n* change(s) would be made (*n* item(s)). Nothing was changed.", "Migrated: *n* change(s) (*n* item(s))." or "Nothing to migrate."

## Existing BuddyBoss child themes

A child theme made for BuddyBoss names BuddyBoss as its parent. To use it with Buddy Classic:

1. Open the child theme's `style.css`.
2. Change the `Template:` line to `Template: buddy-classic`. BuddyBoss 4.x child themes say `Template: buddyboss`.
3. Activate the child theme again under **Appearance > Themes**.

When you activate it, the copy also brings across the child theme's own BuddyBoss settings.

Old BuddyBoss hooks, replaceable functions, template helpers, constants and stylesheet and script names keep working, but they are deprecated. CSS classes and some JavaScript names that carried the BuddyBoss name were renamed, and the old class names no longer work. See [Child themes](child-themes.md#renamed-classes-and-javascript-names) for the new names.

## Related

- [Installing Buddy Classic](installation.md)
- [Child themes](child-themes.md)
- [Default avatars](default-avatars.md)
- [Troubleshooting Buddy Classic](troubleshooting.md)
