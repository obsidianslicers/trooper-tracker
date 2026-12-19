// @vitest-environment jsdom
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { reelFor, reelLength } from '../../resources/svelte/models/VideoReel';
import { appVideoChannel, sendVideoToApp, StoryVideoMaker } from '../../resources/svelte/models/StoryVideo';
import { WrappedStoryViewModel } from '../../resources/svelte/models/WrappedStoryViewModel.svelte';
import { props } from './story';

const reel = reelFor(new WrappedStoryViewModel(props()));
let stream: { getTracks: () => unknown[]; addTrack: ReturnType<typeof vi.fn> };

class FakeRecorder {
    ondataavailable: ((event: { data: Blob }) => void) | null = null;
    onstop: (() => void) | null = null;
    start = vi.fn();
    stop = vi.fn(() => {
        this.ondataavailable?.({ data: new Blob(['frames'], { type: 'video/mp4' }) });
        this.onstop?.();
    });
}

beforeEach(() => {
    const ctx = new Proxy({ measureText: () => ({ width: 10 }) } as Record<string, unknown>, {
        get: (target, key) => target[key as string] ?? (() => ({ addColorStop: vi.fn() })),
        set: () => true,
    });
    HTMLCanvasElement.prototype.getContext = vi.fn(() => ctx) as never;
    stream = { getTracks: () => [], addTrack: vi.fn() };
    (HTMLCanvasElement.prototype as unknown as { captureStream: () => unknown }).captureStream = () => stream;
});

function maker(supported: string[]) {
    let clock = 0;
    const recorder = new FakeRecorder();
    const subject = new StoryVideoMaker({
        now: () => clock,
        nextFrame: (callback) => {
            clock += 0.5;
            callback();
        },
        isTypeSupported: (type) => supported.includes(type),
        createRecorder: () => recorder as unknown as MediaRecorder,
        loadPhoto: async () => ({}) as CanvasImageSource,
    });

    return { subject, recorder };
}

describe('StoryVideoMaker', () => {
    it('records the whole animation as an MP4 where the phone can', async () => {
        const { subject, recorder } = maker(['video/mp4', 'video/webm']);
        const progress: number[] = [];

        const video = await subject.make(reel, (share) => progress.push(share));

        expect(video?.type).toBe('video/mp4');
        expect(video?.filename).toBe('wrapped-2026.mp4');
        expect(video?.blob.size).toBeGreaterThan(0);
        expect(recorder.start).toHaveBeenCalled();
        expect(recorder.stop).toHaveBeenCalledOnce();
        expect(progress.at(-1)).toBe(1);
        expect(progress.length).toBe(Math.ceil(reelLength(reel) / 0.5) + 1);
    });

    it('records the picture only, with no sound track', async () => {
        const { subject } = maker(['video/mp4']);

        await subject.make(reel);

        expect(stream.addTrack).not.toHaveBeenCalled();
    });

    it('falls back to WebM where MP4 cannot be recorded', async () => {
        const { subject } = maker(['video/webm']);

        expect((await subject.make(reel))?.filename).toBe('wrapped-2026.webm');
    });

    it('offers no video where the browser cannot record one', async () => {
        const { subject } = maker([]);

        expect(subject.type).toBeNull();
        expect(await subject.make(reel)).toBeNull();
    });
});

describe('sending the video to the app', () => {
    it('finds the app only where it takes videos', () => {
        expect(appVideoChannel()).toBeNull();

        const channel = { postMessage: vi.fn() };
        (window as unknown as { TroopTrackerShareVideo?: unknown }).TroopTrackerShareVideo = channel;

        try {
            expect(appVideoChannel()).toBe(channel);
        } finally {
            delete (window as unknown as { TroopTrackerShareVideo?: unknown }).TroopTrackerShareVideo;
        }
    });

    it('posts the video as a data URL with its name', async () => {
        const channel = { postMessage: vi.fn() };
        const video = { blob: new Blob(['frames'], { type: 'video/mp4' }), filename: 'wrapped-2026.mp4', type: 'video/mp4' };

        await sendVideoToApp(video, channel, '2026 Wrapped');

        expect(JSON.parse(channel.postMessage.mock.calls[0][0])).toEqual({
            video: `data:video/mp4;base64,${btoa('frames')}`,
            filename: 'wrapped-2026.mp4',
            title: '2026 Wrapped',
        });
    });
});
