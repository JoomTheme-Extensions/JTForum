# JT Forum for Joomla 6

[Download 1.5.1](https://github.com/JoomTheme-Extensions/JTForum/releases/download/v1.5.1/pkg_jtforum-1.5.1.zip) · [Project website](https://joomtheme-extensions.github.io/JTForum/) · [View demo](https://joomtheme-extensions.github.io/JTForum/#screenshots) · [Release notes](https://github.com/JoomTheme-Extensions/JTForum/releases/tag/v1.5.1)

JT Forum adds discussion boards and community support to an existing Joomla site. Members sign in with their Joomla accounts, ask questions and mark helpful replies as solutions. Administrators manage categories, permissions and moderation from Joomla.

[![JT Forum home page in the Ocean theme](docs/assets/jtforum-homepage-ocean.jpg)](https://joomtheme-extensions.github.io/JTForum/#screenshots)

## What you can do

- **Run a support forum.** Label questions, bugs and suggestions. Collect Joomla and PHP versions, hosting details and a website URL with a topic.
- **Follow discussions.** Save posts, subscribe to topics and see replies, mentions and likes in the notification bell.
- **Manage member privacy.** Active member visibility is opt-in by default. Administrators can enable private messaging, and members can block unwanted conversations.
- **Moderate from Joomla.** Review reports, approve submissions, pin topics and lock discussions.
- **Customize the layout.** Choose an accent color, enable dark mode and adjust navigation. The project link in the footer is on by default and can be disabled in **Options → Appearance**.

| Topic details | Member center | Administrator dashboard |
| --- | --- | --- |
| [![Technical details](docs/assets/jtforum-user-topic-message-technical-details.jpg)](docs/assets/jtforum-user-topic-message-technical-details.jpg) | [![Member center](docs/assets/jtforum-user-member-center.jpg)](docs/assets/jtforum-user-member-center.jpg) | [![Forum dashboard](docs/assets/jtforum-dashboard.jpg)](docs/assets/jtforum-dashboard.jpg) |

[Browse all 21 screenshots](https://joomtheme-extensions.github.io/JTForum/#screenshots)

## Install

Requires **Joomla 6.2.2 or later in the 6.x series** and **PHP 8.3+**. English and Turkish are included. Avatar processing requires GD with JPEG support. Static WebP uploads require WebP decoding. Optional ZIP uploads require ZipArchive.

1. Download [pkg_jtforum-1.5.1.zip](https://github.com/JoomTheme-Extensions/JTForum/releases/download/v1.5.1/pkg_jtforum-1.5.1.zip) from the release assets. GitHub’s source archives are for development.
2. Upload the unopened package under **System → Install → Extensions**.
3. Open **Components → JT Forum**, create categories and add a forum menu item.
4. Check category access as a guest and as a member before opening the forum.

Private attachments need a writable directory outside the web root on a local POSIX filesystem. For scheduled CLI tasks, set `JTFORUM_DOCUMENT_ROOT` to the absolute web server document root and grant the task access to the same files.

## Upgrade or reinstall

**Back up your database, site files and private attachment directory first.** For upgrades, install the new ZIP over your existing version and clear the cache. Leave uninstall protection enabled.

Version 1.5.1 adds three choices under **Options → Uninstall protection**.

| Action | Effect |
| --- | --- |
| Block uninstall | Stops removal by default. |
| Uninstall and keep forum data | Retains forum tables, category relationships, permissions and component settings for a same-site reinstall. |
| Uninstall and permanently delete forum data | Removes forum tables and categories. Check private files separately because they may remain on disk. |

After a retained uninstall, reinstall the same package on the same site with the same path and database prefix. Verify access permissions and plugin settings, then rebuild the Smart Search index. Uninstall protection returns to **Block uninstall**.

## Build and test

From the repository root, run `python3 scripts/build.py` with Python 3.9 or later. The script builds the component and five integration plugins, assembles the Joomla installer in `dist/` and updates the package checksum in the corresponding feed.

Use a staging site for the [reinstallation checklist](tests/reinstall-151.md). Test Smart Search, Privacy, Content, User and Task integrations before deploying. Report reproducible issues in the [issue tracker](https://github.com/JoomTheme-Extensions/JTForum/issues).

[Update feed](updates/update.xml) · [Changelog](updates/changelog.xml) · [Package license, GPL v2 or later](pkg_jtforum/LICENSE)
