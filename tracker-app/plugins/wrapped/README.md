# Wrapped plugin

A yearly recap for every trooper, in the style of a year-end "wrapped" story: their troops,
hours in armor, charity raised, busiest months, most-worn costumes, missions, troop squad,
milestones and where they stand in the garrison, as animated, Star Wars themed slides
(hyperspace jumps between slides, an opening crawl, lightsaber charts, a hologram squad, a
targeting computer that locks on to their standing). It ends with a holiday greeting from the
Troop Tracker team at Obsidian Slicers.

The plugin is off until an administrator enables it (**Command Staff > Plugins**, or
`php artisan plugins:enable wrapped`).

## When troopers see it

- **A year opens on its opening day** (December 1st by default). From then on the trooper can
  watch it, and every past year they trooped in, from **Wrapped** (`/plugins/wrapped`, also a
  button on their own service record).
- **The menu links the new year** (`:year Wrapped`, a glowing item in the navbar, left of Events,
  `navbar.start` slot) from the opening day until the end of January. On phones it sits beside
  the menu button instead of inside the menu (`navbar.compact` slot). The menu link and the
  corner star play the story over the page the trooper is on (`/plugins/wrapped/{year}/story`
  loads it as JSON); opened in a new tab, they go to the Wrapped page.
- **Command Staff preview** (setting, off by default): moderators, Staff Officers and System
  Owners can watch this year's Wrapped before it opens, to check it. Everyone else, and the
  notifications, still wait for the opening day.
- **Each trooper is told once a year.** `wrapped:notify` runs daily at 10:00 while a year is
  featured and notifies, through each trooper's own notification choices (bell, push, email,
  category "Your Wrapped is ready"), every active, reserve or retired member with enough troops
  who hasn't been told yet. Someone whose first troop is on December 20th hears the next day.
- **Numbers keep up until the year settles.** Each Wrapped is worked out on first watch (or when
  its notification goes out) and kept in `tt_trooper_wrapped`. Until a week after the year ends
  it is brought up to date at most once an hour, so late-December troops and late confirmations
  count; after that the kept copy plays every time.

## What counts

Only troops recorded on this tracker. HoloNet troops live in that plugin's tables and are never
read, so they don't count here, as with awards and reports. Troops follow the service record's
rules (attended, the event type counts, one troop per day when that is on). Hours and charity
count every attended shift of a closed event. Garrison totals and the trooper's standing compare
everyone's troops that year.

## Configuration

| Setting | Type | Default | Purpose |
|---------|------|---------|---------|
| **Opens on** (`opens_on`) | text, `MM-DD` | `12-01` | The day each year's Wrapped opens and troopers are notified. |
| **Shown in the menu until** (`menu_until`) | text, `MM-DD` | `01-31` | The last day of the next year that the menu links the past year. |
| **Troops needed for a Wrapped** (`minimum_troops`) | number | 1 | Fewer troops in the year: no Wrapped, no notification. |
| **Notify troopers when their Wrapped is ready** (`notify`) | boolean | on | Turn off to open Wrapped without notifying anyone. |
| **Command Staff preview** (`preview`) | boolean | off | Command Staff can watch this year's Wrapped before it opens. |
| **Music** (`music_url`) | url | empty | Optional MP3 to loop during the story; empty means sound effects only. The garrison must have the right to use it. |

An invalid date falls back to the default.

## What it adds

| Route | Who | Purpose |
|-------|-----|---------|
| `GET /plugins/wrapped` | signed-in active troopers | Every year they can watch |
| `GET /plugins/wrapped/{year}` | signed-in active troopers | Plays one year (404 before the year opens) |

- `php artisan wrapped:notify [--year=2026]`: notify troopers now (also scheduled daily).
- Table `tt_trooper_wrapped` (one row per trooper and year).
- **Sound.** Off until the trooper presses the speaker button. Web Audio makes the effects in
  the browser: a lightsaber igniting and a jump to lightspeed at the start, a saber swing on
  every slide change, and a chirping droid with chimes for the holiday greeting. No music ships
  with the plugin: set **Music** to a file your garrison has the right to use, and it loops under
  the effects (it only downloads once a trooper turns sound on).
- **Share to your story.** On the last two slides. Draws a 1080x1920 image of the year's numbers
  and opens the phone's share sheet (Instagram, Facebook and others offer "Add to story" there);
  inside the Troop Tracker app it posts the image to the app's `TroopTrackerShare` channel, which
  opens the app's share sheet (mobile app PR #16). Where neither works (older app versions,
  desktop browsers) the card opens full screen to press and hold, screenshot or download.
- **Replay button.** In season, a glowing star in the bottom corner of every page reopens the
  trooper's Wrapped (for those who have one); it lights up like a saber on hover.
- **Squad photos.** The squad slide shows each wingmate's club costume photo (the first costume
  with a photo, as on the public roster), or an icon when there is none.
- The story player is Svelte (`resources/svelte/wrapped.ts`), built with the app. It respects
  "reduce motion": the stars stand still and slides appear without animation.

All text is translatable: `lang/<locale>/wrapped.php` (pages and slides), `notifications.php`,
`emails.php` and `plugin.php`.

## Tests

```bash
php artisan test plugins/wrapped/tests
npx vitest run plugins/wrapped
```
