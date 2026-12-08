import type { PlayerProps, WrappedStory } from '../../resources/svelte/models/types';

export function story(overrides: Partial<WrappedStory> = {}): WrappedStory {
    return {
        year: 2026,
        trooper_name: 'TK Ace',
        tracker_name: 'Sunrise Garrison Tracker',
        troops: 24,
        hours: 70,
        funds: 1250,
        charities: ['Make-A-Wish'],
        months: Array.from({ length: 12 }, (_, index) => ({ label: `M${index + 1}`, troops: index % 3 })),
        busiest_month: { label: 'July', troops: 4 },
        month_streak: 5,
        favorite_weekday: { label: 'Saturday', troops: 12 },
        first_troop: { event: 'New Year Parade', date: 'Jan 1, 2026' },
        last_troop: { event: 'Holiday Toy Drive', date: 'Dec 5, 2026' },
        costumes: [{ name: 'TK Stormtrooper', troops: 18 }, { name: 'TD Sandtrooper', troops: 6 }],
        handler_troops: 2,
        event_types: [{ name: 'Parade', troops: 10 }, { name: 'Hospital Visit', troops: 8 }],
        biggest_troop: { event: 'Downtown Parade', date: 'Jul 4, 2026', troopers: 42 },
        squad: [
            { name: 'Jordan Lee', troops: 11, photo: 'https://example.test/jordan.jpg' },
            { name: 'Sam Ortiz', troops: 4, photo: null },
        ],
        milestones: [{ description: '25 Troops - Outer Rim Campaign Medal', icon: 'fa-medal' }],
        awards: ['Trooper of the Month'],
        photos: 3,
        standing: { rank: 2, troopers: 40, top_percent: 5 },
        garrison: { troops: 600, troopers: 40, hours: 1800, funds: 25000 },
        ...overrides,
    };
}

export function props(overrides: Partial<WrappedStory> = {}): PlayerProps {
    return { story: story(overrides), close_url: '/plugins/wrapped', music_url: null, locale: 'en', messages: {} };
}
