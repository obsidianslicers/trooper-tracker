import { describe, expect, it, vi } from 'vitest';
import { Soundtrack } from '../../resources/svelte/models/Soundtrack';

function fakeContext() {
    const param = () => ({ value: 0, setValueAtTime: vi.fn(), linearRampToValueAtTime: vi.fn(), exponentialRampToValueAtTime: vi.fn() });
    const node = () => ({ connect: vi.fn((next) => next), start: vi.fn(), stop: vi.fn(), gain: param(), frequency: param(), detune: param(), Q: param(), type: '', buffer: null });

    return {
        currentTime: 0,
        sampleRate: 8000,
        destination: {},
        createGain: vi.fn(node),
        createOscillator: vi.fn(node),
        createBiquadFilter: vi.fn(node),
        createBufferSource: vi.fn(node),
        createBuffer: vi.fn(() => ({ getChannelData: () => new Float32Array(10) })),
        close: vi.fn(() => Promise.resolve()),
    };
}

describe('Soundtrack', () => {
    it('plays the built-in fanfare, hum and whooshes', () => {
        const context = fakeContext();
        const sound = new Soundtrack(null, () => context as unknown as AudioContext);

        sound.start(true);
        sound.whoosh();
        sound.chimes();

        expect(sound.is_playing).toBe(true);
        expect(context.createOscillator.mock.calls.length).toBeGreaterThan(10);
        expect(context.createBufferSource).toHaveBeenCalledTimes(1);

        sound.stop();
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
