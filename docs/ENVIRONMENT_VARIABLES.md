# Environment Variables Reference

Configuration reference for all `.env` variables in Troop Tracker.

**For OAuth setup instructions, see [AUTHENTICATION.md](AUTHENTICATION.md) and [XENFORO_OAUTH.md](XENFORO_OAUTH.md).**

---

## Application Settings

### APP_NAME
- **Purpose**: Application name displayed in UI and emails
- **Required**: Yes
- **Default**: `"Troop Tracker"`
- **Example**: `"501st Florida Garrison"`
- **When to change**: Set to your organization's name

### APP_ENV
- **Purpose**: Runtime environment
- **Required**: Yes
- **Default**: `local`
- **Values**: `local`, `staging`, `production`
- **When to change**: Set to `production` on live servers

### APP_DEBUG
- **Purpose**: Controls error display and debug toolbar
- **Required**: Yes
- **Default**: `true` (local), `false` (production)
- **When to change**: **Must be `false` in production** to prevent information disclosure

### APP_URL
- **Purpose**: Base URL for the application (used in emails, OAuth callbacks)
- **Required**: Yes
- **Example**: `https://trooptracker.example.com`
- **When to change**: Set to your domain in production

### APP_TIMEZONE
- **Purpose**: Default application timezone for date/time handling
- **Required**: No
- **Default**: `UTC`
- **Example**: `America/New_York`
- **When to change**: Set to your organization's timezone

### APP_KEY
- **Purpose**: Encryption key for sessions, cookies, encrypted data
- **Required**: Yes
- **Generation**: Run `php artisan key:generate`
- **Security**: Never commit this value to version control

### APP_VERSION
- **Purpose**: Build identifier shown in the site footer
- **Required**: No (footer hides the version when unset)
- **Format**: `build-<short-commit-hash>-<yymmdd>`
- **When to change**: Don't set manually in production — `deploy.sh` writes it on every deploy

---

## Localization

### APP_LOCALE
- **Purpose**: The site's default language. Troopers can pick another on their account page when `tracker.locales` offers more than one (see [LOCALIZATION.md](LOCALIZATION.md))
- **Required**: No
- **Default**: `en`

### APP_FALLBACK_LOCALE
- **Purpose**: Fallback language if translation missing
- **Required**: No
- **Default**: `en`

### APP_FAKER_LOCALE
- **Purpose**: Locale for fake data generation in tests/seeders
- **Required**: No
- **Default**: `en_US`

---

## Troop Tracker Settings

### TRACKER_SUPPORT_GOAL
- **Purpose**: Monthly support goal shown on Upcoming Events; the card turns to "Goal reached!" once the month's donations reach it
- **Required**: No
- **Default**: None
- **Example**: `300`
- **When to change**: Set to your organization's funding target
- **Note**: Leave empty (or `0`) to hide the support widget

### TRACKER_SUPPORT_URL
- **Purpose**: Link to donation/support page
- **Required**: No
- **Example**: `https://your-forum.com/account/upgrades`

### TRACKER_SHOW_ALLOWED_ORGS
- **Purpose**: Whether event cards list the organizations allowed to attend, until a trooper toggles it (kept per browser in a cookie)
- **Required**: No
- **Default**: `true`
- **Values**: `true`, `false`
- **When to change**: Set to `false` if most of your events are open to the same organizations

