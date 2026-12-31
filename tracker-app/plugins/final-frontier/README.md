# Final Frontier

An April Fools' Day joke. For one day a year the tracker beams into a starship console: the look
changes, troopers become crew, troops become away missions, and the events list offers a few
away missions nobody should sign up for. Everything happens in the browser. Nothing is saved,
and no real event, sign-up, notification, calendar feed, API answer or troop count changes.

Enable it under Command Staff > Plugins, or with:

```bash
php artisan plugins:enable final-frontier
```

## What it adds, on the day

- **The starship look** (`page.head`): a black console with an orange elbow down the left of the
  menu bar, lavender and blue frame bars, pill buttons, and the condensed Antonio font for
  everything. It overrides every theme, so every trooper sees the same ship. The look is
  original: no logos or artwork from any show.
- **Starship words** (`page.scripts`): words on the page are swapped as it draws, and as Svelte
  draws more of it. The list is `lang/<locale>/words.php`: whole words only, matched ignoring
  case and written back in the same case. Only text on screen changes, never form fields, so
  searching and saving work as always. Parts marked `data-ff-keep` are left alone.
- **A captain's log** (`page.top`, every page): a bar with today's made-up stardate and a random
  log entry (`Support/CaptainsLog.php`), plus **Back to a galaxy far, far away**, which turns it
  all off for that trooper until next year (saved in their browser, `final-frontier-off-<year>`).
  While it's off, a short line offers **Turn it back on**.
- **Joke away missions** (`page.top:events.list`): three of the made-up missions in
  `Support/AwayMissions.php`, picked at random on each visit. **Engage** opens the punchline with
  a transporter shimmer. They are plain HTML in the plugin, not events, so they can't reach
  anything real.

## Settings

| Setting | Default | What it does |
|---|---|---|
| Day | `04-01` | The day it runs each year, as month-day, midnight to midnight in the tracker's time zone (`TRACKER_CALENDAR_TIMEZONE`, else `APP_TIMEZONE`) |
| Starship words | on | Swap words across the site |
| Joke away missions | on | Show the made-up missions above the events list |
| Command Staff preview | off | Lets Command Staff see it on any day, to check it. Everyone else still waits for the day |

## Translating

`lang/en/frontier.php` and `lang/en/missions.php` are keyed by the English text, as usual.
`lang/en/words.php` is different: each key is a word to find and its value what it becomes, so
another language gets its own list of its own words. A language without one uses the English
list, which only finds English words. A replacement must not contain a word from the list
(`WordListTest` checks), or the page would keep swapping it.

## Tests

```bash
php artisan test plugins/final-frontier/tests
npx vitest run plugins/final-frontier
```
