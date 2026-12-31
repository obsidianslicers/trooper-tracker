# Browser Tests (Playwright)

The browser tests drive the real app in Chromium: Blade and Svelte/Inertia pages together, on a
throwaway SQLite database seeded with known personas. PHPUnit stays the place for business rules; these tests check that pages render and that the key flows work end to end.

## Running them

From `tracker-app/`:

```bash
npm ci
npm run build                       # the tests use the built assets (or keep `npm run dev` running)
npx playwright install chromium     # once per machine
npm run test:e2e                    # the whole suite
npx playwright test approvals       # one spec
npx playwright test --ui            # watch mode with a browser view
npx playwright show-report          # last HTML report
```

Playwright starts the app itself (`tests/e2e/support/server.js`): it rebuilds
`database/e2e.sqlite` from the migrations and `Database\Seeders\E2eSeeder`, then serves on
`http://127.0.0.1:8077` (set `E2E_PORT` to change it). Its environment overrides your `.env`,
so your local database is never touched. Set `PHP_BINARY` if `php` on your path is not PHP 8.4.

### In parallel

The specs share one database, so a single run goes one test at a time (about 5 minutes).
`npm run test:e2e:parallel` splits the suite over several Playwright runs side by side, each with
its own app server, port, database and saved sign-ins, so it takes about half that time:

```bash
npm run test:e2e:parallel                       # one shard per 2 CPU cores, at most 6
npm run test:e2e:parallel -- --shards=3         # pick the number
npm run test:e2e:parallel -- --shards=3 events  # anything else goes to `playwright test`
```

Each shard is a normal run with `E2E_SHARD=<n>` set (`tests/e2e/support/env.js`): port
`8077 + n`, `database/e2e-<n>.sqlite` (or `trooper_e2e_<n>` on MySQL, which must exist) and
`tests/e2e/.auth/<n>/`. It prints one line per shard and the failures; the full output is in
`test-results/shard-<n>.log`, and traces and screenshots in `test-results/shard-<n>/`. Tests are
split one by one (`--fully-parallel`), so a test must not rely on an earlier test in its file
having run.

### On MySQL

