// @vitest-environment jsdom
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { shareCardFor, TIMELINE } from '../../resources/svelte/models/ShareCard';
import { StoryVideoMaker } from '../../resources/svelte/models/StoryVideo';
import { WrappedStoryViewModel } from '../../resources/svelte/models/WrappedStoryViewModel.svelte';
import { props } from './story';

const card = shareCardFor(new WrappedStoryViewModel(props()));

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
    (HTMLCanvasElement.prototype as unknown as { captureStream: () => unknown }).captureStream = () => ({
        getTracks: () => [],
        addTrack: vi.fn(),
    });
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
        createAudio: () => null,
    });

    return { subject, recorder };
}

describe('StoryVideoMaker', () => {
    it('records the whole animation as an MP4 where the phone can', async () => {
        const { subject, recorder } = maker(['video/mp4', 'video/webm']);
        const progress: number[] = [];

        const video = await subject.make(card, (share) => progress.push(share));

        expect(video?.type).toBe('video/mp4');
        expect(video?.filename).toBe('wrapped-2026.mp4');
        expect(video?.blob.size).toBeGreaterThan(0);
        expect(recorder.start).toHaveBeenCalled();
        expect(recorder.stop).toHaveBeenCalledOnce();
        expect(progress.at(-1)).toBe(1);
        expect(progress.length).toBe(TIMELINE.length / 0.5 + 1);
    });

    it('falls back to WebM where MP4 cannot be recorded', async () => {
        const { subject } = maker(['video/webm']);

        expect((await subject.make(card))?.filename).toBe('wrapped-2026.webm');
    });

    it('offers no video where the browser cannot record one', async () => {
        const { subject } = maker([]);

        expect(subject.type).toBeNull();
        expect(await subject.make(card)).toBeNull();
    });
});
