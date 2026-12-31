# May the Fourth plugin

Takes over the look of the whole site, for everyone, two days a year:

- **May 4, "May the Fourth Be With You".** The first page of the day opens with a jump to
  hyperspace. The stars settle into a slow starfield behind every page, and progress bars, rules
  and section headings become blue and green lightsabers.
- **May 5, "Revenge of the Fifth".** The first page of the day breaks up like a hijacked
  transmission, then comes back in black and red with a banner saying the Empire has seized the
  site. Behind the pages is a Star Destroyer corridor, and every blade is red.

| May the Fourth | Revenge of the Fifth |
|---|---|
| ![The events page on May 4](../../../docs/images/may-the-fourth/fourth-desktop.jpg) | ![The events page on May 5](../../../docs/images/may-the-fourth/fifth-desktop.jpg) |

Only the look changes. Pages, buttons and sign-ups work as on any other day.

The plugin is off until a System Owner enables it (**Command Staff > Plugins**, or
`php artisan plugins:enable may-the-fourth`). Leave it on: it does nothing on other days.

## When it shows

Each day runs from midnight to midnight in the site's own time zone, `TRACKER_CALENDAR_TIMEZONE`
in `.env` (`APP_TIMEZONE` when that isn't set). It is the garrison's day, not the visitor's: a
trooper traveling two zones away sees it start and end when the garrison does. A page left open
past midnight goes back to normal by itself.

## Configuration

| Setting | Type | Default | Purpose |
|---------|------|---------|---------|
| **Preview May the Fourth** (`preview_fourth`) | boolean | off | Shows moderators, Staff Officers and System Owners the May 4 look on any day. |
| **Preview Revenge of the Fifth** (`preview_fifth`) | boolean | off | The same for May 5. With both on, May the Fourth shows. |

Everyone else still waits for the day, and on the day itself the previews change nothing.

## What a trooper can do

At the bottom of every page: **Replay the entrance**, **Pause the background**, and **Use my own
theme**, which turns the takeover off in that browser for the rest of the day (**Turn it back on**
undoes it). The entrance plays once a day per browser; any click or key skips it.

- With "reduce motion" on in the device's settings, there is no entrance and the background
  stands still.
- The entrances have no flashing: the page dims and shifts, but never jumps from dark to light.
- On May 5, "Needs troopers" and at-risk events turn amber, so they still stand out from the red.

## What it adds

- `page.head`: a small inline script that picks the look before the page is painted, and the
  plugin's CSS and script. Nothing is added to pages on other days.
- `page.scripts`: the canvases, the entrance's words and the May 5 banner.
- `footer.bottom`: the three controls.
- No tables, routes or scheduled tasks. The browser keeps two `localStorage` entries,
  `tracker-takeover-seen` and `tracker-takeover-off`.

The front end is `resources/svelte/may-the-fourth.ts`, built with the app. The themes set the same
CSS variables as `resources/css/theme.css`, in `resources/svelte/takeover.css`. Text is in
`lang/<locale>/takeover.php` and `plugin.php`.

## Tests

```bash
php artisan test plugins/may-the-fourth/tests
npx vitest run plugins/may-the-fourth
npx playwright test plugins-may-the-fourth
```
