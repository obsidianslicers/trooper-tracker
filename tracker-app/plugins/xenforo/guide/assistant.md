<!--
Notes for the Ask plugin, read while this plugin is enabled. Format: see
plugins/assistant/README.md ("Notes from other plugins").
-->

## xenforo_forum_alerts
route: account.push-notifications
label: Notifications
who: member

When the garrison turns on "Forum alerts in the bell", the bell at the top of every page also
counts the trooper's unread forum alerts (replies, likes, mentions, quotes) and lists the newest
few under "Forum alerts", with "See all forum alerts" opening the forum's alerts page. It needs a
linked forum account. The count can lag the forum by a couple of minutes, and
it clears once the alerts are opened on the forum.
