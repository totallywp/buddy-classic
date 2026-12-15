# Default avatars

This page is for site owners. It explains how to choose the picture shown for members and groups that have not uploaded one.

Uploaded pictures are never replaced. Only members and groups without their own picture are affected.

## Choose the pictures

1. Go to **Appearance > Customize > Buddy Classic > Default Avatars**.
2. Under **Members**, choose one of the three options.
3. Under **Groups**, choose one of the three options.
4. If you chose **Custom picture**, wait for the preview to reload. Under **Custom member avatar** or **Custom group avatar**, select **Select image** and choose your image.
5. Select **Publish**.

The preview reloads after each change. Open the members directory in the preview to see the result.

![The Default Avatars section of the Customizer, with the members directory in the preview](images/customizer-avatars.png)

## Members

| Choice | What members without a picture show |
| --- | --- |
| **BuddyPress default (Gravatar, or its "mystery person")** | BuddyPress's own behaviour. This is the default. |
| **Buddy Classic silhouette** | The silhouette that comes with the theme. |
| **Custom picture** | Your own image. |

With **Buddy Classic silhouette** or **Custom picture**, BuddyPress stops looking up Gravatar for members. A member who has only a Gravatar then shows your chosen picture too.

The **Custom member avatar** field shows only when **Custom picture** is chosen. Use a square picture, at least 150 by 150 pixels. If you choose **Custom picture** but do not choose an image, BuddyPress's default is used.

## Groups

| Choice | What groups without a picture show |
| --- | --- |
| **Buddy Classic globe** | The globe picture that comes with the theme. This is the default. |
| **BuddyPress default** | BuddyPress's own default group picture. |
| **Custom picture** | Your own image. |

The **Custom group avatar** field shows only when **Custom picture** is chosen. Use a square picture, at least 150 by 150 pixels. With no image chosen, BuddyPress's default is used.

## When the section is missing

The **Default Avatars** section only shows while BuddyPress is active. If you cannot see it, check that BuddyPress is turned on under **Plugins**.

## Blog comments

The theme also adds **Buddy Classic silhouette** to the **Default Avatar** list under **Settings > Discussion**. That list sets the picture for blog comment authors who have no Gravatar. Gravatar fetches the picture from your site, so this choice only works on a site that can be reached from the internet. On a site that is only on your own computer, it does not show.

## Related

- [Choosing a style](styles.md)
- [BuddyPress pages with Buddy Classic](buddypress.md)
- [Switching from BuddyBoss 3.x or 4.x](switching-from-buddyboss.md)
