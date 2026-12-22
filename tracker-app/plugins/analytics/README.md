# Analytics plugin

Shows how members use the site: the pages they visit, what they click and, where the service
records them, replays of their visits. It works with [PostHog](https://posthog.com),
[Microsoft Clarity](https://clarity.microsoft.com), or both at once, and other plugins can add
more services.

The plugin is off until an administrator enables it (**Command Staff > Plugins**, or
`php artisan plugins:enable analytics`). See [docs/PLUGINS.md](../../../docs/PLUGINS.md) for how
plugins are managed.

## Choosing a service

| | PostHog | Microsoft Clarity |
|---|---|---|
| What you get | Pageviews, clicks, funnels, paths, retention, session replay, heatmaps | Session recordings, heatmaps, rage and dead clicks |
| Cost | Free up to 5,000 recordings a month (then per recording) | Free, no limit |
| What the service may do with the data | Process it for you | Microsoft's terms also allow advertising use |

Check the services' own pricing and terms: they change. Each service is set up with its own id;
with neither, the plugin adds nothing to pages.

## Configuration

| Setting | Type | Fallback | Purpose |
|---------|------|----------|---------|
| **PostHog project token** (`posthog_key`) | text | `POSTHOG_KEY` | The project's token (`phc_...`). Without it, PostHog isn't loaded. |
| **PostHog host** (`posthog_host`) | url | `POSTHOG_HOST`, then `https://us.i.posthog.com` | `https://eu.i.posthog.com` for an EU project. |
| **Clarity project ID** (`clarity_project_id`) | text | `CLARITY_PROJECT_ID` | From Clarity's Settings > Setup. Without it, Clarity isn't loaded. |
| **Hide page text in recordings** (`mask_text`) | boolean | on | Recordings and click events show the layout with text blocked out. |
| **Link visits to the trooper** (`identify_members`) | boolean | on | Sends the trooper's id and role, so their visits join up across pages and devices. |

Both ids are visible in every page, as each service intends.

### At the service

- **PostHog:** session replay is on only when the project's own setting allows it too
  (Settings > Session replay). Turn on **Discard client IP data** in the project settings if you
  don't want IP addresses kept.
- **Clarity:** set **Settings > Masking** to **Strict**, and add `search_term`, `q` and `email`
  under **Mask by query parameter**. The plugin hides page text itself, but those settings are
  Clarity's own and apply even if a page's mask is missed.

## What is sent

- **Who:** with **Link visits to the trooper** on, the trooper's id number and role (`member`,
  `moderator`, ...). Never their name or email. Clarity hashes the id in the browser before
  sending it. Signed-out visitors are anonymous.
- **Page text:** with **Hide page text in recordings** on (the default), PostHog's recordings mask
  all text (`maskTextSelector: '*'`) and its click events leave out element text, attributes and
  page titles; Clarity gets `data-clarity-mask="true"` on the page. Form input is never recorded,
  either way.
- **Addresses:** search terms (`search_term`, `q`) and `email` are masked in the page addresses
  PostHog records.
- **Do Not Track:** PostHog respects it. Clarity honours Global Privacy Control.
- Each event carries an `environment` tag (`APP_ENV`), so staging and production can share a
  project.
- **Named events:** core announces these as `tracker:action` events on the page once the server
  has done the action (a refused sign-up announces nothing), and the plugin sends each to the
  services. Properties are set values only.

  | Event | When | Properties |
  | --- | --- | --- |
  | `shift_signed_up` | A trooper signs up, adds a friend or adds a guest | `kind`: `trooper`, `friend` or `guest` |
  | `shift_signup_changed` | A sign-up's plans change, or it's cancelled | `status` |
  | `attendance_confirmed` | "Did you make it?" is answered on the event page or from the email link | `status`, `source`: `event_page` or `email` |
  | `photo_uploaded` | Event photos are uploaded | `count`, `type`: `troop` or `instructional` |

When nobody is signed in any more, the next page tells each service to forget the last trooper,
so the next person on a shared computer isn't counted as them. Svelte pages change without a page
load, so the plugin also listens for Inertia's `inertia:navigate` and identifies (or forgets) the
trooper on each page change.

**Tell members.** Recording visits is something members should know about: add a line to your
privacy policy saying which service you use and what it records. With the default settings, for
example:

> **Usage analytics (PostHog / Microsoft Clarity):** to see which pages are used and where people
> get stuck, the tracker records the pages you visit and what you click, including replays of
> visits. Page text and anything you type are hidden in those recordings, and we send only your
> account number and role, never your name or email. Browsers set to Do Not Track or Global
> Privacy Control aren't recorded by PostHog or Clarity respectively.

If your policy says your mobile app has no analytics, and the app shows the tracker in a web
view, that sentence needs changing too: the tracker's pages load the service inside the app.

## What it adds

- **Every page:** the `page.head` slot loads each configured service and `window.TrackerAnalytics`
  (below). Nothing is added while no service is configured.
- **System Check row:** "Analytics service" passes when at least one service is configured.

No pages, routes, database tables, scheduled tasks or console commands.

## For developers

### Sending an event of your own

Core and other plugins can send an event to whichever services are on, without knowing which:

```js
window.TrackerAnalytics?.track('signed_up', { shift_id: 12 });
```

Core doesn't call the plugin. It announces what members do with `announce()` from `$lib/actions`,
a `tracker:action` event on `window` whose `detail` is `{ name, properties }`, and this plugin
listens for it (`head.blade.php`). On the event page, pass `announce` to
`EventDisplayViewModel.send()` and it goes once the server accepts the change. A new action goes
in the `TrackerAction` type there and in the table above.

`TrackerAnalytics` also has `identify(id, traits)`, `reset()` and `tag(key, value)`. Clarity's
events carry a name only; PostHog keeps the properties too. Never send a name, email or anything
else that identifies a member.

### Adding a service

A service is a class implementing `TroopTracker\Plugins\Analytics\Services\AnalyticsService`
(`configured()`, `view()`, `data()`) and a Blade view that loads the service's script and
registers an adapter:

```blade
<script>
    // load the service's script here, then:
    window.TrackerAnalytics.use({
        identify: function (id, traits) { /* ... */ },
        reset: function () { /* ... */ },
        tag: function (key, value) { /* ... */ },
        track: function (name, properties) { /* ... */ },
    });
</script>
```

Every method is optional, and a method that throws doesn't stop the others. Read the options
(`maskText`, `maskUrlParameters`, `environment`) from `window.TrackerAnalytics.options`. Another
plugin adds its service from its `bootPlugin()`:

```php
if (class_exists(AnalyticsServices::class))
{
    $this->app->make(AnalyticsServices::class)->add(new Matomo(...));
}
```

## Limitations

- Ad blockers block both services' scripts, so blocked visits aren't counted. PostHog can be
  routed through a reverse proxy on your own domain; the plugin doesn't set one up.
- Inside a recording, Clarity's masking of the whole page is the `data-clarity-mask` attribute
  plus its Strict mode; check a few recordings after turning it on.

## Tests

From `tracker-app`:

```bash
php artisan test plugins/analytics/tests
npx playwright test tests/e2e/plugins-analytics.spec.js
```

The browser test blocks both services, so nothing is sent to them.
