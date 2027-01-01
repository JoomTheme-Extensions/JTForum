# Beta 6 regression checks

- Build twice. Confirm updates/update.xml stays on stable and updates/beta.xml matches the beta archive and SHA-256.
- Install fresh and update from Beta 5. Replay the MySQL SQL files on a disposable MariaDB fixture twice, then run the installer schema checks twice. Verify one category FK and one user_id=0 limits row.
- Render a discussion and a solved question with Q&A enabled. Verify datePublished on the topic and accepted answer is an ISO 8601 string matching each respective creation time.
- Run tests/logout.md. With hub_menu disabled use Joomla's login module in two tabs, log out and log back in as the same user. Submitting the stale form must preserve the new session.