### TRACKER_POSTAL_CODE_COUNTRY
- **Purpose**: The garrison's country. Troopers can save a postal code there as their home in Account → Profile, and Near me on the events list then measures from home instead of asking the browser where they are. Each deploy imports the country's postal codes from [GeoNames](https://download.geonames.org/export/zip/) (free, CC BY 4.0, about 100 countries) if they aren't in yet; run `php artisan tracker:import-postal-codes` to import now
- **Required**: No
- **Default**: `US`
- **Values**: A two-letter country code: `US`, `GB`, `DE`, `AU`. Empty turns home postal codes off (Near me still works from the browser's location)
- **When to change**: Outside the US, set it to your garrison's country
- **Note**: For the UK, Canada and a few others GeoNames lists only the first part of a code (`SW1A`, `M5V`), so a full code is placed at that area's centre

### TRACKER_GEOCODE_DAILY_LIMIT
- **Purpose**: The most Google geocoding requests the tracker makes in a day (Nominatim, used without a Google key, isn't counted). An address an earlier event already used reuses that event's pin and doesn't count, and a request is only tried again after a timeout, a server error or Google being busy. Past the limit, a new or changed address is left without a pin and the event page asks for one by hand
- **Required**: No
- **Default**: `25`
- **Values**: A whole number; `0` means no limit

### TRACKER_GEOCODE_BOUNDS
- **Purpose**: The garrison's area. A geocoding result outside it is thrown away, and the event page asks for the pin to be placed by hand. Geocoding also only looks inside `TRACKER_POSTAL_CODE_COUNTRY` when that is set
- **Required**: No
- **Default**: Empty (no area check)
- **Values**: `south,west,north,east` in decimal degrees, e.g. `24.3,-87.7,31.1,-79.9` for Florida. A value that isn't four such numbers turns the check off, and System Check warns about it

### TRACKER_POSTAL_CODE_SOURCE
- **Purpose**: Where postal code lists are downloaded from (`<source>/<CC>.zip`, in GeoNames' format)
- **Required**: No
- **Default**: `https://download.geonames.org/export/zip/`
- **When to change**: Only to use a mirror

### TRACKER_NAVBAR_ICON
- **Purpose**: Garrison emblem shown at the top left of every page
- **Required**: No
- **Default**: `img/icons/troop-tracker-32x32.png`
- **Values**: A path under `public/` or a full URL
- **When to change**: Set to your garrison's emblem (shown at 24×24)

### TRACKER_DONOR_IMAGE_URL
- **Purpose**: Badge image shown on an active donor's service record
- **Required**: No
- **Default**: None (no badge)
- **Example**: `https://your-forum.com/styles/donor-badge.png`

### TRACKER_DONOR_URL
- **Purpose**: Where the donor badge links to, such as your forum's account upgrades page
- **Required**: No
- **Default**: None (the badge isn't a link)
- **Example**: `https://your-forum.com/account/upgrades`

### TRACKER_CALENDAR_TIMEZONE
- **Purpose**: Timezone for event dates and scheduling
- **Required**: Yes
- **Default**: `America/New_York`
- **When to change**: Set to your organization's timezone

### TRACKER_CALENDAR_HOLIDAYS
- **Purpose**: Holidays shown on the events calendar (Events → Calendar)
- **Required**: No
- **Default**: `USA` (the US federal holidays)
- **Values**: a [Yasumi](https://www.yasumi.dev) provider, such as `USA`, `Canada`, `UnitedKingdom`, `UnitedKingdom/Scotland` or `Germany/Bavaria`; or `none`
- **When to change**: Set to your country or region outside the US, or to `none` to hide them
- **Note**: Each holiday shows on its own date, not the weekday it's observed on. An unknown provider shows no holidays and logs an error

### TRACKER_TENTATIVE_CUTOFF_DAYS
- **Purpose**: Days before an event starts after which troopers can no longer pick "tentative" for their sign-up
- **Required**: No
- **Default**: None (tentative stays available until the event starts)
- **Example**: `7`
- **When to change**: Set it if coordinators need firm numbers in the final days before an event
- **Note**: Only applies to events that allow tentative sign-ups. A sign-up that is already tentative keeps that status; the trooper can still switch it to going or cancelled.

### TRACKER_COUNT_AS_ONE_TROOP_PER_DAY
- **Purpose**: Several shifts of one event on the same day count as one troop
- **Required**: No
- **Default**: `false` (every shift counts as a troop)
- **Example**: `true`
- **When to change**: Set it if your garrison counts a day at an event as one troop. It applies to every shift, past ones included, so turn it on before importing from TT1.0 (the import then keeps same-day linked events as separate events, and imported totals don't change). A garrison already running with same-day shifts will see those totals drop.
- **Note**: Hours and charity still count for every shift. Event pages, forum posts and Discord announcements tell members about it on events with more than one shift on a day. See [Events](EVENTS.md#one-troop-per-day-optional).

### TRACKER_SIGNUP_TOUR
- **Purpose**: Who the event page's "How sign-up works" tour starts by itself for
- **Required**: No
- **Default**: `new_troopers` (troopers who haven't attended a troop yet)
- **Example**: `everyone`
- **When to change**: `everyone` while a garrison moves over from another tracker, so every member sees it once; `off` to leave only the button
- **Note**: It starts once per browser, on an event with a shift open for sign-up. The "How sign-up works" button above the roster replays it whatever the setting. An unknown value acts like `off`. See [Events](EVENTS.md#sign-up-tour).

### TRACKER_IMAGE_DRIVER
- **Purpose**: Image processing driver for photo uploads
- **Required**: No
- **Default**: `Intervention\Image\Drivers\Gd\Driver`
- **Values**: `Intervention\Image\Drivers\Gd\Driver` or `Intervention\Image\Drivers\Imagick\Driver`
- **When to change**: Use Imagick for better performance if available on server

### TRACKER_IMAGE_MAX_UPLOAD_KB
- **Purpose**: Largest event photo (per file, in KB) the app accepts from troopers
- **Required**: No
- **Default**: `51200` (50MB, covers full-resolution phone photos)
- **When to change**: Lower only if the server can't accept large uploads; PHP's `upload_max_filesize`/`post_max_size` and the web server body limit must be raised to match (see `DEPLOY.md`)

### TRACKER_IMAGE_LARGE_PHOTO_KB
- **Purpose**: Photo size (in KB) the System Check page expects troopers to be able to upload; it shows a WARN when the effective upload limit is below this
- **Required**: No
- **Default**: `51200` (50MB)

### TRACKER_EXCEPTION_EMAIL_ENABLED
- **Purpose**: Enable or disable admin exception notification emails for unhandled 5xx errors
- **Required**: No
- **Default**: `false`
- **Values**: `true`, `false`
- **When to change**: Set to `true` in production when you want admins emailed on server errors
- **Note**: This toggles sending only; throttle behavior remains unchanged

### TRACKER_SUPERVISOR_WARN_MINUTES
- **Purpose**: Minutes since the last queue worker heartbeat before the System Check page shows a WARN status
- **Required**: No
- **Default**: `3`
- **When to change**: Raise if your queue has bursty, low-frequency traffic and false WARNs are noisy

### TRACKER_SUPERVISOR_DOWN_MINUTES
- **Purpose**: Minutes since the last queue worker heartbeat before it's considered down — drives both the System Check FAIL status and the admin down-alert email
- **Required**: No
- **Default**: `10`
- **When to change**: Tune to how quickly you want to be alerted vs. tolerating brief worker restarts/deploys

### TRACKER_SUPERVISOR_RENOTIFY_MINUTES
- **Purpose**: Minimum minutes between repeat down-alert emails while the outage continues
- **Required**: No
- **Default**: `60`
- **When to change**: Lower to be reminded more often during a prolonged outage

### TRACKER_SUPERVISOR_EMAIL_ENABLED
- **Purpose**: Enable or disable admin email alerts when the queue worker/Supervisor process goes down (and recovery emails when it comes back)
- **Required**: No
- **Default**: `false`
- **Values**: `true`, `false`
- **When to change**: Set to `true` in production if you want admins emailed when Supervisor stops keeping the queue worker alive
- **Note**: The System Check page shows worker health regardless of this setting; this only toggles the email alerts
- **Note**: Both the check and the emails are automatically skipped when `QUEUE_CONNECTION=sync`, since jobs run inline and there's no background worker for Supervisor to keep alive

### CONTACT_EMAIL
- **Purpose**: Email address shown as a contact fallback on the FAQ page
- **Required**: No
- **Default**: None (contact section is hidden when unset)
- **Example**: `support@your-garrison.com`
- **When to change**: Set to your organization's support address to let members reach out when the FAQ doesn't answer their question
- **Note**: Superseded by `SUPPORT_URL`; used (as a `mailto:` link) only when `SUPPORT_URL` is unset

### SUPPORT_URL
- **Purpose**: Where the FAQ page's support button goes, such as a help desk or ticketing page
- **Required**: No
- **Default**: None (falls back to `mailto:` the `CONTACT_EMAIL`)
- **Example**: `https://your-garrison.com/help`

---

## Database

### DB_CONNECTION
- **Purpose**: Database driver
- **Required**: Yes
- **Default**: `mysql`
- **Values**: `mysql`, `sqlite` (tests only)

### DB_HOST
- **Purpose**: Database server hostname
- **Required**: Yes
- **Default**: `localhost`

### DB_PORT
- **Purpose**: Database server port
- **Required**: Yes
- **Default**: `3306`

### DB_DATABASE
- **Purpose**: Database name
- **Required**: Yes
- **Example**: `trooptracker`

### DB_USERNAME
- **Purpose**: Database user
- **Required**: Yes
- **Security**: Use dedicated user with minimal privileges

### DB_PASSWORD
- **Purpose**: Database password
- **Required**: Yes
- **Security**: Use strong password, never commit to version control

---

## Session & Cache

### SESSION_DRIVER
- **Purpose**: Session storage driver
- **Required**: Yes
- **Default**: `database`
- **Values**: `database`, `file`, `redis`, `memcached`
- **When to change**: Use `redis` or `memcached` for better performance in production

### SESSION_LIFETIME
- **Purpose**: Session lifetime in minutes
- **Required**: Yes
- **Default**: `120`
- **When to change**: Increase for longer login sessions

### SESSION_ENCRYPT
- **Purpose**: Encrypt session data
- **Required**: No
- **Default**: `false`

### SESSION_PATH
- **Purpose**: Cookie path
- **Required**: No
- **Default**: `/`

### SESSION_DOMAIN
- **Purpose**: Cookie domain
- **Required**: No
- **Default**: `null`

### CACHE_STORE
- **Purpose**: Cache driver
- **Required**: Yes
- **Default**: `database`
- **Values**: `database`, `file`, `redis`, `memcached`
- **When to change**: Use `redis` for production

### CACHE_PREFIX
- **Purpose**: Cache key prefix (prevents conflicts in shared cache)
- **Required**: No
- **Default**: None

---

## Queue

### QUEUE_CONNECTION
- **Purpose**: Queue driver for background jobs
- **Required**: Yes
- **Default**: `sync` (local), `database` (production)
- **Values**: `sync`, `database`, `redis`, `beanstalkd`
- **When to change**: Use `database` or `redis` in production for async processing

**Note**: Run `php artisan queue:work` when using `database` or `redis` drivers.

---

## Mail

### MAIL_MAILER
- **Purpose**: Mail driver
- **Required**: Yes
- **Default**: `log` (local), `smtp` (production)
- **Values**: `smtp`, `sendmail`, `mailgun`, `postmark`, `log`
- **When to change**: Use `smtp` in production for actual email delivery

### MAIL_HOST
- **Purpose**: SMTP server hostname
- **Required**: When using SMTP
- **Example**: `smtp.mailtrap.io`

### MAIL_PORT
- **Purpose**: SMTP server port
- **Required**: When using SMTP
- **Default**: `2525` (Mailtrap), `587` (TLS), `465` (SSL)

### MAIL_USERNAME
- **Purpose**: SMTP authentication username
- **Required**: When using SMTP with auth
- **Security**: Never commit credentials to version control

### MAIL_PASSWORD
- **Purpose**: SMTP authentication password
- **Required**: When using SMTP with auth
- **Security**: Never commit credentials to version control

### MAIL_FROM_ADDRESS
- **Purpose**: Default "from" email address for all outgoing emails
- **Required**: Yes
- **Default**: `hello@example.com`
- **Example**: `noreply@trooptracker.com`
- **When to change**: Set to your organization's email address

### MAIL_FROM_NAME
- **Purpose**: Default "from" name for all outgoing emails
- **Required**: Yes
- **Default**: `Example`
- **Example**: `Troop Tracker`
- **When to change**: Set to your organization's name

### MAIL_SUBJECT_PREFIX
- **Purpose**: Prefix added to all outgoing email subject lines
- **Required**: No
- **Default**: `[Troop Tracker]`
- **Example**: `[501st FL]`
- **When to change**: Customize to easily identify emails from your organization

### MAIL_RECIPIENTS_PER_HOUR
- **Purpose**: Keeps outgoing mail under your host's hourly sending cap. Every recipient (to, cc and bcc) counts over a rolling hour. Queued mail waits for room instead of failing and keeps trying for up to 24 hours; mail sent right away, such as sign-in emails, counts but is never held.
- **Required**: No
- **Default**: empty (no limit)
- **Example**: `90` (DreamHost allows 100 recipients an hour per sending address and blocks the address when it goes over)
- **When to change**: Set it a little under the cap when your mail goes through a host that limits sending. A big announcement then goes out over several hours. The cap is per address, so give the tracker its own sending address if the forum or anything else shares the host's mail.

### MAIL_REDIRECT_TO
- **Purpose**: Sends every outgoing message to this one address instead of its recipients (to, cc and bcc are all replaced). The intended recipients are listed in each message's `X-Original-To` header, so you can check that the right people would have been notified.
- **Required**: No
- **Default**: empty (mail goes to its real recipients)
- **Example**: `webmaster@example.org`
- **When to change**: For a rehearsal on a copy of real member data, such as a production install checked before go-live, where real mail must go out from the real sending address without reaching members. Clear it when you go live.

---

## OAuth Providers

### Google OAuth

#### GOOGLE_CLIENT_ID
- **Purpose**: Google OAuth client ID
- **Required**: For Google login
- **Setup**: Obtain from Google Cloud Console
- **See**: [AUTHENTICATION.md](AUTHENTICATION.md)

#### GOOGLE_CLIENT_SECRET
- **Purpose**: Google OAuth client secret
- **Required**: For Google login
- **Security**: Never commit to version control

#### GOOGLE_REDIRECT_URI
- **Purpose**: OAuth callback URL
- **Required**: For Google login
- **Format**: `{APP_URL}/oauth/google/callback`
- **Note**: Must match URL registered in Google Cloud Console

#### GOOGLE_MAPS_API_KEY
- **Purpose**: The server key: geocodes venue addresses into map pins when an event is saved
- **Required**: No; without it addresses are geocoded with OpenStreetMap's Nominatim
- **Setup**: In Google Cloud Console, restrict it to the **Geocoding API** and your server's IP,
  and cap the Geocoding API at 25 requests a day (see
  [FLORIDA_GARRISON_SETUP.md](FLORIDA_GARRISON_SETUP.md#3-configure-google-maps-api-key))
- **Security**: Never put it in a page; the tracker only uses it on the server

#### GOOGLE_MAPS_BROWSER_KEY
- **Purpose**: The browser key: loads the Google map on the events map and event pages
- **Required**: For maps
- **Default**: `GOOGLE_MAPS_API_KEY`, so a single-key setup keeps working
- **Setup**: Restrict it to the **Maps JavaScript API** and your site's address (websites), and
  cap Maps JavaScript API map loads at 300 a day

---

### XenForo OAuth

These are read only while the XenForo plugin is enabled, and each one is only a fallback for the
matching field on **Command Staff → Plugins → XenForo → Settings**. Enabling the plugin copies
them onto that page, after which the `.env` lines can be removed (see the
[XenForo plugin README](../tracker-app/plugins/xenforo/README.md#on-the-plugins-settings-page)).

#### XENFORO_CLIENT_ID
- **Purpose**: XenForo OAuth client ID
- **Required**: For forum-based login
- **Setup**: Created in XenForo Admin CP
- **See**: [XENFORO_OAUTH.md](XENFORO_OAUTH.md)

#### XENFORO_CLIENT_SECRET
- **Purpose**: XenForo OAuth client secret
- **Required**: For forum-based login
- **Security**: Never commit to version control

#### XENFORO_REDIRECT_URI
- **Purpose**: OAuth callback URL
- **Required**: For forum-based login
- **Format**: `{APP_URL}/oauth/xenforo/callback`
- **Note**: Must match URL registered in XenForo OAuth client settings

#### XENFORO_BASE_URL
- **Purpose**: Base URL of XenForo forum installation
- **Required**: For forum-based login and API integration
- **Format**: `https://forum.example.com` (no trailing slash)
- **Example**: `https://www.fl501st.com/boards`

#### XENFORO_NAME
- **Purpose**: Forum name displayed during OAuth flow
- **Required**: No
- **Default**: Uses APP_NAME if not set

#### XENFORO_API_KEY
- **Purpose**: XenForo API key used for forum automation and custom add-on endpoints
- **Required**: Yes for full XenForo integration
- **Used for**:
   - creating threads
   - updating posts
   - moving threads to archive forums
   - reading XenForo users
   - synchronizing XenForo user fields and groups
   - reading upgrade stats via the Upgrade Stats add-on
   - reading user-group banner data via the User Groups add-on
   - receiving and validating inbound XenForo webhooks for forum post notifications
- **Security**: Never commit to version control
- **See**: [XENFORO_OAUTH.md](XENFORO_OAUTH.md)

#### XENFORO_API_USER
- **Purpose**: Numeric XenForo user ID used as the acting API user
- **Required**: Yes for full XenForo integration
- **Common Value**: `1`
- **When to change**: Set this to the XenForo user account that should act as the API context for thread, post, and user operations

#### XENFORO_AUTHORIZE_PATH
- **Purpose**: Override XenForo OAuth authorize endpoint path
- **Required**: No
- **Default**: `/index.php?oauth2/authorize`
- **When to change**: Only if your XenForo OAuth endpoint differs from the default

#### XENFORO_TOKEN_PATH
- **Purpose**: Override XenForo OAuth token endpoint path
- **Required**: No
- **Default**: `/index.php?api/oauth2/token`
- **When to change**: Only if your XenForo OAuth endpoint differs from the default

#### XENFORO_ME_PATH
- **Purpose**: Override XenForo OAuth user-info endpoint path
- **Required**: No
- **Default**: `/api/me`
- **When to change**: Only if your XenForo OAuth endpoint differs from the default

#### XENFORO_WEBHOOK_SECRET
- **Purpose**: Validates incoming webhook requests sent by XenForo (received as the `xf-webhook-secret` request header)
- **Required**: Yes, to receive forum post notifications in Troop Tracker
- **Security**: Use a long random string; treat like a password — never commit to version control
- **Setup**: Set this value in `.env`, then enter the same string as the **Secret** when creating the webhook in XenForo Admin CP → Setup → Webhooks
- **See**: [XENFORO_OAUTH.md](XENFORO_OAUTH.md) → "Forum Post Notifications (Webhook)"

#### TRACKER_REQUIRE_XENFORO
- **Purpose**: Force Troop Tracker to require XenForo-linked accounts
- **Required**: No
- **Default**: `false`
- **When enabled**:
   - email/password login is disabled
   - non-XenForo OAuth providers are blocked
   - users without a linked XenForo account are redirected to complete XenForo linking
- **Recommended**: `true` when XenForo is your primary identity and community system
- **See**: [AUTHENTICATION.md](AUTHENTICATION.md) and [XENFORO_OAUTH.md](XENFORO_OAUTH.md)

---

## Logging

### LOG_CHANNEL
- **Purpose**: Default log channel
- **Required**: Yes
- **Default**: `stack`
- **Values**: `stack`, `single`, `daily`, `stderr`

### LOG_STACK
- **Purpose**: Channels used by stack driver
- **Required**: When using stack
- **Default**: `single`

### LOG_DEPRECATIONS_CHANNEL
- **Purpose**: Channel for deprecation warnings
- **Required**: No
- **Default**: `null`

### LOG_LEVEL
- **Purpose**: Minimum log level
- **Required**: Yes
- **Default**: `debug` (local), `error` (production)
- **Values**: `debug`, `info`, `notice`, `warning`, `error`, `critical`, `alert`, `emergency`

---

## Firebase (Push Notifications)

Firebase is **optional**. When not configured, in-app notifications (the bell icon) still record and display, but mobile push delivery via FCM is silently skipped.

### FIREBASE_CREDENTIALS
- **Purpose**: Path to the Firebase Admin SDK service account JSON key file
- **Required**: No — omit to disable mobile push notifications
- **Default**: None
- **Example**: `FIREBASE_CREDENTIALS=your-firebase-adminsdk-key.json`
- **Setup**:
  1. Go to [Firebase Console](https://console.firebase.google.com/) and open your project
  2. Navigate to **Project Settings > Service Accounts**
  3. Click **Generate new private key** and download the JSON file
  4. Place the file inside `tracker-app/` (same level as `.env`)
  5. Set `FIREBASE_CREDENTIALS` to the filename
- **Security**: Never commit the JSON key to version control

---

## Other Settings

### BROADCAST_CONNECTION
- **Purpose**: Broadcasting driver (not currently used)
- **Required**: No
- **Default**: `log`

### FILESYSTEM_DISK
- **Purpose**: Default filesystem disk
- **Required**: Yes
- **Default**: `local`
- **Values**: `local`, `public`, `s3`

### BCRYPT_ROUNDS
- **Purpose**: Bcrypt hashing rounds for passwords
- **Required**: No
- **Default**: `12`
- **Security**: Higher values increase security but slow down authentication

### APP_MAINTENANCE_DRIVER
- **Purpose**: Maintenance mode storage
- **Required**: No
- **Default**: `file`

---

## Plugins

See [PLUGINS.md](PLUGINS.md).

### TRACKER_PLUGINS_PATH
- **Purpose**: Folder that holds plugins added through the repo
- **Required**: No
- **Default**: `tracker-app/plugins`

### TRACKER_PLUGINS_ALLOW_UPLOADS
- **Purpose**: Set to `false` to stop System Owners installing plugins by uploading a zip under Command Staff > Plugins
- **Required**: No
- **Default**: `true`
- **Security**: Only System Owners can upload, and an enabled plugin runs PHP code on the server. Turn this off if a System Owner should not be trusted with that.

### TRACKER_PLUGINS_UPLOADS_PATH
- **Purpose**: Folder uploaded plugins are unpacked into. Keep it outside the git checkout.
- **Required**: No
- **Default**: `tracker-app/storage/app/plugins`

### TRACKER_PLUGINS_MAX_UPLOAD_KB / TRACKER_PLUGINS_MAX_UNZIPPED_KB / TRACKER_PLUGINS_MAX_UPLOAD_FILES
- **Purpose**: Limits on an uploaded plugin zip: its size, its size once unzipped, and its number of files
- **Required**: No
- **Default**: `10240`, `51200`, `2000`

### SENTRY_DSN / SENTRY_BROWSER_DSN / SENTRY_ENVIRONMENT
- **Purpose**: Sentry plugin: the project server errors go to, the project browser errors go to, and the environment name shown on each error
- **Required**: No; only read while the Sentry plugin is enabled, and only when nothing is saved under Command Staff > Plugins > Sentry > Settings
- **Default**: none (no browser reporting without a browser DSN); the environment defaults to `APP_ENV`
- **Note**: The browser DSN appears in every page, as Sentry intends for browser DSNs. See [PLUGINS.md](PLUGINS.md#the-sentry-plugin).

### POSTHOG_KEY / POSTHOG_HOST / CLARITY_PROJECT_ID
- **Purpose**: Analytics plugin: the PostHog project token and host, and the Microsoft Clarity project id. Each service set here loads on every page
- **Required**: No; only read while the Analytics plugin is enabled, and only when nothing is saved under Command Staff > Plugins > Analytics > Settings
- **Default**: none (a service without its id isn't loaded); the PostHog host defaults to `https://us.i.posthog.com`
- **Note**: Both ids appear in every page, as each service intends. See [the plugin's README](../tracker-app/plugins/analytics/README.md).

### Other plugins

Some plugins read their own variables, documented in their READMEs: `DISCORD_WEBHOOK_URL`
([Discord](../tracker-app/plugins/discord/README.md)), `ANTHROPIC_API_KEY` and `ASSISTANT_*`
([Ask](../tracker-app/plugins/assistant/README.md)), `HOLONET_*`
([HoloNet](../tracker-app/plugins/holonet/README.md)) and `OF_OUR_OWN_CONTENT_PATH`
([Of Our Own](../tracker-app/plugins/of-our-own/README.md)).

---

## Example Production .env

```env
# Application
APP_NAME="Your Organization Name"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://trooptracker.example.com
APP_TIMEZONE=America/New_York
APP_KEY=base64:YOUR_GENERATED_KEY_HERE

# Troop Tracker
TRACKER_CALENDAR_TIMEZONE=America/New_York
TRACKER_IMAGE_DRIVER=Intervention\Image\Drivers\Imagick\Driver

# Database
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=trooptracker_prod
DB_USERNAME=trooptracker_user
DB_PASSWORD=SECURE_PASSWORD_HERE

# Session & Cache
SESSION_DRIVER=redis
CACHE_STORE=redis

# Queue
QUEUE_CONNECTION=redis

# Mail
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=noreply@example.com
MAIL_PASSWORD=SMTP_PASSWORD_HERE

# Google OAuth
GOOGLE_CLIENT_ID=YOUR_GOOGLE_CLIENT_ID
GOOGLE_CLIENT_SECRET=YOUR_GOOGLE_CLIENT_SECRET
GOOGLE_REDIRECT_URI=https://trooptracker.example.com/oauth/google/callback

# XenForo OAuth
XENFORO_CLIENT_ID=YOUR_XENFORO_CLIENT_ID
XENFORO_CLIENT_SECRET=YOUR_XENFORO_CLIENT_SECRET
XENFORO_REDIRECT_URI=https://trooptracker.example.com/oauth/xenforo/callback
XENFORO_BASE_URL=https://forum.example.com
XENFORO_API_KEY=YOUR_XENFORO_API_KEY
XENFORO_API_USER=1
XENFORO_WEBHOOK_SECRET=YOUR_WEBHOOK_SECRET_HERE
TRACKER_REQUIRE_XENFORO=true
TRACKER_EXCEPTION_EMAIL_ENABLED=true

# Logging
LOG_CHANNEL=daily
LOG_LEVEL=error
```

---

## Security Best Practices

1. **Never commit secrets**: Use `.env.example` for templates, keep actual `.env` out of version control
2. **Rotate credentials**: Change passwords and secrets periodically
3. **Environment-specific configs**: Use different credentials for local/staging/production
4. **Restrict database access**: Use dedicated database user with minimal required privileges
5. **Production settings**:
   - `APP_DEBUG=false`
   - `APP_ENV=production`
   - `LOG_LEVEL=error` or `warning`
   - Strong, unique `APP_KEY`
   - HTTPS for `APP_URL`
