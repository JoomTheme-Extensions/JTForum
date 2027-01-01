# Private page and logout checks

Use two isolated browser contexts on staging. Enable private messages, member profiles and the core Joomla login module with its default return destination. Allow the configured messaging interval between tests.

1. Sign in as an administrator on the frontend. Send a unique message to a registered member. Check the sender stays signed in and the recipient sees the same message in the other context.
2. From the conversation use the Joomla module to log out. Expect the forum home with the Joomla logout confirmation and no 403. Visit the former conversation, inbox, member center and favorites URLs while signed out. Check no member content appears.
3. From the recipient's conversation use JT Forum Sign out. Verify the guest forum home.
4. In a new session open the forum in two tabs. Log out in one and click Sign out in the stale tab. With JavaScript enabled the stale page should go to the public home without a second POST or token warning.
5. Repeat, signing in as another member in the first tab before clicking Sign out in the stale tab. Confirm the second member is still signed in and no earlier conversation is displayed.

RC1 checks
- Repeat with hub_menu disabled, using the Joomla login module. Sign back into the same account in tab A before submitting the stale form in B. The new session must survive.
- In Dashboard options choose 20 recent topics and use a category with at least 20 accessible topics. Verify keyboard scrolling and disclosure at desktop and mobile widths. View all topics must remain available when closed.
