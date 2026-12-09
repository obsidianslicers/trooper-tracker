import { describe, expect, it, vi } from 'vitest';
import { TIMELINE } from '../../resources/svelte/models/ShareCard';
import { drawReelFrame, reelFor, reelLength, sceneStarts } from '../../resources/svelte/models/VideoReel';
import { WrappedStoryViewModel } from '../../resources/svelte/models/WrappedStoryViewModel.svelte';
import { props } from './story';

describe('reelFor', () => {
    it('shows the story highlights in order, then the card', () => {
        const reel = reelFor(new WrappedStoryViewModel(props()));

        expect(reel.scenes.map((scene) => scene.kind)).toEqual(['intro', 'count', 'count', 'months', 'list', 'list']);
        expect(reel.scenes[1]).toMatchObject({ lead: 'In 2026 you suited up for', unit: 'troops' });
        expect(reel.scenes[4]).toMatchObject({ title: 'Your most-worn armor' });
        expect((reel.scenes[5] as { items: unknown[] }).items.length).toBeLessThanOrEqual(3);
        expect(reel.card.title).toBe('2026 Wrapped');

        const starts = sceneStarts(reel);
        expect(starts[0]).toBe(0);
        expect(reelLength(reel)).toBeCloseTo(starts[starts.length - 1] + TIMELINE.tagline + 1.3);
    });

    it('leaves out scenes with nothing to show', () => {
        const vm = new WrappedStoryViewModel(
            props({ hours: 0, busiest_month: null, costumes: [], squad: [] }),
        );

        expect(reelFor(vm).scenes.map((scene) => scene.kind)).toEqual(['intro', 'count']);
    });

    it('draws every moment without failing', () => {
        const reel = reelFor(new WrappedStoryViewModel(props()));
        const ctx = new Proxy({ measureText: () => ({ width: 10 }) } as Record<string, unknown>, {
            get: (target, key) => target[key as string] ?? (() => ({ addColorStop: vi.fn() })),
            set: () => true,
        });

        for (let t = 0; t <= reelLength(reel); t += 0.25) {
            drawReelFrame(ctx as unknown as CanvasRenderingContext2D, reel, 'sans-serif', t);
        }
    });
});
