# Ask (help assistant) plugin

Adds an **Ask** button to the navbar, and an **Ask a question** box at the top of the FAQ page
(each can be turned off in the settings). A member types a question ("how do I add a costume?",
"why doesn't my troop show yet?") and gets a short answer from Claude, with a **Take me there**
button for the page that helps. Answers come from three places only:

- **Page notes** (`guide/pages.md`, shipped with the plugin): what each page offers and how people
  use it, in its own button and tab names: how to sign up, join stand-by, add a guest, create an
  event by pasting the request message. Notes on staff tools reach only staff.
- **The garrison's FAQ** (staff edit it at **Command Staff > FAQ**): this garrison's own policies
  and anything the notes don't cover.
- **The tracker's live settings**, so "how are troops counted?" is answered from this site's
  event types and rules, not from another garrison's.

How the software works belongs in the page notes, so every garrison gets it and it changes with
the feature; what a garrison decides belongs in its FAQ. When a page changes, update its notes.

Ask is read-only. It can't see a member's records or change anything. With the question and the
last few exchanges of the conversation it tells Claude only what fits the answer to the member
without identifying them: their role, the clubs they belong to (and moderate), when a visitor's
access ends, and which page they asked from. No names, emails or troop history.

The plugin is off until an administrator enables it (**Command Staff > Plugins**, or
`php artisan plugins:enable assistant`). See [docs/PLUGINS.md](../../../docs/PLUGINS.md) for how
plugins are managed.

## Configuration

You need an Anthropic API account. Create an API key just for this plugin and give it a monthly
spend limit in the Anthropic Console, as a backstop to the cap below.

| Setting | Type | Fallback | Purpose |
|---------|------|----------|---------|
| **Claude API key** (`api_key`) | secret | `ANTHROPIC_API_KEY` | Without a key Ask says it is turned off. |
| **Model** (`model`) | text | `claude-sonnet-5-5` | `claude-haiku-5-5` is about 1/40th the cost and nearly as good for FAQ answers; `claude-opus-5-5` costs about twice Sonnet. |
| **Monthly spending cap** (`monthly_cap`) | number | 20 | US dollars. When the month's estimated cost reaches it, Ask says it is resting until the 1st. 0 turns Ask off. |
| **Show Ask in the navbar** (`show_in_navbar`) | boolean | on | The Ask button among the member links, on every page. |
| **Show Ask on the FAQ page** (`show_on_faq`) | boolean | on | An "Ask a question" box at the top of the FAQ page. With the navbar button off, Ask is only on the FAQ page. |
| **Questions per member per minute** (`questions_per_minute`) | number | 5 | |
| **Questions per member per day** (`questions_per_day`) | number | 20 | |
| **Let Ask look up the member's own records** (`use_member_records`) | boolean | off | Ask may read the asking member's sign-ups and costumes, and why they can or can't sign up for an event (see *Member records* below). Never for members under 18. Update your privacy policy before turning it on. |

**Hosts that hold back the stream.** Shared hosting that runs PHP through FastCGI may keep a
response until a buffer fills (64 KB on DreamHost), so the answer, and the "Checking..." lines
before it, only show once Ask has finished. Answers still work. To get the "Checking..." lines
back, set `ASSISTANT_STREAM_PADDING` in `.env` to the buffer size (`65536` on DreamHost): each of
those lines is then followed by that many bytes of blank padding, which pushes it through. That
is about 64 KB per look-up, at most two or three per question; the answer itself is not padded.
To see whether a host buffers, time a PHP script that sends a line every second.

The plugin needs the `anthropic-ai/sdk` Composer package (the official Anthropic PHP SDK),
declared in its own `composer.json`. When a site enables the plugin, the next deploy installs the
package and turns the plugin on.

## What it costs

Measured on 2026-12-04 with the Midwest Garrison FAQ (64 entries) and ten typical questions, at
most two rounds of look-ups:

| Model | Per question | 300 questions a month | Whole answer |
|-------|--------------|-----------------------|--------------|
| `claude-sonnet-5-5` | about 1 cent | about $3 | 2 to 6.5 seconds, 4.4 on average |
| `claude-haiku-5-5` | about 0.03 cents | about 10 cents | 1 to 3.5 seconds, 2.2 on average |

