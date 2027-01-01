# Florida Garrison Setup Guide

This guide covers the Florida Garrison-specific setup steps for a new Troop Tracker instance, including:

- seeding the Florida Garrison organization structure
- creating the public image link
- transferring legacy uploaded event images into the new tracker
- uploading squad photos and organization logos

Use this document when standing up a fresh Florida Garrison environment or when migrating from the older tracker.

---

## 1. Prerequisites

Run all Laravel commands from `tracker-app/`.

Minimum setup before Florida-specific work:

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
```

Recommended `.env` values for Florida Garrison:

- `APP_NAME="501st Florida Garrison"`
- `TRACKER_CALENDAR_TIMEZONE=America/New_York`
- `APP_URL` set to the real deployment URL
- `APP_DEBUG=false` in production
- `GOOGLE_MAPS_API_KEY` and `GOOGLE_MAPS_BROWSER_KEY` set to your Google keys (required for the map feature — see section 3)

If this is a production or shared environment, make sure the database, queue, mail, and OAuth settings are configured before launch.

---

## 2. Seed Florida Garrison Data

For a fresh Florida Garrison setup, seed the dedicated dataset:

```bash
php artisan db:seed --class=FloridaGarrisonSeeder
```

This seeds the core club structure and then adds Florida-specific regions and units such as:

- Florida Garrison
- Everglades Squad
- Makaze Squad
- Tampa Bay Squad
- Squad 7
- Parjai Squad

The seeder also runs `tracker:synchronize-organizations` at the end.

### Importing TT 1.0 data

Besides the club structure, `FloridaGarrisonSeeder` imports the legacy TT 1.0 tables (`troopers`,
`events`, `uploads`, ...) from the same database: troopers and their club memberships, costumes,
donations, awards, events with their rosters and comments, photos, friends and achievements.
Event comments keep their tables, line breaks and emphasis (BBCode is converted to Markdown), old
milestones are recorded without notifying anyone, and the legacy placeholder trooper's sign-ups
become named guests.

What is specific to a garrison lives in
`database/seeders/FloridaGarrison/Support/LegacyGarrison.php`, which defaults to Florida. Another
garrison importing its own TT 1.0 database calls `LegacyGarrison::use([...])` before seeding, with:

| Key | Meaning |
|---|---|
| `name` | The garrison's organization name |
| `squads` | Legacy squad metadata keyed by organization name (`legacy_id`, `logo`, `eventForum`, `userGroup`) |
| `placeholder_id` | The TT 1.0 trooper that stood in for guests; null when there was none |
| `command_staff_ids` | Legacy trooper ids of actual command staff; other TT 1.0 moderators import as event coordinators. Without it every moderator stays a moderator |
| `clubs_accepting_flag_alone` | Club permission columns (`p501`, `pMando`, ...) whose flag proves membership with no club id on file |
| `handlers_are_members` | Whether a handler flag makes a trooper a member (default true) |
| `visitor_squad` | The legacy squad value marking 501st members from other garrisons, who import as visitors |
| `place_remaining_members_in_club` | Whether members with no squad or region membership join the club itself (default false) |

If you prefer using the composer shortcut already defined in the app:

```bash
composer db:migrate-all
```

Use that only when you are intentionally rebuilding the database.

---

## 3. Configure Google Maps API Key

The map feature on event pages uses the Google Maps JavaScript API. Without a valid API key the map will not render.

### 3.1 Create or reuse a Google Cloud project

1. Go to [Google Cloud Console](https://console.cloud.google.com/).
2. Select an existing project or create a new one (e.g. `troop-tracker`).

### 3.2 Enable the required APIs

In the Google Cloud Console for your project, enable **all** of the following APIs:

- **Maps JavaScript API** — renders the interactive map on event pages
- **Geocoding API** — converts a street address to latitude/longitude coordinates

To enable each API:

1. Open **APIs & Services > Library**.
2. Search for the API name.
3. Click **Enable**.

### 3.3 Create two API keys

Use one key for the browser and one for the server, so a key copied from a page's source can't
be used to geocode on your bill.

1. Open **APIs & Services > Credentials**.
2. Click **+ Create Credentials > API key** twice, and name them `tracker-browser` and
   `tracker-server`.

### 3.4 Restrict the keys

`tracker-browser` (loads the map in members' browsers):

- **Application restrictions**: **Websites**, with your domain, e.g.
  `https://tracker.fl501st.com/*`.
- **API restrictions**: **Restrict key** to **Maps JavaScript API** only.

