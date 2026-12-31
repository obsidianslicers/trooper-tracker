<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\GalacticHolidays\Support;

/**
 * The made-up away missions shown above the events list. They live only here: none is an
 * event, so none can be signed up for, notified, put on a calendar or counted.
 */
final class AwayMissions
{
    /**
     * Each value is a key in lang/<locale>/missions.php.
     */
    private const MISSIONS = [
        [
            'icon' => 'fa-paw',
            'name' => 'Tribble Round-Up',
            'place' => 'Pet Expo, Hall C',
            'briefing' => 'A few small, fluffy guests got loose. Volunteers needed to collect them. Bring a bag.',
            'punchline' => 'There are now 4,096 of them. Bring more bags.',
        ],
        [
            'icon' => 'fa-shirt',
            'name' => 'Red Shirt Appreciation Day',
            'place' => 'Away team landing site, Sector 7',
            'briefing' => 'Wear red. Stand at the front. Nothing could possibly go wrong.',
            'punchline' => 'Your red shirt is ready. So is your replacement.',
        ],
        [
            'icon' => 'fa-bolt',
            'name' => 'Transporter Test Run',
            'place' => 'Cargo Bay 2',
            'briefing' => 'Arrive as one trooper, leave as one trooper. Results may vary.',
            'punchline' => 'You have been beamed to the parking lot. Your helmet has been beamed to a different convention.',
        ],
        [
            'icon' => 'fa-gauge-high',
            'name' => 'Warp Speed Parade',
            'place' => 'Main Street, all of it, at once',
            'briefing' => 'Parade route: 3 miles. Expected time: 0.0004 seconds. Please do not blink.',
            'punchline' => 'You missed it. Everyone missed it. The crowd says it was lovely.',
        ],
        [
            'icon' => 'fa-cube',
            'name' => 'Holodeck Safety Inspection',
            'place' => 'Holodeck 3',
            'briefing' => 'The safeties are on. Probably. Costume: whatever the holodeck decides.',
            'punchline' => 'The safeties were off. You are now a 1940s detective with a very serious hat.',
        ],
        [
            'icon' => 'fa-bullseye',
            'name' => 'Stormtrooper Accuracy Clinic',
            'place' => 'Phaser range, Deck 12',
            'briefing' => 'A visiting security officer teaches aiming. The targets have been made extra large, just in case.',
            'punchline' => 'The targets were not large enough.',
        ],
        [
            'icon' => 'fa-soap',
            'name' => 'No-Win Scenario Car Wash',
            'place' => 'Starbase parking lot',
            'briefing' => 'A charity training exercise in washing cars that cannot be washed. Bring your own sponge.',
            'punchline' => 'Every car came out dirtier. Command calls it a lesson in character.',
        ],
        [
            'icon' => 'fa-masks-theater',
            'name' => 'Warrior Opera Night',
            'place' => 'Public library, back room',
            'briefing' => 'Three hours, no intermission. Bring earplugs. Do not let the singers see the earplugs.',
            'punchline' => 'They saw the earplugs. You are now in the second act.',
        ],
        [
            'icon' => 'fa-hand',
            'name' => 'First Contact Meet and Greet',
            'place' => 'The diner on Route 1',
            'briefing' => 'Visitors arrive by warp ship at noon. Be polite, and please do not ask about the ears.',
            'punchline' => 'You asked about the ears.',
        ],
    ];

    /**
     * @return list<array{icon: string, name: string, place: string, briefing: string, punchline: string}>
     */
    public function all(): array
    {
        return self::MISSIONS;
    }

    /**
     * A few at random, so each visit to the events list shows different ones.
     *
     * @return list<array{icon: string, name: string, place: string, briefing: string, punchline: string}>
     */
    public function pick(int $count): array
    {
        return collect(self::MISSIONS)->shuffle()->take($count)->values()->all();
    }
}