Sonnet's answers were all right; Haiku's were nearly as good, with small slips (it once told a
member to "press Save" on a box the FAQ doesn't say can be changed). Most of the wait is the
look-ups, so the drawer says what Ask is checking while they run. The answer then streams in:
Haiku's appears a few words at a time, Sonnet's short answers usually arrive in one piece.

With the page notes (measured the same day, Sonnet): the same ten questions still cost about a
cent each. The notes make the cached part of the request bigger (about 8,000 tokens for an event
coordinator), but most how-to questions are now answered from them with no look-up, in 1 to 3
seconds (14 page questions for members and event coordinators averaged 3.1 seconds). A question
that arrives after the cache has expired (5 minutes) costs 2 to 3 cents.

The estimate on the usage page uses the per-token prices in `config/config.php`; update them when
Anthropic's prices change. A model not listed there is costed at a high fallback rate, so the cap
still holds.

## What it adds

- **Navbar button and drawer.** An Ask item in the navbar (`navbar.member-links` slot) opens a
  drawer on Blade and Svelte pages alike. The drawer is a Svelte component built from
  `resources/svelte/assistant.ts` and mounted outside the Inertia root (`page.scripts` slot), so
  the conversation stays open across Inertia page changes and is kept in the browser's
  sessionStorage across full page loads. After 10 questions it asks the member to start over.
  The answer appears as Claude writes it; its links and the feedback buttons follow once it is
  done. Active members only.
- **`POST /plugins/assistant/ask`.** Runs `AskAssistant`: the spend checks, then a tool loop on
  the Claude Messages API, streamed. The response is a server-sent event stream in the format
  Laravel's `response()->eventStream()` writes: `delta` events with the answer text as Claude
  writes it (`AnswerStream` pulls it out of the JSON reply as it arrives), then one `done` event
  with the final reply and its links. The drawer reads it with `streamJsonEvents` from
  `@laravel/stream-svelte`. Claude may call two read-only tools (five with member records, below), at most two rounds of look-ups per question:
  - `search_faq`: the five best-matching FAQ entries (`SearchFaqs`).
  - `get_tracker_rules`: how this tracker counts troops, credits clubs, awards milestones and
    rank, counts hours and charity, and handles sign-ups, built from its event types and settings
    (`GetTrackerRules`). It is told these win over the FAQ.

  Claude answers as structured JSON: the answer and up to two page keys. The keys come from a
  role-aware list of about 30 pages (`PageCatalogue`); the server builds the URLs, so an answer
  can only link to a page the member may open. Each page's notes come from `guide/pages.md`
  ("## key", with "### event_creator", "### moderator" or "### administrator" sections for staff
  tools) and go into the cached part of the instructions, filtered to the member's access.
- **Spend guardrails.** The monthly cap, the per-member limits, a short `max_tokens` (1,500), a
  500-character question limit, the last three exchanges only, low effort, and prompt caching
  (the instructions and tools are cached across questions, and each tool round reads the one
  before it). Every response's tokens and estimated cost are added to the member's row for the
  day (`tt_trooper_assistant_usage`), even when the question then fails.
- **Refusals.** Requests opt in to the API's server-side fallback (`fallbacks: "default"`), so a
  question the chosen model declines for policy reasons is retried on its fallback model. One
  that is still declined gets a polite "can't help with that".
- **Feedback.** A thumbs up or down under each answer is stored in `tt_assistant_feedback` with
  the question and answer but not who asked.
- **Usage page.** `/plugins/assistant/admin` (administrators): this month's estimated cost
  against the cap, questions per day for the last 30 days, and the latest feedback. A card on the
  Command Staff dashboard links to it.
- **System Check rows.** The SDK is installed; an API key is set.
- **Who is asking, and from where.** The drawer sends the path of the page it is open on;
  `PageCatalogue::forPath()` turns it into that page's key, or for a deeper page (an event's page,
  an event's edit page) the key of the page it is reached from, and only the key goes to Claude.
  `GetMemberContext` adds the member's role, their clubs and the clubs they moderate (as
  "501st Legion › Midwest Garrison") and a visitor's end date. This block comes after the cache
  breakpoint, so members with the same access still share the cached instructions; "this page"
  in a question then means the page they're on.
