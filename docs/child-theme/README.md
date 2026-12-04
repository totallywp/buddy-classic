# Buddy Classic starter child theme

A minimal child theme for Buddy Classic. Copy this folder to `wp-content/themes/buddy-classic-child/`, change the name in `style.css` if you like, and activate it under Appearance > Themes. Buddy Classic must be installed in `wp-content/themes/buddy-classic/`.

- `style.css` holds the theme header (`Template: buddy-classic`) and your CSS. It loads after all of Buddy Classic's stylesheets.
- `functions.php` loads `style.css` and the child theme's translations. Add your own PHP below.

For small CSS changes you don't need a child theme: use Appearance > Customize > Additional CSS. Colours, fonts, the logo, the default avatars and the footer text are Customizer settings (Appearance > Customize > Buddy Classic); they work the same with a child theme.

WordPress keeps most Customizer settings per theme. After switching from Buddy Classic to a child theme, the style, logo, fonts, avatars, footer, social links, Toolbar layout and Additional CSS start out empty and need setting again. Only the colours carry over, because they are stored as site options.

See "Child themes" in Buddy Classic's README for what changed since BuddyBoss 3.x.
