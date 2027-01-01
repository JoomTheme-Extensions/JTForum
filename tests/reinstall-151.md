# 1.5.1 Stable demo checklist

Use an isolated Joomla 6.2.2 or later 6.x clone. Verify a backup of the database, site files and private attachment directory. Do not change the site path or database prefix. Keep the site offline during the test.

1. Install the package over 1.5.0. Check the default under Options → Uninstall protection, even if the former deletion switch was enabled. Block uninstall must stop package removal.
2. Create a parent category and a restricted child. Record IDs, permissions and menu alias. Add a topic, an accepted reply, an attachment and a private message. Check that a guest cannot see the restricted content.
3. Verify the default footer link and toggle it off and on in Appearance. Confirm the link opens a new tab. Set Uninstall and keep forum data and save.
4. Remove JT Forum Package, then reinstall the same Stable ZIP on the same site. Do not install 1.5.0 while data is parked. Do not delete retained categories or assets.
5. Verify all IDs, permissions, guest restrictions, post content, downloaded file, profiles, private messages, settings and menu link. Removal should be blocked again. Review integration plugins, which are enabled on fresh install. Rebuild the Smart Search index.
6. Repeat on both MySQL and PostgreSQL. Only on a disposable copy, test permanent deletion and confirm that all forum tables are gone. Check private files separately.