Production runs MySQL, and a few reports (Trooper Event Summary, Donation Event Summary,
Costume Used Most, the leaderboard's club filter) use MySQL-only SQL. Their tests skip on
SQLite. To run everything as CI does, point the suite at an empty MySQL database it may wipe:

```bash
E2E_DB_CONNECTION=mysql npm run test:e2e
```

It connects to `trooper_e2e` on `127.0.0.1:3306` as `e2e` / `e2e`; override with `E2E_DB_HOST`,
`E2E_DB_PORT`, `E2E_DB_DATABASE`, `E2E_DB_USERNAME` and `E2E_DB_PASSWORD`.

CI runs the suite on MySQL 8 in the `e2e-tests` job of `.github/workflows/tests.yml` and uploads the
report and traces when a test fails.

## Writing a test

- Personas (`admin`, `staffOfficer`, `moderator`, `eventCoordinator`, `member`, `handler`, `visitor`, `trooper`, `account`) sign in once in `auth.setup.js`; pick one with
  `test.use({ storageState: personas.member.storageState })`.
- Seed what a spec needs in `E2eSeeder` under an `E2E ...` name and list it in
  `tests/e2e/support/personas.js`. Specs run one at a time on one database, so a spec that
  changes data uses records no other spec relies on.
- To sign in as someone other than a persona, use `signInAndLeaveLogin()` so the next
  `page.goto()` does not race the login redirect.
- What a trooper would get by email (a signed verification link) comes from `support/artisan.js`,
  which runs `php artisan tinker` against the E2E database.
- Find things the way a trooper does: labels, roles and visible text, not CSS classes.
- Every new page gets a line in `support/page-lists.js`, under the lowest role that reaches it:
  `pages.spec.js` checks it opens for each role and `a11y.spec.js` runs axe on it. Every new flow
  gets a spec.
- `a11y.spec.js` fails on any axe finding (WCAG 2.2 A and AA plus axe's best practices). Fix the
  page; if a rule truly can't pass yet, turn just that rule off with `disableRules()` and a
  comment saying why.

## Coverage plan

"Full coverage" here means every user-facing page opens for each role that can reach it, every
role is refused what it can't reach, and every key flow is driven end to end. Status: ✅ done,
🟡 page opens only (flow not driven yet), ⬜ not started.

### Foundation (`auth.spec.js`, `pages.spec.js`, `approvals.spec.js`, `command-staff.spec.js`)

| Area | Status |
|------|--------|
| Playwright setup, seeded database, CI job | ✅ |
| Sign in, wrong password, sign out, guest redirect | ✅ |
| Page smoke test for every parameter-free page, per role | ✅ |
| Member refused Command Staff; moderator refused admin-only pages | ✅ |
| Approve a pending recruit (moderator) | ✅ |
| Merge Costumes, Merge Troopers (admin) | ✅ |

### Event types (`event-types.spec.js`)

| Area | Status |
|------|--------|
| Event Types page opens for system owners, refused to moderators | ✅ |
| Create a non-troop-credit type; drag to reorder; hide from the event form; delete an unused type (not one in use) | ✅ |
| Warning on the edit page that changing "counts" also changes past events | ✅ |
| Event form preselects the first type and shows the chosen type's description and non-troop-credit note | ✅ |
| Members see the non-troop-credit notice on such an event, and not on a regular one | ✅ |

### Sign up and onboarding (`onboarding.spec.js`)

| Area | Status |
|------|--------|
| Sign-up page leads to the email form; the form is refused without starting sign-up | ✅ |
| Register as a member (club, ID, garrison, squad); a club is required | ✅ |
| New recruit confirms their email, lands on the pending screen, shows in the moderator's queue | ✅ |
| Verification notice, resend, signed link, tampered link | ✅ |
| First login of an imported trooper: lands on the account page, is asked to check their details, nothing is blocked | ✅ |
| Denied application: club fields appear when ticked, resubmit goes to pending | ✅ |
| Expired visitor is sent to renew; the request goes back for review | ✅ |
| Inactive account page | ✅ |

### Events, trooper side (`events.spec.js`)

| Area | Status |
|------|--------|
| List, calendar and map; completed troops listed apart | ✅ |
| Sign up, pick a costume and backup, add a guest and a friend, cancel | ✅ |
| Mission brief must be acknowledged before sign-up opens | ✅ |
| Watch and unwatch an event; calendar (.ics) download; roster download refused | ✅ |
| Upload a photo to the mission review | ✅ |
| Report attendance ("Made It") after a troop | ✅ |

The `trooper` persona (`E2E Trooper`) owns these sign-ups, so the notifications they send stay
out of the `member` persona's bell.

### Events, Command Staff side (`event-admin.spec.js`)

| Area | Status |
|------|--------|
| Create an event and view it; rename; copy; cancel (shows under cancelled, off the list) | ✅ |
| Edit and Copy shown to Command Staff on the event page, not to members | ✅ |
| Add a shift; add and remove a station; record charity | ✅ |
| Roster: add a trooper with the picker, remove them, change a status; roster CSV download | ✅ |
| Administrative upload, send to the mission review, delete | ✅ |
| Broadcast a message (a going trooper gets it); share a read-only roster link a guest can open | ✅ |

### Account (`account.spec.js`)

| Area | Status |
|------|--------|
| Profile: display name, phone and theme saved; display name required | ✅ |
| Notification frequency and per-club event notifications saved | ✅ |
| Costumes: find one, add it to the armory for a club, remove another | ✅ |
| Ask to join another club (shows as pending) | ✅ |
| Notices page; a notice on the event list until dismissed | ✅ |
| Request deletion (must type DELETE; signs out), sign back in and cancel | ✅ |

The `account` persona (`E2E Account Trooper`) owns these changes.

### Approval queues (`approvals-queues.spec.js`)

| Area | Status |
|------|--------|
| Deny an application with a reason; the recruit signs in and sees it | ✅ |
| Approve a request to join a squad (shows on the trooper's memberships); deny another | ✅ |
| A moderator asks for two troopers to become event coordinators; an administrator approves one and denies the other | ✅ |

### Trooper admin (`trooper-admin.spec.js`)

| Area | Status |
|------|--------|
| Search by email; filter by role | ✅ |
| Edit a profile (legal name, phone, status); the status change shows in the change log; legal name and a unique email are required | ✅ |
| A moderator can't open the profile of a trooper outside their clubs, and has no Authority tab | ✅ |
| Memberships: change the member ID, status and unit, then remove the membership | ✅ |
| Costumes and most recent troop tabs | ✅ |
| Recruit a trooper into a unit with a member ID | ✅ |
| Authority: make a trooper a moderator of a garrison (its squad follows) | ✅ |
| Guardian: a cadet under 18 needs the email of an adult already in the tracker | ✅ |
| Mark a trooper created in error (badge in the list) and another R.I.P. (memorial notice), through Status | ✅ |
| Flag do not trust with a reason, then clear it | ✅ |

### Costumes and costume credits (`costumes.spec.js`)

| Area | Status |
|------|--------|
| Create a costume (name required) and give it to a club | ✅ |
| Rename a costume; the name must be unused | ✅ |
| Delete a costume, with the warning that troopers will lose it | ✅ |
| Costume Approvals: approve one costume a trooper added, deny another | ✅ |
| Revoke a trooper's costume, then undo | ✅ |
| A do-not-trust trooper's "Made It" waits in Troop Verifications; a moderator approves one troop and removes another | ✅ |

### Awards, notices, organizations, FAQ (`content-admin.spec.js`)

| Area | Status |
|------|--------|
| A moderator creates an award (name required), renames it, gives it to a trooper, takes it back | ✅ |
| A moderator posts a notice to a garrison, copies it for next month, edits the copy (Active and Future lists) | ✅ |
| An administrator adds a unit under a garrison (name required), renames it, uploads a logo | ✅ |
| An administrator writes a FAQ section and question, a member reads it on the FAQ page, then both are deleted | ✅ |

### Service records and reports (`service-records.spec.js`)

| Area | Status |
|------|--------|
| A trooper's record: troops per club, History, Awards and Costumes tabs; Edit link only for Command Staff | ✅ |
| Leaderboard; a top costume's rankings | ✅ |
| Awards from the last 360 days, achievements from the last 30; Command Staff page | ✅ |
| Missing Credit: assign a club, the troop then counts on the record | ✅ |
| Reports dashboard (day ranges), Event Summary, Event Types Counts, Troopers Without Activity, Status Change Log | ✅ |
| Leaderboard narrowed to a club; Trooper Event Summary by club and its CSV; Donation Event Summary with "charity data only"; Costume Used Most (MySQL only, see above) | ✅ |

### Plugins and system (`plugins-system.spec.js`)

| Area | Status |
|------|--------|
| A system owner saves a plugin's settings, enables it, then disables it | ✅ |
| System Check reports on PHP, the database and storage | ✅ |
| Plugins and System Check refused to moderators | ✅ |
| A shared event link: preview card tags and image for anyone, details only after signing in | ✅ |
| Search from the header for a trooper; search for an event | ✅ |

### Roles (`pages.spec.js`)

| Area | Status |
|------|--------|
| Handler and visitor open every member page and are refused Command Staff | ✅ |
| Event coordinator opens member pages and the Command Staff event pages, and is refused the rest | ✅ |
| Staff Officer opens moderator and staff pages, and is refused the developer tools (Plugins, System Check, Merge) | ✅ |

### Accessibility (`a11y.spec.js`)

| Area | Status |
|------|--------|
| Guest pages (login, sign up, FAQ) at desktop and phone width | ✅ |
| Member pages and an event page at desktop and phone width | ✅ |
| Command Staff pages, and every tab of the Command Staff event page | ✅ |

### Other flows

| Area | Spec | Status |
|------|------|--------|
| Creating an event: a failed create keeps the form, a pasted request fills it in, Create button on phones | `event-create.spec.js` | ✅ |
| Troop corrections: a trooper asks for a missing troop, the coordinator or moderators decide | `troop-corrections.spec.js` | ✅ |
| Notification bell and inbox | `notifications.spec.js` | ✅ |
| Date pickers with a mouse and on a touch screen | `date-pickers.spec.js` | ✅ |
| The sign-up tour on the event page | `signup-tour.spec.js` | ✅ |
| Navbar fits at its narrowest one-row width | `navbar.spec.js` | ✅ |
| No layout shift while fonts and the footer load | `layout-shift.spec.js` | ✅ |
| Analytics plugin identifies and forgets the trooper | `plugins-analytics.spec.js` | ✅ |
| Galactic Holidays plugin: every day's entrance and accessibility, own theme, April Fools' words, anniversary badge | `plugins-galactic-holidays.spec.js` | ✅ |
| Ask plugin answers and opens the page; FAQ offers Ask | `plugins-assistant.spec.js` | ✅ |

Every area in the original plan is covered. New pages and flows add a row to their area's
table, or a new section, in the PR that adds them.
