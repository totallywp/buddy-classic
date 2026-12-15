# Child themes

A child theme lets you change Buddy Classic's templates, PHP or stylesheet without losing your changes when the theme updates. This page is for site owners and for the developers who work for them.

## Do you need one

For small CSS changes you do not. Use **Appearance > Customize > Additional CSS**. Colours, fonts, the logo, the default avatars and the footer text are Customizer settings, and they work the same way with a child theme. A child theme is for changing templates or adding PHP.

## The starter child theme

The starter child theme is not in the `buddy-classic.zip` release. Get the `docs/child-theme` folder from the [Buddy Classic repository on GitHub](https://github.com/totallywp/buddy-classic/tree/main/docs/child-theme). Its theme name is "Buddy Classic Child".

1. Copy the folder to `wp-content/themes/buddy-classic-child/`.
2. Optionally change the name in its `style.css`.
3. Make sure Buddy Classic is installed in `wp-content/themes/buddy-classic/`.
4. Go to **Appearance > Themes** and activate the child theme.

The folder holds `style.css`, `functions.php` and a short `README.md`. `style.css` has the theme header, including `Template: buddy-classic`, and your CSS. It loads after all of Buddy Classic's stylesheets, the selected style's stylesheet and the Customizer colours, so your rules win over theirs at equal specificity. `functions.php` loads that stylesheet and the child theme's translations. Add your own PHP below its comments.

## What carries over and what starts empty

WordPress keeps most Customizer settings for each theme separately. After you switch from Buddy Classic to a child theme:

- Colours carry over, because they are saved for the whole site.
- The style, logo, phone logo, header banner and sign-up button, navigation bar width and corners, fonts, default avatars, footer, social links, Toolbar layout and Additional CSS go back to their defaults. Set them again in the Customizer.

If you came from BuddyBoss, see [Switching from BuddyBoss 3.x or 4.x](switching-from-buddyboss.md#existing-buddyboss-child-themes) for how a BuddyBoss child theme is moved over.

## What is safe to override

- **Additional CSS.** No child theme needed.
- **Template files.** Put your copy in a `buddypress/` or `bbpress/` folder of the child theme, with the same path. If Buddy Classic has its own copy in its `buddypress/` or `bbpress/` folder, start from that one. Otherwise copy the template from the plugin: `wp-content/plugins/buddypress/bp-templates/bp-legacy/buddypress/` or `wp-content/plugins/bbpress/templates/default/bbpress/`.
- **Post meta template of the Classic (3.0) style.** `template-parts/classic-306/entry-meta.php`.
- **Replaceable functions.** These can be defined in the child theme's `functions.php`: `buddy_classic_content_nav()`, `buddy_classic_comment()`, `buddy_classic_entry_meta()` and `buddy_classic_addgravatar()`. If you replace `buddy_classic_addgravatar()`, hook it to `avatar_defaults` yourself.
- **Stylesheet and script dependencies.** To load your files after Buddy Classic's, depend on one of these handles. Stylesheets: `buddy_classic_wp_frontend`, `buddy_classic_bp_frontend`, `buddy_classic_bbpress_frontend`, `buddy_classic_wp_plugins`. Scripts: `buddy_classic_main`, `buddy_classic_buddypress_js`.

A child theme's own `header.php` or `footer.php` works, but those parts do not update live in the Customizer preview.

For CSS, each colour and font you set in the Customizer is available as a CSS custom property, named after the setting, for example `--buddy-classic-links-color`. A property exists only while its setting has a value, so give a fallback: `var(--buddy-classic-links-color, #137790)`. To style one style only, prefix your rules with the body class `.buddy-classic-style-default` or `.buddy-classic-style-classic-306`. The phone layout applies at 720 px and narrower.

## Renamed classes and JavaScript names

If your CSS or scripts come from BuddyBoss, these names have changed. The old CSS class and id names are not kept, so update your rules. Of the old JavaScript names, only `window.BuddyBoss` and `BuddyBoss_is_mobile` still work, as aliases.

| Old | New |
| --- | --- |
| `#buddyboss-pics-grid` | `#photos-grid` |
| `.buddyboss-pics-picture`, `-picture-wrap`, `-picture-link` | `.photos-picture`, `.photos-picture-wrap`, `.photos-picture-link` |
| `.buddyboss_pics_action` | `.photos-action` |
| `body.buddyboss-active-pics` | `body.photos-active` |
| `body.buddyboss-active-wall` | `body.wall-active` |
| `.buddyboss_slides_container` | `.slides-container` |
| `.buddyboss-bp-legacy` | `.buddy-classic-bp-legacy` |
| `.buddyboss-login-widget` | `.buddy-classic-login-widget` |
| `window.BuddyBoss` | `window.BuddyClassic` |
| `BuddyBoss_is_mobile` | `BuddyClassic_is_mobile` |
| `BuddyBossMobileJS` | `BuddyClassicMobileJS` |
| `BuddyBossSwiperClass` | No longer a global |

The old BuddyBoss hooks (`buddyboss_before_header`, `buddyboss_after_header`, `buddyboss_inside_wrapper`, `buddyboss_author_bio_avatar_size`, `buddyboss_attachment_size`) still work. So do the old replaceable functions and template helpers such as `buddyboss_entry_meta()` and `buddyboss_pagination()`, the `BUDDYBOSS_DEBUG` constant, the `$buddyboss` global and BuddyBoss 4.x's `BuddyBossOptions` JavaScript object. The old hooks and functions log a deprecation notice when `WP_DEBUG` is on. Rename them to the `buddy_classic_*` versions.

The old stylesheet and script handles, such as `buddyboss-main`, are kept as aliases, so a file that depends on one still loads after Buddy Classic's. Dequeueing an old handle does not remove the new one: dequeue the `buddy_classic_*` handle instead.

## Hooks a developer may want

| Hook | Type | Use |
| --- | --- | --- |
| `buddy_classic_style` | Filter | Force one style |
| `buddy_classic_customizer_css_rules` | Filter | Change what the Customizer colours and fonts apply to |
| `buddy_classic_customizer_css` | Filter | Change the generated stylesheet |
| `buddy_classic_default_avatar_url` | Filter | Change the default avatar |
| `buddy_classic_footer_text` | Filter | Change the footer text; return an empty string to hide it |
| `buddy_classic_footer_credit` | Filter | Change the footer credit; return an empty string to hide it |
| `buddy_classic_header_cta_visible` | Filter | Decide whether a visitor sees the header sign-up button |
| `buddy_classic_before_header`, `buddy_classic_after_header`, `buddy_classic_inside_wrapper` | Action | Add content around the header and inside the wrapper |
| `buddy_classic_activity_post_form_icons` | Action | Add to the icon area of the activity post form |

## Related

- [Switching from BuddyBoss 3.x or 4.x](switching-from-buddyboss.md)
- [Colours and fonts](colours-and-fonts.md)
- [Updating Buddy Classic](updates.md)
