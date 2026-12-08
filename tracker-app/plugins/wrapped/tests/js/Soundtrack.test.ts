import { afterEach, describe, expect, it, vi } from 'vitest';
import { STEP, Score } from '../../resources/svelte/models/Score';
import { Soundtrack } from '../../resources/svelte/models/Soundtrack';

function fakeContext() {
    const param = () => ({ value: 0, setValueAtTime: vi.fn(), linearRampToValueAtTime: vi.fn(), exponentialRampToValueAtTime: vi.fn() });
    const node = () => ({
        connect: vi.fn((next) => next), start: vi.fn(), stop: vi.fn(), type: '', buffer: null,
        gain: param(), frequency: param(), detune: param(), Q: param(), delayTime: param(), threshold: param(), ratio: param(),
    });

    return {
        currentTime: 0,
        sampleRate: 8000,
        destination: {},
        createGain: vi.fn(node),
        createOscillator: vi.fn(node),
        createBiquadFilter: vi.fn(node),
        createBufferSource: vi.fn(node),
        createDelay: vi.fn(node),
        createDynamicsCompressor: vi.fn(node),
        createBuffer: vi.fn(() => ({ getChannelData: () => new Float32Array(10) })),
        close: vi.fn(() => Promise.resolve()),
    };
}

afterEach(() => vi.useRealTimers());

describe('Score', () => {
    it('builds from a kick and arpeggios into the full beat with blaster fire on the eighth bar', () => {
        const context = fakeContext();
        const out = {} as AudioNode;
        const subject = new Score(context as unknown as AudioContext, out, out, 0, true);

        subject.scheduleUntil(STEP * 16 - 0.001);
        const intro = context.createBufferSource.mock.calls.length;
        subject.scheduleUntil(STEP * 16 * 8 - 0.001);

        expect(intro).toBe(0);
        expect(context.createBufferSource.mock.calls.length).toBeGreaterThan(40);
        const types = context.createOscillator.mock.results.map((result) => result.value.type);
        expect(types).toContain('sawtooth');
        expect(types).toContain('square');
    });
});

describe('Soundtrack', () => {
    it('jumps to lightspeed, then keeps the score going until sound is turned off', () => {
        vi.useFakeTimers();
        const context = fakeContext();
        const sound = new Soundtrack(null, () => context as unknown as AudioContext);

        sound.start(true);
        expect(context.createBufferSource).toHaveBeenCalledTimes(1);

        context.currentTime = 4;
        vi.advanceTimersByTime(80);
        const scheduled = context.createOscillator.mock.calls.length;
        expect(scheduled).toBeGreaterThan(40);

        sound.whoosh();
        sound.chimes();
        expect(context.createOscillator.mock.calls.length).toBeGreaterThan(scheduled + 6);

        sound.stop();
        context.currentTime = 8;
        const stopped = context.createOscillator.mock.calls.length;
        vi.advanceTimersByTime(400);
        expect(context.createOscillator.mock.calls.length).toBe(stopped);
        expect(context.close).toHaveBeenCalled();
        expect(sound.is_playing).toBe(false);
    });

    it("plays the garrison's own music instead of the fanfare", () => {
        const context = fakeContext();
        const audio = { loop: false, volume: 1, play: vi.fn(() => Promise.resolve()), pause: vi.fn() };
        const sound = new Soundtrack('https://example.test/theme.mp3', () => context as unknown as AudioContext, () => audio as unknown as HTMLAudioElement);

        sound.start(true);
        sound.chimes();

        expect(audio.play).toHaveBeenCalled();
        expect(audio.loop).toBe(true);
        expect(context.createOscillator).not.toHaveBeenCalled();

        sound.stop();
        expect(audio.pause).toHaveBeenCalled();
    });

    it('stays quiet where the browser has no Web Audio', () => {
        const sound = new Soundtrack(null, () => null);

        sound.start(true);
        sound.whoosh();

        expect(sound.is_playing).toBe(false);
    });
});
