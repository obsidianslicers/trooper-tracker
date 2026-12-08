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
    it('opens on strings and timpani, then marches in with the brass and blaster fire', () => {
        const context = fakeContext();
        const subject = new Score(context as unknown as AudioContext, {} as AudioNode, 0);
        const oscillators = () => context.createOscillator.mock.results.map((result) => result.value);

        subject.scheduleUntil(STEP * 32 - 0.001);
        const intro = oscillators().filter((node) => node.type === 'sawtooth').length;
        subject.scheduleUntil(STEP * 16 * 10 - 0.001);
        const sawtooths = oscillators().filter((node) => node.type === 'sawtooth').length;
        const lasers = oscillators().filter((node) =>
            node.frequency.setValueAtTime.mock.calls.some((call: number[]) => call[0] === 2400));

        expect(intro).toBe(9);
        expect(sawtooths).toBeGreaterThan(200);
        expect(lasers).toHaveLength(1);
    });
});

describe('Soundtrack', () => {
    it('ignites a saber and jumps to lightspeed, then keeps the score going until sound is turned off', () => {
        vi.useFakeTimers();
        const context = fakeContext();
        const sound = new Soundtrack(null, () => context as unknown as AudioContext);

        sound.start(true);
        expect(context.createBufferSource).toHaveBeenCalledTimes(3);

        context.currentTime = 4;
        vi.advanceTimersByTime(80);
        const scheduled = context.createOscillator.mock.calls.length;
        expect(scheduled).toBeGreaterThan(20);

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
