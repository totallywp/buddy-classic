# Updating Buddy Classic

This page explains how new versions of Buddy Classic reach your site and how to install them.

Updates come from the theme's GitHub releases, not from WordPress.org. They appear in the same places as any other theme update, and you install them in the same way.

## Where updates show

WordPress checks for new versions twice a day. When a newer release exists, it appears:

- under **Dashboard > Updates**;
- on **Appearance > Themes**, on the theme's card;
- in the **Updates** card on **Appearance > Buddy Classic**.

You can update from **Appearance > Themes** or **Dashboard > Updates**, one theme at a time or together with other themes. Updates are only checked while Buddy Classic, or a child theme of it, is the active theme.

The theme only offers stable releases. Pre-releases are ignored.

## Check for updates now

The **Updates** card on **Appearance > Buddy Classic** is visible to users who may update themes. It shows:

- a status;
- the **Installed version**, the **Latest release** when known, and **Last checked**;
- a footer line: "Updates come from github.com/totallywp/buddy-classic. WordPress checks twice a day and lists new versions under Dashboard > Updates."

The status is one of these:

| Status | What it means |
| --- | --- |
| **Update available:** and the version, for example **Update available: 1.4.0** | A newer release exists. Select **Go to Updates**. |
| **Up to date** | You have the latest release. |
| **Not checked yet** | No check has found a release yet, for example just after installing the theme. Once a check has found one, the card keeps showing it and when it was checked until the next check. |
| **Could not check for updates** | The check failed. The card shows the reason. See [If the check fails](#if-the-check-fails). |
| **Version** and the number, then **cannot be installed**, for example **Version 1.4.0 cannot be installed** | The newest release needs a newer WordPress or PHP than your site has. |
| **Version-control checkout** | Your copy was installed from version control, for example with git. See [A copy installed with git](#a-copy-installed-with-git). |

To look for a new release straight away:

1. Go to **Appearance > Buddy Classic**.
2. In the **Updates** card, select **Check for updates now**.
3. Read the message at the top of the page. It is one of these:
   - "Buddy Classic is up to date (version 1.3.0)."
   - "Buddy Classic 1.4.0 is available (you have 1.3.0)." with a **Go to Updates** link.
   - "Buddy Classic could not check for updates." followed by the reason.
   - "Buddy Classic: this copy is a version-control checkout, so updates are not offered. Update it with git."

**Check for updates now** asks GitHub at once, and also makes WordPress look for theme updates again.

## Install an update

From **Dashboard > Updates**:

1. Go to **Dashboard > Updates**.
2. Under **Themes**, tick **Buddy Classic**.
3. Select **Update Themes**.
4. Wait for WordPress to finish.

From **Appearance > Themes**, select **Update now** on the Buddy Classic card. To read the changelog first, select **View version 1.4.0 details** (with the new version number) in the theme's details.

## Automatic updates

When WordPress allows automatic theme updates on your site, the **Updates** card has an **Automatic updates** part.

- When it says **On**, new releases install automatically in the background. Select **Turn off** to stop this.
- When it says **Off**, you install new releases yourself from **Dashboard > Updates**. Select **Turn on** to let them install automatically.

This is the same switch as **Enable auto-updates** and **Disable auto-updates** for the theme on **Appearance > Themes**.

## If the check fails

When the card says **Could not check for updates**, it shows one of these reasons:

- an error from your server's connection to GitHub;
- "No published release with update information found on GitHub yet.";
- "GitHub answered with HTTP" and a number;
- "The latest release has no valid update information.";
- "The latest release" and its name, then "is not a stable version."

Your site needs to reach github.com. Ask your host whether outgoing connections are blocked. The theme keeps a failed answer for one hour. After that, the next update check asks GitHub again. **Check for updates now** asks at once.

## A release your site cannot run

When a release needs a newer WordPress or PHP than your site has, neither the update screens nor automatic updates install it. The card shows **Version 1.4.0 cannot be installed** (with the release's number) and a line such as "This release needs WordPress 7.0 and PHP 8.1 or newer, so it will not be installed here." with the release's versions. The release details window says "This release does not work with the WordPress or PHP version of this site, so it will not be installed."

Upgrade WordPress or PHP, then check again. See [Requirements for Buddy Classic](requirements.md).

## A copy installed with git

If the theme folder came from version control, for example a git clone, WordPress never offers updates for it. The card says **Version-control checkout** and "Updates are not offered for a git checkout. Update it with git." Update such a copy with git, or replace it with the release zip.

## Update by hand

Use this when an automatic update fails with "The update package does not contain the Buddy Classic theme." or "Could not prepare the Buddy Classic update folder."

1. Download `buddy-classic.zip` from the [releases page](https://github.com/totallywp/buddy-classic/releases).
2. Go to **Appearance > Themes** and select **Add Theme**.
3. Select **Upload Theme**.
4. Choose the zip and select **Install Now**.
5. WordPress says the theme is already installed. Select **Replace installed with uploaded**.

## What an update changes

Your settings are saved in your site's database, not in the theme folder, so an update does not reset them. A child theme lives in its own folder and an update does not touch it.

Buddy Classic copies BuddyBoss settings again after an update only when the new version needs it. If settings from a BuddyBoss theme did not come across, see [Switching from BuddyBoss 3.x or 4.x](switching-from-buddyboss.md).

CommunityKit has its own updates, with the same screens. See the [CommunityKit update guide](https://github.com/totallywp/communitykit-for-buddypress/blob/main/docs/user-guide/updates.md).

## Related

- [Installing Buddy Classic](installation.md)
- [Child themes](child-themes.md)
- [Troubleshooting Buddy Classic](troubleshooting.md)