`tracker-server` (geocodes venue addresses when an event is saved):

- **Application restrictions**: **IP addresses**, with your server's public IP.
- **API restrictions**: **Restrict key** to **Geocoding API** only.

### 3.5 Set daily quotas

In **APIs & Services > Enabled APIs & services**, open each API's **Quotas** tab and set a
per-day cap well inside the free tier:

- **Geocoding API**: 25 requests per day. The tracker reuses the pin of any earlier event at the
  same address and stops itself at `TRACKER_GEOCODE_DAILY_LIMIT` (25 by default), so this is a
  second guard.
- **Maps JavaScript API**: 300 map loads per day.

Also set a **budget alert** under **Billing > Budgets & alerts**.

### 3.6 Add the keys to `.env`

```env
GOOGLE_MAPS_API_KEY=your_server_key_here
GOOGLE_MAPS_BROWSER_KEY=your_browser_key_here
```

`GOOGLE_MAPS_BROWSER_KEY` falls back to `GOOGLE_MAPS_API_KEY` when it isn't set, so an older
single-key setup keeps working. To throw away geocoding results outside your garrison, also set
`TRACKER_GEOCODE_BOUNDS` (see [ENVIRONMENT_VARIABLES.md](ENVIRONMENT_VARIABLES.md)).

After saving `.env`, clear the config cache if you are in production:

```bash
php artisan config:clear
```

The map will now render on event detail pages for events that have a valid address.

---

## 4. Create the Public Image Link

Troop Tracker stores new uploads on Laravel's `public` storage disk. The app needs the standard Laravel storage symlink so browsers can load uploaded files.

Run:

```bash
php artisan storage:link
```

This creates the public link for files stored under:

- `storage/app/public/...`

Without this step, new organization logos and new event uploads will save, but they will not render correctly in the browser.

---

## 5. Understand the Two Image Paths

There are two different image-handling patterns in this project.

### New Tracker Uploads

New uploads are stored on the Laravel public disk:

- organization images: `storage/app/public/uploads/organizations/...`
- event images: `storage/app/public/uploads/events/...`

### Legacy Event Upload Compatibility

Legacy event uploads can still work if the database stores only an old filename instead of a storage path.

When an `EventUpload` record contains a filename with no slash, the app serves it from:

- `public/images/uploads/<filename>`

This compatibility behavior applies to event uploads only.

Organization images do not have the same fallback behavior. Squad photos and logos should be re-uploaded through the admin UI or migrated into the new storage path format.

---

## 6. Transfer Old Uploaded Event Images

If you are migrating uploaded event photos from the old tracker, preserve the original filenames.

### Recommended Legacy Migration Path

1. Copy the old uploaded files into:

   `tracker-app/public/images/uploads/`

2. Import or migrate the event upload records so that:

   - `tt_event_uploads.image_path_lg = <legacy filename>`
   - `tt_event_uploads.image_path_sm = <legacy filename>`

3. Keep the original record IDs if you are using the existing Florida migration seeders and want database continuity.

4. Open several migrated events in the app and verify the gallery thumbnails load.

### If the Legacy `uploads` Table Still Exists

The existing Florida migration seeder already knows how to copy legacy upload metadata into `tt_event_uploads`:

```bash
php artisan db:seed --class=FloridaGarrisonSeeder
```

That seeder's event upload migration reads from the old `uploads` table and stores the legacy filename in both image-path columns.

### Important Notes

- This legacy path is for existing migrated photos.
- New event photos uploaded through Troop Tracker do not use `public/images/uploads/`.
- New event photos are stored under `storage/app/public/uploads/events/...` and require `php artisan storage:link`.

---

## 7. Upload New Event Photos in the New Tracker

Administrative event uploads are managed in the web UI.

Path in the UI:

- `Command Staff`
- `Events`
- open the event
- `Uploads`

On the uploads screen:

