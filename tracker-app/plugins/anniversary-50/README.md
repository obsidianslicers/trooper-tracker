# Star Wars 50th Anniversary plugin

*Star Wars* opened on May 25, 1977. For one day, May 25, 2027, this plugin celebrates it on the
whole site, for everyone:

- **Entrance.** The first page of the day opens on the Death Star. Two torpedoes streak in, there
  is a beat of silence, then it blows. The sparks burst into fireworks and settle into a gold
  "50" over "1977–2027". It takes about nine seconds; any click or key skips it.
- **Background.** A starfield with drifting embers and, every ten seconds or so, a quiet firework.
- **Gold trim.** Rules, section headings and progress bars turn gold with small medals, after the
  medal ceremony, and a "1977–2027" badge sits beside the site name.

Troopers keep their own theme's colors under the gold. Pages, buttons and sign-ups work as on any
other day. The animation is drawn in code: it uses no film footage, pictures or sound.

The plugin is off until a System Owner enables it (**Command Staff > Plugins**, or
`php artisan plugins:enable anniversary-50`). It adds nothing to pages on other days.

## When it shows

From midnight to midnight in the site's own time zone, `TRACKER_CALENDAR_TIMEZONE` in `.env`
(`APP_TIMEZONE` when that isn't set). It is the garrison's day, not the visitor's. A page left open
past midnight goes back to normal by itself.

## Configuration

| Setting | Type | Default | Purpose |
|---------|------|---------|---------|
| **Celebration date** (`date`) | text | `2027-05-25` | The one day it shows, as `YYYY-MM-DD`. If it isn't a date, May 25, 2027 is used and System Check shows a warning. The "50" and "1977–2027" don't change with it. |
| **Command Staff preview** (`preview`) | boolean | off | Shows moderators, Staff Officers and System Owners the celebration on any day. |

To check it, turn on the preview and open any page. The entrance plays once a day per browser;
**Replay the entrance** at the bottom of the page plays it again. If the May the Fourth plugin is
showing on the page too, that one wins, so preview one at a time.

## What a trooper can do

At the bottom of every page: **Replay the entrance**, **Pause the background**, and **Use my own
theme**, which turns the celebration off in that browser for the rest of the day (**Turn it back
on** undoes it).

- With "reduce motion" on in the device's settings, there is no entrance and the background
  stands still.
- The explosion is a single swell of light, not a strobe.

## What it adds

- `page.head`: a small inline script that decides before the page is painted, and the plugin's CSS
  and script.
- `page.scripts`: the two canvases (background and entrance), the years and the Skip button.
- `navbar.brand`: the badge.
- `footer.bottom`: the three controls.
- A System Check row, "Celebration date".
- No tables, routes or scheduled tasks. The browser keeps two `localStorage` entries,
  `tracker-anniversary-seen` and `tracker-anniversary-off`.

The front end is `resources/svelte/anniversary-50.ts`, built with the app. The entrance's timing is
the `CUES` list in `models/TrenchRun.ts`; the gold is in `anniversary.css`. Text is in
`lang/<locale>/celebration.php` and `plugin.php`.

## Tests

```bash
php artisan test plugins/anniversary-50/tests
npx vitest run plugins/anniversary-50
npx playwright test plugins-anniversary-50
```