- **Member records** (`use_member_records`, off by default). Ask gets three more tools, all read
  only, all for the member asking and nobody else (none takes a trooper id, so Claude can't ask
  for anyone else's):
  - `get_my_signups` (`GetMemberSignUps`): the shifts they hold a place on from today, and every
    shift of the last 30 days with its status, marking the ones still waiting for their "Did you
    make it?" answer (`GetTroopsToConfirm`, as the bell does).
  - `explain_signup` (`ExplainMemberSignUp`): one event, shift by shift, as the event page decides
    it: their sign-up, or whether they can sign up and why not (`EventShift::signUpRefusal()`),
    and whether they'd land on stand-by or wait to be picked; the clubs that can attend and which
    of theirs; their costumes the event accepts. A draft they can't edit is "not found". When they
    ask from an event's page, its id goes in the member block, so "this event" works.
  - `get_my_costumes` (`GetMemberCostumes`): their costumes with the clubs that approved each one
    and the clubs still to approve it.

  The answer then also carries event ids; the server turns only the ids those tools returned in
  this question into "Take me there" buttons for the events, so a made-up id gets no link. The
  drawer's notice says Ask can look up the member's sign-ups and costumes. Members under 18 never
  get these tools, whatever the setting.
- **Optional features that are off.** The instructions name every plugin the site has but hasn't
  turned on, and say FAQ entries about them don't apply. The default FAQ describes the HoloNet,
  for example, and without this Ask would send members to it on a site that doesn't run it.

## Notes from other plugins

A plugin that adds pages members ask about can describe them for Ask in its own
`guide/assistant.md`. While both plugins are enabled, its pages join the page list; turning the
plugin off or deleting it takes them away. Each page is a `## key` section whose first lines say
where it is, then the notes, in the same format as `guide/pages.md`:

```markdown
## costume_library
route: plugins.costume-library.index
label: Borrow a costume part
who: member

What the page is for and how members use it. :lending_officer is the plugin's setting.

### moderator
What only moderators see or do there.
```

- `route`: a route name, with an optional query string. A page whose route doesn't exist is left
  out.
- `label`: the "Take me there" button, translated from the plugin's `lang/<locale>/plugin.php`.
- `who`: `member` (default), `event_creator`, `moderator` or `administrator`.
- `:setting_key` in the text becomes the plugin's setting value; secret settings are never
  filled in. HTML comments are dropped.

## Privacy

Ask sends Anthropic the member's question, the last three questions and answers of the same
conversation, the page notes, the FAQ entries it looks up and the tracker's rules, plus the
member's role, clubs, a visitor's end date and the page they asked from (as a page key, not the
URL). It never sends the member's name, email, troops or any other record. The drawer tells members their question goes to Claude
(Anthropic) and to leave out personal details. Usage is stored per member per day as counts and
tokens only; feedback is stored without the member. Garrisons should mention Ask in their privacy
policy.

With **member records** on, Ask also sends Anthropic what its tools find for that question: the
member's own sign-ups (event names, shift times, statuses, costumes, clubs, stations), where they
stand on an event they ask about, and their costumes. Still never their name or email, and never
another member's records; nothing is stored beyond the usage counts. Say so in your privacy
policy first, for example:

> **Ask (help assistant, Claude by Anthropic):** when you ask a question, Ask may look up your
> own sign-ups, costumes and whether you can sign up for an event, and send what it finds to
> Anthropic with your question to answer it. It never sends your name or email, never looks at
> other members' records, and is never used for members under 18.

## Tests

```bash
php artisan test plugins/assistant/tests    # skipped without anthropic-ai/sdk
npx vitest run plugins/assistant/tests/js   # the drawer and its view model
npx playwright test plugins-assistant       # skipped where the plugin can't be enabled
```

The PHP tests replace the Claude client with `FakeClaudeClient`, so nothing is sent to Anthropic.