1. Drag images onto the upload zone, or click it to choose files.
2. The app stores the original image under `uploads/events/{event_id}/originals/`.
3. The app creates a WebP thumbnail (PNG if the server's GD has no WebP support) under `uploads/events/{event_id}/thumbnails/`.

Current limits for event uploads:

- formats: PNG, JPG, JPEG, WEBP
- max file size: 4 MB per image

Trooper uploads and admin uploads use the same storage pattern.

---

## 8. Upload Squad Photos and Organization Logos

In this codebase, squad photos are handled as organization images or logos.

That means you use the same flow for:

- Florida Garrison itself
- a squad such as Tampa Bay Squad
- any other region or unit

Path in the UI:

- `Command Staff`
- `Organizations`
- open the organization or squad
- click the current image

The image panel on the organization update page lets you click the current logo to replace it.

Current limits for organization image uploads:

- formats: PNG, JPG, JPEG, WEBP
- max file size: 2 MB

When uploaded, the app automatically creates:

- large image: `uploads/organizations/{organization_id}-128x128.png`
- small image: `uploads/organizations/{organization_id}-32x32.png`

These are stored on the `public` disk under `storage/app/public/` and displayed through the storage symlink.

### Recommendation

For squad photos, prefer re-uploading each logo through the admin UI. That guarantees the image is normalized and both required sizes are generated correctly.

---

## 9. Bulk Migration Option for Squad Photos

If you must migrate squad logos in bulk instead of re-uploading them manually, match the storage pattern used by the organization image upload controller.

For each organization ID:

1. Create a 128x128 PNG file at:

   `storage/app/public/uploads/organizations/{organization_id}-128x128.png`

2. Create a 32x32 PNG file at:

   `storage/app/public/uploads/organizations/{organization_id}-32x32.png`

3. Update the database row in `tt_organizations`:

   - `image_path_lg = uploads/organizations/{organization_id}-128x128.png`
   - `image_path_sm = uploads/organizations/{organization_id}-32x32.png`

4. Confirm `php artisan storage:link` has already been run.

If the source images are inconsistent, transparent, non-square, or low quality, the admin re-upload path is safer than a bulk copy.

---

## 10. Firebase Push Notifications (Optional)

Mobile push notifications are delivered via Firebase Cloud Messaging (FCM). This step is optional — the app functions without it, and in-app notifications (the bell icon) continue to work regardless.

### 10.1 Create a Firebase project

1. Go to [Firebase Console](https://console.firebase.google.com/).
2. Click **Add project** and follow the prompts (or select an existing project).
3. You do not need to enable Google Analytics.

### 10.2 Generate a service account key

1. In the Firebase Console, open **Project Settings > Service Accounts**.
2. Click **Generate new private key**.
3. Download the JSON file — treat it like a password.

### 10.3 Add the key to the server

Place the JSON file inside `tracker-app/` (same directory as `.env`):

```bash
scp your-firebase-adminsdk-key.json admin@your-server:/home/admin/trooper-tracker/tracker-app/
```

### 10.4 Set the env variable

Add to `.env`:

```env
FIREBASE_CREDENTIALS=your-firebase-adminsdk-key.json
```

Then clear config:

```bash
php artisan config:clear
```

### 10.5 Test

Send a test push notification to a trooper (by their numeric ID):

```bash
php artisan tracker:send-test-push {trooper_id}
```

If the trooper has the mobile app installed and has granted notification permission, a push should arrive within a few seconds.

### 10.6 What happens without Firebase

- In-app notification records are still created and visible in the bell icon.
- FCM delivery is silently skipped — no errors, no crashes.

---

## 11. XenForo Forum Node IDs, Discord Mentions, and XenForo Group IDs

For full XenForo setup (env vars, OAuth, add-ons, API key) see [XENFORO_OAUTH.md](XENFORO_OAUTH.md). This section lists the Florida Garrison-specific values, so you do not need to enter them manually. The forum values belong to the XenForo plugin: enable it (`php artisan plugins:enable xenforo`) after `FloridaGarrisonSeeder`, then seed them with `php artisan db:seed --class="TroopTracker\Plugins\Xenforo\Database\Seeders\FloridaGarrisonForumSeeder"`. That seeder also sets the clubs' groups (Rebel Legion 1486, Mandalorian Mercs 1488, Dark Empire 1511, Droid Builders 1487, Saber Guild 1491).

### Forum Node IDs

When an event is created, the XenForo plugin posts a thread in the squad's event forum. When the event closes, the thread is moved to the archive forum.

`FloridaGarrisonForumSeeder` sets:

| Squad              | Event Forum                    | Archive Forum                            |
|--------------------|-------------------------------|----------------------------------------|
| Everglades Squad   | 9                             | 107                                    |
| Makaze Squad       | 8                             | 109                                    |
| Parjai Squad       | 186                           | 111                                    |
| Squad 7            | 7                             | 113                                    |
| Tampa Bay Squad    | 73                            | 115                                    |

To find a node ID on your own: browse to the forum board in XenForo — the URL contains something like `forums/name.7/` where `7` is the node ID.

To update a value or set one for a non-Florida organization: `Command Staff > Organizations > [org] > edit` → **Related Forum (Node ID)** / **Related Forum Archive (Node ID)**.

### Discord Mentions

When Troop Tracker sends a Discord event notification, it includes the organization's mention string to ping the relevant squad role.

Mentions belong to the Discord plugin. Enable it (`php artisan plugins:enable discord`), set its webhook under Command Staff > Plugins > Discord > Settings (or `DISCORD_WEBHOOK_URL` in `.env`), then seed these mention strings with `php artisan db:seed --class="TroopTracker\Plugins\Discord\Database\Seeders\FloridaGarrisonMentionSeeder"`:

| Squad              | Discord Mention              |
|--------------------|------------------------------|
| Everglades Squad   | `<@&914344158678900766>`     |
| Makaze Squad       | `<@&914343663474200597>`     |
| Parjai Squad       | `<@&914344264253718568>`     |
| Squad 7            | `<@&914344334776737822>`     |
| Tampa Bay Squad    | `<@&914344438472527912>`     |

If a role ID changes: go to Discord → Server Settings → Roles → right-click the role → Copy Role ID (Developer Mode must be on). Update the value at `Command Staff > Organizations > [squad] > edit` → **Discord Mention**. The field is optional and nullable — leave it blank to suppress role pings.

### XenForo Secondary Group IDs

The XenForo plugin synchronizes XenForo secondary group memberships based on the group IDs set on each organization. `FloridaGarrisonForumSeeder` sets:

| Organization       | Active group ID | Retired group ID |
|--------------------|-----------------|-----------------|
| 501st Legion       | 1415            | 1429            |
| Florida Garrison   | 18              | —               |
| Everglades Squad   | 44              | —               |
| Makaze Squad       | 45              | —               |
| Parjai Squad       | 250             | —               |
| Squad 7            | 683             | —               |
| Tampa Bay Squad    | 43              | —               |

How these combine for a Florida Garrison squad member:

- **Active squad member** receives: 501st group (1415) + their squad group (e.g. 44) + Florida Garrison group (18)
- **Retired 501st member** receives: 501st retired group (1429)

Group sync is run with:

```bash
php artisan xenforo:sync-users
```

For a single trooper:

```bash
php artisan xenforo:sync-user {trooper_id}
```

See [XENFORO_OAUTH.md](XENFORO_OAUTH.md) section 9 for full details on how group sync works.

To update a group ID: `Command Staff > Organizations > [org] > edit` → **XenForo Group (Active/Reserve/Retired)**.

---

## 12. XenForo Forum Post Webhook

This step enables Troop Tracker to receive notifications from XenForo when a new post is made in an event thread, and to notify event watchers automatically.

For full setup instructions see [XENFORO_OAUTH.md](XENFORO_OAUTH.md) → "Forum Post Notifications (Webhook)".

**Florida Garrison-specific values:**

- **Webhook URL**: `https://tracker.fl501st.com/webhooks/xenforo`
- **Secret**: must match `XENFORO_WEBHOOK_SECRET` in the production `.env`
- **Event**: Post → Insert

In XenForo Admin CP go to **Setup → Webhooks**, create a new webhook with the URL and secret above, select **Post → Insert**, and save.

---

## 13. Verification Checklist

After setup or migration, verify all of the following:

- the Florida Garrison region and squads exist in `Command Staff > Organizations`
- a squad logo appears in organization lists and detail pages
- a newly uploaded squad logo renders after page refresh
- legacy migrated event photos load on existing events
- newly uploaded event photos appear in the event uploads page
- broken image icons do not appear in the public UI
- a XenForo forum thread is created when a new event is saved (the event has a row in `tt_xenforo_event_threads` with a `thread_id`)
- a Discord notification includes the correct squad role mention
- `xenforo:sync-users` applies the expected secondary group IDs to a test trooper (1415 + squad group + 18)
- posting a reply in an event's forum thread causes event watchers to receive an **Event Forum Post** in-app notification

If new uploads are broken but legacy images work, the most likely issue is that `php artisan storage:link` was not run or the symlink is missing on the server.

If legacy event images are broken but new uploads work, the most likely issue is that the legacy files were not copied into `public/images/uploads/` with the original filenames intact.

---

## 14. Suggested Order for Florida Garrison Launch

Use this order when standing up the Florida Garrison instance:

1. configure `.env`
2. run migrations
3. seed with `FloridaGarrisonSeeder`
4. add `GOOGLE_MAPS_API_KEY` and `GOOGLE_MAPS_BROWSER_KEY` to `.env` and run `php artisan config:clear`
5. run `php artisan storage:link`
6. migrate legacy event images
7. upload or migrate squad logos
8. (optional) add `FIREBASE_CREDENTIALS` to `.env` for mobile push notifications — see section 10
9. configure XenForo env vars (`XENFORO_BASE_URL`, `XENFORO_API_KEY`, `XENFORO_API_USER`) and run `php artisan config:clear` — see [XENFORO_OAUTH.md](XENFORO_OAUTH.md) section 4; forum node IDs, Discord mentions, and XenForo group IDs are pre-seeded for Florida Garrison
10. configure the XenForo forum post webhook — set `XENFORO_WEBHOOK_SECRET` in `.env`, create the webhook in XenForo Admin CP pointing to `https://tracker.fl501st.com/webhooks/xenforo` — see section 12 and [XENFORO_OAUTH.md](XENFORO_OAUTH.md)
11. if Discord webhook is new, verify `DISCORD_WEBHOOK_URL` is set; confirm squad mention strings match current Discord role IDs
12. verify several events and organization pages in the browser

---

## 15. Laravel Queue Worker and SES SMTP on AWS

### 15.1 Set up Laravel queue worker with Supervisor

1. **Find the PHP binary**

   ```bash
   command -v php
   ```

   The examples below assume `/usr/bin/php`. Substitute the path printed above if it differs.

2. **Install Supervisor if needed**

   ```bash
   sudo apt-get update
   sudo apt-get install -y supervisor
   ```

3. **Create the Supervisor config**

   ```bash
   sudo tee /etc/supervisor/conf.d/laravel-worker.conf > /dev/null <<'EOF'
   [program:laravel-worker]
   process_name=%(program_name)s_%(process_num)02d
   command=/usr/bin/php /home/admin/trooper-tracker/tracker-app/artisan queue:work --sleep=3 --tries=3 --timeout=90 --max-jobs=100
   directory=/home/admin/trooper-tracker/tracker-app
   autostart=true
   autorestart=true
   startsecs=5
   startretries=3
   user=admin
   numprocs=1
   redirect_stderr=true
   stdout_logfile=/home/admin/laravel-worker.log
   stopwaitsecs=3600
   environment=APP_ENV="production"
   EOF
   ```

4. **Reload Supervisor and start the worker**

   ```bash
   sudo supervisorctl reread
   sudo supervisorctl update
   sudo supervisorctl start laravel-worker:*
   ```

5. **Verify it is running**

   ```bash
   sudo supervisorctl status
   ```

   Expected result:

   ```text
   laravel-worker:laravel-worker_00   RUNNING
   ```

6. **Watch the worker log**

   ```bash
   tail -f /home/admin/laravel-worker.log
   ```

7. **Restart the worker after deploys or .env changes**

   ```bash
   cd /home/admin/trooper-tracker/tracker-app
   php artisan queue:restart
   ```

8. **Make sure Laravel queue tables exist**

   ```bash
   cd /home/admin/trooper-tracker/tracker-app
   php artisan make:queue-table
   php artisan make:queue-failed-table
   php artisan migrate --force
   ```

9. **Make sure .env uses a real queue driver**

   Example:

   ```env
   QUEUE_CONNECTION=database
   ```

10. **Check queued and failed jobs**

    ```bash
    cd /home/admin/trooper-tracker/tracker-app
    php artisan queue:failed
    ```

    Retry failed jobs:

    ```bash
    php artisan queue:retry all
    ```

    Flush failed jobs:

    ```bash
    php artisan queue:flush
    ```

### 15.2 Set up the Laravel scheduler cron

Add this to the `admin` user's crontab (`crontab -e`):

```cron
* * * * * cd /home/admin/trooper-tracker/tracker-app && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

### 15.3 Common mail setup note for SES SMTP

Use this in `.env`:

```env
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=email-smtp.us-east-1.amazonaws.com
MAIL_PORT=587
MAIL_USERNAME=YOUR_SES_SMTP_USERNAME
MAIL_PASSWORD=YOUR_SES_SMTP_PASSWORD
MAIL_FROM_ADDRESS=gwm@fl501st.com
MAIL_FROM_NAME="Troop Tracker"
```

Then clear config and restart the worker:

```bash
cd /home/admin/trooper-tracker/tracker-app
php artisan config:clear
php artisan cache:clear
php artisan queue:restart
```

### 15.4 If Supervisor says "can't find command 'php'"

That means you must use the full PHP path (from `command -v php`) in the `command` line of the
Supervisor program:

```ini
command=/usr/bin/php ...
```
