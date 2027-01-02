# Plugins

Plugins add features to TroopTracker without changing core code. A plugin can listen for app events, run code before or after Hyperdrive messages, add markup to the UI, and ship its own routes, views, migrations, config, settings and Artisan commands.

Plugins are full PHP code that runs with the same access as the app, so only install plugins you trust. They are installed by deploying them (git or Composer) or, when the server allows it, by uploading a zip under Command Staff > Plugins.

Every plugin is **off** until a System Owner enables it (the Plugins page is for System Owners only). Enabling is site-wide.

---

## Managing plugins

- **Admin > Command Staff > Plugins** (administrators only) lists every plugin found, with Enable / Disable / Uninstall buttons and a Settings page for plugins that declare settings.
- From the command line:

```bash
php artisan plugins:list
php artisan plugins:enable <slug>      # also runs the plugin's migrations
php artisan plugins:disable <slug>     # keeps the plugin's data and settings
php artisan plugins:uninstall <slug>   # disables it and deletes its data (asks first)
php artisan plugins:reconcile          # after a deploy: upgrades, turns on waiting plugins, records status
php artisan plugins:packages [--write] # Composer packages enabled plugins need (--write saves them)
php artisan plugins:unmet              # enabled plugins that can't run (deploy.sh uses it)
```

**Enable** first checks the plugin's requirements (see `requires` under [plugin.json](#pluginjson)): the PHP version, PHP extensions, Composer packages, the plugin API version, and any other plugins it needs, which must be installed at the right version and turned on first. If anything is missing nothing runs, and the Plugins page and `plugins:enable` say what is missing; the Plugins page also shows it next to the plugin and greys out Enable. A plugin another enabled plugin needs can't be disabled or uninstalled until that one is turned off. If an enabled plugin's requirements stop being met, for example after a PHP change or because a plugin it needs failed to load, it is skipped with a log warning instead of loaded, and plugins load after the plugins they need.

Then enable runs the plugin's migrations as one unit. If one fails, the migrations that already ran in that attempt are rolled back, the plugin stays disabled, and the Plugins page shows the error. Fix the plugin and enable it again. MySQL can't undo the half-run migration itself, so a plugin migration should start by dropping anything an earlier failed run of it may have left (`Schema::dropIfExists(...)` before `Schema::create(...)`).

**Upgrade** applies a newer version of a plugin's files without touching its settings or data. `tt_plugins.installed_version` is the version whose migrations last ran; when the files are newer, the Plugins page shows the update as pending. `deploy.sh` does this with `php artisan plugins:reconcile` after each deploy (the deploy's `php artisan migrate` already runs enabled plugins' new migrations; reconcile runs any that are left and records the new version). A failed upgrade is rolled back the same way as a failed enable.

Every install, upgrade, enable, disable, uninstall and failure is recorded in `tt_plugin_changes`, with the versions and the migrations that ran.

**Disable** keeps everything, so re-enabling picks up where it left off. **Uninstall** rolls back the plugin's migrations (its `down()` methods drop its tables) and deletes its settings; this cannot be undone. Uninstall deletes the files of a plugin that was uploaded from the app. It leaves the files of a deployed plugin alone, because the next deploy would bring them back.

### Adding and removing plugin files

There are three ways to put a plugin on the server:

- **In this repo:** add the folder under `tracker-app/plugins/` (see `make:plugin`), commit, deploy.
- **Upload a zip** under Command Staff > Plugins > Install a plugin (administrators only).
- **Copy a folder onto the server** into `storage/app/plugins/<slug>`. It shows as "Custom" and, like an upload, survives every deploy, and its `composer.json` packages are installed by the next deploy after you enable it. To update one that is running, put the new version in `storage/app/plugins/.pending/<slug>` (or upload it): it is applied by the next deploy, once its packages are in.

