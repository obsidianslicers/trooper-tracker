import { describe, expect, it, vi } from 'vitest';
import { drawShareCard, layoutStats, shareCardFor } from '../../resources/svelte/models/ShareCard';
import { WrappedStoryViewModel } from '../../resources/svelte/models/WrappedStoryViewModel.svelte';
import { props } from './story';

describe('shareCardFor', () => {
    it('puts the year in numbers on the card, translated', () => {
        const card = shareCardFor(new WrappedStoryViewModel(props()));

        expect(card.title).toBe('2026 Wrapped');
        expect(card.name).toBe('TK Ace');
        expect(card.filename).toBe('wrapped-2026.png');
        expect(card.tagline).toBe('May the Force be with you in 2027.');
        expect(card.stats.map((stat) => [stat.label, stat.value])).toEqual([
            ['Troops', '24'],
            ['Hours', '70'],
            ['Raised', '$1,250'],
            ['Busiest month', 'July'],
            ['Top armor', 'TK Stormtrooper'],
            ['Wingmate', 'Jordan Lee'],
        ]);
    });

    it('leaves out what the year did not have', () => {
        const vm = new WrappedStoryViewModel(props({ funds: 0, costumes: [], squad: [], busiest_month: null }));

        expect(shareCardFor(vm).stats.map((stat) => stat.label)).toEqual(['Troops', 'Hours']);
    });

    it('draws every line of the card', () => {
        const card = shareCardFor(new WrappedStoryViewModel(props()));
        const fillText = vi.fn();
        const ctx = new Proxy({ fillText, measureText: () => ({ width: 10 }) } as Record<string, unknown>, {
            get: (target, key) => target[key as string] ?? (() => ({ addColorStop: vi.fn() })),
            set: () => true,
        });

        drawShareCard(ctx as unknown as CanvasRenderingContext2D, card, 'sans-serif');

        const drawn = fillText.mock.calls.map((call) => call[0]);
        expect(drawn).toEqual(expect.arrayContaining(['2026 Wrapped', 'TK Ace', 'Jordan Lee', 'Sunrise Garrison Tracker']));
    });

    it('starts a wide stat on a new row after a short one left alone', () => {
        const short = (label: string) => ({ label, value: '1', is_wide: false });
        const wide = (label: string) => ({ label, value: 'Stormtrooper: ANH Stunt', is_wide: true });
        const { placed, height } = layoutStats([
            short('Troops'), short('Hours'), short('Busiest month'), wide('Top armor'), wide('Wingmate'),
        ]);

        expect(placed.map(({ stat, x, y }) => [stat.label, x, y])).toEqual([
            ['Troops', 140, 0],
            ['Hours', 560, 0],
            ['Busiest month', 140, 170],
            ['Top armor', 140, 340],
            ['Wingmate', 140, 490],
        ]);
        expect(height).toBe(640);
    });
});
