# Of Our Own

A reader for the novel *Of Our Own*, with a console look. It is open to anyone, signed in or
not (the pages are in `routes/public.php`): the book is in this public repository anyway.

Enable it under Command Staff > Plugins, or with:

```bash
php artisan plugins:enable of-our-own
```

## What it adds

- **Contents** at `/plugins/of-our-own`: the title and byline, then every page in reading order,
  grouped by section, with **Continue reading** at the top for a reader with a bookmark.
- **A page per chapter** at `/plugins/of-our-own/{page}` (`/plugins/of-our-own/s01-ch01`), with previous and
  next links and a reading time. The first chapter of each section opens with the section's title
  card.
- **A bookmark.** Opening a chapter saves it in the `of_our_own_bookmark` cookie for a year, and the
  contents page offers to continue from there.
- **A footer link** (the `footer.links` slot, shown to everyone) named after the book's title.
- **The console theme**: Share Tech Mono for headings and labels, IBM Plex Mono for the text,
  phosphor green on black. Styles and fonts load only on the plugin's own pages
  (`page.head:plugins.of-our-own.*`).
- **A loading signal.** Clicking a chapter link shows a blinking "RECEIVING TRANSMISSION" bar and
  dims the page until the next one arrives (`page.scripts:plugins.of-our-own.*`). Clicks that open
  a new tab don't trigger it, and coming back with the Back button clears it.

## The content folder

The book lives in `content/`, in the layout it was written in:

| File | Shown as |
|------|----------|
| `TITLE.md` | The book's title (`# heading`) and byline (the first line after it) |
| `SYNOPSIS.md` | The synopsis, above the chapters on the contents page, for readers with no bookmark yet. Its `# heading` isn't shown |
| `PR.md`, `OF.md` | Front matter, in that order: prologue, opening frame |
| `S01/` ... `S0n/` | Sections, in folder order |
| `S0n/TITLE.md` | The section's title card: `# SECTION I`, `## RECRUITMENT`, `*subtitle*` |
| `S0n/CH01.md` ... | Chapters: `# CHAPTER 1` is the label, `## Title` the title |
| `EP.md`, `CR.md` | Back matter: the epilogue, then the credits last |

A page with only a `# heading` (the prologue, epilogue) uses it as the title; one with none
(the credits) is titled "Credits". Any other file, such as `TOC.md`, isn't shown. A page's URL
comes from its path (`S03/CH07.md` is `s03-ch07`), so renaming a file breaks bookmarks to it.

The text is rendered as Markdown with raw HTML stripped. `***` or `---` on its own line, with a
blank line above it, is a scene break.

Set `OF_OUR_OWN_CONTENT_PATH` to read the book from another folder.

## Tests

```bash
php artisan test plugins/of-our-own/tests
```

They read a small made-up book in `tests/Fixtures/content` with the same layout.
