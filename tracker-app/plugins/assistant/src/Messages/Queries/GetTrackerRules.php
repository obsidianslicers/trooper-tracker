<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Messages\Queries;

use App\Models\EventType;
use App\Plugins\PluginManager;
use App\Support\OneTroopPerDay;
use Hyperdrive\Message;

/**
 * How this tracker works on one topic, built from its live settings and data (event types, the
 * one-troop-per-day rule, the tentative cutoff...), so answers follow this garrison's set-up.
 *
 * The text is English facts for Claude, not member-facing copy: Claude answers in the member's
 * language. Each fact mirrors the code named beside it; keep them in step.
 *
 * @method static string call(string $topic)
 */
final class GetTrackerRules extends Message
{
    public const TOPICS = [
        'troop_counting',
        'event_types',
        'milestones_and_rank',
        'hours_and_charity',
        'sign_ups',
    ];

    /** RecalculateTrooperRank::troopThresholds() */
    private const TROOP_MILESTONES = [1, 10, 25, 50, 75, 100, 150, 200, 250, 300, 400, 500, 501];

    public function __construct(private readonly string $topic) {}

    public function handle(PluginManager $plugins): string
    {
        $lines = match ($this->topic)
        {
            'troop_counting' => $this->troopCounting($plugins),
            'event_types' => $this->eventTypes(),
            'milestones_and_rank' => $this->milestonesAndRank(),
            'hours_and_charity' => $this->hoursAndCharity(),
            'sign_ups' => $this->signUps(),
            default => ['Unknown topic. Topics: '.implode(', ', self::TOPICS).'.'],
        };

        return implode("\n", array_map(fn (string $line): string => '- '.$line, $lines));
    }

    /**
     * HasOrgCreditAnnotation, HasEventTrooperScopes::scopeCounted, OneTroopPerDay,
     * routes/console.php (tracker:calculate-trooper-achievements).
     *
     * @return list<string>
     */
    private function troopCounting(PluginManager $plugins): array
    {
        $lines = [
            'A troop is one shift the trooper attended. Only sign-ups marked Attended count. Going, stand-by, tentative, pending, cancelled, no-show, not picked and unable to attend never count.',
            'After an event, each trooper confirms the shifts they worked (Troops to confirm on their service record, or the link in the reminder email), or command staff mark attendance on the roster. A shift counts once it is marked Attended.',
            $this->uncountedTypesLine(),
            OneTroopPerDay::isOn()
                ? 'One troop per day is ON: if a trooper attends more than one shift of the same event on the same day, only the earliest counts as a troop. Hours and charity still count for every shift.'
                : 'One troop per day is OFF: every attended shift counts as its own troop, even several shifts of one event on the same day.',
            'Club credit: a counted troop is credited to the club(s) the trooper chose at sign-up or confirmation for the costume they wore (clubs that approved that costume for them). A handler, or a trooper without a costume, is credited to the clubs they are a member of. Credit to a unit or region also counts for the club above it.',
            'Credit is historical: leaving a club later does not remove troops already credited to it.',
            'Troop totals, rank and milestones on service records and the leaderboard are recalculated every night at 2:00 ('.config('tracker.calendar.timezone').'), so a newly confirmed troop shows in the totals the next day.',
            'A troop that is missing or wrong can be fixed with the Request troop credit form; command staff review it.',
        ];

        if ($plugins->isEnabled('holonet'))
        {
            $lines[] = 'HoloNet: troops from other garrisons\' trackers that the trooper linked show on their service record as All-Time Troops, but never count toward this tracker\'s totals, leaderboard, awards or milestones.';
        }

        return $lines;
    }

    private function uncountedTypesLine(): string
    {
        $names = EventType::query()
            ->where(EventType::IS_COUNTED, false)
            ->orderBy(EventType::SORT_ORDER)
            ->pluck(EventType::NAME);

        return $names->isEmpty()
            ? 'Every event type counts toward troop totals on this tracker.'
            : 'These event types do NOT count toward troop totals (attending still counts for hours and charity): '
                .$names->implode(', ').'. Every other event type counts.';
    }

    /**
     * @return list<string>
     */
    private function eventTypes(): array
    {
        $types = EventType::query()
            ->where(EventType::IS_ACTIVE, true)
            ->orderBy(EventType::SORT_ORDER)
            ->get();

        if ($types->isEmpty())
        {
            return ['No event types are set up. Every event counts as a troop and needs a costume.'];
        }

        return $types->map(fn (EventType $type): string => sprintf(
            '%s: %s, %s.%s',
            $type->name,
            $type->is_counted ? 'counts as a troop' : 'does NOT count as a troop',
            $type->is_costume_required ? 'costume required' : 'no costume needed',
            $type->description ? ' '.trim($type->description) : '',
        ))->values()->all();
    }

    /**
     * RecalculateTrooperRank, Trooper::getTitleByTrooperRank().
     *
     * @return list<string>
     */
    private function milestonesAndRank(): array
    {
        return [
            'Troop milestones are earned at '.implode(', ', self::TROOP_MILESTONES).' counted troops, overall and separately for each club the troops were credited to. Milestone names depend on the trooper\'s theme; the Achievements page lists them.',
            'Rank is the trooper\'s place among all troopers by number of counted troops (rank 1 has the most). The rank title shown depends on that place and the trooper\'s theme; with fewer than 2 troops the trooper has the starting title (Recruit, Cadet...).',
            'Donation milestones come from the months and amounts donated to the garrison.',
            'All of these are recalculated every night at 2:00, not the moment a troop is confirmed.',
        ];
    }

    /**
     * RecalculateTrooperRank::computeMetrics(), EventShift::effective_charity_hours.
     *
     * @return list<string>
     */
    private function hoursAndCharity(): array
    {
        return [
            'Volunteer hours: every attended shift of a closed event adds its length in whole hours, unless the event sets charity hours for that shift, which are used instead.',
            'Hours and charity count for every attended shift, including event types that do not count as troops and repeat shifts under the one-troop-per-day rule.',
            'Charity raised is recorded per shift by command staff, as direct and indirect funds. A trooper\'s charity totals add up the amounts of every shift they attended.',
            'Totals are recalculated every night at 2:00.',
        ];
    }

    /**
     * docs/TROOPER_SIGNUP_LIMITS.md, SignUpEventTrooper, config tracker.tentative_cutoff_days.
     *
     * @return list<string>
     */
    private function signUps(): array
    {
        $cutoff = config('tracker.tentative_cutoff_days');

        return [
            'Members sign up per shift on the event page. Statuses: Going (has a spot), Stand-by (waiting list, moved up when a spot opens), Tentative (maybe), Pending (going but has not picked a costume or "attending without a costume" yet), Cancelled.',
            'A sign-up goes to Stand-by when the shift, the trooper\'s club, or the handler spots are full, and always on events where command staff pick the troopers (manual selection).',
            filled($cutoff)
                ? "Tentative can't be chosen within {$cutoff} days of the event start."
                : 'Tentative can be chosen up to the event start.',
            'Sign-up can be blocked when the shift is closed, the mission brief must be acknowledged first, the event limits how many shifts one trooper may take, or for minors: the event must allow minors and a guardian must already be signed up for the same shift.',
            'Once Going, adult troopers may add friends (other troopers) and guests if the event allows them.',
            'To cancel or change costume, open the event and use the controls next to the sign-up.',
        ];
    }
}
