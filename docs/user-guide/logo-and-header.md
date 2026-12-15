# Logo and header

This page is for site owners. It covers your logo, the optional banner and sign-up button in the header, the width and corners of the navigation bar, and the logo on the login screen.

You find these settings in the Customizer. Go to **Appearance > Customize** and open the **Buddy Classic** panel. The **Logo** and **Header** sections are described here. The navigation bar settings are in the **Style** section.

## Add a logo

By default your site shows its title and tagline in the header. A logo replaces both.

1. Go to **Appearance > Customize > Buddy Classic > Logo**.
2. Under **Logo**, select **Select image**.
3. Pick an image from your Media Library or upload one, then select **Choose image**.
4. Check the preview, then select **Publish**.

The logo links to your home page. In the Classic (3.0) style, the logo is shown at most 70 pixels high. To remove the logo, select **Remove** under **Logo** and publish. The site title and tagline come back.

The site icon (favicon) is not in this panel. It is under **Site Identity**. WordPress's own **Logo** control does not appear with this theme: use the **Logo** section of Buddy Classic.

![The Logo section of the Customizer with the Logo field, the Show the logo on phones box ticked and the Phone logo (optional) field](images/customizer-logo.png)

## Show a logo on phones

On phones (720 pixels wide and narrower) the header is a coloured bar with the site title. You can show your logo there instead.

1. In the **Logo** section, tick **Show the logo on phones**.
2. Optional: to use a different image on phones, select a link in the preview. The preview reloads and the **Phone logo (optional)** field appears.
3. Optional: under **Phone logo (optional)**, choose a version of the logo that reads well on the coloured bar, for example a white one. If you leave it empty, the main logo is used.
4. Select **Publish**.

The **Phone logo (optional)** field only shows while **Show the logo on phones** is ticked, and only after the preview has reloaded. On phones the logo is shown at most 33 pixels high. If both images are empty, the site title stays. To preview the phone layout, use the phone button at the bottom of the Customizer panel.

## Add a banner to the header

A banner is an image next to your logo, for example a promotion. It shows on large screens only, never on phones.

1. Go to **Appearance > Customize > Buddy Classic > Header**.
2. Tick **Show a banner in the header**. The preview reloads and the banner fields appear.
3. Under **Banner image**, choose the image. An image up to 90 pixels high is shown at full size. A taller image is scaled down.
4. Optional: under **Banner link**, enter where the banner leads. Leave it empty for an image without a link.
5. Under **Banner text for screen readers**, describe what the banner says, or where it leads, for visitors who cannot see it.
6. Select **Publish**.

The banner only appears when the box is ticked and an image is chosen. If the banner has a link and you leave the text empty, the site title is used as the text. The banner sits on the right-hand side of the header, to the right of the logo. If you set the Toolbar to **Float right**, the banner moves to its own row under the Toolbar for anyone who sees the Toolbar. See [Toolbar and menus](toolbar-and-menus.md).

## Add a sign-up button

The sign-up button invites new visitors to register. It is off by default.

1. In the **Header** section, tick **Show a sign-up button**. The preview reloads and the button fields appear.
2. Optional: under **Button text**, type the label. If you leave it empty, the button says `Create Your Account`.
3. Optional: under **Button link**, enter an address. Leave it empty to use the registration page.
4. Select **Publish**.

Who sees the button:

- Only visitors who are not logged in see it.
- It shows only while registration is open. On a single site, that is the **Anyone can register** box under **Settings > General**.
- In the Customizer preview it is always shown when ticked, so you can see it while you are logged in.

Where it appears:

- On large screens with a full-width navigation bar, it sits at the right end of the bar. In the Default style it is a white button. In the Classic (3.0) style it is a light grey button.
- When the navigation bar is as wide as the page, it is a separate button next to the bar, as tall as the bar, with the corners you chose.
- On phones, it is a full-width bar under the header.

![The Header section of the Customizer with the banner and sign-up button options ticked and their fields showing](images/customizer-header.png)

## Navigation bar width and corners

These two settings are in the **Style** section, because they belong to the look of the whole theme. They apply to screens wider than 720 pixels. On screens 720 pixels wide and narrower, the phone menu is used.

| Setting | What it does | Default |
| --- | --- | --- |
| **Navigation bar width** | **Full width** stretches the bar across the page. **Same width as the page** makes it as wide as the page content. | **Full width** |
| **Navigation bar corners** | Rounds the corners of the bar. It is also used for the sign-up button next to the bar. A full-width bar keeps square corners. | **Rounded (theme default)** |

**Navigation bar corners** only shows when the width is **Same width as the page**. It appears as soon as you change the width. The choices are **Rounded (theme default)**, which is 3 pixels in both styles, **Square**, and **2 pixels** to **20 pixels** (2, 4, 6, 8, 10, 12, 16 or 20). Both settings update the preview straight away.

## The login screen

The login screen uses the same logo. If you set a logo, the login screen shows it in place of the WordPress logo. The logo is shown at its own size, but never wider than 320 pixels, on a white page. Without a logo, the login screen keeps WordPress's own look. In both cases the logo at the top links to your home page.

## Related

- [Choosing a style](styles.md)
- [Colours and fonts](colours-and-fonts.md)
- [Toolbar and menus](toolbar-and-menus.md)
