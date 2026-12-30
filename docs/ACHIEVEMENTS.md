# Achievements

TroopTracker has two recognition systems:

| System | Purpose | Storage | How records are created |
|---|---|---|---|
| Achievements | Automatic milestones and metrics based on trooper activity | `tt_trooper_achievements` | Scheduled recalculation command |
| Awards | Manual organization-defined recognition | `tt_awards`, `tt_award_troopers` | Admin award tools |

This document covers automatic achievements.

---

## Scheduled calculation

Achievements are recalculated by:

```bash
php artisan tracker:calculate-trooper-achievements
```

The scheduler runs this daily at 2:00 AM in `routes/console.php`.

The command dispatches `RecalculateTrooperRank`, handled by:

```text
app/Messages/Troopers/Commands/RecalculateTrooperRank.php
```

The handler processes troopers in chunks and writes rows to `tt_trooper_achievements`.

For large backfills, disable milestone notifications:

```bash
php artisan tracker:calculate-trooper-achievements --without-notifications
```

This still creates missing milestone rows and prints a summary of created milestones, but does not dispatch per-milestone notification jobs. Milestones touched during this mode are marked with `notification_sent_at` so a later scheduled run does not send the suppressed notifications.

---

## Achievement types

Achievement definitions live in:

```text
app/Enums/AchievementType.php
```

The enum controls:

- Stored `type` value
- Whether the value is numeric or boolean via `valueType()`
- Icon via `toIcon()`
- Title via `toTitle()`
- Description via `toDescription()`
- Troops needed, for a troop milestone, via `troopCount()`
- Whether it is a public milestone via `isMilestone()`

### Metrics

Metrics are updated every calculation run with `updateOrCreate`.

| Type | Meaning |
|---|---|
| `TROOPER_RANK` | Rank position among all troopers by attended shift count |
| `TROOPER_SHIFTS` | Total attended shifts |
| `VOLUNTEER_HOURS` | Total effective charity hours from attended closed shifts |
| `DIRECT_FUNDS` | Total direct funds from attended closed shifts |
| `INDIRECT_FUNDS` | Total indirect funds from attended closed shifts |
| `DONATION_MONTHS` | Distinct donation months from XenForo/local donation data |
| `TOTAL_DONATED` | Total donated from XenForo/local donation data |

Metrics are global only.

### Milestones

Milestones are looked up by trooper, type, and optional organization. Missing milestones are created once, preserving the original `achievement_date` on later recalculations.

Troop-count milestones:

```text
FIRST_TROOP
TROOPED_10
TROOPED_25
TROOPED_50
TROOPED_75
TROOPED_100
TROOPED_150
TROOPED_200
TROOPED_250
TROOPED_300
TROOPED_400
TROOPED_500
TROOPED_501
```

### Club names and ribbons

Every club has the same troop milestones, but its own award names and ribbon colours:

- Names: `app/Enums/AchievementRibbon.php`. `forOrganization()` picks a club's set by its synchronizer key, then by its name. The overall milestones use the "All clubs" set, and so does a club without a set of its own.
- Colours: `resources/svelte/pages/service-records/components/Ribbon.svelte`. Each club's base colour needs at least 3:1 contrast with the card background (`--tt-card-bg`) of every theme.
- Pattern: `resources/svelte/pages/service-records/models/ribbon-pattern.ts`, the same for every club: up to four stripes until 75 troops, silver stars from 100, gold stars from 300, and a gold frame at 501.

