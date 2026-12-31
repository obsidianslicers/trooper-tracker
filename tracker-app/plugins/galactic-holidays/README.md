# Galactic Holidays plugin

Takes over the look of the whole site, for everyone, for a day at a time:

| Day | When | What it looks like |
|---|---|---|
| **April Fools' Day** | April 1 | The page is beamed aboard a starship console from a different franchise. Troopers become crew and troops become away missions, with a captain's log on every page and joke away missions above the events list. |
| **501st Day** | May 1 (5/01) | Ranks of 501st clone troopers (Phase II armor, blue markings) march out of the dark and halt, then patrol behind the pages. Rules and progress bars are armor plate with a blue stripe. |
| **May the Fourth** | May 4 | A jump to hyperspace settles into a slow starfield. Progress bars, rules and headings are blue and green lightsabers. |
| **Revenge of the Fifth** | May 5 | The page breaks up like a hijacked transmission and comes back black and red, with a banner saying the Empire has seized the site. |
| **Star Wars 50th anniversary** | May 25, 2027 only | The Death Star blows up into fireworks and a gold "50". Troopers keep their own theme's colors, with gold trim and a "1977–2027" badge. |
| **Life Day** | November 17 | Robed figures carry glowing orbs through the snow and light a great tree, then snow and orbs drift through a dark forest behind the pages. |

Only the look changes. Pages, buttons and sign-ups work as on any other day, and nothing is saved:
no event, notification, calendar feed, API answer or troop count changes. Everything is drawn in
code, with no film footage, logos or sound.

The plugin is off until a System Owner enables it (**Command Staff > Plugins**, or
`php artisan plugins:enable galactic-holidays`). Leave it on: it adds nothing to pages on other days.

## When it shows

Each day runs from midnight to midnight in the site's own time zone, `TRACKER_CALENDAR_TIMEZONE` in
`.env` (`APP_TIMEZONE` when that isn't set). It is the garrison's day, not the visitor's: a trooper
traveling two zones away sees it start and end when the garrison does. A page left open past
midnight goes back to normal by itself.

## Configuration

The settings page has a section for each day. Every day has two settings:

| Setting | Default | Purpose |
|---------|---------|---------|
| **Switched on** (`april_fools`, `legion`, `fourth`, `fifth`, `anniversary`, `life_day`) | on | Whether that day takes over the site. |
| **Preview** (the same with `_preview`) | off | Shows System Owners that day now, even while it is switched off. Everyone else, other Command Staff included, still waits for the day. With several on, the earliest in the table above shows. |

And some have their own:

| Section | Setting | Default | Purpose |
|---------|---------|---------|---------|
| April Fools' Day | **Date** (`april_fools_date`) | `04-01` | The day each year, as `MM-DD`. |
| April Fools' Day | **Starship words** (`april_fools_words`) | on | Swap words across the site. |
| April Fools' Day | **Joke away missions** (`april_fools_missions`) | on | Show the made-up missions above the events list. |
| Star Wars 50th anniversary | **Date** (`anniversary_date`) | `2027-05-25` | The one day it runs, as `YYYY-MM-DD`. The "50" and "1977–2027" don't change with it. |

A date that can't be read is ignored: the default is used, and System Check shows a warning under
"Holiday dates". If two days fall on the same date, the earlier one in the table wins.

## What a trooper can do

At the bottom of every page: **Replay the entrance**, **Pause the background**, and **Use my own
theme**, which turns the day off in that browser until midnight (**Turn it back on** undoes it). The
entrance plays once a day per browser; any click or key skips it.

- With "reduce motion" on in the device's settings, there is no entrance and the background
  stands still.
- No entrance flashes repeatedly: the explosion is one swell of light, and the Fifth's breakup only
  dims and shifts the page.
- On May 5, "Needs troopers" and at-risk events turn amber, so they still stand out from the red.

## What it adds

- `page.head`: a small inline script that picks the look before the page is painted, and the
  plugin's CSS and script.
- `page.scripts`: the canvases, the entrance's words, the Skip button and the May 5 banner.
- `footer.bottom`: the three controls.
- `navbar.brand`: the anniversary badge.
- `page.top`, on April Fools' Day: the captain's log and, on the events list, the joke missions.
- A System Check row, "Holiday dates".
- No tables, routes or scheduled tasks. The browser keeps two `localStorage` entries,
  `tracker-takeover-seen` and `tracker-takeover-off`.

## Adding a day

1. Add a case to `src/Enums/Holiday.php`: its date, name and greeting.
2. Add its switch and `_preview` settings to `plugin.json`, with the day's name as their `group`,
   and their text to `lang/en/plugin.php`.
3. Add a class in `resources/svelte/models/shows/` that draws its entrance and background, and list
   it in `shows/index.ts` under the enum's value. `Takeover.ts` runs it.
4. Add its colors in `resources/svelte/styles/`, under `html[data-takeover="<value>"] body`. They set
   the same variables as `resources/css/theme.css`.
5. Add it to the browser tests' `DAYS`, and to the notes in `guide/assistant.md`.

## Translating

Text is in `lang/<locale>/`: `takeover.php`, `plugin.php`, and `frontier.php` and `missions.php` for
April Fools' Day, all keyed by the English text. `words.php` is different: each key is a word to find
and its value what it becomes, so another language gets its own list of its own words. A replacement
must not contain a word from the list (`WordListTest` checks), or the page would keep swapping it.
Only text on screen is swapped, never form fields, and parts marked `data-ff-keep` are left alone.

## Tests

```bash
php artisan test plugins/galactic-holidays/tests
npx vitest run plugins/galactic-holidays
npx playwright test plugins-galactic-holidays
```
