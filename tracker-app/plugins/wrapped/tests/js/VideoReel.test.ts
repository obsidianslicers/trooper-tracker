import { describe, expect, it, vi } from 'vitest';
import { TIMELINE } from '../../resources/svelte/models/ShareCard';
import {
    drawReelFrame,
    loadReelPhotos,
    reelFor,
    reelLength,
    sceneStarts,
} from '../../resources/svelte/models/VideoReel';
import { WrappedStoryViewModel } from '../../resources/svelte/models/WrappedStoryViewModel.svelte';
import { props } from './story';

describe('reelFor', () => {
    it('shows the story highlights in order, then the card', () => {
        const reel = reelFor(new WrappedStoryViewModel(props()));

        expect(reel.scenes.map((scene) => scene.kind)).toEqual([
            'intro',
            'stat',
            'stat',
            'stat',
            'months',
            'ranked',
            'ranked',
            'squad',
        ]);
        expect(reel.scenes[1]).toMatchObject({
            kicker: 'In 2026 you suited up for',
            unit: 'troops',
            value: 24,
        });
        expect(reel.scenes[3]).toMatchObject({
            kicker: 'Your troops raised',
            money: true,
        });
        expect(reel.scenes[5]).toMatchObject({
            kicker: 'Your most-worn armor',
            headline: 'TK Stormtrooper',
        });
        expect(reel.scenes[6]).toMatchObject({ headline: 'Mostly Parade' });
        expect((reel.scenes[7] as { members: { photo: string | null }[] }).members[0].photo).toBe(
            'https://example.test/jordan.jpg',
        );
        expect(reel.card.title).toBe('2026 Wrapped');

        const starts = sceneStarts(reel);
        expect(starts[0]).toBe(0);
        expect(reelLength(reel)).toBeCloseTo(starts[starts.length - 1] + TIMELINE.tagline + 1.3);
    });

    it('leaves out scenes with nothing to show', () => {
        const vm = new WrappedStoryViewModel(
            props({
                hours: 0,
                funds: 0,
                busiest_month: null,
                costumes: [],
                event_types: [],
                squad: [],
            }),
        );

        expect(reelFor(vm).scenes.map((scene) => scene.kind)).toEqual(['intro', 'stat']);
    });

    it('loads the squad photos it can, and leaves out the rest', async () => {
        const reel = reelFor(new WrappedStoryViewModel(props()));
        const image = {} as CanvasImageSource;

        await loadReelPhotos(reel, async (url) => {
            if (url.includes('jordan')) return image;
            throw new Error('blocked');
        });

        expect(reel.photos.get('https://example.test/jordan.jpg')).toBe(image);
        expect(reel.photos.size).toBe(1);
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
