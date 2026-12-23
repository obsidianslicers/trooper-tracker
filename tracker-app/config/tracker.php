<?php

use Intervention\Image\Drivers\Imagick\Driver;

return [

    /*
    |--------------------------------------------------------------------------
    | Calendar Settings
    |--------------------------------------------------------------------------
    |
    | This configuration controls calendar-related settings for the application.
    | The timezone setting determines which timezone is used when generating
    | calendar links and displaying event times in calendar exports.
    |
    | "holidays" is the Yasumi provider whose holidays the events calendar
    | shows ("USA", "Canada", "UnitedKingdom/England", ...), or "none".
    |
    */

    'calendar' => [
        'timezone' => env('TRACKER_CALENDAR_TIMEZONE', env('APP_TIMEZONE', 'UTC')),
        'holidays' => env('TRACKER_CALENDAR_HOLIDAYS', 'USA'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Languages
    |--------------------------------------------------------------------------
    |
    | The languages troopers can pick on their account page, as locale => the
    | language's own name. APP_LOCALE sets the site default and must be one of
    | these. Strings come from lang/<locale>/*.php, falling back to English.
    | See docs/LOCALIZATION.md.
    |
    */

    'locales' => [
        'en' => 'English',
    ],

    /*
    |--------------------------------------------------------------------------
    | Tentative Sign-up Cutoff
    |--------------------------------------------------------------------------
    |
    | Number of days before an event starts after which troopers can no longer
    | choose "tentative". Leave unset to allow tentative up to the event start.
    |
    */

    'tentative_cutoff_days' => env('TRACKER_TENTATIVE_CUTOFF_DAYS'),

    /*
    |--------------------------------------------------------------------------
    | One Troop Per Day
    |--------------------------------------------------------------------------
    |
    | When on, a trooper who attends more than one shift of an event on the
    | same day gets one troop for that day, not one per shift. Hours and
    | charity still count for every shift. Off counts every shift.
    |
    */

    'count_as_one_troop_per_day' => (bool) env('TRACKER_COUNT_AS_ONE_TROOP_PER_DAY', false),

    /*
    |--------------------------------------------------------------------------
    | Sign-Up Tour
    |--------------------------------------------------------------------------
    |
    | A short walkthrough of signing up, on the event page. It starts by itself
    | once per browser, on an event with a shift open for sign-up, for:
    | "new_troopers" (no troop attended yet), "everyone", or nobody ("off").
    | The "How sign-up works" button above the roster replays it either way.
    |
    */

    'signup_tour' => env('TRACKER_SIGNUP_TOUR', 'new_troopers'),

    /*
    |--------------------------------------------------------------------------
    | Support Information
    |--------------------------------------------------------------------------
    |
    | These configuration options define the support and donation settings
    | for the application. The "goal" sets the fundraising target amount,
    | and the "url" provides the link where users can make donations or
    | view support information.
    |
    */

    'support' => [
        'goal' => env('TRACKER_SUPPORT_GOAL'),
        'url' => env('TRACKER_SUPPORT_URL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Allowed Organizations on Event Cards
    |--------------------------------------------------------------------------
    |
    | Whether event cards list which organizations may attend, until a trooper
    | toggles it (their choice is kept in a cookie).
    |
    */

    'show_allowed_orgs' => (bool) env('TRACKER_SHOW_ALLOWED_ORGS', true),

    /*
    |--------------------------------------------------------------------------
    | Postal Codes for Near Me
    |--------------------------------------------------------------------------
    |
    | The garrison's country (two-letter code: US, GB, DE). Troopers can save a
    | postal code there as their home, so Near me on the events list can measure
    | from home. Each deploy imports the country's postal codes from GeoNames
    | (free, CC BY 4.0) if they aren't in yet; tracker:import-postal-codes does
    | it now. Leave empty to turn home postal codes off.
    |
    */

    'postal_code_country' => strtoupper(trim((string) env('TRACKER_POSTAL_CODE_COUNTRY', 'US'))) ?: null,

    'postal_code_source' => env('TRACKER_POSTAL_CODE_SOURCE', 'https://download.geonames.org/export/zip/'),

    /*
    |--------------------------------------------------------------------------
    | Geocoding Event Addresses
    |--------------------------------------------------------------------------
    |
    | Saving an event places its map pin from the venue address. An address an
    | earlier event already used reuses that pin; otherwise the tracker asks
    | Google (or OpenStreetMap without a Google key), only inside
    | postal_code_country above. Google is asked at most daily_limit times a
    | day (0 = no limit). Results outside bounds ("south,west,north,east", e.g.
    | "24.3,-87.7,31.1,-79.9" for Florida) are thrown away; leave it empty to
    | skip that check.
    |
    */

    'geocode' => [
        'daily_limit' => (int) env('TRACKER_GEOCODE_DAILY_LIMIT', 25),
        'bounds' => env('TRACKER_GEOCODE_BOUNDS'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Navbar Icon
    |--------------------------------------------------------------------------
    |
    | The garrison emblem shown at the top left of every page: a path under
    | public/ or a full URL. Set TRACKER_NAVBAR_ICON to use your own.
    |
    */

    'navbar_icon' => env('TRACKER_NAVBAR_ICON', 'img/icons/troop-tracker-32x32.png'),

    /*
    |--------------------------------------------------------------------------
    | Donor Badge Image
    |--------------------------------------------------------------------------
    |
    | URL of the image displayed on a trooper's profile when they are an active
    | donor. Set TRACKER_DONOR_IMAGE_URL in your .env to customise this. The
    | badge links to TRACKER_DONOR_URL (your forum's upgrades page) when set.
    |
    */

    'donor' => [
        'image_url' => env('TRACKER_DONOR_IMAGE_URL'),
        'url' => env('TRACKER_DONOR_URL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Image Processing Settings
    |--------------------------------------------------------------------------
    |
    | This configuration defines the image processing driver used by the
    | Intervention Image library for handling image uploads and manipulation.
    | Supported drivers include GD (default) and Imagick.
    |
    | "max_upload_kb" is the largest event photo (per file) the app accepts.
    | "large_photo_kb" is the size the System Check expects troopers to be
    | able to upload; it warns when PHP or app limits fall below it.
    |
    */

    'image' => [
        'driver' => env(
            'TRACKER_IMAGE_DRIVER',
            extension_loaded('imagick')
            ? Driver::class
            : Intervention\Image\Drivers\Gd\Driver::class
        ),
        'max_upload_kb' => (int) env('TRACKER_IMAGE_MAX_UPLOAD_KB', 51200),
        'large_photo_kb' => (int) env('TRACKER_IMAGE_LARGE_PHOTO_KB', 51200),
    ],

    /*
    |--------------------------------------------------------------------------
    | Exception Notification Settings
    |--------------------------------------------------------------------------
    |
    | Controls whether admin exception notification emails are sent for
    | unhandled server errors.
    |
    */

    'exception_notifications' => [
        'enabled' => env('TRACKER_EXCEPTION_EMAIL_ENABLED', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Supervisor / Queue Worker Health Check
    |--------------------------------------------------------------------------
    |
    | Controls the staleness thresholds used to detect whether the queue
    | worker process (kept alive by Supervisor in production) is still
    | consuming jobs, and whether admins should be emailed when it goes
    | down for longer than the configured threshold.
    |
    */

    'supervisor_check' => [
        'heartbeat_warn_minutes' => (int) env('TRACKER_SUPERVISOR_WARN_MINUTES', 3),
        'heartbeat_down_minutes' => (int) env('TRACKER_SUPERVISOR_DOWN_MINUTES', 10),
        'email_enabled' => env('TRACKER_SUPERVISOR_EMAIL_ENABLED', false),
        'renotify_after_minutes' => (int) env('TRACKER_SUPERVISOR_RENOTIFY_MINUTES', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Link Preview Crawlers
    |--------------------------------------------------------------------------
    |
    | User agents (matched case-insensitively, anywhere in the header) of the
    | bots that chat apps and social sites send to build a link preview. When
    | one asks for a members-only page that has a public preview (an event),
    | it gets that preview instead of a redirect to the login page.
    |
    */

    'link_preview_crawlers' => [
        'facebookexternalhit', 'Facebot', 'Twitterbot', 'Discordbot', 'Slackbot',
        'WhatsApp', 'TelegramBot', 'LinkedInBot', 'SkypeUriPreview', 'MicrosoftPreview',
        'redditbot', 'Pinterestbot', 'Mastodon', 'Iframely', 'Embedly', 'Google-PageRenderer',
    ],

];
