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
    it('shows every slide in story order, with the card as its summary', () => {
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
            'medals',
            'standing',
            'garrison',
            'card',
            'holidays',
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

        expect(reel.scenes[8]).toMatchObject({
            medals: [{ description: '25 Troops - Outer Rim Campaign Medal', icon: 'fa-medal' }],
            lines: ['Awarded: Trooper of the Month', 'You shared 3 photos from your troops.'],
        });
        expect(reel.scenes[9]).toMatchObject({ big: 'Top 5%', headline: null });
        expect(reel.scenes[10]).toMatchObject({ value: 600, unit: 'troops' });
        expect((reel.scenes[10] as { stats: unknown[] }).stats).toHaveLength(3);
        expect(reel.scenes[12]).toMatchObject({
            greeting: 'Happy holidays',
            force: 'May the Force be with you in 2027.',
        });

        const starts = sceneStarts(reel);
        expect(starts[0]).toBe(0);
        expect(reel.scenes[11].kind).toBe('card');
        expect(reelLength(reel)).toBeCloseTo(starts[11] + TIMELINE.tagline + 2.5 + 6);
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
                milestones: [],
                awards: [],
                standing: { rank: 1, troopers: 1, top_percent: 100 },
            }),
        );
        const reel = reelFor(vm);

        expect(reel.scenes.map((scene) => scene.kind)).toEqual([
            'intro',
            'stat',
            'standing',
            'garrison',
            'card',
            'holidays',
        ]);
        expect(reel.scenes[2]).toMatchObject({ big: null, headline: 'One of 1' });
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
        const drawImage = vi.fn();
        const methods: Record<string, unknown> = { measureText: () => ({ width: 10 }), drawImage };
        const ctx = new Proxy(methods, {
            get: (target, key) => target[key as string] ?? (() => ({ addColorStop: vi.fn() })),
            set: () => true,
        });
        // The crawl is laid out on a canvas of its own before it's tilted onto the frame.
        vi.stubGlobal(
            'OffscreenCanvas',
            class {
                constructor(
                    public width: number,
                    public height: number,
                ) {}

                getContext(): unknown {
                    return ctx;
                }
            },
        );

        for (let t = 0; t <= reelLength(reel); t += 0.25) {
            drawReelFrame(ctx as unknown as CanvasRenderingContext2D, reel, 'sans-serif', t);
        }

        expect(drawImage).toHaveBeenCalled();
        vi.unstubAllGlobals();
    });
});