![Every club's ribbons and award names](images/achievements/ribbons-by-club.png)

To give another club its own set, add a case and its names to `AchievementRibbon`, the names to `lang/en/achievements.php`, and a `.ribbon-<value>` colour block to `Ribbon.svelte`.

Donation milestones:

```text
SUPPORTER_12_MONTHS
SUPPORTER_24_MONTHS
SUPPORTER_36_MONTHS
SUPPORTER_60_MONTHS
DONATED_100
DONATED_250
DONATED_500
DONATED_1000
```

---

## Global vs. club-scoped achievements

`tt_trooper_achievements.organization_id` determines the scope:

| `organization_id` | Meaning |
|---|---|
| `null` | Global achievement |
| organization ID | Club-scoped achievement for that top-level club |

Global troop milestones count all attended shifts.

Club-scoped troop milestones mirror the same troop-count thresholds, but count only shifts credited to that top-level club.

### Why `organization_coalesce_id` exists

The table also has a generated `organization_coalesce_id` column:

```text
COALESCE(organization_id, 0)
```

This exists only to enforce uniqueness.

MySQL allows multiple `NULL` values inside a unique index, so a unique index on `(trooper_id, type, organization_id)` would not reliably prevent duplicate global achievements. The generated coalesced column turns global achievements into value `0`, allowing this unique constraint:

```text
(trooper_id, type, organization_coalesce_id)
```

Application code should use `organization_id`; `organization_coalesce_id` is a database helper.

---

## Club troop credit rules

Club milestone counts are calculated from attended `EventTrooper` records.

For each attended shift:

1. If `costume_organization_ids` is non-empty, those organizations receive credit.
2. Otherwise, `event_troopers.organization_id` receives credit.
3. Credited organizations roll up to their top-level club using `tt_organizations.node_path`.
4. A shift can count only once per top-level club, even if multiple credited org IDs belong to the same club.

This matches the service-record troop credit behavior.

---

## Notifications

When a milestone row has no `notification_sent_at` timestamp and notifications are enabled, it remains pending for the daily roundup. The scheduler runs:

```text
tracker:send-daily-milestone-notifications
```

at 8:00 AM. The command dispatches `SendTrooperMilestoneNotificationsJob`, which groups all pending milestones into one recipient-specific notification across each enabled mail, database, and FCM channel. Administrators and in-scope moderators receive only troopers belonging to organizations they selected for notifications. Processed milestones are then stamped with `notification_sent_at`.

Club-scoped milestones use the same notification path as global milestones. Overall milestones that only repeat a club's (see [Display](#display)) are stamped without being listed. Notification bodies and milestone emails use `TrooperAchievement::display_description`, so every troop milestone says what it counts, for example:

```text
501st Legion: 10 Troops - Frontier Service Ribbon
All clubs: 25 Troops - Galactic Duty Medal
```

---

## Display

Recent milestone activity is loaded by:

```text
app/Messages/Troopers/Queries/GetTrooperAchievements.php
```

Trooper service-record summaries are loaded by:

```text
app/Messages/Troopers/Queries/GetTrooperServiceRecord.php
```

The service record shows troop milestones as ribbons, one rack per club, and the rest as a list. They are grouped in this order:

1. Global troop-count milestones
2. Club troop-count milestones, grouped by club name
3. Donation milestones
4. Other milestone types

`TrooperAchievement::display_description` starts every troop milestone with what it counts: the club's name, or "All clubs" for a global one.

A trooper who troops with one club reaches each overall milestone along with the club's, so showing both only repeats it. Lists use the `withoutRepeats()` scope, which keeps the club's: the service record, the Achievements page, the daily roundup and Wrapped. An overall milestone still shows when the trooper has milestones with a second club, or when their club hasn't reached the same one (some of their troops had no club credited). The rows left out are still stored, so they appear once the trooper troops with a second club.

---

## Adding a new achievement

1. Add a case to `AchievementType`.
2. Update `valueType()` if the achievement is numeric.
3. Add icon/title/description handling in `toIcon()`, `toTitle()`, and `toDescription()`.
4. Add the case to `isMilestone()` if it should appear in milestone feeds and trigger milestone notifications.
5. Add calculation logic in `RecalculateTrooperRank`.
6. Add display ordering/grouping in `TrooperAchievement` if needed.
7. Add tests for calculation, storage, display, and notification behavior.

For another troop-count threshold, add it to the threshold map in `RecalculateTrooperRank`, `troopCount()`, each club's names in `AchievementRibbon`, and `ribbon-pattern.ts`. The same threshold map is used for both global and club-scoped troop milestones.

For a non-troop club achievement, decide whether it should be global-only or organization-scoped before adding storage/calculation behavior.

---

## Common checks

Run the recalculation manually:

```bash
php artisan tracker:calculate-trooper-achievements
```

Run a backfill without sending milestone notifications:

```bash
php artisan tracker:calculate-trooper-achievements --without-notifications
```

Run focused tests:

```bash
php artisan test \
  tests/Feature/Models/TrooperAchievementTest.php \
  tests/Unit/Messages/Troopers/Commands/RecalculateTrooperRankTest.php \
  tests/Unit/Messages/Troopers/Queries/GetTrooperAchievementsTest.php \
  tests/Unit/Messages/Troopers/Queries/GetTrooperServiceRecordTest.php \
  tests/Feature/Jobs/SendTrooperMilestoneNotificationsJobTest.php \
  tests/Feature/Mail/Admin/Troopers/TrooperMilestoneMailTest.php
```