Every deploy keeps each plugin as it was: on, off, or waiting, with its settings and data. The Plugins page shows what the last deploy found for each one (failed, waiting and why), and lists plugins whose files have gone missing; put the files back and the next deploy restores them. See [DEPLOY.md](DEPLOY.md#plugin-packages-on-deploy).

The plugin then appears on the Plugins page as Disabled. To remove one for good, uninstall it first, then delete the folder (or `composer remove`) and deploy.

Enabling or disabling a plugin rebuilds the config and route caches if they are cached, and restarts the queue workers, so the change reaches every request and worker.

A plugin that throws while loading or booting is logged and skipped. It cannot take the site down. It shows as "Failed to load" on the Plugins page.

### Installing from the app

Only System Owners can upload plugins, and nothing needs setting first. An uploaded plugin can run any PHP on the server once it is enabled, so give the System Owner role only to people you trust with that. To turn uploads off, or change the limits:

```dotenv
TRACKER_PLUGINS_ALLOW_UPLOADS=false   # default: true
# Optional:
TRACKER_PLUGINS_UPLOADS_PATH=/path/outside/the/checkout   # default: storage/app/plugins
TRACKER_PLUGINS_MAX_UPLOAD_KB=10240
TRACKER_PLUGINS_MAX_UNZIPPED_KB=51200
TRACKER_PLUGINS_MAX_UPLOAD_FILES=2000
```

The zip holds the plugin folder: `plugin.json` either at the top of the zip or inside one top folder (`greeter/plugin.json`). A local plugin's `namespace` is required, as for any local plugin. The zip may need Composer packages the app doesn't have: they are installed by the next deploy once the plugin is enabled (see [Packages a plugin needs](#packages-a-plugin-needs)). The PHP version, PHP extensions and plugin API it asks for must already match, or the upload is refused and says what is missing. Package names and versions must be plain ones (no `dev-branch#ref` or `@dev`).

Before anything is written, the upload is refused if it:

- is not a zip, or is bigger than the size limit, before or after unzipping, or holds too many files
- has an absolute path, a `..` segment, a backslash or a symbolic link
- has no valid `plugin.json`, or has files outside the plugin folder
- uses the slug of a plugin that came with a deploy or Composer, or is not newer than the uploaded version already installed
- asks for a PHP version, extension or plugin API this server doesn't have, or for an invalid package name or version

Files are unpacked into a temporary folder and moved into place only once every file is written. The plugin is installed **disabled**, so none of its code runs until a System Owner enables it. Each upload is written to the log with the uploader's trooper ID.

Uploaded plugins go to `storage/app/plugins`, outside the git checkout, so a deploy (`git reset --hard`) never removes or overwrites them. The Plugins page lists them with the source "Uploaded".

An update for an enabled plugin that needs Composer packages the site doesn't have yet is not applied right away: it waits in `storage/app/plugins/.pending/<slug>` and the installed version keeps running. The next deploy installs the packages and then applies the update, as below; if the packages can't be installed, the installed version keeps running and the Plugins page says why.

To update an uploaded plugin, upload the newer version. Its `version` must be higher than the installed one. The old files are set aside in `.previous/<slug>`, the new ones are moved in, and, if the plugin is enabled, its new migrations run. If they fail, they are rolled back and the old files are put back, so the site keeps running the old version. Settings and data are kept either way. A disabled plugin's migrations run when it is next enabled.

### Packages a plugin needs

A plugin lists the Composer packages it needs in its own `composer.json` `require` (plus any in `plugin.json` `requires`). Packages are only ever installed by Composer during a deploy, never from a web request, and come from Packagist.

- **Bundled plugins** live in `tracker-app/plugins/` and are found automatically. One with no packages of its own needs nothing else. One that needs outside PHP packages declares them in its own `composer.json`. Enabling it before they are installed marks it **Turns on at next deploy**: the deploy installs the packages and then turns it on (see [DEPLOY.md](DEPLOY.md#plugin-packages-on-deploy)). Cancel shown in its place stops that. Composer resolves every plugin's packages together with the app's, with core packages held at the app's versions, so a plugin can't pull in a version that clashes with the app's.
The app's own `composer.json` never lists a plugin's packages. Removing a plugin and its packages leaves the app booting and its tests passing; only that plugin's features go away.

---

## Where plugins come from

1. **Local folder.** Any folder in `tracker-app/plugins/` that holds a `plugin.json`. Set `TRACKER_PLUGINS_PATH` to use another folder.
2. **Persistent folder.** Plugins uploaded from the app or copied onto the server, in `storage/app/plugins` (`TRACKER_PLUGINS_UPLOADS_PATH`).

If two plugins use the same slug, the first found (the local folder) wins and the other is skipped with a log warning.

---

## Writing a plugin

Start from the generator:

```bash
php artisan make:plugin "Event Weather"                      # plugins/event-weather
php artisan make:plugin "Event Weather" --namespace="Acme\\Weather"
php artisan make:plugin "Event Weather" --composer           # also writes composer.json
```

It writes a working plugin with an example setting, an `EventPosted` listener, a view in the event page slot and a route, then tells you how to enable it. The templates live in `tracker-app/stubs/plugin`. The layout is:

```
plugins/hello/
├── plugin.json
├── config/config.php              # optional, merged into config('plugins.hello')
├── routes/web.php                 # optional, /plugins/hello, plugins.hello.*, signed-in troopers
├── routes/admin.php               # optional, /plugins/hello/admin, plugins.hello.admin.*, administrators and staff officers
├── routes/public.php              # optional, /plugins/hello, plugins.hello.*, anyone
├── resources/views/               # optional, as the hello:: view namespace
├── database/migrations/           # optional, run on enable and by php artisan migrate
└── src/
    └── HelloServiceProvider.php
```

### plugin.json

```json
{
    "slug": "hello",
    "name": "Hello",
    "version": "1.0.0",
    "description": "Says hello.",
    "author": "Your Garrison",
    "namespace": "Acme\\Hello",
    "provider": "Acme\\Hello\\HelloServiceProvider",
    "capabilities": ["events", "forms"],
    "requires": {
        "trooptracker": "^1.0",
        "php": ">=8.2",
        "ext-intl": "*",
        "plugins": { "xenforo": "^1.0" }
    },
    "settings": [
        { "key": "greeting", "label": "Greeting", "type": "text", "default": "Hello" },
        { "key": "api_key", "label": "API key", "type": "secret", "help": "Shown here as help text." }
    ]
}
```

| Field | Required | Notes |
|-------|----------|-------|
| `slug` | yes | kebab-case, unique. Used in URLs, view names and config keys. |
| `provider` | yes | Must extend `App\Plugins\PluginServiceProvider`. |
| `namespace` | yes | PSR-4 namespace for the plugin's `src/` folder. |
| `name`, `version`, `description`, `author` | no | Shown on the Plugins page. |
| `settings` | no | Admin-editable settings (see below). |
| `capabilities` | if it uses those hooks | What the plugin does to the site, shown on the Plugins page and confirmed when it is turned on (see [Capabilities](#capabilities)). |
| `requires` | no | What the plugin needs before it can be turned on. `trooptracker` is the plugin API range it works with (the app's is `App\Plugins\PluginApi::VERSION`, currently 1.0.0); also `php`, `ext-*` and Composer packages, each with a Composer version constraint, and `plugins`, other plugins' slugs with the versions it works with. The plugin's `composer.json` `require` list is checked the same way. |

### Database tables

A plugin's tables are named so they read as the plugin's at a glance and sort next to the core data they belong to:

```
tt_<core entity>_<plugin>[_<things>]
```

- `tt_` like every table, then the **core entity** the rows hang off, singular (`trooper`, `organization`, `event`).
- Then the **plugin slug**, with `-` as `_` (`google_sheets`, `holonet`).
- Then what the rows are, plural, when the plugin has more than one table for that entity.

| Plugin | Table |
|--------|-------|
| Google Sheets | `tt_organization_google_sheets` |
| HoloNet | `tt_trooper_holonet_links`, `tt_trooper_holonet_troops`, `tt_trooper_holonet_grants`, `tt_trooper_holonet_codes` |

Data that belongs to no core entity uses `tt_<plugin>_<things>`. Name the model after the table without the core entity (`HolonetLink` for `tt_trooper_holonet_links`), and foreign keys to the plugin's own tables after that model (`holonet_link_id`). The Discord and XenForo tables (`tt_discord_organization_mentions`, `tt_xenforo_*`) were named before this rule and keep their names, because renaming a table sites already have needs a migration of its own.

### Capabilities

A plugin lists in `capabilities` the hooks that change what the site does, so an administrator can see that before turning it on. The Plugins page shows them under the plugin, and Enable asks first. A hook the plugin did not list refuses to run, and the plugin fails to load with a log error naming the missing capability.

| Capability | Hooks | Shown as |
|------------|-------|----------|
| `middleware` | `addWebMiddleware` | runs on every page request |
| `events` | `listen`, `beforeMessage`, `afterMessage` | reacts when things happen |
| `forms` | `extendForm`, `addPermissionRequestExtension` | adds fields to core forms and permission requests |
| `login` | `addLoginProvider` | adds a way to sign in |
| `donations` | `addDonationSource` | adds donations from another system |
| `club-data` | `addClubSynchronizer`, `setSheetSource` | changes club rosters and costumes |
| `schedule` | `schedule` | runs scheduled tasks |
| `webhooks` | `addWebhook` | receives webhooks from another system |

Slots, System Check rows, notification categories and settings need no capability. This is disclosure and a guardrail, not a sandbox: a plugin is PHP code running with the app's full access, so only install plugins you trust.

### Plugin pages

Pages in `routes/web.php` need a signed-in, verified, active trooper; `routes/admin.php` pages (under `/plugins/<slug>/admin`) also need an administrator or staff officer; only `routes/public.php` pages are open to anyone. Check finer permissions in the controller with a policy. Routes a plugin registers itself in its provider (such as XenForo's account pages) set their own middleware.

### The service provider

Override `registerPlugin()` and `bootPlugin()`. `register()` and `boot()` are final so the loader can catch errors and load the conventional folders for you.

```php
namespace Acme\Hello;

use App\Events\EventPosted;
use App\Messages\Faq\Commands\CreateFaqSection;
use App\Plugins\PluginServiceProvider;

class HelloServiceProvider extends PluginServiceProvider
{
    protected function registerPlugin(): void
    {
        $this->app->bind(Greeter::class, fn () => new Greeter($this->setting('greeting')));
    }

    public function bootPlugin(): void
    {
        // App events
        $this->listen(EventPosted::class, AnnounceEvent::class);

        // Hyperdrive message hooks
        $this->afterMessage(CreateFaqSection::class, function ($message, $section): void
        {
            logger()->info("FAQ section {$section->label} was created");
        });

        // UI slots
        $this->addToSlot('navbar.links', 'hello::nav-link');

        // Anything a normal Laravel provider can do
        $this->commands([SayHelloCommand::class]);
    }
}
```

Inside a plugin, follow the same conventions as core: Hyperdrive messages for business logic, invokable controllers, `declare(strict_types=1)`, and tests.

### Translations

Put the plugin's text in `lang/<locale>/<group>.php` inside the plugin folder, keyed by the English text, with every key in `lang/en`. The loader registers the folder under the plugin's slug, so `__('hello::greetings.Hello there')` works in PHP and Blade, and a Svelte slot can ask for `TranslationService::groups('hello::greetings')`. Put plugin.json's description and setting labels and help in `lang/<locale>/plugin.php`, and pass registered labels as keys (`'hello::plugin.Forum Reply'`). See [LOCALIZATION.md](LOCALIZATION.md#plugins).

### Front-end code

A bundled plugin can ship its own Svelte or TypeScript as `resources/svelte/<slug>.ts`. Vite
builds it with the app (`vite.config.js` adds every such entry), so it can import Svelte and
`$lib` like core code, and shares their chunks. Load it from one of the plugin's views:

```blade
{{-- resources/views/widget.blade.php, added to the page.scripts slot --}}
<div id="hello-widget" data-props="{{ json_encode($props) }}"></div>
@vite('plugins/hello/resources/svelte/hello.ts')
```

Mount components outside the Inertia root (as above) so they work the same on Blade and Svelte
pages. `page.scripts` is only rendered on the first full page load of a Svelte page, so a
component mounted there stays put while Inertia changes pages. Text comes in through the props
(`TranslationService::groups('hello::widget')`) and goes through `translate()` from
`$lib/translate`, since the page's `lang` prop doesn't have the plugin's groups. Vitest runs
`plugins/*/tests/js/**/*.test.ts` and `npm run check` covers the plugin's files. Uploaded plugins
aren't built, so this is for plugins in `tracker-app/plugins/` only. An npm package the plugin's
front end imports goes in the app's `package.json`, since the app builds it; unlike a Composer
package, every site installs it whether or not the plugin is on, so keep such packages small. The Ask plugin is
an example (it uses `@laravel/stream-svelte` to read its streamed answers).

---

## Hooks

### App events

| Event | Fired when |
|-------|-----------|
| `App\Events\EventPosted` | An event is posted and troopers have been notified (created open, or a draft is opened). |
| `App\Events\EventDetailsChanged` | An event's name, times, venue, address or comments change. Has `$changed_fields`. |
| `App\Events\EventClosed` | `tracker:close-events` closes an event that has ended. |
| `App\Events\TrooperSignedUp` | A trooper signs up for a shift, or signs back up after being removed. Has `$signup` (an `EventTrooper`). |
| `App\Events\TrooperSignupStatusChanged` | A signup's status changes afterwards (going, stand-by, cancelled, attended...). Has `$signup` and `$previous_status`. |
| `App\Events\TrooperMembershipApproved` | Command staff approve a trooper's membership. Has `$trooper`. |
| `App\Events\TrooperRequestApproved` | Command staff approve a request to join an organization. Has `$trooper_request`. |
| `App\Events\TrooperPermissionsApproved` | Command staff approve a role or moderator change. Has `$permission_request`. |
| `App\Events\AwardGranted` | An award is given to a trooper. Has `$award_trooper`. |
| `App\Events\AwardRevoked` | An award is taken back. Has the soft-deleted `$award_trooper`. |

All of these fire after the database transaction commits, so a listener never sees work that is later rolled back.

`App\Events\EventWatchChanging` is different: it fires (with `Event::until()`) just before a trooper starts or stops watching an event, and has `$event`, `$trooper` and `$watching`. Return `false` from a listener to stop the change, and flash the reason. The XenForo plugin uses it to keep the forum thread subscription in step.

Plugins can also observe core models directly (`Event::observe(MyObserver::class)` in `bootPlugin`), for changes no app event covers.

Listeners registered with `$this->listen()` run in the same process as the code that fired the event. If one throws, the error is logged and reported and the event carries on without it, so a plugin failure never breaks the core flow; for `EventWatchChanging` a failing listener does not stop the change. Make a listener `ShouldQueue` when it calls something slow or flaky, so the queue retries it. More events are easy to add: create the class in `app/Events/` and dispatch it where the thing happens.

### Hyperdrive message hooks

Every Hyperdrive message fires `Hyperdrive\Events\MessageHandling` before `handle()` and `Hyperdrive\Events\MessageHandled` after it returns (after the commit for transactional messages). `beforeMessage()` and `afterMessage()` filter these by message class; pass `Hyperdrive\Message::class` to see every message. These callbacks are not isolated: an error in one stops the message, like an error in the message itself.

### UI slots

Core Blade views render slots with `@pluginSlot('name')`. A slot entry is a view, rendered with the host view's variables plus the entry's `$data`. Pass `when` to show it conditionally, and `order` to sort it.

```php
$this->addToSlot(
    'events.display.sections',
    'hello::event-panel',
    data: fn (array $context) => ['count' => Greeting::forEvent($context['event'])->count()],
    when: fn (array $context) => auth()->check(),
    order: 50,
);
```

| Slot | Where | Variables |
|------|-------|-----------|
| `navbar.brand` | Main navbar, beside the site icon and Home link, at every width; everyone. Room for one small badge. | |
| `navbar.start` | Main navbar, first of the links, before Events; signed-in active troopers only. For something that should stand out for a while. Render `<x-nav-link>` items. | |
| `navbar.compact` | Main navbar on phones and narrow windows only, beside the menu button rather than inside the folded menu; signed-in active troopers only. Room for one short `<x-nav-link>`; pair it with a `navbar.start` item hidden on narrow screens (`d-none d-lg-flex`). | |
| `navbar.links` | Main navbar, before Help. Render `<x-nav-link>` items. | |
| `navbar.member-links` | Main navbar, before Command Staff; signed-in troopers who aren't denied or pending only. Render `<x-nav-link>` items. | |
| `navbar.notifications` | Inside the bell's dropdown, under its heading; signed-in troopers only. Render a section with `dropdown-item` links; pair it with `addBellCount` so the badge counts it too. | |
| `footer.clubs` | Page footer, end of the Star Wars Clubs column; everyone. Render `<li class="my-2"><a ...></a></li>` items. | |
| `footer.links` | Page footer, end of the Contribute column; everyone. Render `<li class="my-2"><a ...></a></li>` items. | |
| `footer.credits` | Page footer, end of The Obsidian Slicers column, before the blurb; everyone. Render `<li class="my-2">` items. | |
| `footer.bottom` | Page footer, the very bottom, full width, below the Logged in as bar; everyone. Render your own block (a `container-fluid` row). | |
| `admin.dashboard.cards` | Command Staff dashboard. Render `<x-dashboard-card>` items. | |
| `events.display.sections` | Event page, below the shifts. | `$event` |
| `events.display.discussion` | Event page, at the bottom, below the photos. | `$event` |
| `events.display.share-buttons` | Event page, share button group, before the watch toggle. Render buttons. | `$event` |
| `admin.events.form.fields` | Event create and edit forms, Miscellaneous section. Pair with `extendForm(PluginForms::EVENT_UPDATE)`. | `$event` |
| `admin.organizations.update.fields` | Organization edit form, inside the `<form>`. Pair with `extendForm`. | `$organization` |
| `service-records.trooper.badges` | Service record, under the trooper's name. | `$trooper` |
| `service-records.trooper.summary` | Service record, Service Summary card, below the troop and hour totals. | `$trooper`, `$service_summary` |
| `service-records.trooper.actions` | Service record, in the button group at the top right. Render buttons. | `$trooper` |
| `service-records.trooper.history` | Service record, History tab, below the trooper's shifts. | `$trooper` |
| `service-records.trooper.donations` | Service record, Donations tab, above the local donation records. | `$trooper` |

Svelte pages have slots too. Their names are listed in `App\Plugins\PluginSlots::SVELTE_SLOTS`; the server renders them to HTML on every Inertia request and the page shows them with `<PluginSlot name="..." />` (`resources/svelte/lib/components/PluginSlot.svelte`). The views get `$request` and `$actor` (the signed-in trooper) instead of page variables. The markup is inserted as plain HTML, so `<script>` tags in it do not run; use links and forms.

| Svelte slot | Where |
|-------------|-------|
| `account.profile.sections` | Account page, Profile tab, below the details. |
| `account.pending.sections` | Pending Membership page, below the notice. |
| `admin.troopers.approvals.sections` | Trooper Approvals page, below the requests. |
| `admin.event-types.update.sections` | Update Event Type page, below the form. The type is `$request->route('event_type')`. |

To add a slot to another Svelte page, add its name to `SVELTE_SLOTS` and drop `<PluginSlot name="..." />` where it should appear.

#### Page slots

Every page has four page slots, with no core edit needed:

| Page slot | Where |
|-----------|-------|
| `page.head` | Inside `<head>`, after the stylesheets. On Svelte pages, only on the first full page load. |
| `page.top` | At the top of the page content (flash messages show as toasts over the page). |
| `page.bottom` | Below the page content. |
| `page.scripts` | End of `<body>`. On Svelte pages, only on the first full page load. |

`page.top` alone shows on every page. Add a route name after a colon to target pages: `page.top:events.display` shows only on the event page, and `page.top:events.*` on every route whose name starts with `events.`.

```php
$this->addToSlot('page.bottom:events.display', 'hello::event-footer');
$this->addToSlot('page.head', 'hello::styles');
```

On Blade pages the views get the page's variables. On Svelte pages, `page.top` and `page.bottom` come with each page change through `plugin_slots` and get `$request` and `$actor`, as other Svelte slots do. Find a page's route name with `php artisan route:list`.

A slot view that throws is logged and left out of the page.

Views can also check whether a plugin is on: `@pluginEnabled('discord') ... @endpluginEnabled`.

### Form fields

To add an input to a core form, render it through the form's slot and register its rules and save step with `extendForm()`. Core merges the rules into its form request, and calls `saved` right after it saves, in the same database transaction, so a failure rolls both back.

```php
$this->addToSlot('admin.organizations.update.fields', 'hello::org-field', fn (array $c) => [
    'value' => HelloSetting::for($c['organization']->id),
]);

$this->extendForm(PluginForms::ORGANIZATION_UPDATE,
    rules: ['hello_value' => ['nullable', 'string', 'max:64']],
    saved: fn (Organization $organization, array $validated) => HelloSetting::store($organization->id, $validated['hello_value'] ?? null),
);
```

Forms that support this are listed as constants on `App\Plugins\PluginForms`: the organization edit form (`ORGANIZATION_UPDATE`) and the event create and edit forms (`EVENT_UPDATE`, saved by the `UpdateEventDetails` message; `saved` gets the event and the validated input, so check your own keys are present). Give your inputs names that are not event or organization columns, such as a `hello_` prefix.

### Editor smilies

`$this->setEditorSmilies(fn () => [['title' => 'Smile', 'code' => ':)', 'image_url' => 'https://...']])` puts a smilies button on the toolbar of the Svelte markdown editors that offer it (such as the event Comments on the Command Staff event page). Picking one inserts its `code`. The callback runs only when an editor is shown, so cache anything slow. Rows without a code or picture are skipped. One plugin's smilies are offered at a time, and no capability is needed.

### System Check rows

`$this->addBellCount(fn (Trooper $trooper): int => ...)` adds to the navbar bell's badge, for unread things elsewhere (the XenForo plugin counts forum alerts). It runs each time the bell is drawn, so cache it; a count that throws adds nothing and is logged. Show what it counts with the `navbar.notifications` slot.

`$this->addSystemCheck('Hello API key', fn () => filled($this->setting('api_key')))` adds a row to Command Staff > System Check under "Plugins". Return `true` (pass), `false` (warn) or a `SystemCheckResult`. The Plugins group also shows a failure for any enabled plugin that did not load.

### Webhooks

`$this->addWebhook('hello', HelloWebhookController::class, 'hello')` adds `POST /webhooks/hello`, named `webhooks.hello`. Only that route skips the CSRF check and the trooper setup redirects; nothing else under `/webhooks/` does. Check the sender yourself (a shared secret header, a signature). Needs the `webhooks` capability.

### Web middleware

`$this->addWebMiddleware(EnsureSomething::class)` runs a middleware on every web request, after core's own. Skip routes that must stay open (login, logout, webhooks) inside the middleware. If the middleware throws before passing the request on, the error is logged and the request carries on without it, so a plugin outage (for example the forum being down) can't take every page down. Responses it throws on purpose, such as `abort(403)` or a redirect, still apply, and errors from later in the request are not caught.

### Scheduled tasks

```php
$this->schedule(function (Schedule $schedule): void {
    $schedule->command(SyncUsersCommand::class)->hourly();
});
```

adds tasks to Laravel's scheduler. They run only while the plugin is enabled.

### Donation sources

Donations recorded somewhere else, such as paid forum subscriptions, can count toward a trooper's donation months, total donated and donor milestones. Implement `App\Contracts\DonationSource` and register it with `$this->addDonationSource(MySource::class)`.

- `summariesFor(array $trooper_ids)` is called by the achievement recalculation, one chunk of troopers at a time. Return `App\Support\DonationSummary` objects keyed by trooper ID (`month_keys` as `'Y-m' => true`, `total`, `is_active`). A fresh instance is made for each run, so it can fetch once and reuse the result for every chunk.
- `summaryFor(Trooper $trooper)` gives the live numbers on one trooper's service record. `is_active` shows the active donor badge.
- `monthTotal()` is everything donated this calendar month, for the support goal widget. Return null when it couldn't be fetched, so the widget doesn't cache a passing outage. When the sources total more than zero, the widget shows their total instead of local donation records.

Months from every source and from local donation records are merged, so a month counts once; totals add up.

### Permission requests

The Request Permissions page can ask for more than a role change, such as forum user groups. Implement `App\Contracts\PermissionRequestExtension` and register it with `$this->addPermissionRequestExtension(MyRequests::class)`. Each extension has a `key()` and:

- `formSection($trooper)` returns the HTML for its part of the form, or `''` to show nothing. Name its inputs `extensions[<key>][<field>]` (or `[<field>][]` for a list); the page sends them back on submit.
- `rules()` gives Laravel rules per field, without the `extensions.<key>.` prefix, and `validate($validator, $trooper, $input)` runs any cross-field checks. Add errors as `extensions.<key>.<field>`.
- `requestsChange($input)` says whether the input asks for anything, so a request can be just the extension's change.
- `store($permission_request, $input)` saves the request's part in the plugin's own table.
- `summary($permission_request)` returns label => value lines for the pending request list and the email.
- `approve($permission_request)` applies it. It runs inside the approval's transaction; throw `App\Exceptions\PermissionApprovalException` to roll back the whole approval and show the message.

### Login providers

Troopers can sign in through another site, such as a forum. Core has Google built in. A plugin adds one by implementing `App\Contracts\LoginProvider` and calling `$this->addLoginProvider(MyLogin::class)`, and it registers a Socialite driver named after the provider's `key()` (`Socialite::extend('myforum', ...)`).

- `key()` is the driver name, the `{provider}` in `/oauth/{provider}` and `/oauth/{provider}/callback`, and the value stored in `oauth_logins.provider`. Lowercase letters, digits, `-` and `_`.
- `name()` and `iconUrl()` make the "Login with …" and "Sign Up with …" buttons. A provider shows only while `isConfigured()` is true.
- `isRequired()`: while a configured provider is required, it is the only way in. Email/password login and sign-up, and every other provider, are turned off, and the login page says "You must use {name} to login."
- `refusal($socialite_user)` returns a message to turn someone away (a ban, for example), or null.
- `syncTrooper($trooper, $socialite_user)` runs after a successful sign-in, for example to copy the email address.
- `missingEmailRoute()` is where someone whose account has no email address is sent.

### Notification categories

`$this->addNotificationCategory('forum_reply', 'Forum Reply')` adds a row to the account page's notification preferences, which troopers can turn on or off per channel like core's own. Use the same value as the notification's `$notification_category` (notifications extend `App\Notifications\BaseNotification`). Pass `for_command_staff: true` to show it to administrators and moderators only, or `administrator_only: true` for administrators only.

### Club synchronizers

A club synchronizer keeps one club's roster and costumes in step with the club's own records, and can also check a member ID at sign-up. Administrators pick one per club in the **Roster sync** field on the organization page, and `tracker:synchronize-organizations` runs them weekly. The built-in clubs (501st Legion, Rebel Legion, Mandalorian Mercs, Dark Empire, Droid Builders, Saber Guild) are registered the same way a plugin's are, in `App\Services\Synchronizers\BuiltInClubSynchronizers`.

Register one with `$this->addClubSynchronizer('my-club', 'My Club', MyClubSync::class)`. The key is what the club stores, so keep it stable once clubs use it; a key that is already taken stops the plugin loading. The class gets the club as its `organization` constructor argument and implements one or both of:

- `App\Contracts\SynchronizerInterface`: `run()` does the sync.
- `App\Contracts\MemberLookupSource`: `lookupMember()` returns an `App\Contracts\MemberLookupInterface` for sign-up, or `null`.

Extending `App\Services\Synchronizers\BaseOrganizationService` gives both, plus helpers for reading sheets through the sheet source, matching troopers and recording costumes. A synchronizer can also read anything else, such as a club's own API.

When the plugin is off, its clubs keep their choice. The sync skips them with a warning, sign-up has no lookup, and the organization page shows the choice as not available.

### Sheet source

The club synchronizers (`tracker:synchronize-organizations`) and the sign-up member lookups read roster spreadsheets through `App\Contracts\SheetSource`. Its `rows($organization, $sheet_name)` returns every row of one sheet, header included, or `null` when the organization has no spreadsheet; throw `App\Exceptions\SheetUnavailableException` when it can't be read, so the run is skipped instead of treated as empty. Register it with `$this->setSheetSource(MySheets::class)`. A site has one source; without one, the syncs that need a sheet read nothing.

### Settings

Each entry in `settings` becomes a field on the plugin's Settings page. Give settings the same `group` to show them together in a section under that name (Galactic Holidays has one per holiday); settings without a group show without a heading. Types: `text`, `url`, `email`, `number`, `boolean`, `secret`. Values are validated by type, and stored encrypted in `tt_plugins.settings`. A `secret` is never shown back; leaving it empty keeps the saved value. Read settings with `$this->setting('key')` in the provider, or `app(PluginManager::class)->setting('slug', 'key')` elsewhere.

#### Settings backed by `.env`

A setting can fall back to a value from the server's environment. Read the environment variable in the plugin's `config/config.php`, under the setting's key, and the framework does the rest:

```php
// config/config.php
return [
    'webhook_url' => env('HELLO_WEBHOOK_URL'),
    'is_loud' => (bool) env('HELLO_LOUD', false),
    'prefixes' => ['open' => env('HELLO_PREFIX_OPEN')],
];
```

```json
{ "key": "webhook_url", "label": "Webhook URL", "type": "secret" },
{ "key": "is_loud", "label": "Loud", "type": "boolean", "default": true },
{ "key": "prefix_open", "config": "prefixes.open", "label": "Open", "type": "text" }
```

Give a setting `"config"` (a dot path under the plugin's config) when its config entry has another name. Each setting's value, in the form and from `setting()`, is the first of:

1. the value saved on the Settings page, `false` and `0` included;
2. the value in the plugin's config, when it isn't `null` or empty, cast to the setting's type;
3. the `default` in plugin.json.

- Only call `env()` in `config/config.php`, never in plugin code. After `php artisan config:cache` Laravel no longer reads `.env`, so `env()` elsewhere returns `null`; the config values are cached and keep working.
- The framework reads the config as the plugin loaded it, so a provider that writes its saved settings over its own config (as XenForo does) doesn't hide the `.env` value behind them.
- The Settings page fills each field with its current value and says when it comes from the server's environment. A `secret` from `.env` stays hidden: the field is blank and only says it is set there.
- Saving the page stores only the fields the admin changed. A field left as it was shown (an `.env` value or the default) stays unsaved, so it keeps following `.env` and the default. Emptying a saved `text`, `url`, `email` or `number` field removes the saved value, and the setting goes back to `.env` or the default. A saved `boolean` stays saved: switch it to match `.env` instead.
- A disabled plugin's config isn't loaded, so its Settings page shows only saved values and defaults until the plugin is enabled. Saving it then doesn't store the defaults it showed.
- `PluginManager::savedSettings('slug')` returns only what was saved on the page, and `environmentValue('slug', $setting)` the config value, for code such as an "import from .env" command that needs to tell them apart.

### When the plugin is enabled

Override `pluginEnabled()` in the provider to run something each time the plugin is turned on (from the Plugins page or `plugins:enable`), after its migrations and boot. A failure there is logged and does not stop the plugin from being enabled. The XenForo plugin uses it to copy its `.env` values onto its settings page.

### When plugin code fails

Plugin code that only adds to a page or reacts to something is isolated: a failure is logged and reported, and the rest of the request carries on. That covers loading and booting the plugin, slots, app event listeners, web middleware, System Check rows, `pluginEnabled()`, donation sources on the service record and support pages, and permission request sections and summaries. Scheduled tasks are isolated by the scheduler.

Plugin code that is part of a change still stops the change when it fails, so nothing is half saved: `extendForm()` save callbacks, `beforeMessage()` / `afterMessage()`, permission request validation, storing and approval, donation sources while a trooper's rank is recalculated, and club synchronizers (each club's sync fails on its own).

---

## Bundled plugins

These plugins ship in `tracker-app/plugins`. Each has a README covering what it does, how to configure it, what it adds and how to run its tests. The sections below add how each one moved out of core.

| Plugin | Purpose | README |
|--------|---------|--------|
| Analytics (`analytics`) | Shows how members use the site through PostHog, Microsoft Clarity or both: pages, clicks and session recordings, with page text hidden and troopers known only by id and role | [README](../tracker-app/plugins/analytics/README.md) |
| Ask (`assistant`) | A navbar help drawer: Claude answers members' questions from the FAQ and the tracker's settings and links the right page | [README](../tracker-app/plugins/assistant/README.md) |
| Discord (`discord`) | Announces newly posted events in a Discord channel, mentioning the hosting organization's role | [README](../tracker-app/plugins/discord/README.md) |
| Galactic Holidays (`galactic-holidays`) | Takes over the look of the site for a day at a time, in the site's own time zone: April Fools' Day (a starship console), 501st Day (May 1), May the Fourth, Revenge of the Fifth, the 50th anniversary of Star Wars (May 25, 2027) and Life Day (November 17). Each day has its own switch and preview | [README](../tracker-app/plugins/galactic-holidays/README.md) |
| Google Sheets (`google-sheets`) | Lets the club synchronizers and member lookups read a club's roster from a Google Sheet | [README](../tracker-app/plugins/google-sheets/README.md) |
| HoloNet (`holonet`) | Links garrison trackers, so a trooper's service record shows troops done on other trackers | [README](../tracker-app/plugins/holonet/README.md) |
| Of Our Own (`of-our-own`) | A public reader for the novel *Of Our Own*, chapter by chapter with a bookmark, open to anyone signed in or not | [README](../tracker-app/plugins/of-our-own/README.md) |
| Sentry (`sentry`) | Sends server and browser errors to Sentry | [README](../tracker-app/plugins/sentry/README.md) |
| Wrapped (`wrapped`) | A Star Wars themed, animated recap of each trooper's year, opening in December, with a yearly notification and past years to watch again | [README](../tracker-app/plugins/wrapped/README.md) |
| XenForo (`xenforo`) | Forum login, user sync, event threads and replies, forum notifications and forum donations | [README](../tracker-app/plugins/xenforo/README.md) |

---

## Example: the Discord plugin

`tracker-app/plugins/discord` announces newly posted events in Discord. It used to be core code; core no longer knows Discord exists. It shows the full pattern:

- a `secret` setting with a fallback to `DISCORD_WEBHOOK_URL` in `config/config.php`
- a bound service (`DiscordNotifier`) and a listener on `EventPosted`
- its own table (`tt_discord_organization_mentions`), created by a plugin migration
- a field on the organization edit form (`admin.organizations.update.fields` slot + `extendForm`)
- a System Check row (`addSystemCheck`)
- a plugin migration that copies data out of a core column without changing core tables

### Turning Discord on

Discord is off until you enable it. Sites that used Discord before it became a plugin must do this once after deploying:

```bash
php artisan plugins:enable discord
```

or use **Command Staff > Plugins > Enable**.

### The organization mentions move

Each organization's Discord mention used to live in core's `tt_organizations.discord_mention`. The move happens in two steps, each owned by whoever owns the data:

1. **The plugin copies.** Enabling it runs its migration, which creates `tt_discord_organization_mentions` and copies every non-empty value into it. The plugin never changes core tables, and core no longer reads or writes the old column. Uninstalling drops only the plugin's table; enabling again copies from the old column once more.
2. **Core drops the column.** The core migration `2026_11_06_000001_drop_plugin_columns_from_core_tables` drops `tt_organizations.discord_mention` (and the old XenForo columns below). Before dropping, it copies any value the plugin table is missing. If a site has mentions but never enabled the plugin, it refuses to run rather than lose them.

A fresh database seeded with the Florida Garrison data no longer gets mentions from the core seeder. With the plugin enabled, seed them from the plugin:

```bash
php artisan db:seed --class="TroopTracker\Plugins\Discord\Database\Seeders\FloridaGarrisonMentionSeeder"
```


---

## The XenForo plugin

`tracker-app/plugins/xenforo` holds the whole XenForo forum integration. Core code no longer refers to XenForo, apart from the FAQ text. It has:

- the settings page: forum URL and name, API key and user, OAuth client, webhook secret, and **Require a linked forum account**
- the XenForo API client (`TroopTracker\Plugins\Xenforo\Services\XenforoService`) and its config, `config("plugins.xenforo.*")`
- the Forum link in the navbar (`navbar.member-links` slot)
- the user sync (`xenforo:sync-users`, hourly, and `xenforo:sync-user`)
- the account link pages (`/account/xenforo`, `/account/xenforo/required`) and the two checks that run on every request while a linked account is required: send unlinked troopers to the link page, and log out banned forum users
- XenForo login: the login provider (`XenforoLoginProvider`, key `xenforo`) and its Socialite driver, including the ban check at sign-in, keeping the trooper's email in step with the forum, and **Require a linked forum account** making the forum the only way to sign in
- event forum threads: a thread is opened when an event is posted (unless "Create XenForo Thread" is set to No on the event form), kept up to date when the event or its roster changes, moved to the archive forum when the event closes, and deleted with the event
- the event page's Forum Comments section, reply box (`events.forum-reply`), forum attachments (`events.forum-attachment`), the View Forum Post button, and forum smilies in the event comments editor
- watching an event also watches its forum thread
- the forum webhook (`/webhooks/xenforo`) and the "new forum reply" and "notify command staff" notifications, with their two notification preference categories (`event_forum_post`, `forum_post_command_staff`; stored preferences keep working)
- optional forums per event type (event forum and archive forum), in a Forum section on the Update Event Type page, saved by `plugins.xenforo.admin.event-types.forum` into `tt_event_type_xenforo_forums`; each one set wins over the hosting organization's forum of the same kind
- each organization's forum settings (event forum, archive forum, and the active, reserve and retired user groups), on the organization edit form; stored in `tt_xenforo_organization_forums`, copied from the old `tt_organizations` columns on enable (core has since dropped them). `FloridaGarrisonForumSeeder` seeds the Florida Garrison values
- forum groups on the Request Permissions page (a permission request extension, key `xenforo`); requested groups are stored in `tt_xenforo_permission_request_groups`, copied from the old `tt_permission_requests.forum_groups_to_add` and `forum_groups_to_remove` columns on enable (core has since dropped them)
- forum upgrades as a donation source (donation months, total donated, donor milestones, the active donor badge and the support goal widget's monthly total), plus the service record's forum group banners, Forum Profile button and upgrade history table

**Event thread titles start with the date**: `2026/03/14 Sat - Hospital Visit`, not just `Hospital Visit`. XenForo can't sort threads by an event's date, but it can sort a forum by title, so setting the event forum's default sort to title, ascending, lists upcoming events soonest first. The title is set when the thread is created and rewritten each time the thread is brought up to date (`UpdateEventThreadJob`), so a changed date or name reaches the forum. An event whose name already starts with its date (`11/14 Parade`, `Sat, Nov 14 - Parade`) keeps its name as the title, so the date isn't shown twice. Only the event's own date counts: if the event moves, or the name starts with another date (`May 4th Celebration` on another day), the date goes in front.

**Require a linked forum account** only applies while the plugin is enabled. With the plugin off, the site runs without XenForo: the XenForo login button is hidden, email and Google login work, and nobody is sent to the link page.

Settings saved on its page win over the matching `.env` values (`XENFORO_*`, `TRACKER_REQUIRE_XENFORO`), which stay as the fallback until saved, and show on the settings page until then. Enabling the plugin copies those `.env` values onto the settings page, skipping anything already saved, so the `.env` lines can be removed afterwards. Run `php artisan xenforo:import-env` to copy them again (for example after editing `.env`), or `xenforo:import-env --force` to replace saved settings too. The `.env` names haven't changed; they are now read by the plugin's `config/config.php` instead of core's `config/services.php` and `config/tracker.php`. `XenforoTestThreadSeeder` (posts a test thread) moved to the plugin too:

```bash
php artisan db:seed --class="TroopTracker\Plugins\Xenforo\Database\Seeders\XenforoTestThreadSeeder"
```

Each event's thread lives in the plugin's `tt_xenforo_event_threads` table. Enabling the plugin copies `tt_events.thread_id`, `post_id` and `create_forum_thread` there when a site still has those columns. Core dropped them in `2026_11_06_000001_drop_plugin_columns_from_core_tables`, so the Florida Garrison legacy event import no longer brings over thread IDs.

Sites that use XenForo must enable the plugin right after deploying. Until then the user sync stops and a linked forum account is not required:

```bash
php artisan plugins:enable xenforo
```

---

## The Google Sheets plugin

`tracker-app/plugins/google-sheets` is the sheet source for the clubs whose rosters are Google Sheets (Rebel Legion, Droid Builders, Saber Guild and Mandalorian Mercs lookups). It has:

- the Google Sheets API client, with retries on transient Google errors
- the **Google Sync Sheet ID** field on a club's organization form, stored in `tt_organization_google_sheets` (copied from the old `tt_organizations.sync_sheet_id` column on enable when a site still has it; core dropped it in `2026_11_06_000002_drop_sync_sheet_id_from_organizations`)
- the **Service account credentials file** setting, `google-credentials.json` in `tracker-app` by default
- a System Check row for the credentials file
- `ClubSheetsSeeder`, which stores the known clubs' sheet IDs:

```bash
php artisan db:seed --class="TroopTracker\Plugins\GoogleSheets\Database\Seeders\ClubSheetsSeeder"
```

The plugin declares `google/apiclient` in its own `composer.json`; the app does not require it. When a site enables it, the next deploy installs the package and turns the plugin on. Without the package, its tests are skipped. CI installs it before running the tests.

Google Maps geocoding of event addresses stays in core (`GeocodeEvent`, `GoogleService`, `GOOGLE_MAPS_API_KEY`).

Sites that sync clubs from Google Sheets must enable the plugin (Admin > Plugins, or `php artisan plugins:enable google-sheets`) and deploy once, or those syncs read nothing.

---

## The Sentry plugin

`tracker-app/plugins/sentry` sends errors to [Sentry](https://sentry.io), so they can be fixed before anyone reports them. It is optional: core's exception emails (`TRACKER_EXCEPTION_EMAIL_ENABLED`) work without it.

- **Server errors.** Core's exception handler logs every unhandled 5xx with `Log::error(..., ['exception' => $e])` and then stops Laravel's other reporters, so the plugin listens for `MessageLogged` (the `events` capability) and sends each exception logged at error level or above. That covers web requests, queued jobs, console commands, plugin failures and anything passed to `report()`. Messages logged without an exception, and warnings, are not sent.
- **Browser errors.** With a Browser DSN, every page loads Sentry's browser SDK through the `page.head` slot. It reports uncaught errors and unhandled promise rejections on Blade and Svelte pages. Ad blockers block Sentry's CDN, so the plugin hosts the bundle itself, as [Sentry recommends](https://docs.sentry.io/platforms/javascript/troubleshooting/#self-hosting-cdn-bundles): `resources/js/browser-sdk-<version>.min.js` is Sentry's `bundle.min.js` byte for byte, served at `/plugins/sentry/browser-sdk-<version>.js` (a public route, cached for a year) with its integrity hash on the script tag. To upgrade, download the new `bundle.min.js` to that folder, delete the old file and update `BROWSER_SDK_VERSION` and `BROWSER_SDK_INTEGRITY` in `SentryServiceProvider`; a test fails if the file and the hash don't match.
- **Tunnel.** Ad blockers often block sentry.io. With **Send browser errors through this site** on (the default), browsers post to `POST /webhooks/sentry` (the `webhooks` capability), which forwards an envelope only when its DSN is the Browser DSN, and only to that DSN's own Sentry host. It refuses bodies over 1 MB and allows 60 a minute per IP address.
- **What is sent.** A trooper's id, never their name, email, IP address, cookies or form input. The server SDK runs without Sentry's default integrations (Laravel already handles PHP errors), with no request bodies, and drops the function arguments PHP keeps on stack frames, since they can hold member data.
- A System Check row for the server DSN.

Settings: **Server DSN**, **Browser DSN** (the same project or a separate one), **Environment** (defaults to `APP_ENV`) and the tunnel. Each DSN and the environment fall back to `SENTRY_DSN`, `SENTRY_BROWSER_DSN` and `SENTRY_ENVIRONMENT` in `.env`.

The plugin declares `sentry/sentry` (the plain PHP SDK, not `sentry/sentry-laravel`, which Laravel would load on every site that has the package) in its own `composer.json`. When a site enables it, the next deploy installs the package and turns the plugin on. Without the package, its tests are skipped.

---

---

## The HoloNet plugin

Garrisons run their own trackers. The HoloNet plugin (`holonet`), named after the Star Wars galaxy-wide network, lets a trooper link their account on another garrison's tracker, so their service record here also shows the troops they did there. There is no central server: every tracker is equal, and each link is made by the trooper.

**What a trooper sees.** Profile > HoloNet (also a button on their own service record) lists their links. To add one they pick a tracker, sign in there with their normal login, and press Allow. Their service record here then shows "HoloNet", "All-Time Troops" and "All-Time Hours" in the Service Summary, and a "Troops from the HoloNet" table under History. A troop that overlaps one recorded here, or one from another linked tracker, counts once. Linked troops never count toward this tracker's reports, leaderboards, awards, achievements or club credit. A trooper can link as many trackers as they like, and unlink any of them; unlinking removes the copied troops.

**What is shared.** Only attended shifts of closed events recorded on that tracker: event name, type and venue, shift times, costume, the clubs credited, and whether the trooper was a handler. Never emails, phones, legal names, contacts or other troopers. A tracker only shares troops it recorded itself, never ones it copied from another tracker. Troopers under 18 (or with a guardian) can't link or allow a link. Under "Trackers that can see your history here" a trooper can remove another tracker's access; that tracker then removes the copy on its next refresh.

**Which trackers can link.** `plugins/holonet/trackers.json` in this repository lists the supported trackers (name and HTTPS address). A garrison joins with a pull request adding its tracker. Each tracker reads that list from GitHub (cached for a day, or from the **Tracker list URL** setting) plus the copy bundled with the plugin. Links only work between trackers on the list, and a trooper is only ever sent back to the tracker that asked. The System Check row "Linked trackers: this tracker is on the list" warns while this tracker is missing from it.

**How it works.** It follows the OAuth authorization code flow with PKCE:

1. The trooper's tracker checks `GET /plugins/holonet/instance` on the other tracker. If HoloNet isn't turned on there, or it doesn't share history, the trooper gets a message instead of a page that doesn't exist.
1. The trooper's tracker sends them to `/plugins/holonet/authorize` on the other tracker with its own address, its callback (`/plugins/holonet/callback`), a random `state` and a `code_challenge`.
2. After Allow, the other tracker sends them back with a one-time code (valid for 5 minutes, stored hashed).
3. The trooper's tracker swaps it at `POST /webhooks/holonet/token` (with the PKCE verifier) for an access key that only reads that trooper's history. Only a hash of the key is kept on the sharing side.
4. It reads `POST /webhooks/holonet/history` with the key as a Bearer token, right away, every night between 4:00 and 5:00 (`php artisan holonet:refresh-links`), and when the trooper presses Refresh. The copy is replaced whole each time. If the other tracker can't be reached the old copy stays; if it refuses the key, the copy is removed.
5. Unlinking calls `POST /webhooks/holonet/revoke`, so the other tracker forgets the key.

**Trying it locally.** A link only works between two trackers that are both on the list, at the addresses in their `APP_URL`. A copy running at `http://localhost:8000` is not the Florida tracker, so it offers Florida, and Florida refuses it; the HoloNet page warns when this tracker isn't on the list. To try it, run two copies (for example on ports 8000 and 8001, with separate databases), put a list such as `{"trackers": [{"name": "Local A", "url": "http://localhost:8000"}, {"name": "Local B", "url": "http://localhost:8001"}]}` in `public/holonet-trackers.json` of one of them, and set **Tracker list URL** on both to that file's address. Plain `http://` addresses are only accepted when `APP_ENV` is `local` or `testing`.

**Rate limits.** Every limit is in `plugins/holonet/config/config.php` (with a `HOLONET_LIMIT_*` .env override); a tracker over a limit gets HTTP 429 with `Retry-After`.

| What | Default |
|------|---------|
| Code exchanges (`/webhooks/holonet/token`) | 30 a minute per IP address |
| History reads (`/webhooks/holonet/history`) | 60 a minute per access key, 300 a minute per IP address |
| Unlink notices (`/webhooks/holonet/revoke`) | 30 a minute per IP address |
| HoloNet checks (`/plugins/holonet/instance`) | 60 a minute per IP address |
| A trooper's Refresh button | once every 5 minutes per link (sooner just says it is up to date) |
| A trooper starting a link, or pressing Allow | 10 an hour |

The nightly refresh starts at a random time between 4:00 and 5:00 (`--spread`), runs one request at a time, and goes through links tracker by tracker. When a tracker answers 429, no request goes to it until its `Retry-After` has passed (at least a minute, at most a day); its links keep their last copy and are tried again on the next refresh.

**Turning it on.** Enable **HoloNet** on the Plugins page; make sure `APP_URL` is the tracker's public HTTPS address, since that is how other trackers know it. Settings: **Tracker name** (shown to other trackers; defaults to the site name), **Let troopers share their history with other trackers** (on by default; off still lets troopers link other trackers here), and **Tracker list URL**.

---

## Testing plugins

A plugin's tests live in its own `tests` folder, such as `plugins/xenforo/tests`, under the namespace `<plugin namespace>\Tests` (for example `TroopTracker\Plugins\Xenforo\Tests`). `tests/bootstrap.php` maps that namespace, and the plugin's `src` classes, for every `plugins/*/plugin.json`, so they load before the plugin is enabled. `phpunit.xml` has a `Plugins` suite that picks them up, and `php artisan test` runs them with the rest:

```bash
php artisan test --testsuite=Plugins
php artisan test plugins/xenforo/tests
```

Plugin tests extend core's `Tests\TestCase` and can use its helpers and fixtures. Core tests stay in `tracker-app/tests` and must not depend on a real plugin. `Tests\Feature\Plugins\UsesFixturePlugins` points the plugin manager at `tests/Fixtures/plugins`, which holds a small `hello` plugin that uses every hook. To test a real plugin, load it in `setUp()`:

```php
$plugins = app(PluginManager::class);
$plugins->load($plugins->findOrFail('discord'));
```

A plugin whose packages may not be installed skips its tests when they are missing (see the Google Sheets plugin's `setUp()`).

CI (`.github/workflows/tests.yml`) runs every suite on PHP 8.5, the version production runs, twice: once with only bundled plugins, which checks the app and core tests work without the packages plugins bring, and once with the bundled plugins' packages installed, so their tests run.
