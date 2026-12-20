# Slides and the homepage slideshow

This page is for site owners. It shows how to make slides, where the slideshow appears and how to switch it off.

A slide is a title, a line of text, a button and a picture. The slideshow plays the published slides one after another. Slides are part of Buddy Classic and are on from the start. You need no plugin for them.

> **Note:** Until Buddy Classic 1.4.0 the slides came from the plugin Buddy Extras. If your site has a Buddy Extras that still has Slides, the plugin keeps running them, with its own switch. See [With an older Buddy Extras](#with-an-older-buddy-extras).

## Add a slide

1. In the admin menu, open **Slides** and select **Add New Slide**.
2. Type a title.
3. Under **Secondary Text**, fill in **What should the text below the title say?**
4. Under **"Learn More" button**, fill in **What should the button say?**
5. Under the same box, fill in **Enter the URL for the button.**
6. In the **Featured image** box, select **Set featured image** and choose or upload the picture (see below).
7. Select **Publish**.

The slide has no editor for body text. The text shows only when it is filled in. The button shows only when both its text and its address are filled in, and it opens in a new tab.

![The edit screen of a slide with its title, text and button fields and a featured image](images/slide-editor.png)

### The image

The **Slide Dimensions** box on the edit screen says to upload the image as the Featured Image, at least 1040 px wide and 400 px high: "Larger images are cropped to fit; smaller ones are stretched."

> **Note:** The cropped copy is made when the picture is uploaded while the slideshow is on. A picture uploaded before that is shown whole, not cropped to 1040 by 400. Upload it again if it does not fit.

### See all slides

**Slides** in the admin menu lists your slides. You can also open the list with the **Manage the slides** button on **Appearance > Buddy Classic**.

![The Slides list with three slides](images/slides-list.png)

## The order of the slides

The slideshow shows published slides only, newest first, up to 50. There is no order field. To move a slide forward, give it a newer publish date. To move it back, give it an older one. You can change the date on the slide's edit screen or with **Quick Edit** in the list.

## Where the slideshow shows

The slideshow appears at the top of the front page, above the content and the Homepage sidebars. It also appears at the top of any page that uses the **Front Page Template**. You do nothing more.

![The homepage slideshow with a slide title over a picture](images/slideshow.png)

To show it on another page, add the shortcode `[buddy_classic_slides]`, for example in a Shortcode block. The shortcode has no options. Pages made with the shortcodes of Buddy Extras, `[buddy_extras_slides]` and `[bc_extras_slides]`, keep their slideshow.

A page shows one slideshow. A second shortcode on the same page, or the shortcode on the front page, prints nothing.

## How the slideshow behaves

- It starts by itself, fading from one slide to the next about every six seconds, and loops.
- A row of timer bars shows the time left on each slide. Select a bar to jump to that slide.
- Arrows appear at the sides while the pointer is over the slideshow.
- With one slide, there are no arrows or bars, and no autoplay.
- On narrow screens only the picture and the title show.

Nothing shows when the slideshow is off or no slide is published.

## Change its colours and font

- **Slide titles** under **Colors: Text** sets the colour of the slide title and the text under it.
- **Slide titles** under **Typography** sets the font of the slide title.
- **Icons and indicators** under **Colors: Layout** also colours the timer bars and the slide's button.

Both **Slide titles** settings appear in the Customizer only while the slideshow is on. See [Colours and fonts](colours-and-fonts.md).

## Switch the slideshow off

1. Go to **Appearance > Customize > Buddy Classic > Slideshow**.
2. Untick **Use slides**.
3. Select **Publish**.

There is then no slideshow and no **Slides** menu. Your slides are kept and show again when you switch it on. The switch is for the whole site: it stays as you set it when you change to a child theme or back. To remove a slide for good, delete it under **Slides**. The theme never deletes slides, also not when you switch to another theme or delete Buddy Classic.

## With an older Buddy Extras

Buddy Extras had the slides before Buddy Classic 1.4.0. While a version that has them is active, the plugin runs them and the theme only shows them:

- The switch is **Slides** under **Settings > Buddy Extras > Features**, and the Customizer has no **Slideshow** section.
- The shortcode is `[buddy_extras_slides]`.

When you update Buddy Extras to a version without Slides, or switch the plugin off, Buddy Classic takes over by itself. You see the same slides in the same place, and the slideshow stays off if you had switched it off in the plugin.

> **Warning:** Before you delete a Buddy Extras that has Slides, open **Settings > Buddy Extras** and make sure **Delete the slides and these settings when the plugin is deleted** is not ticked. With it ticked, deleting the plugin also deletes your slides. The setting is off unless you ticked it, and switching the plugin off deletes nothing.

## Related

- [Widget areas and page templates](widget-areas-and-page-templates.md)
- [Colours and fonts](colours-and-fonts.md)
- [Walls, likes and photos](wall-likes-photos-slideshow.md)
- [Troubleshooting Buddy Classic](troubleshooting.md)
