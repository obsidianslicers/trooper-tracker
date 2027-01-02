# XenForo plugin

Connects TroopTracker to a [XenForo](https://xenforo.com) forum: forum login, forum users kept in
step with troopers, a forum thread for each event with its replies on the event page, forum
notifications, forum groups on permission requests, and forum upgrades counted as donations.
Enable it if your club runs a XenForo forum. Core code no longer refers to XenForo; with the
plugin off the site runs without it (email and Google login, no forum features).

The plugin is off until a System Owner enables it (**Command Staff > Plugins**, or
`php artisan plugins:enable xenforo`). See
[docs/PLUGINS.md](../../../docs/PLUGINS.md#the-xenforo-plugin) for how it moved out of core, and
[docs/XENFORO_OAUTH.md](../../../docs/XENFORO_OAUTH.md) for the full forum-side setup.

## Configuration

### On the forum

- Install the TroopTracker XenForo add-on
  ([obsidianslicers/troop-tracker-xenforo-addons](https://github.com/obsidianslicers/troop-tracker-xenforo-addons),
  XenForo 2.2+). The upgrade stats and user groups API features rely on it. For the forum's
  Tracker tab (1.3.0 or newer), set **Tracker URL** under Options > Troop Tracker and turn on
  **Show Tracker tab**. On 1.3.0 or newer, with the forum's **Tracker read key** and this
  plugin's **Forum read key** both set, event threads start with the live event box
  (`[TROOPTRACKER=id]`), which shows spots and the roster as they change. The post then leaves out
  its roster and guest tables, and a sign-up no longer rewrites it. The tracker asks the forum at
  most once an hour.
- Create an OAuth client (for login) and a super user API key (for everything else).
- For reply and mention notifications, add a webhook to `{APP_URL}/webhooks/xenforo`, content type
  `application/json`, event **Post > Insert**, with the same secret as the plugin's
  **Webhook secret**.
- Custom user fields `trackerid`, `tkid`, `fullname` and `organizations`, which the user sync
  fills in.

### On the plugin's settings page

Each setting falls back to its `.env` value until it is saved. Enabling the plugin copies the
`.env` values onto the settings page (skipping anything already saved), so the `.env` lines can be
removed afterwards.

| Setting | Type | Fallback |
|---------|------|----------|
| **Forum URL** (`base_url`) | url | `XENFORO_BASE_URL` |
| **Forum name** (`name`), shown on the login button | text | `XENFORO_NAME` |
| **API key** (`api_key`), a super user key | secret | `XENFORO_API_KEY` |
| **API user ID** (`api_user`), the user the API acts as | text | `XENFORO_API_USER` |
| **OAuth client ID** (`client_id`) | text | `XENFORO_CLIENT_ID` |
| **OAuth client secret** (`client_secret`) | secret | `XENFORO_CLIENT_SECRET` |
| **OAuth redirect URL** (`redirect`) | url | `XENFORO_REDIRECT_URI` |
| **Webhook secret** (`webhook_secret`) | secret | `XENFORO_WEBHOOK_SECRET` |
| **Forum read key** (`forum_key`), shared with the add-on's **Tracker API key** | secret | `XENFORO_FORUM_KEY` |
| **Use thread prefixes** (`use_prefixes`) | on / off, off by default | `XENFORO_USE_PREFIXES` |
| **Thread prefixes: Open, Full, Cancelled, Completed** (`prefix_open`, `prefix_full`, `prefix_cancelled`, `prefix_completed`) | text (a thread prefix ID) | `XENFORO_PREFIX_OPEN`, `_FULL`, `_CANCELLED`, `_COMPLETED` |
| **Require a linked forum account** (`require_xenforo`) | boolean | `TRACKER_REQUIRE_XENFORO` |

The OAuth endpoint paths can be changed with `XENFORO_AUTHORIZE_PATH`, `XENFORO_TOKEN_PATH` and
`XENFORO_ME_PATH` (defaults are the XenForo 2.3 paths).

### On TroopTracker

- Each organization's edit page has forum fields: event forum, archive forum, and the active,
  reserve and retired user groups.
- Each event type's Update page has a Forum section (event forum and archive forum), which wins
  over the hosting organization's forum of the same kind.

## What it adds

**Login and accounts**

- XenForo login (login provider `xenforo` and its Socialite driver), with a ban check at sign-in
  and the trooper's email kept in step with the forum.
- `/account/xenforo` and `/account/xenforo/required`, where troopers link their forum account.
- Two web middleware: while **Require a linked forum account** is on, unlinked troopers are sent
  to the link page (and the forum becomes the only way to sign in); banned forum users are logged
  out.
- A Forum link in the navbar (`navbar.member-links` slot).
- `GET /go?to=/events`, where the forum's Tracker tab (add-on 1.3.0 or newer) points. A signed-in
  trooper goes straight to the page in `to`; anyone else signs in with the forum first and then
  lands on it. Only paths on this site are followed; anything else goes to the home page.

**User sync**

- `php artisan xenforo:sync-users [--chunk=100]`, scheduled hourly, and
  `php artisan xenforo:sync-user {trooper} [--dry-run]` for one trooper. They set each linked
  forum user's custom fields and the secondary user groups managed through the organizations'
  forum settings. Pending and denied troopers are skipped.

**Event threads**

- A thread is opened when an event is posted (unless **Create XenForo Thread** is No on the event
  form), kept up to date when the event or its roster changes, moved to the archive forum when
  the event closes, and deleted with the event. Titles start with the event date
  (`2026/03/14 Sat - Hospital Visit`) so a forum sorted by title lists events in date order.
- On the event page: Forum Comments, a reply box (`POST /events/forum-reply/{event}`), forum
  attachments (`GET /events/forum-attachments/{id}`, signed), a View Forum Post button, and forum
  smilies in the comments editor. Replies post as the trooper's own forum account, so a trooper who
  hasn't linked one sees a "Link your forum account to reply" link instead of the reply box.
- Watching an event also watches its forum thread.

**Thread prefixes**

An event thread gets a prefix when it is created and each time it is brought up to date: Open,
Full (every shift's trooper spots are taken), Cancelled, or Completed (closed). A status or
trooper limit change updates it, and so does each sign-up.

With the forum add-on 1.3.1 or newer there is nothing to set up: saving the plugin settings, or
an organization's or event type's event forum, asks the add-on for its four prefixes, which it
makes and allows in every event forum. A prefix deleted on the forum comes back the next time
the settings are saved; `php artisan xenforo:sync-thread-prefixes` does the same by hand. A prefix ID saved in the Thread prefix settings wins over the add-on's (it
must be allowed in the event forums, XenForo: Forums > Thread prefixes). Whenever the prefixes in
use change, upcoming event threads are relabelled once (title and prefix only; posts aren't
touched). With an older add-on and no settings, thread prefixes are left as they are.

All of this needs **Use thread prefixes** (`use_prefixes`; `XENFORO_USE_PREFIXES` until the
setting is saved), which is off until switched on, so a forum gets no prefixes it didn't ask for.
A tracker that already had prefix IDs set up keeps them on: the upgrade saves the switch as on
when prefix IDs are saved or in `XENFORO_PREFIX_*`, and until the switch is chosen those IDs
still count. If the forum can't be reached or refuses a thread, the sync is retried (3 tries)
and logged, and the threads are relabelled again on the next sync. The add-on's prefix IDs are
cached per forum URL, so pointing the plugin at another forum asks that forum for its own. Turned off again, the tracker
stops setting prefixes and stops asking the add-on for them; prefixes already on threads stay
until someone edits the thread.

**Notifications**

- `POST /webhooks/xenforo` receives new forum posts (checked against the `xf-webhook-secret`
  header) and queues notifications to the event's watchers. A post in any thread that mentions
  a member (`[USER=id]`) also tells that member's linked trooper, by push and in the bell (not
  email, and not the bell when **Forum alerts in the bell** is on). An event's watchers aren't
  told twice about a post in its thread.
- Three notification preference categories: **Event Forum Post** (`event_forum_post`),
  **Forum Mention** (`forum_mention`) and **Forum Post Command Staff**
  (`forum_post_command_staff`, command staff only).

**Forum read API (for add-on 1.3.0 or newer)**

Read-only JSON the forum add-on uses for its event boxes, trooper cards and upcoming troops widget.
Every request needs the `X-Tracker-Key` header set to the **Forum read key**; with no key saved,
the routes answer 404. Limited to 240 requests a minute.

| Route | Returns |
|-------|---------|
| `GET /plugins/xenforo/forum-api/events/{event}?trackerid=` | The event's name, venue, status, date, tracker path, and each shift's time, spots left, stand-by count and roster (troopers and guests, as in the thread's roster); with `trackerid`, whether that trooper is going and on which shift (drafts 404) |
| `GET /plugins/xenforo/forum-api/threads/{thread_id}?trackerid=` | The same, for the event linked to that forum thread (404 when none is) |
| `GET /plugins/xenforo/forum-api/events?limit=5` | The next open events (up to 10), soonest first, in the same shape without rosters |
| `GET /plugins/xenforo/forum-api/next-troop?trackerid=` | The soonest shift that trooper is going to or tentative for (event name, shift start, tracker path), or `null` |
| `GET /plugins/xenforo/forum-api/troopers?ids=1,2` | Troop count and service record path per trooper, keyed by id. Minors and troopers who aren't active are left out |
| `GET /plugins/xenforo/forum-api/trooper-themes?ids=1,2` | Each trooper's tracker theme, keyed by id (up to 500 ids), so the forum's Build can match members' styles |
| `GET /plugins/xenforo/forum-api/themes` | Each tracker theme's colours and heading font, read from `resources/css/theme.css`, for the add-on's matching forum styles |

A trooper's theme follows them both ways: picking a theme on the tracker puts their linked forum account on the matching Troop Tracker style (through `POST api/trooper-api/trooper-style` on the forum), and picking one of those styles on the forum sets their tracker theme (the add-on posts `trackerid` and `theme` to `/webhooks/xenforo/trooper-theme` with the Forum read key). Other forum styles leave the tracker alone.

**Permission requests and service records**

- Forum groups to add or remove on the Request Permissions page.
- Forum upgrades as a donation source (donation months, total donated, donor milestones, the
  active donor badge and the support goal's monthly total), plus forum group banners, a Forum
  Profile button and an upgrade history table on the service record.

**Forum boards (Command Staff).** A dashboard card opens `/plugins/xenforo/admin/forum-boards`
(System Owners and Staff Officers). It reads every event forum set on an organization or event
type and lists the threads that belong in the archive: ones no event links to, and ones whose event
is closed or cancelled (sticky threads are left out). **Move checked threads to the archive** moves
them to that forum's archive forum. Only threads that still qualify move, so an open event's
thread stays put whatever is posted.

**Admin routes.** `POST /plugins/xenforo/admin/event-types/{event_type}/forum` saves an event
type's forums; `GET /plugins/xenforo/admin/forum-boards` and `POST .../forum-boards/archive` are the
Forum boards page.

**Other console command.** `php artisan xenforo:import-env [--force]` copies the `.env` values
onto the settings page again (`--force` replaces saved settings).

**System Check rows.** "XenForo API" passes when a forum URL and API key are set. "XenForo add-on
1.3.0 or newer" asks the forum for its add-on version and warns when it is older or can't be read.

**Tables**

| Table | Holds |
|-------|-------|
| `tt_xenforo_event_threads` | Each event's thread and post IDs, and whether to create a thread |
| `tt_xenforo_organization_forums` | Each organization's forums and user groups |
| `tt_event_type_xenforo_forums` | Each event type's forums |
| `tt_xenforo_permission_request_groups` | Forum groups requested on a permission request |

Enabling copies any values left in the old core columns (`tt_events.thread_id`, `post_id`,
`create_forum_thread`, the organization forum columns and the permission request forum group
columns).

**Seeders**

```bash
php artisan db:seed --class="TroopTracker\Plugins\Xenforo\Database\Seeders\FloridaGarrisonForumSeeder"
php artisan db:seed --class="TroopTracker\Plugins\Xenforo\Database\Seeders\XenforoTestThreadSeeder"
```

`FloridaGarrisonForumSeeder` stores the Florida Garrison forum settings;
`XenforoTestThreadSeeder` posts a test thread.

## Limitations

- One forum per site.
- Reply notifications need the queue worker running, and only reach events that have a thread.
  A poster without a linked forum account can't be recognised, so they are notified of their
  own reply.
- **Require a linked forum account** only applies while the plugin is enabled.

## Tests

From `tracker-app`:

```bash
php artisan test plugins/xenforo/tests
```
